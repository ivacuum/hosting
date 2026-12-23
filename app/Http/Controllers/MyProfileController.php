<?php

namespace App\Http\Controllers;

use App\Domain\SessionKey;
use App\Http\Requests\MyProfileUpdateForm;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class MyProfileController
{
    public function edit()
    {
        return view('my.profile');
    }

    public function update(MyProfileUpdateForm $request, #[CurrentUser] User $user)
    {
        $user->email = $request->email;
        $user->login = $request->username;
        $user->save();

        event(new \App\Events\Stats\MyProfileChanged);

        return back()->with(SessionKey::FlashMessage->value, __('Изменения сохранены'));
    }
}
