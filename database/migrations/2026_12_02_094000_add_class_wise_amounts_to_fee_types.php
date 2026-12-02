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
        if (!Schema::hasTable('fee_type_class_amounts')) {
            Schema::create('fee_type_class_amounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_type_id')->constrained('fee_types')->cascadeOnDelete();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->decimal('amount', 10, 2)->default(0);
                $table->timestamps();

                $table->unique(['fee_type_id', 'class_id']);
            });
        }

        if (Schema::hasTable('fee_types') && Schema::hasColumn('fee_types', 'amount')) {
            Schema::table('fee_types', function (Blueprint $table) {
                $table->dropColumn('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fee_types') && !Schema::hasColumn('fee_types', 'amount')) {
            Schema::table('fee_types', function (Blueprint $table) {
                $table->decimal('amount', 10, 2)->default(0)->after('code');
            });
        }

        Schema::dropIfExists('fee_type_class_amounts');
    }
};
