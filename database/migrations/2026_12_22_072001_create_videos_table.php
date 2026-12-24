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
        Schema::create('videos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('video_key');
            $table->string('thumbnail_key')->nullable();
            $table->unsignedInteger('duration_seconds');
            $table->enum('language', ['Hindi', 'English', 'Hinglish'])->index();
            $table->enum('status', ['pending', 'approved', 'rejected', 'removed'])->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'category_id', 'created_at'], 'videos_status_category_created_idx');
            $table->index(['user_id', 'status'], 'videos_user_status_idx');
            $table->index(['status', 'language'], 'videos_status_language_idx');
            $table->index('category_id', 'videos_category_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
