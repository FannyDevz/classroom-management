@extends('layouts.app', ['title' => __('Semua kelas')])
@section('content')
<x-page-header :title="__('Semua kelas')" :crumbs="[__('Super admin') => route('admin.dashboard'), __('Kelas') => null]"/>
@if ($errors->any())<div class="alert alert-error mb-5"><x-heroicon-s-x-circle class="mt-0.5 size-5 shrink-0 text-error"/><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<form method="get" class="card mb-5 flex flex-wrap items-end gap-3" @tour('Cari kelas', 'Cari berdasarkan nama kelas, mapel, kode, atau nama guru.', 10)>
    <div class="min-w-48 flex-1">
        <label class="label" for="q">{{ __('Cari') }}</label>
        <div class="relative"><x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted"/><input id="q" name="q" value="{{ request('q') }}" class="input pl-9" placeholder="{{ __('Nama kelas, mapel, kode, atau guru') }}"></div>
    </div>
    <button class="btn-primary">{{ __('Cari') }}</button>
    @if (request('q'))<a href="{{ route('admin.classrooms.index') }}" class="btn">{{ __('Reset') }}</a>@endif
</form>

<div class="card-flush" @tour('Daftar kelas', 'Semua kelas di sistem. Ubah nama, pindahkan ke guru lain, buat kode gabung baru, atau hapus kelas beserta isinya.', 20)>
    <div class="card-head"><h2 class="card-title">{{ __(':n kelas', ['n' => $classrooms->total()]) }}</h2></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Kelas') }}</th><th>{{ __('Guru') }}</th><th class="hidden sm:table-cell">{{ __('Kode') }}</th><th class="hidden md:table-cell text-center">{{ __('Siswa (jamak)') }}</th><th class="hidden lg:table-cell text-center">{{ __('Postingan') }}</th><th class="hidden lg:table-cell text-center">{{ __('Ujian') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($classrooms as $c)
                    <tr>
                        <td><div class="font-medium">{{ $c->name }}</div><div class="text-xs text-muted">{{ $c->subject ?: __('Tanpa mapel') }} · {{ $c->created_at->translatedFormat('d M Y') }}</div></td>
                        <td><div class="flex items-center gap-2"><x-avatar :user="$c->teacher" size="size-7" text="text-[10px]"/><span class="truncate">{{ $c->teacher->name }}</span></div></td>
                        <td class="hidden sm:table-cell"><span class="chip chip-primary font-mono">{{ $c->code }}</span></td>
                        <td class="hidden text-center tabular-nums md:table-cell">{{ $c->students_count }}</td>
                        <td class="hidden text-center tabular-nums lg:table-cell">{{ $c->posts_count }}</td>
                        <td class="hidden text-center tabular-nums lg:table-cell">{{ $c->exams_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" data-open="dlg-c{{ $c->id }}" class="btn btn-sm"><x-heroicon-o-pencil-square class="size-4"/> <span class="hidden sm:inline">{{ __('Kelola') }}</span></button>
                            <dialog id="dlg-c{{ $c->id }}" class="dialog text-left">
                                <form method="post" action="{{ route('admin.classrooms.update', $c) }}">
                                    @csrf @method('put')
                                    <div class="card-head"><h2 class="card-title">{{ __('Kelola kelas') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
                                    <div class="space-y-4 p-5 whitespace-normal">
                                        <x-field :label="__('Nama kelas')" name="name" :id="'cn'.$c->id" :value="$c->name" required/>
                                        <x-field :label="__('Mata pelajaran')" name="subject" :id="'cs'.$c->id" :value="$c->subject"/>
                                        <div>
                                            <label class="label" for="ct{{ $c->id }}">{{ __('Guru pemilik') }}</label>
                                            <select id="ct{{ $c->id }}" name="teacher_id" class="input">@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($t->id === $c->teacher_id)>{{ $t->name }} — {{ $t->email }}</option>@endforeach</select>
                                        </div>
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="new_code" value="1" class="checkbox"> {{ __('Buat kode gabung baru (kode lama tidak berlaku)') }}</label>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 border-t border-line px-5 py-3">
                                        <button form="del-c{{ $c->id }}" class="btn-ghost text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus kelas') }}</button>
                                        <div class="flex gap-2"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Simpan') }}</button></div>
                                    </div>
                                </form>
                                <form id="del-c{{ $c->id }}" method="post" action="{{ route('admin.classrooms.destroy', $c) }}" data-confirm="{{ __('Hapus kelas :name beserta semua materi, tugas, ujian, dan foto?', ['name' => $c->name]) }}">@csrf @method('delete')</form>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="academic-cap" :title="__('Belum ada kelas')"/></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($classrooms->hasPages())<div class="border-t border-line px-5 py-3">{{ $classrooms->links('admin._pagination') }}</div>@endif
</div>
@endsection
