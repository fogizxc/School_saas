@extends('layouts.master')
@section('page_title', 'School Subscription & Billing')

@section('content')
<style>
    :root {
        --lumora-navy: #14243A;
        --lumora-cream: #F5F0E6;
        --lumora-burgundy: #762E42;
        --lumora-grey: #D8DCE2;
        --lumora-champagne: #C5A880;
    }

    .lumora-header-card {
        background: linear-gradient(135deg, var(--lumora-navy) 0%, #1e3654 100%);
        color: #ffffff;
        border-radius: 12px;
        border: none;
        box-shadow: 0 8px 24px rgba(20, 36, 58, 0.12);
    }

    .lumora-badge-active {
        background-color: #2e7d32;
        color: #ffffff;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 20px;
    }

    .lumora-badge-trial {
        background-color: #f57c00;
        color: #ffffff;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 20px;
    }

    .lumora-badge-expired {
        background-color: var(--lumora-burgundy);
        color: #ffffff;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 20px;
    }

    .lumora-stat-box {
        background: #ffffff;
        border: 1px solid var(--lumora-grey);
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .lumora-stat-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
    }

    .plan-card {
        border-radius: 12px;
        border: 2px solid var(--lumora-grey);
        background: #ffffff;
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
        position: relative;
        overflow: hidden;
    }

    .plan-card:hover {
        border-color: var(--lumora-navy);
        box-shadow: 0 12px 28px rgba(20, 36, 58, 0.12);
        transform: translateY(-4px);
    }

    .plan-card.current-plan {
        border-color: var(--lumora-burgundy);
        box-shadow: 0 8px 24px rgba(118, 46, 66, 0.15);
    }

    .plan-card.popular {
        border-color: var(--lumora-champagne);
    }

    .popular-ribbon {
        position: absolute;
        top: 14px;
        right: -32px;
        background: var(--lumora-champagne);
        color: var(--lumora-navy);
        font-size: 11px;
        font-weight: 700;
        padding: 4px 35px;
        transform: rotate(45deg);
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    .plan-header {
        padding: 24px;
        text-align: center;
        border-bottom: 1px solid #f0f0f0;
    }

    .plan-price {
        font-size: 32px;
        font-weight: 800;
        color: var(--lumora-navy);
        margin: 12px 0 4px;
    }

    .plan-features {
        padding: 24px;
        list-style: none;
        margin: 0;
    }

    .plan-features li {
        padding: 8px 0;
        font-size: 13.5px;
        color: #4a5568;
        display: flex;
        align-items: center;
    }

    .plan-features li i {
        color: #2e7d32;
        margin-right: 10px;
        font-size: 16px;
    }

    .btn-lumora-primary {
        background-color: var(--lumora-navy);
        color: #ffffff;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 10px 20px;
        transition: background-color 0.2s;
    }

    .btn-lumora-primary:hover {
        background-color: #0d1927;
        color: #ffffff;
    }

    .btn-lumora-burgundy {
        background-color: var(--lumora-burgundy);
        color: #ffffff;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 10px 20px;
        transition: background-color 0.2s;
    }

    .btn-lumora-burgundy:hover {
        background-color: #5b2232;
        color: #ffffff;
    }
</style>

<div class="card lumora-header-card p-4 mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <div class="d-flex align-items-center mb-2">
                <h2 class="font-weight-bold mb-0 mr-3" style="color: #ffffff;">{{ $school->name }}</h2>
                @if($isActive)
                    <span class="lumora-badge-active"><i class="icon-checkmark-circle mr-1"></i> Subscription Active</span>
                @else
                    <span class="lumora-badge-expired"><i class="icon-blocked mr-1"></i> Subscription Expired</span>
                @endif
            </div>
            <p class="mb-0 text-white-50" style="font-size: 14.5px;">
                School Code: <strong>{{ $school->code ?? 'N/A' }}</strong> &nbsp;|&nbsp;
                Current Academic Session: <strong>{{ $school->current_session }}</strong> &nbsp;|&nbsp;
                Billing Administrator: <strong>{{ Auth::user()->name }} (School Admin)</strong>
            </p>
        </div>
        <div class="col-md-4 text-md-right mt-3 mt-md-0">
            <div class="d-inline-block text-center p-3 rounded" style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15);">
                <div class="text-uppercase" style="font-size: 11px; letter-spacing: 1px; color: var(--lumora-champagne);">Active Plan</div>
                <div class="font-weight-bold" style="font-size: 22px;">{{ $school->plan_name }}</div>
                <div class="text-white-50" style="font-size: 12px;">
                    @if($daysRemaining > 0)
                        {{ $daysRemaining }} days remaining
                    @else
                        Expired
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Metric Counters --}}
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="lumora-stat-box">
            <div class="text-muted text-uppercase font-size-xs font-weight-semibold">Enrolled Students</div>
            <div class="font-weight-bold text-dark mt-1" style="font-size: 26px;">{{ $studentCount }}</div>
            <span class="badge badge-light mt-1">Platform Synced</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="lumora-stat-box">
            <div class="text-muted text-uppercase font-size-xs font-weight-semibold">Active Classes</div>
            <div class="font-weight-bold text-dark mt-1" style="font-size: 26px;">{{ $school->my_classes()->count() }}</div>
            <span class="badge badge-light mt-1">Academic Units</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="lumora-stat-box">
            <div class="text-muted text-uppercase font-size-xs font-weight-semibold">Plan Renewal Date</div>
            <div class="font-weight-bold text-dark mt-1" style="font-size: 18px; margin-top: 6px !important;">
                {{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M, Y') : 'Indefinite' }}
            </div>
            <span class="badge badge-info mt-1">Auto-Renewal Eligible</span>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="lumora-stat-box">
            <div class="text-muted text-uppercase font-size-xs font-weight-semibold">Payment Gateway</div>
            <div class="font-weight-bold text-success mt-1" style="font-size: 18px; margin-top: 6px !important;">Razorpay / Cashfree</div>
            <span class="badge badge-success mt-1">Webhook Verified</span>
        </div>
    </div>
</div>

{{-- Plans Catalog --}}
<div class="card border-0 shadow-sm p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h4 class="font-weight-bold mb-1" style="color: var(--lumora-navy);">Choose or Upgrade Your Subscription Plan</h4>
            <p class="text-muted mb-0">Select the plan tailored for your school's student strength and operational requirements.</p>
        </div>
        <div class="mt-3 mt-md-0">
            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                <label class="btn btn-outline-secondary active" id="btn-monthly">
                    <input type="radio" name="cycle_toggle" checked> Monthly Billing
                </label>
                <label class="btn btn-outline-secondary" id="btn-annual">
                    <input type="radio" name="cycle_toggle"> Annual Billing <span class="badge badge-success ml-1">2 Months Free</span>
                </label>
            </div>
        </div>
    </div>

    <div class="row">
        @foreach($plans as $key => $plan)
            @php
                $isCurrent = (strtolower($school->subscription_plan) === $key);
            @endphp
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card plan-card h-100 {{ $isCurrent ? 'current-plan' : '' }} {{ $plan['popular'] ? 'popular' : '' }}">
                    @if($plan['popular'])
                        <div class="popular-ribbon">Most Popular</div>
                    @endif

                    <div class="plan-header">
                        <h5 class="font-weight-bold mb-1" style="color: var(--lumora-navy);">{{ $plan['name'] }}</h5>
                        <p class="text-muted font-size-sm mb-2">{{ $plan['student_limit'] }}</p>
                        <div class="plan-price price-monthly">
                            ₹{{ number_format($plan['price_monthly']) }}<span class="font-size-sm text-muted font-weight-normal">/mo</span>
                        </div>
                        <div class="plan-price price-annual" style="display: none;">
                            ₹{{ number_format($plan['price_annual']) }}<span class="font-size-sm text-muted font-weight-normal">/yr</span>
                        </div>
                    </div>

                    <ul class="plan-features flex-grow-1">
                        @foreach($plan['features'] as $feature)
                            <li><i class="icon-checkmark3"></i> <span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>

                    <div class="p-3 text-center border-top">
                        @if($isCurrent)
                            <button type="button" class="btn btn-block btn-lumora-burgundy" data-toggle="modal" data-target="#renewModal" data-plan="{{ $key }}">
                                <i class="icon-sync mr-1"></i> Renew Active Plan
                            </button>
                        @else
                            <button type="button" class="btn btn-block btn-lumora-primary" data-toggle="modal" data-target="#upgradeModal" data-plan="{{ $key }}" data-planname="{{ $plan['name'] }}">
                                Switch to {{ $plan['name'] }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Renew Modal --}}
<div class="modal fade" id="renewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-dark text-white" style="background: var(--lumora-navy) !important;">
                <h5 class="modal-title font-weight-bold"><i class="icon-sync mr-2"></i> Renew School Subscription</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.subscription.update') }}" method="POST">
                @csrf
                <input type="hidden" name="plan" value="{{ $school->subscription_plan }}">
                <div class="modal-body p-4">
                    <p>You are renewing the <strong>{{ $school->plan_name }} Plan</strong> for <strong>{{ $school->name }}</strong>.</p>
                    
                    <div class="form-group">
                        <label class="font-weight-semibold">Select Billing Cycle:</label>
                        <select name="billing_cycle" class="form-control form-control-lg">
                            <option value="annual">1 Year (Annual - Best Value with 2 Months Free)</option>
                            <option value="monthly">1 Month</option>
                        </select>
                    </div>

                    <div class="p-3 rounded my-3" style="background: #F5F0E6; color: var(--lumora-navy); font-size: 13.5px;">
                        <i class="icon-shield-check mr-1" style="color: var(--lumora-burgundy);"></i>
                        In production, this transaction routes through your configured school gateway (Razorpay / Cashfree) with verifiable settlement receipts.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lumora-burgundy font-weight-bold px-4">
                        <i class="icon-credit-card mr-1"></i> Confirm & Process Renewal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Upgrade Modal --}}
