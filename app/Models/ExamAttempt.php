<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    public const REASONS = [
        'manual' => 'Dikumpulkan siswa',
        'waktu_habis' => 'Waktu habis',
        'pelanggaran' => 'Otomatis: batas pelanggaran',
    ];

    protected $fillable = ['exam_id', 'student_id', 'started_at', 'deadline_at', 'submitted_at', 'submit_reason', 'violations', 'answers', 'question_order', 'option_order', 'auto_score', 'essay_scores', 'final_score'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'answers' => 'array',
            'question_order' => 'array',
            'option_order' => 'array',
            'essay_scores' => 'array',
        ];
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function events()
    {
        return $this->hasMany(ProctorEvent::class)->latest();
    }

    /** Label alasan pengumpulan, diterjemahkan sesuai locale aktif. */
    public static function reasonText(?string $reason): string
    {
        return isset(self::REASONS[$reason]) ? __(self::REASONS[$reason]) : (string) $reason;
    }

    public function reasonLabel(): string
    {
        return self::reasonText($this->submit_reason);
    }

    public function isFinished(): bool
    {
        return $this->submitted_at !== null;
    }

    public function isExpired(): bool
    {
        return now()->gte($this->deadline_at);
    }

    /** Kunci jawaban & hitung nilai PG. Idempoten. */
    public function finish(string $reason): void
    {
        if ($this->isFinished()) {
            return;
        }

        $answers = $this->answers ?? [];
        $score = 0;
        $hasEssay = false;
        foreach ($this->exam->questions as $q) {
            if ($q->type === 'pg') {
                $given = $answers[$q->id] ?? null;
                if ($given !== null && (int) $given === (int) $q->correct_option) {
                    $score += $q->points;
                }
            } else {
                $hasEssay = true;
            }
        }

        $this->forceFill([
            'submitted_at' => now(),
            'submit_reason' => $reason,
            'auto_score' => $score,
            'final_score' => $hasEssay ? null : $score,
        ])->save();
    }

    public function recomputeFinal(): void
    {
        $essayTotal = array_sum(array_map('floatval', $this->essay_scores ?? []));
        $this->final_score = (float) $this->auto_score + $essayTotal;
        $this->save();
    }
}
