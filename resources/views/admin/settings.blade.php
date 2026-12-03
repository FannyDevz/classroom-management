@extends('layouts.app', ['title' => __('Pengaturan sistem')])
@section('content')
<x-page-header :title="__('Pengaturan sistem')" :crumbs="[__('Super admin') => route('admin.dashboard'), __('Pengaturan') => null]"/>
@if ($errors->any())<div class="alert alert-error mb-5"><x-heroicon-s-x-circle class="mt-0.5 size-5 shrink-0 text-error"/><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6">
    @csrf @method('put')
    <section class="card-flush" @tour('Pendaftaran', 'Atur apakah orang bisa mendaftar sendiri, dan apakah boleh mendaftar sebagai guru. Jika ditutup, akun dibuat oleh admin di halaman Pengguna.', 10)>
        <div class="card-head"><h2 class="card-title">{{ __('Pendaftaran akun') }}</h2></div>
        <div class="space-y-4 p-5">
            <label class="flex items-start gap-3"><input type="checkbox" name="registration_open" value="1" class="checkbox mt-0.5" @checked($s['registration_open'] === '1')><span><span class="font-medium">{{ __('Buka pendaftaran akun baru') }}</span><span class="block text-sm text-muted">{{ __('Jika dimatikan, halaman Daftar ditutup dan akun hanya bisa dibuat oleh admin.') }}</span></span></label>
            <label class="flex items-start gap-3"><input type="checkbox" name="teacher_registration" value="1" class="checkbox mt-0.5" @checked($s['teacher_registration'] === '1')><span><span class="font-medium">{{ __('Izinkan daftar sebagai guru') }}</span><span class="block text-sm text-muted">{{ __('Jika dimatikan, pendaftar hanya bisa menjadi siswa; akun guru dibuat oleh admin.') }}</span></span></label>
        </div>
    </section>

    <section class="card-flush" @tour('Bawaan ujian baru', 'Nilai awal pengaturan pengawasan saat guru membuat ujian baru. Guru tetap bisa mengubahnya per ujian.', 20)>
        <div class="card-head"><h2 class="card-title">{{ __('Bawaan untuk ujian baru') }}</h2></div>
        <div class="grid gap-4 p-5 sm:grid-cols-2">
            <x-field :label="__('Batas pelanggaran → auto submit')" name="default_max_warnings" type="number" min="1" max="20" :value="$s['default_max_warnings']" required/>
            <x-field :label="__('Foto otomatis tiap (detik)')" name="default_snapshot_interval" type="number" min="10" :value="$s['default_snapshot_interval']" required/>
            <div>
                <label class="label" for="dfc">{{ __('Deteksi wajah') }}</label>
                <select id="dfc" name="default_face_check" class="input">@foreach (\App\Models\Exam::FACE_MODES as $v => $l)<option value="{{ $v }}" @selected($s['default_face_check'] === $v)>{{ __($l) }}</option>@endforeach</select>
            </div>
            <div>
                <label class="label" for="dpr">{{ __('Hapus foto otomatis') }}</label>
                <select id="dpr" name="default_photo_retention_days" class="input">
                    <option value="">{{ __('Tidak pernah (simpan selamanya)') }}</option>
                    @foreach (\App\Models\Exam::RETENTION_DAYS as $d)<option value="{{ $d }}" @selected((string) $s['default_photo_retention_days'] === (string) $d)>{{ __(':n hari setelah dikumpulkan', ['n' => $d]) }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <span class="label">{{ __('Foto yang dihapus') }}</span>
                <div class="flex flex-wrap gap-x-6 gap-y-1.5 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="default_photo_retention_scope" value="berkala" class="accent-primary-500" @checked($s['default_photo_retention_scope'] === 'berkala')> {{ __('Hanya foto berkala (bukti pelanggaran disimpan)') }}</label>
                    <label class="flex items-center gap-2"><input type="radio" name="default_photo_retention_scope" value="semua" class="accent-primary-500" @checked($s['default_photo_retention_scope'] === 'semua')> {{ __('Semua foto') }}</label>
                </div>
            </div>
        </div>
    </section>
    <div class="flex justify-end"><button class="btn-primary">{{ __('Simpan pengaturan') }}</button></div>
</form>
@endsection
