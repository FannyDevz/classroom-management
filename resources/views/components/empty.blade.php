@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <div class="mb-3 grid size-14 place-items-center rounded-full bg-[#f5f5f5] text-[#bfbfbf]"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-7"/></div>
    <div class="font-medium">{{ $title }}</div>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>
