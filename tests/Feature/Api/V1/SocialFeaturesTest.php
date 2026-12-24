<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Video;
use App\Models\VideoComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SocialFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_perform_social_mutations_or_view_private_lists(): void
    {
        $video = Video::factory()->approved()->create();
        $creator = User::factory()->create();
        $comment = VideoComment::query()->create([
            'user_id' => $creator->id,
            'video_id' => $video->id,
            'body' => 'Nice lesson!',
        ]);

        $this->postJson('/api/v1/videos/'.$video->id.'/like')->assertUnauthorized();
        $this->deleteJson('/api/v1/videos/'.$video->id.'/like')->assertUnauthorized();
        $this->postJson('/api/v1/videos/'.$video->id.'/save')->assertUnauthorized();
        $this->deleteJson('/api/v1/videos/'.$video->id.'/save')->assertUnauthorized();
        $this->getJson('/api/v1/saved-videos')->assertUnauthorized();
        $this->postJson('/api/v1/videos/'.$video->id.'/comments', ['body' => 'Hi'])->assertUnauthorized();
        $this->deleteJson('/api/v1/comments/'.$comment->id)->assertUnauthorized();
        $this->postJson('/api/v1/users/'.$creator->id.'/follow')->assertUnauthorized();
        $this->deleteJson('/api/v1/users/'.$creator->id.'/follow')->assertUnauthorized();
        $this->getJson('/api/v1/following-feed')->assertUnauthorized();
    }

    public function test_like_and_unlike_are_idempotent_and_keep_likes_count_accurate(): void
    {
        $user = User::factory()->create();
        $approved = Video::factory()->approved()->create();
        $pending = Video::factory()->create(['status' => Video::STATUS_PENDING]);

        Sanctum::actingAs($user);

        // Cannot like unapproved video
        $this->postJson('/api/v1/videos/'.$pending->id.'/like')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['video']]);

        // Like twice — count must stay 1
        $this->postJson('/api/v1/videos/'.$approved->id.'/like')
            ->assertOk()
            ->assertJsonPath('data.is_liked', true)
            ->assertJsonPath('data.likes_count', 1);

        $this->postJson('/api/v1/videos/'.$approved->id.'/like')
            ->assertOk()
            ->assertJsonPath('data.is_liked', true)
            ->assertJsonPath('data.likes_count', 1);

        // Unlike twice — count must stay 0
        $this->deleteJson('/api/v1/videos/'.$approved->id.'/like')
            ->assertOk()
            ->assertJsonPath('data.is_liked', false)
            ->assertJsonPath('data.likes_count', 0);

        $this->deleteJson('/api/v1/videos/'.$approved->id.'/like')
            ->assertOk()
            ->assertJsonPath('data.is_liked', false)
            ->assertJsonPath('data.likes_count', 0);
    }

    public function test_save_unsave_and_saved_videos_list_work_correctly(): void
    {
        $user = User::factory()->create();
        $videoA = Video::factory()->approved()->create();
        $videoB = Video::factory()->approved()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/videos/'.$videoA->id.'/save')
            ->assertOk()
            ->assertJsonPath('data.is_saved', true)
            ->assertJsonPath('data.saves_count', 1);

        // Duplicate save is idempotent
        $this->postJson('/api/v1/videos/'.$videoA->id.'/save')
            ->assertOk()
            ->assertJsonPath('data.saves_count', 1);

        $this->postJson('/api/v1/videos/'.$videoB->id.'/save')->assertOk();

        $this->getJson('/api/v1/saved-videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.items.0.is_saved', true);

        $this->deleteJson('/api/v1/videos/'.$videoA->id.'/save')
            ->assertOk()
            ->assertJsonPath('data.is_saved', false)
            ->assertJsonPath('data.saves_count', 0);

        $this->getJson('/api/v1/saved-videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);
    }

    public function test_comments_crud_and_delete_permissions(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $video = Video::factory()->approved()->create(['user_id' => $owner->id]);

        // Empty comment rejected
        Sanctum::actingAs($commenter);
        $this->postJson('/api/v1/videos/'.$video->id.'/comments', ['body' => '   '])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['body']]);

        // Create comment
        $createRes = $this->postJson('/api/v1/videos/'.$video->id.'/comments', [
            'body' => 'Super clear explanation!',
        ]);
        $createRes->assertCreated()
            ->assertJsonPath('data.comments_count', 1)
            ->assertJsonPath('data.comment.body', 'Super clear explanation!');

        $commentId = $createRes->json('data.comment.id');

        // Public list shows comment
        $this->getJson('/api/v1/videos/'.$video->id.'/comments')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);

        // Stranger cannot delete
        Sanctum::actingAs($stranger);
        $this->deleteJson('/api/v1/comments/'.$commentId)->assertForbidden();

        // Video owner can delete
        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/comments/'.$commentId)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 0);

        // Admin can delete another comment
        Sanctum::actingAs($commenter);
        $secondId = $this->postJson('/api/v1/videos/'.$video->id.'/comments', [
            'body' => 'Another great tip.',
        ])->assertCreated()->json('data.comment.id');

        Sanctum::actingAs($admin);
        $this->deleteJson('/api/v1/comments/'.$secondId)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 0);

        $this->assertSoftDeleted('video_comments', ['id' => $secondId]);
    }

    public function test_follow_unfollow_profile_stats_and_following_feed(): void
    {
        $viewer = User::factory()->create();
        $creator = User::factory()->create();
        $otherCreator = User::factory()->create();

        $creatorVideo = Video::factory()->approved()->create(['user_id' => $creator->id]);
        Video::factory()->create(['user_id' => $creator->id, 'status' => Video::STATUS_PENDING]);
        Video::factory()->approved()->create(['user_id' => $otherCreator->id]);

        Sanctum::actingAs($viewer);

        // Cannot follow self
        $this->postJson('/api/v1/users/'.$viewer->id.'/follow')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['user']]);

        // Follow idempotently
        $this->postJson('/api/v1/users/'.$creator->id.'/follow')
            ->assertOk()
            ->assertJsonPath('data.is_following', true)
            ->assertJsonPath('data.followers_count', 1);

        $this->postJson('/api/v1/users/'.$creator->id.'/follow')
            ->assertOk()
            ->assertJsonPath('data.followers_count', 1);

        // Public profile reflects counts & is_following
        $this->getJson('/api/v1/users/'.$creator->id.'/profile')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $creator->id,
                        'followers_count' => 1,
                        'following_count' => 0,
                        'videos_count' => 1,
                        'is_following' => true,
                    ],
                ],
            ]);

        // Followers & following lists
        $this->getJson('/api/v1/users/'.$creator->id.'/followers')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $viewer->id);

        $this->getJson('/api/v1/users/'.$viewer->id.'/following')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $creator->id);

        // Following feed returns only approved videos from followed creators
        $this->getJson('/api/v1/following-feed')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $creatorVideo->id)
            ->assertJsonPath('data.items.0.is_following_creator', true);

        // Unfollow removes from following feed
        $this->deleteJson('/api/v1/users/'.$creator->id.'/follow')
            ->assertOk()
            ->assertJsonPath('data.is_following', false)
            ->assertJsonPath('data.followers_count', 0);

        $this->getJson('/api/v1/following-feed')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_public_feed_hydrates_viewer_social_flags_accurately(): void
    {
        $viewer = User::factory()->create();
        $creator = User::factory()->create();
        $video = Video::factory()->approved()->create(['user_id' => $creator->id]);

        // Guest sees all flags false
        $this->getJson('/api/v1/videos')
            ->assertOk()
            ->assertJsonPath('data.items.0.is_liked', false)
            ->assertJsonPath('data.items.0.is_saved', false)
            ->assertJsonPath('data.items.0.is_following_creator', false);

        Sanctum::actingAs($viewer);
        $this->postJson('/api/v1/videos/'.$video->id.'/like')->assertOk();
        $this->postJson('/api/v1/videos/'.$video->id.'/save')->assertOk();
        $this->postJson('/api/v1/users/'.$creator->id.'/follow')->assertOk();

        $this->getJson('/api/v1/videos')
            ->assertOk()
            ->assertJsonPath('data.items.0.likes_count', 1)
            ->assertJsonPath('data.items.0.saves_count', 1)
            ->assertJsonPath('data.items.0.is_liked', true)
            ->assertJsonPath('data.items.0.is_saved', true)
            ->assertJsonPath('data.items.0.is_following_creator', true);
    }
}
