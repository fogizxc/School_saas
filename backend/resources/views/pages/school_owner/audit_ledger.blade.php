@extends('layouts.master')
@section('page_title', 'Proprietor Audit Ledger & Financial Trail — School Owner')

@section('content')
<div class="content pt-2 pb-5">

    {{-- 1. Quiet Breadcrumb & Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <div class="d-flex align-items-center mb-1 font-size-xs text-muted">
                <a href="{{ route('owner.dashboard') }}" class="text-muted text-decoration-none mr-1.5">
                    Cockpit
                </a>
                <span class="mr-1.5">&bull;</span>
                <a href="{{ route('owner.finances') }}" class="text-muted text-decoration-none mr-1.5">
                    Financial Health
                </a>
                <span class="mr-1.5">&bull;</span>
                <span class="text-dark font-weight-semibold">Forensic Audit Ledger</span>
            </div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                Forensic Financial Audit Trail
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Chronological audit registry of payment vouchers, fee concessions, and bursar reconciliations
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('accountant.audit_trail') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-file-text2 mr-1"></i> Accountant Desk
            </a>
            <a href="{{ route('owner.finances') }}" class="btn font-weight-bold px-3 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                <i class="icon-arrow-left52 mr-1"></i> Back to Financial Health
            </a>
        </div>
    </div>

    {{-- 2. Audit Trail KPI Vitals --}}
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card shadow-sm border h-100 p-3.5" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 20px;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F1F5F9; color: #475569;">
                        <i class="icon-wallet font-size-lg"></i>
                    </div>
                    <div>
                        <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Audited Transaction Volume</span>
                        <h3 class="font-weight-bold text-dark mb-0 font-monospace mt-0.5" style="font-size: 24px; letter-spacing: -0.4px;">
                            &#8377;{{ number_format($totalAuditedVolume, 0) }}
                        </h3>
                        <span class="font-size-xs text-muted">Cumulative transactional volume recorded in system</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border h-100 p-3.5" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 20px;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F0FDF4; color: #16A34A;">
                        <i class="icon-shield-check font-size-lg"></i>
                    </div>
                    <div>
                        <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">Recorded Audit Events</span>
                        <h3 class="font-weight-bold text-dark mb-0 font-monospace mt-0.5" style="font-size: 24px; letter-spacing: -0.4px;">
                            {{ number_format($totalLogsCount) }}
                        </h3>
                        <span class="font-size-xs text-muted">Audit events logged with user ID and IP address</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Live Audit Trail Table Card --}}
    <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-sm-row align-items-sm-center justify-content-between" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2 text-primary" style="font-size: 18px;"></i>
                <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                    Chronological Security &amp; Bursar Event Log
                </h5>
            </div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <input type="text" id="auditSearchInput" class="form-control form-control-sm" placeholder="Search event, actor, ref..." style="width: 220px; border-radius: 6px; font-size: 12px;">
                <span class="badge border text-muted px-2 py-1 font-size-xs font-weight-normal" style="background: #F8FAFC;">
                    Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}
                </span>
            </div>
        </div>

        <div class="table-responsive" style="min-height: 280px;">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                    <tr>
                        <th class="pl-4 py-2.5">Event ID / Ref</th>
                        <th class="py-2.5">Action Performed</th>
                        <th class="py-2.5">Authorized Actor</th>
                        <th class="py-2.5">Amount</th>
                        <th class="py-2.5">IP Address</th>
                        <th class="py-2.5">Timestamp</th>
                        <th class="pr-4 py-2.5 text-right">Audit Details</th>
                    </tr>
                </thead>
                <tbody id="auditTableBody">
                    @forelse($logs as $log)
                        @php
                            $refCode = $log->reference ?: 'EVT-#' . $log->id;
                        @endphp
                        <tr>
                            <td class="pl-4">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <span class="font-weight-bold font-monospace text-dark">{{ $refCode }}</span>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted" onclick="copyToClipboard('{{ $refCode }}', 'Event Ref')" title="Copy Reference ID" style="font-size: 11px;">
                                        <i class="icon-copy3"></i>
                                    </button>
                                </div>
                            </td>
                            <td>
                                @if(str_contains($log->action, 'concession'))
                                    <span class="badge badge-warning px-2 py-0.5 font-size-xs">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @elseif(str_contains($log->action, 'verify') || str_contains($log->action, 'payment'))
                                    <span class="badge badge-success px-2 py-0.5 font-size-xs" style="background: #16A34A;">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @else
                                    <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;">
                                        {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="font-weight-semibold text-dark">
                                    {{ $log->user ? $log->user->name : 'System Governor' }}
                                </div>
                                <div class="text-muted font-size-xs">
                                    {{ $log->user ? ucfirst($log->user->user_type) : 'Automated Gate' }}
                                </div>
                            </td>
                            <td class="font-weight-bold font-monospace text-dark">
                                &#8377;{{ number_format($log->amount, 0) }}
                            </td>
                            <td class="font-size-xs font-monospace text-muted">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>
                            <td class="font-size-xs text-muted text-nowrap">
                                {{ $log->created_at->format('d M Y &bull; h:i A') }}
                            </td>
                            <td class="pr-4 text-right" style="max-width: 240px;">
                                <div class="text-truncate font-size-xs text-muted" title="{{ $log->details }}">{{ $log->details }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="icon-shield-check mb-2 text-muted" style="font-size: 36px;"></i>
                                <div class="font-weight-semibold">No Security Audit Logs Recorded Yet</div>
                                <div class="font-size-xs text-muted">Bursar collections and concession events will populate here in real-time.</div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noAuditMatchRow" style="display: none;">
                        <td colspan="7" class="text-center py-4 text-muted font-size-xs">
                            <i class="icon-search4 mr-1 text-muted"></i>
                            <span>No event logs match your search query.</span>
                            <button type="button" class="btn btn-sm btn-link font-weight-bold ml-1 p-0 text-decoration-none" onclick="clearAuditSearch()">Clear</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="py-2.5 px-4 bg-light border-top d-flex align-items-center justify-content-between flex-wrap">
                <div class="font-size-xs text-muted">Showing page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</div>
                <div>{{ $logs->links() }}</div>
            </div>
        @endif
    </div>

</div>

@section('scripts')
<script>
function copyToClipboard(text, label) {
    if (!text) return;
    navigator.clipboard.writeText(text).then(function() {
        alert('Copied ' + (label || 'Reference') + ': ' + text);
    }).catch(function() {
        var temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        alert('Copied: ' + text);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    window.clearAuditSearch = function() {
        var input = document.getElementById('auditSearchInput');
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        }
    };

    var searchInput = document.getElementById('auditSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var query = this.value.toLowerCase().trim();
            var rows = document.querySelectorAll('#auditTableBody tr:not(#noAuditMatchRow)');
            var matchCount = 0;
            rows.forEach(function(row) {
                var text = row.innerText.toLowerCase();
                var matches = (text.indexOf(query) !== -1);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            var noMatchRow = document.getElementById('noAuditMatchRow');
            if (noMatchRow) {
                noMatchRow.style.display = (matchCount === 0 && rows.length > 0) ? '' : 'none';
            }
        });
    }
});
</script>
@endsection
@endsection
