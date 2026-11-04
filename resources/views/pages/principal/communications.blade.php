@extends('layouts.master')
@section('page_title', 'Head of School — Communications & Directives')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
                Executive Communications & Circulars Desk
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Omni-channel official directives, confidential parent inquiries, and office hours consultation bookings.
            </p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <button type="button" class="btn btn-danger font-weight-bold px-3 py-2 shadow-sm mr-2" data-toggle="modal" data-target="#redAlertModal" style="border-radius: 8px;">
                <i class="icon-warning2 mr-1"></i> 🚨 Emergency Red Alert
            </button>
            <button type="button" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#broadcastCircularModal">
                <i class="icon-plus2 mr-1"></i> Broadcast New Circular
            </button>
        </div>
    </div>

    <!-- Quick Stats Row (Exact Student Portal 4-Tile Row) -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Campus Directives</div>
                <div class="student-stat-kpi text-dark mt-1">{{ count($announcements) }}</div>
                <div class="student-stat-sub">{{ $announcements->where('is_active', true)->count() }} Active Broadcasts</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Parent Inquiries</div>
                <div class="student-stat-kpi mt-1" style="color: #D97706;">{{ count($inquiries) }}</div>
                <div class="student-stat-sub">{{ $inquiries->where('status', 'pending')->count() }} Awaiting Reply</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Consultations</div>
                <div class="student-stat-kpi mt-1" style="color: #10B981;">{{ count($appointments) }}</div>
                <div class="student-stat-sub">Booked Office Hours</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="student-card p-3 text-center">
                <div class="student-stat-label">Response Velocity</div>
                <div class="student-stat-kpi mt-1" style="color: #10223D;">&lt; 24h</div>
                <div class="student-stat-sub">Principal Desk Service SLA</div>
            </div>
        </div>
    </div>

    <!-- 1. Official Campus Circulars -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-megaphone mr-2 text-warning"></i> Official Campus Circulars & Directives
                </h5>
                <span class="font-size-xs text-muted">Active policy bulletins synchronized across student homerooms, faculty rooms, and parent portals</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($announcements) }} Active Circulars
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Circular Title & Excerpt</th>
                        <th class="font-weight-bold text-center">Target Audience</th>
                        <th class="font-weight-bold text-center">Priority</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($announcements as $ann)
                        <tr>
                            <td class="align-middle" style="max-width: 380px;">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $ann->title }}</div>
                                <p class="font-size-xs text-muted mb-0 text-truncate" style="max-width: 360px;">{{ $ann->message }}</p>
                            </td>
                            <td class="text-center align-middle font-size-xs font-weight-bold">
                                <span class="badge badge-light-blue px-2 py-1 text-uppercase">{{ $ann->audience }}</span>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: {{ $ann->priority === 'urgent' ? '#FEE2E2' : ($ann->priority === 'directive' ? '#FEF3C7' : '#E0E7FF') }}; color: {{ $ann->priority === 'urgent' ? '#DC2626' : ($ann->priority === 'directive' ? '#B45309' : '#3730A3') }}; border-radius: 6px;">
                                    {{ ucfirst($ann->priority) }}
                                </span>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: {{ $ann->is_active ? '#E8F5E9' : '#F3F4F6' }}; color: {{ $ann->is_active ? '#2E7D32' : '#6B7280' }}; border-radius: 6px;">
                                    {{ $ann->is_active ? 'Active' : 'Archived' }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                <form action="{{ route('principal.announcements.toggle', $ann->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-navy-student btn-sm px-2 py-1 font-weight-bold" style="font-size: 11px;">
                                        <i class="icon-sync mr-1"></i> {{ $ann->is_active ? 'Archive' : 'Publish' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4 font-size-xs">No circulars broadcasted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($announcements->hasPages())
            <div class="pt-3 d-flex justify-content-end">
                {{ $announcements->links() }}
            </div>
        @endif
    </div>

    <!-- 2. Parent Inquiries & Confidential Escalations -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-bubble-dots4 mr-2 text-warning"></i> Parent Inquiries & Confidential Escalations
                </h5>
                <span class="font-size-xs text-muted">Direct confidential dialogue with parents regarding student academic pathing and welfare</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($inquiries) }} Inquiries Logged
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Parent & Enrolled Scholar</th>
                        <th class="font-weight-bold">Inquiry Subject & Message</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Executive Reply</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inq)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $inq->parent_name }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">Scholar: {{ $inq->student_name }}</span>
                            </td>
                            <td class="align-middle" style="max-width: 420px;">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $inq->subject }}</div>
                                <p class="font-size-xs text-muted mb-1 text-truncate" style="max-width: 400px;">{{ $inq->message }}</p>
                                @if($inq->reply)
                                    <div class="p-2 rounded font-size-xs" style="background: #FAF6F0; border: 1px solid #ECE4D8; color: #1B5E20;">
                                        <strong>Principal Reply:</strong> {{ $inq->reply }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: {{ $inq->status === 'resolved' ? '#E8F5E9' : '#FEF3C7' }}; color: {{ $inq->status === 'resolved' ? '#2E7D32' : '#92400E' }}; border-radius: 6px;">
                                    {{ ucfirst($inq->status) }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                <button type="button" class="btn btn-navy-student btn-sm px-2 py-1 font-weight-bold" style="font-size: 11px;" data-toggle="modal" data-target="#replyInquiryModal{{ $inq->id }}">
                                    <i class="icon-reply mr-1"></i> {{ $inq->reply ? 'Edit Response' : 'Respond' }}
                                </button>
                            </td>
                        </tr>

                        <!-- Modal: Executive Response to Parent -->
                        <div class="modal fade" id="replyInquiryModal{{ $inq->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content border-0" style="border-radius: 18px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
                                    <div class="modal-header px-4 py-3 text-white" style="background: #10223D;">
                                        <h5 class="modal-title font-weight-bold">
                                            <i class="icon-bubble-dots4 mr-2 text-warning"></i> Response to {{ $inq->parent_name }}
                                        </h5>
                                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                    </div>
                                    <form action="{{ route('principal.inquiries.reply', $inq->id) }}" method="POST">
                                        @csrf
                                        <div class="modal-body p-4">
                                            <div class="p-3 mb-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                                                <div class="font-weight-bold text-dark font-size-xs mb-1">Parent's Inquiry:</div>
                                                <p class="font-size-xs text-muted mb-0 font-italic">"{{ $inq->message }}"</p>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label class="font-weight-bold font-size-xs text-dark text-uppercase">Private Staff Context Notes</label>
                                                <textarea name="internal_notes" class="form-control" rows="2" placeholder="Private internal staff notes..." style="border-radius: 8px; border: 1.5px solid #ECE4D8;">{{ $inq->internal_notes }}</textarea>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold font-size-xs text-dark text-uppercase">Executive Response to Parent *</label>
                                                <textarea name="reply" class="form-control" rows="4" placeholder="Write official executive response..." required style="border-radius: 8px; border: 1.5px solid #ECE4D8;">{{ $inq->reply }}</textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer px-4 py-3" style="background: #FAF6F0; border-top: 1px solid #ECE4D8;">
                                            <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                                            <button type="submit" class="btn btn-navy-student font-weight-bold px-3 shadow-sm" style="border-radius: 8px;">
                                                <i class="icon-paperplane mr-1"></i> Send Official Response
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4 font-size-xs">No parent inquiries submitted.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inquiries->hasPages())
            <div class="pt-3 d-flex justify-content-end">
                {{ $inquiries->links() }}
            </div>
        @endif
    </div>

    <!-- 3. Office Hours Consultations -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold">
                    <i class="icon-calendar3 mr-2 text-warning"></i> Office Hours Consultations Schedule
                </h5>
                <span class="font-size-xs text-muted">Confirmed and requested 1-on-1 parent leadership consultations</span>
            </div>
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($appointments) }} Appointments Booked
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Parent & Enrolled Child</th>
                        <th class="font-weight-bold">Consultation Agenda & Mode</th>
                        <th class="font-weight-bold text-center">Date & Time Slot</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Manage Slot</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($appointments as $apt)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $apt->parent_name }}</div>
                                <span class="badge badge-light-blue font-weight-bold font-size-xs mt-1">Student: {{ $apt->student_name }}</span>
                            </td>
                            <td class="align-middle" style="max-width: 380px;">
                                <div class="font-weight-bold text-dark font-size-sm">{{ $apt->topic }}</div>
                                <span class="badge badge-light-blue px-2 py-0 font-size-xs font-weight-semibold">
                                    <i class="{{ $apt->mode === 'virtual' ? 'icon-video-camera' : 'icon-office' }} mr-1"></i> {{ ucfirst(str_replace('_', ' ', $apt->mode)) }}
                                </span>
                                @if($apt->notes)
                                    <div class="font-size-xs text-muted mt-1 font-italic">{{ $apt->notes }}</div>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                <div class="font-weight-bold text-dark font-size-xs">{{ date('M j, Y', strtotime($apt->appointment_date)) }}</div>
                                <span class="badge badge-gold-ring px-2 py-0 font-size-xs font-weight-bold mt-1">{{ $apt->appointment_time }}</span>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge px-3 py-1 font-size-xs font-weight-bold" style="background: {{ $apt->status === 'confirmed' ? '#E8F5E9' : ($apt->status === 'requested' ? '#FEF3C7' : '#F3F4F6') }}; color: {{ $apt->status === 'confirmed' ? '#2E7D32' : ($apt->status === 'requested' ? '#92400E' : '#6B7280') }}; border-radius: 6px;">
                                    {{ ucfirst($apt->status) }}
                                </span>
                            </td>
                            <td class="text-right align-middle">
                                <div class="d-inline-flex" style="gap: 4px;">
                                    @if($apt->status === 'requested')
                                        <form action="{{ route('principal.appointments.status', $apt->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="btn btn-navy-student btn-sm px-2 py-1 font-weight-bold" style="font-size: 11px;">
                                                <i class="icon-checkmark3 mr-1"></i> Confirm
                                            </button>
                                        </form>
                                    @endif
                                    @if($apt->status === 'confirmed')
                                        <form action="{{ route('principal.appointments.status', $apt->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-outline-dark btn-sm px-2 py-1 font-weight-bold text-primary" style="border-radius: 8px; font-size: 11px;">
                                                <i class="icon-check mr-1"></i> Complete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4 font-size-xs">No consultation appointments booked.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($appointments->hasPages())
            <div class="pt-3 d-flex justify-content-end">
                {{ $appointments->links() }}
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
                                <option value="all">Entire Campus (All Portals)</option>
                                <option value="teachers">Faculty & Staff Only</option>
                                <option value="parents">Parents & Guardians</option>
                                <option value="students">Students Only</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark text-uppercase">Priority Level *</label>
                            <select name="priority" class="form-control" style="border-radius: 8px; border: 1.5px solid #ECE4D8;">
                                <option value="directive">Official Directive</option>
                                <option value="urgent">Urgent / Emergency</option>
                                <option value="normal">Standard Notice</option>
                                <option value="accolade">Campus Accolade</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Directive Content / Sealed Memo *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Enter executive circular text..." required style="border-radius: 8px; border: 1.5px solid #ECE4D8;"></textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3" style="background: #FAF6F0; border-top: 1px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-dark font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-student font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-paperplane mr-1"></i> Release Circular
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Campus Red Alert Emergency Broadcast -->
<div class="modal fade" id="redAlertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; border: 2px solid #EF4444 !important;">
            <div class="modal-header px-4 py-3 text-white" style="background: #EF4444; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                <h5 class="modal-title font-weight-bold"><i class="icon-alarm mr-2"></i> 🚨 Broadcast Campus Emergency Red Alert</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('principal.announcements.emergency') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-danger border-0 font-size-xs mb-3" style="border-radius: 10px;">
                        <i class="icon-warning mr-1"></i> <strong>Critical Notice:</strong> This emergency advisory will be broadcasted to <strong>all portals simultaneously</strong> (Parents, Teachers, Students, Staff) with high priority.
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Emergency Incident Title *</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Flash Flood Advisory / Immediate Campus Closure" required style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-dark text-uppercase">Emergency Directives & Action Instructions *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Detail the emergency advisory, transportation instructions, and safety protocols..." required style="border-radius: 8px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3 bg-light" style="border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-danger font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
                        <i class="icon-warning2 mr-1"></i> Broadcast Red Alert Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
