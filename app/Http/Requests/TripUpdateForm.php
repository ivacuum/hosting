<?php

namespace App\Http\Requests;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\Rule\TripSlug;
use App\Domain\Life\TripStatus;
use App\Models\User;
use App\Rules\HtmlFormInfrastructureRules;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class TripUpdateForm extends FormRequest
{
    public readonly int $cityId;
    public readonly string $slug;
    public readonly bool $shouldStay;
    public readonly TripStatus $status;
    public readonly string|null $goto;
    public readonly string|null $titleEn;
    public readonly string|null $titleRu;
    public readonly string|null $markdown;
    public readonly CarbonImmutable $dateEnd;
    public readonly CarbonImmutable $dateStart;

    public function rules(
        #[RouteParameter('trip')] Trip|null $trip,
        #[CurrentUser] User $user,
    ): array {
        return [
            ...HtmlFormInfrastructureRules::rules(),
            '_save' => ['nullable'],
            'goto' => ['nullable', 'string'],
            'slug' => [
                'bail',
                'required',
                new TripSlug,
                'max:255',
                Rule::unique(Trip::class, 'slug')
                    ->where('user_id', $user->id)
                    ->ignore($trip),
            ],
            'status' => [
                'required',
                new Enum(TripStatus::class),
            ],
            'city_id' => 'required|integer|min:1',
            'markdown' => ['nullable', 'string'],
            'title_ru' => [Rule::requiredIf($trip !== null), 'nullable', 'string', 'max:255'],
            'title_en' => [Rule::requiredIf($trip !== null), 'nullable', 'string', 'max:255'],
            'date_end' => ['required', 'date_format:Y-m-d,Y-m-d H:i:s', 'after_or_equal:date_start'],
            'date_start' => ['required', 'date_format:Y-m-d,Y-m-d H:i:s'],
        ];
    }

    #[\Override]
    protected function passedValidation(): void
    {
        $this->goto = $this->input('goto');
        $this->slug = $this->input('slug');
        $this->cityId = $this->integer('city_id');
        $this->status = $this->enum('status', TripStatus::class);
        $this->dateEnd = $this->date('date_end')->toImmutable();
        $this->titleEn = $this->input('title_en');
        $this->titleRu = $this->input('title_ru');
        $this->markdown = $this->input('markdown');
        $this->dateStart = $this->date('date_start')->toImmutable();
        $this->shouldStay = $this->exists('_save');
    }
}
