<?php

namespace App\Http\Controllers\Api\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComplaintController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/front-office/complaints",
     *      operationId="getComplaintsList",
     *      tags={"1. Reception & Admission - Front Office"},
     *      summary="Get list of complaints",
     *      security={{"sanctum":{}}},
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => Complaint::latest()->get()
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/front-office/complaints",
     *      operationId="storeComplaint",
     *      tags={"1. Reception & Admission - Front Office"},
     *      summary="Store new complaint",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name", "phone", "message"},
     *              @OA\Property(property="name", type="string", example="Mohammed Rafi"),
     *              @OA\Property(property="phone", type="string", example="+91 9876543210"),
     *              @OA\Property(property="email", type="string", format="email", example="rafi@example.com"),
     *              @OA\Property(property="message", type="string", example="Bus route 3 arrived 20 minutes late today."),
     *              @OA\Property(property="complaint_type", type="string", example="Transport"),
     *              @OA\Property(property="source", type="string", example="Phone Call"),
     *              @OA\Property(property="status", type="string", example="pending")
     *          )
     *      ),
     *      @OA\Response(response=201, description="Created"),
     *      @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $complaint = Complaint::create($request->all());

        \App\Services\ErpNotificationService::notifyRoles(
            ['Admin', 'Super Admin', 'Receptionist'],
            'New Front Office Complaint',
            "Complaint logged by {$complaint->name} ({$complaint->phone}).",
            ['type' => 'complaint', 'id' => $complaint->id],
            'front_office'
        );

        return response()->json([
            'success' => true,
            'message' => 'Complaint logged successfully',
            'data' => $complaint
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/front-office/complaints/{id}",
     *      operationId="getComplaintById",
     *      tags={"1. Reception & Admission - Front Office"},
     *      summary="Get complaint details",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function show($id)
    {
        return response()->json([
            'success' => true,
            'data' => Complaint::findOrFail($id)
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/front-office/complaints/{id}",
     *      operationId="updateComplaint",
     *      tags={"1. Reception & Admission - Front Office"},
     *      summary="Update complaint",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="Mohammed Rafi"),
     *              @OA\Property(property="phone", type="string", example="+91 9876543210"),
     *              @OA\Property(property="email", type="string", format="email", example="rafi@example.com"),
     *              @OA\Property(property="message", type="string", example="Bus route 3 issue resolved with driver"),
     *              @OA\Property(property="complaint_type", type="string", example="Transport"),
     *              @OA\Property(property="source", type="string", example="Phone Call"),
     *              @OA\Property(property="status", type="string", example="resolved")
     *          )
     *      ),
     *      @OA\Response(response=200, description="Updated")
     * )
     */
    public function update(Request $request, $id)
    {
        $complaint = Complaint::findOrFail($id);
        $complaint->update($request->all());

        \App\Services\ErpNotificationService::notifyRoles(
            ['Admin', 'Super Admin', 'Receptionist'],
            'Complaint Updated',
            "Complaint #{$complaint->id} ({$complaint->name}) status/details updated.",
            ['type' => 'complaint', 'id' => $complaint->id],
            'front_office'
        );

        return response()->json([
            'success' => true,
            'message' => 'Complaint updated successfully',
            'data' => $complaint
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/front-office/complaints/{id}",
     *      operationId="deleteComplaint",
     *      tags={"1. Reception & Admission - Front Office"},
     *      summary="Delete complaint",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Deleted")
     * )
     */
    public function destroy($id)
    {
        Complaint::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Complaint deleted successfully'
        ]);
    }
}
