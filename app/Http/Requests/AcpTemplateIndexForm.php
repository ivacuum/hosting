<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpTemplateIndexForm extends FormRequest
{
    public readonly string $filter;
    public readonly string|null $finished;
    public readonly bool|null $translated;

    public function rules(): array
    {
        return [
            'filter' => ['nullable', 'string'],
            'finished' => ['nullable', 'string', Rule::in(['yes', 'any'])],
            'translated' => ['nullable', 'boolean'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->filter = $this->string('filter', strict: true)->toString();
        $this->finished = $this->input('finished');
        $this->translated = $this->input('translated') !== null
            ? $this->boolean('translated')
            : null;
    }
}
