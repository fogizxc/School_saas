@extends('layouts.master')
@section('page_title', 'Head of School — Annual Class Promotions & Grace Override Desk')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #FFEBEE; border-color: #EF5350; color: #B71C1C; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> Alert!</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <div class="d-flex align-items-center">
                <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mr-2">Academic Sovereignty</span>
                <span class="badge badge-light text-muted font-size-xs">Session: {{ $session }} ➔ {{ $preview['next_session'] }}</span>
            </div>
            <h2 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
                Annual Class Promotions & Academic Grace Cockpit
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Automated end-of-year class progression, compartment re-tests, and Head of School discretionary grace overrides.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('principal.academics.moderation_radar') }}" class="btn btn-outline-primary font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 8px;">
                <i class="icon-pulse2 mr-1"></i> Bell Curve Radar
            </a>
            <button type="button" class="btn btn-outline-info font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 8px;" data-toggle="modal" data-target="#balanceSectionsModal">
                <i class="icon-equalizer mr-1"></i> Auto-Balance Sections
            </button>
            <form action="{{ route('principal.academics.promotions.execute') }}" method="POST" onsubmit="return confirm('Are you sure you want to execute system-wide promotions? All passing scholars will advance to the next class and Nursery will be emptied for new intake.');">
                @csrf
                @if($preview['exam'])
                    <input type="hidden" name="exam_id" value="{{ $preview['exam']->id }}">
                @endif
                <button type="submit" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" style="background: #10223D; color: #FFF; border-radius: 8px;">
                    <i class="icon-stairs-up mr-1 text-warning"></i> Execute System-Wide Promotion
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Stats 4-Card Row -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center" style="background: #FFF; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Candidates Evaluated</div>
                <div class="mt-1 font-weight-bold text-dark" style="font-size: 26px;">{{ $preview['total_evaluated'] }}</div>
                <div class="font-size-xs text-muted">Pass Threshold: {{ $preview['pass_percentage'] }}%</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center" style="background: #FFF; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Passed & Promoted</div>
                <div class="mt-1 font-weight-bold" style="font-size: 26px; color: #10B981;">{{ $preview['promoted_count'] }}</div>
                <div class="font-size-xs" style="color: #059669;">Advance to Next Class</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center" style="background: #FFF; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Retained / Failed</div>
                <div class="mt-1 font-weight-bold" style="font-size: 26px; color: #EF4444;">{{ $preview['retained_count'] }}</div>
                <div class="font-size-xs text-danger">{{ $preview['compartment_count'] }} Compartment Eligible</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center" style="background: #FFF; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Nursery Vacancies</div>
                <div class="mt-1 font-weight-bold" style="font-size: 26px; color: #D97706;">{{ $preview['nursery_vacancies'] }}</div>
                <div class="font-size-xs text-warning">Reserved for Account Manager Intake</div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs nav-tabs-highlight mb-4" style="border-bottom: 2px solid #E2E8F0;">
        <li class="nav-item">
            <a href="#tab-preview" class="nav-link active font-weight-bold" data-toggle="tab">
                <i class="icon-list3 mr-2"></i> Promotion Roster Preview ({{ $preview['promoted_count'] }})
            </a>
        </li>
        <li class="nav-item">
            <a href="#tab-grace" class="nav-link font-weight-bold text-danger" data-toggle="tab">
                <i class="icon-shield-notice mr-2"></i> Grace Promotion & Review Desk ({{ $preview['retained_count'] }})
            </a>
        </li>
        <li class="nav-item">
            <a href="#tab-pipeline" class="nav-link font-weight-bold" data-toggle="tab">
                <i class="icon-tree6 mr-2"></i> Class Progression Pipeline Map
            </a>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: PROMOTION ROSTER PREVIEW -->
        <div class="tab-pane fade show active" id="tab-preview">
            <div class="card p-3" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0">Scholars Cleared for Immediate Promotion</h5>
                        <span class="text-muted font-size-xs">Scored above {{ $preview['pass_percentage'] }}% across all enrolled subjects</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr style="background: #F8FAFC;">
                                <th>#</th>
                                <th>Scholar Name & ADM</th>
                                <th>Current Class</th>
                                <th>Target Next Class</th>
                                <th class="text-center">Average Score</th>
                                <th class="text-center">System Status</th>
                                <th class="text-right">Credential Dossier</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($preview['promoted'] as $p)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $p['name'] }}</div>
                                        <div class="font-size-xs text-muted">{{ $p['adm_no'] }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light font-weight-semibold">{{ $p['current_class_name'] }} (Sec {{ $p['current_section'] }})</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-success px-2 py-1 font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                            <i class="icon-arrow-right7 mr-1"></i> {{ $p['target_class_name'] }}
                                        </span>
                                    </td>
                                    <td class="text-center font-weight-bold text-dark">
                                        {{ $p['average'] }}%
                                    </td>
                                    <td class="text-center">
                                        @if($p['current_status'] === 'grace_promoted')
                                            <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold">
                                                <i class="icon-star-full2 mr-1"></i> Principal Grace
                                            </span>
                                        @else
                                            <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #DCFCE7; color: #15803D;">
                                                <i class="icon-checkmark2 mr-1"></i> Eligible (Passed)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('principal.certificates.promotion', $p['student_record_id']) }}" class="btn btn-xs btn-outline-warning font-weight-bold mr-1">
                                            <i class="icon-certificate mr-1"></i> Certificate
                                        </a>
                                        <a href="{{ route('principal.transcripts.student', $p['student_record_id']) }}" class="btn btn-xs btn-outline-primary font-weight-bold">
                                            <i class="icon-file-text2 mr-1"></i> Transcript
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No scholars cleared for promotion preview yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: GRACE PROMOTION & REVIEW DESK -->
        <div class="tab-pane fade" id="tab-grace">
            <div class="card p-3" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="font-weight-bold text-danger mb-0">Scholars Retained (Failed 1+ Subjects)</h5>
                        <span class="text-muted font-size-xs">Review individual subject shortfalls and grant discretionary Principal Grace Promotion</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr style="background: #FEF2F2;">
                                <th>#</th>
                                <th>Scholar</th>
                                <th>Current Class</th>
                                <th>Deficit Subjects (Shortfall)</th>
                                <th class="text-center">Class Average</th>
                                <th class="text-right">Principal Discretion</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($preview['retained'] as $r)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $r['name'] }}</div>
                                        <div class="font-size-xs text-muted">{{ $r['adm_no'] }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light font-weight-semibold">{{ $r['current_class_name'] }}</span>
                                    </td>
                                    <td>
                                        @foreach($r['failed_subjects'] as $fs)
                                            <span class="badge badge-danger mr-1 mb-1 font-size-xs">
                                                {{ $fs['subject_name'] }}: {{ $fs['score'] }}% (-{{ $fs['shortfall'] }})
                                            </span>
                                        @endforeach
                                    </td>
                                    <td class="text-center font-weight-bold text-dark">
                                        {{ $r['average'] }}%
                                    </td>
                                    <td class="text-right">
                                        <!-- Grace Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-warning font-weight-bold" data-toggle="modal" data-target="#graceModal-{{ $r['student_record_id'] }}">
                                            <i class="icon-star-full2 mr-1"></i> Grant Grace
                                        </button>

                                        <!-- Compartment Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-info font-weight-bold ml-1" data-toggle="modal" data-target="#compModal-{{ $r['student_record_id'] }}">
                                            <i class="icon-reload-alt mr-1"></i> Re-Exam
                                        </button>

                                        <!-- Grade Re-Exam Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-success font-weight-bold ml-1" data-toggle="modal" data-target="#evalReExamModal-{{ $r['student_record_id'] }}">
                                            <i class="icon-checkmark-circle mr-1"></i> Grade Re-Exam
                                        </button>
                                    </td>
                                </tr>

                                <!-- Grace Promotion Modal -->
                                <div class="modal fade" id="graceModal-{{ $r['student_record_id'] }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header bg-navy text-white" style="background: #10223D; color: #FFF;">
                                                <h5 class="modal-title font-weight-bold"><i class="icon-award mr-2 text-warning"></i> Grant Executive Grace Promotion</h5>
                                                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                            </div>
                                            <form action="{{ route('principal.academics.promotions.grace') }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <input type="hidden" name="student_record_id" value="{{ $r['student_record_id'] }}">
                                                    <p class="font-size-sm text-muted">
                                                        You are overriding the academic retention for <strong>{{ $r['name'] }}</strong> ({{ $r['current_class_name'] }}).
                                                        The scholar will be promoted to <strong>{{ $r['target_class_name'] }}</strong> for the next academic session.
                                                    </p>
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold">Mandatory Executive Justification <span class="text-danger">*</span></label>
                                                        <textarea name="reason" class="form-control" rows="3" required placeholder="e.g. Granted borderline 2-mark concession due to 96% attendance and medical leave dispensation."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-warning font-weight-bold">Confirm Grace Promotion</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Compartment Modal -->
                                <div class="modal fade" id="compModal-{{ $r['student_record_id'] }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title font-weight-bold"><i class="icon-reload-alt mr-2"></i> Register for Supplementary Re-Exam</h5>
                                                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                            </div>
                                            <form action="{{ route('principal.academics.promotions.compartment') }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <input type="hidden" name="student_record_id" value="{{ $r['student_record_id'] }}">
                                                    <p class="font-size-sm text-muted">
                                                        Designate <strong>{{ $r['name'] }}</strong> as a Compartment Candidate for supplementary re-testing.
                                                    </p>
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold">Examination & Guidance Notes <span class="text-danger">*</span></label>
                                                        <textarea name="notes" class="form-control" rows="3" required placeholder="e.g. Candidate eligible for Mathematics & Science summer supplementary exam."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-info font-weight-bold">Save Compartment Status</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Evaluate Compartment Re-Exam Modal -->
                                <div class="modal fade" id="evalReExamModal-{{ $r['student_record_id'] }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title font-weight-bold"><i class="icon-checkmark-circle mr-2"></i> Evaluate Supplementary Re-Exam Result</h5>
                                                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                            </div>
                                            <form action="{{ route('principal.academics.promotions.re_exam') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="student_record_id" value="{{ $r['student_record_id'] }}">
                                                <div class="modal-body p-4">
                                                    <p class="font-size-sm text-muted mb-3">
                                                        Enter the re-examination percentage score achieved by <strong>{{ $r['name'] }}</strong>. If &ge; 33%, candidate is automatically upgraded to promoted standing!
                                                    </p>
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold">Re-Exam Score Percentage (%) <span class="text-danger">*</span></label>
                                                        <input type="number" name="score" step="0.1" min="0" max="100" class="form-control" required placeholder="e.g. 54.5">
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success font-weight-bold">Confirm & Resolve Standing</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No retained scholars currently in review. All scholars have passed!</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: CLASS PROGRESSION PIPELINE MAP -->
        <div class="tab-pane fade" id="tab-pipeline">
            <div class="card p-3" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0">Class Progression Pipeline Map</h5>
                        <span class="text-muted font-size-xs">Define the sequence of progression from Nursery to Senior Secondary Graduation</span>
                    </div>
                </div>

                <form action="{{ route('principal.academics.promotions.pipeline') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr style="background: #F8FAFC;">
                                    <th style="width: 80px;">Seq #</th>
                                    <th>Class Name</th>
                                    <th>Next Target Class</th>
                                    <th>Status / Cadre</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($classes as $c)
                                    <tr>
                                        <td>
                                            <input type="number" name="pipeline[{{ $c->id }}][order]" value="{{ $c->pipeline_order ?: $loop->iteration }}" class="form-control form-control-sm text-center" style="max-width: 70px;">
                                        </td>
                                        <td class="font-weight-bold text-dark align-middle">
                                            {{ $c->name }}
                                        </td>
                                        <td>
                                            <select name="pipeline[{{ $c->id }}][next_class_id]" class="form-control form-control-sm">
                                                <option value="">-- Graduating Class (Alumni) --</option>
                                                @foreach($classes as $nc)
                                                    @if($nc->id !== $c->id)
                                                        <option value="{{ $nc->id }}" {{ $c->next_class_id == $nc->id ? 'selected' : '' }}>
                                                            Promote into: {{ $nc->name }}
                                                        </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="align-middle">
                                            @if($loop->first)
                                                <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold">
                                                    Entry Level (Nursery Intake)
                                                </span>
                                            @elseif($loop->last || !$c->next_class_id)
                                                <span class="badge badge-info px-2 py-1 font-size-xs font-weight-bold">
                                                    Graduating (Alumni Outflow)
                                                </span>
                                            @else
                                                <span class="badge badge-light px-2 py-1 font-size-xs font-weight-semibold">
                                                    Sequential Stage
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-right mt-3">
                        <button type="submit" class="btn btn-navy-student font-weight-bold px-3 py-2" style="background: #10223D; color: #FFF; border-radius: 8px;">
                            <i class="icon-floppy-disk mr-1"></i> Save Pipeline Sequence
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Smart Section Auto-Balancing -->
    <div class="modal fade" id="balanceSectionsModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title font-weight-bold"><i class="icon-equalizer mr-2 text-warning"></i> Smart Section Auto-Balancing</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <form action="{{ route('principal.academics.sections.balance') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="font-size-sm text-muted mb-3">
                            Distribute scholars evenly across class sections using academic snake-draft parity or 50/50 gender balance.
                        </p>
                        <div class="form-group">
                            <label class="font-weight-semibold">Select Class to Balance <span class="text-danger">*</span></label>
                            <select name="my_class_id" class="form-control" required>
                                @foreach($classes as $cl)
                                    <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->sections->count() }} Sections)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">Balancing Strategy <span class="text-danger">*</span></label>
                            <select name="strategy" class="form-control" required>
                                <option value="academic_snake">Academic Snake Draft (Equitable GPA Distribution)</option>
                                <option value="gender">Gender Parity (50/50 Male & Female Balance)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">Max Section Capacity</label>
                            <input type="number" name="max_capacity" class="form-control" value="35" min="10" max="60">
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-light font-weight-semibold" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary font-weight-bold">Execute Section Balancing</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
