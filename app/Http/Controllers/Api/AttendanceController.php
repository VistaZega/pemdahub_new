<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * Endpoint untuk Face Recognition Camera / Service
     * POST /api/attendance/face-scan
     */
    public function handleFaceScan(Request $request)
    {
        $apiKey = $request->header('X-Kiosk-API-Key') ?? $request->input('api_key');
        if ($apiKey !== config('services.kiosk.api_key', 'RAHASIA-PEMBDAHUB-12345')) {
            return response()->json(['status' => 'error', 'message' => 'API Key invalid'], 401);
        }

        $validated = $request->validate([
            'entity_type' => 'nullable|in:student,employee',
            'entity_id'   => 'nullable|integer',
            'student_id'  => 'nullable|integer',
            'device_id'   => 'nullable|string|max:100',
        ]);

        $entityType = $validated['entity_type'] ?? 'student';
        $entityId = $validated['entity_id'] ?? $validated['student_id'] ?? null;

        if (!$entityId) {
            return response()->json(['status' => 'error', 'message' => 'entity_id atau student_id wajib diisi'], 422);
        }

        $deviceId = $validated['device_id'] ?? 'FACE-CAM-01';

        if ($entityType === 'employee') {
            $employee = \App\Models\Employee::where('id', $entityId)
                ->where('is_active', true)
                ->first();

            if (!$employee) {
                return response()->json(['status' => 'error', 'message' => 'Guru/Pegawai tidak ditemukan atau nonaktif'], 404);
            }

            if (!empty($validated['device_id'])) {
                try {
                    \App\Models\Device::updateOrCreate(
                        ['device_code' => $deviceId],
                        [
                            'name'         => $deviceId,
                            'school_id'    => $employee->school_id,
                            'status'       => 'active',
                            'ip_address'   => $request->ip(),
                            'last_seen_at' => now(),
                        ]
                    );
                } catch (\Throwable $devEx) {}
            }

            return $this->recordEmployeeKioskAttendance($employee, 'face', $deviceId);
        }

        $student = \App\Models\Student::where('id', $entityId)
            ->whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
            ->first();

        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Siswa tidak ditemukan atau nonaktif'], 404);
        }

        if (!empty($validated['device_id'])) {
            try {
                \App\Models\Device::updateOrCreate(
                    ['device_code' => $deviceId],
                    [
                        'name'         => $deviceId,
                        'school_id'    => $student->school_id,
                        'status'       => 'active',
                        'ip_address'   => $request->ip(),
                        'last_seen_at' => now(),
                    ]
                );
            } catch (\Throwable $devEx) {}
        }

        return $this->recordStudentKioskAttendance($student, 'face', $deviceId);
    }

    /**
     * Daftar siswa, guru, dan pegawai aktif + URL foto profil untuk sinkronisasi face embedding
     * GET /api/attendance/face-students
     */
    public function getFaceStudents(Request $request)
    {
        $apiKey = $request->header('X-Kiosk-API-Key') ?? $request->input('api_key');
        if ($apiKey !== config('services.kiosk.api_key', 'RAHASIA-PEMBDAHUB-12345')) {
            return response()->json(['status' => 'error', 'message' => 'API Key invalid'], 401);
        }

        try {
            $resolveRawPhotoUrl = function (?string $rawPhoto): ?string {
                if (empty($rawPhoto)) {
                    return null;
                }
                if (filter_var($rawPhoto, FILTER_VALIDATE_URL) || str_starts_with($rawPhoto, 'http://') || str_starts_with($rawPhoto, 'https://')) {
                    $url = $rawPhoto;
                } else {
                    $clean = ltrim(preg_replace('#^/?storage/#', '', $rawPhoto), '/');
                    $url = asset('storage/' . $clean);
                }
                return str_ends_with($url, 'default-avatar.svg') ? null : $url;
            };

            $schoolIds = \App\Models\School::schoolsOnly()->pluck('id');

            $students = \App\Models\Student::with([
                    'school:id,name,type',
                    'applicant:id,student_id,photo_path',
                    'user:id,photo',
                    'studentClasses' => function ($q) {
                        $q->where('status', 'aktif')->latest('id')->with('classroom:id,class_name');
                    },
                ])
                ->whereIn('school_id', $schoolIds)
                ->whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
                ->select(['id', 'school_id', 'user_id', 'nis', 'nisn', 'full_name', 'photo'])
                ->get()
                ->map(function ($s) use ($resolveRawPhotoUrl) {
                    $rawPhoto = $s->photo ?: ($s->applicant?->photo_path ?: $s->user?->photo);
                    $photoUrl = $resolveRawPhotoUrl($rawPhoto);
                    $activeClass = $s->studentClasses->first();

                    return [
                        'entity_type' => 'student',
                        'entity_id'   => $s->id,
                        'student_id'  => $s->id,
                        'nis'         => $s->nis,
                        'full_name'   => $s->full_name,
                        'role_label'  => 'Siswa',
                        'school'      => $s->school?->name,
                        'class_name'  => $activeClass?->classroom?->class_name,
                        'has_photo'   => !empty($photoUrl),
                        'photo_url'   => $photoUrl,
                    ];
                });

            $employees = \App\Models\Employee::with([
                    'school:id,name,type',
                    'teacher:id,employee_id,photo',
                    'user:id,photo',
                ])
                ->where('is_active', true)
                ->select(['id', 'school_id', 'user_id', 'employee_code', 'full_name', 'employee_type', 'photo'])
                ->get()
                ->map(function ($e) use ($resolveRawPhotoUrl) {
                    $rawPhoto = $e->getRawOriginal('photo') ?: ($e->teacher?->getRawOriginal('photo') ?: $e->user?->photo);
                    $photoUrl = $resolveRawPhotoUrl($rawPhoto);
                    $roleLabel = ($e->employee_type === 'guru' || $e->teacher) ? 'Guru' : 'Pegawai';

                    return [
                        'entity_type' => 'employee',
                        'entity_id'   => $e->id,
                        'student_id'  => null,
                        'nis'         => $e->employee_code,
                        'full_name'   => $e->full_name,
                        'role_label'  => $roleLabel,
                        'school'      => $e->school?->name ?? 'Yayasan Pembda',
                        'class_name'  => $roleLabel,
                        'has_photo'   => !empty($photoUrl),
                        'photo_url'   => $photoUrl,
                    ];
                });

            return response()->json([
                'status'              => 'success',
                'total'               => $students->count(),
                'with_photo'          => $students->where('has_photo', true)->count(),
                'employees_total'     => $employees->count(),
                'employees_with_photo'=> $employees->where('has_photo', true)->count(),
                'students'            => $students->values(),
                'employees'           => $employees->values(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Logika terpusat pencatatan absensi harian siswa dari station (RFID, QR, Face)
     * agar anti-duplikasi dan notifikasi konsisten.
     */
    private function recordStudentKioskAttendance(\App\Models\Student $student, string $recordedVia, string $deviceId)
    {
        $today = now()->format('Y-m-d');
        $currentTime = now()->format('H:i:s');

        $studentClass = $student->studentClasses()
            ->where('status', 'aktif')
            ->latest('id')
            ->first();

        if (!$studentClass) {
            return response()->json([
                'status' => 'error', 'nama' => $student->full_name,
                'message' => 'Siswa tdk di kelas'
            ], 200);
        }

        $classroom = $studentClass->classroom;
        if (!$classroom || !$classroom->is_active) {
            return response()->json([
                'status' => 'error', 'nama' => $student->full_name,
                'message' => 'Rombel tdk aktif'
            ], 200);
        }

        // Cek absensi HARIAN hari ini (schedule_id = null, bukan absensi per-mapel)
        $existingAttendance = \App\Models\Attendance::where('student_id', $student->id)
            ->where('date', $today)
            ->whereNull('schedule_id')
            ->first();

        if ($existingAttendance) {
            $isNotCheckedOut = !$existingAttendance->time_out || $existingAttendance->time_out === '00:00:00' || $existingAttendance->time_out === '00:00';
            if ($existingAttendance->time_in && $isNotCheckedOut) {
                $lastScan = \Carbon\Carbon::parse($today . ' ' . $existingAttendance->time_in);
                $diffSeconds = now()->timestamp - $lastScan->timestamp;
                $cooldown = config('services.kiosk.cooldown_seconds', 300);
                if ($diffSeconds >= 0 && $diffSeconds < $cooldown) {
                    return response()->json([
                        'status' => 'info', 'nama' => $student->full_name,
                        'kelas' => $classroom->class_name,
                        'message' => 'Sdh Masuk ' . $lastScan->format('H:i'),
                        'action_code' => 'COOLDOWN'
                    ], 200);
                }
                $existingAttendance->update(['time_out' => $currentTime]);

                try {
                    $schoolName = $classroom->school?->name ?? ($student->school?->name ?? '');
                    \App\Services\RunningTextService::recordInterrupt(
                        $student->full_name,
                        $classroom->class_name ?? '',
                        'PULANG',
                        date('H:i', strtotime($currentTime)),
                        'Pulang',
                        $schoolName
                    );
                } catch (\Throwable $ignEx) {}

                return response()->json([
                    'status' => 'success', 'nama' => $student->full_name,
                    'kelas' => $classroom->class_name, 'waktu' => date('H:i', strtotime($currentTime)),
                    'message' => 'Berhasil Pulang', 'action_code' => 'CHECK_OUT'
                ], 200);
            }

            return response()->json([
                'status' => 'error', 'nama' => $student->full_name,
                'kelas' => $classroom->class_name,
                'message' => 'Sudah Absen!', 'action_code' => 'ALREADY_ATTENDED'
            ], 200);
        }

        $entryTime = $classroom->entry_time ?? '07:30';
        $tolerance = $classroom->late_tolerance ?? 15;
        $lateLimit = date('H:i:s', strtotime("$entryTime +$tolerance minutes"));
        $status = ($currentTime > $lateLimit) ? 'terlambat' : 'hadir';

        $attendance = \App\Models\Attendance::create([
            'student_id'   => $student->id,
            'classroom_id' => $studentClass->classroom_id,
            'date'         => $today,
            'time_in'      => $currentTime,
            'status'       => $status,
            'recorded_via' => $recordedVia,
            'device_id'    => $deviceId,
        ]);

        if ($student->user_id) {
            $points = match($status) {
                'hadir' => 10,
                'alpha' => -10,
                default => 0
            };
            $classroomName = $classroom->class_name ?: 'Kelas';
            $desc = "Kehadiran di kelas " . $classroomName . " (" . ucfirst($status) . ")";
            \App\Models\ReputationLog::log($student->user_id, $points, 'attendance', $desc, $attendance);
        }

        try {
            $schoolName = $classroom->school?->name ?? ($student->school?->name ?? '');
            \App\Services\RunningTextService::recordInterrupt(
                $student->full_name,
                $classroom->class_name ?? '',
                'MASUK',
                date('H:i', strtotime($currentTime)),
                $status === 'terlambat' ? 'Terlambat' : 'Hadir',
                $schoolName
            );
        } catch (\Throwable $ignEx) {}

        return response()->json([
            'status' => 'success', 'nama' => $student->full_name,
            'kelas' => $classroom->class_name, 'waktu' => date('H:i', strtotime($currentTime)),
            'message' => $status === 'terlambat' ? 'Terlambat' : 'Berhasil Masuk', 'action_code' => 'CHECK_IN'
        ], 200);
    }

    /**
     * Logika terpusat pencatatan absensi harian Guru & Pegawai dari station (RFID, QR, Face).
     */
    private function recordEmployeeKioskAttendance(\App\Models\Employee $employee, string $recordedVia, string $deviceId)
    {
        $today = now()->format('Y-m-d');
        $currentTime = now()->format('H:i:s');

        $existingAttendance = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
            ->where('date', $today)
            ->first();

        $jabatan = $employee->getPrimaryPosition()?->position_name ?? ($employee->isTeacher() ? 'Guru' : 'Staf');

        if ($existingAttendance) {
            $isNotCheckedOut = !$existingAttendance->time_out || $existingAttendance->time_out === '00:00:00' || $existingAttendance->time_out === '00:00';
            if ($existingAttendance->time_in && $isNotCheckedOut) {
                $lastScan = \Carbon\Carbon::parse($today . ' ' . $existingAttendance->time_in);
                $diffSeconds = now()->timestamp - $lastScan->timestamp;
                $cooldown = config('services.kiosk.cooldown_seconds', 300);
                if ($diffSeconds >= 0 && $diffSeconds < $cooldown) {
                    return response()->json([
                        'status' => 'info', 'nama' => $employee->full_name,
                        'kelas' => $jabatan,
                        'message' => 'Sdh Masuk ' . $lastScan->format('H:i'),
                        'action_code' => 'COOLDOWN'
                    ], 200);
                }
                $existingAttendance->update(['time_out' => $currentTime]);

                try {
                    $schoolName = $employee->school?->name ?? 'Yayasan Pembda';
                    \App\Services\RunningTextService::recordInterrupt(
                        $employee->full_name,
                        $jabatan,
                        'PULANG',
                        date('H:i', strtotime($currentTime)),
                        'Pulang',
                        $schoolName
                    );
                } catch (\Throwable $ignEx) {}

                return response()->json([
                    'status' => 'success', 'nama' => $employee->full_name,
                    'kelas' => $jabatan, 'waktu' => date('H:i', strtotime($currentTime)),
                    'message' => 'Berhasil Pulang', 'action_code' => 'CHECK_OUT'
                ], 200);
            }
            return response()->json([
                'status' => 'error', 'nama' => $employee->full_name,
                'kelas' => $jabatan,
                'message' => 'Sudah Absen!', 'action_code' => 'ALREADY_ATTENDED'
            ], 200);
        }

        $isTeacher = $employee->isTeacher();
        $hasScheduleToday = false;
        $notes = null;

        if ($isTeacher) {
            $dayOfWeekString = strtolower(now()->format('l'));
            if ($employee->teacher) {
                $hasScheduleToday = \App\Models\Schedule::where('teacher_id', $employee->teacher->id)
                    ->where('day_of_week', $dayOfWeekString)
                    ->exists();
            }
            if (!$hasScheduleToday) {
                $notes = 'tugas_khusus';
            }
        } else {
            $isWeekend = in_array(now()->format('D'), ['Sat', 'Sun']);
            if ($isWeekend) {
                $notes = 'tugas_khusus';
            }
        }

        $attendance = \App\Models\EmployeeAttendance::create([
            'employee_id'  => $employee->id,
            'school_id'    => $employee->school_id,
            'date'         => $today,
            'time_in'      => $currentTime,
            'status'       => 'hadir',
            'notes'        => $notes,
            'recorded_via' => $recordedVia,
            'device_id'    => $deviceId,
        ]);

        $enableIndividualTeacherWa = \App\Models\Setting::getValue('wa_send_teacher_attendance', false);
        $empPhone = $employee->phone ?? $employee->user?->phone_number ?? null;
        if ($enableIndividualTeacherWa && $empPhone) {
            try {
                $waService = app(\App\Services\WhatsAppService::class);
                $templateName = $isTeacher ? 'teacher.attendance' : 'employee.attendance';
                $waService->sendTemplate($empPhone, $templateName, [
                    'nama' => $employee->full_name,
                    'tanggal' => date('d F Y', strtotime($today)),
                    'waktu' => date('H:i', strtotime($currentTime)),
                    'status' => 'Hadir Tepat Waktu',
                    'tipe_absen' => 'Masuk',
                    'jabatan' => $jabatan,
                ]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('WA Employee Attendance Notification Failed: ' . $e->getMessage());
            }
        }

        $displayMsg = 'Berhasil Masuk';
        if ($isTeacher) {
            if (!$hasScheduleToday) {
                $displayMsg = 'Tugas Khusus';
                if ($employee->user_id) {
                    \App\Models\ReputationLog::log(
                        $employee->user_id,
                        15,
                        'attendance',
                        'Tugas Khusus: Kehadiran di luar jadwal mengajar',
                        $attendance
                    );
                }
            } else {
                $displayMsg = 'Hadir Mengajar';
            }
        } else {
            $isWeekend = in_array(now()->format('D'), ['Sat', 'Sun']);
            if ($isWeekend) {
                $displayMsg = 'Tugas Khusus';
                if ($employee->user_id) {
                    \App\Models\ReputationLog::log(
                        $employee->user_id,
                        15,
                        'attendance',
                        'Tugas Khusus: Jam tambahan di luar hari masuk',
                        $attendance
                    );
                }
            } else {
                $schoolClassroom = \App\Models\Classroom::where('school_id', $employee->school_id)
                    ->whereNotNull('entry_time')
                    ->first();
                $entryTime = $schoolClassroom ? $schoolClassroom->entry_time : '07:30';
                if ($currentTime > ($entryTime . ':00')) {
                    $displayMsg = 'Terlambat';
                }
            }
        }

        try {
            $schoolName = $employee->school?->name ?? 'Yayasan Pembda';
            $statusLabel = match($displayMsg) {
                'Terlambat' => 'Terlambat',
                'Tugas Khusus' => 'Tugas Khusus',
                default => 'Hadir'
            };
            \App\Services\RunningTextService::recordInterrupt(
                $employee->full_name,
                $jabatan,
                'MASUK',
                date('H:i', strtotime($currentTime)),
                $statusLabel,
                $schoolName
            );
        } catch (\Throwable $ignEx) {}

        return response()->json([
            'status' => 'success', 'nama' => $employee->full_name,
            'kelas' => $jabatan, 'waktu' => date('H:i', strtotime($currentTime)),
            'message' => $displayMsg, 'action_code' => 'CHECK_IN'
        ], 200);
    }

    /**
     * Endpoint untuk Hardware Kiosk ESP32 (RFID)
     * POST /api/attendance/rfid-scan
     */
    public function handleRfidScan(Request $request)
    {
        try {
            // Debug: Log the attempt (safely)
            try {
                \Illuminate\Support\Facades\Log::info('Kiosk Scan Attempt', [
                    'ip' => $request->ip(),
                    'uid' => $request->uid,
                    'type' => $request->type, // 'rfid' atau 'qr' jika dikirim oleh alat
                    'api_key_header' => $request->header('X-Kiosk-API-Key'),
                    'user_agent' => $request->header('User-Agent')
                ]);
            } catch (\Throwable $logEx) {}

            // 1. Keamanan Sederhana
            $apiKey = $request->header('X-Kiosk-API-Key') ?? $request->input('api_key');
            if ($apiKey !== config('services.kiosk.api_key', 'RAHASIA-PEMBDAHUB-12345')) {
                return response()->json(['status' => 'error', 'message' => 'API Key invalid'], 401);
            }

            $request->validate(['uid' => 'required|string']);
            $rawUid = strtoupper(trim($request->uid));
            
            // Generate semua variasi UID (Hex, Reversed Hex, Decimal, Reversed Decimal)
            $candidates = $this->getUidCandidates($rawUid);

            $type = $request->input('type'); // Opsional: 'rfid' atau 'qr'

            // Tulis UID ke scan-buffer agar browser (modal registrasi RFID) bisa mengambilnya
            $bufferFile = storage_path('app/rfid_scan_buffer.json');
            @file_put_contents($bufferFile, json_encode(['uid' => $rawUid, 'candidates' => $candidates, 'time' => time()]));
            
            // Catat liveness device ke tabel devices
            if ($request->filled('device_id')) {
                try {
                    $devCode = trim($request->input('device_id'));
                    $devSchoolId = null;
                    if (stripos($devCode, 'SMP') !== false) {
                        $devSchoolId = \App\Models\School::where('type', 'SMP')->where('is_active', true)->value('id');
                    } elseif (stripos($devCode, 'SMA') !== false) {
                        $devSchoolId = \App\Models\School::where('type', 'SMA')->where('is_active', true)->value('id');
                    } elseif (stripos($devCode, 'SMK') !== false || stripos($devCode, 'TEFA') !== false) {
                        $devSchoolId = \App\Models\School::where('type', 'SMK')->where('is_active', true)->value('id');
                    }
                    \App\Models\Device::updateOrCreate(
                        ['device_code' => $devCode],
                        [
                            'name'         => $devCode,
                            'school_id'    => $devSchoolId,
                            'status'       => 'active',
                            'ip_address'   => $request->ip(),
                            'last_seen_at' => now(),
                        ]
                    );
                } catch (\Throwable $devEx) {}
            }

            $today = now()->format('Y-m-d');
            $currentTime = now()->format('H:i:s');

            $student = null;
            $employee = null;
            $teacher = null;
            $tefaEmployee = null;

            $status = 'hadir';
            // =========================================================================
            // 2. IDENTIFIKASI ENTITAS (GURU / PEGAWAI / KARYAWAN TEFA / SISWA)
            // =========================================================================

            // TAHAP A: EXACT MATCH LOOKUP (Prioritas Tertinggi untuk QR Code & RFID Langsung)
            // -------------------------------------------------------------------------
            
            // 1. Cari di Teacher (Guru / Kepala Sekolah) berdasarkan teacher_code
            $teacher = \App\Models\Teacher::where('is_active', true)
                ->where('teacher_code', $rawUid)
                ->first();

            // 2. Cari di Employee (Pegawai / Staf / Guru) jika belum ketemu
            if (!$teacher) {
                $employee = \App\Models\Employee::where('is_active', true)
                    ->where(function($q) use ($rawUid) {
                        $q->where('employee_code', $rawUid)
                          ->orWhere('rfid_uid', $rawUid)
                          ->orWhere('nip', $rawUid);
                    })
                    ->first();
            }

            // 3. Cari di TefaEmployee (Karyawan Bengkelin TEFA)
            if (!$teacher && !$employee) {
                $tefaEmployee = \App\Models\TefaEmployee::where('is_active', true)
                    ->where('rfid_uid', $rawUid)
                    ->first();
            }

            // 4. Cari di Siswa (NISN, RFID UID, atau NIS)
            //    NISN dan RFID UID bersifat unik secara global, sedangkan NIS hanya unik per-sekolah.
            //    Jika NIS bertabrakan antar sekolah, gunakan konteks device/school untuk disambiguasi.
            if (!$teacher && !$employee && !$tefaEmployee) {
                // Prioritas 1: Cari via NISN atau RFID (identifikasi pasti, unik global)
                $student = \App\Models\Student::whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
                    ->where(function($q) use ($rawUid) {
                        $q->where('nisn', $rawUid)
                          ->orWhere('rfid_uid', $rawUid);
                    })
                    ->first();

                // Prioritas 2: Jika belum ditemukan, cari via NIS (bisa duplikat lintas sekolah)
                if (!$student) {
                    $nisCandidates = \App\Models\Student::whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
                        ->where('nis', $rawUid)
                        ->get();

                    if ($nisCandidates->count() === 1) {
                        // NIS unik — langsung ambil
                        $student = $nisCandidates->first();
                    } elseif ($nisCandidates->count() > 1) {
                        // ============================================================
                        // NIS COLLISION: disambiguasi dari berbagai sumber konteks
                        // ============================================================
                        $resolvedSchoolId = $this->resolveSchoolContext($request);

                        if ($resolvedSchoolId) {
                            $student = $nisCandidates->where('school_id', $resolvedSchoolId)->first();
                        }

                        // Fallback: ambil yang pertama jika disambiguasi gagal
                        if (!$student) {
                            $student = $nisCandidates->first();
                            try {
                                \Illuminate\Support\Facades\Log::warning('NIS Collision - Disambiguasi Gagal', [
                                    'nis' => $rawUid,
                                    'candidates' => $nisCandidates->map(fn($c) => [
                                        'id' => $c->id,
                                        'name' => $c->full_name,
                                        'school_id' => $c->school_id,
                                        'school' => $c->school->name ?? '?',
                                    ])->toArray(),
                                    'picked' => $student->full_name . ' (school_id=' . $student->school_id . ')',
                                    'device_id' => $request->input('device_id', ''),
                                    'school_id_param' => $request->input('school_id', ''),
                                    'ip' => $request->ip(),
                                ]);
                            } catch (\Throwable $logEx) {}
                        }
                    }
                }
            }

            // 5. Cek User Account (jika scan username akun)
            if (!$teacher && !$employee && !$tefaEmployee && !$student) {
                $matchedUser = \App\Models\User::where('username', $rawUid)->first();
                if ($matchedUser) {
                    if ($matchedUser->role === 'guru') {
                        $teacher = \App\Models\Teacher::where('user_id', $matchedUser->id)->first();
                    } elseif (in_array($matchedUser->role, ['pegawai', 'kepala_sekolah', 'admin_sekolah'])) {
                        $employee = \App\Models\Employee::where('user_id', $matchedUser->id)->first();
                    } elseif ($matchedUser->role === 'siswa') {
                        $student = \App\Models\Student::where('user_id', $matchedUser->id)
                            ->whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
                            ->first();
                    }
                }
            }

            // TAHAP B: RFID HARDWARE CANDIDATE MATCH (Jika RFID dibaca dengan variasi Hex/Dec)
            // -------------------------------------------------------------------------
            if (!$teacher && !$employee && !$tefaEmployee && !$student) {
                // Cari di Siswa via RFID candidates
                $student = \App\Models\Student::whereIn('rfid_uid', $candidates)
                    ->whereIn('status', \App\Models\StudentStatusHistory::ACTIVE_STATUSES)
                    ->first();

                // Cari di Pegawai/Guru via RFID candidates
                if (!$student) {
                    $employee = \App\Models\Employee::whereIn('rfid_uid', $candidates)
                        ->where('is_active', true)
                        ->first();
                }

                // Cari di Karyawan TEFA via RFID candidates
                if (!$student && !$teacher && !$employee) {
                    $tefaEmployee = \App\Models\TefaEmployee::whereIn('rfid_uid', $candidates)
                        ->where('is_active', true)
                        ->first();
                }
            }

            // RESOLUSI RELASI TEACHER -> EMPLOYEE
            // Pastikan jika Teacher ditemukan, model Employee terkait terisi untuk EmployeeAttendance
            if ($teacher && !$employee) {
                if ($teacher->employee_id) {
                    $employee = \App\Models\Employee::find($teacher->employee_id);
                }
                if (!$employee && $teacher->user_id) {
                    $employee = \App\Models\Employee::where('user_id', $teacher->user_id)->first();
                }
                if (!$employee) {
                    $employee = \App\Models\Employee::firstOrCreate(
                        ['user_id' => $teacher->user_id ?? 0],
                        [
                            'school_id' => $teacher->school_id,
                            'employee_code' => $teacher->teacher_code ?? ('G-' . $teacher->id),
                            'full_name' => $teacher->full_name,
                            'gender' => $teacher->gender ?? 'L',
                            'employee_type' => 'guru',
                            'employment_status' => 'yayasan',
                            'tmt_date' => now()->format('Y-m-d'),
                            'is_active' => true,
                        ]
                    );
                    if (!$teacher->employee_id) {
                        $teacher->update(['employee_id' => $employee->id]);
                    }
                }
            }

            // 3. JIKA TIDAK DITEMUKAN → Cek diagnosa status non-aktif sebelum melempar "KARTU BARU"
            if (!$student && !$employee && !$tefaEmployee) {
                // Cek apakah ada siswa dengan RFID ini tapi statusnya tidak termasuk ACTIVE_STATUSES
                $inactiveStudent = \App\Models\Student::whereIn('rfid_uid', $candidates)->first();
                if ($inactiveStudent) {
                    return response()->json([
                        'status' => 'error',
                        'nama' => $inactiveStudent->full_name,
                        'message' => 'Status: ' . strtoupper($inactiveStudent->status ?? 'NON-AKTIF'),
                        'action_code' => 'INACTIVE_STUDENT',
                        'uid' => $rawUid,
                        'waktu' => date('H:i'),
                    ], 200);
                }

                return response()->json([
                    'status' => 'info',
                    'nama' => 'KARTU BARU',
                    'kelas' => 'UID: ' . $rawUid,
                    'message' => 'Daftarkan di Admin',
                    'action_code' => 'NEW_CARD',
                    'uid' => $rawUid,
                    'waktu' => date('H:i'),
                ], 200);
            }

            // 4. ABSENSI SISWA
            if ($student) {
                $isQrScan = ($type === 'qr')
                    || ($student && ($rawUid === $student->nis || $rawUid === $student->nisn));
                $recordedVia = $isQrScan ? 'qr' : 'rfid';
                $deviceId = $request->input('device_id', 'KIOSK-' . substr($rawUid, -4));

                return $this->recordStudentKioskAttendance($student, $recordedVia, $deviceId);
            }

            // 5. ABSENSI GURU / PEGAWAI
            if ($employee) {
                $isQrScan = ($type === 'qr')
                    || ($employee && ($rawUid === $employee->employee_code || $rawUid === $employee->nip))
                    || ($teacher && $rawUid === $teacher->teacher_code);
                $recordedVia = $isQrScan ? 'qr' : 'rfid';
                $deviceId = $request->input('device_id', 'KIOSK-EMP');

                return $this->recordEmployeeKioskAttendance($employee, $recordedVia, $deviceId);
            }

            // 6. ABSENSI KARYAWAN TEFA (BENGKELIN)
            if ($tefaEmployee) {
                $existingAtt = \App\Models\TefaAttendance::where('tefa_employee_id', $tefaEmployee->id)
                    ->where('date', $today)
                    ->first();

                $jabatan = $tefaEmployee->position ?? 'Karyawan Tefa';

                if ($existingAtt) {
                    $isNotCheckedOut = !$existingAtt->time_out || $existingAtt->time_out === '00:00:00' || $existingAtt->time_out === '00:00';
                    if ($existingAtt->time_in && $isNotCheckedOut) {
                        // Anti-spam cooldown: minimal 5 menit
                        $lastScan = \Carbon\Carbon::parse($today . ' ' . $existingAtt->time_in);
                        $diffSeconds = now()->timestamp - $lastScan->timestamp;
                        $cooldown = config('services.kiosk.cooldown_seconds', 300);
                        if ($diffSeconds >= 0 && $diffSeconds < $cooldown) {
                            return response()->json([
                                'status' => 'info', 'nama' => substr($tefaEmployee->name, 0, 16),
                                'message' => 'Sdh Masuk ' . $lastScan->format('H:i'),
                                'action_code' => 'COOLDOWN'
                            ], 200);
                        }
                        $existingAtt->update(['time_out' => $currentTime]);
                        return response()->json([
                            'status' => 'success', 'nama' => substr($tefaEmployee->name, 0, 16),
                            'kelas' => substr($jabatan, 0, 16), 'waktu' => date('H:i', strtotime($currentTime)),
                            'message' => 'Berhasil Pulang', 'action_code' => 'CHECK_OUT'
                        ], 200);
                    }
                    $existingAtt->update(['time_out' => $currentTime]);
                    return response()->json([
                        'status' => 'success', 'nama' => substr($tefaEmployee->name, 0, 16),
                        'kelas' => substr($jabatan, 0, 16), 'waktu' => date('H:i', strtotime($currentTime)),
                        'message' => 'Update Pulang', 'action_code' => 'CHECK_OUT'
                    ], 200);
                }

                // Absen Masuk
                $isWeekend = in_array(now()->format('D'), ['Sun']); // Waktu kerja Senin s.d Sabtu
                $status = 'hadir';
                $notes = 'Tepat Waktu';

                if ($isWeekend) {
                    $notes = 'Lembur (Minggu)';
                } else {
                    // Waktu kerja 08.00 s.d 17.00
                    if ($currentTime > '08:00:00') {
                        $status = 'terlambat';
                        $notes = 'Terlambat Masuk';
                    }
                }

                \App\Models\TefaAttendance::create([
                    'tefa_employee_id' => $tefaEmployee->id,
                    'date' => $today,
                    'time_in' => $currentTime,
                    'status' => $status,
                    'notes' => $notes,
                    'recorded_via' => 'rfid',
                    'device_id' => $request->input('device_id', 'KIOSK-TEFA'),
                ]);

                return response()->json([
                    'status' => 'success', 'nama' => substr($tefaEmployee->name, 0, 16),
                    'kelas' => substr($jabatan, 0, 16), 'waktu' => date('H:i', strtotime($currentTime)),
                    'message' => ($status === 'terlambat' ? 'Terlambat Masuk' : 'Berhasil Masuk'), 'action_code' => 'CHECK_IN'
                ], 200);
            }

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('RFID Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => 'error',
                'nama' => '!!ERROR!!',
                'message' => substr($e->getMessage(), 0, 32)
            ], 200);
        }
    }

    /**
     * Endpoint untuk Aplikasi Siswa/Gps Web App (QR + GPS)
     * POST /api/attendance/gps-scan
     */
    public function handleGpsScan(Request $request)
    {
        // Endpoint ini diasumsikan dipanggil via AJAX sesudah Siswa Login di Web
        $studentUserId = auth()->id(); 
        
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'qr_code_data' => 'nullable|string', // (Opsional) Jika tetap mau divalidasi dengan scan QR Kamera
            'device_id' => 'required|string', // Wajib: Kode Unik/Sidik Jari HP yang digunakan
        ]);

        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        // ==== KEKEAMANAN 1: One Device, One Attendance (1 HP = 1 Siswa Per Hari) ====
        $isDeviceUsedToday = \App\Models\Attendance::where('date', $today)
               ->where('device_id', $request->device_id)
               ->whereHas('student', function ($query) use ($studentUserId) {
                   // Perangkat tidak apa-apa sama ASAL akunnya milik orang yang sama 
                   // (mencegah akun Budi absen di HP yang sama yang tadi sudah dipakai Andi)
                   $query->where('user_id', '!=', $studentUserId); 
               })
               ->exists();

        if ($isDeviceUsedToday) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat HP ini sudah digunakan untuk mengabsen siswa lain hari ini. (Pelanggaran: Titip Absen)'
            ], 403);
        }

        // Cari Siswa si Penelepon API ini
        $student = \App\Models\Student::where('user_id', $studentUserId)->first();
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Anda bukan Siswa.'], 403);
        }

        // ==== KEAMANAN 2: GEOFENCING (GPS Radius Validasi) & PENGECUALIAN PKL ====
        $lat = (float) $request->input('latitude', 0);
        $lng = (float) $request->input('longitude', 0);

        if ($lat == 0.0 && $lng == 0.0) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal! Lokasi GPS tidak ditemukan atau belum aktif. Harap izinkan akses lokasi (GPS) pada HP Anda.'
            ], 422);
        }

        // Toleransi radius presensi: standar toleransi area Kompleks Perguruan Pembda (175 meter)
        $maxRadiusMeters = (int) \App\Models\Setting::getValue('attendance_max_radius', 175);
        if ($maxRadiusMeters <= 0) {
            $maxRadiusMeters = 175;
        }

        // Identitas sekolah siswa (Mencegah salah target nama sekolah antara SMK, SMA, SMP)
        $primarySchool = $student->school;
        $studentSchoolName = $primarySchool?->name ?? 'Sekolah';

        // Kumpulkan seluruh titik koordinat unit sekolah dalam Kompleks Perguruan Pembda
        $targetLocations = [];
        if ($primarySchool && (float)$primarySchool->latitude != 0.0 && (float)$primarySchool->longitude != 0.0) {
            $targetLocations[] = [
                'name' => $primarySchool->name,
                'lat' => (float)$primarySchool->latitude,
                'lng' => (float)$primarySchool->longitude,
            ];
        }

        $allSchools = \App\Models\School::where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->get();
        foreach ($allSchools as $sch) {
            $targetLocations[] = [
                'name' => $sch->name,
                'lat' => (float)$sch->latitude,
                'lng' => (float)$sch->longitude,
            ];
        }

        $globalLat = (float) \App\Models\Setting::getValue('school_latitude', 1.28127778);
        $globalLng = (float) \App\Models\Setting::getValue('school_longitude', 97.62566667);
        $targetLocations[] = [
            'name' => 'Kampus Perguruan Pembda',
            'lat' => $globalLat,
            'lng' => $globalLng,
        ];

        // Cari jarak terdekat ke salah satu titik fasilitas unit sekolah Kompleks Pembda
        $minDistance = null;
        $closestTarget = null;
        foreach ($targetLocations as $loc) {
            $dist = $this->calculateDistance($lat, $lng, $loc['lat'], $loc['lng']);
            if ($minDistance === null || $dist < $minDistance) {
                $minDistance = $dist;
                $closestTarget = $loc;
            }
        }

        $todayDate = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        // Cek apakah siswa SEDANG AKTIF PKL di Industri / DUDI (dengan grace period penarikan/administrasi DUDI)
        $activePkl = \App\Models\PklPlacement::activeOnDate($todayDate)
            ->with('dudi')
            ->where('student_id', $student->id)
            ->first();

        $isPklActive = !empty($activePkl);
        $dudiName = $activePkl ? ($activePkl->dudi->name ?? ($activePkl->company_name ?? 'Mitra DUDI')) : null;

        // Cek apakah unit sekolah siswa sedang dalam Mode PJJ / Tanggap Darurat Bencana (Kabut Asap dsb)
        $isPjjActive = \App\Services\PjjEmergencyService::isPjjActiveForStudent($student, $todayDate);

        // Jika BUKAN siswa PKL aktif dan BUKAN dalam masa PJJ, dan berada di luar radius sekolah, TOLAK SEGERA!
        // Berikan petunjuk edukatif agar siswa melangkah ke teras/lapangan/luar kelas untuk mengunci GPS satelit presisi
        if (!$isPklActive && !$isPjjActive && $minDistance > $maxRadiusMeters) {
            $formattedDist = number_format($minDistance, 0, ',', '.');
            return response()->json([
                'success' => false,
                'message' => "⛔ Presensi Ditolak! Lokasi Anda berada di luar area sekolah.\n\n📍 Jarak Terdeteksi: {$formattedDist} meter dari {$studentSchoolName} (Batas Maksimal: {$maxRadiusMeters} meter)\n📌 Koordinat Anda: {$lat}, {$lng}\n\n💡 Petunjuk: Pastikan Anda berada dalam lingkungan sekolah (lapangan upacara, selasar, atau di teras kelas) dan fitur Akurasi Lokasi HP aktif agar GPS satelit dapat mengunci posisi Anda secara presisi.\n\n📌 Solusi Alternatif: Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.",
                'distance' => round($minDistance),
                'max_radius' => $maxRadiusMeters
            ], 403);
        }


        $studentClass = $student->studentClasses()
            ->where('status', 'aktif')
            ->where('academic_year_id', function($q) {
                $q->select('id')->from('academic_years')->where('is_active', true)->limit(1);
            })
            ->first();
        if (!$studentClass) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki Rombel yang aktif.'], 400);
        }

        // Determine if late (Khusus Siswa PKL & Siswa PJJ BDR: Selalu dianggap HADIR / tidak terlambat sepanjang absen di hari itu)
        $classroom = $studentClass->classroom;
        $entryTime = $classroom->entry_time ?? '07:30';
        $tolerance = $classroom->late_tolerance ?? 15;
        $lateLimit = date('H:i:s', strtotime("$entryTime +$tolerance minutes"));
        $status = ($isPklActive || $isPjjActive || $currentTime <= $lateLimit) ? 'hadir' : 'terlambat';

        $recordedVia = $isPklActive ? 'gps_pkl' : ($isPjjActive ? 'pjj_gps' : 'qr_gps');
        $notes = $isPjjActive ? 'PJJ Belajar Dari Rumah (Tanggap Darurat Kabut Asap)' : null;

        // Catat Absen
        $attendance = \App\Models\Attendance::firstOrCreate(
            ['student_id' => $student->id, 'date' => $today],
            [
                'classroom_id' => $studentClass->classroom_id,
                'status' => $status,
                'recorded_via' => $recordedVia,
                'device_id' => $request->device_id, // KODE UNIK HP DISIMPAN
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'notes' => $notes,
            ]
        );

        if ($attendance->wasRecentlyCreated) {
            $attendance->update(['time_in' => $currentTime]);

            if ($student->user_id) {
                $points = match($status) {
                    'hadir' => 10,
                    'alpha' => -10,
                    default => 0
                };
                $classroomName = $studentClass->classroom ? $studentClass->classroom->class_name : 'Kelas';
                $desc = $isPklActive 
                    ? "Presensi PKL di {$dudiName}" 
                    : ($isPjjActive 
                        ? "Presensi PJJ (BDR) {$classroomName}"
                        : "Kehadiran di kelas " . $classroomName . " (" . ucfirst($status) . ")");
                \App\Models\ReputationLog::log($student->user_id, $points, 'attendance', $desc, $attendance);
            }

            $isMerdekaDay = (date('m-d') === '08-17');
            if ($isMerdekaDay) {
                $msg = '🇮🇩 DIRGAHAYU REPUBLIK INDONESIA! Merdeka! ✊ Selamat Hari Kemerdekaan RI! Presensi kehadiranmu hari ini berhasil dicatat. Tetap semangat belajar demi masa depan Bangsa! 🇮🇩✨';
            } elseif ($isPklActive) {
                $msg = "📍 Presensi PKL Berhasil! Kehadiran Anda di {$dudiName} telah tercatat pada jam " . date('H:i', strtotime($currentTime)) . " dengan tag GPS. Selamat bertugas! 💼";
            } elseif ($isPjjActive) {
                $msg = '📍 Presensi PJJ (Belajar Dari Rumah) Berhasil! Kehadiran Anda tercatat pada jam ' . date('H:i', strtotime($currentTime)) . " WIB. Tetap jaga kesehatan dan semangat belajar mandiri via LMS PembdaHUB! 😷✨";
            } else {
                $msg = '📍 Presensi Mandiri Sekolah berhasil dicatat pada jam ' . date('H:i', strtotime($currentTime)) . '!';
            }

            return response()->json(['success' => true, 'message' => $msg]);
        } else {
            // Jika record sudah ada sebelumnya (misal dari jurnal KBM guru pagi hari),
            // pastikan status kehadiran siswa PKL/PJJ dipulihkan ke HADIR dan metode presensi ditandai dengan tepat
            $wasTimeInSet = false;
            if ($isPklActive) {
                $patchData = ['recorded_via' => 'gps_pkl'];
                if ($attendance->status === 'terlambat') {
                    $patchData['status'] = 'hadir';
                }
                if (empty($attendance->time_in) || in_array($attendance->time_in, ['00:00:00', '00:00'])) {
                    $patchData['time_in'] = $currentTime;
                    $wasTimeInSet = true;
                }
                if ($request->latitude) $patchData['latitude'] = $request->latitude;
                if ($request->longitude) $patchData['longitude'] = $request->longitude;
                if ($request->device_id) $patchData['device_id'] = $request->device_id;
                
                $attendance->update($patchData);
            } elseif ($isPjjActive) {
                $patchData = ['recorded_via' => 'pjj_gps'];
                if ($attendance->status === 'terlambat') {
                    $patchData['status'] = 'hadir';
                }
                if (empty($attendance->time_in) || in_array($attendance->time_in, ['00:00:00', '00:00'])) {
                    $patchData['time_in'] = $currentTime;
                    $wasTimeInSet = true;
                }
                if ($request->latitude) $patchData['latitude'] = $request->latitude;
                if ($request->longitude) $patchData['longitude'] = $request->longitude;
                if ($request->device_id) $patchData['device_id'] = $request->device_id;
                if (!$attendance->notes) $patchData['notes'] = 'PJJ Belajar Dari Rumah (Tanggap Darurat Kabut Asap)';
                
                $attendance->update($patchData);
            } else {
                if (empty($attendance->time_in) || in_array($attendance->time_in, ['00:00:00', '00:00'])) {
                    $attendance->update([
                        'time_in' => $currentTime,
                        'recorded_via' => 'qr_gps',
                        'device_id' => $request->device_id,
                        'latitude' => $request->latitude,
                        'longitude' => $request->longitude,
                    ]);
                    $wasTimeInSet = true;
                }
            }

            if ($wasTimeInSet) {
                if ($isPklActive) {
                    $msg = "📍 Presensi PKL Berhasil! Kehadiran Anda di {$dudiName} telah tercatat pada jam " . date('H:i', strtotime($currentTime)) . " dengan tag GPS. Selamat bertugas! 💼";
                } elseif ($isPjjActive) {
                    $msg = '📍 Presensi PJJ (Belajar Dari Rumah) Berhasil! Kehadiran Anda tercatat pada jam ' . date('H:i', strtotime($currentTime)) . " WIB. Tetap jaga kesehatan dan belajar giat di LMS! 😷✨";
                } else {
                    $msg = '📍 Presensi Mandiri Sekolah berhasil dicatat pada jam ' . date('H:i', strtotime($currentTime)) . '!';
                }
                return response()->json(['success' => true, 'message' => $msg]);
            }
        }

        // Jika dia tap lagi untuk pulang
        $isNotCheckedOut = !$attendance->time_out || $attendance->time_out === '00:00:00' || $attendance->time_out === '00:00';
        if ($attendance->time_in && $isNotCheckedOut) {
            // Anti-spam cooldown: minimal 15 menit (900 detik) setelah check-in baru boleh check-out pada presensi HP
            $lastScan = \Carbon\Carbon::parse($today . ' ' . $attendance->time_in);
            $diffSeconds = now('Asia/Jakarta')->timestamp - $lastScan->timestamp;
            $cooldown = (int) config('services.kiosk.cooldown_seconds', 900);
            if ($cooldown < 900) {
                $cooldown = 900; // Minimal 15 menit untuk presensi mobile HP
            }
            if ($diffSeconds >= 0 && $diffSeconds < $cooldown) {
                $timeInFormatted = date('H:i', strtotime($attendance->time_in));
                return response()->json([
                    'success' => false,
                    'message' => "ℹ️ Presensi masuk Anda sudah tercatat pada jam {$timeInFormatted} WIB.\nPresensi pulang baru dapat dilakukan setelah jam pulang atau jeda minimal 15 menit."
                ], 400);
            }

            $attendance->update(['time_out' => $currentTime]);
            
            $isMerdekaDay = (date('m-d') === '08-17');
            if ($isMerdekaDay) {
                $msg = '🇮🇩 DIRGAHAYU REPUBLIK INDONESIA! Merdeka! ✊ Presensi Pulang berhasil dicatat. Selamat memperingati Hari Kemerdekaan RI!';
            } elseif ($isPklActive) {
                $msg = "📍 Presensi Pulang PKL Berhasil! Selesai bertugas di {$dudiName} pada jam " . date('H:i', strtotime($currentTime)) . ". 💼";
            } else {
                $msg = '📍 Presensi Pulang berhasil dicatat pada jam ' . date('H:i', strtotime($currentTime)) . '!';
            }

            return response()->json(['success' => true, 'message' => $msg]);
        }

        return response()->json(['success' => false, 'message' => 'Anda sudah absen masuk dan pulang hari ini.']);
    }

    /**
     * Helper Function: Hitung Jarak Koordinat (Meters) - Haversine Formula
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371000; // Radius Bumi dalam meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * asin(sqrt($a));
        $d = $earthRadius * $c;

        return $d;
    }

    /**
     * Hasilkan semua variasi format UID (Hex, Reversed Hex, Decimal, Reversed Decimal, Wiegand, Zero-Padded)
     * khusus untuk pembacaan kartu RFID fisik.
     * Tidak memutasi string non-hex/QR code guru (seperti "GR001", "GTK001", "PGW-25").
     */
    private function getUidCandidates(string $rawUid): array
    {
        $uid = strtoupper(trim($rawUid));
        $candidates = [$uid];

        $isPureHex = (bool) preg_match('/^[0-9A-F]+$/i', $uid);
        $isPureDec = (bool) preg_match('/^[0-9]+$/', $uid);

        // Jika string bukan format angka atau hex murni (misal "GR001", "PGW-25"), jangan lakukan mutasi
        if (!$isPureHex && !$isPureDec) {
            return array_values(array_unique(array_filter($candidates)));
        }

        // 1. Jika berupa angka desimal murni
        if ($isPureDec) {
            $ltrimUid = ltrim($uid, '0');
            if ($ltrimUid && $ltrimUid !== $uid) {
                $candidates[] = $ltrimUid;
            }

            if (strlen($uid) >= 5 && strlen($uid) <= 12) {
                $num = (float)$uid;
                if ($num > 0 && $num <= 4294967295) {
                    $hex = strtoupper(str_pad(dechex((int)$num), 8, '0', STR_PAD_LEFT));
                    $candidates[] = $hex;
                    
                    if (strlen($hex) === 8) {
                        // Reversed byte hex (Little Endian)
                        $revHex = $hex[6].$hex[7].$hex[4].$hex[5].$hex[2].$hex[3].$hex[0].$hex[1];
                        $candidates[] = $revHex;
                        $revDec = (string) hexdec($revHex);
                        $candidates[] = $revDec;
                        $candidates[] = str_pad($revDec, 10, '0', STR_PAD_LEFT);

                        // Wiegand 26 Truncation (3 bytes terakhir)
                        $sub3Hex = substr($hex, 2);
                        $candidates[] = $sub3Hex;
                        $candidates[] = (string) hexdec($sub3Hex);
                    }
                }
            }
        }

        // 2. Jika berupa string Hex murni (4-byte / 8-char hex dari RC522)
        if ($isPureHex && (strlen($uid) === 8 || strlen($uid) === 14 || strlen($uid) === 4 || strlen($uid) === 6)) {
            $padHex = str_pad($uid, 8, '0', STR_PAD_LEFT);
            $candidates[] = $padHex;

            $dec = (string) hexdec($padHex);
            $candidates[] = $dec;
            $candidates[] = str_pad($dec, 10, '0', STR_PAD_LEFT);

            if (strlen($padHex) === 8) {
                // Reversed Byte Hex
                $revHex = $padHex[6].$padHex[7].$padHex[4].$padHex[5].$padHex[2].$padHex[3].$padHex[0].$padHex[1];
                $candidates[] = $revHex;
                $revDec = (string) hexdec($revHex);
                $candidates[] = $revDec;
                $candidates[] = str_pad($revDec, 10, '0', STR_PAD_LEFT);

                // Wiegand 26 (3 bytes terakhir)
                $sub3Hex = substr($padHex, 2);
                $candidates[] = $sub3Hex;
                $candidates[] = (string) hexdec($sub3Hex);
            }
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Tentukan school_id dari konteks request scan.
     * Digunakan untuk disambiguasi NIS yang tabrakan lintas sekolah.
     *
     * Strategi resolusi (berurutan, berhenti di yang pertama berhasil):
     * 1. Parameter `school_id` eksplisit dari kiosk/client
     * 2. Device ID mengandung tipe sekolah (KIOSK-SMP, KIOSK-SMA, KIOSK-SMK)
     * 3. User-Agent mengandung tipe sekolah (PembdaKiosk/SMP, dll)
     * 4. Mapping IP kiosk → sekolah dari tabel settings
     *
     * @return int|null school_id jika berhasil ditentukan, null jika gagal
     */
    private function resolveSchoolContext(Request $request): ?int
    {
        // --- Strategi 1: Parameter school_id eksplisit ---
        $schoolIdParam = $request->input('school_id');
        if ($schoolIdParam && is_numeric($schoolIdParam)) {
            $school = \App\Models\School::where('id', (int)$schoolIdParam)->where('is_active', true)->first();
            if ($school) {
                return $school->id;
            }
        }

        $deviceId = $request->input('device_id', '');

        // --- Strategi 2: Device ID → School mapping dari Settings ---
        // Format: kiosk_device_school_map = "KIOSK-A1B2:1,ESP32-C3D4:2,KIOSK-E5F6:3"
        // Atau: "KIOSK-0001:SMP,KIOSK-0002:SMA,KIOSK-0003:SMK"
        if ($deviceId) {
            try {
                $deviceMap = \App\Models\Setting::getValue('kiosk_device_school_map', '');
                if ($deviceMap) {
                    foreach (explode(',', $deviceMap) as $entry) {
                        $parts = array_map('trim', explode(':', trim($entry), 2));
                        if (count($parts) === 2 && strcasecmp($parts[0], $deviceId) === 0) {
                            $val = $parts[1];
                            if (is_numeric($val)) {
                                return (int) $val;
                            }
                            // Support tipe sekolah (SMP/SMA/SMK)
                            $school = \App\Models\School::where('type', strtoupper($val))->where('is_active', true)->first();
                            if ($school) return $school->id;
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        // --- Strategi 3: Device ID mengandung tipe sekolah (pattern match) ---
        if ($deviceId && preg_match('/(SMP|SMA|SMK)/i', $deviceId, $devMatch)) {
            $schoolType = strtoupper($devMatch[1]);
            $school = \App\Models\School::where('type', $schoolType)->where('is_active', true)->first();
            if ($school) {
                return $school->id;
            }
        }

        // --- Strategi 4: User-Agent mengandung tipe sekolah ---
        $userAgent = $request->header('User-Agent', '');
        if (preg_match('/Pembda.*?(SMP|SMA|SMK)/i', $userAgent, $uaMatch)) {
            $schoolType = strtoupper($uaMatch[1]);
            $school = \App\Models\School::where('type', $schoolType)->where('is_active', true)->first();
            if ($school) {
                return $school->id;
            }
        }

        // --- Strategi 5: IP Mapping dari Settings ---
        // Format setting: kiosk_ip_school_map = "192.168.1.10:1,192.168.1.11:2,192.168.1.12:3"
        try {
            $ipMap = \App\Models\Setting::getValue('kiosk_ip_school_map', '');
            if ($ipMap) {
                $clientIp = $request->ip();
                foreach (explode(',', $ipMap) as $entry) {
                    $parts = explode(':', trim($entry));
                    if (count($parts) === 2 && trim($parts[0]) === $clientIp) {
                        return (int) trim($parts[1]);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // --- Strategi 6: Auto-detect dari scan terakhir yang berhasil di device ini ---
        // Jika device_id ini pernah berhasil absenkan siswa sebelumnya, gunakan school_id sekolah terakhir
        if ($deviceId) {
            try {
                $lastAttendance = \App\Models\Attendance::where('device_id', $deviceId)
                    ->whereNotNull('student_id')
                    ->latest('id')
                    ->first();
                if ($lastAttendance && $lastAttendance->student) {
                    return $lastAttendance->student->school_id;
                }
            } catch (\Throwable $e) {}
        }

        return null;
    }

    /**
     * Endpoint Ping / Heartbeat Live Kiosk
     * POST/GET /api/attendance/heartbeat
     */
    public function handleHeartbeat(Request $request)
    {
        try {
            $apiKey = $request->header('X-Kiosk-API-Key') ?? $request->header('x-kiosk-api-key') ?? $request->input('api_key') ?? $request->input('kiosk_key');
            if ($apiKey !== config('services.kiosk.api_key', 'RAHASIA-PEMBDAHUB-12345')) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
            }

            $deviceId = trim($request->input('device_id', ''));
            if (empty($deviceId)) {
                return response()->json(['status' => 'error', 'message' => 'device_id required'], 400);
            }

            $schoolId = null;
            if (stripos($deviceId, 'SMP') !== false) {
                $schoolId = \App\Models\School::where('type', 'SMP')->where('is_active', true)->value('id');
            } elseif (stripos($deviceId, 'SMA') !== false) {
                $schoolId = \App\Models\School::where('type', 'SMA')->where('is_active', true)->value('id');
            } elseif (stripos($deviceId, 'SMK') !== false || stripos($deviceId, 'TEFA') !== false) {
                $schoolId = \App\Models\School::where('type', 'SMK')->where('is_active', true)->value('id');
            }

            $ssid = trim($request->input('ssid', ''));
            $uptime = $request->input('uptime');
            $fwVersion = trim($request->input('fw_version', ''));
            $typeStr = $request->input('type', 'NodeMCU/ESP32');
            if ($ssid !== '') {
                $typeStr = 'SSID:' . $ssid
                    . ($uptime !== null ? '|UP:' . (int)$uptime : '')
                    . ($fwVersion !== '' ? '|FW:' . $fwVersion : '');
            }

            $device = \App\Models\Device::updateOrCreate(
                ['device_code' => $deviceId],
                [
                    'name'         => $deviceId,
                    'school_id'    => $schoolId,
                    'type'         => $typeStr,
                    'status'       => 'active',
                    'ip_address'   => $request->input('ip', $request->ip()),
                    'rssi'         => $request->input('rssi'),
                    'free_heap'    => $request->input('free_heap'),
                    'last_seen_at' => now(),
                ]
            );

            // Cek apakah ada antrean Cloud OTA Firmware untuk station ini
            $otaUpdate = false;
            $otaUrl = '';
            $otaVersion = '';
            $manifestPath = storage_path('app/ota_manifest.json');
            if (file_exists($manifestPath)) {
                $manifest = json_decode(@file_get_contents($manifestPath), true) ?: [];
                if (!empty($manifest[$deviceId]['pending']) && !empty($manifest[$deviceId]['bin_url'])) {
                    $otaUpdate = true;
                    $otaUrl = $manifest[$deviceId]['bin_url'];
                    $otaVersion = $manifest[$deviceId]['version'] ?? 'latest';

                    // Tandai sudah dikirim agar tidak terjadi loop flash berulang
                    $manifest[$deviceId]['pending'] = false;
                    $manifest[$deviceId]['status'] = 'SENT_TO_DEVICE';
                    $manifest[$deviceId]['sent_at'] = now()->format('Y-m-d H:i:s');
                    @file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT));
                } elseif (isset($manifest[$deviceId]) && ($manifest[$deviceId]['status'] ?? '') === 'SENT_TO_DEVICE') {
                    $manifest[$deviceId]['status'] = 'COMPLETED';
                    $manifest[$deviceId]['completed_at'] = now()->format('Y-m-d H:i:s');
                    $manifest[$deviceId]['reported_fw'] = $fwVersion;
                    @file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT));
                }
            }

            return response()->json([
                'status'      => 'ok',
                'device_id'   => $deviceId,
                'ssid'        => $ssid,
                'fw_version'  => $fwVersion,
                'server_time' => now()->format('Y-m-d H:i:s'),
                'is_online'   => true,
                'ota_update'  => $otaUpdate,
                'ota_url'     => $otaUrl,
                'ota_version' => $otaVersion,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}



