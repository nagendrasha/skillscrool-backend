<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserFollow;
use App\Models\Video;
use App\Models\VideoComment;
use App\Models\VideoLike;
use App\Models\VideoSave;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SocialService
{
    public function __construct(
        private readonly VideoService $videoService
    ) {}

    /**
     * Idempotently like an approved video and keep likes_count consistent.
     *
     * @return array{is_liked: bool, likes_count: int}
     */
    public function likeVideo(User $user, Video $video): array
    {
        $this->ensureApproved($video);

        return DB::transaction(function () use ($user, $video): array {
            $lockedVideo = Video::query()->whereKey($video->id)->lockForUpdate()->firstOrFail();

            $created = VideoLike::query()->firstOrCreate([
                'user_id' => $user->id,
                'video_id' => $lockedVideo->id,
            ]);

            if ($created->wasRecentlyCreated) {
                $lockedVideo->increment('likes_count');
                $lockedVideo->refresh();
            }

            return [
                'is_liked' => true,
                'likes_count' => (int) $lockedVideo->likes_count,
            ];
        });
    }

    /**
     * Idempotently unlike a video and keep likes_count non-negative.
     *
     * @return array{is_liked: bool, likes_count: int}
     */
    public function unlikeVideo(User $user, Video $video): array
    {
        return DB::transaction(function () use ($user, $video): array {
            $lockedVideo = Video::query()->whereKey($video->id)->lockForUpdate()->firstOrFail();

            $deleted = VideoLike::query()
                ->where('user_id', $user->id)
                ->where('video_id', $lockedVideo->id)
                ->delete();

            if ($deleted > 0 && $lockedVideo->likes_count > 0) {
                $lockedVideo->decrement('likes_count');
                $lockedVideo->refresh();
            }

            return [
                'is_liked' => false,
                'likes_count' => (int) $lockedVideo->likes_count,
            ];
        });
    }

    /**
     * Idempotently save (bookmark) an approved video.
     *
     * @return array{is_saved: bool, saves_count: int}
     */
    public function saveVideo(User $user, Video $video): array
    {
        $this->ensureApproved($video);

        return DB::transaction(function () use ($user, $video): array {
            $lockedVideo = Video::query()->whereKey($video->id)->lockForUpdate()->firstOrFail();

            $created = VideoSave::query()->firstOrCreate([
                'user_id' => $user->id,
                'video_id' => $lockedVideo->id,
            ]);

            if ($created->wasRecentlyCreated) {
                $lockedVideo->increment('saves_count');
                $lockedVideo->refresh();
            }

            return [
                'is_saved' => true,
                'saves_count' => (int) $lockedVideo->saves_count,
            ];
        });
    }

    /**
     * Idempotently unsave a video.
     *
     * @return array{is_saved: bool, saves_count: int}
     */
    public function unsaveVideo(User $user, Video $video): array
    {
        return DB::transaction(function () use ($user, $video): array {
            $lockedVideo = Video::query()->whereKey($video->id)->lockForUpdate()->firstOrFail();

            $deleted = VideoSave::query()
                ->where('user_id', $user->id)
                ->where('video_id', $lockedVideo->id)
                ->delete();

            if ($deleted > 0 && $lockedVideo->saves_count > 0) {
                $lockedVideo->decrement('saves_count');
                $lockedVideo->refresh();
            }

            return [
                'is_saved' => false,
                'saves_count' => (int) $lockedVideo->saves_count,
            ];
        });
    }

    /**
     * List approved videos saved by the authenticated user.
     */
    public function listSavedVideos(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        $paginator = Video::query()
            ->with(['user', 'category'])
            ->approved()
            ->join('video_saves', 'videos.id', '=', 'video_saves.video_id')
            ->where('video_saves.user_id', $user->id)
            ->orderByDesc('video_saves.created_at')
            ->select('videos.*')
            ->paginate($perPage);

        $this->videoService->attachViewerState($paginator->getCollection(), $user);

        return $paginator;
    }

    /**
     * List comments for a video.
     */
    public function listComments(Video $video, int $perPage = 20): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return VideoComment::query()
            ->with('user')
            ->where('video_id', $video->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Create a comment on an approved video and increment comments_count atomically.
     *
     * @return array{comment: VideoComment, comments_count: int}
     */
    public function addComment(User $user, Video $video, string $body): array
    {
        $this->ensureApproved($video);

        return DB::transaction(function () use ($user, $video, $body): array {
            $lockedVideo = Video::query()->whereKey($video->id)->lockForUpdate()->firstOrFail();

            $comment = VideoComment::query()->create([
                'user_id' => $user->id,
                'video_id' => $lockedVideo->id,
                'body' => trim($body),
            ]);

            $lockedVideo->increment('comments_count');
            $lockedVideo->refresh();

            return [
                'comment' => $comment->load('user'),
                'comments_count' => (int) $lockedVideo->comments_count,
            ];
        });
    }

    /**
     * Soft-delete a comment and decrement comments_count atomically.
     */
    public function deleteComment(VideoComment $comment): int
    {
        return DB::transaction(function () use ($comment): int {
            $lockedVideo = Video::query()->whereKey($comment->video_id)->lockForUpdate()->first();
            $comment->delete();

            if ($lockedVideo && $lockedVideo->comments_count > 0) {
                $lockedVideo->decrement('comments_count');
                $lockedVideo->refresh();

                return (int) $lockedVideo->comments_count;
            }

            return (int) ($lockedVideo?->comments_count ?? 0);
        });
    }

    /**
     * Idempotently follow another active user.
     *
     * @return array{is_following: bool, followers_count: int}
     */
    public function followUser(User $follower, User $target): array
    {
        if ($follower->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => ['You cannot follow yourself.'],
            ]);
        }

        if (! $target->is_active) {
            throw new NotFoundHttpException('User not found.');
        }

        return DB::transaction(function () use ($follower, $target): array {
            UserFollow::query()->firstOrCreate([
                'follower_id' => $follower->id,
                'following_id' => $target->id,
            ]);

            $followersCount = UserFollow::query()
                ->where('following_id', $target->id)
                ->count();

            return [
                'is_following' => true,
                'followers_count' => $followersCount,
            ];
        });
    }

    /**
     * Idempotently unfollow a user.
     *
     * @return array{is_following: bool, followers_count: int}
     */
    public function unfollowUser(User $follower, User $target): array
    {
        return DB::transaction(function () use ($follower, $target): array {
            UserFollow::query()
                ->where('follower_id', $follower->id)
                ->where('following_id', $target->id)
                ->delete();

            $followersCount = UserFollow::query()
                ->where('following_id', $target->id)
                ->count();

            return [
                'is_following' => false,
                'followers_count' => $followersCount,
            ];
        });
    }

    /**
     * Return public creator profile summary with follow counts and viewer state.
     *
     * @return array<string, mixed>
     */
    public function getPublicProfile(User $target, ?User $viewer = null): array
    {
        if (! $target->is_active) {
            throw new NotFoundHttpException('User not found.');
        }

        $followersCount = UserFollow::query()->where('following_id', $target->id)->count();
        $followingCount = UserFollow::query()->where('follower_id', $target->id)->count();
        $videosCount = Video::query()->where('user_id', $target->id)->approved()->count();
        $isFollowing = $viewer
            ? UserFollow::query()
                ->where('follower_id', $viewer->id)
                ->where('following_id', $target->id)
                ->exists()
            : false;

        return [
            'id' => $target->id,
            'name' => $target->name,
            'username' => $target->username,
            'avatar' => $target->avatar,
            'bio' => $target->bio,
            'followers_count' => $followersCount,
            'following_count' => $followingCount,
            'videos_count' => $videosCount,
            'is_following' => $isFollowing,
            'created_at' => $target->created_at?->toISOString(),
        ];
    }

    /**
     * List followers of a user.
     */
    public function listFollowers(User $target, int $perPage = 20): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $target->followers()
            ->where('users.is_active', true)
            ->orderByDesc('user_follows.created_at')
            ->paginate($perPage);
    }

    /**
     * List users followed by a user.
     */
    public function listFollowing(User $target, int $perPage = 20): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $target->following()
            ->where('users.is_active', true)
            ->orderByDesc('user_follows.created_at')
            ->paginate($perPage);
    }

    /**
     * List approved videos from creators the authenticated user follows.
     */
    public function listFollowingFeed(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        $paginator = Video::query()
            ->with(['user', 'category'])
            ->approved()
            ->whereIn('user_id', function ($query) use ($user): void {
                $query->select('following_id')
                    ->from('user_follows')
                    ->where('follower_id', $user->id);
            })
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $this->videoService->attachViewerState($paginator->getCollection(), $user);

        return $paginator;
    }

    private function ensureApproved(Video $video): void
    {
        if ($video->status !== Video::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'video' => ['Social actions are only available on approved videos.'],
            ]);
        }
    }
}
