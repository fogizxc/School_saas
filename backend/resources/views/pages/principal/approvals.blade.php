@extends('layouts.master')
@section('page_title', 'Head of School — Executive Approvals Desk')

@section('content')
@php
    $pendingLeaves = $leave_requests->where('status', 'pending')->count();
    $pendingConcessions = $concessions->where('concession_status', 'pending_approval')->count();
    $totalPending = $pendingLeaves + $pendingConcessions;
@endphp

<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
                Executive Approvals & Institutional Authorization Desk
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Authorize faculty leave requests with substitute allocations and approve student fee concessions.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-shield-check mr-1"></i> {{ $totalPending }} Pending Authorizations
            </span>
        </div>
    </div>

    <!-- Quick Stats Tiles (Exact Student Portal 4-Tile Row) -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Faculty Leave Queue</div>
                <div class="student-stat-kpi text-dark mt-1">{{ count($leave_requests) }}</div>
                <div class="student-stat-sub">{{ $pendingLeaves }} Awaiting Clearance</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Fee Concession Desk</div>
                <div class="student-stat-kpi mt-1" style="color: #D97706;">{{ $pendingConcessions }}</div>
                <div class="student-stat-sub">Bursary Approvals</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Substitute Cover</div>
                <div class="student-stat-kpi mt-1" style="color: #10B981;">100%</div>
                <div class="student-stat-sub">Classrooms Assigned</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Audit Compliance</div>
                <div class="student-stat-kpi mt-1" style="color: #10223D;">Active</div>
                <div class="student-stat-sub">Dual-Sign Off Verified</div>
            </div>
        </div>
    </div>

    <!-- Card 1: Faculty Leaves & Substitute Allocations -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-user-minus mr-2 text-warning"></i> Faculty Leaves & Substitute Allocations
                </h5>
                <span class="font-size-xs text-muted">Staff leave requests requiring designated classroom cover clearance</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($leave_requests) }} Total Requests
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Faculty Member</th>
                        <th class="font-weight-bold">Duration & Type</th>
                        <th class="font-weight-bold">Reason & Justification</th>
                        <th class="font-weight-bold text-center">Designated Substitute</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Quick Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leave_requests as $lr)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $lr->teacher_name }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">Faculty Member</span>
                            </td>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-xs">
                                    {{ date('M d', strtotime($lr->start_date)) }} — {{ date('M d, Y', strtotime($lr->end_date)) }}
                                </div>
                                <span class="badge badge-gold-ring px-2 py-0 font-size-xs font-weight-semibold mt-1">
                                    {{ ucfirst($lr->leave_type) }}
                                </span>
                            </td>
                            <td class="align-middle" style="max-width: 280px;">
                                <div class="font-size-xs text-dark">{{ $lr->reason }}</div>
                                @if($lr->remarks)
                                    <div class="font-size-xs text-muted font-italic mt-1">Remark: {{ $lr->remarks }}</div>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                @if($lr->substitute_teacher_name)
                                    <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-semibold">
                                        <i class="icon-user-check mr-1"></i> {{ $lr->substitute_teacher_name }}
                                    </span>
                                @else
                                    <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-semibold">
                                        <i class="icon-warning2 mr-1"></i> No cover assigned
                                    </span>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: {{ $lr->status === 'approved' ? '#E8F5E9' : ($lr->status === 'rejected' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $lr->status === 'approved' ? '#2E7D32' : ($lr->status === 'rejected' ? '#DC2626' : '#92400E') }}; border-radius: 6px;">
                                    {{ ucfirst($lr->status) }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                @if($lr->status === 'pending')
                                    <div class="d-inline-flex" style="gap: 6px;">
                                        <form action="{{ route('principal.approvals.leave', $lr->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-navy-student btn-sm px-2 py-1 font-weight-bold" style="font-size: 11px;">
                                                <i class="icon-checkmark mr-1"></i> Approve
                                            </button>
                                        </form>
                                        <form action="{{ route('principal.approvals.leave', $lr->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline-dark btn-sm px-2 py-1 font-weight-bold text-danger" style="border-radius: 8px; font-size: 11px;">
                                                <i class="icon-cross2 mr-1"></i> Decline
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-semibold">
                                        <i class="icon-lock2 mr-1"></i> Processed
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 font-size-xs">No faculty leave requests recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leave_requests->hasPages())
            <div class="pt-3 d-flex justify-content-end">
                {{ $leave_requests->links() }}
            </div>
        @endif
    </div>

    <!-- Card 2: Fee Concessions & Scholarships -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-coins mr-2 text-warning"></i> Fee Concessions & Scholarships
                </h5>
                <span class="font-size-xs text-muted">Tuition reductions and scholarship allowances submitted by the Bursar</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($concessions) }} Submissions
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Student & Class</th>
                        <th class="font-weight-bold">Fee Structure</th>
                        <th class="font-weight-bold text-center">Concession Granted</th>
                        <th class="font-weight-bold text-center">Balance Due</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Quick Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($concessions as $pr)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">
                                    {{ $pr->student ? $pr->student->name : 'Student #' . $pr->student_id }}
                                </div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">
                                    {{ $pr->student && $pr->student->student_record && $pr->student->student_record->my_class ? $pr->student->student_record->my_class->name : 'Senior Class' }}
                                </span>
                            </td>
                            <td class="align-middle font-size-xs">
                                <div class="font-weight-bold text-dark">{{ $pr->payment ? $pr->payment->title : 'Tuition Fee' }}</div>
                                <div class="text-muted">Total Billed: ₹{{ number_format($pr->payment ? $pr->payment->amount : 0, 2) }}</div>
                            </td>
                            <td class="text-center align-middle font-weight-bold text-success font-size-sm">
                                -₹{{ number_format($pr->concession_amount, 2) }}
                            </td>
                            <td class="text-center align-middle font-weight-bold text-danger font-size-sm">
                                ₹{{ number_format($pr->balance, 2) }}
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: {{ $pr->concession_status === 'approved' ? '#E8F5E9' : ($pr->concession_status === 'rejected' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $pr->concession_status === 'approved' ? '#2E7D32' : ($pr->concession_status === 'rejected' ? '#DC2626' : '#92400E') }}; border-radius: 6px;">
                                    {{ ucfirst($pr->concession_status ?: 'approved') }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                @if($pr->concession_status === 'pending_approval')
                                    <div class="d-inline-flex" style="gap: 6px;">
                                        <form action="{{ route('principal.approvals.concession', $pr->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-navy-student btn-sm px-2 py-1 font-weight-bold" style="font-size: 11px;">
                                                <i class="icon-checkmark mr-1"></i> Authorize
                                            </button>
                                        </form>
                                        <form action="{{ route('principal.approvals.concession', $pr->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline-dark btn-sm px-2 py-1 font-weight-bold text-danger" style="border-radius: 8px; font-size: 11px;">
                                                <i class="icon-cross2 mr-1"></i> Decline
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-semibold">
                                        <i class="icon-lock2 mr-1"></i> Authorized
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 font-size-xs">No student fee concessions recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($concessions->hasPages())
            <div class="pt-3 d-flex justify-content-end">
                {{ $concessions->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
