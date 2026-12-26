<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background:#f8fafc; color:#0f172a; margin:0; padding:24px;">
<div style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
    <div style="background:#0f172a; color:#ffffff; padding:20px 24px;">
        <h2 style="margin:0; font-size:18px; font-weight:700;">{{ $school->name ?? config('app.name') }}</h2>
        <p style="margin:4px 0 0; font-size:12px; color:#cbd5e1;">Official Portal Password Recovery</p>
    </div>
    <div style="padding:24px;">
        <p style="margin-top:0;">Hello <strong>{{ $user->name }}</strong>,</p>
        <p>We received a request to reset the password for your portal account ({{ $user->email }}).</p>
        <p style="margin:24px 0;">
            <a href="{{ $resetUrl }}" style="display:inline-block; background:#1d4ed8; color:#ffffff; text-decoration:none; padding:12px 22px; border-radius:6px; font-weight:600; font-size:14px;">
                Reset Portal Password
            </a>
        </p>
        <p style="font-size:13px; color:#475569;">
            This link will expire in {{ $expiresMinutes }} minutes. If you did not request a password reset, no action is needed and your existing password remains unchanged.
        </p>
        <hr style="border:none; border-top:1px solid #e2e8f0; margin:20px 0;">
        <p style="font-size:11px; color:#64748b; word-break:break-all;">
            If the button above does not work, copy and paste this URL into your browser:<br>
            {{ $resetUrl }}
        </p>
    </div>
</div>
</body>
</html>
