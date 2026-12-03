@props(['light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 32 32" class="size-8 shrink-0" aria-hidden="true">
        <rect width="32" height="32" rx="8" fill="#1677ff"/>
        <path d="M8 22.5V11.2c0-.7.5-1.2 1.2-1.2h5.3c3 0 5 1.7 5 4.3 0 2-1.2 3.4-3 4l3.6 4.2h-3.3l-3.2-3.8H11v3.8H8Zm3-6.3h3.3c1.5 0 2.3-.7 2.3-1.9s-.8-1.9-2.3-1.9H11v3.8Z" fill="#fff"/>
        <circle cx="23.5" cy="21" r="2.5" fill="#91caff"/>
    </svg>
    <span class="text-lg font-bold tracking-tight {{ $light ? 'text-white' : 'text-ink' }}">Ruang<span class="{{ $light ? 'text-primary-200' : 'text-primary-500' }}">Kelas</span></span>
</span>
