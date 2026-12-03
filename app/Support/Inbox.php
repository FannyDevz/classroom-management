<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Post;
use App\Models\PostRead;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifikasi yang dihitung langsung dari data (tidak disimpan):
 * - "todo"   : tugas belum dikumpulkan, ujian belum dikerjakan (siswa); tugas/esai perlu dinilai (guru)
 * - "unread" : materi/tugas baru yang belum dibuka, diskusi baru yang belum dibaca
 */
class Inbox
{
    /** @var array<int, self> */
    private static array $cache = [];

    public Collection $items;

    public static function for(User $user): self
    {
        return self::$cache[$user->id] ??= new self($user);
    }

    public static function forget(User $user): void
    {
        unset(self::$cache[$user->id]);
    }

    private function __construct(private User $user)
    {
        $this->items = collect();
        $user->isGuru() ? $this->buildGuru() : $this->buildSiswa();
        $this->items = $this->items->sortByDesc(fn ($i) => [$i['group'] === 'todo' ? 1 : 0, $i['at']?->timestamp ?? 0])->values();
    }

    public function count(): int
    {
        return $this->items->count();
    }

    public function countFor(int $classroomId): int
    {
        return $this->items->where('classroom_id', $classroomId)->count();
    }

    public function group(string $group): Collection
    {
        return $this->items->where('group', $group)->values();
    }

    /** id postingan yang belum dibuka. */
    public function unreadPostIds(): array
    {
        return $this->items->filter(fn ($i) => in_array($i['kind'], ['materi', 'tugas_baru']) || ($i['kind'] === 'tugas' && $i['new']))->pluck('post_id')->all();
    }

    /** [post_id => jumlah komentar baru] */
    public function unreadComments(): array
    {
        return $this->items->where('kind', 'diskusi')->pluck('count', 'post_id')->all();
    }

    private function buildSiswa(): void
    {
        $u = $this->user;
        $classes = $u->joinedClassrooms()->get(['classrooms.id', 'classrooms.name']);
        if ($classes->isEmpty()) {
            return;
        }
        $joined = $classes->mapWithKeys(fn ($c) => [$c->id => $c->pivot->created_at]);
        $names = $classes->pluck('name', 'id');
        $ids = $classes->pluck('id');

        $posts = Post::whereIn('classroom_id', $ids)->get(['id', 'classroom_id', 'type', 'title', 'due_at', 'created_at']);
        $reads = PostRead::where('user_id', $u->id)->whereIn('post_id', $posts->pluck('id'))->pluck('read_at', 'post_id');
        $submitted = Submission::where('student_id', $u->id)->whereNotNull('submitted_at')->pluck('post_id')->flip();

        foreach ($posts as $p) {
            $url = route('posts.show', [$p->classroom_id, $p->id]);
            $isNew = ! isset($reads[$p->id]) && $p->created_at->gte($joined[$p->classroom_id] ?? $p->created_at);

            if ($p->type === 'tugas' && ! isset($submitted[$p->id])) {
                $late = $p->due_at?->isPast();
                $this->push('todo', 'tugas', 'clipboard-document-list', $late ? 'error' : 'warning', $p->classroom_id, $names, $url, $p->due_at ?? $p->created_at,
                    __('Tugas belum dikumpulkan: :title', ['title' => $p->title]),
                    $p->due_at ? ($late ? __('Lewat tenggat :time', ['time' => $p->due_at->translatedFormat('d M H:i')]) : __('Tenggat :time', ['time' => $p->due_at->translatedFormat('d M H:i')])) : __('Tanpa tenggat'),
                    ['post_id' => $p->id, 'new' => $isNew]);
            } elseif ($isNew) {
                $this->push('unread', $p->type === 'tugas' ? 'tugas_baru' : 'materi', $p->type === 'tugas' ? 'clipboard-document-list' : 'book-open', 'primary', $p->classroom_id, $names, $url, $p->created_at,
                    $p->type === 'tugas' ? __('Tugas baru: :title', ['title' => $p->title]) : __('Materi baru: :title', ['title' => $p->title]),
                    __('Belum dibaca'), ['post_id' => $p->id]);
            }
        }

        $this->pushComments($posts, $reads, $names);

        $done = ExamAttempt::where('student_id', $u->id)->pluck('exam_id')->flip();
        Exam::whereIn('classroom_id', $ids)->where('published', true)->get()
            ->filter(fn (Exam $e) => $e->isOpen() && ! isset($done[$e->id]))
            ->each(fn (Exam $e) => $this->push('todo', 'ujian', 'shield-check', 'error', $e->classroom_id, $names, route('take.show', $e), $e->closes_at ?? $e->opens_at ?? $e->created_at,
                __('Ujian belum dikerjakan: :title', ['title' => $e->title]),
                $e->closes_at ? __('Ditutup :time', ['time' => $e->closes_at->translatedFormat('d M H:i')]) : __(':n menit', ['n' => $e->duration_minutes]),
                ['exam_id' => $e->id]));
    }

