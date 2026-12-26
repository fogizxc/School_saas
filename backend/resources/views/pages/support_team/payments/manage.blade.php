@extends('layouts.master')
@section('page_title', 'Student Invoices & Fee Ledger')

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

.roster-card {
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

.class-pill {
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
}
.class-pill:hover {
    background: #F1F5F9;
    color: var(--lumora-navy);
}
.class-pill.active {
    background: var(--lumora-navy) !important;
    border-color: var(--lumora-navy) !important;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(16, 34, 61, 0.2);
}

.badge-status-paid {
    background: var(--emerald-50);
    color: var(--emerald-600);
    border: 1px solid rgba(5, 150, 105, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
}
.badge-status-partial {
    background: var(--amber-50);
    color: var(--amber-600);
    border: 1px solid rgba(217, 119, 6, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
}
.badge-status-unpaid {
    background: var(--rose-50);
    color: var(--rose-600);
    border: 1px solid rgba(225, 29, 72, 0.2);
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
}

.table-roster th {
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
.table-roster td {
    padding: 12px 16px;
    vertical-align: middle;
    border-top: 1px solid var(--lumora-border);
    font-size: 13.5px;
}
</style>

{{-- TOP HEADER BAR --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="roster-card p-4 d-flex justify-content-between align-items-center flex-wrap" style="background: #10223D; color: #FFFFFF;">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <span class="badge px-2 py-0 mr-2" style="background: rgba(213, 175, 98, 0.25); color: #F5E6C8; font-weight: 700; font-size: 11px;">
                        STUDENT INVOICES & LEDGER
                    </span>
                    <span class="text-white-50 small">Academic Session: <strong>{{ $year }}</strong></span>
                </div>
                <h3 class="font-weight-bold text-white mb-0">Class Billing Roster</h3>
                <div class="text-white-50 small mt-1">
                    View student balances, record counter payments, issue official receipts, and audit statement ledgers.
                </div>
            </div>

            <div class="mt-3 mt-lg-0 d-flex flex-wrap gap-2">
                @if($selected && ($class_total_balance ?? 0) > 0)
                    <form action="{{ route('accountant.send_bulk_reminders') }}" method="POST" class="d-inline mr-2" onsubmit="return confirm('Send automated WhatsApp payment reminders to all parents with unpaid balances in this class?');">
                        @csrf
                        <input type="hidden" name="my_class_id" value="{{ $my_class_id }}">
                        <button type="submit" class="btn btn-sm font-weight-bold px-3 py-2" style="background: #25D366; color: #FFFFFF; border-radius: 8px; border: none;">
                            <i class="icon-bubbles4 mr-1"></i> Send Fee Reminders
                        </button>
                    </form>
                @endif
                <button type="button" class="btn btn-sm btn-outline-light font-weight-semibold mr-2" onclick="window.print()" style="border-radius: 8px;">
                    <i class="icon-printer mr-1"></i> Print Roster
                </button>
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-meter2 mr-1"></i> Accountant Desk
                </a>
                <a href="{{ route('accountant.verifications') }}" class="btn btn-outline-light font-weight-semibold mr-2" style="border-radius: 8px;">
                    <i class="icon-checkmark-circle mr-1"></i> Slip Queue
                </a>
                <a href="{{ route('payments.index') }}" class="btn font-weight-semibold" style="background: var(--lumora-gold); color: #10223D; border: none; border-radius: 8px;">
                    <i class="icon-coins mr-1"></i> Fee Structures
                </a>
            </div>
        </div>
    </div>
</div>

{{-- CLASS SELECTOR PILLS --}}
<div class="roster-card p-3 mb-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div class="d-flex align-items-center flex-wrap">
            <span class="text-muted small font-weight-bold text-uppercase mr-3 mb-2">Select Class:</span>
            @foreach($my_classes as $c)
                <a href="{{ route('payments.manage', $c->id) }}" class="class-pill {{ ($selected && $my_class_id == $c->id) ? 'active' : '' }}">
                    {{ $c->name }}
                </a>
            @endforeach
        </div>
    </div>
</div>

@if($selected)
{{-- 4 CLASS FINANCIAL KPI TILES --}}
<div class="row mb-3">
    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Class Billed Total</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--lumora-navy);">
                ${{ number_format($class_total_billed ?? 0, 2) }}
                ₹{{ number_format($class_total_billed ?? 0, 2) }}
            </h3>
            <small class="text-muted"><i class="icon-users mr-1"></i> {{ $students->count() }} enrolled student(s)</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Total Collected</span>
            <h3 class="font-weight-bold mb-0 mt-1 text-success">
                ${{ number_format($class_total_paid ?? 0, 2) }}
                ₹{{ number_format($class_total_paid ?? 0, 2) }}
            </h3>
            <small class="text-success"><i class="icon-checkmark-circle mr-1"></i> Verified collections</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
        <div class="metric-tile" style="border-color: {{ ($class_total_balance ?? 0) > 0 ? 'rgba(225, 29, 72, 0.3)' : 'rgba(5, 150, 105, 0.3)' }};">
            <span class="text-muted text-uppercase font-weight-semibold small">Outstanding Class Dues</span>
            <h3 class="font-weight-bold mb-0 mt-1 {{ ($class_total_balance ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                ${{ number_format($class_total_balance ?? 0, 2) }}
                ₹{{ number_format($class_total_balance ?? 0, 2) }}
            </h3>
            <small class="text-muted"><i class="icon-alert mr-1"></i> Unpaid student fees</small>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="metric-tile">
            <span class="text-muted text-uppercase font-weight-semibold small">Paid in Full</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--indigo-600);">
            <h3 class="font-weight-bold mb-0 mt-1" style="color: var(--teal-700);">
                {{ $class_paid_count ?? 0 }} <span class="font-size-sm font-weight-normal text-muted">/ {{ $students->count() }}</span>
            </h3>
            <small class="text-muted"><i class="icon-shield-check mr-1"></i> Clear fee clearance</small>
        </div>
    </div>
</div>

{{-- ROSTER TABLE CARD --}}
<div class="roster-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap bg-light" style="border-radius: 14px 14px 0 0;">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="font-weight-bold text-dark mr-3"><i class="icon-users4 mr-1 text-primary"></i> Roster Filter:</span>
            <button type="button" class="btn btn-sm btn-dark font-weight-semibold px-2 py-1 mr-1 roster-filter-btn active" data-filter="all" onclick="filterRoster('all', this)" style="border-radius: 20px;">
                All ({{ $students->count() }})
            </button>
            <button type="button" class="btn btn-sm btn-light border font-weight-semibold px-2 py-1 mr-1 roster-filter-btn" data-filter="paid" onclick="filterRoster('paid', this)" style="border-radius: 20px;">
                Paid ({{ $class_paid_count }})
            </button>
            <button type="button" class="btn btn-sm btn-light border font-weight-semibold px-2 py-1 mr-1 roster-filter-btn" data-filter="unpaid" onclick="filterRoster('unpaid', this)" style="border-radius: 20px;">
                Unpaid / Partial ({{ $students->count() - $class_paid_count }})
            </button>
        </div>

        <div class="d-flex align-items-center mt-2 mt-sm-0">
            <div class="input-group input-group-sm" style="width: 260px;">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0"><i class="icon-search4 text-muted"></i></span>
                </div>
                <input type="text" id="studentRosterSearch" class="form-control border-left-0" placeholder="Filter student or admission no...">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-roster mb-0" id="rosterTable">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th style="width: 55px;">Photo</th>
                    <th>Student Name</th>
                    <th>Admission No</th>
                    <th class="text-right">Session Billed</th>
                    <th class="text-right">Total Paid</th>
                    <th class="text-right">Balance Due</th>
                    <th class="text-center" style="width: 130px;">Status</th>
                    <th class="text-right" style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $st)
                <tr class="student-row" data-status="{{ $st->financial_status }}">
                    <td class="text-muted font-weight-semibold">{{ $loop->iteration }}</td>
                    <td>
                        @if($st->user->photo && file_exists(public_path($st->user->photo)))
                            <img src="{{ asset($st->user->photo) }}" class="rounded-circle shadow-sm" style="width: 36px; height: 36px; object-fit: cover; border: 1px solid var(--lumora-border);">
                        @else
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white font-weight-bold shadow-sm" style="width: 36px; height: 36px; background: #10223D; font-size: 13px; border: 1px solid rgba(213, 175, 98, 0.4);">
                                {{ strtoupper(substr($st->user->name, 0, 1)) }}
                            </div>
                        @endif
                    </td>
                    <td>
                        <div class="font-weight-bold text-dark student-name">{{ $st->user->name }}</div>
                        <div class="text-muted font-size-xs">
                            {{ $st->my_class->name ?? 'Class' }} @if($st->section) &bull; Section {{ $st->section->name }} @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-light border text-dark font-weight-bold student-adm px-2 py-1" style="font-family: monospace;">
                            {{ $st->adm_no ?: ($st->user->username ?: 'ADM-' . str_pad($st->id, 4, '0', STR_PAD_LEFT)) }}
                        </span>
                    </td>
                    <td class="text-right font-weight-semibold text-dark">
                        ${{ number_format($st->session_billed ?? 0, 2) }}
                    </td>
                    <td class="text-right font-weight-bold text-success">
                        ${{ number_format($st->session_paid ?? 0, 2) }}
                    </td>
                    <td class="text-right font-weight-bold {{ ($st->session_balance ?? 0) > 0 ? 'text-danger' : 'text-muted' }}">
                        ${{ number_format($st->session_balance ?? 0, 2) }}
                    </td>
                    <td class="text-center">
                        @if($st->financial_status === 'paid')
                            <span class="badge-status-paid">PAID IN FULL</span>
                        @elseif($st->financial_status === 'partial')
                            <span class="badge-status-partial">PARTIAL</span>
                        @else
                            <span class="badge-status-unpaid">OUTSTANDING</span>
                        @endif
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        <a href="{{ route('payments.invoice', [Qs::hash($st->user_id)]) }}" class="btn btn-sm btn-primary font-weight-semibold px-2 py-1 mr-1 font-size-xs" style="background: var(--lumora-burgundy); border-color: var(--lumora-burgundy); border-radius: 6px;">
                            <i class="icon-receipt mr-1"></i> Invoices
                        </a>

                        <div class="dropdown d-inline">
                            <button class="btn btn-sm btn-light border px-2 py-1 font-size-xs" type="button" data-toggle="dropdown" style="border-radius: 6px;">
                                <i class="icon-more2"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                <a href="{{ route('payments.invoice', [Qs::hash($st->user_id)]) }}" class="dropdown-item">
                                    <i class="icon-list text-primary mr-2"></i> View Current Statement
                                </a>
                                @foreach(Pay::getYears($st->user_id) as $py)
                                    @if($py)
                                        <a href="{{ route('payments.invoice', [Qs::hash($st->user_id), $py]) }}" class="dropdown-item">
                                            <i class="icon-calendar3 text-muted mr-2"></i> Session {{ $py }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="icon-users4 icon-2x text-muted mb-2 d-block"></i>
                        No students enrolled in this class yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<script>
let currentFilter = 'all';

function filterRoster(type, btn) {
    currentFilter = type;
    document.querySelectorAll('.roster-filter-btn').forEach(b => {
        b.classList.remove('btn-dark', 'active');
        b.classList.add('btn-light', 'border');
    });
    btn.classList.remove('btn-light', 'border');
    btn.classList.add('btn-dark', 'active');
    applyFilters();
}

function applyFilters() {
    const query = document.getElementById('studentRosterSearch') ? document.getElementById('studentRosterSearch').value.toLowerCase().trim() : '';
    const rows = document.querySelectorAll('#rosterTable tbody tr.student-row');
    rows.forEach(function(row) {
        const name = row.querySelector('.student-name').textContent.toLowerCase();
        const adm = row.querySelector('.student-adm').textContent.toLowerCase();
        const status = row.getAttribute('data-status');

        const matchesQuery = name.includes(query) || adm.includes(query);
        let matchesStatus = true;
        if (currentFilter === 'paid') {
            matchesStatus = (status === 'paid');
        } else if (currentFilter === 'unpaid') {
            matchesStatus = (status === 'unpaid' || status === 'partial');
        }

        if (matchesQuery && matchesStatus) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('studentRosterSearch');
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
});
</script>

@endsection
