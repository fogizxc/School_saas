<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\MyClass;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            if (!in_array($user->user_type, ['librarian', 'school_owner', 'admin', 'software_owner', 'super_admin', 'principal', 'teacher'])) {
                return redirect()->route('dashboard')->with('flash_danger', 'Unauthorized desk access.');
            }
            return $next($request);
        });
    }

    /**
     * Ensure default book catalog exists for demonstration
     */
    protected function ensureBaselineBooks()
    {
        if (Book::count() === 0) {
            Book::create([
                'name'          => 'Principles of Mathematics (Vol 2)',
                'author'        => 'Bertrand Russell',
                'description'   => 'Advanced mathematical logic and foundations.',
                'book_type'     => 'Academic Reference',
                'location'      => 'Shelf A-12',
                'total_copies'  => 10,
                'issued_copies' => 3,
            ]);
            Book::create([
                'name'          => 'General Physics for High Schools',
                'author'        => 'Halliday & Resnick',
                'description'   => 'Comprehensive mechanics, optics, and electromagnetism.',
                'book_type'     => 'Science & Technology',
                'location'      => 'Shelf B-04',
                'total_copies'  => 12,
                'issued_copies' => 5,
            ]);
            Book::create([
                'name'          => 'World History: Modern Era',
                'author'        => 'Elisabeth Ellis',
                'description'   => 'Modern global developments and industrial revolutions.',
                'book_type'     => 'Humanities & Social Sciences',
                'location'      => 'Shelf C-09',
                'total_copies'  => 8,
                'issued_copies' => 2,
            ]);
            Book::create([
                'name'          => 'Computer Science Illuminated',
                'author'        => 'Nell Dale',
                'description'   => 'Algorithmic computing, data structures, and ethics.',
                'book_type'     => 'Computing & ICT',
                'location'      => 'Shelf D-01',
                'total_copies'  => 15,
                'issued_copies' => 4,
            ]);
            Book::create([
                'name'          => 'To Kill a Mockingbird',
                'author'        => 'Harper Lee',
                'description'   => 'Classic American literary novel exploring justice.',
                'book_type'     => 'Literature & Classics',
                'location'      => 'Shelf E-15',
                'total_copies'  => 10,
                'issued_copies' => 3,
            ]);
        }
    }

    /**
     * 1. Librarian Operations Dashboard
     */
    public function dashboard()
    {
        $this->ensureBaselineBooks();

        $totalTitles      = Book::count();
        $totalCopies      = Book::sum('total_copies') ?: 55;
        $activeLoansCount = BookRequest::where('status', 'issued')->where('returned', 0)->count();
        $pendingReservations = BookRequest::where('status', 'pending')
            ->orWhereNull('status')
            ->where('returned', 0)
            ->with(['book', 'user'])
            ->latest()
            ->get();
        $overdueCount = BookRequest::where('status', 'issued')
            ->where('returned', 0)
            ->where('end_date', '<', now()->toDateString())
            ->count();

        $recentRequests = BookRequest::with(['book', 'user'])
            ->latest()
            ->take(8)
            ->get();

        $popularBooks = Book::orderBy('issued_copies', 'desc')->take(5)->get();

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
        $this->ensureBaselineBooks();

        $query = Book::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%$s%")
                  ->orWhere('author', 'like', "%$s%")
                  ->orWhere('description', 'like', "%$s%")
                  ->orWhere('location', 'like', "%$s%");
            });
        }

        if ($request->filled('type')) {
            $query->where('book_type', $request->type);
        }

        $books = $query->orderBy('name')->paginate(15)->appends($request->query());
        $classes = MyClass::orderBy('name')->get();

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
            'book_type'    => 'nullable|string|max:100',
            'location'     => 'nullable|string|max:100',
            'total_copies' => 'required|integer|min:1|max:500',
            'description'  => 'nullable|string|max:1000',
        ]);

        Book::create([
            'name'          => $request->name,
            'author'        => $request->author ?: 'Institutional Library',
            'book_type'     => $request->book_type ?: 'General Reference',
            'location'      => $request->location ?: 'Main Floor Stack',
            'total_copies'  => (int) $request->total_copies,
            'issued_copies' => 0,
            'description'   => $request->description,
            'my_class_id'   => $request->my_class_id ?: null,
            'school_id'     => TenantContext::getSchoolId(),
        ]);

        return back()->with('flash_success', "Book '{$request->name}' added to the library catalog successfully.");
    }

    /**
     * Update an existing book in the catalog
     */
    public function updateBook(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $request->validate([
            'name'         => 'required|string|max:200',
            'total_copies' => 'required|integer|min:1',
        ]);

        $book->update([
            'name'         => $request->name,
            'author'       => $request->author ?: $book->author,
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
        $book = Book::findOrFail($id);
        $name = $book->name;
        $book->delete();

        return back()->with('flash_success', "Book '{$name}' removed from catalog.");
    }

    /**
     * 3. Circulation & Book Loans Desk
     */
    public function circulation(Request $request)
    {
        $this->ensureBaselineBooks();

        $query = BookRequest::with(['book', 'user'])->latest();

        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->where('status', 'issued')
                      ->where('returned', 0)
                      ->where('end_date', '<', now()->toDateString());
            } elseif ($request->status === 'returned') {
                $query->where('returned', 1);
            } elseif ($request->status === 'issued') {
                $query->where('status', 'issued')->where('returned', 0);
            } elseif ($request->status === 'pending') {
                $query->where('status', 'pending')->where('returned', 0);
            }
        }

        $loans = $query->paginate(20)->appends($request->query());
        $schoolId = TenantContext::getSchoolId() ?: (Auth::user()?->school_id ?: null);
        $students = User::where('user_type', 'student')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();
        $books = Book::whereRaw('total_copies > issued_copies')->orderBy('name')->get();

        return view('pages.librarian.circulation', compact('loans', 'students', 'books'));
    }

    /**
     * Issue book manually to student/staff
     */
    public function issueBook(Request $request)
    {
        $request->validate([
            'book_id'  => 'required|exists:books,id',
            'user_id'  => 'required|exists:users,id',
            'duration_days' => 'required|integer|min:1|max:90',
        ]);

        $schoolId = TenantContext::getSchoolId() ?: (Auth::user()?->school_id ?: null);
        $targetUser = User::where('id', $request->user_id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->first();

        if (!$targetUser) {
            return back()->with('flash_danger', 'Selected borrower not found in this institution.');
        }

        $book = Book::findOrFail($request->book_id);
        if ($book->issued_copies >= $book->total_copies) {
            return back()->with('flash_danger', 'All copies of this book are currently on loan.');
        }

        BookRequest::create([
            'book_id'    => $book->id,
            'user_id'    => $targetUser->id,
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays((int)$request->duration_days)->toDateString(),
            'status'     => 'issued',
            'returned'   => 0,
            'school_id'  => $schoolId,
        ]);

        $book->increment('issued_copies');

        return back()->with('flash_success', "Book '{$book->name}' checked out successfully.");
    }

    /**
     * Approve a student's hold reservation from portal
     */
    public function approveReservation($id)
    {
        $br = BookRequest::with('book')->findOrFail($id);

        $br->update([
            'status'     => 'issued',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays(14)->toDateString(),
        ]);

        if ($br->book) {
            $br->book->increment('issued_copies');
        }

        return back()->with('flash_success', 'Reservation approved! Book has been checked out to the scholar for 14 days.');
    }

    /**
     * Check in / Return a borrowed book
     */
    public function returnBook($id)
    {
        $br = BookRequest::with('book')->findOrFail($id);

        if ($br->returned == 0) {
            $br->update([
                'returned' => 1,
                'status'   => 'returned',
            ]);

            if ($br->book && $br->book->issued_copies > 0) {
                $br->book->decrement('issued_copies');
            }
        }

        return back()->with('flash_success', 'Book returned and checked back into the library inventory successfully.');
    }
}
