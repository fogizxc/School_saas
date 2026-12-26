@extends('layouts.master')
@section('page_title', 'Institutional Overview')
@section('page_description', 'High-level operational metrics, academic status, and administrative quick actions.')

@section('content')

{{-- Hero Banner Card --}}
<div class="card lumora-card-hero p-4 mb-4" style="border-radius: var(--lumora-radius); box-shadow: var(--lumora-shadow-lg);">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center">
        <div>
            <div class="d-flex align-items-center mb-2">
                <span class="badge badge-warning text-dark font-weight-bold mr-2 text-uppercase" style="background: var(--lumora-champagne-light); font-size: 11px;">
                    {{ ucwords(str_replace('_', ' ', Auth::user()->user_type)) }} Desk
                </span>
                <span class="text-white-50 font-size-xs">
                    <i class="icon-calendar3 mr-1 text-warning"></i> Academic Session: {{ Qs::getSetting('current_session') ?? '2026-2027' }}
                </span>
            </div>
            <h2 class="font-weight-bold mb-1 text-white" style="letter-spacing: -0.4px;">
                Institutional overview — {{ Auth::user()->name }}
            </h2>
            <p class="mb-0 text-white-50 font-size-sm">
                Managing <strong>{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora Educational Platform' }}</strong>
            </p>
        </div>

        <div class="mt-3 mt-lg-0 d-flex flex-wrap">
            @if(Qs::userIsTeamSA())
                <a href="{{ route('students.create') }}" class="btn btn-sm btn-champagne mr-2 mb-2">
                    <i class="icon-user-plus mr-1"></i> Admit Student
                </a>
                <a href="{{ route('students.import.index') }}" class="btn btn-sm btn-outline-light mr-2 mb-2" style="border-color: rgba(255,255,255,0.3);">
                    <i class="icon-file-spreadsheet mr-1"></i> 39-Col Import
                </a>
                <a href="{{ route('notices.index') }}" class="btn btn-sm btn-outline-light mb-2" style="border-color: rgba(255,255,255,0.3);">
                    <i class="icon-megaphone mr-1"></i> Post Circular
                </a>
            @endif

            @if(Qs::userIsSuperAdmin())
                <a href="{{ route('super_admin.schools.index') }}" class="btn btn-sm btn-champagne mb-2">
                    <i class="icon-office mr-1"></i> Manage Schools
                </a>
            @endif
        </div>
    </div>
</div>

{{-- Super Admin Multi-School Platform Oversight --}}
@if(Qs::userIsSuperAdmin())
    <div class="row">
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-champagne) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Total Schools</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ $schools_count ?? 0 }}</h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-cream-light);">
                        <i class="icon-office icon-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid #10B981 !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Active Subscriptions</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ $active_schools_count ?? 0 }}</h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: rgba(16, 185, 129, 0.1);">
                        <i class="icon-checkmark-circle icon-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-navy) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Platform Users</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ $total_users ?? 0 }}</h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-grey-light);">
                        <i class="icon-users icon-2x" style="color: var(--lumora-navy);"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-burgundy) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Active Tenant Context</div>
                        <h6 class="font-weight-bold text-dark mb-0 mt-2 text-truncate" style="max-width: 140px;">
                            {{ Session::has('lumora_active_school_id') ? 'School #'.Session::get('lumora_active_school_id') : 'Global Mode' }}
                        </h6>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-burgundy-subtle);">
                        <i class="icon-transmission icon-2x" style="color: var(--lumora-burgundy);"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Operational Metrics Grid (School Admin / Academic Staff) --}}
