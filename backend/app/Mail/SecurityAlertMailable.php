<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SecurityAlertMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $severity;
    public string $incidentId;
    public string $eventType;
    public string $summary;
    public array $eventData;

    /**
     * Create a new message instance.
     */
    public function __construct(string $severity, string $incidentId, string $eventType, string $summary, array $eventData)
    {
        $this->severity = $severity;
        $this->incidentId = $incidentId;
        $this->eventType = $eventType;
        $this->summary = $summary;
        $this->eventData = $eventData;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("[Security Alert {$this->severity}] Incident {$this->incidentId} - {$this->eventType}")
                    ->view('emails.security_alert', [
                        'severity'   => $this->severity,
                        'incidentId' => $this->incidentId,
                        'eventType'  => $this->eventType,
                        'summary'    => $this->summary,
                        'eventData'  => $this->eventData,
                    ]);
    }
}
