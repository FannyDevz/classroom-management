<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — {{ __('Kelas online & ujian terawasi') }}</title>
    <meta name="description" content="{{ __('Platform kelas online untuk guru dan siswa: bagikan materi, kumpulkan tugas, dan selenggarakan ujian dengan kamera, fullscreen, dan foto otomatis.') }}">
    <meta name="theme-color" content="#040817">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $code => $l)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ route('locale', $code) }}">
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/landing.js'])
</head>
<body class="landing bg-white text-ink antialiased">
<div id="scroll-progress" class="fixed inset-x-0 top-0 z-[60] h-0.5 origin-left scale-x-0 bg-gradient-to-r from-primary-400 via-cyan-400 to-violet-400"></div>

{{-- ============ NAV ============ --}}
<header id="nav" class="fixed inset-x-0 top-0 z-50 px-3 pt-3 transition-all duration-300 sm:px-5 sm:pt-4">
    <div class="nav-shell mx-auto flex h-14 max-w-6xl items-center gap-3 rounded-2xl border border-white/10 bg-white/[.04] px-3 backdrop-blur-xl transition-all duration-300 sm:gap-6 sm:px-4">
        <a href="{{ route('home') }}" class="shrink-0"><x-logo light class="nav-logo"/></a>
        <nav class="nav-links hidden items-center gap-1 text-sm text-white/70 md:flex">
            <a href="#fitur" class="rounded-lg px-3 py-1.5 transition hover:bg-white/10 hover:text-white">{{ __('Fitur') }}</a>
            <a href="#alur" class="rounded-lg px-3 py-1.5 transition hover:bg-white/10 hover:text-white">{{ __('Ujian terawasi') }}</a>
            <a href="#peran" class="rounded-lg px-3 py-1.5 transition hover:bg-white/10 hover:text-white">{{ __('Guru & siswa') }}</a>
            <a href="#faq" class="rounded-lg px-3 py-1.5 transition hover:bg-white/10 hover:text-white">FAQ</a>
        </nav>
        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <div class="nav-lang"><x-lang-switch dark id="nav"/></div>
            @auth
                <a href="{{ route('dashboard') }}" class="lp-btn-primary h-9 px-4 text-sm">{{ __('Dashboard') }} <x-heroicon-m-arrow-right class="size-4"/></a>
            @else
                <a href="{{ route('login') }}" class="nav-login whitespace-nowrap rounded-lg px-2 py-1.5 text-sm font-medium text-white/80 transition hover:text-white sm:px-3">{{ __('Masuk') }}</a>
                <a href="{{ route('register') }}" class="lp-btn-primary h-9 shrink-0 px-3 text-sm whitespace-nowrap sm:px-4">{{ __('Daftar') }}</a>
            @endauth
        </div>
    </div>
</header>

