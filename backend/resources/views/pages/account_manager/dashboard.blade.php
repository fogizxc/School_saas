@extends('layouts.master')
@section('page_title', 'Credential Operations Centre')

@section('content')
<style>
    .am-dash-container {
        max-width: 1440px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Helvetica, Arial, sans-serif;
        color: #181613;
    }
    .am-title {
        font-size: 22px;
        font-weight: 600;
        letter-spacing: -0.015em;
        color: #181613;
        line-height: 1.25;
    }
    .am-meta {
        font-size: 13px;
        color: #636059;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .am-meta-divider {
        color: #D3CDC1;
    }
    .tabular-num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .am-card {
        background: #FFFFFF;
        border: 1px solid #E5DFD5;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        position: relative;
    }
    .am-btn-primary {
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
    .am-btn-primary:hover {
        background: #2E2B27;
        border-color: #2E2B27;
    }
    .am-btn-secondary {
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
    .am-btn-secondary:hover {
        background: #FAF8F5;
        border-color: #B8B2A7;
    }
    .am-stat-card {
        background: #FFFFFF;
        border: 1px solid #E5DFD5;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        align-items: center;
        gap: 14px;
        transition: border-color 150ms ease, box-shadow 150ms ease;
        text-decoration: none !important;
    }
    .am-stat-card:hover {
        border-color: #181613;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }
    .am-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #FAF8F5;
        border: 1px solid #E5DFD5;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: #2E2B27;
        flex-shrink: 0;
        transition: all 150ms ease;
    }
    .am-stat-card:hover .am-stat-icon {
        background: #181613;
        border-color: #181613;
        color: #FFFFFF;
    }
    .am-shortcut-card {
        background: #FAF8F5;
        border: 1px solid #E5DFD5;
        border-radius: 10px;
        padding: 16px;
        text-align: center;
        text-decoration: none !important;
        display: block;
        transition: background 150ms ease, border-color 150ms ease, transform 150ms ease;
    }
    .am-shortcut-card:hover {
        background: #FFFFFF;
        border-color: #181613;
        transform: translateY(-1px);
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
    .am-tabs-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid #E5DFD5;
        padding-bottom: 8px;
    }
    .am-tab-btn {
        background: transparent;
        border: none;
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        color: #636059;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 150ms ease;
    }
    .am-tab-btn.active {
        background: #181613;
        color: #FFFFFF;
    }
</style>

<div class="am-dash-container pb-5">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 10px;">
            <i class="icon-checkmark-circle mr-2"></i>
            <span>{{ session('flash_success') }}</span>
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FEECEB; border-color: #E53935; color: #B71C1C; border-radius: 10px;">
            <i class="icon-warning2 mr-2"></i>
            <span>{{ session('flash_danger') }}</span>
        </div>
    @endif

    {{-- 1. Header Bar: Title, Context Meta & Primary Actions --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h1 class="am-title mb-1">
                Credential Operations Centre
            </h1>
            <div class="am-meta">
                <span class="status-badge status-badge-neutral">{{ date('l, M j, Y') }}</span>
                <span class="am-meta-divider">&bull;</span>
                <span>Scope: {{ Auth::user()->school->name ?? 'All Client Organizations' }}</span>
                <span class="am-meta-divider">&bull;</span>
                <span class="tabular-num font-weight-semibold text-dark">{{ number_format($totalManaged) }}</span> managed accounts
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('account_manager.student_management') }}" class="btn am-btn-primary">
                <i class="icon-graduation2 mr-1"></i>
                <span>Student desk</span>
            </a>
            <a href="{{ route('account_manager.credentials') }}" class="btn am-btn-secondary">
                <i class="icon-users4 mr-1"></i>
                <span>Manage Credentials</span>
            </a>
            <a href="{{ route('account_manager.audit_log') }}" class="btn am-btn-secondary">
                <i class="icon-history mr-1"></i>
                <span>Audit Log</span>
            </a>
        </div>
    </div>

    {{-- Universal Mobile Tabs --}}
    <div class="am-tabs-bar mb-4 d-md-none">
        <button type="button" class="am-tab-btn active" onclick="switchAmTab('overview', this)">
            <i class="icon-grid"></i> Overview
        </button>
        <button type="button" class="am-tab-btn" onclick="switchAmTab('census', this)">
            <i class="icon-pie5"></i> Role census
        </button>
        <button type="button" class="am-tab-btn" onclick="switchAmTab('activity', this)">
            <i class="icon-history"></i> Activity
        </button>
    </div>

    {{-- 2. KPI Stat Cards Grid --}}
    <div class="row mb-4" id="amOverviewPane">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}" class="am-stat-card h-100">
                <div class="am-stat-icon">
                    <i class="icon-users4"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted mb-0.5">Active directory</div>
                    <div class="font-size-lg font-weight-semibold text-dark tabular-num">{{ number_format($totalManaged) }}</div>
                    <div class="font-size-xs text-muted">All managed logins</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.student_management') }}" class="am-stat-card h-100">
                <div class="am-stat-icon">
                    <i class="icon-graduation2"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted mb-0.5">Enrolled scholars</div>
                    <div class="font-size-lg font-weight-semibold text-dark tabular-num">{{ number_format($totalStudents) }}</div>
                    <div class="font-size-xs text-muted">Class census &amp; intake</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}?role=teacher" class="am-stat-card h-100">
                <div class="am-stat-icon">
                    <i class="icon-user-tie"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted mb-0.5">Instructors &amp; mentors</div>
                    <div class="font-size-lg font-weight-semibold text-dark tabular-num">{{ number_format($totalTeachers) }}</div>
                    <div class="font-size-xs text-muted">Faculty credentials</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <a href="{{ route('account_manager.credentials') }}?role=parent" class="am-stat-card h-100">
                <div class="am-stat-icon">
                    <i class="icon-home4"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted mb-0.5">Family guardians</div>
                    <div class="font-size-lg font-weight-semibold text-dark tabular-num">{{ number_format($totalParents) }}</div>
                    <div class="font-size-xs text-muted">Parent logins</div>
                </div>
            </a>
        </div>
    </div>

    {{-- 3. Cadre Census & Fast Operations Grid --}}
    <div class="row mb-4" id="amCensusPane">
        {{-- Role Census --}}
        <div class="col-md-5 mb-3 mb-md-0">
            <div class="am-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #E5DFD5 !important;">
                    <div>
                        <h2 class="font-size-base font-weight-semibold text-dark mb-0.5">Institutional role census</h2>
                        <div class="font-size-xs text-muted">Proportionate breakdown of active identities across school roles.</div>
                    </div>
                </div>

                @php
                    $roleColors = [
                        'school_owner' => '#181613',
                        'admin'        => '#2E2B27',
                        'principal'    => '#4A4740',
                        'teacher'      => '#1E6B24',
                        'accountant'   => '#8C6D07',
                        'student'      => '#5C5850',
                        'parent'       => '#2A5D34',
                    ];
                @endphp
                @foreach($roleBreakdown as $role => $cnt)
                    @php
                        $pct = $totalManaged > 0 ? round(($cnt / $totalManaged) * 100) : 0;
                        $color = $roleColors[$role] ?? '#181613';
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 13px;">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <div style="width: 8px; height: 8px; border-radius: 50%; background: {{ $color }};"></div>
                                <span class="font-weight-medium text-dark">{{ ucfirst(str_replace('_', ' ', $role)) }}</span>
                            </div>
                            <div class="text-muted font-size-xs">
                                <span class="tabular-num font-weight-semibold text-dark">{{ number_format($cnt) }}</span>
                                <span class="tabular-num">({{ $pct }}%)</span>
                            </div>
                        </div>
                        <div style="height: 6px; background: #F0ECE4; border-radius: 999px; overflow: hidden;">
                            <div style="width: {{ $pct }}%; height: 100%; background: {{ $color }}; border-radius: 999px; transition: width 300ms ease;"></div>
                        </div>
                    </div>
                @endforeach
                @if(empty($roleBreakdown))
                    <div class="text-center py-4 text-muted font-size-xs">No user accounts found in this organization.</div>
                @endif
            </div>
        </div>

        {{-- Rapid Role Filters --}}
        <div class="col-md-7">
            <div class="am-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #E5DFD5 !important;">
                    <div>
                        <h2 class="font-size-base font-weight-semibold text-dark mb-0.5">Quick directory filters</h2>
                        <div class="font-size-xs text-muted">Jump directly to filtered cadres in the credential directory.</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?tab=students" class="am-shortcut-card">
                            <i class="icon-graduation2" style="font-size: 24px; color: #181613; display: block; margin-bottom: 6px;"></i>
                            <div class="font-weight-semibold text-dark font-size-sm">Student accounts</div>
                            <div class="font-size-xs text-muted mt-1 tabular-num">{{ $roleBreakdown['student'] ?? 0 }} enrolled</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?tab=teachers" class="am-shortcut-card">
                            <i class="icon-user-tie" style="font-size: 24px; color: #10B981; display: block; margin-bottom: 6px;"></i>
                            <div class="font-weight-semibold text-dark font-size-sm">Faculty mentors</div>
                            <div class="font-size-xs text-muted mt-1 tabular-num">{{ $roleBreakdown['teacher'] ?? 0 }} teachers</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?tab=parents" class="am-shortcut-card">
                            <i class="icon-home4" style="font-size: 24px; color: #059669; display: block; margin-bottom: 6px;"></i>
                            <div class="font-weight-semibold text-dark font-size-sm">Parent logins</div>
                            <div class="font-size-xs text-muted mt-1 tabular-num">{{ $roleBreakdown['parent'] ?? 0 }} families</div>
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('account_manager.credentials') }}?tab=staff" class="am-shortcut-card">
                            <i class="icon-shield-check" style="font-size: 24px; color: #181613; display: block; margin-bottom: 6px;"></i>
                            <div class="font-weight-semibold text-dark font-size-sm">Staff &amp; Officers</div>
                            <div class="font-size-xs text-muted mt-1 tabular-num">{{ ($roleBreakdown['admin'] ?? 0) + ($roleBreakdown['accountant'] ?? 0) + ($roleBreakdown['librarian'] ?? 0) + ($roleBreakdown['principal'] ?? 0) }} officers</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Recent Telemetry Operations --}}
    <div class="am-card p-4" id="amActivityPane">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #E5DFD5 !important; gap: 12px; flex-wrap: wrap;">
            <div>
                <h2 class="font-size-base font-weight-semibold text-dark mb-0.5">Recent credential operations</h2>
                <div class="font-size-xs text-muted">Real-time ledger of identity provisioning, password resets, and role assignments.</div>
            </div>
            <a href="{{ route('account_manager.audit_log') }}" class="btn am-btn-secondary">
                <span>View full audit log</span>
                <i class="icon-arrow-right5 ml-1"></i>
            </a>
        </div>

        @forelse($recentOps as $op)
            @php
                $badgeClass = match($op->action) {
                    'created', 'reactivated' => 'status-badge-success',
                    'password_reset'         => 'status-badge-warning',
                    'deactivated'            => 'status-badge-danger',
                    default                  => 'status-badge-neutral'
                };
            @endphp
            <div class="d-flex align-items-center justify-content-between p-2.5 rounded mb-2" style="background: #FAF8F5; border: 1px solid #E5DFD5;">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <span class="status-badge {{ $badgeClass }}">
                        {{ ucfirst(str_replace('_', ' ', $op->action)) }}
                    </span>
                    <div>
                        <div class="font-weight-semibold text-dark font-size-sm">{{ $op->target_user_name ?? 'Institutional User' }}</div>
                        <div class="font-size-xs text-muted">{{ ucfirst(str_replace('_', ' ', $op->target_user_type)) }}</div>
                    </div>
                </div>
                <div class="font-size-xs text-muted tabular-num">{{ $op->created_at->diffForHumans() }}</div>
            </div>
        @empty
            <div class="text-center py-4 text-muted font-size-xs">No recent identity operations recorded in this session.</div>
        @endforelse
    </div>

</div>

<script>
    function switchAmTab(tab, btn) {
        document.querySelectorAll('.am-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const ov = document.getElementById('amOverviewPane');
        const ce = document.getElementById('amCensusPane');
        const ac = document.getElementById('amActivityPane');

        if (tab === 'overview') {
            if (ov) ov.style.display = 'flex';
            if (ce) ce.style.display = 'flex';
            if (ac) ac.style.display = 'block';
        } else if (tab === 'census') {
            if (ov) ov.style.display = 'none';
            if (ce) ce.style.display = 'flex';
            if (ac) ac.style.display = 'none';
        } else if (tab === 'activity') {
            if (ov) ov.style.display = 'none';
            if (ce) ce.style.display = 'none';
            if (ac) ac.style.display = 'block';
        }
    }
</script>
@endsection
