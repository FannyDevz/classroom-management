@extends('layouts.app', ['title' => $post->title])
@section('content')
@php($isGuru = auth()->user()->isGuru())
@php($isImage = $post->attachment_path && str_ends_with($post->attachment_path, '.webp'))
<x-page-header :title="$post->title" :crumbs="[$classroom->name => route('classrooms.show', $classroom), __(ucfirst($post->type)) => route('classrooms.show', [$classroom, 'tab' => $post->type]), \Illuminate\Support\Str::limit($post->title, 30) => null]">
    @if ($isGuru)
        <x-slot:actions>
            <form method="post" action="{{ route('posts.destroy', [$classroom, $post]) }}" data-confirm="{{ __('Hapus postingan ini beserta semua pengumpulan?') }}">@csrf @method('delete')<button class="btn" @tour('Hapus postingan', 'Menghapus postingan ini beserta semua pengumpulan siswa.', 90)><x-heroicon-o-trash class="size-4"/> {{ __('Hapus') }}</button></form>
        </x-slot:actions>
    @endif
</x-page-header>

<div class="grid items-start gap-6 {{ $post->isTugas() ? 'lg:grid-cols-[minmax(0,1fr)_340px]' : '' }}">
    <div class="contents lg:block lg:min-w-0 lg:space-y-6">
    <article class="card order-1" @tour($post->isTugas() ? 'Detail tugas' : 'Detail materi', $post->isTugas() ? 'Instruksi tugas, poin maksimal, tenggat, serta lampiran atau tautan dari guru.' : 'Isi materi beserta lampiran atau tautan. Gambar bisa diklik untuk diperbesar.', 10)>
        <div class="mb-5 flex flex-wrap items-center gap-3 border-b border-line pb-5">
            <div class="icon-tile {{ $post->isTugas() ? 'bg-warning-bg text-[#d48806]' : 'bg-primary-50 text-primary-500' }}">
                @if ($post->isTugas())<x-heroicon-o-clipboard-document-list class="size-5"/>@else<x-heroicon-o-book-open class="size-5"/>@endif
            </div>
            <div class="flex-1">
                <div class="text-sm">{{ $post->author->name }}</div>
                <div class="text-xs text-muted">{{ $post->created_at->translatedFormat('d M Y H:i') }}</div>
            </div>
            @if ($post->isTugas())
                <span class="chip chip-primary">{{ __(':n poin', ['n' => $post->max_score]) }}</span>
                @if ($post->due_at)<span class="chip {{ $post->due_at->isPast() ? 'chip-error' : 'chip-warning' }}"><x-heroicon-m-clock class="size-3.5"/> {{ $post->due_at->translatedFormat('l, d M Y H:i') }}</span>@endif
            @endif
        </div>
        @if ($post->body)<div class="leading-relaxed whitespace-pre-line">{{ $post->body }}</div>@endif
        @if ($isImage)
            <a href="{{ route('files.post', [$post, 'inline' => 1]) }}" target="_blank"><img src="{{ route('files.post', [$post, 'inline' => 1]) }}" alt="" class="mt-5 max-h-[480px] rounded-lg border border-line"></a>
        @endif
        @if ($post->attachment_path || $post->link)
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @if ($post->attachment_path)
                    <a href="{{ route('files.post', $post) }}" class="flex items-center gap-3 rounded-lg border border-line p-3 hover:border-primary-400">
                        <div class="icon-tile bg-primary-50 text-primary-500"><x-heroicon-o-document-arrow-down class="size-5"/></div>
                        <div class="min-w-0"><div class="truncate text-sm font-medium">{{ $post->attachment_name }}</div><div class="text-xs text-muted">{{ __('Unduh lampiran') }}</div></div>
                    </a>
                @endif
                @if ($post->link)
                    <a href="{{ $post->link }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg border border-line p-3 hover:border-primary-400">
                        <div class="icon-tile bg-primary-50 text-primary-500"><x-heroicon-o-link class="size-5"/></div>
                        <div class="min-w-0"><div class="truncate text-sm font-medium">{{ parse_url($post->link, PHP_URL_HOST) }}</div><div class="truncate text-xs text-muted">{{ $post->link }}</div></div>
                    </a>
                @endif
            </div>
        @endif
    </article>

