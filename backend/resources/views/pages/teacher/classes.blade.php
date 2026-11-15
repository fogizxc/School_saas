@extends('layouts.master')
@section('page_title', 'Teacher Portal — My Classes & Enrolled Subjects')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">My Classes & Enrolled Subjects</h2>
            <p class="text-muted mb-0 font-size-sm">Daily teaching schedule, period attendance roll call, class teacher performance analytics, and consolidated marksheet generation.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-calendar-check mr-1"></i> 4 Teaching Periods Today
            </span>
            @if($isClassTeacher)
            <span class="badge badge-light-blue p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-stars mr-1 text-warning"></i> Class Teacher: {{ $classTeacherClass }}
            </span>
            @endif
        </div>
    </div>

    @if(session('flash_success') || session('success'))
    <div class="alert alert-success alert-dismissible fade show font-weight-semibold mb-4" role="alert" style="border-radius: 10px; border-left: 5px solid #10B981; background: #ECFDF5; color: #065F46;">
        <i class="icon-checkmark-circle mr-2 font-size-base"></i>
        {{ session('flash_success') ?? session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #065F46;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-calendar52" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Daily Load</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 20px;">4 Periods</div>
                    <div class="font-size-xs text-muted">2 Completed • 2 Today</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                    <i class="icon-users" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Active Students</div>
                    <div class="text-success font-weight-bold mt-1" style="font-size: 20px;">50 Enrolled</div>
                    <div class="font-size-xs text-muted">Grade 5-B & Grade 4-A</div>
                </div>
            </div>
        </div>
        @if($isClassTeacher)
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-medal-star" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Class Teacher Desk</div>
                    <div class="font-weight-bold mt-1" style="color: #B68D40; font-size: 20px;">{{ $classTeacherClass }}</div>
                    <div class="font-size-xs text-muted">Lead Homeroom Advisor</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-graduation2" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Cohort Performance</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 20px;">86.9% Avg</div>
                    <div class="font-size-xs text-muted">{{ $classTeacherClass }} Term GPA 3.74</div>
                </div>
            </div>
        </div>
        @else
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-book" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Teaching Department</div>
                    <div class="font-weight-bold mt-1 text-dark" style="font-size: 20px;">Humanities & Science</div>
                    <div class="font-size-xs text-muted">2 Subject Allocations</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-stats-growth" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Syllabus Progress</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 20px;">87.5% Avg</div>
                    <div class="font-size-xs text-muted">Curriculum on Schedule</div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Navigation Pills for Feature Tabs -->
    <ul class="nav lumora-nav-pills mb-4 flex-wrap" id="classesNavTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-today-link" data-toggle="pill" href="#tab-today-content" role="tab">
                <i class="icon-calendar-check mr-2"></i> Today's Schedule & Period Attendance
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-assigned-link" data-toggle="pill" href="#tab-assigned-content" role="tab">
                <i class="icon-books mr-2"></i> Assigned Courses & Syllabi
            </a>
        </li>
        @if($isClassTeacher)
        <li class="nav-item">
            <a class="nav-link" id="tab-perf-link" data-toggle="pill" href="#tab-perf-content" role="tab">
                <i class="icon-stars mr-2"></i> Class Teacher Desk: All Subjects ({{ $classTeacherClass }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-pdf-link" data-toggle="pill" href="#tab-pdf-content" role="tab">
                <i class="icon-file-pdf mr-2"></i> Bulk Marksheets (Single Master PDF)
            </a>
        </li>
        @endif
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="classesTabContent">

        <!-- ========================================== -->
        <!-- TAB 1: TODAY'S SCHEDULE & PERIOD ATTENDANCE -->
        <!-- ========================================== -->
        <div class="tab-pane fade show active" id="tab-today-content" role="tabpanel">

            <div class="card p-3 mb-4 shadow-sm" style="border: 1px solid #ECE4D8; border-radius: 12px; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-1">
                            <i class="icon-calendar52 mr-2" style="color: #B68D40;"></i> Daily Teaching Schedule & Period Roll Call
                        </h5>
                        <p class="text-muted font-size-xs mb-0">Record and verify student attendance individually for each teaching period throughout the day.</p>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <span class="badge badge-light p-2 font-weight-bold" style="border: 1px solid #E5E7EB; color: #4B5563;">
                            <i class="icon-clock mr-1 text-primary"></i> Current Academic Date: {{ date('l, d F Y') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Teaching Periods Schedule Grid -->
            <div class="row">
                @foreach($todayClasses as $periodClass)
                    <div class="col-lg-6 mb-4">
                        <div class="teacher-card h-100 p-4 d-flex flex-column justify-content-between" style="border-top: 4px solid {{ $periodClass['color'] }};">
                            <div>
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded p-2 mr-3 d-flex align-items-center justify-content-center" style="background: rgba(16, 34, 61, 0.08); color: #10223D; width: 48px; height: 48px;">
                                            <i class="icon-book font-size-lg" style="color: {{ $periodClass['color'] }};"></i>
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center" style="gap: 6px;">
                                                <span class="badge badge-dark px-2 py-1 font-size-xs font-weight-bold" style="background: #10223D;">
                                                    {{ $periodClass['period'] }}
                                                </span>
                                                <span class="text-muted font-size-xs font-weight-semibold">
                                                    {{ $periodClass['time'] }}
                                                </span>
                                            </div>
                                            <h5 class="font-weight-bold text-dark mb-0 mt-1" style="font-size: 17px;">
                                                {{ $periodClass['subject'] }}
                                            </h5>
                                        </div>
                                    </div>
                                    <span class="badge font-size-xs font-weight-bold px-2 py-1" style="background: rgba(213, 175, 98, 0.15); color: #B45309; border: 1px solid #ECE4D8;">
                                        {{ $periodClass['class_name'] }}
                                    </span>
                                </div>

                                <!-- Venue and Info -->
                                <div class="row mb-3">
                                    <div class="col-sm-7 mb-2 mb-sm-0">
                                        <div class="p-2 rounded d-flex align-items-center h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                            <i class="icon-location4 mr-2 text-warning font-size-base"></i>
                                            <div class="text-truncate">
                                                <div class="font-size-xs text-muted">Venue</div>
                                                <div class="font-weight-bold font-size-xs text-dark text-truncate">{{ $periodClass['room'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-5">
                                        <div class="p-2 rounded d-flex align-items-center h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                            <i class="icon-users4 mr-2 text-primary font-size-base"></i>
                                            <div class="text-truncate">
                                                <div class="font-size-xs text-muted">Roster Size</div>
                                                <div class="font-weight-bold font-size-xs text-dark">{{ $periodClass['students_count'] }} Students</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Attendance Status Card -->
                                <div class="p-3 rounded mb-3" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="font-size-xs font-weight-bold text-uppercase text-muted">Period Roll Call Status</span>
                                        @if($periodClass['attendance_status'] === 'Marked')
                                            <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #10B981;">
                                                <i class="icon-checkmark3 mr-1"></i> Marked ({{ $periodClass['attendance_rate'] }}%)
                                            </span>
                                        @else
                                            <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #F59E0B; color: #FFFFFF;">
                                                <i class="icon-clock mr-1"></i> Roll Call Pending
                                            </span>
                                        @endif
                                    </div>

                                    @if($periodClass['attendance_status'] === 'Marked')
                                        <div class="d-flex align-items-center justify-content-between font-size-xs text-muted">
                                            <span>Present: <strong class="text-success">{{ $periodClass['present_count'] }}</strong></span>
                                            <span>Absent: <strong class="text-danger">{{ $periodClass['absent_count'] }}</strong></span>
                                            <span>Attendance Rate: <strong class="text-dark">{{ $periodClass['attendance_rate'] }}%</strong></span>
                                        </div>
                                        <div class="progress mt-2" style="height: 6px; border-radius: 4px;">
                                            <div class="progress-bar bg-success" style="width: {{ $periodClass['attendance_rate'] }}%;"></div>
                                        </div>
                                    @else
                                        <div class="font-size-xs text-muted">
                                            Attendance has not yet been finalized for this teaching period. Click the button below to take roll call.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Action Footer -->
                            <div class="pt-3 border-top d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <span class="badge font-size-xs font-weight-bold px-2 py-1" style="background: #F3F4F6; color: #4B5563;">
                                        Code: {{ $periodClass['code'] }}
                                    </span>
                                    @if(!($periodClass['is_assigned_to_me'] ?? true))
                                        <span class="badge font-size-xs font-weight-bold px-2 py-1" style="background: #FFFBEB; color: #B45309; border: 1px solid #FCD34D;">
                                            <i class="icon-lock2 mr-1"></i> {{ $periodClass['teacher'] }}
                                        </span>
                                    @endif
                                </div>

                                @if($periodClass['is_assigned_to_me'] ?? true)
                                    <button type="button" class="btn btn-navy-teacher btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#markAttendanceModal_{{ $periodClass['id'] }}">
                                        <i class="icon-user-check mr-1"></i>
                                        {{ $periodClass['attendance_status'] === 'Marked' ? 'Edit Period Roll Call' : 'Mark Attendance' }}
                                    </button>
                                @else
                                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#viewAttendanceModal_{{ $periodClass['id'] }}" style="border-radius: 8px;">
                                        <i class="icon-eye mr-1"></i> View Roll Call (Read-Only)
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($periodClass['is_assigned_to_me'] ?? true)
                    <!-- Editable Attendance Roll Call Modal for this Class Period -->
                    <div class="modal fade" id="markAttendanceModal_{{ $periodClass['id'] }}" tabindex="-1" role="dialog" aria-labelledby="markAttendanceLabel_{{ $periodClass['id'] }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                            <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
                                <form action="{{ route('teacher.classes.mark_attendance') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="class_id" value="{{ $periodClass['id'] }}">
                                    <input type="hidden" name="class_name" value="{{ $periodClass['class_name'] }}">
                                    <input type="hidden" name="subject" value="{{ $periodClass['subject'] }}">

                                    <div class="modal-header text-white" style="background: #10223D; border-bottom: 2px solid #D5AF62;">
                                        <div>
                                            <h5 class="modal-title font-weight-bold mb-0 text-white" id="markAttendanceLabel_{{ $periodClass['id'] }}">
                                                <i class="icon-user-check mr-2" style="color: #D5AF62;"></i> Roll Call: {{ $periodClass['period'] }} • {{ $periodClass['subject'] }}
                                            </h5>
                                            <span class="font-size-xs text-white-50">Cohort: {{ $periodClass['class_name'] }} • Time: {{ $periodClass['time'] }} • {{ $periodClass['room'] }}</span>
                                        </div>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>

                                    <div class="modal-body p-4" style="background: #FAFAFA;">
                                        <!-- Quick Presets Toolbar -->
                                        <div class="d-flex align-items-center justify-content-between mb-3 p-2 rounded" style="background: #FFFFFF; border: 1px solid #E5E7EB;">
                                            <span class="font-size-xs text-muted font-weight-bold">QUICK ROLL CALL ACTIONS:</span>
                                            <div>
                                                <button type="button" class="btn btn-xs btn-outline-success font-weight-bold mr-1 mark-all-present-btn" data-modal="markAttendanceModal_{{ $periodClass['id'] }}">
                                                    <i class="icon-checkmark3 mr-1"></i> Mark All Present
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Student Roll Call Table -->
                                        @php
                                            $roster = ($periodClass['class_name'] === 'Grade 4-A') ? $grade4ARoster : $grade5BRoster;
                                        @endphp

                                        <div class="table-responsive" style="background: #FFFFFF; border-radius: 8px; border: 1px solid #E5E7EB;">
                                            <table class="table table-hover table-striped mb-0">
                                                <thead style="background: #FAF6F0; font-size: 12px; color: #4E0D1B;">
                                                    <tr>
                                                        <th style="width: 50px;">#</th>
                                                        <th>Student Details</th>
                                                        <th class="text-center" style="width: 290px;">Attendance Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($roster as $index => $st)
                                                        <tr>
                                                            <td class="font-weight-bold text-muted font-size-xs align-middle">
                                                                {{ $index + 1 }}
                                                            </td>
                                                            <td class="align-middle">
                                                                <div class="d-flex align-items-center">
                                                                    <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded-circle mr-2" style="width: 34px; height: 34px; object-fit: cover; border: 1px solid #ECE4D8;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                                                    <div>
                                                                        <div class="font-weight-bold text-dark font-size-sm">{{ $st['name'] }}</div>
                                                                        <div class="font-size-xs text-muted">{{ $st['adm_no'] }}</div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="align-middle text-center">
                                                                <div class="btn-group btn-group-toggle attendance-radio-group" data-toggle="buttons">
                                                                    <label class="btn btn-attendance btn-outline-success btn-present active">
                                                                        <input type="radio" name="status[{{ $st['id'] }}]" value="present" checked> P
                                                                    </label>
                                                                    <label class="btn btn-attendance btn-outline-warning btn-late">
                                                                        <input type="radio" name="status[{{ $st['id'] }}]" value="late"> L
                                                                    </label>
                                                                    <label class="btn btn-attendance btn-outline-danger btn-absent">
                                                                        <input type="radio" name="status[{{ $st['id'] }}]" value="absent"> A
                                                                    </label>
                                                                    <label class="btn btn-attendance btn-outline-primary btn-excused">
                                                                        <input type="radio" name="status[{{ $st['id'] }}]" value="excused"> E
                                                                    </label>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Period Notes -->
                                        <div class="mt-3">
                                            <label class="font-size-xs font-weight-bold text-muted text-uppercase mb-1">Period Lesson & Behavior Notes (Optional)</label>
                                            <textarea name="period_notes" class="form-control font-size-sm" rows="2" placeholder="Note down any absences, late arrivals, or classroom observations..."></textarea>
                                        </div>
                                    </div>

                                    <div class="modal-footer" style="background: #FFFFFF; border-top: 1px solid #E5E7EB;">
                                        <button type="button" class="btn btn-secondary font-weight-bold btn-sm" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-navy-teacher font-weight-bold btn-sm px-4">
                                            <i class="icon-floppy-disk mr-1"></i> Save & Record Roll Call
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Read-Only Attendance Modal for Other Teachers' Classes -->
                    <div class="modal fade" id="viewAttendanceModal_{{ $periodClass['id'] }}" tabindex="-1" role="dialog" aria-labelledby="viewAttendanceLabel_{{ $periodClass['id'] }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                            <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
                                <div class="modal-header text-white" style="background: #10223D; border-bottom: 2px solid #E11D48;">
                                    <div>
                                        <h5 class="modal-title font-weight-bold mb-0 text-white" id="viewAttendanceLabel_{{ $periodClass['id'] }}">
                                            <i class="icon-lock2 mr-2" style="color: #F87171;"></i> Roll Call (Read-Only): {{ $periodClass['period'] }} • {{ $periodClass['subject'] }}
                                        </h5>
                                        <span class="font-size-xs text-white-50">Instructor: <strong>{{ $periodClass['teacher'] }}</strong> • Cohort: {{ $periodClass['class_name'] }} • Time: {{ $periodClass['time'] }}</span>
                                    </div>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>

                                <div class="modal-body p-4" style="background: #FAFAFA;">
                                    <!-- Read Only Governance Notice -->
                                    <div class="alert alert-warning border-0 font-weight-semibold mb-3 d-flex align-items-center" style="border-radius: 10px; background: #FFFBEB; color: #92400E; border-left: 4px solid #F59E0B;">
                                        <i class="icon-lock2 mr-3 font-size-lg" style="font-size: 22px;"></i>
                                        <div class="font-size-xs leading-relaxed">
                                            <strong>Attendance Managed by Subject Teacher:</strong> As Class Teacher of {{ $periodClass['class_name'] }}, you have full academic oversight and report card visibility, but period attendance records can only be submitted or modified by the assigned subject teacher (<strong>{{ $periodClass['teacher'] }}</strong>).
                                        </div>
                                    </div>

                                    @php
                                        $roster = ($periodClass['class_name'] === 'Grade 4-A') ? $grade4ARoster : $grade5BRoster;
                                    @endphp

                                    <div class="table-responsive" style="background: #FFFFFF; border-radius: 8px; border: 1px solid #E5E7EB;">
                                        <table class="table table-hover table-striped mb-0">
                                            <thead style="background: #FAF6F0; font-size: 12px; color: #4E0D1B;">
                                                <tr>
                                                    <th style="width: 50px;">#</th>
                                                    <th>Student Details</th>
                                                    <th class="text-center" style="width: 200px;">Status Recorded</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($roster as $index => $st)
                                                    <tr>
                                                        <td class="font-weight-bold text-muted font-size-xs align-middle">
                                                            {{ $index + 1 }}
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="d-flex align-items-center">
                                                                <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded-circle mr-2" style="width: 34px; height: 34px; object-fit: cover; border: 1px solid #ECE4D8;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                                                <div>
                                                                    <div class="font-weight-bold text-dark font-size-sm">{{ $st['name'] }}</div>
                                                                    <div class="font-size-xs text-muted">{{ $st['adm_no'] }}</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle text-center">
                                                            @if($index === 1)
                                                                <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                                                    <i class="icon-checkmark3 mr-1"></i> Present
                                                                </span>
                                                            @elseif($index === 5)
                                                                <span class="badge badge-danger px-3 py-1 font-size-xs font-weight-bold" style="background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA;">
                                                                    <i class="icon-cross2 mr-1"></i> Absent
                                                                </span>
                                                            @else
                                                                <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                                                    <i class="icon-checkmark3 mr-1"></i> Present
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="modal-footer" style="background: #FFFFFF; border-top: 1px solid #E5E7EB;">
                                    <button type="button" class="btn btn-secondary font-weight-bold btn-sm px-4" data-dismiss="modal">
                                        <i class="icon-cross2 mr-1"></i> Close
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>

        </div>

        <!-- ========================================== -->
        <!-- TAB 2: ASSIGNED COURSES & SYLLABI          -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-assigned-content" role="tabpanel">

            <div class="card p-3 mb-4 shadow-sm" style="border: 1px solid #ECE4D8; border-radius: 12px; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-1">
                            <i class="icon-books mr-2" style="color: #4E0D1B;"></i> Term Curriculum & Assigned Course Syllabi
                        </h5>
                        <p class="text-muted font-size-xs mb-0">Overview of all assigned subjects, student cohorts, syllabus completion milestones, and gradebook registers.</p>
                    </div>
                </div>
            </div>

            <!-- Classes Grid -->
            <div class="row">
                @foreach($classesList as $cl)
                    <div class="col-lg-6 mb-4">
                        <div class="teacher-card h-100 p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded p-2 mr-3 d-flex align-items-center justify-content-center" style="background: rgba(16, 34, 61, 0.08); color: #10223D; width: 48px; height: 48px;">
                                            <i class="icon-book font-size-lg" style="color: {{ $cl['color'] }};"></i>
                                        </div>
                                        <div>
                                            <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">{{ $cl['subject'] }}</h5>
                                            <span class="text-muted font-size-xs">Cohort: <strong class="text-dark">{{ $cl['class_name'] }}</strong> • Code: <strong>{{ $cl['code'] }}</strong></span>
                                        </div>
                                    </div>
                                    <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-bold">
                                        {{ $cl['students_count'] }} Students
                                    </span>
                                </div>

                                <!-- Schedule and Room Pills -->
                                <div class="row mb-3">
                                    <div class="col-sm-6 mb-2 mb-sm-0">
                                        <div class="p-2 rounded d-flex align-items-center h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                            <i class="icon-clock mr-2 text-primary font-size-base"></i>
                                            <div class="text-truncate">
                                                <div class="font-size-xs text-muted">Weekly Schedule</div>
                                                <div class="font-weight-bold font-size-xs text-dark text-truncate">{{ $cl['schedule'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="p-2 rounded d-flex align-items-center h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                            <i class="icon-location4 mr-2 text-warning font-size-base"></i>
                                            <div class="text-truncate">
                                                <div class="font-size-xs text-muted">Venue</div>
                                                <div class="font-weight-bold font-size-xs text-dark text-truncate">{{ $cl['room'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Syllabus Completion -->
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between font-size-xs mb-1">
                                        <span class="text-muted font-weight-semibold">Curriculum Syllabus Covered</span>
                                        <span class="font-weight-bold text-dark">{{ $cl['syllabus_covered'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 7px; background: #E2E8F0; border-radius: 10px; overflow: hidden;">
                                        <div class="progress-bar" style="width: {{ $cl['syllabus_covered'] }}%; background: {{ $cl['color'] }};"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-3 mt-3 border-top d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <a href="{{ route('teacher.gradebook') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px;">
                                        <i class="icon-stats-growth mr-1"></i> Gradebook
                                    </a>
                                </div>
                                <a href="{{ route('teacher.students') }}" class="btn btn-navy-teacher btn-xs px-3 font-weight-bold font-size-xs">
                                    <i class="icon-users4 mr-1"></i> Student Roster
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>

        @if($isClassTeacher)
        <!-- ============================================================= -->
        <!-- TAB 3: CLASS TEACHER DESK: ALL SUBJECTS (GRADE 5-B ONLY)      -->
        <!-- ============================================================= -->
        <div class="tab-pane fade" id="tab-perf-content" role="tabpanel">

            <!-- Class Teacher Exclusive Authority Banner -->
            <div class="card p-3 mb-4 shadow-sm" style="border: 1px solid #D5AF62; border-radius: 12px; background: linear-gradient(135deg, #FFFDF8 0%, #FAF6F0 100%);">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #10223D; color: #D5AF62;">
                            <i class="icon-stars font-size-lg"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <h5 class="font-weight-bold text-dark mb-0">Class Teacher Command Desk — {{ $classTeacherClass }}</h5>
                                <span class="badge badge-gold-ring px-2 py-0 font-size-xs font-weight-bold">Exclusive Authorization</span>
                            </div>
                            <p class="text-muted font-size-xs mb-0 mt-1">
                                As the official Class Teacher of <strong>{{ $classTeacherClass }}</strong>, you are authorized to inspect all-subject academic performances (Continuous Assessments & Final Examinations) for every enrolled student in your homeroom.
                            </p>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('teacher.classes.bulk_marksheets_pdf') }}" class="btn btn-navy-teacher btn-sm font-weight-bold" target="_blank">
                            <i class="icon-file-pdf mr-1 text-danger"></i> Export Consolidated Marksheets (PDF)
                        </a>
                    </div>
                </div>
            </div>

            <!-- Class Cohort Statistics Counter -->
            <div class="row mb-4">
                <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                    <div class="p-3 rounded text-center" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase">Total Class Roster</div>
                        <div class="font-weight-bold text-dark mt-1" style="font-size: 22px;">{{ count($classStudents) }} Students</div>
                        <div class="font-size-xs text-muted">{{ $classTeacherClass }} Homeroom</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                    <div class="p-3 rounded text-center" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase">Class Term Average</div>
                        <div class="font-weight-bold text-success mt-1" style="font-size: 22px;">86.9%</div>
                        <div class="font-size-xs text-muted">Across All 6 Subjects</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                    <div class="p-3 rounded text-center" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase">Cohort Lead GPA</div>
                        <div class="font-weight-bold mt-1" style="color: #B68D40; font-size: 22px;">3.92 / 4.0</div>
                        <div class="font-size-xs text-muted">Highest: Emma Taylor</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                    <div class="p-3 rounded text-center" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                        <div class="font-size-xs text-muted font-weight-bold text-uppercase">Cohort Pass Rate</div>
                        <div class="font-weight-bold text-primary mt-1" style="font-size: 22px;">100%</div>
                        <div class="font-size-xs text-muted">Zero Failing Grades</div>
                    </div>
                </div>
            </div>

            <!-- Homeroom Attendance Governance & Subject Allocation Card -->
            <div class="card p-3 mb-4 shadow-sm" style="border: 1px solid #ECE4D8; border-radius: 12px; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap" style="gap: 8px;">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-1">
                            <i class="icon-shield-check mr-2 text-success"></i> Homeroom Subject Allocation & Roll Call Boundaries
                        </h6>
                        <span class="font-size-xs text-muted">Academic oversight across all 6 subjects with strict subject-teacher attendance compartmentalization.</span>
                    </div>
                    <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold">
                        6 Enrolled Subjects • {{ $classTeacherClass }}
                    </span>
                </div>
                <div class="p-2 px-3 rounded mb-3 font-size-xs" style="background: #FFFBEB; border-left: 4px solid #F59E0B; color: #92400E;">
                    <i class="icon-info22 mr-1 font-weight-bold"></i> <strong>Institutional Governance Rule:</strong> As Class Teacher, you have complete visibility over student progress, CA scores, and consolidated marksheets for all 6 subjects in {{ $classTeacherClass }}. However, attendance records for subjects assigned to other teachers (Math, Social Studies, ICT, French) are <strong>Read-Only</strong> and can only be altered by the respective subject teacher.
                </div>
                <div class="row">
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">English Language</div>
                                <div class="font-size-xs text-muted">Mrs. Sarah Davis (You)</div>
                            </div>
                            <span class="badge badge-success font-size-xs px-2 py-1"><i class="icon-check mr-1"></i> Full Access</span>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">General Science</div>
                                <div class="font-size-xs text-muted">Mrs. Sarah Davis (You)</div>
                            </div>
                            <span class="badge badge-success font-size-xs px-2 py-1"><i class="icon-check mr-1"></i> Full Access</span>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">Mathematics</div>
                                <div class="font-size-xs text-muted">Mr. Alan Turing</div>
                            </div>
                            <span class="badge font-size-xs px-2 py-1 text-dark" style="background: #FEF3C7; border: 1px solid #FCD34D;"><i class="icon-lock2 mr-1"></i> Read-Only</span>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">Social Studies</div>
                                <div class="font-size-xs text-muted">Mr. Marcus Garvey</div>
                            </div>
                            <span class="badge font-size-xs px-2 py-1 text-dark" style="background: #FEF3C7; border: 1px solid #FCD34D;"><i class="icon-lock2 mr-1"></i> Read-Only</span>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">ICT & Computing</div>
                                <div class="font-size-xs text-muted">Ms. Ada Lovelace</div>
                            </div>
                            <span class="badge font-size-xs px-2 py-1 text-dark" style="background: #FEF3C7; border: 1px solid #FCD34D;"><i class="icon-lock2 mr-1"></i> Read-Only</span>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <div class="p-2 rounded d-flex align-items-center justify-content-between" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">French Language</div>
                                <div class="font-size-xs text-muted">Mme. Marie Curie</div>
                            </div>
                            <span class="badge font-size-xs px-2 py-1 text-dark" style="background: #FEF3C7; border: 1px solid #FCD34D;"><i class="icon-lock2 mr-1"></i> Read-Only</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comprehensive All-Subject Student Performance Ledger -->
            <div class="card shadow-sm" style="border: 1px solid #ECE4D8; border-radius: 12px; overflow: hidden;">
                <div class="card-header d-flex align-items-center justify-content-between p-3" style="background: #10223D; color: #FAF6F0; border-bottom: 2px solid #D5AF62;">
                    <div>
                        <h6 class="font-weight-bold mb-0 text-white">
                            <i class="icon-table2 mr-2" style="color: #D5AF62;"></i> Master Academic Performance Ledger — {{ $classTeacherClass }}
                        </h6>
                        <span class="font-size-xs text-white-50">First Term 2026/2027 • Full Multi-Subject Continuous Assessment & Exam Matrix</span>
                    </div>
                    <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #D5AF62; color: #10223D;">
                        {{ count($subjectsList) }} Curriculum Subjects
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 font-size-xs">
                        <thead style="background: #FAF6F0; color: #4E0D1B; font-weight: 700;">
                            <tr>
                                <th class="text-center" style="width: 60px;">Rank</th>
                                <th style="min-width: 170px;">Student Name</th>
                                @foreach($subjectsList as $subj)
                                    <th class="text-center" style="min-width: 110px;">{{ is_array($subj) ? $subj['name'] : $subj }}</th>
                                @endforeach
                                <th class="text-center" style="min-width: 90px; background: #F3EBE1;">Grand Total</th>
                                <th class="text-center" style="min-width: 75px; background: #F3EBE1;">Average</th>
                                <th class="text-center" style="min-width: 65px; background: #F3EBE1;">GPA</th>
                                <th class="text-center" style="min-width: 100px;">Standing</th>
                                <th class="text-center" style="min-width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($classStudents as $st)
                                <tr>
                                    <!-- Rank -->
                                    <td class="text-center align-middle font-weight-bold">
                                        @if($st['rank'] == 1)
                                            <span class="badge badge-warning p-1 px-2 font-weight-bold" style="background: #D5AF62; color: #10223D; border-radius: 6px;">
                                                <i class="icon-trophy3 mr-1"></i> 1st
                                            </span>
                                        @elseif($st['rank'] == 2)
                                            <span class="badge badge-secondary p-1 px-2 font-weight-bold" style="background: #94A3B8; color: #FFFFFF; border-radius: 6px;">
                                                2nd
                                            </span>
                                        @elseif($st['rank'] == 3)
                                            <span class="badge badge-warning p-1 px-2 font-weight-bold" style="background: #CA8A04; color: #FFFFFF; border-radius: 6px;">
                                                3rd
                                            </span>
                                        @else
                                            <span class="badge badge-light p-1 px-2 font-weight-bold text-muted" style="border: 1px solid #E5E7EB; border-radius: 6px;">
                                                {{ $st['rank'] }}th
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Student Profile -->
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded-circle mr-2" style="width: 32px; height: 32px; object-fit: cover; border: 1.5px solid #D5AF62;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                            <div>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $st['name'] }}</div>
                                                <div class="text-muted font-size-xs">{{ $st['adm_no'] }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Subject Scores & Grades -->
                                    @foreach($subjectsList as $subj)
                                        @php
                                            $sName = is_array($subj) ? $subj['name'] : $subj;
                                            $subData = $st['subjects'][$sName] ?? null;
                                        @endphp
                                        <td class="text-center align-middle">
                                            @if($subData)
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $subData['total'] }}</div>
                                                @php
                                                    $gr = $subData['grade'];
                                                    $tagClass = ($gr == 'A+') ? 'grade-tag-a-plus' : (($gr == 'A') ? 'grade-tag-a' : (($gr == 'B+') ? 'grade-tag-b-plus' : (($gr == 'B') ? 'grade-tag-b' : 'grade-tag-c')));
                                                @endphp
                                                <span class="marksheet-grade-tag {{ $tagClass }}">{{ $gr }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <!-- Grand Total -->
                                    <td class="text-center align-middle font-weight-bold" style="background: #FAF6F0; font-size: 13px;">
                                        <span class="text-dark">{{ $st['grand_total'] }}</span>
                                        <span class="text-muted font-size-xs">/600</span>
                                    </td>

                                    <!-- Average -->
                                    <td class="text-center align-middle font-weight-bold" style="background: #FAF6F0; font-size: 13px; color: #10B981;">
                                        {{ number_format($st['average'], 1) }}%
                                    </td>

                                    <!-- GPA -->
                                    <td class="text-center align-middle font-weight-bold" style="background: #FAF6F0; font-size: 13px; color: #B68D40;">
                                        {{ $st['gpa'] }}
                                    </td>

                                    <!-- Standing -->
                                    <td class="text-center align-middle">
                                        <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-bold">
                                            {{ $st['standing'] }}
                                        </span>
                                    </td>

                                    <!-- Individual Action Modal Trigger -->
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold" data-toggle="modal" data-target="#studentModal_{{ $st['id'] }}" title="View Full Report Card">
                                            <i class="icon-eye mr-1"></i> View
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Student Individual Marksheet Modals (Outside Table for Valid HTML) -->
            @foreach($classStudents as $st)
                <div class="modal fade" id="studentModal_{{ $st['id'] }}" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
                            <div class="modal-header text-white" style="background: #10223D; border-bottom: 2px solid #D5AF62;">
                                <div class="d-flex align-items-center">
                                    <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded-circle mr-3" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid #D5AF62;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                    <div>
                                        <h5 class="modal-title font-weight-bold mb-0 text-white">{{ $st['name'] }} — Terminal Marksheet</h5>
                                        <span class="font-size-xs text-white-50">Admission: {{ $st['adm_no'] }} • {{ $st['class'] }} • Rank: {{ $st['rank'] }} of {{ count($classStudents) }}</span>
                                    </div>
                                </div>
                                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>

                            <div class="modal-body p-4" style="background: #FAFAFA;">
                                <!-- Academic Summary Row -->
                                <div class="row mb-3">
                                    <div class="col-sm-3 col-6 mb-2">
                                        <div class="p-2 rounded text-center bg-white border">
                                            <div class="font-size-xs text-muted">Grand Total</div>
                                            <div class="font-weight-bold text-dark font-size-base">{{ $st['grand_total'] }} / 600</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6 mb-2">
                                        <div class="p-2 rounded text-center bg-white border">
                                            <div class="font-size-xs text-muted">Term Average</div>
                                            <div class="font-weight-bold text-success font-size-base">{{ $st['average'] }}%</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6 mb-2">
                                        <div class="p-2 rounded text-center bg-white border">
                                            <div class="font-size-xs text-muted">Term GPA</div>
                                            <div class="font-weight-bold text-warning font-size-base" style="color: #B68D40 !important;">{{ $st['gpa'] }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 col-6 mb-2">
                                        <div class="p-2 rounded text-center bg-white border">
                                            <div class="font-size-xs text-muted">Class Rank</div>
                                            <div class="font-weight-bold text-primary font-size-base">#{{ $st['rank'] }} in Class</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Subject Breakdown Table -->
                                <div class="table-responsive bg-white rounded border mb-3">
                                    <table class="table table-sm table-striped mb-0 font-size-xs">
                                        <thead style="background: #FAF6F0; color: #4E0D1B;">
                                            <tr>
                                                <th>Subject Name</th>
                                                <th class="text-center">CA 1 (20)</th>
                                                <th class="text-center">CA 2 (20)</th>
                                                <th class="text-center">Exam (60)</th>
                                                <th class="text-center">Total (100)</th>
                                                <th class="text-center">Grade</th>
                                                <th>Teacher's Subject Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($st['subjects'] as $subjName => $score)
                                                <tr>
                                                    <td class="font-weight-bold text-dark">{{ $subjName }}</td>
                                                    <td class="text-center">{{ $score['ca1'] }}</td>
                                                    <td class="text-center">{{ $score['ca2'] }}</td>
                                                    <td class="text-center">{{ $score['exam'] }}</td>
                                                    <td class="text-center font-weight-bold text-dark">{{ $score['total'] }}</td>
                                                    <td class="text-center">
                                                        <span class="badge badge-success px-2 py-0">{{ $score['grade'] }}</span>
                                                    </td>
                                                    <td class="text-muted">{{ $score['remarks'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Comments -->
                                <div class="p-3 bg-white rounded border">
                                    <div class="mb-2">
                                        <span class="font-weight-bold text-dark font-size-xs">Class Teacher's Remark:</span>
                                        <p class="font-size-xs text-muted mb-0 font-italic">"{{ $st['teacher_remarks'] }}"</p>
                                    </div>
                                    <div>
                                        <span class="font-weight-bold text-dark font-size-xs">Principal's Endorsement:</span>
                                        <p class="font-size-xs text-muted mb-0 font-italic">"{{ $st['principal_remarks'] }}"</p>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer bg-white border-top">
                                <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Close</button>
                                <a href="{{ route('teacher.classes.bulk_marksheets_print') }}" class="btn btn-outline-dark btn-sm font-weight-bold" target="_blank">
                                    <i class="icon-printer mr-1"></i> Print Roster
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>

        <!-- ============================================================= -->
        <!-- TAB 4: BULK MARKSHEETS GENERATOR (SINGLE MASTER PDF)           -->
        <!-- ============================================================= -->
        <div class="tab-pane fade" id="tab-pdf-content" role="tabpanel">

            <!-- Hero Action Card -->
            <div class="card p-4 mb-4 shadow-sm" style="border: 1px solid #D5AF62; border-radius: 14px; background: linear-gradient(135deg, #10223D 0%, #1A365D 100%); color: #FAF6F0;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                    <div class="d-flex align-items-start" style="gap: 16px;">
                        <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 58px; height: 58px; background: rgba(213, 175, 98, 0.2); color: #D5AF62; border: 1.5px solid #D5AF62;">
                            <i class="icon-file-pdf" style="font-size: 30px; color: #EF4444;"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <h4 class="font-weight-bold mb-1 text-white" style="letter-spacing: -0.5px;">Consolidated Terminal Marksheets (Single Master PDF)</h4>
                                <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #D5AF62; color: #10223D;">
                                    {{ count($classStudents) }} Pages Generated
                                </span>
                            </div>
                            <p class="font-size-sm mb-2" style="color: #CBD5E1; max-width: 780px;">
                                Export official, comprehensive end-of-term academic performance report cards for every enrolled student in <strong>{{ $classTeacherClass }}</strong> into a single consolidated document.
                            </p>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                <span class="badge badge-light-blue px-2 py-1 font-size-xs">
                                    <i class="icon-file-text mr-1"></i> Page 1 = Student 1 • Page 2 = Student 2 • ... • Page {{ count($classStudents) }} = Student {{ count($classStudents) }}
                                </span>
                                <span class="badge badge-light-blue px-2 py-1 font-size-xs">
                                    <i class="icon-shield-check mr-1"></i> Official School Crest & Principal Signatures Included
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Direct Export Action Buttons -->
                    <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                        <a href="{{ route('teacher.classes.bulk_marksheets_pdf') }}" class="btn btn-lg font-weight-bold px-4 py-2" style="background: #D5AF62; color: #10223D; border-radius: 8px; box-shadow: 0 4px 12px rgba(213, 175, 98, 0.35);">
                            <i class="icon-file-pdf mr-2 text-danger"></i> Download Single Master PDF ({{ count($classStudents) }} Pages)
                        </a>
                        <a href="{{ route('teacher.classes.bulk_marksheets_print') }}" class="btn btn-lg font-weight-bold px-3 py-2 btn-outline-light" target="_blank" style="border-radius: 8px;">
                            <i class="icon-printer mr-2"></i> Print All Marksheets
                        </a>
                    </div>
                </div>
            </div>

            <!-- Interactive Marksheet Screen Preview -->
            <div class="card p-3 mb-4 shadow-sm" style="border: 1px solid #ECE4D8; border-radius: 12px; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="icon-eye mr-2 text-primary"></i> Live Sequential Marksheet Preview (Page by Page)
                        </h6>
                        <span class="font-size-xs text-muted">Select an enrolled student to inspect their dedicated marksheet page as rendered in the consolidated PDF document.</span>
                    </div>

                    <!-- Page Switcher Tabs -->
                    <div class="btn-group btn-group-toggle" data-toggle="buttons" id="marksheetPageSelector">
                        @foreach($classStudents as $index => $st)
                            <label class="btn btn-xs btn-outline-dark font-weight-bold marksheet-nav-btn {{ $index === 0 ? 'active' : '' }}" data-target="#marksheet_preview_page_{{ $st['id'] }}">
                                <input type="radio" name="preview_page_select" autocomplete="off" {{ $index === 0 ? 'checked' : '' }}>
                                Page {{ $index + 1 }}: {{ explode(' ', $st['name'])[0] }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Marksheet Pages Screen Rendering -->
                <div id="marksheetPreviewContainer">
                    @foreach($classStudents as $index => $st)
                        <div class="marksheet-screen-sheet marksheet-page-view {{ $index === 0 ? '' : 'd-none' }}" id="marksheet_preview_page_{{ $st['id'] }}">

                            <!-- Page Index Watermark -->
                            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                                <span class="badge badge-dark px-3 py-1 font-size-xs font-weight-bold" style="background: #10223D;">
                                    PAGE {{ $index + 1 }} OF {{ count($classStudents) }} IN CONSOLIDATED MASTER PDF
                                </span>
                                <span class="font-size-xs text-muted font-weight-semibold">
                                    Official School Examination Docket • Lumora EduOS
                                </span>
                            </div>

                            <!-- Header -->
                            <div class="text-center mb-4">
                                <h3 class="font-weight-bold text-uppercase mb-1" style="color: #4E0D1B; letter-spacing: 0.5px; font-size: 20px;">
                                    {{ is_array($school) ? ($school['name'] ?? 'Lumora Demonstration Academy') : ($school->name ?? 'Lumora Demonstration Academy') }}
                                </h3>
                                <p class="text-muted font-size-xs mb-1">{{ is_array($school) ? ($school['address'] ?? 'Knowledge Boulevard, New Delhi, India') : ($school->address ?? 'Knowledge Boulevard, New Delhi, India') }} • Tel: +91 98765 43210 • contact@lumoracluster.com</p>
                                <div class="d-inline-block px-3 py-1 rounded font-weight-bold font-size-xs" style="background: #10223D; color: #FAF6F0; border: 1px solid #D5AF62;">
                                    OFFICIAL TERMINAL STUDENT MARKSHEET & ACADEMIC DOSSIER
                                </div>
                            </div>

                            <!-- Biographical Profile Strip -->
                            <div class="p-3 rounded mb-4" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                <div class="row align-items-center">
                                    <div class="col-auto">
                                        <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded" style="width: 60px; height: 60px; object-fit: cover; border: 2px solid #D5AF62;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                    </div>
                                    <div class="col">
                                        <div class="row">
                                            <div class="col-sm-4 col-6 mb-2">
                                                <div class="font-size-xs text-muted text-uppercase">Student Name</div>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $st['name'] }}</div>
                                            </div>
                                            <div class="col-sm-4 col-6 mb-2">
                                                <div class="font-size-xs text-muted text-uppercase">Admission No</div>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $st['adm_no'] }}</div>
                                            </div>
                                            <div class="col-sm-4 col-6 mb-2">
                                                <div class="font-size-xs text-muted text-uppercase">Class & Cohort</div>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $st['class'] }}</div>
                                            </div>
                                            <div class="col-sm-4 col-6">
                                                <div class="font-size-xs text-muted text-uppercase">Term & Session</div>
                                                <div class="font-weight-bold text-dark font-size-sm">First Term 2026/2027</div>
                                            </div>
                                            <div class="col-sm-4 col-6">
                                                <div class="font-size-xs text-muted text-uppercase">Term Attendance</div>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $st['attendance_days'] }}</div>
                                            </div>
                                            <div class="col-sm-4 col-6">
                                                <div class="font-size-xs text-muted text-uppercase">Class Rank</div>
                                                <div class="font-weight-bold text-dark font-size-sm">
                                                    <span class="badge badge-warning px-2 py-0" style="background: #D5AF62; color: #10223D;">
                                                        #{{ $st['rank'] }} of {{ count($classStudents) }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Academic Ledger Table -->
                            <div class="table-responsive mb-3" style="border: 1px solid #ECE4D8; border-radius: 8px;">
                                <table class="table table-sm table-striped mb-0 font-size-xs">
                                    <thead style="background: #10223D; color: #FAF6F0;">
                                        <tr>
                                            <th>Curriculum Subject</th>
                                            <th class="text-center" style="width: 75px;">CA 1 (20)</th>
                                            <th class="text-center" style="width: 75px;">CA 2 (20)</th>
                                            <th class="text-center" style="width: 80px;">Exam (60)</th>
                                            <th class="text-center" style="width: 85px;">Total (100)</th>
                                            <th class="text-center" style="width: 65px;">Grade</th>
                                            <th>Subject Teacher's Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($st['subjects'] as $subjName => $score)
                                            <tr>
                                                <td class="font-weight-bold text-dark align-middle">{{ $subjName }}</td>
                                                <td class="text-center align-middle">{{ $score['ca1'] }}</td>
                                                <td class="text-center align-middle">{{ $score['ca2'] }}</td>
                                                <td class="text-center align-middle">{{ $score['exam'] }}</td>
                                                <td class="text-center align-middle font-weight-bold text-dark" style="background: #FAF6F0;">{{ $score['total'] }}</td>
                                                <td class="text-center align-middle">
                                                    @php
                                                        $gr = $score['grade'];
                                                        $tagClass = ($gr == 'A+') ? 'grade-tag-a-plus' : (($gr == 'A') ? 'grade-tag-a' : (($gr == 'B+') ? 'grade-tag-b-plus' : (($gr == 'B') ? 'grade-tag-b' : 'grade-tag-c')));
                                                    @endphp
                                                    <span class="marksheet-grade-tag {{ $tagClass }}">{{ $gr }}</span>
                                                </td>
                                                <td class="align-middle text-muted">{{ $score['remarks'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Performance Summary Box -->
                            <div class="p-3 rounded mb-4" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                <div class="row text-center">
                                    <div class="col-3 border-right">
                                        <div class="font-size-xs text-muted text-uppercase">Grand Total</div>
                                        <div class="font-weight-bold text-dark font-size-base mt-1">{{ $st['grand_total'] }} / 600</div>
                                    </div>
                                    <div class="col-3 border-right">
                                        <div class="font-size-xs text-muted text-uppercase">Overall Average</div>
                                        <div class="font-weight-bold text-success font-size-base mt-1">{{ $st['average'] }}%</div>
                                    </div>
                                    <div class="col-3 border-right">
                                        <div class="font-size-xs text-muted text-uppercase">Cumulative GPA</div>
                                        <div class="font-weight-bold font-size-base mt-1" style="color: #B68D40;">{{ $st['gpa'] }} / 4.0</div>
                                    </div>
                                    <div class="col-3">
                                        <div class="font-size-xs text-muted text-uppercase">Terminal Standing</div>
                                        <div class="font-weight-bold text-primary font-size-base mt-1">{{ $st['standing'] }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Remarks & Endorsements -->
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <div class="p-3 rounded h-100" style="background: #FFFFFF; border: 1px solid #ECE4D8;">
                                        <div class="font-weight-bold text-dark font-size-xs text-uppercase mb-1">
                                            <i class="icon-pencil5 mr-1" style="color: #B68D40;"></i> Class Teacher's Remark:
                                        </div>
                                        <p class="font-size-xs text-muted font-italic mb-2">"{{ $st['teacher_remarks'] }}"</p>
                                        <div class="pt-2 border-top d-flex align-items-center justify-content-between font-size-xs text-muted">
                                            <span>Teacher: <strong>Mrs. Eleanor Davis</strong></span>
                                            <span>Signed: <em>E. Davis</em></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded h-100" style="background: #FFFFFF; border: 1px solid #ECE4D8;">
                                        <div class="font-weight-bold text-dark font-size-xs text-uppercase mb-1">
                                            <i class="icon-certificate mr-1" style="color: #4E0D1B;"></i> Principal's Endorsement & Stamp:
                                        </div>
                                        <p class="font-size-xs text-muted font-italic mb-2">"{{ $st['principal_remarks'] }}"</p>
                                        <div class="pt-2 border-top d-flex align-items-center justify-content-between font-size-xs text-muted">
                                            <span>Principal: <strong>Dr. Arthur Pendelton</strong></span>
                                            <span class="badge badge-success px-2 py-0">Official Seal Affixed</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>
            </div>

        </div>
        @endif

    </div>

</div>

<!-- JavaScript for Quick Roster Presets and Marksheet Page Switcher -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Mark All Present in Roll Call Modal
    document.querySelectorAll('.mark-all-present-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var modalId = this.getAttribute('data-modal');
            var modal = document.getElementById(modalId);
            if (!modal) return;
            var presentRadios = modal.querySelectorAll('input[type="radio"][value="present"]');
            presentRadios.forEach(function(radio) {
                radio.checked = true;
                // Update active classes on parent labels
                var label = radio.closest('label');
                if (label && label.parentElement) {
                    label.parentElement.querySelectorAll('.btn-attendance').forEach(function(l) {
                        l.classList.remove('active');
                    });
                    label.classList.add('active');
                }
            });
        });
    });

    // 2. Marksheet Sequential Page Selector Switcher
    var pageButtons = document.querySelectorAll('.marksheet-nav-btn');
    pageButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            pageButtons.forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');

            var targetId = this.getAttribute('data-target');
            document.querySelectorAll('.marksheet-page-view').forEach(function(page) {
                page.classList.add('d-none');
            });
            var targetPage = document.querySelector(targetId);
            if (targetPage) {
                targetPage.classList.remove('d-none');
            }
        });
    });
});
</script>
@endsection
