<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;

class GeneralSettingsPdfLogoTest extends TestCase
{
    public function test_can_upload_and_retrieve_pdf_logo()
    {
        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $user = User::first() ?? User::factory()->create();
        if (!$user->hasRole('admin') && !$user->hasRole('super-admin')) {
            $user->assignRole($role);
        }

        $file = UploadedFile::fake()->image('pdf_logo.png', 200, 200);

        $uploadResponse = $this->actingAs($user, 'sanctum')
            ->post('/api/general-settings/pdf-logo', ['pdf_logo' => $file]);

        $uploadResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'pdf_logo_url',
                'data' => ['id', 'pdf_logo', 'logo', 'favicon']
            ]);

        $uploadedUrl = $uploadResponse->json('pdf_logo_url');
        $this->assertNotEmpty($uploadedUrl);

        $getResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/general-settings');

        $getResponse->assertStatus(200);
        $this->assertNotEmpty($getResponse->json('data.pdf_logo'));

        // Cleanup uploaded test file
        $path = parse_url($uploadedUrl, PHP_URL_PATH);
        $fullPath = public_path(ltrim($path, '/'));
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
