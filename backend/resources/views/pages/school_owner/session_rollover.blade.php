@extends('layouts.master')
@section('page_title', 'Annual Academic Session Rollover Wizard')

@section('content')
<div class="content">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- Top Header Bar --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <span class="badge px-2 py-1 font-size-xs font-weight-bold text-uppercase mb-1" style="background: rgba(16, 34, 61, 0.1); color: #10223D;">
                March–April Transition Desk
            </span>
            <h3 class="font-weight-bold text-dark mb-1" style="letter-spacing: -0.5px;">
                <i class="icon-calendar52 mr-2 text-primary"></i> Annual Academic Session Rollover Wizard
            </h3>
            <p class="text-muted mb-0 font-size-sm">
                Transition institution into the new academic year &bull; Clone fee structures &bull; Retain immutable historical archives &bull;
                <span class="badge badge-light border">{{ $school->name }}</span>
            </p>
        </div>
        <div>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-bold px-3">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Current Session Snapshot Banner --}}
    <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="card-body p-4">
            <div class="row align-items-center" style="gap: 16px 0;">
                <div class="col-md-7">
                    <span class="badge border font-size-xs text-muted mb-2" style="background: #F8FAFC;">
                        Active Operational Cycle
                    </span>
                    <h3 class="font-weight-bold text-dark mb-1" style="font-size: 20px;">
                        Current Session: {{ $currentSession }} &rarr; Target: {{ $suggestedNextSession }}
                    </h3>
                    <p class="text-muted font-size-sm mb-0" style="max-width: 600px;">
                        Executing this rollover creates the new academic year master timeline. Class grades and published fee structures are cloned for the new session, while historical archives remain permanently preserved.
                    </p>
                </div>
                <div class="col-md-5">
                    <div class="row text-center" style="gap: 10px 0;">
                        <div class="col-6">
                            <div class="p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                                <span class="d-block text-muted font-size-xs font-weight-medium">Academic Classes</span>
                                <span class="h4 font-weight-bold text-dark mb-0">{{ $classesCount }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                                <span class="d-block text-muted font-size-xs font-weight-medium">Active Sections</span>
                                <span class="h4 font-weight-bold text-dark mb-0">{{ $sectionsCount }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                                <span class="d-block text-muted font-size-xs font-weight-medium">Fee Structures</span>
                                <span class="h4 font-weight-bold text-dark mb-0">{{ $publishedStructuresCount }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                                <span class="d-block text-muted font-size-xs font-weight-medium">Enrolled Students</span>
                                <span class="h4 font-weight-bold text-dark mb-0">{{ $studentsCount }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Rollover Execution Wizard Card --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0">
                        <i class="icon-cog mr-2 text-primary"></i> Configure Academic Rollover Parameters
                    </h5>
                    <small class="text-muted">Specify next session details and automated fee adjustment policies.</small>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.session_rollover.execute') }}" id="rolloverForm">
                        @csrf

                        {{-- 1. Next Session Code --}}
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark font-size-sm mb-1">
                                Target Academic Session Code <span class="text-danger">*</span>:
                            </label>
                            <input type="text" name="next_session" class="form-control form-control-lg font-weight-bold" value="{{ old('next_session', $suggestedNextSession) }}" placeholder="e.g. 2027-2028" required style="border-radius: 8px;">
                            <small class="text-muted">Standard Indian school format: YYYY-YYYY (e.g. 2027-2028).</small>
                        </div>

                        {{-- 2. Fee Structure Cloning & Increase Policy --}}
                        <div class="p-3 bg-light border rounded mb-4" style="border-radius: 10px;">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" name="clone_fee_structures" value="1" class="custom-control-input" id="clone_fees" checked>
                                <label class="custom-control-label font-weight-bold text-dark font-size-sm" for="clone_fees">
                                    Clone All Current Fee Structures to {{ $suggestedNextSession }}
                                </label>
                            </div>
                            <small class="text-muted d-block mb-3">
                                Copies itemized tuition, examination, lab, library, and development fee heads for all {{ $classesCount }} classes.
                            </small>

                            {{-- Optional Percentage Revision --}}
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label class="font-weight-bold font-size-xs text-muted mb-0">
                                        Annual SMC Approved Fee Revision:
                                    </label>
                                    <small class="text-muted d-block">Auto-applies percentage adjustment</small>
                                </div>
                                <div class="col-md-6">
                                    <select name="fee_increase_percent" class="form-control font-weight-bold font-size-sm" style="border-radius: 8px;">
                                        <option value="0">0% (Keep Existing Fee Exactly Same)</option>
                                        <option value="5">5% Annual Inflation Adjustment</option>
                                        <option value="8" selected>8% Recommended Standard CBSE Adjustment</option>
                                        <option value="10">10% Infrastructure Expansion Adjustment</option>
                                        <option value="12">12% Adjustment</option>
                                        <option value="15">15% Adjustment</option>
                                    </select>
                                    <small class="text-muted d-block mt-1">Amounts automatically round to the nearest ₹50.</small>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Set as Active Current Session --}}
                        <div class="p-3 bg-light border rounded mb-4" style="border-radius: 10px;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="set_as_current" value="1" class="custom-control-input" id="set_current" checked>
                                <label class="custom-control-label font-weight-bold text-dark font-size-sm" for="set_current">
                                    Immediately Set as Current Active Session for {{ $school->name }}
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1">
                                Switches active campus operations to the new session. Account Manager can then promote students via their promotion desk.
                            </small>
                        </div>

                        {{-- Statutory Compliance Guarantee --}}
                        <div class="alert alert-info border-0 mb-4" style="background: #EFF6FF; color: #1E40AF; border-radius: 8px; font-size: 13px;">
                            <i class="icon-shield-check mr-2 font-size-lg"></i>
                            <strong>Statutory Non-Destructive Guarantee:</strong> Historical fee receipts, disciplinary fine logs, and examination report cards from {{ $currentSession }} remain permanently protected in immutable read-only archive mode.
                        </div>

                        <div class="d-flex align-items-center justify-content-end" style="gap: 10px;">
                            <button type="button" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" onclick="openRolloverPreviewModal()" style="border-radius: 8px; font-size: 13px;">
                                <i class="icon-eye mr-1 text-primary"></i> Preview Rollover Impact
                            </button>
                            <button type="submit" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;" onclick="return confirm('Execute academic rollover to ' + document.querySelector('[name=next_session]').value + '?');">
                                <i class="icon-play3 mr-1"></i> Execute Academic Session Rollover
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Explanatory Side Guide --}}
        <div class="col-lg-4">
            <div class="card border shadow-sm" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="font-weight-bold text-dark mb-0 font-size-sm">
                        <i class="icon-info22 mr-1 text-primary"></i> 4-Step Rollover Flow
                    </h6>
                </div>
                <div class="card-body p-4">
                    <ol class="pl-3 mb-0 font-size-xs text-muted" style="line-height: 1.8;">
                        <li class="mb-2">
                            <strong class="text-dark">Session Rollover:</strong> School Owner sets the new session and clones fee structures here.
                        </li>
                        <li class="mb-2">
                            <strong class="text-dark">Principal Result Closure:</strong> Principal releases final term results and locks marksheets for {{ $currentSession }}.
                        </li>
                        <li class="mb-2">
                            <strong class="text-dark">Account Manager Auto-Promotion:</strong> Account Manager promotes eligible students from Class 1 &rarr; Class 2 in batch.
                        </li>
                        <li>
                            <strong class="text-dark">Term 1 Demand Generation:</strong> Parents view new Term 1 fees with zero system downtime.
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Dry-Run & Impact Preview Modal --}}
<div class="modal fade" id="modalRolloverPreview" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 16px;">
                        Academic Session Rollover Dry-Run Preview
                    </h5>
                    <small class="text-muted">Review institutional impact before committing changes</small>
                </div>
                <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="opacity: 0.6;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="p-3 mb-3 border rounded" style="background: #F8FAFC; border-color: #E2E8F0; border-radius: 8px;">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="font-size-xs text-muted font-weight-medium">Session Migration:</span>
                        <span class="badge px-2 py-0.5 font-size-xs text-white" id="previewSessionBadge" style="background: #181613;">
                            {{ $currentSession }} &rarr; {{ $suggestedNextSession }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="font-size-xs text-muted font-weight-medium">Fee Increase Applied:</span>
                        <strong class="font-size-xs text-dark" id="previewFeeIncreaseBadge">+8% CBSE Standard</strong>
                    </div>
                </div>

                <div class="mb-3">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted d-block mb-2" style="letter-spacing: 0.5px;">
                        Scope of Automated Actions:
                    </span>
                    <ul class="list-unstyled mb-0 font-size-sm" style="line-height: 2;">
                        <li class="d-flex align-items-center text-dark">
                            <i class="icon-checkmark-circle text-success mr-2 font-size-sm"></i>
                            <span><strong>{{ $classesCount }} Classes &amp; {{ $sectionsCount }} Sections</strong> will be prepared for the new year.</span>
                        </li>
                        <li class="d-flex align-items-center text-dark">
                            <i class="icon-checkmark-circle text-success mr-2 font-size-sm"></i>
                            <span><strong>{{ $publishedStructuresCount }} Published Fee Structures</strong> cloned with rounded ₹50 adjustment.</span>
                        </li>
                        <li class="d-flex align-items-center text-dark">
                            <i class="icon-checkmark-circle text-success mr-2 font-size-sm"></i>
                            <span><strong>{{ $studentsCount }} Scholars</strong> queued for graduation and auto-promotion.</span>
                        </li>
                        <li class="d-flex align-items-center text-dark">
                            <i class="icon-shield-check text-primary mr-2 font-size-sm"></i>
                            <span>Historical receipts &amp; reports for <strong>{{ $currentSession }}</strong> archived in read-only mode.</span>
                        </li>
                    </ul>
                </div>

                <div class="p-2.5 rounded border text-muted font-size-xs" style="background: #F8FAFC; border-color: #E2E8F0;">
                    <i class="icon-info22 text-primary mr-1"></i> Zero downtime: Existing parents and accounts will seamlessly switch to the new active operational cycle.
                </div>
            </div>
            <div class="modal-footer py-2.5 px-4 bg-light border-top d-flex justify-content-between">
                <button type="button" class="btn btn-light border btn-sm font-weight-medium" data-dismiss="modal" style="border-radius: 6px;">Close Preview</button>
                <button type="button" class="btn btn-sm font-weight-bold px-3 text-white" style="background: #181613; border-radius: 6px;" onclick="confirmAndSubmitRollover()">
                    Confirm &amp; Execute Rollover
                </button>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
function openRolloverPreviewModal() {
    var nextSessionVal = document.querySelector('[name=next_session]').value || '{{ $suggestedNextSession }}';
    var feeIncElem = document.querySelector('[name=fee_increase_percent]');
    var feeIncVal = feeIncElem ? feeIncElem.options[feeIncElem.selectedIndex].text : '0%';

    document.getElementById('previewSessionBadge').innerText = '{{ $currentSession }} → ' + nextSessionVal;
    document.getElementById('previewFeeIncreaseBadge').innerText = feeIncVal;

    $('#modalRolloverPreview').modal('show');
}

function confirmAndSubmitRollover() {
    $('#modalRolloverPreview').modal('hide');
    document.getElementById('rolloverForm').submit();
}
</script>
@endsection
@endsection
