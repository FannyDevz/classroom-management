<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ProctorEvent;
use App\Support\Webp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ExamTakeController extends Controller
{
    /** Jenis event yang dihitung sebagai pelanggaran (menambah peringatan). */
    private const VIOLATIONS = ['keluar_fullscreen', 'pindah_tab', 'inspect', 'kamera_mati', 'muat_ulang'];

    /** Pelanggaran beruntun dalam jendela ini dihitung satu (mis. Alt+Tab memicu blur + keluar fullscreen). */
    private const DEBOUNCE_SECONDS = 3;

    public function show(Request $request, Exam $exam)
    {
        $this->authorizeStudent($request, $exam);
        $attempt = $this->attempt($request, $exam);

        if ($attempt) {
            $this->closeIfExpired($attempt);
            if ($attempt->isFinished()) {
                return redirect()->route('take.result', $exam);
            }
        }

        $exam->loadCount('questions');

        return view('take.show', compact('exam', 'attempt'));
    }

    public function start(Request $request, Exam $exam)
    {
        $this->authorizeStudent($request, $exam);
        $request->validate(['image' => ['nullable', 'string']]);

        $attempt = $this->attempt($request, $exam);

        if (! $attempt) {
            abort_unless($exam->isOpen(), 403, __('Ujian belum dibuka atau sudah ditutup.'));

            $deadline = now()->addMinutes($exam->duration_minutes);
            if ($exam->closes_at && $exam->closes_at->lt($deadline)) {
                $deadline = $exam->closes_at->copy();
            }
            $order = $exam->questions->pluck('id')->all();
            if ($exam->shuffle_questions) {
                shuffle($order);
            }
            // urutan opsi per soal PG: daftar indeks asli. Jawaban disimpan sebagai indeks asli.
            $optionOrder = [];
            foreach ($exam->questions->where('type', 'pg') as $q) {
                $idx = array_keys($q->options ?? []);
                if ($exam->shuffle_options) {
                    shuffle($idx);
                }
                $optionOrder[$q->id] = $idx;
            }

            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $request->user()->id,
                'started_at' => now(),
                'deadline_at' => $deadline,
                'answers' => [],
                'question_order' => $order,
                'option_order' => $optionOrder,
            ]);
            $this->log($attempt, 'mulai', $request->input('image'), 'Siswa menyetujui perekaman & menyalakan kamera');
        } else {
            $this->closeIfExpired($attempt);
            if ($attempt->isFinished()) {
                return response()->json(['finished' => true, 'redirect' => route('take.result', $exam)]);
            }
            // melanjutkan percobaan yang sudah berjalan = halaman dimuat ulang / ditinggalkan
            $result = $this->registerViolation($attempt, 'muat_ulang', $request->input('image'), 'Melanjutkan ujian setelah halaman dimuat ulang');
            if ($result['finished']) {
                return response()->json($result);
            }
        }

        return response()->json($this->state($attempt->fresh()));
    }

    public function answer(Request $request, Exam $exam)
    {
        $attempt = $this->activeAttempt($request, $exam);
        if ($attempt instanceof \Illuminate\Http\JsonResponse) {
            return $attempt;
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer', Rule::in($attempt->question_order ?? [])],
            'value' => ['nullable', 'string', 'max:20000'],
        ]);

        // baca-ubah-tulis di dalam transaksi agar dua jawaban yang tersimpan bersamaan tidak saling menimpa
        DB::transaction(function () use ($attempt, $data) {
            $fresh = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->first();
            $answers = $fresh->answers ?? [];
            $answers[$data['question_id']] = $data['value'];
            $fresh->answers = $answers;
            $fresh->save();
        });

        return response()->json(['ok' => true, 'saved_at' => now()->format('H:i:s')]);
    }

    public function event(Request $request, Exam $exam)
    {
        $attempt = $this->activeAttempt($request, $exam);
        if ($attempt instanceof \Illuminate\Http\JsonResponse) {
            return $attempt;
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ProctorEvent::TYPES))],
            'image' => ['nullable', 'string'],
            'detail' => ['nullable', 'string', 'max:255'],
        ]);

        $faceViolation = in_array($data['type'], ['wajah_hilang', 'wajah_ganda'], true) && $exam->face_check === 'pelanggaran';
        if ($faceViolation || in_array($data['type'], self::VIOLATIONS, true)) {
            return response()->json($this->registerViolation($attempt, $data['type'], $data['image'] ?? null, $data['detail'] ?? null));
        }

        $this->log($attempt, $data['type'], $data['image'] ?? null, $data['detail'] ?? null);

        return response()->json(['finished' => false, 'violations' => $attempt->violations, 'max' => $exam->max_warnings]);
    }

    public function submit(Request $request, Exam $exam)
    {
        $attempt = $this->attempt($request, $exam);
        abort_unless($attempt, 404);

        if (! $attempt->isFinished()) {
            $attempt->finish($attempt->isExpired() ? 'waktu_habis' : 'manual');
            $this->log($attempt, 'selesai', null, ExamAttempt::REASONS[$attempt->submit_reason]);
        }

        return response()->json(['finished' => true, 'redirect' => route('take.result', $exam)]);
    }

    public function result(Request $request, Exam $exam)
    {
        $this->authorizeStudent($request, $exam);
        $attempt = $this->attempt($request, $exam);
        abort_unless($attempt, 404);
        $this->closeIfExpired($attempt);
        abort_unless($attempt->isFinished(), 404);
        $exam->load('questions');

        return view('take.result', compact('exam', 'attempt'));
    }

    // ---------------------------------------------------------------

    private function authorizeStudent(Request $request, Exam $exam): void
    {
        abort_unless($exam->published && $request->user()->canAccess($exam->classroom), 403);
    }

    private function attempt(Request $request, Exam $exam): ?ExamAttempt
    {
        return ExamAttempt::where('exam_id', $exam->id)->where('student_id', $request->user()->id)->first();
    }

    /** @return ExamAttempt|\Illuminate\Http\JsonResponse */
    private function activeAttempt(Request $request, Exam $exam)
    {
        $attempt = $this->attempt($request, $exam);
        abort_unless($attempt, 404);
        $this->closeIfExpired($attempt);
        if ($attempt->isFinished()) {
            return response()->json(['finished' => true, 'reason' => $attempt->submit_reason, 'redirect' => route('take.result', $exam)]);
        }

        return $attempt;
    }

    private function closeIfExpired(ExamAttempt $attempt): void
    {
        if (! $attempt->isFinished() && $attempt->isExpired()) {
            $attempt->finish('waktu_habis');
            $this->log($attempt, 'selesai', null, ExamAttempt::REASONS['waktu_habis']);
        }
    }

    private function registerViolation(ExamAttempt $attempt, string $type, ?string $image, ?string $detail): array
    {
        return DB::transaction(function () use ($attempt, $type, $image, $detail) {
            $attempt = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->first();
            $max = $attempt->exam->max_warnings;

            $recent = $attempt->events()
                ->where('is_violation', true)
                ->where('created_at', '>=', now()->subSeconds(self::DEBOUNCE_SECONDS))
                ->exists();

            $counted = ! $recent;
            $this->log($attempt, $type, $image, $detail, $counted);

            if ($counted) {
                $attempt->increment('violations');
            }

            if ($attempt->violations >= $max) {
                $attempt->finish('pelanggaran');
                $this->log($attempt, 'selesai', null, ExamAttempt::REASONS['pelanggaran']);
            }

            return [
                'finished' => $attempt->isFinished(),
                'counted' => $counted,
                'violations' => $attempt->violations,
                'max' => $max,
                'redirect' => route('take.result', $attempt->exam_id),
            ];
        });
    }

    private function log(ExamAttempt $attempt, string $type, ?string $image, ?string $detail, bool $violation = false): ProctorEvent
    {
        return $attempt->events()->create([
            'type' => $type,
            'is_violation' => $violation,
            'image_path' => $this->storeImage($attempt, $image),
            'detail' => $detail ? Str::limit($detail, 250) : null,
        ]);
    }

    /** Simpan data URL foto webcam sebagai WebP. Batas ~1.5 MB. */
    private function storeImage(ExamAttempt $attempt, ?string $dataUrl): ?string
    {
        if (! $dataUrl || ! preg_match('#^data:image/(jpeg|png|webp);base64,#', $dataUrl)) {
            return null;
        }
        $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($binary === false || strlen($binary) > 1_500_000) {
            return null;
        }
        $path = 'snapshots/'.$attempt->exam_id.'/'.$attempt->id.'/'.now()->format('His').'-'.Str::random(8).'.webp';

        return Webp::storeBinary($binary, $path, 960, 72);
    }

    private function state(ExamAttempt $attempt): array
    {
        $exam = $attempt->exam;
        $byId = $exam->questions->keyBy('id');
        $questions = collect($attempt->question_order ?? [])
            ->map(fn ($id) => $byId->get($id))
            ->filter()
            ->values()
            ->map(function ($q) use ($attempt) {
                $options = null;
                if ($q->type === 'pg') {
                    $order = $attempt->option_order[$q->id] ?? array_keys($q->options ?? []);
                    $options = collect($order)
                        ->filter(fn ($i) => isset($q->options[$i]))
                        ->map(fn ($i) => ['value' => $i, 'text' => $q->options[$i]])
                        ->values();
                }

                return ['id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'options' => $options, 'points' => $q->points];
            });

        return [
            'finished' => false,
            'questions' => $questions,
            'answers' => (object) ($attempt->answers ?? []),
            'remaining' => max(0, now()->diffInSeconds($attempt->deadline_at, false)),
            'violations' => $attempt->violations,
            'max' => $exam->max_warnings,
            'snapshot_interval' => $exam->snapshot_interval_seconds,
        ];
    }
}
