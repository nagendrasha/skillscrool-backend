<?php

namespace Tests\Feature\Api\V1;

use App\Models\AdSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdMonetizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_ads_config_returns_official_test_units_in_test_mode(): void
    {
        $response = $this->getJson('/api/v1/ads/config');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Ad configuration retrieved successfully',
                'data' => [
                    'enabled' => true,
                    'test_mode' => true,
                    'banner_enabled' => true,
                    'feed_ad_interval' => 4,
                    'units' => [
                        'android' => [
                            'banner' => AdSetting::TEST_ANDROID_BANNER,
                            'interstitial' => AdSetting::TEST_ANDROID_INTERSTITIAL,
                            'native' => AdSetting::TEST_ANDROID_NATIVE,
                        ],
                        'ios' => [
                            'banner' => AdSetting::TEST_IOS_BANNER,
                            'interstitial' => AdSetting::TEST_IOS_INTERSTITIAL,
                            'native' => AdSetting::TEST_IOS_NATIVE,
                        ],
                    ],
                ],
            ]);
    }

    public function test_ad_events_can_be_recorded_and_summarized_by_admin(): void
    {
        // Guest impression
        $this->postJson('/api/v1/ads/events', [
            'placement' => 'feed_native',
            'event_type' => 'impression',
            'platform' => 'android',
            'ad_unit_id' => AdSetting::TEST_ANDROID_BANNER,
        ])->assertCreated()->assertJson(['success' => true]);

        // Authenticated user impression + click
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/ads/events', [
            'placement' => 'feed_native',
            'event_type' => 'impression',
            'platform' => 'android',
        ])->assertCreated();

        $this->postJson('/api/v1/ads/events', [
            'placement' => 'feed_native',
            'event_type' => 'click',
            'platform' => 'android',
        ])->assertCreated();

        // Invalid placement rejected
        $this->postJson('/api/v1/ads/events', [
            'placement' => 'popup_spam',
            'event_type' => 'click',
        ])->assertUnprocessable();

        // Non-admin cannot access stats
        $this->getJson('/api/v1/admin/ads/stats')->assertForbidden();

        // Admin sees accurate CTR (1 click / 2 impressions = 50%)
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/v1/admin/ads/stats')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'totals' => [
                        'impressions' => 2,
                        'clicks' => 1,
                        'skips' => 0,
                        'ctr_percent' => 50,
                    ],
                ],
            ]);
    }

    public function test_admin_can_update_remote_ad_config_and_blade_page_works(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        // Standard user blocked
        Sanctum::actingAs($user);
        $this->patchJson('/api/v1/admin/ads/config', ['feed_ad_interval' => 6])
            ->assertForbidden();

        Sanctum::actingAs($admin);

        // Invalid AdMob unit ID format rejected
        $this->patchJson('/api/v1/admin/ads/config', [
            'android_banner_unit_id' => 'not-an-admob-id',
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['android_banner_unit_id']]);

        // Valid production config saved and returned when test_mode = false
        $customBanner = 'ca-app-pub-1234567890123456/1234567890';
        $this->patchJson('/api/v1/admin/ads/config', [
            'enabled' => true,
            'test_mode' => false,
            'feed_ad_interval' => 6,
            'android_banner_unit_id' => $customBanner,
        ])
            ->assertOk()
            ->assertJsonPath('data.test_mode', false)
            ->assertJsonPath('data.feed_ad_interval', 6)
            ->assertJsonPath('data.units.android.banner', $customBanner);

        // Blade admin panel renders and updates cleanly
        $this->actingAs($admin)
            ->get('/admin/ads')
            ->assertOk()
            ->assertSee('Remote AdMob Configuration');

        $this->actingAs($admin)
            ->post('/admin/ads', [
                'enabled' => '1',
                'test_mode' => '1',
                'banner_enabled' => '1',
                'feed_ad_interval' => 5,
                'interstitial_interval' => 10,
                'android_banner_unit_id' => AdSetting::TEST_ANDROID_BANNER,
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/ads/config')
            ->assertOk()
            ->assertJsonPath('data.test_mode', true)
            ->assertJsonPath('data.feed_ad_interval', 5)
            ->assertJsonPath('data.units.android.banner', AdSetting::TEST_ANDROID_BANNER);
    }
}
