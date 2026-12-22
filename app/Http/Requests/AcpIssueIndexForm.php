<?php

namespace App\Http\Requests;

use App\Domain\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpIssueIndexForm extends FormRequest
{
    public readonly IssueStatus|null $status;
    public readonly int|null $userId;

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(IssueStatus::class)],
            'user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->status = $this->enum('status', IssueStatus::class);
        $this->userId = $this->input('user_id') !== null
            ? $this->integer('user_id')
            : null;
    }
}
