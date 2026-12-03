@extends('layouts.app', ['title' => __('Semua ujian')])
@section('content')
<x-page-header :title="__('Semua ujian')" :crumbs="[__('Super admin') => route('admin.dashboard'), __('Ujian') => null]"/>

<form method="get" class="card mb-5 flex flex-wrap items-end gap-3" @tour('Cari ujian', 'Cari berdasarkan judul ujian atau nama kelas.', 10)>
    <div class="min-w-48 flex-1">
        <label class="label" for="q">{{ __('Cari') }}</label>
        <div class="relative"><x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted"/><input id="q" name="q" value="{{ request('q') }}" class="input pl-9" placeholder="{{ __('Judul ujian atau kelas') }}"></div>
    </div>
    <button class="btn-primary">{{ __('Cari') }}</button>
    @if (request('q'))<a href="{{ route('admin.exams.index') }}" class="btn">{{ __('Reset') }}</a>@endif
</form>

<div class="card-flush" @tour('Daftar ujian', 'Semua ujian di sistem dengan status, peserta, pelanggaran, foto, dan aturan pengawasan. Bersihkan foto atau hapus ujian dari menu titik tiga.', 20)>
    <div class="card-head"><h2 class="card-title">{{ __(':n ujian', ['n' => $exams->total()]) }}</h2></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Ujian') }}</th><th>{{ __('Status') }}</th><th class="hidden md:table-cell text-center">{{ __('Peserta') }}</th><th class="hidden md:table-cell text-center">{{ __('Melanggar') }}</th><th class="hidden sm:table-cell text-center">{{ __('Foto') }}</th><th class="hidden xl:table-cell">{{ __('Pengawasan') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($exams as $e)
                    <tr>
                        <td><div class="font-medium">{{ $e->title }}</div><div class="text-xs text-muted">{{ $e->classroom->name }} · {{ $e->classroom->teacher->name }} · {{ __(':n soal', ['n' => $e->questions_count]) }}</div></td>
                        <td><span class="chip {{ ['open' => 'chip-success', 'draft' => 'chip-default', 'upcoming' => 'chip-primary', 'closed' => 'chip-default'][$e->statusKey()] }}">{{ $e->statusLabel() }}</span></td>
                        <td class="hidden text-center tabular-nums md:table-cell">{{ $e->attempts_count }}</td>
                        <td class="hidden text-center md:table-cell">@if ($e->violators_count)<span class="chip chip-warning">{{ $e->violators_count }}</span>@else<span class="text-muted">0</span>@endif</td>
                        <td class="hidden text-center tabular-nums sm:table-cell">{{ $photos[$e->id] ?? 0 }}</td>
                        <td class="hidden text-xs text-muted xl:table-cell">
                            {{ __('Maks :n pelanggaran', ['n' => $e->max_warnings]) }} · {{ __(\App\Models\Exam::FACE_MODES[$e->face_check] ?? $e->face_check) }}<br>
                            {{ $e->photo_retention_days ? __('Hapus foto :n hari', ['n' => $e->photo_retention_days]) : __('Foto disimpan selamanya') }}
                        </td>
                        <td class="text-right">
                            <div class="relative inline-block text-left">
                                <button type="button" data-dropdown="menu-e{{ $e->id }}" class="icon-btn" aria-label="{{ __('Aksi') }}"><x-heroicon-o-ellipsis-vertical class="size-5"/></button>
                                <div id="menu-e{{ $e->id }}" data-dropdown-menu class="dropdown hidden min-w-56">
                                    <form method="post" action="{{ route('admin.exams.photos', $e) }}" data-confirm="{{ __('Hapus foto berkala ujian ini? Foto pelanggaran tetap disimpan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="berkala"><button class="dropdown-item w-full"><x-heroicon-o-clock class="size-4"/> {{ __('Hapus foto berkala') }}</button></form>
                                    <form method="post" action="{{ route('admin.exams.photos', $e) }}" data-confirm="{{ __('Hapus SEMUA foto di ujian ini, termasuk bukti pelanggaran? Tindakan ini tidak bisa dibatalkan.') }}">@csrf @method('delete')<input type="hidden" name="scope" value="semua"><button class="dropdown-item w-full"><x-heroicon-o-photo class="size-4"/> {{ __('Hapus semua foto') }}</button></form>
                                    <form method="post" action="{{ route('admin.exams.destroy', $e) }}" data-confirm="{{ __('Hapus ujian :title beserta semua hasil & foto?', ['title' => $e->title]) }}">@csrf @method('delete')<button class="dropdown-item w-full text-error hover:text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus ujian') }}</button></form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="shield-check" :title="__('Belum ada ujian')"/></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($exams->hasPages())<div class="border-t border-line px-5 py-3">{{ $exams->links('admin._pagination') }}</div>@endif
</div>
@endsection
