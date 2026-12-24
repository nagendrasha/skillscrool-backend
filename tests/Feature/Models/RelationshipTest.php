<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_uuid_models_and_video_relationships_work_on_database(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $video = Video::query()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Intro to PostgreSQL UUIDs',
            'description' => 'Learn why UUID primary keys matter for mobile-first backends.',
            'video_key' => 'videos/intro-uuids.mp4',
            'thumbnail_key' => 'thumbnails/intro-uuids.jpg',
            'duration_seconds' => 60,
            'language' => Video::LANGUAGE_ENGLISH,
            'status' => Video::STATUS_PENDING,
        ]);

        $this->assertTrue(Str::isUuid($user->id));
        $this->assertTrue(Str::isUuid($category->id));
        $this->assertTrue(Str::isUuid($video->id));

        $this->assertSame($user->id, $video->user->id);
        $this->assertSame($category->id, $video->category->id);
        $this->assertTrue($user->videos->contains($video));
        $this->assertTrue($category->videos->contains($video));
        $this->assertSame(0, $video->fresh()->views_count);
    }
}
