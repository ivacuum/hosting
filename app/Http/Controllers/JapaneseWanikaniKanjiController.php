<?php

namespace App\Http\Controllers;

use App\Domain\Wanikani\Action\GetBurnedIdsAction;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Models\Radical;
use App\Domain\Wanikani\Scope\KanjiSimilarToScope;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Http\Requests\WanikaniKanjiIndexForm;
use App\Services\Breadcrumbs;

class JapaneseWanikaniKanjiController
{
    public function index(WanikaniKanjiIndexForm $request, GetBurnedIdsAction $getBurnedIds)
    {
        $kanjis = Kanji::query()
            ->whereBetween('level', [$request->from, $request->to])
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS);

        return view('japanese.wanikani.kanjis', [
            'to' => $request->to,
            'from' => $request->from,
            'burned' => $getBurnedIds->execute(auth()->id(), Kanji::class, $kanjis->modelKeys()),
            'kanjis' => $kanjis->groupBy('level'),
        ]);
    }

    public function show(string $character, Breadcrumbs $breadcrumbs, GetBurnedIdsAction $getBurnedIds)
    {
        $kanji = Kanji::query()
            ->where('character', $character)
            ->tap(new UserBurnableScope(auth()->id()))
            ->sole();

        $radicals = Radical::query()
            ->whereRelation('kanjis', 'kanji_id', $kanji->id)
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Radical::LIST_COLUMNS);

        $similar = Kanji::query()
            ->tap(new KanjiSimilarToScope($kanji->id))
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS);

        $breadcrumbs
            ->push(__('Уровень :level', ['level' => $kanji->level]), to("japanese/wanikani/level/{$kanji->level}"))
            ->push($kanji->character);

        \Head::title(\ViewHelper::metaTitle('japanese/wanikani/kanji/{character}', ['kanji' => $kanji->character]));

        return view('japanese.wanikani.kanji', [
            'kanji' => $kanji,
            'similar' => $similar,
            'radicals' => $radicals,
            'burnedSimilar' => $getBurnedIds->execute(auth()->id(), Kanji::class, $similar->modelKeys()),
            'burnedRadicals' => $getBurnedIds->execute(auth()->id(), Radical::class, $radicals->modelKeys()),
        ]);
    }
}
