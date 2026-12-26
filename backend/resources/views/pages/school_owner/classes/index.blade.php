@extends('layouts.master')
@section('page_title', 'Classes & Sections')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- 1. Quiet Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                Academic Classes &amp; Sections
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Select any class and section to inspect enrolled students, academic performance, guardian contacts, and attendance
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <button type="button" data-toggle="modal" data-target="#modalAddNewClass" class="btn font-weight-bold px-3 py-2 text-white shadow-sm" style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                <i class="icon-plus2 mr-1"></i> Add New Class
            </button>
            <a href="{{ route('owner.fee_structures') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px; font-size: 13px;">
                <i class="icon-calculator2 mr-1"></i> Fee Structures
            </a>
        </div>
    </div>

    @if($classes->isEmpty())
        {{-- Empty State --}}
        <div class="card shadow-sm border text-center py-5" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px; background: #F1F5F9; color: #64748B;">
                <i class="icon-windows2 font-size-xl"></i>
            </div>
            <h5 class="font-weight-bold text-dark mb-1">No Academic Classes Configured Yet</h5>
            <p class="text-muted font-size-sm mb-3" style="max-width: 440px; margin: 0 auto;">
                Create your school's grade levels and sections right here, then publish fee structures when ready.
            </p>
            <div class="d-flex justify-content-center" style="gap: 10px;">
                <button type="button" data-toggle="modal" data-target="#modalAddNewClass" class="btn font-weight-bold px-3 py-2 text-white" style="background: #181613; border-radius: 8px;">
                    <i class="icon-plus2 mr-1"></i> Add New Class
                </button>
                <a href="{{ route('owner.fee_structures') }}" class="btn btn-light border font-weight-bold px-3 py-2 text-dark" style="border-radius: 8px;">
                    <i class="icon-calculator2 mr-1"></i> Fee Structures
                </a>
            </div>
        </div>
    @else

        {{-- 2. Grid Type Layout of Classes --}}
        <div class="mb-2 d-flex align-items-center justify-content-between">
            <span class="text-uppercase font-size-xs font-weight-bold text-muted" style="letter-spacing: 0.5px;">
                Classes &bull; {{ $classes->count() }} Configured
            </span>
            <span class="font-size-xs text-muted">
                Click any section below to load scholar records
            </span>
        </div>

        <div class="classes-grid mb-4">
            @foreach($classes as $c)
                @php
                    $classStudentsCount = $c->sections->sum(fn($s) => $s->student_record ? $s->student_record->count() : 0);
                    $hasClassActiveSec = ($activeSection && $activeSection->my_class_id == $c->id);
                @endphp
                <div class="class-grid-card {{ $hasClassActiveSec ? 'class-card-active' : '' }}" id="class-card-{{ $c->id }}">
                    {{-- Class Card Top Row --}}
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center" style="min-width: 0;">
                            <div class="class-avatar mr-2.5 flex-shrink-0 {{ $hasClassActiveSec ? 'avatar-active' : '' }}">
                                <i class="icon-graduation2"></i>
                            </div>
                            <div style="min-width: 0;">
                                <div class="class-name text-truncate" title="{{ $c->name }}">{{ $c->name }}</div>
                                <div class="class-meta text-muted">
                                    {{ $classStudentsCount }} student{{ $classStudentsCount == 1 ? '' : 's' }}
                                </div>
                            </div>
                        </div>

                        {{-- Active Indicator Icon & Delete Class Action --}}
                        <div class="class-indicator ml-2 flex-shrink-0 d-flex align-items-center" style="gap: 6px;">
                            @if($hasClassActiveSec)
                                <span class="badge px-1.5 py-0.5 font-size-xs text-white" style="background: #181613; border-radius: 4px;">Active</span>
                            @endif
                            <button type="button" class="btn btn-link text-muted p-0" title="Delete {{ $c->name }}" onclick="event.stopPropagation(); confirmDeleteClass({{ $c->id }}, '{{ addslashes($c->name) }}', {{ $classStudentsCount }})" style="line-height: 1;">
                                <i class="icon-trash text-danger" style="font-size: 13px; opacity: 0.7;"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Class Sections Row --}}
                    <div class="sections-strip pt-2 border-top">
                        @if($c->sections->isEmpty())
                            <span class="font-size-xs text-muted font-italic">No sections</span>
                        @else
                            <div class="d-flex flex-wrap" style="gap: 6px;">
                                @foreach($c->sections as $sec)
                                    @php
                                        $secStudentsCount = $sec->student_record ? $sec->student_record->count() : 0;
                                        $isThisSecActive = ($activeSection && $activeSection->id == $sec->id);
                                        $teacherName = $sec->teacher ? $sec->teacher->name : 'Unassigned';
                                    @endphp
                                    <button type="button"
                                            id="sec-btn-{{ $sec->id }}"
                                            class="section-btn btn btn-sm {{ $isThisSecActive ? 'sec-btn-active' : 'sec-btn-inactive' }}"
                                            data-section-id="{{ $sec->id }}"
                                            data-class-id="{{ $c->id }}"
                                            data-class-name="{{ $c->name }}"
                                            data-section-name="{{ $sec->name }}"
                                            data-teacher-name="{{ $teacherName }}"
                                            onclick="selectSection({{ $sec->id }}, {{ $c->id }}, '{{ addslashes($c->name) }}', '{{ addslashes($sec->name) }}', '{{ addslashes($teacherName) }}')">
                                        <span>Sec {{ $sec->name }}</span>
                                        <span class="sec-badge">{{ $secStudentsCount }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- 3. Scholars Details Desk for the Selected Section --}}
        <div class="card shadow-sm border" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; overflow: hidden;">

            {{-- Desk Header --}}
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                    <div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <h4 class="font-weight-bold text-dark mb-0" style="font-size: 18px;" id="headerClassSectionTitle">
                                {{ $activeSection ? ($activeSection->my_class->name . ' — Section ' . $activeSection->name) : 'Select a Class & Section' }}
                            </h4>
                            <span class="badge border text-muted px-2 py-0.5 font-size-xs" style="background: #F8FAFC; border-color: #E2E8F0;" id="headerTeacherBadge">
                                <i class="icon-user-tie text-primary mr-1"></i> Class Teacher: <strong id="headerTeacherName" class="text-dark">{{ $activeSection && $activeSection->teacher ? $activeSection->teacher->name : 'Unassigned' }}</strong>
                            </span>
                            <button type="button" class="btn btn-sm btn-link text-primary font-weight-bold p-0 font-size-xs" data-toggle="modal" data-target="#modalAssignTeacher">
                                Reassign
                            </button>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <span class="font-size-xs text-muted">
                        <strong id="headerScholarsCount" class="text-dark font-weight-bold font-size-sm">{{ $students->count() }}</strong> scholar{{ $students->count() == 1 ? '' : 's' }} enrolled
                    </span>
                    <button type="button" class="btn btn-light btn-sm border text-muted font-weight-bold" onclick="window.print()" style="border-radius: 6px;">
                        <i class="icon-printer mr-1"></i> Print Roster
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold" id="btnDeleteActiveSection" onclick="deleteActiveSection()" style="border-radius: 6px; {{ !$activeSection ? 'display: none;' : '' }}" title="Delete this section">
                        <i class="icon-trash mr-1"></i> Delete Section
                    </button>
                </div>
            </div>

            {{-- Desk Search & Filter Controls --}}
            <div class="card-body bg-light py-2.5 px-4 border-bottom">
                <div class="row align-items-center" style="gap: 8px 0;">
                    <div class="col-md-7">
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="icon-search4 font-size-xs text-muted"></i></span>
                            </div>
                            <input type="text" id="scholarSearchInput" class="form-control border-left-0" placeholder="Search by student name, roll number, or father's name..." onkeyup="filterScholarsTable()">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="d-flex align-items-center justify-content-md-end flex-wrap" style="gap: 6px;">
                            <span class="font-size-xs text-muted mr-1">Status:</span>
                            <button type="button" class="btn btn-sm btn-white border py-0.5 px-2 font-size-xs font-weight-bold filter-pill active-filter" onclick="applyStatusFilter('all', this)">
                                All
                            </button>
                            <button type="button" class="btn btn-sm btn-white border py-0.5 px-2 font-size-xs font-weight-bold filter-pill" onclick="applyStatusFilter('cleared', this)">
                                Cleared Fees
                            </button>
                            <button type="button" class="btn btn-sm btn-white border py-0.5 px-2 font-size-xs font-weight-bold filter-pill" onclick="applyStatusFilter('overdue', this)">
                                Overdue Fees
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Table of Enrolled Students --}}
            <div class="card-body p-0">
                <div class="table-responsive" style="min-height: 280px;">
                    <table class="table table-hover mb-0 align-middle" id="scholarsTable">
                        <thead class="bg-white text-muted font-size-xs text-uppercase border-bottom" style="letter-spacing: 0.5px;">
                            <tr>
                                <th style="min-width: 220px;" class="pl-4 py-2.5">Scholar</th>
                                <th style="min-width: 170px;" class="py-2.5">Parent &amp; Contacts</th>
                                <th style="min-width: 150px;" class="py-2.5">Academic Grade</th>
                                <th style="min-width: 130px;" class="py-2.5">Fee Clearance</th>
                                <th style="min-width: 110px;" class="py-2.5">Attendance</th>
                                <th style="min-width: 120px;" class="text-right pr-4 py-2.5">360&deg; Action</th>
                            </tr>
                        </thead>
                        <tbody id="scholarsTableBody">
                            @forelse($students as $st)
                                <tr class="scholar-row"
                                    data-name="{{ strtolower($st->name) }}"
                                    data-adm="{{ strtolower($st->adm_no) }}"
                                    data-roll="{{ strtolower($st->roll_number) }}"
                                    data-father="{{ strtolower($st->father_name) }}"
                                    data-fee-status="{{ strtolower($st->fee_status) }}"
                                    style="cursor: pointer;"
                                    onclick="openStudentDossier({{ $st->user_id }})">

                                    {{-- Scholar Profile --}}
                                    <td class="pl-4">
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle mr-2.5 d-flex align-items-center justify-content-center font-weight-bold flex-shrink-0" style="width: 36px; height: 36px; background: #F1F5F9; color: #475569; font-size: 13px; border: 1px solid #E2E8F0;">
                                                {{ strtoupper(substr($st->name, 0, 1)) }}
                                            </div>
                                            <div style="min-width: 0;">
                                                <div class="font-weight-bold text-dark text-truncate" style="font-size: 13.5px;" title="{{ $st->name }}">
                                                    {{ $st->name }}
                                                </div>
                                                <div class="font-size-xs text-muted d-flex align-items-center flex-wrap mt-0.5" style="gap: 6px;">
                                                    <span class="badge border px-1.5 py-0 font-size-xs font-weight-normal text-muted" style="background: #F8FAFC;">
                                                        {{ $st->adm_no }}
                                                    </span>
                                                    <span>Roll: <strong>{{ $st->roll_number }}</strong></span>
                                                    <span>&bull; {{ $st->gender }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Parent & Contacts --}}
                                    <td>
                                        <div style="min-width: 0;">
                                            <div class="font-weight-bold text-dark font-size-sm text-truncate" title="{{ $st->father_name }}">
                                                {{ $st->father_name }}
                                            </div>
                                            <div class="font-size-xs text-muted mt-0.5">
                                                @if($st->father_phone && $st->father_phone !== '—')
                                                    <a href="tel:{{ $st->father_phone }}" class="text-primary font-weight-medium text-decoration-none" onclick="event.stopPropagation();">
                                                        <i class="icon-phone2 font-size-xs mr-0.5"></i>{{ $st->father_phone }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">No phone</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Scholastic Grade --}}
                                    <td>
                                        @if($st->avg_score !== null)
                                            <div class="d-flex align-items-center">
                                                <span class="badge badge-{{ $st->badge_color }} font-weight-medium px-2 py-0.5" style="font-size: 11px;">
                                                    {{ $st->gpa_grade }}
                                                </span>
                                                <span class="font-size-xs font-weight-bold text-dark ml-1.5">{{ $st->avg_score }}%</span>
                                            </div>
                                            <div class="font-size-xs text-muted mt-0.5">{{ $st->marks_count }} subject(s)</div>
                                        @else
                                            <span class="badge badge-light border text-muted font-size-xs font-weight-normal">Pending Evaluation</span>
                                        @endif
                                    </td>

                                    {{-- Fee Clearance --}}
                                    <td>
                                        @if($st->fee_status === 'Cleared')
                                            <span class="badge badge-success font-weight-medium px-2 py-0.5" style="font-size: 11px; background: #16A34A;">
                                                <i class="icon-checkmark2 mr-0.5"></i> Cleared
                                            </span>
                                        @elseif($st->fee_status === 'Overdue')
                                            <span class="badge badge-danger font-weight-medium px-2 py-0.5" style="font-size: 11px; background: #DC2626;">
                                                Due: &#8377;{{ number_format($st->fee_balance, 0) }}
                                            </span>
                                        @else
                                            <span class="badge badge-light border text-muted font-size-xs font-weight-normal">Unbilled</span>
                                        @endif
                                        <div class="font-size-xs text-muted mt-0.5">Paid: &#8377;{{ number_format($st->fee_paid, 0) }}</div>
                                    </td>

                                    {{-- Attendance --}}
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="font-weight-bold font-size-sm {{ $st->attendance_rate >= 80 ? 'text-success' : 'text-danger' }}">
                                                {{ $st->attendance_rate }}%
                                            </div>
                                        </div>
                                        <div class="font-size-xs text-muted mt-0.5">{{ $st->attendance_days }} days</div>
                                    </td>

                                    {{-- 360 Action --}}
                                    <td class="text-right pr-4">
                                        <button type="button"
                                                class="btn btn-sm btn-light border font-weight-medium shadow-none py-1 px-2.5"
                                                style="border-radius: 6px; font-size: 12px; color: #1E293B;"
                                                onclick="event.stopPropagation(); openStudentDossier({{ $st->user_id }})">
                                            <i class="icon-eye mr-1 text-muted"></i> View Details
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="emptyTableRow">
                                    <td colspan="6" class="text-center py-5">
                                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px; background: #F1F5F9; color: #64748B;">
                                            <i class="icon-users4 font-size-lg"></i>
                                        </div>
                                        <h6 class="font-weight-bold text-dark mb-1 font-size-sm">No Scholars Enrolled in This Section Yet</h6>
                                        <p class="text-muted font-size-xs mb-0" style="max-width: 420px; margin: 0 auto;">
                                            Scholars are admitted into this section by the Account Manager. Once admitted, their complete academic records appear here.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Desk Footer --}}
            <div class="card-footer bg-white border-top py-2.5 px-4 d-flex align-items-center justify-content-between font-size-xs text-muted">
                <span>
                    Click any student row to view full 360&deg; profile, marksheet, fee ledger, and parent contacts
                </span>
                <span class="text-dark">
                    Showing: <strong id="visibleScholarsCount">{{ $students->count() }}</strong> scholar(s)
                </span>
            </div>
        </div>

    @endif

