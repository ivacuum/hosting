<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpPhotoIndexForm extends FormRequest
{
    public readonly string|null $filter;
    public readonly int|null $onPage;
    public readonly int|null $tripId;
    public readonly int|null $tagId;

    public function rules(): array
    {
        return [
            'filter' => ['nullable', 'string', Rule::in(['no-geo', 'no-tags'])],
            'on_page' => ['nullable', 'integer', 'min:1', 'max:500'],
            'trip_id' => ['nullable', 'integer', 'min:1'],
            'tag_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->filter = $this->input('filter');
        $this->onPage = $this->input('on_page') !== null ? $this->integer('on_page') : null;
        $this->tripId = $this->input('trip_id') !== null ? $this->integer('trip_id') : null;
        $this->tagId = $this->input('tag_id') !== null ? $this->integer('tag_id') : null;
    }
}
