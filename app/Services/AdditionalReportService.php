<?php

namespace App\Services;

use App\Models\User;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentClass;
use App\Models\AdditionalReportPeriod;
use App\Models\AdditionalReportSubject;
use App\Models\AdditionalReportScore;
use App\Models\AdditionalReportPeriodLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdditionalReportService
{
    /**
     * Daftar kelas yang menjadi tanggung jawab wali kelas.
     * Kelas historis tetap dapat diakses selama penugasan wali kelas
     * masih tercatat pada classrooms.homeroom_teacher_id.
     */
    public function getHomeroomClassrooms(User $user): Collection
    {
        $teacherIds = $user->teacherIds();

        if (empty($teacherIds)) {
            return new Collection();
        }

        return Classroom::query()
            ->whereIn('homeroom_teacher_id', $teacherIds)
            ->with(['academicYear', 'school'])
            ->orderByDesc('academic_year_id')
            ->orderBy('class_name')
            ->get();
    }

    /**
     * Memastikan kelas benar-benar milik wali kelas yang sedang login.
     */
    public function authorizeClassroom(
        User $user,
        int $classroomId
    ): Classroom {
        $teacherIds = $user->teacherIds();

        if (empty($teacherIds)) {
            abort(403, 'Akun ini tidak memiliki profil guru.');
        }

        $classroom = Classroom::query()
            ->whereKey($classroomId)
            ->firstOrFail();

        if (!in_array(
            (int) $classroom->homeroom_teacher_id,
            array_map('intval', $teacherIds),
            true
        )) {
            abort(403, 'Anda bukan wali kelas dari kelas tersebut.');
        }

        return $classroom;
    }

    /**
     * Semester yang tersedia hanya semester pada tahun pelajaran kelas.
     */
    public function getSemestersForClass(
        User $user,
        int $classroomId
    ): Collection {
        $classroom = $this->authorizeClassroom($user, $classroomId);

        return Semester::query()
            ->with('academicYear')
            ->where('academic_year_id', $classroom->academic_year_id)
            ->orderBy('semester_number')
            ->get();
    }

    /**
     * Membuat atau mengambil periode rapor untuk kelas dan semester.
     */
    public function getOrCreatePeriod(
        User $user,
        int $classroomId,
        int $semesterId
    ): AdditionalReportPeriod {
        $classroom = $this->authorizeClassroom($user, $classroomId);

        $semester = Semester::query()->findOrFail($semesterId);

        if ((int) $semester->academic_year_id !== (int) $classroom->academic_year_id) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester tidak sesuai dengan tahun pelajaran kelas.',
            ]);
        }

        return DB::transaction(function () use (
            $user,
            $classroom,
            $semester
        ) {
            $period = AdditionalReportPeriod::query()->firstOrCreate(
                [
                    'classroom_id' => $classroom->id,
                    'semester_id' => $semester->id,
                ],
                [
                    'status' => AdditionalReportPeriod::STATUS_DRAFT,
                ]
            );

            if ($period->wasRecentlyCreated) {
                $this->writeLog(
                    $period,
                    $user,
                    AdditionalReportPeriodLog::ACTION_CREATED,
                    'Periode rapor mapel tambahan dibuat.',
                    [
                        'classroom_id' => $classroom->id,
                        'semester_id' => $semester->id,
                    ]
                );
            }

            return $period->load([
                'classroom',
                'semester.academicYear',
                'subjects',
            ]);
        });
    }

    /**
     * Memvalidasi akses terhadap periode.
     */
    public function authorizePeriod(
        User $user,
        AdditionalReportPeriod $period
    ): void {
        $classroom = $this->authorizeClassroom(
            $user,
            (int) $period->classroom_id
        );

        $semester = $period->semester()->firstOrFail();

        if ((int) $classroom->academic_year_id !== (int) $semester->academic_year_id) {
            abort(409, 'Tahun pelajaran kelas dan semester tidak sesuai.');
        }
    }

    /**
     * Memastikan periode masih dapat diubah.
     */
    public function assertEditable(AdditionalReportPeriod $period): void
    {
        if (!$period->isEditable()) {
            throw ValidationException::withMessages([
                'period' => 'Rapor sudah difinalisasi. Buka kembali periode sebelum melakukan perubahan.',
            ]);
        }
    }

    /**
     * Mengambil siswa aktif yang terdaftar pada kelas dan tahun pelajaran.
     */
    public function getStudentsForPeriod(
        AdditionalReportPeriod $period
    ): Collection {
        $classroom = $period->classroom;

        return Student::query()
            ->where('status', 'aktif')
            ->whereHas('studentClasses', function ($query) use ($classroom) {
                $query->where('classroom_id', $classroom->id)
                    ->where('academic_year_id', $classroom->academic_year_id)
                    ->where('status', 'aktif');
            })
            ->orderBy('full_name')
            ->get();
    }

    /**
     * Menambahkan mata pelajaran tambahan.
     */
    public function createSubject(
        User $user,
        AdditionalReportPeriod $period,
        string $subjectName,
        int $displayOrder = 0
    ): AdditionalReportSubject {
        $this->authorizePeriod($user, $period);
        $this->assertEditable($period);

        $subjectName = trim($subjectName);

        if ($subjectName === '') {
            throw ValidationException::withMessages([
                'subject_name' => 'Nama mata pelajaran wajib diisi.',
            ]);
        }

        if (
            $period->subjects()
                ->whereRaw('LOWER(subject_name) = LOWER(?)', [$subjectName])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'subject_name' => 'Mata pelajaran tersebut sudah terdaftar.',
            ]);
        }

        return DB::transaction(function () use (
            $user,
            $period,
            $subjectName,
            $displayOrder
        ) {
            $subject = $period->subjects()->create([
                'subject_name' => $subjectName,
                'display_order' => max(0, $displayOrder),
                'is_active' => true,
                'created_by' => $user->id,
            ]);

            $this->writeLog(
                $period,
                $user,
                AdditionalReportPeriodLog::ACTION_SUBJECT_ADDED,
                'Mata pelajaran tambahan ditambahkan.',
                [
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->subject_name,
                ]
            );

            return $subject;
        });
    }

    /**
     * Mengubah nama, urutan, atau status mapel.
     * Mapel yang sudah mempunyai nilai tidak dihapus.
     */
    public function updateSubject(
        User $user,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        array $attributes
    ): AdditionalReportSubject {
        $this->authorizePeriod($user, $period);
        $this->assertEditable($period);

        if ((int) $subject->additional_report_period_id !== (int) $period->id) {
            abort(404, 'Mata pelajaran tidak ditemukan pada periode ini.');
        }

        $updates = [];

        if (array_key_exists('subject_name', $attributes)) {
            $name = trim((string) $attributes['subject_name']);

            if ($name === '') {
                throw ValidationException::withMessages([
                    'subject_name' => 'Nama mata pelajaran wajib diisi.',
                ]);
            }

            $duplicate = $period->subjects()
                ->whereRaw('LOWER(subject_name) = LOWER(?)', [$name])
                ->where('id', '!=', $subject->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'subject_name' => 'Nama mata pelajaran sudah digunakan.',
                ]);
            }

            $updates['subject_name'] = $name;
        }

        if (array_key_exists('display_order', $attributes)) {
            $updates['display_order'] = max(
                0,
                (int) $attributes['display_order']
            );
        }

        if (array_key_exists('is_active', $attributes)) {
            $updates['is_active'] = (bool) $attributes['is_active'];
        }

        if (empty($updates)) {
            throw ValidationException::withMessages([
                'subject' => 'Tidak ada perubahan mata pelajaran.',
            ]);
        }

        return DB::transaction(function () use (
            $user,
            $period,
            $subject,
            $updates
        ) {
            $oldValues = $subject->only(array_keys($updates));

            $subject->update($updates);

            $this->writeLog(
                $period,
                $user,
                AdditionalReportPeriodLog::ACTION_SUBJECT_UPDATED,
                'Pengaturan mata pelajaran diperbarui.',
                [
                    'subject_id' => $subject->id,
                    'before' => $oldValues,
                    'after' => $updates,
                ]
            );

            return $subject->fresh();
        });
    }

    /**
     * Menyimpan nilai banyak siswa sekaligus.
     *
     * Baris yang seluruh nilainya kosong dilewati.
     * Nilai parsial diperbolehkan selama periode masih draft.
     */
    public function saveBulkScores(
        User $user,
        AdditionalReportPeriod $period,
        AdditionalReportSubject $subject,
        array $rows
    ): int {
        $this->authorizePeriod($user, $period);
        $this->assertEditable($period);

        if (
            (int) $subject->additional_report_period_id !== (int) $period->id
            || !$subject->is_active
        ) {
            abort(404, 'Mata pelajaran tidak aktif atau tidak ditemukan.');
        }

        $classroom = $period->classroom;

        $allowedStudentIds = StudentClass::query()
            ->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->where('status', 'aktif')
            ->whereHas('student', function ($query) {
                $query->where('status', 'aktif');
            })
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allowedLookup = array_fill_keys($allowedStudentIds, true);
        $seenStudentIds = [];
        $saved = 0;

        DB::transaction(function () use (
            $user,
            $period,
            $subject,
            $rows,
            $allowedLookup,
            &$seenStudentIds,
            &$saved
        ) {
            foreach ($rows as $index => $row) {
                $studentId = (int) ($row['student_id'] ?? 0);

                if (!$studentId || !isset($allowedLookup[$studentId])) {
                    throw ValidationException::withMessages([
                        "rows.{$index}.student_id" =>
                            'Siswa tidak terdaftar aktif pada kelas ini.',
                    ]);
                }

                if (isset($seenStudentIds[$studentId])) {
                    throw ValidationException::withMessages([
                        "rows.{$index}.student_id" =>
                            'Siswa muncul lebih dari satu kali dalam pengiriman data.',
                    ]);
                }

                $seenStudentIds[$studentId] = true;

                $rawScore = $row['final_score'] ?? null;
                $score = ($rawScore === '' || $rawScore === null)
                    ? null
                    : $rawScore;

                if (
                    $score !== null
                    && (!is_numeric($score) || (float) $score < 0 || (float) $score > 100)
                ) {
                    throw ValidationException::withMessages([
                        "rows.{$index}.final_score" =>
                            'Nilai akhir harus berupa angka antara 0 dan 100.',
                    ]);
                }

                $description = trim(
                    (string) ($row['competency_description'] ?? '')
                );

                if ($score === null && $description === '') {
                    continue;
                }

                $existing = AdditionalReportScore::query()
                    ->where('additional_report_subject_id', $subject->id)
                    ->where('student_id', $studentId)
                    ->first();

                $data = [
                    'final_score' => $score,
                    'competency_description' => $description !== ''
                        ? $description
                        : null,
                    'updated_by' => $user->id,
                ];

                if ($existing) {
                    $existing->update($data);
                } else {
                    AdditionalReportScore::create(array_merge($data, [
                        'additional_report_subject_id' => $subject->id,
                        'student_id' => $studentId,
                        'created_by' => $user->id,
                    ]));
                }

                $saved++;
            }

            if ($saved > 0) {
                $this->writeLog(
                    $period,
                    $user,
                    AdditionalReportPeriodLog::ACTION_SCORES_UPDATED,
                    'Nilai mata pelajaran diperbarui secara bulk.',
                    [
                        'subject_id' => $subject->id,
                        'saved_rows' => $saved,
                    ]
                );
            }
        });

        return $saved;
    }

    /**
     * Ringkasan kelengkapan semua nilai periode.
     */
    public function getCompletionSummary(
        AdditionalReportPeriod $period
    ): array {
        $studentIds = $this->getStudentsForPeriod($period)
            ->modelKeys();

        $subjectIds = $period->subjects()
            ->active()
            ->pluck('id')
            ->all();

        $totalStudents = count($studentIds);
        $totalSubjects = count($subjectIds);
        $expectedScores = $totalStudents * $totalSubjects;

        $completedScores = 0;

        if ($expectedScores > 0) {
            $completedScores = AdditionalReportScore::query()
                ->whereIn('additional_report_subject_id', $subjectIds)
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('final_score')
                ->whereNotNull('competency_description')
                ->whereRaw("TRIM(competency_description) <> ''")
                ->count();
        }

        return [
            'total_students' => $totalStudents,
            'total_subjects' => $totalSubjects,
            'expected_scores' => $expectedScores,
            'completed_scores' => $completedScores,
            'missing_scores' => max(0, $expectedScores - $completedScores),
            'complete' => $expectedScores > 0
                && $completedScores === $expectedScores,
            'finalized' => $period->isFinalized(),
        ];
    }

    /**
     * Finalisasi hanya jika semua siswa mempunyai nilai dan capaian
     * pada seluruh mata pelajaran aktif.
     */
    public function finalizePeriod(
        User $user,
        AdditionalReportPeriod $period
    ): AdditionalReportPeriod {
        $this->authorizePeriod($user, $period);
        $this->assertEditable($period);

        return DB::transaction(function () use ($user, $period) {
            $summary = $this->getCompletionSummary($period);

            if ($summary['total_subjects'] === 0) {
                throw ValidationException::withMessages([
                    'finalize' => 'Tambahkan minimal satu mata pelajaran sebelum finalisasi.',
                ]);
            }

            if ($summary['total_students'] === 0) {
                throw ValidationException::withMessages([
                    'finalize' => 'Tidak ada siswa aktif pada kelas ini.',
                ]);
            }

            if (!$summary['complete']) {
                throw ValidationException::withMessages([
                    'finalize' => 'Masih ada '
                        . $summary['missing_scores']
                        . ' nilai atau capaian kompetensi yang belum lengkap.',
                ]);
            }

            $period->update([
                'status' => AdditionalReportPeriod::STATUS_FINALIZED,
                'finalized_by' => $user->id,
                'finalized_at' => now(),
            ]);

            $this->writeLog(
                $period,
                $user,
                AdditionalReportPeriodLog::ACTION_FINALIZED,
                'Periode rapor mapel tambahan difinalisasi.',
                $summary
            );

            return $period->fresh([
                'classroom',
                'semester.academicYear',
                'finalizedBy',
                'subjects',
            ]);
        });
    }

    /**
     * Membuka kembali periode yang sudah final.
     * Alasan wajib dicatat.
     */
    public function reopenPeriod(
        User $user,
        AdditionalReportPeriod $period,
        string $reason
    ): AdditionalReportPeriod {
        $this->authorizePeriod($user, $period);

        if (!$period->isFinalized()) {
            throw ValidationException::withMessages([
                'period' => 'Hanya periode yang sudah final yang dapat dibuka kembali.',
            ]);
        }

        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembukaan kembali minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($user, $period, $reason) {
            $oldFinalizedAt = $period->finalized_at?->toDateTimeString();
            $oldFinalizedBy = $period->finalized_by;

            $period->update([
                'status' => AdditionalReportPeriod::STATUS_DRAFT,
                'finalized_by' => null,
                'finalized_at' => null,
            ]);

            $this->writeLog(
                $period,
                $user,
                AdditionalReportPeriodLog::ACTION_REOPENED,
                $reason,
                [
                    'previous_finalized_by' => $oldFinalizedBy,
                    'previous_finalized_at' => $oldFinalizedAt,
                ]
            );

            return $period->fresh([
                'classroom',
                'semester.academicYear',
                'subjects',
            ]);
        });
    }

    /**
     * Menulis riwayat aktivitas periode.
     */
    private function writeLog(
        AdditionalReportPeriod $period,
        User $user,
        string $action,
        ?string $reason = null,
        array $details = []
    ): AdditionalReportPeriodLog {
        return AdditionalReportPeriodLog::create([
            'additional_report_period_id' => $period->id,
            'user_id' => $user->id,
            'action' => $action,
            'reason' => $reason,
            'details' => $details ?: null,
        ]);
    }
}
