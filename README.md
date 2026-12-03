# RuangKelas

Aplikasi kelas online ala Google Classroom dengan ujian berpengawasan (proctoring). Dwibahasa: Indonesia / English.

## Fitur
- **Kelas**: buat/gabung via kode, stream, materi, tugas (tenggat, poin, lampiran), anggota, diskusi per postingan.
- **Ujian**: pilihan ganda & esai, acak soal/opsi, impor/ekspor soal (Excel), penilaian esai, rekap hasil.
- **Pengawasan**: kamera wajib, fullscreen, deteksi pindah tab, foto otomatis berkala, deteksi wajah (MediaPipe), batas pelanggaran → auto submit, jadwal hapus foto otomatis.
- **Notifikasi**: tugas/ujian belum dikerjakan, materi & diskusi belum dibaca.
- **Super admin**: kelola pengguna (nonaktifkan, verifikasi, reset sandi, masuk sebagai pengguna), semua kelas & ujian, penyimpanan, pengaturan sistem.
- Tur bantuan di setiap halaman (tombol **?**), responsif untuk HP.

## Stack
Laravel 13 · PHP 8.5 · SQLite · Tailwind CSS v4 · Vite

## Menjalankan
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve --port=8150
php artisan schedule:work   # jadwal hapus foto otomatis
```

Akun demo (seeder), sandi `password`: `admin@example.com`, `guru@example.com`, `siswa@example.com`.

Admin tambahan: `php artisan admin:buat email@contoh.com --password=rahasia`

Produksi: pasang cron `* * * * * php artisan schedule:run` dan isi SMTP asli di `.env`.

## Tes
```bash
php artisan test
```
