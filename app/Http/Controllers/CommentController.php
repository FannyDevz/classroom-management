<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostRead;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Classroom $classroom, Post $post)
    {
        abort_unless($post->classroom_id === $classroom->id && $request->user()->canAccess($classroom), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $comment = $post->comments()->create($data + ['user_id' => $request->user()->id]);
        PostRead::mark($post->id, $request->user()->id);

        return redirect()->to(route('posts.show', [$classroom, $post]).'#c'.$comment->id);
    }

    public function destroy(Request $request, Comment $comment)
    {
        $classroom = $comment->post->classroom;
        abort_unless($comment->user_id === $request->user()->id || $classroom->teacher_id === $request->user()->id, 403);
        $comment->delete();

        return redirect()->to(route('posts.show', [$classroom, $comment->post_id]).'#diskusi')->with('ok', __('Komentar dihapus.'));
    }
}
