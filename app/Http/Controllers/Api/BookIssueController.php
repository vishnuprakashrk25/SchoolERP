<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\BookIssue;
use App\Models\Book;
use App\Models\LibraryMember;
use App\Models\LibrarySubject;

class BookIssueController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/all-issued-books",
     *      operationId="getAllIssuedBooksList",
     *      tags={"6. Library - Issue & Return"},
     *      summary="List all issued books (All Issued Book screen)",
     *      description="Returns table of issued books with member, book, author, subject, issue date, and return/due date. Filterable by book, book_no, subject, member, or status.",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="book_id", in="query", required=false, description="Filter by book ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="book_no", in="query", required=false, description="Filter by Book No / ID", @OA\Schema(type="string")),
     *      @OA\Parameter(name="subject_id", in="query", required=false, description="Filter by Subject ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="member_id", in="query", required=false, description="Filter by Member ID (custom ID or PK)", @OA\Schema(type="string")),
     *      @OA\Parameter(name="status", in="query", required=false, description="Filter status (issued, returned, overdue)", @OA\Schema(type="string")),
     *      @OA\Parameter(name="search", in="query", required=false, description="Search across book title, member name, author, book no", @OA\Schema(type="string")),
     *      @OA\Parameter(name="limit", in="query", required=false, description="Items per page (or -1 for all)", @OA\Schema(type="integer", default=15)),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *          )
     *      )
     * )
     */
    public function index(Request $request)
    {
        $query = BookIssue::with([
            'book:id,title,book_no,isbn_no,author_name,subject_id,category_id,cover_photo',
            'book.subject:id,name,subject_code',
            'book.category:id,name',
            'member:id,name,member_type,member_id,email,phone',
        ])->latest('issue_date');

        if ($request->filled('book_id')) {
            $query->where('book_id', $request->input('book_id'));
        }

        if ($request->filled('book_no')) {
            $bookNo = trim($request->input('book_no'));
            $query->whereHas('book', function ($bq) use ($bookNo) {
                $bq->where('book_no', 'like', "%{$bookNo}%")
                   ->orWhere('id', $bookNo);
            });
        }

        if ($request->filled('subject_id')) {
            $subjectId = $request->input('subject_id');
            $query->whereHas('book', function ($bq) use ($subjectId) {
                $bq->where('subject_id', $subjectId);
            });
        }

        if ($request->filled('member_id')) {
            $memberId = trim($request->input('member_id'));
            $query->where(function ($q) use ($memberId) {
                $q->where('library_member_id', $memberId)
                  ->orWhereHas('member', function ($mq) use ($memberId) {
                      $mq->where('member_id', $memberId)
                         ->orWhere('name', 'like', "%{$memberId}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $status = strtolower($request->input('status'));
            if ($status === 'overdue') {
                $query->where('status', 'issued')
                      ->where('due_date', '<', Carbon::today()->toDateString());
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', function ($bq) use ($search) {
                    $bq->where('title', 'like', "%{$search}%")
                       ->orWhere('book_no', 'like', "%{$search}%")
                       ->orWhere('isbn_no', 'like', "%{$search}%")
                       ->orWhere('author_name', 'like', "%{$search}%");
                })->orWhereHas('member', function ($mq) use ($search) {
                    $mq->where('name', 'like', "%{$search}%")
                       ->orWhere('member_id', 'like', "%{$search}%")
                       ->orWhere('phone', 'like', "%{$search}%");
                });
            });
        }

        $limit = $request->input('limit', 15);
        if ($limit == -1 || strtolower((string)$limit) === 'all') {
            $items = $query->get();
            return response()->json([
                'success' => true,
                'data'    => $items
            ]);
        }

        $paginator = $query->paginate((int)$limit);

        return response()->json([
            'success' => true,
            'data'    => $paginator->items(),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ]
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/library-issues",
     *      operationId="issueBook",
     *      tags={"6. Library - Issue & Return"},
     *      summary="Issue a book to a library member",
     *      description="Validates book availability, decrements available count, and creates an issue record",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"library_member_id","book_id","due_date"},
     *              @OA\Property(property="library_member_id", type="integer", example=1),
     *              @OA\Property(property="book_id", type="integer", example=1),
     *              @OA\Property(property="issue_date", type="string", format="date", example="2026-11-27", description="Defaults to today"),
     *              @OA\Property(property="due_date", type="string", format="date", example="2026-12-15"),
     *              @OA\Property(property="note", type="string", example="First edition copy")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Book Issued",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Book issued successfully"),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'library_member_id' => 'required|exists:library_members,id',
            'book_id'           => 'required|exists:books,id',
            'issue_date'        => 'nullable|date',
            'due_date'          => 'required|date|after_or_equal:issue_date',
            'note'              => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $book = Book::findOrFail($request->input('book_id'));

        if ($book->available_quantity <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'This book is currently out of stock (Available: 0).'
            ], 422);
        }

        $issueDate = $request->input('issue_date', Carbon::today()->toDateString());
        $dueDate   = $request->input('due_date');

        DB::beginTransaction();
        try {
            // Decrement available quantity
            $book->decrement('available_quantity');

            $issue = BookIssue::create([
                'library_member_id' => $request->input('library_member_id'),
                'book_id'           => $book->id,
                'issue_date'        => $issueDate,
                'due_date'          => $dueDate,
                'status'            => 'issued',
                'note'              => $request->input('note'),
            ]);

            DB::commit();

            $issue->load([
                'book:id,title,book_no,isbn_no,author_name,subject_id,category_id',
                'book.subject:id,name',
                'member:id,name,member_type,member_id,user_id,student_id,email,phone',
            ]);

            $memberUsers = [];
            if ($issue->member?->user_id) {
                $memberUsers[] = $issue->member->user_id;
            }
            if ($issue->member?->student_id) {
                $memberUsers = array_merge($memberUsers, \App\Services\ErpNotificationService::resolveParentUserIdsForStudents([$issue->member->student_id]));
            }
            $bookTitle = $issue->book?->title ?? 'Book';
            $dueInfo = $issue->due_date ? " Due: {$issue->due_date}." : '';
            \App\Services\ErpNotificationService::notifyRoles(
                ['Admin', 'Super Admin', 'Librarian'],
                'Book Issued',
                "Book '{$bookTitle}' issued to " . ($issue->member?->name ?? 'member') . ".{$dueInfo}",
                ['type' => 'book_issue', 'id' => $issue->id],
                'library',
                $memberUsers
            );

            return response()->json([
                'success' => true,
                'message' => 'Book issued successfully',
                'data'    => $issue
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to issue book: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *      path="/api/library-issues/{id}/return",
     *      operationId="returnIssuedBook",
     *      tags={"6. Library - Issue & Return"},
     *      summary="Return an issued book",
     *      description="Marks book as returned, increments available quantity, and records return date",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(
     *              @OA\Property(property="return_date", type="string", format="date", example="2026-11-27"),
     *              @OA\Property(property="note", type="string", example="Returned in good condition")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Returned successfully"
     *      )
     * )
     */
    public function returnBook(Request $request, $id)
    {
        $issue = BookIssue::findOrFail($id);

        if ($issue->status === 'returned') {
            return response()->json([
                'success' => false,
                'message' => 'This book has already been returned on ' . $issue->return_date
            ], 422);
        }

        $returnDate = $request->input('return_date', Carbon::today()->toDateString());

        DB::beginTransaction();
        try {
            $issue->update([
                'return_date' => $returnDate,
                'status'      => 'returned',
                'note'        => $request->input('note') ?? $issue->note,
            ]);

            // Increment available quantity on book
            $book = Book::find($issue->book_id);
            if ($book) {
                $book->increment('available_quantity');
            }

            DB::commit();

            $issue->load(['book:id,title', 'member:id,name,user_id,student_id']);
            $memberUsers = [];
            if ($issue->member?->user_id) {
                $memberUsers[] = $issue->member->user_id;
            }
            if ($issue->member?->student_id) {
                $memberUsers = array_merge($memberUsers, \App\Services\ErpNotificationService::resolveParentUserIdsForStudents([$issue->member->student_id]));
            }
            $bookTitle = $issue->book?->title ?? 'Book';
            \App\Services\ErpNotificationService::notifyRoles(
                ['Admin', 'Super Admin', 'Librarian'],
                'Book Returned',
                "Book '{$bookTitle}' returned by " . ($issue->member?->name ?? 'member') . " on {$returnDate}.",
                ['type' => 'book_return', 'id' => $issue->id],
                'library',
                $memberUsers
            );

            return response()->json([
                'success' => true,
                'message' => 'Book returned successfully',
                'data'    => $issue
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to return book: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *      path="/api/library-issues/criteria",
     *      operationId="getIssuedBooksSearchCriteria",
     *      tags={"6. Library - Issue & Return"},
     *      summary="Get dropdown search criteria (Books and Subjects) for Screen 2 Search modal",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function searchCriteria()
    {
        $books = Book::select('id', 'title', 'book_no', 'isbn_no', 'subject_id')->orderBy('title')->get();
        $subjects = LibrarySubject::select('id', 'name', 'subject_code')->orderBy('name')->get();
        $members = LibraryMember::select('id', 'name', 'member_type', 'member_id')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'books'    => $books,
                'subjects' => $subjects,
                'members'  => $members,
            ]
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/library-members/{id}/issues",
     *      operationId="getMemberIssuedBooks",
     *      tags={"6. Library - Issue & Return"},
     *      summary="Get all books issued to a specific member",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function memberIssues($id)
    {
        $member = LibraryMember::findOrFail($id);

        $issues = BookIssue::where('library_member_id', $id)
            ->with([
                'book:id,title,book_no,isbn_no,author_name,subject_id,category_id,cover_photo',
                'book.subject:id,name',
                'book.category:id,name',
            ])
            ->latest('issue_date')
            ->get();

        return response()->json([
            'success' => true,
            'member'  => [
                'id'          => $member->id,
                'name'        => $member->name,
                'member_id'   => $member->member_id,
                'member_type' => $member->member_type,
                'email'       => $member->email,
                'phone'       => $member->phone,
            ],
            'summary' => [
                'total_issued'    => $issues->count(),
                'active_issued'   => $issues->where('status', 'issued')->count(),
                'returned'        => $issues->where('status', 'returned')->count(),
                'overdue'         => $issues->where('is_overdue', true)->count(),
            ],
            'data'    => $issues
        ]);
    }
}
