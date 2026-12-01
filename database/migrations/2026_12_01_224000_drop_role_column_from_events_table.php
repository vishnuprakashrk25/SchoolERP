<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'role')) {
            // Migrate any legacy `role` string values into `roles` JSON before dropping `role`
            if (Schema::hasColumn('events', 'roles')) {
                DB::table('events')
                    ->whereNull('roles')
                    ->whereNotNull('role')
                    ->orderBy('id')
                    ->each(function ($row) {
                        $roles = array_values(array_filter(array_map('trim', explode(',', $row->role))));
                        DB::table('events')
                            ->where('id', $row->id)
                            ->update(['roles' => json_encode($roles)]);
                    });
            }

            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('events') && !Schema::hasColumn('events', 'role')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('role')->nullable()->after('color');
            });
        }
    }
};
