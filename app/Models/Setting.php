<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Pengaturan sistem sederhana (key → value) dengan nilai bawaan. */
class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'registration_open' => '1',          // pendaftaran akun baru dibuka
        'teacher_registration' => '1',       // boleh daftar sebagai guru
        'default_face_check' => 'foto',      // bawaan deteksi wajah ujian baru
        'default_max_warnings' => '3',
        'default_snapshot_interval' => '30',
        'default_photo_retention_days' => '', // kosong = tidak pernah
        'default_photo_retention_scope' => 'berkala',
    ];

    public static function all_(): array
    {
        return Cache::rememberForever('settings', fn () => array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->all()));
    }

    public static function get(string $key, $default = null)
    {
        return self::all_()[$key] ?? $default;
    }

    public static function bool(string $key): bool
    {
        return (bool) (int) self::get($key, '0');
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v === null ? '' : (string) $v]);
        }
        Cache::forget('settings');
    }
}
