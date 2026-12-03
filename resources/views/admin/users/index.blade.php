@extends('layouts.app', ['title' => __('Pengguna')])
@section('content')
@php($chips = ['admin' => 'chip-error', 'guru' => 'chip-primary', 'siswa' => 'chip-default'])
<x-page-header :title="__('Pengguna')" :crumbs="[__('Super admin') => route('admin.dashboard'), __('Pengguna') => null]">
    <x-slot:actions>
        <button type="button" data-open="dlg-user-new" class="btn-primary" @tour('Tambah pengguna', 'Buat akun guru, siswa, atau admin baru. Bisa langsung ditandai terverifikasi tanpa email.', 10)><x-heroicon-m-user-plus class="size-4"/> {{ __('Tambah pengguna') }}</button>
    </x-slot:actions>
</x-page-header>

@if ($errors->any() && old('_form') !== 'new')<div class="alert alert-error mb-5"><x-heroicon-s-x-circle class="mt-0.5 size-5 shrink-0 text-error"/><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<form method="get" class="card mb-5 flex flex-wrap items-end gap-3" @tour('Cari & saring', 'Cari berdasarkan nama, email, atau sekolah; saring per peran dan status akun.', 20)>
    <div class="min-w-48 flex-1">
        <label class="label" for="q">{{ __('Cari') }}</label>
        <div class="relative"><x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted"/><input id="q" name="q" value="{{ request('q') }}" class="input pl-9" placeholder="{{ __('Nama, email, atau sekolah') }}"></div>
    </div>
    <div>
        <label class="label" for="role">{{ __('Peran') }}</label>
        <select id="role" name="role" class="input w-auto">
            <option value="">{{ __('Semua peran') }}</option>
            @foreach ($roles as $v => $l)<option value="{{ $v }}" @selected(request('role') === $v)>{{ __($l) }} ({{ $counts[$v] ?? 0 }})</option>@endforeach
        </select>
    </div>
    <div>
        <label class="label" for="status">{{ __('Status') }}</label>
        <select id="status" name="status" class="input w-auto">
            <option value="">{{ __('Semua status') }}</option>
            <option value="aktif" @selected(request('status') === 'aktif')>{{ __('Aktif') }}</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>{{ __('Nonaktif') }}</option>
            <option value="belum_verifikasi" @selected(request('status') === 'belum_verifikasi')>{{ __('Belum verifikasi') }}</option>
        </select>
    </div>
    <div class="flex gap-2">
        <button class="btn-primary">{{ __('Terapkan') }}</button>
        @if (request()->hasAny(['q', 'role', 'status']))<a href="{{ route('admin.users.index') }}" class="btn">{{ __('Reset') }}</a>@endif
    </div>
</form>

