@extends('layouts.master')
@section('page_title', 'Attendance')

@section('content')
{{-- Page Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #10223D; font-size: 24px; letter-spacing: -0.3px;">Attendance</h2>
        <div class="text-muted font-size-sm">
            Attendance records and leave notices for <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>
        </div>
    </div>

    <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 10px;">
        {{-- Multi-Child Switcher --}}
        @if($children->count() > 1)
            @foreach($children as $ch)
                @php
                    $isActive = ($selectedChild && $selectedChild->id == $ch->id);
                    $childPhoto = $ch->user->photo ?: \App\Helpers\Qs::getDefaultUserImage();
                @endphp
                <a href="{{ route('parent.attendance', ['child' => $ch->id]) }}"
                   class="parent-child-pill {{ $isActive ? 'active' : 'inactive' }}">
                    <img src="{{ $childPhoto }}" class="rounded-circle mr-2" style="width: 24px; height: 24px; object-fit: cover;">
                    <span style="font-size: 12.5px; font-weight: 600;">{{ $ch->user->name }}</span>
                </a>
            @endforeach
        @endif

        <button type="button" class="btn btn-sm font-weight-semibold px-3 py-2" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px;" data-toggle="modal" data-target="#absenceExcuseModal">
            <i class="icon-plus2 mr-1"></i> Submit Excuse Note
        </button>
    </div>
</div>

@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #ECFDF5; border-color: #10B981; color: #065F46; border-radius: 10px;">
        <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i></span> {{ session('flash_success') }}
    </div>
@endif

{{-- 4 Sleek KPI Metric Cards --}}
<div class="row mb-4" id="attendanceKpiRow">
    <!-- Card 1: Attendance Rate -->
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="kpi-metric-card active" data-filter="all" id="kpiCardAll">
            <div class="kpi-label">Attendance Rate</div>
            <div class="kpi-number text-dark">{{ $attendanceStats['rate'] }}%</div>
            <div class="kpi-subtext text-muted">Minimum required: 85%</div>
        </div>
    </div>

    <!-- Card 2: Days Present (92) -->
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="kpi-metric-card" data-filter="present" id="kpiCardPresent">
            <div class="kpi-label text-success">Days Present</div>
            <div class="kpi-number text-success">{{ $attendanceStats['present'] }}</div>
            <div class="kpi-subtext text-muted">Out of {{ $attendanceStats['total_days'] }} school sessions</div>
        </div>
    </div>

    <!-- Card 3: Days Absent (5) -->
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="kpi-metric-card" data-filter="absent" id="kpiCardAbsent">
            <div class="kpi-label text-danger">Days Absent</div>
            <div class="kpi-number text-danger">{{ $attendanceStats['absent'] }}</div>
            <div class="kpi-subtext text-muted">Unexcused leaves</div>
        </div>
    </div>

    <!-- Card 4: Excused Leaves (3) -->
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="kpi-metric-card" data-filter="excused" id="kpiCardExcused">
            <div class="kpi-label" style="color: #B45309;">Excused Leaves</div>
            <div class="kpi-number" style="color: #B45309;">{{ $attendanceStats['excused'] }}</div>
            <div class="kpi-subtext text-muted">Medical / Approved notices</div>
        </div>
    </div>
</div>

{{-- Attendance Records Section --}}
<div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;" id="recordsCard">
    {{-- Header with Search & Filter Tabs --}}
    <div class="p-3 bg-white border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        {{-- Filter Tabs --}}
        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
            <button type="button" class="btn btn-sm btn-filter-pill active" data-filter="all" onclick="filterAttendance('all')">
                All (100)
            </button>
            <button type="button" class="btn btn-sm btn-filter-pill" data-filter="present" onclick="filterAttendance('present')">
                Present (92)
            </button>
            <button type="button" class="btn btn-sm btn-filter-pill" data-filter="absent" onclick="filterAttendance('absent')">
                Absent (5)
            </button>
            <button type="button" class="btn btn-sm btn-filter-pill" data-filter="excused" onclick="filterAttendance('excused')">
                Excused (3)
            </button>
        </div>

        {{-- Search Input --}}
        <div class="mt-3 mt-md-0 d-flex align-items-center">
            <div class="input-group input-group-sm" style="width: 220px;">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0"><i class="icon-search4 font-size-xs text-muted"></i></span>
                </div>
                <input type="text" id="attendanceSearchInput" class="form-control border-left-0" placeholder="Search date or remark..." style="border-radius: 0 6px 6px 0;">
            </div>
        </div>
    </div>

    {{-- Contextual Action Banners (Clean, 1-line, shown only when respective filter is active) --}}
    <div id="absentNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #FFF1F2; border-color: #FECDD3 !important;">
        <div class="d-flex align-items-center">
            <span class="badge badge-danger p-1 mr-2" style="background: #EF4444;"><i class="icon-warning22 font-size-xs"></i></span>
            <span class="font-size-sm text-danger font-weight-semibold">5 unexcused absences on record. You can submit an excuse note for review.</span>
        </div>
        <button type="button" class="btn btn-sm btn-danger py-1 px-3 font-weight-semibold" style="background: #4E0D1B; border: none; border-radius: 6px;" data-toggle="modal" data-target="#absenceExcuseModal">
            Submit Note
        </button>
    </div>

    <div id="excusedNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #FFFBEB; border-color: #FDE68A !important;">
        <div class="d-flex align-items-center">
            <span class="badge p-1 mr-2" style="background: #D5AF62; color: #10223D;"><i class="icon-file-check font-size-xs"></i></span>
            <span class="font-size-sm font-weight-semibold" style="color: #92400E;">3 excused leaves on file. Verified by the school health office.</span>
        </div>
        <span class="badge badge-light border text-muted font-size-xs">Standing protected</span>
    </div>

    <div id="presentNoticeBanner" class="p-3 border-bottom justify-content-between align-items-center d-none" style="background: #F0FDF4; border-color: #BBF7D0 !important;">
        <div class="d-flex align-items-center">
            <span class="badge badge-success p-1 mr-2" style="background: #10B981;"><i class="icon-checkmark-circle font-size-xs"></i></span>
            <span class="font-size-sm text-success font-weight-semibold">92 sessions present (96.7% punctuality rate).</span>
        </div>
        <span class="badge badge-light border text-muted font-size-xs">Regular attendance</span>
    </div>

    {{-- Clean Table View --}}
    <div class="table-responsive" style="max-height: 560px; overflow: auto; -webkit-overflow-scrolling: touch;">
        <table class="table table-hover mb-0" id="attendanceTable" style="min-width: 620px;">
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
                    <tr class="attendance-row" data-status="{{ $log['status'] }}">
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
                                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold py-1 px-2 font-size-xs" onclick="showMedicalModal({{ json_encode($log) }})">
                                    <i class="icon-file-text mr-1"></i> View Note
                                </button>
                            @elseif($log['status'] === 'absent')
                                <button type="button" class="btn btn-sm btn-outline-danger font-weight-semibold py-1 px-2 font-size-xs" onclick="openExcuseModalWithDate('{{ $log['date'] }}', '{{ $log['id'] }}')">
                                    <i class="icon-paperplane mr-1"></i> Submit Note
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

{{-- Submitted Absence & Leave Notices (Real-time DB synchronization) --}}
<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px; overflow: hidden;">
    <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h6 class="font-weight-bold mb-0" style="color: #10223D; font-size: 15px;">
                <i class="icon-file-text2 mr-2" style="color: #4E0D1B;"></i> Absence & Leave Notices History
            </h6>
            <span class="font-size-xs text-muted">Petitions and excuse notes submitted directly to homeroom faculty</span>
        </div>
        <button type="button" class="btn btn-sm font-weight-semibold px-3 py-1" style="background: #4E0D1B; color: #FFFFFF; border-radius: 6px; font-size: 12px;" data-toggle="modal" data-target="#absenceExcuseModal">
            <i class="icon-plus2 mr-1"></i> New Excuse Note
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead style="background: #F8FAFC;">
                <tr class="font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px; border-bottom: 1px solid #E2E8F0;">
                    <th style="padding: 12px 16px;">Date of Absence</th>
                    <th style="padding: 12px 16px;">Reason</th>
                    <th style="padding: 12px 16px;">Details / Remarks</th>
                    <th style="padding: 12px 16px;">Submitted</th>
                    <th style="padding: 12px 16px; text-align: right;">Review Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaveRequests ?? [] as $lr)
                    @php
                        $excuseDate = $lr->excuse_date ? \Carbon\Carbon::parse($lr->excuse_date)->format('M d, Y') : '—';
                        $createdDate = $lr->created_at ? $lr->created_at->format('M d, Y') : 'Recently';
                        $statusClass = $lr->status === 'approved' ? 'badge-success' : ($lr->status === 'rejected' ? 'badge-danger' : 'badge-warning');
                        $statusLabel = $lr->status === 'approved' ? 'Approved by Class Teacher' : ($lr->status === 'rejected' ? 'Declined by Faculty' : 'Pending Teacher Review');
                    @endphp
                    <tr>
                        <td style="padding: 12px 16px;">
                            <div class="font-weight-semibold text-dark">{{ $excuseDate }}</div>
                            <div class="font-size-xs text-muted">{{ $lr->excuse_date ? \Carbon\Carbon::parse($lr->excuse_date)->format('l') : '' }}</div>
                        </td>
                        <td style="padding: 12px 16px;">
                            <span class="badge badge-light border text-dark font-weight-semibold px-2 py-1" style="font-size: 11.5px;">
                                {{ $lr->reason }}
                            </span>
                        </td>
                        <td style="padding: 12px 16px;" class="font-size-sm text-muted">
                            {{ $lr->remarks ?: 'No additional notes provided' }}
                        </td>
                        <td style="padding: 12px 16px;" class="font-size-xs text-muted">
                            {{ $createdDate }}
                        </td>
                        <td style="padding: 12px 16px; text-align: right;">
                            <span class="badge {{ $statusClass }} px-2 py-1 font-weight-semibold" style="font-size: 11px;">
                                @if($lr->status === 'approved')
                                    <i class="icon-checkmark3 mr-1 font-size-xs"></i>
                                @elseif($lr->status === 'rejected')
                                    <i class="icon-cross2 mr-1 font-size-xs"></i>
                                @else
                                    <i class="icon-history mr-1 font-size-xs"></i>
                                @endif
                                {{ $statusLabel }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted font-size-sm">
                            <i class="icon-file-empty mr-1"></i> No excuse notes submitted yet for this student.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal 1: Submit Excuse Note --}}
