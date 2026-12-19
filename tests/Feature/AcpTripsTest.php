<?php

namespace Tests\Feature;

use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Factory\TripFactory;
use App\Domain\Life\PhotoStatus;
use App\Domain\Life\TripStatus;
use App\Factory\CommentFactory;
use App\Livewire\Acp\TripForm;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpTripsTest extends TestCase
{
    use BeAdmin;
    use DatabaseTransactions;

    public function testCreate(): void
    {
        $this->get('acp/trips/create')
            ->assertOk()
            ->assertSeeLivewire(TripForm::class);
    }

    public function testDestroyWithPhotosFails(): void
    {
        $trip = TripFactory::new()->create();
        $photo = PhotoFactory::new()->withTrip($trip)->create();
        $comment = CommentFactory::new()->withTrip($trip)->create();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Trip with photos cannot be deleted.');

        try {
            $trip->delete();
        } finally {
            $this->assertDatabaseHas('trips', ['id' => $trip->id]);
            $this->assertDatabaseHas('photos', ['id' => $photo->id]);
            $this->assertDatabaseHas('comments', ['id' => $comment->id]);
        }
    }

    public function testEdit(): void
    {
        $trip = TripFactory::new()->create();

        $this->get("acp/trips/{$trip->id}/edit")
            ->assertOk()
            ->assertSeeLivewire(TripForm::class);
    }

    public function testIndex(): void
    {
        TripFactory::new()->create();

        $this->get('acp/trips')
            ->assertOk();
    }

    public function testShow(): void
    {
        $trip = TripFactory::new()->create();

        $this->get("acp/trips/{$trip->id}")
            ->assertOk();
    }

    public function testStore(): void
    {
        $city = CityFactory::new()
            ->withTitle('phpunit city ru', 'phpunit city en')
            ->create();

        \Livewire::test(TripForm::class)
            ->set('cityId', $city->id)
            ->set('dateStart', '2034-03-01T00:00')
            ->set('dateEnd', '2034-03-03T00:00')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('/acp/trips');

        $this->get('acp/trips')
            ->assertSee('phpunit city ru');
    }

    public function testUpdate(): void
    {
        $trip = TripFactory::new()->create();
        $photo = PhotoFactory::new()
            ->withTrip($trip)
            ->withSlug("{$trip->slug}/photo.jpg")
            ->create();

        \Livewire::test(TripForm::class, ['id' => $trip->id])
            ->set('status', TripStatus::Hidden->value)
            ->set('slug', 'phpunit-renamed.2026')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('/acp/trips');

        $trip->refresh();
        $photo->refresh();

        $this->assertTrue($trip->status->isHidden());
        $this->assertSame(PhotoStatus::Hidden, $photo->status);
        $this->assertSame('phpunit-renamed.2026/photo.jpg', $photo->slug);
    }
}
