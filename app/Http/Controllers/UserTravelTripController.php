<?php

namespace App\Http\Controllers;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripNextScope;
use App\Domain\Life\Scope\TripPreviousScope;
use App\Domain\Life\Scope\TripVisibleScope;
use App\Domain\Life\TripStatus;
use App\Http\Requests\LifeIndexForm;
use App\Models\User;
use App\Services\Breadcrumbs;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Head\Enums\OgType;

class UserTravelTripController extends UserTravelController
{
    public function index(User $traveler, LifeIndexForm $request, Breadcrumbs $breadcrumbs)
    {
        $trips = Trip::query()
            ->select(Trip::LIST_COLUMNS)
            ->withCount('photos')
            ->whereBelongsTo($traveler)
            ->tap(new TripVisibleScope)
            ->when($request->from, static fn (Builder $query) => $query->where('date_start', '>=', $request->from))
            ->when($request->to, static fn (Builder $query) => $query->where('date_start', '<=', $request->to))
            ->orderBy('date_start', $request->from || $request->to ? 'asc' : 'desc')
            ->get()
            ->groupBy(static fn (Trip $model) => $model->year);

        $breadcrumbs->push(__('Заметки'));

        return view('user-travel.index', ['modelsByYears' => $trips]);
    }

    public function show(User $traveler, string $slug, Breadcrumbs $breadcrumbs)
    {
        $trip = Trip::query()
            ->withCount('photos')
            ->whereBelongsTo($traveler)
            ->where('slug', $slug)
            ->where('status', TripStatus::Published)
            ->sole();

        $breadcrumbs
            ->push(__('Заметки'), to("@{$traveler->login}/travel"))
            ->push(__('Страны'), to("@{$traveler->login}/travel/countries"))
            ->push($trip->city->country->title, to("@{$traveler->login}/travel/countries/{$trip->city->country->slug}"))
            ->push($trip->city->title, to("@{$traveler->login}/travel/cities/{$trip->city->slug}"))
            ->push($trip->localizedDate());

        event(new \App\Events\Stats\TripViewed($trip->id));

        $nextTrips = $trip->tap(new TripNextScope($trip))->get();

        \Head::title($trip->metaTitle())
            ->description($trip->metaDescription())
            ->og(
                type: OgType::Article,
                image: $trip->metaImage() ?: null,
            );

        return view('user-travel.show', [
            'trip' => $trip,
            'comments' => true,
            'timeline' => $trip->cityTimeline(),
            'nextTrips' => $nextTrips,
            'previousTrips' => $trip->tap(new TripPreviousScope($trip, $nextTrips->count()))
                ->get()
                ->reverse(),
        ]);
    }
}
