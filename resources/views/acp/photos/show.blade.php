<?php
/**
 * @var \App\Domain\Life\Models\Photo $model
 */
?>
@extends('acp.show')

@section('content')
<div class="mt-4">
  <div class="aspect-4/3 w-full max-w-[120vh]">
    <img class="size-full rounded-sm border border-black/10 dark:border-white/10 object-contain" src="{{ $model->originalUrl() }}" alt="">
  </div>
</div>
@if ($model->taken_at || $model->altitude !== null || $model->speedInKmPerHour() > 0 || $model->direction !== null)
  <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-500 dark:text-slate-400">
    @if ($model->taken_at)
      <span>{{ $model->taken_at->isoFormat('LLL') }}</span>
    @endif
    @if ($model->altitude !== null)
      <span class="whitespace-nowrap">{{ __('Высота :altitude м', ['altitude' => ViewHelper::number($model->altitudeInMeters())]) }}</span>
    @endif
    @if ($model->speedInKmPerHour() > 0)
      <span class="whitespace-nowrap">{{ __('Скорость :speed км/ч', ['speed' => ViewHelper::number($model->speedInKmPerHour())]) }}</span>
    @endif
    @if ($model->direction !== null)
      <span class="inline-flex items-center gap-1" title="{{ $model->direction }}°">
        {{ App\Domain\Spatial\CompassDirection::fromDegrees($model->direction)->cameraFacing() }}
        <span class="inline-flex" style="transform: rotate({{ $model->direction }}deg)">@svg(view-cone)</span>
      </span>
    @endif
  </div>
@endif
@if ($model->tags->isNotEmpty())
  <div class="mt-4 flex flex-wrap items-center gap-1.5">
    @foreach ($model->tags as $tag)
      <span class="inline-flex items-stretch overflow-hidden rounded-sm border border-sky-700 text-sm text-sky-700">
        <a class="inline-flex items-center px-2 py-1 lowercase hover:bg-sky-700 hover:text-white" href="{{ Acp::show($tag) }}">
          #{{ $tag->title }}
        </a>
        <form method="POST" action="{{ to('acp/photos/{photo}/tags/{tag}', [$model, $tag]) }}">
          @method('DELETE')
          <button class="h-full cursor-pointer px-2 text-red-600 hover:bg-red-600 hover:text-white" type="submit" aria-label="{{ __('Удалить тэг') }} {{ $tag->title }}" title="@lang('Удалить тэг')">×</button>
        </form>
      </span>
    @endforeach

    <form method="POST" action="{{ to('acp/photos/{photo}/tags', $model) }}" onsubmit="return confirm('@lang('Удалить все тэги?')')">
      @method('DELETE')
      <button class="cursor-pointer rounded-sm border border-red-600 px-2 py-1 text-sm text-red-600 hover:bg-red-600 hover:text-white" type="submit">@lang('Удалить все тэги')</button>
    </form>
  </div>
@endif
@parent
@endsection
