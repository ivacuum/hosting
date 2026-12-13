<?php

namespace App\Http\Requests;

use App\Action\SanitizeRelativeRedirectAction;
use Illuminate\Foundation\Http\FormRequest;

class MailClickForm extends FormRequest
{
    public readonly string $goto;
    public readonly bool $isSigned;

    public function rules(): array
    {
        return [
            'goto' => ['sometimes', 'required', 'string'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->isSigned = $this->hasValidSignature();
        $this->goto = $this->resolveGoto();
    }

    private function resolveGoto(): string
    {
        $goto = $this->input('goto', '/');

        if ($this->isSigned) {
            return $goto;
        }

        $destination = app(SanitizeRelativeRedirectAction::class)->execute($goto);

        abort_if($destination === null, 403);

        return $destination;
    }
}
