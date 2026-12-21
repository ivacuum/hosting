<?php

namespace App\Action\Acp;

use App\Action\ParseRouteDataAction;
use App\Domain\HasBreadcrumb;
use App\Services\Breadcrumbs;
use App\Utilities\AcpHelper;
use Illuminate\Database\Eloquent\Model;

class ResponseToShowAction
{
    public function __construct(
        private AcpHelper $acp,
        private Breadcrumbs $breadcrumbs,
        private GetModelAccessibleRelationsAction $getModelAccessibleRelations,
        private ParseRouteDataAction $parseRouteData,
    ) {}

    public function execute(Model&HasBreadcrumb $model, array $showWithCount = [])
    {
        $routeData = $this->parseRouteData->execute();

        $this->breadcrumbs
            ->push(__("{$routeData->tpl}.index"), $this->acp->index($model))
            ->push($model->breadcrumb());

        return \View::first([$routeData->view, 'acp.show'], [
            'model' => $model,
            'modelTpl' => str($model::class)
                ->afterLast('\\')
                ->snake('-'),
            'modelRelations' => $this->getModelAccessibleRelations->execute($model, $showWithCount),
        ]);
    }
}
