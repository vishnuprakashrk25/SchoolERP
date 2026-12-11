<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Staff;
use App\Models\User;
use App\Services\AccountNotificationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *      path="/api/staff",
     *      operationId="getStaffsList",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Get list of Staffs",
     *      description="Returns list of Staffs",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", default=1)),
     *      @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer", default=15)),
     *      @OA\Parameter(name="role_id", in="query", required=false, description="Filter staff by Role ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="role", in="query", required=false, description="Filter staff by Role name", @OA\Schema(type="string")),
     *      @OA\Parameter(name="search", in="query", required=false, description="Search by name, email, phone, code", @OA\Schema(type="string")),
     *      @OA\Parameter(name="date", in="query", required=false, description="Filter attendances by date (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="year", in="query", required=false, description="Filter attendances by year", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="month", in="query", required=false, description="Filter attendances by month (1-12)", @OA\Schema(type="integer")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(
     *                  property="meta",
     *                  type="object",
     *                  @OA\Property(property="current_page", type="integer"),
     *                  @OA\Property(property="last_page", type="integer"),
     *                  @OA\Property(property="per_page", type="integer"),
     *                  @OA\Property(property="total", type="integer")
     *              ),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(
     *                  @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="user_id", type="integer"),
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="staff_no", type="string"),
     *                  @OA\Property(property="staff_code", type="string"),
     *                  @OA\Property(property="role_id", type="integer", example=2),
     *                  @OA\Property(property="role", type="string", example="Teacher"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string"),
     *                  @OA\Property(property="joining_letter", type="string"),
     *                  @OA\Property(property="other_document", type="string"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string"),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time"),
     *                  @OA\Property(property="deleted_at", type="string", format="date-time")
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
        $limit = $request->input('limit', 15);
        $query = Staff::with([
            'user',
            'attendances' => function ($q) use ($request) {
                if ($request->filled('date')) {
                    $q->where('date', $request->input('date'));
                } elseif ($request->filled('month') && $request->filled('year')) {
                    $q->whereYear('date', $request->input('year'))
                      ->whereMonth('date', $request->input('month'));
                } elseif ($request->filled('date_from') && $request->filled('date_to')) {
                    $q->whereBetween('date', [$request->input('date_from'), $request->input('date_to')]);
                }
                $q->orderBy('date', 'desc');
            }
        ])->latest();

        if ($request->filled('role_id')) {
            $roleObj = \Spatie\Permission\Models\Role::find($request->input('role_id'));
            if ($roleObj) {
                $query->where('role', $roleObj->name);
            }
        } elseif ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('staff_code', 'like', "%{$search}%");
            });
        }

        $data = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $data->items(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    /**
     * @OA\Post(
     *      path="/api/staff",
     *      operationId="storeStaff",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Store new staff",
     *      description="Returns saved staff data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  required={"role","email"},
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="category", type="string", example="Teaching"),
     *                  @OA\Property(property="staff_code", type="string", example="STF001"),
     *                  @OA\Property(property="staff_no", type="string", example="STF001"),
     *                  @OA\Property(property="role", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string", format="binary"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string", format="binary"),
     *                  @OA\Property(property="joining_letter", type="string", format="binary"),
     *                  @OA\Property(property="other_document", type="string", format="binary"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string")
     *              )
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
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="staff_no", type="string"),
     *                  @OA\Property(property="role", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string"),
     *                  @OA\Property(property="joining_letter", type="string"),
     *                  @OA\Property(property="other_document", type="string"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string"),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time"),
     *                  @OA\Property(property="deleted_at", type="string", format="date-time")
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
        if ($request->filled('role_id') && !$request->filled('role')) {
            $roleObj = \Spatie\Permission\Models\Role::find($request->input('role_id'));
            if ($roleObj) {
                $request->merge(['role' => $roleObj->name]);
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'staff_code' => 'nullable|string',
            'staff_no' => 'nullable|string',
            'category' => 'nullable|string',
            'role_id' => 'nullable',
            'role' => 'required_without:role_id',
            'full_name' => 'nullable|string',
            'first_name' => 'nullable|string',
            'last_name' => 'nullable|string',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string',
            'designation' => 'nullable|string',
            'last_name' => 'nullable|string',
            'father_name' => 'nullable|string',
            'mother_name' => 'nullable|string',
            'gender' => 'nullable|string',
            'dob' => 'nullable|date',
            'date_of_joining' => 'nullable|date',
            'marital_status' => 'nullable|string',
            'emergency_mobile' => 'nullable|string',
            'driving_license' => 'nullable|string',
            'photo' => 'nullable|image|max:5120',
            'is_expert_staff' => 'nullable|boolean',
            'current_address' => 'nullable|string',
            'permanent_address' => 'nullable|string',
            'qualifications' => 'nullable|string',
            'experience' => 'nullable|string',
            'facebook_url' => 'nullable|url',
            'twitter_url' => 'nullable|url',
            'linkedin_url' => 'nullable|url',
            'instagram_url' => 'nullable|url',
            'resume' => 'nullable|file|max:5120',
            'joining_letter' => 'nullable|file|max:5120',
            'other_document' => 'nullable|file|max:5120',
            'bank_account_name' => 'nullable|string',
            'bank_account_no' => 'nullable|string',
            'bank_name' => 'nullable|string',
            'bank_branch_name' => 'nullable|string',
            'epf_no' => 'nullable|string',
            'basic_salary' => 'nullable|numeric',
            'contract_type' => 'nullable|string',
            'location' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();
        $data['staff_code'] = $request->staff_code ?? $request->staff_no;
        
        // Handle direct public file uploads
        if ($request->hasFile('photo')) {
            $uploadDir = public_path('uploads/staff_photos');
            \Illuminate\Support\Facades\File::ensureDirectoryExists($uploadDir);
            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $data['photo'] = '/uploads/staff_photos/' . $filename;
        }
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            $filename = time() . '_resume_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['resume'] = '/uploads/staff_documents/' . $filename;
        }
        if ($request->hasFile('joining_letter')) {
            $file = $request->file('joining_letter');
            $filename = time() . '_joining_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['joining_letter'] = '/uploads/staff_documents/' . $filename;
        }
        if ($request->hasFile('other_document')) {
            $file = $request->file('other_document');
            $filename = time() . '_other_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['other_document'] = '/uploads/staff_documents/' . $filename;
        }

        $fullName = $data['full_name'] ?? $data['name'] ?? trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $data['full_name'] = $fullName;
        unset($data['name']);

        return DB::transaction(function () use ($data, $fullName) {
            $user = User::create([
                'name' => $fullName,
                'full_name' => $fullName,
                'email' => $data['email'],
                'password' => Hash::make('123456'),
                'is_active' => true,
            ]);

            // Assign staff role (teacher/staff/admin) if it exists
            try {
                \Spatie\Permission\Models\Role::firstOrCreate(['name' => $data['role'], 'guard_name' => 'web']);
                \Spatie\Permission\Models\Role::firstOrCreate(['name' => $data['role'], 'guard_name' => 'sanctum']);
                $user->assignRole($data['role']);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Could not assign staff role: " . $e->getMessage());
            }

            // Check if staff member is ALSO a parent of a student in the school
            $isParent = \App\Models\StudentParent::where('father_email', $data['email'])
                ->orWhere('mother_email', $data['email'])
                ->orWhere('guardian_email', $data['email'])
                ->exists();

            if ($isParent) {
                try {
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'web']);
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'sanctum']);
                    if (!$user->hasRole('parent')) {
                        $user->assignRole('parent');
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not assign parent role: " . $e->getMessage());
                }
            }

            $data['user_id'] = $user->id;
            $item = Staff::create($data);

            // Send welcome password reset / setup email
            AccountNotificationService::sendWelcomeResetEmail($user);

            \App\Services\ErpNotificationService::notifyAdmins(
                'New Staff Account Created',
                ($item->full_name ?: 'A new staff member') . " joined as " . ($item->role ?: 'Staff') . ".",
                ['staff_id' => $item->id],
                'staff_created',
                [$user->id]
            );

            return response()->json([
                'success' => true,
                'data' => $item->load('user')
            ]);
        });
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *      path="/api/staff/{id}",
     *      operationId="getStaffById",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Get staff information",
     *      description="Returns staff data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Staff id",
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
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="staff_no", type="string"),
     *                  @OA\Property(property="role", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string"),
     *                  @OA\Property(property="joining_letter", type="string"),
     *                  @OA\Property(property="other_document", type="string"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string"),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time"),
     *                  @OA\Property(property="deleted_at", type="string", format="date-time")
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
        $item = Staff::with([
            'user',
            'attendances' => function ($q) {
                $q->orderBy('date', 'desc');
            }
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/staff/{id}/attendances",
     *      operationId="getStaffAttendancesList",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Get attendance records for a specific staff member",
     *      description="Returns all attendance history for a staff member with optional date, year, month, date_from, date_to, and status filtering.",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, description="Staff ID", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="date", in="query", required=false, description="Exact date (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="year", in="query", required=false, description="Year (e.g. 2026)", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="month", in="query", required=false, description="Month (1-12)", @OA\Schema(type="integer")),
     *      @OA\Parameter(name="date_from", in="query", required=false, description="Start date (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="date_to", in="query", required=false, description="End date (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="status", in="query", required=false, description="Status filter (Present, Absent, Late, Half Day, Holiday)", @OA\Schema(type="string")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="staff", type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="John Doe"),
     *                  @OA\Property(property="staff_code", type="string", example="STF001"),
     *                  @OA\Property(property="role", type="string", example="Teacher"),
     *                  @OA\Property(property="designation", type="string", example="Mathematics Teacher")
     *              ),
     *              @OA\Property(property="summary", type="object",
     *                  @OA\Property(property="total", type="integer", example=25),
     *                  @OA\Property(property="present", type="integer", example=22),
     *                  @OA\Property(property="absent", type="integer", example=2),
     *                  @OA\Property(property="late", type="integer", example=1),
     *                  @OA\Property(property="half_day", type="integer", example=0),
     *                  @OA\Property(property="holiday", type="integer", example=0)
     *              ),
     *              @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *          )
     *      )
     * )
     */
    public function attendances(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);
        $query = \App\Models\StaffAttendance::where('staff_id', $id)->orderBy('date', 'desc');

        if ($request->filled('date')) {
            $query->where('date', $request->input('date'));
        }
        if ($request->filled('year')) {
            $query->whereYear('date', $request->input('year'));
        }
        if ($request->filled('month')) {
            $query->whereMonth('date', $request->input('month'));
        }
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $attendances = $query->get();

        return response()->json([
            'success' => true,
            'staff' => [
                'id' => $staff->id,
                'name' => $staff->full_name,
                'staff_code' => $staff->staff_code,
                'role' => $staff->role,
                'designation' => $staff->designation,
            ],
            'summary' => [
                'total' => $attendances->count(),
                'present' => $attendances->where('status', 'Present')->count(),
                'absent' => $attendances->where('status', 'Absent')->count(),
                'late' => $attendances->where('status', 'Late')->count(),
                'half_day' => $attendances->where('status', 'Half Day')->count(),
                'holiday' => $attendances->where('status', 'Holiday')->count(),
            ],
            'data' => $attendances
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * @OA\Put(
     *      path="/api/staff/{id}",
     *      operationId="updateStaff",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Update existing staff",
     *      description="Returns updated staff data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Staff id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="staff_no", type="string"),
     *                  @OA\Property(property="role", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string", format="binary"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string", format="binary"),
     *                  @OA\Property(property="joining_letter", type="string", format="binary"),
     *                  @OA\Property(property="other_document", type="string", format="binary"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string")
     *              )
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
     *                  @OA\Property(property="email", type="string"),
     *                  @OA\Property(property="phone", type="string"),
     *                  @OA\Property(property="designation", type="string"),
     *                  @OA\Property(property="staff_no", type="string"),
     *                  @OA\Property(property="role", type="string"),
     *                  @OA\Property(property="first_name", type="string"),
     *                  @OA\Property(property="last_name", type="string"),
     *                  @OA\Property(property="full_name", type="string"),
     *                  @OA\Property(property="father_name", type="string"),
     *                  @OA\Property(property="mother_name", type="string"),
     *                  @OA\Property(property="gender", type="string"),
     *                  @OA\Property(property="dob", type="string", format="date"),
     *                  @OA\Property(property="date_of_joining", type="string", format="date"),
     *                  @OA\Property(property="marital_status", type="string"),
     *                  @OA\Property(property="emergency_mobile", type="string"),
     *                  @OA\Property(property="driving_license", type="string"),
     *                  @OA\Property(property="photo", type="string"),
     *                  @OA\Property(property="is_expert_staff", type="boolean"),
     *                  @OA\Property(property="current_address", type="string"),
     *                  @OA\Property(property="permanent_address", type="string"),
     *                  @OA\Property(property="qualifications", type="string"),
     *                  @OA\Property(property="experience", type="string"),
     *                  @OA\Property(property="facebook_url", type="string"),
     *                  @OA\Property(property="twitter_url", type="string"),
     *                  @OA\Property(property="linkedin_url", type="string"),
     *                  @OA\Property(property="instagram_url", type="string"),
     *                  @OA\Property(property="resume", type="string"),
     *                  @OA\Property(property="joining_letter", type="string"),
     *                  @OA\Property(property="other_document", type="string"),
     *                  @OA\Property(property="bank_account_name", type="string"),
     *                  @OA\Property(property="bank_account_no", type="string"),
     *                  @OA\Property(property="bank_name", type="string"),
     *                  @OA\Property(property="bank_branch_name", type="string"),
     *                  @OA\Property(property="epf_no", type="string"),
     *                  @OA\Property(property="basic_salary", type="number", format="float"),
     *                  @OA\Property(property="contract_type", type="string"),
     *                  @OA\Property(property="location", type="string"),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time"),
     *                  @OA\Property(property="deleted_at", type="string", format="date-time")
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
        $item = Staff::findOrFail($id);
        
        if ($request->filled('role_id') && !$request->filled('role')) {
            $roleObj = \Spatie\Permission\Models\Role::find($request->input('role_id'));
            if ($roleObj) {
                $request->merge(['role' => $roleObj->name]);
            }
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'staff_code' => 'nullable|string',
            'staff_no' => 'nullable|string',
            'category' => 'nullable|string',
            'role_id' => 'nullable',
            'role' => 'sometimes|required',
            'first_name' => 'sometimes|required',
            'email' => 'sometimes|required|email'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();
        if ($request->has('staff_code') || $request->has('staff_no')) {
            $data['staff_code'] = $request->staff_code ?? $request->staff_no;
        }
        
        // Handle direct public file uploads
        if ($request->hasFile('photo')) {
            $uploadDir = public_path('uploads/staff_photos');
            \Illuminate\Support\Facades\File::ensureDirectoryExists($uploadDir);
            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $data['photo'] = '/uploads/staff_photos/' . $filename;
        }
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            $filename = time() . '_resume_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['resume'] = '/uploads/staff_documents/' . $filename;
        }
        if ($request->hasFile('joining_letter')) {
            $file = $request->file('joining_letter');
            $filename = time() . '_joining_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['joining_letter'] = '/uploads/staff_documents/' . $filename;
        }
        if ($request->hasFile('other_document')) {
            $file = $request->file('other_document');
            $filename = time() . '_other_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/staff_documents'), $filename);
            $data['other_document'] = '/uploads/staff_documents/' . $filename;
        }

        if ($request->has('first_name') || $request->has('last_name') || $request->has('full_name') || $request->has('name')) {
            $fullName = $data['full_name'] ?? $data['name'] ?? trim(($data['first_name'] ?? $item->first_name) . ' ' . ($data['last_name'] ?? $item->last_name));
            $data['full_name'] = $fullName;
            unset($data['name']);
        }

        $item->update($data);

        if ($item->user) {
            $fullName = $item->full_name;
            $userUpdate = [
                'name' => $fullName,
                'full_name' => $fullName
            ];
            if ($request->has('email')) {
                $userUpdate['email'] = $request->email;
            }
            $item->user->update($userUpdate);

            $profileData = [];
            if (!empty($data['phone'])) {
                $profileData['phone'] = $data['phone'];
            }
            if (!empty($data['photo'])) {
                $profileData['photo'] = $data['photo'];
            }
            if (!empty($profileData)) {
                $profileData['updated_at'] = now();
                $existingProfile = \Illuminate\Support\Facades\DB::table('user_profiles')->where('user_id', $item->user->id)->first();
                if ($existingProfile) {
                    \Illuminate\Support\Facades\DB::table('user_profiles')->where('user_id', $item->user->id)->update($profileData);
                } else {
                    $profileData['user_id'] = $item->user->id;
                    $profileData['created_at'] = now();
                    \Illuminate\Support\Facades\DB::table('user_profiles')->insert($profileData);
                }
            }

            if (isset($data['role'])) {
                try {
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => $data['role'], 'guard_name' => 'web']);
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => $data['role'], 'guard_name' => 'sanctum']);
                    $item->user->syncRoles([$data['role']]);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not sync staff role on update: " . $e->getMessage());
                }
            }
        }
        \App\Services\ErpNotificationService::notifyAdmins(
            'Staff Account Updated',
            ($item->full_name ?: 'Staff') . "'s profile has been updated.",
            ['staff_id' => $item->id],
            'staff_updated',
            $item->user_id ? [$item->user_id] : []
        );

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
     *      path="/api/staff/{id}",
     *      operationId="deleteStaff",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Delete existing staff",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Staff id",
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
        if (!auth()->user()?->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only administrators can delete staff records.'
            ], 403);
        }

        $item = Staff::findOrFail($id);
        $staffName = $item->full_name ?: 'Staff';
        $staffUserId = $item->user_id;
        $item->delete();

        \App\Services\ErpNotificationService::notifyAdmins(
            'Staff Account Removed',
            "{$staffName}'s staff account has been removed.",
            ['staff_id' => $id],
            'staff_deleted',
            $staffUserId ? [$staffUserId] : []
        );

        return response()->json([
            'success' => true,
            'message' => 'Deleted'
        ]);
    }
    // Bulk create staff
    /**
     * @OA\Post(
     *      path="/api/staff/bulk",
     *      operationId="bulkStoreStaff",
     *      tags={"2. Staff & HR - Staff"},
     *      summary="Bulk store new staff",
     *      description="Returns saved staff data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"staffs"},
     *              @OA\Property(
     *                  property="staffs",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      required={"email","role"},
     *                      @OA\Property(property="email", type="string"),
     *                      @OA\Property(property="phone", type="string"),
     *                      @OA\Property(property="designation", type="string"),
     *                      @OA\Property(property="category", type="string", example="Teaching"),
     *                      @OA\Property(property="staff_code", type="string", example="STF001"),
     *                      @OA\Property(property="staff_no", type="string", example="STF001"),
     *                      @OA\Property(property="role", type="string"),
     *                      @OA\Property(property="first_name", type="string"),
     *                      @OA\Property(property="last_name", type="string"),
     *                      @OA\Property(property="full_name", type="string"),
     *                      @OA\Property(property="father_name", type="string"),
     *                      @OA\Property(property="mother_name", type="string"),
     *                      @OA\Property(property="gender", type="string"),
     *                      @OA\Property(property="dob", type="string", format="date"),
     *                      @OA\Property(property="date_of_joining", type="string", format="date"),
     *                      @OA\Property(property="marital_status", type="string"),
     *                      @OA\Property(property="emergency_mobile", type="string"),
     *                      @OA\Property(property="driving_license", type="string"),
     *                      @OA\Property(property="photo", type="string"),
     *                      @OA\Property(property="is_expert_staff", type="boolean"),
     *                      @OA\Property(property="current_address", type="string"),
     *                      @OA\Property(property="permanent_address", type="string"),
     *                      @OA\Property(property="qualifications", type="string"),
     *                      @OA\Property(property="experience", type="string"),
     *                      @OA\Property(property="facebook_url", type="string"),
     *                      @OA\Property(property="twitter_url", type="string"),
     *                      @OA\Property(property="linkedin_url", type="string"),
     *                      @OA\Property(property="instagram_url", type="string"),
     *                      @OA\Property(property="resume", type="string"),
     *                      @OA\Property(property="joining_letter", type="string"),
     *                      @OA\Property(property="other_document", type="string"),
     *                      @OA\Property(property="bank_account_name", type="string"),
     *                      @OA\Property(property="bank_account_no", type="string"),
     *                      @OA\Property(property="bank_name", type="string"),
     *                      @OA\Property(property="bank_branch_name", type="string"),
     *                      @OA\Property(property="epf_no", type="string"),
     *                      @OA\Property(property="basic_salary", type="number", format="float"),
     *                      @OA\Property(property="contract_type", type="string"),
     *                      @OA\Property(property="location", type="string")
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Staffs created successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(type="object")
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation Error"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated"
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      )
     * )
     */
    public function bulkStore(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'staffs' => 'required|array',
            'staffs.*.staff_code' => 'nullable|string',
            'staffs.*.staff_no' => 'nullable|string',
            'staffs.*.category' => 'nullable|string',
            'staffs.*.role' => 'required',
            'staffs.*.full_name' => 'nullable|string',
            'staffs.*.first_name' => 'nullable|string',
            'staffs.*.last_name' => 'nullable|string',
            'staffs.*.email' => 'required|email|distinct|unique:staff,email|unique:users,email',
            'staffs.*.phone' => 'nullable|string',
            'staffs.*.designation' => 'nullable|string',
            'staffs.*.father_name' => 'nullable|string',
            'staffs.*.mother_name' => 'nullable|string',
            'staffs.*.gender' => 'nullable|string',
            'staffs.*.dob' => 'nullable|date',
            'staffs.*.date_of_joining' => 'nullable|date',
            'staffs.*.marital_status' => 'nullable|string',
            'staffs.*.emergency_mobile' => 'nullable|string',
            'staffs.*.driving_license' => 'nullable|string',
            'staffs.*.photo' => 'nullable|string',
            'staffs.*.is_expert_staff' => 'nullable|boolean',
            'staffs.*.current_address' => 'nullable|string',
            'staffs.*.permanent_address' => 'nullable|string',
            'staffs.*.qualifications' => 'nullable|string',
            'staffs.*.experience' => 'nullable|string',
            'staffs.*.facebook_url' => 'nullable|url',
            'staffs.*.twitter_url' => 'nullable|url',
            'staffs.*.linkedin_url' => 'nullable|url',
            'staffs.*.instagram_url' => 'nullable|url',
            'staffs.*.resume' => 'nullable|string',
            'staffs.*.joining_letter' => 'nullable|string',
            'staffs.*.other_document' => 'nullable|string',
            'staffs.*.bank_account_name' => 'nullable|string',
            'staffs.*.bank_account_no' => 'nullable|string',
            'staffs.*.bank_name' => 'nullable|string',
            'staffs.*.bank_branch_name' => 'nullable|string',
            'staffs.*.epf_no' => 'nullable|string',
            'staffs.*.basic_salary' => 'nullable|numeric',
            'staffs.*.contract_type' => 'nullable|string',
            'staffs.*.location' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $createdStaffs = [];

            foreach ($request->staffs as $staffData) {
                $staffCode = $staffData['staff_code'] ?? $staffData['staff_no'] ?? null;
                if ($staffCode) {
                    $staffData['staff_code'] = $staffCode;
                }
                $fullName = $staffData['full_name'] ?? $staffData['name'] ?? trim(($staffData['first_name'] ?? '') . ' ' . ($staffData['last_name'] ?? ''));
                $staffData['full_name'] = $fullName;
                unset($staffData['name']);

                $user = User::create([
                    'name' => $fullName,
                    'full_name' => $fullName,
                    'email' => $staffData['email'],
                    'password' => Hash::make('123456'),
                    'is_active' => true,
                ]);

                try {
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => $staffData['role'], 'guard_name' => 'web']);
                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => $staffData['role'], 'guard_name' => 'sanctum']);
                    $user->assignRole($staffData['role']);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not assign staff role in bulk: " . $e->getMessage());
                }

                $staffData['user_id'] = $user->id;
                $staff = Staff::create($staffData);
                $createdStaffs[] = $staff->id;

                // Send welcome password reset / setup email
                AccountNotificationService::sendWelcomeResetEmail($user);
            }

            DB::commit();

            \App\Services\ErpNotificationService::notifyAdmins(
                'Bulk Staff Import Completed',
                count($createdStaffs) . ' staff accounts have been created in bulk.',
                ['count' => count($createdStaffs)],
                'staff_bulk_created'
            );

            return response()->json([
                'success' => true,
                'message' => 'Staff created successfully',
                'data' => Staff::with('user')->whereIn('id', $createdStaffs)->get()
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create staff',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *      path="/api/staff/bulk-photos",
     *      operationId="bulkUploadStaffPhotos",
     *      tags={"2. Staff Management - Staff"},
     *      summary="Bulk upload staff photos",
     *      description="Upload multiple staff photos via multipart files (photos[] matched by staff_ids[]/identifiers[] or filename such as staff_code/id) or items[] with base64 images.",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  @OA\Property(property="photos[]", type="array", @OA\Items(type="string", format="binary")),
     *                  @OA\Property(property="identifiers[]", type="array", @OA\Items(type="string"), description="Optional staff_code or staff id per file")
     *              )
     *          ),
     *          @OA\JsonContent(
     *              @OA\Property(
     *                  property="items",
     *                  type="array",
     *                  @OA\Items(
     *                      @OA\Property(property="staff_id", type="integer", example=1),
     *                      @OA\Property(property="staff_code", type="string", example="STF001"),
     *                      @OA\Property(property="photo", type="string", example="data:image/jpeg;base64,...")
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(response=200, description="Bulk photos processed")
     * )
     */
    public function bulkUploadPhotos(Request $request)
    {
        $files = $request->file('photos') ?? $request->file('files') ?? [];
        if ($files instanceof \Illuminate\Http\UploadedFile) {
            $files = [$files];
        }
        $items = $request->input('items', []);

        if (empty($files) && empty($items)) {
            return response()->json([
                'success' => false,
                'message' => 'Provide photos[] multipart files or items[] payload.',
            ], 422);
        }

        $identifiers = $request->input('identifiers', $request->input('staff_ids', []));
        $uploaded = [];
        $failed = [];

        foreach ($files as $idx => $file) {
            $origName = $file->getClientOriginalName();
            $rawIdent = $identifiers[$idx] ?? pathinfo($origName, PATHINFO_FILENAME);
            $ident = trim((string) $rawIdent);

            $staff = Staff::where('staff_code', $ident)
                ->when(is_numeric($ident), fn ($q) => $q->orWhere('id', (int) $ident))
                ->first();

            if (!$staff) {
                $failed[] = ['file' => $origName, 'identifier' => $ident, 'reason' => 'No matching staff found'];
                continue;
            }

            $photoPath = '/' . ltrim(\App\Services\StudentPhotoService::upload(['photo' => $file], 'photo', 'uploads/staff_photos', 'staff_' . $staff->id), '/');
            $staff->update(['photo' => $photoPath]);

            $uploaded[] = [
                'id'         => $staff->id,
                'staff_code' => $staff->staff_code,
                'name'       => $staff->full_name ?? trim(($staff->first_name ?? '') . ' ' . ($staff->last_name ?? '')),
                'photo'      => $photoPath,
            ];
        }

        foreach ($items as $idx => $row) {
            $staffId = $row['staff_id'] ?? $row['id'] ?? null;
            $ident = $row['staff_code'] ?? $row['identifier'] ?? null;

            $staff = $staffId
                ? Staff::find($staffId)
                : ($ident ? Staff::where('staff_code', $ident)->first() : null);

            if (!$staff) {
                $failed[] = ['index' => $idx, 'identifier' => $staffId ?? $ident, 'reason' => 'No matching staff found'];
                continue;
            }

            $rawPath = \App\Services\StudentPhotoService::upload(['photo' => $row['photo'] ?? null], 'photo', 'uploads/staff_photos', 'staff_' . $staff->id);
            if (!$rawPath) {
                $failed[] = ['index' => $idx, 'id' => $staff->id, 'reason' => 'Invalid or empty photo'];
                continue;
            }

            $photoPath = '/' . ltrim($rawPath, '/');
            $staff->update(['photo' => $photoPath]);
            $uploaded[] = [
                'id'         => $staff->id,
                'staff_code' => $staff->staff_code,
                'name'       => $staff->full_name ?? trim(($staff->first_name ?? '') . ' ' . ($staff->last_name ?? '')),
                'photo'      => $photoPath,
            ];
        }

        return response()->json([
            'success'        => true,
            'message'        => count($uploaded) . ' staff photo(s) uploaded successfully.',
            'uploaded_count' => count($uploaded),
            'failed_count'   => count($failed),
            'uploaded'       => $uploaded,
            'failed'         => $failed,
        ]);
    }
}
