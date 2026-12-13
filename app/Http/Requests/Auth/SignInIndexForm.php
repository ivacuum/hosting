<?php

namespace App\Http\Requests\Auth;

use App\Action\SanitizeRelativeRedirectAction;
use Illuminate\Foundation\Http\FormRequest;

class SignInIndexForm extends FormRequest
{
    public readonly string|null $goto;

    public function rules(): array
    {
        return [
            'goto' => ['nullable', 'string'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->goto = app(SanitizeRelativeRedirectAction::class)->execute($this->input('goto'));
    }
}
