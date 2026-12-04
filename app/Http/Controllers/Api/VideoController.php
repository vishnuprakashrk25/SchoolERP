<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator;
use Illuminate\Http\Request;
use App\Models\Video;

class VideoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *      path="/api/videos",
     *      operationId="getVideosList",
     *      tags={"7. E-Learning & Content - Video"},
     *      summary="Get list of Videos",
     *      description="Returns list of Videos",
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
     *                  @OA\Property(property="title", type="string"),
     *                  @OA\Property(property="youtube_link", type="string"),
     *                  @OA\Property(property="description", type="string"),
     *                  @OA\Property(property="uploaded_by", type="string"),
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
        $data = Video::latest()->get();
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
     *      path="/api/videos",
     *      operationId="storeVideo",
     *      tags={"7. E-Learning & Content - Video"},
     *      summary="Store new video",
     *      description="Returns saved video data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"title","youtube_link","uploaded_by"},
     *              @OA\Property(property="title", type="string", example="title"),
     *              @OA\Property(property="youtube_link", type="string", example="youtube_link"),
     *              @OA\Property(property="uploaded_by", type="string", example="uploaded_by")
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
     *                  @OA\Property(property="title", type="string"),
     *                  @OA\Property(property="youtube_link", type="string"),
     *                  @OA\Property(property="description", type="string"),
     *                  @OA\Property(property="uploaded_by", type="string"),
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
            'title' => 'required',
            'youtube_link' => 'required',
            'uploaded_by' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $item = Video::create($request->all());
        if (!empty($item->class_id)) {
            \App\Services\ErpNotificationService::notifyClassSection(
                $item->class_id,
                $item->section_id,
                'New Learning Video',
                "New video '{$item->title}' uploaded.",
                ['type' => 'video', 'id' => $item->id],
                'academic'
            );
        } else {
            \App\Services\ErpNotificationService::notifyRoles(
                ['Student', 'Parent'],
                'New Learning Video',
                "New video '{$item->title}' uploaded.",
                ['type' => 'video', 'id' => $item->id],
                'academic'
            );
        }
        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *      path="/api/videos/{id}",
     *      operationId="getVideoById",
     *      tags={"7. E-Learning & Content - Video"},
     *      summary="Get video information",
     *      description="Returns video data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Video id",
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
     *                  @OA\Property(property="title", type="string"),
     *                  @OA\Property(property="youtube_link", type="string"),
     *                  @OA\Property(property="description", type="string"),
     *                  @OA\Property(property="uploaded_by", type="string"),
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
        $item = Video::findOrFail($id);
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
     *      path="/api/videos/{id}",
     *      operationId="updateVideo",
     *      tags={"7. E-Learning & Content - Video"},
     *      summary="Update existing video",
     *      description="Returns updated video data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Video id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"title","youtube_link","uploaded_by"},
     *              @OA\Property(property="title", type="string", example="title"),
     *              @OA\Property(property="youtube_link", type="string", example="youtube_link"),
     *              @OA\Property(property="uploaded_by", type="string", example="uploaded_by")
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
     *                  @OA\Property(property="title", type="string"),
     *                  @OA\Property(property="youtube_link", type="string"),
     *                  @OA\Property(property="description", type="string"),
     *                  @OA\Property(property="uploaded_by", type="string"),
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
        $item = Video::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'youtube_link' => 'required',
            'uploaded_by' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $item->update($request->all());
        if (!empty($item->class_id)) {
            \App\Services\ErpNotificationService::notifyClassSection(
                $item->class_id,
                $item->section_id,
                'Learning Video Updated',
                "Video '{$item->title}' updated.",
                ['type' => 'video', 'id' => $item->id],
                'academic'
            );
        } else {
            \App\Services\ErpNotificationService::notifyRoles(
                ['Student', 'Parent'],
                'Learning Video Updated',
                "Video '{$item->title}' updated.",
                ['type' => 'video', 'id' => $item->id],
                'academic'
            );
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
     *      path="/api/videos/{id}",
     *      operationId="deleteVideo",
     *      tags={"7. E-Learning & Content - Video"},
     *      summary="Delete existing video",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="Video id",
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
        $item = Video::findOrFail($id);
        $item->delete();
        return response()->json([
            'success' => true,
            'message' => 'Deleted'
        ]);
    }
}
