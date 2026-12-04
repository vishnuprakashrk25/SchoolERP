<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\LibraryMember;
use App\Models\Student;
use App\Models\Staff;
use App\Models\User;

class LibraryMemberController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/library-members",
     *      operationId="getLibraryMembersList",
     *      tags={"6. Library - Members"},
     *      summary="List all library members (Add Member screen & Issue Books list)",
     *      description="Returns library members with active issued book counts, search and member_type filters",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="search", in="query", required=false, description="Search by name, member_id, email, phone", @OA\Schema(type="string")),
     *      @OA\Parameter(name="member_type", in="query", required=false, description="Filter by member type (Student, Staff, Teacher, Admin)", @OA\Schema(type="string")),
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
        $query = LibraryMember::with([
            'student:id,admission_no,first_name,last_name,full_name,photo,class_id,section_id',
            'student.class:id,name',
            'student.section:id,name',
            'staff:id,staff_code,first_name,last_name,full_name,role,designation',
        ])->withCount(['activeIssues', 'issues'])->latest();

        if ($request->filled('member_type')) {
            $query->where('member_type', $request->input('member_type'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('member_id', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('member_type', 'like', "%{$search}%");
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
     *      path="/api/library-members",
     *      operationId="storeLibraryMember",
     *      tags={"6. Library - Members"},
     *      summary="Create a new library member (Add Member modal)",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"member_type","member_id"},
     *              @OA\Property(property="member_type", type="string", enum={"Student", "Staff", "Teacher", "Admin"}, example="Student"),
     *              @OA\Property(property="member_id", type="string", example="232323"),
     *              @OA\Property(property="name", type="string", example="John Martin"),
     *              @OA\Property(property="email", type="string", example="jhon@gmail.com"),
     *              @OA\Property(property="phone", type="string", example="87878383838"),
     *              @OA\Property(property="student_id", type="integer", nullable=true),
     *              @OA\Property(property="staff_id", type="integer", nullable=true)
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Library member added successfully"),
     *              @OA\Property(property="data", type="object")
     *          )
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'member_type' => 'required|string|in:Student,Staff,Teacher,Admin,Parent,Other',
            'member_id'   => 'required|string|max:100',
            'name'        => 'nullable|string|max:255',
            'email'       => 'nullable|email|max:255',
            'phone'       => 'nullable|string|max:50',
            'student_id'  => 'nullable|exists:students,id',
            'staff_id'    => 'nullable|exists:staff,id',
            'user_id'     => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $memberType = $request->input('member_type');
        $memberId   = $request->input('member_id');
        $studentId  = $request->input('student_id');
        $staffId    = $request->input('staff_id');
        $userId     = $request->input('user_id');

        $name  = $request->input('name');
        $email = $request->input('email');
        $phone = $request->input('phone');

        // Auto-fill from Student if student_id provided or if member_id matches admission_no
        if (empty($studentId) && $memberType === 'Student') {
            $studentMatch = Student::where('admission_no', $memberId)->orWhere('student_code', $memberId)->first();
            if ($studentMatch) {
                $studentId = $studentMatch->id;
            }
        }

        if ($studentId) {
            $student = Student::find($studentId);
            if ($student) {
                $name  = $name ?: $student->full_name;
                $email = $email ?: $student->email;
                $phone = $phone ?: $student->phone;
                $userId = $userId ?: $student->user_id;
            }
        }

        // Auto-fill from Staff if staff_id provided or if member_id matches staff_code
        if (empty($staffId) && in_array($memberType, ['Staff', 'Teacher', 'Admin'])) {
            $staffMatch = Staff::where('staff_code', $memberId)->orWhere('phone', $memberId)->first();
            if ($staffMatch) {
                $staffId = $staffMatch->id;
            }
        }

        if ($staffId) {
            $staff = Staff::find($staffId);
            if ($staff) {
                $name  = $name ?: $staff->full_name;
                $email = $email ?: $staff->email;
                $phone = $phone ?: $staff->phone;
                $userId = $userId ?: $staff->user_id;
            }
        }

        if (empty($name)) {
            $name = $memberType . ' ' . $memberId;
        }

        $item = LibraryMember::create([
            'member_type' => $memberType,
            'member_id'   => $memberId,
            'user_id'     => $userId,
            'student_id'  => $studentId,
            'staff_id'    => $staffId,
            'name'        => $name,
            'email'       => $email,
            'phone'       => $phone,
            'status'      => true,
        ]);

        $extraUsers = $userId ? [$userId] : [];
        if ($studentId) {
            $extraUsers = array_merge($extraUsers, \App\Services\ErpNotificationService::resolveParentUserIdsForStudents([$studentId]));
        }
        \App\Services\ErpNotificationService::notifyRoles(
            ['Admin', 'Super Admin', 'Librarian'],
            'Library Membership Created',
            "Library membership created for {$name} ({$memberType}).",
            ['type' => 'library_member', 'id' => $item->id],
            'library',
            $extraUsers
        );

        return response()->json([
            'success' => true,
            'message' => 'Library member added successfully',
            'data'    => $item
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/library-members/{id}",
     *      operationId="getLibraryMemberById",
     *      tags={"6. Library - Members"},
     *      summary="Get library member details with issued books history",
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
        $item = LibraryMember::with([
            'student:id,admission_no,first_name,last_name,full_name,photo,class_id,section_id',
            'student.class:id,name',
            'student.section:id,name',
            'staff:id,staff_code,first_name,last_name,full_name,role,designation',
            'issues.book:id,title,book_no,isbn_no,author_name,cover_photo',
        ])->withCount(['activeIssues', 'issues'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $item
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/library-members/{id}",
     *      operationId="updateLibraryMember",
     *      tags={"6. Library - Members"},
     *      summary="Update library member details",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="member_type", type="string"),
     *              @OA\Property(property="member_id", type="string"),
     *              @OA\Property(property="name", type="string"),
     *              @OA\Property(property="email", type="string"),
     *              @OA\Property(property="phone", type="string"),
     *              @OA\Property(property="status", type="boolean")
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
        $item = LibraryMember::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'member_type' => 'sometimes|required|string|in:Student,Staff,Teacher,Admin,Parent,Other',
            'member_id'   => 'sometimes|required|string|max:100',
            'name'        => 'sometimes|required|string|max:255',
            'email'       => 'nullable|email|max:255',
            'phone'       => 'nullable|string|max:50',
            'status'      => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item->update($request->only(['member_type', 'member_id', 'name', 'email', 'phone', 'status']));

        return response()->json([
            'success' => true,
            'message' => 'Library member updated successfully',
            'data'    => $item
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/library-members/{id}",
     *      operationId="deleteLibraryMember",
     *      tags={"6. Library - Members"},
     *      summary="Delete library member",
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
        $item = LibraryMember::findOrFail($id);

        if ($item->activeIssues()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete member who has unreturned books. Please return the books first.'
            ], 422);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Library member deleted successfully'
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/library-members-candidates",
     *      operationId="getLibraryMemberCandidates",
     *      tags={"6. Library - Members"},
     *      summary="Search students or staff to add as library members",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="type", in="query", required=false, description="Student or Staff", @OA\Schema(type="string", default="Student")),
     *      @OA\Parameter(name="search", in="query", required=false, description="Search name, code, phone", @OA\Schema(type="string")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation"
     *      )
     * )
     */
    public function candidates(Request $request)
    {
        $type = $request->input('type', 'Student');
        $search = trim((string)$request->input('search', ''));

        if (strtolower($type) === 'student') {
            $query = Student::select('id', 'admission_no', 'first_name', 'last_name', 'full_name', 'phone', 'email', 'class_id', 'section_id')
                ->with(['class:id,name', 'section:id,name']);

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('admission_no', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $items = $query->limit(30)->get()->map(function ($s) {
                return [
                    'id'          => $s->id,
                    'member_type' => 'Student',
                    'member_id'   => $s->admission_no,
                    'name'        => $s->full_name,
                    'email'       => $s->email,
                    'phone'       => $s->phone,
                    'extra'       => ($s->class?->name ?? '') . ' - ' . ($s->section?->name ?? ''),
                ];
            });

            return response()->json(['success' => true, 'data' => $items]);
        }

        $query = Staff::select('id', 'staff_code', 'first_name', 'last_name', 'full_name', 'phone', 'email', 'role', 'designation');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('staff_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $items = $query->limit(30)->get()->map(function ($st) {
            return [
                'id'          => $st->id,
                'member_type' => $st->role ?: 'Staff',
                'member_id'   => $st->staff_code,
                'name'        => $st->full_name,
                'email'       => $st->email,
                'phone'       => $st->phone,
                'extra'       => $st->designation ?: $st->role,
            ];
        });

        return response()->json(['success' => true, 'data' => $items]);
    }
}
