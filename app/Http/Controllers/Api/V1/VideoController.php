<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DirectUploadVideoRequest;
use App\Http\Requests\Api\V1\GenerateUploadUrlRequest;
use App\Http\Requests\Api\V1\StoreVideoRequest;
use App\Http\Requests\Api\V1\UpdateVideoRequest;
use App\Http\Resources\Api\V1\VideoResource;
use App\Models\Video;
use App\Services\VideoService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VideoController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly VideoService $videoService
    ) {}

    /**
     * List publicly available approved videos with filtering and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $videos = $this->videoService->listPublicVideos([
            'category_id' => $request->query('category_id'),
            'category_slug' => $request->query('category_slug'),
            'language' => $request->query('language'),
            'search' => $request->query('search'),
            'per_page' => $request->integer('per_page', 15),
        ], $request->user('sanctum'));

        return $this->paginatedResponse(
            $videos,
            VideoResource::class,
            'Videos retrieved successfully'
        );
    }

    /**
     * List the authenticated creator's own videos across statuses.
     */
    public function myVideos(Request $request): JsonResponse
    {
        $videos = $this->videoService->listUserVideos($request->user(), [
            'status' => $request->query('status'),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return $this->paginatedResponse(
            $videos,
            VideoResource::class,
            'Your videos retrieved successfully'
        );
    }

    /**
     * Generate short-lived Cloudflare R2 presigned PUT URLs for direct upload.
     */
    public function uploadUrl(GenerateUploadUrlRequest $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Video::class);

        $uploads = $this->videoService->createUploadUrls(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(
            $uploads,
            'Presigned upload URL generated successfully'
        );
    }

    /**
     * Register video metadata after uploading media directly to Cloudflare R2.
     */
    public function store(StoreVideoRequest $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Video::class);

        $video = $this->videoService->createFromUploadedMedia(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse([
            'video' => new VideoResource($video),
        ], 'Video created and submitted for review', 201);
    }

    /**
     * Upload a video (and optional thumbnail) via multipart form data directly to R2.
     */
    public function directUpload(DirectUploadVideoRequest $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Video::class);

        $video = $this->videoService->directUpload(
            $request->user(),
            $request->validated(),
            $request->file('video'),
            $request->file('thumbnail')
        );

        return $this->successResponse([
            'video' => new VideoResource($video),
        ], 'Video uploaded and submitted for review', 201);
    }

    /**
     * Retrieve metadata and media URLs for a single video.
     */
    public function show(Request $request, Video $video): JsonResponse
    {
        $viewer = $request->user('sanctum');
        Gate::forUser($viewer)->authorize('view', $video);

        $video->load(['user', 'category']);
        $this->videoService->attachViewerState(collect([$video]), $viewer);

        return $this->successResponse([
            'video' => new VideoResource($video),
        ], 'Video retrieved successfully');
    }

    /**
     * Update editable metadata for a video owned by the user (or admin).
     */
    public function update(UpdateVideoRequest $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user())->authorize('update', $video);

        $updated = $this->videoService->updateMetadata($video, $request->validated());

        return $this->successResponse([
            'video' => new VideoResource($updated),
        ], 'Video metadata updated successfully');
    }

    /**
     * Soft-delete a video and remove its media objects from Cloudflare R2.
     */
    public function destroy(Request $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user())->authorize('delete', $video);

        $this->videoService->deleteVideo($video);

        return $this->successResponse(null, 'Video deleted successfully');
    }
}
