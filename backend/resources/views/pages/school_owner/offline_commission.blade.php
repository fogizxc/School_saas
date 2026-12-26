@extends('layouts.master')
@section('page_title', '1% Offline Processing Fee Ledger')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    <!-- Top Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                1% Offline Processing Fee Ledger
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                {{ $school->name ?? 'Academy Ledger' }} &bull; Billing Cycle: <span class="badge border font-weight-normal text-muted" style="background: #F8FAFC;">{{ $month }}</span> &bull; Platform VPA: <code class="text-primary font-weight-semibold">lumora.platform@icici</code>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
            <form method="GET" action="{{ route('owner.offline_commission') }}" class="d-flex align-items-center" style="margin: 0;">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="form-control form-control-sm font-weight-medium" style="border-radius: 6px; border: 1px solid #E2E8F0; font-size: 13px; height: 36px; background: #FFFFFF;">
            </form>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-light border btn-sm font-weight-medium px-3" style="border-radius: 6px; height: 36px; display: inline-flex; align-items: center;">
                <i class="icon-arrow-left52 mr-1 text-muted"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- 4 TOP KPI STAT CARDS -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                        <i class="icon-cash4" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Offline Collected</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">₹{{ number_format($accrual['offline_collected'], 2) }}</div>
                        <div class="text-muted font-size-xs">{{ $accrual['receipts_count'] }} offline receipts in {{ $month }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #9B7829;">
                        <i class="icon-percent" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Commission Rate</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">{{ number_format($accrual['commission_rate'], 2) }}%</div>
                        <div class="text-muted font-size-xs">Contractual Software Platform Fee</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(239, 68, 68, 0.1); color: #DC2626;">
                        <i class="icon-credit-card" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Commission Due (1%)</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #DC2626;">₹{{ number_format($accrual['commission_due'], 2) }}</div>
                        <div class="text-muted font-size-xs">To be paid to Software Owner</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-checkmark-circle" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Commission Settled</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10B981;">₹{{ number_format($accrual['commission_paid'], 2) }}</div>
                        <div class="text-muted font-size-xs">Paid &amp; verified by Software Owner</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CURRENT MONTH INVOICE / SETTLEMENT CARD --}}
    @if($accrual['commission_due'] > 0 || $accrual['invoice'])
        <div class="card mb-4 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
            <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between p-3">
                <h5 class="mb-0 font-weight-bold" style="color: #10223D;">
                    <i class="icon-file-text mr-2 text-primary"></i> Monthly Platform Invoice for {{ $month }}
                </h5>
                @if($accrual['invoice'] && $accrual['invoice']->status === 'paid')
                    <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold">
                        <i class="icon-checkmark-circle mr-1"></i> SETTLED (Paid)
                    </span>
                @else
                    <span class="badge badge-warning px-3 py-1 font-size-xs font-weight-bold text-dark">
                        <i class="icon-alarm mr-1"></i> PAYMENT PENDING
                    </span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-lg-8 mb-3 mb-lg-0">
                        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 12px;">
                            <span class="font-weight-bold font-size-lg text-dark">
                                Invoice: {{ $accrual['invoice'] ? $accrual['invoice']->invoice_number : ('Pending Generation for ' . $month) }}
                            </span>
                            <span class="badge badge-light text-muted font-size-xs">
                                Billing Cycle: {{ $month }}
                            </span>
                        </div>
                        <p class="text-muted mb-0 font-size-sm">
                            Total offline student fee collections processed at your school counter: <strong>₹{{ number_format($accrual['offline_collected'], 2) }}</strong> across <strong>{{ $accrual['receipts_count'] }}</strong> receipts. At the contractual 1.00% rate, the platform fee owed to the Software Owner is <strong>₹{{ number_format($accrual['commission_total'], 2) }}</strong>.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-right">
                        <div class="mb-2">
                            <span class="text-muted font-size-xs font-weight-bold text-uppercase d-block">Amount Due</span>
                            <span class="font-weight-bold" style="font-size: 28px; color: #DC2626;">₹{{ number_format($accrual['commission_due'], 2) }}</span>
                        </div>
                        @if($accrual['invoice'] && $accrual['invoice']->status !== 'paid')
                            <div>
                                <span class="badge badge-warning p-2 font-size-xs font-weight-bold d-block mb-2" style="border-radius: 8px;">
                                    <i class="icon-hour-glass2 mr-1"></i> Awaiting Bursary Gateway Payment
                                </span>
                                <button type="button" class="btn btn-sm btn-danger font-weight-bold px-3 py-1.5 shadow-sm" data-toggle="modal" data-target="#settleCommissionModal" style="border-radius: 8px;">
                                    <i class="icon-qrcode mr-1"></i> Pay via UPI QR &rarr;
                                </button>
                            </div>
                        @elseif(!$accrual['invoice'] && $accrual['commission_due'] > 0)
                            <div class="badge badge-light p-2 font-size-xs text-muted">
                                Software Owner is generating the consolidated bill.
                            </div>
                        @else
                            <div class="text-success font-weight-bold font-size-sm">
                                <i class="icon-checkmark-circle mr-1"></i> Fully settled for {{ $month }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- LEDGER TABS: RECEIPT ACCRUALS VS HISTORICAL INVOICES --}}
    <div class="card shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
        <div class="card-header bg-transparent border-bottom p-0">
            <ul class="nav nav-tabs nav-tabs-bottom mb-0 px-3" style="border-bottom: none;">
                <li class="nav-item">
                    <a href="#tab-accruals" class="nav-link active font-weight-bold py-3" data-toggle="tab" style="color: #10223D; font-size: 13.5px;">
                        <i class="icon-list mr-1"></i> Current Month Receipt Breakdown ({{ $accrual['receipts_count'] }})
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#tab-invoices" class="nav-link font-weight-bold py-3" data-toggle="tab" style="color: #10223D; font-size: 13.5px;">
                        <i class="icon-history mr-1"></i> Historical Platform Invoices &amp; Settlements
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content">
                {{-- TAB 1: RECEIPT ACCRUALS --}}
                <div class="tab-pane fade show active" id="tab-accruals">
                    @if($accrual['items']->isEmpty())
                        <div class="p-5 text-center text-muted">
                            <i class="icon-drawer3 text-muted mb-2" style="font-size: 36px;"></i>
                            <div class="font-weight-bold">No offline fee receipts recorded for {{ $month }}.</div>
                            <div class="font-size-xs">Receipts generated offline by the Bursar will appear here automatically with 1% platform fee calculation.</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size: 13px;">
                                <thead style="background: #FAF6F0; color: #10223D;">
                                    <tr>
                                        <th class="font-weight-bold">Receipt #</th>
                                        <th class="font-weight-bold">Student Name &amp; Adm No</th>
                                        <th class="font-weight-bold">Payment Method</th>
                                        <th class="font-weight-bold">Date &amp; Time</th>
                                        <th class="font-weight-bold text-right">Offline Fee Paid</th>
                                        <th class="font-weight-bold text-center">Rate</th>
                                        <th class="font-weight-bold text-right">1% Bill per Student</th>
                                        <th class="font-weight-bold text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($accrual['items'] as $item)
                                        @php
                                            $student = $item->paymentRecord?->student ?? $item->receipt?->pr?->student;
                                            $studentRecord = $student?->student_record;
                                            $admNo = $studentRecord?->adm_no ?? 'ADM-OFFLINE';
                                            $className = $studentRecord?->my_class?->name ?? 'General Class';
                                            $secName = $studentRecord?->section?->name ? ('-' . $studentRecord->section->name) : '';
                                        @endphp
                                        <tr>
                                            <td class="font-weight-semibold">
                                                <i class="icon-file-text mr-1 text-muted"></i> {{ $item->receipt_no }}
                                            </td>
                                            <td>
                                                @if($student)
                                                    <div class="font-weight-bold text-dark" style="font-size: 13.5px;">{{ $student->name }}</div>
                                                    <div class="font-size-xs text-muted d-flex align-items-center mt-0.5">
                                                        <span class="badge badge-light border text-monospace mr-1.5 px-1 py-0" style="font-size: 10px;">{{ $admNo }}</span>
                                                        <span><i class="icon-graduation2 mr-0.5" style="font-size: 10px;"></i> {{ $className }}{{ $secName }}</span>
                                                    </div>
                                                @else
                                                    <span class="text-muted font-italic font-size-xs">General / Student Unlinked</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-light text-uppercase font-weight-bold px-2 py-1" style="border: 1px solid #ECE4D8;">
                                                    {{ $item->receipt->payment_method ?? 'Offline Counter' }}
                                                </span>
                                            </td>
                                            <td class="text-muted font-tabular">
                                                {{ $item->created_at->format('d M, Y h:i A') }}
                                            </td>
                                            <td class="text-right font-weight-semibold text-dark font-tabular">
                                                ₹{{ number_format($item->offline_amount, 2) }}
                                            </td>
                                            <td class="text-center font-weight-semibold text-muted font-tabular">
                                                {{ number_format($item->commission_rate, 2) }}%
                                            </td>
                                            <td class="text-right font-weight-bold font-tabular" style="color: #4E0D1B; font-size: 13.5px;">
                                                ₹{{ number_format($item->commission_amount, 2) }}
                                            </td>
                                            <td class="text-center">
                                                @if($item->status === 'paid')
                                                    <span class="badge badge-success px-2 py-1">Paid</span>
                                                @elseif($item->status === 'invoiced')
                                                    <span class="badge badge-primary px-2 py-1">Invoiced</span>
                                                @else
                                                    <span class="badge badge-warning text-dark px-2 py-1">Accrued</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- TAB 2: INVOICES --}}
                <div class="tab-pane fade" id="tab-invoices">
                    @if($invoices->isEmpty())
                        <div class="p-5 text-center text-muted">
                            <i class="icon-file-text text-muted mb-2" style="font-size: 36px;"></i>
                            <div class="font-weight-bold">No historical offline commission invoices found.</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size: 13px;">
                                <thead style="background: #FAF6F0; color: #10223D;">
                                    <tr>
                                        <th class="font-weight-bold">Invoice #</th>
                                        <th class="font-weight-bold">Billing Period</th>
                                        <th class="font-weight-bold text-right">Offline Total</th>
                                        <th class="font-weight-bold text-right">Commission (1%)</th>
                                        <th class="font-weight-bold text-center">Status</th>
                                        <th class="font-weight-bold">Paid Date / Reference</th>
                                        <th class="font-weight-bold text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoices as $inv)
                                        <tr>
                                            <td class="font-weight-semibold">
                                                <i class="icon-file-check mr-1 text-primary"></i> {{ $inv->invoice_number }}
                                            </td>
                                            <td class="text-muted font-tabular">
                                                {{ $inv->billing_period_start ? \Carbon\Carbon::parse($inv->billing_period_start)->format('M Y') : 'N/A' }}
                                            </td>
                                            <td class="text-right font-weight-semibold text-dark font-tabular">
                                                ₹{{ number_format($inv->offline_fee_collected ?? 0, 2) }}
                                            </td>
                                            <td class="text-right font-weight-bold font-tabular" style="color: #4E0D1B;">
                                                ₹{{ number_format($inv->amount, 2) }}
                                            </td>
                                            <td class="text-center">
                                                @if($inv->status === 'paid')
                                                    <span class="badge badge-success px-2 py-1">Paid</span>
                                                @else
                                                    <span class="badge badge-warning text-dark px-2 py-1">Pending</span>
                                                @endif
                                            </td>
                                            <td class="font-size-xs text-muted">
                                                @if($inv->status === 'paid')
                                                    {{ $inv->paid_at ? \Carbon\Carbon::parse($inv->paid_at)->format('d M, Y') : 'Settled' }}
                                                    @if($inv->transaction_ref)
                                                        <br><span class="text-monospace">{{ $inv->transaction_ref }}</span>
                                                    @endif
                                                @else
                                                    <em>Unsettled</em>
                                                @endif
                                            </td>
                                             <td class="text-center">
                                                @if($inv->status !== 'paid')
                                                    <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold px-2.5 py-1" data-toggle="modal" data-target="#settleModal_{{ $inv->id }}" style="border-radius: 6px;">
                                                        <i class="icon-qrcode mr-1"></i> Settle via UTR
                                                    </button>
                                                @else
                                                    <span class="text-success font-weight-bold font-size-xs"><i class="icon-checkmark2"></i> Settled</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODALS FOR HISTORICAL INVOICES (Rendered outside table DOM) --}}
