@if (!empty($breadcrumbs))
  <div class="bg-[#fafafa] dark:bg-slate-900 text-xs py-2 border-b border-grey-200 dark:border-slate-800 leading-snug">
    <nav aria-label="Breadcrumb" class="container flex flex-wrap items-center" {!! count($breadcrumbs) > 1 ? 'itemscope itemtype="https://schema.org/BreadcrumbList"' : '' !!}>
      <span class="hidden sm:flex">
        <a href="{{ $localeUri ?: '/' }}">
          @svg (home)
        </a>
        <span class="mx-px px-px text-gray-500">
          @svg (angle-right)
        </span>
      </span>
      @foreach ($breadcrumbs as $row)
        @if (!$loop->last && $row->href !== null)
          <span itemscope itemtype="https://schema.org/ListItem" itemprop="itemListElement">
            <a href="{{ $row->href }}" itemprop="item">
              <span itemprop="name">{{ $row->title }}</span>
              <meta itemprop="position" content="{{ $loop->iteration }}">
            </a>
          </span>
        @else
          <span>{{ $row->title }}</span>
        @endif
        @if (!$loop->last)
          <span class="mx-px px-px text-gray-500">
            @svg (angle-right)
          </span>
        @endif
      @endforeach
    </nav>
  </div>
@endif
