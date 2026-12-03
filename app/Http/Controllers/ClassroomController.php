<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $classrooms = $user->isGuru()
            ? $user->teachingClassrooms()->withCount(['students', 'posts', 'exams'])->latest()->get()
            : $user->joinedClassrooms()->with('teacher')->withCount(['posts', 'exams'])->latest('classroom_student.created_at')->get();

        return view('classrooms.index', compact('classrooms'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $classroom = $request->user()->teachingClassrooms()->create($data);

        return redirect()->route('classrooms.show', $classroom)->with('ok', __('Kelas dibuat. Kode kelas: :code', ['code' => $classroom->code]));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $this->ownerOnly($request, $classroom);
        $classroom->update($this->validated($request));

        return back()->with('ok', __('Kelas diperbarui.'));
    }

    public function destroy(Request $request, Classroom $classroom)
    {
        $this->ownerOnly($request, $classroom);
        $classroom->delete();

        return redirect()->route('dashboard')->with('ok', __('Kelas dihapus.'));
    }

    public function show(Request $request, Classroom $classroom)
    {
        abort_unless($request->user()->canAccess($classroom), 403);

        $classroom->load('teacher');
        $posts = $classroom->posts()->with('author')->withCount('comments')->get();
        $exams = $classroom->exams()->withCount('questions')->get();
        if ($request->user()->isSiswa()) {
            $exams = $exams->where('published', true);
        }

        $tab = $request->query('tab', 'forum');
        $myAttempts = $request->user()->isSiswa()
            ? \App\Models\ExamAttempt::where('student_id', $request->user()->id)->whereIn('exam_id', $exams->pluck('id'))->get()->keyBy('exam_id')
            : collect();

        return view('classrooms.show', compact('classroom', 'posts', 'exams', 'tab', 'myAttempts'));
    }

    public function members(Request $request, Classroom $classroom)
    {
        abort_unless($request->user()->canAccess($classroom), 403);
        $classroom->load('teacher', 'students');

        return view('classrooms.members', compact('classroom'));
    }

    public function removeStudent(Request $request, Classroom $classroom, User $student)
    {
        $this->ownerOnly($request, $classroom);
        $classroom->students()->detach($student->id);

        return back()->with('ok', __(':name dikeluarkan dari kelas.', ['name' => $student->name]));
    }

    public function join(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:8']]);
        $classroom = Classroom::where('code', strtoupper(trim($data['code'])))->first();

        if (! $classroom) {
            return back()->withErrors(['code' => __('Kode kelas tidak ditemukan.')]);
        }

        $classroom->students()->syncWithoutDetaching([$request->user()->id]);

        return redirect()->route('classrooms.show', $classroom)->with('ok', __('Berhasil bergabung ke :name.', ['name' => $classroom->name]));
    }

    public function leave(Request $request, Classroom $classroom)
    {
        $classroom->students()->detach($request->user()->id);

        return redirect()->route('dashboard')->with('ok', __('Kamu keluar dari :name.', ['name' => $classroom->name]));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function ownerOnly(Request $request, Classroom $classroom): void
    {
        abort_unless($classroom->teacher_id === $request->user()->id, 403);
    }
}
