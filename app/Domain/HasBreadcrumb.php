<?php

namespace App\Domain;

interface HasBreadcrumb
{
    public function breadcrumb(): string;
}
