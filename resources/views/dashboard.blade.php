@extends('layouts.app', ['title' => __('Dashboard')])
@section('content')
@php($me = auth()->user())
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-semibold" @tour('Dashboard', 'Halaman utama yang merangkum aktivitas di semua kelasmu.', 10)>{{ __('Halo, :name', ['name' => $me->name]) }} 👋</h1>
        <p class="text-sm text-muted">{{ $me->isGuru() ? __('Ringkasan kelas yang kamu ajar.') : __('Ringkasan belajarmu hari ini.') }}</p>
    </div>
</div>

<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" @tour('Ringkasan angka', 'Statistik singkat: jumlah kelas, tugas, ujian, dan hal yang perlu perhatianmu.', 20)>
    @foreach ($stats as $s)
        <x-stat :label="$s['label']" :value="$s['value']" :icon="$s['icon']" :hint="$s['hint']"/>
    @endforeach
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        @if ($me->isGuru())
            <section class="card-flush" @tour('Tugas menunggu penilaian', 'Daftar tugas yang sudah dikumpulkan siswa tapi belum kamu nilai. Klik untuk langsung menilai.', 30)>
                <div class="card-head"><h2 class="card-title">{{ __('Tugas menunggu penilaian') }}</h2></div>
                @forelse ($toGrade as $s)
                    <a href="{{ route('posts.show', [$s->post->classroom_id, $s->post_id]) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-0 hover:bg-[#fafafa]">
                        <x-avatar :user="$s->student"/>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ $s->student->name }}</div>
                            <div class="truncate text-xs text-muted">{{ $s->post->title }} · {{ $s->post->classroom->name }}</div>
                        </div>
                        <div class="text-right text-xs text-muted">{{ $s->submitted_at->diffForHumans() }}@if($s->isLate())<div><span class="chip chip-warning">{{ __('Terlambat') }}</span></div>@endif</div>
                    </a>
                @empty
                    <x-empty icon="check-badge" :title="__('Semua tugas sudah dinilai')" :text="__('Tugas baru yang dikumpulkan siswa akan muncul di sini.')"/>
                @endforelse
            </section>
            <section class="card-flush" @tour('Pelanggaran ujian', 'Siswa yang keluar fullscreen, pindah tab, atau membuka inspect saat ujian. Klik untuk melihat foto dan log lengkapnya.', 40)>
                <div class="card-head"><h2 class="card-title">{{ __('Pelanggaran ujian terbaru') }}</h2></div>
                @forelse ($flagged as $a)
                    <a href="{{ route('results.show', $a) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-0 hover:bg-[#fafafa]">
                        <x-avatar :user="$a->student"/>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ $a->student->name }}</div>
                            <div class="truncate text-xs text-muted">{{ $a->exam->title }} · {{ $a->exam->classroom->name }}</div>
                        </div>
                        <span class="chip {{ $a->violations >= $a->exam->max_warnings ? 'chip-error' : 'chip-warning' }}"><x-heroicon-m-exclamation-triangle class="size-3.5"/> {{ $a->violations }}/{{ $a->exam->max_warnings }}</span>
                    </a>
                @empty
                    <x-empty icon="shield-check" :title="__('Belum ada pelanggaran')" :text="__('Siswa yang keluar fullscreen, pindah tab, atau membuka inspect akan tercatat di sini.')"/>
                @endforelse
            </section>
        @else
            <section class="card-flush" @tour('Ujian aktif', 'Ujian yang sedang dibuka gurumu. Klik Kerjakan untuk memulai; siapkan kamera karena ujian diawasi.', 30)>
                <div class="card-head"><h2 class="card-title">{{ __('Ujian yang bisa dikerjakan') }}</h2></div>
                @forelse ($availableExams as $e)
                    <div class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-0">
                        <div class="icon-tile bg-error-bg text-error"><x-heroicon-o-shield-check class="size-5"/></div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ $e->title }}</div>
                            <div class="truncate text-xs text-muted">{{ $e->classroom->name }} · {{ __(':n menit', ['n' => $e->duration_minutes]) }} @if($e->closes_at)· {{ __('tutup :time', ['time' => $e->closes_at->translatedFormat('d M H:i')]) }}@endif</div>
                        </div>
                        <a href="{{ route('take.show', $e) }}" class="btn-primary btn-sm">{{ __('Kerjakan') }}</a>
                    </div>
                @empty
                    <x-empty icon="shield-check" :title="__('Tidak ada ujian aktif')" :text="__('Ujian yang dibuka gurumu akan muncul di sini.')"/>
                @endforelse
            </section>
            <section class="card-flush" @tour('Tugas belum dikumpulkan', 'Tugas yang masih harus kamu kerjakan, lengkap dengan tenggatnya. Merah berarti sudah lewat.', 40)>
                <div class="card-head"><h2 class="card-title">{{ __('Tugas belum dikumpulkan') }}</h2></div>
                @forelse ($pending->take(8) as $p)
                    <a href="{{ route('posts.show', [$p->classroom_id, $p]) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-0 hover:bg-[#fafafa]">
                        <div class="icon-tile bg-warning-bg text-[#d48806]"><x-heroicon-o-clipboard-document-list class="size-5"/></div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-medium">{{ $p->title }}</div>
                            <div class="truncate text-xs text-muted">{{ $p->classroom->name }}</div>
                        </div>
                        @if ($p->due_at)
                            <span class="chip {{ $p->due_at->isPast() ? 'chip-error' : ($p->due_at->diffInHours(now(), true) < 48 ? 'chip-warning' : 'chip-default') }}">{{ $p->due_at->isPast() ? __('Lewat').' ' : '' }}{{ $p->due_at->translatedFormat('d M H:i') }}</span>
                        @else
                            <span class="chip chip-default">{{ __('Tanpa tenggat') }}</span>
                        @endif
                    </a>
                @empty
                    <x-empty icon="check-badge" :title="__('Semua tugas beres')" :text="__('Mantap! Tidak ada tugas yang tertunda.')"/>
                @endforelse
            </section>
        @endif
    </div>

    <section @tour('Kelas', 'Kelas-kelasmu. Klik kartu kelas untuk membuka forum, tugas, materi, dan ujiannya.', 50)>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="card-title">{{ $me->isGuru() ? __('Kelas terbaru') : __('Kelas kamu') }}</h2>
            <a href="{{ route('classrooms.index') }}" class="link text-sm">{{ __('Lihat semua') }}</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-1">
            @forelse ($classrooms as $c)
                @include('partials.class-card', ['c' => $c])
            @empty
                <div class="card">
                    <x-empty icon="academic-cap" :title="$me->isGuru() ? __('Belum ada kelas') : __('Belum bergabung')" :text="$me->isGuru() ? __('Buat kelas pertama lalu bagikan kodenya ke siswa.') : __('Masukkan kode kelas dari gurumu.')">
                        <button type="button" data-open="{{ $me->isGuru() ? 'dlg-new-class' : 'dlg-join-class' }}" class="btn-primary">{{ $me->isGuru() ? __('Buat kelas') : __('Gabung kelas') }}</button>
                    </x-empty>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
