<?php

namespace App\Events\Stats;

/**
 * @deprecated Устарел вместе с отказом от счетчика просмотров картинок. Остается в коде для просмотра накопившихся метрик
 */
class GalleryImageViewed
{
    public function __construct(public string $dateAndSlug) {}
}
