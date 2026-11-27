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
        // 1. Book Categories
        if (!Schema::hasTable('book_categories')) {
            Schema::create('book_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. Library Subjects
        if (!Schema::hasTable('library_subjects')) {
            Schema::create('library_subjects', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('subject_code')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('category_id')->references('id')->on('book_categories')->onDelete('set null');
            });
        }

        // 3. Books
        if (!Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->unsignedBigInteger('category_id')->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('book_no')->nullable();
                $table->string('isbn_no')->nullable();
                $table->string('publisher_name')->nullable();
                $table->string('author_name')->nullable();
                $table->string('rack_number')->nullable();
                $table->integer('quantity')->default(1);
                $table->integer('available_quantity')->default(1);
                $table->decimal('book_price', 10, 2)->default(0.00);
                $table->text('description')->nullable();
                $table->string('cover_photo')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('category_id')->references('id')->on('book_categories')->onDelete('set null');
                $table->foreign('subject_id')->references('id')->on('library_subjects')->onDelete('set null');
            });
        }

        // 4. Library Members
        if (!Schema::hasTable('library_members')) {
            Schema::create('library_members', function (Blueprint $table) {
                $table->id();
                $table->string('member_type', 50)->default('Student'); // Student, Staff, Teacher, Admin
                $table->string('member_id', 100)->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('student_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                $table->foreign('student_id')->references('id')->on('students')->nullOnDelete();
                $table->foreign('staff_id')->references('id')->on('staff')->nullOnDelete();
            });
        }

        // 5. Book Issues (Issue / Return / All Issued Books)
        if (!Schema::hasTable('book_issues')) {
            Schema::create('book_issues', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('library_member_id');
                $table->unsignedBigInteger('book_id');
                $table->date('issue_date');
                $table->date('due_date'); // Return date deadline
                $table->date('return_date')->nullable(); // Actual returned date
                $table->string('status', 50)->default('issued'); // issued, returned, overdue
                $table->text('note')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('library_member_id')->references('id')->on('library_members')->onDelete('cascade');
                $table->foreign('book_id')->references('id')->on('books')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('library_members');
        Schema::dropIfExists('books');
        Schema::dropIfExists('library_subjects');
        Schema::dropIfExists('book_categories');
    }
};
