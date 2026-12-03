@extends('layouts.app', ['title' => __('Profil')])
@section('content')
<x-page-header :title="__('Profil saya')" :crumbs="[__('Profil') => null]"/>
<div class="grid gap-6 xl:grid-cols-[340px_1fr]">
    <aside class="space-y-6">
        <div class="card-flush overflow-hidden">
            <div class="h-24 bg-gradient-to-br from-primary-500 to-primary-700"></div>
            <div class="-mt-12 px-5 pb-5 text-center">
                <div class="relative mx-auto w-fit">
                    <x-avatar :user="$user" size="size-24" text="text-2xl" class="ring-4 ring-white"/>
                    <form method="post" action="{{ route('profile.avatar') }}" enctype="multipart/form-data">
                        @csrf
                        <label @tour('Foto profil', 'Klik ikon kamera untuk mengganti foto profil. Foto otomatis dipotong persegi dan dikonversi ke WebP.', 10) class="absolute right-0 bottom-0 grid size-8 cursor-pointer place-items-center rounded-full bg-primary-500 text-white ring-2 ring-white hover:bg-primary-400" title="{{ __('Ganti foto') }}">
                            <x-heroicon-s-camera class="size-4"/>
                            <input type="file" name="avatar" accept="image/*" class="sr-only" data-preview="avatar-preview" data-autosubmit>
                        </label>
                    </form>
                </div>
                <img id="avatar-preview" class="hidden" alt="">
                <h2 class="mt-3 text-lg font-semibold">{{ $user->name }}</h2>
                <div class="text-sm text-muted">{{ $user->email }}</div>
                <div class="mt-2 flex justify-center gap-2">
                    <span class="chip chip-primary">{{ __(ucfirst($user->role)) }}</span>
                    @if ($user->hasVerifiedEmail())<span class="chip chip-success"><x-heroicon-m-check-badge class="size-3.5"/> {{ __('Terverifikasi') }}</span>@endif
                </div>
                @if ($user->institution)<div class="mt-2 flex items-center justify-center gap-1.5 text-sm text-muted"><x-heroicon-o-building-library class="size-4"/> {{ $user->institution }}</div>@endif
                @if ($user->bio)<p class="mt-3 text-sm text-[#595959]">{{ $user->bio }}</p>@endif
                @if ($user->avatar_path)
                    <form method="post" action="{{ route('profile.avatar.remove') }}" class="mt-3">@csrf @method('delete')<button class="text-xs text-muted hover:text-error">{{ __('Hapus foto') }}</button></form>
                @endif
                <p class="mt-2 text-xs text-muted">{{ __('Foto otomatis dipotong persegi & dikonversi ke WebP.') }}</p>
            </div>
            <div class="grid grid-cols-3 divide-x divide-line border-t border-line">
                @foreach ($stats as $label => $val)
                    <div class="px-2 py-3 text-center"><div class="text-lg font-semibold">{{ $val }}</div><div class="text-xs text-muted">{{ $label }}</div></div>
                @endforeach
            </div>
        </div>
        <div class="card" @tour('Bahasa', 'Pilih bahasa tampilan aplikasi dan email: Bahasa Indonesia atau English.', 20)>
            <h2 class="mb-1 flex items-center gap-2 text-sm font-semibold"><x-heroicon-o-language class="size-4 text-primary-500"/> Bahasa / Language</h2>
            <p class="mb-3 text-xs text-muted">{{ __('Pilih bahasa tampilan aplikasi dan email.') }}</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $code => $langLabel)
                    <a href="{{ route('locale', $code) }}" class="flex items-center justify-center gap-2 rounded-md border px-3 py-2 text-sm transition {{ app()->getLocale() === $code ? 'border-primary-500 bg-primary-50 font-semibold text-primary-500' : 'border-line text-[#595959] hover:border-primary-400' }}">
                        <span class="text-xs font-bold uppercase">{{ $code }}</span> {{ $langLabel }}
                        @if (app()->getLocale() === $code)<x-heroicon-m-check class="size-4"/>@endif
                    </a>
                @endforeach
            </div>
        </div>
    </aside>

    <div class="space-y-6">
        <form method="post" action="{{ route('profile.update') }}" class="card-flush" @tour('Informasi pribadi', 'Ubah nama, email, nomor HP, instansi, dan bio. Mengganti email memerlukan verifikasi ulang.', 30)>
            @csrf @method('put')
            <div class="card-head"><h2 class="card-title">{{ __('Informasi pribadi') }}</h2></div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <x-field :label="__('Nama lengkap')" name="name" :value="$user->name" required/>
                <x-field :label="__('Email')" name="email" type="email" :value="$user->email" required :help="__('Mengganti email memerlukan verifikasi ulang.')"/>
                <x-field :label="__('Nomor HP')" name="phone" :value="$user->phone" placeholder="08…"/>
                <x-field :label="__('Sekolah / instansi')" name="institution" :value="$user->institution"/>
                <div class="sm:col-span-2"><x-field :label="__('Bio')" name="bio" type="textarea" :value="$user->bio" :placeholder="__('Ceritakan sedikit tentang dirimu')"/></div>
            </div>
            <div class="flex justify-end border-t border-line px-5 py-3"><button class="btn-primary">{{ __('Simpan profil') }}</button></div>
        </form>

        <form method="post" action="{{ route('profile.password') }}" class="card-flush" id="keamanan" @tour('Ganti kata sandi', 'Masukkan kata sandi lama dan yang baru. Sesi di perangkat lain otomatis keluar.', 40)>
            @csrf @method('put')
            <div class="card-head"><h2 class="card-title">{{ __('Ganti kata sandi') }}</h2></div>
            <div class="grid gap-4 p-5 sm:grid-cols-3">
                <x-field :label="__('Kata sandi saat ini')" name="current_password" type="password" required autocomplete="current-password"/>
                <x-field :label="__('Kata sandi baru')" name="password" type="password" required minlength="8" autocomplete="new-password"/>
                <x-field :label="__('Ulangi kata sandi baru')" name="password_confirmation" type="password" required autocomplete="new-password"/>
            </div>
            <div class="flex items-center justify-between border-t border-line px-5 py-3">
                <span class="text-xs text-muted">{{ __('Sesi di perangkat lain akan dikeluarkan.') }}</span>
                <button class="btn-primary">{{ __('Ganti kata sandi') }}</button>
            </div>
        </form>

        <form method="post" action="{{ route('profile.destroy') }}" @tour('Hapus akun', 'Menghapus akun beserta semua datamu secara permanen. Tindakan ini tidak bisa dibatalkan.', 50) class="card-flush border-[#ffccc7]" data-confirm="{{ __('Hapus akun permanen? Semua data milikmu ikut terhapus.') }}">
            @csrf @method('delete')
            <div class="card-head border-[#ffccc7]"><h2 class="card-title text-[#cf1322]">{{ __('Hapus akun') }}</h2></div>
            <div class="flex flex-wrap items-end gap-4 p-5">
                <p class="flex-1 text-sm text-muted">{{ $user->isGuru() ? __('Semua kelas, materi, tugas, ujian, dan foto pengawasan milikmu akan dihapus permanen.') : __('Semua pengumpulan tugas dan hasil ujianmu akan dihapus permanen.') }}</p>
                <div class="w-full sm:w-64"><x-field :label="__('Konfirmasi kata sandi')" name="password_delete" type="password" required/></div>
                <button class="btn-danger">{{ __('Hapus akun') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
