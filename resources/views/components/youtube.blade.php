@props(['v', 'title', 'start' => null])
@php($startQuery = $start ? "&start={$start}" : '')

<div class="-mt-4 mb-4 relative js-youtube">
  <span class="js-youtube-collapsed">
    <span class="text-red-700">
      @svg (play)
    </span>
    <a class="pseudo js-youtube-open">@lang('Открыть видео :title', ['title' => $title])</a>
  </span>
  <template class="js-youtube-template">
    <div class="js-youtube-expanded">
      <div>
        <span class="text-red-700">
          @svg (times)
        </span>
        <a class="pseudo js-youtube-close">@lang('Закрыть видео :title', ['title' => $title])</a>
      </div>
      <div>
        <a
          class="link text-sm"
          href="https://www.youtube.com/watch?v={{ $v }}{{ $startQuery }}"
          target="_blank"
          rel="noopener noreferrer"
        >https://www.youtube.com/watch?v={{ $v }}{{ $startQuery }}</a>
      </div>
      <div class="mt-2 mb-6 -mx-4 sm:mx-0 relative" style="padding-bottom: 56.25%">
        <iframe
          class="absolute inset-0 w-full h-full"
          src="https://www.youtube.com/embed/{{ $v }}?autoplay=1{{ $startQuery }}"
          frameborder="0"
          allowfullscreen
        ></iframe>
      </div>
    </div>
  </template>
</div>
