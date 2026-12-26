@extends('layouts.master')
@section('page_title', 'School Identity, Branding & Signatures')

@section('page_actions')
    <a href="{{ route('owner.whatsapp_settings') }}" class="btn btn-sm font-weight-bold shadow-sm" style="background: #128C7E; color: #FFFFFF; border-radius: 8px;">
        <i class="icon-bubbles4 mr-1"></i> WhatsApp Meta BYOK Settings &rarr;
    </a>
@endsection

@section('content')
<style>
    :root {
        --lumora-navy: #10223D;
        --lumora-cream: #F5F0E6;
        --lumora-burgundy: #4E0D1B;
        --lumora-grey: #D8DCE2;
        --lumora-gold: #D5AF62;
    }

    .lumora-header-card {
        background: #FFFFFF;
        color: var(--lumora-navy);
        border-radius: 12px;
        border: 1.5px solid #E2E8F0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .btn-lumora-primary {
        background: var(--lumora-navy);
        color: #ffffff;
        font-weight: 700;
        border-radius: 8px;
        padding: 10px 24px;
        border: 1px solid var(--lumora-navy);
        transition: all 0.2s ease;
    }

    .btn-lumora-primary:hover {
        background: #0A1628;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(16, 34, 61, 0.18);
    }

    .asset-preview-box {
        width: 100px;
        height: 100px;
        border-radius: 12px;
        border: 2px dashed #CBD5E1;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #FFFFFF;
        overflow: hidden;
        position: relative;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.03);
    }

    .sig-preview-box {
        width: 130px;
        height: 65px;
        border-radius: 10px;
        border: 1.5px dashed #CBD5E1;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #FFFFFF;
        overflow: hidden;
    }

    .watermark-simulation-card {
        position: relative;
        background: #FFFFFF;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        padding: 24px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05);
    }

    .watermark-simulation-bg {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 170px;
        height: 170px;
        opacity: {{ Qs::getSchoolWatermarkOpacity($school) }};
        pointer-events: none;
        z-index: 1;
        object-fit: contain;
        transition: opacity 0.2s ease;
    }

    .color-chip {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: inline-block;
        cursor: pointer;
        border: 2px solid #FFFFFF;
        box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        transition: transform 0.15s ease;
    }
    .color-chip:hover {
        transform: scale(1.15);
    }
</style>

@include('pages.school_owner.partials.alerts')

<div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF;">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge px-2 py-1 mr-2 text-uppercase font-weight-bold" style="background: #F1F5F9; color: #475569; font-size: 11px; border: 1px solid #E2E8F0; border-radius: 6px;">
                    Institutional Identity &amp; Branding Studio
                </span>
                <span class="text-muted font-size-xs">&bull; Multi-Tenant Isolated</span>
            </div>
            <h2 class="font-weight-bold mb-1" style="color: var(--lumora-navy); letter-spacing: -0.5px;">
                {{ $school->name }}
            </h2>
            <p class="mb-0 text-muted font-size-sm">
                <em>{{ $school->motto ? '“' . $school->motto . '”' : '“Knowledge, Integrity & Excellence”' }}</em> &bull; Code: {{ $school->code ?: 'N/A' }}
            </p>
        </div>
        <div class="mt-3 mt-md-0 d-flex align-items-center flex-wrap">
            <span class="badge px-3 py-2 text-uppercase font-weight-bold mr-2" style="background: #F8FAFC; color: #334155; font-size: 12px; border-radius: 8px; border: 1px solid #E2E8F0;">
                {{ $school->affiliation_code ?: 'Council Accredited' }}
            </span>
            <span class="badge px-3 py-2 text-uppercase font-weight-bold" style="background: {{ $school->status === 'active' ? '#ECFDF5' : '#FFFBEB' }}; color: {{ $school->status === 'active' ? '#065F46' : '#92400E' }}; border: 1px solid {{ $school->status === 'active' ? '#A7F3D0' : '#FDE68A' }}; font-size: 12px; border-radius: 8px;">
                {{ strtoupper($school->status ?? 'ACTIVE') }}
            </span>
        </div>
    </div>
