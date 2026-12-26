@php
    $schoolName = strtoupper($school?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Board Report'));
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($school ?? null);
    $principalSig = \App\Helpers\Qs::getSchoolPrincipalSignatureBase64($school ?? null);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Institutional Board Dossier — {{ $school?->name ?? 'School' }}</title>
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
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .head-table { border-bottom: 2px solid #D5AF62; }
        .head-table td { padding-bottom: 10px; vertical-align: middle; }
        .meta-strip td {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            font-size: 9px;
            width: 33.33%;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #4E0D1B;
            text-transform: uppercase;
            border-left: 3px solid #D5AF62;
            padding-left: 8px;
            margin: 12px 0 6px 0;
        }
        .kpi-table td {
            border: 1px solid #CBD5E1;
            background: #FAF6F0;
            padding: 8px;
            text-align: center;
            width: 25%;
        }
        .kpi-lbl { font-size: 8px; color: #64748B; text-transform: uppercase; font-weight: bold; display: block; }
        .kpi-val { font-size: 13px; color: #10223D; font-weight: bold; margin-top: 3px; display: block; }
        .data-table th {
            background: #10223D;
            color: #FFFFFF;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            text-align: left;
            border: 1px solid #10223D;
        }
        .data-table td {
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            font-size: 9.5px;
        }
        .sig-table { margin-top: 22px; }
        .sig-table td { width: 50%; text-align: center; vertical-align: bottom; font-size: 9px; color: #475569; }
        .sig-line { border-top: 1px solid #334155; width: 180px; margin: 6px auto 3px auto; }
        .foot-hash {
            margin-top: 10px;
            padding: 7px 10px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            font-size: 8.5px;
            color: #475569;
        }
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
                <div style="font-size: 16px; font-weight: bold; color: #4E0D1B;">{{ $schoolName }}</div>
                <div style="font-size: 9px; color: #475569;">Board of Management &bull; Annual Institutional Audit &amp; Governance Report</div>
            </td>
        </tr>
    </table>

    <table class="meta-strip">
        <tr>
            <td><strong>Academic Session:</strong> {{ $session }}</td>
            <td><strong>Date Generated:</strong> {{ date('d M Y') }}</td>
            <td><strong>Authorized By:</strong> {{ $user->name ?? 'School Owner' }}</td>
        </tr>
    </table>

    <div class="section-title">1. Institutional Summary</div>
    <table class="kpi-table">
        <tr>
            <td><span class="kpi-lbl">Total Enrollment</span><span class="kpi-val">{{ $totalStudents }} Students</span></td>
            <td><span class="kpi-lbl">Fees Collected</span><span class="kpi-val" style="color: #047857;">&#8377;{{ number_format((float) $totalFeesCollected, 0) }}</span></td>
            <td><span class="kpi-lbl">Outstanding Dues</span><span class="kpi-val" style="color: #B91C1C;">&#8377;{{ number_format((float) $totalOutstanding, 0) }}</span></td>
            <td><span class="kpi-lbl">Average GPA</span><span class="kpi-val" style="color: #4E0D1B;">{{ number_format((float) $averageGpa, 2) }} / 4.0</span></td>
        </tr>
    </table>

    <div class="section-title">2. Financial Standing</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Ledger Category</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Gross Fee Realization</strong></td>
                <td>&#8377;{{ number_format((float) $totalFeesCollected, 2) }}</td>
                <td>{{ number_format((float) ($collectionRate ?? 0), 1) }}% Collected</td>
            </tr>
            <tr>
                <td><strong>Pending Fee Receivables</strong></td>
                <td>&#8377;{{ number_format((float) $totalOutstanding, 2) }}</td>
                <td>Bursar Follow-up Active</td>
            </tr>
            <tr>
                <td><strong>Approved Fee Concessions</strong></td>
                <td>&#8377;{{ number_format((float) ($totalConcessions ?? 0), 2) }}</td>
                <td>Authorized by Administration</td>
            </tr>
            <tr>
                <td><strong>Estimated Monthly Staff Burn</strong></td>
                <td>&#8377;{{ number_format((float) ($monthlyBurn ?? 0), 2) }} / Month</td>
                <td>{{ $totalTeachers ?? 0 }} Active Teachers</td>
            </tr>
            <tr>
                <td><strong>Operating Reserve Runway</strong></td>
                <td><strong>{{ number_format((float) ($operatingRunway ?? 0), 1) }} Months</strong></td>
                <td>Derived from recorded collections</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">3. Leadership &amp; Administration</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Office</th>
                <th>Assigned Officer</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Principal / Head of School</td>
                <td>{{ $principalUser?->name ?: 'Unassigned' }}</td>
                <td>{{ $principalUser ? 'Active' : 'Pending Assignment' }}</td>
            </tr>
            <tr>
                <td>Accountant / Bursar</td>
                <td>{{ $accountantUser?->name ?: 'Unassigned' }}</td>
                <td>{{ $accountantUser ? 'Active' : 'Pending Assignment' }}</td>
            </tr>
            <tr>
                <td>Faculty Representative</td>
                <td>{{ $deanUser?->name ?: 'Unassigned' }}</td>
                <td>{{ $totalTeachers ?? 0 }} Teacher(s) Active</td>
            </tr>
        </tbody>
    </table>

    @if(isset($capitalProjects) && count($capitalProjects) > 0)
        <div class="section-title">4. Campus Capital Projects</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Budget</th>
                    <th>Spent</th>
                    <th>Progress</th>
                </tr>
            </thead>
            <tbody>
                @foreach($capitalProjects as $cp)
                    <tr>
                        <td><strong>{{ $cp['name'] }}</strong></td>
                        <td>&#8377;{{ number_format((float) $cp['budget']) }}</td>
                        <td>&#8377;{{ number_format((float) $cp['spent']) }}</td>
                        <td>{{ $cp['progress'] }}% &bull; {{ $cp['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="foot-hash">
        <strong>Verification Digest:</strong> {{ $verificationHash ?? 'VERIFIED' }} &bull; Confidential Institutional Audit Record
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div style="height: 28px;"></div>
                <div class="sig-line"></div>
                <strong>{{ $user->name ?? 'School Owner' }}</strong><br>
                School Proprietor / Trustee
            </td>
            <td>
                @if($principalSig)
                    <img src="{{ $principalSig }}" alt="Principal Signature" style="max-height: 28px; max-width: 120px; object-fit: contain;">
                @else
                    <div style="height: 28px;"></div>
                @endif
                <div class="sig-line"></div>
                <strong>{{ $principalUser?->name ?: 'Principal' }}</strong><br>
                Head of School
            </td>
        </tr>
    </table>
</body>
</html>
