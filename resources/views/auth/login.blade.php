@extends('layouts.auth', ['title' => __('Masuk')])
@section('top-link')<span class="hidden text-sm text-muted sm:inline">{{ __('Belum punya akun?') }} <a href="{{ route('register') }}" class="link">{{ __('Daftar') }}</a></span>@endsection
@section('content')
<div class="mb-6 flex items-baseline justify-between">
    <h1 class="text-2xl font-semibold">{{ __('Masuk') }}</h1>
    <a href="{{ route('register') }}" class="link text-sm">{{ __('Belum punya akun?') }}</a>
</div>
@include('partials.flash', ['hideErrors' => true])
<form method="post" action="{{ route('login') }}" class="space-y-4" @tour('Masuk', 'Masukkan email dan kata sandi akunmu. Centang Tetap masuk agar tidak perlu login ulang di perangkat ini.', 10)>
    @csrf
    <x-field :label="__('Alamat email')" name="email" type="email" required autofocus autocomplete="email" :placeholder="__('nama@sekolah.sch.id')"/>
    <x-field :label="__('Kata sandi')" name="password" type="password" required autocomplete="current-password" :placeholder="__('Masukkan kata sandi')"/>
    <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="checkbox"> {{ __('Tetap masuk') }}</label>
        <a href="{{ route('password.request') }}" @tour('Lupa kata sandi', 'Kami kirim tautan ke emailmu untuk membuat kata sandi baru.', 20) class="link">{{ __('Lupa kata sandi?') }}</a>
    </div>
    <button class="btn-primary btn-lg w-full">{{ __('Masuk') }}</button>
</form>
@endsection
