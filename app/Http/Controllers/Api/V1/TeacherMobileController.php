<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\EducationalCalendar;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\FinalProject;
use App\Models\LmsCourse;
use App\Models\LmsSubmission;
use App\Models\News;
use App\Models\Notification;
use App\Models\PklPlacement;
use App\Models\PklLog;
use App\Models\ReputationLog;
use App\Models\Schedule;
use App\Models\School;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\PjjEmergencyService;
use App\Services\TeachingAssignmentStudentFilterService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TeacherMobileController extends Controller
{
    private function resolveTeacher(Request $request): ?Teacher
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan()) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if ($teacher) {
                return $teacher;
            }
            $emp = Employee::where('user_id', $user->id)->first();
            if ($emp) {
                $teacher = Teacher::where('employee_id', $emp->id)->first();
                if ($teacher) {
                    return $teacher;
                }
            }
            $byName = Teacher::where('full_name', trim((string) $user->name))->first();
            if ($byName) {
                return $byName;
            }
            $virtual = new Teacher([
                'school_id'    => $emp?->school_id ?? $user->school_id,
                'employee_id'  => $emp?->id,
                'user_id'      => $user->id,
                'teacher_code' => $emp?->employee_code ?? ('YYS-' . $user->id),
                'full_name'    => (string) ($emp?->full_name ?: $user->name),
                'gender'       => $emp?->gender ?? 'L',
                'is_active'    => true,
            ]);
            if ($user->school) {
                $virtual->setRelation('school', $user->school);
            }
            if ($emp) {
                $virtual->setRelation('employee', $emp);
            }
            return $virtual;
        }

        if ($user->role === 'pegawai' || ($user->employee && !$user->employee->isTeacher())) {
            return null;
        }

        return Teacher::where('user_id', $user->id)->first();
    }

    private function teacherIdsFor(Request $request, ?Teacher $teacher): array
    {
        $user = $request->user();
        if ($user && method_exists($user, 'teacherIds')) {
            $ids = $user->teacherIds();
            if (!empty($ids)) {
                return array_map('intval', $ids);
            }
        }
        if ($teacher && method_exists($teacher, 'allTeacherIds')) {
            return array_map('intval', $teacher->allTeacherIds());
        }
        return $teacher ? [(int) $teacher->id] : [];
    }

    private function formatTeacherForbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Akses khusus akun Guru.',
        ], 403);
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * GET /api/v1/teacher/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        \App\Services\LmsMeetingCleanupService::cleanupIfNeeded();
        $user = $request->user();
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        if ($teacher && $teacher->exists) {
            $teacher->loadMissing(['school', 'employee']);
        }
        $tIds = $this->teacherIdsFor($request, $teacher);
        if (empty($tIds) && $teacher && $teacher->id) {
            $tIds = [(int) $teacher->id];
        }
        $activeYear = AcademicYear::where('is_active', true)->first();

        $avatarUrl = null;
        if (!empty($user->photo)) {
            $avatarUrl = str_starts_with($user->photo, 'http') ? $user->photo : asset('storage/' . $user->photo);
        }

        // Jadwal hari ini
        $todayDay = strtolower(now()->format('l'));
        $currentTime = now()->format('H:i:s');
        $schedules = Schedule::with(['subject', 'classroom', 'timeSlot', 'teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->where(function ($q) use ($tIds) {
                $q->whereIn('teacher_id', $tIds)
                    ->orWhereHas('teachingAssignment', fn ($tq) => $tq->whereIn('teacher_id', $tIds));
            })
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get();

        $weeklyJp = 0;
        $classIdSet = [];
        $todaySchedules = [];

        foreach ($schedules as $sch) {
            $weeklyJp += max(1, (int) ($sch->duration_slots ?: 1));
            $cid = $sch->classroom_id ?? $sch->teachingAssignment?->classroom_id;
            if ($cid) {
                $classIdSet[$cid] = true;
            }
            if (strtolower((string) $sch->day_of_week) !== $todayDay) {
                continue;
            }
            $startStr = $sch->timeSlot?->start_time ?? $sch->start_time ?? '07:30:00';
            $endStr = $sch->timeSlot?->end_time ?? $sch->end_time ?? '08:15:00';
            $startNorm = strlen($startStr) === 5 ? $startStr . ':00' : $startStr;
            $endNorm = strlen($endStr) === 5 ? $endStr . ':00' : $endStr;

            $statusLabel = 'Akan Datang';
            if ($currentTime >= $startNorm && $currentTime <= $endNorm) {
                $statusLabel = 'Berlangsung';
            } elseif ($currentTime > $endNorm) {
                $statusLabel = 'Selesai';
            }

            $todaySchedules[] = [
                'id'             => (int) $sch->id,
                'classroom_id'   => (int) ($cid ?? 0),
                'classroom_name' => (string) ($sch->classroom?->class_name ?? $sch->classroom?->name ?? $sch->teachingAssignment?->classroom?->class_name ?? '-'),
                'subject_name'   => (string) ($sch->subject?->name ?? $sch->teachingAssignment?->subject?->name ?? 'Mata Pelajaran'),
                'start_time'     => substr($startNorm, 0, 5),
                'end_time'       => substr($endNorm, 0, 5),
                'duration_slots' => max(1, (int) ($sch->duration_slots ?: 1)),
                'status_label'   => $statusLabel,
                'sort_key'       => (int) ($sch->timeSlot?->slot_order ?? 999) . '-' . $startNorm,
            ];
        }

        usort($todaySchedules, fn ($a, $b) => strcmp((string) $a['sort_key'], (string) $b['sort_key']));
        $todaySchedules = array_map(function ($item) {
            unset($item['sort_key']);
            return $item;
        }, $todaySchedules);

        // Kehadiran GPS Guru Hari Ini
        $employee = Employee::where('user_id', $user->id)->first();
        if (!$employee && $teacher->employee_id) {
            $employee = Employee::find($teacher->employee_id);
        }
        $todayAtt = $employee
            ? EmployeeAttendance::where('employee_id', $employee->id)->whereDate('date', now()->toDateString())->first()
            : null;

        // Antrean tugas & bimbingan
        $courseIds = LmsCourse::whereIn('teacher_id', $tIds)->pluck('id')->all();
        $liveMeetingsCount = LmsCourse::whereIn('teacher_id', $tIds)->where('meeting_active', true)->count();

        $pendingSubmissionsCount = 0;
        if (!empty($courseIds)) {
            $pendingSubmissionsCount = LmsSubmission::whereIn('status', ['submitted', 'late'])
                ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->count();
        }

        $pendingPklLogsCount = 0;
        if (Schema::hasTable('pkl_placements')) {
            $pendingPklLogsCount = PklLog::where('status', 'pending')
                ->whereHas('placement', fn ($q) => $q->whereIn('teacher_id', $tIds))
                ->count();
        }

        $pendingFinalProjectLogsCount = 0;
        if (Schema::hasTable('final_projects')) {
            $pendingFinalProjectLogsCount = DB::table('final_project_logs')
                ->join('final_projects', 'final_project_logs.final_project_id', '=', 'final_projects.id')
                ->whereIn('final_projects.advisor_id', $tIds)
                ->where('final_project_logs.status', 'pending')
                ->count();
        }

        $unreadNotificationsCount = Notification::where('user_id', $user->id)->where('is_read', false)->count();

        $recentAnnouncements = [];
        try {
            $recentAnnouncements = News::published()
                ->latest('published_at')
                ->latest('id')
                ->take(3)
                ->get()
                ->map(fn ($a) => [
                    'id'         => (int) $a->id,
                    'title'      => (string) $a->title,
                    'content'    => (string) strip_tags((string) ($a->excerpt ?: $a->content ?: '')),
                    'created_at' => ($a->published_at ?? $a->created_at)?->format('d M Y') ?? '',
                ])
                ->values()
                ->all();
        } catch (\Throwable $e) {
            $recentAnnouncements = [];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'teacher' => [
                    'id'           => (int) ($teacher->id ?? 0),
                    'full_name'    => (string) ($teacher->full_name ?: $user->name),
                    'nip'          => (string) ($teacher->nip ?? ''),
                    'teacher_code' => (string) ($teacher->teacher_code ?? ''),
                    'school_name'  => (string) ($teacher->school?->name ?? 'Perguruan Pembda'),
                    'avatar_url'   => $avatarUrl,
                ],
                'today_label'       => now()->translatedFormat('d M Y'),
                'academic_year'     => $activeYear?->name,
                'today_attendance'  => $todayAtt ? [
                    'status'   => (string) $todayAtt->status,
                    'time_in'  => $todayAtt->time_in ? substr((string) $todayAtt->time_in, 0, 5) : null,
                    'time_out' => $todayAtt->time_out ? substr((string) $todayAtt->time_out, 0, 5) : null,
                    'notes'    => $todayAtt->notes,
                ] : null,
                'today_schedules'   => $todaySchedules,
                'stats' => [
                    'classes_count'                    => count($classIdSet),
                    'weekly_jp'                        => $weeklyJp,
                    'pending_submissions_count'        => $pendingSubmissionsCount,
                    'live_meetings_count'              => $liveMeetingsCount,
                    'pending_pkl_logs_count'           => $pendingPklLogsCount,
                    'pending_final_project_logs_count' => $pendingFinalProjectLogsCount,
                    'unread_notifications_count'       => $unreadNotificationsCount,
                    'reputation_points'                => (int) ($user->reputation?->total_points ?? 0),
                ],
                'announcements'     => $recentAnnouncements,
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/schedules
     */
    public function schedules(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();

        $days = [
            'monday'    => 'Senin',
            'tuesday'   => 'Selasa',
            'wednesday' => 'Rabu',
            'thursday'  => 'Kamis',
            'friday'    => 'Jumat',
            'saturday'  => 'Sabtu',
        ];
        $grouped = [];
        foreach ($days as $k => $lbl) {
            $grouped[$k] = [];
        }

        $schedules = Schedule::with(['subject', 'classroom', 'timeSlot', 'teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->where(function ($q) use ($tIds) {
                $q->whereIn('teacher_id', $tIds)
                    ->orWhereHas('teachingAssignment', fn ($tq) => $tq->whereIn('teacher_id', $tIds));
            })
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->get()
            ->sortBy(fn ($s) => sprintf('%04d-%s', (int) ($s->timeSlot?->slot_order ?? 999), (string) ($s->timeSlot?->start_time ?? $s->start_time ?? '00:00')));

        $totalJp = 0;
        $uniqueClasses = [];
        foreach ($schedules as $sch) {
            $dayKey = strtolower((string) $sch->day_of_week);
            if (!isset($grouped[$dayKey])) {
                continue;
            }
            $dur = max(1, (int) ($sch->duration_slots ?: 1));
            $totalJp += $dur;
            $cid = $sch->classroom_id ?? $sch->teachingAssignment?->classroom_id;
            if ($cid) {
                $uniqueClasses[$cid] = true;
            }
            $start = substr((string) ($sch->timeSlot?->start_time ?? $sch->start_time ?? '07:30:00'), 0, 5);
            $end = substr((string) ($sch->timeSlot?->end_time ?? $sch->end_time ?? '08:15:00'), 0, 5);

            $grouped[$dayKey][] = [
                'id'             => (int) $sch->id,
                'classroom_id'   => (int) ($cid ?? 0),
                'classroom_name' => (string) ($sch->classroom?->class_name ?? $sch->classroom?->name ?? $sch->teachingAssignment?->classroom?->class_name ?? '-'),
                'subject_name'   => (string) ($sch->subject?->name ?? $sch->teachingAssignment?->subject?->name ?? 'Mata Pelajaran'),
                'start_time'     => $start,
                'end_time'       => $end,
                'duration_slots' => $dur,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'active_day'     => strtolower(now()->format('l')),
                'day_labels'     => $days,
                'days'           => $grouped,
                'weekly_jp'      => $totalJp,
                'weekly_sessions'=> $schedules->count(),
                'unique_classes' => count($uniqueClasses),
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/attendance/self?month=YYYY-MM
     */
    public function selfAttendance(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        $monthParam = trim((string) $request->query('month', now()->format('Y-m')));
        try {
            $monthObj = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable $e) {
            $monthObj = now()->startOfMonth();
        }

        $year = $monthObj->year;
        $month = $monthObj->month;
        $daysInMonth = $monthObj->daysInMonth;

        $employee = Employee::where('user_id', $user->id)->first();
        if (!$employee && $teacher->employee_id) {
            $employee = Employee::find($teacher->employee_id);
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $activeYear = AcademicYear::where('is_active', true)->first();
        $teachingDays = Schedule::whereIn('teacher_id', $tIds)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->pluck('day_of_week')
            ->map(fn ($d) => strtolower((string) $d))
            ->unique()
            ->all();

        $atts = $employee
            ? EmployeeAttendance::where('employee_id', $employee->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->get()
                ->keyBy(fn ($att) => Carbon::parse($att->date)->day)
            : collect();

        $todayAtt = $employee
            ? EmployeeAttendance::where('employee_id', $employee->id)->whereDate('date', now()->toDateString())->first()
            : null;

        $holidays = [];
        $targetSchoolId = $teacher->school_id ?? $employee?->school_id ?? $user->school_id;
        if ($activeYear && $targetSchoolId) {
            $events = EducationalCalendar::where('academic_year_id', $activeYear->id)
                ->where('is_holiday', true)
                ->where(function ($q) use ($targetSchoolId) {
                    $q->where('level', 'yayasan')
                        ->orWhere(fn ($sq) => $sq->where('level', 'school')->where('school_id', $targetSchoolId));
                })
                ->get();
            foreach ($events as $ev) {
                $cur = Carbon::parse($ev->start_date);
                $end = Carbon::parse($ev->end_date);
                while ($cur->lte($end)) {
                    if ($cur->year === $year && $cur->month === $month) {
                        $holidays[$cur->day] = true;
                    }
                    $cur->addDay();
                }
            }
        }

        $summary = [
            'hadir'     => 0,
            'izin'      => 0,
            'sakit'     => 0,
            'alpha'     => 0,
            'scheduled' => 0,
        ];
        $records = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dt = Carbon::create($year, $month, $d);
            $dayName = strtolower($dt->format('l'));
            $isScheduled = in_array($dayName, $teachingDays, true);
            $isHoliday = isset($holidays[$d]) || $dt->isSunday();

            if ($isScheduled && !$isHoliday) {
                $summary['scheduled']++;
            }

            $att = $atts->get($d);
            if ($att) {
                $st = strtolower((string) $att->status);
                if (in_array($st, ['hadir', 'present'], true)) {
                    $summary['hadir']++;
                } elseif ($st === 'sakit') {
                    $summary['sakit']++;
                } elseif ($st === 'izin') {
                    $summary['izin']++;
                } elseif ($st === 'alpha') {
                    $summary['alpha']++;
                }

                $records[] = [
                    'date'     => $dt->format('Y-m-d'),
                    'day'      => $d,
                    'status'   => $st,
                    'time_in'  => $att->time_in ? substr((string) $att->time_in, 0, 5) : null,
                    'time_out' => $att->time_out ? substr((string) $att->time_out, 0, 5) : null,
                    'notes'    => $att->notes,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'month'   => $monthObj->format('Y-m'),
                'summary' => $summary,
                'today'   => $todayAtt ? [
                    'status'   => (string) $todayAtt->status,
                    'time_in'  => $todayAtt->time_in ? substr((string) $todayAtt->time_in, 0, 5) : null,
                    'time_out' => $todayAtt->time_out ? substr((string) $todayAtt->time_out, 0, 5) : null,
                ] : null,
                'records' => array_reverse($records),
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/attendance/gps-scan
     */
    public function gpsScan(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        $validated = $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'device_id' => 'nullable|string|max:120',
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        if ($lat == 0.0 && $lng == 0.0) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi GPS tidak valid atau belum aktif.',
            ], 422);
        }

        $employee = Employee::where('user_id', $user->id)->first();
        if (!$employee && $teacher->employee_id) {
            $employee = Employee::find($teacher->employee_id);
        }
        if (!$employee) {
            $employee = Employee::create([
                'school_id'         => $teacher->school_id ?? $user->school_id ?? 1,
                'user_id'           => $user->id,
                'employee_code'     => $teacher->teacher_code ?: ('TCH-' . $user->id),
                'full_name'         => $teacher->full_name ?: $user->name,
                'gender'            => $teacher->gender ?? 'L',
                'birth_place'       => $teacher->birth_place ?? '-',
                'employee_type'     => 'guru',
                'employment_status' => 'yayasan',
                'tmt_date'          => now()->format('Y-m-d'),
                'is_active'         => true,
            ]);
        }

        $maxRadius = (int) Setting::getValue('attendance_max_radius', 175);
        if ($maxRadius <= 0) {
            $maxRadius = 175;
        }

        $targetLocations = [];
        if ($teacher->school && (float) $teacher->school->latitude != 0.0 && (float) $teacher->school->longitude != 0.0) {
            $targetLocations[] = ['lat' => (float) $teacher->school->latitude, 'lng' => (float) $teacher->school->longitude];
        }
        $schools = School::where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude')->get();
        foreach ($schools as $sch) {
            if ((float) $sch->latitude != 0.0 && (float) $sch->longitude != 0.0) {
                $targetLocations[] = ['lat' => (float) $sch->latitude, 'lng' => (float) $sch->longitude];
            }
        }
        $targetLocations[] = [
            'lat' => (float) Setting::getValue('school_latitude', 1.28127778),
            'lng' => (float) Setting::getValue('school_longitude', 97.62566667),
        ];

        $minDistance = null;
        foreach ($targetLocations as $loc) {
            $d = $this->calculateDistance($lat, $lng, $loc['lat'], $loc['lng']);
            if ($minDistance === null || $d < $minDistance) {
                $minDistance = $d;
            }
        }

        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');
        $isPjjTeacher = PjjEmergencyService::isPjjActiveForTeacher($employee, $today);

        if (!$isPjjTeacher && $minDistance > $maxRadius) {
            return response()->json([
                'success'  => false,
                'message'  => 'Presensi ditolak! Jarak Anda ' . round($minDistance) . " m dari area sekolah (batas maksimal {$maxRadius} m).",
                'distance' => round($minDistance),
            ], 403);
        }

        $dayName = strtolower(now()->format('l'));
        $hasSchedule = $teacher->id
            ? Schedule::where('teacher_id', $teacher->id)->where('day_of_week', $dayName)->exists()
            : false;
        $notes = $isPjjTeacher ? 'pjj_wfh' : ((!$hasSchedule || date('m-d') === '08-17') ? 'tugas_khusus' : null);

        $att = EmployeeAttendance::firstOrCreate(
            ['employee_id' => $employee->id, 'date' => $today],
            [
                'school_id'    => $employee->school_id ?? $teacher->school_id ?? 1,
                'time_in'      => $nowTime,
                'status'       => 'hadir',
                'notes'        => $notes,
                'recorded_via' => $isPjjTeacher ? 'pjj_gps' : 'gps',
                'device_id'    => $validated['device_id'] ?? ('ANDROID-GURU-' . $user->id),
                'recorded_by'  => $user->id,
            ]
        );

        $action = 'check_in';
        $message = 'Presensi masuk berhasil dicatat pukul ' . substr($nowTime, 0, 5) . ' WIB (jarak ' . round($minDistance) . ' m).';

        if (!$att->wasRecentlyCreated) {
            $noOut = !$att->time_out || $att->time_out === '00:00:00' || $att->time_out === '00:00';
            if ($att->time_in && $noOut) {
                $att->update(['time_out' => $nowTime]);
                $action = 'check_out';
                $message = 'Presensi pulang berhasil dicatat pukul ' . substr($nowTime, 0, 5) . ' WIB.';
            } else {
                $action = 'already_completed';
                $message = 'Anda sudah melakukan presensi masuk dan pulang hari ini.';
            }
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => [
                'action'   => $action,
                'distance' => round((float) $minDistance),
                'time_in'  => $att->time_in ? substr((string) $att->time_in, 0, 5) : null,
                'time_out' => $att->time_out ? substr((string) $att->time_out, 0, 5) : null,
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/kbm-attendance?classroom_id=...&date=YYYY-MM-DD
     * Menggunakan TeachingAssignmentStudentFilterService agar mapel kejuruan SMK di kelas gabungan
     * hanya menampilkan siswa jurusan yang relevan (sesuai aturan AGENTS.md).
     */
    public function kbmAttendanceIndex(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        $tIds = $this->teacherIdsFor($request, $teacher);
        $user = $request->user();
        $isExecutive = $user && ($user->isOwnerOrSuperAdmin() || $user->isKetuaYayasan());
        $activeYear = AcademicYear::where('is_active', true)->first();
        $date = (string) $request->query('date', now()->toDateString());

        $classrooms = Classroom::where('is_active', true)
            ->when(
                !empty($tIds),
                function ($q) use ($tIds, $activeYear) {
                    $q->where(function ($sub) use ($tIds, $activeYear) {
                        $sub->whereHas('schedules', function ($sq) use ($tIds, $activeYear) {
                            $sq->whereIn('teacher_id', $tIds);
                            if ($activeYear) {
                                $sq->where('academic_year_id', $activeYear->id);
                            }
                        })
                        ->orWhereHas('teachingAssignments', function ($tq) use ($tIds, $activeYear) {
                            $tq->whereIn('teacher_id', $tIds);
                            if ($activeYear) {
                                $tq->where('academic_year_id', $activeYear->id);
                            }
                        })
                        ->orWhereIn('homeroom_teacher_id', $tIds);
                    });
                },
                fn ($q) => $isExecutive
                    ? $q->whereHas('school', fn ($sq) => $sq->where('type', '!=', 'YAYASAN')->where('is_active', true))
                    : $q->whereRaw('1 = 0')
            )
            ->orderBy('class_name')
            ->get();

        $selectedClassroomId = (int) $request->query('classroom_id', $classrooms->first()?->id ?? 0);
        $studentsList = [];
        $ruleInfo = 'Reguler';

        if ($selectedClassroomId > 0) {
            $classroom = Classroom::find($selectedClassroomId);
            if ($classroom) {
                $dayOfWeek = strtolower(Carbon::parse($date)->format('l'));
                $schedule = Schedule::with(['teachingAssignment.subject.programKeahlian', 'teachingAssignment.subject.major'])
                    ->whereIn('teacher_id', $tIds)
                    ->where('classroom_id', $selectedClassroomId)
                    ->where('day_of_week', $dayOfWeek)
                    ->first()
                    ?? Schedule::with(['teachingAssignment.subject.programKeahlian', 'teachingAssignment.subject.major'])
                        ->whereIn('teacher_id', $tIds)
                        ->where('classroom_id', $selectedClassroomId)
                        ->first();

                $assignment = $schedule?->teachingAssignment;
                if (!$assignment) {
                    $assignment = TeachingAssignment::with(['subject.programKeahlian', 'subject.major', 'classroom'])
                        ->whereIn('teacher_id', $tIds)
                        ->where('classroom_id', $selectedClassroomId)
                        ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                        ->where('is_active', true)
                        ->first();
                }

                $isHomeroom = in_array((int) $classroom->homeroom_teacher_id, $tIds, true);
                $allClassroomIds = [$selectedClassroomId];

                if ($assignment) {
                    $filterService = app(TeachingAssignmentStudentFilterService::class);
                    $students = $filterService->getStudentsForAssignment($assignment, $date);
                    $ruleInfo = ($isHomeroom ? '[Wali Kelas] ' : '') . ($assignment->subject?->name ?? 'Mata Pelajaran');
                    if (!empty($assignment->group_code)) {
                        $allClassroomIds = TeachingAssignment::whereIn('teacher_id', $tIds)
                            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                            ->where('group_code', $assignment->group_code)
                            ->pluck('classroom_id')
                            ->unique()
                            ->all();
                    }
                } else {
                    $students = $classroom->students()
                        ->whereIn('student_classes.status', ['aktif', 'enrolled', 'active'])
                        ->orderBy('full_name')
                        ->get();
                    $ruleInfo = $isHomeroom ? 'Wali Kelas (Semua Siswa)' : 'Reguler';
                }

                $existingMap = [];
                $existingRows = Attendance::whereIn('classroom_id', $allClassroomIds)
                    ->whereDate('date', $date)
                    ->get();
                foreach ($existingRows as $row) {
                    $existingMap[(int) $row->student_id] = (string) $row->status;
                }

                foreach ($students as $st) {
                    $studentsList[] = [
                        'id'        => (int) $st->id,
                        'full_name' => (string) $st->full_name,
                        'nis'       => (string) ($st->nis ?? ''),
                        'status'    => $existingMap[(int) $st->id] ?? null,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'date'                  => $date,
                'selected_classroom_id' => $selectedClassroomId,
                'rule_info'             => $ruleInfo,
                'classrooms'            => $classrooms->map(fn ($c) => [
                    'id'         => (int) $c->id,
                    'class_name' => (string) ($c->class_name ?? $c->name ?? 'Kelas'),
                ])->values()->all(),
                'students'              => $studentsList,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/kbm-attendance
     */
    public function kbmAttendanceStore(Request $request): JsonResponse
    {
        $teacher = $this->resolveTeacher($request);
        if (!$teacher) {
            return $this->formatTeacherForbidden();
        }

        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'date'         => 'required|date',
            'attendances'  => 'required|array',
        ]);

        $tIds = $this->teacherIdsFor($request, $teacher);
        $classroomId = (int) $validated['classroom_id'];
        $date = (string) $validated['date'];
        $classroom = Classroom::find($classroomId);
        $classroomName = $classroom?->class_name ?? $classroom?->name ?? 'Kelas';

        $dayOfWeek = strtolower(Carbon::parse($date)->format('l'));
        $schedule = Schedule::whereIn('teacher_id', $tIds)
            ->where('classroom_id', $classroomId)
            ->where('day_of_week', $dayOfWeek)
            ->first()
            ?? Schedule::whereIn('teacher_id', $tIds)
                ->where('classroom_id', $classroomId)
                ->first();
        $scheduleId = $schedule?->id;

        $currentTime = now()->format('H:i:s');
        $isToday = ($date === now()->toDateString());
        $studentIds = array_map('intval', array_keys($validated['attendances']));
        $students = Student::whereIn('id', $studentIds)->get()->keyBy('id');

        $activePklIds = [];
        try {
            $activePklIds = PklPlacement::activeOnDate($date)
                ->whereIn('student_id', $studentIds)
                ->pluck('student_id')
                ->flip()
                ->toArray();
        } catch (\Throwable $e) {
            $activePklIds = [];
        }

        $savedCount = 0;
        DB::beginTransaction();
        try {
            foreach ($validated['attendances'] as $rawSid => $rawStatus) {
                $studentId = (int) $rawSid;
                $status = strtolower(trim((string) $rawStatus));
                if (!in_array($status, ['hadir', 'terlambat', 'izin', 'sakit', 'alpha'], true)) {
                    continue;
                }

                $isPkl = isset($activePklIds[$studentId]);
                $timeIn = in_array($status, ['hadir', 'terlambat'], true) ? ($isToday ? $currentTime : null) : null;

                $att = Attendance::where('student_id', $studentId)
                    ->whereDate('date', $date)
                    ->when($scheduleId, fn ($q) => $q->where('schedule_id', $scheduleId), fn ($q) => $q->where('classroom_id', $classroomId)->whereNull('schedule_id'))
                    ->first();

                if ($att) {
                    $finalStatus = ($isPkl && $status === 'terlambat') ? 'hadir' : $status;
                    $att->update([
                        'classroom_id' => $classroomId,
                        'schedule_id'  => $scheduleId,
                        'status'       => $finalStatus,
                        'time_in'      => $timeIn ?: $att->time_in,
                    ]);
                } else {
                    $att = Attendance::create([
                        'student_id'   => $studentId,
                        'classroom_id' => $classroomId,
                        'schedule_id'  => $scheduleId,
                        'date'         => $date,
                        'status'       => ($isPkl && $status === 'terlambat') ? 'hadir' : $status,
                        'time_in'      => $timeIn,
                        'recorded_via' => 'manual',
                        'created_by'   => $request->user()->id,
                    ]);
                }

                $dailyExists = Attendance::where('student_id', $studentId)
                    ->whereDate('date', $date)
                    ->whereNull('schedule_id')
                    ->exists();
                if (!$dailyExists) {
                    Attendance::create([
                        'student_id'   => $studentId,
                        'classroom_id' => $classroomId,
                        'schedule_id'  => null,
                        'date'         => $date,
                        'status'       => $status,
                        'time_in'      => $timeIn,
                        'recorded_via' => 'manual',
                        'created_by'   => $request->user()->id,
                    ]);
                }

                $student = $students->get($studentId);
                if ($student && $student->user_id) {
                    $pts = match ($status) {
                        'hadir'     => 10,
                        'terlambat' => 5,
                        'alpha'     => -10,
                        default     => 0,
                    };
                    if ($pts !== 0) {
                        try {
                            ReputationLog::log($student->user_id, $pts, 'attendance', "Kehadiran di kelas {$classroomName} (" . ucfirst($status) . ')', $att);
                        } catch (\Throwable $e) {
                            Log::warning('Teacher KBM reputation warning: ' . $e->getMessage());
                        }
                    }
                }
                $savedCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Teacher kbmAttendanceStore failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan absensi KBM.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => "Absensi KBM berhasil disimpan untuk {$savedCount} siswa.",
            'data'    => ['saved_count' => $savedCount],
        ]);
    }
}
