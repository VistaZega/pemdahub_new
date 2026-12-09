<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AdditionalReportPeriod;
use App\Models\AdditionalReportSubject;
use App\Models\AdditionalReportScore;
use App\Services\AdditionalReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Models\AdditionalReportFitnessAssessment;
use Illuminate\Support\Facades\Storage;

class AdditionalReportController extends Controller
{
    /**
     * Halaman utama Rapor Mapel Tambahan.
     */
    public function index(
        Request $request,
        AdditionalReportService $service
    ) {
        $user = $request->user();

        $classrooms = $service->getHomeroomClassrooms($user);

        $selectedClassroomId = $request->integer('classroom_id') ?: null;
        $selectedSemesterId = $request->integer('semester_id') ?: null;

        $selectedClassroom = null;
        $semesters = collect();
        $period = null;
        $summary = null;

        if ($selectedClassroomId) {
            $selectedClassroom = $service->authorizeClassroom(
                $user,
                $selectedClassroomId
            );

            $semesters = $service->getSemestersForClass(
                $user,
                $selectedClassroomId
            );

            if ($selectedSemesterId) {
                if (!$semesters->contains('id', $selectedSemesterId)) {
                    abort(404, 'Semester tidak tersedia untuk kelas ini.');
                }

                $period = $service->getOrCreatePeriod(
                    $user,
                    $selectedClassroomId,
                    $selectedSemesterId
                );

                $summary = $service->getCompletionSummary($period);
            }
        }

        return view('guru.rapor_mapel_tambahan.index', compact(
            'classrooms',
            'selectedClassroom',
            'selectedClassroomId',
            'selectedSemesterId',
            'semesters',
            'period',
            'summary'
        ));
    }

    /**
     * Membuat atau mengambil periode rapor.
     */
    public function storePeriod(
        Request $request,
        AdditionalReportService $service
    ) {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $period = $service->getOrCreatePeriod(
            $request->user(),
            (int) $validated['classroom_id'],
            (int) $validated['semester_id']
        );

        return redirect()->route('guru.rapor-mapel-tambahan.index', [
            'classroom_id' => $period->classroom_id,
            'semester_id' => $period->semester_id,
        ])->with('success', 'Periode rapor berhasil disiapkan.');
    }

