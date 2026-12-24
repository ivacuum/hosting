<?php
/** @var \Illuminate\Database\Eloquent\Collection<int, \App\Domain\Wanikani\Models\Radical> $radicals */
/** @var array<int, true> $burned */
$burned ??= [];
$flat ??= false;
$title ??= __('japanese.radicals');
$isAuth = auth()->check();
?>

@if ($radicals->count())
  <div x-data="wanikaniList">
    <div class="sm:flex items-center justify-between mt-6 mb-1">
      <h3 class="font-medium text-2xl mb-2">
        <span>{{ $title }}</span>
        <span class="text-base text-gray-500">{{ $radicals->count() }}</span>
      </h3>
      <div>
        <button
          class="btn btn-default leading-none"
          type="button"
          x-on:click="showLabels = !showLabels"
          x-text="showLabels ? @js(__('japanese.hide-labels')) : @js(__('japanese.show-labels'))"
        >@lang('japanese.show-labels')</button>
        @if (!$flat)
          <button
            class="btn btn-default leading-none"
            type="button"
            x-on:click="shuffle"
          >@lang('japanese.shuffle')</button>
          @auth
            <button
              class="btn btn-default leading-none"
              type="button"
              x-on:click="showBurned = !showBurned"
              x-text="showBurned ? @js(__('japanese.hide-burned')) : @js(__('japanese.show-burned'))"
            >@lang('japanese.show-burned')</button>
          @endauth
        @endif
      </div>
    </div>
    <div class="grid grid-cols-3 md:grid-cols-6 lg:grid-cols-7 xl:grid-cols-8 gap-px text-center text-white" x-ref="items">
      @foreach ($radicals as $radical)
        @php($isBurned = $isAuth && isset($burned[$radical->id]))
        <div
          class="group rounded-sm {{ $isBurned ? 'bg-burned hidden' : 'bg-radical' }}"
          @if ($isBurned)
            :class="{ hidden: !showBurned }"
          @endif
        >
          <a class="block text-6xl leading-none py-2 text-white hover:text-grey-200" href="{{ $radical->www() }}">
            @if ($radical->character)
              <div class="ja-shadow">
                {{ $radical->character }}
              </div>
            @else
              <div class="ja-image-shadow ja-svg">
                @svg (wk/$radical->meaning)
              </div>
            @endif
          </a>
          <div
            class="ja-shadow-light capitalize pb-2 invisible group-hover:visible"
            :class="{ 'invisible group-hover:visible': !showLabels }"
          >
            {{ $radical->meaning }}
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endif
