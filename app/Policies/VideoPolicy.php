<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    /**
     * Determine whether the viewer can inspect the video metadata & playback URL.
     * Approved videos are public; non-approved videos are restricted to owner or admin.
     */
    public function view(?User $user, Video $video): bool
    {
        if ($video->status === Video::STATUS_APPROVED) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->id === $video->user_id || $user->isAdmin();
    }

    /**
     * Determine whether the user can upload new videos.
     */
    public function create(User $user): bool
    {
        return (bool) $user->is_active;
    }

    /**
     * Determine whether the user can update the video metadata.
     */
    public function update(User $user, Video $video): bool
    {
        return $user->id === $video->user_id || $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the video.
     */
    public function delete(User $user, Video $video): bool
    {
        return $user->id === $video->user_id || $user->isAdmin();
    }

    /**
     * Determine whether the user can perform admin moderation actions.
     */
    public function moderate(User $user, Video $video): bool
    {
        return $user->isAdmin() && (bool) $user->is_active;
    }
}
