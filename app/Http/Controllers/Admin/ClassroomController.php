<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $classrooms = Classroom::with('teacher')
            ->withCount(['students', 'posts', 'exams'])
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")
                ->orWhereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$q}%"))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.classrooms.index', [
            'classrooms' => $classrooms,
            'teachers' => User::where('role', 'guru')->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:120'],
            'teacher_id' => ['required', Rule::exists('users', 'id')->where('role', 'guru')],
        ]);
        $classroom->update($data);
        if ($request->boolean('new_code')) {
            do {
                $code = Str::upper(Str::random(6));
            } while (Classroom::where('code', $code)->exists());
            $classroom->update(['code' => $code]);
        }

        return back()->with('ok', __('Kelas :name diperbarui.', ['name' => $classroom->name]));
    }

    public function destroy(Classroom $classroom)
    {
        $disk = Storage::disk('local');
        $disk->deleteDirectory('posts/'.$classroom->id);
        foreach ($classroom->posts()->pluck('id') as $pid) {
            $disk->deleteDirectory('submissions/'.$pid);
        }
        foreach ($classroom->exams()->pluck('id') as $eid) {
            $disk->deleteDirectory('snapshots/'.$eid);
        }
        $name = $classroom->name;
        $classroom->delete();

        return back()->with('ok', __('Kelas :name beserta isinya dihapus.', ['name' => $name]));
    }
}
