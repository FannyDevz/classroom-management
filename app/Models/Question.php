<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = ['exam_id', 'type', 'text', 'options', 'correct_option', 'points', 'position'];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }
}
