<?php

namespace App\Http\Resources\Api\V1;

use App\Services\R2StorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Video
 */
class VideoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $storage = app(R2StorageService::class);
        $viewer = $request->user('sanctum');
        $canSeePrivateFields = $viewer && ($viewer->id === $this->user_id || $viewer->isAdmin());

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'video_key' => $this->video_key,
            'video_url' => $storage->resolveMediaUrl($this->video_key),
            'thumbnail_key' => $this->thumbnail_key,
            'thumbnail_url' => $storage->resolveMediaUrl($this->thumbnail_key),
            'duration_seconds' => $this->duration_seconds,
            'file_size_bytes' => $this->file_size_bytes,
            'mime_type' => $this->mime_type,
            'thumbnail_mime_type' => $this->thumbnail_mime_type,
            'width' => $this->width,
            'height' => $this->height,
            'language' => $this->language,
            'status' => $this->status,
            'rejection_reason' => $this->when($canSeePrivateFields, $this->rejection_reason),
            'views_count' => $this->views_count,
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'saves_count' => (int) ($this->saves_count ?? 0),
            'is_liked' => (bool) ($this->getAttribute('is_liked') ?? false),
            'is_saved' => (bool) ($this->getAttribute('is_saved') ?? false),
            'is_following_creator' => (bool) ($this->getAttribute('is_following_creator') ?? false),
            'published_at' => $this->published_at?->toISOString(),
            'creator' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
                'avatar' => $this->user->avatar,
            ]),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
