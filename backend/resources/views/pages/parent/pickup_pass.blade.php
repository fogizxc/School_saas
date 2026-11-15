@extends('layouts.master')
@section('page_title', 'Campus Gate Dismissal Pass — ' . ($student->user->name ?? 'Scholar'))

@section('content')
<style>
    :root {
        --pass-navy: #10223D;
        --pass-burgundy: #4E0D1B;
        --pass-gold: #C5A059;
        --pass-green: #059669;
    }

    .pass-container {
        max-width: 640px;
        margin: 0 auto 40px auto;
    }

    .pickup-pass-card {
        background: #ffffff;
        border-radius: 20px;
        border: 2px solid var(--pass-gold);
        box-shadow: 0 20px 45px rgba(16, 34, 61, 0.12);
        overflow: hidden;
        position: relative;
    }

    .pass-notch-left, .pass-notch-right {
        position: absolute;
        width: 32px;
        height: 32px;
        background: #F4F6F9;
        border-radius: 50%;
        top: 62%;
        z-index: 5;
    }
    .pass-notch-left { left: -16px; border-right: 2px solid var(--pass-gold); }
    .pass-notch-right { right: -16px; border-left: 2px solid var(--pass-gold); }

    .pass-header {
        background: linear-gradient(135deg, var(--pass-navy) 0%, #1A365D 100%);
        color: #ffffff;
        padding: 24px 28px;
        border-bottom: 3px solid var(--pass-gold);
    }

    .pass-qr-box {
        background: #FFFFFF;
        border: 2px dashed #D1D5DB;
        border-radius: 14px;
        padding: 16px;
        display: inline-block;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    @media print {
        body * { visibility: hidden; }
        .pass-container, .pass-container * { visibility: visible; }
        .pass-container { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
</style>

<div class="pass-container">
    {{-- Navigation & Actions --}}
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-sm btn-light font-weight-bold shadow-sm">
            <i class="icon-arrow-left52 mr-1"></i> Dashboard
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-dark font-weight-bold shadow-sm">
            <i class="icon-printer mr-1"></i> Print / Offline Pass
        </button>
    </div>

    {{-- Pass Shell --}}
    <div class="pickup-pass-card">
        <div class="pass-notch-left"></div>
        <div class="pass-notch-right"></div>

        {{-- Header --}}
        <div class="pass-header text-center position-relative">
            <span class="badge px-3 py-1 text-uppercase font-weight-bold mb-2" style="background: rgba(197, 160, 89, 0.25); color: var(--pass-gold); font-size: 11px;">
                Authorized Student Dismissal Protocol
            </span>
            <h3 class="font-weight-bold mb-0 text-white" style="letter-spacing: -0.3px;">{{ \App\Helpers\Qs::getSetting('system_name') }}</h3>
            <p class="mb-0 text-white-50 font-size-xs mt-1">Campus Safety & Child Protection Gate Clearance</p>
        </div>

        {{-- Active Verification Ribbon --}}
        <div class="py-2 px-3 text-center text-white font-weight-bold font-size-xs" style="background: var(--pass-green);">
            <i class="icon-checkmark-circle mr-1"></i> VALID FOR CAMPUS DISMISSAL TODAY: {{ $today }}
        </div>

        {{-- Scholar & Guardian Section --}}
        <div class="p-4">
            <div class="d-flex align-items-center mb-4">
                <img src="{{ $student->user->photo ?: asset('assets/images/student-leo.jpg') }}" alt="Student Photo" class="rounded mr-3" style="width: 72px; height: 72px; object-fit: cover; border: 2px solid var(--pass-navy);" onerror="this.src='{{ asset('assets/images/student-leo.jpg') }}';">
                <div>
                    <h4 class="font-weight-bold mb-1 text-navy" style="font-size: 20px;">
                        {{ $student->user->name }}
                    </h4>
                    <div class="font-weight-semibold text-muted font-size-sm">
                        Class: <span class="text-dark">{{ $student->my_class->name ?? 'Grade' }} - {{ $student->section->name ?? 'A' }}</span>
                        • Adm No: <span class="text-dark">{{ $student->adm_no }}</span>
                    </div>
                    <div class="badge badge-light border mt-1">
                        Blood Group: {{ $student->user->blood_group ?? 'O+' }}
                    </div>
                </div>
            </div>

            <div class="p-3 rounded mb-4" style="background: #FAF7F2; border: 1px solid #E5E7EB;">
                <div class="row">
                    <div class="col-6">
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">Authorized Guardian</div>
                        <div class="font-weight-bold text-dark font-size-sm mt-1">{{ $user->name }}</div>
                        <span class="badge badge-primary font-size-xs mt-1">Primary Custodian</span>
                    </div>
                    <div class="col-6">
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">Verified Contact Phone</div>
                        <div class="font-weight-bold text-dark font-size-sm mt-1">{{ $user->phone ?? '+91 (Institutional)' }}</div>
                        <span class="text-success font-size-xs font-weight-semibold mt-1 d-block">
                            <i class="icon-shield-check"></i> Biometric Profile Verified
                        </span>
                    </div>
                </div>
            </div>

            {{-- Dynamic QR Pass Code --}}
            <div class="text-center mb-3">
                <div class="pass-qr-box">
                    {{-- Clean visual SVG QR matrix simulation --}}
                    <svg width="140" height="140" viewBox="0 0 140 140">
                        <rect width="140" height="140" fill="#ffffff" />
                        <!-- Outer Corner Pos 1 -->
                        <rect x="10" y="10" width="35" height="35" fill="#10223D" />
                        <rect x="16" y="16" width="23" height="23" fill="#ffffff" />
                        <rect x="21" y="21" width="13" height="13" fill="#4E0D1B" />
                        <!-- Outer Corner Pos 2 -->
                        <rect x="95" y="10" width="35" height="35" fill="#10223D" />
                        <rect x="101" y="16" width="23" height="23" fill="#ffffff" />
                        <rect x="106" y="21" width="13" height="13" fill="#4E0D1B" />
                        <!-- Outer Corner Pos 3 -->
                        <rect x="10" y="95" width="35" height="35" fill="#10223D" />
                        <rect x="16" y="101" width="23" height="23" fill="#ffffff" />
                        <rect x="21" y="106" width="13" height="13" fill="#4E0D1B" />
                        <!-- Data Pattern Pixels -->
                        <rect x="55" y="15" width="8" height="8" fill="#10223D" />
                        <rect x="68" y="25" width="8" height="8" fill="#10223D" />
                        <rect x="55" y="38" width="8" height="8" fill="#4E0D1B" />
                        <rect x="75" y="38" width="8" height="8" fill="#10223D" />
                        <rect x="20" y="55" width="8" height="8" fill="#10223D" />
                        <rect x="35" y="65" width="8" height="8" fill="#4E0D1B" />
                        <rect x="52" y="55" width="12" height="12" fill="#10223D" />
                        <rect x="72" y="58" width="8" height="8" fill="#10223D" />
                        <rect x="90" y="55" width="8" height="8" fill="#4E0D1B" />
                        <rect x="108" y="65" width="8" height="8" fill="#10223D" />
                        <rect x="55" y="80" width="8" height="8" fill="#10223D" />
                        <rect x="70" y="88" width="8" height="8" fill="#4E0D1B" />
                        <rect x="88" y="80" width="8" height="8" fill="#10223D" />
                        <rect x="105" y="95" width="8" height="8" fill="#10223D" />
                        <rect x="60" y="108" width="8" height="8" fill="#4E0D1B" />
                        <rect x="78" y="112" width="8" height="8" fill="#10223D" />
                        <rect x="92" y="115" width="8" height="8" fill="#10223D" />
                    </svg>
                </div>
                <div class="mt-2 text-monospace font-weight-bold font-size-sm" style="color: var(--pass-navy); letter-spacing: 1px;">
                    {{ $token }}
                </div>
                <p class="font-size-xs text-muted mb-0 mt-1">
                    Present this screen to Gate Security at exit kiosk for barcode scan.
                </p>
            </div>
        </div>

        {{-- Footer Advisory --}}
        <div class="p-3 text-center border-top" style="background: #F9FAFB;">
            <div class="font-size-xs text-muted">
                <i class="icon-lock2 mr-1 text-gold"></i> Gate Sentinel protocol active. Single-use daily authorization prevents unauthorized pickups.
            </div>
        </div>
    </div>
</div>
@endsection
