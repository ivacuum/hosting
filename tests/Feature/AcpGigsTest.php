<?php

namespace Tests\Feature;

use App\Domain\Life\Factory\ArtistFactory;
use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Factory\GigFactory;
use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\GigStatus;
use App\Livewire\Acp\GigForm;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpGigsTest extends TestCase
{
    use BeAdmin;
    use DatabaseTransactions;

    public function testCreate(): void
    {
        $this->get('acp/gigs/create')
            ->assertOk()
            ->assertSeeLivewire(GigForm::class);
    }

    public function testCreatePrefilled(): void
    {
        $artist = ArtistFactory::new()
            ->withSlug('phpunit-artist')
            ->withTitle('Phpunit Artist')
            ->create();

        $city = CityFactory::new()->create();

        $source = GigFactory::new()
            ->withArtist($artist)
            ->withCity($city)
            ->withDate('2024-03-01 20:00:00')
            ->withMetaDescription(
                russianMetaDescription: 'Описание концерта на русском',
                englishMetaDescription: 'English concert description',
            )
            ->withMetaImage('https://example.com/phpunit-artist.jpg')
            ->withSlug('phpunit-artist.2024.03.01')
            ->withTitle(
                russianTitle: 'Концерт Phpunit Artist в Городе',
                englishTitle: 'Phpunit Artist in City',
            )
            ->create();

        \Livewire::test(GigForm::class, ['sourceId' => $source->id])
            ->assertSet('id', null)
            ->assertSet('sourceId', $source->id)
            ->assertSet('artistId', $artist->id)
            ->assertSet('cityId', $city->id)
            ->assertSet('titleEn', 'Phpunit Artist in City')
            ->assertSet('titleRu', 'Концерт Phpunit Artist в Городе')
            ->assertSet('metaImage', 'https://example.com/phpunit-artist.jpg')
            ->assertSet('metaDescriptionEn', 'English concert description')
            ->assertSet('metaDescriptionRu', 'Описание концерта на русском')
            ->assertSet('date', '2024-03-01T20:00:00')
            ->assertSet('slug', 'phpunit-artist.2024.03.01')
            ->assertSet('status', GigStatus::Inactive);
    }

    public function testDestroyWithPhotosFails(): void
    {
        $gig = GigFactory::new()->create();
        $photo = PhotoFactory::new()->withGig($gig)->create();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Gig with photos cannot be deleted.');

        try {
            $gig->delete();
        } finally {
            $this->assertDatabaseHas('gigs', ['id' => $gig->id]);
            $this->assertDatabaseHas('photos', ['id' => $photo->id]);
        }
    }

    public function testEdit(): void
    {
        $gig = GigFactory::new()->create();

        $this->get("acp/gigs/{$gig->id}/edit")
            ->assertOk()
            ->assertSee($gig->title)
            ->assertSeeLivewire(GigForm::class);
    }

    public function testIndex(): void
    {
        GigFactory::new()->create();

        $this->get('acp/gigs')
            ->assertOk();
    }

    public function testShow(): void
    {
        $gig = GigFactory::new()->create();

        $this->get("acp/gigs/{$gig->id}")
            ->assertOk()
            ->assertSee($gig->title);
    }

    public function testStore(): void
    {
        $this->travelTo('2024-03-01');

        $artist = ArtistFactory::new()
            ->withSlug('phpunit-artist')
            ->withTitle('phpunit artist')
            ->create();
        $city = CityFactory::new()->create();

        \Livewire::test(GigForm::class)
            ->set('cityId', $city->id)
            ->set('artistId', $artist->id)
            ->set('date', '2024-03-01T00:00')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('/acp/gigs');

        $this->assertDatabaseHas('gigs', [
            'city_id' => $city->id,
            'artist_id' => $artist->id,
            'date' => '2024-03-01 00:00:00',
            'slug' => 'phpunit-artist.2024',
            'title_en' => 'phpunit artist',
            'title_ru' => 'phpunit artist',
        ]);
    }

    public function testUpdate(): void
    {
        $gig = GigFactory::new()->create();

        \Livewire::test(GigForm::class, ['id' => $gig->id])
            ->set('status', GigStatus::Inactive->value)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect('/acp/gigs');

        $gig->refresh();

        $this->assertSame(GigStatus::Inactive, $gig->status);
    }
}
