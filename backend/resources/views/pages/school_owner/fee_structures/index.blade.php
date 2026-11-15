@extends('layouts.master')
@section('page_title', 'Institutional Fee Structure Builder')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modal-add-component">
            <i class="icon-plus2 mr-1"></i> Add Custom Fee Component
        </button>
        <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-lumora ml-2">
            <i class="icon-windows2 mr-1"></i> Manage Class Hierarchy
        </a>
    </div>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card shadow-sm border-0" style="border-radius: 12px; background: linear-gradient(135deg, #10223D 0%, #1a3a60 100%); color: #fff;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <div>
                        <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold mb-2">Academic Session: {{ $session }}</span>
                        <h4 class="font-weight-bold mb-1 text-white">Class-Wise Fee Architecture & Master Structure Builder</h4>
                        <p class="mb-0 text-white-50" style="max-width: 750px;">
                            Configure the Term 1 master fee structure for each class. Dynamic instalment schedules are automatically computed: recurring components are distributed across all terms, while annual one-time levies are billed strictly in Term 1.
                        </p>
                    </div>
                    <div class="text-right mt-3 mt-md-0">
                        <span class="d-block font-size-xs text-uppercase text-white-50">Configured Classes</span>
                        <span class="h3 font-weight-bold text-white mb-0">{{ $classes->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
        <h6 class="card-title font-weight-bold mb-0 text-dark">
            <i class="icon-calculator2 mr-2 text-primary"></i> Class Fee Matrix ({{ $session }})
        </h6>
        {!! Qs::getPanelOptions() !!}
    </div>

    <div class="card-body p-0">
        @if($classes->isEmpty())
            <div class="p-5 text-center">
                <i class="icon-windows2 text-muted" style="font-size: 48px;"></i>
                <h5 class="mt-3 font-weight-bold text-dark">No Classes Configured Yet</h5>
                <p class="text-muted">You must first create your institutional classes before configuring fee structures.</p>
                <a href="{{ route('classes.index') }}" class="btn btn-primary px-3">
                    <i class="icon-plus2 mr-1"></i> Create Institutional Classes
                </a>
            </div>
        @else
        <div class="table-responsive">
            <table class="table lumora-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Class Name</th>
                        <th>Status / Version</th>
                        <th>Instalments</th>
                        <th>Recurring Levies (R)</th>
                        <th>Annual One-Time (A)</th>
                        <th>Term 1 Total (R + A)</th>
                        <th>Total Annual Fee</th>
                        <th class="text-right" style="width: 180px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classes as $c)
                        @php
                            $struct = $structures->get($c->id);
                        @endphp
                        <tr>
                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('owner.fee_structures.manage', $c->id) }}" class="font-weight-bold text-dark font-size-base hover-primary">
                                    {{ $c->name }}
                                </a>
                                <div class="font-size-xs text-muted">{{ $c->class_type->name ?? 'Standard Class' }} &bull; {{ $c->sections->count() }} Section(s)</div>
                            </td>
                            <td>
                                @if(!$struct)
                                    <span class="badge badge-light border text-muted font-weight-semibold px-2 py-1">Not Configured</span>
                                @elseif($struct->status === 'published')
                                    <span class="badge badge-success font-weight-bold px-2 py-1">
                                        <i class="icon-checkmark-circle mr-1"></i> Published (v{{ $struct->version }})
                                    </span>
                                @else
                                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                        <i class="icon-pencil mr-1"></i> Draft Pending
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="font-weight-bold">{{ $struct ? $struct->instalment_count : 4 }} Terms</span>
                            </td>
                            <td>
                                <span class="font-weight-semibold text-dark">₹{{ number_format($struct ? $struct->recurring_total : 0, 2) }}</span>
                                <span class="d-block font-size-xs text-muted">per term</span>
                            </td>
                            <td>
                                <span class="font-weight-semibold text-dark">₹{{ number_format($struct ? $struct->annual_total : 0, 2) }}</span>
                                <span class="d-block font-size-xs text-muted">Term 1 only</span>
                            </td>
                            <td>
                                <span class="font-weight-bold text-primary font-size-base">
                                    ₹{{ number_format($struct ? ($struct->recurring_total + $struct->annual_total) : 0, 2) }}
                                </span>
                            </td>
                            <td>
                                <span class="font-weight-bold text-success font-size-base">
                                    ₹{{ number_format($struct ? $struct->total_annual_fee : 0, 2) }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('owner.fee_structures.manage', $c->id) }}" class="btn btn-xs btn-primary font-weight-bold">
                                    <i class="icon-cog mr-1"></i> {{ $struct ? 'Configure' : 'Build Structure' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

<!-- Modal: Add Custom Fee Component -->
<div class="modal fade" id="modal-add-component" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-lumora-navy text-white">
                <h6 class="modal-title font-weight-bold text-white">
                    <i class="icon-plus2 mr-1"></i> Add Custom School Fee Component
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('owner.fee_components.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-semibold">Component Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" required class="form-control" placeholder="e.g. Smart Class & Interactive Digital Board">
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">Code / Abbr <span class="text-danger">*</span></label>
                            <input type="text" name="code" required class="form-control text-uppercase" placeholder="e.g. SMT">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category" required class="form-control">
                                <option value="academic">Academic</option>
                                <option value="infrastructure">Infrastructure</option>
                                <option value="facilities">Facilities &amp; Campus</option>
                                <option value="extracurricular">Extracurricular</option>
                                <option value="transport">Transport</option>
                                <option value="hostel">Hostel &amp; Boarding</option>
                                <option value="administrative">Administrative</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">Requirement Type <span class="text-danger">*</span></label>
                            <select name="requirement_type" required class="form-control">
                                <option value="mandatory">Mandatory (All Students)</option>
                                <option value="conditional">Conditional (e.g. Transport/Hostel)</option>
                                <option value="optional">Optional (Parent Opt-In)</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-semibold">Billing Frequency <span class="text-danger">*</span></label>
                            <select name="billing_type" required class="form-control">
                                <option value="recurring">Recurring (Every Term)</option>
                                <option value="annual_one_time">Annual One-Time (Term 1 Only)</option>
                                <option value="admission_only">Admission-Only (New Intake)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold">Default Benchmark Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="default_amount" required class="form-control" placeholder="0.00">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold">Description</label>
                        <textarea name="description" rows="2" class="form-control" placeholder="Brief note on what this levy covers..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-3">
                        <i class="icon-check mr-1"></i> Create Component
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
