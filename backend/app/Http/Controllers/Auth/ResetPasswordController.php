<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ApiDeviceToken;
use App\Rules\UnpwnedPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', 'min:8', new UnpwnedPassword],
        ];
    }

    /**
     * Reset the given user's password and clear stored initial temporary credential.
     *
     * @param  \Illuminate\Contracts\Auth\CanResetPassword  $user
     * @param  string  $password
     * @return void
     */
    protected function resetPassword($user, $password)
    {
        if (in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
            return;
        }

        $user->password = Hash::make($password);
        $user->initial_password_encrypted = null;
        $user->must_change_password = false;
        $user->api_token = null;
        $user->setRememberToken(Str::random(60));
        $user->save();

        ApiDeviceToken::where('user_id', $user->id)->delete();

        event(new PasswordReset($user));

        $this->guard()->login($user);
    }
}
