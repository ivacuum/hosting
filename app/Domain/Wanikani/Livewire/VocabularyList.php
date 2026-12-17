<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Action\BurnAction;
use App\Domain\Wanikani\Action\ResurrectAction;
use App\Domain\Wanikani\Models\Burnable;
use App\Domain\Wanikani\Models\Vocabulary;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Component;

class VocabularyList extends Component
{
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Domain\Wanikani\Models\Vocabulary>|null */
    public $vocabularies;
    public bool $flat;
    public bool $range = false;
    public bool $showBurned = false;
    public bool $showLabels = false;
    public array $burned = [];
    public array $visible = [];
    public int|null $level = null;

    public function burn(int $id, BurnAction $burn, ResurrectAction $resurrect): void
    {
        $userId = auth()->id() ?? throw new AuthorizationException;

        /** @var Vocabulary $vocab */
        $vocab = Vocabulary::query()
            ->tap(new UserBurnableScope($userId))
            ->findOrFail($id);

        if ($vocab->burnable === null) {
            $burn->execute($vocab, $userId);

            $this->burned[$vocab->id] = 1;
        } else {
            $resurrect->execute($vocab, $userId);

            unset($this->burned[$vocab->id]);
        }
    }

    public function mount(#[CurrentUser] User|null $user = null, int|null $level = null, string|null $kanji = null): void
    {
        $this->flat = $kanji !== null;
        $this->vocabularies ??= Vocabulary::query()
            ->orderBy('level')
            ->orderBy('meaning')
            ->when($kanji, static fn (Builder $query) => $query->where('character', 'LIKE', "%{$kanji}%"))
            ->when($level, static fn (Builder $query) => $query->where('level', $level))
            ->get(Vocabulary::LIST_COLUMNS);

        if ($user) {
            $this->burned = Burnable::query()
                ->where('user_id', $user->id)
                ->where('rel_type', Relation::getMorphAlias(Vocabulary::class))
                ->whereIn('rel_id', $this->vocabularies->pluck('id'))
                ->pluck('rel_id')
                ->flip()
                ->all();
        }
    }

    public function render(): View
    {
        return view('livewire.vocabulary-list');
    }

    public function reveal(int $id): void
    {
        $this->visible[$id] = empty($this->visible[$id]);
    }

    public function shuffle(): void
    {
        $this->vocabularies = $this->vocabularies->shuffle();
    }
}
