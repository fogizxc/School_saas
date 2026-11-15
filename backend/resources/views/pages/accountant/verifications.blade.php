@extends('layouts.master')
@section('page_title', 'Offline Payment Verification Queue')

@section('content')
{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #10223D; font-size: 24px; letter-spacing: -0.3px;">Payment Verifications</h2>
        <div class="text-muted font-size-sm">
            Review offline submissions, verify bank statements, and issue official numbered receipts
        </div>
    </div>

    <div class="d-flex align-items-center mt-3 mt-md-0 flex-wrap" style="gap: 10px;">
        @if($pending_count > 0)
            <form action="{{ route('accountant.verify_all_pending') }}" method="POST" class="d-inline" onsubmit="return confirm('Verify all {{ $pending_count }} pending offline submissions and issue official digital receipts?');">
                @csrf
                <button type="submit" class="btn btn-sm font-weight-bold px-3 py-2" style="background: #059669; color: #FFFFFF; border-radius: 8px; border: none;">
                    <i class="icon-checkmark-circle mr-1"></i> Approve All Pending ({{ $pending_count }})
                </button>
            </form>
        @endif

        <a href="{{ route('accountant.dashboard') }}" class="btn btn-sm btn-light border font-weight-semibold px-3 py-2" style="border-radius: 8px;">
            <i class="icon-arrow-left8 mr-1 text-muted"></i> Financial Desk
        </a>

        <a href="{{ route('accountant.audit_trail') }}" class="btn btn-sm btn-light border font-weight-semibold px-3 py-2" style="border-radius: 8px;">
            <i class="icon-history mr-1 text-muted"></i> Audit Trail
        </a>
    </div>
</div>

@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #ECFDF5; border-color: #10B981; color: #065F46; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i></span> {{ session('flash_success') }}
    </div>
@endif

@if(session('flash_danger'))
    <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FEF2F2; border-color: #EF4444; color: #991B1B; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i></span> {{ session('flash_danger') }}
    </div>
@endif

@if(session('flash_warning'))
    <div class="alert alert-warning alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FFFBEB; border-color: #F59E0B; color: #92400E; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-warning22 mr-1"></i></span> {{ session('flash_warning') }}
    </div>
@endif

{{-- Top Summary Strip --}}
<div class="row mb-4">
    <div class="col-sm-6 col-xl-3 mb-3">
        <a href="{{ route('accountant.verifications', ['status' => 'pending_verification']) }}" class="text-decoration-none">
            <div class="kpi-metric-card {{ $status === 'pending_verification' ? 'active-filter-card' : '' }}" style="border-color: rgba(180, 83, 9, 0.3);">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="kpi-label" style="color: #B45309;">Pending Review</div>
                    <span class="badge badge-warning px-2 py-0 font-size-xs" style="background: #FEF3C7; color: #B45309;">Queue</span>
                </div>
                <div class="kpi-number" style="color: #B45309;">{{ $pending_count }}</div>
                <div class="kpi-subtext text-muted">Awaiting bank reconciliation</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <a href="{{ route('accountant.verifications', ['status' => 'issued']) }}" class="text-decoration-none">
            <div class="kpi-metric-card {{ in_array($status, ['issued', 'verified']) ? 'active-filter-card' : '' }}">
                <div class="kpi-label text-success">Verified & Issued</div>
                <div class="kpi-number text-success">{{ $verified_count }}</div>
                <div class="kpi-subtext text-muted">Official receipts active</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <a href="{{ route('accountant.verifications', ['status' => 'rejected']) }}" class="text-decoration-none">
            <div class="kpi-metric-card {{ $status === 'rejected' ? 'active-filter-card' : '' }}">
                <div class="kpi-label text-danger">Rejected</div>
                <div class="kpi-number text-danger">{{ $rejected_count }}</div>
                <div class="kpi-subtext text-muted">Disputed / unverified UTRs</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <a href="{{ route('accountant.verifications', ['status' => 'all']) }}" class="text-decoration-none">
            <div class="kpi-metric-card {{ $status === 'all' ? 'active-filter-card' : '' }}">
                <div class="kpi-label text-dark">Total Processed</div>
                <div class="kpi-number text-dark">{{ $total_count }}</div>
                <div class="kpi-subtext text-muted">All historical transactions</div>
            </div>
        </a>
    </div>
</div>

{{-- Main Queue Card --}}
<div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
    {{-- Header with Filter Pills and Search Bar --}}
    <div class="p-3 bg-white border-bottom">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center" style="gap: 12px;">
            {{-- Status Pills --}}
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <a href="{{ route('accountant.verifications', ['status' => 'pending_verification']) }}" 
                   class="btn btn-sm btn-filter-pill {{ $status === 'pending_verification' ? 'active' : '' }}">
                    Pending ({{ $pending_count }})
                </a>
                <a href="{{ route('accountant.verifications', ['status' => 'issued']) }}" 
                   class="btn btn-sm btn-filter-pill {{ in_array($status, ['issued', 'verified']) ? 'active' : '' }}">
                    Verified ({{ $verified_count }})
                </a>
                <a href="{{ route('accountant.verifications', ['status' => 'rejected']) }}" 
                   class="btn btn-sm btn-filter-pill {{ $status === 'rejected' ? 'active' : '' }}">
                    Rejected ({{ $rejected_count }})
                </a>
                <a href="{{ route('accountant.verifications', ['status' => 'reversed']) }}" 
                   class="btn btn-sm btn-filter-pill {{ $status === 'reversed' ? 'active' : '' }}">
                    Reversed ({{ $reversed_count }})
                </a>
                <a href="{{ route('accountant.verifications', ['status' => 'all']) }}" 
                   class="btn btn-sm btn-filter-pill {{ $status === 'all' ? 'active' : '' }}">
                    All ({{ $total_count }})
                </a>
            </div>

            {{-- Filter Form --}}
            <form action="{{ route('accountant.verifications') }}" method="GET" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <input type="hidden" name="status" value="{{ $status }}">
                
                <select name="method" class="form-control form-control-sm" style="width: 150px; border-radius: 6px;" onchange="this.form.submit()">
                    <option value="">All Methods</option>
                    <option value="upi" {{ request('method') == 'upi' ? 'selected' : '' }}>UPI / QR</option>
                    <option value="bank_transfer" {{ request('method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="cash" {{ request('method') == 'cash' ? 'selected' : '' }}>Cash Counter</option>
                    <option value="cheque" {{ request('method') == 'cheque' ? 'selected' : '' }}>Cheque</option>
                    <option value="gateway" {{ request('method') == 'gateway' ? 'selected' : '' }}>Online Gateway</option>
                </select>

                <div class="input-group input-group-sm" style="width: 220px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0"><i class="icon-search4 font-size-xs text-muted"></i></span>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-left-0" placeholder="Search Ref, Student..." style="border-radius: 0 6px 6px 0;">
                </div>

                <button type="submit" class="btn btn-sm btn-dark font-weight-semibold px-2" style="border-radius: 6px;">
                    Filter
                </button>

                @if(request()->hasAny(['method', 'search', 'class_id']))
                    <a href="{{ route('accountant.verifications', ['status' => $status]) }}" class="btn btn-sm btn-light border px-2" title="Reset Filters" style="border-radius: 6px;">
                        <i class="icon-reset text-muted"></i>
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Queue Table --}}
    <div class="table-responsive" style="min-height: 400px;">
        <table class="table table-hover mb-0">
            <thead style="background: #F8FAFC;">
                <tr class="font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px; border-bottom: 1px solid #E2E8F0;">
                    <th style="padding: 12px 16px;">Student & Class</th>
                    <th style="padding: 12px 16px;">Fee Head & Receipt</th>
                    <th style="padding: 12px 16px;">Method</th>
                    <th style="padding: 12px 16px;">Reference / UTR</th>
                    <th style="padding: 12px 16px;">Amount</th>
                    <th style="padding: 12px 16px;">Proof Slip</th>
                    <th style="padding: 12px 16px;">Status</th>
                    <th style="padding: 12px 16px;">Submitted</th>
                    <th style="padding: 12px 16px; text-align: right; min-width: 160px; white-space: nowrap;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($receipts as $rc)
                    <tr>
                        <td style="padding: 12px 16px;">
                            <div class="font-weight-semibold text-dark">{{ $rc->pr->student->name ?? 'Student' }}</div>
                            <div class="font-size-xs text-muted">
                                {{ $rc->pr->student->student_record->my_class->name ?? 'General' }} &bull; {{ $rc->pr->student->student_record->adm_no ?? 'ADM-001' }}
                            </div>
                        </td>

                        <td style="padding: 12px 16px;">
                            <div class="font-weight-semibold font-size-sm text-dark">{{ $rc->pr->payment->title ?? 'School Fee' }}</div>
                            @if($rc->receipt_no)
                                <code class="font-size-xs text-primary font-weight-bold">{{ $rc->receipt_no }}</code>
                            @endif
                        </td>

                        <td style="padding: 12px 16px;">
                            <span class="badge-method badge-method-{{ $rc->payment_method }}">
                                {{ strtoupper(str_replace('_', ' ', $rc->payment_method)) }}
                            </span>
                        </td>

                        <td style="padding: 12px 16px;">
                            <code class="font-weight-semibold font-size-xs text-dark">{{ $rc->transaction_reference ?: 'COUNTER-CASH' }}</code>
                            @if($rc->notes)
                                <div class="font-size-xs text-muted mt-1" style="max-width: 220px;">
                                    <i class="icon-info22 font-size-xs mr-1 text-muted"></i>{{ $rc->notes }}
                                </div>
                            @endif
                        </td>

                        <td style="padding: 12px 16px;" class="font-weight-bold text-success font-size-sm">
                            ${{ number_format($rc->amt_paid, 2) }}
                        </td>

                        <td style="padding: 12px 16px;">
                            @if($rc->evidence_file)
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2 font-size-xs font-weight-semibold" onclick="showProofModal('{{ asset($rc->evidence_file) }}', '{{ $rc->transaction_reference }}', '{{ $rc->pr->student->name ?? 'Student' }}')">
                                    <i class="icon-file-picture mr-1 text-primary"></i> View Slip
                                </button>
                            @else
                                <span class="text-muted font-size-xs">No Slip</span>
                            @endif
                        </td>

                        <td style="padding: 12px 16px;">
                            @if($rc->status === 'pending_verification')
                                <span class="badge-status badge-status-pending">Pending Review</span>
                            @elseif(in_array($rc->status, ['issued', 'verified']))
                                <span class="badge-status badge-status-verified">Verified & Issued</span>
                                @if($rc->whatsapp_dispatched)
                                    <div class="mt-1">
                                        <span class="badge badge-pill badge-light border text-success font-size-xs" style="font-size: 10px; background: #E8F5E9; border-color: #A5D6A7 !important;" title="WhatsApp confirmation delivered to guardian on {{ $rc->whatsapp_sent_at }}">
                                            <i class="icon-bubble-dots4 mr-1"></i> WhatsApp Slip Sent
                                        </span>
                                    </div>
                                @endif
                                @if($rc->is_locked)
                                    <div class="mt-1">
                                        <span class="badge badge-pill badge-dark font-size-xs" style="font-size: 9.5px; background: #10223D;" title="{{ $rc->locked_reason }}">
                                            <i class="icon-lock2 mr-1 text-warning"></i> Fraud-Locked
                                        </span>
                                    </div>
                                @endif
                            @elseif($rc->status === 'rejected')
                                <span class="badge-status badge-status-rejected">Rejected</span>
                            @elseif($rc->status === 'reversed')
                                <span class="badge-status badge-status-reversed">Reversed</span>
                            @else
                                <span class="badge badge-light border font-size-xs">{{ strtoupper($rc->status) }}</span>
                            @endif
                        </td>

                        <td style="padding: 12px 16px;">
                            <div class="font-size-xs text-dark font-weight-semibold">{{ $rc->created_at->format('M d, Y') }}</div>
                            <div class="font-size-xs text-muted">{{ $rc->created_at->diffForHumans() }}</div>
                        </td>

                        <td style="padding: 12px 16px; text-align: right; min-width: 160px; white-space: nowrap;">
                            @if($rc->status === 'pending_verification')
                                <form action="{{ route('accountant.verify', $rc->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Verify payment of ${{ number_format($rc->amt_paid, 2) }} and issue official receipt?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success py-1 px-2 font-weight-semibold font-size-xs mr-1" style="border-radius: 6px;">
                                        <i class="icon-checkmark mr-1"></i> Approve
                                    </button>
                                </form>

                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 font-size-xs" style="border-radius: 6px;" onclick="openRejectModal('{{ $rc->id }}', '{{ $rc->pr->student->name ?? 'Student' }}', '{{ number_format($rc->amt_paid, 2) }}', '{{ $rc->transaction_reference }}')">
                                    <i class="icon-cross2"></i> Reject
                                </button>
                            @elseif(in_array($rc->status, ['issued', 'verified']))
                                <button type="button" class="btn btn-sm btn-light border py-1 px-2 font-size-xs font-weight-semibold mr-1" onclick="openReceiptModal({{ $rc->id }})">
                                    <i class="icon-receipt mr-1 text-primary"></i> Receipt
                                </button>

                                @if($rc->reversal_requested)
                                    <span class="badge badge-warning py-1 px-2 font-size-xs text-dark" style="background: #FEF3C7; border: 1px solid #F59E0B;" title="{{ $rc->reversal_request_reason }}">
                                        <i class="icon-hourglass mr-1"></i> Owner Review Pending
                                    </span>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2 font-size-xs font-weight-semibold text-dark" style="border-radius: 6px;" onclick="openReversalModal('{{ $rc->id }}', '{{ $rc->receipt_no ?: $rc->transaction_reference }}', '{{ number_format($rc->amt_paid, 2) }}')" title="WhatsApp slip dispatched. Cashier cannot alter; click to request School Owner authorization.">
                                        <i class="icon-shield-notice mr-1 text-danger"></i> Request Reversal
                                    </button>
                                @endif
                            @elseif($rc->status === 'rejected')
                                <span class="text-danger font-size-xs font-weight-semibold" title="{{ $rc->rejection_reason }}">
                                    <i class="icon-info22 mr-1"></i> {{ $rc->rejection_reason ?: 'Declined' }}
                                </span>
                            @elseif($rc->status === 'reversed')
                                <span class="text-muted font-size-xs">Reversed by Board</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="icon-file-check2 icon-2x text-muted mb-2 d-block"></i>
                            No transactions matching the selected filter criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($receipts->hasPages())
        <div class="p-3 bg-white border-top d-flex justify-content-between align-items-center">
            <span class="font-size-xs text-muted">Showing {{ $receipts->firstItem() }} to {{ $receipts->lastItem() }} of {{ $receipts->total() }} records</span>
            {{ $receipts->links() }}
        </div>
    @endif
</div>

{{-- Disciplinary Sanction Fines Queue (Cross-Wired from Principal Office) --}}
<div class="card border-0 shadow-sm mt-4" style="border-radius: 14px; overflow: hidden; background: #fff;">
    <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #10223D 0%, #1E3A8A 100%);">
        <div class="d-flex align-items-center">
            <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,0.15); color: #F59E0B;">
                <i class="icon-hammer font-size-lg"></i>
            </div>
            <div>
                <h6 class="font-weight-bold text-white mb-0" style="letter-spacing: -0.2px;">Principal Disciplinary Sanctions & Fines Queue</h6>
                <span class="text-white opacity-75 font-size-xs">Fines imposed by the Head of School awaiting Bursary collection and fee ledger reconciliation</span>
            </div>
        </div>
        <div>
            @if(isset($pending_disciplinary_fines) && $pending_disciplinary_fines->count() > 0)
                <span class="badge badge-warning font-weight-bold px-3 py-1 text-dark" style="border-radius: 20px; font-size: 11px;">
                    {{ $pending_disciplinary_fines->count() }} PENDING COLLECTION (${{ number_format($pending_disciplinary_fines->sum('fine_amount'), 2) }})
                </span>
            @else
                <span class="badge badge-success font-weight-bold px-3 py-1" style="border-radius: 20px; font-size: 11px;">
                    <i class="icon-checkmark3 mr-1"></i> ALL FINES CLEARED
                </span>
            @endif
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead style="background: #F8FAFC; border-bottom: 2px solid #E2E8F0;">
                <tr class="font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px;">
                    <th class="py-3 pl-4">Scholar Details</th>
                    <th class="py-3">Infraction & Offense</th>
                    <th class="py-3">Severity</th>
                    <th class="py-3">Incident Date</th>
                    <th class="py-3 text-right">Sanction Fine</th>
                    <th class="py-3 text-center">Bursary Status</th>
                    <th class="py-3 pr-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pending_disciplinary_fines ?? [] as $fine)
                    <tr>
                        <td class="pl-4 py-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center text-white font-weight-bold" style="width: 32px; height: 32px; background: #4E0D1B; font-size: 11px;">
                                    {{ substr($fine->student->user->name ?? 'S', 0, 1) }}
                                </div>
                                <div>
                                    <strong class="text-dark font-size-sm d-block">{{ $fine->student->user->name ?? 'Student' }}</strong>
                                    <span class="text-muted font-size-xs">Adm: {{ $fine->student->adm_no ?? 'N/A' }} • {{ $fine->student->my_class->name ?? 'Class' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="font-weight-semibold text-dark font-size-sm d-block">{{ $fine->offense_title }}</span>
                            <span class="text-muted font-size-xs">{{ \Illuminate\Support\Str::limit($fine->description, 60) }}</span>
                        </td>
                        <td class="py-3">
                            @if($fine->severity === 'high')
                                <span class="badge badge-danger px-2 py-1 font-size-xs text-uppercase font-weight-bold">Severe</span>
                            @elseif($fine->severity === 'medium')
                                <span class="badge badge-warning px-2 py-1 font-size-xs text-uppercase font-weight-bold text-dark">Moderate</span>
                            @else
                                <span class="badge badge-secondary px-2 py-1 font-size-xs text-uppercase font-weight-bold">Minor</span>
                            @endif
                        </td>
                        <td class="py-3 font-size-sm text-muted">
                            {{ \Carbon\Carbon::parse($fine->incident_date)->format('M d, Y') }}
                        </td>
                        <td class="py-3 text-right font-weight-bold font-size-sm" style="color: #DC2626;">
                            ${{ number_format($fine->fine_amount, 2) }}
                        </td>
                        <td class="py-3 text-center">
                            <span class="badge badge-warning px-2 py-1 font-size-xs text-uppercase font-weight-bold" style="background: #FEF3C7; color: #92400E;">
                                Pending Bursary
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-right">
                            <form action="{{ route('accountant.collect_fine', $fine->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirm collection of ${{ number_format($fine->fine_amount, 2) }} disciplinary sanction fine and issue official receipt entry?');">
                                @csrf
                                <button type="submit" class="btn btn-sm font-weight-bold px-3 py-1 shadow-sm" style="background: #059669; color: #fff; border-radius: 8px; border: none; font-size: 11.5px;">
                                    <i class="icon-coins mr-1"></i> Collect Fine & Clear
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted font-size-sm">
                            <i class="icon-checkmark-circle text-success mr-1"></i> No pending disciplinary fines awaiting collection. All accounts in good order.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal 1: Rejection Modal --}}
<div class="modal fade" id="rejectSubmissionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #4E0D1B, #762E42); border-radius: 12px 12px 0 0;">
                <h6 class="modal-title font-weight-bold text-white mb-0">Reject Payment Submission</h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="rejectModalForm" action="" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <p class="font-size-sm text-dark mb-3">
                        Rejecting payment of <strong id="rejectModalAmt">$0.00</strong> (Ref: <code id="rejectModalRef">—</code>) for <strong id="rejectModalStudent">Student</strong>.
                    </p>
                    <div class="form-group mb-2">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Quick Reason Presets</label>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 font-size-xs" onclick="setRejectReason('Deposit not found on school bank credit statement')">Statement Mismatch</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 font-size-xs" onclick="setRejectReason('Illegible or blurred teller slip image uploaded')">Illegible Slip</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 font-size-xs" onclick="setRejectReason('Deposited amount does not match invoice obligation')">Incorrect Amount</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 font-size-xs" onclick="setRejectReason('Duplicate submission of previously verified slip')">Duplicate Slip</button>
                        </div>
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" id="rejectionReasonText" class="form-control form-control-sm" rows="3" placeholder="e.g. UTR not found on school bank credit statement, invalid deposit slip..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger font-weight-semibold px-3">
                        Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Reversal Modal --}}
