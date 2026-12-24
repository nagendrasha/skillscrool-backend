<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Video;
use App\Models\VideoModerationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminModerationTest extends TestCase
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

    public function test_unauthenticated_users_cannot_access_admin_moderation_api(): void
    {
        $video = Video::factory()->create();

        $this->getJson('/api/v1/admin/moderation/stats')->assertUnauthorized();
        $this->getJson('/api/v1/admin/videos')->assertUnauthorized();
        $this->getJson('/api/v1/admin/videos/'.$video->id)->assertUnauthorized();
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/approve')->assertUnauthorized();
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/reject', ['reason' => 'Not good'])->assertUnauthorized();
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/remove')->assertUnauthorized();
    }

    public function test_non_admin_and_inactive_admin_cannot_access_admin_moderation_api(): void
    {
        $video = Video::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/moderation/stats')->assertForbidden();
        $this->getJson('/api/v1/admin/videos')->assertForbidden();
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/approve')->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->inactive()->create());
        $this->getJson('/api/v1/admin/moderation/stats')->assertForbidden();
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/approve')->assertForbidden();
    }

    public function test_admin_can_fetch_moderation_stats_and_filter_queue(): void
    {
        Video::factory()->count(2)->create(['status' => Video::STATUS_PENDING]);
        Video::factory()->approved()->count(3)->create();
        Video::factory()->rejected('Bad audio')->create();
        Video::factory()->removed()->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/admin/moderation/stats')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'pending' => 2,
                    'approved' => 3,
                    'rejected' => 1,
                    'removed' => 1,
                    'total' => 7,
                ],
            ]);

        $this->getJson('/api/v1/admin/videos?status=pending')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->getJson('/api/v1/admin/videos/not-a-uuid')
            ->assertNotFound()
            ->assertJson(['success' => false]);
    }

    public function test_admin_can_approve_pending_video_and_it_becomes_public(): void
    {
        $admin = User::factory()->admin()->create();
        $video = Video::factory()->create([
            'status' => Video::STATUS_PENDING,
            'rejection_reason' => null,
            'published_at' => null,
        ]);

        // Not visible publicly before approval
        $this->getJson('/api/v1/videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/admin/videos/'.$video->id.'/approve');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Video approved successfully',
                'data' => [
                    'video' => [
                        'id' => $video->id,
                        'status' => Video::STATUS_APPROVED,
                        'rejection_reason' => null,
                    ],
                ],
            ])
            ->assertJsonPath('data.moderation_logs.0.action', VideoModerationLog::ACTION_APPROVED)
            ->assertJsonPath('data.moderation_logs.0.from_status', Video::STATUS_PENDING)
            ->assertJsonPath('data.moderation_logs.0.to_status', Video::STATUS_APPROVED);

        $this->assertNotNull($video->fresh()->published_at);

        // Approving an already approved video returns 422
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/approve')
            ->assertUnprocessable()
            ->assertJson(['success' => false]);

        // Now visible in the public feed
        $this->getJson('/api/v1/videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $video->id);
    }

    public function test_admin_can_reject_video_with_required_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $video = Video::factory()->approved()->create();

        Sanctum::actingAs($admin);

        // Missing or too-short reason rejected with 422
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/reject', ['reason' => 'No'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['reason']]);

        $response = $this->postJson('/api/v1/admin/videos/'.$video->id.'/reject', [
            'reason' => 'Audio is severely distorted and lacks captions.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Video rejected successfully',
                'data' => [
                    'video' => [
                        'id' => $video->id,
                        'status' => Video::STATUS_REJECTED,
                        'rejection_reason' => 'Audio is severely distorted and lacks captions.',
                        'published_at' => null,
                    ],
                ],
            ])
            ->assertJsonPath('data.moderation_logs.0.action', VideoModerationLog::ACTION_REJECTED)
            ->assertJsonPath('data.moderation_logs.0.from_status', Video::STATUS_APPROVED);

        $this->assertDatabaseHas('video_moderation_logs', [
            'video_id' => $video->id,
            'admin_id' => $admin->id,
            'action' => VideoModerationLog::ACTION_REJECTED,
        ]);

        // Excluded from public feed
        $this->getJson('/api/v1/videos')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0);
    }

    public function test_admin_can_remove_video_and_optionally_delete_r2_media(): void
    {
        $admin = User::factory()->admin()->create();
        $videoKey = 'videos/'.Str::uuid().'/'.Str::uuid().'.mp4';
        $thumbKey = 'thumbnails/'.Str::uuid().'/'.Str::uuid().'.jpg';
        Storage::disk('r2')->put($videoKey, 'bytes');
        Storage::disk('r2')->put($thumbKey, 'thumb');

        $video = Video::factory()->approved()->create([
            'video_key' => $videoKey,
            'thumbnail_key' => $thumbKey,
        ]);

        Sanctum::actingAs($admin);

        // Remove while retaining R2 files for audit
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/remove', [
            'reason' => 'Copyright takedown notice',
            'delete_media' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.video.status', Video::STATUS_REMOVED)
            ->assertJsonPath('data.video.rejection_reason', 'Copyright takedown notice');

        Storage::disk('r2')->assertExists($videoKey);
        Storage::disk('r2')->assertExists($thumbKey);

        // Remove again with delete_media = true cleans R2 objects
        $this->postJson('/api/v1/admin/videos/'.$video->id.'/remove', [
            'reason' => 'Purging media after takedown verification',
            'delete_media' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.video.status', Video::STATUS_REMOVED);

        Storage::disk('r2')->assertMissing($videoKey);
        Storage::disk('r2')->assertMissing($thumbKey);

        $this->getJson('/api/v1/admin/videos/'.$video->id)
            ->assertOk()
            ->assertJsonCount(2, 'data.moderation_logs');
    }

    public function test_blade_admin_dashboard_auth_and_moderation_actions(): void
    {
        $admin = User::factory()->admin()->create(['password' => bcrypt('AdminPass123!')]);
        $user = User::factory()->create();
        $video = Video::factory()->create([
            'title' => 'Blade Moderation Sample',
            'status' => Video::STATUS_PENDING,
        ]);

        // Guest redirected to admin login
        $this->get('/admin/videos')->assertRedirect('/admin/login');

        // Non-admin rejected from admin login & dashboard
        $this->actingAs($user)->get('/admin/videos')->assertForbidden();
        $this->post('/logout');

        // Admin signs in and accesses dashboard
        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminPass123!',
        ])->assertRedirect('/admin/videos');

        $this->get('/admin/videos')
            ->assertOk()
            ->assertSee('Blade Moderation Sample');

        $this->post('/admin/videos/'.$video->id.'/approve')
            ->assertRedirect();
        $this->assertSame(Video::STATUS_APPROVED, $video->fresh()->status);

        $this->post('/admin/videos/'.$video->id.'/reject', [
            'reason' => 'Rejected via Blade dashboard.',
        ])->assertRedirect();
        $this->assertSame(Video::STATUS_REJECTED, $video->fresh()->status);

        $this->post('/admin/videos/'.$video->id.'/remove', [
            'reason' => 'Removed via Blade dashboard.',
        ])->assertRedirect();
        $this->assertSame(Video::STATUS_REMOVED, $video->fresh()->status);
    }

    public function test_create_admin_console_command_creates_admin_user(): void
    {
        $this->artisan('skillscroll:create-admin', [
            '--name' => 'Console Admin',
            '--username' => 'console_admin',
            '--email' => 'console-admin@skillscroll.test',
            '--password' => 'StrongPass99!',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'console-admin@skillscroll.test',
            'username' => 'console_admin',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }
}
