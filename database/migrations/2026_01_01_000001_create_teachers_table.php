<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_with_initials')->nullable();
            $table->string('nic', 12)->unique();
            $table->string('teacher_no', 30)->unique();
            $table->string('phone', 15)->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('role', 10)->default('teacher');
            $table->string('status', 20)->default('not_registered')->index();
            $table->boolean('must_change_password')->default(false);
            $table->string('locale', 2)->default('si');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('teachers');
    }
};
