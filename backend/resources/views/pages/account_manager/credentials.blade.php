@extends('layouts.master')
@section('page_title', 'Manage Credentials')

@section('content')
<style>
    .cred-container {
        max-width: 1440px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Helvetica, Arial, sans-serif;
        color: #181613;
    }
    .cred-title {
        font-size: 22px;
        font-weight: 600;
        letter-spacing: -0.015em;
        color: #181613;
        line-height: 1.25;
    }
    .cred-meta {
        font-size: 13px;
        color: #636059;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .cred-meta-divider {
        color: #D3CDC1;
    }
    .tabular-num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .cred-card {
        background: #FFFFFF;
        border: 1px solid #E5DFD5;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        position: relative;
    }
    .cred-btn-primary {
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
    .cred-btn-primary:hover {
        background: #2E2B27;
        border-color: #2E2B27;
    }
    .cred-btn-secondary {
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
    .cred-btn-secondary:hover {
        background: #FAF8F5;
        border-color: #B8B2A7;
    }
    .cred-btn-tertiary {
        background: transparent;
        border: 1px solid transparent;
        color: #636059 !important;
        font-size: 13px;
        font-weight: 500;
        border-radius: 8px;
        padding: 8px 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 150ms ease;
    }
    .cred-btn-tertiary:hover {
        background: #FAF8F5;
        color: #181613 !important;
    }
    .cadre-tab {
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        color: #636059;
        font-size: 13.5px;
        font-weight: 500;
        padding: 10px 18px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 150ms ease;
        text-decoration: none !important;
    }
    .cadre-tab:hover {
        color: #181613;
        background: #FAF8F5;
    }
    .cadre-tab.active {
        color: #181613;
        border-bottom-color: #181613;
        font-weight: 600;
        background: #FFFFFF;
    }
    .cadre-count {
        background: #F0ECE4;
        color: #4A4740;
        font-size: 11px;
        font-weight: 600;
        border-radius: 10px;
        padding: 2px 7px;
    }
    .cadre-tab.active .cadre-count {
        background: #181613;
        color: #FFFFFF;
    }
    .cred-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .cred-table thead th {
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
    .cred-table tbody td {
        padding: 12px 16px;
        font-size: 13px;
        color: #2E2B27;
        border-bottom: 1px solid #F0ECE4;
        vertical-align: middle;
    }
    .cred-table tbody tr:hover td {
        background: #FAF8F5;
    }
    .cred-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #F0ECE4;
        color: #181613;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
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
    .ward-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #FAF8F5;
        border: 1px solid #E5DFD5;
        border-radius: 4px;
        padding: 2px 6px;
        font-size: 11px;
        margin-right: 4px;
        margin-bottom: 2px;
    }
    .modal-backdrop-custom {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1050;
        background: rgba(24, 22, 19, 0.45);
        backdrop-filter: blur(2px);
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .modal-box-custom {
        background: #FFFFFF;
        border: 1px solid #E5DFD5;
        border-radius: 12px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
        width: 100%;
        max-width: 560px;
        max-height: 92vh;
        overflow-y: auto;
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

<div class="cred-container pb-5">

    {{-- Toast Container --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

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
    @if(session('flash_info'))
        <div class="alert alert-info alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FAF8F5; border-color: #877E71; color: #181613; border-radius: 10px;">
            <i class="icon-info22 mr-2"></i>
            <span>{{ session('flash_info') }}</span>
        </div>
    @endif

    {{-- 1. Header Bar: Title, Context Meta & Primary Actions --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h1 class="cred-title mb-1">Manage Credentials</h1>
            <div class="cred-meta">
                <span>{{ date('l, M j, Y') }}</span>
                <span class="cred-meta-divider">&bull;</span>
                <span>Scope: {{ $selectedSchool ? $selectedSchool->name : 'All Client Organizations' }}</span>
                <span class="cred-meta-divider">&bull;</span>
                <span class="tabular-num font-weight-semibold text-dark">{{ $users->total() }}</span> records in scope
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @if($activeTab === 'teachers')
                <button type="button" onclick="openCreateTeacherModal()" class="btn cred-btn-primary">
                    <i class="icon-user-plus mr-1"></i>
                    <span>Add faculty member</span>
                </button>
            @elseif($activeTab === 'staff')
                <button type="button" onclick="openCreateStaffModal()" class="btn cred-btn-primary">
                    <i class="icon-user-plus mr-1"></i>
                    <span>Add administrative staff</span>
                </button>
            @elseif($activeTab === 'students')
                <a href="{{ route('account_manager.student_management') }}" class="btn cred-btn-primary">
                    <i class="icon-user-plus mr-1"></i>
                    <span>Enroll scholar</span>
                </a>
                <button type="button" onclick="openBulkCreateModal()" class="btn cred-btn-secondary">
                    <i class="icon-users2 mr-1"></i>
                    <span>Bulk generate</span>
                </button>
            @else
                <button type="button" onclick="openCreateCredModal()" class="btn cred-btn-primary">
                    <i class="icon-user-plus mr-1"></i>
                    <span>Create credential</span>
                </button>
            @endif

            <button type="button" onclick="openCommunicationSettingsModal('smtp')" class="btn cred-btn-secondary" title="Configure school SMTP email, App Password, and WhatsApp BYOK">
                <i class="icon-cog3 mr-1"></i>
                <span>Email SMTP &amp; WhatsApp Setup</span>
                @if($selectedSchool?->isSmtpConfigured())
                    <span class="badge ml-1" style="background: #E8F5E9; color: #1E6B24; font-size: 10px;">Active</span>
                @else
                    <span class="badge ml-1" style="background: #FFF8E1; color: #8C6D07; font-size: 10px;">Setup</span>
                @endif
            </button>
            <button type="button" onclick="openCreateCredModal()" class="btn cred-btn-secondary" title="Universal provisioner">
                <i class="icon-shield-check mr-1"></i>
                <span>Universal provision</span>
            </button>
            <a href="{{ route('account_manager.dashboard') }}" class="btn cred-btn-tertiary">
                <i class="icon-arrow-left52 mr-1"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    {{-- 2. Four Dedicated Cadre Tabs --}}
    <div class="cred-card mb-4">
        <div class="d-flex align-items-center border-bottom px-2" style="border-color: #E5DFD5 !important; overflow-x: auto;">
            <a href="{{ route('account_manager.credentials', ['tab' => 'students', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'students' ? 'active' : '' }}">
                <i class="icon-graduation font-size-sm"></i>
                <span>Students & scholars</span>
                <span class="cadre-count tabular-num">{{ $studentCount }}</span>
            </a>
            <a href="{{ route('account_manager.credentials', ['tab' => 'teachers', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'teachers' ? 'active' : '' }}">
                <i class="icon-user-tie font-size-sm"></i>
                <span>Faculty & teachers</span>
                <span class="cadre-count tabular-num">{{ $teacherCount }}</span>
            </a>
            <a href="{{ route('account_manager.credentials', ['tab' => 'parents', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'parents' ? 'active' : '' }}">
                <i class="icon-users4 font-size-sm"></i>
                <span>Parents & guardians</span>
                <span class="cadre-count tabular-num">{{ $parentCount }}</span>
            </a>
            <a href="{{ route('account_manager.credentials', ['tab' => 'staff', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'staff' ? 'active' : '' }}">
                <i class="icon-briefcase font-size-sm"></i>
                <span>Administrative staff</span>
                <span class="cadre-count tabular-num">{{ $staffCount }}</span>
            </a>
            <a href="{{ route('account_manager.credentials', ['tab' => 'history', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'history' ? 'active' : '' }}">
                <i class="icon-history font-size-sm"></i>
                <span>Dispatch history</span>
                <span class="cadre-count tabular-num">{{ $dispatchHistoryCount }}</span>
            </a>
            <a href="{{ route('account_manager.credentials', ['tab' => 'all', 'school_id' => $selectedSchoolId]) }}" class="cadre-tab {{ $activeTab === 'all' ? 'active' : '' }}">
                <i class="icon-list font-size-sm"></i>
                <span>All records</span>
            </a>
        </div>

        {{-- Interactive Filter & Live Search Bar inside Card --}}
        <div class="p-3">
            <form method="GET" action="{{ route('account_manager.credentials') }}" class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between" style="gap: 12px;">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">

                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    {{-- Class / Section Filter (for Students) --}}
                    @if($activeTab === 'students' || $activeTab === 'all')
                        <select name="class_id" class="form-control form-control-sm" style="width: auto; border-radius: 8px; border: 1px solid #E5DFD5;" onchange="this.form.submit()">
                            <option value="">All standard classes</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if($activeTab === 'history')
                        <select name="channel" class="form-control form-control-sm" style="width: auto; border-radius: 8px; border: 1px solid #E5DFD5;" onchange="this.form.submit()">
                            <option value="">All delivery channels</option>
                            <option value="whatsapp" {{ request('channel') == 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                            <option value="email" {{ request('channel') == 'email' ? 'selected' : '' }}>Email</option>
                            <option value="zip_export" {{ request('channel') == 'zip_export' ? 'selected' : '' }}>ZIP Archive</option>
                        </select>
                        <select name="status" class="form-control form-control-sm" style="width: auto; border-radius: 8px; border: 1px solid #E5DFD5;" onchange="this.form.submit()">
                            <option value="">All statuses</option>
                            <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent / Delivered</option>
                            <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed / Error</option>
                        </select>
                    @endif

                    <div class="position-relative" style="min-width: 260px;">
                        <i class="icon-search4 position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #8A867E; font-size: 13px;"></i>
                        <input type="text" name="search" value="{{ request('search') }}" id="liveUserSearchInput" onkeyup="instantSearchUsers()" placeholder="{{ $activeTab === 'history' ? 'Search recipient, ward name, adm no...' : 'Search name, email, phone, code...' }}" class="form-control form-control-sm" style="padding-left: 32px; border-radius: 8px; border: 1px solid #E5DFD5; height: 36px;">
                    </div>
                    @if(request()->filled('search') || request()->filled('class_id') || request()->filled('channel') || request()->filled('status'))
                        <a href="{{ route('account_manager.credentials', ['tab' => $activeTab, 'school_id' => $selectedSchoolId]) }}" class="btn cred-btn-tertiary">Clear</a>
                    @endif
                </div>

                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @if($activeTab === 'teachers')
                        <a href="{{ route('account_manager.student_management.export_faculty_matrix') }}" class="btn cred-btn-secondary py-1.5">
                            <i class="icon-file-download mr-1"></i> Staffing matrix (CSV)
                        </a>
                    @endif
                    @if($activeTab === 'students' || $activeTab === 'history')
                        <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId, 'class_id' => request('class_id')]) }}" class="btn cred-btn-secondary py-1.5 font-size-xs" title="1-Click download credentials zip archive (All)">
                            <i class="icon-file-zip mr-1"></i> ZIP (All)
                        </a>
                        <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId, 'class_id' => request('class_id'), 'only_unsent' => 1]) }}" class="btn cred-btn-secondary py-1.5 font-size-xs" title="Download ZIP only for scholars never emailed/WhatsApped">
                            <i class="icon-file-zip mr-1"></i> ZIP (Unsent)
                        </a>
                    @endif
                    <button type="button" class="btn cred-btn-secondary py-1.5" onclick="copyAllVisibleEmails()" title="Copy email addresses on this page">
                        <i class="icon-copy3 mr-1"></i> Copy emails
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Explanatory Architecture Banner for Parents Tab --}}
    @if($activeTab === 'parents')
        <div class="p-3 mb-4 d-flex align-items-start" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 10px; gap: 12px;">
            <i class="icon-info22 text-muted mt-0.5" style="font-size: 16px;"></i>
            <div class="font-size-xs text-muted">
                <strong class="text-dark font-weight-semibold">Automated Multi-Ward Linking:</strong> When adding a second or third child to any class using the same parent phone or email, the system automatically binds the new student to this existing guardian profile. Parents log in once and toggle between all siblings from their family portal.
            </div>
        </div>
    @endif

    {{-- 3. Cadre Master Table OR Dispatch History --}}
    @if($activeTab === 'history')
        {{-- Metric Cards --}}
        <div class="row mb-3">
            <div class="col-6 col-md-3 mb-2">
                <div class="cred-card p-3">
                    <div class="font-size-xs text-muted text-uppercase" style="letter-spacing: 0.5px;">Total Dispatched</div>
                    <div class="font-size-lg font-weight-bold tabular-num mt-1">{{ $dispatchHistoryCount }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="cred-card p-3">
                    <div class="font-size-xs text-muted text-uppercase" style="letter-spacing: 0.5px;">WhatsApp Sent</div>
                    <div class="font-size-lg font-weight-bold tabular-num mt-1" style="color: #128C7E;">{{ $whatsappSentCount }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="cred-card p-3">
                    <div class="font-size-xs text-muted text-uppercase" style="letter-spacing: 0.5px;">Email Delivered</div>
                    <div class="font-size-lg font-weight-bold tabular-num mt-1" style="color: #181613;">{{ $emailSentCount }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="cred-card p-3">
                    <div class="font-size-xs text-muted text-uppercase" style="letter-spacing: 0.5px;">1-Click ZIP Archives</div>
                    <div class="font-size-lg font-weight-bold tabular-num mt-1" style="color: #181613;">{{ $zipExportCount }}</div>
                </div>
            </div>
        </div>

        {{-- Dispatch Actions Bar inside History --}}
        <div class="p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 10px; gap: 12px;">
            <div>
                <span class="font-weight-semibold text-dark font-size-sm">Pending Credential Queue:</span>
                <span class="text-muted font-size-xs ml-1">
                    <strong class="text-dark tabular-num">{{ $whatsappUnsentCount }}</strong> scholars pending WhatsApp &bull;
                    <strong class="text-dark tabular-num">{{ $emailUnsentCount }}</strong> scholars pending Email
                </span>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <form action="{{ route('account_manager.credentials.dispatch_whatsapp') }}" method="POST" class="d-inline" onsubmit="return confirm('Dispatch credentials to all unsent father mobile numbers via WhatsApp?');">
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                    <button type="submit" class="btn cred-btn-secondary font-size-xs py-1.5 px-3" style="border-color: #25D366; color: #128C7E !important;">
                        <i class="icon-phone-wave mr-1" style="color: #25D366;"></i> Dispatch WhatsApp ({{ $whatsappUnsentCount }} unsent)
                    </button>
                </form>
                <form action="{{ route('account_manager.credentials.dispatch_email') }}" method="POST" class="d-inline" onsubmit="return confirm('Dispatch dual-access credentials email to all unsent parents in the background?');">
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                    <button type="submit" class="btn cred-btn-secondary font-size-xs py-1.5 px-3">
                        <i class="icon-envelop5 mr-1"></i> Dispatch Email ({{ $emailUnsentCount }} unsent)
                    </button>
                </form>
                <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId]) }}" class="btn cred-btn-primary font-size-xs py-1.5 px-3">
                    <i class="icon-file-zip mr-1"></i> Download ZIP (All)
                </a>
                <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId, 'only_unsent' => 1]) }}" class="btn cred-btn-secondary font-size-xs py-1.5 px-3">
                    <i class="icon-file-zip mr-1"></i> ZIP (Unsent Only)
                </a>
            </div>
        </div>

        {{-- History Audit Table --}}
        <div class="cred-card overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="cred-table mb-0">
                    <thead>
                        <tr>
                            <th>Dispatched at</th>
                            <th>Channel</th>
                            <th>Scholar / Ward</th>
                            <th>Class & section</th>
                            <th>Recipient & destination</th>
                            <th>Status</th>
                            <th>Operator</th>
                            <th>Summary / Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($historyRecords as $item)
                            <tr>
                                <td class="font-size-xs text-muted tabular-num text-nowrap">
                                    <div class="font-weight-semibold text-dark">{{ $item->dispatched_at ? $item->dispatched_at->format('d M Y, h:i A') : $item->created_at->format('d M Y, h:i A') }}</div>
                                    <div>{{ $item->dispatched_at ? $item->dispatched_at->diffForHumans() : $item->created_at->diffForHumans() }}</div>
                                </td>
                                <td>
                                    @if($item->channel === 'whatsapp')
                                        <span class="status-badge" style="background: #E8F5E9; color: #128C7E; border: 1px solid #C8E6C9;">
                                            <i class="icon-phone-wave mr-1"></i> WhatsApp
                                        </span>
                                    @elseif($item->channel === 'email')
                                        <span class="status-badge" style="background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;">
                                            <i class="icon-envelop5 mr-1"></i> Email
                                        </span>
                                    @else
                                        <span class="status-badge" style="background: #F3E8FF; color: #6B21A8; border: 1px solid #E9D5FF;">
                                            <i class="icon-file-zip mr-1"></i> ZIP Archive
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->studentUser)
                                        <div class="font-weight-semibold text-dark">{{ $item->studentUser->name }}</div>
                                        <div class="font-size-xs text-muted font-family-monospace">Adm: {{ $item->studentRecord?->adm_no ?: ($item->studentUser->code ?: 'N/A') }}</div>
                                    @else
                                        <span class="font-size-xs text-muted">All Batch Scholars</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->studentRecord?->my_class)
                                        <span class="status-badge status-badge-neutral">
                                            {{ $item->studentRecord->my_class->name }} &bull; Sec {{ $item->studentRecord->section?->name ?? 'A' }}
                                        </span>
                                    @else
                                        <span class="font-size-xs text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-weight-semibold text-dark font-size-xs">{{ $item->recipient_name ?: 'Parent / Guardian' }}</div>
                                    <div class="font-size-xs text-muted tabular-num">{{ $item->recipient_contact }}</div>
                                </td>
                                <td>
                                    @if($item->status === 'sent')
                                        <span class="status-badge status-badge-success">
                                            <i class="icon-checkmark4 mr-1"></i> Sent
                                        </span>
                                    @elseif($item->status === 'queued')
                                        <span class="status-badge status-badge-warning">
                                            <i class="icon-spinner4 mr-1"></i> Queued
                                        </span>
                                    @else
                                        <span class="status-badge status-badge-danger" title="{{ $item->error_message }}">
                                            <i class="icon-cross2 mr-1"></i> Failed
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-size-xs text-dark font-weight-semibold">{{ $item->dispatchedBy?->name ?? 'System' }}</div>
                                    <div class="font-size-xs text-muted">{{ $item->batch_id ?: 'Direct' }}</div>
                                </td>
                                <td>
                                    @if($item->error_message)
                                        <span class="font-size-xs text-danger">{{ \Illuminate\Support\Str::limit($item->error_message, 45) }}</span>
                                    @else
                                        <span class="font-size-xs text-muted">{{ \Illuminate\Support\Str::limit($item->message_preview, 50) ?: 'Credentials dispatched successfully.' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted font-size-xs">
                                    No credential dispatches recorded yet for this school. Use the buttons above to transmit credentials.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(is_object($historyRecords) && method_exists($historyRecords, 'hasPages') && $historyRecords->hasPages())
                <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #E5DFD5 !important;">
                    <div class="font-size-xs text-muted">Showing page <span class="tabular-num">{{ $historyRecords->currentPage() }}</span> of <span class="tabular-num">{{ $historyRecords->lastPage() }}</span></div>
                    <div>{{ $historyRecords->withQueryString()->links() }}</div>
                </div>
            @endif
        </div>

    @else
        {{-- CADRE MASTER TABLE (Students, Teachers, Parents, Staff, All) --}}
        @if($activeTab === 'students')
            {{-- Parent Credential Distribution Hub --}}
            <div class="p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 10px; gap: 12px;">
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <span class="font-weight-semibold text-dark font-size-sm">Parent Credential Distribution Hub</span>
                        <span class="badge badge-pill font-size-xs" style="background: #ECE7E0; color: #181613;">Send-once deduplication active</span>
                        @if($selectedSchool?->isSmtpConfigured())
                            <button type="button" onclick="openCommunicationSettingsModal('smtp')" class="badge badge-pill font-size-xs border-0" style="background: #E8F5E9; color: #1E6B24; cursor: pointer;" title="Click to edit School Email SMTP">
                                <i class="icon-checkmark4 mr-0.5"></i> SMTP: {{ $selectedSchool->smtp_email }}
                            </button>
                        @else
                            <button type="button" onclick="openCommunicationSettingsModal('smtp')" class="badge badge-pill font-size-xs border-0" style="background: #FFF8E1; color: #8C6D07; cursor: pointer;" title="Add your School Email & App Password to send emails">
                                <i class="icon-cog3 mr-0.5"></i> Configure School Email SMTP
                            </button>
                        @endif
                    </div>
                    <div class="font-size-xs text-muted mt-1">
                        <strong>Student Login:</strong> Email + DOB (DDMMYYYY) &bull;
                        <strong>Parent Login:</strong> Phone No + Par@6-digits (Existing parents keep existing password). Pre-sent recipients are skipped automatically.
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <form action="{{ route('account_manager.credentials.dispatch_whatsapp') }}" method="POST" class="d-inline" onsubmit="return confirm('Dispatch portal credentials via WhatsApp automation to all unsent father mobile numbers?');">
                        @csrf
                        <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                        @if(request('class_id'))
                            <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                        @endif
                        <button type="submit" class="btn cred-btn-secondary font-size-xs py-1.5 px-3" style="border-color: #25D366; color: #128C7E !important;" title="Send WhatsApp to father mobile">
                            <i class="icon-phone-wave mr-1" style="color: #25D366;"></i>
                            Send WhatsApp ({{ $whatsappUnsentCount }} unsent)
                        </button>
                    </form>

                    <form action="{{ route('account_manager.credentials.dispatch_email') }}" method="POST" class="d-inline" onsubmit="return confirm('Dispatch automated dual-access credentials email to all unsent parent emails from your configured School SMTP?');">
                        @csrf
                        <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                        @if(request('class_id'))
                            <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                        @endif
                        <button type="submit" class="btn cred-btn-secondary font-size-xs py-1.5 px-3" title="Send credentials email using your School SMTP">
                            <i class="icon-envelop5 mr-1"></i>
                            Send Email ({{ $emailUnsentCount }} unsent)
                        </button>
                    </form>

                    <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId, 'class_id' => request('class_id')]) }}" class="btn cred-btn-primary font-size-xs py-1.5 px-3" title="Download all active scholars CSV, Print Slips HTML & per-class folders">
                        <i class="icon-file-zip mr-1"></i>
                        1-Click ZIP (All)
                    </a>

                    <a href="{{ route('account_manager.credentials.download_zip', ['school_id' => $selectedSchoolId, 'class_id' => request('class_id'), 'only_unsent' => 1]) }}" class="btn cred-btn-secondary font-size-xs py-1.5 px-3" title="Download ZIP strictly for scholars not yet sent via WA/Email">
                        <i class="icon-file-zip mr-1"></i>
                        ZIP (Unsent Only)
                    </a>
                </div>
            </div>
        @endif

        <div class="cred-card overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="cred-table mb-0" id="credentialsMasterTable">
                    <thead>
                        <tr>
                            @if($activeTab === 'students')
                                <th>Scholar identity</th>
                                <th>Class & section</th>
                                <th>Parent / guardian link</th>
                                <th>Admission number</th>
                                <th>Dispatch status</th>
                                <th class="text-right">Actions</th>
                            @elseif($activeTab === 'teachers')
                                <th>Faculty identity</th>
                                <th>Staff code</th>
                                <th>Class teacher of</th>
                                <th>Subjects assigned</th>
                                <th class="text-right">Actions</th>
                            @elseif($activeTab === 'parents')
                                <th>Guardian identity</th>
                                <th>Login phone / ID</th>
                                <th>Enrolled wards (single login)</th>
                                <th>Email address</th>
                                <th class="text-right">Actions</th>
                            @elseif($activeTab === 'staff')
                                <th>Officer identity</th>
                                <th>Administrative role</th>
                                <th>Staff code</th>
                                <th>Contact phone</th>
                                <th class="text-right">Actions</th>
                            @else
                                <th>User identity</th>
                                <th>Role cadre</th>
                                <th>Contact phone</th>
                                <th>Enrolled date</th>
                                <th class="text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="credentialsTableBody">
                        @forelse($users as $user)
                            @php
                                $sr = $user->student_record;
                                $stf = $user->staff_record;
                                $searchBlob = strtolower($user->name . ' ' . $user->email . ' ' . $user->phone . ' ' . $user->user_type . ' ' . ($sr?->adm_no ?? '') . ' ' . ($user->code ?? ''));
                            @endphp
                            <tr class="user-data-row" data-role="{{ strtolower($user->user_type) }}" data-search="{{ $searchBlob }}">

                                {{-- CADRE SPECIFIC RENDERING --}}
                                @if($activeTab === 'students')
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 10px;">
                                            <div class="cred-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                            <div>
                                                <div class="font-weight-semibold text-dark">{{ $user->name }}</div>
                                                <div class="font-size-xs text-muted" onclick="copyToClipboard('{{ $user->email }}', 'Login Email')" style="cursor: pointer;" title="Click to copy student Login ID (Email)">
                                                    Login: {{ $user->email }}
                                                </div>
                                                @if($user->dob)
                                                    <div class="font-size-xs text-muted tabular-num">DOB Pass: {{ date('dmY', strtotime($user->dob)) }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-badge-neutral">
                                            {{ $sr?->my_class?->name ?? 'Standard Class' }} &bull; Sec {{ $sr?->section?->name ?? 'A' }}
                                        </span>
                                        @if($sr?->roll_number)
                                            <div class="font-size-xs text-muted mt-0.5">Roll: <span class="tabular-num font-weight-semibold">{{ $sr->roll_number }}</span></div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sr?->my_parent)
                                            <div class="font-weight-semibold text-dark font-size-xs">{{ $sr->my_parent->name }}</div>
                                            <div class="font-size-xs text-muted tabular-num">{{ $sr->my_parent->phone ?: ($sr->father_phone ?: 'No phone') }}</div>
                                        @else
                                            <div class="font-size-xs text-muted">{{ $sr?->father_name ?: 'Guardian on record' }}</div>
                                            @if($sr?->father_phone)
                                                <div class="font-size-xs text-muted tabular-num">{{ $sr->father_phone }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        <span class="font-family-monospace font-size-xs font-weight-semibold text-dark">{{ $sr?->adm_no ?: ($user->code ?: 'N/A') }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $dispatches = $sr?->credentialDispatches ?? collect();
                                            $waSent = $dispatches->where('channel', 'whatsapp')->where('status', 'sent')->sortByDesc('id')->first();
                                            $emSent = $dispatches->where('channel', 'email')->where('status', 'sent')->sortByDesc('id')->first();
                                        @endphp
                                        <div class="d-flex flex-column" style="gap: 4px;">
                                            <div>
                                                @if($waSent)
                                                    <span class="status-badge status-badge-success font-size-xs" title="Delivered {{ $waSent->dispatched_at?->format('d M Y, h:i A') }}">
                                                        <i class="icon-checkmark4 mr-0.5"></i> WA Sent ({{ $waSent->dispatched_at?->format('d M') }})
                                                    </span>
                                                @else
                                                    <span class="status-badge status-badge-neutral text-muted font-size-xs" style="border: 1px dashed #D3CDC1;">
                                                        WA Unsent
                                                    </span>
                                                @endif
                                            </div>
                                            <div>
                                                @if($emSent)
                                                    <span class="status-badge status-badge-indigo font-size-xs" title="Delivered {{ $emSent->dispatched_at?->format('d M Y, h:i A') }}">
                                                        <i class="icon-checkmark4 mr-0.5"></i> Email Sent ({{ $emSent->dispatched_at?->format('d M') }})
                                                    </span>
                                                @else
                                                    <span class="status-badge status-badge-neutral text-muted font-size-xs" style="border: 1px dashed #D3CDC1;">
                                                        Email Unsent
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center" style="gap: 4px;">
                                            @if($sr)
                                                <form action="{{ route('account_manager.credentials.dispatch_whatsapp') }}" method="POST" class="d-inline" title="Send WhatsApp credentials to father">
                                                    @csrf
                                                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                                                    <input type="hidden" name="student_record_id" value="{{ $sr->id }}">
                                                    <input type="hidden" name="force_resend" value="1">
                                                    <button type="submit" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" style="color: #128C7E !important; border-color: #25D366;">
                                                        <i class="icon-phone-wave"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('account_manager.credentials.dispatch_email') }}" method="POST" class="d-inline" title="Send credentials email to parent">
                                                    @csrf
                                                    <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                                                    <input type="hidden" name="student_record_id" value="{{ $sr->id }}">
                                                    <input type="hidden" name="force_resend" value="1">
                                                    <button type="submit" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" style="color: #1D4ED8 !important; border-color: #3B82F6;">
                                                        <i class="icon-envelop5"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" title="Auto-generate password & copy">
                                                <i class="icon-flash mr-1"></i> Reset
                                            </button>
                                            <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" title="Set specific password">
                                                <i class="icon-key mr-1"></i> Set
                                            </button>
                                            <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                                <i class="icon-pencil5 mr-1"></i> Edit
                                            </button>
                                        </div>
                                    </td>

                            @elseif($activeTab === 'teachers')
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="cred-avatar" style="background: #E8F5E9; color: #1E6B24;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                        <div>
                                            <div class="font-weight-semibold text-dark">{{ $user->name }}</div>
                                            <div class="font-size-xs text-muted" onclick="copyToClipboard('{{ $user->email }}', 'Email')" style="cursor: pointer;">
                                                {{ $user->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-family-monospace font-size-xs font-weight-semibold text-dark">{{ $user->code ?: ($stf?->code ?: 'TCH-' . $user->id) }}</span>
                                </td>
                                <td>
                                    @php
                                        $tSecs = $teacherSections[$user->id] ?? collect();
                                    @endphp
                                    @if($tSecs->isNotEmpty())
                                        @foreach($tSecs as $ts)
                                            <span class="ward-chip font-weight-semibold">{{ $ts->my_class?->name }}-{{ $ts->name }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted font-size-xs">Not class teacher</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $tSubs = $teacherSubjects[$user->id] ?? collect();
                                    @endphp
                                    @if($tSubs->isNotEmpty())
                                        @foreach($tSubs->take(2) as $sub)
                                            <span class="ward-chip">{{ $sub->name }} ({{ $sub->my_class?->name }})</span>
                                        @endforeach
                                        @if($tSubs->count() > 2)
                                            <span class="text-muted font-size-xs">+{{ $tSubs->count() - 2 }} more</span>
                                        @endif
                                    @else
                                        <span class="text-muted font-size-xs">No subjects mapped</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->phone }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" title="Auto-generate password & WhatsApp dispatch">
                                            <i class="icon-flash mr-1"></i> WhatsApp dispatch
                                        </button>
                                        <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-key mr-1"></i> Set
                                        </button>
                                        <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}', '{{ $user->user_type }}', '{{ addslashes($user->code ?: ($stf?->code ?? '')) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-pencil5 mr-1"></i> Edit
                                        </button>
                                    </div>
                                </td>

                            @elseif($activeTab === 'parents')
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="cred-avatar" style="background: #FAF8F5; color: #4A4740;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                        <div>
                                            <div class="font-weight-semibold text-dark">{{ $user->name }}</div>
                                            <div class="font-size-xs text-muted">Guardian Profile</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="tabular-num font-weight-semibold text-dark font-size-xs" onclick="copyToClipboard('{{ $user->phone ?: $user->username }}', 'Login ID')" style="cursor: pointer;">
                                        {{ $user->phone ?: ($user->username ?: 'No Phone') }} <i class="icon-copy3 font-size-xs text-muted ml-0.5"></i>
                                    </div>
                                    <div class="font-size-xs text-muted">Username: {{ $user->username }}</div>
                                </td>
                                <td>
                                    @php
                                        $wards = $parentWards[$user->id] ?? collect();
                                    @endphp
                                    @if($wards->isNotEmpty())
                                        @foreach($wards as $w)
                                            <span class="ward-chip">
                                                <strong>{{ $w->user?->name }}</strong> ({{ $w->my_class?->name }}-{{ $w->section?->name ?? 'A' }})
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-muted font-size-xs">No active wards linked</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-size-xs text-muted">{{ $user->email ?: 'N/A' }}</span>
                                </td>
                                <td class="text-right">
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->phone }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs" title="Auto-reset temporary password">
                                            <i class="icon-flash mr-1"></i> Reset
                                        </button>
                                        <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-key mr-1"></i> Set
                                        </button>
                                        <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}', '{{ $user->user_type }}', '{{ addslashes($user->code ?: ($stf?->code ?? '')) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-pencil5 mr-1"></i> Edit
                                        </button>
                                    </div>
                                </td>

                            @elseif($activeTab === 'staff')
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="cred-avatar" style="background: #F0ECE4; color: #181613;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                        <div>
                                            <div class="font-weight-semibold text-dark">{{ $user->name }}</div>
                                            <div class="font-size-xs text-muted" onclick="copyToClipboard('{{ $user->email }}', 'Email')" style="cursor: pointer;">
                                                {{ $user->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-badge-indigo">
                                        {{ ucfirst(str_replace('_', ' ', $user->user_type)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-family-monospace font-size-xs font-weight-semibold text-dark">{{ $user->code ?: ($stf?->code ?: 'STF-' . $user->id) }}</span>
                                </td>
                                <td>
                                    <span class="font-size-xs tabular-num text-muted">{{ $user->phone ?: '—' }}</span>
                                </td>
                                <td class="text-right">
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-flash mr-1"></i> Reset
                                        </button>
                                        <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-key mr-1"></i> Set
                                        </button>
                                        <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}', '{{ $user->user_type }}', '{{ addslashes($user->code ?: ($stf?->code ?? '')) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-pencil5 mr-1"></i> Edit
                                        </button>
                                    </div>
                                </td>

                            @else
                                {{-- Tab: ALL --}}
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="cred-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                        <div>
                                            <div class="font-weight-semibold text-dark">{{ $user->name }}</div>
                                            <div class="font-size-xs text-muted" onclick="copyToClipboard('{{ $user->email }}', 'Email')" style="cursor: pointer;">
                                                {{ $user->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-badge-neutral">
                                        {{ ucfirst(str_replace('_', ' ', $user->user_type)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="tabular-num font-size-xs text-muted">{{ $user->phone ?: '—' }}</span>
                                </td>
                                <td class="font-size-xs text-muted tabular-num">
                                    {{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}
                                </td>
                                <td class="text-right">
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <button type="button" onclick="openForceReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-flash mr-1"></i> Auto-reset
                                        </button>
                                        <button type="button" onclick="openManualReset({{ $user->id }}, '{{ addslashes($user->name) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-key mr-1"></i> Set password
                                        </button>
                                        <button type="button" onclick="openEditModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->email }}', '{{ $user->phone }}', '{{ $user->user_type }}', '{{ addslashes($user->code ?: ($stf?->code ?? '')) }}')" class="btn btn-sm cred-btn-secondary py-1 px-2 font-size-xs">
                                            <i class="icon-pencil5 mr-1"></i> Edit
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted font-size-xs">No user credentials found in this cadre.</td>
                        </tr>
                    @endforelse

                    {{-- Empty Search Result Row --}}
                    <tr id="noSearchMatchesRow" style="display: none;">
                        <td colspan="5" class="text-center py-5 text-muted font-size-xs">
                            No accounts found matching "<span id="noMatchQueryText" class="font-weight-semibold text-dark"></span>".
                            <button type="button" onclick="clearLiveFilter()" class="btn cred-btn-secondary btn-sm ml-2">Clear search</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #E5DFD5 !important;">
            <div class="font-size-xs text-muted">Showing page <span class="tabular-num">{{ $users->currentPage() }}</span> of <span class="tabular-num">{{ $users->lastPage() }}</span></div>
            <div>{{ $users->withQueryString()->links() }}</div>
        </div>
    </div>
    @endif

    {{-- MODAL: DEDICATED ADD TEACHER --}}
    <div id="createTeacherModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 540px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Add faculty member</h3>
                <button type="button" onclick="document.getElementById('createTeacherModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route('account_manager.teachers.create') }}" id="createTeacherForm">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-7">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Faculty full name <span class="text-danger">*</span></label>
                            <input type="text" name="name" required placeholder="e.g. Dr. Rajesh Khanna" class="form-control form-control-sm">
                        </div>
                        <div class="col-5">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Staff code</label>
                            <input type="text" name="staff_code" placeholder="e.g. TCH-2026-04" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-7">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Official email address <span class="text-danger">*</span></label>
                            <input type="email" name="email" required placeholder="teacher@school.edu" class="form-control form-control-sm">
                        </div>
                        <div class="col-5">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">WhatsApp phone</label>
                            <input type="text" name="phone" placeholder="9876543210" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Qualification</label>
                            <input type="text" name="qualification" placeholder="e.g. M.Sc., B.Ed." class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Specialization / department</label>
                            <input type="text" name="specialization" placeholder="e.g. Mathematics" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Assign class teacher of</label>
                            <select name="assigned_section_id" class="form-control form-control-sm">
                                <option value="">None (Subject only)</option>
                                @foreach($allSections as $sec)
                                    <option value="{{ $sec->id }}">{{ $sec->my_class?->name }} - Sec {{ $sec->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Assign primary subject</label>
                            <select name="assigned_subject_id" class="form-control form-control-sm">
                                <option value="">None</option>
                                @foreach($allSubjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }} ({{ $sub->my_class?->name }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn cred-btn-primary btn-block">
                        <i class="icon-user-plus mr-1"></i> Provision faculty & generate credentials
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: DEDICATED ADD ADMINISTRATIVE STAFF --}}
    <div id="createStaffModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 480px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Add administrative officer</h3>
                <button type="button" onclick="document.getElementById('createStaffModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route('account_manager.staff.create') }}">
                    @csrf
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Administrative cadre / role <span class="text-danger">*</span></label>
                        <select name="user_type" required class="form-control form-control-sm">
                            <option value="accountant">Accountant / Bursar</option>
                            <option value="librarian">Librarian</option>
                            <option value="principal">Principal / Academic Head</option>
                            <option value="admin">Administrative Coordinator</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Officer full name <span class="text-danger">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Anand Mahindra" class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Official email address <span class="text-danger">*</span></label>
                        <input type="email" name="email" required placeholder="officer@school.edu" class="form-control form-control-sm">
                    </div>
                    <div class="row mb-4">
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Contact phone</label>
                            <input type="text" name="phone" placeholder="9876543210" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Staff code</label>
                            <input type="text" name="staff_code" placeholder="ADM-01" class="form-control form-control-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn cred-btn-primary btn-block">
                        <i class="icon-shield-check mr-1"></i> Provision administrative credential
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: AUTO-RESET RESULT & WHATSAPP DISPATCH --}}
    <div id="forceResetResult" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom p-4 text-center" style="max-width: 440px;">
            <div style="width: 48px; height: 48px; background: #E8F5E9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; color: #1E6B24;">
                <i class="icon-checkmark2" style="font-size: 22px;"></i>
            </div>
            <h3 class="font-size-base font-weight-semibold text-dark mb-1">Password reset successful</h3>
            <div id="frUserInfo" class="font-size-xs text-muted mb-3"></div>

            <div class="p-3 mb-3 text-center" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px;">
                <div class="font-size-xs text-muted mb-1">Temporary access key</div>
                <div id="frPassword" class="font-family-monospace font-size-lg font-weight-semibold text-dark" style="letter-spacing: 1px;"></div>
            </div>

            <div class="d-flex mb-3" style="gap: 8px;">
                <button type="button" id="copyCredPayloadBtn" onclick="copyGeneratedCredentials()" class="btn cred-btn-primary flex-grow-1">
                    <i class="icon-copy3 mr-1"></i> Copy details
                </button>
                <button type="button" onclick="shareCredentialsViaWhatsApp()" class="btn cred-btn-secondary flex-grow-1">
                    <i class="icon-bubbles mr-1"></i> WhatsApp
                </button>
                <button type="button" onclick="document.getElementById('forceResetResult').style.display='none'" class="btn cred-btn-secondary">
                    Done
                </button>
            </div>
            <div class="font-size-xs text-muted">User will be prompted to update this password on next login.</div>
        </div>
    </div>

    {{-- MODAL: MANUAL RESET --}}
    <div id="manualResetModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 440px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Set new password</h3>
                <button type="button" onclick="document.getElementById('manualResetModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <div id="manualResetUserName" class="font-size-xs text-muted mb-3">Target: <strong class="text-dark"></strong></div>
                <form id="manualResetForm" method="POST">
                    @csrf
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">New password (minimum 8 characters)</label>
                        <input type="password" name="password" required minlength="8" class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-4">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Confirm password</label>
                        <input type="password" name="password_confirmation" required class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn cred-btn-primary btn-block">Confirm password</button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: EDIT CREDENTIAL --}}
    <div id="editModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 460px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Edit profile details</h3>
                <button type="button" onclick="document.getElementById('editModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <form id="editForm" method="POST">
                    @csrf @method('PUT')
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Full name</label>
                        <input type="text" name="name" id="editName" required class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Official email address</label>
                        <input type="email" name="email" id="editEmail" required class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Contact phone</label>
                        <input type="text" name="phone" id="editPhone" class="form-control form-control-sm">
                    </div>
                    <div id="editStaffFields" class="row mb-4" style="display: none;">
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Staff Role</label>
                            <select name="user_type" id="editStaffRole" class="form-control form-control-sm">
                                <option value="teacher">Teacher</option>
                                <option value="accountant">Accountant</option>
                                <option value="librarian">Librarian</option>
                                <option value="principal">Principal</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Staff Code</label>
                            <input type="text" name="staff_code" id="editStaffCode" class="form-control form-control-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn cred-btn-primary btn-block">Update credential</button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: UNIVERSAL CREATE CREDENTIAL --}}
    <div id="createCredModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 520px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Create credential</h3>
                <button type="button" onclick="document.getElementById('createCredModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route('account_manager.credentials.create') }}">
                    @csrf
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">School organization</label>
                        <select name="school_id" required class="form-control form-control-sm">
                            <option value="">Select school…</option>
                            @foreach($schools as $sc)
                                <option value="{{ $sc->id }}" {{ $selectedSchoolId == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Institutional cadre / role</label>
                        <select name="user_type" required class="form-control form-control-sm">
                            <option value="">Select role…</option>
                            @foreach($roles as $r)
                                <option value="{{ $r }}">{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Full legal name</label>
                        <input type="text" name="name" required placeholder="e.g. Sunita Verma" class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Official email</label>
                        <input type="email" name="email" required placeholder="user@institution.edu" class="form-control form-control-sm">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Phone (optional)</label>
                        <input type="text" name="phone" placeholder="+91 98765 43210" class="form-control form-control-sm">
                    </div>
                    <div class="row mb-4">
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Password</label>
                            <input type="password" name="password" required minlength="8" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Confirm password</label>
                            <input type="password" name="password_confirmation" required class="form-control form-control-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn cred-btn-primary btn-block">Provision user</button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: BULK CREATE MODAL --}}
    <div id="bulkCreateModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 520px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <h3 class="font-size-base font-weight-semibold text-dark mb-0">Bulk student generator</h3>
                <button type="button" onclick="document.getElementById('bulkCreateModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <div class="p-4">
                <div class="p-3 mb-3 font-size-xs text-muted" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px;">
                    Generate batch student accounts with designated class placement, unique admission numbers, and secure passwords.
                </div>

                {{-- Results Area --}}
                <div id="bulkResultContainer" style="display: none; margin-bottom: 20px;">
                    <div id="bulkResult" class="font-family-monospace font-size-xs p-3 mb-2" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px; max-height: 180px; overflow-y: auto;"></div>
                    <div class="d-flex" style="gap: 8px;">
                        <button type="button" onclick="copyBulkCredentials()" class="btn cred-btn-secondary flex-grow-1 font-size-xs">
                            <i class="icon-copy3 mr-1"></i> Copy all
                        </button>
                        <button type="button" onclick="downloadBulkCSV()" class="btn cred-btn-secondary flex-grow-1 font-size-xs">
                            <i class="icon-file-download mr-1"></i> Download CSV
                        </button>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label class="font-size-xs font-weight-semibold text-dark mb-1">School organization</label>
                    <select id="bulkSchoolId" required class="form-control form-control-sm">
                        <option value="">Select school…</option>
                        @foreach($schools as $sc)
                            <option value="{{ $sc->id }}" {{ $selectedSchoolId == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Batch role</label>
                        <input type="text" class="form-control form-control-sm" value="Student only" readonly style="background: #FAF8F5;">
                        <input type="hidden" id="bulkRole" value="student">
                    </div>
                    <div class="col-6">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Target class <span class="text-danger">*</span></label>
                        <select id="bulkClassId" required class="form-control form-control-sm">
                            <option value="">Select target class…</option>
                            @if(isset($classes))
                                @foreach($classes as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="row mb-4">
                    <div class="col-6">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Name prefix</label>
                        <input type="text" id="bulkPrefix" placeholder="e.g. Scholar" value="Scholar" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Count (max 100)</label>
                        <input type="number" id="bulkCount" min="1" max="100" value="10" class="form-control form-control-sm">
                    </div>
                </div>
                <button id="bulkSubmitBtn" onclick="submitBulk()" class="btn cred-btn-primary btn-block">
                    <i class="icon-users2 mr-1"></i> Generate batch students
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL: COMMUNICATION SETTINGS (PER-SCHOOL SMTP EMAIL + APP PASSWORD & WHATSAPP BYOK) --}}
    <div id="communicationSettingsModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event, this)">
        <div class="modal-box-custom" style="max-width: 620px;">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <div>
                    <h3 class="font-size-base font-weight-semibold text-dark mb-0">School Email (SMTP) &amp; WhatsApp BYOK Settings</h3>
                    <div class="font-size-xs text-muted">Configure per-school sender email, App Password, and WhatsApp credentials for {{ $selectedSchool ? $selectedSchool->name : 'this institution' }}.</div>
                </div>
                <button type="button" onclick="document.getElementById('communicationSettingsModal').style.display='none'" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>

            <div class="d-flex border-bottom px-4" style="border-color: #E5DFD5 !important; gap: 16px;">
                <button type="button" id="commTabSmtpBtn" onclick="switchCommTab('smtp')" class="cadre-tab active" style="padding: 10px 4px;">
                    <i class="icon-envelop5 mr-1"></i> School Email SMTP (App Password)
                </button>
                <button type="button" id="commTabWhatsappBtn" onclick="switchCommTab('whatsapp')" class="cadre-tab" style="padding: 10px 4px;">
                    <i class="icon-phone-wave mr-1" style="color: #128C7E;"></i> WhatsApp Cloud BYOK
                </button>
            </div>

            <div class="p-4">
                {{-- TAB 1: SCHOOL SMTP EMAIL --}}
                <div id="commPanelSmtp">
                    <div class="p-3 mb-3 font-size-xs text-muted" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px;">
                        Every school uses its own email &amp; 16-character App Password (for Gmail / Google Workspace / Outlook / Zoho) to dispatch Student &amp; Parent portal credentials from its own address.
                    </div>

                    <form method="POST" action="{{ route('account_manager.credentials.communication_settings') }}">
                        @csrf
                        <input type="hidden" name="school_id" value="{{ $selectedSchoolId ?: ($schools->first()?->id ?? 1) }}">
                        <input type="hidden" name="settings_section" value="smtp">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Email Provider</label>
                                <select name="smtp_provider" id="smtpProviderSelect" class="form-control form-control-sm" onchange="toggleCustomSmtpFields()">
                                    @php $curProv = old('smtp_provider', $selectedSchool?->smtp_provider ?: 'gmail'); @endphp
                                    <option value="gmail" {{ $curProv === 'gmail' ? 'selected' : '' }}>Gmail / Google Workspace (smtp.gmail.com)</option>
                                    <option value="outlook" {{ $curProv === 'outlook' ? 'selected' : '' }}>Outlook / Microsoft 365 (smtp.office365.com)</option>
                                    <option value="zoho" {{ $curProv === 'zoho' ? 'selected' : '' }}>Zoho Mail (smtp.zoho.in)</option>
                                    <option value="yahoo" {{ $curProv === 'yahoo' ? 'selected' : '' }}>Yahoo Mail (smtp.mail.yahoo.com)</option>
                                    <option value="custom" {{ $curProv === 'custom' ? 'selected' : '' }}>Custom SMTP Host &amp; Port</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end pb-1">
                                <div class="form-check">
                                    <label class="form-check-label font-size-xs font-weight-semibold text-dark">
                                        <input type="checkbox" name="email_enabled" value="1" class="form-check-input" {{ ($selectedSchool?->email_enabled ?? true) ? 'checked' : '' }}>
                                        Enable automated parent credential emails
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">School Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="smtp_email" required value="{{ old('smtp_email', $selectedSchool?->smtp_email) }}" placeholder="admissions@yourschool.edu" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">
                                    App Password
                                    @if(!empty($selectedSchool?->smtp_app_password))
                                        <span class="badge ml-1" style="background: #E8F5E9; color: #1E6B24; font-size: 10px;">Saved Encrypted</span>
                                    @else
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <input type="password" name="smtp_app_password" placeholder="{{ !empty($selectedSchool?->smtp_app_password) ? 'Leave blank to keep saved App Password' : '16-char Google / Microsoft App Password' }}" class="form-control form-control-sm" autocomplete="new-password">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Sender Display Name (Optional)</label>
                            <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $selectedSchool?->smtp_from_name ?: ($selectedSchool?->name ?? '')) }}" placeholder="e.g. St. Xavier High School Admissions" class="form-control form-control-sm">
                        </div>

                        <div id="customSmtpFields" style="display: {{ $curProv === 'custom' ? 'block' : 'none' }}; background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                            <div class="row">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label class="font-size-xs font-weight-semibold text-dark mb-1">SMTP Host</label>
                                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $selectedSchool?->smtp_host) }}" placeholder="mail.yourdomain.edu" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <label class="font-size-xs font-weight-semibold text-dark mb-1">Port</label>
                                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $selectedSchool?->smtp_port ?: 587) }}" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3">
                                    <label class="font-size-xs font-weight-semibold text-dark mb-1">Encryption</label>
                                    <select name="smtp_encryption" class="form-control form-control-sm">
                                        @php $curEnc = old('smtp_encryption', $selectedSchool?->smtp_encryption ?: 'tls'); @endphp
                                        <option value="tls" {{ $curEnc === 'tls' ? 'selected' : '' }}>TLS (587)</option>
                                        <option value="ssl" {{ $curEnc === 'ssl' ? 'selected' : '' }}>SSL (465)</option>
                                        <option value="none" {{ $curEnc === 'none' ? 'selected' : '' }}>None</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn cred-btn-primary btn-block mb-3">
                            <i class="icon-checkmark4 mr-1"></i> Save School Email &amp; App Password
                        </button>
                    </form>

                    {{-- Live SMTP Test Ping --}}
                    <div class="pt-3 border-top" style="border-color: #E5DFD5 !important;">
                        <form method="POST" action="{{ route('account_manager.credentials.test_email') }}" class="d-flex align-items-end" style="gap: 8px;">
                            @csrf
                            <input type="hidden" name="school_id" value="{{ $selectedSchoolId ?: ($schools->first()?->id ?? 1) }}">
                            <div class="flex-grow-1">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Verify SMTP Connection (Send Test Email)</label>
                                <input type="email" name="test_email" required placeholder="principal@school.edu" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn cred-btn-secondary btn-sm py-1.5 px-3" {{ !$selectedSchool?->isSmtpConfigured() ? 'disabled' : '' }} title="{{ $selectedSchool?->isSmtpConfigured() ? 'Send live verification email' : 'Save email and App Password first' }}">
                                <i class="icon-paperplane mr-1"></i> Test Email
                            </button>
                        </form>
                    </div>
                </div>

                {{-- TAB 2: WHATSAPP CLOUD BYOK --}}
                <div id="commPanelWhatsapp" style="display: none;">
                    <div class="p-3 mb-3 font-size-xs text-muted" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 8px;">
                        Configure Meta WhatsApp Cloud API credentials for automated parent credential messages sent to father mobile numbers.
                    </div>

                    <form method="POST" action="{{ route('account_manager.credentials.communication_settings') }}">
                        @csrf
                        <input type="hidden" name="school_id" value="{{ $selectedSchoolId ?: ($schools->first()?->id ?? 1) }}">
                        <input type="hidden" name="settings_section" value="whatsapp">

                        <div class="form-check mb-3">
                            <label class="form-check-label font-size-xs font-weight-semibold text-dark">
                                <input type="checkbox" name="whatsapp_enabled" value="1" class="form-check-input" {{ $selectedSchool?->whatsapp_enabled ? 'checked' : '' }}>
                                Enable Meta WhatsApp Cloud BYOK for this school
                            </label>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Phone Number ID</label>
                                <input type="text" name="whatsapp_phone_number_id" value="{{ $selectedSchool?->whatsapp_phone_number_id }}" placeholder="e.g. 109482710045123" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">WhatsApp Business Account (WABA) ID</label>
                                <input type="text" name="whatsapp_waba_id" value="{{ $selectedSchool?->whatsapp_waba_id }}" placeholder="Optional WABA ID" class="form-control form-control-sm">
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Sender Display Phone</label>
                                <input type="text" name="whatsapp_sender_phone" value="{{ $selectedSchool?->whatsapp_sender_phone }}" placeholder="+91 98765 43210" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">
                                    Permanent Access Token
                                    @if(!empty($selectedSchool?->whatsapp_access_token))
                                        <span class="badge ml-1" style="background: #E8F5E9; color: #1E6B24; font-size: 10px;">Saved Encrypted</span>
                                    @endif
                                </label>
                                <input type="password" name="whatsapp_access_token" placeholder="{{ !empty($selectedSchool?->whatsapp_access_token) ? 'Leave blank to preserve saved token' : 'EAAG...' }}" class="form-control form-control-sm" autocomplete="new-password">
                            </div>
                        </div>

                        <button type="submit" class="btn cred-btn-primary btn-block">
                            <i class="icon-checkmark4 mr-1"></i> Save WhatsApp BYOK Configuration
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
let lastGeneratedCreds = null;
let lastBulkCreated = [];

function showLumoraToast(msg, icon = 'icon-checkmark4') {
    const container = document.getElementById('lumoraToastContainer');
    const toast = document.createElement('div');
    toast.className = 'lumora-toast';
    toast.innerHTML = `<i class="${icon}"></i> <span>${msg}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px) scale(0.95)';
        setTimeout(() => toast.remove(), 300);
    }, 3200);
}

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
    const text = `Lumora Login Credentials:\nName: ${lastGeneratedCreds.user_name}\nLogin ID: ${lastGeneratedCreds.user_email}\nTemporary Access Key: ${lastGeneratedCreds.temp_password}\nPortal URL: ${window.location.origin}/login`;
    copyToClipboard(text, 'Full credentials');
}

function shareCredentialsViaWhatsApp() {
    if (!lastGeneratedCreds) return;
    const phone = lastGeneratedCreds.user_phone ? lastGeneratedCreds.user_phone.replace(/[^0-9]/g, '') : '';
    const msg = encodeURIComponent(`Hello ${lastGeneratedCreds.user_name},\nYour school portal credentials have been initialized:\nPortal URL: ${window.location.origin}/login\nLogin ID: ${lastGeneratedCreds.user_email}\nTemporary Password: ${lastGeneratedCreds.temp_password}\nPlease log in and update your password.`);
    const url = phone ? `https://api.whatsapp.com/send?phone=${phone}&text=${msg}` : `https://api.whatsapp.com/send?text=${msg}`;
    window.open(url, '_blank');
}

function closeModalOnBackdrop(e, modalEl) {
    if (e.target === modalEl) {
        modalEl.style.display = 'none';
    }
}

function closeAllModals() {
    ['forceResetResult', 'manualResetModal', 'editModal', 'createCredModal', 'bulkCreateModal', 'createTeacherModal', 'createStaffModal', 'communicationSettingsModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
}

function openCommunicationSettingsModal(tab = 'smtp') {
    const modal = document.getElementById('communicationSettingsModal');
    if (modal) {
        modal.style.display = 'flex';
        switchCommTab(tab);
    }
}

function switchCommTab(tab) {
    const smtpPanel = document.getElementById('commPanelSmtp');
    const waPanel = document.getElementById('commPanelWhatsapp');
    const smtpBtn = document.getElementById('commTabSmtpBtn');
    const waBtn = document.getElementById('commTabWhatsappBtn');
    if (!smtpPanel || !waPanel) return;

    if (tab === 'whatsapp') {
        smtpPanel.style.display = 'none';
        waPanel.style.display = 'block';
        smtpBtn.classList.remove('active');
        waBtn.classList.add('active');
    } else {
        smtpPanel.style.display = 'block';
        waPanel.style.display = 'none';
        smtpBtn.classList.add('active');
        waBtn.classList.remove('active');
    }
}

function toggleCustomSmtpFields() {
    const sel = document.getElementById('smtpProviderSelect');
    const box = document.getElementById('customSmtpFields');
    if (sel && box) {
        box.style.display = sel.value === 'custom' ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('open_settings') === '1') {
        openCommunicationSettingsModal(params.get('comm_tab') || 'smtp');
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllModals();
    }
});

function instantSearchUsers() {
    const query = (document.getElementById('liveUserSearchInput').value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.user-data-row');
    let visibleCount = 0;

    rows.forEach(r => {
        const matchesSearch = (!query || (r.dataset.search && r.dataset.search.indexOf(query) !== -1));
        if (matchesSearch) {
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
            if (querySpan) querySpan.textContent = query;
        } else {
            noMatchesRow.style.display = 'none';
        }
    }
}

function clearLiveFilter() {
    const input = document.getElementById('liveUserSearchInput');
    if (input) input.value = '';
    instantSearchUsers();
}

function copyAllVisibleEmails() {
    const rows = document.querySelectorAll('.user-data-row');
    const emails = [];
    rows.forEach(r => {
        if (r.style.display !== 'none') {
            const span = r.querySelector('td:first-child .font-size-xs');
            if (span && span.textContent && span.textContent.includes('@')) {
                emails.push(span.textContent.trim());
            }
        }
    });
    if (!emails.length) {
        showLumoraToast('No visible email addresses on this page');
        return;
    }
    copyToClipboard(emails.join(', '), `${emails.length} emails`);
}

function openCreateCredModal() {
    document.getElementById('createCredModal').style.display = 'flex';
}

function openCreateTeacherModal() {
    document.getElementById('createTeacherModal').style.display = 'flex';
}

function openCreateStaffModal() {
    document.getElementById('createStaffModal').style.display = 'flex';
}

function openBulkCreateModal() {
    document.getElementById('bulkCreateModal').style.display = 'flex';
}

function openForceReset(userId, userName, userPhone = '') {
    fetch('/account-manager/credentials/' + userId + '/force-reset', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            lastGeneratedCreds = data;
            lastGeneratedCreds.user_phone = userPhone;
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

function openEditModal(userId, name, email, phone, userType, staffCode) {
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editPhone').value = phone;

    const staffFields = document.getElementById('editStaffFields');
    const roleSelect = document.getElementById('editStaffRole');
    const codeInput = document.getElementById('editStaffCode');
    const isStaff = ['teacher', 'accountant', 'librarian', 'principal', 'admin'].includes((userType || '').toLowerCase());

    if (staffFields && roleSelect && codeInput && isStaff) {
        staffFields.style.display = 'flex';
        roleSelect.value = userType.toLowerCase();
        codeInput.value = staffCode || '';
        document.getElementById('editForm').action = '/account-manager/staff/' + userId + '/update';
    } else {
        if (staffFields) staffFields.style.display = 'none';
        document.getElementById('editForm').action = '/account-manager/credentials/' + userId + '/update';
    }

    document.getElementById('editModal').style.display = 'flex';
}

function submitBulk() {
    const schoolId = document.getElementById('bulkSchoolId').value;
    const role     = document.getElementById('bulkRole').value;
    const classId  = document.getElementById('bulkClassId') ? document.getElementById('bulkClassId').value : null;
    const count    = document.getElementById('bulkCount').value;
    const prefix   = document.getElementById('bulkPrefix').value;

    if (!schoolId || !count || !prefix) {
        alert('Please fill all required fields.');
        return;
    }

    if (!classId) {
        alert('Please select a target class for the bulk students.');
        return;
    }

    document.getElementById('bulkSubmitBtn').textContent = 'Generating…';
    document.getElementById('bulkSubmitBtn').disabled = true;

    fetch('/account-manager/credentials/bulk-create', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ school_id: schoolId, user_type: 'student', class_id: classId, count, name_prefix: prefix })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            lastBulkCreated = data.created;
            let html = '<strong>' + data.count + ' students created in ' + (data.class_name || 'Class') + ':</strong><br><br>';
            data.created.forEach(u => {
                html += 'Scholar: ' + u.name + ' &nbsp;|&nbsp; Adm: ' + (u.adm_no || '#') + '<br>Login: ' + u.email + ' &nbsp;|&nbsp; Password: ' + u.password + '<br><br>';
            });
            const el = document.getElementById('bulkResult');
            el.innerHTML = html;
            document.getElementById('bulkResultContainer').style.display = 'block';
            showLumoraToast(`${data.count} students provisioned in ${data.class_name || 'Class'}`);
        } else {
            alert('Error: ' + (data.message || (data.errors ? JSON.stringify(data.errors) : JSON.stringify(data))));
        }
        document.getElementById('bulkSubmitBtn').innerHTML = '<i class="icon-users2 mr-1"></i> Generate batch students';
        document.getElementById('bulkSubmitBtn').disabled = false;
    })
    .catch(() => {
        alert('Request failed. Please try again.');
        document.getElementById('bulkSubmitBtn').innerHTML = '<i class="icon-users2 mr-1"></i> Generate batch students';
        document.getElementById('bulkSubmitBtn').disabled = false;
    });
}

function copyBulkCredentials() {
    if (!lastBulkCreated.length) return;
    let text = "Lumora Provisioned Students:\nName\tAdmission_No\tClass\tEmail\tPassword\n";
    lastBulkCreated.forEach(u => { text += `${u.name}\t${u.adm_no || ''}\t${u.class_name || ''}\t${u.email}\t${u.password}\n`; });
    copyToClipboard(text, 'All batch credentials');
}

function downloadBulkCSV() {
    if (!lastBulkCreated.length) return;
    let csv = "Name,Admission_No,Class,Section,Email,Temporary_Password\n";
    lastBulkCreated.forEach(u => { csv += `"${u.name}","${u.adm_no || ''}","${u.class_name || ''}","${u.section_name || ''}","${u.email}","${u.password}"\n`; });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `lumora_students_batch_${Date.now()}.csv`;
    a.click();
    showLumoraToast('CSV download initiated');
}
</script>
@endsection
