<?php
/** @var \Illuminate\Database\Eloquent\Collection<int, \App\Domain\Wanikani\Models\Kanji> $kanjis */
/** @var array<int, true> $burned */
$burned ??= [];
$flat ??= false;
$title ??= __('japanese.kanji');
$isAuth = auth()->check();
?>

@if ($kanjis->count())
  <div x-data="wanikaniList">
    <div class="sm:flex items-center justify-between mt-6 mb-1">
      <h3 class="font-medium text-2xl mb-2">
        <span>{{ $title }}</span>
        <span class="text-base text-gray-500">{{ $kanjis->count() }}</span>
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
      @foreach ($kanjis as $kanji)
        @php($isBurned = $isAuth && isset($burned[$kanji->id]))
        <div
          class="group rounded-sm {{ $isBurned ? 'bg-burned hidden' : 'bg-kanji' }}"
          @if ($isBurned)
            :class="{ hidden: !showBurned }"
          @endif
        >
          <a
            class="block text-6xl leading-none ja-shadow py-2 text-white hover:text-grey-200"
            href="{{ $kanji->www() }}"
          >{{ $kanji->character }}</a>
          <div
            class="invisible group-hover:visible"
            :class="{ 'invisible group-hover:visible': !showLabels }"
          >
            <div class="ja-shadow-light">{{ $kanji->importantReading() }}</div>
            <div class="ja-shadow-light capitalize pb-2">{{ $kanji->firstMeaning() }}</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endif
