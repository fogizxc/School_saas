@extends('layouts.master')
@section('page_title', 'Fees & Payments')

@section('content')
{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <div class="d-flex align-items-center mb-1">
            <a href="{{ route('my_children') }}" class="text-muted mr-2 font-size-sm">
                <i class="icon-arrow-left8 mr-1"></i> My Children
            </a>
            <span class="text-muted mr-2 font-size-sm">/</span>
            <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Fees & Finance</span>
        </div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">
            <i class="icon-coin-dollar mr-2 text-warning"></i> School Fees & Financial Standing
        </h2>
        <div style="color: #4B5563; font-size: 14.5px;">
            Tuition schedules, itemized annual installments, and official payment receipts for <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>
        </div>
    </div>

    {{-- Multi-Child Switcher & Top Actions --}}
    <div class="d-flex align-items-center mt-3 mt-md-0 flex-wrap" style="gap: 10px;">
        @if($children->count() > 1)
            <div class="d-flex align-items-center" style="gap: 8px;">
                @foreach($children as $ch)
                    @php
                        $isActive = ($selectedChild && $selectedChild->id == $ch->id);
                        $childPhoto = ($ch && $ch->user && $ch->user->photo) ? $ch->user->photo : Qs::getDefaultUserImage();
                    @endphp
                    <a href="{{ route('parent.fees', ['child' => $ch->id]) }}" 
                       class="parent-child-pill {{ $isActive ? 'active' : 'inactive' }}"
                       style="transition: all 0.2s ease;">
                        @if($isActive)
                            <div class="parent-child-check-badge"><i class="icon-checkmark3" style="font-size: 9px;"></i></div>
                        @endif
                        <img src="{{ $childPhoto }}" class="rounded-circle mr-2" style="width: 28px; height: 28px; object-fit: cover;" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                        <span style="font-size: 12.5px; font-weight: 700;">{{ $ch->user->name }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 7px 14px;" onclick="handleAdmitCardClick()">
            <i class="icon-printer mr-1 text-warning"></i> Print Admit Card
        </button>
        <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px; padding: 7px 14px;" onclick="openBankVoucherModal()">
            <i class="icon-file-text2 mr-1 text-warning"></i> Fee Payment Voucher
        </button>
    </div>
</div>

{{-- Financial Summary Cards (With Click-to-Pay Balance Due) --}}
<div class="row mb-4">
    <div class="col-sm-6 col-xl-4 mb-3">
        <div class="parent-card p-4 text-center h-100 d-flex flex-column justify-content-between" style="border-radius: 14px;">
            <div>
                <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Total Annual Schedule</div>
                <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 32px;">₹{{ number_format($totalFee) }}</div>
            </div>
            <div class="mt-2">
                <span class="badge badge-light border px-2 py-1 font-size-xs">Session {{ Qs::getSetting('current_session') ?? (date('Y') . '-' . (date('Y') + 1)) }} &bull; {{ $wholeYearSchedule->count() }} Installments</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-3">
        <div class="parent-card p-4 text-center h-100 d-flex flex-column justify-content-between" style="border-radius: 14px;">
            <div>
                <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Total Paid to Date</div>
                <div class="font-weight-bold mt-1 text-success" style="font-size: 32px;">₹{{ number_format($totalPaid) }}</div>
            </div>
            <div class="mt-2">
                <span class="badge badge-success px-2 py-1 font-size-xs"><i class="icon-shield-check mr-1"></i> Verified Credits</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 mb-3">
        {{-- Clickable Balance Due Card --}}
        <div class="parent-card p-4 text-center balance-card-clickable h-100 d-flex flex-column justify-content-between" 
             style="border-radius: 14px; border: 2px solid {{ $totalPending > 0 ? '#4E0D1B' : '#10B981' }} !important; background: {{ $totalPending > 0 ? '#FFFDF8' : '#F0FDF4' }};"
             onclick="handleBalanceDueClick()"
             title="{{ $totalPending > 0 ? 'Click to settle outstanding balance' : 'All fees cleared' }}">
            <div>
                <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                    Outstanding Balance Due
                </div>
                <div class="font-weight-bold mt-1" style="color: {{ $totalPending > 0 ? '#4E0D1B' : '#10B981' }}; font-size: 32px;">
                    ₹{{ number_format($totalPending) }}
                </div>
            </div>
            <div class="mt-2">
                @if($totalPending > 0)
                    <button type="button" class="btn btn-sm btn-block text-white font-weight-bold py-1 shadow-sm" style="background: #4E0D1B; border-radius: 6px; font-size: 12px;" onclick="handleBalanceDueClick()">
                        <i class="icon-credit-card mr-1 text-warning"></i> Settle Balance Due
                    </button>
                @else
                    <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold">
                        <i class="icon-checkmark3 mr-1"></i> 100% Cleared &bull; Zero Balance
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Examination Admit Card Financial Clearance Gate (Cross-Panel Wired) --}}
@if(isset($examHallTicket))
    <div class="parent-card p-3 mb-4" style="border-radius: 14px; border-left: 6px solid {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }} !important; background: {{ $examHallTicket['is_cleared'] ? 'rgba(16, 185, 129, 0.05)' : 'rgba(245, 158, 11, 0.05)' }};">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <div class="mr-3 text-center d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px; border-radius: 12px; background: {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }}; color: #FFFFFF; font-size: 24px;">
                    <i class="{{ $examHallTicket['is_cleared'] ? 'icon-certificate' : 'icon-shield-notice' }}"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center flex-wrap">
                        <span class="font-weight-bold font-size-base mr-2" style="color: #10223D;">{{ $selectedChild->user->name ?? 'Student' }}'s Examination Admit Card</span>
                        <span class="badge badge-{{ $examHallTicket['badge'] }} px-2 py-1 font-size-xs" style="text-transform: uppercase;">
                            {{ $examHallTicket['status'] }}
                        </span>
                    </div>
                    <div class="text-muted font-size-sm mt-1">
                        @if($examHallTicket['is_cleared'])
                            Admit Card Docket #<strong>{{ $examHallTicket['admit_card_no'] }}</strong> &bull; Cleared & Authorized for {{ $examHallTicket['exam_term'] }} by {{ $examHallTicket['verified_by'] }}.
                        @else
                            Outstanding tuition balance of <strong>₹{{ number_format($totalPending, 2) }}</strong>. Please complete payment or submit offline slip to release candidate Hall Ticket.
                        @endif
                    </div>
                </div>
            </div>
            <div class="mt-2 mt-md-0 d-flex" style="gap: 8px;">
                <button type="button" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }}; border-radius: 8px; padding: 8px 16px;" onclick="handleAdmitCardClick()">
                    <i class="icon-printer mr-1"></i> Print Admit Card
                </button>
                @if(!$examHallTicket['is_cleared'])
                    <button type="button" class="btn btn-sm btn-outline-warning font-weight-bold" style="border-radius: 8px; padding: 8px 14px;" onclick="handleBalanceDueClick()">
                        <i class="icon-upload mr-1"></i> Settle Fees
                    </button>
                @endif
            </div>
        </div>
    </div>
@endif

