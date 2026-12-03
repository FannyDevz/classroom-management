@php($banners = ['from-[#1677ff] to-[#0958d9]', 'from-[#13c2c2] to-[#08979c]', 'from-[#722ed1] to-[#531dab]', 'from-[#fa8c16] to-[#d46b08]', 'from-[#eb2f96] to-[#c41d7f]', 'from-[#52c41a] to-[#389e0d]'])
<a href="{{ route('classrooms.show', $c) }}" class="group card-flush flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-pop">
    <div class="relative h-24 bg-gradient-to-br {{ $banners[$c->id % count($banners)] }} px-5 py-4 text-white">
        <svg class="absolute right-0 bottom-0 h-full opacity-20" viewBox="0 0 120 100" aria-hidden="true"><circle cx="100" cy="90" r="60" fill="#fff"/><circle cx="40" cy="110" r="40" fill="#fff"/></svg>
        <div class="relative truncate text-lg font-semibold group-hover:underline">{{ $c->name }}</div>
        <div class="relative truncate text-sm text-white/85">{{ $c->subject ?: __('Tanpa mapel') }}</div>
    </div>
    <div class="flex flex-1 items-center justify-between gap-3 px-5 py-3 text-[13px] text-muted">
        @if (auth()->user()->isGuru())
            <span class="flex items-center gap-1.5"><x-heroicon-o-users class="size-4"/> {{ __(':n siswa', ['n' => $c->students_count]) }}</span>
            <span class="chip chip-primary font-mono">{{ $c->code }}</span>
        @else
            <span class="flex min-w-0 items-center gap-2"><x-avatar :user="$c->teacher" size="size-6" text="text-[10px]"/> <span class="truncate">{{ $c->teacher->name }}</span></span>
        @endif
    </div>
</a>
