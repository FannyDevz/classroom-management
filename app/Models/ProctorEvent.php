<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProctorEvent extends Model
{
    public const TYPES = [
        'mulai' => 'Mulai ujian',
        'berkala' => 'Foto berkala',
        'keluar_fullscreen' => 'Keluar fullscreen',
        'pindah_tab' => 'Pindah tab / jendela',
        'inspect' => 'Membuka inspect element',
        'klik_kanan' => 'Klik kanan',
        'shortcut' => 'Shortcut terlarang',
        'kamera_mati' => 'Kamera mati',
        'muat_ulang' => 'Memuat ulang halaman',
        'wajah_hilang' => 'Wajah tidak terlihat',
        'wajah_ganda' => 'Lebih dari satu wajah',
        'selesai' => 'Selesai',
    ];

    protected $fillable = ['exam_attempt_id', 'type', 'is_violation', 'image_path', 'detail'];

    protected function casts(): array
    {
        return ['is_violation' => 'boolean'];
    }

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    /** Detail log disimpan dalam bahasa Indonesia (jadi kunci terjemahan); "Awalan: nilai" diterjemahkan awalannya saja. */
    public function detailLabel(): ?string
    {
        if ($this->detail === null || $this->detail === '') {
            return $this->detail;
        }
        if (preg_match('/^Terdeteksi (\d+) wajah$/u', $this->detail, $m)) {
            return __('Terdeteksi :n wajah', ['n' => $m[1]]);
        }
        if (preg_match('/^(Mencoba membuka inspect|Shortcut diblokir): (.*)$/u', $this->detail, $m)) {
            return __($m[1].': :value', ['value' => $m[2]]);
        }

        return __($this->detail);
    }

    public function label(): string
    {
        return isset(self::TYPES[$this->type]) ? __(self::TYPES[$this->type]) : $this->type;
    }
}
