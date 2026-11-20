@extends('layouts.master')
@section('page_title', 'Bursar Platform Commission Settlement Desk')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFEBEE; border-color: #F44336; color: #B71C1C; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> Alert:</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Bursar Platform Commission Desk
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Monthly 1.00% Software Owner Offline Billing Settlement &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Cycle: {{ $month }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="GET" action="{{ route('accountant.platform_commission') }}" class="d-flex align-items-center" style="margin: 0;">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 600;">
            </form>
            <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-meter-fast mr-1"></i> Bursar Cockpit
            </a>
        </div>
    </div>

    <!-- Official Bursary Mandate Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Bursary Settlement Mandate: Gateway-Backed Monthly Clearance</div>
                    <div class="font-size-xs text-muted">All offline campus collections (Cash, POS, Cheque, Bank Transfer) incur a 1.00% Software Owner platform commission. As Bursar, you initiate settlement securely via the integrated payment gateway order desk.</div>
                </div>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                Platform Contract: 1.00%
            </span>
        </div>
    </div>

    <!-- METRIC CARDS -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 14px; background: #FFFFFF;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-size-xs font-weight-bold text-uppercase">Offline Collected</span>
                        <div class="rounded-circle p-2" style="background: #FAF6F0; color: #4E0D1B;">
                            <i class="icon-cash3 font-size-sm"></i>
                        </div>
                    </div>
                    <h3 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 22px;">
                        ₹{{ number_format($accruals['offline_collected'], 2) }}
                    </h3>
                    <div class="font-size-xs text-muted mt-1">
                        {{ $accruals['receipts_count'] }} offline receipts in {{ $month }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 14px; background: #FFFFFF;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-size-xs font-weight-bold text-uppercase">1% Platform Fee</span>
                        <div class="rounded-circle p-2" style="background: #FFF3E0; color: #E65100;">
                            <i class="icon-percent font-size-sm"></i>
                        </div>
                    </div>
                    <h3 class="mb-0 font-weight-bold text-danger" style="font-size: 22px;">
                        ₹{{ number_format($accruals['commission_total'], 2) }}
                    </h3>
                    <div class="font-size-xs text-muted mt-1">
                        Contractual rate: {{ number_format($accruals['commission_rate'], 2) }}%
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 14px; background: #FFFFFF;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-size-xs font-weight-bold text-uppercase">Outstanding Due</span>
                        <div class="rounded-circle p-2" style="background: #FFEBEE; color: #C62828;">
                            <i class="icon-hour-glass2 font-size-sm"></i>
                        </div>
                    </div>
                    <h3 class="mb-0 font-weight-bold text-danger" style="font-size: 22px;">
                        ₹{{ number_format($accruals['commission_due'], 2) }}
                    </h3>
                    <div class="font-size-xs text-muted mt-1">
                        @if($accruals['commission_due'] > 0)
                            <span class="text-danger font-weight-bold">Settlement Required</span>
                        @else
                            <span class="text-success font-weight-bold">All Settled</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 14px; background: #FFFFFF;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted font-size-xs font-weight-bold text-uppercase">Settled to Date</span>
                        <div class="rounded-circle p-2" style="background: #E8F5E9; color: #2E7D32;">
                            <i class="icon-checkmark-circle font-size-sm"></i>
                        </div>
                    </div>
                    <h3 class="mb-0 font-weight-bold text-success" style="font-size: 22px;">
                        ₹{{ number_format($accruals['commission_paid'], 2) }}
                    </h3>
                    <div class="font-size-xs text-muted mt-1">
                        Transferred to Software Owner
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CURRENT MONTH INVOICE ACTION PANEL --}}
    @if($accruals['invoice'])
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px; background: #FFFFFF; border-left: 5px solid {{ $accruals['invoice']->status === 'paid' ? '#4CAF50' : '#10223D' }} !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                    <div>
                        <div class="d-flex align-items-center mb-1">
                            <h4 class="font-weight-bold mb-0 mr-2" style="color: #10223D;">
                                Monthly Commission Invoice #{{ $accruals['invoice']->invoice_number }}
                            </h4>
                            @if($accruals['invoice']->status === 'paid')
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold">
                                    <i class="icon-checkmark2 mr-1"></i> PAID
                                </span>
                            @elseif($accruals['invoice']->status === 'payment_initiated')
                                <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold">
                                    <i class="icon-spinner2 spinner mr-1"></i> PAYMENT INITIATED
                                </span>
                            @else
                                <span class="badge badge-danger px-2 py-1 font-size-xs font-weight-bold">
                                    PENDING BURSARY PAYMENT
                                </span>
                            @endif
                        </div>
                        <p class="text-muted font-size-sm mb-0">
                            Billing Period: {{ $accruals['invoice']->billing_period_start->format('d M Y') }} &mdash; {{ $accruals['invoice']->billing_period_end->format('d M Y') }} &bull;
                            Amount: <strong class="text-dark">₹{{ number_format($accruals['invoice']->amount, 2) }}</strong>
                            @if($accruals['invoice']->paid_at)
                                &bull; Settled On: <strong>{{ $accruals['invoice']->paid_at->format('d M Y H:i') }}</strong> via {{ strtoupper($accruals['invoice']->payment_method ?? 'GATEWAY') }} (Ref: <code>{{ $accruals['invoice']->transaction_ref }}</code>)
                            @endif
                        </p>
                    </div>

                    <div>
                        @if($accruals['invoice']->status !== 'paid' && $accruals['commission_due'] > 0)
                            <button type="button" class="btn font-weight-bold px-4 py-2 shadow-sm text-white" onclick="initiateGatewayPayment({{ $accruals['invoice']->id }})" style="background: #10223D; border-radius: 10px;">
                                <i class="icon-credit-card mr-1 text-warning"></i> Pay Commission via Gateway
                            </button>
                        @elseif($accruals['invoice']->status === 'paid')
                            <div class="text-success font-weight-bold font-size-sm">
                                <i class="icon-checkmark-circle mr-1"></i> Fully Settled &amp; Reconciled
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- LEDGER TABS: ACCRUAL DETAILS & HISTORICAL INVOICES --}}
    <div class="card shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
        <div class="card-header bg-transparent border-bottom p-0">
            <ul class="nav nav-tabs nav-tabs-bottom mb-0 px-3" style="border-bottom: none;">
                <li class="nav-item">
                    <a href="#tab-accruals" class="nav-link active font-weight-bold py-3" data-toggle="tab" style="color: #10223D; font-size: 13.5px;">
                        <i class="icon-list mr-1"></i> Current Month Receipt Accruals ({{ $accruals['receipts_count'] }})
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#tab-invoices" class="nav-link font-weight-bold py-3" data-toggle="tab" style="color: #10223D; font-size: 13.5px;">
                        <i class="icon-history mr-1"></i> Historical Platform Invoices &amp; Gateway Settlements
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content card-body p-0">
            {{-- TAB 1: CURRENT MONTH RECEIPT ACCRUALS --}}
            <div class="tab-pane fade show active" id="tab-accruals">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead style="background: #FAF6F0; color: #10223D;">
                            <tr>
                                <th class="font-weight-bold py-3">Receipt #</th>
                                <th class="font-weight-bold py-3">Date</th>
                                <th class="font-weight-bold py-3">Offline Amount</th>
                                <th class="font-weight-bold py-3">Commission (1%)</th>
                                <th class="font-weight-bold py-3">Status</th>
                                <th class="font-weight-bold py-3 text-right">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($accruals['items'] as $item)
                                <tr>
                                    <td class="font-weight-semibold">
                                        <code>{{ $item->receipt_no }}</code>
                                    </td>
                                    <td>{{ $item->created_at ? $item->created_at->format('d M Y H:i') : '&mdash;' }}</td>
                                    <td class="font-weight-bold text-dark">₹{{ number_format($item->offline_amount, 2) }}</td>
                                    <td class="font-weight-bold text-danger">₹{{ number_format($item->commission_amount, 2) }}</td>
                                    <td>
                                        @if($item->status === 'paid')
                                            <span class="badge badge-success font-size-xs">PAID</span>
                                        @elseif($item->status === 'invoiced')
                                            <span class="badge badge-warning font-size-xs">INVOICED</span>
                                        @else
                                            <span class="badge badge-danger font-size-xs">ACCRUED</span>
                                        @endif
                                    </td>
                                    <td class="text-right text-muted font-size-xs">{{ $item->notes }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="icon-info22 mr-1"></i> No offline collections recorded for {{ $month }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 2: HISTORICAL INVOICES --}}
            <div class="tab-pane fade" id="tab-invoices">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead style="background: #FAF6F0; color: #10223D;">
                            <tr>
                                <th class="font-weight-bold py-3">Invoice #</th>
                                <th class="font-weight-bold py-3">Billing Cycle</th>
                                <th class="font-weight-bold py-3">Offline Collected</th>
                                <th class="font-weight-bold py-3">1% Commission</th>
                                <th class="font-weight-bold py-3">Status</th>
                                <th class="font-weight-bold py-3">Settlement Ref</th>
                                <th class="font-weight-bold py-3 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historicalInvoices as $inv)
                                <tr>
                                    <td class="font-weight-semibold">
                                        <code>{{ $inv->invoice_number }}</code>
                                    </td>
                                    <td>{{ $inv->billing_period_start ? $inv->billing_period_start->format('M Y') : '&mdash;' }}</td>
                                    <td>₹{{ number_format($inv->offline_fee_collected ?? 0, 2) }}</td>
                                    <td class="font-weight-bold text-danger">₹{{ number_format($inv->amount, 2) }}</td>
                                    <td>
                                        @if($inv->status === 'paid')
                                            <span class="badge badge-success font-size-xs">PAID</span>
                                        @else
                                            <span class="badge badge-danger font-size-xs">UNSETTLED</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($inv->paid_at)
                                            <span class="font-size-xs text-muted">{{ $inv->transaction_ref }} ({{ $inv->paid_at->format('d M Y') }})</span>
                                        @else
                                            <span class="text-muted font-size-xs">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($inv->status !== 'paid')
                                            <button type="button" class="btn btn-sm font-weight-bold px-3 py-1 text-white" onclick="initiateGatewayPayment({{ $inv->id }})" style="background: #10223D; border-radius: 8px;">
                                                Pay
                                            </button>
                                        @else
                                            <span class="text-success font-weight-bold font-size-xs"><i class="icon-checkmark2"></i> Settled</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No historical platform invoices recorded.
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

