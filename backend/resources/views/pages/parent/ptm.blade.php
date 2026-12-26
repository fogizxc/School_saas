@extends('layouts.master')
@section('page_title', 'Parent-Teacher Meetings & Direct Messages')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 24px;">Parent-Teacher Connect &amp; PTM Slots</h2>
        <div class="text-muted font-size-sm">Book one-on-one Parent-Teacher Meeting slots or send direct messages to {{ $selectedChild?->user?->name ?? 'your child' }}'s teachers.</div>
    </div>
    <a href="{{ route('parent.support') }}" class="btn btn-sm btn-light border mt-2 mt-md-0 font-weight-semibold">
        <i class="icon-lifebuoy mr-1"></i> Helpdesk &amp; FAQs
    </a>
</div>

@if(!$selectedChild)
    <div class="alert alert-info">No enrolled scholar record is linked to this guardian account yet.</div>
@else
<div class="row">
    {{-- Send Direct Message to Class/Subject Teacher --}}
    <div class="col-lg-5 mb-4">
        <div class="parent-card p-4 h-100">
            <h5 class="parent-card-title mb-3">Message a Teacher</h5>
            @if($teachers->isEmpty())
                <div class="text-muted font-size-sm">No teachers are currently assigned to {{ $selectedChild->my_class?->name ?? 'this class' }} yet.</div>
            @else
                <form method="POST" action="{{ route('parent.ptm.message') }}">
                    @csrf
                    <input type="hidden" name="child_id" value="{{ $selectedChild->id }}">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted">Select Teacher *</label>
                        <select name="teacher_id" required class="form-control">
                            <option value="">Choose class/subject teacher...</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted">Subject *</label>
                        <input type="text" name="subject" required maxlength="150" class="form-control" placeholder="e.g. Homework question / PTM discussion">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted">Message *</label>
                        <textarea name="message" required rows="4" maxlength="1500" class="form-control" placeholder="Write your message for the teacher..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block font-weight-semibold">Send Message</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Open PTM Consultation Slots --}}
    <div class="col-lg-7 mb-4">
        <div class="parent-card p-4 h-100">
            <h5 class="parent-card-title mb-3">Book a PTM Time Slot</h5>
            <div class="table-responsive">
                <table class="table table-hover mb-0 font-size-sm">
                    <thead class="bg-light">
                        <tr>
                            <th>Teacher</th>
                            <th>Date &amp; Time</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ptmSlots as $slot)
                            <tr>
                                <td class="font-weight-semibold text-dark">{{ $slot->teacher?->name ?? 'Teacher' }}</td>
                                <td>
                                    <div>{{ $slot->meeting_date?->format('d M Y') }}</div>
                                    <small class="text-muted">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</small>
                                </td>
                                <td><span class="badge badge-light border text-uppercase">{{ str_replace('_', ' ', $slot->mode) }}</span></td>
                                <td>
                                    @if($slot->parent_id === $user->id)
                                        <span class="badge badge-success">Booked by You</span>
                                    @elseif($slot->status === 'open')
                                        <span class="badge badge-info">Available</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ucfirst($slot->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($slot->status === 'open' && !$slot->parent_id)
                                        <form method="POST" action="{{ route('parent.ptm.book', $slot->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $selectedChild->id }}">
                                            <button type="submit" class="btn btn-xs btn-dark font-weight-semibold">Book Slot</button>
                                        </form>
                                    @elseif($slot->parent_id === $user->id && $slot->status === 'booked')
                                        <form method="POST" action="{{ route('parent.ptm.cancel', $slot->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No PTM slots published by teachers for {{ $selectedChild->my_class?->name ?? 'this class' }} yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Message Thread History --}}
<div class="parent-card p-4 mt-2">
    <h5 class="parent-card-title mb-3">Direct Messages History</h5>
    <div class="table-responsive">
        <table class="table table-hover mb-0 font-size-sm">
            <thead class="bg-light">
                <tr>
                    <th>Teacher</th>
                    <th>Subject &amp; Message</th>
                    <th>Teacher Reply</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($messages as $m)
                    <tr>
                        <td class="font-weight-semibold">{{ $m->teacher?->name ?? ($m->recipient_name ?: 'Teacher') }}</td>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $m->subject }}</div>
                            <div class="text-muted font-size-xs">{{ $m->message }}</div>
                        </td>
                        <td>
                            @if($m->reply)
                                <div class="text-dark">{{ $m->reply }}</div>
                                <small class="text-muted">{{ $m->replied_at?->format('d M Y, g:i A') }}</small>
                            @else
                                <span class="text-muted font-italic">Awaiting teacher reply</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $m->status === 'replied' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($m->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No direct teacher messages sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
