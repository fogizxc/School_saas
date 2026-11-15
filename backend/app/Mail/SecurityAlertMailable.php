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
        return $this->subject("[Lumora Security {$this->severity}] Incident {$this->incidentId} - {$this->eventType}")
                    ->html("
                        <div style='font-family: sans-serif; max-width: 600px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;'>
                            <h2 style='color: " . ($this->severity === 'CRITICAL' ? '#d9534f' : '#f0ad4e') . ";'>
                                [SECURITY ALERT - {$this->severity}]
                            </h2>
                            <p><strong>Incident ID:</strong> {$this->incidentId}</p>
                            <p><strong>Event Type:</strong> {$this->eventType}</p>
                            <p><strong>Timestamp:</strong> {$this->eventData['timestamp']}</p>
                            <p><strong>Source IP:</strong> {$this->eventData['source_ip']}</p>
                            <p><strong>Summary:</strong> {$this->summary}</p>
                            <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                            <pre style='background: #f8f9fa; padding: 12px; border-radius: 4px; overflow-x: auto; font-size: 12px;'>" . 
                                htmlspecialchars(json_encode($this->eventData['context'], JSON_PRETTY_PRINT)) . 
                            "</pre>
                        </div>
                    ");
    }
}
