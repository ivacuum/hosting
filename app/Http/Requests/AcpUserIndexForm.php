<?php

namespace App\Http\Requests;

use App\Rules\CarbonIntervalRule;
use Carbon\CarbonInterval;
use Illuminate\Foundation\Http\FormRequest;

class AcpUserIndexForm extends FormRequest
{
    public readonly string|null $q;
    public readonly bool|null $avatar;
    public readonly CarbonInterval|null $lastLoginAt;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string'],
            'avatar' => ['nullable', 'boolean'],
            'last_login_at' => ['nullable', 'string', new CarbonIntervalRule],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->q = $this->input('q');
        $this->avatar = $this->input('avatar') !== null
            ? $this->boolean('avatar')
            : null;
        $this->lastLoginAt = $this->input('last_login_at') !== null
            ? CarbonInterval::make($this->input('last_login_at'))
            : null;
    }
}
