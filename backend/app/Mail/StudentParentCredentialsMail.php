<?php

namespace App\Mail;

use App\Models\School;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StudentParentCredentialsMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public School $school;
    public StudentRecord $studentRecord;
    public User $studentUser;
    public ?User $parentUser;
    public string $recipientName;
    public string $recipientEmail;
    public string $studentPassword;
    public string $parentPassword;
    public string $loginUrl;
    public array $extraWards;

    /**
     * Create a new message instance.
     */
    public function __construct(
        School $school,
        StudentRecord $studentRecord,
        User $studentUser,
        ?User $parentUser,
        string $recipientName,
        string $recipientEmail,
        string $studentPassword,
        string $parentPassword,
        string $loginUrl,
        array $extraWards = []
    ) {
        $this->school = $school;
        $this->studentRecord = $studentRecord;
        $this->studentUser = $studentUser;
        $this->parentUser = $parentUser;
        $this->recipientName = $recipientName;
        $this->recipientEmail = $recipientEmail;
        $this->studentPassword = $studentPassword;
        $this->parentPassword = $parentPassword;
        $this->loginUrl = $loginUrl;
        $this->extraWards = $extraWards;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $studentName = $this->studentUser->name ?: 'Scholar';
        $schoolName = $this->school->name ?: 'Lumora Institution';
        $wardCount = 1 + count($this->extraWards);
        $subjectSuffix = $wardCount > 1
            ? "{$studentName} + " . ($wardCount - 1) . ' sibling(s)'
            : $studentName;

        $mail = $this->subject("[{$schoolName}] Official Student & Parent Portal Access Credentials — {$subjectSuffix}")
                    ->view('emails.student_parent_credentials', [
                        'school'          => $this->school,
                        'studentRecord'   => $this->studentRecord,
                        'studentUser'     => $this->studentUser,
                        'parentUser'      => $this->parentUser,
                        'recipientName'   => $this->recipientName,
                        'recipientEmail'  => $this->recipientEmail,
                        'studentPassword' => $this->studentPassword,
                        'parentPassword'  => $this->parentPassword,
                        'loginUrl'        => $this->loginUrl,
                        'extraWards'      => $this->extraWards,
                    ]);

        if (!empty($this->school->smtp_email)) {
            $mail->from(
                $this->school->smtp_email,
                $this->school->smtp_from_name ?: $schoolName
            )->replyTo($this->school->smtp_email, $schoolName);
        }

        return $mail;
    }
}