</div>

{{-- 4. Interactive Student 360° Dossier Modal --}}
<div class="modal fade" id="modalStudent360" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
            {{-- Modal Header --}}
            <div class="modal-header border-bottom py-3 px-4 bg-white d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div id="m360Photo" class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold flex-shrink-0" style="width: 42px; height: 42px; background: #F1F5F9; color: #475569; font-size: 16px; border: 1px solid #E2E8F0;">
                        S
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <h5 class="font-weight-bold text-dark mb-0" id="m360Name">Scholar Name</h5>
                            <span class="badge border font-size-xs text-muted" style="background: #F8FAFC;" id="m360AdmNo">
                                ADM-0000
                            </span>
                        </div>
                        <div class="text-muted font-size-xs mt-0.5" id="m360ClassSec">
                            Class 1 &bull; Section A &bull; Roll: 101
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <button type="button" class="btn btn-sm btn-outline-dark font-weight-medium px-2.5 py-1" onclick="printStudentDossier()" style="border-radius: 6px; font-size: 12px;">
                        <i class="icon-printer mr-1 text-muted"></i> Print Dossier
                    </button>
                    <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close" style="opacity: 0.6;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            {{-- Modal Body --}}
            <div class="modal-body p-4 bg-light" id="m360Body" style="max-height: calc(85vh - 120px); overflow-y: auto;">
                <div class="text-center py-5" id="m360Loader">
                    <div class="spinner-border text-primary spinner-border-sm" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <div class="font-size-xs text-muted mt-2">Retrieving student records...</div>
                </div>

                <div id="m360Content" style="display: none;">
                    <div class="row" style="gap: 14px 0;">

                        {{-- Card 1: Bio Data --}}
                        <div class="col-md-6">
                            <div class="card h-100 border shadow-none" style="border-radius: 8px; border-color: #E2E8F0; background: #FFFFFF;">
                                <div class="card-header bg-white py-2 px-3 border-bottom">
                                    <h6 class="font-weight-bold mb-0 text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Bio &amp; Institutional Profile</h6>
                                </div>
                                <div class="card-body p-3 font-size-xs">
                                    <table class="table table-borderless table-xs mb-0">
                                        <tr><td class="text-muted py-1" style="width: 40%;">Admission Date:</td><td class="font-weight-medium text-dark py-1" id="m360AdmDate">—</td></tr>
                                        <tr><td class="text-muted py-1">Session:</td><td class="font-weight-medium text-dark py-1" id="m360Session">{{ $session }}</td></tr>
                                        <tr><td class="text-muted py-1">Date of Birth:</td><td class="font-weight-medium text-dark py-1" id="m360Dob">—</td></tr>
                                        <tr><td class="text-muted py-1">Gender:</td><td class="font-weight-medium text-dark py-1" id="m360Gender">—</td></tr>
                                        <tr><td class="text-muted py-1">Address:</td><td class="text-dark py-1" id="m360Address">—</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Card 2: Parent Contacts --}}
                        <div class="col-md-6">
                            <div class="card h-100 border shadow-none" style="border-radius: 8px; border-color: #E2E8F0; background: #FFFFFF;">
                                <div class="card-header bg-white py-2 px-3 border-bottom">
                                    <h6 class="font-weight-bold mb-0 text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Parent &amp; Guardian Contacts</h6>
                                </div>
                                <div class="card-body p-3 font-size-xs">
                                    <table class="table table-borderless table-xs mb-0">
                                        <tr><td class="text-muted py-1" style="width: 40%;">Father Name:</td><td class="font-weight-medium text-dark py-1" id="m360FatherName">—</td></tr>
                                        <tr><td class="text-muted py-1">Father Phone:</td><td class="py-1" id="m360FatherPhone">—</td></tr>
                                        <tr><td class="text-muted py-1">Mother Name:</td><td class="font-weight-medium text-dark py-1" id="m360MotherName">—</td></tr>
                                        <tr><td class="text-muted py-1">Mother Phone:</td><td class="py-1" id="m360MotherPhone">—</td></tr>
                                        <tr><td class="text-muted py-1">Emergency:</td><td class="text-danger font-weight-medium py-1" id="m360Emergency">—</td></tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Card 3: Marksheet --}}
                        <div class="col-md-6 mt-3">
                            <div class="card h-100 border shadow-none" style="border-radius: 8px; border-color: #E2E8F0; background: #FFFFFF;">
                                <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                                    <h6 class="font-weight-bold mb-0 text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Scholastic Performance</h6>
                                    <span class="badge border font-size-xs" style="background: #F8FAFC;" id="m360AvgScoreBadge">Avg: —</span>
                                </div>
                                <div class="card-body p-2 font-size-xs">
                                    <div class="table-responsive" style="max-height: 160px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="bg-light">
                                                <tr><th>Subject</th><th class="text-center">Score</th><th class="text-center">Grade</th></tr>
                                            </thead>
                                            <tbody id="m360MarksTableBody">
                                                <tr><td colspan="3" class="text-center text-muted">No marks recorded yet</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Card 4: Fee Ledger --}}
                        <div class="col-md-6 mt-3">
                            <div class="card h-100 border shadow-none" style="border-radius: 8px; border-color: #E2E8F0; background: #FFFFFF;">
                                <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                                    <h6 class="font-weight-bold mb-0 text-dark font-size-xs text-uppercase" style="letter-spacing: 0.5px;">Fee Standing &amp; Receipts</h6>
                                    <span class="badge font-weight-medium font-size-xs" id="m360FeeStatusBadge">Pending</span>
                                </div>
                                <div class="card-body p-3 font-size-xs">
                                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                        <span>Total Paid: <strong class="text-success" id="m360PaidAmt">&#8377;0</strong></span>
                                        <span>Balance Due: <strong class="text-danger" id="m360DueAmt">&#8377;0</strong></span>
                                    </div>
                                    <div class="text-muted mb-1 font-size-xs">Recent Receipts:</div>
                                    <div class="table-responsive" style="max-height: 110px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="bg-light">
                                                <tr><th>Receipt #</th><th>Date</th><th class="text-right">Amount</th><th>Mode</th></tr>
                                            </thead>
                                            <tbody id="m360ReceiptsTableBody">
                                                <tr><td colspan="4" class="text-center text-muted">No receipts issued yet</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer bg-white border-top py-2.5 px-4 d-flex justify-content-end">
                <button type="button" class="btn btn-light btn-sm font-weight-medium px-3 border" data-dismiss="modal" style="border-radius: 6px;">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

