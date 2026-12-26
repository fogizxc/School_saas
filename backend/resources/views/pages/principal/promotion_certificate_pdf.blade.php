@php
    $certSchool = $school ?? \App\Services\TenantContext::getSchool();
    $schoolName = strtoupper($certSchool?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Registry'));
    $schoolAddress = $certSchool?->address ?: \App\Helpers\Qs::getSetting('address');
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($certSchool);
    $principalSig = \App\Helpers\Qs::getSchoolPrincipalSignatureBase64($certSchool);
    $sealBase64 = \App\Helpers\Qs::getSchoolSealStampBase64($certSchool);
    $principalName = $certSchool?->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name') ?: 'Head of School');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Academic Advancement Certificate — {{ $certificate['code'] }}</title>
    <style>
        @page { size: a4 portrait; margin: 14mm 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #1E293B;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        .cert-box {
            border: 6px double #D5AF62;
            padding: 28px 32px;
            background: #FFFFFF;
        }
        .head {
            text-align: center;
            border-bottom: 2px solid #D5AF62;
            padding-bottom: 14px;
            margin-bottom: 22px;
        }
        .school-title { font-size: 18px; font-weight: bold; color: #4E0D1B; margin-top: 6px; }
        .doc-title { font-size: 15px; font-weight: bold; color: #10223D; text-transform: uppercase; letter-spacing: 1px; margin-top: 6px; }
        .body-text { text-align: center; margin: 18px 8px; }
        .student-name {
            font-size: 22px;
            font-weight: bold;
            color: #10223D;
            border-bottom: 1.5px dotted #4E0D1B;
            display: inline-block;
            padding: 4px 18px;
            margin: 10px 0;
        }
        .status-pill {
            display: inline-block;
            background: #10223D;
            color: #D5AF62;
            border: 1.5px solid #D5AF62;
            padding: 6px 20px;
            font-size: 12px;
            font-weight: bold;
            margin: 14px 0;
        }
        table.sig-table { width: 100%; border-collapse: collapse; margin-top: 34px; }
        table.sig-table td { width: 33.33%; text-align: center; vertical-align: bottom; font-size: 9px; color: #475569; }
        .sig-line { border-top: 1px solid #334155; width: 150px; margin: 5px auto 3px auto; }
        .meta-foot {
            margin-top: 22px;
            border-top: 1px solid #E2E8F0;
            padding-top: 8px;
            font-size: 8.5px;
            color: #64748B;
        }
        table.meta-table { width: 100%; border-collapse: collapse; }
        table.meta-table td { font-size: 8.5px; color: #64748B; }
    </style>
</head>
<body>
<div class="cert-box">
    <div class="head">
        @if($logoBase64)
            <img src="{{ $logoBase64 }}" alt="Logo" style="max-width: 56px; max-height: 56px; object-fit: contain;">
        @endif
        <div class="school-title">{{ $schoolName }}</div>
        @if($schoolAddress)
            <div style="font-size: 9px; color: #64748B;">{{ $schoolAddress }}</div>
        @endif
        <div class="doc-title">Certificate of Academic Advancement</div>
    </div>

    <div class="body-text">
        <div style="font-size: 10px; text-transform: uppercase; color: #64748B; font-weight: bold;">This is to certify that</div>
        <div class="student-name">{{ $certificate['student_name'] }}</div>
        <div style="font-size: 10.5px; color: #475569; margin-bottom: 14px;">
            Admission No: <strong style="color: #10223D;">{{ $certificate['adm_no'] }}</strong>
        </div>

        <p style="margin: 10px 0;">
            having fulfilled the academic requirements for session
            <strong>{{ $certificate['from_session'] }}</strong> in
            <strong>{{ $certificate['from_class'] }}</strong>,
            has been granted the standing of:
        </p>

        <div class="status-pill">{{ $certificate['status'] }}</div>

        <p style="margin: 10px 0;">
            and is admitted into <strong>{{ $certificate['to_class'] }}</strong>
            for academic session <strong>{{ $certificate['to_session'] }}</strong>.
        </p>

        @if(!empty($certificate['grace_reason']))
            <div style="margin: 12px auto; max-width: 460px; padding: 8px 12px; background: #FFFBEB; border: 1px dashed #D97706; font-size: 9.5px;">
                <strong>Principal Grace Note:</strong> {{ $certificate['grace_reason'] }}
            </div>
        @endif
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div style="height: 28px;"></div>
                <div class="sig-line"></div>
                <strong>Academic Dean</strong>
            </td>
            <td>
                @if($sealBase64)
                    <img src="{{ $sealBase64 }}" alt="Seal" style="max-height: 46px; max-width: 100px; object-fit: contain;">
                @else
                    <div style="border: 1.5px solid #D5AF62; padding: 5px 10px; display: inline-block; font-size: 8.5px; color: #4E0D1B; font-weight: bold;">OFFICIAL SEAL</div>
                @endif
            </td>
            <td>
                @if($principalSig)
                    <img src="{{ $principalSig }}" alt="Principal Signature" style="max-height: 28px; max-width: 120px; object-fit: contain;">
                @else
                    <div style="height: 28px;"></div>
                @endif
                <div class="sig-line"></div>
                <strong>{{ $principalName }}</strong>
            </td>
        </tr>
    </table>

    <div class="meta-foot">
        <table class="meta-table">
            <tr>
                <td>Issued Date: <strong>{{ $certificate['issued_at'] }}</strong></td>
                <td style="text-align: center;">Certificate Code: <strong>{{ $certificate['code'] }}</strong></td>
                <td style="text-align: right;">Ref Hash: {{ $certificate['gold_seal_hash'] }}</td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
