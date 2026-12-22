<?php

namespace App\Http\Requests;

use App\Domain\CommentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpCommentIndexForm extends FormRequest
{
    public readonly CommentStatus|null $status;
    public readonly int|null $newsId;
    public readonly int|null $tripId;
    public readonly int|null $userId;
    public readonly int|null $issueId;
    public readonly int|null $magnetId;

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(CommentStatus::class)],
            'news_id' => ['nullable', 'integer', 'min:1'],
            'trip_id' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'issue_id' => ['nullable', 'integer', 'min:1'],
            'magnet_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->status = $this->enum('status', CommentStatus::class);
        $this->newsId = $this->input('news_id') !== null ? $this->integer('news_id') : null;
        $this->tripId = $this->input('trip_id') !== null ? $this->integer('trip_id') : null;
        $this->userId = $this->input('user_id') !== null ? $this->integer('user_id') : null;
        $this->issueId = $this->input('issue_id') !== null ? $this->integer('issue_id') : null;
        $this->magnetId = $this->input('magnet_id') !== null ? $this->integer('magnet_id') : null;
    }
}