{{-- Principal Sanction Fines Notice (Cross-Wired from Principal Office) --}}
@if(isset($disciplinaryFines) && $disciplinaryFines->isNotEmpty())
    <div class="parent-card p-4 mb-4" style="border: 1.5px solid #EF4444 !important; background: #FFFDF8; border-radius: 14px;">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div class="d-flex align-items-center">
                <div class="mr-3 d-flex align-items-center justify-content-center text-white rounded-circle shadow-sm" style="width: 44px; height: 44px; background: #DC2626;">
                    <i class="icon-hammer font-size-lg"></i>
                </div>
                <div>
                    <h5 class="font-weight-bold text-dark mb-0" style="font-size: 16px;">
                        Principal Disciplinary Sanctions & Fines Obligation
                    </h5>
                    <span class="text-muted font-size-xs">Statutory campus disciplinary infractions and institutional sanction fees</span>
                </div>
            </div>
            <div>
                <span class="badge badge-danger font-weight-bold px-3 py-1 font-size-xs text-uppercase">
                    {{ $disciplinaryFines->where('fine_status', 'pending')->count() }} Pending Collection
                </span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead style="background: #F8FAFC;">
                    <tr class="font-size-xs text-muted text-uppercase">
                        <th>Incident Date</th>
                        <th>Offense / Infraction</th>
                        <th>Severity</th>
                        <th class="text-right">Sanction Fine</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($disciplinaryFines as $df)
                        <tr>
                            <td class="font-size-xs">{{ \Carbon\Carbon::parse($df->incident_date)->format('M d, Y') }}</td>
                            <td>
                                <strong class="text-dark font-size-xs d-block">{{ $df->offense_title }}</strong>
                                <span class="text-muted font-size-xs">{{ $df->description }}</span>
                            </td>
                            <td>
                                <span class="badge badge-{{ $df->severity === 'high' ? 'danger' : 'warning' }} font-size-xs text-uppercase">
                                    {{ $df->severity }}
                                </span>
                            </td>
                            <td class="text-right font-weight-bold font-size-xs" style="color: #DC2626;">
                                ₹{{ number_format($df->fine_amount, 2) }}
                            </td>
                            <td class="text-center">
                                @if($df->fine_status === 'paid')
                                    <span class="badge badge-success font-size-xs px-2 py-1"><i class="icon-checkmark3 mr-1"></i> Paid & Cleared</span>
                                @elseif($df->fine_status === 'waived')
                                    <span class="badge badge-info font-size-xs px-2 py-1">Waived by Principal</span>
                                @else
                                    <span class="badge badge-warning font-size-xs px-2 py-1 text-dark">Payable at Bursary</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Quick Payment Banner --}}
@if($totalPending > 0)
    <div class="parent-card p-4 mb-4" style="background: #FAF5EE; border: 1.5px solid #4E0D1B; border-radius: 14px;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div class="mb-3 mb-md-0">
                <h5 class="font-weight-bold mb-1" style="color: #10223D;">
                    <i class="icon-credit-card mr-2" style="color: #4E0D1B;"></i> Settle Outstanding Term Balance (₹{{ number_format($totalPending) }})
                </h5>
                <p class="text-muted mb-0 font-size-sm">Choose instant digital checkout (Credit/Debit Cards, UPI, NetBanking) or submit an offline bank wire slip.</p>
            </div>
            <div class="d-flex flex-wrap" style="gap: 10px;">
                <button type="button" class="btn font-weight-bold shadow-sm text-white" style="background: #0369A1; border-radius: 8px; padding: 10px 18px;" data-toggle="modal" data-target="#instantUpiQrModal">
                    <i class="icon-qrcode mr-1 text-warning"></i> Instant UPI / BharatQR
                </button>
                @if(!empty($activePrId))
                    <a href="{{ route('gateway.checkout', $activePrId) }}" class="btn font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 10px 20px;">
                        <i class="icon-shield-check mr-1 text-warning"></i> Pay ₹{{ number_format($totalPending) }} Online
                    </a>
                @endif
                <button type="button" class="btn font-weight-bold shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px; padding: 10px 20px;" data-toggle="modal" data-target="#offlineFeeModal">
                    <i class="icon-upload mr-1"></i> Submit Wire / Slip
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Itemized Class Fee Schedule (Whole Year Fee Structure Generated by Account Manager) --}}
<div class="parent-card mb-4" style="border-radius: 14px; overflow: hidden;">
    <div class="parent-card-header d-flex justify-content-between align-items-center flex-wrap" style="background: #FFFFFF; padding: 18px 24px; border-bottom: 1.5px solid #E5E7EB;">
        <div>
            <h5 class="parent-card-title mb-0" style="color: #4E0D1B; font-weight: 800; font-size: 18px;">
                <i class="icon-calendar52 mr-2 text-warning"></i> Itemized Class Fee Schedule
            </h5>
            <span class="text-muted font-size-xs">Whole Year Fee Structure & Installment Schedule &bull; Generated by Account Manager</span>
        </div>
        <div class="d-flex align-items-center mt-2 mt-sm-0" style="gap: 8px;">
            <span class="badge badge-light border px-2 py-1 font-size-xs font-weight-semibold">
                Class: Grade {{ $selectedChild->my_class->name ?? 'Nursery 1' }} &bull; Session 2026-2027
            </span>
            <button type="button" class="btn btn-xs font-weight-bold" style="background: #FAF6F0; border: 1px solid #D5AF62; color: #4E0D1B; border-radius: 6px; padding: 5px 12px;" onclick="openBankVoucherModal()">
                <i class="icon-file-text2 mr-1"></i> Bank Payment Voucher
            </button>
        </div>
    </div>

    {{-- Official Schedule Advisory Notice --}}
    <div class="p-3" style="background: #FFFDF8; border-bottom: 1px solid #ECE4D8; font-size: 12.5px; color: #4B5563;">
        <div class="d-flex align-items-center">
            <i class="icon-info22 text-primary mr-2 font-size-base"></i>
            <span>
                <strong>Accountant Schedule Policy:</strong> Installments 1 and 2 are active for reconciliation. Future installments (Term 3 &amp; 4) are locked until their respective billing cycle commencement.
            </span>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr style="background: #4E0D1B; color: #FFFFFF;">
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Installment / Billing Term</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Due Date</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Fee Category Breakdown</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-right">Total Amount</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-right">Amount Paid</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-right">Balance Due</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-center">Live Status</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-center">Action / Clearance</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($wholeYearSchedule) && $wholeYearSchedule->isNotEmpty())
                        @foreach($wholeYearSchedule as $inst)
                            @php
                                $isFuture = $inst['is_future'];
                                $isCurrent = $inst['is_current'];
                            @endphp
                            <tr class="{{ $isFuture ? 'future-installment-row' : '' }}" 
                                style="{{ $isFuture ? 'filter: blur(2.5px); opacity: 0.52; pointer-events: none; user-select: none; background: #F8FAFC;' : ($isCurrent ? 'background: #FFFDF8; border-left: 4px solid #D5AF62;' : '') }}">
                                <td>
                                    <div class="font-weight-bold" style="color: #10223D; font-size: 14px;">
                                        {{ $inst['name'] }}
                                    </div>
                                    <div class="font-size-xs text-muted">
                                        <i class="icon-calendar2 mr-1"></i> {{ $inst['term'] }}
                                    </div>
                                </td>
                                <td>
                                    <span class="font-size-sm font-weight-semibold">{{ $inst['due_date'] }}</span>
                                </td>
                                <td>
                                    <div class="font-size-xs text-muted" style="max-width: 260px;">
                                        @foreach($inst['heads'] as $h)
                                            <span class="d-inline-block mr-2">&bull; {{ $h['name'] }} (₹{{ number_format($h['amount']) }})</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-right font-weight-bold" style="color: #10223D; font-size: 14.5px;">
                                    ₹{{ number_format($inst['amount']) }}
                                </td>
                                <td class="text-right text-success font-weight-bold" style="font-size: 14.5px;">
                                    ₹{{ number_format($inst['paid']) }}
                                </td>
                                <td class="text-right font-weight-bold" style="font-size: 14.5px; color: {{ $inst['balance'] > 0 ? '#4E0D1B' : '#10B981' }};">
                                    ₹{{ number_format($inst['balance']) }}
                                </td>
                                <td class="text-center">
                                    @if($isFuture)
                                        <span class="badge badge-secondary px-2 py-1 font-size-xs" style="background: #64748B;">
                                            <i class="icon-lock mr-1"></i> Locked &bull; Future Term
                                        </span>
                                    @elseif($inst['status'] === 'Paid')
                                        <span class="badge badge-success px-2 py-1 font-size-xs">
                                            <i class="icon-checkmark mr-1"></i> Paid in Full
                                        </span>
                                    @else
                                        <span class="badge badge-danger px-2 py-1 font-size-xs" style="background: #4E0D1B;">
                                            <i class="icon-alarm mr-1"></i> Due Now (Active)
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($isFuture)
                                        <span class="badge badge-light border text-muted font-size-xs">
                                            <i class="icon-lock2 mr-1"></i> Opens {{ $inst['unlock_date'] }}
                                        </span>
                                    @elseif($inst['balance'] > 0)
                                        <button type="button" class="btn btn-xs font-weight-bold text-white shadow-sm" style="background: #4E0D1B; border-radius: 4px; padding: 4px 10px;" onclick="handleBalanceDueClick()">
                                            <i class="icon-credit-card mr-1"></i> Pay Now
                                        </button>
                                    @else
                                        <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                            <i class="icon-checkmark-circle mr-1"></i> Cleared
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @else
                        {{-- Fallback --}}
                        @foreach($feeHeads as $head)
                            <tr>
                                <td class="font-weight-bold" style="color: #10223D;">{{ $head['name'] }}</td>
                                <td>{{ $head['term'] }}</td>
                                <td class="text-muted font-size-xs">Core Institutional Instruction</td>
                                <td class="text-right font-weight-semibold">₹{{ number_format($head['amount']) }}</td>
                                <td class="text-right text-success font-weight-semibold">₹{{ number_format($head['paid']) }}</td>
                                <td class="text-right font-weight-bold" style="color: {{ $head['balance'] > 0 ? '#4E0D1B' : '#6B7280' }};">
                                    ₹{{ number_format($head['balance']) }}
                                </td>
                                <td class="text-center">
                                    @if($head['status'] === 'Paid')
                                        <span class="badge badge-success px-2 py-1"><i class="icon-checkmark mr-1"></i> Paid</span>
                                    @else
                                        <span class="badge badge-danger px-2 py-1" style="background: #4E0D1B;"><i class="icon-alarm mr-1"></i> Pending</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light border font-size-xs">Active</span>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
                <tfoot>
                    <tr style="background: #FAF6F0; font-weight: bold; border-top: 2px solid #10223D;">
                        <td colspan="3" class="text-right text-uppercase" style="color: #10223D;">
                            Whole Year Session Total (All 4 Installments):
                        </td>
                        <td class="text-right font-weight-bold" style="color: #10223D; font-size: 15px;">₹{{ number_format(($totalPaid ?? 0) + ($totalPending ?? 0)) }}</td>
                        <td class="text-right text-success font-weight-bold" style="font-size: 15px;">₹{{ number_format($totalPaid) }}</td>
                        <td class="text-right font-weight-bold" style="color: #4E0D1B; font-size: 15px;">₹{{ number_format($totalPending) }}</td>
                        <td class="text-center" colspan="2">
                            <span class="badge badge-dark px-2 py-1 font-size-xs" style="background: #10223D;">Bursar Authorized Plan</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

