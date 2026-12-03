@extends('layouts.app', ['title' => __('Semua kelas')])
@section('content')
@php($isGuru = auth()->user()->isGuru())
<x-page-header :title="__('Semua kelas')" :crumbs="[__('Kelas') => null]">
    <x-slot:actions>
        <button type="button" data-open="{{ $isGuru ? 'dlg-new-class' : 'dlg-join-class' }}" @tour($isGuru ? 'Buat kelas' : 'Gabung kelas', $isGuru ? 'Buat kelas baru, lalu bagikan kodenya ke siswa.' : 'Masukkan kode kelas dari gurumu untuk bergabung.', 10) class="btn-primary"><x-heroicon-m-plus class="size-4"/> {{ $isGuru ? __('Buat kelas') : __('Gabung kelas') }}</button>
    </x-slot:actions>
</x-page-header>
@if ($classrooms->isEmpty())
    <div class="card">
        <x-empty icon="academic-cap" :title="$isGuru ? __('Belum ada kelas') : __('Belum bergabung ke kelas')" :text="$isGuru ? __('Buat kelas lalu bagikan kodenya ke siswa.') : __('Minta kode kelas ke gurumu.')"/>
    </div>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4" @tour('Daftar kelas', auth()->user()->isGuru() ? 'Semua kelas yang kamu ajar. Kode di kartu adalah kode gabung untuk siswa. Klik kartu untuk membuka kelas.' : 'Semua kelas yang kamu ikuti. Klik kartu untuk membuka forum, tugas, materi, dan ujian.', 20)>
        @foreach ($classrooms as $c)
            @include('partials.class-card', ['c' => $c])
        @endforeach
    </div>
@endif
@endsection
