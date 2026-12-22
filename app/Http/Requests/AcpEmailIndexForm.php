<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcpEmailIndexForm extends FormRequest
{
    public readonly int|null $userId;

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'min:0'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->userId = $this->input('user_id') !== null
            ? $this->integer('user_id')
            : null;
    }
}
