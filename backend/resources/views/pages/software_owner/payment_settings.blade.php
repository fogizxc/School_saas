@extends('layouts.master')
@section('page_title', 'Master Payment Gateway & Co-Founder Split Engine')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Updated:</span> {{ session('flash_success') }}
        </div>
    @endif

    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i> Gateway Verification Failed:</span> {{ session('flash_danger') }}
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
                Master Payment Gateway & Commission Engine
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-shield-check mr-1"></i> Razorpay Route Integration
                </span>
                Global SaaS Marketplace Revenue Automation &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Fixed Platform Rules</span>
            </p>
        </div>
        <div>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Command Centre
            </a>
        </div>
    </div>

    <!-- Master Architecture Banner -->
    <div class="card mb-4 border-0 shadow-sm" style="background: #10223D; border-radius: 16px; color: #FFFFFF;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 16px;">
                <div style="max-width: 750px;">
                    <div class="d-inline-flex align-items-center px-3 py-1 mb-2 rounded-pill" style="background: rgba(197, 168, 128, 0.2); border: 1px solid rgba(197, 168, 128, 0.4); color: #E8D7B8; font-size: 12px; font-weight: 700;">
                        <i class="icon-split mr-1"></i> AUTOMATED REVENUE SPLIT RULES
                    </div>
                    <h3 class="mb-2" style="font-size: 20px; font-weight: 800; color: #FFFFFF;">
                        1% Platform Commission &bull; 99% Direct School Settlement
                    </h3>
                    <p class="mb-0 text-white-50" style="font-size: 13.5px; line-height: 1.6;">
                        When a parent pays school fees online, <strong>99%</strong> is transferred automatically to that specific school's verified Razorpay Linked Account. 
                        <strong>The payment gateway processing fee (e.g. 2% + GST) is deducted exclusively from the school's amount.</strong> 
                        Your <strong>1% platform fee</strong> is protected and credited without gateway fee deductions.
                    </p>
                </div>
                <div class="text-right d-none d-md-block">
                    <div class="p-3 rounded-lg" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); min-width: 200px;">
                        <span class="d-block text-uppercase" style="font-size: 11px; letter-spacing: 1px; color: #C5A880; font-weight: 700;">Current Split Status</span>
                        <span class="h4 mb-0 font-weight-bold d-block text-white mt-1">
                            @if(!empty($config['has_cofounder']) && !empty($config['cofounder_razorpay_account_id']))
                                0.5% / 0.5%
                            @else
                                1.0% Full
                            @endif
                        </span>
                        <small class="text-white-50 d-block mt-1">
                            @if(!empty($config['has_cofounder']) && !empty($config['cofounder_razorpay_account_id']))
                                Software Owner + Co-Founder
                            @else
                                Software Owner Solo
                            @endif
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('software_owner.payment_gateway.update') }}" class="mb-5">
        @csrf

        <div class="row">
            {{-- Column 1: Master Razorpay Credentials --}}
            <div class="col-lg-6 mb-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                    <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                        <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            <i class="icon-key mr-2" style="color: #4E0D1B;"></i> Master Razorpay Credentials
                        </h5>
                        <small class="text-muted">Master platform API keys managing the overall marketplace.</small>
                    </div>
                    <div class="card-body p-4">

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Razorpay Master Key ID <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="icon-vcard text-muted"></i></span>
                                </div>
                                <input type="text" name="razorpay_key_id" class="form-control" value="{{ old('razorpay_key_id', $config['key_id']) }}" required placeholder="rzp_live_xxxxxxxxxxxx" style="border-radius: 0 10px 10px 0;">
                            </div>
                            <small class="form-text text-muted">Obtained from Razorpay Dashboard &rarr; Settings &rarr; API Keys.</small>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Razorpay Master Key Secret <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="icon-lock2 text-muted"></i></span>
                                </div>
                                <input type="password" name="razorpay_key_secret" value="" {{ empty($config['key_secret']) ? 'required' : '' }} placeholder="{{ !empty($config['key_secret']) ? 'Saved encrypted (leave blank to keep existing)' : 'Enter Key Secret' }}" autocomplete="new-password" class="form-control" style="border-radius: 0 10px 10px 0;">
                            </div>
                            <small class="form-text text-muted">Stored encrypted and verified against Razorpay API upon saving.</small>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Webhook Secret</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="icon-transmission text-muted"></i></span>
                                </div>
                                <input type="password" name="razorpay_webhook_secret" value="" placeholder="{{ !empty($config['webhook_secret']) ? 'Saved encrypted (leave blank to keep existing)' : 'whsec_xxxxxxxxxxxx' }}" autocomplete="new-password" class="form-control" style="border-radius: 0 10px 10px 0;">
                            </div>
                            <small class="form-text text-muted">Validates incoming <code>payment.captured</code> and <code>transfer.processed</code> webhooks.</small>
                        </div>

                        <div class="p-3 rounded-lg mt-3" style="background: #F8F9FA; border: 1px solid #E9ECEF; font-size: 12.5px; color: #495057;">
                            <i class="icon-info22 mr-1 text-primary"></i> <strong>Webhook Endpoint URL:</strong><br>
                            <code>{{ url('/api/v1/payments/webhook/razorpay') }}</code><br>
                            <small class="text-muted">Also supported: <code>{{ url('/payments/webhook/razorpay') }}</code></small>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Column 2: Co-Founder Split Configuration --}}
            <div class="col-lg-6 mb-4">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                    <div class="card-header bg-transparent py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1.5px solid #F0ECE4;">
                        <div>
                            <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                                <i class="icon-users4 mr-2" style="color: #C5A880;"></i> Co-Founder Platform Commission Split
                            </h5>
                            <small class="text-muted">Divide the 1% platform fee 50/50 (0.50% & 0.50%).</small>
                        </div>
                    </div>
                    <div class="card-body p-4">

                        <div class="custom-control custom-switch mb-3 p-2 rounded" style="background: #FAF6F0; border: 1px solid rgba(197,168,128,0.3);">
                            <input type="checkbox" class="custom-control-input" id="hasCofounderSwitch" name="has_cofounder" value="1" {{ old('has_cofounder', $config['has_cofounder']) ? 'checked' : '' }} onchange="toggleCofounderFields(this.checked)">
                            <label class="custom-control-label font-weight-bold" for="hasCofounderSwitch" style="color: #10223D; font-size: 13.5px; cursor: pointer;">
                                Enable Co-Founder Split (0.50% / 0.50%)
                            </label>
                        </div>

                        <div id="cofounderFields" style="{{ old('has_cofounder', $config['has_cofounder']) ? '' : 'display: none;' }}">
                            <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 12px; border-radius: 8px;">
                                <i class="icon-info22 mr-1"></i> When enabled, the 1% platform fee is automatically split: <strong>0.50%</strong> to Software Owner, and <strong>0.50%</strong> transferred to the Co-Founder account below.
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Co-Founder Legal Name <span class="text-danger">*</span></label>
                                <input type="text" name="cofounder_name" class="form-control" value="{{ old('cofounder_name', $config['cofounder_name']) }}" placeholder="e.g. Jane Doe" style="border-radius: 10px;">
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Co-Founder Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="cofounder_email" class="form-control" value="{{ old('cofounder_email', $config['cofounder_email']) }}" placeholder="jane.doe@example.com" style="border-radius: 10px;">
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Co-Founder Contact Phone</label>
                                <input type="text" name="cofounder_phone" class="form-control" value="{{ old('cofounder_phone', $config['cofounder_phone']) }}" placeholder="+91 98765 00000" style="border-radius: 10px;">
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Co-Founder Razorpay Linked Account ID <span class="text-danger">*</span></label>
                                <input type="text" name="cofounder_razorpay_account_id" class="form-control" value="{{ old('cofounder_razorpay_account_id', $config['cofounder_razorpay_account_id']) }}" placeholder="acc_xxxxxxxxxxxxxx" style="border-radius: 10px; font-family: monospace;">
                                <small class="form-text text-muted">The unique Linked Account ID created in Razorpay Route for the co-founder.</small>
                            </div>
                        </div>

                        <div id="soloOwnerNotice" style="{{ old('has_cofounder', $config['has_cofounder']) ? 'display: none;' : '' }}">
                            <div class="p-3 rounded-lg text-center my-3" style="background: #F8F9FA; border: 1.5px dashed #D5AF62;">
                                <i class="icon-user-check text-warning" style="font-size: 32px;"></i>
                                <h6 class="font-weight-bold mt-2 mb-1" style="color: #10223D;">Solo Software Owner Mode Active</h6>
                                <p class="text-muted mb-0" style="font-size: 12.5px;">
                                    Full <strong>1.0% platform fee</strong> will be credited directly to your primary Razorpay account without any co-founder split.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <div class="text-right mt-3">
            <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2 shadow-sm" style="border-radius: 10px; font-size: 14px; background: #10223D; color: #FFFFFF;">
                <i class="icon-checkmark-circle mr-1 text-warning"></i> Save Master Gateway & Split Configuration
            </button>
        </div>

    </form>

</div>

<script>
function toggleCofounderFields(isChecked) {
    const fields = document.getElementById('cofounderFields');
    const notice = document.getElementById('soloOwnerNotice');
    if (isChecked) {
        fields.style.display = 'block';
        notice.style.display = 'none';
    } else {
        fields.style.display = 'none';
        notice.style.display = 'block';
    }
}
</script>
@endsection
