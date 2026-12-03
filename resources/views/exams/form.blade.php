@extends('layouts.app', ['title' => __('Ujian baru')])
@section('content')
<x-page-header :title="__('Buat ujian')" :crumbs="[$classroom->name => route('classrooms.show', [$classroom, 'tab' => 'ujian']), __('Ujian baru') => null]"/>
<form method="post" action="{{ route('exams.store', $classroom) }}" class="card-flush max-w-3xl" @tour('Buat ujian', 'Isi judul dan petunjuk, lalu atur jadwal, pengacakan, dan pengawasan. Setelah disimpan kamu bisa menambahkan soal.', 10)>
    @csrf
    <div class="card-head"><h2 class="card-title">{{ __('Pengaturan ujian') }}</h2></div>
    <div class="space-y-5 p-5">@include('exams._settings')</div>
    <div class="flex justify-end gap-2 border-t border-line px-5 py-3">
        <a href="{{ route('classrooms.show', [$classroom, 'tab' => 'ujian']) }}" class="btn">{{ __('Batal') }}</a>
        <button class="btn-primary">{{ __('Simpan & tambah soal') }} <x-heroicon-m-arrow-right class="size-4"/></button>
    </div>
</form>
@endsection
