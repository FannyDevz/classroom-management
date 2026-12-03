{{-- Banner + tab navigasi kelas (dipakai di halaman kelas & anggota) --}}
@php($isOwner = auth()->id() === $classroom->teacher_id)
@php($banners = ['from-[#1677ff] to-[#0958d9]', 'from-[#13c2c2] to-[#08979c]', 'from-[#722ed1] to-[#531dab]', 'from-[#fa8c16] to-[#d46b08]', 'from-[#eb2f96] to-[#c41d7f]', 'from-[#52c41a] to-[#389e0d]'])
<div @tour('Info kelas', 'Nama kelas, mata pelajaran, guru, dan deskripsi kelas.', 10) class="relative mb-6 overflow-hidden rounded-lg bg-gradient-to-br {{ $banners[$classroom->id % count($banners)] }} p-6 text-white sm:p-8">
    <svg class="absolute right-0 bottom-0 h-full opacity-15" viewBox="0 0 200 160" aria-hidden="true"><circle cx="170" cy="150" r="100" fill="#fff"/><circle cx="60" cy="190" r="70" fill="#fff"/></svg>
    <div class="relative flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <div class="text-sm text-white/80">{{ $classroom->subject ?: __('Kelas') }}</div>
            <h2 class="text-2xl font-bold text-white sm:text-3xl">{{ $classroom->name }}</h2>
            <div class="mt-2 flex items-center gap-2 text-sm text-white/90"><x-avatar :user="$classroom->teacher" size="size-6" text="text-[10px]"/> {{ $classroom->teacher->name }}</div>
            @if ($classroom->description)<p class="mt-3 max-w-2xl text-sm text-white/85">{{ $classroom->description }}</p>@endif
        </div>
        @if ($isOwner)
            <div class="rounded-lg bg-white/15 px-4 py-3 backdrop-blur" @tour('Kode kelas', 'Bagikan kode ini ke siswa. Klik Salin untuk menyalinnya, lalu siswa memasukkannya lewat tombol Gabung kelas.', 11)>
                <div class="text-xs text-white/80">{{ __('Kode kelas') }}</div>
                <div class="flex items-center gap-3">
                    <span class="font-mono text-2xl font-bold tracking-[.2em]">{{ $classroom->code }}</span>
                    <button type="button" data-copy="{{ $classroom->code }}" class="rounded bg-white/25 px-2 py-1 text-xs hover:bg-white/35"><span data-copy-label>{{ __('Salin') }}</span></button>
                </div>
            </div>
        @endif
    </div>
</div>
<div class="card-flush mb-6 px-5">
    <nav class="tabs" @tour('Tab kelas', 'Forum berisi semua postingan; Tugas, Materi, dan Ujian menyaring per jenis; Anggota menampilkan daftar siswa.', 20)>
        @foreach (['forum' => [__('Forum'), 'chat-bubble-left-right'], 'tugas' => [__('Tugas (jamak)'), 'clipboard-document-list'], 'materi' => [__('Materi (jamak)'), 'book-open'], 'ujian' => [__('Ujian'), 'shield-check']] as $k => [$l, $ic])
            <a href="{{ route('classrooms.show', [$classroom, 'tab' => $k]) }}" class="tab {{ $active === $k ? 'active' : '' }} flex items-center gap-1.5"><x-dynamic-component :component="'heroicon-o-'.$ic" class="size-4"/> {{ $l }}</a>
        @endforeach
        <a href="{{ route('classrooms.members', $classroom) }}" class="tab {{ $active === 'anggota' ? 'active' : '' }} flex items-center gap-1.5"><x-heroicon-o-users class="size-4"/> {{ __('Anggota') }}</a>
        @if (auth()->id() === $classroom->teacher_id)<button type="button" data-open="dlg-class-settings" @tour('Pengaturan kelas', 'Ubah nama, mapel, deskripsi, atau hapus kelas.', 21) class="tab ml-auto flex items-center gap-1.5"><x-heroicon-o-cog-6-tooth class="size-4"/> {{ __('Pengaturan') }}</button>@endif
    </nav>
</div>
@if (auth()->id() === $classroom->teacher_id)
<dialog id="dlg-class-settings" class="dialog">
    <form method="post" action="{{ route('classrooms.update', $classroom) }}">
        @csrf @method('put')
        <div class="card-head"><h2 class="card-title">{{ __('Pengaturan kelas') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="space-y-4 p-5">
            <x-field :label="__('Nama kelas')" name="name" :value="$classroom->name" required id="cs-name"/>
            <x-field :label="__('Mata pelajaran')" name="subject" :value="$classroom->subject" id="cs-subject"/>
            <x-field :label="__('Deskripsi')" name="description" type="textarea" :value="$classroom->description" id="cs-desc"/>
        </div>
        <div class="flex items-center justify-between gap-2 border-t border-line px-5 py-3">
            <button form="del-class" class="btn-ghost text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus kelas') }}</button>
            <div class="flex gap-2"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Simpan') }}</button></div>
        </div>
    </form>
    <form id="del-class" method="post" action="{{ route('classrooms.destroy', $classroom) }}" data-confirm="{{ __('Hapus kelas beserta semua materi, tugas, ujian, dan foto pengawasan?') }}">@csrf @method('delete')</form>
</dialog>
@endif
