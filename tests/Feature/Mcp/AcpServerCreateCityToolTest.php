<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\CountryFactory;
use App\Domain\Life\Factory\TripFactory;
use App\Domain\Life\Mcp\Tools\CreateCityTool;
use App\Domain\Life\Models\City;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerCreateCityToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testCreateCity(): void
    {
        $country = CountryFactory::new()->create();

        AcpServer::tool(CreateCityTool::class, [
            'country_id' => $country->id,
            'slug' => 'phpunit-city',
            'iata' => 'BEG',
            'title_ru' => 'phpunit Белград',
            'title_en' => 'phpunit Belgrade',
            'hashtags' => '#belgrade',
            'point' => ['lat' => 44.8125, 'lon' => 20.4612],
        ])
            ->assertOk()
            ->assertName('create-city')
            ->assertStructuredContent(fn ($json) => $json
                ->has('id')
                ->where('country_id', $country->id)
                ->where('slug', 'phpunit-city')
                ->where('iata', 'BEG')
                ->where('title_ru', 'phpunit Белград')
                ->where('title_en', 'phpunit Belgrade')
            );

        $city = City::query()->where('slug', 'phpunit-city')->firstOrFail();

        $this->assertSame('#belgrade', $city->hashtags);
        $this->assertEqualsWithDelta(44.8125, (float) $city->point->lat, 0.00001);
        $this->assertEqualsWithDelta(20.4612, (float) $city->point->lon, 0.00001);
    }

    public function testCreateCityRejectsSlugTakenByTrip(): void
    {
        $trip = TripFactory::new()->withSlug('phpunit-city')->create();

        AcpServer::tool(CreateCityTool::class, [
            'country_id' => $trip->city->country_id,
            'slug' => 'phpunit-city',
            'title_ru' => 'phpunit Белград',
            'title_en' => 'phpunit Belgrade',
        ])->assertHasErrors(['This slug is already used by a city, trip, gig, or artist.']);
    }
}
