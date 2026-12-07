<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** status: draft → pending (waiting for the class teacher) → submitted (approved). */
    public function up(): void
    {
        Schema::table('mark_submissions', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('return_note', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mark_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approved_at', 'return_note']);
        });
    }
};
