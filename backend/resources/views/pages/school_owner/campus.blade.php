@extends('layouts.master')
@section('page_title', 'Campus Profile & Facilities — School Owner')

@section('content')
<div class="owner-portal-wrapper">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Owner Dashboard
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #181613;">Campus Profile</span>
            </div>
            <h1 class="font-weight-bold text-dark mb-1" style="font-size: 22px; font-weight: 700; color: #0F172A; letter-spacing: -0.02em;">
                Campus Facilities &amp; Institutional Profile
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="color: #64748B;">
                Physical infrastructure, laboratory inventories, statutory accreditations, and capital development milestones.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" onclick="window.print()" style="border-radius: 8px; font-size: 13px; background: #FFFFFF; border-color: #E2E8F0;">
                <i class="icon-printer mr-1 text-muted"></i> Print Campus Dossier
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm" style="border-radius: 8px; font-size: 13px; background: #FFFFFF; border-color: #E2E8F0;">
                <i class="icon-arrow-left52 mr-1 text-muted"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Campus Highlights --}}
    <div class="row mb-4" style="gap: 14px 0;">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card border shadow-sm h-100 p-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: #F1F5F9 !important;">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <div class="rounded d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                            <i class="icon-office font-size-sm"></i>
                        </div>
                        <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                            Campus Identity &amp; Accreditation
                        </h5>
                    </div>
                    <span class="badge border font-size-xs text-muted" style="background: #F8FAFC; border-color: #E2E8F0;">ISO-9001 Certified</span>
                </div>

                <div class="d-flex align-items-center mb-3 pb-3 border-bottom" style="gap: 16px; border-color: #F1F5F9 !important;">
                    <div class="p-1 bg-white rounded border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; border-color: #E2E8F0;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" style="width: 40px; height: 40px; object-fit: contain;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div>
                        <h4 class="font-weight-bold text-dark mb-0" style="font-size: 16px; color: #0F172A;">{{ $school->name ?? 'Institutional Academy' }}</h4>
                        <div class="font-size-xs text-muted mt-0.5">Motto: <em>"{{ $school->motto ?: 'Set campus motto in School Settings' }}"</em></div>
                        <div class="font-size-xs text-muted font-weight-medium mt-1">
                            Affiliation: {{ $school->affiliation_code ?: 'Not specified yet' }}
                        </div>
                    </div>
                </div>

                <div class="font-size-sm text-dark" style="line-height: 1.8; color: #334155;">
                    <div><span class="text-muted font-weight-medium">Campus Location:</span> {{ $school->address ?: 'Not configured — update in School Settings' }}</div>
                    <div><span class="text-muted font-weight-medium">City / State:</span> {{ $school->city ?: '—' }}, {{ $school->state ?: '—' }} &bull; {{ $school->postal_code ?: '—' }}</div>
                    <div><span class="text-muted font-weight-medium">Official Contact:</span> {{ $school->phone ?: 'Not configured' }} &bull; {{ $school->email ?: 'Not configured' }}</div>
                    <div><span class="text-muted font-weight-medium">Academic Session:</span> {{ Qs::getCurrentSession() ?: '2026-2027' }}</div>
                    <div><span class="text-muted font-weight-medium">Campus Plan Capacity:</span> {{ $enrolledStudents ?? 0 }} Enrolled / {{ $totalCapacity ?? 100 }} Plan Seats ({{ $occupancyRate ?? 0 }}% Utilization)</div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border shadow-sm h-100 p-4" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: #F1F5F9 !important;">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <div class="rounded d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                            <i class="icon-cube4 font-size-sm"></i>
                        </div>
                        <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                            Live Institutional Structure &amp; Readiness
                        </h5>
                    </div>
                    <span class="badge border font-size-xs text-muted" style="background: #F8FAFC; border-color: #E2E8F0;">Live Registry</span>
                </div>

                <div class="row" style="gap: 12px 0;">
                    <div class="col-6 mb-2">
                        <div class="p-3 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important; border-radius: 8px;">
                            <div class="font-size-xs text-muted font-weight-medium">Classes Configured</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1" style="font-size: 18px; color: #0F172A;">{{ $classesCount ?? 0 }} Classes</div>
                            <div class="font-size-xs text-muted">{{ $sectionsCount ?? 0 }} active section(s)</div>
                        </div>
                    </div>

                    <div class="col-6 mb-2">
                        <div class="p-3 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important; border-radius: 8px;">
                            <div class="font-size-xs text-muted font-weight-medium">Subjects Mapped</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1" style="font-size: 18px; color: #0F172A;">{{ $subjectsCount ?? 0 }} Subjects</div>
                            <div class="font-size-xs text-muted">Across curriculum</div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="p-3 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important; border-radius: 8px;">
                            <div class="font-size-xs text-muted font-weight-medium">Faculty &amp; Staff</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1" style="font-size: 18px; color: #0F172A;">{{ $staffCount ?? 0 }} Staff</div>
                            <div class="font-size-xs text-muted">Provisioned accounts</div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="p-3 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important; border-radius: 8px;">
                            <div class="font-size-xs text-muted font-weight-medium">License Seat Limit</div>
                            <div class="font-weight-bold text-dark font-size-lg mt-1" style="font-size: 18px; color: #0F172A;">{{ number_format($totalCapacity ?? 100) }} Seats</div>
                            <div class="font-size-xs text-muted">{{ ucfirst($school->subscription_plan ?: 'Starter') }} Plan</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Capital Projects Expansion Tracker (₹ Currency Standardized) --}}
    <div class="card border shadow-sm mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap" style="border-color: #E2E8F0 !important; background: #F8FAFC; gap: 8px;">
            <div class="d-flex align-items-center">
                <i class="icon-hammer mr-2 text-muted" style="font-size: 16px;"></i>
                <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                    Campus Capital Investment &amp; Facilities Expansion
                </h5>
            </div>
            <button type="button" class="btn btn-sm btn-dark font-weight-semibold" data-toggle="modal" data-target="#addCapitalProjectModal" style="border-radius: 6px; font-size: 12px;">
                <i class="icon-plus3 mr-1"></i> Add Project
            </button>
        </div>
        <div class="p-4">
            @if(isset($capitalProjects) && count($capitalProjects) > 0)
                <div class="row" style="gap: 14px 0;">
                    @foreach($capitalProjects as $proj)
                        <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                            <div class="p-3.5 rounded border h-100" style="background: #FFFFFF; border-color: #E2E8F0 !important; border-radius: 8px;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <h6 class="font-weight-bold text-dark mb-0 font-size-sm" style="color: #0F172A;">{{ $proj['name'] }}</h6>
                                    <span class="badge border font-size-xs" style="background: #F8FAFC; border-color: #E2E8F0; color: #475569;">{{ $proj['status'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between font-size-xs text-muted mb-2">
                                    <span>Budget: <strong class="text-dark">&#8377;{{ number_format($proj['budget']) }}</strong></span>
                                    <span>Disbursed: <strong class="text-dark">&#8377;{{ number_format($proj['spent']) }}</strong></span>
                                </div>
                                <div class="progress mb-2" style="height: 6px; border-radius: 9999px; background: #F1F5F9;">
                                    <div class="progress-bar bg-success" style="width: {{ $proj['progress'] }}%; border-radius: 9999px;"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center font-size-xs">
                                    <span class="text-muted"><i class="icon-user-tie mr-1"></i> Lead: {{ $proj['lead'] }}</span>
                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                        <span class="font-weight-bold text-dark">{{ $proj['progress'] }}% Complete</span>
                                        @if(!empty($proj['id']))
                                            <form method="POST" action="{{ route('owner.campus.projects.destroy', $proj['id']) }}" onsubmit="return confirm('Delete this project?');" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-link text-danger p-0" title="Remove"><i class="icon-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-3 text-muted font-size-xs">
                    No active campus expansion projects recorded yet. Click "Add Project" above to track infrastructure budgets.
                </div>
            @endif
        </div>
    </div>

    {{-- Modal: Add Capital Project --}}
    <div class="modal fade" id="addCapitalProjectModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-weight-bold font-size-base">Add Campus Capital Project</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST" action="{{ route('owner.campus.projects.store') }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark">Project Title *</label>
                            <input type="text" name="name" required placeholder="e.g. Science Block Roof & Solar Array" class="form-control form-control-sm">
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-size-xs font-weight-semibold text-dark">Status *</label>
                                <select name="status" required class="form-control form-control-sm">
                                    <option value="Planned">Planned</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="font-size-xs font-weight-semibold text-dark">Completion %</label>
                                <input type="number" name="progress" min="0" max="100" value="0" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-size-xs font-weight-semibold text-dark">Approved Budget (&#8377;) *</label>
                                <input type="number" name="budget" min="0" required placeholder="500000" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="font-size-xs font-weight-semibold text-dark">Disbursed / Spent (&#8377;)</label>
                                <input type="number" name="spent" min="0" value="0" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-size-xs font-weight-semibold text-dark">Project Lead *</label>
                            <input type="text" name="lead" required placeholder="e.g. Campus Estates Committee" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-sm btn-light border" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-dark font-weight-semibold">Save Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Safety & Institutional Compliance Audits --}}
    @if(isset($complianceAudits) && count($complianceAudits) > 0)
        <div class="card border shadow-sm mb-4 overflow-hidden" style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #E2E8F0 !important; background: #F8FAFC;">
                <div class="d-flex align-items-center">
                    <i class="icon-shield-check mr-2 text-success" style="font-size: 16px;"></i>
                    <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                        Institutional Configuration &amp; Verification Registry
                    </h5>
                </div>
                <span class="badge border font-size-xs text-muted" style="background: #FFFFFF; border-color: #E2E8F0;">Live Readout</span>
            </div>
            <div class="p-4">
                <div class="row" style="gap: 14px 0;">
                    @foreach($complianceAudits as $ca)
                        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
                            <div class="p-3.5 rounded border h-100" style="background: #FFFFFF; border-color: #E2E8F0 !important; border-radius: 8px;">
                                <div class="font-weight-bold text-dark font-size-sm mb-1" style="color: #0F172A;">{{ $ca['area'] }}</div>
                                <div class="font-size-xs text-dark font-weight-semibold mb-1">{{ $ca['score'] }}</div>
                                <div class="d-flex justify-content-between align-items-center font-size-xs text-muted pt-2 border-top" style="border-color: #F1F5F9 !important;">
                                    <span>{{ $ca['date'] }}</span>
                                    <span class="badge border font-size-xs" style="background: #F8FAFC; border-color: #E2E8F0; color: #475569;">{{ $ca['status'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
