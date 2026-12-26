@extends('layouts.master')
@section('page_title', 'Missing Parent Contact Exceptions — ' . $instalment->title)

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('accountant.fee_publishing') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-arrow-left52 mr-1"></i> Back to Term Publishing Desk
        </a>
    </div>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card shadow-sm border-0" style="border-radius: 12px; background: #fff;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge badge-warning text-dark font-weight-bold">Exception Audit Report</span>
                            <h4 class="font-weight-bold text-dark mb-0">{{ $instalment->title }} — {{ $instalment->structure->my_class->name }}</h4>
                        </div>
                        <p class="text-muted mb-0 font-size-sm">
                            Students whose automated payment notification could not be dispatched because neither Father nor Mother has a valid mobile number on file.
                        </p>
                    </div>
                    <div class="text-right mt-3 mt-md-0">
                        <span class="d-block font-size-xs text-muted">Total Exceptions</span>
                        <span class="h4 font-weight-bold text-danger mb-0">{{ $exceptions->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
        <h6 class="card-title font-weight-bold mb-0 text-dark">
            <i class="icon-warning22 mr-2 text-warning"></i> Flagged Student Accounts
        </h6>
    </div>

    <div class="card-body p-0">
        @if($exceptions->isEmpty())
            <div class="p-5 text-center">
                <i class="icon-checkmark-circle2 text-success" style="font-size: 48px;"></i>
                <h5 class="mt-3 font-weight-bold text-dark">Zero Exceptions! All Students Have Valid Contacts</h5>
                <p class="text-muted">All active students in this class were successfully reached via Father-First notification routing.</p>
                <a href="{{ route('accountant.fee_publishing') }}" class="btn btn-primary px-3">
                    <i class="icon-arrow-left52 mr-1"></i> Return to Publishing Desk
                </a>
            </div>
        @else
        <div class="table-responsive">
            <table class="table lumora-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Student Name</th>
                        <th>Admission No</th>
                        <th>Father Details</th>
                        <th>Mother Details</th>
                        <th>Balance Due (₹)</th>
                        <th>Exception Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($exceptions as $rec)
                        @php
                            $sr = \App\Models\StudentRecord::withoutGlobalScopes()->where('user_id', $rec->student_id)->first();
                        @endphp
                        <tr>
                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <span class="font-weight-bold text-dark">{{ $rec->student->name ?? 'Student' }}</span>
                            </td>
                            <td>
                                <code>{{ $sr->adm_no ?? 'N/A' }}</code>
                            </td>
                            <td>
                                <span class="font-weight-semibold text-dark">{{ $sr->father_name ?: 'Not Provided' }}</span>
                                <div class="font-size-xs text-muted">Phone: {{ $sr->father_phone ?: 'Missing' }}</div>
                            </td>
                            <td>
                                <span class="font-weight-semibold text-dark">{{ $sr->mother_name ?: 'Not Provided' }}</span>
                                <div class="font-size-xs text-muted">Phone: {{ $sr->mother_phone ?: 'Missing' }}</div>
                            </td>
                            <td>
                                <span class="font-weight-bold text-danger">₹{{ number_format($rec->balance, 2) }}</span>
                            </td>
                            <td>
                                <span class="badge badge-light border text-danger font-weight-semibold px-2 py-1">
                                    <i class="icon-blocked mr-1"></i> Missing / Invalid Contact
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
