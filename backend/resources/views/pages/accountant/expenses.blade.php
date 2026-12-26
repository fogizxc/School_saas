@extends('layouts.master')
@section('page_title', 'Institutional Expenses & Petty Cash Ledger')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-coin-dollar mr-2 text-danger"></i> School Expenses &amp; Petty Cash Ledger
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Record utilities, vendor disbursements, academic supplies, maintenance, and facility operating expenses.
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <a href="{{ route('accountant.expenses.export', ['category' => request('category'), 'format' => 'xlsx']) }}" class="btn btn-outline-primary font-weight-semibold" style="border-radius: 8px;">
                <i class="icon-file-spreadsheet mr-1"></i> Export Excel
            </a>
            <a href="{{ route('accountant.dashboard') }}" class="btn btn-light border font-weight-semibold" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Bursar Dashboard
            </a>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Total Logged Expenses</span>
                <h3 class="font-weight-bold text-danger mt-2 mb-0 font-monospace">&#8377;{{ number_format($totalExpenses, 2) }}</h3>
                <div class="font-size-xs text-muted mt-1">{{ $expenseCount }} total voucher(s)</div>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">This Month Outflow</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0 font-monospace">&#8377;{{ number_format($monthlyExpenses, 2) }}</h3>
                <div class="font-size-xs text-muted mt-1">{{ now()->format('F Y') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm p-3 h-100" style="border-radius: 12px;">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Filter By Category</span>
                <form method="GET" action="{{ route('accountant.expenses') }}" class="mt-2 d-flex" style="gap: 6px;">
                    <select name="category" class="form-control form-control-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Record Expense Form --}}
    <div class="card border shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Record New Institutional Expense</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('accountant.expenses.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Category *</label>
                        <select name="category" required class="form-control form-control-sm">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Expense Title / Description *</label>
                        <input type="text" name="title" required placeholder="e.g. Monthly Electricity Utility Bill" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Vendor / Payee</label>
                        <input type="text" name="vendor_name" placeholder="e.g. BSES Power / Lab Supplies" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Amount (&#8377;) *</label>
                        <input type="number" name="amount" required min="1" step="0.01" placeholder="2500" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row align-items-end">
                    <div class="col-md-3 form-group mb-2 mb-md-0">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Expense Date *</label>
                        <input type="date" name="expense_date" required value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 form-group mb-2 mb-md-0">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Payment Mode *</label>
                        <select name="payment_method" required class="form-control form-control-sm">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cash">Petty Cash</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-2 mb-md-0">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Invoice / Voucher Ref</label>
                        <input type="text" name="reference_no" placeholder="e.g. INV-8901" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 text-right">
                        <button type="submit" class="btn btn-dark font-weight-bold px-4" style="border-radius: 8px;">
                            <i class="icon-plus3 mr-1"></i> Record Expense Voucher
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Expense Ledger Table --}}
    <div class="card border shadow-sm overflow-hidden" style="border-radius: 12px;">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
                <thead style="background: #F8FAFC; color: #475569;">
                    <tr>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Title &amp; Notes</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Vendor</th>
                        <th class="py-3 px-4">Mode / Ref</th>
                        <th class="py-3 px-4 text-right">Amount (&#8377;)</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                        <tr>
                            <td class="py-3 px-4 text-muted">{{ $exp->expense_date ? $exp->expense_date->format('d M Y') : '-' }}</td>
                            <td class="py-3 px-4">
                                <div class="font-weight-semibold text-dark">{{ $exp->title }}</div>
                                @if($exp->notes)
                                    <div class="font-size-xs text-muted">{{ $exp->notes }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4"><span class="badge badge-light border">{{ $exp->category }}</span></td>
                            <td class="py-3 px-4 text-muted">{{ $exp->vendor_name ?: '—' }}</td>
                            <td class="py-3 px-4 text-muted font-size-xs">
                                {{ strtoupper(str_replace('_', ' ', $exp->payment_method)) }}
                                @if($exp->reference_no) &bull; {{ $exp->reference_no }} @endif
                            </td>
                            <td class="py-3 px-4 text-right font-weight-bold text-danger font-monospace">&#8377;{{ number_format((float) $exp->amount, 2) }}</td>
                            <td class="py-3 px-4 text-right">
                                <form method="POST" action="{{ route('accountant.expenses.destroy', $exp->id) }}" onsubmit="return confirm('Delete this expense entry?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="icon-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No expenses logged yet. Use the form above to record institutional expenses.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
            <div class="p-3 px-4 border-top">{{ $expenses->links() }}</div>
        @endif
    </div>
</div>
@endsection
