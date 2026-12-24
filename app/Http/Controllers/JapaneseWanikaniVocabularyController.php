<?php

namespace App\Http\Controllers;

use App\Domain\Wanikani\Action\GetBurnedIdsAction;
use App\Domain\Wanikani\Action\SplitVocabToKanjiAction;
use App\Domain\Wanikani\Collection\ShowKanjiInTheSameOrderAsInVocab;
use App\Domain\Wanikani\Models\Kanji;
use App\Domain\Wanikani\Models\Vocabulary;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Http\Requests\WanikaniVocabIndexForm;
use App\Services\Breadcrumbs;
use Illuminate\Database\Eloquent\Collection;

class JapaneseWanikaniVocabularyController
{
    public function index(WanikaniVocabIndexForm $request, GetBurnedIdsAction $getBurnedIds)
    {
        $vocabularies = Vocabulary::query()
            ->whereBetween('level', [$request->from, $request->to])
            ->orderBy('level')
            ->orderBy('meaning')
            ->get(Vocabulary::LIST_COLUMNS);

        return view('japanese.wanikani.vocabularies', [
            'to' => $request->to,
            'from' => $request->from,
            'burned' => $getBurnedIds->execute(auth()->id(), Vocabulary::class, $vocabularies->modelKeys()),
            'vocabularies' => $vocabularies->groupBy('level'),
        ]);
    }

    public function show(
        string $characters,
        Breadcrumbs $breadcrumbs,
        SplitVocabToKanjiAction $splitVocabToKanji,
        GetBurnedIdsAction $getBurnedIds,
    ) {
        $vocab = Vocabulary::query()
            ->where('character', $characters)
            ->tap(new UserBurnableScope(auth()->id()))
            ->sole();

        $kanjiCharacters = $splitVocabToKanji->execute($vocab->character);

        $kanjis = $kanjiCharacters !== []
            ? Kanji::query()
                ->whereIn('character', $kanjiCharacters)
                ->orderBy('level')
                ->orderBy('meaning')
                ->get(Kanji::LIST_COLUMNS)
                ->pipe(new ShowKanjiInTheSameOrderAsInVocab($kanjiCharacters))
            : new Collection;

        $breadcrumbs
            ->push(__('Уровень :level', ['level' => $vocab->level]), to("japanese/wanikani/level/{$vocab->level}"))
            ->push($vocab->character);

        \Head::title(\ViewHelper::metaTitle('japanese/wanikani/vocabulary/{characters}', ['vocab' => $vocab->character]));

        return view('japanese.wanikani.vocabulary', [
            'vocab' => $vocab,
            'kanjis' => $kanjis,
            'burnedKanjis' => $getBurnedIds->execute(auth()->id(), Kanji::class, $kanjis->modelKeys()),
        ]);
    }
}
