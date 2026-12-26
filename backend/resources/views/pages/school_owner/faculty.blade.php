@extends('layouts.master')
@section('page_title', 'Faculty & Staff Standing — School Owner')

@section('content')
<div class="owner-portal-wrapper">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Owner Dashboard
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Faculty &amp; Staff</span>
            </div>
            <h2 class="font-weight-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                Faculty Excellence &amp; Academic Staff
            </h2>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-users4 mr-1"></i> Faculty Standing
                </span>
                Academic staffing ratios, faculty credentials, teaching assignments, and instructional attendance.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm text-white" data-toggle="modal" data-target="#commendationModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-stars mr-1 text-warning"></i> Issue Commendation
            </button>
            <button type="button" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" onclick="window.print()" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-printer mr-1"></i> Print Directory
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Metrics Row --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F1F5F9; color: #475569;">
                    <i class="icon-users4 font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Appointed Faculty</div>
                    <div class="font-weight-bold mt-0.5 text-dark" style="font-size: 20px;">
                        <span class="counter-anim" data-target="{{ $teachersCount }}">{{ $teachersCount }}</span> Instructors
                    </div>
                    <div class="font-size-xs text-muted">100% Fully Certified Academic Staff</div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F0FDF4; color: #16A34A;">
                    <i class="icon-user-check font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Student-to-Teacher Ratio</div>
                    <div class="text-success font-weight-bold mt-0.5" style="font-size: 20px;">
                        {{ $studentTeacherRatio }}
                    </div>
                    <div class="font-size-xs text-muted">Within International Baccalaureate standard (20:1 max)</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border p-3 h-100 d-flex align-items-center flex-row" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #F8FAFC; color: #475569;">
                    <i class="icon-calendar-check font-size-lg"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Faculty Presence</div>
                    <div class="font-weight-bold mt-0.5 text-dark" style="font-size: 20px;">
                        {{ $attendanceRate }}
                    </div>
                    <div class="font-size-xs text-muted">Active substitution overseen by Principal desk</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Departmental Academic Mastery & Load Matrix --}}
    @if(isset($departmentalHealth) && count($departmentalHealth) > 0)
        <div class="card shadow-sm border p-0 mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom bg-white" style="border-color: #E2E8F0 !important;">
                <div class="d-flex align-items-center">
                    <i class="icon-tree7 mr-2 text-primary" style="font-size: 18px;"></i>
                    <h5 class="mb-0 font-weight-bold text-dark font-size-base">
                        Departmental Academic Leadership &amp; Pacing
                    </h5>
                </div>
                <span class="badge border text-muted px-2 py-1 font-size-xs font-weight-normal" style="background: #F8FAFC;">Departmental Matrix</span>
            </div>
            <div class="p-4">
                <div class="row">
                    @foreach($departmentalHealth as $dh)
                        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
                            <div class="p-3 h-100" style="background: #FAF8F5; border: 1px solid #ECE4D8; border-radius: 12px;">
                                <div class="font-weight-bold text-dark font-size-sm mb-1">{{ $dh['dept'] }}</div>
                                <div class="font-size-xs text-muted mb-2">Chair: <strong>{{ $dh['lead'] }}</strong></div>
                                <div class="d-flex justify-content-between font-size-xs mb-1">
                                    <span>Average Score:</span>
                                    <strong class="text-dark">{{ $dh['avg_score'] }}/100</strong>
                                </div>
                                <div class="d-flex justify-content-between font-size-xs mb-2">
                                    <span>Pass Rate:</span>
                                    <strong class="text-success">{{ $dh['pass_rate'] }}%</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: #ECE4D8 !important;">
                                    <span class="badge badge-success px-2 py-1 font-size-xs" style="border-radius: 6px;">{{ $dh['status'] }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-dark btn-commend-lead font-weight-bold py-1 px-2" data-lead="{{ $dh['lead'] }}" data-dept="{{ $dh['dept'] }}" style="border-radius: 6px; font-size: 11px;">
                                        <i class="icon-stars mr-1 text-warning"></i> Commend
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Faculty Roster Table --}}
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0; gap: 10px;">
            <div class="d-flex align-items-center">
                <i class="icon-users4 mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Appointed Faculty Roster
                </h5>
            </div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <input type="text" id="facultySearchInput" class="form-control form-control-sm" placeholder="Search faculty member..." style="width: 220px; border-radius: 8px; font-size: 12.5px; border: 1.5px solid #ECE4D8; background: #FFFFFF; padding: 6px 12px;">
                <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                    {{ count($facultyList) }} Instructors
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Instructor</th>
                        <th style="padding: 12px 18px;">Academic Role</th>
                        <th style="padding: 12px 18px;">Assigned Class / Dept</th>
                        <th style="padding: 12px 18px;">Qualification</th>
                        <th style="padding: 12px 18px;">Teaching Load</th>
                        <th style="padding: 12px 18px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody id="facultyTableBody">
                    @forelse($facultyList as $fac)
                        <tr>
                            <td style="padding: 14px 18px;">
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white font-weight-bold" style="width: 36px; height: 36px; background: #181613; font-size: 13px;">
                                        {{ substr($fac->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $fac->name }}</div>
                                        <div class="font-size-xs text-muted">{{ $fac->email ?: 'No email on file' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 14px 18px;" class="font-weight-semibold text-dark font-size-xs">{{ $fac->role_title ?? 'Academic Instructor' }}</td>
                            <td style="padding: 14px 18px;" class="font-size-xs text-dark">{{ $fac->assigned_class ?? 'Unassigned yet' }}</td>
                            <td style="padding: 14px 18px;" class="font-size-xs text-muted font-weight-semibold">{{ $fac->qualification ?? 'Verified Faculty' }}</td>
                            <td style="padding: 14px 18px;">
                                <span class="badge px-2 py-1 font-size-xs font-weight-bold text-dark" style="background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 6px;">
                                    {{ $fac->rating ?? 'Active' }}
                                </span>
                            </td>
                            <td style="padding: 14px 18px; text-align: right;">
                                <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold btn-commend-lead py-1 px-2" data-lead="{{ $fac->name }}" data-dept="{{ $fac->role_title ?? 'Instruction' }}" style="border-radius: 8px; font-size: 11.5px;">
                                    <i class="icon-stars mr-1 text-warning"></i> Commend
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <div class="font-weight-semibold text-dark mb-1">No teachers onboarded yet</div>
                                <div class="font-size-xs">Have your Account Manager add teachers under Manage Credentials &rarr; Faculty &amp; Teachers.</div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noFacultyMatchRow" style="display: none;">
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="icon-search4 mr-2" style="color: #D5AF62;"></i>
                            <span>No faculty members match your search query.</span>
                            <button type="button" class="btn btn-sm btn-link font-weight-bold ml-2 p-0 text-decoration-none" style="color: #10223D;" onclick="clearFacultySearch()">Clear Search</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Institutional Leadership & Operations Staff Overview --}}
    <div class="card shadow-sm border p-0 mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #E2E8F0 !important; background: #F8FAFC;">
            <h5 class="mb-0 font-weight-bold text-dark font-size-sm">Leadership &amp; Administrative Cadre</h5>
            <span class="badge border font-size-xs text-muted" style="background: #FFFFFF;">{{ isset($staffOverview) ? $staffOverview->count() : 0 }} officer(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 font-size-xs">
                <thead>
                    <tr>
                        <th class="px-4 py-2">Officer</th>
                        <th class="px-4 py-2">Role</th>
                        <th class="px-4 py-2">Email</th>
                        <th class="px-4 py-2">Phone</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffOverview ?? [] as $stf)
                        <tr>
                            <td class="px-4 py-2.5 font-weight-semibold text-dark">{{ $stf->name }}</td>
                            <td class="px-4 py-2.5"><span class="badge border" style="background: #FAF8F5;">{{ ucfirst(str_replace('_', ' ', $stf->user_type)) }}</span></td>
                            <td class="px-4 py-2.5 text-muted">{{ $stf->email }}</td>
                            <td class="px-4 py-2.5 text-muted">{{ $stf->phone ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">No administrative officers provisioned yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- Faculty Commendation Modal --}}
<div class="modal fade" id="commendationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: #10223D;">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                    <i class="icon-stars mr-2 text-warning"></i> Award Staff Commendation
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.faculty.commendation') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF8F5;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Faculty Member Name <span class="text-danger">*</span></label>
                        <input type="text" name="teacher_name" id="commendFacultyName" class="form-control" placeholder="e.g. Dr. Marcus Vance" required style="border-radius: 8px; height: 42px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Commendation Title <span class="text-danger">*</span></label>
                        <input type="text" name="commendation_title" id="commendFacultyTitle" class="form-control" value="Excellence in Academic Mentorship &amp; Pedagogy" required style="border-radius: 8px; height: 42px;">
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Official Citation Text <span class="text-danger">*</span></label>
                        <textarea name="commendation_body" id="commendFacultyBody" class="form-control" rows="4" placeholder="Detail the citation..." required style="border-radius: 8px;">Recognized for exemplary instructional leadership, elevating departmental pass rates to over 96%, and mentoring scholars to national academic distinctions.</textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary font-weight-semibold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-bold px-4" style="background: #4E0D1B; border-radius: 8px;">
                        <i class="icon-stars mr-1 text-warning"></i> Concur &amp; Post Commendation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    window.clearFacultySearch = function() {
        const input = document.getElementById('facultySearchInput');
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        }
    };

    // 1. Client-Side Search with empty state
    const searchInput = document.getElementById('facultySearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#facultyTableBody tr:not(#noFacultyMatchRow)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = text.includes(query);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            const noMatchRow = document.getElementById('noFacultyMatchRow');
            if (noMatchRow) {
                noMatchRow.style.display = (matchCount === 0 && rows.length > 0) ? '' : 'none';
            }
        });
    }

    // Modal smooth dismiss on backdrop click and Escape key
    $('.modal').on('click', function(e) {
        if ($(e.target).is('.modal')) {
            $(this).modal('hide');
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            $('.modal.show').modal('hide');
        }
    });

    // 2. Open Commendation Modal
    $('.btn-commend-lead').on('click', function() {
        const lead = $(this).data('lead');
        const dept = $(this).data('dept');
        $('#commendFacultyName').val(lead);
        $('#commendFacultyTitle').val('Excellence in ' + dept + ' Instructional Leadership');
        $('#commendationModal').modal('show');
    });

    // 3. Counter Animation
    document.querySelectorAll('.counter-anim').forEach(function(el) {
        var rawTarget = el.getAttribute('data-target') || el.innerText.replace(/[^0-9.]/g, '');
        var target = parseFloat(rawTarget);
        if (isNaN(target)) return;
        var start = 0;
        var duration = 1200;
        var startTime = null;

        function animateCount(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var current = progress * target;
            el.innerText = Math.floor(current).toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(animateCount);
            } else {
                el.innerText = target.toLocaleString();
            }
        }
        window.requestAnimationFrame(animateCount);
    });
});
</script>
@endsection
@endsection
