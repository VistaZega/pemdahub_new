<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class NatalCheckin extends Model
{
    use HasFactory;

    public const DEFAULT_EVENT_YEAR = 2026;
    public const DEFAULT_EVENT_DATE = '2026-12-17';

    public const ADMIN_ROLES = ['superadmin', 'super_admin', 'admin', 'admin_sekolah', 'kepala_sekolah', 'yayasan'];
    public const ACCESS_MODES = ['auto', 'committee_only', 'public_now'];

    public const PRIMARY_WINNER_CATEGORIES = [
        'foto_pribadi_siswa_l' => 'Foto Pribadi Terbaik • Siswa Putra',
        'foto_pribadi_siswa_p' => 'Foto Pribadi Terbaik • Siswa Putri',
        'foto_pribadi_guru_l'  => 'Foto Pribadi Terbaik • Guru/Pegawai Pria',
        'foto_pribadi_guru_p'  => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita',
        'foto_grup'            => 'Foto Grup Terbaik (Semua Unit)',
        'pesan_terbaik'        => 'Pesan / Ucapan Natal Terbaik',
    ];

    public const WINNER_CATEGORIES = [
        'foto_pribadi_siswa_l'          => 'Foto Pribadi Terbaik • Siswa Putra',
        'foto_pribadi_siswa_p'          => 'Foto Pribadi Terbaik • Siswa Putri',
        'foto_pribadi_guru_l'           => 'Foto Pribadi Terbaik • Guru/Pegawai Pria',
        'foto_pribadi_guru_p'           => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita',
        'foto_grup'                     => 'Foto Grup Terbaik (Semua Unit)',
        'pesan_terbaik'                 => 'Pesan / Ucapan Natal Terbaik',
        // Backward compatibility with previous category keys
        'foto_pribadi_siswa_l_like'     => 'Foto Pribadi Terbaik • Siswa Putra',
        'foto_pribadi_siswa_p_like'     => 'Foto Pribadi Terbaik • Siswa Putri',
        'foto_pribadi_guru_l_like'      => 'Foto Pribadi Terbaik • Guru/Pegawai Pria',
        'foto_pribadi_guru_p_like'      => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita',
        'foto_grup_like'                => 'Foto Grup Terbaik (Semua Unit)',
        'pesan_terbaik_like'            => 'Pesan / Ucapan Natal Terbaik',
        'foto_pribadi_siswa_l_system'   => 'Foto Pribadi Terbaik • Siswa Putra',
        'foto_pribadi_siswa_p_system'   => 'Foto Pribadi Terbaik • Siswa Putri',
        'foto_pribadi_guru_l_system'    => 'Foto Pribadi Terbaik • Guru/Pegawai Pria',
        'foto_pribadi_guru_p_system'    => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita',
        'foto_grup_system'              => 'Foto Grup Terbaik (Semua Unit)',
        'pesan_terbaik_system'          => 'Pesan / Ucapan Natal Terbaik',
        'ucapan_terbaik'                => 'Pesan / Ucapan Natal Terbaik',
        'foto_mandiri_terbaik'          => 'Foto Mandiri Terbaik',
        'foto_grup_terbaik'             => 'Foto Grup Terbaik (Semua Unit)',
    ];

    protected $fillable = [
        'event_year',
        'checkin_type',
        'participant_type',
        'participant_gender',
        'submitted_by_user_id',
        'school_id',
        'raw_photo_path',
        'rendered_photo_path',
        'frame_style',
        'filter_style',
        'pose_tag',
        'editor_config',
        'greeting_message',
        'likes_count',
        'greeting_likes_count',
        'system_photo_score',
        'system_greeting_score',
        'system_analysis_note',
        'is_nominated',
        'winner_category',
        'award_badge',
        'checked_in_at',
    ];

    protected $casts = [
        'event_year' => 'integer',
        'editor_config' => 'array',
        'likes_count' => 'integer',
        'greeting_likes_count' => 'integer',
        'system_photo_score' => 'integer',
        'system_greeting_score' => 'integer',
        'is_nominated' => 'boolean',
        'checked_in_at' => 'datetime',
    ];

    // ====== RELATIONSHIPS ======

    public function members(): HasMany
    {
        return $this->hasMany(NatalCheckinMember::class, 'natal_checkin_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    // ====== ACCESSORS ======

    public function getRenderedPhotoUrlAttribute(): ?string
    {
        $path = $this->rendered_photo_path ?: $this->raw_photo_path;
        if (!$path) {
            return null;
        }
        return asset('storage/' . ltrim($path, '/'));
    }

    public function getRawPhotoUrlAttribute(): ?string
    {
        $path = $this->raw_photo_path ?: $this->rendered_photo_path;
        if (!$path) {
            return null;
        }
        return asset('storage/' . ltrim($path, '/'));
    }

    public function getWinnerCategoryLabelAttribute(): ?string
    {
        return $this->award_badge ?: (self::WINNER_CATEGORIES[$this->winner_category] ?? null);
    }

    public function getDisplayNamesAttribute(): string
    {
        $names = $this->members->pluck('member_name')->filter()->values();
        if ($names->isEmpty()) {
            return 'Peserta Natal Pembda';
        }
        if ($names->count() === 1) {
            return $names->first();
        }
        if ($names->count() <= 3) {
            return $names->implode(', ');
        }
        $firstThree = $names->take(3)->map(fn ($n) => explode(' ', trim($n))[0])->implode(', ');
        return $firstThree . ' +' . ($names->count() - 3) . ' lainnya';
    }

    // ====== EVENT SETTINGS HELPERS ======

    public static function getEventDate(): string
    {
        try {
            return (string) Setting::getValue('natal_event_date', self::DEFAULT_EVENT_DATE);
        } catch (\Throwable $e) {
            return self::DEFAULT_EVENT_DATE;
        }
    }

    public static function getEventYear(): int
    {
        $date = self::getEventDate();
        $year = (int) substr($date, 0, 4);
        return $year > 2020 ? $year : self::DEFAULT_EVENT_YEAR;
    }

    public static function isEnabled(): bool
    {
        try {
            $val = Setting::getValue('natal_event_enabled', true);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function isTestMode(): bool
    {
        try {
            $val = Setting::getValue('natal_event_test_mode', false);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function getAccessMode(): string
    {
        try {
            $mode = trim((string) Setting::getValue('natal_access_mode', 'auto'));
            return in_array($mode, self::ACCESS_MODES, true) ? $mode : 'auto';
        } catch (\Throwable $e) {
            return 'auto';
        }
    }

    /**
     * User IDs of teachers/staff explicitly appointed as Natal Committee (Panitia).
     *
     * @return array<int>
     */
    public static function getCommitteeUserIds(): array
    {
        try {
            $raw = Setting::getValue('natal_committee_user_ids', []);
            if (is_string($raw)) {
                $raw = json_decode($raw, true);
            }
            if (!is_array($raw)) {
                return [];
            }
            return array_values(array_unique(array_filter(array_map('intval', $raw), fn ($id) => $id > 0)));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function isCommitteeCanManageAdmin(): bool
    {
        try {
            $val = Setting::getValue('natal_committee_admin_access', true);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function isStageWinnersPublished(): bool
    {
        try {
            $val = Setting::getValue('natal_stage_winners_published', false);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function isCoreAdmin(?User $user = null): bool
    {
        return (bool) ($user && in_array($user->role, self::ADMIN_ROLES, true));
    }

    public static function isCommitteeUser(?User $user = null): bool
    {
        if (!$user) {
            return false;
        }
        return in_array((int) $user->id, self::getCommitteeUserIds(), true);
    }

    public static function isAdminOrCommittee(?User $user = null): bool
    {
        return self::isCoreAdmin($user) || self::isCommitteeUser($user);
    }

    /**
     * Whether a user/visitor may open and interact with /natal portal.
     */
    public static function canAccessNatalPortal(?User $user = null): bool
    {
        if (!self::isEnabled()) {
            return self::isAdminOrCommittee($user);
        }
        if (self::getAccessMode() === 'committee_only') {
            return self::isAdminOrCommittee($user);
        }
        return true;
    }

    /**
     * Active for dashboard Smart Switch:
     * Only triggers automatically on the official event date, when Test Mode is explicitly ON,
     * or (for teacher panel shortcut) if the user is an appointed Panitia.
     * Note: access mode `public_now` ONLY opens `/natal` & QR direct access without altering
     * daily school attendance dashboards.
     */
    public static function isEventActiveForDashboard(?User $user = null): bool
    {
        if (!self::isEnabled()) {
            return false;
        }
        if (self::isCommitteeUser($user)) {
            return true;
        }
        if (now()->format('Y-m-d') === self::getEventDate()) {
            return true;
        }
        return self::isTestMode();
    }

    /**
     * Whether check-in submission is allowed right now.
     */
    public static function canSubmitCheckin(?User $user = null): bool
    {
        if (!self::isEnabled()) {
            return false;
        }
        if (self::isAdminOrCommittee($user)) {
            return true;
        }
        if (self::getAccessMode() === 'committee_only') {
            return false;
        }
        if (self::getAccessMode() === 'public_now') {
            return true;
        }
        if (now()->format('Y-m-d') === self::getEventDate()) {
            return true;
        }
        if (self::isTestMode()) {
            return true;
        }
        return false;
    }

    /**
     * Find all active check-ins for a student in the current event year (latest mandiri + group photos).
     */
    public static function findAllForStudent(int $studentId, ?int $year = null, bool $onlyEventDate = false)
    {
        try {
            if (!Schema::hasTable('natal_checkin_members')) {
                return collect();
            }
            $year = $year ?? self::getEventYear();
            $checkinIds = NatalCheckinMember::where('event_year', $year)
                ->where('member_type', 'student')
                ->where('student_id', $studentId)
                ->orderByDesc('natal_checkin_id')
                ->pluck('natal_checkin_id')
                ->unique()
                ->take(10);

            if ($checkinIds->isEmpty()) {
                return collect();
            }

            $query = self::with(['members', 'school'])
                ->whereIn('id', $checkinIds);

            if ($onlyEventDate) {
                $query->whereDate('checked_in_at', self::getEventDate());
            }

            return $query->orderByDesc('checked_in_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Find existing check-in for a student in the current event year.
     */
    public static function findForStudent(int $studentId, ?int $year = null, bool $onlyEventDate = false): ?self
    {
        return self::findAllForStudent($studentId, $year, $onlyEventDate)->first();
    }

    /**
     * Find all active check-ins for an employee in the current event year (latest mandiri + group photos).
     */
    public static function findAllForEmployee(int $employeeId, ?int $year = null, bool $onlyEventDate = false)
    {
        try {
            if (!Schema::hasTable('natal_checkin_members')) {
                return collect();
            }
            $year = $year ?? self::getEventYear();
            $checkinIds = NatalCheckinMember::where('event_year', $year)
                ->where('member_type', 'employee')
                ->where('employee_id', $employeeId)
                ->orderByDesc('natal_checkin_id')
                ->pluck('natal_checkin_id')
                ->unique()
                ->take(10);

            if ($checkinIds->isEmpty()) {
                return collect();
            }

            $query = self::with(['members', 'school'])
                ->whereIn('id', $checkinIds);

            if ($onlyEventDate) {
                $query->whereDate('checked_in_at', self::getEventDate());
            }

            return $query->orderByDesc('checked_in_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Find existing check-in for an employee in the current event year.
     */
    public static function findForEmployee(int $employeeId, ?int $year = null, bool $onlyEventDate = false): ?self
    {
        return self::findAllForEmployee($employeeId, $year, $onlyEventDate)->first();
    }
}
