<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NatalCheckin;
use App\Models\NatalCheckinMember;
use App\Models\School;
use App\Models\Setting;
use App\Services\NatalAttendanceService;
use App\Services\NatalDoorprizeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NatalEventAdminController extends Controller
{
    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        if (!$user || !in_array($user->role, ['superadmin', 'super_admin', 'admin', 'admin_sekolah', 'kepala_sekolah', 'yayasan'], true)) {
            abort(403, 'Hanya Admin / Panitia yang dapat mengakses halaman ini.');
        }
    }

    public function index(Request $request, NatalDoorprizeService $doorprizeService)
    {
        $this->authorizeAdmin();
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $isEnabled = NatalCheckin::isEnabled();
        $isTestMode = NatalCheckin::isTestMode();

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

        if (Schema::hasTable('natal_checkins')) {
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

            $checkins = $query->paginate(24)->withQueryString();

            $stats['total_photos'] = NatalCheckin::where('event_year', $eventYear)->count();
            $stats['total_students'] = NatalCheckinMember::where('event_year', $eventYear)
                ->where('member_type', 'student')
                ->distinct('student_id')
                ->count('student_id');
            $stats['total_employees'] = NatalCheckinMember::where('event_year', $eventYear)
                ->where('member_type', 'employee')
                ->distinct('employee_id')
                ->count('employee_id');
            $stats['total_nominated'] = NatalCheckin::where('event_year', $eventYear)->where('is_nominated', true)->count();
            $stats['total_winners'] = NatalCheckin::where('event_year', $eventYear)->whereNotNull('winner_category')->count();

            foreach ($schools as $sch) {
                $schoolBreakdown[] = [
                    'name' => $sch->name,
                    'students' => NatalCheckinMember::where('event_year', $eventYear)
                        ->where('member_type', 'student')
                        ->where('school_id', $sch->id)
                        ->distinct('student_id')
                        ->count('student_id'),
                ];
            }
        }

        return view('admin.natal.index', compact(
            'eventDate',
            'eventYear',
            'isEnabled',
            'isTestMode',
            'schools',
            'schoolBreakdown',
            'leaderboards',
            'checkins',
            'stats'
        ));
    }

    public function updateSettings(Request $request)
    {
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

    public function toggleNomination(NatalCheckin $checkin): JsonResponse
    {
        $checkin->update(['is_nominated' => !$checkin->is_nominated]);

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

        return back()->with('success', 'Sistem berhasil menghitung & mengunci ' . count($locked) . ' pemenang otomatis (Like Terbanyak & Analisa Sistem)! Silakan cek di Layar Proyektor Panggung.');
    }

    public function setWinner(Request $request, NatalCheckin $checkin): JsonResponse
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'winner_category' => 'nullable|string|max:80',
        ]);

        $category = $validated['winner_category'] ?? null;
        $badge = $category ? (NatalCheckin::WINNER_CATEGORIES[$category] ?? $category) : null;
        $checkin->update([
            'winner_category' => $category,
            'award_badge' => $badge,
            'is_nominated' => $category ? true : $checkin->is_nominated,
        ]);

        return response()->json([
            'success' => true,
            'winner_category' => $checkin->winner_category,
            'winner_category_label' => $checkin->winner_category_label,
        ]);
    }

    public function destroy(NatalCheckin $checkin, NatalAttendanceService $service)
    {
        $service->deleteCheckin($checkin);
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
        $totalParticipants = 0;

        if (Schema::hasTable('natal_checkins')) {
            $checkins = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->latest('checked_in_at')
                ->limit(60)
                ->get();

            $winners = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->whereNotNull('winner_category')
                ->latest('updated_at')
                ->get();

            $students = NatalCheckinMember::where('event_year', $eventYear)->where('member_type', 'student')->distinct('student_id')->count('student_id');
            $employees = NatalCheckinMember::where('event_year', $eventYear)->where('member_type', 'employee')->distinct('employee_id')->count('employee_id');
            $totalParticipants = $students + $employees;
        }

        return view('natal.panggung', compact('eventYear', 'checkins', 'winners', 'totalParticipants'));
    }
}
