@extends('layouts.app', ['title' => __('Kelola: :title', ['title' => $exam->title])])
@section('content')
<x-page-header :title="$exam->title" :crumbs="[$classroom->name => route('classrooms.show', [$classroom, 'tab' => 'ujian']), __('Kelola ujian') => null]">
    <x-slot:actions>
        <span @tour('Status ujian', 'Draf belum terlihat siswa. Setelah diterbitkan, status mengikuti jadwal: Akan datang, Dibuka, atau Ditutup.', 10) class="chip {{ ['open' => 'chip-success', 'draft' => 'chip-default', 'upcoming' => 'chip-primary', 'closed' => 'chip-error'][$exam->statusKey()] }}">{{ $exam->statusLabel() }}</span>
        <a href="{{ route('results.index', $exam) }}" @tour('Hasil & pengawasan', 'Lihat nilai, pelanggaran, dan foto kamera setiap siswa.', 11) class="btn"><x-heroicon-o-chart-bar class="size-4"/> {{ __('Hasil & pengawasan') }}</a>
        <form method="post" action="{{ route('exams.publish', $exam) }}">@csrf
            @if ($exam->published)
                <button class="btn" @tour('Jadikan draf', 'Sembunyikan ujian dari siswa untuk sementara.', 12)><x-heroicon-o-eye-slash class="size-4"/> {{ __('Jadikan draf') }}</button>
            @else
                <button class="btn-primary" @tour('Terbitkan', 'Ujian baru terlihat dan bisa dikerjakan siswa setelah diterbitkan.', 12)><x-heroicon-o-rocket-launch class="size-4"/> {{ __('Terbitkan') }}</button>
            @endif
        </form>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" @tour('Ringkasan ujian', 'Jumlah soal, total poin, durasi, dan berapa siswa yang sudah mengerjakan.', 20)>
    <x-stat :label="__('Jumlah soal')" :value="$exam->questions->count()" icon="queue-list" :hint="__(':pg PG · :essay esai', ['pg' => $exam->questions->where('type', 'pg')->count(), 'essay' => $exam->questions->where('type', 'essay')->count()])"/>
    <x-stat :label="__('Total poin')" :value="$exam->totalPoints()" icon="star"/>
    <x-stat :label="__('Durasi')" :value="__(':n mnt', ['n' => $exam->duration_minutes])" icon="clock"/>
    <x-stat :label="__('Sudah mengerjakan')" :value="$exam->attempts()->count()" icon="users" :hint="__('dari :n siswa', ['n' => $classroom->students()->count()])"/>
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_400px]">
    <section id="soal" class="space-y-4">
        <div class="card-flush" @tour('Daftar soal', 'Semua soal ujian. Kunci jawaban ditandai hijau. Klik sebuah soal untuk mengedit atau menghapusnya.', 30)>
            <div class="card-head">
                <h2 class="card-title">{{ __('Daftar soal') }}</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-open="dlg-import" class="btn btn-sm" @tour('Impor soal', 'Unggah banyak soal sekaligus dari template Excel/CSV. Template bisa diunduh di jendela impor.', 31)><x-heroicon-o-arrow-up-tray class="size-4"/> {{ __('Impor') }}</button>
                    <div class="relative">
                        <button type="button" data-dropdown="menu-export" class="btn btn-sm" @tour('Ekspor soal', 'Unduh semua soal sebagai Excel atau CSV, misalnya untuk dipakai di ujian lain.', 32) @disabled($exam->questions->isEmpty())><x-heroicon-o-arrow-down-tray class="size-4"/> {{ __('Ekspor') }} <x-heroicon-m-chevron-down class="size-3.5"/></button>
                        <div id="menu-export" data-dropdown-menu class="dropdown hidden min-w-44">
                            <a href="{{ route('questions.export', $exam) }}" class="dropdown-item"><x-heroicon-o-table-cells class="size-4"/> Excel (.xlsx)</a>
                            <a href="{{ route('questions.export', [$exam, 'format' => 'csv']) }}" class="dropdown-item"><x-heroicon-o-document-text class="size-4"/> CSV</a>
                        </div>
                    </div>
                </div>
            </div>
            @forelse ($exam->questions as $i => $q)
                <details class="group border-b border-line last:border-0" id="q{{ $q->id }}">
                    <summary class="flex cursor-pointer list-none gap-4 px-5 py-4 hover:bg-[#fafafa]">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-semibold text-primary-500">{{ $i + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="whitespace-pre-line">{{ $q->text }}</p>
                            @if ($q->type === 'pg')
                                <div class="mt-2 grid gap-1 text-sm sm:grid-cols-2">
                                    @foreach ($q->options as $oi => $opt)
                                        <div class="{{ $oi === $q->correct_option ? 'font-medium text-[#389e0d]' : 'text-[#595959]' }}">{{ chr(65 + $oi) }}. {{ $opt }} @if($oi === $q->correct_option)<x-heroicon-m-check class="inline size-4"/>@endif</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span class="chip {{ $q->type === 'pg' ? 'chip-primary' : 'chip-warning' }}">{{ $q->type === 'pg' ? __('PG') : __('Esai') }}</span>
                            <span class="text-xs text-muted">{{ __(':n poin', ['n' => $q->points]) }}</span>
                            <x-heroicon-o-pencil-square class="size-4 text-muted group-open:text-primary-500"/>
                        </div>
                    </summary>
                    <form method="post" action="{{ route('questions.update', $q) }}" class="border-t border-dashed border-line bg-[#fafafa] p-5">
                        @csrf @method('put')
                        @include('exams._question_fields', ['q' => $q])
                        <div class="mt-4 flex justify-between">
                            <button form="del-q{{ $q->id }}" class="btn-ghost text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus') }}</button>
                            <button class="btn-primary">{{ __('Simpan soal') }}</button>
                        </div>
                    </form>
                    <form id="del-q{{ $q->id }}" method="post" action="{{ route('questions.destroy', $q) }}" data-confirm="{{ __('Hapus soal ini?') }}">@csrf @method('delete')</form>
                </details>
            @empty
                <x-empty icon="queue-list" :title="__('Belum ada soal')" :text="__('Tambah soal satu per satu di bawah, atau impor banyak sekaligus dari template Excel.')">
                    <div class="flex gap-2"><a href="{{ route('questions.template') }}" class="btn"><x-heroicon-o-document-arrow-down class="size-4"/> {{ __('Unduh template') }}</a><button type="button" data-open="dlg-import" class="btn-primary"><x-heroicon-o-arrow-up-tray class="size-4"/> {{ __('Impor soal') }}</button></div>
                </x-empty>
            @endforelse
        </div>

        <form method="post" action="{{ route('questions.store', $exam) }}" class="card-flush" @tour('Tambah soal', 'Pilih tipe (pilihan ganda atau esai), isi pertanyaan dan poin. Untuk pilihan ganda, klik bulatan di samping opsi yang benar.', 40)>
            @csrf
            <div class="card-head"><h3 class="card-title flex items-center gap-2"><x-heroicon-o-plus-circle class="size-5 text-primary-500"/> {{ __('Tambah soal') }}</h3></div>
            <div class="p-5">@include('exams._question_fields', ['q' => null])</div>
            <div class="flex justify-end border-t border-line px-5 py-3"><button class="btn-primary">{{ __('Tambah soal') }}</button></div>
        </form>
    </section>

    <aside class="space-y-4">
        <form method="post" action="{{ route('exams.update', $exam) }}" class="card-flush">
            @csrf @method('put')
            <div class="card-head"><h2 class="card-title">{{ __('Pengaturan') }}</h2></div>
            <div class="space-y-4 p-5">@include('exams._settings')</div>
            <div class="flex justify-end border-t border-line px-5 py-3"><button class="btn-primary">{{ __('Simpan pengaturan') }}</button></div>
        </form>
        <form method="post" action="{{ route('exams.destroy', $exam) }}" data-confirm="{{ __('Hapus ujian beserta semua hasil & foto?') }}" class="text-right">
            @csrf @method('delete')<button class="btn-ghost text-error"><x-heroicon-o-trash class="size-4"/> {{ __('Hapus ujian') }}</button>
        </form>
    </aside>
