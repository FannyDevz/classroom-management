<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Notifications\ResetPasswordId;
use App\Notifications\VerifyEmailId;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_landing_and_auth_pages(): void
    {
        foreach (['/', '/login', '/register', '/lupa-password', '/reset-password/abc'] as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_register_requires_email_verification(): void
    {
        Notification::fake();
        $this->post('/register', ['name' => 'Ani', 'email' => 'ani@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'siswa'])
            ->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'ani@x.id')->first();
        Notification::assertSentTo($user, VerifyEmailId::class);

        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->get('/email/verifikasi')->assertOk()->assertSee('Cek email');

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertOk();
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = User::where('role', 'siswa')->first();
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('ok');
        $this->post('/lupa-password', ['email' => 'tidakada@x.id'])->assertSessionHas('ok'); // tidak bocor

        $token = null;
        Notification::assertSentTo($user, ResetPasswordId::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'barubaru123', 'password_confirmation' => 'barubaru123'])
            ->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'barubaru123'])->assertRedirect('/dashboard');
    }

    public function test_profile_update_avatar_webp_and_password(): void
    {
        $user = User::where('role', 'guru')->first();
        $this->actingAs($user)->get('/profil')->assertOk();
        $this->put('/profil', ['name' => 'Bu Rina', 'email' => $user->email, 'institution' => 'SMAN 1'])->assertSessionHas('ok');
        $this->assertSame('Bu Rina', $user->fresh()->name);

        $this->post('/profil/foto', ['avatar' => UploadedFile::fake()->image('me.jpg', 800, 600)])->assertSessionHas('ok');
        $path = $user->fresh()->avatar_path;
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('local')->get($path))['mime']);
        $this->assertSame(400, getimagesizefromstring(Storage::disk('local')->get($path))[0]);
        $this->get('/avatar/'.$user->id)->assertOk();

        $this->put('/profil/password', ['current_password' => 'salah', 'password' => 'abcdefgh1', 'password_confirmation' => 'abcdefgh1'])->assertSessionHasErrors('current_password');
        $this->put('/profil/password', ['current_password' => 'password', 'password' => 'abcdefgh1', 'password_confirmation' => 'abcdefgh1'])->assertSessionHas('ok');

        // ganti email → wajib verifikasi ulang
        $this->put('/profil', ['name' => 'Bu Rina', 'email' => 'baru@x.id'])->assertRedirect(route('verification.notice'));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_image_attachment_converted_to_webp(): void
    {
        $guru = User::where('role', 'guru')->first();
        $kelas = $guru->teachingClassrooms()->first();
        $this->actingAs($guru)->post("/kelas/{$kelas->id}/post", [
            'type' => 'materi', 'title' => 'Gambar', 'attachment' => UploadedFile::fake()->image('peta.png', 3000, 1500),
        ])->assertRedirect();
        $post = $kelas->posts()->where('title', 'Gambar')->first();
        $this->assertSame('peta.webp', $post->attachment_name);
        $info = getimagesizefromstring(Storage::disk('local')->get($post->attachment_path));
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(2000, $info[0]); // diperkecil

        // file non-gambar tetap apa adanya
        $this->post("/kelas/{$kelas->id}/post", ['type' => 'materi', 'title' => 'PDF', 'attachment' => UploadedFile::fake()->create('modul.pdf', 50, 'application/pdf')]);
        $this->assertSame('modul.pdf', $kelas->posts()->where('title', 'PDF')->value('attachment_name'));
        $this->get("/kelas/{$kelas->id}/post/{$post->id}")->assertOk();
    }

    public function test_question_template_export_import(): void
    {
        $guru = User::where('role', 'guru')->first();
        $exam = Exam::first();
        $this->actingAs($guru);

        $res = $this->get('/soal/template')->assertOk();
        $tpl = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($tpl, $res->streamedContent());
        $rows = IOFactory::load($tpl)->getSheet(0)->toArray();
        $this->assertSame(['tipe', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'poin'], $rows[0]);

        // impor template (3 soal contoh) mode tambah
        $this->post("/ujian/{$exam->id}/soal/import", ['mode' => 'tambah', 'file' => new UploadedFile($tpl, 'template-soal.xlsx', null, null, true)])->assertSessionHas('ok');
        $this->assertSame(6, $exam->questions()->count());
        $q = $exam->questions()->where('text', 'Ibu kota Indonesia adalah…')->first();
        $this->assertSame(['Bandung', 'Jakarta', 'Surabaya', 'Medan'], $q->options);
        $this->assertSame(1, $q->correct_option);

        // ekspor CSV lalu impor ulang mode ganti
        $csv = $this->get("/ujian/{$exam->id}/soal/export?format=csv")->assertOk()->streamedContent();
        $this->get("/ujian/{$exam->id}/soal/export")->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);
        $this->post("/ujian/{$exam->id}/soal/import", ['mode' => 'ganti', 'file' => new UploadedFile($path, 'soal.csv', 'text/csv', null, true)])->assertSessionHas('ok');
        $this->assertSame(6, $exam->questions()->count());
        $this->assertSame(1, $exam->questions()->where('text', 'Ibu kota Indonesia adalah…')->first()->correct_option);

        // file salah → error per baris
        $bad = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($bad, "tipe,pertanyaan,opsi_a,opsi_b,kunci,poin\npg,Soal tanpa kunci,x,y,,1\n");
        $this->post("/ujian/{$exam->id}/soal/import", ['mode' => 'tambah', 'file' => new UploadedFile($bad, 'bad.csv', 'text/csv', null, true)])->assertSessionHasErrors();
        $this->assertSame(6, $exam->questions()->count());
    }

    public function test_shuffle_options_keeps_original_index_scoring(): void
    {
        $siswa = User::where('role', 'siswa')->first();
        $exam = Exam::first(); // shuffle_options = true
        $q = $exam->questions()->where('type', 'pg')->first();

        $state = $this->actingAs($siswa)->postJson("/ujian/{$exam->id}/mulai")->json();
        $sq = collect($state['questions'])->firstWhere('id', $q->id);
        $this->assertEqualsCanonicalizing(array_keys($q->options), array_column($sq['options'], 'value'));
        foreach ($sq['options'] as $o) {
            $this->assertSame($q->options[$o['value']], $o['text']);
        }
        // urutan sama saat dimuat ulang
        $this->travel(5)->seconds();
        $again = collect($this->postJson("/ujian/{$exam->id}/mulai")->json('questions'))->firstWhere('id', $q->id);
        $this->assertSame($sq['options'], $again['options']);

        $this->postJson("/ujian/{$exam->id}/jawab", ['question_id' => $q->id, 'value' => (string) $q->correct_option]);
        $this->postJson("/ujian/{$exam->id}/kumpul")->assertJson(['finished' => true]);
        $this->assertEquals($q->points, ExamAttempt::first()->auto_score);
    }

    public function test_snapshot_stored_as_webp(): void
    {
        $siswa = User::where('role', 'siswa')->first();
        $exam = Exam::first();
        $img = imagecreatetruecolor(64, 48);
        ob_start();
        imagejpeg($img);
        $jpeg = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
        $this->actingAs($siswa)->postJson("/ujian/{$exam->id}/mulai", ['image' => $jpeg])->assertOk();
        $path = ExamAttempt::first()->events()->whereNotNull('image_path')->value('image_path');
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('local')->get($path))['mime']);
    }

    public function test_dashboard_and_pages_render_for_both_roles(): void
    {
        $guru = User::where('role', 'guru')->first();
        $exam = Exam::first();
        foreach (['/dashboard', '/kelas', '/profil', "/ujian/{$exam->id}/edit"] as $u) {
            $this->actingAs($guru)->get($u)->assertOk();
        }
        $siswa = User::where('role', 'siswa')->first();
        foreach (['/dashboard', '/kelas', '/profil'] as $u) {
            $this->actingAs($siswa)->get($u)->assertOk();
        }
    }
}
