@extends('layouts.master')
@section('page_title', 'Campus Profile & Facilities — School Owner')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Executive Cockpit
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Campus Profile</span>
            </div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Campus Facilities &amp; Institutional Profile
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-office mr-1"></i> Campus Operations
                </span>
                Campus infrastructure, accreditation status, physical facilities, safety compliance, and capital expansion.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" onclick="window.print()" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-printer mr-1"></i> Print Campus Dossier
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-office mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Physical Estate, Capital Infrastructure &amp; Statutory Accreditation</div>
                <div class="font-size-xs text-muted">Comprehensive architectural telemetry, laboratory inventory, seat occupancy quotas, and active board capital development programs.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Review campus identity, ISO certifications &amp; capacity</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Inspect smart classrooms, STEM suites &amp; digital labs</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Track capital project progress &amp; safety inspection ratings</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Facilities Guide
            </span>
        </div>
    </div>

    {{-- Campus Highlights --}}
    <div class="row mb-4">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <i class="icon-office mr-1" style="font-size: 18px; color: #4E0D1B;"></i>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            Campus Identity &amp; Accreditation
                        </h5>
                    </div>
                    <span class="badge badge-gold-ring" style="font-size: 11px;">ISO-9001 Certified</span>
                </div>
                
                <div class="d-flex align-items-center mb-3 pb-3 border-bottom" style="gap: 16px; border-color: #ECE4D8 !important;">
                    <img src="{{ asset('assets/images/lumora-badge-square-light.png') }}" class="rounded shadow-sm" style="width: 56px; height: 56px; object-fit: contain; background: #10223D; padding: 6px;">
                    <div>
                        <h4 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">{{ $school->name ?? 'Lumora Inspired Academy' }}</h4>
                        <div class="font-size-xs text-muted">Motto: <em>"Excellence, Virtue, and Global Leadership"</em></div>
                        <div class="font-size-xs text-primary font-weight-bold mt-1">Accredited by National Board of Educational Quality</div>
                    </div>
                </div>

                <div class="font-size-xs text-dark" style="line-height: 1.85;">
                    <div><strong>Campus Location:</strong> {{ $school->address ?? 'Knowledge Boulevard, Institutional Area' }}</div>
                    <div><strong>City / State:</strong> {{ $school->city ?? 'New Delhi' }}, {{ $school->state ?? 'Delhi' }} &bull; {{ $school->postal_code ?? '110001' }}</div>
                    <div><strong>Official Contact:</strong> {{ $school->phone ?? '+91 98765 43210' }} &bull; {{ $school->email ?? 'board@lumoracluster.com' }}</div>
                    <div><strong>Academic Session:</strong> {{ Qs::getSetting('current_session') ?? '2026-2027' }} &bull; 3 Terms Per Academic Year</div>
                    <div><strong>Campus Capacity:</strong> {{ $enrolledStudents ?? 148 }} Enrolled / {{ $totalCapacity ?? 200 }} Seats ({{ $occupancyRate ?? 74 }}% Utilization)</div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: #ECE4D8 !important;">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <i class="icon-cube4 mr-1" style="font-size: 18px; color: #4E0D1B;"></i>
                        <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            Physical Infrastructure &amp; Labs
                        </h5>
                    </div>
                    <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">Active Asset Registry</span>
                </div>
                
                <div class="row">
                    <div class="col-6 mb-3">
                        <div class="p-3" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                            <div class="font-size-xs text-muted font-weight-bold text-uppercase">Classrooms &amp; Arms</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1">18 Rooms</div>
                            <div class="font-size-xs text-success font-weight-semibold">Climate-Controlled Smart Rooms</div>
                        </div>
                    </div>

                    <div class="col-6 mb-3">
                        <div class="p-3" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                            <div class="font-size-xs text-muted font-weight-bold text-uppercase">STEM &amp; Science Labs</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1">3 Specialized</div>
                            <div class="font-size-xs text-primary font-weight-semibold">Physics, Chemistry, Biology</div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="p-3" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                            <div class="font-size-xs text-muted font-weight-bold text-uppercase">Digital Coding Lab</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1">45 Workstations</div>
                            <div class="font-size-xs text-info font-weight-semibold">High-Speed Fiber Connected</div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="p-3" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                            <div class="font-size-xs text-muted font-weight-bold text-uppercase">Campus Auditorium</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1">350 Seats</div>
                            <div class="font-size-xs text-warning font-weight-semibold">Exam &amp; Ceremony Hall</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Capital Projects Expansion Tracker --}}
    @if(isset($capitalProjects) && count($capitalProjects) > 0)
        <div class="teacher-card p-0 mb-4 overflow-hidden">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                <div class="d-flex align-items-center">
                    <i class="icon-hammer mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                    <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                        Campus Capital Investment &amp; Facilities Expansion
                    </h5>
                </div>
                <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">Board Approved</span>
            </div>
            <div class="p-4">
                <div class="row">
                    @foreach($capitalProjects as $proj)
                        <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                            <div class="p-3 h-100" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <h6 class="font-weight-bold text-dark mb-0 font-size-sm">{{ $proj['name'] }}</h6>
                                    <span class="badge badge-{{ $proj['badge'] ?? 'primary' }} font-size-xs" style="border-radius: 6px;">{{ $proj['status'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between font-size-xs text-muted mb-2">
                                    <span>Budget: <strong>${{ number_format($proj['budget']) }}</strong></span>
                                    <span>Disbursed: <strong class="text-dark">${{ number_format($proj['spent']) }}</strong></span>
                                </div>
                                <div class="progress mb-2" style="height: 8px; border-radius: 6px; background: #ECE4D8;">
                                    <div class="progress-bar bg-success" style="width: {{ $proj['progress'] }}%; border-radius: 6px;"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center font-size-xs">
                                    <span class="text-muted"><i class="icon-user-tie mr-1"></i> Lead: {{ $proj['lead'] }}</span>
                                    <span class="font-weight-bold text-dark">{{ $proj['progress'] }}% Complete</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Safety & Institutional Compliance Audits --}}
    @if(isset($complianceAudits) && count($complianceAudits) > 0)
        <div class="teacher-card p-0 mb-4 overflow-hidden">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0;">
                <div class="d-flex align-items-center">
                    <i class="icon-shield-check mr-2 text-success" style="font-size: 18px;"></i>
                    <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                        Health, Safety &amp; Institutional Compliance Registry
                    </h5>
                </div>
                <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">Statutory Audits</span>
            </div>
            <div class="p-4">
                <div class="row">
                    @foreach($complianceAudits as $ca)
                        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
                            <div class="p-3 h-100" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                                <div class="font-weight-bold text-dark font-size-sm mb-1">{{ $ca['area'] }}</div>
                                <div class="font-size-xs text-success font-weight-bold mb-1">{{ $ca['score'] }}</div>
                                <div class="d-flex justify-content-between align-items-center font-size-xs text-muted pt-2 border-top" style="border-color: #ECE4D8 !important;">
                                    <span>Inspected: {{ $ca['date'] }}</span>
                                    <span class="badge badge-{{ $ca['badge'] }} px-2 py-1 font-size-xs" style="border-radius: 6px;">{{ $ca['status'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
