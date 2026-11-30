<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_education_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('education_level', 20)->nullable();
            $table->string('study_program', 150)->nullable();
            $table->string('institution_name', 180)->nullable();
            $table->string('interest_area', 140)->nullable();
            $table->string('study_goal', 260)->nullable();
            $table->string('target_education_level', 20)->nullable();
            $table->string('destination_scope', 20)->nullable();
            $table->string('preferred_location', 160)->nullable();
            $table->string('funding_preference', 25)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_education_profiles');
    }
};
