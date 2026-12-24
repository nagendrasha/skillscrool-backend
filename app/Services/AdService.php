<?php

namespace App\Services;

use App\Models\AdEvent;
use App\Models\AdSetting;
use App\Models\User;

class AdService
{
    /**
     * Build the public client-facing AdMob configuration payload.
     * When test_mode is enabled, Google's official test unit IDs are always returned.
     *
     * @return array<string, mixed>
     */
    public function getPublicConfig(): array
    {
        $setting = AdSetting::current();
        $isTest = (bool) $setting->test_mode;

        return [
            'enabled' => (bool) $setting->enabled,
            'test_mode' => $isTest,
            'banner_enabled' => (bool) $setting->banner_enabled,
            'interstitial_enabled' => (bool) $setting->interstitial_enabled,
            'feed_ad_interval' => (int) $setting->feed_ad_interval,
            'interstitial_interval' => (int) $setting->interstitial_interval,
            'units' => [
                'android' => [
                    'banner' => $isTest ? AdSetting::TEST_ANDROID_BANNER : ($setting->android_banner_unit_id ?: AdSetting::TEST_ANDROID_BANNER),
                    'interstitial' => $isTest ? AdSetting::TEST_ANDROID_INTERSTITIAL : ($setting->android_interstitial_unit_id ?: AdSetting::TEST_ANDROID_INTERSTITIAL),
                    'native' => $isTest ? AdSetting::TEST_ANDROID_NATIVE : ($setting->android_native_unit_id ?: AdSetting::TEST_ANDROID_NATIVE),
                ],
                'ios' => [
                    'banner' => $isTest ? AdSetting::TEST_IOS_BANNER : ($setting->ios_banner_unit_id ?: AdSetting::TEST_IOS_BANNER),
                    'interstitial' => $isTest ? AdSetting::TEST_IOS_INTERSTITIAL : ($setting->ios_interstitial_unit_id ?: AdSetting::TEST_IOS_INTERSTITIAL),
                    'native' => $isTest ? AdSetting::TEST_IOS_NATIVE : ($setting->ios_native_unit_id ?: AdSetting::TEST_IOS_NATIVE),
                ],
            ],
            'updated_at' => $setting->updated_at?->toISOString(),
        ];
    }

    /**
     * Update the remote AdMob settings record.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateConfig(array $data, User $admin): AdSetting
    {
        $setting = AdSetting::current();

        $setting->fill(array_intersect_key($data, array_flip([
            'enabled',
            'test_mode',
            'banner_enabled',
            'interstitial_enabled',
            'feed_ad_interval',
            'interstitial_interval',
            'android_banner_unit_id',
            'android_interstitial_unit_id',
            'android_native_unit_id',
            'ios_banner_unit_id',
            'ios_interstitial_unit_id',
            'ios_native_unit_id',
        ])));
        $setting->updated_by = $admin->id;
        $setting->save();

        return $setting;
    }

    /**
     * Record a lightweight ad telemetry event (impression, click, or skip).
     *
     * @param  array{placement: string, event_type: string, platform?: string, ad_unit_id?: string|null}  $data
     */
    public function recordEvent(array $data, ?User $user = null): AdEvent
    {
        return AdEvent::query()->create([
            'user_id' => $user?->id,
            'placement' => $data['placement'],
            'event_type' => $data['event_type'],
            'platform' => $data['platform'] ?? 'android',
            'ad_unit_id' => $data['ad_unit_id'] ?? null,
        ]);
    }

    /**
     * Summarize ad impressions, clicks, skips, and CTR overall and by placement.
     *
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $rows = AdEvent::query()
            ->selectRaw('placement, event_type, COUNT(*) as aggregate')
            ->groupBy('placement', 'event_type')
            ->get();

        $totals = [
            'impressions' => 0,
            'clicks' => 0,
            'skips' => 0,
            'ctr_percent' => 0.0,
        ];

        $byPlacement = [];
        foreach (AdEvent::PLACEMENTS as $placement) {
            $byPlacement[$placement] = [
                'impressions' => 0,
                'clicks' => 0,
                'skips' => 0,
                'ctr_percent' => 0.0,
            ];
        }

        foreach ($rows as $row) {
            $count = (int) $row->aggregate;
            $key = match ($row->event_type) {
                AdEvent::EVENT_IMPRESSION => 'impressions',
                AdEvent::EVENT_CLICK => 'clicks',
                default => 'skips',
            };

            $totals[$key] += $count;
            if (isset($byPlacement[$row->placement])) {
                $byPlacement[$row->placement][$key] += $count;
            }
        }

        $totals['ctr_percent'] = $totals['impressions'] > 0
            ? round(($totals['clicks'] / $totals['impressions']) * 100, 2)
            : 0.0;

        foreach ($byPlacement as $placement => $metrics) {
            $byPlacement[$placement]['ctr_percent'] = $metrics['impressions'] > 0
                ? round(($metrics['clicks'] / $metrics['impressions']) * 100, 2)
                : 0.0;
        }

        return [
            'totals' => $totals,
            'by_placement' => $byPlacement,
        ];
    }
}
