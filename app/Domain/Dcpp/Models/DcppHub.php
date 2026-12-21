<?php

namespace App\Domain\Dcpp\Models;

use App\Domain\Dcpp\DcppHubStatus;
use App\Domain\Dcpp\Observer\DcppHubObserver;
use App\Domain\Dcpp\Policy\DcppHubPolicy;
use App\Domain\HasBreadcrumb;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $address
 * @property int $port
 * @property DcppHubStatus $status
 * @property bool $is_online
 * @property int $clicks
 * @property \Carbon\CarbonImmutable $queried_at
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
#[ObservedBy(DcppHubObserver::class)]
#[UsePolicy(DcppHubPolicy::class)]
class DcppHub extends Model implements HasBreadcrumb
{
    #[\Override]
    protected $attributes = [
        'port' => 411,
        'status' => DcppHubStatus::Published,
    ];

    public function breadcrumb(): string
    {
        return $this->address;
    }

    public function externalLink(): string
    {
        return "dchub://{$this->address}" . ($this->port !== 411 ? ":{$this->port}" : '');
    }

    public function incrementClicks(): void
    {
        Model::withoutTimestamps(fn () => $this->increment('clicks'));

        event(new \App\Events\Stats\DcppHubClicked);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'port' => 'int',
            'status' => DcppHubStatus::class,
            'clicks' => 'int',
            'is_online' => 'bool',
            'queried_at' => 'datetime',
        ];
    }
}
