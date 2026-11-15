@extends('layouts.master')
@section('page_title', 'Platform Audit Log')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Platform Audit Log
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Immutable Forensic Telemetry &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Cross-Organization Audit Trail</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Multi-Tenant Forensic Security Audit Trail</div>
                <div class="font-size-xs text-muted">Complete forensic record of user provisioning, password overrides, account deactivations, and credential overrides across all client school organizations.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Filter by specific event type (e.g. Password Reset)</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Isolate activity to a specific school or platform-wide</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click user emails below to copy them instantly to clipboard</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Audit Guide
            </span>
        </div>
    </div>

    <!-- Filters Toolbar Card (Matches Teacher Card) -->
    <div class="teacher-card p-3 mb-4">
        <form method="GET" class="d-flex flex-wrap align-items-center" style="gap: 10px; margin: 0;">
            @php
            $actionNames = [
                'created'        => 'Account Created',
                'password_reset' => 'Password Reset',
                'updated'        => 'Profile Updated',
                'deactivated'    => 'Account Deactivated',
                'reactivated'    => 'Account Reactivated'
            ];
            @endphp
            <select name="action" class="form-control" style="width: auto; min-width: 170px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                <option value="">All Actions</option>
                @foreach($actionNames as $aKey => $aLabel)
                <option value="{{ $aKey }}" {{ request('action')==$aKey?'selected':'' }}>{{ $aLabel }}</option>
                @endforeach
            </select>
            <select name="school_id" class="form-control" style="width: auto; min-width: 190px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                <option value="">All Schools</option>
                @foreach($schools as $sc)
                <option value="{{ $sc->id }}" {{ request('school_id')==$sc->id?'selected':'' }}>{{ $sc->name }}</option>
                @endforeach
            </select>
            @if(request()->hasAny(['action', 'school_id']))
            <a href="{{ route('software_owner.audit_log') }}" class="btn btn-outline-dark font-weight-bold px-3" style="border-radius: 10px; height: 38px; font-size: 13px; line-height: 24px; border-color: #ECE4D8; color: #8C7863; background: #FFFFFF;">
                <i class="icon-cross2 mr-1 font-size-xs"></i> Reset Filters
            </a>
            @endif
        </form>
    </div>

    <!-- Audit Table Card (Matches Student & Teacher Table Design) -->
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Immutable Platform Forensic Operations
                </h5>
            </div>
            <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                {{ $logs->total() }} Logged Events
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Action</th>
                        <th style="padding: 12px 18px;">Target User</th>
                        <th style="padding: 12px 18px;">Role</th>
                        <th style="padding: 12px 18px;">Performed By</th>
                        <th style="padding: 12px 18px;">Details</th>
                        <th style="padding: 12px 18px; text-align: right;">Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                    $actionBadges = [
                        'created'        => ['background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7;', 'icon-user-plus'],
                        'password_reset' => ['background: #FFFDF8; color: #B45309; border: 1px solid #D5AF62;', 'icon-key'],
                        'deactivated'    => ['background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA;', 'icon-user-block'],
                        'reactivated'    => ['background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7;', 'icon-user-check'],
                        'updated'        => ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;', 'icon-pencil']
                    ];
                    $ab = $actionBadges[$log->action] ?? ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;', 'icon-history'];
                    $niceAction = $actionNames[$log->action] ?? ucfirst(str_replace('_',' ',$log->action));
                    @endphp
                    <tr>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-2 py-1 font-weight-bold" style="{{ $ab[0] }} border-radius: 6px; font-size: 11px; text-transform: uppercase;">
                                <i class="{{ $ab[1] }} mr-1"></i> {{ $niceAction }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px;">
                            <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $log->target_user_name ?? '—' }}</div>
                            <div class="d-flex align-items-center mt-1" style="gap: 6px;">
                                <span style="font-size: 11.5px; color: #8C7863;">{{ $log->target_user_email }}</span>
                                @if($log->target_user_email)
                                <button type="button" class="btn btn-sm btn-link p-0 text-muted" onclick="copyToClipboard('{{ $log->target_user_email }}', 'Email')" title="Click to copy email address" style="font-size: 11px;">
                                    <i class="icon-copy3"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; font-weight: 600; color: #10223D; text-transform: capitalize;">
                            <span class="badge badge-light" style="border: 1px solid #ECE4D8; color: #10223D; border-radius: 6px;">
                                {{ str_replace('_',' ',$log->target_user_type ?? '—') }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px; font-size: 13px; color: #334155;">
                            {{ $log->performer->name ?? 'System' }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12.5px; color: #64748B;">
                            {{ $log->details }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; text-align: right; white-space: nowrap;">
                            {{ $log->created_at->format('d M Y H:i') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5" style="color: #8C7863; font-size: 13.5px;">
                            <i class="icon-shield-check text-success mr-1"></i> No forensic audit logs found for the selected criteria.
                        </td>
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
