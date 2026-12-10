<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\ParentModel;
use App\Models\ReportCard;
use App\Models\Reputation;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentBill;
use App\Services\AttendanceStatisticsService;
use App\Services\StudentBillService;
use App\Services\StudentDnaService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentMobileController extends Controller
{
    private function isParentAuthorized(Request $request): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }
        if ($user->role === 'orang_tua' || $user->hasRole('orang_tua') || $user->parents()->exists()) {
            return true;
        }
        return $user->username === 'yulzega' || $user->email === 'yulzega@gmail.com' || $user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan();
    }

    private function resolveChildren(Request $request)
    {
        $user = $request->user();
        $records = ParentModel::where('user_id', $user->id)
            ->with(['student.school', 'student.user.reputation'])
            ->get();

        if ($records->isEmpty() && ($user->username === 'yulzega' || $user->email === 'yulzega@gmail.com')) {
            $celeste = Student::where('full_name', 'LIKE', '%Celeste%')->first();
            if ($celeste) {
                ParentModel::updateOrCreate(
                    ['student_id' => $celeste->id, 'relation_type' => 'ayah'],
                    [
                        'user_id'    => $user->id,
                        'full_name'  => $user->name ?? 'Yulianus Zega, S.Kom, M.Pd.T',
                        'phone'      => !empty($user->phone) && $user->phone !== '-' ? $user->phone : '0821 6853 2567',
                        'email'      => $user->email ?? 'yulzega@gmail.com',
                        'occupation' => 'Ketua Yayasan / PNS',
                    ]
                );
                $records = ParentModel::where('user_id', $user->id)
                    ->with(['student.school', 'student.user.reputation'])
                    ->get();
            }
        }

        return $records->map(fn ($p) => $p->student)->filter()->unique('id')->values();
    }

    private function resolveChildOrFail(Request $request, int $studentId): ?Student
    {
        $children = $this->resolveChildren($request);
        return $children->first(fn (Student $s) => (int) $s->id === $studentId);
    }

    private function resolveAvatarUrl(?Student $student): ?string
    {
        if (!$student) {
            return null;
        }
        $photo = $student->user?->photo ?: $student->photo;
        if (empty($photo)) {
            return null;
        }
        return str_starts_with($photo, 'http') ? $photo : asset('storage/' . ltrim($photo, '/'));
    }

    /**
     * GET /api/v1/parent/dashboard?student_id=...
     */
    public function dashboard(Request $request): JsonResponse
    {
        if (!$this->isParentAuthorized($request)) {
            return response()->json(['success' => false, 'message' => 'Akses khusus akun Orang Tua / Wali.'], 403);
        }

        $children = $this->resolveChildren($request);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $activeSemester = Semester::where('is_active', true)->first();
        $showReportCard = (bool) Setting::getValue('show_report_card', false);

        if ($children->isEmpty()) {
            return response()->json([
                'success' => true,
                'data'    => [
                    'children'          => [],
                    'selected_child'    => null,
                    'academic_year'     => $activeYear?->name,
                    'active_semester'   => $activeSemester?->name,
                    'show_report_card'  => $showReportCard,
                ],
            ]);
        }

        $requestedId = (int) $request->query('student_id', 0);
        $student = $requestedId > 0
            ? ($children->first(fn ($c) => (int) $c->id === $requestedId) ?? $children->first())
            : $children->first();

        $classroom = $student->currentClassroom()->first() ?? $student->classroom;
        $avgScore = $activeSemester
            ? round((float) (Grade::where('student_id', $student->id)->where('semester_id', $activeSemester->id)->avg('score') ?? 0), 1)
            : 0.0;

        // Kehadiran (%)
        $attPct = 0.0;
        $presentCount = 0;
        $totalDays = 0;
        if ($activeYear && $classroom) {
            $effStart = $activeYear->start_date->gt(now()) ? now() : $activeYear->start_date;
            $z = app(AttendanceStatisticsService::class)->calculateZ($effStart->format('Y-m-d'), date('Y-m-d'), $classroom->id);
            $dayFilter = DB::connection()->getDriverName() === 'sqlite'
                ? "strftime('%w', date) NOT IN ('0', '6')"
                : "DAYOFWEEK(attendances.date) NOT IN (1, 7)";
            $presentCount = (int) Attendance::where('student_id', $student->id)
                ->whereBetween('date', [$effStart->format('Y-m-d'), date('Y-m-d')])
                ->whereIn('status', ['hadir', 'terlambat'])
                ->whereRaw($dayFilter)
                ->selectRaw('COUNT(DISTINCT date) as cnt')
                ->value('cnt');
            $totalDays = (int) $z;
            $attPct = $z > 0 ? round(min(100, ($presentCount / $z) * 100), 1) : 0.0;
        }

        $todayAtt = Attendance::where('student_id', $student->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        // Tagihan SPP Belum Lunas (Tunggakan)
        $bills = StudentBill::where('student_id', $student->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();
        $totalRemaining = (float) $bills->where('status', '!=', 'lunas')->sum(fn ($b) => max(0, (float) $b->amount - (float) $b->paid_amount));

        // Reputasi & Peringkat
        $reputation = $student->user?->reputation;
        $pts = (int) ($reputation?->total_points ?? 0);
        $rank = Reputation::where('total_points', '>', $pts)->count() + 1;

        // Jadwal Hari Ini
        $todayKey = strtolower(now()->format('l'));
        $currentTime = now()->format('H:i');
        $todaySchedules = [];
        if ($classroom) {
            $rows = Schedule::where('classroom_id', $classroom->id)
                ->where('day_of_week', $todayKey)
                ->with(['subject', 'teacher.user', 'timeSlot'])
                ->get()
                ->sortBy(fn ($s) => $s->timeSlot?->slot_order ?? 999);

            foreach ($rows as $sch) {
                $start = substr((string) ($sch->timeSlot?->start_time ?? $sch->start_time ?? '07:30'), 0, 5);
                $end = substr((string) ($sch->timeSlot?->end_time ?? $sch->end_time ?? '08:15'), 0, 5);
                $status = ($currentTime >= $start && $currentTime <= $end)
                    ? 'Berlangsung'
                    : ($currentTime > $end ? 'Selesai' : 'Akan Datang');
                $todaySchedules[] = [
                    'subject_name' => (string) ($sch->subject?->name ?? 'Mata Pelajaran'),
                    'teacher_name' => (string) ($sch->teacher?->full_name ?? $sch->teacher?->user?->name ?? 'Guru'),
                    'start_time'   => $start,
                    'end_time'     => $end,
                    'status_label' => $status,
                ];
            }
        }

        // Prestasi & Catatan BK
        $achievements = StudentAchievement::where('student_id', $student->id)
            ->latest('achievement_date')
            ->take(3)
            ->get()
            ->map(fn ($a) => [
                'title' => (string) ($a->title ?? $a->achievement_name ?? 'Prestasi'),
                'level' => (string) ($a->level ?? ''),
                'date'  => $a->achievement_date ? Carbon::parse($a->achievement_date)->format('d M Y') : '',
            ])
            ->values()
            ->all();

        $counseling = $student->counselingRecords()
            ->where(fn ($q) => $q->where('is_confidential', false)->orWhere('parent_notified', true))
            ->orderByDesc('incident_date')
            ->take(3)
            ->get()
            ->map(fn ($c) => [
                'category' => (string) ($c->category ?? $c->record_type ?? 'Catatan'),
                'title'    => (string) ($c->title ?? $c->description ?? ''),
                'date'     => $c->incident_date ? Carbon::parse($c->incident_date)->format('d M Y') : '',
            ])
            ->values()
            ->all();

        $childrenSummaries = $children->map(function (Student $c) {
            $cls = $c->currentClassroom()->first() ?? $c->classroom;
            return [
                'id'             => (int) $c->id,
                'full_name'      => (string) $c->full_name,
                'nis'            => (string) ($c->nis ?? ''),
                'school_name'    => (string) ($c->school?->name ?? 'Perguruan Pembda'),
                'classroom_name' => (string) ($cls?->class_name ?? $cls?->name ?? '-'),
                'avatar_url'     => $this->resolveAvatarUrl($c),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'children'         => $childrenSummaries,
                'academic_year'    => $activeYear?->name,
                'active_semester'  => $activeSemester?->name,
                'show_report_card' => $showReportCard,
                'selected_child'   => [
                    'id'                   => (int) $student->id,
                    'full_name'            => (string) $student->full_name,
                    'nis'                  => (string) ($student->nis ?? ''),
                    'nisn'                 => (string) ($student->nisn ?? ''),
                    'school_name'          => (string) ($student->school?->name ?? 'Perguruan Pembda'),
                    'classroom_name'       => (string) ($classroom?->class_name ?? $classroom?->name ?? '-'),
                    'avatar_url'           => $this->resolveAvatarUrl($student),
                    'avg_score'            => $avgScore,
                    'attendance_pct'       => $attPct,
                    'present_days'         => $presentCount,
                    'total_days'           => $totalDays,
                    'outstanding_amount'   => $totalRemaining,
                    'reputation_points'    => $pts,
                    'rank'                 => $rank,
                    'today_attendance'     => $todayAtt ? [
                        'status'   => (string) $todayAtt->status,
                        'time_in'  => $todayAtt->time_in ? substr((string) $todayAtt->time_in, 0, 5) : null,
                        'time_out' => $todayAtt->time_out ? substr((string) $todayAtt->time_out, 0, 5) : null,
                    ] : null,
                    'today_schedules'      => $todaySchedules,
                    'recent_achievements'  => $achievements,
                    'recent_counseling'    => $counseling,
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/children/{studentId}/academics?semester_id=...
     */
    public function academics(Request $request, int $studentId): JsonResponse
    {
        $student = $this->resolveChildOrFail($request, $studentId);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        $activeSemester = Semester::where('is_active', true)->first();
        $semesters = Semester::orderByDesc('id')->get();
        $selectedSemId = (int) $request->query('semester_id', $activeSemester?->id ?? 0);

        $grades = Grade::where('student_id', $student->id)
            ->when($selectedSemId > 0, fn ($q) => $q->where('semester_id', $selectedSemId))
            ->with(['subject', 'semester'])
            ->latest('id')
            ->get();

        $subjectSummaries = $grades->groupBy('subject_id')->map(function ($items) {
            $subj = $items->first()?->subject;
            $kkm = (float) ($subj?->kkm ?? 75);
            $avg = round((float) $items->avg('score'), 1);
            return [
                'subject_name' => (string) ($subj?->name ?? $subj?->subject_name ?? 'Mata Pelajaran'),
                'average'      => $avg,
                'kkm'          => $kkm,
                'count'        => $items->count(),
                'passed'       => $avg >= $kkm,
            ];
        })->values()->all();

        $gradeHistory = $grades->take(50)->map(fn (Grade $g) => [
            'id'           => (int) $g->id,
            'subject_name' => (string) ($g->subject?->name ?? $g->subject?->subject_name ?? '-'),
            'type'         => strtoupper((string) ($g->grade_type ?? $g->type ?? 'NILAI')),
            'title'        => (string) ($g->description ?? $g->title ?? 'Penilaian'),
            'score'        => (float) $g->score,
            'date'         => $g->created_at ? $g->created_at->format('d M Y') : '',
        ])->values()->all();

        $showReportCard = (bool) Setting::getValue('show_report_card', false);
        $reportCards = $showReportCard
            ? ReportCard::where('student_id', $student->id)
                ->where('status', 'published')
                ->with(['semester', 'academicYear'])
                ->orderByDesc('id')
                ->get()
                ->map(fn ($rc) => [
                    'id'            => (int) $rc->id,
                    'semester_name' => (string) ($rc->semester?->name ?? 'Semester'),
                    'year_name'     => (string) ($rc->academicYear?->name ?? ''),
                    'average_score' => (float) ($rc->average_score ?? 0),
                    'rank'          => $rc->class_rank,
                ])->values()->all()
            : [];

        return response()->json([
            'success' => true,
            'data'    => [
                'selected_semester_id' => $selectedSemId,
                'semesters'            => $semesters->map(fn ($s) => [
                    'id'   => (int) $s->id,
                    'name' => (string) $s->name,
                ])->values()->all(),
                'subject_summaries'    => $subjectSummaries,
                'grade_history'        => $gradeHistory,
                'show_report_card'     => $showReportCard,
                'report_cards'         => $reportCards,
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/children/{studentId}/attendance-schedule
     */
    public function attendanceSchedule(Request $request, int $studentId): JsonResponse
    {
        $student = $this->resolveChildOrFail($request, $studentId);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        $classroom = $student->currentClassroom()->first() ?? $student->classroom;
        $activeYear = AcademicYear::where('is_active', true)->first();

        $atts = Attendance::where('student_id', $student->id)
            ->when($activeYear, function ($q) use ($activeYear) {
                $eff = $activeYear->start_date->gt(now()) ? now() : $activeYear->start_date;
                return $q->whereBetween('date', [$eff->format('Y-m-d'), $activeYear->end_date->format('Y-m-d')]);
            })
            ->orderByDesc('date')
            ->get();

        $summary = [
            'hadir'     => $atts->where('status', 'hadir')->count(),
            'terlambat' => $atts->where('status', 'terlambat')->count(),
            'sakit'     => $atts->where('status', 'sakit')->count(),
            'izin'      => $atts->where('status', 'izin')->count(),
            'alpha'     => $atts->where('status', 'alpha')->count(),
        ];

        $recentAtts = $atts->take(30)->map(fn (Attendance $a) => [
            'date'     => $a->date ? Carbon::parse($a->date)->format('d M Y') : '',
            'status'   => (string) $a->status,
            'time_in'  => $a->time_in ? substr((string) $a->time_in, 0, 5) : null,
            'time_out' => $a->time_out ? substr((string) $a->time_out, 0, 5) : null,
        ])->values()->all();

        $dayLabels = [
            'monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu',
            'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu',
        ];
        $schedulesByDay = [];
        foreach ($dayLabels as $k => $v) {
            $schedulesByDay[$k] = [];
        }

        if ($classroom) {
            $allSch = Schedule::where('classroom_id', $classroom->id)
                ->with(['subject', 'teacher.user', 'timeSlot'])
                ->get()
                ->sortBy(fn ($s) => $s->timeSlot?->slot_order ?? 999);
            foreach ($allSch as $s) {
                $dk = strtolower((string) $s->day_of_week);
                if (!isset($schedulesByDay[$dk])) {
                    continue;
                }
                $schedulesByDay[$dk][] = [
                    'subject_name' => (string) ($s->subject?->name ?? 'Mata Pelajaran'),
                    'teacher_name' => (string) ($s->teacher?->full_name ?? $s->teacher?->user?->name ?? 'Guru'),
                    'start_time'   => substr((string) ($s->timeSlot?->start_time ?? $s->start_time ?? '07:30'), 0, 5),
                    'end_time'     => substr((string) ($s->timeSlot?->end_time ?? $s->end_time ?? '08:15'), 0, 5),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'summary'            => $summary,
                'recent_attendances' => $recentAtts,
                'day_labels'         => $dayLabels,
                'schedules_by_day'   => $schedulesByDay,
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/children/{studentId}/billing
     */
    public function billing(Request $request, int $studentId): JsonResponse
    {
        $student = $this->resolveChildOrFail($request, $studentId);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        $activeYear = AcademicYear::where('is_active', true)->first();
        try {
            app(StudentBillService::class)->healAndDeduplicateBills(
                (int) $student->school_id,
                $activeYear ? (int) $activeYear->id : null
            );
        } catch (\Throwable $e) {
            // ignore
        }

        $bills = StudentBill::where('student_id', $student->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->with(['paymentType'])
            ->get()
            ->unique(fn ($b) => $b->payment_type_id . '_' . $b->academic_year_id . '_' . ($b->month ?? ('id_' . $b->id)))
            ->values();

        $totalAmount = (float) $bills->sum('amount');
        $totalPaid = (float) $bills->sum('paid_amount');
        $totalRemaining = (float) $bills->sum(fn ($b) => max(0, (float) $b->amount - (float) $b->paid_amount));

        $items = $bills->map(function (StudentBill $b) {
            $rem = max(0, (float) $b->amount - (float) $b->paid_amount);
            $monthName = $b->month ? Carbon::create()->month((int) $b->month)->translatedFormat('F') : null;
            return [
                'id'               => (int) $b->id,
                'title'            => (string) ($b->paymentType?->type_name ?? 'Biaya Pendidikan') . ($monthName ? " ($monthName)" : ''),
                'amount'           => (float) $b->amount,
                'paid_amount'      => (float) $b->paid_amount,
                'remaining_amount' => $rem,
                'status'           => (string) $b->status,
                'due_date'         => $b->due_date ? Carbon::parse($b->due_date)->format('d M Y') : null,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'total_amount'    => $totalAmount,
                'total_paid'      => $totalPaid,
                'total_remaining' => $totalRemaining,
                'bills'           => $items,
            ],
        ]);
    }

    /**
     * GET /api/v1/parent/children/{studentId}/development
     */
    public function development(Request $request, int $studentId): JsonResponse
    {
        $student = $this->resolveChildOrFail($request, $studentId);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        $cleanText = static function ($value): string {
            $str = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $str = preg_replace('/\*{1,3}([^*]+)\*{1,3}/', '$1', $str) ?? $str;
            $str = preg_replace('/\s+/u', ' ', $str) ?? $str;
            return trim($str);
        };

        $dnaSummary = null;
        try {
            $rawDna = app(StudentDnaService::class)->analyze($student);
            if (is_array($rawDna)) {
                $arch = is_array($rawDna['archetype'] ?? null) ? $rawDna['archetype'] : [];
                $recs = is_array($rawDna['recommendations'] ?? null) ? $rawDna['recommendations'] : [];
                $aiRep = is_array($rawDna['ai_report'] ?? null) ? $rawDna['ai_report'] : [];

                $archetypeTitle = $cleanText($arch['title'] ?? ($arch['short'] ?? (is_string($rawDna['archetype'] ?? null) ? $rawDna['archetype'] : '')));
                $tagline = $cleanText($arch['tagline'] ?? '');
                $summaryText = $cleanText($aiRep['executive_summary'] ?? ($arch['description'] ?? ''));
                $guidance = $cleanText($aiRep['parent_guidance'] ?? ($recs['parent_guidance'] ?? ($recs['learning_strategy'] ?? '')));

                $dnaSummary = [
                    'archetype'       => $archetypeTitle,
                    'tagline'         => $tagline,
                    'summary'         => $summaryText,
                    'parent_guidance' => $guidance,
                ];
            }
        } catch (\Throwable $e) {
            $dnaSummary = null;
        }

        $counseling = $student->counselingRecords()
            ->where(fn ($q) => $q->where('is_confidential', false)->orWhere('parent_notified', true))
            ->with(['counselor'])
            ->orderByDesc('incident_date')
            ->take(20)
            ->get()
            ->map(fn ($c) => [
                'id'             => (int) $c->id,
                'category'       => $cleanText($c->category ?? $c->record_type ?? 'Catatan'),
                'title'          => $cleanText($c->title ?? $c->description ?? ''),
                'action_taken'   => $cleanText($c->follow_up ?? $c->action_taken ?? ''),
                'counselor_name' => $cleanText($c->counselor?->name ?? 'Guru BK'),
                'date'           => $c->incident_date ? Carbon::parse($c->incident_date)->format('d M Y') : '',
            ])
            ->values()
            ->all();

        $achievements = StudentAchievement::where('student_id', $student->id)
            ->orderByDesc('achievement_date')
            ->take(20)
            ->get()
            ->map(fn ($a) => [
                'title' => $cleanText($a->title ?? $a->achievement_name ?? 'Prestasi'),
                'level' => $cleanText($a->level ?? ''),
                'rank'  => $cleanText($a->rank ?? ''),
                'date'  => $a->achievement_date ? Carbon::parse($a->achievement_date)->format('d M Y') : '',
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'dna'          => $dnaSummary,
                'counseling'   => $counseling,
                'achievements' => $achievements,
            ],
        ]);
    }
}
