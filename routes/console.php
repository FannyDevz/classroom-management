<?php

use App\Support\PhotoCleaner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('foto:bersihkan', function () {
    $n = PhotoCleaner::runSchedule();
    $this->info("Foto pengawasan dihapus: {$n}");
})->purpose('Hapus foto pengawasan sesuai jadwal "hapus foto otomatis" tiap ujian');

Artisan::command('admin:buat {email} {--name=Super Admin} {--password=}', function (string $email) {
    $password = $this->option('password') ?: \Illuminate\Support\Str::password(12, symbols: false);
    $user = \App\Models\User::firstOrNew(['email' => $email]);
    $user->forceFill(['name' => $user->name ?: $this->option('name'), 'role' => 'admin', 'password' => $password, 'email_verified_at' => $user->email_verified_at ?? now(), 'suspended_at' => null])->save();
    $this->info("Super admin siap: {$email}");
    if (! $this->option('password')) {
        $this->line("Kata sandi: {$password}");
    }
})->purpose('Buat akun super admin (atau jadikan akun yang ada sebagai admin)');

Schedule::command('foto:bersihkan')->dailyAt('02:00')->withoutOverlapping();
