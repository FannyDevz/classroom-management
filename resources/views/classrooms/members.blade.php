@extends('layouts.app', ['title' => __('Anggota').' · '.$classroom->name])
@section('content')
@php($isOwner = auth()->id() === $classroom->teacher_id)
<x-page-header :title="__('Anggota kelas')" hide-title :crumbs="[__('Kelas') => route('classrooms.index'), $classroom->name => route('classrooms.show', $classroom), __('Anggota') => null]"/>
@include('partials.class-tabs', ['active' => 'anggota'])
<div class="grid gap-6 lg:grid-cols-[320px_1fr]">
    <div class="card h-fit" @tour('Guru kelas', 'Guru pemilik kelas ini.', 10)>
        <h2 class="mb-4 text-sm font-semibold text-muted">{{ __('GURU') }}</h2>
        <div class="flex items-center gap-3">
            <x-avatar :user="$classroom->teacher" size="size-12" text="text-base"/>
            <div><div class="font-medium">{{ $classroom->teacher->name }}</div><div class="text-xs text-muted">{{ $classroom->teacher->email }}</div></div>
        </div>
    </div>
    <div class="card-flush" @tour('Daftar siswa', $isOwner ? 'Semua siswa di kelas ini. Gunakan tombol Keluarkan untuk mengeluarkan siswa.' : 'Teman sekelasmu.', 20)>
        <div class="card-head"><h2 class="card-title">{{ __('Siswa (jamak)') }}</h2><span class="chip chip-primary">{{ __(':n siswa', ['n' => $classroom->students->count()]) }}</span></div>
        @if ($classroom->students->isEmpty())
            <x-empty icon="users" :title="__('Belum ada siswa')" :text="__('Siswa bisa bergabung dengan kode kelas.')"/>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>{{ __('Nama') }}</th><th class="hidden sm:table-cell">{{ __('Email') }}</th><th class="hidden md:table-cell">{{ __('Bergabung') }}</th>@if($isOwner)<th></th>@endif</tr></thead>
                    <tbody>
                        @foreach ($classroom->students->sortBy('name') as $s)
                            <tr>
                                <td><div class="flex items-center gap-3"><x-avatar :user="$s" size="size-8" text="text-xs"/> <div class="min-w-0"><div class="font-medium">{{ $s->name }}</div><div class="truncate text-xs text-muted sm:hidden">{{ $s->email }}</div></div></div></td>
                                <td class="hidden text-muted sm:table-cell">{{ $s->email }}</td>
                                <td class="hidden text-muted md:table-cell">{{ $s->pivot->created_at?->translatedFormat('d M Y') }}</td>
                                @if ($isOwner)
                                    <td class="text-right">
                                        <form method="post" action="{{ route('classrooms.removeStudent', [$classroom, $s]) }}" data-confirm="{{ __('Keluarkan :name dari kelas?', ['name' => $s->name]) }}">@csrf @method('delete')<button class="btn-ghost btn-sm text-error"><x-heroicon-o-user-minus class="size-4"/> <span class="hidden sm:inline">{{ __('Keluarkan') }}</span></button></form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
