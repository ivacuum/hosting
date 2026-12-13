<?php

namespace App\Http\Requests\Auth;

use App\Action\SanitizeRelativeRedirectAction;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields(false)]
class VkRedirectForm extends FormRequest
{
    public readonly string|null $goto;
    public readonly bool $shouldRevoke;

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
        $this->shouldRevoke = $this->boolean('revoke');
    }
}
