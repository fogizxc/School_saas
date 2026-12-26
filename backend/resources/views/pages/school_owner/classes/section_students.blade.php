@extends('layouts.master')
@section('page_title', ($section->my_class->name ?? 'Class') . ' - Section ' . $section->name . ' Scholars Dossier')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- 1. Top Header Banner --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; background: #10223D; color: #FAF6F0;">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <div class="d-flex align-items-center mb-2 flex-wrap" style="gap: 8px;">
                        <a href="{{ route('owner.classes') }}" class="badge px-2.5 py-1 text-uppercase font-weight-bold text-decoration-none" style="background: rgba(255, 255, 255, 0.15); color: #FAF6F0; font-size: 11px;">
                            <i class="icon-arrow-left52 mr-1"></i> Back to Classes
                        </a>
                        <span class="badge px-2.5 py-1 text-uppercase font-weight-bold" style="background: rgba(213, 175, 98, 0.25); color: #F5D99B; font-size: 11px; border: 1px solid rgba(213, 175, 98, 0.35);">
                            <i class="icon-shield-check mr-1"></i> School Owner Academic &amp; Scholar Oversight
                        </span>
                    </div>
                    <h2 class="font-weight-bold mb-1" style="font-size: 26px; letter-spacing: -0.5px; color: #FFFFFF;">
                        {{ $section->my_class->name ?? 'Class' }} &ndash; Section {{ $section->name }} Scholars Desk
                    </h2>
                    <p class="mb-0 text-white-50 font-size-sm" style="max-width: 720px;">
                        End-to-end roster of scholars: examine each student's scholastic grades, parent &amp; emergency contacts,
                        financial fee clearance, and daily attendance records.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3 mt-md-0">
                    <a href="{{ route('owner.fee_structures', ['class_id' => $section->my_class_id]) }}" class="btn font-weight-bold px-3 py-2 text-white shadow-sm" style="background: #4E0D1B; border: 1px solid rgba(213, 175, 98, 0.45); border-radius: 10px; font-size: 13px;">
                        <i class="icon-calculator2 mr-1 text-warning"></i> Class Fee Structure
                    </a>
                </div>
            </div>

            {{-- Stat Cards Strip --}}
            @php
                $totalEnrolled = $students->count();
                $clearedFeesCount = $students->where('fee_status', 'Cleared')->count();
                $overdueFeesCount = $students->where('fee_status', 'Overdue')->count();
                $avgPerfScore = $students->whereNotNull('avg_score')->avg('avg_score');
            @endphp
            <div class="row mt-4 pt-3 border-top" style="border-color: rgba(255, 255, 255, 0.1) !important;">
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Enrolled Students</div>
                    <div class="font-weight-bold text-white mt-1" style="font-size: 24px;">{{ $totalEnrolled }}</div>
                </div>
                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Class Teacher</div>
                    <div class="font-weight-bold text-warning mt-1 text-truncate" style="font-size: 18px;">
                        <i class="icon-user-tie mr-1"></i> {{ $section->teacher ? $section->teacher->name : 'Unassigned' }}
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Class Average Score</div>
                    <div class="font-weight-bold text-info mt-1" style="font-size: 24px;">
                        {{ $avgPerfScore ? round($avgPerfScore, 1) . '%' : 'N/A' }}
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Fee Clearance</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: {{ $overdueFeesCount > 0 ? '#F87171' : '#4ADE80' }};">
                        {{ $clearedFeesCount }} Cleared <span class="text-white-50 font-size-xs font-weight-normal">({{ $overdueFeesCount }} Overdue)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Search & Filter Bar --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; background: #FFFFFF;">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center flex-grow-1 mr-md-3">
                    <div class="input-group" style="max-width: 420px;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-light border-right-0" style="border-radius: 10px 0 0 10px; border-color: #E2E8F0;">
                                <i class="icon-search4 text-muted"></i>
                            </span>
                        </div>
                        <input type="text" id="scholarSearchInput" class="form-control border-left-0" placeholder="Search by name, roll no, adm no, or parent..." style="border-radius: 0 10px 10px 0; border-color: #E2E8F0; font-size: 13.5px;" onkeyup="filterScholars()">
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <button type="button" class="btn btn-sm btn-light border font-weight-bold filter-btn active" data-filter="all" onclick="applyFilter('all', this)" style="border-radius: 8px;">
                        All ({{ $totalEnrolled }})
                    </button>
                    <button type="button" class="btn btn-sm btn-light border font-weight-bold filter-btn text-success" data-filter="cleared" onclick="applyFilter('cleared', this)" style="border-radius: 8px;">
                        Fee Cleared ({{ $clearedFeesCount }})
                    </button>
                    <button type="button" class="btn btn-sm btn-light border font-weight-bold filter-btn text-danger" data-filter="overdue" onclick="applyFilter('overdue', this)" style="border-radius: 8px;">
                        Overdue ({{ $overdueFeesCount }})
                    </button>
                    <button type="button" class="btn btn-sm btn-light border font-weight-bold filter-btn text-primary" data-filter="distinction" onclick="applyFilter('distinction', this)" style="border-radius: 8px;">
                        High Performers (75%+)
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Scholars List --}}
    @if($students->isEmpty())
        <div class="card shadow-sm border-0 text-center py-5" style="border-radius: 16px; background: #FFFFFF;">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #F1F5F9; color: #64748B;">
                <i class="icon-users4" style="font-size: 32px;"></i>
            </div>
            <h4 class="font-weight-bold text-dark mb-1">No Scholars Enrolled in This Section</h4>
            <p class="text-muted font-size-sm mb-3" style="max-width: 480px; margin: 0 auto;">
                Scholars can be enrolled into <strong>{{ $section->my_class->name }} &ndash; Section {{ $section->name }}</strong> by the Account Manager via the Centralized Student Desk.
            </p>
            <div>
                <a href="{{ route('owner.classes') }}" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" style="background: #10223D; border-radius: 10px;">
                    <i class="icon-arrow-left52 mr-1"></i> Back to Classes &amp; Sections
                </a>
            </div>
        </div>
    @else
        <div class="row" id="scholarsGrid">
            @foreach($students as $st)
                @php
                    $isDistinction = ($st->avg_score !== null && $st->avg_score >= 75);
                    $filterTag = 'all';
                    if ($st->fee_status === 'Cleared') $filterTag .= ' cleared';
                    if ($st->fee_status === 'Overdue') $filterTag .= ' overdue';
                    if ($isDistinction) $filterTag .= ' distinction';
                @endphp
                <div class="col-12 col-xl-6 mb-4 scholar-card-col" data-tags="{{ $filterTag }}" data-search="{{ strtolower($st->name . ' ' . $st->adm_no . ' ' . $st->roll_number . ' ' . $st->father_name . ' ' . $st->mother_name) }}">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 14px; background: #FFFFFF; transition: transform 0.15s ease;">
                        <div class="card-body p-4">

                            {{-- Header: Avatar, Name, Admission, Clearance Pill --}}
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3 position-relative">
                                        <img src="{{ $st->photo }}" alt="{{ $st->name }}" class="rounded-circle border shadow-sm" style="width: 54px; height: 54px; object-fit: cover; border-color: #E2E8F0;">
                                        @if($st->fee_status === 'Cleared')
                                            <span class="badge badge-success rounded-circle position-absolute" style="bottom: 0; right: 0; width: 16px; height: 16px; padding: 0; border: 2px solid #FFFFFF;" title="Fee Cleared"></span>
                                        @elseif($st->fee_status === 'Overdue')
                                            <span class="badge badge-danger rounded-circle position-absolute" style="bottom: 0; right: 0; width: 16px; height: 16px; padding: 0; border: 2px solid #FFFFFF;" title="Fee Overdue"></span>
                                        @endif
                                    </div>
                                    <div>
                                        <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                                            {{ $st->name }}
                                        </h5>
                                        <div class="d-flex align-items-center flex-wrap font-size-xs text-muted mt-0.5" style="gap: 6px;">
                                            <span><strong>Adm:</strong> {{ $st->adm_no }}</span>
                                            <span>&bull;</span>
                                            <span><strong>Roll:</strong> {{ $st->roll_number }}</span>
                                            <span>&bull;</span>
                                            <span>{{ $st->gender }} (DOB: {{ $st->dob }})</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    @if($st->fee_status === 'Cleared')
                                        <span class="badge px-2.5 py-1 font-weight-bold" style="background: #DCFCE7; color: #166534; border-radius: 8px; font-size: 11.5px;">
                                            <i class="icon-checkmark2 mr-0.5"></i> Cleared
                                        </span>
                                    @elseif($st->fee_status === 'Overdue')
                                        <span class="badge px-2.5 py-1 font-weight-bold" style="background: #FEE2E2; color: #991B1B; border-radius: 8px; font-size: 11.5px;">
                                            <i class="icon-alert mr-0.5"></i> Overdue: ₹{{ number_format($st->fee_balance, 0) }}
                                        </span>
                                    @else
                                        <span class="badge badge-light border px-2.5 py-1 font-weight-bold text-muted" style="border-radius: 8px; font-size: 11.5px;">
                                            Unbilled
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Two-Box Split: Academic Performance & Parent Details --}}
                            <div class="row mb-3" style="row-gap: 10px;">

                                {{-- Box A: Academic Standing --}}
                                <div class="col-sm-6">
                                    <div class="p-3 rounded h-100" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="font-weight-bold font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px;">
                                                <i class="icon-graduation2 mr-1 text-primary"></i> Academic Score
                                            </span>
                                            <span class="badge badge-{{ $st->badge_color }} px-2 py-0.5 font-weight-bold" style="font-size: 10.5px; border-radius: 6px;">
                                                {{ $st->gpa_grade }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-baseline mb-1">
                                            <span class="font-weight-black text-dark mr-1" style="font-size: 20px; font-weight: 800;">
                                                {{ $st->avg_score !== null ? $st->avg_score . '%' : 'No Marks Yet' }}
                                            </span>
                                            <span class="font-size-xs text-muted">
                                                ({{ $st->marks_count }} subjects graded)
                                            </span>
                                        </div>
                                        @if($st->marks->isNotEmpty())
                                            <div class="d-flex flex-wrap font-size-xs mt-1" style="gap: 4px;">
                                                @foreach($st->marks->take(3) as $mk)
                                                    <span class="badge badge-light border text-dark px-1.5 py-0.5" style="font-size: 10px;">
                                                        {{ $mk->subject }}: <strong>{{ $mk->score }}</strong>
                                                    </span>
                                                @endforeach
                                                @if($st->marks->count() > 3)
                                                    <span class="badge badge-light border text-muted px-1.5 py-0.5" style="font-size: 10px;">
                                                        +{{ $st->marks->count() - 3 }} more
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Box B: Parent & Emergency Contacts --}}
                                <div class="col-sm-6">
                                    <div class="p-3 rounded h-100" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                                        <span class="font-weight-bold font-size-xs text-uppercase text-muted d-block mb-2" style="letter-spacing: 0.5px;">
                                            <i class="icon-users mr-1" style="color: #4E0D1B;"></i> Parent &amp; Guardian
                                        </span>
                                        <div class="font-size-xs mb-1">
                                            <strong class="text-dark">Father:</strong> {{ $st->father_name }}
                                            @if($st->father_phone && $st->father_phone !== '—')
                                                <a href="tel:{{ $st->father_phone }}" class="text-primary font-weight-bold ml-1" title="Call Father">
                                                    <i class="icon-phone2 font-size-xs"></i> {{ $st->father_phone }}
                                                </a>
                                            @endif
                                        </div>
                                        <div class="font-size-xs mb-1">
                                            <strong class="text-dark">Mother:</strong> {{ $st->mother_name }}
                                            @if($st->mother_phone && $st->mother_phone !== '—')
                                                <a href="tel:{{ $st->mother_phone }}" class="text-primary font-weight-bold ml-1" title="Call Mother">
                                                    <i class="icon-phone2 font-size-xs"></i> {{ $st->mother_phone }}
                                                </a>
                                            @endif
                                        </div>
                                        <div class="font-size-xs text-muted text-truncate" title="{{ $st->address }}">
                                            <i class="icon-location4 mr-0.5 font-size-xs"></i> {{ $st->address }}
                                        </div>
                                    </div>
                                </div>

                            </div>

                            {{-- Footer Strip: Fee Paid/Due, Attendance %, and View 360° Dossier Action --}}
                            <div class="d-flex align-items-center justify-content-between pt-2 border-top flex-wrap" style="gap: 10px; border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center font-size-xs text-muted flex-wrap" style="gap: 12px;">
                                    <span>
                                        Fee Paid: <strong class="text-success">₹{{ number_format($st->fee_paid, 0) }}</strong>
                                    </span>
                                    <span>
                                        Balance: <strong class="{{ $st->fee_balance > 0 ? 'text-danger' : 'text-muted' }}">₹{{ number_format($st->fee_balance, 0) }}</strong>
                                    </span>
                                    <span>
                                        Attendance: <strong class="text-dark">{{ $st->attendance_rate }}%</strong>
                                    </span>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-1.5 shadow-sm" onclick="openStudent360Dossier({{ $st->record_id }})" style="background: #10223D; color: #FAF6F0; border-radius: 8px; font-size: 12px;">
                                        <i class="icon-eye mr-1"></i> View 360° Dossier
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

