<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserFollow;
use App\Models\Video;
use App\Models\VideoLike;
use App\Models\VideoSave;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class VideoService
{
    public function __construct(
        private readonly R2StorageService $storage
    ) {}

    /**
     * Generate presigned Cloudflare R2 PUT URLs for video (and optional thumbnail) uploads.
     *
     * @param  array{content_type: string, file_size_bytes: int, thumbnail_content_type?: string|null, thumbnail_size_bytes?: int|null}  $data
     * @return array{video: array<string, mixed>, thumbnail: array<string, mixed>|null}
     */
    public function createUploadUrls(User $user, array $data): array
    {
        $videoKey = $this->storage->generateVideoKey($user->id, $data['content_type']);
        $videoUpload = $this->storage->createPresignedUploadUrl($videoKey, $data['content_type']);

        $thumbnailUpload = null;
        if (! empty($data['thumbnail_content_type'])) {
            $thumbnailKey = $this->storage->generateThumbnailKey($user->id, $data['thumbnail_content_type']);
            $thumbnailUpload = $this->storage->createPresignedUploadUrl($thumbnailKey, $data['thumbnail_content_type']);
        }

        return [
            'video' => $videoUpload,
            'thumbnail' => $thumbnailUpload,
        ];
    }

    /**
     * Register video metadata in PostgreSQL after the mobile client finishes uploading to R2.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromUploadedMedia(User $user, array $data): Video
    {
        if (! $this->storage->exists($data['video_key'])) {
            throw ValidationException::withMessages([
                'video_key' => ['The specified video object was not found in Cloudflare R2 storage.'],
            ]);
        }

        if (! empty($data['thumbnail_key']) && ! $this->storage->exists($data['thumbnail_key'])) {
            throw ValidationException::withMessages([
                'thumbnail_key' => ['The specified thumbnail object was not found in Cloudflare R2 storage.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data): Video {
            $video = new Video([
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'video_key' => $data['video_key'],
                'thumbnail_key' => $data['thumbnail_key'] ?? null,
                'duration_seconds' => $data['duration_seconds'],
                'file_size_bytes' => $data['file_size_bytes'] ?? null,
                'mime_type' => $data['mime_type'] ?? null,
                'thumbnail_mime_type' => $data['thumbnail_mime_type'] ?? null,
                'width' => $data['width'] ?? null,
                'height' => $data['height'] ?? null,
                'language' => $data['language'],
            ]);

            // Always enforce ownership and moderation defaults server-side.
            $video->user_id = $user->id;
            $video->status = Video::STATUS_PENDING;
            $video->rejection_reason = null;
            $video->views_count = 0;
            $video->published_at = null;
            $video->save();

            return $video->load(['user', 'category']);
        });
    }

    /**
     * Handle direct multipart upload through the API into Cloudflare R2 and persist metadata.
     * Cleans up uploaded R2 objects if the database transaction fails.
     *
     * @param  array<string, mixed>  $data
     */
    public function directUpload(User $user, array $data, UploadedFile $videoFile, ?UploadedFile $thumbnailFile = null): Video
    {
        $videoMime = $videoFile->getMimeType() ?: 'video/mp4';
        $videoKey = $this->storage->generateVideoKey($user->id, $videoMime);
        $this->storage->uploadFile($videoFile, $videoKey);

        $thumbnailKey = null;
        $thumbnailMime = null;
        if ($thumbnailFile) {
            $thumbnailMime = $thumbnailFile->getMimeType() ?: 'image/jpeg';
            $thumbnailKey = $this->storage->generateThumbnailKey($user->id, $thumbnailMime);
            try {
                $this->storage->uploadFile($thumbnailFile, $thumbnailKey);
            } catch (Throwable $e) {
                $this->storage->delete($videoKey);
                throw $e;
            }
        }

        try {
            return DB::transaction(function () use ($user, $data, $videoFile, $videoKey, $videoMime, $thumbnailKey, $thumbnailMime): Video {
                $video = new Video([
                    'category_id' => $data['category_id'],
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'video_key' => $videoKey,
                    'thumbnail_key' => $thumbnailKey,
                    'duration_seconds' => $data['duration_seconds'],
                    'file_size_bytes' => $videoFile->getSize(),
                    'mime_type' => $videoMime,
                    'thumbnail_mime_type' => $thumbnailMime,
                    'width' => $data['width'] ?? null,
                    'height' => $data['height'] ?? null,
                    'language' => $data['language'],
                ]);

                $video->user_id = $user->id;
                $video->status = Video::STATUS_PENDING;
                $video->rejection_reason = null;
                $video->views_count = 0;
                $video->published_at = null;
                $video->save();

                return $video->load(['user', 'category']);
            });
        } catch (Throwable $e) {
            $this->storage->delete($videoKey);
            $this->storage->delete($thumbnailKey);
            throw $e;
        }
    }

    /**
     * List approved public videos with optional category, language, and search filters.
     *
     * @param  array{category_id?: string|null, category_slug?: string|null, language?: string|null, search?: string|null, per_page?: int}  $filters
     */
    public function listPublicVideos(array $filters, ?User $viewer = null): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        $paginator = Video::query()
            ->with(['user', 'category'])
            ->approved()
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', $filters['category_id']))
            ->when(! empty($filters['category_slug']), function ($q) use ($filters): void {
                $q->whereHas('category', fn ($cq) => $cq->where('slug', $filters['category_slug']));
            })
            ->when(! empty($filters['language']), fn ($q) => $q->where('language', $filters['language']))
            ->when(! empty($filters['search']), function ($q) use ($filters): void {
                $term = trim((string) $filters['search']);
                $q->where('title', 'ilike', '%'.$term.'%');
            })
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $this->attachViewerState($paginator->getCollection(), $viewer);

        return $paginator;
    }

    /**
     * Batch-attach viewer engagement flags (is_liked, is_saved, is_following_creator)
     * without introducing N+1 queries.
     *
     * @param  Collection<int, Video>  $videos
     */
    public function attachViewerState(Collection $videos, ?User $viewer): void
    {
        if ($videos->isEmpty()) {
            return;
        }

        if (! $viewer) {
            foreach ($videos as $video) {
                $video->setAttribute('is_liked', false);
                $video->setAttribute('is_saved', false);
                $video->setAttribute('is_following_creator', false);
            }

            return;
        }

        $videoIds = $videos->pluck('id')->all();
        $creatorIds = $videos->pluck('user_id')->unique()->values()->all();

        $likedIds = VideoLike::query()
            ->where('user_id', $viewer->id)
            ->whereIn('video_id', $videoIds)
            ->pluck('video_id')
            ->flip();

        $savedIds = VideoSave::query()
            ->where('user_id', $viewer->id)
            ->whereIn('video_id', $videoIds)
            ->pluck('video_id')
            ->flip();

        $followingIds = UserFollow::query()
            ->where('follower_id', $viewer->id)
            ->whereIn('following_id', $creatorIds)
            ->pluck('following_id')
            ->flip();

        foreach ($videos as $video) {
            $video->setAttribute('is_liked', $likedIds->has($video->id));
            $video->setAttribute('is_saved', $savedIds->has($video->id));
            $video->setAttribute('is_following_creator', $followingIds->has($video->user_id));
        }
    }

    /**
     * List videos owned by the authenticated creator.
     *
     * @param  array{status?: string|null, per_page?: int}  $filters
     */
    public function listUserVideos(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return Video::query()
            ->with(['user', 'category'])
            ->ownedBy($user)
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Update editable metadata for a video owned by the user (or admin).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(Video $video, array $data): Video
    {
        if (array_key_exists('thumbnail_key', $data) && $data['thumbnail_key'] !== null && $data['thumbnail_key'] !== $video->thumbnail_key) {
            if (! $this->storage->exists($data['thumbnail_key'])) {
                throw ValidationException::withMessages([
                    'thumbnail_key' => ['The specified thumbnail object was not found in Cloudflare R2 storage.'],
                ]);
            }
        }

        $oldThumbnailKey = $video->thumbnail_key;
        $newThumbnailKey = $data['thumbnail_key'] ?? $oldThumbnailKey;

        $video->fill(array_intersect_key($data, array_flip([
            'category_id',
            'title',
            'description',
            'language',
            'thumbnail_key',
            'thumbnail_mime_type',
        ])));
        $video->save();

        if ($oldThumbnailKey && $newThumbnailKey !== $oldThumbnailKey) {
            $this->storage->delete($oldThumbnailKey);
        }

        return $video->load(['user', 'category']);
    }

    /**
     * Soft-delete a video, mark it as removed, and clean up associated R2 objects.
     */
    public function deleteVideo(Video $video): void
    {
        $videoKey = $video->video_key;
        $thumbnailKey = $video->thumbnail_key;

        DB::transaction(function () use ($video): void {
            $video->status = Video::STATUS_REMOVED;
            $video->save();
            $video->delete();
        });

        $this->storage->delete($videoKey);
        $this->storage->delete($thumbnailKey);
    }
}
