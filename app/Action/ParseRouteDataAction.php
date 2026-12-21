<?php

namespace App\Action;

use App\Action\Acp\DeduceTplFromControllerAction;
use App\Action\Acp\GetControllerBasenameAction;
use App\Action\Acp\GetControllerClassnameAction;
use App\Domain\RouteData;

class ParseRouteDataAction
{
    public function __construct(
        private GetControllerBasenameAction $getControllerBasename,
        private GetControllerClassnameAction $getControllerClassname,
        private DeduceTplFromControllerAction $deduceTplFromController,
    ) {}

    public function execute(): RouteData
    {
        $action = \Route::currentRouteAction() ?? '';
        $method = $this->method($action);
        $controller = $this->getControllerClassname->execute($action);
        $controllerBasename = $this->getControllerBasename->execute($action);
        $tpl = $this->deduceTplFromController->execute($controllerBasename);

        return new RouteData(
            $tpl,
            $this->view($tpl, $method),
            $controller,
        );
    }

    private function method(string $action): string|null
    {
        if (!str_contains($action, '@')) {
            return null;
        }

        return str($action)
            ->explode('@')
            ->last();
    }

    private function view(string $tpl, string|null $method): string
    {
        if ($method === null) {
            return $tpl;
        }

        return str($tpl)->append('.', str($method)->snake());
    }
}