{{-- Payment History & Official Receipts Table (With Working Voucher Buttons) --}}
<div class="parent-card mb-4" style="border-radius: 14px; overflow: hidden;">
    <div class="parent-card-header d-flex justify-content-between align-items-center flex-wrap" style="background: #FFFFFF; padding: 18px 24px; border-bottom: 1.5px solid #E5E7EB;">
        <div>
            <h5 class="parent-card-title mb-0" style="color: #10223D; font-weight: 800; font-size: 18px;">
                <i class="icon-file-check mr-2 text-success"></i> Settled Receipts & Financial History
            </h5>
            <span class="text-muted font-size-xs">Official bursary receipt vouchers & payment audit records</span>
        </div>
        <span class="text-muted font-size-xs">Retain for tax & tuition deduction records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr style="background: #10223D; color: #FFFFFF;">
                        <th style="color: #FFFFFF !important; background: #10223D !important;">Receipt Reference</th>
                        <th style="color: #FFFFFF !important; background: #10223D !important;">Date Settled</th>
                        <th style="color: #FFFFFF !important; background: #10223D !important;">Payment Channel</th>
                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-right">Amount (₹)</th>
                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Audit Status</th>
                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Official Voucher</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paymentHistory as $pay)
                        <tr>
                            <td class="font-weight-bold" style="color: #10223D;">
                                <i class="icon-file-text mr-1 text-primary"></i> {{ $pay['ref'] }}
                            </td>
                            <td>{{ $pay['date'] }}</td>
                            <td>{{ $pay['method'] }}</td>
                            <td class="text-right font-weight-bold text-success" style="font-size: 14.5px;">₹{{ number_format($pay['amount']) }}</td>
                            <td class="text-center">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold">{{ $pay['status'] }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex" style="gap: 6px;">
                                    {{-- Primary Working Voucher Button: Direct opens official printable voucher --}}
                                    <a href="{{ route('accountant.receipt_voucher', $pay['id'] ?? 1) }}" target="_blank" class="btn btn-xs font-weight-bold shadow-sm" style="background: #10223D; color: #ffffff; border-radius: 6px; padding: 5px 12px;" title="Open Official Printable Voucher">
                                        <i class="icon-printer mr-1 text-warning"></i> View Voucher
                                    </a>
                                    {{-- Instant In-Page Voucher Modal Preview --}}
                                    <button type="button" class="btn btn-xs font-weight-bold" style="background: #FAF6F0; border: 1px solid #10223D; color: #10223D; border-radius: 6px; padding: 5px 10px;" 
                                            onclick="previewReceiptVoucherModal('{{ $pay['id'] ?? 1 }}', '{{ $pay['ref'] }}', '{{ $pay['date'] }}', '{{ $pay['method'] }}', '{{ $pay['amount'] }}', '{{ $selectedChild->user->name ?? 'Student' }}', '{{ $selectedChild->adm_no ?? 'ADM-001' }}')">
                                        <i class="icon-file-eye mr-1"></i> Preview
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL 1: FULLSCREEN OFFICIAL EXAMINATION ADMIT CARD (HALL TICKET) MODAL (Like Marksheet) --}}
<div class="modal fade" id="admitCardModalWindow" tabindex="-1" role="dialog" aria-labelledby="admitCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable" role="document" style="max-width: 96vw !important; width: 96vw !important; height: 95vh !important; margin: 2.5vh auto !important;">
        <div class="modal-content professional-admit-card-modal" style="height: 95vh !important; max-height: 95vh !important; display: flex !important; flex-direction: column !important; border-radius: 14px !important; overflow: hidden !important; border: 2px solid #D5AF62 !important; box-shadow: 0 25px 80px rgba(0,0,0,0.5) !important; background: #F3EFEA !important;">
            {{-- Modal Header --}}
            <div class="modal-header p-3 px-4 d-flex justify-content-between align-items-center" style="background: #10223D; color: #FFFFFF; border-bottom: 3px solid #D5AF62;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; background: #D5AF62; color: #10223D; font-size: 24px;">
                        <i class="icon-certificate"></i>
                    </div>
                    <div>
                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-0 font-size-xs text-uppercase">
                            Official Examination Hall Ticket & Docket
                        </span>
                        <h4 class="font-weight-bold mb-0 mt-1" style="font-size: 21px; color: #FFFFFF;">
                            Examination Admit Card &bull; {{ $examHallTicket['exam_term'] ?? 'Term 1 Mid-Term Assessments' }}
                        </h4>
                        <div style="font-size: 12.5px; color: #E5E7EB; margin-top: 1px;">
                            Candidate: <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong> &bull; Class: <strong>{{ $selectedChild->my_class->name ?? 'Nursery 1' }} - {{ $selectedChild->section->name ?? 'Gold' }}</strong> &bull; Docket: <strong>{{ $examHallTicket['admit_card_no'] ?? 'ADM-2026-001' }}</strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: rgba(255,255,255,0.15); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.4); border-radius: 8px;" onclick="openAdmitCardInNewBrowserWindow()">
                        <i class="icon-screen-full mr-1"></i> Separate Window
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 8px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Download / Print Admit Card
                    </button>
                    <button type="button" class="close text-white ml-2" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 28px; line-height: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            {{-- Modal Body: Fullscreen Cloned Admit Card Paper Container --}}
            <div class="modal-body p-3 p-md-4" style="background: #F3EFEA; flex: 1 1 auto; overflow-y: auto;">
                <div id="admit-card-paper-container">
                    <div class="admit-card-paper">
                        {{-- Institutional Letterhead --}}
                        <div class="text-center pb-3 mb-4" style="border-bottom: 3px double #D5AF62;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                <div class="d-flex align-items-center mb-2 mb-md-0 text-left">
                                    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Crest" class="rounded-circle mr-3 shadow-sm" style="width: 58px; height: 58px; object-fit: contain; background: #FFFFFF; border: 2px solid #D5AF62; padding: 2px;">
                                    <div>
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-0 font-size-xs text-uppercase" style="background: #D5AF62;">Council Examination Board</span>
                                        <div style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px;">Center Code: LUM-042 &bull; Est. 1988</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-weight-bold text-uppercase" style="font-size: 12px; color: #10223D; letter-spacing: 0.5px;">Candidate Examination Admit Card</div>
                                    <div class="font-weight-bold" style="font-size: 12px; color: #4E0D1B;">DOCKET: {{ $examHallTicket['admit_card_no'] ?? 'ADM-2026-001' }}</div>
                                    <span class="badge badge-success px-2 py-0 font-size-xs"><i class="icon-shield-check mr-1"></i> Financial Clearance Verified</span>
                                </div>
                            </div>

                            <h2 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; font-size: 26px; letter-spacing: 2px; font-family: 'Cinzel', Georgia, serif;">
                                {{ strtoupper(Qs::getSetting('system_name') ?: 'Lumora International Academy') }}
                            </h2>
                            <div class="font-weight-semibold" style="color: #10223D; font-size: 13.5px; letter-spacing: 1.5px; text-transform: uppercase; margin-top: 3px;">
                                Office of Controller of Examinations &bull; <em>{{ Qs::getSetting('system_title') ?: 'LUM' }}</em>
                            </div>
                            <div class="text-muted font-size-xs" style="margin-top: 2px;">
                                {{ Qs::getSetting('address') ?: 'Knowledge Boulevard, New Delhi, India' }} &bull; Phone: {{ Qs::getSetting('phone') ?: '+91 98765 43210' }} &bull; Email: {{ Qs::getSetting('system_email') ?: 'contact@lumoracluster.com' }}
                            </div>

                            <div class="mt-3 pt-2" style="border-top: 1px solid rgba(78, 13, 27, 0.1);">
                                <h4 class="font-weight-bold mb-0 text-uppercase" style="color: #10223D; font-size: 18px; letter-spacing: 1px;">
                                    Official Examination Hall Ticket &bull; Session 2026 - 2027
                                </h4>
                                <span class="badge badge-dark px-3 py-1 font-size-xs mt-1" style="background: #4E0D1B; color: #FFF; letter-spacing: 0.5px;">
                                    {{ $examHallTicket['exam_term'] ?? 'Term 1 Mid-Term Assessments' }}
                                </span>
                            </div>
                        </div>

                        {{-- Candidate Dossier Grid --}}
                        <div class="row align-items-center mb-4 p-3 rounded" style="background: #FAF6F0; border: 1.5px solid #10223D;">
                            <div class="col-md-3 text-center mb-3 mb-md-0">
                                @php
                                    $studPhoto = ($selectedChild && $selectedChild->user && $selectedChild->user->photo) ? $selectedChild->user->photo : Qs::getDefaultUserImage();
                                @endphp
                                <img src="{{ $studPhoto }}" class="rounded shadow-sm" style="width: 110px; height: 125px; object-fit: cover; border: 3px solid #D5AF62;" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                                <div class="font-size-xs text-muted mt-1 font-weight-bold">PASSPORT BIO-ID</div>
                            </div>
                            <div class="col-md-9">
                                <div class="table-responsive">
                                    <table class="table table-bordered mb-0 bg-white" style="font-size: 12.5px;">
                                        <tbody>
                                            <tr>
                                                <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 22%; color: #10223D;">CANDIDATE NAME</td>
                                                <td style="font-weight: 800; font-size: 15px; color: #4E0D1B; width: 38%;">{{ strtoupper($selectedChild->user->name ?? 'STUDENT') }}</td>
                                                <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 18%; color: #10223D;">ADMISSION NO.</td>
                                                <td style="font-weight: 700; color: #10223D; width: 22%;">{{ $selectedChild->adm_no ?? 'ADM-2026-001' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">CLASS & SECTION</td>
                                                <td style="font-weight: 700; color: #10223D;">{{ $selectedChild->my_class->name ?? 'Nursery 1' }} - {{ $selectedChild->section->name ?? 'Gold' }}</td>
                                                <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">SEAT NUMBER</td>
                                                <td style="font-weight: 700; color: #10223D;">Room 3B, Row 2, #14</td>
                                            </tr>
                                            <tr>
                                                <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">EXAM CENTER</td>
                                                <td colspan="3" style="font-weight: 700; color: #10223D;">Lumora Main Campus Auditorium (Center Code: LUM-042)</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Timetable Schedule Table --}}
                        <div class="table-responsive rounded shadow-sm mb-4" style="border: 1.5px solid #10223D;">
                            <table class="table table-hover mb-0 align-middle">
                                <thead>
                                    <tr style="background: #10223D; color: #FFFFFF;">
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Date</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Exam Session / Time</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Subject Title</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Paper Code</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Examination Hall</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Invigilator Initial</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(isset($examHallTicket['exam_schedule']))
                                        @foreach($examHallTicket['exam_schedule'] as $sched)
                                            <tr>
                                                <td class="font-weight-bold" style="color: #10223D;">{{ $sched['date'] }}</td>
                                                <td><span class="badge badge-light border font-weight-bold text-dark font-size-xs">{{ $sched['time'] }}</span></td>
                                                <td class="font-weight-bold" style="color: #4E0D1B;">{{ $sched['subject'] }}</td>
                                                <td class="text-center font-weight-semibold">{{ $sched['code'] }}</td>
                                                <td>{{ $sched['room'] }}</td>
                                                <td class="text-center" style="border: 1px dashed #CBD5E1; width: 140px; height: 38px;">
                                                    <span class="text-muted font-italic font-size-xs" style="opacity: 0.6;">[ Initial ]</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        {{-- Candidate Rules & Instructions --}}
                        <div class="p-3 rounded mb-4" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.15); font-size: 11.5px; color: #4B5563;">
                            <div class="font-weight-bold text-dark mb-1 text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="icon-warning22 text-warning mr-1"></i> Mandatory Examination Hall Regulations
                            </div>
                            <ol class="mb-0 pl-3">
                                <li>Candidates must produce this physical Admit Card and their Student Identity Card for entry into the Hall.</li>
                                <li>Strictly no mobile phones, programmable calculators, electronic wearables, or notes are permitted in the exam hall.</li>
                                <li>Candidates must be seated at least 15 minutes before the commencement of each assessment.</li>
                                <li>All examination answer booklets must bear the candidate's verified Docket Number: <strong>{{ $examHallTicket['admit_card_no'] ?? 'ADM-2026-001' }}</strong>.</li>
                            </ol>
                        </div>

                        {{-- Official Security Endorsements & Stamps --}}
                        <div class="row pt-3 align-items-center" style="border-top: 1.5px solid #10223D;">
                            <div class="col-sm-4 text-center mb-3 mb-sm-0">
                                @if(Qs::getSchoolSealStampUrl())
                                    <img src="{{ Qs::getSchoolSealStampUrl() }}" alt="Official Stamp" style="max-height: 52px; max-width: 120px; object-fit: contain;">
                                @else
                                    <div class="d-inline-block p-2 rounded" style="border: 2px solid #10B981; color: #059669; font-weight: 800; font-size: 12px; letter-spacing: 1px; transform: rotate(-3deg);">
                                        <i class="icon-shield-check mr-1"></i> BURSAR CLEARED &bull; ADMITTED
                                    </div>
                                @endif
                                <div class="font-size-xs text-muted mt-1">Ref: BRS-{{ date('Y') }}-{{ $selectedChild->id ?? 1 }}</div>
                            </div>
                            <div class="col-sm-4 text-center mb-3 mb-sm-0">
                                <div class="barcode-display font-weight-bold" style="font-family: 'JetBrains Mono', monospace; letter-spacing: 6px; font-size: 20px; color: #10223D;">
                                    ||| | |||| | ||||| |||| || |
                                </div>
                                <div class="font-size-xs text-muted">{{ $examHallTicket['admit_card_no'] ?? 'ADM-2026-001' }}</div>
                            </div>
                            <div class="col-sm-4 text-center">
                                @if(Qs::getSchoolPrincipalSignatureUrl())
                                    <div style="height: 32px; display: flex; align-items: flex-end; justify-content: center;">
                                        <img src="{{ Qs::getSchoolPrincipalSignatureUrl() }}" alt="Controller Signature" style="max-height: 32px; max-width: 140px; object-fit: contain;">
                                    </div>
                                @else
                                    <div class="font-italic" style="border-bottom: 1px solid #10223D; width: 170px; margin: 0 auto; height: 28px;">
                                        Mrs. Eleanor Vance
                                    </div>
                                @endif
                                <div class="font-weight-bold font-size-xs text-uppercase mt-1" style="color: #10223D;">
                                    Controller of Examinations
                                </div>
                                <div class="font-size-xs text-muted">{{ Qs::getSetting('system_name') ?: 'Lumora Academy Registry' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer p-3 px-4 d-flex justify-content-between align-items-center" style="background: #FAF6F0; border-top: 1px solid rgba(78, 13, 27, 0.08);">
                <div class="text-muted font-size-xs">
                    <i class="icon-shield-check mr-1 text-success"></i> Official Certified Hall Ticket &bull; Tamper-Proof Cryptographic Docket
                </div>
                <div class="d-flex" style="gap: 10px;">
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 7px 16px;" onclick="openAdmitCardInNewBrowserWindow()">
                        <i class="icon-screen-full mr-1"></i> Separate Window
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 6px; padding: 7px 16px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Download / Print Admit Card
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 6px; padding: 7px 16px;">
                        Close Hall Ticket
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 2: NO ADMIT CARD ISSUED ALERT MODAL (When Balance Due or Withheld) --}}
<div class="modal fade" id="noAdmitCardModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #F59E0B; overflow: hidden; box-shadow: 0 15px 50px rgba(0,0,0,0.2);">
            <div class="modal-header text-white p-3 px-4" style="background: #4E0D1B; border-bottom: 3px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="icon-shield-notice mr-2 text-warning"></i> Examination Clearance Notice
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4 text-center" style="background: #FFFDF8;">
                <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; background: rgba(245, 158, 11, 0.15); color: #D97706; font-size: 36px;">
                    <i class="icon-lock5"></i>
                </div>
                <h4 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">No Admit Card Issued</h4>
                <div class="badge badge-warning text-dark font-weight-bold px-3 py-1 font-size-xs text-uppercase mb-3">
                    Accounts Clearance Required
                </div>
                <p class="text-muted font-size-sm mx-auto mb-4" style="max-width: 420px; line-height: 1.5;">
                    An official examination admit card has not yet been authorized for <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>.
                    <br><br>
                    <strong>Outstanding Balance:</strong> <span class="font-weight-bold" style="color: #4E0D1B;">₹{{ number_format($totalPending, 2) }}</span>
                    <br>
                    Per school bursary regulations, examination hall tickets are released automatically once outstanding term assessments and fees are cleared.
                </p>
                <div class="d-flex justify-content-center flex-wrap" style="gap: 10px;">
                    @if($totalPending > 0)
                        <button type="button" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #4E0D1B; border-radius: 8px;" onclick="$('#noAdmitCardModal').modal('hide'); handleBalanceDueClick();">
                            <i class="icon-credit-card mr-1 text-warning"></i> Settle ₹{{ number_format($totalPending) }} Balance
                        </button>
                    @endif
                    <button type="button" class="btn btn-outline-dark font-weight-bold px-4 py-2" data-dismiss="modal" style="border-radius: 8px;">
                        Close Notice
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 3: PAY BALANCE DUE OPTIONS MODAL (Triggered only when there is due) --}}
<div class="modal fade" id="payBalanceDueModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #4E0D1B; overflow: hidden; box-shadow: 0 15px 50px rgba(0,0,0,0.25);">
            <div class="modal-header text-white p-3 px-4" style="background: #4E0D1B; border-bottom: 3px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="icon-credit-card mr-2 text-warning"></i> Settle Outstanding Tuition & Fees
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4" style="background: #FAF6F0;">
                <div class="p-3 rounded mb-4 text-center" style="background: #FFFFFF; border: 1.5px solid #D5AF62;">
                    <div style="font-size: 11.5px; font-weight: 700; color: #6B7280; text-transform: uppercase;">Total Balance Due For {{ $selectedChild->user->name ?? 'Student' }}</div>
                    <div class="font-weight-bold mt-1" style="font-size: 34px; color: #4E0D1B;">₹{{ number_format($totalPending, 2) }}</div>
                    <span class="badge badge-danger px-2 py-0 font-size-xs">Installment 2 Outstanding</span>
                </div>

                <h6 class="font-weight-bold text-dark mb-2 font-size-sm">Choose Payment Method:</h6>
                
                {{-- Option 1: Instant Gateway Checkout --}}
                @if(!empty($activePrId))
                    <a href="{{ route('gateway.checkout', $activePrId) }}" class="d-flex align-items-center p-3 mb-3 rounded shadow-sm text-decoration-none" style="background: #FFFFFF; border: 1.5px solid #10223D; transition: all 0.2s ease;">
                        <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center text-white" style="width: 44px; height: 44px; background: #10223D; font-size: 20px;">
                            <i class="icon-shield-check text-warning"></i>
                        </div>
                        <div class="flex-grow-1">
                            <strong class="text-dark d-block" style="font-size: 14.5px;">Instant Digital Checkout (Gateway)</strong>
                            <span class="text-muted font-size-xs">Credit/Debit Cards, UPI, NetBanking &bull; Instant Admit Card Release</span>
                        </div>
                        <i class="icon-arrow-right8 text-dark font-size-lg"></i>
                    </a>
                @else
                    <div class="d-flex align-items-center p-3 mb-3 rounded bg-light border text-muted">
                        <i class="icon-info22 mr-2"></i>
                        <span class="font-size-xs">Digital gateway checkout is available once an official term fee invoice is issued.</span>
                    </div>
                @endif

                {{-- Option 2: Instant BharatQR / UPI QR Code --}}
                <a href="javascript:void(0)" class="d-flex align-items-center p-3 mb-3 rounded shadow-sm text-decoration-none" style="background: #F0F9FF; border: 1.5px solid #0284C7; transition: all 0.2s ease;" onclick="$('#payBalanceDueModal').modal('hide'); $('#instantUpiQrModal').modal('show');">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center text-white" style="width: 44px; height: 44px; background: #0284C7; font-size: 20px;">
                        <i class="icon-qrcode text-warning"></i>
                    </div>
                    <div class="flex-grow-1">
                        <strong class="text-dark d-block" style="font-size: 14.5px;">Instant UPI / BharatQR Scan &amp; Pay</strong>
                        <span class="text-muted font-size-xs">PhonePe, GPay, Paytm, BHIM &bull; Instant 5-sec Mobile Payment</span>
                    </div>
                    <i class="icon-arrow-right8 text-dark font-size-lg"></i>
                </a>

                {{-- Option 3: Upload Bank Transfer Wire Slip --}}
                <a href="javascript:void(0)" class="d-flex align-items-center p-3 rounded shadow-sm text-decoration-none" style="background: #FFFFFF; border: 1.5px solid #4E0D1B; transition: all 0.2s ease;" onclick="$('#payBalanceDueModal').modal('hide'); $('#offlineFeeModal').modal('show');">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center text-white" style="width: 44px; height: 44px; background: #4E0D1B; font-size: 20px;">
                        <i class="icon-upload text-warning"></i>
                    </div>
                    <div class="flex-grow-1">
                        <strong class="text-dark d-block" style="font-size: 14.5px;">Submit Bank Wire / Deposit Slip</strong>
                        <span class="text-muted font-size-xs">Upload teller slip or bank UTR for Accountant Queue Verification</span>
                    </div>
                    <i class="icon-arrow-right8 text-dark font-size-lg"></i>
                </a>
            </div>
            <div class="modal-footer p-3" style="background: #FAF6F0; border-top: 1px solid rgba(78, 13, 27, 0.08);">
                <button type="button" class="btn btn-sm btn-light font-weight-bold" data-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 4: BANK PAYMENT VOUCHER / DEPOSIT SLIP MODAL (Generated by Account Manager) --}}