{{-- ============ HERO ============ --}}
<section class="hero relative isolate overflow-hidden bg-[#040817] text-white">
    <div class="hero-grid pointer-events-none absolute inset-0 -z-10"></div>
    <div class="orb orb-a pointer-events-none absolute -top-40 left-1/2 -z-10 size-[720px] -translate-x-1/2 rounded-full"></div>
    <div class="orb orb-b pointer-events-none absolute top-1/3 -right-40 -z-10 size-[460px] rounded-full"></div>
    <div class="orb orb-c pointer-events-none absolute bottom-0 -left-40 -z-10 size-[420px] rounded-full"></div>

    <div class="mx-auto max-w-6xl px-5 pt-32 pb-10 sm:pt-40 lg:pb-24">
        <div class="mx-auto max-w-3xl text-center">
            <a href="#alur" data-reveal class="group inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 py-1 pr-3 pl-1 text-xs text-white/80 backdrop-blur transition hover:border-white/20 sm:text-sm">
                <span class="rounded-full bg-primary-500 px-2 py-0.5 text-[11px] font-semibold text-white">{{ __('Baru') }}</span>
                {{ __('Ujian dengan kamera & deteksi kecurangan') }}
                <x-heroicon-m-arrow-right class="size-3.5 transition group-hover:translate-x-0.5"/>
            </a>
            <h1 data-reveal style="--d:.08s" class="font-display mt-6 text-white text-[40px] leading-[1.05] font-extrabold tracking-tight sm:text-6xl lg:text-7xl">
                {{ __('Satu ruang untuk') }}<br>
                <span class="word-rotator relative inline-flex h-[1.1em] overflow-hidden align-bottom" aria-live="polite">
                    @foreach ([__('materi.'), __('tugas.'), __('ujian jujur.'), __('kelasmu.')] as $i => $w)
                        <span class="word text-gradient {{ $i === 0 ? 'is-active' : '' }}">{{ $w }}</span>
                    @endforeach
                    <span class="invisible">{{ __('ujian jujur.') }}</span>
                </span>
            </h1>
            <p data-reveal style="--d:.16s" class="mx-auto mt-6 max-w-xl text-base text-white/65 sm:text-lg">
                {{ __('Guru membuat kelas dan membagikan kode. Siswa bergabung, belajar, mengumpulkan tugas, dan mengerjakan ujian yang diawasi kamera — semuanya dari browser.') }}
            </p>
            <div data-reveal style="--d:.24s" class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('register', ['role' => 'guru']) }}" class="lp-btn-primary magnetic h-12 w-full px-7 text-base sm:w-auto">{{ __('Mulai sebagai guru') }} <x-heroicon-m-arrow-right class="size-4"/></a>
                <a href="{{ route('register') }}" class="lp-btn-ghost magnetic h-12 w-full px-7 text-base sm:w-auto">{{ __('Saya siswa') }}</a>
            </div>
            <p data-reveal style="--d:.3s" class="mt-5 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs text-white/45 sm:text-sm">
                <span class="flex items-center gap-1.5"><x-heroicon-s-check-circle class="size-4 text-emerald-400"/> {{ __('Gratis') }}</span>
                <span class="flex items-center gap-1.5"><x-heroicon-s-check-circle class="size-4 text-emerald-400"/> {{ __('Tanpa instalasi') }}</span>
                <span class="flex items-center gap-1.5"><x-heroicon-s-check-circle class="size-4 text-emerald-400"/> {{ __('Bisa di HP') }}</span>
            </p>
        </div>

        {{-- Panggung mockup 3D --}}
        <div data-reveal style="--d:.35s" class="hero-stage-wrap relative mx-auto mt-16 max-w-5xl sm:mt-20">
            <div class="hero-stage relative">
                <div class="stage-glow pointer-events-none absolute -inset-x-10 -top-10 bottom-0 -z-10 rounded-[40px]"></div>

                {{-- jendela ujian --}}
                <div class="window relative overflow-hidden rounded-2xl border border-white/10 bg-[#0b1226]/90 shadow-2xl ring-1 ring-white/5 backdrop-blur">
                    <div class="flex items-center gap-2 border-b border-white/10 px-4 py-3">
                        <span class="size-2.5 rounded-full bg-[#ff5f57]"></span><span class="size-2.5 rounded-full bg-[#febc2e]"></span><span class="size-2.5 rounded-full bg-[#28c840]"></span>
                        <span class="mx-auto hidden rounded-md bg-white/5 px-3 py-1 text-[11px] text-white/40 sm:block">ruangkelas.id / ujian / matematika-uh-1</span>
                        <span class="flex items-center gap-1.5 text-[11px] font-medium text-red-400"><span class="rec-dot size-2 rounded-full bg-red-500"></span> REC</span>
                    </div>
                    <div class="grid gap-0 sm:grid-cols-[1fr_220px]">
                        <div class="p-5 sm:p-7">
                            <div class="mb-4 flex items-center justify-between text-[11px] text-white/40">
                                <span>{{ __('Soal') }} 4 / 20</span>
                                <span class="rounded-md bg-primary-500/15 px-2 py-1 font-mono text-sm font-semibold text-primary-300" data-countdown="1487">24:47</span>
                            </div>
                            <p class="text-sm leading-relaxed text-white/90 sm:text-base">{{ __('Akar-akar dari') }} x² − 5x + 6 = 0 {{ __('adalah…') }}</p>
                            <div class="mt-4 space-y-2">
                                @foreach (['1 & 6', '2 & 3', '−2 & −3', '−1 & −6'] as $i => $o)
                                    <div class="mock-opt flex items-center gap-3 rounded-xl border px-3 py-2.5 text-sm {{ $i === 1 ? 'is-picked border-primary-400/60 bg-primary-500/15 text-white' : 'border-white/10 text-white/70' }}" style="--i:{{ $i }}">
                                        <span class="grid size-6 place-items-center rounded-full text-[11px] font-bold {{ $i === 1 ? 'bg-primary-500 text-white' : 'bg-white/10 text-white/60' }}">{{ chr(65 + $i) }}</span>{{ $o }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="hidden border-l border-white/10 p-4 sm:block">
                            <div class="cam relative aspect-[4/3] overflow-hidden rounded-xl bg-gradient-to-br from-[#1b2540] to-[#0d1530]">
                                <svg viewBox="0 0 120 90" class="absolute inset-0 h-full w-full text-white/15" aria-hidden="true"><circle cx="60" cy="38" r="17" fill="currentColor"/><path d="M24 90c4-20 18-30 36-30s32 10 36 30" fill="currentColor"/></svg>
                                <div class="scanline absolute inset-x-0 h-8"></div>
                                <div class="absolute inset-3 rounded-lg border border-dashed border-emerald-400/50"></div>
                                <span class="absolute bottom-2 left-2 rounded bg-black/50 px-1.5 py-0.5 text-[9px] text-emerald-300">{{ __('Wajah terdeteksi') }}</span>
                            </div>
                            <div class="mt-4 text-[11px] text-white/40">{{ __('Foto otomatis') }}</div>
                            <div class="mt-2 grid grid-cols-3 gap-1.5">
                                @for ($i = 0; $i < 6; $i++)
                                    <div class="snap aspect-square rounded-md bg-gradient-to-br from-white/10 to-white/[.03]" style="--i:{{ $i }}"></div>
                                @endfor
                            </div>
                            <div class="mt-4 flex items-center justify-between rounded-lg bg-white/5 px-3 py-2 text-[11px]">
                                <span class="text-white/50">{{ __('Pelanggaran') }}</span><span class="viol-count font-semibold text-amber-300">1 / 3</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- kartu melayang --}}
                <div class="float-card fc-1 absolute -top-6 -left-3 hidden w-60 rounded-2xl border border-white/10 bg-white p-4 text-ink shadow-2xl sm:-left-10 sm:block">
                    <div class="flex items-center gap-3">
                        <div class="grid size-10 place-items-center rounded-xl bg-red-50 text-red-500"><x-heroicon-s-exclamation-triangle class="size-5"/></div>
                        <div><div class="text-sm font-semibold">{{ __('Peringatan 1 dari 3') }}</div><div class="text-xs text-muted">{{ __('Keluar fullscreen · difoto') }}</div></div>
                    </div>
                </div>
                <div class="float-card fc-2 absolute -right-3 bottom-16 hidden w-56 rounded-2xl border border-white/10 bg-white p-4 text-ink shadow-2xl sm:-right-10 sm:block">
                    <div class="text-xs text-muted">{{ __('Nilai otomatis') }}</div>
                    <div class="mt-1 flex items-end gap-2"><span class="font-display text-3xl font-extrabold" data-count="92">0</span><span class="mb-1 text-sm text-muted">/ 100</span></div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#f0f0f0]"><div class="bar h-full rounded-full bg-gradient-to-r from-primary-500 to-cyan-400" style="--w:92%"></div></div>
                </div>
                <div class="float-card fc-3 absolute -bottom-6 left-10 hidden items-center gap-3 rounded-full border border-white/10 bg-white py-2 pr-4 pl-2 text-ink shadow-2xl md:flex">
                    <span class="grid size-8 place-items-center rounded-full bg-emerald-50 text-emerald-600"><x-heroicon-s-check class="size-4"/></span>
                    <span class="text-sm font-medium">{{ __('Jawaban tersimpan otomatis') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- marquee mapel --}}
    <div class="marquee relative border-t border-white/10 py-5">
        <div class="marquee-track flex w-max gap-3">
            @php($subjects = [__('Matematika'), __('Fisika'), __('Kimia'), __('Biologi'), __('Bahasa Indonesia'), __('Bahasa Inggris'), __('Sejarah'), __('Geografi'), __('Ekonomi'), __('Informatika'), __('PPKn'), __('Seni Budaya')])
            @foreach (array_merge($subjects, $subjects) as $s)
                <span class="rounded-full border border-white/10 bg-white/[.03] px-4 py-1.5 text-sm whitespace-nowrap text-white/55">{{ $s }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ BENTO FITUR ============ --}}
