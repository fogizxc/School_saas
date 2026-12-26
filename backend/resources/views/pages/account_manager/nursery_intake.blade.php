@extends('layouts.master')
@section('page_title', 'Nursery & Early Years Intake Desk')

@section('content')
<style>
    .nursery-desk-container {
        max-width: 1440px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Helvetica, Arial, sans-serif;
        color: #181613;
    }
    .nursery-title {
        font-size: 22px;
        font-weight: 600;
        letter-spacing: -0.015em;
        color: #181613;
        line-height: 1.25;
    }
    .nursery-meta {
        font-size: 13px;
        color: #636059;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .nursery-meta-divider {
        color: #D3CDC1;
    }
    .tabular-num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .nursery-card {
        background: #FFFFFF;
        border: 1px solid #E5DFD5;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        position: relative;
    }
    .nursery-btn-primary {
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
    .nursery-btn-primary:hover {
        background: #2E2B27;
        border-color: #2E2B27;
    }
    .nursery-btn-secondary {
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
    .nursery-btn-secondary:hover {
        background: #FAF8F5;
        border-color: #B8B2A7;
    }
    .nursery-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .nursery-table thead th {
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
    .nursery-table tbody td {
        padding: 12px 16px;
        font-size: 13px;
        color: #2E2B27;
        border-bottom: 1px solid #F0ECE4;
        vertical-align: middle;
    }
    .nursery-table tbody tr:hover td {
        background: #FAF8F5;
    }
    .nursery-avatar {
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
        max-width: 680px;
        max-height: 92vh;
        overflow-y: auto;
    }
</style>

<div class="nursery-desk-container pb-5">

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

    {{-- Generated Credentials Family Slip (if just admitted) --}}
    @if(session('created_credentials'))
        @php $creds = session('created_credentials'); @endphp
        <div class="nursery-card p-4 mb-4" style="border-left: 4px solid #181613; background: #FAF8F5;">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 12px;">
                <div>
                    <h3 class="font-size-base font-weight-semibold text-dark mb-0.5">Scholar and parent accounts registered</h3>
                    <p class="font-size-xs text-muted mb-0">Credentials generated for official school portal access.</p>
                </div>
                <button type="button" class="btn nursery-btn-secondary" onclick="copyFamilySlip()">
                    <i class="icon-copy3 mr-1"></i>
                    <span>Copy family slip</span>
                </button>
            </div>

            <div class="row">
                <div class="col-md-6 mb-2 mb-md-0">
                    <div class="p-3" style="background: #FFFFFF; border: 1px solid #E5DFD5; border-radius: 8px;">
                        <span class="status-badge status-badge-neutral mb-2">Scholar login</span>
                        <div class="font-weight-semibold text-dark font-size-sm">{{ $creds['student']['name'] }}</div>
                        <div class="font-size-xs text-muted mb-2">Admission No: <span class="tabular-num font-weight-semibold text-dark">{{ $creds['student']['adm_no'] }}</span></div>
                        <div class="font-size-xs text-muted">Portal Login ID: <code style="color: #181613;">{{ $creds['student']['login'] }}</code></div>
                        <div class="font-size-xs text-muted">Temporary Password: <code style="color: #181613;">{{ $creds['student']['password'] }}</code></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3" style="background: #FFFFFF; border: 1px solid #E5DFD5; border-radius: 8px;">
                        <span class="status-badge status-badge-neutral mb-2">Parent login</span>
                        <div class="font-weight-semibold text-dark font-size-sm">{{ $creds['parent']['name'] }}</div>
                        <div class="font-size-xs text-muted mb-2">Primary contact authorized for pickups</div>
                        <div class="font-size-xs text-muted">Portal Login ID: <code style="color: #181613;">{{ $creds['parent']['login'] }}</code></div>
                        <div class="font-size-xs text-muted">Temporary Password: <code style="color: #181613;">{{ $creds['parent']['password'] }}</code></div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function copyFamilySlip() {
                const text = `Lumora Family Enrollment Slip\n\nSCHOLAR: {{ $creds['student']['name'] }}\nAdmission No: {{ $creds['student']['adm_no'] }}\nLogin ID: {{ $creds['student']['login'] }}\nPassword: {{ $creds['student']['password'] }}\n\nPARENT: {{ $creds['parent']['name'] }}\nLogin ID: {{ $creds['parent']['login'] }}\nPassword: {{ $creds['parent']['password'] }}`;
                navigator.clipboard.writeText(text).then(() => {
                    alert('Family credential slip copied to clipboard.');
                });
            }
        </script>
    @endif

    {{-- 1. Header Bar: Title, Context Meta & Primary Actions --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h1 class="nursery-title mb-1">
                Nursery &amp; early years intake desk
            </h1>
            <div class="nursery-meta">
                <span class="status-badge status-badge-neutral">Admissions Intake Desk</span>
                <span class="nursery-meta-divider">&bull;</span>
                <span>Session {{ $session }}</span>
                <span class="nursery-meta-divider">&bull;</span>
                <span class="tabular-num">{{ count($enrolledStudents) }}</span> enrolled toddlers
                <span class="nursery-meta-divider">&bull;</span>
                <span>{{ $school->name ?? 'Institutional register' }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onclick="openAdmitModal()" class="btn nursery-btn-primary">
                <i class="icon-user-plus mr-1"></i>
                <span>Admit toddler</span>
            </button>
            <a href="{{ route('account_manager.student_management') }}" class="btn nursery-btn-secondary">
                <i class="icon-graduation2 mr-1"></i>
                <span>Student desk</span>
            </a>
            <a href="{{ route('account_manager.dashboard') }}" class="btn nursery-btn-secondary">
                <i class="icon-arrow-left52 mr-1"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI Summary Cards --}}
    <div class="row mb-4">
        <div class="col-md-4 col-12 mb-3 mb-md-0">
            <div class="nursery-card p-3">
                <div class="font-size-xs text-muted mb-1">Target intake cohort</div>
                <div class="font-weight-semibold text-dark font-size-lg mb-1">{{ $nurseryClass ? $nurseryClass->name : 'Nursery' }}</div>
                <div class="font-size-xs text-muted">Vacated automatically after session promotions</div>
            </div>
        </div>
        <div class="col-md-4 col-12 mb-3 mb-md-0">
            <div class="nursery-card p-3">
                <div class="font-size-xs text-muted mb-1">Active enrolled toddlers</div>
                <div class="font-weight-semibold text-dark font-size-lg mb-1 tabular-num">{{ count($enrolledStudents) }}</div>
                <div class="font-size-xs text-muted">Provisioned with student and parent logins</div>
            </div>
        </div>
        <div class="col-md-4 col-12">
            <div class="nursery-card p-3">
                <div class="font-size-xs text-muted mb-1">Available sections</div>
                <div class="font-weight-semibold text-dark font-size-lg mb-1 tabular-num">{{ $nurseryClass && $nurseryClass->sections ? $nurseryClass->sections->count() : 0 }}</div>
                <div class="font-size-xs text-muted">Ready for balanced classroom distribution</div>
            </div>
        </div>
    </div>

    {{-- 3. Roster of Enrolled Nursery Toddlers --}}
    <div class="nursery-card mb-4 overflow-hidden">
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="border-color: #E5DFD5 !important; gap: 12px;">
            <div>
                <h2 class="font-size-base font-weight-semibold text-dark mb-0.5">Enrolled toddlers register</h2>
                <div class="font-size-xs text-muted">Incoming early years cohort for the current academic session.</div>
            </div>
            <span class="status-badge status-badge-neutral">
                <span class="tabular-num">{{ count($enrolledStudents) }}</span> registered
            </span>
        </div>

        <div class="table-responsive">
            <table class="nursery-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 44px;" class="text-center">#</th>
                        <th>Toddler</th>
                        <th>Admission number</th>
                        <th>Section</th>
                        <th>Immunization &amp; health</th>
                        <th>Parent &amp; pickup authorized</th>
                        <th class="text-right">Enrolled date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enrolledStudents as $sr)
                        @php
                            $user = $sr->user;
                            $initials = $user ? strtoupper(substr($user->name, 0, 1)) : 'T';
                        @endphp
                        <tr>
                            <td class="text-center text-muted tabular-num font-size-xs">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <div class="nursery-avatar flex-shrink-0">{{ $initials }}</div>
                                    <div>
                                        <div class="font-weight-semibold text-dark">{{ $user ? $user->name : 'N/A' }}</div>
                                        <div class="font-size-xs text-muted">{{ $user ? $user->gender : 'Toddler' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-family-monospace font-size-xs font-weight-semibold text-dark">{{ $sr->adm_no }}</span>
                            </td>
                            <td>
                                <span class="status-badge status-badge-neutral">Section {{ $sr->section ? $sr->section->name : 'A' }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
                                    <span class="status-badge status-badge-success">Immunized</span>
                                    @if($sr->medical_alert)
                                        <span class="status-badge status-badge-danger">{{ $sr->medical_alert }}</span>
                                    @endif
                                </div>
                                <div class="font-size-xs text-muted mt-1">
                                    Diet: <strong class="text-dark">{{ $sr->dietary_restrictions ?: 'Standard' }}</strong>
                                </div>
                            </td>
                            <td>
                                <div class="font-weight-semibold text-dark font-size-xs">{{ $sr->emergency_contact_name ?: 'Parent' }}</div>
                                <div class="font-size-xs text-muted">{{ $sr->authorized_pickup_info ?: ($sr->emergency_contact_phone ?: 'Authorized guardian') }}</div>
                            </td>
                            <td class="text-right font-size-xs text-muted tabular-num">
                                {{ $sr->admission_date ? \Carbon\Carbon::parse($sr->admission_date)->format('d M Y') : 'Today' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted font-size-xs">
                                Nursery cohort is currently vacant following annual session promotions. Click "Admit toddler" to begin intake.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Modal: Admit New Nursery Toddler --}}
    <div id="admitNurseryModal" class="modal-backdrop-custom" onclick="closeModalOnBackdrop(event)">
        <div class="modal-box-custom">
            <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between" style="border-color: #E5DFD5 !important;">
                <div>
                    <h3 class="font-size-base font-weight-semibold text-dark mb-0">Admit nursery toddler</h3>
                    <div class="font-size-xs text-muted">Early childhood registration with health &amp; parent credentials.</div>
                </div>
                <button type="button" onclick="closeAdmitModal()" style="background: none; border: none; font-size: 20px; color: #636059; cursor: pointer; line-height: 1;">&times;</button>
            </div>

            <form action="{{ route('account_manager.nursery_intake.admit') }}" method="POST">
                @csrf
                <input type="hidden" name="my_class_id" value="{{ $nurseryClass ? $nurseryClass->id : 1 }}">
                <div class="p-4">
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Child full name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Full name">
                        </div>
                        <div class="col-md-3 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Gender <span class="text-danger">*</span></label>
                            <select name="gender" class="form-control form-control-sm" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Date of birth</label>
                            <input type="date" name="dob" class="form-control form-control-sm">
                            <small class="text-muted" style="font-size: 10.5px;">Used as initial DOB password (DDMMYYYY)</small>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Student portal email (optional)</label>
                            <input type="email" name="student_email" class="form-control form-control-sm" placeholder="Auto-generated if left blank">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Section <span class="text-danger">*</span></label>
                            <select name="section_id" class="form-control form-control-sm" required>
                                @if($nurseryClass && $nurseryClass->sections)
                                    @foreach($nurseryClass->sections as $sec)
                                        <option value="{{ $sec->id }}">Section {{ $sec->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Medical alert / allergies</label>
                            <input type="text" name="medical_alert" class="form-control form-control-sm" placeholder="e.g. Peanut allergy, Asthma (or leave blank)">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Parent / guardian name <span class="text-danger">*</span></label>
                            <input type="text" name="parent_name" class="form-control form-control-sm" required placeholder="Father / guardian full name">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Parent contact phone (Login ID)</label>
                            <input type="text" name="parent_phone" class="form-control form-control-sm" placeholder="+91 98765 43210">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Parent email (for SMTP sharing)</label>
                            <input type="email" name="parent_email" class="form-control form-control-sm" placeholder="parent@example.com">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Dietary preferences</label>
                            <input type="text" name="dietary_restrictions" class="form-control form-control-sm" placeholder="e.g. Vegetarian, Nut-free">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Authorized campus pickup contacts</label>
                            <input type="text" name="authorized_pickup_info" class="form-control form-control-sm" placeholder="Father / Mother / Legal Guardian">
                        </div>
                        <div class="col-12 form-group mb-0">
                            <label class="font-size-xs font-weight-semibold text-dark mb-2 d-block">Early childhood immunization record</label>
                            <div class="d-flex flex-wrap" style="gap: 16px;">
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label font-size-xs">
                                        <input type="checkbox" name="immunization_checklist[]" value="Polio (OPV/IPV)" class="form-check-input" checked> Polio (OPV/IPV)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label font-size-xs">
                                        <input type="checkbox" name="immunization_checklist[]" value="MMR" class="form-check-input" checked> MMR
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label font-size-xs">
                                        <input type="checkbox" name="immunization_checklist[]" value="BCG" class="form-check-input" checked> BCG
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label font-size-xs">
                                        <input type="checkbox" name="immunization_checklist[]" value="Hepatitis B" class="form-check-input" checked> Hepatitis B
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label font-size-xs">
                                        <input type="checkbox" name="immunization_checklist[]" value="DTP" class="form-check-input" checked> DTP
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-3 px-4 border-top d-flex align-items-center justify-content-end" style="border-color: #E5DFD5 !important; gap: 8px;">
                    <button type="button" class="btn nursery-btn-secondary" onclick="closeAdmitModal()">Cancel</button>
                    <button type="submit" class="btn nursery-btn-primary">Confirm admission</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openAdmitModal() {
        const modal = document.getElementById('admitNurseryModal');
        if (modal) modal.style.display = 'flex';
    }
    function closeAdmitModal() {
        const modal = document.getElementById('admitNurseryModal');
        if (modal) modal.style.display = 'none';
    }
    function closeModalOnBackdrop(e) {
        if (e.target.id === 'admitNurseryModal') {
            closeAdmitModal();
        }
    }
</script>
@endsection
