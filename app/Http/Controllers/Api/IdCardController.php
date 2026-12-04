<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IdCardTemplate;
use App\Models\GeneralSetting;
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
     * Save either an UploadedFile or a base64 data URI string to public storage.
     */
    private function storeImageAsset(Request $request, string $fileKey, ?string $base64OrUrl, string $folder, ?string $oldPath = null): ?string
    {
        if ($request->hasFile($fileKey)) {
            if ($oldPath && !filter_var($oldPath, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($oldPath);
            }
            return $request->file($fileKey)->store($folder, 'public');
        }

        if ($base64OrUrl && preg_match('/^data:image\/(\w+);base64,/', $base64OrUrl, $matches)) {
            $ext = strtolower($matches[1]);
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $raw = substr($base64OrUrl, strpos($base64OrUrl, ',') + 1);
            $decoded = base64_decode($raw, true);
            if ($decoded !== false) {
                if ($oldPath && !filter_var($oldPath, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($oldPath);
                }
                $filename = $folder . '/' . uniqid('idcard_', true) . '.' . $ext;
                Storage::disk('public')->put($filename, $decoded);
                return $filename;
            }
        }

        return $oldPath;
    }

    /**
     * Map both flat snake_case payload AND nested React IDCardConfig payload into DB columns.
     */
    private function mapDesignerPayload(Request $request, ?IdCardTemplate $existing = null): array
    {
        $data = [];

        if ($request->filled('title')) {
            $data['title'] = $request->input('title');
            $data['name']  = $request->input('title');
        }

        // Applicable User / Role
        $role = $request->input('applicableUser', $request->input('applicable_user', $request->input('role')));
        if ($role !== null) {
            $data['role']            = $role;
            $data['applicable_user'] = $role;
        }

        // Layout orientation
        if ($request->filled('layout')) {
            $data['layout'] = ucfirst(strtolower($request->input('layout')));
        }

        // Page dimensions (MM)
        if ($request->has('pageWidth') || $request->has('page_layout_width')) {
            $data['page_layout_width'] = $request->input('pageWidth', $request->input('page_layout_width'));
        }
        if ($request->has('pageHeight') || $request->has('page_layout_height')) {
            $data['page_layout_height'] = $request->input('pageHeight', $request->input('page_layout_height'));
        }

        // Photo dimensions & style
        if ($request->has('userPhotoWidth') || $request->has('photo_width')) {
            $data['photo_width'] = $request->input('userPhotoWidth', $request->input('photo_width'));
        }
        if ($request->has('userPhotoHeight') || $request->has('photo_height')) {
            $data['photo_height'] = $request->input('userPhotoHeight', $request->input('photo_height'));
        }
        if ($request->has('photoStyle') || $request->has('photo_radius_mode')) {
            $data['photo_radius_mode'] = $request->input('photoStyle', $request->input('photo_radius_mode'));
        }
        if ($request->has('photo_x_offset')) {
            $data['photo_x_offset'] = $request->input('photo_x_offset');
        }
        if ($request->has('photo_y_offset')) {
            $data['photo_y_offset'] = $request->input('photo_y_offset');
        }
        if ($request->has('photo_item_color')) {
            $data['photo_item_color'] = $request->input('photo_item_color');
        }

        // Photo Radius (nested `photoRadius` or flat)
        $photoRadius = $request->input('photoRadius');
        if (is_string($photoRadius)) {
            $photoRadius = json_decode($photoRadius, true);
        }
        if (is_array($photoRadius)) {
            if (isset($photoRadius['topLeft']))     $data['photo_radius_top_left']     = (int) $photoRadius['topLeft'];
            if (isset($photoRadius['topRight']))    $data['photo_radius_top_right']    = (int) $photoRadius['topRight'];
            if (isset($photoRadius['bottomRight'])) $data['photo_radius_bottom_right'] = (int) $photoRadius['bottomRight'];
            if (isset($photoRadius['bottomLeft']))  $data['photo_radius_bottom_left']  = (int) $photoRadius['bottomLeft'];
            if (isset($photoRadius['isLinked']))    $data['photo_radius_linked']       = (bool) $photoRadius['isLinked'];
        }
        foreach ([
            'photo_radius_top_left',
            'photo_radius_top_right',
            'photo_radius_bottom_right',
            'photo_radius_bottom_left',
            'photo_radius_linked',
        ] as $key) {
            if ($request->has($key)) {
                $data[$key] = $request->input($key);
            }
        }

        // Text Colors (nested `textColors` or flat)
        if ($request->has('theme_palette')) {
            $data['theme_palette'] = $request->input('theme_palette');
        }
        $textColors = $request->input('textColors');
        if (is_string($textColors)) {
            $textColors = json_decode($textColors, true);
        }
        if (is_array($textColors)) {
            if (isset($textColors['primaryText']))     $data['color_cardholder_name'] = $textColors['primaryText'];
            if (isset($textColors['labelColor']))      $data['color_field_labels']    = $textColors['labelColor'];
            if (isset($textColors['valueColor']))      $data['color_field_values']    = $textColors['valueColor'];
            if (isset($textColors['headerTextColor'])) $data['color_school_name']     = $textColors['headerTextColor'];
        }
        foreach ([
            'color_cardholder_name',
            'color_field_labels',
            'color_field_values',
            'color_school_name',
        ] as $key) {
            if ($request->has($key)) {
                $data[$key] = $request->input($key);
            }
        }

        // Layout Spacing (nested `spacing` or flat)
        $spacing = $request->input('spacing');
        if (is_string($spacing)) {
            $spacing = json_decode($spacing, true);
        }
        if (is_array($spacing)) {
            if (isset($spacing['top']))    $data['spacing_top']    = (float) $spacing['top'];
            if (isset($spacing['bottom'])) $data['spacing_bottom'] = (float) $spacing['bottom'];
            if (isset($spacing['left']))   $data['spacing_left']   = (float) $spacing['left'];
            if (isset($spacing['right']))  $data['spacing_right']  = (float) $spacing['right'];
        }
        foreach (['spacing_top', 'spacing_bottom', 'spacing_left', 'spacing_right'] as $key) {
            if ($request->has($key)) {
                $data[$key] = $request->input($key);
            }
        }

        // Draggable Element Positions & Per-Element Colors
        $elementPositions = $request->input('elementPositions', $request->input('field_positions'));
        if ($elementPositions !== null) {
            $data['field_positions'] = is_string($elementPositions) ? json_decode($elementPositions, true) : $elementPositions;
        }
        $elementColors = $request->input('elementColors', $request->input('element_colors'));
        if ($elementColors !== null) {
            $data['element_colors'] = is_string($elementColors) ? json_decode($elementColors, true) : $elementColors;
        }
        if ($request->has('back_side_content')) {
            $back = $request->input('back_side_content');
            $data['back_side_content'] = is_string($back) ? json_decode($back, true) : $back;
        }

        // Field Toggles (nested `fields` or flat `enable_*`)
        $fields = $request->input('fields');
        if (is_string($fields)) {
            $fields = json_decode($fields, true);
        }
        $fieldMap = [
            'signature'   => 'enable_signature',
            'admissionNo' => 'enable_admission_no',
            'name'        => 'enable_name',
            'class'       => 'enable_class',
            'fatherName'  => 'enable_father_name',
            'motherName'  => 'enable_mother_name',
            'address'     => 'enable_address',
            'dob'         => 'enable_dob',
            'bloodGroup'  => 'enable_blood_group',
            'phone'       => 'enable_phone_number',
            'idNo'        => 'enable_id_no',
            'qrCode'      => 'enable_qr_code',
        ];
        if (is_array($fields)) {
            foreach ($fieldMap as $camel => $column) {
                if (array_key_exists($camel, $fields)) {
                    $data[$column] = (bool) $fields[$camel];
                }
            }
        }
        foreach ($fieldMap as $column) {
            if ($request->has($column)) {
                $data[$column] = $request->boolean($column);
            }
        }

        if ($request->has('slot_punch')) {
            $data['slot_punch'] = $request->boolean('slot_punch');
        }
        if ($request->has('status')) {
            $data['status'] = $request->boolean('status');
        }

        // Image Assets (File upload, Base64 data URI, or explicit null to clear)
        if ($request->hasFile('background_image') || $request->hasFile('bgImage')) {
            $fileKey = $request->hasFile('background_image') ? 'background_image' : 'bgImage';
            $data['background_image'] = $this->storeImageAsset($request, $fileKey, null, 'id_cards/backgrounds', $existing?->background_image);
        } elseif ($request->exists('bgImage') || $request->exists('background_image')) {
            $rawBg = $request->input('bgImage', $request->input('background_image'));
            if ($rawBg === null || $rawBg === '') {
                if ($existing?->background_image && !filter_var($existing->background_image, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($existing->background_image);
                }
                $data['background_image'] = null;
            } else {
                $data['background_image'] = $this->storeImageAsset($request, 'background_image', $rawBg, 'id_cards/backgrounds', $existing?->background_image);
            }
        }

        if ($request->hasFile('signature')) {
            $data['signature'] = $this->storeImageAsset($request, 'signature', null, 'id_cards/signatures', $existing?->signature);
        } elseif ($request->exists('signature')) {
            $rawSig = $request->input('signature');
            if ($rawSig === null || $rawSig === '') {
                if ($existing?->signature && !filter_var($existing->signature, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($existing->signature);
                }
                $data['signature'] = null;
            } else {
                $data['signature'] = $this->storeImageAsset($request, 'signature', $rawSig, 'id_cards/signatures', $existing?->signature);
            }
        }

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->storeImageAsset($request, 'logo', null, 'id_cards/logos', $existing?->logo);
        } elseif ($request->exists('logo')) {
            $rawLogo = $request->input('logo');
            if ($rawLogo === null || $rawLogo === '') {
                if ($existing?->logo && !filter_var($existing->logo, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($existing->logo);
                }
                $data['logo'] = null;
            } else {
                $data['logo'] = $this->storeImageAsset($request, 'logo', $rawLogo, 'id_cards/logos', $existing?->logo);
            }
        }

        return $data;
    }

    /**
     * @OA\Get(
     *     path="/api/id-cards",
     *     summary="List all ID card templates with search and pagination",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="role", in="query", required=false, @OA\Schema(type="string", enum={"Student", "Staff", "Teacher", "Employee", "Visitor"})),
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
            $query->where('layout', ucfirst(strtolower($request->layout)));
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
                'designer_config'    => $card->designer_config,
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
        $roles = ['Student', 'Staff', 'Teacher', 'Employee', 'Visitor'];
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
            ['label' => 'Square (0px)', 'mode' => 'square', 'tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0],
            ['label' => 'Round (50%)', 'mode' => 'round', 'tl' => 50, 'tr' => 50, 'br' => 50, 'bl' => 50],
            ['label' => 'Rounded (12px)', 'mode' => 'custom', 'tl' => 12, 'tr' => 12, 'br' => 12, 'bl' => 12],
            ['label' => 'Leaf (50%/0%)', 'mode' => 'custom', 'tl' => 50, 'tr' => 0, 'br' => 50, 'bl' => 0],
            ['label' => 'Teardrop', 'mode' => 'custom', 'tl' => 50, 'tr' => 50, 'br' => 0, 'bl' => 50],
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
                'cardholder_name' => '#4338ca',
                'field_labels'    => '#605dec',
                'field_values'    => '#1e1b4b',
                'school_name'     => '#ffffff',
            ],
            [
                'name'            => 'Emerald Green',
                'cardholder_name' => '#065f46',
                'field_labels'    => '#047857',
                'field_values'    => '#064e3b',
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
                'cardholder_name' => '#831843',
                'field_labels'    => '#9d174d',
                'field_values'    => '#500724',
                'school_name'     => '#ffffff',
            ],
        ];

        $availableFields = [
            ['key' => 'enable_signature', 'frontend_key' => 'signature', 'label' => 'Signature', 'default' => true],
            ['key' => 'enable_admission_no', 'frontend_key' => 'admissionNo', 'label' => 'Admission No', 'default' => false],
            ['key' => 'enable_name', 'frontend_key' => 'name', 'label' => 'Name', 'default' => true],
            ['key' => 'enable_class', 'frontend_key' => 'class', 'label' => 'Class', 'default' => false],
            ['key' => 'enable_father_name', 'frontend_key' => 'fatherName', 'label' => 'Father Name', 'default' => true],
            ['key' => 'enable_mother_name', 'frontend_key' => 'motherName', 'label' => 'Mother Name', 'default' => false],
            ['key' => 'enable_address', 'frontend_key' => 'address', 'label' => 'Address', 'default' => false],
            ['key' => 'enable_dob', 'frontend_key' => 'dob', 'label' => 'Date of Birth', 'default' => true],
            ['key' => 'enable_blood_group', 'frontend_key' => 'bloodGroup', 'label' => 'Blood group', 'default' => false],
            ['key' => 'enable_phone_number', 'frontend_key' => 'phone', 'label' => 'Phone number', 'default' => true],
            ['key' => 'enable_id_no', 'frontend_key' => 'idNo', 'label' => 'ID. No', 'default' => true],
            ['key' => 'enable_qr_code', 'frontend_key' => 'qrCode', 'label' => 'QR Code / Verification', 'default' => false],
        ];

        $school = GeneralSetting::cached();

        $students = Student::with(['class:id,name', 'section:id,name'])
            ->latest('id')
            ->take(20)
            ->get()
            ->map(function ($s) {
                $classSection = trim(
                    ($s->class?->name ?? '') . ($s->section ? ' - ' . $s->section->name : ''),
                    ' -'
                );
                $fullName = $s->full_name ?: trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? ''));
                return [
                    'id'           => $s->id,
                    'name'         => $fullName,
                    'role'         => 'Student',
                    'label'        => $fullName . ' (Student)',
                    'admission_no' => $s->admission_no,
                    'id_no'        => $s->admission_no,
                    'phone'        => $s->mobile,
                    'dob'          => $s->dob ? date('d-m-Y', strtotime($s->dob)) : null,
                    'father_name'  => $s->father_name,
                    'mother_name'  => $s->mother_name,
                    'blood_group'  => $s->blood_group ?? null,
                    'address'      => $s->current_address ?? $s->permanent_address ?? null,
                    'class'        => $classSection ?: null,
                    'photo'        => $s->photo ? url('storage/' . $s->photo) : null,
                ];
            });

        $staffList = Staff::latest('id')
            ->take(20)
            ->get()
            ->map(function ($st) {
                return [
                    'id'          => $st->id,
                    'name'        => $st->full_name,
                    'role'        => $st->role ?: 'Staff',
                    'label'       => $st->full_name . ' (' . ($st->role ?: 'Staff') . ')',
                    'id_no'       => $st->staff_code,
                    'phone'       => $st->phone,
                    'email'       => $st->email,
                    'designation' => $st->designation,
                    'dob'         => $st->dob ? date('d-m-Y', strtotime($st->dob)) : null,
                    'address'     => $st->current_address ?? $st->permanent_address ?? null,
                    'photo'       => $st->photo ? url('storage/' . $st->photo) : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => [
                'roles'            => $roles,
                'layouts'          => $layouts,
                'standard_sizes'   => $standardSizes,
                'radius_presets'   => $radiusPresets,
                'theme_palettes'   => $themePalettes,
                'available_fields' => $availableFields,
                'school'           => [
                    'name'    => $school?->school_name,
                    'address' => $school?->address,
                    'phone'   => $school?->phone,
                    'email'   => $school?->email,
                    'logo'    => $school?->logo,
                ],
                'students'         => $students,
                'staff'            => $staffList,
                'sample_users'     => $students->concat($staffList)->values(),
            ],
            'message' => 'ID card form designer data retrieved successfully'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/id-cards",
     *     summary="Create new ID card template (supports full React IDCardConfig JSON or multipart/form-data)",
     *     tags={"ID Card Management"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title"},
     *             @OA\Property(property="title", type="string", example="Student ID Card"),
     *             @OA\Property(property="layout", type="string", enum={"portrait", "landscape"}, example="portrait"),
     *             @OA\Property(property="applicableUser", type="string", enum={"Student", "Staff", "Teacher", "Employee", "Visitor"}, example="Student"),
     *             @OA\Property(property="pageWidth", type="number", example=57),
     *             @OA\Property(property="pageHeight", type="number", example=89),
     *             @OA\Property(property="photoStyle", type="string", enum={"round", "square", "custom"}, example="round"),
     *             @OA\Property(property="photoRadius", type="object", example={"topLeft": 50, "topRight": 50, "bottomRight": 50, "bottomLeft": 50, "isLinked": true}),
     *             @OA\Property(property="userPhotoWidth", type="number", example=21),
     *             @OA\Property(property="userPhotoHeight", type="number", example=21),
     *             @OA\Property(property="elementPositions", type="object", example={"photo": {"x": 0, "y": 0}}),
     *             @OA\Property(property="elementColors", type="object", example={"name": "#12255d"}),
     *             @OA\Property(property="textColors", type="object", example={"primaryText": "#12255d", "labelColor": "#2b3658", "valueColor": "#1f2937", "headerTextColor": "#ffffff"}),
     *             @OA\Property(property="spacing", type="object", example={"top": 2.5, "bottom": 2.5, "left": 3, "right": 3}),
     *             @OA\Property(property="bgImage", type="string", nullable=true, description="Base64 data URL or file upload"),
     *             @OA\Property(property="signature", type="string", nullable=true, description="Base64 data URL or file upload"),
     *             @OA\Property(property="fields", type="object", example={"signature": true, "admissionNo": false, "name": true, "class": false, "fatherName": true, "motherName": false, "address": false, "dob": true, "bloodGroup": false, "phone": true, "idNo": true, "qrCode": false})
     *         )
     *     ),
     *     @OA\Response(response=201, description="ID card template created successfully")
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'                      => 'required|string|max:255',
            'role'                       => 'nullable|string|in:Student,Staff,Teacher,Employee,Visitor',
            'applicableUser'             => 'nullable|string|in:Student,Staff,Teacher,Employee,Visitor',
            'layout'                     => 'nullable|string|in:Portrait,Landscape,portrait,landscape',
            'page_layout_width'          => 'nullable|numeric|min:1',
            'page_layout_height'         => 'nullable|numeric|min:1',
            'pageWidth'                  => 'nullable|numeric|min:1',
            'pageHeight'                 => 'nullable|numeric|min:1',
            'photo_width'                => 'nullable|numeric|min:1',
            'photo_height'               => 'nullable|numeric|min:1',
            'userPhotoWidth'             => 'nullable|numeric|min:1',
            'userPhotoHeight'            => 'nullable|numeric|min:1',
            'background_image'           => 'nullable|file|image|max:5120',
            'logo'                       => 'nullable|file|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        $data = $this->mapDesignerPayload($request);
        $template = IdCardTemplate::create($data);

        return response()->json([
            'success' => true,
            'data'    => $template->fresh(),
            'message' => 'ID card template created successfully'
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/id-cards/{id}",
     *     summary="Get details of a single ID card template (includes designer_config)",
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
     *     summary="Update ID card template (supports full React IDCardConfig JSON or multipart uploads)",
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
            'role'                       => 'nullable|string|in:Student,Staff,Teacher,Employee,Visitor',
            'applicableUser'             => 'nullable|string|in:Student,Staff,Teacher,Employee,Visitor',
            'layout'                     => 'nullable|string|in:Portrait,Landscape,portrait,landscape',
            'page_layout_width'          => 'nullable|numeric|min:1',
            'page_layout_height'         => 'nullable|numeric|min:1',
            'pageWidth'                  => 'nullable|numeric|min:1',
            'pageHeight'                 => 'nullable|numeric|min:1',
            'photo_width'                => 'nullable|numeric|min:1',
            'photo_height'               => 'nullable|numeric|min:1',
            'userPhotoWidth'             => 'nullable|numeric|min:1',
            'userPhotoHeight'            => 'nullable|numeric|min:1',
            'background_image'           => 'nullable|file|image|max:5120',
            'logo'                       => 'nullable|file|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
                'message' => 'Validation error'
            ], 422);
        }

        $data = $this->mapDesignerPayload($request, $template);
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

        $role   = $request->get('role', $template->role ?: 'Student');
        $userId = $request->get('user_id');
        $school = GeneralSetting::cached();

        $schoolData = [
            'name'    => $school?->school_name,
            'address' => $school?->address,
            'phone'   => $school?->phone,
            'email'   => $school?->email,
            'logo'    => $school?->logo,
        ];

        $userData = null;

        if (strcasecmp($role, 'Student') === 0) {
            $student = $userId
                ? Student::with(['class:id,name', 'section:id,name'])->find($userId)
                : Student::with(['class:id,name', 'section:id,name'])->latest('id')->first();

            if ($student) {
                $classSection = trim(
                    ($student->class?->name ?? '') . ($student->section ? ' - ' . $student->section->name : ''),
                    ' -'
                );
                $userData = [
                    'id'           => $student->id,
                    'name'         => $student->full_name ?: trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '')),
                    'role'         => 'Student',
                    'admission_no' => $student->admission_no,
                    'parentage'    => $student->father_name,
                    'father_name'  => $student->father_name,
                    'mother_name'  => $student->mother_name,
                    'phone_number' => $student->mobile,
                    'id_no'        => $student->admission_no,
                    'dob'          => $student->dob ? date('d-m-Y', strtotime($student->dob)) : null,
                    'class'        => $classSection ?: null,
                    'blood_group'  => $student->blood_group ?? null,
                    'address'      => $student->current_address ?? $student->permanent_address ?? null,
                    'photo'        => $student->photo ? url('storage/' . $student->photo) : null,
                ];
            }
        } elseif (in_array(ucfirst(strtolower($role)), ['Staff', 'Teacher', 'Employee'], true)) {
            $staff = $userId
                ? Staff::find($userId)
                : Staff::latest('id')->first();

            if ($staff) {
                $userData = [
                    'id'           => $staff->id,
                    'name'         => $staff->full_name,
                    'role'         => $staff->role ?: $role,
                    'designation'  => $staff->designation,
                    'phone_number' => $staff->phone,
                    'email'        => $staff->email,
                    'id_no'        => $staff->staff_code,
                    'dob'          => $staff->dob ? date('d-m-Y', strtotime($staff->dob)) : null,
                    'address'      => $staff->current_address ?? $staff->permanent_address ?? null,
                    'photo'        => $staff->photo ? url('storage/' . $staff->photo) : null,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'template' => $template,
                'school'   => $schoolData,
                'user'     => $userData,
            ],
            'message' => 'ID card preview data generated successfully'
        ]);
    }
}
