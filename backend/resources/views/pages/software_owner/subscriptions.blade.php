@extends('layouts.master')
@section('page_title', 'Subscription Management')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Toast Container for Floating Real-World Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Top Greeting & Header Bar (Matches Teacher Portal) -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Subscription Management
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-calendar mr-1"></i> {{ date('l, M j, Y') }}
                </span>
                Institutional Billing &amp; SaaS Licensing &bull; 
                <span class="badge badge-gold-ring ml-1" style="font-size: 11px;">MRR: ₹{{ number_format($totalMrr,0) }}</span>
                @if($pendingInvoices > 0)
                    <span class="badge ml-1" style="font-size: 11px; background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA;">{{ $pendingInvoices }} Invoices Pending</span>
                @endif
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onclick="document.getElementById('newInvoiceModal').style.display='flex'" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus-circle2 mr-1 text-warning"></i> Record Invoice
            </button>
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Institutional Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-shield-check mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
                <div>
                    <div class="font-weight-bold text-dark font-size-sm">Institutional Licensing &amp; Billing Ledger</div>
                    <div class="font-size-xs text-muted">Tier entitlements, billing cycle verification, automated payment settlements, and verified invoice reconciliation across all client academies.</div>
                </div>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                {{ $invoices->total() }} Invoices Logged
            </span>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Search or Filter:</strong> Find invoices by academy name, invoice #, or ref</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>1-Click Status:</strong> Mark paid or flag overdue with instant ledger update</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;"><strong>Record Invoices:</strong> Dynamic preview calculates tier pricing automatically</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Billing Guide
            </span>
        </div>
    </div>

    <!-- Plan Reference Tiles (Teacher-Cards) -->
    <div class="row mb-4">
        @php
        $plans = [
            ['name'=>'Starter','cap'=>'Up to 599','price'=>2499,'accent'=>'#D5AF62'],
            ['name'=>'Growth','cap'=>'Up to 999','price'=>4999,'accent'=>'#10B981'],
            ['name'=>'Premium','cap'=>'Up to 1,499','price'=>6699,'accent'=>'#762E42'],
            ['name'=>'Mega','cap'=>'Up to 2,499','price'=>8999,'accent'=>'#4E0D1B'],
            ['name'=>'Ultimate','cap'=>'Up to 4,999','price'=>16999,'accent'=>'#10223D'],
            ['name'=>'Enterprise','cap'=>'5,000+','price'=>16999,'accent'=>'#B45309'],
        ];
        @endphp
        @foreach($plans as $p)
        <div class="col-6 col-md-4 col-xl-2 mb-3">
            <div class="teacher-card p-3 text-center h-100">
                <div style="font-size: 11.5px; font-weight: 800; color: {{ $p['accent'] }}; text-transform: uppercase; letter-spacing: 0.6px;">{{ $p['name'] }}</div>
                <div style="font-size: 19px; font-weight: 800; color: #10223D; margin: 4px 0;">₹{{ number_format($p['price'],0) }}<span style="font-size: 10.5px; font-weight: 500; color: #8C7863;">/mo</span></div>
                <div style="font-size: 11px; color: #64748B;">{{ $p['cap'] }} Students</div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Invoices Table Card (Matches Student & Teacher Table Design) -->
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap" style="border-color: #ECE4D8 !important; background: #FAF6F0; gap: 12px;">
            <div class="d-flex align-items-center">
                <i class="icon-file-text2 mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Subscription Billing Ledger
                </h5>
            </div>

            {{-- Filters & Live Instant Search --}}
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <div class="position-relative" style="min-width: 220px;">
                    <i class="icon-search4 position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #8C7863; font-size: 12px;"></i>
                    <input type="text" id="soInvoiceSearchInput" onkeyup="filterSoInvoices()" placeholder="Instant live filter (invoice, school, ref)..." class="form-control" style="padding-left: 32px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 12.5px; height: 36px; background: #FFFFFF;">
                </div>

                <form method="GET" class="d-flex flex-wrap align-items-center" style="gap: 8px; margin: 0;">
                    <select name="status" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 12.5px; height: 36px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="paid" {{ request('status')=='paid'?'selected':'' }}>Paid</option>
                        <option value="pending" {{ request('status')=='pending'?'selected':'' }}>Pending</option>
                        <option value="overdue" {{ request('status')=='overdue'?'selected':'' }}>Overdue</option>
                        <option value="cancelled" {{ request('status')=='cancelled'?'selected':'' }}>Cancelled</option>
                    </select>
                    <select name="plan" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 12.5px; height: 36px; color: #10223D; background: #FFFFFF; font-weight: 500;" onchange="this.form.submit()">
                        <option value="">All Plans</option>
                        @foreach(['starter','growth','premium','mega','ultimate','enterprise'] as $plan)
                        <option value="{{ $plan }}" {{ request('plan')==$plan?'selected':'' }}>{{ ucfirst($plan) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0" id="soInvoicesTable">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Invoice #</th>
                        <th style="padding: 12px 18px;">School</th>
                        <th style="padding: 12px 18px;">Plan</th>
                        <th style="padding: 12px 18px; text-align: right;">Amount</th>
                        <th style="padding: 12px 18px;">Billing Period</th>
                        <th style="padding: 12px 18px;">Status</th>
                        <th style="padding: 12px 18px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                    @php
                    $statusStyles = [
                        'paid'      => ['background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7;'],
                        'pending'   => ['background: #FFFDF8; color: #B45309; border: 1px solid #D5AF62;'],
                        'overdue'   => ['background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA;'],
                        'cancelled' => ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;']
                    ];
                    $ss = $statusStyles[$inv->status] ?? ['background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;'];
                    @endphp
                    <tr class="so-inv-row" data-search="{{ strtolower($inv->invoice_number . ' ' . ($inv->school->name ?? '') . ' ' . $inv->plan . ' ' . ($inv->transaction_ref ?? '') . ' ' . $inv->status) }}">
                        <td style="padding: 14px 18px;">
                            <div class="d-inline-flex align-items-center copy-hover-badge" onclick="copyToClipboard('{{ $inv->invoice_number }}', 'Invoice Number')" title="Click to copy invoice number" style="cursor: pointer;">
                                <span style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $inv->invoice_number }}</span>
                                <i class="icon-copy3 font-size-xs text-muted ml-1"></i>
                            </div>
                            @if($inv->transaction_ref)
                                <div class="copy-hover-badge mt-1" onclick="copyToClipboard('{{ $inv->transaction_ref }}', 'Transaction Reference')" title="Click to copy ref" style="font-size: 11px; color: #8C7863; cursor: pointer;">
                                    Ref: {{ $inv->transaction_ref }} <i class="icon-copy3 font-size-xs text-muted ml-1"></i>
                                </div>
                            @endif
                        </td>
                        <td style="padding: 14px 18px;">
                            <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">{{ $inv->school->name ?? '—' }}</div>
                        </td>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-2 py-1 font-weight-bold" style="background: rgba(213, 175, 98, 0.15); color: #762E42; border: 1px solid rgba(213, 175, 98, 0.3); border-radius: 6px; font-size: 11px; text-transform: capitalize;">
                                {{ $inv->plan }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px; text-align: right; font-size: 14px; font-weight: 800; color: #10223D;">
                            ₹{{ number_format($inv->amount,0) }}
                        </td>
                        <td style="padding: 14px 18px; font-size: 12px; color: #64748B;">
                            {{ $inv->billing_period_start?->format('d M Y') }} &ndash; {{ $inv->billing_period_end?->format('d M Y') }}
                        </td>
                        <td style="padding: 14px 18px;">
                            <span class="badge px-3 py-1 font-weight-bold" style="{{ $ss[0] }} border-radius: 6px; font-size: 11px; text-transform: uppercase;">
                                {{ $inv->status }}
                            </span>
                        </td>
                        <td style="padding: 14px 18px; text-align: right;">
                            <div class="d-inline-flex" style="gap: 6px;">
                                @if($inv->status !== 'paid')
                                <form method="POST" action="{{ route('software_owner.subscriptions.paid', $inv) }}" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-navy-teacher font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px;">
                                        <i class="icon-checkmark2 mr-1 text-warning"></i> Mark Paid
                                    </button>
                                </form>
                                @endif
                                @if($inv->status === 'pending')
                                <form method="POST" action="{{ route('software_owner.subscriptions.overdue', $inv) }}" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-dark font-weight-bold px-2 py-1 shadow-sm" style="border-radius: 6px; font-size: 11.5px; border-color: #FECACA; color: #991B1B; background: #FFF;">
                                        <i class="icon-warning2 mr-1"></i> Overdue
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5" style="color: #8C7863; font-size: 13.5px;">No invoices matching selected filters.</td>
                    </tr>
                    @endforelse

                    {{-- Dynamic Empty Search Match Row --}}
                    <tr id="soNoInvoicesRow" style="display: none;">
                        <td colspan="7" class="text-center py-5">
                            <div style="width: 48px; height: 48px; background: rgba(78, 13, 27, 0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; color: #4E0D1B;">
                                <i class="icon-search4" style="font-size: 20px;"></i>
                            </div>
                            <div style="color: #10223D; font-weight: 700; font-size: 15px; margin-bottom: 4px;">
                                No invoices found matching "<span id="soNoMatchQuery"></span>"
                            </div>
                            <div style="color: #8C7863; font-size: 12.5px; margin-bottom: 12px;">
                                Try checking for typos or searching by school name instead.
                            </div>
                            <button type="button" onclick="clearSoInvoiceSearch()" class="btn btn-sm btn-navy-teacher font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 6px 14px;">
                                <i class="icon-cross2 mr-1"></i> Clear Search
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #ECE4D8 !important; background: #FFFDF8;">
            <div class="font-size-xs text-muted">Showing page {{ $invoices->currentPage() }} of {{ $invoices->lastPage() }}</div>
            <div>{{ $invoices->withQueryString()->links() }}</div>
        </div>
    </div>
</div>

{{-- NEW INVOICE MODAL (Teacher Card Architecture) --}}
<div id="newInvoiceModal" onclick="if(event.target === this) this.style.display='none'" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: center; justify-content: center; background: rgba(16, 34, 61, 0.5); backdrop-filter: blur(8px);">
    <div class="teacher-card lumora-modal-animated shadow-lg" style="width: 100%; max-width: 560px; margin: 16px; border: 1.5px solid #ECE4D8; border-radius: 18px; background: #FFFFFF; overflow: hidden; max-height: 90vh; overflow-y: auto;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom" style="border-color: #ECE4D8 !important; background: #FAF6F0; border-radius: 18px 18px 0 0;">
            <div>
                <span class="text-uppercase font-weight-bold" style="font-size: 10.5px; color: #4E0D1B; letter-spacing: 0.6px;">License Invoicing</span>
                <h4 class="font-weight-bold mb-0" style="color: #10223D; font-size: 17px;">Record Subscription Invoice</h4>
            </div>
            <button type="button" onclick="document.getElementById('newInvoiceModal').style.display='none'" style="background: none; border: none; font-size: 22px; color: #8C7863; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="p-4">
            <form method="POST" action="{{ route('software_owner.subscriptions.invoice') }}">
                @csrf
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Client School Organization</label>
                    <select name="school_id" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                        <option value="">Select a school…</option>
                        @foreach($schools as $sc)
                        <option value="{{ $sc->id }}">{{ $sc->name }} ({{ ucfirst($sc->subscription_plan) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">License Tier</label>
                        <select name="plan" id="soModalPlanSelect" onchange="updateSoInvoicePreview()" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                            @foreach($planPrices as $p => $price)
                            <option value="{{ $p }}" data-price="{{ $price }}">{{ ucfirst($p) }} — ₹{{ number_format($price,0) }}/mo</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Billing Duration</label>
                        <select name="months" id="soModalMonthsSelect" onchange="updateSoInvoicePreview()" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                            @foreach([1,3,6,12,24] as $m)
                            <option value="{{ $m }}">{{ $m }} month{{ $m>1?'s':'' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Live Pricing Preview Banner --}}
                <div class="p-3 mb-3" style="background: #FFFDF8; border-radius: 12px; border: 1.5px solid #D5AF62;">
                    <div class="d-flex justify-content-between font-size-xs text-muted mb-1">
                        <span>Monthly Tier Baseline:</span>
                        <strong class="text-dark" id="soPreviewRate">₹0 / month</strong>
                    </div>
                    <div class="d-flex justify-content-between font-size-xs text-muted mb-1">
                        <span>Billing Duration:</span>
                        <strong class="text-dark" id="soPreviewMonths">1 month</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top" style="border-color: #ECE4D8 !important;">
                        <strong class="text-dark font-size-sm">Auto-Calculated Invoice Total:</strong>
                        <strong style="font-size: 20px; letter-spacing: -0.4px; color: #10223D;" id="soPreviewTotal">₹0</strong>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Payment Method</label>
                        <select name="payment_method" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                            <option value="upi">UPI / Instant Transfer</option>
                            <option value="bank_transfer">Bank Wire / RTGS</option>
                            <option value="card">Credit / Debit Card</option>
                            <option value="cash">Direct Cash</option>
                            <option value="cheque">Institutional Cheque</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Transaction / UTR Ref</label>
                        <input type="text" name="transaction_ref" placeholder="UTR / Reference #" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                    </div>
                </div>
                <div class="mb-3">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Billing Period Start Date</label>
                    <input type="date" name="billing_period_start" value="{{ date('Y-m-d') }}" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; height: 40px;">
                </div>
                <div class="mb-4">
                    <label style="font-size: 12px; font-weight: 700; color: #10223D; display: block; margin-bottom: 6px;">Audit Notes (Optional)</label>
                    <textarea name="notes" rows="2" placeholder="Reconciliation or settlement notes…" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; color: #10223D; resize: none;"></textarea>
                </div>
                <button type="submit" class="btn btn-navy-teacher btn-block" style="padding: 11px; font-size: 13.5px; border-radius: 10px;">
                    <i class="icon-checkmark-circle2 mr-1 text-warning"></i> Record &amp; Mark Paid
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function showLumoraToast(msg) {
        var container = document.getElementById('lumoraToastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'lumora-toast';
        toast.innerHTML = '<i class="icon-checkmark4 text-warning"></i> ' + msg;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function() { toast.remove(); }, 300);
        }, 2600);
    }

    function copyToClipboard(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(function() {
            showLumoraToast(label + ' copied to clipboard');
        }).catch(function() {
            showLumoraToast('Copied: ' + text);
        });
    }

    // Global Escape Key Listener for Modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const m = document.getElementById('newInvoiceModal');
            if (m) m.style.display = 'none';
        }
    });

    function clearSoInvoiceSearch() {
        const input = document.getElementById('soInvoiceSearchInput');
        if (input) {
            input.value = '';
            filterSoInvoices();
        }
    }

    function filterSoInvoices() {
        var q = document.getElementById('soInvoiceSearchInput').value.toLowerCase().trim();
        var rows = document.querySelectorAll('.so-inv-row');
        var visibleCount = 0;

        rows.forEach(function(r) {
            if (!q || (r.dataset.search && r.dataset.search.indexOf(q) !== -1)) {
                r.style.display = '';
                visibleCount++;
            } else {
                r.style.display = 'none';
            }
        });

        var noRow = document.getElementById('soNoInvoicesRow');
        if (noRow) {
            if (visibleCount === 0 && rows.length > 0) {
                noRow.style.display = '';
                var qSpan = document.getElementById('soNoMatchQuery');
                if (qSpan) qSpan.textContent = q;
            } else {
                noRow.style.display = 'none';
            }
        }
    }

    function updateSoInvoicePreview() {
        var planSelect = document.getElementById('soModalPlanSelect');
        var monthsSelect = document.getElementById('soModalMonthsSelect');
        if (!planSelect || !monthsSelect) return;

        var opt = planSelect.options[planSelect.selectedIndex];
        var price = parseFloat(opt.getAttribute('data-price')) || 4999;
        var months = parseInt(monthsSelect.value) || 1;
        var total = price * months;

        document.getElementById('soPreviewRate').innerText = '₹' + price.toLocaleString('en-IN') + ' / mo';
        document.getElementById('soPreviewMonths').innerText = months + ' month' + (months > 1 ? 's' : '');
        document.getElementById('soPreviewTotal').innerText = '₹' + total.toLocaleString('en-IN');
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateSoInvoicePreview();
    });
</script>
@endsection
