<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ProctorEvent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    private Exam $exam;

    private ExamAttempt $attempt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->exam = Exam::first();
        $siswa = User::where('email', 'siswa@example.com')->first();
        $this->attempt = $this->exam->attempts()->create(['student_id' => $siswa->id, 'started_at' => now()->subDays(10)->subHour(), 'deadline_at' => now()->subDays(10), 'submitted_at' => now()->subDays(10), 'submit_reason' => 'manual', 'question_order' => [], 'answers' => []]);
        foreach (['berkala', 'berkala', 'pindah_tab', 'wajah_hilang'] as $i => $type) {
            Storage::disk('local')->put($p = "snapshots/x/{$i}.webp", 'img');
            $this->attempt->events()->create(['type' => $type, 'is_violation' => $type === 'pindah_tab', 'image_path' => $p]);
        }
    }

    private function photos(): int
    {
        return $this->attempt->events()->whereNotNull('image_path')->count();
    }

    private function guru(): User
    {
        return User::where('email', 'guru@example.com')->first();
    }

    public function test_delete_selected_and_clear_photos_of_attempt(): void
    {
        $this->actingAs($this->guru());
        $first = $this->attempt->events()->first();
        $this->delete(route('results.photos.attempt', $this->attempt), ['scope' => 'terpilih', 'ids' => [$first->id]])->assertRedirect();
        $this->assertSame(3, $this->photos());
        Storage::disk('local')->assertMissing($first->image_path);
        $this->assertNotNull(ProctorEvent::find($first->id)); // log tetap ada

        $this->delete(route('results.photos.attempt', $this->attempt), ['scope' => 'berkala'])->assertRedirect();
        $this->assertSame(2, $this->photos()); // bukti pelanggaran & wajah tetap

        $this->delete(route('results.photos.attempt', $this->attempt), ['scope' => 'semua'])->assertRedirect();
        $this->assertSame(0, $this->photos());
    }

    public function test_bulk_clear_exam_and_guards(): void
    {
        $this->actingAs($this->guru());
        // bulk tanpa siswa terpilih ditolak (tidak boleh jadi "hapus semua")
        $this->delete(route('results.photos.exam', $this->exam), ['scope' => 'semua', 'bulk' => 1])->assertSessionHasErrors('attempts');
        $this->assertSame(4, $this->photos());

        $this->delete(route('results.photos.exam', $this->exam), ['scope' => 'semua', 'bulk' => 1, 'attempts' => [$this->attempt->id]])->assertRedirect();
        $this->assertSame(0, $this->photos());

        // siswa tidak boleh menghapus
        $this->actingAs(User::where('email', 'siswa@example.com')->first())
            ->delete(route('results.photos.exam', $this->exam), ['scope' => 'semua'])->assertForbidden();
    }

    public function test_scheduled_cleanup_respects_retention(): void
    {
        $this->exam->update(['photo_retention_days' => 30, 'photo_retention_scope' => 'berkala']);
        $this->artisan('foto:bersihkan')->assertSuccessful();
        $this->assertSame(4, $this->photos()); // baru 10 hari

        $this->exam->update(['photo_retention_days' => 7]);
        $this->artisan('foto:bersihkan')->assertSuccessful();
        $this->assertSame(2, $this->photos()); // hanya foto berkala yang dihapus

        $this->exam->update(['photo_retention_scope' => 'semua']);
        $this->artisan('foto:bersihkan')->assertSuccessful();
        $this->assertSame(0, $this->photos());
    }

    public function test_face_settings_saved_and_face_violation_counted(): void
    {
        $this->actingAs($this->guru())->put(route('exams.update', $this->exam), [
            'title' => 'U', 'duration_minutes' => 30, 'max_warnings' => 3, 'snapshot_interval_seconds' => 30,
            'face_check' => 'pelanggaran', 'photo_retention_days' => 14, 'photo_retention_scope' => 'semua',
        ])->assertSessionHasNoErrors();
        $this->exam->refresh();
        $this->assertSame(['pelanggaran', 14, 'semua'], [$this->exam->face_check, $this->exam->photo_retention_days, $this->exam->photo_retention_scope]);
        $this->get(route('exams.edit', $this->exam))->assertOk()->assertSee('Deteksi wajah');
        $this->get(route('results.index', $this->exam))->assertOk()->assertSee('foto pengawasan');
        $this->get(route('results.show', $this->attempt))->assertOk()->assertSee('Hapus terpilih');
    }
}
