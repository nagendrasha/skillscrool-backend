<?php

namespace App\Services;

use App\Models\User;
use App\Models\Video;
use App\Models\VideoModerationLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VideoModerationService
{
    public function __construct(
        private readonly R2StorageService $storage
    ) {}

    /**
     * Return moderation queue counts grouped by status.
     *
     * @return array{pending: int, approved: int, rejected: int, removed: int, total: int}
     */
    public function getStats(): array
    {
        $counts = Video::withTrashed()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($counts[Video::STATUS_PENDING] ?? 0);
        $approved = (int) ($counts[Video::STATUS_APPROVED] ?? 0);
        $rejected = (int) ($counts[Video::STATUS_REJECTED] ?? 0);
        $removed = (int) ($counts[Video::STATUS_REMOVED] ?? 0);

        return [
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'removed' => $removed,
            'total' => $pending + $approved + $rejected + $removed,
        ];
    }

    /**
     * List videos for admin moderation with optional filtering and pagination.
     *
     * @param  array{status?: string|null, category_id?: string|null, language?: string|null, search?: string|null, per_page?: int}  $filters
     */
    public function listVideos(array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return Video::withTrashed()
            ->with(['user', 'category'])
            ->when(! empty($filters['status']) && in_array($filters['status'], Video::ALLOWED_STATUSES, true), function ($q) use ($filters): void {
                $q->where('status', $filters['status']);
            })
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', $filters['category_id']))
            ->when(! empty($filters['language']) && in_array($filters['language'], Video::ALLOWED_LANGUAGES, true), function ($q) use ($filters): void {
                $q->where('language', $filters['language']);
            })
            ->when(! empty($filters['search']), function ($q) use ($filters): void {
                $term = trim((string) $filters['search']);
                $q->where('title', 'ilike', '%'.$term.'%');
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Approve a video for public visibility and record a moderation audit log.
     */
    public function approve(Video $video, User $admin): Video
    {
        if ($video->status === Video::STATUS_APPROVED && ! $video->trashed()) {
            throw ValidationException::withMessages([
                'video' => ['This video is already approved.'],
            ]);
        }

        return DB::transaction(function () use ($video, $admin): Video {
            $fromStatus = $video->status;

            if ($video->trashed()) {
                $video->restore();
            }

            $video->status = Video::STATUS_APPROVED;
            $video->rejection_reason = null;
            $video->published_at = now();
            $video->save();

            VideoModerationLog::query()->create([
                'video_id' => $video->id,
                'admin_id' => $admin->id,
                'action' => VideoModerationLog::ACTION_APPROVED,
                'from_status' => $fromStatus,
                'to_status' => Video::STATUS_APPROVED,
                'reason' => null,
            ]);

            return $video->load(['user', 'category', 'moderationLogs.admin']);
        });
    }

    /**
     * Reject a video with a mandatory reason and record a moderation audit log.
     */
    public function reject(Video $video, User $admin, string $reason): Video
    {
        return DB::transaction(function () use ($video, $admin, $reason): Video {
            $fromStatus = $video->status;

            $video->status = Video::STATUS_REJECTED;
            $video->rejection_reason = trim($reason);
            $video->published_at = null;
            $video->save();

            VideoModerationLog::query()->create([
                'video_id' => $video->id,
                'admin_id' => $admin->id,
                'action' => VideoModerationLog::ACTION_REJECTED,
                'from_status' => $fromStatus,
                'to_status' => Video::STATUS_REJECTED,
                'reason' => $video->rejection_reason,
            ]);

            return $video->load(['user', 'category', 'moderationLogs.admin']);
        });
    }

    /**
     * Remove a video from the platform with an optional reason and optional R2 media deletion.
     */
    public function remove(Video $video, User $admin, ?string $reason = null, bool $deleteMedia = false): Video
    {
        $videoKey = $video->video_key;
        $thumbnailKey = $video->thumbnail_key;
        $cleanReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

        $updated = DB::transaction(function () use ($video, $admin, $cleanReason): Video {
            $fromStatus = $video->status;

            $video->status = Video::STATUS_REMOVED;
            $video->rejection_reason = $cleanReason;
            $video->published_at = null;
            $video->save();

            VideoModerationLog::query()->create([
                'video_id' => $video->id,
                'admin_id' => $admin->id,
                'action' => VideoModerationLog::ACTION_REMOVED,
                'from_status' => $fromStatus,
                'to_status' => Video::STATUS_REMOVED,
                'reason' => $cleanReason,
            ]);

            return $video->load(['user', 'category', 'moderationLogs.admin']);
        });

        if ($deleteMedia) {
            $this->storage->delete($videoKey);
            $this->storage->delete($thumbnailKey);
        }

        return $updated;
    }

    /**
     * Retrieve moderation audit history for a specific video.
     *
     * @return Collection<int, VideoModerationLog>
     */
    public function getHistory(Video $video): Collection
    {
        return $video->moderationLogs()->with('admin')->get();
    }
}
