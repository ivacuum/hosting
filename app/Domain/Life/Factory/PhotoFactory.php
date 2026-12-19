<?php

namespace App\Domain\Life\Factory;

use App\Domain\Life\Models\Gig;
use App\Domain\Life\Models\Photo;
use App\Domain\Life\Models\Tag;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\PhotoStatus;
use App\Domain\Spatial\Point;
use App\Factory\UserFactory;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;

class PhotoFactory
{
    private int|null $views = null;
    private int|null $altitudeCm = null;
    private int|null $directionDegrees = null;
    private int|null $speedMetersPerHour = null;
    private string|null $lat = null;
    private string|null $lon = null;
    private string|null $slug = null;
    private PhotoStatus $status = PhotoStatus::Published;
    private string|null $takenAt = null;

    private int|Gig|GigFactory|null $gig = null;
    private int|Trip|TripFactory|null $trip = null;
    private int|User|UserFactory $user = 1;

    /** @var list<Tag|TagFactory> */
    private array $tags = [];

    public function create(): Photo
    {
        $photo = $this->make();
        $photo->user_id ??= ($this->user instanceof UserFactory ? $this->user : UserFactory::new())->create()->id;

        if ($this->gig instanceof GigFactory) {
            $gig = $this->gig->create();

            $photo->rel_id = $gig->id;
            $photo->rel_type = Relation::getMorphAlias(Gig::class);
        }

        if ($this->trip instanceof TripFactory) {
            $trip = $this->trip->withUser($photo->user_id)->create();

            $photo->rel_id = $trip->id;
            $photo->rel_type = Relation::getMorphAlias(Trip::class);
        }

        $photo->save();

        if ($this->tags !== []) {
            $tagIds = collect($this->tags)
                ->map(static fn (Tag|TagFactory $tag): int => (
                    $tag instanceof TagFactory ? $tag->create() : $tag
                )->getKey())
                ->unique()
                ->all();

            $photo->tags()->attach($tagIds);
        }

        return $photo;
    }

    #[\NoDiscard]
    public function hidden(): self
    {
        return $this->withStatus(PhotoStatus::Hidden);
    }

    public function make(): Photo
    {
        $lat = $this->lat ?? (string) fake()->optional(0.9, '')->latitude();
        $lon = $this->lon ?? ($lat !== '' ? (string) fake()->longitude() : '');

        $photo = new Photo;
        $photo->slug = $this->slug ?? 'test/' . fake()->uuid() . '.jpg';
        $photo->point = $lat !== ''
            ? new Point($lat, $lon)
            : null;
        $photo->speed = $this->speedMetersPerHour;
        $photo->views = $this->views ?? fake()->optional(0.9, 0)->numberBetween(1, 10000);
        $photo->rel_id = match (true) {
            $this->gig instanceof Gig => $this->gig->id,
            is_int($this->gig) => $this->gig,
            $this->trip instanceof Trip => $this->trip->id,
            is_int($this->trip) => $this->trip,
            default => null,
        };
        $photo->status = $this->status;
        $photo->altitude = $this->altitudeCm;
        $photo->taken_at = $this->takenAt;
        $photo->user_id = match (true) {
            $this->user instanceof User => $this->user->id,
            is_int($this->user) => $this->user,
            default => null,
        };
        $photo->rel_type = match (true) {
            $this->gig instanceof Gig,
            is_int($this->gig) => Relation::getMorphAlias(Gig::class),
            $this->trip instanceof Trip,
            is_int($this->trip) => Relation::getMorphAlias(Trip::class),
            default => null,
        };
        $photo->direction = $this->directionDegrees;

        return $photo;
    }

    public static function new(): self
    {
        return new self;
    }

    #[\NoDiscard]
    public function withAltitude(int $altitudeCm): self
    {
        return clone ($this, ['altitudeCm' => $altitudeCm]);
    }

    #[\NoDiscard]
    public function withDirection(int $directionDegrees): self
    {
        return clone ($this, ['directionDegrees' => $directionDegrees]);
    }

    #[\NoDiscard]
    public function withGig(int|Gig|GigFactory|null $gig = null): self
    {
        return clone ($this, [
            'gig' => $gig ?? GigFactory::new(),
            'trip' => null,
        ]);
    }

    #[\NoDiscard]
    public function withPoint(string|int $lat, string|int $lon): self
    {
        return clone ($this, [
            'lat' => $lat,
            'lon' => $lon,
        ]);
    }

    #[\NoDiscard]
    public function withSlug(string $slug): self
    {
        return clone ($this, ['slug' => $slug]);
    }

    #[\NoDiscard]
    public function withSpeed(int $speedMetersPerHour): self
    {
        return clone ($this, ['speedMetersPerHour' => $speedMetersPerHour]);
    }

    #[\NoDiscard]
    public function withStatus(PhotoStatus $status): self
    {
        return clone ($this, ['status' => $status]);
    }

    #[\NoDiscard]
    public function withTag(Tag|TagFactory|null $tag = null): self
    {
        return $this->withTags($tag ?? TagFactory::new());
    }

    #[\NoDiscard]
    public function withTags(Tag|TagFactory ...$tags): self
    {
        return clone ($this, ['tags' => $tags]);
    }

    #[\NoDiscard]
    public function withTakenAt(string $takenAt): self
    {
        return clone ($this, ['takenAt' => $takenAt]);
    }

    #[\NoDiscard]
    public function withTrip(int|Trip|TripFactory|null $trip = null): self
    {
        return clone ($this, [
            'gig' => null,
            'trip' => $trip ?? TripFactory::new()->metaImage(),
        ]);
    }

    #[\NoDiscard]
    public function withUser(int|User|UserFactory|null $user = null): self
    {
        return clone ($this, ['user' => $user ?? UserFactory::new()]);
    }

    #[\NoDiscard]
    public function withViews(int $views): self
    {
        return clone ($this, ['views' => $views]);
    }
}
