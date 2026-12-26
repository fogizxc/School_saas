@extends('layouts.master')
@section('page_title', 'Teacher Portal — Attendance Tracker')

@section('content')
<div class="teacher-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Updated!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Attendance Tracker & Classroom Roll Call</h2>
            <p class="text-muted mb-0 font-size-sm">Classroom homeroom register for <strong>{{ $activeClass }}</strong> • Official daily roll call and absence authorization desk.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-light-blue p-2 px-3 font-weight-bold font-size-sm mr-2">
                <i class="icon-calendar mr-1"></i> Today: {{ date('l, F j, Y') }}
            </span>
            <button type="button" class="btn btn-outline-dark btn-sm px-3 py-2 font-weight-bold" onclick="markAllPresent()">
                <i class="icon-check mr-1 text-success"></i> Mark All Present
            </button>
        </div>
    </div>

    <!-- Student Attendance Roll Call Form -->
    <div class="teacher-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-calendar2 mr-2 text-warning"></i> Daily Roll Call ({{ $activeClass }})</h5>
                <span class="font-size-xs text-muted">Select status for each student and save into the school administration record.</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                Period 1 Homeroom Check-in
            </span>
        </div>

        <form method="POST" action="{{ route('teacher.attendance.mark') }}">
            @csrf
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                    <thead>
                        <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                            <th class="font-weight-bold font-size-xs text-dark" style="width: 35%;">Student Name & ID</th>
                            <th class="font-weight-bold font-size-xs text-center text-dark" style="width: 45%;">Attendance Status</th>
                            <th class="font-weight-bold font-size-xs text-right text-dark" style="width: 20%;">Teacher Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roster as $r)
                            <tr>
                                <td class="align-middle">
                                    <div class="font-weight-bold text-dark font-size-sm">{{ $r['name'] }}</div>
                                    <div class="font-size-xs text-muted font-mono"><i class="icon-vcard mr-1"></i> {{ $r['adm_no'] }}</div>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                        <label class="btn btn-xs btn-outline-success font-weight-bold {{ $r['status'] == 'present' ? 'active' : '' }}" style="border-radius: 6px 0 0 6px; padding: 5px 12px;">
                                            <input type="radio" name="status[{{ $r['id'] }}]" value="present" {{ $r['status'] == 'present' ? 'checked' : '' }} class="status-radio-present"> Present
                                        </label>
                                        <label class="btn btn-xs btn-outline-danger font-weight-bold {{ $r['status'] == 'absent' ? 'active' : '' }}" style="padding: 5px 12px;">
                                            <input type="radio" name="status[{{ $r['id'] }}]" value="absent" {{ $r['status'] == 'absent' ? 'checked' : '' }}> Absent
                                        </label>
                                        <label class="btn btn-xs btn-outline-warning font-weight-bold {{ $r['status'] == 'late' ? 'active' : '' }}" style="padding: 5px 12px;">
                                            <input type="radio" name="status[{{ $r['id'] }}]" value="late" {{ $r['status'] == 'late' ? 'checked' : '' }}> Late
                                        </label>
                                        <label class="btn btn-xs btn-outline-primary font-weight-bold {{ $r['status'] == 'excused' ? 'active' : '' }}" style="border-radius: 0 6px 6px 0; padding: 5px 12px;">
                                            <input type="radio" name="status[{{ $r['id'] }}]" value="excused" {{ $r['status'] == 'excused' ? 'checked' : '' }}> Excused
                                        </label>
                                    </div>
                                </td>
                                <td class="text-right align-middle font-size-xs text-muted">
                                    {{ $r['note'] ?? 'Standard attendance' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-3 mt-3 border-top d-flex align-items-center justify-content-between">
                <span class="font-size-xs text-muted"><i class="icon-shield-check mr-1 text-success"></i> Synced with Parent Portal attendance SMS alerts</span>
                <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2">
                    <i class="icon-checkmark-circle mr-1"></i> Save Classroom Attendance
                </button>
            </div>
        </form>
    </div>

    <!-- Student & Parent Excuse Notes Review Desk -->
    <div class="teacher-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-file-text2 mr-2 text-warning"></i> Student Absence & Excuse Requests</h5>
                <span class="font-size-xs text-muted">Review leave requests submitted by students and parents in your homeroom.</span>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($excuses) }} Request(s) Logged
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="border-color: #ECE4D8;">
                <thead>
                    <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                        <th class="font-weight-bold font-size-xs text-dark">Student & Reference</th>
                        <th class="font-weight-bold font-size-xs text-dark">Category & Reason</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Dates Requested</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Current Status</th>
                        <th class="font-weight-bold font-size-xs text-right text-dark">Authorization Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($excuses as $ex)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $ex['student_name'] ?? 'Student' }}</div>
                                <div class="font-size-xs text-muted font-mono"><i class="icon-hash mr-1"></i> {{ $ex['id'] }}</div>
                            </td>
                            <td class="align-middle">
                                <span class="badge badge-light font-weight-bold px-2 py-1 font-size-xs">{{ $ex['category'] }}</span>
                                <div class="font-size-xs text-dark mt-1">{{ $ex['reason'] }}</div>
                            </td>
                            <td class="text-center align-middle font-size-xs text-muted font-weight-bold">
                                {{ $ex['dates'] }}
                            </td>
                            <td class="text-center align-middle">
                                @if(($ex['badge'] ?? '') == 'success')
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        {{ $ex['status'] }}
                                    </span>
                                @elseif(($ex['badge'] ?? '') == 'danger')
                                    <span class="badge badge-danger px-2 py-1 font-size-xs font-weight-bold" style="background: #FEE2E2; color: #B91C1C;">
                                        {{ $ex['status'] }}
                                    </span>
                                @else
                                    <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #FEF3C7; color: #92400E;">
                                        {{ $ex['status'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-right align-middle">
                                <div class="d-inline-flex" style="gap: 6px;">
                                    <form method="POST" action="{{ route('teacher.attendance.excuse_action', $ex['id']) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-xs btn-success font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;">
                                            <i class="icon-checkmark mr-1"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('teacher.attendance.excuse_action', $ex['id']) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="decline">
                                        <button type="submit" class="btn btn-xs btn-outline-danger font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;">
                                            Decline
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function markAllPresent() {
    var radios = document.querySelectorAll('.status-radio-present');
    radios.forEach(function(r) {
        r.checked = true;
        var parentLabel = r.closest('label');
        if (parentLabel) {
            var group = parentLabel.parentElement;
            group.querySelectorAll('label').forEach(function(l) { l.classList.remove('active'); });
            parentLabel.classList.add('active');
        }
    });
}
</script>
@endsection
