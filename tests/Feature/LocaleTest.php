<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_render_in_english(): void
    {
        $this->seed(DatabaseSeeder::class);
        $guru = User::where('role', 'guru')->first();
        $siswa = User::where('role', 'siswa')->first();
        $kelas = Classroom::first();
        $exam = Exam::first();
        $post = $kelas->posts()->where('type', 'tugas')->first();

        $this->withHeader('Accept-Language', 'en');
        $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('Forgot password?');
        $this->get('/register')->assertOk()->assertSee('Create account');

        foreach (['/dashboard', "/kelas/{$kelas->id}", "/kelas/{$kelas->id}?tab=ujian", "/kelas/{$kelas->id}/anggota", "/kelas/{$kelas->id}/post/{$post->id}", "/ujian/{$exam->id}/edit", "/ujian/{$exam->id}/hasil-kelas", "/kelas/{$kelas->id}/ujian/baru", '/profil'] as $u) {
            $this->actingAs($guru)->get($u)->assertOk()->assertDontSee('Keluar dari kelas');
        }
        $this->actingAs($guru)->get('/dashboard')->assertSee('Log out')->assertSee('Create class');
        foreach (['/dashboard', "/kelas/{$kelas->id}", "/kelas/{$kelas->id}/post/{$post->id}", "/ujian/{$exam->id}", '/profil'] as $u) {
            $this->actingAs($siswa)->get($u)->assertOk();
        }
        $this->actingAs($siswa)->get("/ujian/{$exam->id}")->assertSee('window.I18N', false)->assertSee('Turn on camera');
    }

    public function test_locale_switch_persists_on_user(): void
    {
        $this->seed(DatabaseSeeder::class);
        $siswa = User::where('role', 'siswa')->first();

        $this->actingAs($siswa)->get('/bahasa/en')->assertRedirect();
        $this->assertSame('en', $siswa->fresh()->locale);
        $this->actingAs($siswa)->get('/dashboard')->assertSee('Join class')->assertSee('Log out');
        $this->get('/bahasa/xx')->assertNotFound();
    }
}
