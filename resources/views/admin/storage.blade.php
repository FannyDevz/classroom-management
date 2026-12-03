@extends('layouts.app', ['title' => __('Penyimpanan')])
@section('content')
@php($h = fn ($b) => \App\Support\StorageStats::human((int) $b))
<x-page-header :title="__('Penyimpanan')" :crumbs="[__('Super admin') => route('admin.dashboard'), __('Penyimpanan') => null]"/>

<div class="mb-6 grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4" @tour('Pemakaian ruang', 'Ukuran berkas per jenis: foto pengawasan, lampiran materi & tugas, lampiran pengumpulan, dan foto profil.', 10)>
    @foreach (\App\Support\StorageStats::DIRS as $dir => $label)
        <div class="card">
            <div class="text-sm text-muted">{{ __($label) }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $h($totals[$dir]['bytes']) }}</div>
            <div class="text-xs text-muted">{{ __(':n berkas', ['n' => $totals[$dir]['files']]) }}</div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#f0f0f0]"><div class="h-full rounded-full bg-primary-500" style="width: {{ $totals['total'] ? round($totals[$dir]['bytes'] / $totals['total'] * 100) : 0 }}%"></div></div>
        </div>
    @endforeach
</div>
<p class="mb-6 text-sm text-muted">{{ __('Total terpakai: :used', ['used' => $h($totals['total'])]) }}@if ($free) · {{ __('Sisa ruang disk: :free', ['free' => $h($free)]) }}@endif</p>

<div class="grid gap-6 lg:grid-cols-2">
    <form method="post" action="{{ route('admin.storage.cleanup') }}" class="card-flush" data-confirm="{{ __('Hapus foto pengawasan sesuai pilihan di seluruh sistem? Tindakan ini tidak bisa dibatalkan.') }}" @tour('Bersihkan massal', 'Hapus foto pengawasan di SEMUA ujian yang lebih lama dari jumlah hari tertentu. Log aktivitas tetap disimpan.', 20)>
        @csrf
        <div class="card-head"><h2 class="card-title">{{ __('Bersihkan foto pengawasan') }}</h2><span class="chip chip-default">{{ __(':n foto', ['n' => $photoCount]) }}</span></div>
        <div class="space-y-4 p-5">
            <p class="text-sm text-muted">{{ __(':n di antaranya foto berkala.', ['n' => $periodic]) }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="days">{{ __('Lebih lama dari') }}</label>
                    <select id="days" name="days" class="input">
                        @foreach ([0 => __('Semua umur'), 7 => __(':n hari', ['n' => 7]), 30 => __(':n hari', ['n' => 30]), 90 => __(':n hari', ['n' => 90]), 180 => __(':n hari', ['n' => 180]), 365 => __(':n hari', ['n' => 365])] as $v => $l)<option value="{{ $v }}" @selected($v === 30)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <span class="label">{{ __('Foto yang dihapus') }}</span>
                    <div class="space-y-1.5 pt-1 text-sm">
                        <label class="flex items-center gap-2"><input type="radio" name="scope" value="berkala" checked class="accent-primary-500"> {{ __('Hanya foto berkala') }}</label>
                        <label class="flex items-center gap-2"><input type="radio" name="scope" value="semua" class="accent-primary-500"> {{ __('Semua foto') }}</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex justify-end border-t border-line px-5 py-3"><button class="btn-primary bg-error hover:bg-[#ff7875]"><x-heroicon-o-trash class="size-4"/> {{ __('Bersihkan sekarang') }}</button></div>
    </form>

    <div class="card-flush" @tour('Jadwal otomatis', 'Setiap ujian bisa punya jadwal hapus foto otomatis. Sistem menjalankannya setiap hari pukul 02.00; kamu juga bisa menjalankannya sekarang.', 30)>
        <div class="card-head"><h2 class="card-title">{{ __('Jadwal hapus otomatis') }}</h2></div>
        <div class="space-y-3 p-5 text-sm">
            <p class="text-muted">{{ __('Jadwal diatur per ujian oleh guru (bawaannya dari Pengaturan sistem) dan dijalankan otomatis setiap hari pukul 02.00.') }}</p>
            <p class="text-muted">{{ __(':n ujian memiliki jadwal hapus otomatis.', ['n' => \App\Models\Exam::whereNotNull('photo_retention_days')->count()]) }}</p>
            <form method="post" action="{{ route('admin.storage.run') }}">@csrf<button class="btn"><x-heroicon-o-play class="size-4"/> {{ __('Jalankan jadwal sekarang') }}</button></form>
            <p class="text-xs text-muted">{{ __('Di server produksi pastikan cron berjalan:') }} <code class="rounded bg-[#f5f5f5] px-1">* * * * * php artisan schedule:run</code></p>
        </div>
    </div>
</div>
@endsection
