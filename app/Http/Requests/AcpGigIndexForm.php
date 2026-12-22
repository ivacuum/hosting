<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcpGigIndexForm extends FormRequest
{
    public readonly int|null $artistId;

    public function rules(): array
    {
        return [
            'artist_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->artistId = $this->input('artist_id') !== null
            ? $this->integer('artist_id')
            : null;
    }
}
