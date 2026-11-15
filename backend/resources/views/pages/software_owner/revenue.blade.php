@extends('layouts.master')
@section('page_title', 'Revenue Analytics')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Revenue Analytics
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Platform Financial Telemetry &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Fiscal Cycle {{ $year }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="GET" class="d-flex align-items-center" style="margin: 0;">
                <select name="year" onchange="this.form.submit()" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 600;">
                    @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ $year==$y?'selected':'' }}>Year {{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-stats-growth2 mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Consolidated Platform Revenue Velocity</div>
                    <div class="font-size-xs text-muted">Audited financial collections, billing settlements, overdue balances, and subscription tier contribution across all academies for fiscal year {{ $year }}.</div>
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('software_owner.offline_commissions') }}" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; background: #FFFFFF; border-color: #ECE4D8;">
                    <i class="icon-coins mr-1 text-warning"></i> 1% Offline Fees &rarr;
                </a>
                <a href="{{ route('software_owner.subscriptions') }}" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px;">
                    <i class="icon-file-text2 mr-1 text-warning"></i> View Invoices &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Select any fiscal cycle in the top-right dropdown</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click any metric card below to view matching invoices</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Inspect monthly velocity and subscription tier contributions</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Revenue Guide
            </span>
        </div>
    </div>

    <!-- TOP KPI STAT CARDS (4 Aligned Columns matching Teacher Portal) -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('software_owner.subscriptions', ['status' => 'paid']) }}" class="text-decoration-none" style="display: block; color: inherit;">
                <div class="teacher-card p-3 h-100 d-flex align-items-center" style="transition: transform 0.18s ease, box-shadow 0.18s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(16,34,61,0.08)';" onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-stats-growth2" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Total Revenue {{ $year }}</div>
                        <div class="text-success font-weight-bold mt-1" style="font-size: 22px;">₹{{ number_format($totalYearRevenue,0) }}</div>
                        <div class="font-size-xs text-muted">Paid Collections &bull; <span class="text-primary font-weight-semibold">View &rarr;</span></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('software_owner.subscriptions', ['status' => 'unpaid']) }}" class="text-decoration-none" style="display: block; color: inherit;">
                <div class="teacher-card p-3 h-100 d-flex align-items-center" style="transition: transform 0.18s ease, box-shadow 0.18s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(16,34,61,0.08)';" onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                        <i class="icon-hour-glass" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Pending Invoices</div>
                        <div class="font-weight-bold mt-1" style="color: #B45309; font-size: 22px;">₹{{ number_format($totalPendingAmount,0) }}</div>
                        <div class="font-size-xs text-muted">Awaiting Settlement &bull; <span class="text-primary font-weight-semibold">View &rarr;</span></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('software_owner.subscriptions', ['status' => 'overdue']) }}" class="text-decoration-none" style="display: block; color: inherit;">
                <div class="teacher-card p-3 h-100 d-flex align-items-center" style="transition: transform 0.18s ease, box-shadow 0.18s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(16,34,61,0.08)';" onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(220, 38, 38, 0.1); color: #DC2626;">
                        <i class="icon-warning2" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Overdue Amount</div>
                        <div class="font-weight-bold mt-1" style="color: #DC2626; font-size: 22px;">₹{{ number_format($totalOverdueAmount,0) }}</div>
                        <div class="font-size-xs text-muted">Requires Follow-up &bull; <span class="text-danger font-weight-semibold">Review &rarr;</span></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('software_owner.subscriptions') }}" class="text-decoration-none" style="display: block; color: inherit;">
                <div class="teacher-card p-3 h-100 d-flex align-items-center" style="transition: transform 0.18s ease, box-shadow 0.18s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(16,34,61,0.08)';" onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-calendar3" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Peak Revenue Month</div>
                        <div class="text-dark font-weight-bold mt-1" style="font-size: 22px; color: #10223D;">{{ collect($monthlyData)->sortByDesc("revenue")->first()["month"] ?? "N/A" }}</div>
                        <div class="font-size-xs text-muted">Highest Intake Cycle &bull; <span class="text-primary font-weight-semibold">Inspect &rarr;</span></div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Charts Row (Teacher Cards) -->
    <div class="row mb-4">
        {{-- MONTHLY BAR CHART --}}
        <div class="col-lg-8 mb-3">
            <div class="teacher-card p-0 h-100 overflow-hidden">
                <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                    <div class="d-flex align-items-center">
                        <i class="icon-stats-bars mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                            Monthly Revenue Velocity &bull; {{ $year }}
                        </h5>
                    </div>
                    <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">12-Month Cadence</span>
                </div>
                <div class="p-4" style="min-height: 240px;">
                    <canvas id="monthlyChart" height="110"></canvas>
                </div>
            </div>
        </div>

        {{-- REVENUE BY PLAN --}}
        <div class="col-lg-4 mb-3">
            <div class="teacher-card p-0 h-100 overflow-hidden">
                <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                    <div class="d-flex align-items-center">
                        <i class="icon-pie5 mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                            Revenue by Plan Tier
                        </h5>
                    </div>
                </div>
                <div class="p-4">
                    @php
                    $planColors2 = ['starter'=>'#D5AF62','growth'=>'#10B981','premium'=>'#762E42','mega'=>'#4E0D1B','ultimate'=>'#10223D','enterprise'=>'#B45309'];
                    @endphp
                    @foreach($revenueByPlan as $rp)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span style="font-size: 13px; font-weight: 700; color: #10223D; text-transform: capitalize;">{{ $rp->plan }}</span>
                            <span style="font-size: 13.5px; font-weight: 800; color: #10223D;">₹{{ number_format($rp->total,0) }}</span>
                        </div>
                        <div style="width: 100%; height: 8px; background: #F1F5F9; border-radius: 6px; overflow: hidden;">
                            <div style="width: {{ $totalYearRevenue > 0 ? round(($rp->total/$totalYearRevenue)*100) : 0 }}%; height: 100%; background: {{ $planColors2[$rp->plan] ?? '#D5AF62' }}; border-radius: 6px;"></div>
                        </div>
                        <div style="font-size: 11px; color: #8C7863; margin-top: 3px;">{{ $rp->invoices }} paid invoice{{ $rp->invoices != 1 ? 's' : '' }}</div>
                    </div>
                    @endforeach
                    @if($revenueByPlan->isEmpty())
                    <div class="text-center py-4" style="color: #8C7863; font-size: 13px;">No paid invoices recorded for {{ $year }}</div>
                    @endif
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
    const labels = @json(array_column($monthlyData, 'month'));
    const data   = @json(array_column($monthlyData, 'revenue'));

    const ctx = document.getElementById('monthlyChart');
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
                    if (!chartArea) return 'rgba(213, 175, 98, 0.8)';
                    const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(213, 175, 98, 0.95)');
                    gradient.addColorStop(1, 'rgba(78, 13, 27, 0.5)');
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
                x: { grid: { display: false }, ticks: { font: { size: 10.5, family: 'Outfit, Inter' }, color: '#8C7863' } },
                y: {
                    grid: { color: '#ECE4D8' },
                    ticks: {
                        font: { size: 10.5, family: 'Outfit, Inter' }, color: '#8C7863',
                        callback: v => '₹' + (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)
                    }
                }
            }
        }
    });
})();
</script>
@endsection
