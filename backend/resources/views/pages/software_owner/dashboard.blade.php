@extends('layouts.master')
@section('page_title', 'Platform Command Centre')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Updated:</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Platform Command Centre
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Global SaaS Platform Core &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Super Admin Clearance</span>
                <span class="badge badge-light-blue ml-1" style="font-size: 11px;">{{ $totalSchools }} Organizations</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('software_owner.onboard') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #4E0D1B; color: #FAF6F0;">
                <i class="icon-plus-circle2 mr-1 text-warning"></i> Onboard School
            </a>
            <a href="{{ route('software_owner.organizations') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-office mr-1 text-warning"></i> Organizations
            </a>
            <a href="{{ route('software_owner.subscriptions') }}" class="btn btn-gold-student font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-cash3 mr-1"></i> Subscriptions
            </a>
            <a href="{{ route('software_owner.revenue') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-stats-growth2 mr-1"></i> Revenue
            </a>
            <a href="{{ route('software_owner.account_managers') }}" class="btn btn-outline-gold font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFDF8; border: 1.5px solid #D5AF62; color: #10223D;">
                <i class="icon-users4 mr-1" style="color: #D5AF62;"></i> Account Managers
            </a>
            <a href="{{ route('software_owner.audit_log') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-history mr-1"></i> Audit Log
            </a>
        </div>
    </div>

    {{-- Universal Segmented Mobile Tab Switcher (APK / Mobile Friendly) --}}
    <div class="lumora-mobile-tabs" data-lumora-target="softwareOwnerTabs">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview" data-tab="overview">
            <i class="icon-grid mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="revenue" data-tab="revenue">
            <i class="icon-stats-bars2 mr-1"></i> Revenue
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="renewals" data-tab="renewals">
            <i class="icon-alarm mr-1"></i> Renewals
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="audit" data-tab="audit">
            <i class="icon-key mr-1"></i> Access Log
        </button>
    </div>

    <!-- Official Platform Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" data-lumora-tab="overview" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Platform Command &amp; Supervisory Telemetry</div>
                    <div class="font-size-xs text-muted">Global authority and oversight over all school organizations, subscription licensing tiers, institutional credential managers, and revenue telemetry.</div>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <span class="badge badge-light-blue font-weight-bold px-2 py-1" style="font-size: 11px;">{{ $totalSchools }} Organizations</span>
                <span class="badge badge-success font-weight-bold px-2 py-1" style="font-size: 11px; background: #E8F5E9; color: #2E7D32;">{{ $activeSchools }} Active</span>
                <span class="badge badge-gold-ring font-weight-bold px-2 py-1" style="font-size: 11px;">{{ $totalAccountManagers }} Officers</span>
            </div>
        </div>
    </div>

    <!-- TOP KPI STAT CARDS (4 Aligned Columns matching Teacher Portal) -->
    <div class="row mb-4" data-lumora-tab="overview">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-office" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Client Base</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ $totalSchools }} Schools</div>
                    <div class="font-size-xs text-muted">{{ $activeSchools }} Active Institutions</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                    <i class="icon-stats-growth2" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">MRR (Current Cycle)</div>
                    <div class="text-success font-weight-bold mt-1" style="font-size: 22px;">₹{{ number_format($currentMonthRevenue,0) }}</div>
                    <div class="font-size-xs text-muted">{{ $lastMonthRevenue > 0 ? round((($currentMonthRevenue - $lastMonthRevenue) / max(1,$lastMonthRevenue)) * 100, 1).'% vs prior' : 'Active run-rate' }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B68D40;">
                    <i class="icon-coin-dollar" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Annualized ARR</div>
                    <div class="font-weight-bold mt-1 text-dark" style="font-size: 22px;">₹{{ number_format($arr,0) }}</div>
                    <div class="font-size-xs text-muted">Run-Rate Projection</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-users4" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Census Accounts</div>
                    <div class="font-weight-bold mt-1" style="color: #4E0D1B; font-size: 22px;">{{ $totalUsers }}</div>
                    <div class="font-size-xs text-muted">{{ $totalStudents }} Students • {{ $totalTeachers }} Teachers</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. CHARTS ROW: REVENUE TREND & PLAN DISTRIBUTION -->
    <div class="row mb-4" data-lumora-tab="revenue overview">
        {{-- REVENUE TREND CHART --}}
        <div class="col-lg-8 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Financial Velocity</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-stats-bars2 mr-2" style="color: #D5AF62;"></i> Revenue Trend &bull; Last 12 Months
                        </h5>
                    </div>
                    <a href="{{ route('software_owner.revenue') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 8px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF; font-size: 12px; padding: 5px 14px;">
                        Full Analytics &rarr;
                    </a>
                </div>
                <div style="min-height: 220px;">
                    <canvas id="revenueChart" height="110"></canvas>
                </div>
            </div>
        </div>

        {{-- PLAN DISTRIBUTION --}}
        <div class="col-lg-4 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Subscription Mix</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-pie5 mr-2" style="color: #D5AF62;"></i> Active Schools by Plan
                        </h5>
                    </div>
                </div>
                @php
                $planColors = ['starter'=>'#D5AF62','growth'=>'#10B981','premium'=>'#762E42','mega'=>'#4E0D1B','ultimate'=>'#10223D','enterprise'=>'#B45309'];
                @endphp
                @foreach($planDistribution as $plan => $count)
                <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                    <div style="width: 10px; height: 10px; border-radius: 50%; background: {{ $planColors[$plan] ?? '#D5AF62' }}; flex-shrink: 0;"></div>
                    <div style="flex: 1; font-size: 13px; font-weight: 600; color: #10223D; text-transform: capitalize;">{{ $plan }}</div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $count }}</div>
                    <div style="width: 75px; height: 7px; background: #ECE4D8; border-radius: 999px; overflow: hidden;">
                        <div style="width: {{ $totalSchools > 0 ? round(($count/$totalSchools)*100) : 0 }}%; height: 100%; background: {{ $planColors[$plan] ?? '#D5AF62' }}; border-radius: 999px;"></div>
                    </div>
                </div>
                @endforeach
                @if(empty($planDistribution))
                <div class="text-center py-4" style="color: #8C7863; font-size: 13px;">No active institutional subscriptions recorded yet</div>
                @endif
            </div>
        </div>
    </div>

    <!-- 4. RENEWAL ALERTS & RECENT ONBOARDING -->
    <div class="row mb-4" data-lumora-tab="renewals overview">
        {{-- EXPIRING SOON --}}
        <div class="col-lg-6 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #B45309; letter-spacing: 0.6px;">Renewal Telemetry</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-alarm mr-2 text-warning"></i> Expiring in 30 Days
                        </h5>
                    </div>
                    @if($expiringSoon->isNotEmpty())
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: #FEF3C7; color: #B45309; border-radius: 6px; border: 1px solid rgba(245, 158, 11, 0.3);">
                        {{ $expiringSoon->count() }} Due
                    </span>
                    @endif
                </div>
                @forelse($expiringSoon as $school)
                <div class="d-flex align-items-center justify-content-between p-2 rounded mb-1" style="background: #FFFDF8; border: 1px solid #ECE4D8;">
                    <div>
                        <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $school->name }}</div>
                        <div style="font-size: 11.5px; color: #8C7863;">{{ ucfirst($school->subscription_plan) }} Tier &bull; Expires {{ \Carbon\Carbon::parse($school->subscription_expires_at)->format('d M Y') }}</div>
                    </div>
                    <span class="badge badge-danger px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;">
                        {{ \Carbon\Carbon::parse($school->subscription_expires_at)->diffInDays(now()) }}d left
                    </span>
                </div>
                @empty
                <div class="text-center py-4" style="color: #8C7863;">
                    <i class="icon-shield-check text-success" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                    All subscriptions are in active good standing (0 renewals due in 30 days)
                </div>
                @endforelse
            </div>
        </div>

        {{-- RECENTLY ONBOARDED SCHOOLS --}}
        <div class="col-lg-6 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Expansion Pipeline</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-office mr-2" style="color: #D5AF62;"></i> Recently Onboarded
                        </h5>
                    </div>
                    <a href="{{ route('software_owner.organizations') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 8px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF; font-size: 12px; padding: 5px 14px;">
                        View All &rarr;
                    </a>
                </div>
                @foreach($recentSchools as $school)
                <div class="d-flex align-items-center p-2 rounded mb-1" style="background: #FFFDF8; border: 1px solid #ECE4D8; gap: 12px;">
                    <div style="width: 38px; height: 38px; background: rgba(78, 13, 27, 0.08); border: 1px solid rgba(213, 175, 98, 0.4); border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #4E0D1B; font-weight: 800;">
                        {{ strtoupper(substr($school->name,0,1)) }}
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 13.5px; font-weight: 700; color: #10223D; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $school->name }}</div>
                        <div style="font-size: 11.5px; color: #8C7863;">{{ ucfirst($school->subscription_plan) }} Plan &bull; {{ $school->users_count ?? 0 }} Registered Users</div>
                    </div>
                    <span class="badge {{ $school->status === 'active' ? 'badge-success' : 'badge-danger' }} px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;">
                        {{ ucfirst($school->status) }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 5. RECENT CREDENTIAL OPERATIONS (Account Manager Audit) -->
    <div class="teacher-card p-4 mb-4" data-lumora-tab="audit">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Access Governance</span>
                <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-key mr-2" style="color: #D5AF62;"></i> Recent Account Manager Activity
                </h5>
            </div>
            <a href="{{ route('software_owner.audit_log') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 8px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF; font-size: 12px; padding: 5px 14px;">
                Full Platform Log &rarr;
            </a>
        </div>
        @if($recentCredentialOps->isEmpty())
        <div class="text-center py-4" style="color: #8C7863;">No credential operations recorded yet.</div>
        @else
        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Action</th>
                        <th style="padding: 12px 18px;">Target User</th>
                        <th style="padding: 12px 18px;">Performed By</th>
                        <th style="padding: 12px 18px; text-align: right;">Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentCredentialOps as $log)
                    @php
                    $actionBadges = [
                        'created'        => ['#E8F5E9','#2E7D32'],
                        'password_reset' => ['#FEF3C7','#92400E'],
                        'deactivated'    => ['#FEE2E2','#DC2626'],
                        'reactivated'    => ['#E8F5E9','#2E7D32'],
                        'updated'        => ['#FAF6F0','#10223D']
                    ];
                    $ab = $actionBadges[$log->action] ?? ['#FAF6F0','#10223D'];
                    @endphp
                    <tr>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-2 py-1 font-weight-bold" style="background: {{ $ab[0] }}; color: {{ $ab[1] }}; border-radius: 6px; font-size: 11px; text-transform: capitalize;">
                                {{ str_replace('_', ' ', $log->action) }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px;">
                            <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $log->target_user_name ?? '—' }}</div>
                            <div style="font-size: 11.5px; color: #8C7863;">{{ ucfirst(str_replace('_', ' ', $log->target_user_type)) }}</div>
                        </td>
                        <td style="padding: 14px 18px; font-size: 13px; color: #334155;">
                            {{ $log->performer->name ?? 'System' }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; text-align: right;">
                            {{ $log->created_at->diffForHumans() }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <!-- 5B. SELF-SERVE SCHOOL TRIAL REQUESTS PIPELINE -->
    <div class="teacher-card p-4 mb-4" data-lumora-tab="overview">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Inbound SaaS Leads</span>
                <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-rocket mr-2" style="color: #D5AF62;"></i> School Trial &amp; Demo Requests
                </h5>
            </div>
            <span class="badge badge-light border font-weight-bold">{{ isset($trialRequests) ? $trialRequests->where('status', 'pending')->count() : 0 }} Pending</span>
        </div>
        @if(empty($trialRequests) || $trialRequests->isEmpty())
            <div class="text-center py-4" style="color: #8C7863;">No public school trial requests yet. Prospects can submit requests via the Login page trial link.</div>
        @else
            <div class="table-responsive">
                <table class="table student-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>School / Board</th>
                            <th>Contact</th>
                            <th>Location &amp; Strength</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trialRequests as $tr)
                        <tr>
                            <td>
                                <div class="font-weight-bold text-dark">{{ $tr->school_name }}</div>
                                <small class="text-muted">{{ $tr->board ?: 'CBSE' }}</small>
                            </td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $tr->contact_name }}</div>
                                <small class="text-muted">{{ $tr->email }} &bull; {{ $tr->phone }}</small>
                            </td>
                            <td>
                                <div class="text-dark">{{ trim(($tr->city ?: '') . ($tr->state ? ', ' . $tr->state : ''), ', ') ?: 'India' }}</div>
                                <small class="text-muted">{{ $tr->student_strength ? number_format($tr->student_strength) . ' students' : 'Strength N/A' }}</small>
                            </td>
                            <td>
                                <span class="badge {{ $tr->status === 'onboarded' ? 'badge-success' : ($tr->status === 'pending' ? 'badge-warning' : 'badge-secondary') }}">{{ ucfirst($tr->status) }}</span>
                            </td>
                            <td class="text-right" style="white-space: nowrap;">
                                @if($tr->status === 'pending')
                                    <form method="POST" action="{{ route('software_owner.trial_requests.status', $tr->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="contacted">
                                        <button type="submit" class="btn btn-xs btn-outline-primary mr-1">Mark Contacted</button>
                                    </form>
                                @endif
                                <a href="{{ route('software_owner.onboard', ['trial_id' => $tr->id]) }}" class="btn btn-xs btn-dark">Provision</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- 6. STAT SUMMARY FOOTER ROW -->
    <div class="row" data-lumora-tab="overview">
        <div class="col-md-3 mb-3">
            <div class="teacher-card p-3 text-center h-100">
                <div style="font-size: 26px; font-weight: 800; color: #B45309;">{{ $totalSchools }}</div>
                <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 4px;">Total Organizations</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="teacher-card p-3 text-center h-100">
                <div style="font-size: 26px; font-weight: 800; color: #10B981;">₹{{ number_format($totalRevenueLtm/1000,1) }}K</div>
                <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 4px;">LTM Platform Revenue</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="teacher-card p-3 text-center h-100">
                <div style="font-size: 26px; font-weight: 800; color: #4E0D1B;">{{ $totalAccountManagers }}</div>
                <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 4px;">Account Managers</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="teacher-card p-3 text-center h-100">
                <div style="font-size: 26px; font-weight: 800; color: #10223D;">{{ $trialSchools }}</div>
                <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 4px;">Active Trial Licenses</div>
            </div>
        </div>
    </div>

</div>

</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
(function() {
    const labels = @json(array_column($monthlyRevenue, 'label'));
    const data   = @json(array_column($monthlyRevenue, 'amount'));

    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue (₹)',
                data: data,
                backgroundColor: function(ctx) {
                    const chart = ctx.chart;
                    const {ctx: c, chartArea} = chart;
                    if (!chartArea) return 'rgba(213, 175, 98, 0.7)';
                    const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(213, 175, 98, 0.95)');
                    gradient.addColorStop(1, 'rgba(78, 13, 27, 0.45)');
                    return gradient;
                },
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => '₹' + ctx.parsed.y.toLocaleString('en-IN')
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#8C7863' } },
                y: {
                    grid: { color: 'rgba(16, 34, 61, 0.05)' },
                    ticks: {
                        font: { size: 10 }, color: '#8C7863',
                        callback: v => '₹' + (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)
                    }
                }
            }
        }
    });
})();
</script>
@endsection
