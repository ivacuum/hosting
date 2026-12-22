<?php

namespace App\Http\Requests;

use App\Domain\ChatMessageStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpChatMessageIndexForm extends FormRequest
{
    public readonly ChatMessageStatus|null $status;
    public readonly int|null $userId;

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ChatMessageStatus::class)],
            'user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->status = $this->enum('status', ChatMessageStatus::class);
        $this->userId = $this->input('user_id') !== null
            ? $this->integer('user_id')
            : null;
    }
}
