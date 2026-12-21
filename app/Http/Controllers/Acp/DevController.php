<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Acp\Dev\TemplatesController;
use Illuminate\Http\RedirectResponse;

class DevController
{
    public function index(): RedirectResponse
    {
        return redirect(path([TemplatesController::class, 'index']));
    }

    public function svg()
    {
        $icons = [];

        foreach (glob(resource_path('svg/*.svg')) as $icon) {
            $icons[] = basename($icon, '.svg');
        }

        return view('acp.dev.svg', ['icons' => $icons]);
    }
}
