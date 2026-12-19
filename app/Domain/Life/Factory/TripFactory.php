<?php

namespace App\Domain\Life\Factory;

use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\TripStatus;
use App\Factory\CommentFactory;
use App\Factory\UserFactory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class TripFactory
{
    private int|null $views = null;
    private string|null $slug = null;
    private string|null $metaImage = null;
    private string|null $englishTitle = null;
    private string|null $russianTitle = null;
    private CarbonImmutable|null $dateEnd = null;
    private CarbonImmutable|null $dateStart = null;
    private TripStatus $status = TripStatus::Published;

    private int|City|CityFactory|null $city = null;
    private int|User|UserFactory|null $user = null;
    private CommentFactory|null $commentFactory = null;

    public function create(): Trip
    {
        $trip = $this->make();
        $trip->city_id ??= ($this->city instanceof CityFactory ? $this->city : CityFactory::new())->create()->id;
        $trip->user_id ??= $this->user instanceof UserFactory
            ? $this->user->create()->id
            : 1;
        $trip->save();

        $this->commentFactory
            ?->withTrip($trip)
            ->create();

        return $trip;
    }

    #[\NoDiscard]
    public function inactive(): self
    {
        return $this->withStatus(TripStatus::Inactive);
    }

    public function make(): Trip
    {
        $trip = new Trip;

        $title = fake()->city() . ' ' . fake()->numberBetween(2000, 3000);
        $dateStart = $this->dateStart ?? CarbonImmutable::instance(fake()->dateTimeBetween('2015-01-01'))->startOfHour();
        $dateEnd = $this->dateEnd ?? $dateStart->addDays(random_int(0, 3));

        $trip->html = '';
        $trip->slug = $this->slug ?? 'trip-' . \Str::uuid();
        $trip->views = $this->views ?? fake()->optional(0.9, 0)->numberBetween(1, 10000);
        $trip->status = $this->status;
        $trip->city_id = match (true) {
            $this->city instanceof City => $this->city->id,
            is_int($this->city) => $this->city,
            default => null,
        };
        $trip->user_id = match (true) {
            $this->user instanceof User => $this->user->id,
            is_int($this->user) => $this->user,
            default => null,
        };
        $trip->date_end = $dateEnd;
        $trip->markdown = '';
        $trip->title_en = $this->englishTitle ?? $title;
        $trip->title_ru = $this->russianTitle ?? $title;
        $trip->date_start = $dateStart;
        $trip->meta_image = $this->metaImage ?? '';

        return $trip;
    }

    #[\NoDiscard]
    public function metaImage(): self
    {
        return $this->withMetaImage(fake()->numerify('test/IMG_####.jpg'));
    }

    public static function new(): self
    {
        return new self;
    }

    #[\NoDiscard]
    public function withCity(int|City|CityFactory $city): self
    {
        return clone ($this, [
            'city' => $city,
            'englishTitle' => $city instanceof City ? $city->title_en : null,
            'russianTitle' => $city instanceof City ? $city->title_ru : null,
        ]);
    }

    #[\NoDiscard]
    public function withComment(CommentFactory|null $commentFactory = null): self
    {
        return clone ($this, ['commentFactory' => $commentFactory ?? CommentFactory::new()]);
    }

    #[\NoDiscard]
    public function withDates(CarbonInterface|string $dateStart, CarbonInterface|string $dateEnd): self
    {
        return clone ($this, [
            'dateStart' => CarbonImmutable::make($dateStart),
            'dateEnd' => CarbonImmutable::make($dateEnd),
        ]);
    }

    #[\NoDiscard]
    public function withMetaImage(string $metaImage): self
    {
        return clone ($this, ['metaImage' => $metaImage]);
    }

    #[\NoDiscard]
    public function withSlug(string $slug): self
    {
        return clone ($this, ['slug' => $slug]);
    }

    #[\NoDiscard]
    public function withStatus(TripStatus $status): self
    {
        return clone ($this, ['status' => $status]);
    }

    #[\NoDiscard]
    public function withUser(int|User|UserFactory|null $user = null): self
    {
        return clone ($this, ['user' => $user ?? UserFactory::new()]);
    }

    #[\NoDiscard]
    public function withViews(int $views): self
    {
        return clone ($this, ['views' => $views]);
    }
}
