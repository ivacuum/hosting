<?php

namespace App\Domain\Wanikani\Observer;

use App\Domain\Wanikani\Models\Kanji;

class KanjiObserver
{
    public function deleting(Kanji $kanji): void
    {
        \DB::transaction(static function () use ($kanji) {
            $kanji->burnables()->delete();
            $kanji->radicals()->detach();
            $kanji->similar()->detach();

            \DB::table('kanji_similar')
                ->where('similar_id', $kanji->id)
                ->delete();
        });
    }
}
