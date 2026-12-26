@extends('layouts.master')
@section('page_title', 'Master Terminal Report Card Studio')

@section('content')
<div class="card mb-4 shadow-sm" style="border-radius: 14px; border: 1px solid #E5E7EB;">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap" style="border-radius: 13px 13px 0 0; padding: 20px 24px; gap: 12px;">
        <div>
            <h4 class="mb-0 font-weight-bold text-white">
                <i class="icon-file-text2 mr-2 text-warning"></i> Master Terminal Report Card Studio
            </h4>
            <p class="mb-0 text-white-50 font-size-xs mt-1">Multi-curriculum terminal grading engine with CBSE, GPA, and IB evaluation scales</p>
        </div>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <a href="{{ route('principal.report_cards.bulk_pdf', ['class_id' => $classId, 'section_id' => $sectionId, 'scale' => $scale, 'download' => 'pdf']) }}" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: #7F1D1D; border: 1px solid #D5AF62;">
                <i class="icon-file-pdf mr-1 text-warning"></i> Download Batch PDF
            </a>
            <a href="{{ route('principal.report_cards.bulk_pdf', ['class_id' => $classId, 'section_id' => $sectionId, 'scale' => $scale]) }}" target="_blank" class="btn btn-sm font-weight-bold text-white shadow-sm" style="background: #4E0D1B; border: 1.5px solid #D5AF62;">
                <i class="icon-printer mr-1 text-warning"></i> 1-Click Print Entire Class (PDF)
            </a>
            <button type="button" class="btn btn-warning btn-sm font-weight-bold" data-toggle="modal" data-target="#gateVerifyModal">
                <i class="icon-shield-check mr-1"></i> Verify Gate Pickup Pass
            </button>
        </div>
    </div>

    <div class="card-body p-4">
        {{-- Filter Strip --}}
        <form method="GET" action="{{ route('principal.report_cards') }}" class="mb-4">
            <div class="row align-items-end">
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="font-weight-bold font-size-xs text-uppercase text-muted">Filter By Class</label>
                    <select name="class_id" class="form-control select">
                        <option value="">All Academic Classes</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="font-weight-bold font-size-xs text-uppercase text-muted">Evaluation Grading Scale</label>
                    <select name="scale" class="form-control select">
                        <option value="cbse" {{ $scale === 'cbse' ? 'selected' : '' }}>CBSE 9-Point Scale (A1 to E2)</option>
                        <option value="gpa" {{ $scale === 'gpa' ? 'selected' : '' }}>GPA 4.0 International Scale</option>
                        <option value="ib" {{ $scale === 'ib' ? 'selected' : '' }}>IB Diploma 1-7 Scale</option>
                        <option value="standard" {{ $scale === 'standard' ? 'selected' : '' }}>Standard Letter (A to F)</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary font-weight-bold btn-block">
                        <i class="icon-filter3 mr-1"></i> Apply Filter & Scale
                    </button>
                </div>
            </div>
        </form>

        {{-- Students Table --}}
        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Scholar Name</th>
                        <th>Adm No</th>
                        <th>Class & Section</th>
                        <th>Parent / Guardian</th>
                        <th>Terminal Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $idx => $st)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-weight-bold text-dark">
                            {{ $st->user->name }}
                        </td>
                        <td><span class="badge badge-light border">{{ $st->adm_no }}</span></td>
                        <td>{{ $st->my_class->name ?? 'Class' }} - {{ $st->section->name ?? 'A' }}</td>
                        <td>{{ $st->my_parent->name ?? 'Guardian Registered' }}</td>
                        <td><span class="badge badge-success px-2 py-1">Evaluated</span></td>
                        <td class="text-center">
                            <a href="{{ route('principal.report_cards.view', ['id' => $st->id, 'scale' => $scale]) }}" class="btn btn-sm btn-outline-dark font-weight-semibold">
                                <i class="icon-eye mr-1"></i> View Report Card
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            No student records found matching active selection.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $students->appends(request()->input())->links() }}
        </div>
    </div>
</div>

{{-- Gate Security Modal --}}
<div class="modal fade" id="gateVerifyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="icon-shield-check mr-2 text-warning"></i> Campus Gate Pickup Verification
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" action="{{ route('principal.gate.verify_pickup') }}">
                @csrf
                <div class="modal-body p-4">
                    <p class="font-size-sm text-muted">
                        Enter the scholar's dynamic dismissal pass token presented by the guardian at the exit security gate:
                    </p>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-uppercase text-muted">Pass Token / Code</label>
                        <input type="text" name="pass_code" class="form-control form-control-lg font-weight-bold text-monospace" placeholder="e.g. LUM-PASS-20261108-A1B2C3D4" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light font-weight-bold" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="icon-checkmark mr-1"></i> Confirm & Authorize Dismissal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
