<?php

namespace App\Models;

use App\Domain\HasBreadcrumb;
use App\Domain\ImageConverter\ImageConverter;
use App\Observers\ImageObserver;
use App\Policies\ImagePolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

/**
 * @property int $id
 * @property int $user_id
 * @property string $slug
 * @property string $date
 * @property int $size
 * @property int $views
 * @property \Carbon\CarbonImmutable $created_at
 * @property-read \Carbon\CarbonImmutable $updated_at
 * @property-write \DateTimeInterface|string|null $updated_at
 * @property User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(ImageObserver::class)]
#[UsePolicy(ImagePolicy::class)]
class Image extends Model implements HasBreadcrumb
{
    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function breadcrumb(): string
    {
        return "#{$this->id}";
    }

    public function deleteFiles(): bool
    {
        return \Storage::disk('gallery')->delete([
            "{$this->splitDate()}/s/{$this->slug}",
            "{$this->splitDate()}/t/{$this->slug}",
            "{$this->splitDate()}/{$this->slug}",
        ]);
    }

    public static function newFromFile(UploadedFile $file, int $userId): self
    {
        $extension = $file->getMimeType() === 'image/png' ? 'png' : 'jpg';

        $image = new self;
        $image->date = date('ymd');
        $image->size = 0;
        $image->slug = sprintf('%s_%s.%s', $userId, \Str::random(10), $extension);
        $image->views = 0;
        $image->user_id = $userId;

        return $image;
    }

    public function originalUrl(): string
    {
        $date = \App::isProduction()
            ? $this->date
            : $this->splitDate();

        return \Storage::disk('gallery')->url("{$date}/{$this->slug}");
    }

    public function originalSecretUrl(): string
    {
        return \Storage::disk('gallery-raw')->url("{$this->splitDate()}/{$this->slug}");
    }

    public function resize(UploadedFile $file, int $newWidth, int $newHeight): UploadedFile
    {
        $source = $file->getRealPath();

        [$width, $height, $type] = getimagesize($source);

        $converter = app(ImageConverter::class);

        if ($type === IMAGETYPE_PNG) {
            $converter->png();
        }

        // Даже маленькие исходники пересохраняем, чтобы повернуть их и почистить профили (exif, icc)
        if ($width <= $newWidth && $height <= $newHeight) {
            return $converter
                ->autoOrient()
                ->quality(75)
                ->convert($source);
        }

        if ($type === IMAGETYPE_GIF) {
            return $converter
                ->firstFrame()
                ->resize($newWidth, $newHeight)
                ->convert($source);
        }

        return $converter
            ->autoOrient()
            ->resize($newWidth, $newHeight)
            ->filter('triangle')
            ->quality(75)
            ->convert($source);
    }

    public function siteThumbnail(UploadedFile $file): string|false
    {
        $thumbnail = $this->resize($file, 150, 150);

        return \Storage::disk('gallery')->putFileAs("{$this->splitDate()}/t", $thumbnail, $this->slug);
    }

    public function splitDate(): string
    {
        return implode('/', str_split($this->date, 2));
    }

    public function thumbnailUrl(): string
    {
        $date = \App::isProduction()
            ? $this->date
            : $this->splitDate();

        return \Storage::disk('gallery')->url("{$date}/t/{$this->slug}");
    }

    public function thumbnailSecretUrl(): string
    {
        return \Storage::disk('gallery-raw')->url("{$this->splitDate()}/t/{$this->slug}");
    }

    public function upload(UploadedFile $file): string|false
    {
        $newFile = $this->resize($file, 2000, 2000);

        $this->size = $newFile->getSize();

        return \Storage::disk('gallery')->putFileAs($this->splitDate(), $newFile, $this->slug);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'size' => 'int',
            'views' => 'int',
            'user_id' => 'int',
        ];
    }
}
