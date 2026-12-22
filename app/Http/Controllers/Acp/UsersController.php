<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToCreateAction;
use App\Action\Acp\ResponseToDestroyAction;
use App\Action\Acp\ResponseToEditAction;
use App\Action\Acp\ResponseToShowAction;
use App\Http\Requests\AcpUserIndexForm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class UsersController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(User::class);
    }

    public function index(AcpUserIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new User);

        $models = User::query()
            ->withCount(['chatMessages', 'comments', 'emails', 'images', 'issues', 'magnets', 'trips'])
            ->when($request->avatar !== null, static fn (Builder $query) => $query->where('avatar', $request->avatar ? '<>' : '=', ''))
            ->when($request->lastLoginAt !== null, static fn (Builder $query) => $query->where('last_login_at', '>', now()->sub($request->lastLoginAt)->toDateTimeString()))
            ->when($request->q, static function (Builder $query) use ($request) {
                if (is_numeric($request->q)) {
                    return $query->where('id', $request->q);
                }

                return $query->where('email', 'LIKE', "%{$request->q}%");
            })
            ->orderBy(match ($sort->key) {
                'last_login_at',
                'chat_messages_count',
                'comments_count',
                'emails_count',
                'images_count',
                'issues_count',
                'magnets_count',
                'trips_count' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(40);

        return view('acp.users.index', [
            'avatar' => $request->avatar,
            'models' => $models,
        ]);
    }

    public function create(User $user, ResponseToCreateAction $responseToCreate)
    {
        return $responseToCreate->execute($user);
    }

    public function destroy(User $user, ResponseToDestroyAction $responseToDestroy)
    {
        return $responseToDestroy->execute($user);
    }

    public function edit(User $user, ResponseToEditAction $responseToEdit)
    {
        return $responseToEdit->execute($user);
    }

    public function show(User $user, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($user, [
            'chatMessages',
            'comments',
            'externalIdentities',
            'images',
            'issues',
            'magnets',
            'trips',
        ]);
    }
}
