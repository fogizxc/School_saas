<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Official Certificate — {{ $cert->certificate_no }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 10mm 12mm;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11.5px;
            color: #10223D;
            line-height: 1.5;
            margin: 0;
            padding: 0;
            background-color: #FFFFFF;
        }

        .cert-container {
            max-width: 780px;
            margin: 0 auto;
            position: relative;
            padding: 24px 28px;
            border: 8px double #D5AF62;
            box-sizing: border-box;
            background-color: #FFFFFF;
        }

        /* Institutional Watermark */
        .cert-watermark {
            position: absolute;
            top: 250px;
            left: 50%;
            margin-left: -210px;
            width: 420px;
            height: 420px;
            opacity: 0.055;
            z-index: -100;
            text-align: center;
        }
        .cert-watermark img {
            width: 420px;
            height: 420px;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #D5AF62;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .school-name {
            font-size: 20px;
            font-weight: bold;
            color: #4E0D1B;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .school-subtitle {
            font-size: 9.5px;
            color: #64748B;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-top: 3px;
        }

        .cert-title-box {
            text-align: center;
            margin: 18px 0;
        }

        .cert-badge {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748B;
            letter-spacing: 2px;
        }

        .cert-title {
            font-size: 20px;
            font-weight: bold;
            color: #10223D;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: 4px;
            margin-bottom: 6px;
        }

        .cert-meta-pill {
            background-color: #FAF6F0;
            border: 1px solid #CBD5E1;
            padding: 3px 10px;
            font-size: 9.5px;
            font-weight: bold;
            display: inline-block;
            border-radius: 4px;
        }

        .cert-body {
            font-size: 13.5px;
            line-height: 1.9;
            color: #2D2D2D;
            margin: 22px 10px;
            text-align: justify;
        }

        .highlight-student {
            font-size: 15.5px;
            color: #4E0D1B;
            font-weight: bold;
            border-bottom: 1.5px dotted #4E0D1B;
        }

        .conduct-badge {
            background-color: #ECFDF5;
            color: #065F46;
            border: 1px solid #10B981;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            font-size: 11px;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        .signature-table td {
            vertical-align: bottom;
            text-align: center;
            font-size: 9.5px;
            padding: 0 10px;
        }

        .sig-space {
            font-style: italic;
            color: #4E0D1B;
            font-size: 15px;
            height: 25px;
        }

        .sig-line {
            border-top: 1.5px solid #10223D;
            width: 170px;
            margin: 0 auto 3px auto;
        }

        .security-badge {
            border: 1.5px solid #D5AF62;
            border-radius: 4px;
            padding: 4px 6px;
            display: inline-block;
            text-align: center;
        }

        .cert-footer-note {
            text-align: center;
            font-size: 8px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 6px;
            margin-top: 24px;
        }
    </style>
