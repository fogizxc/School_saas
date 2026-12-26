@extends('layouts.master')
@section('page_title', 'Operations Audit Log')

@section('content')
    <style>
        .audit-container {
            max-width: 1440px;
            margin: 0 auto;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Helvetica, Arial, sans-serif;
            color: #181613;
        }

        .audit-title {
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.015em;
            color: #181613;
            line-height: 1.25;
        }

        .audit-meta {
            font-size: 13px;
            color: #636059;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .audit-meta-divider {
            color: #D3CDC1;
        }

        .tabular-num {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
        }

        .audit-card {
            background: #FFFFFF;
            border: 1px solid #E5DFD5;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            position: relative;
        }

        .audit-btn-primary {
            background: #181613;
            border: 1px solid #181613;
            color: #FFFFFF !important;
            font-size: 13px;
            font-weight: 500;
            border-radius: 8px;
            padding: 8px 16px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 150ms ease;
        }

        .audit-btn-primary:hover {
            background: #2E2B27;
            border-color: #2E2B27;
        }

        .audit-btn-secondary {
            background: #FFFFFF;
            border: 1px solid #D3CDC1;
            color: #2E2B27 !important;
            font-size: 13px;
            font-weight: 500;
            border-radius: 8px;
            padding: 8px 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 150ms ease, border-color 150ms ease;
        }

        .audit-btn-secondary:hover {
            background: #FAF8F5;
            border-color: #B8B2A7;
        }

        .audit-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .audit-table thead th {
            background: #FAF8F5;
            color: #636059;
            font-size: 12px;
            font-weight: 500;
            padding: 10px 16px;
            border-bottom: 1px solid #E5DFD5;
            border-top: none;
            letter-spacing: 0;
            text-transform: none;
            white-space: nowrap;
        }

        .audit-table tbody td {
            padding: 12px 16px;
            font-size: 13px;
            color: #2E2B27;
            border-bottom: 1px solid #F0ECE4;
            vertical-align: middle;
        }

        .audit-table tbody tr:hover td {
            background: #FAF8F5;
        }

        .audit-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #F0ECE4;
            color: #181613;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.4;
        }

        .status-badge-neutral {
            background: #F0ECE4;
            color: #4A4740;
        }

        .status-badge-success {
            background: #E8F5E9;
            color: #1E6B24;
        }

        .status-badge-warning {
            background: #FFF8E1;
            color: #8C6D07;
        }

        .status-badge-danger {
            background: #FEECEB;
            color: #9C1414;
        }

        .status-badge-indigo {
            background: #F0ECE4;
            color: #181613;
        }

        .lumora-toast-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .lumora-toast {
            background: #181613;
            color: #FFFFFF;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
            display: flex;
            align-items: center;
            gap: 8px;
            transition: opacity 300ms ease, transform 300ms ease;
        }
    </style>

    <div class="audit-container pb-5">

        {{-- Toast Container --}}
        <div id="lumoraToastContainer" class="lumora-toast-container"></div>

        {{-- 1. Header Bar: Title, Context Meta & Primary Actions --}}
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
            <div>
                <h1 class="audit-title mb-1">
                    Operations Audit Log
                </h1>
                <div class="audit-meta">
                    <span>{{ date('l, M j, Y') }}</span>
                    <span class="audit-meta-divider">&bull;</span>
                    <span>Forensic action ledger</span>
                    <span class="audit-meta-divider">&bull;</span>
                    <span class="tabular-num font-weight-semibold text-dark">{{ $logs->total() }}</span> recorded events
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <a href="{{ route('account_manager.audit_log.export') }}" class="btn audit-btn-secondary">
                    <i class="icon-file-download mr-1"></i>
                    <span>Export CSV</span>
                </a>
                <a href="{{ route('account_manager.credentials') }}" class="btn audit-btn-primary">
                    <i class="icon-users4 mr-1"></i>
                    <span>Manage credentials</span>
                </a>
                <a href="{{ route('account_manager.dashboard') }}" class="btn audit-btn-secondary">
                    <i class="icon-arrow-left52 mr-1"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </div>

        {{-- 2. Filters Toolbar --}}
        <div class="audit-card p-3 mb-4">
            <form method="GET" class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                @php
                    $actionNames = [
                        'created' => 'Account created',
                        'password_reset' => 'Password reset',
                        'updated' => 'Profile updated',
                        'deactivated' => 'Account deactivated',
                        'reactivated' => 'Account reactivated'
                    ];
                @endphp
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <select name="action" class="form-control form-control-sm"
                        style="width: auto; min-width: 180px; border-radius: 8px; border: 1px solid #E5DFD5; height: 36px; color: #181613; background: #FFFFFF;"
                        onchange="this.form.submit()">
                        <option value="">All operation types</option>
                        @foreach($actionNames as $key => $lbl)
                            <option value="{{ $key }}" {{ request('action') == $key ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm"
                        style="width: auto; border-radius: 8px; border: 1px solid #E5DFD5; height: 36px; color: #181613;"
                        onchange="this.form.submit()">

                    @if(request()->hasAny(['action', 'date']))
                        <a href="{{ route('account_manager.audit_log') }}"
                            class="btn audit-btn-secondary py-1.5 px-3 font-size-xs">
                            <i class="icon-cross2 mr-1"></i> Clear filters
                        </a>
                    @endif
                </div>

                <span class="status-badge status-badge-neutral">
                    <span class="tabular-num">{{ $logs->total() }}</span> total entries
                </span>
            </form>
        </div>

        {{-- 3. Operations Ledger Table --}}
        <div class="audit-card overflow-hidden mb-4">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap"
                style="border-color: #E5DFD5 !important; gap: 12px;">
                <div>
                    <h2 class="font-size-base font-weight-semibold text-dark mb-0.5">Audit activity ledger</h2>
                    <div class="font-size-xs text-muted">Immutable forensic history of all credential assignments, updates,
                        and overrides.</div>
                </div>
                <span class="status-badge status-badge-neutral">
                    Session scope
                </span>
            </div>

            <div class="table-responsive">
                <table class="audit-table mb-0">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Target user</th>
                            <th>Cadre / role</th>
                            <th>Operation details</th>
                            <th>Origin IP</th>
                            <th class="text-right">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $badgeClass = match ($log->action) {
                                    'created', 'reactivated' => 'status-badge-success',
                                    'password_reset' => 'status-badge-warning',
                                    'deactivated' => 'status-badge-danger',
                                    default => 'status-badge-neutral'
                                };
                                $initial = $log->target_user_name ? strtoupper(substr($log->target_user_name, 0, 1)) : 'U';
                            @endphp
                            <tr>
                                <td>
                                    <span class="status-badge {{ $badgeClass }}">
                                        {{ ucfirst(str_replace('_', ' ', $log->action)) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        <div class="audit-avatar">{{ $initial }}</div>
                                        <div>
                                            <div class="font-weight-semibold text-dark">{{ $log->target_user_name ?? '—' }}
                                            </div>
                                            @if($log->target_user_email)
                                                <div onclick="copyToClipboard('{{ $log->target_user_email }}', 'User Email')"
                                                    title="Click to copy email" style="cursor: pointer;"
                                                    class="font-size-xs text-muted">
                                                    <span>{{ $log->target_user_email }}</span>
                                                    <i class="icon-copy3 font-size-xs text-muted ml-0.5"></i>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-badge-neutral font-size-xs">
                                        {{ ucfirst(str_replace('_', ' ', $log->target_user_type ?? '—')) }}
                                    </span>
                                </td>
                                <td style="max-width: 320px;" class="font-size-xs text-muted">
                                    {{ $log->details }}
                                </td>
                                <td>
                                    <span onclick="copyToClipboard('{{ $log->ip_address }}', 'IP Address')"
                                        title="Click to copy IP" style="cursor: pointer;"
                                        class="font-family-monospace font-size-xs text-muted">
                                        {{ $log->ip_address }}
                                    </span>
                                </td>
                                <td class="text-right font-size-xs text-muted tabular-num white-space-nowrap">
                                    {{ $log->created_at->format('d M Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted font-size-xs">No operations recorded matching
                                    your filter parameters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap"
                style="border-color: #E5DFD5 !important;">
                <div class="font-size-xs text-muted">Showing page <span
                        class="tabular-num">{{ $logs->currentPage() }}</span> of <span
                        class="tabular-num">{{ $logs->lastPage() }}</span></div>
                <div>{{ $logs->withQueryString()->links() }}</div>
            </div>
        </div>

    </div>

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
            toast.innerHTML = `<i class="icon-checkmark4"></i> <span>${msg}</span>`;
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
    </script>
@endsection
