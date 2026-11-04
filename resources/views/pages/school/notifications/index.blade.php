@extends('layouts.master')
@section('page_title', 'WhatsApp Notification Queue & Logs')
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
.lumora-header {
    background: linear-gradient(135deg, #10223D 0%, #1A365D 100%);
    color: #FFFFFF;
    border-radius: 14px;
    padding: 22px 28px;
    margin-bottom: 24px;
    box-shadow: 0 6px 20px rgba(16, 34, 61, 0.12);
}
.lumora-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--lumora-card-border);
    box-shadow: 0 4px 18px rgba(16, 34, 61, 0.04);
}
.kpi-tile {
    border-radius: 12px;
    padding: 18px 20px;
    border: 1px solid var(--lumora-card-border);
    background: #FFFFFF;
    box-shadow: 0 3px 12px rgba(16, 34, 61, 0.03);
    transition: transform 0.15s ease;
}
.kpi-tile:hover {
    transform: translateY(-2px);
}
.filter-pill {
    padding: 7px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none !important;
    display: inline-block;
    transition: all 0.2s ease;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    color: var(--lumora-slate);
    margin-right: 6px;
    margin-bottom: 6px;
}
.filter-pill.active {
    background: var(--lumora-navy);
    color: #FFFFFF;
    border-color: var(--lumora-navy);
    box-shadow: 0 2px 6px rgba(16, 34, 61, 0.2);
}
.filter-pill:hover:not(.active) {
    background: #F8FAFC;
    color: var(--lumora-navy);
}
.wa-chat-bubble {
    background: #DCF8C6;
    border-radius: 8px 8px 8px 0;
    padding: 12px 14px;
    font-size: 13px;
    color: #111;
    position: relative;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}
</style>

{{-- Header Banner --}}
<div class="lumora-header d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <div class="d-flex align-items-center mb-1">
            <span class="badge px-2 py-1 mr-2 font-weight-bold" style="background: rgba(37, 211, 102, 0.25); color: #85F5B0; border: 1px solid #25D366;">
                <i class="icon-bubbles4 mr-1"></i> WHATSAPP GATEWAY
            </span>
            <span class="text-white-50 font-size-sm">Automated Dispatch Engine</span>
        </div>
        <h3 class="font-weight-bold mb-1 text-white">WhatsApp Delivery Queue & Logs</h3>
        <p class="text-white-50 mb-0 font-size-sm">
            Live delivery log of automated payment receipts, offline verification notices, and balance reminder alerts sent to parents.
        </p>
    </div>
    <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
        <a href="{{ route('accountant.dashboard') }}" class="btn btn-outline-light font-weight-semibold mr-2 px-3">
            <i class="icon-arrow-left8 mr-1"></i> Accountant Desk
        </a>
        <a href="{{ route('accountant.verifications') }}" class="btn font-weight-semibold px-3" style="background: var(--lumora-gold); color: var(--lumora-navy);">
            <i class="icon-shield-check mr-1"></i> Verification Queue
        </a>
    </div>
</div>

{{-- KPI Metric Tiles --}}
<div class="row mb-4">
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="kpi-tile" style="border-left: 4px solid #25D366;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="font-size-xs text-uppercase font-weight-bold text-muted" style="letter-spacing: 0.5px;">Delivered Receipts</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color: #1E7E34;">{{ number_format($sent_count) }}</h3>
                    <small class="text-muted"><i class="icon-checkmark-circle text-success mr-1"></i> Verified on Parent Handsets</small>
                </div>
                <div class="rounded-circle p-3" style="background: rgba(37, 211, 102, 0.12);">
                    <i class="icon-checkmark4 icon-2x" style="color: #25D366;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-3 mb-md-0">
        <div class="kpi-tile" style="border-left: 4px solid #F59E0B;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="font-size-xs text-uppercase font-weight-bold text-muted" style="letter-spacing: 0.5px;">Awaiting Dispatch</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color: #B45309;">{{ number_format($queued_count) }}</h3>
                    <small class="text-muted"><i class="icon-hour-glass2 text-warning mr-1"></i> Queued in Gateway Buffer</small>
                </div>
                <div class="rounded-circle p-3" style="background: rgba(245, 158, 11, 0.12);">
                    <i class="icon-hour-glass2 icon-2x" style="color: #F59E0B;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi-tile" style="border-left: 4px solid #EF4444;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="font-size-xs text-uppercase font-weight-bold text-muted" style="letter-spacing: 0.5px;">Delivery Failures</span>
                    <h3 class="font-weight-bold mb-0 mt-1" style="color: #B91C1C;">{{ number_format($failed_count) }}</h3>
                    <small class="text-muted"><i class="icon-warning2 text-danger mr-1"></i> Retryable via 1-Click Action</small>
                </div>
                <div class="rounded-circle p-3" style="background: rgba(239, 68, 68, 0.12);">
                    <i class="icon-warning2 icon-2x" style="color: #EF4444;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Main Card with Filters & Table --}}
