<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToShowAction;
use App\Http\Requests\AcpExternalIdentityIndexForm;
use App\Models\ExternalIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class ExternalIdentitiesController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(ExternalIdentity::class);
    }

    public function index(AcpExternalIdentityIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new ExternalIdentity);

        $models = ExternalIdentity::query()
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->when($request->provider !== null, static fn (Builder $query) => $query->where('provider', $request->provider))
            ->orderBy('id', $sort->direction->value)
            ->paginate(40);

        return view('acp.external-identities.index', ['models' => $models]);
    }

    public function destroy(ExternalIdentity $externalIdentity, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($externalIdentity);
    }

    public function show(ExternalIdentity $externalIdentity, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($externalIdentity);
    }
}
