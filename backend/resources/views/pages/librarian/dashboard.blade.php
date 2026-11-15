@extends('layouts.master')
@section('page_title', 'Library & Media Desk • Dashboard')
@section('content')

<div class="teacher-portal-wrapper">
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-navy-teacher mr-2" style="background: #10223D; color: #D5AF62; border: 1px solid #D5AF62; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                    <i class="icon-books mr-1"></i> Library &amp; Media Desk
                </span>
                <span class="text-muted font-size-xs" style="color: #64748B;">Campus Knowledge Repository</span>
            </div>
            <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 24px; letter-spacing: -0.5px;">Circulation &amp; Catalog Command</h3>
            <p class="text-muted mb-0" style="font-size: 13.5px; color: #64748B;">Oversee physical library books, process student hold reservations, and track circulation loans.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="{{ route('librarian.books') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-books mr-1"></i> Manage Catalog
            </a>
            <a href="{{ route('librarian.circulation') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm ml-2" style="border-radius: 10px; font-size: 13px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;">
                <i class="icon-loop3 mr-1"></i> Circulation Desk
            </a>
        </div>
    </div>

    {{-- Universal Segmented Mobile Tab Switcher (APK / Mobile Friendly) --}}
    <div class="lumora-mobile-tabs" data-lumora-target="librarianTabs">
        <button type="button" class="lumora-mob-tab active" data-tab-target="overview" data-tab="overview">
            <i class="icon-grid mr-1"></i> Overview
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="reservations" data-tab="reservations">
            <i class="icon-bookmark mr-1"></i> Reservations
        </button>
        <button type="button" class="lumora-mob-tab" data-tab-target="circulation" data-tab="circulation">
            <i class="icon-history mr-1"></i> Circulation
        </button>
    </div>

    {{-- Non-Tech Quick Guide Ribbon --}}
    <div class="lumora-user-guide-ribbon mb-4 p-3 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between" data-lumora-tab="overview" style="background: linear-gradient(135deg, rgba(16,34,61,0.04) 0%, rgba(213,175,98,0.08) 100%); border: 1.5px solid #ECE4D8; border-radius: 14px;">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; border-radius: 10px; background: #10223D; color: #D5AF62; font-size: 16px;">
                <i class="icon-info22"></i>
            </div>
            <div>
                <div style="font-size: 13.5px; font-weight: 700; color: #10223D;">Quick Guide: Library Operations in 3 Steps</div>
                <div style="font-size: 12px; color: #64748B;">Keep the library circulating smoothly without manual paperwork:</div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 12px; color: #10223D;">
            <div class="d-flex align-items-center mr-3"><span class="badge badge-pill badge-primary mr-1" style="background:#10223D; font-size:10px;">1</span> Inspect Student Reservations</div>
            <div class="d-flex align-items-center mr-3"><span class="badge badge-pill badge-warning mr-1" style="background:#D5AF62; color:#10223D; font-size:10px;">2</span> Click "Issue Book" at Counter</div>
            <div class="d-flex align-items-center"><span class="badge badge-pill badge-success mr-1" style="background:#4E0D1B; font-size:10px;">3</span> 1-Click "Mark Returned" on Check-in</div>
        </div>
    </div>

    {{-- KPI Metric Cards --}}
    <div class="row mb-4" data-lumora-tab="overview">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 shadow-sm h-100" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Total Catalog Titles</span>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(16,34,61,0.08); color: #10223D;" class="d-flex align-items-center justify-content-center">
                        <i class="icon-books font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline">
                    <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 26px;">{{ $totalTitles }}</h3>
                    <span class="text-muted ml-2" style="font-size: 11.5px;">{{ $totalCopies }} total copies</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 shadow-sm h-100" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Active Student Loans</span>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(213,175,98,0.15); color: #B68D40;" class="d-flex align-items-center justify-content-center">
                        <i class="icon-loop3 font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline">
                    <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 26px;">{{ $activeLoansCount }}</h3>
                    <span class="text-muted ml-2" style="font-size: 11.5px;">currently in circulation</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 shadow-sm h-100" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Pending Reservations</span>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(78,13,27,0.1); color: #4E0D1B;" class="d-flex align-items-center justify-content-center">
                        <i class="icon-bookmark font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline">
                    <h3 class="font-weight-bold mb-0" style="color: #4E0D1B; font-size: 26px;">{{ $pendingReservations->count() }}</h3>
                    <span class="text-muted ml-2" style="font-size: 11.5px;">waiting for counter pickup</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="teacher-card p-3 shadow-sm h-100" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Overdue Loans</span>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(239,68,68,0.1); color: #EF4444;" class="d-flex align-items-center justify-content-center">
                        <i class="icon-alarm font-size-sm"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline">
                    <h3 class="font-weight-bold mb-0" style="color: {{ $overdueCount > 0 ? '#EF4444' : '#10223D' }}; font-size: 26px;">{{ $overdueCount }}</h3>
                    <span class="text-muted ml-2" style="font-size: 11.5px;">past return deadline</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Reservations (Cross-Wired from Student Portal) --}}
    <div class="teacher-card shadow-sm mb-4" data-lumora-tab="reservations overview" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
            <div class="d-flex align-items-center">
                <i class="icon-bookmark mr-2" style="color: #D5AF62; font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 700; color: #10223D;">Student Hold Reservations (Awaiting Counter Pickup)</span>
            </div>
            <span class="badge" style="background: #10223D; color: #D5AF62; font-size: 11px; padding: 4px 10px; border-radius: 6px;">
                {{ $pendingReservations->count() }} Pending
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
                <thead style="background: #FAF6F0; color: #64748B; font-weight: 700; font-size: 11.5px; text-transform: uppercase;">
                    <tr>
                        <th class="py-3 px-4">Scholar / Student</th>
                        <th class="py-3 px-4">Book Title &amp; Author</th>
                        <th class="py-3 px-4">Shelf Location</th>
                        <th class="py-3 px-4">Reservation Date</th>
                        <th class="py-3 px-4 text-right">Counter Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingReservations as $res)
                    <tr style="border-bottom: 1px solid #ECE4D8;">
                        <td class="py-3 px-4">
                            <div class="font-weight-bold" style="color: #10223D;">{{ $res->user->name ?? 'Scholar' }}</div>
                            <small class="text-muted" style="font-size: 11px;">{{ $res->user->email ?? 'Student' }}</small>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-weight-bold" style="color: #10223D;">{{ $res->book->name ?? 'Curriculum Book' }}</div>
                            <small class="text-muted" style="font-size: 11px;">By {{ $res->book->author ?? 'Faculty Press' }}</small>
                        </td>
                        <td class="py-3 px-4">
                            <span class="badge badge-light" style="background: #FAF6F0; border: 1px solid #ECE4D8; color: #10223D; font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 6px;">
                                <i class="icon-location4 mr-1 text-muted"></i>{{ $res->book->location ?? 'Shelf Stack' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-muted">
                            {{ $res->created_at ? $res->created_at->format('M d, Y h:i A') : 'Recently' }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <form method="POST" action="{{ route('librarian.reservations.approve', $res->id) }}" style="display: inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 12px; padding: 6px 14px;">
                                    <i class="icon-checkmark4 mr-1"></i> Issue Book (14d)
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted" style="font-size: 13px;">
                            <i class="icon-checkmark-circle mr-1 text-success"></i> No pending reservations. All student requests are cleared!
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Circulation Requests --}}
    <div class="teacher-card shadow-sm" data-lumora-tab="circulation overview" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
            <div class="d-flex align-items-center">
                <i class="icon-history mr-2" style="color: #D5AF62; font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 700; color: #10223D;">Recent Circulation Activity</span>
            </div>
            <a href="{{ route('librarian.circulation') }}" class="btn btn-sm btn-outline-dark font-weight-bold" style="border-radius: 8px; font-size: 12px; border-color: #ECE4D8; background: #FFFFFF;">
                View All Loans &rarr;
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
                <thead style="background: #FAF6F0; color: #64748B; font-weight: 700; font-size: 11.5px; text-transform: uppercase;">
                    <tr>
                        <th class="py-3 px-4">Borrower</th>
                        <th class="py-3 px-4">Book Title</th>
                        <th class="py-3 px-4">Issue Date</th>
                        <th class="py-3 px-4">Due Date</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentRequests as $loan)
                    <tr style="border-bottom: 1px solid #ECE4D8;">
                        <td class="py-3 px-4 font-weight-bold" style="color: #10223D;">
                            {{ $loan->user->name ?? 'Scholar' }}
                        </td>
                        <td class="py-3 px-4" style="color: #10223D;">
                            {{ $loan->book->name ?? 'Book' }}
                        </td>
                        <td class="py-3 px-4 text-muted">
                            {{ $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('M d, Y') : 'Oct 12, 2026' }}
                        </td>
                        <td class="py-3 px-4 text-muted">
                            {{ $loan->end_date ? \Carbon\Carbon::parse($loan->end_date)->format('M d, Y') : 'Nov 02, 2026' }}
                        </td>
                        <td class="py-3 px-4">
                            @if($loan->returned == 1)
                                <span class="badge badge-success" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">Returned</span>
                            @elseif($loan->end_date && $loan->end_date < now()->toDateString())
                                <span class="badge badge-danger" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">Overdue</span>
                            @else
                                <span class="badge badge-info" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">On Loan</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            @if($loan->returned == 0)
                                <form method="POST" action="{{ route('librarian.circulation.return', $loan->id) }}" style="display: inline-block;">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-success font-weight-bold" style="border-radius: 6px; font-size: 11.5px; padding: 4px 10px;">
                                        <i class="icon-check mr-1"></i> Return
                                    </button>
                                </form>
                            @else
                                <span class="text-muted" style="font-size: 12px;">Completed</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No circulation records yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
