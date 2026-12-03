@extends('layouts.app', ['title' => __('Hasil').' · '.$exam->title, 'classroom' => $exam->classroom])
@section('content')
@php($students = $exam->classroom->students->sortBy('name'))
@php($done = $attempts->whereNotNull('submitted_at'))
@php($scored = $done->whereNotNull('final_score'))
@php($fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','))
<x-page-header :title="__('Hasil: :title', ['title' => $exam->title])" :crumbs="[$exam->classroom->name => route('classrooms.show', [$exam->classroom, 'tab' => 'ujian']), __('Hasil ujian') => null]">
    <x-slot:actions><a href="{{ route('exams.edit', $exam) }}" @tour('Kelola ujian', 'Kembali ke pengaturan dan soal ujian ini.', 90) class="btn"><x-heroicon-o-pencil-square class="size-4"/> {{ __('Kelola ujian') }}</a></x-slot:actions>
</x-page-header>

<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" @tour('Ringkasan hasil', 'Jumlah siswa selesai, rata-rata nilai, esai yang perlu dinilai, dan jumlah yang dikumpulkan otomatis karena pelanggaran.', 10)>
    <x-stat :label="__('Selesai')" :value="$done->count().'/'.$students->count()" icon="check-circle" :hint="__(':n sedang mengerjakan', ['n' => $attempts->whereNull('submitted_at')->count()])"/>
    <x-stat :label="__('Rata-rata nilai')" :value="$scored->count() ? $fmt($scored->avg('final_score')) : '—'" icon="chart-bar" :hint="__('dari :n poin', ['n' => $exam->totalPoints()])"/>
    <x-stat :label="__('Perlu nilai esai')" :value="$done->whereNull('final_score')->count()" icon="pencil-square"/>
    <x-stat :label="__('Auto submit (pelanggaran)')" :value="$done->where('submit_reason', 'pelanggaran')->count()" icon="exclamation-triangle" :hint="__(':n siswa punya pelanggaran', ['n' => $attempts->where('violations', '>', 0)->count()])"/>
</div>

@php($fmtBytes = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : number_format($b / 1024, 0, ',', '.').' KB')
<div class="card mb-6 flex flex-wrap items-center gap-4" @tour('Penyimpanan foto', 'Jumlah dan ukuran foto pengawasan ujian ini. Bersihkan foto berkala atau semua foto sekaligus, atau atur jadwal hapus otomatis di pengaturan ujian.', 15)>
    <div class="icon-tile bg-primary-50 text-primary-500"><x-heroicon-o-photo class="size-5"/></div>
    <div class="min-w-0 flex-1">
        <div class="font-medium">{{ __(':n foto pengawasan', ['n' => $photoCount]) }} <span class="font-normal text-muted">· {{ $fmtBytes($photoBytes) }}</span></div>
        <div class="text-xs text-muted">
            @if ($exam->photo_retention_days)
                {{ __(':scope dihapus otomatis :n hari setelah dikumpulkan.', ['scope' => $exam->photo_retention_scope === 'semua' ? __('Semua foto') : __('Foto berkala'), 'n' => $exam->photo_retention_days]) }}
            @else
                {{ __('Belum ada jadwal hapus otomatis.') }}
            @endif
            <a href="{{ route('exams.edit', $exam) }}#photo_retention_days" class="link">{{ __('Atur jadwal') }}</a>
        </div>
    </div>
    @if ($photoCount)
        <div class="flex flex-wrap gap-2">
            <form method="post" action="{{ route('results.photos.exam', $exam) }}" data-confirm="{{ __('Hapus semua foto berkala di ujian ini? Foto pelanggaran tetap disimpan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="berkala"><button class="btn btn-sm"><x-heroicon-o-clock class="size-4"/> {{ __('Hapus foto berkala') }}</button></form>
            <form method="post" action="{{ route('results.photos.exam', $exam) }}" data-confirm="{{ __('Hapus SEMUA foto di ujian ini, termasuk bukti pelanggaran? Tindakan ini tidak bisa dibatalkan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="semua"><button class="btn btn-sm text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus semua foto') }}</button></form>
        </div>
    @endif
</div>

<div class="card-flush" @tour('Daftar siswa', 'Status, nilai, jumlah pelanggaran, dan jumlah foto tiap siswa. Klik Detail untuk melihat jawaban, foto, dan log aktivitas.', 20)>
    <div class="card-head">
        <h2 class="card-title">{{ __('Daftar siswa') }}</h2>
        <form id="bulk-photos" method="post" action="{{ route('results.photos.exam', $exam) }}" data-bulk data-confirm="{{ __('Hapus foto siswa terpilih?') }}" class="flex flex-wrap items-center gap-2">
            @csrf @method('delete')
            <input type="hidden" name="bulk" value="1">
            <select name="scope" class="input h-8 w-auto py-0 text-sm"><option value="berkala">{{ __('Foto berkala') }}</option><option value="semua">{{ __('Semua foto') }}</option></select>
            <button class="btn btn-sm text-error" data-bulk-submit disabled><x-heroicon-o-trash class="size-4"/> {{ __('Hapus foto terpilih') }} <span data-bulk-count></span></button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th class="w-10"><input type="checkbox" class="checkbox" data-bulk-all data-for="bulk-photos" aria-label="{{ __('Pilih semua') }}"></th><th>{{ __('Siswa') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Nilai') }}</th><th class="text-center">{{ __('Pelanggaran') }}</th><th class="hidden text-center sm:table-cell">{{ __('Foto') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($students as $s)
                    @php($a = $attempts->get($s->id))
                    <tr>
                        <td>@if ($a?->photos_count)<input type="checkbox" name="attempts[]" value="{{ $a->id }}" form="bulk-photos" class="checkbox" data-bulk-item aria-label="{{ __('Pilih :name', ['name' => $s->name]) }}">@endif</td>
                        <td><div class="flex items-center gap-3"><x-avatar :user="$s" size="size-8" text="text-xs"/><span class="font-medium">{{ $s->name }}</span></div></td>
                        <td>
                            @if (! $a)<span class="chip chip-default">{{ __('Belum mengerjakan') }}</span>
                            @elseif (! $a->submitted_at)<span class="chip chip-primary">{{ __('Sedang mengerjakan') }}</span>
                            @elseif ($a->submit_reason === 'pelanggaran')<span class="chip chip-error">{{ $a->reasonLabel() }}</span>
                            @elseif ($a->submit_reason === 'waktu_habis')<span class="chip chip-warning">{{ __('Waktu habis') }}</span>
                            @else<span class="chip chip-success">{{ __('Selesai') }}</span>@endif
                        </td>
                        <td class="text-right tabular-nums">
                            @if ($a?->final_score !== null)<b>{{ $fmt($a->final_score) }}</b><span class="text-muted">/{{ $exam->totalPoints() }}</span>
                            @elseif ($a?->submitted_at)<span class="chip chip-warning">{{ __('Nilai esai') }}</span>
                            @else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-center">
                            @if ($a)<span class="chip {{ $a->violations === 0 ? 'chip-success' : ($a->violations >= $exam->max_warnings ? 'chip-error' : 'chip-warning') }}">{{ $a->violations }}/{{ $exam->max_warnings }}</span>@else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="hidden text-center tabular-nums text-muted sm:table-cell">{{ $a?->photos_count ?? '—' }}</td>
                        <td class="text-right">@if ($a)<a href="{{ route('results.show', $a) }}" class="btn btn-sm">{{ __('Detail') }}</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="users" :title="__('Belum ada siswa di kelas')"/></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
