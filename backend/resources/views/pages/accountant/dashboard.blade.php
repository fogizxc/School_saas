@extends('layouts.master')
@section('page_title', 'Accountant Desk — Financial Overview')

@section('content')
{{-- 1. Top Section: Page Heading & Action Pills --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 pt-1">
    <div class="mb-3 mb-md-0">
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 27px; letter-spacing: -0.3px;">
            Bursary &amp; Accounts Desk — {{ Auth::user()->name }}
        </h2>
        <div style="color: #4B5563; font-size: 14.5px; font-weight: 500;">
            {{ Qs::getSetting('system_name') ?? 'School' }} &bull; Accounts &amp; Fee Collection Register
        </div>
    </div>

    {{-- Switcher / Status Pills (Matching Reference Image) --}}
    <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
        <div class="parent-child-pill active" title="Active Academic Session">
            <div class="parent-child-check-badge">
                <i class="icon-checkmark3" style="font-size: 9px;"></i>
            </div>
            <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #1B365D; border: 1.5px solid rgba(255, 255, 255, 0.4);">
                <i class="icon-calendar" style="font-size: 14px; color: #D5AF62;"></i>
            </div>
            <div class="text-left line-height-1">
                <div class="font-weight-bold" style="font-size: 13px; color: #FFFFFF;">
                    Session {{ $year }}
                </div>
                <div style="font-size: 10.5px; color: #94A3B8; margin-top: 2px;">
                    Active Fiscal Register
                </div>
            </div>
        </div>

        <a href="{{ route('accountant.daily_report') }}" class="parent-child-pill inactive" style="border: 1px solid #10223D; background: #FFFFFF; text-decoration: none;" title="End-of-Day Till Balancing & Cashier Register">
            <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #10223D; color: #D5AF62;">
                <i class="icon-file-spreadsheet" style="font-size: 13px;"></i>
            </div>
            <div class="text-left line-height-1">
                <div class="font-weight-bold text-dark" style="font-size: 13px;">
                    Daily Till Register
                </div>
                <div style="font-size: 10.5px; color: #6B7280; margin-top: 2px;">
                    Balancing & Audit Sheet
                </div>
            </div>
        </a>

        <button type="button" class="parent-child-pill inactive" style="border: 1px solid #10223D; background: #FFFFFF; cursor: pointer;" data-toggle="modal" data-target="#collectPaymentModal" title="Record Counter Payment">
            <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #4E0D1B; color: #FFFFFF;">
                <i class="icon-plus2" style="font-size: 13px;"></i>
            </div>
            <div class="text-left line-height-1">
                <div class="font-weight-bold text-dark" style="font-size: 13px;">
                    Counter Cashier
                </div>
                <div style="font-size: 10.5px; color: #6B7280; margin-top: 2px;">
                    Record Walk-in Payment
                </div>
            </div>
        </button>
    </div>
</div>

@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #ECFDF5; border-color: #10B981; color: #065F46; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i></span> {{ session('flash_success') }}
    </div>
@endif

@if(session('flash_danger'))
    <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FEF2F2; border-color: #EF4444; color: #991B1B; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i></span> {{ session('flash_danger') }}
    </div>
@endif

    {{-- Universal Segmented Mobile Tab Switcher (APK / Mobile Friendly) --}}
    <div class="lumora-mobile-tabs" data-lumora-target="accountantTabs">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview" data-tab="overview">
            <i class="icon-grid mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="collections" data-tab="collections">
            <i class="icon-alarm mr-1"></i> Defaulters
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="ledger" data-tab="ledger">
            <i class="icon-receipt mr-1"></i> Receipts
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="tasks" data-tab="tasks">
            <i class="icon-shield-check mr-1"></i> Tasks &amp; Audit
        </button>
    </div>

{{-- 2. Active Bursar Highlight Card (Matching Student Highlight Card in Reference Image) --}}
<div class="parent-highlight-card" data-lumora-tab="overview">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
        {{-- Officer Info --}}
        <div class="d-flex align-items-center mb-3 mb-md-0">
            <img src="{{ Auth::user()->photo ?: asset('assets/images/parent-sarah.jpg') }}" alt="{{ Auth::user()->name }}" class="rounded mr-3" style="width: 58px; height: 58px; object-fit: cover; border: 1px solid rgba(16, 34, 61, 0.15);" onerror="this.onerror=null;this.src='{{ asset('global_assets/images/user.png') }}';">
            <div>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 22px; letter-spacing: -0.2px;">
                    {{ Auth::user()->name }}
                </h4>
                <div style="color: #4B5563; font-size: 14px; font-weight: 500; margin-top: 2px;">
                    Office of the Bursar &bull; Chief Accountant
                </div>
            </div>
        </div>

        {{-- Metric Stats --}}
        <div class="d-flex align-items-center justify-content-between justify-content-md-end flex-wrap" style="gap: 28px;">
            {{-- Collection Rate --}}
            <div class="text-center text-md-left">
                <div style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Collection Rate</div>
                <div class="font-weight-bold" style="color: #10223D; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                    {{ $collection_rate }}%
                </div>
            </div>

            <div class="parent-stat-divider d-none d-md-block"></div>

            {{-- Total Revenue --}}
            <div class="text-center text-md-left">
                <div style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Session Collections</div>
                <div class="font-weight-bold" style="color: #10223D; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                    ₹{{ number_format($total_collected, 2) }}
                </div>
            </div>

            <div class="parent-stat-divider d-none d-md-block"></div>

            {{-- Verification Queue --}}
            <div class="text-center text-md-left">
                <div style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Verification Queue</div>
                <div class="font-weight-bold" style="color: {{ $pending_verifications_count > 0 ? '#B45309' : '#10223D' }}; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                    {{ $pending_verifications_count }} <span class="font-size-xs font-weight-semibold text-muted">Pending</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Channel Breakdown Strip --}}
<div class="row mb-4" data-lumora-tab="overview">
    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <div class="p-2 px-3 bg-white rounded border d-flex justify-content-between align-items-center shadow-sm">
            <div>
                <span class="font-size-xs text-muted text-uppercase font-weight-bold">Cash in Till</span>
                <div class="font-weight-bold text-success font-size-base">₹{{ number_format($cash_collected ?? 0, 2) }}</div>
            </div>
            <i class="icon-cash3 icon-2x text-success opacity-75"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <div class="p-2 px-3 bg-white rounded border d-flex justify-content-between align-items-center shadow-sm">
            <div>
                <span class="font-size-xs text-muted text-uppercase font-weight-bold">POS Terminal</span>
                <div class="font-weight-bold font-size-base" style="color: #D97706;">₹{{ number_format($pos_collected ?? 0, 2) }}</div>
            </div>
            <i class="icon-credit-card icon-2x opacity-75" style="color: #D97706;"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <div class="p-2 px-3 bg-white rounded border d-flex justify-content-between align-items-center shadow-sm">
            <div>
                <span class="font-size-xs text-muted text-uppercase font-weight-bold">Bank &amp; Online</span>
                <div class="font-weight-bold font-size-base" style="color: #10223D;">₹{{ number_format($bank_collected ?? 0, 2) }}</div>
            </div>
            <i class="icon-office icon-2x opacity-75" style="color: #10223D;"></i>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="p-2 px-3 bg-white rounded border d-flex justify-content-between align-items-center shadow-sm">
            <div>
                <span class="font-size-xs text-muted text-uppercase font-weight-bold">Concessions</span>
                <div class="font-weight-bold text-dark font-size-base">₹{{ number_format($total_concessions ?? 0, 2) }}</div>
            </div>
            <i class="icon-percent icon-2x text-muted opacity-75"></i>
        </div>
    </div>
</div>

{{-- 3. Bursar's Daily Fiscal Note (Matching Class Teacher's Daily Thought Card in Reference Image) --}}
<div class="card mb-4 lumora-thought-card position-relative" data-lumora-tab="overview" style="background: #FFFDF8; border: 1px solid #D5AF62; border-radius: 16px;">
    <!-- Floating quotation mark watermark -->
    <i class="icon-quotes-left position-absolute" style="top: 15px; right: 24px; font-size: 72px; opacity: 0.06; color: #D5AF62; pointer-events: none;"></i>

    <div class="card-body p-3 p-md-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62; border-radius: 20px;">
                    <i class="icon-stars mr-1"></i> Accounts Daily Note
                </span>
                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 20px;">
                    <i class="icon-shield-check mr-1"></i> Audit Compliance & Accuracy
                </span>
            </div>
            <div class="font-size-xs text-muted font-weight-semibold">
                <i class="icon-calendar mr-1"></i> {{ date('l, F j, Y') }}
            </div>
        </div>

        <div class="row align-items-center">
            <div class="col-lg-8 mb-3 mb-lg-0">
                <div class="lumora-thought-quote-box mb-2">
                    <blockquote class="mb-1 font-italic font-weight-semibold" style="color: #10223D; font-size: 15.5px; line-height: 1.5; margin: 0;">
                        "Accurate ledgers and prompt reconciliations build trust between parents, teachers, and school leadership."
                    </blockquote>
                    <div class="text-right font-size-xs font-weight-bold mt-1" style="color: #B45309;">
                        — Office of Financial Stewardship
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top">
                    <div class="font-size-xs text-dark" style="line-height: 1.55;">
                        <strong class="text-dark"><i class="icon-bubble-dots4 mr-1" style="color: #4E0D1B;"></i> Compliance Advisory:</strong> 
                        <span class="text-muted">Ensure all counter receipts are logged in the digital register with duplicate copy provided to the depositor.</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 text-lg-right text-left">
                <div class="d-inline-flex align-items-center p-2 px-3 rounded shadow-sm" style="background: #FFFFFF; border: 1px solid #ECE4D8; border-radius: 12px;">
                    <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #4E0D1B; color: #FFFFFF; border: 2px solid #D5AF62;">
                        <i class="icon-cash4 font-size-base"></i>
                    </div>
                    <div class="text-left line-height-1">
                        <div class="font-weight-bold text-dark font-size-xs">Office of the Bursar</div>
                        <div class="font-size-xs text-muted mt-1">Lead Financial Desk • Session {{ $year }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 4. Main Dashboard Grid (Exact 3-Card Layout matching Reference Image) --}}
