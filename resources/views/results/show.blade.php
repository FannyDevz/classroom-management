@extends('layouts.app', ['title' => $attempt->student->name.' · '.$exam->title, 'classroom' => $exam->classroom])
@section('content')
@php($answers = $attempt->answers ?? [])
@php($photos = $attempt->events->whereNotNull('image_path'))
@php($fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','))
<x-page-header :title="$attempt->student->name" :crumbs="[$exam->classroom->name => route('classrooms.show', [$exam->classroom, 'tab' => 'ujian']), $exam->title => route('results.index', $exam), __('Detail') => null]">
    <x-slot:actions>
        <form method="post" action="{{ route('results.reset', $attempt) }}" data-confirm="{{ __('Hapus percobaan ini? Jawaban, log & foto dihapus dan siswa bisa mengerjakan ulang.') }}">
            @csrf @method('delete')<button class="btn" @tour('Izinkan ulang', 'Menghapus percobaan ini (jawaban, log, dan foto) sehingga siswa bisa mengerjakan ujian lagi.', 90)><x-heroicon-o-arrow-path class="size-4"/> {{ __('Izinkan ulang') }}</button>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" @tour('Ringkasan siswa', 'Nilai akhir, jumlah pelanggaran, foto terekam, dan lama pengerjaan.', 10)>
    <x-stat :label="__('Nilai akhir')" :value="$attempt->final_score !== null ? $fmt($attempt->final_score).' / '.$exam->totalPoints() : '—'" icon="trophy" :hint="__('PG otomatis: :n', ['n' => $fmt($attempt->auto_score)])"/>
    <x-stat :label="__('Pelanggaran')" :value="$attempt->violations.' / '.$exam->max_warnings" icon="exclamation-triangle" :hint="$attempt->events->where('is_violation', false)->whereIn('type', ['keluar_fullscreen','pindah_tab','inspect','kamera_mati','muat_ulang'])->count().' '.__('kejadian beruntun tidak dihitung')"/>
    <x-stat :label="__('Foto terekam')" :value="$photos->count()" icon="camera" :hint="__(':n saat pelanggaran', ['n' => $photos->where('is_violation', true)->count()])"/>
    <x-stat :label="__('Durasi mengerjakan')" :value="$attempt->submitted_at ? $attempt->started_at->diff($attempt->submitted_at)->format('%H:%I:%S') : __('berjalan')" icon="clock" :hint="$attempt->submitted_at ? $attempt->reasonLabel() : __('Mulai :time', ['time' => $attempt->started_at->format('H:i')])"/>
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_420px]">
    <section class="card-flush" @tour('Jawaban', 'Jawaban siswa per soal: hijau = kunci, merah = jawaban salah. Untuk esai, isi nilainya lalu klik Simpan nilai esai.', 20)>
        <div class="card-head"><h2 class="card-title">{{ __('Jawaban') }}</h2></div>
        <form method="post" action="{{ route('results.grade', $attempt) }}">
            @csrf @method('put')
            @foreach ($exam->questions as $i => $q)
                @php($given = $answers[$q->id] ?? null)
                <div class="border-b border-line px-5 py-4">
                    <div class="flex gap-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-semibold text-primary-500">{{ $i + 1 }}</span>
                        <p class="flex-1 whitespace-pre-line">{{ $q->text }}</p>
                        <span class="text-xs text-muted">{{ __(':n poin', ['n' => $q->points]) }}</span>
                    </div>
                    @if ($q->type === 'pg')
                        <div class="mt-3 space-y-1 pl-10 text-sm">
                            @foreach ($q->options as $oi => $opt)
                                @php($isGiven = $given !== null && $given !== '' && (int) $given === $oi)
                                @php($isKey = $oi === $q->correct_option)
                                <div class="flex items-center gap-2 rounded px-2 py-1 {{ $isKey ? 'bg-success-bg text-[#389e0d]' : ($isGiven ? 'bg-error-bg text-[#cf1322]' : 'text-[#595959]') }}">
                                    <span class="font-semibold">{{ chr(65 + $oi) }}.</span> <span class="flex-1">{{ $opt }}</span>
                                    @if ($isGiven)<span class="chip {{ $isKey ? 'chip-success' : 'chip-error' }}">{{ __('Jawaban siswa') }}</span>@endif
                                    @if ($isKey)<x-heroicon-m-check-circle class="size-4"/>@endif
                                </div>
                            @endforeach
                            @if ($given === null || $given === '')<p class="px-2 text-muted italic">{{ __('Tidak dijawab') }}</p>@endif
                        </div>
                    @else
                        <div class="mt-3 ml-10 rounded-lg bg-[#fafafa] p-3 text-sm whitespace-pre-line">{{ $given ?: __('(kosong)') }}</div>
                        @if ($attempt->submitted_at)
                            <div class="mt-3 flex items-center justify-end gap-2 text-sm">{{ __('Nilai') }}
                                <input name="essay[{{ $q->id }}]" type="number" step="0.5" min="0" max="{{ $q->points }}" value="{{ $attempt->essay_scores[$q->id] ?? '' }}" class="input w-24"> / {{ $q->points }}
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
            @if ($attempt->submitted_at && $exam->questions->where('type', 'essay')->isNotEmpty())
                <div class="flex justify-end px-5 py-3"><button class="btn-primary">{{ __('Simpan nilai esai') }}</button></div>
            @endif
        </form>
    </section>

    <aside class="space-y-6">
        <section class="card-flush" @tour('Foto pengawasan', 'Foto dari kamera siswa. Bingkai merah = diambil saat pelanggaran. Centang foto lalu klik Hapus terpilih, atau gunakan menu Bersihkan untuk menghapus sekaligus.', 30)>
            <div class="card-head">
                <h2 class="card-title">{{ __('Foto pengawasan') }} <span class="chip chip-default ml-1">{{ $photos->count() }}</span></h2>
                @if ($photos->isNotEmpty())
                    <div class="relative">
                        <button type="button" data-dropdown="menu-clear" class="btn btn-sm"><x-heroicon-o-trash class="size-4"/> {{ __('Bersihkan') }} <x-heroicon-m-chevron-down class="size-3.5"/></button>
                        <div id="menu-clear" data-dropdown-menu class="dropdown hidden min-w-60">
                            <button form="photos-clear-berkala" class="dropdown-item w-full"><x-heroicon-o-clock class="size-4"/> {{ __('Hapus foto berkala') }}</button>
                            <button form="photos-clear-all" class="dropdown-item w-full text-error hover:text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus semua foto') }}</button>
                        </div>
                    </div>
                @endif
            </div>
            <form id="photos-clear-berkala" method="post" action="{{ route('results.photos.attempt', $attempt) }}" data-confirm="{{ __('Hapus semua foto berkala siswa ini? Foto pelanggaran tetap disimpan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="berkala"></form>
            <form id="photos-clear-all" method="post" action="{{ route('results.photos.attempt', $attempt) }}" data-confirm="{{ __('Hapus SEMUA foto siswa ini, termasuk bukti pelanggaran? Tindakan ini tidak bisa dibatalkan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="semua"></form>
            <div class="p-4">
                @if ($photos->isEmpty())
                    <p class="py-6 text-center text-sm text-muted">{{ __('Belum ada foto.') }}</p>
                @else
                    <form method="post" action="{{ route('results.photos.attempt', $attempt) }}" data-confirm="{{ __('Hapus foto terpilih?') }}" data-bulk>
                        @csrf @method('delete')
                        <input type="hidden" name="scope" value="terpilih">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" class="checkbox" data-bulk-all> {{ __('Pilih semua') }}</label>
                            <button class="btn btn-sm text-error" data-bulk-submit disabled><x-heroicon-o-trash class="size-4"/> {{ __('Hapus terpilih') }} <span data-bulk-count></span></button>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($photos as $ev)
                                <div class="group relative overflow-hidden rounded-md ring-2 has-checked:ring-primary-500 {{ $ev->is_violation ? 'ring-error' : ($ev->type === 'berkala' ? 'ring-transparent' : 'ring-warning') }}">
                                    <a href="{{ route('files.snapshot', $ev) }}" target="_blank" class="block">
                                        <img src="{{ route('files.snapshot', $ev) }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition group-hover:scale-105 group-has-checked:opacity-70">
                                        <span class="absolute inset-x-0 bottom-0 truncate bg-black/60 px-1 text-[10px] text-white">{{ $ev->created_at->format('H:i:s') }} · {{ $ev->label() }}</span>
                                    </a>
                                    <input type="checkbox" name="ids[]" value="{{ $ev->id }}" class="checkbox absolute top-1 left-1 size-4 bg-white shadow" aria-label="{{ __('Pilih foto') }}" data-bulk-item>
                                </div>
                            @endforeach
                        </div>
                    </form>
                    <div class="mt-3 flex flex-wrap gap-3 text-xs text-muted">
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-error"></span> {{ __('Pelanggaran') }}</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-warning"></span> {{ __('Kejadian lain') }}</span>
                        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm border border-line"></span> {{ __('Berkala') }}</span>
                    </div>
                @endif
                @if ($exam->photo_retention_days)
                    <p class="mt-3 flex items-start gap-1.5 text-xs text-muted"><x-heroicon-o-clock class="mt-px size-3.5 shrink-0"/> {{ __(':scope dihapus otomatis :n hari setelah dikumpulkan.', ['scope' => $exam->photo_retention_scope === 'semua' ? __('Semua foto') : __('Foto berkala'), 'n' => $exam->photo_retention_days]) }}</p>
                @endif
            </div>
        </section>
        <section class="card-flush" @tour('Log aktivitas', 'Urutan kejadian selama ujian: mulai, pelanggaran, foto, hingga selesai. Kejadian beruntun dalam 3 detik tidak dihitung dua kali.', 40)>
            <div class="card-head"><h2 class="card-title">{{ __('Log aktivitas') }}</h2></div>
            <ol class="max-h-[32rem] overflow-y-auto px-5 py-3">
                @foreach ($attempt->events->sortBy('id') as $ev)
                    @continue($ev->type === 'berkala' && ! $ev->detail)
                    @php($beruntun = ! $ev->is_violation && in_array($ev->type, ['keluar_fullscreen','pindah_tab','inspect','kamera_mati','muat_ulang']))
                    <li class="relative flex gap-3 pb-4 pl-5 before:absolute before:top-2 before:bottom-0 before:left-[5px] before:w-px before:bg-line last:before:hidden">
                        <span class="absolute top-1.5 left-0 size-[11px] rounded-full border-2 {{ $ev->is_violation ? 'border-error bg-error-bg' : ($ev->type === 'selesai' || $ev->type === 'mulai' ? 'border-primary-500 bg-primary-50' : 'border-[#d9d9d9] bg-white') }}"></span>
                        <div class="min-w-0 flex-1 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium {{ $ev->is_violation ? 'text-[#cf1322]' : '' }}">{{ $ev->label() }}</span>
                                @if ($ev->is_violation)<span class="chip chip-error">{{ __('Pelanggaran') }}</span>@elseif($beruntun)<span class="chip chip-default">{{ __('Beruntun, tidak dihitung') }}</span>@endif
                            </div>
                            @if ($ev->detail)<div class="text-xs text-muted">{{ $ev->detailLabel() }}</div>@endif
                        </div>
                        <span class="font-mono text-xs text-muted">{{ $ev->created_at->format('H:i:s') }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>
@endsection
