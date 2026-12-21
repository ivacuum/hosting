<?php

namespace App\Action\Acp;

use App\Action\ParseRouteDataAction;
use App\Services\Breadcrumbs;
use App\Utilities\AcpHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class ResponseToCreateAction
{
    public function __construct(
        private AcpHelper $acp,
        private Breadcrumbs $breadcrumbs,
        private ParseRouteDataAction $parseRouteData,
    ) {}

    public function execute(Model $model): View
    {
        $tpl = $this->parseRouteData->execute()->tpl;

        $this->breadcrumbs
            ->push(__("{$tpl}.index"), $this->acp->index($model))
            ->push(__("{$tpl}.create"));

        return view('acp.livewire-create', [
            'model' => $model,
        ]);
    }
}