<div class="row">
    {{-- Left 2 Columns (Card 1: Revenue Donut Summary, Card 2: Recent Receipts) --}}
    <div class="col-xl-8 col-lg-7">
        <div class="row">
            {{-- Card 1: Revenue & Fee Summary (Matching Attendance Summary Donut in Reference Image) --}}
            <div class="col-md-6 mb-4" data-lumora-tab="overview ledger">
                <div class="parent-card h-100" style="background: #FFFFFF; border: 1.5px solid rgba(16, 34, 61, 0.12); border-radius: 14px; box-shadow: 0 2px 10px rgba(16, 34, 61, 0.04);">
                    <div class="parent-card-header p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="parent-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            Revenue Summary
                        </h5>
                        <span class="badge badge-light border text-muted font-size-xs">Session {{ $year }}</span>
                    </div>
                    <div class="card-body pt-3 pb-4 px-4 d-flex align-items-center justify-content-around flex-wrap">
                        {{-- Donut Chart SVG --}}
                        @php
                            $paidPct = min(100, max(0, $collection_rate));
                            $circ = 238.76;
                            $paidStroke = ($paidPct / 100) * $circ;
                            $unpaidPct = 100 - $paidPct;
                            $unpaidStroke = ($unpaidPct / 100) * $circ;
                        @endphp
                        <div class="position-relative d-inline-block" style="width: 130px; height: 130px;">
                            <svg viewBox="0 0 100 100" style="width: 130px; height: 130px;">
                                {{-- Background Ring --}}
                                <circle cx="50" cy="50" r="38" fill="none" stroke="#E5E7EB" stroke-width="15" />
                                {{-- Paid / Collected Segment (Navy #10223D) --}}
                                <circle cx="50" cy="50" r="38" fill="none" stroke="#10223D" stroke-width="15"
                                        stroke-dasharray="{{ $paidStroke }} {{ $circ }}"
                                        stroke-dashoffset="0"
                                        transform="rotate(-90 50 50)" />
                                {{-- Outstanding Segment (Burgundy #4E0D1B) --}}
                                <circle cx="50" cy="50" r="38" fill="none" stroke="#4E0D1B" stroke-width="15"
                                        stroke-dasharray="{{ $unpaidStroke }} {{ $circ }}"
                                        stroke-dashoffset="-{{ $paidStroke }}"
                                        transform="rotate(-90 50 50)" />
                                {{-- Center Text --}}
                                <text x="50" y="47" text-anchor="middle" font-size="10" font-weight="700" fill="#2D2D2D" font-family="system-ui, sans-serif">Current</text>
                                <text x="50" y="59" text-anchor="middle" font-size="10" font-weight="700" fill="#2D2D2D" font-family="system-ui, sans-serif">session</text>
                            </svg>
                        </div>

                        {{-- Donut Legend (Matching Reference Image) --}}
                        <div class="d-flex flex-column justify-content-center" style="gap: 10px;">
                            <div class="d-flex align-items-center">
                                <span style="width: 14px; height: 14px; background-color: #10223D; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Verified ({{ $collection_rate }}%)</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span style="width: 14px; height: 14px; background-color: #4E0D1B; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Outstanding</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span style="width: 14px; height: 14px; background-color: #C6A879; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Concessions</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Recent Receipts (Matching Recent Grades in Reference Image) --}}
            <div class="col-md-6 mb-4" data-lumora-tab="ledger">
                <div class="parent-card h-100" style="background: #FFFFFF; border: 1.5px solid rgba(16, 34, 61, 0.12); border-radius: 14px; box-shadow: 0 2px 10px rgba(16, 34, 61, 0.04);">
                    <div class="parent-card-header p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="parent-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            Recent Receipts
                        </h5>
                        <a href="{{ route('payments.manage') }}" class="font-size-xs font-weight-bold" style="color: #4E0D1B; text-decoration: underline;">
                            Full Ledger &rsaquo;
                        </a>
                    </div>
                    <div class="card-body p-0">
                        {{-- Solid Burgundy Table Header (Exact Match to Reference Image) --}}
                        <div class="parent-grades-header d-flex justify-content-between align-items-center" style="background: #4E0D1B; color: #FFFFFF; font-size: 13px; font-weight: 700; padding: 8px 18px;">
                            <span>Receipt / Student</span>
                            <span>Amount</span>
                        </div>

                        {{-- Receipt Rows --}}
                        @forelse($recent_receipts->take(5) as $rc)
                            <div class="parent-grade-row" style="padding: 11px 18px; border-bottom: 1px solid rgba(78, 13, 27, 0.08); display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div class="font-weight-semibold" style="color: #10223D; font-size: 13px;">
                                        {{ $rc->pr->student->name ?? 'Student' }}
                                    </div>
                                    <small class="text-muted font-size-xs">
                                        #{{ $rc->pr_id }}-{{ $rc->id }} &bull; {{ $rc->created_at ? $rc->created_at->format('M d') : '-' }}
                                    </small>
                                </div>
                                <div class="text-right">
                                    <span class="font-weight-bold" style="color: #10223D; font-size: 15px;">₹{{ number_format($rc->amt_paid, 2) }}</span>
                                    <button type="button" class="btn btn-link p-0 d-block font-size-xs text-primary font-weight-semibold" onclick="showReceiptModal({{ $rc->id }})">
                                        Voucher &rsaquo;
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="p-3 text-center text-muted font-size-sm">No payment receipts recorded yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column (Card 3: Upcoming Tasks & Deadlines - Matching Upcoming Events in Reference Image) --}}
    <div class="col-xl-4 col-lg-5 mb-4" data-lumora-tab="tasks overview">
        <div class="parent-card h-100" style="background: #FFFFFF; border: 1.5px solid rgba(16, 34, 61, 0.12); border-radius: 14px; box-shadow: 0 2px 10px rgba(16, 34, 61, 0.04);">
            <div class="parent-card-header p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="parent-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                    Fiscal Tasks & Deadlines
                </h5>
                <a href="{{ route('accountant.verifications') }}" class="font-size-xs font-weight-bold" style="color: #4E0D1B; text-decoration: underline;">
                    Queue &rsaquo;
                </a>
            </div>

            <div class="card-body p-4">
                {{-- Vertical Timeline (Exact Style of Reference Image) --}}
                <div class="parent-timeline position-relative" style="padding-left: 28px;">
                    <style>
                        .timeline-v-line {
                            position: absolute;
                            top: 8px;
                            bottom: 20px;
                            left: 7px;
                            width: 2px;
                            background: #4E0D1B;
                        }
                    </style>
                    <div class="timeline-v-line"></div>

                    {{-- Timeline Item 1: Verification Queue --}}
                    <div class="parent-timeline-item position-relative mb-4">
                        <span class="parent-timeline-dot" style="position: absolute; left: -28px; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: #10223D; border: 2.5px solid #FAF5EE;"></span>
                        <div class="line-height-1">
                            <div class="font-weight-bold text-dark font-size-sm">Offline Slips Verification</div>
                            <div class="font-size-xs text-muted mt-1">
                                @if($pending_verifications_count > 0)
                                    <span class="badge badge-warning text-dark font-weight-bold">{{ $pending_verifications_count }} Awaiting Review</span>
                                @else
                                    <span class="text-success font-weight-semibold"><i class="icon-checkmark mr-1"></i> Queue Clean</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Timeline Item 2: Term Fee Due Date --}}
                    <div class="parent-timeline-item position-relative mb-4">
                        <span class="parent-timeline-dot" style="position: absolute; left: -28px; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: #4E0D1B; border: 2.5px solid #FAF5EE;"></span>
                        <div class="line-height-1">
                            <div class="font-weight-bold text-dark font-size-sm">Term Fee Due Date</div>
                            <div class="font-size-xs text-muted mt-1">
                                Friday, Oct 31 &bull; Late surcharge applies after
                            </div>
                        </div>
                    </div>

                    {{-- Timeline Item 3: Quarterly Audit Reconciliation --}}
                    <div class="parent-timeline-item position-relative">
                        <span class="parent-timeline-dot" style="position: absolute; left: -28px; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: #D5AF62; border: 2.5px solid #FAF5EE;"></span>
                        <div class="line-height-1">
                            <div class="font-weight-bold text-dark font-size-sm">Audit & Compliance Check</div>
                            <div class="font-size-xs text-muted mt-1">
                                <a href="{{ route('accountant.audit_trail') }}" class="text-primary font-weight-semibold">Review Audit Trail &rsaquo;</a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Action Card inside right column --}}
                <div class="mt-4 pt-3 border-top">
                    <a href="{{ route('accountant.verifications') }}" class="btn btn-block font-weight-bold py-2" style="background: #10223D; color: #FFFFFF; border-radius: 8px;">
                        <i class="icon-shield-check mr-1 text-warning"></i> Open Verification Queue ({{ $pending_verifications_count }})
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 5. Outstanding Fee Defaulters & High-Priority Collections Ledger --}}
<div class="parent-card mb-4" data-lumora-tab="collections overview" style="background: #FFFFFF; border: 1.5px solid rgba(16, 34, 61, 0.12); border-radius: 14px; box-shadow: 0 2px 10px rgba(16, 34, 61, 0.04);">
    <div class="parent-card-header p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div>
            <h5 class="parent-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                <i class="icon-alarm mr-2" style="color: #4E0D1B;"></i> Outstanding Balance Ledger & Fee Follow-ups
            </h5>
            <small class="text-muted font-size-xs">Priority list of students with outstanding dues &bull; Fast walk-in collection & instant WhatsApp reminders</small>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" class="btn btn-sm font-weight-semibold" style="background: #10223D; color: #FFFFFF; border-radius: 6px;" data-toggle="modal" data-target="#bulkReminderModal">
                <i class="icon-bubble-dots4 mr-1 text-warning"></i> Bulk WhatsApp Reminders
            </button>
            <a href="{{ route('payments.manage') }}" class="btn btn-sm btn-light border font-weight-semibold" style="border-radius: 6px;">
                <i class="icon-folder-open mr-1"></i> Class Invoices
            </a>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr style="background: #4E0D1B; color: #FFFFFF; font-size: 12.5px;">
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Student Details</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Class & Section</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Parent / Guardian</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Fee Schedule</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-right">Paid to Date</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-right">Balance Due</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($defaulters as $def)
                        @php
                            $stUser = $def->student;
                            $stId = $stUser->id ?? ($def->student_id ?? 1);
                            $stName = $stUser->name ?? 'Scholar';
                            $stRecord = $stUser->student_record ?? null;
                            $stClass = $stRecord->my_class->name ?? 'General';
                            $stAdm = $stRecord->adm_no ?? ($stUser->username ?? 'ADM');
                            $parent = $stRecord->my_parent ?? null;
                            $parentName = $parent->name ?? 'Parent';
                            $parentPhone = $parent->phone ?? ($stUser->phone ?? 'Not on file');
                        @endphp
                        <tr>
                            <td class="py-2">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(78, 13, 27, 0.1); color: #4E0D1B; font-weight: bold; font-size: 12px;">
                                        {{ substr($stName, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $stName }}</div>
                                        <small class="text-muted font-size-xs">Adm: {{ $stAdm }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2">
                                <span class="badge badge-light border text-dark font-weight-semibold">{{ $stClass }}</span>
                            </td>
                            <td class="py-2">
                                <div class="font-size-xs text-dark font-weight-semibold">{{ $parentName }}</div>
                                <small class="text-muted"><i class="icon-phone2 font-size-xs mr-1"></i>{{ $parentPhone }}</small>
                            </td>
                            <td class="py-2">
                                <div class="font-size-xs font-weight-semibold text-dark">{{ $def->payment->title ?? 'Tuition Fee' }}</div>
                                <small class="text-muted">Total: ₹{{ number_format($def->payment->amount ?? 0, 2) }}</small>
                            </td>
                            <td class="text-right py-2 font-size-sm font-weight-semibold text-success">
                                ₹{{ number_format($def->amt_paid, 2) }}
                            </td>
                            <td class="text-right py-2 font-size-sm font-weight-bold text-danger" style="color: #DC2626 !important;">
                                ₹{{ number_format($def->balance, 2) }}
                            </td>
                            <td class="text-center py-2" style="white-space: nowrap;">
                                <button type="button" class="btn btn-xs font-weight-bold mr-1" style="background: #059669; color: #FFFFFF; border-radius: 5px;" onclick="openCollectModalForStudent('{{ $stId }}', '{{ addslashes($stName) }}', '{{ $stAdm }}', '{{ $stClass }}', '{{ $def->balance }}')">
                                    <i class="icon-cash mr-1"></i> Collect
                                </button>

                                <form action="{{ route('accountant.send_single_reminder', $def->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Send WhatsApp fee reminder to {{ addslashes($parentName) }} ({{ $parentPhone }}) for ₹{{ number_format($def->balance, 2) }}?');">
                                    @csrf
                                    <button type="submit" class="btn btn-xs font-weight-bold mr-1" style="background: #10223D; color: #FFFFFF; border-radius: 5px;" title="Send WhatsApp Due Reminder">
                                        <i class="icon-bubble-dots4 text-warning"></i> Remind
                                    </button>
                                </form>

                                <form action="{{ route('accountant.toggle_exam_clearance', $def->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ $def->exam_cleared ? 'Revoke' : 'Grant special' }} Exam Hall Ticket clearance for {{ addslashes($stName) }}?');">
                                    @csrf
                                    <button type="submit" class="btn btn-xs font-weight-bold mr-1 {{ $def->exam_cleared ? 'btn-success text-white' : 'btn-outline-warning text-dark' }}" style="border-radius: 5px;" title="{{ $def->exam_cleared ? 'Exam Hall Ticket Cleared (Click to Revoke)' : 'Exam Hall Ticket Withheld (Click to Grant Special Clearance)' }}">
                                        <i class="icon-certificate {{ $def->exam_cleared ? 'text-white' : 'text-warning' }}"></i> {{ $def->exam_cleared ? 'Exam OK' : 'Clear Exam' }}
                                    </button>
                                </form>

                                <a href="{{ route('payments.invoice', [$stId, $year]) }}" class="btn btn-xs btn-light border font-weight-semibold" style="border-radius: 5px;" title="View Student Invoice">
                                    <i class="icon-file-text2 text-muted"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted font-size-sm">
                                <i class="icon-checkmark-circle text-success mr-1"></i> Outstanding accounts are 100% reconciled for this session.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL: Bulk WhatsApp Reminders --}}