    private function buildGuru(): void
    {
        $u = $this->user;
        $classes = $u->teachingClassrooms()->get(['id', 'name']);
        if ($classes->isEmpty()) {
            return;
        }
        $names = $classes->pluck('name', 'id');
        $ids = $classes->pluck('id');

        $posts = Post::whereIn('classroom_id', $ids)->get(['id', 'classroom_id', 'type', 'title', 'created_at']);
        $reads = PostRead::where('user_id', $u->id)->whereIn('post_id', $posts->pluck('id'))->pluck('read_at', 'post_id');

        Submission::with('post:id,classroom_id,title')->whereIn('post_id', $posts->where('type', 'tugas')->pluck('id'))
            ->whereNotNull('submitted_at')->whereNull('score')
            ->selectRaw('post_id, count(*) as n, max(submitted_at) as last_at')->groupBy('post_id')->get()
            ->each(fn ($s) => $this->push('todo', 'nilai', 'clipboard-document-check', 'warning', $s->post->classroom_id, $names, route('posts.show', [$s->post->classroom_id, $s->post_id]), \Illuminate\Support\Carbon::parse($s->last_at),
                __('Perlu dinilai: :title', ['title' => $s->post->title]), __(':n pengumpulan belum dinilai', ['n' => $s->n]), ['post_id' => $s->post_id]));

        ExamAttempt::with('exam:id,classroom_id,title')->whereIn('exam_id', Exam::whereIn('classroom_id', $ids)->pluck('id'))
            ->whereNotNull('submitted_at')->whereNull('final_score')
            ->selectRaw('exam_id, count(*) as n, max(submitted_at) as last_at')->groupBy('exam_id')->get()
            ->each(fn ($a) => $this->push('todo', 'esai', 'pencil-square', 'warning', $a->exam->classroom_id, $names, route('results.index', $a->exam_id), \Illuminate\Support\Carbon::parse($a->last_at),
                __('Esai perlu dinilai: :title', ['title' => $a->exam->title]), __(':n siswa menunggu nilai', ['n' => $a->n]), ['exam_id' => $a->exam_id]));

        $this->pushComments($posts, $reads, $names);
    }

    /** Komentar dari orang lain yang lebih baru dari terakhir kali postingan dibuka. */
    private function pushComments(Collection $posts, Collection $reads, Collection $names): void
    {
        if ($posts->isEmpty()) {
            return;
        }
        $byPost = $posts->keyBy('id');
        Comment::whereIn('post_id', $posts->pluck('id'))->where('user_id', '!=', $this->user->id)
            ->with('author:id,name')->latest()->get(['id', 'post_id', 'user_id', 'created_at'])
            ->filter(fn ($c) => ! isset($reads[$c->post_id]) || $c->created_at->gt($reads[$c->post_id]))
            ->groupBy('post_id')
            ->each(function ($list, $postId) use ($byPost, $names) {
                $p = $byPost[$postId];
                $last = $list->first();
                // postingan belum pernah dibuka → cukup satu notifikasi "baru", tambahkan info komentar
                $k = $this->items->search(fn ($i) => ($i['post_id'] ?? null) === $p->id && in_array($i['kind'], ['materi', 'tugas_baru']));
                if ($k !== false) {
                    $item = $this->items[$k];
                    $item['sub'] .= ' · '.__(':n komentar baru', ['n' => $list->count()]);
                    $this->items[$k] = $item;

                    return;
                }
                $this->push('unread', 'diskusi', 'chat-bubble-left-right', 'primary', $p->classroom_id, $names,
                    route('posts.show', [$p->classroom_id, $p->id]).'#diskusi', $last->created_at,
                    __('Diskusi baru di :title', ['title' => $p->title]),
                    $list->count() > 1 ? __(':name dan :n lainnya berkomentar', ['name' => $last->author->name, 'n' => $list->count() - 1]) : __(':name berkomentar', ['name' => $last->author->name]),
                    ['post_id' => $p->id, 'count' => $list->count()]);
            });
    }

    private function push(string $group, string $kind, string $icon, string $tone, int $classroomId, Collection $names, string $url, $at, string $title, string $sub, array $extra = []): void
    {
        $this->items->push($extra + compact('group', 'kind', 'icon', 'tone', 'url', 'at', 'title', 'sub') + [
            'classroom_id' => $classroomId, 'classroom' => $names[$classroomId] ?? '',
        ]);
    }
}
