<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\BookCategory;

class BookCategoryController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/book-categories",
     *      operationId="getBookCategoriesList",
     *      tags={"6. Library - Book Categories"},
     *      summary="List all book categories",
     *      description="Returns book categories list with optional search and pagination",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="search", in="query", required=false, description="Search by category name", @OA\Schema(type="string")),
     *      @OA\Parameter(name="limit", in="query", required=false, description="Per page (or -1 for all)", @OA\Schema(type="integer", default=15)),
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
        $query = BookCategory::withCount(['books', 'subjects'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where('name', 'like', "%{$search}%");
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
     *      path="/api/book-categories",
     *      operationId="storeBookCategory",
     *      tags={"6. Library - Book Categories"},
     *      summary="Create a new book category",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="name", type="string", example="Health"),
     *              @OA\Property(property="description", type="string", example="Health and medical books")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Book category created successfully"),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item = BookCategory::create($request->only(['name', 'description']));

        return response()->json([
            'success' => true,
            'message' => 'Book category created successfully',
            'data'    => $item
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/book-categories/{id}",
     *      operationId="getBookCategoryById",
     *      tags={"6. Library - Book Categories"},
     *      summary="Get book category details",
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
        $item = BookCategory::withCount(['books', 'subjects'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $item
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/book-categories/{id}",
     *      operationId="updateBookCategory",
     *      tags={"6. Library - Book Categories"},
     *      summary="Update book category",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string"),
     *              @OA\Property(property="description", type="string")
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
        $item = BookCategory::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item->update($request->only(['name', 'description']));

        return response()->json([
            'success' => true,
            'message' => 'Book category updated successfully',
            'data'    => $item
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/book-categories/{id}",
     *      operationId="deleteBookCategory",
     *      tags={"6. Library - Book Categories"},
     *      summary="Delete book category",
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
        $item = BookCategory::findOrFail($id);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book category deleted successfully'
        ]);
    }
}
