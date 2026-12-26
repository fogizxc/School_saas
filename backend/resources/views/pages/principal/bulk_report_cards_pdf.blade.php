@php
    $schoolName = strtoupper($school?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Examination Registry'));
    $schoolAddress = $school?->address ?: \App\Helpers\Qs::getSetting('address');
    $schoolPhone = $school?->phone ?: \App\Helpers\Qs::getSetting('phone');
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($school ?? null);
    $principalSig = \App\Helpers\Qs::getSchoolPrincipalSignatureBase64($school ?? null);
    $sealBase64 = \App\Helpers\Qs::getSchoolSealStampBase64($school ?? null);
    $principalName = $school?->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name') ?: 'Principal');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Class Report Cards — {{ $targetClass->name ?? 'Class' }}</title>
    <style>
        @page { size: a4 portrait; margin: 11mm 13mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1E293B;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .rc-page {
            page-break-after: always;
            border: 1.5px solid #CBD5E1;
            padding: 16px 18px;
        }
        .rc-page:last-child { page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        .head-table { border-bottom: 2px solid #10223D; margin-bottom: 10px; }
        .head-table td { padding-bottom: 8px; vertical-align: middle; }
        .banner {
            background: #FAF6F0;
            border: 1px solid #D5AF62;
            color: #4E0D1B;
            font-weight: bold;
            text-align: center;
            padding: 4px 8px;
            margin-bottom: 10px;
            font-size: 10px;
            text-transform: uppercase;
        }
        .meta-table td, .marks-table td, .summary-table td {
            border: 1px solid #CBD5E1;
            padding: 5px 7px;
            font-size: 9.5px;
        }
        .meta-table { margin-bottom: 10px; background: #F8FAFC; }
        .marks-table { margin-bottom: 10px; }
        .marks-table th {
            background: #10223D;
            color: #FFFFFF;
            padding: 6px 6px;
            border: 1px solid #10223D;
            font-size: 9px;
            text-transform: uppercase;
            text-align: center;
        }
        .marks-table th.text-left, .marks-table td.text-left { text-align: left; }
        .marks-table td { text-align: center; }
        .summary-table { margin-bottom: 10px; background: #FAF6F0; }
        .remarks-table td {
            border: 1px solid #CBD5E1;
            padding: 7px 9px;
            font-size: 9px;
            vertical-align: top;
            width: 50%;
        }
        .sig-table { margin-top: 14px; }
        .sig-table td { width: 33.33%; text-align: center; vertical-align: bottom; font-size: 8.5px; color: #475569; }
        .sig-line { border-top: 1px solid #334155; width: 150px; margin: 5px auto 3px auto; }
        .foot-note { margin-top: 10px; border-top: 1px solid #E2E8F0; padding-top: 4px; text-align: center; font-size: 8px; color: #64748B; }
    </style>
</head>
<body>
@forelse($dossiers as $d)
    @php
        $st = $d['student'] ?? null;
        $stUser = $st?->user;
    @endphp
    <div class="rc-page">
        <table class="head-table">
            <tr>
                <td style="width: 58px;">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo" style="max-width: 50px; max-height: 50px; object-fit: contain;">
                    @endif
                </td>
                <td style="padding-left: 8px;">
                    <div style="font-size: 14.5px; font-weight: bold; color: #10223D;">{{ $schoolName }}</div>
                    <div style="font-size: 8.5px; color: #475569;">
                        Academic Session: {{ $d['session'] ?? \App\Helpers\Qs::getCurrentSession() }}
                        @if($schoolAddress) &bull; {{ $schoolAddress }} @endif
                        @if($schoolPhone) &bull; {{ $schoolPhone }} @endif
                    </div>
                </td>
                <td style="width: 150px; text-align: right;">
                    <div style="font-size: 8.5px; font-weight: bold; color: #4E0D1B; text-transform: uppercase;">Term Examination</div>
                    <div style="font-size: 10.5px; font-weight: bold; color: #10223D;">{{ $d['exam']?->name ?? 'Annual Assessment' }}</div>
                </td>
            </tr>
        </table>

        <div class="banner">Terminal Academic Report Card &bull; Scale: {{ strtoupper($scale ?? 'cbse') }}</div>

        <table class="meta-table">
            <tr>
                <td><strong>Student:</strong> {{ $stUser?->name ?? 'Student' }}</td>
                <td><strong>Admission No:</strong> {{ $st?->adm_no ?? 'N/A' }}</td>
                <td><strong>Class:</strong> {{ $targetClass->name ?? '' }} @if($st?->section) ({{ $st->section->name }}) @endif</td>
                <td><strong>Attendance:</strong> {{ $d['attendance_rate'] ?? 0 }}%</td>
            </tr>
        </table>

        <table class="marks-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 34%;">Subject</th>
                    <th>Code</th>
                    <th>Theory (70)</th>
                    <th>Pract (30)</th>
                    <th>Total (100)</th>
                    <th>Grade</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($d['subjects'] ?? [] as $sub)
                    <tr>
                        <td class="text-left"><strong>{{ $sub['name'] }}</strong></td>
                        <td>{{ $sub['code'] }}</td>
                        <td>{{ $sub['theory'] }}</td>
                        <td>{{ $sub['practical'] }}</td>
                        <td><strong>{{ $sub['total'] }}</strong></td>
                        <td><strong>{{ $sub['grade'] }}</strong></td>
                        <td>{{ $sub['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="summary-table">
            <tr>
                <td style="text-align: center;"><strong>Grand Total:</strong> {{ $d['total_earned'] ?? 0 }} / {{ $d['total_max'] ?? 0 }}</td>
                <td style="text-align: center;"><strong>Percentage:</strong> {{ $d['percentage'] ?? 0 }}%</td>
                <td style="text-align: center;"><strong>Overall Grade:</strong> {{ $d['overall_grade'] ?? '-' }} ({{ $d['overall_point'] ?? '-' }})</td>
                <td style="text-align: center;"><strong>Status:</strong> {{ $d['promotion_stamp'] ?? 'Evaluated' }}</td>
            </tr>
        </table>

        <table class="remarks-table">
            <tr>
                <td>
                    <strong>Class Teacher Remarks:</strong><br>
                    {{ $d['teacher_remarks'] ?? '' }}
                </td>
                <td>
                    <strong>Principal Remarks:</strong><br>
                    {{ $d['principal_remarks'] ?? '' }}
                </td>
            </tr>
        </table>

        <table class="sig-table">
            <tr>
                <td>
                    <div style="height: 24px;"></div>
                    <div class="sig-line"></div>
                    <strong>Class Teacher</strong>
                </td>
                <td>
                    @if($sealBase64)
                        <img src="{{ $sealBase64 }}" alt="Seal" style="max-height: 40px; max-width: 90px; object-fit: contain;">
                    @else
                        <div style="border: 1px solid #D5AF62; padding: 3px 8px; display: inline-block; font-size: 8px; color: #4E0D1B;">OFFICIAL SEAL</div>
                    @endif
                </td>
                <td>
                    @if($principalSig)
                        <img src="{{ $principalSig }}" alt="Principal Signature" style="max-height: 24px; max-width: 110px; object-fit: contain;">
                    @else
                        <div style="height: 24px;"></div>
                    @endif
                    <div class="sig-line"></div>
                    <strong>{{ $principalName }}</strong>
                </td>
            </tr>
        </table>

        <div class="foot-note">
            Page {{ $loop->iteration }} of {{ count($dossiers) }} &bull; Ref: {{ $d['auth_hash'] ?? '' }} &bull; {{ $schoolName }}
        </div>
    </div>
@empty
    <p style="text-align: center; padding: 30px;">No student records found for this class.</p>
@endforelse
</body>
</html>
