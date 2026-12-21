<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Breadcrumbs;

class UserTravelController extends Controller
{
    protected User|null $traveler = null;

    private function setup(User $traveler): void
    {
        abort_unless($traveler->isActive(), 404);

        $this->traveler = $traveler;

        app(Breadcrumbs::class)->push("@{$this->traveler->login}", to("@{$this->traveler->login}"));

        view()->share(['traveler' => $this->traveler]);
    }

    #[\Override]
    public function callAction($method, $parameters)
    {
        $this->setup(...array_values($parameters));

        return parent::callAction($method, $parameters);
    }
}
