@extends('layouts.master')
@section('page_title', 'Fee Structure Builder — ' . $class->name)

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        @if($otherClasses->count() > 0 && $structure)
            <button type="button" class="btn btn-sm btn-outline-lumora mr-2" data-toggle="modal" data-target="#modal-clone">
                <i class="icon-copy3 mr-1"></i> Clone to Another Class
            </button>
        @endif
        <a href="{{ route('owner.fee_structures') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-arrow-left52 mr-1"></i> Back to Class Fee Matrix
        </a>
    </div>
@endsection

@section('content')

@include('pages.school_owner.partials.alerts')

{{-- Class & Status Header --}}
<div class="card shadow-sm border-0 mb-3" style="border-radius: 12px; background: #fff;">
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h4 class="font-weight-bold text-dark mb-0">{{ $class->name }} — Master Fee Structure</h4>
                    <span class="badge badge-light border text-dark font-weight-bold ml-2">Session: {{ $session }}</span>
                    @if(!$structure)
                        <span class="badge badge-warning text-dark font-weight-bold">New Draft</span>
                    @elseif($structure->status === 'published')
                        <span class="badge badge-success font-weight-bold">
                            <i class="icon-checkmark-circle mr-1"></i> Published Version {{ $structure->version }}
                        </span>
                    @else
                        <span class="badge badge-warning text-dark font-weight-bold">
                            <i class="icon-pencil mr-1"></i> Draft Pending Publication
                        </span>
                    @endif
                </div>
                <p class="text-muted mb-0 font-size-sm">
                    Enter the fee components for <strong>Term 1</strong>. The system will automatically compute the full annual schedule: recurring tuition and levies are repeated across all terms, while annual one-time development and facility charges are strictly included in Term 1 only.
                </p>
            </div>
            @if($structure && $structure->isPublished())
                <div class="text-right mt-3 mt-md-0">
                    <span class="d-block font-size-xs text-muted">Published by</span>
                    <span class="font-weight-bold text-dark">{{ $structure->publisher->name ?? 'School Owner' }}</span>
                    <span class="d-block font-size-xs text-muted">{{ $structure->published_at ? $structure->published_at->format('d M Y, h:i A') : '' }}</span>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Dynamic Calculations Summary Banner --}}
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius: 10px; background: #f8fafc; border-left: 4px solid var(--lumora-navy) !important;">
            <span class="text-uppercase font-size-xs text-muted font-weight-bold">Termly Recurring (R)</span>
            <h4 class="font-weight-bold text-dark mb-0 mt-1" id="stat-recurring">₹{{ number_format($preview['summary']['recurring_total'], 2) }}</h4>
            <span class="font-size-xs text-muted">Billed in each of the {{ $instalmentCount }} terms</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius: 10px; background: #f8fafc; border-left: 4px solid #D5AF62 !important;">
            <span class="text-uppercase font-size-xs text-muted font-weight-bold">Annual One-Time (A)</span>
            <h4 class="font-weight-bold text-dark mb-0 mt-1" id="stat-annual">₹{{ number_format($preview['summary']['annual_total'], 2) }}</h4>
            <span class="font-size-xs text-muted">Strictly billed in Term 1 only</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius: 10px; background: #FAF6F0; border-left: 4px solid #10223D !important;">
            <span class="text-uppercase font-size-xs font-weight-bold" style="color: #4E0D1B;">Term 1 Payable (R + A)</span>
            <h4 class="font-weight-bold text-dark mb-0 mt-1" id="stat-term1">₹{{ number_format($preview['summary']['term_1_total'], 2) }}</h4>
            <span class="font-size-xs text-muted">Subsequent terms: ₹{{ number_format($preview['summary']['recurring_total'], 2) }}</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 text-center p-3" style="border-radius: 10px; background: #ecfdf5; border-left: 4px solid #10b981 !important;">
            <span class="text-uppercase font-size-xs text-success font-weight-bold">Total Annual Fee</span>
            <h4 class="font-weight-bold text-success mb-0 mt-1" id="stat-total-annual">₹{{ number_format($preview['summary']['total_annual_fee'], 2) }}</h4>
            <span class="font-size-xs text-success">({{ $instalmentCount }} &times; R) + A</span>
        </div>
    </div>