</div>

<dialog id="dlg-import" class="dialog" @if(session('import_failed')) data-autoopen @endif>
    <form method="post" action="{{ route('questions.import', $exam) }}" enctype="multipart/form-data">
        @csrf
        <div class="card-head"><h2 class="card-title">{{ __('Impor soal') }}</h2><button type="button" data-close class="icon-btn"><x-heroicon-o-x-mark class="size-5"/></button></div>
        <div class="space-y-4 p-5">
            <div class="alert alert-info">
                <x-heroicon-o-information-circle class="mt-0.5 size-5 shrink-0"/>
                <div>{!! __('Gunakan template Excel: kolom :cols. Format .xlsx atau .csv.', ['cols' => '<code>tipe, pertanyaan, opsi_a–opsi_e, kunci, poin</code>']) !!}
                    <a href="{{ route('questions.template') }}" class="link mt-1 flex items-center gap-1"><x-heroicon-o-document-arrow-down class="size-4"/> {{ __('Unduh template-soal.xlsx') }}</a></div>
            </div>
            <label class="flex cursor-pointer flex-col items-center gap-2 rounded-lg border-2 border-dashed border-[#d9d9d9] px-4 py-8 text-center transition hover:border-primary-400">
                <x-heroicon-o-cloud-arrow-up class="size-9 text-primary-500"/>
                <span id="imp-name" class="text-sm font-medium">{{ __('Klik untuk memilih file') }}</span>
                <span class="text-xs text-muted">{{ __('.xlsx, .xls, .csv · maks 5 MB') }}</span>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="sr-only" data-filename="imp-name">
            </label>
            <div>
                <span class="label">{{ __('Mode') }}</span>
                <div class="space-y-1.5 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="mode" value="tambah" checked class="accent-primary-500"> {{ __('Tambahkan ke soal yang ada') }}</label>
                    <label class="flex items-center gap-2"><input type="radio" name="mode" value="ganti" class="accent-primary-500"> {{ __('Ganti semua soal yang ada') }}</label>
                </div>
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3"><button type="button" data-close class="btn">{{ __('Batal') }}</button><button class="btn-primary">{{ __('Impor') }}</button></div>
    </form>
</dialog>
@endsection
