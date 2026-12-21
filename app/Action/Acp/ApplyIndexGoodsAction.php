<?php

namespace App\Action\Acp;

use App\Action\ParseRouteDataAction;
use App\Domain\Sort;
use App\Domain\SortDirection;
use App\Services\Breadcrumbs;
use App\Utilities\UrlHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ApplyIndexGoodsAction
{
    public function __construct(
        private Breadcrumbs $breadcrumbs,
        private GetSortDirAction $getSortDir,
        private GetSortKeyAction $getSortKey,
        private ParseRouteDataAction $parseRouteData,
        private Request $request,
        private UrlHelper $urlHelper,
    ) {}

    public function execute(
        Model $model,
        Sort $defaultSort = new Sort('id', SortDirection::Desc),
    ): Sort {
        $sortDir = $this->getSortDir->execute($defaultSort->toString());
        $sortKey = $this->getSortKey->execute($defaultSort->toString());

        $sort = new Sort($sortKey, SortDirection::from($sortDir));

        $this->urlHelper->setSort($sort);
        $this->breadcrumbs->push(__("{$this->parseRouteData->execute()->tpl}.index"));

        view()->share([
            'q' => $this->request->input('q'),
            'model' => $model,
            'sortDir' => $sort->direction->value,
            'sortKey' => $sort->key,
            'modelTpl' => str($model::class)
                ->afterLast('\\')
                ->snake('-'),
        ]);

        return $sort;
    }
}
