@extends('layouts.master')
@section('page_title', 'School Transport, Bus Fleet & Route Allocation')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-bus mr-2 text-primary"></i> Campus Transport &amp; Bus Fleet
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Manage school bus routes, vehicle numbers, driver contacts, monthly transport fees, and student seat assignments.
            </p>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Active Bus Routes</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $totalRoutes }}</h3>
                <div class="font-size-xs text-muted mt-1">Configured fleet routes</div>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Students Assigned</span>
                <h3 class="font-weight-bold text-primary mt-2 mb-0">{{ $assignedCount }} / {{ $totalSeats }}</h3>
                <div class="font-size-xs text-muted mt-1">Occupied seats across fleet</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Available Capacity</span>
                <h3 class="font-weight-bold text-success mt-2 mb-0">{{ max(0, $totalSeats - $assignedCount) }}</h3>
                <div class="font-size-xs text-muted mt-1">Remaining bus seats</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        {{-- Add Bus Route --}}
        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Register Transport Route &amp; Vehicle</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('erp.transport.routes.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-5 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Route Name *</label>
                                <input type="text" name="route_name" required class="form-control form-control-sm" placeholder="Route 1 - Sector 14 Express">
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Vehicle Number *</label>
                                <input type="text" name="vehicle_no" required class="form-control form-control-sm text-uppercase" placeholder="DL-01-PC-4510">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Seats Capacity</label>
                                <input type="number" name="capacity" min="1" max="200" value="40" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Driver Name *</label>
                                <input type="text" name="driver_name" required class="form-control form-control-sm" placeholder="Driver Full Name">
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Driver Phone *</label>
                                <input type="text" name="driver_phone" required class="form-control form-control-sm" placeholder="+91 98XXXXXXXX">
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Monthly Fee (₹)</label>
                                <input type="number" name="monthly_fee" min="0" step="0.01" value="1500" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Conductor / Helper</label>
                                <input type="text" name="helper_name" class="form-control form-control-sm" placeholder="Optional">
                            </div>
                            <div class="col-md-8 form-group mb-3">
                                <label class="font-size-xs font-weight-semibold text-dark mb-1">Stops Covered</label>
                                <input type="text" name="stops" class="form-control form-control-sm" placeholder="Sector 14 Gate, Model Town, City Mall, Campus">
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">Add Transport Route</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Assign Student to Route --}}
        <div class="col-lg-5">
            <div class="card border shadow-sm h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h5 class="font-weight-bold text-dark mb-0 font-size-base">Allocate Student To Route</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('erp.transport.assign') }}">
                        @csrf
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Select Student *</label>
                            <select name="student_record_id" required class="form-control form-control-sm select-search">
                                <option value="">Choose student...</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">
                                        {{ $st->user?->name ?? 'Student' }} ({{ $st->adm_no ?: 'ID ' . $st->id }} - {{ $st->my_class?->name ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Select Bus Route *</label>
                            <select name="transport_route_id" required class="form-control form-control-sm">
                                <option value="">Choose route...</option>
                                @foreach($routes as $rt)
                                    <option value="{{ $rt->id }}">
                                        {{ $rt->route_name }} ({{ $rt->vehicle_no }}) — {{ $rt->active_allocations_count }}/{{ $rt->capacity }} seats — ₹{{ number_format((float) $rt->monthly_fee, 0) }}/mo
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-size-xs font-weight-semibold text-dark mb-1">Pickup / Drop Stop</label>
                            <input type="text" name="pickup_stop" class="form-control form-control-sm" placeholder="e.g. Sector 14 Main Gate">
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm btn-block font-weight-semibold">Assign Transport Seat</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Routes List --}}
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Registered Bus Routes</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Route &amp; Stops</th>
                        <th>Vehicle No</th>
                        <th>Driver &amp; Helper</th>
                        <th>Occupancy</th>
                        <th>Monthly Fee</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($routes as $rt)
                        <tr>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $rt->route_name }}</div>
                                <div class="font-size-xs text-muted">{{ $rt->stops ?: 'No stops listed' }}</div>
                            </td>
                            <td class="font-monospace font-weight-bold text-dark">{{ $rt->vehicle_no }}</td>
                            <td>
                                <div class="font-size-sm text-dark">{{ $rt->driver_name }} ({{ $rt->driver_phone }})</div>
                                @if($rt->helper_name)<div class="font-size-xs text-muted">Helper: {{ $rt->helper_name }}</div>@endif
                            </td>
                            <td>
                                <span class="badge {{ $rt->active_allocations_count >= $rt->capacity ? 'badge-danger' : 'badge-light border text-dark' }}">
                                    {{ $rt->active_allocations_count }} / {{ $rt->capacity }}
                                </span>
                            </td>
                            <td class="font-weight-semibold">₹{{ number_format((float) $rt->monthly_fee, 2) }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('erp.transport.routes.destroy', $rt->id) }}" class="d-inline" onsubmit="return confirm('Delete this route?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No transport routes configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Assigned Students Roster --}}
    <div class="card border shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Student Transport Roster ({{ $allocations->count() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Route &amp; Vehicle</th>
                        <th>Pickup Stop</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $alloc)
                        <tr>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $alloc->studentRecord?->user?->name ?? 'Student' }}</div>
                                <div class="font-size-xs text-muted">Adm: {{ $alloc->studentRecord?->adm_no ?: '-' }}</div>
                            </td>
                            <td class="font-size-sm">{{ $alloc->studentRecord?->my_class?->name ?? '-' }} {{ $alloc->studentRecord?->section?->name ?? '' }}</td>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $alloc->route?->route_name }}</div>
                                <div class="font-size-xs text-muted">{{ $alloc->route?->vehicle_no }} &bull; Driver: {{ $alloc->route?->driver_phone }}</div>
                            </td>
                            <td class="font-size-sm text-dark">{{ $alloc->pickup_stop ?: 'Standard Stop' }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('erp.transport.unassign', $alloc->id) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-light border text-danger">Unassign</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No students allocated to transport routes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
