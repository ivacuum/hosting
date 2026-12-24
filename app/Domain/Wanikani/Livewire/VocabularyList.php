<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Action\BurnAction;
use App\Domain\Wanikani\Action\GetBurnedIdsAction;
use App\Domain\Wanikani\Action\ResurrectAction;
use App\Domain\Wanikani\Models\Vocabulary;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class VocabularyList extends Component
{
    /** @var Collection<int, Vocabulary>|null */
    protected Collection|null $vocabularies = null;

    /** @var array<int, true> */
    protected array $burned = [];

    protected int|null $level = null;
    protected bool $flat = false;
    protected bool $range = false;

    #[Renderless]
    public function burn(int $id, BurnAction $burn, ResurrectAction $resurrect): bool
    {
        $userId = auth()->id() ?? throw new AuthorizationException;

        /** @var Vocabulary $vocab */
        $vocab = Vocabulary::query()
            ->tap(new UserBurnableScope($userId))
            ->findOrFail($id);

        if ($vocab->burnable === null) {
            $burn->execute($vocab, $userId);

            return true;
        }

        $resurrect->execute($vocab, $userId);

        return false;
    }

    /**
     * @param  Collection<int, Vocabulary>|null  $vocabularies
     * @param  array<int, true>|null  $burned
     */
    public function mount(
        GetBurnedIdsAction $getBurnedIds,
        #[CurrentUser] User|null $user = null,
        int|null $level = null,
        string|null $kanji = null,
        bool $range = false,
        Collection|null $vocabularies = null,
        array|null $burned = null,
    ): void {
        $this->level = $level;
        $this->range = $range;
        $this->flat = $kanji !== null;

        $this->vocabularies = $vocabularies ?? Vocabulary::query()
            ->orderBy('level')
            ->orderBy('meaning')
            ->when($kanji, static fn (Builder $query) => $query->where('character', 'LIKE', "%{$kanji}%"))
            ->when($level, static fn (Builder $query) => $query->where('level', $level))
            ->get(Vocabulary::LIST_COLUMNS);

        $this->burned = $burned ?? $getBurnedIds->execute($user?->id, Vocabulary::class, $this->vocabularies->modelKeys());
    }

    public function render(): View
    {
        return view('livewire.vocabulary-list', [
            'vocabularies' => $this->vocabularies ?? new Collection,
            'burned' => $this->burned,
            'level' => $this->level,
            'flat' => $this->flat,
            'range' => $this->range,
        ]);
    }
}
