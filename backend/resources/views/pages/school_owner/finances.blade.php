@extends('layouts.master')
@section('page_title', 'Financial Health & Bursar Oversight — School Owner')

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
                Campus Financial Health &amp; Bursar Operations
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Comprehensive tuition intake, term collection realization, overdue receivables, and bursar reconciliations.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-gold-student font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#grantScholarshipModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-medal-star mr-1"></i> Award Scholarship
            </button>
            <a href="{{ route('owner.audit_ledger') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-shield-check mr-1 text-success"></i> Audit Ledger
            </a>
            <a href="{{ route('accountant.daily_report') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-chart-bars mr-1 text-warning"></i> Daily Report
            </a>
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" onclick="window.print()" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-printer mr-1 text-warning"></i> Print Statement
            </button>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Treasury &amp; Institutional Solvency Intelligence</div>
                    <div class="font-size-xs text-muted">Real-time tuition realization, term collection velocities, bursar audit trails, and forward-looking operating runway projections.</div>
                </div>
            </div>
            <a href="{{ route('owner.audit_ledger') }}" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; border: 1.5px solid #ECE4D8; background: #FFFFFF; color: #10223D;">
                <i class="icon-shield-check mr-1 text-success"></i> Audit Ledger &rarr;
            </a>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Realized Target:</strong> Track fees collected vs term budgeted totals</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Runway Simulator:</strong> Move the slider below to project financial health</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Bursar Ledger:</strong> Verify receipts and print formal statements anytime</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Treasury Guide
            </span>
        </div>
    </div>

    {{-- 1. Top Financial Metric Cards (Seamless Blended Glass Plates) --}}
    <div class="row mb-4">
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Collections Realized</div>
                <h3 class="font-weight-bold text-success mb-1 mt-2 font-size-lg" style="font-size: 26px; letter-spacing: -0.6px;">
                    $<span class="counter-anim" data-target="{{ $totalCollected }}">{{ number_format($totalCollected, 2) }}</span>
                </h3>
                <div class="font-size-xs text-muted mt-2 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    Realization Rate: <strong class="text-success font-weight-bold">{{ $collectionRate }}%</strong> of Target
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(220, 38, 38, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Outstanding Receivables</div>
                <h3 class="font-weight-bold text-danger mb-1 mt-2 font-size-lg" style="font-size: 26px; letter-spacing: -0.6px;">
                    $<span class="counter-anim" data-target="{{ $totalOutstanding }}">{{ number_format($totalOutstanding, 2) }}</span>
                </h3>
                <div class="font-size-xs text-muted mt-2 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    Active Bursar reminders &bull; <strong class="text-danger">{{ count($topDefaulters ?? []) }} Defaulters</strong>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(59, 130, 246, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Treasury Cashflow Runway</div>
                <h3 class="font-weight-bold text-primary mb-1 mt-2 font-size-lg" style="font-size: 26px; letter-spacing: -0.6px;">
                    <span class="counter-anim" data-target="{{ $operatingRunway ?? 7.4 }}">{{ $operatingRunway ?? 7.4 }}</span> Months
                </h3>
                <div class="font-size-xs text-muted mt-2 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    Burn Rate: <strong class="text-dark">${{ number_format($monthlyBurn ?? 54700, 0) }}/mo</strong>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="teacher-card h-100 p-4 position-relative overflow-hidden" style="background: radial-gradient(circle at top right, rgba(16, 34, 61, 0.08) 0%, rgba(255,255,255,0.85) 60%);">
                <div class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Annual Budgeted Target</div>
                <h3 class="font-weight-bold text-dark mb-1 mt-2 font-size-lg" style="font-size: 26px; letter-spacing: -0.6px;">
                    $<span class="counter-anim" data-target="{{ $totalExpected }}">{{ number_format($totalExpected, 2) }}</span>
                </h3>
                <div class="font-size-xs text-muted mt-2 pt-2" style="border-top: 1px solid rgba(16, 34, 61, 0.06);">
                    Session 2026-2027 Projected Total
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Interactive "What-If" Revenue Collection Simulator (Teacher Card) --}}
    <div class="teacher-card mb-4 p-4 text-white" style="background: linear-gradient(135deg, #10223D 0%, #1A365D 100%); border: 1.5px solid #D5AF62;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
            <div>
                <span class="badge px-3 py-1 font-size-xs font-weight-bold text-uppercase" style="background: rgba(213, 175, 98, 0.2); color: #F8E7C8; border: 1px solid rgba(213, 175, 98, 0.35); border-radius: 8px;">
                    <i class="icon-meter-fast mr-1 text-warning"></i> Strategic Projection Engine
                </span>
                <h5 class="font-weight-bold mb-0 mt-2" style="font-size: 18px; color: #FFFFFF;">
                    Institutional Collection Simulator &amp; Runway Sensitivity
                </h5>
                <p class="font-size-xs text-white-50 mb-0">Drag the slider to project how much tuition will be collected and how many months of operating runway your academy will have.</p>
            </div>
            <div class="mt-2 mt-md-0 text-md-right">
                <span class="text-white-50 font-size-xs">Simulated Rate:</span>
                <div class="font-weight-bold font-size-lg" id="simulatedRateDisplay" style="font-size: 26px; color: #D5AF62; font-weight: 800;">{{ $collectionRate }}%</div>
            </div>
        </div>

        <div class="mb-3">
            <input type="range" class="custom-range" id="rateSlider" min="70" max="100" step="0.5" value="{{ $collectionRate }}" style="cursor: pointer;">
        </div>

        <div class="row pt-3 text-center" style="border-top: 1px solid rgba(255,255,255,0.12);">
            <div class="col-4 border-right" style="border-color: rgba(255,255,255,0.12) !important;">
                <div class="font-size-xs text-white-50">Projected Inflow</div>
                <div class="font-weight-bold text-success font-size-sm mt-1" id="simInflowDisplay">${{ number_format($totalCollected, 2) }}</div>
            </div>
            <div class="col-4 border-right" style="border-color: rgba(255,255,255,0.12) !important;">
                <div class="font-size-xs text-white-50">Projected Net Margin</div>
                <div class="font-weight-bold font-size-sm mt-1" id="simSurplusDisplay" style="color: #D5AF62;">+${{ number_format($projectedYearEndSurplus ?? 24300, 2) }}</div>
            </div>
            <div class="col-4">
                <div class="font-size-xs text-white-50">Treasury Runway</div>
                <div class="font-weight-bold text-info font-size-sm mt-1" id="simRunwayDisplay">{{ $operatingRunway ?? 7.4 }} Months</div>
            </div>
        </div>
    </div>

    {{-- 3. Term-by-Term Progress Cards (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 overflow-hidden p-4">
        <div class="pb-3 mb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
            <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">Term-by-Term Tuition Performance</h5>
            <p class="text-muted font-size-xs mb-0">Detailed breakdown of fee collections across academic trimesters</p>
        </div>

        <div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background: rgba(250, 247, 242, 0.6);">
                        <tr>
                            <th class="font-weight-bold text-muted font-size-xs text-uppercase">Academic Term</th>
                            <th class="font-weight-bold text-muted font-size-xs text-uppercase">Budgeted Target</th>
                            <th class="font-weight-bold text-muted font-size-xs text-uppercase">Collected Realized</th>
                            <th class="font-weight-bold text-muted font-size-xs text-uppercase">Overdue Balance</th>
                            <th class="font-weight-bold text-muted font-size-xs text-uppercase text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($termBreakdown as $tb)
                            <tr>
                                <td class="font-weight-bold text-dark">{{ $tb['term'] }}</td>
                                <td class="font-weight-semibold text-dark">${{ number_format($tb['expected'], 2) }}</td>
                                <td class="font-weight-bold text-success">${{ number_format($tb['collected'], 2) }}</td>
                                <td class="font-weight-bold text-danger">${{ number_format($tb['overdue'], 2) }}</td>
                                <td class="text-right">
                                    <span class="badge badge-{{ $tb['badge'] }} px-3 py-1 font-size-xs font-weight-bold" style="border-radius: 999px;">
                                        {{ $tb['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 4. Authorized Concessions & Bursar Operational Security (Blended Glass Plates) --}}
    <div class="row mb-4">
        {{-- Left: Concession Veto & Authorization --}}
        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="teacher-card h-100 p-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pb-3 mb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important; gap: 10px;">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">
                            <i class="icon-stars mr-1 text-warning"></i> Fee Concessions &amp; Chancellor Waivers
                        </h5>
                        <p class="text-muted font-size-xs mb-0">Executive review and authorization desk for student scholarships</p>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        @if(isset($pendingConcessionsCount) && $pendingConcessionsCount > 0)
                            <form method="POST" action="{{ route('owner.concessions.batch_authorize') }}">
                                @csrf
                                <button type="submit" class="ghost-pill-btn ghost-pill-emerald font-size-xs font-weight-bold shadow-sm">
                                    <i class="icon-checkmark4 mr-1"></i> Authorize All ({{ $pendingConcessionsCount }})
                                </button>
                            </form>
                        @endif
                        <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(16,34,61,0.06); color: #10223D; border-radius: 999px;">
                            {{ $concessions->count() }} Records
                        </span>
                    </div>
                </div>
                <div>
                    @if(isset($concessions) && $concessions->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                                <thead style="background: rgba(250, 247, 242, 0.6);">
                                    <tr>
                                        <th class="font-size-xs text-muted font-weight-bold">Beneficiary / Ref</th>
                                        <th class="font-size-xs text-muted font-weight-bold">Concession Amount</th>
                                        <th class="font-size-xs text-muted font-weight-bold">Category</th>
                                        <th class="font-size-xs text-muted font-weight-bold">Standing</th>
                                        <th class="font-size-xs text-muted font-weight-bold text-right">Chancellor Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($concessions as $c)
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold text-dark">{{ $c->student ? $c->student->name : ($c->student_name ?? 'Student Recipient') }}</div>
                                                <div class="text-muted font-size-xs">Ref: {{ $c->ref_no }}</div>
                                            </td>
                                            <td class="font-weight-bold text-warning font-size-sm">
                                                ${{ number_format($c->concession_amount ?? 0, 2) }}
                                            </td>
                                            <td class="text-muted font-size-xs">
                                                {{ $c->concession_reason ?? 'Academic Merit' }}
                                            </td>
                                            <td>
                                                @if($c->concession_status == 'approved')
                                                    <span class="badge px-2 py-1 font-size-xs" style="background: rgba(16, 185, 129, 0.15); color: #047857; border-radius: 999px;">
                                                        <i class="icon-checkmark2 mr-1"></i> Authorized
                                                    </span>
                                                @elseif($c->concession_status == 'rejected')
                                                    <span class="badge px-2 py-1 font-size-xs" style="background: rgba(220, 38, 38, 0.15); color: #DC2626; border-radius: 999px;">Revoked</span>
                                                @else
                                                    <span class="badge px-2 py-1 font-size-xs" style="background: rgba(245, 158, 11, 0.15); color: #B45309; border-radius: 999px;">Pending</span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                @if($c->concession_status != 'approved')
                                                    <form method="POST" action="{{ route('owner.concessions.authorize', $c->id) }}" class="d-inline mr-1">
                                                        @csrf
                                                        <button type="submit" class="ghost-pill-btn ghost-pill-emerald py-1 px-2 font-size-xs">
                                                            Authorize
                                                        </button>
                                                    </form>
                                                @endif
                                                @if($c->concession_status != 'rejected')
                                                    <form method="POST" action="{{ route('owner.concessions.revoke', $c->id) }}" class="d-inline" onsubmit="return confirm('Revoke this concession and restore the student tuition balance?');">
                                                        @csrf
                                                        <button type="submit" class="ghost-pill-btn ghost-pill-danger py-1 px-2 font-size-xs">
                                                            Revoke
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted font-size-xs">
                            <i class="icon-check text-success font-size-lg mb-1"></i>
                            <div>No pending concessions requiring Chancellor review.</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Bursar Security Lock & Quick Access --}}
        <div class="col-lg-5">
            <div class="teacher-card h-100 p-4">
                <div class="pb-3 mb-3 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important;">
                    <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">Bursar Operational Security</h5>
                    <p class="text-muted font-size-xs mb-0">Cryptographic audit enforcement &amp; anti-fraud measures</p>
                </div>
                <div>
                    <div class="p-3 mb-3" style="background: rgba(250, 247, 242, 0.9); border: 1px solid rgba(213, 175, 98, 0.25); border-radius: 14px;">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="font-weight-bold text-dark font-size-xs"><i class="icon-shield-check text-success mr-1"></i> Anti-Tampering Receipt Locks</span>
                            <span class="badge badge-success px-2 py-1 font-size-xs" style="border-radius: 999px;">100% Enforced</span>
                        </div>
                        <div class="font-size-xs text-muted mt-1">All bursar intake receipts are cryptographically locked upon settlement. Unauthorized deletions and ledger rollbacks are programmatically blocked across all staff panels.</div>
                    </div>

                    <div class="d-flex flex-column" style="gap: 10px;">
                        <a href="{{ route('owner.audit_ledger') }}" class="card border-0 p-3 text-decoration-none hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.7); border: 1px solid rgba(16, 34, 61, 0.08) !important; transition: all 0.25s ease;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="font-weight-bold font-size-sm text-dark">Open Comprehensive Audit Ledger</div>
                                    <div class="font-size-xs text-muted">Complete history of all fee collections and overrides</div>
                                </div>
                                <i class="icon-arrow-right7 text-muted"></i>
                            </div>
                        </a>

                        <a href="{{ route('accountant.verifications') }}" class="card border-0 p-3 text-decoration-none hover-elevation" style="border-radius: 14px; background: rgba(250, 247, 242, 0.7); border: 1px solid rgba(16, 34, 61, 0.08) !important; transition: all 0.25s ease;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="font-weight-bold font-size-sm text-dark">Inspect Bank Transfer Verification Queue</div>
                                    <div class="font-size-xs text-muted">Review offline bank deposit slips awaiting clearing</div>
                                </div>
                                <i class="icon-arrow-right7 text-muted"></i>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Institutional Delinquency & Defaulter Radar Table (Blended Glass Plate) --}}
    <div class="teacher-card mb-4 overflow-hidden p-4">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pb-3 mb-2 border-bottom" style="border-color: rgba(16, 34, 61, 0.06) !important; gap: 10px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">
                    <i class="icon-shield-notice mr-1 text-danger"></i> High-Balance Defaulters Radar &amp; Interventions
                </h5>
                <p class="text-muted font-size-xs mb-0">Accounts with significant arrears requiring executive governance or waivers</p>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <input type="text" id="filterDefaultersFinance" class="form-control form-control-sm" placeholder="Filter defaulters..." style="width: 190px; border-radius: 999px; font-size: 12px; background: rgba(255,255,255,0.8); border: 1px solid rgba(16, 34, 61, 0.12); padding: 6px 14px;">
                <form method="POST" action="{{ route('owner.defaulters.batch_notice') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="ghost-pill-btn ghost-pill-danger font-size-xs font-weight-bold">
                        <i class="icon-mail5 mr-1"></i> Batch Board Summons
                    </button>
                </form>
            </div>
        </div>
        <div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead style="background: rgba(250, 247, 242, 0.6);">
                        <tr>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Student Account</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Fee Invoice</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Amount Paid</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Arrears Balance</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Exam Clearance</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase text-right">Executive Interventions</th>
                        </tr>
                    </thead>
                    <tbody id="defaultersFinanceBody">
                        @forelse($topDefaulters as $def)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $def->student->name ?? 'Student Account' }}</div>
                                    <div class="text-muted font-size-xs">Ref: {{ $def->ref_no }}</div>
                                </td>
                                <td>
                                    <span class="badge px-2 py-1 font-size-xs" style="background: rgba(16,34,61,0.06); color: #475569; border-radius: 999px;">{{ $def->payment->title ?? 'Session Tuition' }}</span>
                                </td>
                                <td class="font-weight-semibold text-success">${{ number_format($def->amt_paid, 2) }}</td>
                                <td class="font-weight-bold text-danger">${{ number_format($def->balance, 2) }}</td>
                                <td>
                                    @if($def->exam_cleared)
                                        <span class="badge badge-success px-2 py-1 font-size-xs" style="border-radius: 999px;">Cleared (Grace)</span>
                                    @else
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 font-size-xs" style="border-radius: 999px;">Locked</span>
                                    @endif
                                </td>

                                <td class="text-right">
                                    <div class="d-flex align-items-center justify-content-end" style="gap: 6px;">
                                        <form method="POST" action="{{ route('owner.grant_grace_period', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-emerald py-1 px-2 font-size-xs" title="Grant 14-day examination waiver">
                                                <i class="icon-shield-check mr-1"></i> Grace
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('owner.defaulters.waive_penalty', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-gold py-1 px-2 font-size-xs" title="Waive late surcharge">
                                                <i class="icon-minus2 mr-1"></i> Waive $150
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('owner.dispatch_board_notice', $def->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="ghost-pill-btn ghost-pill-danger py-1 px-2 font-size-xs" title="Dispatch formal board notice">
                                                <i class="icon-mail5 mr-1"></i> Summons
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No high-balance arrears recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 6. Live Payment Records Counterfoils Table --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; background: #FFFFFF;">
        <div class="card-header bg-transparent border-0 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pt-4 px-4 pb-2" style="gap: 10px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">
                    <i class="icon-list3 mr-1 text-primary"></i> Recent Bursar Fee Records &amp; Counterfoils
                </h5>
                <p class="text-muted font-size-xs mb-0">Latest fee records registered in the institutional student accounting system</p>
            </div>
            <input type="text" id="filterCounterfoils" class="form-control form-control-sm" placeholder="Filter counterfoils..." style="width: 200px; border-radius: 6px; font-size: 12px;">
        </div>
        <div class="card-body px-4 pb-4 pt-2">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead style="background: #F8FAFC;">
                        <tr>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Reference No</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Student Account</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Fee Title</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Amount Paid</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Balance Due</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase">Exam Clearance</th>
                            <th class="font-size-xs font-weight-bold text-muted text-uppercase text-right">Voucher</th>
                        </tr>
                    </thead>
                    <tbody id="counterfoilsTableBody">
                        @forelse($paymentRecords as $pr)
                            <tr>
                                <td class="font-weight-bold font-monospace text-dark">{{ $pr->ref_no }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $pr->student ? $pr->student->name : 'Student Account' }}</div>
                                    <div class="text-muted font-size-xs">ID: {{ $pr->student_id }}</div>
                                </td>
                                <td>
                                    <div class="font-weight-semibold text-dark">{{ $pr->payment ? $pr->payment->title : 'Tuition & Academic Fees' }}</div>
                                    <div class="text-muted font-size-xs">Session: {{ $pr->year }}</div>
                                </td>
                                <td class="font-weight-bold text-success">${{ number_format($pr->amt_paid, 2) }}</td>
                                <td class="font-weight-bold {{ $pr->balance > 0 ? 'text-danger' : 'text-muted' }}">
                                    ${{ number_format($pr->balance, 2) }}
                                </td>
                                <td>
                                    @if($pr->exam_cleared)
                                        <span class="badge badge-success px-2 py-1 font-size-xs">Cleared for Exams</span>
                                    @else
                                        <span class="badge badge-light border text-muted px-2 py-1 font-size-xs">Pending Clearing</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('accountant.receipt_voucher', $pr->id) }}" target="_blank" class="btn btn-xs btn-outline-dark" style="border-radius: 6px;">
                                        <i class="icon-printer mr-1 font-size-xs"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    No transaction counterfoils registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- Modal: Grant Chancellor Merit Scholarship --}}
