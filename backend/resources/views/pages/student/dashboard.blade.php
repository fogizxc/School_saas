@extends('layouts.master')
@section('page_title', 'Student Portal — Dashboard')

@section('content')
@php
    $studentNameParts = explode(' ', trim($user->name));
    if (strtolower($studentNameParts[0]) === 'student' && isset($studentNameParts[1])) {
        $studentFirstName = $studentNameParts[1];
    } else {
        $studentFirstName = $studentNameParts[0];
    }
@endphp

<div class="student-portal-wrapper">

    <!-- =========================================================================
         TOP GREETING & ACADEMIC STATUS
         ========================================================================= -->
    <div class="row align-items-center mb-4">
        <!-- Greeting Left -->
        <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
            <h1 class="student-welcome-title mb-1">
                Student overview — {{ $studentFirstName }}
            </h1>
            <p class="student-welcome-subtitle mb-0">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Daily academic schedule and progress
            </p>
        </div>

        <!-- Middle: Academic Standing & Term Info -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 text-center text-lg-left">
            <div class="student-card d-inline-flex align-items-center justify-content-between px-3 py-2" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div class="mr-3 text-left">
                    <div class="font-weight-bold" style="font-size: 13px; color: #10223D;">Academic Term</div>
                    <div class="font-size-xs text-muted" style="font-weight: 500;">First Term • 2026-2027</div>
                </div>
                <span class="badge badge-success px-2 py-1 font-weight-bold" style="background: #E8F5E9; color: #2E7D32; font-size: 11px; border-radius: 6px;">
                    <i class="icon-checkmark-circle mr-1"></i> Good Standing
                </span>
            </div>
        </div>

        <!-- Right: Student Profile Pill Card -->
        <div class="col-lg-4 col-md-6">
            <div class="student-profile-header-card d-flex align-items-center p-2 px-3">
                @php
                    $stPhoto = $user->photo;
                    if (!$stPhoto || str_contains($stPhoto, 'localhost')) {
                        $stPhoto = Qs::getDefaultUserImage();
                    }
                @endphp
                <img src="{{ $stPhoto }}" alt="{{ $user->name }}" class="student-header-avatar mr-3">
                <div class="student-header-meta text-truncate">
                    <div class="student-header-name font-weight-bold text-white text-truncate">
                        {{ $user->name }} • Grade {{ $studentRecord->my_class->name ?? 'Primary 5' }}-{{ $studentRecord->section->name ?? 'Gold' }}
                    </div>
                    <div class="student-header-teacher text-white-50 font-size-sm">
                        Class Teacher: {{ $classTeacher }} @if(!empty($studentRecord->adm_no)) &bull; Adm: <span style="color: #D5AF62; font-weight: 700;">{{ $studentRecord->adm_no }}</span> @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $dailyThought = Qs::getActiveDailyHomeroomThought();
        $principalDirectives = Qs::getPrincipalActiveDirectives('students');
        $studentHonors = Qs::getStudentPrincipalHonors(Auth::id());
        $reportsCount = ($principalDirectives ? $principalDirectives->count() : 0)
            + ($studentHonors ? $studentHonors->count() : 0)
            + (isset($issuedCertificate) && $issuedCertificate ? 1 : 0)
            + (isset($disciplinaryRecords) ? $disciplinaryRecords->count() : 0);
    @endphp

    @if($reportsCount > 0)
        <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm d-flex align-items-center justify-content-between flex-wrap" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 12px 18px;">
            <div class="d-flex align-items-center">
                <i class="icon-file-text2 mr-2" style="font-size: 22px; color: #4E0D1B;"></i>
                <div>
                    <span class="font-weight-bold text-dark font-size-sm">Official Institutional Records &amp; Directives</span>
                    <span class="badge ml-2 font-size-xs" style="background: #4E0D1B; color: #FAF6F0;">{{ $reportsCount }} Active Records</span>
                    <div class="font-size-xs text-muted">Directives, distinctions, certified credentials, and conduct records have been organized in your Official Reports dossier.</div>
                </div>
            </div>
            <a href="{{ route('student.reports') }}" class="btn btn-xs font-weight-bold shadow-sm mt-2 mt-md-0" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 6px 14px;">
                <i class="icon-folder-open mr-1 text-warning"></i> View in Reports &amp; Records &rarr;
            </a>
        </div>
    @endif

    {{-- Official Institutional Document: Certificate Verification Banner --}}
    @if(isset($issuedCertificate) && $issuedCertificate)
        <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm d-flex align-items-center justify-content-between flex-wrap" style="background: #FFFDF8; border-color: #4E0D1B; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 12px 18px;">
            <div class="d-flex align-items-center">
                <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 38px; height: 38px; background: #4E0D1B; color: #D5AF62; font-size: 18px;">
                    <i class="icon-certificate"></i>
                </div>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">
                        Official Institutional Document: {{ str_replace('_', ' ', strtoupper($issuedCertificate->certificate_type)) }}
                    </div>
                    <div class="font-size-xs text-muted">
                        Cert No: <strong>{{ $issuedCertificate->certificate_no }}</strong> &bull; Verification Code: <span class="font-mono text-primary font-weight-bold">{{ $issuedCertificate->verification_code }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center mt-2 mt-md-0" style="gap: 8px;">
                <a href="{{ route('principal.certificates.verify', $issuedCertificate->verification_code) }}" target="_blank" class="btn btn-xs font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 6px 14px;">
                    <i class="icon-printer mr-1 text-warning"></i> View Official Document
                </a>
                <a href="{{ route('student.reports') }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; padding: 6px 12px;">
                    All Reports
                </a>
            </div>
        </div>
    @endif

    {{-- Segmented Mobile Tab Navigation Bar (Visible exclusively on Mobile & APK viewports) --}}
    <div class="lumora-mobile-tabs d-md-none mb-3">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview">
            <i class="icon-home4 mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="schedule">
            <i class="icon-calendar52 mr-1"></i> Schedule
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="homework">
            <i class="icon-clipboard3 mr-1"></i> Homework
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="grades">
            <i class="icon-graduation2 mr-1"></i> Progress
        </button>
    </div>

    @if($dailyThought)
    <!-- Class Teacher's Daily Thought Banner -->
    <div class="card mb-4 lumora-thought-card position-relative" data-lumora-tab="grades">
        <!-- Floating quotation mark watermark -->
        <i class="icon-quotes-left position-absolute" style="top: 15px; right: 24px; font-size: 72px; opacity: 0.06; color: #D5AF62; pointer-events: none;"></i>
        
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62; border-radius: 20px;">
                        <i class="icon-stars mr-1"></i> Morning Thought of the Day
                    </span>
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 20px;">
                        <i class="{{ $dailyThought['category_icon'] ?? 'icon-stars' }} mr-1"></i> {{ $dailyThought['category'] ?? 'Growth Mindset' }}
                    </span>
                </div>
                <div class="font-size-xs text-muted font-weight-semibold">
                    <i class="icon-calendar mr-1"></i> {{ $dailyThought['date'] ?? date('l, F j, Y') }}
                </div>
            </div>

            <div class="row align-items-center">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <div class="lumora-thought-quote-box mb-2">
                        <blockquote class="mb-1 font-italic font-weight-semibold" style="color: #10223D; font-size: 15.5px; line-height: 1.5; margin: 0;">
                            "{{ $dailyThought['quote'] }}"
                        </blockquote>
                        <div class="text-right font-size-xs font-weight-bold mt-1" style="color: #B45309;">
                            — {{ $dailyThought['quote_author'] }}
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top">
                        <div class="font-size-xs text-dark" style="line-height: 1.55;">
                            <strong class="text-dark"><i class="icon-bubble-dots4 mr-1" style="color: #4E0D1B;"></i> Morning Note from {{ $dailyThought['teacher_name'] ?? 'Class Teacher' }}:</strong> 
                            <span class="text-muted">{{ $dailyThought['reflection'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-right text-left">
                    <div class="d-inline-flex align-items-center p-2 px-3 rounded shadow-sm" style="background: #FFFFFF; border: 1px solid #ECE4D8; border-radius: 12px;">
                        <img src="{{ asset('global_assets/images/user.png') }}" class="rounded-circle mr-2" width="40" height="40" alt="Class Teacher" style="border: 2px solid #D5AF62; object-fit: cover;">
                        <div class="text-left line-height-1">
                            <div class="font-weight-bold text-dark font-size-xs">{{ $dailyThought['teacher_name'] ?? 'Class Teacher' }}</div>
                            <div class="font-size-xs text-muted mt-1">Lead Homeroom Advisor • {{ $dailyThought['class'] ?? 'Homeroom' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- =========================================================================
         MAIN 3-COLUMN CARDS ROW
         ========================================================================= -->
    <div class="row mb-4">
        
        <!-- Card 1: Today's Schedule & Classes -->
        <div class="col-lg-4 col-md-6 mb-4" data-lumora-tab="overview schedule">
            <div class="student-card h-100 p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="student-card-title mb-0 font-weight-bold">Today's Schedule & Classes</h5>
                    <a href="{{ route('student.schedule') }}" class="font-size-xs font-weight-semibold text-muted text-decoration-none">View All ›</a>
                </div>
                <div class="student-schedule-box p-3 rounded-lg mb-2">
                    <div class="text-uppercase font-size-xs font-weight-bold text-muted mb-3" style="letter-spacing: 0.5px;">Today's Classes</div>
                    
                    <div class="student-timeline">
                        @foreach($todaySchedule as $sched)
                            <div class="timeline-row d-flex align-items-center justify-content-between p-2 rounded mb-2 timeline-{{ $sched['badge'] }}">
                                <div class="d-flex align-items-center">
                                    <span class="timeline-dot {{ $sched['badge'] }} mr-2"></span>
                                    <span class="timeline-time mr-3 font-weight-semibold">{{ $sched['time'] }}</span>
                                    <div>
                                        <span class="timeline-subject font-weight-bold text-dark">{{ $sched['subject'] }}</span>
                                        <div class="font-size-xs text-muted" style="font-size: 11px;">{{ $sched['room'] }}</div>
                                    </div>
                                </div>
                                <span class="badge {{ $sched['badge'] == 'completed' ? 'badge-light-blue' : ($sched['badge'] == 'ongoing' ? 'badge-gold-ring' : 'badge-light') }} px-2 py-1 font-size-xs font-weight-bold">
                                    {{ $sched['status'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Active & Upcoming Assignments -->
        <div class="col-lg-4 col-md-6 mb-4" data-lumora-tab="overview homework">
            <div class="student-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="student-card-title mb-0 font-weight-bold">Active & Upcoming Assignments</h5>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="font-size-sm font-weight-bold text-dark">{{ explode(' ', $user->name)[0] }}'s Homework</span>
                        <a href="{{ route('student.assignments') }}" class="font-size-xs font-weight-semibold text-primary text-decoration-none">View All ({{ count($assignments) }})</a>
                    </div>

                    <!-- Checklist -->
                    <div class="student-assignments-list">
                        @foreach(array_slice($assignments, 0, 3) as $task)
                            <div class="assignment-item d-flex align-items-start mb-3">
                                <span class="mr-2 mt-1" style="font-size: 15px;">
                                    @if($task['done'])
                                        <i class="icon-checkmark-circle text-success"></i>
                                    @else
                                        <i class="icon-circle-empty text-muted"></i>
                                    @endif
                                </span>
                                <div class="assignment-label mb-0">
                                    <div class="font-weight-bold font-size-sm text-dark {{ $task['done'] ? 'text-muted' : '' }}" style="{{ $task['done'] ? 'text-decoration: line-through;' : '' }}">
                                        {{ $task['title'] }}
                                    </div>
                                    <div class="font-size-xs text-muted d-flex align-items-center mt-1">
                                        <span>{{ $task['due'] }}</span>
                                        @if(!$task['done'])
                                            <span class="badge {{ $task['priority'] == 'High Priority' ? 'badge-danger-light' : 'badge-light' }} font-size-xs ml-2">{{ $task['priority'] }}</span>
                                        @else
                                            <span class="badge badge-success font-size-xs ml-2" style="background: #E8F5E9; color: #2E7D32;">Submitted</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Bottom Action Buttons -->
                <div class="row pt-3 mt-2 border-top">
                    <div class="col-6 pr-1">
                        <a href="{{ route('student.assignments') }}" class="btn btn-navy-student btn-block font-size-xs font-weight-bold py-2 text-center text-decoration-none">
                            <i class="icon-upload mr-1"></i> Submit Homework
                        </a>
                    </div>
                    <div class="col-6 pl-1">
                        <a href="{{ route('student.assignments') }}" class="btn btn-gold-student btn-block font-size-xs font-weight-bold py-2 text-center text-decoration-none">
                            <i class="icon-list mr-1"></i> All Tasks (4)
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: My Progress & Grades (Burgundy Card) -->
        <div class="col-lg-4 col-md-12 mb-4" data-lumora-tab="overview grades">
            <div class="student-card-burgundy h-100 p-4 d-flex flex-column justify-content-between position-relative overflow-hidden">
                <div>
                    <h5 class="text-white font-weight-bold mb-3" style="font-size: 16px;">My Progress & Grades</h5>
                    
                    <div class="row">
                        <!-- Progress Bars Column -->
                        <div class="col-8 pr-2">
                            <!-- Math -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between text-white font-size-sm mb-1">
                                    <span class="font-weight-semibold">Math</span>
                                    <span class="grade-pill-green font-weight-bold">A</span>
                                </div>
                                <div class="progress progress-student">
                                    <div class="progress-bar bg-success" style="width: 90%;"></div>
                                </div>
                            </div>

                            <!-- Science -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between text-white font-size-sm mb-1">
                                    <span class="font-weight-semibold">Science</span>
                                    <span class="grade-pill-teal font-weight-bold">A-</span>
                                </div>
                                <div class="progress progress-student">
                                    <div class="progress-bar bg-info" style="width: 84%;"></div>
                                </div>
                            </div>

                            <!-- English -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between text-white font-size-sm mb-1">
                                    <span class="font-weight-semibold">English</span>
                                    <span class="grade-pill-gold font-weight-bold">B+</span>
                                </div>
                                <div class="progress progress-student">
                                    <div class="progress-bar bg-warning" style="width: 78%;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Achievement Honors Column -->
                        <div class="col-4 pl-1 text-center d-flex flex-column justify-content-around">
                            <div class="badge-ribbon mb-2" title="Academic Honor Roll">
                                <div class="ribbon-icon"><i class="icon-graduation2 text-warning"></i></div>
                                <div class="ribbon-text font-size-xs">Honor Roll</div>
                            </div>
                            <div class="badge-ribbon mb-2" title="Dean's Commendation">
                                <div class="ribbon-icon"><i class="icon-library2 text-primary"></i></div>
                                <div class="ribbon-text font-size-xs">Dean's List</div>
                            </div>
                            <div class="badge-ribbon" title="Term Distinction">
                                <div class="ribbon-icon"><i class="icon-medal text-warning"></i></div>
                                <div class="ribbon-text font-size-xs">Distinction</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Academic Attendance Metric -->
                <div class="mt-3 pt-2">
                    <div class="attendance-status-pill p-2 text-center text-white font-weight-bold font-size-xs" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); border-radius: 8px;">
                        <i class="icon-checkmark-circle mr-1 text-success"></i> Term 1 Attendance: 94% • Examination Eligible
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================================================
         ROW 2: ANNOUNCEMENTS & FUN CORNER + MESSAGES FROM TEACHERS
         ========================================================================= -->
    <div class="row">
        
        <!-- Announcements & Fun Corner / School News -->
        <div class="col-lg-8 col-md-12 mb-4" data-lumora-tab="grades">
            <div class="student-card-burgundy p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="text-white font-weight-bold mb-0" style="font-size: 16px;">Announcements & Fun Corner</h5>
                    <span class="text-white-50 font-size-sm">•••</span>
                </div>

                <div class="row align-items-center">
                    @php
                        $featuredNotice = $notices->first();
                        $noticeTitle = $featuredNotice ? $featuredNotice->title : 'Fall Festival — Oct 30';
                        $noticeBody = $featuredNotice ? $featuredNotice->content : 'Message from the principal & teachers: Fall semester celebrations and sports day registrations are now officially open! Check your student activities tab to join your favorite club or sports tournament.';
                    @endphp
                    <!-- Left Tab Box -->
                    <div class="col-md-4 mb-3 mb-md-0">
                        <div class="school-news-badge p-3 rounded text-white font-weight-bold text-center">
                            <div class="font-size-xs text-white-50 text-uppercase" style="letter-spacing: 0.5px;">School News</div>
                            <div class="font-size-base mt-2" style="color: #F8E5BA;">{{ \Illuminate\Support\Str::limit($noticeTitle, 28) }}</div>
                        </div>
                    </div>

                    <!-- Right Message Body -->
                    <div class="col-md-8">
                        <div class="school-news-content p-3 rounded">
                            <p class="mb-0 text-white font-size-sm leading-relaxed" style="opacity: 0.94;">
                                {{ \Illuminate\Support\Str::limit($noticeBody, 220) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages from Teachers -->
        <div class="col-lg-4 col-md-12 mb-4" data-lumora-tab="overview homework">
            <div class="student-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="student-card-title mb-0 font-weight-bold">Messages from Teachers</h5>
                        <span class="badge badge-success-pill px-2 py-0 font-size-xs" style="background: #E8F5E9; color: #2E7D32; border-radius: 6px;">1 New</span>
                    </div>

                    <!-- Tabs: Inbox / Messages -->
                    <div class="teacher-message-tabs d-flex border-bottom pb-2 mb-3">
                        <span class="tab-item active font-weight-bold mr-4 pb-1">Inbox</span>
                        <span class="tab-item text-muted font-weight-semibold">Faculty Updates</span>
                    </div>

                    <!-- Teacher Message Item -->
                    <div class="teacher-message-box d-flex align-items-start p-2 rounded">
                        <img src="{{ Qs::getDefaultUserImage() }}" alt="Teacher" class="teacher-msg-avatar mr-3">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="font-weight-bold font-size-sm text-dark">{{ $classTeacher }}</span>
                                <span class="text-muted font-size-xs">Today</span>
                            </div>
                            <p class="font-size-xs text-muted mb-0 mt-1 line-clamp-2">
                                Hi! Message from {{ $classTeacher }}: Please remember to review the homework assignment due tomorrow. Great effort in class!
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pt-3 mt-2 border-top d-flex align-items-center justify-content-between">
                    <span class="font-size-xs text-muted"><i class="icon-bubbles4 mr-1 text-primary"></i> Direct Communication</span>
                    <a href="{{ route('student.support') }}" class="btn btn-navy-student btn-sm px-3 py-1 font-size-xs text-decoration-none">
                        <i class="icon-reply mr-1"></i> Quick Message
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- =========================================================================
     STUDENT PORTAL COMPONENT STYLES
     ========================================================================= -->
<style>
/* Main Container */
.student-portal-wrapper {
    background: transparent;
    padding: 0.5rem 0;
}

/* Welcome Titles */
.student-welcome-title {
    font-size: 26px;
    font-weight: 800;
    color: #10223D;
    letter-spacing: -0.5px;
}

.student-welcome-subtitle {
    font-size: 14px;
    color: #556270;
    font-weight: 500;
}

/* Academic Standing Card */
.student-standing-badge {
    background: #FFFFFF;
    border: 1px solid rgba(213, 175, 98, 0.4);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

/* Student Profile Header Card */
.student-profile-header-card {
    background: #14243A;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(20, 36, 58, 0.15);
}

.student-header-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 2px solid #D5AF62;
    object-fit: cover;
}

.student-header-name {
    font-size: 13.5px;
    letter-spacing: -0.2px;
}

.student-header-teacher {
    font-size: 11.5px;
}

/* Standard White Student Card */
.student-card {
    background: #FFFFFF;
    border: 1px solid #E8E3DA;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.student-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
}

.student-card-title {
    font-size: 15.5px;
    color: #10223D;
    letter-spacing: -0.2px;
}

/* Today's Schedule Box */
.student-schedule-box {
    background: #FAF6F0;
    border: 1px solid #ECE4D8;
}

.timeline-row {
    background: #FFFFFF;
    border: 1px solid #EFEAE1;
    font-size: 13px;
}

.timeline-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.timeline-dot.completed {
    background: #3B82F6;
}

.timeline-dot.ongoing {
    background: #D5AF62;
    box-shadow: 0 0 0 3px rgba(213, 175, 98, 0.25);
}

.timeline-dot.upcoming {
    background: #94A3B8;
}

.timeline-time {
    color: #64748B;
    font-size: 12px;
    min-width: 60px;
}

.timeline-subject {
    color: #10223D;
}

.badge-light-blue {
    background: #EFF6FF;
    color: #2563EB;
    border-radius: 6px;
}

.badge-gold-ring {
    background: #FEF3C7;
    color: #B45309;
    border-radius: 6px;
}

/* Assignments */
.assignment-check {
    width: 16px;
    height: 16px;
    accent-color: #4E0D1B;
    cursor: pointer;
}

.badge-danger-light {
    background: #FEE2E2;
    color: #DC2626;
    border-radius: 4px;
    padding: 2px 5px;
}

.btn-navy-student {
    background: #10223D;
    color: #FFFFFF;
    border-radius: 8px;
    border: none;
    transition: background 0.2s;
}

.btn-navy-student:hover {
    background: #183359;
    color: #FFFFFF;
}

.btn-gold-student {
    background: #B68D40;
    color: #FFFFFF;
    border-radius: 8px;
    border: none;
    transition: background 0.2s;
}

.btn-gold-student:hover {
    background: #C89F52;
    color: #FFFFFF;
}

/* Burgundy Student Card */
.student-card-burgundy {
    background: #4E0D1B;
    border-radius: 14px;
    box-shadow: 0 4px 16px rgba(78, 13, 27, 0.2);
}

.grade-pill-green {
    background: #10B981;
    color: #FFFFFF;
    font-size: 11px;
    padding: 1px 6px;
    border-radius: 4px;
}

.grade-pill-teal {
    background: #06B6D4;
    color: #FFFFFF;
    font-size: 11px;
    padding: 1px 6px;
    border-radius: 4px;
}

.grade-pill-gold {
    background: #F59E0B;
    color: #FFFFFF;
    font-size: 11px;
    padding: 1px 6px;
    border-radius: 4px;
}

.progress-student {
    height: 6px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 10px;
    overflow: hidden;
}

.badge-ribbon {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(213, 175, 98, 0.3);
    border-radius: 8px;
    padding: 6px 4px;
    color: #FFFFFF;
}

.ribbon-icon {
    font-size: 18px;
    line-height: 1;
}

.ribbon-text {
    font-size: 9.5px;
    font-weight: 600;
    margin-top: 3px;
    line-height: 1.1;
    color: #FAF6F0;
}

.attendance-status-pill {
    background: rgba(0, 0, 0, 0.25);
    border: 1px solid rgba(213, 175, 98, 0.4);
    border-radius: 8px;
    color: #F8E5BA !important;
    letter-spacing: 0.3px;
}

/* School News */
.school-news-badge {
    background: rgba(0, 0, 0, 0.25);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.school-news-content {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

/* Teacher Messages */
.teacher-message-tabs .tab-item {
    font-size: 13.5px;
    cursor: pointer;
}

.teacher-message-tabs .tab-item.active {
    color: #4E0D1B;
    border-bottom: 2px solid #4E0D1B;
}

.teacher-message-box {
    background: #FAF6F0;
    border: 1px solid #ECE4D8;
}

.teacher-msg-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 1.5px solid #D5AF62;
}

.cursor-pointer {
    cursor: pointer;
}
</style>
@endsection
