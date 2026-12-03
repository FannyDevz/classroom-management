{{-- Ilustrasi tiap langkah alur ujian (dipakai di mockup desktop & di HP) --}}
<div class="relative h-full min-h-[240px] overflow-hidden rounded-[20px] bg-[#0b1226] text-white">
    @switch($n)
        @case(0)
            <div class="grid h-full gap-4 p-5 sm:grid-cols-[1.2fr_1fr]">
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#1b2540] to-[#0d1530]">
                    <svg viewBox="0 0 120 90" class="absolute inset-0 h-full w-full text-white/15" aria-hidden="true"><circle cx="60" cy="38" r="17" fill="currentColor"/><path d="M24 90c4-20 18-30 36-30s32 10 36 30" fill="currentColor"/></svg>
                    <div class="scanline absolute inset-x-0 h-10"></div>
                    <span class="absolute top-3 left-3 flex items-center gap-1.5 rounded-full bg-black/40 px-2 py-1 text-[10px] text-red-300"><span class="rec-dot size-1.5 rounded-full bg-red-500"></span>REC</span>
                </div>
                <div class="flex flex-col justify-center gap-3 text-xs">
                    <div class="rounded-xl border border-red-400/30 bg-red-500/10 p-3 text-red-200">{{ __('Aktivitas ujian ini direkam') }}</div>
                    <div class="flex items-center gap-2 text-white/70"><span class="grid size-4 place-items-center rounded bg-primary-500"><x-heroicon-m-check class="size-3"/></span>{{ __('Saya mengerti & setuju') }}</div>
                    <div class="rounded-xl bg-primary-500 py-2 text-center font-semibold">{{ __('Mulai ujian') }}</div>
                </div>
            </div>
            @break
        @case(1)
            <div class="flex h-full flex-col p-5">
                <div class="flex items-center justify-between text-[11px] text-white/40"><span>{{ __('Layar penuh') }}</span><span class="rounded bg-primary-500/20 px-2 py-0.5 font-mono text-primary-300">18:24</span></div>
                <div class="mt-4 space-y-2">
                    @foreach (['A', 'B', 'C'] as $i => $l)<div class="h-8 rounded-lg border border-white/10 {{ $i === 1 ? 'border-primary-400/60 bg-primary-500/15' : '' }}"></div>@endforeach
                </div>
                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                    @foreach ([__('Klik kanan diblokir'), 'F12 / Ctrl+Shift+I', __('Salin-tempel diblokir')] as $i => $t)
                        <span class="blocked-chip flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] text-white/70" style="--i:{{ $i }}"><x-heroicon-m-no-symbol class="size-3.5 text-red-400"/>{{ $t }}</span>
                    @endforeach
                </div>
            </div>
            @break
        @case(2)
            <div class="absolute inset-0 p-5 opacity-40 blur-[2px]">
                @foreach (range(1, 4) as $i)<div class="mb-2 h-8 rounded-lg border border-white/10"></div>@endforeach
            </div>
            <div class="absolute inset-0 grid place-items-center bg-black/40 p-5">
                <div class="warn-pop w-full max-w-[260px] rounded-2xl bg-white p-5 text-center text-ink shadow-2xl">
                    <div class="mx-auto grid size-11 place-items-center rounded-full bg-red-50 text-red-500"><x-heroicon-s-exclamation-triangle class="size-6"/></div>
                    <div class="mt-2 font-bold text-red-600">{{ __('Peringatan 2 dari 3') }}</div>
                    <div class="mt-1 text-xs text-muted">{{ __('Kamu berpindah tab. Kejadian ini difoto.') }}</div>
                    <div class="mt-3 rounded-lg bg-primary-500 py-1.5 text-xs font-semibold text-white">{{ __('Kembali ke fullscreen') }}</div>
                </div>
            </div>
            <span class="flash pointer-events-none absolute inset-0 bg-white"></span>
            @break
        @case(3)
            <div class="grid h-full gap-4 p-5 sm:grid-cols-[1fr_1.1fr]">
                <div class="flex flex-col justify-center rounded-2xl bg-white/5 p-4">
                    <div class="text-[11px] text-white/50">{{ __('Nilai akhir') }}</div>
                    <div class="font-display text-4xl font-extrabold">78<span class="text-base font-medium text-white/40">/100</span></div>
                    <span class="mt-3 w-fit rounded-full bg-red-500/15 px-2.5 py-1 text-[10px] font-semibold text-red-300">{{ __('Otomatis: batas pelanggaran') }}</span>
                </div>
                <div class="grid grid-cols-3 content-center gap-2">
                    @for ($i = 0; $i < 6; $i++)
                        <div class="aspect-[4/3] rounded-lg bg-gradient-to-br {{ in_array($i, [2, 4, 5]) ? 'from-red-500/40 to-red-500/10 ring-1 ring-red-400' : 'from-white/15 to-white/5' }}"></div>
                    @endfor
                </div>
            </div>
            @break
    @endswitch
</div>