<div class="modal fade" id="bankVoucherModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #D5AF62; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <div class="modal-header p-3 px-4 d-flex justify-content-between align-items-center" style="background: #10223D; color: #FFFFFF; border-bottom: 3px solid #D5AF62;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; background: #D5AF62; color: #10223D; font-size: 20px;">
                        <i class="icon-file-text2"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0">Official Bank Fee Deposit Slip & Voucher</h5>
                        <span class="font-size-xs text-white-50">3-Part Bank Teller Slip &bull; Lumora Academy Bursar Desk</span>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-sm font-weight-bold text-dark px-3 py-1 shadow-sm" style="background: #D5AF62; border-radius: 6px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print Voucher
                    </button>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-4" id="printableBankVoucher" style="background: #FFFFFF;">
                {{-- Bank Deposit Voucher Content --}}
                <div class="text-center pb-3 mb-3 border-bottom">
                    <h3 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; font-size: 20px; letter-spacing: 1.5px; font-family: 'Cinzel', Georgia, serif;">
                        Lumora International Academy
                    </h3>
                    <div class="font-weight-bold font-size-xs text-uppercase" style="color: #10223D; letter-spacing: 1px;">
                        Official Student Bank Deposit Slip & Payment Voucher &bull; Session 2026-2027
                    </div>
                </div>

                {{-- Bank Details Grid --}}
                <div class="row p-3 rounded mb-3" style="background: #FAF6F0; border: 1.5px solid #10223D; font-size: 13px;">
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Designated Depository Bank:</span>
                        <strong class="text-dark" style="font-size: 14.5px;">Standard Chartered / Zenith Bank PLC</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Collection Account Name:</span>
                        <strong class="text-dark" style="font-size: 14.5px;">Lumora Academy Tuition Collection</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Account Number:</span>
                        <strong style="color: #4E0D1B; font-size: 16px; font-family: 'JetBrains Mono', monospace;">1018492049</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Bursar Reference / Sort Code:</span>
                        <strong class="text-dark" style="font-family: 'JetBrains Mono', monospace;">057150013 &bull; REF: LUM-{{ date('Y') }}-{{ $selectedChild->id ?? 1 }}</strong>
                    </div>
                </div>

                {{-- Candidate Info --}}
                <div class="row p-3 rounded mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px;">
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted">Student Name:</span> <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted">Admission No:</span> <strong>{{ $selectedChild->adm_no ?? 'ADM-2026-001' }}</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted">Class & Section:</span> <strong>{{ $selectedChild->my_class->name ?? 'Nursery 1' }} - {{ $selectedChild->section->name ?? 'Gold' }}</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted">Payable Amount:</span> <strong style="color: #4E0D1B; font-size: 16px;">₹{{ number_format($totalPending, 2) }}</strong>
                    </div>
                </div>

                {{-- 3-Part Slip Advisory --}}
                <div class="row pt-2 text-center" style="font-size: 11px; color: #64748B;">
                    <div class="col-4 border-right">
                        <strong>PART 1:</strong><br>Bank Teller Copy
                    </div>
                    <div class="col-4 border-right">
                        <strong>PART 2:</strong><br>School Bursary Copy
                    </div>
                    <div class="col-4">
                        <strong>PART 3:</strong><br>Student / Parent Copy
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #FAF6F0;">
                <button type="button" class="btn btn-light font-weight-bold" data-dismiss="modal">Close</button>
                <button type="button" class="btn font-weight-bold text-white px-4" style="background: #10223D; border-radius: 6px;" onclick="window.print()">
                    <i class="icon-printer mr-1"></i> Print Deposit Slip
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 5: INSTANT RECEIPT VOUCHER PREVIEW MODAL --}}
<div class="modal fade" id="receiptVoucherPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #10223D; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <div class="modal-header p-3 px-4 d-flex justify-content-between align-items-center" style="background: #10223D; color: #FFFFFF; border-bottom: 3px solid #D5AF62;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; background: #D5AF62; color: #10223D; font-size: 20px;">
                        <i class="icon-certificate"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0">Official Fee Receipt Voucher</h5>
                        <span class="font-size-xs text-white-50" id="pv-ref">Receipt Reference</span>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-sm font-weight-bold text-dark px-3 py-1 shadow-sm" style="background: #D5AF62; border-radius: 6px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print Voucher
                    </button>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-4" style="background: #FFFFFF;">
                <div class="text-center pb-3 mb-4" style="border-bottom: 2px dashed #E2E8F0;">
                    <h3 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; font-size: 20px; letter-spacing: 1.5px; font-family: 'Cinzel', Georgia, serif;">
                        Lumora International Academy
                    </h3>
                    <div class="font-size-xs text-muted">Knowledge Boulevard, New Delhi, India &bull; Official Accounts Registry</div>
                    <div class="mt-2">
                        <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold text-uppercase">
                            <i class="icon-shield-check mr-1"></i> Settled & Verified Receipt
                        </span>
                    </div>
                </div>

                <div class="row p-3 rounded mb-3" style="background: #FAF6F0; border: 1.5px solid #10223D; font-size: 13px;">
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Candidate / Student:</span>
                        <strong class="text-dark" id="pv-student">Student Name</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Admission No:</span>
                        <strong class="text-dark" id="pv-adm">ADM-001</strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Payment Channel & Date:</span>
                        <strong class="text-dark"><span id="pv-method">Online</span> &bull; <span id="pv-date">Oct 02, 2026</span></strong>
                    </div>
                    <div class="col-sm-6 mb-2">
                        <span class="text-muted font-size-xs d-block">Amount Verified:</span>
                        <strong class="text-success font-size-base" id="pv-amt">₹0.00</strong>
                    </div>
                </div>

                <div class="row pt-3 align-items-center" style="border-top: 1.5px solid #E2E8F0; font-size: 12px;">
                    <div class="col-6 text-center">
                        <span class="badge badge-success p-2 px-3 font-weight-bold" style="letter-spacing: 1px;">PAID &amp; LOCKED</span>
                        <div class="font-size-xs text-muted mt-1">Audit Stamp</div>
                    </div>
                    <div class="col-6 text-center">
                        <div style="border-bottom: 1px solid #10223D; width: 140px; margin: 0 auto; height: 26px;">
                            Bursar Desk
                        </div>
                        <div class="font-weight-bold font-size-xs mt-1">Accounts Officer</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #FAF6F0;">
                <a href="#" id="pv-direct-link" target="_blank" class="btn btn-sm font-weight-bold" style="background: #10223D; color: #FFFFFF; border-radius: 6px;">
                    <i class="icon-screen-full mr-1"></i> Open Standalone Window
                </a>
                <button type="button" class="btn btn-sm btn-light font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: INSTANT BHARATQR / DYNAMIC UPI QR SCAN & PAY --}}