    /**
     * Menambahkan mata pelajaran tambahan.
     */
    public function storeSubject(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $validated = $request->validate([
            'subject_name' => ['required', 'string', 'max:150'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $service->createSubject(
            $request->user(),
            $period,
            $validated['subject_name'],
            (int) ($validated['display_order'] ?? 0)
        );

        return back()->with('success', 'Mata pelajaran tambahan berhasil ditambahkan.');
    }

    /**
     * Mengubah nama, urutan, atau status mata pelajaran.
     */
    public function updateSubject(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $validated = $request->validate([
            'subject_name' => ['sometimes', 'required', 'string', 'max:150'],
            'display_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        $service->updateSubject(
            $request->user(),
            $period,
            $subject,
            $validated
        );

        return back()->with('success', 'Pengaturan mata pelajaran berhasil diperbarui.');
    }

    /**
     * Halaman input nilai untuk satu mata pelajaran.
     */
    public function editScores(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);

        if (
            (int) $subject->additional_report_period_id !== (int) $period->id
        ) {
            abort(404, 'Mata pelajaran tidak ditemukan pada periode ini.');
        }

        $students = $service->getStudentsForPeriod($period);

        $scores = AdditionalReportScore::query()
            ->where('additional_report_subject_id', $subject->id)
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->keyBy('student_id');

        $isEditable = $period->isEditable();

        return view('guru.rapor_mapel_tambahan.scores', compact(
            'period',
            'subject',
            'students',
            'scores',
            'isEditable'
        ));
    }

    /**
     * Mengunduh template Excel yang sudah berisi identitas siswa pada kelas ini.
     */
    public function downloadScoreTemplate(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);
        abort_unless((int) $subject->additional_report_period_id === (int) $period->id, 404);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import Nilai');
        $sheet->fromArray([
            ['NIS', 'NISN', 'Nama Siswa', 'Kelas', 'Nilai Akhir', 'Deskripsi Capaian Kompetensi']
        ], null, 'A1');

        $className = $period->classroom->class_name ?? '';
        $students = $service->getStudentsForPeriod($period);
        $row = 2;
        foreach ($students as $student) {
            $sheet->fromArray([[
                $student->nis,
                $student->nisn,
                $student->full_name,
                $className,
                null,
                null,
            ]], null, 'A' . $row++);
        }

        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getAlignment()->setWrapText(true);
        foreach (['A' => 18, 'B' => 18, 'C' => 32, 'D' => 18, 'E' => 16, 'F' => 60] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A2');
        $sheet->getStyle('E2:E' . max(2, $row - 1))->getNumberFormat()->setFormatCode('0.00');

        $filename = 'Template-Nilai-' . \Illuminate\Support\Str::slug($subject->subject_name) . '.xlsx';
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Membaca Excel dan menampilkan pratinjau; belum menyimpan nilai.
     */
    public function previewScoreImport(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);
        $service->assertEditable($period);
        abort_unless((int) $subject->additional_report_period_id === (int) $period->id && $subject->is_active, 404);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File Excel tidak memiliki baris data siswa.']);
        }

        $headers = array_map(fn($value) => mb_strtolower(trim((string) $value)), array_shift($rows));
        $required = [
            'nis' => 'nis',
            'nisn' => 'nisn',
            'nama siswa' => 'name',
            'kelas' => 'class',
            'nilai akhir' => 'score',
            'deskripsi capaian kompetensi' => 'description',
        ];
        $map = [];
        foreach ($required as $header => $key) {
            $index = array_search($header, $headers, true);
            if ($index === false) {
                return back()->withErrors(['file' => "Kolom wajib '{$header}' tidak ditemukan. Unduh template terbaru."]);
            }
            $map[$key] = $index;
        }

        $students = $service->getStudentsForPeriod($period);

        // Gunakan groupBy, bukan keyBy, agar identitas ganda tidak diam-diam
        // menunjuk ke siswa terakhir. NISN menjadi identitas utama.
        $normalizeIdentity = static fn($value) => trim((string) $value);
        $byNis = $students
            ->filter(fn($student) => filled($student->nis))
            ->groupBy(fn($student) => $normalizeIdentity($student->nis));
        $byNisn = $students
            ->filter(fn($student) => filled($student->nisn))
            ->groupBy(fn($student) => $normalizeIdentity($student->nisn));
        $preview = [];
        $seen = [];
        $line = 1;

        foreach ($rows as $cells) {
            $line++;
            $nis = trim((string) ($cells[$map['nis']] ?? ''));
            $nisn = trim((string) ($cells[$map['nisn']] ?? ''));
            $name = trim((string) ($cells[$map['name']] ?? ''));
            $class = trim((string) ($cells[$map['class']] ?? ''));
            $scoreRaw = trim((string) ($cells[$map['score']] ?? ''));
            $description = trim((string) ($cells[$map['description']] ?? ''));

            if ($nis === '' && $nisn === '' && $name === '' && $scoreRaw === '' && $description === '') {
                continue;
            }

            $nisMatches = $nis !== '' ? $byNis->get($nis, collect()) : collect();
            $nisnMatches = $nisn !== '' ? $byNisn->get($nisn, collect()) : collect();
            $student = null;
            $error = null;

            // NISN diprioritaskan karena NIS pada sebagian data sekolah dapat
            // terduplikasi. NIS tetap diperiksa sebagai validasi tambahan.
            if ($nis === '' && $nisn === '') {
                $error = 'NIS atau NISN wajib diisi.';
            } elseif ($nisn !== '') {
                if ($nisnMatches->isEmpty()) {
                    $error = 'NISN tidak ditemukan pada daftar siswa kelas ini.';
                } elseif ($nisnMatches->count() > 1) {
                    $error = 'NISN terduplikasi pada data siswa. Periksa data induk siswa.';
                } else {
                    $student = $nisnMatches->first();

                    if ($nis !== '' && $normalizeIdentity($student->nis) !== $nis) {
                        $error = 'NIS tidak sesuai dengan siswa yang ditemukan melalui NISN.';
                    }
                }
            } else {
                if ($nisMatches->isEmpty()) {
                    $error = 'NIS tidak ditemukan pada daftar siswa kelas ini.';
                } elseif ($nisMatches->count() > 1) {
                    $error = 'NIS terduplikasi. Isi NISN agar siswa dapat dikenali dengan tepat.';
                } else {
                    $student = $nisMatches->first();
                }
            }

            if (!$error && $student) {
                if (mb_strtolower(trim($student->full_name)) !== mb_strtolower($name)) {
                    $error = 'Nama siswa tidak sesuai dengan NISN/NIS.';
                } elseif ($class !== '' && mb_strtolower($class) !== mb_strtolower((string) $period->classroom->class_name)) {
                    $error = 'Nama kelas tidak sesuai dengan periode yang dipilih.';
                } elseif ($scoreRaw !== '' && (!is_numeric(str_replace(',', '.', $scoreRaw)) || (float) str_replace(',', '.', $scoreRaw) < 0 || (float) str_replace(',', '.', $scoreRaw) > 100)) {
                    $error = 'Nilai harus berupa angka 0 sampai 100.';
                } elseif ($scoreRaw === '' || $description === '') {
                    $error = 'Nilai akhir dan deskripsi wajib diisi.';
                } elseif (isset($seen[$student->id])) {
                    $error = 'Siswa tercantum lebih dari satu kali.';
                }
            }

            if ($student) {
                $seen[$student->id] = true;
            }

            $preview[] = [
                'line' => $line,
                'student_id' => $error ? null : $student?->id,
                'nis' => $nis,
                'nisn' => $nisn,
                'name' => $name,
                'score' => $scoreRaw === '' ? null : (float) str_replace(',', '.', $scoreRaw),
                'description' => $description,
                'error' => $error,
            ];
        }

        if (empty($preview)) {
            return back()->withErrors(['file' => 'Tidak ada baris nilai yang dapat diproses.']);
        }

        $token = (string) \Illuminate\Support\Str::uuid();
        session()->put('additional_report_import.' . $token, [
            'period_id' => $period->id,
            'subject_id' => $subject->id,
            'filename' => $request->file('file')->getClientOriginalName(),
            'rows' => $preview,
        ]);

        return view('guru.rapor_mapel_tambahan.import-preview', compact('period', 'subject', 'preview', 'token'));
    }

    /**
     * Menyimpan hanya hasil pratinjau yang seluruh barisnya valid.
     */
    public function commitScoreImport(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);
        $service->assertEditable($period);
        $validated = $request->validate(['token' => ['required', 'uuid']]);
        $key = 'additional_report_import.' . $validated['token'];
        $batch = session()->get($key);

        abort_unless(
            $batch
                && (int) $batch['period_id'] === (int) $period->id
                && (int) $batch['subject_id'] === (int) $subject->id,
            419,
            'Pratinjau import sudah kedaluwarsa. Silakan unggah ulang file.'
        );

        $invalid = collect($batch['rows'])->whereNotNull('error');
        if ($invalid->isNotEmpty()) {
            return back()->withErrors(['import' => 'Masih ada ' . $invalid->count() . ' baris tidak valid. Perbaiki Excel lalu unggah ulang.']);
        }

        $rows = collect($batch['rows'])->map(fn($row) => [
            'student_id' => $row['student_id'],
            'final_score' => $row['score'],
            'competency_description' => $row['description'],
        ])->all();

        $batchId = DB::table('additional_report_import_batches')->insertGetId([
            'additional_report_subject_id' => $subject->id,
            'uploaded_by' => $request->user()->id,
            'original_filename' => mb_substr($batch['filename'], 0, 255),
            'file_sha256' => null,
            'total_rows' => count($rows),
            'valid_rows' => count($rows),
            'invalid_rows' => 0,
            'status' => 'imported',
            'summary' => json_encode(['source' => 'excel', 'rows' => count($rows)]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $saved = $service->saveBulkScores($request->user(), $period, $subject, $rows);
        AdditionalReportScore::query()
            ->where('additional_report_subject_id', $subject->id)
            ->whereIn('student_id', collect($rows)->pluck('student_id'))
            ->update(['import_batch_id' => $batchId]);

        session()->forget($key);

        return redirect()->route('guru.rapor-mapel-tambahan.scores.edit', [$period, $subject])
            ->with('success', "Import berhasil. {$saved} nilai siswa diperbarui.");
    }

    /**
     * Menyimpan nilai banyak siswa sekaligus.
     */
    public function saveScores(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        AdditionalReportService $service
    ) {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.student_id' => ['required', 'integer'],
            'rows.*.final_score' => ['nullable', 'numeric', 'between:0,100'],
            'rows.*.competency_description' => ['nullable', 'string', 'max:5000'],
        ]);

        $saved = $service->saveBulkScores(
            $request->user(),
            $period,
            $subject,
            $validated['rows']
        );

        return back()->with(
            'success',
            "Berhasil menyimpan {$saved} data nilai."
        );
    }

    private function isTkrFitnessClass(?string $className, ?int $gradeLevel = null): bool
    {
        $name = preg_replace('/\s+/', ' ', strtoupper(trim((string) $className)));

        return in_array($name, [
            'X TKR INDUSTRI',
            'XI TKR INDUSTRI',
            'XI TKR 1',
        ], true) && ($gradeLevel === null || in_array($gradeLevel, [10, 11], true));
    }

    /**
     * Memastikan periode berasal dari kelas X atau XI TKR INDUSTRI.
     */
    private function ensureTkrIndustryPeriod(AdditionalReportPeriod $period): void
    {
        $period->loadMissing('classroom');

        $className = mb_strtoupper(
            trim($period->classroom?->class_name ?? '')
        );

        abort_unless(
            $this->isTkrFitnessClass(
                $className,
                (int) $period->classroom->grade_level
            ),
            404,
            'Fitur Kesamaptaan hanya tersedia untuk kelas X dan XI TKR Industri.'
        );
    }

    /**
     * Halaman input Kesamaptaan seluruh siswa.
     */
    public function editFitness(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);
        $this->ensureTkrIndustryPeriod($period);

        $students = $service->getStudentsForPeriod($period);

        $assessments = AdditionalReportFitnessAssessment::query()
            ->where('additional_report_period_id', $period->id)
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->groupBy('student_id');

        $items = [
            'tinggi_badan' => 'Tinggi Badan',
            'berat_badan' => 'Berat Badan',
            'lari' => 'Lari',
            'push_up' => 'Push Up',
            'sit_up' => 'Sit Up',
            'pull_up' => 'Pull Up',
            'denyut_jantung' => 'Denyut Jantung',
        ];

        $isEditable = $period->isEditable();

        return view('guru.rapor_mapel_tambahan.kesamaptaan', compact(
            'period',
            'students',
            'assessments',
            'items',
            'isEditable'
        ));
    }

    /**
     * Menyimpan data Kesamaptaan seluruh siswa.
     */
    public function saveFitness(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);
        $service->assertEditable($period);
        $this->ensureTkrIndustryPeriod($period);

        $items = [
            'tinggi_badan',
            'berat_badan',
            'lari',
            'push_up',
            'sit_up',
            'pull_up',
            'denyut_jantung',
        ];

        $validated = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*' => ['array'],
            'rows.*.*.initial_value' => ['nullable', 'string', 'max:100'],
            'rows.*.*.final_value' => ['nullable', 'string', 'max:100'],
            'rows.*.*.minimum_target' => ['nullable', 'string', 'max:100'],
        ]);

        $students = $service->getStudentsForPeriod($period);
        $studentIds = $students->modelKeys();
        $rows = $validated['rows'];

        foreach (array_keys($rows) as $studentId) {
            if (!in_array((int) $studentId, $studentIds, true)) {
                abort(422, 'Data siswa tidak sesuai dengan kelas pada periode ini.');
            }
        }

        $saved = 0;

        DB::transaction(function () use (
            $rows,
            $items,
            $studentIds,
            $period,
            $request,
            &$saved
        ) {
            foreach ($studentIds as $studentId) {
                foreach ($items as $itemKey) {
                    $data = $rows[$studentId][$itemKey] ?? [];

                    $initial = trim((string) ($data['initial_value'] ?? ''));
                    $final = trim((string) ($data['final_value'] ?? ''));
                    $target = trim((string) ($data['minimum_target'] ?? ''));

                    if ($initial === '' && $final === '' && $target === '') {
                        continue;
                    }

                    AdditionalReportFitnessAssessment::updateOrCreate(
                        [
                            'additional_report_period_id' => $period->id,
                            'student_id' => $studentId,
                            'item_key' => $itemKey,
                        ],
                        [
                            'initial_value' => $initial !== '' ? $initial : null,
                            'final_value' => $final !== '' ? $final : null,
                            'minimum_target' => $target !== '' ? $target : null,
                            'updated_by' => $request->user()->id,
                            'created_by' => $request->user()->id,
                        ]
                    );

                    $saved++;
                }
            }
        });

        return back()->with(
            'success',
            "Data Kesamaptaan berhasil disimpan. {$saved} data diperbarui."
        );
    }

    /**
     * Finalisasi seluruh rapor tambahan dalam satu periode.
     */
    public function finalize(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $service->finalizePeriod(
            $request->user(),
            $period
        );

        return redirect()->route('guru.rapor-mapel-tambahan.index', [
            'classroom_id' => $period->classroom_id,
            'semester_id' => $period->semester_id,
        ])->with('success', 'Rapor mata pelajaran tambahan berhasil difinalisasi.');
    }

    /**
     * Membuka kembali periode yang sudah difinalisasi.
     */
    public function reopen(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $service->reopenPeriod(
            $request->user(),
            $period,
            $validated['reason']
        );

        return redirect()->route('guru.rapor-mapel-tambahan.index', [
            'classroom_id' => $period->classroom_id,
            'semester_id' => $period->semester_id,
        ])->with('success', 'Periode rapor berhasil dibuka kembali.');
    }


    /**
     * Export Word seluruh siswa dalam satu dokumen.
     */
    public function exportClassWord(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);

        if ($period->status !== 'finalized') {
            return back()->with(
                'error',
                'Periode rapor harus difinalisasi sebelum diekspor.'
            );
        }

        $students = $service->getStudentsForPeriod($period);

        if ($students->isEmpty()) {
            return back()->with('error', 'Tidak ada siswa untuk diekspor.');
        }

        return $this->generateWordReport(
            $period,
            $students,
            'Rapor-Mapel-Tambahan-Kelas.docx'
        );
    }

    /**
     * Export Word satu siswa.
     */
    public function exportStudentWord(
        Request $request,
        AdditionalReportPeriod $period,
        Student $student,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);

        if ($period->status !== 'finalized') {
            return back()->with(
                'error',
                'Periode rapor harus difinalisasi sebelum diekspor.'
            );
        }

        $students = $service->getStudentsForPeriod($period);

        if (!$students->contains('id', $student->id)) {
            abort(404, 'Siswa tidak terdaftar pada periode rapor ini.');
        }

        return $this->generateWordReport(
            $period,
            collect([$student]),
            'Rapor-Mapel-Tambahan-' . \Illuminate\Support\Str::slug($student->full_name) . '.docx'
        );
    }

    /**
     * Membuat dokumen Word berdasarkan template master sekolah.
     * Setiap siswa diproses dari template yang sama agar format tetap konsisten.
     */
    private function generateWordReport(
        AdditionalReportPeriod $period,
        $students,
        string $downloadName
    ) {
        $period->loadMissing([
            'classroom.homeroomTeacher',
            'semester.academicYear',
        ]);

        $classroom = $period->classroom;
        $semester = $period->semester;
        $academicYear = $semester?->academicYear;
        $homeroomTeacher = $classroom?->homeroomTeacher;
        $className = trim($classroom?->class_name ?? '');
        $gradeLevel = (int) ($classroom?->grade_level ?? 0);

        // Template khusus hanya untuk X dan XI TKR INDUSTRI.
        $isTkrIndustry = $this->isTkrFitnessClass($className, $gradeLevel);

        $templateFile = $isTkrIndustry
            ? 'template_rapor_mapel_tambahan_tkr_industri.docx'
            : 'template_rapor_mapel_tambahan_master.docx';

        $templatePath = storage_path('app/templates/' . $templateFile);

        abort_unless(
            is_file($templatePath),
            500,
            'Template Word tidak ditemukan: ' . $templatePath
        );

        $homeroomTeacherName = $homeroomTeacher?->name
            ?? $homeroomTeacher?->full_name
            ?? $homeroomTeacher?->teacher_name
            ?? '-';

        $semesterName = $semester?->semester_name
            ?? $semester?->name
            ?? $semester?->semester
            ?? '-';

        $academicYearName = $academicYear?->year_name
            ?? $academicYear?->name
            ?? $academicYear?->academic_year
            ?? '-';

        $phase = match ($gradeLevel) {
            10 => 'E',
            11, 12 => 'F',
            default => '-',
        };

        $subjects = $period->subjects()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        // Ambil semua data Kesamaptaan sekaligus, hanya untuk template khusus.
        $fitnessByStudent = collect();
        if ($isTkrIndustry) {
            $fitnessByStudent = AdditionalReportFitnessAssessment::query()
                ->where('additional_report_period_id', $period->id)
                ->whereIn('student_id', $students->modelKeys())
                ->get()
                ->groupBy('student_id')
                ->map(fn ($rows) => $rows->keyBy('item_key'));
        }

        $fitnessItems = $this->fitnessItems();
        $tempDirectory = storage_path('app/temp');

        if (!is_dir($tempDirectory)) {
            mkdir($tempDirectory, 0755, true);
        }

        $generatedFiles = [];
        $outputPath = $tempDirectory . DIRECTORY_SEPARATOR
            . uniqid('rapor_gabungan_', true) . '.docx';

        try {
            foreach ($students->values() as $student) {
                $processor = new TemplateProcessor($templatePath);

                // Satu baris minimal dipertahankan agar template tetap valid
                // ketika wali kelas belum menambahkan mata pelajaran.
                $subjectCount = $subjects->count();
                $subjectRows = max(1, $subjectCount);
                $processor->cloneRow('no', $subjectRows);

                $nis = $student->nis ?? '-';
                $nisn = $student->nisn ?? '-';

                $values = [
                    'student_name' => $student->full_name ?? '-',
                    'class_name' => $className ?: '-',
                    'nis_nisn' => trim($nis . ' / ' . $nisn, ' /'),
                    'phase' => $phase,
                    'semester' => $semesterName,
                    'academic_year' => $academicYearName,
                    'report_date' => now()->translatedFormat('d F Y'),
                    'homeroom_teacher' => $homeroomTeacherName,
                ];

                foreach ($values as $key => $value) {
                    $processor->setValue($key, $this->cleanWordValue($value));
                }

                if ($subjects->isEmpty()) {
                    $processor->setValue('no#1', '-');
                    $processor->setValue('subject_name#1', '-');
                    $processor->setValue('score#1', '-');
                    $processor->setValue('competency#1', '-');
                } else {
                    foreach ($subjects->values() as $subjectIndex => $subject) {
                        $row = $subjectIndex + 1;
                        $score = $subject->scores()
                            ->where('student_id', $student->id)
                            ->first();

                        $processor->setValue('no#' . $row, (string) $row);
                        $processor->setValue(
                            'subject_name#' . $row,
                            $this->cleanWordValue($subject->subject_name ?? '-')
                        );
                        $processor->setValue(
                            'score#' . $row,
                            $this->cleanWordValue(
                                $score?->final_score !== null
                                    ? (string) $score->final_score
                                    : '-'
                            )
                        );
                        $processor->setValue(
                            'competency#' . $row,
                            $this->cleanWordValue(
                                $score?->competency_description ?? '-'
                            )
                        );
                    }
                }

                if ($isTkrIndustry) {
                    // Nomor Kesamaptaan selalu setelah jumlah mapel yang sebenarnya.
                    $processor->setValue('fitness_no', (string) ($subjectCount + 1));

                    $studentFitness = $fitnessByStudent->get($student->id, collect());

                    foreach ($fitnessItems as $itemKey => $itemLabel) {
                        $assessment = $studentFitness->get($itemKey);
                        $placeholderKey = 'fitness_' . $itemKey;

                        $processor->setValue(
                            $placeholderKey . '_initial',
                            $this->cleanWordValue($assessment?->initial_value ?? '-')
                        );
                        $processor->setValue(
                            $placeholderKey . '_final',
                            $this->cleanWordValue($assessment?->final_value ?? '-')
                        );
                        $processor->setValue(
                            $placeholderKey . '_target',
                            $this->cleanWordValue($assessment?->minimum_target ?? '-')
                        );
                    }
                }

                $studentFile = $tempDirectory . DIRECTORY_SEPARATOR
                    . uniqid('rapor_siswa_', true) . '.docx';

                $processor->saveAs($studentFile);

                // Placeholder class_name pada text box footer template master
                // dapat terpecah ke beberapa run; helper ini mempertahankan formatnya.
                $this->replaceSplitWordPlaceholder(
                    $studentFile,
                    '${class_name}',
                    $className ?: '-'
                );

                $generatedFiles[] = $studentFile;
            }

            $this->mergeWordDocuments($generatedFiles, $outputPath);

            return response()
                ->download($outputPath, $downloadName)
                ->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            foreach ($generatedFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }

            if (is_file($outputPath)) {
                @unlink($outputPath);
            }

            throw $exception;
        } finally {
            foreach ($generatedFiles as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    /**
     * Membersihkan nilai agar aman dimasukkan ke placeholder Word.
     */
    private function cleanWordValue($value): string
    {
        return trim((string) $value);
    }

    /**
     * Mengganti placeholder yang terpecah ke beberapa elemen w:t.
     * Dibutuhkan untuk placeholder class_name pada text box template asli.
     */
    private function replaceSplitWordPlaceholder(
        string $docxPath,
        string $placeholder,
        string $replacement
    ): void {
        $zip = new \ZipArchive();

        if ($zip->open($docxPath) !== true) {
            throw new \RuntimeException('Dokumen Word gagal dibuka untuk pemrosesan.');
        }

        $xml = $zip->getFromName('word/document.xml');

        if ($xml === false) {
            $zip->close();
            throw new \RuntimeException('Isi utama dokumen Word tidak ditemukan.');
        }

        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (!$dom->loadXML($xml)) {
            $zip->close();
            throw new \RuntimeException('Struktur XML dokumen Word tidak valid.');
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace(
            'w',
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
        );

        $paragraphs = $xpath->query('//w:p');

        foreach ($paragraphs as $paragraph) {
            // Ulangi karena placeholder di text box bisa terpecah ke beberapa run.
            // Hanya run yang memuat placeholder yang diubah; teks lain dan
            // format tiap run tetap dipertahankan.
            while (true) {
                $textNodes = $xpath->query('.//w:t', $paragraph);

                if ($textNodes->length === 0) {
                    break;
                }

                $combined = '';
                $nodeValues = [];

                foreach ($textNodes as $textNode) {
                    $nodeValues[] = $textNode->textContent;
                    $combined .= $textNode->textContent;
                }

                $position = strpos($combined, $placeholder);

                if ($position === false) {
                    break;
                }

                $matchEnd = $position + strlen($placeholder);
                $cursor = 0;
                $startNodeIndex = null;
                $endNodeIndex = null;
                $startOffset = 0;
                $endOffset = 0;

                foreach ($nodeValues as $nodeIndex => $nodeValue) {
                    $nodeStart = $cursor;
                    $nodeEnd = $cursor + strlen($nodeValue);

                    if (
                        $startNodeIndex === null
                        && $position >= $nodeStart
                        && $position < $nodeEnd
                    ) {
                        $startNodeIndex = $nodeIndex;
                        $startOffset = $position - $nodeStart;
                    }

                    if (
                        $matchEnd > $nodeStart
                        && $matchEnd <= $nodeEnd
                    ) {
                        $endNodeIndex = $nodeIndex;
                        $endOffset = $matchEnd - $nodeStart;
                        break;
                    }

                    $cursor = $nodeEnd;
                }

                if ($startNodeIndex === null || $endNodeIndex === null) {
                    break;
                }

                if ($startNodeIndex === $endNodeIndex) {
                    $value = $nodeValues[$startNodeIndex];
                    $textNodes->item($startNodeIndex)->nodeValue =
                        substr($value, 0, $startOffset)
                        . $replacement
                        . substr($value, $endOffset);
                } else {
                    $startValue = $nodeValues[$startNodeIndex];
                    $endValue = $nodeValues[$endNodeIndex];

                    $textNodes->item($startNodeIndex)->nodeValue =
                        substr($startValue, 0, $startOffset) . $replacement;

                    for (
                        $i = $startNodeIndex + 1;
                        $i < $endNodeIndex;
                        $i++
                    ) {
                        $textNodes->item($i)->nodeValue = '';
                    }

                    $textNodes->item($endNodeIndex)->nodeValue =
                        substr($endValue, $endOffset);
                }
            }
        }

        $zip->addFromString('word/document.xml', $dom->saveXML());
        $zip->close();
    }

    /**
     * Menggabungkan dokumen per siswa dengan mempertahankan XML, tabel,
     * text box, style, dan relasi dari template master yang sama.
     */
    private function mergeWordDocuments(array $files, string $outputPath): void
    {
        if (empty($files)) {
            throw new \RuntimeException('Tidak ada dokumen siswa yang dapat digabungkan.');
        }

        if (!copy($files[0], $outputPath)) {
            throw new \RuntimeException('Dokumen Word gabungan gagal dibuat.');
        }

        if (count($files) === 1) {
            return;
        }

        $outputZip = new \ZipArchive();

        if ($outputZip->open($outputPath) !== true) {
            throw new \RuntimeException('Dokumen Word gabungan gagal dibuka.');
        }

        $baseXml = $outputZip->getFromName('word/document.xml');
        if ($baseXml === false) {
            $outputZip->close();
            throw new \RuntimeException('XML dokumen utama tidak ditemukan.');
        }

        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (!$dom->loadXML($baseXml)) {
            $outputZip->close();
            throw new \RuntimeException('XML dokumen utama tidak valid.');
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace(
            'w',
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
        );

        $body = $xpath->query('/w:document/w:body')->item(0);
        if (!$body) {
            $outputZip->close();
            throw new \RuntimeException('Elemen body dokumen Word tidak ditemukan.');
        }

        $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $sectionProperties = null;

        foreach (iterator_to_array($body->childNodes) as $child) {
            if (
                $child instanceof \DOMElement
                && $child->namespaceURI === $namespace
                && $child->localName === 'sectPr'
            ) {
                $sectionProperties = $child;
                $body->removeChild($child);
                break;
            }
        }

        for ($fileIndex = 1; $fileIndex < count($files); $fileIndex++) {
            // Page break sebelum halaman siswa berikutnya.
            $pageBreakParagraph = $dom->createElementNS($namespace, 'w:p');
            $run = $dom->createElementNS($namespace, 'w:r');
            $break = $dom->createElementNS($namespace, 'w:br');
            $break->setAttributeNS(
                'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
                'w:type',
                'page'
            );
            $run->appendChild($break);
            $pageBreakParagraph->appendChild($run);
            $body->appendChild($pageBreakParagraph);

            $sourceZip = new \ZipArchive();

            if ($sourceZip->open($files[$fileIndex]) !== true) {
                $outputZip->close();
                throw new \RuntimeException('Salah satu dokumen siswa gagal dibuka.');
            }

            $sourceXml = $sourceZip->getFromName('word/document.xml');
            $sourceZip->close();

            if ($sourceXml === false) {
                $outputZip->close();
                throw new \RuntimeException('XML dokumen siswa tidak ditemukan.');
            }

            $sourceDom = new \DOMDocument();
            $sourceDom->preserveWhiteSpace = true;

            if (!$sourceDom->loadXML($sourceXml)) {
                $outputZip->close();
                throw new \RuntimeException('XML salah satu dokumen siswa tidak valid.');
            }

            $sourceXpath = new \DOMXPath($sourceDom);
            $sourceXpath->registerNamespace('w', $namespace);
            $sourceBody = $sourceXpath->query('/w:document/w:body')->item(0);

            foreach (iterator_to_array($sourceBody->childNodes) as $sourceChild) {
                if (
                    $sourceChild instanceof \DOMElement
                    && $sourceChild->namespaceURI === $namespace
                    && $sourceChild->localName === 'sectPr'
                ) {
                    continue;
                }

                $body->appendChild(
                    $dom->importNode($sourceChild, true)
                );
            }
        }

        if ($sectionProperties) {
            $body->appendChild($sectionProperties);
        }

        $outputZip->addFromString('word/document.xml', $dom->saveXML());
        $outputZip->close();
    }


    /**
     * Download template Excel Kesamaptaan.
     * Khusus kelas X dan XI TKR Industri.
     */
    public function downloadFitnessTemplate(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $service->authorizePeriod($request->user(), $period);

        $classroom = $period->classroom;
        $className = strtoupper(trim($classroom->class_name ?? ''));

        abort_unless(
            $this->isTkrFitnessClass($className),
            404,
            'Template hanya tersedia untuk kelas X dan XI TKR Industri.'
        );

        $service->assertEditable($period);

        $students = $service->getStudentsForPeriod($period);

        abort_if($students->isEmpty(), 422, 'Tidak ada siswa aktif.');

        $items = [
            'Tinggi Badan',
            'Berat Badan',
            'Lari',
            'Push Up',
            'Sit Up',
            'Pull Up',
            'Denyut Jantung',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kesamaptaan');

        $headers = [
            'No',
            'Student ID',
            'NIS',
            'NISN',
            'Nama Siswa',
            'Kelas',
        ];

        foreach ($items as $item) {
            $headers[] = $item . ' - Data Awal';
            $headers[] = $item . ' - Data Akhir';
            $headers[] = $item . ' - Target Akhir Minimal';
        }

        $sheet->fromArray([$headers], null, 'A1');

        $row = 2;

        foreach ($students as $index => $student) {
            $data = [
                $index + 1,
                $student->id,
                $student->nis,
                $student->nisn,
                $student->full_name,
                $classroom->class_name,
            ];

            // 21 kolom nilai dikosongkan.
            for ($i = 0; $i < 21; $i++) {
                $data[] = null;
            }

            $sheet->fromArray([$data], null, 'A' . $row);
            $row++;
        }

        $lastRow = max(2, $row - 1);

        $sheet->getStyle('A1:AA1')->getFont()->setBold(true);
        $sheet->getStyle('A1:AA1')->getAlignment()
            ->setWrapText(true)
            ->setVertical('center');

        $sheet->getStyle('A1:AA' . $lastRow)
            ->getBorders()->getAllBorders()
            ->setBorderStyle(
                \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
            );

        $sheet->getRowDimension(1)->setRowHeight(42);

        foreach (
            [
                'A' => 7,
                'B' => 12,
                'C' => 15,
                'D' => 15,
                'E' => 30,
                'F' => 20,
            ] as $column => $width
        ) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        foreach (range('G', 'Z') as $column) {
            $sheet->getColumnDimension($column)->setWidth(18);
        }

        $sheet->getColumnDimension('AA')->setWidth(24);
        $sheet->freezePane('G2');
        $sheet->setAutoFilter('A1:AA' . $lastRow);

        $filename = 'Template-Kesamaptaan-'
            . \Illuminate\Support\Str::slug($classroom->class_name)
            . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' =>
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function fitnessItems(): array
    {
        return [
            'tinggi_badan' => 'Tinggi Badan',
            'berat_badan' => 'Berat Badan',
            'lari' => 'Lari',
            'push_up' => 'Push Up',
            'sit_up' => 'Sit Up',
            'pull_up' => 'Pull Up',
            'denyut_jantung' => 'Denyut Jantung',
        ];
    }

    private function authorizeFitnessPeriod(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ): void {
        $service->authorizePeriod($request->user(), $period);

        abort_unless(
            $period->isEditable(),
            403,
            'Periode rapor sudah difinalisasi.'
        );

        $className = strtoupper(trim($period->classroom->class_name ?? ''));

        abort_unless(
            $this->isTkrFitnessClass($className),
            404,
            'Fitur hanya tersedia untuk kelas X dan XI TKR Industri.'
        );
    }

    /**
     * Membaca Excel dan menampilkan pratinjau import Kesamaptaan.
     */
    public function previewFitnessImport(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $this->authorizeFitnessPeriod($request, $period, $service);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $students = $service->getStudentsForPeriod($period)->keyBy('id');

        $spreadsheet = IOFactory::load(
            $request->file('file')->getRealPath()
        );

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        if (count($rows) < 2) {
            return back()->withErrors([
                'file' => 'File Excel tidak memiliki data siswa.'
            ]);
        }

        $items = $this->fitnessItems();

        $expectedHeaders = [
            'No',
            'Student ID',
            'NIS',
            'NISN',
            'Nama Siswa',
            'Kelas',
        ];

        foreach ($items as $label) {
            $expectedHeaders[] = $label . ' - Data Awal';
            $expectedHeaders[] = $label . ' - Data Akhir';
            $expectedHeaders[] = $label . ' - Target Akhir Minimal';
        }

        $headers = array_map(
            fn($value) => trim((string) $value),
            array_shift($rows)
        );

        if ($headers !== $expectedHeaders) {
            return back()->withErrors([
                'file' => 'Format kolom tidak sesuai. Silakan download template terbaru.'
            ]);
        }

        $preview = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            if (count(array_filter($row, fn($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }

            $studentId = (int) ($row[1] ?? 0);
            $student = $students->get($studentId);
            $error = null;
            $measurements = [];
            $column = 6;

            if (!$student) {
                $error = 'Student ID tidak ditemukan dalam kelas ini.';
            } elseif (
                trim((string) ($row[2] ?? '')) !== trim((string) $student->nis)
                || trim((string) ($row[3] ?? '')) !== trim((string) $student->nisn)
                || trim((string) ($row[4] ?? '')) !== trim((string) $student->full_name)
            ) {
                $error = 'Identitas siswa tidak sesuai dengan database.';
            } elseif (isset($seen[$studentId])) {
                $error = 'Siswa tercantum lebih dari satu kali.';
            }

            foreach ($items as $key => $label) {
                $values = [];

                for ($i = 0; $i < 3; $i++) {
                    $value = trim((string) ($row[$column++] ?? ''));

                    if (strlen($value) > 100) {
                        $error = "Nilai {$label} melebihi 100 karakter.";
                    }

                    $values[] = $value === '' ? null : $value;
                }

                $measurements[$key] = [
                    'initial_value' => $values[0],
                    'final_value' => $values[1],
                    'minimum_target' => $values[2],
                ];
            }

            if ($student) {
                $seen[$studentId] = true;
            }

            $preview[] = [
                'line' => $index + 2,
                'student_id' => $studentId,
                'name' => $row[4] ?? '',
                'measurements' => $measurements,
                'error' => $error,
            ];
        }

        if (empty($preview)) {
            return back()->withErrors([
                'file' => 'Tidak ditemukan baris siswa yang dapat diproses.'
            ]);
        }

        $token = (string) \Illuminate\Support\Str::uuid();

        session()->put('fitness_import.' . $token, [
            'period_id' => $period->id,
            'filename' => $request->file('file')->getClientOriginalName(),
            'rows' => $preview,
        ]);

        return view(
            'guru.rapor_mapel_tambahan.kesamaptaan-preview',
            compact('period', 'preview', 'token')
        );
    }

    /**
     * Menyimpan hasil import yang sudah divalidasi.
     */
    public function commitFitnessImport(
        Request $request,
        AdditionalReportPeriod $period,
        AdditionalReportService $service
    ) {
        $this->authorizeFitnessPeriod($request, $period, $service);

        $validated = $request->validate([
            'token' => ['required', 'uuid'],
        ]);

        $key = 'fitness_import.' . $validated['token'];
        $batch = session()->get($key);

        abort_unless(
            $batch && (int) $batch['period_id'] === (int) $period->id,
            419,
            'Pratinjau import sudah kedaluwarsa. Silakan unggah ulang.'
        );

        $invalid = collect($batch['rows'])->whereNotNull('error');

        if ($invalid->isNotEmpty()) {
            return back()->withErrors([
                'import' => 'Masih terdapat ' . $invalid->count()
                    . ' baris yang tidak valid. Perbaiki Excel terlebih dahulu.'
            ]);
        }

        DB::transaction(function () use ($batch, $period, $request) {
            foreach ($batch['rows'] as $row) {
                foreach ($row['measurements'] as $itemKey => $values) {
                    $assessment = AdditionalReportFitnessAssessment::firstOrNew([
                        'additional_report_period_id' => $period->id,
                        'student_id' => $row['student_id'],
                        'item_key' => $itemKey,
                    ]);

                    if (!$assessment->exists) {
                        $assessment->created_by = $request->user()->id;
                    }

                    $assessment->initial_value = $values['initial_value'];
                    $assessment->final_value = $values['final_value'];
                    $assessment->minimum_target = $values['minimum_target'];
                    $assessment->updated_by = $request->user()->id;

                    $assessment->save();
                }
            }
        });

        session()->forget($key);

        return redirect()
            ->route('guru.rapor-mapel-tambahan.fitness.edit', $period)
            ->with('success', 'Import Kesamaptaan berhasil disimpan.');
    }
}
