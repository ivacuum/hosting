<?php

use App\Http\Controllers\Acp;
use App\Services\Breadcrumbs;

Route::metadata(Breadcrumbs::meta('acp.index', 'acp'))->group(static function () {
    Route::get('/', Acp\HomeController::class);

    Route::resource('artists', Acp\ArtistsController::class)->except(['store', 'update']);

    Route::resource('chat-messages', Acp\ChatMessagesController::class)->except(['create', 'store', 'update']);
    Route::post('chat-messages/batch', [Acp\ChatMessagesController::class, 'batch']);

    Route::resource('cities', Acp\CitiesController::class)->except(['store', 'update']);

    Route::resource('comments', Acp\CommentsController::class)->except(['create', 'store', 'update']);

    Route::resource('countries', Acp\CountriesController::class)->except(['store', 'update']);

    Route::resource('dcpp-hubs', Acp\DcppHubsController::class)->except(['store', 'update']);

    Route::get('dev', [Acp\DevController::class, 'index']);

    Route::metadata(Breadcrumbs::meta('acp.dev.index', 'acp/dev'))->group(static function () {
        Route::get('dev/svg', [Acp\DevController::class, 'svg']);
        Route::get('dev/gig-templates', [Acp\Dev\GigTemplatesController::class, 'index']);
        Route::get('dev/gig-templates/{template}', [Acp\Dev\GigTemplatesController::class, 'show']);
        Route::get('dev/templates', [Acp\Dev\TemplatesController::class, 'index']);
        Route::get('dev/templates/{template}', [Acp\Dev\TemplatesController::class, 'show']);
        Route::get('dev/thumbnails', [Acp\Dev\ThumbnailsController::class, 'index']);
        Route::post('dev/thumbnails', [Acp\Dev\ThumbnailsController::class, 'store']);
        Route::delete('dev/thumbnails/clean', [Acp\Dev\ThumbnailsController::class, 'clean']);
    });

    Route::resource('emails', Acp\EmailsController::class)->except(['create', 'edit', 'store', 'update']);

    Route::resource('external-identities', Acp\ExternalIdentitiesController::class)->except(['create', 'edit', 'store', 'update']);

    Route::resource('files', Acp\FilesController::class)->except(['store', 'update']);

    Route::resource('gigs', Acp\GigsController::class)->except(['store', 'update']);

    Route::resource('images', Acp\ImagesController::class)->except(['create', 'edit', 'store', 'update']);
    Route::post('images/batch', [Acp\ImagesController::class, 'batch']);

    Route::resource('issues', Acp\IssuesController::class)->except(['create', 'edit', 'store', 'update']);
    Route::post('issues/batch', [Acp\IssuesController::class, 'batch']);
    Route::post('issues/{issue}/close', Acp\IssueCloseController::class);
    Route::post('issues/{issue}/open', Acp\IssueOpenController::class);

    Route::resource('magnets', Acp\MagnetsController::class)->except(['create', 'store', 'update']);

    Route::get('metrics', [Acp\MetricsController::class, 'index']);
    Route::get('metrics/{event}', [Acp\MetricsController::class, 'show'])
        ->metadata(Breadcrumbs::meta('acp.metrics.index', 'acp/metrics'));

    Route::resource('news', Acp\NewsController::class)->except(['store', 'update']);

    Route::delete('photos/{photo}/tags', [Acp\PhotosController::class, 'destroyTags']);
    Route::delete('photos/{photo}/tags/{tag}', [Acp\PhotosController::class, 'destroyTag']);
    Route::resource('photos', Acp\PhotosController::class)->except(['store', 'update']);

    Route::resource('social-media-posts', Acp\SocialMediaPostsController::class)->except(['store', 'update']);

    Route::resource('tags', Acp\TagsController::class)->except(['store', 'update']);

    Route::resource('trips', Acp\TripsController::class)->except(['store', 'update']);
    Route::get('trips/{trip}/instagram-cover', Acp\TripInstagramCoverController::class);

    Route::resource('users', Acp\UsersController::class)->except(['create', 'store', 'update']);
});
