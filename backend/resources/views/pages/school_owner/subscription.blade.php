@extends('layouts.master')
@section('page_title', 'SaaS License & Subscription')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Floating Real-World Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                SaaS License &amp; Subscription Console
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                {{ $school->name ?? 'Lumora Demonstration Academy' }} &bull; 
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
                <i class="icon-rotate-cw3 mr-1 text-warning"></i> Renew / Upgrade Plan
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-meter-fast mr-1"></i> Cockpit
            </a>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Proprietor SaaS License Matrix &amp; SLA Assurance</div>
                    <div class="font-size-xs text-muted">Dedicated institutional licensing matrix &bull; Renewals and tier upgrades are managed exclusively by the Chancellor Desk with instant ledger invoice generation.</div>
                </div>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                Active Tier: {{ ucfirst($currentPlan) }}
            </span>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Select Your Plan:</strong> Click any tier tile below to compare capacity &amp; features</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Duration Savings:</strong> Renew for 12 months for an automatic 20% savings</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Receipts &amp; Invoices:</strong> View, copy, or print receipts in the ledger below</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> License Guide
            </span>
        </div>
    </div>

    <!-- Top KPI Stat Cards (4 Columns matching Teacher Portal) -->
    <div class="row mb-4">
        {{-- Card 1: Active Tier --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-crown" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Active Plan Tier</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ ucfirst($currentPlan) }} Tier</div>
                    <div class="font-size-xs text-muted">₹{{ number_format($planPrices[$currentPlan] ?? 4999, 0) }}/mo rate</div>
                </div>
            </div>
        </div>

        {{-- Card 2: Validity Countdown --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: {{ $daysLeft <= 15 ? 'rgba(220, 38, 38, 0.1)' : 'rgba(16, 185, 129, 0.1)' }}; color: {{ $daysLeft <= 15 ? '#DC2626' : '#10B981' }};">
                    <i class="icon-calendar52" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">License Validity</div>
                    <div class="font-weight-bold mt-1 {{ $daysLeft <= 15 ? 'text-danger' : 'text-success' }}" style="font-size: 22px;">{{ max(0, $daysLeft) }} Days</div>
                    <div class="font-size-xs text-muted">Exp: {{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M, Y') : 'Indefinite' }}</div>
                </div>
            </div>
        </div>

        {{-- Card 3: Student Seat Utilization --}}
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-users4" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Student Capacity</div>
                    <div class="font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ $enrolledStudents }} / {{ number_format($currentCapacity) }}</div>
                    <div class="font-size-xs text-muted">{{ $utilizationRate }}% Headroom Occupied</div>
                </div>
            </div>
        </div>

        {{-- Card 4: Platform Status --}}
        <div class="col-sm-6 col-xl-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-shield-check" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">SaaS SLA &amp; Uptime</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">99.98% SLA</div>
                    <div class="font-size-xs text-muted">Isolated DB Multi-Tenant</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Plan Selection & Comparison Matrix (Teacher Card) --}}
    <div class="teacher-card mb-4 p-4">
        <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom flex-wrap" style="border-color: #ECE4D8 !important; gap: 8px;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 11px; color: #4E0D1B; letter-spacing: 0.6px;">Tier Architectures</span>
                <h5 class="teacher-card-title font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">
                    <i class="icon-grid6 mr-2 text-warning"></i> Available Subscription Tiers &amp; Scalability
                </h5>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold">Pricing in INR (Excl. Taxes)</span>
        </div>

        <div class="row">
            @php
                $tiers = [
                    'starter' => [
                        'name' => 'Starter',
                        'badge' => 'Early Academy',
                        'color' => '#64748B',
                        'price' => $planPrices['starter'] ?? 2499,
                        'capacity' => $planCaps['starter'] ?? 599,
                        'features' => ['Up to 599 Students', 'Core Academic Portals', 'Daily Attendance & CA', 'Standard SMS/Email Notices', 'Email Support']
                    ],
                    'growth' => [
                        'name' => 'Growth',
                        'badge' => 'Most Popular',
                        'color' => '#10B981',
                        'price' => $planPrices['growth'] ?? 4999,
                        'capacity' => $planCaps['growth'] ?? 999,
                        'features' => ['Up to 999 Students', 'All 8 Enterprise Roles', 'Bursar & Online Fees', 'Automated Admit Cards', 'Parent WhatsApp Integration', 'Priority Desk Support']
                    ],
                    'premium' => [
                        'name' => 'Premium',
                        'badge' => 'High Volume',
                        'color' => '#3B82F6',
                        'price' => $planPrices['premium'] ?? 6699,
                        'capacity' => $planCaps['premium'] ?? 1499,
                        'features' => ['Up to 1,499 Students', 'Advanced Fee Fraud Locks', 'Executive Dossier Export', 'Sub-tenant Isolation', 'Live Attendance Stream', '24/7 Telephone SLA']
                    ],
                    'enterprise' => [
                        'name' => 'Enterprise',
                        'badge' => 'Full Authority',
                        'color' => '#8B5CF6',
                        'price' => $planPrices['enterprise'] ?? 16999,
                        'capacity' => 'Unlimited',
                        'features' => ['Unlimited Students & Staff', 'Custom Domain Branding', 'Direct Database Replica', 'Audit Trail Immutability', 'Dedicated Account Manager', 'Chancellor VIP Hotline']
                    ],
                ];
            @endphp

            @foreach($tiers as $key => $tier)
                @php $isCurrent = ($currentPlan === $key); @endphp
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="teacher-card h-100 p-4 position-relative d-flex flex-column" onclick="openRenewalModal('{{ $key }}', '{{ $tier['name'] }}', {{ $tier['price'] }})" style="cursor: pointer; {{ $isCurrent ? 'border: 2px solid #D5AF62; background: #FFFDF8;' : 'background: #FFFFFF;' }}">
                        @if($isCurrent)
                            <div class="position-absolute" style="top: -10px; right: 18px;">
                                <span class="badge font-weight-bold px-3 py-1 text-dark" style="background: #D5AF62; font-size: 10px; letter-spacing: 0.6px; border-radius: 6px;">
                                    CURRENT ACTIVE
                                </span>
                            </div>
                        @endif

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="color: {{ $tier['color'] }}; background: #FAF6F0; border-radius: 6px;">
                                {{ $tier['badge'] }}
                            </span>
                        </div>

                        <h4 class="font-weight-bold text-dark mb-1" style="font-size: 20px; letter-spacing: -0.4px;">{{ $tier['name'] }}</h4>
                        <div class="d-flex align-items-baseline mb-3">
                            <span class="font-weight-bold text-dark" style="font-size: 26px; letter-spacing: -0.8px;">₹{{ number_format($tier['price'], 0) }}</span>
                            <span class="text-muted font-size-xs ml-1 font-weight-semibold">/ month</span>
                        </div>

                        <div class="mb-3 font-size-xs text-muted font-weight-semibold pb-2" style="border-bottom: 1px solid #ECE4D8;">
                            <i class="icon-users4 mr-1 text-primary"></i> Capacity: <strong class="text-dark">{{ is_numeric($tier['capacity']) ? number_format($tier['capacity']) . ' Students' : $tier['capacity'] }}</strong>
                        </div>

                        <ul class="list-unstyled font-size-xs mb-4 flex-grow-1" style="line-height: 2;">
                            @foreach($tier['features'] as $f)
                                <li class="d-flex align-items-start mb-1 text-muted">
                                    <i class="icon-checkmark-circle text-success mr-2 mt-1" style="font-size: 13px;"></i>
                                    <span>{{ $f }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <button type="button" class="btn btn-block font-size-xs font-weight-bold {{ $isCurrent ? 'btn-navy-teacher' : 'btn-outline-dark' }}" style="border-radius: 10px; padding: 10px;" onclick="event.stopPropagation(); openRenewalModal('{{ $key }}', '{{ $tier['name'] }}', {{ $tier['price'] }})">
                            <i class="{{ $isCurrent ? 'icon-rotate-cw3' : 'icon-arrow-up12' }} mr-1 text-warning"></i>
                            {{ $isCurrent ? 'Renew Current Plan' : 'Upgrade to ' . $tier['name'] }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Historical Invoices & Billing Ledger Card --}}
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap" style="gap: 12px; border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Subscription Billing Ledger &amp; Invoices
                </h5>
            </div>
            
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <div class="position-relative" style="min-width: 220px;">
                    <i class="icon-search4 position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #8C7863; font-size: 12px;"></i>
                    <input type="text" id="ledgerSearchInput" onkeyup="instantSearchInvoices()" placeholder="Search invoice #..." class="form-control" style="padding-left: 32px; font-size: 12.5px; height: 36px; border-radius: 10px; border: 1.5px solid #ECE4D8; background: #FFFFFF;">
                </div>
                <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-bold">{{ count($invoices) }} Invoices Recorded</span>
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
                            <td style="padding: 14px 18px; font-size: 12px; color: #64748B;">
                                {{ $inv->billing_period_start ? $inv->billing_period_start->format('d M Y') : '—' }} &rarr;
                                {{ $inv->billing_period_end ? $inv->billing_period_end->format('d M Y') : '—' }}
                            </td>
                            <td style="padding: 14px 18px; font-weight: 800; color: #10223D; font-size: 14px;">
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
                            <td style="padding: 14px 18px; font-size: 12px; color: #8C7863;">
                                {{ $inv->paid_at ? $inv->paid_at->format('d M Y, h:i A') : '—' }}
                            </td>
                            <td style="padding: 14px 18px; text-align: right;">
                                <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 6px; font-size: 11.5px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;" onclick="viewInvoiceReceipt('{{ $inv->invoice_number }}', '{{ ucfirst($inv->plan) }}', '{{ number_format($inv->amount, 2) }}', '{{ $inv->payment_method }}', '{{ $inv->paid_at ? $inv->paid_at->format('d M Y') : '' }}', '{{ $inv->transaction_ref }}')">
                                    <i class="icon-file-text2 mr-1 text-warning"></i> Receipt
                                </button>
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

                    {{-- Plan Tier --}}
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Select Plan Tier</label>
                        <select name="plan" id="modalPlanSelect" class="form-control" required onchange="calculateRenewalTotal()" style="border-radius: 10px; border: 1.5px solid #ECE4D8; height: 42px; font-size: 13.5px; color: #10223D;">
                            @foreach($planPrices as $pkey => $pval)
                                <option value="{{ $pkey }}" data-price="{{ $pval }}" {{ $currentPlan === $pkey ? 'selected' : '' }}>
                                    {{ ucfirst($pkey) }} Tier — ₹{{ number_format($pval, 0) }}/mo (Cap: {{ is_numeric($planCaps[$pkey] ?? null) ? number_format($planCaps[$pkey]) : 'Unlimited' }} Students)
                                </option>
                            @endforeach
                        </select>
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
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Payment Method</label>
                        <select name="payment_method" class="form-control" required style="border-radius: 10px; border: 1.5px solid #ECE4D8; height: 42px; font-size: 13.5px; color: #10223D;">
                            <option value="upi">Instant UPI (GPay / PhonePe / Paytm)</option>
                            <option value="card">Corporate Credit / Debit Card</option>
                            <option value="netbanking">Net Banking (NEFT / RTGS / IMPS)</option>
                            <option value="bank_transfer">Direct Institutional Wire Transfer</option>
                        </select>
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
                        <span>Immediate license extension upon confirmation &bull; Verified invoice logged in Platform Ledger.</span>
                    </div>
                </div>

                <div class="modal-footer p-3 border-top d-flex justify-content-between" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2" style="border-radius: 8px;">
                        <i class="icon-lock2 mr-2 text-warning"></i> Confirm &amp; Process Renewal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Receipt View Modal --}}
<div class="modal fade" id="receiptModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 18px; overflow: hidden; background: #FFFFFF; border: 1.5px solid #ECE4D8;">
            <div class="modal-body p-4 text-center">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px; background: #E8F5E9; color: #2E7D32;">
                    <i class="icon-checkmark4" style="font-size: 26px;"></i>
                </div>
                <h4 class="font-weight-bold text-dark mb-1" style="font-size: 20px; letter-spacing: -0.4px;">Payment Receipt</h4>
                <p class="text-muted font-size-xs mb-3">Official Lumora SaaS Platform License Voucher</p>

                <div class="p-3 text-left mb-3 font-size-sm rounded" style="background: #FAF6F0; border: 1.5px solid #ECE4D8; border-radius: 12px;">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Invoice No:</span>
                        <strong class="text-dark font-mono" id="rcptInv"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Plan Tier:</span>
                        <strong class="text-dark" id="rcptPlan"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Amount Paid:</span>
                        <strong class="text-success font-weight-bold" id="rcptAmt"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payment Mode:</span>
                        <span class="text-uppercase text-dark font-weight-semibold" id="rcptMode"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Transaction Ref:</span>
                        <span class="font-mono text-dark" id="rcptRef"></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Date:</span>
                        <span class="text-dark font-weight-semibold" id="rcptDate"></span>
                    </div>
                </div>

                <div class="d-flex justify-content-center" style="gap: 10px;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 font-size-xs" style="border-radius: 8px;" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print Receipt
                    </button>
                    <button type="button" class="btn btn-navy-teacher font-weight-bold px-4 py-2 font-size-xs" style="border-radius: 8px;" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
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
        select.value = planKey;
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
