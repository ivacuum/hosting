<?php

namespace Tests\Feature;

use App\Domain\Wanikani\Factory\KanjiFactory;
use App\Domain\Wanikani\Factory\RadicalFactory;
use App\Domain\Wanikani\Factory\VocabularyFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WanikaniLevelTest extends TestCase
{
    use DatabaseTransactions;

    public function testOk(): void
    {
        $radical = RadicalFactory::new()->withLevel(99)->create();
        $kanji = KanjiFactory::new()->withLevel(99)->create();
        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        $this->get('japanese/wanikani/level/99')
            ->assertOk()
            ->assertSee($radical->meaning)
            ->assertSee($kanji->character)
            ->assertSee($vocab->character)
            ->assertHasCustomTitle();
    }
}
