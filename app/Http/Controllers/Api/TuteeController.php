<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\ClassTeacher;
use App\Models\ClassWiseTutee;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentTuteeEntry;
use App\Models\TuteeCriteria;
use App\Models\TuteeNotedStudent;
use App\Services\ErpNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TuteeController extends Controller
{
    private const WEEKS = [1, 2, 3, 4, 5];

    // =========================================================================
    // 1. TUTEE CRITERIAS
    // =========================================================================

    /**
     * @OA\Get(
     *      path="/api/tutee-criterias",
     *      operationId="getTuteeCriterias",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Get list of Tutee Criterias",
     *      security={{"sanctum":{}}},
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function indexCriterias(Request $request)
    {
        $query = TuteeCriteria::query()->orderBy('id');
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'success' => true,
            'data'    => $query->get(),
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/tutee-criterias",
     *      operationId="storeTuteeCriteria",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Create a new Tutee Criteria",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="name", type="string", example="Attendance"),
     *              @OA\Property(property="description", type="string", example="Regular presence in class"),
     *              @OA\Property(property="is_active", type="boolean", example=true)
     *          )
     *      ),
     *      @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeCriteria(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $item = TuteeCriteria::create([
            'name'        => $request->input('name'),
            'description' => $request->input('description'),
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return response()->json(['success' => true, 'data' => $item], 201);
    }

    /**
     * @OA\Put(
     *      path="/api/tutee-criterias/{id}",
     *      operationId="updateTuteeCriteria",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Update Tutee Criteria",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="Punctuality"),
     *              @OA\Property(property="description", type="string", example="Arriving on time"),
     *              @OA\Property(property="is_active", type="boolean", example=true)
     *          )
     *      ),
     *      @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateCriteria(Request $request, $id)
    {
        $item = TuteeCriteria::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'is_active'   => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $item->update($request->only(['name', 'description', 'is_active']));

        return response()->json(['success' => true, 'message' => 'Updated', 'data' => $item]);
    }

    /**
     * @OA\Delete(
     *      path="/api/tutee-criterias/{id}",
     *      operationId="deleteTuteeCriteria",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Delete Tutee Criteria",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyCriteria($id)
    {
        TuteeCriteria::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Deleted']);
    }

    // =========================================================================
    // 2. CLASS-WISE TUTEE CONFIG
    // =========================================================================

    /**
     * @OA\Get(
     *      path="/api/class-wise-tutees",
     *      operationId="getClassWiseTutees",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Get class-wise tutee criteria and academics mark configuration",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="class_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="section_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function indexClassWise(Request $request)
    {
        $query = ClassWiseTutee::with(['class:id,name', 'section:id,name'])->orderBy('class_id');

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }
        if ($request->filled('section_id')) {
            $query->where('section_id', $request->input('section_id'));
        }

        $items = $query->get();
        $teacherMap = $this->resolveClassTeacherMap($items->pluck('class_id')->filter()->unique()->all());

        $data = $items->map(function ($item) use ($teacherMap) {
            $arr = $item->toArray();
            $teachers = $this->matchClassTeachers($teacherMap, (int) $item->class_id, $item->section_id);
            $arr['class_teacher'] = $teachers[0] ?? null;
            $arr['class_teachers'] = $teachers;
            return $arr;
        })->values();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * @OA\Post(
     *      path="/api/class-wise-tutees",
     *      operationId="storeClassWiseTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Create or update class-wise tutee criteria configuration",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"class_id","criterias","academics_mark"},
     *              @OA\Property(property="class_id", type="integer", example=5),
     *              @OA\Property(property="section_id", type="integer", example=1),
     *              @OA\Property(property="class_name", type="string", example="Class 5"),
     *              @OA\Property(property="criterias", type="array", @OA\Items(type="string"), example={"Attendance","Punctuality","Uniform","Cleanliness","Homework","Diary care"}),
     *              @OA\Property(property="academics_mark", type="number", example=20)
     *          )
     *      ),
     *      @OA\Response(response=201, description="Saved successfully")
     * )
     */
    public function storeClassWise(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id'         => 'required|integer',
            'section_id'       => 'nullable|integer',
            'academic_year_id' => 'nullable|integer',
            'class_name'       => 'nullable|string|max:255',
            'criterias'        => 'required|array|min:1',
            'criterias.*'      => 'string',
            'academics_mark'   => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $classId = (int) $request->input('class_id');
        $sectionId = $request->input('section_id');
        $className = $request->input('class_name') ?? Classes::find($classId)?->name ?? "Class {$classId}";

        $item = ClassWiseTutee::updateOrCreate(
            [
                'class_id'   => $classId,
                'section_id' => $sectionId,
            ],
            [
                'academic_year_id' => $request->input('academic_year_id'),
                'class_name'       => $className,
                'criterias'        => array_values($request->input('criterias')),
                'academics_mark'   => (float) $request->input('academics_mark'),
            ]
        );

        return response()->json(['success' => true, 'data' => $item], 201);
    }

    /**
     * @OA\Put(
     *      path="/api/class-wise-tutees/{id}",
     *      operationId="updateClassWiseTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Update class-wise tutee config",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateClassWise(Request $request, $id)
    {
        $item = ClassWiseTutee::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'class_id'         => 'sometimes|integer',
            'section_id'       => 'nullable|integer',
            'academic_year_id' => 'nullable|integer',
            'class_name'       => 'nullable|string|max:255',
            'criterias'        => 'sometimes|array|min:1',
            'criterias.*'      => 'string',
            'academics_mark'   => 'sometimes|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $item->update($request->only([
            'class_id', 'section_id', 'academic_year_id', 'class_name', 'criterias', 'academics_mark'
        ]));

        return response()->json(['success' => true, 'message' => 'Updated', 'data' => $item]);
    }

    /**
     * @OA\Delete(
     *      path="/api/class-wise-tutees/{id}",
     *      operationId="deleteClassWiseTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Delete class-wise tutee config",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyClassWise($id)
    {
        ClassWiseTutee::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Deleted']);
    }

    // =========================================================================
    // 3. MONTHLY REVIEW REPORT — STUDENT TUTEE ENTRIES
    // =========================================================================

    /**
     * @OA\Get(
     *      path="/api/student-tutees",
     *      operationId="getStudentTutees",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Get monthly student tutee entries (with week totals & grand total)",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="class_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="section_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="month", in="query", required=false, @OA\Schema(type="integer", example=12)),
     *      @OA\Parameter(name="year", in="query", required=false, @OA\Schema(type="integer", example=2026)),
     *      @OA\Parameter(name="student_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="include_roster", in="query", required=false, description="Auto-populate unsaved students from class roster", @OA\Schema(type="boolean", default=true)),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function indexEntries(Request $request)
    {
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $config = $classId
            ? ClassWiseTutee::where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->first()
            : null;

        $criterias = $config?->criterias;
        if (empty($criterias)) {
            $criterias = TuteeCriteria::where('is_active', true)->orderBy('id')->pluck('name')->all();
        }
        $defaultAcademics = (float) ($config?->academics_mark ?? 20);

        $query = StudentTuteeEntry::query()
            ->where('month', $month)
            ->where('year', $year)
            ->orderBy('roll_no');

        if ($classId) {
            $query->where('class_id', $classId);
        }
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->input('student_id'));
        }

        $entries = $query->get();

        // Optionally merge unsaved students from the class roster so tutor can fill directly
        if ($classId && $request->boolean('include_roster', true) && !$request->filled('student_id')) {
            $existingStudentIds = $entries->pluck('student_id')->filter()->all();
            $roster = Student::where('class_id', $classId)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->when(!empty($existingStudentIds), fn ($q) => $q->whereNotIn('id', $existingStudentIds))
                ->orderBy('roll_no')
                ->get(['id', 'roll_no', 'first_name', 'last_name', 'full_name', 'class_id', 'section_id']);

            $className = Classes::find($classId)?->name ?? "Class {$classId}";
            $emptyWeeks = $this->buildEmptyWeeks($criterias);

            foreach ($roster as $st) {
                $entries->push(new StudentTuteeEntry([
                    'student_id'   => $st->id,
                    'class_id'     => $st->class_id,
                    'section_id'   => $st->section_id,
                    'month'        => $month,
                    'year'         => $year,
                    'roll_no'      => (string) ($st->roll_no ?? ''),
                    'student_name' => $st->full_name ?? trim($st->first_name . ' ' . $st->last_name),
                    'class_name'   => $className,
                    'weeks'        => $emptyWeeks,
                    'academics'    => $defaultAcademics,
                    'grand_total'  => $defaultAcademics,
                ]));
            }
        }

        $formatted = $entries->map(function ($entry) use ($criterias) {
            $arr = $entry->toArray();
            $arr['week_totals'] = $this->computeWeekTotals($entry->weeks ?? [], $criterias);
            $arr['grand_total'] = $this->computeGrandTotal($entry->weeks ?? [], $entry->academics ?? 0, $criterias);
            return $arr;
        })->values();

        $classTeacher = null;
        $classTeachers = [];
        if ($classId) {
            $teacherMap = $this->resolveClassTeacherMap([(int) $classId]);
            $classTeachers = $this->matchClassTeachers($teacherMap, (int) $classId, $sectionId);
            $classTeacher = $classTeachers[0] ?? null;
        }

        return response()->json([
            'success'        => true,
            'month'          => $month,
            'year'           => $year,
            'criterias'      => $criterias,
            'academics_mark' => $defaultAcademics,
            'class_teacher'  => $classTeacher,
            'class_teachers' => $classTeachers,
            'data'           => $formatted,
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/student-tutees",
     *      operationId="storeStudentTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Save or update a single student's monthly tutee review entry",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"class_id","student_name","month","year","weeks"},
     *              @OA\Property(property="student_id", type="integer", example=101),
     *              @OA\Property(property="class_id", type="integer", example=5),
     *              @OA\Property(property="section_id", type="integer", example=1),
     *              @OA\Property(property="month", type="integer", example=12),
     *              @OA\Property(property="year", type="integer", example=2026),
     *              @OA\Property(property="roll_no", type="string", example="01"),
     *              @OA\Property(property="student_name", type="string", example="Ahmad Farooq"),
     *              @OA\Property(property="academics", type="number", example=20),
     *              @OA\Property(property="weeks", type="object")
     *          )
     *      ),
     *      @OA\Response(response=201, description="Saved successfully")
     * )
     */
    public function storeEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id'   => 'nullable|integer',
            'class_id'     => 'required|integer',
            'section_id'   => 'nullable|integer',
            'month'        => 'required|integer|min:1|max:12',
            'year'         => 'required|integer|min:2000|max:2100',
            'roll_no'      => 'nullable|string|max:50',
            'student_name' => 'required|string|max:255',
            'academics'    => 'nullable|numeric',
            'weeks'        => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $saved = $this->upsertEntry($request->all(), $request->user()?->staff?->id);

        return response()->json(['success' => true, 'data' => $saved], 201);
    }

    /**
     * @OA\Post(
     *      path="/api/student-tutees/bulk",
     *      operationId="bulkStoreStudentTutees",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Bulk save monthly tutee review entries for a class",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"class_id","month","year","entries"},
     *              @OA\Property(property="class_id", type="integer", example=5),
     *              @OA\Property(property="section_id", type="integer", example=1),
     *              @OA\Property(property="month", type="integer", example=12),
     *              @OA\Property(property="year", type="integer", example=2026),
     *              @OA\Property(property="entries", type="array", @OA\Items(type="object"))
     *          )
     *      ),
     *      @OA\Response(response=200, description="Saved successfully")
     * )
     */
    public function bulkStoreEntries(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id'               => 'required|integer',
            'section_id'             => 'nullable|integer',
            'month'                  => 'required|integer|min:1|max:12',
            'year'                   => 'required|integer|min:2000|max:2100',
            'entries'                => 'required|array|min:1',
            'entries.*.student_name' => 'required|string|max:255',
            'entries.*.weeks'        => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $classId = (int) $request->input('class_id');
        $sectionId = $request->input('section_id');
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');
        $tutorId = $request->input('tutor_id') ?? $request->user()?->staff?->id;

        $saved = [];
        foreach ($request->input('entries') as $row) {
            $row['class_id'] = $row['class_id'] ?? $classId;
            $row['section_id'] = $row['section_id'] ?? $sectionId;
            $row['month'] = $row['month'] ?? $month;
            $row['year'] = $row['year'] ?? $year;
            $saved[] = $this->upsertEntry($row, $tutorId);
        }

        ErpNotificationService::notifyAdmins(
            'Monthly Tutee Report Saved',
            count($saved) . " student tutee entries saved for {$month}/{$year}.",
            ['type' => 'tutee_monthly_report', 'class_id' => $classId, 'month' => $month, 'year' => $year],
            'behaviour'
        );

        return response()->json([
            'success' => true,
            'message' => count($saved) . ' Tutee entry(s) saved successfully',
            'count'   => count($saved),
            'data'    => $saved,
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/student-tutees/{id}",
     *      operationId="updateStudentTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Update student tutee entry",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateEntry(Request $request, $id)
    {
        $item = StudentTuteeEntry::findOrFail($id);
        $data = array_merge($item->toArray(), $request->all());
        $criterias = $this->resolveCriteriasForClass($item->class_id, $item->section_id);
        $weeks = $this->normalizeWeeks($data['weeks'] ?? []);
        $academics = (float) ($data['academics'] ?? 0);
        $grandTotal = $this->computeGrandTotal($weeks, $academics, $criterias);

        $item->update([
            'roll_no'      => $data['roll_no'] ?? $item->roll_no,
            'student_name' => $data['student_name'] ?? $item->student_name,
            'weeks'        => $weeks,
            'academics'    => $academics,
            'grand_total'  => $grandTotal,
        ]);

        return response()->json(['success' => true, 'message' => 'Updated', 'data' => $item]);
    }

    /**
     * @OA\Delete(
     *      path="/api/student-tutees/{id}",
     *      operationId="deleteStudentTutee",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Delete student tutee entry",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyEntry($id)
    {
        StudentTuteeEntry::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Deleted']);
    }

    // =========================================================================
    // 4. WEEKLY REVIEW REPORT — NOTED STUDENTS (PDF PAGE 2)
    // =========================================================================

    /**
     * @OA\Get(
     *      path="/api/tutee-noted-students",
     *      operationId="getTuteeNotedStudents",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Get weekly review report noted students",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="class_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="section_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="student_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="date", in="query", required=false, @OA\Schema(type="string", format="date")),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function indexNotedStudents(Request $request)
    {
        $query = TuteeNotedStudent::with(['class:id,name', 'section:id,name', 'student:id,first_name,last_name,full_name,roll_no'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }
        if ($request->filled('section_id')) {
            $query->where('section_id', $request->input('section_id'));
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->input('student_id'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->input('date'));
        }

        $items = $query->get();
        $teacherMap = $this->resolveClassTeacherMap($items->pluck('class_id')->filter()->unique()->all());

        $data = $items->map(function ($item) use ($teacherMap) {
            $arr = $item->toArray();
            $teachers = $this->matchClassTeachers($teacherMap, (int) $item->class_id, $item->section_id);
            $arr['class_teacher'] = $teachers[0] ?? null;
            $arr['class_teachers'] = $teachers;
            return $arr;
        })->values();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * @OA\Post(
     *      path="/api/tutee-noted-students",
     *      operationId="storeTuteeNotedStudent",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Add a noted student entry to Weekly Review Report",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"class_id","date","student_name"},
     *              @OA\Property(property="class_id", type="integer", example=5),
     *              @OA\Property(property="section_id", type="integer", example=1),
     *              @OA\Property(property="student_id", type="integer", example=101),
     *              @OA\Property(property="tutor_name", type="string", example="Ms. Fathima Beevi"),
     *              @OA\Property(property="date", type="string", format="date", example="2026-12-07"),
     *              @OA\Property(property="student_name", type="string", example="Ahmad Farooq"),
     *              @OA\Property(property="remarks", type="string", example="Late arrival twice this week"),
     *              @OA\Property(property="solution_further_step", type="string", example="Parent notified"),
     *              @OA\Property(property="result", type="string", example="Improved"),
     *              @OA\Property(property="sign", type="string", example="Fathima"),
     *              @OA\Property(property="final_status", type="string", example="Resolved")
     *          )
     *      ),
     *      @OA\Response(response=201, description="Created successfully")
     * )
     */
    public function storeNotedStudent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id'              => 'required|integer',
            'section_id'            => 'nullable|integer',
            'student_id'            => 'nullable|integer',
            'tutor_id'              => 'nullable|integer',
            'tutor_name'            => 'nullable|string|max:255',
            'date'                  => 'required|date',
            'student_name'          => 'required|string|max:255',
            'remarks'               => 'nullable|string',
            'solution_further_step' => 'nullable|string',
            'result'                => 'nullable|string|max:255',
            'sign'                  => 'nullable|string|max:255',
            'final_status'          => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $request->only([
            'class_id', 'section_id', 'student_id', 'tutor_id', 'tutor_name',
            'date', 'student_name', 'remarks', 'solution_further_step',
            'result', 'sign', 'final_status'
        ]);
        if (empty($data['tutor_id'])) {
            $data['tutor_id'] = $request->user()?->staff?->id;
        }
        if (empty($data['tutor_name'])) {
            $data['tutor_name'] = $request->user()?->full_name ?? $request->user()?->name;
        }

        $item = TuteeNotedStudent::create($data);

        if ($item->student_id) {
            $student = Student::find($item->student_id);
            ErpNotificationService::notifyStudent(
                $student,
                'Weekly Tutor Review Note',
                "A weekly tutor review note was recorded for {$item->student_name}.",
                ['type' => 'tutee_noted_student', 'id' => $item->id],
                'behaviour',
                true,
                true,
                false,
                true
            );
        }

        return response()->json(['success' => true, 'data' => $item], 201);
    }

    /**
     * @OA\Put(
     *      path="/api/tutee-noted-students/{id}",
     *      operationId="updateTuteeNotedStudent",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Update noted student entry",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Updated successfully")
     * )
     */
    public function updateNotedStudent(Request $request, $id)
    {
        $item = TuteeNotedStudent::findOrFail($id);

        $item->update($request->only([
            'class_id', 'section_id', 'student_id', 'tutor_id', 'tutor_name',
            'date', 'student_name', 'remarks', 'solution_further_step',
            'result', 'sign', 'final_status'
        ]));

        return response()->json(['success' => true, 'message' => 'Updated', 'data' => $item]);
    }

    /**
     * @OA\Delete(
     *      path="/api/tutee-noted-students/{id}",
     *      operationId="deleteTuteeNotedStudent",
     *      tags={"4. Attendance & Behaviour - Tutee"},
     *      summary="Delete noted student entry",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Deleted successfully")
     * )
     */
    public function destroyNotedStudent($id)
    {
        TuteeNotedStudent::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Deleted']);
    }

    // =========================================================================
    // HELPERS (Mirrors TypeScript parseCriteriaScore, getWeekTotal, getGrandTotal)
    // =========================================================================

    private function upsertEntry(array $row, ?int $tutorId = null): StudentTuteeEntry
    {
        $classId = (int) $row['class_id'];
        $sectionId = $row['section_id'] ?? null;
        $month = (int) $row['month'];
        $year = (int) $row['year'];
        $studentId = $row['student_id'] ?? null;

        $criterias = $this->resolveCriteriasForClass($classId, $sectionId);
        $weeks = $this->normalizeWeeks($row['weeks'] ?? []);
        $academics = (float) ($row['academics'] ?? 0);
        $grandTotal = $this->computeGrandTotal($weeks, $academics, $criterias);
        $className = $row['class_name'] ?? Classes::find($classId)?->name ?? "Class {$classId}";

        $match = [
            'class_id' => $classId,
            'month'    => $month,
            'year'     => $year,
        ];
        if ($studentId) {
            $match['student_id'] = $studentId;
        } else {
            $match['student_name'] = $row['student_name'];
        }

        return StudentTuteeEntry::updateOrCreate(
            $match,
            [
                'student_id'       => $studentId,
                'section_id'       => $sectionId,
                'academic_year_id' => $row['academic_year_id'] ?? null,
                'tutor_id'         => $row['tutor_id'] ?? $tutorId,
                'roll_no'          => $row['roll_no'] ?? null,
                'student_name'     => $row['student_name'],
                'class_name'       => $className,
                'weeks'            => $weeks,
                'academics'        => $academics,
                'grand_total'      => $grandTotal,
            ]
        );
    }

    private function resolveCriteriasForClass(int $classId, $sectionId = null): array
    {
        $config = ClassWiseTutee::where('class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->first();

        if (!empty($config?->criterias)) {
            return $config->criterias;
        }

        return TuteeCriteria::where('is_active', true)->orderBy('id')->pluck('name')->all();
    }

    private function buildEmptyWeeks(array $criterias): array
    {
        $weeks = [];
        foreach (self::WEEKS as $w) {
            $row = [];
            foreach ($criterias as $name) {
                $row[$name] = '0';
            }
            $weeks[(string) $w] = $row;
        }
        return $weeks;
    }

    private function normalizeWeeks(array $weeks): array
    {
        $normalized = [];
        foreach (self::WEEKS as $w) {
            $key = (string) $w;
            $rawWeek = $weeks[$key] ?? $weeks[$w] ?? [];
            $row = [];
            if (is_array($rawWeek)) {
                foreach ($rawWeek as $criteriaName => $val) {
                    $num = is_numeric($val) ? (float) $val : 0.0;
                    $row[(string) $criteriaName] = (string) ($num == 0 ? 0 : -abs($num));
                }
            }
            $normalized[$key] = $row;
        }
        return $normalized;
    }

    private function computeWeekTotals(array $weeks, array $criterias): array
    {
        $totals = [];
        foreach (self::WEEKS as $w) {
            $key = (string) $w;
            $rawWeek = $weeks[$key] ?? $weeks[$w] ?? [];
            $sum = 0.0;
            foreach ($criterias as $name) {
                $val = $rawWeek[$name] ?? 0;
                $num = is_numeric($val) ? (float) $val : 0.0;
                $sum += ($num == 0 ? 0 : -abs($num));
            }
            $totals[$key] = round($sum, 2);
        }
        return $totals;
    }

    private function computeGrandTotal(array $weeks, float $academics, array $criterias): float
    {
        $weekTotals = $this->computeWeekTotals($weeks, $criterias);
        return round($academics + array_sum($weekTotals), 2);
    }

    private function resolveClassTeacherMap(array $classIds): array
    {
        if (empty($classIds)) {
            return [];
        }

        $assignments = ClassTeacher::whereIn('class_id', $classIds)
            ->get(['id', 'class_id', 'section_id', 'teacher_id']);

        if ($assignments->isEmpty()) {
            return [];
        }

        $teacherIds = $assignments->pluck('teacher_id')->filter()->unique()->values()->all();
        $staffMap = Staff::whereIn('id', $teacherIds)
            ->get(['id', 'user_id', 'staff_code', 'first_name', 'last_name', 'full_name', 'email', 'phone', 'photo', 'designation'])
            ->keyBy('id');

        $grouped = [];
        foreach ($assignments as $row) {
            $staff = $staffMap->get($row->teacher_id);
            if (!$staff) {
                continue;
            }
            $name = $staff->full_name ?: trim(($staff->first_name ?? '') . ' ' . ($staff->last_name ?? ''));
            $grouped[(int) $row->class_id][] = [
                'id'          => $staff->id,
                'user_id'     => $staff->user_id,
                'staff_code'  => $staff->staff_code,
                'name'        => $name,
                'full_name'   => $name,
                'email'       => $staff->email,
                'phone'       => $staff->phone,
                'photo'       => $staff->photo,
                'designation' => $staff->designation,
                'section_id'  => $row->section_id,
            ];
        }

        return $grouped;
    }

    private function matchClassTeachers(array $teacherMap, int $classId, $sectionId = null): array
    {
        $list = $teacherMap[$classId] ?? [];
        if (empty($list) || empty($sectionId)) {
            return $list;
        }

        $exact = array_values(array_filter($list, fn ($t) => (int) ($t['section_id'] ?? 0) === (int) $sectionId));
        if (!empty($exact)) {
            return $exact;
        }

        $classWide = array_values(array_filter($list, fn ($t) => empty($t['section_id'])));
        return !empty($classWide) ? $classWide : $list;
    }
}
