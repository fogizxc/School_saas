@extends('layouts.master')
@section('page_title', 'Student Portal — School Activities & Events')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Updated!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">School Activities, Clubs & Societies</h2>
            <p class="text-muted mb-0 font-size-sm">Explore campus life, enroll in co-curricular societies, and register for student events & athletic fixtures.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-trophy3 mr-1"></i> {{ count($enrolledClubs) }} Active Club Memberships
            </span>
        </div>
    </div>

    <!-- Featured Fall Festival Banner -->
    <div class="student-card-burgundy mb-4 p-4 text-white">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge px-3 py-1 mb-2 font-weight-bold" style="background: #F3C623; color: #10223D; font-size: 11px; letter-spacing: 0.5px; text-transform: uppercase;">
                    Featured Event of the Term
                </span>
                <h3 class="font-weight-bold text-white mb-2" style="font-size: 22px;">Fall Festival & Science Expo 2026 — Friday, October 30</h3>
                <p class="mb-3" style="color: rgba(255,255,255,0.9); font-size: 13.5px; line-height: 1.55;">
                    Join us for our annual campus celebration! Featuring student robotics showcases, science fair booths, artisan food stalls, and the Inter-House Performing Arts Showcase. Student booth proposals are open until this Friday at Student Life Desk.
                </p>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <span class="badge mr-2 px-3 py-1 font-size-xs" style="background: rgba(255,255,255,0.18); color: #FFFFFF;"><i class="icon-calendar mr-1"></i> Friday, Oct 30 • 9:00 AM - 4:00 PM</span>
                    <span class="badge px-3 py-1 font-size-xs" style="background: rgba(255,255,255,0.18); color: #FFFFFF;"><i class="icon-location4 mr-1"></i> Main Campus Grounds & Amphitheatre</span>
                </div>
            </div>
            <div class="col-md-4 text-center mt-3 mt-md-0">
                <div class="d-inline-block p-3 rounded-circle" style="background: rgba(255,255,255,0.12); border: 2px dashed rgba(243, 198, 35, 0.6);">
                    <i class="icon-trophy3 text-warning" style="font-size: 56px;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Extracurricular Clubs & Societies -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
        <div>
            <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-medal mr-2 text-warning"></i> Extracurricular Clubs & Societies</h5>
            <span class="font-size-xs text-muted">Join official school societies to build leadership, teamwork, and co-curricular credits.</span>
        </div>
        <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
            Attendance recorded weekly on student transcript
        </span>
    </div>

    @php
        $clubsList = [
            [
                'name' => 'Robotics & STEM',
                'icon' => 'icon-atom2',
                'color' => '#4E0D1B',
                'day' => 'Wednesdays, After School',
                'room' => 'STEM & Innovation Lab',
                'advisor' => 'STEM Department Faculty',
                'members' => 'Open Enrollment',
            ],
            [
                'name' => 'Debate & Oratory',
                'icon' => 'icon-bubble-lines4',
                'color' => '#10223D',
                'day' => 'Tuesdays, After School',
                'room' => 'Seminar Hall',
                'advisor' => 'Languages Department Faculty',
                'members' => 'Open Enrollment',
            ],
            [
                'name' => 'Chamber Music',
                'icon' => 'icon-music',
                'color' => '#B68D40',
                'day' => 'Mondays, After School',
                'room' => 'Fine Arts & Music Room',
                'advisor' => 'Performing Arts Faculty',
                'members' => 'Open Enrollment',
            ],
            [
                'name' => 'Chess & Strategy',
                'icon' => 'icon-trophy2',
                'color' => '#10B981',
                'day' => 'Thursdays, After School',
                'room' => 'Student Activity Hall',
                'advisor' => 'Sports & Co-Curricular Coordinator',
                'members' => 'Open Enrollment',
            ],
        ];
    @endphp

    <div class="row mb-4">
        @foreach($clubsList as $c)
            @php
                $isEnrolled = in_array($c['name'], $enrolledClubs);
            @endphp
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="student-card p-4 text-center h-100 d-flex flex-column justify-content-between" style="{{ $isEnrolled ? 'border: 2px solid #D5AF62; background: #FFFDF9;' : '' }}">
                    <div>
                        <div class="mb-2" style="font-size: 36px; color: {{ $c['color'] }};"><i class="{{ $c['icon'] }}"></i></div>
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 16px;">{{ $c['name'] }}</h6>
                        <p class="text-muted font-size-xs mb-1"><i class="icon-clock mr-1"></i> {{ $c['day'] }}</p>
                        <p class="text-muted font-size-xs mb-2"><i class="icon-location4 mr-1"></i> {{ $c['room'] }}</p>
                        <div class="font-size-xs text-muted mb-3" style="background: #FAF6F0; border-radius: 6px; padding: 4px;">
                            {{ $c['advisor'] }} • {{ $c['members'] }}
                        </div>
                    </div>

                    <div>
                        @if($isEnrolled)
                            <div class="mb-2">
                                <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold d-block" style="background: #E8F5E9; color: #2E7D32;">
                                    <i class="icon-checkmark2 mr-1"></i> Enrolled Member
                                </span>
                            </div>
                            <form method="POST" action="{{ route('student.activities.toggle_club', $c['name']) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-xs font-size-xs w-100" onclick="return confirm('Are you sure you want to withdraw from {{ $c['name'] }}?')">
                                    <i class="icon-cross2 mr-1"></i> Leave Club
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('student.activities.toggle_club', $c['name']) }}">
                                @csrf
                                <button type="submit" class="btn btn-navy-student btn-sm font-size-xs font-weight-bold w-100">
                                    <i class="icon-plus2 mr-1"></i> Join Club
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Activities & Upcoming Events Grid -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
        <div>
            <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-calendar52 mr-2 text-warning"></i> Term Calendar & Competitions</h5>
            <span class="font-size-xs text-muted">All enrolled Lumora students eligible to attend and participate.</span>
        </div>
        <span class="font-size-xs text-muted">Term 1, Academic Year 2026/2027</span>
    </div>

    <div class="row mb-4">
        @foreach($activities as $act)
            <div class="col-lg-6 mb-3">
                <div class="student-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <span class="badge badge-light-blue font-weight-bold px-2 py-1 font-size-xs">{{ $act['category'] }}</span>
                            <span class="badge badge-gold-ring px-2 py-1 font-weight-bold font-size-xs"><i class="icon-alarm mr-1"></i> {{ $act['date'] }}</span>
                        </div>
                        <h6 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 16.5px;">{{ $act['title'] }}</h6>
                        <p class="text-muted font-size-sm mb-3 leading-relaxed">{{ $act['desc'] }}</p>
                    </div>
                    <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                        <span class="font-size-xs text-muted"><i class="icon-users4 mr-1"></i> Open to All Grades</span>
                        <button type="button" class="btn btn-sm btn-navy-student font-size-xs px-3 font-weight-bold" onclick="this.innerHTML = '<i class=\'icon-checkmark-circle mr-1\'></i> Reminder Set'; this.classList.remove('btn-navy-student'); this.classList.add('btn-success');">
                            <i class="icon-bell2 mr-1"></i> Add to Calendar
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>
@endsection