<section id="fitur" class="relative scroll-mt-20 bg-[#fafbff] py-20 sm:py-28">
    <div class="mx-auto max-w-6xl px-5">
        <div class="mx-auto max-w-2xl text-center">
            <span data-reveal class="lp-eyebrow">{{ __('Fitur') }}</span>
            <h2 data-reveal style="--d:.06s" class="font-display mt-3 text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('Semua yang dibutuhkan kelas modern.') }}</h2>
            <p data-reveal style="--d:.12s" class="mt-4 text-[#595959] sm:text-lg">{{ __('Dirancang sederhana untuk siswa, lengkap untuk guru.') }}</p>
        </div>

        <div class="mt-14 grid auto-rows-[minmax(220px,auto)] gap-4 md:grid-cols-6">
            {{-- Ujian terawasi (besar) --}}
            <article data-reveal class="bento spot md:col-span-4 md:row-span-2">
                <div class="relative z-10 max-w-md">
                    <div class="bento-icon bg-red-50 text-red-500"><x-heroicon-o-video-camera class="size-5"/></div>
                    <h3 class="bento-title">{{ __('Ujian terawasi kamera') }}</h3>
                    <p class="bento-text">{{ __('Kamera wajib menyala, mode layar penuh, deteksi pindah tab & inspect element. Setiap pelanggaran difoto, dan pada batasnya jawaban dikumpulkan otomatis.') }}</p>
                </div>
                <div class="relative mt-8 grid gap-3 sm:grid-cols-[1.2fr_1fr]">
                    <div class="overflow-hidden rounded-2xl border border-line bg-white p-3 shadow-sm">
                        <div class="mb-2 flex items-center justify-between text-[11px] text-muted"><span>{{ __('Log aktivitas') }}</span><span class="flex items-center gap-1 text-red-500"><span class="rec-dot size-1.5 rounded-full bg-red-500"></span>live</span></div>
                        <ol class="log-list space-y-1.5 text-xs">
                            @foreach ([['08:00:12', __('Mulai ujian'), 'bg-primary-500'], ['08:14:40', __('Keluar fullscreen'), 'bg-red-500'], ['08:14:41', __('Foto diambil'), 'bg-amber-400'], ['08:21:05', __('Pindah tab'), 'bg-red-500'], ['08:30:00', __('Foto berkala'), 'bg-[#bfbfbf]']] as $i => [$t, $l, $c])
                                <li class="log-item flex items-center gap-2 rounded-lg bg-[#fafafa] px-2 py-1.5" style="--i:{{ $i }}"><span class="size-2 shrink-0 rounded-full {{ $c }}"></span><span class="flex-1">{{ $l }}</span><span class="font-mono text-[10px] text-muted">{{ $t }}</span></li>
                            @endforeach
                        </ol>
                    </div>
                    <div class="grid grid-cols-3 content-start gap-2">
                        @for ($i = 0; $i < 6; $i++)
                            <div class="photo relative aspect-[4/3] overflow-hidden rounded-lg bg-gradient-to-br {{ in_array($i, [1, 3]) ? 'from-red-100 to-red-50 ring-2 ring-red-400' : 'from-[#e9eef8] to-[#f5f7fb]' }}" style="--i:{{ $i }}">
                                <svg viewBox="0 0 40 30" class="absolute inset-0 h-full w-full text-[#c7d2e4]" aria-hidden="true"><circle cx="20" cy="12" r="6" fill="currentColor"/><path d="M8 30c1.5-7 6-10 12-10s10.5 3 12 10" fill="currentColor"/></svg>
                            </div>
                        @endfor
                        <p class="col-span-3 mt-1 text-[11px] text-muted">{{ __('Bingkai merah = foto saat pelanggaran') }}</p>
                    </div>
                </div>
            </article>

            {{-- Kode kelas --}}
            <article data-reveal style="--d:.08s" class="bento spot md:col-span-2">
                <div class="bento-icon bg-primary-50 text-primary-500"><x-heroicon-o-key class="size-5"/></div>
                <h3 class="bento-title">{{ __('Gabung dengan kode') }}</h3>
                <p class="bento-text">{{ __('Bagikan 6 karakter, siswa langsung masuk kelas.') }}</p>
                <div class="code-flip mt-6 flex justify-center gap-1.5" data-code="DEMO01">
                    @foreach (str_split('DEMO01') as $ch)
                        <span class="grid h-12 w-9 place-items-center rounded-lg border border-line bg-white font-mono text-xl font-bold text-primary-600 shadow-sm">{{ $ch }}</span>
                    @endforeach
                </div>
            </article>

            {{-- Acak jawaban --}}
            <article data-reveal style="--d:.12s" class="bento spot md:col-span-2">
                <div class="bento-icon bg-violet-50 text-violet-500"><x-heroicon-o-arrows-right-left class="size-5"/></div>
                <h3 class="bento-title">{{ __('Acak soal & jawaban') }}</h3>
                <p class="bento-text">{{ __('Urutan berbeda untuk setiap siswa.') }}</p>
                <div class="shuffle relative mt-5 h-[136px]">
                    @foreach (['Jakarta', 'Bandung', 'Surabaya', 'Medan'] as $i => $o)
                        <div class="shuffle-item absolute inset-x-0 flex h-[30px] items-center gap-2 rounded-lg border px-2.5 text-xs {{ $i === 0 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-line bg-white' }}" data-i="{{ $i }}" style="top: {{ $i * 35 }}px">
                            <span class="shuffle-letter grid size-5 place-items-center rounded-full bg-[#f5f5f5] text-[10px] font-bold">{{ chr(65 + $i) }}</span> {{ $o }} @if($i === 0)<x-heroicon-m-check class="ml-auto size-3.5"/>@endif
                        </div>
                    @endforeach
                </div>
            </article>

            {{-- Tugas --}}
            <article data-reveal style="--d:.04s" class="bento spot md:col-span-2">
                <div class="bento-icon bg-amber-50 text-amber-500"><x-heroicon-o-clipboard-document-check class="size-5"/></div>
                <h3 class="bento-title">{{ __('Tugas & penilaian') }}</h3>
                <p class="bento-text">{{ __('Tenggat, status terlambat, nilai dan komentar.') }}</p>
                <div class="mt-5 space-y-3">
                    @foreach ([[__('Diserahkan'), 78, 'from-emerald-400 to-emerald-500'], [__('Terlambat'), 12, 'from-amber-300 to-amber-400'], [__('Belum'), 10, 'from-[#d9d9d9] to-[#bfbfbf]']] as [$l, $v, $c])
                        <div>
                            <div class="mb-1 flex justify-between text-[11px]"><span class="text-[#595959]">{{ $l }}</span><span class="font-semibold">{{ $v }}%</span></div>
                            <div class="h-2 overflow-hidden rounded-full bg-[#f0f0f0]"><div class="bar h-full rounded-full bg-gradient-to-r {{ $c }}" style="--w:{{ $v }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            </article>

            {{-- Impor Excel --}}
            <article data-reveal style="--d:.08s" class="bento spot md:col-span-2">
                <div class="bento-icon bg-emerald-50 text-emerald-600"><x-heroicon-o-table-cells class="size-5"/></div>
                <h3 class="bento-title">{{ __('Impor soal dari Excel') }}</h3>
                <p class="bento-text">{{ __('Isi template, unggah, ratusan soal siap.') }}</p>
                <div class="xls mt-5 overflow-hidden rounded-lg border border-line bg-white text-[10px]">
                    <div class="grid grid-cols-[36px_1fr_34px] bg-emerald-600 font-semibold text-white"><span class="px-2 py-1">tipe</span><span class="px-2 py-1">pertanyaan</span><span class="px-2 py-1">kunci</span></div>
                    @foreach ([['pg', 'Ibu kota Indonesia…', 'B'], ['pg', '2 + 2 × 2 = …', 'A'], ['esai', 'Jelaskan fotosintesis…', '—']] as $i => [$a, $b, $c])
                        <div class="xls-row grid grid-cols-[36px_1fr_34px] border-t border-line" style="--i:{{ $i }}"><span class="px-2 py-1 text-muted">{{ $a }}</span><span class="truncate px-2 py-1">{{ $b }}</span><span class="px-2 py-1 font-semibold">{{ $c }}</span></div>
                    @endforeach
                </div>
            </article>

            {{-- WebP --}}
            <article data-reveal style="--d:.12s" class="bento spot md:col-span-2">
                <div class="bento-icon bg-cyan-50 text-cyan-600"><x-heroicon-o-photo class="size-5"/></div>
                <h3 class="bento-title">{{ __('Hemat kuota otomatis') }}</h3>
                <p class="bento-text">{{ __('Gambar & foto dikonversi ke WebP.') }}</p>
                <div class="mt-6 flex items-end justify-between">
                    <div><div class="text-[11px] text-muted line-through">foto.jpg · 2,4 MB</div><div class="font-display text-3xl font-extrabold text-cyan-600"><span data-count="186">0</span> KB</div><div class="text-[11px] text-muted">foto.webp</div></div>
                    <span class="rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700">−92%</span>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- ============ ALUR UJIAN (sticky scroll) ============ --}}
