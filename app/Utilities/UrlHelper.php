<?php

namespace App\Utilities;

use App\Action\Acp\GetSortDirAction;
use App\Domain\Sort;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
class UrlHelper
{
    private Sort|null $sort = null;

    public function __construct(private GetSortDirAction $getSortDir) {}

    public function edit(string $controller, $model): string
    {
        return path(
            [$controller, 'edit'],
            [$model, 'goto' => $this->go() . "#{$model->getRouteKeyName()}-{$model->getRouteKey()}"]
        );
    }

    public function except(array $params = []): array
    {
        return \Request::except($params);
    }

    public function filter(array $query = []): string
    {
        return fullUrl(array_merge([
            'page' => null,
        ], $query));
    }

    public function go(array $query = []): string
    {
        $queryString = http_build_query(array_merge(request()->query(), $query));

        return request()->getPathInfo() . ($queryString === '' ? '' : '?' . $queryString);
    }

    public function setSort(Sort $sort): self
    {
        $this->sort = $sort;

        return $this;
    }

    /** @param 'asc'|'desc'|null $defaultDir */
    public function sort(string $key, string|null $defaultDir = null): string
    {
        if ($this->sort->key !== $key) {
            // При смене поля сортировки используется
            // направление сортировки по умолчанию
            $dir = match ($defaultDir ?? $this->sort->direction->value) {
                'asc' => '',
                'desc' => '-',
            };
        } else {
            $dir = match ($this->getSortDir->execute($this->sort->toString())) {
                'asc' => '-',
                'desc' => '',
            };
        }

        return $this->filter([
            'sk' => $dir . $key,
        ]);
    }
}
