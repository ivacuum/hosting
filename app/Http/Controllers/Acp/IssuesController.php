<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\IssueStatus;
use App\Http\Requests\AcpIssueBatchForm;
use App\Http\Requests\AcpIssueIndexForm;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class IssuesController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Issue::class);
    }

    public function index(AcpIssueIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Issue);

        $models = Issue::query()
            ->withCount('comments')
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->when($request->status !== null, static fn (Builder $query) => $query->where('status', $request->status))
            ->orderBy(match ($sort->key) {
                'comments_count' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.issues.index', ['models' => $models]);
    }

    public function batch(AcpIssueBatchForm $request)
    {
        $models = Issue::query()->find($request->ids);
        $affected = 0;

        foreach ($models as $model) {
            /** @var Issue $model */
            if ($request->action === 'close' && $model->canBeClosed()) {
                $model->status = IssueStatus::Closed;
                $model->save();

                $affected++;
            } elseif ($request->action === 'delete') {
                if ($model->delete()) {
                    $affected++;
                }
            } elseif ($request->action === 'open' && $model->canBeOpened()) {
                $model->status = IssueStatus::Open;
                $model->save();

                $affected++;
            }
        }

        $message = match ($request->action) {
            'open' => "Открыто обращений: {$affected}",
            'close' => "Закрыто обращений: {$affected}",
            'delete' => "Удалено записей: {$affected}",
            default => 'Действие не выбрано',
        };

        return [
            'status' => 'OK',
            'message' => $message,
        ];
    }

    public function destroy(Issue $issue, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($issue);
    }

    public function show(Issue $issue, ResponseToShowAction $responseToShow)
    {
        $issue->load('comments.user');

        return $responseToShow->execute($issue, ['comments']);
    }
}
