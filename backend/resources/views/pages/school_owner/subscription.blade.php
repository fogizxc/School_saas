@extends('layouts.master')
@section('page_title', 'SaaS License & Subscription')

@section('content')
<div class="owner-portal-wrapper">

    {{-- Toast Container for Floating Real-World Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                SaaS License &amp; Subscription Console
            </h2>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                {{ $school->name ?? 'Institutional Account' }} &bull;
                @if($isExpired)
                    <span class="badge badge-danger ml-1" style="background: #FEE2E2; color: #991B1B; font-size: 11px;">Subscription Expired</span>
                @elseif($daysLeft <= 15)
                    <span class="badge badge-warning text-dark ml-1" style="font-size: 11px;">Expiring in {{ $daysLeft }} Days</span>
                @else
                    <span class="badge badge-success ml-1" style="background: #E8F5E9; color: #2E7D32; font-size: 11px;">License Active</span>
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('owner.offline_commission') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-coins mr-1 text-warning"></i> 1% Offline Fees
            </a>
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#renewSubscriptionModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-rotate-cw3 mr-1 text-warning"></i> Renew / Pay Bill
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-meter-fast mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Top KPI Stat Cards (4 Columns matching Teacher Portal) -->
    <div class="row mb-4">
        {{-- Card 1: Active Tier --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F1F5F9; color: #181613;">
                    <i class="icon-crown font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Active Plan Tier</div>
                    <div class="text-dark font-weight-bold mt-0.5" style="font-size: 20px;">{{ ucfirst($currentPlan) }} Tier</div>
                    <div class="font-size-xs text-muted">₹{{ number_format($planPrices[$currentPlan] ?? 4999, 0) }}/mo rate</div>
                </div>
            </div>
        </div>

        {{-- Card 2: Validity Countdown --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: {{ $daysLeft <= 15 ? '#FEE2E2' : '#F0FDF4' }}; color: {{ $daysLeft <= 15 ? '#DC2626' : '#16A34A' }};">
                    <i class="icon-calendar52 font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">License Validity</div>
                    <div class="font-weight-bold mt-0.5 {{ $daysLeft <= 15 ? 'text-danger' : 'text-success' }}" style="font-size: 20px;">{{ max(0, $daysLeft) }} Days</div>
                    <div class="font-size-xs text-muted">Exp: {{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M, Y') : 'Indefinite' }}</div>
                </div>
            </div>
        </div>

        {{-- Card 3: Student Seat Utilization --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F8FAFC; color: #475569;">
                    <i class="icon-users4 font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Student Capacity</div>
                    <div class="font-weight-bold mt-0.5 text-dark" style="font-size: 20px;">{{ $enrolledStudents }} / {{ number_format($currentCapacity) }}</div>
                    <div class="font-size-xs text-muted">{{ $utilizationRate }}% Headroom Occupied</div>
                </div>
            </div>
        </div>

        {{-- Card 4: Platform Status --}}
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F0FDF4; color: #16A34A;">
                    <i class="icon-shield-check font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">SaaS SLA &amp; Uptime</div>
                    <div class="text-dark font-weight-bold mt-0.5" style="font-size: 20px;">99.98% SLA</div>
                    <div class="font-size-xs text-muted">Isolated DB Multi-Tenant</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Active Institutional Subscription (Single Fixed Plan) --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 14px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="p-4 border-bottom bg-white d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center" style="gap: 14px;">
                <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: #F1F5F9; color: #10223D; border-radius: 10px;">
                    <i class="icon-crown" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h4 class="font-weight-bold text-dark mb-0" style="font-size: 20px; letter-spacing: -0.4px;">
                            {{ ucfirst($currentPlan) }} Institutional License
                        </h4>
                        <span class="badge font-weight-bold px-2.5 py-1 text-white" style="background: #10223D; font-size: 11px; letter-spacing: 0.5px; border-radius: 6px;">
                            CURRENT PLAN
                        </span>
                        @if($isExpired)
                            <span class="badge badge-danger px-2.5 py-1 font-size-xs" style="border-radius: 6px;">Expired</span>
                        @else
                            <span class="badge badge-success px-2.5 py-1 font-size-xs font-weight-medium" style="background: #16A34A; border-radius: 6px;">
                                <i class="icon-checkmark mr-1"></i> Active License &bull; {{ max(0, $daysLeft) }} Days Remaining
                            </span>
                        @endif
                    </div>
                    <p class="text-muted mb-0 font-size-xs mt-1">
                        Assigned to <strong>{{ $school->name }}</strong> &bull; Capacity: <strong>{{ is_numeric($planCaps[$currentPlan] ?? null) ? number_format($planCaps[$currentPlan]) . ' Students' : 'Unlimited' }}</strong> &bull; Base Rate: ₹{{ number_format($planPrices[$currentPlan] ?? 4999, 0) }}/mo
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center" style="gap: 10px;">
                <button type="button" class="btn btn-navy-teacher font-weight-bold px-4 py-2 shadow-sm" onclick="openRenewalModal('{{ $currentPlan }}', '{{ ucfirst($currentPlan) }}', {{ $planPrices[$currentPlan] ?? 4999 }})" style="border-radius: 8px; font-size: 13.5px;">
                    <i class="icon-lock2 mr-1.5 text-warning"></i> Pay SaaS Bill / Extend License
                </button>
            </div>
        </div>

        <div class="p-4" style="background: #FAF6F0;">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-3 mb-lg-0">
                    <span class="font-weight-bold text-dark font-size-xs text-uppercase d-block mb-2" style="letter-spacing: 0.5px;">Institutional Coverage Included:</span>
                    <div class="row font-size-xs text-muted" style="line-height: 1.8;">
                        @php
                            $featuresList = [
                                'starter' => ['Up to 599 Students', 'Core Academic Portals', 'Daily Attendance & Marks', 'Standard SMS Notices', 'Standard Support'],
                                'growth' => ['Up to 999 Students', 'All 8 Enterprise Roles', 'Bursar & Online Fees', 'Automated Admit Cards', 'Parent WhatsApp Integration', 'Priority Desk Support'],
                                'premium' => ['Up to 1,499 Students', 'Advanced Fee Fraud Locks', 'Executive Dossier Export', 'Sub-tenant Isolation', 'Live Attendance Stream', '24/7 Telephone SLA'],
                                'enterprise' => ['Unlimited Students & Staff', 'Custom Domain Branding', 'Direct Database Replica', 'Audit Trail Immutability', 'Dedicated Account Manager', 'Priority Support'],
                            ];
                            $currFeatures = $featuresList[$currentPlan] ?? $featuresList['enterprise'];
                        @endphp
                        @foreach($currFeatures as $feat)
                            <div class="col-md-6 d-flex align-items-center mb-1">
                                <i class="icon-checkmark-circle text-success mr-2 font-size-sm"></i>
                                <span class="text-dark font-weight-medium">{{ $feat }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-5 text-lg-right">
                    <div class="d-inline-block text-left p-3 rounded" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 12px; min-width: 270px;">
                        <div class="d-flex justify-content-between font-size-xs text-muted mb-1">
                            <span>License Expiration Date:</span>
                            <strong class="text-dark">{{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M, Y') : 'Indefinite' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between font-size-xs text-muted mb-1">
                            <span>Platform SLA:</span>
                            <strong class="text-success"><i class="icon-shield-check mr-1"></i> 99.98% High-Availability</strong>
                        </div>
                        <div class="border-top my-2" style="border-color: #ECE4D8 !important;"></div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="font-size-xs text-muted">Fixed Renewal Rate:</span>
                            <span class="font-weight-bold text-dark font-size-sm">₹{{ number_format($planPrices[$currentPlan] ?? 4999, 0) }} / month</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Historical Invoices & Billing Ledger Card --}}
    <div class="card shadow-sm border p-0 mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap bg-white" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2 text-primary" style="font-size: 18px;"></i>
                <h5 class="mb-0 font-weight-bold text-dark font-size-base">
                    Subscription Billing Ledger &amp; Invoices
                </h5>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <div class="position-relative" style="min-width: 220px;">
                    <i class="icon-search4 position-absolute text-muted" style="left: 12px; top: 50%; transform: translateY(-50%); font-size: 12px;"></i>
                    <input type="text" id="ledgerSearchInput" onkeyup="instantSearchInvoices()" placeholder="Search invoice #..." class="form-control form-control-sm" style="padding-left: 32px; font-size: 12.5px; height: 34px; border-radius: 6px;">
                </div>
                <span class="badge border text-muted px-2 py-1 font-size-xs font-weight-normal" style="background: #F8FAFC;">{{ count($invoices) }} Invoices</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0" id="invoicesLedgerTable">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Invoice #</th>
                        <th style="padding: 12px 18px;">Plan Tier</th>
                        <th style="padding: 12px 18px;">Billing Period</th>
                        <th style="padding: 12px 18px;">Amount</th>
                        <th style="padding: 12px 18px;">Payment Mode</th>
                        <th style="padding: 12px 18px;">Status</th>
                        <th style="padding: 12px 18px;">Paid Date</th>
                        <th style="padding: 12px 18px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr class="invoice-row" data-search="{{ strtolower($inv->invoice_number . ' ' . $inv->plan . ' ' . ($inv->transaction_ref ?? '') . ' ' . $inv->status) }}">
                            <td style="padding: 14px 18px;">
                                <div class="d-inline-flex align-items-center copy-hover-badge" onclick="copyToClipboard('{{ $inv->invoice_number }}', 'Invoice Number')" title="Click to copy invoice number" style="cursor: pointer;">
                                    <span style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $inv->invoice_number }}</span>
                                    <i class="icon-copy3 font-size-xs text-muted ml-1"></i>
                                </div>
                                @if($inv->transaction_ref)
                                    <div class="font-size-xs text-muted copy-hover-badge mt-1" onclick="copyToClipboard('{{ $inv->transaction_ref }}', 'Transaction Reference')" title="Click to copy ref" style="cursor: pointer;">
                                        Ref: {{ $inv->transaction_ref }} <i class="icon-copy3 font-size-xs text-muted ml-1"></i>
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 14px 18px;">
                                <span class="badge px-2 py-1 font-weight-bold text-uppercase" style="font-size: 10.5px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B; border-radius: 6px;">
                                    {{ ucfirst($inv->plan) }}
                                </span>
                            </td>
                            <td class="font-tabular" style="padding: 14px 18px; font-size: 12px; color: #64748B;">
                                {{ $inv->billing_period_start ? $inv->billing_period_start->format('d M Y') : '—' }} &rarr;
                                {{ $inv->billing_period_end ? $inv->billing_period_end->format('d M Y') : '—' }}
                            </td>
                            <td class="font-tabular" style="padding: 14px 18px; font-weight: 800; color: #10223D; font-size: 14px;">
                                ₹{{ number_format($inv->amount, 2) }}
                            </td>
                            <td style="padding: 14px 18px;">
                                <span class="badge badge-light" style="border: 1px solid #ECE4D8; color: #10223D; border-radius: 6px; font-size: 11px;">
                                    {{ strtoupper($inv->payment_method ?? 'UPI') }}
                                </span>
                            </td>
                            <td style="padding: 14px 18px;">
                                @if($inv->status === 'paid')
                                    <span class="badge px-2 py-1 font-weight-bold" style="font-size: 10.5px; background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7; border-radius: 6px;">
                                        PAID
                                    </span>
                                @elseif($inv->status === 'pending')
                                    <span class="badge px-2 py-1 font-weight-bold" style="font-size: 10.5px; background: #FFFDF8; color: #B45309; border: 1px solid #D5AF62; border-radius: 6px;">
                                        PENDING
                                    </span>
                                @else
                                    <span class="badge px-2 py-1 font-weight-bold" style="font-size: 10.5px; background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; border-radius: 6px;">
                                        {{ strtoupper($inv->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="font-tabular" style="padding: 14px 18px; font-size: 12px; color: #8C7863;">
                                {{ $inv->paid_at ? $inv->paid_at->format('d M Y, h:i A') : '—' }}
                            </td>
                            <td style="padding: 14px 18px; text-align: right;">
                                @if($inv->status === 'paid')
                                    <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 6px; font-size: 11.5px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;" onclick="viewInvoiceReceipt('{{ $inv->invoice_number }}', '{{ ucfirst($inv->plan) }}', '{{ number_format($inv->amount, 2) }}', '{{ $inv->payment_method }}', '{{ $inv->paid_at ? $inv->paid_at->format('d M Y') : '' }}', '{{ $inv->transaction_ref }}')">
                                        <i class="icon-file-text2 mr-1 text-warning"></i> Receipt
                                    </button>
                                @elseif($inv->status === 'pending')
                                    <span class="badge badge-light border text-muted font-size-xs px-2 py-1" style="border-radius: 6px;">
                                        <i class="icon-hour-glass2 mr-1 text-warning"></i> Awaiting Verification
                                    </span>
                                @else
                                    <span class="text-muted font-size-xs">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted" style="font-size: 13.5px;">
                                <strong>No billing invoices recorded yet.</strong>
                                <p class="font-size-xs mb-0 text-muted">Renew your subscription above to generate your first verified receipt.</p>
                            </td>
                        </tr>
                    @endforelse

                    {{-- Dynamic Empty Search Row --}}
                    <tr id="noInvoiceMatchRow" style="display: none;">
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div style="width: 48px; height: 48px; background: rgba(78, 13, 27, 0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; color: #4E0D1B;">
                                <i class="icon-search4" style="font-size: 20px;"></i>
                            </div>
                            <div style="color: #10223D; font-weight: 700; font-size: 15px; margin-bottom: 4px;">
                                No invoices found matching "<span id="noInvoiceMatchQuery"></span>"
                            </div>
                            <div style="color: #8C7863; font-size: 12.5px; margin-bottom: 12px;">
                                Try searching by tier name or transaction reference.
                            </div>
                            <button type="button" onclick="clearInvoiceSearch()" class="btn btn-sm btn-navy-teacher font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 6px 14px;">
                                <i class="icon-cross2 mr-1"></i> Clear Search
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Renew / Upgrade Subscription Modal (Teacher Card Architecture) --}}
<div class="modal fade" id="renewSubscriptionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 18px; overflow: hidden; background: #FFFFFF; border: 1.5px solid #ECE4D8;">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 40px; height: 40px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-cash3" style="font-size: 20px;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-dark" style="font-size: 17px;">Renew / Upgrade SaaS License</h5>
                        <small class="text-muted">Instant online renewal with automated invoice dispatch</small>
                    </div>
                </div>
                <button type="button" class="close text-muted" data-dismiss="modal">&times;</button>
            </div>

            <form action="{{ route('owner.subscription.renew') }}" method="POST" id="renewForm">
                @csrf
                <div class="modal-body p-4">

                    {{-- Plan Tier (Single Fixed Plan or Upgrade Only; Downgrading Blocked) --}}
                    @php
                        $planRanks = [
                            'starter'    => 1,
                            'standard'   => 2,
                            'growth'     => 2,
                            'premium'    => 3,
                            'mega'       => 4,
                            'ultimate'   => 6,
                            'enterprise' => 6,
                        ];
                        $currentRank = $planRanks[$currentPlan] ?? 2;
                    @endphp
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Institutional Subscription Plan</label>
                        <select name="plan" id="modalPlanSelect" class="form-control" required onchange="calculateRenewalTotal()" style="border-radius: 10px; border: 1.5px solid #ECE4D8; height: 42px; font-size: 13.5px; color: #10223D;">
                            @foreach($planPrices as $pkey => $pval)
                                @php $targetRank = $planRanks[$pkey] ?? 0; @endphp
                                @if($targetRank >= $currentRank)
                                    <option value="{{ $pkey }}" data-price="{{ $pval }}" {{ $currentPlan === $pkey ? 'selected' : '' }}>
                                        {{ ucfirst($pkey) }} Tier — ₹{{ number_format($pval, 0) }}/mo {{ $currentPlan === $pkey ? '(Current Plan)' : '(Upgrade Option)' }} (Cap: {{ is_numeric($planCaps[$pkey] ?? null) ? number_format($planCaps[$pkey]) : 'Unlimited' }} Students)
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <small class="text-muted font-size-xs d-block mt-1">
                            <i class="icon-lock2 text-primary mr-1"></i> Fixed institutional contract &bull; Downgrading to lower tiers is prohibited.
                        </small>
                    </div>

                    {{-- Duration Selector with Discounts --}}
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Renewal Term &amp; Duration</label>
                        <div class="row">
                            <div class="col-3 pr-1">
                                <label class="border p-2 text-center w-100 cursor-pointer term-radio-label active" style="border-radius: 10px; cursor: pointer;">
                                    <input type="radio" name="months" value="1" class="d-none" onchange="calculateRenewalTotal()">
                                    <strong class="d-block text-dark font-size-sm">1 Month</strong>
                                    <span class="text-muted font-size-xs">Standard</span>
                                </label>
                            </div>
                            <div class="col-3 px-1">
                                <label class="border p-2 text-center w-100 cursor-pointer term-radio-label" style="border-radius: 10px; cursor: pointer;">
                                    <input type="radio" name="months" value="3" class="d-none" onchange="calculateRenewalTotal()">
                                    <strong class="d-block text-dark font-size-sm">3 Months</strong>
                                    <span class="badge badge-success font-size-xs px-2" style="border-radius: 6px;">5% OFF</span>
                                </label>
                            </div>
                            <div class="col-3 px-1">
                                <label class="border p-2 text-center w-100 cursor-pointer term-radio-label" style="border-radius: 10px; cursor: pointer;">
                                    <input type="radio" name="months" value="6" class="d-none" onchange="calculateRenewalTotal()">
                                    <strong class="d-block text-dark font-size-sm">6 Months</strong>
                                    <span class="badge badge-primary font-size-xs px-2" style="border-radius: 6px;">10% OFF</span>
                                </label>
                            </div>
                            <div class="col-3 pl-1">
                                <label class="border p-2 text-center w-100 cursor-pointer term-radio-label" style="border-radius: 10px; cursor: pointer;">
                                    <input type="radio" name="months" value="12" checked class="d-none" onchange="calculateRenewalTotal()">
                                    <strong class="d-block text-dark font-size-sm">12 Months</strong>
                                    <span class="badge badge-warning text-dark font-size-xs px-2" style="border-radius: 6px;">20% OFF</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Payment Method --}}
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Payment Gateway &amp; Mode</label>
                        <select name="payment_method" id="modalPaymentMethod" class="form-control" required onchange="updatePaymentMethodUI()" style="border-radius: 10px; border: 1.5px solid #ECE4D8; height: 42px; font-size: 13.5px; color: #10223D;">
                            <option value="razorpay" selected>Razorpay Gateway (Instant UPI / Cards / NetBanking) [Automated]</option>
                            <option value="bank_transfer">Direct Institutional Wire Transfer (Manual Verification)</option>
                        </select>
                        <small class="text-muted font-size-xs d-block mt-1">
                            <i class="icon-shield-check text-success mr-1"></i> Payments route securely to Software Owner's authorized Razorpay account.
                        </small>
                    </div>

                    {{-- Bank Wire UTR Reference (Shown only for bank_transfer) --}}
                    <div class="form-group mb-3 p-3 rounded" id="wireTransferRefGroup" style="display: none; background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 10px;">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Bank UTR / NEFT / RTGS Reference <span class="text-danger">*</span></label>
                        <input type="text" name="transaction_ref" id="modalTransactionRef" class="form-control" minlength="6" maxlength="100" placeholder="Enter your bank UTR / transfer reference (min 6 chars)" style="border-radius: 8px; border: 1.5px solid #D5AF62; height: 40px; font-size: 13px; color: #10223D;">
                        <small class="text-muted font-size-xs d-block mt-1">
                            <i class="icon-info22 text-warning mr-1"></i> Submitted requests remain <strong>Pending</strong> until verified &amp; approved by the Software Owner.
                        </small>
                    </div>

                    {{-- Order Summary Box --}}
                    <div class="p-3 mb-3 rounded" style="background: #FFFDF8; border: 1.5px solid #D5AF62; border-radius: 12px;">
                        <div class="d-flex justify-content-between font-size-xs text-muted mb-1">
                            <span>Base Rate:</span>
                            <span id="summaryBaseRate">₹0.00</span>
                        </div>
                        <div class="d-flex justify-content-between font-size-xs text-success mb-1">
                            <span>Duration Incentive Discount:</span>
                            <span id="summaryDiscount">-₹0.00</span>
                        </div>
                        <div class="my-2 border-top" style="border-color: #ECE4D8 !important;"></div>
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-dark font-size-sm">Total Payable Amount:</strong>
                            <strong style="font-size: 22px; letter-spacing: -0.5px; color: #10223D;" id="summaryFinalAmount">₹0.00</strong>
                        </div>
                    </div>

                    {{-- SLA Assurance Notice --}}
                    <div class="d-flex align-items-center font-size-xs text-muted">
                        <i class="icon-shield-check text-success mr-2 font-size-sm"></i>
                        <span>Immediate license extension upon verified gateway capture &bull; Official invoice logged in Platform Ledger.</span>
                    </div>
                </div>

                <div class="modal-footer p-3 border-top d-flex justify-content-between" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="button" class="btn btn-navy-teacher font-weight-bold px-4 py-2" id="btnProcessRenewal" onclick="handleSubscriptionPayment()" style="border-radius: 8px;">
                        <i class="icon-lock2 mr-2 text-warning"></i> Pay with Razorpay Gateway
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Receipt View Modal --}}
<div class="modal fade" id="receiptModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 520px;">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 18px; overflow: hidden; background: #FFFFFF; border: 1.5px solid #ECE4D8;">
            <div class="modal-body p-4 text-center">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 52px; height: 52px; background: #E8F5E9; color: #2E7D32;">
                    <i class="icon-checkmark4" style="font-size: 24px;"></i>
                </div>
                <h4 class="font-weight-bold text-dark mb-0.5" style="font-size: 19px; letter-spacing: -0.3px;">Tax Invoice &amp; License Docket</h4>
                <p class="text-muted font-size-xs mb-3">GST Compliant B2B SaaS Platform License Voucher &bull; SAC 998313</p>

                <div class="p-3 text-left mb-3 font-size-sm rounded" style="background: #FAF6F0; border: 1.5px solid #ECE4D8; border-radius: 12px;">
                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom" style="border-color: #ECE4D8 !important;">
                        <div>
                            <span class="text-muted font-size-xs d-block">Licensee Institution</span>
                            <strong class="text-dark font-size-sm">{{ $school->name }}</strong>
                        </div>
                        <div class="text-right">
                            <span class="text-muted font-size-xs d-block">Tax Voucher #</span>
                            <strong class="text-dark font-mono font-size-xs" id="rcptInv"></strong>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subscription Plan:</span>
                        <strong class="text-dark" id="rcptPlan"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Amount Settled:</span>
                        <strong class="text-success font-weight-bold font-tabular font-size-base" id="rcptAmt"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payment Method:</span>
                        <span class="text-uppercase text-dark font-weight-semibold" id="rcptMode"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Gateway Reference ID:</span>
                        <span class="font-mono text-dark font-size-xs" id="rcptRef"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Settlement Date:</span>
                        <span class="text-dark font-weight-semibold font-tabular" id="rcptDate"></span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 border-top font-size-xs text-muted" style="border-color: #ECE4D8 !important;">
                        <span>Service Classification:</span>
                        <span class="font-weight-medium text-dark">SAC 998313 (IT &amp; Cloud Hosting)</span>
                    </div>
                </div>

                <div class="d-flex justify-content-center no-print" style="gap: 10px;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 font-size-xs" style="border-radius: 8px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print Tax Docket
                    </button>
                    <button type="button" class="btn btn-navy-teacher font-weight-bold px-4 py-2 font-size-xs" style="border-radius: 8px;" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    function updatePaymentMethodUI() {
        var mode = document.getElementById('modalPaymentMethod').value;
        var btn = document.getElementById('btnProcessRenewal');
        var wireGroup = document.getElementById('wireTransferRefGroup');
        var utrInput = document.getElementById('modalTransactionRef');
        if (wireGroup && utrInput) {
            wireGroup.style.display = (mode === 'bank_transfer') ? 'block' : 'none';
            utrInput.required = (mode === 'bank_transfer');
        }
        if (!btn) return;
        if (mode === 'bank_transfer') {
            btn.innerHTML = '<i class="icon-file-text2 mr-2 text-warning"></i> Submit Wire Transfer for Approval';
        } else {
            btn.innerHTML = '<i class="icon-lock2 mr-2 text-warning"></i> Pay with Razorpay Gateway';
        }
    }

    function handleSubscriptionPayment() {
        var mode = document.getElementById('modalPaymentMethod').value;
        var btn = document.getElementById('btnProcessRenewal');

        if (mode === 'bank_transfer') {
            var utrInput = document.getElementById('modalTransactionRef');
            var utrVal = utrInput ? utrInput.value.trim() : '';
            if (utrVal.length < 6) {
                alert('Please enter your Bank UTR / NEFT Reference Number (minimum 6 characters) before submitting.');
                if (utrInput) utrInput.focus();
                return;
            }
            document.getElementById('renewForm').submit();
            return;
        }

        var plan = document.getElementById('modalPlanSelect').value;
        var months = 1;
        var radios = document.querySelectorAll('input[name="months"]');
        radios.forEach(function(r) {
            if (r.checked) months = parseInt(r.value);
        });

        var originalBtnHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="icon-spinner2 spinner mr-2"></i> Initializing Gateway...';

        // Step 1: Initiate Razorpay Gateway Order from Backend (Software Owner Razorpay Account)
        fetch('{{ route('owner.subscription.initiate_payment') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                plan: plan,
                months: months
            })
        })
        .then(function(res) {
            if (!res.ok) {
                return res.json().then(function(err) { throw new Error(err.message || 'Server error initiating payment.'); });
            }
            return res.json();
        })
        .then(function(orderData) {
            if (!orderData.ok) {
                throw new Error(orderData.message || 'Failed to create payment order.');
            }

            function verifyPaymentPayload(payload) {
                btn.innerHTML = '<i class="icon-spinner2 spinner mr-2"></i> Confirming License...';

                fetch('{{ route('owner.subscription.verify_payment') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(function(res) {
                    if (!res.ok) {
                        return res.json().then(function(err) { throw new Error(err.message || 'Payment signature verification failed.'); });
                    }
                    return res.json();
                })
                .then(function(verifyData) {
                    if (verifyData.ok) {
                        $('#renewSubscriptionModal').modal('hide');
                        showLumoraToast('Payment verified! License activated.');

                        // Reset button state so that the modal can be used for another consecutive payment
                        btn.disabled = false;
                        updatePaymentMethodUI();

                        // Display official clean receipt modal (never leaks co-founder split)
                        viewInvoiceReceipt(
                            verifyData.invoice_number,
                            verifyData.plan,
                            verifyData.amount.replace('₹', ''),
                            verifyData.payment_method,
                            verifyData.date,
                            verifyData.transaction_ref
                        );

                        $('#receiptModal').off('hidden.bs.modal').on('hidden.bs.modal', function() {
                            window.location.reload();
                        });
                    } else {
                        throw new Error(verifyData.message || 'Verification could not be completed.');
                    }
                })
                .catch(function(err) {
                    alert('Verification Alert: ' + err.message);
                    btn.disabled = false;
                    btn.innerHTML = originalBtnHtml;
                });
            }

            // Check if mock / placeholder key is used in development mode
            var isPlaceholderKey = (!orderData.razorpay_key || orderData.razorpay_key === 'rzp_test_lumora_master' || orderData.razorpay_key.indexOf('test_lumora') !== -1);
            var isProduction = {{ app()->environment('production') ? 'true' : 'false' }};

            if (isPlaceholderKey && !isProduction) {
                if (confirm('Sandbox Simulation Mode Active:\n\nSoftware Owner Razorpay API keys have not been added yet.\n\nSimulate successful payment verification test for ' + orderData.plan_title + ' (₹' + Number(orderData.amount).toLocaleString('en-IN') + ')?')) {
                    verifyPaymentPayload({
                        order_id: orderData.order_id,
                        payment_id: 'pay_sim_' + Math.random().toString(36).substring(2, 10).toUpperCase(),
                        signature: 'simulated_signature'
                    });
                    return;
                } else {
                    btn.disabled = false;
                    btn.innerHTML = originalBtnHtml;
                    return;
                }
            }

            if (typeof Razorpay === 'undefined') {
                throw new Error('Razorpay Checkout SDK is unavailable. Please check your internet connection or ad-blocker.');
            }

            var options = {
                key: orderData.razorpay_key,
                amount: orderData.amount_paise,
                currency: orderData.currency || 'INR',
                name: 'Lumora SaaS Platform',
                description: orderData.plan_title + ' (' + orderData.months + ' Month License)',
                order_id: orderData.order_id,
                handler: function (response) {
                    verifyPaymentPayload({
                        order_id: response.razorpay_order_id || orderData.order_id,
                        payment_id: response.razorpay_payment_id,
                        signature: response.razorpay_signature
                    });
                },
                prefill: {
                    name: '{{ Auth::user()->name ?? "" }}',
                    email: '{{ Auth::user()->email ?? "" }}',
                    contact: '{{ Auth::user()->phone ?? "" }}'
                },
                theme: {
                    color: '#10223D'
                },
                modal: {
                    ondismiss: function() {
                        btn.disabled = false;
                        btn.innerHTML = originalBtnHtml;
                    }
                }
            };

            var rzp = new Razorpay(options);
            rzp.on('payment.failed', function (resp) {
                alert('Payment declined or failed: ' + (resp.error ? resp.error.description : 'Transaction cancelled.'));
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            });
            rzp.open();
        })
        .catch(function(err) {
            alert('Gateway Error: ' + err.message);
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
        });
    }
    function calculateRenewalTotal() {
        var select = document.getElementById('modalPlanSelect');
        var opt = select.options[select.selectedIndex];
        var price = parseFloat(opt.getAttribute('data-price')) || 4999;

        var months = 1;
        var radios = document.querySelectorAll('input[name="months"]');
        radios.forEach(function(r) {
            var label = r.closest('.term-radio-label');
            if (r.checked) {
                months = parseInt(r.value);
                if (label) label.classList.add('active');
            } else {
                if (label) label.classList.remove('active');
            }
        });

        var base = price * months;
        var discountPct = months === 12 ? 0.20 : (months === 6 ? 0.10 : (months === 3 ? 0.05 : 0));
        var discount = base * discountPct;
        var finalAmt = base - discount;

        document.getElementById('summaryBaseRate').innerText = '₹' + base.toLocaleString('en-IN', {minimumFractionDigits: 2});
        document.getElementById('summaryDiscount').innerText = '-₹' + discount.toLocaleString('en-IN', {minimumFractionDigits: 2}) + ' (' + (discountPct * 100) + '%)';
        document.getElementById('summaryFinalAmount').innerText = '₹' + finalAmt.toLocaleString('en-IN', {minimumFractionDigits: 2});
    }

    document.querySelectorAll('.term-radio-label').forEach(function(lbl) {
        lbl.addEventListener('click', function() {
            var input = this.querySelector('input[type="radio"]');
            if (input) {
                input.checked = true;
                calculateRenewalTotal();
            }
        });
    });

    function openRenewalModal(planKey, planName, price) {
        var select = document.getElementById('modalPlanSelect');
        if (select && planKey) {
            select.value = planKey;
        }
        var btn = document.getElementById('btnProcessRenewal');
        if (btn) {
            btn.disabled = false;
            updatePaymentMethodUI();
        }
        calculateRenewalTotal();
        $('#renewSubscriptionModal').modal('show');
    }

    function viewInvoiceReceipt(inv, plan, amt, mode, date, ref) {
        document.getElementById('rcptInv').innerText = inv;
        document.getElementById('rcptPlan').innerText = plan;
        document.getElementById('rcptAmt').innerText = '₹' + amt;
        document.getElementById('rcptMode').innerText = mode || 'Online';
        document.getElementById('rcptDate').innerText = date || 'Verified';
        document.getElementById('rcptRef').innerText = ref || 'N/A';
        $('#receiptModal').modal('show');
    }

    function showLumoraToast(msg) {
        var container = document.getElementById('lumoraToastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'lumora-toast';
        toast.innerHTML = '<i class="icon-checkmark4 text-warning"></i> ' + msg;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function() { toast.remove(); }, 300);
        }, 2600);
    }

    function copyToClipboard(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(function() {
            showLumoraToast(label + ' copied to clipboard');
        }).catch(function() {
            showLumoraToast('Copied: ' + text);
        });
    }

    function clearInvoiceSearch() {
        var input = document.getElementById('ledgerSearchInput');
        if (input) {
            input.value = '';
            instantSearchInvoices();
        }
    }

    function instantSearchInvoices() {
        var q = document.getElementById('ledgerSearchInput').value.toLowerCase().trim();
        var rows = document.querySelectorAll('.invoice-row');
        var visibleCount = 0;

        rows.forEach(function(r) {
            if (!q || (r.dataset.search && r.dataset.search.indexOf(q) !== -1)) {
                r.style.display = '';
                visibleCount++;
            } else {
                r.style.display = 'none';
            }
        });

        var noRow = document.getElementById('noInvoiceMatchRow');
        if (noRow) {
            if (visibleCount === 0 && rows.length > 0) {
                noRow.style.display = '';
                var qSpan = document.getElementById('noInvoiceMatchQuery');
                if (qSpan) qSpan.textContent = q;
            } else {
                noRow.style.display = 'none';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        calculateRenewalTotal();
    });
</script>
<style>
    .term-radio-label {
        transition: all 0.2s ease;
        background: #FFFFFF;
        border: 1.5px solid #ECE4D8 !important;
    }
    .term-radio-label:hover {
        border-color: #D5AF62 !important;
        background: #FFFDF8;
    }
    .term-radio-label.active {
        border-color: #4E0D1B !important;
        background: #FAF6F0 !important;
    }
</style>
@endsection
