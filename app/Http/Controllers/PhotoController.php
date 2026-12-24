<?php

namespace App\Http\Controllers;

use App\Domain\Life\Action\GetPhotoPointsAction;
use App\Domain\Life\Action\GetTripCountByCitiesAction;
use App\Domain\Life\Action\GetTripsPublishedByCityAction;
use App\Domain\Life\Action\GetTripsPublishedByCountryAction;
use App\Domain\Life\Action\GetTripsPublishedWithCoverAction;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Country;
use App\Domain\Life\Models\Photo;
use App\Domain\Life\Models\Tag;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\PhotoForTagScope;
use App\Domain\Life\Scope\PhotoForTripScope;
use App\Domain\Life\Scope\PhotoForTripsScope;
use App\Domain\Life\Scope\PhotoPublishedScope;
use App\Http\Requests\PhotoShowForm;
use App\Http\Requests\PhotosMapForm;
use App\Services\Breadcrumbs;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;

class PhotoController
{
    public function index()
    {
        $photos = Photo::query()
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id')
            ->paginate(24);

        return view('photos.index', ['photos' => $photos]);
    }

    public function cities(GetTripCountByCitiesAction $getTripCountByCities)
    {
        $tripCount = $getTripCountByCities->execute(1);
        $cityIds = array_keys(array_filter(
            $tripCount,
            static fn (array $counts) => $counts['published'] > 0,
        ));

        $cities = City::query()
            ->whereKey($cityIds)
            ->orderBy(City::titleField())
            ->get();

        return view('photos.cities', ['cities' => $cities]);
    }

    public function city(City $city, GetTripsPublishedByCityAction $getTripsPublishedByCity, Breadcrumbs $breadcrumbs)
    {
        $ids = $getTripsPublishedByCity->execute($city->id);

        abort_if(empty($ids), 404);

        $photos = Photo::query()
            ->tap(new PhotoForTripsScope($ids))
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id')
            ->get();

        $breadcrumbs->push($city->breadcrumb());

        \Head::title($city->title);

        return view('photos.city', [
            'city' => $city,
            'photos' => $photos,
        ]);
    }

    public function countries()
    {
        return view('photos.countries', [
            'countries' => Country::allWithPublishedTrips(1),
        ]);
    }

    public function country(Country $country, GetTripsPublishedByCountryAction $getTripsPublishedByCountry, Breadcrumbs $breadcrumbs)
    {
        $ids = $getTripsPublishedByCountry->execute($country->id);

        abort_if(empty($ids), 404);

        $photos = Photo::query()
            ->tap(new PhotoForTripsScope($ids))
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id')
            ->get();

        $breadcrumbs->push($country->breadcrumb());

        \Head::title($country->title);

        return view('photos.country', [
            'photos' => $photos,
            'country' => $country,
        ]);
    }

    public function map(PhotosMapForm $request, GetPhotoPointsAction $getPhotoPoints)
    {
        if ($request->expectsJson()) {
            return JsonResponse::fromJsonString($getPhotoPoints->execute($request->tripId));
        }

        return view('photos.map', [
            'lat' => $request->photo->point->lat ?? $request->lat,
            'lon' => $request->photo->point->lon ?? $request->lon,
            'zoom' => $request->photo !== null ? 17 : $request->zoom,
            'clusterize' => $request->clusterize,
            'clusterSize' => $request->clusterSize,
            'clusterMaxZoom' => $request->clusterMaxZoom,
        ]);
    }

