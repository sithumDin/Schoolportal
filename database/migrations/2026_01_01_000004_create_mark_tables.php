<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('term_id')->constrained();
            $table->decimal('mark', 5, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->foreignId('entered_by')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'subject_id', 'term_id']);
            $table->index(['class_id', 'term_id', 'subject_id']);
        });

        Schema::create('mark_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('draft');
            $table->foreignId('submitted_by')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['class_id', 'subject_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mark_submissions');
        Schema::dropIfExists('marks');
    }
};
