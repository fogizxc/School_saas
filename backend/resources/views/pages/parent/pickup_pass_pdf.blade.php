@php
    $passSchool = $student->school_id ? \App\Models\School::find($student->school_id) : \App\Services\TenantContext::getSchool();
    $schoolName = strtoupper($passSchool?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Gate Security'));
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($passSchool);
    $photoBase64 = \App\Helpers\Qs::imageToBase64($student->user?->photo);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Campus Pickup Pass — {{ $student->user?->name ?? 'Student' }}</title>
    <style>
        @page { size: a4 portrait; margin: 16mm 18mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10.5px;
            color: #1E293B;
            margin: 0;
            padding: 0;
        }
        .pass-frame {
            max-width: 520px;
            margin: 0 auto;
            border: 2px solid #10223D;
        }
        .pass-top {
            background: #10223D;
            color: #FFFFFF;
            padding: 14px 18px;
            text-align: center;
            border-bottom: 3px solid #D5AF62;
        }
        .valid-strip {
            background: #065F46;
            color: #FFFFFF;
            text-align: center;
            padding: 6px 10px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .pass-body { padding: 18px; }
        table { width: 100%; border-collapse: collapse; }
        .info-table td {
            border: 1px solid #CBD5E1;
            padding: 7px 10px;
            font-size: 9.5px;
            background: #F8FAFC;
        }
        .lbl { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #64748B; display: block; margin-bottom: 2px; }
        .token-box {
            margin-top: 14px;
            padding: 12px;
            border: 1.5px dashed #4E0D1B;
            background: #FAF6F0;
            text-align: center;
        }
        .foot {
            border-top: 1px solid #E2E8F0;
            background: #F8FAFC;
            padding: 8px 14px;
            text-align: center;
            font-size: 8.5px;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="pass-frame">
    <div class="pass-top">
        @if($logoBase64)
            <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: 44px; max-width: 44px; object-fit: contain; margin-bottom: 4px;">
        @endif
        <div style="font-size: 14px; font-weight: bold;">{{ $schoolName }}</div>
        <div style="font-size: 9px; color: #D5AF62; text-transform: uppercase; margin-top: 2px;">Authorized Student Pickup Pass</div>
    </div>

    <div class="valid-strip">
        VALID FOR DISMISSAL ON: {{ $today }}
    </div>

    <div class="pass-body">
        <table style="margin-bottom: 14px;">
            <tr>
                <td style="width: 78px; vertical-align: middle;">
                    @if($photoBase64)
                        <img src="{{ $photoBase64 }}" alt="Student" style="width: 68px; height: 78px; object-fit: cover; border: 1.5px solid #10223D;">
                    @else
                        <div style="width: 68px; height: 78px; border: 1px solid #CBD5E1; background: #F1F5F9; text-align: center; padding-top: 28px; font-size: 8px; color: #64748B;">Photo</div>
                    @endif
                </td>
                <td style="padding-left: 10px; vertical-align: middle;">
                    <div style="font-size: 15px; font-weight: bold; color: #10223D;">{{ $student->user?->name ?? 'Student' }}</div>
                    <div style="font-size: 10px; color: #475569; margin-top: 3px;">
                        Class: <strong>{{ $student->my_class?->name ?? 'Class' }} - {{ $student->section?->name ?? 'A' }}</strong><br>
                        Admission No: <strong>{{ $student->adm_no ?? 'N/A' }}</strong> &bull; Blood Group: <strong>{{ $student->user?->blood_group ?? '-' }}</strong>
                    </div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td style="width: 50%;">
                    <span class="lbl">Authorized Guardian</span>
                    <strong>{{ $user->name }}</strong>
                </td>
                <td style="width: 50%;">
                    <span class="lbl">Contact Phone</span>
                    <strong>{{ $user->phone ?: 'Registered Guardian Phone' }}</strong>
                </td>
            </tr>
        </table>

        <div class="token-box">
            <div style="font-size: 8.5px; text-transform: uppercase; color: #64748B; font-weight: bold;">Gate Verification Code</div>
            <div style="font-size: 16px; font-weight: bold; color: #4E0D1B; letter-spacing: 1px; margin-top: 4px;">{{ $token }}</div>
            <div style="margin-top: 8px;">
                <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($token, 36, 1.2, '#10223D') }}" alt="Gate Pass Barcode" style="height: 36px; width: 210px;">
            </div>
            <div style="font-size: 8.5px; color: #475569; margin-top: 4px;">Present this pass code to the school gate desk during dismissal.</div>
        </div>
    </div>

    <div class="foot">
        Single-day gate authorization generated on {{ date('d M Y, h:i A') }} &bull; {{ $schoolName }}
    </div>
</div>
</body>
</html>
