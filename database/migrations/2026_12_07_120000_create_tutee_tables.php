<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutee_criterias', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('class_wise_tutees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('section_id')->nullable()->index();
            $table->unsignedBigInteger('academic_year_id')->nullable()->index();
            $table->string('class_name')->nullable();
            $table->json('criterias');
            $table->decimal('academics_mark', 8, 2)->default(20);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('student_tutee_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('section_id')->nullable()->index();
            $table->unsignedBigInteger('academic_year_id')->nullable()->index();
            $table->unsignedBigInteger('tutor_id')->nullable()->index();
            $table->unsignedTinyInteger('month')->index();
            $table->unsignedSmallInteger('year')->index();
            $table->string('roll_no', 50)->nullable();
            $table->string('student_name');
            $table->string('class_name')->nullable();
            $table->json('weeks');
            $table->decimal('academics', 8, 2)->default(0);
            $table->decimal('grand_total', 8, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tutee_noted_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('section_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->unsignedBigInteger('tutor_id')->nullable()->index();
            $table->string('tutor_name')->nullable();
            $table->date('date')->index();
            $table->string('student_name');
            $table->text('remarks')->nullable();
            $table->text('solution_further_step')->nullable();
            $table->string('result')->nullable();
            $table->string('sign')->nullable();
            $table->string('final_status', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutee_noted_students');
        Schema::dropIfExists('student_tutee_entries');
        Schema::dropIfExists('class_wise_tutees');
        Schema::dropIfExists('tutee_criterias');
    }
};
