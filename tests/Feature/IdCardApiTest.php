<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\IdCardTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class IdCardApiTest extends TestCase
{
    protected function authenticate()
    {
        $user = User::first() ?? User::factory()->create();
        return $this->actingAs($user, 'sanctum');
    }

    public function test_can_list_id_card_templates()
    {
        $response = $this->authenticate()->getJson('/api/id-cards');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                '*' => [
                    'id', 'sl', 'title', 'role', 'layout', 'dimensions',
                    'page_layout_width', 'page_layout_height', 'status'
                ]
            ],
            'meta'
        ]);
        $this->assertGreaterThanOrEqual(3, count($response->json('data')));
    }

    public function test_can_get_form_designer_data()
    {
        $response = $this->authenticate()->getJson('/api/id-cards/form-data');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'roles',
                'layouts',
                'standard_sizes',
                'radius_presets',
                'theme_palettes',
                'available_fields',
                'sample_users'
            ]
        ]);
    }

    public function test_can_create_view_and_preview_id_card_template()
    {
        Storage::fake('public');

        $payload = [
            'title'                      => 'Teacher Special ID Badge',
            'role'                       => 'Staff',
            'layout'                     => 'Portrait',
            'page_layout_width'          => 54.00,
            'page_layout_height'         => 85.60,
            'photo_width'                => 21.00,
            'photo_height'               => 21.00,
            'photo_radius_mode'          => 'Round (50%)',
            'photo_radius_top_left'      => 50,
            'photo_radius_top_right'     => 50,
            'photo_radius_bottom_right'  => 50,
            'photo_radius_bottom_left'   => 50,
            'photo_radius_linked'        => true,
            'theme_palette'              => 'Emerald Green',
            'color_cardholder_name'      => '#064e3b',
            'color_field_labels'         => '#047857',
            'color_field_values'         => '#1f2937',
            'color_school_name'          => '#ffffff',
            'spacing_top'                => 2.50,
            'spacing_bottom'             => 2.50,
            'spacing_left'               => 3.00,
            'spacing_right'              => 3.00,
            'enable_name'                => true,
            'enable_phone_number'        => true,
            'enable_id_no'               => true,
            'slot_punch'                 => true,
            'logo'                       => UploadedFile::fake()->image('school_logo.png'),
        ];

        $res = $this->authenticate()->postJson('/api/id-cards', $payload);
        $res->assertStatus(201);
        $id = $res->json('data.id');

        // Check show
        $showRes = $this->authenticate()->getJson("/api/id-cards/{$id}");
        $showRes->assertStatus(200);
        $this->assertEquals('Teacher Special ID Badge', $showRes->json('data.title'));
        $this->assertEquals('54 × 85.6 MM', $showRes->json('data.dimensions'));

        // Check preview
        $previewRes = $this->authenticate()->getJson("/api/id-cards/{$id}/preview");
        $previewRes->assertStatus(200);
        $previewRes->assertJsonStructure([
            'success',
            'data' => [
                'template',
                'user' => ['name', 'role', 'phone_number', 'school_name']
            ]
        ]);

        // Check update
        $updateRes = $this->authenticate()->postJson("/api/id-cards/{$id}", [
            'title' => 'Updated Teacher Badge',
            'layout' => 'Landscape',
        ]);
        $updateRes->assertStatus(200);
        $this->assertEquals('Updated Teacher Badge', $updateRes->json('data.title'));

        // Check delete
        $delRes = $this->authenticate()->deleteJson("/api/id-cards/{$id}");
        $delRes->assertStatus(200);
    }
}
