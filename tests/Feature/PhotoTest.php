<?php

namespace Tests\Feature;

use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Factory\GigFactory;
use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Factory\TagFactory;
use App\Domain\Life\Factory\TripFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use DatabaseTransactions;

    public function testCities(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();

        $this->get('photos/cities')
            ->assertOk()
            ->assertSee($photo->rel->city->title);
    }

    public function testCity(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();

        $this->get("photos/cities/{$photo->rel->city->slug}")
            ->assertOk()
            ->assertSee($photo->rel->city->title);
    }

    public function testCityWithoutTrips(): void
    {
        $city = CityFactory::new()->create();

        $this->get("photos/cities/{$city->slug}")
            ->assertNotFound();
    }

    public function testCountries(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();
        $inactiveTrip = TripFactory::new()->inactive()->create();

        $this->get('photos/countries')
            ->assertOk()
            ->assertSee($photo->rel->city->country->title)
            ->assertDontSee($inactiveTrip->city->country->title);
    }

    public function testCountry(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();

        $this->get("photos/countries/{$photo->rel->city->country->slug}")
            ->assertOk()
            ->assertSee($photo->rel->city->country->title);
    }

    public function testCountryWithoutTrips(): void
    {
        $city = CityFactory::new()->create();

        $this->get("photos/countries/{$city->country->slug}")
            ->assertNotFound();
    }

    public function testFaq(): void
    {
        $this->get('photos/faq')
            ->assertOk();
    }

    public function testIndex(): void
    {
        PhotoFactory::new()->withTrip()->create();

        $this->get('photos')
            ->assertOk();
    }

    public function testMap(): void
    {
        $this->get('photos/map')
            ->assertOk();
    }

    public function testMapPointAtEquator(): void
    {
        $photo = PhotoFactory::new()
            ->withPoint(0, 15)
            ->withTrip()
            ->create();

        $this->getJson("photos/map?trip_id={$photo->rel_id}")
            ->assertOk()
            ->assertJsonCount(1, 'points')
            ->assertJsonPath('points.0', [0, 15, 0, $photo->filename(), null]);
    }

    public function testMapPointsOfAllTripsAndGigs(): void
    {
        $tripPhoto = PhotoFactory::new()
            ->withPoint(5, 15)
            ->withTrip(TripFactory::new()->withDates('2025-03-10', '2025-04-02'))
            ->create();

        $gigPhoto = PhotoFactory::new()
            ->withPoint(45, 55)
            ->withGig(GigFactory::new()->withDate('2025-03-14')->withTitle('Концерт', 'Concert'))
            ->create();

        $groups = $this->getJson('photos/map')
            ->assertOk()
            ->json('groups');

        $this->assertContains([
            $tripPhoto->rel->www(),
            "{$tripPhoto->rel->title}, март–апрель 2025",
            "https://life.ivacuum.org/-/500x375/{$tripPhoto->folder()}",
        ], $groups);

        $this->assertContains([
            $gigPhoto->rel->www(),
            "Концерт, 14\u{00A0}марта 2025",
            "https://life.ivacuum.org/-/500x375/gigs/{$gigPhoto->folder()}",
        ], $groups);
    }

    public function testMapPointsOfOneTrip(): void
    {
        $trip = TripFactory::new()
            ->withDates('2025-03-10', '2025-03-12')
            ->create();

        $firstPhoto = PhotoFactory::new()
            ->withPoint(5, 15)
            ->withDirection(161)
            ->withSlug("{$trip->slug}/first.jpg")
            ->withTrip($trip)
            ->create();

        PhotoFactory::new()
            ->withPoint('5.5', '15.25')
            ->withSlug("{$trip->slug}/second.jpg")
            ->withTrip($trip)
            ->create();

        PhotoFactory::new()->withPoint(25, 35)->withTrip()->create();

        $this->getJson("photos/map?trip_id={$trip->id}")
            ->assertOk()
            ->assertExactJson([
                'groups' => [
                    [
                        $firstPhoto->rel->www(),
                        "{$trip->title}, март 2025",
                        "https://life.ivacuum.org/-/500x375/{$trip->slug}",
                    ],
                ],
                'points' => [
                    [5.0, 15.0, 0, 'first.jpg', 161],
                    [5.5, 15.25, 0, 'second.jpg', null],
                ],
            ]);
    }

    public function testShowGigPhoto(): void
    {
        $gig = GigFactory::new()
            ->withDate('2025-03-14')
            ->withTitle('Концерт', 'Concert')
            ->create();

        $photo = PhotoFactory::new()
            ->withSlug('test/concert.jpg')
            ->withGig($gig)
            ->create();

        $this->get("photos/{$photo->id}")
            ->assertOk()
            ->assertSee("<title>Концерт, 14\u{00A0}марта 2025</title>", false)
            ->assertSeeText("14\u{00A0}марта 2025")
            ->assertSee('src="https://life.ivacuum.org/gigs/test/concert.jpg"', false);
    }

    public function testTag(): void
    {
        $photo = PhotoFactory::new()
            ->withTag()
            ->withTrip()
            ->create();

        $this->get("photos/tags/{$photo->tags->first()->id}")
            ->assertOk()
            ->assertSee($photo->tags->first()->title);
    }

    public function testTags(): void
    {
        $publishedTag = TagFactory::new()
            ->withTitle('phpunit опубликованный тэг', 'phpunit published tag')
            ->create();

        $hiddenTag = TagFactory::new()
            ->withTitle('phpunit скрытый тэг', 'phpunit hidden tag')
            ->create();

        PhotoFactory::new()->withTag($publishedTag)->withTrip()->create();
        PhotoFactory::new()->withTag($publishedTag)->withTrip()->create();
        PhotoFactory::new()->hidden()->withTag($publishedTag)->withTrip()->create();
        PhotoFactory::new()->hidden()->withTag($hiddenTag)->withTrip()->create();

        $response = $this->get('photos/tags')
            ->assertOk()
            ->assertSee($publishedTag->title)
            ->assertDontSee($hiddenTag->title);

        $this->assertSame(2, $response->viewData('tags')->firstWhere('id', $publishedTag->id)->photos_published_count);
    }

    public function testTrip(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();

        $this->get("photos/trips/{$photo->rel->id}")
            ->assertOk()
            ->assertSee($photo->rel->title);
    }

    public function testTrips(): void
    {
        $trip = TripFactory::new()->metaImage()->create();

        $this->get('photos/trips')
            ->assertOk()
            ->assertSee($trip->title);
    }
}