<div class="lumora-card mb-4">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: #FAFBFD;">
        {{-- Filter Pills --}}
        <div class="d-flex flex-wrap align-items-center">
            @php $currentStatus = request('status'); @endphp
            <a href="{{ route('notifications.index', array_merge(request()->except(['status', 'page']), [])) }}" 
               class="filter-pill {{ empty($currentStatus) ? 'active' : '' }}">
                All Logs ({{ $sent_count + $queued_count + $failed_count }})
            </a>
            <a href="{{ route('notifications.index', array_merge(request()->except(['page']), ['status' => 'sent'])) }}" 
               class="filter-pill {{ $currentStatus === 'sent' ? 'active' : '' }}">
                <i class="icon-checkmark3 mr-1 text-success"></i> Delivered ({{ $sent_count }})
            </a>
            <a href="{{ route('notifications.index', array_merge(request()->except(['page']), ['status' => 'queued'])) }}" 
               class="filter-pill {{ $currentStatus === 'queued' ? 'active' : '' }}">
                <i class="icon-hour-glass2 mr-1 text-warning"></i> Queued ({{ $queued_count }})
            </a>
            <a href="{{ route('notifications.index', array_merge(request()->except(['page']), ['status' => 'failed'])) }}" 
               class="filter-pill {{ $currentStatus === 'failed' ? 'active' : '' }}">
                <i class="icon-cross2 mr-1 text-danger"></i> Failed ({{ $failed_count }})
            </a>
        </div>

        {{-- Search & Template Filter --}}
        <form action="{{ route('notifications.index') }}" method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="mr-2">
                <select name="template" class="form-control form-control-sm" onchange="this.form.submit()" style="border-radius: 6px;">
                    <option value="">All Templates</option>
                    <option value="fee_receipt_issued" {{ request('template') == 'fee_receipt_issued' ? 'selected' : '' }}>Fee Receipt Issued</option>
                    <option value="offline_payment_verified" {{ request('template') == 'offline_payment_verified' ? 'selected' : '' }}>Offline Verified</option>
                    <option value="fee_due_reminder" {{ request('template') == 'fee_due_reminder' ? 'selected' : '' }}>Fee Due Reminder</option>
                </select>
            </div>
            <div class="mr-2">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search phone, recipient..." style="border-radius: 6px; min-width: 180px;">
            </div>
            <button type="submit" class="btn btn-sm font-weight-semibold" style="background: var(--lumora-navy); color: #fff; border-radius: 6px;">
                <i class="icon-search4"></i>
            </button>
            @if(request('search') || request('template'))
                <a href="{{ route('notifications.index', ['status' => request('status')]) }}" class="btn btn-sm btn-light border ml-1" title="Reset Filters" style="border-radius: 6px;">
                    <i class="icon-reset"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead style="background: #F8FAFC; color: var(--lumora-slate); font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.5px;">
                <tr>
                    <th class="py-3 px-3">#</th>
                    <th class="py-3">Recipient Parent</th>
                    <th class="py-3">Event Template</th>
                    <th class="py-3">Message Preview</th>
                    <th class="py-3">Delivery Status</th>
                    <th class="py-3 text-center">Retries</th>
                    <th class="py-3">Timestamp</th>
                    <th class="py-3 text-right px-3">Action</th>
                </tr>
            </thead>
            <tbody style="font-size: 13.5px;">
                @forelse($notifications as $notif)
                <tr>
                    <td class="px-3 text-muted">{{ $loop->iteration }}</td>
                    <td>
                        <div class="font-weight-bold" style="color: var(--lumora-navy);">{{ $notif->recipient_name ?? 'Parent / Guardian' }}</div>
                        <small class="text-muted"><i class="icon-phone2 font-size-xs mr-1 text-success"></i> {{ $notif->recipient_phone }}</small>
                    </td>
                    <td>
                        @php
                            $tplLabels = [
                                'fee_receipt_issued' => ['label' => 'RECEIPT ISSUED', 'class' => 'badge-success'],
                                'offline_payment_verified' => ['label' => 'SLIP VERIFIED', 'class' => 'badge-primary'],
                                'fee_due_reminder' => ['label' => 'DUE REMINDER', 'class' => 'badge-warning text-dark'],
                            ];
                            $meta = $tplLabels[$notif->template_name] ?? ['label' => strtoupper(str_replace('_', ' ', $notif->template_name)), 'class' => 'badge-light border'];
                        @endphp
                        <span class="badge {{ $meta['class'] }} px-2 py-1 font-weight-bold font-size-xs">
                            {{ $meta['label'] }}
                        </span>
                    </td>
                    <td>
                        <div class="text-muted font-size-xs" style="max-width: 320px; line-height: 1.4;">
                            {{ \Illuminate\Support\Str::limit($notif->message_body, 120) }}
                        </div>
                        <button type="button" class="btn btn-link p-0 font-size-xs font-weight-semibold text-primary mt-1" 
                                onclick="viewMessageModal('{{ addslashes($notif->recipient_name ?? 'Parent') }}', '{{ $notif->recipient_phone }}', '{{ addslashes(str_replace(["\r", "\n"], [' ', '\n'], $notif->message_body)) }}', '{{ $notif->status }}')">
                            <i class="icon-bubbles mr-1"></i> View Full Chat
                        </button>
                    </td>
                    <td>
                        @if($notif->status === 'sent')
                            <span class="badge badge-success px-2 py-1" style="background: #25D366; font-size: 11px;">
                                <i class="icon-checkmark mr-1"></i> DELIVERED
                            </span>
                        @elseif($notif->status === 'queued')
                            <span class="badge badge-warning text-dark px-2 py-1" style="font-size: 11px;">
                                <i class="icon-hour-glass2 mr-1"></i> QUEUED
                            </span>
                        @else
                            <span class="badge badge-danger px-2 py-1" style="font-size: 11px;">
                                <i class="icon-cross mr-1"></i> FAILED
                            </span>
                            @if($notif->error_message)
                                <small class="text-danger d-block font-size-xs mt-1">{{ \Illuminate\Support\Str::limit($notif->error_message, 40) }}</small>
                            @endif
                        @endif
                    </td>
                    <td class="text-center font-weight-bold text-dark">{{ $notif->attempts }}</td>
                    <td>
                        <div class="font-size-xs text-dark font-weight-semibold">
                            {{ $notif->sent_at ? \Carbon\Carbon::parse($notif->sent_at)->format('d M Y') : ($notif->created_at ? \Carbon\Carbon::parse($notif->created_at)->format('d M Y') : '-') }}
                        </div>
                        <small class="text-muted">
                            {{ $notif->sent_at ? \Carbon\Carbon::parse($notif->sent_at)->format('h:i A') : ($notif->created_at ? \Carbon\Carbon::parse($notif->created_at)->format('h:i A') : '') }}
                        </small>
                    </td>
                    <td class="text-right px-3">
                        @if($notif->status === 'failed')
                            <form action="{{ route('notifications.retry', $notif->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold px-2 py-1" title="Retry Delivery">
                                    <i class="icon-redo2 mr-1"></i> Retry
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-sm btn-light border px-2 py-1 text-muted" 
                                    onclick="viewMessageModal('{{ addslashes($notif->recipient_name ?? 'Parent') }}', '{{ $notif->recipient_phone }}', '{{ addslashes(str_replace(["\r", "\n"], [' ', '\n'], $notif->message_body)) }}', '{{ $notif->status }}')"
                                    title="View Message">
                                <i class="icon-eye font-size-xs"></i>
                            </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="icon-bubbles4 icon-3x text-muted mb-2 d-block opacity-50"></i>
                        <h6 class="font-weight-semibold mb-1">No Notification Logs Found</h6>
                        <p class="font-size-xs mb-0">Automated WhatsApp messages are created when fee receipts are issued or offline slips verified.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($notifications->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        <div class="d-flex justify-content-end">
            {{ $notifications->appends(request()->query())->links() }}
        </div>
    </div>
    @endif
</div>

{{-- Message View Modal --}}
<div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header py-3" style="background: #075E54; color: #FFFFFF;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white text-dark p-2 mr-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="icon-bubbles4 text-success font-size-sm"></i>
                    </div>
                    <div>
                        <h6 class="modal-title font-weight-bold mb-0 text-white" id="modalRecipient">WhatsApp Message</h6>
                        <small class="text-white-50" id="modalPhone">+000 000 000</small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" style="background: #E5DDD5; min-height: 200px;">
                <div class="wa-chat-bubble" id="modalBody">
                    ...
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light">
                <button type="button" class="btn btn-secondary font-weight-semibold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewMessageModal(name, phone, body, status) {
    document.getElementById('modalRecipient').innerText = name;
    document.getElementById('modalPhone').innerText = phone;
    document.getElementById('modalBody').innerText = body.replace(/\\n/g, '\n');
    $('#messageModal').modal('show');
}
</script>

@endsection
