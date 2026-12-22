<?php

namespace App\Http\Requests;

use App\Domain\Magnet\MagnetStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpMagnetIndexForm extends FormRequest
{
    public readonly string|null $q;
    public readonly MagnetStatus|null $status;
    public readonly int|null $userId;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(MagnetStatus::class)],
            'user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->q = $this->input('q');
        $this->status = $this->enum('status', MagnetStatus::class);
        $this->userId = $this->input('user_id') !== null
            ? $this->integer('user_id')
            : null;
    }
}
