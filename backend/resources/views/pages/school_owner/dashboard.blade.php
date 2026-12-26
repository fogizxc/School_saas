@extends('layouts.master')
@section('page_title', 'School Owner Dashboard')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- 1. Clean Executive Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div class="d-flex align-items-center">
            <div class="mr-3 p-1 bg-white rounded border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; border-color: #E2E8F0;">
                <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" style="width: 40px; height: 40px; object-fit: contain;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
            </div>
            <div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <h2 class="font-weight-bold text-dark mb-0" style="font-size: 24px; letter-spacing: -0.4px;">
                        School Owner Dashboard
                    </h2>
                    <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;">
                        Session: {{ Qs::getCurrentSession() ?: '2026-2027' }}
                    </span>
                </div>
                <p class="text-muted mb-0 font-size-sm mt-0.5">
                    {{ \App\Services\TenantContext::getSchool()->name ?? 'Executive Office' }} &bull; Institutional Governance &bull; {{ date('F j, Y') }}
                </p>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('owner.backup.download') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px;" title="Download Encrypted Institutional Data Archive">
                <i class="icon-download4 mr-1 text-primary"></i> Archive
            </a>
            <a href="{{ route('owner.export_financial_csv') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px;" title="Export Student Fee Ledger to CSV">
                <i class="icon-file-excel mr-1 text-success"></i> Financial CSV
            </a>
            <button type="button" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" data-toggle="modal" data-target="#issueDecreeModal" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-megaphone mr-1 text-muted"></i> New Notice
            </button>
            <a href="{{ route('owner.session_rollover') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-calendar52 mr-1 text-muted"></i> Session Rollover
            </a>
            <a href="{{ route('owner.classes') }}" class="btn font-weight-medium px-3 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                <i class="icon-windows2 mr-1"></i> Manage Classes
            </a>
            <a href="{{ route('owner.fee_structures') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-calculator2 mr-1 text-muted"></i> Set Fee Structures
            </a>
        </div>
    </div>

    {{-- Campus Launch Checklist & Milestones --}}
    @if(isset($setupPercentage) && $setupPercentage < 100)
        <div class="card border mb-4 shadow-sm" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap: 8px;">
                    <div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;">
                                Campus Launch Checklist
                            </span>
                            <span class="font-weight-bold text-dark font-size-sm">School Onboarding &amp; Setup Progress</span>
                        </div>
                        <p class="text-muted font-size-xs mb-0 mt-1">
                            Complete these core milestones to verify your school configuration for staff and parents.
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="h4 font-weight-bold text-dark mb-0">{{ $setupPercentage }}%</span>
                        <small class="text-muted d-block font-size-xs">{{ $completedStepsCount }} of {{ $totalStepsCount }} Completed</small>
                    </div>
                </div>

                <div class="progress mb-3" style="height: 6px; border-radius: 9999px; background: #F1F5F9;">
                    <div class="progress-bar" role="progressbar" style="width: {{ $setupPercentage }}%; background: #181613; border-radius: 9999px;" aria-valuenow="{{ $setupPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                <div class="row" style="gap: 10px 0;">
                    @foreach($setupSteps as $step)
                        <div class="col-md-4 col-lg-2 mb-2 mb-lg-0">
                            <div class="p-3 rounded border h-100 d-flex flex-column justify-content-between" style="background: {{ $step['done'] ? '#F0FDF4' : '#FFFFFF' }}; border-color: {{ $step['done'] ? '#BBF7D0' : '#E2E8F0' }} !important; border-radius: 8px;">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                                        <i class="{{ $step['icon'] }} font-size-xs text-muted"></i>
                                        @if($step['done'])
                                            <span class="badge badge-success px-1.5 py-0.5 font-size-xs font-weight-medium" style="background: #16A34A;">
                                                Done
                                            </span>
                                        @else
                                            <span class="badge border text-muted px-1.5 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">
                                                Pending
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-weight-bold text-dark font-size-xs mb-1">{{ $step['title'] }}</div>
                                    <small class="text-muted d-block font-size-xs" style="line-height: 1.35;">{{ $step['description'] }}</small>
                                </div>
                                <div class="mt-2.5 pt-2 border-top">
                                    <a href="{{ $step['action_url'] }}" class="font-weight-medium font-size-xs {{ $step['done'] ? 'text-muted' : 'text-primary' }}">
                                        {{ $step['action_text'] }} &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Day-End Cash Handover Alert --}}
    @if(isset($todayPendingCash) && $todayPendingCash > 0)
        <div class="card border mb-4 shadow-sm" style="border-radius: 12px; border-color: #FDE68A; background: #FFFBEB;">
            <div class="card-body p-3.5 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 40px; height: 40px; background: rgba(217, 119, 6, 0.15); color: #B45309; min-width: 40px;">
                        <i class="icon-cash3 font-size-base"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">
                            &#8377;{{ number_format($todayPendingCash, 2) }} physical cash collected today awaiting institutional sign-off.
                        </div>
                        <small class="text-muted">Reconcile counter receipts and verify physical cash in register before day-end vault closure.</small>
                    </div>
                </div>
                <div>
                    <a href="{{ route('owner.cash_handover') }}" class="btn btn-sm btn-dark font-weight-medium px-3 py-1.5" style="border-radius: 6px;">
                        Review &amp; Acknowledge Handover &rarr;
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- 2. Four Key High-Level Executive Metrics --}}
    <div class="row mb-4" style="gap: 14px 0;">
        {{-- Stat 1: Classes & Sections --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Academic Classes</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                        <i class="icon-windows2 font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">{{ is_countable($classes) ? count($classes) : $classes->count() }}</span>
                    <span class="font-size-xs text-muted">Classes Defined</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <a href="{{ route('owner.classes') }}" class="font-weight-medium text-primary">Manage Classes &rarr;</a>
                </div>
            </div>
        </div>

        {{-- Stat 2: Enrolled Students --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Active Students</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                        <i class="icon-users4 font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">{{ $totalStudents }}</span>
                    <span class="font-size-xs text-muted">Enrolled Students</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>Enrolled by Account Manager</span>
                </div>
            </div>
        </div>

        {{-- Stat 3: Total Collections --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">Fee Collections</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                        <i class="icon-cash font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">&#8377;{{ number_format($totalFeesCollected, 0) }}</span>
                    <span class="badge border font-weight-medium font-size-xs text-success ml-1" style="background: #F0FDF4; border-color: #BBF7D0;">
                        {{ $collectionRate }}%
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <a href="{{ route('owner.finances') }}" class="font-weight-medium text-primary">Financial Overview &rarr;</a>
                </div>
            </div>
        </div>

        {{-- Stat 4: SaaS Plan Status --}}
        <div class="col-md-3 col-6">
            <div class="card border shadow-sm h-100 p-3" style="border-radius: 12px; border: 1.5px solid #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-muted font-weight-medium" style="font-size: 12px; color: #64748B;">SaaS Platform</span>
                    <div class="rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                        <i class="icon-certificate font-size-sm"></i>
                    </div>
                </div>
                @php
                    $curSchool = \App\Services\TenantContext::getSchool();
                    $planName = ucfirst($curSchool ? ($curSchool->subscription_plan ?: 'Standard') : 'Standard');
                    $daysLeft = $curSchool ? $curSchool->daysLeftInSubscription() : 365;
                @endphp
                <div class="d-flex align-items-baseline my-1">
                    <span class="h3 font-weight-bold text-dark mb-0 mr-2" style="font-size: 24px; font-weight: 700; color: #0F172A;">{{ $planName }}</span>
                    <span class="font-size-xs text-muted">Tier</span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                    <span>License Active ({{ $daysLeft }}d remaining)</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Core Operational Governance Cards (Classes & Fee Structures) --}}
    <div class="row mb-4" style="gap: 14px 0;">
        {{-- Card 1: Classes & Sections --}}
        <div class="col-md-6">
            <div class="card border shadow-sm h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="rounded p-2 mr-3 d-flex align-items-center justify-content-center" style="background: #F1F5F9; color: #475569; border-radius: 8px;">
                            <i class="icon-windows2 font-size-base"></i>
                        </div>
                        <div>
                            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Academic Classes &amp; Sections</h5>
                            <small class="text-muted">Configure educational class tiers and section counts</small>
                        </div>
                    </div>
                    <a href="{{ route('owner.classes') }}" class="btn btn-sm btn-light border font-weight-medium" style="border-radius: 6px;">
                        Manage Classes &rarr;
                    </a>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted font-size-sm mb-3">
                        As school owner, you define the educational hierarchy for your school.
                        Define class levels and configure assigned section counts. Scholars are enrolled into sections by the Account Manager.
                    </p>
                    <div class="p-3 bg-light rounded d-flex align-items-center justify-content-between mb-3" style="border-radius: 8px;">
                        <div>
                            <span class="text-muted font-size-xs d-block font-weight-medium">Current Setup</span>
                            <span class="font-weight-bold text-dark font-size-sm">
                                {{ is_countable($classes) ? count($classes) : $classes->count() }} Class Level(s) Configured
                            </span>
                        </div>
                        <a href="{{ route('owner.classes') }}" class="btn btn-sm font-weight-medium px-3 text-white" style="background: #181613; border-radius: 6px;">
                            <i class="icon-plus2 mr-1"></i> Manage Classes
                        </a>
                    </div>
                    <div class="font-size-xs text-muted">
                        <i class="icon-shield-check text-success mr-1"></i>
                        Scholars are subsequently enrolled and admitted into these sections by your <strong>Account Manager</strong>.
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Fee Structure Builder --}}
        <div class="col-md-6">
            <div class="card border shadow-sm h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="rounded p-2 mr-3 d-flex align-items-center justify-content-center" style="background: #F1F5F9; color: #475569; border-radius: 8px;">
                            <i class="icon-calculator2 font-size-base"></i>
                        </div>
                        <div>
                            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Class Fee Structures</h5>
                            <small class="text-muted">Set Annual Fees, Term Fees &amp; Installments</small>
                        </div>
                    </div>
                    <a href="{{ route('owner.fee_structures') }}" class="btn btn-sm btn-light border font-weight-medium" style="border-radius: 6px;">
                        Set Fee Structures &rarr;
                    </a>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted font-size-sm mb-3">
                        Configure tuition fees, development funds, and installment structures for each class.
                        Once published, fee schedules automatically synchronize with the Bursar desk and Parent Portal.
                    </p>
                    <div class="p-3 bg-light rounded d-flex align-items-center justify-content-between mb-3" style="border-radius: 8px;">
                        <div>
                            <span class="text-muted font-size-xs d-block font-weight-medium">Fee Matrix</span>
                            <span class="font-weight-bold text-dark font-size-sm">
                                Standardized Annual &amp; Term-wise Matrix
                            </span>
                        </div>
                        <a href="{{ route('owner.fee_structures') }}" class="btn btn-sm btn-light border font-weight-medium px-3" style="border-radius: 6px;">
                            <i class="icon-calculator2 mr-1"></i> Set Fee Structures
                        </a>
                    </div>
                    <div class="font-size-xs text-muted">
                        <i class="icon-checkmark2 text-success mr-1"></i>
                        Published fee schedules synchronize directly with Bursar counter collections and student billing.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Class-Wise Fee Defaulter Aging & Recovery Matrix --}}
    <div class="card border mb-4 shadow-sm" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between flex-wrap border-bottom" style="gap: 10px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0 font-size-base">Class-Wise Fee Defaulter Aging &amp; Recovery Matrix</h5>
                <small class="text-muted">Real-time class-by-class fee recovery, arrears tracking, and student fee clearance radar</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('owner.classes') }}" class="btn btn-sm btn-light border font-weight-medium" style="border-radius: 6px;">
                    <i class="icon-windows2 mr-1 text-muted"></i> Manage Classes
                </a>
                <a href="{{ route('owner.fee_structures') }}" class="btn btn-sm btn-light border font-weight-medium" style="border-radius: 6px;">
                    <i class="icon-calculator2 mr-1 text-muted"></i> Fee Structures
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            @if(!isset($classWiseDefaulters) || (is_countable($classWiseDefaulters) && count($classWiseDefaulters) === 0))
                <div class="text-center py-5 text-muted">
                    <p class="mb-2 font-size-sm">No academic classes configured yet.</p>
                    <a href="{{ route('owner.classes') }}" class="btn btn-sm font-weight-medium text-white" style="background: #181613;">
                        <i class="icon-plus2 mr-1"></i> Create Your First Class
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light font-size-xs text-uppercase text-muted border-bottom" style="letter-spacing: 0.5px;">
                            <tr>
                                <th class="pl-4 py-2.5">Class Level</th>
                                <th class="py-2.5">Enrolled Students</th>
                                <th class="py-2.5">Fee Standing &amp; Clearance</th>
                                <th class="text-right py-2.5">Total Collected</th>
                                <th class="text-right py-2.5">Outstanding Overdue</th>
                                <th style="width: 150px;" class="py-2.5">Recovery Rate</th>
                                <th class="text-right pr-4 py-2.5">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($classWiseDefaulters as $row)
                                <tr>
                                    <td class="pl-4">
                                        <div class="d-flex align-items-center">
                                            <div class="rounded d-flex align-items-center justify-content-center mr-2 font-weight-medium" style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; font-size: 12px; border-radius: 6px;">
                                                <i class="icon-graduation2"></i>
                                            </div>
                                            <div>
                                                <span class="font-weight-bold text-dark font-size-sm">{{ $row->class_name }}</span>
                                                <div class="font-size-xs text-muted">
                                                    Session {{ Qs::getCurrentSession() ?: '2026-2027' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark font-size-sm">{{ $row->enrolled_count }}</span>
                                        <span class="text-muted font-size-xs">scholar(s)</span>
                                    </td>
                                    <td>
                                        @if($row->enrolled_count === 0)
                                            <span class="badge border text-muted px-2 py-0.5 font-size-xs" style="background: #F8FAFC;">No Scholars</span>
                                        @elseif($row->defaulters_count === 0)
                                            <span class="badge badge-success px-2 py-0.5 font-size-xs font-weight-medium" style="background: #16A34A;">
                                                <i class="icon-checkmark2 mr-0.5"></i> 100% Cleared
                                            </span>
                                        @else
                                            <span class="badge badge-{{ $row->risk_badge }} px-2 py-0.5 font-size-xs font-weight-medium">
                                                {{ $row->defaulters_count }} Overdue
                                            </span>
                                            <small class="text-muted d-block font-size-xs mt-0.5">{{ $row->cleared_count }} cleared</small>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-medium text-dark font-size-sm">
                                        &#8377;{{ number_format($row->total_collected, 2) }}
                                    </td>
                                    <td class="text-right">
                                        @if($row->total_outstanding > 0)
                                            <span class="font-weight-bold text-danger font-size-sm">
                                                &#8377;{{ number_format($row->total_outstanding, 2) }}
                                            </span>
                                        @else
                                            <span class="text-success font-weight-medium font-size-sm">
                                                &#8377;0.00
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 mr-2" style="height: 6px; border-radius: 9999px; background: #F1F5F9;">
                                                <div class="progress-bar bg-{{ $row->risk_badge == 'danger' ? 'danger' : ($row->risk_badge == 'warning' ? 'warning' : 'success') }}" style="width: {{ $row->collection_percentage }}%; border-radius: 9999px;"></div>
                                            </div>
                                            <span class="font-weight-medium font-size-xs text-dark">{{ $row->collection_percentage }}%</span>
                                        </div>
                                    </td>
                                    <td class="text-right pr-4">
                                        <a href="{{ route('owner.fee_structures') }}" class="btn btn-sm btn-light border font-weight-medium py-0.5 px-2 text-dark" style="border-radius: 6px; font-size: 11.5px;">
                                            Fee Schedule
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- 5. Executive Integrations (1% Offline Commission + Meta WhatsApp) --}}
    <div class="row" style="gap: 14px 0;">
        {{-- Offline Processing Commission --}}
        <div class="col-md-6">
            <div class="card border shadow-sm h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                    <div class="d-flex align-items-center" style="gap: 14px;">
                        <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F1F5F9; color: #475569; border-radius: 8px;">
                            <i class="icon-coins font-size-lg"></i>
                        </div>
                        <div>
                            <h6 class="font-weight-bold text-dark mb-0.5 font-size-sm">1% Offline Fee Commission Bill</h6>
                            <p class="text-muted font-size-xs mb-0" style="max-width: 380px;">
                                Per-student offline billing ledger for counter payments with admission numbers and receipt cycles.
                            </p>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('owner.offline_commission') }}" class="btn btn-light border btn-sm font-weight-medium px-3" style="border-radius: 6px;">
                            View Bill &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Meta WhatsApp Cloud API & Official Email SMTP --}}
        @php
            $curSchool = \App\Services\TenantContext::getSchool();
            $isWaConfigured = $curSchool && $curSchool->isMetaWhatsAppConfigured();
            $isSmtpConfigured = $curSchool && $curSchool->isSmtpConfigured();
        @endphp
        <div class="col-md-6">
            <div class="card border shadow-sm h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                    <div class="d-flex align-items-center" style="gap: 14px;">
                        <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F1F5F9; color: #475569; border-radius: 8px;">
                            <i class="icon-bubbles4 font-size-lg"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <h6 class="font-weight-bold text-dark mb-0.5 font-size-sm">WhatsApp BYOK &amp; Email SMTP</h6>
                                @if($isWaConfigured)
                                    <span class="badge badge-success px-1.5 py-0.5 font-size-xs font-weight-normal" style="background: #16A34A;">WA Active</span>
                                @else
                                    <span class="badge border text-muted px-1.5 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">WA Pending</span>
                                @endif
                                @if($isSmtpConfigured)
                                    <span class="badge badge-success px-1.5 py-0.5 font-size-xs font-weight-normal" style="background: #16A34A;">SMTP Active</span>
                                @else
                                    <span class="badge border text-muted px-1.5 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">SMTP Pending</span>
                                @endif
                            </div>
                            <p class="text-muted font-size-xs mb-0" style="max-width: 380px;">
                                Configure Meta WABA credentials and your school's official SMTP Email + App Password for automated alerts and login sharing.
                            </p>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('owner.whatsapp_settings') }}" class="btn btn-light border btn-sm font-weight-medium px-3" style="border-radius: 6px;">
                            Configure &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Modal: New Notice --}}
