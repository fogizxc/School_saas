@extends('layouts.master')
@section('page_title', 'Access & Credentials')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Floating Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Updated:</span> {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FEE2E2; border-color: #EF4444; color: #991B1B; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> Alert:</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Platform Access &amp; Credentials
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Sovereign Credential Desk &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">{{ $schoolOwners->count() }} School Owners</span>
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">{{ $managers->count() }} Account Managers</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('software_owner.onboard') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #10223D; color: #FAF6F0;">
                <i class="icon-plus-circle2 mr-1 text-warning"></i> + Onboard School (Unified)
            </a>
            <button type="button" onclick="document.getElementById('createSOModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #10223D; color: #FAF6F0;">
                <i class="icon-certificate mr-1 text-warning"></i> + School Owner
            </button>
            <button type="button" onclick="document.getElementById('createAMModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #4E0D1B; color: #FAF6F0;">
                <i class="icon-user-lock mr-1 text-warning"></i> + Account Manager
            </button>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Security Model Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #10223D !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 28px; color: #10223D;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Two-Tier High Security Access Governance</div>
                    <div class="font-size-xs text-muted" style="max-width: 820px; line-height: 1.5;">
                        <strong>SaaS Owner Exclusivity:</strong> You alone create and manage the passwords for <strong>School Owners</strong> (proprietors) and <strong>Account Managers</strong>. 
                        Account Managers are strictly prohibited from modifying School Owners, ensuring zero credential hijacking. The Account Manager only generates operational passwords for faculty, staff, and students.
                    </div>
                </div>
            </div>
            <a href="{{ route('software_owner.audit_log') }}" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; border: 1.5px solid #ECE4D8; background: #FFFFFF; color: #10223D;">
                <i class="icon-history mr-1 text-warning"></i> Audit Log &rarr;
            </a>
        </div>
    </div>

    <!-- Dual Tab Selector -->
    <div class="d-flex align-items-center mb-4" style="gap: 10px; border-bottom: 2px solid #ECE4D8; padding-bottom: 8px;">
        <button type="button" id="tabBtnSchoolOwners" onclick="switchCredentialTab('school_owners')" class="btn font-weight-bold px-3 py-2" style="border-radius: 10px; font-size: 13px; background: #10223D; color: #FAF6F0; border: 1.5px solid #10223D;">
            <i class="icon-certificate mr-1 text-warning"></i> School Owners ({{ $schoolOwners->count() }})
        </button>
        <button type="button" id="tabBtnAccountManagers" onclick="switchCredentialTab('account_managers')" class="btn font-weight-bold px-3 py-2" style="border-radius: 10px; font-size: 13px; background: #FAF6F0; color: #10223D; border: 1.5px solid #ECE4D8;">
            <i class="icon-user-lock mr-1 text-warning"></i> Account Managers ({{ $managers->count() }})
        </button>
    </div>

    <!-- ═════════════════════════════════════════════════════════════════════ -->
    <!-- TAB 1: SCHOOL OWNERS                                                -->
    <!-- ═════════════════════════════════════════════════════════════════════ -->
    <div id="schoolOwnersSection">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                <i class="icon-stars mr-1 text-warning"></i> Institutional School Owners (Proprietors &amp; Chancellors)
            </h5>
            <span class="text-muted font-size-xs">Highest campus authority &bull; Managed exclusively by SaaS Owner</span>
        </div>

        <div class="row mb-4">
            @forelse($schoolOwners as $so)
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="teacher-card p-4 h-100 d-flex flex-column position-relative" style="border-top: 3px solid #D5AF62;">
                    <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                        <div style="width: 46px; height: 46px; background: rgba(213, 175, 98, 0.15); border: 1.5px solid #D5AF62; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #10223D; font-weight: 800; font-size: 18px;">
                            <i class="icon-certificate text-warning" style="font-size: 20px;"></i>
                        </div>
                        <div>
                            <div style="font-size: 15px; font-weight: 700; color: #10223D;">{{ $so->name }}</div>
                            <div class="copy-hover-badge d-inline-flex align-items-center mt-1" onclick="copyToClipboard('{{ $so->email }}', 'School Owner Email')" title="Click to copy email" style="font-size: 12px; color: #8C7863; gap: 4px; cursor: pointer;">
                                <span>{{ $so->email }}</span>
                                <i class="icon-copy3 font-size-xs text-muted"></i>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 py-2 px-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                        <div style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #8C7863; letter-spacing: 0.5px;">Institutional Authority Over</div>
                        <div style="font-size: 13.5px; font-weight: 700; color: #10223D; margin-top: 2px;">{{ $so->school->name ?? 'Unassigned Campus' }}</div>
                    </div>

                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <span style="font-size: 12px; color: #64748B;">Contact Phone</span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #10223D;">{{ $so->phone ?: 'Not provided' }}</span>
                    </div>

                    {{-- Actions --}}
                    <div class="d-flex mt-auto pt-2" style="gap: 8px;">
                        <button type="button" onclick="openResetModal({{ $so->id }}, '{{ addslashes($so->name) }}', 'school_owner')" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="flex: 1; font-size: 12px; border-radius: 8px; padding: 7px 12px;">
                            <i class="icon-key2 mr-1 text-warning"></i> Reset Pass
                        </button>
                        <form method="POST" action="{{ route('software_owner.school_owners.toggle', $so) }}" style="flex: 1;">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="width: 100%; font-size: 12px; border-radius: 8px; padding: 7px 12px; border-color: #ECE4D8; color: #10223D; background: #FFF;">
                                <i class="icon-power-switch2 mr-1"></i> Toggle Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="teacher-card p-5 text-center">
                    <i class="icon-certificate" style="font-size: 48px; display: block; margin-bottom: 16px; color: #D5AF62;"></i>
                    <h5 class="font-weight-bold text-dark mb-1">No School Owners Provisioned Yet</h5>
                    <p class="text-muted font-size-sm mb-3">Create credentials for the paying institution's proprietor or chancellor.</p>
                    <button type="button" onclick="document.getElementById('createSOModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px;">
                        <i class="icon-plus2 mr-1 text-warning"></i> Create School Owner
                    </button>
                </div>
            </div>
            @endforelse
        </div>
    </div>

    <!-- ═════════════════════════════════════════════════════════════════════ -->
    <!-- TAB 2: ACCOUNT MANAGERS                                             -->
    <!-- ═════════════════════════════════════════════════════════════════════ -->
    <div id="accountManagersSection" style="display: none;">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                <i class="icon-user-lock mr-1 text-warning"></i> Commissioned Account Managers
            </h5>
            <span class="text-muted font-size-xs">Operations officers managing faculty, staff, and student credentials</span>
        </div>

        <div class="row mb-4">
            @forelse($managers as $mgr)
            <div class="col-md-6 col-xl-4 mb-4">
                <div class="teacher-card p-4 h-100 d-flex flex-column position-relative" style="border-top: 3px solid #4E0D1B;">
                    <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                        <div style="width: 46px; height: 46px; background: rgba(78, 13, 27, 0.08); border: 1.5px solid rgba(213, 175, 98, 0.4); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #4E0D1B; font-weight: 800; font-size: 18px;">
                            <i class="icon-key2" style="font-size: 18px;"></i>
                        </div>
                        <div>
                            <div style="font-size: 15px; font-weight: 700; color: #10223D;">{{ $mgr->name }}</div>
                            <div class="copy-hover-badge d-inline-flex align-items-center mt-1" onclick="copyToClipboard('{{ $mgr->email }}', 'Account Manager Email')" title="Click to copy email" style="font-size: 12px; color: #8C7863; gap: 4px; cursor: pointer;">
                                <span>{{ $mgr->email }}</span>
                                <i class="icon-copy3 font-size-xs text-muted"></i>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 py-2 px-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                        <div style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #8C7863; letter-spacing: 0.5px;">Assigned School Scope</div>
                        <div style="font-size: 13.5px; font-weight: 700; color: #10223D; margin-top: 2px;">{{ $mgr->school->name ?? 'All Client Organizations' }}</div>
                    </div>

                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <span style="font-size: 12px; color: #64748B;">Commissioned On</span>
                        <span style="font-size: 12.5px; font-weight: 600; color: #10223D;">{{ $mgr->created_at ? $mgr->created_at->format('d M Y') : 'Active' }}</span>
                    </div>

                    {{-- Actions --}}
                    <div class="d-flex mt-auto pt-2" style="gap: 8px;">
                        <button type="button" onclick="openResetModal({{ $mgr->id }}, '{{ addslashes($mgr->name) }}', 'account_manager')" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="flex: 1; font-size: 12px; border-radius: 8px; padding: 7px 12px;">
                            <i class="icon-key2 mr-1 text-warning"></i> Reset Pass
                        </button>
                        <form method="POST" action="{{ route('software_owner.account_managers.toggle', $mgr) }}" style="flex: 1;">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" style="width: 100%; font-size: 12px; border-radius: 8px; padding: 7px 12px; border-color: #ECE4D8; color: #10223D; background: #FFF;">
                                <i class="icon-power-switch2 mr-1"></i> Toggle Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="teacher-card p-5 text-center">
                    <i class="icon-user-tie" style="font-size: 48px; display: block; margin-bottom: 16px; color: #D5AF62;"></i>
                    <h5 class="font-weight-bold text-dark mb-1">No Account Managers Provisioned</h5>
                    <p class="text-muted font-size-sm mb-3">Create your first credential officer to delegate school credential management.</p>
                    <button type="button" onclick="document.getElementById('createAMModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px;">
                        <i class="icon-user-plus mr-1 text-warning"></i> Create Account Manager
                    </button>
                </div>
            </div>
            @endforelse
        </div>
    </div>

    {{-- RECENT AUDIT LOG --}}
    @if($recentLogs->isNotEmpty())
    <div class="teacher-card p-0 overflow-hidden mb-4">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Recent High-Level Security Operations
                </h5>
            </div>
        </div>
        <div class="p-3">
            @foreach($recentLogs as $log)
            <div class="d-flex align-items-center justify-content-between p-2 mb-1 rounded" style="background: #FFFDF8; border: 1px solid #ECE4D8;">
                <div style="font-size: 13.5px; color: #10223D;">
                    <strong>{{ $log->performer->name ?? 'System' }}</strong> 
                    <span class="badge px-2 py-0 mx-1 font-size-xs" style="background: rgba(213, 175, 98, 0.15); color: #762E42; border-radius: 6px;">{{ $log->action }}</span>
                    <strong>{{ $log->target_user_name }}</strong>
                    <span class="badge badge-light font-size-xs ml-1">{{ ucwords(str_replace('_',' ', $log->target_user_type)) }}</span>
                </div>
                <div style="font-size: 11.5px; color: #8C7863;">{{ $log->created_at ? $log->created_at->diffForHumans() : 'Recently' }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

{{-- Create School Owner Modal --}}
<div id="createSOModal" onclick="if(event.target === this) this.style.display='none'" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 500px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #D5AF62; letter-spacing: 0.6px;">Institutional Governor</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Create School Owner Credential</h4>
            </div>
            <button type="button" onclick="document.getElementById('createSOModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <form method="POST" action="{{ route('software_owner.school_owners.create') }}">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Full Legal Name</label>
                    <input type="text" name="name" required placeholder="e.g. Sir Arthur Wellesley" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Official Email</label>
                    <input type="email" name="email" required placeholder="owner@institution.edu" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Contact Phone</label>
                    <input type="text" name="phone" placeholder="+91 98765 43210" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Institution / Campus</label>
                    <select name="school_id" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        <option value="">Select institution…</option>
                        @foreach($schools as $sc)
                        <option value="{{ $sc->id }}">{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row mb-4">
                    <div class="col-6">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Password</label>
                        <input type="password" name="password" required minlength="8" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    </div>
                    <div class="col-6">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Confirm Password</label>
                        <input type="password" name="password_confirmation" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    </div>
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px; background: #10223D;">
                    <i class="icon-certificate mr-1 text-warning"></i> Provision School Owner
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Create Account Manager Modal --}}
<div id="createAMModal" onclick="if(event.target === this) this.style.display='none'" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 500px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Operations Lead</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Create Account Manager</h4>
            </div>
            <button type="button" onclick="document.getElementById('createAMModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <form method="POST" action="{{ route('software_owner.account_managers.create') }}">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. Vikramaditya Sen" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Email Address</label>
                    <input type="email" name="email" required placeholder="manager@platform.lumora.edu" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Phone (Optional)</label>
                    <input type="text" name="phone" placeholder="+91 98765 43210" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Assigned School Scope (Optional)</label>
                    <select name="school_id" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        <option value="">All Client Organizations</option>
                        @foreach($schools as $sc)
                        <option value="{{ $sc->id }}">{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row mb-4">
                    <div class="col-6">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Password</label>
                        <input type="password" name="password" required minlength="8" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    </div>
                    <div class="col-6">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Confirm Password</label>
                        <input type="password" name="password_confirmation" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    </div>
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px; background: #4E0D1B;">
                    <i class="icon-user-lock mr-1 text-warning"></i> Commission Account Manager
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Unified Reset Password Modal --}}
<div id="resetCredentialModal" onclick="if(event.target === this) this.style.display='none'" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 420px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Credential Override</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Reset Password</h4>
            </div>
            <button type="button" onclick="document.getElementById('resetCredentialModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <div id="resetTargetName" style="font-size: 13px; color: #64748B; margin-bottom: 20px;">Target: <strong style="color: #10223D;"></strong></div>
            <form id="resetCredentialForm" method="POST">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">New Password</label>
                    <input type="password" name="password" required minlength="8" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-4">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                    <i class="icon-key2 mr-1 text-warning"></i> Confirm Password Override
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function switchCredentialTab(tab) {
    var soSec = document.getElementById('schoolOwnersSection');
    var amSec = document.getElementById('accountManagersSection');
    var soBtn = document.getElementById('tabBtnSchoolOwners');
    var amBtn = document.getElementById('tabBtnAccountManagers');

    if (tab === 'school_owners') {
        soSec.style.display = 'block';
        amSec.style.display = 'none';
        soBtn.style.background = '#10223D';
        soBtn.style.color = '#FAF6F0';
        soBtn.style.borderColor = '#10223D';
        amBtn.style.background = '#FAF6F0';
        amBtn.style.color = '#10223D';
        amBtn.style.borderColor = '#ECE4D8';
    } else {
        soSec.style.display = 'none';
        amSec.style.display = 'block';
        amBtn.style.background = '#4E0D1B';
        amBtn.style.color = '#FAF6F0';
        amBtn.style.borderColor = '#4E0D1B';
        soBtn.style.background = '#FAF6F0';
        soBtn.style.color = '#10223D';
        soBtn.style.borderColor = '#ECE4D8';
    }
}

function openResetModal(userId, userName, role) {
    document.getElementById('resetCredentialModal').style.display = 'flex';
    document.querySelector('#resetTargetName strong').textContent = userName + ' (' + (role === 'school_owner' ? 'School Owner' : 'Account Manager') + ')';
    if (role === 'school_owner') {
        document.getElementById('resetCredentialForm').action = '/software-owner/school-owners/' + userId + '/reset-password';
    } else {
        document.getElementById('resetCredentialForm').action = '/software-owner/account-managers/' + userId + '/reset-password';
    }
}

// Global Escape Key Listener for Modals
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const m1 = document.getElementById('createAMModal');
        const m2 = document.getElementById('createSOModal');
        const m3 = document.getElementById('resetCredentialModal');
        if (m1) m1.style.display = 'none';
        if (m2) m2.style.display = 'none';
        if (m3) m3.style.display = 'none';
    }
});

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
