<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Consolidated Class Marksheets — {{ $classTeacherClass }}</title>
    <style>
        @page {
            margin: 10mm 12mm;
            size: a4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #10223D;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .marksheet-page {
            page-break-after: always;
            position: relative;
            min-height: 98%;
        }
        .marksheet-page:last-child {
            page-break-after: avoid;
        }
        .school-header-table {
            width: 100%;
            border-bottom: 2px solid #4E0D1B;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .school-name {
            font-size: 18px;
            font-weight: bold;
            color: #4E0D1B;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .school-subtitle {
            font-size: 10px;
            color: #555555;
            margin-top: 2px;
        }
        .report-title-pill {
            background-color: #FAF6F0;
            border: 1px solid #D5AF62;
            color: #10223D;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            padding: 4px 8px;
            margin-bottom: 12px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .student-bio-table {
            width: 100%;
            background-color: #FAF6F0;
            border: 1px solid #E2E8F0;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .student-bio-table td {
            padding: 5px 8px;
            font-size: 10.5px;
            border: 1px solid #E2E8F0;
        }
        .student-bio-label {
            font-weight: bold;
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
            margin-bottom: 12px;
        }
        .academic-table th {
            background-color: #10223D;
            color: #FFFFFF;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 5px;
            border: 1px solid #10223D;
            text-align: center;
        }
        .academic-table th.text-left {
            text-align: left;
            padding-left: 8px;
        }
        .academic-table td {
            padding: 5px 6px;
            font-size: 10px;
            border: 1px solid #CBD5E1;
            text-align: center;
        }
        .academic-table td.text-left {
            text-align: left;
            padding-left: 8px;
        }
        .academic-table tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        .grade-badge {
            font-weight: bold;
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
        }
        .summary-matrix {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-matrix td {
            padding: 6px 8px;
            border: 1px solid #CBD5E1;
            font-size: 10px;
        }
        .summary-header {
            background-color: #FAF6F0;
            font-weight: bold;
            color: #4E0D1B;
        }
        .remarks-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .remarks-table td {
            padding: 7px 8px;
            border: 1px solid #CBD5E1;
            font-size: 10px;
            vertical-align: top;
        }
        .sig-space {
            height: 30px;
        }
        .page-footer-note {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8.5px;
            color: #888888;
            border-top: 1px solid #E2E8F0;
            padding-top: 4px;
        }
        .pdf-watermark {
            position: absolute;
            top: 260px;
            left: 70px;
            width: 420px;
            height: 420px;
            opacity: 0.055;
            z-index: -100;
            text-align: center;
        }
    </style>
</head>
<body>

    @foreach($students as $st)
        <div class="marksheet-page">
            {{-- Institutional Watermark Seal --}}
            <div class="pdf-watermark">
                @php
                    $wmPath = Qs::getSchoolLogoBase64($school ?? null);
                @endphp
                <img src="{{ $wmPath }}" style="width: 420px; height: 420px;" alt="Watermark">
            </div>

            <!-- Institutional Header -->
            <table class="school-header-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="width: 70px; vertical-align: middle;">
                        <img src="{{ $wmPath }}" width="56" height="56" alt="Crest" style="object-fit: contain;">
                    </td>
                    <td style="vertical-align: middle; text-align: left; padding-left: 10px;">
                        <div class="school-name">{{ $school->name ?? 'Greenwood International School' }}</div>
                        <div class="school-subtitle">Accredited Excellence in Primary & Secondary Education • Academic Session: {{ $sessionYear }}</div>
                        <div class="school-subtitle" style="font-size: 9px; color: #777;">Campus Address: Lumora Education Complex, Administrative Block • www.lumora.edu</div>
                    </td>
                    <td style="width: 100px; text-align: right; vertical-align: middle;">
                        <div style="border: 2px solid #D5AF62; background: #FAF6F0; padding: 4px 6px; text-align: center; border-radius: 4px;">
                            <div style="font-size: 8px; font-weight: bold; color: #4E0D1B; text-transform: uppercase;">Class Rank</div>
                            <div style="font-size: 16px; font-weight: bold; color: #10223D;">{{ $st['rank'] }}<span style="font-size: 10px;">/{{ count($students) }}</span></div>
                        </div>
                    </td>
                </tr>
            </table>

            <!-- Terminal Report Pill -->
            <div class="report-title-pill">
                OFFICIAL CONTINUOUS ASSESSMENT & TERMINAL EXAMINATION MARKSHEET — {{ strtoupper($term) }}
            </div>

            <!-- Student Metadata -->
            <table class="student-bio-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td class="student-bio-label">Student Name:</td>
                    <td class="student-bio-val" style="font-size: 12px; color: #4E0D1B;">{{ strtoupper($st['name']) }}</td>
                    <td class="student-bio-label">Admission No:</td>
                    <td class="student-bio-val">{{ $st['adm_no'] }}</td>
                </tr>
                <tr>
                    <td class="student-bio-label">Class / Stream:</td>
                    <td class="student-bio-val">{{ $classTeacherClass }}</td>
                    <td class="student-bio-label">Gender / DOB:</td>
                    <td class="student-bio-val">{{ $st['gender'] }} • {{ $st['dob'] }}</td>
                </tr>
                <tr>
                    <td class="student-bio-label">Class Teacher:</td>
                    <td class="student-bio-val">{{ $user->name ?? 'Mrs. Sarah Davis' }}</td>
                    <td class="student-bio-label">Attendance:</td>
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
                        <th style="width: 8%;">GRADE</th>
                        <th class="text-left" style="width: 18%;">TEACHER REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subjectsList as $sub)
                        @php
                            $sName = $sub['name'];
                            $scoreData = $st['subjects'][$sName] ?? ['ca1' => '-', 'ca2' => '-', 'exam' => '-', 'total' => '-', 'grade' => '-', 'remarks' => '-'];
                        @endphp
                        <tr>
                            <td class="text-left font-weight-bold" style="font-weight: 600; color: #10223D;">
                                {{ $sName }}
                                <div style="font-size: 8px; color: #777;">{{ $sub['teacher'] }}</div>
                            </td>
                            <td>{{ $scoreData['ca1'] }}</td>
                            <td>{{ $scoreData['ca2'] }}</td>
                            <td>{{ $scoreData['exam'] }}</td>
                            <td style="font-weight: bold; color: #10223D;">{{ $scoreData['total'] }}</td>
                            <td style="font-weight: bold; color: {{ in_array($scoreData['grade'], ['A+', 'A']) ? '#10B981' : '#2563EB' }};">
                                {{ $scoreData['grade'] }}
                            </td>
                            <td class="text-left" style="font-size: 8.5px; color: #444;">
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
                    <td style="width: 25%; font-weight: bold; font-size: 11px;">{{ $st['grand_total'] }} / {{ $st['max_total'] }}</td>
                    <td class="summary-header" style="width: 25%;">OVERALL AVERAGE:</td>
                    <td style="width: 25%; font-weight: bold; font-size: 11px; color: #10B981;">{{ $st['average'] }}% (Grade {{ $st['overall_grade'] }})</td>
                </tr>
                <tr>
                    <td class="summary-header">CLASS POSITION:</td>
                    <td style="font-weight: bold;">{{ $st['rank'] }} out of {{ count($students) }} Students</td>
                    <td class="summary-header">ACADEMIC STANDING:</td>
                    <td style="font-weight: bold; color: #4E0D1B;">{{ $st['standing'] }}</td>
                </tr>
                <tr>
                    <td class="summary-header">CONDUCT & DILIGENCE:</td>
                    <td style="font-weight: 600;">{{ $st['conduct'] }}</td>
                    <td class="summary-header">CUMULATIVE GPA:</td>
                    <td style="font-weight: bold;">{{ $st['gpa'] }} / 4.00</td>
                </tr>
            </table>

            <!-- Affective and Behavioral Evaluation -->
            <table style="width: 100%; border: 1px solid #CBD5E1; border-collapse: collapse; margin-bottom: 12px; font-size: 9px;" cellpadding="0" cellspacing="0">
                <tr style="background: #FAF6F0; font-weight: bold; color: #4E0D1B;">
                    <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">Punctuality: A</td>
                    <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">Neatness: A</td>
                    <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">Classroom Participation: A+</td>
                    <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">Leadership: A</td>
                    <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">Peer Cooperation: A</td>
                </tr>
            </table>

            <!-- Official Endorsements & Signatures -->
            <table class="remarks-table" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="width: 50%;">
                        <strong style="color: #4E0D1B;">CLASS TEACHER'S REMARKS:</strong>
                        <div style="margin-top: 4px; font-style: italic; color: #333; min-height: 28px;">
                            "{{ $st['teacher_remarks'] }}"
                        </div>
                        <div class="sig-space"></div>
                        <div style="border-top: 1px dashed #999; padding-top: 3px; font-size: 9px; color: #555;">
                            <strong>{{ $user->name ?? 'Mrs. Sarah Davis' }}</strong> • Form Tutor Signature & Date
                        </div>
                    </td>
                    <td style="width: 50%;">
                        <strong style="color: #4E0D1B;">PRINCIPAL'S ENDORSEMENT:</strong>
                        <div style="margin-top: 4px; font-style: italic; color: #333; min-height: 28px;">
                            "{{ $st['principal_remarks'] }}"
                        </div>
                        <div class="sig-space"></div>
                        <div style="border-top: 1px dashed #999; padding-top: 3px; font-size: 9px; color: #555;">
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

</body>
</html>
