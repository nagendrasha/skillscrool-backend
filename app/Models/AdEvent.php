<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdEvent extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    public const PLACEMENT_FEED_NATIVE = 'feed_native';

    public const PLACEMENT_FEED_BANNER = 'feed_banner';

    public const PLACEMENT_INTERSTITIAL = 'interstitial';

    public const PLACEMENTS = [
        self::PLACEMENT_FEED_NATIVE,
        self::PLACEMENT_FEED_BANNER,
        self::PLACEMENT_INTERSTITIAL,
    ];

    public const EVENT_IMPRESSION = 'impression';

    public const EVENT_CLICK = 'click';

    public const EVENT_SKIPPED = 'skipped';

    public const EVENT_TYPES = [
        self::EVENT_IMPRESSION,
        self::EVENT_CLICK,
        self::EVENT_SKIPPED,
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'placement',
        'event_type',
        'platform',
        'ad_unit_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
