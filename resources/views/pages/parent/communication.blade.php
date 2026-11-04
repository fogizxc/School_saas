@extends('layouts.master')
@section('page_title', 'Communication & Messages')

@section('content')
{{-- Flash Alerts --}}
@if(session('flash_success'))
    <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
        <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Success!</span> {{ session('flash_success') }}
    </div>
@endif

{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">Communication & Notices</h2>
        <div style="color: #4B5563; font-size: 14.5px;">
            Official circulars, Head of School confidential desk, and direct teacher messaging
        </div>
    </div>

    {{-- Quick Action Buttons --}}
    <div class="d-flex align-items-center gap-2 mt-3 mt-md-0 flex-wrap">
        <button type="button" class="btn font-weight-bold mr-2 mb-2 mb-sm-0" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px; font-size: 13px;" data-toggle="modal" data-target="#composePrincipalInquiryModal">
            <i class="icon-pen mr-1 text-warning"></i> Write to Principal
        </button>
        <button type="button" class="btn font-weight-bold mr-2 mb-2 mb-sm-0" style="background: #FAF6F0; color: #10223D; border: 1.5px solid #10223D; border-radius: 8px; font-size: 13px;" data-toggle="modal" data-target="#bookAppointmentModal">
            <i class="icon-calendar52 mr-1"></i> Book Office Hours
        </button>
        <button type="button" class="btn font-weight-bold" style="background: #10223D; color: #FFFFFF; border-radius: 8px; font-size: 13px;" data-toggle="modal" data-target="#composeMessageModal">
            <i class="icon-plus2 mr-1"></i> Message Teacher
        </button>
    </div>
</div>

{{-- Principal's Executive Desk & Office Hours Consultations --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: #FFFFFF; border: 1.5px solid rgba(78, 13, 27, 0.15);">
    <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
        <div class="d-flex align-items-center">
            <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                <i class="icon-certificate font-size-lg"></i>
            </div>
            <div>
                <h5 class="font-weight-bold mb-0" style="color: #4E0D1B; font-size: 17px;">Principal's Executive Desk & Confidential Inquiries</h5>
                <span class="text-muted font-size-xs">Direct communications with Dr. Arthur Vance (Head of School) • Sibling merit, curriculum acceleration, and pastoral care</span>
            </div>
        </div>
        <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">
            {{ $principalInquiries->count() }} Inquiries • {{ $principalAppointments->count() }} Appointments
        </span>
    </div>

    <div class="card-body p-4">
        <div class="row">
            {{-- Direct Principal Inquiries & Responses --}}
            <div class="col-lg-7 mb-4 mb-lg-0">
                <h6 class="font-weight-bold mb-3" style="color: #10223D; font-size: 14.5px;">
                    <i class="icon-bubbles4 mr-2" style="color: #4E0D1B;"></i> Formal Inquiries to Head of School
                </h6>

                @forelse($principalInquiries as $inq)
                    <div class="p-3 mb-3 rounded" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.15); border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                                <span class="badge {{ $inq->status === 'resolved' ? 'badge-success' : 'badge-warning' }} px-2 py-1 font-size-xs font-weight-bold">
                                    {{ $inq->status === 'resolved' ? 'Answered by Principal' : 'Under Executive Review' }}
                                </span>
                                <span class="text-muted font-size-xs ml-2">{{ $inq->created_at ? $inq->created_at->format('M d, Y • g:i A') : 'Recent' }}</span>
                            </div>
                            <span class="badge badge-light border font-size-xs text-muted">Ref #INQ-{{ str_pad($inq->id, 4, '0', STR_PAD_LEFT) }}</span>
                        </div>

                        <div class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 14.5px;">
                            {{ $inq->subject }}
                        </div>

                        <p class="mb-2 text-muted font-size-sm" style="line-height: 1.45;">
                            {{ $inq->message }}
                        </p>

                        @if($inq->reply)
                            <div class="p-3 mt-2 rounded" style="background: #FFFFFF; border-left: 4px solid #D5AF62; border-radius: 8px;">
                                <div class="d-flex align-items-center mb-1">
                                    <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px; background: #D5AF62; color: #FFFFFF; font-size: 11px;">
                                        <i class="icon-quill4"></i>
                                    </div>
                                    <strong class="font-size-xs" style="color: #10223D;">Official Executive Response from Dr. Vance (Principal):</strong>
                                    <span class="text-muted font-size-xs ml-auto">{{ $inq->resolved_at ? \Carbon\Carbon::parse($inq->resolved_at)->format('M d, g:i A') : 'Recently' }}</span>
                                </div>
                                <div class="font-size-xs text-dark" style="line-height: 1.5; font-style: italic;">
                                    "{{ $inq->reply }}"
                                </div>
                            </div>
                        @else
                            <div class="font-size-xs text-muted mt-2">
                                <i class="icon-alarm mr-1 text-warning"></i> Response in progress. Principal Vance conducts inquiry reviews daily at 3:30 PM.
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-4 text-center text-muted rounded" style="background: #FAF6F0; border: 1px dashed rgba(78, 13, 27, 0.2);">
                        <i class="icon-mail5 font-size-lg text-muted mb-2 d-block"></i>
                        No formal inquiries submitted to the Principal's Desk.
                        <div class="mt-2">
                            <button type="button" class="btn btn-xs font-weight-bold" style="background: #4E0D1B; color: #FFFFFF; border-radius: 6px;" data-toggle="modal" data-target="#composePrincipalInquiryModal">
                                Submit Confidential Inquiry
                            </button>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Scheduled Principal Office Hours Appointments --}}
            <div class="col-lg-5">
                <h6 class="font-weight-bold mb-3" style="color: #10223D; font-size: 14.5px;">
                    <i class="icon-calendar52 mr-2 text-warning"></i> Office Hours Consultations
                </h6>

                @forelse($principalAppointments as $apt)
                    <div class="p-3 mb-3 rounded" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge {{ $apt->status === 'confirmed' ? 'badge-success' : ($apt->status === 'completed' ? 'badge-info' : 'badge-warning') }} px-2 py-1 font-size-xs font-weight-bold text-uppercase">
                                {{ $apt->status }}
                            </span>
                            <span class="font-weight-bold font-size-xs" style="color: #4E0D1B;">
                                <i class="icon-calendar mr-1"></i> {{ \Carbon\Carbon::parse($apt->appointment_date)->format('M d, Y') }}
                            </span>
                        </div>

                        <div class="font-weight-bold text-dark font-size-sm mb-1">{{ $apt->topic }}</div>
                        <div class="font-size-xs text-muted mb-2">
                            <i class="icon-alarm mr-1"></i> Time: <strong>{{ $apt->appointment_time }}</strong> &bull;
                            <i class="icon-location4 mr-1"></i> Mode: <strong>{{ ucfirst($apt->mode) }}</strong>
                        </div>

                        @if($apt->notes)
                            <div class="p-2 rounded font-size-xs text-muted" style="background: #FAF6F0;">
                                <strong>Staff Notes:</strong> {{ $apt->notes }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-4 text-center text-muted rounded" style="background: #FAF6F0; border: 1px dashed rgba(78, 13, 27, 0.2);">
                        <i class="icon-calendar52 font-size-lg text-muted mb-2 d-block"></i>
                        No consultation appointments scheduled.
                        <div class="mt-2">
                            <button type="button" class="btn btn-xs font-weight-bold" style="background: #10223D; color: #FFFFFF; border-radius: 6px;" data-toggle="modal" data-target="#bookAppointmentModal">
                                Request Office Hours Slot
                            </button>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Left Column: Direct Teacher Conversations --}}
    <div class="col-lg-7 mb-4">
        <div class="parent-card h-100">
            <div class="parent-card-header d-flex justify-content-between align-items-center">
                <h5 class="parent-card-title">Classroom Faculty Messages</h5>
                <span class="badge badge-light border">{{ $messages->count() }} Conversations</span>
            </div>
            <div class="card-body p-3">
                @foreach($messages as $msg)
                    <div class="p-3 mb-3 rounded" style="background: #FFFFFF; border: 1.5px solid rgba(78, 13, 27, 0.12); border-radius: 10px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center">
                                <img src="{{ $msg['avatar'] }}" alt="Sender" class="rounded-circle mr-2" style="width: 32px; height: 32px; object-fit: cover;">
                                <div>
                                    <div class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">{{ $msg['sender'] }}</div>
                                    <span class="text-muted font-size-xs">{{ $msg['time'] }}</span>
                                </div>
                            </div>
                            <span class="badge badge-light border text-muted">Inbox</span>
                        </div>
                        <div class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 14px;">
                            {{ $msg['subject'] }}
                        </div>
                        <p class="mb-2 text-muted font-size-sm" style="line-height: 1.45;">
                            {{ $msg['body'] }}
                        </p>
                        <div class="text-right">
                            <button type="button" class="btn btn-xs font-weight-bold" style="background: #FAF5EE; color: #4E0D1B; border: 1px solid #4E0D1B; border-radius: 6px;" data-toggle="modal" data-target="#composeMessageModal">
                                <i class="icon-reply mr-1"></i> Reply to {{ explode(' ', $msg['sender'])[0] }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right Column: Official School Circulars & Noticeboard --}}
    <div class="col-lg-5 mb-4">
        <div class="parent-card h-100">
            <div class="parent-card-header">
                <h5 class="parent-card-title">Official School Notices & Circulars</h5>
            </div>
            <div class="card-body p-3">
                @forelse($notices as $ntc)
                    <div class="p-3 mb-3 rounded" style="background: #FAF6F0; border-left: 4px solid #4E0D1B;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge badge-light border font-size-xs">{{ $ntc->created_at->format('M d, Y') }}</span>
                            <span class="badge" style="background: #10223D; color: #FFFFFF; font-size: 10px;">{{ strtoupper($ntc->audience) }}</span>
                        </div>
                        <h6 class="font-weight-bold mb-1" style="color: #10223D; font-size: 14.5px;">{{ $ntc->title }}</h6>
                        <p class="mb-0 text-muted font-size-sm" style="line-height: 1.4;">{{ $ntc->content }}</p>
                    </div>
                @empty
                    <div class="p-3 text-center text-muted font-size-sm">No new circulars published this week.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal 1: Compose Confidential Inquiry to Principal --}}
