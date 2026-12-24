<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VideoComment;

class CommentPolicy
{
    /**
     * Author, video owner, or admin may delete a comment.
     */
    public function delete(User $user, VideoComment $comment): bool
    {
        if ($user->id === $comment->user_id || $user->isAdmin()) {
            return true;
        }

        $videoOwnerId = $comment->relationLoaded('video')
            ? $comment->video?->user_id
            : $comment->video()->value('user_id');

        return $videoOwnerId !== null && $user->id === $videoOwnerId;
    }
}