    public function show(
        PhotoShowForm $request,
        Photo $photo,
        GetTripsPublishedByCityAction $getTripsPublishedByCity,
        GetTripsPublishedByCountryAction $getTripsPublishedByCountry,
        Breadcrumbs $breadcrumbs,
    ) {
        abort_unless($photo->isPublished(), 404);

        $photo->load('rel', 'tags');

        $next = Photo::query()
            ->where('id', '>', $photo->id)
            ->tap(new PhotoPublishedScope)
            ->orderBy('id');

        $prev = Photo::query()
            ->where('id', '<', $photo->id)
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id');

        if ($request->tagId) {
            // Просмотр в пределах одного тэга
            $next = $next->tap(new PhotoForTagScope($request->tagId));
            $prev = $prev->tap(new PhotoForTagScope($request->tagId));
        } elseif ($request->cityId) {
            // В пределах города
            abort_unless($request->cityId == $photo->rel->city->id, 404);

            $ids = $getTripsPublishedByCity->execute($request->cityId);

            $next = $next->tap(new PhotoForTripsScope($ids));
            $prev = $prev->tap(new PhotoForTripsScope($ids));
        } elseif ($request->tripId) {
            // В пределах поездки
            abort_unless($photo->rel instanceof Trip && $request->tripId == $photo->rel_id, 404);

            $next = $next->tap(new PhotoForTripScope($request->tripId));
            $prev = $prev->tap(new PhotoForTripScope($request->tripId));
        } elseif ($request->countryId) {
            // В пределах страны
            abort_unless($request->countryId == $photo->rel->city->country->id, 404);

            $ids = $getTripsPublishedByCountry->execute($request->countryId);

            $next = $next->tap(new PhotoForTripsScope($ids));
            $prev = $prev->tap(new PhotoForTripsScope($ids));
        }

        if ($request->tagId) {
            $tag = Tag::query()->findOrFail($request->tagId);

            $breadcrumbs
                ->push(__('Тэги'), to('photos/tags'))
                ->push($tag->breadcrumb(), to("photos/tags/{$request->tagId}"));
        } elseif ($request->cityId) {
            $breadcrumbs
                ->push(__('Города'), to('photos/cities'))
                ->push($photo->rel->city->breadcrumb(), to("photos/cities/{$photo->rel->city->slug}"));
        } elseif ($request->tripId) {
            $breadcrumbs
                ->push(__('Поездки'), to('photos/trips'))
                ->push($photo->rel->breadcrumb(), to("photos/trips/{$request->tripId}"));
        } elseif ($request->countryId) {
            $breadcrumbs
                ->push(__('Страны'), to('photos/countries'))
                ->push($photo->rel->city->country->breadcrumb(), to("photos/countries/{$photo->rel->city->country->slug}"));
        }

        $breadcrumbs->push(__('Просмотр фотографии'));

        $period = $photo->isGig()
            ? $photo->rel->shortDate()
            : $photo->rel->period();

        \Head::title("{$photo->rel->title}, {$period} {$photo->rel->year}");

        return view('photos.show', [
            'next' => $next->first(),
            'prev' => $prev->first(),
            'photo' => $photo,
            'tagId' => $request->tagId,
            'cityId' => $request->cityId,
            'tripId' => $request->tripId,
            'countryId' => $request->countryId,
        ]);
    }

    public function tag(Tag $tag, Breadcrumbs $breadcrumbs)
    {
        $photos = Photo::query()
            ->tap(new PhotoForTagScope($tag->id))
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id')
            ->get();

        $breadcrumbs->push($tag->breadcrumb());

        event(new \App\Events\Stats\TagViewed($tag->id));

        \Head::title(html_entity_decode("#{$tag->title} · " . \ViewHelper::plural('photos', $photos->count())));

        return view('photos.tag', [
            'tag' => $tag,
            'photos' => $photos,
        ]);
    }

    public function tags()
    {
        $photoCounts = Photo::query()
            ->selectRaw('taggable.tag_id, COUNT(*) AS photos_published_count')
            ->join('taggable', static function (JoinClause $join) {
                $join->on('taggable.rel_id', '=', 'photos.id')
                    ->where('taggable.rel_type', Relation::getMorphAlias(Photo::class));
            })
            ->tap(new PhotoPublishedScope)
            ->groupBy('taggable.tag_id');

        $tags = Tag::query()
            ->joinSub($photoCounts, 'photo_counts', 'photo_counts.tag_id', '=', 'tags.id')
            ->orderBy(Tag::titleField())
            ->get(['tags.*', 'photo_counts.photos_published_count']);

        return view('photos.tags', ['tags' => $tags]);
    }

    public function trip(Trip $trip, Breadcrumbs $breadcrumbs)
    {
        abort_unless($trip->status->isPublished(), 404);

        $photos = Photo::query()
            ->tap(new PhotoForTripScope($trip->id))
            ->tap(new PhotoPublishedScope)
            ->orderByDesc('id')
            ->get();

        $breadcrumbs->push($trip->breadcrumb());

        return view('photos.trip', [
            'trip' => $trip,
            'photos' => $photos,
        ]);
    }

    public function trips(GetTripsPublishedWithCoverAction $getTripsPublishedWithCover)
    {
        return view('photos.trips', [
            'trips' => $getTripsPublishedWithCover->execute(),
        ]);
    }
}
