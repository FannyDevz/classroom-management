<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ProctorEvent;
use App\Support\PhotoCleaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $exams = Exam::with('classroom.teacher')
            ->withCount(['questions', 'attempts', 'attempts as violators_count' => fn ($a) => $a->where('violations', '>', 0)])
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhereHas('classroom', fn ($c) => $c->where('name', 'like', "%{$q}%")))
            ->latest()->paginate(20)->withQueryString();

        $photos = ProctorEvent::query()->join('exam_attempts', 'exam_attempts.id', '=', 'proctor_events.exam_attempt_id')
            ->whereIn('exam_attempts.exam_id', $exams->pluck('id'))->whereNotNull('image_path')
            ->selectRaw('exam_attempts.exam_id, count(*) n')->groupBy('exam_attempts.exam_id')->pluck('n', 'exam_id');

        return view('admin.exams.index', compact('exams', 'photos'));
    }

    public function clearPhotos(Request $request, Exam $exam)
    {
        $data = $request->validate(['scope' => ['required', Rule::in(['berkala', 'semua'])]]);
        $n = PhotoCleaner::delete(ProctorEvent::whereIn('exam_attempt_id', $exam->attempts()->select('id')), $data['scope']);

        return back()->with('ok', __(':n foto dihapus.', ['n' => $n]));
    }

    public function destroy(Exam $exam)
    {
        Storage::disk('local')->deleteDirectory('snapshots/'.$exam->id);
        $title = $exam->title;
        $exam->delete();

        return back()->with('ok', __('Ujian :title dihapus.', ['title' => $title]));
    }
}
