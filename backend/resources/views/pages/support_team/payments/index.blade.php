@extends('layouts.master')
@section('page_title', 'Fee Structures & Schedules — Session ' . ($year ?? ''))

@section('content')

<style>
:root {
    --lumora-navy: #10223D;
    --lumora-burgundy: #4E0D1B;
    --lumora-gold: #D5AF62;
    --lumora-border: #E2E8F0;
    --lumora-muted: #64748B;
    --emerald-600: #059669;
    --emerald-50: #ECFDF5;
    --rose-600: #E11D48;
    --rose-50: #FFF1F2;
    --amber-600: #D97706;
    --amber-50: #FFFBEB;
    --indigo-600: #4F46E5;
    --indigo-50: #EEF2FF;
    --teal-700: #0F766E;
    --teal-50: #F0FDFA;
}

.fee-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-border);
    box-shadow: 0 1px 3px rgba(16, 34, 61, 0.04);
}

.metric-tile {
    background: #FFFFFF;
    border-radius: 12px;
    border: 1px solid var(--lumora-border);
    padding: 16px 18px;
    transition: all 0.2s ease;
}
.metric-tile:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.05);
}

.filter-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 16px;
    border-radius: 9999px;
    font-size: 13px;
    font-weight: 600;
    color: var(--lumora-muted);
    background: #FFFFFF;
    border: 1px solid var(--lumora-border);
    text-decoration: none !important;
    margin-right: 6px;
    margin-bottom: 6px;
    transition: all 0.15s ease;
    cursor: pointer;
}
.filter-pill:hover {
    background: #F1F5F9;
    color: var(--lumora-navy);
}
.filter-pill.active {
    background: var(--lumora-navy) !important;
    border-color: var(--lumora-navy) !important;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(16, 34, 61, 0.2);
}

.table-fee th {
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--lumora-muted);
    background: #F8FAFC;
    border-top: none;
    border-bottom: 1px solid var(--lumora-border);
    padding: 12px 16px;
}
.table-fee td {
    padding: 12px 16px;
    vertical-align: middle;
    border-top: 1px solid var(--lumora-border);
    font-size: 13.5px;
}
</style>

