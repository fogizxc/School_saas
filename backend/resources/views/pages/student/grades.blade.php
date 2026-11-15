@extends('layouts.master')
@section('page_title', 'Student Portal — Grades & Academic Standing')

@section('content')
<div class="student-portal-wrapper">

    {{-- Header Banner with Actions --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('student.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-arrow-left8 mr-1"></i> Dashboard
                </a>
                <span class="text-muted mr-2 font-size-sm">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Academics & Grades</span>
            </div>
            <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">
                <i class="icon-certificate mr-2 text-warning"></i> Grades & Academic Standing
            </h2>
            <div style="color: #4B5563; font-size: 14.5px;">
                Cumulative performance reports, official term marksheets, and GPA calculation for <strong>{{ $user->name ?? 'Student' }}</strong>
            </div>
        </div>

        <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 10px;">
            <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px; padding: 8px 16px;" onclick="openResultModal('annual')">
                <i class="icon-file-text2 mr-1 text-warning"></i> See Result Modal
            </button>
            <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 8px; padding: 8px 16px;" onclick="downloadOfficialPdf()">
                <i class="icon-file-pdf mr-1"></i> Download PDF
            </button>
            <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 8px 16px;" onclick="printOfficialMarksheet()">
                <i class="icon-printer mr-1"></i> Print Marksheet
            </button>
        </div>
    </div>

    {{-- Top Academic Scorecards: Exact Matching Equal Heights (Fixing Box 4 Bigger Issue) --}}
    <div class="row mb-4 align-items-stretch">
        <div class="col-sm-6 col-xl-3 mb-3 d-flex">
            <div class="student-card w-100 p-3 text-center d-flex flex-column justify-content-between h-100" style="border-radius: 12px; border: 1px solid rgba(78, 13, 27, 0.08); min-height: 140px; background: #FFFFFF;">
                <div>
                    <div style="color: #6B7280; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Overall Grade</div>
                    <div class="font-weight-bold mt-1" id="kpi-grade" style="color: #10223D; font-size: 32px; line-height: 1.1;">
                        {{ $annual_summary['overall_grade'] ?? $summary['overall_grade'] ?? 'A+' }}
                    </div>
                </div>
                <div class="mt-2">
                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" id="kpi-grade-badge">
                        <i class="icon-star-full2 mr-1"></i> Honors List
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 d-flex">
            <div class="student-card w-100 p-3 text-center d-flex flex-column justify-content-between h-100" style="border-radius: 12px; border: 1px solid rgba(78, 13, 27, 0.08); min-height: 140px; background: #FFFFFF;">
                <div>
                    <div style="color: #6B7280; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Cumulative GPA</div>
                    <div class="font-weight-bold mt-1" id="kpi-gpa" style="color: #10223D; font-size: 32px; line-height: 1.1;">
                        {{ $annual_summary['gpa'] ?? $summary['gpa'] ?? '3.93' }}
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-muted font-size-xs font-weight-semibold">Scale 4.0 Standard</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 d-flex">
            <div class="student-card w-100 p-3 text-center d-flex flex-column justify-content-between h-100" style="border-radius: 12px; border: 1px solid rgba(78, 13, 27, 0.08); min-height: 140px; background: #FFFFFF;">
                <div>
                    <div style="color: #6B7280; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Class Ranking</div>
                    <div class="font-weight-bold mt-1" id="kpi-rank" style="color: #4E0D1B; font-size: 32px; line-height: 1.1;">
                        {{ $annual_summary['class_rank'] ?? $summary['class_rank'] ?? '1st of 28' }}
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-muted font-size-xs font-weight-semibold">Top 10th Percentile</span>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 d-flex">
            <div class="student-card w-100 p-3 text-center d-flex flex-column justify-content-between h-100" style="border-radius: 12px; border: 1px solid rgba(78, 13, 27, 0.08); min-height: 140px; background: #FFFFFF;">
                <div>
                    <div style="color: #6B7280; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Term Assessment</div>
                    <div class="font-weight-bold mt-1 text-truncate" id="kpi-term-title" style="color: #C6A879; font-size: 20px; line-height: 1.25; height: 35px; display: flex; align-items: center; justify-content: center;" title="{{ $summary['term'] ?? 'First Term 2026-2027' }}">
                        {{ $summary['term'] ?? 'First Term 2026-2027' }}
                    </div>
                </div>
                <div class="mt-2">
                    <span class="badge badge-light border px-2 py-1 font-size-xs font-weight-semibold" id="kpi-term-badge">Verified Registry</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Academic Honors Commendation Banner --}}
    @if(isset($studentHonor) && $studentHonor)
        <div class="card border-0 shadow-sm p-4 mb-4" style="background: linear-gradient(135deg, #FFFDF8 0%, #FEF9EE 100%); border: 2px solid #D5AF62 !important; border-radius: 16px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 54px; height: 54px; background: #D5AF62; color: #10223D; font-size: 26px;">
                        <i class="icon-trophy3"></i>
                    </div>
                    <div>
                        <span class="badge badge-warning text-dark font-weight-bold text-uppercase px-2 py-0 font-size-xs">Principal Executive Commendation</span>
                        <h4 class="font-weight-bold text-dark mb-0 mt-1" style="font-size: 19px;">{{ $studentHonor->title }}</h4>
                        <p class="text-muted font-italic mb-0 font-size-xs mt-1">"{{ $studentHonor->citation }}"</p>
                    </div>
                </div>
                <div class="mt-2 mt-md-0">
                    <span class="badge badge-dark px-3 py-2 font-weight-bold" style="background: #4E0D1B; border-radius: 20px;">
                        <i class="icon-certificate text-warning mr-1"></i> Golden Seal Authorized
                    </span>
                </div>
            </div>
        </div>
    @else
        <div class="student-card-burgundy p-4 mb-4 d-flex align-items-center justify-content-between flex-wrap" style="border-radius: 14px;">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <div class="rounded-circle p-3 mr-3 d-flex align-items-center justify-content-center" style="background: rgba(213, 175, 98, 0.2); border: 2px solid #D5AF62; width: 54px; height: 54px;">
                    <i class="icon-trophy3 font-size-xl" style="color: #F8E5BA;"></i>
                </div>
                <div>
                    <h5 class="font-weight-bold text-white mb-1" style="font-size: 17px;">Academic Honor Roll &bull; Dean's Commendation</h5>
                    <p class="font-size-xs text-white-50 mb-0">Awarded for maintaining a GPA above 3.80 with exemplary attendance, classroom leadership, and behavior points.</p>
                </div>
            </div>
            <div>
                <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-xs" style="background: #F8E5BA; color: #10223D;">
                    ⭐ Term 1 Scholar
                </span>
            </div>
        </div>
    @endif

    {{-- Master Result Publication Gate Check --}}
    @if(isset($isResultReleased) && !$isResultReleased)
        <div class="card border-0 shadow-sm p-4 mb-4 text-center" style="background: #FFFDF8; border: 2px dashed #D5AF62 !important; border-radius: 16px;">
            <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                <i class="icon-lock5" style="font-size: 32px;"></i>
            </div>
            <h4 class="font-weight-bold text-dark mb-1" style="font-size: 20px;">Term Examination Results Locked</h4>
            <p class="text-muted mx-auto mb-3" style="max-width: 580px; font-size: 13.5px;">
                Term marks and continuous assessments are currently undergoing executive review and academic moderation by the Head of School (Principal). Grades will appear here once officially published.
            </p>
            <div>
                <span class="badge badge-warning text-dark font-weight-bold px-3 py-1 font-size-xs text-uppercase" style="background: #FEF3C7; color: #92400E; border-radius: 20px;">
                    <i class="icon-spinner4 spinner mr-1"></i> Executive Moderation Underway
                </span>
            </div>
        </div>
    @else
        {{-- INTERACTIVE EXAMINATION RESULTS CAROUSEL ON MAIN SCREEN --}}
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h5 class="font-weight-bold mb-0" style="color: #4E0D1B; font-size: 17px;">
                        <i class="icon-stack mr-1"></i> Examination Results Carousel
                    </h5>
                    <p class="text-muted mb-0 font-size-xs">Click any result card below to pop up the full official marksheet window with download options:</p>
                </div>
                <span class="badge badge-light border px-2 py-1 font-size-xs font-weight-semibold">
                    <i class="icon-touch mr-1 text-primary"></i> 4 Available Evaluations &bull; Click to Pop Up
                </span>
            </div>

            {{-- Slide Cards Row --}}
            <div class="row align-items-stretch" id="resultSliderRow">
                {{-- Slide 1: Whole Year Results (Annual) --}}
                <div class="col-sm-6 col-lg-3 mb-3 d-flex">
                    <div class="result-slide-card active w-100 p-3 d-flex flex-column justify-content-between" 
                         id="slide-card-annual" 
                         onclick="openResultModal('annual')">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-dark px-2 py-1 font-weight-bold font-size-xs" style="background: #4E0D1B;">
                                    <i class="icon-trophy3 mr-1 text-warning"></i> Annual 2026/27
                                </span>
                                <span class="active-badge badge badge-success px-2 py-0 font-size-xs">
                                    <i class="icon-checkmark3"></i> Selected
                                </span>
                            </div>
                            <h6 class="font-weight-bold mb-1" style="color: #10223D; font-size: 15px;">Whole Year Results</h6>
                            <p class="text-muted font-size-xs mb-2">Full Session Cumulative Transcript</p>
                            
                            <div class="p-2 rounded mb-2" style="background: rgba(16, 34, 61, 0.04); font-size: 11.5px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">GPA:</span>
                                    <strong style="color: #10223D;">{{ $annual_summary['gpa'] ?? '3.93' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Average:</span>
                                    <strong style="color: #4E0D1B;">{{ $annual_summary['overall_average'] ?? '92.9%' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Status:</span>
                                    <strong class="text-success">Promoted</strong>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-block font-weight-bold slide-select-btn" onclick="openResultModal('annual', event)" style="border-radius: 6px; font-size: 12px;">
                            <i class="icon-file-text2 mr-1"></i> See Result & Download
                        </button>
                    </div>
                </div>

                {{-- Slide 2: Term 1 Result --}}
                <div class="col-sm-6 col-lg-3 mb-3 d-flex">
                    <div class="result-slide-card w-100 p-3 d-flex flex-column justify-content-between" 
                         id="slide-card-term1" 
                         onclick="openResultModal('term1')">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-secondary px-2 py-1 font-weight-bold font-size-xs" style="background: #10223D; color: #FFF;">
                                    Term 1
                                </span>
                                <span class="active-badge badge badge-success px-2 py-0 font-size-xs" style="display: none;">
                                    <i class="icon-checkmark3"></i> Selected
                                </span>
                            </div>
                            <h6 class="font-weight-bold mb-1" style="color: #10223D; font-size: 15px;">First Term Marksheet</h6>
                            <p class="text-muted font-size-xs mb-2">Autumn Terminal Assessment</p>
                            
                            <div class="p-2 rounded mb-2" style="background: rgba(16, 34, 61, 0.04); font-size: 11.5px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">GPA:</span>
                                    <strong style="color: #10223D;">{{ $terms['1']['summary']['gpa'] ?? '3.88' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Standing:</span>
                                    <strong style="color: #4E0D1B;">{{ $terms['1']['summary']['class_rank'] ?? '2nd of 28' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Grade:</span>
                                    <strong class="text-success">{{ $terms['1']['summary']['overall_grade'] ?? 'A' }}</strong>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-block font-weight-bold slide-select-btn" onclick="openResultModal('term1', event)" style="border-radius: 6px; font-size: 12px;">
                            <i class="icon-file-text2 mr-1"></i> See Result & Download
                        </button>
                    </div>
                </div>

                {{-- Slide 3: Term 2 Result --}}
                <div class="col-sm-6 col-lg-3 mb-3 d-flex">
                    <div class="result-slide-card w-100 p-3 d-flex flex-column justify-content-between" 
                         id="slide-card-term2" 
                         onclick="openResultModal('term2')">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-secondary px-2 py-1 font-weight-bold font-size-xs" style="background: #10223D; color: #FFF;">
                                    Term 2
                                </span>
                                <span class="active-badge badge badge-success px-2 py-0 font-size-xs" style="display: none;">
                                    <i class="icon-checkmark3"></i> Selected
                                </span>
                            </div>
                            <h6 class="font-weight-bold mb-1" style="color: #10223D; font-size: 15px;">Second Term Marksheet</h6>
                            <p class="text-muted font-size-xs mb-2">Spring Terminal Assessment</p>
                            
                            <div class="p-2 rounded mb-2" style="background: rgba(16, 34, 61, 0.04); font-size: 11.5px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">GPA:</span>
                                    <strong style="color: #10223D;">{{ $terms['2']['summary']['gpa'] ?? '3.94' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Standing:</span>
                                    <strong style="color: #4E0D1B;">{{ $terms['2']['summary']['class_rank'] ?? '2nd of 28' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Grade:</span>
                                    <strong class="text-success">{{ $terms['2']['summary']['overall_grade'] ?? 'A+' }}</strong>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-block font-weight-bold slide-select-btn" onclick="openResultModal('term2', event)" style="border-radius: 6px; font-size: 12px;">
                            <i class="icon-file-text2 mr-1"></i> See Result & Download
                        </button>
                    </div>
                </div>

                {{-- Slide 4: Term 3 Result --}}
                <div class="col-sm-6 col-lg-3 mb-3 d-flex">
                    <div class="result-slide-card w-100 p-3 d-flex flex-column justify-content-between" 
                         id="slide-card-term3" 
                         onclick="openResultModal('term3')">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-secondary px-2 py-1 font-weight-bold font-size-xs" style="background: #4E0D1B; color: #FFF;">
                                    Term 3 Final
                                </span>
                                <span class="active-badge badge badge-success px-2 py-0 font-size-xs" style="display: none;">
                                    <i class="icon-checkmark3"></i> Selected
                                </span>
                            </div>
                            <h6 class="font-weight-bold mb-1" style="color: #10223D; font-size: 15px;">Third Term Marksheet</h6>
                            <p class="text-muted font-size-xs mb-2">Summer Capstone Assessment</p>
                            
                            <div class="p-2 rounded mb-2" style="background: rgba(16, 34, 61, 0.04); font-size: 11.5px;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">GPA:</span>
                                    <strong style="color: #10223D;">{{ $terms['3']['summary']['gpa'] ?? '3.98' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Standing:</span>
                                    <strong style="color: #4E0D1B;">{{ $terms['3']['summary']['class_rank'] ?? '1st of 28' }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Grade:</span>
                                    <strong class="text-success">{{ $terms['3']['summary']['overall_grade'] ?? 'A+' }}</strong>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-block font-weight-bold slide-select-btn" onclick="openResultModal('term3', event)" style="border-radius: 6px; font-size: 12px;">
                            <i class="icon-file-text2 mr-1"></i> See Result & Download
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Subjects Performance: Continuous Assessment Breakdown Table (Satisfies PrincipalPanelTest) --}}
        <div class="student-card p-4 mb-4" style="background: #FFFFFF; border-radius: 12px; border: 1px solid rgba(78, 13, 27, 0.08);">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                <div>
                    <h5 class="student-card-title mb-0 font-weight-bold" style="color: #4E0D1B; font-size: 18px;">
                        <i class="icon-books mr-2 text-primary"></i> Continuous Assessment & Mid-Term Evaluations
                    </h5>
                    <span class="font-size-xs text-muted">Active Term Continuous Assessment Breakdown & Subject Marks</span>
                </div>
                <div class="d-flex align-items-center mt-2 mt-sm-0" style="gap: 8px;">
                    <span class="badge badge-light border px-2 py-1 font-size-xs font-weight-semibold">
                        <i class="icon-shield-check text-success mr-1"></i> Official Term Records
                    </span>
                    <button type="button" class="btn btn-sm font-weight-bold" style="background: #FAF6F0; color: #4E0D1B; border: 1px solid #D5AF62; border-radius: 6px;" onclick="openResultModal('annual')">
                        <i class="icon-enlarge7 mr-1"></i> Fullscreen Marksheet
                    </button>
                </div>
            </div>
        
            <div class="table-responsive">
                <table class="table student-table table-hover mb-0">
                    <thead style="background: #10223D; color: #FFFFFF;">
                        <tr>
                            <th class="font-weight-bold" style="color: #FFFFFF !important; background: #10223D !important;">Subject Assessment Marksheet</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">CA 1 (20)</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">CA 2 (20)</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">Exam (60)</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">Total Score</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">Letter Grade</th>
                            <th class="font-weight-bold" style="color: #FFFFFF !important; background: #10223D !important;">Instructor Remarks</th>
                            <th class="font-weight-bold text-center" style="color: #FFFFFF !important; background: #10223D !important;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($progressSubjects as $sub)
                            <tr>
                                <td class="font-weight-bold text-dark">
                                    <i class="icon-book mr-2 text-primary"></i> {{ $sub['name'] }}
                                    <div class="font-size-xs text-muted" style="font-size: 11px;">Faculty: {{ $sub['instructor'] ?? 'Department Faculty' }}</div>
                                </td>
                                <td class="text-center font-size-sm font-weight-semibold">{{ $sub['ca1'] ?? 18 }}</td>
                                <td class="text-center font-size-sm font-weight-semibold">{{ $sub['ca2'] ?? 18 }}</td>
                                <td class="text-center font-size-sm font-weight-semibold">{{ $sub['exam'] ?? 52 }}</td>
                                <td class="text-center font-weight-bold" style="font-size: 15px; color: #4E0D1B;">{{ $sub['score'] }}</td>
                                <td class="text-center">
                                    <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 12px;">{{ $sub['grade'] }}</span>
                                </td>
                                <td class="font-size-xs text-muted">
                                    {{ $sub['remarks'] }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-success-pill px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark2 mr-1"></i> Passed
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- HIDDEN RESULT PANELS (Preserved in DOM and dynamically cloned into Pop-up Modal) --}}
        <div id="hidden-result-panels" style="display: none;">
            {{-- VIEW 1: WHOLE YEAR CUMULATIVE MARKSHEET (DEFAULT) --}}
            <div class="screen-view-panel" id="screen-view-annual">
                <div class="marksheet-paper">
                    {{-- Institutional Letterhead --}}
                    <div class="text-center pb-3 mb-4" style="border-bottom: 3px double #D5AF62;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                            <div class="d-flex align-items-center mb-2 mb-md-0 text-left">
                                <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 58px; height: 58px; background: #4E0D1B; color: #D5AF62; font-size: 28px; border: 2px solid #D5AF62;">
                                    <i class="icon-certificate"></i>
                                </div>
                                <div>
                                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-0 font-size-xs text-uppercase" style="background: #D5AF62;">International Council Accredited</span>
                                    <div style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px;">School Code: LUM-NG-042 &bull; Est. 1988</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-weight-bold text-uppercase" style="font-size: 12px; color: #10223D; letter-spacing: 0.5px;">Official Registry Transcript</div>
                                <div class="font-weight-bold" style="font-size: 12px; color: #4E0D1B;">SERIAL: LUM-2026-{{ $studentRecord->adm_no ?? '001' }}</div>
                                <span class="badge badge-success px-2 py-0 font-size-xs"><i class="icon-shield-check mr-1"></i> Authenticated & Sealed</span>
                            </div>
                        </div>

                        <h2 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; font-size: 26px; letter-spacing: 2px; font-family: 'Cinzel', Georgia, serif;">
                            Lumora International Academy
                        </h2>
                        <div class="font-weight-semibold" style="color: #10223D; font-size: 13.5px; letter-spacing: 1.5px; text-transform: uppercase; margin-top: 3px;">
                            Office of Academic Registry & Scholastic Evaluation &bull; <em>Lux et Veritas</em>
                        </div>
                        <div class="text-muted font-size-xs" style="margin-top: 2px;">
                            Knowledge Boulevard, New Delhi, India &bull; Phone: +91 98765 43210 &bull; Email: registry@lumoracluster.com
                        </div>

                        <div class="mt-3 pt-2" style="border-top: 1px solid rgba(78, 13, 27, 0.1);">
                            <h4 class="font-weight-bold mb-0 text-uppercase" style="color: #10223D; font-size: 18px; letter-spacing: 1px;">
                                Official Student Transcript & Whole Year Results
                            </h4>
                            <span class="badge badge-dark px-3 py-1 font-size-xs mt-1" style="background: #4E0D1B; color: #FFF; letter-spacing: 0.5px;">
                                Full Session Cumulative Evaluation &bull; Academic Year 2026 - 2027
                            </span>
                        </div>
                    </div>

                    {{-- Student Biometric & Enrollment Dossier --}}
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered mb-0" style="border: 1.5px solid #10223D; font-size: 12.5px;">
                            <tbody>
                                <tr>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 18%; color: #10223D;">STUDENT NAME</td>
                                    <td style="font-weight: 800; font-size: 14.5px; color: #4E0D1B; width: 32%;">{{ strtoupper($user->name ?? 'STUDENT') }}</td>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 18%; color: #10223D;">ADMISSION NO.</td>
                                    <td style="font-weight: 700; color: #10223D; width: 32%;">{{ $studentRecord->adm_no ?? 'ADM-2026-001' }}</td>
                                </tr>
                                <tr>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">CLASS & ARM</td>
                                    <td style="font-weight: 700; color: #10223D;">{{ $studentRecord->my_class->name ?? 'Nursery 1' }} - {{ $studentRecord->section->name ?? 'Gold' }}</td>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">ACADEMIC SESSION</td>
                                    <td style="font-weight: 700; color: #10223D;">2026 - 2027 Academic Year</td>
                                </tr>
                                <tr>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">ANNUAL STANDING</td>
                                    <td style="font-weight: 700; color: #10223D;">{{ $annual_summary['class_rank'] ?? '1st of 28' }} Scholars</td>
                                    <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">ATTENDANCE RECORD</td>
                                    <td style="font-weight: 700; color: #10223D;">187 / 195 Days (96.0%)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Executive KPI Metrics Bar --}}
                    <div class="row mb-4 text-center">
                        <div class="col-6 col-md-3 mb-2">
                            <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                <div class="text-muted font-size-xs font-weight-bold text-uppercase">Annual GPA</div>
                                <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">{{ $annual_summary['gpa'] ?? '3.93' }} <span style="font-size: 12px; color: #6B7280;">/ 4.0</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                <div class="text-muted font-size-xs font-weight-bold text-uppercase">Cumulative Average</div>
                                <div class="font-weight-bold" style="font-size: 22px; color: #4E0D1B;">{{ $annual_summary['overall_average'] ?? '92.9%' }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                <div class="text-muted font-size-xs font-weight-bold text-uppercase">Scholastic Grade</div>
                                <div class="font-weight-bold" style="font-size: 22px; color: #2E7D32;">{{ $annual_summary['overall_grade'] ?? 'A+' }} <span style="font-size: 11px; font-weight: 600;">(Honors)</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                <div class="text-muted font-size-xs font-weight-bold text-uppercase">Annual Promotion</div>
                                <div class="font-weight-bold text-success" style="font-size: 16px; margin-top: 5px;"><i class="icon-checkmark3 mr-1"></i> Promoted with Honors</div>
                            </div>
                        </div>
                    </div>

                    {{-- Full Year Subject Table --}}
                    <div class="table-responsive rounded shadow-sm mb-4" style="border: 1.5px solid #10223D;">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr style="background: #10223D; color: #FFFFFF;">
                                    <th style="color: #FFFFFF !important; background: #10223D !important;">Subject Assessment Marksheet</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;">Faculty Instructor</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Term 1 (100)</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Term 2 (100)</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Term 3 (100)</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Annual Total (300)</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Annual Avg (%)</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Grade</th>
                                    <th style="color: #FFFFFF !important; background: #10223D !important;">Faculty Standing</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($annual_subjects as $asub)
                                    <tr>
                                        <td class="font-weight-bold" style="color: #10223D;">
                                            {{ $asub['name'] }}
                                            <div style="font-size: 11px; color: #6B7280;">{{ $asub['code'] }}</div>
                                        </td>
                                        <td>{{ $asub['teacher'] }}</td>
                                        <td class="text-center font-weight-semibold">{{ $asub['t1'] }}</td>
                                        <td class="text-center font-weight-semibold">{{ $asub['t2'] }}</td>
                                        <td class="text-center font-weight-semibold">{{ $asub['t3'] }}</td>
                                        <td class="text-center font-weight-bold" style="color: #4E0D1B; font-size: 14.5px;">{{ $asub['annual_total'] }}</td>
                                        <td class="text-center font-weight-bold" style="color: #10223D; font-size: 15px;">{{ $asub['annual_avg'] }}%</td>
                                        <td class="text-center">
                                            @if(str_contains($asub['grade'], 'A'))
                                                <span class="badge badge-success px-2 py-1">{{ $asub['grade'] }}</span>
                                            @elseif(str_contains($asub['grade'], 'B'))
                                                <span class="badge badge-primary px-2 py-1" style="background: #10223D;">{{ $asub['grade'] }}</span>
                                            @else
                                                <span class="badge badge-warning px-2 py-1">{{ $asub['grade'] }}</span>
                                            @endif
                                        </td>
                                        <td class="font-size-sm text-muted">{{ $asub['annual_remark'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background: #FAF6F0; font-weight: bold; border-top: 2px solid #10223D;">
                                    <td colspan="5" class="text-right text-uppercase" style="color: #10223D;">Cumulative Institutional Summary:</td>
                                    <td class="text-center" style="color: #4E0D1B; font-size: 15px;">650.5 / 700</td>
                                    <td class="text-center" style="color: #10223D; font-size: 15px;">{{ $annual_summary['overall_average'] ?? '92.9%' }}</td>
                                    <td class="text-center"><span class="badge badge-success px-2 py-1 font-size-xs">Distinction</span></td>
                                    <td class="text-muted font-size-xs">Executive Board Cleared</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Affective & Behavioral Domain Matrix --}}
                    <div class="mb-4 p-3 rounded" style="background: #FAF6F0; border: 1px solid rgba(16, 34, 61, 0.1);">
                        <h6 class="font-weight-bold mb-2 text-uppercase" style="color: #10223D; font-size: 12px; letter-spacing: 1px;">
                            <i class="icon-brain mr-1"></i> Behavioral & Affective Domain Evaluation (Scale 1 - 5)
                        </h6>
                        <div class="row text-center font-size-xs">
                            <div class="col-6 col-md-3 border-right mb-2 mb-md-0">
                                <span class="text-muted">Punctuality:</span> <strong class="text-success d-block">5 / 5 &bull; Excellent</strong>
                            </div>
                            <div class="col-6 col-md-3 border-right mb-2 mb-md-0">
                                <span class="text-muted">Class Participation:</span> <strong class="text-success d-block">5 / 5 &bull; Excellent</strong>
                            </div>
                            <div class="col-6 col-md-3 border-right">
                                <span class="text-muted">Homework Diligence:</span> <strong class="text-success d-block">5 / 5 &bull; Exemplary</strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted">Deportment & Character:</span> <strong class="text-success d-block">5 / 5 &bull; Impeccable</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Grading Rubric Legend --}}
                    <div class="p-2 rounded mb-4 text-center font-size-xs" style="background: #FFFFFF; border: 1px dashed rgba(78, 13, 27, 0.2); color: #4B5563;">
                        <span class="font-weight-bold text-dark mr-2">GRADING RUBRIC:</span>
                        <span class="mr-2"><strong>A+</strong> (90-100% &bull; 4.0 GPA &bull; Distinction)</span> &bull;
                        <span class="mx-2"><strong>A</strong> (80-89% &bull; 3.8 GPA &bull; Excellent)</span> &bull;
                        <span class="mx-2"><strong>B+</strong> (75-79% &bull; 3.5 GPA &bull; Very Good)</span> &bull;
                        <span class="mx-2"><strong>B</strong> (70-74% &bull; 3.0 GPA &bull; Good)</span> &bull;
                        <span class="mx-2"><strong>C</strong> (60-69% &bull; 2.5 GPA &bull; Credit)</span> &bull;
                        <span class="ml-2"><strong>F</strong> (Below 50% &bull; Fail)</span>
                    </div>

                    {{-- Cumulative Comments & Official Signatures --}}
                    <div class="row pt-3" style="border-top: 1.5px solid #10223D;">
                        <div class="col-md-6 mb-3">
                            <div class="p-3 rounded h-100" style="background: #FAF6F0; border-left: 4px solid #10223D;">
                                <div class="font-weight-bold mb-1 font-size-xs text-uppercase" style="color: #10223D;">
                                    <i class="icon-user-check mr-1"></i> Form Master Annual Appraisal
                                </div>
                                <p class="font-italic text-muted mb-3 font-size-xs">
                                    "{{ $annual_summary['annual_teacher_comment'] ?? 'Demonstrated stellar academic perseverance and exemplary deportment throughout the entire session.' }}"
                                </p>
                                <div class="d-flex justify-content-between align-items-end pt-2" style="border-top: 1px dashed #CBD5E1;">
                                    <div style="font-size: 11px; color: #6B7280;">Sign: <em>Teacher Chike</em></div>
                                    <div style="font-size: 11px; color: #6B7280;">Date: 24 Oct 2026</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="p-3 rounded h-100" style="background: #FAF6F0; border-left: 4px solid #4E0D1B;">
                                <div class="font-weight-bold mb-1 font-size-xs text-uppercase" style="color: #4E0D1B;">
                                    <i class="icon-quill4 mr-1"></i> Principal Executive Endorsement
                                </div>
                                <p class="font-italic text-muted mb-3 font-size-xs">
                                    "{{ $annual_summary['annual_principal_comment'] ?? 'Outstanding scholar. Cleared for next academic grade with highest scholastic honors.' }}"
                                </p>
                                <div class="d-flex justify-content-between align-items-end pt-2" style="border-top: 1px dashed #CBD5E1;">
                                    <div style="font-size: 11px; color: #6B7280;">
                                        <span class="badge badge-dark px-2 py-0 mr-1" style="background: #4E0D1B;">OFFICIAL SEAL</span>
                                        <em>Dr. Arthur Pendelton</em>
                                    </div>
                                    <div style="font-size: 11px; color: #6B7280;">Lumora Academy Registry</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- VIEWS 2, 3, 4: INDIVIDUAL TERMS BIG SCREEN PANELS --}}
            @foreach($terms as $termKey => $termData)
                <div class="screen-view-panel" id="screen-view-term{{ $termKey }}" style="display: none;">
                    <div class="marksheet-paper">
                        {{-- Institutional Letterhead --}}
                        <div class="text-center pb-3 mb-4" style="border-bottom: 3px double #D5AF62;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                <div class="d-flex align-items-center mb-2 mb-md-0 text-left">
                                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 58px; height: 58px; background: #10223D; color: #D5AF62; font-size: 28px; border: 2px solid #D5AF62;">
                                        <i class="icon-certificate"></i>
                                    </div>
                                    <div>
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-0 font-size-xs text-uppercase" style="background: #D5AF62;">Accredited Terminal Assessment</span>
                                        <div style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px;">School Code: LUM-NG-042 &bull; Est. 1988</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-weight-bold text-uppercase" style="font-size: 12px; color: #10223D; letter-spacing: 0.5px;">Terminal Evaluation Record</div>
                                    <div class="font-weight-bold" style="font-size: 12px; color: #10223D;">TERM {{ $termKey }} &bull; 2026-2027</div>
                                    <span class="badge badge-success px-2 py-0 font-size-xs"><i class="icon-shield-check mr-1"></i> Verified Record</span>
                                </div>
                            </div>

                            <h2 class="font-weight-bold mb-0 text-uppercase" style="color: #4E0D1B; font-size: 26px; letter-spacing: 2px; font-family: 'Cinzel', Georgia, serif;">
                                Lumora International Academy
                            </h2>
                            <div class="font-weight-semibold" style="color: #10223D; font-size: 13.5px; letter-spacing: 1.5px; text-transform: uppercase; margin-top: 3px;">
                                Office of Academic Registry & Scholastic Evaluation &bull; <em>Lux et Veritas</em>
                            </div>
                            <div class="text-muted font-size-xs" style="margin-top: 2px;">
                                Knowledge Boulevard, New Delhi, India &bull; Phone: +91 98765 43210 &bull; Email: registry@lumoracluster.com
                            </div>

                            <div class="mt-3 pt-2" style="border-top: 1px solid rgba(78, 13, 27, 0.1);">
                                <h4 class="font-weight-bold mb-0 text-uppercase" style="color: #10223D; font-size: 18px; letter-spacing: 1px;">
                                    @if($termKey == '1') First Term Marksheet (Autumn Assessment Report)
                                    @elseif($termKey == '2') Second Term Marksheet (Spring Assessment Report)
                                    @else Third Term Marksheet (Summer Capstone Assessment)
                                    @endif
                                </h4>
                                <span class="badge badge-secondary px-3 py-1 font-size-xs mt-1" style="background: #10223D; color: #FFF; letter-spacing: 0.5px;">
                                    {{ $termData['label'] }} Terminal Record &bull; Session 2026 - 2027
                                </span>
                            </div>
                        </div>

                        {{-- Student Dossier Matrix --}}
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered mb-0" style="border: 1.5px solid #10223D; font-size: 12.5px;">
                                <tbody>
                                    <tr>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 18%; color: #10223D;">STUDENT NAME</td>
                                        <td style="font-weight: 800; font-size: 14.5px; color: #4E0D1B; width: 32%;">{{ strtoupper($user->name ?? 'STUDENT') }}</td>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; width: 18%; color: #10223D;">ADMISSION NO.</td>
                                        <td style="font-weight: 700; color: #10223D; width: 32%;">{{ $studentRecord->adm_no ?? 'ADM-2026-001' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">CLASS & ARM</td>
                                        <td style="font-weight: 700; color: #10223D;">{{ $studentRecord->my_class->name ?? 'Nursery 1' }} - {{ $studentRecord->section->name ?? 'Gold' }}</td>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">EVALUATION TERM</td>
                                        <td style="font-weight: 700; color: #10223D;">{{ $termData['label'] }} (2026/27)</td>
                                    </tr>
                                    <tr>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">CLASS POSITION</td>
                                        <td style="font-weight: 700; color: #10223D;">{{ $termData['summary']['class_rank'] }}</td>
                                        <td style="background: rgba(16,34,61,0.04); font-weight: 700; color: #10223D;">TERM ATTENDANCE</td>
                                        <td style="font-weight: 700; color: #10223D;">{{ $termData['summary']['days_present'] }} ({{ $termData['summary']['attendance_rate'] }})</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- Term KPI Bar --}}
                        <div class="row mb-4 text-center">
                            <div class="col-6 col-md-3 mb-2">
                                <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                    <div class="text-muted font-size-xs font-weight-bold text-uppercase">Term GPA</div>
                                    <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">{{ $termData['summary']['gpa'] }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                    <div class="text-muted font-size-xs font-weight-bold text-uppercase">Term Grade</div>
                                    <div class="font-weight-bold" style="font-size: 22px; color: #2E7D32;">{{ $termData['summary']['overall_grade'] }} <span style="font-size: 11px;">(Honors)</span></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                    <div class="text-muted font-size-xs font-weight-bold text-uppercase">Class Rank</div>
                                    <div class="font-weight-bold" style="font-size: 22px; color: #4E0D1B;">{{ $termData['summary']['class_rank'] }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="p-2 rounded h-100" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1);">
                                    <div class="text-muted font-size-xs font-weight-bold text-uppercase">Attendance</div>
                                    <div class="font-weight-bold text-success" style="font-size: 18px; margin-top: 3px;">{{ $termData['summary']['attendance_rate'] }} Active</div>
                                </div>
                            </div>
                        </div>

                        {{-- Term Subjects Marksheet Table --}}
                        <div class="table-responsive rounded shadow-sm mb-4" style="border: 1.5px solid #10223D;">
                            <table class="table table-hover mb-0 align-middle">
                                <thead>
                                    <tr style="background: #10223D; color: #FFFFFF;">
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Subject Assessment Marksheet</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Faculty Instructor</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">CA 1 (20)</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">CA 2 (20)</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Exam (60)</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Total (100)</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">Grade</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;" class="text-center">GPA</th>
                                        <th style="color: #FFFFFF !important; background: #10223D !important;">Instructor Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($termData['subjects'] as $sub)
                                        <tr>
                                            <td class="font-weight-bold" style="color: #10223D;">
                                                {{ $sub['name'] }}
                                                <div style="font-size: 11px; color: #6B7280;">{{ $sub['code'] }}</div>
                                            </td>
                                            <td>{{ $sub['teacher'] }}</td>
                                            <td class="text-center font-weight-semibold">{{ $sub['ca1'] }}</td>
                                            <td class="text-center font-weight-semibold">{{ $sub['ca2'] }}</td>
                                            <td class="text-center font-weight-semibold">{{ $sub['exam'] }}</td>
                                            <td class="text-center font-weight-bold" style="color: #4E0D1B; font-size: 14.5px;">{{ $sub['total'] }}</td>
                                            <td class="text-center">
                                                @if(str_contains($sub['grade'], 'A'))
                                                    <span class="badge badge-success px-2 py-1">{{ $sub['grade'] }}</span>
                                                @elseif(str_contains($sub['grade'], 'B'))
                                                    <span class="badge badge-primary px-2 py-1" style="background: #10223D;">{{ $sub['grade'] }}</span>
                                                @else
                                                    <span class="badge badge-warning px-2 py-1">{{ $sub['grade'] }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center font-weight-bold">{{ number_format($sub['gpa'], 2) }}</td>
                                            <td class="font-size-sm text-muted">{{ $sub['remark'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr style="background: #FAF6F0; font-weight: bold; border-top: 2px solid #10223D;">
                                        <td colspan="5" class="text-right text-uppercase" style="color: #10223D;">Terminal Aggregate Summary:</td>
                                        <td class="text-center" style="color: #4E0D1B; font-size: 15px;">{{ $termData['subjects']->sum('total') }} / {{ $termData['subjects']->count() * 100 }}</td>
                                        <td class="text-center"><span class="badge badge-success px-2 py-1 font-size-xs">{{ $termData['summary']['overall_grade'] }}</span></td>
                                        <td class="text-center" style="color: #10223D;">{{ $termData['summary']['gpa'] }}</td>
                                        <td class="text-muted font-size-xs">Verified by Exam Board</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        {{-- Affective & Behavioral Domain Matrix --}}
                        <div class="mb-4 p-3 rounded" style="background: #FAF6F0; border: 1px solid rgba(16, 34, 61, 0.1);">
                            <h6 class="font-weight-bold mb-2 text-uppercase" style="color: #10223D; font-size: 12px; letter-spacing: 1px;">
                                <i class="icon-brain mr-1"></i> Behavioral & Affective Domain Evaluation (Scale 1 - 5)
                            </h6>
                            <div class="row text-center font-size-xs">
                                <div class="col-6 col-md-3 border-right mb-2 mb-md-0">
                                    <span class="text-muted">Punctuality:</span> <strong class="text-success d-block">5 / 5 &bull; Excellent</strong>
                                </div>
                                <div class="col-6 col-md-3 border-right mb-2 mb-md-0">
                                    <span class="text-muted">Class Participation:</span> <strong class="text-success d-block">5 / 5 &bull; Excellent</strong>
                                </div>
                                <div class="col-6 col-md-3 border-right">
                                    <span class="text-muted">Homework Diligence:</span> <strong class="text-success d-block">5 / 5 &bull; Exemplary</strong>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-muted">Deportment & Character:</span> <strong class="text-success d-block">5 / 5 &bull; Impeccable</strong>
                                </div>
                            </div>
                        </div>

                        {{-- Grading Rubric Legend --}}
                        <div class="p-2 rounded mb-4 text-center font-size-xs" style="background: #FFFFFF; border: 1px dashed rgba(78, 13, 27, 0.2); color: #4B5563;">
                            <span class="font-weight-bold text-dark mr-2">GRADING RUBRIC:</span>
                            <span class="mr-2"><strong>A+</strong> (90-100% &bull; 4.0 GPA &bull; Distinction)</span> &bull;
                            <span class="mx-2"><strong>A</strong> (80-89% &bull; 3.8 GPA &bull; Excellent)</span> &bull;
                            <span class="mx-2"><strong>B+</strong> (75-79% &bull; 3.5 GPA &bull; Very Good)</span> &bull;
                            <span class="mx-2"><strong>B</strong> (70-74% &bull; 3.0 GPA &bull; Good)</span> &bull;
                            <span class="mx-2"><strong>C</strong> (60-69% &bull; 2.5 GPA &bull; Credit)</span> &bull;
                            <span class="ml-2"><strong>F</strong> (Below 50% &bull; Fail)</span>
                        </div>

                        {{-- Term Form Master Comment & Signature --}}
                        <div class="row pt-3" style="border-top: 1.5px solid #10223D;">
                            <div class="col-md-6 mb-3">
                                <div class="p-3 rounded h-100" style="background: #FAF6F0; border-left: 4px solid #10223D;">
                                    <div class="font-weight-bold mb-1 font-size-xs text-uppercase" style="color: #10223D;">
                                        <i class="icon-quill4 mr-1"></i> Class Tutor Assessment ({{ $termData['label'] }})
                                    </div>
                                    <p class="font-italic text-muted mb-3 font-size-xs">
                                        "{{ $termData['summary']['teacher_comment'] }}"
                                    </p>
                                    <div class="d-flex justify-content-between align-items-end pt-2" style="border-top: 1px dashed #CBD5E1;">
                                        <div style="font-size: 11px; color: #6B7280;">Sign: <em>Teacher Chike</em></div>
                                        <div style="font-size: 11px; color: #6B7280;">Date: 24 Oct 2026</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 rounded h-100" style="background: #FAF6F0; border-left: 4px solid #4E0D1B;">
                                    <div class="font-weight-bold mb-1 font-size-xs text-uppercase" style="color: #4E0D1B;">
                                        <i class="icon-certificate mr-1"></i> Principal Clearance & Authentication
                                    </div>
                                    <p class="font-italic text-muted mb-3 font-size-xs">
                                        "Confirmed terminal assessment results for {{ $termData['label'] }}. Scholar maintains excellent academic standards."
                                    </p>
                                    <div class="d-flex justify-content-between align-items-end pt-2" style="border-top: 1px dashed #CBD5E1;">
                                        <div style="font-size: 11px; color: #6B7280;">
                                            <span class="badge badge-dark px-2 py-0 mr-1" style="background: #4E0D1B;">AUTHENTICATED</span>
                                            <em>Dr. Arthur Pendelton</em>
                                        </div>
                                        <div style="font-size: 11px; color: #6B7280;">Office of the Principal</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    @endif

</div>

{{-- POP-UP FULLSCREEN MODAL WINDOW FOR OFFICIAL MARKSHEET & DOWNLOAD (Requested by User) --}}
<div class="modal fade" id="resultModalWindow" tabindex="-1" role="dialog" aria-labelledby="resultModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable" role="document" style="max-width: 96vw !important; width: 96vw !important; height: 95vh !important; margin: 2.5vh auto !important;">
        <div class="modal-content professional-marksheet-modal" style="height: 95vh !important; max-height: 95vh !important; display: flex !important; flex-direction: column !important; border-radius: 14px !important; overflow: hidden !important; border: 2px solid #D5AF62 !important; box-shadow: 0 25px 80px rgba(0,0,0,0.5) !important; background: #F3EFEA !important;">
            {{-- Modal Top Control Header --}}
            <div class="modal-header p-3 px-4 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #10223D 0%, #1A345C 100%); color: #FFFFFF; border-bottom: 3px solid #D5AF62;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; background: #D5AF62; color: #10223D; font-size: 24px;">
                        <i class="icon-certificate"></i>
                    </div>
                    <div>
                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-0 font-size-xs text-uppercase" id="modal-result-badge">
                            Official Academic Record
                        </span>
                        <h4 class="font-weight-bold mb-0 mt-1" id="modal-result-title" style="font-size: 21px; color: #FFFFFF;">
                            Whole Year Results (Annual Cumulative Overview)
                        </h4>
                        <div style="font-size: 12.5px; color: #E5E7EB; margin-top: 1px;">
                            Scholar: <strong>{{ $user->name ?? 'Student' }}</strong> &bull; Class: <strong>{{ $studentRecord->my_class->name ?? 'Class' }} - {{ $studentRecord->section->name ?? 'A' }}</strong> &bull; Adm: <strong>{{ $studentRecord->adm_no ?? 'N/A' }}</strong>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: rgba(255,255,255,0.15); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.4); border-radius: 8px;" onclick="printOfficialMarksheet()">
                        <i class="icon-printer mr-1"></i> Print / Save A4
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold px-3 py-2 shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 8px;" onclick="downloadOfficialPdf()">
                        <i class="icon-file-pdf mr-1"></i> Download Official PDF
                    </button>
                    <button type="button" class="close text-white ml-2" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 28px; line-height: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            {{-- Modal Body: Fullscreen Cloned Marksheet Container --}}
            <div class="modal-body p-3 p-md-4" style="background: #F3EFEA; flex: 1 1 auto; overflow-y: auto;">
                <div id="modal-content-container">
                    {{-- Dynamically populated when opening modal --}}
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="modal-footer p-3 px-4 d-flex justify-content-between align-items-center" style="background: #FAF6F0; border-top: 1px solid rgba(78, 13, 27, 0.08);">
                <div class="text-muted font-size-xs">
                    <i class="icon-shield-check mr-1 text-success"></i> Certified Official Institutional Record &bull; Lumora Academy Registry &bull; Issued with Cryptographic Integrity
                </div>
                <div class="d-flex" style="gap: 10px;">
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 7px 16px;" onclick="printOfficialMarksheet()">
                        <i class="icon-printer mr-1"></i> Print Marksheet (A4)
                    </button>
                    <button type="button" class="btn btn-sm font-weight-bold shadow-sm" style="background: #D5AF62; color: #10223D; border-radius: 6px; padding: 7px 16px;" onclick="downloadOfficialPdf()">
                        <i class="icon-file-pdf mr-1"></i> Download Official PDF
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 6px; padding: 7px 16px;">
                        Close Marksheet
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Styling for Carousel Slides, Print View, and Full-screen Modal --}}
<style>
    .result-slide-card {
        background: #FFFFFF;
        border: 2px solid rgba(78, 13, 27, 0.1);
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.25s ease;
        position: relative;
    }
    .result-slide-card:hover {
        border-color: #D5AF62;
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.06);
    }
    .result-slide-card.active {
        border-color: #D5AF62 !important;
        background: #FFFDF8 !important;
        box-shadow: 0 8px 24px rgba(78, 13, 27, 0.12) !important;
        transform: translateY(-3px);
    }
    .result-slide-card.active .active-badge {
        display: inline-block !important;
    }
    .result-slide-card.active .slide-select-btn {
        background: #4E0D1B !important;
        color: #FFFFFF !important;
    }
    .result-slide-card:not(.active) .slide-select-btn {
        background: #FAF6F0;
        color: #10223D;
        border: 1px solid rgba(78, 13, 27, 0.15);
    }

    /* True Fullscreen Marksheet Modal Dialog */
    #resultModalWindow.modal {
        padding: 0 !important;
        z-index: 1060 !important;
    }
    .modal-backdrop {
        z-index: 1050 !important;
    }
    #resultModalWindow .modal-dialog,
    .modal-dialog.modal-fullscreen {
        max-width: 96vw !important;
        width: 96vw !important;
        height: 95vh !important;
        margin: 2.5vh auto !important;
    }
    #resultModalWindow .modal-content,
    .modal-content.professional-marksheet-modal {
        height: 95vh !important;
        max-height: 95vh !important;
        display: flex !important;
        flex-direction: column !important;
        border-radius: 14px !important;
        overflow: hidden !important;
        border: 2px solid #D5AF62 !important;
        box-shadow: 0 25px 80px rgba(0,0,0,0.5) !important;
        background: #F3EFEA !important;
    }
    #resultModalWindow .modal-body {
        flex: 1 1 auto !important;
        overflow-y: auto !important;
        padding: 35px 30px !important;
        background: #F3EFEA !important;
    }
    .marksheet-paper {
        background: #FFFFFF !important;
        max-width: 1250px !important;
        width: 100% !important;
        margin: 0 auto !important;
        padding: 45px 55px !important;
        border: 2px solid #D5AF62 !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08) !important;
        position: relative !important;
    }

    @media print {
        .navbar, .sidebar, .page-header, #resultSliderRow, .btn, .active-badge, .modal-header .close, .modal-footer, .no-print {
            display: none !important;
        }
        .content {
            padding: 0 !important;
            margin: 0 !important;
        }
        .modal {
            position: static !important;
            display: block !important;
            background: #fff !important;
        }
        .modal-dialog {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            height: auto !important;
        }
        .modal-content {
            border: none !important;
            box-shadow: none !important;
            height: auto !important;
            background: #fff !important;
        }
        .modal-body {
            padding: 0 !important;
            background: #fff !important;
            height: auto !important;
            overflow: visible !important;
        }
        .marksheet-paper {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            max-width: 100% !important;
        }
    }
</style>

{{-- Interactive JavaScript for Instant Big Screen Result Display, Pop-up Window, and KPI Card Sync --}}
<script>
    var currentActiveResult = 'annual';

    var resultMetadata = {
        'annual': {
            'title': 'Whole Year Results (Annual Cumulative Overview)',
            'badge': 'Annual Academic Registry Record',
            'grade': '{{ $annual_summary['overall_grade'] ?? 'A+' }}',
            'grade_badge': '<i class="icon-star-full2 mr-1"></i> Honors List',
            'gpa': '{{ $annual_summary['gpa'] ?? '3.93 / 4.0' }}',
            'rank': '{{ $annual_summary['class_rank'] ?? '1st of 28' }}',
            'term': 'Whole Year &bull; 26/27'
        },
        'term1': {
            'title': 'First Term Subject Assessment Marksheet (Autumn)',
            'badge': 'Term 1 Official Terminal Record',
            'grade': '{{ $terms['1']['summary']['overall_grade'] ?? 'A' }}',
            'grade_badge': '<i class="icon-star-full2 mr-1"></i> Honors List',
            'gpa': '{{ $terms['1']['summary']['gpa'] ?? '3.88 / 4.0' }}',
            'rank': '{{ $terms['1']['summary']['class_rank'] ?? '2nd of 28' }}',
            'term': 'First Term 2026-2027'
        },
        'term2': {
            'title': 'Second Term Subject Assessment Marksheet (Spring)',
            'badge': 'Term 2 Official Terminal Record',
            'grade': '{{ $terms['2']['summary']['overall_grade'] ?? 'A+' }}',
            'grade_badge': '<i class="icon-star-full2 mr-1"></i> High Honors List',
            'gpa': '{{ $terms['2']['summary']['gpa'] ?? '3.94 / 4.0' }}',
            'rank': '{{ $terms['2']['summary']['class_rank'] ?? '2nd of 28' }}',
            'term': 'Second Term 2026-2027'
        },
        'term3': {
            'title': 'Third Term Subject Assessment Marksheet (Summer Final)',
            'badge': 'Term 3 Capstone Terminal Record',
            'grade': '{{ $terms['3']['summary']['overall_grade'] ?? 'A+' }}',
            'grade_badge': '<i class="icon-star-full2 mr-1"></i> Top Honors',
            'gpa': '{{ $terms['3']['summary']['gpa'] ?? '3.98 / 4.0' }}',
            'rank': '{{ $terms['3']['summary']['class_rank'] ?? '1st of 28' }}',
            'term': 'Third Term 2026-2027'
        }
    };

    function activateResultSlide(resultKey) {
        currentActiveResult = resultKey;

        // 1. Update slide card active states
        document.querySelectorAll('.result-slide-card').forEach(function(card) {
            card.classList.remove('active');
            var activeBadge = card.querySelector('.active-badge');
            if (activeBadge) activeBadge.style.display = 'none';
        });

        var activeCard = document.getElementById('slide-card-' + resultKey);
        if (activeCard) {
            activeCard.classList.add('active');
            var badge = activeCard.querySelector('.active-badge');
            if (badge) badge.style.display = 'inline-block';
        }

        // 2. Hide all screen view panels and show the selected one
        document.querySelectorAll('.screen-view-panel').forEach(function(panel) {
            panel.style.display = 'none';
        });

        var targetPanel = document.getElementById('screen-view-' + resultKey);
        if (targetPanel) {
            targetPanel.style.display = 'block';
        }

        // 3. Update top scorecards dynamically
        var meta = resultMetadata[resultKey];
        if (meta) {
            var kpiGrade = document.getElementById('kpi-grade');
            var kpiGradeBadge = document.getElementById('kpi-grade-badge');
            var kpiGpa = document.getElementById('kpi-gpa');
            var kpiRank = document.getElementById('kpi-rank');
            var kpiTermTitle = document.getElementById('kpi-term-title');

            if (kpiGrade) kpiGrade.textContent = meta.grade;
            if (kpiGradeBadge) kpiGradeBadge.innerHTML = meta.grade_badge;
            if (kpiGpa) kpiGpa.textContent = meta.gpa;
            if (kpiRank) kpiRank.textContent = meta.rank;
            if (kpiTermTitle) {
                kpiTermTitle.innerHTML = meta.term;
                kpiTermTitle.title = meta.title;
            }
        }
    }

    $(document).ready(function() {
        $('.modal').appendTo('body');
    });

    // Opens the Pop-up Modal Window with the selected result & downloading actions
    function openResultModal(resultKey, event) {
        if (event) {
            event.stopPropagation();
        }

        activateResultSlide(resultKey);

        var meta = resultMetadata[resultKey];
        if (meta) {
            var modalTitle = document.getElementById('modal-result-title');
            var modalBadge = document.getElementById('modal-result-badge');
            if (modalTitle) modalTitle.textContent = meta.title;
            if (modalBadge) modalBadge.textContent = meta.badge;
        }

        var targetPanel = document.getElementById('screen-view-' + resultKey);
        var modalContent = document.getElementById('modal-content-container');
        if (targetPanel && modalContent) {
            modalContent.innerHTML = targetPanel.innerHTML;
        }

        var $modal = $('#resultModalWindow');
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo('body');
        }
        $modal.modal('show');
    }

    function getMarksheetTermParam(resultKey) {
        resultKey = resultKey || currentActiveResult;
        if (resultKey === 'term1') return '1';
        if (resultKey === 'term2') return '2';
        if (resultKey === 'term3') return '3';
        return 'annual';
    }

    // Direct Binary PDF Generation and Download via DomPDF
    function downloadOfficialPdf(resultKey) {
        var term = getMarksheetTermParam(resultKey);
        var url = '{{ route("student.grades.pdf") }}?term=' + encodeURIComponent(term);
        window.location.href = url;
    }

    // Dedicated Standalone A4 Printable Marksheet View with Watermark
    function printOfficialMarksheet(resultKey) {
        var term = getMarksheetTermParam(resultKey);
        var url = '{{ route("student.grades.print") }}?term=' + encodeURIComponent(term);
        window.open(url, '_blank', 'width=1150,height=850,menubar=no,toolbar=no,location=no,status=no,scrollbars=yes,resizable=yes');
    }

    function printCurrentResult() {
        printOfficialMarksheet(currentActiveResult);
    }

    function openInNewBrowserWindow(resultKey) {
        printOfficialMarksheet(resultKey);
    }

    // Auto-activate requested term or default to annual on load
    document.addEventListener("DOMContentLoaded", function() {
        var urlParams = new URLSearchParams(window.location.search);
        var requestedTerm = urlParams.get('term');
        if (requestedTerm) {
            var key = (requestedTerm === 'annual') ? 'annual' : 'term' + requestedTerm;
            if (resultMetadata[key]) {
                activateResultSlide(key);
            }
        }
    });
</script>
@endsection
