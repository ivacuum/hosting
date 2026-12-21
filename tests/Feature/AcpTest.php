<?php

namespace Tests\Feature;

use App\Domain\Breadcrumb;
use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Factory\CountryFactory;
use App\Factory\UserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpTest extends TestCase
{
    use BeAdmin;
    use DatabaseTransactions;

    public function testBreadcrumbsCreateEn(): void
    {
        $this->get('en/acp/cities/create')
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('ACP', '/en/acp'),
                new Breadcrumb('Cities', '/en/acp/cities'),
                new Breadcrumb('New city'),
            ]);
    }

    public function testBreadcrumbsEditEn(): void
    {
        $city = CityFactory::new()
            ->withCountry(CountryFactory::new()->withEmoji('🇷🇺'))
            ->withTitle('Калуга', 'Kaluga')
            ->create();

        $this->get("en/acp/cities/{$city->id}/edit")
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('ACP', '/en/acp'),
                new Breadcrumb('Cities', '/en/acp/cities'),
                new Breadcrumb('🇷🇺 Kaluga', "/en/acp/cities/{$city->id}"),
                new Breadcrumb('Edit'),
            ]);
    }

    public function testBreadcrumbsIndexEn(): void
    {
        $this->get('en/acp/cities')
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('ACP', '/en/acp'),
                new Breadcrumb('Cities'),
            ]);
    }

    public function testBreadcrumbsShowEn(): void
    {
        $city = CityFactory::new()
            ->withCountry(CountryFactory::new()->withEmoji('🇷🇺'))
            ->withTitle('Калуга', 'Kaluga')
            ->create();

        $this->get("en/acp/cities/{$city->id}")
            ->assertOk()
            ->assertBreadcrumbs([
                new Breadcrumb('ACP', '/en/acp'),
                new Breadcrumb('Cities', '/en/acp/cities'),
                new Breadcrumb('🇷🇺 Kaluga'),
            ]);
    }

    public function testClean(): void
    {
        \Storage::fake('temp');
        \Storage::disk('temp')->put('thumbnail.jpg', 'test image');

        $this
            ->delete('acp/dev/thumbnails/clean')
            ->assertRedirect('acp/dev/thumbnails');

        \Storage::disk('temp')->assertMissing('thumbnail.jpg');
    }

    public function testForbiddenForNonAdmin(): void
    {
        $this->be(UserFactory::new()->make())
            ->get('acp')
            ->assertForbidden();
    }

    public function testPageDev(): void
    {
        $this->get('acp/dev')->assertRedirect('/acp/dev/templates');
    }

    public function testPageDevEn(): void
    {
        $this->get('en/acp/dev')->assertRedirect('/en/acp/dev/templates');
    }

    public function testPageDevSvg(): void
    {
        $this->get('acp/dev/svg')->assertOk();
    }

    public function testPageDevThumbnails(): void
    {
        $this->get('acp/dev/thumbnails')->assertOk();
    }

    public function testRoot(): void
    {
        $this->get('acp')->assertOk();
    }
}
