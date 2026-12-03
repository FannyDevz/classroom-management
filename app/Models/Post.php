<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['classroom_id', 'user_id', 'type', 'title', 'body', 'attachment_path', 'attachment_name', 'link', 'due_at', 'max_score'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function reads()
    {
        return $this->hasMany(PostRead::class);
    }

    public function isTugas(): bool
    {
        return $this->type === 'tugas';
    }
}
