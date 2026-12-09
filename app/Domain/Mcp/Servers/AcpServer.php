<?php

namespace App\Domain\Mcp\Servers;

use App\Domain\Life\Mcp\Tools\AssignTagsTool;
use App\Domain\Life\Mcp\Tools\CreateCityTool;
use App\Domain\Life\Mcp\Tools\CreateCountryTool;
use App\Domain\Life\Mcp\Tools\CreateTagTool;
use App\Domain\Life\Mcp\Tools\CreateTripTool;
use App\Domain\Life\Mcp\Tools\ListCitiesTool;
use App\Domain\Life\Mcp\Tools\ListCountriesTool;
use App\Domain\Life\Mcp\Tools\ListPhotosTool;
use App\Domain\Life\Mcp\Tools\ListTagsTool;
use App\Domain\Life\Mcp\Tools\ListTripsTool;
use App\Domain\Life\Mcp\Tools\UpdatePhotoMetadataTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('ACP Server')]
#[Instructions('Owner-only access to vacuum.name data: photos from trips and gigs, trips, cities, countries, and the controlled tag vocabulary. Every photo belongs to one trip or gig. Every trip and gig belongs to one city, and every city to one country. Tags have Russian and English titles. Read tools are safe to call repeatedly. Write tools change production data, so call them only for the task at hand. assign-tags only attaches tags and never removes them.')]
#[Version('1.0.0')]
class AcpServer extends Server
{
    #[\Override]
    protected array $tools = [
        AssignTagsTool::class,
        CreateCityTool::class,
        CreateCountryTool::class,
        CreateTagTool::class,
        CreateTripTool::class,
        ListCitiesTool::class,
        ListCountriesTool::class,
        ListPhotosTool::class,
        ListTagsTool::class,
        ListTripsTool::class,
        UpdatePhotoMetadataTool::class,
    ];
}
