<?php

use App\Http\Controllers as Ctrl;
use App\Services\Breadcrumbs;
use Illuminate\Support\Facades\Route;

Route::get('/', Ctrl\HomeController::class);

Route::view('about', 'about');

// Route::get('auth/2fa-challenge', [])->middleware('guest');
// Route::post('auth/2fa-challenge', [])->middleware(['guest', 'throttle:2fa']);

Route::get('auth/login', [Ctrl\Auth\SignIn::class, 'index'])->middleware('guest');
Route::post('auth/login', [Ctrl\Auth\SignIn::class, 'login'])->middleware('guest', 'throttle:login');
Route::post('auth/logout', [Ctrl\Auth\SignIn::class, 'logout'])->middleware('auth');

Route::get('auth/register', [Ctrl\Auth\NewAccount::class, 'index'])->middleware('guest');
Route::post('auth/register', [Ctrl\Auth\NewAccount::class, 'register'])->middleware(['guest', 'throttle:register']);
Route::get('auth/register/confirm/{token}', [Ctrl\Auth\NewAccount::class, 'confirm'])->middleware('guest');

Route::get('auth/password/remind', [Ctrl\Auth\ForgotPassword::class, 'index'])->middleware('guest');
Route::post('auth/password/remind', [Ctrl\Auth\ForgotPassword::class, 'sendResetLink'])->middleware('throttle:password-remind');

Route::get('auth/password/reset/{token}', [Ctrl\Auth\ResetPassword::class, 'index']);
Route::post('auth/password/reset', [Ctrl\Auth\ResetPassword::class, 'reset'])->middleware('throttle:password-reset');

// OAuth
Route::get('auth/facebook', [Ctrl\Auth\Facebook::class, 'index']);
Route::get('auth/facebook/callback', [Ctrl\Auth\Facebook::class, 'callback']);
Route::get('auth/google', [Ctrl\Auth\Google::class, 'index']);
Route::get('auth/google/callback', [Ctrl\Auth\Google::class, 'callback']);
Route::get('auth/vk', [Ctrl\Auth\Vk::class, 'index']);
Route::get('auth/vk/callback', [Ctrl\Auth\Vk::class, 'callback']);

Route::get('comments/{comment}/confirm', Ctrl\CommentConfirmController::class)->middleware('auth');

Route::view('contact', 'issues.create');

Route::view('dc', 'dcpp.index');

Route::metadata(Breadcrumbs::meta('О DC++', 'dc'))->group(static function () {
    Route::view('dc/airdc', 'dcpp.airdc')->metadata(Breadcrumbs::meta('dcpp.airdc'));
    Route::view('dc/apexdc', 'dcpp.apexdc')->metadata(Breadcrumbs::meta('dcpp.apexdc'));
    Route::view('dc/clients', 'dcpp.clients')->metadata(Breadcrumbs::meta('Клиенты'));
    Route::view('dc/dcpp', 'dcpp.dcpp')->metadata(Breadcrumbs::meta('dcpp.dcpp'));
    Route::view('dc/faq', 'dcpp.faq')->metadata(Breadcrumbs::meta('Вопросы и ответы'));
    Route::view('dc/flylinkdc', 'dcpp.flylinkdc')->metadata(Breadcrumbs::meta('dcpp.flylinkdc'));
    Route::view('dc/greylinkdc', 'dcpp.greylinkdc')->metadata(Breadcrumbs::meta('dcpp.greylinkdc'));
    Route::get('dc/hubs', Ctrl\DcppHubController::class)->metadata(Breadcrumbs::meta('Хабы'));
    Route::post('dc/hubs/{hub}/click', Ctrl\DcppHubClickController::class);
    Route::view('dc/jucydc', 'dcpp.jucydc')->metadata(Breadcrumbs::meta('dcpp.jucydc'));
    Route::view('dc/kalugadc', 'dcpp.kalugadc')->metadata(Breadcrumbs::meta('dcpp.kalugadc'));
    Route::view('dc/pelinkdc', 'dcpp.pelinkdc')->metadata(Breadcrumbs::meta('dcpp.pelinkdc'));
    Route::view('dc/rus_setup', 'dcpp.rus_setup')->metadata(Breadcrumbs::meta('dcpp.rus_setup'));
    Route::view('dc/shakespeer', 'dcpp.shakespeer')->metadata(Breadcrumbs::meta('dcpp.shakespeer'));
    Route::view('dc/strongdc', 'dcpp.strongdc')->metadata(Breadcrumbs::meta('dcpp.strongdc'));
    Route::view('dc/strongdc_install', 'dcpp.strongdc_install')->metadata(Breadcrumbs::meta('dcpp.strongdc_install'));
});

