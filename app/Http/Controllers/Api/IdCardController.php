<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IdCardTemplate;
use App\Models\Student;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * @OA\Tag(
 *     name="ID Card Management",
 *     description="APIs for ID Card Designer, Templates, Custom Layouts & Generation"
 * )
 */
class IdCardController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/id-cards",
     *     summary="List all ID card templates with search and pagination",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="role", in="query", required=false, @OA\Schema(type="string", enum={"Student", "Staff", "Visitor"})),
     *     @OA\Parameter(name="layout", in="query", required=false, @OA\Schema(type="string", enum={"Portrait", "Landscape"})),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=10)),
     *     @OA\Response(response=200, description="List of ID card templates")
     * )
     */
    public function index(Request $request)
    {
        $query = IdCardTemplate::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        if ($request->filled('layout') && $request->layout !== 'all') {
            $query->where('layout', $request->layout);
        }

        $perPage = (int) $request->get('per_page', 10);
        $paginator = $query->orderBy('id', 'asc')->paginate($perPage);

        $items = collect($paginator->items())->map(function ($card, $index) use ($paginator) {
            $sl = ($paginator->currentPage() - 1) * $paginator->perPage() + ($index + 1);
            return [
                'id'                 => $card->id,
                'sl'                 => $sl,
                'title'              => $card->title ?: $card->name,
                'name'               => $card->name,
                'role'               => $card->role ?: 'Student',
                'applicable_user'    => $card->applicable_user ?: $card->role,
                'layout'             => $card->layout ?: 'Portrait',
                'dimensions'         => $card->dimensions,
                'page_layout_width'  => $card->page_layout_width,
                'page_layout_height' => $card->page_layout_height,
                'background_image'   => $card->background_image_url,
                'logo'               => $card->logo_url,
                'signature'          => $card->signature_url,
                'status'             => (bool) $card->status,
                'created_at'         => $card->created_at?->format('Y-m-d H:i:s'),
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
            'message' => 'ID card templates retrieved successfully'
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/id-cards/form-data",
     *     summary="Get designer presets, standard dimensions, themes, and field configs",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Form dropdown and designer data")
     * )
     */
    public function formData()
    {
        $roles = ['Student', 'Staff', 'Visitor'];
        $layouts = ['Portrait', 'Landscape'];

        $standardSizes = [
            [
                'label'       => 'CR-80 Portrait (54×85.6)',
                'layout'      => 'Portrait',
                'width'       => 54.00,
                'height'      => 85.60,
                'description' => 'Standard credit card size in portrait'
            ],
            [
                'label'       => 'CR-80 Landscape (85.6×54)',
                'layout'      => 'Landscape',
                'width'       => 85.60,
                'height'      => 54.00,
                'description' => 'Standard credit card size in landscape'
            ],
            [
                'label'       => 'Standard (57×89)',
                'layout'      => 'Portrait',
                'width'       => 57.00,
                'height'      => 89.00,
                'description' => 'Classic laminated school badge size'
            ],
        ];

        $radiusPresets = [
            ['label' => 'Square (0px)', 'tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0],
            ['label' => 'Round (50%)', 'tl' => 50, 'tr' => 50, 'br' => 50, 'bl' => 50],
            ['label' => 'Rounded (12px)', 'tl' => 12, 'tr' => 12, 'br' => 12, 'bl' => 12],
            ['label' => 'Leaf (50%/0%)', 'tl' => 50, 'tr' => 0, 'br' => 50, 'bl' => 0],
            ['label' => 'Teardrop', 'tl' => 50, 'tr' => 50, 'br' => 50, 'bl' => 0],
        ];

        $themePalettes = [
            [
                'name'            => 'Classic Navy',
                'cardholder_name' => '#12255d',
                'field_labels'    => '#2b3658',
                'field_values'    => '#1f2937',
                'school_name'     => '#ffffff',
            ],
            [
                'name'            => 'Royal Purple',
                'cardholder_name' => '#4c1d95',
                'field_labels'    => '#6d28d9',
                'field_values'    => '#1f2937',
                'school_name'     => '#ffffff',
            ],
            [
                'name'            => 'Emerald Green',
                'cardholder_name' => '#064e3b',
                'field_labels'    => '#047857',
                'field_values'    => '#1f2937',
                'school_name'     => '#ffffff',
            ],
            [
                'name'            => 'Dark Charcoal',
                'cardholder_name' => '#111827',
                'field_labels'    => '#374151',
                'field_values'    => '#1f2937',
                'school_name'     => '#ffffff',
            ],
            [
                'name'            => 'Crimson Maroon',
                'cardholder_name' => '#881337',
                'field_labels'    => '#9f1239',
                'field_values'    => '#1f2937',
                'school_name'     => '#ffffff',
            ],
        ];

        $availableFields = [
            ['key' => 'enable_admission_no', 'label' => 'Admission No', 'default' => false],
            ['key' => 'enable_name', 'label' => 'Name', 'default' => true],
            ['key' => 'enable_class', 'label' => 'Class', 'default' => false],
            ['key' => 'enable_father_name', 'label' => 'Father Name', 'default' => true],
            ['key' => 'enable_mother_name', 'label' => 'Mother Name', 'default' => false],
            ['key' => 'enable_address', 'label' => 'Address', 'default' => false],
            ['key' => 'enable_dob', 'label' => 'Date of Birth', 'default' => true],
            ['key' => 'enable_blood_group', 'label' => 'Blood group', 'default' => false],
            ['key' => 'enable_phone_number', 'label' => 'Phone number', 'default' => true],
            ['key' => 'enable_id_no', 'label' => 'ID. No', 'default' => true],
            ['key' => 'enable_qr_code', 'label' => 'QR Code / Verification', 'default' => false],
        ];

        // Sample users for interactive live designer
        $sampleStudents = Student::take(5)->get()->map(function ($s) {
            return [
                'id'           => $s->id,
                'name'         => $s->full_name ?? ($s->first_name . ' ' . $s->last_name),
                'role'         => 'Student',
                'label'        => ($s->full_name ?? $s->first_name) . ' (Student)',
                'admission_no' => $s->admission_no ?? 'ADM-101',
                'id_no'        => $s->admission_no ?? '8584559536',
                'phone'        => $s->mobile ?? '9797400794',
                'dob'          => $s->dob ? date('d-m-Y', strtotime($s->dob)) : '14-06-2009',
                'father_name'  => $s->father_name ?? 'AKHLAQ AHMED',
                'class'        => $s->class ? $s->class->name : 'Class 10',
                'photo'        => $s->photo ? url('storage/' . $s->photo) : null,
            ];
        });

        if ($sampleStudents->isEmpty()) {
            $sampleStudents = collect([
                [
                    'id'           => 1,
                    'name'         => 'AFTAB AHMED',
                    'role'         => 'Student',
                    'label'        => 'AFTAB AHMED (Student)',
                    'admission_no' => 'ADM-2026-001',
                    'id_no'        => '8584559536',
                    'phone'        => '9797400794',
                    'dob'          => '14-06-2009',
                    'father_name'  => 'AKHLAQ AHMED',
                    'class'        => 'Class 10 - Section A',
                    'photo'        => null,
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'roles'            => $roles,
                'layouts'          => $layouts,
                'standard_sizes'   => $standardSizes,
                'radius_presets'   => $radiusPresets,
                'theme_palettes'   => $themePalettes,
                'available_fields' => $availableFields,
                'sample_users'     => $sampleStudents,
            ],
            'message' => 'ID card form designer data retrieved successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/id-cards",
     *     summary="Create new ID card template with branding and draggable field positions",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"title"},
     *                 @OA\Property(property="title", type="string", example="Student ID Card"),
     *                 @OA\Property(property="role", type="string", example="Student"),
     *                 @OA\Property(property="layout", type="string", example="Portrait"),
     *                 @OA\Property(property="page_layout_width", type="number", example=57),
     *                 @OA\Property(property="page_layout_height", type="number", example=89),
     *                 @OA\Property(property="background_image", type="string", format="binary"),
     *                 @OA\Property(property="logo", type="string", format="binary"),
     *                 @OA\Property(property="signature", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="ID card template created successfully")
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'                      => 'required|string|max:255',
            'role'                       => 'nullable|string|in:Student,Staff,Visitor',
            'applicable_user'            => 'nullable|string|max:50',
            'layout'                     => 'nullable|string|in:Portrait,Landscape',
            'page_layout_width'          => 'nullable|numeric|min:1',
            'page_layout_height'         => 'nullable|numeric|min:1',
            'photo_width'                => 'nullable|numeric|min:1',
            'photo_height'               => 'nullable|numeric|min:1',
            'photo_x_offset'             => 'nullable|integer',
            'photo_y_offset'             => 'nullable|integer',
            'photo_item_color'           => 'nullable|string|max:30',
            'photo_radius_mode'          => 'nullable|string|max:50',
            'photo_radius_top_left'      => 'nullable|integer',
            'photo_radius_top_right'     => 'nullable|integer',
            'photo_radius_bottom_right'  => 'nullable|integer',
            'photo_radius_bottom_left'   => 'nullable|integer',
            'photo_radius_linked'        => 'nullable|boolean',
            'theme_palette'              => 'nullable|string|max:50',
            'color_cardholder_name'      => 'nullable|string|max:30',
            'color_field_labels'         => 'nullable|string|max:30',
            'color_field_values'         => 'nullable|string|max:30',
            'color_school_name'          => 'nullable|string|max:30',
            'spacing_top'                => 'nullable|numeric',
            'spacing_bottom'             => 'nullable|numeric',
            'spacing_left'               => 'nullable|numeric',
            'spacing_right'              => 'nullable|numeric',
            'enable_admission_no'        => 'nullable|boolean',
            'enable_name'                => 'nullable|boolean',
            'enable_class'               => 'nullable|boolean',
            'enable_father_name'         => 'nullable|boolean',
            'enable_mother_name'         => 'nullable|boolean',
            'enable_address'             => 'nullable|boolean',
            'enable_dob'                 => 'nullable|boolean',
            'enable_blood_group'         => 'nullable|boolean',
            'enable_phone_number'        => 'nullable|boolean',
            'enable_id_no'               => 'nullable|boolean',
            'enable_qr_code'             => 'nullable|boolean',
            'slot_punch'                 => 'nullable|boolean',
            'background_image'           => 'nullable|file|image|max:5120',
            'logo'                       => 'nullable|file|image|max:5120',
            'signature'                  => 'nullable|file|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        $data = $request->except(['background_image', 'logo', 'signature']);
        $data['name'] = $request->title;
        $data['applicable_user'] = $request->applicable_user ?: ($request->role ?: 'Student');

        // Handle File Uploads
        if ($request->hasFile('background_image')) {
            $data['background_image'] = $request->file('background_image')->store('id_cards/backgrounds', 'public');
        }
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('id_cards/logos', 'public');
        }
        if ($request->hasFile('signature')) {
            $data['signature'] = $request->file('signature')->store('id_cards/signatures', 'public');
        }

        // Parse JSON if passed as string (from multipart form data)
        if ($request->filled('field_positions') && is_string($request->field_positions)) {
            $data['field_positions'] = json_decode($request->field_positions, true);
        }
        if ($request->filled('back_side_content') && is_string($request->back_side_content)) {
            $data['back_side_content'] = json_decode($request->back_side_content, true);
        }

        $template = IdCardTemplate::create($data);

        return response()->json([
            'success' => true,
            'data'    => $template,
            'message' => 'ID card template created successfully'
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/id-cards/{id}",
     *     summary="Get details of a single ID card template",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="ID card template details")
     * )
     */
    public function show($id)
    {
        $template = IdCardTemplate::find($id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'ID card template not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $template,
            'message' => 'ID card template retrieved successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/id-cards/{id}",
     *     summary="Update ID card template (POST supports multipart uploads)",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="ID card template updated successfully")
     * )
     */
    public function update(Request $request, $id)
    {
        $template = IdCardTemplate::find($id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'ID card template not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title'                      => 'sometimes|required|string|max:255',
            'role'                       => 'nullable|string|in:Student,Staff,Visitor',
            'layout'                     => 'nullable|string|in:Portrait,Landscape',
            'page_layout_width'          => 'nullable|numeric|min:1',
            'page_layout_height'         => 'nullable|numeric|min:1',
            'photo_width'                => 'nullable|numeric|min:1',
            'photo_height'               => 'nullable|numeric|min:1',
            'photo_x_offset'             => 'nullable|integer',
            'photo_y_offset'             => 'nullable|integer',
            'photo_radius_top_left'      => 'nullable|integer',
            'photo_radius_top_right'     => 'nullable|integer',
            'photo_radius_bottom_right'  => 'nullable|integer',
            'photo_radius_bottom_left'   => 'nullable|integer',
            'photo_radius_linked'        => 'nullable|boolean',
            'theme_palette'              => 'nullable|string|max:50',
            'spacing_top'                => 'nullable|numeric',
            'spacing_bottom'             => 'nullable|numeric',
            'spacing_left'               => 'nullable|numeric',
            'spacing_right'              => 'nullable|numeric',
            'background_image'           => 'nullable|file|image|max:5120',
            'logo'                       => 'nullable|file|image|max:5120',
            'signature'                  => 'nullable|file|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        $data = $request->except(['background_image', 'logo', 'signature']);

        if ($request->filled('title')) {
            $data['name'] = $request->title;
        }

        // File uploads
        if ($request->hasFile('background_image')) {
            if ($template->background_image) {
                Storage::disk('public')->delete($template->background_image);
            }
            $data['background_image'] = $request->file('background_image')->store('id_cards/backgrounds', 'public');
        }
        if ($request->hasFile('logo')) {
            if ($template->logo) {
                Storage::disk('public')->delete($template->logo);
            }
            $data['logo'] = $request->file('logo')->store('id_cards/logos', 'public');
        }
        if ($request->hasFile('signature')) {
            if ($template->signature) {
                Storage::disk('public')->delete($template->signature);
            }
            $data['signature'] = $request->file('signature')->store('id_cards/signatures', 'public');
        }

        // Parse JSON if passed as string
        if ($request->filled('field_positions') && is_string($request->field_positions)) {
            $data['field_positions'] = json_decode($request->field_positions, true);
        }
        if ($request->filled('back_side_content') && is_string($request->back_side_content)) {
            $data['back_side_content'] = json_decode($request->back_side_content, true);
        }

        $template->update($data);

        return response()->json([
            'success' => true,
            'data'    => $template->fresh(),
            'message' => 'ID card template updated successfully'
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/id-cards/{id}",
     *     summary="Delete ID card template",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="ID card template deleted successfully")
     * )
     */
    public function destroy($id)
    {
        $template = IdCardTemplate::find($id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'ID card template not found'
            ], 404);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'ID card template deleted successfully'
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/id-cards/{id}/preview",
     *     summary="Preview ID card template rendered with dynamic student/staff data",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="role", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Preview payload")
     * )
     */
    public function preview(Request $request, $id)
    {
        $template = IdCardTemplate::find($id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'ID card template not found'
            ], 404);
        }

        $role = $request->get('role', $template->role ?: 'Student');
        $userData = [
            'name'         => 'AFTAB AHMED',
            'role'         => $role,
            'parentage'    => 'AKHLAQ AHMED',
            'phone_number' => '9797400794',
            'id_no'        => '8584559536',
            'dob'          => '14-06-2009',
            'class'        => 'Class 10 - Section A',
            'blood_group'  => 'O+',
            'address'      => 'School Campus Lane, New Delhi',
            'photo'        => null,
            'school_name'  => 'RAZA UL ULOOM ISLAMIA HIGHER SECONDARY SCHOOL',
            'school_addr'  => 'Main Panchpat Road, Kangan Pin: 191201 Phone: 7006437293',
        ];

        // If specific student ID passed
        if ($role === 'Student' && $request->filled('user_id')) {
            $student = Student::find($request->user_id);
            if ($student) {
                $userData['name'] = $student->full_name ?? ($student->first_name . ' ' . $student->last_name);
                $userData['parentage'] = $student->father_name ?: $userData['parentage'];
                $userData['phone_number'] = $student->mobile ?: $userData['phone_number'];
                $userData['id_no'] = $student->admission_no ?: $userData['id_no'];
                $userData['dob'] = $student->dob ? date('d-m-Y', strtotime($student->dob)) : $userData['dob'];
                $userData['class'] = $student->class ? $student->class->name : $userData['class'];
                $userData['photo'] = $student->photo ? url('storage/' . $student->photo) : null;
            }
        } elseif ($role === 'Staff' && $request->filled('user_id')) {
            $staff = Staff::find($request->user_id);
            if ($staff) {
                $userData['name'] = $staff->full_name;
                $userData['phone_number'] = $staff->phone ?: $userData['phone_number'];
                $userData['id_no'] = $staff->staff_code ?: $userData['id_no'];
                $userData['photo'] = $staff->photo ? url('storage/' . $staff->photo) : null;
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'template' => $template,
                'user'     => $userData,
            ],
            'message' => 'ID card preview data generated successfully'
        ]);
    }
}