</div>

<form action="{{ route('owner.fee_structures.draft') }}" method="POST" id="fee-builder-form">
    @csrf
    <input type="hidden" name="my_class_id" value="{{ $class->id }}">
    <input type="hidden" name="year" value="{{ $session }}">

    <div class="card shadow-sm border-0 mb-3" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
            <div class="d-flex align-items-center">
                <i class="icon-list3 mr-2 text-primary font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Term 1 Component Configuration</h6>
            </div>
            <div class="d-flex align-items-center">
                <label class="font-weight-semibold mr-2 mb-0 font-size-sm">Instalments / Terms:</label>
                <select name="instalment_count" id="instalment_count_select" class="form-control form-control-sm" style="width: 130px;" onchange="recalculateTotals()">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}" {{ $instalmentCount == $i ? 'selected' : '' }}>{{ $i }} {{ $i == 1 ? 'Term (Annual)' : 'Terms' }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table lumora-table table-hover mb-0" id="components-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Include</th>
                            <th>Fee Component</th>
                            <th>Category</th>
                            <th>Requirement Type</th>
                            <th>Billing Frequency</th>
                            <th style="width: 200px;">Term 1 Amount (₹)</th>
                            <th>Applicability Condition</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allComponents as $comp)
                            @php
                                $existingItem = $structure ? $structure->items->firstWhere('fee_component_id', $comp->id) : null;
                                $isIncluded = $existingItem ? $existingItem->is_included : true;
                                $amount = $existingItem ? $existingItem->term_1_amount : $comp->default_amount;
                                $reqType = $existingItem ? $existingItem->requirement_type : $comp->requirement_type;
                                $billType = $existingItem ? $existingItem->billing_type : $comp->billing_type;
                                $condition = $existingItem ? $existingItem->applicable_condition : null;
                            @endphp
                            <tr data-component-id="{{ $comp->id }}" class="{{ $isIncluded ? '' : 'table-light text-muted' }}">
                                <td>
                                    <input type="checkbox" name="components[{{ $comp->id }}][included]" value="1" {{ $isIncluded ? 'checked' : '' }} onchange="toggleRow(this, {{ $comp->id }})">
                                </td>
                                <td>
                                    <span class="font-weight-bold text-dark font-size-base">{{ $comp->name }}</span>
                                    <div class="font-size-xs text-muted">Code: <code>{{ $comp->code }}</code> &bull; {{ $comp->description }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-light border text-dark font-weight-semibold text-capitalize">{{ $comp->category }}</span>
                                </td>
                                <td>
                                    <select name="components[{{ $comp->id }}][requirement_type]" class="form-control form-control-sm req-type-select" onchange="recalculateTotals()">
                                        <option value="mandatory" {{ $reqType === 'mandatory' ? 'selected' : '' }}>Mandatory (All)</option>
                                        <option value="conditional" {{ $reqType === 'conditional' ? 'selected' : '' }}>Conditional</option>
                                        <option value="optional" {{ $reqType === 'optional' ? 'selected' : '' }}>Optional</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="components[{{ $comp->id }}][billing_type]" class="form-control form-control-sm bill-type-select" onchange="recalculateTotals()">
                                        <option value="recurring" {{ $billType === 'recurring' ? 'selected' : '' }}>Recurring (Each Term)</option>
                                        <option value="annual_one_time" {{ $billType === 'annual_one_time' ? 'selected' : '' }}>Annual (Term 1 Only)</option>
                                        <option value="admission_only" {{ $billType === 'admission_only' ? 'selected' : '' }}>Admission-Only</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">₹</span>
                                        </div>
                                        <input type="number" step="0.01" name="components[{{ $comp->id }}][amount]" value="{{ number_format($amount, 2, '.', '') }}" class="form-control font-weight-bold amount-input" oninput="recalculateTotals()">
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="components[{{ $comp->id }}][condition]" value="{{ $condition }}" class="form-control form-control-sm" placeholder="e.g. transport_required">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-light d-flex align-items-center justify-content-between p-3">
            <div class="font-size-sm text-muted">
                Changes will be saved as a draft. You can preview the calculated schedule below before publishing.
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary px-3">
                    <i class="icon-floppy-disk mr-1"></i> Save Draft
                </button>
            </div>
        </div>
    </div>
</form>

{{-- Term-Wise Schedule Preview --}}
<div class="card shadow-sm border-0 mb-3" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
        <h6 class="card-title font-weight-bold mb-0 text-dark">
            <i class="icon-calendar52 mr-2 text-primary"></i> Dynamic Term-Wise Schedule Preview
        </h6>
        <span class="badge badge-light border text-muted">Algorithm: Term 1 = R + A | Terms 2..N = R</span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table lumora-table table-hover mb-0" id="schedule-preview-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Instalment</th>
                        <th>Term Title</th>
                        <th>Recurring Charges (R)</th>
                        <th>Annual One-Time Charges (A)</th>
                        <th>Total Net Payable</th>
                        <th>Instalment Description</th>
                    </tr>
                </thead>
                <tbody id="schedule-tbody">
                    @foreach($preview['instalments'] as $inst)
                        <tr>
                            <td class="font-weight-bold text-muted">#{{ $inst['instalment_number'] }}</td>
                            <td>
                                <span class="font-weight-bold text-dark">{{ $inst['title'] }}</span>
                            </td>
                            <td>
                                <span class="font-weight-semibold">₹{{ number_format($inst['recurring_amount'], 2) }}</span>
                            </td>
                            <td>
                                @if($inst['annual_charges_applied'])
                                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                        ₹{{ number_format($inst['annual_amount'], 2) }}
                                    </span>
                                @else
                                    <span class="text-muted font-italic font-size-xs">&mdash; Excluded &mdash;</span>
                                @endif
                            </td>
                            <td>
                                <span class="font-weight-bold font-size-base text-primary">₹{{ number_format($inst['total_amount'], 2) }}</span>
                            </td>
                            <td>
                                <span class="font-size-xs text-muted">{{ $inst['description'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($structure)
    <div class="card-footer bg-white p-3 d-flex align-items-center justify-content-between">
        <div>
            @if($structure->isPublished())
                <span class="text-success font-weight-bold font-size-sm">
                    <i class="icon-checkmark-circle mr-1"></i> Version {{ $structure->version }} is currently published and available to the Bursar.
                </span>
            @else
                <span class="text-warning font-weight-bold font-size-sm">
                    <i class="icon-info22 mr-1"></i> Structure is currently in draft. Publishing will create an immutable snapshot.
                </span>
            @endif
        </div>
        <form action="{{ route('owner.fee_structures.publish') }}" method="POST" onsubmit="return confirm('Publish this class fee structure? This will create an immutable version for academic session {{ $session }} and make the terms available to the Bursar for payment collection.');">
            @csrf
            <input type="hidden" name="structure_id" value="{{ $structure->id }}">
            <button type="submit" class="btn btn-success px-4 font-weight-bold">
                <i class="icon-paperplane mr-1"></i> Publish Fee Structure
            </button>
        </form>
    </div>
    @endif
</div>

{{-- Clone Modal --}}
@if($otherClasses->count() > 0 && $structure)
<div class="modal fade" id="modal-clone" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-lumora-navy text-white">
                <h6 class="modal-title font-weight-bold text-white">
                    <i class="icon-copy3 mr-1"></i> Clone Fee Structure to Another Class
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('owner.fee_structures.clone') }}" method="POST">
                @csrf
                <input type="hidden" name="source_structure_id" value="{{ $structure->id }}">
                <div class="modal-body p-4">
                    <p class="text-muted font-size-sm">
                        This copies all component amounts and instalment configurations from <strong>{{ $class->name }}</strong> to the selected target class as an independent draft.
                    </p>
                    <div class="form-group mb-0">
                        <label class="font-weight-semibold">Target Class <span class="text-danger">*</span></label>
                        <select name="target_class_id" required class="form-control">
                            <option value="">-- Select Target Class --</option>
                            @foreach($otherClasses as $oc)
                                <option value="{{ $oc->id }}">{{ $oc->name }} ({{ $oc->class_type->name ?? 'Standard' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-3">
                        <i class="icon-copy mr-1"></i> Clone to Target Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
function toggleRow(checkbox, id) {
    var row = document.querySelector('tr[data-component-id="' + id + '"]');
    if (checkbox.checked) {
        row.classList.remove('table-light', 'text-muted');
    } else {
        row.classList.add('table-light', 'text-muted');
    }
    recalculateTotals();
}

function recalculateTotals() {
    var instalmentCount = parseInt(document.getElementById('instalment_count_select').value) || 4;
    var rows = document.querySelectorAll('#components-table tbody tr');

    var recurringTotal = 0.0;
    var annualTotal = 0.0;

    rows.forEach(function(row) {
        var chk = row.querySelector('input[type="checkbox"]');
        if (chk && chk.checked) {
            var amount = parseFloat(row.querySelector('.amount-input').value) || 0.0;
            var reqType = row.querySelector('.req-type-select').value;
            var billType = row.querySelector('.bill-type-select').value;

            if (reqType === 'mandatory') {
                if (billType === 'recurring') {
                    recurringTotal += amount;
                } else if (billType === 'annual_one_time') {
                    annualTotal += amount;
                }
            }
        }
    });

    var term1Total = recurringTotal + annualTotal;
    var totalAnnual = (recurringTotal * instalmentCount) + annualTotal;

    document.getElementById('stat-recurring').innerText = '₹' + recurringTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('stat-annual').innerText = '₹' + annualTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('stat-term1').innerText = '₹' + term1Total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('stat-total-annual').innerText = '₹' + totalAnnual.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    // Re-render schedule preview table
    var tbody = document.getElementById('schedule-tbody');
    tbody.innerHTML = '';

    for (var i = 1; i <= instalmentCount; i++) {
        var isTerm1 = (i === 1);
        var ann = isTerm1 ? annualTotal : 0.0;
        var termTotal = recurringTotal + ann;

        var annBadge = isTerm1
            ? '<span class="badge badge-warning text-dark font-weight-bold px-2 py-1">₹' + ann.toLocaleString('en-IN', {minimumFractionDigits: 2}) + '</span>'
            : '<span class="text-muted font-italic font-size-xs">&mdash; Excluded &mdash;</span>';

        var desc = isTerm1
            ? 'Includes termly recurring tuition/levies plus full annual one-time development & facility charges'
            : 'Termly recurring tuition & operational charges (annual one-time levies excluded)';

        var tr = document.createElement('tr');
        tr.innerHTML = '<td class="font-weight-bold text-muted">#' + i + '</td>'
                     + '<td><span class="font-weight-bold text-dark">Term ' + i + '</span></td>'
                     + '<td><span class="font-weight-semibold">₹' + recurringTotal.toLocaleString('en-IN', {minimumFractionDigits: 2}) + '</span></td>'
                     + '<td>' + annBadge + '</td>'
                     + '<td><span class="font-weight-bold font-size-base text-primary">₹' + termTotal.toLocaleString('en-IN', {minimumFractionDigits: 2}) + '</span></td>'
                     + '<td><span class="font-size-xs text-muted">' + desc + '</span></td>';
        tbody.appendChild(tr);
    }
}
</script>
@endsection