<div class="modal fade" id="reversalModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #10223D, #1E293B); border-radius: 12px 12px 0 0;">
                <h6 class="modal-title font-weight-bold text-white mb-0"><i class="icon-shield-notice mr-2 text-warning"></i> Escalate Reversal to School Owner</h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="reversalModalForm" action="" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning py-2 px-3 font-size-xs mb-3 d-flex align-items-center" style="border-radius: 8px; background: #FFFBEB; border: 1px solid #FCD34D; color: #92400E;">
                        <i class="icon-shield-check mr-2 font-size-lg text-warning"></i>
                        <div>
                            <strong>Anti-Fraud Security Lock Active:</strong> An official digital receipt & WhatsApp confirmation was already transmitted to the guardian. Cashiers cannot unilaterally alter or reverse confirmed bills.
                        </div>
                    </div>
                    <p class="font-size-sm text-dark mb-3">
                        Filing an Escalated Reversal Request for Receipt <strong id="reversalModalRef">—</strong> (<strong class="text-danger" id="reversalModalAmt">$0.00</strong>). This request will be routed directly to the <strong>School Owner / Board Audit Sentinel</strong> for verification and sign-off.
                    </p>
                    <div class="form-group mb-0">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Mandatory Audit Justification <span class="text-danger">*</span></label>
                        <textarea name="reversal_reason" class="form-control form-control-sm" rows="3" placeholder="Explain why this accepted bill requires reversal (e.g. Bank dishonored cheque advice attached, cashier double entry confirmed with parent)..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-semibold px-3 text-white" style="background: #4E0D1B;">
                        <i class="icon-paperplane mr-1"></i> Submit to School Owner for Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: Proof Slip Lightbox Modal --}}
