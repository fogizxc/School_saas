@extends('layouts.master')
@section('page_title', 'Centralized Student Management Desk')

@section('content')
@php
    $routePrefix = Route::is('accountant.*') ? 'accountant.student_management' : 'account_manager.student_management';
    $dashRoute = Route::is('accountant.*') ? route('accountant.dashboard') : route('account_manager.dashboard');
    $currentClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;
    $currentSec = ($activeSection && $currentClass && $activeSection->my_class_id == $currentClass->id) ? $activeSection : null;
    $activeClassName = $currentClass ? $currentClass->name : ($classes->first() ? $classes->first()->name : 'Class');
    $activeSectionName = $currentSec ? $currentSec->name : ($currentClass && $currentClass->sections->isNotEmpty() ? $currentClass->sections->first()->name : 'A');
    $activeSectionId = $currentSec ? $currentSec->id : ($currentClass && $currentClass->sections->isNotEmpty() ? $currentClass->sections->first()->id : null);
    $activeClassId = $currentClass ? $currentClass->id : ($classes->first() ? $classes->first()->id : null);
@endphp

<div class="desk-container pb-5">

    {{-- Toast Notification Container --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="desk-alert desk-alert-success mb-4">
            <i class="icon-checkmark-circle mr-2"></i>
            <span>{{ session('flash_success') }}</span>
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="desk-alert desk-alert-danger mb-4">
            <i class="icon-warning2 mr-2"></i>
            <span>{{ session('flash_danger') }}</span>
        </div>
    @endif

    {{-- 1. Header Bar: Title, Context Meta & Primary Actions --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h1 class="desk-title mb-1">
                Centralized Student Management Desk
            </h1>
            <div class="desk-meta">
                <span>Session {{ $currentSession }}</span>
                <span class="desk-meta-divider">&bull;</span>
                <span class="tabular-num">{{ number_format($totalEnrolled) }}</span> enrolled scholars
                <span class="desk-meta-divider">&bull;</span>
                <span>{{ $school->name ?? 'Institutional register' }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onclick="openAddStudentModal()" class="btn desk-btn-primary">
                <i class="icon-user-plus mr-1.5"></i>
                <span>Add scholar</span>
            </button>
            <button type="button" onclick="openBulkImportModal()" class="btn desk-btn-secondary">
                <i class="icon-file-spreadsheet mr-1.5"></i>
                <span>Bulk CSV intake</span>
            </button>
            <a href="{{ route($routePrefix . '.template', ['class_id' => $activeClassId, 'section_id' => $activeSectionId]) }}" class="btn desk-btn-secondary" title="Download pre-filled CSV format for intake">
                <i class="icon-download mr-1.5"></i>
                <span>CSV template</span>
            </a>
            <a href="{{ $dashRoute }}" class="btn desk-btn-tertiary">
                <i class="icon-arrow-left52 mr-1"></i>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    {{-- 2. Segmented Navigation Tabs --}}
    <div class="desk-tabs-bar mb-4">
        <div class="desk-tabs-list" role="tablist">
            <button type="button" class="desk-tab-btn {{ $activeTab !== 'teachers' ? 'active' : '' }}" id="tabBtnScholars" onclick="switchDeskTab('scholars')">
                <i class="icon-users4 mr-2"></i>
                <span>Enrolled Students Desk</span>
                <span class="desk-tab-count">{{ $totalEnrolled }}</span>
            </button>
            <button type="button" class="desk-tab-btn {{ $activeTab === 'teachers' ? 'active' : '' }}" id="tabBtnTeachers" onclick="switchDeskTab('teachers')">
                <i class="icon-user-tie mr-2"></i>
                <span>Faculty assignments</span>
                <span class="desk-tab-count">{{ $teachers->count() }}</span>
            </button>
        </div>

        <div class="desk-tab-context text-muted font-size-xs d-none d-md-block">
            @if($activeTab === 'teachers')
                Assign class mentors and course instructors across grades
            @else
                Active Student Directory &bull; Manage admissions, student profiles, and section transfers
            @endif
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 1: ENROLLED SCHOLARS DESK                                             --}}
    {{-- ========================================================================= --}}
    <div id="scholarsDeskPane" style="{{ $activeTab === 'teachers' ? 'display: none;' : '' }}">

        {{-- Global Search Bar --}}
        <div class="desk-card p-3 mb-4">
            <div class="row align-items-center" style="gap: 8px 0;">
                <div class="col-md-9 col-lg-10">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text desk-search-prepend"><i class="icon-search4"></i></span>
                        </div>
                        <input type="text" id="admNoSearchInput" class="form-control desk-search-input" placeholder="Search by admission number (e.g. LUM-2026-0001) or scholar name..." onkeydown="if(event.key === 'Enter') performAdmNoSearch()">
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <button type="button" onclick="performAdmNoSearch()" class="btn desk-btn-primary btn-block">
                        <span>Find scholar</span>
                    </button>
                </div>
            </div>

            {{-- Live Search Result Drawer --}}
            <div id="admSearchResultBox" class="mt-3 p-3 desk-search-result" style="display: none;">
                <div id="admSearchResultSpinner" class="text-center py-2" style="display: none;">
                    <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                    <span class="text-muted font-size-xs ml-2">Locating record...</span>
                </div>
                <div id="admSearchResultContent"></div>
            </div>
        </div>

        {{-- Class Blocks Grid --}}
        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap: 8px;">
            <div class="desk-section-eyebrow">
                Classes &bull; {{ $classes->count() }} grades configured
            </div>
            <div>
                <a href="{{ route($routePrefix, ['view_all' => 1]) }}" class="btn btn-sm {{ ($viewAll || (!$selectedClassId && !$selectedSectionId)) ? 'desk-pill-active' : 'desk-pill-inactive' }}">
                    <i class="icon-list mr-1"></i> All scholars ({{ $totalEnrolled }})
                </a>
            </div>
        </div>

        <div class="classes-grid mb-4">
            @foreach($classes as $c)
                @php
                    $classStudentsCount = $c->sections->sum(fn($s) => $s->student_record ? $s->student_record->count() : 0);
                    $isThisClassActive = (!$viewAll && $selectedClassId == $c->id);
                @endphp
                <div class="class-grid-card {{ $isThisClassActive ? 'class-card-active' : '' }}" id="class-card-{{ $c->id }}" onclick="window.location.href='{{ route($routePrefix, ['class_id' => $c->id, 'section_id' => $c->sections->first()?->id]) }}'">
                    {{-- Card Top Row --}}
                    <div class="d-flex align-items-center justify-content-between mb-2.5">
                        <div class="d-flex align-items-center" style="min-width: 0; gap: 10px;">
                            <div class="class-avatar {{ $isThisClassActive ? 'avatar-active' : '' }}">
                                <i class="icon-graduation2"></i>
                            </div>
                            <div style="min-width: 0;">
                                <div class="class-name text-truncate" title="{{ $c->name }}">{{ $c->name }}</div>
                                <div class="class-meta">
                                    <span class="tabular-num">{{ $classStudentsCount }}</span> scholar{{ $classStudentsCount == 1 ? '' : 's' }}
                                </div>
                            </div>
                        </div>

                        @if($isThisClassActive)
                            <span class="desk-badge-active">Active</span>
                        @endif
                    </div>

                    {{-- Class Sections Row --}}
                    <div class="sections-strip pt-2 border-top" onclick="event.stopPropagation();">
                        @if($c->sections->isEmpty())
                            <span class="font-size-xs text-muted font-italic">No sections</span>
                        @else
                            <div class="d-flex flex-wrap" style="gap: 6px;">
                                @foreach($c->sections as $sec)
                                    @php
                                        $secStudentsCount = $sec->student_record ? $sec->student_record->count() : 0;
                                        $isThisSecActive = (!$viewAll && $selectedSectionId == $sec->id);
                                        $teacherName = $sec->teacher ? $sec->teacher->name : 'Unassigned';
                                    @endphp
                                    <a href="{{ route($routePrefix, ['class_id' => $c->id, 'section_id' => $sec->id]) }}"
                                       id="sec-btn-{{ $sec->id }}"
                                       class="section-btn {{ $isThisSecActive ? 'sec-btn-active' : 'sec-btn-inactive' }}"
                                       title="Section {{ $sec->name }} &bull; Teacher: {{ $teacherName }}">
                                        <span>Sec {{ $sec->name }}</span>
                                        <span class="sec-badge tabular-num">{{ $secStudentsCount }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Active Roster Window --}}
        <div class="desk-card mb-4">
            {{-- Header --}}
            <div class="desk-card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                    <div>
                        <div class="desk-section-eyebrow mb-0.5">Active Scholar Directory</div>
                        <h2 class="desk-card-title mb-0">
                            @if($viewAll || (!$selectedClassId && !$selectedSectionId))
                                All academic classes
                            @elseif($activeSection)
                                {{ $activeSection->my_class->name }} &mdash; Section {{ $activeSection->name }}
                            @elseif($currentClass)
                                {{ $currentClass->name }} &mdash; All sections
                            @else
                                Scholar register
                            @endif
                        </h2>
                    </div>
                    @if($activeSection && $activeSection->teacher)
                        <span class="desk-badge-outline font-size-xs">
                            <i class="icon-user-tie mr-1 text-secondary"></i> Class teacher: <strong>{{ $activeSection->teacher->name }}</strong>
                        </span>
                    @endif
                    <span class="desk-badge-neutral font-size-xs">
                        <span class="tabular-num">{{ $students->total() }}</span> in view
                    </span>
                </div>

                {{-- Action Toolbar --}}
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <button type="button" onclick="openAddStudentModal({{ $activeClassId }}, {{ $activeSectionId }}, '{{ addslashes($activeClassName) }}', '{{ addslashes($activeSectionName) }}')" class="btn btn-sm desk-btn-primary">
                        <i class="icon-user-plus mr-1"></i> Add to {{ $activeClassName }}-{{ $activeSectionName }}
                    </button>
                    <button type="button" onclick="openBulkImportModal({{ $activeClassId }}, {{ $activeSectionId }}, '{{ addslashes($activeClassName) }}', '{{ addslashes($activeSectionName) }}')" class="btn btn-sm desk-btn-secondary">
                        <i class="icon-file-spreadsheet mr-1"></i> Bulk intake
                    </button>
                    @if(Qs::userIsAccountManager())
                        <button type="button" onclick="triggerAutoAssignRolls({{ $activeClassId }}, {{ $activeSectionId }})" class="btn btn-sm desk-btn-secondary" title="Auto-assign sequential roll numbers alphabetically">
                            <i class="icon-list-numbered mr-1"></i> Auto roll #
                        </button>
                    @endif
                    <a href="{{ route($routePrefix . '.export_roster', ['class_id' => $activeClassId, 'section_id' => $activeSectionId]) }}" class="btn btn-sm desk-btn-secondary" title="Export roster as CSV">
                        <i class="icon-file-download mr-1"></i> Export roster
                    </a>
                    <a href="{{ route($routePrefix . '.export_udise', ['class_id' => $activeClassId]) }}" class="btn btn-sm desk-btn-secondary" title="Export UDISE+ / APAAR / PEN compliance workbook (.xlsx)">
                        <i class="icon-file-spreadsheet mr-1"></i> Export UDISE+ (.xlsx)
                    </a>
                    @if(Qs::userIsAccountManager())
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm desk-btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Distribute credentials">
                                <i class="icon-share2 mr-1"></i> Dispatch credentials
                            </button>
                            <div class="dropdown-menu dropdown-menu-right" style="font-size: 13px;">
                                <form action="{{ route('account_manager.credentials.dispatch_whatsapp') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="class_id" value="{{ $activeClassId }}">
                                    <button type="submit" class="dropdown-item py-1.5" onclick="return confirm('Dispatch credentials to unsent father mobile numbers in this class via WhatsApp?');">
                                        <i class="icon-phone-wave mr-2" style="color: #25D366;"></i> Send WhatsApp to unsent
                                    </button>
                                </form>
                                <form action="{{ route('account_manager.credentials.dispatch_email') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="class_id" value="{{ $activeClassId }}">
                                    <button type="submit" class="dropdown-item py-1.5" onclick="return confirm('Dispatch dual-access credentials email to unsent parents in this class?');">
                                        <i class="icon-envelop5 mr-2" style="color: #3B82F6;"></i> Send email to unsent
                                    </button>
                                </form>
                                <div class="dropdown-divider"></div>
                                <a href="{{ route('account_manager.credentials.download_zip', ['class_id' => $activeClassId]) }}" class="dropdown-item py-1.5">
                                    <i class="icon-file-zip mr-2" style="color: #181613;"></i> 1-Click ZIP Download (All)
                                </a>
                                <a href="{{ route('account_manager.credentials.download_zip', ['class_id' => $activeClassId, 'only_unsent' => 1]) }}" class="dropdown-item py-1.5">
                                    <i class="icon-file-zip mr-2" style="color: #877E71;"></i> ZIP Archive (Unsent Only)
                                </a>
                                <a href="{{ route('account_manager.credentials', ['tab' => 'students', 'open_settings' => 1]) }}" class="dropdown-item py-1.5">
                                    <i class="icon-cog3 mr-2"></i> School Email SMTP &amp; WhatsApp Setup
                                </a>
                                <a href="{{ route('account_manager.credentials', ['tab' => 'history']) }}" class="dropdown-item py-1.5">
                                    <i class="icon-history mr-2"></i> View dispatch history
                                </a>
                            </div>
                        </div>
                    @endif
                    <a href="{{ route($routePrefix . '.template', ['class_id' => $activeClassId, 'section_id' => $activeSectionId]) }}" class="btn btn-sm desk-btn-tertiary" title="Download CSV template for this section">
                        <i class="icon-download mr-1"></i> Template
                    </a>
                    <button type="button" class="btn btn-sm desk-btn-tertiary" onclick="window.print()">
                        <i class="icon-printer mr-1"></i> Print
                    </button>
                </div>
            </div>

            {{-- Inline Filter Search --}}
            <div class="desk-card-subheader py-2 px-3 border-bottom">
                <div class="row align-items-center" style="gap: 6px 0;">
                    <div class="col-md-7">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0" style="border-color: #E5DFD5;"><i class="icon-search4 font-size-xs text-muted"></i></span>
                            </div>
                            <input type="text" id="tableFilterInput" class="form-control border-left-0" placeholder="Filter roster by scholar name, admission no, or phone..." onkeyup="filterEnrolledTable()" style="border-color: #E5DFD5; height: 34px; border-radius: 0 6px 6px 0;">
                        </div>
                    </div>
                    <div class="col-md-5 text-md-right font-size-xs text-muted">
                        Showing <strong class="tabular-num">{{ $students->firstItem() ?? 0 }}-{{ $students->lastItem() ?? 0 }}</strong> of <strong class="tabular-num">{{ $students->total() }}</strong> scholars
                    </div>
                </div>
            </div>

            {{-- Master Table --}}
            <div class="table-responsive">
                <table class="table desk-table mb-0" id="scholarsMasterTable">
                    <thead>
                        <tr>
                            <th style="width: 44px;" class="text-center">#</th>
                            <th>Scholar</th>
                            <th>Admission no</th>
                            <th>Class &amp; section</th>
                            <th>Parent / guardian</th>
                            <th>Enrolled date</th>
                            <th>Status</th>
                            <th class="text-right" style="width: 190px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $index => $st)
                            @php
                                $u = $st->user;
                                $stStatus = $st->student_status ?? 'enrolled';
                                $statusBadgeClass = match($stStatus) {
                                    'graduated' => 'status-badge-success',
                                    'transferred', 'withdrawn' => 'status-badge-danger',
                                    default => 'status-badge-active'
                                };
                                $parentUser = $st->my_parent ?: null;
                                $fatherPhone = $st->father_phone ?: ($parentUser?->phone ?? '');
                                $fatherName = $st->father_name ?: ($parentUser?->name ?? 'Guardian on record');
                                $motherPhone = $st->mother_phone ?? '';
                                $siblingCount = $st->my_parent_id ? \App\Models\StudentRecord::withoutGlobalScopes()
                                    ->where('school_id', $st->school_id)
                                    ->where('my_parent_id', $st->my_parent_id)
                                    ->where('id', '!=', $st->id)
                                    ->count() : 0;
                            @endphp
                            <tr id="student-row-{{ $st->id }}">
                                <td class="text-center text-muted tabular-num font-size-xs">{{ $students->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        <div class="scholar-avatar flex-shrink-0">
                                            {{ strtoupper(substr($u->name ?? 'S', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="scholar-name d-flex align-items-center flex-wrap" style="gap: 6px;">
                                                <span>{{ $u->name ?? 'Unknown student' }}</span>
                                                @if($siblingCount > 0)
                                                    <span class="badge border font-size-xs" style="background: #F0ECE4; color: #181613; border-color: #E5DFD5; font-weight: 500;" title="Linked to {{ $siblingCount }} sibling ward(s)">
                                                        <i class="icon-users4 mr-0.5"></i> {{ $siblingCount }} sibling{{ $siblingCount > 1 ? 's' : '' }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="font-size-xs text-muted">
                                                <span>{{ $u->email ?? 'No email' }}</span>
                                                @if($u->phone)
                                                    <span class="ml-2">&bull; {{ $u->phone }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="desk-adm-badge tabular-num" onclick="copyText('{{ $st->adm_no }}', 'Admission no')" title="Click to copy">
                                        {{ $st->adm_no }}
                                        <i class="icon-copy3 ml-1 text-muted" style="font-size: 10px;"></i>
                                    </span>
                                </td>
                                <td>
                                    <span class="font-weight-semibold text-dark font-size-xs">
                                        {{ $st->my_class->name ?? 'Class #' . $st->my_class_id }}
                                    </span>
                                    @if($st->section)
                                        <span class="text-muted font-size-xs ml-1">({{ $st->section->name }})</span>
                                    @endif
                                    @if($st->roll_no || $st->roll_number)
                                        <div class="font-size-xs text-muted tabular-num">Roll: #{{ $st->roll_number ?: $st->roll_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-size-xs font-weight-semibold text-dark">{{ $fatherName }}</div>
                                    @if($fatherPhone)
                                        <div class="font-size-xs text-muted">
                                            <a href="tel:{{ $fatherPhone }}" class="text-muted"><i class="icon-phone2 mr-1"></i>{{ $fatherPhone }}</a>
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $fatherPhone) }}" target="_blank" class="ml-1 text-success" title="WhatsApp message"><i class="icon-bubbles4"></i></a>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-size-xs text-muted tabular-num">
                                        {{ $st->adm_date ? \Carbon\Carbon::parse($st->adm_date)->format('M d, Y') : 'N/A' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge {{ $statusBadgeClass }}">
                                        {{ ucfirst($stStatus) }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="d-inline-flex align-items-center" style="gap: 4px;">
                                        <button type="button" class="btn btn-sm desk-table-action" onclick="openStudentDossier({{ $st->id }})" title="Student 360° dossier">
                                            <i class="icon-eye mr-0.5"></i> 360°
                                        </button>
                                        @if(Qs::userIsAccountManager())
                                            <button type="button" class="btn btn-sm desk-table-action" onclick="openTransferModal({{ $st->id }}, '{{ addslashes($u->name ?? '') }}', {{ $st->my_class_id }}, {{ $st->section_id ?: 0 }})" title="Transfer class or section">
                                                <i class="icon-transmission mr-0.5"></i> Transfer
                                            </button>
                                            <a href="{{ route('account_manager.id_cards.student', $st->id) }}" target="_blank" class="btn btn-sm desk-table-action" title="Print CR80 student ID card">
                                                <i class="icon-vcard mr-0.5"></i> ID
                                            </a>
                                        @endif
                                        <button type="button" class="btn btn-sm desk-table-action" onclick="openEditStudentModal({{ $st->id }}, '{{ addslashes($u->name ?? '') }}', '{{ $u->gender ?? 'Male' }}', '{{ $u->phone ?? '' }}', '{{ $u->dob ?? '' }}', '{{ $st->adm_date ?? '' }}', '{{ addslashes($u->address ?? '') }}', '{{ $u->state_id ?? '' }}', '{{ $u->lga_id ?? '' }}', '{{ addslashes($fatherName) }}', '{{ $fatherPhone }}', '{{ $motherPhone }}', {{ $st->my_class_id }}, {{ $st->section_id ?: 0 }}, '{{ $st->roll_number ?: ($st->roll_no ?? '') }}', '{{ $u->email ?? '' }}')" title="Edit profile">
                                            <i class="icon-pencil5"></i>
                                        </button>
                                        <a href="{{ route('fees.challan', $st->id) }}" target="_blank" class="btn btn-sm desk-table-action" title="Print 3-fold challan">
                                            <i class="icon-file-text2"></i>
                                        </a>
                                        @if(Qs::userIsAccountManager())
                                            <button type="button" class="btn btn-sm desk-table-action" onclick="openResetPasswordModal({{ $u->id }}, '{{ addslashes($u->name ?? 'Student') }}', '{{ $u->email ?? '' }}')" title="Reset password">
                                                <i class="icon-key"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <div class="mb-2"><i class="icon-users4" style="font-size: 32px; color: #877E71;"></i></div>
                                    <div class="font-weight-semibold text-dark mb-1">No scholars found in this view</div>
                                    <div class="font-size-xs text-muted mb-3">Enroll a scholar individually or use bulk intake to populate this class.</div>
                                    <div class="d-flex align-items-center justify-content-center" style="gap: 8px;">
                                        <button type="button" onclick="openAddStudentModal({{ $activeClassId }}, {{ $activeSectionId }}, '{{ addslashes($activeClassName) }}', '{{ addslashes($activeSectionName) }}')" class="btn btn-sm desk-btn-primary">
                                            Add scholar
                                        </button>
                                        <button type="button" onclick="openBulkImportModal({{ $activeClassId }}, {{ $activeSectionId }}, '{{ addslashes($activeClassName) }}', '{{ addslashes($activeSectionName) }}')" class="btn btn-sm desk-btn-secondary">
                                            Bulk intake
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($students->hasPages())
                <div class="p-3 px-4 d-flex align-items-center justify-content-between border-top flex-wrap" style="border-color: #E5DFD5; gap: 8px;">
                    <div class="text-muted font-size-xs">Showing <span class="tabular-num">{{ $students->firstItem() }}</span> to <span class="tabular-num">{{ $students->lastItem() }}</span> of <span class="tabular-num">{{ $students->total() }}</span> scholars</div>
                    <div>{{ $students->links() }}</div>
                </div>
            @endif
        </div>

    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 2: FACULTY & TEACHER ASSIGNMENTS DESK                                 --}}
    {{-- ========================================================================= --}}
    <div id="teachersDeskPane" style="{{ $activeTab === 'teachers' ? '' : 'display: none;' }}">

        {{-- Class Filter Switcher for Teacher Assignments --}}
        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap: 8px;">
            <div class="desk-section-eyebrow">
                Faculty Role Allocations &bull; {{ $classes->count() }} grades configured
            </div>
            <div>
                <a href="{{ route($routePrefix, ['tab' => 'teachers', 'view_all' => 1]) }}" class="btn btn-sm {{ ($viewAll || (!$selectedClassId && !$selectedSectionId)) ? 'desk-pill-active' : 'desk-pill-inactive' }}">
                    <i class="icon-list mr-1"></i> All classes
                </a>
            </div>
        </div>

        <div class="classes-grid mb-4">
            @foreach($classes as $c)
                @php
                    $isThisClassActive = (!$viewAll && $selectedClassId == $c->id);
                    $assignedTeachersCount = $c->sections->filter(fn($s) => !empty($s->teacher_id))->count();
                @endphp
                <div class="class-grid-card {{ $isThisClassActive ? 'class-card-active' : '' }}" onclick="window.location.href='{{ route($routePrefix, ['tab' => 'teachers', 'class_id' => $c->id, 'section_id' => $c->sections->first()?->id]) }}'">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center" style="min-width: 0; gap: 10px;">
                            <div class="class-avatar {{ $isThisClassActive ? 'avatar-active' : '' }}">
                                <i class="icon-user-tie"></i>
                            </div>
                            <div style="min-width: 0;">
                                <div class="class-name text-truncate" title="{{ $c->name }}">{{ $c->name }}</div>
                                <div class="class-meta font-size-xs">
                                    <span class="tabular-num">{{ $assignedTeachersCount }}</span> of <span class="tabular-num">{{ $c->sections->count() }}</span> sections staffed
                                </div>
                            </div>
                        </div>
                        @if($isThisClassActive)
                            <span class="desk-badge-active">Active</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Section Class Teachers (Form Mentors) --}}
        <div class="desk-card mb-4">
            <div class="desk-card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div>
                    <h2 class="desk-card-title mb-0">Section Class Teachers</h2>
                    <div class="font-size-xs text-muted">Class mentors oversee morning attendance, student dossiers, and roll calls.</div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @if(Qs::userIsAccountManager())
                        <a href="{{ route('account_manager.student_management.export_faculty_matrix') }}" class="btn btn-sm desk-btn-secondary">
                            <i class="icon-file-download mr-1"></i> Export matrix (CSV)
                        </a>
                        <a href="{{ route('account_manager.credentials', ['tab' => 'teachers']) }}" class="btn btn-sm desk-btn-primary">
                            <i class="icon-user-plus mr-1"></i> Add faculty
                        </a>
                    @endif
                    <span class="desk-badge-neutral font-size-xs">
                        <span class="tabular-num">{{ $classes->sum(fn($c) => $c->sections->count()) }}</span> total sections
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table desk-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 44px;" class="text-center">#</th>
                            <th>Class &amp; section</th>
                            <th>Scholars</th>
                            <th>Current class teacher</th>
                            <th style="width: 320px;">Assign faculty</th>
                            <th class="text-right" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $renderSections = collect();
                            if ($viewAll || !$selectedClassId) {
                                foreach($classes as $c) {
                                    foreach($c->sections as $s) {
                                        $renderSections->push($s);
                                    }
                                }
                            } else {
                                $c = $classes->firstWhere('id', $selectedClassId);
                                if ($c) {
                                    $renderSections = $c->sections;
                                }
                            }
                            $secCounter = 1;
                        @endphp
                        @forelse($renderSections as $sec)
                            @php
                                $teacher = $sec->teacher;
                                $studentCount = $sec->student_record ? $sec->student_record->count() : 0;
                            @endphp
                            <tr id="sec-teacher-row-{{ $sec->id }}">
                                <td class="text-center text-muted tabular-num font-size-xs">{{ $secCounter++ }}</td>
                                <td>
                                    <span class="font-weight-semibold text-dark">{{ $sec->my_class->name }}</span>
                                    <span class="text-muted font-size-xs ml-1">Section {{ $sec->name }}</span>
                                </td>
                                <td>
                                    <span class="font-size-xs text-muted tabular-num">{{ $studentCount }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 8px;" id="current-teacher-badge-{{ $sec->id }}">
                                        @if($teacher)
                                            <div class="scholar-avatar flex-shrink-0" style="width: 28px; height: 28px; font-size: 11px;">
                                                {{ strtoupper(substr($teacher->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-weight-semibold text-dark font-size-xs">{{ $teacher->name }}</div>
                                                <div class="font-size-xs text-muted">{{ $teacher->phone ?: $teacher->email }}</div>
                                            </div>
                                        @else
                                            <span class="status-badge status-badge-neutral font-size-xs">Unassigned</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <select class="form-control form-control-sm desk-select" id="sec-teacher-select-{{ $sec->id }}">
                                        <option value="0">Unassigned (Remove teacher)</option>
                                        @foreach($teachers as $t)
                                            <option value="{{ $t->id }}" {{ $sec->teacher_id == $t->id ? 'selected' : '' }}>
                                                {{ $t->name }} ({{ $t->phone ?: 'Faculty' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm desk-btn-primary" onclick="saveSectionTeacherAssignment({{ $sec->id }}, this)">
                                        Save
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted font-size-xs">No sections found for this class view.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Course Subject Instructors --}}
        <div class="desk-card mb-4">
            <div class="desk-card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div>
                    <h2 class="desk-card-title mb-0">Course Subject Instructors</h2>
                    <div class="font-size-xs text-muted">Subject instructors enter marks, grade assessments, and track curriculum pacing.</div>
                </div>
                <span class="desk-badge-neutral font-size-xs">
                    <span class="tabular-num">{{ $classes->sum(fn($c) => $c->subjects ? $c->subjects->count() : 0) }}</span> total courses
                </span>
            </div>

            <div class="table-responsive">
                <table class="table desk-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 44px;" class="text-center">#</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Code</th>
                            <th>Current instructor</th>
                            <th style="width: 320px;">Assign instructor</th>
                            <th class="text-right" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $renderSubjects = collect();
                            if ($viewAll || !$selectedClassId) {
                                foreach($classes as $c) {
                                    if ($c->subjects) {
                                        foreach($c->subjects as $sub) {
                                            $renderSubjects->push($sub);
                                        }
                                    }
                                }
                            } else {
                                $c = $classes->firstWhere('id', $selectedClassId);
                                if ($c && $c->subjects) {
                                    $renderSubjects = $c->subjects;
                                }
                            }
                            $subCounter = 1;
                        @endphp
                        @forelse($renderSubjects as $sub)
                            @php
                                $subTeacher = $sub->teacher;
                            @endphp
                            <tr id="sub-teacher-row-{{ $sub->id }}">
                                <td class="text-center text-muted tabular-num font-size-xs">{{ $subCounter++ }}</td>
                                <td>
                                    <span class="font-weight-semibold text-dark font-size-xs">{{ $sub->my_class->name }}</span>
                                </td>
                                <td>
                                    <div class="font-weight-semibold text-dark font-size-xs">{{ $sub->name }}</div>
                                </td>
                                <td>
                                    <span class="desk-code-badge font-size-xs">{{ $sub->slug }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 8px;" id="current-sub-teacher-badge-{{ $sub->id }}">
                                        @if($subTeacher)
                                            <div class="scholar-avatar flex-shrink-0" style="width: 28px; height: 28px; font-size: 11px;">
                                                {{ strtoupper(substr($subTeacher->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-weight-semibold text-dark font-size-xs">{{ $subTeacher->name }}</div>
                                                <div class="font-size-xs text-muted">{{ $subTeacher->phone ?: $subTeacher->email }}</div>
                                            </div>
                                        @else
                                            <span class="status-badge status-badge-neutral font-size-xs">Unassigned</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <select class="form-control form-control-sm desk-select" id="sub-teacher-select-{{ $sub->id }}">
                                        <option value="0">Unassigned</option>
                                        @foreach($teachers as $t)
                                            <option value="{{ $t->id }}" {{ $sub->teacher_id == $t->id ? 'selected' : '' }}>
                                                {{ $t->name }} ({{ $t->phone ?: 'Faculty' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm desk-btn-primary" onclick="saveSubjectTeacherAssignment({{ $sub->id }}, this)">
                                        Save
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted font-size-xs">No subjects configured for this class view.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

{{-- ========================================================================= --}}
{{-- MODAL 1: ADD SINGLE SCHOLAR                                               --}}
{{-- ========================================================================= --}}
<div id="addStudentModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 820px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Scholar registration</div>
                <h3 class="desk-modal-title" id="addStudentModalTitle">
                    Add scholar to {{ $activeClassName }} &mdash; Section {{ $activeSectionName }}
                </h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('addStudentModal')">&times;</button>
        </div>

        <div class="desk-modal-body" style="max-height: 80vh; overflow-y: auto;">
            <form id="addStudentForm" method="POST" action="{{ route($routePrefix . '.store') }}" enctype="multipart/form-data" onsubmit="submitSingleStudentAjax(event)">
                @csrf
                <input type="hidden" name="admission_date" value="{{ date('Y-m-d') }}">

                {{-- Passport Photo Upload Section --}}
                <div class="d-flex align-items-center mb-4 p-3 desk-inner-card" style="gap: 16px;">
                    <div class="position-relative flex-shrink-0" style="width: 76px; height: 76px;">
                        <div id="addStudentPhotoPlaceholder" class="w-100 h-100 rounded-circle d-flex align-items-center justify-content-center border" style="background: #F4F1EA; border-color: #E5DFD5; color: #877E71; font-size: 26px; cursor: pointer;" onclick="document.getElementById('addStudentPhotoInput').click()" title="Click to upload student photo">
                            <i class="icon-camera"></i>
                        </div>
                        <img id="addStudentPhotoPreview" src="#" alt="Preview" class="w-100 h-100 rounded-circle border" style="display: none; object-fit: cover; border-color: #D3CDC1; cursor: pointer;" onclick="document.getElementById('addStudentPhotoInput').click()" title="Click to change photo">
                        <input type="file" name="photo" id="addStudentPhotoInput" accept="image/png, image/jpeg, image/jpg, image/webp" class="d-none" onchange="previewAddStudentPhoto(event)">
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="desk-label mb-1 font-weight-semibold">Student Passport Photo</label>
                            <button type="button" id="addStudentPhotoClearBtn" class="btn btn-sm text-danger p-0 font-size-xs" style="display: none;" onclick="clearAddStudentPhoto()">
                                <i class="icon-cross2 mr-0.5"></i> Remove photo
                            </button>
                        </div>
                        <div class="font-size-xs text-muted mb-2">Upload clean portrait photo for official ID cards and academic dossier. Supports JPG, PNG, WEBP (Max: 5MB).</div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <button type="button" class="btn btn-sm desk-btn-secondary py-1 px-2.5 font-size-xs" onclick="document.getElementById('addStudentPhotoInput').click()">
                                <i class="icon-upload mr-1"></i> Choose photo file
                            </button>
                            <span class="font-size-xs text-muted">or specify URL:</span>
                            <input type="url" name="photo_url" placeholder="https://example.com/photo.jpg" class="form-control desk-input form-control-sm" style="max-width: 260px;">
                        </div>
                    </div>
                </div>

                {{-- Section 1: Personal identity --}}
                <div class="desk-form-legend">1. Personal Identity &amp; Demographics</div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">First name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" required placeholder="First name" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Middle name</label>
                        <input type="text" name="middle_name" placeholder="Optional" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Last name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" required placeholder="Last name" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="desk-label">Gender <span class="text-danger">*</span></label>
                        <select name="gender" required class="form-control desk-select">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="desk-label">Date of birth</label>
                        <input type="date" name="date_of_birth" id="addStudentDob" class="form-control desk-input" onchange="checkAgeClassCompatibility()">
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Student initial password: DOB (DDMMYYYY, e.g. 15052012)</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="desk-label">Blood group</label>
                        <select name="blood_group" class="form-control desk-select">
                            <option value="">Optional</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="desk-label">Aadhaar / National ID</label>
                        <input type="text" name="national_id" placeholder="Govt ID / Aadhaar" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Religion</label>
                        <select name="religion" class="form-control desk-select">
                            <option value="">Select religion (Optional)</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Muslim">Muslim</option>
                            <option value="Christian">Christian</option>
                            <option value="Sikh">Sikh</option>
                            <option value="Jain">Jain</option>
                            <option value="Buddhist">Buddhist</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Category / Caste</label>
                        <select name="category" class="form-control desk-select">
                            <option value="General">General</option>
                            <option value="OBC">OBC (Other Backward Class)</option>
                            <option value="SC">SC (Scheduled Caste)</option>
                            <option value="ST">ST (Scheduled Tribe)</option>
                            <option value="EWS">EWS (Economically Weaker Section)</option>
                        </select>
                    </div>
                </div>

                {{-- Section 2: Academic placement --}}
                <div class="desk-form-legend mt-2">2. Academic Placement &amp; Enrolment</div>

                {{-- Age vs. Class Regulatory Placement Check --}}
                <div id="ageClassAdvisoryBox" style="display: none;" class="p-2.5 mb-3 desk-inner-card font-size-xs" style="background: #FFFBEB; border-color: #FCD34D;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <i class="icon-warning22 text-warning font-size-sm"></i>
                            <span id="ageAdvisoryText" class="text-dark"></span>
                        </div>
                        <button type="button" id="btnAutoSwitchClass" class="btn btn-xs desk-btn-primary py-0.5 px-2" style="display: none;" onclick="applySuggestedClass()">
                            Auto-switch class
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Class <span class="text-danger">*</span></label>
                        <select name="my_class_id" id="modalAddClassSelect" required class="form-control desk-select" onchange="updateModalSections(this.value, 'modalAddSectionSelect'); checkAgeClassCompatibility();">
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" data-sections="{{ json_encode($c->sections) }}" {{ $activeClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Section <span class="text-danger">*</span></label>
                        <select name="section_id" id="modalAddSectionSelect" required class="form-control desk-select">
                            @if($currentClass)
                                @foreach($currentClass->sections as $s)
                                    <option value="{{ $s->id }}" {{ $activeSectionId == $s->id ? 'selected' : '' }}>Section {{ $s->name }}</option>
                                @endforeach
                            @else
                                <option value="">Default section</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Roll number</label>
                        <input type="text" name="roll_number" placeholder="Auto if blank" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Previous school attended</label>
                        <input type="text" name="previous_school" placeholder="School name & city (if transfer student)" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Admission date</label>
                        <input type="date" name="admission_date" value="{{ date('Y-m-d') }}" class="form-control desk-input">
                    </div>
                </div>

                {{-- Section 3: Parent and family details --}}
                <div class="desk-form-legend mt-2">3. Parent &amp; Guardian (Single Family Account)</div>
                
                {{-- Multi-Ward Automatic Family Linking Notice --}}
                <div class="mb-3 p-2.5 desk-inner-card font-size-xs d-flex align-items-center" style="gap: 8px; background: #F8FAFC; border-color: #E2E8F0;">
                    <i class="icon-info22 text-primary" style="font-size: 16px;"></i>
                    <div style="line-height: 1.4;">
                        <strong>Single Family Login:</strong> Entering an existing registered parent's phone number links this student directly to that family account without generating duplicate parent credentials.
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Father / Primary Guardian Name &amp; Phone <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="father_name" placeholder="Full name" class="form-control desk-input" style="border-radius: 6px 0 0 6px;">
                            <input type="text" name="father_phone" required placeholder="Phone number" class="form-control desk-input" style="border-radius: 0 6px 6px 0;">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Father email &amp; occupation</label>
                        <div class="input-group">
                            <input type="email" name="father_email" placeholder="Email address" class="form-control desk-input" style="border-radius: 6px 0 0 6px;">
                            <input type="text" name="father_occupation" placeholder="Occupation" class="form-control desk-input" style="border-radius: 0 6px 6px 0;">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Mother's name and phone</label>
                        <div class="input-group">
                            <input type="text" name="mother_name" placeholder="Full name" class="form-control desk-input" style="border-radius: 6px 0 0 6px;">
                            <input type="text" name="mother_phone" placeholder="Phone number" class="form-control desk-input" style="border-radius: 0 6px 6px 0;">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Mother email &amp; occupation</label>
                        <div class="input-group">
                            <input type="email" name="mother_email" placeholder="Email address" class="form-control desk-input" style="border-radius: 6px 0 0 6px;">
                            <input type="text" name="mother_occupation" placeholder="Occupation" class="form-control desk-input" style="border-radius: 0 6px 6px 0;">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Legal guardian name <span class="text-muted font-weight-normal">(If applicable)</span></label>
                        <input type="text" name="guardian_name" placeholder="Guardian name" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Guardian phone</label>
                        <input type="text" name="guardian_phone" placeholder="Guardian phone" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Relationship to student</label>
                        <input type="text" name="guardian_relation" placeholder="e.g. Uncle, Grandparent" class="form-control desk-input">
                    </div>
                </div>

                {{-- Section 4: Contact & Residential Address --}}
                <div class="desk-form-legend mt-2">4. Student Contact &amp; Residential Address</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Student phone <span class="text-muted font-weight-normal">(Optional)</span></label>
                        <input type="text" name="student_phone" placeholder="Contact number" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Student login email <span class="text-muted font-weight-normal">(Auto-generated if blank)</span></label>
                        <input type="email" name="student_email" placeholder="student@school.internal" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">State</label>
                        <select name="state_id" id="modalAddStateSelect" onchange="loadModalDistricts(this.value, 'modalAddDistrictSelect')" class="form-control desk-select">
                            <option value="">Select state</option>
                            @foreach($states as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">District</label>
                        <select name="lga_id" id="modalAddDistrictSelect" class="form-control desk-select">
                            <option value="">Select state first</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">City / Town</label>
                        <input type="text" name="city" placeholder="City or Town" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="desk-label">Street address</label>
                        <input type="text" name="address" placeholder="Residential building, street, landmark" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">PIN / Postal code</label>
                        <input type="text" name="postal_code" placeholder="Postal code" class="form-control desk-input">
                    </div>
                </div>

                {{-- Section 5: Logistics, Safety & Medical --}}
                <div class="desk-form-legend mt-2">5. Logistics, Safety &amp; Health</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Emergency contact person</label>
                        <input type="text" name="emergency_contact_name" placeholder="Full name" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Emergency telephone number</label>
                        <input type="text" name="emergency_contact_phone" placeholder="Emergency contact phone" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">School bus transport</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white" style="border-color: #E5DFD5;">
                                    <input type="checkbox" name="transport_required" value="1">
                                </span>
                            </div>
                            <input type="text" name="transport_route" placeholder="Route name or stop (if bus needed)" class="form-control desk-input">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Hostel accommodation</label>
                        <div class="d-flex align-items-center p-2 desk-inner-card" style="height: 38px;">
                            <label class="d-flex align-items-center font-size-xs text-dark mb-0" style="gap: 6px; cursor: pointer;">
                                <input type="checkbox" name="hostel_required" value="1"> Scholar requires hostel / boarding accommodation
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">APAAR ID (12-digit Academic ID)</label>
                        <input type="text" name="apaar_id" placeholder="e.g. 123456789012" maxlength="40" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">UDISE+ PEN Number</label>
                        <input type="text" name="pen_number" placeholder="Permanent Education Number" maxlength="40" class="form-control desk-input">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="desk-label">Social Category (UDISE+)</label>
                        <select name="social_category" class="form-control desk-input">
                            <option value="General">General</option>
                            <option value="OBC">OBC</option>
                            <option value="SC">SC</option>
                            <option value="ST">ST</option>
                            <option value="EWS">EWS</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Medical alert / Allergies / Dietary</label>
                        <input type="text" name="medical_alert" placeholder="e.g. Asthma, Peanut allergy, Diabetic" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Internal administrative notes</label>
                        <input type="text" name="notes" placeholder="Special admissions remarks or exemptions" class="form-control desk-input">
                    </div>
                </div>

                <button type="submit" id="btnSubmitAddStudent" class="btn desk-btn-primary btn-block py-2.5 mt-2">
                    Register scholar and generate credentials
                </button>
            </form>

            {{-- Post-Enrollment Generated Credentials Card --}}
            <div id="singleStudentSuccessCard" style="display: none;" class="p-3 mt-3 desk-card border text-center">
                <div class="mb-2 text-success">
                    <i class="icon-checkmark-circle" style="font-size: 32px;"></i>
                </div>
                <h4 class="font-weight-semibold text-dark mb-1" id="successScholarName">Scholar and parent accounts registered</h4>
                <p class="text-muted font-size-xs mb-3">Admission number and login credentials are ready for issuance.</p>

                <div class="row text-left mb-3">
                    {{-- Scholar Credentials --}}
                    <div class="col-md-6 mb-2 mb-md-0">
                        <div class="p-3 desk-inner-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="desk-section-eyebrow" style="color: #181613;">Scholar login</span>
                                <span class="desk-badge-active font-size-xs">Student portal</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless font-size-xs mb-0">
                                    <tr><td class="text-muted" style="width: 115px;">Adm no:</td><td class="font-weight-semibold tabular-num" id="successAdmNo">-</td></tr>
                                    <tr><td class="text-muted">Login ID (Email):</td><td class="font-weight-semibold" id="successEmail">-</td></tr>
                                    <tr><td class="text-muted">Password (DOB):</td><td class="font-weight-semibold text-danger tabular-num" id="successPassword">-</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Parent Credentials --}}
                    <div class="col-md-6">
                        <div class="p-3 desk-inner-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="desk-section-eyebrow" style="color: #877E71;">Parent account</span>
                                <span class="desk-badge-neutral font-size-xs" id="successParentStatusBadge">Parent portal</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless font-size-xs mb-0">
                                    <tr><td class="text-muted" style="width: 115px;">Parent:</td><td class="font-weight-semibold text-dark" id="successParentName">-</td></tr>
                                    <tr><td class="text-muted">Login ID (Phone):</td><td class="font-weight-semibold text-dark tabular-num" id="successParentLogin">-</td></tr>
                                    <tr><td class="text-muted">Password:</td><td class="font-weight-semibold text-danger tabular-num" id="successParentPassword">-</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-center flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-sm desk-btn-primary" onclick="copyCompleteFamilySlip()">
                        <i class="icon-copy3 mr-1"></i> Copy login credentials
                    </button>
                    <button type="button" class="btn btn-sm desk-btn-secondary" onclick="openAddStudentModal()">
                        <i class="icon-plus2 mr-1"></i> Add another scholar
                    </button>
                    <button type="button" class="btn btn-sm desk-btn-secondary" onclick="closeModal('addStudentModal'); location.reload();">
                        Done &amp; refresh
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 2: BULK CSV INTAKE                                                  --}}
{{-- ========================================================================= --}}
<div id="bulkImportModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 820px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Batch intake</div>
                <h3 class="desk-modal-title" id="bulkImportModalTitle">
                    Bulk intake &mdash; {{ $activeClassName }} (Section {{ $activeSectionName }})
                </h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('bulkImportModal')">&times;</button>
        </div>

        <div class="desk-modal-body">
            {{-- Step 1: Upload --}}
            <div id="csvUploadSection">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3 p-3 desk-inner-card" style="gap: 10px;">
                    <div class="font-size-xs text-muted">
                        Scholars in this file will be enrolled into <strong id="csvScopedTargetText" class="text-dark">{{ $activeClassName }} &mdash; Section {{ $activeSectionName }}</strong>.
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <a id="btnDownloadScopedTemplate" href="{{ route($routePrefix . '.template', ['class_id' => $activeClassId, 'section_id' => $activeSectionId]) }}" class="btn btn-sm desk-btn-secondary">
                            <i class="icon-download mr-1"></i> CSV Template
                        </a>
                        <a href="{{ route($routePrefix . '.template', ['class_id' => $activeClassId, 'section_id' => $activeSectionId, 'format' => 'xlsx']) }}" class="btn btn-sm desk-btn-secondary">
                            <i class="icon-file-spreadsheet mr-1"></i> Excel (.xlsx) Template
                        </a>
                    </div>
                </div>

                <div id="csvDropzone" class="desk-dropzone mb-3" onclick="document.getElementById('csvFileInput').click()">
                    <i class="icon-file-spreadsheet mb-2" style="font-size: 36px; color: #877E71;"></i>
                    <div class="font-weight-semibold text-dark font-size-sm mb-1">Click to browse or drop Excel (.xlsx) or CSV file here</div>
                    <div class="text-muted font-size-xs mb-2">Supports .xlsx, .xls, and .csv formats up to 10MB</div>
                    <input type="file" id="csvFileInput" accept=".csv,.txt,.xlsx,.xls" style="display: none;" onchange="handleCsvFileSelected(this)">
                    <span id="csvSelectedFileName" class="desk-badge-active" style="display: none;"></span>
                </div>

                <div class="p-3 desk-inner-card mb-3">
                    <label class="desk-label mb-1">Optional: Bulk Student Photos (.zip)</label>
                    <input type="file" id="photosZipInput" accept=".zip" class="form-control-file font-size-xs">
                    <small class="text-muted d-block mt-1">Name images inside the ZIP to match the spreadsheet <code>photo_url</code> filename (or scholar <code>roll_number</code>, e.g. <code>101.jpg</code>).</small>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="button" id="previewCsvBtn" onclick="submitCsvPreview()" class="btn desk-btn-primary" disabled>
                        Validate and preview
                    </button>
                </div>
            </div>

            {{-- Step 2: Validation Preview --}}
            <div id="csvPreviewSection" style="display: none;">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
                    <div class="font-size-xs text-muted">
                        Total rows: <strong id="previewTotalRows" class="text-dark tabular-num">0</strong> &bull;
                        Valid: <strong id="previewValidRows" class="text-success tabular-num">0</strong> &bull;
                        Errors: <strong id="previewInvalidRows" class="text-danger tabular-num">0</strong>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" onclick="resetCsvModal()" class="btn btn-sm desk-btn-secondary">
                            Choose another file
                        </button>
                        <button type="button" id="commitImportBtn" onclick="submitCsvCommit()" class="btn btn-sm desk-btn-primary">
                            Enroll <span id="commitCountBadge" class="tabular-num">0</span> scholars
                        </button>
                    </div>
                </div>

                <div class="table-responsive border rounded mb-3" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-sm desk-table mb-0 font-size-xs">
                        <thead>
                            <tr>
                                <th style="width: 36px;">#</th>
                                <th style="width: 70px;">Status</th>
                                <th>Scholar</th>
                                <th>Class &amp; sec</th>
                                <th>Gender</th>
                                <th>Parent contact</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="csvPreviewTableBody"></tbody>
                    </table>
                </div>
            </div>

            {{-- Step 3: Generated Credentials Manifest --}}
            <div id="csvSuccessReport" style="display: none;" class="p-3 text-center">
                <div class="mb-2 text-success">
                    <i class="icon-checkmark-circle" style="font-size: 32px;"></i>
                </div>
                <h4 class="font-weight-semibold text-dark mb-1">Batch intake complete</h4>
                <p class="text-muted font-size-xs mb-3" id="csvSuccessMessage">Scholars and parent accounts have been generated.</p>

                <div class="table-responsive border rounded mb-3 text-left" style="max-height: 320px; overflow-y: auto;">
                    <table class="table table-sm desk-table mb-0 font-size-xs" id="credentialsManifestTable">
                        <thead>
                            <tr>
                                <th>Adm no</th>
                                <th>Scholar name</th>
                                <th>Class &amp; sec</th>
                                <th>Scholar login (Email)</th>
                                <th>Scholar password (DOB)</th>
                                <th>Parent name</th>
                                <th>Parent login (Phone)</th>
                                <th>Parent password</th>
                            </tr>
                        </thead>
                        <tbody id="credentialsManifestTableBody"></tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-center flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-sm desk-btn-primary" onclick="copyManifestCredentials()">
                        <i class="icon-copy3 mr-1"></i> Copy credentials (TSV)
                    </button>
                    <button type="button" class="btn btn-sm desk-btn-secondary" onclick="downloadManifestCsv()">
                        <i class="icon-file-spreadsheet mr-1"></i> Download CSV
                    </button>
                    <button type="button" class="btn btn-sm desk-btn-tertiary" onclick="closeModal('bulkImportModal'); location.reload();">
                        Close &amp; refresh
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 3: EDIT SCHOLAR PROFILE                                             --}}
{{-- ========================================================================= --}}
<div id="editStudentModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 640px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Profile editor</div>
                <h3 class="desk-modal-title">Update scholar record</h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('editStudentModal')">&times;</button>
        </div>

        <div class="desk-modal-body">
            <form id="editStudentForm" method="POST" onsubmit="submitEditStudentAjax(event)">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">First name</label>
                        <input type="text" name="first_name" id="editFirstName" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Last name</label>
                        <input type="text" name="last_name" id="editLastName" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Gender</label>
                        <select name="gender" id="editGender" class="form-control desk-select">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Student phone</label>
                        <input type="text" name="student_phone" id="editStudentPhone" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Date of birth</label>
                        <input type="date" name="date_of_birth" id="editDob" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Admission date</label>
                        <input type="date" name="admission_date" id="editAdmDate" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Father's name</label>
                        <input type="text" name="father_name" id="editFatherName" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Father's phone</label>
                        <input type="text" name="father_phone" id="editFatherPhone" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Mother's phone</label>
                        <input type="text" name="mother_phone" id="editMotherPhone" class="form-control desk-input">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">Roll number</label>
                        <input type="text" name="roll_number" id="editRollNumber" class="form-control desk-input">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">State</label>
                        <select name="state_id" id="editStateSelect" onchange="loadModalDistricts(this.value, 'editDistrictSelect')" class="form-control desk-select">
                            <option value="">Select state</option>
                            @foreach($states as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="desk-label">District</label>
                        <select name="lga_id" id="editDistrictSelect" class="form-control desk-select">
                            <option value="">Select state first</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="desk-label">Residential address</label>
                    <input type="text" name="address" id="editAddress" class="form-control desk-input">
                </div>

                <button type="submit" id="btnSaveEditStudent" class="btn desk-btn-primary btn-block py-2">
                    Save changes
                </button>
            </form>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 4: INSTANT PASSWORD RESET                                           --}}
{{-- ========================================================================= --}}
@if(Qs::userIsAccountManager())
<div id="resetPasswordModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 440px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Security credentials</div>
                <h3 class="desk-modal-title">Reset password</h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('resetPasswordModal')">&times;</button>
        </div>
        <div class="desk-modal-body text-center">
            <div class="mb-2 text-muted">
                <i class="icon-key" style="font-size: 28px;"></i>
            </div>
            <h5 class="font-weight-semibold text-dark mb-1" id="resetStudentName">-</h5>
            <p class="text-muted font-size-xs mb-3">Generate a secure temporary password. The scholar will update it on first login.</p>

            <div id="resetResultBox" style="display: none;" class="p-3 mb-3 desk-inner-card">
                <div class="font-size-xs text-muted mb-1">Temporary password:</div>
                <div class="font-weight-semibold font-monospace text-danger font-size-sm" id="resetNewPassword">-</div>
                <button type="button" class="btn btn-sm desk-btn-secondary mt-2" onclick="copyText(document.getElementById('resetNewPassword').textContent, 'Password')">
                    <i class="icon-copy3 mr-1"></i> Copy password
                </button>
            </div>

            <button type="button" id="btnExecuteResetPassword" onclick="executeResetPassword()" class="btn desk-btn-primary btn-block py-2">
                Generate new password
            </button>
        </div>
    </div>
</div>
@endif

{{-- MODAL 5: STUDENT 360 DOSSIER --}}
<div id="studentDossierModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 680px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Institutional Profile</div>
                <h3 class="desk-modal-title" id="dossierScholarTitle">Scholar 360° Dossier</h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('studentDossierModal')">&times;</button>
        </div>
        <div class="desk-modal-body p-4" id="dossierModalBody">
            <div id="dossierLoadingSpinner" class="text-center py-5">
                <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                <span class="text-muted font-size-xs ml-2">Compiling academic record & history...</span>
            </div>
            <div id="dossierContentArea" style="display: none;"></div>
        </div>
    </div>
</div>

{{-- MODAL 6: CLASS & SECTION TRANSFER --}}
@if(Qs::userIsAccountManager())
<div id="transferStudentModal" class="desk-modal-backdrop" onclick="closeModalOnBackdrop(event, this)">
    <div class="desk-modal" style="max-width: 480px;">
        <div class="desk-modal-header">
            <div>
                <div class="desk-modal-eyebrow">Academic Placement</div>
                <h3 class="desk-modal-title">Transfer Class / Section</h3>
            </div>
            <button type="button" class="desk-modal-close" onclick="closeModal('transferStudentModal')">&times;</button>
        </div>
        <div class="desk-modal-body p-4">
            <p class="font-size-xs text-muted mb-3">
                Transfer <strong class="text-dark" id="transferTargetStudentName">-</strong> to another academic class or cohort section.
            </p>
            <form id="transferStudentForm" onsubmit="submitTransferStudent(event)">
                @csrf
                <input type="hidden" id="transferStudentId" name="student_id">
                <div class="form-group mb-3">
                    <label class="desk-label">Target Class <span class="text-danger">*</span></label>
                    <select id="transferClassSelect" name="target_class_id" required class="form-control desk-select" onchange="updateModalSections(this.value, 'transferSectionSelect')">
                        <option value="">Select target class…</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" data-sections="{{ json_encode($c->sections) }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-4">
                    <label class="desk-label">Target Section <span class="text-danger">*</span></label>
                    <select id="transferSectionSelect" name="target_section_id" required class="form-control desk-select">
                        <option value="">Select section…</option>
                    </select>
                </div>
                <button type="submit" id="btnSubmitTransfer" class="btn desk-btn-primary btn-block py-2">
                    Confirm Section Transfer
                </button>
            </form>
        </div>
    </div>
</div>
@endif

<style>
/* ==========================================================================
   UNSLOP DESIGN TOKENS & SYSTEM (4px Scale, Quiet Chrome, Warm Neutrals)
   ========================================================================== */

.desk-container {
    max-width: 1440px;
    margin: 0 auto;
}

.desk-title {
    font-size: 22px;
    font-weight: 600;
    color: #181613;
    line-height: 1.25;
    letter-spacing: -0.01em;
}

.desk-meta {
    font-size: 13px;
    color: #5C5549;
    font-weight: 400;
}

.desk-meta-divider {
    color: #B5ADA1;
    margin: 0 4px;
}

.tabular-num {
    font-variant-numeric: tabular-nums;
}

/* Card */
.desk-card {
    background: #FFFFFF;
    border: 1px solid #E5DFD5;
    border-radius: 12px;
    overflow: hidden;
}

.desk-inner-card {
    background: #FAF8F5;
    border: 1px solid #EAE4DA;
    border-radius: 8px;
}

.desk-card-header {
    background: #FAF8F5;
    border-bottom: 1px solid #E5DFD5;
    padding: 12px 16px;
}

.desk-card-title {
    font-size: 15px;
    font-weight: 600;
    color: #181613;
    line-height: 1.25;
}

.desk-section-eyebrow {
    font-size: 12px;
    font-weight: 600;
    color: #5C5549;
    letter-spacing: 0.02em;
}

/* Tab Switcher */
.desk-tabs-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #E5DFD5;
    padding-bottom: 8px;
}

.desk-tabs-list {
    display: inline-flex;
    background: #F3EFEA;
    padding: 3px;
    border-radius: 8px;
    gap: 2px;
}

.desk-tab-btn {
    border: none;
    background: transparent;
    padding: 6px 14px;
    font-size: 13px;
    font-weight: 500;
    color: #5C5549;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    transition: background 0.12s ease, color 0.12s ease;
}

.desk-tab-btn:hover {
    color: #181613;
}

.desk-tab-btn.active {
    background: #151F30;
    color: #FFFFFF;
    font-weight: 600;
}

.desk-tab-count {
    font-size: 11px;
    font-weight: 600;
    padding: 1px 6px;
    border-radius: 10px;
    background: rgba(0, 0, 0, 0.06);
    margin-left: 6px;
}

.desk-tab-btn.active .desk-tab-count {
    background: rgba(255, 255, 255, 0.2);
    color: #FFFFFF;
}

/* Buttons */
.desk-btn-primary {
    background: #151F30;
    color: #FFFFFF;
    border: 1px solid #151F30;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    padding: 6px 14px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.12s ease;
}

.desk-btn-primary:hover {
    background: #23324C;
    border-color: #23324C;
    color: #FFFFFF;
}

.desk-btn-secondary {
    background: #FFFFFF;
    color: #181613;
    border: 1px solid #E5DFD5;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    padding: 6px 14px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.12s ease, border-color 0.12s ease;
}

.desk-btn-secondary:hover {
    background: #FAF8F5;
    border-color: #D3CBC0;
    color: #181613;
}

.desk-btn-tertiary {
    background: transparent;
    color: #5C5549;
    border: 1px solid transparent;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    padding: 6px 12px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.desk-btn-tertiary:hover {
    background: #F3EFEA;
    color: #181613;
}

/* Pill Filters */
.desk-pill-active {
    background: #151F30;
    color: #FFFFFF !important;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    padding: 4px 10px;
}

.desk-pill-inactive {
    background: #F3EFEA;
    color: #5C5549 !important;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    padding: 4px 10px;
    border: 1px solid transparent;
}

.desk-pill-inactive:hover {
    background: #EAE4DA;
    color: #181613 !important;
}

/* Badges */
.desk-badge-active {
    background: #181613;
    color: #FFFFFF;
    border: 1px solid #181613;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 4px;
}

.desk-badge-neutral {
    background: #F3EFEA;
    color: #5C5549;
    border: 1px solid #E5DFD5;
    font-size: 11px;
    font-weight: 500;
    padding: 2px 6px;
    border-radius: 4px;
}

.desk-badge-outline {
    background: #FFFFFF;
    color: #5C5549;
    border: 1px solid #E5DFD5;
    font-size: 11px;
    font-weight: 500;
    padding: 2px 6px;
    border-radius: 4px;
}

.desk-code-badge {
    background: #FAF8F5;
    border: 1px solid #E5DFD5;
    color: #5C5549;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    padding: 1px 5px;
    border-radius: 4px;
}

.desk-adm-badge {
    background: #151F30;
    color: #FFFFFF;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11.5px;
    font-weight: 500;
    padding: 2px 7px;
    border-radius: 4px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
}

/* Classes Grid */
.classes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 12px;
}

.class-grid-card {
    background: #FFFFFF;
    border: 1px solid #E5DFD5;
    border-radius: 10px;
    padding: 12px 14px;
    cursor: pointer;
    transition: border-color 0.12s ease;
}

.class-grid-card:hover {
    border-color: #C7BFAF;
}

.class-grid-card.class-card-active {
    border: 1.5px solid #181613 !important;
    background: #FFFFFF;
}

.class-avatar {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #FAF8F5;
    color: #5C5549;
    border: 1px solid #E5DFD5;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
}

.class-avatar.avatar-active {
    background: #181613;
    color: #FFFFFF;
    border-color: #181613;
}

.class-name {
    font-size: 14px;
    font-weight: 600;
    color: #181613;
    line-height: 1.25;
}

.class-meta {
    font-size: 11.5px;
    color: #877E71;
}

.section-btn {
    border-radius: 5px;
    font-size: 11.5px;
    font-weight: 500;
    padding: 2px 7px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    text-decoration: none !important;
}

.sec-btn-inactive {
    background: #FAF8F5;
    border: 1px solid #E5DFD5;
    color: #181613;
}

.sec-btn-inactive:hover {
    background: #F3EFEA;
    color: #181613;
}

.sec-btn-active {
    background: #181613 !important;
    border: 1px solid #181613 !important;
    color: #FFFFFF !important;
}

.sec-badge {
    font-size: 10px;
    padding: 0 4px;
    border-radius: 3px;
    background: rgba(0, 0, 0, 0.06);
}

.sec-btn-active .sec-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

/* Tables */
.desk-table {
    vertical-align: middle;
}

.desk-table thead th {
    background: #FAF8F5;
    border-bottom: 1px solid #E5DFD5;
    border-top: none;
    font-size: 11.5px;
    font-weight: 600;
    color: #5C5549;
    padding: 9px 12px;
}

.desk-table tbody td {
    padding: 10px 12px;
    border-bottom: 1px solid #F3EFEA;
    font-size: 13px;
    vertical-align: middle;
}

.desk-table tbody tr:hover td {
    background: #FAF8F5;
}

.scholar-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #151F30;
    color: #FFFFFF;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
}

.scholar-name {
    font-size: 13px;
    font-weight: 600;
    color: #181613;
}

.status-badge {
    font-size: 11px;
    font-weight: 500;
    padding: 2px 7px;
    border-radius: 4px;
    display: inline-block;
}

.status-badge-active {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
}

.status-badge-success {
    background: #F0FDF4;
    color: #15803D;
    border: 1px solid #BBF7D0;
}

.status-badge-danger {
    background: #FEF2F2;
    color: #B91C1C;
    border: 1px solid #FECACA;
}

.status-badge-neutral {
    background: #FAF8F5;
    color: #877E71;
    border: 1px solid #E5DFD5;
}

.desk-table-action {
    background: #FFFFFF;
    border: 1px solid #E5DFD5;
    color: #5C5549;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 500;
    padding: 3px 8px;
    height: 28px;
    display: inline-flex;
    align-items: center;
}

.desk-table-action:hover {
    background: #FAF8F5;
    color: #181613;
    border-color: #C7BFAF;
}

/* Forms & Inputs */
.desk-search-prepend {
    background: #FAF8F5;
    border-color: #E5DFD5;
    color: #877E71;
    border-radius: 8px 0 0 8px;
    height: 40px;
}

.desk-search-input {
    border-color: #E5DFD5;
    height: 40px;
    border-radius: 0 8px 8px 0;
    font-size: 13.5px;
}

.desk-search-result {
    background: #FAF8F5;
    border: 1px solid #E5DFD5;
    border-radius: 8px;
}

.desk-label {
    font-size: 12px;
    font-weight: 500;
    color: #181613;
    display: block;
    margin-bottom: 4px;
}

.desk-input, .desk-select {
    height: 38px;
    border-radius: 6px;
    border: 1px solid #E5DFD5;
    font-size: 13px;
    color: #181613;
}

.desk-form-legend {
    font-size: 11.5px;
    font-weight: 600;
    color: #877E71;
    margin-bottom: 8px;
}

.desk-dropzone {
    border: 2px dashed #D3CBC0;
    border-radius: 10px;
    background: #FAF8F5;
    padding: 24px;
    text-align: center;
    cursor: pointer;
    transition: border-color 0.12s ease;
}

.desk-dropzone:hover {
    border-color: #877E71;
}

/* Modals */
.desk-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    align-items: center;
    justify-content: center;
    background: rgba(21, 31, 48, 0.45);
    backdrop-filter: blur(4px);
}

.desk-modal {
    width: 100%;
    margin: 16px;
    background: #FFFFFF;
    border: 1px solid #E5DFD5;
    border-radius: 14px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

.desk-modal-header {
    background: #FAF8F5;
    border-bottom: 1px solid #E5DFD5;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.desk-modal-eyebrow {
    font-size: 11px;
    font-weight: 600;
    color: #877E71;
}

.desk-modal-title {
    font-size: 16px;
    font-weight: 600;
    color: #181613;
    margin-bottom: 0;
}

.desk-modal-close {
    background: none;
    border: none;
    font-size: 20px;
    color: #877E71;
    cursor: pointer;
    line-height: 1;
}

.desk-modal-body {
    padding: 20px;
}

/* Toast */
.desk-alert {
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
}

.desk-alert-success {
    background: #F0FDF4;
    border: 1px solid #BBF7D0;
    color: #15803D;
}

.desk-alert-danger {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #B91C1C;
}
</style>

<script>
    let validatedCsvRecords = [];
    let currentScopedClassId = {{ $activeClassId ?: 'null' }};
    let currentScopedSectionId = {{ $activeSectionId ?: 'null' }};
    let currentResetUserId = null;
    let generatedManifestList = [];

    // TAB SWITCHER
    function switchDeskTab(tabName) {
        const scholarsPane = document.getElementById('scholarsDeskPane');
        const teachersPane = document.getElementById('teachersDeskPane');
        const btnScholars = document.getElementById('tabBtnScholars');
        const btnTeachers = document.getElementById('tabBtnTeachers');

        if (tabName === 'teachers') {
            scholarsPane.style.display = 'none';
            teachersPane.style.display = 'block';
            btnTeachers.classList.add('active');
            btnScholars.classList.remove('active');
        } else {
            scholarsPane.style.display = 'block';
            teachersPane.style.display = 'none';
            btnScholars.classList.add('active');
            btnTeachers.classList.remove('active');
        }

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url.toString());
    }

    // MODAL HELPERS
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    function closeModalOnBackdrop(e, modal) {
        if (e.target === modal) modal.style.display = 'none';
    }

    // Student Passport Photo Upload Preview & Clear
    function previewAddStudentPhoto(event) {
        const input = event.target;
        if (input.files && input.files[0]) {
            const file = input.files[0];
            if (file.size > 5 * 1024 * 1024) {
                showToast('Photo must be smaller than 5MB', 'danger');
                input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('addStudentPhotoPreview');
                const placeholder = document.getElementById('addStudentPhotoPlaceholder');
                const clearBtn = document.getElementById('addStudentPhotoClearBtn');
                if (preview) { preview.src = e.target.result; preview.style.display = 'block'; }
                if (placeholder) placeholder.style.display = 'none';
                if (clearBtn) clearBtn.style.display = 'inline-block';
            };
            reader.readAsDataURL(file);
        }
    }

    function clearAddStudentPhoto() {
        const input = document.getElementById('addStudentPhotoInput');
        const preview = document.getElementById('addStudentPhotoPreview');
        const placeholder = document.getElementById('addStudentPhotoPlaceholder');
        const clearBtn = document.getElementById('addStudentPhotoClearBtn');
        if (input) input.value = '';
        if (preview) { preview.src = '#'; preview.style.display = 'none'; }
        if (placeholder) placeholder.style.display = 'flex';
        if (clearBtn) clearBtn.style.display = 'none';
    }

    function openAddStudentModal(classId = null, sectionId = null, className = '', sectionName = '') {
        const modal = document.getElementById('addStudentModal');
        const title = document.getElementById('addStudentModalTitle');
        document.getElementById('singleStudentSuccessCard').style.display = 'none';
        document.getElementById('addStudentForm').style.display = 'block';
        document.getElementById('addStudentForm').reset();
        clearAddStudentPhoto();

        const targetClassId = classId || currentScopedClassId;
        const targetSectionId = sectionId || currentScopedSectionId;

        if (targetClassId) {
            document.getElementById('modalAddClassSelect').value = targetClassId;
            updateModalSections(targetClassId, 'modalAddSectionSelect', targetSectionId);
        }
        if (className) {
            title.textContent = `Add scholar to ${className} — Section ${sectionName || 'A'}`;
        }
        modal.style.display = 'flex';
    }

    function openBulkImportModal(classId = null, sectionId = null, className = '', sectionName = '') {
        resetCsvModal();
        currentScopedClassId = classId || currentScopedClassId;
        currentScopedSectionId = sectionId || currentScopedSectionId;

        const title = document.getElementById('bulkImportModalTitle');
        const targetText = document.getElementById('csvScopedTargetText');
        const btnTemplate = document.getElementById('btnDownloadScopedTemplate');

        const cName = className || '{{ addslashes($activeClassName) }}';
        const sName = sectionName || '{{ addslashes($activeSectionName) }}';

        title.textContent = `Bulk intake — ${cName} (Section ${sName})`;
        targetText.textContent = `${cName} — Section ${sName}`;

        let templateBase = '{{ route($routePrefix . ".template") }}';
        if (currentScopedClassId) {
            templateBase += `?class_id=${currentScopedClassId}&section_id=${currentScopedSectionId || ''}`;
        }
        btnTemplate.href = templateBase;

        document.getElementById('bulkImportModal').style.display = 'flex';
    }

    function updateModalSections(classId, sectionSelectId, preSelectSectionId = null) {
        const select = document.getElementById(sectionSelectId);
        select.innerHTML = '<option value="">Select section</option>';
        if (!classId) return;

        const classSelect = document.getElementById('modalAddClassSelect');
        const opt = classSelect.querySelector(`option[value="${classId}"]`);
        if (opt && opt.dataset.sections) {
            try {
                const sections = JSON.parse(opt.dataset.sections);
                sections.forEach(s => {
                    const o = document.createElement('option');
                    o.value = s.id;
                    o.textContent = 'Section ' + s.name;
                    if (preSelectSectionId && preSelectSectionId == s.id) {
                        o.selected = true;
                    }
                    select.appendChild(o);
                });
            } catch (e) {}
        }
    }

    // TEACHER ASSIGNMENTS (AJAX)
    function assignFacultyRole(url, selectId, badgeId, roleLabel, failMessage, networkError, btn) {
        const select = document.getElementById(selectId);
        const origText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.setAttribute('disabled', 'disabled');

        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ teacher_id: select.value })
        })
        .then(res => res.json())
        .then(res => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');
            if (!res.ok) {
                showToast(res.message || failMessage, 'danger');
                return;
            }
            showToast(res.message, 'success');
            const badge = document.getElementById(badgeId);
            if (!badge) return;
            badge.innerHTML = res.teacher_id
                ? `<div class="scholar-avatar flex-shrink-0" style="width: 28px; height: 28px; font-size: 11px;">${res.teacher_name.charAt(0).toUpperCase()}</div>
                   <div>
                       <div class="font-weight-semibold text-dark font-size-xs">${res.teacher_name}</div>
                       <div class="font-size-xs text-muted">${roleLabel}</div>
                   </div>`
                : '<span class="status-badge status-badge-neutral font-size-xs">Unassigned</span>';
        })
        .catch(() => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');
            showToast(networkError, 'danger');
        });
    }

    function saveSectionTeacherAssignment(sectionId, btn) {
        const url = '{{ route($routePrefix . ".assign_section_teacher", ":id") }}'.replace(':id', sectionId);
        assignFacultyRole(url, `sec-teacher-select-${sectionId}`, `current-teacher-badge-${sectionId}`, 'Class mentor assigned', 'Failed to update teacher', 'Network error updating teacher assignment', btn);
    }

    function saveSubjectTeacherAssignment(subjectId, btn) {
        const url = '{{ route($routePrefix . ".assign_subject_teacher", ":id") }}'.replace(':id', subjectId);
        assignFacultyRole(url, `sub-teacher-select-${subjectId}`, `current-sub-teacher-badge-${subjectId}`, 'Course instructor assigned', 'Failed to update instructor', 'Network error updating instructor assignment', btn);
    }

    // SINGLE STUDENT SUBMISSION VIA AJAX
    function submitSingleStudentAjax(e) {
        e.preventDefault();
        const form = document.getElementById('addStudentForm');
        const formData = new FormData(form);
        const btn = document.getElementById('btnSubmitAddStudent');
        const origText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Registering accounts...';
        btn.setAttribute('disabled', 'disabled');

        fetch(form.action, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');

            if (!res.ok) {
                showToast(res.message || 'Failed to register scholar', 'danger');
                return;
            }

            form.style.display = 'none';
            const card = document.getElementById('singleStudentSuccessCard');
            card.style.display = 'block';

            const fullName = `${formData.get('first_name')} ${formData.get('last_name')}`;
            document.getElementById('successScholarName').textContent = `${fullName} and family registered`;
            document.getElementById('successAdmNo').textContent = res.admission_no;
            document.getElementById('successEmail').textContent = res.email;
            document.getElementById('successPassword').textContent = res.temporary_password;

            const p = res.parent_credentials || {};
            document.getElementById('successParentName').textContent = p.name || (formData.get('father_name') || 'Guardian');
            document.getElementById('successParentLogin').textContent = p.login_id || (p.phone || p.email || '-');
            document.getElementById('successParentPassword').textContent = p.temporary_password || 'Existing account password';
            const badge = document.getElementById('successParentStatusBadge');
            if (badge) {
                badge.textContent = p.is_new ? 'New account' : 'Linked family';
            }

            showToast(`Scholar and parent registered: ${res.admission_no}`, 'success');
        })
        .catch(err => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');
            showToast('Network error creating scholar', 'danger');
        });
    }

    function copyCompleteFamilySlip() {
        const adm = document.getElementById('successAdmNo').textContent;
        const sEmail = document.getElementById('successEmail').textContent;
        const sPass = document.getElementById('successPassword').textContent;
        const pName = document.getElementById('successParentName').textContent;
        const pLogin = document.getElementById('successParentLogin').textContent;
        const pPass = document.getElementById('successParentPassword').textContent;

        const slip = `========================================\n` +
                     `      OFFICIAL ADMISSION & ACCESS SLIP   \n` +
                     `========================================\n\n` +
                     `[1] SCHOLAR ACCESS:\n` +
                     `Admission No:     ${adm}\n` +
                     `Login ID (Email): ${sEmail}\n` +
                     `Password (DOB):   ${sPass}\n\n` +
                     `[2] PARENT ACCESS:\n` +
                     `Guardian:         ${pName}\n` +
                     `Login ID (Phone): ${pLogin}\n` +
                     `Password:         ${pPass}\n\n` +
                     `Portal URL:       ${window.location.origin}/login\n` +
                     `========================================`;

        navigator.clipboard.writeText(slip).then(() => {
            showToast('Family onboarding slip copied to clipboard', 'success');
        });
    }

    // EDIT STUDENT SUBMISSION VIA AJAX
    function submitEditStudentAjax(e) {
        e.preventDefault();
        const form = document.getElementById('editStudentForm');
        const formData = new FormData(form);
        const data = {};
        formData.forEach((val, key) => data[key] = val);

        const btn = document.getElementById('btnSaveEditStudent');
        const origText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Saving...';
        btn.setAttribute('disabled', 'disabled');

        fetch(form.action, {
            method: 'PUT',
            body: JSON.stringify(data),
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(res => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');

            if (!res.ok) {
                showToast(res.message || 'Failed to update scholar', 'danger');
                return;
            }

            showToast('Scholar profile updated', 'success');
            closeModal('editStudentModal');
            setTimeout(() => location.reload(), 600);
        })
        .catch(err => {
            btn.innerHTML = origText;
            btn.removeAttribute('disabled');
            showToast('Failed to update scholar record', 'danger');
        });
    }

    // CSV FILE HANDLERS
    function handleCsvFileSelected(input) {
        const file = input.files[0];
        const previewBtn = document.getElementById('previewCsvBtn');
        const badge = document.getElementById('csvSelectedFileName');

        if (file) {
            badge.style.display = 'inline-block';
            badge.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
            previewBtn.removeAttribute('disabled');
        } else {
            badge.style.display = 'none';
            previewBtn.setAttribute('disabled', 'disabled');
        }
    }

    function resetCsvModal() {
        document.getElementById('csvUploadSection').style.display = 'block';
        document.getElementById('csvPreviewSection').style.display = 'none';
        document.getElementById('csvSuccessReport').style.display = 'none';
        document.getElementById('csvFileInput').value = '';
        const zipEl = document.getElementById('photosZipInput');
        if (zipEl) zipEl.value = '';
        document.getElementById('csvSelectedFileName').style.display = 'none';
        document.getElementById('previewCsvBtn').setAttribute('disabled', 'disabled');
        validatedCsvRecords = [];
        generatedManifestList = [];
    }

    function submitCsvPreview() {
        const fileInput = document.getElementById('csvFileInput');
        if (!fileInput.files || !fileInput.files[0]) {
            showToast('Please select a CSV or Excel file first', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('csv_file', fileInput.files[0]);
        const zipInput = document.getElementById('photosZipInput');
        if (zipInput && zipInput.files && zipInput.files[0]) {
            formData.append('photos_zip', zipInput.files[0]);
        }
        formData.append('_token', '{{ csrf_token() }}');
        if (currentScopedClassId) formData.append('class_id', currentScopedClassId);
        if (currentScopedSectionId) formData.append('section_id', currentScopedSectionId);

        const btn = document.getElementById('previewCsvBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Validating...';
        btn.setAttribute('disabled', 'disabled');

        fetch('{{ route($routePrefix . ".preview_csv") }}', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            btn.innerHTML = originalText;
            btn.removeAttribute('disabled');

            if (!res.ok) {
                showToast(res.message || 'CSV validation failed', 'danger');
                return;
            }

            const data = res.data;
            validatedCsvRecords = data.valid_records || [];

            document.getElementById('previewTotalRows').textContent = data.total_rows;
            document.getElementById('previewValidRows').textContent = data.valid_count;
            document.getElementById('previewInvalidRows').textContent = data.error_count;
            document.getElementById('commitCountBadge').textContent = data.valid_count;

            const tbody = document.getElementById('csvPreviewTableBody');
            tbody.innerHTML = '';

            data.preview_rows.forEach(r => {
                const tr = document.createElement('tr');
                if (!r.is_valid) tr.style.background = '#FFF5F5';

                const statusBadge = r.is_valid
                    ? '<span class="status-badge status-badge-success">Ready</span>'
                    : '<span class="status-badge status-badge-danger">Error</span>';

                const errNotes = r.errors.length > 0
                    ? `<span class="text-danger font-weight-semibold">${r.errors.join(', ')}</span>`
                    : '<span class="text-muted">Verified</span>';

                tr.innerHTML = `
                    <td class="font-weight-bold tabular-num">${r.row_number}</td>
                    <td>${statusBadge}</td>
                    <td class="font-weight-semibold">${r.full_name || r.name || '-'}</td>
                    <td>${r.class_name || '-'}${r.section_name ? ' ('+r.section_name+')' : ''}</td>
                    <td>${r.gender || '-'}</td>
                    <td class="tabular-num">${r.father_phone || r.guardian_phone || '-'}</td>
                    <td>${errNotes}</td>
                `;
                tbody.appendChild(tr);
            });

            document.getElementById('csvUploadSection').style.display = 'none';
            document.getElementById('csvPreviewSection').style.display = 'block';

            const commitBtn = document.getElementById('commitImportBtn');
            if (data.valid_count > 0) {
                commitBtn.removeAttribute('disabled');
            } else {
                commitBtn.setAttribute('disabled', 'disabled');
            }
        })
        .catch(err => {
            btn.innerHTML = originalText;
            btn.removeAttribute('disabled');
            showToast('Failed to validate CSV', 'danger');
        });
    }

    function submitCsvCommit() {
        if (!validatedCsvRecords || validatedCsvRecords.length === 0) {
            showToast('No valid scholar records to import', 'warning');
            return;
        }

        const commitBtn = document.getElementById('commitImportBtn');
        const origText = commitBtn.innerHTML;
        commitBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Processing...';
        commitBtn.setAttribute('disabled', 'disabled');

        fetch('{{ route($routePrefix . ".commit_csv") }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                records: validatedCsvRecords,
                class_id: currentScopedClassId,
                section_id: currentScopedSectionId
            })
        })
        .then(res => res.json())
        .then(res => {
            commitBtn.innerHTML = origText;
            commitBtn.removeAttribute('disabled');

            if (!res.ok) {
                showToast(res.message || 'Import failed', 'danger');
                return;
            }

            document.getElementById('csvPreviewSection').style.display = 'none';
            document.getElementById('csvSuccessReport').style.display = 'block';
            document.getElementById('csvSuccessMessage').textContent =
                `Successfully enrolled ${res.data.imported_count} scholars and auto-provisioned parent accounts`;

            generatedManifestList = res.data.created_students || [];
            const manifestTbody = document.getElementById('credentialsManifestTableBody');
            manifestTbody.innerHTML = '';

            generatedManifestList.forEach(s => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="tabular-num font-weight-semibold">${s.adm_no}</td>
                    <td class="font-weight-semibold">${s.name}</td>
                    <td>${s.class_name} (${s.section_name})</td>
                    <td><code>${s.email}</code></td>
                    <td><span class="tabular-num font-weight-semibold text-danger">${s.temporary_password}</span></td>
                    <td>${s.parent_name || 'Guardian'}</td>
                    <td><code class="tabular-num">${s.parent_login || s.parent_phone || '-'}</code></td>
                    <td><span class="tabular-num font-weight-semibold text-danger">${s.parent_password || 'Existing'}</span></td>
                `;
                manifestTbody.appendChild(tr);
            });
            showToast(`Enrolled ${res.data.imported_count} scholars`, 'success');
        })
        .catch(err => {
            commitBtn.innerHTML = origText;
            commitBtn.removeAttribute('disabled');
            showToast('Error occurred during batch enrollment', 'danger');
        });
    }

    function copyManifestCredentials() {
        if (!generatedManifestList || generatedManifestList.length === 0) return;
        let tsv = "Admission No\tScholar Name\tClass\tSection\tScholar Login (Email)\tScholar Password (DOB)\tParent Name\tParent Login (Phone)\tParent Password\n";
        generatedManifestList.forEach(s => {
            tsv += `${s.adm_no}\t${s.name}\t${s.class_name}\t${s.section_name}\t${s.email}\t${s.temporary_password}\t${s.parent_name || ''}\t${s.parent_login || ''}\t${s.parent_password || ''}\n`;
        });
        navigator.clipboard.writeText(tsv).then(() => {
            showToast('Credentials copied to clipboard', 'success');
        });
    }

    function downloadManifestCsv() {
        if (!generatedManifestList || generatedManifestList.length === 0) return;
        let csv = "\uFEFFAdmission No,Scholar Name,Class,Section,Scholar Login (Email),Scholar Initial Password (DOB),Parent Name,Parent Login (Phone),Parent Password\n";
        generatedManifestList.forEach(s => {
            csv += `"${s.adm_no}","${s.name}","${s.class_name}","${s.section_name}","${s.email}","${s.temporary_password}","${s.parent_name || ''}","${s.parent_login || ''}","${s.parent_password || ''}"\n`;
        });
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", `lumora_credentials_manifest_${new Date().toISOString().slice(0,10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // EDIT MODAL SETUP
    function openEditStudentModal(id, name, gender, phone, dob, admDate, address, stateId = null, lgaId = null, fatherName = '', fatherPhone = '', motherPhone = '', classId = null, sectionId = null, rollNo = '', email = '') {
        const parts = name.split(' ');
        const first = parts[0] || '';
        const last = parts.slice(1).join(' ') || '';

        document.getElementById('editFirstName').value = first;
        document.getElementById('editLastName').value = last;
        document.getElementById('editGender').value = gender || 'Male';
        document.getElementById('editStudentPhone').value = phone || '';
        document.getElementById('editDob').value = dob || '';
        document.getElementById('editAdmDate').value = admDate || '';
        document.getElementById('editAddress').value = address || '';
        document.getElementById('editFatherName').value = fatherName || '';
        document.getElementById('editFatherPhone').value = fatherPhone || '';
        document.getElementById('editMotherPhone').value = motherPhone || '';
        document.getElementById('editRollNumber').value = rollNo || '';

        if (stateId) {
            document.getElementById('editStateSelect').value = stateId;
            loadModalDistricts(stateId, 'editDistrictSelect', lgaId);
        } else {
            document.getElementById('editStateSelect').value = '';
            document.getElementById('editDistrictSelect').innerHTML = '<option value="">Select state first</option>';
        }

        const form = document.getElementById('editStudentForm');
        let updateUrl = '{{ route($routePrefix . ".update", ":id") }}';
        updateUrl = updateUrl.replace(':id', id);
        form.action = updateUrl;

        document.getElementById('editStudentModal').style.display = 'flex';
    }

    @if(Qs::userIsAccountManager())
    // RESET PASSWORD MODAL
    function openResetPasswordModal(userId, userName, email) {
        currentResetUserId = userId;
        document.getElementById('resetStudentName').textContent = `${userName} (${email || 'No email'})`;
        document.getElementById('resetResultBox').style.display = 'none';
        document.getElementById('btnExecuteResetPassword').style.display = 'block';
        document.getElementById('resetPasswordModal').style.display = 'flex';
    }

    function executeResetPassword() {
        if (!currentResetUserId) return;
        const btn = document.getElementById('btnExecuteResetPassword');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Resetting...';
        btn.setAttribute('disabled', 'disabled');

        fetch('{{ route("account_manager.credentials.reset_password", ":id") }}'.replace(':id', currentResetUserId), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(res => {
            btn.innerHTML = 'Generate new password';
            btn.removeAttribute('disabled');
            btn.style.display = 'none';

            if (res.ok) {
                document.getElementById('resetResultBox').style.display = 'block';
                document.getElementById('resetNewPassword').textContent = res.temporary_password;
                showToast('Password reset successfully', 'success');
            } else {
                showToast(res.message || 'Reset failed', 'danger');
            }
        })
        .catch(err => {
            btn.innerHTML = 'Generate new password';
            btn.removeAttribute('disabled');
            showToast('Failed to reset password', 'danger');
        });
    }
    @endif

    // STATE & DISTRICT LOADER
    function loadModalDistricts(stateId, selectId, selectedDistrictId = null) {
        const districtSelect = document.getElementById(selectId);
        if (!stateId) {
            districtSelect.innerHTML = '<option value="">Select state first</option>';
            return;
        }
        districtSelect.innerHTML = '<option value="">Loading districts...</option>';
        fetch('{{ url('ajax/get_lga') }}/' + stateId)
            .then(res => res.json())
            .then(data => {
                districtSelect.innerHTML = '<option value="">Select district</option>';
                data.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    if (selectedDistrictId && (selectedDistrictId == item.id || selectedDistrictId == item.name)) {
                        opt.selected = true;
                    }
                    districtSelect.appendChild(opt);
                });
            })
            .catch(() => {
                districtSelect.innerHTML = '<option value="">Failed to load districts</option>';
            });
    }

    // INSTANT TABLE SEARCH FILTER
    function filterEnrolledTable() {
        const query = document.getElementById('tableFilterInput').value.toLowerCase().trim();
        const rows = document.querySelectorAll('#scholarsMasterTable tbody tr');
        rows.forEach(r => {
            const name = r.querySelector('.scholar-name')?.textContent.toLowerCase() || '';
            const adm = r.querySelector('.desk-adm-badge')?.textContent.toLowerCase() || '';
            const parent = r.textContent.toLowerCase() || '';
            if (name.includes(query) || adm.includes(query) || parent.includes(query)) {
                r.style.display = '';
            } else {
                r.style.display = 'none';
            }
        });
    }

    // ADMISSION NUMBER SEARCH
    function performAdmNoSearch() {
        const query = document.getElementById('admNoSearchInput').value.trim();
        if (!query) {
            showToast('Enter admission number or scholar name', 'warning');
            return;
        }

        const box = document.getElementById('admSearchResultBox');
        const spinner = document.getElementById('admSearchResultSpinner');
        const content = document.getElementById('admSearchResultContent');

        box.style.display = 'block';
        spinner.style.display = 'block';
        content.innerHTML = '';

        const url = '{{ route($routePrefix . ".search") }}?adm_no=' + encodeURIComponent(query);
        fetch(url, { credentials: 'same-origin' })
            .then(res => res.json())
            .then(res => {
                spinner.style.display = 'none';
                if (!res.ok) {
                    content.innerHTML = `<div class="text-danger py-1 font-size-xs"><i class="icon-warning2 mr-1"></i> ${res.message || 'Scholar not found'}</div>`;
                    return;
                }

                const s = res.student;
                const u = res.user;
                const currentClassId = {{ $activeClassId ?: 0 }};
                const isDifferentClass = res.my_class_id && res.my_class_id != currentClassId;

                let locationNotice = '';
                let actionBtn = '';
                if (isDifferentClass) {
                    locationNotice = `<span class="badge border font-size-xs mr-2" style="background: #FEF3C7; color: #92400E; border-color: #FDE68A;"><i class="icon-warning22 mr-1"></i>Enrolled in ${res.class_name} (Section ${res.section_name})</span>`;
                    actionBtn = `<a href="${res.redirect_url}" class="btn btn-sm desk-btn-primary py-1 px-2.5 font-size-xs"><i class="icon-arrow-right14 mr-1"></i> Auto-switch to ${res.class_name}</a>`;
                } else {
                    actionBtn = `<button type="button" class="btn btn-sm desk-btn-secondary py-1 px-2.5 font-size-xs" onclick="highlightScholarRow(${s.id})"><i class="icon-target mr-1"></i> Locate in table</button>`;
                }

                content.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-center" style="gap: 12px;">
                            <div class="scholar-avatar flex-shrink-0" style="width: 36px; height: 36px;">
                                ${(u.name || 'S').charAt(0).toUpperCase()}
                            </div>
                            <div>
                                <div class="font-weight-semibold text-dark font-size-sm d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    ${u.name}
                                    ${locationNotice}
                                </div>
                                <div class="font-size-xs text-muted">
                                    Adm no: <strong class="tabular-num">${s.adm_no}</strong> &bull;
                                    Class: <strong>${res.class_name} (${res.section_name})</strong> &bull;
                                    Email: <span>${u.email || 'N/A'}</span> &bull;
                                    Parent Phone: <strong class="tabular-num">${s.father_phone || u.phone || 'N/A'}</strong>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            ${actionBtn}
                            <button type="button" class="btn btn-sm desk-btn-secondary py-1 px-2 font-size-xs" onclick="openStudentDossier(${s.id})" title="Student 360° dossier">
                                360°
                            </button>
                            <button type="button" class="btn btn-sm desk-btn-secondary py-1 px-2 font-size-xs" onclick="openEditStudentModal(${s.id}, '${(u.name || '').replace(/'/g, "\\'")}', '${u.gender || 'Male'}', '${u.phone || ''}', '${u.dob || ''}', '${s.adm_date || ''}', '${(u.address || '').replace(/'/g, "\\'")}', '${u.state_id || ''}', '${u.lga_id || ''}', '${(s.father_name || '').replace(/'/g, "\\'")}', '${s.father_phone || ''}', '${s.mother_phone || ''}', ${s.my_class_id || 0}, ${s.section_id || 0}, '${s.roll_number || ''}', '${u.email || ''}')">
                                Edit
                            </button>
                        </div>
                    </div>
                `;
            })
            .catch(err => {
                spinner.style.display = 'none';
                content.innerHTML = `<div class="text-danger py-1 font-size-xs">Failed to communicate with server</div>`;
            });
    }

    function highlightScholarRow(studentId) {
        const row = document.getElementById('student-row-' + studentId);
        if (row) {
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            row.style.transition = 'background-color 0.4s ease';
            row.style.backgroundColor = '#FEF3C7';
            setTimeout(() => { row.style.backgroundColor = ''; }, 3500);
        }
    }

    function checkAgeClassCompatibility() {
        const dobInput = document.getElementById('addStudentDob');
        const classSelect = document.getElementById('modalAddClassSelect');
        const advisoryBox = document.getElementById('ageClassAdvisoryBox');
        const advisoryText = document.getElementById('ageAdvisoryText');
        const switchBtn = document.getElementById('btnAutoSwitchClass');

        if (!dobInput || !dobInput.value || !classSelect || !classSelect.value) {
            if (advisoryBox) advisoryBox.style.display = 'none';
            return;
        }

        const dob = new Date(dobInput.value);
        const today = new Date();
        let age = today.getFullYear() - dob.getFullYear();
        const m = today.getMonth() - dob.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
            age--;
        }

        const selectedOption = classSelect.options[classSelect.selectedIndex];
        const className = selectedOption ? selectedOption.text : '';

        let suggestedGrade = null;
        let expectedMin = 5;
        let expectedMax = 7;

        const lower = className.toLowerCase();
        if (lower.includes('nursery') || lower.includes('pre-kg')) {
            expectedMin = 2; expectedMax = 4;
        } else if (lower.includes('kg') || lower.includes('kindergarten')) {
            expectedMin = 4; expectedMax = 6;
        } else {
            const match = lower.match(/\d+/);
            if (match) {
                const grade = parseInt(match[0], 10);
                expectedMin = grade + 4;
                expectedMax = grade + 7;
            }
        }

        if (age <= 3) {
            suggestedGrade = 'Nursery';
        } else if (age <= 5) {
            suggestedGrade = 'Kindergarten';
        } else if (age >= 6 && age <= 18) {
            const targetG = Math.min(12, Math.max(1, age - 5));
            suggestedGrade = 'Class ' + targetG;
        }

        if (age < expectedMin || age > expectedMax) {
            advisoryText.innerHTML = `<strong>Age Advisory:</strong> Scholar is <strong>${age} years old</strong>. Standard age for ${className} is ${expectedMin}–${expectedMax} years. Recommended placement: <strong>${suggestedGrade || 'higher cohort'}</strong>.`;
            advisoryBox.style.display = 'block';

            let matchingOption = null;
            if (suggestedGrade) {
                for (let i = 0; i < classSelect.options.length; i++) {
                    if (classSelect.options[i].text.toLowerCase().includes(suggestedGrade.toLowerCase())) {
                        matchingOption = classSelect.options[i];
                        break;
                    }
                }
            }
            if (matchingOption && matchingOption.value !== classSelect.value) {
                switchBtn.dataset.targetClassId = matchingOption.value;
                switchBtn.dataset.targetClassName = matchingOption.text;
                switchBtn.innerHTML = `Auto-switch to ${matchingOption.text} &rarr;`;
                switchBtn.style.display = 'inline-block';
            } else {
                switchBtn.style.display = 'none';
            }
        } else {
            advisoryBox.style.display = 'none';
        }
    }

    function applySuggestedClass() {
        const switchBtn = document.getElementById('btnAutoSwitchClass');
        const targetClassId = switchBtn.dataset.targetClassId;
        if (targetClassId) {
            const classSelect = document.getElementById('modalAddClassSelect');
            classSelect.value = targetClassId;
            updateModalSections(targetClassId, 'modalAddSectionSelect');
            checkAgeClassCompatibility();
            showToast(`Auto-switched class to ${switchBtn.dataset.targetClassName}`, 'success');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const highlightId = urlParams.get('highlight');
        if (highlightId) {
            setTimeout(() => highlightScholarRow(highlightId), 400);
        }
    });

    @if(Qs::userIsAccountManager())
    // Auto-Assign Roll Numbers
    function triggerAutoAssignRolls(classId, sectionId) {
        if (!classId) {
            showToast('Please select a specific class to auto-assign roll numbers', 'warning');
            return;
        }

        if (!confirm('Re-index and assign sequential roll numbers (1 to N) alphabetically for all active students in this cohort?')) {
            return;
        }

        fetch('/account-manager/student-management/auto-assign-roll-numbers', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ class_id: classId, section_id: sectionId })
        })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 700);
            } else {
                showToast(res.message || 'Auto-assign failed', 'danger');
            }
        })
        .catch(() => showToast('Network error during auto-assign', 'danger'));
    }
    @endif

    // Student 360 Dossier
    function openStudentDossier(studentId) {
        const modal = document.getElementById('studentDossierModal');
        const spinner = document.getElementById('dossierLoadingSpinner');
        const content = document.getElementById('dossierContentArea');
        spinner.style.display = 'block';
        content.style.display = 'none';
        modal.style.display = 'flex';

        fetch(`{{ url(Route::is('accountant.*') ? 'accountant/student-management' : 'account-manager/student-management') }}/${studentId}/dossier`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            spinner.style.display = 'none';
            if (!res.ok) {
                content.innerHTML = `<div class="text-danger py-3 text-center">${res.message || 'Error loading dossier'}</div>`;
                content.style.display = 'block';
                return;
            }

            const d = res.data;
            const st = d.student;
            const u = d.user;
            const par = d.parent;
            const sibs = d.siblings || [];

            let sibsHtml = '<span class="text-muted font-size-xs">No other siblings recorded</span>';
            if (sibs.length > 0) {
                sibsHtml = sibs.map(s => `
                    <span class="badge border font-size-xs mr-1 mb-1" style="background: #F0ECE4; color: #181613; border-color: #E5DFD5;">
                        <strong>${s.name}</strong> (${s.class_name}-${s.section_name}, Adm: ${s.adm_no})
                    </span>
                `).join('');
            }

            let promoHtml = '<span class="text-muted font-size-xs">No academic promotions recorded</span>';
            if (d.promotions && d.promotions.length > 0) {
                promoHtml = d.promotions.map(p => `
                    <div class="font-size-xs text-muted mb-1">&bull; ${p.session}: ${p.from_class} → <strong>${p.to_class}</strong> (${p.status})</div>
                `).join('');
            }

            content.innerHTML = `
                <div class="d-flex align-items-center mb-4 p-3 desk-inner-card" style="gap: 16px;">
                    <div class="scholar-avatar flex-shrink-0" style="width: 52px; height: 52px; font-size: 20px;">
                        ${(u.name || 'S').charAt(0).toUpperCase()}
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                            <h4 class="font-weight-semibold text-dark mb-0">${u.name}</h4>
                            <span class="status-badge ${st.student_status === 'transferred' ? 'status-badge-danger' : 'status-badge-active'}">
                                ${st.student_status || 'Active'}
                            </span>
                        </div>
                        <div class="font-size-xs text-muted mt-1">
                            Adm: <strong>${st.adm_no}</strong> &bull; Roll: <strong>#${st.roll_number || st.roll_no || '1'}</strong> &bull;
                            Class: <strong>${d.class_name} — Sec ${d.section_name}</strong>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-6">
                        <div class="p-3 desk-inner-card">
                            <div class="desk-section-eyebrow mb-1">Attendance Standing</div>
                            <div class="font-weight-bold text-dark font-size-base tabular-num">${d.attendance.percentage}%</div>
                            <div class="font-size-xs text-muted">${d.attendance.present_days} days present of ${d.attendance.total_days || 214} session days</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 desk-inner-card">
                            <div class="desk-section-eyebrow mb-1">Fee Standings</div>
                            <div class="font-weight-bold ${d.fees.due > 0 ? 'text-danger' : 'text-success'} font-size-base tabular-num">
                                ₹${Number(d.fees.due).toLocaleString()} due
                            </div>
                            <div class="font-size-xs text-muted">₹${Number(d.fees.paid).toLocaleString()} paid / ₹${Number(d.fees.billed).toLocaleString()} billed</div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 p-3 desk-inner-card">
                    <div class="desk-section-eyebrow mb-2">Guardian Profile & Linked Sibling Wards</div>
                    <div class="font-size-xs mb-2">
                        <strong>Parent / Guardian:</strong> ${par ? par.name : (st.father_name || 'On record')} &bull;
                        <strong>Phone:</strong> ${par ? (par.phone || par.username) : (st.father_phone || 'N/A')}
                    </div>
                    <div class="desk-section-eyebrow font-size-xs mb-1">Enrolled Siblings (Single Family Login):</div>
                    <div class="d-flex flex-wrap">${sibsHtml}</div>
                </div>

                <div class="mb-4 p-3 desk-inner-card">
                    <div class="desk-section-eyebrow mb-2">Academic Promotion History</div>
                    ${promoHtml}
                </div>

                <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="gap: 8px;">
                    @if(Qs::userIsAccountManager())
                        <a href="/account-manager/id-cards/student/${st.id}" target="_blank" class="btn btn-sm desk-btn-secondary">
                            <i class="icon-vcard mr-1"></i> Print Student ID Card
                        </a>
                    @else
                        <span></span>
                    @endif
                    <button type="button" class="btn btn-sm desk-btn-primary" onclick="closeModal('studentDossierModal')">
                        Done
                    </button>
                </div>
            `;
            content.style.display = 'block';
        })
        .catch(() => {
            spinner.style.display = 'none';
            content.innerHTML = `<div class="text-danger py-3 text-center">Network error retrieving dossier</div>`;
            content.style.display = 'block';
        });
    }

    @if(Qs::userIsAccountManager())
    // Transfer Class / Section
    function openTransferModal(studentId, name, classId, sectionId) {
        document.getElementById('transferStudentId').value = studentId;
        document.getElementById('transferTargetStudentName').textContent = name;
        document.getElementById('transferClassSelect').value = classId;
        updateModalSections(classId, 'transferSectionSelect', sectionId);
        document.getElementById('transferStudentModal').style.display = 'flex';
    }

    function submitTransferStudent(e) {
        e.preventDefault();
        const id = document.getElementById('transferStudentId').value;
        const classId = document.getElementById('transferClassSelect').value;
        const sectionId = document.getElementById('transferSectionSelect').value;
        const btn = document.getElementById('btnSubmitTransfer');
        const origText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Transferring...';
        btn.disabled = true;

        fetch(`/account-manager/student-management/${id}/transfer`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ target_class_id: classId, target_section_id: sectionId })
        })
        .then(r => r.json())
        .then(res => {
            btn.innerHTML = origText;
            btn.disabled = false;
            if (res.ok) {
                showToast(res.message, 'success');
                closeModal('transferStudentModal');
                setTimeout(() => location.reload(), 700);
            } else {
                showToast(res.message || 'Transfer failed', 'danger');
            }
        })
        .catch(() => {
            btn.innerHTML = origText;
            btn.disabled = false;
            showToast('Network error during transfer', 'danger');
        });
    }
    @endif

    // Utility: Copy Text to Clipboard
    function copyText(text, label) {
        navigator.clipboard.writeText(text).then(() => {
            showToast(`${label} copied`, 'success');
        });
    }

    // Utility: Toast notifications
    function showToast(message, type = 'info') {
        const container = document.getElementById('lumoraToastContainer');
        const toast = document.createElement('div');
        toast.className = `desk-toast desk-toast-${type}`;
        toast.style.padding = '10px 16px';
        toast.style.borderRadius = '8px';
        toast.style.marginBottom = '8px';
        toast.style.fontSize = '13px';
        toast.style.fontWeight = '500';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '8px';
        toast.style.zIndex = '99999';
        toast.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.08)';

        const bgColors = {
            success: '#F0FDF4',
            danger: '#FEF2F2',
            warning: '#FFFBEB',
            info: '#F8FAFC'
        };
        const textColors = {
            success: '#15803D',
            danger: '#B91C1C',
            warning: '#B45309',
            info: '#1E293B'
        };
        const borderColors = {
            success: '#BBF7D0',
            danger: '#FECACA',
            warning: '#FDE68A',
            info: '#E2E8F0'
        };

        toast.style.background = bgColors[type] || '#FFFFFF';
        toast.style.color = textColors[type] || '#181613';
        toast.style.border = `1px solid ${borderColors[type] || '#E5DFD5'}`;
        toast.innerHTML = `<i class="icon-info22"></i> <span>${message}</span>`;

        container.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }
</script>
@endsection
