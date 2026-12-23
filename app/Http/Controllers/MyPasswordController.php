<?php

namespace App\Http\Controllers;

use App\Domain\SessionKey;
use App\Http\Requests\MyPasswordUpdateForm;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Hashing\Hasher;

class MyPasswordController
{
    public function edit(#[CurrentUser] User $user)
    {
        return view('my.password', [
            'hasPassword' => !empty($user->password),
        ]);
    }

    public function update(MyPasswordUpdateForm $request, Hasher $hash, #[CurrentUser] User $user)
    {
        if ($request->userHasPassword() && $request->isPasswordInvalid($hash, $user)) {
            return back()->withErrors(['password' => __('Неверно введен текущий пароль')]);
        }

        $user->password = $request->newPassword;
        $user->save();

        // Можно будет включить, когда хэш пароля будет сохранен в сессии
        // Auth::logoutOtherDevices($request->newPassword);

        $request->session()->regenerate(true);

        event(new \App\Events\Stats\MyPasswordChanged);

        return back()->with(SessionKey::FlashMessage->value, __('Изменения сохранены'));
    }
}
