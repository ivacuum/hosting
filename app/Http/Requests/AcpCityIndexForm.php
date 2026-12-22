<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcpCityIndexForm extends FormRequest
{
    public readonly string|null $q;
    public readonly int|null $countryId;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string'],
            'country_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->q = $this->input('q');
        $this->countryId = $this->input('country_id') !== null
            ? $this->integer('country_id')
            : null;
    }
}
