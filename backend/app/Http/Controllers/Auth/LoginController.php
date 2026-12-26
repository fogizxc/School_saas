<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * The maximum number of attempts to allow.
     *
     * @var int
     */
    protected $maxAttempts = 5;

    /**
     * The number of minutes to throttle for.
     *
     * @var int
     */
    protected $decayMinutes = 1;

    /**
     * Create a new controller instance.
     *
     * @return void$field
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /*
     *  Login with Username, Email, Admission No, or Parent Phone Number
     * */
    public function username()
    {
        $identity = trim((string) request()->identity);
        $field = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        request()->merge([$field => $identity]);
        return $field;
    }

    /**
     * Fallback authentication to seamlessly support:
     * - Parent login via mobile phone number (even if entered with +91 / spaces / dashes)
     * - Student login via email, username, or Admission No
     */
    protected function attemptLogin(Request $request)
    {
        if ($this->guard()->attempt(
            $this->credentials($request),
            $request->boolean('remember')
        )) {
            return true;
        }

        $identity = trim((string) $request->input('identity'));
        $password = (string) $request->input('password');

        if ($identity === '' || $password === '') {
            return false;
        }

        // 1. Check Admission Number on StudentRecord
        $studentRecord = StudentRecord::withoutGlobalScopes()
            ->whereRaw('LOWER(adm_no) = ?', [strtolower($identity)])
            ->with('user')
            ->first();

        if ($studentRecord && $studentRecord->user && !in_array($studentRecord->user->status ?? 'active', ['inactive', 'suspended'], true) && Hash::check($password, $studentRecord->user->password)) {
            $this->guard()->login($studentRecord->user, $request->boolean('remember'));
            return true;
        }

        // 2. Check normalized phone number digits (prioritizing parent accounts)
        $digits = preg_replace('/\D+/', '', $identity);
        if (strlen($digits) >= 7) {
            $lastTen = strlen($digits) >= 10 ? substr($digits, -10) : null;
            $candidates = User::withoutGlobalScopes()
                ->where(function ($q) use ($identity, $digits, $lastTen) {
                    $q->where('username', $digits)
                      ->orWhere('phone', $identity)
                      ->orWhere('phone', $digits);
                    if ($lastTen) {
                        $q->orWhere('username', 'like', '%' . $lastTen)
                          ->orWhere('phone', 'like', '%' . $lastTen);
                    }
                })
                ->orderByRaw("CASE WHEN user_type = 'parent' THEN 0 ELSE 1 END")
                ->get();

            $matching = $candidates->filter(fn($u) => !in_array($u->status ?? 'active', ['inactive', 'suspended'], true) && Hash::check($password, $u->password));
            if ($matching->count() === 1) {
                $this->guard()->login($matching->first(), $request->boolean('remember'));
                return true;
            }
        }

        return false;
    }

    protected function throttleKey(Request $request)
    {
        $raw = trim((string) ($request->input('identity') ?: $request->input($this->username(), '')));
        $digits = preg_replace('/\D+/', '', $raw);
        $normalized = (strlen($digits) >= 10 && !filter_var($raw, FILTER_VALIDATE_EMAIL) && !preg_match('/[a-z]/i', $raw))
            ? substr($digits, -10)
            : Str::lower($raw);

        return Str::transliterate($normalized . '|' . $request->ip());
    }

    protected function authenticated(Request $request, $user)
    {
        if (in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
            $this->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['identity' => 'This account has been deactivated. Contact school or platform administration.']);
        }
    }
}
