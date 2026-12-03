<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\ProctorEvent;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function post(Request $request, Post $post)
    {
        abort_unless($post->attachment_path && $request->user()->canAccess($post->classroom), 404);

        return $this->serve($post->attachment_path, $post->attachment_name);
    }

    public function submission(Request $request, Submission $submission)
    {
        $user = $request->user();
        $allowed = $submission->student_id === $user->id
            || $submission->post->classroom->teacher_id === $user->id;
        abort_unless($submission->attachment_path && $allowed, 404);

        return $this->serve($submission->attachment_path, $submission->attachment_name);
    }

    public function avatar(User $user)
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return response()->file(Storage::disk('local')->path($user->avatar_path), ['Cache-Control' => 'private, max-age=604800']);
    }

    /** Gambar ditampilkan inline (?inline=1), file lain diunduh. */
    private function serve(string $path, ?string $name)
    {
        if (request()->boolean('inline') && str_ends_with($path, '.webp')) {
            return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=86400']);
        }

        return Storage::disk('local')->download($path, $name);
    }

    public function snapshot(Request $request, ProctorEvent $event)
    {
        abort_unless($event->image_path && $event->attempt->exam->classroom->teacher_id === $request->user()->id, 404);

        return response()->file(Storage::disk('local')->path($event->image_path), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
