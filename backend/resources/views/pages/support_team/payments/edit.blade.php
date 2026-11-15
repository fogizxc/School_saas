@extends('layouts.master')
@section('page_title', 'Edit Fee Schedule')
@section('content')

<style>
:root {
    --lumora-navy: #10223D;
    --lumora-burgundy: #4E0D1B;
    --lumora-gold: #D5AF62;
    --lumora-cream: #FDFBF7;
    --lumora-slate: #64748B;
    --lumora-card-border: rgba(16, 34, 61, 0.08);
}
.lumora-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-card-border);
    box-shadow: 0 4px 18px rgba(16, 34, 61, 0.04);
}
.lumora-header {
    background: linear-gradient(135deg, #10223D 0%, #1A365D 100%);
    color: #FFFFFF;
    border-radius: 14px;
    padding: 22px 28px;
    margin-bottom: 24px;
    box-shadow: 0 6px 20px rgba(16, 34, 61, 0.12);
}
.lumora-input {
    border-radius: 8px;
    border: 1px solid #E2E8F0;
    padding: 10px 14px;
    font-size: 14px;
    transition: all 0.2s ease;
}
.lumora-input:focus {
    border-color: var(--lumora-navy);
    box-shadow: 0 0 0 3px rgba(16, 34, 61, 0.1);
}
.fee-head-pill {
    cursor: pointer;
    border: 1px solid #E2E8F0;
    border-radius: 20px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    background: #FFFFFF;
    color: var(--lumora-slate);
    transition: all 0.18s ease;
    display: inline-block;
    margin: 3px;
}
.fee-head-pill.active {
    background: var(--lumora-navy);
    color: #FFFFFF;
    border-color: var(--lumora-navy);
    box-shadow: 0 2px 6px rgba(16, 34, 61, 0.2);
}
.fee-head-pill:hover:not(.active) {
    background: #F8FAFC;
    color: var(--lumora-navy);
}
.preview-card {
    background: linear-gradient(145deg, #FFFFFF 0%, #FDFBF7 100%);
    border: 1.5px dashed rgba(16, 34, 61, 0.18);
    border-radius: 14px;
    padding: 24px;
    position: sticky;
    top: 20px;
}
</style>

{{-- Header Banner --}}
<div class="lumora-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <div class="d-flex align-items-center mb-1">
            <span class="badge px-2 py-1 mr-2 font-weight-bold" style="background: rgba(213, 175, 98, 0.25); color: #F7E7CE; border: 1px solid var(--lumora-gold);">
                REF: {{ $payment->ref_no }}
            </span>
            <span class="text-white-50 font-size-sm">Session {{ $payment->year }} &bull; Fee Schedule Modification</span>
        </div>
        <h3 class="font-weight-bold mb-1 text-white">Edit Fee Schedule</h3>
        <p class="text-white-50 mb-0 font-size-sm">
            Update title, fee head, amount, due dates, or penalty terms for this active fee schedule.
        </p>
    </div>
    <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
        <a href="{{ route('payments.index') }}" class="btn btn-outline-light font-weight-semibold mr-2 px-3">
            <i class="icon-arrow-left8 mr-1"></i> Fee Schedules
        </a>
        <a href="{{ route('accountant.dashboard') }}" class="btn font-weight-semibold px-3" style="background: var(--lumora-gold); color: var(--lumora-navy);">
            <i class="icon-meter-fast mr-1"></i> Accountant Desk
        </a>
    </div>
</div>

<div class="row">
    {{-- Form Column --}}
    <div class="col-lg-7">
        <div class="lumora-card p-4 mb-4">
            <form method="post" action="{{ route('payments.update', $payment->id) }}" id="editScheduleForm">
                @csrf
                @method('PUT')
                
                {{-- Fee Head Pills --}}
                <div class="form-group mb-3">
                    <label class="font-weight-semibold text-dark mb-1 d-block">
                        Fee Classification / Head <span class="text-danger">*</span>
                    </label>
                    @php $currHead = old('fee_head', $payment->fee_head ?? 'tuition'); @endphp
                    <div class="fee-head-selector mb-2">
                        <input type="hidden" name="fee_head" id="fee_head_input" value="{{ $currHead }}">
                        <span class="fee-head-pill {{ $currHead == 'tuition' ? 'active' : '' }}" data-head="tuition" onclick="selectFeeHead('tuition')">🎓 Tuition</span>
                        <span class="fee-head-pill {{ $currHead == 'examination' ? 'active' : '' }}" data-head="examination" onclick="selectFeeHead('examination')">📝 Examination</span>
                        <span class="fee-head-pill {{ $currHead == 'laboratory' ? 'active' : '' }}" data-head="laboratory" onclick="selectFeeHead('laboratory')">🔬 Science / Lab</span>
                        <span class="fee-head-pill {{ $currHead == 'transportation' ? 'active' : '' }}" data-head="transportation" onclick="selectFeeHead('transportation')">🚌 Transportation</span>
                        <span class="fee-head-pill {{ $currHead == 'sports' ? 'active' : '' }}" data-head="sports" onclick="selectFeeHead('sports')">⚽ Sports & Activities</span>
                        <span class="fee-head-pill {{ $currHead == 'admission' ? 'active' : '' }}" data-head="admission" onclick="selectFeeHead('admission')">📋 Admission / Registration</span>
                        <span class="fee-head-pill {{ $currHead == 'library' ? 'active' : '' }}" data-head="library" onclick="selectFeeHead('library')">💻 Library & Tech</span>
                        <span class="fee-head-pill {{ $currHead == 'hostel' ? 'active' : '' }}" data-head="hostel" onclick="selectFeeHead('hostel')">🏢 Hostel & Boarding</span>
                        <span class="fee-head-pill {{ $currHead == 'miscellaneous' ? 'active' : '' }}" data-head="miscellaneous" onclick="selectFeeHead('miscellaneous')">📦 Miscellaneous</span>
                    </div>
                </div>

                {{-- Fee Title --}}
                <div class="form-group mb-3">
                    <label for="title" class="font-weight-semibold text-dark mb-1">
                        Schedule Title <span class="text-danger">*</span>
                    </label>
                    <input name="title" id="title" value="{{ old('title', $payment->title) }}" required type="text" 
                           class="form-control lumora-input" placeholder="e.g. First Term Tuition Fee 2026/2027"
                           oninput="updatePreview()">
                </div>

                <div class="row">
                    {{-- Target Class --}}
                    <div class="col-md-6 form-group mb-3">
                        <label for="my_class_id" class="font-weight-semibold text-dark mb-1">
                            Target Class Roster
                        </label>
                        <select class="form-control lumora-input" name="my_class_id" id="my_class_id" onchange="updatePreview()">
                            <option value="" {{ is_null($payment->my_class_id) ? 'selected' : '' }}>All Classes (School-Wide)</option>
                            @if(isset($my_classes))
                                @foreach($my_classes as $c)
                                    <option {{ old('my_class_id', $payment->my_class_id) == $c->id ? 'selected' : '' }} value="{{ $c->id }}">
                                        {{ $c->name }}
                                    </option>
                                @endforeach
                            @elseif($payment->my_class)
                                <option value="{{ $payment->my_class_id }}" selected>{{ $payment->my_class->name }}</option>
                            @endif
                        </select>
                    </div>

                    {{-- Base Amount --}}
                    <div class="col-md-6 form-group mb-3">
                        <label for="amount" class="font-weight-semibold text-dark mb-1">
                            Base Fee Amount ($) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold" style="background: #F1F5F9; border-color: #E2E8F0;">$</span>
                            </div>
                            <input class="form-control lumora-input" value="{{ old('amount', $payment->amount) }}" required name="amount" id="amount" 
                                   type="number" step="0.01" min="0" placeholder="0.00" oninput="updatePreview()">
                        </div>
                    </div>
                </div>

                <div class="row">
                    {{-- Due Date --}}
                    <div class="col-md-6 form-group mb-3">
                        <label for="due_date" class="font-weight-semibold text-dark mb-1">
                            Payment Due Date
                        </label>
                        <input class="form-control lumora-input" value="{{ old('due_date', $payment->due_date ? \Carbon\Carbon::parse($payment->due_date)->format('Y-m-d') : '') }}" 
                               name="due_date" id="due_date" type="date" onchange="updatePreview()">
                    </div>

                    {{-- Late Fee Penalty --}}
                    <div class="col-md-6 form-group mb-3">
                        <label for="late_fee" class="font-weight-semibold text-dark mb-1">
                            Late Fee Surcharge ($)
                        </label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold" style="background: #F1F5F9; border-color: #E2E8F0;">$</span>
                            </div>
                            <input class="form-control lumora-input" value="{{ old('late_fee', $payment->late_fee ?? 0) }}" name="late_fee" id="late_fee" 
                                   type="number" step="0.01" min="0" placeholder="0.00" oninput="updatePreview()">
                        </div>
                    </div>
                </div>

                {{-- Concession Option --}}
                <div class="form-group mb-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="concession_allowed" name="concession_allowed" value="1" 
                               {{ old('concession_allowed', $payment->concession_allowed ?? 1) ? 'checked' : '' }} onchange="updatePreview()">
                        <label class="custom-control-label font-weight-semibold text-dark" for="concession_allowed">
                            Eligible for Financial Concession & Need-Based Discounts
                        </label>
                    </div>
                </div>

                {{-- Description / Notes --}}
                <div class="form-group mb-4">
                    <label for="description" class="font-weight-semibold text-dark mb-1">
                        Billing Terms & Notes
                    </label>
                    <textarea class="form-control lumora-input" name="description" id="description" rows="3" 
                              oninput="updatePreview()">{{ old('description', $payment->description) }}</textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('payments.index') }}" class="btn btn-light font-weight-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn font-weight-bold px-4 py-2" style="background: var(--lumora-navy); color: #FFFFFF; border-radius: 8px;">
                        <i class="icon-checkmark4 mr-1"></i> Save Changes & Update Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Live Preview Column --}}
    <div class="col-lg-5">
        <div class="preview-card">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <span class="font-size-xs text-uppercase font-weight-bold" style="color: var(--lumora-slate); letter-spacing: 0.5px;">
                    <i class="icon-eye mr-1 text-primary"></i> Live Fee Schedule Preview
                </span>
                <span class="badge badge-light border font-weight-bold" id="preview_head_badge" style="color: var(--lumora-navy);">
                    {{ strtoupper($payment->fee_head ?? 'TUITION') }}
                </span>
            </div>

            <div class="p-3 bg-white rounded border mb-3 shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">
                            REF: {{ $payment->ref_no }}
                        </div>
                        <h5 class="font-weight-bold mb-1 text-dark" id="preview_title">
                            {{ $payment->title }}
                        </h5>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge badge-light border text-muted" id="preview_class_badge">
                        <i class="icon-users mr-1"></i> {{ $payment->my_class_id ? $payment->my_class->name : 'All Classes' }}
                    </span>
                    <span class="badge badge-warning text-dark font-weight-semibold" id="preview_due_badge">
                        <i class="icon-calendar mr-1"></i> {{ $payment->due_date ? 'Due ' . \Carbon\Carbon::parse($payment->due_date)->format('d M Y') : 'Due on invoice' }}
                    </span>
                </div>

                <div class="p-3 rounded mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted font-size-sm">Invoice Amount</span>
                        <span class="font-weight-bold font-size-lg text-dark" id="preview_amount" style="font-size: 24px; color: var(--lumora-navy);">
                            ${{ number_format($payment->amount, 2) }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 font-size-xs text-muted" id="preview_late_fee_row" style="{{ ($payment->late_fee ?? 0) > 0 ? '' : 'display:none;' }}">
                        <span>Late Penalty</span>
                        <span class="text-danger font-weight-bold" id="preview_late_fee">+${{ number_format($payment->late_fee ?? 0, 2) }} after due date</span>
                    </div>
                </div>

                <div class="font-size-xs text-muted mb-3" id="preview_desc">
                    {{ $payment->description ?: 'Standard academic invoice published for the current academic session.' }}
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center font-size-xs text-muted">
                    <span><i class="icon-shield-check text-success mr-1"></i> Session {{ $payment->year }}</span>
                    <span id="preview_concession_badge" class="badge {{ ($payment->concession_allowed ?? 1) ? 'badge-success' : 'badge-secondary' }} px-2 py-0">
                        {{ ($payment->concession_allowed ?? 1) ? 'Concessions Allowed' : 'No Concessions' }}
                    </span>
                </div>
            </div>

            <div class="p-3 rounded bg-light border font-size-xs text-muted">
                <div class="font-weight-semibold text-dark mb-1">
                    <i class="icon-history mr-1 text-primary"></i> Audit Compliance Notice
                </div>
                Any modifications to the base schedule or amount will be tracked under the Financial Audit Trail & Compliance Ledger.
            </div>
        </div>
    </div>
</div>

<script>
function selectFeeHead(head) {
    document.getElementById('fee_head_input').value = head;
    document.querySelectorAll('.fee-head-pill').forEach(pill => {
        if (pill.getAttribute('data-head') === head) {
            pill.classList.add('active');
        } else {
            pill.classList.remove('active');
        }
    });
    updatePreview();
}

function updatePreview() {
    const title = document.getElementById('title').value || 'Fee Schedule';
    const head = document.getElementById('fee_head_input').value || 'tuition';
    const amountVal = parseFloat(document.getElementById('amount').value) || 0;
    const lateFeeVal = parseFloat(document.getElementById('late_fee').value) || 0;
    const desc = document.getElementById('description').value || 'Standard academic invoice published for the current session.';
    const classSelect = document.getElementById('my_class_id');
    const selectedClass = classSelect.options[classSelect.selectedIndex];
    const className = selectedClass && selectedClass.value ? selectedClass.text.trim() : 'All Classes (School-Wide)';
    const dueDateVal = document.getElementById('due_date').value;
    const concessionAllowed = document.getElementById('concession_allowed').checked;

    document.getElementById('preview_title').innerText = title;
    document.getElementById('preview_head_badge').innerText = head.toUpperCase();
    document.getElementById('preview_amount').innerText = '$' + amountVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('preview_class_badge').innerHTML = '<i class="icon-users mr-1"></i> ' + className;
    document.getElementById('preview_desc').innerText = desc;

    if (lateFeeVal > 0) {
        document.getElementById('preview_late_fee').innerText = '+$' + lateFeeVal.toFixed(2) + ' after due date';
        document.getElementById('preview_late_fee_row').style.display = 'flex';
    } else {
        document.getElementById('preview_late_fee_row').style.display = 'none';
    }

    if (dueDateVal) {
        document.getElementById('preview_due_badge').innerHTML = '<i class="icon-calendar mr-1"></i> Due ' + dueDateVal;
    } else {
        document.getElementById('preview_due_badge').innerHTML = '<i class="icon-calendar mr-1"></i> Due on invoice';
    }

    const concBadge = document.getElementById('preview_concession_badge');
    if (concessionAllowed) {
        concBadge.style.display = 'inline-block';
        concBadge.className = 'badge badge-success px-2 py-0';
        concBadge.innerText = 'Concessions Allowed';
    } else {
        concBadge.style.display = 'inline-block';
        concBadge.className = 'badge badge-secondary px-2 py-0';
        concBadge.innerText = 'No Concessions';
    }
}
</script>

@endsection