{{-- 5. Assign Class Teacher Modal --}}
<div class="modal fade" id="modalAssignTeacher" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border shadow-sm" style="border-radius: 12px; border-color: #E2E8F0;">
            <div class="modal-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <h5 class="modal-title font-weight-bold text-dark font-size-base" id="assignTeacherModalTitle">
                    Assign Class Teacher
                </h5>
                <button type="button" class="close text-muted" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" id="assignTeacherForm" action="{{ $activeSection ? route('owner.sections.assign_teacher', $activeSection->id) : '#' }}">
                @csrf
                <div class="modal-body p-4 bg-light">
                    <div class="form-group mb-0">
                        <label class="font-weight-medium text-dark font-size-sm mb-1">
                            Select Academic Faculty Member:
                        </label>
                        <select name="teacher_id" id="teacherSelect" class="form-control" style="border-radius: 6px;">
                            <option value="">-- No Class Teacher Assigned (Unassigned) --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}" {{ $activeSection && $activeSection->teacher_id == $t->id ? 'selected' : '' }}>
                                    {{ $t->name }} ({{ $t->email }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted mt-1.5 d-block font-size-xs">
                            Assigned Class Teachers monitor daily attendance and marks entry for scholars in this section.
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2.5 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-light btn-sm font-weight-medium border" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-bold px-3 text-white" style="background: #181613; border-radius: 6px;">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 6. Direct Create New Class & Auto-Sections Modal --}}
<div class="modal fade" id="modalAddNewClass" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border shadow-sm" style="border-radius: 12px; border-color: #E2E8F0;">
            <div class="modal-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <h5 class="modal-title font-weight-bold text-dark font-size-base">
                    Add New Class &amp; Sections
                </h5>
                <button type="button" class="close text-muted" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" action="{{ route('owner.classes.store') }}">
                @csrf
                <div class="modal-body p-4 bg-light">
                    <div class="form-group mb-3">
                        <label class="font-weight-medium text-dark font-size-xs mb-1">Class / Grade Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Nursery, Class 1, Grade 10" class="form-control" style="border-radius: 6px;">
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Education Level</label>
                            <select name="class_type_id" class="form-control" style="border-radius: 6px;">
                                @foreach($classTypes ?? [] as $ct)
                                    <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Number of Sections (A, B, C...) <span class="text-danger">*</span></label>
                            <input type="number" name="sections_count" min="1" max="10" value="2" required class="form-control" style="border-radius: 6px;">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-medium text-dark font-size-xs mb-1">After Creating Class</label>
                        <select name="redirect_to" class="form-control" style="border-radius: 6px;">
                            <option value="classes">Stay on Classes &amp; Sections Hub</option>
                            <option value="fee_structures">Go directly to Fee Structure Builder</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2.5 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-light btn-sm font-weight-medium border" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-bold px-4 text-white" style="background: #181613; border-radius: 6px;">Create Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 7. Legacy Section Scholars Modal for Backward Compatibility --}}