Route::view('dev/base64-decoder', 'dev.base64-decoder');
Route::view('dev/base64-encoder', 'dev.base64-encoder');
Route::view('dev/exif-reader', 'dev.exif-reader');
Route::view('dev/hash-generator', 'dev.hash-generator');
Route::view('dev/json-formatter', 'dev.json-formatter');
Route::get('dev/map-polygon', Ctrl\DevMapPolygonController::class);

Route::metadata(Breadcrumbs::meta('Документация', 'docs'))->group(static function () {
    Route::view('docs', 'docs.index');
    Route::view('docs/amazon-s3', 'docs.amazon-s3')->metadata(Breadcrumbs::meta('Amazon S3'));
    Route::view('docs/freebsd', 'docs.freebsd')->metadata(Breadcrumbs::meta('FreeBSD'));
    Route::view('docs/nginx', 'docs.nginx')->metadata(Breadcrumbs::meta('Nginx'));
    Route::view('docs/trips', 'docs.trips')->metadata(Breadcrumbs::meta('Поездки'));
});

Route::get('files', [Ctrl\FileController::class, 'index'])->metadata(Breadcrumbs::meta('Файлы'));
Route::get('files/{file}/dl', [Ctrl\FileController::class, 'download']);

Route::metadata(Breadcrumbs::meta('Галерея', 'gallery'))->group(static function () {
    Route::get('gallery', [Ctrl\GalleryController::class, 'index'])->middleware('auth');
    Route::get('gallery/preview/{image}', [Ctrl\GalleryController::class, 'preview'])->metadata(Breadcrumbs::meta('Просмотр миниатюры'));
    Route::get('gallery/view/{image}', [Ctrl\GalleryController::class, 'show'])->metadata(Breadcrumbs::meta('Просмотр изображения'));

    Route::view('gallery/upload', 'gallery.upload')->middleware('auth')->metadata(Breadcrumbs::meta('Загрузка изображений'));
});

Route::metadata(Breadcrumbs::meta('Игры', 'games'))->group(static function () {
    Route::get('games', [Ctrl\GameController::class, 'index']);
    Route::get('games/{game:slug}', [Ctrl\GameController::class, 'show']);
});

Route::metadata(Breadcrumbs::meta('Японский язык', 'japanese'))->group(static function () {
    Route::view('japanese', 'japanese.index');
    Route::view('japanese/hiragana-katakana', 'japanese.hiragana-katakana')->metadata(Breadcrumbs::meta('Хирагана и катакана'));

    Route::metadata(Breadcrumbs::meta('WaniKani V', 'japanese/wanikani'))->group(static function () {
        Route::view('japanese/wanikani', 'japanese.wanikani.index');
        Route::get('japanese/wanikani/kanji', [Ctrl\JapaneseWanikaniKanjiController::class, 'index'])->metadata(Breadcrumbs::meta('japanese.kanji'));
        Route::get('japanese/wanikani/kanji/{character}', [Ctrl\JapaneseWanikaniKanjiController::class, 'show']);
        Route::view('japanese/wanikani/level', 'japanese.wanikani.levels')->metadata(Breadcrumbs::meta('Уровни'));
        Route::get('japanese/wanikani/level/{level}', Ctrl\WanikaniLevelController::class)->where('level', '\d+');
        Route::get('japanese/wanikani/radicals', [Ctrl\JapaneseWanikaniRadicalsController::class, 'index'])->metadata(Breadcrumbs::meta('japanese.radicals'));
        Route::get('japanese/wanikani/radicals/{meaning}', [Ctrl\JapaneseWanikaniRadicalsController::class, 'show']);
        Route::get('japanese/wanikani/vocabulary', [Ctrl\JapaneseWanikaniVocabularyController::class, 'index'])->metadata(Breadcrumbs::meta('japanese.vocabulary'));
        Route::get('japanese/wanikani/vocabulary/{characters}', [Ctrl\JapaneseWanikaniVocabularyController::class, 'show']);
    });

    Route::view('japanese/words-trainer', 'japanese.words-trainer')->metadata(Breadcrumbs::meta('Тренажер по набору слов хираганой и катаканой'));
});

