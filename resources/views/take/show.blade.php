<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Ujian') }} · {{ $exam->title }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @php
        $i18n = [
            'camera_on' => __('✓ Kamera menyala'),
            'camera_error' => __('Kamera tidak bisa diakses: {reason}'),
            'camera_denied' => __('izin ditolak. Izinkan kamera di pengaturan situs browser, lalu coba lagi.'),
            'fs_unsupported' => __('Browser ini tidak mendukung fullscreen. Gunakan Chrome/Edge/Firefox di laptop/PC.'),
            'camera_first' => __('Nyalakan kamera dulu.'),
            'fs_failed' => __('Gagal masuk fullscreen.'),
            'failed_status' => __('Gagal ({status})'),
            'points' => __(':n poin', ['n' => '{n}']),
            'answer_placeholder' => __('Tulis jawaban...'),
            'answered_n' => __(':n dijawab', ['n' => '{n}']),
            'saving' => __('Menyimpan…'),
            'saved_at' => __('Tersimpan :time', ['time' => '{time}']),
            'save_failed' => __('⚠ Gagal menyimpan, cek koneksi'),
            'reason_keluar_fullscreen' => __('Kamu keluar dari mode fullscreen.'),
            'reason_pindah_tab' => __('Kamu berpindah tab / jendela / aplikasi.'),
            'reason_inspect' => __('Terdeteksi membuka inspect element (DevTools).'),
            'reason_kamera_mati' => __('Kamera mati.'),
            'reason_muat_ulang' => __('Halaman ujian dimuat ulang / ditinggalkan.'),
            'reason_default' => __('Pelanggaran terdeteksi.'),
            'warn_title' => __('Peringatan :count dari :max', ['count' => '{count}', 'max' => '{max}']),
            'warn_left_one' => __('Sisa 1 peringatan sebelum ujian dikumpulkan otomatis.'),
            'net_offline' => __('Koneksi ke server terputus. Pelanggaran tetap dihitung dan akan dikirim ulang otomatis.'),
            'net_session' => __('Sesi ujian tidak ditemukan atau sudah berakhir. Muat ulang halaman.'),
            'save_retrying' => __('Gagal menyimpan, mencoba lagi…'),
            'reason_wajah_hilang' => __('Wajahmu tertutup atau tidak terlihat kamera.'),
            'reason_wajah_ganda' => __('Terdeteksi lebih dari satu wajah di kamera.'),
            'warn_last' => __('Sekali lagi melanggar, ujian otomatis dikumpulkan!'),
            'warn_left' => __('Sisa :n peringatan sebelum ujian dikumpulkan otomatis.', ['n' => '{n}']),
            'confirm_empty' => __('Masih ada :n soal belum dijawab. Jawaban tidak bisa diubah setelah dikumpulkan.', ['n' => '{n}']),
            'confirm_all' => __('Semua soal sudah dijawab. Jawaban tidak bisa diubah setelah dikumpulkan.'),
            'submit_failed' => __('Gagal mengumpulkan: {error}'),
            'fin_auto_title' => __('Ujian dikumpulkan otomatis'),
            'fin_auto_text' => __('Kamu mencapai batas :n pelanggaran. Jawaban yang sudah tersimpan telah dikumpulkan.', ['n' => '{n}']),
            'fin_time_title' => __('Waktu habis'),
            'fin_time_text' => __('Jawaban yang sudah tersimpan telah dikumpulkan.'),
        ];
    @endphp
    <script>window.I18N = @json($i18n);</script>
    @vite(['resources/css/app.css', 'resources/js/exam.js'])
</head>
<body class="min-h-screen"
      id="exam-app"
      data-start="{{ route('take.start', $exam) }}"
      data-answer="{{ route('take.answer', $exam) }}"
      data-event="{{ route('take.event', $exam) }}"
      data-submit="{{ route('take.submit', $exam) }}"
      data-max="{{ $exam->max_warnings }}"
      data-face="{{ $exam->face_check }}">

