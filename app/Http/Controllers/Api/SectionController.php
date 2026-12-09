<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator;
use Illuminate\Http\Request;
use App\Models\Section;

class SectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *      path="/api/sections",
     *      operationId="getSectionsList",
     *      tags={"3. Academic Infrastructure - Section"},
     *      summary="Get list of Sections",
     *      description="Returns list of Sections. Teachers automatically see only their assigned sections.",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="class_id", in="query", required=false, description="Filter sections by class ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="teacher_id", in="query", required=false, description="Filter sections by teacher ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="my_sections", in="query", required=false, description="Filter sections assigned to currently logged-in teacher", @OA\Schema(type="boolean")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(
     *                  @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="class_id", type="integer"),
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
     *                  @OA\Property(property="deleted_at", type="string")
     *                  )
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      )
     *     )
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? auth('sanctum')->user();
        $teacherId = null;

        if ($request->filled('teacher_id')) {
            $teacherId = $request->teacher_id;
        } elseif ($user) {
            $isTeacher = $user->hasRole('teacher') || $user->hasRole('Teacher') || ($user->staff && strcasecmp($user->staff->role, 'teacher') === 0);
            $isAdmin = $user->hasAnyRole(['super-admin', 'admin', 'Super Admin', 'Admin', 'principal', 'Principal']);

            if (($isTeacher && !$isAdmin) || $request->boolean('my_sections') || $request->boolean('only_my')) {
                $teacherId = $user->staff?->id ?? \App\Models\Staff::where('user_id', $user->id)->value('id');
            }
        }

        $query = Section::with('class')->withCount('students');

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($teacherId) {
            $query->where(function ($q) use ($teacherId) {
                $q->whereHas('classTeachers', function ($ct) use ($teacherId) {
                    $ct->where('teacher_id', $teacherId);
                })->orWhereHas('classSubjects', function ($cs) use ($teacherId) {
                    $cs->where('teacher_id', $teacherId);
                })->orWhereHas('class.classSubjects', function ($cs) use ($teacherId) {
                    $cs->where('teacher_id', $teacherId)->whereNull('section_id');
                });
            });
        }

        $data = $query->latest()->get();

        // When listing sections without a class_id filter, return unique section names
        // (preferring master template rows with class_id = null) to avoid duplicate rows in Section List,
        // and attach all classes that currently use each section name.
        if (!$request->filled('class_id') && !$teacherId && !$request->boolean('all_rows')) {
            $classesByName = [];
            foreach ($data as $sec) {
                $key = strtolower(trim((string) $sec->name));
                if ($sec->class) {
                    $classesByName[$key][$sec->class->id] = [
                        'id'   => $sec->class->id,
                        'name' => $sec->class->name,
                    ];
                }
            }

            $data = $data->sortBy(fn ($s) => $s->class_id === null ? 0 : 1)
                ->unique(fn ($s) => strtolower(trim((string) $s->name)))
                ->map(function ($s) use ($classesByName) {
                    $key = strtolower(trim((string) $s->name));
                    $s->setAttribute('classes', array_values($classesByName[$key] ?? []));
                    return $s;
                })
                ->values();
        }

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    /**
     * @OA\Post(
     *      path="/api/sections",
     *      operationId="storeSection",
     *      tags={"3. Academic Infrastructure - Section"},
     *      summary="Store new section",
     *      description="Returns saved section data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="class_id", type="integer", nullable=true, example=null, description="Optional class ID; leave null for a master section"),
     *              @OA\Property(property="name", type="string", example="Science")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Success"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="class_id", type="integer", nullable=true),
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
     *                  @OA\Property(property="deleted_at", type="string")
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      )
     * )
     */
        public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'nullable|exists:classes,id',
            'name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $name = trim($request->input('name'));
        $classId = $request->input('class_id');

        $item = Section::firstOrCreate(
            [
                'class_id' => $classId,
                'name'     => $name,
            ],
            $request->except(['class_id', 'name'])
        );

        return response()->json([
            'success' => true,
            'data' => $item
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *      path="/api/sections/{id}",
     *      operationId="getSectionById",
     *      tags={"3. Academic Infrastructure - Section"},
     *      summary="Get section information",
     *      description="Returns section data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Section id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Success"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="class_id", type="integer"),
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
     *                  @OA\Property(property="deleted_at", type="string")
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      )
     * )
     */
        public function show($id)
    {
        $item = Section::findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * @OA\Put(
     *      path="/api/sections/{id}",
     *      operationId="updateSection",
     *      tags={"3. Academic Infrastructure - Section"},
     *      summary="Update existing section",
     *      description="Returns updated section data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Section id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="class_id", type="integer", nullable=true, example=null, description="Optional class ID; leave null for a master section"),
     *              @OA\Property(property="name", type="string", example="Science")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Success"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="class_id", type="integer", nullable=true),
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
     *                  @OA\Property(property="deleted_at", type="string")
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Resource Not Found"
     *      )
     * )
     */
        public function update(Request $request, $id)
    {
        $item = Section::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'class_id' => 'nullable|exists:classes,id',
            'name' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $oldName = $item->name;
        $wasMaster = $item->class_id === null;
        $item->update($request->all());

        if ($wasMaster && $oldName !== $item->name) {
            Section::where('name', $oldName)->update(['name' => $item->name]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Updated',
            'data' => $item
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    /**
     * @OA\Delete(
     *      path="/api/sections/{id}",
     *      operationId="deleteSection",
     *      tags={"3. Academic Infrastructure - Section"},
     *      summary="Delete existing section",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Section id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\Response(
     *          response=204,
     *          description="Successful operation"
     *       ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Resource Not Found"
     *      )
     * )
     */
        public function destroy($id)
    {
        $item = Section::findOrFail($id);
        $item->delete();
        return response()->json([
            'success' => true,
            'message' => 'Deleted'
        ]);
    }
}
