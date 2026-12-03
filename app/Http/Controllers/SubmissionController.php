<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Submission;
use App\Support\Webp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    public function submit(Request $request, Post $post)
    {
        abort_unless($post->isTugas() && $request->user()->canAccess($post->classroom), 403);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:20000'],
            'attachment' => ['nullable', 'file', 'max:20480'],
        ]);

        $submission = Submission::firstOrNew(['post_id' => $post->id, 'student_id' => $request->user()->id]);
        if ($submission->score !== null) {
            return back()->withErrors(['body' => __('Tugas sudah dinilai, tidak bisa diubah.')]);
        }

        if ($file = $request->file('attachment')) {
            if ($submission->attachment_path) {
                Storage::disk('local')->delete($submission->attachment_path);
            }
            $stored = Webp::storeUpload($file, 'submissions/'.$post->id);
            $submission->attachment_path = $stored['path'];
            $submission->attachment_name = $stored['name'];
        }

        if (! filled($data['body'] ?? null) && ! $submission->attachment_path) {
            return back()->withErrors(['body' => __('Isi jawaban atau lampirkan file.')]);
        }

        $submission->body = $data['body'] ?? null;
        $submission->submitted_at = now();
        $submission->save();

        return back()->with('ok', __('Tugas dikumpulkan.'));
    }

    public function unsubmit(Request $request, Post $post)
    {
        $submission = Submission::where(['post_id' => $post->id, 'student_id' => $request->user()->id])->firstOrFail();
        if ($submission->score !== null) {
            return back()->withErrors(['body' => __('Tugas sudah dinilai.')]);
        }
        $submission->update(['submitted_at' => null]);

        return back()->with('ok', __('Pengumpulan dibatalkan. Silakan perbarui dan kumpulkan lagi.'));
    }

    public function grade(Request $request, Submission $submission)
    {
        $post = $submission->post;
        abort_unless($post->classroom->teacher_id === $request->user()->id, 403);

        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:'.($post->max_score ?? 100)],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);
        $submission->update($data);

        return back()->with('ok', __('Nilai :name disimpan.', ['name' => $submission->student->name]));
    }
}
