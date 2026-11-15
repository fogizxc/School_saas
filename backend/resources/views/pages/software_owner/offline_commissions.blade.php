@extends('layouts.master')
@section('page_title', '1% Offline Fee Platform Revenue Desk')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFEBEE; border-color: #F44336; color: #B71C1C; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> Alert:</span> {{ session('flash_danger') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                1% Offline Fee Processing Revenue
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                SaaS Platform Proprietor Console &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">Billing Month: {{ $month }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <form method="GET" action="{{ route('software_owner.offline_commissions') }}" class="d-flex align-items-center" style="margin: 0;">
                <select name="month" onchange="this.form.submit()" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px; color: #10223D; background: #FFFFFF; font-weight: 600;">
                    @foreach($availableMonths as $m)
                        <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>Month: {{ $m }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-meter-fast mr-1"></i> Command Centre
            </a>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-coins mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Offline Counter Collections Platform Revenue (1.00%)</div>
                    <div class="font-size-xs text-muted">All fees settled offline at school counters (Cash, Physical Cheques, Demand Drafts) accrue 1% platform commission for the Software Owner. Generate monthly bills and reconcile incoming settlements.</div>
                </div>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                Contractual Split: 1.00%
            </span>
        </div>
    </div>

    <!-- Friendly Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm" style="background: #FAF6F0; border-radius: 12px; padding: 12px 18px; border: 1px solid #ECE4D8;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="badge badge-pill badge-primary mr-2" style="background: #10223D;">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Review offline volume processed per institution</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="badge badge-pill badge-primary mr-2" style="background: #10223D;">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click "Generate Bill" to issue the monthly 1% invoice to School Owner</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="badge badge-pill badge-primary mr-2" style="background: #10223D;">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Reconcile incoming bank settlements with instant status audit</span>
                </div>
            </div>
            <span class="badge badge-light px-3 py-1 font-weight-bold text-dark" style="font-size: 11.5px; border: 1px solid #ECE4D8;">
                <i class="icon-stats-growth mr-1 text-success"></i> Platform Revenue Engine
            </span>
        </div>
    </div>

    <!-- 4 TOP KPI STAT CARDS -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                        <i class="icon-cash3" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">All Schools Offline Fee</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">₹{{ number_format($overview['total_all_offline'], 2) }}</div>
                        <div class="text-muted font-size-xs">Total Counter Collections in {{ $month }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #9B7829;">
                        <i class="icon-percent" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Total 1% Commission</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10223D;">₹{{ number_format($overview['total_commission'], 2) }}</div>
                        <div class="text-muted font-size-xs">Software Owner Platform Cut</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(239, 68, 68, 0.1); color: #DC2626;">
                        <i class="icon-hour-glass2" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Total Outstanding Due</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #DC2626;">₹{{ number_format($overview['total_due'], 2) }}</div>
                        <div class="text-muted font-size-xs">Pending collection from schools</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card p-3 h-100 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                        <i class="icon-checkmark-circle" style="font-size: 24px;"></i>
                    </div>
                    <div>
                        <div class="text-muted font-size-xs font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Settled &amp; Reconciled</div>
                        <div class="font-weight-bold" style="font-size: 22px; color: #10B981;">₹{{ number_format($overview['total_paid'], 2) }}</div>
                        <div class="text-muted font-size-xs">Received in Platform Account</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- INSTITUTIONS OVERVIEW BREAKDOWN --}}
    <div class="card mb-4 shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between p-3">
            <h5 class="mb-0 font-weight-bold" style="color: #10223D;">
                <i class="icon-office mr-2 text-primary"></i> Institution-by-Institution Offline Collection Matrix ({{ $month }})
            </h5>
            <span class="badge badge-light border text-muted font-size-xs font-weight-bold">
                {{ count($overview['schools_breakdown']) }} Registered Academies
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size: 13px;">
                    <thead style="background: #FAF6F0; color: #10223D;">
                        <tr>
                            <th class="font-weight-bold">Institution</th>
                            <th class="font-weight-bold text-right">Offline Volume</th>
                            <th class="font-weight-bold text-center">Receipts</th>
                            <th class="font-weight-bold text-right">1% Commission Due</th>
                            <th class="font-weight-bold text-right">Commission Settled</th>
                            <th class="font-weight-bold text-center">Invoice Status</th>
                            <th class="font-weight-bold text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overview['schools_breakdown'] as $row)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $row['school_name'] }}</div>
                                    <span class="badge badge-light text-muted font-size-xs">{{ $row['school_code'] }}</span>
                                </td>
                                <td class="text-right font-weight-semibold text-dark">
                                    ₹{{ number_format($row['offline_collected'], 2) }}
                                </td>
                                <td class="text-center font-weight-semibold text-muted">
                                    {{ $row['receipts_count'] }}
                                </td>
                                <td class="text-right font-weight-bold" style="color: #DC2626;">
                                    ₹{{ number_format($row['commission_due'], 2) }}
                                </td>
                                <td class="text-right font-weight-bold" style="color: #10B981;">
                                    ₹{{ number_format($row['commission_paid'], 2) }}
                                </td>
                                <td class="text-center">
                                    @if($row['invoice_status'] === 'paid')
                                        <span class="badge badge-success px-2 py-1">Paid</span>
                                    @elseif($row['invoice_status'] === 'pending')
                                        <span class="badge badge-warning text-dark px-2 py-1">Invoiced ({{ $row['invoice_number'] }})</span>
                                    @else
                                        <span class="badge badge-light border px-2 py-1 text-muted">Unbilled</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center" style="gap: 6px;">
                                        @if($row['commission_due'] > 0 && (!$row['invoice_number'] || $row['invoice_status'] === 'unbilled'))
                                            <form method="POST" action="{{ route('software_owner.offline_commissions.generate', $row['school_id']) }}">
                                                @csrf
                                                <input type="hidden" name="month" value="{{ $month }}">
                                                <button type="submit" class="btn btn-sm btn-navy-teacher font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px; background: #10223D; color: white;">
                                                    <i class="icon-file-plus mr-1"></i> Issue Bill
                                                </button>
                                            </form>
                                        @elseif($row['invoice_status'] === 'pending')
                                            <span class="badge badge-light border font-size-xs text-muted">Billed</span>
                                        @else
                                            <span class="text-success font-weight-bold font-size-xs"><i class="icon-checkmark2"></i> Settled</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center p-4 text-muted">
                                    No institution records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- PLATFORM INVOICES LEDGER & RECONCILIATION --}}
    <div class="card shadow-sm border-0" style="border-radius: 14px; background: #FFFFFF;">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between p-3">
            <h5 class="mb-0 font-weight-bold" style="color: #10223D;">
                <i class="icon-history mr-2 text-primary"></i> All Platform Offline Commission Invoices
            </h5>
            <span class="badge badge-gold-ring font-size-xs font-weight-bold px-3 py-1">
                Audited Ledger
            </span>
        </div>
        <div class="card-body p-0">
            @if($invoices->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="icon-file-text text-muted mb-2" style="font-size: 36px;"></i>
                    <div class="font-weight-bold">No offline commission invoices generated yet.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size: 13px;">
                        <thead style="background: #FAF6F0; color: #10223D;">
                            <tr>
                                <th class="font-weight-bold">Invoice #</th>
                                <th class="font-weight-bold">Institution</th>
                                <th class="font-weight-bold">Billing Period</th>
                                <th class="font-weight-bold text-right">Offline Collected</th>
                                <th class="font-weight-bold text-right">1% Commission Due</th>
                                <th class="font-weight-bold text-center">Status</th>
                                <th class="font-weight-bold">Settlement Details</th>
                                <th class="font-weight-bold text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $inv)
                                <tr>
                                    <td class="font-weight-semibold">
                                        <i class="icon-file-check mr-1 text-primary"></i> {{ $inv->invoice_number }}
                                    </td>
                                    <td>
                                        <div class="font-weight-semibold">{{ $inv->school->name ?? 'Unknown Academy' }}</div>
                                        <span class="text-muted font-size-xs">{{ $inv->school->code ?? '' }}</span>
                                    </td>
                                    <td class="text-muted">
                                        {{ $inv->billing_period_start ? \Carbon\Carbon::parse($inv->billing_period_start)->format('M Y') : 'N/A' }}
                                    </td>
                                    <td class="text-right font-weight-semibold text-dark">
                                        ₹{{ number_format($inv->offline_fee_collected ?? 0, 2) }}
                                    </td>
                                    <td class="text-right font-weight-bold" style="color: #4E0D1B;">
                                        ₹{{ number_format($inv->amount, 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if($inv->status === 'paid')
                                            <span class="badge badge-success px-2 py-1">Paid</span>
                                        @else
                                            <span class="badge badge-warning text-dark px-2 py-1">Pending</span>
                                        @endif
                                    </td>
                                    <td class="font-size-xs text-muted">
                                        @if($inv->status === 'paid')
                                            <span class="text-success font-weight-bold">{{ $inv->payment_method ? strtoupper($inv->payment_method) : 'SETTLED' }}</span>
                                            @if($inv->transaction_ref)
                                                <br><span class="text-monospace">{{ $inv->transaction_ref }}</span>
                                            @endif
                                            @if($inv->paid_at)
                                                <br>{{ \Carbon\Carbon::parse($inv->paid_at)->format('d M, Y') }}
                                            @endif
                                        @else
                                            <em>Awaiting payment</em>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($inv->status !== 'paid')
                                            <button type="button" class="btn btn-sm btn-outline-success font-weight-bold px-2 py-1" data-toggle="modal" data-target="#reconcileModal_{{ $inv->id }}">
                                                <i class="icon-checkmark2 mr-1"></i> Reconcile
                                            </button>
                                        @else
                                            <span class="badge badge-light border text-success font-size-xs"><i class="icon-checkmark-circle"></i> Closed</span>
                                        @endif
                                    </td>
                                </tr>

                                {{-- RECONCILIATION MODAL --}}
                                <div class="modal fade" id="reconcileModal_{{ $inv->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                        <div class="modal-content" style="border-radius: 14px;">
                                            <form method="POST" action="{{ route('software_owner.offline_commissions.reconcile', $inv->id) }}">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title font-weight-bold" style="color: #10223D;">
                                                        Reconcile Offline Commission #{{ $inv->invoice_number }}
                                                    </h5>
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="p-3 mb-3" style="background: #FAF6F0; border-radius: 10px;">
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span class="text-muted font-size-sm">Institution:</span>
                                                            <span class="font-weight-bold">{{ $inv->school->name ?? 'N/A' }}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span class="text-muted font-size-sm">Total Offline Collected:</span>
                                                            <span class="font-weight-bold">₹{{ number_format($inv->offline_fee_collected ?? 0, 2) }}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <span class="text-muted font-size-sm">1% Commission Due:</span>
                                                            <span class="font-weight-bold text-success font-size-lg">₹{{ number_format($inv->amount, 2) }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="font-weight-bold font-size-sm">Settlement Channel <span class="text-danger">*</span></label>
                                                        <select name="payment_method" class="form-control" required style="border-radius: 8px;">
                                                            <option value="bank_transfer">Direct Bank Transfer / NEFT / IMPS</option>
                                                            <option value="upi">UPI / QR Payment</option>
                                                            <option value="card">Card Payment</option>
                                                            <option value="cash">Direct Cash / Counter Settlement</option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="font-weight-bold font-size-sm">Bank UTR / Reference ID</label>
                                                        <input type="text" name="transaction_ref" class="form-control" placeholder="e.g. UTR-SETTLE-987654" style="border-radius: 8px;">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success font-weight-bold">
                                                        Mark as Settled &amp; Paid
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
