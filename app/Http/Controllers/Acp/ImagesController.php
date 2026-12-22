<?php

namespace App\Http\Controllers\Acp;

use App\Action\Acp\ApplyIndexGoodsAction;
use App\Action\Acp\ResponseToShowAction;
use App\Http\Requests\AcpImageBatchForm;
use App\Http\Requests\AcpImageIndexForm;
use App\Models\Image;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

class ImagesController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Image::class);
    }

    public function index(AcpImageIndexForm $request, ApplyIndexGoodsAction $applyIndexGoods)
    {
        $sort = $applyIndexGoods->execute(new Image);

        $models = Image::query()
            ->when($request->year !== null, static fn (Builder $query) => $query->whereYear('created_at', $request->year))
            ->when($request->userId !== null, static fn (Builder $query) => $query->where('user_id', $request->userId))
            ->orderBy(match ($sort->key) {
                'size' => $sort->key,
                default => 'id',
            }, $sort->direction->value)
            ->paginate(111);

        return view('acp.images.index', [
            'year' => $request->year,
            'models' => $models,
            'user_id' => $request->userId,
            'imageSize' => $request->imageSize,
        ]);
    }

    public function batch(AcpImageBatchForm $request)
    {
        $images = Image::query()->find($request->ids);

        foreach ($images as $image) {
            /** @var Image $image */
            if ($request->action === 'delete') {
                $image->deleteOrFail();
            }
        }

        return [
            'status' => 'OK',
            'redirect' => request()->header('referer'),
        ];
    }

    public function destroy(Image $image)
    {
        $image->deleteOrFail();

        return [
            'status' => 'OK',
            'redirect' => request()->header('referer'),
        ];
    }

    public function show(Image $image, ResponseToShowAction $responseToShow)
    {
        return $responseToShow->execute($image);
    }
}
