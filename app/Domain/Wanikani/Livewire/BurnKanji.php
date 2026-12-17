<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Action\BurnAction;
use App\Domain\Wanikani\Action\ResurrectAction;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BurnKanji extends Component
{
    #[Locked]
    public int $id;

    public bool $burned = false;

    public function render(): View
    {
        return view('livewire.burn-kanji');
    }

    public function toggleBurned(BurnAction $burn, ResurrectAction $resurrect): void
    {
        $userId = auth()->id() ?? throw new AuthorizationException;

        /** @var Kanji $kanji */
        $kanji = Kanji::query()
            ->tap(new UserBurnableScope($userId))
            ->findOrFail($this->id);

        if ($kanji->burnable === null) {
            $burn->execute($kanji, $userId);
            $this->burned = true;
        } else {
            $resurrect->execute($kanji, $userId);
            $this->burned = false;
        }
    }
}
