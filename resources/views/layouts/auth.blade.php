<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden" data-i18n-copied="{{ __('Tersalin!') }}" data-i18n-nofile="{{ __('Belum ada file') }}">
    {{-- latar dekoratif --}}
    <svg class="pointer-events-none absolute inset-x-0 bottom-0 -z-0 w-full text-primary-500" viewBox="0 0 1440 320" preserveAspectRatio="none" style="height:45vh" aria-hidden="true">
        <path fill="currentColor" fill-opacity=".06" d="M0,224L80,197.3C160,171,320,117,480,122.7C640,128,800,192,960,213.3C1120,235,1280,213,1360,202.7L1440,192L1440,320L0,320Z"/>
        <path fill="currentColor" fill-opacity=".08" d="M0,288L120,266.7C240,245,480,203,720,208C960,213,1200,267,1320,293.3L1440,320L0,320Z"/>
    </svg>
    <div class="relative z-10 flex min-h-screen flex-col">
        <header class="flex items-center justify-between px-6 py-5 sm:px-10">
            <a href="{{ route('home') }}"><x-logo/></a>
            <div class="flex items-center gap-2 sm:gap-3">
                <div @tour('Bahasa', 'Ganti bahasa tampilan: Bahasa Indonesia atau English.', 90)><x-lang-switch id="auth-header"/></div>
                <span class="inline-flex" @tour('Bantuan', 'Klik tombol ini (atau tekan ?) kapan saja untuk tur fitur halaman ini.', 99)><x-help-button :label="false"/></span>
                @yield('top-link')
            </div>
        </header>
        <main class="flex flex-1 items-start justify-center px-4 pt-6 pb-16 sm:items-center sm:pt-0">
            <div class="w-full max-w-[440px] rounded-lg border border-line bg-white p-8 shadow-pop sm:p-10">
                @yield('content')
            </div>
        </main>
        <footer class="flex flex-wrap justify-between gap-2 px-6 py-5 text-xs text-muted sm:px-10">
            <span>© {{ date('Y') }} {{ config('app.name') }}</span>
            <a href="{{ route('home') }}" class="hover:text-primary-500">{{ __('Beranda') }}</a>
        </footer>
    </div>
</body>
</html>
