<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorAuthService;
use App\Services\SecurityAlertService;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class TwoFactorAuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the MFA enrollment page for staff.
     */
    public function showEnroll(Request $request)
    {
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('home')->with('flash_info', 'Two-factor authentication is already active on your account.');
        }

        $secret = session('mfa_enroll_secret');
        $recovery = session('mfa_enroll_recovery');

        if (!$secret || !$recovery) {
            $secret = TwoFactorAuthService::generateSecret(16);
            $recovery = TwoFactorAuthService::generateRecoveryCodes(8);
            session([
                'mfa_enroll_secret' => $secret,
                'mfa_enroll_recovery' => $recovery,
            ]);
        }

        $appName = config('app.name', 'Lumora Multi-School SaaS');
        $account = $user->email ?: $user->username;
        $qrUri = TwoFactorAuthService::getQrCodeUri($appName, $account, $secret);

        if ($request->expectsJson()) {
            return response()->json([
                'secret' => $secret,
                'qr_uri' => $qrUri,
                'recovery_codes' => $recovery['plaintext'],
            ]);
        }

        return view('auth.mfa_enroll', [
            'user' => $user,
            'secret' => $secret,
            'qrUri' => $qrUri,
            'recoveryCodes' => $recovery['plaintext'],
        ]);
    }

    /**
     * Confirm MFA enrollment by validating the first TOTP code.
     */
    public function confirmEnroll(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = Auth::user();
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('home')->with('flash_info', 'Two-factor authentication is already active on your account.');
        }
        $secret = session('mfa_enroll_secret');
        $recovery = session('mfa_enroll_recovery');

        if (!$secret || !$recovery) {
            return redirect()->route('mfa.enroll')->with('flash_danger', 'MFA enrollment session expired. Please start enrollment again.');
        }

        if (!TwoFactorAuthService::verifyCode($secret, $request->code, $user->id)) {
            return redirect()->back()->with('flash_danger', 'Invalid 6-digit TOTP code. Ensure your device clock is synchronized.');
        }

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => json_encode($recovery['hashed']),
            'two_factor_confirmed_at' => now(),
            'two_factor_enforced' => true,
        ])->save();

        session()->forget(['mfa_enroll_secret', 'mfa_enroll_recovery']);
        session(['mfa_verified' => true]);

        SecurityAlertService::log(
            'STAFF_MFA_ENROLLED',
            "Staff user #{$user->id} ({$user->name}) successfully enrolled and verified MFA.",
            SecurityAlertService::SEVERITY_MEDIUM,
            ['user_id' => $user->id, 'school_id' => $user->school_id]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'MFA successfully enabled.',
                'recovery_codes' => $recovery['plaintext'],
            ]);
        }

        return redirect()->route('home')->with('flash_success', 'Two-factor authentication successfully configured and verified.');
    }

    /**
     * Show the MFA verification prompt during login.
     */
    public function showVerify(Request $request)
    {
        $user = Auth::user();

        if (session('mfa_verified') || !$user->hasTwoFactorEnabled()) {
            return redirect()->route('home');
        }

        if ($request->expectsJson()) {
            return response()->json(['mfa_required' => true, 'message' => 'TOTP code required.']);
        }

        return view('auth.mfa_verify', ['user' => $user]);
    }

    /**
     * Verify the submitted TOTP code during session verification.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = Auth::user();

        if (!$user->hasTwoFactorEnabled()) {
            session(['mfa_verified' => true]);
            return redirect()->route('home');
        }

        try {
            $secret = Crypt::decryptString($user->two_factor_secret);
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('flash_danger', 'MFA decryption error. Please contact your system administrator.');
        }

        if (!TwoFactorAuthService::verifyCode($secret, $request->code, $user->id)) {
            SecurityAlertService::log(
                'MFA_VERIFICATION_FAILED',
                "Failed MFA challenge for user #{$user->id} from IP {$request->ip()}.",
                SecurityAlertService::SEVERITY_HIGH,
                ['user_id' => $user->id, 'ip' => $request->ip()]
            );

            if ($request->expectsJson()) {
                return response()->json(['error' => 'Invalid two-factor authentication code.'], 422);
            }

            return redirect()->back()->with('flash_danger', 'Invalid two-factor authentication code. Please try again.');
        }

        session(['mfa_verified' => true]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'MFA verified successfully.']);
        }

        return redirect()->intended(route('home'))->with('flash_success', 'Two-factor authentication verified.');
    }

    /**
     * Show recovery code entry form.
     */
    public function showRecovery(Request $request)
    {
        $user = Auth::user();

        if (session('mfa_verified') || !$user->hasTwoFactorEnabled()) {
            return redirect()->route('home');
        }

        return view('auth.mfa_recovery', ['user' => $user]);
    }

    /**
     * Verify and consume a single-use backup recovery code.
     */
    public function verifyRecovery(Request $request)
    {
        $request->validate([
            'recovery_code' => 'required|string|min:8|max:30',
        ]);

        $user = Auth::user();

        $outcome = DB::transaction(function () use ($user, $request) {
            $lockedUser = User::withoutGlobalScopes()->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $hashedCodes = json_decode($lockedUser->two_factor_recovery_codes, true) ?: [];
            $result = TwoFactorAuthService::verifyAndConsumeRecoveryCode($request->recovery_code, $hashedCodes);

            if (!$result['valid']) {
                return ['valid' => false, 'user' => $lockedUser];
            }

            $lockedUser->forceFill([
                'two_factor_recovery_codes' => json_encode($result['remaining_hashed']),
            ])->save();

            return ['valid' => true, 'user' => $lockedUser, 'remaining_hashed' => $result['remaining_hashed']];
        });

        if (!$outcome['valid']) {
            SecurityAlertService::log(
                'MFA_RECOVERY_CODE_FAILED',
                "Invalid recovery code entered for user #{$user->id} from IP {$request->ip()}.",
                SecurityAlertService::SEVERITY_HIGH,
                ['user_id' => $user->id, 'ip' => $request->ip()]
            );

            return redirect()->back()->with('flash_danger', 'Invalid or already consumed recovery code.');
        }

        $remainingCount = count($outcome['remaining_hashed']);
        session(['mfa_verified' => true]);
        SecurityAlertService::log(
            'MFA_RECOVERY_CODE_USED',
            "User #{$user->id} used a single-use recovery code. {$remainingCount} codes remaining.",
            SecurityAlertService::SEVERITY_HIGH,
            ['user_id' => $user->id, 'remaining_codes' => $remainingCount]
        );

        return redirect()->intended(route('home'))->with(
            'flash_warning',
            "Logged in via single-use recovery code. You have {$remainingCount} backup codes remaining."
        );
    }
}