<div class="modal fade" id="proofSlipModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header py-3 px-4" style="background: #10223D; border-radius: 12px 12px 0 0;">
                <div>
                    <h6 class="modal-title font-weight-bold text-white mb-0">Offline Payment Proof Slip</h6>
                    <span class="font-size-xs text-white-50" id="proofModalSubtitle">Student &bull; Ref</span>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3 text-center bg-dark" style="overflow: auto;">
                <img src="" id="proofModalImg" class="img-fluid rounded" style="max-height: 480px; object-fit: contain; transition: transform 0.2s ease;">
            </div>
            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-1" onclick="zoomProofSlip(1.2)"><i class="icon-zoomin3"></i> Zoom In</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-1" onclick="zoomProofSlip(1)"><i class="icon-reset"></i> Reset</button>
                    <a href="#" id="proofModalOpenTab" target="_blank" class="btn btn-sm btn-link text-primary"><i class="icon-new-tab mr-1"></i> Open Original</a>
                </div>
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 4: Official Digital Receipt Voucher Modal --}}
<div class="modal fade" id="receiptVoucherModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #10223D, #1A365D); border-radius: 12px 12px 0 0;">
                <div class="d-flex align-items-center">
                    <i class="icon-receipt mr-2 font-size-lg" style="color: #D5AF62;"></i>
                    <div>
                        <h6 class="modal-title font-weight-bold text-white mb-0">Official Fee Receipt</h6>
                        <span class="font-size-xs text-white-50" id="voucherReceiptNo">LUM-2026-REC-00000</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4" id="printableReceiptArea">
                <div class="p-3 bg-light rounded mb-3 border">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-success px-2 py-1 font-size-xs" id="voucherFeeHead">TUITION FEE</span>
                        <span class="font-size-xs text-muted font-weight-semibold" id="voucherDate">Oct 23, 2026</span>
                    </div>
                    <h5 class="font-weight-bold text-dark mb-1" id="voucherAmount">$0.00</h5>
                    <div class="font-size-xs text-muted" id="voucherFeeTitle">School Fee Title</div>
                </div>

                <div class="row font-size-xs mb-3">
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Student:</span>
                        <span class="font-weight-semibold text-dark" id="voucherStudent">—</span>
                    </div>
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Class & Adm No:</span>
                        <span class="font-weight-semibold text-dark" id="voucherClassAdm">—</span>
                    </div>
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Payment Method:</span>
                        <span class="font-weight-semibold text-dark" id="voucherMethod">—</span>
                    </div>
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Transaction Ref:</span>
                        <code class="font-weight-semibold text-dark" id="voucherRef">—</code>
                    </div>
                    <div class="col-6 mt-1">
                        <span class="text-muted d-block">Remaining Balance:</span>
                        <span class="font-weight-semibold text-danger" id="voucherBalance">$0.00</span>
                    </div>
                    <div class="col-6 mt-1">
                        <span class="text-muted d-block">Verified by:</span>
                        <span class="font-weight-semibold text-success" id="voucherVerifier">—</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 d-flex justify-content-between">
                <a href="#" id="voucherFullPageLink" target="_blank" class="btn btn-sm btn-link text-primary font-weight-semibold p-0">
                    <i class="icon-new-tab mr-1"></i> Open Full Voucher
                </a>
                <div>
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
        </div>
    </div>
