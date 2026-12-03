<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Ukuran berkas per kategori di disk lokal. */
class StorageStats
{
    public const DIRS = ['snapshots' => 'Foto pengawasan', 'posts' => 'Lampiran materi & tugas', 'submissions' => 'Lampiran pengumpulan', 'avatars' => 'Foto profil'];

    public static function totals(): array
    {
        $disk = Storage::disk('local');
        $out = ['total' => 0];
        foreach (array_keys(self::DIRS) as $dir) {
            $files = $disk->allFiles($dir);
            $out[$dir] = ['files' => count($files), 'bytes' => array_sum(array_map(fn ($f) => $disk->size($f), $files))];
            $out['total'] += $out[$dir]['bytes'];
        }

        return $out;
    }

    public static function human(int $bytes): string
    {
        foreach (['GB' => 1 << 30, 'MB' => 1 << 20, 'KB' => 1 << 10] as $u => $n) {
            if ($bytes >= $n) {
                return rtrim(rtrim(number_format($bytes / $n, 1, ',', '.'), '0'), ',').' '.$u;
            }
        }

        return $bytes.' B';
    }
}
