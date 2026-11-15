@extends('layouts.master')
@section('page_title', 'Manage Credentials')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Live Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FEE2E2; border-color: #EF4444; color: #991B1B; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-warning2 mr-1"></i> Error!</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher & Student Portals) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Manage Credentials
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Identity Directory Management &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">{{ $users->total() }} Records in Scope</span>
                @if($selectedSchool)
                    <span class="badge badge-light-blue ml-1" style="font-size: 11px;">{{ $selectedSchool->name }}</span>
                @else
                    <span class="badge ml-1" style="background: #FAF6F0; color: #10223D; border: 1px solid #ECE4D8; font-size: 11px;">All Client Organizations</span>
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onclick="document.getElementById('createCredModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-user-plus mr-1 text-warning"></i> Create Credential
            </button>
            <button type="button" onclick="document.getElementById('bulkCreateModal').style.display='flex'" class="btn btn-gold-student font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-users2 mr-1"></i> Bulk Generate
            </button>
            <a href="{{ route('account_manager.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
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
                    <div class="font-weight-bold text-dark font-size-sm">Access &amp; Identity Governance Console</div>
                    <div class="font-size-xs text-muted">Direct lifecycle management for institutional logins: single user provisioning, instant emergency password resets, credential overrides, and batch bulk creation.</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold shadow-sm" onclick="copyAllVisibleEmails()" title="Copy all currently filtered emails to clipboard" style="border-radius: 8px; font-size: 12px; border: 1.5px solid #ECE4D8; background: #FFFFFF; color: #10223D;">
                <i class="icon-copy3 mr-1 text-warning"></i> Copy Filtered Emails
            </button>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Find Anyone Fast:</strong> Type any name, email, or click a role button</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>1-Click Auto-Reset:</strong> Instantly generates a safe temporary password</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Copy Anywhere:</strong> Click any email, phone, or password to copy it</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Quick Tips
            </span>
        </div>
    </div>

    <!-- Interactive Filter & Search Bar (Card matching Teacher Panel) -->
    <div class="teacher-card p-3 mb-4">
        <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between" style="gap: 12px;">
            {{-- Instant Role Tabs --}}
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <button type="button" class="instant-filter-pill active" onclick="filterByRole('all', this)">
                    All Cadres ({{ $users->count() }})
                </button>
                <button type="button" class="instant-filter-pill" onclick="filterByRole('student', this)">
                    Students
                </button>
                <button type="button" class="instant-filter-pill" onclick="filterByRole('teacher', this)">
                    Teachers
                </button>
                <button type="button" class="instant-filter-pill" onclick="filterByRole('parent', this)">
                    Parents
                </button>
                <button type="button" class="instant-filter-pill" onclick="filterByRole('principal', this)">
                    Principals
                </button>
                <button type="button" class="instant-filter-pill" onclick="filterByRole('school_owner', this)">
                    Proprietors
                </button>
            </div>

            {{-- Live Instant Search & School Switcher --}}
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <div class="position-relative" style="min-width: 250px;">
                    <i class="icon-search4 position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #8C7863; font-size: 13px;"></i>
                    <input type="text" id="liveUserSearchInput" onkeyup="instantSearchUsers()" placeholder="Instant live filter (name, email, role)..." class="form-control" style="padding-left: 34px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px;">
                </div>
                <form method="GET" class="d-flex align-items-center" style="margin: 0;">
                    <select name="school_id" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                        <option value="">All Schools</option>
                        @foreach($schools as $sc)
                        <option value="{{ $sc->id }}" {{ $selectedSchoolId==$sc->id?'selected':'' }}>{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </div>

    <!-- Credentials Table Card (Matches Student & Teacher Portal Table Design) -->
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div class="d-flex align-items-center">
                <i class="icon-vcard mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Registered Institutional Accounts
                </h5>
            </div>
            <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                {{ $users->total() }} Total Accounts
            </span>
        </div>
        <div class="table-responsive">
            <table class="table student-table table-hover mb-0" id="credentialsMasterTable">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">User Identity</th>
                        <th style="padding: 12px 18px;">Institutional Role</th>
                        <th style="padding: 12px 18px;">Contact Phone</th>
                        <th style="padding: 12px 18px;">Enrolled Date</th>
                        <th style="padding: 12px 18px; text-align: right;">Credential Controls</th>
                    </tr>
                </thead>
                <tbody id="credentialsTableBody">
                    @forelse($users as $user)
                    @php
                    $roleBadges = [
                        'school_owner' => ['#FEF3C7','#92400E'],
                        'admin'        => ['#10223D','#FFFFFF'],
                        'principal'    => ['#4E0D1B','#FAF6F0'],
                        'teacher'      => ['#D1FAE5','#065F46'],
                        'accountant'   => ['#FEE2E2','#991B1B'],
                        'librarian'    => ['#E0F2FE','#0369A1'],
                        'student'      => ['#FAF6F0','#4E0D1B'],
                        'parent'       => ['#FCE7F3','#9D174D']
                    ];
                    $rb = $roleBadges[$user->user_type] ?? ['#F1F5F9','#475569'];
                    @endphp
                    <tr class="user-data-row" data-role="{{ strtolower($user->user_type) }}" data-search="{{ strtolower($user->name . ' ' . $user->email . ' ' . $user->phone . ' ' . $user->user_type) }}">
                        <td style="padding: 14px 18px;">
                            <div class="d-flex align-items-center" style="gap: 12px;">
                                <div style="width: 40px; height: 40px; background: rgba(78, 13, 27, 0.08); border: 1.5px solid rgba(213, 175, 98, 0.4); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #4E0D1B; font-weight: 800; font-size: 15px;">
                                    {{ strtoupper(substr($user->name,0,1)) }}
                                </div>
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $user->name }}</div>
                                    <div class="d-flex align-items-center copy-hover-badge" onclick="copyToClipboard('{{ $user->email }}', 'Email Address')" title="Click to copy email" style="font-size: 12px; color: #8C7863; gap: 4px; cursor: pointer;">
                                        <span>{{ $user->email }}</span>
                                        <i class="icon-copy3 font-size-xs text-muted"></i>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-3 py-1 font-weight-bold" style="background: {{ $rb[0] }}; color: {{ $rb[1] }}; border-radius: 6px; font-size: 11px; text-transform: capitalize; border: 1px solid rgba(78, 13, 27, 0.1);">
                                {{ str_replace('_',' ',$user->user_type) }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px; font-size: 12.5px; color: #64748B;">
                            @if($user->phone)
                                <span class="copy-hover-badge" onclick="copyToClipboard('{{ $user->phone }}', 'Phone Number')" title="Click to copy phone" style="cursor: pointer;">
                                    {{ $user->phone }} <i class="icon-copy3 font-size-xs text-muted ml-1"></i>
                                </span>
                            @else
                                &mdash;
                            @endif
                        </td>
                        <td style="padding: 14px 18px; font-size: 12.5px; color: #8C7863;">
                            {{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}
                        </td>
                        <td style="padding: 14px 18px; text-align: right;">
                            <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-xs btn-navy-teacher font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px;" title="Auto-generate new password & copy">
                                    <i class="icon-flash mr-1 text-warning"></i> Auto-Reset
                                </button>
                                <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-xs btn-outline-dark font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px; border-color: #ECE4D8; background: #FFFFFF; color: #10223D;" title="Set specific password">
                                    <i class="icon-key2 mr-1 text-primary"></i> Set Password
                                </button>
                                <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}')" class="btn btn-xs font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px; background: #FFFDF8; border: 1px solid #D5AF62; color: #10223D;">
                                    <i class="icon-pencil5 mr-1" style="color: #D5AF62;"></i> Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5" style="color: #8C7863; font-size: 13.5px;">No user credentials found matching selected filters.</td>
                    </tr>
                    @endforelse

                    {{-- Dynamic Empty State Row for Live Search & Filter --}}
                    <tr id="noSearchMatchesRow" style="display: none;">
                        <td colspan="5" class="text-center py-5">
                            <div style="width: 48px; height: 48px; background: rgba(78, 13, 27, 0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; color: #4E0D1B;">
                                <i class="icon-search4" style="font-size: 20px;"></i>
                            </div>
                            <div style="color: #10223D; font-weight: 700; font-size: 15px; margin-bottom: 4px;">
                                No accounts found matching "<span id="noMatchQueryText"></span>"
                            </div>
                            <div style="color: #8C7863; font-size: 12.5px; margin-bottom: 12px;">
                                Check your spelling, or switch to a different role filter tab above.
                            </div>
                            <button type="button" onclick="clearLiveFilter()" class="btn btn-sm btn-navy-teacher font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 6px 14px;">
                                <i class="icon-cross2 mr-1"></i> Clear Search
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #ECE4D8 !important; background: #FFFDF8;">
            <div class="font-size-xs text-muted">Showing page {{ $users->currentPage() }} of {{ $users->lastPage() }}</div>
            <div>{{ $users->withQueryString()->links() }}</div>
        </div>
    </div>
</div>

{{-- AUTO-RESET RESULT MODAL --}}
<div id="forceResetResult" onclick="closeModalOnBackdrop(event, this)" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated p-4 p-md-5 text-center shadow-lg" style="width: 100%; max-width: 440px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF;">
        <div style="width: 56px; height: 56px; background: #E8F5E9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #2E7D32;">
            <i class="icon-checkmark2" style="font-size: 26px;"></i>
        </div>
        <h4 class="font-weight-bold mb-1" style="color: #10223D; font-size: 18px;">Password Reset Successful</h4>
        <div id="frUserInfo" style="font-size: 13px; color: #64748B; margin-bottom: 16px;"></div>
        
        <div style="background: #FAF6F0; border: 1.5px solid #ECE4D8; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
            <div style="font-size: 11px; font-weight: 700; color: #4E0D1B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Temporary Password</div>
            <div id="frPassword" style="font-size: 22px; font-weight: 800; color: #10223D; letter-spacing: 2px; font-family: monospace;"></div>
        </div>

        <div class="d-flex" style="gap: 10px; margin-bottom: 16px;">
            <button type="button" id="copyCredPayloadBtn" onclick="copyGeneratedCredentials()" class="btn btn-navy-teacher flex-grow-1" style="padding: 10px; font-size: 13px; border-radius: 10px;">
                <i class="icon-copy3 mr-1 text-warning"></i> Copy Details
            </button>
            <button type="button" onclick="shareCredentialsViaWhatsApp()" class="btn btn-outline-success font-weight-bold" style="padding: 10px 14px; font-size: 13px; border-radius: 10px; border-color: #22C55E;">
                <i class="icon-bubbles mr-1"></i> WhatsApp
            </button>
            <button type="button" onclick="document.getElementById('forceResetResult').style.display='none'" class="btn btn-outline-dark" style="padding: 10px 18px; font-size: 13px; border-radius: 10px; border-color: #ECE4D8; color: #10223D;">
                Done
            </button>
        </div>

        <div style="font-size: 11.5px; color: #DC2626;">&bull; User will be required to change this password on next login.</div>
    </div>
</div>

{{-- MANUAL RESET MODAL --}}
<div id="manualResetModal" onclick="closeModalOnBackdrop(event, this)" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 440px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Password Override</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Set New Password</h4>
            </div>
            <button type="button" onclick="document.getElementById('manualResetModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <div id="manualResetUserName" style="font-size: 13px; color: #64748B; margin-bottom: 18px;">Target: <strong style="color: #10223D;"></strong></div>
            <form id="manualResetForm" method="POST">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">New Password (Min 8 Characters)</label>
                    <input type="password" name="password" required minlength="8" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-4">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Confirm Password</label>
                    <input type="password" name="password_confirmation" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                    <i class="icon-key mr-1 text-warning"></i> Confirm Password
                </button>
            </form>
        </div>
    </div>
</div>

{{-- EDIT MODAL --}}
<div id="editModal" onclick="closeModalOnBackdrop(event, this)" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 460px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Account Details</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Edit Credential</h4>
            </div>
            <button type="button" onclick="document.getElementById('editModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <form id="editForm" method="POST">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Full Name</label>
                    <input type="text" name="name" id="editName" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Email Address</label>
                    <input type="email" name="email" id="editEmail" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-4">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Contact Phone</label>
                    <input type="text" name="phone" id="editPhone" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                    <i class="icon-checkmark-circle2 mr-1 text-warning"></i> Update Credential
                </button>
            </form>
        </div>
    </div>
</div>

{{-- CREATE CREDENTIAL MODAL --}}
<div id="createCredModal" onclick="closeModalOnBackdrop(event, this)" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 520px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; max-height: 90vh; overflow-y: auto;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0; border-radius: 18px 18px 0 0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Access Provisioning</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Create New Credential</h4>
            </div>
            <button type="button" onclick="document.getElementById('createCredModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <form method="POST" action="{{ route('account_manager.credentials.create') }}">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">School Organization</label>
                    <select name="school_id" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        <option value="">Select school…</option>
                        @foreach($schools as $sc)
                        <option value="{{ $sc->id }}" {{ $selectedSchoolId==$sc->id?'selected':'' }}>{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Institutional Cadre / Role</label>
                    <select name="user_type" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        <option value="">Select role…</option>
                        @foreach($roles as $r)
                        <option value="{{ $r }}">{{ ucfirst(str_replace('_',' ',$r)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Full Legal Name</label>
                    <input type="text" name="name" required placeholder="e.g. Eleanor Vance" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Official Email</label>
                    <input type="email" name="email" required placeholder="user@institution.edu" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Phone (Optional)</label>
                    <input type="text" name="phone" placeholder="+91 98765 43210" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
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
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                    <i class="icon-user-plus mr-1 text-warning"></i> Provision User
                </button>
            </form>
        </div>
    </div>
</div>

{{-- BULK CREATE MODAL (with CSV Export & Copy) --}}
<div id="bulkCreateModal" onclick="closeModalOnBackdrop(event, this)" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 520px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">Batch Provisioning</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Bulk Credential Generator</h4>
            </div>
            <button type="button" onclick="document.getElementById('bulkCreateModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <div style="background: #FFFDF8; border: 1.5px solid #D5AF62; border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; font-size: 12.5px; color: #10223D; line-height: 1.5;">
                <i class="icon-flash mr-1 text-warning"></i> Generates multiple student/staff accounts with auto-generated secure passwords. Copy or download CSV immediately.
            </div>
            
            {{-- Results Area --}}
            <div id="bulkResultContainer" style="display: none; margin-bottom: 20px;">
                <div id="bulkResult" style="background: #FAF6F0; border: 1.5px solid #ECE4D8; border-radius: 10px; padding: 14px; max-height: 180px; overflow-y: auto; font-family: monospace; font-size: 12px; color: #10223D; margin-bottom: 10px;"></div>
                <div class="d-flex" style="gap: 8px;">
                    <button type="button" onclick="copyBulkCredentials()" class="btn btn-sm btn-navy-teacher flex-grow-1" style="font-size: 12px; padding: 8px; border-radius: 8px;">
                        <i class="icon-copy3 mr-1 text-warning"></i> Copy All
                    </button>
                    <button type="button" onclick="downloadBulkCSV()" class="btn btn-sm btn-gold-student flex-grow-1" style="font-size: 12px; padding: 8px; border-radius: 8px;">
                        <i class="icon-file-download mr-1"></i> Download CSV
                    </button>
                </div>
            </div>
            
            <div class="mb-3">
                <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">School Organization</label>
                <select id="bulkSchoolId" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    <option value="">Select school…</option>
                    @foreach($schools as $sc)
                    <option value="{{ $sc->id }}" {{ $selectedSchoolId==$sc->id?'selected':'' }}>{{ $sc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-6">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Role</label>
                    <select id="bulkRole" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        @foreach($roles as $r)
                        <option value="{{ $r }}">{{ ucfirst(str_replace('_',' ',$r)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Count (Max 100)</label>
                    <input type="number" id="bulkCount" min="1" max="100" value="5" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
            </div>
            <div class="mb-4">
                <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Name Prefix</label>
                <input type="text" id="bulkPrefix" placeholder="e.g. Student" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
            </div>
            <button id="bulkSubmitBtn" onclick="submitBulk()" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                <i class="icon-users2 mr-1 text-warning"></i> Generate Batch Credentials
            </button>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
let lastGeneratedCreds = null;
let lastBulkCreated = [];

// Floating Toast Notification
function showLumoraToast(msg, icon = 'icon-checkmark4') {
    const container = document.getElementById('lumoraToastContainer');
    const toast = document.createElement('div');
    toast.className = 'lumora-toast';
    toast.innerHTML = `<i class="${icon} text-warning"></i> <span>${msg}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px) scale(0.95)';
        setTimeout(() => toast.remove(), 300);
    }, 3200);
}

// 1-Click Clipboard Copy
function copyToClipboard(text, label = 'Text') {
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

function copyGeneratedCredentials() {
    if (!lastGeneratedCreds) return;
    const text = `Lumora Login Credentials:\nName: ${lastGeneratedCreds.user_name}\nEmail: ${lastGeneratedCreds.user_email}\nTemporary Password: ${lastGeneratedCreds.temp_password}\nPortal URL: ${window.location.origin}/login`;
    copyToClipboard(text, 'Full Credentials');
}

function shareCredentialsViaWhatsApp() {
    if (!lastGeneratedCreds) return;
    const msg = encodeURIComponent(`Hello ${lastGeneratedCreds.user_name},\nYour school portal access credentials have been initialized:\nPortal: ${window.location.origin}/login\nUsername / Email: ${lastGeneratedCreds.user_email}\nTemporary Password: ${lastGeneratedCreds.temp_password}\nPlease log in and update your password.`);
    window.open(`https://api.whatsapp.com/send?text=${msg}`, '_blank');
}

function closeModalOnBackdrop(e, modalEl) {
    if (e.target === modalEl) {
        modalEl.style.display = 'none';
    }
}

function closeAllModals() {
    ['forceResetResult', 'manualResetModal', 'editModal', 'createCredModal', 'bulkCreateModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
}

// Global Escape Key Listener for butter-smooth UX
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllModals();
    }
});

let currentRoleFilter = 'all';

// Combined Filter: Role + Search Query
function filterByRole(role, btn) {
    currentRoleFilter = role;
    document.querySelectorAll('.instant-filter-pill').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    applyCombinedFilters();
}

function instantSearchUsers() {
    applyCombinedFilters();
}

function clearLiveFilter() {
    const input = document.getElementById('liveUserSearchInput');
    if (input) input.value = '';
    currentRoleFilter = 'all';
    document.querySelectorAll('.instant-filter-pill').forEach(b => b.classList.remove('active'));
    const allPill = document.querySelector('.instant-filter-pill');
    if (allPill) allPill.classList.add('active');
    applyCombinedFilters();
    showLumoraToast('Filters cleared — showing all accounts');
}

function applyCombinedFilters() {
    const query = (document.getElementById('liveUserSearchInput').value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.user-data-row');
    let visibleCount = 0;

    rows.forEach(r => {
        const matchesRole = (currentRoleFilter === 'all' || r.dataset.role === currentRoleFilter);
        const matchesSearch = (!query || (r.dataset.search && r.dataset.search.indexOf(query) !== -1));
        if (matchesRole && matchesSearch) {
            r.style.display = '';
            visibleCount++;
        } else {
            r.style.display = 'none';
        }
    });

    const noMatchesRow = document.getElementById('noSearchMatchesRow');
    if (noMatchesRow) {
        if (visibleCount === 0 && rows.length > 0) {
            noMatchesRow.style.display = '';
            const querySpan = document.getElementById('noMatchQueryText');
            if (querySpan) {
                querySpan.textContent = query || (currentRoleFilter !== 'all' ? currentRoleFilter : 'current filter');
            }
        } else {
            noMatchesRow.style.display = 'none';
        }
    }
}

function copyAllVisibleEmails() {
    const rows = document.querySelectorAll('.user-data-row');
    const emails = [];
    rows.forEach(r => {
        if (r.style.display !== 'none') {
            const badge = r.querySelector('.copy-hover-badge span');
            if (badge && badge.textContent) {
                emails.push(badge.textContent.trim());
            }
        }
    });
    if (!emails.length) {
        showLumoraToast('No visible accounts matching filter');
        return;
    }
    copyToClipboard(emails.join(', '), `${emails.length} Filtered Emails`);
}

function openForceReset(userId, userName) {
    fetch('/account-manager/credentials/' + userId + '/force-reset', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            lastGeneratedCreds = data;
            document.getElementById('frUserInfo').textContent = 'User: ' + data.user_name + ' (' + data.user_email + ')';
            document.getElementById('frPassword').textContent = data.temp_password;
            document.getElementById('forceResetResult').style.display = 'flex';
            showLumoraToast(`New password generated for ${data.user_name}`);
        } else {
            alert('Error: ' + data.msg);
        }
    })
    .catch(() => alert('Request failed. Please try again.'));
}

function openManualReset(userId, userName) {
    document.getElementById('manualResetUserName').querySelector('strong').textContent = userName;
    document.getElementById('manualResetForm').action = '/account-manager/credentials/' + userId + '/reset-password';
    document.getElementById('manualResetModal').style.display = 'flex';
}

function openEditModal(userId, name, email, phone) {
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editPhone').value = phone;
    document.getElementById('editForm').action = '/account-manager/credentials/' + userId + '/update';
    document.getElementById('editModal').style.display = 'flex';
}

function submitBulk() {
    const schoolId = document.getElementById('bulkSchoolId').value;
    const role     = document.getElementById('bulkRole').value;
    const count    = document.getElementById('bulkCount').value;
    const prefix   = document.getElementById('bulkPrefix').value;

    if (!schoolId || !role || !count || !prefix) {
        alert('Please fill all fields.');
        return;
    }

    document.getElementById('bulkSubmitBtn').textContent = 'Generating…';
    document.getElementById('bulkSubmitBtn').disabled = true;

    fetch('/account-manager/credentials/bulk-create', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ school_id: schoolId, user_type: role, count, name_prefix: prefix })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            lastBulkCreated = data.created;
            let html = '<strong>' + data.count + ' accounts created successfully:</strong><br><br>';
            data.created.forEach(u => { html += '📧 ' + u.email + ' &nbsp;|&nbsp; 🔑 ' + u.password + '<br>'; });
            const el = document.getElementById('bulkResult');
            el.innerHTML = html;
            document.getElementById('bulkResultContainer').style.display = 'block';
            showLumoraToast(`${data.count} accounts provisioned!`);
        } else {
            alert('Error: ' + JSON.stringify(data));
        }
        document.getElementById('bulkSubmitBtn').textContent = 'Generate Batch Credentials';
        document.getElementById('bulkSubmitBtn').disabled = false;
    });
}

function copyBulkCredentials() {
    if (!lastBulkCreated.length) return;
    let text = "Lumora Provisioned Accounts:\nEmail\tPassword\n";
    lastBulkCreated.forEach(u => { text += `${u.email}\t${u.password}\n`; });
    copyToClipboard(text, 'All Batch Credentials');
}

function downloadBulkCSV() {
    if (!lastBulkCreated.length) return;
    let csv = "Name,Email,Temporary_Password,Role\n";
    lastBulkCreated.forEach(u => { csv += `"${u.name}","${u.email}","${u.password}","${u.user_type}"\n`; });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `lumora_credentials_batch_${Date.now()}.csv`;
    a.click();
    showLumoraToast('CSV Download initiated');
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const roleParam = params.get('role');
    if (roleParam) {
        const matchingBtn = document.querySelector(`.instant-filter-pill[onclick*="'${roleParam}'"]`);
        if (matchingBtn) {
            filterByRole(roleParam, matchingBtn);
        }
    }
});
</script>
@endsection
