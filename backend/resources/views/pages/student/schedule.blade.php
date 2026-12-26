@extends('layouts.master')
@section('page_title', 'Student Portal — Schedule & Timetable')

@section('content')
<style>
@page {
    size: A4 landscape;
    margin: 8mm 10mm;
}
@media print {
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100%;
    }
    .navbar, .sidebar, .page-header, .no-print, .btn, .breadcrumb-line {
        display: none !important;
    }
    .content-wrapper, .content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .page-watermark {
        display: block !important;
    }
}
.page-watermark {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    -webkit-transform: translate(-50%, -50%);
    width: 440px;
    height: 440px;
    opacity: 0.055;
    pointer-events: none;
    z-index: 0;
    text-align: center;
}
.page-watermark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
</style>

{{-- Institutional Watermark Seal --}}
<div class="page-watermark">
    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
</div>

<div class="student-portal-wrapper" style="position: relative; z-index: 1;">

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Schedule & Academic Timetable</h2>
            <p class="text-muted mb-0 font-size-sm">Official weekly classroom routine, lecture periods, laboratory practicals, and faculty locations.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-light-blue p-2 px-3 font-weight-bold font-size-sm mr-2">
                <i class="icon-clock mr-1"></i> Term 1 • Week {{ date('W') % 12 ?: 1 }}
            </span>
            <button onclick="window.print()" class="btn btn-navy-student btn-sm px-3 py-2 font-weight-bold">
                <i class="icon-printer mr-1"></i> Print Academic Routine
            </button>
        </div>
    </div>

    <!-- Quick Time Summary -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Bell Schedule</div>
                <div class="student-stat-kpi text-dark mt-1" style="font-size: 24px;">8:30 - 3:45</div>
                <div class="student-stat-sub">Standard School Day</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Daily Periods</div>
                <div class="student-stat-kpi" style="color: #10B981; font-size: 24px;">4 Lectures</div>
                <div class="student-stat-sub">75 Minutes Each</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Lunch & Recess</div>
                <div class="student-stat-kpi" style="color: #B68D40; font-size: 24px;">11:15 - 1:00</div>
                <div class="student-stat-sub">Dining Hall & Quad</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Current Day</div>
                <div class="student-stat-kpi" style="color: #4E0D1B; font-size: 24px;">{{ date('l') }}</div>
                <div class="student-stat-sub">{{ date('M j, Y') }}</div>
            </div>
        </div>
    </div>

    <!-- Today's Live Academic Agenda -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-calendar2 mr-2 text-warning"></i> Today's Schedule ({{ date('l, F j') }})
                </h5>
                <span class="font-size-xs text-muted">Real-time classroom periods & faculty attendance for today</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                Grade {{ $studentRecord->my_class->name ?? 'Standard' }} • Section {{ $studentRecord->section->name ?? 'A' }}
            </span>
        </div>

        @php
            $todayPeriods = [
                ['period' => 'Period 1', 'time' => '8:30 AM - 9:45 AM', 'subject' => 'Mathematics & Problem Solving', 'room' => 'Room 204 • Academic Wing 2', 'teacher' => 'Mrs. Davis', 'status' => 'Completed', 'badge' => 'completed'],
                ['period' => 'Period 2', 'time' => '10:00 AM - 11:15 AM', 'subject' => 'General Science & Practical Lab', 'room' => 'Lab B • Science Complex', 'teacher' => 'Dr. Vance', 'status' => 'Ongoing Session', 'badge' => 'ongoing'],
                ['period' => 'Period 3', 'time' => '1:00 PM - 2:15 PM', 'subject' => 'English Language & Comprehension', 'room' => 'Room 102 • Humanities Block', 'teacher' => 'Mr. Smith', 'status' => 'Upcoming', 'badge' => 'upcoming'],
                ['period' => 'Period 4', 'time' => '2:30 PM - 3:45 PM', 'subject' => 'Social Studies & World Civics', 'room' => 'Room 105 • East Wing', 'teacher' => 'Mr. Henderson', 'status' => 'Upcoming', 'badge' => 'upcoming'],
            ];
        @endphp

        <div class="row">
            @foreach($todayPeriods as $tp)
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="p-3 rounded h-100 d-flex flex-column justify-content-between" style="background: #FAF6F0; border: 1.5px solid {{ $tp['badge'] == 'ongoing' ? '#D5AF62' : '#ECE4D8' }}; position: relative;">
                        @if($tp['badge'] == 'ongoing')
                            <div style="position: absolute; top: -10px; right: 12px;">
                                <span class="badge badge-warning font-size-xs px-2 py-1 font-weight-bold shadow-sm" style="background: #F3C623; color: #10223D;">
                                    <i class="icon-spinner4 spinner mr-1"></i> Live Now
                                </span>
                            </div>
                        @endif
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="font-weight-bold font-size-xs text-muted">{{ $tp['period'] }}</span>
                                <span class="font-size-xs text-muted">{{ $tp['time'] }}</span>
                            </div>
                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14.5px;">{{ $tp['subject'] }}</h6>
                            <div class="font-size-xs text-muted mb-1"><i class="icon-location4 mr-1 text-primary"></i> {{ $tp['room'] }}</div>
                            <div class="font-size-xs text-muted"><i class="icon-user-tie mr-1 text-warning"></i> {{ $tp['teacher'] }}</div>
                        </div>
                        <div class="mt-3 pt-2 border-top">
                            @if($tp['badge'] == 'completed')
                                <span class="badge badge-secondary px-2 py-1 font-size-xs" style="background: #E2E8F0; color: #475569;">
                                    <i class="icon-checkmark2 mr-1"></i> Period Completed
                                </span>
                            @elseif($tp['badge'] == 'ongoing')
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    <i class="icon-primitive-dot mr-1"></i> Class in Progress
                                </span>
                            @else
                                <span class="badge badge-light px-2 py-1 font-size-xs text-muted" style="border: 1px solid #CBD5E1;">
                                    <i class="icon-alarm mr-1"></i> Next in Sequence
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Weekly Schedule Table Inside Student Card -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">Weekly Class Routine Matrix</h5>
                <span class="font-size-xs text-muted">Complete timetable schedule for current academic term</span>
            </div>
            <span class="font-size-xs text-muted">Grade {{ $studentRecord->my_class->name ?? 'Standard' }}-{{ $studentRecord->section->name ?? 'Gold' }}</span>
        </div>
        
        <div class="table-responsive">
            <table class="table table-bordered text-center mb-0" style="border-color: #ECE4D8;">
                <thead style="background: #14243A; color: #FFFFFF;">
                    <tr>
                        <th style="width: 14%; vertical-align: middle;">Day</th>
                        <th style="width: 21%; vertical-align: middle;">Period 1<br><span style="font-size: 11px; font-weight: normal; opacity: 0.85;">8:30 - 9:45 AM</span></th>
                        <th style="width: 21%; vertical-align: middle;">Period 2<br><span style="font-size: 11px; font-weight: normal; opacity: 0.85;">10:00 - 11:15 AM</span></th>
                        <th style="width: 21%; vertical-align: middle;">Period 3<br><span style="font-size: 11px; font-weight: normal; opacity: 0.85;">1:00 - 2:15 PM</span></th>
                        <th style="width: 21%; vertical-align: middle;">Period 4<br><span style="font-size: 11px; font-weight: normal; opacity: 0.85;">2:30 - 3:45 PM</span></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $todayName = date('l');
                    @endphp
                    <!-- Monday -->
                    <tr style="{{ $todayName == 'Monday' ? 'background: rgba(213, 175, 98, 0.12); border-left: 4px solid #D5AF62;' : '' }}">
                        <td class="font-weight-bold align-middle" style="background: #FAF6F0;">
                            Monday
                            @if($todayName == 'Monday') <span class="badge badge-warning font-size-xs d-block mt-1">Today</span> @endif
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-primary">Mathematics</div>
                            <span class="font-size-xs text-muted d-block">Room 204 • Mrs. Davis</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-info">General Science</div>
                            <span class="font-size-xs text-muted d-block">Lab B • Dr. Vance</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold" style="color: #B45309;">English Language</div>
                            <span class="font-size-xs text-muted d-block">Room 102 • Mr. Smith</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-purple" style="color: #7C3AED;">Social Studies</div>
                            <div class="font-weight-bold" style="color: #0F766E;">Social Studies</div>
                            <span class="font-size-xs text-muted d-block">Room 105 • Mr. Henderson</span>
                        </td>
                    </tr>

                    <!-- Tuesday -->
                    <tr style="{{ $todayName == 'Tuesday' ? 'background: rgba(213, 175, 98, 0.12); border-left: 4px solid #D5AF62;' : '' }}">
                        <td class="font-weight-bold align-middle" style="background: #FAF6F0;">
                            Tuesday
                            @if($todayName == 'Tuesday') <span class="badge badge-warning font-size-xs d-block mt-1">Today</span> @endif
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-info">General Science</div>
                            <span class="font-size-xs text-muted d-block">Lab B • Dr. Vance</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-primary">Mathematics</div>
                            <span class="font-size-xs text-muted d-block">Room 204 • Mrs. Davis</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-success">Physical Education</div>
                            <span class="font-size-xs text-muted d-block">Gymnasium • Coach Marcus</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold" style="color: #B45309;">English Language</div>
                            <span class="font-size-xs text-muted d-block">Room 102 • Mr. Smith</span>
                        </td>
                    </tr>

                    <!-- Wednesday -->
                    <tr style="{{ $todayName == 'Wednesday' ? 'background: rgba(213, 175, 98, 0.12); border-left: 4px solid #D5AF62;' : '' }}">
                        <td class="font-weight-bold align-middle" style="background: #FAF6F0;">
                            Wednesday
                            @if($todayName == 'Wednesday') <span class="badge badge-warning font-size-xs d-block mt-1">Today</span> @endif
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-purple" style="color: #7C3AED;">Computer Science</div>
                            <div class="font-weight-bold" style="color: #0F766E;">Computer Science</div>
                            <span class="font-size-xs text-muted d-block">Computer Lab 1 • Ms. Rivera</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold" style="color: #B45309;">English Language</div>
                            <span class="font-size-xs text-muted d-block">Room 102 • Mr. Smith</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-primary">Mathematics</div>
                            <span class="font-size-xs text-muted d-block">Room 204 • Mrs. Davis</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-danger">Art & Studio Design</div>
                            <span class="font-size-xs text-muted d-block">Studio A • Mrs. Bell</span>
                        </td>
                    </tr>

                    <!-- Thursday -->
                    <tr style="{{ $todayName == 'Thursday' ? 'background: rgba(213, 175, 98, 0.12); border-left: 4px solid #D5AF62;' : '' }}">
                        <td class="font-weight-bold align-middle" style="background: #FAF6F0;">
                            Thursday
                            @if($todayName == 'Thursday') <span class="badge badge-warning font-size-xs d-block mt-1">Today</span> @endif
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-primary">Mathematics</div>
                            <span class="font-size-xs text-muted d-block">Room 204 • Mrs. Davis</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-info">General Science</div>
                            <span class="font-size-xs text-muted d-block">Lab B • Dr. Vance</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-purple" style="color: #7C3AED;">Social Studies</div>
                            <div class="font-weight-bold" style="color: #0F766E;">Social Studies</div>
                            <span class="font-size-xs text-muted d-block">Room 105 • Mr. Henderson</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold" style="color: #B68D40;">Library & Reading</div>
                            <span class="font-size-xs text-muted d-block">Main Library • Librarian Fox</span>
                        </td>
                    </tr>

                    <!-- Friday -->
                    <tr style="{{ $todayName == 'Friday' ? 'background: rgba(213, 175, 98, 0.12); border-left: 4px solid #D5AF62;' : '' }}">
                        <td class="font-weight-bold align-middle" style="background: #FAF6F0;">
                            Friday
                            @if($todayName == 'Friday') <span class="badge badge-warning font-size-xs d-block mt-1">Today</span> @endif
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold" style="color: #B45309;">English Language</div>
                            <span class="font-size-xs text-muted d-block">Room 102 • Mr. Smith</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-primary">Mathematics Quiz</div>
                            <span class="font-size-xs text-muted d-block">Room 204 • Mrs. Davis</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-success">Clubs & Activities</div>
                            <span class="font-size-xs text-muted d-block">Campus Grounds & Quad</span>
                        </td>
                        <td class="p-3">
                            <div class="font-weight-bold text-muted">Weekly Form Assembly</div>
                            <span class="font-size-xs text-muted d-block">Auditorium Hall</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
