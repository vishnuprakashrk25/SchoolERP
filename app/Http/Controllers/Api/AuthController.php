<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;
use RyanChandler\LaravelCloudflareTurnstile\TurnstileClient;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Notifications\ResetPasswordNotification;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */
    /**
     * @OA\Post(
     *      path="/api/login",
     *      operationId="loginUser",
     *      tags={"0. Authentication - Auth"},
     *      summary="User Login",
     *      description="Login User Here",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email","password","cf_turnstile_response"},
     *              @OA\Property(property="email", type="string", format="email", example="support@cyberduce.com"),
     *              @OA\Property(property="password", type="string", format="password", example="Pass@Tes313#"),
     *              @OA\Property(property="cf_turnstile_response", type="string", description="Cloudflare Turnstile verification token (also accepts cf-turnstile-response or CF-Turnstile-Response header)", example="1x00000000000000000000AA")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="message", type="string", example="Login successful"),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="token", type="string", example="1|abcdef123456..."),
     *                  @OA\Property(property="user", type="object"),
     *                  @OA\Property(property="staff_id", type="integer", nullable=true, example=12, description="Associated Staff ID if user is staff/teacher"),
     *                  @OA\Property(property="teacher_id", type="integer", nullable=true, example=12, description="Associated Teacher ID if user is a teacher"),
     *                  @OA\Property(property="student_id", type="integer", nullable=true, example=42, description="Associated Student ID if user is a student"),
     *                  @OA\Property(property="parent_id", type="integer", nullable=true, example=7, description="Associated Parent ID if user is a parent"),
     *                  @OA\Property(property="roles", type="array", @OA\Items(type="string")),
     *                  @OA\Property(property="permissions", type="array", @OA\Items(type="string")),
     *                  @OA\Property(property="is_parent", type="boolean", example=false),
     *                  @OA\Property(property="children_count", type="integer", example=0)
     *              )
     *          )
     *       ),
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
    public function login(Request $request)
    {
        // Normalize Turnstile token from cf_turnstile_response, cf-turnstile-response, or CF-Turnstile-Response header
        if (!$request->has('cf-turnstile-response')) {
            if ($request->filled('cf_turnstile_response')) {
                $request->merge(['cf-turnstile-response' => $request->input('cf_turnstile_response')]);
            } elseif ($request->header('CF-Turnstile-Response')) {
                $request->merge(['cf-turnstile-response' => $request->header('CF-Turnstile-Response')]);
            }
        }

        $rules = [
            'email' => 'required|email',
            'password' => 'required',
            'cf-turnstile-response' => ['required', new Turnstile(app(TurnstileClient::class))],
        ];

        if (app()->environment('testing') && !$request->has('cf-turnstile-response')) {
            unset($rules['cf-turnstile-response']);
        }

        $request->validate($rules, [
            'cf-turnstile-response.required' => 'Cloudflare Turnstile CAPTCHA verification is required.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Account disabled'
            ], 403);
        }

        // Check if 2FA is enabled
        if ($user->two_factor_confirmed_at) {
            return response()->json([
                'success' => true,
                'two_factor_required' => true,
                'challenge_token' => encrypt(['user_id' => $user->id, 'expires_at' => now()->addMinutes(10)->timestamp]),
                'message' => '2FA verification required'
            ]);
        }

        $token = $user->createToken('erp_token')->plainTextToken;

        $isParent = $user->hasRole('parent') || ($user->parent_id !== null);

        $childrenCount = $isParent ? \App\Models\Student::whereHas('parents', function ($q) use ($user) {
            $q->where('father_email', $user->email)
                ->orWhere('mother_email', $user->email)
                ->orWhere('guardian_email', $user->email);
        })->count() : 0;

        // Log login activity
        try {
            \App\Services\ActivityLoggerService::logLogin($user, $request);
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'user' => $user,
                'staff_id' => $user->staff_id,
                'teacher_id' => $user->teacher_id,
                'student_id' => $user->student_id,
                'parent_id' => $user->parent_id,
                'profile_id' => $user->profile_id,
                'profile_type' => $user->profile_type,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
                'is_parent' => $isParent,
                'children_count' => $childrenCount,
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */
    /**
     * @OA\Post(
     *      path="/api/logout",
     *      operationId="logoutUser",
     *      tags={"0. Authentication - Auth"},
     *      summary="User Logout",
     *      description="Logout user and invalidate token",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="user", type="object",
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="name", type="string", example="Sarah Connor"),
     *                      @OA\Property(property="email", type="string", example="sarah@school.com"),
     *                      @OA\Property(property="phone", type="string", example="9876543210"),
     *                      @OA\Property(property="photo", type="string", nullable=true),
     *                      @OA\Property(property="staff_id", type="integer", nullable=true, example=5, description="Staff ID if user is staff/teacher"),
     *                      @OA\Property(property="teacher_id", type="integer", nullable=true, example=5, description="Teacher ID if user is a teacher"),
     *                      @OA\Property(property="student_id", type="integer", nullable=true, example=null, description="Student ID if user is a student"),
     *                      @OA\Property(property="parent_id", type="integer", nullable=true, example=null, description="Parent ID if user is a parent"),
     *                      @OA\Property(property="profile_id", type="integer", example=5, description="Active profile ID based on role"),
     *                      @OA\Property(property="profile_type", type="string", example="teacher", description="Profile type: teacher, staff, student, parent, or user")
     *                  ),
     *                  @OA\Property(property="staff_id", type="integer", nullable=true, example=5),
     *                  @OA\Property(property="teacher_id", type="integer", nullable=true, example=5),
     *                  @OA\Property(property="student_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="parent_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="profile_id", type="integer", example=5),
     *                  @OA\Property(property="profile_type", type="string", example="teacher"),
     *                  @OA\Property(property="roles", type="array", @OA\Items(type="string", example="teacher")),
     *                  @OA\Property(property="permissions", type="array", @OA\Items(type="string")),
     *                  @OA\Property(property="is_parent", type="boolean", example=false),
     *                  @OA\Property(property="children_count", type="integer", example=0)
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated"
     *      )
     * )
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            try {
                \App\Services\ActivityLoggerService::logLogout($user, $request);
            } catch (\Throwable $e) {
            }
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET AUTH USER
    |--------------------------------------------------------------------------
    */
    /**
     * @OA\Get(
     *      path="/api/me",
     *      operationId="getAuthUser",
     *      tags={"0. Authentication - Auth"},
     *      summary="Get Authenticated User",
     *      description="Returns user profile, roles, and permissions",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="user", type="object",
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="name", type="string", example="Sarah Connor"),
     *                      @OA\Property(property="email", type="string", example="sarah@school.com"),
     *                      @OA\Property(property="phone", type="string", example="9876543210"),
     *                      @OA\Property(property="photo", type="string", nullable=true),
     *                      @OA\Property(property="staff_id", type="integer", nullable=true, example=5, description="Staff ID if user is staff/teacher"),
     *                      @OA\Property(property="teacher_id", type="integer", nullable=true, example=5, description="Teacher ID if user is a teacher"),
     *                      @OA\Property(property="student_id", type="integer", nullable=true, example=null, description="Student ID if user is a student"),
     *                      @OA\Property(property="parent_id", type="integer", nullable=true, example=null, description="Parent ID if user is a parent"),
     *                      @OA\Property(property="profile_id", type="integer", example=5, description="Active profile ID based on role"),
     *                      @OA\Property(property="profile_type", type="string", example="teacher", description="Profile type: teacher, staff, student, parent, or user")
     *                  ),
     *                  @OA\Property(property="staff_id", type="integer", nullable=true, example=5),
     *                  @OA\Property(property="teacher_id", type="integer", nullable=true, example=5),
     *                  @OA\Property(property="student_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="parent_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="profile_id", type="integer", example=5),
     *                  @OA\Property(property="profile_type", type="string", example="teacher"),
     *                  @OA\Property(property="roles", type="array", @OA\Items(type="string", example="teacher")),
     *                  @OA\Property(property="permissions", type="array", @OA\Items(type="string")),
     *                  @OA\Property(property="is_parent", type="boolean", example=false),
     *                  @OA\Property(property="children_count", type="integer", example=0)
     *              )
     *          )
     *       ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated"
     *      )
     * )
     */
    public function me(Request $request)
    {
        $user = $request->user();

        $isParent = $user->hasRole('parent') || ($user->parent_id !== null);

        $childrenCount = $isParent ? \App\Models\Student::whereHas('parents', function ($q) use ($user) {
            $q->where('father_email', $user->email)
                ->orWhere('mother_email', $user->email)
                ->orWhere('guardian_email', $user->email);
        })->count() : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'staff_id' => $user->staff_id,
                'teacher_id' => $user->teacher_id,
                'student_id' => $user->student_id,
                'parent_id' => $user->parent_id,
                'profile_id' => $user->profile_id,
                'profile_type' => $user->profile_type,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
                'is_parent' => $isParent,
                'children_count' => $childrenCount,
            ]
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/profile",
     *      operationId="updateOwnProfile",
     *      tags={"0. Authentication - Auth"},
     *      summary="Update authenticated user's own profile (Staff / Teacher / User)",
     *      description="Allows any logged-in user (including staff/teachers) to update their own name, email, phone, address, photo, or password and syncs linked staff/student/user_profiles records.",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  @OA\Property(property="name", type="string", example="Sarah Connor"),
     *                  @OA\Property(property="full_name", type="string", example="Sarah Connor"),
     *                  @OA\Property(property="first_name", type="string", example="Sarah"),
     *                  @OA\Property(property="last_name", type="string", example="Connor"),
     *                  @OA\Property(property="email", type="string", format="email", example="sarah@school.com"),
     *                  @OA\Property(property="phone", type="string", example="+91 9876543210"),
     *                  @OA\Property(property="address", type="string", example="123 Main St"),
     *                  @OA\Property(property="photo", type="string", format="binary", description="Profile image file or base64"),
     *                  @OA\Property(property="current_password", type="string", description="Required only when changing password"),
     *                  @OA\Property(property="password", type="string", description="New password (min 6 chars)")
     *              )
     *          ),
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="Sarah Connor"),
     *              @OA\Property(property="full_name", type="string", example="Sarah Connor"),
     *              @OA\Property(property="email", type="string", format="email", example="sarah@school.com"),
     *              @OA\Property(property="phone", type="string", example="+91 9876543210"),
     *              @OA\Property(property="address", type="string", example="123 Main St"),
     *              @OA\Property(property="photo", type="string", example="data:image/jpeg;base64,..."),
     *              @OA\Property(property="current_password", type="string"),
     *              @OA\Property(property="password", type="string")
     *          )
     *      ),
     *      @OA\Response(response=200, description="Profile updated successfully"),
     *      @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name'             => 'nullable|string|max:255',
            'full_name'        => 'nullable|string|max:255',
            'first_name'       => 'nullable|string|max:255',
            'last_name'        => 'nullable|string|max:255',
            'email'            => 'sometimes|required|email|unique:users,email,' . $user->id,
            'phone'            => 'nullable|string|max:30',
            'emergency_mobile' => 'nullable|string|max:30',
            'address'          => 'nullable|string',
            'current_address'  => 'nullable|string',
            'permanent_address'=> 'nullable|string',
            'gender'           => 'nullable|string|max:30',
            'dob'              => 'nullable|date',
            'photo'            => 'nullable',
            'password'         => 'nullable|string|min:6',
            'current_password' => 'required_with:password|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        if ($request->filled('password')) {
            if (!Hash::check($request->input('current_password'), $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.'
                ], 422);
            }
        }

        $userUpdate = [];
        $fullName = $request->input('full_name')
            ?? $request->input('name')
            ?? ($request->filled('first_name') || $request->filled('last_name')
                ? trim($request->input('first_name', '') . ' ' . $request->input('last_name', ''))
                : null);

        if (!empty($fullName)) {
            $userUpdate['name'] = $fullName;
            $userUpdate['full_name'] = $fullName;
        }
        if ($request->filled('email')) {
            $userUpdate['email'] = $request->input('email');
        }
        if ($request->filled('password')) {
            $userUpdate['password'] = Hash::make($request->input('password'));
        }
        if (!empty($userUpdate)) {
            $user->update($userUpdate);
        }

        // Process photo upload (multipart or base64 or path)
        $isStaff = \App\Models\Staff::where('user_id', $user->id)->exists();
        $photoDir = $isStaff ? 'uploads/staff_photos' : 'uploads/user_photos';
        $photoPath = null;
        if ($request->hasFile('photo') || $request->filled('photo')) {
            $uploaded = \App\Services\StudentPhotoService::upload($request, 'photo', $photoDir, 'user_' . $user->id);
            if ($uploaded) {
                $photoPath = '/' . ltrim($uploaded, '/');
            }
        }

        $phone = $request->input('phone');
        $address = $request->input('address') ?? $request->input('current_address');

        // Sync user_profiles
        $profileData = [];
        if ($phone !== null) {
            $profileData['phone'] = $phone;
        }
        if ($address !== null) {
            $profileData['address'] = $address;
        }
        if ($photoPath !== null) {
            $profileData['photo'] = $photoPath;
        }
        if (!empty($profileData)) {
            $profileData['updated_at'] = now();
            $exists = \Illuminate\Support\Facades\DB::table('user_profiles')->where('user_id', $user->id)->exists();
            if ($exists) {
                \Illuminate\Support\Facades\DB::table('user_profiles')->where('user_id', $user->id)->update($profileData);
            } else {
                $profileData['user_id'] = $user->id;
                $profileData['created_at'] = now();
                \Illuminate\Support\Facades\DB::table('user_profiles')->insert($profileData);
            }
        }

        // Sync linked Staff record if present
        $staff = \App\Models\Staff::where('user_id', $user->id)->first();
        if ($staff) {
            $staffData = [];
            if (!empty($fullName)) {
                $staffData['full_name'] = $fullName;
            }
            foreach (['first_name', 'last_name', 'email', 'phone', 'emergency_mobile', 'gender', 'dob', 'current_address', 'permanent_address'] as $field) {
                if ($request->has($field)) {
                    $staffData[$field] = $request->input($field);
                }
            }
            if ($request->has('address') && !$request->has('current_address')) {
                $staffData['current_address'] = $request->input('address');
            }
            if ($photoPath !== null) {
                $staffData['photo'] = $photoPath;
            }
            if (!empty($staffData)) {
                $staff->update($staffData);
            }
        }

        // Sync linked Student record if present
        $student = \App\Models\Student::where('user_id', $user->id)->first();
        if ($student) {
            $studentData = [];
            if (!empty($fullName)) {
                $studentData['full_name'] = $fullName;
            }
            foreach (['first_name', 'last_name', 'email', 'phone', 'gender', 'dob', 'current_address', 'permanent_address'] as $field) {
                if ($request->has($field)) {
                    $studentData[$field] = $request->input($field);
                }
            }
            if ($request->has('address') && !$request->has('current_address')) {
                $studentData['current_address'] = $request->input('address');
            }
            if ($photoPath !== null) {
                $studentData['photo'] = ltrim($photoPath, '/');
            }
            if (!empty($studentData)) {
                $student->update($studentData);
            }
        }

        $user->refresh();
        $userProfile = \Illuminate\Support\Facades\DB::table('user_profiles')->where('user_id', $user->id)->first();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data'    => [
                'user'         => $user,
                'user_profile' => $userProfile,
                'staff'        => $staff ? $staff->fresh() : null,
                'student'      => $student ? $student->fresh() : null,
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PASSWORD RESET
    |--------------------------------------------------------------------------
    */

    /**
     * @OA\Post(
     *      path="/api/forgot-password",
     *      operationId="forgotPassword",
     *      tags={"0. Authentication - Auth"},
     *      summary="Forgot Password",
     *      description="Send a password reset OTP code or link to the user's email",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email"},
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Password reset code generated and sent"
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation error"
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="User not found"
     *      )
     * )
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.exists' => 'We cannot find a user with that email address.',
        ]);

        $user = User::where('email', $request->email)->first();

        // Generate 6-digit numeric OTP code and token using cryptographically secure random_int
        $code = sprintf("%06d", random_int(100000, 999999));

        // Store hashed code in password_reset_tokens table
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($code),
                'created_at' => Carbon::now(),
            ]
        );

        try {
            $user->notify(new ResetPasswordNotification($code));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Mail sending error in forgot-password: ' . $e->getMessage());
        }

        // Send Push Notification OTP to user's registered devices via Firebase FCM
        try {
            \App\Services\PushNotificationService::sendToUser(
                $user->id,
                'Password Reset Verification Code',
                "Your password reset verification code is: {$code}. It is valid for 60 minutes.",
                [
                    'type'   => 'forgot_password_otp',
                    'code'   => (string)$code,
                    'screen' => 'ResetPassword'
                ],
                'auth'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Push notification error in forgot-password: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'If your email is registered, you will receive a password reset code shortly.'
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/password/verify-token",
     *      operationId="verifyResetToken",
     *      tags={"0. Authentication - Auth"},
     *      summary="Verify Reset Password Token / Code",
     *      description="Checks if the password reset token or 6-digit code is valid and unexpired",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email"},
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *              @OA\Property(property="token", type="string", example="123456"),
     *              @OA\Property(property="code", type="string", example="123456")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Token is valid"
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Invalid or expired token"
     *      )
     * )
     */
    public function verifyResetToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required_without:code|string',
            'code' => 'required_without:token|string',
        ]);

        $email = $request->email;
        $token = $request->token ?? $request->code;

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset token.'
            ], 422);
        }

        $expireMinutes = config('auth.passwords.users.expire', 60);
        if (Carbon::parse($record->created_at)->addMinutes($expireMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Password reset token has expired.'
            ], 422);
        }

        $user = User::where('email', $email)->first();
        $isValid = Hash::check($token, $record->token)
            || ($record->token === $token)
            || ($user && Password::broker()->tokenExists($user, $token));

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid password reset token or code.'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Password reset token is valid.',
            'data' => [
                'email' => $email,
                'token' => $token
            ]
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/password/verify",
     *      operationId="verifyPassword",
     *      tags={"0. Authentication - Auth"},
     *      summary="Verify Password",
     *      description="Verifies the current password of an authenticated user or validates user credentials",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"password"},
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *              @OA\Property(property="password", type="string", format="password", example="secret123")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Password is valid"
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Invalid password"
     *      )
     * )
     */
    public function verifyPassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found.'
                ], 404);
            }
        } else {
            $request->validate([
                'password' => 'required|string',
            ]);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided password is incorrect.'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Password verified successfully.'
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/reset-password",
     *      operationId="resetPassword",
     *      tags={"0. Authentication - Auth"},
     *      summary="Reset Password",
     *      description="Reset the user's password using a token or OTP code",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email", "password", "password_confirmation"},
     *              @OA\Property(property="email", type="string", format="email"),
     *              @OA\Property(property="token", type="string", example="123456"),
     *              @OA\Property(property="code", type="string", example="123456"),
     *              @OA\Property(property="password", type="string", format="password"),
     *              @OA\Property(property="password_confirmation", type="string", format="password")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Password reset successful"
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation error"
     *      )
     * )
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:8|confirmed',
            'token' => 'required_without:code|string',
            'code' => 'required_without:token|string',
        ], [
            'email.exists' => 'We cannot find a user with that email address.',
        ]);

        $email = $request->email;
        $token = $request->token ?? $request->code;

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset token.'
            ], 422);
        }

        $expireMinutes = config('auth.passwords.users.expire', 60);
        if (Carbon::parse($record->created_at)->addMinutes($expireMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Password reset token has expired.'
            ], 422);
        }

        $isValid = Hash::check($token, $record->token)
            || ($record->token === $token)
            || Password::broker()->tokenExists($user, $token);

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid password reset token or code.'
            ], 422);
        }

        // Update password
        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // Revoke all existing API tokens for security (SEC-07)
        $user->tokens()->delete();

        // Invalidate used reset token
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        \App\Services\ErpNotificationService::notifyUser(
            $user->id,
            'Password Reset Completed',
            'Your account password has been successfully updated.',
            ['user_id' => $user->id],
            'auth'
        );

        return response()->json([
            'success' => true,
            'message' => 'Password has been reset successfully.'
        ]);
    }
}
