@extends('layouts.master')
@section('page_title', 'Parent Support')

@section('content')
{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">Parent Support & Helpdesk</h2>
        <div style="color: #4B5563; font-size: 14.5px;">
            Pastoral care, administrative assistance, and direct technical inquiry ticketing
        </div>
    </div>
    <a href="{{ route('parent.ptm') }}" class="btn btn-sm btn-primary font-weight-semibold mt-2 mt-md-0">
        <i class="icon-bubbles3 mr-1"></i> Book PTM Slot &amp; Message Teachers
    </a>
</div>

{{-- Contact Overview Cards --}}
<div class="row mb-4">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center h-100">
            <div class="mb-2" style="font-size: 24px; color: #4E0D1B;"><i class="icon-phone2"></i></div>
            <div class="font-weight-bold" style="color: #10223D; font-size: 15px;">Parent Hotline</div>
            <div class="text-muted font-size-xs mt-1">{{ $school?->phone ?: (Qs::getSetting('phone') ?: 'Contact School Office') }}</div>
            <div class="font-size-xs text-success mt-1"><i class="icon-primitive-dot"></i> Lines Open</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center h-100">
            <div class="mb-2" style="font-size: 24px; color: #10223D;"><i class="icon-envelop5"></i></div>
            <div class="font-weight-bold" style="color: #10223D; font-size: 15px;">Official Support Email</div>
            <div class="text-muted font-size-xs mt-1">{{ $school?->email ?: (Qs::getSetting('system_email') ?: 'Submit ticket below') }}</div>
            <div class="font-size-xs text-muted mt-1">24hr Turnaround</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center h-100">
            <div class="mb-2" style="font-size: 24px; color: #C5A880;"><i class="icon-office"></i></div>
            <div class="font-weight-bold" style="color: #10223D; font-size: 15px;">Campus Helpdesk</div>
            <div class="text-muted font-size-xs mt-1">Main Administration, Rm 102</div>
            <div class="font-size-xs text-muted mt-1">Mon - Fri, 8 AM - 4 PM</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center h-100">
            <div class="mb-2" style="font-size: 24px; color: #D5AF62;"><i class="icon-megaphone"></i></div>
            <div class="font-weight-bold" style="color: #10223D; font-size: 15px;">School Noticeboard</div>
            <div class="text-muted font-size-xs mt-1">Official Circulars & Events</div>
            <a href="{{ route('notices.index') }}" target="_self" class="badge mt-1 font-weight-bold" style="background: #10223D; color: #FFFFFF; padding: 5px 12px; border-radius: 6px;">View Noticeboard</a>
        </div>
    </div>
</div>

<div class="row">
    {{-- Left Column: Interactive Ticket Form --}}
    <div class="col-lg-7 mb-4">
        <div class="parent-card h-100 p-4">
            <h5 class="parent-card-title mb-2">Open an Administrative Inquiry or Pastoral Request</h5>
            <p class="text-muted font-size-sm mb-4">Your ticket is dispatched directly to the Head of School and Form Tutors.</p>

            <form method="post" action="{{ route('parent.support.ticket') }}">
                @csrf
                <div class="form-group mb-3">
                    <label class="font-weight-bold font-size-xs text-muted mb-1">Inquiry Category *</label>
                    <select name="category" class="form-control" required>
                        <option value="Academics & Term Reports">Academics & Term Reports</option>
                        <option value="School Fee & Payment Verification">School Fee & Payment Verification</option>
                        <option value="Transport & Bus Routing">Transport & Bus Routing</option>
                        <option value="Medical & Dietary Accommodations">Medical & Dietary Accommodations</option>
                        <option value="Discipline & Pastoral Guidance">Discipline & Pastoral Guidance</option>
                        <option value="General Administration">General Administration</option>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <label class="font-weight-bold font-size-xs text-muted mb-1">Inquiry Subject *</label>
                    <input type="text" name="subject" class="form-control" placeholder="Brief subject of your inquiry..." required>
                </div>
                <div class="form-group mb-4">
                    <label class="font-weight-bold font-size-xs text-muted mb-1">Detailed Description *</label>
                    <textarea name="description" class="form-control" rows="5" placeholder="Provide full details including your student's name, class, and contact number..." required></textarea>
                </div>
                <button type="submit" class="btn font-weight-bold" style="background: #10223D; color: #FFFFFF; border-radius: 8px; padding: 10px 24px;">
                    <i class="icon-paperplane mr-1"></i> Submit Support Ticket
                </button>
            </form>
        </div>
    </div>

    {{-- Right Column: FAQs Accordion --}}
    <div class="col-lg-5 mb-4">
        <div class="parent-card h-100 p-4">
            <h5 class="parent-card-title mb-2">Frequently Asked Questions</h5>
            <p class="text-muted font-size-sm mb-4">Quick answers for parents and guardians.</p>

            <div class="accordion" id="parentFaqAccordion">
                @foreach($faqs as $idx => $f)
                    <div class="mb-3 rounded overflow-hidden" style="border: 1px solid rgba(78, 13, 27, 0.15);">
                        <div class="p-3" style="background: #FAF6F0; cursor: pointer;" data-toggle="collapse" data-target="#faq{{ $idx }}">
                            <div class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">
                                <i class="icon-question4 mr-2" style="color: #4E0D1B;"></i> {{ $f['q'] }}
                            </div>
                        </div>
                        <div id="faq{{ $idx }}" class="collapse {{ $idx == 0 ? 'show' : '' }}" data-parent="#parentFaqAccordion">
                            <div class="p-3 text-muted font-size-sm bg-white" style="line-height: 1.45;">
                                {{ $f['a'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
</div>

{{-- Support Ticket History & Resolutions --}}
<div class="row mt-2">
    <div class="col-12">
        <div class="parent-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="parent-card-title mb-1" style="color: #10223D; font-size: 16px;">
                        <i class="icon-lifebuoy mr-2" style="color: #4E0D1B;"></i> Your Support Tickets & Resolution History
                    </h5>
                    <span class="text-muted font-size-xs">Live tracking of administrative inquiries and pastoral care requests</span>
                </div>
                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                    {{ isset($tickets) ? $tickets->count() : 0 }} Tickets Logged
                </span>
            </div>

            @if(isset($tickets) && $tickets->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="min-width: 650px;">
                        <thead style="background: #F8FAFC;">
                            <tr class="font-size-xs text-uppercase text-muted" style="letter-spacing: 0.5px; border-bottom: 1px solid #E2E8F0;">
                                <th style="padding: 12px 16px; white-space: nowrap;">Ticket #</th>
                                <th style="padding: 12px 16px; white-space: nowrap;">Category & Subject</th>
                                <th style="padding: 12px 16px; white-space: nowrap;">Inquiry Details</th>
                                <th style="padding: 12px 16px; white-space: nowrap;">Date Logged</th>
                                <th style="padding: 12px 16px; white-space: nowrap;">Status</th>
                                <th style="padding: 12px 16px; white-space: nowrap; text-align: right;">School Resolution</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tickets as $tk)
                                @php
                                    $statusClass = $tk->status === 'resolved' ? 'badge-success' : ($tk->status === 'in_progress' ? 'badge-info' : 'badge-warning');
                                    $statusLabel = $tk->status === 'resolved' ? 'Resolved' : ($tk->status === 'in_progress' ? 'In Progress' : 'Under Review');
                                @endphp
                                <tr>
                                    <td style="padding: 12px 16px;">
                                        <span class="font-weight-bold text-dark font-size-sm">{{ $tk->ticket_no }}</span>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <div class="font-weight-semibold text-dark font-size-sm">{{ $tk->subject }}</div>
                                        <span class="badge badge-light border text-muted font-size-xs mt-1">{{ $tk->category }}</span>
                                    </td>
                                    <td style="padding: 12px 16px;" class="font-size-sm text-muted">
                                        <div style="max-width: 320px; line-height: 1.4;">{{ $tk->message }}</div>
                                    </td>
                                    <td style="padding: 12px 16px;" class="font-size-xs text-muted">
                                        {{ $tk->created_at ? $tk->created_at->format('M d, Y') : 'Recently' }}
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <span class="badge {{ $statusClass }} px-2 py-1 font-weight-semibold font-size-xs">
                                            @if($tk->status === 'resolved')
                                                <i class="icon-checkmark3 mr-1 font-size-xs"></i>
                                            @else
                                                <i class="icon-history mr-1 font-size-xs"></i>
                                            @endif
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right;">
                                        @if($tk->reply)
                                            <div class="p-2 rounded bg-light text-left font-size-xs" style="border-left: 3px solid #10B981; max-width: 260px; margin-left: auto;">
                                                <div class="font-weight-bold text-success mb-1">
                                                    <i class="icon-bubble-check mr-1"></i> Official Response:
                                                </div>
                                                <div class="text-dark">{{ $tk->reply }}</div>
                                                <div class="text-muted font-size-xs mt-1 font-italic">
                                                    {{ $tk->replied_at ? \Carbon\Carbon::parse($tk->replied_at)->format('M d, g:i A') : 'Updated' }}
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-muted font-size-xs font-italic">Awaiting response</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-4 px-3 my-2" style="background: rgba(16, 34, 61, 0.02); border: 1.5px dashed rgba(16, 34, 61, 0.1); border-radius: 14px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 44px; height: 44px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-lifebuoy" style="font-size: 22px;"></i>
                    </div>
                    <div class="font-weight-bold text-dark font-size-sm mb-1">No Support Tickets Logged Yet</div>
                    <p class="text-muted font-size-xs mb-0" style="max-width: 320px; margin: 0 auto; line-height: 1.45;">
                        Have questions regarding academic progress, transportation, or fee payments? Submit a confidential ticket above to receive official administrative resolution.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
