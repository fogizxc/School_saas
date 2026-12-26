@extends('layouts.master')
@section('page_title', 'Financial Audit Trail & Compliance Ledger')
@section('content')

<style>
:root {
    --lumora-navy: #10223D;
    --lumora-burgundy: #4E0D1B;
    --lumora-burgundy-light: rgba(78, 13, 27, 0.08);
    --lumora-gold: #D5AF62;
    --lumora-gold-light: rgba(213, 175, 98, 0.15);
    --lumora-surface: #FFFFFF;
    --lumora-bg-muted: #F8FAFC;
    --lumora-border: #E2E8F0;
    --lumora-text: #1E293B;
    --lumora-muted: #64748B;
    --emerald-600: #059669;
    --emerald-50: #ECFDF5;
    --rose-600: #E11D48;
    --rose-50: #FFF1F2;
    --amber-600: #D97706;
    --amber-50: #FFFBEB;
    --slate-700: #334155;
    --slate-100: #F1F5F9;
}

body {
    background-color: #F8FAFC;
    color: var(--lumora-text);
}

.audit-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-border);
    box-shadow: 0 1px 3px rgba(16, 34, 61, 0.04), 0 4px 12px rgba(16, 34, 61, 0.02);
    transition: all 0.2s ease;
}

.metric-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-border);
    padding: 1.25rem;
    position: relative;
    overflow: hidden;
}
.metric-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--metric-accent, var(--lumora-navy));
}
.metric-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

.filter-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.45rem 1rem;
    border-radius: 9999px;
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--lumora-muted);
    background: #FFFFFF;
    border: 1px solid var(--lumora-border);
    text-decoration: none !important;
    transition: all 0.15s ease;
    margin-right: 0.5rem;
    margin-bottom: 0.5rem;
}
.filter-pill:hover {
    color: var(--lumora-navy);
    border-color: #CBD5E1;
    background: #F1F5F9;
}
.filter-pill.active {
    color: #FFFFFF;
    background: var(--lumora-navy);
    border-color: var(--lumora-navy);
    box-shadow: 0 2px 6px rgba(16, 34, 61, 0.2);
}

.badge-audit {
    font-size: 0.725rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    padding: 0.35rem 0.65rem;
    border-radius: 6px;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
}

.avatar-sm {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.75rem;
    color: #FFFFFF;
    background: var(--lumora-navy);
}

.table-audit th {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--lumora-muted);
    background: #F8FAFC;
    border-top: none;
    border-bottom: 1px solid var(--lumora-border);
    padding: 0.9rem 1rem;
}
.table-audit td {
    padding: 1rem;
    vertical-align: middle;
    border-top: 1px solid var(--lumora-border);
    font-size: 0.875rem;
}
.table-audit tr:hover td {
    background-color: #F8FAFC;
}

.btn-lumora-primary {
    background: var(--lumora-burgundy);
    color: #FFFFFF;
    border: 1px solid var(--lumora-burgundy);
    font-weight: 600;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    transition: all 0.2s ease;
}
.btn-lumora-primary:hover {
    background: #3B0914;
    color: #FFFFFF;
}

@media print {
    .no-print, .sidebar, .navbar, .page-header, .breadcrumb-line {
        display: none !important;
    }
    body, .content-wrapper, .content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .audit-card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

{{-- TOP HEADER HERO --}}
<div class="row mb-3 no-print">
    <div class="col-12">
        <div class="audit-card p-4 d-flex justify-content-between align-items-center flex-wrap" style="background: #10223D; color: #FFFFFF; border: none;">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <span class="badge px-2 py-1 mr-2" style="background: rgba(213, 175, 98, 0.25); color: #F5E6C8; font-weight: 700; font-size: 0.75rem;">
                        <i class="icon-shield-check mr-1"></i> COMPLIANCE & GOVERNANCE
                    </span>
                    <span class="text-white-50 small">Immutable Ledger • 100% Traceable</span>
                </div>
                <h3 class="font-weight-bold text-white mb-1">Financial Audit Trail</h3>
                <p class="text-white-50 mb-0 small" style="max-width: 620px;">
                    Permanent, tamper-evident log of student payments, offline verifications, counter cash collections, administrative concessions, and transaction reversals.
                </p>
            </div>
            <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-meter2 mr-1"></i> Desk Overview
                </a>
                <a href="{{ route('accountant.verifications') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-checkmark-circle mr-1"></i> Verification Queue
                </a>
                <button onclick="window.print()" class="btn font-weight-semibold" style="background: var(--lumora-gold); color: #10223D; border: none; border-radius: 8px;">
                    <i class="icon-printer mr-1"></i> Print Log
                </button>
            </div>
        </div>
    </div>
</div>

{{-- TOP METRIC TILES --}}
<div class="row mb-3 no-print">
    <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
        <div class="metric-card" style="--metric-accent: #10223D;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase font-weight-semibold small">Total Audit Events</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                        {{ number_format($total_events ?? 0) }}
                    </h3>
                    <small class="text-muted"><i class="icon-history mr-1"></i> Logged in system</small>
                </div>
                <div class="metric-icon-wrap" style="background: rgba(16, 34, 61, 0.08); color: var(--lumora-navy);">
                    <i class="icon-shield-check"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
        <div class="metric-card" style="--metric-accent: #059669;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase font-weight-semibold small">Audited Inflow</span>
                    <h3 class="font-weight-bold mb-0 mt-1 text-success">
                        ₹{{ number_format($total_volume ?? 0, 2) }}
                    </h3>
                    <small class="text-success"><i class="icon-arrow-up-right2 mr-1"></i> Verified collections</small>
                </div>
                <div class="metric-icon-wrap" style="background: var(--emerald-50); color: var(--emerald-600);">
                    <i class="icon-cash3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-3 mb-xl-0">
        <div class="metric-card" style="--metric-accent: #E11D48;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase font-weight-semibold small">Reversals & Voids</span>
                    <h3 class="font-weight-bold mb-0 mt-1 text-danger">
                        {{ number_format($total_reversals ?? 0) }}
                    </h3>
                    <small class="text-muted"><i class="icon-undo mr-1"></i> Corrective adjustments</small>
                </div>
                <div class="metric-icon-wrap" style="background: var(--rose-50); color: var(--rose-600);">
                    <i class="icon-undo"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="metric-card" style="--metric-accent: #10223D;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-muted text-uppercase font-weight-semibold small">Concessions / Waivers</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                        ₹{{ number_format($total_concessions ?? 0, 2) }}
                    </h3>
                    <small class="text-muted"><i class="icon-price-tag mr-1"></i> Scholarships approved</small>
                </div>
                <div class="metric-icon-wrap" style="background: var(--slate-100); color: var(--slate-700);">
                    <i class="icon-price-tags"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- AUDIT LEDGER CARD --}}
