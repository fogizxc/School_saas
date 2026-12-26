@extends('layouts.master')
@section('page_title', 'Admission Enquiries & Lead Pipeline')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-user-plus mr-2 text-primary"></i> Admission Enquiries &amp; Lead Desk
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Track walk-in, telephone, and website admission leads, schedule follow-ups, and convert approved families to student enrollment.
            </p>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="row mb-4">
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">New Enquiries</span>
                <h3 class="font-weight-bold text-primary mt-2 mb-0">{{ $newCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Awaiting initial contact</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Follow-Ups Due</span>
                <h3 class="font-weight-bold text-danger mt-2 mb-0">{{ $followUpCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Due today or overdue</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Converted / Admitted</span>
                <h3 class="font-weight-bold text-success mt-2 mb-0">{{ $admittedCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Completed admissions</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Total Pipeline</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $totalCount }}</h3>
                <div class="font-size-xs text-muted mt-1">All recorded leads</div>
            </div>
        </div>
    </div>

    {{-- Log Enquiry Form --}}
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Record New Admission Enquiry</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('erp.enquiries.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Prospective Student Name *</label>
                        <input type="text" name="student_name" required class="form-control form-control-sm" placeholder="e.g. Aarav Nair">
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Parent / Guardian Name *</label>
                        <input type="text" name="parent_name" required class="form-control form-control-sm" placeholder="e.g. Suresh Nair">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Contact Phone *</label>
                        <input type="text" name="phone" required class="form-control form-control-sm" placeholder="+91 98XXXXXXXX">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Parent Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="parent@email.com">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Class Applied *</label>
                        <input type="text" name="class_applied" list="classAppliedOptions" required class="form-control form-control-sm" placeholder="e.g. Class 5">
                        <datalist id="classAppliedOptions">
                            @foreach($classes as $cls)
                                <option value="{{ $cls->name }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Previous School</label>
                        <input type="text" name="previous_school" class="form-control form-control-sm" placeholder="Optional">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Lead Source</label>
                        <select name="source" class="form-control form-control-sm">
                            @foreach($sources as $src)
                                <option value="{{ $src }}">{{ ucwords(str_replace('_', ' ', $src)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Next Follow-Up</label>
                        <input type="date" name="follow_up_date" value="{{ now()->addDays(2)->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-5 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Counselling Notes</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Fee discussion, sibling discount request, interaction schedule">
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">
                        <i class="icon-plus2 mr-1"></i> Save Enquiry Lead
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Enquiries Pipeline Table --}}
    <div class="card border shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Enquiry Follow-Up Pipeline</h5>
            <form method="GET" action="{{ route('erp.enquiries.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                <select name="status" class="form-control form-control-sm">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, phone, class">
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Prospective Student</th>
                        <th>Parent Contact</th>
                        <th>Class Applied</th>
                        <th>Follow-Up</th>
                        <th>Pipeline Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enquiries as $enq)
                        <tr>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $enq->student_name }}</div>
                                <div class="font-size-xs text-muted">{{ ucwords(str_replace('_', ' ', $enq->source)) }}@if($enq->previous_school) &bull; {{ $enq->previous_school }}@endif</div>
                            </td>
                            <td>
                                <div class="font-weight-medium text-dark">{{ $enq->parent_name }}</div>
                                <div class="font-size-xs text-muted">{{ $enq->phone }}@if($enq->email) &bull; {{ $enq->email }}@endif</div>
                            </td>
                            <td class="font-weight-semibold text-dark">{{ $enq->class_applied }}</td>
                            <td class="font-size-xs text-muted">{{ $enq->follow_up_date?->format('d M Y') ?: 'Not set' }}</td>
                            <td>
                                <form method="POST" action="{{ route('erp.enquiries.status', $enq->id) }}" class="d-flex align-items-center" style="gap: 6px;">
                                    @csrf
                                    <select name="status" class="form-control form-control-sm" style="width: 145px;">
                                        @foreach($statuses as $st)
                                            <option value="{{ $st }}" {{ $enq->status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-xs btn-light border">Update</button>
                                </form>
                            </td>
                            <td class="text-right" style="white-space: nowrap;">
                                @if($enq->status !== 'admitted')
                                    <form method="POST" action="{{ route('erp.enquiries.convert', $enq->id) }}" class="d-inline mr-1">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success font-weight-semibold">Convert to Admission</button>
                                    </form>
                                @else
                                    <span class="badge badge-success font-size-xs mr-1">Admitted</span>
                                @endif
                                <form method="POST" action="{{ route('erp.enquiries.destroy', $enq->id) }}" class="d-inline" onsubmit="return confirm('Delete this enquiry?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No admission enquiries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
