<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Official Academic Marksheet — {{ $studentName }} ({{ $termTitle }})</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 10mm 12mm;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10.5px;
            color: #10223D;
            line-height: 1.35;
            margin: 0;
            padding: 0;
            background-color: #FFFFFF;
        }

        @if(!isset($isPdf) || !$isPdf)
        /* Non-print toolbar for web browser view */
        .no-print-toolbar {
            width: 100%;
            max-width: 780px;
            margin: 15px auto 20px auto;
            background: #10223D;
            color: #FFFFFF;
            padding: 12px 20px;
            border-radius: 8px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .no-print-toolbar table {
            width: 100%;
            border-collapse: collapse;
        }
        .btn-action {
            display: inline-block;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            border: none;
            margin-left: 6px;
        }
        .btn-print {
            background-color: #D5AF62;
            color: #10223D;
        }
        .btn-pdf {
            background-color: #4E0D1B;
            color: #FFFFFF;
            border: 1px solid #D5AF62;
        }
        .btn-back {
            background-color: rgba(255,255,255,0.18);
            color: #FFFFFF;
        }
        @endif

        @media print {
            @if(!isset($isPdf) || !$isPdf)
            .no-print-toolbar {
                display: none !important;
            }
            @endif
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .marksheet-page {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
        }

        .marksheet-page {
            max-width: 780px;
            margin: 0 auto;
            position: relative;
            background: #FFFFFF;
            padding: 15px 18px;
            box-sizing: border-box;
        }

        /* Institutional Watermark */
        .pdf-watermark {
            position: absolute;
            top: 240px;
            left: 50%;
            margin-left: -210px;
            width: 420px;
            height: 420px;
            opacity: {{ Qs::getSchoolWatermarkOpacity() }};
            z-index: -100;
            text-align: center;
        }
        .pdf-watermark img {
            width: 420px;
            height: 420px;
        }

        /* Header Table */
        .school-header-table {
            width: 100%;
            border-bottom: 2.5px solid #4E0D1B;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .school-name {
            font-size: 19px;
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
            color: #4E0D1B;
            font-size: 10.5px;
            font-weight: bold;
            text-align: center;
            padding: 5px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        /* Student Demographic Matrix */
        .student-bio-table {
            width: 100%;
            background-color: #FAF6F0;
            border: 1px solid #CBD5E1;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .student-bio-table td {
            padding: 5px 8px;
            font-size: 10px;
            border: 1px solid #CBD5E1;
            vertical-align: middle;
        }
        .student-bio-label {
            font-weight: bold;
            color: #4E0D1B;
            width: 16%;
            text-transform: uppercase;
            font-size: 9px;
        }
        .student-bio-val {
            font-weight: 600;
            color: #10223D;
            width: 34%;
        }

        /* Academic Marks Table */
        .academic-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .academic-table th {
            background-color: #10223D;
            color: #FFFFFF;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 4px;
            border: 1px solid #10223D;
            text-align: center;
        }
        .academic-table th.text-left {
            text-align: left;
            padding-left: 8px;
        }
        .academic-table td {
            padding: 4px 5px;
            font-size: 9.5px;
            border: 1px solid #CBD5E1;
            text-align: center;
            vertical-align: middle;
        }
        .academic-table td.text-left {
            text-align: left;
            padding-left: 8px;
        }
        .academic-table tr:nth-child(even) {
            background-color: #FAF6F0;
        }

        /* Summary Matrix */
        .summary-matrix {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .summary-matrix td {
            padding: 5px 8px;
            border: 1px solid #CBD5E1;
            font-size: 9.5px;
            text-align: center;
        }
        .summary-header {
            background-color: #FAF6F0;
            font-weight: bold;
            color: #4E0D1B;
            font-size: 9px;
            text-transform: uppercase;
        }

        /* Traits and Remarks */
        .traits-remarks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .traits-remarks-table td {
            padding: 6px 8px;
            border: 1px solid #CBD5E1;
            font-size: 9.5px;
            vertical-align: top;
        }

        /* Signature Table */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .signature-table td {
            vertical-align: bottom;
            text-align: center;
            font-size: 9.5px;
            color: #10223D;
            padding: 0 10px;
        }
        .sig-space {
            height: 24px;
        }
        .sig-line {
            border-top: 1.5px solid #10223D;
            width: 180px;
            margin: 0 auto 3px auto;
        }

        .page-footer-note {
            text-align: center;
            font-size: 8px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 5px;
            margin-top: 10px;
        }
    </style>
</head>
<body>

    @if(!isset($isPdf) || !$isPdf)
    <!-- Non-Print Toolbar (only in browser view) -->
    <div class="no-print-toolbar">
        <table>
            <tr>
                <td style="text-align: left;">
                    <a href="javascript:history.back()" class="btn-action btn-back">&larr; Back to Portal</a>
                    <span style="font-weight: bold; margin-left: 10px; font-size: 13px;">{{ $studentName }} &bull; {{ $termTitle }}</span>
                </td>
                <td style="text-align: right;">
                    @if(isset($pdfDownloadUrl) && $pdfDownloadUrl)
                        <a href="{{ $pdfDownloadUrl }}" class="btn-action btn-pdf">Download Official PDF</a>
                    @endif
                    <button onclick="window.print()" class="btn-action btn-print">Print / Save PDF</button>
                </td>
            </tr>
        </table>
    </div>
    @endif

    <div class="marksheet-page">
        <!-- Institutional Watermark Logo -->
        <div class="pdf-watermark">
            <img src="{{ $logoPath }}" alt="Watermark">
        </div>

        <!-- Institutional Header -->
        <table class="school-header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 70px; vertical-align: middle;">
                    <img src="{{ $logoPath }}" width="58" height="58" alt="Logo" style="object-fit: contain;">
                </td>
                <td style="vertical-align: middle; text-align: left; padding-left: 12px;">
                    <div class="school-name">{{ $schoolName }}</div>
                    @if(Qs::getSchoolMotto())
                        <div style="font-size: 8.5px; color: #D5AF62; font-style: italic; margin-bottom: 2px;">“{{ Qs::getSchoolMotto() }}”</div>
                    @endif
                    <div class="school-subtitle">OFFICE OF THE REGISTRAR &bull; SCHOLASTIC ACCREDITED TRANSCRIPT</div>
                    <div class="school-subtitle" style="font-size: 8.5px; color: #64748B;">
                        {{ $schoolAddress }} &bull; Contact: {{ $schoolPhone }} &bull; {{ $schoolEmail }}
                        @if(Qs::getSchoolWebsite()) &bull; {{ Qs::getSchoolWebsite() }} @endif
                        @if(Qs::getSchoolAffiliation()) &bull; Affil Code: {{ Qs::getSchoolAffiliation() }} @endif
                    </div>
                </td>
                <td style="width: 120px; text-align: right; vertical-align: middle;">
                    <div style="border: 1.5px solid #D5AF62; background: #FAF6F0; padding: 4px 6px; text-align: center; border-radius: 4px;">
                        <div style="font-size: 8px; font-weight: bold; color: #4E0D1B; text-transform: uppercase;">Class Standing</div>
                        <div style="font-size: 15px; font-weight: bold; color: #10223D;">{{ $summaryRank }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Report Title Banner -->
        <div class="report-title-pill">
            {{ $termBadge }} &bull; Academic Session: {{ $sessionYear }}
        </div>

        <!-- Student Biodata Block -->
        <table class="student-bio-table">
            <tr>
                <td class="student-bio-label">Student Name:</td>
                <td class="student-bio-val">{{ strtoupper($studentName) }}</td>
                <td class="student-bio-label">Admission No:</td>
                <td class="student-bio-val">{{ $admNo }}</td>
            </tr>
            <tr>
                <td class="student-bio-label">Class / Cohort:</td>
                <td class="student-bio-val">{{ strtoupper($className) }}</td>
                <td class="student-bio-label">Term / Cycle:</td>
                <td class="student-bio-val">{{ strtoupper($termTitle) }}</td>
            </tr>
            <tr>
                <td class="student-bio-label">Attendance:</td>
                <td class="student-bio-val">{{ $attendanceRate }} ({{ $daysPresent }})</td>
                <td class="student-bio-label">Academic Status:</td>
                <td class="student-bio-val" style="color: #10223D; font-weight: bold;">{{ $promotionLabel ?? 'Evaluation Recorded' }}</td>
            </tr>
        </table>

        <!-- Academic Assessment Table -->
        <table class="academic-table">
            <thead>
                <tr>
                    <th class="text-left" style="width: 32%;">Subject / Course Name</th>
                    <th style="width: 8%;">CA 1 (20)</th>
                    <th style="width: 8%;">CA 2 (20)</th>
                    <th style="width: 9%;">Total CA (40)</th>
                    <th style="width: 9%;">Exam (60)</th>
                    <th style="width: 9%;">Total (100)</th>
                    <th style="width: 8%;">Grade</th>
                    <th class="text-left" style="width: 17%;">Teacher Remarks</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $runningTotal = 0;
                    $subjectCount = 0;
                @endphp
                @forelse($subjectList as $sb)
                    @php
                        $ca1 = is_numeric($sb['ca1'] ?? null) ? (float) $sb['ca1'] : null;
                        $ca2 = is_numeric($sb['ca2'] ?? null) ? (float) $sb['ca2'] : null;
                        $tca = ($ca1 !== null || $ca2 !== null) ? (($ca1 ?? 0) + ($ca2 ?? 0)) : null;
                        $tot = is_numeric($sb['total'] ?? null) ? (float) $sb['total'] : 0;
                        $exm = is_numeric($sb['exam'] ?? null) ? (float) $sb['exam'] : ($tca !== null ? max(0, $tot - $tca) : null);
                        $grd = $sb['grade'] ?? '-';
                        $rmk = $sb['remark'] ?? '-';
                        $runningTotal += $tot;
                        $subjectCount++;
                    @endphp
                    <tr>
                        <td class="text-left" style="font-weight: 600;">{{ $sb['name'] }}</td>
                        <td>{{ $ca1 !== null ? $ca1 : '-' }}</td>
                        <td>{{ $ca2 !== null ? $ca2 : '-' }}</td>
                        <td><strong>{{ $tca !== null ? $tca : '-' }}</strong></td>
                        <td>{{ $exm !== null ? $exm : '-' }}</td>
                        <td><strong style="color: #4E0D1B;">{{ $tot }}</strong></td>
                        <td>
                            <strong style="color: {{ str_starts_with((string) $grd, 'A') ? '#166534' : '#10223D' }};">{{ $grd }}</strong>
                        </td>
                        <td class="text-left" style="font-size: 8.5px; color: #555555;">{{ $rmk }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 12px; color: #64748B;">No examination marks recorded for this term yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Summary Performance Matrix -->
        <table class="summary-matrix">
            <tr class="summary-header">
                <td>Cumulative GPA</td>
                <td>Overall Average</td>
                <td>Final Grade</td>
                <td>Class Ranking</td>
                <td>Result Status</td>
            </tr>
            <tr>
                <td style="font-size: 13px; font-weight: bold; color: #10223D;">{{ $summaryGpa }}</td>
                <td style="font-size: 13px; font-weight: bold; color: #4E0D1B;">{{ $subjectCount > 0 ? round($runningTotal / $subjectCount, 1) . '%' : '0%' }}</td>
                <td style="font-size: 13px; font-weight: bold; color: #166534;">{{ $summaryGrade }}</td>
                <td style="font-size: 13px; font-weight: bold; color: #10223D;">{{ $summaryRank }}</td>
                <td style="font-size: 11px; font-weight: bold; color: #166534;">{{ $promotionLabel ?? 'Evaluation Recorded' }}</td>
            </tr>
        </table>

        <!-- Faculty Remarks -->
        <table class="traits-remarks-table">
            <tr>
                <td style="width: 50%; background-color: #FAF6F0;">
                    <div style="font-weight: bold; color: #4E0D1B; font-size: 9.5px; text-transform: uppercase; margin-bottom: 4px;">
                        Class Teacher's Remarks
                    </div>
                    <div style="font-size: 9px; line-height: 1.45; color: #1E293B;">
                        {{ $teacherComment ?: 'No remarks recorded.' }}
                    </div>
                </td>
                <td style="width: 50%;">
                    <div style="font-weight: bold; color: #4E0D1B; font-size: 9.5px; text-transform: uppercase; margin-bottom: 4px;">
                        Principal's Remarks
                    </div>
                    <div style="font-size: 9px; line-height: 1.45; color: #1E293B;">
                        {{ $principalComment ?: 'No remarks recorded.' }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Signatures & Official Stamp -->
        <table class="signature-table">
            <tr>
                <td style="width: 35%;">
                    <div class="sig-space"></div>
                    <div class="sig-line"></div>
                    <div style="font-weight: bold;">{{ $teacherName ?? 'Class Teacher' }}</div>
                    <div style="font-size: 8px; color: #64748B;">Class Teacher</div>
                </td>
                <td style="width: 30%;">
                    @php $sealBase64 = Qs::getSchoolSealStampBase64($school ?? null); @endphp
                    @if($sealBase64)
                        <img src="{{ $sealBase64 }}" alt="Seal Stamp" style="max-height: 48px; max-width: 95px; object-fit: contain;">
                    @else
                        <div style="border: 1.5px solid #D5AF62; border-radius: 4px; padding: 4px; display: inline-block;">
                            <div style="font-size: 8px; font-weight: bold; color: #4E0D1B; text-transform: uppercase;">SCHOOL SEAL</div>
                            <div style="font-size: 7.5px; color: #10223D;">{{ $sessionYear }}</div>
                        </div>
                    @endif
                </td>
                <td style="width: 35%;">
                    @php $principalSig = Qs::getSchoolPrincipalSignatureBase64($school ?? null); @endphp
                    @if($principalSig)
                        <div style="height: 25px; text-align: center;">
                            <img src="{{ $principalSig }}" alt="Principal Signature" style="max-height: 25px; max-width: 120px; object-fit: contain;">
                        </div>
                    @else
                        <div class="sig-space"></div>
                    @endif
                    <div class="sig-line"></div>
                    <div style="font-weight: bold;">{{ $principalName ?? 'Head of School' }}</div>
                    <div style="font-size: 8px; color: #64748B;">Principal / Head of School</div>
                </td>
            </tr>
        </table>

        <div class="page-footer-note">
            Official academic record issued by {{ $schoolName }} Examination Office.
        </div>
    </div>

    @if((!isset($isPdf) || !$isPdf) && (request()->query('autoplay') == '1' || request()->query('print') == '1'))
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 300);
        });
    </script>
    @endif
</body>
</html>
