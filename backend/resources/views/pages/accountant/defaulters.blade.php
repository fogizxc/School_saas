@extends('layouts.master')
@section('page_title', 'Fee Defaulters & Sibling Concession Desk')

@section('content')
<div class="row mb-4">
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #10223D; color: #fff; border-radius: 12px;">
            <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Total Overdue Fees</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-warning">₹{{ number_format($total_overdue, 2) }}</div>
            <div class="font-size-xs text-white-50 mt-1">Pending recovery across active term</div>
        </div>
    </div>
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E5E7EB; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Delinquent Scholars</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-danger">{{ $defaulters_count }}</div>
            <div class="font-size-xs text-muted mt-1">Accounts with overdue balance &gt; 30 days</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm text-center border-0" style="background: #ffffff; border: 1px solid #E5E7EB; border-radius: 12px;">
            <div class="font-size-xs text-muted text-uppercase font-weight-bold">Family / Sibling Network</div>
            <div class="font-size-2xl font-weight-bold mt-1 text-success">{{ $sibling_groups_count }}</div>
            <div class="font-size-xs text-muted mt-1">Multi-child families qualifying for sibling discounts</div>
        </div>
    </div>
</div>

<div class="card shadow-sm" style="border-radius: 14px; border: 1px solid #E5E7EB;">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap" style="padding: 18px 24px; gap: 12px;">
        <div>
            <h5 class="mb-0 font-weight-bold text-dark">
                <i class="icon-cash3 mr-1 text-danger"></i> Tuition Defaulters Ledger & Recovery Command
            </h5>
            <span class="font-size-xs text-muted">Automated dunning reminders and family sibling discount engine</span>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('accountant.defaulters.export', ['format' => 'xlsx']) }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                <i class="icon-file-spreadsheet mr-1"></i> Export Excel
            </a>
            <a href="{{ route('accountant.defaulters.demand_notices_pdf') }}" class="btn btn-sm btn-dark font-weight-bold">
                <i class="icon-file-pdf mr-1"></i> Batch Demand Notices (PDF)
            </a>
            {{-- Sibling Concession Engine Trigger --}}
            <form method="POST" action="{{ route('accountant.sibling_concession') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-success font-weight-bold" onclick="return confirm('Execute automated 15% Sibling Discount concession for all qualifying second/third children?');">
                    <i class="icon-users4 mr-1"></i> Run Sibling Discount Engine
                </button>
            </form>

            {{-- Bulk WhatsApp Reminders --}}
            <form method="POST" action="{{ route('accountant.send_bulk_reminders') }}">
                @csrf
                <input type="hidden" name="my_class_id" value="all">
                <button type="submit" class="btn btn-sm btn-danger font-weight-bold">
                    <i class="icon-bubbles mr-1"></i> Batch WhatsApp Reminders
                </button>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Scholar Name</th>
                        <th>Adm No</th>
                        <th>Class & Section</th>
                        <th>Guardian Contact</th>
                        <th>Overdue Balance</th>
                        <th>Aging</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($defaulters as $idx => $d)
                    @php
                        $stUser = $d->student;
                        $stRecord = $stUser?->student_record;
                        $stName = $stUser?->name ?? 'Scholar';
                        $stAdm = $stRecord?->adm_no ?? ($stUser?->username ?? 'N/A');
                        $stClass = $stRecord?->my_class?->name ?? 'Class';
                        $stSection = $stRecord?->section?->name ?? 'A';
                        $parentName = $stRecord?->my_parent?->name ?? 'Parent';
                        $parentPhone = $stRecord?->my_parent?->phone ?? '+91 (Notified)';
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-weight-bold text-dark">
                            {{ $stName }}
                        </td>
                        <td><span class="badge badge-light border">{{ $stAdm }}</span></td>
                        <td>{{ $stClass }} - {{ $stSection }}</td>
                        <td>
                            <div class="font-weight-semibold">{{ $parentName }}</div>
                            <div class="font-size-xs text-muted">{{ $parentPhone }}</div>
                        </td>
                        <td class="font-weight-bold text-danger font-size-base">
                            ₹{{ number_format($d->balance, 2) }}
                        </td>
                        <td>
                            <span class="badge badge-warning px-2 py-1 font-size-xs">30+ Days</span>
                        </td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('accountant.send_single_reminder', $d->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Send Direct WhatsApp Slip">
                                    <i class="icon-envelop2"></i> Remind
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="icon-checkmark-circle text-success font-size-2xl d-block mb-2"></i>
                            Excellent! Zero delinquent student accounts found. All accounts in good standing.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
