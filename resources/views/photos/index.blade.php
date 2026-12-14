@extends('photos.base')

@section('content')
<div class="grid md:grid-cols-2 lg:grid-cols-3 -mx-4 sm:mx-0">
  @foreach ($photos as $photo)
    <div>
      <a class="block relative aspect-4/3 w-full overflow-hidden" href="@lng/photos/{{ $photo->id }}">
        <img
          class="absolute inset-0 object-contain size-full"
          src="{{ $photo->thumbnailUrl() }}"
          srcset="{{ $photo->thumbnailUrl() }} 500w, {{ $photo->mobileUrl() }} 1000w"
          alt=""
          loading="lazy"
        >
      </a>
    </div>
  @endforeach
</div>

@include('tpl.paginator', ['paginator' => $photos])
@endsection
