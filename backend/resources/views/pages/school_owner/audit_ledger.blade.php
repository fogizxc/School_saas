@extends('layouts.master')
@section('page_title', 'Proprietor Audit Ledger & Financial Trail — School Owner')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- 1. Executive Breadcrumb & Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Executive Cockpit
                </a>
                <span class="text-muted mr-2">/</span>
                <a href="{{ route('owner.finances') }}" class="text-muted mr-2 font-size-sm">Financial Health</a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Audit Ledger</span>
            </div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Sovereign Proprietor Audit Trail
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-shield-check mr-1"></i> Forensic Ledger
                </span>
                Immutable forensic audit trail of all tuition receipts, fee concessions, and bursar reconciliations.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('accountant.audit_trail') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-file-text2 mr-1"></i> Open Accountant Desk
            </a>
            <a href="{{ route('owner.finances') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm text-white" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-arrow-left52 mr-1 text-warning"></i> Back to Financial Health
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Immutable Transactional Audit Trail</div>
                <div class="font-size-xs text-muted">Tamper-evident chronological registry verifying actor credentials, cryptographic event references, and transactional disbursement values.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Review total audited volume and recorded event counts</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Type any reference ID, bursar name, or IP to search instantly</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click any event reference to copy it to clipboard</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Ledger Guide
            </span>
        </div>
    </div>

    {{-- 2. Audit Trail KPI Vitals --}}
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-wallet" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Audited Volume</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: #10223D;">
                        ${{ number_format($totalAuditedVolume, 2) }}
                    </div>
                    <div class="font-size-xs text-muted">Cumulative transactional volume verified</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-shield-check" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Security &amp; Audit Events</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: #B45309;">
                        {{ number_format($totalLogsCount) }}
                    </div>
                    <div class="font-size-xs text-muted">100% tamper-evident event logs with recorded actor IP</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Live Audit Trail Table --}}
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0; gap: 10px;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Chronological Security &amp; Bursar Event Log
                </h5>
            </div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <input type="text" id="auditSearchInput" class="form-control form-control-sm" placeholder="Search event, actor, ref..." style="width: 230px; border-radius: 8px; font-size: 12.5px; border: 1.5px solid #ECE4D8; background: #FFFFFF; padding: 6px 12px;">
                <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                    Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Event ID / Ref</th>
                        <th style="padding: 12px 18px;">Action Performed</th>
                        <th style="padding: 12px 18px;">Authorized Actor</th>
                        <th style="padding: 12px 18px;">Amount</th>
                        <th style="padding: 12px 18px;">IP Address</th>
                        <th style="padding: 12px 18px;">Timestamp</th>
                        <th style="padding: 12px 18px; text-align: right;">Audit Details</th>
                    </tr>
                </thead>
                <tbody id="auditTableBody">
                    @forelse($logs as $log)
                        @php
                        $refCode = $log->reference ?: 'EVT-#' . $log->id;
                        @endphp
                        <tr>
                            <td style="padding: 14px 18px;">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <span class="font-weight-bold font-monospace text-dark">{{ $refCode }}</span>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted" onclick="copyToClipboard('{{ $refCode }}', 'Event Ref')" title="Copy Reference ID" style="font-size: 11px;">
                                        <i class="icon-copy3"></i>
                                    </button>
                                </div>
                            </td>
                            <td style="padding: 14px 18px;">
                                @if(str_contains($log->action, 'concession'))
                                    <span class="badge badge-warning px-2 py-1" style="border-radius: 6px; font-size: 11px; background: #FEF3C7; color: #92400E;">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @elseif(str_contains($log->action, 'verify') || str_contains($log->action, 'payment'))
                                    <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11px; background: #DEF7EC; color: #03543F;">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px;">
                                <div class="font-weight-semibold" style="color: #10223D;">
                                    {{ $log->user ? $log->user->name : 'System Governor' }}
                                </div>
                                <div class="text-muted" style="font-size: 11.5px;">
                                    {{ $log->user ? ucfirst($log->user->user_type) : 'Automated Gate' }}
                                </div>
                            </td>
                            <td style="padding: 14px 18px; font-weight: bold; color: #047857;">
                                ${{ number_format($log->amount, 2) }}
                            </td>
                            <td style="padding: 14px 18px; font-size: 12px; font-family: monospace; color: #64748B;">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>
                            <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; white-space: nowrap;">
                                {{ $log->created_at->format('M d, Y • h:i A') }}
                            </td>
                            <td style="padding: 14px 18px; text-align: right; max-width: 250px;">
                                <div class="text-truncate" style="font-size: 12px; color: #64748B;" title="{{ $log->details }}">{{ $log->details }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="icon-shield-check mb-2" style="font-size: 36px; color: #CBD5E1;"></i>
                                <div class="font-weight-semibold">No Security Audit Logs Recorded Yet</div>
                                <div style="font-size: 12.5px;">Bursar collections and concession events will populate here in real-time.</div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noAuditMatchRow" style="display: none;">
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="icon-search4 mr-2" style="color: #D5AF62;"></i>
                            <span>No event logs match your search query.</span>
                            <button type="button" class="btn btn-sm btn-link font-weight-bold ml-2 p-0 text-decoration-none" style="color: #10223D;" onclick="clearAuditSearch()">Clear Search</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #ECE4D8 !important; background: #FFFDF8;">
                <div class="font-size-xs text-muted">Showing page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</div>
                <div>{{ $logs->links() }}</div>
            </div>
        @endif
    </div>

</div>

@section('scripts')
<script>
function showLumoraToast(msg) {
    let container = document.getElementById('lumoraToastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'lumoraToastContainer';
        container.className = 'lumora-toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'lumora-toast';
    toast.innerHTML = `<i class="icon-checkmark4 text-warning"></i> <span>${msg}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px) scale(0.95)';
        setTimeout(() => toast.remove(), 300);
    }, 2800);
}

function copyToClipboard(text, label = 'Text') {
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => {
        showLumoraToast(`Copied ${label}: ${text}`);
    }).catch(() => {
        const temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        showLumoraToast(`Copied ${label}`);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    window.clearAuditSearch = function() {
        const input = document.getElementById('auditSearchInput');
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        }
    };

    const searchInput = document.getElementById('auditSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#auditTableBody tr:not(#noAuditMatchRow)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = text.includes(query);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            const noMatchRow = document.getElementById('noAuditMatchRow');
            if (noMatchRow) {
                noMatchRow.style.display = (matchCount === 0 && rows.length > 0) ? '' : 'none';
            }
        });
    }
});
</script>
@endsection
@endsection
