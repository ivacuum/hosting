<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Factory\TagFactory;
use App\Domain\Life\Factory\TripFactory;
use App\Domain\Life\Mcp\Tools\ListPhotosTool;
use App\Domain\Life\Models\Trip;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListPhotosToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListPhotosFiltersByTagsStatusAndMissingMetadata(): void
    {
        $untagged = PhotoFactory::new()->withTrip()->create();
        $hiddenUntagged = PhotoFactory::new()->withTrip()->hidden()->create();
        $tagged = PhotoFactory::new()->withTrip()->withTag()->create();
        $untaggedWithTakenAt = PhotoFactory::new()->withTrip()->withTakenAt('2019-07-14 16:20:05')->create();
        $afterId = $untagged->id - 1;

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'untagged' => true])
            ->assertOk()
            ->assertName('list-photos')
            ->assertStructuredContentPath('photos.*.id', [$untagged->id, $hiddenUntagged->id, $untaggedWithTakenAt->id]);

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'untagged' => true, 'status' => 'published'])
            ->assertStructuredContentPath('photos.*.id', [$untagged->id, $untaggedWithTakenAt->id]);

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'missing' => ['taken_at']])
            ->assertStructuredContentPath('photos.*.id', [$untagged->id, $hiddenUntagged->id, $tagged->id]);
    }

    public function testListPhotosFiltersByTripGigAndTag(): void
    {
        $tag = TagFactory::new()->create();
        $trip = TripFactory::new()->create();
        $tripPhoto = PhotoFactory::new()->withTrip($trip)->create();
        $taggedTripPhoto = PhotoFactory::new()->withTrip($trip)->withTag($tag)->create();
        $taggedGigPhoto = PhotoFactory::new()->withGig()->withTag($tag)->create();
        $afterId = $tripPhoto->id - 1;

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'trip_id' => $trip->id])
            ->assertStructuredContentPath('photos.*.id', [$tripPhoto->id, $taggedTripPhoto->id]);

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'gig_id' => $taggedGigPhoto->rel_id])
            ->assertStructuredContentPath('photos.*.id', [$taggedGigPhoto->id]);

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $afterId, 'tag_id' => $tag->id])
            ->assertStructuredContentPath('photos.*.id', [$taggedTripPhoto->id, $taggedGigPhoto->id]);
    }

    public function testListPhotosNearPlace(): void
    {
        $fortressGate = PhotoFactory::new()->withTrip()->withPoint('37.2873', '127.0262')->create();
        $oneAndHalfKilometersSouth = PhotoFactory::new()->withTrip()->withPoint('37.2740', '127.0260')->create();
        $onAnotherTripNearby = PhotoFactory::new()->withTrip()->withPoint('37.2880', '127.0255')->create();

        AcpServer::tool(ListPhotosTool::class, [
            'after_id' => $fortressGate->id - 1,
            'near' => ['lat' => 37.2875, 'lon' => 127.0260, 'radius_km' => 1],
        ])
            ->assertOk()
            ->assertStructuredContentPath('photos.*.id', [$fortressGate->id, $onAnotherTripNearby->id]);
    }

    public function testListPhotosReturnsPhotoFieldsPageByPage(): void
    {
        $trip = TripFactory::new()->withDates('2019-07-13 09:15:00', '2019-07-15 21:40:00')->create();
        $tag = TagFactory::new()->withTitle('phpunit закат', 'phpunit sunset')->create();
        $first = PhotoFactory::new()
            ->withTrip($trip)
            ->withPoint('37.2886', '127.0151')
            ->withTakenAt('2019-07-14 16:20:05')
            ->withTag($tag)
            ->create();
        $second = PhotoFactory::new()->withTrip($trip)->create();
        $third = PhotoFactory::new()->withTrip($trip)->create();

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $first->id - 1, 'limit' => 2])
            ->assertOk()
            ->assertStructuredContentPath('photos.*.id', [$first->id, $second->id])
            ->assertStructuredContentPath('next_after_id', $second->id)
            ->assertStructuredContentPath('photos.0', [
                'id' => $first->id,
                'slug' => $first->slug,
                'status' => 'published',
                'rel' => [
                    'type' => Relation::getMorphAlias(Trip::class),
                    'id' => $trip->id,
                    'slug' => $trip->slug,
                    'city_id' => $trip->city_id,
                    'date_start' => '2019-07-13T09:15:00',
                    'date_end' => '2019-07-15T21:40:00',
                ],
                'point' => ['lat' => 37.2886, 'lon' => 127.0151],
                'taken_at' => '2019-07-14T16:20:05',
                'altitude_cm' => null,
                'speed_meters_per_hour' => null,
                'direction_degrees' => null,
                'tag_ids' => [$tag->id],
                'original_url' => $first->originalUrl(),
            ]);

        AcpServer::tool(ListPhotosTool::class, ['after_id' => $second->id, 'limit' => 2])
            ->assertStructuredContentPath('photos.*.id', [$third->id])
            ->assertStructuredContentPath('next_after_id', null);
    }
}
