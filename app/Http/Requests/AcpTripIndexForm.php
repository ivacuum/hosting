<?php

namespace App\Http\Requests;

use App\Domain\Life\TripStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcpTripIndexForm extends FormRequest
{
    public readonly string|null $q;
    public readonly TripStatus|null $status;
    public readonly int|null $cityId;
    public readonly int|null $countryId;
    public readonly string|null $userId;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(TripStatus::class)],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'country_id' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'string', 'regex:/^(other|[1-9]\d*)$/'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->q = $this->input('q');
        $this->status = $this->enum('status', TripStatus::class);
        $this->cityId = $this->input('city_id') !== null ? $this->integer('city_id') : null;
        $this->countryId = $this->input('country_id') !== null ? $this->integer('country_id') : null;
        $this->userId = $this->input('user_id');
    }
}
