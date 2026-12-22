<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Domain\ChatMessageStatus;
use App\Http\Requests\AcpChatMessageBatchForm;
use App\Http\Requests\AcpChatMessageIndexForm;
use App\Models\ChatMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class ChatMessagesController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(ChatMessage::class);
    }

    public function index(AcpChatMessageIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new ChatMessage);

        $models = ChatMessage::query()
            ->when($request->status !== null, static fn (Builder $query) => $query->where('status', $request->status))
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->orderBy('id', $sort->direction->value)
            ->paginate(40);

        return view('acp.chat-messages.index', [
            'models' => $models,
            'status' => $request->status,
            'user_id' => $request->userId,
        ]);
    }

    public function batch(AcpChatMessageBatchForm $request)
    {
        $models = ChatMessage::query()->find($request->ids);

        foreach ($models as $model) {
            /** @var ChatMessage $model */
            if ($request->action === 'delete') {
                $model->delete();
            } elseif ($request->action === 'hide') {
                $model->status = ChatMessageStatus::Hidden;
                $model->save();
            } elseif ($request->action === 'publish') {
                $model->status = ChatMessageStatus::Published;
                $model->save();
            }
        }

        return [
            'status' => 'OK',
            'redirect' => path([ChatMessagesController::class, 'index']),
        ];
    }

    public function destroy(ChatMessage $chatMessage, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($chatMessage);
    }

    public function edit(ChatMessage $chatMessage, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($chatMessage);
    }

    public function show(ChatMessage $chatMessage, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($chatMessage);
    }
}
