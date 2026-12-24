@extends('japanese.wanikani.base')

@section('content')
<h1 class="font-medium text-3xl tracking-tight mb-2">@lang('japanese.vocabulary')</h1>
@foreach (range($from, $to) as $level)
  @php($levelVocabularies = $vocabularies->get($level, new Illuminate\Database\Eloquent\Collection))
  @livewire(App\Domain\Wanikani\Livewire\VocabularyList::class, [
    'level' => $level,
    'range' => true,
    'vocabularies' => $levelVocabularies,
    'burned' => array_intersect_key($burned, array_flip($levelVocabularies->modelKeys())),
  ])
@endforeach

<div class="flex items-center justify-between mt-4">
  <div>
    @if ($from > 5)
      <a href="{{ to('japanese/wanikani/vocabulary', ['from' => $from - 5]) }}" id="prev_page">
        @svg (chevron-left)
        @lang('Уровень :level', ['level' => max(1, $from - 5) . '–' . min(60, $from - 1)])
      </a>
    @endif
  </div>
  <div>
    @if ($to < 56)
      <a href="{{ to('japanese/wanikani/vocabulary', ['from' => $to + 1]) }}" id="next_page">
        @lang('Уровень :level', ['level' => min(60, $to + 1) . '–' . min(60, $to + 5)])
        @svg (chevron-right)
      </a>
    @endif
  </div>
</div>
@endsection
