<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $fillable = ['classroom_id', 'title', 'description', 'duration_minutes', 'opens_at', 'closes_at', 'max_warnings', 'snapshot_interval_seconds', 'shuffle_questions', 'shuffle_options', 'published', 'face_check', 'photo_retention_days', 'photo_retention_scope'];

    public const FACE_MODES = ['off' => 'Nonaktif', 'foto' => 'Simpan foto saja', 'pelanggaran' => 'Simpan foto + hitung pelanggaran'];

    public const RETENTION_DAYS = [7, 14, 30, 60, 90, 180];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'published' => 'boolean',
        ];
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function totalPoints(): int
    {
        return (int) $this->questions->sum('points');
    }

    public function isOpen(): bool
    {
        return $this->published
            && (! $this->opens_at || now()->gte($this->opens_at))
            && (! $this->closes_at || now()->lte($this->closes_at));
    }

    public const STATUSES = [
        'draft' => 'Draf',
        'upcoming' => 'Belum dibuka',
        'closed' => 'Ditutup',
        'open' => 'Dibuka',
    ];

    /** Kunci status yang stabil (tidak ikut diterjemahkan): draft, upcoming, closed, open. */
    public function statusKey(): string
    {
        if (! $this->published) {
            return 'draft';
        }
        if ($this->opens_at && now()->lt($this->opens_at)) {
            return 'upcoming';
        }
        if ($this->closes_at && now()->gt($this->closes_at)) {
            return 'closed';
        }

        return 'open';
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->statusKey()]);
    }
}
