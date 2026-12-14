<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use Illuminate\Http\Request;
use App\Models\Section;
use Illuminate\Support\Facades\Validator;

class ClassController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/classes",
     *      operationId="getClassesList",
     *      tags={"3. Academic Infrastructure - Class"},
     *      summary="Get list of Classes",
     *      description="Returns list of Classes. Teachers automatically see only their assigned classes and sections.",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="teacher_id", in="query", required=false, description="Filter classes by teacher ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="my_classes", in="query", required=false, description="Filter classes assigned to currently logged-in teacher", @OA\Schema(type="boolean")),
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
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="branch_id", type="integer"),
     *                  @OA\Property(property="academic_year_id", type="integer"),
     *                  @OA\Property(property="academic_category_id", type="integer", nullable=true, example=6),
     *                  @OA\Property(property="category_id", type="integer", nullable=true, example=6),
     *                  @OA\Property(
     *                      property="academic_category",
     *                      type="object",
     *                      nullable=true,
     *                      @OA\Property(property="id", type="integer"),
     *                      @OA\Property(property="name", type="string"),
     *                      @OA\Property(property="description", type="string")
     *                  ),
     *                  @OA\Property(
     *                      property="category",
     *                      type="object",
     *                      nullable=true,
     *                      @OA\Property(property="id", type="integer"),
     *                      @OA\Property(property="name", type="string")
     *                  ),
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

            if (($isTeacher && !$isAdmin) || $request->boolean('my_classes') || $request->boolean('only_my')) {
                $teacherId = $user->staff?->id ?? \App\Models\Staff::where('user_id', $user->id)->value('id');
            }
        }

        $query = Classes::withCount('students')->with([
            'academicYear',
            'academicCategory:id,name,description',
            'category:id,name',
            'sections' => function ($secQ) use ($teacherId) {
                $secQ->withCount('students');
                if ($teacherId) {
                    $secQ->where(function ($q) use ($teacherId) {
                        $q->whereHas('classTeachers', function ($ct) use ($teacherId) {
                            $ct->where('teacher_id', $teacherId);
                        })->orWhereHas('classSubjects', function ($cs) use ($teacherId) {
                            $cs->where('teacher_id', $teacherId);
                        })->orWhereHas('class.classSubjects', function ($cs) use ($teacherId) {
                            $cs->where('teacher_id', $teacherId)->whereNull('section_id');
                        });
                    });
                }
            }
        ]);

        if ($teacherId) {
            $query->where(function ($q) use ($teacherId) {
                $q->whereHas('classTeachers', function ($ct) use ($teacherId) {
                    $ct->where('teacher_id', $teacherId);
                })->orWhereHas('classSubjects', function ($cs) use ($teacherId) {
                    $cs->where('teacher_id', $teacherId);
                });
            });
        }

        $classes = $query->get();

        return response()->json([
            'success' => true,
            'data' => $classes
        ]);
    }
    /**
     * @OA\Post(
     *      path="/api/classes",
     *      operationId="storeClass",
     *      tags={"3. Academic Infrastructure - Class"},
     *      summary="Store new class",
     *      description="Returns saved class data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="name", type="string", example="Class 3"),
     *              @OA\Property(property="academic_year_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="branch_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="academic_category_id", type="integer", nullable=true, example=6, description="Academic category ID (e.g. Rainbow - 3, Planet, Galaxy HS, etc.) - alias: category_id"),
     *              @OA\Property(property="sections", type="array", @OA\Items(type="string"), example={"A", "B"}, description="Array of section names or IDs to attach to this class")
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
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="branch_id", type="integer"),
     *                  @OA\Property(property="academic_year_id", type="integer"),
     *                  @OA\Property(property="academic_category_id", type="integer", nullable=true),
     *                  @OA\Property(property="category_id", type="integer", nullable=true),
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
        $input = $request->all();
        foreach (['branch_id', 'academic_year_id', 'category_id', 'academic_category_id'] as $k) {
            if (array_key_exists($k, $input) && ($input[$k] === '' || (is_string($input[$k]) && trim($input[$k]) === ''))) {
                $input[$k] = null;
            }
        }
        if (isset($input['category_id']) && !isset($input['academic_category_id'])) {
            $input['academic_category_id'] = $input['category_id'];
        } elseif (isset($input['academic_category_id']) && !isset($input['category_id'])) {
            $input['category_id'] = $input['academic_category_id'];
        }

        $validator = Validator::make($input, [
            'name' => 'required',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'branch_id' => 'nullable|exists:branches,id',
            'academic_category_id' => 'nullable|exists:academic_categories,id',
            'category_id' => 'nullable|exists:academic_categories,id',
            'sections' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $input;
        if (!$request->filled('branch_id')) {
            $data['branch_id'] = ($request->user() && $request->user()->branch_id) ? $request->user()->branch_id : null;
        }

        $class = Classes::create($data);

        $rawSections = $request->input('sections', $request->input('section_ids', []));
        if (is_array($rawSections) && !empty($rawSections)) {
            $sectionNames = $this->resolveSectionNames($rawSections);
            foreach ($sectionNames as $sectionName) {
                Section::firstOrCreate([
                    'class_id' => $class->id,
                    'name' => $sectionName
                ]);
            }
        }

        $class->loadCount('students')->load([
            'academicYear',
            'category:id,name',
            'sections' => fn ($q) => $q->withCount('students'),
        ]);

        return response()->json([
            'success'=>true,
            'data'=>$class
        ]);
    }
    /**
     * @OA\Get(
     *      path="/api/classes/{id}",
     *      operationId="getClassById",
     *      tags={"3. Academic Infrastructure - Class"},
     *      summary="Get class information",
     *      description="Returns class data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Class id",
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
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="branch_id", type="integer"),
     *                  @OA\Property(property="academic_year_id", type="integer"),
     *                  @OA\Property(property="category_id", type="integer", nullable=true),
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
        $class = Classes::with(['academicYear', 'category:id,name', 'sections'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $class
        ]);
    }
    /**
     * @OA\Put(
     *      path="/api/classes/{id}",
     *      operationId="updateClass",
     *      tags={"3. Academic Infrastructure - Class"},
     *      summary="Update existing class",
     *      description="Returns updated class data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Class id",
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
     *              @OA\Property(property="name", type="string", example="name"),
     *              @OA\Property(property="academic_year_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="branch_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="category_id", type="integer", nullable=true, example=1, description="Student category ID"),
     *              @OA\Property(property="sections", type="array", @OA\Items(type="string"), example={"A", "B"}, description="Array of section names or IDs to attach to this class")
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
     *                  @OA\Property(property="name", type="string"),
     *                  @OA\Property(property="branch_id", type="integer"),
     *                  @OA\Property(property="academic_year_id", type="integer"),
     *                  @OA\Property(property="category_id", type="integer", nullable=true),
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

    public function update(Request $request,$id)
    {
        $class = Classes::findOrFail($id);

        $input = $request->all();
        foreach (['branch_id', 'academic_year_id', 'category_id', 'academic_category_id'] as $k) {
            if (array_key_exists($k, $input) && ($input[$k] === '' || (is_string($input[$k]) && trim($input[$k]) === ''))) {
                $input[$k] = null;
            }
        }
        if (isset($input['category_id']) && !isset($input['academic_category_id'])) {
            $input['academic_category_id'] = $input['category_id'];
        } elseif (isset($input['academic_category_id']) && !isset($input['category_id'])) {
            $input['category_id'] = $input['academic_category_id'];
        }

        $validator = Validator::make($input, [
            'name' => 'required',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'branch_id' => 'nullable|exists:branches,id',
            'academic_category_id' => 'nullable|exists:academic_categories,id',
            'category_id' => 'nullable|exists:academic_categories,id',
            'sections' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $class->update($input);

        $rawSections = $request->has('sections')
            ? $request->input('sections')
            : ($request->has('section_ids') ? $request->input('section_ids') : null);

        if (is_array($rawSections)) {
            $existingSections = $class->sections()->get()->keyBy('name');
            $incomingNames = $this->resolveSectionNames($rawSections);

            // Add new sections that do not exist yet
            foreach ($incomingNames as $secName) {
                if (!$existingSections->has($secName)) {
                    Section::create([
                        'class_id' => $class->id,
                        'name' => $secName
                    ]);
                }
            }

            // Only delete omitted sections if no active students are attached
            foreach ($existingSections as $secName => $section) {
                if (!in_array($secName, $incomingNames)) {
                    $hasStudents = \App\Models\Student::where('section_id', $section->id)->exists();
                    if (!$hasStudents) {
                        $section->delete();
                    }
                }
            }
        }

        $class->loadCount('students')->load([
            'academicYear',
            'academicCategory:id,name,description',
            'category:id,name',
            'sections' => fn ($q) => $q->withCount('students'),
        ]);

        return response()->json([
            'success'=>true,
            'message'=>'Updated',
            'data'=>$class
        ]);
    }
    /**
     * @OA\Delete(
     *      path="/api/classes/{id}",
     *      operationId="deleteClass",
     *      tags={"3. Academic Infrastructure - Class"},
     *      summary="Delete existing class",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Class id",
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
        $class = Classes::findOrFail($id);

        $class->delete();

        return response()->json([
            'success'=>true,
            'message'=>'Deleted'
        ]);
    }

    private function resolveSectionNames(array $rawSections): array
    {
        $numericIds = [];
        $names = [];
        foreach ($rawSections as $val) {
            if (is_array($val)) {
                if (!empty($val['name'])) {
                    $names[] = trim((string) $val['name']);
                } elseif (!empty($val['id']) && is_numeric($val['id'])) {
                    $numericIds[] = (int) $val['id'];
                }
            } elseif (is_numeric($val)) {
                $numericIds[] = (int) $val;
            } elseif (is_string($val) && trim($val) !== '') {
                $names[] = trim($val);
            }
        }

        if (!empty($numericIds)) {
            $resolved = Section::whereIn('id', $numericIds)->pluck('name')->all();
            $names = array_merge($names, $resolved);
        }

        return array_values(array_unique(array_filter(array_map('trim', $names))));
    }
}