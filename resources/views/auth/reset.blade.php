@extends('layouts.auth', ['title' => __('Atur ulang kata sandi')])
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold">{{ __('Buat kata sandi baru') }}</h1>
    <p class="mt-1 text-sm text-muted">{{ __('Gunakan minimal 8 karakter.') }}</p>
</div>
<form method="post" action="{{ route('password.update') }}" class="space-y-4" @tour('Kata sandi baru', 'Buat kata sandi baru minimal 8 karakter, lalu simpan. Setelah itu kamu bisa masuk.', 10)>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field :label="__('Alamat email')" name="email" type="email" :value="$email" required/>
    <x-field :label="__('Kata sandi baru')" name="password" type="password" required minlength="8" autocomplete="new-password" autofocus/>
    <x-field :label="__('Ulangi kata sandi baru')" name="password_confirmation" type="password" required autocomplete="new-password"/>
    <button class="btn-primary btn-lg w-full">{{ __('Simpan kata sandi') }}</button>
</form>
@endsection