<div class="modal fade" id="absenceExcuseModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-bottom py-3 px-4">
                <h6 class="modal-title font-weight-bold text-dark mb-0">Submit Absence Excuse Note</h6>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post" action="{{ route('parent.attendance.excuse') }}">
                @csrf
                <input type="hidden" name="student_id" value="{{ $selectedChild?->id }}">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Student</label>
                        <input type="text" class="form-control form-control-sm" value="{{ $selectedChild?->user?->name ?? 'No Child Linked' }} ({{ $selectedChild?->my_class?->name ?? '' }})" disabled>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Date of Absence *</label>
                        <input type="date" id="modalExcuseDate" name="excuse_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Reason for Absence *</label>
                        <select name="reason" class="form-control form-control-sm" required>
                            <option value="Medical Illness / Doctor Visit">Medical Illness / Doctor Visit</option>
                            <option value="Dental Appointment">Dental Appointment</option>
                            <option value="Family Emergency">Family Emergency</option>
                            <option value="Approved School Representation">Approved School Representation</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-size-xs text-muted font-weight-semibold mb-1">Explanation / Doctor Details *</label>
                        <textarea id="modalExcuseRemarks" name="remarks" class="form-control form-control-sm" rows="3" placeholder="Explain the reason or provide doctor's name / clinic..." required></textarea>
                    </div>
                    <div class="text-muted font-size-xs">
                        Submitted notes are sent directly to the homeroom teacher for review.
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm font-weight-semibold px-3" style="background: #4E0D1B; color: #FFFFFF;">
                        Submit Note
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Medical Certificate / Leave Note --}}
<div class="modal fade" id="medicalCertificateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header border-bottom py-3 px-4">
                <div class="d-flex align-items-center">
                    <i class="icon-file-check text-success mr-2 font-size-lg"></i>
                    <div>
                        <h6 class="modal-title font-weight-bold text-dark mb-0">Medical Leave Note</h6>
                        <span class="font-size-xs text-muted" id="medModalRef">Ref: MED-CERT-2026-8841</span>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 bg-light rounded mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge badge-success px-2 py-1 font-size-xs" id="medModalCategory">Approved Medical Leave</span>
                        <span class="font-size-xs text-muted font-weight-semibold" id="medModalDate">Oct 08, 2026</span>
                    </div>
                    <div class="font-weight-bold text-dark font-size-sm mb-1" id="medModalType">Physician Verified Medical Leave</div>
                    <div class="font-size-sm text-dark mt-2" id="medModalDiagnosis">—</div>
                </div>

                <div class="row font-size-xs mb-3">
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Healthcare Provider:</span>
                        <span class="font-weight-semibold text-dark" id="medModalClinic">—</span>
                    </div>
                    <div class="col-6 mb-2">
                        <span class="text-muted d-block">Attending Doctor:</span>
                        <span class="font-weight-semibold text-dark" id="medModalDoctor">—</span>
                    </div>
                    <div class="col-12 mt-1">
                        <span class="text-muted d-block">Reviewed & Approved by:</span>
                        <span class="font-weight-semibold text-success" id="medModalApprovedBy">—</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold" onclick="window.print()">
                    <i class="icon-printer mr-1"></i> Print
                </button>
            </div>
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
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 10px;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 6px;
    white-space: nowrap !important;
    word-break: keep-all !important;
    overflow-wrap: normal !important;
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
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kpiCards = document.querySelectorAll('.kpi-metric-card');
    const filterTabs = document.querySelectorAll('.btn-filter-pill');
    const tableRows = document.querySelectorAll('#attendanceTable tbody tr.attendance-row');
    const absentBanner = document.getElementById('absentNoticeBanner');
    const excusedBanner = document.getElementById('excusedNoticeBanner');
    const presentBanner = document.getElementById('presentNoticeBanner');
    const searchInput = document.getElementById('attendanceSearchInput');

    let currentFilter = 'all';

    window.filterAttendance = function(filter) {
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
            filterAttendance(filter);

            const recordsCard = document.getElementById('recordsCard');
            if (recordsCard) {
                recordsCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyRowFilters);
    }

    // Modal Helper for Excusing Date
    window.openExcuseModalWithDate = function(dateStr, incidentId) {
        const dateInput = document.getElementById('modalExcuseDate');
        const remarksInput = document.getElementById('modalExcuseRemarks');
        if (dateInput) {
            try {
                const d = new Date(dateStr);
                const iso = d.toISOString().split('T')[0];
                dateInput.value = iso;
            } catch (e) {
                dateInput.value = dateStr;
            }
        }
        if (remarksInput) {
            remarksInput.value = 'Excuse note for absence on ' + dateStr + '.';
        }
        $('#absenceExcuseModal').modal('show');
    };

    // Modal Helper for Medical Slip
    window.showMedicalModal = function(ex) {
        document.getElementById('medModalCategory').textContent = ex.status_label || 'Medical Leave';
        document.getElementById('medModalRef').textContent = 'Ref: ' + (ex.certificate_number || 'MED-CERT-2026');
        document.getElementById('medModalType').textContent = ex.type || 'Medical Absence';
        document.getElementById('medModalDate').textContent = (ex.date || '') + ' (' + (ex.day || '') + ')';
        document.getElementById('medModalDiagnosis').textContent = (ex.diagnosis_summary || ex.remarks || 'Authorized medical convalescence.');
        document.getElementById('medModalClinic').textContent = ex.clinic_name || "St. Jude Children's Hospital";
        document.getElementById('medModalDoctor').textContent = ex.doctor_name || 'Dr. Marcus Vance, MD';
        document.getElementById('medModalApprovedBy').textContent = ex.approved_by || 'School Health Office';
        $('#medicalCertificateModal').modal('show');
    };
});
</script>
@endsection
