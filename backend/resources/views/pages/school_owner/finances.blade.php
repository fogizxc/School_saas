@extends('layouts.master')
@section('page_title', 'Financial Health & Bursar Oversight — School Owner')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- 1. Quiet Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                Financial Health &amp; Bursar Operations
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                {{ $school->name ?? 'Institutional Treasury' }} &bull; Tuition intake, collection realization, overdue receivables, and bursar reconciliations
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn font-weight-bold px-3 py-2 text-white shadow-sm" data-toggle="modal" data-target="#grantScholarshipModal" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                <i class="icon-medal-star mr-1"></i> Award Scholarship
            </button>
            <a href="{{ route('owner.audit_ledger') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-shield-check mr-1 text-success"></i> Audit Ledger
            </a>
            <a href="{{ route('accountant.daily_report') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-chart-bars mr-1 text-primary"></i> Daily Report
            </a>
            <a href="{{ route('owner.export_financial_csv') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-file-excel mr-1 text-success"></i> Export CSV
            </a>
            <a href="{{ route('owner.backup.download') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-download4 mr-1 text-primary"></i> Data Archive
            </a>
            <button type="button" class="btn btn-light border font-weight-bold px-3 py-2 text-muted" onclick="window.print()" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-printer mr-1"></i> Print Statement
            </button>
        </div>
    </div>

    {{-- 2. Financial Vital Cards --}}
    <div class="row mb-4">
        {{-- Collections Realized --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Collections Realized</span>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h3 class="font-weight-bold text-dark mb-0 font-monospace" style="font-size: 24px; letter-spacing: -0.4px;">
                        &#8377;{{ number_format($totalCollected, 0) }}
                    </h3>
                    <span class="badge badge-success px-2 py-0.5 font-size-xs font-weight-semibold" style="background: #16A34A;">
                        {{ $collectionRate }}%
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top d-flex justify-content-between">
                    <span>Target Realization</span>
                    <strong class="text-success font-weight-semibold">{{ $collectionRate }}% of Goal</strong>
                </div>
            </div>
        </div>

        {{-- Outstanding Receivables --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Outstanding Receivables</span>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h3 class="font-weight-bold text-danger mb-0 font-monospace" style="font-size: 24px; letter-spacing: -0.4px;">
                        &#8377;{{ number_format($totalOutstanding, 0) }}
                    </h3>
                    <span class="badge border text-muted px-2 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">
                        {{ count($topDefaulters ?? []) }} Arrears
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top d-flex justify-content-between">
                    <span>Active Invoices</span>
                    <strong class="text-danger font-weight-semibold">{{ count($topDefaulters ?? []) }} Students Overdue</strong>
                </div>
            </div>
        </div>

        {{-- Treasury Runway --}}
        <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Treasury Cashflow Runway</span>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h3 class="font-weight-bold text-dark mb-0 font-monospace" style="font-size: 24px; letter-spacing: -0.4px;">
                        {{ number_format($operatingRunway ?? 0, 1) }} <span class="font-size-sm font-weight-normal text-muted">Months</span>
                    </h3>
                    <span class="badge border text-muted px-2 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">
                        Runway
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top d-flex justify-content-between">
                    <span>Estimated Payroll Burn</span>
                    <strong class="text-dark font-weight-semibold">&#8377;{{ number_format($monthlyBurn ?? 0, 0) }}/mo</strong>
                </div>
            </div>
        </div>

        {{-- Annual Target & Net Cashflow --}}
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border h-100 p-3" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Net Operating Balance</span>
                <div class="d-flex align-items-baseline justify-content-between mt-2">
                    <h3 class="font-weight-bold {{ ($netSurplus ?? $totalCollected) >= 0 ? 'text-success' : 'text-danger' }} mb-0 font-monospace" style="font-size: 24px; letter-spacing: -0.4px;">
                        &#8377;{{ number_format($netSurplus ?? $totalCollected, 0) }}
                    </h3>
                    <span class="badge border text-muted px-2 py-0.5 font-size-xs font-weight-normal" style="background: #F8FAFC;">
                        Target &#8377;{{ number_format($totalExpected, 0) }}
                    </span>
                </div>
                <div class="font-size-xs text-muted mt-2 pt-2 border-top d-flex justify-content-between">
                    <span>Logged Expenses</span>
                    <strong class="text-danger font-weight-semibold">&#8377;{{ number_format($totalExpenses ?? 0, 0) }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Interactive Collection Simulator --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                    Institutional Collection Simulator &amp; Runway Sensitivity
                </h5>
                <p class="text-muted font-size-xs mb-0">
                    Adjust collection rate to simulate projected cash inflows, net surplus margins, and institutional runway
                </p>
            </div>
            <div class="d-flex align-items-center">
                <span class="font-size-xs text-muted mr-2">Simulated Realization:</span>
                <span class="badge px-3 py-1 font-size-sm font-weight-bold text-white" id="simulatedRateDisplay" style="background: #181613; border-radius: 6px;">
                    {{ $collectionRate }}%
                </span>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="mb-4">
                <input type="range" class="form-range w-100" id="rateSlider" min="50" max="100" step="0.5" value="{{ $collectionRate }}" style="cursor: pointer; height: 6px;">
                <div class="d-flex justify-content-between font-size-xs text-muted mt-1">
                    <span>50% (Distressed)</span>
                    <span>75% (Nominal)</span>
                    <span>100% (Full Intake)</span>
                </div>
            </div>

            <div class="row pt-3 text-center border-top">
                <div class="col-md-4 mb-2 mb-md-0 border-right">
                    <div class="font-size-xs text-muted">Projected Fee Inflow</div>
                    <div class="font-weight-bold text-dark font-size-base mt-1 font-monospace" id="simInflowDisplay">
                        &#8377;{{ number_format($totalCollected, 0) }}
                    </div>
                </div>
                <div class="col-md-4 mb-2 mb-md-0 border-right">
                    <div class="font-size-xs text-muted">Estimated Net Margin</div>
                    <div class="font-weight-bold font-size-base mt-1 font-monospace text-success" id="simSurplusDisplay">
                        +&#8377;{{ number_format($projectedYearEndSurplus ?? 0, 0) }}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="font-size-xs text-muted">Treasury Runway</div>
                    <div class="font-weight-bold text-primary font-size-base mt-1 font-monospace" id="simRunwayDisplay">
                        {{ $operatingRunway ?? 0 }} Months
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Term-by-Term Tuition Performance Table --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Term-by-Term Tuition Performance</h5>
            <small class="text-muted">Breakdown of fee collections and outstanding balances across academic terms</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                    <tr>
                        <th class="pl-4 py-2.5">Academic Term</th>
                        <th class="py-2.5">Budgeted Target</th>
                        <th class="py-2.5">Collected Realized</th>
                        <th class="py-2.5">Overdue Balance</th>
                        <th class="pr-4 py-2.5 text-right">Operational Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($termBreakdown as $tb)
                        <tr>
                            <td class="pl-4 font-weight-semibold text-dark">{{ $tb['term'] }}</td>
                            <td class="font-monospace text-muted">&#8377;{{ number_format($tb['expected'], 0) }}</td>
                            <td class="font-weight-bold text-success font-monospace">&#8377;{{ number_format($tb['collected'], 0) }}</td>
                            <td class="font-weight-bold {{ $tb['overdue'] > 0 ? 'text-danger' : 'text-muted' }} font-monospace">&#8377;{{ number_format($tb['overdue'], 0) }}</td>
                            <td class="pr-4 text-right">
                                <span class="badge border font-size-xs px-2 py-0.5" style="background: #F8FAFC; border-color: #E2E8F0;">
                                    {{ $tb['status'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. Concessions & Bursar Operational Security Desk --}}
    <div class="row mb-4">
        {{-- Left: Fee Concessions & Waivers --}}
        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="card shadow-sm border h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                            Fee Concessions &amp; Scholarship Waivers
                        </h5>
                        <small class="text-muted">Executive authorization desk for student concessions</small>
                    </div>
                    @if(isset($pendingConcessionsCount) && $pendingConcessionsCount > 0)
                        <form method="POST" action="{{ route('owner.concessions.batch_authorize') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success font-weight-bold py-1 px-2.5" style="border-radius: 6px; font-size: 12px; background: #16A34A; border: none;">
                                <i class="icon-checkmark mr-1"></i> Authorize All ({{ $pendingConcessionsCount }})
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if(isset($concessions) && $concessions->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="pl-4 py-2.5">Beneficiary / Ref</th>
                                        <th class="py-2.5">Amount</th>
                                        <th class="py-2.5">Reason</th>
                                        <th class="py-2.5">Status</th>
                                        <th class="pr-4 py-2.5 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($concessions as $c)
                                        <tr>
                                            <td class="pl-4">
                                                <div class="font-weight-bold text-dark">{{ $c->student ? $c->student->name : ($c->student_name ?? 'Student Recipient') }}</div>
                                                <div class="text-muted font-size-xs font-monospace">Ref: {{ $c->ref_no }}</div>
                                            </td>
                                            <td class="font-weight-bold text-dark font-monospace">
                                                &#8377;{{ number_format($c->concession_amount ?? 0, 0) }}
                                            </td>
                                            <td class="text-muted font-size-xs">
                                                {{ $c->concession_reason ?? 'Academic Merit' }}
                                            </td>
                                            <td>
                                                @if($c->concession_status == 'approved')
                                                    <span class="badge badge-success px-2 py-0.5 font-size-xs" style="background: #16A34A;">Authorized</span>
                                                @elseif($c->concession_status == 'rejected')
                                                    <span class="badge badge-danger px-2 py-0.5 font-size-xs" style="background: #DC2626;">Revoked</span>
                                                @else
                                                    <span class="badge badge-warning px-2 py-0.5 font-size-xs">Pending</span>
                                                @endif
                                            </td>
                                            <td class="pr-4 text-right">
                                                @if($c->concession_status != 'approved')
                                                    <form method="POST" action="{{ route('owner.concessions.authorize', $c->id) }}" class="d-inline mr-1">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;">
                                                            Authorize
                                                        </button>
                                                    </form>
                                                @endif
                                                @if($c->concession_status != 'rejected')
                                                    <form method="POST" action="{{ route('owner.concessions.revoke', $c->id) }}" class="d-inline" onsubmit="return confirm('Revoke this concession and restore student balance?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;">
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
                        <div class="text-center py-5 text-muted font-size-xs">
                            <i class="icon-checkmark-circle text-success font-size-xl d-block mb-1"></i>
                            No pending concessions requiring review
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Bursar Security Lock & Quick Access --}}
        <div class="col-lg-5">
            <div class="card shadow-sm border h-100" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Bursar Operational Controls</h5>
                    <small class="text-muted">Receipt locking and ledger integrity rules</small>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="p-3 mb-3 border rounded" style="background: #F8FAFC; border-color: #E2E8F0; border-radius: 8px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="font-weight-semibold text-dark font-size-sm"><i class="icon-shield-check text-success mr-1"></i> Receipt Edit Locks</span>
                            <span class="badge badge-success px-2 py-0.5 font-size-xs" style="background: #16A34A;">Enforced</span>
                        </div>
                        <p class="font-size-xs text-muted mb-0">
                            All bursar intake receipts are locked upon issuance. Unauthorized deletions and ledger rollbacks are programmatically blocked.
                        </p>
                    </div>

                    <div class="d-flex flex-column" style="gap: 8px;">
                        <a href="{{ route('owner.audit_ledger') }}" class="btn btn-light border d-flex align-items-center justify-content-between p-3 text-dark text-decoration-none" style="border-radius: 8px;">
                            <div>
                                <div class="font-weight-bold font-size-sm">Open Comprehensive Audit Ledger</div>
                                <div class="font-size-xs text-muted">Complete forensic trail of collections and overrides</div>
                            </div>
                            <i class="icon-arrow-right7 text-muted"></i>
                        </a>

                        <a href="{{ route('accountant.verifications') }}" class="btn btn-light border d-flex align-items-center justify-content-between p-3 text-dark text-decoration-none" style="border-radius: 8px;">
                            <div>
                                <div class="font-weight-bold font-size-sm">Bank Transfer Verification Queue</div>
                                <div class="font-size-xs text-muted">Review deposit slips and UPI references awaiting clearance</div>
                            </div>
                            <i class="icon-arrow-right7 text-muted"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. High-Balance Defaulters Radar Table --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                    High-Balance Defaulters Radar &amp; Interventions
                </h5>
                <small class="text-muted">Accounts with overdue fee balances requiring administrative action</small>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <input type="text" id="filterDefaultersFinance" class="form-control form-control-sm" placeholder="Filter defaulters..." style="width: 170px; border-radius: 6px; font-size: 12px;">
                <form method="POST" action="{{ route('owner.defaulters.batch_whatsapp_remind') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success font-weight-bold" onclick="return confirm('Send automated WhatsApp fee reminders to all overdue parents?')" style="border-radius: 6px; font-size: 12px;">
                        <i class="icon-bubble mr-1 font-size-xs"></i> Batch WhatsApp Remind
                    </button>
                </form>
                <form method="POST" action="{{ route('owner.defaulters.batch_notice') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius: 6px; font-size: 12px;">
                        <i class="icon-mail5 mr-1"></i> Batch Board Summons
                    </button>
                </form>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                    <tr>
                        <th class="pl-4 py-2.5">Student Account</th>
                        <th class="py-2.5">Fee Invoice</th>
                        <th class="py-2.5">Amount Paid</th>
                        <th class="py-2.5">Arrears Balance</th>
                        <th class="py-2.5">Exam Clearance</th>
                        <th class="pr-4 py-2.5 text-right">Interventions</th>
                    </tr>
                </thead>
                <tbody id="defaultersFinanceBody">
                    @forelse($topDefaulters as $def)
                        <tr>
                            <td class="pl-4">
                                <div class="font-weight-bold text-dark">{{ $def->student->name ?? 'Student Account' }}</div>
                                <div class="text-muted font-size-xs font-monospace">Ref: {{ $def->ref_no }}</div>
                            </td>
                            <td>
                                <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;">{{ $def->payment->title ?? 'Session Tuition' }}</span>
                            </td>
                            <td class="font-weight-semibold text-success font-monospace">&#8377;{{ number_format($def->amt_paid, 0) }}</td>
                            <td class="font-weight-bold text-danger font-monospace">&#8377;{{ number_format($def->balance, 0) }}</td>
                            <td>
                                @if($def->exam_cleared)
                                    <span class="badge badge-success px-2 py-0.5 font-size-xs" style="background: #16A34A;">Cleared (Grace)</span>
                                @else
                                    <span class="badge badge-warning px-2 py-0.5 font-size-xs">Locked</span>
                                @endif
                            </td>
                            <td class="pr-4 text-right">
                                <div class="d-flex align-items-center justify-content-end" style="gap: 6px;">
                                    <form method="POST" action="{{ route('owner.defaulters.whatsapp_remind', $def->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;" title="Send 1-Click WhatsApp Fee Reminder">
                                            <i class="icon-bubble font-size-xs mr-0.5"></i> WhatsApp
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('owner.grant_grace_period', $def->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;" title="Grant 14-day examination waiver">
                                            Grace
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('owner.defaulters.waive_penalty', $def->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;" title="Waive late surcharge">
                                            Waive Surcharge
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('owner.dispatch_board_notice', $def->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0.5 px-2 font-size-xs font-weight-medium" style="border-radius: 4px;" title="Dispatch formal notice">
                                            Notice
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted font-size-xs">No overdue student accounts recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 7. Recent Fee Transaction Counterfoils Table --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div>
                <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                    Recent Bursar Receipts &amp; Counterfoils
                </h5>
                <small class="text-muted">Latest fee vouchers registered in the student accounting desk</small>
            </div>
            <input type="text" id="filterCounterfoils" class="form-control form-control-sm" placeholder="Filter counterfoils..." style="width: 200px; border-radius: 6px; font-size: 12px;">
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                    <tr>
                        <th class="pl-4 py-2.5">Reference No</th>
                        <th class="py-2.5">Student Account</th>
                        <th class="py-2.5">Fee Title</th>
                        <th class="py-2.5">Amount Paid</th>
                        <th class="py-2.5">Balance Due</th>
                        <th class="py-2.5">Exam Clearance</th>
                        <th class="pr-4 py-2.5 text-right">Voucher</th>
                    </tr>
                </thead>
                <tbody id="counterfoilsTableBody">
                    @forelse($paymentRecords as $pr)
                        <tr>
                            <td class="pl-4 font-weight-bold font-monospace text-dark">{{ $pr->ref_no }}</td>
                            <td>
                                <div class="font-weight-bold text-dark">{{ $pr->student ? $pr->student->name : 'Student Account' }}</div>
                                <div class="text-muted font-size-xs">ID: {{ $pr->student_id }}</div>
                            </td>
                            <td>
                                <div class="text-dark">{{ $pr->payment ? $pr->payment->title : 'Tuition & Academic Fees' }}</div>
                                <div class="text-muted font-size-xs">Session: {{ $pr->year }}</div>
                            </td>
                            <td class="font-weight-bold text-success font-monospace">&#8377;{{ number_format($pr->amt_paid, 0) }}</td>
                            <td class="font-weight-bold {{ $pr->balance > 0 ? 'text-danger' : 'text-muted' }} font-monospace">
                                &#8377;{{ number_format($pr->balance, 0) }}
                            </td>
                            <td>
                                @if($pr->exam_cleared)
                                    <span class="badge badge-success px-2 py-0.5 font-size-xs" style="background: #16A34A;">Cleared</span>
                                @else
                                    <span class="badge border text-muted px-2 py-0.5 font-size-xs" style="background: #F8FAFC;">Pending</span>
                                @endif
                            </td>
                            <td class="pr-4 text-right">
                                @php $firstReceipt = $pr->receipt instanceof \Illuminate\Support\Collection ? $pr->receipt->first() : $pr->receipt; @endphp
                                @if($firstReceipt)
                                    <a href="{{ route('accountant.receipt_voucher', $firstReceipt->id) }}" target="_blank" class="btn btn-sm btn-light border py-1 px-2.5 font-weight-medium" style="border-radius: 6px; font-size: 12px;">
                                        <i class="icon-printer mr-1 font-size-xs text-muted"></i> Voucher
                                    </a>
                                @else
                                    <span class="badge border text-muted font-size-xs">No Receipt</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted font-size-xs">
                                No transaction counterfoils recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- Modal: Award Scholarship / Concession --}}
<div class="modal fade" id="grantScholarshipModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <h5 class="modal-title font-weight-bold text-dark mb-0" style="font-size: 16px;">
                    Award Student Scholarship / Concession
                </h5>
                <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="opacity: 0.6;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.concessions.grant_scholarship') }}">
                @csrf
                <div class="modal-body p-4 bg-white">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Student Payment Record <span class="text-danger">*</span></label>
                        <select name="payment_record_id" class="form-control" required style="border-radius: 8px; height: 40px; font-size: 13px;">
                            @if(isset($topDefaulters) && $topDefaulters->isNotEmpty())
                                @foreach($topDefaulters as $td)
                                    <option value="{{ $td->id }}">
                                        {{ $td->student->name ?? 'Student' }} &bull; Ref: {{ $td->ref_no }} (Balance: &#8377;{{ number_format($td->balance, 0) }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Scholarship Title <span class="text-danger">*</span></label>
                        <input type="text" name="scholarship_title" class="form-control" placeholder="e.g. Merit Academic Scholarship" value="Academic Merit Fellowship" required style="border-radius: 8px; font-size: 13px; height: 40px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Concession Amount (&#8377;) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="5000" value="5000" required style="border-radius: 8px; font-size: 13px; height: 40px;">
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Justification / Basis <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Specify basis for concession..." required style="border-radius: 8px; font-size: 13px;">Demonstrated academic merit and exemplary school standing.</textarea>
                    </div>
                </div>
                <div class="modal-footer py-2.5 px-4 bg-light border-top">
                    <button type="button" class="btn btn-light border btn-sm font-weight-medium" data-dismiss="modal" style="border-radius: 6px;">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-bold px-3 text-white" style="background: #181613; border-radius: 6px;">
                        Award Concession
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. What-If Revenue Simulator
    var slider = document.getElementById('rateSlider');
    var rateDisplay = document.getElementById('simulatedRateDisplay');
    var inflowDisplay = document.getElementById('simInflowDisplay');
    var surplusDisplay = document.getElementById('simSurplusDisplay');
    var runwayDisplay = document.getElementById('simRunwayDisplay');

    var expectedTotal = {{ $totalExpected ?? 0 }};
    var monthlyBurn = {{ $monthlyBurn ?? 0 }};

    if (slider) {
        slider.addEventListener('input', function() {
            var rate = parseFloat(this.value);
            rateDisplay.innerText = rate.toFixed(1) + '%';

            var simInflow = expectedTotal * (rate / 100);
            var annualCost = monthlyBurn * 9;
            var simSurplus = simInflow - annualCost;
            var simRunway = (simInflow / Math.max(1, monthlyBurn));

            inflowDisplay.innerHTML = '&#8377;' + Math.round(simInflow).toLocaleString('en-IN');
            surplusDisplay.innerHTML = (simSurplus >= 0 ? '+&#8377;' : '-&#8377;') + Math.abs(Math.round(simSurplus)).toLocaleString('en-IN');
            surplusDisplay.className = 'font-weight-bold font-size-base mt-1 font-monospace ' + (simSurplus >= 0 ? 'text-success' : 'text-danger');
            runwayDisplay.innerText = simRunway.toFixed(1) + ' Months';
        });
    }

    // 2. Client-Side Filter for Defaulters Table
    var filterDef = document.getElementById('filterDefaultersFinance');
    if (filterDef) {
        filterDef.addEventListener('input', function() {
            var query = this.value.toLowerCase();
            document.querySelectorAll('#defaultersFinanceBody tr').forEach(function(row) {
                row.style.display = row.innerText.toLowerCase().indexOf(query) !== -1 ? '' : 'none';
            });
        });
    }

    // 3. Client-Side Filter for Counterfoils Table
    var filterCounter = document.getElementById('filterCounterfoils');
    if (filterCounter) {
        filterCounter.addEventListener('input', function() {
            var query = this.value.toLowerCase();
            document.querySelectorAll('#counterfoilsTableBody tr').forEach(function(row) {
                row.style.display = row.innerText.toLowerCase().indexOf(query) !== -1 ? '' : 'none';
            });
        });
    }
});
</script>
@endsection
@endsection
