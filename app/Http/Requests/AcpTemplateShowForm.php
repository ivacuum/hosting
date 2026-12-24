<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcpTemplateShowForm extends FormRequest
{
    public readonly int|null $part;
    public readonly bool $shouldConvertImages;

    public function rules(): array
    {
        return [
            'part' => ['nullable', 'integer', 'min:1'],
            'images' => ['nullable', 'boolean'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->part = $this->input('part') !== null
            ? $this->integer('part')
            : null;
        $this->shouldConvertImages = $this->boolean('images');
    }
}
