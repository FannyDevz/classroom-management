<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    private function u(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function test_admin_pages_and_access_control(): void
    {
        $admin = $this->u('admin@example.com');
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        foreach (['admin.dashboard', 'admin.users.index', 'admin.classrooms.index', 'admin.exams.index', 'admin.storage', 'admin.settings'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('admin.users.index', ['q' => 'siswa', 'role' => 'siswa', 'status' => 'aktif']))->assertOk()->assertSee('siswa@example.com')->assertDontSee('guru@example.com');

        $this->actingAs($this->u('guru@example.com'))->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->u('siswa@example.com'))->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_manage_users_with_guards(): void
    {
        $admin = $this->u('admin@example.com');
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Guru Baru', 'email' => 'baru@x.id', 'role' => 'guru', 'password' => 'rahasia123', 'verified' => 1])->assertSessionHasNoErrors();
        $baru = $this->u('baru@x.id');
        $this->assertTrue($baru->isGuru() && $baru->hasVerifiedEmail());

        $this->put(route('admin.users.update', $baru), ['name' => 'Guru Baru', 'email' => 'baru@x.id', 'role' => 'siswa'])->assertSessionHasNoErrors();
        $this->assertTrue($baru->fresh()->isSiswa());

        // tidak bisa menurunkan / menonaktifkan / menghapus diri sendiri
        $this->put(route('admin.users.update', $admin), ['name' => 'A', 'email' => 'admin@example.com', 'role' => 'guru'])->assertSessionHasErrors('role');
        $this->post(route('admin.users.suspend', $admin))->assertSessionHasErrors('user');
        $this->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        // guru yang masih mengajar tidak bisa dihapus
        $this->delete(route('admin.users.destroy', $this->u('guru@example.com')))->assertSessionHasErrors('user');

        $this->delete(route('admin.users.destroy', $baru))->assertSessionHasNoErrors();
        $this->assertNull($this->u('baru@x.id'));
    }

    public function test_suspended_user_is_logged_out_and_cannot_login(): void
    {
        $siswa = $this->u('siswa@example.com');
        $this->actingAs($this->u('admin@example.com'))->post(route('admin.users.suspend', $siswa));
        $this->assertTrue($siswa->fresh()->isSuspended());

        $this->actingAs($siswa->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['email' => 'siswa@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_impersonate_and_leave(): void
    {
        $admin = $this->u('admin@example.com');
        $guru = $this->u('guru@example.com');
        $this->actingAs($admin)->post(route('admin.users.impersonate', $guru))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($guru);
        $this->get('/dashboard')->assertOk()->assertSee('Kembali ke admin');

        $this->post(route('impersonate.leave'))->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($admin);
        // tidak bisa "kembali" tanpa sesi impersonasi
        $this->actingAs($guru)->post(route('impersonate.leave'))->assertForbidden();
    }

    public function test_settings_control_registration_and_exam_defaults(): void
    {
        $this->actingAs($this->u('admin@example.com'))->put(route('admin.settings.update'), [
            'teacher_registration' => 0, 'registration_open' => 1, 'default_face_check' => 'pelanggaran',
            'default_max_warnings' => 5, 'default_snapshot_interval' => 45, 'default_photo_retention_days' => 30, 'default_photo_retention_scope' => 'semua',
        ])->assertSessionHasNoErrors();
        $this->assertFalse(Setting::bool('teacher_registration'));

        auth()->logout();
        $this->post('/register', ['name' => 'X', 'email' => 'x@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'guru'])->assertSessionHasErrors('role');

        $guru = $this->u('guru@example.com');
        $this->actingAs($guru)->get(route('exams.create', Classroom::first()))->assertOk()->assertSee('value="5"', false)->assertSee('value="45"', false);

        Setting::put(['registration_open' => '0']);
        auth()->logout();
        $this->get('/register')->assertRedirect(route('login'));
    }

    public function test_admin_manages_classrooms_and_storage(): void
    {
        $this->actingAs($this->u('admin@example.com'));
        $c = Classroom::first();
        $old = $c->code;
        $this->put(route('admin.classrooms.update', $c), ['name' => 'XI IPA 1', 'subject' => 'Mat', 'teacher_id' => $c->teacher_id, 'new_code' => 1])->assertSessionHasNoErrors();
        $this->assertNotSame($old, $c->fresh()->code);
        $this->post(route('admin.storage.cleanup'), ['days' => 0, 'scope' => 'berkala'])->assertSessionHasNoErrors();
        $this->post(route('admin.storage.run'))->assertSessionHasNoErrors();
        $this->delete(route('admin.classrooms.destroy', $c))->assertSessionHasNoErrors();
        $this->assertSame(0, Classroom::count());
    }
}
