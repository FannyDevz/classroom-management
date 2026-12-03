<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Post;
use App\Models\PostRead;
use App\Support\Webp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function store(Request $request, Classroom $classroom)
    {
        abort_unless($classroom->teacher_id === $request->user()->id, 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(['materi', 'tugas'])],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:20000'],
            'link' => ['nullable', 'url', 'max:500'],
            'attachment' => ['nullable', 'file', 'max:20480'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        if ($file = $request->file('attachment')) {
            $stored = Webp::storeUpload($file, 'posts/'.$classroom->id);
            $data['attachment_path'] = $stored['path'];
            $data['attachment_name'] = $stored['name'];
        }
        unset($data['attachment']);

        if ($data['type'] === 'materi') {
            $data['due_at'] = null;
            $data['max_score'] = null;
        } else {
            $data['max_score'] ??= 100;
        }

        $classroom->posts()->create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('classrooms.show', $classroom)->with('ok', __(':type diposting.', ['type' => __(ucfirst($data['type']))]));
    }

    public function show(Request $request, Classroom $classroom, Post $post)
    {
        abort_unless($post->classroom_id === $classroom->id && $request->user()->canAccess($classroom), 403);

        $user = $request->user();
        $lastRead = PostRead::where('post_id', $post->id)->where('user_id', $user->id)->value('read_at');
        $lastRead = $lastRead ? \Illuminate\Support\Carbon::parse($lastRead) : null;
        PostRead::mark($post->id, $user->id);
        $comments = $post->comments()->with('author')->oldest()->get();
        $mySubmission = null;
        $submissions = collect();
        $students = collect();

        if ($post->isTugas()) {
            if ($user->isSiswa()) {
                $mySubmission = $post->submissions()->where('student_id', $user->id)->first();
            } else {
                $students = $classroom->students()->orderBy('name')->get();
                $submissions = $post->submissions()->get()->keyBy('student_id');
            }
        }

        return view('posts.show', compact('classroom', 'post', 'comments', 'lastRead', 'mySubmission', 'submissions', 'students'));
    }

    public function destroy(Request $request, Classroom $classroom, Post $post)
    {
        abort_unless($post->classroom_id === $classroom->id && $classroom->teacher_id === $request->user()->id, 403);

        if ($post->attachment_path) {
            Storage::disk('local')->delete($post->attachment_path);
        }
        foreach ($post->submissions as $s) {
            if ($s->attachment_path) {
                Storage::disk('local')->delete($s->attachment_path);
            }
        }
        $post->delete();

        return redirect()->route('classrooms.show', $classroom)->with('ok', __('Postingan dihapus.'));
    }
}