@php($steps = [
    ['video-camera', __('Setuju & nyalakan kamera'), __('Sebelum mulai, siswa membaca peringatan bahwa aktivitasnya direkam, menyetujui, dan menyalakan kamera.')],
    ['arrows-pointing-out', __('Masuk mode layar penuh'), __('Ujian berjalan fullscreen. Klik kanan, salin-tempel, dan shortcut inspect element diblokir.')],
    ['exclamation-triangle', __('Pelanggaran terdeteksi'), __('Keluar fullscreen, pindah tab, atau membuka DevTools memunculkan peringatan dan foto otomatis.')],
    ['paper-airplane', __('Dikumpulkan otomatis'), __('Pada batas peringatan, jawaban terkunci dan dikumpulkan. Guru melihat nilai, galeri foto, dan log lengkap.')],
])
<section id="alur" class="relative scroll-mt-20 bg-white">
    {{-- Desktop: satu layar menempel, langkah berganti mengikuti scroll --}}
    <div class="alur-track hidden lg:block" style="height: {{ count($steps) * 70 + 60 }}vh">
        <div class="sticky top-0 flex h-screen items-center">
            <div class="mx-auto grid w-full max-w-6xl grid-cols-[minmax(0,5fr)_minmax(0,7fr)] items-center gap-14 px-5 pt-16">
                <div>
                    <span class="lp-eyebrow">{{ __('Ujian terawasi') }}</span>
                    <h2 class="font-display mt-3 text-[2.75rem] leading-[1.1] font-extrabold tracking-tight">{{ __('Ujian online yang tetap jujur.') }}</h2>
                    <p class="mt-3 text-[#595959]">{{ __('Empat langkah yang berjalan otomatis tanpa perlu pengawas di ruangan.') }}</p>

                    <ol class="mt-8 space-y-2">
                        @foreach ($steps as $i => [$ic, $t, $d])
                            <li>
                                <button type="button" class="step group relative w-full overflow-hidden rounded-2xl border border-transparent px-4 py-3.5 text-left transition-all duration-500" data-step="{{ $i }}">
                                    <div class="flex items-center gap-3.5">
                                        <span class="step-num grid size-9 shrink-0 place-items-center rounded-xl bg-[#f5f5f5] text-[#8c8c8c] transition-all duration-500"><x-dynamic-component :component="'heroicon-o-'.$ic" class="size-[18px]"/></span>
                                        <span class="font-display text-[17px] font-bold text-[#8c8c8c] transition-colors duration-500 group-[.is-active]:text-ink">{{ $t }}</span>
                                        <span class="ml-auto font-mono text-xs text-[#bfbfbf]">0{{ $i + 1 }}</span>
                                    </div>
                                    <div class="step-body grid transition-[grid-template-rows] duration-500">
                                        <p class="overflow-hidden pl-[50px] text-sm leading-relaxed text-[#595959]"><span class="block pt-2">{{ $d }}</span></p>
                                    </div>
                                    <span class="step-bar absolute bottom-0 left-0 h-0.5 bg-primary-500"></span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="relative">
                    <div class="pointer-events-none absolute -inset-8 rounded-[40px] bg-gradient-to-br from-primary-100/70 via-transparent to-violet-100/60 blur-2xl"></div>
                    <div class="device relative aspect-[4/3] overflow-hidden rounded-[28px] bg-[#0b1226] p-2.5 shadow-[0_30px_80px_-20px_rgba(9,88,217,.35)] ring-1 ring-black/5">
                        <div class="flex items-center gap-1.5 px-2 pb-2.5 pt-0.5">
                            <span class="size-2.5 rounded-full bg-white/15"></span><span class="size-2.5 rounded-full bg-white/15"></span><span class="size-2.5 rounded-full bg-white/15"></span>
                            <span class="mx-auto rounded-md bg-white/5 px-3 py-0.5 font-mono text-[10px] text-white/40">ruangkelas.id/ujian</span>
                        </div>
                        <div class="relative h-[calc(100%-30px)]">
                            @foreach ($steps as $i => $_)
                                <div class="device-panel absolute inset-0 transition-all duration-500 {{ $i === 0 ? 'is-active' : '' }}" data-panel="{{ $i }}">@include('partials.landing-step-panel', ['n' => $i])</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- HP & tablet: kartu bertumpuk --}}
    <div class="mx-auto max-w-2xl px-5 py-20 sm:py-24 lg:hidden">
        <span data-reveal class="lp-eyebrow">{{ __('Ujian terawasi') }}</span>
        <h2 data-reveal style="--d:.06s" class="font-display mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('Ujian online yang tetap jujur.') }}</h2>
        <p data-reveal style="--d:.12s" class="mt-3 text-[#595959]">{{ __('Empat langkah yang berjalan otomatis tanpa perlu pengawas di ruangan.') }}</p>
        <ol class="mt-10 space-y-12">
            @foreach ($steps as $i => [$ic, $t, $d])
                <li data-reveal class="relative">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-500 text-white shadow-lg shadow-primary-500/30"><x-dynamic-component :component="'heroicon-o-'.$ic" class="size-5"/></span>
                        <div>
                            <div class="text-[11px] font-semibold tracking-wider text-primary-500">{{ __('LANGKAH') }} {{ $i + 1 }}</div>
                            <h3 class="font-display text-lg leading-tight font-bold sm:text-xl">{{ $t }}</h3>
                        </div>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-[#595959]">{{ $d }}</p>
                    <div class="mt-4 overflow-hidden rounded-[22px] ring-1 ring-black/5 shadow-[0_20px_40px_-24px_rgba(9,88,217,.45)]">@include('partials.landing-step-panel', ['n' => $i])</div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ============ ANGKA ============ --}}
