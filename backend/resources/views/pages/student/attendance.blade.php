@extends('layouts.master')
@section('page_title', 'Attendance')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #ECFDF5; border-color: #10B981; color: #065F46; border-radius: 10px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i></span> {{ session('flash_success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.3px;">Attendance</h2>
            <p class="text-muted mb-0 font-size-sm">Classroom attendance and term standing</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center" style="gap: 10px;">
            <span class="badge badge-success px-3 py-2 font-weight-semibold font-size-xs" style="background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; border-radius: 6px;">
                <i class="icon-checkmark-circle mr-1"></i> Present Today
            </span>
            <button type="button" class="btn btn-sm btn-navy-student px-3 py-2 font-weight-semibold" style="border-radius: 8px;" data-toggle="modal" data-target="#leaveRequestModal">
                <i class="icon-plus2 mr-1"></i> Request Leave
            </button>
        </div>
    </div>

    {{-- 4 Sleek KPI Metric Cards --}}
    <div class="row mb-4" id="studentAttendanceKpiRow">
        <!-- Card 1: Attendance Rate -->
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="kpi-metric-card active" data-filter="all" id="stuKpiAll">
                <div class="kpi-label">Attendance Rate</div>
                <div class="kpi-number text-dark">{{ $attendanceStats['rate'] }}%</div>
                <div class="kpi-subtext text-muted">Minimum required: 85%</div>
            </div>
        </div>

        <!-- Card 2: Days Present (92) -->
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="kpi-metric-card" data-filter="present" id="stuKpiPresent">
                <div class="kpi-label text-success">Days Present</div>
                <div class="kpi-number text-success">{{ $attendanceStats['present'] }}</div>
                <div class="kpi-subtext text-muted">Out of {{ $attendanceStats['total_days'] }} school sessions</div>
            </div>
        </div>

        <!-- Card 3: Days Absent (5) -->
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="kpi-metric-card" data-filter="absent" id="stuKpiAbsent">
                <div class="kpi-label text-danger">Days Absent</div>
                <div class="kpi-number text-danger">{{ $attendanceStats['absent'] }}</div>
                <div class="kpi-subtext text-muted">Unexcused leaves</div>
            </div>
        </div>

        <!-- Card 4: Excused Leaves (3) -->
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="kpi-metric-card" data-filter="excused" id="stuKpiExcused">
                <div class="kpi-label" style="color: #B45309;">Excused Leaves</div>
                <div class="kpi-number" style="color: #B45309;">{{ $attendanceStats['excused'] }}</div>
                <div class="kpi-subtext text-muted">Medical / Approved notices</div>
            </div>
        </div>
    </div>

    {{-- Clean October 2026 Calendar Grid --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 12px; background: #FFFFFF;">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h6 class="font-weight-bold text-dark mb-0">October 2026 Presence</h6>
                <span class="font-size-xs text-muted">Daily classroom roll call</span>
            </div>
            <div class="d-flex align-items-center mt-2 mt-md-0 font-size-xs" style="gap: 14px;">
                <span><span class="badge-dot badge-dot-present mr-1"></span> Present</span>
                <span><span class="badge-dot badge-dot-absent mr-1"></span> Absent</span>
                <span><span class="badge-dot badge-dot-excused mr-1"></span> Excused</span>
            </div>
        </div>

        <div class="p-3 rounded text-center" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
            <div class="row font-weight-semibold text-muted mb-2 font-size-xs text-uppercase" style="letter-spacing: 0.5px;">
                <div class="col">Mon</div>
                <div class="col">Tue</div>
                <div class="col">Wed</div>
                <div class="col">Thu</div>
                <div class="col">Fri</div>
            </div>
            
            @php $todayDay = 22; @endphp
            @for($w = 1; $w <= 4; $w++)
                <div class="row mb-2">
                    @for($d = 1; $d <= 5; $d++)
                        @php 
                            $dayNum = ($w - 1) * 7 + $d;
                            $isAbsentDay = ($dayNum == 2 || $dayNum == 14);
                            $isExcusedDay = ($dayNum == 8);
                            $isToday = ($dayNum == $todayDay);
                        @endphp
                        <div class="col">
                            <div class="py-2 px-1 rounded bg-white border d-flex flex-column align-items-center justify-content-center" style="min-height: 48px; {{ $isToday ? 'border-color: #10223D !important; box-shadow: 0 0 0 1px #10223D;' : 'border-color: #E2E8F0;' }}">
                                <span class="font-size-xs font-weight-semibold {{ $isToday ? 'text-primary' : 'text-dark' }}">
                                    Oct {{ $dayNum }}
                                </span>
                                @if($dayNum < $todayDay)
                                    @if($isAbsentDay)
                                        <span class="badge badge-status-absent mt-1 px-1 py-0" style="font-size: 10px;">Absent</span>
                                    @elseif($isExcusedDay)
                                        <span class="badge badge-status-excused mt-1 px-1 py-0" style="font-size: 10px;">Excused</span>
                                    @else
                                        <span class="badge badge-status-present mt-1 px-1 py-0" style="font-size: 10px;">Present</span>
                                    @endif
                                @elseif($dayNum == $todayDay)
                                    <span class="badge badge-status-present mt-1 px-1 py-0" style="font-size: 10px;">Today</span>
                                @else
                                    <span class="text-muted font-size-xs mt-1" style="font-size: 10px;">—</span>
                                @endif
                            </div>
                        </div>
                    @endfor
                </div>
            @endfor
        </div>

        <div class="mt-3 d-flex align-items-center justify-content-between flex-wrap font-size-xs text-muted pt-2 border-top">
            <div>
                Term Attendance: <strong class="text-dark">92%</strong> (Minimum 85% required for examination eligibility)
            </div>
            <div class="mt-1 mt-md-0">
                <span class="text-success font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Exam Eligible</span>
            </div>
        </div>
    </div>

    {{-- Complete Attendance Log --}}
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;" id="stuRecordsCard">
        {{-- Header with Search & Filter Tabs --}}
        <div class="p-3 bg-white border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            {{-- Filter Tabs --}}
            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <button type="button" class="btn btn-sm btn-filter-pill active" data-filter="all" onclick="filterStudentAttendance('all')">
                    All (100)
                    All ({{ $attendanceStats['total_days'] ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm btn-filter-pill" data-filter="present" onclick="filterStudentAttendance('present')">
                    Present (92)
                    Present ({{ $attendanceStats['present'] ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm btn-filter-pill" data-filter="absent" onclick="filterStudentAttendance('absent')">
                    Absent (5)
                    Absent ({{ $attendanceStats['absent'] ?? 0 }})
                </button>
                <button type="button" class="btn btn-sm btn-filter-pill" data-filter="excused" onclick="filterStudentAttendance('excused')">
                    Excused (3)
                    Excused ({{ $attendanceStats['excused'] ?? 0 }})
                </button>
            </div>

            {{-- Search Input --}}
            <div class="mt-3 mt-md-0 d-flex align-items-center">
                <div class="input-group input-group-sm" style="width: 220px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0"><i class="icon-search4 font-size-xs text-muted"></i></span>
                    </div>
                    <input type="text" id="stuAttendanceSearchInput" class="form-control border-left-0" placeholder="Search date or remark..." style="border-radius: 0 6px 6px 0;">
                </div>
            </div>
        </div>

        {{-- Contextual Action Banners (Clean, 1-line, shown only when respective filter is active) --}}
        <div id="stuAbsentNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #FFF1F2; border-color: #FECDD3 !important;">
            <div class="d-flex align-items-center">
                <span class="badge badge-danger p-1 mr-2" style="background: #EF4444;"><i class="icon-warning22 font-size-xs"></i></span>
                <span class="font-size-sm text-danger font-weight-semibold">5 unexcused absences. You can appeal or submit an excuse note.</span>
                <span class="font-size-sm text-danger font-weight-semibold">{{ $attendanceStats['absent'] ?? 0 }} unexcused absences. You can appeal or submit an excuse note.</span>
            </div>
            <button type="button" class="btn btn-sm btn-danger py-1 px-3 font-weight-semibold" style="background: #4E0D1B; border: none; border-radius: 6px;" data-toggle="modal" data-target="#leaveRequestModal">
                Appeal Leave
            </button>
        </div>

        <div id="stuExcusedNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #FFFBEB; border-color: #FDE68A !important;">
            <div class="d-flex align-items-center">
                <span class="badge p-1 mr-2" style="background: #D5AF62; color: #10223D;"><i class="icon-file-check font-size-xs"></i></span>
                <span class="font-size-sm font-weight-semibold" style="color: #92400E;">3 excused leaves on record. Officially approved.</span>
                <span class="font-size-sm font-weight-semibold" style="color: #92400E;">{{ $attendanceStats['excused'] ?? 0 }} excused leaves on record. Officially approved.</span>
            </div>
            <span class="badge badge-light border text-muted font-size-xs">Standing protected</span>
        </div>

        <div id="stuPresentNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #F0FDF4; border-color: #BBF7D0 !important;">
            <div class="d-flex align-items-center">
                <span class="badge badge-success p-1 mr-2" style="background: #10B981;"><i class="icon-checkmark-circle font-size-xs"></i></span>
                <span class="font-size-sm text-success font-weight-semibold">92 sessions present. Verified roll call.</span>
                <span class="font-size-sm text-success font-weight-semibold">{{ $attendanceStats['present'] ?? 0 }} sessions present. Verified roll call.</span>
            </div>
            <span class="badge badge-light border text-muted font-size-xs">Regular attendance</span>
        </div>

        {{-- Table View --}}
        <div class="table-responsive" style="max-height: 560px; overflow-y: auto;">
            <table class="table table-hover mb-0" id="stuAttendanceTable">
                <thead style="position: sticky; top: 0; z-index: 10; background: #F8FAFC;">
                    <tr class="font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px; border-bottom: 1px solid #E2E8F0;">
                        <th style="padding: 12px 16px;">Date</th>
                        <th style="padding: 12px 16px;">Status</th>
                        <th style="padding: 12px 16px;">Check-In</th>
                        <th style="padding: 12px 16px;">Departure</th>
                        <th style="padding: 12px 16px;">Details / Note</th>
                        <th style="padding: 12px 16px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dailyLogs as $log)
                        <tr class="stu-attendance-row" data-status="{{ $log['status'] }}">
                            <td style="padding: 12px 16px;">
                                <div class="font-weight-semibold text-dark">{{ $log['date'] }}</div>
                                <div class="font-size-xs text-muted">{{ $log['day'] }}</div>
                            </td>
                            <td style="padding: 12px 16px;">
                                @if($log['status'] === 'present')
                                    <span class="badge-status badge-status-present">Present</span>
                                @elseif($log['status'] === 'excused')
                                    <span class="badge-status badge-status-excused">Excused</span>
                                @else
                                    <span class="badge-status badge-status-absent">Absent</span>
                                @endif
                            </td>
                            <td style="padding: 12px 16px;" class="font-size-sm">
                                {{ $log['time_in'] }}
                            </td>
                            <td style="padding: 12px 16px;" class="font-size-sm text-muted">
                                {{ $log['time_out'] }}
                            </td>
                            <td style="padding: 12px 16px;">
                                <div class="font-size-sm text-dark">{{ $log['remarks'] }}</div>
                                @if(isset($log['missed_courses']))
                                    <div class="font-size-xs text-danger mt-1">Missed: {{ implode(', ', $log['missed_courses']) }}</div>
                                @elseif(isset($log['clinic_name']))
                                    <div class="font-size-xs text-muted mt-1">{{ $log['clinic_name'] }} • {{ $log['doctor_name'] ?? '' }}</div>
                                @endif
                            </td>
                            <td style="padding: 12px 16px; text-align: right;">
                                @if($log['status'] === 'excused')
                                    <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold py-1 px-2 font-size-xs" onclick="showStudentMedModal({{ json_encode($log) }})">
                                        <i class="icon-file-text mr-1"></i> View Note
                                    </button>
                                @elseif($log['status'] === 'absent')
                                    <button type="button" class="btn btn-sm btn-outline-danger font-weight-semibold py-1 px-2 font-size-xs" data-toggle="modal" data-target="#leaveRequestModal">
                                        <i class="icon-paperplane mr-1"></i> Appeal
                                    </button>
                                @else
                                    <span class="text-muted font-size-xs">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- Modal 1: Student Medical Certificate Modal --}}
<div class="modal fade" id="studentMedicalModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-bottom py-3 px-4">
                <div class="d-flex align-items-center">
                    <i class="icon-file-check text-success mr-2 font-size-lg"></i>
                    <div>
                        <h6 class="modal-title font-weight-bold text-dark mb-0">Medical Leave Note</h6>
                        <span class="font-size-xs text-muted" id="stuMedModalRef">Ref: MED-CERT-2026</span>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 bg-light rounded mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-success px-2 py-1 font-size-xs" id="stuMedModalCategory">Approved Medical Leave</span>
                        <span class="font-size-xs text-muted font-weight-semibold" id="stuMedModalDate">Oct 08, 2026</span>
                    </div>
                    <div class="font-weight-bold text-dark font-size-sm mb-1" id="stuMedModalType">Physician Verified Medical Leave</div>
                    <div class="font-size-sm text-dark mt-2" id="stuMedModalDiagnosis">—</div>
                </div>

                <div class="row font-size-xs mb-3">
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Healthcare Provider:</span>
                        <span class="font-weight-semibold text-dark" id="stuMedModalClinic">—</span>
                    </div>
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Attending Doctor:</span>
                        <span class="font-weight-semibold text-dark" id="stuMedModalDoctor">—</span>
                    </div>
                    <div class="col-12 mt-1">
                        <span class="text-muted d-block">Reviewed & Approved by:</span>
                        <span class="font-weight-semibold text-success" id="stuMedModalApprovedBy">—</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Leave Request Modal --}}
<div class="modal fade" id="leaveRequestModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-bottom py-3 px-4">
                <h6 class="modal-title font-weight-bold text-dark mb-0">Submit Absence Request / Appeal</h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('student.attendance.leave') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Reason Category *</label>
                        <select name="category" class="form-control form-control-sm" required>
                            <option value="Medical / Health Leave">Medical / Health Leave</option>
                            <option value="Dental Appointment">Dental Appointment</option>
                            <option value="Family Emergency">Family Emergency</option>
                            <option value="Approved School Representation">Approved School Representation</option>
                            <option value="Religious Observance">Religious Observance</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="font-size-xs text-muted font-weight-semibold mb-1">Start Date *</label>
                                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="font-size-xs text-muted font-weight-semibold mb-1">End Date *</label>
                                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Reason & Explanation *</label>
                        <textarea name="reason" class="form-control form-control-sm" rows="3" placeholder="Explain the reason or doctor note details..." required></textarea>
                    </div>
                    <div class="text-muted font-size-xs">
                        Doctor certificates can also be submitted to the Attendance Office upon return.
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-navy-student px-3 font-weight-semibold">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Sleek Metric Cards */
.kpi-metric-card {
    cursor: pointer;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 18px 20px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    position: relative;
}
.kpi-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.06);
}
.kpi-metric-card .kpi-label {
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    margin-bottom: 6px;
}
.kpi-metric-card .kpi-number {
    font-size: 32px;
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 6px;
    letter-spacing: -0.5px;
}
.kpi-metric-card .kpi-subtext {
    font-size: 12px;
}

/* Active State on Click */
.kpi-metric-card.active[data-filter="all"] {
    border-color: #10223D;
    background: #F8FAFC;
    box-shadow: 0 0 0 2px rgba(16, 34, 61, 0.15);
}
.kpi-metric-card.active[data-filter="present"] {
    border-color: #10B981;
    background: #F0FDF4;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
}
.kpi-metric-card.active[data-filter="absent"] {
    border-color: #EF4444;
    background: #FFF1F2;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
}
.kpi-metric-card.active[data-filter="excused"] {
    border-color: #F59E0B;
    background: #FFFBEB;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
}

/* Filter Pills */
.btn-filter-pill {
    background: #F1F5F9;
    color: #475569;
    border: none;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    padding: 5px 14px;
    transition: all 0.15s ease;
}
.btn-filter-pill:hover {
    background: #E2E8F0;
    color: #0F172A;
}
.btn-filter-pill.active {
    background: #10223D !important;
    color: #FFFFFF !important;
}

/* Status Badges */
.badge-status {
    display: inline-block;
    padding: 3px 10px;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 6px;
}
.badge-status-present {
    background: #DCFCE7;
    color: #15803D;
}
.badge-status-absent {
    background: #FEE2E2;
    color: #B91C1C;
}
.badge-status-excused {
    background: #FEF3C7;
    color: #B45309;
}

/* Dots */
.badge-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
}
.badge-dot-present { background: #10B981; }
.badge-dot-absent { background: #EF4444; }
.badge-dot-excused { background: #F59E0B; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kpiCards = document.querySelectorAll('#studentAttendanceKpiRow .kpi-metric-card');
    const filterTabs = document.querySelectorAll('#stuRecordsCard .btn-filter-pill');
    const tableRows = document.querySelectorAll('#stuAttendanceTable tbody tr.stu-attendance-row');
    const absentBanner = document.getElementById('stuAbsentNoticeBanner');
    const excusedBanner = document.getElementById('stuExcusedNoticeBanner');
    const presentBanner = document.getElementById('stuPresentNoticeBanner');
    const searchInput = document.getElementById('stuAttendanceSearchInput');

    let currentFilter = 'all';

    window.filterStudentAttendance = function(filter) {
        currentFilter = filter;

        // 1. Update KPI Card Active States
        kpiCards.forEach(card => {
            if (card.getAttribute('data-filter') === filter) {
                card.classList.add('active');
            } else {
                card.classList.remove('active');
            }
        });

        // 2. Update Filter Tabs
        filterTabs.forEach(tab => {
            if (tab.getAttribute('data-filter') === filter) {
                tab.classList.add('active');
            } else {
                tab.classList.remove('active');
            }
        });

        // 3. Show contextual banner
        if (absentBanner) {
            absentBanner.classList.toggle('d-flex', filter === 'absent');
            absentBanner.classList.toggle('d-none', filter !== 'absent');
        }
        if (excusedBanner) {
            excusedBanner.classList.toggle('d-flex', filter === 'excused');
            excusedBanner.classList.toggle('d-none', filter !== 'excused');
        }
        if (presentBanner) {
            presentBanner.classList.toggle('d-flex', filter === 'present');
            presentBanner.classList.toggle('d-none', filter !== 'present');
        }

        // 4. Apply row visibility
        applyRowFilters();
    };

    function applyRowFilters() {
        const query = (searchInput.value || '').toLowerCase().trim();

        tableRows.forEach(row => {
            const status = row.getAttribute('data-status');
            const rowText = row.textContent.toLowerCase();

            const statusMatches = (currentFilter === 'all' || status === currentFilter);
            const searchMatches = (!query || rowText.includes(query));

            row.style.display = (statusMatches && searchMatches) ? '' : 'none';
        });
    }

    // Attach click listeners to KPI Cards
    kpiCards.forEach(card => {
        card.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            filterStudentAttendance(filter);

            const recordsCard = document.getElementById('stuRecordsCard');
            if (recordsCard) {
                recordsCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyRowFilters);
    }

    // Modal Helper for Student Medical Slip
    window.showStudentMedModal = function(ex) {
        document.getElementById('stuMedModalCategory').textContent = ex.status_label || 'Medical Leave';
        document.getElementById('stuMedModalRef').textContent = 'Ref: ' + (ex.certificate_number || 'MED-CERT-2026');
        document.getElementById('stuMedModalType').textContent = ex.type || 'Medical Absence';
        document.getElementById('stuMedModalDate').textContent = (ex.date || '') + ' (' + (ex.day || '') + ')';
        document.getElementById('stuMedModalDiagnosis').textContent = (ex.diagnosis_summary || ex.remarks || 'Authorized medical convalescence.');
        document.getElementById('stuMedModalClinic').textContent = ex.clinic_name || "St. Jude Children's Hospital";
        document.getElementById('stuMedModalDoctor').textContent = ex.doctor_name || 'Dr. Marcus Vance, MD';
        document.getElementById('stuMedModalApprovedBy').textContent = ex.approved_by || 'School Health Office';
        $('#studentMedicalModal').modal('show');
    };
});
</script>
@endsection