<div class="modal fade" id="modalSectionScholars" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px;">
            <div class="modal-header py-3 px-4 bg-white border-bottom">
                <h5 class="modal-title font-weight-bold text-dark" id="modalSectionScholarsTitle">Section Scholars Roster</h5>
                <button type="button" class="close text-muted" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4" id="modalSectionScholarsBody">
                <div class="text-center py-4 text-muted">Loading scholars...</div>
            </div>
        </div>
    </div>
</div>

<style>
/* Layout Grid */
.classes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 14px;
}
.class-grid-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 14px 16px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.class-grid-card:hover {
    border-color: #CBD5E1;
}
.class-grid-card.class-card-active {
    border: 1.5px solid #181613 !important;
    background: #FFFFFF;
    box-shadow: 0 1px 3px rgba(24, 22, 19, 0.08);
}
.class-avatar {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #F1F5F9;
    color: #475569;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}
.class-avatar.avatar-active {
    background: #F3EFE9;
    color: #181613;
}
.class-name {
    font-size: 15px;
    font-weight: 700;
    color: #0F172A;
    line-height: 1.25;
}
.class-meta {
    font-size: 12.5px;
    color: #64748B;
    margin-top: 1px;
}

/* Section Buttons inside the Card */
.section-btn {
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    padding: 3px 8px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.12s ease;
}
.sec-btn-inactive {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    color: #334155;
}
.sec-btn-inactive:hover {
    background: #F1F5F9;
    border-color: #CBD5E1;
    color: #0F172A;
}
.sec-btn-active {
    background: #181613 !important;
    border: 1px solid #181613 !important;
    color: #FFFFFF !important;
}
.sec-badge {
    font-size: 10.5px;
    font-weight: 500;
    padding: 0 4px;
    border-radius: 4px;
    background: rgba(0, 0, 0, 0.06);
    color: inherit;
}
.sec-btn-active .sec-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

/* Filter Pills */
.filter-pill {
    color: #64748B;
    border-radius: 6px;
    transition: all 0.12s ease;
}
.filter-pill.active-filter {
    background: #0F172A !important;
    color: #FFFFFF !important;
    border-color: #0F172A !important;
}
</style>

{{-- Standalone Hidden Forms for Deleting Class & Section --}}
<form id="deleteClassForm" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>
<form id="deleteSectionForm" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@section('scripts')
<script>
// Current active state tracking for section and class management
var currentActiveSectionId = {{ $activeSection ? $activeSection->id : 'null' }};
var currentActiveSectionName = "{{ $activeSection ? addslashes($activeSection->name) : '' }}";
var currentActiveSectionScholars = {{ $students->count() }};

function confirmDeleteClass(classId, className, studentsCount) {
    if (studentsCount > 0) {
        alert("Cannot delete class '" + className + "' because " + studentsCount + " scholar(s) are currently enrolled.\n\nPlease have the Account Manager reassign or withdraw all scholars first.");
        return;
    }
    if (confirm("Are you sure you want to permanently delete class '" + className + "' and its empty sections? This action cannot be undone.")) {
        var form = document.getElementById('deleteClassForm');
        form.action = '{{ url("/owner/classes") }}/' + classId;
        form.submit();
    }
}

function deleteActiveSection() {
    if (!currentActiveSectionId) {
        alert("Please select a section first.");
        return;
    }
    if (currentActiveSectionScholars > 0) {
        alert("Cannot delete Section " + currentActiveSectionName + " because " + currentActiveSectionScholars + " scholar(s) are currently assigned to it.\n\nPlease reassign or withdraw scholars first via the Account Manager.");
        return;
    }
    if (confirm("Are you sure you want to permanently delete Section " + currentActiveSectionName + "? This action cannot be undone.")) {
        var form = document.getElementById('deleteSectionForm');
        form.action = '{{ url("/owner/sections") }}/' + currentActiveSectionId;
        form.submit();
    }
}

// Select a section from the grid to load scholars dynamically
function selectSection(sectionId, classId, className, sectionName, teacherName) {
    currentActiveSectionId = sectionId;
    currentActiveSectionName = sectionName;
    var btnDel = document.getElementById('btnDeleteActiveSection');
    if (btnDel) btnDel.style.display = 'inline-block';
    // 1. Highlight the selected section button and card
    document.querySelectorAll('.class-grid-card').forEach(function(card) {
        card.classList.remove('class-card-active');
        var ind = card.querySelector('.class-indicator');
        if (ind) ind.innerHTML = '';
        var av = card.querySelector('.class-avatar');
        if (av) av.classList.remove('avatar-active');
    });

    var targetCard = document.getElementById('class-card-' + classId);
    if (targetCard) {
        targetCard.classList.add('class-card-active');
        var ind = targetCard.querySelector('.class-indicator');
        if (ind) ind.innerHTML = '<span class="badge px-1.5 py-0.5 font-size-xs text-white" style="background: #181613; border-radius: 4px;">Active</span>';
        var av = targetCard.querySelector('.class-avatar');
        if (av) av.classList.add('avatar-active');
    }

    document.querySelectorAll('.section-btn').forEach(function(btn) {
        btn.classList.remove('sec-btn-active');
        btn.classList.add('sec-btn-inactive');
    });

    var activeBtn = document.getElementById('sec-btn-' + sectionId);
    if (activeBtn) {
        activeBtn.classList.remove('sec-btn-inactive');
        activeBtn.classList.add('sec-btn-active');
    }

    // 2. Update Header Information & Assign Teacher Modal
    document.getElementById('headerClassSectionTitle').innerText = className + ' — Section ' + sectionName;
    document.getElementById('headerTeacherName').innerText = teacherName || 'Unassigned';

    var assignForm = document.getElementById('assignTeacherForm');
    if (assignForm) {
        assignForm.action = '{{ route("owner.sections.assign_teacher", ":id") }}'.replace(':id', sectionId);
    }
    var modalTitle = document.getElementById('assignTeacherModalTitle');
    if (modalTitle) {
        modalTitle.innerText = 'Assign Class Teacher — ' + className + ' Section ' + sectionName;
    }

    // 3. Show loading state in table
    var tbody = document.getElementById('scholarsTableBody');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5">' +
        '<div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>' +
        '<div class="font-size-xs text-muted">Loading scholars for ' + className + ' - Section ' + sectionName + '...</div>' +
        '</td></tr>';

    // 4. Fetch students JSON via AJAX
    var url = '{{ route("owner.classes.section_students", ":id") }}'.replace(':id', sectionId);
    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (!data.ok) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load scholars.</td></tr>';
            return;
        }

        var students = data.students || [];
        currentActiveSectionScholars = students.length;
        document.getElementById('headerScholarsCount').innerText = students.length;
        document.getElementById('visibleScholarsCount').innerText = students.length;

        if (students.length === 0) {
            tbody.innerHTML = '<tr id="emptyTableRow">' +
                '<td colspan="6" class="text-center py-5">' +
                    '<div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px; background: #F1F5F9; color: #64748B;">' +
                        '<i class="icon-users4 font-size-lg"></i>' +
                    '</div>' +
                    '<h6 class="font-weight-bold text-dark mb-1 font-size-sm">No Scholars Enrolled in This Section Yet</h6>' +
                    '<p class="text-muted font-size-xs mb-0" style="max-width: 420px; margin: 0 auto;">' +
                        'Scholars are admitted into this section by the Account Manager. Once admitted, their complete academic records appear here.' +
                    '</p>' +
                '</td>' +
            '</tr>';
            return;
        }

        var rowsHtml = '';
        students.forEach(function(st) {
            var gpaHtml = '<span class="badge badge-light border text-muted font-size-xs font-weight-normal">Pending Evaluation</span>';
            if (st.avg_score !== null) {
                gpaHtml = '<div class="d-flex align-items-center">' +
                    '<span class="badge badge-' + st.badge_color + ' font-weight-medium px-2 py-0.5" style="font-size: 11px;">' + st.gpa_grade + '</span>' +
                    '<span class="font-size-xs font-weight-bold text-dark ml-1.5">' + st.avg_score + '%</span>' +
                '</div>' +
                '<div class="font-size-xs text-muted mt-0.5">' + (st.marks_count || 0) + ' subject(s)</div>';
            }

            var feeBadge = '<span class="badge badge-light border text-muted font-size-xs font-weight-normal">Unbilled</span>';
            if (st.fee_status === 'Cleared') {
                feeBadge = '<span class="badge badge-success font-weight-medium px-2 py-0.5" style="font-size: 11px; background: #16A34A;"><i class="icon-checkmark2 mr-0.5"></i> Cleared</span>';
            } else if (st.fee_status === 'Overdue') {
                feeBadge = '<span class="badge badge-danger font-weight-medium px-2 py-0.5" style="font-size: 11px; background: #DC2626;">Due: &#8377;' + Number(st.fee_balance).toLocaleString('en-IN') + '</span>';
            }

            var phoneHtml = '<span class="text-muted">No phone</span>';
            if (st.father_phone && st.father_phone !== '—') {
                phoneHtml = '<a href="tel:' + st.father_phone + '" class="text-primary font-weight-medium text-decoration-none" onclick="event.stopPropagation();"><i class="icon-phone2 font-size-xs mr-0.5"></i>' + st.father_phone + '</a>';
            }

            rowsHtml += '<tr class="scholar-row" ' +
                'data-name="' + (st.name || '').toLowerCase() + '" ' +
                'data-adm="' + (st.adm_no || '').toLowerCase() + '" ' +
                'data-roll="' + (st.roll_number || '').toLowerCase() + '" ' +
                'data-father="' + (st.father_name || '').toLowerCase() + '" ' +
                'data-fee-status="' + (st.fee_status || '').toLowerCase() + '" ' +
                'style="cursor: pointer;" ' +
                'onclick="openStudentDossier(' + st.user_id + ')">' +

                '<td class="pl-4">' +
                    '<div class="d-flex align-items-center">' +
                        '<div class="rounded-circle mr-2.5 d-flex align-items-center justify-content-center font-weight-bold flex-shrink-0" style="width: 36px; height: 36px; background: #F1F5F9; color: #475569; font-size: 13px; border: 1px solid #E2E8F0;">' +
                            (st.name ? st.name.charAt(0).toUpperCase() : 'S') +
                        '</div>' +
                        '<div style="min-width: 0;">' +
                            '<div class="font-weight-bold text-dark text-truncate" style="font-size: 13.5px;">' + (st.name || 'Scholar') + '</div>' +
                            '<div class="font-size-xs text-muted d-flex align-items-center flex-wrap mt-0.5" style="gap: 6px;">' +
                                '<span class="badge border px-1.5 py-0 font-size-xs font-weight-normal text-muted" style="background: #F8FAFC;">' + (st.adm_no || '—') + '</span>' +
                                '<span>Roll: <strong>' + (st.roll_number || '—') + '</strong></span>' +
                                '<span>&bull; ' + (st.gender || '—') + '</span>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +

                '<td>' +
                    '<div style="min-width: 0;">' +
                        '<div class="font-weight-bold text-dark font-size-sm text-truncate">' + (st.father_name || '—') + '</div>' +
                        '<div class="font-size-xs text-muted mt-0.5">' + phoneHtml + '</div>' +
                    '</div>' +
                '</td>' +

                '<td>' + gpaHtml + '</td>' +

                '<td>' +
                    feeBadge +
                    '<div class="font-size-xs text-muted mt-0.5">Paid: &#8377;' + Number(st.fee_paid || 0).toLocaleString('en-IN') + '</div>' +
                '</td>' +

                '<td>' +
                    '<div class="d-flex align-items-center">' +
                        '<div class="font-weight-bold font-size-sm ' + ((st.attendance_rate || 100) >= 80 ? 'text-success' : 'text-danger') + '">' +
                            (st.attendance_rate || 100) + '%' +
                        '</div>' +
                    '</div>' +
                    '<div class="font-size-xs text-muted mt-0.5">' + (st.attendance_days || '0/0') + ' days</div>' +
                '</td>' +

                '<td class="text-right pr-4">' +
                    '<button type="button" class="btn btn-sm btn-light border font-weight-medium shadow-none py-1 px-2.5" style="border-radius: 6px; font-size: 12px; color: #1E293B;" onclick="event.stopPropagation(); openStudentDossier(' + st.user_id + ')">' +
                        '<i class="icon-eye mr-1 text-muted"></i> View Details' +
                    '</button>' +
                '</td>' +

            '</tr>';
        });

        tbody.innerHTML = rowsHtml;
    })
    .catch(function(err) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Error loading scholars: ' + err.message + '</td></tr>';
    });
}

