<?php

namespace App\Livewire\Acp;

use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Country;
use App\Domain\Life\Rule\LifeSlug;
use App\Domain\Spatial\Point;
use App\Livewire\WithCountryIds;
use App\Livewire\WithGoto;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

class CityForm extends Component
{
    use WithCountryIds;
    use WithGoto;

    #[Locked]
    public int|null $id = null;

    public int|null $countryId = null;

    #[Validate(['nullable', 'string'])]
    public string|null $lat = null;

    #[Validate(['nullable', 'string'])]
    public string|null $lon = null;

    #[Validate('string')]
    public string|null $iata = '';

    public string|null $slug = '';

    public string|null $hashtags = '';

    #[Validate('required')]
    public string|null $titleEn = '';

    #[Validate('required')]
    public string|null $titleRu = '';

    public function mount(): void
    {
        if ($this->id) {
            $city = City::query()->findOrFail($this->id);

            $this->lat = $city->point?->lat;
            $this->lon = $city->point?->lon;
            $this->iata = $city->iata;
            $this->slug = $city->slug;
            $this->titleEn = $city->title_en;
            $this->titleRu = $city->title_ru;
            $this->hashtags = $city->hashtags;
            $this->countryId = $city->country_id;
        }
    }

    #[Authorize('create', City::class)]
    public function submit()
    {
        $this->validate();

        $city = $this->id
            ? City::query()->findOrFail($this->id)
            : new City;

        $city->iata = $this->iata;
        $city->slug = $this->slug;
        $city->point = filled($this->lat) && filled($this->lon)
            ? new Point($this->lat, $this->lon)
            : null;
        $city->hashtags = $this->hashtags;
        $city->title_en = $this->titleEn;
        $city->title_ru = $this->titleRu;
        $city->country_id = $this->countryId;
        $city->save();

        return redirect()->to($this->goto ?? to('acp/cities'));
    }

    public function updatedLat(): void
    {
        if ($this->lat !== null && str_contains($this->lat, ', ')) {
            [$this->lat, $this->lon] = explode(', ', $this->lat);
        }
    }

    protected function rules(): array
    {
        return [
            'slug' => LifeSlug::rules(City::query()->find($this->id) ?? new City),
            'countryId' => ['required', 'integer', Rule::exists(Country::class, 'id')],
        ];
    }
}
