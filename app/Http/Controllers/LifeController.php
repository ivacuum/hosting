<?php

namespace App\Http\Controllers;

use App\Domain\Life\Action\GetMyVisibleGigsAction;
use App\Domain\Life\Action\GetMyVisibleTripsAction;
use App\Domain\Life\Action\GetTripCountByCitiesAction;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Country;
use App\Domain\Life\Models\Gig;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\GigPublishedScope;
use App\Domain\Life\Scope\TripNextScope;
use App\Domain\Life\Scope\TripOfAdminScope;
use App\Domain\Life\Scope\TripPreviousScope;
use App\Domain\Life\Scope\TripPublishedScope;
use App\Domain\Life\Scope\TripVisibleScope;
use App\Domain\Life\TripStatus;
use App\Http\Requests\LifeIndexForm;
use App\Services\Breadcrumbs;
use Laravel\Head\Enums\OgType;
use Laravel\Head\HeadManager;

class LifeController
{
    public function index(
        LifeIndexForm $request,
        GetMyVisibleTripsAction $getMyVisibleTrips,
        GetMyVisibleGigsAction $getMyVisibleGigs,
        HeadManager $head,
    ) {
        $trips = $getMyVisibleTrips->execute($request->from, $request->to);
        $gigs = $getMyVisibleGigs->execute($request->from, $request->to);

        $models = collect([...$trips, ...$gigs])
            ->sortByDesc(static fn (Gig|Trip $model) => $model->date())
            ->groupBy(static fn (Gig|Trip $model) => $model->year);

        $head->feed(url(to('life/rss')), __('Заметки'));

        return view('life.index', [
            'modelsByYears' => $models,
        ]);
    }

    public function cities(GetTripCountByCitiesAction $getTripCountByCities)
    {
        $tripCount = $getTripCountByCities->execute(1);

        $cities = City::query()
            ->whereKey(array_keys($tripCount))
            ->orderBy(City::titleField())
            ->get()
            ->each(static function (City $city) use (&$tripCount) {
                $city->trips_count = $tripCount[$city->id]['total'] ?? 0;
                $city->trips_published_count = $tripCount[$city->id]['published'] ?? 0;
            });

        return view('life.cities', [
            'cities' => $cities,
        ]);
    }

    public function city(City $city, Breadcrumbs $breadcrumbs)
    {
        $trips = $city->trips()
            ->withCount('photos')
            ->tap(new TripOfAdminScope)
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
            ->push(__('Страны'), to('life/countries'))
            ->push($city->country->title, to("life/countries/{$city->country->slug}"))
            ->push($city->title);

        \Head::title($city->metaTitle())
            ->description($city->metaDescription($trips))
            ->og(
                type: OgType::Article,
            );

        return view('life.city', [
            'city' => $city,
            'modelsByYears' => $trips,
        ]);
    }

    public function countries()
    {
        return view('life.countries', [
            'countries' => Country::allWithCitiesAndTrips(1),
        ]);
    }

    public function country(Country $country, Breadcrumbs $breadcrumbs)
    {
        $trips = $country->trips()
            ->withCount('photos')
            ->tap(new TripOfAdminScope)
            ->tap(new TripVisibleScope)
            ->get()
            ->groupBy(static fn (Trip $model) => $model->year);

        $breadcrumbs->push($country->title, to("life/countries/{$country->slug}"));

        event(new \App\Events\Stats\CountryViewed($country->id));

        \Head::title($country->metaTitle())
            ->description($country->metaDescription($trips))
            ->og(
                type: OgType::Article,
            );

        return view('life.country', [
            'country' => $country,
            'modelsByYears' => $trips,
        ]);
    }

    public function gig(Gig $gig, Breadcrumbs $breadcrumbs)
    {
        $tpl = $gig->template();

        abort_unless(view()->exists($tpl), 404);

        $breadcrumbs
            ->push(__('Концерты'), to('life/gigs'))
            ->push($gig->title);

        event(new \App\Events\Stats\GigViewed($gig->id));

        \Head::title($gig->metaTitle())
            ->description($gig->metaDescription())
            ->og(
                type: OgType::Article,
                image: $gig->meta_image ?: null,
            );

        return view($tpl, [
            'gig' => $gig,
            'slug' => "gigs/{$gig->slug}", // Для собственных фотографий в тексте истории
            'timeline' => $gig->artistTimeline(),
        ]);
    }

    public function gigs(HeadManager $head)
    {
        $gigs = Gig::query()
            ->orderByDesc('date')
            ->get()
            ->groupBy(static fn (Gig $model) => $model->date->year);

        $head->feed(url(to('life/gigs/rss')), __('Концерты'));

        return view('life.gigs', [
            'gigs' => $gigs,
        ]);
    }

    public function page(string $page, Breadcrumbs $breadcrumbs)
    {
        if ($page === 'japanese') {
            return redirect(to('japanese'), 301);
        }

        if ($trip = $this->getTrip($page)) {
            return $this->trip($trip, $breadcrumbs);
        }

        if ($city = City::query()->where('slug', $page)->first()) {
            return $this->city($city, $breadcrumbs);
        }

        if ($gig = $this->getGig($page)) {
            return $this->gig($gig, $breadcrumbs);
        }

        abort(404);
    }

    public function trip(Trip $trip, Breadcrumbs $breadcrumbs)
    {
        $tpl = $trip->template();

        abort_unless(view()->exists($tpl), 404);

        $breadcrumbs
            ->push(__('Страны'), to('life/countries'))
            ->push($trip->city->country->title, to("life/countries/{$trip->city->country->slug}"))
            ->push($trip->city->title, to("life/{$trip->city->slug}"))
            ->push($trip->localizedDate());

        event(new \App\Events\Stats\TripViewed($trip->id));

        $nextTrips = $trip->tap(new TripNextScope($trip))->get();

        \Head::title($trip->metaTitle())
            ->description($trip->metaDescription())
            ->og(
                type: OgType::Article,
                image: $trip->metaImage() ?: null,
            );

        return view($tpl, [
            'trip' => $trip,
            'comments' => true,
            'timeline' => $trip->cityTimeline(),
            'nextTrips' => $nextTrips,
            'previousTrips' => $trip->tap(new TripPreviousScope($trip, $nextTrips->count()))
                ->get()
                ->reverse(),
        ]);
    }

    protected function getGig(string $slug): Gig|null
    {
        return Gig::query()
            ->where('slug', $slug)
            ->tap(new GigPublishedScope)
            ->first();
    }

    protected function getTrip(string $slug): Trip|null
    {
        return Trip::query()
            ->withCount('photos')
            ->where('slug', $slug)
            ->tap(new TripOfAdminScope)
            ->tap(new TripPublishedScope)
            ->first();
    }
}
