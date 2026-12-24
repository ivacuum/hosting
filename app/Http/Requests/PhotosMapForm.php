<?php

namespace App\Http\Requests;

use App\Domain\Life\Models\Photo;
use App\Domain\Life\Scope\PhotoPublishedScope;
use Illuminate\Foundation\Http\FormRequest;

class PhotosMapForm extends FormRequest
{
    public Photo|null $photo = null;
    public readonly int $zoom;
    public readonly int $clusterSize;
    public readonly bool $clusterize;
    public readonly float $lat;
    public readonly float $lon;
    public readonly int|null $tripId;
    public readonly int|null $clusterMaxZoom;
    public readonly string|null $photoSlug;

    public function rules(): array
    {
        return [
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
            'zoom' => ['nullable', 'integer', 'between:0,23'],
            'photo' => 'nullable|string',
            'trip_id' => 'nullable|integer',
            'clusterize' => ['nullable', 'boolean'],
            'cluster-size' => ['nullable', 'integer', 'min:1'],
            'cluster-max-zoom' => ['nullable', 'integer', 'between:0,23'],
        ];
    }

    #[\Override]
    protected function passedValidation()
    {
        $this->lat = $this->float('lat', 52, strict: true);
        $this->lon = $this->float('lon', 30, strict: true);
        $this->zoom = $this->integer('zoom', 4, strict: true);
        $this->tripId = $this->input('trip_id');
        $this->photoSlug = $this->input('photo');
        $this->clusterize = $this->boolean('clusterize', true, strict: true);
        $this->clusterSize = $this->integer('cluster-size', 64, strict: true);
        $this->clusterMaxZoom = $this->input('cluster-max-zoom') !== null
            ? $this->integer('cluster-max-zoom')
            : null;

        $this->photo = $this->photoSlug
            ? Photo::query()
                ->where('slug', $this->photoSlug)
                ->tap(new PhotoPublishedScope)
                ->first()
            : null;
    }
}
