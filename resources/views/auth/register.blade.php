@extends('layouts.auth', ['title' => __('Daftar')])
@section('top-link')<span class="hidden text-sm text-muted sm:inline">{{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" class="link">{{ __('Masuk') }}</a></span>@endsection
@section('content')
<div class="mb-6 flex items-baseline justify-between">
    <h1 class="text-2xl font-semibold">{{ __('Daftar') }}</h1>
    <a href="{{ route('login') }}" class="link text-sm">{{ __('Sudah punya akun?') }}</a>
</div>
<form method="post" action="{{ route('register') }}" class="space-y-4">
    @csrf
    @if ($teacherAllowed ?? true)
    <div @tour('Pilih peran', 'Siswa mengikuti kelas dan ujian; Guru membuat kelas, tugas, dan ujian.', 10)>
        <span class="label">{{ __('Daftar sebagai') }}</span>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['siswa' => [__('Siswa'), 'user', __('Ikuti kelas & ujian')], 'guru' => [__('Guru'), 'academic-cap', __('Buat kelas & ujian')]] as $v => [$l, $ic, $d])
                <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-[#d9d9d9] px-3 py-3 text-center transition hover:border-primary-400 has-checked:border-primary-500 has-checked:bg-primary-50 has-checked:text-primary-500">
                    <input type="radio" name="role" value="{{ $v }}" class="sr-only" @checked(old('role', request('role') === 'guru' ? 'guru' : 'siswa') === $v)>
                    <x-dynamic-component :component="'heroicon-o-'.$ic" class="size-6"/>
                    <span class="text-sm font-semibold">{{ $l }}</span>
                    <span class="text-xs text-muted">{{ $d }}</span>
                </label>
            @endforeach
        </div>
    @else
        <input type="hidden" name="role" value="siswa">
        <p class="alert alert-info text-sm"><x-heroicon-o-information-circle class="mt-0.5 size-5 shrink-0"/><span>{{ __('Pendaftaran terbuka untuk siswa. Akun guru dibuat oleh admin sekolah.') }}</span></p>
    @endif
    </div>
    <x-field :label="__('Nama lengkap')" name="name" required autocomplete="name" :placeholder="__('Nama sesuai absen')"/>
    <x-field :label="__('Alamat email')" name="email" type="email" required autocomplete="email" :placeholder="__('nama@sekolah.sch.id')" :help="__('Kami kirim tautan verifikasi ke email ini.')"/>
    <x-field :label="__('Kata sandi')" name="password" type="password" required minlength="8" autocomplete="new-password" :placeholder="__('Minimal 8 karakter')"/>
    <x-field :label="__('Ulangi kata sandi')" name="password_confirmation" type="password" required autocomplete="new-password"/>
    <p class="text-xs text-muted">{{ __('Dengan mendaftar, kamu setuju bahwa aktivitas ujian (termasuk foto kamera) direkam untuk keperluan pengawasan oleh guru.') }}</p>
    <button class="btn-primary btn-lg w-full" @tour('Buat akun', 'Setelah mendaftar, buka email dan klik tautan verifikasi untuk mengaktifkan akun.', 20)>{{ __('Buat akun') }}</button>
</form>
@endsection
