@extends('layouts.master')
@section('page_title', 'Library Catalog • Books Directory')
@section('content')

<div class="teacher-portal-wrapper">
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-navy-teacher mr-2" style="background: #10223D; color: #D5AF62; border: 1px solid #D5AF62; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                    <i class="icon-books mr-1"></i> Catalog Inventory
                </span>
                <span class="text-muted font-size-xs" style="color: #64748B;">Physical Library Collection</span>
            </div>
            <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 24px; letter-spacing: -0.5px;">Library Books Catalog</h3>
            <p class="text-muted mb-0" style="font-size: 13.5px; color: #64748B;">Manage physical catalog titles, shelf stack placements, and volume copy counts.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#newBookModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus3 mr-1"></i> Add New Book
            </button>
            <a href="{{ route('librarian.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm ml-2" style="border-radius: 10px; font-size: 13px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;">
                <i class="icon-arrow-left8 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    {{-- Live Search & Filter Bar --}}
    <div class="teacher-card shadow-sm p-3 mb-4" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px;">
        <div class="row align-items-center">
            <div class="col-md-6 mb-2 mb-md-0">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0" style="border-radius: 10px 0 0 10px; border-color: #ECE4D8;">
                            <i class="icon-search4 text-muted"></i>
                        </span>
                    </div>
                    <input type="text" id="liveBookSearch" onkeyup="filterBooks()" class="form-control border-left-0" placeholder="Type book title, author, or shelf location…" style="border-radius: 0 10px 10px 0; border-color: #ECE4D8; font-size: 13.5px; height: 42px;">
                </div>
            </div>
            <div class="col-md-6 text-md-right text-muted" style="font-size: 12px;">
                <span>Total Catalog: <strong>{{ $books->total() }} titles</strong></span>
            </div>
        </div>
    </div>

    {{-- Books Table Card --}}
    <div class="teacher-card shadow-sm mb-4" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
            <div class="d-flex align-items-center">
                <i class="icon-books mr-2" style="color: #D5AF62; font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 700; color: #10223D;">Catalog Registry</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" id="booksTable" style="font-size: 13px;">
                <thead style="background: #FAF6F0; color: #64748B; font-weight: 700; font-size: 11.5px; text-transform: uppercase;">
                    <tr>
                        <th class="py-3 px-4">Title &amp; Classification</th>
                        <th class="py-3 px-4">Author</th>
                        <th class="py-3 px-4">Shelf Location</th>
                        <th class="py-3 px-4">Total Copies</th>
                        <th class="py-3 px-4">Available</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($books as $b)
                    @php $avail = max(0, (int)$b->total_copies - (int)$b->issued_copies); @endphp
                    <tr class="book-row" data-search="{{ strtolower($b->name . ' ' . $b->author . ' ' . $b->location . ' ' . $b->book_type) }}" style="border-bottom: 1px solid #ECE4D8;">
                        <td class="py-3 px-4">
                            <div class="font-weight-bold" style="color: #10223D;">{{ $b->name }}</div>
                            <span class="badge badge-light" style="font-size: 10.5px; background: #FAF6F0; border: 1px solid #ECE4D8; color: #64748B; padding: 2px 6px; border-radius: 4px;">
                                {{ $b->book_type ?: 'General Reference' }}
                            </span>
                        </td>
                        <td class="py-3 px-4" style="color: #10223D;">
                            {{ $b->author ?: 'Institutional Library' }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="badge badge-light font-weight-bold" style="background: #FAF6F0; border: 1px solid #ECE4D8; color: #10223D; padding: 4px 8px; border-radius: 6px;">
                                <i class="icon-location4 mr-1 text-muted"></i>{{ $b->location ?: 'Stack Floor' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-weight-bold" style="color: #10223D;">
                            {{ $b->total_copies }}
                        </td>
                        <td class="py-3 px-4">
                            @if($avail > 0)
                                <span class="badge badge-success font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">{{ $avail }} Available</span>
                            @else
                                <span class="badge badge-danger font-weight-bold" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">All Issued</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button type="button" class="btn btn-xs btn-outline-dark font-weight-bold" data-toggle="modal" data-target="#editBookModal{{ $b->id }}" style="border-radius: 6px; border-color: #ECE4D8; background: #FFFFFF; font-size: 11.5px; padding: 4px 10px;">
                                <i class="icon-pencil mr-1"></i> Edit
                            </button>
                        </td>
                    </tr>

                    {{-- Edit Modal --}}
                    <div class="modal fade" id="editBookModal{{ $b->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" role="document">
                            <div class="modal-content lumora-modal-animated" style="border-radius: 18px; border: 1.5px solid #ECE4D8; overflow: hidden;">
                                <div class="modal-header py-3 px-4" style="background: #10223D; color: #FAF6F0;">
                                    <h5 class="modal-title font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                                        <i class="icon-pencil mr-2 text-warning"></i> Edit Book Details
                                    </h5>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <form method="POST" action="{{ route('librarian.books.update', $b->id) }}">
                                    @csrf
                                    <div class="modal-body p-4">
                                        <div class="form-group mb-3">
                                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Book Title <span class="text-danger">*</span></label>
                                            <input type="text" name="name" value="{{ $b->name }}" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Author</label>
                                            <input type="text" name="author" value="{{ $b->author }}" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Category / Classification</label>
                                                <input type="text" name="book_type" value="{{ $b->book_type }}" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                                            </div>
                                            <div class="col-6">
                                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Total Copies</label>
                                                <input type="number" name="total_copies" value="{{ $b->total_copies }}" required min="1" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                                            </div>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Shelf Stack Location</label>
                                            <input type="text" name="location" value="{{ $b->location }}" class="form-control" placeholder="e.g. Shelf B-04" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                                        </div>
                                    </div>
                                    <div class="modal-footer py-3 px-4" style="background: #FAF6F0; border-top: 1.5px solid #ECE4D8;">
                                        <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                                        <button type="submit" class="btn btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 10px;">Save Updates</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No books in catalog. Click "+ Add New Book" above!</td>
                        <td colspan="6" class="text-center py-4 text-muted">No books in catalog. Click Add New Book above.</td>
                    </tr>
                    @endforelse

                    {{-- Dynamic Empty Search State --}}
                    <tr id="noBookMatchRow" style="display: none;">
                        <td colspan="6" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center justify-content-center">
                                <i class="icon-search4 text-muted mb-2" style="font-size: 32px; opacity: 0.5;"></i>
                                <h6 class="font-weight-bold text-dark mb-1">No Matching Books Found</h6>
                                <p class="text-muted mb-3" style="font-size: 13px;">No book matches your current query. Try adjusting your spelling or shelf filter.</p>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearBookFilter()" style="border-radius: 8px;">
                                    Clear Search
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-3 px-4 border-top" style="border-color: #ECE4D8 !important;">
            {{ $books->links() }}
        </div>
    </div>
</div>

@foreach($books as $b)
    {{-- Edit Modal --}}
    <div class="modal fade" id="editBookModal{{ $b->id }}" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content lumora-modal-animated" style="border-radius: 18px; border: 1.5px solid #ECE4D8; overflow: hidden;">
                <div class="modal-header py-3 px-4" style="background: #10223D; color: #FAF6F0;">
                    <h5 class="modal-title font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                        <i class="icon-pencil mr-2 text-warning"></i> Edit Book Details
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('librarian.books.update', $b->id) }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Book Title <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ $b->name }}" required class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Author</label>
                            <input type="text" name="author" value="{{ $b->author }}" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Category / Classification</label>
                                <input type="text" name="book_type" value="{{ $b->book_type }}" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                            </div>
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Total Copies</label>
                                <input type="number" name="total_copies" value="{{ $b->total_copies }}" required min="1" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Shelf Stack Location</label>
                            <input type="text" name="location" value="{{ $b->location }}" class="form-control" placeholder="e.g. Shelf B-04" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                        </div>
                    </div>
                    <div class="modal-footer py-3 px-4" style="background: #FAF6F0; border-top: 1.5px solid #ECE4D8;">
                        <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                        <button type="submit" class="btn btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 10px;">Save Updates</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- Add New Book Modal --}}