@php $upiVpa = $platformUpiVpa ?? 'lumora.platform@icici'; @endphp
@foreach($invoices as $inv)
    @if($inv->status !== 'paid')
        <div class="modal fade" id="settleModal_{{ $inv->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" style="border-radius: 14px;">
                    <form method="POST" action="{{ route('owner.offline_commission.settle', $inv->id) }}">
                        @csrf
                        <div class="modal-header bg-light">
                            <h5 class="modal-title font-weight-bold" style="color: #10223D;">
                                Settle Platform Invoice #{{ $inv->invoice_number }}
                            </h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="p-3 mb-3" style="background: #FAF6F0; border-radius: 10px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted font-size-sm">Offline Collected:</span>
                                    <span class="font-weight-bold">₹{{ number_format($inv->offline_fee_collected ?? 0, 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted font-size-sm">1% Platform Commission Due:</span>
                                    <span class="font-weight-bold text-danger font-size-lg">₹{{ number_format($inv->amount, 2) }}</span>
                                </div>
                            </div>

                            {{-- Dynamic Instant UPI QR Settlement Box --}}
                            <div class="p-3 mb-3 text-center border rounded" style="background: #FFFFFF; border-radius: 12px; border-color: #ECE4D8 !important;">
                                <div class="d-flex align-items-center justify-content-center mb-2">
                                    <span class="badge px-2 py-0.5 font-size-xs font-weight-bold" style="background: rgba(18, 140, 126, 0.15); color: #128C7E;">
                                        <i class="icon-qrcode mr-1"></i> Instant Scan &amp; Pay via UPI
                                    </span>
                                </div>
                                @php
                                    $histUpiAmount = number_format($inv->amount, 2, '.', '');
                                    $histUpiString = "upi://pay?pa={$upiVpa}&pn=Lumora+Platform&am={$histUpiAmount}&cu=INR&tn=Invoice-{$inv->invoice_number}";
                                    $histQrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=" . urlencode($histUpiString);
                                @endphp
                                <div class="my-2 d-inline-block p-2 bg-white border rounded shadow-sm" style="border-radius: 8px;">
                                    <img src="{{ $histQrUrl }}" alt="UPI QR Code" style="width: 140px; height: 140px; display: block;" onerror="this.onerror=null;this.src='https://chart.googleapis.com/chart?chs=160x160&cht=qr&chl=' + encodeURIComponent('{{ $histUpiString }}');">
                                </div>
                                <div class="font-size-xs text-muted mt-1">
                                    Scan with <strong>Google Pay</strong>, <strong>PhonePe</strong>, <strong>Paytm</strong>, or <strong>BHIM</strong>
                                </div>
                                <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-center gap-2">
                                    <span class="font-weight-semibold font-size-xs text-dark">UPI VPA:</span>
                                    <code class="font-weight-bold text-primary font-size-xs px-2 py-0.5 bg-light rounded">{{ $upiVpa }}</code>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1.5 ml-1" onclick="navigator.clipboard.writeText('{{ $upiVpa }}'); alert('UPI VPA copied to clipboard!');" title="Copy UPI VPA">
                                        <i class="icon-copy3 font-size-xs"></i> Copy
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold font-size-sm">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-control" required style="border-radius: 8px;">
                                    <option value="upi">UPI / QR Code</option>
                                    <option value="bank_transfer">Direct Bank Transfer / NEFT / IMPS</option>
                                    <option value="card">Debit / Credit Card</option>
                                    <option value="netbanking">Net Banking</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold font-size-sm">Bank UTR / Transaction Reference <span class="text-danger">*</span></label>
                                <input type="text" name="transaction_ref" class="form-control" required minlength="6" maxlength="100" placeholder="e.g. UTR1234567890 (min 6 chars)" style="border-radius: 8px;">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary font-weight-bold" style="background: #10223D;">
                                Confirm Settlement &amp; Record Receipt
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

{{-- MODAL FOR CURRENT MONTH INVOICE SETTLEMENT --}}
@if($accrual['invoice'] && $accrual['invoice']->status !== 'paid')
    <div class="modal fade" id="settleCommissionModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 14px;">
                <form method="POST" action="{{ route('owner.offline_commission.settle', $accrual['invoice']->id) }}">
                    @csrf
                    <div class="modal-header bg-light">
                        <h5 class="modal-title font-weight-bold" style="color: #10223D;">
                            Settle 1% Platform Bill for {{ $month }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 mb-3" style="background: #FAF6F0; border-radius: 10px;">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted font-size-sm">Invoice Number:</span>
                                <span class="font-weight-bold">{{ $accrual['invoice']->invoice_number }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted font-size-sm">Offline Collected by Bursar:</span>
                                <span class="font-weight-bold">₹{{ number_format($accrual['offline_collected'], 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted font-size-sm">1% Software Owner Commission:</span>
                                <span class="font-weight-bold text-danger font-size-lg">₹{{ number_format($accrual['commission_due'], 2) }}</span>
                            </div>
                        </div>

                        {{-- Dynamic Instant UPI QR Settlement Box --}}
                        <div class="p-3 mb-3 text-center border rounded" style="background: #FFFFFF; border-radius: 12px; border-color: #ECE4D8 !important;">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <span class="badge px-2 py-0.5 font-size-xs font-weight-bold" style="background: rgba(18, 140, 126, 0.15); color: #128C7E;">
                                    <i class="icon-qrcode mr-1"></i> Instant Scan &amp; Pay via UPI
                                </span>
                            </div>
                            @php
                                $upiAmount = number_format($accrual['commission_due'], 2, '.', '');
                                $invNo = $accrual['invoice'] ? $accrual['invoice']->invoice_number : 'INV-' . str_replace('-', '', $month);
                                $upiString = "upi://pay?pa={$upiVpa}&pn=Lumora+Platform&am={$upiAmount}&cu=INR&tn=Invoice-{$invNo}";
                                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=" . urlencode($upiString);
                            @endphp
                            <div class="my-2 d-inline-block p-2 bg-white border rounded shadow-sm" style="border-radius: 8px;">
                                <img src="{{ $qrUrl }}" alt="UPI QR Code" style="width: 140px; height: 140px; display: block;" onerror="this.onerror=null;this.src='https://chart.googleapis.com/chart?chs=160x160&cht=qr&chl=' + encodeURIComponent('{{ $upiString }}');">
                            </div>
                            <div class="font-size-xs text-muted mt-1">
                                Scan with <strong>Google Pay</strong>, <strong>PhonePe</strong>, <strong>Paytm</strong>, or <strong>BHIM</strong>
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-center gap-2">
                                <span class="font-weight-semibold font-size-xs text-dark">UPI VPA:</span>
                                <code class="font-weight-bold text-primary font-size-xs px-2 py-0.5 bg-light rounded">{{ $upiVpa }}</code>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1.5 ml-1" onclick="navigator.clipboard.writeText('{{ $upiVpa }}'); alert('UPI VPA copied to clipboard!');" title="Copy UPI VPA">
                                    <i class="icon-copy3 font-size-xs"></i> Copy
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold font-size-sm">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-control" required style="border-radius: 8px;">
                                <option value="upi">UPI / QR Code</option>
                                <option value="bank_transfer">Direct Bank Transfer / NEFT / IMPS</option>
                                <option value="card">Debit / Credit Card</option>
                                <option value="netbanking">Net Banking</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold font-size-sm">Bank UTR / Transaction Reference <span class="text-danger">*</span></label>
                            <input type="text" name="transaction_ref" class="form-control" required minlength="6" maxlength="100" placeholder="e.g. UTR876543210 (min 6 chars)" style="border-radius: 8px;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary font-weight-bold" style="background: #10223D;">
                            Confirm Settlement &amp; Record Receipt
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@endsection