<div class="audit-card">
    {{-- FILTER CONTROLS & SEARCH --}}
    <div class="p-3 border-bottom no-print bg-light" style="border-radius: 14px 14px 0 0;">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div class="d-flex flex-wrap align-items-center mb-2 mb-lg-0">
                <a href="{{ route('accountant.audit_trail') }}" class="filter-pill {{ !request('action') ? 'active' : '' }}">
                    <i class="icon-list mr-1"></i> All Events
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'accountant_verified'])) }}" class="filter-pill {{ request('action') == 'accountant_verified' ? 'active' : '' }}">
                    <span class="badge badge-success mr-1" style="font-size: 8px;">●</span> Verified
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'payment_recorded'])) }}" class="filter-pill {{ request('action') == 'payment_recorded' ? 'active' : '' }}">
                    <span class="badge badge-primary mr-1" style="font-size: 8px;">●</span> Counter POS
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'offline_submitted'])) }}" class="filter-pill {{ request('action') == 'offline_submitted' ? 'active' : '' }}">
                    <span class="badge badge-warning mr-1" style="font-size: 8px;">●</span> Submissions
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'payment_rejected'])) }}" class="filter-pill {{ request('action') == 'payment_rejected' ? 'active' : '' }}">
                    <span class="badge badge-danger mr-1" style="font-size: 8px;">●</span> Rejections
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'receipt_reversed'])) }}" class="filter-pill {{ request('action') == 'receipt_reversed' ? 'active' : '' }}">
                    <span class="badge badge-dark mr-1" style="font-size: 8px;">●</span> Reversals
                </a>
                <a href="{{ route('accountant.audit_trail', array_merge(request()->except('action', 'page'), ['action' => 'concession_applied'])) }}" class="filter-pill {{ request('action') == 'concession_applied' ? 'active' : '' }}">
                    <span class="badge badge-info mr-1" style="font-size: 8px;">●</span> Concessions
                </a>
            </div>

            <form action="{{ route('accountant.audit_trail') }}" method="GET" class="d-flex align-items-center">
                @if(request('action'))
                    <input type="hidden" name="action" value="{{ request('action') }}">
                @endif
                <div class="input-group input-group-sm" style="width: 280px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0"><i class="icon-search4 text-muted"></i></span>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-left-0" placeholder="Search ref, actor, student..." style="border-radius: 0 6px 6px 0;">
                </div>
                @if(request('search'))
                    <a href="{{ route('accountant.audit_trail', request()->only('action')) }}" class="btn btn-sm btn-link text-muted ml-1" title="Clear search">
                        <i class="icon-cross2"></i>
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="table-responsive">
        <table class="table table-audit mb-0">
            <thead>
                <tr>
                    <th style="width: 60px;">#</th>
                    <th style="width: 140px;">Timestamp</th>
                    <th style="width: 150px;">Action</th>
                    <th>Actor / Staff</th>
                    <th>Student Target</th>
                    <th class="text-right">Amount</th>
                    <th>Reference / ID</th>
                    <th>Audit Explanation</th>
                    <th class="text-center" style="width: 100px;">Network IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="text-muted font-weight-semibold">
                        {{ ($logs->currentPage() - 1) * $logs->perPage() + $loop->iteration }}
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $log->created_at->format('M d, Y') }}</div>
                        <div class="text-muted small">
                            <i class="icon-alarm mr-1"></i>{{ $log->created_at->format('h:i:s A') }}
                        </div>
                    </td>
                    <td>
                        @if($log->action == 'accountant_verified')
                            <span class="badge-audit" style="background: var(--emerald-50); color: var(--emerald-600); border: 1px solid rgba(5, 150, 105, 0.2);">
                                <i class="icon-checkmark-circle mr-1"></i> VERIFIED
                            </span>
                        @elseif(in_array($log->action, ['counter_collection', 'payment_recorded']))
                            <span class="badge-audit" style="background: rgba(16, 34, 61, 0.08); color: var(--lumora-navy); border: 1px solid rgba(16, 34, 61, 0.2);">
                                <i class="icon-credit-card mr-1"></i> COUNTER POS
                            </span>
                        @elseif($log->action == 'offline_submitted')
                            <span class="badge-audit" style="background: var(--amber-50); color: var(--amber-600); border: 1px solid rgba(217, 119, 6, 0.2);">
                                <i class="icon-upload mr-1"></i> SUBMITTED
                            </span>
                        @elseif($log->action == 'payment_rejected')
                            <span class="badge-audit" style="background: var(--rose-50); color: var(--rose-600); border: 1px solid rgba(225, 29, 72, 0.2);">
                                <i class="icon-cross2 mr-1"></i> REJECTED
                            </span>
                        @elseif(in_array($log->action, ['payment_reversed', 'receipt_reversed', 'reversal_approved']))
                            <span class="badge-audit" style="background: #1E293B; color: #FFFFFF;">
                                <i class="icon-undo mr-1"></i> REVERSED
                            </span>
                        @elseif($log->action == 'concession_applied')
                            <span class="badge-audit" style="background: var(--slate-100); color: var(--slate-700); border: 1px solid #CBD5E1;">
                                <i class="icon-price-tag mr-1"></i> CONCESSION
                            </span>
                        @else
                            <span class="badge-audit badge-light text-muted border">
                                {{ strtoupper(str_replace('_', ' ', $log->action)) }}
                            </span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar-sm mr-2">
                                {{ strtoupper(substr($log->user->name ?? 'S', 0, 2)) }}
                            </div>
                            <div>
                                <div class="font-weight-semibold text-dark">{{ $log->user->name ?? 'System' }}</div>
                                <span class="badge badge-light border text-muted px-1 py-0 small" style="font-size: 10px;">
                                    {{ strtoupper($log->user->user_type ?? 'SYSTEM') }}
                                </span>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($log->payment_record && $log->payment_record->student)
                            <div class="font-weight-semibold text-dark">{{ $log->payment_record->student->name }}</div>
                            <div class="text-muted small">
                                <span class="badge badge-light border text-muted px-1 py-0 mr-1">
                                    {{ $log->payment_record->student->student_record->adm_no ?? 'ADM' }}
                                </span>
                                {{ $log->payment_record->student->student_record->my_class->name ?? '' }}
                            </div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($log->amount !== null && $log->amount != 0)
                            @if(in_array($log->action, ['payment_reversed', 'receipt_reversed', 'reversal_approved', 'payment_rejected']))
                                <span class="font-weight-bold text-danger">-₹{{ number_format(abs($log->amount), 2) }}</span>
                            @elseif($log->action == 'concession_applied')
                                <span class="font-weight-bold" style="color: var(--slate-700);">₹{{ number_format($log->amount, 2) }}</span>
                            @else
                                <span class="font-weight-bold text-success">+₹{{ number_format($log->amount, 2) }}</span>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($log->reference)
                            <code class="font-weight-bold px-2 py-1 rounded" style="background: #F1F5F9; color: var(--lumora-navy); font-size: 0.8125rem;">
                                {{ $log->reference }}
                            </code>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="text-wrap" style="max-width: 320px; font-size: 0.8125rem; line-height: 1.45; color: #334155;">
                            {{ $log->details }}
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-light text-muted border px-2 py-1 small" style="font-family: monospace;">
                            {{ $log->ip_address ?: '127.0.0.1' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5">
                        <div class="py-4">
                            <div class="metric-icon-wrap mx-auto mb-3" style="width: 56px; height: 56px; background: #F1F5F9; color: #94A3B8;">
                                <i class="icon-shield-check icon-2x"></i>
                            </div>
                            <h5 class="font-weight-bold text-dark mb-1">No Audit Records Found</h5>
                            <p class="text-muted small mb-3">No log records matched your chosen action filter or search keywords.</p>
                            <a href="{{ route('accountant.audit_trail') }}" class="btn btn-sm btn-outline-secondary">
                                Reset Filters
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap no-print">
        <span class="text-muted small">
            Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} entries
        </span>
        <div>
            {{ $logs->appends(request()->query())->links() }}
        </div>
    </div>
    @endif
</div>

@endsection
