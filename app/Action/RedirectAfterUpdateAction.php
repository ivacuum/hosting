<?php

namespace App\Action;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectAfterUpdateAction
{
    public function __construct(
        private Request $request,
        private ParseRouteDataAction $parseRouteData,
        private SanitizeRelativeRedirectAction $sanitizeRelativeRedirect,
    ) {}

    public function execute(Model $model, string $method = 'index'): RedirectResponse
    {
        $goto = $this->sanitizeRelativeRedirect->execute($this->request->input('goto'));
        $controller = $this->parseRouteData->execute()->controller;

        if ($this->request->exists('_save')) {
            return $goto
                ? redirect(path([$controller, 'edit'], [$model, 'goto' => $goto]))
                : redirect(path([$controller, 'edit'], $model));
        }

        return $goto
            ? redirect($goto)
            : redirect(path([$controller, $method]));
    }
}
