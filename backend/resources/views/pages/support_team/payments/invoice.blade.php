@extends('layouts.master')
@section('page_title', 'Student Fee Ledger & Invoices — ' . ($sr->user->name ?? 'Student'))

@section('content')

<style>
:root {
    --lumora-navy: #10223D;
    --lumora-burgundy: #4E0D1B;
    --lumora-gold: #D5AF62;
    --lumora-border: #E2E8F0;
    --lumora-muted: #64748B;
    --emerald-600: #059669;
    --emerald-50: #ECFDF5;
    --rose-600: #E11D48;
    --rose-50: #FFF1F2;
    --amber-600: #D97706;
    --amber-50: #FFFBEB;
    --indigo-600: #4F46E5;
    --indigo-50: #EEF2FF;
    --teal-700: #0F766E;
    --teal-50: #F0FDFA;
}

.invoice-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-border);
    box-shadow: 0 1px 3px rgba(16, 34, 61, 0.04);
}

.metric-tile {
    background: #FFFFFF;
    border-radius: 12px;
    border: 1px solid var(--lumora-border);
    padding: 18px 20px;
    transition: all 0.2s ease;
}
.metric-tile:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.05);
}

.filter-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 16px;
    border-radius: 9999px;
    font-size: 13px;
    font-weight: 600;
    color: var(--lumora-muted);
    background: #F1F5F9;
    border: none;
    text-decoration: none !important;
    margin-right: 6px;
    transition: all 0.15s ease;
}
.filter-pill:hover {
    background: #E2E8F0;
    color: var(--lumora-navy);
}
.filter-pill.active {
    background: var(--lumora-navy) !important;
    color: #FFFFFF !important;
}

