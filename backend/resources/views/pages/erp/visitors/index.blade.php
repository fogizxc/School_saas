@extends('layouts.master')
@section('page_title', 'Campus Visitor Gate Log & Pass Verification')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-shield-check mr-2 text-primary"></i> Campus Visitor Gate Log &amp; Pass Desk
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Log campus visitors with scannable gate badges and verify daily student pickup pass tokens.
            </p>
        </div>
    </div>

    {{-- KPI Row --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Currently On Campus</span>
                <h3 class="font-weight-bold text-primary mt-2 mb-0">{{ $activeCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Visitors pending checkout</div>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Checked In Today</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $todayCount }}</h3>
                <div class="font-size-xs text-muted mt-1">{{ now()->format('d M Y') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Total Logged Visits</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $totalCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Historical school gate ledger</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        {{-- Gate Token & Barcode Verifier --}}
        <div class="col-lg-5 mb-4 mb-lg-0">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Verify Pickup Pass, Visitor Pass or Student ID</h5>
                </div>
                <div class="card-body p-4">
                    <form method="GET" action="{{ route('erp.visitors.index') }}">
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Scan Barcode or Enter Code</label>
                            <div class="input-group">
                                <input type="text" name="verify_token" value="{{ $verifyToken }}" class="form-control font-monospace" placeholder="LUM-PASS-... / VIS-... / Adm No">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-dark font-weight-semibold">Verify</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    @if($verification)
                        <div class="alert {{ $verification['valid'] ? 'alert-success' : 'alert-danger' }} mb-0">
                            <div class="font-size-xs text-uppercase font-weight-bold">{{ $verification['type'] }} &bull; {{ $verification['valid'] ? 'VALID' : 'REJECTED' }}</div>
                            <div class="font-weight-bold mt-1">{{ $verification['title'] }}</div>
                            <div class="font-size-xs mt-1">{{ $verification['details'] }}</div>
                        </div>
                    @else
                        <div class="text-muted font-size-xs">
                            Supports daily Parent Pickup Pass tokens (<code>LUM-PASS-YYYYMMDD-...</code>), Visitor Badges (<code>VIS-...</code>), and Student Admission numbers.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Visitor Check-In Form --}}
        <div class="col-lg-7">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Check In New Visitor</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('erp.visitors.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Visitor Full Name *</label>
                                <input type="text" name="visitor_name" required class="form-control form-control-sm" placeholder="e.g. Rajesh Verma">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Mobile Number *</label>
                                <input type="text" name="phone" required class="form-control form-control-sm" placeholder="+91 98XXXXXXXX">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Purpose of Visit *</label>
                                <input type="text" name="purpose" required class="form-control form-control-sm" placeholder="Parent meeting / Fee enquiry / Delivery">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Whom To Meet</label>
                                <input type="text" name="visiting_person" class="form-control form-control-sm" placeholder="Principal / Coordinator">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Govt ID / Ref</label>
                                <input type="text" name="id_proof" class="form-control form-control-sm" placeholder="Aadhaar last 4 / DL">
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">
                                <i class="icon-plus2 mr-1"></i> Issue Gate Pass &amp; Check In
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Visitor Register Table --}}
    <div class="card border shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Visitor Gate Register</h5>
            <form method="GET" action="{{ route('erp.visitors.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                <select name="status" class="form-control form-control-sm">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Visits</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Inside Campus Only</option>
                    <option value="checked_out" {{ $status === 'checked_out' ? 'selected' : '' }}>Checked Out</option>
                </select>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, phone, code">
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Pass &amp; Barcode</th>
                        <th>Visitor</th>
                        <th>Purpose &amp; Host</th>
                        <th>Check-In / Out</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($visitors as $v)
                        <tr>
                            <td style="min-width: 150px;">
                                <div class="font-monospace font-weight-bold font-size-xs text-dark">{{ $v->pass_code }}</div>
                                @if($v->pass_code)
                                    <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($v->pass_code, 22, 1.0, '#10223D') }}" alt="Pass Barcode" style="height: 22px; max-width: 120px;" class="mt-1">
                                @endif
                            </td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $v->visitor_name }}</div>
                                <div class="font-size-xs text-muted">{{ $v->phone }}@if($v->id_proof) &bull; ID: {{ $v->id_proof }}@endif</div>
                            </td>
                            <td>
                                <div class="font-size-sm text-dark">{{ $v->purpose }}</div>
                                <div class="font-size-xs text-muted">Host: {{ $v->visiting_person ?: 'Front Office' }}</div>
                            </td>
                            <td>
                                <div class="font-size-xs text-dark">In: {{ $v->checked_in_at?->format('d M, h:i A') }}</div>
                                @if($v->checked_out_at)
                                    <span class="badge badge-light border text-muted font-size-xs">Out: {{ $v->checked_out_at->format('h:i A') }}</span>
                                @else
                                    <span class="badge badge-success font-size-xs">On Campus</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('erp.visitors.pass', $v->id) }}" target="_blank" class="btn btn-xs btn-light border mr-1">Print Pass</a>
                                @if(!$v->checked_out_at)
                                    <form method="POST" action="{{ route('erp.visitors.checkout', $v->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-dark">Check Out</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No visitor entries found for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
