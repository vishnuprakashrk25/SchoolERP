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
                'school' => ['name', 'address', 'phone', 'email', 'logo'],
                'user'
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

    public function test_can_save_and_load_exact_react_designer_config_payload()
    {
        $reactPayload = [
            'title'           => 'Teacher Interactive Badge',
            'layout'          => 'portrait',
            'applicableUser'  => 'Teacher',
            'pageWidth'       => 54,
            'pageHeight'      => 85.6,
            'photoStyle'      => 'custom',
            'photoRadius'     => [
                'topLeft'     => 50,
                'topRight'    => 0,
                'bottomRight' => 50,
                'bottomLeft'  => 0,
                'isLinked'    => false,
            ],
            'userPhotoWidth'  => 22,
            'userPhotoHeight' => 24,
            'elementPositions'=> [
                'photo' => ['x' => 4, 'y' => -2],
                'name'  => ['x' => 0, 'y' => 6],
            ],
            'elementColors'   => [
                'name'  => '#065f46',
                'phone' => '#111827',
            ],
            'textColors'      => [
                'primaryText'     => '#4338ca',
                'labelColor'      => '#605dec',
                'valueColor'      => '#1e1b4b',
                'headerTextColor' => '#ffffff',
            ],
            'spacing'         => [
                'top'    => 3,
                'bottom' => 3,
                'left'   => 3.5,
                'right'  => 3.5,
            ],
            'fields'          => [
                'signature'   => false,
                'admissionNo' => true,
                'name'        => true,
                'class'       => false,
                'fatherName'  => false,
                'motherName'  => false,
                'address'     => true,
                'dob'         => true,
                'bloodGroup'  => true,
                'phone'       => true,
                'idNo'        => true,
                'qrCode'      => true,
            ],
        ];

        $res = $this->authenticate()->postJson('/api/id-cards', $reactPayload);
        $res->assertStatus(201);

        $designer = $res->json('data.designer_config');
        $this->assertEquals('Teacher Interactive Badge', $designer['title']);
        $this->assertEquals('portrait', $designer['layout']);
        $this->assertEquals('Teacher', $designer['applicableUser']);
        $this->assertEquals(50, $designer['photoRadius']['topLeft']);
        $this->assertFalse($designer['photoRadius']['isLinked']);
        $this->assertEquals('#065f46', $designer['elementColors']['name']);
        $this->assertFalse($designer['fields']['signature']);
        $this->assertTrue($designer['fields']['qrCode']);

        // Cleanup
        $this->authenticate()->deleteJson('/api/id-cards/' . $res->json('data.id'))->assertStatus(200);
    }
}
