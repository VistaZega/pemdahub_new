<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CbtExam;
use App\Models\CbtExamResult;
use App\Models\CbtExamSession;
use App\Models\FinalGrade;
use App\Models\Grade;
use App\Models\GradeWeight;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentAcademicMobileController extends Controller
{
    /**
     * Ambil rekap nilai per mata pelajaran, bobot nilai, dan daftar rapor terbit.
     */
    public function grades(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $activeSemester = Semester::where('is_active', true)->first();
        $semesters = Semester::select('id', 'semester_name', 'semester_number', 'academic_year_id', 'is_active')
            ->when($activeSemester, fn ($q) => $q->where('academic_year_id', $activeSemester->academic_year_id))
            ->orderBy('semester_number')
            ->get();

        $selectedSemesterId = $request->integer('semester_id') ?: $activeSemester?->id;
        $selectedSemester = $selectedSemesterId ? Semester::find($selectedSemesterId) : null;
        $academicYearId = $selectedSemester?->academic_year_id ?? $activeSemester?->academic_year_id;

        $classroom = $academicYearId
            ? $student->classrooms()
                ->where('student_classes.academic_year_id', $academicYearId)
                ->where('student_classes.status', 'aktif')
                ->first()
            : null;
        $gradeLevel = $classroom?->grade_level;

        $grades = Grade::select(
            'id',
            'student_id',
            'subject_id',
            'teacher_id',
            'semester_id',
            'grade_type',
            'score',
            'notes',
            'is_remedial',
            'lms_source_type',
            'created_at'
        )
            ->where('student_id', $student->id)
            ->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
            ->with([
                'subject:id,subject_name,name,subject_code,kkm',
                'teacher:id,full_name',
            ])
            ->orderBy('subject_id')
            ->orderByDesc('created_at')
            ->get();

        $gradeWeight = GradeWeight::getForSchool($student->school_id);
        $weightsDecimal = $gradeWeight->getWeightsAsDecimal();

        $subjectGrades = $grades->groupBy('subject_id')->map(function ($items) use ($weightsDecimal, $gradeLevel) {
            $subject = $items->first()->subject;
            $tugas = $items->where('grade_type', 'tugas');
            $uts = $items->where('grade_type', 'uts');
            $uas = $items->where('grade_type', 'uas');
            $sikap = $items->where('grade_type', 'sikap');

            $tugasAvg = $tugas->count() > 0 ? round($tugas->avg('score'), 1) : null;
            $utsAvg = $uts->count() > 0 ? round($uts->avg('score'), 1) : null;
            $uasAvg = $uas->count() > 0 ? round($uas->avg('score'), 1) : null;
            $sikapAvg = $sikap->count() > 0 ? round($sikap->avg('score'), 1) : null;

            $hasAnyScore = $tugasAvg !== null || $utsAvg !== null || $uasAvg !== null || $sikapAvg !== null;
            $finalScore = $hasAnyScore
                ? round(
                    ($tugasAvg ?? 0) * $weightsDecimal['tugas'] +
                    ($utsAvg ?? 0) * $weightsDecimal['pts'] +
                    ($uasAvg ?? 0) * $weightsDecimal['pas'] +
                    ($sikapAvg ?? 0) * $weightsDecimal['sikap'],
                    1
                )
                : null;

            $kkm = (int) ($subject?->kkm ?? 75);
            $predicate = $finalScore !== null
                ? FinalGrade::scoreToPredicate($finalScore, $kkm, $gradeLevel)
                : null;

            return [
                'subject_id' => (int) ($subject?->id ?? 0),
                'subject_name' => (string) ($subject?->subject_name ?? $subject?->name ?? '-'),
                'subject_code' => (string) ($subject?->subject_code ?? ''),
                'kkm' => $kkm,
                'tugas_avg' => $tugasAvg,
                'uts_avg' => $utsAvg,
                'uas_avg' => $uasAvg,
                'sikap_avg' => $sikapAvg,
                'final_score' => $finalScore,
                'average' => round((float) $items->avg('score'), 1),
                'predicate' => $predicate,
                'is_passed' => $finalScore !== null ? $finalScore >= $kkm : null,
                'grade_count' => $items->count(),
                'items' => $items->map(fn ($g) => [
                    'id' => (int) $g->id,
                    'grade_type' => (string) $g->grade_type,
                    'score' => round((float) $g->score, 1),
                    'notes' => (string) ($g->notes ?? ''),
                    'is_remedial' => (bool) $g->is_remedial,
                    'lms_source_type' => $g->lms_source_type,
                    'teacher_name' => (string) ($g->teacher?->full_name ?? '-'),
                    'date' => $g->created_at?->format('d M Y') ?? '',
                ])->values()->all(),
            ];
        })->sortBy('subject_name')->values();

        $finalScores = $subjectGrades->pluck('final_score')->filter(fn ($v) => $v !== null);
        $overallAverage = $finalScores->count() > 0 ? round($finalScores->avg(), 1) : null;
        $overallPredicate = $overallAverage !== null
            ? FinalGrade::scoreToPredicate($overallAverage, 75, $gradeLevel)
            : null;
        $passedKkmCount = $subjectGrades->where('is_passed', true)->count();

        $selectedSemester?->loadMissing('academicYear:id,year');

        // Ringkasan kehadiran untuk semester terpilih (prioritaskan dari Rapor terbit jika ada)
        $publishedForSemester = $selectedSemesterId
            ? ReportCard::where('student_id', $student->id)
                ->where('semester_id', $selectedSemesterId)
                ->where('status', 'published')
                ->first()
            : null;

        if ($publishedForSemester) {
            $attendanceSummary = [
                'total_days' => (int) ($publishedForSemester->total_days ?? 0),
                'hadir' => (int) ($publishedForSemester->days_present ?? 0),
                'sakit' => (int) ($publishedForSemester->days_sick ?? 0),
                'izin' => (int) ($publishedForSemester->days_permission ?? 0),
                'alpa' => (int) ($publishedForSemester->days_absent ?? 0),
            ];
            $homeroomNotes = (string) ($publishedForSemester->homeroom_teacher_notes ?? '');
        } else {
            $attQuery = Attendance::where('student_id', $student->id);
            if ($selectedSemester?->start_date && $selectedSemester?->end_date) {
                $attQuery->whereBetween('date', [
                    $selectedSemester->start_date,
                    $selectedSemester->end_date,
                ]);
            }
            $counts = $attQuery
                ->selectRaw('LOWER(status) as status_key, COUNT(*) as total')
                ->groupBy('status_key')
                ->pluck('total', 'status_key')
                ->toArray();

            $hadir = (int) (($counts['hadir'] ?? $counts['present'] ?? 0) + ($counts['terlambat'] ?? $counts['late'] ?? 0));
            $sakit = (int) ($counts['sakit'] ?? $counts['sick'] ?? 0);
            $izin = (int) ($counts['izin'] ?? $counts['permission'] ?? 0);
            $alpa = (int) ($counts['alpa'] ?? $counts['alpha'] ?? $counts['absent'] ?? 0);
            $attendanceSummary = [
                'total_days' => $hadir + $sakit + $izin + $alpa,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
            ];
            $homeroomNotes = '';
        }

        $showReportCard = (bool) Setting::getValue('show_report_card', false);
        $reportCards = ReportCard::select('id', 'student_id', 'classroom_id', 'semester_id', 'academic_year_id', 'status', 'published_at')
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->with([
                'semester:id,semester_name,semester_number',
                'academicYear:id,year',
                'classroom:id,class_name',
            ])
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn ($rc) => [
                'id' => (int) $rc->id,
                'semester_name' => (string) ($rc->semester?->semester_name ?? '-'),
                'academic_year' => (string) ($rc->academicYear?->year ?? '-'),
                'classroom_name' => (string) ($rc->classroom?->class_name ?? '-'),
                'published_at' => $rc->published_at?->format('d M Y') ?? '-',
                'print_url' => url("/siswa/raport/{$rc->id}/print"),
            ])->values();

        // Sejarah seluruh nilai siswa (Tugas LMS, Quiz LMS, CBT, & Input Manual Guru)
        $gradeHistory = $grades
            ->filter(fn ($g) => $g->score !== null)
            ->map(function ($g) {
            $sourceKey = match ($g->lms_source_type) {
                'cbt_exam' => 'cbt',
                'quiz_attempt' => 'quiz',
                'submission' => 'lms_tugas',
                default => 'manual',
            };
            $sourceLabel = match ($g->lms_source_type) {
                'cbt_exam' => 'Ujian CBT',
                'quiz_attempt' => 'Quiz LMS',
                'submission' => 'Tugas LMS',
                default => 'Input Guru',
            };
            $kkm = (int) ($g->subject?->kkm ?? 75);
            $score = round((float) $g->score, 1);

            return [
                'id' => 'grade_' . $g->id,
                'subject_name' => (string) ($g->subject?->subject_name ?? $g->subject?->name ?? '-'),
                'kkm' => $kkm,
                'grade_type' => (string) $g->grade_type,
                'source_key' => $sourceKey,
                'source_label' => $sourceLabel,
                'score' => $score,
                'is_passed' => $score >= $kkm,
                'notes' => (string) ($g->notes ?? ''),
                'is_remedial' => (bool) $g->is_remedial,
                'teacher_name' => (string) ($g->teacher?->full_name ?? '-'),
                'date' => $g->created_at?->format('d M Y') ?? '-',
                'timestamp' => $g->created_at?->timestamp ?? 0,
                'cbt_detail' => null,
            ];
        });

        // Tambahkan hasil CBT yang belum tersinkron ke tabel grades agar sejarah nilai lengkap
        $syncedGradeIds = $grades->pluck('id')->all();
        $unsyncedCbt = CbtExamResult::where('student_id', $student->id)
            ->whereNotNull('final_score')
            ->where(function ($q) use ($syncedGradeIds) {
                $q->whereNull('synced_grade_id')
                    ->orWhere('grade_synced', false);
                if (!empty($syncedGradeIds)) {
                    $q->orWhereNotIn('synced_grade_id', $syncedGradeIds);
                }
            })
            ->with(['exam.subject:id,subject_name,name,kkm', 'exam.teacher:id,full_name'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(function ($r) {
                $examType = strtolower((string) ($r->exam?->exam_type ?? 'uts'));
                $gradeType = in_array($examType, ['uts', 'uas', 'tugas']) ? $examType : 'uts';
                $kkm = (int) ($r->exam?->subject?->kkm ?? 75);

                return [
                    'id' => 'cbt_' . $r->id,
                    'subject_name' => (string) ($r->exam?->subject?->subject_name ?? $r->exam?->subject?->name ?? '-'),
                    'kkm' => $kkm,
                    'grade_type' => $gradeType,
                    'source_key' => 'cbt',
                    'source_label' => 'Ujian CBT',
                    'score' => round((float) $r->final_score, 1),
                    'is_passed' => (bool) $r->is_passed,
                    'notes' => (string) ($r->exam?->exam_title ?? $r->exam?->title ?? 'Ujian CBT'),
                    'is_remedial' => false,
                    'teacher_name' => (string) ($r->exam?->teacher?->full_name ?? '-'),
                    'date' => $r->created_at?->format('d M Y') ?? '-',
                    'timestamp' => $r->created_at?->timestamp ?? 0,
                    'cbt_detail' => [
                        'correct' => (int) $r->correct_answers,
                        'wrong' => (int) $r->wrong_answers,
                        'unanswered' => (int) $r->unanswered,
                        'predicate' => (string) ($r->predicate ?? '-'),
                    ],
                ];
            });

        $mergedHistory = $gradeHistory
            ->concat($unsyncedCbt)
            ->sortByDesc('timestamp')
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'selected_semester_id' => $selectedSemesterId,
                'generated_at' => now()->format('d M Y H:i') . ' WIB',
                'student_info' => [
                    'full_name' => (string) ($student->full_name ?? '-'),
                    'nisn' => (string) ($student->nisn ?? '-'),
                    'school_name' => (string) ($student->school?->name ?? $student->school?->school_name ?? 'Perguruan Pembda'),
                    'classroom_name' => (string) ($classroom?->class_name ?? '-'),
                    'semester_name' => (string) ($selectedSemester?->semester_name ?? '-'),
                    'academic_year' => (string) ($selectedSemester?->academicYear?->year ?? '-'),
                ],
                'semesters' => $semesters->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'name' => (string) $s->semester_name,
                    'number' => (int) $s->semester_number,
                    'is_active' => (bool) $s->is_active,
                ])->values(),
                'weights' => [
                    'tugas' => (float) ($weightsDecimal['tugas'] * 100),
                    'pts' => (float) ($weightsDecimal['pts'] * 100),
                    'pas' => (float) ($weightsDecimal['pas'] * 100),
                    'sikap' => (float) ($weightsDecimal['sikap'] * 100),
                ],
                'summary' => [
                    'total_subjects' => $subjectGrades->count(),
                    'overall_average' => $overallAverage,
                    'overall_predicate' => $overallPredicate,
                    'passed_kkm_count' => $passedKkmCount,
                    'total_grades' => $mergedHistory->count(),
                ],
                'attendance_summary' => $attendanceSummary,
                'homeroom_notes' => $homeroomNotes,
                'grade_history' => $mergedHistory,
                'subjects' => $subjectGrades,
                'show_report_card' => $showReportCard,
                'report_cards' => $reportCards,
            ],
        ]);
    }

    /**
     * Ambil daftar ujian CBT aktif/tersedia dan riwayat hasil ujian CBT siswa.
     */
    public function cbtHistory(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $classroomIds = $student->classrooms()
            ->wherePivot('status', 'aktif')
            ->pluck('classrooms.id')
            ->toArray();

        $availableExams = collect();
        if (!empty($classroomIds)) {
            $exams = CbtExam::whereIn('status', ['published', 'active'])
                ->where(function ($q) use ($classroomIds, $student) {
                    $q->whereHas('participants', fn ($p) => $p->whereIn('classroom_id', $classroomIds))
                        ->orWhere(function ($sub) use ($student) {
                            $sub->where('participation_mode', 'team')
                                ->whereHas('competitionTeams.members', fn ($m) => $m->where('student_id', $student->id)->where('is_operator', true));
                        });
                })
                ->with(['subject:id,subject_name,name', 'teacher:id,full_name'])
                ->orderBy('start_time')
                ->get();

            $examIds = $exams->pluck('id');
            $attemptCounts = CbtExamSession::where('student_id', $student->id)
                ->whereIn('exam_id', $examIds)
                ->selectRaw('exam_id, count(*) as cnt')
                ->groupBy('exam_id')
                ->pluck('cnt', 'exam_id');

            $activeSessions = CbtExamSession::where('student_id', $student->id)
                ->whereIn('exam_id', $examIds)
                ->where('status', 'in_progress')
                ->pluck('id', 'exam_id');

            $availableExams = $exams->map(fn ($exam) => [
                'id' => (int) $exam->id,
                'title' => (string) ($exam->exam_title ?? $exam->title ?? 'Ujian CBT'),
                'subject_name' => (string) ($exam->subject?->subject_name ?? $exam->subject?->name ?? '-'),
                'teacher_name' => (string) ($exam->teacher?->full_name ?? '-'),
                'start_time' => $exam->start_time?->format('d M Y H:i') ?? '-',
                'end_time' => $exam->end_time?->format('d M Y H:i') ?? '-',
                'duration_minutes' => (int) ($exam->duration_minutes ?? 0),
                'max_attempts' => (int) ($exam->max_attempts ?? 1),
                'attempts_used' => (int) ($attemptCounts[$exam->id] ?? 0),
                'has_active_session' => isset($activeSessions[$exam->id]),
                'status' => (string) $exam->status,
            ])->values();
        }

        $results = CbtExamResult::where('student_id', $student->id)
            ->with(['exam.subject:id,subject_name,name', 'exam.teacher:id,full_name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'exam_id' => (int) $r->exam_id,
                'exam_title' => (string) ($r->exam?->exam_title ?? $r->exam?->title ?? 'Ujian CBT'),
                'subject_name' => (string) ($r->exam?->subject?->subject_name ?? $r->exam?->subject?->name ?? '-'),
                'teacher_name' => (string) ($r->exam?->teacher?->full_name ?? '-'),
                'total_questions' => (int) $r->total_questions,
                'answered_questions' => (int) $r->answered_questions,
                'correct_answers' => (int) $r->correct_answers,
                'wrong_answers' => (int) $r->wrong_answers,
                'unanswered' => (int) $r->unanswered,
                'final_score' => round((float) $r->final_score, 1),
                'is_passed' => (bool) $r->is_passed,
                'predicate' => (string) ($r->predicate ?? '-'),
                'predicate_label' => (string) $r->predicate_label,
                'time_spent_seconds' => (int) $r->time_spent_seconds,
                'grade_synced' => (bool) $r->grade_synced,
                'created_at' => $r->created_at?->format('d M Y H:i') ?? '-',
            ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'available_exams' => $availableExams,
                'results' => $results,
            ],
        ]);
    }

    protected function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'major'])->where('user_id', $user->id)->first();
    }

    protected function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan untuk akun ini.',
        ], 404);
    }
}
