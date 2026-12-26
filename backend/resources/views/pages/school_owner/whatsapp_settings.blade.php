@extends('layouts.master')
@section('page_title', 'WhatsApp Gateway & Automated Dunning')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 8px; background: #F0FDF4; border-color: #22C55E; color: #15803D;">
            <span class="font-weight-bold"><i class="icon-checkmark-circle mr-1"></i> Success:</span> {{ session('flash_success') }}
        </div>
    @endif

    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 8px; background: #FEF2F2; border-color: #EF4444; color: #B91C1C;">
            <span class="font-weight-bold"><i class="icon-cross2 mr-1"></i> Error:</span> {{ session('flash_danger') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 8px; background: #FEF2F2; border-color: #EF4444; color: #B91C1C;">
            <span class="font-weight-bold"><i class="icon-cross2 mr-1"></i> Validation Error:</span> Please check the fields below.
            <ul class="mb-0 mt-1 pl-3 font-size-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Quiet, Craft Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <h2 class="font-weight-bold mb-0 text-dark" style="font-size: 24px; letter-spacing: -0.02em;">
                    Meta WhatsApp Cloud API (BYOK) &amp; Fee Dunning
                </h2>
                @if($school->isMetaWhatsAppConfigured())
                    <span class="badge badge-success px-2.5 py-1 font-size-xs font-weight-semibold shadow-none" style="border-radius: 6px;">
                        <i class="icon-checkmark mr-1"></i> Live Production Meta Cloud API Mode
                    </span>
                @else
                    <span class="badge border text-primary px-2.5 py-1 font-size-xs font-weight-semibold shadow-none" style="background: #F8FAFC; border-color: #CBD5E1; color: #0284C7; border-radius: 6px;">
                        <i class="icon-cube mr-1"></i> Interactive Simulation Sandbox Mode Active
                    </span>
                @endif
            </div>
            <p class="text-muted mb-0 font-size-sm mt-1">
                {{ $school->name }} &bull; Institutional BYOK (Bring Your Own Key) Meta Cloud API &amp; Automated Overdue Notices
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="https://business.facebook.com/wa/manage/message-templates" target="_blank" rel="noopener noreferrer" class="btn btn-light border btn-sm font-weight-medium px-3 text-dark" style="border-radius: 8px; height: 36px; display: inline-flex; align-items: center; border-color: #E2E8F0;">
                <i class="icon-new-tab mr-1.5 text-muted font-size-xs"></i> Meta Business Manager
            </a>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-light border btn-sm font-weight-medium px-3 text-dark" style="border-radius: 8px; height: 36px; display: inline-flex; align-items: center; border-color: #E2E8F0;">
                <i class="icon-arrow-left52 mr-1 text-muted"></i> Cockpit
            </a>
        </div>
    </div>

    {{-- 2. Security & Policy Strip --}}
    <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="card-body p-3.5">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: #F0FDF4; color: #16A34A; border: 1px solid #BBF7D0;">
                            <i class="icon-shield-check" style="font-size: 20px;"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark font-size-sm">Dedicated Meta Tenant Isolation</div>
                            <div class="text-muted font-size-xs">All messages dispatch strictly through your school's WhatsApp Business Account with zero external checkout buttons (CBSE &amp; RBI Compliant).</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-right mt-2 mt-md-0">
                    <span class="font-size-xs text-muted">Phone ID:</span>
                    <code class="px-2 py-0.5 bg-light rounded text-dark font-size-xs border ml-1">{{ $school->whatsapp_phone_number_id ?: 'Unconfigured' }}</code>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Workspace: Left Controls (7 cols) + Right Phone Simulator (5 cols) --}}
    <div class="row">

        {{-- LEFT COLUMN: Configuration, Policies, Templates & Test --}}
        <div class="col-lg-7">

            {{-- Card 1: Credentials Form --}}
            <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 15px;">
                            Meta WhatsApp Cloud API Credentials
                        </h5>
                        <small class="text-muted">Enter credentials generated from your Meta for Developers app.</small>
                    </div>
                    <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;">AES-256 Encrypted</span>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.whatsapp_settings.update') }}">
                        @csrf

                        {{-- Master Toggle --}}
                        <div class="p-3 rounded mb-3 border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="whatsapp_enabled" value="1" class="custom-control-input" id="whatsapp_enabled" {{ old('whatsapp_enabled', $school->whatsapp_enabled) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-dark" for="whatsapp_enabled" style="font-size: 13.5px;">
                                    Enable WhatsApp Notifications for {{ $school->name }}
                                </label>
                                <small class="d-block text-muted font-size-xs mt-0.5">Parents receive instant clearance dockets, fee payment receipts, and automated 4-stage overdue reminders.</small>
                            </div>
                        </div>

                        {{-- Row: Phone Number ID + WABA ID --}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-semibold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.4px;">
                                        Phone Number ID <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="whatsapp_phone_number_id" class="form-control" value="{{ old('whatsapp_phone_number_id', $school->whatsapp_phone_number_id) }}" placeholder="e.g. 100987654321098" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                                    <small class="form-text text-muted font-size-xs">Found under WhatsApp &gt; API Setup in Meta Portal.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="font-weight-semibold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.4px;">
                                        WABA Account ID
                                    </label>
                                    <input type="text" name="whatsapp_waba_id" class="form-control" value="{{ old('whatsapp_waba_id', $school->whatsapp_waba_id) }}" placeholder="e.g. 200987654321098" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                                    <small class="form-text text-muted font-size-xs">WhatsApp Business Account ID.</small>
                                </div>
                            </div>
                        </div>

                        {{-- Permanent Access Token --}}
                        <div class="form-group mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="font-weight-semibold text-dark font-size-xs text-uppercase mb-0" style="letter-spacing: 0.4px;">
                                    Permanent System User Access Token
                                </label>
                                @if(!empty($school->whatsapp_access_token))
                                    <span class="font-size-xs text-success font-weight-medium">
                                        <i class="icon-lock2 mr-0.5"></i> Token securely stored
                                    </span>
                                @endif
                            </div>
                            <input type="password" name="whatsapp_access_token" class="form-control" placeholder="{{ !empty($school->whatsapp_access_token) ? '•••••••••••••••••••••••••••••••••••••••• (Leave blank to keep existing)' : 'Paste permanent system user token (EAAG...)' }}" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            <small class="form-text text-muted font-size-xs">Stored using hardware-level encryption. Never exposed in plain text.</small>
                        </div>

                        {{-- Sender Phone Number --}}
                        <div class="form-group mb-4">
                            <label class="font-weight-semibold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.4px;">
                                Verified Business Phone Display
                            </label>
                            <input type="text" name="whatsapp_sender_phone" class="form-control" value="{{ old('whatsapp_sender_phone', $school->whatsapp_sender_phone) }}" placeholder="+91 98765 43210" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            <small class="form-text text-muted font-size-xs">The verified phone number shown to parents in the WhatsApp chat header.</small>
                        </div>

                        {{-- Late Fine Accrual Policy --}}
                        <div class="border-top pt-3 mb-3">
                            <h6 class="font-weight-bold text-dark mb-2" style="font-size: 14px;">
                                Daily Late Fee Policy
                            </h6>

                            <div class="p-3 rounded mb-3 border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="late_fine_enabled" value="1" class="custom-control-input" id="late_fine_enabled" {{ old('late_fine_enabled', $school->late_fine_enabled) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold text-dark font-size-xs" for="late_fine_enabled">
                                        Automatically accrue daily late fine for overdue accounts
                                    </label>
                                    <small class="d-block text-muted font-size-xs">Accrues at 12:01 AM daily once the fee installment due date has passed.</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold text-dark font-size-xs">Daily Penalty Amount (₹/day)</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text font-weight-bold bg-light" style="border-radius: 8px 0 0 8px; border-color: #CBD5E1;">₹</span>
                                            </div>
                                            <input type="number" step="1" min="0" name="daily_late_fine" class="form-control font-weight-bold" value="{{ old('daily_late_fine', $school->daily_late_fine ?? 100.00) }}" required style="border-radius: 0 8px 8px 0; border-color: #CBD5E1;">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-2">
                                        <label class="font-weight-semibold text-dark font-size-xs">Maximum Penalty Cap (₹)</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text font-weight-bold bg-light" style="border-radius: 8px 0 0 8px; border-color: #CBD5E1;">₹</span>
                                            </div>
                                            <input type="number" step="1" min="0" name="max_late_fine_cap" class="form-control font-weight-bold" value="{{ old('max_late_fine_cap', $school->max_late_fine_cap ?? 0.00) }}" placeholder="0 = No Cap" style="border-radius: 0 8px 8px 0; border-color: #CBD5E1;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                            <span class="font-size-xs text-muted">All policy changes log immediately to the institutional audit ledger.</span>
                            <button type="submit" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13.5px;">
                                <i class="icon-checkmark mr-1"></i> Save Gateway Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card 2: 4-Stage Dunning Protocol --}}
            <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 15px;">
                        Automated 4-Stage Overdue Notice Timeline
                    </h5>
                    <small class="text-muted">Structured escalation protocol enforced automatically by the cron scheduler.</small>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex flex-column" style="gap: 12px;">
                        {{-- Stage 1 --}}
                        <div class="d-flex align-items-start p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                            <span class="badge border font-weight-bold mr-3 flex-shrink-0" style="background: #FFFFFF; border-color: #CBD5E1; color: #0F172A; width: 44px; padding: 6px 0; text-align: center;">D-0</span>
                            <div style="flex: 1;">
                                <div class="font-weight-bold text-dark font-size-xs">Stage 1: Scheduled Due Date Notice</div>
                                <div class="text-muted font-size-xs">Dispatched on the exact fee due date. Informs the parent that ₹0 late fine applies if cleared today.</div>
                            </div>
                        </div>

                        {{-- Stage 2 --}}
                        <div class="d-flex align-items-start p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                            <span class="badge border font-weight-bold mr-3 flex-shrink-0" style="background: #FFFBEB; border-color: #FDE68A; color: #B45309; width: 44px; padding: 6px 0; text-align: center;">D+3</span>
                            <div style="flex: 1;">
                                <div class="font-weight-bold text-dark font-size-xs">Stage 2: 3rd Day Overdue Notice</div>
                                <div class="text-muted font-size-xs">Reflects 3 days accrued late fine (e.g. ₹300) and gently prompts fee counter or portal clearance.</div>
                            </div>
                        </div>

                        {{-- Stage 3 --}}
                        <div class="d-flex align-items-start p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                            <span class="badge border font-weight-bold mr-3 flex-shrink-0" style="background: #FEF2F2; border-color: #FECACA; color: #B91C1C; width: 44px; padding: 6px 0; text-align: center;">D+7</span>
                            <div style="flex: 1;">
                                <div class="font-weight-bold text-dark font-size-xs">Stage 3: 7th Day Critical Overdue Notice</div>
                                <div class="text-muted font-size-xs">Notifies of academic review and accumulating daily surcharge. Prompts contact with Bursar.</div>
                            </div>
                        </div>

                        {{-- Stage 4 --}}
                        <div class="d-flex align-items-start p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0;">
                            <span class="badge border font-weight-bold mr-3 flex-shrink-0" style="background: #0F172A; border-color: #0F172A; color: #FFFFFF; width: 44px; padding: 6px 0; text-align: center;">D+9</span>
                            <div style="flex: 1;">
                                <div class="font-weight-bold text-dark font-size-xs">Stage 4: 9th Day Final Executive Notice</div>
                                <div class="text-muted font-size-xs">Final automated alert before examination admit card withholding and parent portal academic suspension.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 3: Test Dispatch Verification --}}
            <div class="card border shadow-sm mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 15px;">
                        Live WhatsApp Ping Test
                    </h5>
                    <small class="text-muted">Transmit an immediate test ping to verify your Meta credentials and phone number.</small>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.whatsapp_test') }}">
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-8">
                                <label class="font-weight-semibold text-dark font-size-xs">Mobile Number (with country code, no +)</label>
                                <input type="text" name="test_recipient_phone" class="form-control" placeholder="e.g. 919876543210" required style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            </div>
                            <div class="col-md-4 mt-2 mt-md-0">
                                <button type="submit" class="btn btn-block font-weight-bold text-white shadow-sm" style="background: #16A34A; border: none; border-radius: 8px; height: 38px; font-size: 13px;">
                                    <i class="icon-paperplane mr-1"></i> Send Test Ping
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card 4: Official School Email (SMTP + App Password) --}}
            <div class="card border shadow-sm mb-4" id="smtp-config" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                    <div>
                        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 15px;">
                            Official School Email (SMTP &amp; App Password)
                        </h5>
                        <small class="text-muted">Connect your school's Gmail / Microsoft 365 / Zoho email so credentials dispatch from your institution.</small>
                    </div>
                    @if($school->isSmtpConfigured())
                        <span class="badge badge-success px-2.5 py-1 font-size-xs font-weight-semibold" style="background: #16A34A; border-radius: 6px;">
                            <i class="icon-checkmark mr-1"></i> Active ({{ $school->smtp_email }})
                        </span>
                    @else
                        <span class="badge border px-2.5 py-1 font-size-xs font-weight-semibold" style="background: #FFFBEB; border-color: #FDE68A; color: #92400E; border-radius: 6px;">
                            Setup Pending
                        </span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('owner.smtp_settings.update') }}">
                        @csrf
                        @php $ownerProv = old('smtp_provider', $school->smtp_provider ?: 'gmail'); @endphp
                        <div class="p-3 rounded mb-3 border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="email_enabled" value="1" class="custom-control-input" id="owner_email_enabled" {{ old('email_enabled', $school->email_enabled ?? true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-dark" for="owner_email_enabled" style="font-size: 13.5px;">
                                    Enable Automated Official Email Sending for {{ $school->name }}
                                </label>
                                <small class="d-block text-muted font-size-xs mt-0.5">Used by the Account Manager for background delivery of Student &amp; Parent login credentials.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold text-dark font-size-xs">Email Provider</label>
                                <select name="smtp_provider" id="ownerSmtpProvider" class="form-control" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;" onchange="toggleOwnerCustomSmtp()">
                                    <option value="gmail" {{ $ownerProv === 'gmail' ? 'selected' : '' }}>Gmail / Google Workspace (smtp.gmail.com)</option>
                                    <option value="outlook" {{ $ownerProv === 'outlook' ? 'selected' : '' }}>Outlook / Microsoft 365 (smtp.office365.com)</option>
                                    <option value="zoho" {{ $ownerProv === 'zoho' ? 'selected' : '' }}>Zoho Mail (smtp.zoho.in)</option>
                                    <option value="yahoo" {{ $ownerProv === 'yahoo' ? 'selected' : '' }}>Yahoo Mail (smtp.mail.yahoo.com)</option>
                                    <option value="custom" {{ $ownerProv === 'custom' ? 'selected' : '' }}>Custom SMTP Host</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold text-dark font-size-xs">Sender Display Name</label>
                                <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $school->smtp_from_name ?: $school->name) }}" placeholder="e.g. Heritage Academy Admissions" class="form-control" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold text-dark font-size-xs">School Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="smtp_email" required value="{{ old('smtp_email', $school->smtp_email) }}" placeholder="admissions@school.edu" class="form-control" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold text-dark font-size-xs">
                                    App Password
                                    @if(!empty($school->smtp_app_password))
                                        <span class="badge badge-success ml-1" style="background: #16A34A; font-size: 10px;">Saved Encrypted</span>
                                    @endif
                                </label>
                                <input type="password" name="smtp_app_password" placeholder="{{ !empty($school->smtp_app_password) ? 'Leave blank to preserve saved App Password' : '16-char Google / Microsoft App Password' }}" class="form-control" style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;" autocomplete="new-password">
                            </div>
                        </div>

                        <div id="ownerCustomSmtpFields" style="display: {{ $ownerProv === 'custom' ? 'block' : 'none' }}; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                            <div class="row">
                                <div class="col-md-6 form-group mb-2 mb-md-0">
                                    <label class="font-weight-semibold text-dark font-size-xs">SMTP Host</label>
                                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $school->smtp_host) }}" placeholder="mail.school.edu" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3 form-group mb-2 mb-md-0">
                                    <label class="font-weight-semibold text-dark font-size-xs">Port</label>
                                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $school->smtp_port ?: 587) }}" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3 form-group mb-0">
                                    <label class="font-weight-semibold text-dark font-size-xs">Encryption</label>
                                    <select name="smtp_encryption" class="form-control form-control-sm">
                                        @php $ownerEnc = old('smtp_encryption', $school->smtp_encryption ?: 'tls'); @endphp
                                        <option value="tls" {{ $ownerEnc === 'tls' ? 'selected' : '' }}>TLS (587)</option>
                                        <option value="ssl" {{ $ownerEnc === 'ssl' ? 'selected' : '' }}>SSL (465)</option>
                                        <option value="none" {{ $ownerEnc === 'none' ? 'selected' : '' }}>None</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end pb-3 border-bottom" style="border-color: #E2E8F0 !important;">
                            <button type="submit" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                                <i class="icon-checkmark mr-1"></i> Save School Email &amp; App Password
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('owner.smtp_test') }}" class="pt-3">
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-8">
                                <label class="font-weight-semibold text-dark font-size-xs">Verify School SMTP (Send Test Email)</label>
                                <input type="email" name="test_email" class="form-control" placeholder="principal@school.edu" required style="border-radius: 8px; border-color: #CBD5E1; font-size: 13px;">
                            </div>
                            <div class="col-md-4 mt-2 mt-md-0">
                                <button type="submit" class="btn btn-block btn-light border font-weight-bold text-dark" style="border-radius: 8px; height: 38px; font-size: 13px;" {{ !$school->isSmtpConfigured() ? 'disabled' : '' }}>
                                    <i class="icon-envelop5 mr-1"></i> Send Test Email
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN: Ultra-Realistic Modern Smartphone Simulator (Sticky) --}}
        <div class="col-lg-5">
            <div class="sticky-top" style="top: 24px; z-index: 10;">

                {{-- Interactive Scenario Selector Tabs --}}
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Live Parent Phone Preview</span>
                    <span class="badge border font-size-xs font-weight-semibold" id="simCurrentBadge" style="background: #F0FDF4; border-color: #BBF7D0; color: #16A34A;">Fee Receipt</span>
                </div>

                {{-- Scenario Switcher Pills --}}
                <div class="d-flex flex-wrap mb-3" style="gap: 6px;">
                    <button type="button" class="btn btn-sm scenario-pill active-pill font-size-xs font-weight-medium" id="pill-receipt" onclick="switchScenario('receipt')">
                        Fee Receipt
                    </button>
                    <button type="button" class="btn btn-sm scenario-pill font-size-xs font-weight-medium" id="pill-overdue" onclick="switchScenario('overdue')">
                        Overdue Notice
                    </button>
                    <button type="button" class="btn btn-sm scenario-pill font-size-xs font-weight-medium" id="pill-absence" onclick="switchScenario('absence')">
                        Absence Alert
                    </button>
                    <button type="button" class="btn btn-sm scenario-pill font-size-xs font-weight-medium" id="pill-report" onclick="switchScenario('report')">
                        Report Card
                    </button>
                </div>

                {{-- Hyper-Realistic Smartphone Device Mockup --}}
                <div class="modern-device-frame mx-auto shadow-lg">
                    
                    {{-- Device Screen Inner --}}
                    <div class="modern-device-screen">

                        {{-- Top Status Bar (iOS / Modern Android Style) --}}
                        <div class="device-status-bar">
                            <span class="status-time">9:41</span>
                            <div class="device-island"></div>
                            <div class="status-icons">
                                {{-- Cellular Bars SVG --}}
                                <svg width="14" height="10" viewBox="0 0 14 10" fill="currentColor">
                                    <rect x="0" y="7" width="2" height="3" rx="0.5"/>
                                    <rect x="3.5" y="5" width="2" height="5" rx="0.5"/>
                                    <rect x="7" y="3" width="2" height="7" rx="0.5"/>
                                    <rect x="10.5" y="0" width="2" height="10" rx="0.5"/>
                                </svg>
                                {{-- WiFi Icon SVG --}}
                                <svg width="12" height="10" viewBox="0 0 16 12" fill="currentColor">
                                    <path d="M8 9.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3zm-4.24-2.83a6 6 0 018.48 0l-1.06 1.06a4.5 4.5 0 00-6.36 0L3.76 6.67zM1.64 4.55a9 9 0 0112.72 0l-1.06 1.06a7.5 7.5 0 00-10.6 0L1.64 4.55zM0 2.91a11.25 11.25 0 0116 0l-1.06 1.06a9.75 9.75 0 00-13.88 0L0 2.91z"/>
                                </svg>
                                {{-- Battery SVG --}}
                                <svg width="20" height="10" viewBox="0 0 24 12" fill="currentColor">
                                    <rect x="1" y="1" width="19" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                    <rect x="3" y="3" width="14" height="6" rx="1.5"/>
                                    <path d="M22 4.5v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                            </div>
                        </div>

                        {{-- WhatsApp Official Business Navigation Header --}}
                        <div class="whatsapp-top-header">
                            <div class="d-flex align-items-center" style="gap: 8px; min-width: 0; flex: 1;">
                                <i class="icon-arrow-left52 font-size-xs text-white" style="opacity: 0.85;"></i>
                                <div class="wa-avatar-ring">
                                    <div class="wa-avatar">
                                        {{ strtoupper(substr($school->name, 0, 1)) }}
                                    </div>
                                    <div class="wa-verified-badge">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="#FFFFFF">
                                            <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div style="min-width: 0; flex: 1;">
                                    <div class="wa-title text-truncate">
                                        {{ $school->name }}
                                    </div>
                                    <div class="wa-subtitle">Official Business Account</div>
                                </div>
                            </div>
                            <div class="wa-header-actions">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57.55 0 1 .45 1 1V20a1 1 0 01-1 1c-9.39 0-17-7.61-17-17a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58.11.35.03.74-.24 1.01l-2.21 2.2z"/>
                                </svg>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                                </svg>
                            </div>
                        </div>

                        {{-- WhatsApp Chat Stream (Authentic Textured Wallpaper) --}}
                        <div class="whatsapp-chat-body">
                            
                            {{-- WhatsApp End-to-End Encryption Banner --}}
                            <div class="wa-encryption-pill mb-3">
                                <i class="icon-lock2 mr-1"></i> Messages are end-to-end encrypted. No one outside of this chat can read them.
                            </div>

                            {{-- Prior Institutional Welcome Message --}}
                            <div class="wa-bubble-wrapper mb-2" style="opacity: 0.88;">
                                <div class="wa-bubble" style="background: #FFFFFF;">
                                    <div class="wa-bubble-content" style="font-size: 11.5px; color: #334155;">
                                        Welcome to <strong>{{ $school->name }}</strong> official parent communication channel. Academic updates, fee clearance vouchers, and verified documents will be dispatched here.
                                    </div>
                                    <div class="wa-time-row">
                                        <span>Yesterday</span>
                                        <svg class="wa-double-check" width="14" height="9" viewBox="0 0 16 11" fill="none">
                                            <path d="M11.05 0.75L4.55 7.25L1.95 4.65L0.75 5.85L4.55 9.65L12.25 1.95L11.05 0.75Z" fill="#53BDEB"/>
                                            <path d="M14.75 1.95L8.25 8.45L7.25 7.45L6.05 8.65L8.25 10.85L15.95 3.15L14.75 1.95Z" fill="#53BDEB"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            {{-- Day Separator Pill --}}
                            <div class="text-center mb-3">
                                <span class="wa-date-pill">TODAY</span>
                            </div>

                            {{-- Official WhatsApp Business Message Bubble --}}
                            <div class="wa-bubble-wrapper">
                                <div class="wa-bubble">
                                    
                                    {{-- Template Header Pill --}}
                                    <div class="wa-bubble-header" id="waHeaderPill">
                                        <span id="waHeaderIcon" class="badge badge-light border px-1">DOC</span> <strong id="waHeaderTitle">OFFICIAL FEE PAYMENT RECEIPT</strong>
                                    </div>

                                    {{-- Message Body Text --}}
                                    <div class="wa-bubble-content" id="waBodyText">
                                        Dear <strong>Rajesh Sharma</strong>, thank you for paying <strong>₹18,000</strong> towards official fee receipt <strong>#REC-2026-0892</strong> for scholar <strong>Aarav Sharma</strong> (Class 1-A). Current balance due: <strong>₹0</strong>.
                                    </div>

                                    {{-- Meta Verification Reference Subtext --}}
                                    <div class="wa-bubble-meta-footer" id="waMetaRef">
                                        CBSE Institutional Docket Ref &bull; Verified Fee Clearance
                                    </div>

                                    {{-- Timestamp & Read Receipt Checkmarks --}}
                                    <div class="wa-time-row">
                                        <span id="waTime">10:32 AM</span>
                                        {{-- Double Blue Checks --}}
                                        <svg class="wa-double-check" width="16" height="11" viewBox="0 0 16 11" fill="none">
                                            <path d="M11.05 0.75L4.55 7.25L1.95 4.65L0.75 5.85L4.55 9.65L12.25 1.95L11.05 0.75Z" fill="#53BDEB"/>
                                            <path d="M14.75 1.95L8.25 8.45L7.25 7.45L6.05 8.65L8.25 10.85L15.95 3.15L14.75 1.95Z" fill="#53BDEB"/>
                                        </svg>
                                    </div>

                                    {{-- WhatsApp Interactive CTA Action Button (CBSE In-App Redirect) --}}
                                    <div class="wa-action-button-container">
                                        <div class="wa-cta-btn" id="waCtaBtn">
                                            <i class="icon-file-text2 mr-1"></i>
                                            <span id="waCtaText">Download Official Receipt Docket</span>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            {{-- System Security Note --}}
                            <div class="wa-system-note">
                                <i class="icon-lock2 mr-1 font-size-xs"></i> Messages are secured under official Meta Cloud API enterprise protocols.
                            </div>

                        </div>

                        {{-- Bottom Locked Bar --}}
                        <div class="whatsapp-bottom-bar">
                            <span class="text-muted font-size-xs font-italic">Message input disabled for institutional broadcast</span>
                            <i class="icon-lock2 text-muted font-size-xs"></i>
                        </div>

                        {{-- iOS / Modern Phone Home Indicator Bar --}}
                        <div style="background: #F0F2F5; padding-bottom: 6px;">
                            <div class="device-home-bar"></div>
                        </div>

                    </div>
                </div>

                <div class="text-center mt-3">
                    <span class="font-size-xs text-muted">
                        <i class="icon-shield-check text-success mr-1"></i> Zero Clickable External Payment Links &bull; CBSE Compliant
                    </span>
                </div>

            </div>
        </div>

    </div>

