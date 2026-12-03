@extends('layouts.app', ['title' => $classroom->name])
@section('content')
@php($isGuru = auth()->user()->isGuru())

<x-page-header :title="$classroom->name" hide-title :crumbs="[__('Kelas') => route('classrooms.index'), $classroom->name => null]"/>

@include('partials.class-tabs', ['active' => $tab])

@if ($tab === 'ujian')
    <div class="card-flush">
        <div class="card-head">
            <h3 class="card-title">{{ __('Ujian') }}</h3>
            @if ($isGuru)<a href="{{ route('exams.create', $classroom) }}" @tour('Buat ujian', 'Buat ujian baru: atur durasi, jadwal, batas pelanggaran, interval foto, lalu tambahkan soal.', 30) class="btn-primary btn-sm"><x-heroicon-m-plus class="size-4"/> {{ __('Buat ujian') }}</a>@endif
        </div>
        @forelse ($exams as $exam)
            <div class="flex flex-wrap items-center gap-4 border-b border-line px-5 py-4 last:border-0">
                <div class="icon-tile bg-error-bg text-error"><x-heroicon-o-shield-check class="size-5"/></div>
                <div class="min-w-0 flex-1">
                    <div class="font-medium">{{ $exam->title }}</div>
                    <div class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-muted">
                        <span>{{ __(':n soal', ['n' => $exam->questions_count]) }}</span><span>{{ __(':n menit', ['n' => $exam->duration_minutes]) }}</span>
                        @if ($exam->opens_at)<span>{{ __('Buka :time', ['time' => $exam->opens_at->translatedFormat('d M H:i')]) }}</span>@endif
                        @if ($exam->closes_at)<span>{{ __('Tutup :time', ['time' => $exam->closes_at->translatedFormat('d M H:i')]) }}</span>@endif
                    </div>
                </div>
                <span @if($loop->first) @tour('Status ujian', 'Draf (belum terbit), Akan datang, Dibuka, atau Ditutup sesuai jadwal.', 29) @endif class="chip {{ ['open' => 'chip-success', 'draft' => 'chip-default', 'upcoming' => 'chip-primary', 'closed' => 'chip-error'][$exam->statusKey()] }}">{{ $exam->statusLabel() }}</span>
                @if ($isGuru)
                    <a href="{{ route('exams.edit', $exam) }}" @if($loop->first) @tour('Kelola ujian', 'Edit pengaturan dan soal, impor/ekspor soal, serta terbitkan ujian.', 31) @endif class="btn btn-sm"><x-heroicon-o-pencil-square class="size-4"/> {{ __('Kelola') }}</a>
                    <a href="{{ route('results.index', $exam) }}" @if($loop->first) @tour('Hasil ujian', 'Lihat nilai tiap siswa, jumlah pelanggaran, foto pengawasan, dan nilai esai.', 32) @endif class="btn btn-sm"><x-heroicon-o-chart-bar class="size-4"/> {{ __('Hasil') }}</a>
                @else
                    <a href="{{ route('take.show', $exam) }}" @if($loop->first) @tour('Buka ujian', 'Buka halaman ujian. Kamu wajib menyalakan kamera dan ujian berjalan dalam layar penuh.', 30) @endif class="btn-primary btn-sm">{{ __('Buka') }}</a>
                @endif
            </div>
        @empty
            <x-empty icon="shield-check" :title="__('Belum ada ujian')" :text="$isGuru ? __('Buat ujian, tambahkan soal (atau impor dari Excel), lalu terbitkan.') : __('Ujian dari guru akan muncul di sini.')"/>
        @endforelse
    </div>