// Live search in scholars table
function filterScholarsTable() {
    var query = (document.getElementById('scholarSearchInput').value || '').toLowerCase().trim();
    var rows = document.querySelectorAll('.scholar-row');
    var visibleCount = 0;

    rows.forEach(function(row) {
        var name = row.getAttribute('data-name') || '';
        var adm = row.getAttribute('data-adm') || '';
        var roll = row.getAttribute('data-roll') || '';
        var father = row.getAttribute('data-father') || '';

        var matches = (name.indexOf(query) !== -1 || adm.indexOf(query) !== -1 || roll.indexOf(query) !== -1 || father.indexOf(query) !== -1);
        if (matches) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    document.getElementById('visibleScholarsCount').innerText = visibleCount;
}

// Quick status filter pills
function applyStatusFilter(status, el) {
    document.querySelectorAll('.filter-pill').forEach(function(btn) {
        btn.classList.remove('active-filter');
    });
    el.classList.add('active-filter');

    var rows = document.querySelectorAll('.scholar-row');
    var visibleCount = 0;

    rows.forEach(function(row) {
        var feeStatus = (row.getAttribute('data-fee-status') || '').toLowerCase();
        if (status === 'all' || feeStatus === status) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    document.getElementById('visibleScholarsCount').innerText = visibleCount;
}

// Open comprehensive 360° student dossier modal
function openStudentDossier(studentId) {
    $('#modalStudent360').modal('show');
    document.getElementById('m360Loader').style.display = 'block';
    document.getElementById('m360Content').style.display = 'none';

    var url = '{{ route("owner.students.dossier", ":id") }}'.replace(':id', studentId);
    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (!data.ok) {
            alert('Failed to load dossier details.');
            $('#modalStudent360').modal('hide');
            return;
        }

        var s = data.student || {};
        var p = data.parents || {};
        var a = data.academics || {};
        var f = data.finance || {};
        var att = data.attendance || {};

        // Header
        document.getElementById('m360Name').innerText = s.name || 'Scholar';
        document.getElementById('m360Photo').innerText = (s.name ? s.name.charAt(0).toUpperCase() : 'S');
        document.getElementById('m360AdmNo').innerText = s.adm_no || 'ADM-0000';
        document.getElementById('m360ClassSec').innerText = (s.class || 'Class') + ' • Section ' + (s.section || 'A') + ' • Roll: ' + (s.roll_number || '—');

        // Bio Card
        document.getElementById('m360AdmDate').innerText = s.admission_date || '—';
        document.getElementById('m360Dob').innerText = s.dob || '—';
        document.getElementById('m360Gender').innerText = s.gender || '—';
        document.getElementById('m360Address').innerText = s.address || '—';

        // Parents Card
        document.getElementById('m360FatherName').innerText = p.father_name || '—';
        document.getElementById('m360FatherPhone').innerHTML = p.father_phone && p.father_phone !== '—'
            ? '<a href="tel:' + p.father_phone + '" class="font-weight-medium text-primary"><i class="icon-phone2 font-size-xs mr-1"></i>' + p.father_phone + '</a>'
            : '—';
        document.getElementById('m360MotherName').innerText = p.mother_name || '—';
        document.getElementById('m360MotherPhone').innerHTML = p.mother_phone && p.mother_phone !== '—'
            ? '<a href="tel:' + p.mother_phone + '" class="font-weight-medium text-primary"><i class="icon-phone2 font-size-xs mr-1"></i>' + p.mother_phone + '</a>'
            : '—';
        document.getElementById('m360Emergency').innerText = p.emergency_contact || '—';

        // Academics Card
        document.getElementById('m360AvgScoreBadge').innerText = 'Avg: ' + (a.avg_score !== null && a.avg_score !== undefined ? (a.avg_score + '%') : 'N/A');
        var marks = a.marks || [];
        var marksHtml = '';
        if (marks.length === 0) {
            marksHtml = '<tr><td colspan="3" class="text-center text-muted">No marks recorded yet</td></tr>';
        } else {
            marks.forEach(function(m) {
                marksHtml += '<tr>' +
                    '<td class="font-weight-medium text-dark">' + (m.subject || 'Subject') + '</td>' +
                    '<td class="text-center">' + (m.score !== null ? m.score : '—') + '</td>' +
                    '<td class="text-center"><span class="badge border font-weight-normal" style="background: #F8FAFC;">' + (m.grade || 'Pass') + '</span></td>' +
                '</tr>';
            });
        }
        document.getElementById('m360MarksTableBody').innerHTML = marksHtml;

        // Finance Card
        var due = Number(f.balance || 0);
        var paid = Number(f.paid || 0);
        document.getElementById('m360PaidAmt').innerText = '₹' + paid.toLocaleString('en-IN');
        document.getElementById('m360DueAmt').innerText = '₹' + due.toLocaleString('en-IN');

        var feeBadge = document.getElementById('m360FeeStatusBadge');
        if (due <= 0 && paid > 0) {
            feeBadge.className = 'badge badge-success font-weight-medium font-size-xs';
            feeBadge.style.background = '#16A34A';
            feeBadge.innerText = 'Fully Cleared';
        } else if (due > 0) {
            feeBadge.className = 'badge badge-danger font-weight-medium font-size-xs';
            feeBadge.style.background = '#DC2626';
            feeBadge.innerText = 'Due: ₹' + due.toLocaleString('en-IN');
        } else {
            feeBadge.className = 'badge border text-muted font-size-xs font-weight-normal';
            feeBadge.style.background = '#F8FAFC';
            feeBadge.innerText = 'Unbilled';
        }

        var receipts = f.receipts || [];
        var receiptsHtml = '';
        if (receipts.length === 0) {
            receiptsHtml = '<tr><td colspan="4" class="text-center text-muted">No fee receipts issued yet</td></tr>';
        } else {
            receipts.forEach(function(r) {
                receiptsHtml += '<tr>' +
                    '<td class="font-weight-medium text-dark">' + (r.receipt_no || 'REC') + '</td>' +
                    '<td>' + (r.date || '—') + '</td>' +
                    '<td class="text-right font-weight-medium text-success">₹' + Number(r.amount || 0).toLocaleString('en-IN') + '</td>' +
                    '<td><span class="badge border" style="background: #F8FAFC;">' + (r.method || 'CASH') + '</span></td>' +
                '</tr>';
            });
        }
        document.getElementById('m360ReceiptsTableBody').innerHTML = receiptsHtml;

        // Display Content
        document.getElementById('m360Loader').style.display = 'none';
        document.getElementById('m360Content').style.display = 'block';
    })
    .catch(function(err) {
        alert('Error loading dossier: ' + err.message);
        $('#modalStudent360').modal('hide');
    });
}

// Print / Save student 360° dossier
function printStudentDossier() {
    var printContent = document.getElementById('m360Content').innerHTML;
    var scholarName = document.getElementById('m360Name').innerText;
    var admNo = document.getElementById('m360AdmNo').innerText;
    var classSec = document.getElementById('m360ClassSec').innerText;
    var win = window.open('', '_blank');
    win.document.write('<!DOCTYPE html><html><head><title>' + scholarName + ' — Student Dossier</title>' +
        '<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">' +
        '<style>body{padding:28px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#0F172A;background:#FFF;} .card{border:1px solid #E2E8F0;border-radius:10px;margin-bottom:16px;box-shadow:none;} .badge{border:1px solid #E2E8F0;padding:3px 8px;font-size:11px;} table{width:100%;border-collapse:collapse;} th,td{padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;} @media print{button,.modal-footer{display:none !important;}}</style>' +
        '</head><body>' +
        '<div style="margin-bottom:20px;border-bottom:2px solid #0F172A;padding-bottom:12px;display:flex;justify-content:space-between;align-items:center;">' +
        '<div><h2 style="margin:0 0 4px 0;font-size:22px;font-weight:700;">' + scholarName + '</h2>' +
        '<div style="color:#64748B;font-size:13px;">' + admNo + ' &bull; ' + classSec + '</div></div>' +
        '<div style="text-align:right;font-size:11px;color:#94A3B8;">Generated: ' + new Date().toLocaleDateString() + '</div>' +
        '</div>' +
        printContent +
        '</body></html>');
    win.document.close();
    win.focus();
    setTimeout(function() { win.print(); win.close(); }, 500);
}

// Backward compatibility bridge for test suite
function openSectionScholarsModal(sectionId) {
    var btn = document.getElementById('sec-btn-' + sectionId);
    if (btn) {
        var clsId = btn.getAttribute('data-class-id');
        var clsName = btn.getAttribute('data-class-name');
        var secName = btn.getAttribute('data-section-name');
        var tName = btn.getAttribute('data-teacher-name');
        selectSection(sectionId, clsId, clsName, secName, tName);
    }
}
</script>
@endsection
