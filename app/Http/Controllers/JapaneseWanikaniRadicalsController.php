<?php

namespace App\Http\Controllers;

use App\Domain\Wanikani\Action\GetBurnedIdsAction;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Models\Radical;
use App\Domain\Wanikani\Scope\KanjiRadicalsScope;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Http\Requests\WanikaniRadicalIndexForm;
use App\Services\Breadcrumbs;

class JapaneseWanikaniRadicalsController
{
    public function index(WanikaniRadicalIndexForm $request, GetBurnedIdsAction $getBurnedIds)
    {
        $radicals = Radical::query()
            ->whereBetween('level', [$request->from, $request->to])
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Radical::LIST_COLUMNS);

        return view('japanese.wanikani.radicals', [
            'to' => $request->to,
            'from' => $request->from,
            'burned' => $getBurnedIds->execute(auth()->id(), Radical::class, $radicals->modelKeys()),
            'radicals' => $radicals->groupBy('level'),
        ]);
    }

    public function show(string $meaning, Breadcrumbs $breadcrumbs, GetBurnedIdsAction $getBurnedIds)
    {
        $radical = Radical::query()
            ->where('meaning', $meaning)
            ->tap(new UserBurnableScope(auth()->id()))
            ->sole();

        $kanjis = Kanji::query()
            ->tap(new KanjiRadicalsScope($radical->id))
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Kanji::LIST_COLUMNS);

        $breadcrumbs
            ->push(__('Уровень :level', ['level' => $radical->level]), to("japanese/wanikani/level/{$radical->level}"))
            ->push($radical->meaning);

        \Head::title(\ViewHelper::metaTitle('japanese/wanikani/radicals/{meaning}', ['radical' => $radical->meaning]));

        return view('japanese.wanikani.radical', [
            'kanjis' => $kanjis,
            'radical' => $radical,
            'burnedKanjis' => $getBurnedIds->execute(auth()->id(), Kanji::class, $kanjis->modelKeys()),
        ]);
    }
}
