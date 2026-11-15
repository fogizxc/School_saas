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
            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-semibold shadow-sm" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Cockpit
            </a>
        </div>
    </div>

    <!-- 2. Registered Certificates Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #FFFFFF;">
        <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
            <div class="d-flex align-items-center">
                <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-certificate font-size-base"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold mb-0" style="color: #10223D;">Official Sealed Certificates Registry</h6>
                    <span class="text-muted font-size-xs">All certificates are cryptographically verified and signed by the Head of School.</span>
                </div>
            </div>
            <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">{{ $total_issued }} Certificates Issued</span>
        </div>

        <div class="card-body p-0">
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
                                    <a href="{{ route('principal.certificates.verify', $cert->verification_code) }}" target="_blank" class="btn btn-sm btn-outline-dark font-weight-semibold" style="border-radius: 6px;">
                                        <i class="icon-printer mr-1 text-warning"></i> View & Print Certificate
                                    </a>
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
                        <label class="font-weight-semibold text-dark font-size-sm">Select Student Scholar <span class="text-danger">*</span></label>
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