</head>
<body>

    <div class="cert-container">
        <!-- Institutional Watermark Logo -->
        <div class="cert-watermark">
            <img src="{{ $logoPath }}" alt="Watermark">
        </div>

        <!-- Institutional Header Table -->
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 70px; vertical-align: middle;">
                    <img src="{{ $crestPath }}" width="58" height="58" alt="Crest" style="object-fit: contain;">
                </td>
                <td style="vertical-align: middle; text-align: left; padding-left: 12px;">
                    <div class="school-name">{{ strtoupper(\App\Helpers\Qs::getSetting('system_name') ?: 'Lumora Academy of Excellence') }}</div>
                    <div class="school-subtitle">OFFICE OF THE HEAD OF SCHOOL & REGISTRAR &bull; ACCREDITED INTERNATIONAL COHORT</div>
                    <div class="school-subtitle" style="font-size: 8.5px; color: #718096; font-weight: normal;">
                        {{ \App\Helpers\Qs::getSetting('address') ?: '' }} @if(\App\Helpers\Qs::getSetting('phone')) &bull; Contact: {{ \App\Helpers\Qs::getSetting('phone') }} @endif @if(\App\Helpers\Qs::getSetting('system_email')) &bull; {{ \App\Helpers\Qs::getSetting('system_email') }} @endif
                    </div>
                </td>
                <td style="width: 90px; text-align: right; vertical-align: middle;">
                    <div class="security-badge">
                        <div style="font-size: 7.5px; font-weight: bold; color: #D5AF62; text-transform: uppercase;">SEAL CODE</div>
                        <div style="font-size: 10px; font-weight: bold; color: #10223D;">{{ $cert->verification_code }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Certificate Title Banner -->
        <div class="cert-title-box">
            <div class="cert-badge">Official Institutional Certification</div>
            <div class="cert-title">{{ str_replace('_', ' ', strtoupper($cert->certificate_type)) }}</div>
            <div class="cert-meta-pill">
                Certificate No: <strong>{{ $cert->certificate_no }}</strong> &bull; Date of Issue: <strong>{{ \Carbon\Carbon::parse($cert->issued_date)->format('F d, Y') }}</strong>
            </div>
        </div>

        <!-- Testimonial Body -->
        <div class="cert-body">
            <p style="margin-bottom: 14px;">
                This is to officially certify that 
                <span class="highlight-student">{{ strtoupper($cert->student->user->name ?? 'Enrolled Scholar') }}</span>, 
                bearing Admission Registry Number 
                <strong style="color: #10223D;">{{ $cert->student->adm_no ?? 'LUM-REG-001' }}</strong>, 
                has been a bona fide student of this institution enrolled in 
                <strong style="color: #10223D;">{{ $cert->student->my_class->name ?? 'Grade Cohort' }} ({{ $cert->student->section->name ?? 'A' }})</strong> 
                under Academic Session <strong>{{ \App\Helpers\Qs::getCurrentSession() }}</strong>.
            </p>

            <p style="margin-bottom: 14px;">
                During the period of enrollment, the scholar's general conduct, moral rectitude, and disciplinary standing have been assessed by the Academic Faculty as: 
                <span class="conduct-badge">{{ strtoupper($cert->conduct_rating ?? 'EXEMPLARY') }}</span>.
            </p>

            <p style="margin-bottom: 14px;">
                <strong>Reason for Certificate Issuance / Transfer Destination:</strong><br>
                <span style="font-style: italic; color: #4B5563;">
                    "{{ $cert->reason ?: 'Higher educational matriculation upon completion of prescribed curricular milestones.' }}"
                    "{{ $cert->reason_for_leaving ?: 'Higher educational matriculation upon completion of prescribed curricular milestones.' }}"
                </span>
            </p>

            <p style="margin-bottom: 0;">
                All institutional dues, library assets, and bursary financial obligations up to the date of release have been fully reconciled and verified. The administration confers our warmest commendations for all future endeavors.
            </p>
        </div>

        <!-- Signatures & Official Validation -->
        <table class="signature-table">
            <tr>
                <td style="width: 35%;">
                    <div class="sig-space">Registrar Signature</div>
                    <div class="sig-line"></div>
                    <div style="font-weight: bold; color: #10223D;">Academic Registry Officer</div>
                    <div style="font-size: 8px; color: #64748B;">Records & Matriculation Desk</div>
                </td>
                <td style="width: 30%;">
                    <div style="border: 2px solid #059669; border-radius: 4px; padding: 5px; display: inline-block;">
                        <div style="font-size: 8px; font-weight: bold; color: #059669; text-transform: uppercase;">CRYPTOGRAPHICALLY VERIFIED</div>
                        <div style="font-size: 7px; color: #10223D;">SECURITY KEY: {{ $cert->verification_code }}</div>
                    </div>
                </td>
                <td style="width: 35%;">
                    @php $principalSigner = \App\Helpers\Qs::getSetting('principal_name') ?: 'Principal'; @endphp
                    <div class="sig-space">{{ $principalSigner }}</div>
                    <div class="sig-line"></div>
                    <div style="font-weight: bold; color: #10223D;">{{ $principalSigner }}</div>
                    <div style="font-size: 8px; color: #64748B;">Head of School &amp; Principal</div>
                </td>
            </tr>
        </table>

        <div class="cert-footer-note">
            This document is a certified legal record issued by {{ strtoupper(\App\Helpers\Qs::getSetting('system_name') ?: 'Lumora Academy') }} Academic Registry. Digital verification valid at {{ url('/certificates/verify/' . $cert->verification_code) }}.
        </div>
    </div>

</body>
</html>