@php
    $upiVpa = 'fees@lumoraschools.edu';
    $upiStudentAdm = $selectedChild->adm_no ?? 'ADM-001';
    $upiStudentName = $selectedChild->user->name ?? 'Student';
    $upiAmountVal = $totalPending > 0 ? (float)$totalPending : 2100;
    $upiNote = 'FEES-' . preg_replace('/[^A-Za-z0-9]/', '', $upiStudentAdm);
    $upiIntentString = 'upi://pay?pa=' . urlencode($upiVpa) . '&pn=' . urlencode('LUMORA ACADEMY') . '&am=' . urlencode($upiAmountVal) . '&cu=INR&tn=' . urlencode($upiNote);
    $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($upiIntentString);
@endphp

<div class="modal fade" id="instantUpiQrModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 480px;">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #0284C7; overflow: hidden; box-shadow: 0 20px 60px rgba(2, 132, 199, 0.25);">
            <div class="modal-header d-flex justify-content-between align-items-center" style="background: #10223D; color: #ffffff; border-bottom: 2px solid #D5AF62; padding: 16px 20px;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0 text-white" style="font-size: 17px;">
                        <i class="icon-qrcode text-warning mr-2"></i> Instant UPI / BharatQR Scan & Pay
                    </h5>
                    <span class="font-size-xs text-light" style="opacity: 0.9;">PhonePe &bull; Google Pay &bull; Paytm &bull; BHIM</span>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" style="opacity: 0.9;">&times;</button>
            </div>
            
            <div class="modal-body p-4" style="background: #F8FAFC;">
                {{-- QR Display Center --}}
                <div class="text-center p-3 rounded mb-3" style="background: #FFFFFF; border: 1.5px solid #E2E8F0; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                    <div class="d-inline-block p-2 rounded mb-2" style="background: #FFFFFF; border: 1px solid #CBD5E1;">
                        <img src="{{ $qrCodeUrl }}" alt="UPI QR Code" style="width: 190px; height: 190px; display: block; margin: 0 auto; border-radius: 6px;">
                    </div>
                    <div class="d-flex align-items-center justify-content-center flex-wrap" style="gap: 6px;">
                        <span class="badge badge-primary px-2 py-1 font-size-xs">₹ / ${{ number_format($upiAmountVal, 2) }}</span>
                        <span class="badge badge-success px-2 py-1 font-size-xs">Auto Amount Pre-filled</span>
                        <span class="badge badge-light border px-2 py-1 font-size-xs">Ward: {{ $upiStudentAdm }}</span>
                    </div>
                </div>

                {{-- Direct Mobile App Trigger & Copy UPI ID --}}
                <div class="d-flex justify-content-between align-items-center mb-3 p-2 rounded" style="background: #EFF6FF; border: 1px solid #BFDBFE;">
                    <div class="font-size-xs text-truncate mr-2">
                        <strong class="text-dark d-block">VPA: {{ $upiVpa }}</strong>
                        <span class="text-muted">Account: LUMORA ACADEMY</span>
                    </div>
                    <div class="d-flex" style="gap: 6px;">
                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold" onclick="navigator.clipboard.writeText('{{ $upiVpa }}'); alert('UPI VPA copied to clipboard!');">
                            Copy VPA
                        </button>
                        <a href="{{ $upiIntentString }}" class="btn btn-xs btn-primary font-weight-bold d-md-none">
                            Pay in App
                        </a>
                    </div>
                </div>

                {{-- Instant Reference Submission --}}
                <form method="post" action="{{ route('payments.submit_offline') }}">
                    @csrf
                    <input type="hidden" name="payment_record_id" value="{{ $activePrId ?? 1 }}">
                    <input type="hidden" name="amt_paid" value="{{ $upiAmountVal }}">
                    <input type="hidden" name="payment_method" value="upi">
                    <input type="hidden" name="notes" value="Instant Dynamic UPI BharatQR Payment for {{ $upiStudentAdm }}">

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark mb-1">Enter 12-Digit UPI Transaction UTR / Ref *</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white"><i class="icon-key text-muted"></i></span>
                            </div>
                            <input type="text" name="transaction_reference" id="upi_ref_code" class="form-control font-weight-bold" placeholder="e.g. 439281948291" required minlength="6" maxlength="50" style="letter-spacing: 0.5px;">
                        </div>
                        <small class="form-text text-muted font-size-xs">Found in your PhonePe / GPay / Paytm payment receipt under "UPI Ref No" or "UTR".</small>
                    </div>

                    <button type="submit" class="btn btn-block font-weight-bold py-2 shadow-sm text-white" style="background: #10223D; border-radius: 8px;">
                        <i class="icon-checkmark-circle mr-1 text-warning"></i> Submit & Verify Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Offline Slip Upload Modal --}}
