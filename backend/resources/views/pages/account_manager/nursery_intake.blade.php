@extends('layouts.master')
@section('page_title', 'Campus Credential Desk — Nursery & Kindergarten Intake Portal')

@section('content')
<div class="content-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <div class="d-flex align-items-center">
                <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mr-2">Admissions & Intake Desk</span>
                <span class="badge badge-light text-muted font-size-xs">Session: {{ $session }}</span>
            </div>
            <h2 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
                Nursery & Kindergarten Admissions Intake Desk
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Provision new early childhood admissions into the freshly vacated Nursery cohort following annual system promotions.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" style="background: #10223D; color: #FFF; border-radius: 8px;" data-toggle="modal" data-target="#admitNurseryModal">
                <i class="icon-plus2 mr-1 text-warning"></i> Admit New Nursery Toddler
            </button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-4 col-12 mb-3">
            <div class="card p-3 text-center shadow-sm" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Target Cohort Class</div>
                <div class="mt-1 font-weight-bold text-dark" style="font-size: 24px;">{{ $nurseryClass ? $nurseryClass->name : 'Nursery' }}</div>
                <div class="font-size-xs text-success">Vacated via Auto-Promotions</div>
            </div>
        </div>
        <div class="col-md-4 col-12 mb-3">
            <div class="card p-3 text-center shadow-sm" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Current Enrolled Toddlers</div>
                <div class="mt-1 font-weight-bold text-info" style="font-size: 24px;">{{ count($enrolledStudents) }}</div>
                <div class="font-size-xs text-muted">Provisioned by Account Manager</div>
            </div>
        </div>
        <div class="col-md-4 col-12 mb-3">
            <div class="card p-3 text-center shadow-sm" style="border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="font-size-xs text-muted text-uppercase font-weight-bold">Available Sections</div>
                <div class="mt-1 font-weight-bold text-warning" style="font-size: 24px;">{{ $nurseryClass ? $nurseryClass->sections->count() : 0 }}</div>
                <div class="font-size-xs text-muted">Sections Ready for Distribution</div>
            </div>
        </div>
    </div>

    <!-- Roster of Enrolled Nursery Toddlers -->
    <div class="card p-3 shadow-sm" style="border-radius: 12px; border: 1px solid #E2E8F0;">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="font-weight-bold text-dark mb-0">Enrolled Nursery Cohort Roster</h5>
                <span class="text-muted font-size-xs">Incoming admissions for the current academic session</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr style="background: #F8FAFC;">
                        <th>#</th>
                        <th>Toddler Name</th>
                        <th>Admission No</th>
                        <th>Gender</th>
                        <th>Section</th>
                        <th>Immunization & Health</th>
                        <th>Parent / Pickup Authorized</th>
                        <th>Enrolled Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enrolledStudents as $sr)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <div class="font-weight-bold text-dark">{{ $sr->user ? $sr->user->name : 'N/A' }}</div>
                                <div class="font-size-xs text-muted">{{ $sr->user ? $sr->user->email : '' }}</div>
                            </td>
                            <td>
                                <span class="badge badge-navy font-weight-bold" style="background: #10223D; color: #D5AF62;">
                                    {{ $sr->adm_no }}
                                </span>
                            </td>
                            <td>{{ $sr->user ? $sr->user->gender : '-' }}</td>
                            <td>
                                <span class="badge badge-light font-weight-semibold">Section {{ $sr->section ? $sr->section->name : 'A' }}</span>
                            </td>
                            <td>
                                <div class="font-size-xs">
                                    <span class="badge badge-success font-size-xs mr-1"><i class="icon-shield-check mr-1"></i> Immunized</span>
                                    @if($sr->medical_alert)
                                        <span class="badge badge-danger font-size-xs">{{ $sr->medical_alert }}</span>
                                    @endif
                                </div>
                                <div class="font-size-xs text-muted mt-1">
                                    Diet: <strong>{{ $sr->dietary_restrictions ?: 'Standard' }}</strong>
                                </div>
                            </td>
                            <td>
                                <div class="font-size-sm font-weight-semibold text-dark">{{ $sr->emergency_contact_name ?: 'Parent' }}</div>
                                <div class="font-size-xs text-muted">{{ $sr->authorized_pickup_info ?: ($sr->emergency_contact_phone ?: 'Authorized Guardian') }}</div>
                            </td>
                            <td class="font-size-xs text-muted">
                                {{ $sr->admission_date ? \Carbon\Carbon::parse($sr->admission_date)->format('d M Y') : 'Today' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="icon-info22 mr-1"></i> Nursery class is completely vacant following annual promotions. Use the button above to admit new toddlers.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Admit New Nursery Toddler -->
    <div class="modal fade" id="admitNurseryModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header bg-navy text-white" style="background: #10223D; color: #FFF;">
                    <h5 class="modal-title font-weight-bold"><i class="icon-user-plus mr-2 text-warning"></i> Toddler Health & Immunization Intake Passport</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <form action="{{ route('account_manager.nursery_intake.admit') }}" method="POST">
                    @csrf
                    <input type="hidden" name="my_class_id" value="{{ $nurseryClass ? $nurseryClass->id : 1 }}">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Child Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required placeholder="e.g. Leo Alexander">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-control" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Nursery Section <span class="text-danger">*</span></label>
                                <select name="section_id" class="form-control" required>
                                    @if($nurseryClass && $nurseryClass->sections)
                                        @foreach($nurseryClass->sections as $sec)
                                            <option value="{{ $sec->id }}">Section {{ $sec->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Medical Alert / Allergies</label>
                                <input type="text" name="medical_alert" class="form-control" placeholder="e.g. Peanut allergy, Asthma (or leave blank)">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Parent / Primary Guardian Name <span class="text-danger">*</span></label>
                                <input type="text" name="parent_name" class="form-control" required placeholder="e.g. Dr. Robert Alexander">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Parent Contact Phone</label>
                                <input type="text" name="parent_phone" class="form-control" placeholder="+1 (555) 019-2834">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Dietary Restrictions</label>
                                <input type="text" name="dietary_restrictions" class="form-control" placeholder="e.g. Vegetarian, Lactose-Free, Nut-Free">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold">Authorized Campus Pickup Contacts</label>
                                <input type="text" name="authorized_pickup_info" class="form-control" placeholder="e.g. Robert Alexander (Father), Sarah Alexander (Mother)">
                            </div>
                            <div class="col-12 form-group">
                                <label class="font-weight-semibold d-block">Early Childhood Immunization Checklist</label>
                                <div class="d-flex flex-wrap" style="gap: 15px;">
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label font-size-xs">
                                            <input type="checkbox" name="immunization_checklist[]" value="Polio (OPV/IPV)" class="form-check-input" checked> Polio (OPV/IPV)
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label font-size-xs">
                                            <input type="checkbox" name="immunization_checklist[]" value="MMR" class="form-check-input" checked> Measles, Mumps, Rubella (MMR)
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label font-size-xs">
                                            <input type="checkbox" name="immunization_checklist[]" value="BCG" class="form-check-input" checked> BCG (Tuberculosis)
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label font-size-xs">
                                            <input type="checkbox" name="immunization_checklist[]" value="Hepatitis B" class="form-check-input" checked> Hepatitis B
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <label class="form-check-label font-size-xs">
                                            <input type="checkbox" name="immunization_checklist[]" value="DTP" class="form-check-input" checked> DTP
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-navy-student font-weight-bold" style="background: #10223D; color: #FFF;">
                            Confirm Admission & Provision Credentials
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
