<?php

namespace App\Http\Requests;

use App\Domain\SocialMedia\SocialMediaPostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpSocialMediaPostIndexForm extends FormRequest
{
    public readonly SocialMediaPostStatus $status;

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(SocialMediaPostStatus::class)],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->status = $this->enum('status', SocialMediaPostStatus::class, SocialMediaPostStatus::Queued);
    }
}
