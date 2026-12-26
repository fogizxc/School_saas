<div class="table-responsive">
    <table class="table table-ledger mb-0">
        <thead>
            <tr>
                <th style="width: 50px;">#</th>
                <th>Fee Head & Description</th>
                <th>Fee Ref</th>
                <th class="text-right">Billed ($)</th>
                <th class="text-right">Concession</th>
                <th class="text-right">Paid ($)</th>
                <th class="text-right">Balance ($)</th>
                <th class="text-center" style="width: 120px;">Status</th>
                <th class="text-right" style="min-width: 180px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $pr)
                @php
                    $head = $pr->payment->fee_head ?? 'tuition';
                    $latestReceipt = $pr->receipt->first();
                @endphp
                <tr>
                    <td class="text-muted font-weight-semibold">{{ $loop->iteration }}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            @if(in_array($head, ['tuition', 'admission']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(16, 34, 61, 0.08); color: #10223D; font-weight: 700;">
                                    {{ strtoupper($head) }}
                                </span>
                            @elseif(in_array($head, ['laboratory', 'technology', 'library']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(79, 70, 229, 0.1); color: #4F46E5; font-weight: 700;">
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(15, 118, 110, 0.1); color: #0F766E; font-weight: 700;">
                                    {{ strtoupper($head) }}
                                </span>
                            @elseif(in_array($head, ['examination']))
                                <span class="badge px-2 py-1 mr-2 font-size-xs" style="background: rgba(217, 119, 6, 0.1); color: #D97706; font-weight: 700;">
                                    EXAM
                                </span>
                            @else
                                <span class="badge px-2 py-1 mr-2 font-size-xs badge-light border text-muted">
                                    {{ strtoupper($head) }}
                                </span>
                            @endif
                            <div>
                                <div class="font-weight-bold text-dark">{{ $pr->payment->title ?? 'Fee Structure' }}</div>
                                <div class="text-muted font-size-xs">Session: {{ $pr->year }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <code class="font-size-xs px-2 py-1 rounded" style="background: #F1F5F9; color: var(--lumora-navy);">
                            {{ $pr->payment->ref_no ?? $pr->ref_no }}
                        </code>
                    </td>
                    <td class="text-right font-weight-semibold text-dark">
                        ${{ number_format($pr->payment->amount ?? 0, 2) }}
                    </td>
                    <td class="text-right">
                        @if($pr->concession_amount > 0)
                            <span class="badge badge-light border font-weight-bold" style="color: var(--indigo-600);">
                                -${{ number_format($pr->concession_amount, 2) }}
                            </span>
                        @else
                            <span class="text-muted font-size-xs">—</span>
                        @endif
                    </td>
                    <td class="text-right font-weight-bold text-success">
                        ${{ number_format($pr->amt_paid, 2) }}
                    </td>
                    <td class="text-right font-weight-bold {{ $pr->balance > 0 ? 'text-danger' : 'text-muted' }}">
                        ${{ number_format($pr->balance, 2) }}
                    </td>
                    <td class="text-center">
                        @if($pr->paid == 1 || $pr->balance <= 0)
                            <span class="badge-status-paid">PAID IN FULL</span>
                        @elseif($pr->amt_paid > 0)
                            <span class="badge-status-partial">PARTIAL</span>
                        @else
                            <span class="badge-status-unpaid">UNPAID</span>
                        @endif
                    </td>
                    <td class="text-right" style="white-space: nowrap;">
                        @if($pr->balance > 0)
                            <button type="button" class="btn btn-sm btn-success font-weight-semibold px-2 py-1 mr-1 font-size-xs" style="border-radius: 6px;" onclick="openCollectModal('{{ $pr->id }}', '{{ addslashes($pr->payment->title ?? 'Fee') }}', '{{ $head }}', '{{ $pr->balance }}')">
                                <i class="icon-cash3 mr-1"></i> Pay Now
                            </button>
                        @endif

                        <button type="button" class="btn btn-sm btn-light border font-size-xs px-2 py-1 mr-1" style="border-radius: 6px;" title="Apply Scholarship / Concession" onclick="openConcessionModal('{{ $pr->id }}', '{{ addslashes($pr->payment->title ?? 'Fee') }}', '{{ $pr->concession_amount }}')">
                            <i class="icon-price-tag text-indigo"></i> Concession
                        </button>

                        @if($latestReceipt)
                            <a href="{{ route('accountant.receipt_voucher', $latestReceipt->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary font-size-xs px-2 py-1" style="border-radius: 6px;" title="View Digital Receipt Voucher">
                                <i class="icon-receipt text-primary"></i> Receipt
                            </a>
                        @elseif($pr->amt_paid > 0)
                            <a href="{{ route('payments.receipts', Qs::hash($pr->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary font-size-xs px-2 py-1" style="border-radius: 6px;">
                                <i class="icon-printer"></i>
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="icon-credit-card icon-2x text-muted mb-2 d-block"></i>
                        No fee structures found for this filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
