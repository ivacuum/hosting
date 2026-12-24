<?php
/** @var \Illuminate\Database\Eloquent\Collection<int, \App\Domain\Wanikani\Models\Vocabulary> $vocabularies */
/** @var array<int, true> $burned */
/** @var int|null $level */
/** @var bool $flat */
/** @var bool $range */
$isAuth = auth()->check();
?>

<div x-data="wanikaniList(@js((object) $burned))">
  <div class="sm:flex items-center justify-between mt-6 mb-1">
    <h3 class="font-medium text-2xl mb-2">
      <span>{{ $range ? __('Уровень :level', ['level' => $level]) : __('japanese.vocabulary') }}</span>
      <span class="text-base text-gray-500">{{ $vocabularies->count() }}</span>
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
  <div class="grid items-center text-xl text-center md:text-left vocab-grid gap-x-2 gap-y-1" x-ref="items">
    @foreach ($vocabularies as $vocab)
      @php($isBurned = $isAuth && isset($burned[$vocab->id]))
      <div
        class="{{ $isBurned ? 'hidden' : 'contents' }}"
        @if ($isAuth)
          :class="{ hidden: !showBurned && burned[{{ $vocab->id }}], contents: showBurned || !burned[{{ $vocab->id }}] }"
        @endif
      >
        <div>
          <a
            class="inline-block text-4xl leading-tight ja-shadow-light px-2 rounded-sm whitespace-nowrap text-white hover:text-grey-200 {{ $isBurned ? 'bg-burned' : 'bg-vocab' }}"
            @if ($isAuth)
              :class="{ 'bg-burned': burned[{{ $vocab->id }}], 'bg-vocab': !burned[{{ $vocab->id }}] }"
            @endif
            href="{{ $vocab->www() }}"
          >{{ $vocab->character }}</a>
        </div>
        <a
          class="text-center py-1"
          :class="{ invisible: showLabels }"
          href="#"
          x-on:click.prevent="toggleReveal({{ $vocab->id }})"
        >？</a>
        <div class="text-gray-500">
          @foreach (explode(', ', $vocab->kana) as $kana)
            <div
              class="leading-none whitespace-nowrap invisible hidden md:block"
              :class="{ 'invisible hidden md:block': !showLabels && !visible[{{ $vocab->id }}] }"
            >
              【{{ $kana }}】
            </div>
          @endforeach
        </div>
        <div
          class="invisible hidden md:block"
          :class="{ 'invisible hidden md:block': !showLabels && !visible[{{ $vocab->id }}] }"
        >
          {{ $vocab->meaning }}
        </div>
        @auth
          <a
            class="mb-6 md:mb-0 md:px-2 md:py-1 md:text-right invisible hidden md:block"
            :class="{ 'invisible hidden md:block': !showLabels && !visible[{{ $vocab->id }}] }"
            href="#"
            x-on:click.prevent="toggleBurn({{ $vocab->id }})"
          >
            <span
              class="{{ $isBurned ? 'text-gray-600 hover:text-gray-800' : 'text-red-600 hover:text-red-800' }}"
              :class="{ 'text-gray-600 hover:text-gray-800': burned[{{ $vocab->id }}], 'text-red-600 hover:text-red-800': !burned[{{ $vocab->id }}] }"
            >
              @svg (flame)
            </span>
          </a>
        @else
          <span></span>
        @endauth
      </div>
    @endforeach
  </div>
</div>
