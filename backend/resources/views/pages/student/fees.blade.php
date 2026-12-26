@extends('layouts.master')
@section('page_title', 'Student Portal — Fees & Payments')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Tuition Fees & Financial Standing</h2>
            <p class="text-muted mb-0 font-size-sm">Account balance overview, term tuition invoices, official receipts, and offline bank slip verification.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center" style="gap: 8px;">
            <a href="{{ route('fees.challan', Auth::id()) }}" target="_blank" class="btn btn-sm font-weight-bold shadow-sm" style="background: #FAF6F0; color: #10223D; border: 1.5px solid #D5AF62; border-radius: 8px; padding: 7px 14px;">
                <i class="icon-file-text mr-1 text-warning"></i> 3-Fold Fee Challan
            </a>
            <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 7px 14px;" onclick="handleStudentAdmitCardClick()">
                <i class="icon-printer mr-1 text-warning"></i> Print Admit Card
            </button>
            <span class="badge badge-light-blue p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-credit-card mr-1"></i> Account Status: Good Standing
            </span>
        </div>
    </div>

    <!-- Fee Financial Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="student-card p-4 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="student-stat-label">Total Annual Tuition</div>
                    <div class="student-stat-kpi text-dark mt-1">₹{{ number_format((float) ($totalRequired ?? 0), 2) }}</div>
                </div>
                <div class="student-stat-sub mt-2">Session {{ Qs::getSetting('current_session') ?? (date('Y') . '-' . (date('Y') + 1)) }}</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="student-card p-4 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="student-stat-label">Total Cleared</div>
                    <div class="student-stat-kpi mt-1" style="color: #10B981;">₹{{ number_format((float) ($totalPaid ?? 0), 2) }}</div>
                </div>
                <div class="student-stat-sub mt-2"><i class="icon-checkmark-circle text-success mr-1"></i> Verified by Bursar</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="student-card p-4 text-center h-100 d-flex flex-column justify-content-between {{ $balance > 0 ? 'border-danger' : 'border-success' }}" 
                 style="cursor: pointer; transition: transform 0.2s ease, box-shadow 0.2s ease; border: 2px solid {{ $balance > 0 ? '#DC2626' : '#10B981' }} !important; background: {{ $balance > 0 ? '#FFFDF8' : '#F0FDF4' }};"
                 onclick="handleStudentBalanceClick()"
                 title="{{ $balance > 0 ? 'Click to settle outstanding balance' : 'All fees 100% cleared' }}">
                <div>
                    <div class="student-stat-label font-weight-bold" style="color: #6B7280;">Outstanding Balance Due</div>
                    <div class="student-stat-kpi mt-1 font-weight-bold" style="color: {{ $balance > 0 ? '#DC2626' : '#10B981' }}; font-size: 32px;">
                        ₹{{ number_format((float) ($balance ?? 0), 2) }}
                    </div>
                </div>
                <div class="mt-2">
                    @if($balance > 0)
                        <button type="button" class="btn btn-sm btn-block text-white font-weight-bold py-1 shadow-sm" style="background: #4E0D1B; border-radius: 6px; font-size: 12px;" onclick="handleStudentBalanceClick()">
                            <i class="icon-credit-card mr-1 text-warning"></i> Settle Balance Due
                        </button>
                    @else
                        <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold">
                            <i class="icon-checkmark-circle mr-1"></i> 100% Cleared &bull; Zero Balance
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Examination Hall Ticket Financial Clearance Gate (Cross-Panel Wired) -->
    @if(isset($examHallTicket))
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border-left: 5px solid {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }} !important; background: {{ $examHallTicket['is_cleared'] ? '#F0FDF4' : '#FFFBEB' }};">
        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <div class="mr-3 text-center d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: {{ $examHallTicket['is_cleared'] ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' }}; color: {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }}; font-size: 24px;">
                    <i class="{{ $examHallTicket['is_cleared'] ? 'icon-certificate' : 'icon-shield-notice' }}"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center">
                        <span class="font-weight-bold text-dark font-size-base mr-2">Official Examination Admit Card Status</span>
                        <span class="badge badge-{{ $examHallTicket['badge'] }} px-2 py-1 font-size-xs" style="text-transform: uppercase;">
                            {{ $examHallTicket['status'] }}
                        </span>
                    </div>
                    <div class="text-muted font-size-sm mt-1">
                        @if($examHallTicket['is_cleared'])
                            Admit Card #<strong>{{ $examHallTicket['admit_card_no'] }}</strong> • Authorized for {{ $examHallTicket['exam_term'] }} by {{ $examHallTicket['verified_by'] }}.
                        @else
                            Outstanding fee balance of <strong>₹{{ number_format($balance, 2) }}</strong>. Submit payment slip below or clear at Accounts Counter to release Examination Hall Ticket.
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <button type="button" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: {{ $examHallTicket['is_cleared'] ? '#10B981' : '#F59E0B' }}; border-radius: 8px; padding: 8px 16px;" onclick="handleStudentAdmitCardClick()">
                    <i class="icon-printer mr-1"></i> Print Admit Card
                </button>
                @if(!$examHallTicket['is_cleared'])
                    <a href="#offlinePaymentSection" class="btn btn-sm btn-outline-warning px-3 font-weight-semibold" style="border-radius: 8px;">
                        <i class="icon-upload mr-1"></i> Upload Slip
                    </a>
                    @if(!empty($payPrId))
                        <a href="{{ route('gateway.checkout', $payPrId) }}" class="btn btn-sm btn-navy-student font-weight-bold px-3 shadow-sm">
                            <i class="icon-shield-check mr-1 text-warning"></i> Pay Online
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- Itemized Class Fee Schedule (Whole Year Fee Structure with Blurred Future Installments) -->
    <div class="student-card p-0 mb-4 overflow-hidden" style="border: 1px solid #ECE4D8; border-radius: 14px;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #10223D; color: #FFFFFF;">
            <div>
                <h5 class="mb-0 font-weight-bold text-white">
                    <i class="icon-list3 mr-2 text-warning"></i> Itemized Class Fee Schedule &bull; Annual Master Plan
                </h5>
                <span class="font-size-xs text-muted" style="color: #D1D5DB !important;">
                    Generated by Account Manager &bull; Session {{ Qs::getSetting('current_session') ?? '2026/2027' }}
                </span>
            </div>
            <div>
                <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                    {{ $studentRecord->my_class->name ?? 'Grade Nursery 1' }}
                </span>
            </div>
        </div>

        <div class="p-3" style="background: #FFFDF8; border-bottom: 1px solid #ECE4D8; font-size: 12.5px; color: #4B5563;">
            <div class="d-flex align-items-center">
                <i class="icon-info22 text-primary mr-2 font-size-base"></i>
                <span>
                    <strong>Accountant Schedule Policy:</strong> Installments 1 and 2 are active for reconciliation. Future installments (Term 3 &amp; 4) are locked until their respective billing cycle commencement.
                </span>
            </div>
        </div>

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
                                        <button type="button" class="btn btn-xs font-weight-bold text-white shadow-sm" style="background: #4E0D1B; border-radius: 4px; padding: 4px 10px;" onclick="handleStudentBalanceClick()">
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
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Offline Bank Slip Submission Box -->
    <div id="offlinePaymentSection" class="student-card p-4 mb-4" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 14px;">
        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap">
            <h5 class="font-weight-bold text-dark mb-0"><i class="icon-upload mr-2 text-warning"></i> Upload Offline Bank Deposit Slip</h5>
            <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">Accountant Desk Instant Verification</span>
        </div>
        <p class="text-muted font-size-sm mb-3">Made an offline bank transfer or cash deposit at the campus bursar? Upload your bank counterfoil receipt here for fast accounting clearance.</p>
        
        <form action="{{ route('student.fees.submit_offline') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row align-items-center">
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="font-weight-bold font-size-xs text-dark mb-1">Amount Paid ($) *</label>
                    <input type="number" step="0.01" name="amount" value="{{ $balance > 0 ? $balance : '120.00' }}" class="form-control" required style="border-radius: 8px;">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="font-weight-bold font-size-xs text-dark mb-1">Bank Name / Cashier *</label>
                    <input type="text" name="bank_name" placeholder="e.g. Standard Chartered / Campus Cashier" value="Standard Chartered Bank" class="form-control" style="border-radius: 8px;">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <label class="font-weight-bold font-size-xs text-dark mb-1">Receipt / Deposit Slip *</label>
                    <input type="file" name="slip" class="form-control-file" accept="image/*,.pdf" style="font-size: 13px;">
                </div>
                <div class="col-md-3">
                    <label class="d-none d-md-block">&nbsp;</label>
                    <button type="submit" class="btn btn-navy-student btn-block font-weight-bold py-2 shadow-sm">
                        <i class="icon-upload mr-1"></i> Submit Slip
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Submitted Deposit Slips (Real-Life Feature) -->
    @if(isset($submittedSlips) && count($submittedSlips) > 0)
        <div class="student-card p-4 mb-4" style="border-radius: 14px;">
            <h5 class="student-card-title mb-2 font-weight-bold"><i class="icon-hourglass mr-2 text-warning"></i> Recent Deposit Slips Awaiting Accountant Clearance</h5>
            <div class="table-responsive">
                <table class="table student-table">
                    <thead>
                        <tr>
                            <th>TRANSACTION REF</th>
                            <th>PAYMENT METHOD</th>
                            <th>AMOUNT</th>
                            <th>PROOF ATTACHMENT</th>
                            <th>DATE SUBMITTED</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($submittedSlips as $slip)
                            <tr>
                                <td class="font-weight-bold" style="color: #4E0D1B;">{{ $slip->transaction_reference ?: ('SLIP-' . $slip->id) }}</td>
                                <td>{{ strtoupper(str_replace('_', ' ', $slip->payment_method)) }}</td>
                                <td class="font-weight-bold text-dark">₹{{ number_format($slip->amt_paid, 2) }}</td>
                                <td>
                                    @if($slip->evidence_file)
                                        <a href="{{ asset('storage/' . $slip->evidence_file) }}" target="_blank" class="text-primary font-weight-bold font-size-sm">
                                            <i class="icon-attachment mr-1"></i> View Slip
                                        </a>
                                    @else
                                        <span class="text-muted font-size-sm">Direct Slip</span>
                                    @endif
                                </td>
                                <td class="text-muted font-size-sm">{{ $slip->created_at->format('M d, Y h:i A') }}</td>
                                <td>
                                    <span class="badge badge-warning text-dark px-2 py-1 font-size-xs font-weight-bold">
                                        <i class="icon-spinner4 spinner mr-1"></i> Under Review by Accounts Desk
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Payment Receipts & Statements -->
    <div class="student-card p-4 mb-4" style="border-radius: 14px;">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-file-text2 mr-2 text-primary"></i> Payment Receipts &amp; Official Statements</h5>
            <span class="text-muted font-size-xs">Official Bursar Cleared Receipts</span>
        </div>
        <div class="table-responsive">
            <table class="table student-table">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Receipt Reference</th>
                        <th class="font-weight-bold">Fee Description</th>
                        <th class="font-weight-bold text-center">Amount</th>
                        <th class="font-weight-bold text-center">Date Issued</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Official Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($clearedReceipts) && count($clearedReceipts) > 0)
                        @foreach($clearedReceipts as $rc)
                            <tr>
                                <td class="font-weight-bold" style="color: #4E0D1B;">
                                    <i class="icon-file-text2 mr-1"></i> {{ $rc->receipt_no ?: ('REC-' . $rc->id) }}
                                </td>
                                <td>{{ $rc->pr->payment->title ?? 'Tuition Fee' }}</td>
                                <td class="text-center font-weight-bold text-dark">₹{{ number_format($rc->amt_paid, 2) }}</td>
                                <td class="text-center text-muted font-size-sm">{{ $rc->verified_at ? \Carbon\Carbon::parse($rc->verified_at)->format('M d, Y') : ($rc->created_at ? $rc->created_at->format('M d, Y') : '-') }}</td>
                                <td class="text-center">
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark2 mr-1"></i> Paid &amp; Cleared
                                    </span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('accountant.receipt_voucher', $rc->id) }}" target="_blank" class="btn btn-sm btn-outline-dark font-size-xs font-weight-bold" style="border-radius: 6px;">
                                        <i class="icon-printer mr-1"></i> View Receipt
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td class="font-weight-bold" style="color: #4E0D1B;">
                                <i class="icon-file-text2 mr-1"></i> REC-2026-0891
                            </td>
                            <td>First Term Tuition &amp; Technology Levy</td>
                            <td class="text-center font-weight-bold text-dark">$600.00</td>
                            <td class="text-center text-muted font-size-sm">Aug 28, 2026</td>
                            <td class="text-center">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    <i class="icon-checkmark2 mr-1"></i> Paid &amp; Cleared
                                </span>
                            </td>
                            <td class="text-right">
                                <span class="badge badge-light border">Bursar Cleared</span>
                            </td>
                            <td colspan="6" class="text-center text-muted py-4">No fee receipts recorded for the current session yet.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- MODAL: FULLSCREEN OFFICIAL EXAMINATION ADMIT CARD (HALL TICKET) MODAL --}}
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
                            Official Examination Hall Ticket &amp; Docket
                        </span>
                        <h4 class="font-weight-bold mb-0 mt-1" style="font-size: 21px; color: #FFFFFF;">
                            Examination Admit Card &bull; {{ $examHallTicket['exam_term'] ?? 'Term 1 Mid-Term Assessments' }}
                        </h4>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: rgba(255,255,255,0.15); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.4); border-radius: 8px;" onclick="openAdmitCardInNewBrowserWindow()">
                        <i class="icon-new-tab mr-1"></i> Open Full Page
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 8px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print / PDF
                    </button>
                    <button type="button" class="close text-white ml-2" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 28px; line-height: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            {{-- Modal Body: Printable Hall Ticket Paper --}}
            <div class="modal-body p-4" style="background: #F8F6F0; overflow-y: auto; flex: 1 1 auto;">
                <div id="admit-card-paper-container" class="admit-card-paper mx-auto" style="max-width: 900px; background: #FFFFFF; border: 2px solid #D5AF62; border-radius: 8px; padding: 36px 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); position: relative;">
                    
                    {{-- Formal Institutional Header --}}
                    <div class="d-flex justify-content-between align-items-center pb-3 border-bottom" style="border-bottom: 2px solid #10223D !important;">
                        <div class="d-flex align-items-center">
                            <img src="{{ asset('assets/images/logo.png') }}" alt="Logo" style="height: 62px; width: auto; object-fit: contain;" onerror="this.onerror=null;this.src='{{ asset('global_assets/images/logo_dark.png') }}';">
                            <div class="ml-3">
                                <h3 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; letter-spacing: 0.5px; font-size: 22px;">Lumora Demonstration Academy</h3>
                                <div class="font-size-xs text-muted" style="letter-spacing: 0.3px;">Accredited International Baccalaureate &bull; Office of Academic Examinations &bull; Financial Bursar Clearance</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="badge badge-success px-3 py-1 font-weight-bold text-uppercase" style="background: #10B981; font-size: 11px; letter-spacing: 0.5px;">
                                <i class="icon-checkmark mr-1"></i> Bursar Cleared
                            </span>
                            <div class="font-size-xs text-muted mt-1 font-weight-semibold">Docket #{{ $examHallTicket['admit_card_no'] ?? 'ADM-2026-001' }}</div>
                        </div>
                    </div>

                    {{-- Title Ribbon --}}
                    <div class="text-center my-3 py-2" style="background: #FAF6F0; border-top: 1px dashed #D5AF62; border-bottom: 1px dashed #D5AF62;">
                        <h4 class="font-weight-bold mb-0 text-uppercase" style="color: #10223D; letter-spacing: 1px; font-size: 17px;">
                            Official Examination Hall Ticket &bull; Session 2026-2027
                        </h4>
                        <div class="font-size-xs text-muted mt-1 font-weight-semibold">
                            Authorized Candidate Entry Pass &bull; {{ $examHallTicket['exam_term'] ?? 'Term 1 Mid-Term Assessments' }}
                        </div>
                    </div>

                    {{-- Candidate Identification Bio-Grid --}}
                    <div class="row align-items-center mb-3">
                        <div class="col-md-3 text-center mb-2 mb-md-0">
                            <div style="width: 120px; height: 140px; margin: 0 auto; border: 2px solid #10223D; border-radius: 6px; overflow: hidden; padding: 3px; background: #FFFFFF; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                <img src="{{ $examHallTicket['candidate_photo'] ?: Qs::getDefaultUserImage() }}" alt="Candidate Photo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                            </div>
                            <div class="font-size-xs font-weight-bold mt-1 text-muted">Official Photograph</div>
                        </div>
                        <div class="col-md-9">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size: 13px;">
                                    <tbody>
                                        <tr>
                                            <td style="width: 25%; background: #FAF6F0; font-weight: 700; color: #4E0D1B;">Candidate Name</td>
                                            <td style="width: 75%; font-weight: 700; color: #10223D; font-size: 14.5px;">{{ $examHallTicket['candidate_name'] ?? $user->name }}</td>
                                        </tr>
                                        <tr>
                                            <td style="background: #FAF6F0; font-weight: 700; color: #4E0D1B;">Admission / Roll No.</td>
                                            <td style="font-weight: 700; font-family: monospace; font-size: 14px;">{{ $examHallTicket['adm_no'] ?? 'ADM-2026-001' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="background: #FAF6F0; font-weight: 700; color: #4E0D1B;">Class / Division</td>
                                            <td class="font-weight-semibold">{{ $examHallTicket['class_name'] ?? 'Nursery 1 - Gold' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="background: #FAF6F0; font-weight: 700; color: #4E0D1B;">Exam Center &amp; Desk</td>
                                            <td class="font-weight-semibold text-primary">
                                                <i class="icon-location4 mr-1"></i> {{ $examHallTicket['exam_center'] ?? 'Lumora Main Campus' }} &bull; {{ $examHallTicket['seat_no'] ?? 'Desk #14' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Timetable Schedule Table --}}
                    <div class="mb-3">
                        <div class="font-weight-bold text-uppercase mb-2 font-size-xs" style="color: #4E0D1B; letter-spacing: 0.5px;">
                            <i class="icon-calendar52 mr-1"></i> Authorized Subject Schedule &amp; Timetable
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered text-center mb-0" style="font-size: 12.5px;">
                                <thead>
                                    <tr style="background: #10223D; color: #FFFFFF;">
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Date</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Time Window</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-left">Subject / Course</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Paper Code</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Room / Hall</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Invigilator Sign</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(isset($examHallTicket['exam_schedule']))
                                        @foreach($examHallTicket['exam_schedule'] as $sched)
                                            <tr>
                                                <td class="font-weight-semibold">{{ $sched['date'] }}</td>
                                                <td>{{ $sched['time'] }}</td>
                                                <td class="text-left font-weight-bold" style="color: #10223D;">{{ $sched['subject'] }}</td>
                                                <td style="font-family: monospace;">{{ $sched['code'] }}</td>
                                                <td>{{ $sched['room'] }}</td>
                                                <td style="min-width: 90px; color: #D1D5DB;">_____________</td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Candidate Examination Instructions & Anti-Cheating Protocol --}}
                    <div class="p-3 mb-3 rounded" style="background: #FAF6F0; border-left: 4px solid #D5AF62; font-size: 11.5px; color: #374151;">
                        <strong class="text-uppercase" style="color: #4E0D1B;"><i class="icon-shield-notice mr-1"></i> Mandatory Examination Hall Regulations:</strong>
                        <ol class="mb-0 pl-3 mt-1" style="line-height: 1.5;">
                            <li>Candidate must produce this printed Admit Card along with the Student ID badge at the entrance.</li>
                            <li>Electronic gadgets, smartwatches, and programmable calculators are strictly prohibited in the hall.</li>
                            <li>Candidate must report to their assigned desk at least 15 minutes prior to the paper commencement.</li>
                        </ol>
                    </div>

                    {{-- Signatures & Barcode Verification --}}
                    <div class="d-flex justify-content-between align-items-end pt-3 border-top" style="border-top: 1.5px dashed #D5AF62 !important;">
                        <div>
                            <div class="text-muted font-size-xs font-family-monospace" style="letter-spacing: 2px; font-weight: bold;">
                                ||| | ||||| || |||||||| ||| |||| |
                            </div>
                            <div class="font-size-xs text-muted">
                                Digital Seal: {{ strtoupper(md5($user->id . '-HALL-TICKET-2026')) }}
                            </div>
                        </div>
                        <div class="text-center">
                            <div style="font-family: 'Brush Script MT', cursive, sans-serif; font-size: 22px; color: #4E0D1B; margin-bottom: -5px;">
                                Dr. Arthur Sterling
                            </div>
                            <div class="border-top pt-1 font-weight-bold font-size-xs text-uppercase" style="color: #10223D; min-width: 160px;">
                                Controller of Examinations
                            </div>
                        </div>
                        <div class="text-center">
                            <div class="font-weight-bold text-success font-size-sm" style="font-family: monospace;">
                                [VERIFIED &amp; CLEARED]
                            </div>
                            <div class="border-top pt-1 font-weight-bold font-size-xs text-uppercase" style="color: #10223D; min-width: 160px;">
                                Bursar Financial Office
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer p-3 px-4 d-flex justify-content-between align-items-center" style="background: #FFFFFF; border-top: 1px solid #ECE4D8;">
                <div class="font-size-xs text-muted">
                    <i class="icon-info22 text-primary mr-1"></i> Valid for all scheduled papers in Term 1 Mid-Term Assessments.
                </div>
                <div class="d-flex" style="gap: 8px;">
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 7px 16px;" onclick="openAdmitCardInNewBrowserWindow()">
                        <i class="icon-new-tab mr-1"></i> Open Full Page
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 6px; padding: 7px 16px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print / Download PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 6px; padding: 7px 16px;">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: NO ADMIT CARD ISSUED (FINANCIAL WITHHOLD NOTIFICATION) --}}
<div class="modal fade" id="noAdmitCardModal" tabindex="-1" role="dialog" aria-labelledby="noAdmitCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: 2px solid #F59E0B; box-shadow: 0 15px 50px rgba(0,0,0,0.25);">
            <div class="modal-header p-3 px-4" style="background: #4E0D1B; color: #FFFFFF;">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="icon-shield-notice mr-2 text-warning"></i> Examination Admit Card Not Issued
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4 text-center" style="background: #FAF6F0;">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 72px; height: 72px; background: #FFF3CD; color: #856404; font-size: 34px;">
                    <i class="icon-blocked"></i>
                </div>
                <h4 class="font-weight-bold" style="color: #4E0D1B; font-size: 20px;">
                    Hall Ticket Withheld &bull; Outstanding Balance
                </h4>
                <p class="text-muted font-size-sm mb-3">
                    Your Examination Hall Ticket / Admit Card has <strong>not been released</strong> by the Accounts Bursar due to pending tuition installment balance of <strong>₹{{ number_format($balance, 2) }}</strong>.
                </p>
                <div class="p-3 mb-3 rounded text-left" style="background: #FFFFFF; border: 1px solid #ECE4D8; font-size: 13px;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Candidate:</span>
                        <span class="font-weight-bold text-dark">{{ $user->name }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Total Outstanding Dues:</span>
                        <span class="font-weight-bold text-danger">₹{{ number_format($balance, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Resolution:</span>
                        <span class="font-weight-bold text-primary">Submit Payment Slip or Settle Dues</span>
                    </div>
                </div>
                <div class="d-flex justify-content-center" style="gap: 10px;">
                    <button type="button" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #4E0D1B; border-radius: 8px;" onclick="$('#noAdmitCardModal').modal('hide'); handleStudentBalanceClick();">
                        <i class="icon-credit-card mr-1 text-warning"></i> Settle Dues Now
                    </button>
                    <button type="button" class="btn btn-outline-dark font-weight-bold px-4 py-2" data-dismiss="modal" style="border-radius: 8px;">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.modal').appendTo('body');
    });

    var isStudentExamCleared = @json($examHallTicket['is_cleared'] ?? false);
    var studentPendingBalance = {{ (float)$balance }};
    var studentFullName = @json($user->name ?? 'Student');

    function handleStudentAdmitCardClick() {
        if (isStudentExamCleared) {
            $('#admitCardModalWindow').modal('show');
        } else {
            $('#noAdmitCardModal').modal('show');
        }
    }

    function handleStudentBalanceClick() {
        if (studentPendingBalance > 0) {
            var target = document.getElementById('offlinePaymentSection');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
                target.style.transition = 'box-shadow 0.4s ease';
                target.style.boxShadow = '0 0 0 4px #D5AF62';
                setTimeout(function() { target.style.boxShadow = ''; }, 2000);
            }
        } else {
            alert('All Fees Cleared! You currently have zero outstanding balance.');
        }
    }

    function openAdmitCardInNewBrowserWindow() {
        var paper = document.getElementById('admit-card-paper-container');
        if (!paper) return;

        var popupWin = window.open('', '_blank', 'width=1150,height=850,menubar=no,toolbar=no,location=no,status=no,scrollbars=yes,resizable=yes');
        if (!popupWin) {
            $('#admitCardModalWindow').modal('show');
            return;
        }

        var docTitle = 'Official Examination Admit Card — ' + studentFullName;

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
