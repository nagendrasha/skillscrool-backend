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
        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedBigInteger('file_size_bytes')->nullable()->after('duration_seconds');
            $table->string('mime_type', 100)->nullable()->after('file_size_bytes');
            $table->string('thumbnail_mime_type', 100)->nullable()->after('mime_type');
            $table->unsignedSmallInteger('width')->nullable()->after('thumbnail_mime_type');
            $table->unsignedSmallInteger('height')->nullable()->after('width');
            $table->timestamp('published_at')->nullable()->index()->after('views_count');
            $table->softDeletes();

            $table->unique('video_key', 'videos_video_key_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropUnique('videos_video_key_unique');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'file_size_bytes',
                'mime_type',
                'thumbnail_mime_type',
                'width',
                'height',
                'published_at',
            ]);
        });
    }
};