</div>

<style>
/* Sleek Metric Cards */
.kpi-metric-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 18px 20px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    position: relative;
}
.kpi-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.06);
}
.active-filter-card {
    border-color: #10223D !important;
    background: #F8FAFC !important;
    box-shadow: 0 0 0 2px rgba(16, 34, 61, 0.15) !important;
}
.kpi-metric-card .kpi-label {
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    margin-bottom: 6px;
}
.kpi-metric-card .kpi-number {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 6px;
    letter-spacing: -0.5px;
}
.kpi-metric-card .kpi-subtext {
    font-size: 12px;
}

/* Filter Pills */
.btn-filter-pill {
    background: #F1F5F9;
    color: #475569;
    border: none;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    padding: 5px 14px;
    transition: all 0.15s ease;
}
.btn-filter-pill:hover {
    background: #E2E8F0;
    color: #0F172A;
}
.btn-filter-pill.active {
    background: #10223D !important;
    color: #FFFFFF !important;
}

/* Method Badges */
.badge-method {
    display: inline-block;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 4px;
}
.badge-method-upi { background: #EDE9FE; color: #6D28D9; }
.badge-method-bank_transfer { background: #DBEAFE; color: #1E40AF; }
.badge-method-cash { background: #DCFCE7; color: #15803D; }
.badge-method-pos_card { background: #FCE7F3; color: #BE185D; }
.badge-method-cheque { background: #FEF3C7; color: #B45309; }
.badge-method-gateway { background: #E0E7FF; color: #4338CA; }

/* Status Badges */
.badge-status {
    display: inline-block;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 4px;
}
.badge-status-pending { background: #FEF3C7; color: #B45309; }
.badge-status-verified { background: #DCFCE7; color: #15803D; }
.badge-status-rejected { background: #FEE2E2; color: #B91C1C; }
.badge-status-reversed { background: #F1F5F9; color: #475569; }
</style>

<script>
function openRejectModal(id, studentName, amt, ref) {
    document.getElementById('rejectModalStudent').textContent = studentName;
    document.getElementById('rejectModalAmt').textContent = '$' + amt;
    document.getElementById('rejectModalRef').textContent = ref;
    document.getElementById('rejectModalForm').action = '/accountant/reject/' + id;
    $('#rejectSubmissionModal').modal('show');
}

function openReversalModal(id, ref, amt) {
    document.getElementById('reversalModalRef').textContent = ref;
    document.getElementById('reversalModalAmt').textContent = '$' + amt;
    document.getElementById('reversalModalForm').action = '/accountant/reversal/' + id;
    $('#reversalModal').modal('show');
}

function setRejectReason(reason) {
    document.getElementById('rejectionReasonText').value = reason;
}

let currentProofZoom = 1;
function zoomProofSlip(factor) {
    currentProofZoom = factor === 1 ? 1 : (currentProofZoom * factor);
    if (currentProofZoom > 3) currentProofZoom = 3;
    if (currentProofZoom < 0.5) currentProofZoom = 0.5;
    document.getElementById('proofModalImg').style.transform = 'scale(' + currentProofZoom + ')';
}

function showProofModal(imgUrl, ref, studentName) {
    currentProofZoom = 1;
    document.getElementById('proofModalImg').style.transform = 'scale(1)';
    document.getElementById('proofModalImg').src = imgUrl;
    document.getElementById('proofModalSubtitle').textContent = studentName + ' • Ref: ' + ref;
    const tabLink = document.getElementById('proofModalOpenTab');
    if (tabLink) {
        tabLink.href = imgUrl;
    }
    $('#proofSlipModal').modal('show');
}

function openReceiptModal(id) {
    const fullLink = document.getElementById('voucherFullPageLink');
    if (fullLink) {
        fullLink.href = '/accountant/receipt-voucher/' + id;
    }
    fetch('/accountant/receipt-voucher/' + id, {
        headers: { 
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            const r = data.receipt;
            document.getElementById('voucherReceiptNo').textContent = r.receipt_no;
            document.getElementById('voucherDate').textContent = r.date;
            document.getElementById('voucherAmount').textContent = '$' + r.amount;
            document.getElementById('voucherFeeHead').textContent = r.fee_head;
            document.getElementById('voucherFeeTitle').textContent = r.fee_title;
            document.getElementById('voucherStudent').textContent = r.student_name;
            document.getElementById('voucherClassAdm').textContent = r.class_name + ' (' + r.adm_no + ')';
            document.getElementById('voucherMethod').textContent = r.payment_method;
            document.getElementById('voucherRef').textContent = r.transaction_ref;
            document.getElementById('voucherBalance').textContent = '$' + r.balance_remaining;
            document.getElementById('voucherVerifier').textContent = r.verifier_name;
            $('#receiptVoucherModal').modal('show');
        }
    })
    .catch(err => {
        console.error(err);
        window.open('/accountant/receipt-voucher/' + id, '_blank');
    });
}
</script>
@endsection
