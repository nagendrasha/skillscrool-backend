<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use App\Services\R2StorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'skillscroll.video.disk' => 'r2',
            'filesystems.disks.r2.url' => 'https://cdn.skillscroll.test',
        ]);
        Storage::fake('r2');
    }

    public function test_unauthenticated_users_cannot_access_protected_video_endpoints(): void
    {
        $video = Video::factory()->create();

        $this->postJson('/api/v1/videos/upload-url')->assertUnauthorized();
        $this->postJson('/api/v1/videos')->assertUnauthorized();
        $this->postJson('/api/v1/videos/direct-upload')->assertUnauthorized();
        $this->getJson('/api/v1/my-videos')->assertUnauthorized();
        $this->patchJson('/api/v1/videos/'.$video->id)->assertUnauthorized();
        $this->deleteJson('/api/v1/videos/'.$video->id)->assertUnauthorized();
    }

    public function test_authenticated_user_can_generate_presigned_r2_upload_urls(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->partialMock(R2StorageService::class, function (MockInterface $mock) use ($user): void {
            $mock->shouldReceive('createPresignedUploadUrl')
                ->twice()
                ->andReturnUsing(function (string $key, string $contentType) use ($user): array {
                    $this->assertStringContainsString("/{$user->id}/", $key);

                    return [
                        'key' => $key,
                        'method' => 'PUT',
                        'url' => 'https://r2.cloudflarestorage.test/presigned/'.$key,
                        'headers' => ['Content-Type' => $contentType],
                        'expires_at' => now()->addMinutes(15)->toISOString(),
                    ];
                });
        });

        $response = $this->postJson('/api/v1/videos/upload-url', [
            'content_type' => 'video/mp4',
            'file_size_bytes' => 10_485_760,
            'thumbnail_content_type' => 'image/jpeg',
            'thumbnail_size_bytes' => 256_000,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Presigned upload URL generated successfully',
                'data' => [
                    'video' => [
                        'method' => 'PUT',
                    ],
                    'thumbnail' => [
                        'method' => 'PUT',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'video' => ['key', 'method', 'url', 'headers', 'expires_at'],
                    'thumbnail' => ['key', 'method', 'url', 'headers', 'expires_at'],
                ],
            ]);
    }

    public function test_upload_url_rejects_unsupported_mime_and_oversized_file(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/videos/upload-url', [
            'content_type' => 'application/x-msdownload',
            'file_size_bytes' => 999_999_999,
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['content_type', 'file_size_bytes']]);
    }

    public function test_user_can_register_video_metadata_after_r2_upload_with_safe_defaults(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create(['is_active' => true]);
        Sanctum::actingAs($user);

        $videoKey = 'videos/'.$user->id.'/'.Str::uuid().'.mp4';
        $thumbnailKey = 'thumbnails/'.$user->id.'/'.Str::uuid().'.jpg';
        Storage::disk('r2')->put($videoKey, 'fake-video-bytes');
        Storage::disk('r2')->put($thumbnailKey, 'fake-image-bytes');

        $response = $this->postJson('/api/v1/videos', [
            'category_id' => $category->id,
            'title' => 'Master Git Rebase in 60 Seconds',
            'description' => 'Fast practical guide for Android developers.',
            'video_key' => $videoKey,
            'thumbnail_key' => $thumbnailKey,
            'duration_seconds' => 60,
            'file_size_bytes' => 5_242_880,
            'mime_type' => 'video/mp4',
            'thumbnail_mime_type' => 'image/jpeg',
            'width' => 1080,
            'height' => 1920,
            'language' => Video::LANGUAGE_ENGLISH,
            // Attempted spoofing must be ignored
            'user_id' => $otherUser->id,
            'status' => Video::STATUS_APPROVED,
            'views_count' => 99999,
        ]);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Video created and submitted for review',
                'data' => [
                    'video' => [
                        'title' => 'Master Git Rebase in 60 Seconds',
                        'video_key' => $videoKey,
                        'video_url' => 'https://cdn.skillscroll.test/'.$videoKey,
                        'thumbnail_key' => $thumbnailKey,
                        'thumbnail_url' => 'https://cdn.skillscroll.test/'.$thumbnailKey,
                        'duration_seconds' => 60,
                        'width' => 1080,
                        'height' => 1920,
                        'language' => Video::LANGUAGE_ENGLISH,
                        'status' => Video::STATUS_PENDING,
                        'views_count' => 0,
                        'creator' => ['id' => $user->id],
                        'category' => ['id' => $category->id],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('videos', [
            'id' => $response->json('data.video.id'),
            'user_id' => $user->id,
            'status' => Video::STATUS_PENDING,
            'views_count' => 0,
            'video_key' => $videoKey,
        ]);
    }

    public function test_store_video_rejects_missing_r2_object_cross_user_key_and_inactive_category(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $activeCategory = Category::factory()->create(['is_active' => true]);
        $inactiveCategory = Category::factory()->inactive()->create();
        Sanctum::actingAs($user);

        // Missing object in R2
        $missingKey = 'videos/'.$user->id.'/'.Str::uuid().'.mp4';
        $this->postJson('/api/v1/videos', [
            'category_id' => $activeCategory->id,
            'title' => 'Missing Upload Video',
            'video_key' => $missingKey,
            'duration_seconds' => 45,
            'language' => Video::LANGUAGE_HINDI,
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['video_key']]);

        // Cross-user key & inactive category
        $otherKey = 'videos/'.$otherUser->id.'/'.Str::uuid().'.mp4';
        Storage::disk('r2')->put($otherKey, 'other-user-bytes');
        $this->postJson('/api/v1/videos', [
            'category_id' => $inactiveCategory->id,
            'title' => 'Hijack Attempt',
            'video_key' => $otherKey,
            'duration_seconds' => 45,
            'language' => Video::LANGUAGE_HINGLISH,
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['category_id', 'video_key']]);
    }

    public function test_user_can_direct_upload_video_and_thumbnail_to_r2(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['is_active' => true]);
        Sanctum::actingAs($user);

        $videoFile = UploadedFile::fake()->create('lesson.mp4', 1024, 'video/mp4');
        $thumbnailFile = UploadedFile::fake()->create('thumb.jpg', 100, 'image/jpeg');

        $response = $this->post('/api/v1/videos/direct-upload', [
            'video' => $videoFile,
            'thumbnail' => $thumbnailFile,
            'category_id' => $category->id,
            'title' => 'Direct Upload Demo',
            'description' => 'Uploaded via multipart API.',
            'duration_seconds' => 75,
            'width' => 1080,
            'height' => 1920,
            'language' => Video::LANGUAGE_HINGLISH,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'video' => [
                        'title' => 'Direct Upload Demo',
                        'status' => Video::STATUS_PENDING,
                        'mime_type' => 'video/mp4',
                        'thumbnail_mime_type' => 'image/jpeg',
                    ],
                ],
            ]);

        $videoKey = $response->json('data.video.video_key');
        $thumbnailKey = $response->json('data.video.thumbnail_key');

        Storage::disk('r2')->assertExists($videoKey);
        Storage::disk('r2')->assertExists($thumbnailKey);
    }

    public function test_public_videos_endpoint_lists_only_approved_videos_with_filters(): void
    {
        $tech = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $finance = Category::factory()->create(['name' => 'Finance', 'slug' => 'finance']);

        $approvedTech = Video::factory()->approved()->create([
            'category_id' => $tech->id,
            'title' => 'Laravel Queues Explained',
            'language' => Video::LANGUAGE_ENGLISH,
        ]);
        Video::factory()->approved()->create([
            'category_id' => $finance->id,
            'title' => 'SIP Investing Basics',
            'language' => Video::LANGUAGE_HINDI,
        ]);
        Video::factory()->create([
            'category_id' => $tech->id,
            'title' => 'Pending Tech Draft',
            'language' => Video::LANGUAGE_ENGLISH,
        ]);

        $allResponse = $this->getJson('/api/v1/videos');
        $allResponse->assertOk()->assertJsonPath('data.pagination.total', 2);

        $filteredResponse = $this->getJson('/api/v1/videos?category_slug=technology&language=English&search=Queues');
        $filteredResponse->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $approvedTech->id);
    }

    public function test_my_videos_returns_only_authenticated_users_videos(): void
    {
        $creator = User::factory()->create();
        $other = User::factory()->create();

        Video::factory()->create(['user_id' => $creator->id, 'status' => Video::STATUS_PENDING]);
        Video::factory()->approved()->create(['user_id' => $creator->id]);
        Video::factory()->rejected('Blurry video')->create(['user_id' => $creator->id]);
        Video::factory()->approved()->create(['user_id' => $other->id]);

        Sanctum::actingAs($creator);

        $this->getJson('/api/v1/my-videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3);

        $this->getJson('/api/v1/my-videos?status=rejected')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.rejection_reason', 'Blurry video');
    }

    public function test_show_video_enforces_visibility_policy_and_uuid_constraint(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $approved = Video::factory()->approved()->create(['user_id' => $owner->id]);
        $pending = Video::factory()->rejected('Needs captions')->create(['user_id' => $owner->id]);

        // Approved video is public and does not expose rejection_reason
        $this->getJson('/api/v1/videos/'.$approved->id)
            ->assertOk()
            ->assertJsonPath('data.video.id', $approved->id)
            ->assertJsonMissingPath('data.video.rejection_reason');

        // Unapproved video denied to guest and stranger
        $this->getJson('/api/v1/videos/'.$pending->id)->assertForbidden();

        Sanctum::actingAs($stranger);
        $this->getJson('/api/v1/videos/'.$pending->id)->assertForbidden();

        // Owner and admin can view unapproved video including rejection_reason
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/videos/'.$pending->id)
            ->assertOk()
            ->assertJsonPath('data.video.rejection_reason', 'Needs captions');

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/videos/'.$pending->id)
            ->assertOk()
            ->assertJsonPath('data.video.rejection_reason', 'Needs captions');

        // Invalid UUID returns clean 404 JSON instead of PostgreSQL 500
        $this->getJson('/api/v1/videos/not-a-valid-uuid')
            ->assertNotFound()
            ->assertJson(['success' => false]);
    }

    public function test_owner_can_update_and_delete_video_while_non_owner_is_forbidden(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $newCategory = Category::factory()->create(['is_active' => true]);

        $videoKey = 'videos/'.$owner->id.'/'.Str::uuid().'.mp4';
        $thumbKey = 'thumbnails/'.$owner->id.'/'.Str::uuid().'.jpg';
        Storage::disk('r2')->put($videoKey, 'video-bytes');
        Storage::disk('r2')->put($thumbKey, 'thumb-bytes');

        $video = Video::factory()->create([
            'user_id' => $owner->id,
            'video_key' => $videoKey,
            'thumbnail_key' => $thumbKey,
            'title' => 'Original Title',
            'status' => Video::STATUS_PENDING,
        ]);

        // Stranger cannot update or delete
        Sanctum::actingAs($stranger);
        $this->patchJson('/api/v1/videos/'.$video->id, ['title' => 'Hacked'])->assertForbidden();
        $this->deleteJson('/api/v1/videos/'.$video->id)->assertForbidden();

        // Owner can update allowed metadata only (cannot self-approve or alter views)
        Sanctum::actingAs($owner);
        $this->patchJson('/api/v1/videos/'.$video->id, [
            'title' => 'Updated Title',
            'category_id' => $newCategory->id,
            'status' => Video::STATUS_APPROVED,
            'views_count' => 5000,
        ])
            ->assertOk()
            ->assertJsonPath('data.video.title', 'Updated Title')
            ->assertJsonPath('data.video.category.id', $newCategory->id)
            ->assertJsonPath('data.video.status', Video::STATUS_PENDING)
            ->assertJsonPath('data.video.views_count', 0);

        // Owner delete soft-deletes DB record, marks removed, and cleans R2 objects
        $this->deleteJson('/api/v1/videos/'.$video->id)
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Video deleted successfully',
            ]);

        $this->assertSoftDeleted('videos', [
            'id' => $video->id,
            'status' => Video::STATUS_REMOVED,
        ]);
        Storage::disk('r2')->assertMissing($videoKey);
        Storage::disk('r2')->assertMissing($thumbKey);
    }
}