.badge-status-paid {
    background: var(--emerald-50);
    color: var(--emerald-600);
    border: 1px solid rgba(5, 150, 105, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 6px;
}
.badge-status-partial {
    background: var(--amber-50);
    color: var(--amber-600);
    border: 1px solid rgba(217, 119, 6, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 6px;
}
.badge-status-unpaid {
    background: var(--rose-50);
    color: var(--rose-600);
    border: 1px solid rgba(225, 29, 72, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 6px;
}

.table-ledger th {
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--lumora-muted);
    background: #F8FAFC;
    border-top: none;
    border-bottom: 1px solid var(--lumora-border);
    padding: 12px 16px;
}
.table-ledger td {
    padding: 14px 16px;
    vertical-align: middle;
    border-top: 1px solid var(--lumora-border);
    font-size: 13.5px;
}

@page {
    size: A4 portrait;
    margin: 10mm 12mm;
}

@media print {
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100%;
    }
    .no-print, .sidebar, .navbar, .page-header, .breadcrumb-line, footer {
        display: none !important;
    }
    .content-wrapper, .content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .invoice-card {
        border: 1px solid #CBD5E1 !important;
        box-shadow: none !important;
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

{{-- Institutional Watermark Seal for Print --}}
<div class="page-watermark">
    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
</div>

{{-- TOP STUDENT PROFILE & NAVIGATION BAR --}}
<div class="row mb-3 no-print">
    <div class="col-12">
        <div class="invoice-card p-4 d-flex justify-content-between align-items-center flex-wrap" style="background: #10223D; color: #FFFFFF;">
            <div class="d-flex align-items-center">
                @if($sr->user->photo && file_exists(public_path($sr->user->photo)))
                    <img src="{{ asset($sr->user->photo) }}" class="rounded-circle mr-3" style="width: 58px; height: 58px; object-fit: cover; border: 2px solid rgba(213, 175, 98, 0.5);">
                @else
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center text-white font-weight-bold shadow-sm" style="width: 58px; height: 58px; background: #4E0D1B; font-size: 22px; border: 2px solid rgba(213, 175, 98, 0.6);">
                        {{ strtoupper(substr($sr->user->name, 0, 1)) }}
                    </div>
                @endif
                <div>
                    <div class="d-flex align-items-center mb-1">
                        <span class="badge px-2 py-0 mr-2" style="background: rgba(213, 175, 98, 0.25); color: #F5E6C8; font-weight: 700; font-size: 11px;">
                            {{ $sr->adm_no ?: ($sr->user->username ?: 'ADM-' . str_pad($sr->id, 4, '0', STR_PAD_LEFT)) }}
                        </span>
                        <span class="text-white-50 small">Class: {{ $sr->my_class->name ?? 'General' }} @if($sr->section) &bull; Section {{ $sr->section->name }} @endif</span>
                    </div>
                    <h3 class="font-weight-bold text-white mb-0">{{ $sr->user->name }}</h3>
                    <div class="text-white-50 small mt-1">
                        Session: <strong>{{ $year }}</strong> &bull; Gender: {{ ucfirst($sr->user->gender ?? 'Student') }} &bull; Account: {{ $sr->user->username }}
                    </div>
                </div>
            </div>

            <div class="mt-3 mt-lg-0 d-flex flex-wrap gap-2">
                <a href="{{ route('payments.manage', $sr->my_class_id) }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-arrow-left8 mr-1"></i> Class Roster
                </a>
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-meter2 mr-1"></i> Accountant Desk
                </a>
                <button onclick="window.print()" class="btn font-weight-semibold" style="background: var(--lumora-gold); color: #10223D; border: none; border-radius: 8px;">
                    <i class="icon-printer mr-1"></i> Print Statement
                </button>
            </div>
        </div>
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

{{-- 4 FINANCIAL KPI TILES FOR THIS STUDENT --}}
<div class="row mb-4 no-print">
    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Total Billed Fees</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                ${{ number_format($total_billed, 2) }}
            </h3>
            <small class="text-muted"><i class="icon-calendar mr-1"></i> Session {{ $year }}</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Concessions / Waivers</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--indigo-600);">
                -${{ number_format($total_concessions, 2) }}
            </h3>
            <small class="text-muted"><i class="icon-price-tag mr-1"></i> Scholarships approved</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Total Paid to Date</span>
            <h3 class="font-weight-bold mb-0 mt-1 text-success">
                ${{ number_format($total_paid, 2) }}
            </h3>
            <small class="text-success"><i class="icon-checkmark-circle mr-1"></i> Verified receipts</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="metric-tile" style="border-color: {{ $total_balance > 0 ? 'rgba(225, 29, 72, 0.3)' : 'rgba(5, 150, 105, 0.3)' }};">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-uppercase font-weight-semibold small {{ $total_balance > 0 ? 'text-danger' : 'text-success' }}">
                    Outstanding Balance
                </span>
                @if($total_balance <= 0)
                    <span class="badge badge-success px-2 py-0 font-size-xs">Clear</span>
                @else
                    <span class="badge badge-danger px-2 py-0 font-size-xs">Dues</span>
                @endif
            </div>
            <h3 class="font-weight-bold mb-0 mt-1 {{ $total_balance > 0 ? 'text-danger' : 'text-success' }}">
                ${{ number_format($total_balance, 2) }}
            </h3>
            <small class="text-muted">Net remaining to pay</small>
        </div>
    </div>
</div>

{{-- FEE LEDGER CARD --}}
<div class="invoice-card mb-4">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap no-print" style="background: #F8FAFC; border-radius: 14px 14px 0 0;">
        <div class="d-flex align-items-center flex-wrap">
            <ul class="nav nav-pills mb-0" id="ledgerTabs" role="tablist">
                <li class="nav-item">
                    <a class="filter-pill active" id="all-tab" data-toggle="pill" href="#tab-all" role="tab">
                        <i class="icon-list mr-1"></i> All Fee Heads ({{ $all_records->count() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="filter-pill" id="pending-tab" data-toggle="pill" href="#tab-pending" role="tab">
                        <span class="badge badge-danger mr-1" style="font-size: 8px;">●</span> Pending & Partial ({{ $uncleared->count() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="filter-pill" id="cleared-tab" data-toggle="pill" href="#tab-cleared" role="tab">
                        <span class="badge badge-success mr-1" style="font-size: 8px;">●</span> Paid in Full ({{ $cleared->count() }})
                    </a>
                </li>
            </ul>
        </div>

        <div class="d-flex align-items-center mt-2 mt-md-0">
            <span class="text-muted small mr-2">Academic Session:</span>
            <div class="dropdown">
                <button class="btn btn-sm btn-light border dropdown-toggle font-weight-semibold" type="button" data-toggle="dropdown">
                    {{ $selected_year ?: 'All Sessions' }}
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="{{ route('payments.invoice', [Qs::hash($sr->user_id)]) }}" class="dropdown-item">All Sessions</a>
                    <div class="dropdown-divider"></div>
                    @foreach(Pay::getYears($sr->user_id) as $py)
                        @if($py)
                            <a href="{{ route('payments.invoice', [Qs::hash($sr->user_id), $py]) }}" class="dropdown-item {{ $selected_year == $py ? 'active' : '' }}">Session {{ $py }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="tab-content" id="ledgerTabContent">
        {{-- Tab 1: All Fees --}}
        <div class="tab-pane fade show active" id="tab-all" role="tabpanel">
            @include('pages.support_team.payments.partials.ledger_table', ['records' => $all_records])
        </div>

        {{-- Tab 2: Pending Dues --}}
        <div class="tab-pane fade" id="tab-pending" role="tabpanel">
            @include('pages.support_team.payments.partials.ledger_table', ['records' => $uncleared])
        </div>

        {{-- Tab 3: Paid in Full --}}
        <div class="tab-pane fade" id="tab-cleared" role="tabpanel">
            @include('pages.support_team.payments.partials.ledger_table', ['records' => $cleared])
        </div>
    </div>
</div>

{{-- Modal 1: Quick Payment Collection Modal --}}
<div class="modal fade" id="collectModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header py-3 px-4" style="background: #10223D; border-radius: 12px 12px 0 0;">
                <div class="d-flex align-items-center">
                    <i class="icon-cash3 mr-2 font-size-lg" style="color: #D5AF62;"></i>
                    <div>
                        <h6 class="modal-title font-weight-bold text-white mb-0">Record Fee Collection</h6>
                        <span class="font-size-xs text-white-50" id="collectModalSubtitle">Student Payment</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="collectModalForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded mb-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-weight-semibold text-dark" id="collectFeeTitle">Tuition Fee</span>
                            <span class="badge badge-light border text-muted font-size-xs" id="collectFeeHead">TUITION</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted">
                            <span>Outstanding Balance:</span>
                            <span class="font-weight-bold text-danger font-size-sm" id="collectOutstandingBal">$0.00</span>
                            <span class="font-weight-bold text-danger font-size-sm" id="collectOutstandingBal">₹0.00</span>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Amount to Pay ($) <span class="text-danger">*</span></label>
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Amount to Pay (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" id="collectAmtInput" name="amt_paid" class="form-control form-control-sm" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-control form-control-sm" required>
                            <option value="cash">Cash Counter</option>
                            <option value="pos_card">POS Card Swipe</option>
                            <option value="bank_transfer">Direct Bank Transfer</option>
                            <option value="upi">UPI / QR Code</option>
                            <option value="cheque">Cheque Deposit</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Transaction Ref / Slip UTR / Cheque No</label>
                        <input type="text" name="transaction_reference" class="form-control form-control-sm" placeholder="e.g. CHQ-881920, POS-44129">
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Internal Note (Optional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Audit reference or parent receipt note">
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-semibold px-3" style="background: var(--lumora-burgundy); color: #FFFFFF;">
                        Issue Official Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Apply Concession / Scholarship Modal --}}
<div class="modal fade" id="concessionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header py-3 px-4" style="background: #10223D; border-radius: 12px 12px 0 0;">
                <div class="d-flex align-items-center">
                    <i class="icon-price-tag mr-2 font-size-lg text-warning"></i>
                    <div>
                        <h6 class="modal-title font-weight-bold text-white mb-0">Fee Concession &amp; Scholarship Waiver</h6>
                        <span class="font-size-xs text-white-50">Authorized scholarship / staff discount</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="concessionModalForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <p class="font-size-sm text-dark mb-3">
                        Applying scholarship discount for <strong id="concessionFeeTitle">Fee Item</strong>.
                    </p>
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Concession Amount ($) <span class="text-danger">*</span></label>
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Concession Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" id="concessionAmtInput" name="concession_amount" class="form-control form-control-sm" required>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Approval Authorization / Reason</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="3" placeholder="e.g. Merit scholarship approval #MS-2026, sibling discount..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-semibold px-3" style="background: #4F46E5; color: #FFFFFF;">
                    <button type="submit" class="btn btn-sm font-weight-semibold px-3" style="background: #0F766E; color: #FFFFFF;">
                        Apply Concession
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCollectModal(prId, title, head, balance) {
    document.getElementById('collectFeeTitle').textContent = title;
    document.getElementById('collectFeeHead').textContent = head.toUpperCase();
    document.getElementById('collectOutstandingBal').textContent = '$' + parseFloat(balance).toFixed(2);
    document.getElementById('collectOutstandingBal').textContent = '₹' + parseFloat(balance).toFixed(2);
    document.getElementById('collectAmtInput').value = parseFloat(balance).toFixed(2);
    document.getElementById('collectAmtInput').max = parseFloat(balance);
    document.getElementById('collectModalSubtitle').textContent = '{{ $sr->user->name }} • ' + title;
    document.getElementById('collectModalForm').action = '/payments/pay_now/' + prId;
    $('#collectModal').modal('show');
}

function openConcessionModal(prId, title, currentConcession) {
    document.getElementById('concessionFeeTitle').textContent = title;
    document.getElementById('concessionAmtInput').value = parseFloat(currentConcession || 0).toFixed(2);
    document.getElementById('concessionModalForm').action = '/accountant/concession/' + prId;
    $('#concessionModal').modal('show');
}
</script>

@endsection
