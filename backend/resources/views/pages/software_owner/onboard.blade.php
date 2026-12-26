@extends('layouts.master')
@section('page_title', 'Unified Institution Onboarding & Sovereign Provisioning')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Interactive UI Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Validation Error Alerts --}}
    @if($errors->any())
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FEE2E2; border-color: #EF4444; color: #991B1B; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> Provisioning Validation Alert:</span>
            <ul class="mb-0 mt-1 pl-3 font-size-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Unified Institution Onboarding
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Single-Step Onboarding Desk &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Dual Cadre Provisioning</span>
                <span class="badge badge-light-blue ml-1" style="font-size: 11px;">Automatic Email Dispatch</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('software_owner.organizations') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Organizations Directory
            </a>
            <a href="{{ route('software_owner.account_managers') }}" class="btn btn-outline-gold font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFDF8; border: 1.5px solid #D5AF62; color: #10223D;">
                <i class="icon-users4 mr-1" style="color: #D5AF62;"></i> Credentials Desk
            </a>
        </div>
    </div>

    <!-- Official Architectural Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 28px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Single-Form Sovereign Onboarding &amp; Dual Credential Issuance</div>
                    <div class="font-size-xs text-muted" style="max-width: 860px; line-height: 1.5;">
                        This unified form provisions the <strong>Institutional Campus</strong>, generates the sovereign <strong>School Owner</strong> (Proprietor) clearance, and automatically provisions the operational <strong>Account Manager</strong> (Bursar) in one atomic transaction. 
                        Upon completion, an official dispatch email with portal access links and credentials is automatically drafted and dispatched directly to the School Owner.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN UNIFIED FORM -->
    <form method="POST" action="{{ route('software_owner.onboard.store') }}" id="unifiedOnboardForm" enctype="multipart/form-data">
        @csrf
        @if(!empty($prefillTrial))
            <input type="hidden" name="trial_id" value="{{ $prefillTrial->id }}">
        @endif

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- SECTION 1: INSTITUTIONAL SCHOOL PROFILE (INDIAN STANDARDS)       -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
            <div class="card-header py-3 px-4" style="background: #10223D; color: #FAF6F0; border-bottom: 2px solid #D5AF62;">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                        <i class="icon-office mr-2 text-warning"></i> Part 1: Educational Institution Profile &amp; Campus Identity
                    </h5>
                    <span class="badge px-2 py-1" style="background: rgba(213, 175, 98, 0.25); color: #D5AF62; border: 1px solid #D5AF62; font-size: 11px;">
                        Indian Standards &bull; Multi-Tenant Isolation
                    </span>
                </div>
            </div>
            <div class="card-body p-4" style="background: #FFFFFF;">
                {{-- Official School Crest / Logo (Software Owner Exclusive) --}}
                <div class="p-3 mb-4 rounded" style="background: #FFFDF8; border: 1.5px solid #D5AF62;">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div id="onboardLogoPreviewBox" style="width: 80px; height: 80px; border-radius: 12px; border: 2px dashed #D5AF62; background: #FFFFFF; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 4px;">
                                <img id="onboardLogoImg" src="{{ asset('assets/images/lumora-logo.png') }}" alt="Crest Preview" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>
                        </div>
                        <div class="col">
                            <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                <label class="font-weight-bold mb-0" style="color: #10223D; font-size: 14px;">
                                    Official School Crest / Logo Upload
                                </label>
                                <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(118, 46, 66, 0.15); color: #762E42; border: 1px solid rgba(118, 46, 66, 0.3); border-radius: 6px;">
                                    <i class="icon-lock2 mr-1"></i> Software Owner Exclusive
                                </span>
                            </div>
                            <input type="file" name="logo" id="onboardLogoInput" class="form-control-file" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" onchange="previewOnboardLogo(this)">
                            <small class="text-muted d-block mt-1">
                                <strong>Sovereign Brand Protection:</strong> Only you (Software Owner) can upload or modify this logo. School staff, principals, and owners are strictly locked from changing it. Recommended: High-res square PNG with transparent background (min 400x400px, max 2MB).
                            </small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Full Institutional Name <span class="text-danger">*</span></label>
                        <input type="text" name="school_name" class="form-control" required placeholder="e.g. Delhi Public School or St. Xavier's Academy" value="{{ old('school_name', $prefillTrial->school_name ?? '') }}" style="border-radius: 8px;">
                        <small class="text-muted">Legal registered name appearing on certificates and marksheets.</small>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">School Short Code / Prefix</label>
                        <input type="text" name="school_code" class="form-control" placeholder="e.g. DPS-01 (Auto-generated if empty)" value="{{ old('school_code') }}" style="border-radius: 8px; text-transform: uppercase;">
                        <small class="text-muted">Used for admission numbers &amp; receipts.</small>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Affiliation Board <span class="text-danger">*</span></label>
                        <select name="affiliation_board" class="form-control" required style="border-radius: 8px;">
                            <option value="CBSE" {{ old('affiliation_board') == 'CBSE' ? 'selected' : '' }}>CBSE (Central Board)</option>
                            <option value="ICSE" {{ old('affiliation_board') == 'ICSE' ? 'selected' : '' }}>ICSE / CISCE</option>
                            <option value="State Board" {{ old('affiliation_board') == 'State Board' ? 'selected' : '' }}>State Education Board</option>
                            <option value="IB" {{ old('affiliation_board') == 'IB' ? 'selected' : '' }}>IB (International Baccalaureate)</option>
                            <option value="Cambridge" {{ old('affiliation_board') == 'Cambridge' ? 'selected' : '' }}>Cambridge / IGCSE</option>
                            <option value="Play School" {{ old('affiliation_board') == 'Play School' ? 'selected' : '' }}>Pre-Primary / Kindergarten</option>
                            <option value="Other" {{ old('affiliation_board') == 'Other' ? 'selected' : '' }}>Other / Private Autonomous</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Affiliation / Registration / UDISE+ Code</label>
                        <input type="text" name="affiliation_code" class="form-control" placeholder="e.g. CBSE/AFF/2130001 or 09010100101" value="{{ old('affiliation_code') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">School Category</label>
                        <select name="school_type" class="form-control" style="border-radius: 8px;">
                            <option value="Co-Educational" {{ old('school_type') == 'Co-Educational' ? 'selected' : '' }}>Co-Educational</option>
                            <option value="Boys School" {{ old('school_type') == 'Boys School' ? 'selected' : '' }}>Boys Only School</option>
                            <option value="Girls School" {{ old('school_type') == 'Girls School' ? 'selected' : '' }}>Girls Only School</option>
                            <option value="Residential" {{ old('school_type') == 'Residential' ? 'selected' : '' }}>Residential / Boarding School</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Established Year</label>
                        <input type="number" name="established_year" class="form-control" placeholder="e.g. 1998" min="1800" max="{{ date('Y') }}" value="{{ old('established_year', date('Y')) }}" style="border-radius: 8px;">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Official School Email <span class="text-danger">*</span></label>
                        <input type="email" name="school_email" class="form-control" required placeholder="e.g. admin@school.edu.in" value="{{ old('school_email', $prefillTrial->email ?? '') }}" style="border-radius: 8px;">
                        <small class="text-muted">Primary communication address for institutional notices.</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Contact Landline / Phone <span class="text-danger">*</span></label>
                        <input type="text" name="school_phone" class="form-control" required placeholder="e.g. 011-26171234 or +91 98765 43210" value="{{ old('school_phone', $prefillTrial->phone ?? '') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">WhatsApp Alerts Phone</label>
                        <input type="text" name="whatsapp_phone" class="form-control" placeholder="e.g. 919876543210 (with country code)" value="{{ old('whatsapp_phone') }}" style="border-radius: 8px;">
                        <small class="text-muted">Channel for fee reminders &amp; attendance alerts.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="font-weight-semibold" style="color: #10223D;">Campus Physical Address <span class="text-danger">*</span></label>
                    <textarea name="address" class="form-control" rows="2" required placeholder="Full street address, campus road, sector or landmark" style="border-radius: 8px;">{{ old('address') }}</textarea>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">State / Union Territory <span class="text-danger">*</span></label>
                        <select name="state_id" id="onboard_state_select" class="form-control select2-static" required style="border-radius: 8px;" onchange="loadDistrictsForOnboarding(this.value)">
                            <option value="">-- Select Indian State / UT --</option>
                            @foreach($states as $st)
                                <option value="{{ $st->id }}" {{ old('state_id') == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">District (LGA)</label>
                        <select name="lga_id" id="onboard_district_select" class="form-control" style="border-radius: 8px;">
                            <option value="">-- Select State First --</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">City / Town / Tehsil <span class="text-danger">*</span></label>
                        <input type="text" name="city" id="onboard_city_input" class="form-control" required placeholder="e.g. New Delhi, Noida, Pune" value="{{ old('city') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Postal PIN Code <span class="text-danger">*</span></label>
                        <input type="text" name="postal_code" class="form-control" required placeholder="e.g. 110022 (6 digits)" maxlength="10" value="{{ old('postal_code') }}" style="border-radius: 8px;">
                    </div>
                </div>

                <div class="row pt-2" style="border-top: 1px dashed #ECE4D8;">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Subscription License Tier <span class="text-danger">*</span></label>
                        <select name="subscription_plan" class="form-control" required style="border-radius: 8px; font-weight: 600;">
                            <option value="starter" {{ old('subscription_plan') == 'starter' ? 'selected' : '' }}>Starter Tier (Up to 250 Students)</option>
                            <option value="standard" {{ old('subscription_plan', 'standard') == 'standard' ? 'selected' : '' }}>Standard Tier (Up to 750 Students)</option>
                            <option value="premium" {{ old('subscription_plan') == 'premium' ? 'selected' : '' }}>Premium Tier (Up to 2,000 Students)</option>
                            <option value="enterprise" {{ old('subscription_plan') == 'enterprise' ? 'selected' : '' }}>Enterprise Tier (Unlimited Headroom)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">License Duration (Months) <span class="text-danger">*</span></label>
                        <select name="subscription_months" class="form-control" required style="border-radius: 8px;">
                            <option value="1" {{ old('subscription_months') == 1 ? 'selected' : '' }}>1 Month (Monthly Pilot)</option>
                            <option value="3" {{ old('subscription_months') == 3 ? 'selected' : '' }}>3 Months (Quarterly Cycle)</option>
                            <option value="6" {{ old('subscription_months') == 6 ? 'selected' : '' }}>6 Months (Half-Yearly)</option>
                            <option value="12" {{ old('subscription_months', 12) == 12 ? 'selected' : '' }}>12 Months (Annual Standard)</option>
                            <option value="24" {{ old('subscription_months') == 24 ? 'selected' : '' }}>24 Months (Two-Year Multi-Session)</option>
                            <option value="36" {{ old('subscription_months') == 36 ? 'selected' : '' }}>36 Months (Three-Year Enterprise Lock)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Active Academic Session <span class="text-danger">*</span></label>
                        <input type="text" name="current_session" class="form-control" required value="{{ old('current_session', '2026-2027') }}" placeholder="e.g. 2026-2027" style="border-radius: 8px; font-weight: 600;">
                    </div>
                </div>
            </div>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- SECTION 2: SCHOOL OWNER (PROPRIETOR) CREDENTIALS                 -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
            <div class="card-header py-3 px-4" style="background: #FFFDF8; border-bottom: 2px solid #D5AF62;">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 font-weight-bold" style="font-size: 16px; color: #10223D;">
                        <i class="icon-certificate mr-2 text-warning"></i> Part 2: School Owner (Proprietor / Chancellor) Sovereign Credentials
                    </h5>
                    <span class="badge px-3 py-1 font-weight-bold" style="background: rgba(213, 175, 98, 0.2); color: #762E42; border: 1px solid #D5AF62; font-size: 11px;">
                        Executive Governance Clearance &bull; Receives Credentials Email
                    </span>
                </div>
            </div>
            <div class="card-body p-4" style="background: #FFFFFF;">
                <div class="alert alert-light p-3 mb-3" style="background: #FAF6F0; border-left: 4px solid #D5AF62; font-size: 12.5px; color: #475569;">
                    <i class="icon-info22 mr-1 text-warning"></i> <strong>Official Recipient:</strong> The comprehensive welcome email with access links and sovereign passwords will be automatically dispatched to this email address immediately upon creation.
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Proprietor Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="school_owner_name" class="form-control" required placeholder="e.g. Dr. Vikramaditya Singhania" value="{{ old('school_owner_name') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Official Email (Login ID) <span class="text-danger">*</span></label>
                        <input type="email" name="school_owner_email" id="so_email_input" class="form-control" required placeholder="e.g. owner@singhaniaschool.org" value="{{ old('school_owner_email') }}" style="border-radius: 8px;">
                        <small class="text-muted">Target email address for credentials delivery.</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Personal Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="school_owner_phone" class="form-control" required placeholder="e.g. 9876543210 (10 digits)" value="{{ old('school_owner_phone') }}" style="border-radius: 8px;">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Username</label>
                        <input type="text" name="school_owner_username" class="form-control" placeholder="Auto-generated if left empty" value="{{ old('school_owner_username') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-8 form-group">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="font-weight-semibold mb-0" style="color: #10223D;">Password Provisioning</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="so_auto_pass" checked onchange="toggleCustomPass('so')">
                                <label class="custom-control-label font-size-xs font-weight-bold" for="so_auto_pass" style="color: #059669; cursor: pointer;">
                                    Auto-generate strong cryptosecure password
                                </label>
                            </div>
                        </div>
                        <div id="so_custom_pass_wrap" style="display: none;">
                            <div class="input-group">
                                <input type="password" name="school_owner_password" id="so_password_input" class="form-control" placeholder="Enter custom password (min 8 chars)" style="border-radius: 8px 0 0 8px;">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassVisibility('so_password_input')">
                                        <i class="icon-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="so_auto_pass_preview" class="p-2 rounded font-size-xs" style="background: #F1F5F9; color: #475569; border: 1px dashed #CBD5E1;">
                            <i class="icon-lock mr-1 text-success"></i> A high-entropy password (e.g. <code>Lumora#XXXX78</code>) will be generated and printed inside the official email draft.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- SECTION 3: ACCOUNT MANAGER (BURSAR) CREDENTIALS                  -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div class="card mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
            <div class="card-header py-3 px-4" style="background: #FFFDF8; border-bottom: 2px solid #4E0D1B;">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 font-weight-bold" style="font-size: 16px; color: #10223D;">
                        <i class="icon-user-lock mr-2" style="color: #4E0D1B;"></i> Part 3: Account Manager (Bursar / Operations Head) Credentials
                    </h5>
                    <span class="badge px-3 py-1 font-weight-bold" style="background: rgba(78, 13, 27, 0.1); color: #4E0D1B; border: 1px solid rgba(78, 13, 27, 0.2); font-size: 11px;">
                        Operational Cadre Clearance &bull; Student Management &amp; Fee Hub
                    </span>
                </div>
            </div>
            <div class="card-body p-4" style="background: #FFFFFF;">
                <div class="alert alert-light p-3 mb-3" style="background: #FAF6F0; border-left: 4px solid #4E0D1B; font-size: 12.5px; color: #475569;">
                    <i class="icon-shield-notice mr-1" style="color: #4E0D1B;"></i> <strong>Zero Credential Hijacking:</strong> The Account Manager operates daily admissions, bulk CSV imports, fee collections, and staff logins, but is strictly quarantined from altering School Owner credentials.
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Account Manager Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_manager_name" class="form-control" required placeholder="e.g. Rajesh Kumar Verma" value="{{ old('account_manager_name') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Official Email (Login ID) <span class="text-danger">*</span></label>
                        <input type="email" name="account_manager_email" class="form-control" required placeholder="e.g. bursar@singhaniaschool.org" value="{{ old('account_manager_email') }}" style="border-radius: 8px;">
                        <small class="text-muted">Must be distinct from proprietor email.</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="account_manager_phone" class="form-control" required placeholder="e.g. 9812345678 (10 digits)" value="{{ old('account_manager_phone') }}" style="border-radius: 8px;">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold" style="color: #10223D;">Username</label>
                        <input type="text" name="account_manager_username" class="form-control" placeholder="Auto-generated if left empty" value="{{ old('account_manager_username') }}" style="border-radius: 8px;">
                    </div>
                    <div class="col-md-8 form-group">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="font-weight-semibold mb-0" style="color: #10223D;">Password Provisioning</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="am_auto_pass" checked onchange="toggleCustomPass('am')">
                                <label class="custom-control-label font-size-xs font-weight-bold" for="am_auto_pass" style="color: #059669; cursor: pointer;">
                                    Auto-generate strong cryptosecure password
                                </label>
                            </div>
                        </div>
                        <div id="am_custom_pass_wrap" style="display: none;">
                            <div class="input-group">
                                <input type="password" name="account_manager_password" id="am_password_input" class="form-control" placeholder="Enter custom password (min 8 chars)" style="border-radius: 8px 0 0 8px;">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassVisibility('am_password_input')">
                                        <i class="icon-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="am_auto_pass_preview" class="p-2 rounded font-size-xs" style="background: #F1F5F9; color: #475569; border: 1px dashed #CBD5E1;">
                            <i class="icon-lock mr-1 text-success"></i> A secure password (e.g. <code>Bursar#XXXX42</code>) will be generated and included in the School Owner's executive dossier email.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- SUBMIT ACTION BAR                                                 -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div class="card border-0 shadow-sm mb-5" style="border-radius: 14px; background: #FAF6F0; border: 1.5px solid #D5AF62;">
            <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                <div>
                    <h6 class="font-weight-bold mb-1" style="color: #10223D;">Ready to Provision Institutional Workspace?</h6>
                    <p class="text-muted mb-0 font-size-sm">Clicking the button below commits all campus records, provisions dual credentials, and drafts the official credentials email.</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <a href="{{ route('software_owner.organizations') }}" class="btn btn-outline-dark font-weight-bold px-4 py-2" style="border-radius: 10px; font-size: 13.5px; background: #FFFFFF; border-color: #ECE4D8; color: #10223D;">
                        Cancel
                    </a>
                    <button type="submit" id="submitOnboardBtn" class="btn btn-navy-teacher font-weight-bold px-4 py-2 shadow" style="border-radius: 10px; font-size: 14px; background: #10223D; color: #FAF6F0; border: none;">
                        <i class="icon-check mr-2 text-warning"></i> Provision Institution &amp; Issue Dual Credentials &rarr;
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    function previewOnboardLogo(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var img = document.getElementById('onboardLogoImg');
                img.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function toggleCustomPass(cadre) {
        var isChecked = document.getElementById(cadre + '_auto_pass').checked;
        var customWrap = document.getElementById(cadre + '_custom_pass_wrap');
        var previewWrap = document.getElementById(cadre + '_auto_pass_preview');
        var passInput = document.getElementById(cadre + '_password_input');

        if (isChecked) {
            customWrap.style.display = 'none';
            previewWrap.style.display = 'block';
            passInput.value = '';
            passInput.removeAttribute('required');
        } else {
            customWrap.style.display = 'block';
            previewWrap.style.display = 'none';
            passInput.setAttribute('required', 'required');
            passInput.focus();
        }
    }

    function togglePassVisibility(inputId) {
        var input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
        } else {
            input.type = 'password';
        }
    }

    function loadDistrictsForOnboarding(stateId) {
        var districtSelect = document.getElementById('onboard_district_select');
        var cityInput = document.getElementById('onboard_city_input');
        
        districtSelect.innerHTML = '<option value="">Loading districts...</option>';

        if (!stateId) {
            districtSelect.innerHTML = '<option value="">-- Select State First --</option>';
            return;
        }

        var url = '{{ route("get_lga", ":id") }}'.replace(':id', stateId);

        fetch(url)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                districtSelect.innerHTML = '<option value="">-- Select District --</option>';
                data.forEach(function(item) {
                    var opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    districtSelect.appendChild(opt);
                });

                // Auto-sync city if district is chosen
                districtSelect.onchange = function() {
                    var selectedText = districtSelect.options[districtSelect.selectedIndex].text;
                    if (districtSelect.value && (!cityInput.value || cityInput.value === 'City')) {
                        cityInput.value = selectedText;
                    }
                };
            })
            .catch(function(err) {
                console.error("Failed to load districts:", err);
                districtSelect.innerHTML = '<option value="">-- Manual District Entry Below --</option>';
            });
    }

    // Auto-load districts if state is pre-selected (e.g. on validation reload)
    document.addEventListener('DOMContentLoaded', function() {
        var stateSelect = document.getElementById('onboard_state_select');
        if (stateSelect && stateSelect.value) {
            loadDistrictsForOnboarding(stateSelect.value);
        }
    });
</script>
@endsection
