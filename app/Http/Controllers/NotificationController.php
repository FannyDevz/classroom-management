<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostRead;
use App\Support\Inbox;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Jumlah notifikasi (untuk pembaruan badge berkala). */
    public function count(Request $request)
    {
        return response()->json(['count' => Inbox::for($request->user())->count()]);
    }

    /** Tandai semua materi & diskusi sudah dibaca (tugas/ujian yang belum dikerjakan tetap muncul). */
    public function readAll(Request $request)
    {
        $user = $request->user();
        $classIds = $user->isGuru() ? $user->teachingClassrooms()->pluck('id') : $user->joinedClassrooms()->pluck('classrooms.id');
        $now = now();
        Post::whereIn('classroom_id', $classIds)->pluck('id')->chunk(200)->each(fn ($ids) => PostRead::upsert(
            $ids->map(fn ($id) => ['post_id' => $id, 'user_id' => $user->id, 'read_at' => $now])->values()->all(), ['post_id', 'user_id'], ['read_at']
        ));

        return back()->with('ok', __('Semua materi & diskusi ditandai sudah dibaca.'));
    }
}
