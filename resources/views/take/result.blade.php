@extends('layouts.app', ['title' => __('Hasil').' · '.$exam->title, 'classroom' => $exam->classroom])
@section('content')
@php($fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','))
<x-page-header :title="$exam->title" :crumbs="[$exam->classroom->name => route('classrooms.show', [$exam->classroom, 'tab' => 'ujian']), __('Hasil ujian') => null]"/>
<div class="mx-auto max-w-xl">
    <div class="card text-center" @tour('Hasil ujian', 'Status pengumpulan dan nilaimu. Nilai esai muncul setelah guru selesai menilai.', 10)>
        @if ($attempt->submit_reason === 'pelanggaran')
            <div class="mx-auto mb-4 grid size-16 place-items-center rounded-full bg-error-bg text-error"><x-heroicon-o-exclamation-triangle class="size-8"/></div>
            <h2 class="text-xl font-semibold">{{ __('Ujian dikumpulkan otomatis') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Kamu mencapai batas :n pelanggaran.', ['n' => $exam->max_warnings]) }}</p>
        @else
            <div class="mx-auto mb-4 grid size-16 place-items-center rounded-full bg-success-bg text-success"><x-heroicon-o-check-circle class="size-8"/></div>
            <h2 class="text-xl font-semibold">{{ $attempt->submit_reason === 'waktu_habis' ? __('Waktu habis — jawaban terkumpul') : __('Jawaban terkumpul') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ $attempt->submitted_at->translatedFormat('l, d M Y H:i') }}</p>
        @endif

        <div class="my-6 rounded-lg bg-[#fafafa] py-6">
            @if ($attempt->final_score !== null)
                <div class="text-xs text-muted">{{ __('Nilai') }}</div>
                <div class="text-5xl font-bold text-primary-500 tabular-nums">{{ $fmt($attempt->final_score) }}</div>
                <div class="text-sm text-muted">{{ __('dari :n poin', ['n' => $exam->totalPoints()]) }}</div>
            @else
                <div class="font-medium">{{ __('Menunggu penilaian esai oleh guru') }}</div>
                <div class="mt-1 text-sm text-muted">{{ __('Nilai pilihan ganda sementara:') }} <b class="text-ink">{{ $fmt($attempt->auto_score) }}</b></div>
            @endif
        </div>
        <div class="flex justify-center gap-6 text-sm">
            <div><div class="text-muted">{{ __('Pelanggaran') }}</div><div class="font-semibold">{{ $attempt->violations }}/{{ $exam->max_warnings }}</div></div>
            <div><div class="text-muted">{{ __('Durasi') }}</div><div class="font-semibold">{{ $attempt->started_at->diff($attempt->submitted_at)->format('%H:%I:%S') }}</div></div>
        </div>
        <a href="{{ route('classrooms.show', [$exam->classroom, 'tab' => 'ujian']) }}" class="btn-primary mt-6">{{ __('Kembali ke kelas') }}</a>
    </div>
</div>
@endsection
