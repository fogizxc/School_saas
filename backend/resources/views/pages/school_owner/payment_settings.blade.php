@extends('layouts.master')
@section('page_title', 'Institutional Bank Account & Payouts')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i> Error:</span> Please check the fields below.
            <ul class="mb-0 mt-1 pl-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Direct Fee Settlement & Banking Credentials
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-office mr-1"></i> {{ $school->name }}
                </span>
                Institutional Payout Automation &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Direct Settlement Guaranteed</span>
            </p>
        </div>
        <div>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Executive Cockpit
            </a>
        </div>
    </div>

    <!-- Settlement Architecture Banner -->
    <div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #10223D 0%, #1A365D 100%); border-radius: 16px; color: #FFFFFF;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 16px;">
                <div style="max-width: 750px;">
                    <div class="d-inline-flex align-items-center px-3 py-1 mb-2 rounded-pill" style="background: rgba(197, 168, 128, 0.2); border: 1px solid rgba(197, 168, 128, 0.4); color: #E8D7B8; font-size: 12px; font-weight: 700;">
                        <i class="icon-lock2 mr-1"></i> INSTITUTIONAL ACCOUNT ISOLATION
                    </div>
                    <h3 class="mb-2" style="font-size: 20px; font-weight: 800; color: #FFFFFF;">
                        99% Online Fee Revenue Settled Directly to {{ $school->name }}
                    </h3>
                    <p class="mb-0 text-white-50" style="font-size: 13.5px; line-height: 1.6;">
                        All fees paid online by parents for <strong>{{ $school->name }}</strong> are routed directly into your registered bank account below. 
                        <strong>Payment gateway processing fees (2% + GST) are deducted directly from this settlement account.</strong>
                        The platform takes a fixed 1% commission, and your remaining revenue is deposited directly into your bank without inter-school pooling.
                    </p>
                </div>
                <div class="text-right d-none d-md-block">
                    <div class="p-3 rounded-lg" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); min-width: 190px;">
                        <span class="d-block text-uppercase" style="font-size: 11px; letter-spacing: 1px; color: #C5A880; font-weight: 700;">Payout Status</span>
                        <span class="h5 mb-0 font-weight-bold d-block text-white mt-1">
                            @if(!empty($school->razorpay_account_id))
                                <span class="badge badge-success px-2 py-1" style="font-size: 12px;"><i class="icon-checkmark mr-1"></i> Linked &amp; Active</span>
                            @else
                                <span class="badge badge-warning px-2 py-1" style="font-size: 12px;"><i class="icon-warning mr-1"></i> Setup Required</span>
                            @endif
                        </span>
                        <small class="text-white-50 d-block mt-1">
                            {{ $school->razorpay_account_id ?: 'Account ID pending' }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                    <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                        <i class="icon-cash mr-2" style="color: #4E0D1B;"></i> Bank Settlement &amp; Razorpay Linked Account
                    </h5>
                    <small class="text-muted">Entered and managed exclusively by the School Owner.</small>
                </div>
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('owner.payment_settings.update') }}">
                        @csrf

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Legal Bank Account Holder Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_account_name" class="form-control" value="{{ old('bank_account_name', $school->bank_account_name) }}" required placeholder="e.g. Greenwood Educational Trust" style="border-radius: 10px;">
                            <small class="form-text text-muted">Legal registered entity name corresponding exactly with your bank passbook / statement.</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Bank Name <span class="text-danger">*</span></label>
                                <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $school->bank_name) }}" required placeholder="e.g. HDFC Bank, ICICI Bank, SBI" style="border-radius: 10px;">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">IFSC Code <span class="text-danger">*</span></label>
                                <input type="text" name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code', $school->bank_ifsc_code) }}" required placeholder="HDFC0001234" style="border-radius: 10px; font-family: monospace; text-transform: uppercase;">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Bank Account Number <span class="text-danger">*</span></label>
                            <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $school->bank_account_number) }}" required placeholder="50100492817281" style="border-radius: 10px; font-family: monospace;">
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">
                                Razorpay Linked Account ID <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="icon-vcard text-muted"></i></span>
                                </div>
                                <input type="text" name="razorpay_account_id" class="form-control" value="{{ old('razorpay_account_id', $school->razorpay_account_id) }}" required placeholder="acc_xxxxxxxxxxxxxx" style="border-radius: 0 10px 10px 0; font-family: monospace;">
                            </div>
                            <small class="form-text text-muted">
                                Provided by the platform administrator or your Razorpay Route onboarding verification. All 99% student fee settlements for <strong>{{ $school->name }}</strong> are dispatched to this ID.
                            </small>
                        </div>

                        <div class="p-3 rounded-lg mb-4" style="background: #F8F9FA; border: 1.5px solid #E9ECEF; font-size: 12.5px; color: #495057;">
                            <div class="d-flex align-items-center mb-1">
                                <i class="icon-shield-check text-success mr-2" style="font-size: 16px;"></i>
                                <strong style="color: #10223D;">Strict Multi-Tenant Protection</strong>
                            </div>
                            These banking credentials are cryptographically and relationally locked to <strong>{{ $school->name }} (ID #{{ $school->id }})</strong>. No other institution, accountant, or third party can view or redirect your settlements.
                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2 shadow-sm" style="border-radius: 10px; font-size: 14px; background: #10223D; color: #FFFFFF;">
                                <i class="icon-checkmark-circle mr-1 text-warning"></i> Save Settlement &amp; Banking Credentials
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

</div>
@endsection
