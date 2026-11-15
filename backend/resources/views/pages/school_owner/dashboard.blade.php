@extends('layouts.master')
@section('page_title', 'School Owner & Chancellor Cockpit')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher & Student Portals) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                {{ $school->name ?? 'Lumora Demonstration Academy' }}
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Office of the Chancellor &amp; Board of Governors &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Health: {{ $governanceHealthScore }}/100</span>
                <span class="badge badge-light-blue ml-1" style="font-size: 11px;">Runway: {{ $operatingRunway }} Mo</span>
                @if($isResultReleased)
                    <span class="badge badge-success ml-1" style="font-size: 11px; background: #E8F5E9; color: #2E7D32;">Gate: Published</span>
                @else
                    <span class="badge badge-danger ml-1" style="font-size: 11px; background: #FEE2E2; color: #991B1B;">Gate: Locked</span>
                @endif
                @if(isset($pendingConcessionsCount) && $pendingConcessionsCount > 0)
                    <a href="{{ route('owner.finances') }}" class="badge ml-1 text-decoration-none" style="font-size: 11px; background: #FEF3C7; color: #92400E; border: 1px solid #FCD34D;">
                        {{ $pendingConcessionsCount }} Concession(s) Pending
                    </a>
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" id="openCommandPaletteBtn" title="Press Cmd+K or Ctrl+K anytime" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-search4 mr-1 text-warning"></i> ⌘K
            </button>
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#issueDecreeModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-megaphone mr-1 text-warning"></i> Issue Decree
            </button>
            <button type="button" class="btn btn-gold-student font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#grantScholarshipModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-medal-star mr-1"></i> Grant Scholarship
            </button>
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#sendMemoModal" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-paperplane mr-1 text-primary"></i> Direct Memo
            </button>
            <button type="button" class="btn btn-outline-gold font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#boardResolutionModal" style="border-radius: 10px; font-size: 13px; background: #FFFDF8; border: 1.5px solid #D5AF62; color: #10223D;">
                <i class="icon-certificate mr-1" style="color: #D5AF62;"></i> Resolution
            </button>
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#emergencyBroadcastModal" style="border-radius: 10px; font-size: 13px; border-color: #FECACA; color: #991B1B; background: #FFF;">
                <i class="icon-warning2 mr-1"></i> Alert
            </button>
            <a href="{{ route('owner.export_dossier') }}" target="_blank" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-printer mr-1 text-warning"></i> Board Dossier
            </a>
        </div>
    </div>

    {{-- Universal Segmented Mobile Tab Switcher (APK / Mobile Friendly) --}}
    <div class="lumora-mobile-tabs" data-lumora-target="ownerTabs">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview" data-tab="overview">
            <i class="icon-grid mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="supervisory" data-tab="supervisory">
            <i class="icon-git-branch mr-1"></i> Operations
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="finances" data-tab="finances">
            <i class="icon-cash mr-1"></i> Finances
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="governance" data-tab="governance">
            <i class="icon-megaphone mr-1"></i> Decrees
        </button>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" data-lumora-tab="overview governance" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Executive Governance &amp; Supervisory Command Nexus</div>
                    <div class="font-size-xs text-muted">Complete institutional oversight across student census, financial solvency, academic gates, and instant inter-portal supervisory access.</div>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                    Health Score: {{ $governanceHealthScore }}/100
                </span>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm" data-lumora-tab="supervisory overview">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Supervisory Launchpad:</strong> Click any department card to jump directly into its workspace</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Executive Decrees:</strong> Issue school policy memos or award scholarships with top action buttons</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Command Palette:</strong> Press <code>⌘K</code> or <code>Ctrl+K</code> anytime for instant search &amp; jump</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Chancellor Guide
            </span>
        </div>
    </div>

    {{-- 2. Cross-Panel Supervisory Launchpad (Deeply Wired into Other Panels - Blended Glassmorphism) --}}
    <div class="teacher-card mb-4 p-4" data-lumora-tab="supervisory">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #762E42; letter-spacing: 0.6px;">Inter-Panel Command Nexus</span>
                <h5 class="font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-git-branch mr-2" style="color: #762E42;"></i> Cross-Panel Supervisory &amp; Operational Drill-Downs
                </h5>
            </div>
            <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: rgba(16, 34, 61, 0.05); color: #10223D; border-radius: 999px; border: 1px solid rgba(16, 34, 61, 0.1);">Supervisory Clearance Active</span>
        </div>
        <div>
            <div class="row" style="margin: -6px;">
                {{-- Link 1: Principal Cockpit --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('principal.dashboard') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(213, 175, 98, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(78, 13, 27, 0.1); color: #762E42;">
                                <i class="icon-user-tie font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Principal Cockpit</div>
                        <div class="font-size-xs text-muted">Academic operations &amp; leaves</div>
                    </a>
                </div>

                {{-- Link 2: Bursar Audit Ledger --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('owner.audit_ledger') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(16, 185, 129, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                                <i class="icon-shield-check font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Bursar Audit Ledger</div>
                        <div class="font-size-xs text-muted">Immutable tuition receipts</div>
                    </a>
                </div>

                {{-- Link 3: Daily Financial Report --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('accountant.daily_report') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(213, 175, 98, 0.18) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(213, 175, 98, 0.15); color: #D5AF62;">
                                <i class="icon-calculator font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Daily Reconciliation</div>
                        <div class="font-size-xs text-muted">Daily bursar intake report</div>
                    </a>
                </div>

                {{-- Link 4: Bank Verification Queue --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('accountant.verifications') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(59, 130, 246, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(59, 130, 246, 0.1); color: #3B82F6;">
                                <i class="icon-file-check font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Verification Queue</div>
                        <div class="font-size-xs text-muted">Offline transfer audit desk</div>
                    </a>
                </div>

                {{-- Link 5: Academic Outlier Radar --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('principal.performance') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(139, 92, 246, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(139, 92, 246, 0.1); color: #8B5CF6;">
                                <i class="icon-target2 font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Outlier Radar</div>
                        <div class="font-size-xs text-muted">At-risk students &amp; GPA</div>
                    </a>
                </div>

                {{-- Link 6: Faculty Rosters & Substitutions --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('principal.faculty') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(236, 72, 153, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(236, 72, 153, 0.1); color: #EC4899;">
                                <i class="icon-users4 font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Faculty &amp; Substitutes</div>
                        <div class="font-size-xs text-muted">Staff attendance rosters</div>
                    </a>
                </div>

                {{-- Link 7: SaaS Platform License & Renewal --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('owner.subscription') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(213, 175, 98, 0.35) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(213, 175, 98, 0.2); color: #D5AF62;">
                                <i class="icon-shield-check font-size-sm"></i>
                            </div>
                            <span class="live-pulse-dot pulse-emerald"></span>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">SaaS Platform License</div>
                        <div class="font-size-xs text-muted">Tier renewal &amp; invoices</div>
                    </a>
                </div>

                {{-- Link 8: Institutional Finances --}}
                <div class="col-xl-3 col-md-6 col-6 p-2">
                    <a href="{{ route('owner.finances') }}" class="card h-100 text-decoration-none border-0 shadow-none p-3 hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.85); border: 1px solid rgba(16, 34, 61, 0.15) !important; transition: all 0.25s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(16, 34, 61, 0.1); color: #10223D;">
                                <i class="icon-stats-growth2 font-size-sm"></i>
                            </div>
                            <i class="icon-arrow-up-right2 text-muted font-size-xs"></i>
                        </div>
                        <div class="font-weight-bold text-dark font-size-sm mb-1">Financial Intelligence</div>
                        <div class="font-size-xs text-muted">Cashflow, runways &amp; fees</div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Top Institutional Executive Metric Cards (Seamless Blended Glass Plates) --}}
    <div class="row mb-4" data-lumora-tab="overview">
        {{-- Card 1: Annual Tuition Realization --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Annual Tuition Realization</span>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="icon-cash font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="font-weight-bold text-dark mb-0" style="font-size: 26px; letter-spacing: -0.6px;">
                        $<span class="counter-anim" data-target="{{ $totalFeesCollected }}">{{ number_format($totalFeesCollected, 2) }}</span>
                    </h3>
                </div>
                <div class="d-flex align-items-center justify-content-between font-size-xs mt-3 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    <span class="text-success font-weight-bold d-flex align-items-center">
                        <i class="icon-arrow-up12 mr-1 font-size-xs"></i> {{ $collectionRate }}% Realized
                    </span>
                    <span class="text-muted">
                        Due: <strong class="text-danger">${{ number_format($totalOutstanding, 0) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        {{-- Card 2: Student Body & Capacity --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(78, 13, 27, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Student Body &amp; Capacity</span>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(78, 13, 27, 0.1); color: #762E42;">
                        <i class="icon-users font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="font-weight-bold text-dark mb-0" style="font-size: 26px; letter-spacing: -0.6px;">
                        <span class="counter-anim" data-target="{{ $totalStudents }}">{{ $totalStudents }}</span> <span class="text-muted font-size-sm font-weight-normal">/ {{ $campusCapacity }} Seats</span>
                    </h3>
                </div>
                <div class="d-flex align-items-center justify-content-between font-size-xs mt-3 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    <span class="text-dark font-weight-bold">
                        <i class="icon-pie-chart mr-1 font-size-xs text-primary"></i> {{ $capacityPercentage }}% Occupancy
                    </span>
                    <span class="text-muted">
                        {{ $boysCount }} Boys &bull; {{ $girlsCount }} Girls
                    </span>
                </div>
            </div>
        </div>

        {{-- Card 3: Faculty Ratio & Staffing --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(213, 175, 98, 0.12) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Faculty &amp; Staff Ratio</span>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(213, 175, 98, 0.15); color: #D5AF62;">
                        <i class="icon-graduation font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="font-weight-bold text-dark mb-0" style="font-size: 26px; letter-spacing: -0.6px;">
                        {{ $teachersCount }} Faculty <span class="text-muted font-size-sm font-weight-normal">({{ $studentTeacherRatio }}:1 Ratio)</span>
                    </h3>
                </div>
                <div class="d-flex align-items-center justify-content-between font-size-xs mt-3 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    <span class="text-success font-weight-bold">
                        <i class="icon-checkmark4 mr-1 font-size-xs"></i> 98.5% Staff Attendance
                    </span>
                    <span class="text-muted">
                        Admin: <strong>{{ $adminStaffCount }}</strong>
                    </span>
                </div>
            </div>
        </div>

        {{-- Card 4: Institution Academic Excellence Index --}}
        <div class="col-xl-3 col-sm-6">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(16, 34, 61, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Institution Academic Index</span>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(16, 34, 61, 0.1); color: #10223D;">
                        <i class="icon-medal-star font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline mb-1">
                    <h3 class="font-weight-bold text-dark mb-0" style="font-size: 26px; letter-spacing: -0.6px;">
                        {{ $averageGpa }} <span class="text-muted font-size-sm font-weight-normal">/ 4.00 GPA</span>
                    </h3>
                </div>
                <div class="d-flex align-items-center justify-content-between font-size-xs mt-3 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    <span class="text-warning font-weight-bold">
                        <i class="icon-stars mr-1 font-size-xs"></i> {{ $termPassRate }}% Pass Rate
                    </span>
                    <span class="text-muted">
                        Honors: <strong>{{ $honorRollCount }} Scholars</strong>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Strategic Cashflow Runway & Circular Treasury Solvency Gauge (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 p-4 position-relative overflow-hidden" data-lumora-tab="finances overview">
        <div class="row align-items-center">
            {{-- Circular Treasury Solvency Radial Gauge --}}
            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0 border-right" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                <div class="d-flex align-items-center" style="gap: 16px;">
                    <div class="runway-radial-gauge flex-shrink-0" style="width: 90px; height: 90px;">
                        <svg width="90" height="90" viewBox="0 0 100 100">
                            <defs>
                                <linearGradient id="runwayGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#10B981" />
                                    <stop offset="100%" stop-color="#D5AF62" />
                                </linearGradient>
                            </defs>
                            <circle class="gauge-bg" cx="50" cy="50" r="42" stroke-width="8" fill="none" />
                            <circle class="gauge-val" id="runwayGaugeCircle" cx="50" cy="50" r="42" stroke-width="8" fill="none"
                                    stroke-dasharray="264"
                                    stroke-dashoffset="{{ 264 - (min(18, $operatingRunway) / 18 * 264) }}" />
                        </svg>
                        <div class="gauge-center">
                            <span class="font-weight-bold" style="font-size: 19px; color: #10223D; line-height: 1;">{{ $operatingRunway }}</span>
                            <span class="d-block text-muted text-uppercase font-weight-bold" style="font-size: 8.5px; letter-spacing: 0.5px;">Months</span>
                        </div>
                    </div>
                    <div>
                        <span class="font-size-xs text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;">Treasury Solvency</span>
                        <h4 class="font-weight-bold text-dark mb-0 font-size-base">
                            {{ $operatingRunway }} Months Runway
                        </h4>
                        <div class="font-size-xs text-success font-weight-semibold">
                            <i class="icon-shield-check mr-1"></i> Tier-1 Liquidity Reserve
                        </div>
                    </div>
                </div>
            </div>

            {{-- Metric 2: Monthly Operating Burn --}}
            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0 border-right" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                <div class="d-flex align-items-center" style="gap: 14px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: rgba(220, 38, 38, 0.1); color: #DC2626;">
                        <i class="icon-fire font-size-lg"></i>
                    </div>
                    <div>
                        <span class="font-size-xs text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;">Monthly Operating Burn</span>
                        <h4 class="font-weight-bold text-dark mb-0 font-size-lg">
                            $<span class="counter-anim" data-target="{{ $monthlyBurn }}">{{ number_format($monthlyBurn, 0) }}</span><span class="font-size-xs text-muted font-weight-normal">/mo</span>
                        </h4>
                        <div class="font-size-xs text-muted">Salaries ($42k) &bull; Campus Ops ($12.7k)</div>
                    </div>
                </div>
            </div>

            {{-- Metric 3: Projected Session Margin --}}
            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0 border-right" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                <div class="d-flex align-items-center" style="gap: 14px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-stats-growth font-size-lg"></i>
                    </div>
                    <div>
                        <span class="font-size-xs text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;">Projected Session Surplus</span>
                        <h4 class="font-weight-bold text-success mb-0 font-size-lg">
                            +$<span class="counter-anim" data-target="{{ abs($projectedYearEndSurplus) }}">{{ number_format($projectedYearEndSurplus, 0) }}</span>
                        </h4>
                        <div class="font-size-xs text-muted">Target Margin: <strong class="text-success">+18.4%</strong></div>
                    </div>
                </div>
            </div>

            {{-- Metric 4: Board Concessions Authorization --}}
            <div class="col-xl-3 col-md-6">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="font-size-xs text-muted text-uppercase font-weight-bold" style="letter-spacing: 0.5px;">Concessions &amp; Grants</span>
                        <div class="font-weight-bold text-dark font-size-sm">
                            ${{ number_format($totalConcessions, 2) }} Awarded
                        </div>
                        <div class="font-size-xs text-muted">{{ $pendingConcessionsCount ?? 0 }} Pending Review</div>
                    </div>
                    @if(isset($pendingConcessionsCount) && $pendingConcessionsCount > 0)
                        <form method="POST" action="{{ route('owner.concessions.batch_authorize') }}">
                            @csrf
                            <button type="submit" class="ghost-pill-btn ghost-pill-emerald shadow-sm">
                                <i class="icon-checkmark4 mr-1"></i> Seal All ({{ $pendingConcessionsCount }})
                            </button>
                        </form>
                    @else
                        <button type="button" class="ghost-pill-btn ghost-pill-dark" data-toggle="modal" data-target="#grantScholarshipModal">
                            <i class="icon-plus2 mr-1"></i> New Grant
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Interactive Trimester Morphing Engine & Spline Velocity Trajectory --}}
    <div class="row mb-4">
        {{-- Left: Inflow Spline Area Chart with Trimester Switcher --}}
        <div class="col-lg-8 mb-4 mb-lg-0" data-lumora-tab="finances">
            <div class="teacher-card h-100 p-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pb-3 mb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important; gap: 14px;">
                    <div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: rgba(16, 185, 129, 0.15); color: #047857; border-radius: 999px;">Fintech Analytics</span>
                            <span class="text-muted font-size-xs">Zero-Reload Morphing Spline</span>
                        </div>
                        <h5 class="font-weight-bold text-dark mb-0 mt-1" style="font-size: 18px; letter-spacing: -0.3px;">
                            Tuition Intake Velocity &amp; Trimester Trajectory
                        </h5>
                    </div>

                    {{-- Trimester Morphing Switcher Pills --}}
                    <div class="blended-tab-group" id="trimesterTabGroup">
                        <button type="button" class="blended-tab-btn active" data-trimester="all">Full Session</button>
                        <button type="button" class="blended-tab-btn" data-trimester="t1">Term 1 (Autumn)</button>
                        <button type="button" class="blended-tab-btn" data-trimester="t2">Term 2 (Winter)</button>
                        <button type="button" class="blended-tab-btn" data-trimester="t3">Term 3 (Spring)</button>
                    </div>
                </div>

                {{-- Clean Responsive SVG Spline Chart with Morphing Transition --}}
                <div style="position: relative; width: 100%; height: 215px;" id="chartContainer">
                    <svg viewBox="0 0 700 200" style="width: 100%; height: 100%; overflow: visible;" preserveAspectRatio="none" id="splineSvg">
                        <defs>
                            <linearGradient id="inflowGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10B981" stop-opacity="0.35" />
                                <stop offset="100%" stop-color="#10B981" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>
                        {{-- Horizontal Gridlines --}}
                        <line x1="0" y1="40" x2="700" y2="40" stroke="#F1F5F9" stroke-width="1" />
                        <line x1="0" y1="90" x2="700" y2="90" stroke="#F1F5F9" stroke-width="1" />
                        <line x1="0" y1="140" x2="700" y2="140" stroke="#F1F5F9" stroke-width="1" />
                        <line x1="0" y1="190" x2="700" y2="190" stroke="#E2E8F0" stroke-width="1.5" />

                        {{-- Target Dashed Line --}}
                        <path id="splineTargetPath" d="M 40 110 C 140 85, 240 85, 340 100 C 440 85, 540 100, 660 110" fill="none" stroke="#94A3B8" stroke-width="2" stroke-dasharray="4,4" />

                        {{-- Actual Inflow Area Fill --}}
                        <path id="splineAreaFill" d="M 40 105 C 140 60, 240 75, 340 95 C 440 70, 540 150, 660 90 L 660 190 L 40 190 Z" fill="url(#inflowGrad)" style="transition: all 0.5s ease;" />

                        {{-- Actual Inflow Spline Stroke --}}
                        <path id="splineStroke" d="M 40 105 C 140 60, 240 75, 340 95 C 440 70, 540 150, 660 90" fill="none" stroke="#10B981" stroke-width="3" stroke-linecap="round" style="transition: all 0.5s ease;" />

                        {{-- Markers Group --}}
                        <g id="chartMarkersGroup">
                            <g class="chart-point" data-info="Sep Collections: $18,500 | Target: $18,000">
                                <circle cx="40" cy="105" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Oct Collections: $24,200 | Target: $22,000">
                                <circle cx="140" cy="60" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Nov Collections: $21,800 | Target: $22,000">
                                <circle cx="240" cy="75" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Dec Collections: $19,400 | Target: $20,000">
                                <circle cx="340" cy="95" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Jan Collections: $22,600 | Target: $22,000">
                                <circle cx="440" cy="70" r="5" fill="#10B981" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Feb Collections: $11,900 (Midterm Dip) | Target: $20,000">
                                <circle cx="540" cy="150" r="5" fill="#F59E0B" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                            </g>
                            <g class="chart-point" data-info="Mar Collections (Projected): $19,800 | Target: $18,500">
                                <circle cx="660" cy="90" r="6" fill="#10B981" stroke="#D5AF62" stroke-width="2" style="cursor: pointer;" />
                            </g>
                        </g>

                        {{-- Month Labels --}}
                        <g id="chartLabelsGroup">
                            <text x="40" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">SEP</text>
                            <text x="140" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">OCT</text>
                            <text x="240" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">NOV</text>
                            <text x="340" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">DEC</text>
                            <text x="440" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">JAN</text>
                            <text x="540" y="208" text-anchor="middle" font-size="11" fill="#64748B" font-weight="600">FEB</text>
                            <text x="660" y="208" text-anchor="middle" font-size="11" fill="#10B981" font-weight="700">MAR (PROJ)</text>
                        </g>
                    </svg>
                    <div id="svgTooltip" style="display: none; position: absolute; background: #10223D; color: #FFFFFF; padding: 6px 14px; border-radius: 8px; font-size: 11.5px; font-weight: 600; pointer-events: none; border: 1px solid #D5AF62; box-shadow: 0 8px 24px rgba(0,0,0,0.2); z-index: 10;"></div>
                </div>

                {{-- Dynamic Trimester Micro Metrics --}}
                <div class="row pt-4 mt-3 border-top text-center" id="trimesterKpisRow">
                    <div class="col-4 border-right" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                        <div class="font-size-xs text-muted" id="triKpi1Label">Term 1 Realized</div>
                        <div class="font-weight-bold text-success font-size-sm mt-1" id="triKpi1Value">$46,200 (95.2%)</div>
                    </div>
                    <div class="col-4 border-right" style="border-color: rgba(16, 34, 61, 0.08) !important;">
                        <div class="font-size-xs text-muted" id="triKpi2Label">Term 2 Progress</div>
                        <div class="font-weight-bold text-warning font-size-sm mt-1" id="triKpi2Value">$38,100 (81.1%)</div>
                    </div>
                    <div class="col-4">
                        <div class="font-size-xs text-muted" id="triKpi3Label">Term 3 Capstone Target</div>
                        <div class="font-weight-bold text-primary font-size-sm mt-1" id="triKpi3Value">$47,000 Projected</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Campus Capacity & Master Examination Release Gate --}}
        <div class="col-lg-4" data-lumora-tab="overview governance">
            <div class="teacher-card h-100 p-4">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px; letter-spacing: -0.2px;">
                            Academic Gate Control
                        </h5>
                        <p class="text-muted font-size-xs mb-0">Master result publication authority</p>
                    </div>
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: rgba(213, 175, 98, 0.15); color: #B45309; border-radius: 999px;">Chancellor Seal</span>
                </div>

                {{-- Gate Switcher Card --}}
                <div class="p-3 mb-4" style="background: {{ $isResultReleased ? 'rgba(240, 253, 244, 0.8)' : 'rgba(254, 242, 242, 0.8)' }}; border: 1px solid {{ $isResultReleased ? 'rgba(134, 239, 172, 0.6)' : 'rgba(252, 165, 165, 0.6)' }}; border-radius: 14px; backdrop-filter: blur(8px);">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-weight-bold font-size-sm" style="color: {{ $isResultReleased ? '#15803D' : '#B91C1C' }};">
                            <i class="{{ $isResultReleased ? 'icon-unlocked' : 'icon-lock2' }} mr-1"></i>
                            {{ $isResultReleased ? 'Results Publicly Available' : 'Results Moderation Lock' }}
                        </span>
                        <span class="badge {{ $isResultReleased ? 'badge-success' : 'badge-danger' }} font-size-xs px-2 py-1" style="border-radius: 999px;">
                            {{ $isResultReleased ? 'Live in Portals' : 'Withheld' }}
                        </span>
                    </div>
                    <p class="font-size-xs text-muted mb-3" style="line-height: 1.5;">
                        {{ $isResultReleased
                            ? 'Student & Parent grade books and terminal reports are currently visible and unlocked for download.'
                            : 'Term examination results are locked. Parents and students cannot access marksheets until Chancellor releases.'
                        }}
                    </p>
                    <form method="POST" action="{{ route('owner.toggle_result_gate') }}">
                        @csrf
                        <button type="submit" class="ghost-pill-btn w-100 font-weight-bold text-white shadow-sm" style="background: {{ $isResultReleased ? '#DC2626' : '#10B981' }};">
                            <i class="{{ $isResultReleased ? 'icon-lock2' : 'icon-unlocked' }} mr-1"></i>
                            {{ $isResultReleased ? 'Enforce Board Moderation Lock' : 'Unlock & Publish Result Transcripts' }}
                        </button>
                    </form>
                </div>

                {{-- Campus Division Wings --}}
                <h6 class="font-weight-bold text-dark font-size-xs text-uppercase mb-2" style="letter-spacing: 0.5px;">Campus Wing Utilization</h6>
                @foreach($classes->take(3) as $c)
                    @php
                        $studentsInClass = $c->students_count ?? 30;
                        $capacityInClass = $c->capacity ?? 35;
                        $pct = min(100, round(($studentsInClass / max(1, $capacityInClass)) * 100));
                        $barColor = $pct > 90 ? 'bg-danger' : ($pct > 75 ? 'bg-success' : 'bg-primary');
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-weight-semibold text-dark font-size-xs">{{ $c->name }}</span>
                            <span class="font-size-xs text-muted">{{ $studentsInClass }}/{{ $capacityInClass }} ({{ $pct }}%)</span>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 999px; background: rgba(16, 34, 61, 0.06);">
                            <div class="progress-bar {{ $barColor }}" style="width: {{ $pct }}%; border-radius: 999px;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 6. Institutional Defaulter & Financial Exposure Radar (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 overflow-hidden" data-lumora-tab="finances">
        <div class="py-3 px-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important; gap: 12px;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #DC2626; letter-spacing: 0.6px;">
                    <i class="icon-shield-notice mr-1"></i> Defaulter &amp; Financial Exposure Radar
                </span>
                <h5 class="font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    High-Balance Accounts Requiring Executive Chancellor Interventions
                </h5>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <input type="text" id="defaulterSearchInput" class="form-control form-control-sm" placeholder="Search student or ref #..." style="width: 210px; border-radius: 999px; font-size: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(16, 34, 61, 0.12); padding: 6px 14px;">
                <form method="POST" action="{{ route('owner.defaulters.batch_notice') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="ghost-pill-btn ghost-pill-danger font-weight-bold font-size-xs" onclick="return confirm('Dispatch formal Board of Governors summons to all overdue accounts?');">
                        <i class="icon-mail5 mr-1"></i> Batch Summons
                    </button>
                </form>
                <a href="{{ route('owner.finances') }}" class="ghost-pill-btn ghost-pill-dark font-size-xs">
                    Full Bursar Ledger &rarr;
                </a>
            </div>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead style="background: rgba(250, 247, 242, 0.6); color: #475569; font-weight: 700; font-size: 11px; text-transform: uppercase;">
                        <tr>
                            <th class="py-3 px-4">Student &amp; Invoice Reference</th>
                            <th class="py-3">Tuition Category</th>
                            <th class="py-3">Amount Paid</th>
                            <th class="py-3">Outstanding Due</th>
                            <th class="py-3">Exam Clearance</th>
                            <th class="py-3 text-right px-4">Chancellor Executive Action</th>
                        </tr>
                    </thead>
                    <tbody id="defaultersTableBody">
                        @forelse($topDefaulters as $def)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-weight-bold text-dark">{{ $def->student->name ?? 'Student Account' }}</div>
                                    <div class="text-muted font-size-xs">Ref: {{ $def->ref_no }} &bull; Class: {{ $def->my_class->name ?? 'Main Academy' }}</div>
                                </td>
                                <td class="py-3">
                                    <span class="badge px-2 py-1 font-size-xs font-weight-semibold" style="background: rgba(16, 34, 61, 0.05); color: #475569; border-radius: 999px;">
                                        {{ $def->payment->title ?? 'Session Tuition' }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    <span class="font-weight-semibold text-success">${{ number_format($def->amt_paid, 2) }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="badge px-2 py-1 font-weight-bold" style="background: rgba(220, 38, 38, 0.15); color: #DC2626; border-radius: 999px; font-size: 12px;">
                                        ${{ number_format($def->balance, 2) }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    @if($def->exam_cleared)
                                        <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(16, 185, 129, 0.15); color: #059669; border-radius: 999px;">Cleared (Grace)</span>
                                    @else
                                        <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(245, 158, 11, 0.15); color: #D97706; border-radius: 999px;">Locked</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right px-4">
                                    <div class="d-flex align-items-center justify-content-end" style="gap: 6px;">
                                        <form method="POST" action="{{ route('owner.grant_grace_period', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-emerald py-1 px-2 font-size-xs" title="Grant 14-day examination waiver">
                                                <i class="icon-shield-check mr-1"></i> Grace
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('owner.defaulters.waive_penalty', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-gold py-1 px-2 font-size-xs" title="Waive $150 late surcharge">
                                                <i class="icon-minus2 mr-1"></i> Waive $150
                                            </button>
                                        </form>
                                        <button type="button" class="ghost-pill-btn ghost-pill-dark py-1 px-2 font-size-xs btn-grant-scholarship" data-id="{{ $def->id }}" data-ref="{{ $def->ref_no }}" data-student="{{ $def->student->name ?? 'Student' }}" title="Award Chancellor Merit Scholarship">
                                            <i class="icon-medal-star mr-1 text-warning"></i> Grant
                                        </button>
                                        <form method="POST" action="{{ route('owner.dispatch_board_notice', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-danger py-1 px-2 font-size-xs" title="Dispatch formal board tuition notice">
                                                <i class="icon-mail5 mr-1"></i> Summons
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="icon-checkmark4 text-success mr-1"></i> Exceptional institution financial health! No outstanding accounts recorded.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="noDefaulterMatchRow" style="display: none;">
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="icon-search4 mr-2" style="color: #D5AF62;"></i>
                                <span>No student records or invoice references match your search query.</span>
                                <button type="button" class="btn btn-sm btn-link font-weight-bold ml-2 p-0 text-decoration-none" style="color: #10223D;" onclick="clearDefaulterSearch()">Clear Search</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 7. Institutional Capital Projects & Infrastructure Tracker (Blended Glass Plate) --}}
    <div class="row mb-4" data-lumora-tab="supervisory">
        <div class="col-12">
            <div class="teacher-card p-4">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #762E42; letter-spacing: 0.6px;">Campus Capital Investment</span>
                        <h5 class="font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                            <i class="icon-hammer mr-2 text-warning"></i> Strategic Capital Projects &amp; Expansion Tracking
                        </h5>
                    </div>
                    <a href="{{ route('owner.campus') }}" class="ghost-pill-btn ghost-pill-dark font-size-xs">
                        Campus Facilities Dossier &rarr;
                    </a>
                </div>
                <div>
                    <div class="row">
                        @foreach($capitalProjects as $proj)
                            <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                                <div class="p-3 border-0 h-100" style="background: rgba(250, 247, 242, 0.85); border-radius: 14px; border: 1px solid rgba(213, 175, 98, 0.15) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="font-weight-bold text-dark mb-0 font-size-sm">{{ $proj['name'] }}</h6>
                                        <span class="badge badge-{{ $proj['badge'] ?? 'primary' }} font-size-xs px-2 py-1" style="border-radius: 999px;">{{ $proj['status'] }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between font-size-xs text-muted mb-2">
                                        <span>Budget: <strong>${{ number_format($proj['budget']) }}</strong></span>
                                        <span>Spent: <strong class="text-dark">${{ number_format($proj['spent']) }}</strong></span>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px; border-radius: 999px; background: #E2E8F0;">
                                        <div class="progress-bar bg-success" style="width: {{ $proj['progress'] }}%; border-radius: 999px;"></div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center font-size-xs">
                                        <span class="text-muted"><i class="icon-user-tie mr-1"></i> Lead: {{ $proj['lead'] }}</span>
                                        <span class="font-weight-bold text-dark">{{ $proj['progress'] }}% Complete</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 8. Departmental Academic Mastery & Faculty Strength Matrix (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 overflow-hidden" data-lumora-tab="supervisory">
        <div class="py-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #10B981; letter-spacing: 0.6px;">Academic Leadership</span>
                <h5 class="font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-graduation2 mr-2 text-primary"></i> Departmental Academic Mastery &amp; Faculty Leadership
                </h5>
            </div>
            <a href="{{ route('owner.academics') }}" class="ghost-pill-btn ghost-pill-dark font-size-xs">
                Complete Academic Audit &rarr;
            </a>
        </div>
        <div class="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead style="background: rgba(250, 247, 242, 0.6); color: #475569; font-weight: 700; font-size: 11px; text-transform: uppercase;">
                        <tr>
                            <th class="py-3 px-4">Academic Department</th>
                            <th class="py-3">Faculty Count</th>
                            <th class="py-3">Department Head</th>
                            <th class="py-3">Average Score</th>
                            <th class="py-3">Pass Rate</th>
                            <th class="py-3">Institutional Rating</th>
                            <th class="py-3 text-right px-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($departmentalHealth as $dept)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-weight-bold text-dark">{{ $dept['dept'] }}</div>
                                </td>
                                <td class="py-3">
                                    <span class="badge px-2 py-1 font-size-xs" style="background: rgba(16, 34, 61, 0.05); color: #10223D; border-radius: 999px;">{{ $dept['faculty_count'] }} Faculty</span>
                                </td>
                                <td class="py-3">
                                    <span class="text-dark font-weight-semibold">{{ $dept['lead'] }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="font-weight-bold text-dark">{{ $dept['avg_score'] }}/100</span>
                                </td>
                                <td class="py-3">
                                    <span class="text-success font-weight-bold">{{ $dept['pass_rate'] }}%</span>
                                </td>
                                <td class="py-3">
                                    <span class="badge badge-success px-2 py-1 font-size-xs" style="border-radius: 999px;">{{ $dept['status'] }}</span>
                                </td>
                                <td class="py-3 text-right px-4">
                                    <button type="button" class="ghost-pill-btn ghost-pill-dark py-1 px-2 font-size-xs btn-commend-lead" data-lead="{{ $dept['lead'] }}" data-dept="{{ $dept['dept'] }}">
                                        <i class="icon-stars mr-1 text-warning"></i> Commend
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 9. Active Chancellor Directives & Strategic Decrees (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 overflow-hidden" data-lumora-tab="governance">
        <div class="py-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #64748B; letter-spacing: 0.6px;">Institutional Governance</span>
                <h5 class="font-weight-bold mb-0" style="color: #10223D; font-size: 16px;">
                    <i class="icon-stars mr-2 text-warning"></i> Active Chancellor Directives &amp; Leadership Mandates
                </h5>
            </div>
            <a href="{{ route('owner.directives') }}" class="ghost-pill-btn ghost-pill-dark font-size-xs">
                Manage All Directives &rarr;
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead style="background: #F8FAFC; color: #475569; font-weight: 700; font-size: 11px; text-transform: uppercase;">
                        <tr>
                            <th class="py-3 px-4">Decree Subject</th>
                            <th class="py-3">Target Audience</th>
                            <th class="py-3">Priority</th>
                            <th class="py-3">Status</th>
                            <th class="py-3 text-right px-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($chancellorDirectives as $cd)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-weight-bold text-dark">{{ $cd->title }}</div>
                                    <div class="text-muted font-size-xs">{{ \Illuminate\Support\Str::limit($cd->message, 80) }}</div>
                                </td>
                                <td class="py-3">
                                    <span class="badge badge-light border text-muted px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                        {{ ucfirst($cd->audience) }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    @if($cd->priority == 'urgent')
                                         <span class="badge badge-danger px-2 py-1" style="border-radius: 6px; font-size: 11px;">Urgent Mandate</span>
                                    @else
                                        <span class="badge badge-warning px-2 py-1" style="border-radius: 6px; font-size: 11px;">{{ ucfirst($cd->priority) }}</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($cd->is_active)
                                        <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11px;">Active</span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 11px;">Archived</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right px-4">
                                    <form method="POST" action="{{ route('owner.directives.toggle', $cd->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="ghost-pill-btn {{ $cd->is_active ? 'ghost-pill-dark' : 'ghost-pill-emerald' }} py-1 px-3 font-size-xs">
                                            {{ $cd->is_active ? 'Archive' : 'Activate' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No active Chancellor directives published yet. Click "Issue Decree" above to broadcast.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 10. Executive Leadership Memos & Recent Bursar Receipts (Seamless Blended Plates) --}}
    <div class="row" data-lumora-tab="governance supervisory">
        {{-- Left: Key Institutional Leadership --}}
        <div class="col-lg-6 mb-4 mb-lg-0">
            <div class="teacher-card h-100 p-4">
                <div class="mb-3 pb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                    <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #762E42; letter-spacing: 0.6px;">Appointed Governance</span>
                    <h5 class="font-weight-bold mb-0" style="font-size: 17px; letter-spacing: -0.2px; color: #10223D;">
                        Executive School Leadership
                    </h5>
                    <p class="text-muted font-size-xs mb-0">Appointed officers responsible for day-to-day operations</p>
                </div>

                <div>
                    {{-- Principal Card --}}
                    <div class="p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap blended-row-item" style="background: rgba(16, 34, 61, 0.03); border-radius: 14px; gap: 12px;">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <img src="{{ asset('assets/images/principal-cockpit.png') }}" class="rounded-circle" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid #10223D;" onerror="this.src='{{ asset('global_assets/images/user.png') }}';">
                            <div>
                                <div class="font-weight-bold text-dark font-size-sm">{{ $principalUser->name ?? 'Dr. Vincent Sterling' }}</div>
                                <div class="font-size-xs text-muted">Head of School &bull; Academic Director</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs font-weight-bold" data-toggle="modal" data-target="#sendMemoModal" data-recipient="principal">
                                <i class="icon-paperplane mr-1 text-primary"></i> Memo
                            </button>
                            <a href="{{ route('principal.dashboard') }}" class="ghost-pill-btn ghost-pill-emerald font-size-xs font-weight-bold">Inspect Cockpit &rarr;</a>
                        </div>
                    </div>

                    {{-- Bursar Card --}}
                    <div class="p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap blended-row-item" style="background: rgba(16, 34, 61, 0.03); border-radius: 14px; gap: 12px;">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(16, 185, 129, 0.15); color: #047857; font-size: 18px;">
                                <i class="icon-cash"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold text-dark font-size-sm">{{ $accountantUser->name ?? 'Bursar Jeff M.' }}</div>
                                <div class="font-size-xs text-muted">Chief Bursar &bull; Accounts Comptroller</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs font-weight-bold" data-toggle="modal" data-target="#sendMemoModal" data-recipient="bursar">
                                <i class="icon-paperplane mr-1 text-primary"></i> Memo
                            </button>
                            <a href="{{ route('accountant.audit_trail') }}" class="ghost-pill-btn ghost-pill-primary font-size-xs font-weight-bold">Inspect Ledger &rarr;</a>
                        </div>
                    </div>

                    {{-- Dean of Faculty Card --}}
                    <div class="p-3 d-flex align-items-center justify-content-between flex-wrap blended-row-item" style="background: rgba(16, 34, 61, 0.03); border-radius: 14px; gap: 12px;">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <img src="{{ asset('assets/images/teacher-davis.jpg') }}" class="rounded-circle" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid #D5AF62;" onerror="this.src='{{ asset('global_assets/images/user.png') }}';">
                            <div>
                                <div class="font-weight-bold text-dark font-size-sm">Mrs. Sarah Davis</div>
                                <div class="font-size-xs text-muted">Dean of Faculty &amp; Homeroom Lead</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <a href="{{ route('owner.faculty') }}" class="ghost-pill-btn ghost-pill-gold font-weight-bold font-size-xs">Faculty Roster &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Recent Bursar Receipts Stream --}}
        <div class="col-lg-6">
            <div class="teacher-card h-100 p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                    <div>
                        <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #762E42; letter-spacing: 0.6px;">Cashflow Pulse</span>
                        <h5 class="font-weight-bold mb-0" style="font-size: 17px; letter-spacing: -0.2px; color: #10223D;">
                            Live Tuition Receipts Stream
                        </h5>
                        <p class="text-muted font-size-xs mb-0">Real-time collections authorized across student payment records</p>
                    </div>
                    <a href="{{ route('owner.audit_ledger') }}" class="ghost-pill-btn ghost-pill-gold font-size-xs font-weight-bold">
                        Full Audit Ledger &rarr;
                    </a>
                </div>

                <div>
                    @if(isset($recentReceipts) && $recentReceipts->isNotEmpty())
                        @foreach($recentReceipts as $rec)
                            <div class="d-flex align-items-center justify-content-between p-2 mb-2 blended-row-item">
                                <div class="d-flex align-items-center" style="gap: 12px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: rgba(16, 185, 129, 0.12); color: #10B981;">
                                        <i class="icon-receipt font-size-sm"></i>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-sm">
                                            Receipt #{{ $rec->id }} &bull; ${{ number_format($rec->amt_paid, 2) }}
                                        </div>
                                        <div class="text-muted font-size-xs">
                                            Ref: {{ $rec->payment_record ? $rec->payment_record->ref_no : 'OFFLINE-SLIP' }} &bull; {{ $rec->created_at ? $rec->created_at->format('M d, Y h:i A') : 'Recorded' }}
                                        </div>
                                    </div>
                                </div>
                                <a href="{{ route('accountant.receipt_voucher', $rec->id) }}" target="_blank" class="ghost-pill-btn ghost-pill-dark font-size-xs">
                                    <i class="icon-printer mr-1"></i> Voucher
                                </a>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-4 text-muted font-size-sm">
                            <i class="icon-cash3 text-muted font-size-lg mb-2"></i>
                            <div>Transactions will populate here in real-time as bursar intake proceeds.</div>
                        </div>
                    @endif

                    <div class="d-flex align-items-center justify-content-between pt-3 mt-2 border-top" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                        <span class="font-size-xs text-muted">
                            <i class="icon-lock2 mr-1 text-warning"></i> End-to-End Cryptographic Audit Logging Active
                        </span>
                        <a href="{{ route('owner.export_dossier') }}" target="_blank" class="ghost-pill-btn ghost-pill-gold font-size-xs font-weight-bold">
                            Print Full Dossier
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Modal 1: Issue New Chancellor Decree --}}
<div class="modal fade" id="issueDecreeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #10223D 0%, #4E0D1B 100%);">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                    <i class="icon-stars mr-2 text-warning"></i> Issue Authoritative Chancellor Decree
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.directives.store') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="mb-3 p-2 bg-white rounded border d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <span class="font-size-xs font-weight-bold text-dark"><i class="icon-magic-wand mr-1 text-warning"></i> Fast Templates:</span>
                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-semibold" onclick="setDecreeTemplate('weather')">🌧️ Weather Closure</button>
                        <button type="button" class="btn btn-xs btn-outline-success font-weight-semibold" onclick="setDecreeTemplate('fees')">💳 Fee Clearance Notice</button>
                        <button type="button" class="btn btn-xs btn-outline-info font-weight-semibold" onclick="setDecreeTemplate('ptm')">👥 Parent-Teacher Meeting</button>
                        <button type="button" class="btn btn-xs btn-outline-warning font-weight-semibold" onclick="setDecreeTemplate('sports')">🏆 Annual Sports Day</button>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Decree Title / Executive Mandate <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="decree_title_input" class="form-control" placeholder="e.g. End of Term Examination Protocols &amp; Bursar Settlement Deadline" required style="border-radius: 8px; border: 1px solid #CBD5E1; padding: 10px 14px;">
                        <small class="text-muted">The tag [CHANCELLOR DIRECTIVE] will be automatically attached.</small>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Target Academy Audience <span class="text-danger">*</span></label>
                            <select name="audience" id="decree_audience_select" class="form-control" required style="border-radius: 8px; border: 1px solid #CBD5E1; height: 42px;">
                                <option value="all">Entire Academy (Staff, Parents &amp; Students)</option>
                                <option value="teachers">Faculty &amp; Department Chairs Only</option>
                                <option value="parents">Parents &amp; Legal Guardians Only</option>
                                <option value="students">Student Body Only</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Urgency &amp; Alert Level <span class="text-danger">*</span></label>
                            <select name="priority" id="decree_priority_select" class="form-control" required style="border-radius: 8px; border: 1px solid #CBD5E1; height: 42px;">
                                <option value="urgent">Urgent Strategic Mandate (Flashing Top Banner)</option>
                                <option value="high">High Priority Executive Notice</option>
                                <option value="normal" selected>Standard Institutional Directive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Directive Content &amp; Governing Policy <span class="text-danger">*</span></label>
                        <textarea name="message" id="decree_message_textarea" class="form-control" rows="5" placeholder="Specify governing mandates, action items, deadlines, and compliance requirements..." required style="border-radius: 8px; border: 1px solid #CBD5E1;"></textarea>
                    </div>

                    <div class="form-check mb-2">
                        <input type="checkbox" name="require_acknowledgement" class="form-check-input" id="reqAckModal" value="1" checked>
                        <label class="form-check-label font-weight-bold text-dark" for="reqAckModal" style="font-size: 12.5px;">
                            Require Principal &amp; Administrative Leadership Acknowledgment Receipt
                        </label>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between" style="border-color: rgba(16,34,61,0.06) !important;">
                    <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ghost-pill-btn ghost-pill-burgundy font-weight-bold px-4 py-2">
                        <i class="icon-paperplane mr-2 text-warning"></i> Seal &amp; Broadcast Decree
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Direct Executive Memo to Leadership --}}
<div class="modal fade" id="sendMemoModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 24px; overflow: hidden; background: rgba(255,255,255,0.96); backdrop-filter: blur(28px); border: 1px solid rgba(213, 175, 98, 0.35);">
            <div class="modal-header py-3 px-4 text-white" style="background: radial-gradient(circle at 85% 15%, rgba(213, 175, 98, 0.22) 0%, transparent 55%), #10223D; border: none;">
                <h5 class="modal-title font-weight-bold" style="font-size: 17px; letter-spacing: -0.3px;">
                    <i class="icon-paperplane mr-2 text-warning"></i> Direct Executive Chancellor Memo
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.send_memo') }}">
                @csrf
                <div class="modal-body p-4" style="background: rgba(16, 34, 61, 0.02);">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Executive Recipient <span class="text-danger">*</span></label>
                        <select name="recipient" id="memoRecipientSelect" class="form-control" required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12); height: 44px;">
                            <option value="principal">Head of School (Dr. Vincent Sterling)</option>
                            <option value="bursar">Chief Bursar &amp; Comptroller (Jeff M.)</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Memo Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Expedited Audit for Q3 Collections / Exam Moderation Schedule" required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12); height: 44px;">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Confidential Mandate / Instructions <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Detail executive directives, expected deliverables, and strict timelines..." required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12);"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between" style="border-color: rgba(16,34,61,0.06) !important;">
                    <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ghost-pill-btn ghost-pill-gold font-weight-bold px-4 py-2">
                        <i class="icon-paperplane mr-1 text-warning"></i> Dispatch Executive Memo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: Emergency Chancellor Broadcast --}}
<div class="modal fade" id="emergencyBroadcastModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 24px; overflow: hidden; background: rgba(255,255,255,0.96); backdrop-filter: blur(28px); border: 1px solid rgba(220, 38, 38, 0.35);">
            <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #B91C1C 0%, #DC2626 100%); border: none;">
                <h5 class="modal-title font-weight-bold" style="font-size: 17px; letter-spacing: -0.3px;">
                    <i class="icon-warning2 mr-2"></i> Emergency Chancellor Broadcast
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.broadcast_emergency') }}">
                @csrf
                <div class="modal-body p-4" style="background: rgba(220, 38, 38, 0.03);">
                    <div class="alert alert-danger border-0 font-size-xs mb-3" style="border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #B91C1C;">
                        <i class="icon-info22 mr-1"></i> <strong>Critical Notice:</strong> This action immediately interrupts all active student, parent, and faculty sessions with an urgent flashing red banner.
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Emergency Subject <span class="text-danger">*</span></label>
                        <input type="text" name="alert_title" class="form-control" placeholder="e.g. Weather Lockdown / Campus Emergency Protocol" required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12); height: 44px;">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Emergency Directives &amp; Action Instructions <span class="text-danger">*</span></label>
                        <textarea name="alert_message" class="form-control" rows="4" placeholder="Detail emergency procedures, dismissal instructions, and immediate safety measures..." required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12);"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between" style="border-color: rgba(16,34,61,0.06) !important;">
                    <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ghost-pill-btn ghost-pill-danger font-weight-bold px-4 py-2">
                        <i class="icon-broadcast mr-1"></i> Trigger Urgent Broadcast
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 4: Grant Chancellor Merit Scholarship (NEW) --}}
<div class="modal fade" id="grantScholarshipModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 24px; overflow: hidden; background: rgba(255,255,255,0.96); backdrop-filter: blur(28px); border: 1px solid rgba(213, 175, 98, 0.35);">
            <div class="modal-header py-3 px-4 text-white" style="background: radial-gradient(circle at 85% 15%, rgba(213, 175, 98, 0.22) 0%, transparent 55%), linear-gradient(135deg, #0A1628 0%, #10223D 60%, #2B0711 100%); border: none;">
                <h5 class="modal-title font-weight-bold" style="font-size: 17px; letter-spacing: -0.3px;">
                    <i class="icon-medal-star mr-2 text-warning"></i> Bestow Chancellor Board Scholarship
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.concessions.grant_scholarship') }}">
                @csrf
                <div class="modal-body p-4" style="background: rgba(213, 175, 98, 0.03);">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Select Student Payment Record <span class="text-danger">*</span></label>
                        <select name="payment_record_id" id="scholarshipRecordSelect" class="form-control" required style="border-radius: 12px; height: 44px; border: 1px solid rgba(16, 34, 61, 0.12);">
                            @if(isset($topDefaulters) && $topDefaulters->isNotEmpty())
                                @foreach($topDefaulters as $td)
                                    <option value="{{ $td->id }}">
                                        {{ $td->student->name ?? 'Student' }} — Ref: {{ $td->ref_no }} (Balance: ${{ number_format($td->balance, 2) }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Scholarship Honor Title <span class="text-danger">*</span></label>
                        <input type="text" name="scholarship_title" class="form-control" placeholder="e.g. Chancellor STEM Excellence Fellowship / Board Merit Grant" value="Chancellor Board Distinction Fellowship" required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12); height: 44px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Tuition Grant Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="500.00" value="500.00" required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12); height: 44px;">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Strategic Justification / Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Specify basis: Outstanding Academic GPA, Olympiad Gold Medal, or Hardship Relief..." required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12);">Demonstrated academic distinction and exemplary leadership standing.</textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between" style="border-color: rgba(16,34,61,0.06) !important;">
                    <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ghost-pill-btn ghost-pill-gold font-weight-bold px-4 py-2">
                        <i class="icon-stamp mr-1"></i> Affix Chancellor Seal &amp; Grant
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 5: Faculty Commendation Modal (NEW) --}}
<div class="modal fade" id="commendationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 24px; overflow: hidden; background: rgba(255,255,255,0.96); backdrop-filter: blur(28px); border: 1px solid rgba(213, 175, 98, 0.35);">
            <div class="modal-header py-3 px-4 text-white" style="background: radial-gradient(circle at 85% 15%, rgba(213, 175, 98, 0.22) 0%, transparent 55%), #10223D; border: none;">
                <h5 class="modal-title font-weight-bold" style="font-size: 17px; letter-spacing: -0.3px;">
                    <i class="icon-stars mr-2 text-warning"></i> Bestow Official Chancellor Commendation
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.faculty.commendation') }}">
                @csrf
                <div class="modal-body p-4" style="background: rgba(213, 175, 98, 0.03);">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Faculty Member Name <span class="text-danger">*</span></label>
                        <input type="text" name="teacher_name" id="commendTeacherName" class="form-control" required style="border-radius: 12px; height: 44px; border: 1px solid rgba(16, 34, 61, 0.12);">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Commendation Title <span class="text-danger">*</span></label>
                        <input type="text" name="commendation_title" id="commendTitle" class="form-control" value="Excellence in Academic Mentorship &amp; Pedagogy" required style="border-radius: 12px; height: 44px; border: 1px solid rgba(16, 34, 61, 0.12);">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Official Citation Text <span class="text-danger">*</span></label>
                        <textarea name="commendation_body" id="commendBody" class="form-control" rows="4" placeholder="Detail the outstanding contributions, instructional dedication, and milestones achieved..." required style="border-radius: 12px; border: 1px solid rgba(16, 34, 61, 0.12);">Recognized for exemplary instructional leadership, elevating departmental pass rates to over 96%, and mentoring scholars to national academic distinctions.</textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between" style="border-color: rgba(16,34,61,0.06) !important;">
                    <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ghost-pill-btn ghost-pill-burgundy font-weight-bold px-4 py-2">
                        <i class="icon-stars mr-1 text-warning"></i> Concur &amp; Post Commendation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 6: Formal Board Resolution Generator (NEW) --}}
<div class="modal fade" id="boardResolutionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; background: #FFFFFF;">
            <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #0A1628 0%, #10223D 60%, #4E0D1B 100%);">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(213, 175, 98, 0.2); color: #F8E7C8;">
                        <i class="icon-certificate font-size-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0" style="font-size: 17px; color: #FFFFFF;">
                            Executive Board Resolution Generator
                        </h5>
                        <span class="text-white-50 font-size-xs">Board of Governors &bull; Official Institutional Act</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #FAF8F5;">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <label class="font-weight-bold text-dark font-size-sm">Resolution Category <span class="text-danger">*</span></label>
                        <select id="resCategorySelect" class="form-control" style="border-radius: 8px; height: 42px;">
                            <option value="concessions">Tuition Concessions &amp; Scholarship Endorsement</option>
                            <option value="gate">Master Examination Transcript Publication</option>
                            <option value="capital">Capital Projects &amp; Infrastructure Expenditure</option>
                            <option value="academic">Academic Faculty Commendations &amp; Chairs</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="font-weight-bold text-dark font-size-sm">Effective Academic Session</label>
                        <input type="text" class="form-control" value="Academic Year {{ Qs::getSetting('current_session') ?? '2026-2027' }}" readonly style="border-radius: 8px; height: 42px; background: #FFF;">
                    </div>
                </div>

                {{-- Document Preview Plate --}}
                <div class="p-4 rounded-xl border position-relative" style="background: #FFFFFF; border-radius: 14px; border: 1.5px solid rgba(213, 175, 98, 0.35) !important; box-shadow: 0 4px 16px rgba(16, 34, 61, 0.04);">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div class="font-weight-bold font-size-xs text-uppercase" style="letter-spacing: 0.8px; color: #762E42;">
                            <i class="icon-shield-check mr-1 text-warning"></i> Formal Certified Board Decree
                        </div>
                        <span class="badge px-2 py-1 font-size-xs font-weight-bold text-dark" id="resolutionIdBadge" style="background: #FEF3C7; border: 1px solid #F59E0B; border-radius: 6px;">
                            RES-2026-7842
                        </span>
                    </div>
                    <div id="resolutionPreviewText" style="font-family: Georgia, serif; font-size: 14px; line-height: 1.8; color: #1E293B;">
                        BE IT RESOLVED that the Office of the Chancellor and the Board of Governors of Lumora Demonstration Academy hereby authorize the immediate batch settlement of student tuition concessions and fee waivers for the current term, sanctioning an aggregate institutional grant to support scholars in good standing.
                    </div>
                    <div class="pt-3 mt-3 border-top d-flex justify-content-between align-items-end font-size-xs text-muted">
                        <div>
                            <strong>Signatory:</strong> {{ $user->name ?? 'Sir Arthur Sterling' }}<br>
                            <em>Proprietor &amp; Chief Academic Trustee</em>
                        </div>
                        <div class="text-right">
                            <strong>Date of Enactment:</strong> {{ date('F j, Y') }}<br>
                            <span class="text-success"><i class="icon-checkmark4 mr-1"></i> Cryptographically Affixed</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between">
                <button type="button" class="ghost-pill-btn ghost-pill-dark font-size-xs" data-dismiss="modal">Close</button>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="ghost-pill-btn ghost-pill-light text-dark font-size-xs" id="copyResolutionBtn" style="background: rgba(16, 34, 61, 0.06); color: #10223D !important;">
                        <i class="icon-copy mr-1"></i> Copy Resolution Text
                    </button>
                    <button type="button" class="ghost-pill-btn ghost-pill-gold font-size-xs" onclick="window.print();">
                        <i class="icon-printer mr-1"></i> Print Formal Resolution
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 7: Executive Command Palette (Cmd + K / Ctrl + K) --}}
<div class="command-palette-backdrop" id="commandPalette">
    <div class="command-palette-modal" id="commandPaletteBox">
        <div class="palette-input-wrap">
            <i class="icon-search4 font-size-lg text-warning"></i>
            <input type="text" id="paletteSearchInput" class="palette-input" placeholder="Type an action or navigate anywhere (e.g. 'grant', 'decree', 'gate', 'ledger')..." autocomplete="off">
            <kbd class="px-2 py-1 font-size-xs" style="background: rgba(16, 34, 61, 0.08); border-radius: 6px; color: #64748B; border: none;">ESC</kbd>
        </div>
        <div class="palette-results" id="paletteResults">
            {{-- Quick Actions --}}
            <div class="font-size-xs font-weight-bold text-uppercase px-3 pt-2 pb-1 text-muted" style="letter-spacing: 0.6px;">Executive Chancellor Actions</div>
            <div class="palette-item selected" data-action="decree">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(118, 46, 66, 0.12); color: #762E42;">
                        <i class="icon-megaphone font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Issue Governing Decree</div>
                        <div class="palette-sub font-size-xs text-muted">Broadcast institution-wide policy or mandate</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Action</span>
            </div>

            <div class="palette-item" data-action="scholarship">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(213, 175, 98, 0.18); color: #D5AF62;">
                        <i class="icon-medal-star font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Grant Chancellor Merit Scholarship</div>
                        <div class="palette-sub font-size-xs text-muted">Award immediate fee waiver &amp; honors fellowship</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Action</span>
            </div>

            <div class="palette-item" data-action="resolution">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(59, 130, 246, 0.12); color: #2563EB;">
                        <i class="icon-certificate font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Generate Board Resolution</div>
                        <div class="palette-sub font-size-xs text-muted">Draft certified governance resolution with seal</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Action</span>
            </div>

            <div class="palette-item" data-action="gate">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="icon-unlocked font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Toggle Result Release Gate</div>
                        <div class="palette-sub font-size-xs text-muted">Lock or publish student transcripts publicly</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Action</span>
            </div>

            <div class="palette-item" data-action="memo">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(16, 34, 61, 0.1); color: #10223D;">
                        <i class="icon-paperplane font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Dispatch Confidential Memo</div>
                        <div class="palette-sub font-size-xs text-muted">Direct mandate to Principal or Chief Bursar</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Action</span>
            </div>

            {{-- Panels & Navigation --}}
            <div class="font-size-xs font-weight-bold text-uppercase px-3 pt-3 pb-1 text-muted" style="letter-spacing: 0.6px;">Supervisory Drill-Down Panels</div>
            <a href="{{ route('owner.audit_ledger') }}" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-shield-check font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Bursar Audit Ledger</div>
                        <div class="palette-sub font-size-xs text-muted">Immutable receipts &amp; transaction trails</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Jump &rarr;</span>
            </a>

            <a href="{{ route('principal.dashboard') }}" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(78, 13, 27, 0.1); color: #762E42;">
                        <i class="icon-user-tie font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Principal Cockpit</div>
                        <div class="palette-sub font-size-xs text-muted">Academic operations &amp; daily staff leaves</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Jump &rarr;</span>
            </a>

            <a href="{{ route('owner.finances') }}" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(213, 175, 98, 0.15); color: #D5AF62;">
                        <i class="icon-cash font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Financial Health &amp; What-If Simulator</div>
                        <div class="palette-sub font-size-xs text-muted">Sensitivity dials &amp; collection rates</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Jump &rarr;</span>
            </a>

            <a href="{{ route('owner.academics') }}" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(139, 92, 246, 0.1); color: #8B5CF6;">
                        <i class="icon-graduation font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Academic Excellence &amp; Bell Curve</div>
                        <div class="palette-sub font-size-xs text-muted">GPA distributions &amp; departmental honors</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Jump &rarr;</span>
            </a>

            <a href="{{ route('owner.campus') }}" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(236, 72, 153, 0.1); color: #EC4899;">
                        <i class="icon-hammer font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Campus Capital &amp; Infrastructure</div>
                        <div class="palette-sub font-size-xs text-muted">Capital project budget tracker</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Jump &rarr;</span>
            </a>

            <a href="{{ route('owner.export_dossier') }}" target="_blank" class="palette-item">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(213, 175, 98, 0.2); color: #D5AF62;">
                        <i class="icon-printer font-size-sm"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark font-size-sm">Export Executive Board Dossier</div>
                        <div class="palette-sub font-size-xs text-muted">Printable high-level executive report with SHA-256 seal</div>
                    </div>
                </div>
                <span class="palette-badge badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #64748B;">Export &rarr;</span>
            </a>
        </div>
        <div class="py-2 px-4 bg-light d-flex align-items-center justify-content-between border-top font-size-xs text-muted">
            <div>
                <span class="mr-2"><kbd style="background: #E2E8F0; color: #1E293B; border: none;">&uarr;</kbd> <kbd style="background: #E2E8F0; color: #1E293B; border: none;">&darr;</kbd> Navigate</span>
                <span><kbd style="background: #E2E8F0; color: #1E293B; border: none;">&crarr;</kbd> Execute</span>
            </div>
            <span class="font-weight-semibold">Chancellor Command Nexus</span>
        </div>
    </div>
</div>

{{-- Interactive Micro-Interactions Script --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Chart Point Tooltips
    const points = document.querySelectorAll('.chart-point');
    const tooltip = document.getElementById('svgTooltip');
    const container = document.getElementById('chartContainer');

    function bindTooltipEvents() {
        const currentPoints = document.querySelectorAll('.chart-point');
        currentPoints.forEach(pt => {
            pt.addEventListener('mouseenter', function(e) {
                const info = this.getAttribute('data-info');
                if (tooltip && container && info) {
                    tooltip.textContent = info;
                    tooltip.style.display = 'block';
                    const rect = container.getBoundingClientRect();
                    tooltip.style.left = (e.clientX - rect.left - 40) + 'px';
                    tooltip.style.top = (e.clientY - rect.top - 45) + 'px';
                }
            });
            pt.addEventListener('mousemove', function(e) {
                if (tooltip && container) {
                    const rect = container.getBoundingClientRect();
                    tooltip.style.left = (e.clientX - rect.left - 40) + 'px';
                    tooltip.style.top = (e.clientY - rect.top - 45) + 'px';
                }
            });
            pt.addEventListener('mouseleave', function() {
                if (tooltip) tooltip.style.display = 'none';
            });
        });
    }
    bindTooltipEvents();

    // 2. Interactive Trimester Morphing Engine
    const trimesterData = {
        all: {
            stroke: "M 40 105 C 140 60, 240 75, 340 95 C 440 70, 540 150, 660 90",
            area: "M 40 105 C 140 60, 240 75, 340 95 C 440 70, 540 150, 660 90 L 660 190 L 40 190 Z",
            target: "M 40 110 C 140 85, 240 85, 340 100 C 440 85, 540 100, 660 110",
            months: ['SEP', 'OCT', 'NOV', 'DEC', 'JAN', 'FEB', 'MAR (PROJ)'],
            markers: [
                { cx: 40, cy: 105, info: "Sep Collections: $18,500 | Target: $18,000", color: "#10B981" },
                { cx: 140, cy: 60, info: "Oct Collections: $24,200 | Target: $22,000", color: "#10B981" },
                { cx: 240, cy: 75, info: "Nov Collections: $21,800 | Target: $22,000", color: "#10B981" },
                { cx: 340, cy: 95, info: "Dec Collections: $19,400 | Target: $20,000", color: "#10B981" },
                { cx: 440, cy: 70, info: "Jan Collections: $22,600 | Target: $22,000", color: "#10B981" },
                { cx: 540, cy: 150, info: "Feb Collections: $11,900 (Midterm Dip) | Target: $20,000", color: "#F59E0B" },
                { cx: 660, cy: 90, info: "Mar Collections (Projected): $19,800 | Target: $18,500", color: "#10B981" }
            ],
            kpis: {
                l1: "Term 1 Realized", v1: "$46,200 (95.2%)",
                l2: "Term 2 Progress", v2: "$38,100 (81.1%)",
                l3: "Term 3 Capstone Target", v3: "$47,000 Projected"
            }
        },
        t1: {
            stroke: "M 40 135 C 140 75, 240 45, 340 40 C 440 35, 540 60, 660 50",
            area: "M 40 135 C 140 75, 240 45, 340 40 C 440 35, 540 60, 660 50 L 660 190 L 40 190 Z",
            target: "M 40 120 C 200 90, 400 65, 660 55",
            months: ['WEEK 1-3', 'WEEK 4-6', 'MIDTERM', 'WEEK 8-10', 'SETTLED', 'AUDIT', 'CONCLUDED'],
            markers: [
                { cx: 40, cy: 135, info: "Orientation Inflow: $12,200", color: "#10B981" },
                { cx: 140, cy: 75, info: "Main Tuition Intake: $24,500", color: "#10B981" },
                { cx: 240, cy: 45, info: "Laboratory & Library Levies: $5,100", color: "#10B981" },
                { cx: 340, cy: 40, info: "Term 1 Target Peak: 95.2% Realized", color: "#10B981" },
                { cx: 440, cy: 35, info: "Grace Cleared Balances: $2,400", color: "#10B981" },
                { cx: 540, cy: 60, info: "Audited Closing Reserve: $46,200", color: "#10B981" },
                { cx: 660, cy: 50, info: "Final Term 1 Surplus: +$8,400", color: "#D5AF62" }
            ],
            kpis: {
                l1: "Term 1 Total Billed", v1: "$48,500.00",
                l2: "Realization Efficiency", v2: "95.2% (Top Decile)",
                l3: "Term Operating Surplus", v3: "+$8,400 Net"
            }
        },
        t2: {
            stroke: "M 40 110 C 140 80, 240 145, 340 125 C 440 85, 540 75, 660 70",
            area: "M 40 110 C 140 80, 240 145, 340 125 C 440 85, 540 75, 660 70 L 660 190 L 40 190 Z",
            target: "M 40 100 C 200 85, 400 80, 660 70",
            months: ['JAN OPENING', 'INSTALLMENT 1', 'FEB RECESS', 'MAR INTAKE', 'PENALTY WAIVERS', 'AUDIT DESK', 'CURRENT PACE'],
            markers: [
                { cx: 40, cy: 110, info: "Jan Installments: $14,200", color: "#10B981" },
                { cx: 140, cy: 80, info: "Full Session Cleared: $18,400", color: "#10B981" },
                { cx: 240, cy: 145, info: "Midterm Defaulter Lag: $5,500 Overdue", color: "#EF4444" },
                { cx: 340, cy: 125, info: "Summons Impact Recovery: +$7,200", color: "#F59E0B" },
                { cx: 440, cy: 85, info: "Bank Verification Clearance: $4,800", color: "#10B981" },
                { cx: 540, cy: 75, info: "Current Term 2 Pool: $38,100", color: "#10B981" },
                { cx: 660, cy: 70, info: "Target Recovery: 90% by Mar End", color: "#D5AF62" }
            ],
            kpis: {
                l1: "Term 2 Current Inflow", v1: "$38,100 (81.1%)",
                l2: "Active Grace Waivers", v2: "14 Accounts Cleared",
                l3: "Pending Recovery Goal", v3: "$8,900 Remaining"
            }
        },
        t3: {
            stroke: "M 40 120 C 140 90, 240 65, 340 50 C 440 40, 540 35, 660 25",
            area: "M 40 120 C 140 90, 240 65, 340 50 C 440 40, 540 35, 660 25 L 660 190 L 40 190 Z",
            target: "M 40 115 C 200 80, 400 50, 660 30",
            months: ['EARLY ENROLL', 'GRAD LEVIES', 'EXAM MODERATION', 'COMMENCEMENT', 'FINAL CLOSURE', 'AUDIT ARCHIVE', 'YEAR SURPLUS'],
            markers: [
                { cx: 40, cy: 120, info: "Early Re-Enrollment Forecast: $15,000", color: "#10B981" },
                { cx: 140, cy: 90, info: "Graduation & Capstone Levies: $11,000", color: "#10B981" },
                { cx: 240, cy: 65, info: "Honors Exam Clearances: $9,500", color: "#10B981" },
                { cx: 340, cy: 50, info: "Scholarship Offset Covered: $4,500", color: "#10B981" },
                { cx: 440, cy: 40, info: "Projected Term 3 Intake: $47,000", color: "#10B981" },
                { cx: 540, cy: 35, info: "Runway Reserve Expansion: +2.1 Mo", color: "#10B981" },
                { cx: 660, cy: 25, info: "Full Year Surplus Target: +$42,800", color: "#D5AF62" }
            ],
            kpis: {
                l1: "Term 3 Revenue Target", v1: "$47,000 Projected",
                l2: "Target Realization", v2: "96.5% Expected",
                l3: "Session Ending Surplus", v3: "+$42,800 Treasury"
            }
        }
    };

    const trimesterTabs = document.querySelectorAll('#trimesterTabGroup .blended-tab-btn');
    trimesterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            trimesterTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            const key = this.getAttribute('data-trimester');
            const data = trimesterData[key];
            if (!data) return;

            // Update SVG Spline Path with smooth morph
            const strokePath = document.getElementById('splineStroke');
            const areaPath = document.getElementById('splineAreaFill');
            const targetPath = document.getElementById('splineTargetPath');

            if (strokePath) strokePath.setAttribute('d', data.stroke);
            if (areaPath) areaPath.setAttribute('d', data.area);
            if (targetPath) targetPath.setAttribute('d', data.target);

            // Update Month Labels
            const labelsGroup = document.getElementById('chartLabelsGroup');
            if (labelsGroup && data.months) {
                let labelSvg = '';
                const step = 620 / (data.months.length - 1);
                data.months.forEach((m, idx) => {
                    const x = 40 + (idx * step);
                    labelSvg += `<text x="${x}" y="208" text-anchor="middle" font-size="10.5" fill="#64748B" font-weight="600">${m}</text>`;
                });
                labelsGroup.innerHTML = labelSvg;
            }

            // Update Markers
            const markersGroup = document.getElementById('chartMarkersGroup');
            if (markersGroup && data.markers) {
                let markersSvg = '';
                data.markers.forEach(pt => {
                    markersSvg += `
                        <g class="chart-point" data-info="${pt.info}">
                            <circle cx="${pt.cx}" cy="${pt.cy}" r="5" fill="${pt.color}" stroke="#FFFFFF" stroke-width="2" style="cursor: pointer;" />
                        </g>
                    `;
                });
                markersGroup.innerHTML = markersSvg;
                bindTooltipEvents();
            }

            // Update KPI text
            if (data.kpis) {
                document.getElementById('triKpi1Label').textContent = data.kpis.l1;
                document.getElementById('triKpi1Value').textContent = data.kpis.v1;
                document.getElementById('triKpi2Label').textContent = data.kpis.l2;
                document.getElementById('triKpi2Value').textContent = data.kpis.v2;
                document.getElementById('triKpi3Label').textContent = data.kpis.l3;
                document.getElementById('triKpi3Value').textContent = data.kpis.v3;
            }
        });
    });

    // 3. Executive Command Palette (Cmd + K / Ctrl + K)
    const palette = document.getElementById('commandPalette');
    const paletteInput = document.getElementById('paletteSearchInput');
    const openBtn = document.getElementById('openCommandPaletteBtn');

    function openPalette() {
        if (palette) {
            palette.style.display = 'flex';
            if (paletteInput) {
                paletteInput.value = '';
                paletteInput.focus();
                filterPalette('');
            }
        }
    }

    function closePalette() {
        if (palette) palette.style.display = 'none';
    }

    if (openBtn) {
        openBtn.addEventListener('click', openPalette);
    }

    // Keyboard trigger: Cmd+K or Ctrl+K or Esc
    document.addEventListener('keydown', function(e) {
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (palette && palette.style.display === 'flex') {
                closePalette();
            } else {
                openPalette();
            }
        } else if (e.key === 'Escape') {
            closePalette();
        }
    });

    // Click outside to close
    if (palette) {
        palette.addEventListener('click', function(e) {
            if (e.target === palette) closePalette();
        });
    }

    // Palette Search Filter
    function filterPalette(query) {
        query = query.toLowerCase().trim();
        const items = document.querySelectorAll('.palette-item');
        let first = true;
        items.forEach(item => {
            const text = item.innerText.toLowerCase();
            if (!query || text.includes(query)) {
                item.style.display = 'flex';
                if (first) {
                    item.classList.add('selected');
                    first = false;
                } else {
                    item.classList.remove('selected');
                }
            } else {
                item.style.display = 'none';
                item.classList.remove('selected');
            }
        });
    }

    if (paletteInput) {
        paletteInput.addEventListener('input', function() {
            filterPalette(this.value);
        });

        paletteInput.addEventListener('keydown', function(e) {
            const visibleItems = Array.from(document.querySelectorAll('.palette-item')).filter(i => i.style.display !== 'none');
            const currentIndex = visibleItems.findIndex(i => i.classList.contains('selected'));

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (currentIndex < visibleItems.length - 1) {
                    visibleItems[currentIndex].classList.remove('selected');
                    visibleItems[currentIndex + 1].classList.add('selected');
                    visibleItems[currentIndex + 1].scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (currentIndex > 0) {
                    visibleItems[currentIndex].classList.remove('selected');
                    visibleItems[currentIndex - 1].classList.add('selected');
                    visibleItems[currentIndex - 1].scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (currentIndex >= 0) {
                    executePaletteItem(visibleItems[currentIndex]);
                }
            }
        });
    }

    function executePaletteItem(item) {
        closePalette();
        const action = item.getAttribute('data-action');
        if (action === 'decree') {
            $('#issueDecreeModal').modal('show');
        } else if (action === 'scholarship') {
            $('#grantScholarshipModal').modal('show');
        } else if (action === 'memo') {
            $('#sendMemoModal').modal('show');
        } else if (action === 'resolution') {
            $('#boardResolutionModal').modal('show');
        } else if (action === 'gate') {
            const form = document.querySelector('form[action="{{ route('owner.toggle_result_gate') }}"]');
            if (form) form.submit();
        } else if (item.href) {
            window.location.href = item.href;
        }
    }

    // Direct click on palette items
    document.querySelectorAll('.palette-item').forEach(item => {
        item.addEventListener('click', function(e) {
            if (!this.href) {
                e.preventDefault();
                executePaletteItem(this);
            }
        });
    });

    // Fast Decree Templates Helper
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
            msgArea.value = 'Esteemed Parents & Guardians: Please ensure all outstanding term tuition balances are cleared with the Bursary Desk by Friday. Timely settlement unlocks student examination admit cards and ensures seamless access to terminal assessments.';
        } else if (type === 'ptm') {
            titleInput.value = 'Parent-Teacher Academic Progress Consultation (PTM) Invitation';
            audienceSelect.value = 'parents';
            prioritySelect.value = 'normal';
            msgArea.value = 'The Academy cordially invites all parents and guardians to the upcoming Parent-Teacher Academic Consultation Day. Homeroom teachers and subject specialists will be available in their assigned classrooms between 9:00 AM and 1:00 PM to review student progress portfolios.';
        } else if (type === 'sports') {
            titleInput.value = 'Annual Inter-House Athletics Meet & Sports Day Celebration';
            audienceSelect.value = 'all';
            prioritySelect.value = 'normal';
            msgArea.value = 'We are delighted to announce our Annual Inter-House Sports Day this Saturday at the Campus Athletics Arena. All parents, faculty, and scholars are warmly invited to attend and support their respective houses in track and field competitions.';
        }
    };

    // 4. Board Resolution Generator
    const resSelect = document.getElementById('resCategorySelect');
    const resPreview = document.getElementById('resolutionPreviewText');
    const resBadge = document.getElementById('resolutionIdBadge');

    const resolutionTexts = {
        concessions: "BE IT RESOLVED that the Office of the Chancellor and the Board of Governors of Lumora Demonstration Academy hereby authorize the immediate batch settlement of student tuition concessions and fee waivers for the current term, sanctioning an aggregate institutional grant to support scholars in good standing.",
        gate: "BE IT RESOLVED that following comprehensive moderation of academic evaluations, the Chancellor hereby issues the Executive Warrant to unlock and publish all term marksheets and scholastic transcripts across the Student and Parent Portals.",
        capital: "BE IT RESOLVED that the Board of Governors authorizes the allocation and release of capital reserves toward Campus Infrastructure projects, including the STEM Innovation Complex and Academic Library Modernization.",
        academic: "BE IT RESOLVED that the Chancellor confers Official Commendation and Academic Leadership Distinction upon the recognized Faculty Department Chairs for exemplary pedagogy and achieving over 96% student term pass rates."
    };

    if (resSelect && resPreview) {
        resSelect.addEventListener('change', function() {
            resPreview.textContent = resolutionTexts[this.value] || resolutionTexts.concessions;
            if (resBadge) {
                resBadge.textContent = 'RES-2026-' + Math.floor(1000 + Math.random() * 9000);
            }
        });
    }

    const copyResBtn = document.getElementById('copyResolutionBtn');
    if (copyResBtn && resPreview) {
        copyResBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(resPreview.textContent.trim()).then(function() {
                copyResBtn.innerHTML = '<i class="icon-checkmark4 mr-1 text-success"></i> Copied!';
                setTimeout(() => {
                    copyResBtn.innerHTML = '<i class="icon-copy mr-1"></i> Copy Resolution Text';
                }, 2000);
            });
        });
    }

    // 5. Pre-select Memo Recipient
    $('#sendMemoModal').on('show.bs.modal', function(event) {
        const button = $(event.relatedTarget);
        const recipient = button.data('recipient');
        if (recipient) {
            $('#memoRecipientSelect').val(recipient);
        }
    });

    // 6. Open Scholarship Modal pre-filled
    $('.btn-grant-scholarship').on('click', function() {
        const id = $(this).data('id');
        if (id) {
            $('#scholarshipRecordSelect').val(id);
        }
        $('#grantScholarshipModal').modal('show');
    });

    // 7. Open Commendation Modal pre-filled
    $('.btn-commend-lead').on('click', function() {
        const lead = $(this).data('lead');
        const dept = $(this).data('dept');
        $('#commendTeacherName').val(lead);
        $('#commendTitle').val('Excellence in ' + dept + ' Instructional Leadership');
        $('#commendationModal').modal('show');
    });

    // 8. Client-Side Instant Table Search for Defaulters with Live Empty State
    window.clearDefaulterSearch = function() {
        const input = document.getElementById('defaulterSearchInput');
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        }
    };

    const searchInput = document.getElementById('defaulterSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#defaultersTableBody tr:not(#noDefaulterMatchRow)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = text.includes(query);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            const noMatchRow = document.getElementById('noDefaulterMatchRow');
            if (noMatchRow) {
                noMatchRow.style.display = (matchCount === 0 && rows.length > 0) ? '' : 'none';
            }
        });
    }

    // Modal Smooth Dismissal on Backdrop Click & Global Escape Key
    $('.modal').on('click', function(e) {
        if ($(e.target).is('.modal')) {
            $(this).modal('hide');
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            $('.modal.show').modal('hide');
            if (typeof closePalette === 'function') closePalette();
        }
    });

    // 9. Fluid Animated Counters on Load
    document.querySelectorAll('.counter-anim').forEach(function(el) {
        var rawTarget = el.getAttribute('data-target') || el.innerText.replace(/[^0-9.]/g, '');
        var target = parseFloat(rawTarget);
        if (isNaN(target)) return;
        var isFloat = (target % 1 !== 0);
        var start = 0;
        var duration = 1200;
        var startTime = null;

        function animateCount(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var current = progress * target;
            el.innerText = isFloat ? current.toFixed(1) : Math.floor(current).toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(animateCount);
            } else {
                el.innerText = isFloat ? target.toFixed(1) : target.toLocaleString();
            }
        }
        window.requestAnimationFrame(animateCount);
    });
});
</script>
@endsection
