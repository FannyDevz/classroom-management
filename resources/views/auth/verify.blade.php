@extends('layouts.auth', ['title' => __('Verifikasi email')])
@section('top-link')
<form method="post" action="{{ route('logout') }}">@csrf<button class="text-sm text-muted hover:text-primary-500">{{ __('Keluar') }}</button></form>
@endsection
@section('content')
<div class="text-center">
    <div class="mx-auto mb-4 grid size-16 place-items-center rounded-full bg-primary-50 text-primary-500"><x-heroicon-o-envelope-open class="size-8"/></div>
    <h1 class="text-2xl font-semibold">{{ __('Cek email kamu') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('Kami sudah mengirim tautan verifikasi ke') }}<br><b class="text-ink">{{ auth()->user()->email }}</b>.<br>{{ __('Klik tautan tersebut untuk mengaktifkan akun.') }}</p>
</div>
<div class="mt-6">@include('partials.flash')</div>
@if (app()->isLocal())
    @if (config('mail.default') === 'log')
        <div class="alert alert-warning mb-4"><x-heroicon-o-wrench-screwdriver class="mt-0.5 size-5 shrink-0"/>
            <div>{{ __('Mode pengembangan:') }} {!! __('email ditulis ke :path.', ['path' => '<code>storage/logs/laravel.log</code>']) !!}
                <a class="link block" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => auth()->id(), 'hash' => sha1(auth()->user()->getEmailForVerification())]) }}">{{ __('Verifikasi langsung →') }}</a></div>
        </div>
    @elseif (config('mail.mailers.smtp.port') == 1025)
        <div class="alert alert-info mb-4"><x-heroicon-o-wrench-screwdriver class="mt-0.5 size-5 shrink-0"/>
            <div>{{ __('Mode pengembangan:') }} {{ __('email ditangkap Mailpit.') }} <a href="http://localhost:8025" target="_blank" class="link">{{ __('Buka kotak masuk Mailpit →') }}</a></div>
        </div>
    @endif
@endif
<form method="post" action="{{ route('verification.send') }}" class="mt-2" @tour('Kirim ulang', 'Belum menerima email? Cek folder spam, atau klik untuk mengirim ulang tautan verifikasi.', 10)>
    @csrf
    <button class="btn-primary btn-lg w-full">{{ __('Kirim ulang tautan') }}</button>
</form>
<p class="mt-4 text-center text-xs text-muted">{{ __('Tidak ada di kotak masuk? Cek folder spam/promosi. Salah email?') }} <a href="{{ route('profile') }}" class="link">{{ __('Ubah di profil') }}</a> {{ __('setelah verifikasi, atau keluar lalu daftar ulang.') }}</p>
@endsection
