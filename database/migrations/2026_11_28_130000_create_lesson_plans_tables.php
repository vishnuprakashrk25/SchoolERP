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
        // 1. Lesson Plans Table
        if (!Schema::hasTable('lesson_plans')) {
            Schema::create('lesson_plans', function (Blueprint $table) {
                $table->id();
                
                // Teacher / Staff relation
                $table->unsignedBigInteger('teacher_id')->nullable();
                $table->string('teacher_name')->nullable();
                
                // Section 1: General & Curriculum Info
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('subject_name')->nullable();
                $table->string('title');
                $table->date('date')->nullable();
                $table->unsignedBigInteger('class_id')->nullable();
                $table->string('class_name')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('section_name')->nullable();
                $table->string('chapter_number')->nullable();
                $table->string('page_numbers')->nullable();
                $table->integer('no_of_periods')->default(1);

                // Section 2: Pedagogical Content
                $table->text('objectives')->nullable();
                $table->text('introductory_activities')->nullable();
                $table->text('teaching_aids_activities')->nullable();

                // Status & Approval Workflow
                // Values: 'Draft', 'Under Review', 'Approved', 'Revision Needed', 'Rejected'
                $table->string('status', 50)->default('Draft');
                $table->text('status_remarks')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('teacher_id')->references('id')->on('staff')->nullOnDelete();
                $table->foreign('subject_id')->references('id')->on('subjects')->nullOnDelete();
                $table->foreign('class_id')->references('id')->on('classes')->nullOnDelete();
                $table->foreign('section_id')->references('id')->on('sections')->nullOnDelete();
                $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        // 2. Weekly Execution Schedule Table (Monday - Saturday)
        if (!Schema::hasTable('lesson_plan_schedules')) {
            Schema::create('lesson_plan_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lesson_plan_id');
                // 'Class Assignment' or 'Home Assignment'
                $table->string('assignment_type', 100);
                $table->text('monday')->nullable();
                $table->text('tuesday')->nullable();
                $table->text('wednesday')->nullable();
                $table->text('thursday')->nullable();
                $table->text('friday')->nullable();
                $table->text('saturday')->nullable();
                $table->timestamps();

                $table->foreign('lesson_plan_id')->references('id')->on('lesson_plans')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_schedules');
        Schema::dropIfExists('lesson_plans');
    }
};
