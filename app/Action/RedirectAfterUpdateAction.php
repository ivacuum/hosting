<?php

namespace App\Action;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

class RedirectAfterUpdateAction
{
    public function __construct(
        private ParseRouteDataAction $parseRouteData,
        private SanitizeRelativeRedirectAction $sanitizeRelativeRedirect,
    ) {}

    public function execute(Model $model, string $method = 'index'): RedirectResponse
    {
        $request = request();
        $goto = $this->sanitizeRelativeRedirect->execute($request->input('goto'));
        $controller = $this->parseRouteData->execute()->controller;

        if ($request->exists('_save')) {
            return $goto
                ? redirect(path([$controller, 'edit'], [$model, 'goto' => $goto]))
                : redirect(path([$controller, 'edit'], $model));
        }

        return $goto
            ? redirect($goto)
            : redirect(path([$controller, $method]));
    }
}
