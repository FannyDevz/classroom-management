@props(['label', 'value', 'icon', 'hint' => null])
<div class="card flex items-start justify-between gap-2 sm:gap-3">
    <div class="min-w-0">
        <div class="truncate text-xs text-muted sm:text-[13px]">{{ $label }}</div>
        <div class="mt-1 text-xl font-semibold tabular-nums sm:mt-1.5 sm:text-2xl">{{ $value }}</div>
        @if ($hint)<div class="mt-1 line-clamp-2 text-[11px] text-muted sm:mt-1.5 sm:text-xs">{{ $hint }}</div>@endif
    </div>
    <div class="icon-tile hidden bg-primary-50 text-primary-500 sm:grid"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5"/></div>
</div>