</div>

{{-- Modern High-Craft Device & Component Styles --}}
<style>
/* Scenario Selector Pills */
.scenario-pill {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    color: #475569;
    border-radius: 20px;
    padding: 4px 12px;
    transition: all 0.15s ease;
}
.scenario-pill:hover {
    background: #F8FAFC;
    color: #0F172A;
    border-color: #CBD5E1;
}
.scenario-pill.active-pill {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}

/* Smartphone Device Mockup Shell */
.modern-device-frame {
    max-width: 380px;
    background: #0F172A;
    border-radius: 52px;
    padding: 12px;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.1) inset;
    border: 3.5px solid #1E293B;
}

.modern-device-screen {
    background: #EFEAE2;
    border-radius: 42px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-height: 760px;
    height: 760px;
    position: relative;
}

/* Device Top Status Bar */
.device-status-bar {
    background: #075E54;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 18px 4px 18px;
    font-size: 11px;
    font-weight: 600;
}
.status-time {
    letter-spacing: -0.2px;
}
.device-island {
    width: 68px;
    height: 14px;
    background: #000000;
    border-radius: 12px;
    margin-top: -2px;
}
.status-icons {
    display: flex;
    align-items: center;
    gap: 6px;
}

/* WhatsApp Screen Navigation Header */
.whatsapp-top-header {
    background: #075E54;
    color: #FFFFFF;
    padding: 8px 14px 10px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}
