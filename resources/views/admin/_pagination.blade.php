{{-- Paginasi sederhana --}}
<nav class="flex flex-wrap items-center justify-between gap-3 text-sm">
    <span class="text-muted">{{ __('Menampilkan :from–:to dari :total', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
    <div class="flex items-center gap-1">
        @if ($paginator->onFirstPage())<span class="btn btn-sm opacity-40">‹</span>@else<a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm" rel="prev">‹</a>@endif
        @foreach ($elements as $el)
            @if (is_string($el))<span class="px-2 text-muted">…</span>@endif
            @if (is_array($el))
                @foreach ($el as $page => $url)
                    <a href="{{ $url }}" class="btn btn-sm {{ $page == $paginator->currentPage() ? 'btn-primary' : '' }}">{{ $page }}</a>
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm" rel="next">›</a>@else<span class="btn btn-sm opacity-40">›</span>@endif
    </div>
</nav>
