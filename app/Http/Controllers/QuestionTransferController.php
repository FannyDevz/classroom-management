<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Import / export soal ujian dalam format Excel (.xlsx) atau CSV. */
class QuestionTransferController extends Controller
{
    private const HEADERS = ['tipe', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'poin'];

    private const MAX_OPTIONS = 5;

    public function template()
    {
        $rows = [
            ['pg', 'Ibu kota Indonesia adalah…', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', '', 'B', 10],
            ['pg', '2 + 2 × 2 = …', '6', '8', '4', '10', '', 'A', 10],
            ['esai', 'Jelaskan proses fotosintesis secara singkat.', '', '', '', '', '', '', 20],
        ];

        return $this->download($rows, 'template-soal.xlsx', true);
    }

    public function export(Request $request, Exam $exam)
    {
        $this->owner($request, $exam);
        $rows = $exam->questions->map(function ($q) {
            $opts = array_pad(array_slice($q->options ?? [], 0, self::MAX_OPTIONS), self::MAX_OPTIONS, '');

            return [
                $q->type === 'pg' ? 'pg' : 'esai',
                $q->text,
                ...$opts,
                $q->type === 'pg' && $q->correct_option !== null ? chr(65 + $q->correct_option) : '',
                $q->points,
            ];
        })->all();

        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';
        $name = 'soal-'.\Illuminate\Support\Str::slug($exam->title).'.'.$format;

        return $format === 'csv' ? $this->csv($rows, $name) : $this->download($rows, $name);
    }

    public function import(Request $request, Exam $exam)
    {
        $this->owner($request, $exam);
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'mode' => ['required', 'in:tambah,ganti'],
        ]);

