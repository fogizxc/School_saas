<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Class Report Cards — {{ $targetClass->name ?? 'Class' }}</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('global_assets/css/icons/icomoon/styles.css') }}" rel="stylesheet" type="text/css">
    <style>
        :root {
            --rc-navy: #10223D;
            --rc-burgundy: #4E0D1B;
            --rc-gold: #C5A059;
            --rc-cream: #FAF7F2;
        }

        body {
            background-color: #FAF7F2;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1F2937;
            margin: 0;
            padding: 0;
        }

        .bulk-print-toolbar {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: #10223D;
            color: #FFFFFF;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-bottom: 2px solid #D5AF62;
        }

        .report-card-container {
            max-width: 900px;
            margin: 24px auto;
            background: #FFFFFF;
            border: 2px solid var(--rc-gold);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }

        .rc-header {
            background: linear-gradient(135deg, var(--rc-navy) 0%, #1A365D 100%);
            color: #ffffff;
            padding: 24px 30px;
            border-bottom: 3px solid var(--rc-gold);
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #FFFFFF !important;
            }
            .report-card-container {
                max-width: 100% !important;
                margin: 0 !important;
                border-radius: 0 !important;
                border: 1.5px solid #111 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

{{-- Non-printable floating print bar --}}
<div class="bulk-print-toolbar no-print">
    <div class="d-flex align-items-center">
        <i class="icon-printer mr-2 text-warning font-size-lg"></i>
        <div>
            <h6 class="mb-0 font-weight-bold text-white">LUMORA ACADEMY &bull; Class Report Cards Dossier: {{ $targetClass->name ?? 'Class' }}</h6>
            <small class="text-white-50">Total Scholars: {{ count($dossiers) }} &bull; Ready for High-Speed Direct Batch Printing</small>
        </div>
    </div>
    <div class="d-flex align-items-center" style="gap: 10px;">
        <button type="button" class="btn btn-warning font-weight-bold btn-sm px-3" onclick="window.print()">
            <i class="icon-printer mr-1"></i> Print / Save Batch as PDF
        </button>
        <button type="button" class="btn btn-outline-light font-weight-bold btn-sm" onclick="window.close()">
            Close
        </button>
    </div>
</div>

@forelse($dossiers as $index => $d)
    @php
        $st = $d['student'] ?? null;
        $stUser = $st->user ?? null;
        $eval = $d['overallEvaluation'] ?? [];
    @endphp

    <div class="report-card-container {{ !$loop->last ? 'page-break' : '' }}">
        {{-- Card Header --}}
        <div class="rc-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mb-1" style="font-size: 10px;">OFFICIAL TERMINAL DOSSIER</span>
                    <h3 class="font-weight-bold text-white mb-0" style="letter-spacing: 0.5px;">LUMORA ACADEMY</h3>
                    <small class="text-white-50">Affiliated to National & International Curriculum Boards &bull; Session {{ $d['session'] ?? '2026-2027' }}</small>
                </div>
                <div class="text-right mt-2 mt-sm-0">
                    <span class="badge badge-light px-2 py-1 font-size-xs font-weight-bold">Term: {{ $d['exam']->name ?? 'Annual Terminal Examination' }}</span>
                    <div class="font-weight-bold text-warning mt-1" style="font-size: 11px;">PASSCODE: {{ $d['auth_hash'] ?? 'LUM-VERIFIED' }}</div>
                </div>
            </div>
        </div>

        {{-- Student Profile Strip --}}
        <div class="p-3" style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0;">
            <div class="row font-size-sm">
                <div class="col-sm-4 mb-1">
                    <span class="text-muted">Scholar:</span> <strong>{{ $stUser->name ?? 'Scholar Name' }}</strong>
                </div>
                <div class="col-sm-4 mb-1">
                    <span class="text-muted">Admission No:</span> <strong>{{ $st->adm_no ?? 'ADM-001' }}</strong>
                </div>
                <div class="col-sm-4 mb-1">
                    <span class="text-muted">Class & Section:</span> <strong>{{ $targetClass->name ?? 'Grade' }} ({{ $st->section->name ?? 'A' }})</strong>
                </div>
            </div>
        </div>

        {{-- Scholastic Table --}}
        <div class="p-3">
            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 13px;">PART 1: ACADEMIC SCHOLASTIC PERFORMANCE</h6>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-3 text-center" style="font-size: 12px;">
                    <thead style="background: #10223D; color: #FFFFFF;">
                        <tr>
                            <th class="text-left" style="width: 32%;">Subject</th>
                            <th style="width: 12%;">Code</th>
                            <th style="width: 14%;">Theory (70)</th>
                            <th style="width: 14%;">Pract (30)</th>
                            <th style="width: 14%;">Total (100)</th>
                            <th style="width: 14%;">Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($d['subjects'] as $sub)
                            <tr>
                                <td class="text-left font-weight-semibold">{{ $sub['name'] }}</td>
                                <td class="text-muted">{{ $sub['code'] }}</td>
                                <td>{{ $sub['theory'] }}</td>
                                <td>{{ $sub['practical'] }}</td>
                                <td class="font-weight-bold">{{ $sub['total'] }}</td>
                                <td><span class="badge {{ $sub['badge'] }} px-2">{{ $sub['grade'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Summary Metrics --}}
            <div class="row align-items-center mb-3 p-3 rounded" style="background: #F1F5F9; border: 1px solid #CBD5E1;">
                <div class="col-sm-3 text-center mb-2 mb-sm-0">
                    <small class="text-muted d-block text-uppercase font-weight-bold">Grand Total</small>
                    <span class="font-weight-bold font-size-lg text-dark">{{ $d['total_earned'] ?? 0 }} / {{ $d['total_max'] ?? 0 }}</span>
                </div>
                <div class="col-sm-3 text-center mb-2 mb-sm-0">
                    <small class="text-muted d-block text-uppercase font-weight-bold">Percentage</small>
                    <span class="font-weight-bold font-size-lg text-primary">{{ $d['percentage'] ?? 0 }}%</span>
                </div>
                <div class="col-sm-3 text-center mb-2 mb-sm-0">
                    <small class="text-muted d-block text-uppercase font-weight-bold">Overall Grade</small>
                    <span class="font-weight-bold font-size-lg text-success">{{ $d['overall_grade'] ?? 'A' }} ({{ $d['overall_point'] ?? '9.0' }})</span>
                </div>
                <div class="col-sm-3 text-center">
                    <small class="text-muted d-block text-uppercase font-weight-bold">Attendance Rate</small>
                    <span class="font-weight-bold font-size-lg text-dark">{{ $d['attendance_rate'] ?? 95 }}%</span>
                </div>
            </div>

            {{-- Commendation & Digital Seal --}}
            <div class="d-flex justify-content-between align-items-end pt-2" style="border-top: 1px dashed #CBD5E1;">
                <div>
                    <small class="text-muted d-block font-weight-bold">Principal & Homeroom Commendation:</small>
                    <p class="font-italic text-dark mb-0 font-size-xs" style="max-width: 550px;">"{{ $d['teacher_remarks'] ?? 'Demonstrates exceptional intellectual acumen, dedication to study, and active participation in school co-curricular activities.' }}"</p>
                </div>
                <div class="text-right">
                    <div class="font-weight-bold text-dark font-size-xs" style="border-top: 1px solid #111; padding-top: 4px; min-width: 140px;">Head of School / Seal</div>
                    <small class="text-muted font-size-xs">Digital Verification Active</small>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="text-center py-5">
        <h5 class="text-muted">No student records found in this class to print.</h5>
    </div>
@endforelse

</body>
</html>
