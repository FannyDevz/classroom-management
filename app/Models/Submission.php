<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $fillable = ['post_id', 'student_id', 'body', 'attachment_path', 'attachment_name', 'submitted_at', 'score', 'feedback'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function isLate(): bool
    {
        return $this->submitted_at && $this->post->due_at && $this->submitted_at->gt($this->post->due_at);
    }
}
