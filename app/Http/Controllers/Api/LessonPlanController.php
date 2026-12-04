<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\LessonPlanSchedule;
use App\Models\Classes;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Tag(
 *     name="Lesson Plans",
 *     description="APIs for Lesson Planning, Schedules, and ACO/Principal Approvals"
 * )
 */
class LessonPlanController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/lesson-plans",
     *     summary="List all lesson plans with search and filters",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="class_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="subject_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"Approved", "Under Review", "Revision Needed", "Draft"})),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=10)),
     *     @OA\Response(response=200, description="List of lesson plans")
     * )
     */
    public function index(Request $request)
    {
        $query = LessonPlan::with(['teacher', 'subject', 'class', 'section', 'schedules']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('chapter_number', 'like', "%{$search}%")
                  ->orWhere('teacher_name', 'like', "%{$search}%")
                  ->orWhere('subject_name', 'like', "%{$search}%")
                  ->orWhereHas('teacher', function ($tq) use ($search) {
                      $tq->where('full_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('class_id') && $request->class_id !== 'all') {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('subject_id') && $request->subject_id !== 'all') {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $perPage = (int) $request->get('per_page', 10);
        $paginator = $query->orderBy('id', 'desc')->paginate($perPage);

        $items = collect($paginator->items())->map(function ($plan, $index) use ($paginator) {
            $sl = ($paginator->currentPage() - 1) * $paginator->perPage() + ($index + 1);
            return [
                'id'                      => $plan->id,
                'sl'                      => $sl,
                'title'                   => $plan->title,
                'teacher_name'            => $plan->teacher ? $plan->teacher->full_name : ($plan->teacher_name ?: '-'),
                'subject_id'              => $plan->subject_id,
                'subject_name'            => $plan->subject ? $plan->subject->name : ($plan->subject_name ?: '-'),
                'class_id'                => $plan->class_id,
                'section_id'              => $plan->section_id,
                'class_section'           => $plan->class_section_name,
                'chapter_number'          => $plan->chapter_number ?: '-',
                'page_numbers'            => $plan->page_numbers ?: '-',
                'no_of_periods'           => $plan->no_of_periods,
                'periods_label'           => $plan->periods_label,
                'date'                    => $plan->date ? $plan->date->format('Y-m-d') : null,
                'status'                  => $plan->status,
                'status_remarks'          => $plan->status_remarks,
                'created_at'              => $plan->created_at?->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
            'message' => 'Lesson plans retrieved successfully'
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/lesson-plans/form-data",
     *     summary="Get dropdown data (classes, sections, subjects, statuses) for creating/editing lesson plans",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Form dropdown data")
     * )
     */
    public function formData()
    {
        $classes = Classes::with(['academicYear'])->get()->map(function ($c) {
            $sections = Section::where('class_id', $c->id)->get(['id', 'name']);
            return [
                'id'       => $c->id,
                'name'     => $c->name,
                'sections' => $sections,
            ];
        });

        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code', 'type']);

        $teachers = Staff::orderBy('full_name')->get(['id', 'full_name', 'email', 'phone', 'designation']);

        $statuses = [
            'Draft',
            'Under Review',
            'Approved',
            'Revision Needed',
            'Rejected'
        ];

        return response()->json([
            'success' => true,
            'data'    => [
                'classes'  => $classes,
                'subjects' => $subjects,
                'teachers' => $teachers,
                'statuses' => $statuses,
            ],
            'message' => 'Form dropdown data retrieved successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/lesson-plans",
     *     summary="Create a new lesson plan with pedagogical content and weekly schedules",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title"},
     *             @OA\Property(property="title", type="string", example="Photosynthesis & Plant Nutrition"),
     *             @OA\Property(property="subject_id", type="integer", example=1),
     *             @OA\Property(property="class_id", type="integer", example=1),
     *             @OA\Property(property="section_id", type="integer", example=1),
     *             @OA\Property(property="teacher_id", type="integer", example=1),
     *             @OA\Property(property="teacher_name", type="string", example="Sarah Jenkins"),
     *             @OA\Property(property="date", type="string", format="date", example="2026-11-27"),
     *             @OA\Property(property="chapter_number", type="string", example="Chapter 4"),
     *             @OA\Property(property="page_numbers", type="string", example="42 - 58"),
     *             @OA\Property(property="no_of_periods", type="integer", example=6),
     *             @OA\Property(property="objectives", type="string", example="List the key concepts and student learning outcomes..."),
     *             @OA\Property(property="introductory_activities", type="string", example="Warm-up hook, recall questions..."),
     *             @OA\Property(property="teaching_aids_activities", type="string", example="Teaching aids, digital board visuals..."),
     *             @OA\Property(property="status", type="string", enum={"Draft", "Under Review"}, example="Under Review"),
     *             @OA\Property(property="schedules", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=201, description="Lesson plan created successfully")
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'                     => 'required|string|max:255',
            'subject_id'                => 'nullable|exists:subjects,id',
            'subject_name'              => 'nullable|string|max:255',
            'class_id'                  => 'nullable|exists:classes,id',
            'class_name'                => 'nullable|string|max:255',
            'section_id'                => 'nullable|exists:sections,id',
            'section_name'              => 'nullable|string|max:255',
            'teacher_id'                => 'nullable|exists:staff,id',
            'teacher_name'              => 'nullable|string|max:255',
            'date'                      => 'nullable|date',
            'chapter_number'            => 'nullable|string|max:100',
            'page_numbers'              => 'nullable|string|max:100',
            'no_of_periods'             => 'nullable|integer|min:1',
            'objectives'                => 'nullable|string',
            'introductory_activities'   => 'nullable|string',
            'teaching_aids_activities'  => 'nullable|string',
            'status'                    => 'nullable|in:Draft,Under Review,Approved,Revision Needed,Rejected',
            'schedules'                 => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Auto fill subject_name if subject_id passed
            $subjectName = $request->subject_name;
            if ($request->filled('subject_id') && !$subjectName) {
                $sub = Subject::find($request->subject_id);
                $subjectName = $sub ? $sub->name : null;
            }

            // Auto fill class_name and section_name
            $className = $request->class_name;
            if ($request->filled('class_id') && !$className) {
                $cls = Classes::find($request->class_id);
                $className = $cls ? $cls->name : null;
            }

            $sectionName = $request->section_name;
            if ($request->filled('section_id') && !$sectionName) {
                $sec = Section::find($request->section_id);
                $sectionName = $sec ? $sec->name : null;
            }

            // Auto fill teacher
            $teacherId = $request->teacher_id;
            $teacherName = $request->teacher_name;
            if (!$teacherName && $teacherId) {
                $st = Staff::find($teacherId);
                $teacherName = $st ? $st->full_name : null;
            }

            if (!$teacherName && auth()->check()) {
                $teacherName = auth()->user()->full_name ?? auth()->user()->name ?? 'Teacher';
            }

            $lessonPlan = LessonPlan::create([
                'teacher_id'                => $teacherId,
                'teacher_name'              => $teacherName ?: 'Teacher',
                'subject_id'                => $request->subject_id,
                'subject_name'              => $subjectName,
                'title'                     => $request->title,
                'date'                      => $request->date ?: now()->toDateString(),
                'class_id'                  => $request->class_id,
                'class_name'                => $className,
                'section_id'                => $request->section_id,
                'section_name'              => $sectionName,
                'chapter_number'            => $request->chapter_number,
                'page_numbers'              => $request->page_numbers,
                'no_of_periods'             => $request->no_of_periods ?: 1,
                'objectives'                => $request->objectives,
                'introductory_activities'   => $request->introductory_activities,
                'teaching_aids_activities'  => $request->teaching_aids_activities,
                'status'                    => $request->status ?: 'Under Review',
            ]);

            // Save Weekly Schedules
            if ($request->has('schedules') && is_array($request->schedules)) {
                foreach ($request->schedules as $sched) {
                    if (isset($sched['assignment_type'])) {
                        LessonPlanSchedule::create([
                            'lesson_plan_id'  => $lessonPlan->id,
                            'assignment_type' => $sched['assignment_type'],
                            'monday'          => $sched['monday'] ?? null,
                            'tuesday'         => $sched['tuesday'] ?? null,
                            'wednesday'       => $sched['wednesday'] ?? null,
                            'thursday'        => $sched['thursday'] ?? null,
                            'friday'          => $sched['friday'] ?? null,
                            'saturday'        => $sched['saturday'] ?? null,
                        ]);
                    }
                }
            } else {
                // Initialize default empty schedules for Class Assignment & Home Assignment
                LessonPlanSchedule::create([
                    'lesson_plan_id'  => $lessonPlan->id,
                    'assignment_type' => 'Class Assignment',
                ]);
                LessonPlanSchedule::create([
                    'lesson_plan_id'  => $lessonPlan->id,
                    'assignment_type' => 'Home Assignment',
                ]);
            }

            DB::commit();

            if ($lessonPlan->status === 'Under Review') {
                \App\Services\ErpNotificationService::notifyRoles(
                    ['principal', 'hod', 'admin', 'super-admin'],
                    'Lesson Plan Submitted for Review',
                    "{$lessonPlan->teacher_name} submitted '{$lessonPlan->title}' for review.",
                    ['lesson_plan_id' => $lessonPlan->id],
                    'lesson_plan_submitted'
                );
            }

            return response()->json([
                'success' => true,
                'data'    => $lessonPlan->load(['schedules', 'teacher', 'subject', 'class', 'section']),
                'message' => 'Lesson plan created successfully'
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create lesson plan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/lesson-plans/{id}",
     *     summary="View lesson plan details including pedagogical content and weekly schedules",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lesson plan details")
     * )
     */
    public function show($id)
    {
        $plan = LessonPlan::with(['teacher', 'subject', 'class', 'section', 'schedules', 'reviewer'])->find($id);

        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Lesson plan not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $plan,
            'message' => 'Lesson plan retrieved successfully'
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/lesson-plans/{id}",
     *     summary="Update lesson plan and weekly schedule",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lesson plan updated successfully")
     * )
     */
    public function update(Request $request, $id)
    {
        $plan = LessonPlan::find($id);

        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Lesson plan not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title'                     => 'sometimes|required|string|max:255',
            'subject_id'                => 'nullable|exists:subjects,id',
            'class_id'                  => 'nullable|exists:classes,id',
            'section_id'                => 'nullable|exists:sections,id',
            'teacher_id'                => 'nullable|exists:staff,id',
            'date'                      => 'nullable|date',
            'chapter_number'            => 'nullable|string|max:100',
            'page_numbers'              => 'nullable|string|max:100',
            'no_of_periods'             => 'nullable|integer|min:1',
            'objectives'                => 'nullable|string',
            'introductory_activities'   => 'nullable|string',
            'teaching_aids_activities'  => 'nullable|string',
            'status'                    => 'nullable|in:Draft,Under Review,Approved,Revision Needed,Rejected',
            'status_remarks'            => 'nullable|string',
            'schedules'                 => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $data = $request->except(['schedules']);

            if ($request->filled('subject_id')) {
                $sub = Subject::find($request->subject_id);
                $data['subject_name'] = $sub ? $sub->name : $plan->subject_name;
            }
            if ($request->filled('class_id')) {
                $cls = Classes::find($request->class_id);
                $data['class_name'] = $cls ? $cls->name : $plan->class_name;
            }
            if ($request->filled('section_id')) {
                $sec = Section::find($request->section_id);
                $data['section_name'] = $sec ? $sec->name : $plan->section_name;
            }
            if ($request->filled('teacher_id')) {
                $st = Staff::find($request->teacher_id);
                $data['teacher_name'] = $st ? $st->full_name : $plan->teacher_name;
            }

            $plan->update($data);

            // Update schedules if provided
            if ($request->has('schedules') && is_array($request->schedules)) {
                // Delete existing and re-create
                LessonPlanSchedule::where('lesson_plan_id', $plan->id)->delete();
                foreach ($request->schedules as $sched) {
                    if (isset($sched['assignment_type'])) {
                        LessonPlanSchedule::create([
                            'lesson_plan_id'  => $plan->id,
                            'assignment_type' => $sched['assignment_type'],
                            'monday'          => $sched['monday'] ?? null,
                            'tuesday'         => $sched['tuesday'] ?? null,
                            'wednesday'       => $sched['wednesday'] ?? null,
                            'thursday'        => $sched['thursday'] ?? null,
                            'friday'          => $sched['friday'] ?? null,
                            'saturday'        => $sched['saturday'] ?? null,
                        ]);
                    }
                }
            }

            DB::commit();

            if ($plan->status === 'Under Review') {
                \App\Services\ErpNotificationService::notifyRoles(
                    ['principal', 'hod', 'admin', 'super-admin'],
                    'Lesson Plan Updated for Review',
                    "{$plan->teacher_name} updated '{$plan->title}' for review.",
                    ['lesson_plan_id' => $plan->id],
                    'lesson_plan_updated'
                );
            }

            return response()->json([
                'success' => true,
                'data'    => $plan->fresh(['schedules', 'teacher', 'subject', 'class', 'section']),
                'message' => 'Lesson plan updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update lesson plan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/lesson-plans/{id}",
     *     summary="Soft delete a lesson plan",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lesson plan deleted successfully")
     * )
     */
    public function destroy($id)
    {
        $plan = LessonPlan::find($id);

        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Lesson plan not found'
            ], 404);
        }

        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lesson plan deleted successfully'
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/lesson-plan-approvals",
     *     summary="ACO / Principal Lesson Plan Approvals Table",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=10)),
     *     @OA\Response(response=200, description="List of lesson plans for approval")
     * )
     */
    public function approvals(Request $request)
    {
        $query = LessonPlan::with(['teacher', 'subject', 'class', 'section', 'schedules', 'reviewer']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('teacher_name', 'like', "%{$search}%")
                  ->orWhere('subject_name', 'like', "%{$search}%")
                  ->orWhere('chapter_number', 'like', "%{$search}%")
                  ->orWhereHas('teacher', function ($tq) use ($search) {
                      $tq->where('full_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $perPage = (int) $request->get('per_page', 10);
        $paginator = $query->orderBy('id', 'desc')->paginate($perPage);

        $items = collect($paginator->items())->map(function ($plan, $index) use ($paginator) {
            $sl = ($paginator->currentPage() - 1) * $paginator->perPage() + ($index + 1);
            return [
                'id'              => $plan->id,
                'sl'              => $sl,
                'teacher'         => $plan->teacher ? $plan->teacher->full_name : ($plan->teacher_name ?: '-'),
                'title_of_lesson' => $plan->title,
                'subject'         => $plan->subject ? $plan->subject->name : ($plan->subject_name ?: '-'),
                'class_section'   => $plan->class_section_name,
                'periods'         => $plan->periods_label,
                'status'          => $plan->status,
                'status_remarks'  => $plan->status_remarks,
                'reviewed_by'     => $plan->reviewer ? ($plan->reviewer->full_name ?? $plan->reviewer->name) : null,
                'reviewed_at'     => $plan->reviewed_at?->format('Y-m-d H:i'),
                'created_at'      => $plan->created_at?->format('Y-m-d H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
            'message' => 'Lesson plan approvals retrieved successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/lesson-plan-approvals/{id}/action",
     *     summary="Approve, Request Revision, or Reject a lesson plan (ACO / Principal)",
     *     tags={"Lesson Plans"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"action"},
     *             @OA\Property(property="action", type="string", enum={"Approved", "Revision Needed", "Rejected"}, example="Approved"),
     *             @OA\Property(property="remarks", type="string", example="Approved by ACO.")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Action applied successfully")
     * )
     */
    public function actionApproval(Request $request, $id)
    {
        $plan = LessonPlan::find($id);

        if (!$plan) {
            return response()->json([
                'success' => false,
                'message' => 'Lesson plan not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'action'  => 'required|in:Approved,Revision Needed,Rejected,Under Review',
            'remarks' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        $plan->status = $request->action;
        $plan->status_remarks = $request->remarks ?: null;
        $plan->reviewed_by = auth()->id();
        $plan->reviewed_at = now();
        $plan->save();

        if ($plan->teacher && $plan->teacher->user_id) {
            \App\Services\ErpNotificationService::notifyUser(
                $plan->teacher->user_id,
                "Lesson Plan {$request->action}",
                "Your lesson plan '{$plan->title}' is marked as {$request->action}." . ($request->remarks ? " Remarks: {$request->remarks}" : ''),
                ['lesson_plan_id' => $plan->id, 'status' => $request->action],
                'lesson_plan_reviewed'
            );
        }

        return response()->json([
            'success' => true,
            'data'    => $plan->fresh(['teacher', 'subject', 'class', 'section', 'reviewer']),
            'message' => "Lesson plan status updated to {$request->action}"
        ]);
    }
}
