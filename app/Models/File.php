<?php

namespace App\Models;

use App\Domain\FileStatus;
use App\Domain\HasBreadcrumb;
use App\Observers\FileObserver;
use App\Policies\FilePolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $folder
 * @property string $title
 * @property string $slug
 * @property int $size
 * @property string $extension
 * @property FileStatus $status
 * @property int $downloads
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
#[ObservedBy(FileObserver::class)]
#[UsePolicy(FilePolicy::class)]
class File extends Model implements HasBreadcrumb
{
    #[\Override]
    protected $attributes = [
        'folder' => '',
        'status' => FileStatus::Published,
        'downloads' => 0,
    ];

    // Methods
    public function basename(): string
    {
        return "{$this->slug}.{$this->extension}";
    }

    public function breadcrumb(): string
    {
        return $this->title;
    }

    public function downloadPath()
    {
        return \Storage::disk('files')->url($this->path());
    }

    public function incrementDownloads(): void
    {
        Model::withoutTimestamps(fn () => $this->increment('downloads'));

        event(new \App\Events\Stats\FileDownloadClicked);
    }

    public function path(): string
    {
        $folder = $this->folder !== ''
            ? "{$this->folder}/"
            : '';

        return $folder . $this->basename();
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'size' => 'int',
            'status' => FileStatus::class,
            'downloads' => 'int',
        ];
    }
}
