@extends('layouts.master')
@section('page_title', 'Platform Schools Management')

@section('content')
<style>
    :root {
        --lumora-navy: #14243A;
        --lumora-cream: #F5F0E6;
        --lumora-burgundy: #762E42;
        --lumora-grey: #D8DCE2;
        --lumora-champagne: #C5A880;
    }

    .lumora-header-card {
        background: linear-gradient(135deg, var(--lumora-navy) 0%, #1e3654 100%);
        color: #ffffff;
        border-radius: 12px;
        border: none;
    }

    .btn-lumora-primary {
        background-color: var(--lumora-navy);
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
    }

    .btn-lumora-primary:hover {
        background-color: #0d1927;
        color: #ffffff;
    }

    .btn-lumora-burgundy {
        background-color: var(--lumora-burgundy);
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
    }

    .btn-lumora-burgundy:hover {
        background-color: #5b2232;
        color: #ffffff;
    }

    .active-tenant-indicator {
        background: rgba(46, 125, 50, 0.15);
        color: #2e7d32;
        border: 1px solid rgba(46, 125, 50, 0.3);
        border-radius: 8px;
        padding: 10px 16px;
    }
</style>

<div class="card lumora-header-card p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <h2 class="font-weight-bold mb-1" style="color: #ffffff;">Platform Schools Directory</h2>
            <p class="mb-0 text-white-50">Manage all registered schools, subscription plans, tenant contexts, and platform operations.</p>
        </div>
        <div class="mt-3 mt-md-0">
            @if($activeSchoolId)
                <a href="{{ route('super_admin.schools.exit_switch') }}" class="btn btn-warning mr-2">
                    <i class="icon-exit3 mr-1"></i> Exit Active School Context
                </a>
            @endif
            <a href="{{ route('super_admin.schools.create') }}" class="btn btn-lumora-burgundy">
                <i class="icon-plus3 mr-1"></i> Register New School
            </a>
        </div>
    </div>
</div>

@if($activeSchoolId)
    @php $activeSchool = $schools->firstWhere('id', $activeSchoolId); @endphp
    @if($activeSchool)
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center justify-content-between mb-4" style="background: #e8f5e9; border-left: 5px solid #2e7d32 !important;">
            <div>
                <strong><i class="icon-shield-check mr-2 text-success"></i> Currently Viewing School:</strong>
                <span class="font-weight-semibold text-dark">{{ $activeSchool->name }} ({{ $activeSchool->code }})</span>
                — All views, classes, and marks are currently scoped to this school.
            </div>
            <div>
                <a href="{{ route('super_admin.schools.exit_switch') }}" class="btn btn-sm btn-outline-success font-weight-bold">
                    Return to Global Overview
                </a>
            </div>
        </div>
    @endif
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">All Registered Schools ({{ $schools->count() }})</h5>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>School Name & Code</th>
                    <th>Contact & Location</th>
                    <th>Subscription Plan</th>
                    <th>Students</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schools as $school)
                    <tr class="{{ ($activeSchoolId == $school->id) ? 'table-success' : '' }}">
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <div class="font-weight-bold" style="color: var(--lumora-navy);">{{ $school->name }}</div>
                            <span class="badge badge-light border">{{ $school->code ?? 'N/A' }}</span>
                            @if($activeSchoolId == $school->id)
                                <span class="badge badge-success ml-1">Current Active Context</span>
                            @endif
                        </td>
                        <td>
                            <div><i class="icon-mail5 font-size-xs text-muted mr-1"></i> {{ $school->email ?? 'N/A' }}</div>
                            <div><i class="icon-phone2 font-size-xs text-muted mr-1"></i> {{ $school->phone ?? 'N/A' }}</div>
                            <small class="text-muted">{{ $school->city ?? '' }}{{ $school->city && $school->state ? ', ' : '' }}{{ $school->state ?? '' }}</small>
                        </td>
                        <td>
                            <span class="badge badge-primary text-uppercase px-2 py-1 font-size-xs">{{ $school->subscription_plan }}</span>
                            <div class="font-size-xs text-muted mt-1">
                                Exp: {{ $school->subscription_expires_at ? $school->subscription_expires_at->format('d M, Y') : 'N/A' }}
                            </div>
                        </td>
                        <td>
                            <span class="font-weight-bold">{{ $school->student_records_count }}</span> Students
                            <div class="font-size-xs text-muted">{{ $school->my_classes_count }} Classes</div>
                        </td>
                        <td>
                            @if($school->status === 'active')
                                <span class="badge badge-success px-2 py-1">Active</span>
                            @elseif($school->status === 'trial')
                                <span class="badge badge-warning px-2 py-1">Trial</span>
                            @elseif($school->status === 'suspended')
                                <span class="badge badge-danger px-2 py-1">Suspended</span>
                            @else
                                <span class="badge badge-secondary px-2 py-1">{{ ucfirst($school->status) }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group">
                                @if($activeSchoolId == $school->id)
                                    <a href="{{ route('super_admin.schools.exit_switch') }}" class="btn btn-sm btn-outline-warning" title="Exit context">
                                        <i class="icon-exit3"></i> Exit
                                    </a>
                                @else
                                    <a href="{{ route('super_admin.schools.switch', $school->id) }}" class="btn btn-sm btn-outline-primary" title="Switch into this school">
                                        <i class="icon-enter2"></i> Switch In
                                    </a>
                                @endif
                                <a href="{{ route('super_admin.schools.edit', $school->id) }}" class="btn btn-sm btn-outline-secondary ml-1" title="Edit School Details">
                                    <i class="icon-pencil7"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No schools registered yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
