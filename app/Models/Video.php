<?php

namespace App\Models;

use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REMOVED = 'removed';

    public const ALLOWED_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_REMOVED,
    ];

    public const LANGUAGE_HINDI = 'Hindi';

    public const LANGUAGE_ENGLISH = 'English';

    public const LANGUAGE_HINGLISH = 'Hinglish';

    public const ALLOWED_LANGUAGES = [
        self::LANGUAGE_HINDI,
        self::LANGUAGE_ENGLISH,
        self::LANGUAGE_HINGLISH,
    ];

    /**
     * The data type of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model's ID is auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'views_count' => 0,
        'likes_count' => 0,
        'comments_count' => 0,
        'saves_count' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'video_key',
        'thumbnail_key',
        'duration_seconds',
        'file_size_bytes',
        'mime_type',
        'thumbnail_mime_type',
        'width',
        'height',
        'language',
        'status',
        'rejection_reason',
        'views_count',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'file_size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'views_count' => 'integer',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'saves_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Creator who owns this video.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Category this video belongs to.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Moderation audit trail for this video.
     */
    public function moderationLogs(): HasMany
    {
        return $this->hasMany(VideoModerationLog::class)->orderByDesc('created_at');
    }

    /**
     * Likes on this video.
     */
    public function likes(): HasMany
    {
        return $this->hasMany(VideoLike::class);
    }

    /**
     * Saves (bookmarks) on this video.
     */
    public function saves(): HasMany
    {
        return $this->hasMany(VideoSave::class);
    }

    /**
     * Comments on this video.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(VideoComment::class);
    }

    /**
     * Scope a query to only include approved videos.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Scope a query to only include videos owned by a given user.
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
