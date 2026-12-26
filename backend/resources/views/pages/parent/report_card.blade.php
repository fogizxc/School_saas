@extends('layouts.master')
@section('page_title', 'Official Academic Report Card — ' . ($student->user->name ?? 'Scholar'))

@section('content')
<style>
    :root {
        --rc-navy: #10223D;
        --rc-burgundy: #4E0D1B;
        --rc-gold: #C5A059;
        --rc-cream: #FAF7F2;
        --rc-border: #E5E7EB;
    }

    .report-card-shell {
        background: #ffffff;
        border-radius: 16px;
        border: 2px solid var(--rc-gold);
        box-shadow: 0 15px 40px rgba(16, 34, 61, 0.08);
        overflow: hidden;
        max-width: 960px;
        margin: 0 auto 40px auto;
    }

    .rc-header {
        background: var(--rc-navy);
        color: #ffffff;
        padding: 32px 36px 24px 36px;
        border-bottom: 4px solid var(--rc-gold);
        position: relative;
    }

    .rc-watermark {
        position: absolute;
        right: 25px;
        top: 20px;
        font-size: 110px;
        opacity: 0.04;
        color: #ffffff;
        pointer-events: none;
    }

    .rc-table th {
        background: #F3F4F6;
        color: var(--rc-navy);
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-top: none;
    }

    .rc-table td {
        font-size: 13.5px;
        vertical-align: middle;
    }

    .scale-selector-pill {
        border-radius: 20px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
    }

    .scale-selector-pill.active {
        background: var(--rc-navy);
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(16, 34, 61, 0.2);
    }

    .scale-selector-pill:not(.active) {
        background: #E5E7EB;
        color: #4B5563;
    }

    @media print {
        body * {
            visibility: hidden;
        }
        .report-card-shell, .report-card-shell * {
            visibility: visible;
        }
        .report-card-shell {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: none;
            box-shadow: none;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

{{-- Action Toolbar --}}
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap no-print" style="max-width: 960px; margin: 0 auto 20px auto; gap: 12px;">
    <div>
        <a href="{{ Auth::user()->user_type === 'parent' ? route('parent.dashboard') : route('student.dashboard') }}" class="btn btn-sm btn-light font-weight-semibold shadow-sm">
            <i class="icon-arrow-left52 mr-1"></i> Back to Dashboard
        </a>
    </div>

    {{-- Curriculum Scale Selector --}}
    <div class="d-flex align-items-center bg-white p-1 rounded-pill shadow-sm" style="border: 1px solid #E5E7EB; gap: 4px;">
        <span class="font-size-xs text-muted font-weight-bold ml-2 mr-1">Grading Scale:</span>
        <a href="?scale=cbse" class="scale-selector-pill {{ $scale === 'cbse' ? 'active' : '' }}">CBSE 9-Point</a>
        <a href="?scale=gpa" class="scale-selector-pill {{ $scale === 'gpa' ? 'active' : '' }}">GPA 4.0</a>
        <a href="?scale=ib" class="scale-selector-pill {{ $scale === 'ib' ? 'active' : '' }}">IB 1-7</a>
        <a href="?scale=standard" class="scale-selector-pill {{ $scale === 'standard' ? 'active' : '' }}">Standard</a>
    </div>

    <div>
        <button onclick="window.print()" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: var(--rc-burgundy); border-radius: 8px;">
            <i class="icon-printer mr-1"></i> Print / Save Official PDF
        </button>
    </div>
</div>

{{-- At Risk Intervention Banner --}}
@if($at_risk)
<div class="alert alert-danger shadow-sm mb-4 no-print text-center font-weight-bold" style="max-width: 960px; margin: 0 auto 20px auto; border-radius: 10px;">
    <i class="icon-warning2 mr-1"></i> {{ $at_risk_warning }}
</div>
@endif

{{-- Report Card Document Shell --}}
<div class="report-card-shell">
    {{-- Header --}}
    <div class="rc-header">
        <i class="icon-certificate rc-watermark"></i>
        <div class="row align-items-center">
            <div class="col-md-2 text-center text-md-left mb-3 mb-md-0">
                <img src="{{ \App\Helpers\Qs::getSchoolLogoUrl() }}" alt="School Crest" class="rounded-circle bg-white p-1" style="width: 76px; height: 76px; object-fit: contain; border: 2px solid var(--rc-gold);">
            </div>
            <div class="col-md-7 text-center text-md-left">
                <span class="badge px-2 py-1 text-uppercase font-weight-bold" style="background: rgba(197, 160, 89, 0.2); color: var(--rc-gold); font-size: 11px;">
                    Official Terminal Evaluation Dossier • {{ $session }}
                </span>
                <h2 class="font-weight-bold mb-1 text-white" style="letter-spacing: -0.5px;">{{ \App\Helpers\Qs::getSetting('system_name') }}</h2>
                <p class="mb-0 text-white-50 font-size-sm">Accredited Institution of Rigor & Character • Central Examination Board</p>
            </div>
            <div class="col-md-3 text-center text-md-right mt-3 mt-md-0">
                <div class="p-2 rounded text-center" style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15);">
                    <div class="font-size-xs text-white-50 text-uppercase">Evaluation Term</div>
                    <div class="font-weight-bold text-white font-size-lg">{{ $exam->name ?? 'Term Examination' }}</div>
                    <span class="badge badge-success mt-1 px-2">Official Seal Validated</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Scholar Metadata Strip --}}
    <div class="p-4" style="background: var(--rc-cream); border-bottom: 1px solid var(--rc-border);">
        <div class="row text-dark">
            <div class="col-sm-6 col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Scholar Name</div>
                <div class="font-weight-bold font-size-base text-navy">{{ $student->user->name }}</div>
            </div>
            <div class="col-sm-6 col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Admission Number</div>
                <div class="font-weight-bold font-size-base">{{ $student->adm_no }}</div>
            </div>
            <div class="col-sm-6 col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Class & Section</div>
                <div class="font-weight-bold font-size-base">{{ $student->my_class->name ?? 'Grade' }} - {{ $student->section->name ?? 'A' }}</div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Attendance Ratio</div>
                <div class="font-weight-bold font-size-base text-success">{{ $present_days }} / {{ $working_days }} Days ({{ $attendance_rate }}%)</div>
            </div>
        </div>
    </div>

    {{-- Academic Performance Table --}}
    <div class="p-4">
        <h5 class="font-weight-bold mb-3" style="color: var(--rc-navy);">
            <i class="icon-books mr-1 text-gold"></i> Scholastic Performance & Discipline Analysis
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered table-striped rc-table text-center mb-0">
                <thead>
                    <tr>
                        <th class="text-left" style="width: 32%;">Core Discipline / Subject</th>
                        <th>Code</th>
                        <th>Theory (70)</th>
                        <th>Practical (30)</th>
                        <th>Total (100)</th>
                        <th>Grade</th>
                        <th>Point</th>
                        <th>Academic Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subjects as $sub)
                    <tr>
                        <td class="text-left font-weight-semibold text-dark">{{ $sub['name'] }}</td>
                        <td><span class="badge badge-light border">{{ $sub['code'] }}</span></td>
                        <td>{{ $sub['theory'] }}</td>
                        <td>{{ $sub['practical'] }}</td>
                        <td class="font-weight-bold font-size-base">{{ $sub['total'] }}</td>
                        <td>
                            <span class="badge {{ $sub['badge'] }} px-2 py-1 font-size-sm">{{ $sub['grade'] }}</span>
                        </td>
                        <td class="font-weight-semibold">{{ $sub['point'] }}</td>
                        <td class="font-size-xs text-muted font-weight-semibold">{{ $sub['status'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #F9FAFB; font-weight: bold;">
                        <td colspan="4" class="text-right text-uppercase font-size-xs">Cumulative Evaluation Summary:</td>
                        <td class="font-size-lg text-navy">{{ $total_earned }} / {{ $total_max }}</td>
                        <td><span class="badge {{ $overall_badge }} px-2 py-1 font-size-base">{{ $overall_grade }}</span></td>
                        <td class="font-size-base">{{ $overall_point }}</td>
                        <td class="text-success font-size-sm">{{ $percentage }}% Overall</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Co-Scholastic & Personal Skills Radar --}}
    <div class="px-4 pb-4">
        <div class="row">
            <div class="col-md-7 mb-4 mb-md-0">
                <div class="p-3 rounded h-100" style="background: #FAF7F2; border: 1px solid var(--rc-border);">
                    <h6 class="font-weight-bold mb-3" style="color: var(--rc-navy);">
                        <i class="icon-trophy3 mr-1 text-gold"></i> Co-Scholastic & Behavioral Development
                    </h6>
                    <div class="d-flex flex-column" style="gap: 10px;">
                        @foreach($co_scholastic as $cs)
                        <div>
                            <div class="d-flex justify-content-between font-size-xs font-weight-bold mb-1">
                                <span>{{ $cs['skill'] }}</span>
                                <span class="text-navy">{{ $cs['rating'] }}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar" style="width: {{ $cs['score'] }}%; background-color: var(--rc-navy);"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Terminal Remarks & Official Approval --}}
            <div class="col-md-5">
                <div class="p-3 rounded h-100 d-flex flex-column justify-content-between" style="background: #FFFFFF; border: 1px solid var(--rc-border);">
                    <div>
                        <h6 class="font-weight-bold mb-2 text-dark font-size-sm">
                            <i class="icon-comment-discussion mr-1 text-gold"></i> Homeroom Faculty Remarks:
                        </h6>
                        <p class="font-italic font-size-xs text-muted mb-3" style="line-height: 1.5;">
                            "{{ $teacher_remarks }}"
                        </p>

                        <h6 class="font-weight-bold mb-1 text-dark font-size-sm">
                            <i class="icon-stamp mr-1 text-gold"></i> Headmaster Assessment:
                        </h6>
                        <p class="font-italic font-size-xs text-muted mb-0" style="line-height: 1.5;">
                            "{{ $principal_remarks }}"
                        </p>
                    </div>

                    <div class="pt-3 mt-3 border-top text-center">
                        <div class="d-flex justify-content-between align-items-end">
                            <div>
                                <div style="font-family: 'Brush Script MT', cursive; font-size: 20px; color: var(--rc-burgundy);">{{ Qs::getSetting('principal_name') ?: 'Principal' }}</div>
                                <div class="font-size-xs text-muted text-uppercase" style="border-top: 1px solid #D1D5DB; padding-top: 2px;">Principal &amp; Head of School</div>
                            </div>
                            <div>
                                <div class="badge badge-light border text-monospace font-size-xs p-1">
                                    VERIFIED: {{ $auth_hash }}
                                </div>
                                <div class="font-size-xs text-muted mt-1">Digital Tamper-Proof Hash</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