Route::post('js/typo', Ctrl\JsTypoController::class)->middleware('throttle:typo');

Route::metadata(Breadcrumbs::meta('Корейский язык', 'korean'))->group(static function () {
    Route::view('korean', 'korean.index');
    Route::view('korean/hangul', 'korean.hangul')->metadata(Breadcrumbs::meta('Тренажер хангыля'));

    Route::metadata(Breadcrumbs::meta('Кириллизация песен PSY', 'korean/psy'))->group(static function () {
        Route::get('korean/psy', Ctrl\KoreanPsyController::class);
        Route::get('korean/psy/{song}', Ctrl\KoreanPsySongController::class);
    });
});

Route::metadata(Breadcrumbs::meta('Заметки', 'life'))->group(static function () {
    Route::get('life', [Ctrl\LifeController::class, 'index']);
    Route::view('life/books', 'life.books')->metadata(Breadcrumbs::meta('Понравившиеся книги'));
    Route::get('life/calendar', Ctrl\CalendarController::class)->metadata(Breadcrumbs::meta('Календарь поездок'));
    Route::view('life/chillout', 'life.chillout')->metadata(Breadcrumbs::meta('Chillout'));
    Route::get('life/cities', [Ctrl\LifeController::class, 'cities'])->metadata(Breadcrumbs::meta('Города'));
    Route::get('life/countries', [Ctrl\LifeController::class, 'countries'])->metadata(Breadcrumbs::meta('Страны'));
    Route::get('life/countries/{country:slug}', [Ctrl\LifeController::class, 'country'])->metadata(Breadcrumbs::meta('Страны', 'life/countries'));
    Route::view('life/english', 'life.english')->metadata(Breadcrumbs::meta('Английский'));
    Route::view('life/favorite-posts', 'life.favorite-posts')->metadata(Breadcrumbs::meta('Любимые посты'));
    Route::view('life/german', 'life.german')->metadata(Breadcrumbs::meta('Немецкий'));
    Route::get('life/gigs', [Ctrl\LifeController::class, 'gigs'])->metadata(Breadcrumbs::meta('Концерты'));
    Route::get('life/gigs/rss', Ctrl\GigsRssController::class);
    Route::view('life/laundry', 'life.laundry')->metadata(Breadcrumbs::meta('Условные обозначения стирки'));
    Route::get('life/movies', Ctrl\MovieController::class)->metadata(Breadcrumbs::meta('Любимые фильмы и сериалы'));
    Route::view('life/podcasts', 'life.podcasts')->metadata(Breadcrumbs::meta('Подкасты'));
    Route::get('life/rss', Ctrl\TripsRssController::class);
    Route::view('life/using-in-travels', 'life.using-in-travels')->metadata(Breadcrumbs::meta('Чем пользуюсь в путешествиях'));
    Route::get('life/{slug}', [Ctrl\LifeController::class, 'page']);
});

