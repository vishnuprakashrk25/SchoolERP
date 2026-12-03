<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Restructures complaints table: renames old columns → new names,
     * adds missing columns (email, complaint_type, source).
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        // Rename complaint_by → name (compatible with all MySQL & MariaDB versions)
        if (Schema::hasColumn('complaints', 'complaint_by') && !Schema::hasColumn('complaints', 'name')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `complaints` CHANGE `complaint_by` `name` VARCHAR(255) NOT NULL');
            } else {
                Schema::table('complaints', function (Blueprint $table) {
                    $table->renameColumn('complaint_by', 'name');
                });
            }
        }

        // Rename description → message (compatible with all MySQL & MariaDB versions)
        if (Schema::hasColumn('complaints', 'description') && !Schema::hasColumn('complaints', 'message')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `complaints` CHANGE `description` `message` TEXT NOT NULL');
            } else {
                Schema::table('complaints', function (Blueprint $table) {
                    $table->renameColumn('description', 'message');
                });
            }
        }

        Schema::table('complaints', function (Blueprint $table) {
            // Add new columns if missing
            if (!Schema::hasColumn('complaints', 'email')) {
                $table->string('email')->nullable();
            }
            if (!Schema::hasColumn('complaints', 'complaint_type')) {
                $table->string('complaint_type')->nullable();
            }
            if (!Schema::hasColumn('complaints', 'source')) {
                $table->string('source')->nullable();
            }
            // Drop old columns no longer needed
            if (Schema::hasColumn('complaints', 'date')) {
                $table->dropColumn('date');
            }
            if (Schema::hasColumn('complaints', 'action_taken')) {
                $table->dropColumn('action_taken');
            }
            // Add soft deletes if missing
            if (!Schema::hasColumn('complaints', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if (Schema::hasColumn('complaints', 'name') && !Schema::hasColumn('complaints', 'complaint_by')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `complaints` CHANGE `name` `complaint_by` VARCHAR(255) NOT NULL');
            } else {
                Schema::table('complaints', function (Blueprint $table) {
                    $table->renameColumn('name', 'complaint_by');
                });
            }
        }

        if (Schema::hasColumn('complaints', 'message') && !Schema::hasColumn('complaints', 'description')) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE `complaints` CHANGE `message` `description` TEXT NOT NULL');
            } else {
                Schema::table('complaints', function (Blueprint $table) {
                    $table->renameColumn('message', 'description');
                });
            }
        }

        Schema::table('complaints', function (Blueprint $table) {
            if (Schema::hasColumn('complaints', 'email')) {
                $table->dropColumn('email');
            }
            if (Schema::hasColumn('complaints', 'complaint_type')) {
                $table->dropColumn('complaint_type');
            }
            if (Schema::hasColumn('complaints', 'source')) {
                $table->dropColumn('source');
            }
            if (!Schema::hasColumn('complaints', 'date')) {
                $table->date('date')->nullable();
            }
            if (!Schema::hasColumn('complaints', 'action_taken')) {
                $table->text('action_taken')->nullable();
            }
        });
    }
};
