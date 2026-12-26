<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\Models\MyClass;
use App\User;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LibrarianApiController extends Controller
{
    private const BOOK_FIELDS = ['name', 'author', 'my_class_id', 'total_copies', 'isbn', 'location', 'url', 'description', 'book_type'];

    public function __construct()
    {
        $this->middleware(['auth:api,web']);
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !in_array($user->user_type, ['librarian', 'admin', 'school_owner', 'principal', 'software_owner', 'super_admin'])) {
                return response()->json(['ok' => false, 'message' => 'Unauthorized library management access.'], 403);
            }
            return $next($request);
        });
    }

    protected function validateJson(Request $request, array $rules): ?JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);
        if (!$validator->fails()) {
            return null;
        }

        return response()->json([
            'ok'      => false,
            'message' => 'Validation error',
            'errors'  => $validator->errors(),
        ], 422);
    }

    protected function findOwnedBook(Request $request, $id): Book
    {
        return Book::where('id', $id)
            ->where('school_id', $request->user()->school_id)
            ->firstOrFail();
    }

    /**
     * GET /api/v1/librarian/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $schoolId = $request->user()->school_id;
        $totalBooks = Book::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->count();
        $loanCounts = BookRequest::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('returned', false)
            ->whereIn('status', ['issued', 'pending', 'reserved'])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'ok'   => true,
            'data' => [
                'total_books'      => $totalBooks,
                'total_issued'     => (int) ($loanCounts['issued'] ?? 0),
                'pending_requests' => (int) (($loanCounts['pending'] ?? 0) + ($loanCounts['reserved'] ?? 0)),
            ],
        ]);
    }

    /**
     * GET /api/v1/librarian/books
     */
    public function books(Request $request): JsonResponse
    {
        $query = Book::when($request->user()->school_id, fn($q, $sid) => $q->where('school_id', $sid))->with('my_class');

        if ($request->filled('search')) {
            $s = $request->input('search');
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($s, $like) {
                $q->where('name', $like, "%{$s}%")
                  ->orWhere('author', $like, "%{$s}%")
                  ->orWhere('isbn', $like, "%{$s}%");
            });
        }

        $books = $query->paginate(20);

        return response()->json([
            'ok'   => true,
            'data' => $books,
        ]);
    }

    /**
     * POST /api/v1/librarian/books
     */
    public function storeBook(Request $request): JsonResponse
    {
        if ($error = $this->validateJson($request, [
            'name'         => 'required|string|max:150',
            'author'       => 'required|string|max:150',
            'my_class_id'  => 'required|exists:my_classes,id',
            'total_copies' => 'required|integer|min:1',
            'isbn'         => 'nullable|string|max:50',
            'location'     => 'nullable|string|max:100',
        ])) {
            return $error;
        }

        if ($request->filled('my_class_id')) {
            MyClass::where('id', $request->my_class_id)->where('school_id', $request->user()->school_id)->firstOrFail();
        }

        $data = $request->only(self::BOOK_FIELDS);
        $data['school_id'] = $request->user()->school_id;
        $book = Book::create($data);

        return response()->json([
            'ok'      => true,
            'message' => 'Book added to catalog successfully.',
            'data'    => $book,
        ]);
    }

    /**
     * PUT /api/v1/librarian/books/{id}
     */
    public function updateBook(Request $request, $id): JsonResponse
    {
        $book = $this->findOwnedBook($request, $id);

        if ($error = $this->validateJson($request, [
            'name'         => 'sometimes|string|max:150',
            'author'       => 'sometimes|string|max:150',
            'my_class_id'  => 'sometimes|exists:my_classes,id',
            'total_copies' => 'sometimes|integer|min:1',
            'isbn'         => 'nullable|string|max:50',
            'location'     => 'nullable|string|max:100',
        ])) {
            return $error;
        }

        if ($request->filled('my_class_id')) {
            MyClass::where('id', $request->my_class_id)->where('school_id', $request->user()->school_id)->firstOrFail();
        }

        $book->update($request->only(self::BOOK_FIELDS));

        return response()->json([
            'ok'      => true,
            'message' => 'Book details updated successfully.',
            'data'    => $book,
        ]);
    }

    /**
     * DELETE /api/v1/librarian/books/{id}
     */
    public function destroyBook(Request $request, $id): JsonResponse
    {
        $this->findOwnedBook($request, $id)->delete();

        return response()->json([
            'ok'      => true,
            'message' => 'Book removed from library catalog.',
        ]);
    }

    /**
     * GET /api/v1/librarian/circulation
     */
    public function circulation(Request $request): JsonResponse
    {
        $records = BookRequest::where('school_id', $request->user()->school_id)
            ->with(['book', 'user'])
            ->latest()
            ->paginate(25);

        return response()->json([
            'ok'   => true,
            'data' => $records,
        ]);
    }

    /**
     * POST /api/v1/librarian/issue
     */
    public function issueBook(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($error = $this->validateJson($request, [
            'book_id' => 'required|exists:books,id',
            'user_id' => 'required|exists:users,id',
        ])) {
            return $error;
        }

        if (!$request->user()->school_id && !in_array($request->user()->user_type, ['super_admin', 'software_owner'], true)) {
            return response()->json(['ok' => false, 'message' => 'Librarian account must be bound to an active institution.'], 403);
        }

        try {
            $req = DB::transaction(function () use ($request, $user) {
                $book = Book::where('id', $request->book_id)->where('school_id', $user->school_id)->lockForUpdate()->firstOrFail();
                if (($book->total_copies - ($book->issued_copies ?? 0)) <= 0) {
                    throw new DomainException('No available copies remain in stock to issue.');
                }
                $borrower = User::where('id', $request->user_id)->where('school_id', $user->school_id)->firstOrFail();

                $created = BookRequest::create([
                    'book_id'    => $book->id,
                    'user_id'    => $borrower->id,
                    'school_id'  => $user->school_id,
                    'start_date' => date('Y-m-d'),
                    'end_date'   => date('Y-m-d', strtotime('+14 days')),
                    'status'     => 'issued',
                    'returned'   => false,
                ]);
                $book->increment('issued_copies');
                return $created;
            });
        } catch (DomainException $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Book issued successfully.',
            'data'    => $req,
        ]);
    }

    /**
     * POST /api/v1/librarian/return/{id}
     */
    public function returnBook(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $req = DB::transaction(function () use ($id, $user) {
            $loan = BookRequest::where('id', $id)->where('school_id', $user->school_id)->lockForUpdate()->firstOrFail();
            if (!$loan->returned) {
                $loan->update([
                    'status'      => 'returned',
                    'returned'    => true,
                    'returned_at' => now(),
                ]);
                $book = Book::where('id', $loan->book_id)->lockForUpdate()->first();
                if ($book && ($book->issued_copies ?? 0) > 0) {
                    $book->decrement('issued_copies');
                }
            }
            return $loan->fresh();
        });

        return response()->json([
            'ok'      => true,
            'message' => 'Book return logged and catalog updated.',
            'data'    => $req,
        ]);
    }
}
