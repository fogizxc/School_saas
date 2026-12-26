@extends('layouts.master')
@section('page_title', 'School Calendar')

@section('content')
{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">Academic School Calendar</h2>
        <div style="color: #4B5563; font-size: 14.5px;">
            Official term milestones, examination windows, and school event dates for Session 2026-2027
        </div>
    </div>

    <div class="mt-3 mt-md-0">
        <button type="button" class="btn font-weight-bold mr-2" style="background: #10223D; color: #FFFFFF; border-radius: 8px;" onclick="window.print()">
            <i class="icon-printer mr-1"></i> Print Calendar
        </button>
        <a href="{{ route('parent.calendar.export_ics') }}" class="btn btn-outline-dark font-weight-bold" style="border-radius: 8px;">
            <i class="icon-calendar52 mr-1 text-warning"></i> Sync iCal / Google Calendar
        </a>
    </div>
</div>

{{-- Term Milestones Overview Cards --}}
<div class="row mb-4">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Current Session</div>
            <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 24px;">First Term</div>
            <span class="badge badge-success mt-1">In Session</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Next Parent Conference</div>
            <div class="font-weight-bold mt-1" style="color: #4E0D1B; font-size: 24px;">Friday, Oct 23</div>
            <span class="text-muted font-size-xs">8:30 AM - 1:30 PM</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Autumn Mid-Term Break</div>
            <div class="font-weight-bold mt-1" style="color: #C6A879; font-size: 24px;">Nov 12 - 16</div>
            <span class="text-muted font-size-xs">School Closed</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Final Term Exams</div>
            <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 24px;">Dec 10 - 18</div>
            <span class="badge badge-light border mt-1">Assessment Window</span>
        </div>
    </div>
</div>

{{-- Calendar Schedule Table / Timeline --}}
<div class="parent-card">
    <div class="parent-card-header d-flex justify-content-between align-items-center">
        <h5 class="parent-card-title">Scheduled Academic & Extra-Curricular Events</h5>
        <span class="badge badge-light border">Academic Year 2026-2027</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr style="background: #4E0D1B; color: #FFFFFF;">
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Date & Day</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Event Category</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Milestone & Description</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Time / Duration</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;" class="text-center">Reminder</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $ev)
                        <tr>
                            <td class="font-weight-bold" style="color: #10223D; white-space: nowrap;">
                                {{ $ev['date'] }}
                                <div style="font-size: 12px; color: #6B7280; font-weight: normal;">{{ $ev['day'] }}</div>
                            </td>
                            <td>
                                @if($ev['type'] === 'meeting')
                                    <span class="badge px-2 py-1" style="background: #4E0D1B; color: #ffffff;">Parent Conference</span>
                                @elseif($ev['type'] === 'sports')
                                    <span class="badge px-2 py-1" style="background: #C5A880; color: #10223D;">Athletics & Sports</span>
                                @elseif($ev['type'] === 'holiday')
                                    <span class="badge badge-secondary px-2 py-1">Holiday / Recess</span>
                                @elseif($ev['type'] === 'exam')
                                    <span class="badge badge-danger px-2 py-1" style="background: #4E0D1B;">Examinations</span>
                                @else
                                    <span class="badge px-2 py-1" style="background: #10223D; color: #ffffff;">Academic Event</span>
                                @endif
                            </td>
                            <td class="font-weight-bold" style="color: #10223D; font-size: 14.5px;">
                                {{ $ev['title'] }}
                            </td>
                            <td class="text-muted font-size-sm">
                                <i class="icon-alarm mr-1"></i> {{ $ev['time'] }}
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs font-weight-bold" style="background: #FAF5EE; color: #10223D; border: 1px solid #10223D; border-radius: 4px;" onclick="this.style.background='#10B981'; this.style.borderColor='#10B981'; this.style.color='#ffffff'; this.innerHTML='<i class=\'icon-checkmark2 mr-1\'></i> Reminder Saved';">
                                    <i class="icon-bell2 mr-1"></i> Remind Me
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
