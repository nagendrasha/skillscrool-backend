<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RejectVideoRequest;
use App\Http\Requests\Api\V1\RemoveVideoRequest;
use App\Http\Resources\Api\V1\ModerationLogResource;
use App\Http\Resources\Api\V1\VideoResource;
use App\Models\Video;
use App\Services\VideoModerationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VideoModerationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly VideoModerationService $moderationService
    ) {}

    /**
     * Return summary counts for the moderation queue.
     */
    public function stats(): JsonResponse
    {
        return $this->successResponse(
            $this->moderationService->getStats(),
            'Moderation statistics retrieved successfully'
        );
    }

    /**
     * List videos for admin moderation with status, category, language, and search filters.
     */
    public function index(Request $request): JsonResponse
    {
        $videos = $this->moderationService->listVideos([
            'status' => $request->query('status'),
            'category_id' => $request->query('category_id'),
            'language' => $request->query('language'),
            'search' => $request->query('search'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return $this->paginatedResponse(
            $videos,
            VideoResource::class,
            'Moderation queue retrieved successfully'
        );
    }

    /**
     * Inspect a single video along with its moderation audit history.
     */
    public function show(Video $video): JsonResponse
    {
        $video->load(['user', 'category', 'moderationLogs.admin']);

        return $this->successResponse([
            'video' => new VideoResource($video),
            'moderation_logs' => ModerationLogResource::collection($video->moderationLogs)->resolve(),
        ], 'Video moderation details retrieved successfully');
    }

    /**
     * Approve a video so it appears in the public feed.
     */
    public function approve(Request $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user())->authorize('moderate', $video);

        $approved = $this->moderationService->approve($video, $request->user());

        return $this->successResponse([
            'video' => new VideoResource($approved),
            'moderation_logs' => ModerationLogResource::collection($approved->moderationLogs)->resolve(),
        ], 'Video approved successfully');
    }

    /**
     * Reject a video with a mandatory reason.
     */
    public function reject(RejectVideoRequest $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user())->authorize('moderate', $video);

        $rejected = $this->moderationService->reject(
            $video,
            $request->user(),
            $request->validated('reason')
        );

        return $this->successResponse([
            'video' => new VideoResource($rejected),
            'moderation_logs' => ModerationLogResource::collection($rejected->moderationLogs)->resolve(),
        ], 'Video rejected successfully');
    }

    /**
     * Remove a video from the platform with an optional reason and optional R2 cleanup.
     */
    public function remove(RemoveVideoRequest $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user())->authorize('moderate', $video);

        $removed = $this->moderationService->remove(
            $video,
            $request->user(),
            $request->validated('reason'),
            (bool) $request->boolean('delete_media', false)
        );

        return $this->successResponse([
            'video' => new VideoResource($removed),
            'moderation_logs' => ModerationLogResource::collection($removed->moderationLogs)->resolve(),
        ], 'Video removed successfully');
    }
}
