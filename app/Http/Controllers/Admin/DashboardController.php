<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Post;
use App\Models\User;
use App\Support\StorageStats;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $roles = User::selectRaw('role, count(*) n')->groupBy('role')->pluck('n', 'role');
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->startOfDay());
        $signups = User::where('created_at', '>=', $days->first())->get(['created_at'])
            ->groupBy(fn ($u) => $u->created_at->format('Y-m-d'))->map->count();
        $attemptsByDay = ExamAttempt::where('started_at', '>=', $days->first())->get(['started_at'])
            ->groupBy(fn ($a) => $a->started_at->format('Y-m-d'))->map->count();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => __('Pengguna'), 'value' => $roles->sum(), 'icon' => 'users', 'hint' => __(':g guru · :s siswa · :a admin', ['g' => $roles['guru'] ?? 0, 's' => $roles['siswa'] ?? 0, 'a' => $roles['admin'] ?? 0])],
                ['label' => __('Kelas'), 'value' => Classroom::count(), 'icon' => 'academic-cap', 'hint' => __(':n materi & tugas', ['n' => Post::count()])],
                ['label' => __('Ujian'), 'value' => Exam::count(), 'icon' => 'shield-check', 'hint' => __(':n sedang dibuka', ['n' => Exam::where('published', true)->get()->filter->isOpen()->count()])],
                ['label' => __('Penyimpanan'), 'value' => StorageStats::human(StorageStats::totals()['total']), 'icon' => 'circle-stack', 'hint' => __('foto, lampiran & avatar')],
            ],
            'chart' => $days->map(fn ($d) => ['label' => $d->translatedFormat('d M'), 'users' => $signups[$d->format('Y-m-d')] ?? 0, 'attempts' => $attemptsByDay[$d->format('Y-m-d')] ?? 0]),
            'recentUsers' => User::latest()->take(6)->get(),
            'recentAttempts' => ExamAttempt::with('student', 'exam.classroom')->where('violations', '>', 0)->latest('updated_at')->take(6)->get(),
            'suspended' => User::whereNotNull('suspended_at')->count(),
            'unverified' => User::whereNull('email_verified_at')->count(),
        ]);
    }
}
