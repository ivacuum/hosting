<?php

namespace App\Http\Controllers;

use App\Domain\Life\Models\Country;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripVisibleScope;
use App\Models\User;
use App\Services\Breadcrumbs;
use Laravel\Head\Enums\OgType;

class UserTravelCountryController extends UserTravelController
{
    public function index(User $traveler, Breadcrumbs $breadcrumbs)
    {
        $breadcrumbs
            ->push(__('Заметки'), to("@{$traveler->login}/travel"))
            ->push(__('Страны'));

        return view('user-travel.countries', [
            'countries' => Country::allWithCitiesAndTrips($traveler->id),
        ]);
    }

    public function show(User $traveler, Country $country, Breadcrumbs $breadcrumbs)
    {
        $trips = $country->trips()
            ->whereBelongsTo($traveler)
            ->withCount('photos')
            ->tap(new TripVisibleScope)
            ->get()
            ->groupBy(static fn (Trip $model) => $model->year);

        $breadcrumbs
            ->push(__('Заметки'), to("@{$traveler->login}/travel"))
            ->push(__('Страны'), to("@{$traveler->login}/travel/countries"))
            ->push($country->title);

        event(new \App\Events\Stats\CountryViewed($country->id));

        \Head::title($country->title)
            ->description($country->metaDescription($trips))
            ->og(
                type: OgType::Article,
            );

        return view('user-travel.country', [
            'country' => $country,
            'modelsByYears' => $trips,
        ]);
    }
}
