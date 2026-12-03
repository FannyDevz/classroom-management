<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostRead extends Model
{
    public $timestamps = false;

    protected $fillable = ['post_id', 'user_id', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Tandai postingan sudah dibaca user sekarang. */
    public static function mark(int $postId, int $userId): void
    {
        static::upsert([['post_id' => $postId, 'user_id' => $userId, 'read_at' => now()]], ['post_id', 'user_id'], ['read_at']);
    }
}
