<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Action\SplitVocabToKanjiAction;
use App\Domain\Wanikani\Collection\ShowKanjiInTheSameOrderAsInVocab;
use App\Domain\Wanikani\Models\Burnable;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Scope\KanjiLevelScope;
use App\Domain\Wanikani\Scope\KanjiRadicalsScope;
use App\Domain\Wanikani\Scope\KanjiSimilarToScope;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Component;

class KanjiList extends Component
{
    /** @var \Illuminate\Database\Eloquent\Collection<int, Kanji>|null */
    public $kanjis;

    public int|null $level = null;
    public int|null $similarId = null;
    public bool $flat = false;
    public bool $range = false;
    public bool $showBurned = false;
    public bool $showLabels = false;
    public array $burned = [];

    public function mount(SplitVocabToKanjiAction $splitVocabToKanji, #[CurrentUser] User|null $user = null, int|null $radicalId = null, string|null $vocabularyWord = null): void
    {
        $this->flat = $this->similarId !== null || $vocabularyWord !== null;

        $characters = $splitVocabToKanji->execute($vocabularyWord ?? '');

        $this->kanjis ??= Kanji::query()
            ->tap(new KanjiRadicalsScope($radicalId))
            ->tap(new KanjiSimilarToScope($this->similarId))
            ->tap(new KanjiLevelScope($this->level))
            ->when($vocabularyWord, static fn (Builder $query) => $query->whereIn('character', $characters))
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS)
            ->pipe(new ShowKanjiInTheSameOrderAsInVocab($characters));

        if ($user) {
            $this->burned = Burnable::query()
                ->where('user_id', $user->id)
                ->where('rel_type', Relation::getMorphAlias(Kanji::class))
                ->whereIn('rel_id', $this->kanjis->pluck('id'))
                ->pluck('rel_id')
                ->flip()
                ->all();
        }
    }

    public function render(): View
    {
        return view('livewire.kanji-list');
    }

    public function shuffle(): void
    {
        $this->kanjis = $this->kanjis->shuffle();
    }
}
