<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $userId = User::factory();

        return [
            'user_id' => $userId,
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'video_key' => 'videos/'.Str::uuid().'/'.Str::uuid().'.mp4',
            'thumbnail_key' => 'thumbnails/'.Str::uuid().'/'.Str::uuid().'.jpg',
            'duration_seconds' => fake()->numberBetween(15, 120),
            'file_size_bytes' => fake()->numberBetween(500_000, 15_000_000),
            'mime_type' => 'video/mp4',
            'thumbnail_mime_type' => 'image/jpeg',
            'width' => 1080,
            'height' => 1920,
            'language' => fake()->randomElement(Video::ALLOWED_LANGUAGES),
            'status' => Video::STATUS_PENDING,
            'rejection_reason' => null,
            'views_count' => 0,
            'published_at' => null,
        ];
    }

    /**
     * Indicate that the video is approved and published.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Video::STATUS_APPROVED,
            'published_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    /**
     * Indicate that the video was rejected during moderation.
     */
    public function rejected(string $reason = 'Audio quality is too low.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Video::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the video was removed.
     */
    public function removed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Video::STATUS_REMOVED,
            'published_at' => null,
        ]);
    }
}