{{-- Hidden Form for Gateway Reconciliation Callback --}}
<form id="reconcileForm" method="POST" action="{{ route('accountant.platform_commission.reconcile') }}" style="display: none;">
    @csrf
    <input type="hidden" name="order_id" id="reconcileOrderId">
    <input type="hidden" name="payment_id" id="reconcilePaymentId">
    <input type="hidden" name="signature" id="reconcileSignature">
</form>

<script>
function initiateGatewayPayment(invoiceId) {
    fetch('{{ url("accountant/platform-commission") }}/' + invoiceId + '/initiate', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            alert(data.message || 'Error generating gateway payment order.');
            return;
        }

        // Razorpay Checkout Handler (simulated or live gateway)
        if (typeof Razorpay !== 'undefined') {
            var options = {
                "key": data.razorpay_key,
                "amount": data.amount_paise,
                "currency": data.currency,
                "name": "Lumora Platform Commission",
                "description": "Settlement for Invoice #" + data.invoice_num,
                "order_id": data.order_id,
                "handler": function (response) {
                    document.getElementById('reconcileOrderId').value = response.razorpay_order_id || data.order_id;
                    document.getElementById('reconcilePaymentId').value = response.razorpay_payment_id;
                    document.getElementById('reconcileSignature').value = response.razorpay_signature || 'verified';
                    document.getElementById('reconcileForm').submit();
                },
                "theme": { "color": "#10223D" }
            };
            var rzp = new Razorpay(options);
            rzp.open();
        } else {
            // Test / Demo Environment Direct Confirmation Modal
            if (confirm("Proceed to settle Invoice #" + data.invoice_num + " for ₹" + data.amount + " via Platform Gateway?")) {
                document.getElementById('reconcileOrderId').value = data.order_id;
                document.getElementById('reconcilePaymentId').value = 'pay_gateway_' + Math.random().toString(36).substr(2, 9);
                document.getElementById('reconcileSignature').value = 'sig_mock_verified';
                document.getElementById('reconcileForm').submit();
            }
        }
    })
    .catch(err => {
        console.error(err);
        alert('Gateway communication failure. Please check your network connection.');
    });
}
</script>
@endsection
