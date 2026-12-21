<?php

namespace App\Http\Controllers;

use App\Domain\Locale;
use App\Domain\Magnet\Action\CountMagnetsByCategoriesAction;
use App\Domain\Magnet\Action\SearchForMagnetIdsAction;
use App\Domain\Magnet\MagnetStatus;
use App\Domain\Magnet\Models\Magnet;
use App\Domain\Magnet\Scope\MagnetFilterByCategoryScope;
use App\Domain\Magnet\Scope\MagnetPublishedScope;
use App\Http\Requests\MagnetsIndexForm;
use App\Models\Comment;
use App\Scope\CommentPublishedScope;
use App\Scope\CommentRelationScope;
use App\Services\Breadcrumbs;
use Illuminate\Database\Eloquent\Builder;

class MagnetsController
{
    public function index(
        MagnetsIndexForm $request,
        SearchForMagnetIdsAction $searchForMagnetIds,
        CountMagnetsByCategoriesAction $countMagnetsByCategories,
    ) {
        $magnets = Magnet::query();

        if ($request->searchQuery) {
            $ids = $searchForMagnetIds
                ->execute($request->searchQuery, $request->categoryId, $request->isFulltextSearch);

            event(new \App\Events\Stats\TorrentSearched);

            $magnets = $magnets->whereIn('id', \Arr::pluck($ids, 'id'));
        }

        $magnets = $magnets->tap(new MagnetPublishedScope)
            ->when(!$request->searchQuery && $request->category, static fn (Builder $query) => $query->tap(new MagnetFilterByCategoryScope($request->categoryId)))
            ->orderByDesc('registered_at')
            ->simplePaginate(25, Magnet::LIST_COLUMNS);

        return view('magnets.index', [
            'q' => $request->searchQuery,
            'tree' => \TorrentCategoryHelper::tree(),
            'stats' => $countMagnetsByCategories->execute(),
            'magnets' => $magnets,
            'fulltext' => $request->isFulltextSearch,
            'categoryId' => $request->categoryId,
        ]);
    }

    public function comments()
    {
        $comments = Comment::query()
            ->tap(new CommentRelationScope(Magnet::class))
            ->tap(new CommentPublishedScope)
            ->orderByDesc('created_at')
            ->take(50)
            ->get();

        return view('magnets.comments', ['comments' => $comments]);
    }

    public function faq()
    {
        event(new \App\Events\Stats\TorrentFaqViewed);

        return view('magnets.faq');
    }

    public function magnet(Magnet $magnet)
    {
        $magnet->incrementClicks();

        if (request()->user() === null) {
            event(new \App\Events\Stats\TorrentMagnetGuestClicked);
        }

        return response()->noContent();
    }

    public function my()
    {
        $magnets = Magnet::query()
            ->select(Magnet::LIST_COLUMNS)
            ->whereBelongsTo(request()->user())
            ->tap(new MagnetPublishedScope)
            ->withCount('commentsPublished AS comments_count')
            ->orderByDesc('registered_at')
            ->simplePaginate();

        return view('magnets.my', ['magnets' => $magnets]);
    }

    public function show(Magnet $magnet, Breadcrumbs $breadcrumbs)
    {
        abort_if(\App::getLocale() === Locale::Eng->value, 404);
        abort_if($magnet->status !== MagnetStatus::Published, 404);

        $breadcrumbs->push($magnet->shortTitle());

        event(new \App\Events\Stats\TorrentViewed($magnet->id));

        \Head::title($magnet->title);

        return view('magnets.show', [
            'magnet' => $magnet,
        ]);
    }
}
