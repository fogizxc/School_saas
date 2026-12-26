@extends('layouts.master')
@section('page_title', 'Secure Online Fee Payment')
@section('content')

<style>
:root {
    --lumora-navy: #14243A;
    --lumora-cream: #F5F0E6;
    --lumora-burgundy: #762E42;
    --lumora-grey: #D8DCE2;
    --lumora-gold: #C5A059;
}

.checkout-card {
    border-radius: 16px;
    border: 1px solid var(--lumora-grey);
    box-shadow: 0 10px 30px rgba(20, 36, 58, 0.08);
    overflow: hidden;
    background: #ffffff;
}
.checkout-header {
    background: var(--lumora-navy);
    color: #ffffff;
    padding: 30px;
    border-bottom: 4px solid var(--lumora-gold);
}
.split-box {
    background: var(--lumora-cream);
    border: 1px solid var(--lumora-grey);
    border-radius: 12px;
    padding: 16px;
}
.gateway-radio {
    border: 2px solid #E2E8F0;
    border-radius: 12px;
    padding: 16px;
    cursor: pointer;
    transition: all 0.2s ease;
}
.gateway-radio:hover, .gateway-radio.selected {
    border-color: var(--lumora-burgundy);
    background: rgba(118, 46, 66, 0.03);
}
</style>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <div class="checkout-card mb-4">
            {{-- Header --}}
            <div class="checkout-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge text-uppercase mb-2 px-2 py-1" style="background: rgba(255, 255, 255, 0.15); color: var(--lumora-gold); font-size: 11px;">
                            Secure Gateway Checkout
                        </span>
                        <h3 class="font-weight-bold mb-1 text-white">{{ Qs::getSetting('system_name') }}</h3>
                        <p class="mb-0 text-white-50 font-size-sm">Online fee collection & instant verified receipt generation</p>
                    </div>
                    <div class="text-right">
                        <span class="font-size-xs text-white-50 text-uppercase d-block">Payable Amount</span>
                        <h2 class="font-weight-bold text-white mb-0">₹{{ number_format($amount, 2) }}</h2>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                {{-- Student & Fee Info --}}
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <small class="text-muted text-uppercase font-weight-bold font-size-xs d-block mb-1">Student Details</small>
                        <h6 class="font-weight-bold mb-0 text-dark">{{ $pr->student->name ?? 'Student' }}</h6>
                        <span class="text-muted font-size-sm">Class: <strong>{{ $pr->student->student_record->my_class->name ?? '-' }}</strong> &bull; Adm: <strong>{{ $pr->student->student_record->adm_no ?? '-' }}</strong></span>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted text-uppercase font-weight-bold font-size-xs d-block mb-1">Fee Schedule</small>
                        <h6 class="font-weight-bold mb-0 text-dark">{{ $pr->payment->title }}</h6>
                        <span class="text-muted font-size-sm">Order ID: <code>{{ $order->order_id }}</code></span>
                    </div>
                </div>

                {{-- Fee Breakdown & 1% Lumora Split Transparency --}}
                <div class="split-box mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-size-sm text-muted">Tuition / Base Schedule Fee:</span>
                        <span class="font-weight-semibold">₹{{ number_format($amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-size-sm text-muted">
                            <i class="icon-info22 font-size-xs text-primary mr-1"></i> Proposed 1% Lumora Platform Fee:
                        </span>
                        <span class="font-weight-semibold text-primary">₹{{ number_format($order->platform_fee, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-size-sm text-muted">Direct School Account Settlement (99%):</span>
                        <span class="font-weight-semibold text-success">₹{{ number_format($order->school_amount, 2) }}</span>
                    </div>
                    <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-center">
                        <span class="font-weight-bold" style="color: var(--lumora-navy);">Total Chargeable:</span>
                        <span class="font-weight-bold font-size-lg" style="color: var(--lumora-burgundy);">₹{{ number_format($amount, 2) }}</span>
                    </div>
                </div>

                {{-- Gateway Method Options --}}
                <div class="mb-4">
                    <label class="font-weight-bold text-dark mb-2">Select Payment Gateway Provider:</label>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <div class="gateway-radio selected" id="opt-razorpay" onclick="selectGateway('razorpay')">
                                <div class="d-flex align-items-center">
                                    <input type="radio" name="gw_choice" id="gw_razorpay" checked class="mr-2">
                                    <div>
                                        <div class="font-weight-bold text-dark">Razorpay</div>
                                        <small class="text-muted">UPI (GPay / PhonePe), Debit / Credit Cards, NetBanking</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <div class="gateway-radio" id="opt-cashfree" onclick="selectGateway('cashfree')">
                                <div class="d-flex align-items-center">
                                    <input type="radio" name="gw_choice" id="gw_cashfree" class="mr-2">
                                    <div>
                                        <div class="font-weight-bold text-dark">Cashfree Payments</div>
                                        <small class="text-muted">Instant UPI, QR Code, EMI & Wallets</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Checkout Form: Official Razorpay Checkout JS when live/real keys are configured --}}
                <form action="{{ route('gateway.callback') }}" method="POST" id="checkoutForm">
                    @csrf
                    <input type="hidden" name="order_id" id="orderIdField" value="{{ $order->order_id }}">
                    <input type="hidden" name="gateway" id="selectedGateway" value="{{ $gateway ?? 'razorpay' }}">
                    <input type="hidden" name="payment_id" id="paymentIdField" value="">
                    <input type="hidden" name="signature" id="signatureField" value="">

                    <div class="p-3 bg-light rounded mb-4 text-center font-size-xs text-muted">
                        <i class="icon-shield-check text-success mr-1"></i>
                        @if(!empty($isRealRazorpay))
                            Official Razorpay Route Encrypted Checkout &bull; 99% Direct School Bank Settlement &bull; Instant Receipt
                        @else
                            Sandbox Verification Mode Active &bull; Configure Master Razorpay Keys to Launch Live Checkout
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary font-weight-semibold">
                            &larr; Cancel
                        </a>
                        @if(!empty($isRealRazorpay))
                            <button type="button" id="razorpayPayBtn" onclick="launchRazorpayCheckout()" class="btn btn-lg font-weight-bold text-white px-4" style="background-color: var(--lumora-burgundy); border-radius: 8px;">
                                <i class="icon-lock2 mr-2"></i> Pay ₹{{ number_format($amount, 2) }} Securely
                            </button>
                        @elseif(!empty($allowSimulatedFallback))
                            <button type="button" onclick="submitSandboxCheckout()" class="btn btn-lg font-weight-bold text-white px-4" style="background-color: var(--lumora-burgundy); border-radius: 8px;">
                                <i class="icon-lock2 mr-2"></i> Complete Sandbox Payment ₹{{ number_format($amount, 2) }}
                            </button>
                        @else
                            <div class="alert alert-danger mb-0 py-2 px-3 font-size-xs">
                                Online checkout is temporarily unavailable: Master payment gateway keys are not configured.
                            </div>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if(!empty($isRealRazorpay))
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
<script>
function selectGateway(gw) {
    document.getElementById('selectedGateway').value = gw;
    document.getElementById('opt-razorpay').classList.remove('selected');
    document.getElementById('opt-cashfree').classList.remove('selected');

    if (gw === 'razorpay') {
        document.getElementById('opt-razorpay').classList.add('selected');
        document.getElementById('gw_razorpay').checked = true;
    } else {
        document.getElementById('opt-cashfree').classList.add('selected');
        document.getElementById('gw_cashfree').checked = true;
    }
}

function launchRazorpayCheckout() {
    if (typeof Razorpay === 'undefined') {
        alert('Razorpay Checkout SDK could not load. Please check your internet connection and retry.');
        return;
    }
    var options = {
        key: @json($masterKeyId ?? ''),
        amount: {{ (int) round((float) $amount * 100) }},
        currency: @json($order->currency ?? 'INR'),
        name: @json($pr->student->school->name ?? Qs::getSetting('system_name')),
        description: @json($pr->payment->title ?? 'Institutional Fee Payment'),
        order_id: @json($order->order_id),
        prefill: {
            name: @json($pr->student->name ?? Auth::user()?->name ?? ''),
            email: @json(Auth::user()?->email ?? $pr->student->email ?? ''),
            contact: @json(Auth::user()?->phone ?? $pr->student->phone ?? '')
        },
        theme: { color: '#762E42' },
        handler: function (response) {
            document.getElementById('orderIdField').value = response.razorpay_order_id || @json($order->order_id);
            document.getElementById('paymentIdField').value = response.razorpay_payment_id;
            document.getElementById('signatureField').value = response.razorpay_signature;
            document.getElementById('selectedGateway').value = 'razorpay';
            document.getElementById('checkoutForm').submit();
        }
    };
    var rzp = new Razorpay(options);
    rzp.on('payment.failed', function (response) {
        alert('Payment failed: ' + (response.error && response.error.description ? response.error.description : 'Transaction declined.'));
    });
    rzp.open();
}

function submitSandboxCheckout() {
    document.getElementById('selectedGateway').value = 'mock';
    document.getElementById('paymentIdField').value = 'pay_sandbox_' + Date.now();
    document.getElementById('signatureField').value = 'mock_valid_signature';
    document.getElementById('checkoutForm').submit();
}
</script>

@endsection