<section class="bg-[#040817] py-16 text-white sm:py-20">
    <div class="mx-auto grid max-w-6xl grid-cols-2 gap-8 px-5 md:grid-cols-4">
        @foreach ([[6, '', __('karakter kode kelas')], [60, ' '.__('dtk'), __('interval foto bawaan')], [3, '×', __('peringatan sebelum auto submit')], [100, '%', __('berjalan di browser')]] as $i => [$n, $suf, $l])
            <div data-reveal style="--d:{{ $i * 0.06 }}s" class="text-center">
                <div class="font-display text-4xl font-extrabold sm:text-5xl"><span data-count="{{ $n }}">0</span><span class="text-gradient">{{ $suf }}</span></div>
                <div class="mt-2 text-sm text-white/50">{{ $l }}</div>
            </div>
        @endforeach
    </div>
</section>

{{-- ============ GURU & SISWA ============ --}}
<section id="peran" class="scroll-mt-20 bg-[#fafbff] py-20 sm:py-28">
    <div class="mx-auto max-w-6xl px-5">
        <div class="mx-auto max-w-2xl text-center">
            <span data-reveal class="lp-eyebrow">{{ __('Guru & siswa') }}</span>
            <h2 data-reveal style="--d:.06s" class="font-display mt-3 text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('Dibuat untuk dua sisi kelas.') }}</h2>
        </div>
        <div data-reveal style="--d:.1s" class="mt-10 flex justify-center">
            <div class="role-tabs relative inline-flex rounded-full border border-line bg-white p-1 shadow-sm">
                <span class="role-pill absolute inset-y-1 left-1 w-[calc(50%-4px)] rounded-full bg-primary-500 transition-transform duration-500"></span>
                <button type="button" data-role="guru" class="relative z-10 rounded-full px-6 py-2 text-sm font-semibold text-white transition-colors sm:px-8">{{ __('Untuk guru') }}</button>
                <button type="button" data-role="siswa" class="relative z-10 rounded-full px-6 py-2 text-sm font-semibold text-[#595959] transition-colors sm:px-8">{{ __('Untuk siswa') }}</button>
            </div>
        </div>
        @php($roles = [
            'guru' => [
                ['academic-cap', __('Kelola banyak kelas'), __('Buat kelas sebanyak apa pun, bagikan kode, atur anggota.')],
                ['book-open', __('Bagikan materi'), __('Teks, file, tautan — gambar otomatis dikompres.')],
                ['clipboard-document-check', __('Nilai tugas cepat'), __('Lihat siapa yang terlambat, beri nilai & komentar.')],
                ['shield-check', __('Ujian anti-curang'), __('Kamera, fullscreen, foto otomatis, auto submit.')],
                ['table-cells', __('Impor & ekspor soal'), __('Template Excel/CSV untuk bank soal.')],
                ['chart-bar', __('Hasil & bukti'), __('Nilai otomatis, galeri foto, dan log per siswa.')],
            ],
            'siswa' => [
                ['key', __('Gabung dalam detik'), __('Cukup masukkan kode kelas dari guru.')],
                ['bell-alert', __('Tak ada tugas terlewat'), __('Dashboard menampilkan tenggat terdekat.')],
                ['arrow-up-tray', __('Kumpulkan dari HP'), __('Tulis jawaban atau unggah foto/file.')],
                ['clock', __('Ujian lebih tenang'), __('Timer jelas, jawaban tersimpan otomatis.')],
                ['trophy', __('Lihat nilai & umpan balik'), __('Nilai dan komentar guru langsung terlihat.')],
                ['device-phone-mobile', __('Nyaman di semua layar'), __('Tampilan rapi di HP, tablet, dan laptop.')],
            ],
        ])
        @foreach ($roles as $role => $items)
            <div class="role-panel mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 {{ $role === 'siswa' ? 'hidden' : '' }}" data-panel-role="{{ $role }}">
                @foreach ($items as $i => [$ic, $t, $d])
                    <div class="role-card spot group rounded-2xl border border-line bg-white p-6 transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_40px_-20px_rgba(22,119,255,.35)]" style="--i:{{ $i }}">
                        <div class="grid size-11 place-items-center rounded-xl bg-primary-50 text-primary-500 transition group-hover:scale-110 group-hover:bg-primary-500 group-hover:text-white"><x-dynamic-component :component="'heroicon-o-'.$ic" class="size-5"/></div>
                        <h3 class="mt-4 font-semibold">{{ $t }}</h3>
                        <p class="mt-1 text-sm text-[#595959]">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

