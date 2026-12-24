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

    public function execute(
        Model $model,
        string|null $goto,
        bool $shouldStay,
        string $method = 'index',
    ): RedirectResponse {
        $goto = $this->sanitizeRelativeRedirect->execute($goto);
        $controller = $this->parseRouteData->execute()->controller;

        if ($shouldStay) {
            return $goto
                ? redirect(path([$controller, 'edit'], [$model, 'goto' => $goto]))
                : redirect(path([$controller, 'edit'], $model));
        }

        return $goto
            ? redirect($goto)
            : redirect(path([$controller, $method]));
    }
}
