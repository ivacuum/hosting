<?php

namespace App\Http\Controllers;

use App\Domain\Wanikani\Action\GetBurnedIdsAction;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Models\Radical;
use App\Domain\Wanikani\Scope\KanjiLevelScope;
use App\Services\Breadcrumbs;

class WanikaniLevelController
{
    public function __invoke(int $level, Breadcrumbs $breadcrumbs, GetBurnedIdsAction $getBurnedIds)
    {
        $radicals = Radical::query()
            ->where('level', $level)
            ->orderBy('meaning')
            ->get(Radical::LIST_COLUMNS);

        $kanjis = Kanji::query()
            ->tap(new KanjiLevelScope($level))
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS);

        $breadcrumbs->push(__('Уровень :level', ['level' => $level]));

        \Head::title(\ViewHelper::metaTitle('japanese/wanikani/level/{level}', ['level' => $level]));

        return view('japanese.wanikani.level', [
            'level' => $level,
            'kanjis' => $kanjis,
            'radicals' => $radicals,
            'burnedKanjis' => $getBurnedIds->execute(auth()->id(), Kanji::class, $kanjis->modelKeys()),
            'burnedRadicals' => $getBurnedIds->execute(auth()->id(), Radical::class, $radicals->modelKeys()),
        ]);
    }
}
