<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpImageIndexForm extends FormRequest
{
    public readonly int|null $year;
    public readonly int|null $userId;
    public readonly string|null $imageSize;

    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'min:2009', 'max:2100'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'image_size' => ['nullable', 'string', Rule::in(['original'])],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->year = $this->input('year') !== null ? $this->integer('year') : null;
        $this->userId = $this->input('user_id') !== null ? $this->integer('user_id') : null;
        $this->imageSize = $this->input('image_size');
    }
}
