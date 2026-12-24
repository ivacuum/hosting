<?php

namespace App\Livewire;

use App\Domain\Life\Models\Trip;
use App\Domain\LivewireEvent;
use App\Domain\Magnet\Models\Magnet;
use App\Models\Comment;
use App\Models\Issue;
use App\Models\News;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * @property-read Collection<int, Comment> $comments
 */
class Comments extends Component
{
    #[Locked]
    public Issue|Magnet|News|Trip $model;

    /** @return Collection<int, Comment> */
    #[Computed]
    public function comments(): Collection
    {
        return $this->model
            ->commentsPublished()
            ->orderBy('created_at')
            ->get();
    }

    #[On(LivewireEvent::RefreshComments->name)]
    public function freshComments(): void
    {
        unset($this->comments);
    }
}
