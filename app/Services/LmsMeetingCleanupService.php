<?php

namespace App\Services;

use App\Models\LmsCourse;
use App\Models\LmsMeetingAttendance;
use App\Models\LmsMeetingSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LmsMeetingCleanupService
{
    /**
     * Batas maksimal durasi sesi LIVE (menit) sebelum otomatis ditutup.
     */
    public const MAX_DURATION_MINUTES = 180;

    /**
     * Batas waktu tanpa aktivitas peserta/host (menit) setelah sesi berjalan minimal 15 menit.
     */
    public const IDLE_TIMEOUT_MINUTES = 30;

    /**
     * Jalankan pembersihan maksimal 1x setiap 60 detik secara otomatis saat ada request.
     */
    public static function cleanupIfNeeded(): int
    {
        if (!Cache::add('lms_meeting_auto_cleanup_ran', true, 60)) {
            return 0;
        }

        return self::cleanupStaleMeetings();
    }

    /**
     * Tutup otomatis seluruh sesi PembdaTEMU LIVE yang lupa diakhiri atau tidak ada aktivitas.
     */
    public static function cleanupStaleMeetings(): int
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $closedCount = 0;

        $activeCourses = LmsCourse::where('meeting_active', true)->get();

        foreach ($activeCourses as $course) {
            $startedAt = $course->meeting_started_at
                ? Carbon::parse($course->meeting_started_at)
                : Carbon::parse($course->updated_at ?? $now);

            $shouldClose = false;
            $reason = '';

            // 1. Sesi dari hari sebelumnya (ganti hari) -> pasti lupa dimatikan
            if ($startedAt->lt($todayStart)) {
                $shouldClose = true;
                $reason = 'expired_previous_day';
            }
            // 2. Melewati batas durasi maksimal KBM (180 menit / 3 jam)
            elseif ($startedAt->diffInMinutes($now) >= self::MAX_DURATION_MINUTES) {
                $shouldClose = true;
                $reason = 'max_duration_exceeded';
            }
            // 3. Tidak ada aktivitas peserta/host selama >= 30 menit (setelah 15 menit berjalan)
            elseif ($startedAt->diffInMinutes($now) >= 15) {
                $lastActivity = self::getLastSignalTimestamp($course->id);
                if ($lastActivity !== null) {
                    $idleMinutes = ($now->timestamp - $lastActivity) / 60;
                    if ($idleMinutes >= self::IDLE_TIMEOUT_MINUTES) {
                        $shouldClose = true;
                        $reason = 'idle_timeout';
                    }
                } elseif ($startedAt->diffInMinutes($now) >= self::IDLE_TIMEOUT_MINUTES) {
                    // Tidak ada sinyal aktif sama sekali sejak > 30 menit lalu
                    $shouldClose = true;
                    $reason = 'no_signal_activity';
                }
            }

            if ($shouldClose) {
                self::closeCourseMeeting($course, $startedAt, $now);
                $closedCount++;
                Log::info("PembdaTEMU auto-closed course #{$course->id} ({$reason})");
            }
        }

        return $closedCount;
    }

    private static function getLastSignalTimestamp(int $courseId): ?int
    {
        $signals = Cache::get('lms_meeting_signals_' . $courseId, []);
        if (!is_array($signals) || empty($signals)) {
            return null;
        }

        $latest = null;
        foreach ($signals as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $ts = $entry['last_seen'] ?? $entry['updated_at'] ?? null;
            if (is_numeric($ts)) {
                $ts = (int) $ts;
                if ($latest === null || $ts > $latest) {
                    $latest = $ts;
                }
            }
        }

        return $latest;
    }

    public static function closeCourseMeeting(LmsCourse $course, ?Carbon $startedAt = null, ?Carbon $now = null): void
    {
        $now = $now ?? now();
        $startedAt = $startedAt ?? ($course->meeting_started_at ? Carbon::parse($course->meeting_started_at) : $now);

        $course->update(['meeting_active' => false]);

        $openSessions = LmsMeetingSession::where('course_id', $course->id)
            ->whereNull('ended_at')
            ->get();

        foreach ($openSessions as $session) {
            $sessionStart = $session->started_at ? Carbon::parse($session->started_at) : $startedAt;
            $capEnd = $sessionStart->copy()->addMinutes(self::MAX_DURATION_MINUTES);
            $endedAt = $now->gt($capEnd) ? $capEnd : $now;

            LmsMeetingAttendance::where('session_id', $session->id)
                ->whereNull('left_at')
                ->each(fn ($att) => $att->recordLeave());

            $totalAttendees = LmsMeetingAttendance::where('session_id', $session->id)->count();
            $session->update([
                'ended_at'        => $endedAt,
                'total_attendees' => $totalAttendees,
            ]);
        }

        Cache::forget('lms_meeting_session_' . $course->id);
        LmsMeetingSyncService::endSession($course->id);
    }
}
