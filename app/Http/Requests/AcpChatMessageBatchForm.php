<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpChatMessageBatchForm extends FormRequest
{
    /** @var list<int> */
    public readonly array $ids;
    public readonly string|null $action;

    public function rules(): array
    {
        return [
            'ids' => ['array'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['nullable', 'string', Rule::in(['delete', 'hide', 'publish'])],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->ids = array_values(array_map('intval', $this->input('ids', [])));
        $this->action = $this->input('action');
    }
}
