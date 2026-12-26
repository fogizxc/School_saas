@extends('layouts.master')
@section('page_title', 'Teacher Portal — Lesson Planner & Curriculum')

@section('content')
<div class="teacher-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Curriculum Syllabus & Lesson Planner</h2>
            <p class="text-muted mb-0 font-size-sm">Structure instructional weekly units, pedagogical goals, and track pacing synchronized with the Principal's Academics Cockpit.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#addLessonPlanModal">
                <i class="icon-plus2 mr-1"></i> Add Weekly Lesson Plan
            </button>
        </div>
    </div>

    <!-- 1. Executive Curriculum Moderation & Principal Pacing Oversight -->
    @if(isset($syllabusTrackers) && count($syllabusTrackers) > 0)
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: #FFFFFF; border: 1.5px solid rgba(78, 13, 27, 0.15);">
            <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-graduation2 font-size-base"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-0" style="color: #4E0D1B;">Curriculum Pacing Inspection & Principal's Sign-Off</h6>
                        <span class="text-muted font-size-xs">Moderated by {{ Qs::getSetting('principal_name') ?: 'Head of School' }} (Principal) • Syllabus Benchmarks</span>
                    </div>
                </div>
                <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">
                    {{ count($syllabusTrackers) }} Subjects Monitored
                </span>
            </div>

            <div class="card-body p-4">
                <div class="row">
                    @foreach($syllabusTrackers as $tracker)
                        <div class="col-lg-6 mb-3">
                            <div class="p-3 rounded h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 12px;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div>
                                        <span class="badge badge-light border font-weight-bold text-dark font-size-xs">
                                            {{ $tracker->myClass->name ?? 'Grade Cohort' }}
                                        </span>
                                        <h6 class="font-weight-bold text-dark mb-0 mt-1" style="font-size: 15px;">
                                            {{ $tracker->subject->name ?? 'General Science' }}
                                        </h6>
                                    </div>

                                    <div>
                                        @if($tracker->status === 'on_track')
                                            <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                                <i class="icon-checkmark2 mr-1"></i> On Track
                                            </span>
                                        @elseif($tracker->status === 'behind_schedule')
                                            <span class="badge badge-danger px-2 py-1 font-size-xs font-weight-bold" style="background: #FEE2E2; color: #991B1B;">
                                                <i class="icon-alert mr-1"></i> Behind Schedule
                                            </span>
                                        @else
                                            <span class="badge badge-info px-2 py-1 font-size-xs font-weight-bold">
                                                <i class="icon-checkmark-circle mr-1"></i> Completed
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Progress Gauge --}}
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between font-size-xs mb-1">
                                        <span class="font-weight-bold text-muted">Curriculum Covered:</span>
                                        <span class="font-weight-bold text-dark">{{ $tracker->completed_units }} of {{ $tracker->total_units }} Units ({{ $tracker->completion_percent }}%)</span>
                                    </div>
                                    <div class="progress" style="height: 8px; border-radius: 6px; background: #ECE4D8;">
                                        <div class="progress-bar {{ $tracker->completion_percent < 50 ? 'bg-danger' : 'bg-success' }}" style="width: {{ $tracker->completion_percent }}%; border-radius: 6px;"></div>
                                    </div>
                                </div>

                                {{-- Principal's Direct Instruction / Feedback --}}
                                @if($tracker->principal_feedback)
                                    <div class="p-2 px-3 rounded mb-2 font-size-xs" style="background: #FFFFFF; border-left: 3px solid #D5AF62;">
                                        <strong style="color: #4E0D1B;"><i class="icon-quill4 mr-1"></i> Principal's Pacing Note:</strong>
                                        <span class="text-muted italic">"{{ $tracker->principal_feedback }}"</span>
                                    </div>
                                @endif

                                {{-- Teacher Action: Update Completed Units --}}
                                <form method="POST" action="{{ route('teacher.planner.progress') }}" class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                                    @csrf
                                    <input type="hidden" name="tracker_id" value="{{ $tracker->id }}">
                                    <div class="d-flex align-items-center">
                                        <label class="font-size-xs text-muted mb-0 mr-2 font-weight-bold">Units Completed:</label>
                                        <input type="number" name="completed_units" value="{{ $tracker->completed_units }}" min="0" max="{{ $tracker->total_units }}" class="form-control form-control-sm text-center" style="width: 60px; border-radius: 6px; height: 28px;">
                                    </div>
                                    <button type="submit" class="btn btn-xs btn-outline-dark font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                        <i class="icon-sync mr-1"></i> Save Progress
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- 2. Lesson Plans Timeline & Matrix -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="font-weight-bold text-dark mb-0"><i class="icon-calendar mr-2 text-warning"></i> Weekly Pedagogical Units & Lesson Plans</h5>
        <span class="badge badge-light border text-muted font-size-xs">{{ count($plans) }} Active Modules</span>
    </div>

    <div class="row">
        @foreach($plans as $p)
            <div class="col-lg-12 mb-4">
                <div class="teacher-card p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3 flex-wrap">
                        <div>
                            <span class="badge badge-light-blue font-weight-bold px-2 py-1 font-size-xs mb-1">{{ $p['week'] }} • {{ $p['subject'] }}</span>
                            <h5 class="font-weight-bold text-dark mb-0" style="font-size: 17px;">{{ $p['unit'] }}</h5>
                        </div>
                        <div class="mt-2 mt-sm-0">
                            @if($p['status'] == 'Completed')
                                <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    <i class="icon-checkmark2 mr-1"></i> Completed
                                </span>
                            @elseif($p['status'] == 'In Progress')
                                <span class="badge badge-warning px-3 py-1 font-size-xs font-weight-bold" style="background: #FEF3C7; color: #92400E;">
                                    <i class="icon-spinner4 spinner mr-1"></i> In Progress
                                </span>
                            @else
                                <span class="badge badge-light px-3 py-1 font-size-xs text-muted" style="border: 1px solid #CBD5E1;">
                                    <i class="icon-calendar mr-1"></i> Planned
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="p-3 rounded h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                <div class="font-weight-bold font-size-xs text-dark mb-1"><i class="icon-target mr-1 text-primary"></i> Learning Objectives:</div>
                                <p class="font-size-xs text-muted mb-0 leading-relaxed">{{ $p['objectives'] }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                <div class="font-weight-bold font-size-xs text-dark mb-1"><i class="icon-lab mr-1 text-warning"></i> Classroom & Lab Activities:</div>
                                <p class="font-size-xs text-muted mb-0 leading-relaxed">{{ $p['activities'] }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-2 px-3 rounded d-flex align-items-center justify-content-between font-size-xs text-muted" style="background: #FFFFFF; border: 1px dashed #D5AF62;">
                        <div>
                            <strong class="text-dark"><i class="icon-cube mr-1"></i> Teaching Aids & Apparatus:</strong> {{ $p['materials'] }}
                        </div>
                        <span class="badge badge-light border text-muted">Archived for Term Inspection</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

<!-- Modal: Add Lesson Plan -->
<div class="modal fade" id="addLessonPlanModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: #14243A; border-bottom: 2px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-calendar52 mr-2 text-warning"></i> Add New Weekly Lesson Plan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('teacher.planner.add') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Academic Week *</label>
                            <input type="text" name="week" class="form-control" placeholder="e.g., Week 9 (Nov 09 - Nov 13)" required style="border-radius: 8px;">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Subject *</label>
                            <select name="subject" class="form-control" required style="border-radius: 8px;">
                                <option value="General Science">General Science</option>
                                <option value="English Language">English Language</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="Social Studies">Social Studies</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Unit Title & Topic *</label>
                        <input type="text" name="unit" class="form-control" placeholder="e.g., Unit 6: Chemical Reactions & Conservation of Mass" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Key Learning Objectives *</label>
                        <textarea name="objectives" class="form-control" rows="3" placeholder="Define what students should understand and be able to demonstrate..." required style="border-radius: 8px;"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Classroom Activities & Experiments</label>
                            <input type="text" name="activities" class="form-control" placeholder="e.g., Baking soda and vinegar mass demonstration" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-6 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Materials & Equipment</label>
                            <input type="text" name="materials" class="form-control" placeholder="e.g., Electronic balance, Erlenmeyer flasks, balloons" style="border-radius: 8px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3" style="background: #FFFFFF; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4">
                        <i class="icon-plus2 mr-1"></i> Save to Curriculum Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
