<?php

namespace App\Domain;

readonly class Breadcrumb
{
    public function __construct(
        public string $title,
        public string|null $href = null,
    ) {}
}
