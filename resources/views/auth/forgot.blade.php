@extends('layouts.auth', ['title' => __('Lupa kata sandi')])
@section('top-link')<a href="{{ route('login') }}" class="link text-sm">{{ __('Kembali ke masuk') }}</a>@endsection
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold">{{ __('Lupa kata sandi') }}</h1>
    <p class="mt-1 text-sm text-muted">{{ __('Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.') }}</p>
</div>
@include('partials.flash', ['hideErrors' => true])
<form method="post" action="{{ route('password.email') }}" class="space-y-4" @tour('Atur ulang kata sandi', 'Masukkan email akunmu; tautan untuk membuat kata sandi baru akan dikirim ke sana.', 10)>
    @csrf
    <x-field :label="__('Alamat email')" name="email" type="email" required autofocus :placeholder="__('nama@sekolah.sch.id')"/>
    <button class="btn-primary btn-lg w-full">{{ __('Kirim tautan atur ulang') }}</button>
</form>
@if (app()->isLocal() && session('ok'))
    <div class="alert alert-info mt-4"><x-heroicon-o-wrench-screwdriver class="mt-0.5 size-5 shrink-0"/>
        <div>{{ __('Mode pengembangan:') }} @if (config('mail.default') === 'log') {!! __('email ada di :path.', ['path' => '<code>storage/logs/laravel.log</code>']) !!} @else <a href="http://localhost:8025" target="_blank" class="link">{{ __('buka kotak masuk Mailpit →') }}</a> @endif</div>
    </div>
@endif
<p class="mt-5 text-center text-sm"><a href="{{ route('login') }}" class="link">{{ __('← Kembali ke halaman masuk') }}</a></p>
@endsection
