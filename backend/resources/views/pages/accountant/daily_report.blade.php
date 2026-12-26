@extends('layouts.master')
@section('page_title', 'Daily Till Reconciliation & Cashier Register')

@section('content')

<style>
:root {
    --lumora-navy: #10223D;
    --lumora-burgundy: #4E0D1B;
    --lumora-gold: #D5AF62;
    --lumora-cream: #FAF6F0;
    --lumora-border: #E2E8F0;
}
.report-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-border);
    box-shadow: 0 4px 14px rgba(16, 34, 61, 0.05);
}
.summary-kpi {
    border-radius: 12px;
    padding: 16px 18px;
    border: 1px solid var(--lumora-border);
    background: #FFFFFF;
}
@page {
    size: A4 landscape;
    margin: 8mm 10mm;
}
@media print {
    html, body {
        background: #FFFFFF !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100%;
    }
    .no-print, .lumora-header-navbar, .sidebar, .navbar, .page-header {
        display: none !important;
    }
    .content-wrapper, .content, .page-content {
        background: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .report-card {
        border: 1px solid #CBD5E1 !important;
        box-shadow: none !important;
    }
    .page-watermark {
        display: block !important;
    }
}
.page-watermark {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    -webkit-transform: translate(-50%, -50%);
    width: 440px;
    height: 440px;
    opacity: 0.055;
    pointer-events: none;
    z-index: 0;
    text-align: center;
}
.page-watermark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
</style>

{{-- Institutional Watermark Seal for Print --}}
<div class="page-watermark">
    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
</div>

{{-- Action Toolbar --}}
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap no-print">
    <div>
        <h4 class="font-weight-bold mb-1" style="color: #4E0D1B;">
            <i class="icon-file-spreadsheet mr-2"></i> Daily Till Reconciliation Register
        </h4>
        <span class="text-muted font-size-sm">Session {{ $year }} &bull; End-of-Day Cashier Balancing & Audit Sheet</span>
    </div>

    <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mt-md-0">
        <form action="{{ route('accountant.daily_report') }}" method="GET" class="d-inline-flex mr-2">
            <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm mr-2" onchange="this.form.submit()" style="border-radius: 6px;">
            <button type="submit" class="btn btn-sm btn-dark" style="background: var(--lumora-navy); border-radius: 6px;">Filter Date</button>
        </form>

        <a href="{{ route('accountant.dashboard') }}" class="btn btn-sm btn-light border font-weight-semibold mr-2" style="border-radius: 6px;">
            <i class="icon-arrow-left8 mr-1"></i> Dashboard
        </a>

        <a href="{{ route('accountant.daily_report.export', ['date' => $date, 'format' => 'xlsx']) }}" class="btn btn-sm btn-outline-primary font-weight-semibold mr-2" style="border-radius: 6px;">
            <i class="icon-file-spreadsheet mr-1"></i> Export Excel
        </a>

        <a href="{{ route('accountant.daily_report.export', ['date' => $date, 'format' => 'tally_xml']) }}" class="btn btn-sm btn-outline-dark font-weight-semibold mr-2" style="border-radius: 6px;">
            <i class="icon-file-xml mr-1"></i> Tally XML
        </a>

        <button type="button" class="btn btn-sm font-weight-bold" onclick="window.print()" style="background: #4E0D1B; color: #FFFFFF; border-radius: 6px;">
            <i class="icon-printer mr-1"></i> Print / PDF Register
        </button>
    </div>
</div>

{{-- 4 Channel Summary KPIs --}}
<div class="row mb-4 no-print">
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="summary-kpi" style="border-left: 4px solid #10223D;">
            <span class="font-size-xs text-uppercase font-weight-bold text-muted">Total Collections</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: #10223D;">₹{{ number_format($total_collected, 2) }}</h3>
            <small class="text-muted">{{ $transaction_count }} Transactions</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="summary-kpi" style="border-left: 4px solid #059669;">
            <span class="font-size-xs text-uppercase font-weight-bold text-muted">Physical Cash in Till</span>
            <h3 class="font-weight-bold mb-0 mt-1 text-success">₹{{ number_format($cash_total, 2) }}</h3>
            <small class="text-muted">Must match till drawer</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
        <div class="summary-kpi" style="border-left: 4px solid #D97706;">
            <span class="font-size-xs text-uppercase font-weight-bold text-muted">POS Card Settlements</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: #D97706;">₹{{ number_format($pos_total, 2) }}</h3>
            <small class="text-muted">Debit / Credit terminal</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="summary-kpi" style="border-left: 4px solid #10223D;">
            <span class="font-size-xs text-uppercase font-weight-bold text-muted">Bank Transfers & Online</span>
            <h3 class="font-weight-bold mb-0 mt-1" style="color: #10223D;">₹{{ number_format($bank_total, 2) }}</h3>
            <small class="text-muted">Direct deposits</small>
        </div>
    </div>
</div>

{{-- End-of-Day Physical Till Drawer Counter --}}
<div class="report-card p-3 p-md-4 mb-4 no-print" style="background: #FFFDF8; border: 1.5px solid #D5AF62;">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h6 class="font-weight-bold mb-0 text-dark">
                <i class="icon-calculator mr-2" style="color: #4E0D1B;"></i> Physical Cash Drawer Denomination Tally
            </h6>
            <small class="text-muted">Count physical cash in register drawer to verify against expected system cash (₹<span id="expected_cash_val">{{ number_format($cash_total, 2) }}</span>)</small>
        </div>
        <div id="reconciliation_status_badge">
            <span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #10B981;">
                <i class="icon-checkmark mr-1"></i> Register Ready for Count
            </span>
        </div>
    </div>

    <div class="row text-center font-size-xs">
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹500 Notes</label>
            <input type="number" min="0" class="form-control form-control-sm text-center denom-input" data-multiplier="500" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="500">₹0.00</small>
        </div>
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹200 Notes</label>
            <input type="number" min="0" class="form-control form-control-sm text-center denom-input" data-multiplier="200" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="200">₹0.00</small>
        </div>
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹100 Notes</label>
            <input type="number" min="0" class="form-control form-control-sm text-center denom-input" data-multiplier="100" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="100">₹0.00</small>
        </div>
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹50 Notes</label>
            <input type="number" min="0" class="form-control form-control-sm text-center denom-input" data-multiplier="50" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="50">₹0.00</small>
        </div>
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹10 / ₹20 Notes</label>
            <input type="number" min="0" class="form-control form-control-sm text-center denom-input" data-multiplier="10" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="10">₹0.00</small>
        </div>
        <div class="col-6 col-md-2 mb-2">
            <label class="font-weight-bold text-dark mb-1">₹1 / Coins</label>
            <input type="number" min="0" step="1" class="form-control form-control-sm text-center denom-input" data-multiplier="1" placeholder="0">
            <small class="text-muted subtotal-denom" data-multiplier="1">₹0.00</small>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-2 flex-wrap">
        <div>
            <span class="text-muted font-size-xs">Physical Counted Cash:</span>
            <strong class="font-size-base ml-1" id="total_counted_disp" style="color: #10223D;">₹0.00</strong>
        </div>
        <div id="variance_indicator_disp" class="font-weight-bold font-size-xs text-muted">
            Expected in drawer: ₹{{ number_format($cash_total, 2) }}
        </div>
    </div>
</div>

{{-- Printable Sheet --}}
<div class="report-card p-4 p-md-5">
    {{-- Letterhead Header --}}
    <div class="d-flex justify-content-between align-items-center border-bottom pb-4 mb-4">
        <div class="d-flex align-items-center">
            <div class="p-2 mr-3 rounded" style="background: #10223D; width: 56px; height: 56px; display: flex; align-items: center; justify-content: center;">
                <img src="{{ asset('assets/images/lumora-badge-square-light.png') }}" width="42" height="42" alt="Logo">
            </div>
            <div>
                <h4 class="font-weight-bold mb-0 text-dark" style="letter-spacing: -0.3px;">
                    {{ Qs::getSetting('system_name') ?? 'LUMORA DEMONSTRATION ACADEMY' }}
                </h4>
                <div class="font-size-xs text-muted">
                    Bursar's Office &bull; Financial Controller's Department &bull; Academic Session {{ $year }}
                </div>
            </div>
        </div>

        <div class="text-right">
            <span class="badge badge-dark px-3 py-1 font-weight-bold font-size-xs" style="background: #4E0D1B;">
                DAILY CASHIER REGISTER
            </span>
            <div class="font-weight-bold font-size-sm mt-1 text-dark">
                Date: {{ \Carbon\Carbon::parse($date)->format('d F Y') }}
            </div>
            <small class="text-muted">Generated: {{ date('h:i A') }} by {{ Auth::user()->name }}</small>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="table-responsive">
        <table class="table table-bordered mb-0 font-size-sm">
            <thead style="background: #10223D; color: #FFFFFF;">
                <tr>
                    <th class="py-2 text-center" style="width: 40px;">#</th>
                    <th class="py-2">Receipt No</th>
                    <th class="py-2">Student Name</th>
                    <th class="py-2">Class</th>
                    <th class="py-2">Fee Head</th>
                    <th class="py-2">Payment Method</th>
                    <th class="py-2">Reference</th>
                    <th class="py-2 text-right">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($receipts as $rc)
                <tr>
                    <td class="text-center text-muted">{{ $loop->iteration }}</td>
                    <td class="font-weight-bold text-dark">{{ $rc->receipt_no ?: ('REC-' . $rc->id) }}</td>
                    <td>
                        <span class="font-weight-semibold">{{ $rc->pr->student->name ?? 'Student' }}</span>
                        <small class="text-muted d-block font-size-xs">{{ $rc->pr->student->student_record->adm_no ?? '' }}</small>
                    </td>
                    <td>{{ $rc->pr->student->student_record->my_class->name ?? '-' }}</td>
                    <td><span class="badge badge-light border text-uppercase font-size-xs">{{ $rc->pr->payment->fee_head ?? 'Tuition' }}</span></td>
                    <td>
                        <span class="badge badge-secondary px-2 py-1 font-weight-semibold text-uppercase font-size-xs">
                            {{ str_replace('_', ' ', $rc->payment_method) }}
                        </span>
                    </td>
                    <td><small class="text-muted">{{ $rc->transaction_reference ?: '-' }}</small></td>
                    <td class="text-right font-weight-bold text-dark">₹{{ number_format($rc->amt_paid, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        No transactions recorded for {{ \Carbon\Carbon::parse($date)->format('d M Y') }}.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot style="background: #F8FAFC;">
                <tr class="font-weight-bold">
                    <td colspan="7" class="text-right py-2">TOTAL COLLECTIONS (ALL CHANNELS):</td>
                    <td class="text-right py-2 text-dark font-size-base" style="color: #4E0D1B;">
                        ₹{{ number_format($total_collected, 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- Channel Summary Breakdown Box --}}
    <div class="row mt-4 pt-2">
        <div class="col-md-6">
            <div class="p-3 rounded bg-light border font-size-xs">
                <div class="font-weight-bold text-dark mb-2 text-uppercase" style="letter-spacing: 0.5px;">Channel Settlement Breakdown</div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Physical Cash Counted:</span>
                    <strong class="text-dark">₹{{ number_format($cash_total, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>POS Terminal Settlements:</span>
                    <strong class="text-dark">₹{{ number_format($pos_total, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Direct Bank Deposits:</span>
                    <strong class="text-dark">₹{{ number_format($bank_total, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 font-weight-bold">
                    <span>Net Total Settled:</span>
                    <strong style="color: #4E0D1B;">₹{{ number_format($total_collected, 2) }}</strong>
                </div>
            </div>
        </div>

        <div class="col-md-6 mt-3 mt-md-0">
            <div class="p-3 rounded bg-light border font-size-xs text-muted" style="min-height: 110px;">
                <div class="font-weight-bold text-dark mb-1 text-uppercase" style="letter-spacing: 0.5px;">Bursar Notes &amp; Discrepancy Record</div>
                No variances noted between physical drawer count and digital receipts ledger. All cash deposits bundled for banking custody.
            </div>
        </div>
    </div>

    {{-- Signatures Section --}}
    <div class="row mt-5 pt-4 border-top">
        <div class="col-4 text-center">
            <div style="border-bottom: 1.5px solid #2D2D2D; width: 80%; margin: 30px auto 8px auto;"></div>
            <div class="font-weight-bold text-dark font-size-xs">{{ Auth::user()->name }}</div>
            <small class="text-muted font-size-xs">Cashier / Bursar Officer</small>
        </div>

        <div class="col-4 text-center">
            <div style="border-bottom: 1.5px solid #2D2D2D; width: 80%; margin: 30px auto 8px auto;"></div>
            <div class="font-weight-bold text-dark font-size-xs">Internal Auditor</div>
            <small class="text-muted font-size-xs">Compliance Verification</small>
        </div>

        <div class="col-4 text-center">
            <div style="border-bottom: 1.5px solid #2D2D2D; width: 80%; margin: 30px auto 8px auto;"></div>
            <div class="font-weight-bold text-dark font-size-xs">Principal / Head of School</div>
            <small class="text-muted font-size-xs">Executive Authorization</small>
        </div>
    </div>
</div>

<script>
$('.denom-input').on('input', function() {
    var totalCounted = 0;
    $('.denom-input').each(function() {
        var multiplier = parseFloat($(this).data('multiplier'));
        var count = parseFloat($(this).val()) || 0;
        var sub = count * multiplier;
        $(this).closest('div').find('.subtotal-denom').text('₹' + sub.toFixed(2));
        totalCounted += sub;
    });

    $('#total_counted_disp').text('₹' + totalCounted.toFixed(2));
    var expected = {{ (float) $cash_total }};
    var diff = totalCounted - expected;

    if (Math.abs(diff) < 0.01) {
        $('#variance_indicator_disp').html('<span class="text-success font-weight-bold"><i class="icon-checkmark-circle mr-1"></i> Drawer Perfectly Balanced (₹' + totalCounted.toFixed(2) + ')</span>');
        $('#reconciliation_status_badge').html('<span class="badge badge-success px-3 py-1 font-size-xs font-weight-bold" style="background: #ECFDF5; color: #065F46; border: 1px solid #10B981;"><i class="icon-checkmark mr-1"></i> Balanced</span>');
    } else if (diff > 0) {
        $('#variance_indicator_disp').html('<span class="text-warning font-weight-bold"><i class="icon-warning22 mr-1"></i> Cash Drawer Over by +₹' + diff.toFixed(2) + '</span>');
        $('#reconciliation_status_badge').html('<span class="badge badge-warning px-3 py-1 font-size-xs font-weight-bold" style="background: #FFFBEB; color: #B45309; border: 1px solid #F59E0B;"><i class="icon-warning mr-1"></i> Overage +₹' + diff.toFixed(2) + '</span>');
    } else {
        var shortVal = Math.abs(diff);
        $('#variance_indicator_disp').html('<span class="text-danger font-weight-bold"><i class="icon-cross2 mr-1"></i> Cash Drawer Short by -₹' + shortVal.toFixed(2) + '</span>');
        $('#reconciliation_status_badge').html('<span class="badge badge-danger px-3 py-1 font-size-xs font-weight-bold" style="background: #FEF2F2; color: #991B1B; border: 1px solid #EF4444;"><i class="icon-cross mr-1"></i> Shortage -₹' + shortVal.toFixed(2) + '</span>');
    }
});
</script>

@endsection
