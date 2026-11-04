@extends('layouts.master')
@section('page_title', 'Create Fee Schedule')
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
.btn-preset {
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 6px;
    padding: 4px 10px;
    margin: 2px;
    border: 1px solid #E2E8F0;
    background: #F8FAFC;
    color: var(--lumora-navy);
    transition: all 0.15s ease;
}
.btn-preset:hover {
    background: var(--lumora-cream);
    border-color: var(--lumora-gold);
}
</style>

{{-- Header Banner --}}
<div class="lumora-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <div class="d-flex align-items-center mb-1">
            <span class="badge px-2 py-1 mr-2 font-weight-bold" style="background: rgba(213, 175, 98, 0.25); color: #F7E7CE; border: 1px solid var(--lumora-gold);">
                SESSION {{ Qs::getSetting('current_session') }}
            </span>
            <span class="text-white-50 font-size-sm">Billing & Fee Management</span>
        </div>
        <h3 class="font-weight-bold mb-1 text-white">Create Fee Schedule</h3>
        <p class="text-white-50 mb-0 font-size-sm">
            Define mandatory or optional fee heads, due dates, late fees, and auto-issue student ledger entries.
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
            {{-- Quick Presets --}}
            <div class="mb-4 pb-3 border-bottom">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-size-xs text-uppercase font-weight-bold" style="color: var(--lumora-slate); letter-spacing: 0.5px;">
                        <i class="icon-magic-wand mr-1 text-warning"></i> Quick Schedule Presets
                    </span>
                    <small class="text-muted">Click to auto-fill</small>
                </div>
                <div class="d-flex flex-wrap">
                    <button type="button" class="btn btn-preset" onclick="applyPreset('Term 1 Tuition Fee', 'tuition', 1250, 30, 50, 'Standard tuition covering academic instruction and continuous assessments.')">
                        🎓 Tuition ($1,250)
                    </button>
                    <button type="button" class="btn btn-preset" onclick="applyPreset('Annual Examination & CBT Fee', 'examination', 180, 45, 20, 'Covers mid-term, terminal exams, and digital CBT lab usage.')">
                        📝 Examination ($180)
                    </button>
                    <button type="button" class="btn btn-preset" onclick="applyPreset('STEM & Science Laboratory Levy', 'laboratory', 220, 30, 25, 'Laboratory consumables, equipment maintenance, and robotics.')">
                        🔬 Science Lab ($220)
                    </button>
                    <button type="button" class="btn btn-preset" onclick="applyPreset('Sports, Fitness & Physical Ed', 'sports', 95, 30, 10, 'Sports uniforms, tournaments, track & field amenities.')">
                        ⚽ Sports & Athletics ($95)
                    </button>
                    <button type="button" class="btn btn-preset" onclick="applyPreset('Library & ICT Technology Fee', 'library', 140, 30, 15, 'High-speed campus Wi-Fi, digital library e-books, and tablets.')">
                        💻 Tech & Library ($140)
                    </button>
                </div>
            </div>

            <form method="post" action="{{ route('payments.store') }}" id="feeScheduleForm">
                @csrf
                
                {{-- Fee Head Pills --}}
                <div class="form-group mb-3">
                    <label class="font-weight-semibold text-dark mb-1 d-block">
                        Fee Classification / Head <span class="text-danger">*</span>
                    </label>
                    <div class="fee-head-selector mb-2">
                        <input type="hidden" name="fee_head" id="fee_head_input" value="{{ old('fee_head', 'tuition') }}">
                        <span class="fee-head-pill active" data-head="tuition" onclick="selectFeeHead('tuition')">🎓 Tuition</span>
                        <span class="fee-head-pill" data-head="examination" onclick="selectFeeHead('examination')">📝 Examination</span>
                        <span class="fee-head-pill" data-head="laboratory" onclick="selectFeeHead('laboratory')">🔬 Science / Lab</span>
                        <span class="fee-head-pill" data-head="transportation" onclick="selectFeeHead('transportation')">🚌 Transportation</span>
                        <span class="fee-head-pill" data-head="sports" onclick="selectFeeHead('sports')">⚽ Sports & Activities</span>
                        <span class="fee-head-pill" data-head="admission" onclick="selectFeeHead('admission')">📋 Admission / Registration</span>
                        <span class="fee-head-pill" data-head="library" onclick="selectFeeHead('library')">💻 Library & Tech</span>
                        <span class="fee-head-pill" data-head="hostel" onclick="selectFeeHead('hostel')">🏢 Hostel & Boarding</span>
                        <span class="fee-head-pill" data-head="miscellaneous" onclick="selectFeeHead('miscellaneous')">📦 Miscellaneous</span>
                    </div>
                </div>

                {{-- Fee Title --}}
                <div class="form-group mb-3">
                    <label for="title" class="font-weight-semibold text-dark mb-1">
                        Schedule Title <span class="text-danger">*</span>
                    </label>
                    <input name="title" id="title" value="{{ old('title') }}" required type="text" 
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
                            <option value="">All Classes (School-Wide)</option>
                            @foreach($my_classes as $c)
                                <option {{ old('my_class_id') == $c->id ? 'selected' : '' }} value="{{ $c->id }}" data-name="{{ $c->name }}">
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted font-size-xs">Leave as 'All Classes' for mandatory school-wide fees.</small>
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
                            <input class="form-control lumora-input" value="{{ old('amount') }}" required name="amount" id="amount" 
                                   type="number" step="0.01" min="0" placeholder="0.00" oninput="updatePreview()">
                        </div>
                    </div>
                </div>

                <div class="row">
                    {{-- Due Date --}}
                    <div class="col-md-6 form-group mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="due_date" class="font-weight-semibold text-dark mb-0">
                                Payment Due Date
                            </label>
                            <button type="button" class="btn btn-link p-0 font-size-xs text-primary font-weight-bold" onclick="setDueDatePlus(30)">
                                +30 Days
                            </button>
                        </div>
                        <input class="form-control lumora-input" value="{{ old('due_date') }}" name="due_date" id="due_date" type="date" onchange="updatePreview()">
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
                            <input class="form-control lumora-input" value="{{ old('late_fee', 0) }}" name="late_fee" id="late_fee" 
                                   type="number" step="0.01" min="0" placeholder="0.00" oninput="updatePreview()">
                        </div>
                        <small class="text-muted font-size-xs">Applied automatically after due date passes.</small>
                    </div>
                </div>

                {{-- Concession Option --}}
                <div class="form-group mb-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="concession_allowed" name="concession_allowed" value="1" checked onchange="updatePreview()">
                        <label class="custom-control-label font-weight-semibold text-dark" for="concession_allowed">
                            Eligible for Financial Concession & Need-Based Discounts
                        </label>
                    </div>
                    <small class="text-muted font-size-xs d-block ml-4">
                        Allows authorized accountants to grant partial waivers (e.g. Sibling discount, Staff child, Merit scholarship).
                    </small>
                </div>

                {{-- Description / Notes --}}
                <div class="form-group mb-4">
                    <label for="description" class="font-weight-semibold text-dark mb-1">
                        Billing Terms & Parent Guidance Notes
                    </label>
                    <textarea class="form-control lumora-input" value="{{ old('description') }}" name="description" id="description" 
                              rows="3" placeholder="Provide clarity on what this fee includes, refund policy, or banking guidelines..."
                              oninput="updatePreview()">{{ old('description') }}</textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('payments.index') }}" class="btn btn-light font-weight-semibold">
                        Cancel
                    </a>
                    <button type="submit" class="btn font-weight-bold px-4 py-2" style="background: var(--lumora-navy); color: #FFFFFF; border-radius: 8px;">
                        <i class="icon-checkmark4 mr-1"></i> Publish Fee Schedule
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
                    <i class="icon-eye mr-1 text-primary"></i> Live Student Invoice Preview
                </span>
                <span class="badge badge-light border font-weight-bold" id="preview_head_badge" style="color: var(--lumora-navy);">
                    TUITION
                </span>
            </div>

            {{-- Mock Card --}}
            <div class="p-3 bg-white rounded border mb-3 shadow-sm">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold" id="preview_ref">
                            REF: SCH-{{ strtoupper(substr(md5(time()), 0, 8)) }}
                        </div>
                        <h5 class="font-weight-bold mb-1 text-dark" id="preview_title">
                            First Term Tuition Fee 2026/2027
                        </h5>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge badge-light border text-muted" id="preview_class_badge">
                        <i class="icon-users mr-1"></i> All Classes
                    </span>
                    <span class="badge badge-warning text-dark font-weight-semibold" id="preview_due_badge">
                        <i class="icon-calendar mr-1"></i> Due in 30 Days
                    </span>
                </div>

                <div class="p-3 rounded mb-3" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted font-size-sm">Invoice Amount</span>
                        <span class="font-weight-bold font-size-lg text-dark" id="preview_amount" style="font-size: 24px; color: var(--lumora-navy);">
                            $0.00
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 font-size-xs text-muted" id="preview_late_fee_row">
                        <span>Late Penalty</span>
                        <span class="text-danger font-weight-bold" id="preview_late_fee">+$0.00 after due date</span>
                    </div>
                </div>

                <div class="font-size-xs text-muted mb-3" id="preview_desc">
                    Standard academic invoice published for the current academic session.
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center font-size-xs text-muted">
                    <span><i class="icon-shield-check text-success mr-1"></i> Audited Compliance</span>
                    <span id="preview_concession_badge" class="badge badge-success px-2 py-0">Concessions Allowed</span>
                </div>
            </div>

            <div class="p-3 rounded bg-light border font-size-xs text-muted">
                <div class="font-weight-semibold text-dark mb-1">
                    <i class="icon-info22 mr-1 text-primary"></i> Real-World Ledger Generation
                </div>
                Publishing this schedule creates ledger obligations across matching student accounts. Parents and students will immediately view this schedule on their portals and can fulfill payments online or via bank counter.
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

function applyPreset(title, head, amount, daysPlus, lateFee, desc) {
    document.getElementById('title').value = title;
    selectFeeHead(head);
    document.getElementById('amount').value = amount;
    document.getElementById('late_fee').value = lateFee;
    document.getElementById('description').value = desc;
    setDueDatePlus(daysPlus);
    updatePreview();
}

function setDueDatePlus(days) {
    const d = new Date();
    d.setDate(d.getDate() + days);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    document.getElementById('due_date').value = `${yyyy}-${mm}-${dd}`;
    updatePreview();
}

function updatePreview() {
    const title = document.getElementById('title').value || 'New Fee Schedule';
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

// Initial sync
document.addEventListener('DOMContentLoaded', function() {
    updatePreview();
});
</script>

@endsection