Route::get('magnets', [Ctrl\MagnetsController::class, 'index']);
Route::view('magnets/add', 'magnets.create');
Route::get('magnets/comments', [Ctrl\MagnetsController::class, 'comments']);
Route::get('magnets/faq', [Ctrl\MagnetsController::class, 'faq']);
Route::get('magnets/my', [Ctrl\MagnetsController::class, 'my'])->middleware('auth');
Route::post('magnets/request', Ctrl\MagnetRequestReleaseController::class)->middleware('throttle:magnet-request');
Route::get('magnets/{magnet}', [Ctrl\MagnetsController::class, 'show'])->metadata(Breadcrumbs::meta('Магнеты', 'magnets'));
Route::post('magnets/{magnet}/magnet', [Ctrl\MagnetsController::class, 'magnet']);

Route::get('mail/click/{timestamp}/{id}', [Ctrl\MailController::class, 'click'])->name('mail.click');
Route::get('mail/report/{timestamp}/{id}', [Ctrl\MailController::class, 'report'])->middleware('auth');
Route::get('mail/view/{timestamp}/{id}', [Ctrl\MailController::class, 'view']);

Route::middleware('auth')->group(static function () {
    Route::view('my', 'my.index');
    Route::get('my/link-telegram', Ctrl\MyLinkTelegramController::class);
    // Route::post('my/2fa', []);
    // Route::delete('my/2fa', []);
    // Route::get('my/2fa-qr', []);
    // Route::get('my/2fa-recovery-codes', []);
    // Route::post('my/2fa-recovery-codes', []);
    Route::get('my/password', [Ctrl\MyPasswordController::class, 'edit']);
    Route::put('my/password', [Ctrl\MyPasswordController::class, 'update']);
    Route::get('my/profile', [Ctrl\MyProfileController::class, 'edit']);
    Route::put('my/profile', [Ctrl\MyProfileController::class, 'update']);
    Route::get('my/settings', [Ctrl\MySettingsController::class, 'edit']);
    Route::put('my/settings', [Ctrl\MySettingsController::class, 'update']);

    Route::get('my/trips', [Ctrl\MyTripController::class, 'index']);
    Route::post('my/trips', [Ctrl\MyTripController::class, 'store']);
    Route::get('my/trips/create', [Ctrl\MyTripController::class, 'create']);
    Route::put('my/trips/{trip}', [Ctrl\MyTripController::class, 'update']);
    Route::delete('my/trips/{trip}', [Ctrl\MyTripController::class, 'destroy']);
    Route::get('my/trips/{trip}/edit', [Ctrl\MyTripController::class, 'edit']);
});

Route::get('news', [Ctrl\NewsController::class, 'index'])->metadata(Breadcrumbs::meta('Новости', 'news'));
Route::get('news/rss', Ctrl\NewsRssController::class);
Route::get('news/{id}', [Ctrl\NewsController::class, 'show'])->metadata(Breadcrumbs::meta('Новости', 'news'));
Route::get('news/{year}/{month}', Ctrl\NewsBcController::class);
Route::get('news/{year}/{month}/{day}', Ctrl\NewsBcController::class);
Route::get('news/{year}/{month}/{day}/{slug}', Ctrl\NewsBcController::class);