@else
    <div class="grid gap-6 lg:grid-cols-[1fr_280px]">
        <div class="space-y-4">
            @if ($isGuru)
                <details class="card-flush group" @if($errors->any()) open @endif @tour('Buat postingan', 'Klik untuk membagikan materi atau membuat tugas: tulis judul & instruksi, lampirkan file atau tautan, dan atur tenggat untuk tugas.', 30)>
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4">
                        <x-avatar :user="auth()->user()"/>
                        <span class="flex-1 text-muted">{{ __('Bagikan materi atau buat tugas untuk kelas…') }}</span>
                        <span class="btn-primary btn-sm"><x-heroicon-m-plus class="size-4"/> {{ __('Buat') }}</span>
                    </summary>
                    <form method="post" action="{{ route('posts.store', $classroom) }}" enctype="multipart/form-data" class="space-y-4 border-t border-line p-5">
                        @csrf
                        @php($defType = old('type', $tab === 'tugas' ? 'tugas' : 'materi'))
                        <div class="inline-flex rounded-md border border-[#d9d9d9] p-0.5">
                            @foreach (['materi' => __('Materi'), 'tugas' => __('Tugas')] as $v => $l)
                                <label class="cursor-pointer rounded px-4 py-1.5 text-sm has-checked:bg-primary-500 has-checked:text-white">
                                    <input type="radio" name="type" value="{{ $v }}" class="sr-only" @checked($defType === $v) onchange="document.getElementById('tugas-fields').hidden = this.value !== 'tugas'"> {{ $l }}
                                </label>
                            @endforeach
                        </div>
                        <x-field :label="__('Judul')" name="title" required/>
                        <x-field :label="__('Isi / instruksi')" name="body" type="textarea" rows="4"/>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">{{ __('Lampiran') }}</label>
                                <label class="input flex cursor-pointer items-center gap-2 text-muted"><x-heroicon-o-paper-clip class="size-4"/><span id="att-name" class="truncate">{{ __('Pilih file (maks 20 MB)') }}</span><input type="file" name="attachment" class="sr-only" data-filename="att-name"></label>
                                <p class="help">{{ __('Gambar otomatis dikonversi ke WebP.') }}</p>
                            </div>
                            <x-field :label="__('Tautan (opsional)')" name="link" type="url" placeholder="https://"/>
                        </div>
                        <div id="tugas-fields" class="grid gap-4 sm:grid-cols-2" @if($defType !== 'tugas') hidden @endif>
                            <x-field :label="__('Tenggat')" name="due_at" type="datetime-local"/>
                            <x-field :label="__('Nilai maksimal')" name="max_score" type="number" min="1" value="100"/>
                        </div>
                        <div class="flex justify-end"><button class="btn-primary"><x-heroicon-o-paper-airplane class="size-4"/> {{ __('Posting') }}</button></div>
                    </form>
                </details>
            @endif

            @php($list = $tab === 'forum' ? $posts->concat($exams)->sortByDesc('created_at')->values() : $posts->where('type', $tab))
            @php($inbox = \App\Support\Inbox::for(auth()->user()))
            @php($unreadIds = array_flip($inbox->unreadPostIds()))
            @php($newComments = $inbox->unreadComments())
            @forelse ($list as $post)
                @if ($post instanceof \App\Models\Exam)
                    @php($exam = $post)
                    @php($att = $myAttempts->get($exam->id))
                    <a href="{{ $isGuru ? route('exams.edit', $exam) : ($att?->submitted_at ? route('take.result', $exam) : route('take.show', $exam)) }}" @if($exam->is($list->first(fn ($x) => $x instanceof \App\Models\Exam))) @tour('Ujian di stream', 'Ujian juga muncul di Forum bersama materi dan tugas, lengkap dengan status dan jadwalnya.', 41) @endif class="card flex items-start gap-4 transition hover:border-primary-300 hover:shadow-pop">
                        <div class="icon-tile bg-error-bg text-error"><x-heroicon-o-shield-check class="size-5"/></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ $exam->title }}</span>
                                <span class="chip chip-error">{{ __('Ujian') }}</span>
                                <span class="chip {{ ['open' => 'chip-success', 'draft' => 'chip-default', 'upcoming' => 'chip-primary', 'closed' => 'chip-default'][$exam->statusKey()] }}">{{ $exam->statusLabel() }}</span>
                                @unless ($isGuru)
                                    @if ($att?->submitted_at)<span class="chip chip-success"><x-heroicon-m-check class="size-3.5"/> {{ __('Sudah dikerjakan') }}</span>
                                    @elseif ($exam->isOpen())<span class="chip chip-warning">{{ __('Belum dikerjakan') }}</span>@endif
                                @endunless
                            </div>
                            <div class="mt-0.5 text-xs text-muted">{{ $classroom->teacher->name }} · {{ $exam->created_at->translatedFormat('d M Y H:i') }} · {{ __(':n soal', ['n' => $exam->questions_count]) }} · {{ __(':n menit', ['n' => $exam->duration_minutes]) }}@if ($exam->closes_at) · {{ __('Tutup :time', ['time' => $exam->closes_at->translatedFormat('d M H:i')]) }}@endif</div>
                            @if ($exam->description)<p class="mt-2 line-clamp-2 text-sm text-[#595959]">{{ $exam->description }}</p>@endif
                        </div>
                    </a>
                    @continue
                @endif
                <a href="{{ route('posts.show', [$classroom, $post]) }}" @if($post->is($list->first(fn ($x) => $x instanceof \App\Models\Post))) @tour('Postingan', 'Materi (biru) atau tugas (kuning). Klik untuk membuka detail, lampiran, komentar, dan pengumpulan.', 40) @endif class="card flex items-start gap-4 transition hover:border-primary-300 hover:shadow-pop">
                    <div class="icon-tile {{ $post->isTugas() ? 'bg-warning-bg text-[#d48806]' : 'bg-primary-50 text-primary-500' }}">
                        @if ($post->isTugas())<x-heroicon-o-clipboard-document-list class="size-5"/>@else<x-heroicon-o-book-open class="size-5"/>@endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $post->title }}</span>
                            <span class="chip {{ $post->isTugas() ? 'chip-warning' : 'chip-primary' }}">{{ __(ucfirst($post->type)) }}</span>
                            @isset($unreadIds[$post->id])<span class="chip chip-error"><span class="size-1.5 rounded-full bg-current"></span> {{ __('Baru') }}</span>@endisset
                        </div>
                        <div class="mt-0.5 text-xs text-muted">{{ $post->author->name }} · {{ $post->created_at->translatedFormat('d M Y H:i') }}@if ($post->due_at) · {{ __('Tenggat :time', ['time' => $post->due_at->translatedFormat('d M H:i')]) }}@endif</div>
                        @if ($post->body)<p class="mt-2 line-clamp-2 text-sm text-[#595959]">{{ $post->body }}</p>@endif
                    </div>
                    <div class="flex shrink-0 items-center gap-3 text-xs text-muted">
                        @if ($post->attachment_path)<x-heroicon-o-paper-clip class="size-4"/>@endif
                        @if ($post->comments_count)
                            <span class="flex items-center gap-1 {{ isset($newComments[$post->id]) ? 'font-semibold text-primary-500' : '' }}" title="{{ __('Diskusi') }}"><x-heroicon-o-chat-bubble-left-right class="size-4"/> {{ $post->comments_count }}@isset($newComments[$post->id])<span class="rounded-full bg-primary-500 px-1.5 text-[10px] leading-4 text-white">+{{ $newComments[$post->id] }}</span>@endisset</span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="card"><x-empty icon="inbox" :title="__('Belum ada postingan')" :text="$isGuru ? __('Bagikan materi atau buat tugas pertama.') : __('Materi dan tugas dari guru akan muncul di sini.')"/></div>
            @endforelse
        </div>

        <aside class="space-y-4">
            <div class="card" @tour('Mendatang', 'Tugas dengan tenggat terdekat di kelas ini.', 50)>
                <h3 class="mb-3 text-sm font-semibold">{{ __('Mendatang') }}</h3>
                @php($upcoming = $posts->filter(fn ($p) => $p->due_at && $p->due_at->isFuture())->sortBy('due_at')->take(5))
                @forelse ($upcoming as $p)
                    <a href="{{ route('posts.show', [$classroom, $p]) }}" class="block border-b border-line py-2 text-sm last:border-0 hover:text-primary-500">
                        <div class="truncate">{{ $p->title }}</div>
                        <div class="text-xs text-muted">{{ $p->due_at->translatedFormat('l, d M H:i') }}</div>
                    </a>
                @empty
                    <p class="text-sm text-muted">{{ __('Tidak ada tenggat dalam waktu dekat.') }}</p>
                @endforelse
            </div>
            @unless ($isGuru)
                <form method="post" action="{{ route('classrooms.leave', $classroom) }}" data-confirm="{{ __('Keluar dari kelas ini?') }}" class="text-center">
                    @csrf<button class="text-xs text-muted hover:text-error">{{ __('Keluar dari kelas') }}</button>
                </form>
            @endunless
        </aside>
    </div>
@endif


@endsection
