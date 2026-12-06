<?php /** @var \App\Domain\Life\Livewire\PhotoShow $this */ ?>

<div>
  <div class="grid lg:grid-cols-6 gap-6 -mt-2">
    <div class="lg:col-span-5">
      <div class="-mx-4 sm:mx-0 relative text-center">
        @if ($next)
          <a
            wire:navigate
            class="absolute top-0 w-1/2 h-full z-10 left-0"
            id="prev_page"
            href="{{ to('photos/{photo}', [$next->id, 'city_id' => $cityId, 'country_id' => $countryId, 'tag_id' => $tagId, 'trip_id' => $tripId]) }}"
          >&nbsp;</a>
        @endif
        @if ($prev)
          <a
            wire:navigate
            class="absolute top-0 w-1/2 h-full z-10 left-1/2"
            id="next_page"
            href="{{ to('photos/{photo}', [$prev->id, 'city_id' => $cityId, 'country_id' => $countryId, 'tag_id' => $tagId, 'trip_id' => $tripId]) }}"
          >&nbsp;</a>
        @endif
        <div class="inline-block relative">
          @if ($next)
            <div class="absolute top-1/2 left-0 text-base md:text-2xl leading-none text-white drop-shadow-xs/90 -mt-2 md:-mt-3 pl-1">
              @svg (chevron-left)
            </div>
          @endif
          @if ($prev)
            <div class="absolute top-1/2 right-0 text-base md:text-2xl leading-none text-white drop-shadow-xs/90 -mt-2 md:-mt-3 pr-1">
              @svg (chevron-right)
            </div>
          @endif
          <img class="photo-show-img" src="{{ $photo->originalUrl() }}" alt="">
        </div>
      </div>
    </div>
    <div>
      <div class="flex flex-wrap gap-2 md:gap-0 md:flex-col">
        <div class="text-gray-500">@lang('История')</div>
        <a class="flex flex-wrap gap-1 items-center link-parent" href="{{ $photo->rel->www() }}#{{ basename($photo->slug) }}">
          <img class="flag-16 svg-shadow" src="{{ $photo->rel->city->country->flagUrl() }}" alt="" loading="lazy">
          <span class="link">{{ $photo->rel->title }}</span>
        </a>
      </div>

      <div class="flex flex-wrap gap-2 md:gap-0 md:flex-col mt-1 md:mt-4">
        <div class="text-gray-500">@lang('Дата снимка')</div>
        @if ($photo->taken_at)
          <div>{{ $photo->taken_at->isoFormat('LL') }}</div>
        @else
          <div>{{ $photo->isGig() ? $photo->rel->shortDate() : $photo->rel->period() }} {{ $photo->rel->year }}</div>
        @endif
      </div>

      <div class="mt-4">
        <div class="text-gray-500">
          @lang('Геотэги')
          @if ($photo->isOnMap())
            <a href="{{ to('photos/map', ['lat' => $photo->point->lat, 'lon' => $photo->point->lon, 'zoom' => 16]) }}">@svg (map-marker)</a>
          @endif
        </div>
        <div><a class="link lowercase" href="{{ to('photos/cities/{city}', $photo->rel->city->slug) }}">#{{ $photo->rel->city->title }}</a></div>
        <div><a class="link lowercase" href="{{ to('photos/countries/{country}', $photo->rel->city->country->slug) }}">#{{ $photo->rel->city->country->title }}</a></div>
      </div>

      @if ($photo->altitude !== null || $photo->speedInKmPerHour() > 0 || $photo->direction !== null)
        <div class="mt-4">
          <div class="text-gray-500">@lang('Съемка')</div>
          @if ($photo->altitude !== null)
            <div>{{ __('Высота :altitude м', ['altitude' => ViewHelper::number($photo->altitudeInMeters())]) }}</div>
          @endif
          @if ($photo->direction !== null)
            <div>
              {{ App\Domain\Spatial\CompassDirection::fromDegrees($photo->direction)->cameraFacing() }}
              <span class="inline-flex align-text-bottom text-gray-500" style="transform: rotate({{ $photo->direction }}deg)">@svg(view-cone)</span>
            </div>
          @endif
          @if ($photo->speedInKmPerHour() > 0)
            <div>{{ __('Скорость :speed км/ч', ['speed' => ViewHelper::number($photo->speedInKmPerHour())]) }}</div>
          @endif
        </div>
      @endif

      @if (count($photo->tags))
        <div class="mt-4">
          <div class="text-gray-500">@lang('Тэги')</div>
          @foreach ($photo->tags as $tag)
            <div>
              <a class="link" href="{{ $tag->www() }}">#{{ $tag->title }}</a>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>
  @if ($prev)
    <link rel="preload" as="image" href="{{ $prev->originalUrl() }}" fetchpriority="low">
  @endif
  @if ($next)
    <link rel="preload" as="image" href="{{ $next->originalUrl() }}" fetchpriority="low">
  @endif
</div>
