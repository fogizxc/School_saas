<?php

namespace App\Mail;

use App\Models\School;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SchoolOnboardingCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public School $school;
    public User $schoolOwner;
    public string $schoolOwnerPlainPassword;
    public User $accountManager;
    public string $accountManagerPlainPassword;
    public string $loginUrl;
    public string $rawDraftText;

    /**
     * Create a new message instance.
     */
    public function __construct(
        School $school,
        User $schoolOwner,
        string $schoolOwnerPlainPassword,
        User $accountManager,
        string $accountManagerPlainPassword,
        string $loginUrl,
        string $rawDraftText
    ) {
        $this->school = $school;
        $this->schoolOwner = $schoolOwner;
        $this->schoolOwnerPlainPassword = $schoolOwnerPlainPassword;
        $this->accountManager = $accountManager;
        $this->accountManagerPlainPassword = $accountManagerPlainPassword;
        $this->loginUrl = $loginUrl;
        $this->rawDraftText = $rawDraftText;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("Account Credentials for {$this->school->name}")
                    ->view('emails.school_onboarding_credentials', [
                        'school'                      => $this->school,
                        'schoolOwner'                 => $this->schoolOwner,
                        'schoolOwnerPlainPassword'    => $this->schoolOwnerPlainPassword,
                        'accountManager'              => $this->accountManager,
                        'accountManagerPlainPassword' => $this->accountManagerPlainPassword,
                        'loginUrl'                    => $this->loginUrl,
                    ])
                    ->text('emails.school_onboarding_credentials_plain', [
                        'rawText' => $this->rawDraftText,
                    ]);
    }
}
