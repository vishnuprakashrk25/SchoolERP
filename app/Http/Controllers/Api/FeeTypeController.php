<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\FeeTypeClassAmount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FeeTypeController extends Controller
{
    private function normalizeBillingCycle(?string $value): ?string
    {
        if (!$value) {
            return null;
        }
        $normalized = strtolower(str_replace([' ', '-'], '_', trim($value)));
        $allowed = ['one_time', 'monthly', 'quarterly', 'half_yearly', 'annual'];
        return in_array($normalized, $allowed, true) ? $normalized : $value;
    }

    private function syncClassAmounts(FeeType $feeType, array $classAmounts): void
    {
        FeeTypeClassAmount::where('fee_type_id', $feeType->id)->delete();

        foreach ($classAmounts as $key => $entry) {
            if (is_array($entry) && isset($entry['class_id'])) {
                $classId = (int) $entry['class_id'];
                $amount  = (float) ($entry['amount'] ?? 0);
            } elseif (is_numeric($key)) {
                $classId = (int) $key;
                $amount  = (float) $entry;
            } else {
                continue;
            }

            if ($classId > 0) {
                FeeTypeClassAmount::create([
                    'fee_type_id' => $feeType->id,
                    'class_id'    => $classId,
                    'amount'      => $amount,
                ]);
            }
        }
    }

    /**
     * @OA\Get(
     *      path="/api/fee-types/form-data",
     *      operationId="getFeeTypeFormData",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Get dropdown data (fee groups, frequencies, academic years, classes) for Add/Edit Fee Type",
     *      security={{"sanctum":{}}},
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function formData()
    {
        $feeGroups = FeeGroup::orderBy('name')->get(['id', 'name']);
        $academicYears = AcademicYear::orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'is_current']);
        $classes = Classes::orderBy('id')->get(['id', 'name']);
        $frequencies = [
            ['value' => 'one_time', 'label' => 'One Time'],
            ['value' => 'monthly', 'label' => 'Monthly'],
            ['value' => 'quarterly', 'label' => 'Quarterly'],
            ['value' => 'half_yearly', 'label' => 'Half Yearly'],
            ['value' => 'annual', 'label' => 'Annual'],
        ];

        return response()->json([
            'success' => true,
            'data'    => [
                'fee_groups'     => $feeGroups,
                'academic_years' => $academicYears,
                'classes'        => $classes,
                'frequencies'    => $frequencies,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/fee-types",
     *      operationId="getFeeTypeList",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Get list of Fee Types with class-wise amounts",
     *      description="Returns list of Fee Types with optional group, academic year, and billing cycle filters",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="fee_group_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="academic_year_id", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="billing_cycle", in="query", required=false, @OA\Schema(type="string")),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function index(Request $request)
    {
        $query = FeeType::with(['feeGroup', 'academicYear', 'classAmounts.schoolClass:id,name']);

        if ($request->filled('fee_group_id')) {
            $query->where('fee_group_id', $request->fee_group_id);
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('billing_cycle')) {
            $query->where('billing_cycle', $this->normalizeBillingCycle($request->billing_cycle));
        }

        $data = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data'    => $data
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/fee-types",
     *      operationId="storeFeeType",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Store new Fee Type with Class-Wise Amounts",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name"},
     *              @OA\Property(property="fee_group_id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Admission Fee"),
     *              @OA\Property(property="code", type="string", example="ADM_01"),
     *              @OA\Property(property="billing_cycle", type="string", enum={"one_time","monthly","quarterly","half_yearly","annual"}, example="one_time"),
     *              @OA\Property(property="academic_year_id", type="integer", example=1),
     *              @OA\Property(property="description", type="string", example="One-time admission fee"),
     *              @OA\Property(
     *                  property="class_amounts",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="class_id", type="integer", example=1),
     *                      @OA\Property(property="amount", type="number", format="float", example=1500.00)
     *                  ),
     *                  example={{"class_id": 1, "amount": 1500.00}, {"class_id": 2, "amount": 1800.00}}
     *              )
     *          )
     *      ),
     *      @OA\Response(response=201, description="Successful operation"),
     *      @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(Request $request)
    {
        $billingCycle = $this->normalizeBillingCycle($request->input('billing_cycle'));
        if ($billingCycle !== null) {
            $request->merge(['billing_cycle' => $billingCycle]);
        }

        $validator = Validator::make($request->all(), [
            'name'                    => 'required|string|max:255',
            'fee_group_id'            => 'nullable|integer|exists:fee_groups,id',
            'code'                    => 'nullable|string|max:100',
            'description'             => 'nullable|string',
            'billing_cycle'           => 'nullable|string|in:one_time,monthly,quarterly,half_yearly,annual',
            'academic_year_id'        => 'nullable|integer|exists:academic_years,id',
            'school_id'               => 'nullable|integer',
            'class_amounts'           => 'nullable|array',
            'class_amounts.*.class_id'=> 'required_with:class_amounts|integer|exists:classes,id',
            'class_amounts.*.amount'  => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $item = DB::transaction(function () use ($request) {
            $payload = $request->only([
                'fee_group_id',
                'name',
                'code',
                'description',
                'billing_cycle',
                'school_id',
                'academic_year_id',
            ]);
            $payload['created_by'] = Auth::id();

            $feeType = FeeType::create($payload);

            if ($request->filled('class_amounts') && is_array($request->class_amounts)) {
                $this->syncClassAmounts($feeType, $request->class_amounts);
            }

            return $feeType->load(['feeGroup', 'academicYear', 'classAmounts.schoolClass:id,name']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Fee type created successfully',
            'data'    => $item
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/fee-types/{id}",
     *      operationId="getFeeTypeById",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Get Fee Type information with Class-Wise Amounts",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", required=true, in="path", @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation"),
     *      @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show($id)
    {
        $item = FeeType::with(['feeGroup', 'academicYear', 'classAmounts.schoolClass:id,name'])->find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Fee type not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $item
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/fee-types/{id}",
     *      operationId="updateFeeType",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Update existing Fee Type and Class-Wise Amounts",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", required=true, in="path", @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="fee_group_id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Updated Admission Fee"),
     *              @OA\Property(property="code", type="string", example="ADM_01"),
     *              @OA\Property(property="billing_cycle", type="string", enum={"one_time","monthly","quarterly","half_yearly","annual"}, example="one_time"),
     *              @OA\Property(property="academic_year_id", type="integer", example=1),
     *              @OA\Property(property="description", type="string", example="Updated description"),
     *              @OA\Property(
     *                  property="class_amounts",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="class_id", type="integer", example=1),
     *                      @OA\Property(property="amount", type="number", format="float", example=1600.00)
     *                  ),
     *                  example={{"class_id": 1, "amount": 1600.00}, {"class_id": 2, "amount": 1900.00}}
     *              )
     *          )
     *      ),
     *      @OA\Response(response=200, description="Successful operation"),
     *      @OA\Response(response=404, description="Not Found"),
     *      @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(Request $request, $id)
    {
        $item = FeeType::find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Fee type not found'
            ], 404);
        }

        if ($request->filled('billing_cycle')) {
            $request->merge(['billing_cycle' => $this->normalizeBillingCycle($request->input('billing_cycle'))]);
        }

        $validator = Validator::make($request->all(), [
            'name'                    => 'sometimes|required|string|max:255',
            'fee_group_id'            => 'nullable|integer|exists:fee_groups,id',
            'code'                    => 'nullable|string|max:100',
            'description'             => 'nullable|string',
            'billing_cycle'           => 'nullable|string|in:one_time,monthly,quarterly,half_yearly,annual',
            'academic_year_id'        => 'nullable|integer|exists:academic_years,id',
            'class_amounts'           => 'nullable|array',
            'class_amounts.*.class_id'=> 'required_with:class_amounts|integer|exists:classes,id',
            'class_amounts.*.amount'  => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        DB::transaction(function () use ($request, $item) {
            $payload = $request->only([
                'fee_group_id',
                'name',
                'code',
                'description',
                'billing_cycle',
                'academic_year_id',
            ]);
            $payload['updated_by'] = Auth::id();
            $item->update($payload);

            if ($request->has('class_amounts') && is_array($request->class_amounts)) {
                $this->syncClassAmounts($item, $request->class_amounts);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Fee type updated successfully',
            'data'    => $item->fresh(['feeGroup', 'academicYear', 'classAmounts.schoolClass:id,name'])
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/fee-types/{id}",
     *      operationId="deleteFeeType",
     *      tags={"5. Finance & Fee Collection - FeeType"},
     *      summary="Delete Fee Type",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", required=true, in="path", @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation"),
     *      @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy($id)
    {
        $item = FeeType::find($id);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Fee type not found'
            ], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Fee type deleted successfully'
        ]);
    }
}