{{-- ====== Layar persetujuan ====== --}}
<section id="consent">
    <header class="flex h-[60px] items-center gap-3 border-b border-line bg-white px-3 sm:px-6">
        <a href="{{ route('classrooms.show', [$exam->classroom, 'tab' => 'ujian']) }}" class="btn-ghost -ml-3"><x-heroicon-o-arrow-left class="size-4"/> <span class="max-w-[45vw] truncate">{{ $exam->classroom->name }}</span></a>
        <x-logo class="ml-auto"/>
        <span class="inline-flex" @tour('Bantuan', 'Buka tur ini lagi kapan saja sebelum ujian dimulai.', 99)><x-help-button :label="false"/></span>
    </header>
    <div class="mx-auto max-w-5xl px-3 py-6 sm:px-4 sm:py-8">
        <div class="mb-6" @tour('Info ujian', 'Judul, jumlah soal, durasi, batas waktu, dan petunjuk dari guru.', 10)>
            <h1 class="text-2xl font-semibold">{{ $exam->title }}</h1>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="chip chip-default"><x-heroicon-m-queue-list class="size-3.5"/> {{ __(':n soal', ['n' => $exam->questions_count]) }}</span>
                <span class="chip chip-default"><x-heroicon-m-clock class="size-3.5"/> {{ __(':n menit', ['n' => $exam->duration_minutes]) }}</span>
                @if ($exam->closes_at)<span class="chip chip-warning">{{ __('Ditutup :time', ['time' => $exam->closes_at->translatedFormat('d M Y H:i')]) }}</span>@endif
            </div>
            @if ($exam->description)<p class="mt-3 text-[#595959] whitespace-pre-line">{{ $exam->description }}</p>@endif
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
            <div class="card-flush border-[#ffccc7]" @tour('Aturan ujian', 'Baca aturannya baik-baik. Setiap pelanggaran difoto dan dicatat; pada batas pelanggaran jawaban dikumpulkan otomatis.', 20)>
                <div class="flex items-center gap-3 border-b border-[#ffccc7] bg-error-bg px-5 py-4">
                    <span class="relative flex size-3"><span class="absolute inline-flex size-full animate-ping rounded-full bg-error opacity-60"></span><span class="relative inline-flex size-3 rounded-full bg-error"></span></span>
                    <h2 class="font-semibold text-[#cf1322]">{{ __('Aktivitas ujian ini DIREKAM') }}</h2>
                </div>
                <ul class="space-y-3 p-5 text-sm">
                    @foreach (array_filter([
                        ['video-camera', __('<b>Kamera wajib menyala</b> selama ujian. Wajahmu difoto otomatis setiap :n detik dan setiap kali terjadi pelanggaran. Foto hanya bisa dilihat guru.', ['n' => (int) $exam->snapshot_interval_seconds])],
                        $exam->face_check === 'off' ? null : ['face-smile', $exam->face_check === 'pelanggaran' ? __('Wajah harus <b>selalu terlihat</b>. Wajah tertutup, tidak terlihat, atau ada orang lain di kamera = <b>pelanggaran</b> + foto.') : __('Wajah harus <b>selalu terlihat</b>. Wajah tertutup, tidak terlihat, atau ada orang lain di kamera akan <b>difoto</b>.')],
                        ['arrows-pointing-out', __('Ujian berjalan dalam <b>layar penuh</b>. Jangan menekan :key.', ['key' => '<kbd class="rounded border border-line bg-[#fafafa] px-1">Esc</kbd>'])],
                        ['no-symbol', e(__('Dilarang membuka tab/jendela/aplikasi lain, inspect element, klik kanan, menyalin atau menempel teks.'))],
                        ['exclamation-triangle', __('Keluar fullscreen, pindah tab, membuka inspect, mematikan kamera, atau memuat ulang halaman = <b>pelanggaran</b>.')],
                        ['bolt', __('Pada pelanggaran ke-<b>:n</b>, jawaban <b>dikumpulkan otomatis</b>.', ['n' => (int) $exam->max_warnings])],
                        ['clock', e(__('Waktu tetap berjalan meski halaman ditutup. Jawaban tersimpan otomatis.'))],
                    ]) as [$ic, $txt])
                        <li class="flex gap-3"><x-dynamic-component :component="'heroicon-o-'.$ic" class="mt-0.5 size-5 shrink-0 text-error"/><span>{!! $txt !!}</span></li>
                    @endforeach
                </ul>
            </div>

            <div class="card space-y-4">
                <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-[#1f1f1f]" @tour('Pratinjau kamera', 'Pastikan wajahmu terlihat jelas di sini. Kamera wajib menyala selama ujian.', 30)>
                    <video id="preview" autoplay muted playsinline class="h-full w-full -scale-x-100 object-cover"></video>
                    <div id="cam-placeholder" class="absolute inset-0 grid place-items-center p-4 text-center text-sm text-white/50"><div><x-heroicon-o-video-camera-slash class="mx-auto mb-2 size-8"/>{{ __('Kamera belum menyala') }}</div></div>
                </div>
                <button id="btn-camera" type="button" class="btn w-full" @tour('Nyalakan kamera', 'Klik lalu izinkan akses kamera di browser.', 31)><x-heroicon-o-video-camera class="size-4"/> {{ __('Nyalakan kamera') }}</button>
                <p id="cam-error" class="alert alert-error hidden"></p>

                @if ($attempt)
                    <div class="alert alert-warning"><x-heroicon-o-exclamation-triangle class="mt-0.5 size-5 shrink-0"/><div>{!! __('Kamu sudah memulai ujian ini (:count/:max pelanggaran). Melanjutkan setelah halaman ditinggalkan <b>dihitung 1 pelanggaran</b>.', ['count' => (int) $attempt->violations, 'max' => (int) $exam->max_warnings]) !!}</div></div>
                @elseif (! $exam->isOpen())
                    <div class="alert alert-info"><x-heroicon-o-information-circle class="mt-0.5 size-5 shrink-0"/><div>{{ __('Ujian :status.', ['status' => mb_strtolower($exam->statusLabel())]) }} @if ($exam->opens_at && now()->lt($exam->opens_at)) {{ __('Dibuka :time.', ['time' => $exam->opens_at->translatedFormat('l, d M Y H:i')]) }}@endif</div></div>
                @endif

                <label class="flex items-start gap-2.5 text-sm" @tour('Persetujuan', 'Centang untuk menyatakan kamu mengerti aktivitasmu direkam.', 40)>
                    <input id="agree" type="checkbox" class="checkbox mt-0.5">
                    <span>{!! __('Saya mengerti bahwa aktivitas dan wajah saya <b>direkam</b> selama ujian, dan saya akan mematuhi aturan.') !!}</span>
                </label>
                @if ($attempt || $exam->isOpen())
                    <button id="btn-start" type="button" disabled class="btn-primary btn-lg w-full" @tour('Mulai ujian', 'Aktif setelah kamera menyala dan persetujuan dicentang. Halaman akan masuk mode layar penuh dan waktu mulai berjalan.', 50)><x-heroicon-o-arrows-pointing-out class="size-5"/> {{ $attempt ? __('Lanjutkan ujian') : __('Mulai ujian') }}</button>
                @endif
                <p id="start-error" class="alert alert-error hidden"></p>
                <p id="fs-unsupported" class="alert alert-warning hidden"><x-heroicon-o-device-phone-mobile class="mt-0.5 size-5 shrink-0"/><span>{{ __('Browser ini tidak mendukung mode layar penuh (umumnya iPhone). Kerjakan ujian dari laptop/PC, tablet, atau HP Android dengan Chrome.') }}</span></p>
                <p class="text-xs text-muted">{{ __('Gunakan Chrome / Edge / Firefox terbaru (laptop, PC, atau HP Android), dan izinkan akses kamera.') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- ====== Layar ujian ====== --}}
<section id="exam" class="hidden select-none">
    <header class="sticky top-0 z-20 border-b border-line bg-white">
        <div class="mx-auto flex h-[60px] max-w-6xl items-center gap-3 px-3 sm:h-[64px] sm:gap-5 sm:px-4">
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold sm:text-base">{{ $exam->title }}</div>
                <div class="flex items-center gap-1.5 text-xs"><span class="size-2 shrink-0 animate-pulse rounded-full bg-error"></span><span class="text-[#cf1322]">{{ __('Direkam') }}</span><span class="hidden text-muted sm:inline">·</span><span id="save-status" class="hidden truncate text-muted sm:inline">{{ __('Belum ada perubahan') }}</span></div>
            </div>
            <div class="hidden text-center sm:block">
                <div class="text-[11px] text-muted">{{ __('Dijawab') }}</div>
                <div id="answered-count" class="font-semibold tabular-nums">0/0</div>
            </div>
            <div class="text-center">
                <div class="text-[10px] text-muted sm:text-[11px]"><span class="sm:hidden">{{ __('Langgar') }}</span><span class="hidden sm:inline">{{ __('Pelanggaran') }}</span></div>
                <div id="viol-count" class="text-sm font-semibold tabular-nums sm:text-base">0/{{ $exam->max_warnings }}</div>
            </div>
            <div class="rounded-md bg-primary-50 px-2 py-1 text-center sm:px-3">
                <div class="text-[10px] text-primary-500 sm:text-[11px]">{{ __('Sisa waktu') }}</div>
                <div id="timer" class="font-mono text-base font-bold text-primary-600 tabular-nums sm:text-lg">--:--</div>
            </div>
            <video id="cam-mini" autoplay muted playsinline class="h-11 w-11 shrink-0 -scale-x-100 rounded-md bg-[#1f1f1f] object-cover ring-2 ring-error/70 sm:h-12 sm:w-16"></video>
        </div>
    </header>
    <div id="face-alert" class="hidden border-b border-[#ffe58f] bg-warning-bg px-4 py-2 text-center text-sm text-[#874d00]">
        <x-heroicon-o-face-frown class="mr-1 inline size-4 align-[-3px]"/> {{ __('Wajahmu tidak terlihat jelas oleh kamera. Pastikan wajah tidak tertutup dan hanya kamu yang ada di depan kamera.') }}
    </div>
    <div class="mx-auto grid max-w-6xl gap-6 px-3 pt-4 pb-36 sm:px-4 sm:py-6 md:grid-cols-[1fr_240px] md:pb-6">
        <div id="questions" class="space-y-4"></div>
        {{-- HP: bar tetap di bawah; desktop: kartu samping --}}
        <aside class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white px-3 pt-2.5 pb-[max(.75rem,env(safe-area-inset-bottom))] shadow-[0_-4px_16px_rgba(0,0,0,.06)] md:sticky md:top-[88px] md:inset-auto md:h-fit md:border-0 md:bg-transparent md:p-0 md:shadow-none">
            <div class="md:rounded-lg md:border md:border-line md:bg-white md:p-5 md:shadow-card">
                <div class="mb-2 flex items-center justify-between text-sm font-semibold md:mb-3"><span>{{ __('Navigasi soal') }}</span><span id="answered-mobile" class="text-xs font-normal text-muted md:hidden"></span></div>
                <div id="qnav" class="flex gap-1.5 overflow-x-auto pb-1 md:grid md:grid-cols-5 md:overflow-visible md:pb-0"></div>
                <div class="mt-3 hidden gap-3 text-[11px] text-muted md:flex"><span class="flex items-center gap-1"><span class="size-2.5 rounded-sm bg-primary-500"></span> {{ __('Dijawab') }}</span><span class="flex items-center gap-1"><span class="size-2.5 rounded-sm border border-[#d9d9d9]"></span> {{ __('Belum') }}</span></div>
                <button id="btn-submit" type="button" class="btn-primary mt-2 w-full md:mt-4"><x-heroicon-o-paper-airplane class="size-4"/> {{ __('Kumpulkan') }}</button>
            </div>
        </aside>
    </div>
</section>

{{-- ====== Overlay ====== --}}
<div id="ov-warning" class="overlay hidden">
    <div class="w-full max-w-md rounded-lg bg-white p-6 text-center shadow-pop">
        <div class="mx-auto mb-3 grid size-14 place-items-center rounded-full bg-error-bg text-error"><x-heroicon-o-exclamation-triangle class="size-7"/></div>
        <h2 id="warn-title" class="text-xl font-bold text-[#cf1322]">{{ __('Peringatan') }}</h2>
        <p id="warn-text" class="mt-2 text-[#595959]"></p>
        <p class="mt-2 text-xs text-muted">{{ __('Kejadian ini sudah difoto dan dicatat untuk guru.') }}</p>
        <p id="warn-net" class="alert alert-warning mt-3 hidden text-left text-xs"></p>
        <button id="btn-resume" type="button" class="btn-primary btn-lg mt-5 w-full">{{ __('Kembali ke fullscreen & lanjutkan') }}</button>
    </div>
</div>

<div id="ov-camera" class="overlay hidden">
    <div class="w-full max-w-md rounded-lg bg-white p-6 text-center shadow-pop">
        <div class="mx-auto mb-3 grid size-14 place-items-center rounded-full bg-error-bg text-error"><x-heroicon-o-video-camera-slash class="size-7"/></div>
        <h2 class="text-xl font-bold text-[#cf1322]">{{ __('Kamera mati') }}</h2>
        <p class="mt-2 text-[#595959]">{{ __('Kamera wajib menyala selama ujian. Nyalakan kembali untuk melanjutkan.') }}</p>
        <button id="btn-cam-again" type="button" class="btn-primary btn-lg mt-5 w-full">{{ __('Nyalakan kamera') }}</button>
    </div>
</div>

<div id="ov-confirm" class="overlay hidden">
    <div class="w-full max-w-md rounded-lg bg-white shadow-pop">
        <div class="card-head"><h2 class="card-title">{{ __('Kumpulkan ujian?') }}</h2></div>
        <p id="confirm-text" class="p-5 text-[#595959]"></p>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-3">
            <button id="btn-confirm-no" type="button" class="btn">{{ __('Kembali') }}</button>
            <button id="btn-confirm-yes" type="button" class="btn-primary">{{ __('Ya, kumpulkan') }}</button>
        </div>
    </div>
</div>

<div id="ov-finished" class="overlay hidden">
    <div class="w-full max-w-md rounded-lg bg-white p-6 text-center shadow-pop">
        <div class="mx-auto mb-3 grid size-14 place-items-center rounded-full bg-primary-50 text-primary-500"><x-heroicon-o-check-circle class="size-7"/></div>
        <h2 id="fin-title" class="text-xl font-bold">{{ __('Ujian selesai') }}</h2>
        <p id="fin-text" class="mt-2 text-[#595959]">{{ __('Jawaban sudah dikumpulkan.') }}</p>
        <p class="mt-4 text-sm text-muted">{{ __('Mengalihkan…') }}</p>
    </div>
</div>

<canvas id="snap-canvas" width="480" height="360" class="hidden"></canvas>
</body>
</html>
