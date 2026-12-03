<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\Inbox;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->first();
    }

    private function inbox(User $u): Inbox
    {
        Inbox::forget($u);

        return Inbox::for($u);
    }

    public function test_student_sees_pending_work_and_unread_posts(): void
    {
        $siswa = $this->user('siswa@example.com');
        $kinds = $this->inbox($siswa)->items->pluck('kind')->all();
        $this->assertEqualsCanonicalizing(['tugas', 'ujian', 'materi'], $kinds);

        $this->actingAs($siswa)->get('/dashboard')->assertOk()->assertSee('data-notif-badge', false)->assertSee('Ujian belum dikerjakan: Ulangan Harian 1');

        // membuka materi → tidak lagi "belum dibaca"
        $materi = Post::where('type', 'materi')->first();
        $this->get(route('posts.show', [$materi->classroom_id, $materi]))->assertOk()->assertSee('Diskusi');
        $this->assertNotContains('materi', $this->inbox($siswa)->items->pluck('kind'));
    }

    public function test_new_comment_notifies_other_members_and_read_all(): void
    {
        $guru = $this->user('guru@example.com');
        $siswa = $this->user('siswa@example.com');
        $materi = Post::where('type', 'materi')->first();

        $this->actingAs($siswa)->get(route('posts.show', [$materi->classroom_id, $materi]));
        $this->travel(1)->minutes();
        $this->actingAs($guru)->post(route('comments.store', [$materi->classroom_id, $materi]), ['body' => 'Jangan lupa latihan.'])->assertRedirect();

        $items = $this->inbox($siswa)->items;
        $this->assertTrue($items->contains(fn ($i) => $i['kind'] === 'diskusi' && $i['post_id'] === $materi->id));
        // penulis komentar tidak mendapat notifikasi dari komentarnya sendiri
        $this->assertFalse($this->inbox($guru)->items->contains('kind', 'diskusi'));

        $this->actingAs($siswa)->post(route('notifications.readAll'))->assertRedirect();
        $this->assertFalse($this->inbox($siswa)->items->contains('group', 'unread'));
        $this->assertTrue($this->inbox($siswa)->items->contains('kind', 'tugas')); // tugas tetap jadi to-do
        $this->getJson(route('notifications.count'))->assertJson(['count' => 2]);
    }

    public function test_teacher_gets_grading_todo_and_stream_shows_exams(): void
    {
        $guru = $this->user('guru@example.com');
        $siswa = $this->user('siswa@example.com');
        $tugas = Post::where('type', 'tugas')->first();
        $this->actingAs($siswa)->post(route('submissions.submit', $tugas), ['body' => 'Jawaban saya']);

        $this->assertTrue($this->inbox($guru)->items->contains(fn ($i) => $i['kind'] === 'nilai' && $i['post_id'] === $tugas->id));
        $this->actingAs($guru)->get(route('classrooms.show', $tugas->classroom_id))->assertOk()->assertSee('Ulangan Harian 1');

        // siswa tidak bisa menghapus komentar orang lain
        $c = $tugas->comments()->create(['user_id' => $guru->id, 'body' => 'x']);
        $this->actingAs($siswa)->delete(route('comments.destroy', $c))->assertForbidden();
    }
}
