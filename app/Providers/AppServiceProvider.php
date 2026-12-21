<?php

namespace App\Providers;

use App;
use App\Domain\Breadcrumb;
use App\Domain\Log\FailedHttpTransferStats;
use App\Services\Breadcrumbs;
use Carbon\CarbonImmutable;
use GuzzleHttp\TransferStats;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Testing\Assert;
use Illuminate\Testing\TestResponse;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::withoutDoubleEncoding();
        Blade::directive('ru', static fn () => '<?php if (($__locale ??= app()->getLocale()) === "ru"): ?>');
        Blade::directive('en', static fn () => '<?php elseif ($__locale === "en"): ?>');
        Blade::directive('de', static fn () => '<?php elseif ($__locale === "de"): ?>');
        Blade::directive('endru', static fn () => '<?php endif; ?>');
        Blade::directive('lng', static fn () => '<?php echo $localeUri ?>');
        Blade::directive('pic2x', static fn (string $expression) => '<?php echo \App\Domain\Life\StoryPhotoRenderer::pic('
            . '$slug ?? $trip->slug, ' . $expression . ', $localeUri, $isCrawler, '
            . '$isCrawler ? ($__imgAlt ??= isset($trip) ? e($trip->imgAltText()) : \'\') : \'\', '
            . 'empty($slug)); ?>');
        Blade::directive('fotorama2x', static fn (string $expression) => '<?php echo \App\Domain\Life\StoryPhotoRenderer::fotorama('
            . '$slug ?? $trip->slug, ' . $expression . ', $localeUri, $isCrawler, '
            . '$isCrawler ? ($__imgAlt ??= isset($trip) ? e($trip->imgAltText()) : \'\') : \'\', '
            . 'isset($slug)); ?>');
        Blade::directive('svg', static function ($expression) {
            $icon = trim($expression, " '\"()");
            $path = base_path("resources/svg/{$icon}.svg");

            if (is_file($path)) {
                return file_get_contents($path);
            }

            if (!str_contains($icon, '$')) {
                throw new \InvalidArgumentException("SVG icon [{$icon}] not found at {$path}");
            }

            return "<?php require base_path(\"resources/svg/{$expression}.svg\"); ?>";
        });
        Blade::stringable(static fn (\BackedEnum $enum) => $enum->value);
        Date::use(CarbonImmutable::class);
        FormRequest::failOnUnknownFields(!app()->isProduction());
        Vite::useBuildDirectory('assets');

        Model::automaticallyEagerLoadRelationships();
        Model::preventLazyLoading(!app()->isProduction());
        Model::preventAccessingMissingAttributes();
        Model::preventSilentlyDiscardingAttributes();

        Relation::enforceMorphMap([
            'Gig' => App\Domain\Life\Models\Gig::class,
            'Tag' => App\Domain\Life\Models\Tag::class,
            'City' => App\Domain\Life\Models\City::class,
            'File' => App\Models\File::class,
            'News' => App\Models\News::class,
            'Trip' => App\Domain\Life\Models\Trip::class,
            'User' => App\Models\User::class,
            'Image' => App\Models\Image::class,
            'Issue' => App\Models\Issue::class,
            'Kanji' => App\Domain\Wanikani\Models\Kanji::class,
            'Photo' => App\Domain\Life\Models\Photo::class,
            'Artist' => App\Domain\Life\Models\Artist::class,
            'Magnet' => App\Domain\Magnet\Models\Magnet::class,
            'Comment' => App\Models\Comment::class,
            'Country' => App\Domain\Life\Models\Country::class,
            'Radical' => App\Domain\Wanikani\Models\Radical::class,
            'Vocabulary' => App\Domain\Wanikani\Models\Vocabulary::class,
            'ChatMessage' => App\Models\ChatMessage::class,
            'ExternalIdentity' => App\Models\ExternalIdentity::class,
        ]);

        Http::globalOptions([
            'on_stats' => static fn (TransferStats $stats) => app(FailedHttpTransferStats::class)->remember($stats),
        ]);

        View::composer('tpl.breadcrumbs', static function (\Illuminate\View\View $view): void {
            if (!$view->offsetExists('breadcrumbs')) {
                $route = request()->route();

                $view->with(
                    'breadcrumbs',
                    app(Breadcrumbs::class)->resolve($route instanceof Route ? $route : null),
                );
            }
        });

        $this->parallelTestingSetUpDatabase();
        $this->testMacros();
    }

    private function parallelTestingSetUpDatabase(): void
    {
        ParallelTesting::setUpTestDatabase(static function () {
            // Часть функционала сайта завязана на user_id=1
            App\Factory\UserFactory::new()->root()->create();
        });
    }

    private function testMacros(): void
    {
        TestResponse::macro('assertBreadcrumbs', function (array $expected) {
            /** @var TestResponse $this */
            $dom = \Dom\HTMLDocument::createFromString((string) $this->getContent(), \LIBXML_NOERROR);
            $nav = $dom->querySelector('nav[aria-label="Breadcrumb"]');
            $actual = [];

            foreach ($nav->children ?? [] as $child) {
                if ($link = $child->querySelector('a[itemprop="item"]')) {
                    $actual[] = new Breadcrumb(
                        $link->querySelector('[itemprop="name"]')->textContent ?? '',
                        $link->getAttribute('href'),
                    );
                } elseif ($child->querySelector('svg') === null) {
                    $actual[] = new Breadcrumb($child->textContent);
                }
            }

            Assert::assertEquals($expected, $actual);

            return $this;
        });

        TestResponse::macro('assertHasCustomTitle', function () {
            /** @var TestResponse $this */
            Assert::assertStringNotContainsString('<title>' . App\Domain\Config::SiteName->get() . '</title>', (string) $this->getContent());

            return $this;
        });
    }
}
