<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('id_card_templates')) {
            Schema::create('id_card_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->longText('template')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::table('id_card_templates', function (Blueprint $table) {
            // General info
            if (!Schema::hasColumn('id_card_templates', 'title')) {
                $table->string('title')->nullable()->after('id');
            }
            if (!Schema::hasColumn('id_card_templates', 'role')) {
                $table->string('role', 50)->default('Student')->after('title'); // Student, Staff, Visitor
            }
            if (!Schema::hasColumn('id_card_templates', 'applicable_user')) {
                $table->string('applicable_user', 50)->nullable()->after('role');
            }
            if (!Schema::hasColumn('id_card_templates', 'layout')) {
                $table->string('layout', 20)->default('Portrait')->after('applicable_user'); // Portrait, Landscape
            }
            if (!Schema::hasColumn('id_card_templates', 'page_layout_width')) {
                $table->decimal('page_layout_width', 8, 2)->default(57.00)->after('layout'); // in MM
            }
            if (!Schema::hasColumn('id_card_templates', 'page_layout_height')) {
                $table->decimal('page_layout_height', 8, 2)->default(89.00)->after('page_layout_width'); // in MM
            }
            if (!Schema::hasColumn('id_card_templates', 'background_image')) {
                $table->string('background_image')->nullable()->after('page_layout_height');
            }

            // Photo specs & custom corner radius
            if (!Schema::hasColumn('id_card_templates', 'photo_width')) {
                $table->decimal('photo_width', 8, 2)->default(21.00)->after('background_image');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_height')) {
                $table->decimal('photo_height', 8, 2)->default(21.00)->after('photo_width');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_x_offset')) {
                $table->integer('photo_x_offset')->default(0)->after('photo_height');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_y_offset')) {
                $table->integer('photo_y_offset')->default(0)->after('photo_x_offset');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_item_color')) {
                $table->string('photo_item_color', 30)->default('#1f2937')->after('photo_y_offset');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_mode')) {
                $table->string('photo_radius_mode', 50)->default('Round (50%)')->after('photo_item_color');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_top_left')) {
                $table->integer('photo_radius_top_left')->default(50)->after('photo_radius_mode');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_top_right')) {
                $table->integer('photo_radius_top_right')->default(50)->after('photo_radius_top_left');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_bottom_right')) {
                $table->integer('photo_radius_bottom_right')->default(50)->after('photo_radius_top_right');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_bottom_left')) {
                $table->integer('photo_radius_bottom_left')->default(50)->after('photo_radius_bottom_right');
            }
            if (!Schema::hasColumn('id_card_templates', 'photo_radius_linked')) {
                $table->boolean('photo_radius_linked')->default(true)->after('photo_radius_bottom_left');
            }

            // Typography & Colors
            if (!Schema::hasColumn('id_card_templates', 'theme_palette')) {
                $table->string('theme_palette', 50)->default('Classic Navy')->after('photo_radius_linked');
            }
            if (!Schema::hasColumn('id_card_templates', 'color_cardholder_name')) {
                $table->string('color_cardholder_name', 30)->default('#12255d')->after('theme_palette');
            }
            if (!Schema::hasColumn('id_card_templates', 'color_field_labels')) {
                $table->string('color_field_labels', 30)->default('#2b3658')->after('color_cardholder_name');
            }
            if (!Schema::hasColumn('id_card_templates', 'color_field_values')) {
                $table->string('color_field_values', 30)->default('#1f2937')->after('color_field_labels');
            }
            if (!Schema::hasColumn('id_card_templates', 'color_school_name')) {
                $table->string('color_school_name', 30)->default('#ffffff')->after('color_field_values');
            }

            // Layout Spacing (MM)
            if (!Schema::hasColumn('id_card_templates', 'spacing_top')) {
                $table->decimal('spacing_top', 8, 2)->default(2.50)->after('color_school_name');
            }
            if (!Schema::hasColumn('id_card_templates', 'spacing_bottom')) {
                $table->decimal('spacing_bottom', 8, 2)->default(2.50)->after('spacing_top');
            }
            if (!Schema::hasColumn('id_card_templates', 'spacing_left')) {
                $table->decimal('spacing_left', 8, 2)->default(3.00)->after('spacing_bottom');
            }
            if (!Schema::hasColumn('id_card_templates', 'spacing_right')) {
                $table->decimal('spacing_right', 8, 2)->default(3.00)->after('spacing_left');
            }

            // Branding
            if (!Schema::hasColumn('id_card_templates', 'logo')) {
                $table->string('logo')->nullable()->after('spacing_right');
            }
            if (!Schema::hasColumn('id_card_templates', 'signature')) {
                $table->string('signature')->nullable()->after('logo');
            }

            // Field toggles
            if (!Schema::hasColumn('id_card_templates', 'enable_admission_no')) {
                $table->boolean('enable_admission_no')->default(false)->after('signature');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_name')) {
                $table->boolean('enable_name')->default(true)->after('enable_admission_no');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_class')) {
                $table->boolean('enable_class')->default(false)->after('enable_name');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_father_name')) {
                $table->boolean('enable_father_name')->default(true)->after('enable_class');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_mother_name')) {
                $table->boolean('enable_mother_name')->default(false)->after('enable_father_name');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_address')) {
                $table->boolean('enable_address')->default(false)->after('enable_mother_name');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_dob')) {
                $table->boolean('enable_dob')->default(true)->after('enable_address');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_blood_group')) {
                $table->boolean('enable_blood_group')->default(false)->after('enable_dob');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_phone_number')) {
                $table->boolean('enable_phone_number')->default(true)->after('enable_blood_group');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_id_no')) {
                $table->boolean('enable_id_no')->default(true)->after('enable_phone_number');
            }
            if (!Schema::hasColumn('id_card_templates', 'enable_qr_code')) {
                $table->boolean('enable_qr_code')->default(false)->after('enable_id_no');
            }

            // Interactive Designer & Extra Features
            if (!Schema::hasColumn('id_card_templates', 'slot_punch')) {
                $table->boolean('slot_punch')->default(true)->after('enable_qr_code');
            }
            if (!Schema::hasColumn('id_card_templates', 'field_positions')) {
                $table->json('field_positions')->nullable()->after('slot_punch');
            }
            if (!Schema::hasColumn('id_card_templates', 'back_side_content')) {
                $table->json('back_side_content')->nullable()->after('field_positions');
            }

            // Make template nullable if exists
            if (Schema::hasColumn('id_card_templates', 'template')) {
                $table->longText('template')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep intact for safety
    }
};
