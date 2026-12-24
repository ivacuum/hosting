@extends('japanese.wanikani.base')

@section('content')
<h1 class="font-medium text-3xl tracking-tight mb-2">@lang('Уровень :level', ['level' => $level])</h1>

@include('japanese.wanikani.radical-list', ['radicals' => $radicals, 'burned' => $burnedRadicals])
@include('japanese.wanikani.kanji-list', ['kanjis' => $kanjis, 'burned' => $burnedKanjis])
@livewire(App\Domain\Wanikani\Livewire\VocabularyList::class, ['level' => $level])

<div class="flex items-center justify-between mt-4">
  <div>
    @if ($level > 1)
      <a href="{{ to('japanese/wanikani/level/{level}', $level - 1) }}" id="prev_page">
        @svg (chevron-left)
        @lang('Уровень :level', ['level' => $level - 1])
      </a>
    @endif
  </div>
  <div>
    @if ($level < 60)
      <a href="{{ to('japanese/wanikani/level/{level}', $level + 1) }}" id="next_page">
        @lang('Уровень :level', ['level' => $level + 1])
        @svg (chevron-right)
      </a>
    @endif
  </div>
</div>
@endsection
