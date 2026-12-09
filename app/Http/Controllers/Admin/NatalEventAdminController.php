<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\NatalCheckin;
use App\Models\NatalCheckinMember;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Services\NatalAttendanceService;
use App\Services\NatalDoorprizeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class NatalEventAdminController extends Controller
{
    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        $isCoreAdmin = NatalCheckin::isCoreAdmin($user);
        $isAuthorizedCommittee = NatalCheckin::isCommitteeUser($user) && NatalCheckin::isCommitteeCanManageAdmin();

        if (!$user || (!$isCoreAdmin && !$isAuthorizedCommittee)) {
            abort(403, 'Hanya Admin atau Panitia/Guru Natal yang ditunjuk yang dapat mengakses halaman ini.');
        }
    }

    protected function authorizeCoreAdmin(): void
    {
        $user = auth()->user();
        if (!NatalCheckin::isCoreAdmin($user)) {
            abort(403, 'Hanya Admin / Kepala Sekolah / Yayasan yang dapat mengubah daftar Panitia & Aksesibilitas.');
        }
    }

    public function index(Request $request, NatalDoorprizeService $doorprizeService)
    {
        $this->authorizeAdmin();
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $isEnabled = NatalCheckin::isEnabled();
        $isTestMode = NatalCheckin::isTestMode();
        $accessMode = NatalCheckin::getAccessMode();
        $committeeUserIds = NatalCheckin::getCommitteeUserIds();
        $committeeCount = count($committeeUserIds);
        $isCoreAdmin = NatalCheckin::isCoreAdmin(auth()->user());
        $stageWinnersPublished = NatalCheckin::isStageWinnersPublished();
        $lockedWinnerCount = Schema::hasTable('natal_checkins')
            ? NatalCheckin::where('event_year', $eventYear)->whereNotNull('winner_category')->count()
            : 0;

        $schools = School::schoolsOnly()->orderBy('name')->get();
        $checkins = collect();
        $schoolBreakdown = [];
        $leaderboards = ['like' => [], 'system' => []];
        $stats = [
            'total_photos' => 0,
            'total_students' => 0,
            'total_employees' => 0,
            'total_nominated' => 0,
            'total_winners' => 0,
        ];

        $viewMode = 'grid';

        if (Schema::hasTable('natal_checkins')) {
            $cachedSummary = Cache::remember("natal_admin_stats_{$eventYear}", 30, function () use ($eventYear, $schools) {
                $totalPhotos = NatalCheckin::where('event_year', $eventYear)->count();
                $totalStudents = NatalCheckinMember::where('event_year', $eventYear)
                    ->where('member_type', 'student')
                    ->distinct('student_id')
                    ->count('student_id');
                $totalEmployees = NatalCheckinMember::where('event_year', $eventYear)
                    ->where('member_type', 'employee')
                    ->distinct('employee_id')
                    ->count('employee_id');
                $totalNominated = NatalCheckin::where('event_year', $eventYear)->where('is_nominated', true)->count();
                $totalWinners = NatalCheckin::where('event_year', $eventYear)->whereNotNull('winner_category')->count();

                $perSchoolCounts = NatalCheckinMember::where('event_year', $eventYear)
                    ->where('member_type', 'student')
                    ->selectRaw('school_id, COUNT(DISTINCT student_id) as cnt')
                    ->groupBy('school_id')
                    ->pluck('cnt', 'school_id');

                $breakdown = [];
                foreach ($schools as $sch) {
                    $breakdown[] = [
                        'name' => $sch->name,
                        'students' => (int) ($perSchoolCounts[$sch->id] ?? 0),
                    ];
                }

                return [
                    'stats' => [
                        'total_photos' => $totalPhotos,
                        'total_students' => $totalStudents,
                        'total_employees' => $totalEmployees,
                        'total_nominated' => $totalNominated,
                        'total_winners' => $totalWinners,
                    ],
                    'schoolBreakdown' => $breakdown,
                ];
            });

            $stats = $cachedSummary['stats'];
            $schoolBreakdown = $cachedSummary['schoolBreakdown'];

            // Smart auto-switch: at 100+ photos default to zero-image fast table mode (30/page) unless grid requested
            $requestedView = $request->query('view');
            $viewMode = in_array($requestedView, ['grid', 'table'], true)
                ? $requestedView
                : ($stats['total_photos'] >= 100 ? 'table' : 'grid');

            $leaderboards = $doorprizeService->getLeaderboards($eventYear);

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
            if ($request->query('filter') === 'nominated') {
                $query->where('is_nominated', true);
            } elseif ($request->query('filter') === 'winners') {
                $query->whereNotNull('winner_category');
            }
            if ($request->filled('q')) {
                $q = trim((string) $request->q);
                $query->where(function ($sub) use ($q) {
                    $sub->where('greeting_message', 'like', "%{$q}%")
                        ->orWhereHas('members', fn ($mq) => $mq->where('member_name', 'like', "%{$q}%"));
                });
            }

            $sort = $request->query('sort', 'latest');
            if ($sort === 'popular') {
                $query->orderByDesc('likes_count')->latest('checked_in_at');
            } elseif ($sort === 'popular_greeting' && Schema::hasColumn('natal_checkins', 'greeting_likes_count')) {
                $query->orderByDesc('greeting_likes_count')->latest('checked_in_at');
            } elseif ($sort === 'system_score' && Schema::hasColumn('natal_checkins', 'system_greeting_score')) {
                $query->orderByRaw('(system_photo_score + system_greeting_score) DESC')->latest('checked_in_at');
            } else {
                $query->latest('checked_in_at');
            }

            $perPage = $viewMode === 'table' ? 30 : 12;
            $checkins = $query->paginate($perPage)->withQueryString();
        }

        return view('admin.natal.index', compact(
            'eventDate',
            'eventYear',
            'isEnabled',
            'isTestMode',
            'accessMode',
            'committeeCount',
            'isCoreAdmin',
            'stageWinnersPublished',
            'lockedWinnerCount',
            'viewMode',
            'schools',
            'schoolBreakdown',
            'leaderboards',
            'checkins',
            'stats'
        ));
    }

    /**
     * Dedicated page for Natal Event Smart Switch, Accessibility Mode & Committee Appointment.
     */
    public function accessibility()
    {
        $this->authorizeAdmin();
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $isEnabled = NatalCheckin::isEnabled();
        $isTestMode = NatalCheckin::isTestMode();
        $accessMode = NatalCheckin::getAccessMode();
        $committeeUserIds = NatalCheckin::getCommitteeUserIds();
        $committeeAdminAccess = NatalCheckin::isCommitteeCanManageAdmin();
        $isCoreAdmin = NatalCheckin::isCoreAdmin(auth()->user());

        $staffCandidates = Employee::with(['school', 'teacher', 'user'])
            ->where('is_active', true)
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($uq) => $uq->where('is_active', true))
            ->orderBy('full_name')
            ->get()
            ->map(function (Employee $emp) {
                $roleLabel = $emp->teacher ? 'Guru' : 'Pegawai/Staf';
                return [
                    'user_id' => (int) $emp->user_id,
                    'name' => $emp->full_name,
                    'role_label' => $roleLabel,
                    'school_id' => $emp->school_id,
                    'school_name' => $emp->school?->name ?? 'Yayasan Perguruan Pembda',
                    'nip' => $emp->nip ?: $emp->employee_code,
                ];
            })
            ->unique('user_id')
            ->values();

        return response()
            ->view('admin.natal.accessibility', compact(
                'eventDate',
                'eventYear',
                'isEnabled',
                'isTestMode',
                'accessMode',
                'committeeUserIds',
                'committeeAdminAccess',
                'isCoreAdmin',
                'staffCandidates'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function updateSettings(Request $request)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'natal_event_date' => 'required|date',
            'natal_event_enabled' => 'nullable',
            'natal_event_test_mode' => 'nullable',
        ]);

        Setting::setValue('natal_event_date', $validated['natal_event_date'], 'string', 'natal_event');
        Setting::setValue('natal_event_enabled', $request->boolean('natal_event_enabled') ? '1' : '0', 'boolean', 'natal_event');
        Setting::setValue('natal_event_test_mode', $request->boolean('natal_event_test_mode') ? '1' : '0', 'boolean', 'natal_event');

        return back()->with('success', 'Pengaturan Acara Perayaan Natal berhasil diperbarui!');
    }

    /**
     * Save Accessibility, Schedule Smart Switch & Appointed Committee (Panitia/Guru) settings.
     */
    public function updateAccessibility(Request $request)
    {
        $this->authorizeCoreAdmin();
        $validated = $request->validate([
            'natal_event_date' => 'nullable|date',
            'natal_event_enabled' => 'nullable',
            'natal_event_test_mode' => 'nullable',
            'natal_access_mode' => 'required|in:auto,committee_only,public_now',
            'natal_committee_user_ids' => 'nullable|array',
            'natal_committee_user_ids.*' => 'integer|exists:users,id',
            'natal_committee_admin_access' => 'nullable',
        ]);

        if (!empty($validated['natal_event_date'])) {
            Setting::setValue('natal_event_date', $validated['natal_event_date'], 'string', 'natal_event');
            Setting::setValue('natal_event_enabled', $request->boolean('natal_event_enabled') ? '1' : '0', 'boolean', 'natal_event');
            Setting::setValue('natal_event_test_mode', $request->boolean('natal_event_test_mode') ? '1' : '0', 'boolean', 'natal_event');
        }

        $committeeIds = array_values(array_unique(array_map('intval', $validated['natal_committee_user_ids'] ?? [])));
        Setting::setValue('natal_access_mode', $validated['natal_access_mode'], 'string', 'natal_event');
        Setting::setValue('natal_committee_user_ids', $committeeIds, 'json', 'natal_event');
        Setting::setValue('natal_committee_admin_access', $request->boolean('natal_committee_admin_access') ? '1' : '0', 'boolean', 'natal_event');

        $savedMode = NatalCheckin::getAccessMode();
        $modeLabels = [
            'auto' => 'Otomatis (Hari Acara / Test Mode)',
            'committee_only' => 'Khusus Admin & Panitia Ditunjuk',
            'public_now' => 'Terbuka Penuh Sekarang',
        ];

        return redirect()
            ->route('admin.natal.accessibility.page')
            ->with(
                'success',
                'Pengaturan Aksesibilitas & Jadwal disimpan! Mode aktif: ' . ($modeLabels[$savedMode] ?? $savedMode)
                . ' • Total Panitia/Guru ditunjuk: ' . count($committeeIds) . ' orang.'
            );
    }

    public function toggleNomination(NatalCheckin $checkin): JsonResponse
    {
        $this->authorizeAdmin();
        $checkin->update(['is_nominated' => !$checkin->is_nominated]);
        NatalDoorprizeService::clearCaches((int) $checkin->event_year);

        return response()->json([
            'success' => true,
            'is_nominated' => $checkin->is_nominated,
        ]);
    }

    public function autoSelectWinners(NatalDoorprizeService $doorprizeService)
    {
        $this->authorizeAdmin();
        $eventYear = NatalCheckin::getEventYear();
        $locked = $doorprizeService->computeAndLockWinners($eventYear);
        // Tetap simpan sebagai Draft sampai Panitia meninjau & menekan tombol "Tayangkan ke Layar Proyektor"
        Setting::setValue('natal_stage_winners_published', '0', 'boolean', 'natal_event');
        NatalDoorprizeService::clearCaches($eventYear);

        $likeCount = collect($locked)->where('source', 'like')->count();
        $sysCount = collect($locked)->where('source', 'system')->count();

        return back()->with(
            'success',
            'Berhasil mengunci ' . count($locked) . ' Pemenang (Draft Aman — Belum Tayang ke Layar Proyektor). '
            . "Rincian: {$likeCount} kategori dari Like Terbanyak" . ($sysCount > 0 ? ", {$sysCount} kategori via evaluasi sistem otomatis." : '.')
            . ' Silakan periksa daftar pemenang di bawah, lalu klik "Tayangkan ke Layar Proyektor" bila sudah final.'
        );
    }

    public function toggleStagePublish(Request $request)
    {
        $this->authorizeAdmin();
        $eventYear = NatalCheckin::getEventYear();
        $publish = $request->boolean('publish');

        if ($publish) {
            $count = NatalCheckin::where('event_year', $eventYear)->whereNotNull('winner_category')->count();
            if ($count === 0) {
                return back()->with('error', 'Belum ada pemenang yang dikunci. Klik "Hitung & Kunci 6 Pemenang" terlebih dahulu sebelum menayangkan ke layar.');
            }
        }

        Setting::setValue('natal_stage_winners_published', $publish ? '1' : '0', 'boolean', 'natal_event');
        NatalDoorprizeService::clearCaches($eventYear);

        return back()->with(
            'success',
            $publish
                ? '📺 Daftar pemenang resmi SEKARANG DITAYANGKAN di Layar Proyektor Panggung (/natal/panggung)!'
                : '🙈 Pemenang ditarik kembali ke Mode Draft (disembunyikan dari Layar Proyektor Panggung).'
        );
    }

    public function resetWinners()
    {
        $this->authorizeAdmin();
        $eventYear = NatalCheckin::getEventYear();

        NatalCheckin::where('event_year', $eventYear)->update([
            'winner_category' => null,
            'award_badge' => null,
        ]);
        Setting::setValue('natal_stage_winners_published', '0', 'boolean', 'natal_event');
        NatalDoorprizeService::clearCaches($eventYear);

        return back()->with('success', '🗑️ Semua kunci pemenang berhasil dikosongkan dan status Layar Proyektor kembali ke Draft.');
    }

    public function setWinner(Request $request, NatalCheckin $checkin): JsonResponse
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'winner_category' => 'nullable|string|max:80',
        ]);

        $category = $validated['winner_category'] ?: null;
        if ($category) {
            $baseKey = preg_replace('/_(like|system)$/', '', $category);
            NatalCheckin::where('event_year', $checkin->event_year)
                ->where('id', '!=', $checkin->id)
                ->whereIn('winner_category', [$baseKey, $baseKey . '_like', $baseKey . '_system'])
                ->update([
                    'winner_category' => null,
                    'award_badge' => null,
                ]);
        }

        $badge = $category ? ('🏅 ' . (NatalCheckin::WINNER_CATEGORIES[$category] ?? $category)) : null;
        $checkin->update([
            'winner_category' => $category,
            'award_badge' => $badge,
            'is_nominated' => $category ? true : $checkin->is_nominated,
        ]);
        NatalDoorprizeService::clearCaches((int) $checkin->event_year);

        return response()->json([
            'success' => true,
            'winner_category' => $checkin->winner_category,
            'winner_category_label' => $checkin->winner_category_label,
        ]);
    }

    public function destroy(NatalCheckin $checkin, NatalAttendanceService $service)
    {
        $this->authorizeAdmin();
        $year = (int) $checkin->event_year;
        $service->deleteCheckin($checkin);
        NatalDoorprizeService::clearCaches($year);
        return back()->with('success', 'Foto Natal berhasil dihapus dari galeri.');
    }

    /**
     * Printable A4 Christmas QR Poster with 3-Step Illustrated Instructions.
     */
    public function qrPoster()
    {
        $this->authorizeAdmin();
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $targetUrl = url('/natal');

        return view('admin.natal.poster-qr', compact('eventDate', 'eventYear', 'targetUrl'));
    }

    /**
     * Fullscreen Stage Projector View (Live Wall & Doorprize Winners Announcement).
     */
    public function stage(Request $request)
    {
        $eventYear = NatalCheckin::getEventYear();
        $checkins = collect();
        $winners = collect();
        $winnersByCategory = [];
        $totalParticipants = 0;
        $stageWinnersPublished = NatalCheckin::isStageWinnersPublished();

        if (Schema::hasTable('natal_checkins')) {
            $checkins = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->latest('checked_in_at')
                ->limit(60)
                ->get();

            if ($stageWinnersPublished) {
                $rawWinners = NatalCheckin::with(['members', 'school'])
                    ->where('event_year', $eventYear)
                    ->whereNotNull('winner_category')
                    ->latest('updated_at')
                    ->get();

                $orderedKeys = array_keys(NatalCheckin::PRIMARY_WINNER_CATEGORIES);
                foreach ($rawWinners as $w) {
                    $baseKey = preg_replace('/_(like|system)$/', '', (string) $w->winner_category);
                    if (!isset($winnersByCategory[$baseKey])) {
                        $winnersByCategory[$baseKey] = $w;
                    }
                }
                foreach ($orderedKeys as $k) {
                    if (isset($winnersByCategory[$k])) {
                        $winners->push($winnersByCategory[$k]);
                    }
                }
            }

            $students = NatalCheckinMember::where('event_year', $eventYear)->where('member_type', 'student')->distinct('student_id')->count('student_id');
            $employees = NatalCheckinMember::where('event_year', $eventYear)->where('member_type', 'employee')->distinct('employee_id')->count('employee_id');
            $totalParticipants = $students + $employees;
        }

        return view('natal.panggung', compact('eventYear', 'checkins', 'winners', 'winnersByCategory', 'stageWinnersPublished', 'totalParticipants'));
    }
}
