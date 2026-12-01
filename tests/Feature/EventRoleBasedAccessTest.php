<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class EventRoleBasedAccessTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name'     => $prefix . ' User',
            'email'    => $prefix . '_' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_can_fetch_master_roles_for_events()
    {
        Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $admin = $this->makeUser('admin');
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole($adminRole);

        $res = $this->actingAs($admin, 'sanctum')->getJson('/api/events/roles');
        $res->assertStatus(200)
            ->assertJson(['success' => true]);

        $names = collect($res->json('data'))->pluck('name')->toArray();
        $this->assertContains('All', $names);
        $this->assertContains('student', $names);
        $this->assertContains('teacher', $names);
    }

    public function test_role_based_view_and_multiple_roles_selection()
    {
        $adminRole   = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $studentRole = Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        $teacherRole = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $admin   = $this->makeUser('admin2');
        $student = $this->makeUser('student');
        $teacher = $this->makeUser('teacher');

        $admin->assignRole($adminRole);
        $student->assignRole($studentRole);
        $teacher->assignRole($teacherRole);

        // 1. Admin creates multi-role event (student + teacher)
        $res1 = $this->actingAs($admin, 'sanctum')->postJson('/api/events', [
            'title'       => 'Science Exhibition',
            'description' => 'For students and teachers',
            'start_date'  => '2026-12-15 10:00:00',
            'roles'       => ['student', 'teacher'],
            'location'    => 'Main Hall',
        ]);
        $res1->assertStatus(201);
        $this->assertEquals(['student', 'teacher'], $res1->json('data.roles'));
        $multiId = $res1->json('data.id');

        // 2. Admin creates teacher-only event
        $res2 = $this->actingAs($admin, 'sanctum')->postJson('/api/events', [
            'title'       => 'Staff Meeting',
            'description' => 'Teachers only',
            'start_date'  => '2026-12-16 14:00:00',
            'roles'       => ['teacher'],
            'location'    => 'Conference Room',
        ]);
        $res2->assertStatus(201);
        $teacherOnlyId = $res2->json('data.id');

        // 3. Admin creates All-roles event
        $res3 = $this->actingAs($admin, 'sanctum')->postJson('/api/events', [
            'title'       => 'Winter Holiday',
            'description' => 'Everyone',
            'start_date'  => '2026-12-25 00:00:00',
            'roles'       => ['All'],
            'location'    => 'Campus',
        ]);
        $res3->assertStatus(201);
        $allId = $res3->json('data.id');

        // Admin sees all 3
        $adminList = $this->actingAs($admin, 'sanctum')->getJson('/api/events');
        $adminIds = collect($adminList->json('data'))->pluck('id')->toArray();
        $this->assertContains($multiId, $adminIds);
        $this->assertContains($teacherOnlyId, $adminIds);
        $this->assertContains($allId, $adminIds);

        // Student sees multiId and allId, but NOT teacherOnlyId
        $studentList = $this->actingAs($student, 'sanctum')->getJson('/api/events');
        $studentIds = collect($studentList->json('data'))->pluck('id')->toArray();
        $this->assertContains($multiId, $studentIds);
        $this->assertContains($allId, $studentIds);
        $this->assertNotContains($teacherOnlyId, $studentIds);

        // Student cannot view teacher-only event directly
        $this->actingAs($student, 'sanctum')->getJson("/api/events/{$teacherOnlyId}")
            ->assertStatus(403);

        // Teacher sees all 3 (multiId, teacherOnlyId, allId)
        $teacherList = $this->actingAs($teacher, 'sanctum')->getJson('/api/events');
        $teacherIds = collect($teacherList->json('data'))->pluck('id')->toArray();
        $this->assertContains($multiId, $teacherIds);
        $this->assertContains($teacherOnlyId, $teacherIds);
        $this->assertContains($allId, $teacherIds);
    }
}
