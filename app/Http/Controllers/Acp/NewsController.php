<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToCreateAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Http\Requests\AcpNewsIndexForm;
use App\Models\News;
use App\Scope\NewsCurrentLocaleScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class NewsController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(News::class);
    }

    public function index(AcpNewsIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new News);

        $models = News::query()
            ->withCount('comments')
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->tap(new NewsCurrentLocaleScope)
            ->orderBy(match ($sort->key) {
                'views',
                'comments_count' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(20);

        return view('acp.news.index', [
            'models' => $models,
            'user_id' => $request->userId,
        ]);
    }

    public function create(News $news, ResponseToCreateAction $responseToCreate)
    {
        return $responseToCreate->execute($news);
    }

    public function destroy(News $news, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($news);
    }

    public function edit(News $news, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($news);
    }

    public function show(News $news, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($news, ['comments']);
    }
}
