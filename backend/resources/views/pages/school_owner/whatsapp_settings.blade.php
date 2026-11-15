@extends('layouts.master')
@section('page_title', 'Meta WhatsApp Cloud API & Automated Fee Dunning')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i> Error:</span> {{ session('flash_danger') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i> Validation Error:</span> Please check the fields below.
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
                Meta WhatsApp Cloud API (BYOK) &amp; Fee Dunning
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-office mr-1"></i> {{ $school->name }}
                </span>
                Automated Bursary Slips, Disciplinary Fine Receipts &bull; 
                <span class="badge badge-success ml-1" style="font-size: 11px;">Zero Cross-Tenant Leakage Guaranteed</span>
            </p>
        </div>
        <div>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Executive Cockpit
            </a>
        </div>
    </div>

    <!-- Security & Multi-Tenant Isolation Banner -->
    <div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(135deg, #075E54 0%, #128C7E 100%); border-radius: 16px; color: #FFFFFF;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 16px;">
                <div style="max-width: 750px;">
                    <div class="d-inline-flex align-items-center px-3 py-1 mb-2 rounded-pill" style="background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.3); color: #FFFFFF; font-size: 12px; font-weight: 700;">
                        <i class="icon-shield-check mr-1"></i> STRICT TENANT ISOLATION &amp; META CLOUD BYOK
                    </div>
                    <h3 class="mb-2" style="font-size: 20px; font-weight: 800; color: #FFFFFF;">
                        Dedicated Meta API Key for {{ $school->name }}
                    </h3>
                    <p class="mb-0 text-white-50" style="font-size: 13.5px; line-height: 1.6;">
                        All official fee receipts (offline bursar slips &amp; online gateway confirmations), disciplinary fine clearance slips, and 4-stage dunning notices are dispatched <strong>strictly under your institution's name and Meta credentials</strong>.
                        WhatsApp messages carry <strong>zero payment checkout links or external buttons</strong>; parents are formally directed to settle fees exclusively inside the secure Lumora Parent Application.
                    </p>
                </div>
                <div class="text-right d-none d-md-block">
                    <div class="p-3 rounded-lg" style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); min-width: 200px;">
                        <span class="d-block text-uppercase" style="font-size: 11px; letter-spacing: 1px; color: #A7F3D0; font-weight: 700;">WhatsApp Gateway</span>
                        <span class="h5 mb-0 font-weight-bold d-block text-white mt-1">
                            @if($school->isMetaWhatsAppConfigured())
                                <span class="badge badge-success px-2 py-1" style="font-size: 12px; background: #25D366; color: #000;"><i class="icon-checkmark mr-1"></i> Operational</span>
                            @else
                                <span class="badge badge-warning px-2 py-1" style="font-size: 12px;"><i class="icon-warning mr-1"></i> Setup Required</span>
                            @endif
                        </span>
                        <small class="text-white-50 d-block mt-1">
                            Phone ID: {{ $school->whatsapp_phone_number_id ?: 'Not linked' }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Settings Column -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                    <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                        <i class="icon-bubbles4 mr-2" style="color: #128C7E;"></i> Meta WhatsApp Cloud API Credentials
                    </h5>
                    <small class="text-muted">Enter credentials generated from your Meta for Developers &amp; WhatsApp Business Account.</small>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.whatsapp_settings.update') }}">
                        @csrf

                        <!-- WhatsApp Master Toggle -->
                        <div class="form-group mb-4 p-3 rounded" style="background: #F7FAFC; border: 1.5px solid #E2E8F0;">
                            <div class="custom-control custom-checkbox custom-control-lg">
                                <input type="checkbox" name="whatsapp_enabled" value="1" class="custom-control-input" id="whatsapp_enabled" {{ old('whatsapp_enabled', $school->whatsapp_enabled) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="whatsapp_enabled" style="font-size: 14px; color: #1A202C;">
                                    Enable Automated WhatsApp Slips &amp; Reminders for {{ $school->name }}
                                </label>
                                <small class="d-block text-muted mt-1">When active, parents receive real-time bills upon offline bursar settlement, online payment confirmation, and scheduled dunning reminders.</small>
                            </div>
                        </div>

                        <!-- Phone Number ID -->
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Meta WhatsApp Phone Number ID</label>
                            <input type="text" name="whatsapp_phone_number_id" class="form-control" value="{{ old('whatsapp_phone_number_id', $school->whatsapp_phone_number_id) }}" placeholder="e.g. 100987654321098" style="border-radius: 10px;">
                            <small class="form-text text-muted">Found in Meta Developer Portal &gt; WhatsApp &gt; API Setup &gt; Phone number ID.</small>
                        </div>

                        <!-- WABA ID -->
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">WhatsApp Business Account (WABA) ID</label>
                            <input type="text" name="whatsapp_waba_id" class="form-control" value="{{ old('whatsapp_waba_id', $school->whatsapp_waba_id) }}" placeholder="e.g. 200987654321098" style="border-radius: 10px;">
                            <small class="form-text text-muted">WhatsApp Business Account ID associated with your institution.</small>
                        </div>

                        <!-- Permanent Access Token -->
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">
                                Meta System User Permanent Access Token 
                                @if(!empty($school->whatsapp_access_token))
                                    <span class="badge badge-success ml-1"><i class="icon-lock2"></i> Encrypted at Rest</span>
                                @endif
                            </label>
                            <input type="password" name="whatsapp_access_token" class="form-control" placeholder="{{ !empty($school->whatsapp_access_token) ? '•••••••••••••••••••••••••••••••• (Leave blank to preserve existing token)' : 'Paste permanent system user access token (EAAG...)' }}" style="border-radius: 10px;">
                            <small class="form-text text-muted">Stored cryptographically using AES-256 encryption. Decrypted only in memory at transmission time.</small>
                        </div>

                        <!-- Sender Phone Number Display -->
                        <div class="form-group mb-4">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Registered Sender Phone Number</label>
                            <input type="text" name="whatsapp_sender_phone" class="form-control" value="{{ old('whatsapp_sender_phone', $school->whatsapp_sender_phone) }}" placeholder="e.g. +91 98765 43210" style="border-radius: 10px;">
                            <small class="form-text text-muted">The verified WhatsApp business phone number visible to parents.</small>
                        </div>

                        <hr class="my-4" style="border-color: #F0ECE4;">

                        <h6 class="font-weight-bold mb-3" style="color: #10223D;">
                            <i class="icon-alarm mr-1" style="color: #4E0D1B;"></i> Daily Late Fee Policy &amp; Rules
                        </h6>

                        <!-- Late Fine Toggle -->
                        <div class="form-group mb-3 p-3 rounded" style="background: #FFFDF9; border: 1px solid #ECE4D8;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="late_fine_enabled" value="1" class="custom-control-input" id="late_fine_enabled" {{ old('late_fine_enabled', $school->late_fine_enabled) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="late_fine_enabled" style="font-size: 13.5px; color: #10223D;">
                                    Automatically Accrue Daily Late Fine for Overdue Accounts
                                </label>
                                <small class="d-block text-muted">When enabled, the automated daily penalty engine accrues penalty for every day of delay past the fee due date.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Daily Penalty Amount (₹/day) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text font-weight-bold" style="background: #F8F9FA;">₹</span>
                                        </div>
                                        <input type="number" step="1" min="0" name="daily_late_fine" class="form-control" value="{{ old('daily_late_fine', $school->daily_late_fine ?? 100.00) }}" required style="border-radius: 0 10px 10px 0;">
                                    </div>
                                    <small class="form-text text-muted">Standard institutional rate: ₹100.00 per day.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Maximum Penalty Cap (₹)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text font-weight-bold" style="background: #F8F9FA;">₹</span>
                                        </div>
                                        <input type="number" step="1" min="0" name="max_late_fine_cap" class="form-control" value="{{ old('max_late_fine_cap', $school->max_late_fine_cap ?? 0.00) }}" placeholder="0 for no cap" style="border-radius: 0 10px 10px 0;">
                                    </div>
                                    <small class="form-text text-muted">Leave 0 for uncapped daily accumulation.</small>
                                </div>
                            </div>
                        </div>

                        <div class="text-right mt-4">
                            <button type="submit" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm" style="background: #10223D; border-color: #10223D; border-radius: 10px; font-size: 14px;">
                                <i class="icon-checkmark mr-1"></i> Save Meta Credentials &amp; Policies
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Dunning Schedule & Test Ping -->
        <div class="col-lg-5">
            <!-- 4-Stage Dunning Schedule Card -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                    <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                        <i class="icon-calendar52 mr-2" style="color: #C5A880;"></i> Automated 4-Stage Dunning Protocol
                    </h5>
                    <small class="text-muted">Strict execution timeline for pending fees.</small>
                </div>
                <div class="card-body p-4">
                    <ul class="list-unstyled mb-0" style="position: relative;">
                        <!-- Stage 1 -->
                        <li class="mb-3 d-flex align-items-start">
                            <div class="mr-3 text-center" style="min-width: 38px;">
                                <span class="badge badge-pill badge-primary p-2" style="background: #10223D; font-size: 12px;">D-0</span>
                            </div>
                            <div>
                                <strong style="color: #10223D; font-size: 13.5px;">Stage 1: Scheduled Due Date</strong>
                                <p class="mb-0 text-muted font-size-sm">Dispatched on the exact final date of fee submission. Informs parent of ₹0 late fine if settled today.</p>
                            </div>
                        </li>

                        <!-- Stage 2 -->
                        <li class="mb-3 d-flex align-items-start">
                            <div class="mr-3 text-center" style="min-width: 38px;">
                                <span class="badge badge-pill badge-warning p-2" style="background: #D97706; font-size: 12px; color: #FFF;">D+3</span>
                            </div>
                            <div>
                                <strong style="color: #10223D; font-size: 13.5px;">Stage 2: 3rd Day Overdue Notice</strong>
                                <p class="mb-0 text-muted font-size-sm">Dispatched on Day +3 past due date. Reflects 3 days accrued late fine (e.g. ₹300) and prompts prompt clearance.</p>
                            </div>
                        </li>

                        <!-- Stage 3 -->
                        <li class="mb-3 d-flex align-items-start">
                            <div class="mr-3 text-center" style="min-width: 38px;">
                                <span class="badge badge-pill badge-danger p-2" style="background: #DC2626; font-size: 12px;">D+7</span>
                            </div>
                            <div>
                                <strong style="color: #10223D; font-size: 13.5px;">Stage 3: 7th Day Critical Overdue Notice</strong>
                                <p class="mb-0 text-muted font-size-sm">Dispatched on Day +7. Warns of academic restrictions and accumulating daily surcharge.</p>
                            </div>
                        </li>

                        <!-- Stage 4 -->
                        <li class="d-flex align-items-start">
                            <div class="mr-3 text-center" style="min-width: 38px;">
                                <span class="badge badge-pill badge-dark p-2" style="background: #4E0D1B; font-size: 12px;">D+9</span>
                            </div>
                            <div>
                                <strong style="color: #4E0D1B; font-size: 13.5px;">Stage 4: 9th Day Final Warning Notice</strong>
                                <p class="mb-0 text-muted font-size-sm">Dispatched on Day +9. Final automated notice before examination admit card withholding and portal lock.</p>
                            </div>
                        </li>
                    </ul>

                    <div class="alert alert-info mt-4 mb-0" style="background: #F0F9FF; border-color: #BAE6FD; color: #0369A1; border-radius: 10px; font-size: 12.5px;">
                        <i class="icon-info22 mr-1"></i> <strong>Zero Payment Buttons:</strong> All 4 notices instruct parents to settle fees securely via the <em>Lumora Parent Application</em>.
                    </div>
                </div>
            </div>

            <!-- Test Connectivity Card -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                    <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                        <i class="icon-paperplane mr-2" style="color: #075E54;"></i> Test WhatsApp Dispatch
                    </h5>
                    <small class="text-muted">Transmit an immediate live ping to verify Meta API token.</small>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.whatsapp_test') }}">
                        @csrf
                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Test Mobile Number <span class="text-danger">*</span></label>
                            <input type="text" name="test_recipient_phone" class="form-control" placeholder="e.g. 919876543210" required style="border-radius: 10px;">
                            <small class="form-text text-muted">Include country code without '+' or spaces (e.g. 919876543210).</small>
                        </div>

                        <button type="submit" class="btn btn-outline-success btn-block font-weight-bold py-2" style="border-radius: 10px; border-color: #128C7E; color: #128C7E;">
                            <i class="icon-paperplane mr-1"></i> Send Test Verification Ping
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
