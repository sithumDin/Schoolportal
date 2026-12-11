<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('admission_no', 20)->unique();
            $table->string('name');
            $table->string('name_with_initials');
            $table->string('gender', 1);
            $table->date('date_of_birth')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('phone', 15)->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('religion', 20)->nullable();
            $table->string('status', 10)->default('active')->index();
            $table->timestamps();
        });

        // One row per stay in a class. A mid-year transfer closes one row (left_on)
        // and opens another; EnrolmentService keeps only one row open per year.
        Schema::create('class_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('index_in_class')->nullable();
            $table->date('joined_on');
            $table->date('left_on')->nullable(); // last day in the class
            $table->timestamps();
            $table->unique(['class_id', 'student_id', 'joined_on']);
            $table->index(['student_id', 'academic_year_id']);
        });

        Schema::create('student_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'subject_id', 'academic_year_id']);
        });
    }

    public function down(): void
    {
        foreach (['student_subjects', 'class_student', 'students'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
