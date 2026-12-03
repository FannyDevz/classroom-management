<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ProctorEvent;
use App\Support\PhotoCleaner;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExamResultController extends Controller
{
    public function index(Request $request, Exam $exam)
    {
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        $exam->load('questions', 'classroom.students');
        $attempts = $exam->attempts()->withCount(['events as photos_count' => fn ($q) => $q->whereNotNull('image_path')])->get()->keyBy('student_id');

        [$photoCount, $photoBytes] = PhotoCleaner::stats($exam);

        return view('results.index', compact('exam', 'attempts', 'photoCount', 'photoBytes'));
    }

    public function show(Request $request, ExamAttempt $attempt)
    {
        $exam = $attempt->exam;
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        $exam->load('questions', 'classroom');
        $attempt->load('student', 'events');

        return view('results.show', compact('exam', 'attempt'));
    }

    public function grade(Request $request, ExamAttempt $attempt)
    {
        $exam = $attempt->exam;
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        abort_unless($attempt->isFinished(), 422);

        $scores = [];
        foreach ($exam->questions->where('type', 'essay') as $q) {
            $v = $request->input('essay.'.$q->id);
            if ($v !== null && $v !== '') {
                $scores[$q->id] = max(0, min((float) $v, $q->points));
            }
        }
        $attempt->essay_scores = $scores;
        $attempt->recomputeFinal();

        return back()->with('ok', __('Nilai disimpan.'));
    }

    /** Hapus percobaan agar siswa bisa mengulang. */
    public function reset(Request $request, ExamAttempt $attempt)
    {
        $exam = $attempt->exam;
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        Storage::disk('local')->deleteDirectory('snapshots/'.$exam->id.'/'.$attempt->id);
        $name = $attempt->student->name;
        $attempt->delete();

        return redirect()->route('results.index', $exam)->with('ok', __('Percobaan :name dihapus; siswa bisa mengerjakan ulang.', ['name' => $name]));
    }

    /** Hapus foto satu percobaan: terpilih (ids[]) atau semua/berkala. */
    public function deleteAttemptPhotos(Request $request, ExamAttempt $attempt)
    {
        abort_unless($attempt->exam->classroom->teacher_id === $request->user()->id, 403);
        $data = $request->validate([
            'scope' => ['required', Rule::in(['terpilih', 'berkala', 'semua'])],
            'ids' => ['required_if:scope,terpilih', 'array'],
            'ids.*' => ['integer'],
        ]);

        $q = ProctorEvent::where('exam_attempt_id', $attempt->id);
        if ($data['scope'] === 'terpilih') {
            $q->whereIn('id', $data['ids']);
        }
        $n = PhotoCleaner::delete($q, $data['scope'] === 'berkala' ? 'berkala' : 'semua');

        return back()->with('ok', __(':n foto dihapus.', ['n' => $n]));
    }

    /** Bersihkan foto satu ujian: semua siswa atau siswa terpilih (attempts[]). */
    public function deleteExamPhotos(Request $request, Exam $exam)
    {
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        $data = $request->validate([
            'scope' => ['required', Rule::in(['berkala', 'semua'])],
            'attempts' => ['nullable', 'required_with:bulk', 'array', 'min:1'],
            'attempts.*' => ['integer'],
        ]);

        $ids = $exam->attempts()->when($data['attempts'] ?? null, fn ($q, $sel) => $q->whereIn('id', $sel))->pluck('id');
        $n = PhotoCleaner::delete(ProctorEvent::whereIn('exam_attempt_id', $ids), $data['scope']);

        return back()->with('ok', __(':n foto dihapus.', ['n' => $n]));
    }
}
