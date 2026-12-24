@extends('japanese.wanikani.base')

@section('content')
<h1 class="font-medium text-3xl tracking-tight mb-2">@lang('japanese.radicals')</h1>
@foreach (range($from, $to) as $level)
  @include('japanese.wanikani.radical-list', [
    'radicals' => $radicals->get($level, new Illuminate\Database\Eloquent\Collection),
    'burned' => $burned,
    'title' => __('Уровень :level', ['level' => $level]),
  ])
@endforeach

<div class="flex items-center justify-between mt-4">
  <div>
    @if ($from > 10)
      <a href="{{ to('japanese/wanikani/radicals', ['from' => $from - 10]) }}" id="prev_page">
        @svg (chevron-left)
        @lang('Уровень :level', ['level' => max(1, $from - 10) . '–' . min(60, $from - 1)])
      </a>
    @endif
  </div>
  <div>
    @if ($to < 51)
      <a href="{{ to('japanese/wanikani/radicals', ['from' => $to + 1]) }}" id="next_page">
        @lang('Уровень :level', ['level' => min(60, $to + 1) . '–' . min(60, $to + 10)])
        @svg (chevron-right)
      </a>
    @endif
  </div>
</div>
@endsection
