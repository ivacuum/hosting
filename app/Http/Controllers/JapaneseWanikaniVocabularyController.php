<?php

namespace App\Http\Controllers;

use App\Domain\Wanikani\Models\Vocabulary;
use App\Domain\Wanikani\Scope\UserBurnableScope;
use App\Http\Requests\WanikaniVocabIndexForm;
use App\Services\Breadcrumbs;

class JapaneseWanikaniVocabularyController
{
    public function index(WanikaniVocabIndexForm $request)
    {
        return view('japanese.wanikani.vocabularies', [
            'to' => $request->to,
            'from' => $request->from,
            'vocabularies' => Vocabulary::query()
                ->whereBetween('level', [$request->from, $request->to])
                ->orderBy('level')
                ->orderBy('meaning')
                ->get(Vocabulary::LIST_COLUMNS)
                ->groupBy('level'),
        ]);
    }

    public function show(string $characters, Breadcrumbs $breadcrumbs)
    {
        $vocab = Vocabulary::query()
            ->where('character', $characters)
            ->tap(new UserBurnableScope(auth()->id()))
            ->sole();

        $breadcrumbs
            ->push(__('Уровень :level', ['level' => $vocab->level]), to("japanese/wanikani/level/{$vocab->level}"))
            ->push($vocab->character);

        \Head::title(\ViewHelper::metaTitle('japanese/wanikani/vocabulary/{characters}', ['vocab' => $vocab->character]));

        return view('japanese.wanikani.vocabulary', [
            'vocab' => $vocab,
        ]);
    }
}
