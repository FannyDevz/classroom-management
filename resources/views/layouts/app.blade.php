<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen" data-i18n-copied="{{ __('Tersalin!') }}" data-i18n-nofile="{{ __('Belum ada file') }}">
@php($me = auth()->user())
@php($navClasses = $me->isAdmin() ? collect() : ($me->isGuru() ? $me->teachingClassrooms()->orderBy('name')->get(['id', 'name']) : $me->joinedClassrooms()->orderBy('name')->get(['classrooms.id', 'name'])))
@php($currentClass = isset($classroom) ? $classroom->id : null)
@php($shellTour = request()->routeIs('dashboard', 'admin.dashboard'))

{{-- Sidebar --}}
<aside id="sidebar" class="fixed inset-y-0 left-0 z-[45] flex w-[260px] max-w-[85vw] -translate-x-full flex-col border-r border-line bg-white transition-transform lg:translate-x-0">
    <div class="flex h-[60px] shrink-0 items-center justify-between px-6"><a href="{{ route('dashboard') }}"><x-logo/></a><button type="button" data-sidebar-toggle class="icon-btn -mr-2 lg:hidden" aria-label="{{ __('Tutup menu') }}"><x-heroicon-o-x-mark class="size-5"/></button></div>
    <nav class="flex-1 overflow-y-auto pb-6" @if($shellTour) @tour('Menu navigasi', 'Pindah ke Dashboard, daftar semua kelas, kelas-kelasmu, dan Profil dari sini.', 90) @endif>
        @if ($me->isAdmin())
            <div class="nav-group">{{ __('Super admin') }}</div>
            @foreach ([['admin.dashboard', 'admin.dashboard', 'squares-2x2', __('Dashboard')], ['admin.users.index', 'admin.users.*', 'users', __('Pengguna')], ['admin.classrooms.index', 'admin.classrooms.*', 'academic-cap', __('Semua kelas')], ['admin.exams.index', 'admin.exams.*', 'shield-check', __('Semua ujian')], ['admin.storage', 'admin.storage*', 'circle-stack', __('Penyimpanan')], ['admin.settings', 'admin.settings*', 'cog-6-tooth', __('Pengaturan sistem')]] as [$r, $pat, $ic, $l])
                <a href="{{ route($r) }}" class="nav-item {{ request()->routeIs($pat) ? 'active' : '' }}"><x-dynamic-component :component="'heroicon-o-'.$ic" class="size-[18px]"/> {{ $l }}</a>
            @endforeach
        @else
        <div class="nav-group">{{ __('Navigasi') }}</div>
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-heroicon-o-squares-2x2 class="size-[18px]"/> {{ __('Dashboard') }}</a>
        <a href="{{ route('classrooms.index') }}" class="nav-item {{ request()->routeIs('classrooms.index') ? 'active' : '' }}"><x-heroicon-o-academic-cap class="size-[18px]"/> {{ __('Semua kelas') }}</a>

        <div class="nav-group flex items-center justify-between">
            <span>{{ $me->isGuru() ? __('Kelas yang diajar') : __('Kelas yang diikuti') }}</span>
            @if ($me->isGuru())
                <button type="button" data-open="dlg-new-class" class="text-primary-500 hover:text-primary-400" title="{{ __('Buat kelas') }}"><x-heroicon-m-plus class="size-4"/></button>
            @else
                <button type="button" data-open="dlg-join-class" class="text-primary-500 hover:text-primary-400" title="{{ __('Gabung kelas') }}"><x-heroicon-m-plus class="size-4"/></button>
            @endif
        </div>
        @forelse ($navClasses as $c)
            <a href="{{ route('classrooms.show', $c->id) }}" class="nav-item {{ $currentClass === $c->id ? 'active' : '' }}">
                <span class="grid size-[18px] place-items-center rounded bg-primary-50 text-[10px] font-bold text-primary-500">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                <span class="truncate">{{ $c->name }}</span>
                @if ($n = \App\Support\Inbox::for($me)->countFor($c->id))<span class="ml-auto shrink-0 rounded-full bg-error px-1.5 text-[10px] leading-[18px] font-semibold text-white">{{ $n }}</span>@endif
            </a>
        @empty
            <p class="px-6 py-1 text-xs text-muted">{{ __('Belum ada kelas.') }}</p>
        @endforelse

        @endif
        <div class="nav-group">{{ __('Akun') }}</div>
        <a href="{{ route('profile') }}" class="nav-item {{ request()->routeIs('profile*') ? 'active' : '' }}"><x-heroicon-o-user-circle class="size-[18px]"/> {{ __('Profil') }}</a>
        <form method="post" action="{{ route('logout') }}">@csrf
            <button class="nav-item w-full"><x-heroicon-o-arrow-right-start-on-rectangle class="size-[18px]"/> {{ __('Keluar') }}</button>
        </form>
    </nav>
    <div class="m-4 rounded-lg bg-primary-50 p-4 text-center {{ $me->isAdmin() ? 'hidden' : '' }}">
        <x-heroicon-o-shield-check class="mx-auto size-7 text-primary-500"/>
        <div class="mt-1 text-sm font-semibold">{{ __('Ujian terawasi') }}</div>
        <p class="mt-0.5 text-xs text-muted">{{ __('Kamera, fullscreen & foto otomatis aktif di setiap ujian.') }}</p>
    </div>
