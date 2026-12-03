<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClassroomFlowTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_pages_render(): void
    {
        $guru = User::where('role', 'guru')->first();
        $siswa = User::where('role', 'siswa')->first();
        $kelas = Classroom::first();
        $exam = Exam::first();
        $post = $kelas->posts()->where('type', 'tugas')->first();

        foreach (['/dashboard', "/kelas/{$kelas->id}", "/kelas/{$kelas->id}?tab=ujian", "/kelas/{$kelas->id}/anggota", "/kelas/{$kelas->id}/post/{$post->id}", "/ujian/{$exam->id}/edit", "/ujian/{$exam->id}/hasil-kelas", "/kelas/{$kelas->id}/ujian/baru"] as $u) {
            $this->actingAs($guru)->get($u)->assertOk();
        }
        foreach (['/dashboard', "/kelas/{$kelas->id}", "/kelas/{$kelas->id}/post/{$post->id}", "/ujian/{$exam->id}"] as $u) {
            $this->actingAs($siswa)->get($u)->assertOk();
        }
        $this->actingAs($siswa)->get("/ujian/{$exam->id}/edit")->assertForbidden();
        $this->actingAs($guru)->get("/ujian/{$exam->id}")->assertForbidden();
    }

    public function test_register_create_join(): void
    {
        $this->post('/register', ['name' => 'G', 'email' => 'g@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'guru'])->assertRedirect(route('verification.notice'));
        $g = User::where('email', 'g@x.id')->first();
        $g->markEmailAsVerified();
        $this->actingAs($g)->post('/kelas', ['name' => 'Kelas Baru'])->assertRedirect();
        $code = Classroom::where('name', 'Kelas Baru')->value('code');
        $this->post('/logout');

        $siswa = User::where('role', 'siswa')->first();
        $this->actingAs($siswa)->post('/gabung', ['code' => strtolower($code)])->assertRedirect();
        $this->assertTrue($siswa->joinedClassrooms()->where('code', $code)->exists());
    }

    public function test_exam_flow_with_violations_auto_submit(): void
    {
        $siswa = User::where('role', 'siswa')->first();
        $exam = Exam::first();
        $q = $exam->questions;

        $state = $this->actingAs($siswa)->postJson("/ujian/{$exam->id}/mulai", ['image' => self::PNG])->assertOk()->json();
        $this->assertCount(3, $state['questions']);
        $this->assertArrayNotHasKey('correct_option', $state['questions'][0]);
        $pgIdx = collect($state['questions'])->search(fn ($x) => $x['type'] === 'pg');
        $this->assertIsArray($state['questions'][$pgIdx]['options'][0]);

        $this->postJson("/ujian/{$exam->id}/jawab", ['question_id' => $q[0]->id, 'value' => '1'])->assertOk();
        $this->postJson("/ujian/{$exam->id}/event", ['type' => 'berkala', 'image' => self::PNG])->assertJson(['violations' => 0]);

        $r = $this->postJson("/ujian/{$exam->id}/event", ['type' => 'keluar_fullscreen', 'image' => self::PNG])->assertJson(['violations' => 1, 'finished' => false]);
        // beruntun < 3 detik → tidak dihitung
        $this->postJson("/ujian/{$exam->id}/event", ['type' => 'pindah_tab'])->assertJson(['violations' => 1, 'counted' => false]);

        $this->travel(5)->seconds();
        $this->postJson("/ujian/{$exam->id}/event", ['type' => 'inspect'])->assertJson(['violations' => 2, 'finished' => false]);
        $this->travel(5)->seconds();
        $this->postJson("/ujian/{$exam->id}/event", ['type' => 'pindah_tab'])->assertJson(['violations' => 3, 'finished' => true]);

        $attempt = ExamAttempt::first();
        $this->assertSame('pelanggaran', $attempt->submit_reason);
        $this->assertEquals(10, $attempt->auto_score);
        $this->assertNull($attempt->final_score); // ada esai
        $this->assertSame(3, $attempt->events()->whereNotNull('image_path')->count());

        // tidak bisa menjawab lagi
        $this->postJson("/ujian/{$exam->id}/jawab", ['question_id' => $q[1]->id, 'value' => '0'])->assertJson(['finished' => true]);
        $this->get("/ujian/{$exam->id}/hasil")->assertOk()->assertSee('pelanggaran');

        // guru menilai esai & melihat foto
        $guru = User::where('role', 'guru')->first();
        $this->actingAs($guru)->get("/percobaan/{$attempt->id}")->assertOk();
        $this->put("/percobaan/{$attempt->id}/nilai", ['essay' => [$q[2]->id => 15]]);
        $this->assertEquals(25, $attempt->fresh()->final_score);
        $ev = $attempt->events()->whereNotNull('image_path')->first();
        $this->get("/snapshot/{$ev->id}")->assertOk();
        $this->actingAs($siswa)->get("/snapshot/{$ev->id}")->assertForbidden();
    }

    public function test_resume_counts_violation_and_time_up(): void
    {
        $siswa = User::where('role', 'siswa')->first();
        $exam = Exam::first();
        $this->actingAs($siswa)->postJson("/ujian/{$exam->id}/mulai")->assertOk();
        $this->travel(10)->seconds();
        $this->postJson("/ujian/{$exam->id}/mulai")->assertJson(['violations' => 1]);

        $this->travel(31)->minutes();
        $this->postJson("/ujian/{$exam->id}/jawab", ['question_id' => $exam->questions[0]->id, 'value' => '1'])->assertJson(['finished' => true]);
        $this->assertSame('waktu_habis', ExamAttempt::first()->submit_reason);
    }
}
