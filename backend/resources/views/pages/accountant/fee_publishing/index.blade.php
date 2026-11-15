@extends('layouts.master')
@section('page_title', 'Bursar Term-Wise Fee Publishing Desk')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('accountant.dashboard') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-arrow-left52 mr-1"></i> Bursary Dashboard
        </a>
    </div>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card shadow-sm border-0" style="border-radius: 12px; background: linear-gradient(135deg, #0b1f3a 0%, #17365d 100%); color: #fff;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <div>
                        <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold mb-2">Academic Session: {{ $session }}</span>
                        <h4 class="font-weight-bold mb-1 text-white">Bursar Term Fee Publishing &amp; Automated Parent Dispatch</h4>
                        <p class="mb-0 text-white-50" style="max-width: 780px;">
                            Independently publish individual academic term instalments for parent payment collection. When published, student payables are activated in the Parent Portal and formal notifications are routed directly to the Father's mobile number (with Mother fallback).
                        </p>
                    </div>
                    <div class="text-right mt-3 mt-md-0">
                        <span class="d-block font-size-xs text-uppercase text-white-50">Published Class Structures</span>
                        <span class="h3 font-weight-bold text-white mb-0">{{ $structures->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
        <h6 class="card-title font-weight-bold mb-0 text-dark">
            <i class="icon-paperplane mr-2 text-primary"></i> Term Instalments by Class
        </h6>
        {!! Qs::getPanelOptions() !!}
    </div>

    <div class="card-body p-0">
        @if($structures->isEmpty())
            <div class="p-5 text-center">
                <i class="icon-info22 text-muted" style="font-size: 48px;"></i>
                <h5 class="mt-3 font-weight-bold text-dark">No Published Class Fee Structures Available</h5>
                <p class="text-muted">The School Owner must first finalize and publish the class-wise fee structures before terms can be published for payment.</p>
            </div>
        @else
        <div class="table-responsive">
            <table class="table lumora-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Class</th>
                        <th>Term / Instalment</th>
                        <th>Status</th>
                        <th>Recurring (R)</th>
                        <th>Annual (A)</th>
                        <th>Total Net (₹)</th>
                        <th>Due Date</th>
                        <th class="text-right" style="width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowIdx = 1; @endphp
                    @foreach($structures as $struct)
                        @foreach($struct->instalments as $inst)
                            <tr>
                                <td class="font-weight-semibold text-muted">{{ $rowIdx++ }}</td>
                                <td>
                                    <span class="font-weight-bold text-dark font-size-base">{{ $struct->my_class->name }}</span>
                                    <div class="font-size-xs text-muted">Structure v{{ $struct->version }} &bull; {{ $struct->year }}</div>
                                </td>
                                <td>
                                    <span class="font-weight-bold">{{ $inst->title }}</span>
                                    <div class="font-size-xs text-muted">Term {{ $inst->instalment_number }} of {{ $struct->instalment_count }}</div>
                                </td>
                                <td>
                                    @if($inst->isPublished())
                                        <span class="badge badge-success font-weight-bold px-2 py-1">
                                            <i class="icon-checkmark-circle mr-1"></i> Published
                                        </span>
                                        <div class="font-size-xs text-muted mt-1">{{ $inst->published_at ? $inst->published_at->format('d M Y') : '' }}</div>
                                    @else
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                            <i class="icon-lock mr-1"></i> Unpublished / Draft
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-weight-semibold">₹{{ number_format($inst->recurring_amount, 2) }}</span>
                                </td>
                                <td>
                                    @if((float) $inst->annual_amount > 0)
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                            ₹{{ number_format($inst->annual_amount, 2) }}
                                        </span>
                                    @else
                                        <span class="text-muted font-italic font-size-xs">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-weight-bold font-size-base text-primary">₹{{ number_format($inst->total_amount, 2) }}</span>
                                </td>
                                <td>
                                    @if($inst->due_date)
                                        <span class="font-weight-semibold text-dark">{{ $inst->due_date->format('d M Y') }}</span>
                                        <div class="font-size-xs text-muted">Grace: {{ $inst->grace_period_days }} days &bull; Fine: ₹{{ number_format($inst->late_fee_daily_amount, 2) }}/d</div>
                                    @else
                                        <span class="text-muted font-italic">Not Set</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if(!$inst->isPublished())
                                        <button type="button" class="btn btn-xs btn-primary font-weight-bold" data-toggle="modal" data-target="#modal-publish-{{ $inst->id }}">
                                            <i class="icon-paperplane mr-1"></i> Publish for Payment
                                        </button>
                                    @else
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <a href="{{ route('accountant.fee_instalments.exceptions', $inst->id) }}" class="btn btn-xs btn-outline-warning mr-1" title="View Missing Contacts Exception List">
                                                <i class="icon-warning22 mr-1"></i> Exceptions
                                            </a>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" data-toggle="modal" data-target="#modal-publish-{{ $inst->id }}" title="Update Due Date &amp; Surcharge">
                                                <i class="icon-pencil"></i>
                                            </button>
                                        </div>
                                    @endif

                                    <!-- Publish Modal -->
                                    <div class="modal fade text-left" id="modal-publish-{{ $inst->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-lumora-navy text-white">
                                                    <h6 class="modal-title font-weight-bold text-white">
                                                        <i class="icon-paperplane mr-1"></i> Publish {{ $inst->title }} — {{ $struct->my_class->name }}
                                                    </h6>
                                                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                                                </div>
                                                <form action="{{ route('accountant.fee_instalments.publish', $inst->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body p-4">
                                                        <div class="alert alert-info border-0 mb-3 font-size-xs">
                                                            <i class="icon-info22 mr-1"></i>
                                                            Publishing activates parent portal payments and automatically queues formal WhatsApp notices routed to the <strong>Father's registered number</strong> (with Mother fallback).
                                                        </div>
                                                        <div class="form-group">
                                                            <label class="font-weight-semibold">Payment Due Date <span class="text-danger">*</span></label>
                                                            <input type="date" name="due_date" value="{{ $inst->due_date ? $inst->due_date->toDateString() : now()->addDays(14)->toDateString() }}" required class="form-control">
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-6 form-group">
                                                                <label class="font-weight-semibold">Grace Period (Days)</label>
                                                                <input type="number" min="0" max="60" name="grace_period_days" value="{{ $inst->grace_period_days ?: 0 }}" class="form-control">
                                                            </div>
                                                            <div class="col-md-6 form-group">
                                                                <label class="font-weight-semibold">Daily Late Surcharge (₹)</label>
                                                                <input type="number" step="0.01" min="0" name="late_fee_daily_amount" value="{{ $inst->late_fee_daily_amount ?: 100.00 }}" class="form-control">
                                                            </div>
                                                        </div>
                                                        <div class="p-3 bg-light rounded font-size-sm">
                                                            <div class="d-flex justify-content-between mb-1">
                                                                <span class="text-muted">Recurring Tuition &amp; Levies:</span>
                                                                <span class="font-weight-semibold">₹{{ number_format($inst->recurring_amount, 2) }}</span>
                                                            </div>
                                                            @if((float) $inst->annual_amount > 0)
                                                            <div class="d-flex justify-content-between mb-1">
                                                                <span class="text-muted">Annual Facility &amp; Dev Levies:</span>
                                                                <span class="font-weight-semibold">₹{{ number_format($inst->annual_amount, 2) }}</span>
                                                            </div>
                                                            @endif
                                                            <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                                                <span class="font-weight-bold">Base Term Total:</span>
                                                                <span class="font-weight-bold text-primary font-size-base">₹{{ number_format($inst->total_amount, 2) }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary px-3">
                                                            <i class="icon-paperplane mr-1"></i> Confirm &amp; Publish Term
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
