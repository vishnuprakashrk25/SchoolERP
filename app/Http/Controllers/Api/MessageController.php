<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use App\Services\ErpNotificationService;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *      path="/api/messages",
     *      operationId="getMessagesList",
     *      tags={"8. Communication & Utils - Message"},
     *      summary="Get list of Messages",
     *      description="Returns list of Messages",
     *      security={{"sanctum":{}}},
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
     *                  @OA\Property(property="sender_id", type="string"),
     *                  @OA\Property(property="receiver_id", type="string"),
     *                  @OA\Property(property="message", type="string"),
     *                  @OA\Property(property="is_read", type="boolean"),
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
        public function index()
    {
        $data = Message::latest()->get();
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
     *      path="/api/messages",
     *      operationId="storeMessage",
     *      tags={"8. Communication & Utils - Message"},
     *      summary="Store new message",
     *      description="Returns saved message data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"message"},
     *              @OA\Property(property="sender_id", type="integer", example=1, description="Defaults to authenticated user if omitted"),
     *              @OA\Property(property="receiver_id", type="integer", nullable=true, example=2, description="Single recipient user ID"),
     *              @OA\Property(property="receiver_ids", type="array", @OA\Items(type="integer"), example={2, 3}, description="Multiple recipient user IDs"),
     *              @OA\Property(property="roles", type="array", @OA\Items(type="string"), example={"teacher", "parent"}, description="Send to all users with these roles (or 'all')"),
     *              @OA\Property(property="role", type="string", nullable=true, example="parent", description="Single role alias"),
     *              @OA\Property(property="class_id", type="integer", nullable=true, description="Optional class filter for student/parent role messaging"),
     *              @OA\Property(property="section_id", type="integer", nullable=true, description="Optional section filter for student/parent role messaging"),
     *              @OA\Property(property="message", type="string", example="School will remain closed tomorrow.")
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
     *                  @OA\Property(property="sender_id", type="string"),
     *                  @OA\Property(property="receiver_id", type="string"),
     *                  @OA\Property(property="message", type="string"),
     *                  @OA\Property(property="is_read", type="boolean"),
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
            'sender_id'      => 'nullable|integer',
            'receiver_id'    => 'nullable|integer',
            'receiver_ids'   => 'nullable|array',
            'receiver_ids.*' => 'integer',
            'roles'          => 'nullable',
            'role'           => 'nullable|string',
            'class_id'       => 'nullable|integer',
            'section_id'     => 'nullable|integer',
            'message'        => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $senderId = (int) ($request->input('sender_id') ?: auth()->id());
        if (empty($senderId)) {
            return response()->json([
                'success' => false,
                'message' => 'sender_id is required when unauthenticated.'
            ], 422);
        }

        $messageText = $request->input('message');
        $receiverIds = [];

        if ($request->filled('receiver_id')) {
            $receiverIds[] = (int) $request->input('receiver_id');
        }
        if ($request->filled('receiver_ids') && is_array($request->input('receiver_ids'))) {
            $receiverIds = array_merge($receiverIds, array_map('intval', $request->input('receiver_ids')));
        }

        $roles = $request->input('roles', $request->filled('role') ? [$request->input('role')] : []);
        if (is_string($roles)) {
            $roles = array_filter(array_map('trim', explode(',', $roles)));
        }

        if (!empty($roles) && is_array($roles)) {
            $normalizedRoles = array_map('strtolower', $roles);
            if (in_array('all', $normalizedRoles, true)) {
                $roleUserIds = User::where('is_active', true)->orWhereNull('is_active')->pluck('id')->all();
            } elseif ($request->filled('class_id')) {
                $classId = (int) $request->input('class_id');
                $sectionId = $request->input('section_id');
                $roleUserIds = [];
                $students = \App\Models\Student::where('class_id', $classId)
                    ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                    ->get(['id', 'user_id']);
                $studentIds = $students->pluck('id')->all();
                if (in_array('student', $normalizedRoles, true)) {
                    $roleUserIds = array_merge($roleUserIds, $students->pluck('user_id')->filter()->all());
                }
                if (in_array('parent', $normalizedRoles, true) && !empty($studentIds)) {
                    $roleUserIds = array_merge($roleUserIds, ErpNotificationService::resolveParentUserIdsForStudents($studentIds));
                }
                if (in_array('teacher', $normalizedRoles, true)) {
                    $roleUserIds = array_merge($roleUserIds, ErpNotificationService::resolveClassTeacherUserIds($classId, $sectionId));
                }
                $otherRoles = array_diff($normalizedRoles, ['student', 'parent', 'teacher']);
                if (!empty($otherRoles)) {
                    $roleUserIds = array_merge($roleUserIds, PushNotificationService::resolveUserIdsForRoles(array_values($otherRoles)));
                }
            } else {
                $roleUserIds = PushNotificationService::resolveUserIdsForRoles($roles);
            }
            $receiverIds = array_merge($receiverIds, $roleUserIds);
        }

        $receiverIds = array_values(array_unique(array_filter(array_map('intval', $receiverIds), fn ($id) => $id > 0)));
        if (count($receiverIds) > 1 || !empty($roles)) {
            $receiverIds = array_values(array_filter($receiverIds, fn ($id) => $id !== $senderId));
        }

        if (empty($receiverIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No recipients found for the specified receiver_id, receiver_ids, or roles.'
            ], 422);
        }

        // Single direct message (preserve original response shape)
        if (count($receiverIds) === 1 && empty($roles) && !$request->filled('receiver_ids')) {
            $item = Message::create([
                'sender_id'   => $senderId,
                'receiver_id' => $receiverIds[0],
                'message'     => $messageText,
                'is_read'     => false,
            ]);

            ErpNotificationService::notifyUser(
                $item->receiver_id,
                'New Direct Message',
                Str::limit(strip_tags((string) $item->message), 100),
                ['message_id' => $item->id, 'sender_id' => $item->sender_id],
                'direct_message'
            );

            return response()->json([
                'success' => true,
                'data'    => $item
            ], 201);
        }

        // Batch insert for multi-user or role-based messaging
        $now = now();
        $rows = [];
        foreach ($receiverIds as $rid) {
            $rows[] = [
                'sender_id'   => $senderId,
                'receiver_id' => $rid,
                'message'     => $messageText,
                'is_read'     => false,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            Message::insert($chunk);
        }

        ErpNotificationService::notifyUsers(
            $receiverIds,
            'New Message',
            Str::limit(strip_tags((string) $messageText), 100),
            ['sender_id' => $senderId, 'roles' => $roles],
            'direct_message'
        );

        return response()->json([
            'success'          => true,
            'message'          => 'Message sent to ' . count($receiverIds) . ' recipient(s).',
            'recipients_count' => count($receiverIds),
            'receiver_ids'     => $receiverIds,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *      path="/api/messages/{id}",
     *      operationId="getMessageById",
     *      tags={"8. Communication & Utils - Message"},
     *      summary="Get message information",
     *      description="Returns message data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Message id",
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
     *                  @OA\Property(property="sender_id", type="string"),
     *                  @OA\Property(property="receiver_id", type="string"),
     *                  @OA\Property(property="message", type="string"),
     *                  @OA\Property(property="is_read", type="boolean"),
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
        $item = Message::findOrFail($id);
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
     *      path="/api/messages/{id}",
     *      operationId="updateMessage",
     *      tags={"8. Communication & Utils - Message"},
     *      summary="Update existing message",
     *      description="Returns updated message data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Message id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"message"},
     *              @OA\Property(property="sender_id", type="integer", example=1, description="Defaults to authenticated user if omitted"),
     *              @OA\Property(property="receiver_id", type="integer", nullable=true, example=2, description="Single recipient user ID"),
     *              @OA\Property(property="receiver_ids", type="array", @OA\Items(type="integer"), example={2, 3}, description="Multiple recipient user IDs"),
     *              @OA\Property(property="roles", type="array", @OA\Items(type="string"), example={"teacher", "parent"}, description="Send to all users with these roles (or 'all')"),
     *              @OA\Property(property="role", type="string", nullable=true, example="parent", description="Single role alias"),
     *              @OA\Property(property="class_id", type="integer", nullable=true, description="Optional class filter for student/parent role messaging"),
     *              @OA\Property(property="section_id", type="integer", nullable=true, description="Optional section filter for student/parent role messaging"),
     *              @OA\Property(property="message", type="string", example="School will remain closed tomorrow.")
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
     *                  @OA\Property(property="sender_id", type="string"),
     *                  @OA\Property(property="receiver_id", type="string"),
     *                  @OA\Property(property="message", type="string"),
     *                  @OA\Property(property="is_read", type="boolean"),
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
        $item = Message::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'sender_id' => 'required',
            'receiver_id' => 'required',
            'message' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $item->update($request->all());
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
     *      path="/api/messages/{id}",
     *      operationId="deleteMessage",
     *      tags={"8. Communication & Utils - Message"},
     *      summary="Delete existing message",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Message id",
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
        $item = Message::findOrFail($id);
        $item->delete();
        return response()->json([
            'success' => true,
            'message' => 'Deleted'
        ]);
    }
}
