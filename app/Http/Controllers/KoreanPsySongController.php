<?php

namespace App\Http\Controllers;

use App\Services\Breadcrumbs;

class KoreanPsySongController
{
    public function __invoke(string $song, Breadcrumbs $breadcrumbs)
    {
        $tpl = "korean.psy.{$song}";

        if (view()->exists($tpl)) {
            $breadcrumbs->push(str($song)->replace('-', ' ')->title());

            \Head::title(\ViewHelper::metaTitle("korean/psy/{$song}"));

            return view($tpl, [
                'song' => $song,
            ]);
        }

        abort(404);
    }
}
