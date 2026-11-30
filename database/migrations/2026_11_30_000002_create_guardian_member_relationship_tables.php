<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_link_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guardian_member_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'revoked'])->default('pending');
            $table->boolean('can_view_profile')->default(false);
            $table->boolean('can_view_progress')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['guardian_id', 'member_id'], 'guardian_member_pair_unique');
            $table->index(['guardian_id', 'status'], 'guardian_links_guardian_status_idx');
            $table->index(['member_id', 'status'], 'guardian_links_member_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_member_links');
        Schema::dropIfExists('guardian_link_codes');
    }
};
