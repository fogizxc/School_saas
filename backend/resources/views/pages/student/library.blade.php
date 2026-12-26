@extends('layouts.master')
@section('page_title', 'Student Portal — Library & Resources')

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
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">School Library & Digital Catalog</h2>
            <p class="text-muted mb-0 font-size-sm">Access your borrowed titles, renew loans online, reserve curriculum materials, and check Media Center hours.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-books mr-1"></i> Digital Library Pass #LIB-{{ $user->id }}89 Active
            </span>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                    <i class="icon-book2" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="student-stat-label">Borrowed Books</div>
                    <div class="student-stat-kpi text-dark mt-1" style="font-size: 22px;">{{ count($borrowedBooks) }} Titles</div>
                    <div class="student-stat-sub">Active Circulation Loans</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                    <i class="icon-checkmark-circle" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="student-stat-label">Overdue Fines</div>
                    <div class="student-stat-kpi text-success mt-1" style="font-size: 22px;">$0.00</div>
                    <div class="student-stat-kpi text-success mt-1" style="font-size: 22px;">₹0.00</div>
                    <div class="student-stat-sub">Account in Good Standing</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(243, 198, 35, 0.15); color: #B45309;">
                    <i class="icon-drawer-in" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="student-stat-label">Active Holds / Reserves</div>
                    <div class="student-stat-kpi mt-1" style="color: #B68D40; font-size: 22px;">{{ count($reserved) }} Ready</div>
                    <div class="student-stat-sub">Media Desk Pickup</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3">
            <div class="student-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-search4" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="student-stat-label">Campus Catalog</div>
                    <div class="student-stat-kpi text-dark mt-1" style="font-size: 22px;">2,450+</div>
                    <div class="student-stat-sub">Building C Media Center</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Borrowed Books -->
    <div class="student-card p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-drawer-in mr-2 text-warning"></i> Currently Issued Books (Circulation Desk)</h5>
                <span class="font-size-xs text-muted">Standard loan period: 14 days • Eligible for one online 7-day renewal before due date</span>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-size-xs font-weight-bold mt-2 mt-md-0">
                <i class="icon-alarm mr-1"></i> Due dates synced with Media Center
            </span>
        </div>
        
        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="font-weight-bold">Book Title & Details</th>
                        <th class="font-weight-bold">Author</th>
                        <th class="font-weight-bold text-center">Issue Date</th>
                        <th class="font-weight-bold text-center">Return Due Date</th>
                        <th class="font-weight-bold text-center">Circulation Status</th>
                        <th class="font-weight-bold text-right">Self-Service Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($borrowedBooks as $b)
                        <tr>
                            <td class="font-weight-bold text-dark">
                                <div class="d-flex align-items-center">
                                    <div class="p-2 rounded mr-2" style="background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                                        <i class="icon-book font-size-base"></i>
                                    </div>
                                    <div>
                                        <span>{{ $b['title'] }}</span>
                                        <div class="font-size-xs text-muted font-weight-normal">Call No: QA303.B8 • Shelf Aisle 3</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted font-size-sm align-middle">{{ $b['author'] }}</td>
                            <td class="text-center text-muted font-size-sm align-middle">{{ $b['issued'] }}</td>
                            <td class="text-center align-middle">
                                <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">{{ $b['due'] }}</span>
                            </td>
                            <td class="text-center align-middle">
                                @if(($b['renewals'] ?? 0) > 0)
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark2 mr-1"></i> Renewed (+7 Days)
                                    </span>
                                @else
                                    <span class="badge badge-info px-2 py-1 font-size-xs font-weight-bold" style="background: #E0F2FE; color: #0369A1;">
                                        Active Loan
                                    </span>
                                @endif
                            </td>
                            <td class="text-right align-middle">
                                @if(($b['renewals'] ?? 0) >= 1)
                                    <span class="text-muted font-size-xs"><i class="icon-check mr-1"></i> Renewal Limit Reached</span>
                                @else
                                    <form method="POST" action="{{ route('student.library.renew', $b['id']) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-navy-student font-size-xs font-weight-bold">
                                            <i class="icon-spinner11 mr-1"></i> Renew Loan (+7 Days)
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="icon-drawer-in mr-2"></i> You have no active book loans. Browse our catalog below to reserve titles.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Reservations & Hold Requests -->
    @if(count($reserved) > 0)
        <div class="student-card p-4 mb-4" style="border-left: 4px solid #D5AF62;">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
                <div>
                    <h5 class="student-card-title mb-0 font-weight-bold text-dark">
                        <i class="icon-bookmark mr-2 text-warning"></i> My Reserved Books Awaiting Collection
                    </h5>
                    <span class="font-size-xs text-muted">Present your Student ID at the Building C Circulation Desk to collect your reserved books.</span>
                </div>
                <span class="badge badge-warning px-3 py-1 font-size-xs font-weight-bold">
                    {{ count($reserved) }} Reserved Hold(s)
                </span>
            </div>

            <div class="table-responsive">
                <table class="table student-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="font-weight-bold">Title</th>
                            <th class="font-weight-bold">Author & Category</th>
                            <th class="font-weight-bold text-center">Date Reserved</th>
                            <th class="font-weight-bold text-center">Collection Counter</th>
                            <th class="font-weight-bold text-center">Hold Expiration</th>
                            <th class="font-weight-bold text-right">Reservation Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reserved as $res)
                            <tr>
                                <td class="font-weight-bold text-dark align-middle">
                                    <i class="icon-book3 mr-1 text-primary"></i> {{ $res['title'] }}
                                </td>
                                <td class="text-muted font-size-sm align-middle">{{ $res['author'] }} • <span class="badge badge-light">{{ $res['category'] }}</span></td>
                                <td class="text-center text-muted font-size-sm align-middle">{{ $res['reserved_at'] }}</td>
                                <td class="text-center font-size-xs text-dark font-weight-bold align-middle">{{ $res['pickup_desk'] ?? 'Building C Media Counter' }}</td>
                                <td class="text-center align-middle">
                                    <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">{{ $res['hold_expiry'] ?? '3 Days' }}</span>
                                </td>
                                <td class="text-right align-middle">
                                    <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                        <i class="icon-checkmark-circle mr-1"></i> Ready for Pickup
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Recommended & Catalog Books -->
    <div class="student-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap">
            <div>
                <h5 class="student-card-title mb-0 font-weight-bold"><i class="icon-books mr-2 text-warning"></i> Browse Recommended Academic Catalog</h5>
                <span class="text-muted font-size-xs">Reserve online for same-day collection at School Media Center (Building C, Floor 1)</span>
            </div>
            <div class="mt-2 mt-md-0">
                <input type="text" id="catalogSearchInput" placeholder="Search by title, subject, or ISBN..." class="form-control form-control-sm" style="width: 280px; border-radius: 8px;" onkeyup="filterCatalog()">
            </div>
        </div>

        <div class="row" id="catalogGrid">
            @foreach($catalog as $cat)
                <div class="col-md-6 mb-3 catalog-card-item" data-title="{{ strtolower($cat['title'] . ' ' . $cat['category'] . ' ' . $cat['author'] . ' ' . ($cat['isbn'] ?? '')) }}">
                    <div class="p-3 rounded d-flex align-items-center justify-content-between h-100" style="background: #FAF6F0; border: 1px solid #ECE4D8;">
                        <div class="d-flex align-items-center">
                            <div class="p-2 rounded mr-3 d-flex align-items-center justify-content-center" style="background: rgba(78, 13, 27, 0.08); color: #4E0D1B; width: 48px; height: 48px; flex-shrink: 0;">
                                <i class="icon-book3" style="font-size: 22px;"></i>
                            </div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14.5px;">{{ $cat['title'] }}</h6>
                                <span class="font-size-xs text-muted">{{ $cat['author'] }} • <strong class="text-dark">{{ $cat['category'] }}</strong></span>
                                <div class="font-size-xs text-muted mt-1">ISBN: <span class="text-dark font-weight-bold">{{ $cat['isbn'] ?? '978-0-13-129971-9' }}</span></div>
                            </div>
                        </div>
                        <div class="text-right ml-2 text-nowrap">
                            @if($cat['available'] > 0)
                                <span class="badge badge-success d-block mb-2 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                    {{ $cat['available'] }} Available
                                </span>
                                <form method="POST" action="{{ route('student.library.reserve', $cat['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-navy-student font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 5px 12px;">
                                        <i class="icon-bookmark mr-1"></i> Reserve Title
                                    </button>
                                </form>
                            @else
                                <span class="badge badge-secondary d-block mb-1 font-size-xs font-weight-bold" style="background: #E2E8F0; color: #64748B;">
                                    All Copies Checked Out
                                </span>
                                <button type="button" class="btn btn-xs btn-outline-secondary disabled" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;">
                                    Join Waitlist
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>

<script>
function filterCatalog() {
    var query = document.getElementById('catalogSearchInput').value.toLowerCase();
    var items = document.querySelectorAll('.catalog-card-item');
    items.forEach(function(item) {
        var text = item.getAttribute('data-title');
        if (text.indexOf(query) !== -1) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}
</script>
@endsection
