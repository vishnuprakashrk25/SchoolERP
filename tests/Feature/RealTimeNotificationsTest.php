<?php

namespace Tests\Feature;

use App\Models\Notification;
use Spatie\Permission\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\ErpNotificationService;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RealTimeNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_batched_push_notification_inserts_in_app_records_for_unique_users(): void
    {
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        $before = Notification::whereIn('user_id', [$u1->id, $u2->id])->count();

        PushNotificationService::sendToUsers(
            [$u1->id, $u2->id, $u1->id, null, 0],
            'Batch Test',
            'Batched message body',
            ['type' => 'test'],
            'system'
        );

        $this->assertSame($before + 2, Notification::whereIn('user_id', [$u1->id, $u2->id])->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $u1->id,
            'title'   => 'Batch Test',
            'type'    => 'system',
        ]);
    }

    public function test_erp_notification_service_resolves_roles_and_admins_without_errors(): void
    {
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        ErpNotificationService::notifyAdmins(
            'Admin Alert',
            'Something happened',
            ['type' => 'admin_test'],
            'system'
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title'   => 'Admin Alert',
        ]);
    }

    public function test_core_and_priority_endpoints_trigger_notifications(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $receiver = User::factory()->create();
        Sanctum::actingAs($admin);

        // Direct Message (High-Priority)
        $msgRes = $this->postJson('/api/messages', [
            'sender_id'   => $admin->id,
            'receiver_id' => $receiver->id,
            'message'     => 'Hello from real-time test',
        ]);
        $msgRes->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $receiver->id,
            'type'    => 'direct_message',
        ]);

        // Front Office Complaint (Medium-Priority)
        $compRes = $this->postJson('/api/front-office/complaints', [
            'name'    => 'Parent Test',
            'phone'   => '9876543210',
            'message' => 'Bus delay complaint',
        ]);
        $compRes->assertStatus(201);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title'   => 'New Front Office Complaint',
        ]);

        // Transport Route (Medium-Priority)
        $routeRes = $this->postJson('/api/routes', [
            'title' => 'North Express Route',
            'fare'  => 500,
        ]);
        $routeRes->assertStatus(201);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title'   => 'Transport Route Created',
        ]);
    }

    public function test_scheduled_reminders_command_runs_cleanly(): void
    {
        $exitCode = Artisan::call('erp:send-reminders');
        $this->assertSame(0, $exitCode);
    }
}
