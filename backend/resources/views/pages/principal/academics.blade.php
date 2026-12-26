@extends('layouts.master')
@section('page_title', 'Head of School — Academic Oversight & Results Sign-Off')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
                Academic Oversight, Results Release & Honor Roll
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Authorize official term marksheets, monitor departmental syllabus pacing, and award Principal’s Golden Seal distinctions.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <a href="{{ route('principal.academics.promotions') }}" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm mr-2" style="background: #10223D; color: #FFF; border-radius: 8px;">
                <i class="icon-stairs-up mr-1 text-warning"></i> Annual Promotions & Grace Desk
            </a>
            <button type="button" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#awardHonorModal">
                <i class="icon-plus2 mr-1"></i> Award Principal's Distinction
            </button>
        </div>
    </div>

    <!-- Quick Stats Row (Exact Student Portal 4-Tile Row) -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Examination Terms</div>
                <div class="student-stat-kpi text-dark mt-1">{{ count($term_releases) }}</div>
                <div class="student-stat-sub">Active Moderation Gates</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Published Marksheets</div>
                <div class="student-stat-kpi mt-1" style="color: #10B981;">{{ $term_releases->where('is_released', true)->count() }}</div>
                <div class="student-stat-sub">Visible to Students/Parents</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Golden Distinctions</div>
                <div class="student-stat-kpi mt-1" style="color: #B68D40;">{{ count($honors) }}</div>
                <div class="student-stat-sub">Conferred This Term</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Curriculum Pacing</div>
                <div class="student-stat-kpi mt-1" style="color: #10223D;">85%</div>
                <div class="student-stat-sub">On Target • Term 1</div>
            </div>
        </div>
    </div>

    <!-- Teachers' Marks Entry Window Control (Principal Exclusive Authority) -->
    <div class="student-card p-4 mb-4" style="border-left: 5px solid {{ !empty($is_exam_locked) ? '#DC2626' : '#10B981' }} !important;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center">
                <div class="rounded-circle p-3 mr-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background: {{ !empty($is_exam_locked) ? 'rgba(220, 38, 38, 0.1)' : 'rgba(16, 185, 129, 0.1)' }}; color: {{ !empty($is_exam_locked) ? '#DC2626' : '#10B981' }};">
                    <i class="{{ !empty($is_exam_locked) ? 'icon-lock4' : 'icon-unlocked2' }}" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h5 class="student-card-title mb-0 font-weight-bold" style="color: #10223D;">
                            Teachers' Marks Entry Window
                        </h5>
                        @if(!empty($is_exam_locked))
                            <span class="badge badge-danger font-weight-bold px-2 py-1" style="font-size: 11px; border-radius: 6px;">
                                <i class="icon-lock mr-1"></i> WINDOW CLOSED (FROZEN)
                            </span>
                        @else
                            <span class="badge badge-success font-weight-bold px-2 py-1" style="font-size: 11px; border-radius: 6px;">
                                <i class="icon-checkmark-circle mr-1"></i> WINDOW OPEN (SUBMISSIONS ALLOWED)
                            </span>
                        @endif
                    </div>
                    <div class="font-size-xs text-muted mt-1" style="max-width: 650px;">
                        @if(!empty($is_exam_locked))
                            The mark submission window is currently <strong>LOCKED</strong>. Teachers cannot input, edit, or tamper with exam scores. Only the Principal has the authority to open this window.
                        @else
                            The mark submission window is currently <strong>OPEN</strong>. All subject teachers across classes are authorized to enter, alter, and submit marks.
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <form action="{{ route('principal.academics.toggle_marks_window') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 8px; font-size: 12.5px; {{ !empty($is_exam_locked) ? 'background: #10B981; color: #FFFFFF; border: none;' : 'background: #DC2626; color: #FFFFFF; border: none;' }}">
                        <i class="{{ !empty($is_exam_locked) ? 'icon-unlocked' : 'icon-lock' }} mr-1"></i>
                        {{ !empty($is_exam_locked) ? 'Open Marks Entry Window' : 'Close & Freeze Marks Window' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- 1. Examination Results Authorization Gate -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-lock2 mr-2 text-warning"></i> Term Examination Results Publication Gate
                </h5>
                <span class="font-size-xs text-muted">Controlling official report card release across Student & Parent portals</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                Executive Gate
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Examination Title & Term</th>
                        <th class="font-weight-bold text-center">Academic Session</th>
                        <th class="font-weight-bold text-center">Portal Visibility</th>
                        <th class="font-weight-bold">Moderation Remarks</th>
                        <th class="font-weight-bold text-right">Executive Sign-Off</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($term_releases as $rel)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $rel->exam_name }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">{{ $rel->term }}</span>
                            </td>
                            <td class="text-center align-middle font-weight-bold font-size-xs text-dark">
                                {{ $rel->session }}
                            </td>
                            <td class="text-center align-middle">
                                @if($rel->is_released)
                                    <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32; border-radius: 6px;">
                                        <i class="icon-eye mr-1"></i> Published & Visible
                                    </span>
                                @else
                                    <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                                        <i class="icon-eye-blocked mr-1"></i> Held in Moderation
                                    </span>
                                @endif
                            </td>
                            <td class="align-middle font-size-xs text-muted" style="max-width: 320px;">
                                {{ $rel->re_moderation_notes ?: 'All CA marks and final examination scores audited by department heads.' }}
                            </td>
                            <td class="text-right align-middle">
                                <form action="{{ route('principal.academics.toggle_release') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="exam_id" value="{{ $rel->exam_id }}">
                                    <input type="hidden" name="term" value="{{ $rel->term }}">
                                    <button type="submit" class="btn btn-navy-student btn-sm font-weight-bold {{ $rel->is_released ? 'btn-outline-danger' : '' }}" style="font-size: 11px;">
                                        <i class="{{ $rel->is_released ? 'icon-lock' : 'icon-unlocked' }} mr-1"></i>
                                        {{ $rel->is_released ? 'Lock Results' : 'Authorize & Publish' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4 font-size-xs">No examination term gates currently pending.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Principal's Golden Seal Honor Roll -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-medal mr-2 text-warning"></i> Principal's Golden Seal Honor Roll
                </h5>
                <span class="font-size-xs text-muted">Official distinctions awarded for scholastic mastery, leadership, STEM, and sportsmanship</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($honors) }} Distinctions Awarded
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Scholar Name & Class</th>
                        <th class="font-weight-bold">Honor Title</th>
                        <th class="font-weight-bold text-center">Category</th>
                        <th class="font-weight-bold">Official Executive Citation</th>
                        <th class="font-weight-bold text-center">Session</th>
                        <th class="font-weight-bold text-right">Credential</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($honors as $hn)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $hn->student_name }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">{{ $hn->class_name }}</span>
                            </td>
                            <td class="align-middle font-weight-bold text-dark font-size-xs">
                                <i class="icon-star-full2 mr-1 text-warning"></i> {{ $hn->title }}
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">
                                    {{ strtoupper($hn->category) }}
                                </span>
                            </td>
                            <td class="align-middle font-size-xs text-muted" style="max-width: 340px;">
                                "{{ $hn->citation }}"
                            </td>
                            <td class="text-center align-middle font-size-xs text-dark font-weight-bold">
                                {{ $hn->session }}
                            </td>
                            <td class="text-right align-middle">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    <i class="icon-certificate mr-1"></i> Golden Seal Issued
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 font-size-xs">No honors awarded yet this term. Click "+ Award Principal's Distinction" to confer an award.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Department Curriculum Pacing & Coverage -->
    <!-- 3. Curriculum Syllabus Plans & Coverage (Live Database CRUD) -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-books mr-2 text-warning"></i> Department Curriculum Pacing & Syllabus Coverage
                    <i class="icon-books mr-2 text-warning"></i> Curriculum Syllabus Plans & Coverage
                </h5>
                <span class="font-size-xs text-muted">Real-time instructional delivery progress verified against term pacing calendars</span>
                <span class="font-size-xs text-muted">Assign subject syllabi to teachers, monitor unit completion, and record inspection feedback</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                Term 1 Active
            </span>
            <button type="button" class="btn btn-sm font-weight-bold mt-2 mt-md-0" style="background: #10223D; color: #FFFFFF; border-radius: 8px;" data-toggle="modal" data-target="#createSyllabusModal">
                <i class="icon-plus2 mr-1"></i> Create Syllabus Plan
            </button>
        </div>

        <div class="row">
            @forelse($trackers as $tracker)
                @php
                    $statusLabel = $tracker->status === 'completed' ? 'Completed' : ($tracker->status === 'behind_schedule' ? 'Behind Schedule' : 'On Track');
                    $statusStyle = $tracker->status === 'completed'
                        ? 'background: #E8F5E9; color: #2E7D32;'
                        : ($tracker->status === 'behind_schedule' ? 'background: #FEE2E2; color: #B91C1C;' : 'background: #FEF3C7; color: #92400E;');
                @endphp
                <div class="col-md-6 mb-3">
                    <div class="p-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="font-weight-bold text-dark font-size-sm">
                                {{ $tracker->subject ? $tracker->subject->name : 'Subject' }}
                                <span class="text-muted font-weight-normal">&bull; {{ $tracker->myClass ? $tracker->myClass->name : 'Class' }}</span>
                            </span>
                            <span class="badge font-size-xs font-weight-bold" style="{{ $statusStyle }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div class="font-size-xs text-muted mb-2">
                            <i class="icon-user mr-1"></i> {{ $tracker->teacher ? $tracker->teacher->name : 'Unassigned Teacher' }} &bull; {{ $tracker->term }} ({{ $tracker->completed_units }}/{{ $tracker->total_units }} units)
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="progress flex-grow-1 mr-3" style="height: 8px; border-radius: 4px; background: #E5E7EB;">
                                <div class="progress-bar" style="width: {{ $tracker->completion_percent }}%; background: #10223D; border-radius: 4px;"></div>
                            </div>
                            <span class="font-weight-bold font-size-xs text-dark">{{ $tracker->completion_percent }}%</span>
                        </div>
                        @if($tracker->principal_feedback)
                            <div class="font-size-xs text-muted mb-2">Note: {{ $tracker->principal_feedback }}</div>
                        @endif
                        <div class="d-flex align-items-center justify-content-end">
                            <button type="button" class="btn btn-xs btn-outline-dark font-weight-semibold mr-2" data-toggle="modal" data-target="#inspectSyllabusModal{{ $tracker->id }}">
                                Inspect / Edit
                            </button>
                            <form action="{{ route('principal.academics.syllabus.destroy', $tracker->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this syllabus tracker?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-outline-danger font-weight-semibold">Remove</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center text-muted py-4 border rounded" style="background: #FAF6F0; border-color: #ECE4D8 !important;">
                        No syllabus plans created yet. Click "Create Syllabus Plan" to assign subject pacing targets to teachers.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Create Syllabus Plan Modal -->
    <div class="modal fade" id="createSyllabusModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                    <h5 class="modal-title font-weight-bold"><i class="icon-books mr-2 text-warning"></i> Create Curriculum Syllabus Plan</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('principal.academics.syllabus.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-xs text-uppercase">Class</label>
                            <select name="my_class_id" class="form-control" required>
                                <option value="">-- Select Class --</option>
                                @foreach($classes as $cl)
                                    <option value="{{ $cl->id }}">{{ $cl->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-xs text-uppercase">Subject</label>
                            <select name="subject_id" class="form-control" required>
                                <option value="">-- Select Subject --</option>
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }} {{ $sub->my_class ? '(' . $sub->my_class->name . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-xs text-uppercase">Assigned Teacher</label>
                            <select name="teacher_id" class="form-control">
                                <option value="">-- Unassigned --</option>
                                @foreach($teachers as $tch)
                                    <option value="{{ $tch->id }}">{{ $tch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark font-size-xs text-uppercase">Term</label>
                                <input type="text" name="term" class="form-control" value="Term 1" required>
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-weight-bold text-dark font-size-xs text-uppercase">Total Units</label>
                                <input type="number" name="total_units" class="form-control" value="10" min="1" max="200" required>
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-weight-bold text-dark font-size-xs text-uppercase">Done</label>
                                <input type="number" name="completed_units" class="form-control" value="0" min="0" required>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold text-dark font-size-xs text-uppercase">Initial Directive / Notes</label>
                            <textarea name="principal_feedback" class="form-control" rows="2" placeholder="Optional pacing instructions..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer px-4 py-3" style="background: #FAF6F0;">
                        <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn font-weight-bold" style="background: #10223D; color: #FFFFFF;">Save Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach($trackers as $tracker)
        <div class="modal fade" id="inspectSyllabusModal{{ $tracker->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content border-0" style="border-radius: 16px; overflow: hidden;">
                    <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                        <h5 class="modal-title font-weight-bold">Inspect Syllabus Pacing</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <form action="{{ route('principal.academics.syllabus.inspect') }}" method="POST">
                        @csrf
                        <input type="hidden" name="tracker_id" value="{{ $tracker->id }}">
                        <div class="modal-body p-4">
                            <div class="form-group mb-3">
                                <label class="font-weight-bold text-dark font-size-xs text-uppercase">Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="on_track" {{ $tracker->status === 'on_track' ? 'selected' : '' }}>On Track</option>
                                    <option value="behind_schedule" {{ $tracker->status === 'behind_schedule' ? 'selected' : '' }}>Behind Schedule</option>
                                    <option value="completed" {{ $tracker->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group mb-3">
                                    <label class="font-weight-bold text-dark font-size-xs text-uppercase">Total Units</label>
                                    <input type="number" name="total_units" class="form-control" value="{{ $tracker->total_units }}" min="1" max="200">
                                </div>
                                <div class="col-md-6 form-group mb-3">
                                    <label class="font-weight-bold text-dark font-size-xs text-uppercase">Completed Units</label>
                                    <input type="number" name="completed_units" class="form-control" value="{{ $tracker->completed_units }}" min="0">
                                </div>
                            </div>
                            <div class="form-group mb-0">
                                <label class="font-weight-bold text-dark font-size-xs text-uppercase">Principal Inspection Feedback</label>
                                <textarea name="principal_feedback" class="form-control" rows="3">{{ $tracker->principal_feedback }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer px-4 py-3" style="background: #FAF6F0;">
                            <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn font-weight-bold" style="background: #10223D; color: #FFFFFF;">Update Moderation</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

</div>

<!-- MODAL: Award Principal's Golden Distinction -->
<div class="modal fade" id="awardHonorModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 18px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                <h5 class="modal-title font-weight-bold"><i class="icon-medal mr-2 text-warning"></i> Award Principal's Distinction</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('principal.academics.award_honor') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase">Recipient Scholar</label>
                        <select name="student_id" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;" required>
                            <option value="">-- Choose student scholar --</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->student_record && $st->student_record->my_class ? $st->student_record->my_class->name : 'Student' }})</option>
                                <option value="{{ $st->user_id }}">{{ $st->user ? $st->user->name : 'Student' }} ({{ $st->my_class ? $st->my_class->name : 'Student' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase">Honor Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Dean's Scholastic Laureate in Advanced Mathematics" style="border-radius: 8px; border: 1.5px solid #ECE4D8;" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase">Category</label>
                        <select name="category" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;" required>
                            <option value="academic">Academic Excellence</option>
                            <option value="stem">STEM & Technical Innovation</option>
                            <option value="leadership">Leadership & Citizenship</option>
                            <option value="arts">Creative & Performing Arts</option>
                            <option value="sports">Athletic Sportsmanship</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase">Executive Citation</label>
                        <textarea name="citation" class="form-control" rows="3" placeholder="Official remarks inscribed on the digital seal credential..." style="border-radius: 8px; border: 1.5px solid #ECE4D8;" required></textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3" style="background: #FAF6F0; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold px-3" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-student font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-stamp mr-1"></i> Inscribe Golden Seal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
