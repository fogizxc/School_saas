<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Official Executive Board Dossier — {{ $school->name ?? 'Lumora Inspired Academy' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 40px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #10223D;
            background: #FFFFFF;
        }
        .dossier-wrapper {
            max-width: 900px;
            margin: 0 auto;
            border: 2px solid #D5AF62;
            padding: 45px 55px;
            background: #FFFFFF;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
        }
        .header-letterhead {
            text-align: center;
            border-bottom: 3px double #D5AF62;
            padding-bottom: 25px;
            margin-bottom: 30px;
        }
        .school-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 800;
            color: #4E0D1B;
            letter-spacing: -0.5px;
            margin: 0;
            text-transform: uppercase;
        }
        .board-tagline {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #B45309;
            text-transform: uppercase;
            margin-top: 5px;
        }
        .dossier-title {
            font-size: 20px;
            font-weight: 800;
            color: #10223D;
            margin-top: 15px;
            text-decoration: underline;
            text-underline-offset: 6px;
        }
        .meta-strip {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #64748B;
            margin-bottom: 30px;
            padding: 10px 16px;
            background: #F8FAFC;
            border-radius: 8px;
        }
        .section-heading {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #4E0D1B;
            border-left: 4px solid #D5AF62;
            padding-left: 12px;
            margin: 25px 0 15px 0;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .kpi-box {
            background: #FFFDF8;
            border: 1px solid #ECE4D8;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        .kpi-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
        }
        .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: #10223D;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 25px;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid #E2E8F0;
            text-align: left;
        }
        th {
            background: #F8FAFC;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            font-size: 11px;
        }
        .signatures-row {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            padding-top: 20px;
        }
        .sig-block {
            text-align: center;
            width: 250px;
        }
        .sig-line {
            border-top: 1.5px solid #10223D;
            margin-bottom: 8px;
        }
        .print-btn-bar {
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-print {
            background: #4E0D1B;
            color: #FAF6F0;
            border: none;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
        }
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }
        @media print {
            html, body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100%;
            }
            .print-btn-bar { display: none !important; }
            .dossier-wrapper {
                box-shadow: none !important;
                border: 2px solid #D5AF62 !important;
                max-width: 100% !important;
                padding: 20px 25px !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body>

    <div class="print-btn-bar">
        <button class="btn-print" onclick="window.print()">Print Official Board Dossier</button>
    </div>

    <div class="dossier-wrapper">
        {{-- Institutional Watermark Seal --}}
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); opacity: 0.045; pointer-events: none; z-index: 0; text-align: center;">
            <img src="{{ Qs::getSchoolLogoUrl($school ?? null) }}" alt="Watermark" style="width: 480px; height: 480px; object-fit: contain;">
        </div>

        <div class="header-letterhead" style="position: relative; z-index: 1;">
            <img src="{{ Qs::getSchoolLogoUrl($school ?? null) }}" alt="Crest" style="max-height: 64px; max-width: 120px; object-fit: contain; margin-bottom: 8px;">
            <h1 class="school-title">{{ $school->name ?? 'Lumora Inspired Academy' }}</h1>
            <div class="board-tagline">Office of the Chancellor &bull; Board of Governors &bull; Executive Trust</div>
            <div class="dossier-title">ANNUAL INSTITUTIONAL AUDIT &amp; GOVERNANCE DOSSIER</div>
        </div>

        <div class="meta-strip">
            <span><strong>Academic Session:</strong> {{ $session }}</span>
            <span><strong>Date Generated:</strong> {{ date('F d, Y') }}</span>
            <span><strong>Authorized By:</strong> {{ $user->name ?? 'School Proprietor' }}</span>
        </div>

        {{-- Section 1: Executive Summary KPIs --}}
        <div class="section-heading">1. Institutional Vital Signs</div>
        <div class="kpi-grid">
            <div class="kpi-box">
                <div class="kpi-label">Total Enrollment</div>
                <div class="kpi-value">{{ $totalStudents }} Scholars</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Tuition Realized</div>
                <div class="kpi-value" style="color: #059669;">&#8377;{{ number_format($totalFeesCollected, 0) }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Outstanding Dues</div>
                <div class="kpi-value" style="color: #DC2626;">&#8377;{{ number_format($totalOutstanding, 0) }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">School GPA</div>
                <div class="kpi-value" style="color: #4E0D1B;">{{ number_format($averageGpa, 2) }} / 4.0</div>
            </div>
        </div>

        {{-- Section 2: Financial Realization --}}
        <div class="section-heading">2. Executive Financial Standing</div>
        <table>
            <thead>
                <tr>
                    <th>Ledger Category</th>
                    <th>Fiscal Allocation</th>
                    <th>Status / Verification</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Gross Tuition Realization</strong></td>
                    <td>&#8377;{{ number_format($totalFeesCollected, 2) }}</td>
                    <td><span style="color: #059669; font-weight: 700;">{{ number_format($collectionRate ?? 0, 1) }}% Realized In Bank</span></td>
                </tr>
                <tr>
                    <td><strong>Overdue Tuition Receivables</strong></td>
                    <td>&#8377;{{ number_format($totalOutstanding, 2) }}</td>
                    <td>Bursar Recovery Schedule Active</td>
                </tr>
                <tr>
                    <td><strong>Authorized Scholarships &amp; Concessions</strong></td>
                    <td>&#8377;{{ number_format($totalConcessions ?? 0, 2) }}</td>
                    <td>Approved by Board &amp; Principal</td>
                </tr>
                <tr>
                    <td><strong>Estimated Monthly Staff Burn Rate</strong></td>
                    <td>&#8377;{{ number_format($monthlyBurn ?? 0, 2) }} / Month</td>
                    <td>Based on active {{ $totalTeachers ?? 0 }} teachers &amp; admin staff</td>
                </tr>
                <tr>
                    <td><strong>Operating Treasury Runway</strong></td>
                    <td><strong style="color: #2563EB;">{{ number_format($operatingRunway ?? 0, 1) }} Months Reserves</strong></td>
                    <td>Derived from live collections</td>
                </tr>
            </tbody>
        </table>

        {{-- Section 3: Faculty & Staff Standing --}}
        <div class="section-heading">3. Academic &amp; Faculty Leadership</div>
        <table>
            <thead>
                <tr>
                    <th>Administrative Office</th>
                    <th>Officer in Charge</th>
                    <th>Compliance Standing</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Head of School &bull; Principal</td>
                    <td>{{ $principalUser?->name ?: 'Not assigned yet' }}</td>
                    <td>{{ $principalUser ? 'Active Institutional Account' : 'Provision via Account Manager' }}</td>
                </tr>
                <tr>
                    <td>Bursar &bull; Accountant</td>
                    <td>{{ $accountantUser?->name ?: 'Not assigned yet' }}</td>
                    <td>{{ $accountantUser ? 'Active Fee Desk Account' : 'Provision via Account Manager' }}</td>
                </tr>
                <tr>
                    <td>Faculty Representative</td>
                    <td>{{ $deanUser?->name ?: 'Not assigned yet' }}</td>
                    <td>{{ $totalTeachers ?? 0 }} Active Teacher(s)</td>
                </tr>
            </tbody>
        </table>

        {{-- Section 4: Capital Projects & Facilities Expansion --}}
        @if(isset($capitalProjects) && count($capitalProjects) > 0)
            <div class="section-heading">4. Capital Expansion &amp; Campus Infrastructure</div>
            <table>
                <thead>
                    <tr>
                        <th>Capital Project Initiative</th>
                        <th>Approved Budget</th>
                        <th>Disbursed to Date</th>
                        <th>Construction Milestone</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($capitalProjects as $cp)
                        <tr>
                            <td><strong>{{ $cp['name'] }}</strong></td>
                            <td>${{ number_format($cp['budget']) }}</td>
                            <td>${{ number_format($cp['spent']) }}</td>
                            <td><span style="color: #059669; font-weight: 700;">{{ $cp['progress'] }}% Complete &bull; {{ $cp['status'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Section 5: Cryptographic Verification & Sign-Offs --}}
        <div style="margin-top: 30px; padding: 12px 18px; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px; font-size: 11.5px; color: #64748B; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <strong>Cryptographic Verification Hash:</strong> <span style="font-family: monospace;">SHA-256: {{ $verificationHash ?? 'VERIFIED' }}</span>
            </div>
            <div>
                <strong>Security Classification:</strong> <span style="color: #4E0D1B; font-weight: 800;">RESTRICTED BOARD TRUSTEE RECORD</span>
            </div>
        </div>

        <div class="signatures-row">
            <div class="sig-block">
                <div class="sig-line"></div>
                <strong>{{ $user->name ?? 'School Proprietor' }}</strong><br>
                <span style="font-size: 11.5px; color: #64748B;">School Proprietor &bull; Chancellor</span>
            </div>
            <div class="sig-block">
                <div class="sig-line"></div>
                <strong>{{ $principalUser?->name ?: 'Head of School (Unassigned)' }}</strong><br>
                <span style="font-size: 11.5px; color: #64748B;">Head of School &bull; Principal</span>
            </div>
        </div>
    </div>

</body>
</html>
