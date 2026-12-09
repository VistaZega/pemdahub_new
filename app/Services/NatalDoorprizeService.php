<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\NatalCheckin;
use App\Models\NatalCheckinMember;
use App\Models\Student;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NatalDoorprizeService
{
    public static function clearCaches(int $eventYear): void
    {
        Cache::forget("natal_stats_{$eventYear}");
        Cache::forget("natal_admin_stats_{$eventYear}");
        Cache::forget("natal_leaderboards_{$eventYear}");
        Cache::forget("natal_backfill_ok_{$eventYear}");
    }
    /**
     * Quick template greetings from Photo Box (used to reward original/personalized writing).
     */
    private const TEMPLATE_SNIPPETS = [
        'kiranya damai sejahtera, sukacita, dan kasih kristus menyertai keluarga besar yayasan perguruan pembda nias',
        'terima kasih atas kasih dan bimbingannya',
        'semoga terang natal membawa semangat baru dan prestasi gemilang di tahun 2027',
        'selamat natal gengs pembda! semoga makin kompak',
    ];

    /**
     * Calculate instant system scores (0-100) for both Photo Creativity and Greeting Sincerity/Originality.
     */
    public function evaluateSubmission(
        string $greeting,
        string $frameStyle,
        string $filterStyle,
        ?string $poseTag,
        array $editorConfig,
        int $memberCount
    ): array {
        $greetingScore = $this->scoreGreeting($greeting);
        $photoScore = $this->scorePhoto($frameStyle, $filterStyle, $poseTag, $editorConfig, $memberCount);

        $wordCount = str_word_count(strip_tags($greeting));
        $notes = [];
        if ($greetingScore >= 80) {
            $notes[] = "Ucapan sangat orisinal & hangat ({$wordCount} kata)";
        } elseif ($greetingScore >= 60) {
            $notes[] = "Ucapan baik & menyentuh ({$wordCount} kata)";
        } else {
            $notes[] = "Ucapan singkat ({$wordCount} kata)";
        }

        if ($frameStyle !== 'none') {
            $notes[] = "Frame artistik";
        }
        if ($filterStyle !== 'original') {
            $notes[] = "Filter kreatif";
        }
        if ($memberCount > 1) {
            $notes[] = "Kompak {$memberCount} peserta";
        }

        return [
            'system_photo_score' => $photoScore,
            'system_greeting_score' => $greetingScore,
            'system_analysis_note' => implode(' • ', $notes),
        ];
    }

    public function scoreGreeting(string $greeting): int
    {
        $clean = trim(preg_replace('/\s+/', ' ', $greeting));
        $lower = mb_strtolower($clean);
        $len = mb_strlen($clean);
        $words = str_word_count($clean);

        $score = 28;

        // 1. Depth & richness (ideal 70-320 chars / 12-55 words)
        if ($len >= 40) $score += 10;
        if ($len >= 85) $score += 12;
        if ($len >= 140 && $len <= 380) $score += 8;
        if ($words >= 12) $score += 8;

        // 2. Originality bonus vs unmodified quick template
        $isExactTemplate = false;
        foreach (self::TEMPLATE_SNIPPETS as $tpl) {
            if (str_contains($lower, $tpl) && $len < 190) {
                $isExactTemplate = true;
                break;
            }
        }
        $score += $isExactTemplate ? 4 : 18;

        // 3. Meaningful Christmas & Pembda community themes
        $themes = [
            'damai', 'kasih', 'kristus', 'tuhan', 'yesus', 'sukacita', 'berkat',
            'harapan', 'syukur', 'doa', 'terima kasih', 'pembda', 'guru', 'teman',
            'keluarga', 'nias', 'tahun baru', '2027', 'prestasi', 'terang',
        ];
        $hits = 0;
        foreach ($themes as $kw) {
            if (str_contains($lower, $kw)) {
                $hits++;
            }
        }
        $score += min(16, $hits * 3);

        // 4. Anti-spam guard (avoid repeated single characters/words)
        if (preg_match('/(.)\1{5,}/u', $clean)) {
            $score -= 15;
        }

        return max(10, min(100, $score));
    }

    public function scorePhoto(
        string $frameStyle,
        string $filterStyle,
        ?string $poseTag,
        array $editorConfig,
        int $memberCount
    ): int {
        $score = 45;

        if ($frameStyle && $frameStyle !== 'none') $score += 16;
        if ($filterStyle && $filterStyle !== 'original') $score += 10;
        if (!empty($poseTag)) $score += 7;

        $overlayText = trim((string) ($editorConfig['overlay_text'] ?? ''));
        if ($overlayText !== '' && mb_strtolower($overlayText) !== 'selamat hari natal 2026') {
            $score += 8; // Custom personalized title on photo
        } elseif ($overlayText !== '') {
            $score += 4;
        }

        $opts = $editorConfig['opts'] ?? [];
        if (!empty($opts['snow']) || !empty($opts['bokeh'])) $score += 5;
        if (!empty($opts['sticker_star']) || !empty($opts['sticker_tree']) || !empty($opts['sticker_santa'])) $score += 3;

        // Group teamwork bonus
        if ($memberCount >= 2) $score += 4;
        if ($memberCount >= 5) $score += 4;

        return max(10, min(100, $score));
    }

    /**
     * Backfill participant_gender & system scores for any older check-ins before the upgrade.
     */
    public function backfillMissingMetadata(int $eventYear): void
    {
        if (!Schema::hasColumn('natal_checkins', 'system_photo_score')) {
            return;
        }
        if (Cache::get("natal_backfill_ok_{$eventYear}")) {
            return;
        }

        $rows = NatalCheckin::with('members')
            ->where('event_year', $eventYear)
            ->where(function ($q) {
                $q->whereNull('participant_gender')
                  ->orWhere('system_greeting_score', 0)
                  ->orWhere('system_photo_score', 0);
            })
            ->limit(100)
            ->get();

        if ($rows->isEmpty()) {
            Cache::put("natal_backfill_ok_{$eventYear}", true, 300);
            return;
        }

        foreach ($rows as $row) {
            $genders = [];
            foreach ($row->members as $m) {
                $g = $m->member_gender;
                if (!$g) {
                    if ($m->member_type === 'student' && $m->student_id) {
                        $g = Student::where('id', $m->student_id)->value('gender');
                    } elseif ($m->member_type === 'employee' && $m->employee_id) {
                        $g = Employee::where('id', $m->employee_id)->value('gender');
                    }
                    if ($g) {
                        $m->update(['member_gender' => strtoupper(substr((string) $g, 0, 1))]);
                    }
                }
                if ($g) {
                    $genders[] = strtoupper(substr((string) $g, 0, 1));
                }
            }

            $uniqueGenders = array_values(array_unique($genders));
            $participantGender = count($uniqueGenders) === 1 ? $uniqueGenders[0] : (count($uniqueGenders) > 1 ? 'campuran' : 'L');

            $eval = $this->evaluateSubmission(
                (string) $row->greeting_message,
                (string) $row->frame_style,
                (string) $row->filter_style,
                $row->pose_tag,
                $row->editor_config ?? [],
                max(1, $row->members->count())
            );

            $row->update(array_merge([
                'participant_gender' => $participantGender,
            ], $eval));
        }
    }

    /**
     * Build Live Leaderboards for both Methods (Most Likes + System Analysis) across all categories.
     */
    public function getLeaderboards(int $eventYear): array
    {
        if (!Schema::hasTable('natal_checkins') || !Schema::hasColumn('natal_checkins', 'system_photo_score')) {
            return ['like' => [], 'system' => []];
        }

        return Cache::remember("natal_leaderboards_{$eventYear}", 20, function () use ($eventYear) {
            return $this->computeLeaderboards($eventYear);
        });
    }

    protected function computeLeaderboards(int $eventYear): array
    {
        $this->backfillMissingMetadata($eventYear);

        $slots = [
            'foto_pribadi_siswa_l' => [
                'title' => 'Foto Pribadi • Siswa Putra',
                'short_tag' => 'Siswa Putra',
                'icon' => '🧑‍🎓',
                'target' => 'photo',
                'scope' => fn ($q) => $q->where('checkin_type', 'mandiri')->where('participant_type', 'siswa')->where('participant_gender', 'L'),
            ],
            'foto_pribadi_siswa_p' => [
                'title' => 'Foto Pribadi • Siswa Putri',
                'short_tag' => 'Siswa Putri',
                'icon' => '👩‍🎓',
                'target' => 'photo',
                'scope' => fn ($q) => $q->where('checkin_type', 'mandiri')->where('participant_type', 'siswa')->where('participant_gender', 'P'),
            ],
            'foto_pribadi_guru_l' => [
                'title' => 'Foto Pribadi • Guru/Staf Pria',
                'short_tag' => 'Guru / Staf Pria',
                'icon' => '👨‍🏫',
                'target' => 'photo',
                'scope' => fn ($q) => $q->where('checkin_type', 'mandiri')->where('participant_type', 'guru')->where('participant_gender', 'L'),
            ],
            'foto_pribadi_guru_p' => [
                'title' => 'Foto Pribadi • Guru/Staf Wanita',
                'short_tag' => 'Guru / Staf Wanita',
                'icon' => '👩‍🏫',
                'target' => 'photo',
                'scope' => fn ($q) => $q->where('checkin_type', 'mandiri')->where('participant_type', 'guru')->where('participant_gender', 'P'),
            ],
            'foto_grup' => [
                'title' => 'Foto Grup Terbaik (Semua Unit)',
                'short_tag' => 'Foto Grup',
                'icon' => '👨‍👩‍👧‍👦',
                'target' => 'photo',
                'scope' => fn ($q) => $q->where('checkin_type', 'grup'),
            ],
            'pesan_terbaik' => [
                'title' => 'Pesan / Ucapan Natal Terbaik',
                'short_tag' => 'Pesan Terbaik',
                'icon' => '🔔',
                'target' => 'greeting',
                'scope' => fn ($q) => $q,
            ],
        ];

        $likeBoard = [];
        $systemBoard = [];

        foreach ($slots as $key => $cfg) {
            $base = NatalCheckin::with(['members', 'school'])->where('event_year', $eventYear);
            ($cfg['scope'])($base);

            $totalCount = (clone $base)->count();
            $likeCol = $cfg['target'] === 'greeting' ? 'greeting_likes_count' : 'likes_count';
            $sysCol = $cfg['target'] === 'greeting' ? 'system_greeting_score' : 'system_photo_score';

            // Most Likes board ONLY ranks submissions that actually received at least 1 like (> 0)
            $topLike = (clone $base)
                ->where($likeCol, '>', 0)
                ->orderByDesc($likeCol)
                ->orderByDesc($sysCol)
                ->orderBy('checked_in_at')
                ->limit(5)
                ->get();

            $topSystem = (clone $base)
                ->orderByDesc($sysCol)
                ->orderByDesc($likeCol)
                ->orderBy('checked_in_at')
                ->limit(5)
                ->get();

            $lockedLike = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->where('winner_category', $key . '_like')
                ->first();

            $lockedSystem = NatalCheckin::with(['members', 'school'])
                ->where('event_year', $eventYear)
                ->where('winner_category', $key . '_system')
                ->first();

            $likeBoard[$key] = [
                'key' => $key . '_like',
                'title' => $cfg['title'],
                'short_tag' => $cfg['short_tag'],
                'icon' => $cfg['icon'],
                'target' => $cfg['target'],
                'metric_label' => $cfg['target'] === 'greeting' ? 'Like Ucapan' : 'Like Foto',
                'metric_col' => $likeCol,
                'total_count' => $totalCount,
                'locked_winner' => $lockedLike,
                'items' => $topLike,
            ];

            $systemBoard[$key] = [
                'key' => $key . '_system',
                'title' => $cfg['title'],
                'short_tag' => $cfg['short_tag'],
                'icon' => $cfg['icon'],
                'target' => $cfg['target'],
                'metric_label' => $cfg['target'] === 'greeting' ? 'Skor Pesan' : 'Skor Foto',
                'metric_col' => $sysCol,
                'total_count' => $totalCount,
                'locked_winner' => $lockedSystem,
                'items' => $topSystem,
            ];
        }

        return [
            'like' => $likeBoard,
            'system' => $systemBoard,
        ];
    }

    /**
     * Automatically compute & lock winners for BOTH methods (Most Likes + System Analysis) across all categories!
     */
    public function computeAndLockWinners(int $eventYear): array
    {
        self::clearCaches($eventYear);
        $boards = $this->computeLeaderboards($eventYear);
        $usedIds = [];
        $locked = [];

        DB::transaction(function () use ($eventYear, $boards, &$usedIds, &$locked) {
            // Reset previous auto-awards first
            NatalCheckin::where('event_year', $eventYear)->update([
                'winner_category' => null,
                'award_badge' => null,
            ]);

            // 1. Lock Most Likes Winners first (only entries with > 0 likes qualify!)
            foreach ($boards['like'] as $slotKey => $slot) {
                $col = $slot['metric_col'];
                $candidate = $slot['items']->first(fn ($item) => (int) ($item->$col ?? 0) > 0 && !in_array($item->id, $usedIds, true))
                    ?? $slot['items']->first(fn ($item) => (int) ($item->$col ?? 0) > 0);

                if (!$candidate) {
                    continue;
                }

                $slotIcon = $slotKey === 'pesan_terbaik' ? '🔔' : ($slotKey === 'foto_grup' ? '🎅' : '🎄');
                $badge = "{$slotIcon} {$slot['title']} (Like Terbanyak)";
                $candidate->update([
                    'winner_category' => $slot['key'],
                    'award_badge' => $badge,
                    'is_nominated' => true,
                ]);
                $usedIds[] = $candidate->id;
                $locked[] = ['id' => $candidate->id, 'badge' => $badge];
            }

            // 2. Lock System Analysis Winners (pick highest system-scored item not already crowned above)
            foreach ($boards['system'] as $slotKey => $slot) {
                $candidate = $slot['items']->first(fn ($item) => !in_array($item->id, $usedIds, true));

                // If top 3 were all taken by Like winners, query deeper in that category
                if (!$candidate) {
                    $q = NatalCheckin::with('members')->where('event_year', $eventYear)->whereNotIn('id', $usedIds);
                    if ($slotKey === 'foto_pribadi_siswa_l') $q->where('checkin_type', 'mandiri')->where('participant_type', 'siswa')->where('participant_gender', 'L');
                    elseif ($slotKey === 'foto_pribadi_siswa_p') $q->where('checkin_type', 'mandiri')->where('participant_type', 'siswa')->where('participant_gender', 'P');
                    elseif ($slotKey === 'foto_pribadi_guru_l') $q->where('checkin_type', 'mandiri')->where('participant_type', 'guru')->where('participant_gender', 'L');
                    elseif ($slotKey === 'foto_pribadi_guru_p') $q->where('checkin_type', 'mandiri')->where('participant_type', 'guru')->where('participant_gender', 'P');
                    elseif ($slotKey === 'foto_grup') $q->where('checkin_type', 'grup');

                    $col = str_starts_with($slotKey, 'pesan') ? 'system_greeting_score' : 'system_photo_score';
                    $candidate = $q->orderByDesc($col)->orderBy('checked_in_at')->first();
                }

                if (!$candidate) {
                    continue;
                }

                $badge = "🤖 {$slot['title']} (Analisa Sistem)";
                $candidate->update([
                    'winner_category' => $slot['key'],
                    'award_badge' => $badge,
                    'is_nominated' => true,
                ]);
                $usedIds[] = $candidate->id;
                $locked[] = ['id' => $candidate->id, 'badge' => $badge];
            }
        });

        return $locked;
    }
}