<div class="modal fade" id="offlineFeeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #4E0D1B; overflow: hidden;">
            <div class="modal-header" style="background: #4E0D1B; color: #ffffff;">
                <h5 class="modal-title font-weight-bold"><i class="icon-upload mr-2 text-warning"></i> Submit Wire / Cash Slip</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post" action="{{ route('payments.submit_offline') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="payment_record_id" value="{{ $activePrId ?? 1 }}">
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Amount ($) *</label>
                        <input type="number" step="0.01" name="amt_paid" class="form-control" value="{{ $totalPending > 0 ? $totalPending : 2100 }}" required>
                    </div>
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Transfer Mode *</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="bank_transfer">Bank Wire / Electronic Transfer</option>
                            <option value="upi">UPI / Instant QR Payment</option>
                            <option value="cash">Direct Cash to Bursar Desk</option>
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Transaction Ref / UTR / Check No. *</label>
                        <input type="text" name="transaction_reference" class="form-control" placeholder="e.g. WIRE-8492048" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Attach Transfer Screenshot / Slip</label>
                        <input type="file" name="evidence_file" class="form-control-file font-size-xs">
                    </div>
                    <button type="submit" class="btn btn-block font-weight-bold" style="background: #10223D; color: #ffffff; border-radius: 8px;">
                        Submit Receipt for Verification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Styles for Admit Card and Blurred Future Installments --}}
