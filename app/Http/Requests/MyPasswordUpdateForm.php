<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\HtmlFormInfrastructureRules;
use App\Rules\PasswordRule;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MyPasswordUpdateForm extends FormRequest
{
    public readonly string $newPassword;
    public readonly string|null $currentPassword;

    public function isPasswordInvalid(Hasher $hash, User $user): bool
    {
        return !$hash->check($this->currentPassword, $user->password);
    }

    public function rules(): array
    {
        return [
            ...HtmlFormInfrastructureRules::rules(),
            'password' => [Rule::requiredIf($this->userHasPassword()), 'nullable', 'string'],
            'new_password' => PasswordRule::rules(),
        ];
    }

    public function userHasPassword(): bool
    {
        return !empty($this->user()->password);
    }

    #[\Override]
    protected function passedValidation()
    {
        $this->newPassword = $this->input('new_password');
        $this->currentPassword = $this->input('password');
    }
}
