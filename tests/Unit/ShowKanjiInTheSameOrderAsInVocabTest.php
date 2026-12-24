<?php

namespace Tests\Unit;

use App\Domain\Wanikani\Action\SplitVocabToKanjiAction;
use App\Domain\Wanikani\Collection\ShowKanjiInTheSameOrderAsInVocab;
use App\Domain\Wanikani\Factory\KanjiFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use Tests\TestCase;

class ShowKanjiInTheSameOrderAsInVocabTest extends TestCase
{
    #[UnitTest]
    public function testVocabKanjiSort(): void
    {
        $day = KanjiFactory::new()->withCharacter('日')->make();
        $good = KanjiFactory::new()->withCharacter('善')->make();
        $one = KanjiFactory::new()->withCharacter('一')->make();

        $characters = new SplitVocabToKanjiAction()->execute('一日一善');

        $collect = new Collection([$day, $good, $one])
            ->pipe(new ShowKanjiInTheSameOrderAsInVocab($characters));

        $this->assertSame(['一', '日', '善'], $collect->pluck('character')->all());
    }
}
