<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedBigInteger('likes_count')->default(0)->after('views_count');
            $table->unsignedBigInteger('comments_count')->default(0)->after('likes_count');
            $table->unsignedBigInteger('saves_count')->default(0)->after('comments_count');
        });

        Schema::create('video_likes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('video_id')->constrained('videos')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'video_id'], 'video_likes_user_video_unique');
            $table->index('video_id', 'video_likes_video_id_idx');
        });

        Schema::create('video_saves', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('video_id')->constrained('videos')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'video_id'], 'video_saves_user_video_unique');
            $table->index(['user_id', 'created_at'], 'video_saves_user_created_idx');
        });

        Schema::create('video_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('video_id')->constrained('videos')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['video_id', 'created_at'], 'video_comments_video_created_idx');
        });

        Schema::create('user_follows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('following_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['follower_id', 'following_id'], 'user_follows_pair_unique');
            $table->index('following_id', 'user_follows_following_id_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_follows ADD CONSTRAINT user_follows_no_self_follow CHECK (follower_id <> following_id)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_follows');
        Schema::dropIfExists('video_comments');
        Schema::dropIfExists('video_saves');
        Schema::dropIfExists('video_likes');

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['likes_count', 'comments_count', 'saves_count']);
        });
    }
};
