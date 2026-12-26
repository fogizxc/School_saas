<?php

namespace App\Http\Controllers\Librarian;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\FeeAuditLog;
use App\Models\MyClass;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user) {
                return redirect()->route('login');
            }
            if (!in_array($user->user_type, ['librarian', 'school_owner', 'admin', 'software_owner', 'super_admin', 'principal'])) {
                return redirect()->route('dashboard')->with('flash_danger', 'Unauthorized desk access.');
            }
            return $next($request);
        });
    }

    protected function resolveLibrarySchoolId(): ?int
    {
        $id = TenantContext::getSchoolId() ?: Auth::user()?->school_id;
        if (!$id && !Qs::userIsSuperAdmin()) {
            abort(403, 'TENANT SECURITY VIOLATION: Active institutional context required for Library Operations.');
        }
        return $id ? (int) $id : null;
    }

    /**
     * 1. Librarian Operations Dashboard (Scoped strictly to active institution)
     */
    public function dashboard()
    {
        $schoolId = $this->resolveLibrarySchoolId();

        $bookStats = Book::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->selectRaw('COUNT(*) as total_titles, COALESCE(SUM(total_copies), 0) as total_copies')
            ->toBase()
            ->first();
        $totalTitles = (int) ($bookStats->total_titles ?? 0);
        $totalCopies = (int) ($bookStats->total_copies ?? 0);
        $activeLoansCount = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('status', 'issued')
            ->where('returned', false)
            ->count();
        $pendingReservations = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'reserved'])
                  ->orWhereNull('status');
            })
            ->where('returned', false)
            ->with(['book', 'user'])
            ->latest()
            ->get();
        $overdueCount = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('status', 'issued')
            ->where('returned', false)
            ->where('end_date', '<', now()->toDateString())
            ->count();

        $recentRequests = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['book', 'user'])
            ->latest()
            ->take(8)
            ->get();

        $popularBooks = Book::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('issued_copies', 'desc')
            ->take(5)
            ->get();

        return view('pages.librarian.dashboard', compact(
            'totalTitles',
            'totalCopies',
            'activeLoansCount',
            'pendingReservations',
            'overdueCount',
            'recentRequests',
            'popularBooks'
        ));
    }

    /**
     * 2. Library Catalog & Books Directory
     */
    public function books(Request $request)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $query = Book::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId));

        if ($request->filled('search')) {
            $s = $request->search;
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($s, $like) {
                $q->where('name', $like, "%{$s}%")
                  ->orWhere('author', $like, "%{$s}%")
                  ->orWhere('isbn', $like, "%{$s}%")
                  ->orWhere('accession_no', $like, "%{$s}%")
                  ->orWhere('description', $like, "%{$s}%")
                  ->orWhere('location', $like, "%{$s}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('book_type', $request->type);
        }

        $books = $query->orderBy('name')->paginate(15)->appends($request->query());
        $classes = MyClass::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();

        return view('pages.librarian.books', compact('books', 'classes'));
    }

    /**
     * Store new book into the library catalog
     */
    public function storeBook(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:200',
            'author'       => 'nullable|string|max:150',
            'isbn'         => 'nullable|string|max:50',
            'accession_no' => 'nullable|string|max:50',
            'book_type'    => 'nullable|string|max:100',
            'location'     => 'nullable|string|max:100',
            'total_copies' => 'required|integer|min:1|max:500',
            'description'  => 'nullable|string|max:1000',
        ]);

        $schoolId = $this->resolveLibrarySchoolId();

        Book::create([
            'name'          => $request->name,
            'author'        => $request->author ?: 'Institutional Library',
            'isbn'          => $request->isbn ?: null,
            'accession_no'  => $request->accession_no ?: null,
            'book_type'     => $request->book_type ?: 'General Reference',
            'location'      => $request->location ?: 'Main Floor Stack',
            'total_copies'  => (int) $request->total_copies,
            'issued_copies' => 0,
            'description'   => $request->description,
            'my_class_id'   => $request->my_class_id ?: null,
            'school_id'     => $schoolId,
        ]);

        return back()->with('flash_success', "Book '{$request->name}' added to the library catalog successfully.");
    }

    /**
     * Update an existing book in the catalog
     */
    public function updateBook(Request $request, $id)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $book = $this->findScopedBook($schoolId, $id);

        $request->validate([
            'name'         => 'required|string|max:200',
            'isbn'         => 'nullable|string|max:50',
            'accession_no' => 'nullable|string|max:50',
            'total_copies' => 'required|integer|min:1',
        ]);

        $book->update([
            'name'         => $request->name,
            'author'       => $request->author ?: $book->author,
            'isbn'         => $request->has('isbn') ? ($request->isbn ?: null) : $book->isbn,
            'accession_no' => $request->has('accession_no') ? ($request->accession_no ?: null) : $book->accession_no,
            'book_type'    => $request->book_type ?: $book->book_type,
            'location'     => $request->location ?: $book->location,
            'total_copies' => (int) $request->total_copies,
            'description'  => $request->description ?: $book->description,
        ]);

        return back()->with('flash_success', "Book '{$book->name}' updated successfully.");
    }

    /**
     * Delete book from catalog
     */
    public function destroyBook($id)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $book = $this->findScopedBook($schoolId, $id);
        $name = $book->name;
        $book->delete();

        return back()->with('flash_success', "Book '{$name}' removed from catalog.");
    }

    /**
     * 3. Circulation & Book Loans Desk
     */
    public function circulation(Request $request)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $query = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['book', 'user'])
            ->latest();

        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->where('status', 'issued')
                      ->where('returned', false)
                      ->where('end_date', '<', now()->toDateString());
            } elseif ($request->status === 'returned') {
                $query->where('returned', true);
            } elseif ($request->status === 'issued') {
                $query->where('status', 'issued')->where('returned', false);
            } elseif ($request->status === 'pending') {
                $query->where('status', 'pending')->where('returned', false);
            }
        }

        $loans = $query->paginate(20)->appends($request->query());
        $students = User::where('user_type', 'student')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();
        $books = Book::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereRaw('total_copies > issued_copies')
            ->orderBy('name')
            ->get();

        return view('pages.librarian.circulation', compact('loans', 'students', 'books'));
    }

    /**
     * Issue book manually to student/staff
     */
    public function issueBook(Request $request)
    {
        $request->validate([
            'book_id'       => 'required|exists:books,id',
            'user_id'       => 'required|exists:users,id',
            'duration_days' => 'required|integer|min:1|max:90',
        ]);

        $schoolId = $this->resolveLibrarySchoolId();
        $targetUser = User::where('id', $request->user_id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->first();

        if (!$targetUser) {
            return back()->with('flash_danger', 'Selected borrower not found in this institution.');
        }

        $issued = DB::transaction(function () use ($request, $targetUser, $schoolId) {
            $book = $this->findScopedBook($schoolId, $request->book_id, true);

            if ($book->issued_copies >= $book->total_copies) {
                return null;
            }

            BookRequest::create([
                'book_id'    => $book->id,
                'user_id'    => $targetUser->id,
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays((int) $request->duration_days)->toDateString(),
                'status'     => 'issued',
                'returned'   => false,
                'school_id'  => $schoolId ?: $book->school_id,
            ]);

            $book->increment('issued_copies');
            return $book;
        });

        if (!$issued) {
            return back()->with('flash_danger', 'All copies of this book are currently on loan.');
        }

        return back()->with('flash_success', "Book '{$issued->name}' checked out successfully.");
    }

    /**
     * Approve a student's hold reservation from portal
     */
    public function approveReservation($id)
    {
        $schoolId = $this->resolveLibrarySchoolId();

        $result = DB::transaction(function () use ($id, $schoolId) {
            $br = BookRequest::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->lockForUpdate()
                ->findOrFail($id);

            if ($br->returned || $br->status === 'issued') {
                return 'already_processed';
            }

            if (in_array($br->status, ['reserved', 'pending'], true) || is_null($br->status)) {
                $book = Book::withoutGlobalScopes()
                    ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                    ->lockForUpdate()
                    ->find($br->book_id);
                if ($book) {
                    if ($book->issued_copies >= $book->total_copies) {
                        return 'unavailable';
                    }
                    $book->increment('issued_copies');
                }
            }

            $br->update([
                'status'     => 'issued',
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays(14)->toDateString(),
            ]);

            return 'ok';
        });

        if ($result === 'unavailable') {
            return back()->with('flash_danger', 'All copies of this book are currently on loan.');
        }

        return back()->with('flash_success', 'Reservation approved. Book has been checked out to the student for 14 days.');
    }

    /**
     * Check in / Return a borrowed book & automatically compute overdue late fine
     */
    public function returnBook($id)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $fineCalculated = 0.0;

        DB::transaction(function () use ($id, $schoolId, &$fineCalculated) {
            $br = BookRequest::withoutGlobalScopes()
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$br->returned) {
                $dailyRate = (float) (Qs::getSetting('library_daily_fine') ?: 10);
                if ($br->end_date) {
                    $dueDate = Carbon::parse($br->end_date)->startOfDay();
                    $today = now()->startOfDay();
                    if ($today->gt($dueDate)) {
                        $fineCalculated = round($dueDate->diffInDays($today) * $dailyRate, 2);
                    }
                }

                $br->update([
                    'returned'    => true,
                    'status'      => 'returned',
                    'returned_at' => now(),
                    'fine_amount' => $fineCalculated,
                    'fine_paid'   => $fineCalculated <= 0,
                ]);

                $book = Book::withoutGlobalScopes()
                    ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                    ->lockForUpdate()
                    ->find($br->book_id);
                if ($book && $book->issued_copies > 0) {
                    $book->decrement('issued_copies');
                }
            }
        });

        $msg = 'Book returned and checked back into the library inventory successfully.';
        if ($fineCalculated > 0) {
            $msg .= ' Overdue fine assessed: ₹' . number_format($fineCalculated, 2) . '.';
        }

        return back()->with('flash_success', $msg);
    }

    /**
     * Settle an assessed overdue library fine at the circulation counter
     */
    public function settleFine($id)
    {
        $schoolId = $this->resolveLibrarySchoolId();
        $br = BookRequest::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($id);

        $br->update(['fine_paid' => true]);

        FeeAuditLog::create([
            'school_id' => $br->school_id ?: $schoolId,
            'user_id' => Auth::id(),
            'action' => 'library_fine_settled',
            'amount' => (float) $br->fine_amount,
            'reference' => 'LIB-FINE-' . $br->id,
            'details' => "Library overdue fine settled for BookRequest #{$br->id}.",
            'ip_address' => request()->ip(),
        ]);

        return back()->with('flash_success', 'Overdue fine of ₹' . number_format((float) $br->fine_amount, 2) . ' marked as settled.');
    }

    protected function findScopedBook(?int $schoolId, $id, bool $lock = false): Book
    {
        return Book::withoutGlobalScopes()
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->when($lock, fn($q) => $q->lockForUpdate())
            ->findOrFail($id);
    }
}