<div class="card-flush" @tour('Daftar pengguna', 'Klik ikon titik tiga untuk mengubah data & peran, menonaktifkan, memverifikasi email, mengirim tautan atur ulang sandi, masuk sebagai pengguna, atau menghapus akun.', 30)>
    <div class="card-head"><h2 class="card-title">{{ __(':n pengguna', ['n' => $users->total()]) }}</h2>
        <div class="flex gap-1 text-sm">
            <a href="{{ request()->fullUrlWithQuery(['sort' => null]) }}" class="rounded px-2 py-1 {{ request('sort') !== 'nama' ? 'bg-primary-50 text-primary-500' : 'text-muted hover:text-ink' }}">{{ __('Terbaru') }}</a>
            <a href="{{ request()->fullUrlWithQuery(['sort' => 'nama']) }}" class="rounded px-2 py-1 {{ request('sort') === 'nama' ? 'bg-primary-50 text-primary-500' : 'text-muted hover:text-ink' }}">{{ __('Nama A–Z') }}</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Pengguna') }}</th><th class="hidden sm:table-cell">{{ __('Peran') }}</th><th class="hidden md:table-cell">{{ __('Kelas') }}</th><th class="hidden lg:table-cell">{{ __('Login terakhir') }}</th><th class="hidden sm:table-cell">{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($users as $u)
                    <tr class="{{ $u->isSuspended() ? 'bg-[#fafafa] text-muted' : '' }}">
                        <td>
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$u" size="size-9" text="text-xs"/>
                                <div class="min-w-0 max-w-[50vw] sm:max-w-none"><div class="truncate font-medium text-ink">{{ $u->name }} @if($u->is(auth()->user()))<span class="text-xs font-normal text-muted">({{ __('kamu') }})</span>@endif</div><div class="truncate text-xs text-muted">{{ $u->email }}@if($u->institution) · {{ $u->institution }}@endif</div><div class="mt-1 flex gap-1 sm:hidden"><span class="chip {{ $chips[$u->role] ?? 'chip-default' }}">{{ __(ucfirst($u->role)) }}</span>@if ($u->isSuspended())<span class="chip chip-error">{{ __('Nonaktif') }}</span>@elseif (! $u->email_verified_at)<span class="chip chip-warning">{{ __('Belum verifikasi') }}</span>@endif</div></div>
                            </div>
                        </td>
                        <td class="hidden sm:table-cell"><span class="chip {{ $chips[$u->role] ?? 'chip-default' }}">{{ __(ucfirst($u->role)) }}</span></td>
                        <td class="hidden text-muted md:table-cell">{{ $u->isGuru() ? __(':n diajar', ['n' => $u->teaching_classrooms_count]) : ($u->isSiswa() ? __(':n diikuti', ['n' => $u->joined_classrooms_count]) : '—') }}</td>
                        <td class="hidden text-muted lg:table-cell">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                        <td class="hidden sm:table-cell">
                            @if ($u->isSuspended())<span class="chip chip-error">{{ __('Nonaktif') }}</span>
                            @elseif (! $u->email_verified_at)<span class="chip chip-warning">{{ __('Belum verifikasi') }}</span>
                            @else<span class="chip chip-success">{{ __('Aktif') }}</span>@endif
                        </td>
                        <td class="text-right">
                            <div class="relative inline-block text-left">
                                <button type="button" data-dropdown="menu-u{{ $u->id }}" class="icon-btn" aria-label="{{ __('Aksi') }}"><x-heroicon-o-ellipsis-vertical class="size-5"/></button>
                                <div id="menu-u{{ $u->id }}" data-dropdown-menu class="dropdown hidden min-w-56">
                                    <button type="button" class="dropdown-item w-full" data-edit-user="{{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'institution' => $u->institution, 'action' => route('admin.users.update', $u)]) }}"><x-heroicon-o-pencil-square class="size-4"/> {{ __('Ubah data & peran') }}</button>
                                    @unless ($u->isAdmin())
                                        <form method="post" action="{{ route('admin.users.impersonate', $u) }}">@csrf<button class="dropdown-item w-full"><x-heroicon-o-eye class="size-4"/> {{ __('Masuk sebagai pengguna ini') }}</button></form>
                                    @endunless
                                    @unless ($u->email_verified_at)
                                        <form method="post" action="{{ route('admin.users.verify', $u) }}">@csrf<button class="dropdown-item w-full"><x-heroicon-o-check-badge class="size-4"/> {{ __('Tandai email terverifikasi') }}</button></form>
                                    @endunless
                                    <form method="post" action="{{ route('admin.users.reset', $u) }}">@csrf<button class="dropdown-item w-full"><x-heroicon-o-key class="size-4"/> {{ __('Kirim tautan atur ulang sandi') }}</button></form>
                                    @unless ($u->is(auth()->user()))
                                        <form method="post" action="{{ route('admin.users.suspend', $u) }}" data-confirm="{{ $u->isSuspended() ? __('Aktifkan kembali akun :name?', ['name' => $u->name]) : __('Nonaktifkan akun :name? Pengguna langsung dikeluarkan dan tidak bisa login.', ['name' => $u->name]) }}">@csrf
                                            <button class="dropdown-item w-full">@if($u->isSuspended())<x-heroicon-o-play class="size-4"/> {{ __('Aktifkan kembali') }}@else<x-heroicon-o-no-symbol class="size-4"/> {{ __('Nonaktifkan') }}@endif</button>
                                        </form>
                                        <form method="post" action="{{ route('admin.users.destroy', $u) }}" data-confirm="{{ __('Hapus akun :name secara permanen?', ['name' => $u->name]) }}">@csrf @method('delete')<button class="dropdown-item w-full text-error hover:text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus akun') }}</button></form>
                                    @endunless
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="users" :title="__('Tidak ada pengguna yang cocok')"/></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="border-t border-line px-5 py-3">{{ $users->links('admin._pagination') }}</div>@endif
</div>

