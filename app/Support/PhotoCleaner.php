<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\ProctorEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/** Menghapus file foto pengawasan; baris log aktivitasnya tetap ada (image_path dikosongkan). */
class PhotoCleaner
{
    /** @param  Builder<ProctorEvent>  $query  */
    public static function delete(Builder $query, string $scope = 'semua'): int
    {
        $query->whereNotNull('image_path');
        if ($scope === 'berkala') {
            $query->where('type', 'berkala');
        }

        $count = 0;
        $query->select(['id', 'image_path'])->chunkById(200, function ($events) use (&$count) {
            Storage::disk('local')->delete($events->pluck('image_path')->all());
            ProctorEvent::whereIn('id', $events->pluck('id'))->update(['image_path' => null]);
            $count += $events->count();
        });

        return $count;
    }

    /** Jalankan jadwal "hapus foto otomatis" semua ujian. */
    public static function runSchedule(): int
    {
        $total = 0;
        Exam::whereNotNull('photo_retention_days')->each(function (Exam $exam) use (&$total) {
            $q = ProctorEvent::query()->whereHas('attempt', fn ($a) => $a
                ->where('exam_id', $exam->id)
                ->whereNotNull('submitted_at')
                ->where('submitted_at', '<=', now()->subDays($exam->photo_retention_days)));
            $total += self::delete($q, $exam->photo_retention_scope);
        });

        return $total;
    }

    /** Statistik foto suatu ujian: [jumlah, ukuran byte]. */
    public static function stats(Exam $exam): array
    {
        $paths = ProctorEvent::whereHas('attempt', fn ($a) => $a->where('exam_id', $exam->id))->whereNotNull('image_path')->pluck('image_path');
        $disk = Storage::disk('local');
        $bytes = $paths->sum(fn ($p) => $disk->exists($p) ? $disk->size($p) : 0);

        return [$paths->count(), $bytes];
    }
}