        try {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $reader = in_array($ext, ['csv', 'txt'], true)
                ? (new \PhpOffice\PhpSpreadsheet\Reader\Csv)->setInputEncoding('UTF-8')
                : IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($file->getRealPath())->getSheet(0);
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => __('File tidak bisa dibaca. Gunakan template yang disediakan.')]);
        }

        // cari baris header
        $headerIdx = null;
        foreach ($rows as $i => $r) {
            if (strtolower(trim((string) ($r[0] ?? ''))) === 'tipe') {
                $headerIdx = $i;
                break;
            }
        }
        if ($headerIdx === null) {
            return back()->withErrors(['file' => __('Kolom header tidak ditemukan. Baris header harus diawali "tipe".')]);
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[$headerIdx]);
        $col = array_flip($header);
        foreach (['tipe', 'pertanyaan'] as $req) {
            if (! isset($col[$req])) {
                return back()->withErrors(['file' => __('Kolom ":col" tidak ada.', ['col' => $req])]);
            }
        }

        $parsed = [];
        $errors = [];
        foreach (array_slice($rows, $headerIdx + 1, null, true) as $i => $r) {
            $line = $i + 1;
            $get = fn ($k) => isset($col[$k]) ? trim((string) ($r[$col[$k]] ?? '')) : '';
            $text = $get('pertanyaan');
            $type = strtolower($get('tipe'));
            if ($text === '' && $type === '') {
                continue; // baris kosong
            }
            $type = match ($type) {
                'pg', 'pilihan ganda', 'pilgan', 'mc' => 'pg',
                'esai', 'essay', 'uraian' => 'essay',
                default => null,
            };
            if (! $type) {
                $errors[] = __('Baris :line: tipe harus "pg" atau "esai".', ['line' => $line]);

                continue;
            }
            if ($text === '') {
                $errors[] = __('Baris :line: pertanyaan kosong.', ['line' => $line]);

                continue;
            }
            $points = $get('poin') === '' ? 1 : (int) $get('poin');

            $q = ['type' => $type, 'text' => $text, 'points' => max(0, $points), 'options' => null, 'correct_option' => null];
            if ($type === 'pg') {
                $options = [];
                $correct = null;
                $key = strtoupper($get('kunci'));
                foreach (range('a', chr(ord('a') + self::MAX_OPTIONS - 1)) as $letter) {
                    $opt = $get('opsi_'.$letter);
                    if ($opt !== '') {
                        if (strtoupper($letter) === $key) {
                            $correct = count($options);
                        }
                        $options[] = $opt;
                    }
                }
                if (count($options) < 2) {
                    $errors[] = __('Baris :line: soal PG minimal 2 opsi.', ['line' => $line]);

                    continue;
                }
                if ($correct === null) {
                    $errors[] = __('Baris :line: kunci ":key" tidak cocok dengan opsi yang terisi (isi A–E).', ['line' => $line, 'key' => $key]);

                    continue;
                }
                $q['options'] = $options;
                $q['correct_option'] = $correct;
            }
            $parsed[] = $q;
        }

        if ($errors) {
            return back()->withErrors(array_slice($errors, 0, 15) + (count($errors) > 15 ? [15 => __('…dan :n kesalahan lain.', ['n' => count($errors) - 15])] : []))
                ->with('import_failed', true);
        }
        if (! $parsed) {
            return back()->withErrors(['file' => __('Tidak ada soal yang terbaca.')]);
        }

        DB::transaction(function () use ($exam, $parsed, $request) {
            if ($request->input('mode') === 'ganti') {
                $exam->questions()->delete();
            }
            $pos = (int) $exam->questions()->max('position');
            foreach ($parsed as $q) {
                $exam->questions()->create($q + ['position' => ++$pos]);
            }
        });

        return redirect()->to(route('exams.edit', $exam).'#soal')->with('ok', __(':n soal berhasil diimpor.', ['n' => count($parsed)]));
    }

    // -----------------------------------------------------------------

    private function owner(Request $request, Exam $exam): void
    {
        abort_unless($exam->classroom->teacher_id === $request->user()->id, 403);
    }

    private function download(array $rows, string $filename, bool $withGuide = false)
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Soal');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->fromArray($rows, null, 'A2', true);

        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1677FF');
        foreach (['A' => 8, 'B' => 60, 'C' => 22, 'D' => 22, 'E' => 22, 'F' => 22, 'G' => 22, 'H' => 8, 'I' => 8] as $c => $w) {
            $sheet->getColumnDimension($c)->setWidth($w);
        }
        $sheet->getStyle('B:G')->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');

        // dropdown tipe & kunci
        foreach (['A' => '"pg,esai"', 'H' => '"A,B,C,D,E"'] as $c => $list) {
            $v = new DataValidation;
            $v->setType(DataValidation::TYPE_LIST)->setFormula1($list)->setShowDropDown(true)->setAllowBlank(true);
            $sheet->setDataValidation($c.'2:'.$c.'1000', $v);
        }

        if ($withGuide) {
            $guide = $book->createSheet()->setTitle(__('Petunjuk'));
            $guide->fromArray([
                [__('Petunjuk pengisian template soal')],
                [''],
                ['tipe', __('pg = pilihan ganda, esai = uraian (dinilai manual oleh guru)')],
                ['pertanyaan', __('Teks soal. Boleh berisi baris baru (Alt+Enter di Excel).')],
                ['opsi_a … opsi_e', __('Pilihan jawaban untuk soal pg. Minimal 2 opsi, kosongkan yang tidak dipakai. Untuk esai biarkan kosong.')],
                ['kunci', __('Huruf jawaban benar (A–E) untuk soal pg.')],
                ['poin', __('Bobot nilai soal (angka). Default 1 bila kosong.')],
                [''],
                [__('Jangan ubah nama kolom di baris pertama sheet "Soal". Hapus baris contoh sebelum mengimpor.')],
            ]);
            $guide->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $guide->getStyle('A3:A7')->getFont()->setBold(true);
            $guide->getColumnDimension('A')->setWidth(18);
            $guide->getColumnDimension('B')->setWidth(90);
            $book->setActiveSheetIndex(0);
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function csv(array $rows, string $filename)
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, self::HEADERS);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
