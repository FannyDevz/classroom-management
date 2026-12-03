<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Post;
use App\Models\Submission;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isGuru()) {
            $classIds = $user->teachingClassrooms()->pluck('id');
            $tugasIds = Post::whereIn('classroom_id', $classIds)->where('type', 'tugas')->pluck('id');

            $stats = [
                ['label' => __('Kelas'), 'value' => $classIds->count(), 'icon' => 'academic-cap', 'hint' => __('kelas yang kamu ajar')],
                ['label' => __('Siswa (jamak)'), 'value' => \DB::table('classroom_student')->whereIn('classroom_id', $classIds)->distinct()->count('student_id'), 'icon' => 'users', 'hint' => __('siswa unik di semua kelas')],
                ['label' => __('Perlu dinilai'), 'value' => Submission::whereIn('post_id', $tugasIds)->whereNotNull('submitted_at')->whereNull('score')->count()
                    + ExamAttempt::whereIn('exam_id', Exam::whereIn('classroom_id', $classIds)->select('id'))->whereNotNull('submitted_at')->whereNull('final_score')->count(), 'icon' => 'clipboard-document-check', 'hint' => __('tugas & esai ujian')],
                ['label' => __('Ujian dibuka'), 'value' => Exam::whereIn('classroom_id', $classIds)->get()->filter->isOpen()->count(), 'icon' => 'shield-check', 'hint' => __('sedang bisa dikerjakan')],
            ];

            $toGrade = Submission::with('student', 'post.classroom')
                ->whereIn('post_id', $tugasIds)->whereNotNull('submitted_at')->whereNull('score')
                ->latest('submitted_at')->limit(6)->get();
            $flagged = ExamAttempt::with('student', 'exam.classroom')
                ->whereIn('exam_id', Exam::whereIn('classroom_id', $classIds)->select('id'))
                ->where('violations', '>', 0)->latest('updated_at')->limit(6)->get();
            $classrooms = $user->teachingClassrooms()->withCount('students')->latest()->limit(6)->get();

            return view('dashboard', compact('stats', 'toGrade', 'flagged', 'classrooms'));
        }

        $classIds = $user->joinedClassrooms()->pluck('classrooms.id');
        $tugas = Post::with('classroom')->whereIn('classroom_id', $classIds)->where('type', 'tugas')->get();
        $mine = Submission::where('student_id', $user->id)->get()->keyBy('post_id');
        $pending = $tugas->filter(fn ($p) => ! $mine->get($p->id)?->submitted_at)->sortBy(fn ($p) => $p->due_at ?? now()->addYears(10))->values();
        $exams = Exam::with('classroom')->whereIn('classroom_id', $classIds)->where('published', true)->get();
        $attempts = ExamAttempt::where('student_id', $user->id)->get()->keyBy('exam_id');
        $availableExams = $exams->filter(fn ($e) => $e->isOpen() && ! $attempts->get($e->id)?->submitted_at)->values();
        $graded = $mine->whereNotNull('score');
        $avg = $graded->count() ? round($graded->avg(fn ($s) => $s->score / max(1, $tugas->firstWhere('id', $s->post_id)?->max_score ?? 100) * 100)) : null;

        $stats = [
            ['label' => __('Kelas'), 'value' => $classIds->count(), 'icon' => 'academic-cap', 'hint' => __('kelas yang kamu ikuti')],
            ['label' => __('Tugas belum dikumpulkan'), 'value' => $pending->count(), 'icon' => 'clipboard-document-list', 'hint' => __(':n lewat tenggat', ['n' => $pending->filter(fn ($p) => $p->due_at?->isPast())->count()])],
            ['label' => __('Ujian tersedia'), 'value' => $availableExams->count(), 'icon' => 'shield-check', 'hint' => __('bisa dikerjakan sekarang')],
            ['label' => __('Rata-rata nilai tugas'), 'value' => $avg !== null ? $avg : '—', 'icon' => 'trophy', 'hint' => __(':n tugas dinilai (skala 100)', ['n' => $graded->count()])],
        ];
        $classrooms = $user->joinedClassrooms()->with('teacher')->latest('classroom_student.created_at')->limit(6)->get();

        return view('dashboard', compact('stats', 'pending', 'availableExams', 'classrooms'));
    }
}