</aside>
<div id="sidebar-backdrop" class="fixed inset-0 z-[44] hidden bg-black/30 lg:hidden"></div>

{{-- Header --}}
<header class="sticky top-0 z-20 flex h-[60px] items-center gap-2 border-b border-line bg-white/95 px-4 backdrop-blur lg:ml-[260px] lg:px-6">
    <button type="button" data-sidebar-toggle class="icon-btn -ml-1 lg:hidden" aria-label="{{ __('Menu') }}"><x-heroicon-o-bars-3 class="size-5"/></button>
    <a href="{{ route('dashboard') }}" class="lg:hidden"><x-logo class="[&>span:last-child]:hidden min-[400px]:[&>span:last-child]:inline"/></a>
    <div class="hidden items-center gap-2 rounded-md border border-line px-3 py-1.5 text-sm text-muted sm:flex">
        <x-heroicon-o-calendar-days class="size-4"/> {{ now()->translatedFormat('l, d F Y') }}
    </div>
    <div class="ml-auto flex items-center gap-1">
        @if ($me->isAdmin())
            <span class="chip chip-error hidden sm:inline-flex"><x-heroicon-m-shield-check class="size-3.5"/> {{ __('Super admin') }}</span>
        @elseif ($me->isGuru())
            <button type="button" data-open="dlg-new-class" @if($shellTour) @tour('Buat kelas', 'Buat kelas baru. Setelah jadi, bagikan kode kelasnya ke siswa agar mereka bisa bergabung.', 91) @endif class="btn-primary btn-sm px-2 sm:px-3" aria-label="{{ __('Buat kelas') }}"><x-heroicon-m-plus class="size-4"/> <span class="hidden sm:inline">{{ __('Buat kelas') }}</span></button>
        @else
            <button type="button" data-open="dlg-join-class" @if($shellTour) @tour('Gabung kelas', 'Masukkan kode kelas dari gurumu untuk bergabung ke kelas.', 91) @endif class="btn-primary btn-sm px-2 sm:px-3" aria-label="{{ __('Gabung kelas') }}"><x-heroicon-m-plus class="size-4"/> <span class="hidden sm:inline">{{ __('Gabung kelas') }}</span></button>
        @endif
        @unless ($me->isAdmin())
            @include('partials.notifications')
        @endunless
        <div class="hidden sm:block" @if($shellTour) @tour('Bahasa', 'Ganti bahasa tampilan: Bahasa Indonesia atau English. Pilihan tersimpan di akunmu.', 92) @endif><x-lang-switch id="app-header"/></div>
        <span class="inline-flex" @tour('Bantuan', 'Klik tombol ini (atau tekan ?) kapan saja untuk tur fitur di halaman yang sedang dibuka.', 99)><x-help-button/></span>
        <div class="relative sm:ml-1">
            <button type="button" data-dropdown="menu-user" @if($shellTour) @tour('Akun', 'Buka profil, ganti kata sandi, atau keluar dari akun.', 93) @endif class="flex items-center gap-2.5 rounded-md p-0.5 hover:bg-black/[.04] sm:px-2 sm:py-1">
                <x-avatar :user="$me" size="size-8" text="text-xs"/>
                <span class="hidden text-left leading-tight sm:block">
                    <span class="block text-sm font-medium">{{ \Illuminate\Support\Str::limit($me->name, 22) }}</span>
                    <span class="block text-xs text-muted">{{ __(ucfirst($me->role)) }}</span>
                </span>
                <x-heroicon-m-chevron-down class="hidden size-4 text-muted sm:block"/>
            </button>
            <div id="menu-user" data-dropdown-menu class="dropdown hidden max-w-[calc(100vw-2rem)]">
                <div class="flex items-center gap-3 border-b border-line px-4 pt-2 pb-3">
                    <x-avatar :user="$me" size="size-10"/>
                    <div class="min-w-0"><div class="truncate font-medium">{{ $me->name }}</div><div class="truncate text-xs text-muted">{{ $me->email }}</div></div>
                </div>
                <a href="{{ route('profile') }}" class="dropdown-item mt-1"><x-heroicon-o-user class="size-4"/> {{ __('Profil saya') }}</a>
                <a href="{{ route('profile') }}#keamanan" class="dropdown-item"><x-heroicon-o-lock-closed class="size-4"/> {{ __('Ganti kata sandi') }}</a>
                {{-- bahasa (di HP pindah ke sini agar header tidak sesak) --}}
                <div class="border-t border-line px-4 pt-2 pb-1 sm:hidden">
                    <div class="mb-1.5 flex items-center gap-1.5 text-xs text-muted"><x-heroicon-o-language class="size-3.5"/> {{ __('Bahasa') }}</div>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $code => $langLabel)
                            <a href="{{ route('locale', $code) }}" class="rounded-md border px-2 py-1.5 text-center text-xs {{ app()->getLocale() === $code ? 'border-primary-500 bg-primary-50 font-semibold text-primary-500' : 'border-line text-[#595959]' }}">{{ $langLabel }}</a>
                        @endforeach
                    </div>
                </div>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-error hover:text-error"><x-heroicon-o-arrow-right-start-on-rectangle class="size-4"/> {{ __('Keluar') }}</button></form>
            </div>
        </div>
    </div>
