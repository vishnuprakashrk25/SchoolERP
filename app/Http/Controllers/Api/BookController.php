<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\LibrarySubject;

class BookController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/books",
     *      operationId="getBooksList",
     *      tags={"6. Library - Books"},
     *      summary="List all library books (Book List)",
     *      description="Returns book list with category, subject, rack, and availability info",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="search", in="query", required=false, description="Search by title, author, book_no, ISBN", @OA\Schema(type="string")),
     *      @OA\Parameter(name="category_id", in="query", required=false, description="Filter by Category ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="subject_id", in="query", required=false, description="Filter by Subject ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="rack_number", in="query", required=false, description="Filter by Rack Number", @OA\Schema(type="string")),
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
        $query = Book::with([
            'category:id,name',
            'subject:id,name,subject_code'
        ])->latest();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->input('subject_id'));
        }

        if ($request->filled('rack_number')) {
            $query->where('rack_number', $request->input('rack_number'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author_name', 'like', "%{$search}%")
                  ->orWhere('publisher_name', 'like', "%{$search}%")
                  ->orWhere('book_no', 'like', "%{$search}%")
                  ->orWhere('isbn_no', 'like', "%{$search}%")
                  ->orWhere('rack_number', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('subject', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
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
     *      path="/api/books",
     *      operationId="storeBook",
     *      tags={"6. Library - Books"},
     *      summary="Store a new book (Add Book)",
     *      description="Creates a new library book record with optional cover photo upload",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  required={"title"},
     *                  @OA\Property(property="title", type="string", example="Ikigai: The Japanese Secret to a Long and Happy Life"),
     *                  @OA\Property(property="category_id", type="integer", example=1),
     *                  @OA\Property(property="subject_id", type="integer", example=1),
     *                  @OA\Property(property="book_no", type="string", example="3232323"),
     *                  @OA\Property(property="isbn_no", type="string", example="2232"),
     *                  @OA\Property(property="publisher_name", type="string", example="Penguin Books"),
     *                  @OA\Property(property="author_name", type="string", example="Hector Garcia"),
     *                  @OA\Property(property="rack_number", type="string", example="32"),
     *                  @OA\Property(property="quantity", type="integer", example=5),
     *                  @OA\Property(property="book_price", type="number", format="float", example=300.00),
     *                  @OA\Property(property="description", type="string", example="The Japanese secret to finding purpose in life."),
     *                  @OA\Property(property="cover_photo", type="string", format="binary")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Book added successfully"),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'          => 'required|string|max:255',
            'category_id'    => 'nullable|exists:book_categories,id',
            'subject_id'     => 'nullable|exists:library_subjects,id',
            'book_no'        => 'nullable|string|max:100',
            'isbn_no'        => 'nullable|string|max:100',
            'publisher_name' => 'nullable|string|max:255',
            'author_name'    => 'nullable|string|max:255',
            'rack_number'    => 'nullable|string|max:100',
            'quantity'       => 'nullable|integer|min:1',
            'book_price'     => 'nullable|numeric|min:0',
            'description'    => 'nullable|string',
            'cover_photo'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $request->only([
            'title',
            'category_id',
            'subject_id',
            'book_no',
            'isbn_no',
            'publisher_name',
            'author_name',
            'rack_number',
            'quantity',
            'book_price',
            'description',
        ]);

        $quantity = (int) ($data['quantity'] ?? 1);
        $data['quantity'] = $quantity;
        $data['available_quantity'] = $quantity;

        // Handle cover photo upload
        if ($request->hasFile('cover_photo')) {
            $file = $request->file('cover_photo');
            $fileName = 'book_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/books'), $fileName);
            $data['cover_photo'] = 'uploads/books/' . $fileName;
        }

        $book = Book::create($data);
        $book->load(['category:id,name', 'subject:id,name,subject_code']);

        return response()->json([
            'success' => true,
            'message' => 'Book added successfully',
            'data'    => $book
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/books/{id}",
     *      operationId="getBookById",
     *      tags={"6. Library - Books"},
     *      summary="Get book details (Book Preview)",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function show($id)
    {
        $book = Book::with([
            'category:id,name',
            'subject:id,name,subject_code',
            'activeIssues.member:id,name,member_type,member_id,phone'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $book
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/books/{id}",
     *      operationId="updateBook",
     *      tags={"6. Library - Books"},
     *      summary="Update book information",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  @OA\Property(property="title", type="string"),
     *                  @OA\Property(property="category_id", type="integer"),
     *                  @OA\Property(property="subject_id", type="integer"),
     *                  @OA\Property(property="book_no", type="string"),
     *                  @OA\Property(property="isbn_no", type="string"),
     *                  @OA\Property(property="publisher_name", type="string"),
     *                  @OA\Property(property="author_name", type="string"),
     *                  @OA\Property(property="rack_number", type="string"),
     *                  @OA\Property(property="quantity", type="integer"),
     *                  @OA\Property(property="book_price", type="number", format="float"),
     *                  @OA\Property(property="description", type="string"),
     *                  @OA\Property(property="cover_photo", type="string", format="binary")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title'          => 'sometimes|required|string|max:255',
            'category_id'    => 'nullable|exists:book_categories,id',
            'subject_id'     => 'nullable|exists:library_subjects,id',
            'book_no'        => 'nullable|string|max:100',
            'isbn_no'        => 'nullable|string|max:100',
            'publisher_name' => 'nullable|string|max:255',
            'author_name'    => 'nullable|string|max:255',
            'rack_number'    => 'nullable|string|max:100',
            'quantity'       => 'nullable|integer|min:1',
            'book_price'     => 'nullable|numeric|min:0',
            'description'    => 'nullable|string',
            'cover_photo'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $request->only([
            'title',
            'category_id',
            'subject_id',
            'book_no',
            'isbn_no',
            'publisher_name',
            'author_name',
            'rack_number',
            'book_price',
            'description',
        ]);

        // If quantity is modified, adjust available_quantity accordingly
        if ($request->filled('quantity')) {
            $newQuantity = (int) $request->input('quantity');
            $activeIssuedCount = $book->activeIssues()->count();
            $data['quantity'] = $newQuantity;
            $data['available_quantity'] = max(0, $newQuantity - $activeIssuedCount);
        }

        // Handle cover photo upload
        if ($request->hasFile('cover_photo')) {
            $file = $request->file('cover_photo');
            $fileName = 'book_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/books'), $fileName);
            $data['cover_photo'] = 'uploads/books/' . $fileName;
        }

        $book->update($data);
        $book->load(['category:id,name', 'subject:id,name,subject_code']);

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully',
            'data'    => $book
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/books/{id}",
     *      operationId="deleteBook",
     *      tags={"6. Library - Books"},
     *      summary="Delete book",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(
     *          response=200,
     *          description="Deleted"
     *      )
     * )
     */
    public function destroy($id)
    {
        $book = Book::findOrFail($id);

        if ($book->activeIssues()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete book with active issued copies. Please return them first.'
            ], 422);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book deleted successfully'
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/books-form-data",
     *      operationId="getBooksFormData",
     *      tags={"6. Library - Books"},
     *      summary="Get form dropdown data (Categories & Subjects) for Add Book screen",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function formData()
    {
        $categories = BookCategory::select('id', 'name')->orderBy('name')->get();
        $subjects = LibrarySubject::select('id', 'name', 'category_id', 'subject_code')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'categories' => $categories,
                'subjects'   => $subjects,
            ]
        ]);
    }
}
