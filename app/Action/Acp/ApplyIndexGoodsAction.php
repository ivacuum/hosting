<?php

namespace App\Action\Acp;

use App\Action\ParseRouteDataAction;
use App\Domain\Sort;
use App\Domain\SortDirection;
use App\Services\Breadcrumbs;
use App\Utilities\UrlHelper;
use Illuminate\Database\Eloquent\Model;

class ApplyIndexGoodsAction
{
    public function __construct(
        private Breadcrumbs $breadcrumbs,
        private ParseRouteDataAction $parseRouteData,
        private UrlHelper $urlHelper,
    ) {}

    public function execute(
        Model $model,
        Sort $defaultSort = new Sort('id', SortDirection::Desc),
    ): Sort {
        $sort = Sort::fromString(
            request()->string('sk', $defaultSort->toString(), strict: true)->toString(),
        );

        $this->urlHelper->setSort($sort);
        $this->breadcrumbs->push(__("{$this->parseRouteData->execute()->tpl}.index"));

        view()->share([
            'q' => request()->string('q', strict: true)->toString(),
            'model' => $model,
            'sortDir' => $sort->direction->value,
            'sortKey' => $sort->key,
            'modelTpl' => str($model::class)
                ->afterLast('\\')
                ->snake('-'),
            'queryParams' => array_filter(request()->query(), is_scalar(...)),
        ]);

        return $sort;
    }
}
