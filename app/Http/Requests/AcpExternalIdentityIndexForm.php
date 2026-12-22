<?php

namespace App\Http\Requests;

use App\Domain\ExternalIdentityProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpExternalIdentityIndexForm extends FormRequest
{
    public readonly int|null $userId;
    public readonly ExternalIdentityProvider|null $provider;

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'min:0'],
            'provider' => ['nullable', Rule::enum(ExternalIdentityProvider::class)],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->userId = $this->input('user_id') !== null
            ? $this->integer('user_id')
            : null;
        $this->provider = $this->enum('provider', ExternalIdentityProvider::class);
    }
}
