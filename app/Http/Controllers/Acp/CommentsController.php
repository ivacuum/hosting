<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\Life\Models\Trip;
use App\Domain\Magnet\Models\Magnet;
use App\Http\Requests\AcpCommentIndexForm;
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

    public function index(AcpCommentIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Comment);

        $models = Comment::query()
            ->when($request->status !== null, static fn (Builder $query) => $query->where('status', $request->status))
            ->when($request->issueId !== null, new CommentRelationScope(Issue::class, $request->issueId))
            ->when($request->newsId !== null, new CommentRelationScope(News::class, $request->newsId))
            ->when($request->tripId !== null, new CommentRelationScope(Trip::class, $request->tripId))
            ->when($request->magnetId !== null, new CommentRelationScope(Magnet::class, $request->magnetId))
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->orderBy('id', $sort->direction->value)
            ->paginate(20);

        return view('acp.comments.index', [
            'models' => $models,
            'status' => $request->status,
            'user_id' => $request->userId,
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
