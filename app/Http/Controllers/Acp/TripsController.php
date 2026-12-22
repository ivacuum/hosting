<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToCreateAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\Life\Models\Trip;
use App\Domain\Sort;
use App\Http\Requests\AcpTripIndexForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class TripsController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Trip::class);
    }

    public function index(AcpTripIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Trip, Sort::desc('date_start'));

        $models = Trip::query()
            ->withCount('comments', 'photos')
            ->when($request->cityId !== null, static fn (Builder $query) => $query->where('city_id', $request->cityId))
            ->when($request->countryId !== null, static fn (Builder $query) => $query->whereRelation('city.country', 'country_id', $request->countryId))
            ->when($request->userId !== null, static fn (Builder $query) => match ($request->userId) {
                'other' => $query->where('user_id', '<>', 1),
                default => $query->where('user_id', $request->userId),
            })
            ->when($request->status !== null, static fn (Builder $query) => $query->where('status', $request->status))
            ->when($request->q,
                static fn (Builder $query) => $query->where(
                    static fn (Builder $query) => $query->where('id', $request->q)
                        ->orWhereAny([Trip::titleField(), 'slug'], 'LIKE', "%{$request->q}%")
                ))
            ->orderBy(match ($sort->key) {
                'views',
                'comments_count',
                'photos_count' => $sort->key,
                default => 'date_start',
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.trips.index', ['models' => $models]);
    }

    public function create(Trip $trip, ResponseToCreateAction $responseToCreate)
    {
        return $responseToCreate->execute($trip);
    }

    public function destroy(Trip $trip, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($trip);
    }

    public function edit(Trip $trip, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($trip);
    }

    public function show(Trip $trip, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($trip, ['comments', 'photos']);
    }
}