@if ($post->isTugas() && $isGuru)
    <section id="pengumpulan" class="card-flush order-3 scroll-mt-20" @tour('Pengumpulan siswa', 'Status pengumpulan tiap siswa. Isi nilai dan komentar di bawah jawaban, lalu klik Simpan.', 20)>
        <div class="card-head">
            <h2 class="card-title">{{ __('Pengumpulan siswa') }}</h2>
            <span class="chip chip-primary">{{ __(':done/:total diserahkan', ['done' => $submissions->whereNotNull('submitted_at')->count(), 'total' => $students->count()]) }}</span>
        </div>
        @forelse ($students as $s)
            @php($sub = $submissions->get($s->id))
            <div class="border-b border-line px-5 py-4 last:border-0">
                <div class="flex flex-wrap items-center gap-3">
                    <x-avatar :user="$s" size="size-8" text="text-xs"/>
                    <div class="flex-1 font-medium">{{ $s->name }}</div>
                    @if ($sub?->submitted_at)
                        <span class="chip {{ $sub->isLate() ? 'chip-warning' : 'chip-success' }}">{{ $sub->isLate() ? __('Terlambat') : __('Diserahkan') }} · {{ $sub->submitted_at->translatedFormat('d M H:i') }}</span>
                        @if ($sub->score !== null)<span class="chip chip-primary">{{ $sub->score }}/{{ $post->max_score }}</span>@endif
                    @else
                        <span class="chip chip-default">{{ __('Belum') }}</span>
                    @endif
                </div>
                @if ($sub?->submitted_at)
                    <div class="mt-3 sm:pl-11">
                        @if ($sub->body)<p class="rounded-lg bg-[#fafafa] p-3 text-sm whitespace-pre-line">{{ $sub->body }}</p>@endif
                        @if ($sub->attachment_path)<a href="{{ route('files.submission', $sub) }}" class="link mt-2 inline-flex items-center gap-1.5 text-sm"><x-heroicon-o-paper-clip class="size-4"/> {{ $sub->attachment_name }}</a>@endif
                        <form method="post" action="{{ route('submissions.grade', $sub) }}" class="mt-3 grid grid-cols-[5.5rem_minmax(0,1fr)] items-end gap-3 sm:flex sm:flex-wrap">
                            @csrf @method('put')
                            <div><label class="label">{{ __('Nilai') }}</label><input name="score" type="number" min="0" max="{{ $post->max_score }}" value="{{ $sub->score }}" required class="input w-full sm:w-24"></div>
                            <div class="min-w-0 sm:min-w-48 sm:flex-1"><label class="label">{{ __('Komentar') }}</label><input name="feedback" value="{{ $sub->feedback }}" class="input" placeholder="{{ __('Opsional') }}"></div>
                            <button class="btn-primary col-span-2 sm:col-auto">{{ __('Simpan') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <x-empty icon="users" :title="__('Belum ada siswa')"/>
        @endforelse
    </section>
@endif

    {{-- Diskusi --}}
    <section id="diskusi" class="card-flush order-4 scroll-mt-20" @tour('Diskusi', 'Tanya jawab tentang postingan ini dengan guru dan teman sekelas. Komentar baru yang belum kamu baca ditandai biru dan muncul di notifikasi.', 30)>
        <div class="card-head">
            <h2 class="card-title flex items-center gap-2"><x-heroicon-o-chat-bubble-left-right class="size-5 text-primary-500"/> {{ __('Diskusi') }}</h2>
            <span class="chip chip-default">{{ __(':n komentar', ['n' => $comments->count()]) }}</span>
        </div>
        @forelse ($comments as $c)
            @php($isNew = $c->user_id !== auth()->id() && (! $lastRead || $c->created_at->gt($lastRead)))
            <div id="c{{ $c->id }}" class="group flex gap-3 border-b border-line px-5 py-4 {{ $isNew ? 'bg-primary-50/50' : '' }}">
                <x-avatar :user="$c->author" size="size-9" text="text-xs"/>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span class="text-sm font-medium">{{ $c->author->name }}</span>
                        @if ($c->user_id === $classroom->teacher_id)<span class="chip chip-primary">{{ __('Guru') }}</span>@endif
                        <span class="text-xs text-muted" title="{{ $c->created_at->translatedFormat('d M Y H:i') }}">{{ $c->created_at->diffForHumans() }}</span>
                        @if ($isNew)<span class="chip chip-error">{{ __('Baru') }}</span>@endif
                    </div>
                    <p class="mt-1 text-sm leading-relaxed break-words whitespace-pre-line">{{ $c->body }}</p>
                </div>
                @if ($c->user_id === auth()->id() || $classroom->teacher_id === auth()->id())
                    <form method="post" action="{{ route('comments.destroy', $c) }}" data-confirm="{{ __('Hapus komentar ini?') }}" class="opacity-60 transition group-hover:opacity-100">@csrf @method('delete')
                        <button class="icon-btn size-8 text-muted hover:text-error" title="{{ __('Hapus') }}" aria-label="{{ __('Hapus') }}"><x-heroicon-o-trash class="size-4"/></button>
                    </form>
                @endif
            </div>
        @empty
            <p class="border-b border-line px-5 py-6 text-center text-sm text-muted">{{ __('Belum ada diskusi. Mulai dengan bertanya atau berkomentar.') }}</p>
        @endforelse
        <form method="post" action="{{ route('comments.store', [$classroom, $post]) }}" class="flex items-start gap-3 px-5 py-4">
            @csrf
            <x-avatar :user="auth()->user()" size="size-9" text="text-xs"/>
            <div class="min-w-0 flex-1">
                <textarea name="body" rows="2" required maxlength="5000" class="input" placeholder="{{ __('Tulis komentar…') }}"></textarea>
                @error('body')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                <div class="mt-2 flex justify-end"><button class="btn-primary btn-sm"><x-heroicon-o-paper-airplane class="size-4"/> {{ __('Kirim') }}</button></div>
            </div>
        </form>
    </section>
    </div>

    @if ($post->isTugas() && ! $isGuru)
        <aside class="card order-2 h-fit lg:sticky lg:top-[84px]" @tour('Tugas kamu', 'Tulis jawaban dan/atau lampirkan file, lalu klik Serahkan. Selama belum dinilai, pengumpulan masih bisa dibatalkan. Nilai dan komentar guru muncul di sini.', 20)>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title">{{ __('Tugas kamu') }}</h2>
                @if ($mySubmission?->submitted_at)
                    <span class="chip {{ $mySubmission->isLate() ? 'chip-warning' : 'chip-success' }}">{{ $mySubmission->isLate() ? __('Diserahkan terlambat') : __('Diserahkan') }}</span>
                @elseif ($post->due_at && now()->gt($post->due_at))
                    <span class="chip chip-error">{{ __('Lewat tenggat') }}</span>
                @else
                    <span class="chip chip-default">{{ __('Belum diserahkan') }}</span>
                @endif
            </div>
            @if ($mySubmission?->score !== null)
                <div class="mb-4 rounded-lg bg-success-bg p-4">
                    <div class="text-xs text-muted">{{ __('Nilai') }}</div>
                    <div class="text-3xl font-bold text-[#389e0d]">{{ $mySubmission->score }}<span class="text-base font-normal text-muted">/{{ $post->max_score }}</span></div>
                    @if ($mySubmission->feedback)<p class="mt-2 border-t border-[#b7eb8f] pt-2 text-sm whitespace-pre-line">{{ $mySubmission->feedback }}</p>@endif
                </div>
            @endif
            @if ($mySubmission?->submitted_at)
                @if ($mySubmission->body)<p class="mb-3 rounded-lg bg-[#fafafa] p-3 text-sm whitespace-pre-line">{{ $mySubmission->body }}</p>@endif
                @if ($mySubmission->attachment_path)<a href="{{ route('files.submission', $mySubmission) }}" class="link flex items-center gap-1.5 text-sm"><x-heroicon-o-paper-clip class="size-4"/> {{ $mySubmission->attachment_name }}</a>@endif
                @if ($mySubmission->score === null)
                    <form method="post" action="{{ route('submissions.unsubmit', $post) }}" class="mt-4">@csrf @method('delete')<button class="btn w-full">{{ __('Batalkan pengumpulan') }}</button></form>
                @endif
            @else
                <form method="post" action="{{ route('submissions.submit', $post) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <textarea name="body" rows="5" class="input" placeholder="{{ __('Tulis jawaban…') }}">{{ old('body', $mySubmission?->body) }}</textarea>
                    <label class="input flex cursor-pointer items-center gap-2 text-muted"><x-heroicon-o-paper-clip class="size-4"/><span id="sub-name" class="truncate">{{ $mySubmission?->attachment_name ?? __('Lampirkan file') }}</span><input type="file" name="attachment" class="sr-only" data-filename="sub-name"></label>
                    <button class="btn-primary w-full"><x-heroicon-o-paper-airplane class="size-4"/> {{ __('Serahkan') }}</button>
                </form>
            @endif
        </aside>
    @endif
@if ($post->isTugas() && $isGuru)
    @php($done = $submissions->whereNotNull('submitted_at'))
    @php($graded = $done->whereNotNull('score'))
    @php($late = $done->filter->isLate()->count())
    @php($total = max($students->count(), 1))
    <aside class="card order-2 h-fit lg:sticky lg:top-[84px]" @tour('Ringkasan', 'Rekap cepat: berapa siswa sudah menyerahkan, sudah dinilai, terlambat, dan rata-rata nilai.', 18)>
        <h2 class="card-title mb-4">{{ __('Ringkasan') }}</h2>
        <div class="mb-1.5 flex items-baseline justify-between text-sm"><span class="text-muted">{{ __('Diserahkan') }}</span><span><b class="text-lg text-ink">{{ $done->count() }}</b><span class="text-muted">/{{ $students->count() }}</span></span></div>
        <div class="h-2 overflow-hidden rounded-full bg-[#f0f0f0]"><div class="h-full rounded-full bg-primary-500" style="width: {{ round($done->count() / $total * 100) }}%"></div></div>
        <dl class="mt-5 grid grid-cols-3 gap-2 text-center">
            <div class="rounded-lg bg-[#fafafa] p-2.5"><dt class="text-xs text-muted">{{ __('Dinilai') }}</dt><dd class="text-lg font-semibold">{{ $graded->count() }}</dd></div>
            <div class="rounded-lg bg-[#fafafa] p-2.5"><dt class="text-xs text-muted">{{ __('Terlambat') }}</dt><dd class="text-lg font-semibold {{ $late ? 'text-[#d48806]' : '' }}">{{ $late }}</dd></div>
            <div class="rounded-lg bg-[#fafafa] p-2.5"><dt class="text-xs text-muted">{{ __('Rata-rata') }}</dt><dd class="text-lg font-semibold">{{ $graded->count() ? round($graded->avg('score'), 1) : '—' }}</dd></div>
        </dl>
        @if ($done->count() > $graded->count())
            <a href="#pengumpulan" class="btn mt-4 w-full"><x-heroicon-o-pencil-square class="size-4"/> {{ __(':n perlu dinilai', ['n' => $done->count() - $graded->count()]) }}</a>
        @endif
    </aside>
@endif
</div>
@endsection