Route::metadata(Breadcrumbs::meta('Фотки', 'photos'))->group(static function () {
    Route::get('photos', [Ctrl\PhotoController::class, 'index']);

    Route::metadata(Breadcrumbs::meta('Города', 'photos/cities'))->group(static function () {
        Route::get('photos/cities', [Ctrl\PhotoController::class, 'cities']);
        Route::get('photos/cities/{city:slug}', [Ctrl\PhotoController::class, 'city']);
    });

    Route::metadata(Breadcrumbs::meta('Страны', 'photos/countries'))->group(static function () {
        Route::get('photos/countries', [Ctrl\PhotoController::class, 'countries']);
        Route::get('photos/countries/{country:slug}', [Ctrl\PhotoController::class, 'country']);
    });

    Route::view('photos/faq', 'photos.faq')->metadata(Breadcrumbs::meta('Помощь'));
    Route::get('photos/map', [Ctrl\PhotoController::class, 'map'])->metadata(Breadcrumbs::meta('Карта'));

    Route::metadata(Breadcrumbs::meta('Тэги', 'photos/tags'))->group(static function () {
        Route::get('photos/tags', [Ctrl\PhotoController::class, 'tags']);
        Route::get('photos/tags/{tag}', [Ctrl\PhotoController::class, 'tag']);
    });

    Route::metadata(Breadcrumbs::meta('Поездки', 'photos/trips'))->group(static function () {
        Route::get('photos/trips', [Ctrl\PhotoController::class, 'trips']);
        Route::get('photos/trips/{trip}', [Ctrl\PhotoController::class, 'trip']);
    });

    Route::get('photos/{photo}', [Ctrl\PhotoController::class, 'show']);
});

Route::view('privacy-policy', 'privacy-policy');

Route::metadata(Breadcrumbs::meta('coupons.index', 'promocodes-coupons'))->group(static function () {
    Route::view('promocodes-coupons', 'coupons.index');
    Route::get('promocodes-coupons/airbnb', [Ctrl\CouponController::class, 'airbnb'])->metadata(Breadcrumbs::meta('coupons.airbnb'));
    Route::get('promocodes-coupons/booking', [Ctrl\CouponController::class, 'booking'])->metadata(Breadcrumbs::meta('coupons.booking'));
    Route::get('promocodes-coupons/digitalocean', [Ctrl\CouponController::class, 'digitalocean'])->metadata(Breadcrumbs::meta('coupons.digitalocean'));
    Route::get('promocodes-coupons/drimsim', [Ctrl\CouponController::class, 'drimsim'])->metadata(Breadcrumbs::meta('coupons.drimsim'));
    Route::get('promocodes-coupons/timeweb', [Ctrl\CouponController::class, 'timeweb'])->metadata(Breadcrumbs::meta('coupons.timeweb'));
});

Route::view('retracker', 'retracker.index');
Route::view('retracker/dev', 'retracker.dev');
Route::view('retracker/usage', 'retracker.usage');

Route::get('torrent', Ctrl\TorrentPromoController::class);

Route::metadata(Breadcrumbs::meta('Тренажеры', 'trainers'))->group(static function () {
    Route::view('trainers', 'trainers.index');

    Route::metadata(Breadcrumbs::meta('Числа', 'trainers/numbers'))->group(static function () {
        Route::view('trainers/numbers', 'trainers.numbers');
        Route::view('trainers/numbers/synopsis', 'trainers.number-synopsis')->metadata(Breadcrumbs::meta('Краткий обзор'));
    });
});

Route::get('trips/{trip}', [Ctrl\TripController::class, 'show']);

Route::metadata(Breadcrumbs::meta('Пользователи', 'users'))->group(static function () {
    Route::get('users', [Ctrl\UserController::class, 'index']);
    Route::get('users/{user}', [Ctrl\UserController::class, 'show']);
});

Route::get('@{traveler:login}', [Ctrl\UserHomeController::class, 'index']);
Route::get('@{traveler:login}/travel', [Ctrl\UserTravelTripController::class, 'index']);
Route::get('@{traveler:login}/travel/cities', [Ctrl\UserTravelCityController::class, 'index']);
Route::get('@{traveler:login}/travel/cities/{city:slug}', [Ctrl\UserTravelCityController::class, 'show'])->withoutScopedBindings();
Route::get('@{traveler:login}/travel/countries', [Ctrl\UserTravelCountryController::class, 'index']);
Route::get('@{traveler:login}/travel/countries/{country:slug}', [Ctrl\UserTravelCountryController::class, 'show'])->withoutScopedBindings();
Route::get('@{traveler:login}/travel/{slug}', [Ctrl\UserTravelTripController::class, 'show']);

Route::get('.well-known/change-password', Ctrl\WellKnownChangePasswordController::class);
