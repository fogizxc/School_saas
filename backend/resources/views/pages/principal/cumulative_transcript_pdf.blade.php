@php
    $st = $transcript['student'] ?? null;
    $trSchool = $st?->school_id ? \App\Models\School::find($st->school_id) : \App\Services\TenantContext::getSchool();
    $schoolName = strtoupper($trSchool?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Academic Registry'));
    $schoolAddress = $trSchool?->address ?: \App\Helpers\Qs::getSetting('address');
    $schoolPhone = $trSchool?->phone ?: \App\Helpers\Qs::getSetting('phone');
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($trSchool);
    $principalSig = \App\Helpers\Qs::getSchoolPrincipalSignatureBase64($trSchool);
    $sealBase64 = \App\Helpers\Qs::getSchoolSealStampBase64($trSchool);
    $principalName = $trSchool?->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name') ?: 'Principal / Registrar');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Cumulative Academic Transcript — {{ $st?->user?->name ?? 'Student' }}</title>
    <style>
        @page { size: a4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1E293B;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .head-table { border-bottom: 2px solid #10223D; margin-bottom: 12px; }
        .head-table td { padding-bottom: 10px; vertical-align: middle; }
        .title-band {
            background: #FAF6F0;
            border: 1px solid #D5AF62;
            padding: 6px 10px;
            text-align: center;
            font-weight: bold;
            color: #4E0D1B;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .bio-table { margin-bottom: 14px; background: #F8FAFC; }
        .bio-table td { border: 1px solid #CBD5E1; padding: 6px 8px; font-size: 9.5px; }
        .session-head {
            background: #10223D;
            color: #FFFFFF;
            padding: 6px 10px;
            font-size: 10px;
            font-weight: bold;
            margin-top: 10px;
        }
        .marks-table { margin-bottom: 12px; }
        .marks-table th {
            background: #F1F5F9;
            color: #10223D;
            border: 1px solid #CBD5E1;
            padding: 5px 8px;
            font-size: 9px;
            text-transform: uppercase;
            text-align: left;
        }
        .marks-table td {
            border: 1px solid #CBD5E1;
            padding: 5px 8px;
            font-size: 9.5px;
        }
        .sig-table { margin-top: 20px; }
        .sig-table td { width: 33.33%; text-align: center; vertical-align: bottom; font-size: 8.5px; color: #475569; }
        .sig-line { border-top: 1px solid #334155; width: 160px; margin: 5px auto 3px auto; }
        .foot-note { margin-top: 14px; border-top: 1px solid #E2E8F0; padding-top: 6px; text-align: center; font-size: 8.5px; color: #64748B; }
    </style>
</head>
<body>
    <table class="head-table">
        <tr>
            <td style="width: 60px;">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo" style="max-width: 52px; max-height: 52px; object-fit: contain;">
                @endif
            </td>
            <td style="padding-left: 10px;">
                <div style="font-size: 15px; font-weight: bold; color: #10223D;">{{ $schoolName }}</div>
                <div style="font-size: 8.5px; color: #475569;">
                    Office of Academic Records
                    @if($schoolAddress) &bull; {{ $schoolAddress }} @endif
                    @if($schoolPhone) &bull; {{ $schoolPhone }} @endif
                </div>
            </td>
            <td style="width: 170px; text-align: right;">
                <div style="font-size: 8px; color: #64748B; text-transform: uppercase;">Verification Code</div>
                <div style="font-size: 10px; font-weight: bold; color: #4E0D1B;">{{ $transcript['verification_code'] }}</div>
            </td>
        </tr>
    </table>

    <div class="title-band">Cumulative Multi-Year Academic Transcript</div>

    <table class="bio-table">
        <tr>
            <td><strong>Student Name:</strong> {{ $st?->user?->name ?? 'Student' }}</td>
            <td><strong>Admission No:</strong> {{ $st?->adm_no ?? 'N/A' }}</td>
            <td><strong>Current Class:</strong> {{ $st?->my_class?->name ?? 'Graduated' }}</td>
        </tr>
        <tr>
            <td><strong>Cumulative GPA:</strong> {{ number_format((float) $transcript['cumulative_gpa'], 2) }} / 4.0</td>
            <td><strong>Cumulative Average:</strong> {{ $transcript['cumulative_average'] }}%</td>
            <td><strong>Date Issued:</strong> {{ date('d M Y') }}</td>
        </tr>
    </table>

    @forelse($transcript['history'] as $record)
        <div class="session-head">
            Session {{ $record['session'] }} &mdash; {{ $record['class_name'] }} &bull; Average: {{ $record['average'] }}% ({{ $record['status'] }})
        </div>
        <table class="marks-table">
            <thead>
                <tr>
                    <th style="width: 55%;">Subject</th>
                    <th style="width: 22%; text-align: center;">Score (%)</th>
                    <th style="width: 23%; text-align: center;">Grade</th>
                </tr>
            </thead>
            <tbody>
                @forelse($record['subjects'] as $sub)
                    <tr>
                        <td>{{ $sub['subject'] }}</td>
                        <td style="text-align: center;"><strong>{{ $sub['score'] }}%</strong></td>
                        <td style="text-align: center;"><strong>{{ $sub['grade'] }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align: center; color: #64748B;">No subject marks recorded for this session.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @empty
        <p style="text-align: center; padding: 18px; color: #64748B; border: 1px dashed #CBD5E1;">
            No prior historical examination records found for this student.
        </p>
    @endforelse

    <table class="sig-table">
        <tr>
            <td>
                <div style="height: 26px;"></div>
                <div class="sig-line"></div>
                <strong>School Registrar</strong>
            </td>
            <td>
                @if($sealBase64)
                    <img src="{{ $sealBase64 }}" alt="Seal" style="max-height: 44px; max-width: 100px; object-fit: contain;">
                @else
                    <div style="border: 1px solid #D5AF62; padding: 4px 8px; display: inline-block; font-size: 8px; color: #4E0D1B;">SCHOOL SEAL</div>
                @endif
            </td>
            <td>
                @if($principalSig)
                    <img src="{{ $principalSig }}" alt="Principal Signature" style="max-height: 26px; max-width: 120px; object-fit: contain;">
                @else
                    <div style="height: 26px;"></div>
                @endif
                <div class="sig-line"></div>
                <strong>{{ $principalName }}</strong><br>
                <span style="font-size: 7.5px;">Principal / Head of School</span>
            </td>
        </tr>
    </table>

    <div class="foot-note">
        Issued by {{ $schoolName }} &bull; Reference Code: {{ $transcript['verification_code'] }}
    </div>
</body>
</html>