{{-- MODAL: 360° STUDENT END-TO-END DOSSIER --}}
<div class="modal fade" id="modalStudent360" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: #10223D;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(255,255,255,0.15); color: #FFFFFF;">
                        <i class="icon-profile" style="font-size: 22px;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-white mb-0" id="dossierModalTitle">
                            Student 360&deg; Academic &amp; Profile Dossier
                        </h5>
                        <small class="text-white-50" id="dossierModalSubtitle">Loading scholar records...</small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body p-4 bg-light" id="dossierModalBody" style="min-height: 380px;">
                <div class="text-center py-5">
                    <i class="icon-spinner2 spinner font-size-xl text-primary mb-2"></i>
                    <p class="text-muted font-size-sm">Fetching student marks, financial vouchers, and parent verification...</p>
                </div>
            </div>

            <div class="modal-footer py-2.5 px-4 bg-white border-top d-flex align-items-center justify-content-between">
                <span class="text-muted font-size-xs">
                    <i class="icon-shield-check text-success mr-0.5"></i> Certified School Owner Institutional Dossier
                </span>
                <button type="button" class="btn btn-light font-weight-semibold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function filterScholars() {
    var query = document.getElementById('scholarSearchInput').value.toLowerCase().trim();
    var cards = document.querySelectorAll('.scholar-card-col');

    cards.forEach(function(card) {
        var text = card.getAttribute('data-search') || '';
        if (!query || text.indexOf(query) !== -1) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function applyFilter(filter, btn) {
    document.querySelectorAll('.filter-btn').forEach(function(b) {
        b.classList.remove('active', 'btn-primary');
        b.classList.add('btn-light');
    });
    btn.classList.add('active', 'btn-primary');
    btn.classList.remove('btn-light');

    var cards = document.querySelectorAll('.scholar-card-col');
    cards.forEach(function(card) {
        var tags = (card.getAttribute('data-tags') || '').split(' ');
        if (filter === 'all' || tags.indexOf(filter) !== -1) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function openStudent360Dossier(recordId) {
    var modal = $('#modalStudent360');
    var body = document.getElementById('dossierModalBody');
    var title = document.getElementById('dossierModalTitle');
    var subtitle = document.getElementById('dossierModalSubtitle');

    body.innerHTML = '<div class="text-center py-5"><i class="icon-spinner2 spinner font-size-xl text-primary mb-2"></i><p class="text-muted font-size-sm">Fetching student dossier...</p></div>';
    modal.modal('show');

    fetch('/owner/students/' + recordId + '/dossier', {
        headers: { 'Accept': 'application/json' }
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (!data.ok || !data.student) {
            body.innerHTML = '<div class="alert alert-danger">Unable to load student dossier records.</div>';
            return;
        }

        var s = data.student;
        var p = data.parents || {};
        var a = data.academics || {};
        var f = data.finance || {};
        var att = data.attendance || {};

        title.innerText = s.name + ' (Adm: ' + s.adm_no + ')';
        subtitle.innerText = (s.class || 'Class') + ' - Section ' + (s.section || 'A') + ' • Roll: ' + (s.roll_number || '—');

        var marksHtml = '';
        if (a.marks && a.marks.length > 0) {
            a.marks.forEach(function(m) {
                marksHtml += '<tr>' +
                    '<td class="font-weight-semibold text-dark">' + m.subject + '</td>' +
                    '<td class="text-center font-weight-bold">' + m.score + '</td>' +
                    '<td class="text-center"><span class="badge badge-primary px-2 py-0.5">' + m.grade + '</span></td>' +
                '</tr>';
            });
        } else {
            marksHtml = '<tr><td colspan="3" class="text-center text-muted font-italic py-3">No exam or assessment scores recorded yet for this session.</td></tr>';
        }

        var receiptsHtml = '';
        if (f.receipts && f.receipts.length > 0) {
            f.receipts.forEach(function(r) {
                receiptsHtml += '<tr>' +
                    '<td class="font-weight-bold text-dark font-size-xs">' + r.receipt_no + '</td>' +
                    '<td class="font-size-xs text-muted">' + r.date + '</td>' +
                    '<td class="font-size-xs font-weight-bold text-success">₹' + Number(r.amount).toLocaleString('en-IN') + '</td>' +
                    '<td class="font-size-xs"><span class="badge badge-light border">' + r.method + '</span></td>' +
                '</tr>';
            });
        } else {
            receiptsHtml = '<tr><td colspan="4" class="text-center text-muted font-italic py-3">No offline/online fee receipts issued yet.</td></tr>';
        }

        var html = '<div class="row">' +
            {{-- Col 1: Bio & Parent --}}
            '<div class="col-md-6 mb-3">' +
                '<div class="p-3 bg-white rounded border mb-3" style="border-radius: 12px;">' +
                    '<h6 class="font-weight-bold text-dark mb-2 font-size-sm border-bottom pb-2">' +
                        '<i class="icon-user-check text-primary mr-1"></i> Scholar Identity &amp; Bio' +
                    '</h6>' +
                    '<table class="table table-borderless table-xs mb-0 font-size-xs">' +
                        '<tr><td class="text-muted" style="width: 38%;">Full Name:</td><td class="font-weight-bold text-dark">' + s.name + '</td></tr>' +
                        '<tr><td class="text-muted">Admission No:</td><td class="font-weight-bold text-primary">' + s.adm_no + '</td></tr>' +
                        '<tr><td class="text-muted">Roll Number:</td><td class="font-weight-bold">' + (s.roll_number || '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Gender &amp; DOB:</td><td>' + (s.gender || '—') + ' &bull; ' + (s.dob || '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Email:</td><td>' + (s.email || '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Home Address:</td><td class="text-muted">' + (s.address || '—') + '</td></tr>' +
                    '</table>' +
                '</div>' +
                '<div class="p-3 bg-white rounded border" style="border-radius: 12px;">' +
                    '<h6 class="font-weight-bold text-dark mb-2 font-size-sm border-bottom pb-2">' +
                        '<i class="icon-users4 mr-1" style="color: #4E0D1B;"></i> Parent &amp; Guardian Contacts' +
                    '</h6>' +
                    '<table class="table table-borderless table-xs mb-0 font-size-xs">' +
                        '<tr><td class="text-muted" style="width: 38%;">Father Name:</td><td class="font-weight-bold text-dark">' + (p.father_name || '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Father Phone:</td><td class="font-weight-bold">' + (p.father_phone ? ('<a href="tel:' + p.father_phone + '">' + p.father_phone + '</a>') : '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Mother Name:</td><td class="font-weight-bold text-dark">' + (p.mother_name || '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Mother Phone:</td><td>' + (p.mother_phone ? ('<a href="tel:' + p.mother_phone + '">' + p.mother_phone + '</a>') : '—') + '</td></tr>' +
                        '<tr><td class="text-muted">Emergency:</td><td class="text-danger font-weight-bold">' + (p.emergency_contact || '—') + '</td></tr>' +
                    '</table>' +
                '</div>' +
            '</div>' +
            {{-- Col 2: Academics, Finance, Attendance --}}
            '<div class="col-md-6 mb-3">' +
                '<div class="p-3 bg-white rounded border mb-3" style="border-radius: 12px;">' +
                    '<div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">' +
                        '<h6 class="font-weight-bold text-dark mb-0 font-size-sm">' +
                            '<i class="icon-graduation2 text-info mr-1"></i> Scholastic Performance' +
                        '</h6>' +
                        '<span class="badge badge-info font-weight-bold font-size-xs">Avg: ' + (a.avg_score ? (a.avg_score + '%') : 'N/A') + '</span>' +
                    '</div>' +
                    '<div class="table-responsive" style="max-height: 150px; overflow-y: auto;">' +
                        '<table class="table table-bordered table-xs mb-0 font-size-xs">' +
                            '<thead class="bg-light"><tr><th>Subject</th><th class="text-center">Score</th><th class="text-center">Grade</th></tr></thead>' +
                            '<tbody>' + marksHtml + '</tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>' +
                '<div class="p-3 bg-white rounded border" style="border-radius: 12px;">' +
                    '<div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">' +
                        '<h6 class="font-weight-bold text-dark mb-0 font-size-sm">' +
                            '<i class="icon-cash3 text-success mr-1"></i> Fee Ledger &amp; Receipts' +
                        '</h6>' +
                        '<span class="badge ' + (f.balance > 0 ? 'badge-danger' : 'badge-success') + ' font-weight-bold font-size-xs">' +
                            (f.balance > 0 ? ('Due: ₹' + Number(f.balance).toLocaleString('en-IN')) : 'Fully Cleared') +
                        '</span>' +
                    '</div>' +
                    '<div class="d-flex justify-content-between font-size-xs mb-2">' +
                        '<span>Total Paid: <strong class="text-success">₹' + Number(f.paid || 0).toLocaleString('en-IN') + '</strong></span>' +
                        '<span>Attendance: <strong class="text-dark">' + (att.rate || 100) + '%</strong> (' + (att.present || 0) + '/' + (att.total || 0) + ' days)</span>' +
                    '</div>' +
                    '<div class="table-responsive" style="max-height: 130px; overflow-y: auto;">' +
                        '<table class="table table-bordered table-xs mb-0">' +
                            '<thead class="bg-light"><tr><th>Receipt</th><th>Date</th><th>Amount</th><th>Method</th></tr></thead>' +
                            '<tbody>' + receiptsHtml + '</tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>';

        body.innerHTML = html;
    })
    .catch(function(err) {
        body.innerHTML = '<div class="alert alert-danger">Error retrieving student dossier: ' + err.message + '</div>';
    });
}
</script>
@endsection
