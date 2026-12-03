<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $guru = User::forceCreate(['name' => 'Bu Guru Demo', 'email' => 'guru@example.com', 'password' => 'password', 'role' => 'guru', 'institution' => 'SMA Negeri Contoh', 'email_verified_at' => now()]);
        User::forceCreate(['name' => 'Super Admin', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin', 'email_verified_at' => now()]);
        $siswa = User::forceCreate(['name' => 'Siswa Demo', 'email' => 'siswa@example.com', 'password' => 'password', 'role' => 'siswa', 'institution' => 'SMA Negeri Contoh', 'email_verified_at' => now()]);

        $kelas = Classroom::create(['teacher_id' => $guru->id, 'name' => 'XI IPA 1', 'subject' => 'Matematika', 'description' => 'Kelas contoh.', 'code' => 'DEMO01']);
        $kelas->students()->attach($siswa->id);

        $materi = $kelas->posts()->create(['user_id' => $guru->id, 'type' => 'materi', 'title' => 'Bab 1: Persamaan Kuadrat', 'body' => 'Pelajari rumus ABC dan pemfaktoran.']);
        $materi->comments()->forceCreate(['user_id' => $siswa->id, 'body' => 'Bu, kapan pakai pemfaktoran dan kapan pakai rumus ABC?', 'created_at' => now()->subMinutes(30)]);
        $materi->comments()->forceCreate(['user_id' => $guru->id, 'body' => 'Coba pemfaktoran dulu. Kalau akarnya tidak bulat, pakai rumus ABC.', 'created_at' => now()->subMinutes(5)]);
        $kelas->posts()->create(['user_id' => $guru->id, 'type' => 'tugas', 'title' => 'Latihan Bab 1', 'body' => 'Kerjakan soal 1–10 halaman 24.', 'due_at' => now()->addWeek(), 'max_score' => 100]);

        $exam = $kelas->exams()->create([
            'title' => 'Ulangan Harian 1', 'description' => 'Kerjakan dengan jujur.', 'duration_minutes' => 30,
            'max_warnings' => 3, 'snapshot_interval_seconds' => 30, 'published' => true, 'shuffle_options' => true,
        ]);
        $exam->questions()->createMany([
            ['type' => 'pg', 'text' => 'Akar-akar dari x² − 5x + 6 = 0 adalah…', 'options' => ['1 dan 6', '2 dan 3', '−2 dan −3', '−1 dan −6'], 'correct_option' => 1, 'points' => 10, 'position' => 1],
            ['type' => 'pg', 'text' => 'Diskriminan dari x² + 4x + 4 = 0 adalah…', 'options' => ['0', '4', '8', '16'], 'correct_option' => 0, 'points' => 10, 'position' => 2],
            ['type' => 'essay', 'text' => 'Jelaskan cara menyelesaikan persamaan kuadrat dengan melengkapkan kuadrat sempurna.', 'points' => 20, 'position' => 3],
        ]);
    }
}
