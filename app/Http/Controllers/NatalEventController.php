<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\NatalCheckin;
use App\Models\NatalCheckinMember;
use App\Models\School;
use App\Models\Student;
use App\Services\NatalAttendanceService;
use App\Services\NatalDoorprizeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class NatalEventController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $accessMode = NatalCheckin::getAccessMode();
        $isCommitteeOrAdmin = NatalCheckin::isAdminOrCommittee($user);
        $canAccessPortal = NatalCheckin::canAccessNatalPortal($user);
        $canSubmit = NatalCheckin::canSubmitCheckin($user);
        $isEventDay = NatalAttendanceService::isActualEventDay($eventDate);
        $isTestMode = !$isEventDay && NatalCheckin::isTestMode();

        // 3 active schools only (SMP, SMA, SMK) per PembdaHUB rules
        $schools = School::schoolsOnly()->orderBy('name')->get();

        // Detect current logged-in participant (student or employee/teacher)
        $currentParticipant = null;
        $myCheckins = collect();

        if ($user) {
            $student = Student::with(['school', 'currentClassroom', 'user', 'applicant'])->where('user_id', $user->id)->first();
            if ($student) {
                $regularClass = $student->currentClassroom
                    ->first(fn ($c) => empty($c->is_combined) && ($c->class_type ?? '') !== 'gabungan')
                    ?? $student->currentClassroom->first();
                $label = trim(implode(' • ', array_filter([
                    $regularClass?->class_name,
                    $student->school?->name,
                ])));

                $currentParticipant = [
                    'type' => 'student',
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'label' => $label ?: 'Siswa Pembda',
                    'school_id' => $student->school_id,
                    'school_name' => $student->school?->name ?? 'Perguruan Pembda',
                    'photo_url' => $student->photo_url,
                ];
                $myCheckins = NatalCheckin::findAllForStudent($student->id, $eventYear, $isEventDay);
            } else {
                $employee = Employee::with(['school', 'teacher', 'user'])->where('user_id', $user->id)->first();
                if ($employee) {
                    $roleLabel = $employee->teacher ? 'Guru' : 'Pegawai';
                    $empPhoto = $employee->photo_url;
                    if (str_ends_with($empPhoto, 'default-avatar.svg') && $employee->user) {
                        $empPhoto = $employee->user->avatar_url;
                    }
                    $currentParticipant = [
                        'type' => 'employee',
                        'id' => $employee->id,
                        'name' => $employee->full_name,
                        'label' => trim($roleLabel . ' • ' . ($employee->school?->name ?? 'Yayasan Pembda')),
                        'school_id' => $employee->school_id,
                        'school_name' => $employee->school?->name ?? 'Yayasan Perguruan Pembda',
                        'photo_url' => $empPhoto,
                    ];
                    $myCheckins = NatalCheckin::findAllForEmployee($employee->id, $eventYear, $isEventDay);
                }
            }

            // Fallback: check if user submitted a checkin (e.g. admin/guru helping students)
            if ($myCheckins->isEmpty() && Schema::hasTable('natal_checkins')) {
                $myCheckins = NatalCheckin::with(['members', 'school'])
                    ->where('event_year', $eventYear)
                    ->where('submitted_by_user_id', $user->id)
                    ->when($isEventDay, fn ($q) => $q->whereDate('checked_in_at', $eventDate))
                    ->orderByDesc('checked_in_at')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();
            }
        } elseif (Schema::hasTable('natal_checkins')) {
            // Guest via QR Scan: restore their launched cards from session
            $ownedIds = session('natal_owned_checkin_ids', []);
            if (!empty($ownedIds)) {
                $myCheckins = NatalCheckin::with(['members', 'school'])
                    ->where('event_year', $eventYear)
                    ->whereIn('id', $ownedIds)
                    ->when($isEventDay, fn ($q) => $q->whereDate('checked_in_at', $eventDate))
                    ->orderByDesc('checked_in_at')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();
            }
        }

        $myCheckin = $myCheckins->first();

        // Gallery items (12 initial items for fast mobile loading) & 30-second cached stats
        $gallery = collect();
        $galleryHasMore = false;
        $stats = [
            'total_photos' => 0,
            'total_participants' => 0,
            'total_students' => 0,
            'total_employees' => 0,
        ];

        if (Schema::hasTable('natal_checkins')) {
            $paginator = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->latest('checked_in_at')
                ->paginate(12);

            $gallery = collect($paginator->items());
            $galleryHasMore = $paginator->hasMorePages();

            $stats = Cache::remember("natal_stats_{$eventYear}", 30, function () use ($eventYear) {
                $totalPhotos = NatalCheckin::where('event_year', $eventYear)->count();
                $totalStudents = NatalCheckinMember::where('event_year', $eventYear)
                    ->where('member_type', 'student')
                    ->distinct('student_id')
                    ->count('student_id');
                $totalEmployees = NatalCheckinMember::where('event_year', $eventYear)
                    ->where('member_type', 'employee')
                    ->distinct('employee_id')
                    ->count('employee_id');

                return [
                    'total_photos' => $totalPhotos,
                    'total_students' => $totalStudents,
                    'total_employees' => $totalEmployees,
                    'total_participants' => $totalStudents + $totalEmployees,
                ];
            });
        }

        $likedIds = session('natal_liked_ids', []);
        $greetingLikedIds = session('natal_greeting_liked_ids', []);
        $initialTab = $request->query('tab', $myCheckin && !$request->filled('mode') ? 'kartu' : 'studio');
        $initialMode = $request->query('mode', 'mandiri');

        return view('natal.index', compact(
            'schools',
            'currentParticipant',
            'myCheckin',
            'myCheckins',
            'gallery',
            'galleryHasMore',
            'stats',
            'eventDate',
            'eventYear',
            'accessMode',
            'isCommitteeOrAdmin',
            'canAccessPortal',
            'canSubmit',
            'isTestMode',
            'isEventDay',
            'likedIds',
            'greetingLikedIds',
            'initialTab',
            'initialMode'
        ));
    }

    /**
     * Manual Book (Panduan Penggunaan Lengkap) untuk Siswa, Guru, & Panitia Natal.
     */
    public function panduan()
    {
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $schools = School::schoolsOnly()->orderBy('name')->get();
        $targetUrl = url('/natal');
        $isCommitteeOrAdmin = NatalCheckin::isAdminOrCommittee(Auth::user());

        return view('natal.panduan', compact('eventDate', 'eventYear', 'schools', 'targetUrl', 'isCommitteeOrAdmin'));
    }

    /**
     * AJAX member search for tagging self or group members (students or employees).
     */
    public function searchMembers(Request $request): JsonResponse
    {
        if (!NatalCheckin::canAccessNatalPortal(Auth::user())) {
            return response()->json(['items' => [], 'message' => 'Akses dibatasi khusus Panitia Natal.'], 403);
        }

        $type = $request->query('type', 'student');
        $q = trim((string) $request->query('q', ''));
        $schoolId = $request->query('school_id');

        if ($type === 'employee') {
            $query = Employee::with(['school', 'teacher', 'user'])
                ->where('is_active', true);

            if ($schoolId && is_numeric($schoolId)) {
                $query->where('school_id', (int) $schoolId);
            }
            if ($q !== '') {
                $query->where(function ($sub) use ($q) {
                    $sub->where('full_name', 'like', "%{$q}%")
                        ->orWhere('nip', 'like', "%{$q}%");
                });
            }

            $items = $query->orderBy('full_name')->limit(25)->get()->map(function (Employee $emp) {
                $roleLabel = $emp->teacher ? 'Guru' : 'Pegawai';
                $empPhoto = $emp->photo_url;
                if (str_ends_with($empPhoto, 'default-avatar.svg') && $emp->user) {
                    $empPhoto = $emp->user->avatar_url;
                }
                return [
                    'type' => 'employee',
                    'id' => $emp->id,
                    'name' => $emp->full_name,
                    'label' => trim($roleLabel . ' • ' . ($emp->school?->name ?? 'Yayasan Pembda')),
                    'school_id' => $emp->school_id,
                    'school_name' => $emp->school?->name ?? 'Yayasan Pembda',
                    'photo_url' => $empPhoto,
                ];
            });

            return response()->json(['items' => $items]);
        }

        // Default: Student search (only from 3 active schools)
        $activeSchoolIds = School::schoolsOnly()->pluck('id');
        $activeYearId = AcademicYear::where('is_active', true)->value('id');

        $query = Student::with(['school', 'currentClassroom', 'user', 'applicant'])
            ->whereIn('school_id', $activeSchoolIds)
            ->where(function ($sub) {
                $sub->where('status', 'aktif')
                    ->orWhere('status', 'active')
                    ->orWhereNull('status');
            });

        if ($schoolId && is_numeric($schoolId)) {
            $query->where('school_id', (int) $schoolId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q, $activeYearId) {
                $sub->where('full_name', 'like', "%{$q}%")
                    ->orWhere('nis', 'like', "%{$q}%")
                    ->orWhere('nisn', 'like', "%{$q}%")
                    ->orWhereHas('classrooms', function ($cq) use ($q, $activeYearId) {
                        if ($activeYearId) {
                            $cq->where('student_classes.academic_year_id', $activeYearId);
                        }
                        $cq->where('classrooms.class_name', 'like', "%{$q}%");
                    });
            });
        }

        $items = $query->orderBy('full_name')->limit(25)->get()->map(function (Student $stu) {
            $regularClass = $stu->currentClassroom
                ->first(fn ($c) => empty($c->is_combined) && ($c->class_type ?? '') !== 'gabungan')
                ?? $stu->currentClassroom->first();
            $className = $regularClass?->class_name ?? '';
            $schoolName = $stu->school?->name ?? '';
            return [
                'type' => 'student',
                'id' => $stu->id,
                'name' => $stu->full_name,
                'label' => trim(implode(' • ', array_filter([$className, $schoolName]))) ?: 'Siswa Pembda',
                'school_id' => $stu->school_id,
                'school_name' => $schoolName ?: 'Perguruan Pembda',
                'photo_url' => $stu->photo_url,
            ];
        });

        return response()->json(['items' => $items]);
    }

    /**
     * Restore active participant's existing Natal card on shared/borrowed phones without requiring login.
     */
    public function participantStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:student,employee',
            'id' => 'required|integer|min:1',
        ]);

        if (!Schema::hasTable('natal_checkins')) {
            return response()->json(['found' => false, 'checkin' => null]);
        }

        $year = NatalCheckin::getEventYear();
        $isEventDay = NatalAttendanceService::isActualEventDay();
        $checkins = $validated['type'] === 'employee'
            ? NatalCheckin::findAllForEmployee((int) $validated['id'], $year, $isEventDay)
            : NatalCheckin::findAllForStudent((int) $validated['id'], $year, $isEventDay);

        if ($checkins->isEmpty()) {
            return response()->json(['found' => false, 'checkin' => null, 'checkins' => []]);
        }

        $formatted = $checkins->map(fn (NatalCheckin $c) => $this->formatCheckinResponse($c))->values();

        return response()->json([
            'found' => true,
            'checkin' => $formatted->first(),
            'checkins' => $formatted,
        ]);
    }

    /**
     * Launch (Create) a new Natal check-in + rendered photo.
     */
    public function launch(Request $request, NatalAttendanceService $service): JsonResponse
    {
        if (!NatalCheckin::canSubmitCheckin(Auth::user())) {
            $msg = NatalCheckin::getAccessMode() === 'committee_only'
                ? 'Halaman Absensi Natal saat ini dikunci khusus untuk Admin & Panitia/Guru yang ditunjuk.'
                : 'Absensi Perayaan Natal dibuka pada tanggal ' . NatalCheckin::getEventDate() . '.';

            return response()->json([
                'success' => false,
                'message' => $msg,
            ], 403);
        }

        $validated = $request->validate([
            'rendered_photo_data' => 'required|string',
            'raw_photo_data' => 'nullable|string',
            'greeting_message' => 'required|string|min:3|max:500',
            'checkin_type' => 'nullable|in:mandiri,grup',
            'frame_style' => 'nullable|string|max:50',
            'filter_style' => 'nullable|string|max:50',
            'pose_tag' => 'nullable|string|max:80',
            'editor_config' => 'nullable|array',
            'members' => 'required|array|min:1|max:20',
            'members.*.type' => 'required|in:student,employee',
            'members.*.id' => 'required|integer|min:1',
            'identity_pin' => 'nullable|string|max:40',
        ], [
            'rendered_photo_data.required' => 'Silakan ambil atau unggah foto terlebih dahulu.',
            'greeting_message.required' => 'Silakan tulis ucapan Selamat Natal Anda.',
            'members.required' => 'Silakan pilih minimal 1 peserta (diri sendiri atau anggota grup).',
        ]);

        try {
            $actor = Auth::user();
            $incomingType = count($validated['members']) > 1 ? 'grup' : ($validated['checkin_type'] ?? 'mandiri');
            $replaceable = $this->findReplaceableCheckin($actor, $validated['members'], $incomingType);

            $isEventDay = NatalAttendanceService::isActualEventDay();

            if ($replaceable) {
                $authCheck = $this->authorizeMandiriOverwrite($actor, $replaceable, $validated['members'], $incomingType, $request->input('identity_pin'));
                if ($authCheck !== true) {
                    return response()->json($authCheck, 403);
                }

                // Aturan terpisah: 1 Foto Mandiri per peserta, Foto Grup tidak menimpa Foto Mandiri (dan sebaliknya)
                $checkin = $service->updateCheckin($replaceable, $validated, $actor);
                $checkin->update(['checked_in_at' => now()]);
                $this->cleanupExtraStudentCheckins($actor, $checkin->id, $incomingType, $validated['members'], $service);
                if ($isEventDay) {
                    $message = $incomingType === 'grup'
                        ? 'Foto Grup Natal berhasil diperbarui! Foto Mandiri masing-masing peserta tetap aman.'
                        : 'Foto Mandiri Natal kamu berhasil diperbarui! Foto Grup bersama teman tetap aman di galeri.';
                } else {
                    $message = 'Uji coba ' . ($incomingType === 'grup' ? 'Foto Grup' : 'Foto Mandiri') . ' diperbarui! (Mode Pra-Acara: Tidak dicatat ke Absensi Utama PembdaHUB).';
                }
            } else {
                $checkin = $service->launchCheckin($validated, $actor);
                $this->cleanupExtraStudentCheckins($actor, $checkin->id, $incomingType, $validated['members'], $service);
                if ($isEventDay) {
                    $message = $incomingType === 'grup'
                        ? 'Puji Tuhan! Absensi Grup Natal (' . count($validated['members']) . ' peserta) berhasil dicatat!'
                        : 'Puji Tuhan! Absensi Mandiri Natal berhasil dicatat & Foto telah di-Launch!';
                } else {
                    $message = 'Simulasi Uji Coba berhasil! Foto masuk Galeri Natal (Absensi utama PembdaHUB baru dicatat pada Hari-H ' . NatalCheckin::getEventDate() . ').';
                }
            }
            NatalDoorprizeService::clearCaches(NatalCheckin::getEventYear());

            // Save checkin ID in session so guest/quick-checkin users can also edit/view their card
            $ownedIds = session('natal_owned_checkin_ids', []);
            $ownedIds[] = $checkin->id;
            session(['natal_owned_checkin_ids' => array_values(array_unique($ownedIds))]);

            return response()->json([
                'success' => true,
                'replaced' => (bool) $replaceable,
                'message' => $message,
                'checkin' => $this->formatCheckinResponse($checkin->fresh(['members', 'school'])),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Terjadi kesalahan saat menyimpan absensi Natal.',
            ], 422);
        }
    }

    /**
     * Update an existing Natal check-in (CRUD Update).
     */
    public function update(Request $request, NatalCheckin $checkin, NatalAttendanceService $service): JsonResponse
    {
        if (!$this->canManageCheckin($checkin)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengedit foto ini.',
            ], 403);
        }

        $validated = $request->validate([
            'rendered_photo_data' => 'nullable|string',
            'raw_photo_data' => 'nullable|string',
            'greeting_message' => 'required|string|min:3|max:500',
            'frame_style' => 'nullable|string|max:50',
            'filter_style' => 'nullable|string|max:50',
            'pose_tag' => 'nullable|string|max:80',
            'editor_config' => 'nullable|array',
            'members' => 'nullable|array|min:1|max:20',
            'members.*.type' => 'required_with:members|in:student,employee',
            'members.*.id' => 'required_with:members|integer|min:1',
        ]);

        try {
            $updated = $service->updateCheckin($checkin, $validated, Auth::user());
            NatalDoorprizeService::clearCaches((int) $checkin->event_year);

            return response()->json([
                'success' => true,
                'message' => 'Perubahan foto & ucapan Natal berhasil disimpan!',
                'checkin' => $this->formatCheckinResponse($updated),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Gagal memperbarui foto Natal.',
            ], 422);
        }
    }

    /**
     * Delete an existing Natal check-in (CRUD Delete).
     */
    public function destroy(NatalCheckin $checkin, NatalAttendanceService $service): JsonResponse
    {
        if (!$this->canManageCheckin($checkin)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus foto ini.',
            ], 403);
        }

        $service->deleteCheckin($checkin);
        $ownedIds = array_values(array_diff(session('natal_owned_checkin_ids', []), [$checkin->id]));
        session(['natal_owned_checkin_ids' => $ownedIds]);
        NatalDoorprizeService::clearCaches((int) $checkin->event_year);

        return response()->json([
            'success' => true,
            'message' => 'Foto Natal berhasil dihapus. Anda dapat mengambil foto baru.',
        ]);
    }

    /**
     * Like / Appreciate a Natal photo OR greeting message separately in the live gallery.
     * target=photo -> Foto Pribadi / Foto Grup Terbaik
     * target=greeting -> Pesan / Ucapan Natal Terbaik
     */
    public function like(Request $request, NatalCheckin $checkin): JsonResponse
    {
        $target = $request->input('target', 'photo') === 'greeting' ? 'greeting' : 'photo';
        $actorKey = $this->resolveLikeActorKey($request);
        $lockKey = sprintf('natal_like_lock:%d:%d:%s:%s', (int) $checkin->event_year, (int) $checkin->id, $target, $actorKey);

        if ($target === 'greeting' && Schema::hasColumn('natal_checkins', 'greeting_likes_count')) {
            $likedIds = session('natal_greeting_liked_ids', []);
            $alreadyCounted = false;
            if (in_array($checkin->id, $likedIds, true)) {
                if ($checkin->greeting_likes_count > 0) {
                    $checkin->decrement('greeting_likes_count');
                }
                $likedIds = array_values(array_diff($likedIds, [$checkin->id]));
                Cache::forget($lockKey);
                $liked = false;
            } else {
                if (Cache::has($lockKey)) {
                    $alreadyCounted = true;
                } else {
                    $checkin->increment('greeting_likes_count');
                    Cache::put($lockKey, true, now()->addDays(14));
                }
                $likedIds[] = $checkin->id;
                $liked = true;
            }
            session(['natal_greeting_liked_ids' => array_values(array_unique($likedIds))]);
            if (!$alreadyCounted) {
                Cache::forget('natal_leaderboards_' . $checkin->event_year);
            }
            $fresh = $checkin->fresh();

            return response()->json([
                'success' => true,
                'target' => 'greeting',
                'liked' => $liked,
                'already_counted' => $alreadyCounted,
                'likes_count' => max(0, (int) $fresh->likes_count),
                'greeting_likes_count' => max(0, (int) $fresh->greeting_likes_count),
            ]);
        }

        $likedIds = session('natal_liked_ids', []);
        $alreadyCounted = false;

        if (in_array($checkin->id, $likedIds, true)) {
            if ($checkin->likes_count > 0) {
                $checkin->decrement('likes_count');
            }
            $likedIds = array_values(array_diff($likedIds, [$checkin->id]));
            Cache::forget($lockKey);
            $liked = false;
        } else {
            if (Cache::has($lockKey)) {
                $alreadyCounted = true;
            } else {
                $checkin->increment('likes_count');
                Cache::put($lockKey, true, now()->addDays(14));
            }
            $likedIds[] = $checkin->id;
            $liked = true;
        }

        session(['natal_liked_ids' => array_values(array_unique($likedIds))]);
        if (!$alreadyCounted) {
            Cache::forget('natal_leaderboards_' . $checkin->event_year);
        }
        $fresh = $checkin->fresh();

        return response()->json([
            'success' => true,
            'target' => 'photo',
            'liked' => $liked,
            'already_counted' => $alreadyCounted,
            'likes_count' => max(0, (int) $fresh->likes_count),
            'greeting_likes_count' => max(0, (int) ($fresh->greeting_likes_count ?? 0)),
        ]);
    }

    /**
     * Paginated & searchable JSON feed for Live Gallery (scalable for 1500+ students).
     */
    public function galleryJson(Request $request): JsonResponse
    {
        $eventYear = NatalCheckin::getEventYear();
        $query = NatalCheckin::with(['members', 'school'])
            ->where('event_year', $eventYear);

        if ($request->filled('school_id') && is_numeric($request->school_id)) {
            $query->where('school_id', (int) $request->school_id);
        }
        if ($request->filled('checkin_type') && in_array($request->checkin_type, ['mandiri', 'grup'], true)) {
            $query->where('checkin_type', $request->checkin_type);
        }
        if ($request->filled('participant_type') && in_array($request->participant_type, ['siswa', 'guru'], true)) {
            $query->where('participant_type', $request->participant_type);
        }
        if ($request->filled('gender') && in_array($request->gender, ['L', 'P'], true) && Schema::hasColumn('natal_checkins', 'participant_gender')) {
            $query->where('participant_gender', $request->gender);
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('greeting_message', 'like', "%{$q}%")
                    ->orWhere('pose_tag', 'like', "%{$q}%")
                    ->orWhereHas('members', function ($mq) use ($q) {
                        $mq->where('member_name', 'like', "%{$q}%")
                           ->orWhere('member_label', 'like', "%{$q}%");
                    });
            });
        }

        $sort = $request->query('sort', 'latest');
        if ($sort === 'popular') {
            $query->orderByDesc('likes_count')->latest('checked_in_at');
        } elseif ($sort === 'popular_greeting' && Schema::hasColumn('natal_checkins', 'greeting_likes_count')) {
            $query->orderByDesc('greeting_likes_count')->latest('checked_in_at');
        } else {
            $query->latest('checked_in_at');
        }

        $perPage = min(24, max(6, (int) $request->query('per_page', 12)));
        $paginator = $query->paginate($perPage);
        $items = collect($paginator->items())->map(fn (NatalCheckin $c) => $this->formatCheckinResponse($c))->values();

        return response()->json([
            'items' => $items,
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    /**
     * Cari foto lama bertipe SAMA yang aman ditimpa agar tidak terjadi foto dobel di galeri:
     * - Foto `mandiri`: maksimal 1 foto mandiri per peserta (tidak pernah menimpa atau menghapus foto `grup`).
     * - Foto `grup`: hanya menimpa foto `grup` sebelumnya milik pengirim/sesi yang sama apabila tidak menghapus
     *   satu-satunya bukti kehadiran Natal anggota grup lainnya.
     */
    protected function findReplaceableCheckin($actor, array $members, string $incomingType = 'mandiri'): ?NatalCheckin
    {
        $year = NatalCheckin::getEventYear();

        // 1. Mode MANDIRI (1 peserta): hanya boleh menimpa foto MANDIRI milik peserta tersebut.
        if ($incomingType === 'mandiri' && count($members) === 1 && !empty($members[0]['type']) && !empty($members[0]['id'])) {
            $mType = $members[0]['type'] === 'employee' ? 'employee' : 'student';
            $mCol = $mType === 'employee' ? 'employee_id' : 'student_id';
            $mId = (int) $members[0]['id'];

            return NatalCheckin::where('event_year', $year)
                ->where('checkin_type', 'mandiri')
                ->whereHas('members', fn ($m) => $m->where('member_type', $mType)->where($mCol, $mId))
                ->latest('id')
                ->first();
        }

        // 2. Mode GRUP (2+ peserta):
        $candidate = null;
        if ($actor) {
            $studentId = Student::where('user_id', $actor->id)->value('id');
            if ($studentId) {
                $includesSelf = collect($members)->contains(
                    fn ($m) => ($m['type'] ?? '') === 'student' && (int) ($m['id'] ?? 0) === (int) $studentId
                );
                if ($includesSelf) {
                    $candidate = NatalCheckin::with('members')
                        ->where('event_year', $year)
                        ->where('checkin_type', 'grup')
                        ->where('submitted_by_user_id', $actor->id)
                        ->whereHas('members', fn ($m) => $m->where('member_type', 'student')->where('student_id', $studentId))
                        ->latest('id')
                        ->first();
                } elseif (!empty($members[0]['type']) && !empty($members[0]['id'])) {
                    // Akun A sedang meminjamkan HP ke B untuk foto grup [B, C]: cek sesi foto grup milik B agar foto grup A aman
                    $owned = session('natal_owned_checkin_ids', []);
                    $mType = $members[0]['type'] === 'employee' ? 'employee' : 'student';
                    $mCol = $mType === 'employee' ? 'employee_id' : 'student_id';
                    if (!empty($owned)) {
                        $candidate = NatalCheckin::with('members')
                            ->whereIn('id', $owned)
                            ->where('event_year', $year)
                            ->where('checkin_type', 'grup')
                            ->whereHas('members', fn ($m) => $m->where('member_type', $mType)->where($mCol, (int) $members[0]['id']))
                            ->latest('id')
                            ->first();
                    }
                }
            } else {
                $employeeId = Employee::where('user_id', $actor->id)->value('id');
                if ($employeeId) {
                    $includesSelf = collect($members)->contains(
                        fn ($m) => ($m['type'] ?? '') === 'employee' && (int) ($m['id'] ?? 0) === (int) $employeeId
                    );
                    if ($includesSelf) {
                        $candidate = NatalCheckin::with('members')
                            ->where('event_year', $year)
                            ->where('checkin_type', 'grup')
                            ->where('submitted_by_user_id', $actor->id)
                            ->whereHas('members', fn ($m) => $m->where('member_type', 'employee')->where('employee_id', $employeeId))
                            ->latest('id')
                            ->first();
                    }
                }
            }
        } else {
            // Guest QR Scan (unauthenticated): cek foto grup milik sesi ini yang memuat anggota utama yang sama
            $owned = session('natal_owned_checkin_ids', []);
            if (!empty($owned) && !empty($members[0]['type']) && !empty($members[0]['id'])) {
                $mType = $members[0]['type'] === 'employee' ? 'employee' : 'student';
                $mCol = $mType === 'employee' ? 'employee_id' : 'student_id';

                $candidate = NatalCheckin::with('members')
                    ->whereIn('id', $owned)
                    ->where('event_year', $year)
                    ->where('checkin_type', 'grup')
                    ->whereHas('members', fn ($m) => $m->where('member_type', $mType)->where($mCol, (int) $members[0]['id']))
                    ->latest('id')
                    ->first();
            }
        }

        if (!$candidate) {
            return null;
        }

        // Pastikan menimpa foto grup lama TIDAK membuat anggota grup lama kehilangan satu-satunya catatan Natal mereka
        if ($this->wouldOrphanGroupMembers($candidate, $members, $year)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Cek apakah ada anggota pada foto grup lama yang tidak ikut di foto baru
     * dan belum memiliki check-in Natal lain di tahun ini.
     */
    protected function wouldOrphanGroupMembers(NatalCheckin $oldGroup, array $newMembers, int $year): bool
    {
        $newKeys = collect($newMembers)->map(function ($m) {
            $type = ($m['type'] ?? '') === 'employee' ? 'employee' : 'student';
            return $type . ':' . (int) ($m['id'] ?? 0);
        })->all();

        foreach ($oldGroup->members as $oldMember) {
            $id = $oldMember->member_type === 'employee' ? (int) $oldMember->employee_id : (int) $oldMember->student_id;
            $key = $oldMember->member_type . ':' . $id;

            if ($id <= 0 || in_array($key, $newKeys, true)) {
                continue;
            }

            $col = $oldMember->member_type === 'employee' ? 'employee_id' : 'student_id';
            $hasOtherCheckin = NatalCheckinMember::where('event_year', $year)
                ->where('member_type', $oldMember->member_type)
                ->where($col, $id)
                ->where('natal_checkin_id', '!=', $oldGroup->id)
                ->exists();

            if (!$hasOtherCheckin) {
                return true;
            }
        }

        return false;
    }

    /**
     * Bersihkan foto MANDIRI dobel milik siswa yang bersangkutan (tidak pernah menghapus foto GRUP).
     */
    protected function cleanupExtraStudentCheckins(
        $actor,
        int $keepId,
        string $incomingType,
        array $members,
        NatalAttendanceService $service
    ): void {
        if ($incomingType !== 'mandiri' || count($members) !== 1) {
            return;
        }

        $targetType = $members[0]['type'] ?? null;
        $targetId = (int) ($members[0]['id'] ?? 0);
        if ($targetType !== 'student' || $targetId <= 0) {
            return;
        }

        if ($actor && !Student::where('user_id', $actor->id)->where('id', $targetId)->exists()) {
            return;
        }

        NatalCheckin::where('event_year', NatalCheckin::getEventYear())
            ->where('checkin_type', 'mandiri')
            ->where('id', '!=', $keepId)
            ->whereHas('members', fn ($m) => $m->where('member_type', 'student')->where('student_id', $targetId))
            ->get()
            ->each(fn ($old) => $service->deleteCheckin($old));
    }

    protected function canManageCheckin(NatalCheckin $checkin): bool
    {
        $user = Auth::user();
        if ($user) {
            if (NatalCheckin::isAdminOrCommittee($user)) {
                return true;
            }
            if ($checkin->submitted_by_user_id && $checkin->submitted_by_user_id === $user->id) {
                return true;
            }
            $studentId = Student::where('user_id', $user->id)->value('id');
            if ($studentId && $checkin->members()->where('member_type', 'student')->where('student_id', $studentId)->exists()) {
                return true;
            }
            $employeeId = Employee::where('user_id', $user->id)->value('id');
            if ($employeeId && $checkin->members()->where('member_type', 'employee')->where('employee_id', $employeeId)->exists()) {
                return true;
            }
        }

        $ownedIds = session('natal_owned_checkin_ids', []);
        return in_array($checkin->id, $ownedIds, true);
    }

    /**
     * Cegah perangkat lain / mode tanpa login menimpa Foto Mandiri yang sudah ada tanpa verifikasi pemiliknya.
     *
     * @return true|array
     */
    protected function authorizeMandiriOverwrite(
        $actor,
        NatalCheckin $replaceable,
        array $members,
        string $incomingType,
        ?string $identityPin = null
    ) {
        if ($incomingType !== 'mandiri' || count($members) !== 1) {
            return true;
        }

        if ($actor) {
            if (NatalCheckin::isAdminOrCommittee($actor)) {
                return true;
            }
            if ($replaceable->submitted_by_user_id && (int) $replaceable->submitted_by_user_id === (int) $actor->id) {
                return true;
            }
            $mType = ($members[0]['type'] ?? '') === 'employee' ? 'employee' : 'student';
            $mId = (int) ($members[0]['id'] ?? 0);
            if ($mType === 'student' && (int) Student::where('user_id', $actor->id)->value('id') === $mId) {
                return true;
            }
            if ($mType === 'employee' && (int) Employee::where('user_id', $actor->id)->value('id') === $mId) {
                return true;
            }
        }

        $ownedIds = session('natal_owned_checkin_ids', []);
        if (in_array((int) $replaceable->id, array_map('intval', $ownedIds), true)) {
            return true;
        }

        $mType = ($members[0]['type'] ?? '') === 'employee' ? 'employee' : 'student';
        $mId = (int) ($members[0]['id'] ?? 0);
        $validSecrets = $this->collectParticipantVerificationSecrets($mType, $mId);

        if (empty($validSecrets)) {
            return [
                'success' => false,
                'requires_verification' => false,
                'message' => 'Peserta ini sudah memiliki Foto Mandiri. Untuk menggantinya dari perangkat lain, silakan login akun PembdaHUB atau hubungi Panitia.',
            ];
        }

        $pin = trim((string) $identityPin);
        if ($pin === '') {
            return [
                'success' => false,
                'requires_verification' => true,
                'message' => 'Peserta ini sudah memiliki Foto Mandiri dari perangkat lain. Masukkan Tanggal Lahir (DDMMYYYY) atau 4 digit terakhir NIS/NISN/NIP untuk mengganti foto.',
            ];
        }

        $normalizedPin = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($pin));
        if (!in_array($normalizedPin, $validSecrets, true)) {
            return [
                'success' => false,
                'requires_verification' => true,
                'verification_failed' => true,
                'message' => 'Kode verifikasi tidak cocok. Gunakan Tanggal Lahir (misal 17082009) atau 4 digit terakhir NIS/NISN/NIP peserta.',
            ];
        }

        return true;
    }

    /**
     * Kumpulkan kandidat kode verifikasi ringan (tanggal lahir atau 4+ digit terakhir NIS/NISN/NIP) milik peserta.
     *
     * @return array<int, string>
     */
    protected function collectParticipantVerificationSecrets(string $memberType, int $memberId): array
    {
        $secrets = [];

        if ($memberType === 'employee') {
            $emp = Employee::find($memberId);
            if ($emp) {
                if ($emp->birth_date) {
                    $secrets[] = $emp->birth_date->format('dmY');
                    $secrets[] = $emp->birth_date->format('Ymd');
                    $secrets[] = $emp->birth_date->format('dmy');
                }
                foreach ([$emp->nip, $emp->employee_code] as $code) {
                    $clean = preg_replace('/[^a-zA-Z0-9]/', '', strtolower((string) $code));
                    if (strlen($clean) >= 4) {
                        $secrets[] = $clean;
                        $secrets[] = substr($clean, -4);
                    }
                }
            }
        } else {
            $stu = Student::find($memberId);
            if ($stu) {
                if ($stu->birth_date) {
                    $secrets[] = $stu->birth_date->format('dmY');
                    $secrets[] = $stu->birth_date->format('Ymd');
                    $secrets[] = $stu->birth_date->format('dmy');
                }
                foreach ([$stu->nisn, $stu->formatted_nis, $stu->nis] as $code) {
                    $clean = preg_replace('/[^a-zA-Z0-9]/', '', strtolower((string) $code));
                    if (strlen($clean) >= 4) {
                        $secrets[] = $clean;
                        $secrets[] = substr($clean, -4);
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($secrets)));
    }

    protected function resolveLikeActorKey(Request $request): string
    {
        if (Auth::check()) {
            return 'u_' . Auth::id();
        }
        $ip = (string) $request->ip();
        $ua = substr((string) $request->userAgent(), 0, 120);
        return 'g_' . sha1($ip . '|' . $ua);
    }

    protected function formatCheckinResponse(NatalCheckin $checkin): array
    {
        $likedIds = session('natal_liked_ids', []);
        $greetingLikedIds = session('natal_greeting_liked_ids', []);

        return [
            'id' => $checkin->id,
            'checkin_type' => $checkin->checkin_type,
            'participant_type' => $checkin->participant_type,
            'participant_gender' => $checkin->participant_gender ?? null,
            'rendered_photo_url' => $checkin->rendered_photo_url,
            'raw_photo_url' => $checkin->raw_photo_url,
            'frame_style' => $checkin->frame_style,
            'filter_style' => $checkin->filter_style,
            'pose_tag' => $checkin->pose_tag,
            'editor_config' => $checkin->editor_config ?? [],
            'greeting_message' => $checkin->greeting_message,
            'likes_count' => (int) $checkin->likes_count,
            'greeting_likes_count' => (int) ($checkin->greeting_likes_count ?? 0),
            'can_manage' => $this->canManageCheckin($checkin),
            'liked' => in_array($checkin->id, $likedIds, true),
            'greeting_liked' => in_array($checkin->id, $greetingLikedIds, true),
            'is_nominated' => $checkin->is_nominated,
            'winner_category' => $checkin->winner_category,
            'winner_category_label' => $checkin->winner_category_label,
            'display_names' => $checkin->display_names,
            'school_name' => $checkin->school?->name ?? 'Yayasan Perguruan Pembda',
            'checked_in_at' => $checkin->checked_in_at?->format('H:i') . ' WIB',
            'members' => $checkin->members->map(fn ($m) => [
                'type' => $m->member_type,
                'id' => $m->member_type === 'student' ? $m->student_id : $m->employee_id,
                'name' => $m->member_name,
                'label' => $m->member_label,
                'school_id' => $m->school_id,
            ])->values(),
        ];
    }
}
