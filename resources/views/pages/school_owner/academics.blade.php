@extends('layouts.master')
@section('page_title', 'Academic Standing & Quality — School Owner')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 12px; background: #E8F5E9; color: #1B5E20; font-weight: 600; padding: 14px 20px;">
            <i class="icon-checkmark4 mr-2"></i> {{ session('flash_success') }}
        </div>
    @endif

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Executive Cockpit
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Academic Standing</span>
            </div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Academic Quality &amp; Curriculum Standing
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-graduation2 mr-1"></i> Quality Standing
                </span>
                Campus-wide academic metrics, subject mastery, evaluation benchmarks, and Golden Honor Roll.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="POST" action="{{ route('owner.toggle_result_gate') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm font-weight-bold shadow-sm" style="background: {{ $isResultReleased ? '#DC2626' : '#10B981' }}; color: #FFFFFF; border-radius: 10px; padding: 9px 18px; font-size: 13px;">
                    <i class="{{ $isResultReleased ? 'icon-lock2' : 'icon-unlocked' }} mr-1"></i>
                    {{ $isResultReleased ? 'Lock Term Results' : 'Release & Publish Results' }}
                </button>
            </form>
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" onclick="window.print()" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-printer mr-1"></i> Print Academic Report
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-graduation2 mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Institutional Pedagogical Benchmark &amp; Grade Moderation</div>
                <div class="font-size-xs text-muted">Real-time composite telemetry of institutional examination performance, distinction roll scholars, and gate release authority.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Inspect institutional GPA &amp; pass rate metrics</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Review core subject mastery &amp; grading standing</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Toggle Master Result Gate to unlock or lock marksheets</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Academic Guide
            </span>
        </div>
    </div>

    {{-- Top Academic Metric Cards --}}
    <div class="row mb-4">
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-books" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Institution Average GPA</div>
                    <div class="font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">3.68 <span class="font-size-xs text-muted font-weight-normal">/ 4.00</span></div>
                    <div class="font-size-xs text-muted">Distinction threshold: 3.50+</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                    <i class="icon-stats-growth2" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Exam Pass Rate</div>
                    <div class="text-success font-weight-bold mt-1" style="font-size: 22px;">
                        <span class="counter-anim" data-target="96.4">96.4</span>%
                    </div>
                    <div class="font-size-xs text-muted">+2.1% improvement over prior session</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-medal-star" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Honor Roll Scholars</div>
                    <div class="font-weight-bold mt-1" style="font-size: 22px; color: #B45309;">
                        <span class="counter-anim" data-target="18">18</span> Scholars
                    </div>
                    <div class="font-size-xs text-muted">Eligible for Board Fellowships</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: {{ $isResultReleased ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' }}; color: {{ $isResultReleased ? '#10B981' : '#DC2626' }};">
                    <i class="{{ $isResultReleased ? 'icon-unlocked' : 'icon-lock2' }}" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Master Result Gate</div>
                    <div class="font-weight-bold mt-1" style="font-size: 22px; color: {{ $isResultReleased ? '#10B981' : '#DC2626' }};">
                        {{ $isResultReleased ? 'Published' : 'Moderation Lock' }}
                    </div>
                    <div class="font-size-xs text-muted">{{ $isResultReleased ? 'Live across student/parent portals' : 'Withheld for executive review' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Subject Standing Table --}}
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-books mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Curriculum Performance &amp; Subject Mastery
                </h5>
            </div>
            <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">Standardized Evaluation</span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Subject Area</th>
                        <th style="padding: 12px 18px;">Institutional Average</th>
                        <th style="padding: 12px 18px;">Equivalent Grade</th>
                        <th style="padding: 12px 18px;">Session Trend</th>
                        <th style="padding: 12px 18px; text-align: right;">Academic Standing</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($curriculumStanding as $curr)
                        <tr>
                            <td style="padding: 14px 18px;" class="font-weight-bold text-dark font-size-sm">{{ $curr['subject'] }}</td>
                            <td style="padding: 14px 18px;" class="font-weight-bold text-dark font-size-sm">{{ $curr['average_score'] }}%</td>
                            <td style="padding: 14px 18px;">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="border-radius: 6px;">{{ $curr['grade'] }}</span>
                            </td>
                            <td style="padding: 14px 18px;" class="text-success font-weight-semibold font-size-xs"><i class="icon-arrow-up5 mr-1"></i>{{ $curr['trend'] }}</td>
                            <td style="padding: 14px 18px; text-align: right;">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62; border-radius: 8px;">
                                    {{ $curr['status'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Academic Gate Control Status Card --}}
    <div class="teacher-card p-4 mb-4" style="background: linear-gradient(135deg, rgba(78, 13, 27, 0.04) 0%, #FFFFFF 100%); border: 1.5px solid #4E0D1B;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
            <div class="d-flex align-items-center" style="gap: 14px;">
                <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; background: #4E0D1B; color: #D5AF62; font-size: 20px;">
                    <i class="{{ $isResultReleased ? 'icon-unlocked' : 'icon-lock2' }}"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold text-dark mb-1 font-size-sm">Principal &amp; Chancellor Result Moderation Gate</h6>
                    <div class="font-size-xs text-muted">
                        {{ $isResultReleased
                            ? 'Results are currently unlocked and active across Student and Parent portals.'
                            : 'Results are withheld. Parents and students cannot access marksheets until executive approval is toggled.'
                        }}
                    </div>
                </div>
            </div>
            <div>
                <form method="POST" action="{{ route('owner.toggle_result_gate') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn {{ $isResultReleased ? 'btn-danger' : 'btn-success' }} font-weight-bold px-3 py-2 font-size-xs shadow-sm" style="border-radius: 8px;">
                        <i class="{{ $isResultReleased ? 'icon-lock2' : 'icon-unlocked' }} mr-1"></i>
                        {{ $isResultReleased ? 'Lock Term Results' : 'Release & Publish Results' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.counter-anim').forEach(function(el) {
        var rawTarget = el.getAttribute('data-target') || el.innerText.replace(/[^0-9.]/g, '');
        var target = parseFloat(rawTarget);
        if (isNaN(target)) return;
        var isFloat = (target % 1 !== 0);
        var start = 0;
        var duration = 1200;
        var startTime = null;

        function animateCount(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var current = progress * target;
            el.innerText = isFloat ? current.toFixed(1) : Math.floor(current).toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(animateCount);
            } else {
                el.innerText = isFloat ? target.toFixed(1) : target.toLocaleString();
            }
        }
        window.requestAnimationFrame(animateCount);
    });
});
</script>
@endsection
@endsection
