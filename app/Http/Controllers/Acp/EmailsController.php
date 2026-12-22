<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToShowAction;
use App\Http\Requests\AcpEmailIndexForm;
use App\Models\Email;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class EmailsController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Email::class);
    }

    public function index(AcpEmailIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Email);

        $models = Email::query()
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->orderBy(match ($sort->key) {
                'views',
                'clicks' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.emails.index', ['models' => $models]);
    }

    public function destroy(Email $email, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($email);
    }

    public function show(Email $email, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($email);
    }
}
