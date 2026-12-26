@extends('layouts.master')
@section('page_title', 'Staff HR Payroll & Salary Slips')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-cash3 mr-2 text-primary"></i> Staff Payroll &amp; Salary Management
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Configure monthly pay structures, auto-calculate attendance deductions, settle disbursements into School Expenses, and issue PDF salary slips.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="GET" action="{{ route('erp.payroll.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                <input type="month" name="month_year" value="{{ $monthYear }}" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-dark">Switch Month</button>
            </form>
            <a href="{{ route('erp.payroll.export', ['month_year' => $monthYear, 'format' => 'xlsx']) }}" class="btn btn-sm btn-outline-primary font-weight-semibold">
                <i class="icon-file-spreadsheet mr-1"></i> Export Register (.xlsx)
            </a>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="row mb-4">
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Active Pay Profiles</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $configuredCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Out of {{ $staffMembers->count() }} staff</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Monthly Payroll ({{ $monthYear }})</span>
                <h3 class="font-weight-bold text-primary mt-2 mb-0 font-monospace">₹{{ number_format($totalNetOutflow, 2) }}</h3>
                <div class="font-size-xs text-muted mt-1">{{ $payslips->count() }} payslip(s) generated</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Disbursed / Paid</span>
                <h3 class="font-weight-bold text-success mt-2 mb-0">{{ $paidCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Auto-logged to Expenses</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Pending Settlement</span>
                <h3 class="font-weight-bold text-danger mt-2 mb-0">{{ $pendingCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Awaiting payout confirmation</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        {{-- Configure Staff Salary Structure --}}
        <div class="col-lg-8 mb-4 mb-lg-0">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Save / Update Staff Salary Structure</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('erp.payroll.structure.save') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Staff Member *</label>
                                <select name="user_id" required class="form-control form-control-sm">
                                    <option value="">Choose faculty or staff...</option>
                                    @foreach($staffMembers as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ ucwords(str_replace('_', ' ', $st->user_type)) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Basic Salary (₹) *</label>
                                <input type="number" name="basic_salary" required min="0" step="0.01" class="form-control form-control-sm" placeholder="25000">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">HRA (₹)</label>
                                <input type="number" name="hra" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">DA (₹)</label>
                                <input type="number" name="da" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Travel Allowance (₹)</label>
                                <input type="number" name="ta" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">PF Deduction (₹)</label>
                                <input type="number" name="pf_deduction" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">TDS Deduction (₹)</label>
                                <input type="number" name="tds_deduction" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">ESI Deduction (₹)</label>
                                <input type="number" name="esi_deduction" min="0" step="0.01" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Annual Paid Leave Quota (Days)</label>
                                <input type="number" name="annual_paid_leave_quota" min="0" max="60" value="12" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Bank Account No</label>
                                <input type="text" name="bank_account_no" class="form-control form-control-sm" placeholder="Optional for salary slip">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">IFSC Code</label>
                                <input type="text" name="ifsc_code" class="form-control form-control-sm text-uppercase" placeholder="e.g. HDFC0001234">
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">Save Salary Structure</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Run Monthly Payroll --}}
        <div class="col-lg-4">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Generate Monthly Payroll</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('erp.payroll.generate') }}">
                        @csrf
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Payroll Month *</label>
                            <input type="month" name="month_year" value="{{ $monthYear }}" required class="form-control form-control-sm">
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Working Days in Month</label>
                            <input type="number" name="working_days" value="26" min="1" max="31" class="form-control form-control-sm">
                        </div>
                        <p class="font-size-xs text-muted mb-3">
                            Tracks attendance across all staff cadres: <code>on_leave</code> draws from remaining annual Paid Leave quota first, while unapproved <code>absent</code> days or excess leave deduct prorated pay. Skips already-generated slips.
                        </p>
                        <button type="submit" class="btn btn-dark btn-sm btn-block font-weight-semibold">
                            Run Payroll For {{ $monthYear }}
                        </button>
                    </form>
                    <hr class="my-3">
                    <form method="POST" action="{{ route('erp.payroll.attendance.mark') }}">
                        @csrf
                        <h6 class="font-weight-bold text-dark font-size-xs text-uppercase mb-2">Log Staff Attendance (All Roles)</h6>
                        <div class="form-group mb-2">
                            <select name="user_id" required class="form-control form-control-sm">
                                <option value="">Select staff member...</option>
                                @foreach($staffMembers as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }} ({{ ucwords(str_replace('_', ' ', $st->user_type)) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-row mb-2">
                            <div class="col-6">
                                <input type="date" name="attendance_date" value="{{ now()->toDateString() }}" required class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <select name="status" class="form-control form-control-sm">
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="on_leave">On Leave</option>
                                    <option value="late">Late</option>
                                    <option value="half_day">Half Day</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-secondary btn-sm btn-block font-weight-semibold">Save Attendance Mark</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Generated Payslips Register --}}
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Payslips For {{ $monthYear }}</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Payslip No</th>
                        <th>Staff Member</th>
                        <th>Attendance</th>
                        <th>Basic + Allowances</th>
                        <th>Deductions</th>
                        <th>Net Pay</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payslips as $slip)
                        <tr>
                            <td class="font-monospace font-size-xs font-weight-bold text-dark">{{ $slip->payslip_no }}</td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $slip->staff?->name ?? 'Staff' }}</div>
                                <div class="font-size-xs text-muted">{{ ucwords(str_replace('_', ' ', $slip->staff?->user_type ?? 'staff')) }}</div>
                            </td>
                            <td class="font-size-xs">
                                {{ max(0, $slip->working_days - $slip->absent_days) }} / {{ $slip->working_days }} days
                                <div class="text-muted">Paid Leave: {{ $slip->paid_leave_days_used ?? 0 }} | Unpaid Abs: {{ $slip->unpaid_absent_days ?? 0 }}</div>
                            </td>
                            <td class="font-monospace font-size-sm">₹{{ number_format((float) $slip->basic_salary + (float) $slip->allowances, 2) }}</td>
                            <td class="font-monospace font-size-sm text-danger">₹{{ number_format((float) $slip->deductions, 2) }}</td>
                            <td class="font-monospace font-weight-bold text-dark">₹{{ number_format((float) $slip->net_salary, 2) }}</td>
                            <td>
                                @if($slip->payment_status === 'paid')
                                    <span class="badge badge-success font-size-xs">Paid ({{ $slip->payment_mode }})</span>
                                @else
                                    <span class="badge badge-warning font-size-xs">Pending</span>
                                @endif
                            </td>
                            <td class="text-right" style="white-space: nowrap;">
                                <a href="{{ route('erp.payroll.payslip.pdf', $slip->id) }}" class="btn btn-xs btn-light border mr-1">PDF Slip</a>
                                @if($slip->payment_status !== 'paid')
                                    <form method="POST" action="{{ route('erp.payroll.mark_paid', $slip->id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="payment_mode" value="Bank Transfer">
                                        <button type="submit" class="btn btn-xs btn-success font-weight-semibold">Mark Paid</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No payslips generated for {{ $monthYear }} yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Configured Salary Structures Overview --}}
    <div class="card border shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Staff Salary Matrix</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Staff</th>
                        <th>Role</th>
                        <th>Basic</th>
                        <th>Allowances</th>
                        <th>Fixed Deductions</th>
                        <th>Estimated Net</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffMembers as $st)
                        @php $str = $structures->get($st->id); @endphp
                        <tr>
                            <td class="font-weight-semibold text-dark">{{ $st->name }}</td>
                            <td class="font-size-xs text-muted">{{ ucwords(str_replace('_', ' ', $st->user_type)) }}</td>
                            @if($str)
                                <td class="font-monospace font-size-xs">₹{{ number_format((float) $str->basic_salary, 2) }}</td>
                                <td class="font-monospace font-size-xs">₹{{ number_format($str->allowancesTotal(), 2) }}</td>
                                <td class="font-monospace font-size-xs text-danger">₹{{ number_format($str->monthlyDeductions(), 2) }}</td>
                                <td class="font-monospace font-weight-bold">₹{{ number_format(max(0, $str->grossSalary() - $str->monthlyDeductions()), 2) }}</td>
                            @else
                                <td colspan="4" class="font-size-xs text-muted">Not configured yet</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
