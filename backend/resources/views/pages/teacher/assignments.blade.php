@extends('layouts.master')
@section('page_title', 'Teacher Portal — Assignments & Homework')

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
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Assignments, Homework & Grading Desk</h2>
            <p class="text-muted mb-0 font-size-sm">Publish coursework, manage submission deadlines, inspect student work, and release grades.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#createAssignmentModal">
                <i class="icon-plus2 mr-1"></i> + Create New Assignment
            </button>
        </div>
    </div>

    <!-- Active Published Assignments -->
    <div class="teacher-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-clipboard3 mr-2 text-warning"></i> Active Published Assignments</h5>
                <span class="font-size-xs text-muted">Coursework currently available on student portals</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($teacherAssignments) }} Active Tasks
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                <thead>
                    <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                        <th class="font-weight-bold font-size-xs text-dark">Assignment Title & Subject</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Target Class</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Due Date</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Submissions</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Status</th>
                        <th class="font-weight-bold font-size-xs text-right text-dark">Quick Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($teacherAssignments as $ta)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $ta['title'] }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">{{ $ta['subject'] }} • Max {{ $ta['total_marks'] }} pts</span>
                            </td>
                            <td class="text-center align-middle font-weight-bold font-size-xs text-dark">{{ $ta['class'] }}</td>
                            <td class="text-center align-middle">
                                <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">{{ $ta['due'] }}</span>
                            </td>
                            <td class="text-center align-middle font-weight-bold font-size-xs text-dark">
                                {{ $ta['submissions_count'] ?? 0 }} Students
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    {{ $ta['status'] }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                <a href="#submissionsQueue" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; font-size: 11px;">
                                    <i class="icon-eye mr-1"></i> View Submissions
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Student Submissions Queue & Grading Desk -->
    <div class="teacher-card p-4" id="submissionsQueue">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-drawer-in mr-2 text-warning"></i> Student Homework Submissions Queue</h5>
                <span class="font-size-xs text-muted">Evaluate uploaded student responses, write feedback, and award marks.</span>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($submissionsList) }} Submissions Logged
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                <thead>
                    <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                        <th class="font-weight-bold font-size-xs text-dark">Student & Task</th>
                        <th class="font-weight-bold font-size-xs text-dark">Submitted Work / Attachment</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Timestamp</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Status & Score</th>
                        <th class="font-weight-bold font-size-xs text-right text-dark">Grading Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissionsList as $sub)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $sub['student_name'] }}</div>
                                <div class="font-size-xs text-muted">{{ $sub['assignment_title'] }}</div>
                            </td>
                            <td class="align-middle">
                                <div class="d-flex align-items-center">
                                    <i class="icon-file-pdf mr-2 text-danger font-size-base"></i>
                                    <div>
                                        @if(!empty($sub['has_file']))
                                            <a href="{{ route('teacher.assignments.download', $sub['id']) }}" class="font-weight-bold font-size-xs text-primary">{{ $sub['file_name'] }}</a>
                                        @else
                                            <span class="font-weight-bold font-size-xs text-muted">{{ $sub['file_name'] }}</span>
                                        @endif
                                        <p class="font-size-xs text-muted mb-0" style="max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            Note: {{ $sub['notes'] }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center align-middle font-size-xs text-muted">{{ $sub['submitted_at'] }}</td>
                            <td class="text-center align-middle">
                                @if(str_contains(strtolower($sub['status']), 'graded'))
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark2 mr-1"></i> {{ $sub['score'] ?? 'Graded' }}
                                    </span>
                                @else
                                    <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #FEF3C7; color: #92400E;">
                                        Pending Evaluation
                                    </span>
                                @endif
                            </td>
                            <td class="text-right align-middle">
                                <button type="button" class="btn btn-xs btn-navy-teacher font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 12px;" onclick="openGradeModal('{{ $sub['id'] }}', '{{ addslashes($sub['student_name']) }}', '{{ addslashes($sub['assignment_title']) }}')">
                                    <i class="icon-pencil5 mr-1"></i> Grade & Feedback
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal: Create Assignment -->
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
            <form method="POST" action="{{ route('teacher.assignments.create') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="row">
                        <div class="col-md-8 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Assignment Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g., Photosynthesis &amp; Light Intensity Lab Report" required style="border-radius: 8px;">
                        </div>
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Target Class *</label>
                            <select name="class" class="form-control" required style="border-radius: 8px;">
                                @if(isset($classes) && $classes->isNotEmpty())
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->name }}">{{ $cls->name }}</option>
                                    @endforeach
                                @else
                                    <option value="{{ $activeClass ?? 'General Class' }}">{{ $activeClass ?? 'General Class' }}</option>
                                @endif
                                <option value="All Classes">All Assigned Classes</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group mb-3">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Subject *</label>
                            <select name="subject" class="form-control" required style="border-radius: 8px;">
                                @if(isset($subjects) && $subjects->isNotEmpty())
                                    @foreach($subjects as $subName)
                                        <option value="{{ $subName }}">{{ $subName }}</option>
                                    @endforeach
                                @else
                                    <option value="General Curriculum">General Curriculum</option>
                                @endif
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
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Homework Instructions &amp; Details *</label>
                        <textarea name="desc" class="form-control" rows="4" placeholder="Detail the learning objectives, questions to answer, apparatus required, and expectations..." required style="border-radius: 8px;"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-7 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Evaluation Rubric &amp; Guidelines</label>
                            <input type="text" name="rubric" class="form-control" placeholder="e.g., Content Accuracy (40%), Visual Diagrams (30%), Critical Conclusion (30%)" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-5 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Worksheet Attachment (Optional)</label>
                            <input type="file" name="attachment" class="form-control-file font-size-xs mt-1" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        </div>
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

<!-- Modal: Grade Submission -->
<div class="modal fade" id="gradeSubmissionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: #14243A; border-bottom: 2px solid #D5AF62;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-pencil5 mr-2 text-warning"></i> Grade Student Submission
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="gradeSubmissionForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="p-3 mb-3 rounded" style="background: #FFFFFF; border: 1px solid #ECE4D8;">
                        <div class="font-weight-bold text-dark font-size-sm" id="gradeStudentName"></div>
                        <div class="font-size-xs text-muted" id="gradeAssignmentTitle"></div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Awarded Score (Out of 100) *</label>
                        <input type="number" name="score" class="form-control text-center font-weight-bold" min="0" max="100" value="95" required style="border-radius: 8px; font-size: 20px;">
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Teacher Feedback & Evaluation Remarks *</label>
                        <textarea name="feedback" class="form-control" rows="4" placeholder="Write constructive feedback for the student..." required style="border-radius: 8px;">Outstanding work! Comprehensive analysis, thorough research, and well-structured conclusions.</textarea>
                    </div>
                </div>
                <div class="modal-footer p-3" style="background: #FFFFFF; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4">
                        <i class="icon-floppy-disk mr-1"></i> Save Grade & Release to Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openGradeModal(id, studentName, title) {
    document.getElementById('gradeSubmissionForm').action = '/teacher/assignments/' + id + '/grade';
    document.getElementById('gradeStudentName').textContent = studentName;
    document.getElementById('gradeAssignmentTitle').textContent = title;
    $('#gradeSubmissionModal').modal('show');
}
</script>
@endsection
