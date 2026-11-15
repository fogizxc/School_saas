@extends('layouts.master')
@section('page_title', 'Operations Audit Log')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Operations Audit Log
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Officer Forensic Audit Trail &bull; Personal Action Ledger
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('account_manager.credentials') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-users4 mr-1 text-warning"></i> Manage Credentials
            </a>
            <a href="{{ route('account_manager.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Security &amp; Activity Log</div>
                <div class="font-size-xs text-muted">A complete, permanent record of all account creations, password resets, and updates made during your sessions.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Filter by specific action (e.g. Password Resets)</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Pick any date to review historical operations</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click user emails below to copy them instantly</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Audit Guide
            </span>
        </div>
    </div>

    <!-- Filters Toolbar Card -->
    <div class="teacher-card p-3 mb-4">
        <form method="GET" class="d-flex flex-wrap align-items-center" style="gap: 10px;">
            @php
            $actionNames = [
                'created'        => 'Account Created',
                'password_reset' => 'Password Reset',
                'updated'        => 'Profile Updated',
                'deactivated'    => 'Account Deactivated',
                'reactivated'    => 'Account Reactivated'
            ];
            @endphp
            <select name="action" class="form-control" style="width: auto; min-width: 190px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; font-weight: 500;" onchange="this.form.submit()">
                <option value="">All Operation Types</option>
                @foreach($actionNames as $key => $lbl)
                <option value="{{ $key }}" {{ request('action')==$key?'selected':'' }}>{{ $lbl }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="form-control" style="width: auto; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D;" onchange="this.form.submit()">
            
            @if(request()->hasAny(['action', 'date']))
            <a href="{{ route('account_manager.audit_log') }}" class="btn btn-sm btn-outline-dark" style="border-radius: 8px; border-color: #ECE4D8; color: #8C7863; background: #FFFFFF; font-weight: 600;">
                <i class="icon-cross2 mr-1"></i> Reset Filters
            </a>
            @endif
        </form>
    </div>

    <!-- Operations Table Card (Matches Student & Teacher Table Design) -->
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Audit Activity Ledger
                </h5>
            </div>
            <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                {{ $logs->total() }} Log Entries
            </span>
        </div>
        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Action</th>
                        <th style="padding: 12px 18px;">Target User</th>
                        <th style="padding: 12px 18px;">Cadre / Role</th>
                        <th style="padding: 12px 18px;">Operation Details</th>
                        <th style="padding: 12px 18px;">Origin IP</th>
                        <th style="padding: 12px 18px; text-align: right;">Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                    $actionBadges = [
                        'created'        => ['#E8F5E9','#2E7D32'],
                        'password_reset' => ['#FEF3C7','#92400E'],
                        'deactivated'    => ['#FEE2E2','#DC2626'],
                        'reactivated'    => ['#E8F5E9','#2E7D32'],
                        'updated'        => ['#FAF6F0','#10223D']
                    ];
                    $ab = $actionBadges[$log->action] ?? ['#FAF6F0','#10223D'];
                    @endphp
                    <tr>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-2 py-1 font-weight-bold" style="background: {{ $ab[0] }}; color: {{ $ab[1] }}; border-radius: 6px; font-size: 11px; text-transform: capitalize;">
                                {{ str_replace('_',' ',$log->action) }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px;">
                            <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $log->target_user_name ?? '—' }}</div>
                            <div class="copy-hover-badge d-inline-flex align-items-center mt-1" onclick="copyToClipboard('{{ $log->target_user_email }}', 'User Email')" title="Click to copy email" style="font-size: 11.5px; color: #8C7863; gap: 4px; cursor: pointer;">
                                <span>{{ $log->target_user_email }}</span>
                                <i class="icon-copy3 font-size-xs text-muted"></i>
                            </div>
                        </td>
                        <td style="padding: 14px 18px; font-size: 12.5px; font-weight: 600; color: #10223D; text-transform: capitalize;">
                            {{ str_replace('_',' ',$log->target_user_type ?? '—') }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12.5px; color: #64748B; max-width: 260px;">
                            {{ $log->details }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; font-family: monospace;">
                            {{ $log->ip_address }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; text-align: right; white-space: nowrap;">
                            {{ $log->created_at->format('d M Y H:i') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5" style="color: #8C7863; font-size: 13.5px;">No operations recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #ECE4D8 !important; background: #FFFDF8;">
            <div class="font-size-xs text-muted">Showing page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</div>
            <div>{{ $logs->withQueryString()->links() }}</div>
        </div>
    </div>
</div>
@endsection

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
</script>
@endsection