<div class="modal fade" id="upgradeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-dark text-white" style="background: var(--lumora-navy) !important;">
                <h5 class="modal-title font-weight-bold"><i class="icon-rocket mr-2"></i> Upgrade / Change Subscription Plan</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.subscription.update') }}" method="POST">
                @csrf
                <input type="hidden" name="plan" id="upgrade-plan-input" value="">
                <div class="modal-body p-4">
                    <p>Upgrade <strong>{{ $school->name }}</strong> to the <strong id="upgrade-plan-title"></strong>?</p>

                    <div class="form-group">
                        <label class="font-weight-semibold">Select Billing Cycle:</label>
                        <select name="billing_cycle" class="form-control form-control-lg">
                            <option value="annual">1 Year (Annual - 2 Months Free)</option>
                            <option value="monthly">1 Month</option>
                        </select>
                    </div>

                    <div class="p-3 rounded my-3" style="background: #F5F0E6; color: var(--lumora-navy); font-size: 13.5px;">
                        <i class="icon-info22 mr-1" style="color: var(--lumora-navy);"></i>
                        Plan upgrades take effect immediately upon confirmation.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-lumora-primary font-weight-bold px-4">
                        <i class="icon-check mr-1"></i> Confirm Plan Selection
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnMonthly = document.getElementById('btn-monthly');
        const btnAnnual = document.getElementById('btn-annual');
        const monthlyPrices = document.querySelectorAll('.price-monthly');
        const annualPrices = document.querySelectorAll('.price-annual');

        btnMonthly.addEventListener('click', function () {
            monthlyPrices.forEach(el => el.style.display = 'block');
            annualPrices.forEach(el => el.style.display = 'none');
        });

        btnAnnual.addEventListener('click', function () {
            monthlyPrices.forEach(el => el.style.display = 'none');
            annualPrices.forEach(el => el.style.display = 'block');
        });

        // Upgrade modal handler
        $('#upgradeModal').on('show.bs.modal', function (event) {
            const button = $(event.relatedTarget);
            const plan = button.data('plan');
            const planName = button.data('planname');
            $('#upgrade-plan-input').val(plan);
            $('#upgrade-plan-title').text(planName + ' Plan');
        });
    });
</script>
@endsection
