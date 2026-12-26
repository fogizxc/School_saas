@extends('layouts.master')
@section('page_title', 'Student Portal — Assignments & Homework')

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
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Assignments & Academic Tasks</h2>
            <p class="text-muted mb-0 font-size-sm">Keep track of your active homework deadlines, term projects, and submit files directly to your instructors.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-alarm mr-1"></i> {{ collect($assignments)->where('done', false)->count() }} Deadlines Pending
            </span>
        </div>
    </div>

    <!-- Quick Stats Tiles -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Total Assigned</div>
                <div class="student-stat-kpi text-dark mt-1">{{ count($assignments) }}</div>
                <div class="student-stat-sub">Term 1 Portfolio</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Pending Action</div>
                <div class="student-stat-kpi" style="color: #D97706;">{{ collect($assignments)->where('done', false)->count() }}</div>
                <div class="student-stat-sub">Requires Submission</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Submitted / Done</div>
                <div class="student-stat-kpi" style="color: #10B981;">{{ collect($assignments)->where('done', true)->count() }}</div>
                <div class="student-stat-sub">Portfolio Progress</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Academic Completion</div>
                <div class="student-stat-kpi" style="color: #10223D;">{{ count($assignments) > 0 ? round((collect($assignments)->where('done', true)->count() / count($assignments)) * 100) : 0 }}%</div>
                <div class="student-stat-sub">On Track</div>
            </div>
        </div>
    </div>

    <!-- Filter Buttons Bar -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
        <div class="btn-group mb-2 mb-md-0" role="group">
            <button type="button" class="btn btn-sm btn-navy-student active-filter-btn" id="filterAllBtn" onclick="filterTasks('all')">
                All Tasks ({{ count($assignments) }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark ml-2" id="filterPendingBtn" style="border-radius: 8px;" onclick="filterTasks('pending')">
                Pending Deadlines ({{ collect($assignments)->where('done', false)->count() }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark ml-2" id="filterCompletedBtn" style="border-radius: 8px;" onclick="filterTasks('completed')">
                Submitted & Evaluated ({{ collect($assignments)->where('done', true)->count() }})
            </button>
        </div>
        <div class="font-size-xs text-muted">
            <i class="icon-info22 mr-1 text-primary"></i> Submissions are automatically time-stamped and sent to faculty.
        </div>
    </div>

    <!-- Assignments List -->
    <div class="row" id="tasksContainer">
        @foreach($assignments as $task)
            @php
                $taskState = $task['done'] ? 'completed' : 'pending';
            @endphp
            <div class="col-lg-6 mb-4 task-card-item" data-state="{{ $taskState }}">
                <div class="student-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <span class="badge badge-light-blue font-weight-bold px-2 py-1">{{ $task['subject'] }}</span>
                            @if($task['done'])
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32; border: 1px solid #C8E6C9;">
                                    <i class="icon-checkmark2 mr-1"></i> Submitted
                                </span>
                            @elseif($task['priority'] === 'High Priority')
                                <span class="badge badge-danger-light px-2 py-1 font-weight-bold font-size-xs">
                                    <i class="icon-alarm mr-1"></i> High Priority
                                </span>
                            @else
                                <span class="badge badge-gold-ring px-2 py-1 font-weight-bold font-size-xs">
                                    {{ $task['priority'] }}
                                </span>
                            @endif
                        </div>

                        <h5 class="font-weight-bold text-dark mt-2 mb-2" style="font-size: 17px;">{{ $task['title'] }}</h5>
                        <p class="text-muted font-size-sm mb-3 leading-relaxed">{{ $task['desc'] }}</p>

                        @if(!empty($task['rubric']))
                            <div class="p-2 rounded font-size-xs mb-3" style="background: #FAF6F0; border-left: 3px solid #D5AF62;">
                                <span class="font-weight-bold text-dark">Grading Rubric:</span> <span class="text-muted">{{ $task['rubric'] }}</span>
                            </div>
                        @endif

                        <div class="p-2 rounded font-size-xs d-flex align-items-center mb-3" style="background: #FFFFFF; border: 1px solid #ECE4D8;">
                            <i class="icon-calendar2 mr-2 text-warning font-size-sm"></i>
                            <span class="text-muted">Deadline:</span>
                            <span class="font-weight-bold text-dark ml-1">{{ $task['due'] }}</span>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        @if(!$task['done'])
                            <form action="{{ route('student.assignments.submit', $task['id']) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="form-group mb-2">
                                    <label class="font-size-xs font-weight-semibold text-muted mb-1">Online Submission Text / Drive Link:</label>
                                    <input type="text" name="notes" placeholder="Type solution notes, Google Doc link, or summary..." class="form-control form-control-sm mb-2" required style="border-radius: 8px;">
                                </div>
                                <div class="form-group mb-2 d-flex align-items-center justify-content-between flex-wrap">
                                    <div class="custom-file font-size-xs" style="max-width: 240px;">
                                        <input type="file" name="file" class="custom-file-input" id="taskFile{{ $task['id'] }}">
                                        <label class="custom-file-label font-size-xs" for="taskFile{{ $task['id'] }}">Attach File (PDF/DOCX)</label>
                                    </div>
                                    <button type="submit" class="btn btn-navy-student btn-sm px-3 font-weight-bold mt-2 mt-sm-0" style="border-radius: 8px;">
                                        <i class="icon-paperplane mr-1"></i> Submit Work
                                    </button>
                                </div>
                                <div class="font-size-xs text-muted">
                                    <span><i class="icon-file-pdf mr-1 text-danger"></i> PDF, DOCX, Images, or Links accepted</span>
                                </div>
                            </form>
                        @else
                            <div class="p-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="font-size-xs font-weight-bold text-success">
                                        <i class="icon-checkmark-circle mr-1"></i> {{ $task['submission']['status'] ?? 'Submitted • Awaiting Teacher Grading' }}
                                    </span>
                                    @if(isset($task['submission']['grade']))
                                        <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold">{{ $task['submission']['grade'] }}</span>
                                    @else
                                        <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #FFF8E1; color: #B45309;">Grading in Progress</span>
                                    @endif
                                </div>
                                <div class="font-size-xs text-muted mb-1">
                                    <strong>Submitted:</strong> {{ $task['submission']['submitted_at'] ?? 'Logged into Portal' }}
                                </div>
                                @if(!empty($task['submission']['file_name']))
                                    <div class="font-size-xs text-dark mb-1">
                                        <i class="icon-file-check mr-1 text-primary"></i> <strong>File:</strong> {{ $task['submission']['file_name'] }}
                                    </div>
                                @endif
                                @if(!empty($task['submission']['teacher_feedback']))
                                    <div class="font-size-xs mt-2 pt-2 border-top text-dark" style="background: rgba(255,255,255,0.7); padding: 6px; border-radius: 6px;">
                                        <i class="icon-comment-discussion mr-1 text-primary"></i> <strong>Instructor Feedback:</strong> {{ $task['submission']['teacher_feedback'] }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

<script>
function filterTasks(type) {
    var items = document.querySelectorAll('.task-card-item');
    items.forEach(function(item) {
        if (type === 'all' || item.getAttribute('data-state') === type) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });

    document.getElementById('filterAllBtn').className = type === 'all' ? 'btn btn-sm btn-navy-student active-filter-btn' : 'btn btn-sm btn-outline-dark';
    document.getElementById('filterPendingBtn').className = type === 'pending' ? 'btn btn-sm btn-navy-student active-filter-btn ml-2' : 'btn btn-sm btn-outline-dark ml-2';
    document.getElementById('filterCompletedBtn').className = type === 'completed' ? 'btn btn-sm btn-navy-student active-filter-btn ml-2' : 'btn btn-sm btn-outline-dark ml-2';
}

// Custom file input label update
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('custom-file-input') && e.target.files.length > 0) {
        var label = e.target.nextElementSibling;
        if (label) {
            label.textContent = e.target.files[0].name;
        }
    }
});
</script>
@endsection
