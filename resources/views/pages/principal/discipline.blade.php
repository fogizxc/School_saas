@extends('layouts.master')
@section('page_title', 'Head of School — Student Discipline & Sanction Fines')

@section('content')
<div class="container-fluid p-0">

    <!-- 1. Executive Desk Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-pill text-uppercase mr-2 font-weight-bold" style="background: rgba(239, 68, 68, 0.1); color: #EF4444; font-size: 11px; padding: 6px 12px; letter-spacing: 0.5px;">
                    <i class="icon-shield-notice mr-1"></i> Campus Code of Conduct
                </span>
                <span class="text-muted font-size-sm"><i class="icon-calendar3 mr-1"></i> Academic Session {{ Qs::getSetting('current_session') }}</span>
            </div>
            <h1 class="h3 font-weight-bold mb-1" style="color: #10223D; letter-spacing: -0.5px;">Student Discipline & Sanction Fines Desk</h1>
            <p class="text-muted mb-0 font-size-sm">Log student behavioral offenses, issue disciplinary sanctions with fines, and automatically alert parents and the bursary ledger.</p>
        </div>

        <div class="mt-3 mt-md-0 d-flex align-items-center">
            <button type="button" class="btn text-white font-weight-semibold shadow-sm mr-2" data-toggle="modal" data-target="#newOffenseModal" style="background: #4E0D1B; border-radius: 8px;">
                <i class="icon-plus-circle2 mr-1"></i> Log Disciplinary Offense
            </button>
            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-semibold shadow-sm" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Cockpit
            </a>
        </div>
    </div>

    <!-- 2. Disciplinary & Fine Metrics -->
    <div class="row mb-4">
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #EF4444 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Total Infractions</div>
                            <h3 class="font-weight-bold mb-0 text-dark mt-1">{{ $total_infractions }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(239, 68, 68, 0.1); color: #EF4444;">
                            <i class="icon-warning font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #F59E0B !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Pending Fine Balance</div>
                            <h3 class="font-weight-bold mb-0 text-warning mt-1">${{ number_format($pending_fines_amount, 2) }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                            <i class="icon-credit-card font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #10B981 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Fines Cleared by Bursar</div>
                            <h3 class="font-weight-bold mb-0 text-success mt-1">${{ number_format($collected_fines_amount, 2) }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                            <i class="icon-checkmark4 font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #3B82F6 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Pending Parent Notices</div>
                            <h3 class="font-weight-bold mb-0 text-primary mt-1">{{ $pending_fines_count }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(59, 130, 246, 0.1); color: #3B82F6;">
                            <i class="icon-bubbles4 font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Disciplinary Records Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #FFFFFF;">
        <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
            <div class="d-flex align-items-center">
                <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-law font-size-base"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold mb-0" style="color: #10223D;">Official Disciplinary Sanctions Registry</h6>
                    <span class="text-muted font-size-xs">Fines logged here appear immediately in the parent portal and the accountant's clearance queue.</span>
                </div>
            </div>
            <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">{{ $records->total() }} Records Logged</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                        <tr>
                            <th>Student Scholar</th>
                            <th>Offense & Category</th>
                            <th>Severity</th>
                            <th>Action Taken</th>
                            <th>Fine Amount</th>
                            <th>Status & Date</th>
                            <th class="text-right pr-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $rec->student->user->name ?? 'Student' }}</div>
                                    <div class="text-muted font-size-xs">{{ $rec->student->my_class->name ?? 'Class' }} &bull; {{ $rec->student->adm_no ?? '#ADM' }}</div>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark font-size-sm">{{ $rec->offense_title }}</div>
                                    <div class="text-muted font-size-xs text-truncate" style="max-width: 280px;">{{ $rec->description }}</div>
                                </td>
                                <td>
                                    @if($rec->severity === 'critical')
                                        <span class="badge badge-danger font-weight-bold px-2 py-1" style="border-radius: 6px;">Critical</span>
                                    @elseif($rec->severity === 'high')
                                        <span class="badge badge-warning font-weight-bold px-2 py-1" style="border-radius: 6px;">High</span>
                                    @elseif($rec->severity === 'medium')
                                        <span class="badge badge-info font-weight-bold px-2 py-1" style="border-radius: 6px;">Medium</span>
                                    @else
                                        <span class="badge badge-light border font-weight-semibold px-2 py-1" style="border-radius: 6px;">Low</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-dark text-uppercase font-size-xs px-2 py-1" style="border-radius: 6px;">
                                        {{ str_replace('_', ' ', $rec->action_taken) }}
                                    </span>
                                </td>
                                <td>
                                    @if($rec->fine_amount > 0)
                                        <div class="font-weight-bold text-danger">${{ number_format($rec->fine_amount, 2) }}</div>
                                        @if($rec->fine_status === 'paid')
                                            <span class="badge badge-success font-weight-semibold font-size-xs" style="border-radius: 4px;">Paid to Bursar</span>
                                        @elseif($rec->fine_status === 'waived')
                                            <span class="badge badge-secondary font-weight-semibold font-size-xs" style="border-radius: 4px;">Waived</span>
                                        @else
                                            <span class="badge badge-warning font-weight-semibold font-size-xs" style="border-radius: 4px;">Pending Collection</span>
                                        @endif
                                    @else
                                        <span class="text-muted font-size-xs">No Monetary Fine</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-size-xs text-dark font-weight-semibold">{{ date('M d, Y', strtotime($rec->incident_date)) }}</div>
                                    <div class="text-muted font-size-xs"><i class="icon-bell2 text-success mr-1"></i> Parent Notified</div>
                                </td>
                                <td class="text-right pr-4">
                                    @if($rec->fine_status === 'pending')
                                        <form method="POST" action="{{ route('principal.discipline.waive', $rec->id) }}" class="d-inline" onsubmit="return confirm('Waive this fine for scholar?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary font-weight-semibold" style="border-radius: 6px;" title="Waive Disciplinary Fine">
                                                Waive Fine
                                            </button>
                                        </form>
                                    @elseif($rec->fine_status === 'paid')
                                        <span class="text-success font-weight-bold font-size-xs"><i class="icon-checkmark4 mr-1"></i> Settled</span>
                                    @else
                                        <span class="text-muted font-size-xs">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    No disciplinary sanctions currently active on campus.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($records->hasPages())
                <div class="p-3 border-top">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    </div>

</div>

<!-- Modal: Log New Student Offense & Sanction Fine -->
<div class="modal fade" id="newOffenseModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header text-white" style="background: #4E0D1B; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                <h5 class="modal-title font-weight-bold"><i class="icon-shield-notice mr-2"></i> Log Student Disciplinary Offense</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <form method="POST" action="{{ route('principal.discipline.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold text-dark font-size-sm">Select Student Scholar <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-control" required style="border-radius: 8px;">
                            <option value="">-- Choose Student --</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->user->name ?? 'Scholar' }} ({{ $st->my_class->name ?? 'Class' }} - {{ $st->adm_no }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold text-dark font-size-sm">Offense Title <span class="text-danger">*</span></label>
                        <input type="text" name="offense_title" class="form-control" placeholder="e.g. Science Laboratory Apparatus Damage" required style="border-radius: 8px;">
                    </div>

                    <div class="row">
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Category <span class="text-danger">*</span></label>
                            <select name="offense_category" class="form-control" required style="border-radius: 8px;">
                                <option value="property_damage">Property Damage</option>
                                <option value="academic_dishonesty">Academic Dishonesty</option>
                                <option value="bullying">Bullying / Harassment</option>
                                <option value="uniform_conduct">Uniform / Punctuality</option>
                                <option value="misconduct">General Misconduct</option>
                            </select>
                        </div>
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Severity <span class="text-danger">*</span></label>
                            <select name="severity" class="form-control" required style="border-radius: 8px;">
                                <option value="low">Low (First Warning)</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical (Expulsion Review)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Action Taken <span class="text-danger">*</span></label>
                            <select name="action_taken" class="form-control" required style="border-radius: 8px;">
                                <option value="warning">Official Warning</option>
                                <option value="fine" selected>Monetary Fine</option>
                                <option value="conduct_strike">Conduct Strike</option>
                                <option value="detention">After-School Detention</option>
                                <option value="suspension">Temporary Suspension</option>
                            </select>
                        </div>
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Fine Amount ($)</label>
                            <input type="number" step="0.01" name="fine_amount" class="form-control" placeholder="0.00" value="25.00" style="border-radius: 8px;">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold text-dark font-size-sm">Incident Date <span class="text-danger">*</span></label>
                        <input type="date" name="incident_date" class="form-control" value="{{ date('Y-m-d') }}" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-semibold text-dark font-size-sm">Detailed Description & Evidence <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Provide factual context of the incident..." required style="border-radius: 8px;"></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-semibold" style="background: #4E0D1B; border-radius: 8px;">
                        <i class="icon-checkmark mr-1"></i> Register & Notify Parent
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
