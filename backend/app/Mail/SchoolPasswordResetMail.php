<?php

namespace App\Mail;

use App\Models\School;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SchoolPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $token;
    public School $school;
    public string $resetUrl;

    public function __construct(User $user, string $token, School $school)
    {
        $this->user = $user;
        $this->token = $token;
        $this->school = $school;
        $this->resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));
    }

    public function build()
    {
        $schoolName = $this->school->name ?: config('app.name', 'School Portal');

        return $this->subject("[{$schoolName}] Reset Your Portal Password")
            ->view('emails.school_password_reset', [
                'user' => $this->user,
                'school' => $this->school,
                'resetUrl' => $this->resetUrl,
                'expiresMinutes' => (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60),
            ]);
    }
}
