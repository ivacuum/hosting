<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\Life\Models\Trip;
use App\Domain\Magnet\Models\Magnet;
use App\Models\Comment;
use App\Models\Issue;
use App\Models\News;
use App\Scope\CommentRelationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class CommentsController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Comment::class);
    }

    public function index(ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Comment);

        $status = request('status');
        $newsId = request('news_id');
        $tripId = request('trip_id');
        $userId = request('user_id');
        $issueId = request('issue_id');
        $magnetId = request('magnet_id');

        $models = Comment::query()
            ->with('user')
            ->when($status !== null, static fn (Builder $query) => $query->where('status', $status))
            ->when($issueId, new CommentRelationScope(Issue::class, $issueId))
            ->when($newsId, new CommentRelationScope(News::class, $newsId))
            ->when($tripId, new CommentRelationScope(Trip::class, $tripId))
            ->when($magnetId, new CommentRelationScope(Magnet::class, $magnetId))
            ->when($userId, static fn (Builder $query) => $query->where('user_id', $userId))
            ->orderBy('id', $sort->direction->value)
            ->paginate(20);

        return view('acp.comments.index', [
            'models' => $models,
            'status' => $status,
            'user_id' => $userId,
        ]);
    }

    public function destroy(Comment $comment, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($comment);
    }

    public function edit(Comment $comment, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($comment);
    }

    public function show(Comment $comment, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($comment);
    }
}
