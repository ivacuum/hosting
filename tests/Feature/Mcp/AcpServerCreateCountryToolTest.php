<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\CountryFactory;
use App\Domain\Life\Mcp\Tools\CreateCountryTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerCreateCountryToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testCreateCountry(): void
    {
        AcpServer::tool(CreateCountryTool::class, [
            'slug' => 'phpunit-country',
            'emoji' => '🇷🇸',
            'title_ru' => 'phpunit Сербия',
            'title_en' => 'phpunit Serbia',
            'hashtags' => '#serbia',
        ])
            ->assertOk()
            ->assertName('create-country')
            ->assertStructuredContent(fn ($json) => $json
                ->has('id')
                ->where('slug', 'phpunit-country')
                ->where('emoji', '🇷🇸')
                ->where('title_ru', 'phpunit Сербия')
                ->where('title_en', 'phpunit Serbia')
                ->where('hashtags', '#serbia')
            );

        $this->assertDatabaseHas('countries', [
            'slug' => 'phpunit-country',
            'title_ru' => 'phpunit Сербия',
            'title_en' => 'phpunit Serbia',
            'hashtags' => '#serbia',
        ]);
    }

    public function testCreateCountryRejectsDuplicateSlug(): void
    {
        CountryFactory::new()->withSlug('phpunit-country')->create();

        AcpServer::tool(CreateCountryTool::class, [
            'slug' => 'phpunit-country',
            'title_ru' => 'phpunit Сербия',
            'title_en' => 'phpunit Serbia',
        ])->assertHasErrors(['A country with this slug already exists.']);
    }
}
