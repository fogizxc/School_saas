<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ApiDeviceToken;
use App\Models\PasswordOtpToken;
use App\Models\School;
use App\Models\StudentRecord;
use App\Rules\UnpwnedPassword;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use App\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Send email password reset link using tenant school BYOK SMTP (when configured)
     * or platform mailer, without leaking unhandled mail transport exceptions.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $channel = strtolower(trim((string) $request->input('channel', 'email')));
        if ($channel === 'whatsapp') {
            return $this->sendWhatsappOtp($request);
        }

        $request->validate(['email' => 'required|string|max:190']);

        $rawIdentifier = trim((string) $request->input('email'));
        $user = $this->resolveUserByIdentifier($rawIdentifier);

        if ($user && in_array($user->status ?? 'active', ['suspended', 'inactive'], true)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Unable to send reset instructions for this account. Contact your school administration.']);
        }

        if ($user && !empty($user->email)) {
            $request->merge(['email' => $user->email]);
        }

        if (!filter_var($request->input('email'), FILTER_VALIDATE_EMAIL)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'No active account with a valid email was found for that identifier. Try WhatsApp OTP recovery or contact your school Account Manager.']);
        }

        try {
            $response = $this->broker()->sendResetLink($this->credentials($request));
        } catch (Throwable $e) {
            Log::warning('Password reset email dispatch failed: ' . $e->getMessage());
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email delivery could not be completed. Verify your School SMTP settings or use WhatsApp OTP recovery.']);
        }

        return $response == Password::RESET_LINK_SENT
            ? $this->sendResetLinkResponse($request, $response)
            : $this->sendResetLinkFailedResponse($request, $response);
    }

    /**
     * Issue a single-use 6-digit OTP via the school's Meta WhatsApp Cloud API.
     */
    public function sendWhatsappOtp(Request $request)
    {
        $request->validate([
            'identifier' => 'nullable|string|max:190',
            'email' => 'nullable|string|max:190',
        ]);

        $raw = trim((string) ($request->input('identifier') ?: $request->input('email')));
        if ($raw === '') {
            return back()->withInput()->withErrors(['identifier' => 'Enter your registered mobile number, email, or username.']);
        }

        $normalizedThrottleId = preg_match('/^[0-9\+\-\s\(\)]+$/', $raw)
            ? substr(preg_replace('/\D+/', '', $raw), -10)
            : strtolower($raw);
        $throttleKey = 'wa_otp:' . sha1($normalizedThrottleId . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withInput()->withErrors([
                'identifier' => 'Too many OTP requests. Please wait a minute before trying again.',
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $genericError = 'Unable to send WhatsApp recovery OTP for this request. Verify your identifier or use Email recovery.';
        $user = $this->resolveUserByIdentifier($raw);
        if (!$user || in_array($user->status ?? 'active', ['suspended', 'inactive'], true)) {
            return back()->withInput()->withErrors(['identifier' => $genericError]);
        }

        $userThrottleKey = 'wa_otp_uid:' . $user->id;
        if (RateLimiter::tooManyAttempts($userThrottleKey, 5)) {
            return back()->withInput()->withErrors([
                'identifier' => 'Too many OTP requests for this account. Please wait a minute before trying again.',
            ]);
        }
        RateLimiter::hit($userThrottleKey, 60);

        $school = $user->school_id ? School::find($user->school_id) : null;
        if (!$school || !$school->isMetaWhatsAppConfigured()) {
            return back()->withInput()->withErrors(['identifier' => $genericError]);
        }

        $targetPhone = $this->resolvePhoneForUser($user);
        if (empty($targetPhone)) {
            return back()->withInput()->withErrors(['identifier' => $genericError]);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cleanPhone = WhatsAppNotificationService::normalizePhoneNumber($targetPhone);

        $newToken = PasswordOtpToken::create([
            'user_id' => $user->id,
            'school_id' => $school->id,
            'identifier' => $raw,
            'channel' => 'whatsapp',
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $schoolName = $school->name ?: config('app.name', 'School Portal');
        $message = "{$schoolName} Password Reset OTP: {$otp}\n\n"
            . "Valid for 10 minutes. Do not share this code with anyone. If you did not request a reset, ignore this message.";

        $notification = WhatsAppNotificationService::sendDirectMessage(
            $school,
            $cleanPhone,
            $message,
            'password_reset_otp',
            $user->id,
            $user->name
        );

        if ($notification->status === 'failed' && config('queue.default') === 'sync') {
            $newToken->delete();
            return back()->withInput()->withErrors([
                'identifier' => 'Unable to deliver WhatsApp OTP right now. Please try Email recovery or contact your School Account Manager.',
            ]);
        }

        PasswordOtpToken::where('user_id', $user->id)
            ->where('id', '!=', $newToken->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $digits = preg_replace('/\D+/', '', $cleanPhone);
        $masked = strlen($digits) > 4 ? str_repeat('*', max(0, strlen($digits) - 4)) . substr($digits, -4) : '****';

        session([
            'password_otp_user_id' => $user->id,
            'password_otp_masked_phone' => $masked,
        ]);

        return redirect()->route('password.otp.form')
            ->with('status', "A 6-digit password reset OTP has been dispatched via WhatsApp to {$masked}.");
    }

    public function showWhatsappOtpForm()
    {
        if (!session('password_otp_user_id')) {
            return redirect()->route('password.request')
                ->withErrors(['identifier' => 'Request a WhatsApp OTP first to reset your password.']);
        }

        return view('auth.passwords.whatsapp_reset', [
            'maskedPhone' => session('password_otp_masked_phone', 'your registered mobile'),
        ]);
    }

    public function verifyWhatsappOtpAndReset(Request $request)
    {
        $userId = (int) session('password_otp_user_id', 0);
        if ($userId <= 0) {
            return redirect()->route('password.request')
                ->withErrors(['identifier' => 'Your password reset session expired. Please request a fresh OTP.']);
        }

        $request->validate([
            'otp' => 'required|digits:6',
            'password' => ['required', 'confirmed', 'min:8', new UnpwnedPassword],
        ]);

        $result = DB::transaction(function () use ($userId, $request) {
            $token = PasswordOtpToken::where('user_id', $userId)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$token) {
                return ['ok' => false, 'message' => 'This OTP has expired or is invalid. Please request a new OTP.'];
            }

            if ((int) $token->attempts >= 5) {
                if (!$token->used_at) {
                    $token->update(['used_at' => now()]);
                }
                return ['ok' => false, 'message' => 'Too many incorrect OTP attempts. Request a new OTP.'];
            }

            if ($token->used_at !== null || ($token->expires_at && $token->expires_at->isPast())) {
                return ['ok' => false, 'message' => 'This OTP has expired. Please request a new OTP.'];
            }

            if (!Hash::check((string) $request->input('otp'), $token->otp_hash)) {
                $token->increment('attempts');
                if ((int) $token->attempts >= 5) {
                    $token->update(['used_at' => now()]);
                }
                return ['ok' => false, 'message' => 'Invalid 6-digit OTP code. Please try again.'];
            }

            $user = User::find($userId);
            if (!$user || in_array($user->status ?? 'active', ['suspended', 'inactive'], true)) {
                return ['ok' => false, 'message' => 'Account is unavailable for password reset.'];
            }

            $token->update(['used_at' => now()]);

            $user->password = Hash::make((string) $request->input('password'));
            $user->initial_password_encrypted = null;
            $user->must_change_password = false;
            $user->api_token = null;
            $user->setRememberToken(Str::random(60));
            $user->save();

            ApiDeviceToken::where('user_id', $user->id)->delete();
            event(new PasswordReset($user));

            return ['ok' => true, 'user' => $user];
        });

        if (!$result['ok']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        session()->forget(['password_otp_user_id', 'password_otp_masked_phone']);

        return redirect()->route('login')
            ->with('status', 'Your password has been updated securely. Please sign in with your new password.');
    }

    protected function resolveUserByIdentifier(string $identifier): ?User
    {
        $clean = trim($identifier);
        $lower = strtolower($clean);
        $digits = preg_replace('/\D+/', '', $clean);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : '';

        return TenantContext::runAsPlatform(function () use ($clean, $lower, $digits, $last10) {
            $user = User::whereRaw('LOWER(email) = ?', [$lower])
                ->orWhereRaw('LOWER(username) = ?', [$lower])
                ->first();
            if ($user) {
                return $user;
            }

            if ($digits !== '' && $last10 !== '') {
                $matchedUsers = User::where(function ($q) use ($clean, $digits, $last10) {
                    $q->where('phone', $clean)
                        ->orWhere('phone', $digits)
                        ->orWhere('phone2', $clean)
                        ->orWhere('phone2', $digits)
                        ->orWhere('phone', 'like', '%' . $last10)
                        ->orWhere('phone2', 'like', '%' . $last10);
                })->get()->filter(function ($candidate) use ($last10) {
                    $p1 = preg_replace('/\D+/', '', (string) $candidate->phone);
                    $p2 = preg_replace('/\D+/', '', (string) $candidate->phone2);
                    return ($p1 !== '' && substr($p1, -10) === $last10)
                        || ($p2 !== '' && substr($p2, -10) === $last10);
                });

                if ($matchedUsers->count() === 1) {
                    return $matchedUsers->first();
                }
                if ($matchedUsers->count() > 1) {
                    return null;
                }

                $srParentIds = StudentRecord::withoutGlobalScopes()
                    ->where(function ($q) use ($clean, $digits, $last10) {
                        $q->where('father_phone', $clean)
                            ->orWhere('father_phone', $digits)
                            ->orWhere('father_phone', 'like', '%' . $last10)
                            ->orWhere('mother_phone', 'like', '%' . $last10);
                    })
                    ->whereNotNull('my_parent_id')
                    ->pluck('my_parent_id')
                    ->unique();

                if ($srParentIds->count() === 1) {
                    return User::find($srParentIds->first());
                }
            }

            return null;
        });
    }

    protected function resolvePhoneForUser(User $user): ?string
    {
        $candidates = [$user->phone, $user->phone2];

        if ($user->user_type === 'parent') {
            $sr = StudentRecord::withoutGlobalScopes()->where('my_parent_id', $user->id)->first();
            array_push($candidates, $sr?->father_phone, $sr?->mother_phone);
        } elseif ($user->user_type === 'student') {
            $sr = StudentRecord::withoutGlobalScopes()->where('user_id', $user->id)->first();
            array_push($candidates, $sr?->father_phone, $sr?->mother_phone);
        }

        foreach ($candidates as $candidate) {
            if (strlen(preg_replace('/\D+/', '', (string) $candidate)) >= 10) {
                return $candidate;
            }
        }

        return null;
    }
}
