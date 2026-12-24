<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCommentRequest;
use App\Http\Resources\Api\V1\CommentResource;
use App\Http\Resources\Api\V1\PublicUserResource;
use App\Http\Resources\Api\V1\VideoResource;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoComment;
use App\Services\SocialService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SocialController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SocialService $socialService
    ) {}

    public function like(Request $request, Video $video): JsonResponse
    {
        $result = $this->socialService->likeVideo($request->user(), $video);

        return $this->successResponse($result, 'Video liked successfully');
    }

    public function unlike(Request $request, Video $video): JsonResponse
    {
        $result = $this->socialService->unlikeVideo($request->user(), $video);

        return $this->successResponse($result, 'Video unliked successfully');
    }

    public function save(Request $request, Video $video): JsonResponse
    {
        $result = $this->socialService->saveVideo($request->user(), $video);

        return $this->successResponse($result, 'Video saved successfully');
    }

    public function unsave(Request $request, Video $video): JsonResponse
    {
        $result = $this->socialService->unsaveVideo($request->user(), $video);

        return $this->successResponse($result, 'Video removed from saved list');
    }

    public function savedVideos(Request $request): JsonResponse
    {
        $videos = $this->socialService->listSavedVideos(
            $request->user(),
            $request->integer('per_page', 15)
        );

        return $this->paginatedResponse(
            $videos,
            VideoResource::class,
            'Saved videos retrieved successfully'
        );
    }

    public function comments(Request $request, Video $video): JsonResponse
    {
        Gate::forUser($request->user('sanctum'))->authorize('view', $video);

        $comments = $this->socialService->listComments(
            $video,
            $request->integer('per_page', 20)
        );

        return $this->paginatedResponse(
            $comments,
            CommentResource::class,
            'Comments retrieved successfully'
        );
    }

    public function storeComment(StoreCommentRequest $request, Video $video): JsonResponse
    {
        $result = $this->socialService->addComment(
            $request->user(),
            $video,
            $request->validated('body')
        );

        return $this->successResponse([
            'comment' => new CommentResource($result['comment']),
            'comments_count' => $result['comments_count'],
        ], 'Comment posted successfully', 201);
    }

    public function destroyComment(Request $request, VideoComment $comment): JsonResponse
    {
        Gate::forUser($request->user())->authorize('delete', $comment);

        $commentsCount = $this->socialService->deleteComment($comment);

        return $this->successResponse([
            'comments_count' => $commentsCount,
        ], 'Comment deleted successfully');
    }

    public function follow(Request $request, User $user): JsonResponse
    {
        $result = $this->socialService->followUser($request->user(), $user);

        return $this->successResponse($result, 'User followed successfully');
    }

    public function unfollow(Request $request, User $user): JsonResponse
    {
        $result = $this->socialService->unfollowUser($request->user(), $user);

        return $this->successResponse($result, 'User unfollowed successfully');
    }

    public function publicProfile(Request $request, User $user): JsonResponse
    {
        $profile = $this->socialService->getPublicProfile($user, $request->user('sanctum'));

        return $this->successResponse([
            'user' => $profile,
        ], 'Creator profile retrieved successfully');
    }

    public function followers(Request $request, User $user): JsonResponse
    {
        $followers = $this->socialService->listFollowers(
            $user,
            $request->integer('per_page', 20)
        );

        return $this->paginatedResponse(
            $followers,
            PublicUserResource::class,
            'Followers retrieved successfully'
        );
    }

    public function following(Request $request, User $user): JsonResponse
    {
        $following = $this->socialService->listFollowing(
            $user,
            $request->integer('per_page', 20)
        );

        return $this->paginatedResponse(
            $following,
            PublicUserResource::class,
            'Following retrieved successfully'
        );
    }

    public function followingFeed(Request $request): JsonResponse
    {
        $videos = $this->socialService->listFollowingFeed(
            $request->user(),
            $request->integer('per_page', 15)
        );

        return $this->paginatedResponse(
            $videos,
            VideoResource::class,
            'Following feed retrieved successfully'
        );
    }
}