{{-- ============ FAQ ============ --}}
<section id="faq" class="scroll-mt-20 bg-white py-20 sm:py-28">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 lg:grid-cols-[1fr_1.4fr]">
        <div>
            <span data-reveal class="lp-eyebrow">FAQ</span>
            <h2 data-reveal style="--d:.06s" class="font-display mt-3 text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('Pertanyaan yang sering muncul.') }}</h2>
            <p data-reveal style="--d:.12s" class="mt-4 text-[#595959]">{{ __('Belum terjawab? Coba langsung — mendaftar hanya butuh satu menit.') }}</p>
        </div>
        <div class="space-y-3">
            @foreach ([
                [__('Apakah RuangKelas gratis?'), __('Ya. Guru dan siswa bisa mendaftar dan memakai semua fitur tanpa biaya.')],
                [__('Bisakah siswa mengerjakan ujian dari HP?'), __('Bisa dari HP Android dengan Chrome, tablet, laptop, atau PC. Safari di iPhone belum mendukung mode layar penuh, jadi ujian tidak bisa dimulai di sana.')],
                [__('Siapa yang bisa melihat foto ujian?'), __('Hanya guru pemilik kelas. Foto disimpan privat dan tidak bisa dibuka lewat tautan publik.')],
                [__('Apakah siswa bisa membuka tab lain saat ujian?'), __('Browser tidak mengizinkan situs memblokir semuanya, tetapi setiap perpindahan tab atau jendela terdeteksi, difoto, dan dihitung sebagai pelanggaran.')],
                [__('Bagaimana cara memasukkan banyak soal sekaligus?'), __('Unduh template Excel di halaman kelola ujian, isi soalnya, lalu impor. Ekspor juga tersedia untuk dipakai ulang.')],
            ] as $i => [$q, $a])
                <details data-reveal style="--d:{{ $i * 0.05 }}s" class="faq group rounded-2xl border border-line bg-white px-5 transition open:bg-[#fafbff] open:shadow-sm">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-semibold">
                        {{ $q }}
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f5f5f5] transition group-open:rotate-45 group-open:bg-primary-500 group-open:text-white"><x-heroicon-m-plus class="size-4"/></span>
                    </summary>
                    <div class="faq-body pb-5 text-[#595959]">{{ $a }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ CTA ============ --}}
