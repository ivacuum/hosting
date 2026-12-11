<?php

namespace App\Livewire\Acp;

use App\Domain\Life\GigStatus;
use App\Domain\Life\Models\Artist;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Gig;
use App\Domain\Life\Rule\LifeSlug;
use App\Livewire\WithArtistIds;
use App\Livewire\WithCityIds;
use App\Livewire\WithGoto;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

class GigForm extends Component
{
    use WithArtistIds;
    use WithCityIds;
    use WithGoto;

    #[Locked]
    public int|null $id = null;

    #[Locked]
    public int|null $sourceId = null;

    public int|null $cityId = null;
    public int|null $artistId = null;
    public string|null $slug = '';

    #[Validate('required')]
    public string|null $titleEn = '';

    #[Validate('required')]
    public string|null $titleRu = '';

    public string|null $metaImage = '';
    public string|null $metaDescriptionEn = '';
    public string|null $metaDescriptionRu = '';
    public GigStatus $status = GigStatus::Published;
    public CarbonImmutable|string|null $date = '';

    public function mount(): void
    {
        if ($this->id) {
            $gig = Gig::query()->findOrFail($this->id);

            $this->date = $gig->date->toDateTimeLocalString();
            $this->slug = $gig->slug;
            $this->cityId = $gig->city_id;
            $this->status = $gig->status;
            $this->titleEn = $gig->title_en;
            $this->titleRu = $gig->title_ru;
            $this->artistId = $gig->artist_id;
            $this->metaImage = $gig->meta_image;
            $this->metaDescriptionEn = $gig->meta_description_en;
            $this->metaDescriptionRu = $gig->meta_description_ru;
        } else {
            $this->date = today()->toDateTimeLocalString();
            $this->slug = 'artist.' . now()->year;

            if ($this->sourceId) {
                $gig = Gig::query()->findOrFail($this->sourceId);

                $this->date = $gig->date->toDateTimeLocalString();
                $this->slug = $gig->slug;
                $this->cityId = $gig->city_id;
                $this->status = GigStatus::Inactive;
                $this->titleEn = $gig->title_en;
                $this->titleRu = $gig->title_ru;
                $this->artistId = $gig->artist_id;
                $this->metaImage = $gig->meta_image;
                $this->metaDescriptionEn = $gig->meta_description_en;
                $this->metaDescriptionRu = $gig->meta_description_ru;
            }
        }
    }

    #[Authorize('create', Gig::class)]
    public function submit()
    {
        $this->validate();
        $this->store();

        return redirect()->to($this->goto ?? to('acp/gigs'));
    }

    public function updatedArtistId(): void
    {
        $artist = Artist::query()->find($this->artistId);

        if ($artist) {
            $this->slug = "{$artist->slug}." . now()->year;
            $this->titleEn = $artist->title;
            $this->titleRu = $artist->title;
        }
    }

    protected function rules(): array
    {
        return [
            'date' => 'required|date',
            'slug' => LifeSlug::rules(Gig::query()->find($this->id) ?? new Gig),
            'cityId' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'status' => 'required',
            'artistId' => ['required', 'integer', Rule::exists(Artist::class, 'id')],
            'metaImage' => 'string',
            'metaDescriptionEn' => 'string',
            'metaDescriptionRu' => 'string',
        ];
    }

    private function store(): void
    {
        $gig = $this->id
            ? Gig::query()->findOrFail($this->id)
            : new Gig;

        $gig->date = $this->date;
        $gig->slug = $this->slug;
        $gig->status = $this->status;
        $gig->city_id = $this->cityId;
        $gig->title_en = $this->titleEn;
        $gig->title_ru = $this->titleRu;
        $gig->artist_id = $this->artistId;
        $gig->meta_image = $this->metaImage;
        $gig->meta_description_en = $this->metaDescriptionEn;
        $gig->meta_description_ru = $this->metaDescriptionRu;
        $gig->save();
    }
}
