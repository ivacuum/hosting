<?php

namespace App\Action\Acp;

use App\Action\ParseRouteDataAction;
use App\Domain\HasBreadcrumb;
use App\Services\Breadcrumbs;
use App\Utilities\AcpHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class ResponseToEditAction
{
    public function __construct(
        private AcpHelper $acp,
        private Breadcrumbs $breadcrumbs,
        private ParseRouteDataAction $parseRouteData,
    ) {}

    public function execute(Model&HasBreadcrumb $model): View
    {
        $tpl = $this->parseRouteData->execute()->tpl;

        $this->breadcrumbs
            ->push(__("{$tpl}.index"), $this->acp->index($model))
            ->push($model->breadcrumb(), $this->acp->show($model))
            ->push(__("{$tpl}.edit"));

        return view('acp.livewire-edit', [
            'model' => $model,
            'modelTpl' => str($model::class)
                ->afterLast('\\')
                ->snake('-'),
        ]);
    }
}
