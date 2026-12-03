<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Classroom extends Model
{
    protected $fillable = ['teacher_id', 'name', 'subject', 'description', 'code'];

    protected static function booted(): void
    {
        static::creating(function (Classroom $c) {
            if (! $c->code) {
                do {
                    $code = Str::upper(Str::random(6));
                } while (static::where('code', $code)->exists());
                $c->code = $code;
            }
        });
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'classroom_student', 'classroom_id', 'student_id')->withTimestamps();
    }

    public function posts()
    {
        return $this->hasMany(Post::class)->latest();
    }

    public function exams()
    {
        return $this->hasMany(Exam::class)->latest();
    }
}
