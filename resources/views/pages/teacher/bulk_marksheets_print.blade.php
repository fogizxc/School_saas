<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Bulk Marksheets — {{ $classTeacherClass }} ({{ count($students) }} Students)</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            padding: 0;
            background: #E2E8F0;
            color: #10223D;
        }
        .no-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #10223D;
            color: #FFFFFF;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(0,0,0,0.2);
        }
        .btn-print {
            background: #D5AF62;
            color: #10223D;
            border: none;
            padding: 8px 20px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        .btn-print:hover {
            background: #F3C623;
            transform: translateY(-1px);
        }
        .btn-back {
            background: rgba(255,255,255,0.15);
            color: #FFFFFF;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-right: 12px;
        }
        .btn-pdf {
            background: #4E0D1B;
            color: #FAF6F0;
            border: 1px solid #D5AF62;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-right: 12px;
        }
        .sheets-container {
            max-width: 900px;
            margin: 30px auto;
        }
        .marksheet-page {
            background: #FFFFFF;
            width: 100%;
            min-height: 1120px;
            padding: 36px 40px;
            margin-bottom: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: relative;
        }
        .school-header-table {
            width: 100%;
            border-bottom: 2.5px solid #4E0D1B;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .school-name {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #4E0D1B;
            letter-spacing: -0.3px;
        }
        .report-title-pill {
            background-color: #FAF6F0;
            border: 1.5px solid #D5AF62;
            color: #10223D;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            padding: 7px 12px;
            margin-bottom: 16px;
            border-radius: 8px;
            letter-spacing: 0.5px;
        }
        .student-bio-table {
            width: 100%;
            background-color: #FAF6F0;
            border: 1px solid #E2E8F0;
            border-collapse: collapse;
            margin-bottom: 16px;
            border-radius: 8px;
            overflow: hidden;
        }
        .student-bio-table td {
            padding: 7px 12px;
            font-size: 12px;
            border: 1px solid #ECE4D8;
        }
        .student-bio-label {
            font-weight: 700;
            color: #4E0D1B;
            width: 18%;
        }
        .student-bio-val {
            font-weight: 600;
            color: #10223D;
            width: 32%;
        }
        .academic-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .academic-table th {
            background-color: #10223D;
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 9px 8px;
            border: 1px solid #10223D;
            text-align: center;
        }
        .academic-table th.text-left {
            text-align: left;
            padding-left: 12px;
        }
        .academic-table td {
            padding: 7px 8px;
            font-size: 11.5px;
            border: 1px solid #CBD5E1;
            text-align: center;
        }
        .academic-table td.text-left {
            text-align: left;
            padding-left: 12px;
        }
        .academic-table tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        .summary-matrix {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .summary-matrix td {
            padding: 8px 12px;
            border: 1px solid #CBD5E1;
            font-size: 12px;
        }
        .summary-header {
            background-color: #FAF6F0;
            font-weight: 700;
            color: #4E0D1B;
        }
        .remarks-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .remarks-table td {
            padding: 10px 12px;
            border: 1px solid #CBD5E1;
            font-size: 11.5px;
            vertical-align: top;
        }
        .sig-space {
            height: 38px;
        }
        .page-footer-note {
            text-align: center;
            font-size: 10px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 8px;
            margin-top: 24px;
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
            .no-print-toolbar {
                display: none !important;
            }
            .sheets-container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .marksheet-page {
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                margin-bottom: 0 !important;
                page-break-after: always !important;
                break-after: page !important;
                min-height: auto !important;
            }
            .marksheet-page:last-child {
                page-break-after: avoid !important;
                break-after: avoid !important;
            }
        }
    </style>
</head>
<body>

    <!-- Top Non-Print Action Bar -->
    <div class="no-print-toolbar">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('teacher.classes') }}" class="btn-back">&larr; Back to My Classes</a>
            <span style="font-size: 14px; font-weight: 700;">Bulk Class Marksheets — {{ $classTeacherClass }} ({{ count($students) }} Enrolled Students)</span>
        </div>
        <div style="display: flex; align-items: center;">
            <a href="{{ route('teacher.classes.bulk_marksheets_pdf') }}" class="btn-pdf">
                Download PDF
            </a>
            <button onclick="window.print()" class="btn-print">
                Print All Marksheets ({{ count($students) }} Pages)
            </button>
        </div>
    </div>

    <div class="sheets-container">
        @foreach($students as $st)
            <div class="marksheet-page">
                {{-- Institutional Watermark Logo --}}
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); opacity: 0.05; pointer-events: none; z-index: 0; text-align: center;">
                    <img src="{{ Qs::getSchoolLogoUrl($school ?? null) }}" alt="Watermark" style="width: 450px; height: 450px; object-fit: contain;">
                </div>
                <!-- Institutional Header -->
                <table class="school-header-table" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 75px; vertical-align: middle;">
                            <img src="{{ Qs::getSchoolLogoUrl($school ?? null) }}" width="62" height="62" alt="Crest" style="object-fit: contain;">
                        </td>
                        <td style="vertical-align: middle; text-align: left; padding-left: 14px;">
                            <div class="school-name">{{ $school->name ?? 'Greenwood International School' }}</div>
                            <div style="font-size: 11px; color: #555555; margin-top: 2px;">Accredited Excellence in Primary & Secondary Education • Academic Session: {{ $sessionYear }}</div>
                            <div style="font-size: 10px; color: #888888; margin-top: 1px;">Lumora Education Complex, Administrative Block • www.lumora.edu</div>
                        </td>
                        <td style="width: 130px; text-align: right; vertical-align: middle;">
                            <div style="border: 2px solid #D5AF62; background: #FAF6F0; padding: 6px 10px; text-align: center; border-radius: 8px;">
                                <div style="font-size: 9px; font-weight: 800; color: #4E0D1B; text-transform: uppercase;">Class Position</div>
                                <div style="font-size: 20px; font-weight: 800; color: #10223D;">{{ $st['rank'] }}<span style="font-size: 11px; font-weight: 600; color: #64748B;">/{{ count($students) }}</span></div>
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Terminal Report Pill -->
                <div class="report-title-pill">
                    OFFICIAL CONTINUOUS ASSESSMENT & TERMINAL EXAMINATION REPORT SHEET — {{ strtoupper($term) }}
                </div>

                <!-- Student Metadata -->
                <table class="student-bio-table" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="student-bio-label">Student Name:</td>
                        <td class="student-bio-val" style="font-size: 13px; color: #4E0D1B;">{{ strtoupper($st['name']) }}</td>
                        <td class="student-bio-label">Admission No:</td>
                        <td class="student-bio-val">{{ $st['adm_no'] }}</td>
                    </tr>
                    <tr>
                        <td class="student-bio-label">Class & Stream:</td>
                        <td class="student-bio-val">{{ $classTeacherClass }}</td>
                        <td class="student-bio-label">Gender & DOB:</td>
                        <td class="student-bio-val">{{ $st['gender'] }} • {{ $st['dob'] }}</td>
                    </tr>
                    <tr>
                        <td class="student-bio-label">Class Teacher:</td>
                        <td class="student-bio-val">{{ $user->name ?? 'Mrs. Sarah Davis' }}</td>
                        <td class="student-bio-label">Attendance Record:</td>
                        <td class="student-bio-val" style="color: #10B981;">{{ $st['attendance_days'] }}</td>
                    </tr>
                </table>

                <!-- Academic Subject Performance Ledger -->
                <table class="academic-table" cellpadding="0" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="text-left" style="width: 28%;">SUBJECT</th>
                            <th style="width: 11%;">CA 1 (20)</th>
                            <th style="width: 11%;">CA 2 (20)</th>
                            <th style="width: 12%;">EXAM (60)</th>
                            <th style="width: 12%;">TOTAL (100)</th>
                            <th style="width: 9%;">GRADE</th>
                            <th class="text-left" style="width: 17%;">REMARKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subjectsList as $sub)
                            @php
                                $sName = $sub['name'];
                                $scoreData = $st['subjects'][$sName] ?? ['ca1' => '-', 'ca2' => '-', 'exam' => '-', 'total' => '-', 'grade' => '-', 'remarks' => '-'];
                            @endphp
                            <tr>
                                <td class="text-left" style="font-weight: 600; color: #10223D;">
                                    {{ $sName }}
                                    <div style="font-size: 9.5px; color: #64748B;">{{ $sub['teacher'] }}</div>
                                </td>
                                <td>{{ $scoreData['ca1'] }}</td>
                                <td>{{ $scoreData['ca2'] }}</td>
                                <td>{{ $scoreData['exam'] }}</td>
                                <td style="font-weight: 800; color: #10223D;">{{ $scoreData['total'] }}</td>
                                <td style="font-weight: 800; color: {{ in_array($scoreData['grade'], ['A+', 'A']) ? '#10B981' : '#2563EB' }};">
                                    {{ $scoreData['grade'] }}
                                </td>
                                <td class="text-left" style="font-size: 10px; color: #475569;">
                                    {{ $scoreData['remarks'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Performance Summary Box -->
                <table class="summary-matrix" cellpadding="0" cellspacing="0">
                    <tr>
                        <td class="summary-header" style="width: 25%;">GRAND TOTAL MARKS:</td>
                        <td style="width: 25%; font-weight: 800; font-size: 13px;">{{ $st['grand_total'] }} / {{ $st['max_total'] }}</td>
                        <td class="summary-header" style="width: 25%;">OVERALL AVERAGE:</td>
                        <td style="width: 25%; font-weight: 800; font-size: 13px; color: #10B981;">{{ $st['average'] }}% (Grade {{ $st['overall_grade'] }})</td>
                    </tr>
                    <tr>
                        <td class="summary-header">CLASS POSITION:</td>
                        <td style="font-weight: 700;">{{ $st['rank'] }} out of {{ count($students) }} Students</td>
                        <td class="summary-header">ACADEMIC STANDING:</td>
                        <td style="font-weight: 700; color: #4E0D1B;">{{ $st['standing'] }}</td>
                    </tr>
                    <tr>
                        <td class="summary-header">CONDUCT & DILIGENCE:</td>
                        <td style="font-weight: 600;">{{ $st['conduct'] }}</td>
                        <td class="summary-header">CUMULATIVE GPA:</td>
                        <td style="font-weight: 700;">{{ $st['gpa'] }} / 4.00</td>
                    </tr>
                </table>

                <!-- Affective and Behavioral Evaluation -->
                <table style="width: 100%; border: 1px solid #CBD5E1; border-collapse: collapse; margin-bottom: 16px; font-size: 10.5px;" cellpadding="0" cellspacing="0">
                    <tr style="background: #FAF6F0; font-weight: 700; color: #4E0D1B;">
                        <td style="padding: 6px 10px; border: 1px solid #CBD5E1;">Punctuality: A</td>
                        <td style="padding: 6px 10px; border: 1px solid #CBD5E1;">Neatness: A</td>
                        <td style="padding: 6px 10px; border: 1px solid #CBD5E1;">Class Participation: A+</td>
                        <td style="padding: 6px 10px; border: 1px solid #CBD5E1;">Leadership: A</td>
                        <td style="padding: 6px 10px; border: 1px solid #CBD5E1;">Peer Cooperation: A</td>
                    </tr>
                </table>

                <!-- Official Endorsements & Signatures -->
                <table class="remarks-table" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="width: 50%;">
                            <strong style="color: #4E0D1B;">CLASS TEACHER'S REMARKS:</strong>
                            <div style="margin-top: 6px; font-style: italic; color: #334155; min-height: 34px;">
                                "{{ $st['teacher_remarks'] }}"
                            </div>
                            <div class="sig-space"></div>
                            <div style="border-top: 1px dashed #94A3B8; padding-top: 4px; font-size: 10px; color: #64748B;">
                                <strong>{{ $user->name ?? 'Mrs. Sarah Davis' }}</strong> • Form Tutor Signature & Date
                            </div>
                        </td>
                        <td style="width: 50%;">
                            <strong style="color: #4E0D1B;">PRINCIPAL'S ENDORSEMENT:</strong>
                            <div style="margin-top: 6px; font-style: italic; color: #334155; min-height: 34px;">
                                "{{ $st['principal_remarks'] }}"
                            </div>
                            <div class="sig-space"></div>
                            <div style="border-top: 1px dashed #94A3B8; padding-top: 4px; font-size: 10px; color: #64748B;">
                                <strong>Dr. Christopher Jenkins, Ed.D</strong> • Head of School & Official Stamp
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Page Footer -->
                <div class="page-footer-note">
                    Page {{ $loop->iteration }} of {{ count($students) }} • Student Record: {{ $st['adm_no'] }} ({{ $st['name'] }}) • Generated from Lumora School Management System • Official Academic Transcript
                </div>
            </div>
        @endforeach
    </div>

</body>
</html>