<div class="modal fade" id="composePrincipalInquiryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #4E0D1B; overflow: hidden;">
            <div class="modal-header text-white" style="background: #4E0D1B;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-certificate mr-2 text-warning"></i> Confidential Inquiry to Principal's Desk
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" action="{{ route('parent.communication.principal_inquiry') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="p-2 mb-3 rounded font-size-xs text-muted" style="background: #FFFFFF; border: 1px solid rgba(78, 13, 27, 0.15);">
                        <strong class="text-dark"><i class="icon-info22 mr-1 text-primary"></i> Confidential Route:</strong> Your message is transmitted exclusively to Dr. Vance's executive terminal.
                    </div>

                    @if(isset($children) && count($children) > 1)
                        <div class="form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Regarding Scholar</label>
                            <select name="student_id" class="form-control" style="border-radius: 8px;">
                                @foreach($children as $ch)
                                    <option value="{{ $ch['id'] }}">{{ $ch['name'] }} ({{ $ch['class'] }})</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif(isset($selectedChild) && $selectedChild)
                        <input type="hidden" name="student_id" value="{{ $selectedChild['id'] ?? '' }}">
                    @endif

                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Inquiry Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Sibling scholarship / STEM acceleration" required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Message to Head of School *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Detail your question or request..." required style="border-radius: 8px;"></textarea>
                    </div>

                    <button type="submit" class="btn btn-block font-weight-bold shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border-radius: 8px; padding: 10px;">
                        <i class="icon-paperplane mr-1 text-warning"></i> Dispatch to Dr. Vance's Executive Desk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 2: Book 15-Minute Principal Consultation Appointment --}}
<div class="modal fade" id="bookAppointmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px; border: 2px solid #10223D; overflow: hidden;">
            <div class="modal-header text-white" style="background: #10223D;">
                <h5 class="modal-title font-weight-bold">
                    <i class="icon-calendar52 mr-2 text-warning"></i> Schedule Principal Office Hours
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" action="{{ route('parent.communication.principal_appointment') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="row">
                        <div class="col-md-6 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Consultation Date *</label>
                            <input type="date" name="appointment_date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+2 days')) }}" class="form-control" required style="border-radius: 8px;">
                        </div>
                        <div class="col-md-6 form-group mb-2">
                            <label class="font-weight-bold font-size-xs text-muted mb-1">Time Slot *</label>
                            <select name="appointment_time" class="form-control" required style="border-radius: 8px;">
                                <option value="09:00 AM">09:00 AM - 09:15 AM</option>
                                <option value="11:30 AM">11:30 AM - 11:45 AM</option>
                                <option value="02:30 PM" selected>02:30 PM - 02:45 PM</option>
                                <option value="03:45 PM">03:45 PM - 04:00 PM</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Consultation Mode *</label>
                        <select name="mode" class="form-control" required style="border-radius: 8px;">
                            <option value="in_person">In-Person (Executive Office Room A)</option>
                            <option value="virtual">Virtual Video Conference (Google Meet Link)</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Consultation Topic / Agenda *</label>
                        <input type="text" name="topic" class="form-control" placeholder="e.g. High school transition & scholarship pathway" required style="border-radius: 8px;">
                    </div>

                    <button type="submit" class="btn btn-block font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 10px;">
                        <i class="icon-checkmark2 mr-1 text-warning"></i> Confirm Office Hours Appointment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal 3: Compose Direct Message to Teacher --}}
<div class="modal fade" id="composeMessageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; border: 1.5px solid #4E0D1B; overflow: hidden;">
            <div class="modal-header" style="background: #10223D; color: #ffffff;">
                <h5 class="modal-title font-weight-bold"><i class="icon-bubbles4 mr-2 text-warning"></i> Send Message to Teacher</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post" action="{{ route('parent.communication.send') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Recipient *</label>
                        <select name="recipient" class="form-control" required style="border-radius: 8px;">
                            <option value="Mrs. Davis (Class Teacher)">Mrs. Davis (Class Teacher — Nursery / Grade 5)</option>
                            <option value="Mr. Harrison (Mathematics Instructor)">Mr. Harrison (Mathematics Instructor)</option>
                            <option value="Dr. Bennett (School Principal)">Dr. Bennett (School Principal)</option>
                            <option value="Accounts & Bursar Desk">Accounts & Bursar Desk</option>
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Subject *</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Science project clarification / leave request" required style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Your Message *</label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Type your note here..." required style="border-radius: 8px;"></textarea>
                    </div>
                    <button type="submit" class="btn btn-block font-weight-bold" style="background: #4E0D1B; color: #ffffff; border-radius: 8px;">
                        Dispatch Message to Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
