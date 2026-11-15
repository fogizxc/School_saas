@extends('layouts.master')
@section('page_title', 'Credential Dashboard')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FEE2E2; border-color: #EF4444; color: #991B1B; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-warning2 mr-1"></i> Error!</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Credential Operations Centre
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Access &amp; Identity Governance &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Scope: {{ Auth::user()->school->name ?? 'All Client Organizations' }}</span>
                <span class="badge badge-light-blue ml-1" style="font-size: 11px;">{{ $totalManaged }} Managed Accounts</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('account_manager.credentials') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-users4 mr-1 text-warning"></i> Manage Credentials
            </a>
            <a href="{{ route('account_manager.audit_log') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-history mr-1"></i> Audit Log
            </a>
        </div>
    </div>

    {{-- Universal Segmented Mobile Tab Switcher (APK / Mobile Friendly) --}}
    <div class="lumora-mobile-tabs" data-lumora-target="accountManagerTabs">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview" data-tab="overview">
            <i class="icon-grid mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="roles" data-tab="roles">
            <i class="icon-pie5 mr-1"></i> Role Census
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="activity" data-tab="activity">
            <i class="icon-history mr-1"></i> Audit Telemetry
        </button>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" data-lumora-tab="overview" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Account Operations &amp; Identity Command</div>
                    <div class="font-size-xs text-muted">Direct oversight of school identities. Click any role card below to view, provision, or reset passwords for that specific user group.</div>
                </div>
            </div>
            <a href="{{ route('account_manager.credentials') }}" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; padding: 6px 14px;">
                <i class="icon-users4 mr-1 text-warning"></i> Open Directory &rarr;
            </a>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm" data-lumora-tab="overview">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click any card below to filter accounts by role</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Use <strong>Auto-Reset</strong> for instant 1-click password recovery</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Check <strong>Audit Log</strong> to trace all credential actions</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Quick Launch
            </span>
        </div>
    </div>

    <!-- TOP KPI STAT CARDS (Clickable for Non-Tech Ease) -->
    <div class="row mb-4" data-lumora-tab="overview">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}" class="text-decoration-none d-block h-100">
                <div class="teacher-card p-3 h-100 d-flex align-items-center hover-elevation" style="transition: all 0.2s ease;">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                        <i class="icon-users4" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Active Directory</div>
                        <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ $totalManaged }}</div>
                        <div class="font-size-xs text-muted">All Accounts &rarr;</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}?role=student" class="text-decoration-none d-block h-100">
                <div class="teacher-card p-3 h-100 d-flex align-items-center hover-elevation" style="transition: all 0.2s ease;">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-graduation2" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Enrolled Learners</div>
                        <div class="font-weight-bold mt-1" style="color: #4E0D1B; font-size: 22px;">{{ $totalStudents }}</div>
                        <div class="font-size-xs text-muted">Student Accounts &rarr;</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}?role=teacher" class="text-decoration-none d-block h-100">
                <div class="teacher-card p-3 h-100 d-flex align-items-center hover-elevation" style="transition: all 0.2s ease;">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-pencil5" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Instructors</div>
                        <div class="text-success font-weight-bold mt-1" style="font-size: 22px;">{{ $totalTeachers }}</div>
                        <div class="font-size-xs text-muted">Faculty Accounts &rarr;</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}?role=parent" class="text-decoration-none d-block h-100">
                <div class="teacher-card p-3 h-100 d-flex align-items-center hover-elevation" style="transition: all 0.2s ease;">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                        <i class="icon-home4" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Families</div>
                        <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ $totalParents }}</div>
                        <div class="font-size-xs text-muted">Parent Accounts &rarr;</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- 3. ROLE BREAKDOWN & QUICK OPERATIONS -->
    <div class="row mb-4" data-lumora-tab="roles overview">
        {{-- ROLE BREAKDOWN --}}
        <div class="col-md-5 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Cadre Census</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-pie5 mr-2" style="color: #D5AF62;"></i> Institutional Role Breakdown
                        </h5>
                    </div>
                </div>
                @php
                $roleColors = ['school_owner'=>'#D5AF62','admin'=>'#10223D','principal'=>'#4E0D1B','teacher'=>'#10B981','accountant'=>'#B45309','student'=>'#4E0D1B','parent'=>'#047857'];
                @endphp
                @foreach($roleBreakdown as $role => $cnt)
                <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                    <div style="width: 10px; height: 10px; border-radius: 50%; background: {{ $roleColors[$role] ?? '#D5AF62' }}; flex-shrink: 0;"></div>
                    <div style="flex: 1; font-size: 13px; font-weight: 600; color: #10223D; text-transform: capitalize;">{{ str_replace('_',' ',$role) }}</div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $cnt }}</div>
                    <div style="width: 75px; height: 7px; background: #ECE4D8; border-radius: 999px; overflow: hidden;">
                        <div style="width: {{ $totalManaged > 0 ? round(($cnt/$totalManaged)*100) : 0 }}%; height: 100%; background: {{ $roleColors[$role] ?? '#D5AF62' }}; border-radius: 999px;"></div>
                    </div>
                </div>
                @endforeach
                @if(empty($roleBreakdown))
                <div class="text-center py-4" style="color: #8C7863; font-size: 13px;">No accounts provisioned in your scope yet.</div>
                @endif
            </div>
        </div>

        {{-- QUICK OPERATIONS --}}
        <div class="col-md-7 mb-3">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Rapid Access</span>
                        <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-flash mr-2 text-warning"></i> Role Quick Filters
                        </h5>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?role=student" class="card p-3 d-block text-center text-decoration-none shadow-none" style="border: 1.5px solid #ECE4D8; border-radius: 14px; background: #FFFDF8; transition: all 0.2s ease;">
                            <i class="icon-graduation2" style="font-size: 26px; color: #4E0D1B; display: block; margin-bottom: 6px;"></i>
                            <div style="font-size: 13px; font-weight: 700; color: #10223D;">Student Accounts</div>
                            <div style="font-size: 11.5px; color: #8C7863; margin-top: 2px;">{{ $roleBreakdown['student'] ?? 0 }} accounts</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?role=teacher" class="card p-3 d-block text-center text-decoration-none shadow-none" style="border: 1.5px solid #ECE4D8; border-radius: 14px; background: #FFFDF8; transition: all 0.2s ease;">
                            <i class="icon-pencil5" style="font-size: 26px; color: #10B981; display: block; margin-bottom: 6px;"></i>
                            <div style="font-size: 13px; font-weight: 700; color: #10223D;">Teacher Accounts</div>
                            <div style="font-size: 11.5px; color: #8C7863; margin-top: 2px;">{{ $roleBreakdown['teacher'] ?? 0 }} accounts</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?role=parent" class="card p-3 d-block text-center text-decoration-none shadow-none" style="border: 1.5px solid #ECE4D8; border-radius: 14px; background: #FFFDF8; transition: all 0.2s ease;">
                            <i class="icon-home4" style="font-size: 26px; color: #D5AF62; display: block; margin-bottom: 6px;"></i>
                            <div style="font-size: 13px; font-weight: 700; color: #10223D;">Parent Accounts</div>
                            <div style="font-size: 11.5px; color: #8C7863; margin-top: 2px;">{{ $roleBreakdown['parent'] ?? 0 }} accounts</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?role=school_owner" class="card p-3 d-block text-center text-decoration-none shadow-none" style="border: 1.5px solid #ECE4D8; border-radius: 14px; background: #FFFDF8; transition: all 0.2s ease;">
                            <i class="icon-stars" style="font-size: 26px; color: #D5AF62; display: block; margin-bottom: 6px;"></i>
                            <div style="font-size: 13px; font-weight: 700; color: #10223D;">School Owners</div>
                            <div style="font-size: 11.5px; color: #8C7863; margin-top: 2px;">{{ $roleBreakdown['school_owner'] ?? 0 }} accounts</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. RECENT OPERATIONS -->
    <div class="teacher-card p-4" data-lumora-tab="activity overview">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Activity Telemetry</span>
                <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-history mr-2" style="color: #D5AF62;"></i> My Recent Operations
                </h5>
            </div>
            <a href="{{ route('account_manager.audit_log') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 8px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF; font-size: 12px; padding: 6px 14px;">
                Full Audit Log &rarr;
            </a>
        </div>
        @forelse($recentOps as $op)
        @php
        $actionBadges = [
            'created'        => ['#E8F5E9','#2E7D32'],
            'password_reset' => ['#FEF3C7','#92400E'],
            'updated'        => ['#FAF6F0','#10223D'],
            'deactivated'    => ['#FEE2E2','#DC2626'],
            'reactivated'    => ['#E8F5E9','#2E7D32']
        ];
        $ab = $actionBadges[$op->action] ?? ['#FAF6F0','#10223D'];
        @endphp
        <div class="d-flex align-items-center justify-content-between p-2 rounded mb-1" style="background: #FFFDF8; border: 1px solid #ECE4D8;">
            <div class="d-flex align-items-center" style="gap: 12px;">
                <span class="badge px-2 py-1 font-weight-bold" style="background: {{ $ab[0] }}; color: {{ $ab[1] }}; border-radius: 6px; font-size: 11px; text-transform: capitalize;">
                    {{ str_replace('_', ' ', $op->action) }}
                </span>
                <div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $op->target_user_name ?? '—' }}</div>
                    <div style="font-size: 11.5px; color: #8C7863;">{{ ucfirst(str_replace('_',' ',$op->target_user_type)) }}</div>
                </div>
            </div>
            <div style="font-size: 11.5px; color: #8C7863;">{{ $op->created_at->diffForHumans() }}</div>
        </div>
        @empty
        <div class="text-center py-4" style="color: #8C7863;">No operations recorded in your session yet.</div>
        @endforelse
    </div>

</div>
@endsection
