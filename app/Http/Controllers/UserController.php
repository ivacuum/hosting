<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Scope\UserActiveScope;
use App\Services\Breadcrumbs;

class UserController
{
    public function index()
    {
        $users = User::query()
            ->tap(new UserActiveScope)
            ->orderBy('id')
            ->simplePaginate();

        return view('users.index', ['users' => $users]);
    }

    public function show(User $user, Breadcrumbs $breadcrumbs)
    {
        abort_unless($user->isActive(), 404);

        $user->loadCount(['comments', 'images', 'magnets']);

        $breadcrumbs->push($user->publicName());

        return view('users.show', ['user' => $user]);
    }
}
