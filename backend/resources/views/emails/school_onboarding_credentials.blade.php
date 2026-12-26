<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Admin Credentials</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #FAF6F0;
            margin: 0;
            padding: 24px;
            color: #10223D;
            line-height: 1.6;
        }
        .email-container {
            max-width: 650px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(16, 34, 61, 0.08);
            border: 1px solid #ECE4D8;
        }
        .header {
            background: #10223D;
            padding: 32px 28px;
            color: #FAF6F0;
            text-align: center;
        }
        .header h1 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .header p {
            margin: 0;
            font-size: 13px;
            color: #D5AF62;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .content {
            padding: 28px;
        }
        .greeting {
            font-size: 16px;
            font-weight: 700;
            color: #10223D;
            margin-bottom: 12px;
        }
        .intro-text {
            font-size: 14px;
            color: #475569;
            margin-bottom: 24px;
        }
        .section-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8C7863;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 1.5px solid #ECE4D8;
        }
        .school-profile-box {
            background: #FFFDF8;
            border: 1.5px solid #D5AF62;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }
        .profile-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 13px;
        }
        .profile-label {
            color: #64748B;
            font-weight: 500;
        }
        .profile-value {
            color: #10223D;
            font-weight: 700;
            text-align: right;
        }
        .credential-card {
            background: #F8FAFC;
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 20px;
            border-left: 4px solid #10223D;
        }
        .credential-card.am-card {
            border-left-color: #4E0D1B;
        }
        .card-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 3px 8px;
            border-radius: 6px;
            margin-bottom: 8px;
        }
        .badge-so {
            background: rgba(213, 175, 98, 0.2);
            color: #762E42;
            border: 1px solid rgba(213, 175, 98, 0.5);
        }
        .badge-am {
            background: rgba(78, 13, 27, 0.1);
            color: #4E0D1B;
            border: 1px solid rgba(78, 13, 27, 0.2);
        }
        .credential-field {
            font-size: 13.5px;
            margin: 6px 0;
            color: #334155;
        }
        .cred-val {
            font-family: 'Courier New', Courier, monospace;
            background: #FFFFFF;
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #CBD5E1;
            font-weight: 700;
            color: #10223D;
            font-size: 14px;
        }
        .portal-btn {
            display: inline-block;
            background: #10223D;
            color: #FAF6F0 !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            margin: 20px 0;
            text-align: center;
        }
        .checklist-box {
            background: #F1F5F9;
            border-radius: 8px;
            padding: 16px 20px;
            margin-top: 24px;
            font-size: 13px;
            color: #475569;
        }
        .checklist-box ol {
            margin: 8px 0 0;
            padding-left: 20px;
        }
        .checklist-box li {
            margin-bottom: 6px;
        }
        .footer {
            background: #F8FAFC;
            padding: 20px 28px;
            border-top: 1px solid #ECE4D8;
            font-size: 12px;
            color: #8C7863;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header" style="background: #10223D;">
            <p>{{ config('app.name', 'CampusHub') }}</p>
            <h1>School Account Onboarding</h1>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">Hello {{ $schoolOwner->name }},</div>
            <p class="intro-text">
                <strong>{{ $school->name }}</strong> has been set up on {{ config('app.name', 'CampusHub') }}. Your admin login details are below.
            </p>

            <!-- Institution Profile -->
            <div class="section-title">School Profile</div>
            <div class="school-profile-box">
                <div class="profile-row">
                    <span class="profile-label">Institution Name:</span>
                    <span class="profile-value">{{ $school->name }}</span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Institution Code:</span>
                    <span class="profile-value">{{ $school->code }}</span>
                </div>
                @if($school->affiliation_code)
                <div class="profile-row">
                    <span class="profile-label">Affiliation / Registration:</span>
                    <span class="profile-value">{{ $school->affiliation_code }}</span>
                </div>
                @endif
                <div class="profile-row">
                    <span class="profile-label">Campus Location:</span>
                    <span class="profile-value">{{ $school->city ?? '' }}{{ $school->city && $school->state ? ', ' : '' }}{{ $school->state ?? 'India' }} (PIN: {{ $school->postal_code ?? 'N/A' }})</span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Active Academic Session:</span>
                    <span class="profile-value">{{ $school->current_session }}</span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Subscription Tier:</span>
                    <span class="profile-value" style="text-transform: capitalize; color: #762E42;">{{ $school->subscription_plan }} License</span>
                </div>
            </div>

            <!-- School Owner Credentials -->
            <div class="section-title">1. School Owner Credentials</div>
            <div class="credential-card">
                <span class="card-badge badge-so">School Owner &bull; Primary Account</span>
                <div class="credential-field"><strong>Name:</strong> {{ $schoolOwner->name }}</div>
                <div class="credential-field"><strong>Login Email:</strong> <span class="cred-val">{{ $schoolOwner->email }}</span></div>
                <div class="credential-field"><strong>Username:</strong> <span class="cred-val">{{ $schoolOwner->username }}</span></div>
                <div class="credential-field"><strong>Password:</strong> <span class="cred-val">{{ $schoolOwnerPlainPassword }}</span></div>
                <div style="font-size: 11.5px; color: #64748B; margin-top: 8px;">
                    Access: Financial reports, fee structures, settlement payouts, subscription renewals.
                </div>
            </div>

            <!-- Account Manager Credentials -->
            <div class="section-title">2. Account Manager Credentials</div>
            <div class="credential-card am-card">
                <span class="card-badge badge-am">Account Manager &bull; Admissions &amp; Credentials</span>
                <div class="credential-field"><strong>Name:</strong> {{ $accountManager->name }}</div>
                <div class="credential-field"><strong>Login Email:</strong> <span class="cred-val">{{ $accountManager->email }}</span></div>
                <div class="credential-field"><strong>Username:</strong> <span class="cred-val">{{ $accountManager->username }}</span></div>
                <div class="credential-field"><strong>Password:</strong> <span class="cred-val">{{ $accountManagerPlainPassword }}</span></div>
                <div style="font-size: 11.5px; color: #64748B; margin-top: 8px;">
                    Access: Student admissions, CSV bulk onboarding, fee collection and receipts, credential distribution.
                </div>
            </div>

            <!-- Direct Login CTA -->
            <div style="text-align: center;">
                <a href="{{ $loginUrl }}" class="portal-btn">Access Your Institutional Portal &rarr;</a>
                <div style="font-size: 12px; color: #64748B;">Portal URL: <code>{{ $loginUrl }}</code></div>
            </div>

            <!-- Getting Started Checklist -->
            <div class="checklist-box">
                <strong style="color: #10223D;">Onboarding Verification Checklist:</strong>
                <ol>
                    <li>Sign in to your portal using the credentials above and change temporary passwords if desired.</li>
                    <li>Verify your school profile, timezone, crest/logo, and fee components in Campus Settings.</li>
                    <li>Your Account Manager can begin admitting students or uploading the bulk student CSV.</li>
                    <li>Configure WhatsApp automated notification channels for daily dunning and attendance alerts.</li>
                </ol>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0 0 4px; font-weight: 600;">{{ config('app.name', 'Lumora School Management') }}</p>
            <p style="margin: 0; color: #94A3B8;">This is a confidential credential dispatch. If you received this in error, please contact support immediately.</p>
        </div>
    </div>
</body>
</html>
