<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Staff;
use App\Models\Student;
use App\Services\StudentPhotoService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File as FileSystem;
use Illuminate\Support\Facades\Validator;

class FileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *      path="/api/files",
     *      operationId="getFilesList",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Get list of Files",
     *      description="Returns list of Files",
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
     *                  @OA\Property(property="file_name", type="string"),
     *                  @OA\Property(property="file_path", type="string"),
     *                  @OA\Property(property="module", type="string"),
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
        $data = File::latest()->get();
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
     *      path="/api/files",
     *      operationId="storeFile",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Store new file",
     *      description="Returns saved file data",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"file_name","file_path","uploaded_by"},
     *              @OA\Property(property="file_name", type="string", example="file_name"),
     *              @OA\Property(property="file_path", type="string", example="file_path"),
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
     *                  @OA\Property(property="file_name", type="string"),
     *                  @OA\Property(property="file_path", type="string"),
     *                  @OA\Property(property="module", type="string"),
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
            'file_name' => 'required',
            'file_path' => 'required',
            'uploaded_by' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $item = File::create($request->all());
        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/images/bulk-upload",
     *      operationId="bulkUploadImages",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Bulk upload images (with optional student/staff auto-matching by filename)",
     *      description="Accepts multipart images[] (up to 50 images) or base64 data URIs. Optionally set match_by (none|admission_no|student_code|staff_code) to auto-link photos like ADM001.jpg to matching records.",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  required={"images"},
     *                  @OA\Property(
     *                      property="images[]",
     *                      type="array",
     *                      @OA\Items(type="string", format="binary")
     *                  ),
     *                  @OA\Property(property="module", type="string", example="students", description="Target folder under uploads/ (e.g. students, staff, gallery, general)"),
     *                  @OA\Property(property="match_by", type="string", enum={"none","admission_no","student_code","staff_code"}, example="none", description="Optional filename match to auto-update Student/Staff photo")
     *              )
     *          )
     *      ),
     *      @OA\Response(response=201, description="Images uploaded successfully"),
     *      @OA\Response(response=422, description="Validation error")
     * )
     */
    public function bulkUploadImages(Request $request)
    {
        $rawImages = $request->file('images') ?? $request->input('images');
        if (!is_array($rawImages) || empty($rawImages)) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide one or more images in images[].',
            ], 422);
        }

        if (count($rawImages) > 50) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum 50 images allowed per bulk upload.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'module'   => 'nullable|string|max:60',
            'match_by' => 'nullable|string|in:none,admission_no,student_code,staff_code',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $module = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('module', 'bulk_images')) ?: 'bulk_images';
        $targetDir = 'uploads/' . $module;
        $fullDir = public_path($targetDir);
        FileSystem::ensureDirectoryExists($fullDir);

        $matchBy = $request->input('match_by', 'none');
        $uploadedBy = $request->user()?->id ?? 1;
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        $uploaded = [];
        $errors = [];
        $matchedCount = 0;

        foreach ($rawImages as $idx => $item) {
            try {
                $originalName = null;
                $relativePath = null;

                if ($item instanceof UploadedFile) {
                    if (!$item->isValid()) {
                        $errors[] = ['index' => $idx, 'error' => 'Invalid uploaded file'];
                        continue;
                    }
                    $ext = strtolower($item->getClientOriginalExtension());
                    if (!in_array($ext, $allowedExt, true)) {
                        $errors[] = ['index' => $idx, 'file' => $item->getClientOriginalName(), 'error' => 'Unsupported image format'];
                        continue;
                    }
                    $originalName = $item->getClientOriginalName();
                    $safeName = time() . '_' . uniqid() . '.' . $ext;
                    $item->move($fullDir, $safeName);
                    $relativePath = '/' . $targetDir . '/' . $safeName;
                } elseif (is_string($item) && str_starts_with($item, 'data:image/')) {
                    $saved = StudentPhotoService::upload(['img' => $item], 'img', $targetDir, 'bulk');
                    if (!$saved) {
                        $errors[] = ['index' => $idx, 'error' => 'Invalid base64 image'];
                        continue;
                    }
                    $relativePath = '/' . ltrim($saved, '/');
                    $originalName = basename($relativePath);
                } else {
                    $errors[] = ['index' => $idx, 'error' => 'Item must be an image file or base64 data URI'];
                    continue;
                }

                $fileRecord = File::create([
                    'file_name'   => $originalName,
                    'file_path'   => $relativePath,
                    'module'      => $module,
                    'uploaded_by' => $uploadedBy,
                ]);

                $matchedRecord = null;
                if ($matchBy !== 'none' && $originalName) {
                    $stem = pathinfo($originalName, PATHINFO_FILENAME);
                    if ($matchBy === 'admission_no') {
                        $student = Student::where('admission_no', $stem)->first();
                        if ($student) {
                            $student->update(['photo' => $relativePath]);
                            $matchedRecord = ['type' => 'student', 'id' => $student->id, 'admission_no' => $stem];
                            $matchedCount++;
                        }
                    } elseif ($matchBy === 'student_code') {
                        $student = Student::where('student_code', $stem)->first();
                        if ($student) {
                            $student->update(['photo' => $relativePath]);
                            $matchedRecord = ['type' => 'student', 'id' => $student->id, 'student_code' => $stem];
                            $matchedCount++;
                        }
                    } elseif ($matchBy === 'staff_code') {
                        $staff = Staff::where('staff_code', $stem)->first();
                        if ($staff) {
                            $staff->update(['photo' => $relativePath]);
                            $matchedRecord = ['type' => 'staff', 'id' => $staff->id, 'staff_code' => $stem];
                            $matchedCount++;
                        }
                    }
                }

                $uploaded[] = [
                    'id'             => $fileRecord->id,
                    'original_name'  => $originalName,
                    'file_path'      => $relativePath,
                    'url'            => url($relativePath),
                    'matched_record' => $matchedRecord,
                ];
            } catch (\Throwable $e) {
                $errors[] = ['index' => $idx, 'error' => $e->getMessage()];
            }
        }

        return response()->json([
            'success'        => true,
            'uploaded_count' => count($uploaded),
            'matched_count'  => $matchedCount,
            'failed_count'   => count($errors),
            'data'           => $uploaded,
            'errors'         => $errors,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    /**
     * @OA\Get(
     *      path="/api/files/{id}",
     *      operationId="getFileById",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Get file information",
     *      description="Returns file data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="File id",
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
     *                  @OA\Property(property="file_name", type="string"),
     *                  @OA\Property(property="file_path", type="string"),
     *                  @OA\Property(property="module", type="string"),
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
        $item = File::findOrFail($id);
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
     *      path="/api/files/{id}",
     *      operationId="updateFile",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Update existing file",
     *      description="Returns updated file data",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="File id",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="integer"
     *          )
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"file_name","file_path","uploaded_by"},
     *              @OA\Property(property="file_name", type="string", example="file_name"),
     *              @OA\Property(property="file_path", type="string", example="file_path"),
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
     *                  @OA\Property(property="file_name", type="string"),
     *                  @OA\Property(property="file_path", type="string"),
     *                  @OA\Property(property="module", type="string"),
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
        $item = File::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'file_name' => 'required',
            'file_path' => 'required',
            'uploaded_by' => 'required'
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
     *      path="/api/files/{id}",
     *      operationId="deleteFile",
     *      tags={"8. Communication & Utils - File"},
     *      summary="Delete existing file",
     *      description="Deletes a record and returns no content",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(
     *          name="id",
     *          description="File id",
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
        $item = File::findOrFail($id);
        $item->delete();
        return response()->json([
            'success' => true,
            'message' => 'Deleted'
        ]);
    }
}
