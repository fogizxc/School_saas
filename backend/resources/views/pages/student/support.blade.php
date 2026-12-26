@extends('layouts.master')
@section('page_title', 'Student Portal — Support & Helpdesk')

@section('content')
<div class="student-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Received!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Student Pastoral Care & Academic Helpdesk</h2>
            <p class="text-muted mb-0 font-size-sm">Need assistance with your courses, assignment feedback, technical access, or student wellbeing? Submit a private ticket below.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-lifebuoy mr-1"></i> Support Desk Online • 8:00 AM - 5:00 PM
            </span>
        </div>
    </div>

    <!-- Quick Help Directory Cards -->
    @php
        $helpSchool = $school ?? (\Auth::check() && \Auth::user()->school_id ? \App\Models\School::find(\Auth::user()->school_id) : null);
        $helpStudentRec = \Auth::check() ? \App\Models\StudentRecord::where('user_id', \Auth::id())->with('section.teacher')->first() : null;
        $helpClassTeacher = $helpStudentRec?->section?->teacher?->name ?? 'Assigned Class Teacher';
        $helpEmail = $helpSchool?->email ?: (\App\Helpers\Qs::getSetting('system_email') ?: 'School Helpdesk');
    @endphp
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 text-center h-100">
                <div class="mb-2" style="font-size: 26px; color: #4E0D1B;"><i class="icon-user-tie"></i></div>
                <div class="font-weight-bold text-dark font-size-sm">Class Teacher</div>
                <div class="text-muted font-size-xs mt-1">{{ $helpClassTeacher }}</div>
                <div class="font-size-xs text-success mt-1"><i class="icon-primitive-dot"></i> Academic Homeroom Desk</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 text-center h-100">
                <div class="mb-2" style="font-size: 26px; color: #10223D;"><i class="icon-heart5"></i></div>
                <div class="font-weight-bold text-dark font-size-sm">Student Counselor</div>
                <div class="text-muted font-size-xs mt-1">Pastoral Wellbeing Desk</div>
                <div class="font-size-xs text-muted mt-1">Wellness Suite • Confidential</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 text-center h-100">
                <div class="mb-2" style="font-size: 26px; color: #B45309;"><i class="icon-screen3"></i></div>
                <div class="font-weight-bold text-dark font-size-sm">IT &amp; Portal Support</div>
                <div class="text-muted font-size-xs mt-1">{{ $helpSchool?->name ?? 'School Administration' }}</div>
                <div class="font-size-xs text-muted mt-1">{{ $helpEmail }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 text-center h-100">
                <div class="mb-2" style="font-size: 26px; color: #10B981;"><i class="icon-books"></i></div>
                <div class="font-weight-bold text-dark font-size-sm">Media &amp; Library Desk</div>
                <div class="text-muted font-size-xs mt-1">School Library Desk</div>
                <div class="font-size-xs text-muted mt-1">Open During School Hours</div>
            </div>
        </div>
    </div>

    <!-- Active Tickets & Inquiries History -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-history mr-2 text-warning"></i> My Support Inquiries & Tickets</h5>
                <span class="font-size-xs text-muted">All messages sent to faculty and student pastoral care are recorded here.</span>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                {{ count($tickets) }} Active Record(s)
            </span>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Ticket ID & Subject</th>
                        <th class="font-weight-bold">Category</th>
                        <th class="font-weight-bold text-center">Submitted Date</th>
                        <th class="font-weight-bold text-center">Status</th>
                        <th class="font-weight-bold text-right">Official Response</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $idx => $tkt)
                        <tr>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark">{{ $tkt['subject'] }}</div>
                                <span class="font-size-xs text-muted font-mono"><i class="icon-hash mr-1"></i> {{ $tkt['id'] }}</span>
                            </td>
                            <td class="align-middle">
                                <span class="badge badge-light font-weight-bold px-2 py-1 font-size-xs">{{ $tkt['category'] }}</span>
                            </td>
                            <td class="text-center text-muted font-size-sm align-middle">{{ $tkt['submitted_at'] }}</td>
                            <td class="text-center align-middle">
                                @if(str_contains(strtolower($tkt['status']), 'answered'))
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark-circle mr-1"></i> {{ $tkt['status'] }}
                                    </span>
                                @else
                                    <span class="badge badge-warning px-2 py-1 font-size-xs font-weight-bold" style="background: #FEF3C7; color: #92400E;">
                                        <i class="icon-spinner11 mr-1"></i> {{ $tkt['status'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-right align-middle">
                                <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold" data-toggle="collapse" data-target="#reply-{{ $idx }}" style="border-radius: 6px; font-size: 11px;">
                                    <i class="icon-bubble-dots3 mr-1"></i> Read Reply
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse" id="reply-{{ $idx }}">
                            <td colspan="5" class="p-3" style="background: #FAF6F0; border-top: 1px dashed #D5AF62;">
                                <div class="d-flex align-items-start">
                                    <div class="mr-3 text-warning font-size-lg"><i class="icon-bubbles7"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-xs mb-1">
                                            Official Staff Response • {{ $tkt['status'] }}
                                        </div>
                                        <p class="font-size-sm text-dark mb-0 leading-relaxed" style="line-height: 1.5;">
                                            {{ $tkt['reply'] ?? 'Your ticket has been received and routed to the assigned coordinator.' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                You have not submitted any helpdesk inquiries yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <!-- Interactive Support Ticket Form -->
        <div class="col-lg-7 mb-4">
            <div class="student-card h-100 p-4">
                <h5 class="font-weight-bold text-dark mb-2"><i class="icon-paperplane mr-2 text-warning"></i> Open New Helpdesk Ticket</h5>
                <p class="text-muted font-size-sm mb-4">Select your topic carefully to route your inquiry to the right school officer.</p>

                <form method="POST" action="{{ route('student.support.ticket') }}">
                    @csrf

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Department / Category *</label>
                        <select name="category" class="form-control" style="border-radius: 8px;" required>
                            <option value="Academic / Subject Question">Academic / Subject Question (Class Teacher)</option>
                            <option value="Homework & Assignment Clarification">Homework & Assignment Clarification</option>
                            <option value="Pastoral Care & Personal Wellbeing">Pastoral Care & Personal Wellbeing (Counselor)</option>
                            <option value="LMS / Student Portal Technical Issue">LMS / Student Portal Technical Issue (IT Helpdesk)</option>
                            <option value="Library Loans & Reserves">Library Loans & Reserves (Media Center)</option>
                            <option value="Lost Property & ID Card Replacement">Lost Property & ID Card Replacement (Admin Office)</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Subject / Summary *</label>
                        <input type="text" name="subject" class="form-control" placeholder="Brief summary of your question or issue..." required style="border-radius: 8px;">
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold font-size-xs text-muted mb-1">Detailed Explanation *</label>
                        <textarea name="message" class="form-control" rows="5" placeholder="Please describe what you need assistance with. Include specific assignment names, dates, or error messages if applicable..." required style="border-radius: 8px;"></textarea>
                    </div>

                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-size-xs text-muted"><i class="icon-shield-check mr-1 text-success"></i> Monitored by Lumora Pastoral Care</span>
                        <button type="submit" class="btn btn-navy-student font-weight-bold px-4 py-2">
                            <i class="icon-paperplane mr-1"></i> Submit Support Ticket
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Student FAQs -->
        <div class="col-lg-5 mb-4">
            <div class="student-card h-100 p-4">
                <h5 class="font-weight-bold text-dark mb-2"><i class="icon-help mr-2 text-warning"></i> Frequently Asked Questions</h5>
                <p class="text-muted font-size-sm mb-4">Instant answers to standard campus procedures.</p>

                <div class="accordion" id="studentFaqAccordion">
                    <div class="mb-3 rounded overflow-hidden" style="border: 1px solid #ECE4D8;">
                        <div class="p-3" style="background: #FAF6F0; cursor: pointer;" data-toggle="collapse" data-target="#faq1">
                            <div class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">
                                <i class="icon-question4 mr-2" style="color: #4E0D1B;"></i> How do I turn in late homework?
                            </div>
                        </div>
                        <div id="faq1" class="collapse show" data-parent="#studentFaqAccordion">
                            <div class="p-3 font-size-sm text-muted" style="background: #FFFFFF;">
                                Late submissions can be turned in via the Assignments page by uploading your work and adding an explanatory note, or directly presented to your teacher during morning tutorial periods.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 rounded overflow-hidden" style="border: 1px solid #ECE4D8;">
                        <div class="p-3" style="background: #FAF6F0; cursor: pointer;" data-toggle="collapse" data-target="#faq2">
                            <div class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">
                                <i class="icon-question4 mr-2" style="color: #4E0D1B;"></i> What if I lose my student ID badge?
                            </div>
                        </div>
                        <div id="faq2" class="collapse" data-parent="#studentFaqAccordion">
                            <div class="p-3 font-size-sm text-muted" style="background: #FFFFFF;">
                                Report lost ID badges to the Main Administration Office immediately. A temporary campus pass will be issued while a replacement card is printed.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 rounded overflow-hidden" style="border: 1px solid #ECE4D8;">
                        <div class="p-3" style="background: #FAF6F0; cursor: pointer;" data-toggle="collapse" data-target="#faq3">
                            <div class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">
                                <i class="icon-question4 mr-2" style="color: #4E0D1B;"></i> How do I renew my borrowed library books?
                            </div>
                        </div>
                        <div id="faq3" class="collapse" data-parent="#studentFaqAccordion">
                            <div class="p-3 font-size-sm text-muted" style="background: #FFFFFF;">
                                Go to the Library page and click "Renew Loan (+7 Days)". Online renewals are permitted once per title before the return due date.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection
