@extends('layouts.master')
@section('page_title', 'Daily Cash Handover & Counter Reconciliation')

@section('content')
<div class="content">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- Top Header Bar --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h3 class="font-weight-bold text-dark mb-1" style="letter-spacing: -0.5px;">
                <i class="icon-cash3 mr-2 text-success"></i> Daily Fee Counter Day-End Cash Handover
            </h3>
            <p class="text-muted mb-0 font-size-sm">
                End-of-day treasury reconciliation between Counter Accountant and School Owner &bull;
                <span class="badge badge-light border">{{ $school->name }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            {{-- Date Filter Form --}}
            <form method="GET" action="{{ route('owner.cash_handover') }}" class="form-inline">
                <div class="input-group input-group-sm">
                    <input type="date" name="date" class="form-control font-weight-bold" value="{{ $selectedDate }}">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-dark btn-sm font-weight-bold">
                            <i class="icon-filter3 mr-1"></i> View Date
                        </button>
                    </div>
                </div>
            </form>

            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-bold px-3">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Daily Vitals --}}
    <div class="row mb-4" style="gap: 14px 0;">
        {{-- 1. Physical Cash --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="font-size-xs text-muted font-weight-medium mb-1" style="font-size: 12px; color: #64748B;">
                    Physical Cash In-Hand
                </div>
                <div class="h3 font-weight-bold mb-0 text-dark" style="font-size: 22px; font-weight: 700; color: #0F172A; margin: 4px 0;">
                    &#8377;{{ number_format($cashSum, 2) }}
                </div>
                <small class="text-muted font-size-xs mt-1 d-block" style="font-size: 11.5px; color: #94A3B8;">Delivered physically to treasury</small>
            </div>
        </div>

        {{-- 2. Digital Payments --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="font-size-xs text-muted font-weight-medium mb-1" style="font-size: 12px; color: #64748B;">
                    Digital / UPI / Card
                </div>
                <div class="h3 font-weight-bold mb-0 text-dark" style="font-size: 22px; font-weight: 700; color: #0F172A; margin: 4px 0;">
                    &#8377;{{ number_format($upiPosSum, 2) }}
                </div>
                <small class="text-muted font-size-xs mt-1 d-block" style="font-size: 11.5px; color: #94A3B8;">Settled into school bank account</small>
            </div>
        </div>

        {{-- 3. Cheques & Drafts --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="font-size-xs text-muted font-weight-medium mb-1" style="font-size: 12px; color: #64748B;">
                    Cheques &amp; Bank Drafts
                </div>
                <div class="h3 font-weight-bold mb-0 text-dark" style="font-size: 22px; font-weight: 700; color: #0F172A; margin: 4px 0;">
                    &#8377;{{ number_format($chequeSum, 2) }}
                </div>
                <small class="text-muted font-size-xs mt-1 d-block" style="font-size: 11.5px; color: #94A3B8;">Subject to clearing clearance</small>
            </div>
        </div>

        {{-- 4. Total Daily Inflow --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="font-size-xs text-muted font-weight-medium mb-1" style="font-size: 12px; color: #64748B;">
                    Total Receipts Inflow
                </div>
                <div class="h3 font-weight-bold mb-0 text-dark" style="font-size: 22px; font-weight: 700; color: #0F172A; margin: 4px 0;">
                    &#8377;{{ number_format($totalCollected, 2) }}
                </div>
                <small class="text-muted font-size-xs mt-1 d-block" style="font-size: 11.5px; color: #94A3B8;">{{ $receiptsCount }} receipt(s) issued</small>
            </div>
        </div>
    </div>

    {{-- Main Handover Action Card --}}
    <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        @if($handover && $handover->isAcknowledged())
            {{-- Acknowledged State --}}
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                    <div>
                        <div class="badge badge-success px-2.5 py-1 font-weight-medium font-size-xs mb-2" style="background: #16A34A;">
                            <i class="icon-checkmark-circle mr-1"></i> Cash Handover Reconciled &amp; Acknowledged
                        </div>
                        <h4 class="font-weight-bold text-dark mb-1" style="font-size: 18px;">
                            &#8377;{{ number_format($handover->cash_amount, 2) }} Physical Cash Received into Institutional Vault
                        </h4>
                        <p class="mb-0 text-muted font-size-sm">
                            Acknowledged by <strong>{{ $handover->acknowledgedBy->name ?? 'School Owner' }}</strong> on
                            {{ $handover->acknowledged_at ? $handover->acknowledged_at->format('d M Y, h:i A') : '' }}.
                            @if($handover->notes) &bull; Note: "{{ $handover->notes }}" @endif
                        </p>
                    </div>
                    <div>
                        <span class="badge border p-2 font-weight-medium font-size-xs text-muted" style="background: #F8FAFC;">
                            <i class="icon-lock2 mr-1 text-success"></i> Vault Locked
                        </span>
                    </div>
                </div>
            </div>
        @else
            {{-- Pending State --}}
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                    <div>
                        <span class="badge border font-size-xs text-warning mb-2" style="background: #FFFBEB; border-color: #FDE68A;">
                            <i class="icon-alarm mr-1"></i> Day-End Sign-off Pending
                        </span>
                        <h4 class="font-weight-bold text-dark mb-1" style="font-size: 18px;">
                            Physical Cash Collection: &#8377;{{ number_format($cashSum, 2) }}
                        </h4>
                        <p class="mb-0 text-muted font-size-sm">
                            Fee counter has closed for {{ Carbon\Carbon::parse($selectedDate)->format('d M Y') }}. Verify physical cash in register before confirming receipt.
                        </p>
                    </div>
                    <div>
                        @if($cashSum > 0 || $totalCollected > 0)
                            <button type="button" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" data-toggle="modal" data-target="#modalAcknowledge" style="background: #181613; border: none; border-radius: 8px; font-size: 13.5px;">
                                <i class="icon-checkmark2 mr-1"></i> Acknowledge Cash (&#8377;{{ number_format($cashSum, 2) }})
                            </button>
                        @else
                            <button type="button" class="btn btn-light border font-weight-medium px-4 py-2" disabled style="border-radius: 8px;">
                                No Transactions Today
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Receipts Breakdown & Historical Ledger (2 Columns) --}}
    <div class="row">
        {{-- Column 1: Today's Receipts Audit --}}
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="icon-list3 mr-1 text-primary"></i> Receipts Issued on {{ Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
                    </h6>
                    <span class="badge badge-light border">{{ $dayReceipts->count() }} Records</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 font-size-sm">
                        <thead class="thead-light">
                            <tr>
                                <th>Receipt #</th>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Mode</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dayReceipts as $rc)
                                @php
                                    $stRec = $rc->pr->student->student_record ?? null;
                                @endphp
                                <tr>
                                    <td class="font-weight-bold text-dark font-size-xs">
                                        {{ $rc->receipt_no }}
                                    </td>
                                    <td>
                                        <div class="font-weight-semibold text-dark">{{ $rc->pr->student->name ?? 'Student' }}</div>
                                        <small class="text-muted">{{ $stRec ? $stRec->adm_no : '' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border">
                                            {{ $stRec && $stRec->my_class ? $stRec->my_class->name : 'N/A' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($rc->payment_method === 'cash')
                                            <span class="badge badge-success px-2 py-0.5">Cash</span>
                                        @elseif($rc->payment_method === 'cheque')
                                            <span class="badge badge-warning px-2 py-0.5">Cheque</span>
                                        @else
                                            <span class="badge badge-primary px-2 py-0.5">{{ strtoupper($rc->payment_method) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold text-dark">
                                        ₹{{ number_format($rc->amt_paid, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="icon-info22 mr-1"></i> No receipts issued on this date.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Column 2: Historical Handover Audit Log --}}
        <div class="col-lg-5 mb-4">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="icon-history mr-1 text-success"></i> Handover Audit History
                    </h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 font-size-xs">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th class="text-right">Cash</th>
                                <th class="text-right">Total</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($history as $h)
                                <tr class="{{ $h->handover_date->toDateString() === $selectedDate ? 'table-warning' : '' }}">
                                    <td>
                                        <a href="{{ route('owner.cash_handover', ['date' => $h->handover_date->toDateString()]) }}" class="font-weight-bold text-dark">
                                            {{ $h->handover_date->format('d M Y') }}
                                        </a>
                                        @if($h->acknowledged_at)
                                            <small class="d-block text-muted">Signed {{ $h->acknowledged_at->format('h:i A') }}</small>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold text-success">
                                        ₹{{ number_format($h->cash_amount, 2) }}
                                    </td>
                                    <td class="text-right font-weight-bold text-dark">
                                        ₹{{ number_format($h->total_amount, 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if($h->isAcknowledged())
                                            <span class="badge badge-success px-2 py-0.5">Signed</span>
                                        @else
                                            <span class="badge badge-warning px-2 py-0.5">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        No previous handover records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Modal: Acknowledge Cash Handover --}}
@if($handover && !$handover->isAcknowledged())
    <div class="modal fade" id="modalAcknowledge" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none;">
                <form method="POST" action="{{ route('owner.cash_handover.acknowledge', $handover->id) }}">
                    @csrf
                    <div class="modal-header py-3 px-4 text-white" style="background: #10223D;">
                        <h6 class="modal-title font-weight-bold mb-0">Confirm Cash Receipt</h6>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <div class="text-center mb-3">
                            <span class="text-muted font-size-xs text-uppercase font-weight-bold d-block">Physical Cash to Vault</span>
                            <span class="h3 font-weight-bold text-success mb-0">₹{{ number_format($cashSum, 2) }}</span>
                            <small class="d-block text-muted mt-1">Date: {{ Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</small>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-size-xs font-weight-bold text-dark mb-1">Treasury Receipt Notes (Optional):</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Verified with Bursar, deposited to Safe #2">
                        </div>
                    </div>
                    <div class="modal-footer bg-white py-2 px-3 border-top">
                        <button type="button" class="btn btn-sm btn-light font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm font-weight-bold px-3" style="background: #10223D; color: #FFFFFF;">
                            <i class="icon-checkmark mr-1"></i> Sign &amp; Lock Handover
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
