<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSetting extends Model
{
    use HasUuids;

    // Google AdMob official public sample/test unit IDs (safe for development & QA).
    public const TEST_ANDROID_BANNER = 'ca-app-pub-3940256099942544/6300978111';

    public const TEST_ANDROID_INTERSTITIAL = 'ca-app-pub-3940256099942544/1033173712';

    public const TEST_ANDROID_NATIVE = 'ca-app-pub-3940256099942544/2247696110';

    public const TEST_IOS_BANNER = 'ca-app-pub-3940256099942544/2934735716';

    public const TEST_IOS_INTERSTITIAL = 'ca-app-pub-3940256099942544/4411468910';

    public const TEST_IOS_NATIVE = 'ca-app-pub-3940256099942544/3986624511';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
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
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'test_mode' => 'boolean',
            'banner_enabled' => 'boolean',
            'interstitial_enabled' => 'boolean',
            'feed_ad_interval' => 'integer',
            'interstitial_interval' => 'integer',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Return the singleton AdSetting record, creating safe test-mode defaults if absent.
     */
    public static function current(): self
    {
        $existing = static::query()->first();
        if ($existing) {
            return $existing;
        }

        return static::query()->create([
            'enabled' => true,
            'test_mode' => true,
            'banner_enabled' => true,
            'interstitial_enabled' => false,
            'feed_ad_interval' => 4,
            'interstitial_interval' => 8,
            'android_banner_unit_id' => self::TEST_ANDROID_BANNER,
            'android_interstitial_unit_id' => self::TEST_ANDROID_INTERSTITIAL,
            'android_native_unit_id' => self::TEST_ANDROID_NATIVE,
            'ios_banner_unit_id' => self::TEST_IOS_BANNER,
            'ios_interstitial_unit_id' => self::TEST_IOS_INTERSTITIAL,
            'ios_native_unit_id' => self::TEST_IOS_NATIVE,
        ]);
    }
}
