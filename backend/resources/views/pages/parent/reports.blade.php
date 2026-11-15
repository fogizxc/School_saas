@extends('layouts.master')
@section('page_title', 'Reports & Official Records')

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
    .navbar, .sidebar, .page-header, .no-print, .parent-child-pill, .btn, .breadcrumb-line {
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

{{-- Page Header & Multi-Child Switcher --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px; letter-spacing: -0.3px;">
            Official Reports & Records
        </h2>
        <div style="color: #4B5563; font-size: 14.5px; font-weight: 500;">
            Institutional circulars, academic distinctions, certificates, and conduct records for <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>
        </div>
    </div>

    <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 10px;">
        {{-- Multi-Child Switcher Pills --}}
        @if($children->count() > 1)
            @foreach($children as $ch)
                @php
                    $isActive = ($selectedChild && $selectedChild->id == $ch->id);
                    $childPhoto = $ch->user->photo ?: asset('assets/images/student-leo.jpg');
                @endphp
                <a href="{{ route('parent.reports', ['child' => $ch->id]) }}" 
                   class="parent-child-pill {{ $isActive ? 'active' : 'inactive' }}"
                   title="Switch child">
                    <img src="{{ $childPhoto }}" class="rounded-circle mr-2" style="width: 26px; height: 26px; object-fit: cover;">
                    <span style="font-size: 12.5px; font-weight: 600;">{{ $ch->user->name }}</span>
                </a>
            @endforeach
        @endif

        <button type="button" class="btn btn-sm btn-outline-secondary font-weight-semibold px-3 py-2" onclick="window.print()" style="border-radius: 8px;">
            <i class="icon-printer mr-1"></i> Print Dossier
        </button>
    </div>
</div>

@php
    $totalCirculars = isset($principalDirectives) ? $principalDirectives->count() : 0;
    $totalHonors = isset($childHonors) ? $childHonors->count() : 0;
    $totalCertificates = isset($childCertificates) ? $childCertificates->count() : 0;
    $totalDisciplinary = isset($childDisciplinaryRecords) ? $childDisciplinaryRecords->count() : 0;
    $totalReports = $totalCirculars + $totalHonors + $totalCertificates + $totalDisciplinary;
@endphp

{{-- Filter Tabs & Search Bar Card --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; overflow: hidden;">
    <div class="p-3 bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 12px;">
        {{-- Filter Pills --}}
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="report-filter-pill active" data-filter="all" onclick="filterReports('all')">
                <i class="icon-list3 mr-1 font-size-xs"></i> All Reports ({{ $totalReports }})
            </button>
            <button type="button" class="report-filter-pill" data-filter="circular" onclick="filterReports('circular')">
                <i class="icon-quill4 mr-1 font-size-xs"></i> Circulars ({{ $totalCirculars }})
            </button>
            <button type="button" class="report-filter-pill" data-filter="honor" onclick="filterReports('honor')">
                <i class="icon-medal mr-1 font-size-xs"></i> Honors & Distinctions ({{ $totalHonors }})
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
                                    {{ ucfirst($pDir->priority) }}
                                </span>
                            </div>
                            <p class="text-muted mb-0 report-body" style="font-size: 13.5px; line-height: 1.55;">
                                {{ $pDir->message }}
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center flex-shrink-0 text-muted font-size-xs font-weight-bold" style="gap: 6px;">
                        <i class="icon-quill4" style="color: #E28743; font-size: 16px;"></i>
                        <span>Head of School Circular</span>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    {{-- 2. Principal's Golden Distinctions & Honor Roll --}}
    @if(isset($childHonors) && $childHonors->isNotEmpty())
        @foreach($childHonors as $honor)
            <div class="report-card-item mb-3 shadow-sm" data-category="honor" style="background: linear-gradient(135deg, rgba(213, 175, 98, 0.12), #FFFFFF); border-radius: 14px; border: 1.5px solid #D5AF62 !important; padding: 18px 22px;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
                    <div class="d-flex align-items-center" style="gap: 16px; flex: 1; min-width: 260px;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: #D5AF62; color: #10223D; font-size: 22px;">
                            <i class="icon-medal"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark report-title mb-1" style="font-size: 16px; line-height: 1.3;">
                                Principal's Golden Distinction: {{ $honor->title }}
                            </div>
                            <div class="text-muted font-italic report-body" style="font-size: 13.5px; line-height: 1.5;">
                                Awarded to <strong>{{ $selectedChild->user->name ?? 'Scholar' }}</strong>: "{{ $honor->citation }}"
                            </div>
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        <span class="badge px-3 py-2 font-size-xs font-weight-bold text-white shadow-sm d-inline-flex align-items-center" style="background: #4E0D1B; border-radius: 8px; letter-spacing: 0.2px;">
                            <i class="icon-certificate mr-2 text-warning" style="font-size: 14px;"></i> Verified by Head of School
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    {{-- 3. Official Institutional Documents & Certificates --}}
    @if(isset($childCertificates) && $childCertificates->isNotEmpty())
        @foreach($childCertificates as $cCert)
            <div class="report-card-item mb-3 shadow-sm" data-category="certificate" style="background: linear-gradient(135deg, rgba(78, 13, 27, 0.05), #FFFFFF); border-radius: 14px; border: 2px solid #4E0D1B !important; padding: 18px 22px;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
                    <div class="d-flex align-items-center" style="gap: 16px; flex: 1; min-width: 260px;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: #4E0D1B; color: #D5AF62; font-size: 20px;">
                            <i class="icon-certificate"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark report-title mb-1" style="font-size: 16px; line-height: 1.3;">
                                Official Document Issued: {{ str_replace('_', ' ', strtoupper($cCert->certificate_type)) }} for {{ $cCert->student->user->name ?? 'Scholar' }}
                            </div>
                            <div class="text-muted font-size-xs report-body">
                                Cert No: <strong>{{ $cCert->certificate_no }}</strong> &bull; Verification Code: <span class="font-mono font-weight-bold" style="color: #2563EB;">{{ $cCert->verification_code }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        <a href="{{ route('principal.certificates.verify', $cCert->verification_code) }}" target="_blank" class="btn btn-sm font-weight-bold shadow-sm d-inline-flex align-items-center px-3 py-2" style="background: #10223D; color: #FFFFFF; border-radius: 8px;">
                            <i class="icon-printer mr-2 text-warning" style="font-size: 14px;"></i> View Official Document
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    {{-- 4. Disciplinary Sanction / Conduct Infraction Notices --}}
    @if(isset($childDisciplinaryRecords) && $childDisciplinaryRecords->isNotEmpty())
        @foreach($childDisciplinaryRecords as $disc)
            <div class="report-card-item mb-3 shadow-sm" data-category="disciplinary" style="background: #FFFDF8; border-radius: 14px; border: 1.5px solid {{ $disc->fine_amount > 0 && $disc->fine_status === 'pending' ? '#EF4444' : '#F59E0B' }} !important; padding: 18px 22px;">
                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
                    <div class="d-flex align-items-start" style="gap: 16px; flex: 1; min-width: 260px;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: {{ $disc->fine_amount > 0 && $disc->fine_status === 'pending' ? '#DC2626' : '#B45309' }}; margin-top: 2px;">
                            <i class="icon-warning22 font-size-lg"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                                <span class="badge badge-danger text-uppercase font-size-xs px-2 py-1 font-weight-bold" style="background: #4E0D1B; color: #FAF6F0; border-radius: 6px;">
                                    Disciplinary Record
                                </span>
                                <strong class="text-dark report-title" style="font-size: 15.5px; line-height: 1.3;">{{ $disc->offense_title }}</strong>
                                <span class="badge badge-light border text-muted font-size-xs">{{ \Carbon\Carbon::parse($disc->incident_date)->format('M d, Y') }}</span>
                            </div>
                            <div class="text-muted font-size-xs report-body mt-1" style="line-height: 1.5;">
                                Scholar: <strong>{{ $disc->student->user->name ?? 'Student' }}</strong> • {{ $disc->description }}
                            </div>
                        </div>
                    </div>
                    <div class="flex-shrink-0 text-right">
                        @if($disc->fine_amount > 0)
                            <div class="font-size-xs text-muted">Sanction Fine Imposed:</div>
                            <div class="font-weight-bold" style="font-size: 20px; color: {{ $disc->fine_status === 'paid' ? '#059669' : '#DC2626' }}; line-height: 1.2;">
                                ${{ number_format($disc->fine_amount, 2) }}
                            </div>
                            <span class="badge font-size-xs text-uppercase font-weight-bold px-2 py-1 mt-1" style="background: {{ $disc->fine_status === 'paid' ? '#10B981' : '#F59E0B' }}; color: #FFFFFF; border-radius: 4px;">
                                {{ $disc->fine_status === 'paid' ? 'Paid & Settled' : ($disc->fine_status === 'waived' ? 'Waived by Principal' : 'Payable at Bursary') }}
                            </span>
                        @else
                            <span class="badge badge-secondary font-size-xs text-uppercase font-weight-bold px-2 py-1">
                                Official Conduct Warning
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    {{-- Empty State (if no reports match) --}}
    <div id="emptyReportsState" class="card border-0 shadow-sm p-5 text-center d-none" style="border-radius: 14px; background: #FFFFFF;">
        <div class="mb-3">
            <i class="icon-file-empty text-muted" style="font-size: 48px; opacity: 0.5;"></i>
        </div>
        <h5 class="font-weight-bold text-dark mb-1">No Records Found</h5>
        <p class="text-muted font-size-sm mb-0">No official circulars, awards, certificates, or disciplinary notices match the selected filter.</p>
    </div>

</div>

<style>
/* Filter Pills Styling */
.report-filter-pill {
    background: #F8FAFC;
    color: #4B5563;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 600;
    transition: all 0.2s ease;
    cursor: pointer;
}
.report-filter-pill:hover {
    background: #F1F5F9;
    color: #10223D;
    border-color: #CBD5E1;
}
.report-filter-pill.active {
    background: #4E0D1B;
    color: #FFFFFF;
    border-color: #4E0D1B;
    box-shadow: 0 2px 6px rgba(78, 13, 27, 0.25);
}

.report-card-item {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.report-card-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(0,0,0,0.06) !important;
}
</style>

<script>
function filterReports(category) {
    // Update active button state
    document.querySelectorAll('.report-filter-pill').forEach(btn => {
        if (btn.getAttribute('data-filter') === category) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    const items = document.querySelectorAll('.report-card-item');
    let visibleCount = 0;

    items.forEach(item => {
        const itemCat = item.getAttribute('data-category');
        if (category === 'all' || itemCat === category) {
            item.classList.remove('d-none');
            visibleCount++;
        } else {
            item.classList.add('d-none');
        }
    });

    const emptyState = document.getElementById('emptyReportsState');
    if (visibleCount === 0) {
        emptyState.classList.remove('d-none');
    } else {
        emptyState.classList.add('d-none');
    }
}

function searchReports() {
    const query = document.getElementById('reportSearchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.report-card-item');
    let visibleCount = 0;

    items.forEach(item => {
        const title = item.querySelector('.report-title')?.innerText.toLowerCase() || '';
        const body = item.querySelector('.report-body')?.innerText.toLowerCase() || '';

        if (title.includes(query) || body.includes(query)) {
            item.classList.remove('d-none');
            visibleCount++;
        } else {
            item.classList.add('d-none');
        }
    });

    const emptyState = document.getElementById('emptyReportsState');
    if (visibleCount === 0) {
        emptyState.classList.remove('d-none');
    } else {
        emptyState.classList.add('d-none');
    }
}
</script>
@endsection
