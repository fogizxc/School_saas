@extends('layouts.master')
@section('page_title', 'Student Portal — Reports & Official Records')

@section('content')
<style>
@page {
    size: A4 portrait;
    margin: 10mm 12mm;
}
@media print {
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100%;
    }
    .navbar, .sidebar, .page-header, .no-print, .btn, .breadcrumb-line {
        display: none !important;
    }
    .content-wrapper, .content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .page-watermark {
        display: block !important;
    }
}
.page-watermark {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    -webkit-transform: translate(-50%, -50%);
    width: 440px;
    height: 440px;
    opacity: 0.055;
    pointer-events: none;
    z-index: 0;
    text-align: center;
}
.page-watermark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
</style>

{{-- Institutional Watermark Seal --}}
<div class="page-watermark">
    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
</div>

<div class="student-portal-wrapper" style="position: relative; z-index: 1;">

    {{-- Page Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Dashboard
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Official Reports &amp; Records</span>
            </div>
            <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px; letter-spacing: -0.3px;">
                <i class="icon-file-text2 mr-2 text-warning"></i> Official Reports &amp; Dossier
            </h2>
            <div style="color: #4B5563; font-size: 14.5px; font-weight: 500;">
                Institutional circulars, academic distinctions, transfer certificates, and conduct records for <strong>{{ $user->name ?? 'Student' }}</strong>
            </div>
        </div>

        <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 10px;">
            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold px-3 py-2 shadow-sm" onclick="window.print()" style="border-radius: 8px; background: #FFFFFF;">
                <i class="icon-printer mr-1"></i> Print Dossier
            </button>
        </div>
    </div>

    @php
        $totalCirculars = isset($principalDirectives) ? $principalDirectives->count() : 0;
        $totalHonors = isset($studentHonors) ? $studentHonors->count() : 0;
        $totalCertificates = isset($studentCertificates) ? $studentCertificates->count() : 0;
        $totalDisciplinary = isset($studentDisciplinaryRecords) ? $studentDisciplinaryRecords->count() : 0;
        $totalReports = $totalCirculars + $totalHonors + $totalCertificates + $totalDisciplinary;
    @endphp

    {{-- Filter Tabs & Search Bar Card --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; overflow: hidden; background: #FFFFFF; border: 1px solid #ECE4D8;">
        <div class="p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 12px;">
            {{-- Filter Pills --}}
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <button type="button" class="report-filter-pill active" data-filter="all" onclick="filterReports('all')">
                    <i class="icon-list3 mr-1 font-size-xs"></i> All Reports ({{ $totalReports }})
                </button>
                <button type="button" class="report-filter-pill" data-filter="circular" onclick="filterReports('circular')">
                    <i class="icon-quill4 mr-1 font-size-xs"></i> Circulars ({{ $totalCirculars }})
                </button>
                <button type="button" class="report-filter-pill" data-filter="honor" onclick="filterReports('honor')">
                    <i class="icon-medal mr-1 font-size-xs"></i> Honors &amp; Distinctions ({{ $totalHonors }})
                </button>
                <button type="button" class="report-filter-pill" data-filter="certificate" onclick="filterReports('certificate')">
                    <i class="icon-certificate mr-1 font-size-xs"></i> Official Documents ({{ $totalCertificates }})
                </button>
                <button type="button" class="report-filter-pill" data-filter="disciplinary" onclick="filterReports('disciplinary')">
                    <i class="icon-warning22 mr-1 font-size-xs"></i> Disciplinary Records ({{ $totalDisciplinary }})
                </button>
            </div>

            {{-- Keyword Search Input --}}
            <div class="d-flex align-items-center">
                <div class="input-group input-group-sm" style="width: 250px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px;">
                            <i class="icon-search4 font-size-xs text-muted"></i>
                        </span>
                    </div>
                    <input type="text" id="reportSearchInput" class="form-control border-left-0" placeholder="Search reports..." style="border-radius: 0 8px 8px 0; font-size: 13px;" onkeyup="searchReports()">
                </div>
            </div>
        </div>
    </div>

    {{-- Reports Feed Container --}}
    <div id="reportsFeedContainer">

        {{-- 1. Official Head of School Circulars & Directives --}}
        @if(isset($principalDirectives) && $principalDirectives->isNotEmpty())
            @foreach($principalDirectives as $pDir)
                <div class="report-card-item mb-3 shadow-sm" data-category="circular" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border: 1px solid #D5AF62; border-left: 6px solid #4E0D1B !important; padding: 18px 22px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-start" style="gap: 14px; flex: 1; min-width: 260px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 42px; height: 42px; background: #4E0D1B; color: #FAF6F0; margin-top: 2px;">
                                <i class="icon-checkmark3" style="font-size: 18px;"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                    <span class="font-weight-bold text-dark report-title" style="font-size: 16px; line-height: 1.3;">
                                        {{ $pDir->title }}
                                    </span>
                                    <span class="badge px-2 py-1 font-size-xs text-uppercase font-weight-bold" style="background: #4E0D1B; color: #FAF6F0; border-radius: 6px;">
                                        Directive
                                    </span>
                                    <span class="badge badge-light border text-muted font-size-xs">
                                        <i class="icon-calendar2 mr-1"></i> {{ $pDir->created_at ? $pDir->created_at->format('M d, Y') : 'Active' }}
                                    </span>
                                </div>
                                <div class="report-desc" style="color: #6B7280; font-size: 13.5px; line-height: 1.5;">
                                    {{ $pDir->message }}
                                </div>
                                <div class="d-flex align-items-center mt-2" style="gap: 6px; color: #9A7B38; font-size: 12px; font-weight: 600;">
                                    <i class="icon-quill4" style="color: #D5AF62;"></i>
                                    <span>Head of School Directive &bull; Lumora Senior Leadership</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-warning text-dark font-weight-bold px-3 py-1 font-size-xs" style="background: #FAF6F0; border: 1px solid #D5AF62;">
                                Active Notice
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- 2. Principal's Golden Distinction / Honors --}}
        @if(isset($studentHonors) && $studentHonors->isNotEmpty())
            @foreach($studentHonors as $honor)
                <div class="report-card-item mb-3 shadow-sm" data-category="honor" style="background: linear-gradient(135deg, rgba(213, 175, 98, 0.08) 0%, #FFFFFF 100%); border-radius: 12px; border: 1px solid #D5AF62; border-left: 6px solid #D5AF62 !important; padding: 18px 22px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-start" style="gap: 14px; flex: 1; min-width: 260px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: #D5AF62; color: #10223D; margin-top: 2px;">
                                <i class="icon-medal" style="font-size: 22px;"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                    <span class="font-weight-bold report-title" style="color: #10223D; font-size: 16px; line-height: 1.3;">
                                        Principal's Golden Distinction: {{ $honor->title }}
                                    </span>
                                    <span class="badge badge-warning text-dark px-2 py-1 font-size-xs font-weight-bold" style="border-radius: 6px;">
                                        Honor Roll
                                    </span>
                                    <span class="badge badge-light border text-muted font-size-xs">
                                        {{ $honor->created_at ? $honor->created_at->format('M d, Y') : date('M d, Y') }}
                                    </span>
                                </div>
                                <div class="report-desc font-italic" style="color: #4B5563; font-size: 13.5px; line-height: 1.5;">
                                    "{{ $honor->citation }}"
                                </div>
                                <div class="d-flex align-items-center mt-2" style="gap: 6px; color: #4E0D1B; font-size: 12px; font-weight: 700;">
                                    <i class="icon-stars text-warning"></i>
                                    <span>Awarded to: {{ $user->name }} &bull; Academic Excellence Distinction</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="badge px-3 py-2 font-size-xs font-weight-bold text-white shadow-sm" style="background: #4E0D1B; border-radius: 8px;">
                                <i class="icon-certificate mr-1 text-warning"></i> Verified by Head of School
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- 3. Official Institutional Documents & Certificates --}}
        @if(isset($studentCertificates) && $studentCertificates->isNotEmpty())
            @foreach($studentCertificates as $cert)
                <div class="report-card-item mb-3 shadow-sm" data-category="certificate" style="background: #FFFFFF; border-radius: 12px; border: 1px solid #10223D; border-left: 6px solid #10223D !important; padding: 18px 22px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-start" style="gap: 14px; flex: 1; min-width: 260px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: #10223D; color: #D5AF62; margin-top: 2px;">
                                <i class="icon-certificate" style="font-size: 20px;"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                    <span class="font-weight-bold report-title" style="color: #10223D; font-size: 16px; line-height: 1.3;">
                                        Official Institutional Document: {{ str_replace('_', ' ', strtoupper($cert->certificate_type)) }}
                                    </span>
                                    <span class="badge badge-primary px-2 py-1 font-size-xs font-weight-bold" style="background: #10223D; border-radius: 6px;">
                                        Certified
                                    </span>
                                </div>
                                <div class="report-desc" style="color: #6B7280; font-size: 13.5px; line-height: 1.5;">
                                    Official institutional certificate registered for {{ $user->name }}. Issued under the authority of the Principal's Office with unique security verification hash.
                                </div>
                                <div class="d-flex align-items-center mt-2 flex-wrap" style="gap: 12px; font-size: 12.5px;">
                                    <span class="text-muted font-weight-semibold">
                                        Cert No: <strong>{{ $cert->certificate_no }}</strong>
                                    </span>
                                    <span class="text-muted font-weight-semibold">
                                        Verification Code: <strong class="text-primary font-mono">{{ $cert->verification_code }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <a href="{{ route('principal.certificates.verify', $cert->verification_code) }}" target="_blank" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 7px 16px;">
                                <i class="icon-printer mr-1 text-warning"></i> View Official Document
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- 4. Principal Disciplinary Records / Conduct Notices --}}
        @if(isset($studentDisciplinaryRecords) && $studentDisciplinaryRecords->isNotEmpty())
            @foreach($studentDisciplinaryRecords as $disc)
                @php
                    $isFinePending = ($disc->fine_amount > 0 && $disc->fine_status === 'pending');
                    $borderColor = $isFinePending ? '#DC2626' : '#F59E0B';
                @endphp
                <div class="report-card-item mb-3 shadow-sm" data-category="disciplinary" style="background: #FFFDF8; border-radius: 12px; border: 1px solid #ECE4D8; border-left: 6px solid {{ $borderColor }} !important; padding: 18px 22px;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                        <div class="d-flex align-items-start" style="gap: 14px; flex: 1; min-width: 260px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: {{ $borderColor }}; margin-top: 2px;">
                                <i class="icon-warning22" style="font-size: 20px;"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                    <span class="badge text-uppercase font-size-xs px-2 py-1 font-weight-bold text-white" style="background: {{ $borderColor }}; border-radius: 6px;">
                                        Conduct Advisory
                                    </span>
                                    <span class="font-weight-bold report-title text-dark" style="font-size: 16px; line-height: 1.3;">
                                        {{ $disc->offense_title }}
                                    </span>
                                    <span class="badge badge-light border text-muted font-size-xs">
                                        <i class="icon-calendar2 mr-1"></i> {{ $disc->incident_date ? \Carbon\Carbon::parse($disc->incident_date)->format('M d, Y') : date('M d, Y') }}
                                    </span>
                                </div>
                                <div class="report-desc" style="color: #6B7280; font-size: 13.5px; line-height: 1.5;">
                                    <strong>Action Taken:</strong> {{ $disc->action_taken }}
                                </div>
                                @if($disc->parent_notes)
                                    <div class="mt-1 font-size-xs text-muted">
                                        <strong>Counseling Note:</strong> {{ $disc->parent_notes }}
                                    </div>
                                @endif
                                <div class="d-flex align-items-center mt-2" style="gap: 6px; color: #9A7B38; font-size: 12px; font-weight: 600;">
                                    <i class="icon-user-shield text-danger"></i>
                                    <span>Principal Disciplinary Sanctions &bull; Student Conduct Dossier</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            @if($disc->fine_amount > 0)
                                <div>
                                    <div class="font-size-xs text-muted font-weight-semibold">Sanction Fine:</div>
                                    <div class="font-weight-bold" style="color: {{ $isFinePending ? '#DC2626' : '#059669' }}; font-size: 20px; line-height: 1.1;">
                                        ${{ number_format($disc->fine_amount, 2) }}
                                    </div>
                                    <div class="mt-1">
                                        @if($isFinePending)
                                            <a href="{{ route('student.fees') }}" class="btn btn-xs btn-outline-danger font-weight-bold px-2 py-1" style="border-radius: 6px;">
                                                <i class="icon-alarm mr-1"></i> Dues Pending
                                            </a>
                                        @else
                                            <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;">
                                                <i class="icon-checkmark mr-1"></i> Settled with Bursar
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <span class="badge badge-light border text-muted px-2 py-1 font-size-xs font-weight-semibold">
                                    Advisory Recorded
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- Empty State Fallback --}}
        @if($totalReports === 0)
            <div class="card border-0 shadow-sm p-5 text-center my-4" style="border-radius: 14px; background: #FFFDF8; border: 1px dashed #D5AF62;">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 68px; height: 68px; background: #FAF6F0; color: #D5AF62; font-size: 28px;">
                    <i class="icon-file-empty"></i>
                </div>
                <h4 class="font-weight-bold mb-1" style="color: #4E0D1B;">No Official Reports on Record</h4>
                <p class="text-muted font-size-sm mb-0">There are currently no active circulars, honors, certificates, or conduct records for this account.</p>
            </div>
        @endif

    </div>

</div>

{{-- Interactive Filter & Search Styles & Script --}}
<style>
    .report-filter-pill {
        background: #F3F4F6;
        color: #4B5563;
        border: 1px solid transparent;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        outline: none;
    }
    .report-filter-pill:hover {
        background: #E5E7EB;
        color: #111827;
    }
    .report-filter-pill.active {
        background: #4E0D1B;
        color: #FFFFFF;
        box-shadow: 0 2px 6px rgba(78, 13, 27, 0.25);
    }
</style>

<script>
    function filterReports(category) {
        // Toggle pill active classes
        document.querySelectorAll('.report-filter-pill').forEach(function(pill) {
            pill.classList.remove('active');
            if (pill.getAttribute('data-filter') === category) {
                pill.classList.add('active');
            }
        });

        // Filter cards
        var cards = document.querySelectorAll('.report-card-item');
        cards.forEach(function(card) {
            if (category === 'all' || card.getAttribute('data-category') === category) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function searchReports() {
        var query = document.getElementById('reportSearchInput').value.toLowerCase().trim();
        var cards = document.querySelectorAll('.report-card-item');

        cards.forEach(function(card) {
            var text = card.textContent.toLowerCase();
            if (text.includes(query)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>
@endsection
