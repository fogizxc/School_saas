<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Portal Access Credentials</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #FAF8F5;
            margin: 0;
            padding: 24px;
            color: #181613;
            line-height: 1.5;
        }
        .email-container {
            max-width: 620px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(24, 22, 19, 0.05);
            border: 1px solid #E5DFD5;
        }
        .header {
            background: #181613;
            padding: 32px 28px;
            color: #FAF8F5;
            text-align: left;
            border-bottom: 2px solid #D5AF62;
        }
        .header .school-crest {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #D5AF62;
            margin-bottom: 4px;
        }
        .header h1 {
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #FFFFFF;
        }
        .header p {
            margin: 0;
            font-size: 13px;
            color: #A9A49C;
        }
        .content {
            padding: 28px;
        }
        .greeting {
            font-size: 15px;
            font-weight: 600;
            color: #181613;
            margin-bottom: 12px;
        }
        .intro-text {
            font-size: 13.5px;
            color: #636059;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .card-cred {
            background: #FAF8F5;
            border: 1px solid #E5DFD5;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .card-cred-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #E5DFD5;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .card-cred-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #181613;
        }
        .card-cred-badge {
            font-size: 11px;
            font-weight: 600;
            background: #181613;
            color: #FFFFFF;
            padding: 3px 8px;
            border-radius: 4px;
        }
        .cred-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            font-size: 13px;
            border-bottom: 1px dashed #ECE7E0;
        }
        .cred-row:last-child {
            border-bottom: none;
        }
        .cred-label {
            color: #636059;
            font-size: 12.5px;
        }
        .cred-value {
            font-weight: 600;
            color: #181613;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
        .login-btn-wrap {
            text-align: center;
            margin: 28px 0 20px;
        }
        .login-btn {
            background: #181613;
            color: #FFFFFF !important;
            padding: 12px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-block;
            letter-spacing: -0.01em;
        }
        .security-notice {
            background: #FFFDF8;
            border: 1px solid #EAD8B5;
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 12px;
            color: #7A5310;
            margin-top: 24px;
            line-height: 1.5;
        }
        .footer {
            border-top: 1px solid #E5DFD5;
            padding: 20px 28px;
            text-align: center;
            font-size: 11.5px;
            color: #8A867E;
            background: #FAF8F5;
        }
    </style>
</head>
<body>
    <div class="email-container">
        {{-- Header --}}
        <div class="header">
            <div class="school-crest">{{ $school->name ?? 'Institutional Portal' }}</div>
            <h1>Official Portal Access Credentials</h1>
            <p>Academic Session: {{ $studentRecord->session ?? 'Current Session' }} &bull; Issued by the Office of Accounts</p>
        </div>

        {{-- Content --}}
        <div class="content">
            <div class="greeting">Dear {{ $recipientName }},</div>
            <div class="intro-text">
                Welcome to <strong>{{ $school->name }}</strong>. Your secure institutional portal access credentials for your ward and your Parent/Guardian dashboard have been generated. You may access academic records, live attendance, term fee statements, digital receipts, and institutional notices.
            </div>

            {{-- 1. Student Portal Credentials Card --}}
            <div class="card-cred">
                <div class="card-cred-header">
                    <span class="card-cred-title">Student Portal Access</span>
                    <span class="card-cred-badge">Scholar Account</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Student Name:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $studentUser->name }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Admission Number:</span>
                    <span class="cred-value">{{ $studentRecord->adm_no }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Class & Section:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $studentRecord->my_class?->name ?? 'Class' }} - {{ $studentRecord->section?->name ?? 'A' }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Student Login ID (Email):</span>
                    <span class="cred-value">{{ $studentUser->email ?: $studentUser->username }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Initial Password (DOB DDMMYYYY):</span>
                    <span class="cred-value" style="color: #9E2A2B;">{{ $studentPassword }}</span>
                </div>
                @if(!empty($extraWards))
                    @foreach($extraWards as $ward)
                        <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #E5DFD5;">
                            <div class="cred-row">
                                <span class="cred-label">Linked Sibling Name:</span>
                                <span class="cred-value" style="font-family: inherit;">{{ $ward['name'] }}</span>
                            </div>
                            <div class="cred-row">
                                <span class="cred-label">Admission Number:</span>
                                <span class="cred-value">{{ $ward['adm_no'] }}</span>
                            </div>
                            <div class="cred-row">
                                <span class="cred-label">Class &amp; Section:</span>
                                <span class="cred-value" style="font-family: inherit;">{{ $ward['class_name'] }} - {{ $ward['section_name'] }}</span>
                            </div>
                            <div class="cred-row">
                                <span class="cred-label">Student Login ID (Email):</span>
                                <span class="cred-value">{{ $ward['login'] }}</span>
                            </div>
                            <div class="cred-row">
                                <span class="cred-label">Initial Password (DOB DDMMYYYY):</span>
                                <span class="cred-value" style="color: #9E2A2B;">{{ $ward['password'] }}</span>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- 2. Parent / Guardian Portal Credentials Card --}}
            <div class="card-cred">
                <div class="card-cred-header">
                    <span class="card-cred-title">Parent Guardian Portal Access</span>
                    <span class="card-cred-badge">Family Dashboard</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Guardian Name:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $parentUser?->name ?? $recipientName }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Linked Ward:</span>
                    <span class="cred-value" style="font-family: inherit;">{{ $studentUser->name }} (Adm: {{ $studentRecord->adm_no }})</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Parent Login ID (Phone No):</span>
                    <span class="cred-value">{{ $parentUser?->phone ?: ($parentUser?->username ?? $recipientEmail) }}</span>
                </div>
                <div class="cred-row">
                    <span class="cred-label">Initial Password:</span>
                    <span class="cred-value" style="color: #9E2A2B;">{{ $parentPassword }}</span>
                </div>
            </div>

            {{-- Direct Login Action --}}
            <div class="login-btn-wrap">
                <a href="{{ $loginUrl }}" class="login-btn">Sign In to School Portal &rarr;</a>
            </div>

            {{-- Security Advisory --}}
            <div class="security-notice">
                <strong>Important Security Advisory:</strong>
                <ul style="margin: 6px 0 0; padding-left: 18px;">
                    <li>Please change your password immediately upon your first login.</li>
                    <li>Do not disclose or share these credentials with unauthorized persons.</li>
                    <li>If you have multiple children at this school, they are automatically linked to your single parent login dashboard.</li>
                </ul>
            </div>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <div>Office of Central Accounts &bull; {{ $school->name }}</div>
            <div style="margin-top: 4px;">For assistance, please visit the administrative desk or reply directly to this notification.</div>
        </div>
    </div>
</body>
</html>