.wa-avatar-ring {
    position: relative;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
}
.wa-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #128C7E;
    color: #FFFFFF;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    border: 1px solid rgba(255, 255, 255, 0.25);
}
.wa-verified-badge {
    position: absolute;
    bottom: -1px;
    right: -1px;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: #25D366;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1.5px solid #075E54;
}
.wa-title {
    font-size: 13px;
    font-weight: 700;
    color: #FFFFFF;
    line-height: 1.2;
}
.wa-subtitle {
    font-size: 9.5px;
    color: rgba(255, 255, 255, 0.75);
    line-height: 1.2;
}
.wa-header-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #FFFFFF;
    opacity: 0.9;
}

/* WhatsApp Chat Wallpaper Body */
.whatsapp-chat-body {
    flex: 1;
    padding: 14px 12px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    background-color: #EFEAE2;
    background-image: radial-gradient(#D1D5DB 0.75px, transparent 0.75px);
    background-size: 12px 12px;
    min-height: 620px;
    overflow-y: auto;
}

/* WhatsApp Yellow Encryption Pill */
.wa-encryption-pill {
    background: #FFF9C4;
    color: #5D4037;
    font-size: 9.5px;
    line-height: 1.35;
    text-align: center;
    padding: 6px 12px;
    border-radius: 8px;
    box-shadow: 0 1px 1px rgba(0, 0, 0, 0.08);
    max-width: 90%;
    margin: 0 auto;
}

/* Device Home Indicator Bar */
.device-home-bar {
    width: 120px;
    height: 4px;
    background: #000000;
    border-radius: 10px;
    margin: 4px auto 2px auto;
    opacity: 0.5;
}

/* Date Pill */
.wa-date-pill {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(4px);
    color: #475569;
    font-size: 9.5px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
    letter-spacing: 0.5px;
}

/* WhatsApp Message Bubble */
.wa-bubble-wrapper {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 12px;
}
.wa-bubble {
    background: #FFFFFF;
    border-radius: 10px 10px 10px 2px;
    padding: 10px 10px 6px 10px;
    max-width: 96%;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
    position: relative;
    border: 1px solid rgba(0, 0, 0, 0.04);
}
.wa-bubble-header {
    font-size: 11px;
    font-weight: 700;
    color: #075E54;
    padding-bottom: 6px;
    margin-bottom: 6px;
    border-bottom: 1px dashed #E2E8F0;
    display: flex;
    align-items: center;
    gap: 5px;
}
.wa-bubble-content {
    font-size: 12px;
    line-height: 1.5;
    color: #1E293B;
}
.wa-bubble-meta-footer {
    font-size: 9.5px;
    color: #64748B;
    margin-top: 6px;
    padding-top: 4px;
    border-top: 1px solid #F1F5F9;
}
.wa-time-row {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 3px;
    margin-top: 3px;
    font-size: 9px;
    color: #64748B;
}
.wa-double-check {
    display: inline-block;
}

/* WhatsApp Interactive CTA Action Button */
.wa-action-button-container {
    margin-top: 8px;
    padding-top: 6px;
    border-top: 1px solid #E2E8F0;
}
.wa-cta-btn {
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    padding: 6px 8px;
    text-align: center;
    font-size: 11.5px;
    font-weight: 600;
    color: #007AFF;
    cursor: default;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* WhatsApp System Note */
.wa-system-note {
    font-size: 9px;
    color: #64748B;
    text-align: center;
    margin-top: 8px;
}

/* Bottom Bar */
.whatsapp-bottom-bar {
    background: #F0F2F5;
    border-top: 1px solid #E2E8F0;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
</style>

{{-- Interactive Phone Switching Script --}}
<script>
var schoolName = "{{ addslashes($school->name) }}";

var scenarios = {
    receipt: {
        badge: 'Fee Receipt',
        badgeBg: '#F0FDF4',
        badgeBorder: '#BBF7D0',
        badgeColor: '#16A34A',
        icon: 'REC',
        headerTitle: 'OFFICIAL FEE PAYMENT RECEIPT',
        bodyText: 'Dear <strong>Rajesh Sharma</strong>, thank you for paying <strong>₹18,000</strong> towards official fee receipt <strong>#REC-2026-0892</strong> for scholar <strong>Aarav Sharma</strong> (Class 1-A). Current balance due: <strong>₹0</strong>.',
        metaRef: 'CBSE Institutional Docket Ref &bull; Verified Fee Clearance',
        time: '10:32 AM',
        ctaIcon: 'icon-file-text2 mr-1',
        ctaText: 'Download Official Receipt Docket'
    },
    overdue: {
        badge: 'Overdue Notice',
        badgeBg: '#FFFBEB',
        badgeBorder: '#FDE68A',
        badgeColor: '#B45309',
        icon: 'DUE',
        headerTitle: 'TERM FEE OVERDUE ADVISORY',
        bodyText: 'Dear Parent of <strong>Aarav Sharma</strong> (Adm: <strong>DPA-104</strong>), official reminder from <strong>' + schoolName + '</strong>. Term 2 fee of <strong>₹12,000</strong> was due on <strong>15 Nov 2026</strong>. Late fine of <strong>₹100/day</strong> is now accruing. Please clear dues via parent portal.',
        metaRef: 'Stage 2 Dunning Advisory &bull; Account Surcharge Alert',
        time: '11:15 AM',
        ctaIcon: 'icon-lock2 mr-1',
        ctaText: 'Open Secure Parent Portal'
    },
    absence: {
        badge: 'Absence Alert',
        badgeBg: '#FEF2F2',
        badgeBorder: '#FECACA',
        badgeColor: '#B91C1C',
        icon: 'ALT',
        headerTitle: 'MORNING ATTENDANCE EXCEPTION',
        bodyText: 'Dear Parent, please note that your ward <strong>Aarav Sharma</strong> (Class 1-A, Roll 14) has been marked <strong>ABSENT</strong> today at <strong>' + schoolName + '</strong>. If unplanned, please contact the helpdesk immediately.',
        metaRef: 'Campus Gate &amp; Homeroom Daily Attendance Alert',
        time: '08:45 AM',
        ctaIcon: 'icon-phone2 mr-1',
        ctaText: 'Contact Campus Administration'
    },
    report: {
        badge: 'Report Card',
        badgeBg: '#FAF8F5',
        badgeBorder: '#E5DFD5',
        badgeColor: '#181613',
        icon: 'RPT',
        headerTitle: 'TERM EXAMINATION REPORT CARD',
        bodyText: 'Dear <strong>Rajesh Sharma</strong>, the official <strong>Term 1 Examination Marksheet</strong> for <strong>Aarav Sharma</strong> (Class 1-A) has been published by <strong>' + schoolName + '</strong>. Overall Score: <strong>94.2% (Grade A1)</strong>.',
        metaRef: 'CBSE Formal Transcript &bull; Cryptographically Sealed',
        time: '04:10 PM',
        ctaIcon: 'icon-certificate mr-1',
        ctaText: 'View Digital Report Card'
    }
};

function switchScenario(key) {
    var data = scenarios[key];
    if (!data) return;

    // Update Pills
    document.querySelectorAll('.scenario-pill').forEach(function(btn) {
        btn.classList.remove('active-pill');
    });
    var activeBtn = document.getElementById('pill-' + key);
    if (activeBtn) activeBtn.classList.add('active-pill');

    // Update Top Badge
    var badge = document.getElementById('simCurrentBadge');
    badge.innerText = data.badge;
    badge.style.background = data.badgeBg;
    badge.style.borderColor = data.badgeBorder;
    badge.style.color = data.badgeColor;

    // Update Phone Screen Elements
    document.getElementById('waHeaderIcon').innerText = data.icon;
    document.getElementById('waHeaderTitle').innerText = data.headerTitle;
    document.getElementById('waBodyText').innerHTML = data.bodyText;
    document.getElementById('waMetaRef').innerHTML = data.metaRef;
    document.getElementById('waTime').innerText = data.time;
    document.getElementById('waCtaText').innerText = data.ctaText;
}

function toggleOwnerCustomSmtp() {
    var sel = document.getElementById('ownerSmtpProvider');
    var box = document.getElementById('ownerCustomSmtpFields');
    if (sel && box) {
        box.style.display = sel.value === 'custom' ? 'block' : 'none';
    }
}
</script>
@endsection
