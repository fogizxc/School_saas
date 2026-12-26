@extends('layouts.master')
@section('page_title', 'PTM Schedule & Parent Messages')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap" style="gap: 10px;">
    <div>
        <h3 class="font-weight-bold text-dark mb-1">PTM Slots &amp; Parent Messages</h3>
        <div class="text-muted font-size-sm">Publish consultation slots for parents and reply directly to parent inquiries.</div>
    </div>
    <a href="{{ route('teacher.dashboard') }}" class="btn btn-sm btn-light border font-weight-semibold">Back to Dashboard</a>
</div>

<div class="row">
    {{-- Publish PTM Slot --}}
    <div class="col-lg-5 mb-4">
        <div class="card border shadow-sm h-100">
            <div class="card-header bg-white border-bottom"><h6 class="card-title mb-0 font-weight-bold">Publish New PTM Consultation Slot</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('teacher.ptm.slots.store') }}">
                    @csrf
                    <div class="form-group">
                        <label class="font-weight-semibold small text-muted">Meeting Date *</label>
                        <input type="date" name="meeting_date" value="{{ now()->addDays(2)->toDateString() }}" required class="form-control form-control-sm">
                    </div>
                    <div class="form-row">
                        <div class="col-6 form-group">
                            <label class="font-weight-semibold small text-muted">Start Time *</label>
                            <input type="text" name="start_time" value="10:00 AM" required class="form-control form-control-sm" placeholder="10:00 AM">
                        </div>
                        <div class="col-6 form-group">
                            <label class="font-weight-semibold small text-muted">End Time *</label>
                            <input type="text" name="end_time" value="10:20 AM" required class="form-control form-control-sm" placeholder="10:20 AM">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold small text-muted">Meeting Mode</label>
                        <select name="mode" class="form-control form-control-sm">
                            <option value="in_person">In-Person (Classroom)</option>
                            <option value="video">Online Video Call</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-semibold small text-muted">Video Link / Room Note</label>
                        <input type="text" name="meeting_link" class="form-control form-control-sm" placeholder="Optional Google Meet URL or Room No">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-semibold">Publish Slot</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Published PTM Slots --}}
    <div class="col-lg-7 mb-4">
        <div class="card border shadow-sm h-100">
            <div class="card-header bg-white border-bottom"><h6 class="card-title mb-0 font-weight-bold">Your PTM Slots</h6></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 font-size-sm">
                    <thead class="bg-light">
                        <tr>
                            <th>Date &amp; Time</th>
                            <th>Parent / Scholar</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ptmSlots as $slot)
                            <tr>
                                <td>
                                    <div class="font-weight-semibold">{{ $slot->meeting_date?->format('d M Y') }}</div>
                                    <small class="text-muted">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</small>
                                </td>
                                <td>
                                    @if($slot->parent)
                                        <div class="font-weight-semibold text-dark">{{ $slot->parent->name }}</div>
                                        <small class="text-muted">{{ $slot->studentRecord?->user?->name ?? '' }}</small>
                                    @else
                                        <span class="text-muted font-italic">Open Slot</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-light border text-uppercase">{{ str_replace('_', ' ', $slot->mode) }}</span></td>
                                <td><span class="badge {{ $slot->status === 'booked' ? 'badge-primary' : ($slot->status === 'completed' ? 'badge-success' : 'badge-secondary') }}">{{ ucfirst($slot->status) }}</span></td>
                                <td class="text-right">
                                    @if($slot->status === 'booked')
                                        <form method="POST" action="{{ route('teacher.ptm.slots.status', $slot->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-xs btn-success">Mark Done</button>
                                        </form>
                                    @elseif($slot->status === 'open')
                                        <form method="POST" action="{{ route('teacher.ptm.slots.status', $slot->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn btn-xs btn-outline-danger">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No PTM consultation slots published yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Parent Messages Inbox --}}
<div class="card border shadow-sm">
    <div class="card-header bg-white border-bottom"><h6 class="card-title mb-0 font-weight-bold">Parent Messages Inbox</h6></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 font-size-sm">
            <thead class="bg-light">
                <tr>
                    <th>Parent / Scholar</th>
                    <th>Subject &amp; Message</th>
                    <th>Reply</th>
                </tr>
            </thead>
            <tbody>
                @forelse($parentMessages as $msg)
                    <tr>
                        <td>
                            <div class="font-weight-semibold text-dark">{{ $msg->parent?->name ?? 'Parent' }}</div>
                            <small class="text-muted">Re: {{ $msg->student?->name ?? 'Scholar' }}</small>
                        </td>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $msg->subject }}</div>
                            <div class="text-muted font-size-xs">{{ $msg->message }}</div>
                        </td>
                        <td style="min-width: 260px;">
                            @if($msg->reply)
                                <div class="p-2 bg-light rounded border font-size-xs">{{ $msg->reply }}</div>
                                <small class="text-success">Replied {{ $msg->replied_at?->diffForHumans() }}</small>
                            @else
                                <form method="POST" action="{{ route('teacher.ptm.reply', $msg->id) }}" class="d-flex" style="gap: 6px;">
                                    @csrf
                                    <input type="text" name="reply" required class="form-control form-control-sm" placeholder="Write reply to parent...">
                                    <button type="submit" class="btn btn-sm btn-primary font-weight-semibold">Send</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No direct parent messages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
