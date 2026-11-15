<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LibrarianApiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !in_array($user->user_type, ['librarian', 'admin', 'school_owner', 'super_admin'])) {
                return response()->json(['ok' => false, 'message' => 'Unauthorized library management access.'], 403);
            }
            return $next($request);
        });
    }

    /**
     * GET /api/v1/librarian/dashboard
     */
    public function dashboard(): JsonResponse
    {
        $totalBooks   = Book::count();
        $totalIssued  = BookRequest::where('status', 'issued')->count();
        $pendingReqs  = BookRequest::where('status', 'pending')->count();

        return response()->json([
            'ok'   => true,
            'data' => [
                'total_books'     => $totalBooks,
                'total_issued'    => $totalIssued,
                'pending_requests'=> $pendingReqs,
            ],
        ]);
    }

    /**
     * GET /api/v1/librarian/books
     */
    public function books(Request $request): JsonResponse
    {
        $query = Book::with('my_class');

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                  ->orWhere('author', 'LIKE', "%{$s}%")
                  ->orWhere('isbn', 'LIKE', "%{$s}%");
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
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:150',
            'author'      => 'required|string|max:150',
            'my_class_id' => 'required|exists:my_classes,id',
            'total_copies'=> 'required|integer|min:1',
            'isbn'        => 'nullable|string|max:50',
            'location'    => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['name', 'author', 'my_class_id', 'total_copies', 'isbn', 'location', 'url', 'description', 'book_type']);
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
        $book = Book::where('id', $id)->where('school_id', $request->user()->school_id)->firstOrFail();

        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|string|max:150',
            'author'      => 'sometimes|string|max:150',
            'my_class_id' => 'sometimes|exists:my_classes,id',
            'total_copies'=> 'sometimes|integer|min:1',
            'isbn'        => 'nullable|string|max:50',
            'location'    => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['name', 'author', 'my_class_id', 'total_copies', 'isbn', 'location', 'url', 'description', 'book_type']);
        $book->update($data);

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
        $book = Book::where('id', $id)->where('school_id', $request->user()->school_id)->firstOrFail();
        $book->delete();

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

        $validator = Validator::make($request->all(), [
            'book_id' => 'required|exists:books,id',
            'user_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $book = Book::where('id', $request->book_id)->where('school_id', $user->school_id)->firstOrFail();
        $borrower = User::where('id', $request->user_id)->where('school_id', $user->school_id)->firstOrFail();

        $req = BookRequest::create([
            'book_id'    => $book->id,
            'user_id'    => $borrower->id,
            'school_id'  => $user->school_id,
            'start_date' => date('Y-m-d'),
            'end_date'   => date('Y-m-d', strtotime('+14 days')),
            'status'     => 'issued',
        ]);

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
        $req = BookRequest::where('id', $id)->where('school_id', $user->school_id)->firstOrFail();
        $req->update(['status' => 'returned']);

        return response()->json([
            'ok'      => true,
            'message' => 'Book return logged and catalog updated.',
            'data'    => $req,
        ]);
    }
}
