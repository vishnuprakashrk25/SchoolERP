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
        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'pdf_logo')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->string('pdf_logo')->nullable()->after('favicon');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'pdf_logo')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->dropColumn('pdf_logo');
            });
        }
    }
};
