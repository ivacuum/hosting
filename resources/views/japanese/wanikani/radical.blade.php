<?php /** @var \App\Domain\Wanikani\Models\Radical $radical */ ?>

@extends('japanese.wanikani.base')

@section('content')
<div class="items-center flex flex-wrap font-medium text-4xl">
  <a
    class="bg-gray-600 hover:bg-gray-700 ja-shadow-light mr-2 px-4 py-1 rounded-sm text-white hover:text-white"
    href="{{ to('japanese/wanikani/level/{level}', $radical->level) }}"
  >{{ $radical->level }}</a>
  <div class="bg-radical text-white mr-4 px-2 py-1 rounded-sm">
    @if ($radical->character)
      <span class="ja-shadow-light">{{ $radical->character }}</span>
    @else
      <div class="ja-image-shadow ja-svg">
        @svg (wk/$radical->meaning)
      </div>
    @endif
  </div>
  <div class="capitalize tracking-tight">{{ $radical->meaning }}</div>
</div>

@include('japanese.wanikani.kanji-list', ['kanjis' => $kanjis, 'burned' => $burnedKanjis])

<div class="mt-12">
  <a class="mr-4" href="{{ $radical->externalLink() }}" rel="noreferrer">
    WaniKani
    @svg (external-link)
  </a>
</div>

@auth
  <div class="mt-6">
    @livewire(App\Domain\Wanikani\Livewire\BurnRadical::class, ['id' => $radical->id, 'burned' => $radical->burnable !== null])
  </div>
@endauth
@endsection
