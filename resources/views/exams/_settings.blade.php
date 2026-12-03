<div class="@container space-y-4">
<x-field :label="__('Judul ujian')" name="title" :value="$exam->title" required/>
<x-field :label="__('Petunjuk untuk siswa')" name="description" type="textarea" :value="$exam->description"/>
<div class="grid gap-4 @md:grid-cols-2 @2xl:grid-cols-3" @tour('Durasi & jadwal', 'Lama pengerjaan dalam menit, serta kapan ujian dibuka dan ditutup. Kosongkan jadwal agar ujian langsung dibuka tanpa batas.', 60)>
    <x-field :label="__('Durasi (menit)')" name="duration_minutes" type="number" min="1" :value="$exam->duration_minutes" required/>
    <x-field :label="__('Dibuka')" name="opens_at" type="datetime-local" :value="$exam->opens_at?->format('Y-m-d\TH:i')" :help="__('Kosong = langsung')"/>
    <x-field :label="__('Ditutup')" name="closes_at" type="datetime-local" :value="$exam->closes_at?->format('Y-m-d\TH:i')" :help="__('Kosong = tanpa batas')"/>
</div>
<div class="space-y-2 rounded-lg border border-line bg-[#fafafa] p-4" @tour('Pengacakan', 'Acak urutan soal dan/atau pilihan jawaban per siswa agar sulit menyontek. Penilaian tetap otomatis benar.', 61)>
    <div class="text-sm font-semibold">{{ __('Pengacakan') }}</div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_questions" value="1" class="checkbox" @checked(old('shuffle_questions', $exam->shuffle_questions))> {{ __('Acak urutan soal untuk setiap siswa') }}</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_options" value="1" class="checkbox" @checked(old('shuffle_options', $exam->shuffle_options))> {{ __('Acak urutan pilihan jawaban (A–E) untuk setiap siswa') }}</label>
</div>
<div class="rounded-lg border border-[#ffccc7] bg-error-bg/60 p-4" @tour('Pengawasan', 'Atur berapa kali pelanggaran sebelum jawaban dikumpulkan otomatis, dan seberapa sering kamera memotret siswa.', 62)>
    <div class="mb-3 flex items-center gap-2 text-sm font-semibold text-[#cf1322]"><x-heroicon-o-video-camera class="size-4"/> {{ __('Pengawasan (proctoring)') }}</div>
    <div class="grid gap-4 @md:grid-cols-2">
        <x-field :label="__('Batas pelanggaran → auto submit')" name="max_warnings" type="number" min="1" max="20" :value="$exam->max_warnings" required/>
        <x-field :label="__('Foto otomatis tiap (detik)')" name="snapshot_interval_seconds" type="number" min="10" :value="$exam->snapshot_interval_seconds" required/>
    </div>
    <div class="mt-4">
        <label class="label" for="face_check">{{ __('Deteksi wajah') }}</label>
        <select id="face_check" name="face_check" class="input">
            @foreach (\App\Models\Exam::FACE_MODES as $v => $l)
                <option value="{{ $v }}" @selected(old('face_check', $exam->face_check ?? 'foto') === $v)>{{ __($l) }}</option>
            @endforeach
        </select>
        <p class="help">{{ __('Jika wajah tertutup, keluar dari kamera, atau ada lebih dari satu wajah selama 3 detik, foto otomatis disimpan. Deteksi berjalan di perangkat siswa.') }}</p>
    </div>
    <p class="mt-3 text-xs text-[#820014]/80">{{ __('Kamera & fullscreen wajib. Keluar fullscreen, pindah tab, membuka inspect element, kamera mati, atau memuat ulang = 1 pelanggaran + foto. Saat mencapai batas, jawaban dikumpulkan otomatis. Foto disimpan sebagai WebP.') }}</p>
</div>
<div class="rounded-lg border border-line bg-[#fafafa] p-4" @tour('Penyimpanan foto', 'Jadwalkan penghapusan foto pengawasan otomatis beberapa hari setelah siswa mengumpulkan, agar penyimpanan tidak penuh. Foto pelanggaran bisa tetap disimpan sebagai bukti.', 63)>
    <div class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-heroicon-o-clock class="size-4 text-primary-500"/> {{ __('Hapus foto otomatis') }}</div>
    <div class="grid gap-4 @md:grid-cols-2">
        <div>
            <label class="label" for="photo_retention_days">{{ __('Kapan') }}</label>
            <select id="photo_retention_days" name="photo_retention_days" class="input">
                <option value="">{{ __('Tidak pernah (simpan selamanya)') }}</option>
                @foreach (\App\Models\Exam::RETENTION_DAYS as $d)
                    <option value="{{ $d }}" @selected((string) old('photo_retention_days', $exam->photo_retention_days) === (string) $d)>{{ __(':n hari setelah dikumpulkan', ['n' => $d]) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="label">{{ __('Foto yang dihapus') }}</span>
            <div class="space-y-1.5 pt-1 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="photo_retention_scope" value="berkala" class="accent-primary-500" @checked(old('photo_retention_scope', $exam->photo_retention_scope ?? 'berkala') === 'berkala')> {{ __('Hanya foto berkala (bukti pelanggaran disimpan)') }}</label>
                <label class="flex items-center gap-2"><input type="radio" name="photo_retention_scope" value="semua" class="accent-primary-500" @checked(old('photo_retention_scope', $exam->photo_retention_scope) === 'semua')> {{ __('Semua foto') }}</label>
            </div>
        </div>
    </div>
    <p class="help mt-2">{{ __('Dijalankan otomatis setiap hari pukul 02.00. Log aktivitas tetap disimpan.') }}</p>
</div>
</div>
