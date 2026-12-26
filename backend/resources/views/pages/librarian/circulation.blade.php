@extends('layouts.master')
@section('page_title', 'Library Circulation Desk • Book Loans')
@section('content')

<div class="teacher-portal-wrapper">
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-navy-teacher mr-2" style="background: #10223D; color: #D5AF62; border: 1px solid #D5AF62; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                    <i class="icon-loop3 mr-1"></i> Circulation Desk
                </span>
                <span class="text-muted font-size-xs" style="color: #64748B;">Lending &amp; Check-in Ledger</span>
            </div>
            <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 24px; letter-spacing: -0.5px;">Book Loans &amp; Check-in</h3>
            <p class="text-muted mb-0" style="font-size: 13.5px; color: #64748B;">Issue books at the physical counter, process student returns, and manage loan durations.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#issueBookModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus3 mr-1"></i> New Counter Checkout
            </button>
            <a href="{{ route('librarian.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm ml-2" style="border-radius: 10px; font-size: 13px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;">
                <i class="icon-arrow-left8 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="teacher-card shadow-sm p-3 mb-4" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('librarian.circulation') }}" class="btn btn-sm {{ !request('status') ? 'btn-navy-teacher' : 'btn-outline-dark' }} font-weight-bold" style="border-radius: 8px; font-size: 12px;">
                    All Loans
                </a>
                <a href="{{ route('librarian.circulation', ['status' => 'issued']) }}" class="btn btn-sm {{ request('status') === 'issued' ? 'btn-navy-teacher' : 'btn-outline-dark' }} font-weight-bold ml-1" style="border-radius: 8px; font-size: 12px;">
                    Active Loans
                </a>
                <a href="{{ route('librarian.circulation', ['status' => 'overdue']) }}" class="btn btn-sm {{ request('status') === 'overdue' ? 'btn-danger' : 'btn-outline-danger' }} font-weight-bold ml-1" style="border-radius: 8px; font-size: 12px;">
                    Overdue
                </a>
                <a href="{{ route('librarian.circulation', ['status' => 'returned']) }}" class="btn btn-sm {{ request('status') === 'returned' ? 'btn-navy-teacher' : 'btn-outline-dark' }} font-weight-bold ml-1" style="border-radius: 8px; font-size: 12px;">
                    Returned
                </a>
            </div>
            <div class="text-muted" style="font-size: 12px;">
                Showing <strong>{{ $loans->total() }}</strong> circulation records
            </div>
        </div>
    </div>

    {{-- Circulation Table --}}
    <div class="teacher-card shadow-sm mb-4" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
            <div class="d-flex align-items-center">
                <i class="icon-list mr-2" style="color: #D5AF62; font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 700; color: #10223D;">Circulation Master Records</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
                <thead style="background: #FAF6F0; color: #64748B; font-weight: 700; font-size: 11.5px; text-transform: uppercase;">
                    <tr>
                        <th class="py-3 px-4">Borrower</th>
                        <th class="py-3 px-4">Book Title</th>
                        <th class="py-3 px-4">Shelf Location</th>
                        <th class="py-3 px-4">Checkout Date</th>
                        <th class="py-3 px-4">Due Date</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Counter Check-in</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loans as $l)
                    <tr style="border-bottom: 1px solid #ECE4D8;">
                        <td class="py-3 px-4">
                            <div class="font-weight-bold" style="color: #10223D;">{{ $l->user->name ?? 'Scholar' }}</div>
                            <small class="text-muted" style="font-size: 11px;">{{ $l->user->email ?? 'Student' }}</small>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-weight-bold" style="color: #10223D;">{{ $l->book->name ?? 'Curriculum Book' }}</div>
                            <small class="text-muted" style="font-size: 11px;">By {{ $l->book->author ?? 'Faculty Press' }}</small>
                        </td>
                        <td class="py-3 px-4">
                            <span class="badge badge-light font-weight-bold" style="background: #FAF6F0; border: 1px solid #ECE4D8; color: #10223D; padding: 4px 8px; border-radius: 6px;">
                                <i class="icon-location4 mr-1 text-muted"></i>{{ $l->book->location ?? 'Stack' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-muted">
                            {{ $l->start_date ? \Carbon\Carbon::parse($l->start_date)->format('M d, Y') : 'Oct 12, 2026' }}
                        </td>
                        <td class="py-3 px-4 text-muted">
                            {{ $l->end_date ? \Carbon\Carbon::parse($l->end_date)->format('M d, Y') : 'Nov 02, 2026' }}
                        </td>
                        <td class="py-3 px-4">
                            @if($l->returned == 1)
                                <span class="badge badge-success font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">Returned</span>
                            @elseif($l->end_date && $l->end_date < now()->toDateString())
                                <span class="badge badge-danger font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">Overdue</span>
                            @elseif($l->status === 'issued')
                                <span class="badge badge-info font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">On Loan</span>
                            @else
                                <span class="badge badge-warning font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">Pending Hold</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            @if($l->returned == 0 && in_array($l->status, ['pending', 'reserved']))
                                <form method="POST" action="{{ route('librarian.reservations.approve', $l->id) }}" style="display: inline-block;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 5px 12px;">
                                        <i class="icon-checkmark4 mr-1"></i> Approve &amp; Issue
                                    </button>
                                </form>
                            @elseif($l->returned == 0)
                                <form method="POST" action="{{ route('librarian.circulation.return', $l->id) }}" style="display: inline-block;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success font-weight-bold" style="border-radius: 8px; font-size: 12px; padding: 5px 12px;">
                                        <i class="icon-checkmark4 mr-1"></i> Mark Returned
                                    </button>
                                </form>
                            @else
                                <span class="text-muted" style="font-size: 12px;"><i class="icon-check text-success mr-1"></i> In Stacks</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No circulation records found for this filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-3 px-4 border-top" style="border-color: #ECE4D8 !important;">
            {{ $loans->links() }}
        </div>
    </div>
</div>

{{-- Issue Book Modal --}}
<div class="modal fade" id="issueBookModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated" style="border-radius: 18px; border: 1.5px solid #ECE4D8; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background: #10223D; color: #FAF6F0;">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                    <i class="icon-loop3 mr-2 text-warning"></i> Check Out Book at Counter
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('librarian.circulation.issue') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Select Book to Loan <span class="text-danger">*</span></label>
                        <input type="text" id="fast_book_filter" class="form-control form-control-sm mb-1" placeholder="Scan book barcode or type title..." onkeyup="filterSelectOptions('book_select_elem', this.value)" style="border-radius: 6px;">
                        <select name="book_id" id="book_select_elem" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 42px;">
                            <option value="">Select available book…</option>
                            @foreach($books as $bk)
                                <option value="{{ $bk->id }}">{{ $bk->name }} (Available: {{ $bk->total_copies - $bk->issued_copies }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Select Scholar / Student <span class="text-danger">*</span></label>
                        <input type="text" id="fast_student_filter" class="form-control form-control-sm mb-1" placeholder="Scan student card or type name..." onkeyup="filterSelectOptions('student_select_elem', this.value)" style="border-radius: 6px;">
                        <select name="user_id" id="student_select_elem" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 42px;">
                            <option value="">Select student…</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Loan Period (Days)</label>
                        <select name="duration_days" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 42px;">
                            <option value="7">7 Days (Short Loan)</option>
                            <option value="14" selected>14 Days (Standard Loan)</option>
                            <option value="28">28 Days (Extended Term Loan)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4" style="background: #FAF6F0; border-top: 1.5px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 10px;">Confirm &amp; Issue Book</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function filterSelectOptions(selectId, query) {
    var select = document.getElementById(selectId);
    if (!select) return;
    query = (query || '').toLowerCase().trim();
    var firstMatched = false;
    for (var i = 0; i < select.options.length; i++) {
        var opt = select.options[i];
        if (opt.value === '') continue;
        var text = opt.text.toLowerCase();
        if (!query || text.indexOf(query) > -1) {
            opt.style.display = '';
            if (!firstMatched && query) {
                select.selectedIndex = i;
                firstMatched = true;
            }
        } else {
            opt.style.display = 'none';
        }
    }
}
</script>
@endsection
