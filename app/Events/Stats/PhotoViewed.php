<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

/**
 * @deprecated Устарел вместе с переходом на Photo500Viewed, Photo1000Viewed и Photo2000Viewed. Остается в коде для просмотра накопившихся метрик
 */
class PhotoViewed
{
    public ViewableTable $table = ViewableTable::Photos;

    public function __construct(public int $id) {}
}