{{-- Tambah pengguna --}}
<dialog id="dlg-user-new" class="dialog" @if(request('tambah') || ($errors->any() && old('_form') === 'new')) data-autoopen @endif>
    <form method="post" action="{{ route('admin.users.store') }}">
        @csrf <input type="hidden" name="_form" value="new">
        <div class="card-head"><h2 class="card-title">{{ __('Tambah pengguna') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="space-y-4 p-5">
            @if ($errors->any() && old('_form') === 'new')<div class="alert alert-error"><x-heroicon-s-x-circle class="mt-0.5 size-5 shrink-0 text-error"/><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('Nama lengkap')" name="name" id="nu-name" required/>
                <x-field :label="__('Email')" name="email" id="nu-email" type="email" required/>
                <div>
                    <label class="label" for="nu-role">{{ __('Peran') }}</label>
                    <select id="nu-role" name="role" class="input">@foreach ($roles as $v => $l)<option value="{{ $v }}" @selected(old('role', 'siswa') === $v)>{{ __($l) }}</option>@endforeach</select>
                </div>
                <x-field :label="__('Sekolah / instansi')" name="institution" id="nu-inst"/>
            </div>
            <x-field :label="__('Kata sandi awal')" name="password" id="nu-pass" type="text" required minlength="8" :value="\Illuminate\Support\Str::password(10, symbols: false)" :help="__('Berikan ke pengguna; mereka bisa menggantinya di Profil.')"/>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="verified" value="1" checked class="checkbox"> {{ __('Tandai email sudah terverifikasi (tanpa kirim email)') }}</label>
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Buat akun') }}</button></div>
    </form>
</dialog>

{{-- Ubah pengguna (diisi lewat JS) --}}
<dialog id="dlg-user-edit" class="dialog">
    <form method="post" id="form-user-edit">
        @csrf @method('put')
        <div class="card-head"><h2 class="card-title">{{ __('Ubah pengguna') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="space-y-4 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('Nama lengkap')" name="name" id="eu-name" required/>
                <x-field :label="__('Email')" name="email" id="eu-email" type="email" required/>
                <div>
                    <label class="label" for="eu-role">{{ __('Peran') }}</label>
                    <select id="eu-role" name="role" class="input">@foreach ($roles as $v => $l)<option value="{{ $v }}">{{ __($l) }}</option>@endforeach</select>
                </div>
                <x-field :label="__('Sekolah / instansi')" name="institution" id="eu-inst"/>
            </div>
            <x-field :label="__('Kata sandi baru (opsional)')" name="password" id="eu-pass" type="text" minlength="8" :help="__('Kosongkan jika tidak ingin mengganti.')"/>
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Simpan') }}</button></div>
    </form>
</dialog>
@push('scripts')
<script>
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-edit-user]');
    if (!b) return;
    const u = JSON.parse(b.dataset.editUser), f = document.getElementById('form-user-edit');
    f.action = u.action;
    f.querySelector('#eu-name').value = u.name; f.querySelector('#eu-email').value = u.email;
    f.querySelector('#eu-role').value = u.role; f.querySelector('#eu-inst').value = u.institution || ''; f.querySelector('#eu-pass').value = '';
    document.getElementById('dlg-user-edit').showModal();
});
</script>
@endpush
@endsection
