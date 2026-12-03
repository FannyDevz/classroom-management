<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Exam;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function create(Request $request, Classroom $classroom)
    {
        abort_unless($classroom->teacher_id === $request->user()->id, 403);

        $set = \App\Models\Setting::all_(); // bawaan dari pengaturan super admin

        return view('exams.form', ['classroom' => $classroom, 'exam' => new Exam([
            'duration_minutes' => 60,
            'max_warnings' => (int) $set['default_max_warnings'],
            'snapshot_interval_seconds' => (int) $set['default_snapshot_interval'],
            'face_check' => $set['default_face_check'],
            'photo_retention_days' => $set['default_photo_retention_days'] !== '' ? (int) $set['default_photo_retention_days'] : null,
            'photo_retention_scope' => $set['default_photo_retention_scope'],
        ])]);
    }

    public function store(Request $request, Classroom $classroom)
    {
        abort_unless($classroom->teacher_id === $request->user()->id, 403);
        $exam = $classroom->exams()->create($this->validated($request));

        return redirect()->route('exams.edit', $exam)->with('ok', __('Ujian dibuat. Sekarang tambahkan soal.'));
    }

    public function edit(Request $request, Exam $exam)
    {
        $this->ownerOnly($request, $exam);
        $exam->load('questions', 'classroom');

        return view('exams.edit', ['exam' => $exam, 'classroom' => $exam->classroom]);
    }

    public function update(Request $request, Exam $exam)
    {
        $this->ownerOnly($request, $exam);
        $exam->update($this->validated($request));

        return back()->with('ok', __('Pengaturan ujian disimpan.'));
    }

    public function destroy(Request $request, Exam $exam)
    {
        $this->ownerOnly($request, $exam);
        $classroom = $exam->classroom;
        $exam->delete();

        return redirect()->route('classrooms.show', [$classroom, 'tab' => 'ujian'])->with('ok', __('Ujian dihapus.'));
    }

    public function togglePublish(Request $request, Exam $exam)
    {
        $this->ownerOnly($request, $exam);
        if (! $exam->published && $exam->questions()->count() === 0) {
            return back()->withErrors(['publish' => __('Tambahkan minimal 1 soal sebelum menerbitkan.')]);
        }
        $exam->update(['published' => ! $exam->published]);

        return back()->with('ok', $exam->published ? __('Ujian diterbitkan.') : __('Ujian dikembalikan ke draf.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after:opens_at'],
            'max_warnings' => ['required', 'integer', 'min:1', 'max:20'],
            'snapshot_interval_seconds' => ['required', 'integer', 'min:10', 'max:3600'],
            'face_check' => ['required', \Illuminate\Validation\Rule::in(array_keys(Exam::FACE_MODES))],
            'photo_retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'photo_retention_scope' => ['required', \Illuminate\Validation\Rule::in(['berkala', 'semua'])],
        ]);
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');

        return $data;
    }

    private function ownerOnly(Request $request, Exam $exam): void
    {
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
    }
}
