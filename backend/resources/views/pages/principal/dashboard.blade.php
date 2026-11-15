@extends('layouts.master')
@section('page_title', 'Head of School — Principal’s Executive Cockpit')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- =========================================================================
         TOP GREETING & ACADEMIC STATUS (Exact Student Panel 3-Column Layout)
         ========================================================================= -->
    <div class="row align-items-center mb-4">
        <!-- Greeting Left -->
        <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
            <h1 class="student-welcome-title mb-1">
                Head of School Cockpit
            </h1>
            <p class="student-welcome-subtitle mb-0">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Welcome back, Dr. Vance! Institutional leadership & campus governance.
            </p>
        </div>

        <!-- Middle: Academic Standing & Term Info -->
        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0 text-center text-lg-left">
            <div class="student-card d-inline-flex align-items-center justify-content-between px-3 py-2" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div class="mr-3 text-left">
                    <div class="font-weight-bold" style="font-size: 13px; color: #10223D;">Academic Session</div>
                    <div class="font-size-xs text-muted" style="font-weight: 500;">Term 1 • {{ Qs::getCurrentSession() }}</div>
                </div>
                <span class="badge badge-success px-2 py-1 font-weight-bold" style="background: #E8F5E9; color: #2E7D32; font-size: 11px; border-radius: 6px;">
                    <i class="icon-checkmark-circle mr-1"></i> Campus Active
                </span>
            </div>
        </div>

        <!-- Right: Executive Profile Pill Card -->
        <div class="col-lg-4 col-md-6">
            <div class="student-profile-header-card d-flex align-items-center p-2 px-3">
                <img src="{{ asset('assets/images/principal-vance.jpg') }}" alt="Dr. Vance" class="student-header-avatar mr-3" onerror="this.src='{{ asset('global_assets/images/user.png') }}';">
                <div class="student-header-meta text-truncate">
                    <div class="student-header-name font-weight-bold text-white text-truncate">
                        Dr. Arthur Vance • Provost
                    </div>
                    <div class="student-header-teacher text-white-50 font-size-sm">
                        Head of School • Inspired Academy
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Segmented Mobile Tab Navigation Bar (Visible exclusively on Mobile & APK viewports) --}}
    <div class="lumora-mobile-tabs d-md-none mb-3">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview">
            <i class="icon-home4 mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="operations">
            <i class="icon-stats-growth mr-1"></i> Academic
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="approvals">
            <i class="icon-stamp mr-1"></i> Approvals
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="broadcast">
            <i class="icon-megaphone mr-1"></i> Directives
        </button>
    </div>

    <!-- =========================================================================
         QUICK STATS TILES (Exact Student Panel 4-Tile Row)
         ========================================================================= -->
    <div class="row mb-4" data-lumora-tab="overview">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Student Roll Call</div>
                <div class="student-stat-kpi mt-1" style="color: #10B981;">{{ $metrics['student_attendance_rate'] }}%</div>
                <div class="student-stat-sub">{{ $metrics['total_students'] }} Enrolled Scholars</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <a href="{{ route('principal.faculty') }}" class="text-decoration-none">
                <div class="student-card p-3 text-center">
                    <div class="student-stat-label">Faculty On Duty</div>
                    <div class="student-stat-kpi mt-1" style="color: #10223D;">{{ $metrics['teachers_on_duty'] }} / {{ $metrics['total_teachers'] }}</div>
                    <div class="student-stat-sub">{{ $metrics['substitutions_today'] }} Cover Slot(s) Active</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <a href="{{ route('principal.discipline') }}" class="text-decoration-none">
                <div class="student-card p-3 text-center">
                    <div class="student-stat-label">Disciplinary Fines</div>
                    <div class="student-stat-kpi mt-1" style="color: #EF4444;">${{ number_format($metrics['disciplinary_fines']['pending_amount'], 2) }}</div>
                    <div class="student-stat-sub">{{ $metrics['disciplinary_fines']['pending_count'] }} Sanction Fines Queued</div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <a href="{{ route('principal.approvals') }}" class="text-decoration-none">
                <div class="student-card p-3 text-center">
                    <div class="student-stat-label">Pending Authorizations</div>
                    <div class="student-stat-kpi mt-1" style="color: #D97706;">{{ $metrics['pending_actions']['total'] }} Tasks</div>
                    <div class="student-stat-sub">Requires Executive Action</div>
                </div>
            </a>
        </div>
    </div>

    <!-- =========================================================================
         BURGUNDY EXECUTIVE ACTION BANNER (Exact Student Panel Card-Burgundy)
         ========================================================================= -->
    <div class="student-card-burgundy p-4 mb-4 d-flex align-items-center justify-content-between flex-wrap" data-lumora-tab="overview broadcast">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <div class="rounded-circle p-3 mr-3 d-flex align-items-center justify-content-center" style="background: rgba(213, 175, 98, 0.2); border: 2px solid #D5AF62; width: 54px; height: 54px;">
                <i class="icon-quill4 font-size-xl" style="color: #F8E5BA;"></i>
            </div>
            <div>
                <h5 class="font-weight-bold text-white mb-1" style="font-size: 17px;">Head of School Directive & Campus Broadcast Desk</h5>
                <p class="font-size-xs text-white-50 mb-0">Issue sealed policy bulletins, morning homeroom notices, and institutional advisories to teachers, parents, and students.</p>
            </div>
        </div>
        <div>
            <button type="button" class="btn btn-gold-student font-weight-bold font-size-xs px-3 py-2 shadow-sm" data-toggle="modal" data-target="#broadcastCircularModal">
                <i class="icon-plus2 mr-1"></i> Broadcast Official Circular
            </button>
        </div>
    </div>

    <!-- =========================================================================
         MAIN 2-COLUMN ROW: ACADEMIC RADAR & RESULTS RELEASE GATE
         ========================================================================= -->
    <div class="row">
        <!-- Academic Performance Bell Curve -->
        <div class="col-xl-7 mb-4" data-lumora-tab="operations">
            <div class="student-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="student-card-title mb-0 font-weight-bold">
                            <i class="icon-stats-growth mr-2 text-warning"></i> Campus Academic Bell Curve & At-Risk Radar
                        </h5>
                        <span class="font-size-xs text-muted">Continuous Assessment & Exam distributions across all classes</span>
                    </div>
                    <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                        Session {{ Qs::getCurrentSession() }}
                    </span>
                </div>

                @php
                    $dist = $metrics['academic_dist'];
                    $totalD = max(1, $dist['total']);
                    $pctA = round(($dist['honors_a'] / $totalD) * 100);
                    $pctB = round(($dist['proficient_b'] / $totalD) * 100);
                    $pctC = round(($dist['developing_c'] / $totalD) * 100);
                    $pctRisk = max(0, 100 - ($pctA + $pctB + $pctC));
                @endphp

                <!-- Progress Bar Stack -->
                <div class="progress mb-3" style="height: 12px; border-radius: 6px; overflow: hidden; background: #E5E7EB;">
                    <div class="progress-bar" style="width: {{ $pctA }}%; background: #10B981;" title="Honors A"></div>
                    <div class="progress-bar" style="width: {{ $pctB }}%; background: #0EA5E9;" title="Proficient B"></div>
                    <div class="progress-bar" style="width: {{ $pctC }}%; background: #F59E0B;" title="Developing C"></div>
                    <div class="progress-bar" style="width: {{ $pctRisk }}%; background: #EF4444;" title="At-Risk"></div>
                </div>

                <div class="d-flex justify-content-between flex-wrap mb-4" style="gap: 8px;">
                    <span class="font-size-xs text-dark font-weight-bold">
                        <span class="badge badge-pill badge-success mr-1" style="width: 8px; height: 8px; padding: 0;">&nbsp;</span> Honors A (80%+) — {{ $dist['honors_a'] }}
                    </span>
                    <span class="font-size-xs text-dark font-weight-bold">
                        <span class="badge badge-pill badge-info mr-1" style="width: 8px; height: 8px; padding: 0; background: #0EA5E9;">&nbsp;</span> Proficient B (65-79%) — {{ $dist['proficient_b'] }}
                    </span>
                    <span class="font-size-xs text-dark font-weight-bold">
                        <span class="badge badge-pill badge-warning mr-1" style="width: 8px; height: 8px; padding: 0; background: #F59E0B;">&nbsp;</span> Developing C (50-64%) — {{ $dist['developing_c'] }}
                    </span>
                    <span class="font-size-xs text-dark font-weight-bold">
                        <span class="badge badge-pill badge-danger mr-1" style="width: 8px; height: 8px; padding: 0; background: #EF4444;">&nbsp;</span> Below 50% / At-Risk — {{ $dist['at_risk'] }}
                    </span>
                </div>

                <!-- Academic Early Warning Trigger Box -->
                <div class="p-3 rounded d-flex align-items-center justify-content-between flex-wrap" style="background: #FEF2F2; border: 1px solid #FEE2E2; border-radius: 12px; gap: 10px;">
                    <div class="d-flex align-items-center">
                        <i class="icon-warning2 mr-3 text-danger" style="font-size: 22px;"></i>
                        <div>
                            <div class="font-weight-bold text-danger font-size-xs text-uppercase">Academic Early Warning Trigger</div>
                            <div class="font-size-xs text-muted">
                                <strong>{{ $metrics['at_risk_students_count'] }} students</strong> currently have term scores below 50%. Remedial support alerts active.
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('principal.academics') }}" class="btn btn-xs btn-outline-danger font-weight-bold" style="border-radius: 6px;">
                        <i class="icon-eye mr-1"></i> View Diagnostic Radar
                    </a>
                </div>
            </div>
        </div>

        <!-- Term Examination Results Release Gate -->
        <div class="col-xl-5 mb-4" data-lumora-tab="overview operations">
            <div class="student-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="student-card-title mb-0 font-weight-bold">
                            <i class="icon-lock2 mr-2 text-warning"></i> Term Examination Results Gate
                        </h5>
                        <span class="font-size-xs text-muted">Official sign-off controlling student report card visibility</span>
                    </div>
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold {{ ($term_release && $term_release->is_released) ? 'badge-success' : 'badge-gold-ring' }}" style="{{ ($term_release && $term_release->is_released) ? 'background: #E8F5E9; color: #2E7D32;' : '' }}">
                        {{ ($term_release && $term_release->is_released) ? 'Published & Signed Off' : 'Pending Sign-Off' }}
                    </span>
                </div>

                <div class="p-3 rounded mb-3" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 12px;">
                    <div class="font-weight-bold text-dark font-size-sm">
                        {{ $term_release ? $term_release->exam_name : 'Current Term Examination' }}
                    </div>
                    <div class="font-size-xs text-muted mt-1">
                        Status: {{ ($term_release && $term_release->is_released) ? 'Authorized for Student & Parent Portals' : 'Locked for Academic Review' }}
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <span class="font-size-xs text-muted">Toggle visibility across all grade transcripts</span>
                    @if($term_release)
                        <form action="{{ route('principal.academics.toggle_release') }}" method="POST">
                            @csrf
                            <input type="hidden" name="exam_id" value="{{ $term_release->exam_id }}">
                            <input type="hidden" name="term" value="{{ $term_release->term }}">
                            <button type="submit" class="btn btn-navy-student btn-sm font-weight-bold {{ $term_release->is_released ? 'btn-outline-danger' : '' }}" style="border-radius: 8px;">
                                <i class="{{ $term_release->is_released ? 'icon-lock' : 'icon-unlocked' }} mr-1"></i>
                                {{ $term_release->is_released ? 'Lock Results' : 'Authorize & Publish' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================================================
         ROW: CAMPUS DIRECTIVES & PENDING STAFF APPROVALS
         ========================================================================= -->
    <div class="row">
        <!-- Campus Directives -->
        <div class="col-xl-6 mb-4" data-lumora-tab="broadcast">
            <div class="student-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="student-card-title mb-0 font-weight-bold">
                            <i class="icon-megaphone mr-2 text-warning"></i> Campus Directives & Circulars
                        </h5>
                        <span class="font-size-xs text-muted">Official broadcasts across faculty, student, and parent portals</span>
                    </div>
                    <a href="{{ route('principal.communications') }}" class="font-size-xs font-weight-bold text-primary">All Directives ›</a>
                </div>

                @forelse($announcements as $ann)
                    <div class="p-3 mb-2 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 10px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="font-weight-bold text-dark font-size-sm">{{ $ann->title }}</span>
                            <span class="badge px-2 py-0 font-size-xs font-weight-bold" style="background: {{ $ann->priority === 'urgent' ? '#FEE2E2' : '#FEF3C7' }}; color: {{ $ann->priority === 'urgent' ? '#DC2626' : '#B45309' }};">
                                {{ strtoupper($ann->priority) }}
                            </span>
                        </div>
                        <div class="font-size-xs text-muted text-truncate" style="max-width: 450px;">{{ $ann->message }}</div>
                        <div class="font-size-xs text-muted mt-1">
                            <i class="icon-calendar mr-1"></i> {{ $ann->created_at ? $ann->created_at->format('M j, Y') : 'Recent' }} • Audience: {{ ucfirst($ann->audience) }}
                        </div>
                    </div>
                @empty
                    <p class="text-muted font-size-xs mb-0 py-3 text-center">No active campus directives.</p>
                @endforelse
            </div>
        </div>

        <!-- Pending Staff Leave Requests -->
        <div class="col-xl-6 mb-4" data-lumora-tab="overview approvals">
            <div class="student-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="student-card-title mb-0 font-weight-bold">
                            <i class="icon-stamp mr-2 text-warning"></i> Staff Approvals & Leave Requests
                        </h5>
                        <span class="font-size-xs text-muted">Faculty leave applications and cover authorizations</span>
                    </div>
                    <a href="{{ route('principal.approvals') }}" class="font-size-xs font-weight-bold text-primary">Approvals Desk ›</a>
                </div>

                @forelse($leave_requests as $lr)
                    <div class="p-3 mb-2 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 10px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="font-weight-bold text-dark font-size-sm">{{ $lr->teacher->name ?? 'Faculty Member' }}</span>
                            <span class="badge px-2 py-0 font-size-xs font-weight-bold {{ $lr->status === 'approved' ? 'badge-success' : 'badge-gold-ring' }}" style="{{ $lr->status === 'approved' ? 'background: #E8F5E9; color: #2E7D32;' : '' }}">
                                {{ ucfirst($lr->status) }}
                            </span>
                        </div>
                        <div class="font-size-xs text-muted text-truncate" style="max-width: 450px;">{{ $lr->reason }} ({{ $lr->leave_type ?? 'Leave' }})</div>
                        <div class="font-size-xs text-muted mt-1">
                            <i class="icon-calendar mr-1"></i> From {{ $lr->start_date ? date('M j, Y', strtotime($lr->start_date)) : '' }} to {{ $lr->end_date ? date('M j, Y', strtotime($lr->end_date)) : '' }}
                        </div>
                    </div>
                @empty
                    <p class="text-muted font-size-xs mb-0 py-3 text-center">No pending leave requests at this time.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>

<!-- BROADCAST CIRCULAR MODAL -->
<div class="modal fade" id="broadcastCircularModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 18px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-bullhorn mr-2 text-warning"></i> Broadcast Official Circular / Directive
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('principal.announcements.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Circular Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Mid-Term Academic Review Directives" required style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark text-uppercase">Target Portal *</label>
                            <select name="audience" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                                <option value="all">Entire Campus (All Portals)</option>
                                <option value="teachers">Faculty & Staff Only</option>
                                <option value="parents">Parents & Guardians</option>
                                <option value="students">Students Only</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark text-uppercase">Priority Level *</label>
                            <select name="priority" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                                <option value="directive">Official Directive</option>
                                <option value="urgent">Urgent / Emergency</option>
                                <option value="normal">Standard Notice</option>
                                <option value="accolade">Campus Accolade</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Directive Content / Sealed Memo *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Enter executive circular text..." required style="border-radius: 8px; border: 1.5px solid #ECE4D8;"></textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3" style="background: #FAF6F0; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-student font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-paperplane mr-1"></i> Release Circular
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
