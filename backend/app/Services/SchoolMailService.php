<?php

namespace App\Services;

use App\Jobs\SendSchoolCredentialEmailJob;
use App\Models\School;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;

class SchoolMailService
{
    /**
     * Dispatch a mailable using the school's own SMTP Email & App Password,
     * preserving MailFake queueing in automated tests.
     */
    public static function dispatchMailable(School $school, string $recipientEmail, Mailable $mailable): void
    {
        if (Mail::getFacadeRoot() instanceof MailFake) {
            Mail::to($recipientEmail)->send($mailable);
            return;
        }

        if (!$school->isSmtpConfigured()) {
            throw new \RuntimeException(
                "Email dispatch is not configured for {$school->name}. Add your School Email and App Password in Communication Settings first."
            );
        }

        if (config('queue.default') !== 'sync') {
            SendSchoolCredentialEmailJob::dispatch($school->id, $recipientEmail, $mailable);
            return;
        }

        self::sendNowWithSchoolSmtp($school, $recipientEmail, $mailable);
    }

    public static function assertSafeSmtpHost(?string $host): void
    {
        $host = strtolower(trim((string) $host));
        if ($host === '') {
            throw new \InvalidArgumentException('SMTP host cannot be empty.');
        }

        if (
            in_array($host, ['localhost', 'localhost.localdomain', 'ip6-localhost', 'metadata.google.internal'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.localhost')
        ) {
            throw new \InvalidArgumentException('Disallowed internal SMTP hostname.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \InvalidArgumentException('SMTP host resolves to a restricted private, loopback, or metadata IP address.');
            }
        }
    }

    /**
     * Synchronously build and send a Mailable over the tenant school's SMTP credentials.
     */
    public static function sendNowWithSchoolSmtp(School $school, string $recipientEmail, Mailable $mailable): void
    {
        $smtpConfig = $school->getResolvedSmtpSettings();
        self::assertSafeSmtpHost($smtpConfig['host'] ?? null);
        $mailer = Mail::build($smtpConfig);
        $mailer->alwaysFrom($smtpConfig['from']['address'], $smtpConfig['from']['name']);
        $mailer->to($recipientEmail)->sendNow($mailable);
    }

    public static function verifySmtpConnection(School $school): array
    {
        if (!$school->isSmtpConfigured()) {
            return ['ok' => false, 'message' => 'School email and App Password must both be set before verifying SMTP.'];
        }

        try {
            $smtpConfig = $school->getResolvedSmtpSettings();
            self::assertSafeSmtpHost($smtpConfig['host'] ?? null);
            $mailer = Mail::build($smtpConfig);
            $transport = $mailer->getSymfonyTransport();
            if (method_exists($transport, 'start')) {
                $transport->start();
            }
            if (method_exists($transport, 'stop')) {
                $transport->stop();
            }
            return ['ok' => true, 'host' => $smtpConfig['host'], 'port' => $smtpConfig['port']];
        } catch (\InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("SMTP verification failed for school #{$school->id}: " . $e->getMessage());
            return ['ok' => false, 'message' => 'SMTP connection/authentication failed. Please double-check your host, port, email, and App Password.'];
        }
    }

    /**
     * Send an immediate verification email to confirm a school's SMTP Email & App Password.
     */
    public static function sendTestPing(School $school, string $recipientEmail): void
    {
        $smtpConfig = $school->getResolvedSmtpSettings();
        self::assertSafeSmtpHost($smtpConfig['host'] ?? null);
        $schoolName = $school->name ?: 'Institutional Portal';
        $senderEmail = $smtpConfig['from']['address'];

        $body = "This is a verification email from {$schoolName}.\n\n"
              . "Your school SMTP settings ({$smtpConfig['host']}:{$smtpConfig['port']}) for sender {$senderEmail} are connected and working properly.\n"
              . "Parent & scholar credential emails will be sent automatically from {$senderEmail}.\n\n"
              . "Sent at: " . now()->format('d M Y, h:i A');

        if (Mail::getFacadeRoot() instanceof MailFake) {
            Mail::raw($body, function ($msg) use ($recipientEmail, $schoolName) {
                $msg->to($recipientEmail)->subject("[{$schoolName}] SMTP Email Connection Verified");
            });
            return;
        }

        $mailer = Mail::build($smtpConfig);
        $mailer->alwaysFrom($smtpConfig['from']['address'], $smtpConfig['from']['name']);
        $mailer->raw($body, function ($msg) use ($recipientEmail, $schoolName, $senderEmail) {
            $msg->from($senderEmail, $schoolName)
                ->to($recipientEmail)
                ->subject("[{$schoolName}] SMTP Email Connection Verified");
        });
    }
}
