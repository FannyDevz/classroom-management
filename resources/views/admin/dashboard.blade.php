@extends('layouts.app', ['title' => __('Super admin')])
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div @tour('Dashboard admin', 'Ringkasan seluruh sistem: pengguna, kelas, ujian, dan penyimpanan.', 10)>
        <h1 class="text-xl font-semibold">{{ __('Halo, :name', ['name' => auth()->user()->name]) }} 👋</h1>
        <p class="text-sm text-muted">{{ __('Ringkasan seluruh sistem RuangKelas.') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index', ['tambah' => 1]) }}" class="btn-primary btn-sm"><x-heroicon-m-user-plus class="size-4"/> {{ __('Tambah pengguna') }}</a>
        <a href="{{ route('admin.settings') }}" class="btn btn-sm"><x-heroicon-o-cog-6-tooth class="size-4"/> {{ __('Pengaturan sistem') }}</a>
    </div>
</div>

<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" @tour('Ringkasan sistem', 'Jumlah pengguna per peran, kelas, ujian yang sedang dibuka, dan total ukuran berkas.', 20)>
    @foreach ($stats as $st)
        <x-stat :label="$st['label']" :value="$st['value']" :icon="$st['icon']" :hint="$st['hint']"/>
    @endforeach
</div>

@if ($suspended || $unverified)
    <div class="mb-6 flex flex-wrap gap-3">
        @if ($unverified)<a href="{{ route('admin.users.index', ['status' => 'belum_verifikasi']) }}" class="alert alert-warning flex-1 hover:brightness-95"><x-heroicon-o-envelope class="mt-0.5 size-5 shrink-0"/><span>{{ __(':n akun belum verifikasi email.', ['n' => $unverified]) }}</span></a>@endif
        @if ($suspended)<a href="{{ route('admin.users.index', ['status' => 'nonaktif']) }}" class="alert alert-error flex-1 hover:brightness-95"><x-heroicon-o-no-symbol class="mt-0.5 size-5 shrink-0"/><span>{{ __(':n akun dinonaktifkan.', ['n' => $suspended]) }}</span></a>@endif
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-3">
    <section class="card xl:col-span-2" @tour('Aktivitas 14 hari', 'Pendaftar baru dan ujian yang dimulai per hari selama dua minggu terakhir.', 30)>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="card-title">{{ __('Aktivitas 14 hari terakhir') }}</h2>
            <div class="flex gap-4 text-xs text-muted">
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-primary-500"></span> {{ __('Pendaftar baru') }}</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#13c2c2]"></span> {{ __('Ujian dimulai') }}</span>
            </div>
        </div>
        @php($max = max(1, $chart->max('users'), $chart->max('attempts')))
        <div class="flex h-48 items-end gap-1 sm:gap-2">
            @foreach ($chart as $d)
                <div class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $d['label'] }}: {{ $d['users'] }} · {{ $d['attempts'] }}">
                    <div class="flex h-full w-full items-end justify-center gap-0.5">
                        <div class="w-1/2 max-w-3 rounded-t bg-primary-500 transition group-hover:opacity-80" style="height: {{ max(2, $d['users'] / $max * 100) }}%"></div>
                        <div class="w-1/2 max-w-3 rounded-t bg-[#13c2c2] transition group-hover:opacity-80" style="height: {{ max(2, $d['attempts'] / $max * 100) }}%"></div>
                    </div>
                    <span class="hidden text-[10px] whitespace-nowrap text-muted sm:block">{{ \Illuminate\Support\Str::before($d['label'], ' ') }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card-flush" @tour('Pengguna terbaru', 'Akun yang baru mendaftar atau dibuat. Klik untuk mengelola di halaman Pengguna.', 40)>
        <div class="card-head"><h2 class="card-title">{{ __('Pengguna terbaru') }}</h2><a href="{{ route('admin.users.index') }}" class="link text-sm">{{ __('Lihat semua') }}</a></div>
        @foreach ($recentUsers as $u)
            <a href="{{ route('admin.users.index', ['q' => $u->email]) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-0 hover:bg-[#fafafa]">
                <x-avatar :user="$u" size="size-8" text="text-xs"/>
                <div class="min-w-0 flex-1"><div class="truncate text-sm font-medium">{{ $u->name }}</div><div class="truncate text-xs text-muted">{{ $u->email }}</div></div>
                <span class="chip {{ ['admin' => 'chip-error', 'guru' => 'chip-primary', 'siswa' => 'chip-default'][$u->role] ?? 'chip-default' }}">{{ __(ucfirst($u->role)) }}</span>
            </a>
        @endforeach
    </section>
</div>

<section class="card-flush mt-6" @tour('Pelanggaran terbaru', 'Percobaan ujian terbaru yang memiliki pelanggaran, di semua kelas.', 50)>
    <div class="card-head"><h2 class="card-title">{{ __('Pelanggaran ujian terbaru') }}</h2><a href="{{ route('admin.exams.index') }}" class="link text-sm">{{ __('Semua ujian') }}</a></div>
    @forelse ($recentAttempts as $a)
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 last:border-0">
            <x-avatar :user="$a->student" size="size-8" text="text-xs"/>
            <div class="min-w-0 flex-1"><div class="truncate text-sm font-medium">{{ $a->student->name }}</div><div class="truncate text-xs text-muted">{{ $a->exam->title }} · {{ $a->exam->classroom->name }}</div></div>
            <span class="chip {{ $a->violations >= $a->exam->max_warnings ? 'chip-error' : 'chip-warning' }}"><x-heroicon-m-exclamation-triangle class="size-3.5"/> {{ $a->violations }}/{{ $a->exam->max_warnings }}</span>
            <span class="text-xs text-muted">{{ $a->updated_at->diffForHumans() }}</span>
        </div>
    @empty
        <x-empty icon="shield-check" :title="__('Belum ada pelanggaran')"/>
    @endforelse
</section>
@endsection
