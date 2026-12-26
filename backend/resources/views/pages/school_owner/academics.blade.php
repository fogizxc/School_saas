@extends('layouts.master')
@section('page_title', 'Academic Standing & Quality — School Owner')

@section('content')
<div class="owner-portal-wrapper">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Owner Dashboard
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #181613;">Academic Standing</span>
            </div>
            <h1 class="font-weight-bold text-dark mb-1" style="font-size: 22px; font-weight: 700; color: #0F172A; letter-spacing: -0.02em;">
                Academic Quality &amp; Curriculum Standing
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="color: #64748B;">
                Institutional grading benchmarks, curriculum evaluation, and term marksheet publication governance.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="POST" action="{{ route('owner.toggle_result_gate') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm font-weight-medium shadow-sm {{ $isResultReleased ? 'btn-danger' : 'btn-success' }}" style="border-radius: 8px; padding: 8px 16px; font-size: 13px;">
                    <i class="{{ $isResultReleased ? 'icon-lock2' : 'icon-unlocked' }} mr-1"></i>
                    {{ $isResultReleased ? 'Lock Term Results' : 'Release & Publish Results' }}
                </button>
            </form>
            <button type="button" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" onclick="window.print()" style="border-radius: 8px; font-size: 13px; background: #FFFFFF; border-color: #E2E8F0;">
                <i class="icon-printer mr-1 text-muted"></i> Print Academic Report
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px; background: #FFFFFF; border-color: #E2E8F0;">
                <i class="icon-arrow-left52 mr-1 text-muted"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Top Academic Metric Cards --}}
    <div class="row mb-4" style="gap: 14px 0;">
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Institution GPA</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                        <i class="icon-books font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">{{ number_format($institutionGpa ?? 0, 2) }}</span>
                    <span class="font-size-xs text-muted">/ 4.00</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>Computed from recorded exam marks</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Pass Rate</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F0FDF4; color: #16A34A; border-radius: 6px;">
                        <i class="icon-stats-growth2 font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-success mb-0 mr-2" style="font-size: 24px; font-weight: 700;">
                        <span class="counter-anim" data-target="{{ $passRate ?? 0 }}">{{ number_format($passRate ?? 0, 1) }}</span>%
                    </span>
                    <span class="font-size-xs text-muted">Evaluated Pass Share</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>Current Academic Session</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Honor Roll</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #FFFBEB; color: #D97706; border-radius: 6px;">
                        <i class="icon-medal-star font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">
                        <span class="counter-anim" data-target="{{ $honorRollCount ?? 0 }}">{{ $honorRollCount ?? 0 }}</span>
                    </span>
                    <span class="font-size-xs text-muted">Scholars</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>Principal Golden Seal honorees</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Result Gate</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: {{ $isResultReleased ? '#F0FDF4' : '#FEF2F2' }}; color: {{ $isResultReleased ? '#16A34A' : '#DC2626' }}; border-radius: 6px;">
                        <i class="{{ $isResultReleased ? 'icon-unlocked' : 'icon-lock2' }} font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold mb-0 mr-2" style="font-size: 22px; font-weight: 700; color: {{ $isResultReleased ? '#16A34A' : '#DC2626' }};">
                        {{ $isResultReleased ? 'Published' : 'Locked' }}
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>{{ $isResultReleased ? 'Visible to students and parents' : 'Held for executive review' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Subject Standing Table --}}
    <div class="card border shadow-sm mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #E2E8F0 !important; background: #F8FAFC;">
            <div class="d-flex align-items-center">
                <i class="icon-books mr-2 text-muted" style="font-size: 16px;"></i>
                <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                    Curriculum Performance &amp; Subject Mastery
                </h5>
            </div>
            <span class="badge border font-size-xs text-muted" style="background: #FFFFFF; border-color: #E2E8F0;">Standardized Evaluation</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead style="background: #F8FAFC;">
                    <tr>
                        <th style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">Subject Area</th>
                        <th style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">Average Score</th>
                        <th style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">Equivalent Grade</th>
                        <th style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">Trend</th>
                        <th style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0; text-align: right;">Standing</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($curriculumStanding as $curr)
                        <tr style="border-bottom: 1px solid #F1F5F9;">
                            <td style="padding: 14px 18px;" class="font-weight-medium text-dark font-size-sm">{{ $curr['subject'] }}</td>
                            <td style="padding: 14px 18px;" class="font-weight-semibold text-dark font-size-sm">{{ $curr['average_score'] }}%</td>
                            <td style="padding: 14px 18px;">
                                <span class="badge badge-success px-2 py-0.5 font-size-xs font-weight-medium" style="background: #16A34A; border-radius: 4px;">{{ $curr['grade'] }}</span>
                            </td>
                            <td style="padding: 14px 18px;" class="text-muted font-size-xs font-weight-medium">{{ $curr['trend'] }}</td>
                            <td style="padding: 14px 18px; text-align: right;">
                                <span class="badge border font-size-xs" style="background: #F8FAFC; border-color: #E2E8F0; color: #334155; border-radius: 4px;">
                                    {{ $curr['status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted font-size-xs">
                                No subjects or examination marks recorded yet for this session.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Academic Gate Control Status Card --}}
    <div class="card border shadow-sm p-4 mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
            <div class="d-flex align-items-center" style="gap: 14px;">
                <div class="rounded d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: {{ $isResultReleased ? '#F0FDF4' : '#FEF2F2' }}; color: {{ $isResultReleased ? '#16A34A' : '#DC2626' }}; border-radius: 8px;">
                    <i class="{{ $isResultReleased ? 'icon-unlocked' : 'icon-lock2' }}" style="font-size: 20px;"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold text-dark mb-1 font-size-sm" style="color: #0F172A;">Result Publication Gate</h6>
                    <div class="font-size-xs text-muted">
                        {{ $isResultReleased
                            ? 'Results are currently published and visible to students and parents.'
                            : 'Results are withheld. Marksheets will not be accessible until executive approval is toggled.'
                        }}
                    </div>
                </div>
            </div>
            <div>
                <form method="POST" action="{{ route('owner.toggle_result_gate') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn {{ $isResultReleased ? 'btn-danger' : 'btn-success' }} font-weight-medium px-3 py-2 font-size-xs shadow-sm" style="border-radius: 8px;">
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