</div>

{{-- Hidden Form for Dedicated Asset Removal Actions --}}
<form id="removeAssetForm" method="POST" action="" style="display: none;">
    @csrf
</form>

<form method="POST" action="{{ request()->routeIs('owner.*') ? route('owner.settings.update') : route('school.settings.update') }}" enctype="multipart/form-data" id="schoolSettingsForm">
    @csrf
    @method('PUT')

    <div class="row">
        {{-- Left Column: Identity, Logos & Digital Signatures --}}
        <div class="col-lg-7">

            {{-- 1. Official School Crest --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-shield-check mr-2" style="color: var(--lumora-gold);"></i> Official School Crest
                    </h5>
                    @if($school->logo)
                        <span class="badge badge-success px-2 py-1 font-weight-bold font-size-xs">
                            <i class="icon-checkmark-circle mr-1"></i> Custom Crest Active
                        </span>
                    @else
                        <span class="badge badge-light text-muted px-2 py-1 font-weight-bold font-size-xs border">
                            <i class="icon-shield mr-1"></i> Standard Application Asset
                        </span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div class="asset-preview-box">
                                <img id="logoPreviewImg" src="{{ Qs::getSchoolLogoUrl($school) }}" alt="School Logo" style="max-width: 90%; max-height: 90%; object-fit: contain;">
                            </div>
                        </div>
                        <div class="col">
                            <label class="font-weight-bold mb-1" style="color: var(--lumora-navy); font-size: 14px;">
                                Official School Crest
                            </label>
                            @if(Qs::userIsSoftwareOwner() || Qs::userIsSuperAdmin())
                                <input type="file" name="logo" id="logoFileInput" class="form-control-file" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp">
                                <small class="text-muted d-block mt-1">Recommended: Square PNG with transparent background (min 400x400px, max 2MB).</small>

                                @if($school->logo)
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold shadow-sm py-1 px-2" onclick="confirmAssetRemoval('logo', 'Official School Crest')">
                                            <i class="icon-trash mr-1"></i> Remove Logo (Revert to Default)
                                        </button>
                                    </div>
                                @endif
                            @else
                                <div class="p-3 rounded mt-2" style="background: #F8FAFC; border: 1.5px solid #E2E8F0; font-size: 12px; color: #475569;">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="icon-lock2 mr-2 text-muted"></i>
                                        <strong style="color: var(--lumora-navy); font-size: 12.5px;">Application Brand Asset Protection</strong>
                                    </div>
                                    <span>The official application logo and institutional crest are standardized application assets and cannot be altered by school accounts.</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if(Qs::userIsSoftwareOwner() || Qs::userIsSuperAdmin())
                        <div class="row align-items-center pt-3 border-top mt-3">
                            <div class="col-auto">
                                <div style="width: 50px; height: 50px; border-radius: 8px; border: 1.5px dashed #CBD5E1; display: flex; align-items: center; justify-content: center; background: #FAF6F0;">
                                    <img id="faviconPreviewImg" src="{{ Qs::getSchoolFaviconUrl($school) }}" alt="Favicon" style="width: 32px; height: 32px; object-fit: contain;">
                                </div>
                            </div>
                            <div class="col">
                                <label class="font-weight-bold mb-0" style="color: var(--lumora-navy); font-size: 13px;">
                                    Browser Tab Favicon (Platform Admin Only)
                                </label>
                                <input type="file" name="favicon" id="faviconFileInput" class="form-control-file mt-1" accept="image/x-icon,image/png,image/svg+xml">
                                <small class="text-muted d-block">Appears on browser tabs across all portals (ICO/PNG, 32x32px or 64x64px).</small>

                                @if($school->favicon)
                                    <div class="mt-1">
                                        <button type="button" class="btn btn-sm btn-link text-danger font-weight-bold p-0" onclick="confirmAssetRemoval('favicon', 'Browser Favicon')">
                                            <i class="icon-trash mr-1"></i> Remove Favicon
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 2. Executive Digital Signatures & Institutional Seal Stamp --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-pencil7 mr-2" style="color: var(--lumora-burgundy);"></i> Digital Signatures &amp; Institutional Stamp
                    </h5>
                    <small class="text-muted">Signatures and seals are automatically rendered on official marksheets, fee receipts, and certificates.</small>
                </div>
                <div class="card-body p-4">
                    {{-- Principal Signature --}}
                    <div class="row align-items-center mb-3 pb-3 border-bottom">
                        <div class="col-auto">
                            <div class="sig-preview-box">
                                @if($school->principal_signature)
                                    <img src="{{ $school->principal_signature }}" alt="Principal Sig" style="max-width: 90%; max-height: 90%; object-fit: contain;">
                                @else
                                    <span class="text-muted font-size-xs font-italic">No Signature</span>
                                @endif
                            </div>
                        </div>
                        <div class="col">
                            <label class="font-weight-semibold mb-0" style="color: var(--lumora-navy); font-size: 13.5px;">
                                Principal / Head of School Signature
                            </label>
                            <input type="file" name="principal_signature" class="form-control-file mt-1" accept="image/png,image/jpeg,image/svg+xml">
                            <small class="text-muted d-block">Transparent PNG recommended. Rendered on Marksheets &amp; Certificates.</small>

                            @if($school->principal_signature)
                                <button type="button" class="btn btn-sm btn-link text-danger font-weight-bold p-0 mt-1" onclick="confirmAssetRemoval('principal_signature', 'Principal Signature')">
                                    <i class="icon-trash mr-1"></i> Remove Signature
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Bursar / Accountant Signature --}}
                    <div class="row align-items-center mb-3 pb-3 border-bottom">
                        <div class="col-auto">
                            <div class="sig-preview-box">
                                @if($school->bursar_signature)
                                    <img src="{{ $school->bursar_signature }}" alt="Bursar Sig" style="max-width: 90%; max-height: 90%; object-fit: contain;">
                                @else
                                    <span class="text-muted font-size-xs font-italic">No Signature</span>
                                @endif
                            </div>
                        </div>
                        <div class="col">
                            <label class="font-weight-semibold mb-0" style="color: var(--lumora-navy); font-size: 13.5px;">
                                Bursar / Financial Officer Signature
                            </label>
                            <input type="file" name="bursar_signature" class="form-control-file mt-1" accept="image/png,image/jpeg,image/svg+xml">
                            <small class="text-muted d-block">Rendered on official Fee Receipt Vouchers &amp; Clearance Dockets.</small>

                            @if($school->bursar_signature)
                                <button type="button" class="btn btn-sm btn-link text-danger font-weight-bold p-0 mt-1" onclick="confirmAssetRemoval('bursar_signature', 'Bursar Signature')">
                                    <i class="icon-trash mr-1"></i> Remove Signature
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Institutional Stamp / Seal --}}
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div class="sig-preview-box" style="width: 80px; height: 80px; border-radius: 50%;">
                                @if($school->seal_stamp)
                                    <img src="{{ $school->seal_stamp }}" alt="Stamp Seal" style="max-width: 90%; max-height: 90%; object-fit: contain;">
                                @else
                                    <span class="text-muted font-size-xs font-italic">No Stamp</span>
                                @endif
                            </div>
                        </div>
                        <div class="col">
                            <label class="font-weight-semibold mb-0" style="color: var(--lumora-navy); font-size: 13.5px;">
                                Official School Rubber Stamp / Embossed Seal
                            </label>
                            <input type="file" name="seal_stamp" class="form-control-file mt-1" accept="image/png,image/jpeg,image/svg+xml">
                            <small class="text-muted d-block">Overlaid onto official documents, transfer certificates, and hall tickets.</small>

                            @if($school->seal_stamp)
                                <button type="button" class="btn btn-sm btn-link text-danger font-weight-bold p-0 mt-1" onclick="confirmAssetRemoval('seal_stamp', 'Institutional Stamp')">
                                    <i class="icon-trash mr-1"></i> Remove Stamp
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. School Profile & Accreditation Information --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-vcard mr-2" style="color: var(--lumora-burgundy);"></i> School Profile &amp; Accreditation Details
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label class="font-weight-semibold">School Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-lg font-weight-semibold" required value="{{ old('name', $school->name) }}" placeholder="e.g. St. Xavier International Academy">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Board Affiliation / Code</label>
                            <input type="text" name="affiliation_code" class="form-control form-control-lg" value="{{ old('affiliation_code', $school->affiliation_code) }}" placeholder="e.g. CBSE/AFF/2130842">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-semibold">Official School Motto / Tagline</label>
                        <input type="text" name="motto" class="form-control" value="{{ old('motto', $school->motto) }}" placeholder="e.g. Lux et Veritas (Light and Truth)">
                        <small class="text-muted">Displayed directly below the school crest on marksheets, admit cards, and certificates.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Official Website</label>
                            <input type="text" name="website" class="form-control" value="{{ old('website', $school->website) }}" placeholder="https://stxavier.edu">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Official Registry Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $school->email) }}" placeholder="principal@stxavier.edu">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Official Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $school->phone) }}" placeholder="+91 98765 43210">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-semibold">Campus Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Full street address and educational block">{{ old('address', $school->address) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">City</label>
                            <input type="text" name="city" class="form-control" value="{{ old('city', $school->city) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">State / Province</label>
                            <input type="text" name="state" class="form-control" value="{{ old('state', $school->state) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-semibold">Postal / PIN Code</label>
                            <input type="text" name="postal_code" class="form-control" value="{{ old('postal_code', $school->postal_code) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Watermark Controls, Theme Colors & Policies --}}
        <div class="col-lg-5">

            {{-- 4. Watermark & Anti-Counterfeiting Security Controls --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-eye mr-2" style="color: var(--lumora-gold);"></i> Watermark &amp; Security Controls
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="form-group mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="font-weight-semibold mb-0">Watermark Opacity</label>
                            <span class="badge badge-light border font-weight-bold" id="opacityValueBadge">
                                {{ $school->watermark_opacity ?: 6 }}%
                            </span>
                        </div>
                        <input type="range" name="watermark_opacity" id="watermarkOpacityRange" class="custom-range" min="2" max="25" value="{{ $school->watermark_opacity ?: 6 }}">
                        <small class="text-muted d-block mt-1">Recommended: 5% to 8% for clean printing without obscuring text.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold">Security Diagonal Watermark Text</label>
                        <input type="text" name="watermark_text" class="form-control" value="{{ old('watermark_text', $school->watermark_text) }}" placeholder="e.g. OFFICIAL ACADEMIC TRANSCRIPT">
                        <small class="text-muted">Optional background security banner across printed examination sheets.</small>
                    </div>

                    {{-- Live Simulation Box --}}
                    <label class="font-weight-bold text-muted font-size-xs text-uppercase tracking-wider mb-2">
                        Live Document Watermark Preview
                    </label>
                    <div class="watermark-simulation-card" id="simulationCardContainer">
                        <img id="simulationWatermarkImg" src="{{ Qs::getSchoolLogoUrl($school) }}" class="watermark-simulation-bg" alt="Watermark Simulation">
                        <div id="simulationWatermarkText" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg); font-size: 18px; font-weight: 800; color: #1E293B; opacity: {{ (float)Qs::getSchoolWatermarkOpacity($school) * 1.5 }}; pointer-events: none; z-index: 1; text-transform: uppercase; white-space: nowrap; letter-spacing: 2px; transition: opacity 0.15s ease;">
                            {{ old('watermark_text', $school->watermark_text ?: 'OFFICIAL ACADEMIC TRANSCRIPT') }}
                        </div>
                        <div style="position: relative; z-index: 2;">
                            <div class="d-flex align-items-center justify-content-between pb-2 border-bottom mb-2">
                                <div class="d-flex align-items-center">
                                    <img id="simulationCrestImg" src="{{ Qs::getSchoolLogoUrl($school) }}" width="36" height="36" alt="Crest" style="object-fit: contain; margin-right: 10px;">
                                    <div>
                                        <div class="font-weight-bold font-size-sm" style="color: var(--lumora-navy);">{{ $school->name }}</div>
                                        <div class="font-size-xs text-muted">{{ $school->affiliation_code ?: 'Council Board Accredited' }}</div>
                                    </div>
                                </div>
                                <span class="badge badge-warning text-dark font-weight-bold font-size-xs" style="background: #FDE68A;">
                                    VERIFIED
                                </span>
                            </div>
                            <div class="text-center py-2">
                                <div class="font-weight-semibold font-size-xs text-muted" style="letter-spacing: 1px;">&mdash; OFFICIAL MARKSHEET BODY &mdash;</div>
                                <div class="font-size-xs text-muted mt-1">Scores, attendance, and cumulative GPA are rendered over the watermark.</div>
                            </div>
                            <div class="d-flex justify-content-between align-items-end pt-2 border-top mt-2">
                                <div>
                                    <div style="font-size: 9px; color: #888;">HEAD OF SCHOOL</div>
                                    @if($school->principal_signature)
                                        <img src="{{ $school->principal_signature }}" height="24" alt="Sig">
                                    @else
                                        <div style="height: 24px; border-bottom: 1px dashed #bbb; width: 80px;"></div>
                                    @endif
                                </div>
                                @if($school->seal_stamp)
                                    <img src="{{ $school->seal_stamp }}" width="34" height="34" alt="Stamp" style="object-fit: contain;">
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. Institutional Theme Colors (White-Labeling) --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-paint-format mr-2" style="color: var(--lumora-burgundy);"></i> School Primary Accent Color
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold">Signature Brand Color (Hex Code)</label>
                        <div class="input-group">
                            <input type="color" id="themeColorPicker" class="form-control" style="max-width: 60px; height: 42px; padding: 2px;" value="{{ $school->theme_color ?: '#10223D' }}" onchange="syncThemeColor(this.value)">
                            <input type="text" name="theme_color" id="themeColorHex" class="form-control font-weight-bold" value="{{ $school->theme_color ?: '#10223D' }}" placeholder="#10223D">
                        </div>
                        <small class="text-muted d-block mt-1">Accent color for document banners, student ID cards, and portal badge trims.</small>
                    </div>

                    <label class="font-weight-semibold font-size-xs text-muted text-uppercase">Curated Palettes:</label>
                    <div class="d-flex align-items-center gap-2">
                        <span class="color-chip mr-2" style="background: #10223D;" onclick="setThemeColor('#10223D')" title="Royal Navy"></span>
                        <span class="color-chip mr-2" style="background: #4E0D1B;" onclick="setThemeColor('#4E0D1B')" title="Crimson Burgundy"></span>
                        <span class="color-chip mr-2" style="background: #064E3B;" onclick="setThemeColor('#064E3B')" title="Forest Emerald"></span>
                        <span class="color-chip mr-2" style="background: #0F172A;" onclick="setThemeColor('#0F172A')" title="Oxford Slate"></span>
                        <span class="color-chip mr-2" style="background: #3B0764;" onclick="setThemeColor('#3B0764')" title="Imperial Purple"></span>
                        <span class="color-chip" style="background: #9A3412;" onclick="setThemeColor('#9A3412')" title="Warm Mahogany"></span>
                    </div>
                </div>
            </div>

            {{-- 6. Academic Calendar & Controls --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-calendar52 mr-2" style="color: var(--lumora-burgundy);"></i> Academic Calendar &amp; Controls
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="form-group">
                        <label class="font-weight-semibold">Current Academic Session <span class="text-danger">*</span></label>
                        <input type="text" name="current_session" class="form-control" required value="{{ old('current_session', $school->current_session ?? $settings['current_session'] ?? '2026-2027') }}" placeholder="2026-2027">
                        <small class="text-muted">Format: YYYY-YYYY (e.g. 2026-2027).</small>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-semibold">Term Begins Date</label>
                        <input type="text" name="term_begins" class="form-control" value="{{ old('term_begins', $settings['term_begins'] ?? '') }}" placeholder="DD/MM/YYYY">
                    </div>

                    <div class="form-group">
                        <label class="font-weight-semibold">Term Ends Date</label>
                        <input type="text" name="term_ends" class="form-control" value="{{ old('term_ends', $settings['term_ends'] ?? '') }}" placeholder="DD/MM/YYYY">
                    </div>

                    <div class="p-3 rounded my-3" style="background: #F5F0E6; color: var(--lumora-navy); border: 1px solid rgba(197, 168, 128, 0.4);">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="lock_exam" name="lock_exam" value="1" {{ (!empty($settings['lock_exam']) && $settings['lock_exam'] == 1) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-semibold" for="lock_exam">
                                Lock Exam Marks Entry
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1 pl-4">When enabled, teachers cannot submit or alter examination marks across this institution.</small>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm p-4 text-right mb-4" style="border-radius: 12px; border: 1.5px solid #E2E8F0;">
                <button type="submit" class="btn btn-lumora-primary btn-block py-2 font-weight-bold" style="font-size: 15px;">
                    <i class="icon-check mr-2"></i> Save School Identity &amp; Branding
                </button>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Live Client-side Image Preview
    var logoInput = document.getElementById('logoFileInput');
    if (logoInput) {
        logoInput.addEventListener('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(event) {
                    var previewImg = document.getElementById('logoPreviewImg');
                    var simulationWm = document.getElementById('simulationWatermarkImg');
                    var simulationCrest = document.getElementById('simulationCrestImg');
                    if (previewImg) previewImg.src = event.target.result;
                    if (simulationWm) simulationWm.src = event.target.result;
                    if (simulationCrest) simulationCrest.src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Watermark Opacity Slider Real-Time Preview
    var opacityRange = document.getElementById('watermarkOpacityRange');
    function applyWatermarkOpacity(val) {
        var num = parseInt(val, 10) || 6;
        var badge = document.getElementById('opacityValueBadge');
        if (badge) badge.innerText = num + '%';
        var simulationWm = document.getElementById('simulationWatermarkImg');
        if (simulationWm) {
            simulationWm.style.setProperty('opacity', (num / 100), 'important');
        }
        var simulationText = document.getElementById('simulationWatermarkText');
        if (simulationText) {
            simulationText.style.setProperty('opacity', Math.min(0.85, (num / 100) * 2.2), 'important');
        }
    }

    if (opacityRange) {
        ['input', 'change'].forEach(function(evt) {
            opacityRange.addEventListener(evt, function(e) {
                applyWatermarkOpacity(e.target.value);
            });
        });
        // Initial sync on page load
        applyWatermarkOpacity(opacityRange.value);
    }

    var wmTextInput = document.querySelector('input[name="watermark_text"]');
    if (wmTextInput) {
        wmTextInput.addEventListener('input', function(e) {
            var simulationText = document.getElementById('simulationWatermarkText');
            if (simulationText) {
                simulationText.innerText = e.target.value || 'OFFICIAL ACADEMIC TRANSCRIPT';
            }
        });
    }

    // Theme Color Sync
    window.syncThemeColor = function(hex) {
        var input = document.getElementById('themeColorHex');
        if (input) input.value = hex;
    };
    window.setThemeColor = function(hex) {
        var picker = document.getElementById('themeColorPicker');
        var input = document.getElementById('themeColorHex');
        if (picker) picker.value = hex;
        if (input) input.value = hex;
    };

    // Confirmation for Asset Removal
    window.confirmAssetRemoval = function(assetKey, assetLabel) {
        if (confirm('Are you sure you want to remove this ' + assetLabel + '? Documents will revert to default institutional styling.')) {
            var form = document.getElementById('removeAssetForm');
            form.action = "{{ url('/school/settings/asset') }}/" + assetKey + "/remove";
            form.submit();
        }
    };
});
</script>
@endsection
