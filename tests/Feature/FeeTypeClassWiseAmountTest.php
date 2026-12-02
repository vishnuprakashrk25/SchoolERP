<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Classes;
use App\Models\AcademicYear;
use App\Models\FeeGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class FeeTypeClassWiseAmountTest extends TestCase
{
    use DatabaseTransactions;

    public function test_can_create_update_and_list_fee_type_with_class_wise_amounts_without_default_amount()
    {
        $user = User::first() ?? User::create([
            'name' => 'Admin',
            'email' => 'admin_' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
        ]);

        $year = AcademicYear::first() ?? AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-04-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $class1 = Classes::first() ?? Classes::create(['name' => 'Class 1', 'academic_year_id' => $year->id]);
        $class2 = Classes::skip(1)->first() ?? Classes::create(['name' => 'Class 2', 'academic_year_id' => $year->id]);
        $group  = FeeGroup::first() ?? FeeGroup::create(['name' => 'General Fees']);

        // 1. Form Data
        $formRes = $this->actingAs($user, 'sanctum')->getJson('/api/fee-types/form-data');
        $formRes->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['fee_groups', 'academic_years', 'classes', 'frequencies']
            ]);

        // 2. Create Fee Type with Class-Wise Amounts & "One Time" frequency
        $createRes = $this->actingAs($user, 'sanctum')->postJson('/api/fee-types', [
            'fee_group_id'     => $group->id,
            'name'             => 'Admission Fee',
            'billing_cycle'    => 'One Time',
            'academic_year_id' => $year->id,
            'description'      => 'One time admission fee',
            'class_amounts'    => [
                ['class_id' => $class1->id, 'amount' => 1500.00],
                ['class_id' => $class2->id, 'amount' => 1800.00],
            ],
        ]);

        $createRes->assertStatus(201);
        $data = $createRes->json('data');
        $this->assertArrayNotHasKey('amount', $data);
        $this->assertEquals('one_time', $data['billing_cycle']);
        $this->assertCount(2, $data['class_amounts']);

        $feeTypeId = $data['id'];

        // 3. Update Fee Type Class-Wise Amounts
        $updateRes = $this->actingAs($user, 'sanctum')->putJson("/api/fee-types/{$feeTypeId}", [
            'name'          => 'Updated Admission Fee',
            'class_amounts' => [
                ['class_id' => $class1->id, 'amount' => 2000.00],
            ],
        ]);

        $updateRes->assertStatus(200);
        $this->assertCount(1, $updateRes->json('data.class_amounts'));
        $this->assertEquals('2000.00', $updateRes->json('data.class_amounts.0.amount'));
    }
}