<div class="modal fade" id="issueDecreeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border shadow-sm" style="border-radius: 12px; border-color: #E2E8F0;">
            <div class="modal-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <h5 class="modal-title font-weight-bold text-dark font-size-base">
                    Publish School Announcement
                </h5>
                <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.directives.store') }}">
                @csrf
                <div class="modal-body p-4 bg-light">
                    <div class="mb-3 p-2 bg-white rounded border d-flex align-items-center flex-wrap" style="gap: 6px; border-color: #E2E8F0;">
                        <span class="font-size-xs text-muted mr-1">Fast Templates:</span>
                        <button type="button" class="btn btn-xs btn-light border font-weight-medium" onclick="setDecreeTemplate('weather')">Weather Closure</button>
                        <button type="button" class="btn btn-xs btn-light border font-weight-medium" onclick="setDecreeTemplate('fees')">Fee Clearance Notice</button>
                        <button type="button" class="btn btn-xs btn-light border font-weight-medium" onclick="setDecreeTemplate('ptm')">Parent-Teacher Meeting</button>
                        <button type="button" class="btn btn-xs btn-light border font-weight-medium" onclick="setDecreeTemplate('sports')">Annual Sports Day</button>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-medium text-dark font-size-xs mb-1">Announcement Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="decree_title_input" class="form-control" placeholder="e.g. Exam Schedule &amp; Reporting Dates" required style="border-radius: 6px;">
                    </div>

                    <div class="row mb-3" style="gap: 10px 0;">
                        <div class="col-md-6">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Target Audience <span class="text-danger">*</span></label>
                            <select name="audience" id="decree_audience_select" class="form-control" required style="border-radius: 6px;">
                                <option value="all">Entire Academy (Staff, Parents &amp; Students)</option>
                                <option value="teachers">Faculty Only</option>
                                <option value="parents">Parents Only</option>
                                <option value="students">Student Body Only</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Urgency Level <span class="text-danger">*</span></label>
                            <select name="priority" id="decree_priority_select" class="form-control" required style="border-radius: 6px;">
                                <option value="normal">Normal Priority</option>
                                <option value="high">High Importance</option>
                                <option value="urgent">Urgent / Emergency Decree</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-medium text-dark font-size-xs mb-1">Decree Body Text <span class="text-danger">*</span></label>
                        <textarea name="message" id="decree_message_textarea" rows="4" class="form-control" placeholder="Full directive text dispatched to target audiences..." required style="border-radius: 6px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-white py-2.5 px-4 border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-light btn-sm font-weight-medium border" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-bold px-3 text-white" style="background: #181613; border-radius: 6px;">
                        Dispatch Official Decree
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.setDecreeTemplate = function(type) {
    const titleInput = document.getElementById('decree_title_input');
    const audienceSelect = document.getElementById('decree_audience_select');
    const prioritySelect = document.getElementById('decree_priority_select');
    const msgArea = document.getElementById('decree_message_textarea');

    if (type === 'weather') {
        titleInput.value = 'Severe Weather Campus Closure & Transition to Home Review';
        audienceSelect.value = 'all';
        prioritySelect.value = 'urgent';
        msgArea.value = 'Due to adverse meteorological advisories and road safety warnings, the physical school campus will remain closed tomorrow. All scholars are advised to review digital homework assignments on their portal. Regular classes will resume following administrative clearance.';
    } else if (type === 'fees') {
        titleInput.value = 'Term Academic Tuition Settlement & Examination Clearance Deadline';
        audienceSelect.value = 'parents';
        prioritySelect.value = 'high';
        msgArea.value = 'Notice to parents: Please ensure all outstanding term fee installments are settled at the bursary or via the parent application prior to terminal examination gate lock.';
    } else if (type === 'ptm') {
        titleInput.value = 'Mandatory Parent-Teacher Conference & Academic Review';
        audienceSelect.value = 'parents';
        prioritySelect.value = 'high';
        msgArea.value = 'The institution formally invites parents and legal guardians for the quarterly Parent-Teacher Review Conference to discuss curriculum mastery, attendance records, and personal development.';
    } else if (type === 'sports') {
        titleInput.value = 'Annual Inter-House Athletics & Sports Championship';
        audienceSelect.value = 'all';
        prioritySelect.value = 'normal';
        msgArea.value = 'The Annual Institutional Athletics and Sports Meet is scheduled for the upcoming weekend. Parents, alumni, and faculty are cordially invited to celebrate student athletic achievement.';
    }
};
</script>
@endsection
