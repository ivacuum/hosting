<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\Magnet\Models\Magnet;
use App\Http\Requests\AcpMagnetIndexForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class MagnetsController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Magnet::class);
    }

    public function index(AcpMagnetIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Magnet);

        $models = Magnet::query()
            ->withCount('comments')
            ->when($request->status !== null, static fn (Builder $query) => $query->where('status', $request->status))
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->when($request->q, static fn (Builder $query) => $query->where('title', 'LIKE', "%{$request->q}%"))
            ->orderBy(match ($sort->key) {
                'views',
                'comments_count',
                'clicks' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.magnets.index', [
            'models' => $models,
            'status' => $request->status,
            'user_id' => $request->userId,
        ]);
    }

    public function destroy(Magnet $magnet, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($magnet);
    }

    public function edit(Magnet $magnet, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($magnet);
    }

    public function show(Magnet $magnet, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($magnet, ['comments']);
    }
}
