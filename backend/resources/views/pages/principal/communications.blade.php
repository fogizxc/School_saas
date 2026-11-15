@extends('layouts.master')
@section('page_title', 'Head of School — Campus Directives & Official Circulars')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-3" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px; letter-spacing: -0.4px;">
                <i class="icon-megaphone mr-2" style="color: #4E0D1B;"></i> Campus Directives & Official Circulars Desk
            </h2>
            <p class="text-muted mb-0 font-size-xs">
                Official institutional directives, emergency broadcasts, and academy-wide policy circulars.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-danger font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#redAlertModal" style="border-radius: 8px; font-size: 12px;">
                <i class="icon-warning2 mr-1"></i> 🚨 Emergency Red Alert
            </button>
            <button type="button" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#broadcastCircularModal" style="border-radius: 8px; font-size: 12px;">
                <i class="icon-plus2 mr-1"></i> Broadcast New Directive
            </button>
        </div>
    </div>

    <!-- Quick Stats Row (Preserving 4-Tile System) -->
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Campus Directives</div>
                <div class="student-stat-kpi text-dark mt-1" style="font-size: 22px;">{{ count($announcements) }}</div>
                <div class="student-stat-sub">{{ $announcements->where('is_active', true)->count() }} Active Directives</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Whole Campus</div>
                <div class="student-stat-kpi mt-1" style="color: #10223D; font-size: 22px;">{{ $announcements->where('audience', 'all')->count() }}</div>
                <div class="student-stat-sub">Campus-Wide Circulars</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Faculty Directives</div>
                <div class="student-stat-kpi mt-1" style="color: #D97706; font-size: 22px;">{{ $announcements->where('audience', 'teachers')->count() }}</div>
                <div class="student-stat-sub">Staff Policy Memos</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-2">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Parent & Student</div>
                <div class="student-stat-kpi mt-1" style="color: #10B981; font-size: 22px;">{{ $announcements->whereIn('audience', ['parents', 'students'])->count() }}</div>
                <div class="student-stat-sub">Community Circulars</div>
            </div>
        </div>
    </div>

    <!-- Campus Directives Feed -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-newspaper mr-2 text-warning"></i> Campus Directives & Circulars Registry
                </h5>
                <span class="font-size-xs text-muted">Active circulars and policy directives synchronized across student homerooms, faculty, and parent portals</span>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold">
                    {{ count($announcements) }} Total Directives
                </span>
                <button type="button" class="btn btn-navy-student btn-sm font-weight-bold px-3 py-1" data-toggle="modal" data-target="#broadcastCircularModal" style="border-radius: 6px;">
                    <i class="icon-plus2 mr-1"></i> New Directive
                </button>
            </div>
        </div>

        <div class="row">
            @forelse($announcements as $ann)
                <div class="col-md-6 mb-3">
                    <div class="telegram-channel-card p-3 h-100 d-flex flex-column justify-content-between" style="background: #FAF6F0; border: 1.5px solid #ECE4D8; border-radius: 12px;">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center">
                                    <span class="badge px-2 py-0 mr-2 font-weight-bold" style="background: {{ $ann->priority === 'urgent' ? '#FEE2E2' : ($ann->priority === 'directive' ? '#FEF3C7' : '#E0E7FF') }}; color: {{ $ann->priority === 'urgent' ? '#DC2626' : ($ann->priority === 'directive' ? '#B45309' : '#3730A3') }}; font-size: 10px;">
                                        {{ strtoupper($ann->priority) }}
                                    </span>
                                    <span class="badge" style="background: #10223D; color: #FAF6F0; font-size: 10px;">{{ strtoupper($ann->audience) }}</span>
                                </div>
                                <span class="badge px-2 py-0 font-weight-bold" style="background: {{ $ann->is_active ? '#E8F5E9' : '#F3F4F6' }}; color: {{ $ann->is_active ? '#2E7D32' : '#6B7280' }}; font-size: 10px;">
                                    {{ $ann->is_active ? 'Active' : 'Archived' }}
                                </span>
                            </div>
                            <h6 class="font-weight-bold text-dark mb-1" style="font-size: 14.5px;">{{ $ann->title }}</h6>
                            <p class="text-muted font-size-sm mb-2" style="line-height: 1.45;">{{ $ann->message }}</p>
                        </div>
                        <div class="d-flex align-items-center justify-content-between pt-2 border-top text-muted font-size-xs">
                            <span><i class="icon-calendar mr-1"></i> {{ $ann->created_at ? $ann->created_at->format('M d, Y') : 'Recent' }}</span>
                            <form action="{{ route('principal.announcements.toggle', $ann->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-navy-student btn-xs px-2 py-1 font-weight-bold" style="font-size: 10.5px; border-radius: 6px;">
                                    <i class="icon-sync mr-1"></i> {{ $ann->is_active ? 'Archive' : 'Publish' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4 font-size-xs">No campus circulars broadcasted yet.</div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="pt-2 d-flex justify-content-end">
                {{ $announcements->links() }}
            </div>
        @endif
    </div>

</div>

<!-- BROADCAST CIRCULAR MODAL -->
<div class="modal fade" id="broadcastCircularModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 18px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-bullhorn mr-2 text-warning"></i> Broadcast Official Circular / Directive
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('principal.announcements.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Circular Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Mid-Term Academic Review Directives" required style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark text-uppercase">Target Portal *</label>
                            <select name="audience" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                                <option value="all">Campus-Wide (Everyone)</option>
                                <option value="parents">Parents & Guardians</option>
                                <option value="teachers">Academic Faculty</option>
                                <option value="students">Student Scholars</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark text-uppercase">Priority Category *</label>
                            <select name="priority" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                                <option value="normal">Normal Information</option>
                                <option value="directive">Executive Directive</option>
                                <option value="urgent">Urgent Action Required</option>
                                <option value="accolade">Academic Accolade</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Circular Directives Content *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Detail the official decree or circular..." required style="border-radius: 8px; border: 1.5px solid #ECE4D8;"></textarea>
                    </div>
                    <div class="form-check mb-0">
                        <label class="form-check-label font-size-xs text-dark">
                            <input type="checkbox" name="require_acknowledgement" class="form-check-input">
                            Require Parents / Faculty to acknowledge receipt on portal login
                        </label>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3" style="background: #FAF6F0; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-student font-weight-bold px-3 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-paperplane mr-1"></i> Broadcast Circular
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EMERGENCY RED ALERT BROADCAST MODAL -->
<div class="modal fade" id="redAlertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0" style="border-radius: 18px; overflow: hidden; box-shadow: 0 10px 40px rgba(220, 38, 38, 0.25);">
            <div class="modal-header px-4 py-3 text-white" style="background: #DC2626;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-warning2 mr-2"></i> EMERGENCY CAMPUS RED ALERT
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('principal.announcements.emergency') }}" method="POST">
                @csrf
                <input type="hidden" name="priority" value="urgent">
                <input type="hidden" name="audience" value="all">
                <input type="hidden" name="require_acknowledgement" value="1">
                <div class="modal-body p-4" style="background: #FFF5F5;">
                    <div class="alert alert-danger border-0 mb-3 font-size-xs font-weight-semibold">
                        <i class="icon-alert mr-1"></i> Activating this alert immediately displays an unclosable red emergency banner across ALL portals (Parents, Students, Faculty, Staff).
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-danger text-uppercase">Emergency Title *</label>
                        <input type="text" name="title" class="form-control" value="CAMPUS EMERGENCY: Inclement Weather Protocol" required style="border-radius: 8px; border: 1.5px solid #FCA5A5;">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-danger text-uppercase">Immediate Action Directive *</label>
                        <textarea name="message" class="form-control" rows="3" required style="border-radius: 8px; border: 1.5px solid #FCA5A5;">Campus is entering remote operational status immediately due to adverse weather advisories. All scholars remain indoors; transport will initiate staggered departures.</textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3" style="background: #FEF2F2; border-top: 1px solid #FCA5A5;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-danger font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-broadcast mr-1"></i> Trigger Urgent Campus Red Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
