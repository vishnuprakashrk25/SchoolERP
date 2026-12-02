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
        if (Schema::hasTable('id_card_templates')) {
            Schema::table('id_card_templates', function (Blueprint $table) {
                if (!Schema::hasColumn('id_card_templates', 'enable_signature')) {
                    $table->boolean('enable_signature')->default(true)->after('enable_qr_code');
                }
                if (!Schema::hasColumn('id_card_templates', 'element_colors')) {
                    $table->json('element_colors')->nullable()->after('field_positions');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('id_card_templates')) {
            Schema::table('id_card_templates', function (Blueprint $table) {
                if (Schema::hasColumn('id_card_templates', 'enable_signature')) {
                    $table->dropColumn('enable_signature');
                }
                if (Schema::hasColumn('id_card_templates', 'element_colors')) {
                    $table->dropColumn('element_colors');
                }
            });
        }
    }
};