<style>
    .future-installment-row {
        filter: blur(2.5px) !important;
        opacity: 0.52 !important;
        pointer-events: none !important;
        user-select: none !important;
        background: #F8FAFC !important;
        transition: filter 0.3s ease;
    }

    .balance-card-clickable {
        cursor: pointer;
        transition: all 0.25s ease;
    }
    .balance-card-clickable:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(78, 13, 27, 0.15) !important;
    }

    /* True Fullscreen Admit Card Modal Dialog (Like Marksheet) */
    #admitCardModalWindow.modal {
        padding: 0 !important;
        z-index: 1060 !important;
    }
    #admitCardModalWindow .modal-dialog,
    .modal-dialog.modal-fullscreen {
        max-width: 96vw !important;
        width: 96vw !important;
        height: 95vh !important;
        margin: 2.5vh auto !important;
    }
    #admitCardModalWindow .modal-content,
    .modal-content.professional-admit-card-modal {
        height: 95vh !important;
        max-height: 95vh !important;
        display: flex !important;
        flex-direction: column !important;
        border-radius: 14px !important;
        overflow: hidden !important;
        border: 2px solid #D5AF62 !important;
        box-shadow: 0 25px 80px rgba(0,0,0,0.5) !important;
        background: #F3EFEA !important;
    }
    #admitCardModalWindow .modal-body {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        padding: 35px 30px !important;
        background: #F3EFEA !important;
    }
    .admit-card-paper {
        background: #FFFFFF !important;
        max-width: 1100px !important;
        width: 100% !important;
        margin: 0 auto !important;
        padding: 40px 50px !important;
        border: 2px solid #D5AF62 !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08) !important;
        position: relative !important;
        overflow: hidden !important;
    }
    .admit-card-paper::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 380px;
        height: 380px;
        background-image: url('{{ Qs::getSchoolLogoUrl() }}');
        background-repeat: no-repeat;
        background-position: center;
        background-size: contain;
        opacity: 0.055;
        pointer-events: none;
        z-index: 0;
    }

    @media print {
        .navbar, .sidebar, .page-header, .parent-child-pill, .btn, .modal-header .close, .modal-footer, .no-print {
            display: none !important;
        }
        .content {
            padding: 0 !important;
            margin: 0 !important;
        }
        .modal {
            position: static !important;
            display: block !important;
            background: #fff !important;
        }
        .modal-dialog {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            height: auto !important;
        }
        .modal-content {
            border: none !important;
            box-shadow: none !important;
            height: auto !important;
            background: #fff !important;
        }
        .modal-body {
            padding: 0 !important;
            background: #fff !important;
            height: auto !important;
            overflow: visible !important;
        }
        .admit-card-paper {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            max-width: 100% !important;
        }
    }