{{-- TOP HEADER BAR --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="fee-card p-4 d-flex justify-content-between align-items-center flex-wrap" style="background: #10223D; color: #FFFFFF;">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <span class="badge px-2 py-0 mr-2" style="background: rgba(213, 175, 98, 0.25); color: #F5E6C8; font-weight: 700; font-size: 11px;">
                        FINANCIAL CONFIGURATION
                    </span>
                    <span class="text-white-50 small">Academic Session: <strong>{{ $year }}</strong></span>
                </div>
                <h3 class="font-weight-bold text-white mb-0">Fee Structures & Heads</h3>
                <div class="text-white-50 small mt-1">
                    Define tuition schedules, lab & technology fees, examination charges, and academic dues.
                </div>
            </div>

            <div class="mt-3 mt-lg-0 d-flex flex-wrap gap-2">
                <a href="{{ route('payments.create') }}" class="btn font-weight-semibold mr-2" style="background: var(--lumora-burgundy); color: #FFFFFF; border: none; border-radius: 8px;">
                    <i class="icon-plus-circle2 mr-1"></i> Create Fee Schedule
                </a>
                <a href="{{ route('payments.manage') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-receipt mr-1"></i> Student Invoices
                </a>
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-light font-weight-semibold" style="border-radius: 8px;">
                    <i class="icon-meter2 mr-1"></i> Accountant Desk
                </a>
            </div>
        </div>
    </div>
</div>

@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #ECFDF5; border-color: #10B981; color: #065F46; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i></span> {{ session('flash_success') }}
    </div>
@endif

@if(session('flash_danger'))
    <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FEF2F2; border-color: #EF4444; color: #991B1B; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-cross2 mr-1"></i></span> {{ session('flash_danger') }}
    </div>
@endif

{{-- 4 TOP METRIC CARDS --}}
<div class="row mb-3">
    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Fee Schedules</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                {{ $total_schedules ?? $payments->count() }}
            </h3>
            <small class="text-muted"><i class="icon-calendar mr-1"></i> Configured structures</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Total Scheduled Value</span>
            <h3 class="font-weight-bold mb-0 mt-1 text-success">
                ${{ number_format($total_budgeted ?? $payments->sum('amount'), 2) }}
            </h3>
            <small class="text-success"><i class="icon-cash3 mr-1"></i> Per enrolled student</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Active Categories</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--indigo-600);">
                {{ $distinct_heads ?? $payments->pluck('fee_head')->unique()->count() }}
            </h3>
            <small class="text-muted"><i class="icon-price-tag mr-1"></i> Fee categories</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Session Year</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                {{ $year }}
            </h3>
            <small class="text-muted"><i class="icon-history mr-1"></i> Active billing year</small>
        </div>
    </div>
</div>

{{-- SESSION SELECTOR & CLASS FILTER BAR --}}
<div class="fee-card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center flex-wrap">
            <span class="text-muted small font-weight-bold text-uppercase mr-3">Filter by Class:</span>
            <span class="filter-pill active" data-class="all">All Classes ({{ $payments->count() }})</span>
            @foreach($my_classes as $mc)
                <span class="filter-pill" data-class="{{ $mc->id }}">{{ $mc->name }}</span>
            @endforeach
        </div>

        <form method="post" action="{{ route('payments.select_year') }}" class="d-flex align-items-center">
            @csrf
            <span class="text-muted small mr-2">Session:</span>
            <select name="year" class="form-control form-control-sm" style="width: 140px; border-radius: 6px;" onchange="this.form.submit()">
                @forelse($years as $yr)
                    <option {{ ($selected && $year == $yr->year) ? 'selected' : '' }} value="{{ $yr->year }}">{{ $yr->year }}</option>
                @empty
                    <option value="{{ $year }}" selected>{{ $year }}</option>
                @endforelse
            </select>
        </form>
    </div>
</div>

{{-- FEE SCHEDULES TABLE --}}
<div class="fee-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light" style="border-radius: 14px 14px 0 0;">
        <div class="d-flex align-items-center">
            <i class="icon-coins mr-2 text-primary"></i>
            <h6 class="font-weight-bold text-dark mb-0">Active Fee Schedules for {{ $year }}</h6>
        </div>

        <div class="input-group input-group-sm" style="width: 250px;">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0"><i class="icon-search4 text-muted"></i></span>
            </div>
            <input type="text" id="feeSearchInput" class="form-control border-left-0" placeholder="Search fee title, head...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-fee mb-0" id="feeTable">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Fee Title & Category</th>
                    <th>Class Target</th>
                    <th>Reference</th>
                    <th class="text-right">Amount ($)</th>
                    <th>Due Date & Penalty</th>
                    <th>Description</th>
                    <th class="text-right" style="width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                @php
                    $head = $p->fee_head ?: 'tuition';
                @endphp
                <tr class="fee-row" data-class-id="{{ $p->my_class_id ?: 'all' }}">
                    <td class="text-muted font-weight-semibold">{{ $loop->iteration }}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            @if(in_array($head, ['tuition', 'admission']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(16, 34, 61, 0.08); color: #10223D; font-weight: 700;">
                                    {{ strtoupper($head) }}
                                </span>
                            @elseif(in_array($head, ['laboratory', 'technology', 'library']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(79, 70, 229, 0.1); color: #4F46E5; font-weight: 700;">
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(15, 118, 110, 0.1); color: #0F766E; font-weight: 700;">
                                    {{ strtoupper($head) }}
                                </span>
                            @elseif(in_array($head, ['examination']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(217, 119, 6, 0.1); color: #D97706; font-weight: 700;">
                                    EXAM
                                </span>
                            @else
                                <span class="badge px-2 py-1 mr-2 font-size-xs badge-light border text-muted">
                                    {{ strtoupper($head) }}
                                </span>
                            @endif
                            <div>
                                <div class="font-weight-bold text-dark fee-title">{{ $p->title }}</div>
                                <div class="text-muted font-size-xs">Session {{ $p->year }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($p->my_class)
                            <span class="badge badge-light border font-weight-semibold text-dark">{{ $p->my_class->name }}</span>
                        @else
                            <span class="badge badge-primary px-2 py-0 font-size-xs" style="background: var(--lumora-navy);">All Classes</span>
                        @endif
                    </td>
                    <td>
                        <code class="font-size-xs px-2 py-1 rounded" style="background: #F1F5F9; color: var(--lumora-navy);">
                            {{ $p->ref_no }}
                        </code>
                    </td>
                    <td class="text-right font-weight-bold text-success font-size-sm">
                        ${{ number_format($p->amount, 2) }}
                    </td>
                    <td>
                        @if($p->due_date)
                            <div class="font-size-xs font-weight-semibold text-dark"><i class="icon-calendar2 mr-1 text-muted"></i>{{ \Carbon\Carbon::parse($p->due_date)->format('d M, Y') }}</div>
                        @else
                            <span class="text-muted font-size-xs">No Due Date</span>
                        @endif
                        @if($p->late_fee > 0)
                            <div class="font-size-xs text-danger font-weight-bold">+${{ number_format($p->late_fee, 2) }} late fee</div>
                        @endif
                    </td>
                    <td>
                        <div class="font-size-xs text-muted" style="max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $p->description }}">
                            {{ $p->description ?: '—' }}
                        </div>
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <a href="{{ route('payments.edit', $p->id) }}" class="btn btn-sm btn-light border px-2 py-1 font-size-xs mr-1" title="Edit Schedule">
                            <i class="icon-pencil"></i>
                        </a>
                        <form action="{{ route('payments.destroy', $p->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete fee schedule {{ $p->title }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1 font-size-xs" title="Delete">
                                <i class="icon-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="icon-coins icon-2x text-muted mb-2 d-block"></i>
                        No fee structures defined for this session yet.
                        <div class="mt-2">
                            <a href="{{ route('payments.create') }}" class="btn btn-sm btn-primary" style="background: var(--lumora-burgundy); border: none;">
                                Create First Fee Schedule
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Class Filter Pills
    const pills = document.querySelectorAll('.filter-pill');
    const rows = document.querySelectorAll('#feeTable tbody tr.fee-row');

    pills.forEach(function(pill) {
        pill.addEventListener('click', function() {
            pills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            const targetClass = this.getAttribute('data-class');

            rows.forEach(function(row) {
                const rowClass = row.getAttribute('data-class-id');
                if (targetClass === 'all' || rowClass === targetClass || rowClass === 'all') {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });

    // Search filter
    const searchInput = document.getElementById('feeSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            rows.forEach(function(row) {
                const title = row.querySelector('.fee-title').textContent.toLowerCase();
                if (title.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>

@endsection
