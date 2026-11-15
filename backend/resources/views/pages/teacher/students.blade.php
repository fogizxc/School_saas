@extends('layouts.master')
@section('page_title', 'Teacher Portal — Student Directory')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Student Classroom Directory</h2>
            <p class="text-muted mb-0 font-size-sm">Classroom cohort roster for <strong>{{ $activeClass }}</strong> • Academic performance, attendance records, and parent contacts.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-address-book mr-1"></i> {{ count($students) }} Enrolled Students in Homeroom
            </span>
        </div>
    </div>

    <!-- Student Cards Table -->
    <div class="teacher-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-users4 mr-2 text-warning"></i> Enrolled Student Roster</h5>
                <span class="font-size-xs text-muted">Term 1, Academic Session 2026/2027</span>
            </div>
            <div class="mt-2 mt-md-0">
                <input type="text" id="studentSearchInput" placeholder="Filter by name, ID or parent..." class="form-control form-control-sm" style="width: 250px; border-radius: 8px;" onkeyup="filterStudents()">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" id="studentsTable" style="border-color: #ECE4D8;">
                <thead>
                    <tr style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
                        <th class="font-weight-bold font-size-xs text-dark">Student Information</th>
                        <th class="font-weight-bold font-size-xs text-dark">Parent / Guardian Contact</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Attendance</th>
                        <th class="font-weight-bold font-size-xs text-center text-dark">Academic Standing</th>
                        <th class="font-weight-bold font-size-xs text-right text-dark">Direct Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $st)
                        <tr class="student-row-item" data-text="{{ strtolower($st['name'] . ' ' . $st['adm_no'] . ' ' . $st['parent_name']) }}">
                            <td class="align-middle">
                                <div class="d-flex align-items-center">
                                    <img src="{{ $st['avatar'] }}" alt="{{ $st['name'] }}" class="rounded-circle mr-3" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid #D5AF62;">
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $st['name'] }}</div>
                                        <div class="font-size-xs text-muted font-mono"><i class="icon-vcard mr-1"></i> {{ $st['adm_no'] }} • {{ $st['class'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-xs">{{ $st['parent_name'] }}</div>
                                <div class="font-size-xs text-muted"><i class="icon-phone mr-1"></i> {{ $st['parent_phone'] }}</div>
                                <div class="font-size-xs text-muted"><i class="icon-mail5 mr-1"></i> {{ $st['parent_email'] }}</div>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    {{ $st['attendance_rate'] }}% On-Time
                                </span>
                            </td>
                            <td class="text-center align-middle">
                                <div class="font-weight-bold text-dark font-size-xs">{{ $st['gpa'] }}</div>
                                @if(!empty($st['has_honor']))
                                    <span class="badge badge-warning font-size-xs px-2 py-0 mt-1" style="background: #FEF3C7; color: #92400E; border: 1px solid #D5AF62;">
                                        <i class="icon-medal mr-1"></i> Principal Honor
                                    </span>
                                @elseif(!empty($st['has_disciplinary']))
                                    <span class="badge badge-danger font-size-xs px-2 py-0 mt-1" style="background: #FEE2E2; color: #991B1B;">
                                        <i class="icon-warning22 mr-1"></i> Conduct Notice
                                    </span>
                                @else
                                    <span class="badge badge-gold-ring font-size-xs px-2 py-0 mt-1">{{ $st['academic_status'] }}</span>
                                @endif
                            </td>
                            <td class="text-right align-middle">
                                @if(!empty($st['parent_phone']))
                                    <a href="tel:{{ $st['parent_phone'] }}" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;" title="Call Guardian">
                                        <i class="icon-phone2 mr-1"></i> Call
                                    </a>
                                @endif
                                @if(!empty($st['parent_email']))
                                    <a href="mailto:{{ $st['parent_email'] }}" class="btn btn-xs btn-outline-dark font-weight-bold ml-1" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;" title="Email Guardian">
                                        <i class="icon-mail5 mr-1"></i> Email
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function filterStudents() {
    var query = document.getElementById('studentSearchInput').value.toLowerCase();
    var rows = document.querySelectorAll('.student-row-item');
    rows.forEach(function(row) {
        var text = row.getAttribute('data-text');
        if (text.indexOf(query) !== -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
@endsection
