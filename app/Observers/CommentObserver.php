<?php

namespace App\Observers;

use App\Domain\CommentStatus;
use App\Events\CommentPublished;
use App\Mail\CommentConfirmMail;
use App\Models\Comment;
use Illuminate\Support\Str;

class CommentObserver
{
    public function created(Comment $comment): void
    {
        if ($comment->status->isPending()) {
            \Mail::to($comment->user)
                ->send(new CommentConfirmMail($comment));
        }

        event(new \App\Events\Stats\CommentAdded);

        if ($comment->status->isPublished()) {
            event(new CommentPublished($comment));
        }
    }

    public function saving(Comment $comment): void
    {
        if ($comment->isDirty('status')) {
            if ($comment->getOriginal('status') === CommentStatus::Pending && $comment->status->isPublished()) {
                $comment->created_at = now();
            }
        }

        $this->maintainConsistency($comment);
    }

    public function updated(Comment $comment): void
    {
        if ($comment->wasChanged('status')) {
            if ($comment->getOriginal('status') === CommentStatus::Pending && $comment->status->isPublished()) {
                event(new CommentPublished($comment));
            }
        }
    }

    private function maintainConsistency(Comment $comment): void
    {
        $comment->html = Str::trim($comment->html);
    }
}