<div class="modal fade" id="newBookModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content lumora-modal-animated" style="border-radius: 18px; border: 1.5px solid #ECE4D8; overflow: hidden;">
            <div class="modal-header py-3 px-4" style="background: #10223D; color: #FAF6F0;">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                    <i class="icon-plus3 mr-2 text-warning"></i> Add New Book to Catalog
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('librarian.books.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Book Title <span class="text-danger">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Modern Organic Chemistry" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Author</label>
                        <input type="text" name="author" placeholder="e.g. Dr. Robert Solomon" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Category / Classification</label>
                            <input type="text" name="book_type" placeholder="e.g. Science & Technology" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Total Copies</label>
                            <input type="number" name="total_copies" value="10" required min="1" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Shelf Stack Location</label>
                        <input type="text" name="location" placeholder="e.g. Shelf C-12" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13.5px; height: 40px;">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Description / Abstract</label>
                        <textarea name="description" rows="2" placeholder="Brief synopsis or reference notes…" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4" style="background: #FAF6F0; border-top: 1.5px solid #ECE4D8;">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold shadow-sm" style="border-radius: 10px;">Add to Catalog</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function filterBooks() {
    var val = document.getElementById('liveBookSearch').value.toLowerCase().trim();
    var rows = document.querySelectorAll('.book-row');
    var visibleCount = 0;
    rows.forEach(function(row) {
        var txt = row.getAttribute('data-search') || '';
        if (!val || txt.indexOf(val) !== -1) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    var emptyRow = document.getElementById('noBookMatchRow');
    if (emptyRow) {
        emptyRow.style.display = visibleCount === 0 ? '' : 'none';
    }
}

function clearBookFilter() {
    var input = document.getElementById('liveBookSearch');
    if (input) {
        input.value = '';
        filterBooks();
    }
}
</script>

@endsection
