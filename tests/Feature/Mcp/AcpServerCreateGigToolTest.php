<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\ArtistFactory;
use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\GigStatus;
use App\Domain\Life\Mcp\Tools\CreateGigTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerCreateGigToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testCreateGig(): void
    {
        $artist = ArtistFactory::new()->withTitle('phpunit Rammstein')->create();
        $city = CityFactory::new()->create();

        AcpServer::tool(CreateGigTool::class, [
            'artist_id' => $artist->id,
            'city_id' => $city->id,
            'slug' => 'phpunit_gig.2019.spb',
            'date' => '2019-07-28T20:00:00',
            'title_en' => '   ',
        ])
            ->assertOk()
            ->assertName('create-gig')
            ->assertStructuredContent(fn ($json) => $json
                ->has('id')
                ->where('artist_id', $artist->id)
                ->where('city_id', $city->id)
                ->where('slug', 'phpunit_gig.2019.spb')
                ->where('title_ru', 'phpunit Rammstein')
                ->where('title_en', 'phpunit Rammstein')
                ->where('date', '2019-07-28T20:00:00')
                ->where('status', 'inactive')
                ->etc()
            );

        $this->assertDatabaseHas('gigs', [
            'artist_id' => $artist->id,
            'slug' => 'phpunit_gig.2019.spb',
            'status' => GigStatus::Inactive->value,
            'date' => '2019-07-28 20:00:00',
        ]);
    }
}
