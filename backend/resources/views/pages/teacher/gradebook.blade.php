@extends('layouts.master')
@section('page_title', 'Teacher Portal — Gradebook & CA')

@section('content')
<style>
@page {
    size: A4 landscape;
    margin: 8mm 10mm;
}
@media print {
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100%;
    }
    .navbar, .sidebar, .page-header, .no-print, .btn, .breadcrumb-line, .alert {
        display: none !important;
    }
    .content-wrapper, .content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .page-watermark {
        display: block !important;
    }
}
.page-watermark {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    -webkit-transform: translate(-50%, -50%);
    width: 440px;
    height: 440px;
    opacity: 0.055;
    pointer-events: none;
    z-index: 0;
    text-align: center;
}
.page-watermark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
</style>

{{-- Institutional Watermark Seal --}}
<div class="page-watermark">
    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
</div>

<div class="teacher-portal-wrapper" style="position: relative; z-index: 1;">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Gradebook & Continuous Assessment (CA)</h2>
            <p class="text-muted mb-0 font-size-sm">Official assessment ledger for <strong>{{ $activeClass }} • General Science & English</strong>. Real-time evaluation and GPA calculations.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm mr-2">
                <i class="icon-graduation2 mr-1"></i> Academic Term 1 • 2026/2027
            </span>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm px-3 py-2 font-weight-bold">
                <i class="icon-printer mr-1"></i> Print Gradebook
            </button>
        </div>
    </div>

    @php
        $marksColl = collect($marks);
        $marksCount = $marksColl->count();
        $classAvgScore = $marksCount > 0 ? round($marksColl->avg('total'), 1) : 0;
        $passingStudents = $marksColl->filter(fn($r) => ($r['total'] ?? 0) >= 33)->count();
        $passingRatePct = $marksCount > 0 ? round(($passingStudents / $marksCount) * 100) : 0;
    @endphp
    <!-- Quick Assessment Stats -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 text-center">
                <div class="font-size-xs text-muted font-weight-bold text-uppercase">Class Average</div>
                <div class="font-weight-bold mt-1 text-dark" style="font-size: 24px;">{{ $marksCount > 0 ? ($classAvgScore . ' / 100') : '—' }}</div>
                <div class="font-size-xs text-success"><i class="icon-arrow-up8"></i> {{ $marksCount > 0 ? ($classAvgScore >= 80 ? 'Distinction Tier' : ($classAvgScore >= 60 ? 'Merit Tier' : 'Active Cohort')) : 'No marks recorded' }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 text-center">
                <div class="font-size-xs text-muted font-weight-bold text-uppercase">Passing Rate</div>
                <div class="font-weight-bold mt-1 text-success" style="font-size: 24px;">{{ $marksCount > 0 ? ($passingRatePct . '%') : '—' }}</div>
                <div class="font-size-xs text-muted">{{ $passingStudents }} / {{ $marksCount }} Students &ge; 33%</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 text-center">
                <div class="font-size-xs text-muted font-weight-bold text-uppercase">Top Score</div>
                @php
                    $topRow = collect($marks)->sortByDesc('total')->first();
                @endphp
                <div class="font-weight-bold mt-1" style="color: #B68D40; font-size: 24px;">{{ $topRow ? ($topRow['total'] . ' / 100') : '—' }}</div>
                <div class="font-size-xs text-muted">{{ $topRow ? ($topRow['name'] . ' (' . $topRow['grade'] . ')') : 'No scores recorded' }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 text-center">
                <div class="font-size-xs text-muted font-weight-bold text-uppercase">Status</div>
                <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 24px;">CA Completed</div>
                <div class="font-size-xs text-muted">Mid-Terms Ready</div>
            </div>
        </div>
    </div>

    <!-- Gradebook Matrix Form -->
    <div class="teacher-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-stats-growth mr-2 text-warning"></i> Assessment Marks Ledger</h5>
                <span class="font-size-xs text-muted">Grading Scale: CA 1 (20 pts), CA 2 (20 pts), Mid-Term Exam (60 pts). Total = 100 pts.</span>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                Grade Boundary: A+ (90+), A (80+), B (70+), C (60+)
            </span>
        </div>

        <form method="POST" action="{{ route('teacher.gradebook.save') }}">
            @csrf
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                    <thead>
                        <tr style="background: #14243A; color: #FFFFFF;">
                            <th class="font-weight-bold font-size-xs" style="width: 24%;">Student Name & ID</th>
                            <th class="font-weight-bold font-size-xs text-center" style="width: 11%;">CA 1 (Max 20)</th>
                            <th class="font-weight-bold font-size-xs text-center" style="width: 11%;">CA 2 (Max 20)</th>
                            <th class="font-weight-bold font-size-xs text-center" style="width: 12%;">Exam (Max 60)</th>
                            <th class="font-weight-bold font-size-xs text-center" style="width: 10%;">Total (100)</th>
                            <th class="font-weight-bold font-size-xs text-center" style="width: 9%;">Grade</th>
                            <th class="font-weight-bold font-size-xs text-left" style="width: 23%;">Teacher Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($marks as $m)
                            <tr id="row-{{ $m['id'] }}">
                                <td class="align-middle">
                                    <div class="font-weight-bold text-dark font-size-sm">{{ $m['name'] }}</div>
                                    <div class="font-size-xs text-muted font-mono"><i class="icon-vcard mr-1"></i> {{ $m['adm_no'] }}</div>
                                </td>
                                <td class="align-middle text-center">
                                    <input type="number" name="marks[{{ $m['id'] }}][ca1]" value="{{ $m['ca1'] }}" min="0" max="20" step="0.5" class="form-control form-control-sm text-center font-weight-bold ca-input ca1-val" oninput="calcRow({{ $m['id'] }})" style="border-radius: 6px; width: 70px; margin: auto;">
                                </td>
                                <td class="align-middle text-center">
                                    <input type="number" name="marks[{{ $m['id'] }}][ca2]" value="{{ $m['ca2'] }}" min="0" max="20" step="0.5" class="form-control form-control-sm text-center font-weight-bold ca-input ca2-val" oninput="calcRow({{ $m['id'] }})" style="border-radius: 6px; width: 70px; margin: auto;">
                                </td>
                                <td class="align-middle text-center">
                                    <input type="number" name="marks[{{ $m['id'] }}][exam]" value="{{ $m['exam'] }}" min="0" max="60" step="0.5" class="form-control form-control-sm text-center font-weight-bold ca-input exam-val" oninput="calcRow({{ $m['id'] }})" style="border-radius: 6px; width: 75px; margin: auto;">
                                </td>
                                <td class="align-middle text-center">
                                    <span class="font-weight-bold font-size-sm text-dark total-display" id="total-{{ $m['id'] }}">{{ $m['total'] }}</span>
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold grade-display" id="grade-{{ $m['id'] }}" style="background: #E8F5E9; color: #2E7D32;">
                                        {{ $m['grade'] }}
                                    </span>
                                </td>
                                <td class="align-middle">
                                    <input type="text" name="marks[{{ $m['id'] }}][remarks]" value="{{ $m['remarks'] }}" class="form-control form-control-sm font-size-xs" style="border-radius: 6px;" placeholder="Optional remarks...">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-3 mt-3 border-top d-flex align-items-center justify-content-between">
                <span class="font-size-xs text-muted"><i class="icon-checkmark2 mr-1 text-success"></i> Auto-synced with Student Academic Transcripts and Parent Report Cards</span>
                <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2">
                    <i class="icon-floppy-disk mr-1"></i> Save Assessment Scores
                </button>
            </div>
        </form>
    </div>

</div>

<script>
function calcRow(sid) {
    var row = document.getElementById('row-' + sid);
    var ca1Input = row.querySelector('.ca1-val');
    var ca2Input = row.querySelector('.ca2-val');
    var examInput = row.querySelector('.exam-val');

    // Visual boundary validation
    if (parseFloat(ca1Input.value) > 20) { ca1Input.value = 20; ca1Input.style.borderColor = '#EF4444'; }
    else { ca1Input.style.borderColor = ''; }

    if (parseFloat(ca2Input.value) > 20) { ca2Input.value = 20; ca2Input.style.borderColor = '#EF4444'; }
    else { ca2Input.style.borderColor = ''; }

    if (parseFloat(examInput.value) > 60) { examInput.value = 60; examInput.style.borderColor = '#EF4444'; }
    else { examInput.style.borderColor = ''; }

    var ca1 = parseFloat(ca1Input.value) || 0;
    var ca2 = parseFloat(ca2Input.value) || 0;
    var exam = parseFloat(examInput.value) || 0;
    var total = ca1 + ca2 + exam;

    document.getElementById('total-' + sid).textContent = total.toFixed(0);

    var gradeBadge = document.getElementById('grade-' + sid);
    var letter = 'F';
    var badgeStyle = 'background: #FEE2E2; color: #991B1B;';
    if (total >= 90) { letter = 'A+'; badgeStyle = 'background: #E8F5E9; color: #2E7D32;'; }
    else if (total >= 80) { letter = 'A'; badgeStyle = 'background: #E8F5E9; color: #2E7D32;'; }
    else if (total >= 70) { letter = 'B'; badgeStyle = 'background: #E0F2FE; color: #0369A1;'; }
    else if (total >= 60) { letter = 'C'; badgeStyle = 'background: #FEF3C7; color: #92400E;'; }
    else if (total >= 50) { letter = 'D'; badgeStyle = 'background: #FFFBEB; color: #B45309;'; }

    gradeBadge.textContent = letter;
    gradeBadge.style = badgeStyle;
}

// Rapid Keyboard Navigation: Enter or Down Arrow advances down column to next student
document.addEventListener('DOMContentLoaded', function() {
    var caInputs = document.querySelectorAll('.ca-input');
    caInputs.forEach(function(input) {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === 'ArrowDown') {
                e.preventDefault();
                var currentClass = this.classList.contains('ca1-val') ? '.ca1-val' : (this.classList.contains('ca2-val') ? '.ca2-val' : '.exam-val');
                var currentRow = this.closest('tr');
                var nextRow = currentRow.nextElementSibling;
                if (nextRow) {
                    var nextInput = nextRow.querySelector(currentClass);
                    if (nextInput) { nextInput.focus(); nextInput.select(); }
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                var currentClass = this.classList.contains('ca1-val') ? '.ca1-val' : (this.classList.contains('ca2-val') ? '.ca2-val' : '.exam-val');
                var currentRow = this.closest('tr');
                var prevRow = currentRow.previousElementSibling;
                if (prevRow) {
                    var prevInput = prevRow.querySelector(currentClass);
                    if (prevInput) { prevInput.focus(); prevInput.select(); }
                }
            }
        });
    });
});
</script>
@endsection
