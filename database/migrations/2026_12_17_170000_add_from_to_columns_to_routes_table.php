<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            if (!Schema::hasColumn('routes', 'from')) {
                $table->string('from')->nullable()->after('title');
            }
            if (!Schema::hasColumn('routes', 'to')) {
                $table->string('to')->nullable()->after('from');
            }
        });
    }

    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            if (Schema::hasColumn('routes', 'to')) {
                $table->dropColumn('to');
            }
            if (Schema::hasColumn('routes', 'from')) {
                $table->dropColumn('from');
            }
        });
    }
};
