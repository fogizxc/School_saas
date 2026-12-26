@extends('layouts.master')
@section('page_title', 'Head of School — Student Transfer & Character Certificates')

@section('content')
<div class="container-fluid p-0">

    <!-- 1. Executive Desk Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-pill text-uppercase mr-2 font-weight-bold" style="background: rgba(16, 185, 129, 0.1); color: #10B981; font-size: 11px; padding: 6px 12px; letter-spacing: 0.5px;">
                    <i class="icon-file-check mr-1"></i> Executive Certification
                </span>
                <span class="text-muted font-size-sm"><i class="icon-calendar3 mr-1"></i> Institutional Records</span>
            </div>
            <h1 class="h3 font-weight-bold mb-1" style="color: #10223D; letter-spacing: -0.5px;">Transfer Certificates & Official Character Sign-Off</h1>
            <p class="text-muted mb-0 font-size-sm">Authorize official School Leaving Certificates (SLC/TC), conduct ratings, and generate tamper-proof digital verification codes.</p>
        </div>

        <div class="mt-3 mt-md-0 d-flex align-items-center">
            <button type="button" class="btn text-white font-weight-semibold shadow-sm mr-2" data-toggle="modal" data-target="#newCertModal" style="background: #4E0D1B; border-radius: 8px;">
                <i class="icon-plus-circle2 mr-1"></i> Issue Official Certificate
            </button>
            <a href="{{ route('students.transferred') }}" class="btn btn-outline-danger btn-sm font-weight-semibold shadow-sm mr-2" style="border-radius: 8px;">
                <i class="icon-user-cancel mr-1"></i> Former Students
            </a>
            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-semibold shadow-sm" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- 2. Dual Register: Certificates Registry vs Departed Students Desk -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #FFFFFF; overflow: hidden;">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between">
            <ul class="nav nav-tabs nav-tabs-bottom mb-0 font-weight-bold" style="border-bottom: none;">
                <li class="nav-item">
                    <a href="#tab-certificates" class="nav-link active py-2" data-toggle="tab" style="font-size: 13px;">
                        <i class="icon-certificate mr-1 text-warning"></i> Issued Certificates Registry ({{ $total_issued }})
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#tab-departed" class="nav-link py-2" data-toggle="tab" style="font-size: 13px;">
                        <i class="icon-user-cancel mr-1 text-danger"></i> Transferred &amp; Former Students ({{ isset($departed_students) ? $departed_students->count() : 0 }})
                    </a>
                </li>
            </ul>
            <div class="text-muted font-size-xs mt-2 mt-md-0">
                <i class="icon-shield-check mr-1 text-success"></i> Signed by Head of School
            </div>
        </div>

        <div class="card-body p-0">
            <div class="tab-content">
                <!-- TAB 1: Official Certificates Table -->
                <div class="tab-pane fade show active" id="tab-certificates">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                                <tr>
                                    <th>Certificate No</th>
                                    <th>Scholar Name</th>
                                    <th>Certificate Type</th>
                                    <th>Conduct Rating</th>
                                    <th>Clearance Status</th>
                                    <th>Date Issued</th>
                                    <th>Verification Code</th>
                                    <th class="text-right pr-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($certificates as $cert)
                                    <tr>
                                        <td>
                                            <span class="font-family-monospace font-weight-bold text-dark">{{ $cert->certificate_no }}</span>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark">{{ $cert->student->user->name ?? 'Scholar' }}</div>
                                            <div class="text-muted font-size-xs">{{ $cert->student->my_class->name ?? 'Class' }} &bull; {{ $cert->student->adm_no ?? '#ADM' }}</div>
                                        </td>
                                        <td>
                                            <span class="badge badge-dark text-uppercase font-size-xs px-2 py-1" style="border-radius: 6px;">
                                                {{ str_replace('_', ' ', $cert->certificate_type) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($cert->conduct_rating === 'exemplary')
                                                <span class="badge badge-success font-weight-semibold font-size-xs px-2 py-1" style="border-radius: 6px;">
                                                    <i class="icon-star-full2 mr-1"></i> Exemplary
                                                </span>
                                            @else
                                                <span class="badge badge-info font-weight-semibold font-size-xs px-2 py-1" style="border-radius: 6px;">
                                                    {{ ucfirst($cert->conduct_rating) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-size-xs text-success font-weight-semibold"><i class="icon-checkmark mr-1"></i> Fees Cleared</div>
                                            <div class="font-size-xs text-success font-weight-semibold"><i class="icon-checkmark mr-1"></i> Library Cleared</div>
                                        </td>
                                        <td>
                                            <span class="font-size-xs font-weight-semibold text-muted">{{ date('M d, Y', strtotime($cert->issued_date)) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border font-family-monospace font-weight-bold text-primary px-2 py-1" style="border-radius: 6px;">
                                                {{ $cert->verification_code }}
                                            </span>
                                        </td>
                                        <td class="text-right pr-4">
                                            <div class="d-inline-flex align-items-center">
                                                <a href="{{ route('principal.certificates.verify', $cert->verification_code) }}" target="_blank" class="btn btn-sm btn-outline-dark font-weight-semibold" style="border-radius: 6px;">
                                                    <i class="icon-printer mr-1 text-warning"></i> View &amp; Print
                                                </a>
                                                @if($cert->certificate_type === 'transfer_certificate' && $cert->student && $cert->student->student_status === 'transferred')
                                                    <button type="button" onclick="if(confirm('Re-admit {{ addslashes($cert->student->user->name ?? 'Scholar') }} back to active class roster?')) { $('form#reinstate-tc-{{ $cert->id }}').submit(); }" class="btn btn-sm btn-outline-success font-weight-semibold ml-1 shadow-sm" style="border-radius: 6px;" title="Re-admit / Restore to Active Class">
                                                        <i class="icon-user-check mr-1"></i> Re-admit
                                                    </button>
                                                    <form method="post" id="reinstate-tc-{{ $cert->id }}" action="{{ route('st.reinstate', Qs::hash($cert->student_id)) }}" class="hidden">@csrf @method('put')</form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            No transfer or character certificates issued yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($certificates->hasPages())
                        <div class="p-3 border-top">
                            {{ $certificates->links() }}
                        </div>
                    @endif
                </div>

                <!-- TAB 2: Departed & Removed Students Table -->
                <div class="tab-pane fade" id="tab-departed">
                    <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                        <div>
                            <span class="font-weight-bold text-dark font-size-sm">Transferred &amp; Former Students Register</span>
                            <div class="text-muted font-size-xs">These scholars are excluded from active class rosters and fee dunning. The Principal can restore them with one click.</div>
                        </div>
                        <a href="{{ route('students.transferred') }}" class="btn btn-xs btn-outline-dark font-weight-semibold">
                            <i class="icon-new-tab mr-1"></i> Full Screen Transferred Roster
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                                <tr>
                                    <th>#</th>
                                    <th>Photo</th>
                                    <th>Scholar Name</th>
                                    <th>Admission No</th>
                                    <th>Last Class &amp; Section</th>
                                    <th>Status / Reason</th>
                                    <th>Transfer Certificate</th>
                                    <th class="text-right pr-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(isset($departed_students) && $departed_students->count() > 0)
                                    @foreach($departed_students as $ds)
                                        @php
                                            $dsTc = $ds->transferCertificates ? $ds->transferCertificates->where('certificate_type', 'transfer_certificate')->first() : null;
                                        @endphp
                                        <tr>
                                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                            <td>
                                                <img class="rounded-circle shadow-sm" style="height: 36px; width: 36px; object-fit: cover; border: 1px solid var(--lumora-grey);" src="{{ $ds->user->photo ?: asset('global_assets/images/user.png') }}" alt="photo">
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $ds->user->name }}</div>
                                                <div class="font-size-xs text-muted">{{ $ds->user->gender }}</div>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1 font-family-monospace">{{ $ds->adm_no }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info font-weight-semibold px-2 py-1">{{ ($ds->my_class ? $ds->my_class->name : '') . ' — ' . ($ds->section ? $ds->section->name : '') }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-danger text-uppercase font-size-xs px-2 py-1">
                                                    <i class="icon-exit mr-1"></i> {{ ucfirst($ds->student_status ?: 'transferred') }}
                                                </span>
                                                @if($dsTc && $dsTc->reason_for_leaving)
                                                    <div class="font-size-xs text-muted mt-1 text-truncate" style="max-width: 200px;" title="{{ $dsTc->reason_for_leaving }}">
                                                        {{ $dsTc->reason_for_leaving }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                @if($dsTc)
                                                    <a href="{{ route('principal.certificates.verify', $dsTc->verification_code) }}" target="_blank" class="badge badge-light border text-primary font-family-monospace font-weight-bold px-2 py-1">
                                                        <i class="icon-certificate mr-1"></i> {{ $dsTc->certificate_no }}
                                                    </a>
                                                @else
                                                    <span class="text-muted font-size-xs font-italic">Withdrawn / No TC</span>
                                                @endif
                                            </td>
                                            <td class="text-right pr-4">
                                                <div class="d-inline-flex align-items-center">
                                                    {{-- One-Click Re-admit Button --}}
                                                    <button type="button" onclick="if(confirm('Re-admit {{ addslashes($ds->user->name) }} back to active class roster?')) { $('form#reinstate-tab-{{ Qs::hash($ds->id) }}').submit(); }" class="btn btn-sm btn-success font-weight-semibold shadow-sm" style="border-radius: 6px;" title="Re-admit / Add Back to Class">
                                                        <i class="icon-user-check mr-1"></i> Re-admit to Class
                                                    </button>
                                                    <form method="post" id="reinstate-tab-{{ Qs::hash($ds->id) }}" action="{{ route('st.reinstate', Qs::hash($ds->id)) }}" class="hidden">@csrf @method('put')</form>

                                                    <a href="{{ route('students.show', Qs::hash($ds->id)) }}" class="btn btn-sm btn-outline-dark ml-1" style="border-radius: 6px;" title="View Academic Profile">
                                                        <i class="icon-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            No departed or removed students in this institution. All enrolled students are currently active.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Modal: Issue New Official Certificate -->
<div class="modal fade" id="newCertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header text-white" style="background: #4E0D1B; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                <h5 class="modal-title font-weight-bold"><i class="icon-certificate mr-2"></i> Issue Official Certificate</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>

            <form method="POST" action="{{ route('principal.certificates.generate') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-semibold text-dark font-size-sm">Select Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-control" required style="border-radius: 8px;">
                            <option value="">-- Choose Student --</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->user->name ?? 'Scholar' }} ({{ $st->my_class->name ?? 'Class' }} - {{ $st->adm_no }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Certificate Type <span class="text-danger">*</span></label>
                            <select name="certificate_type" class="form-control" required style="border-radius: 8px;">
                                <option value="transfer_certificate" selected>Transfer Certificate (TC)</option>
                                <option value="character_certificate">Character Certificate</option>
                                <option value="bonafide">Bonafide Student Certificate</option>
                            </select>
                        </div>
                        <div class="col-6 form-group mb-3">
                            <label class="font-weight-semibold text-dark font-size-sm">Conduct Rating <span class="text-danger">*</span></label>
                            <select name="conduct_rating" class="form-control" required style="border-radius: 8px;">
                                <option value="exemplary" selected>Exemplary</option>
                                <option value="good">Good</option>
                                <option value="satisfactory">Satisfactory</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-semibold text-dark font-size-sm">Reason for Leaving / Context <span class="text-danger">*</span></label>
                        <input type="text" name="reason_for_leaving" class="form-control" placeholder="e.g. Relocation to international high school" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-semibold text-dark font-size-sm">Principal's Official Remarks / Recommendation</label>
                        <textarea name="principal_remarks" class="form-control" rows="3" placeholder="Recommended with distinction for character and academic rigor..." style="border-radius: 8px;">Recommended with distinction for character and academic rigor.</textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-semibold" style="background: #4E0D1B; border-radius: 8px;">
                        <i class="icon-checkmark mr-1"></i> Sign & Issue Certificate
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