</style>

{{-- Interactive JavaScript for Admit Card, Balance Due, and Vouchers --}}
<script>
    $(document).ready(function() {
        $('.modal').appendTo('body');
    });

    var isExamCleared = @json($examHallTicket['is_cleared'] ?? false);
    var totalPendingBalance = {{ (float)$totalPending }};
    var studentName = @json($selectedChild->user->name ?? 'Student');

    // Handle Click on "Print Admit Card"
    function handleAdmitCardClick() {
        if (isExamCleared) {
            var $modal = $('#admitCardModalWindow');
            if ($modal.parent()[0] !== document.body) {
                $modal.appendTo('body');
            }
            $modal.modal('show');
        } else {
            var $modal = $('#noAdmitCardModal');
            if ($modal.parent()[0] !== document.body) {
                $modal.appendTo('body');
            }
            $modal.modal('show');
        }
    }

    // Handle Click on "Balance Due" card
    function handleBalanceDueClick() {
        if (totalPendingBalance > 0) {
            var $modal = $('#payBalanceDueModal');
            if ($modal.parent()[0] !== document.body) {
                $modal.appendTo('body');
            }
            $modal.modal('show');
        } else {
            // No payment required
            if (typeof swal === 'function') {
                swal({
                    title: "All Fees Cleared!",
                    text: "There is currently no outstanding balance due for " + studentName + ". All active tuition schedules and assessment fees are 100% settled.",
                    icon: "success",
                    button: "Done"
                });
            } else {
                alert("All Fees Cleared! There is currently no outstanding balance due for " + studentName + ".");
            }
        }
    }

    // Open Bank Payment Deposit Voucher Modal
    function openBankVoucherModal() {
        var $modal = $('#bankVoucherModal');
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo('body');
        }
        $modal.modal('show');
    }

    // Instant Receipt Voucher Preview in Modal
    function previewReceiptVoucherModal(id, ref, date, method, amount, student, adm) {
        document.getElementById('pv-ref').textContent = ref;
        document.getElementById('pv-student').textContent = student;
        document.getElementById('pv-adm').textContent = adm;
        document.getElementById('pv-method').textContent = method;
        document.getElementById('pv-date').textContent = date;
        document.getElementById('pv-amt').textContent = '₹' + parseFloat(amount).toLocaleString();
        document.getElementById('pv-direct-link').href = '/accountant/receipt-voucher/' + id;

        var $modal = $('#receiptVoucherPreviewModal');
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo('body');
        }
        $modal.modal('show');
    }

    // Opens Admit Card in Standalone Clean Window
    function openAdmitCardInNewBrowserWindow() {
        var paper = document.getElementById('admit-card-paper-container');
        if (!paper) return;

        var popupWin = window.open('', '_blank', 'width=1150,height=850,menubar=no,toolbar=no,location=no,status=no,scrollbars=yes,resizable=yes');
        if (!popupWin) {
            $('#admitCardModalWindow').modal('show');
            return;
        }

        var docTitle = 'Official Examination Admit Card — ' + studentName;

        var docContent = '<!DOCTYPE html>' +
            '<html lang="en">' +
            '<head>' +
            '<meta charset="UTF-8">' +
            '<title>' + docTitle + '</title>' +
            '<link rel="stylesheet" href="{{ asset("assets/css/bootstrap.min.css") }}">' +
            '<link rel="stylesheet" href="{{ asset("global_assets/css/icons/icomoon/styles.css") }}">' +
            '<style>' +
            'body { background: #FFFDF8; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: #10223D; padding: 25px; margin: 0; }' +
            '.badge { font-size: 11px; padding: 4px 8px; border-radius: 4px; }' +
            '.badge-success { background: #2E7D32; color: #ffffff; }' +
            '.badge-primary { background: #10223D; color: #ffffff; }' +
            '.badge-warning { background: #D5AF62; color: #10223D; }' +
            '.badge-dark { background: #4E0D1B; color: #ffffff; }' +
            '.table { background: #ffffff; }' +
            '.table th { color: #ffffff !important; background: #10223D !important; }' +
            '.table th, .table td { padding: 10px 12px; vertical-align: middle; }' +
            '@page { size: A4 portrait; margin: 10mm 12mm; }' +
            '.page-watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); width: 420px; height: 420px; opacity: 0.055; pointer-events: none; z-index: 0; text-align: center; }' +
            '.page-watermark img { width: 100%; height: 100%; object-fit: contain; }' +
            '@media print { .no-print { display: none !important; } html, body { padding: 0 !important; margin: 0 !important; background: #ffffff !important; width: 100% !important; } .admit-card-wrapper { max-width: 100% !important; margin: 0 !important; } }' +
            '</style>' +
            '</head>' +
            '<body>' +
            '<div class="page-watermark"><img src="{{ asset(Qs::getSetting("logo") ?: "assets/images/lumora-badge-512.png") }}" alt="Watermark"></div>' +
            '<div class="no-print p-3 mb-4 rounded d-flex justify-content-between align-items-center shadow-sm" style="background: #10223D; color: #ffffff; border-bottom: 3px solid #D5AF62;">' +
            '  <div>' +
            '    <span class="badge badge-warning text-dark font-weight-bold text-uppercase">Official Hall Ticket Docket</span>' +
            '    <h4 class="font-weight-bold text-white mb-0 mt-1">' + docTitle + '</h4>' +
            '  </div>' +
            '  <div class="d-flex" style="gap: 8px;">' +
            '    <button class="btn btn-sm font-weight-bold px-3 py-2" style="background: #D5AF62; color: #10223D; border-radius: 6px;" onclick="window.print()"><i class="icon-printer mr-1"></i> Print Admit Card</button>' +
            '    <button class="btn btn-sm btn-outline-light font-weight-bold px-3 py-2" style="border-radius: 6px;" onclick="window.close()">Close Window</button>' +
            '  </div>' +
            '</div>' +
            '<div class="admit-card-wrapper" style="position: relative; z-index: 1;">' +
            paper.innerHTML +
            '</div>' +
            '</body>' +
            '</html>';

        popupWin.document.open();
        popupWin.document.write(docContent);
        popupWin.document.close();
    }
</script>
@endsection
