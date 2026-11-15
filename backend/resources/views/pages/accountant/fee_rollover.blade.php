@extends('layouts.master')
@section('page_title', 'Annual Fee Schedule Rollover Desk')

@section('content')
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: linear-gradient(135deg, #10223D 0%, #1A365D 100%); color: #fff; border-radius: 12px;">
            <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Current Session</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-white">{{ $currentSession }}</div>
            <div class="font-size-xs text-white-50 mt-1">{{ $currentStudentCount }} Enrolled Scholars</div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Target Rollover Session</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-primary">{{ $targetSession }}</div>
            <div class="font-size-xs text-success font-weight-semibold">Upcoming Academic Year</div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Promoted Scholars</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-success">{{ $promotedCount }}</div>
            <div class="font-size-xs text-muted mt-1">Ready for Class-Aligned Invoices</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Target Fee Heads</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-warning">{{ $nextPayments->count() }}</div>
            <div class="font-size-xs text-muted mt-1">Configured Fee Templates</div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #E2E8F0;">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap" style="padding: 18px 24px; gap: 12px;">
        <div>
            <h5 class="mb-0 font-weight-bold text-dark">
                <i class="icon-sync mr-1 text-primary"></i> One-Click Annual Fee Schedule Rollover
            </h5>
            <span class="font-size-xs text-muted">Automatically generates tuition and facility invoices for all promoted scholars based on their new grade</span>
        </div>
        <div>
            <form method="POST" action="{{ route('accountant.fee_rollover.execute') }}" onsubmit="return confirm('Execute automated fee rollover for {{ $targetSession }}? This will generate invoices for all promoted scholars.');">
                @csrf
                <input type="hidden" name="target_session" value="{{ $targetSession }}">
                <button type="submit" class="btn btn-navy-student px-4 py-2 font-weight-bold shadow-sm" style="background: #10223D; color: #FFF; border-radius: 8px;">
                    <i class="icon-check mr-1 text-success"></i> Execute Annual Fee Rollover
                </button>
            </form>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-7">
                <h6 class="font-weight-bold text-dark mb-2">Automated Rollover Intelligence Protocol</h6>
                <p class="text-muted font-size-sm mb-3">
                    When executed, the system evaluates all scholars promoted to Session <strong class="text-dark">{{ $targetSession }}</strong>. For each scholar, it queries the fee structure of their upgraded class. If new fee heads are not yet duplicated for the new session, the engine seamlessly clones prior session fee templates, binds them to the scholar records, and issues unbilled invoices while preserving all previously authorized concession subsidies.
                </p>
                <div class="d-flex align-items-center flex-wrap" style="gap: 15px;">
                    <span class="badge badge-light p-2 font-size-xs text-dark border">
                        <i class="icon-shield-check text-success mr-1"></i> Multi-Tenant School Isolation Preserved
                    </span>
                    <span class="badge badge-light p-2 font-size-xs text-dark border">
                        <i class="icon-coin-dollar text-primary mr-1"></i> Concessions & Scholarships Retained
                    </span>
                    <span class="badge badge-light p-2 font-size-xs text-dark border">
                        <i class="icon-history text-warning mr-1"></i> Full Audit Trail Logged
                    </span>
                </div>
            </div>
            <div class="col-md-5 mt-3 mt-md-0">
                <div class="p-3" style="background: #F8FAFC; border-radius: 10px; border: 1px dashed #CBD5E1;">
                    <h6 class="font-weight-bold font-size-xs text-uppercase text-muted mb-2">Active Class Fee Coverage</h6>
                    <ul class="list-unstyled mb-0 font-size-sm">
                        @forelse($classes as $c)
                            <li class="d-flex justify-content-between align-items-center py-1 border-bottom border-light">
                                <span class="font-weight-semibold text-dark">{{ $c->name }}</span>
                                <span class="badge badge-pill badge-secondary font-size-xs">
                                    {{ $nextPayments->where('my_class_id', $c->id)->count() }} Heads Defined
                                </span>
                            </li>
                        @empty
                            <li class="text-muted font-size-xs">No classes registered.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
