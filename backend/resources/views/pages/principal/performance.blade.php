@extends('layouts.master')
@section('page_title', 'Head of School — Scholar Performance Dossier & Outlier Radar')

@section('content')
<div class="container-fluid p-0">

    <!-- 1. Executive Desk Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-pill text-uppercase mr-2 font-weight-bold" style="background: rgba(16, 34, 61, 0.1); color: #10223D; font-size: 11px; padding: 6px 12px; letter-spacing: 0.5px;">
                    <i class="icon-meter2 mr-1"></i> Academic Analytics & Scholar Dossier
                </span>
                <span class="text-muted font-size-sm"><i class="icon-calendar3 mr-1"></i> Academic Session {{ Qs::getSetting('current_session') }}</span>
            </div>
            <h1 class="h3 font-weight-bold mb-1" style="color: #10223D; letter-spacing: -0.5px;">Universal Scholar Performance & Outlier Intelligence</h1>
            <p class="text-muted mb-0 font-size-sm">Instant scholar dossier search by Name, Admission Number, or Class with automatic Outlier Radar (Top Stars vs At-Risk Scholars).</p>
        </div>

        <div class="mt-3 mt-md-0 d-flex align-items-center">
            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-semibold shadow-sm" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Cockpit
            </a>
        </div>
    </div>

    <!-- 2. Fast Filter & Universal Search Bar -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: #FFFFFF; border: 1.5px solid rgba(78, 13, 27, 0.12) !important;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('principal.performance') }}" class="row align-items-center">
                <div class="col-12 col-md-5 mb-2 mb-md-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-transparent border-right-0" style="border-radius: 8px 0 0 8px;"><i class="icon-search4 text-muted"></i></span>
                        </div>
                        <input type="text" name="search" class="form-control border-left-0" placeholder="Search scholar by name, admission no (e.g. ADM/2026/042)..." value="{{ $search }}" style="border-radius: 0 8px 8px 0;">
                    </div>
                </div>

                <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <select name="class_id" class="form-control" onchange="this.form.submit()" style="border-radius: 8px;">
                        <option value="">-- All Classes & Cohorts --</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ $selected_class == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2 mb-2 mb-md-0">
                    <button type="submit" class="btn btn-block text-white font-weight-semibold" style="background: #4E0D1B; border-radius: 8px;">
                        Filter
                    </button>
                </div>

                <div class="col-12 col-md-2 text-md-right mt-2 mt-md-0">
                    @if($search || $selected_class)
                        <a href="{{ route('principal.performance') }}" class="btn btn-sm btn-link text-muted p-0 font-weight-semibold">
                            <i class="icon-reset mr-1"></i> Reset Search
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- 3. AUTOMATIC OUTLIER INTELLIGENCE RADAR (Top Stars vs At-Risk Scholars) -->
    <div class="row mb-4">
        <!-- A. Top Stars / Dean's Honor Radar -->
        <div class="col-12 col-lg-6 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #FFFFFF; border-top: 4px solid #D5AF62 !important;">
                <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(213, 175, 98, 0.15); color: #B68D40;">
                            <i class="icon-medal font-size-base"></i>
                        </div>
                        <div>
                            <h6 class="font-weight-bold mb-0" style="color: #10223D;">Top Stars & Academic Prodigies (GPA &ge; 85%)</h6>
                            <span class="text-muted font-size-xs">Automatic distinction radar for Dean's Honors and scholarships.</span>
                        </div>
                    </div>
                    <span class="badge badge-warning font-weight-bold px-2 py-1" style="background: #D5AF62; color: #10223D; border-radius: 6px;">{{ count($top_stars) }} Identified</span>
                </div>

                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse(array_slice($top_stars, 0, 5) as $star)
                            <div class="list-group-item d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold" style="width: 38px; height: 38px; background: #FAF6F0; color: #4E0D1B; border: 1.5px solid #D5AF62;">
                                            {{ substr($star['user']->name ?? 'S', 0, 1) }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark">{{ $star['user']->name ?? 'Scholar' }}</div>
                                        <div class="text-muted font-size-xs">{{ $star['class_name'] }} &bull; {{ $star['adm_no'] }}</div>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <div class="font-weight-bold text-success font-size-base">{{ $star['gpa'] }}% GPA</div>
                                    @if($star['has_honor'])
                                        <span class="badge badge-success font-weight-semibold font-size-xs" style="border-radius: 4px;">
                                            <i class="icon-checkmark-circle mr-1"></i> {{ $star['honor_title'] ?: "Principal's Honor" }}
                                        </span>
                                    @else
                                        <button type="button" class="btn btn-xs btn-outline-warning font-weight-bold px-2 py-1" data-toggle="modal" data-target="#awardHonorModal{{ $star['record']->id }}" style="border-radius: 6px; font-size: 11px;">
                                            <i class="icon-medal mr-1"></i> Award Distinction
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-muted font-size-sm">No students currently meeting the &ge; 85% threshold.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- B. At-Risk Warning Radar -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px; background: #FFFFFF; border-top: 4px solid #EF4444 !important;">
                <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(239, 68, 68, 0.1); color: #EF4444;">
                            <i class="icon-warning22 font-size-base"></i>
                        </div>
                        <div>
                            <h6 class="font-weight-bold mb-0 text-danger">At-Risk Early Warning Radar (GPA &lt; 50%)</h6>
                            <span class="text-muted font-size-xs">Automatic early-alert for students requiring academic remediation.</span>
                        </div>
                    </div>
                    <span class="badge badge-danger font-weight-bold px-2 py-1" style="border-radius: 6px;">{{ count($at_risk) }} Flagged</span>
                </div>

                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse(array_slice($at_risk, 0, 5) as $risk)
                            <div class="list-group-item d-flex align-items-center justify-content-between p-3">
                                <div class="d-flex align-items-center">
                                    <div class="mr-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold" style="width: 38px; height: 38px; background: #FEF2F2; color: #EF4444; border: 1.5px solid #FCA5A5;">
                                            <i class="icon-warning"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark">{{ $risk['user']->name ?? 'Scholar' }}</div>
                                        <div class="text-muted font-size-xs">{{ $risk['class_name'] }} &bull; {{ $risk['adm_no'] }}</div>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <div class="font-weight-bold text-danger font-size-base">{{ $risk['gpa'] }}% GPA</div>
                                    <form method="POST" action="{{ route('principal.performance.intervention') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $risk['record']->id }}">
                                        <button type="submit" class="btn btn-xs btn-outline-danger font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11px;" title="Trigger Academic Intervention">
                                            <i class="icon-bell2 mr-1"></i> Trigger Remedial Alert
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-muted font-size-sm">No students currently flagged in the at-risk danger zone.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Universal Scholar Dossier Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #FFFFFF;">
        <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
            <div class="d-flex align-items-center">
                <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-users4 font-size-base"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold mb-0" style="color: #10223D;">Indexed Scholars Registry & Academic Profiles</h6>
                    <span class="text-muted font-size-xs">Full student academic trajectory, attendance rate, and conduct log.</span>
                </div>
            </div>
            <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">{{ count($dossiers) }} Scholars Listed</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                        <tr>
                            <th>Scholar Profile</th>
                            <th>Class & Section</th>
                            <th>Admission ID</th>
                            <th>Cumulative GPA</th>
                            <th>Attendance Rate</th>
                            <th>Conduct Infractions</th>
                            <th class="text-right pr-4">Principal Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dossiers as $d)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="mr-2">
                                            <img src="{{ ($d['user']?->photo) ?: Qs::getDefaultUserImage() }}" width="36" height="36" class="rounded-circle border" style="object-fit: cover;" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ $d['user']?->name ?? 'Student' }}</div>
                                            <div class="text-muted font-size-xs">{{ $d['user']?->email ?? 'No email' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-light border text-dark font-weight-semibold" style="border-radius: 6px;">
                                        {{ $d['class_name'] }} - Sec {{ $d['section_name'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-family-monospace font-size-xs font-weight-bold text-muted">{{ $d['adm_no'] }}</span>
                                </td>
                                <td>
                                    @if($d['gpa'] >= 80)
                                        <span class="text-success font-weight-bold font-size-base">{{ $d['gpa'] }}%</span>
                                    @elseif($d['gpa'] >= 60)
                                        <span class="text-dark font-weight-semibold">{{ $d['gpa'] }}%</span>
                                    @else
                                        <span class="text-danger font-weight-bold">{{ $d['gpa'] }}%</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted font-size-xs font-weight-semibold">{{ $d['attendance_pct'] }}% on-record</span>
                                </td>
                                <td>
                                    @if($d['infraction_count'] > 0)
                                        <span class="badge badge-danger font-weight-bold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-warning mr-1"></i> {{ $d['infraction_count'] }} Offense(s)
                                        </span>
                                    @else
                                        <span class="badge badge-light border text-success font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-shield-check mr-1"></i> Clean Record
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right pr-4">
                                    @if($d['is_top_star'] && !$d['has_honor'])
                                        <button type="button" class="btn btn-xs btn-outline-warning font-weight-semibold" data-toggle="modal" data-target="#awardHonorModal{{ $d['record']->id }}" style="border-radius: 6px;">
                                            <i class="icon-medal mr-1"></i> Award Distinction
                                        </button>
                                    @elseif($d['is_at_risk'])
                                        <form method="POST" action="{{ route('principal.performance.intervention') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $d['record']->id }}">
                                            <button type="submit" class="btn btn-xs btn-outline-danger font-weight-semibold" style="border-radius: 6px;">
                                                <i class="icon-bell2 mr-1"></i> Intervene
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted font-size-xs font-italic">Standard Standing</span>
                                    @endif
                                </td>
                            </tr>

                            <!-- Award Honor Modal for this student -->
                            <div class="modal fade" id="awardHonorModal{{ $d['record']->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                        <div class="modal-header text-dark" style="background: #FAF7F2; border-bottom: 1px solid #D5AF62; border-top-left-radius: 14px; border-top-right-radius: 14px;">
                                            <h5 class="modal-title font-weight-bold text-dark"><i class="icon-medal mr-2"></i> Confer Principal's Distinction</h5>
                                            <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
                                        </div>
                                        <form method="POST" action="{{ route('principal.academics.award_honor') }}">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $d['user']?->id }}">
                                            <div class="modal-body p-4 text-left">
                                                <div class="mb-3">
                                                    <span class="font-weight-bold text-dark">{{ $d['user']?->name ?? 'Student' }}</span>
                                                    <div class="text-muted font-size-xs">{{ $d['class_name'] }} &bull; {{ $d['adm_no'] }}</div>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="font-weight-semibold text-dark font-size-sm">Honors Award Title</label>
                                                    <input type="text" name="title" class="form-control" value="Principal's Golden Distinction: Dean's Honor Roll" required style="border-radius: 8px;">
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="font-weight-semibold text-dark font-size-sm">Category</label>
                                                    <select name="category" class="form-control" required style="border-radius: 8px;">
                                                        <option value="academic" selected>Academic Distinction</option>
                                                        <option value="stem">STEM Innovation</option>
                                                        <option value="leadership">Institutional Leadership</option>
                                                        <option value="arts">Arts & Humanities</option>
                                                        <option value="sports">Athletic Distinction</option>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-0">
                                                    <label class="font-weight-semibold text-dark font-size-sm">Official Citation / Quote</label>
                                                    <textarea name="citation" class="form-control" rows="3" required style="border-radius: 8px;">In recognition of outstanding academic distinction, intellectual curiosity, and maintaining a GPA in excess of 3.85.</textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                                                <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-warning text-dark font-weight-bold" style="background: #D5AF62; border: none; border-radius: 8px;">
                                                    <i class="icon-checkmark mr-1"></i> Confer Golden Seal
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    No scholars found matching the search criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @foreach($dossiers as $d)
                @if($d['is_top_star'] && !$d['has_honor'])
                    <!-- Award Honor Modal for {{ $d['user']?->name ?? 'Student' }} -->
                    <div class="modal fade" id="awardHonorModal{{ $d['record']->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" role="document">
                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                <div class="modal-header text-dark" style="background: #F4EAD5; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                                    <h5 class="modal-title font-weight-bold text-dark"><i class="icon-medal mr-2"></i> Confer Principal's Distinction</h5>
                                    <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
                                </div>
                                <form method="POST" action="{{ route('principal.academics.award_honor') }}">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $d['user']?->id }}">
                                    <div class="modal-body p-4 text-left">
                                        <div class="mb-3">
                                            <span class="font-weight-bold text-dark">{{ $d['user']?->name ?? 'Student' }}</span>
                                            <div class="text-muted font-size-xs">{{ $d['class_name'] }} &bull; {{ $d['adm_no'] }}</div>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="font-weight-semibold text-dark font-size-sm">Honors Award Title</label>
                                            <input type="text" name="title" class="form-control" value="Principal's Golden Distinction: Dean's Honor Roll" required style="border-radius: 8px;">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="font-weight-semibold text-dark font-size-sm">Category</label>
                                            <select name="category" class="form-control" required style="border-radius: 8px;">
                                                <option value="academic" selected>Academic Distinction</option>
                                                <option value="stem">STEM Innovation</option>
                                                <option value="leadership">Institutional Leadership</option>
                                                <option value="arts">Arts & Humanities</option>
                                                <option value="sports">Athletic Distinction</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label class="font-weight-semibold text-dark font-size-sm">Official Citation / Quote</label>
                                            <textarea name="citation" class="form-control" rows="3" required style="border-radius: 8px;">In recognition of outstanding academic distinction, intellectual curiosity, and maintaining top academic standing.</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                                        <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-warning text-dark font-weight-bold" style="background: #D5AF62; border: none; border-radius: 8px;">
                                            <i class="icon-checkmark mr-1"></i> Confer Distinction
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

</div>
@endsection
