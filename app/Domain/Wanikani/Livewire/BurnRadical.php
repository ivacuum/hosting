<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Action\BurnAction;
use App\Domain\Wanikani\Action\ResurrectAction;
use App\Domain\Wanikani\Models\Radical;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BurnRadical extends Component
{
    #[Locked]
    public int $id;

    public bool $burned = false;

    public function render(): View
    {
        return view('livewire.burn-radical');
    }

    public function toggleBurned(BurnAction $burn, ResurrectAction $resurrect): void
    {
        $userId = auth()->id() ?? throw new AuthorizationException;

        /** @var Radical $radical */
        $radical = Radical::query()
            ->tap(new UserBurnableScope($userId))
            ->findOrFail($this->id);

        if ($radical->burnable === null) {
            $burn->execute($radical, $userId);
            $this->burned = true;
        } else {
            $resurrect->execute($radical, $userId);
            $this->burned = false;
        }
    }
}
