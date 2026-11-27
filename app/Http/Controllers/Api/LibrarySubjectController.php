<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\LibrarySubject;
use App\Models\BookCategory;

class LibrarySubjectController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/library-subjects",
     *      operationId="getLibrarySubjectsList",
     *      tags={"6. Library - Subject"},
     *      summary="List all library subjects",
     *      description="Returns library subjects list with category details, search, and category filters",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="search", in="query", required=false, description="Search by subject name or code", @OA\Schema(type="string")),
     *      @OA\Parameter(name="category_id", in="query", required=false, description="Filter by category ID", @OA\Schema(type="integer")),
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
        $query = LibrarySubject::with('category:id,name')->withCount('books')->latest();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('subject_code', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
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
     *      path="/api/library-subjects",
     *      operationId="storeLibrarySubject",
     *      tags={"6. Library - Subject"},
     *      summary="Create a new library subject",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="name", type="string", example="Physics"),
     *              @OA\Property(property="category_id", type="integer", example=1),
     *              @OA\Property(property="subject_code", type="string", example="3273246")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Library subject created successfully"),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|max:255',
            'category_id'  => 'nullable|exists:book_categories,id',
            'subject_code' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item = LibrarySubject::create($request->only(['name', 'category_id', 'subject_code']));
        $item->load('category:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Library subject created successfully',
            'data'    => $item
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/library-subjects/{id}",
     *      operationId="getLibrarySubjectById",
     *      tags={"6. Library - Subject"},
     *      summary="Get library subject details",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function show($id)
    {
        $item = LibrarySubject::with('category:id,name')->withCount('books')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $item
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/library-subjects/{id}",
     *      operationId="updateLibrarySubject",
     *      tags={"6. Library - Subject"},
     *      summary="Update library subject",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string"),
     *              @OA\Property(property="category_id", type="integer"),
     *              @OA\Property(property="subject_code", type="string")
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
        $item = LibrarySubject::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'         => 'sometimes|required|string|max:255',
            'category_id'  => 'nullable|exists:book_categories,id',
            'subject_code' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item->update($request->only(['name', 'category_id', 'subject_code']));
        $item->load('category:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Library subject updated successfully',
            'data'    => $item
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/library-subjects/{id}",
     *      operationId="deleteLibrarySubject",
     *      tags={"6. Library - Subject"},
     *      summary="Delete library subject",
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
        $item = LibrarySubject::findOrFail($id);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Library subject deleted successfully'
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/library-subjects-dropdown",
     *      operationId="getLibrarySubjectsDropdown",
     *      tags={"6. Library - Subject"},
     *      summary="Get dropdown list of subjects and categories for form selects",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function dropdown()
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
