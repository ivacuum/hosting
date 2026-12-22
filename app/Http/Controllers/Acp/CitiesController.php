<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToCreateAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\Life\Models\City;
use App\Domain\Sort;
use App\Http\Requests\AcpCityIndexForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class CitiesController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(City::class);
    }

    public function index(AcpCityIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new City, Sort::asc('title'));

        $models = City::query()
            ->withCount('trips')
            ->when($request->countryId !== null, static fn (Builder $query) => $query->where('country_id', $request->countryId))
            ->when($request->q, static fn (Builder $query) => $query->whereAny(['title_ru', 'title_en'], 'LIKE', "%{$request->q}%"))
            ->orderBy(match ($sort->key) {
                'trips_count',
                'views' => $sort->key,
                default => City::titleField(),
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.cities.index', ['models' => $models]);
    }

    public function create(City $city, ResponseToCreateAction $responseToCreate)
    {
        return $responseToCreate->execute($city);
    }

    public function destroy(City $city, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($city);
    }

    public function edit(City $city, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($city);
    }

    public function show(City $city, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($city, ['trips']);
    }
}