<section class="px-3 pb-6 sm:px-5">
    <div class="cta relative isolate mx-auto max-w-6xl overflow-hidden rounded-[32px] bg-[#040817] px-6 py-16 text-center text-white sm:py-24">
        <div class="hero-grid pointer-events-none absolute inset-0 -z-10 opacity-60"></div>
        <div class="orb orb-a pointer-events-none absolute -bottom-60 left-1/2 -z-10 size-[600px] -translate-x-1/2 rounded-full"></div>
        <h2 data-reveal class="font-display mx-auto max-w-2xl text-white text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('Siap membuka kelas pertamamu?') }}</h2>
        <p data-reveal style="--d:.08s" class="mx-auto mt-4 max-w-lg text-white/60 sm:text-lg">{{ __('Daftar gratis, buat kelas, dan bagikan kodenya hari ini juga.') }}</p>
        <div data-reveal style="--d:.16s" class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('register', ['role' => 'guru']) }}" class="lp-btn-primary magnetic h-12 w-full px-7 text-base sm:w-auto">{{ __('Daftar sebagai guru') }} <x-heroicon-m-arrow-right class="size-4"/></a>
            <a href="{{ route('register') }}" class="lp-btn-ghost magnetic h-12 w-full px-7 text-base sm:w-auto">{{ __('Daftar sebagai siswa') }}</a>
        </div>
    </div>
</section>

<footer class="bg-white">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-5 py-8 text-sm text-muted sm:flex-row">
        <x-logo/>
        <div class="flex items-center gap-4">
            <span>© {{ date('Y') }} {{ config('app.name') }}</span>
            <x-lang-switch id="foot" up/>
        </div>
    </div>
</footer>
</body>
</html>
