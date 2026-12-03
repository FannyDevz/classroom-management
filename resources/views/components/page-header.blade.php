@props(['title', 'crumbs' => [], 'hideTitle' => false])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3 sm:mb-6 sm:gap-4">
    <div class="min-w-0">
        <nav class="{{ $hideTitle ? '' : 'mb-1.5' }} flex flex-wrap items-center gap-1.5 text-xs text-muted sm:text-[13px]">
            <a href="{{ route('dashboard') }}" class="hover:text-primary-500">{{ __('Beranda') }}</a>
            @foreach ($crumbs as $label => $url)
                <x-heroicon-m-chevron-right class="size-3.5"/>
                @if ($url)<a href="{{ $url }}" class="hover:text-primary-500">{{ $label }}</a>@else<span class="text-ink">{{ $label }}</span>@endif
            @endforeach
        </nav>
        <h1 class="{{ $hideTitle ? 'sr-only' : 'truncate text-lg font-semibold sm:text-xl' }}">{{ $title }}</h1>
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
