@extends('layouts.master')
@section('page_title', 'Principal Cockpit — Bell Curve Radar & Grade Inflation Sentinel')

@section('content')
<div class="row mb-4">
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: linear-gradient(135deg, #10223D 0%, #1A365D 100%); color: #fff; border-radius: 12px;">
            <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Evaluation Session</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-white">{{ $session }}</div>
            <div class="font-size-xs text-white-50 mt-1">Exams: {{ $exams->count() }} Registered</div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Subjects Monitored</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-primary">{{ count($radar['subjects']) }}</div>
            <div class="font-size-xs text-muted mt-1">Cross-Class Curricular Units</div>
        </div>
    </div>
    <div class="col-md-3 col-6 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Grade Inflation Warnings</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-warning">{{ $radar['inflation_count'] }}</div>
            <div class="font-size-xs text-warning font-weight-semibold">&ge; 70% Distinctions Anomaly</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E2E8F0; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Critical Deficit Outliers</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-danger">{{ $radar['deficit_count'] }}</div>
            <div class="font-size-xs text-danger font-weight-semibold">&ge; 40% Failure Spikes</div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #E2E8F0;">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap" style="padding: 18px 24px; gap: 12px;">
        <div>
            <h5 class="mb-0 font-weight-bold text-dark">
                <i class="icon-pulse2 mr-1 text-primary"></i> Academic Bell Curve Radar & Subject Performance Spectrum
            </h5>
            <span class="font-size-xs text-muted">Real-time detection of uncalibrated grading, faculty grade inflation, and abnormal failure clusters</span>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <form method="GET" action="{{ route('principal.academics.moderation_radar') }}" class="form-inline">
                <select name="exam_id" class="form-control form-control-sm select font-weight-semibold" onchange="this.form.submit()">
                    <option value="">-- Active / Latest Exam --</option>
                    @foreach($exams as $ex)
                        <option value="{{ $ex->id }}" {{ $examId == $ex->id ? 'selected' : '' }}>{{ $ex->name }} ({{ $ex->year }})</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="font-weight-bold font-size-xs text-uppercase">Subject & Class</th>
                    <th class="font-weight-bold font-size-xs text-uppercase">Faculty Instructor</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-center">Candidates</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-center">Mean Score</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-center">Distinction %</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-center">Failure %</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-center">Audit Status</th>
                    <th class="font-weight-bold font-size-xs text-uppercase text-right">Moderation Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($radar['subjects'] as $sub)
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $sub['subject_name'] }}</div>
                            <span class="badge badge-light border text-muted font-size-xs">{{ $sub['class_name'] }}</span>
                        </td>
                        <td>
                            <span class="font-weight-semibold text-secondary">{{ $sub['teacher_name'] }}</span>
                        </td>
                        <td class="text-center font-weight-bold">{{ $sub['total_candidates'] }}</td>
                        <td class="text-center font-weight-bold text-primary">{{ $sub['average_score'] }}%</td>
                        <td class="text-center">
                            <span class="badge {{ $sub['distinction_rate'] >= 70 ? 'badge-warning' : 'badge-light border' }} font-size-xs font-weight-bold">
                                {{ $sub['distinction_rate'] }}%
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $sub['failure_rate'] >= 40 ? 'badge-danger' : 'badge-light border' }} font-size-xs font-weight-bold">
                                {{ $sub['failure_rate'] }}%
                            </span>
                        </td>
                        <td class="text-center">
                            @if($sub['status'] === 'grade_inflation')
                                <span class="badge badge-warning font-size-xs px-2 py-1 font-weight-bold">
                                    <i class="icon-warning22 mr-1"></i> Grade Inflation
                                </span>
                            @elseif($sub['status'] === 'high_failure')
                                <span class="badge badge-danger font-size-xs px-2 py-1 font-weight-bold">
                                    <i class="icon-alert mr-1"></i> Critical Deficit
                                </span>
                            @else
                                <span class="badge badge-success font-size-xs px-2 py-1 font-weight-bold">
                                    <i class="icon-checkmark-circle mr-1"></i> Normal Curve
                                </span>
                            @endif
                        </td>
                        <td class="text-right">
                            <!-- Principal Moderation Scaling Trigger -->
                            @if($radar['exam'])
                                <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold" data-toggle="modal" data-target="#modModal{{ $sub['subject_id'] }}">
                                    <i class="icon-equalizer mr-1"></i> Moderation Scale
                                </button>

                                <!-- Moderation Modal -->
                                <div class="modal fade text-left" id="modModal{{ $sub['subject_id'] }}" tabindex="-1" role="dialog">
                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                        <div class="modal-content" style="border-radius: 12px;">
                                            <div class="modal-header bg-light">
                                                <h6 class="modal-title font-weight-bold text-dark">
                                                    Head of School Moderation Scale: {{ $sub['subject_name'] }}
                                                </h6>
                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                            </div>
                                            <form method="POST" action="{{ route('principal.academics.moderation_radar.scale') }}">
                                                @csrf
                                                <input type="hidden" name="exam_id" value="{{ $radar['exam']->id }}">
                                                <input type="hidden" name="subject_id" value="{{ $sub['subject_id'] }}">
                                                <div class="modal-body p-4">
                                                    <p class="font-size-sm text-muted mb-3">
                                                        Apply an institutional curve adjustment (+2 to +15 marks) to balance an overly stringent evaluation or uncalibrated grading rubric.
                                                    </p>
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold text-dark font-size-xs text-uppercase">Scaling Factor (Points to Add)</label>
                                                        <select name="scaling_factor" class="form-control font-weight-bold">
                                                            <option value="2.0">+2.0 Marks (Standard Calibration)</option>
                                                            <option value="3.5">+3.5 Marks (Moderate Curve)</option>
                                                            <option value="5.0">+5.0 Marks (Significant Deficit Adjustment)</option>
                                                            <option value="7.5">+7.5 Marks (Emergency Curricular Curve)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-sm btn-link text-muted font-weight-semibold" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold">Confirm & Apply Scaling</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="text-muted font-size-xs">Select Exam</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            No subject score distributions available for the active academic session.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
