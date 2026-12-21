<?php

namespace App\Domain\Life\Models;

use App\Domain\HasBreadcrumb;
use App\Domain\Life\Action\GetTripCountByCitiesAction;
use App\Domain\Life\FlagCode;
use App\Domain\Life\Observer\CountryObserver;
use App\Domain\Life\Policy\CountryPolicy;
use App\Traits;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property string $title_ru
 * @property string $title_en
 * @property string $slug
 * @property string $emoji
 * @property string $hashtags
 * @property int $views
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property \Illuminate\Database\Eloquent\Collection<int, City> $cities
 * @property \Illuminate\Database\Eloquent\Collection<int, Trip> $trips
 * @property-read int $cities_count
 * @property-read string $title
 * @property int $trips_count
 * @property int $trips_published_count
 *
 * @mixin \Eloquent
 */
#[ObservedBy(CountryObserver::class)]
#[UsePolicy(CountryPolicy::class)]
class Country extends Model implements HasBreadcrumb
{
    use Traits\HasLocalizedTitle;
    use Traits\HasTripsMetaDescription;

    #[\Override]
    protected $attributes = [
        'emoji' => '',
    ];

    // Relations
    public function cities(): HasMany
    {
        return $this->hasMany(City::class)
            ->orderBy(City::titleField());
    }

    /** @return HasManyThrough<Trip, City, $this> */
    public function trips(): HasManyThrough
    {
        return $this->hasManyThrough(Trip::class, City::class)
            ->orderBy('date_start');
    }

    // Methods
    public static function allWithCitiesAndTrips(int $userId = 0)
    {
        $tripCount = resolve(GetTripCountByCitiesAction::class)->execute($userId);

        $cities = City::query()
            ->whereKey(array_keys($tripCount))
            ->get()
            ->each(static function (City $city) use (&$tripCount) {
                $city->trips_count = $tripCount[$city->id]['total'] ?? 0;
                $city->trips_published_count = $tripCount[$city->id]['published'] ?? 0;
            })
            ->sortBy(Trip::titleField());

        $countries = $cities->groupBy('country_id');

        return self::query()
            ->whereKey($countries->keys())
            ->get()
            ->each(static function (self $country) use ($countries) {
                $country->setRelation('cities', $countries[$country->id]);

                $country->trips_count = $country->cities->sum->trips_count;
                $country->trips_published_count = $country->cities->sum->trips_published_count;
            })
            ->sortBy(static::titleField());
    }

    public static function allWithPublishedTrips(int $userId = 0)
    {
        $tripCount = resolve(GetTripCountByCitiesAction::class)->execute($userId);
        $cityIds = array_keys(array_filter(
            $tripCount,
            static fn (array $counts) => $counts['published'] > 0,
        ));

        $cities = City::query()
            ->whereKey($cityIds)
            ->get()
            ->each(static function (City $city) use (&$tripCount) {
                $city->trips_count = $tripCount[$city->id]['published'] ?? 0;
            });

        $countries = $cities->groupBy('country_id');

        return self::query()
            ->whereKey($countries->keys())
            ->get()
            ->each(static function (self $country) use ($countries) {
                $country->trips_count = $countries[$country->id]->sum->trips_count;
            })
            ->sortBy(static::titleField());
    }

    public function breadcrumb(): string
    {
        return "{$this->emoji} {$this->title}";
    }

    public function flagUrl(): string
    {
        return ($code = FlagCode::fromSlug($this->slug))
            ? "https://ivacuum.org/i/flags/svg/{$code}.svg"
            : 'https://life.ivacuum.org/0.gif';
    }

    public function initial(): string
    {
        return mb_substr($this->title, 0, 1);
    }

    public function metaTitle(): string
    {
        return "{$this->emoji} {$this->title}";
    }

    public function www(): string
    {
        return to('life/countries/{slug}', $this->slug);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'views' => 'int',
        ];
    }
}
