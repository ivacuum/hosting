<?php

namespace App\Services;

use App\Domain\Breadcrumb;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Routing\Route;

#[Scoped]
class Breadcrumbs
{
    private const string METADATA_KEY = 'breadcrumbs';

    /** @var list<Breadcrumb> */
    private array $items = [];

    /** @return array{breadcrumbs: array<string, string>} */
    public static function meta(string $title, string|null $path = null): array
    {
        return [self::METADATA_KEY => [$path !== null ? ltrim($path, '/') : '' => $title]];
    }

    public function push(string $title, string|null $href = null): self
    {
        if ($href !== null && !str_starts_with($href, '/') && !str_starts_with($href, 'http')) {
            throw new \InvalidArgumentException("Breadcrumb href must be a localized path or URL: {$href}");
        }

        $this->items[] = new Breadcrumb($title, $href);

        return $this;
    }

    /** @return list<Breadcrumb> */
    public function resolve(Route|null $route = null): array
    {
        $static = [];

        /** @var array<string, string> $meta */
        $meta = $route?->getMetadata(self::METADATA_KEY, []) ?? [];

        foreach ($meta as $path => $title) {
            $static[] = new Breadcrumb(__($title), $path !== '' ? to($path) : null);
        }

        return [...$static, ...$this->items];
    }
}
