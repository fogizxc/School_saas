@extends('layouts.master')
@section('page_title', 'Teacher Portal — Dashboard')

@section('content')
<div class="teacher-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Good morning, {{ Auth::user()->name ?: 'Mrs. Sarah Davis' }}!
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                Academic Session {{ Qs::getSetting('current_session') ?? '2026-2027' }}@if($isClassTeacher) • Lead Homeroom Advisor: <strong>{{ $classTeacherClass }}</strong>@else • Department Faculty: <strong>Science & Humanities</strong>@endif
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('teacher.classes') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-users4 mr-1"></i> My Classes & Roll Call
            </a>
            @if($isClassTeacher)
            <a href="{{ route('teacher.thoughts') }}" class="btn btn-outline-gold font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFDF8; border: 1.5px solid #D5AF62; color: #10223D;">
                <i class="icon-bubble-quote mr-1" style="color: #D5AF62;"></i> Daily Class Thoughts
            </a>
            @endif
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#createAssignmentModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus2 mr-1"></i> Create Assignment
            </button>
        </div>
    </div>

    @php
        $facultyDirectives = Qs::getPrincipalActiveDirectives('teachers');
    @endphp

    @if(isset($facultyDirectives) && $facultyDirectives->isNotEmpty())
        @foreach($facultyDirectives as $fDir)
            <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important;">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <div class="d-flex align-items-center">
                        <i class="icon-shield-check mr-2" style="font-size: 24px; color: #4E0D1B;"></i>
                        <div>
                            <span class="font-weight-bold text-dark font-size-sm">{{ $fDir->title }}</span>
                            <span class="badge ml-2 font-size-xs" style="background: #4E0D1B; color: #FAF6F0;">{{ ucfirst($fDir->priority) }}</span>
                            <p class="font-size-xs text-muted mb-0 mt-1">{{ $fDir->message }}</p>
                        </div>
                    </div>
                    <span class="font-size-xs font-weight-bold text-muted mt-2 mt-md-0"><i class="icon-quill4 mr-1 text-warning"></i> Head of School Directive</span>
                </div>
            </div>
        @endforeach
    @endif

    @if(isset($facultyAttendanceToday))
        <div class="mb-3 d-flex align-items-center justify-content-between p-2 px-3 rounded" style="background: #FFFDF8; border: 1px solid #ECE4D8; border-radius: 10px;">
            <span class="font-size-xs text-muted">
                <i class="icon-alarm mr-1 text-primary"></i> <strong>Faculty Roll Call Status Today:</strong> 
                @if($facultyAttendanceToday->status === 'present')
                    <span class="badge badge-success px-2 py-0 font-size-xs font-weight-bold">PRESENT • On-Time</span>
                @elseif($facultyAttendanceToday->status === 'late')
                    <span class="badge badge-warning text-dark px-2 py-0 font-size-xs font-weight-bold">LATE • Checked in at {{ $facultyAttendanceToday->arrival_time }}</span>
                @else
                    <span class="badge badge-danger px-2 py-0 font-size-xs font-weight-bold">{{ strtoupper($facultyAttendanceToday->status) }}</span>
                @endif
            </span>
            <span class="font-size-xs text-muted">Verified by Head of School Academic Roll</span>
        </div>
    @endif

    <!-- TOP KPI STAT CARDS (4 Aligned Columns) -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-calendar52" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Daily Load</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 20px;">4 Periods</div>
                    <div class="font-size-xs text-muted">2 Completed • 2 Active</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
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
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-medal-star" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Homeroom Desk</div>
                    <div class="font-weight-bold mt-1" style="color: #B68D40; font-size: 20px;">{{ $classTeacherClass }}</div>
                    <div class="font-size-xs text-muted">26 Scholars • 93.8% Avg</div>
                </div>
            </div>
        </div>
        @else
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-book" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Course Load</div>
                    <div class="font-weight-bold mt-1 text-dark" style="font-size: 20px;">2 Subjects</div>
                    <div class="font-size-xs text-muted">English & General Science</div>
                </div>
            </div>
        </div>
        @endif
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-clipboard3" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Grading Queue</div>
                    <div class="text-dark font-weight-bold mt-1" style="font-size: 20px;">{{ $submittedCount ?? 19 }} Items</div>
                    <div class="font-size-xs text-muted">Awaiting Evaluation</div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN OPERATIONAL GRID (Balanced 2-Column: col-lg-8 and col-lg-4) -->
    <div class="row">

        <!-- ============================================== -->
        <!-- LEFT PRIMARY COLUMN (col-lg-8)                 -->
        <!-- ============================================== -->
        <div class="col-lg-8">

            {{-- Principal Timetable Substitution Duty Directive --}}
            @if(isset($assignedSubstitutions) && $assignedSubstitutions->count() > 0)
                <div class="teacher-card p-4 mb-4" style="border: 2px solid #D5AF62; background: linear-gradient(135deg, #FFFDF8 0%, #FEF9EE 100%);">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                        <div class="d-flex align-items-center">
                            <div class="mr-3 d-flex align-items-center justify-content-center text-white rounded-circle shadow-sm" style="width: 44px; height: 44px; background: #4E0D1B;">
                                <i class="icon-user-check font-size-lg"></i>
                            </div>
                            <div>
                                <span class="badge badge-warning text-dark font-weight-bold font-size-xs text-uppercase px-2 py-0">Principal Executive Directive</span>
                                <h5 class="teacher-card-title mb-0 font-weight-bold mt-1" style="font-size: 17px; color: #4E0D1B;">
                                    Assigned Period Cover Duty Today
                                </h5>
                            </div>
                        </div>
                        <span class="badge badge-danger font-weight-bold px-3 py-1 font-size-xs text-uppercase">
                            {{ $assignedSubstitutions->count() }} Slot Cover Assigned
                        </span>
                    </div>

                    @foreach($assignedSubstitutions as $sub)
                        <div class="p-3 rounded mb-2 d-flex align-items-center justify-content-between flex-wrap" style="background: #fff; border: 1.5px solid #F3C623; gap: 10px;">
                            <div class="d-flex align-items-center">
                                <div class="badge badge-dark px-2 py-1 mr-3 text-center" style="background: #4E0D1B; min-width: 90px; font-size: 11px;">
                                    {{ $sub->slot_label ?: 'Period Cover' }}
                                </div>
                                <div>
                                    <div class="font-weight-bold text-dark font-size-sm">
                                        {{ $sub->subject->name ?? 'Subject' }} 
                                        <span class="badge badge-light-blue ml-2 font-size-xs px-2 py-0 font-weight-bold">{{ $sub->myClass->name ?? 'Class' }}</span>
                                    </div>
                                    <div class="font-size-xs text-muted mt-1">
                                        Covering for absent colleague: <strong class="text-danger">{{ $sub->absentTeacher->name ?? 'Absent Faculty' }}</strong>
                                        @if($sub->notes)
                                            • <span class="text-dark font-italic">"{{ $sub->notes }}"</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="badge badge-success px-3 py-1 font-weight-bold font-size-xs" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                    <i class="icon-checkmark3 mr-1"></i> Duty Acknowledged
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 1. Today's Teaching Schedule & Live Period Status -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
                    <div>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 17px; color: #10223D;">
                            <i class="icon-calendar-check mr-2" style="color: #4E0D1B;"></i> Today's Teaching Schedule
                        </h5>
                        <span class="font-size-xs text-muted">Live period timeline & roll call status for {{ date('l, d F Y') }}</span>
                    </div>
                    <a href="{{ route('teacher.classes') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px;">
                        Take Attendance & Full Routine &rarr;
                    </a>
                </div>

                <div class="schedule-periods-list">
                    @foreach($todaySchedule as $ts)
                        <div class="d-flex align-items-center justify-content-between p-3 rounded mb-2 flex-wrap" style="gap: 12px; background: {{ $ts['badge'] == 'ongoing' ? 'rgba(213, 175, 98, 0.12)' : '#FAF6F0' }}; border: 1.5px solid {{ $ts['badge'] == 'ongoing' ? '#D5AF62' : '#ECE4D8' }};">
                            <div class="d-flex align-items-center">
                                <div class="badge badge-dark px-2 py-1 mr-3 text-center" style="background: #10223D; min-width: 75px; font-size: 11px;">
                                    {{ $ts['time'] }}
                                </div>
                                <div>
                                    <div class="font-weight-bold text-dark font-size-sm">
                                        {{ $ts['subject'] }}
                                        <span class="badge badge-light-blue ml-2 font-size-xs px-2 py-0 font-weight-bold">{{ $ts['class'] }}</span>
                                    </div>
                                    <div class="font-size-xs text-muted mt-1">
                                        <i class="icon-location4 mr-1 text-primary"></i> {{ $ts['room'] }}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                @if($ts['badge'] == 'completed')
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                        <i class="icon-checkmark3 mr-1"></i> Completed
                                    </span>
                                @elseif($ts['badge'] == 'ongoing')
                                    <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #F3C623; color: #10223D;">
                                        <i class="icon-play3 mr-1"></i> Ongoing/Active
                                    </span>
                                @else
                                    <span class="badge badge-light px-2 py-1 font-size-xs text-muted font-weight-bold" style="border: 1px solid #CBD5E1;">
                                        <i class="icon-clock mr-1"></i> Upcoming
                                    </span>
                                @endif
                                <a href="{{ route('teacher.classes') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px;">
                                    Roll Call
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 2. Quick Gradebook & Continuous Assessment -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
                    <div>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 17px; color: #10223D;">
                            <i class="icon-stats-growth mr-2 text-primary"></i> Continuous Assessment & Quick Gradebook
                        </h5>
                        <span class="font-size-xs text-muted">Recent assignments, lab submissions, and cohort grade averages</span>
                    </div>
                    <a href="{{ route('teacher.gradebook') }}" class="font-size-xs text-muted font-weight-bold">
                        Open Full Gradebook &rarr;
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                        <thead>
                            <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                                <th class="font-weight-bold font-size-xs text-dark">Recent Assessment</th>
                                <th class="font-weight-bold font-size-xs text-center text-dark">Class Average</th>
                                <th class="font-weight-bold font-size-xs text-right text-dark">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($quickGradebook as $qg)
                                <tr>
                                    <td class="align-middle">
                                        <span class="font-weight-bold text-dark font-size-sm">{{ $qg['assignment'] }}</span>
                                        <div class="font-size-xs text-muted">{{ $qg['average_score'] }}</div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-gold-ring font-weight-bold px-2 py-1 font-size-xs">{{ $qg['average'] }}</span>
                                    </td>
                                    <td class="text-right align-middle">
                                        <a href="{{ route('teacher.gradebook') }}" class="btn btn-xs {{ $qg['btn_class'] }} font-weight-bold font-size-xs" style="border-radius: 6px; padding: 4px 12px;">
                                            {{ $qg['action'] }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Parent-Teacher Messages -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
                    <div>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 17px; color: #10223D;">
                            <i class="icon-bubbles4 mr-2" style="color: #4E0D1B;"></i> Parent-Teacher Communication Threads
                        </h5>
                        <span class="font-size-xs text-muted">Direct inquiries and pastoral discussions synced with Parent Portal</span>
                    </div>
                    <a href="{{ route('teacher.communications') }}" class="font-size-xs text-muted font-weight-bold">
                        All Inbox &rarr;
                    </a>
                </div>

                <div class="inbox-threads-list">
                    @foreach(array_slice($parentMessages, 0, 3) as $pm)
                        <div class="d-flex align-items-start justify-content-between p-3 rounded mb-2" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                            <div class="d-flex align-items-start">
                                <img src="{{ $pm['avatar'] }}" alt="{{ $pm['parent_name'] }}" class="rounded-circle mr-3" style="width: 42px; height: 42px; object-fit: cover; border: 1.5px solid #D5AF62;" onerror="this.src='{{ asset('global_assets/images/user.png') }}'">
                                <div>
                                    <div class="font-weight-bold text-dark font-size-xs">
                                        Message from {{ $pm['parent_name'] }}
                                        <span class="text-muted font-weight-normal">({{ $pm['relation'] }})</span>
                                        <span class="badge badge-light ml-2 font-size-xs px-2 py-0">{{ $pm['time'] }}</span>
                                    </div>
                                    <p class="font-size-xs text-muted mb-0 mt-1" style="max-width: 420px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $pm['snippet'] }}
                                    </p>
                                </div>
                            </div>
                            <div class="text-right ml-2 text-nowrap">
                                <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 12px;" onclick="openReplyModal('{{ $pm['id'] }}', '{{ addslashes($pm['parent_name']) }}', '{{ addslashes($pm['snippet']) }}')">
                                    Reply
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-top d-flex align-items-center justify-content-between mt-3">
                    <span class="font-size-xs text-muted"><i class="icon-checkmark-circle mr-1 text-success"></i> Synchronized in real-time with Parents</span>
                    <a href="{{ route('teacher.communications') }}" class="btn btn-sm btn-navy-teacher font-size-xs font-weight-bold">
                        Compose New Thread
                    </a>
                </div>
            </div>

        </div>

        <!-- ============================================== -->
        <!-- RIGHT SECONDARY RAIL (col-lg-4)                -->
        <!-- ============================================== -->
        <div class="col-lg-4">

            @if($isClassTeacher)
            @php $activeThought = Qs::getActiveDailyHomeroomThought(); @endphp
            <!-- Daily Homeroom Thought Quick Desk -->
            <div class="teacher-card p-4 mb-4" style="background: linear-gradient(135deg, #FFFDF8 0%, #FAF6F0 100%); border: 1.5px solid #D5AF62;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62;">
                        <i class="icon-stars mr-1"></i> Class Teacher's Daily Thought
                    </span>
                    <a href="{{ route('teacher.thoughts') }}" class="font-size-xs font-weight-bold" style="color: #B68D40;">Manage &rarr;</a>
                </div>
                <div class="font-size-xs text-muted mb-2">Broadcast to <strong>{{ $classTeacherClass }}</strong> Students & Parents</div>
                <blockquote class="mb-2 font-italic font-size-xs" style="color: #10223D; border-left: 3px solid #D5AF62; padding-left: 10px; line-height: 1.45;">
                    "{{ $activeThought['quote'] ?? 'Mistakes are proof that you are trying.' }}"
                </blockquote>
                <div class="font-size-xs text-muted font-weight-semibold text-right mb-2">
                    — {{ $activeThought['quote_author'] ?? 'Mrs. Sarah Davis' }}
                </div>
                <div class="pt-2 border-top d-flex align-items-center justify-content-between">
                    <span class="badge badge-light px-2 py-1 font-size-xs font-weight-bold" style="border: 1px solid #E2E8F0; color: #4A5568;">
                        <i class="{{ $activeThought['category_icon'] ?? 'icon-stars' }} mr-1" style="color: {{ $activeThought['category_color'] ?? '#10B981' }};"></i> {{ $activeThought['category'] ?? 'Growth Mindset' }}
                    </span>
                    <a href="{{ route('teacher.thoughts') }}" class="btn btn-xs btn-navy-teacher font-weight-bold font-size-xs">
                        <i class="icon-plus2 mr-1"></i> New Thought
                    </a>
                </div>
            </div>
            @endif

            <!-- 1. Classroom Attendance Today Donut -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 16px; color: #10223D;">
                        {{ $isClassTeacher ? 'Classroom Attendance Today' : 'Subject Attendance Today' }}
                    </h5>
                    <a href="{{ route('teacher.attendance') }}" class="font-size-xs text-muted font-weight-bold">Take Roll &rarr;</a>
                </div>
                <div class="font-size-xs text-muted mb-3">{{ $attendanceToday['class'] }} • {{ $attendanceToday['date'] }}</div>

                <div class="row align-items-center my-3">
                    <div class="col-6">
                        <div class="font-weight-bold text-dark" style="font-size: 15px;">{{ $attendanceToday['class'] }}</div>
                        <div class="font-weight-bold mt-1" style="font-size: 22px; color: #10223D; letter-spacing: -0.5px;">
                            Attendance: <span style="color: #10B981;">{{ $attendanceToday['rate'] }}%</span>
                        </div>
                        
                        <div class="mt-3 font-size-xs">
                            <div class="d-flex align-items-center mb-1">
                                <span class="d-inline-block rounded-circle mr-2" style="width: 8px; height: 8px; background: #10B981;"></span>
                                <strong class="text-dark mr-1">{{ $attendanceToday['present'] }}</strong> Present
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="d-inline-block rounded-circle mr-2" style="width: 8px; height: 8px; background: #EF4444;"></span>
                                <strong class="text-dark mr-1">{{ $attendanceToday['absent'] }}</strong> Absent
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="d-inline-block rounded-circle mr-2" style="width: 8px; height: 8px; background: #D5AF62;"></span>
                                <strong class="text-dark mr-1">{{ $attendanceToday['excused'] }}</strong> Excused
                            </div>
                        </div>
                    </div>

                    <!-- CSS SVG Donut Chart -->
                    <div class="col-6 text-center">
                        <div class="d-inline-block position-relative" style="width: 110px; height: 110px;">
                            <svg width="110" height="110" viewBox="0 0 36 36" class="donut" style="transform: rotate(-90deg);">
                                <circle cx="18" cy="18" r="15.915" fill="transparent" stroke="#E2E8F0" stroke-width="4.5"></circle>
                                <circle cx="18" cy="18" r="15.915" fill="transparent" stroke="#10223D" stroke-width="4.5" stroke-dasharray="92 8" stroke-dashoffset="0"></circle>
                                <circle cx="18" cy="18" r="15.915" fill="transparent" stroke="#EF4444" stroke-width="4.5" stroke-dasharray="4 96" stroke-dashoffset="-92"></circle>
                                <circle cx="18" cy="18" r="15.915" fill="transparent" stroke="#D5AF62" stroke-width="4.5" stroke-dasharray="4 96" stroke-dashoffset="-96"></circle>
                            </svg>
                            <div class="position-absolute d-flex flex-column align-items-center justify-content-center" style="top: 0; left: 0; right: 0; bottom: 0;">
                                <span class="font-weight-bold text-dark" style="font-size: 15px;">{{ $attendanceToday['rate'] }}%</span>
                                <span class="text-muted" style="font-size: 9px; font-weight: 600;">ACTIVE</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                    <span class="font-size-xs text-muted"><i class="icon-checkmark-circle mr-1 text-success"></i> {{ $isClassTeacher ? 'Homeroom Roll Call Complete' : 'Period Roll Call Complete' }}</span>
                    <a href="{{ route('teacher.attendance') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; font-size: 11px;">
                        Edit Roll Call
                    </a>
                </div>
            </div>

            <!-- 2. Priority Tasks & Grading Queue -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 16px; color: #10223D;">
                        Pending Tasks & Grading
                    </h5>
                    <span class="badge badge-gold-ring font-size-xs px-2 py-0 font-weight-bold">{{ count($pendingTasks) }} Required</span>
                </div>

                <div class="font-size-xs text-muted font-weight-bold mb-3 text-uppercase" style="letter-spacing: 0.5px;">
                    <i class="icon-radio-checked text-warning mr-1"></i> Action Required
                </div>

                <div class="tasks-timeline position-relative">
                    @foreach($pendingTasks as $task)
                        <div class="task-timeline-item mb-3 p-3 rounded" style="background: {{ $task['highlight'] ? '#FFFDF8' : '#FAF6F0' }}; border: 1.5px solid {{ $task['highlight'] ? '#D5AF62' : '#ECE4D8' }};">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13.5px;">{{ $task['title'] }}</h6>
                                    <span class="font-size-xs text-muted d-block">{{ $task['meta'] }}</span>
                                    <p class="font-size-xs text-muted mb-2 mt-1 leading-normal">{{ $task['subtext'] }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <a href="{{ $task['action_route'] }}" class="btn btn-xs {{ $task['highlight'] ? 'btn-navy-teacher' : 'btn-outline-dark' }} font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 12px;">
                                    {{ $task['action_label'] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 3. School Noticeboard & Staff Announcements -->
            <div class="teacher-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="teacher-card-title mb-0 font-weight-bold" style="font-size: 16px; color: #10223D;">
                        <i class="icon-newspaper mr-1 text-warning"></i> School Noticeboard
                    </h5>
                    <a href="{{ route('teacher.noticeboard') }}" class="font-size-xs text-muted font-weight-bold">View All &rarr;</a>
                </div>

                <div class="notices-list">
                    <div class="p-3 rounded mb-2" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge badge-warning px-2 py-0 font-size-xs font-weight-bold" style="background: #D5AF62; color: #10223D;">Academic</span>
                            <span class="font-size-xs text-muted">{{ date('d M Y') }}</span>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-1 font-size-xs">Term 1 Continuous Assessment & Submission Deadline</h6>
                        <p class="font-size-xs text-muted mb-0">All CA2 quizzes and assignments must be entered by Friday 5:00 PM.</p>
                    </div>
                    <div class="p-3 rounded mb-2" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge badge-primary px-2 py-0 font-size-xs font-weight-bold" style="background: #10223D; color: #FAF6F0;">Faculty</span>
                            <span class="font-size-xs text-muted">{{ date('d M Y', strtotime('-2 days')) }}</span>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-1 font-size-xs">Weekly Staff Briefing & Pastoral Review</h6>
                        <p class="font-size-xs text-muted mb-0">Meeting scheduled in Humanities Staff Room at 4:00 PM.</p>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Modal: Create Assignment (matching button in image) -->
<div class="modal fade" id="createAssignmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: #14243A; border-bottom: 2px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-plus2 mr-2 text-warning"></i> Create New Subject Assignment
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('teacher.assignments.create') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="row">
                        <div class="col-md-8 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Assignment Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g., Photosynthesis & Light Intensity Lab Report" required style="border-radius: 8px;">
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Target Class *</label>
                            <select name="class" class="form-control" required style="border-radius: 8px;">
                                <option value="Grade 5-B">Grade 5-B</option>
                                <option value="Grade 4-A">Grade 4-A</option>
                                <option value="All Classes">All Assigned Classes</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Subject *</label>
                            <select name="subject" class="form-control" required style="border-radius: 8px;">
                                <option value="General Science">General Science</option>
                                <option value="English Language">English Language</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="Social Studies">Social Studies</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Due Date *</label>
                            <input type="date" name="due_date" class="form-control" value="{{ date('Y-m-d', strtotime('+5 days')) }}" required style="border-radius: 8px;">
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Total Marks *</label>
                            <input type="number" name="total_marks" class="form-control" value="100" min="1" max="100" required style="border-radius: 8px;">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Homework Instructions & Details *</label>
                        <textarea name="desc" class="form-control" rows="4" placeholder="Detail the learning objectives, questions to answer, apparatus required, and expectations..." required style="border-radius: 8px;"></textarea>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Evaluation Rubric & Guidelines</label>
                        <input type="text" name="rubric" class="form-control" placeholder="e.g., Content Accuracy (40%), Visual Diagrams (30%), Critical Conclusion (30%)" style="border-radius: 8px;">
                    </div>
                </div>
                <div class="modal-footer p-3" style="background: #FFFFFF; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4">
                        <i class="icon-paperplane mr-1"></i> Publish Assignment to Students
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Quick Reply to Parent -->
<div class="modal fade" id="replyParentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: #14243A; border-bottom: 2px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-bubble-dots3 mr-2 text-warning"></i> Reply to Parent
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('teacher.communications.reply') }}">
                @csrf
                <input type="hidden" name="msg_id" id="replyMsgId" value="">
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="p-3 mb-3 rounded" style="background: #FFFFFF; border: 1px solid #ECE4D8;">
                        <div class="font-weight-bold font-size-xs text-muted mb-1">Replying to: <span id="replyParentName" class="text-dark"></span></div>
                        <div class="font-size-xs text-dark" id="replyOriginalSnippet" style="font-style: italic;"></div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Your Response to Parent *</label>
                        <textarea name="reply" class="form-control" rows="4" placeholder="Type your response clearly and cordially..." required style="border-radius: 8px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer p-3" style="background: #FFFFFF; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4">
                        <i class="icon-paperplane mr-1"></i> Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openReplyModal(msgId, parentName, snippet) {
    document.getElementById('replyMsgId').value = msgId;
    document.getElementById('replyParentName').textContent = parentName;
    document.getElementById('replyOriginalSnippet').textContent = '"' + snippet + '"';
    $('#replyParentModal').modal('show');
}
</script>
@endsection
