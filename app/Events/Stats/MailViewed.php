<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class MailViewed
{
    public ViewableTable $table = ViewableTable::Emails;

    public function __construct(public int $id) {}
}
