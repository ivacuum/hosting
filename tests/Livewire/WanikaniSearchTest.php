<?php

namespace Tests\Livewire;

use App\Domain\Wanikani\Factory\KanjiFactory;
use App\Domain\Wanikani\Factory\RadicalFactory;
use App\Domain\Wanikani\Factory\VocabularyFactory;
use App\Domain\Wanikani\Livewire\WanikaniSearch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WanikaniSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function testSearchForRadical(): void
    {
        $radical = RadicalFactory::new()->create();

        $component = \Livewire::test(WanikaniSearch::class)
            ->set('q', $radical->meaning)
            ->call('search')
            ->assertSnapshotSetStrict('q', $radical->meaning)
            ->assertSnapshotSetStrict('radicals', null)
            ->assertSnapshotSetStrict('kanjis', null)
            ->assertSnapshotSetStrict('vocabularies', null);

        $component->assertViewHas('radicals', static fn (Collection $radicals) => $radicals->firstWhere('id', $radical->id) !== null);

        $component
            ->call('clear')
            ->assertSet('q', '')
            ->assertViewHas('count', 0);
    }

    public function testSearchForKanji(): void
    {
        $kanji = KanjiFactory::new()->create();

        \Livewire::test(WanikaniSearch::class)
            ->set('q', $kanji->meaning)
            ->call('search')
            ->assertViewHas('kanjis', static fn (Collection $kanjis) => $kanjis->firstWhere('id', $kanji->id) !== null);
    }

    public function testSearchForVocabulary(): void
    {
        $vocab = VocabularyFactory::new()->create();

        \Livewire::test(WanikaniSearch::class)
            ->set('q', $vocab->meaning)
            ->call('search')
            ->assertViewHas('vocabularies', static fn (Collection $vocabularies) => $vocabularies->firstWhere('id', $vocab->id) !== null);
    }
}
