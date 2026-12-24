<?php

namespace App\Domain\Wanikani\Livewire;

use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Models\Radical;
use App\Domain\Wanikani\Models\Vocabulary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class WanikaniSearch extends Component
{
    public string $q = '';

    /** @var Collection<int, Kanji>|null */
    protected Collection|null $kanjis = null;

    /** @var Collection<int, Radical>|null */
    protected Collection|null $radicals = null;

    /** @var Collection<int, Vocabulary>|null */
    protected Collection|null $vocabularies = null;

    public function clear(): void
    {
        $this->kanjis = null;
        $this->radicals = null;
        $this->vocabularies = null;
        $this->reset('q');
        $this->resetValidation();
    }

    public function render(): View
    {
        $kanjis = $this->kanjis ?? new Collection;
        $radicals = $this->radicals ?? new Collection;
        $vocabularies = $this->vocabularies ?? new Collection;

        return view('livewire.wanikani-search', [
            'kanjis' => $kanjis,
            'radicals' => $radicals,
            'vocabularies' => $vocabularies,
            'count' => $radicals->count() + $kanjis->count() + $vocabularies->count(),
        ]);
    }

    public function search(): void
    {
        $this->validate([
            'q' => ['required', 'string', 'min:3'],
        ], [
            'min' => __('japanese.short-query'),
        ]);

        $this->radicals = Radical::query()
            ->where('meaning', 'LIKE', "%{$this->q}%")
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Radical::LIST_COLUMNS);

        $this->kanjis = Kanji::query()
            ->where('meaning', 'LIKE', "%{$this->q}%")
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS);

        $this->vocabularies = Vocabulary::query()
            ->where('meaning', 'LIKE', "%{$this->q}%")
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Vocabulary::LIST_COLUMNS);
    }
}