<div class="modal fade" id="grantScholarshipModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #10223D 0%, #D5AF62 100%);">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                    <i class="icon-medal-star mr-2 text-warning"></i> Bestow Chancellor Board Scholarship
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.concessions.grant_scholarship') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FDFBF7;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Select Student Payment Record <span class="text-danger">*</span></label>
                        <select name="payment_record_id" class="form-control" required style="border-radius: 8px; height: 42px;">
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
                        <input type="text" name="scholarship_title" class="form-control" placeholder="e.g. Chancellor STEM Excellence Fellowship" value="Chancellor Board Distinction Fellowship" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Tuition Grant Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="500.00" value="500.00" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Strategic Justification / Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Specify basis for scholarship..." required style="border-radius: 8px;">Demonstrated academic distinction and exemplary leadership standing.</textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top">
                    <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius: 8px; font-weight: 600;">Cancel</button>
                    <button type="submit" class="btn font-weight-bold px-4 text-dark" style="background: #D5AF62; border-radius: 8px;">
                        <i class="icon-stamp mr-1"></i> Affix Chancellor Seal &amp; Grant
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Interactive Scripts --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. What-If Revenue Simulator
    const slider = document.getElementById('rateSlider');
    const rateDisplay = document.getElementById('simulatedRateDisplay');
    const inflowDisplay = document.getElementById('simInflowDisplay');
    const surplusDisplay = document.getElementById('simSurplusDisplay');
    const runwayDisplay = document.getElementById('simRunwayDisplay');

    const expectedTotal = {{ $totalExpected ?? 142500 }};
    const monthlyBurn = {{ $monthlyBurn ?? 54700 }};

    if (slider) {
        slider.addEventListener('input', function() {
            const rate = parseFloat(this.value);
            rateDisplay.innerText = rate.toFixed(1) + '%';

            const simInflow = expectedTotal * (rate / 100);
            const annualCost = monthlyBurn * 9;
            const simSurplus = simInflow - annualCost;
            const simRunway = (simInflow / Math.max(1, monthlyBurn));

            inflowDisplay.innerText = '$' + simInflow.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            surplusDisplay.innerText = (simSurplus >= 0 ? '+$' : '-$') + Math.abs(simSurplus).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
            surplusDisplay.className = 'font-weight-bold font-size-sm mt-1 ' + (simSurplus >= 0 ? 'text-success' : 'text-danger');
            runwayDisplay.innerText = simRunway.toFixed(1) + ' Months';
        });
    }

    // 2. Client-Side Filter for Defaulters Table
    const filterDef = document.getElementById('filterDefaultersFinance');
    if (filterDef) {
        filterDef.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const rows = document.querySelectorAll('#defaultersFinanceBody tr');
            rows.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
            });
        });
    }

    // 3. Client-Side Filter for Counterfoils Table
    const filterCounter = document.getElementById('filterCounterfoils');
    if (filterCounter) {
        filterCounter.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const rows = document.querySelectorAll('#counterfoilsTableBody tr');
            rows.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
            });
        });
    }

    // 4. Fluid Animated Counters on Load
    document.querySelectorAll('.counter-anim').forEach(function(el) {
        var rawTarget = el.getAttribute('data-target') || el.innerText.replace(/[^0-9.]/g, '');
        var target = parseFloat(rawTarget);
        if (isNaN(target)) return;
        var isFloat = (target % 1 !== 0);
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