@if(Qs::userIsTeamSAT())
    <div class="row">
        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-navy) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Enrolled Students</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">
                            {{ isset($users) ? $users->where('user_type', 'student')->count() : 0 }}
                        </h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-grey-light);">
                        <i class="icon-users4 icon-2x" style="color: var(--lumora-navy);"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-burgundy) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Academic Faculty</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">
                            {{ isset($users) ? $users->where('user_type', 'teacher')->count() : 0 }}
                        </h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-burgundy-subtle);">
                        <i class="icon-user-tie icon-2x" style="color: var(--lumora-burgundy);"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid var(--lumora-champagne) !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Classes & Sections</div>
                        <h3 class="font-weight-bold text-dark mb-0 mt-1">
                            {{ $classes_count ?? 0 }} <span class="font-size-sm font-weight-normal text-muted">({{ $sections_count ?? 0 }} Sec)</span>
                        </h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: var(--lumora-cream-light);">
                        <i class="icon-windows2 icon-2x" style="color: var(--lumora-champagne);"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card p-3 mb-4" style="border-left: 4px solid {{ ($pending_verifications ?? 0) > 0 ? '#EF4444' : '#10B981' }} !important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-uppercase font-size-xs font-weight-bold text-muted">Pending Verifications</div>
                        <h3 class="font-weight-bold mb-0 mt-1 {{ ($pending_verifications ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $pending_verifications ?? 0 }}
                        </h3>
                    </div>
                    <div class="rounded-circle p-3" style="background: {{ ($pending_verifications ?? 0) > 0 ? 'rgba(239, 68, 68, 0.1)' : 'rgba(16, 185, 129, 0.1)' }};">
                        <i class="icon-checkmark-circle icon-2x {{ ($pending_verifications ?? 0) > 0 ? 'text-danger' : 'text-success' }}"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="row">
    {{-- Left Column: Quick Operations Launchpad --}}
    <div class="col-lg-7 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="font-weight-bold mb-0 text-dark">
                    <i class="icon-grid mr-2 text-primary"></i> Operations Hub & Workflows
                </h6>
                <span class="badge badge-light border">Standard Flow</span>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    {{-- Student Admissions Tile --}}
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded h-100" style="background: #fafbfc; border-color: var(--lumora-grey) !important;">
                            <div class="d-flex align-items-center mb-2">
                                <i class="icon-users4 icon-2x mr-2" style="color: var(--lumora-navy);"></i>
                                <div>
                                    <h6 class="font-weight-bold mb-0 text-dark">Student Admissions</h6>
                                    <small class="text-muted">Direct or 39-Col bulk import</small>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="{{ route('students.create') }}" class="btn btn-xs btn-outline-dark mr-1 mb-1 font-weight-semibold">Admit Single</a>
                                <a href="{{ route('students.import.index') }}" class="btn btn-xs btn-primary mb-1 font-weight-semibold">Bulk Import</a>
                            </div>
                        </div>
                    </div>

                    {{-- Classes & Sections Tile --}}
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded h-100" style="background: #fafbfc; border-color: var(--lumora-grey) !important;">
                            <div class="d-flex align-items-center mb-2">
                                <i class="icon-windows2 icon-2x mr-2 text-success"></i>
                                <div>
                                    <h6 class="font-weight-bold mb-0 text-dark">Academic Structure</h6>
                                    <small class="text-muted">Classes, sections & curriculum</small>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="{{ route('classes.index') }}" class="btn btn-xs btn-outline-dark mr-1 mb-1 font-weight-semibold">Classes</a>
                                <a href="{{ route('sections.index') }}" class="btn btn-xs btn-outline-dark mr-1 mb-1 font-weight-semibold">Sections</a>
                                <a href="{{ route('subjects.index') }}" class="btn btn-xs btn-outline-dark mb-1 font-weight-semibold">Subjects</a>
                            </div>
                        </div>
                    </div>

                    {{-- Fees & Finance Tile --}}
                    @if(Qs::userIsTeamAccount())
                        <div class="col-md-6 mb-3">
                            <div class="p-3 border rounded h-100" style="background: #fafbfc; border-color: var(--lumora-grey) !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="icon-coin-dollar icon-2x mr-2 text-warning"></i>
                                    <div>
                                        <h6 class="font-weight-bold mb-0 text-dark">Finance & Billing</h6>
                                        <small class="text-muted">Accountant verification & fees</small>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="{{ route('accountant.dashboard') }}" class="btn btn-xs btn-primary mr-1 mb-1 font-weight-semibold">Accountant Desk</a>
                                    <a href="{{ route('accountant.verifications') }}" class="btn btn-xs btn-outline-danger mb-1 font-weight-semibold">
                                        Verify ({{ $pending_verifications ?? 0 }})
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Examinations & Timetables --}}
                    <div class="col-md-6 mb-3">
                        <div class="p-3 border rounded h-100" style="background: #fafbfc; border-color: var(--lumora-grey) !important;">
                            <div class="d-flex align-items-center mb-2">
                                <i class="icon-graduation2 icon-2x mr-2" style="color: var(--lumora-burgundy);"></i>
                                <div>
                                    <h6 class="font-weight-bold mb-0 text-dark">Exams & Routine</h6>
                                    <small class="text-muted">Marksheets, timetables & tests</small>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="{{ route('tt.index') }}" class="btn btn-xs btn-outline-dark mr-1 mb-1 font-weight-semibold">Timetables</a>
                                @if(Qs::userIsTeamSAT())
                                    <a href="{{ route('marks.index') }}" class="btn btn-xs btn-outline-dark mb-1 font-weight-semibold">Marks</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Noticeboard & Live Announcements --}}
    <div class="col-lg-5 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="font-weight-bold mb-0 text-dark">
                    <i class="icon-megaphone mr-2" style="color: var(--lumora-burgundy);"></i> School Announcements
                </h6>
                <a href="{{ route('notices.index') }}" class="btn btn-xs btn-outline-dark font-weight-semibold">View Board</a>
            </div>
            <div class="card-body p-3">
                @if(isset($recent_notices) && $recent_notices->isNotEmpty())
                    @foreach($recent_notices as $ntc)
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="font-weight-bold text-dark font-size-sm mb-0">{{ $ntc->title }}</h6>
                                @if($ntc->priority == 'urgent')
                                    <span class="badge badge-danger text-uppercase font-size-xs">Urgent</span>
                                @elseif($ntc->priority == 'high')
                                    <span class="badge badge-warning text-dark text-uppercase font-size-xs">High</span>
                                @endif
                            </div>
                            <p class="text-muted font-size-xs mb-1 mt-1">{{ \Illuminate\Support\Str::limit($ntc->content, 110) }}</p>
                            <div class="d-flex justify-content-between align-items-center text-muted font-size-xs">
                                <span><i class="icon-user font-size-xs mr-1"></i> {{ $ntc->creator->name ?? 'Admin' }}</span>
                                @if($ntc->event_date)
                                    <span class="badge badge-info font-size-xs"><i class="icon-calendar3 mr-1"></i> {{ $ntc->event_date->format('M d') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="lumora-empty-state py-4 my-2">
                        <i class="icon-bell-cross"></i>
                        <h5>No Announcements Posted</h5>
                        <p>Keep your students, parents, and faculty updated by publishing school circulars.</p>
                        @if(Qs::userIsTeamSA())
                            <a href="{{ route('notices.index') }}" class="btn btn-sm btn-primary">
                                <i class="icon-plus-circle2 mr-1"></i> Post Announcement
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Super Admin: Registered Schools Quick Directory --}}
@if(Qs::userIsSuperAdmin() && isset($recent_schools) && $recent_schools->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="font-weight-bold mb-0 text-dark">
                <i class="icon-office mr-2 text-warning"></i> Platform Schools Directory
            </h6>
            <a href="{{ route('super_admin.schools.index') }}" class="btn btn-sm btn-outline-dark font-weight-semibold">All Schools</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>School Name</th>
                        <th>Code</th>
                        <th>Subscription</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recent_schools as $sch)
                        <tr>
                            <td class="font-weight-bold text-dark">{{ $sch->name }}</td>
                            <td><code>{{ $sch->code }}</code></td>
                            <td>
                                @if($sch->subscription_status == 'active')
                                    <span class="badge badge-success text-uppercase">Active</span>
                                @else
                                    <span class="badge badge-warning text-dark text-uppercase">{{ $sch->subscription_status }}</span>
                                @endif
                            </td>
                            <td>{{ $sch->email ?? $sch->phone ?? 'N/A' }}</td>
                            <td>
                                @if($sch->is_active)
                                    <span class="badge badge-success">Enabled</span>
                                @else
                                    <span class="badge badge-danger">Disabled</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('super_admin.schools.switch', $sch->id) }}" class="btn btn-xs btn-outline-primary font-weight-bold">
                                    <i class="icon-transmission mr-1"></i> Switch In
                                </a>
                                <a href="{{ route('super_admin.schools.edit', $sch->id) }}" class="btn btn-xs btn-light">
                                    <i class="icon-pencil"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection
