<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Security Alert {{ $severity }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #1F2937; margin: 0; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #E5E7EB; border-radius: 8px; background: #FFFFFF;">
        <h2 style="margin-top: 0; color: {{ $severity === 'CRITICAL' ? '#DC2626' : '#D97706' }};">
            [SECURITY ALERT - {{ $severity }}]
        </h2>
        <p><strong>Incident ID:</strong> {{ $incidentId }}</p>
        <p><strong>Event Type:</strong> {{ $eventType }}</p>
        <p><strong>Timestamp:</strong> {{ $eventData['timestamp'] ?? '—' }}</p>
        <p><strong>Source IP:</strong> {{ $eventData['source_ip'] ?? '—' }}</p>
        <p><strong>Summary:</strong> {{ $summary }}</p>
        <hr style="border: 0; border-top: 1px solid #E5E7EB; margin: 20px 0;">
        <pre style="background: #F9FAFB; padding: 12px; border-radius: 4px; overflow-x: auto; font-size: 12px;">{{ json_encode($eventData['context'] ?? [], JSON_PRETTY_PRINT) }}</pre>
    </div>
</body>
</html>
