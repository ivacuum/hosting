<?php

namespace App\Http\Controllers;

use App\Domain\Life\Action\GetTripCountByCitiesAction;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripVisibleScope;
use App\Domain\Life\TripStatus;
use App\Models\User;
use App\Services\Breadcrumbs;
use Laravel\Head\Enums\OgType;

class UserTravelCityController extends UserTravelController
{
    public function index(User $traveler, GetTripCountByCitiesAction $getTripCountByCities, Breadcrumbs $breadcrumbs)
    {
        $tripCount = $getTripCountByCities->execute($traveler->id);

        $cities = City::query()
            ->whereKey(array_keys($tripCount))
            ->orderBy(City::titleField())
            ->get()
            ->each(static function (City $city) use (&$tripCount) {
                $city->trips_count = $tripCount[$city->id]['total'] ?? 0;
                $city->trips_published_count = $tripCount[$city->id]['published'] ?? 0;
            });

        $breadcrumbs
            ->push(__('Заметки'), to("@{$traveler->login}/travel"))
            ->push(__('Города'));

        return view('user-travel.cities', ['cities' => $cities]);
    }

    public function show(User $traveler, City $city, Breadcrumbs $breadcrumbs)
    {
        $trips = $city->trips()
            ->whereBelongsTo($traveler)
            ->withCount('photos')
            ->tap(new TripVisibleScope)
            ->get();

        $publishedTrips = $trips->where('status', TripStatus::Published);

        event(new \App\Events\Stats\CityViewed($city->id));

        if ($publishedTrips->containsOneItem()) {
            /** @var Trip $trip */
            $trip = $publishedTrips->first();

            return redirect($trip->www());
        }

        $trips = $trips->groupBy(static fn (Trip $model) => $model->year);

        $breadcrumbs
            ->push(__('Заметки'), to("@{$traveler->login}/travel"))
            ->push(__('Страны'), to("@{$traveler->login}/travel/countries"))
            ->push($city->country->title, to("@{$traveler->login}/travel/countries/{$city->country->slug}"))
            ->push($city->title);

        \Head::title($city->title)
            ->description($city->metaDescription($trips))
            ->og(
                type: OgType::Article,
            );

        return view('user-travel.city', [
            'city' => $city,
            'modelsByYears' => $trips,
        ]);
    }
}