<div class="modal fade" id="bulkReminderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header py-3" style="background: #10223D; color: #FFFFFF;">
                <h6 class="modal-title font-weight-bold text-white mb-0">
                    <i class="icon-bubble-dots4 mr-2" style="color: #D5AF62;"></i> Bulk WhatsApp Fee Due Reminders
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('accountant.send_bulk_reminders') }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Target Student Class <span class="text-danger">*</span></label>
                        <select name="my_class_id" class="form-control" required style="border-radius: 8px;">
                            <option value="">Select Class...</option>
                            <option value="all" style="font-weight: 700; color: #4E0D1B;">All Classes (Entire Campus Overdue Debtors)</option>
                            @foreach($my_classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted font-size-xs">Automated reminder will be sent to parents of students in this class with an outstanding balance.</small>
                    </div>

                    <div class="p-3 bg-white rounded border font-size-xs text-muted mb-2">
                        <strong class="text-dark d-block mb-1"><i class="icon-info22 mr-1 text-primary"></i> Preview Template:</strong>
                        "Dear Parent, this is an official fee reminder from {{ Qs::getSetting('system_name') ?? 'Lumora Academy' }}. Outstanding balance for [Student] is ₹[Balance]. Please settle via Parent Portal or Bursar Desk."
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-white border-top">
                    <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #4E0D1B;">
                        <i class="icon-paperplane mr-1"></i> Dispatch WhatsApp Broadcast
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: Live Receipt Voucher (AJAX In-Page Modal) --}}
<div class="modal fade" id="receiptVoucherModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header py-3" style="background: #10223D; color: #FFFFFF;">
                <h6 class="modal-title font-weight-bold text-white mb-0">
                    <i class="icon-receipt mr-2" style="color: #D5AF62;"></i> Official Payment Receipt Voucher
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4" style="background: #FAF6F0;" id="receipt_voucher_content">
                <div class="text-center py-5">
                    <i class="icon-spinner4 spinner font-size-lg mr-2"></i> Loading voucher details...
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-white border-top d-flex justify-content-between">
                <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Close</button>
                <button type="button" class="btn font-weight-bold" style="background: #4E0D1B; color: #FFFFFF;" onclick="printModalVoucher()">
                    <i class="icon-printer mr-1"></i> Print Official Receipt
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: Record Counter Payment --}}
<div class="modal fade" id="collectPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header py-3" style="background: #10223D; color: #FFFFFF;">
                <h6 class="modal-title font-weight-bold text-white mb-0">
                    <i class="icon-cash3 mr-2" style="color: #D5AF62;"></i> Record Counter Cash/POS Payment
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form action="{{ route('accountant.collect_payment') }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Find Student by Name or Admission No <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" id="student_search_input" class="form-control" placeholder="Type student name or admission number..." autocomplete="off">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-dark" onclick="searchStudents()"><i class="icon-search4"></i> Search</button>
                            </div>
                        </div>
                        <div id="student_search_results" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
                    </div>

                    <div id="selected_student_box" class="p-3 mb-3 bg-white rounded border" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark" id="disp_student_name"></h6>
                                <span class="text-muted font-size-xs" id="disp_student_meta"></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="clearSelectedStudent()"><i class="icon-cross2"></i> Change</button>
                        </div>
                        <input type="hidden" name="student_id" id="hidden_student_id" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Amount Paid ($) <span class="text-danger">*</span></label>
                            <label class="font-weight-bold text-dark font-size-sm">Amount Paid (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="1" name="amt_paid" id="cashier_amt_paid" class="form-control font-weight-bold" placeholder="0.00" required style="font-size: 16px;">
                            <div class="mt-2 d-flex flex-wrap" style="gap: 5px;">
                                <span class="font-size-xs text-muted mr-1 align-self-center">Quick Cash:</span>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(50)">$50</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(100)">$100</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(250)">$250</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(500)">$500</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(500)">₹500</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(1000)">₹1,000</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(2500)">₹2,500</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold" onclick="$('#cashier_amt_paid').val(5000)">₹5,000</button>
                                <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" onclick="if(window.activeSelectedBalance) $('#cashier_amt_paid').val(window.activeSelectedBalance);">Full Due</button>
                            </div>
                        </div>

                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-control" required>
                                <option value="cash">Counter Cash</option>
                                <option value="pos_card">POS Terminal (Debit Card)</option>
                                <option value="bank_transfer">Direct Bank Transfer</option>
                                <option value="cheque">Bank Cheque</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Reference / Receipt / Transaction No</label>
                            <input type="text" name="transaction_reference" class="form-control" placeholder="Optional bank or POS slip ref">
                        </div>

                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Specific Fee Schedule</label>
                            <select name="payment_id" class="form-control">
                                <option value="">Auto-allocate across active balance</option>
                                @foreach(\App\Models\Payment::where('year', $year)->get() as $p)
                                    <option value="{{ $p->id }}">{{ $p->title }} (₹{{ number_format($p->amount, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark font-size-sm">Accountant Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="e.g. Paid in full by mother at the front bursar desk."></textarea>
                    </div>
                </div>

                <div class="modal-footer py-2 px-3 bg-white border-top">
                    <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn font-weight-bold text-white" style="background: #4E0D1B;">
                        <i class="icon-checkmark4 mr-1"></i> Issue Official Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let searchDebounceTimer;
$('#student_search_input').on('input', function() {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(searchStudents, 250);
});

function searchStudents() {
    var q = $('#student_search_input').val();
    if (q.length < 2) {
        $('#student_search_results').hide();
        return;
    }
    $.get('{{ route("accountant.search_students") }}', { q: q }, function(res) {
        var box = $('#student_search_results');
        box.empty().show();
        if (res.length === 0) {
            box.append('<div class="list-group-item text-muted font-size-xs">No matching students found</div>');
            return;
        }
        res.forEach(function(s) {
            var className = s.class_name || s.class || 'Student';
            var admNo = s.adm_no || 'ADM';
            var item = $('<a href="#" class="list-group-item list-group-item-action py-2 font-size-sm"></a>');
            item.html('<strong>' + s.name + '</strong> &bull; ' + admNo + ' (' + className + ')');
            item.on('click', function(e) {
                e.preventDefault();
                $('#hidden_student_id').val(s.id);
                $('#disp_student_name').text(s.name);
                $('#disp_student_meta').text('Adm No: ' + admNo + ' | Class: ' + className);
                $('#selected_student_box').show();
                box.hide();
                $('#student_search_input').val('');
            });
            box.append(item);
        });
    });
}

function clearSelectedStudent() {
    $('#hidden_student_id').val('');
    $('#selected_student_box').hide();
    $('#student_search_input').focus();
}

function openCollectModalForStudent(id, name, admNo, className, balance) {
    window.activeSelectedBalance = balance;
    $('#hidden_student_id').val(id);
    $('#disp_student_name').text(name);
    $('#disp_student_meta').text('Adm No: ' + admNo + ' | Class: ' + className + (balance ? ' | Balance Due: $' + parseFloat(balance).toFixed(2) : ''));
    $('#selected_student_box').show();
    $('#student_search_results').hide();
    if (balance && parseFloat(balance) > 0) {
        $('#cashier_amt_paid').val(parseFloat(balance).toFixed(2));
    }
    $('#collectPaymentModal').modal('show');
}

$(document).ready(function() {
    $('#student_search_input').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            searchStudents();
        }
    });
});

function showReceiptModal(id) {
    $('#receiptVoucherModal').modal('show');
    $('#receipt_voucher_content').html('<div class="text-center py-5"><i class="icon-spinner4 spinner font-size-lg mr-2 text-primary"></i> Loading official voucher...</div>');
    $.get('/accountant/receipt-voucher/' + id, function(res) {
        if (res.status === 'success' && res.receipt) {
            var r = res.receipt;
            var html = '<div class="border p-4 bg-white" id="printable_voucher_area" style="border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">' +
                '<div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">' +
                    '<div class="d-flex align-items-center">' +
                        '<div class="p-2 mr-3 rounded" style="background: #10223D;">' +
                            '<img src="/assets/images/lumora-badge-square-light.png" width="36" height="36" alt="Logo">' +
                        '</div>' +
                        '<div>' +
                            '<h5 class="font-weight-bold mb-0 text-dark">{{ Qs::getSetting("system_name") ?? "LUMORA ACADEMY" }}</h5>' +
                            '<small class="text-muted">Official Cashier Receipt &bull; ' + r.fee_head + '</small>' +
                        '</div>' +
                    '</div>' +
                    '<div class="text-right">' +
                        '<span class="badge badge-success px-2 py-1 font-size-xs">' + r.status + '</span>' +
                        '<div class="font-weight-bold text-dark font-size-sm mt-1">' + r.receipt_no + '</div>' +
                        '<small class="text-muted">' + r.date + '</small>' +
                    '</div>' +
                '</div>' +
                '<div class="row mb-3 font-size-sm">' +
                    '<div class="col-6">' +
                        '<span class="text-muted d-block font-size-xs">STUDENT NAME</span>' +
                        '<strong class="text-dark">' + r.student_name + '</strong> (' + r.class_name + ')' +
                        '<div class="text-muted font-size-xs">Adm: ' + r.adm_no + '</div>' +
                    '</div>' +
                    '<div class="col-6 text-right">' +
                        '<span class="text-muted d-block font-size-xs">PAYMENT METHOD</span>' +
                        '<strong class="text-dark">' + r.payment_method + '</strong>' +
                        '<div class="text-muted font-size-xs">Ref: ' + r.transaction_ref + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="table-responsive mb-3">' +
                    '<table class="table table-sm table-bordered">' +
                        '<thead style="background: #10223D; color: #fff;">' +
                            '<tr>' +
                                '<th>Description / Fee Title</th>' +
                                '<th class="text-right">Amount Paid</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' +
                            '<tr>' +
                                '<td class="font-weight-semibold">' + r.fee_title + '</td>' +
                                '<td class="text-right font-weight-bold text-success">$' + r.amount + '</td>' +
                                '<td class="text-right font-weight-bold text-success">₹' + r.amount + '</td>' +
                            '</tr>' +
                            '<tr>' +
                                '<td class="text-muted font-size-xs">Remaining Balance on Schedule:</td>' +
                                '<td class="text-right font-weight-bold text-dark font-size-xs">$' + r.balance_remaining + '</td>' +
                                '<td class="text-right font-weight-bold text-dark font-size-xs">₹' + r.balance_remaining + '</td>' +
                            '</tr>' +
                        '</tbody>' +
                    '</table>' +
                '</div>' +
                '<div class="d-flex justify-content-between align-items-center pt-2 border-top font-size-xs text-muted">' +
                    '<div>Verified by: <strong>' + r.verifier_name + '</strong></div>' +
                    '<div>Official Bursar Seal Cleared</div>' +
                '</div>' +
            '</div>';
            $('#receipt_voucher_content').html(html);
        } else {
            $('#receipt_voucher_content').html('<div class="alert alert-danger">Unable to load receipt voucher details.</div>');
        }
    }).fail(function() {
        $('#receipt_voucher_content').html('<div class="alert alert-danger">Error retrieving receipt details.</div>');
    });
}

function printModalVoucher() {
    var printContent = document.getElementById('printable_voucher_area');
    if (!printContent) return;
    var win = window.open('', '', 'height=700,width=850');
    win.document.write('<html><head><title>Official Payment Receipt</title>');
    win.document.write('<link rel="stylesheet" href="/global_assets/css/icons/icomoon/styles.css">');
    win.document.write('<link rel="stylesheet" href="/assets/css/bootstrap.min.css">');
    win.document.write('</head><body style="background:#fff; padding:20px;">');
    win.document.write(printContent.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    setTimeout(function() {
        win.print();
        win.close();
    }, 400);
}
</script>

@endsection
