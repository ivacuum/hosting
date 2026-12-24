<?php

namespace App\Domain\Magnet\Action;

use App\Domain\Magnet\Models\Magnet;
use App\Domain\Magnet\SearchSynonym;
use Foolz\SphinxQL\SphinxQL;
use Illuminate\Container\Attributes\Config;
use Laravel\Scout\Builder;

class SearchForMagnetIdsAction
{
    public function __construct(
        #[Config('scout.driver')]
        private string $scoutDriver,
    ) {}

    public function execute(string $q, int|null $categoryId, bool $fulltext): mixed
    {
        return match ($this->scoutDriver) {
            'collection' => $this->collection($q, $categoryId),
            default => $this->sphinx($q, $categoryId, $fulltext),
        };
    }

    private function collection(string $q, int|null $categoryId)
    {
        return Magnet::search($q)
            ->when($categoryId, static fn (Builder $query) => $query->whereIn('category_id', \TorrentCategoryHelper::selfAndDescendantsIds($categoryId)))
            ->raw()['results'];
    }

    private function sphinx(string $q, int|null $categoryId, bool $fulltext)
    {
        return Magnet::search($q, static function (SphinxQL $builder) use ($categoryId, $fulltext, $q) {
            $builder = $builder->match(
                $fulltext ? '*' : 'title',
                SearchSynonym::addSynonymsToQuery($q),
                true
            );

            if ($categoryId) {
                $builder = $builder->where('category_id', 'IN', \TorrentCategoryHelper::selfAndDescendantsIds($categoryId));
            }

            return $builder->execute();
        })->raw();
    }
}
