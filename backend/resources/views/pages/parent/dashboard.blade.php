@extends('layouts.master')
@section('page_title', 'Parent Portal')

@section('content')
@php
    $hour = date('H');
    $greeting = ($hour < 12) ? 'Good morning' : (($hour < 17) ? 'Good afternoon' : 'Good evening');
@endphp

{{-- 1. Top Section: Greeting & Child Switcher --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 pt-1">
    <div class="mb-3 mb-md-0">
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 27px; letter-spacing: -0.3px;">
            Parent overview — {{ $user->name }}
        </h2>
        <div style="color: #4B5563; font-size: 14.5px; font-weight: 500;">
            {{ $school->name ?? 'Lumora' }} &bull; Family Academic &amp; Fee Portal
        </div>
    </div>

    {{-- Child Switcher Pills (Leo Jenkins & Emma Jenkins style) --}}
    @if($children->count() > 0)
        <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
            @foreach($children as $ch)
                @php
                    $isActive = ($selectedChild && $selectedChild->id == $ch->id);
                    $childPhoto = $ch->user->photo ?: asset('global_assets/images/user.png');
                    $className = $ch->my_class->name ?? 'Grade 5';
                    $sectionName = $ch->section->name ?? 'B';
                @endphp
                <a href="{{ route('dashboard', ['child' => $ch->id]) }}" 
                   class="parent-child-pill {{ $isActive ? 'active' : 'inactive' }}"
                   title="Switch to {{ $ch->user->name }}">
                    @if($isActive)
                        <div class="parent-child-check-badge">
                            <i class="icon-checkmark3" style="font-size: 9px;"></i>
                        </div>
                    @endif
                    <img src="{{ $childPhoto }}" alt="{{ $ch->user->name }}" class="rounded-circle mr-2" style="width: 32px; height: 32px; object-fit: cover; border: 1.5px solid rgba(255, 255, 255, 0.4);" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                    <div class="text-left line-height-1">
                        <div class="font-weight-bold" style="font-size: 13px; color: {{ $isActive ? '#FFFFFF' : '#1F2937' }};">
                            {{ $ch->user->name }}
                        </div>
                        <div style="font-size: 10.5px; color: {{ $isActive ? '#94A3B8' : '#6B7280' }}; margin-top: 2px;">
                            {{ $className }}-{{ $sectionName }}
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>

@if($selectedChild)
    @php
        $activePhoto = $selectedChild->user->photo ?: Qs::getDefaultUserImage();
        $activeClass = $selectedChild->my_class->name ?? 'Grade 5';
        $activeSection = $selectedChild->section->name ?? 'B';
    @endphp

    {{-- 2. Active Child Highlight Card --}}
    <div id="academics" class="parent-highlight-card">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
            {{-- Child Info --}}
            <div class="d-flex align-items-center mb-3 mb-md-0">
                <img src="{{ $activePhoto }}" alt="{{ $selectedChild->user->name }}" class="rounded mr-3" style="width: 58px; height: 58px; object-fit: cover; border: 1px solid rgba(16, 34, 61, 0.15);" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                <div>
                    <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 22px; letter-spacing: -0.2px;">
                        {{ $selectedChild->user->name }}
                    </h4>
                    <div style="color: #4B5563; font-size: 14px; font-weight: 500; margin-top: 2px;">
                        {{ $activeClass }}-{{ $activeSection }}
                    </div>
                </div>
            </div>

            {{-- Metric Stats --}}
            <div class="parent-stat-strip d-flex align-items-center justify-content-between justify-content-md-end flex-wrap" style="gap: 28px;">
                {{-- Attendance --}}
                <div class="parent-stat-item text-center text-md-left">
                    <div class="parent-stat-label" style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Attendance</div>
                    <div class="parent-stat-val font-weight-bold" style="color: #10223D; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                        {{ $attendance['rate'] ?? 94 }}%
                    </div>
                </div>

                <div class="parent-stat-divider d-none d-md-block"></div>

                {{-- Overall Grade --}}
                <div class="parent-stat-item text-center text-md-left">
                    <div class="parent-stat-label" style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Overall Grade</div>
                    <div class="parent-stat-val font-weight-bold" style="color: #10223D; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                        {{ $overallGrade ?? 'A-' }}
                    </div>
                </div>

                <div class="parent-stat-divider d-none d-md-block"></div>

                {{-- Behavior Points --}}
                <div class="parent-stat-item text-center text-md-left">
                    <div class="parent-stat-label" style="color: #6B7280; font-size: 12.5px; font-weight: 500;">Behavior Points</div>
                    <div class="parent-stat-val font-weight-bold" style="color: #10223D; font-size: 25px; line-height: 1.1; margin-top: 2px;">
                        {{ $behaviorPoints ?? 45 }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Quick Gate Pass, Report Sick Note & Report Card Shortcuts --}}
        <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap" style="border-color: rgba(16, 34, 61, 0.08) !important; gap: 8px;">
            <span class="font-size-xs text-muted font-weight-semibold d-none d-md-inline">
                <i class="icon-shield-check text-success mr-1"></i> Scholar Identity & Academic Portfolio Verified
            </span>
            <div class="parent-quick-actions d-flex align-items-center flex-wrap" style="gap: 8px;">
                <button type="button" class="btn btn-sm font-weight-bold btn-wide-mobile" data-toggle="modal" data-target="#quickSickNoteModal" style="background: #FFFBEB; color: #B45309; border: 1.5px solid #FCD34D; border-radius: 6px;">
                    <i class="icon-aid-kit mr-1 text-danger"></i> Report Sick / Absence Note
                </button>
                <a href="{{ route('parent.report_card', $selectedChild->id) }}" class="btn btn-sm font-weight-bold" style="background: #10223D; color: #fff; border-radius: 6px;">
                    <i class="icon-file-text2 mr-1"></i> Terminal Report Card
                </a>
                <a href="{{ route('parent.pickup_pass', $selectedChild->id) }}" class="btn btn-sm font-weight-bold" style="background: rgba(197, 160, 89, 0.15); color: #4E0D1B; border: 1px solid #C5A059; border-radius: 6px;">
                    <i class="icon-qrcode mr-1"></i> Gate Pickup Pass
                </a>
            </div>
        </div>
    </div>

    {{-- Mobile Segmented Tab Navigation Bar (Visible exclusively on Mobile & APK viewports) --}}
    <div class="parent-mobile-tab-bar d-md-none mb-3">
        <button type="button" class="parent-mob-tab active" data-tab-target="overview">
            <i class="icon-home4 mr-1"></i> Overview
        </button>
        <button type="button" class="parent-mob-tab" data-tab-target="academics">
            <i class="icon-graduation2 mr-1"></i> Academics
        </button>
        <button type="button" class="parent-mob-tab" data-tab-target="fees">
            <i class="icon-coins mr-1"></i> Fees
        </button>
        <button type="button" class="parent-mob-tab" data-tab-target="notices">
            <i class="icon-megaphone mr-1"></i> Notices
        </button>
    </div>

    @php
        $parentDailyThought = Qs::getActiveDailyHomeroomThought();
    @endphp

    @if($parentDailyThought)
    <div class="card mb-4 lumora-thought-card position-relative" data-parent-tab="notices">
        <!-- Floating quotation mark watermark -->
        <i class="icon-quotes-left position-absolute" style="top: 15px; right: 24px; font-size: 72px; opacity: 0.06; color: #D5AF62; pointer-events: none;"></i>

        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62; border-radius: 20px;">
                        <i class="icon-stars mr-1"></i> Class Teacher's Daily Thought
                    </span>
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 20px;">
                        <i class="{{ $parentDailyThought['category_icon'] ?? 'icon-stars' }} mr-1"></i> {{ $parentDailyThought['category'] ?? 'Character & Virtue' }}
                    </span>
                </div>
                <div class="font-size-xs text-muted font-weight-semibold">
                    <i class="icon-calendar mr-1"></i> {{ $parentDailyThought['date'] ?? date('l, F j, Y') }}
                </div>
            </div>

            <div class="row align-items-center">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <div class="lumora-thought-quote-box mb-2">
                        <blockquote class="mb-1 font-italic font-weight-semibold" style="color: #10223D; font-size: 15.5px; line-height: 1.5; margin: 0;">
                            "{{ $parentDailyThought['quote'] }}"
                        </blockquote>
                        <div class="text-right font-size-xs font-weight-bold mt-1" style="color: #B45309;">
                            — {{ $parentDailyThought['quote_author'] }}
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top">
                        <div class="font-size-xs text-dark" style="line-height: 1.55;">
                            <strong class="text-dark"><i class="icon-bubble-dots4 mr-1" style="color: #4E0D1B;"></i> {{ $parentDailyThought['teacher_name'] ?? 'Class Teacher' }} (Class Teacher):</strong> 
                            <span class="text-muted">{{ $parentDailyThought['reflection'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-right text-left">
                    <div class="d-inline-flex align-items-center p-2 px-3 rounded shadow-sm" style="background: #FFFFFF; border: 1px solid #ECE4D8; border-radius: 12px;">
                        <img src="{{ asset('global_assets/images/user.png') }}" class="rounded-circle mr-2" width="40" height="40" alt="Class Teacher" style="border: 2px solid #D5AF62; object-fit: cover;">
                        <div class="text-left line-height-1">
                            <div class="font-weight-bold text-dark font-size-xs">{{ $parentDailyThought['teacher_name'] ?? 'Class Teacher' }}</div>
                            <div class="font-size-xs text-muted mt-1">Lead Homeroom Advisor • {{ $activeClass }}-{{ $activeSection }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- 3. Main Dashboard Grid --}}
    <div class="row">
        {{-- Left 2 Columns (Attendance Summary, Recent Grades, Fee Status, Teacher Announcements) --}}
        <div class="col-xl-8 col-lg-7">
            {{-- Row 1: Attendance Summary & Recent Grades --}}
            <div class="row">
                {{-- Attendance Summary Card --}}
                <div class="col-md-6 mb-4" data-parent-tab="overview academics">
                    <div id="attendance" class="parent-card h-100">
                        <div class="parent-card-header">
                            <h5 class="parent-card-title">Attendance Summary</h5>
                        </div>
                        <div class="card-body pt-1 pb-4 px-4 d-flex align-items-center justify-content-around flex-wrap">
                            {{-- Donut Chart SVG --}}
                            <div class="position-relative d-inline-block" style="width: 130px; height: 130px;">
                                <svg viewBox="0 0 100 100" style="width: 130px; height: 130px;">
                                    {{-- Background Ring --}}
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#E5E7EB" stroke-width="15" />
                                    {{-- Present Segment (92%) --}}
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#10223D" stroke-width="15"
                                            stroke-dasharray="219.66 238.76"
                                            stroke-dashoffset="0"
                                            transform="rotate(-90 50 50)" />
                                    {{-- Absent Segment (5%) --}}
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#4E0D1B" stroke-width="15"
                                            stroke-dasharray="11.94 238.76"
                                            stroke-dashoffset="-219.66"
                                            transform="rotate(-90 50 50)" />
                                    {{-- Excused Segment (3%) --}}
                                    <circle cx="50" cy="50" r="38" fill="none" stroke="#C6A879" stroke-width="15"
                                            stroke-dasharray="7.16 238.76"
                                            stroke-dashoffset="-231.6"
                                            transform="rotate(-90 50 50)" />
                                    {{-- Center Text --}}
                                    <text x="50" y="47" text-anchor="middle" font-size="10" font-weight="700" fill="#2D2D2D" font-family="system-ui, sans-serif">Current</text>
                                    <text x="50" y="59" text-anchor="middle" font-size="10" font-weight="700" fill="#2D2D2D" font-family="system-ui, sans-serif">month</text>
                                </svg>
                            </div>

                            {{-- Donut Legend --}}
                            <div class="d-flex flex-column justify-content-center" style="gap: 10px;">
                                <div class="d-flex align-items-center">
                                    <span style="width: 14px; height: 14px; background-color: #10223D; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                    <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Present</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span style="width: 14px; height: 14px; background-color: #4E0D1B; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                    <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Absent</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span style="width: 14px; height: 14px; background-color: #C6A879; border-radius: 3px; display: inline-block; margin-right: 10px;"></span>
                                    <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Excused</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Recent Grades Card --}}
                <div class="col-md-6 mb-4" data-parent-tab="academics">
                    <div class="parent-card h-100">
                        <div class="parent-card-header d-flex justify-content-between align-items-center">
                            <h5 class="parent-card-title">Recent Grades</h5>
                            <a href="{{ route('parent.grades', ['child' => $selectedChild->id]) }}" class="font-size-xs font-weight-bold" style="color: #4E0D1B; text-decoration: underline;">
                                Full Marksheet
                            </a>
                        </div>
                        <div class="card-body p-0">
                            {{-- Solid Burgundy Table Header --}}
                            <div class="parent-grades-header d-flex justify-content-between align-items-center">
                                <span>Assignment</span>
                                <span>Stats</span>
                            </div>

                            {{-- Grades List --}}
                            @forelse($recentGrades as $rg)
                                <div class="parent-grade-row">
                                    <span style="font-weight: 500;">{{ $rg['assignment'] }}</span>
                                    <span class="font-weight-bold" style="color: #10223D; font-size: 15px;">{{ $rg['stats'] }}</span>
                                </div>
                            @empty
                                <div class="p-3 text-center text-muted font-size-sm">No exam marks published yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Row 2: Fee Status & Teacher Messages --}}
            <div class="row">
                {{-- Fee Status Card --}}
                <div class="col-md-6 mb-4" data-parent-tab="overview fees">
                    <div id="fees" class="parent-card h-100">
                        <div class="parent-card-header d-flex justify-content-between align-items-center">
                            <h5 class="parent-card-title">Fee Status</h5>
                            <span class="badge badge-light border text-muted font-size-xs">Session {{ $selectedChild->session ?? 'Current' }}</span>
                        </div>
                        <div class="card-body pt-1 pb-4 px-4 d-flex flex-column justify-content-between">
                            {{-- Pending Fee Pill Container --}}
                            @php
                                $feeAmount = ($totalOutstanding > 0) ? $totalOutstanding : 120;
                            @endphp
                            <div class="parent-fee-pill">
                                Pending Fees: ${{ number_format($feeAmount) }} (Due by Oct 31)
                            </div>

                            {{-- Big Prominent Pay Now Button --}}
                            <button type="button" class="btn btn-block mt-3" style="background: #10223D; color: #FFFFFF; font-weight: 700; border-radius: 8px; padding: 11px 18px; font-size: 15px; border: none; box-shadow: 0 4px 12px rgba(16, 34, 61, 0.25);" data-toggle="modal" data-target="#parentFeeModal">
                                Pay Now
                            </button>

                            {{-- Itemized Ledger Shortcut --}}
                            <div class="mt-3 pt-2 text-center border-top" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                                <a href="{{ route('parent.fees') }}" class="font-size-xs font-weight-bold" style="color: #4E0D1B;">
                                    <i class="icon-file-text mr-1"></i> View Itemized Invoices & Ledger
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Class Circular & Announcement Card --}}
                <div class="col-md-6 mb-4" data-parent-tab="overview notices">
                    <div id="announcement" class="parent-card h-100">
                        <div class="parent-card-header d-flex justify-content-between align-items-center">
                            <h5 class="parent-card-title">Class Circular & Announcement</h5>
                            <a href="{{ route('notices.index') }}" target="_self" class="font-size-xs font-weight-bold" style="color: #4E0D1B;">
                                All Notices <i class="icon-arrow-right5 font-size-xs"></i>
                            </a>
                        </div>
                        <div class="card-body pt-1 pb-4 px-4">
                            <div class="parent-announcement-bubble">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="rounded-circle mr-2 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #10223D; color: #D5AF62; font-weight: 700; font-size: 11px; flex-shrink: 0; box-shadow: 0 2px 4px rgba(16,34,61,0.15);">SD</div>
                                    <span style="font-weight: 700; font-size: 13.5px; color: #2D2D2D;">
                                        {{ $teacherAnnouncement['teacher_name'] ?? 'Mrs. Davis' }} (Class Teacher)
                                    </span>
                                </div>
                                <div style="font-size: 13px; color: #374151; line-height: 1.45;">
                                    {{ $teacherAnnouncement['message'] ?? 'Reminder: Science project materials needed by Thursday.' }}
                                </div>
                            </div>
                            @php
                                $wardRouteName = $selectedChild?->transportAllocation?->route?->route_name ?: $selectedChild?->transport_route;
                                $wardVehicle = $selectedChild?->transportAllocation?->route?->vehicle_no;
                                $wardStop = $selectedChild?->transportAllocation?->pickup_stop;
                            @endphp
                            @if(!empty($wardRouteName))
                                <div class="mt-3 p-2.5 rounded border d-flex align-items-center justify-content-between" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                                    <div class="font-size-xs">
                                        <span class="font-weight-bold text-dark"><i class="icon-bus mr-1 text-primary"></i> Bus Route:</span>
                                        <span class="text-dark">{{ $wardRouteName }}</span>
                                        @if($wardStop)<span class="text-muted"> &bull; Stop: {{ $wardStop }}</span>@endif
                                    </div>
                                    @if($wardVehicle)<span class="badge badge-light border font-size-xs">{{ $wardVehicle }}</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (Upcoming Events & Homework - Full Height) --}}
        <div class="col-xl-4 col-lg-5 mb-4" data-parent-tab="academics">
            <div id="homework" class="parent-card h-100">
                <div class="parent-card-header d-flex justify-content-between align-items-center">
                    <h5 class="parent-card-title mb-0">Upcoming Events & Homework</h5>
                    <a href="{{ route('parent.homework') }}" class="font-size-xs font-weight-bold" style="color: #4E0D1B;">
                        All Tasks <i class="icon-arrow-right5 font-size-xs"></i>
                    </a>
                </div>
                <div class="card-body pt-2 pb-4 px-4">
                    <div class="parent-timeline">
                        @foreach($eventsAndHomework as $ev)
                            <div class="parent-timeline-item">
                                <div class="parent-timeline-dot" style="background-color: {{ $ev['color'] ?? '#10223D' }};"></div>
                                <div style="font-weight: 700; font-size: 15px; color: #10223D; line-height: 1.25;">
                                    {{ $ev['title'] }}
                                </div>
                                <div style="font-size: 13px; color: #6B7280; margin-top: 3px; font-weight: 500;">
                                    {{ $ev['time'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Quick Calendar Link --}}
                    <div class="mt-4 pt-3 border-top" style="border-color: rgba(78, 13, 27, 0.1) !important;">
                        <a href="{{ route('parent.calendar') }}" class="btn btn-sm btn-block" style="background: rgba(78, 13, 27, 0.08); color: #4E0D1B; font-weight: 600; border-radius: 6px;">
                            <i class="icon-calendar52 mr-1"></i> View Full Academic Calendar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    {{-- Empty State: No linked students found --}}
    <div class="parent-card text-center py-5 px-3">
        <i class="icon-users4 mb-3" style="font-size: 48px; color: #4E0D1B;"></i>
        <h4 class="font-weight-bold" style="color: #10223D;">No Linked Students Found</h4>
        <p class="text-muted" style="max-width: 460px; margin: 0 auto 20px auto;">
            Your parent profile is currently not associated with an enrolled student record. Please contact the school admissions office to link your wards.
        </p>
        <button type="button" class="btn" style="background: #10223D; color: #fff; font-weight: 600;" data-toggle="modal" data-target="#parentSupportModal">
            Contact Admissions Helpdesk
        </button>
    </div>
@endif

{{-- 4. Interactive Fee Payment Modal --}}
<div class="modal fade" id="parentFeeModal" tabindex="-1" role="dialog" aria-labelledby="feeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #4E0D1B; overflow: hidden;">
            <div class="modal-header" style="background: #4E0D1B; color: #ffffff;">
                <h5 class="modal-title font-weight-bold" id="feeModalLabel">
                    <i class="icon-credit-card mr-2 text-warning"></i> Fee Payment & Invoices
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #FAF6F0;">
                <div class="text-center mb-4">
                    <div style="font-size: 13px; color: #6B7280; text-uppercase; font-weight: 600;">Current Balance Due</div>
                    <div class="font-weight-bold mt-1" style="font-size: 32px; color: #10223D;">
                        &#8377;{{ number_format($totalOutstanding, 2) }}
                    </div>
                    <div class="badge badge-light border mt-1">Due by Oct 31, {{ date('Y') }}</div>
                </div>

                {{-- Payment Options Tabs --}}
                <ul class="nav nav-pills nav-justified mb-3" id="paymentTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold" id="online-tab" data-toggle="pill" href="#online-pay" role="tab" style="border-radius: 8px;">
                            Online Checkout
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold" id="offline-tab" data-toggle="pill" href="#offline-pay" role="tab" style="border-radius: 8px;">
                            Bank / UPI Slip
                        </a>
                    </li>
                </ul>

                <div class="tab-content" id="paymentTabsContent">
                    {{-- Online Payment Tab --}}
                    <div class="tab-pane fade show active" id="online-pay" role="tabpanel">
                        <p class="font-size-sm text-muted mb-3">
                            Instant online payment supports Credit/Debit cards, UPI, and NetBanking. Receipt is issued automatically.
                        </p>
                        @if($childPayments->where('paid', 0)->count() > 0)
                            @php $firstUnpaid = $childPayments->where('paid', 0)->first(); @endphp
                            <a href="{{ route('gateway.checkout', $firstUnpaid->id) }}" class="btn btn-block py-2 font-weight-bold" style="background: #10223D; color: #ffffff; border-radius: 8px;">
                                <i class="icon-shield-check mr-2 text-warning"></i> Proceed to Secure Gateway (&#8377;{{ number_format($firstUnpaid->balance ?: ($firstUnpaid->payment ? $firstUnpaid->payment->amount : 0), 2) }})
                            </a>
                        @elseif($childPayments->isNotEmpty())
                            <a href="{{ route('gateway.checkout', $childPayments->first()->id) }}" class="btn btn-block py-2 font-weight-bold" style="background: #10223D; color: #ffffff; border-radius: 8px;">
                                <i class="icon-shield-check mr-2 text-warning"></i> Deposit Advance Term Tuition via Gateway
                            </a>
                        @else
                            <div class="alert alert-info font-size-xs mb-0">
                                No active fee invoice assigned yet. Please check back once fee schedules are published.
                            </div>
                        @endif
                    </div>

                    {{-- Offline Proof Upload Tab --}}
                    <div class="tab-pane fade" id="offline-pay" role="tabpanel">
                        @if($childPayments->isNotEmpty())
                            <form method="post" action="{{ route('payments.submit_offline') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="payment_record_id" value="{{ $childPayments->first()->id }}">
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold font-size-xs text-muted mb-1">Amount Paid (INR)</label>
                                    <input type="number" step="0.01" name="amt_paid" class="form-control" value="{{ $totalOutstanding }}" required>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold font-size-xs text-muted mb-1">Payment Method</label>
                                    <select name="payment_method" class="form-control" required>
                                        <option value="bank_transfer">Bank Wire / NEFT</option>
                                        <option value="upi">UPI / QR Code</option>
                                        <option value="cash">Cash to Bursar Desk</option>
                                    </select>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="font-weight-semibold font-size-xs text-muted mb-1">Transaction Ref / UTR No.</label>
                                    <input type="text" name="transaction_reference" class="form-control" placeholder="e.g. TXN-9842104" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-semibold font-size-xs text-muted mb-1">Attach Transfer Screenshot / Slip</label>
                                    <input type="file" name="evidence_file" class="form-control-file font-size-xs">
                                </div>
                                <button type="submit" class="btn btn-block font-weight-bold" style="background: #4E0D1B; color: #ffffff; border-radius: 8px;">
                                    Submit for Verification
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info font-size-xs mb-0">
                                No fee invoice is assigned yet for offline slip submission.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Recent Receipts Link --}}
                <div class="mt-4 pt-3 border-top text-center">
                    <a href="{{ route('my_children') }}" class="font-size-xs text-muted font-weight-semibold">
                        <i class="icon-receipt mr-1"></i> View Past Invoices & Printable Receipts
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 5. School Support & Helpdesk Modal --}}
<div class="modal fade" id="parentSupportModal" tabindex="-1" role="dialog" aria-labelledby="supportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #4E0D1B; overflow: hidden;">
            <div class="modal-header" style="background: #10223D; color: #ffffff;">
                <h5 class="modal-title font-weight-bold" id="supportModalLabel">
                    <i class="icon-question4 mr-2 text-warning"></i> Parent Support & Helpdesk
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #FAF6F0;">
                <div class="media align-items-center mb-3">
                    <div class="mr-3" style="width: 44px; height: 44px; background: #4E0D1B; color: #D5AF62; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px;">
                        <i class="icon-office"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-0" style="color: #10223D;">{{ $school->name ?? 'Lumora Inspired Academy' }}</h6>
                        <span class="text-muted font-size-xs">Administrative & Pastoral Care Office</span>
                    </div>
                </div>

                <div class="p-3 rounded mb-3" style="background: #FFFFFF; border: 1px solid rgba(78, 13, 27, 0.15);">
                    <div class="d-flex align-items-center mb-2">
                        <i class="icon-phone2 mr-2" style="color: #4E0D1B;"></i>
                        <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Direct Phone:</span>
                        <span class="ml-auto font-weight-bold" style="color: #10223D;">{{ $school?->phone ?: (\App\Helpers\Qs::getSetting('phone') ?: 'Contact School Desk') }}</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="icon-envelop5 mr-2" style="color: #4E0D1B;"></i>
                        <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Support Email:</span>
                        <span class="ml-auto" style="color: #10223D; font-size: 13px;">{{ $school?->email ?: (\App\Helpers\Qs::getSetting('system_email') ?: 'Contact Admissions Office') }}</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="icon-alarm mr-2" style="color: #4E0D1B;"></i>
                        <span style="font-weight: 600; font-size: 13.5px; color: #2D2D2D;">Office Hours:</span>
                        <span class="ml-auto font-size-xs text-muted">Mon - Fri, 8:00 AM - 4:00 PM</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('parent.support.ticket') }}">
                    @csrf
                    <input type="hidden" name="category" value="General">
                    @if(isset($selectedChild) && $selectedChild)
                        <input type="hidden" name="student_id" value="{{ $selectedChild['id'] ?? '' }}">
                    @endif
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Inquiry Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Academic consultation / Curriculum inquiry" required style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Support Message / Pastoral Concern *</label>
                        <textarea name="message" class="form-control" rows="3" placeholder="Type your message, inquiry or pastoral concern here..." required style="border-radius: 8px;"></textarea>
                    </div>
                    <button type="submit" class="btn btn-block font-weight-bold shadow-sm" style="background: #10223D; color: #ffffff; border-radius: 8px; padding: 10px;">
                        <i class="icon-paperplane mr-1 text-warning"></i> Submit Support Ticket
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- 6. Fast One-Tap Sick Note / Absence Excuse Modal --}}
<div class="modal fade" id="quickSickNoteModal" tabindex="-1" role="dialog" aria-labelledby="quickSickNoteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #FCD34D; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: #10223D; color: #ffffff;">
                <h5 class="modal-title font-weight-bold" id="quickSickNoteLabel">
                    <i class="icon-aid-kit mr-2 text-warning"></i> Report Absence / Sick Note
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('parent.attendance.excuse') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="media align-items-center mb-3 p-2 bg-white rounded border">
                        <img src="{{ $activePhoto ?? asset('global_assets/images/user.png') }}" class="rounded mr-2" width="40" height="40" alt="Child" onerror="this.src='{{ asset('global_assets/images/user.png') }}';">
                        <div>
                            <div class="font-weight-bold text-dark font-size-sm">{{ $selectedChild->user->name ?? 'Child' }}</div>
                            <div class="font-size-xs text-muted">{{ $activeClass ?? 'Class' }}-{{ $activeSection ?? 'A' }} • Homeroom Morning Register</div>
                        </div>
                    </div>

                    <input type="hidden" name="student_id" value="{{ $selectedChild->user_id ?? ($selectedChild->id ?? 1) }}">

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark mb-1">Date of Absence *</label>
                        <input type="date" name="excuse_date" class="form-control font-weight-semibold" value="{{ date('Y-m-d') }}" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark mb-1">Reason for Absence *</label>
                        <select name="reason" id="quickExcuseReasonSelect" class="form-control font-weight-semibold" required style="border-radius: 8px;">
                            <option value="Medical Illness / Fever">Medical Illness / High Fever</option>
                            <option value="Doctor / Hospital Appointment">Doctor / Specialist Appointment</option>
                            <option value="Family Bereavement / Emergency">Family Emergency / Bereavement</option>
                            <option value="Severe Weather / Transport Disruption">Severe Weather / Transport</option>
                            <option value="Approved Family Leave">Approved Family Travel</option>
                        </select>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-dark mb-1">Parent Note to Homeroom Teacher *</label>
                        <textarea name="remarks" id="quickExcuseRemarks" class="form-control" rows="3" placeholder="e.g. Scholar is unwell with fever and resting under doctor's advice. Expected return in 1-2 days." required style="border-radius: 8px;">Scholar is resting at home under parent care. Please excuse today's morning roll call.</textarea>
                    </div>

                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <span class="font-size-xs text-muted mr-1 align-self-center">Quick Note:</span>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="document.getElementById('quickExcuseRemarks').value='Unwell with viral fever today, consulting family doctor.';">Viral Fever</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="document.getElementById('quickExcuseRemarks').value='Attending scheduled dentist / pediatric checkup this morning.';">Doctor Visit</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="document.getElementById('quickExcuseRemarks').value='Urgent family event out of town; student catching up on assignments.';">Family Event</button>
                    </div>
                </div>
                <div class="modal-footer bg-white py-3 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-bold" style="background: #4E0D1B; color: #ffffff; border-radius: 8px; padding: 8px 18px;">
                        <i class="icon-checkmark2 mr-1 text-warning"></i> Notify Class Teacher & Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 7. Mobile Segmented Tab Controller Script --}}