</header>

<main class="px-3 py-5 sm:px-4 sm:py-6 lg:ml-[260px] lg:px-8">
    <div class="mx-auto max-w-[1400px]">
        @if (session('impersonator_id'))
            <div class="mb-5 flex flex-wrap items-center gap-3 rounded-lg border border-[#ffd591] bg-[#fff7e6] px-4 py-3 text-sm text-[#873800]">
                <x-heroicon-o-eye class="size-5 shrink-0"/>
                <span class="flex-1">{!! __('Kamu sedang masuk sebagai <b>:name</b> (:role). Semua tindakan tercatat atas nama akun ini.', ['name' => e($me->name), 'role' => e(__(ucfirst($me->role)))]) !!}</span>
                <form method="post" action="{{ route('impersonate.leave') }}">@csrf<button class="btn btn-sm"><x-heroicon-o-arrow-uturn-left class="size-4"/> {{ __('Kembali ke admin') }}</button></form>
            </div>
        @endif
        @include('partials.flash')
        @yield('content')
    </div>
</main>

{{-- Dialog global --}}
@if ($me->isAdmin())
@elseif ($me->isGuru())
<dialog id="dlg-new-class" class="dialog">
    <form method="post" action="{{ route('classrooms.store') }}">
        @csrf
        <div class="card-head"><h2 class="card-title">{{ __('Buat kelas baru') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="space-y-4 p-5">
            <x-field :label="__('Nama kelas')" name="name" required :placeholder="__('mis. XI IPA 2')"/>
            <x-field :label="__('Mata pelajaran')" name="subject" :placeholder="__('mis. Matematika')"/>
            <x-field :label="__('Deskripsi')" name="description" type="textarea"/>
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Buat kelas') }}</button></div>
    </form>
</dialog>
@else
<dialog id="dlg-join-class" class="dialog max-w-sm">
    <form method="post" action="{{ route('classrooms.join') }}">
        @csrf
        <div class="card-head"><h2 class="card-title">{{ __('Gabung kelas') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="p-5">
            <p class="mb-4 text-sm text-muted">{{ __('Minta kode kelas ke gurumu, lalu masukkan di sini.') }}</p>
            <input name="code" required maxlength="8" autocomplete="off" placeholder="{{ __('KODE') }}" class="input text-center font-mono text-xl tracking-[.35em] uppercase">
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Gabung') }}</button></div>
    </form>
</dialog>
@endif
@stack('scripts')
</body>
</html>
