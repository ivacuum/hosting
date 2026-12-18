<?php

namespace App\Events\Stats;

/**
 * @deprecated Устарел вместе с переходом на Photo500Viewed, Photo1000Viewed и Photo2000Viewed. Остается в коде для просмотра накопившихся метрик
 */
class PhotoViewed
{
    public $table = 'photos';

    public function __construct(public int $id) {}
}