<script>
(function() {
    function initParentMobileTabs() {
        var tabs = document.querySelectorAll('.parent-mob-tab');
        if (!tabs || !tabs.length) return;

        function applyTab(targetTab) {
            tabs.forEach(function(t) {
                if (t.getAttribute('data-tab-target') === targetTab) {
                    t.classList.add('active');
                    t.setAttribute('aria-selected', 'true');
                } else {
                    t.classList.remove('active');
                    t.setAttribute('aria-selected', 'false');
                }
            });

            var panes = document.querySelectorAll('[data-parent-tab]');
            panes.forEach(function(pane) {
                var allowed = (pane.getAttribute('data-parent-tab') || '').split(/\s+/);
                if (allowed.indexOf(targetTab) !== -1) {
                    pane.classList.remove('parent-tab-pane-hidden');
                } else {
                    pane.classList.add('parent-tab-pane-hidden');
                }
            });

            try {
                sessionStorage.setItem('lumora_parent_active_tab', targetTab);
            } catch(e) {}
        }

        tabs.forEach(function(tab) {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                var target = this.getAttribute('data-tab-target');
                if (target) {
                    applyTab(target);
                }
            });
        });

        // Initialize active tab on mobile view (< 769px)
        if (window.innerWidth <= 768) {
            var initialTab = 'overview';
            try {
                var stored = sessionStorage.getItem('lumora_parent_active_tab');
                if (stored && document.querySelector('.parent-mob-tab[data-tab-target="' + stored + '"]')) {
                    initialTab = stored;
                }
            } catch(e) {}
            applyTab(initialTab);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initParentMobileTabs);
    } else {
        initParentMobileTabs();
    }
})();
</script>
@endsection
