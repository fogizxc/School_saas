@extends('layouts.master')
@section('page_title', 'Organizations')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Floating Real-World Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                School Organizations
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Campus &amp; Academy Directory &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">{{ $schools->total() }} Organizations Registered</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('super_admin.schools.create') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus-circle2 mr-1 text-warning"></i> Onboard School
            </a>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Academy Registry &amp; Multi-Tenant Licensing Governance</div>
                    <div class="font-size-xs text-muted">Global directory of registered educational institutions, license tier assignments, student enrollment headroom, and tenancy isolation status.</div>
                </div>
            </div>
            <a href="{{ route('software_owner.subscriptions') }}" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; border: 1.5px solid #ECE4D8; background: #FFFFFF; color: #10223D;">
                <i class="icon-cash3 mr-1 text-warning"></i> Subscriptions Ledger &rarr;
            </a>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Quick Search:</strong> Find any school by name or code</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Direct Entry:</strong> Click "Enter" to switch into any school workspace</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>License Control:</strong> Suspend or activate institutions anytime</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Academy Directory Guide
            </span>
        </div>
    </div>

    <!-- Filters Toolbar Card (Matches Teacher Card) -->
    <div class="teacher-card p-3 mb-4">
        <form method="GET" class="d-flex flex-wrap align-items-center" style="gap: 10px; margin: 0;">
            <div class="position-relative" style="flex: 1; min-width: 220px;">
                <i class="icon-search4 position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #8C7863; font-size: 12px;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, code, email…" class="form-control" style="padding-left: 32px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF;">
            </div>
            
            <select name="status" class="form-control" style="width: auto; min-width: 140px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach(['active','suspended','trial','inactive'] as $s)
                <option value="{{ $s }}" {{ request('status')==$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>

            <select name="plan" class="form-control" style="width: auto; min-width: 140px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                <option value="">All Plans</option>
                @foreach(['starter','growth','premium','mega','ultimate','enterprise'] as $plan)
                <option value="{{ $plan }}" {{ request('plan')==$plan?'selected':'' }}>{{ ucfirst($plan) }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-navy-teacher font-weight-bold px-3" style="border-radius: 10px; height: 38px; font-size: 13px;">
                <i class="icon-search4 mr-1"></i> Filter
            </button>
            @if(request()->hasAny(['search', 'status', 'plan']))
            <a href="{{ route('software_owner.organizations') }}" class="btn btn-outline-dark font-weight-bold px-3" style="border-radius: 10px; height: 38px; font-size: 13px; line-height: 24px; border-color: #ECE4D8; color: #8C7863; background: #FFFFFF;">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Organizations Grid (Teacher-Cards) -->
    <div class="row">
        @forelse($schools as $school)
        @php
        $statusBadges = [
            'active'    => ['background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7;'],
            'suspended' => ['background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA;'],
            'trial'     => ['background: #FFFDF8; color: #B45309; border: 1px solid #D5AF62;'],
            'inactive'  => ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;'],
        ];
        $sb = $statusBadges[$school->status] ?? ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;'];
        $daysLeft = $school->daysLeftInSubscription();
        @endphp
        <div class="col-md-6 col-xl-4 mb-4">
            <div class="teacher-card p-4 h-100 d-flex flex-column position-relative">
                {{-- Header --}}
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <div style="width: 46px; height: 46px; background: rgba(78, 13, 27, 0.08); border: 1.5px solid rgba(213, 175, 98, 0.4); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #4E0D1B; font-weight: 800; font-size: 18px;">
                            {{ strtoupper(substr($school->name,0,1)) }}
                        </div>
                        <div>
                            <div style="font-size: 15px; font-weight: 700; color: #10223D; line-height: 1.3;">{{ $school->name }}</div>
                            <div class="copy-hover-badge d-inline-flex align-items-center mt-1" onclick="copyToClipboard('{{ $school->code }}', 'School Code')" title="Click to copy school code" style="font-size: 11.5px; color: #8C7863; gap: 4px; cursor: pointer;">
                                <span>Code: <strong>{{ $school->code }}</strong></span>
                                <i class="icon-copy3 font-size-xs text-muted"></i>
                            </div>
                        </div>
                    </div>
                    <span class="badge px-2 py-1 font-weight-bold" style="{{ $sb[0] }} border-radius: 6px; font-size: 10.5px; text-transform: uppercase;">
                        {{ $school->status }}
                    </span>
                </div>

                {{-- Stats Row --}}
                <div class="row text-center mb-3 py-2 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8; margin: 0;">
                    <div class="col-4">
                        <div style="font-size: 17px; font-weight: 800; color: #10223D;">{{ $school->users_count ?? 0 }}</div>
                        <div style="font-size: 10.5px; font-weight: 600; color: #8C7863; text-transform: uppercase;">Users</div>
                    </div>
                    <div class="col-4" style="border-left: 1px solid #ECE4D8; border-right: 1px solid #ECE4D8;">
                        <div style="font-size: 17px; font-weight: 800; color: #4E0D1B;">{{ $school->student_records_count ?? 0 }}</div>
                        <div style="font-size: 10.5px; font-weight: 600; color: #8C7863; text-transform: uppercase;">Students</div>
                    </div>
                    <div class="col-4">
                        <div style="font-size: 17px; font-weight: 800; color: #B45309;">{{ $school->my_classes_count ?? 0 }}</div>
                        <div style="font-size: 10.5px; font-weight: 600; color: #8C7863; text-transform: uppercase;">Classes</div>
                    </div>
                </div>

                {{-- Plan + Expiry --}}
                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span style="font-size: 12px; color: #64748B;">License Tier</span>
                        <span class="badge px-3 py-1 font-weight-bold" style="background: rgba(213, 175, 98, 0.15); color: #762E42; border: 1px solid rgba(213, 175, 98, 0.3); border-radius: 6px; font-size: 11px; text-transform: capitalize;">
                            {{ $school->subscription_plan }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span style="font-size: 12px; color: #64748B;">Valid Until</span>
                        <span style="font-size: 12px; font-weight: 700; color: {{ $daysLeft < 14 ? '#DC2626' : '#10223D' }};">
                            {{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M Y').' ('.$daysLeft.'d left)' : 'Lifetime / Active' }}
                        </span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="d-flex mt-auto pt-2" style="gap: 8px;">
                    <a href="{{ route('super_admin.schools.switch', $school->id) }}" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="flex: 1; font-size: 12px; border-radius: 8px; padding: 7px 12px;">
                        <i class="icon-enter3 mr-1 text-warning"></i> Enter
                    </a>
                    <a href="{{ route('super_admin.schools.edit', $school->id) }}" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="flex: 1; font-size: 12px; border-radius: 8px; padding: 7px 12px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;">
                        <i class="icon-pencil5 mr-1 text-warning"></i> Edit
                    </a>
                    @if($school->status === 'active')
                    <form method="POST" action="{{ route('software_owner.schools.suspend', $school) }}" style="flex: 1;">
                        @csrf
                        <button type="submit" onclick="return confirm('Suspend institutional license for {{ addslashes($school->name) }}?')" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="width: 100%; font-size: 12px; border-radius: 8px; padding: 7px 12px; border-color: #FECACA; color: #991B1B; background: #FFF;">
                            <i class="icon-warning2 mr-1"></i> Suspend
                        </button>
                    </form>
                    @else
                    <form method="POST" action="{{ route('software_owner.schools.activate', $school) }}" style="flex: 1;">
                        @csrf
                        <button type="submit" class="btn btn-sm font-weight-bold shadow-sm" style="width: 100%; font-size: 12px; border-radius: 8px; padding: 7px 12px; background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7;">
                            <i class="icon-checkmark2 mr-1"></i> Activate
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="teacher-card p-5 text-center">
                <i class="icon-office" style="font-size: 48px; display: block; margin-bottom: 16px; color: #D5AF62;"></i>
                <h5 class="font-weight-bold text-dark mb-1">No organizations match current filters</h5>
                <p class="text-muted font-size-sm mb-3">Adjust your search parameters or register a new client educational institution.</p>
                <a href="{{ route('super_admin.schools.create') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px;">
                    <i class="icon-plus-circle2 mr-1 text-warning"></i> Onboard New School
                </a>
            </div>
        </div>
        @endforelse
    </div>

    <div class="mt-2">{{ $schools->withQueryString()->links() }}</div>
</div>
@endsection

@section('scripts')
<script>
    function showLumoraToast(msg) {
        var container = document.getElementById('lumoraToastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'lumora-toast';
        toast.innerHTML = '<i class="icon-checkmark4 text-warning"></i> ' + msg;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function() { toast.remove(); }, 300);
        }, 2600);
    }

    function copyToClipboard(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(function() {
            showLumoraToast(label + ' copied to clipboard');
        }).catch(function() {
            showLumoraToast('Copied: ' + text);
        });
    }
</script>
@endsection
