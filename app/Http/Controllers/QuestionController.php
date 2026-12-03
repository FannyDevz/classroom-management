<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    public function store(Request $request, Exam $exam)
    {
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
        $data = $this->validated($request);
        $data['position'] = (int) $exam->questions()->max('position') + 1;
        $exam->questions()->create($data);

        return redirect()->to(route('exams.edit', $exam).'#soal')->with('ok', __('Soal ditambahkan.'));
    }

    public function update(Request $request, Question $question)
    {
        abort_unless($question->exam->classroom->teacher_id === $request->user()->id, 403);
        $question->update($this->validated($request));

        return redirect()->to(route('exams.edit', $question->exam_id).'#q'.$question->id)->with('ok', __('Soal diperbarui.'));
    }

    public function destroy(Request $request, Question $question)
    {
        abort_unless($question->exam->classroom->teacher_id === $request->user()->id, 403);
        $examId = $question->exam_id;
        $question->delete();

        return redirect()->to(route('exams.edit', $examId).'#soal')->with('ok', __('Soal dihapus.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['pg', 'essay'])],
            'text' => ['required', 'string', 'max:10000'],
            'points' => ['required', 'integer', 'min:0', 'max:1000'],
            'options' => ['array', 'max:8'],
            'options.*' => ['nullable', 'string', 'max:2000'],
            'correct_option' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($data['type'] === 'pg') {
            // buang opsi kosong tapi pertahankan pemetaan kunci jawaban
            $raw = $data['options'] ?? [];
            $options = [];
            $correct = null;
            foreach ($raw as $i => $opt) {
                if (filled($opt)) {
                    if ((string) $i === (string) ($data['correct_option'] ?? '')) {
                        $correct = count($options);
                    }
                    $options[] = trim($opt);
                }
            }
            if (count($options) < 2) {
                throw \Illuminate\Validation\ValidationException::withMessages(['options' => __('Soal pilihan ganda minimal 2 opsi.')]);
            }
            if ($correct === null) {
                throw \Illuminate\Validation\ValidationException::withMessages(['correct_option' => __('Pilih kunci jawaban.')]);
            }
            $data['options'] = $options;
            $data['correct_option'] = $correct;
        } else {
            $data['options'] = null;
            $data['correct_option'] = null;
        }

        return $data;
    }
}
