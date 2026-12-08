<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\NatalCheckin;
use App\Models\NatalCheckinMember;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NatalAttendanceService
{
    public function __construct(protected NatalDoorprizeService $doorprizeService)
    {
    }

    /**
     * Check whether today is the official Natal event day (only on the actual event day
     * should check-ins sync into PembdaHUB's main attendances / employee_attendances tables).
     */
    public static function isActualEventDay(?string $eventDate = null): bool
    {
        return now()->format('Y-m-d') === ($eventDate ?? NatalCheckin::getEventDate());
    }
    /**
     * Launch (create) a new Natal check-in with raw & rendered photos, group members,
     * and auto-sync to main PembdaHUB attendance tables (attendances / employee_attendances).
     */
    public function launchCheckin(array $data, ?User $actor = null): NatalCheckin
    {
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = NatalCheckin::getEventYear();
        $nowTime = now()->format('H:i:s');

        $rawPhotoPath = $this->storeBase64Image($data['raw_photo_data'] ?? null, 'raw');
        $renderedPhotoPath = $this->storeBase64Image($data['rendered_photo_data'] ?? null, 'rendered');

        if (!$renderedPhotoPath && $rawPhotoPath) {
            $renderedPhotoPath = $rawPhotoPath;
        }

        $resolvedMembers = $this->resolveMembers($data['members'] ?? []);
        if (empty($resolvedMembers)) {
            throw new \InvalidArgumentException('Minimal 1 peserta (siswa atau guru/pegawai) harus dipilih.');
        }

        $checkinType = count($resolvedMembers) > 1 ? 'grup' : ($data['checkin_type'] ?? 'mandiri');
        $firstMember = $resolvedMembers[0];
        $participantType = $firstMember['member_type'] === 'employee' ? 'guru' : 'siswa';
        $primarySchoolId = $data['school_id'] ?? $firstMember['school_id'];
        $participantGender = $this->resolveGroupGender($resolvedMembers);
        $scores = $this->doorprizeService->evaluateSubmission(
            (string) ($data['greeting_message'] ?? ''),
            (string) ($data['frame_style'] ?? 'none'),
            (string) ($data['filter_style'] ?? 'original'),
            $data['pose_tag'] ?? null,
            $data['editor_config'] ?? [],
            count($resolvedMembers)
        );

        $syncToMainAttendance = self::isActualEventDay($eventDate);

        return DB::transaction(function () use (
            $eventDate,
            $eventYear,
            $nowTime,
            $rawPhotoPath,
            $renderedPhotoPath,
            $resolvedMembers,
            $checkinType,
            $participantType,
            $participantGender,
            $scores,
            $primarySchoolId,
            $data,
            $actor,
            $syncToMainAttendance
        ) {
            $payload = [
                'event_year' => $eventYear,
                'checkin_type' => $checkinType,
                'participant_type' => $participantType,
                'submitted_by_user_id' => $actor?->id,
                'school_id' => $primarySchoolId,
                'raw_photo_path' => $rawPhotoPath,
                'rendered_photo_path' => $renderedPhotoPath,
                'frame_style' => $data['frame_style'] ?? 'none',
                'filter_style' => $data['filter_style'] ?? 'original',
                'pose_tag' => $data['pose_tag'] ?? null,
                'editor_config' => $data['editor_config'] ?? [],
                'greeting_message' => trim((string) ($data['greeting_message'] ?? '')),
                'checked_in_at' => now(),
            ];
            if (Schema::hasColumn('natal_checkins', 'participant_gender')) {
                $payload['participant_gender'] = $participantGender;
                $payload['system_photo_score'] = $scores['system_photo_score'];
                $payload['system_greeting_score'] = $scores['system_greeting_score'];
                $payload['system_analysis_note'] = $scores['system_analysis_note'];
            }

            $checkin = NatalCheckin::create($payload);

            foreach ($resolvedMembers as $member) {
                $mPayload = [
                    'natal_checkin_id' => $checkin->id,
                    'event_year' => $eventYear,
                    'member_type' => $member['member_type'],
                    'student_id' => $member['student_id'],
                    'employee_id' => $member['employee_id'],
                    'school_id' => $member['school_id'],
                    'classroom_id' => $member['classroom_id'],
                    'member_name' => $member['member_name'],
                    'member_label' => $member['member_label'],
                ];
                if (Schema::hasColumn('natal_checkin_members', 'member_gender')) {
                    $mPayload['member_gender'] = $member['member_gender'];
                }
                NatalCheckinMember::create($mPayload);

                if ($syncToMainAttendance) {
                    $this->syncMainAttendance($member, $eventDate, $nowTime, $renderedPhotoPath, $actor);
                }
            }

            return $checkin->load('members', 'school');
        });
    }

    /**
     * Update an existing Natal check-in (CRUD Update: re-edit photo, frame, text, effect, greeting, or group members).
     */
    public function updateCheckin(NatalCheckin $checkin, array $data, ?User $actor = null): NatalCheckin
    {
        $eventDate = NatalCheckin::getEventDate();
        $eventYear = $checkin->event_year;
        $nowTime = now()->format('H:i:s');

        $rawPhotoPath = $checkin->raw_photo_path;
        $renderedPhotoPath = $checkin->rendered_photo_path;

        if (!empty($data['raw_photo_data'])) {
            $newRaw = $this->storeBase64Image($data['raw_photo_data'], 'raw');
            if ($newRaw) {
                $this->deleteStoredFile($rawPhotoPath);
                $rawPhotoPath = $newRaw;
            }
        }

        if (!empty($data['rendered_photo_data'])) {
            $newRendered = $this->storeBase64Image($data['rendered_photo_data'], 'rendered');
            if ($newRendered) {
                $this->deleteStoredFile($renderedPhotoPath);
                $renderedPhotoPath = $newRendered;
            }
        }

        $resolvedMembers = isset($data['members']) ? $this->resolveMembers($data['members']) : null;
        $syncToMainAttendance = self::isActualEventDay($eventDate);

        return DB::transaction(function () use (
            $checkin,
            $data,
            $rawPhotoPath,
            $renderedPhotoPath,
            $resolvedMembers,
            $eventDate,
            $eventYear,
            $nowTime,
            $actor,
            $syncToMainAttendance
        ) {
            $greetingText = isset($data['greeting_message']) ? trim((string) $data['greeting_message']) : $checkin->greeting_message;
            $frameVal = $data['frame_style'] ?? $checkin->frame_style;
            $filterVal = $data['filter_style'] ?? $checkin->filter_style;
            $poseVal = array_key_exists('pose_tag', $data) ? $data['pose_tag'] : $checkin->pose_tag;
            $cfgVal = $data['editor_config'] ?? $checkin->editor_config ?? [];
            $memberCount = $resolvedMembers ? count($resolvedMembers) : max(1, $checkin->members()->count());

            $updatePayload = [
                'raw_photo_path' => $rawPhotoPath,
                'rendered_photo_path' => $renderedPhotoPath,
                'frame_style' => $frameVal,
                'filter_style' => $filterVal,
                'pose_tag' => $poseVal,
                'editor_config' => $cfgVal,
                'greeting_message' => $greetingText,
            ];

            if (Schema::hasColumn('natal_checkins', 'system_photo_score')) {
                $scores = $this->doorprizeService->evaluateSubmission(
                    (string) $greetingText,
                    (string) $frameVal,
                    (string) $filterVal,
                    $poseVal,
                    is_array($cfgVal) ? $cfgVal : [],
                    $memberCount
                );
                $updatePayload['system_photo_score'] = $scores['system_photo_score'];
                $updatePayload['system_greeting_score'] = $scores['system_greeting_score'];
                $updatePayload['system_analysis_note'] = $scores['system_analysis_note'];
            }

            if ($resolvedMembers !== null && !empty($resolvedMembers)) {
                $updatePayload['checkin_type'] = count($resolvedMembers) > 1 ? 'grup' : 'mandiri';
                $updatePayload['participant_type'] = $resolvedMembers[0]['member_type'] === 'employee' ? 'guru' : 'siswa';
                $updatePayload['school_id'] = $resolvedMembers[0]['school_id'] ?? $checkin->school_id;
                if (Schema::hasColumn('natal_checkins', 'participant_gender')) {
                    $updatePayload['participant_gender'] = $this->resolveGroupGender($resolvedMembers);
                }

                $checkin->members()->delete();
                foreach ($resolvedMembers as $member) {
                    $mPayload = [
                        'natal_checkin_id' => $checkin->id,
                        'event_year' => $eventYear,
                        'member_type' => $member['member_type'],
                        'student_id' => $member['student_id'],
                        'employee_id' => $member['employee_id'],
                        'school_id' => $member['school_id'],
                        'classroom_id' => $member['classroom_id'],
                        'member_name' => $member['member_name'],
                        'member_label' => $member['member_label'],
                    ];
                    if (Schema::hasColumn('natal_checkin_members', 'member_gender')) {
                        $mPayload['member_gender'] = $member['member_gender'];
                    }
                    NatalCheckinMember::create($mPayload);

                    if ($syncToMainAttendance) {
                        $this->syncMainAttendance($member, $eventDate, $nowTime, $renderedPhotoPath, $actor);
                    }
                }
            }

            $checkin->update($updatePayload);

            return $checkin->fresh(['members', 'school']);
        });
    }

    /**
     * Delete a Natal check-in and its stored photo files (CRUD Delete).
     * Note: Main attendance record is preserved safely so attendance audit is never lost accidentally.
     */
    public function deleteCheckin(NatalCheckin $checkin): void
    {
        $raw = $checkin->raw_photo_path;
        $rendered = $checkin->rendered_photo_path;

        DB::transaction(function () use ($checkin) {
            $checkin->members()->delete();
            $checkin->delete();
        });

        $this->deleteStoredFile($raw);
        if ($rendered && $rendered !== $raw) {
            $this->deleteStoredFile($rendered);
        }
    }

    /**
     * Resolve incoming member specs (student_id / employee_id) into clean database records.
     */
    protected function resolveMembers(array $rawMembers): array
    {
        $resolved = [];
        $seen = [];

        foreach ($rawMembers as $item) {
            $type = $item['type'] ?? $item['member_type'] ?? null;
            $id = isset($item['id']) ? (int) $item['id'] : 0;

            if (!$type || $id <= 0) {
                continue;
            }

            $dedupKey = $type . ':' . $id;
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            if ($type === 'student') {
                $student = Student::with(['school', 'currentClassroom'])->find($id);
                if (!$student) {
                    continue;
                }
                // Prefer non-combined regular classroom per PembdaHUB convention
                $regularClass = $student->currentClassroom
                    ->first(fn ($c) => empty($c->is_combined) && ($c->class_type ?? '') !== 'gabungan')
                    ?? $student->currentClassroom->first();

                $classroomId = $regularClass?->id ?? $student->classroom_id;
                $className = $regularClass?->class_name ?? $regularClass?->name ?? '';
                $schoolName = $student->school?->name ?? '';
                $label = trim(implode(' • ', array_filter([$className, $schoolName])));

                $resolved[] = [
                    'member_type' => 'student',
                    'student_id' => $student->id,
                    'employee_id' => null,
                    'school_id' => $student->school_id,
                    'classroom_id' => $classroomId,
                    'member_name' => $student->full_name,
                    'member_gender' => strtoupper(substr((string) ($student->gender ?? 'L'), 0, 1)),
                    'member_label' => $label ?: 'Siswa Pembda',
                ];
            } elseif ($type === 'employee') {
                $employee = Employee::with(['school', 'teacher'])->find($id);
                if (!$employee) {
                    continue;
                }
                $roleLabel = $employee->teacher ? 'Guru' : 'Pegawai';
                $schoolName = $employee->school?->name ?? 'Yayasan Pembda';
                $label = trim($roleLabel . ' • ' . $schoolName);

                $resolved[] = [
                    'member_type' => 'employee',
                    'student_id' => null,
                    'employee_id' => $employee->id,
                    'school_id' => $employee->school_id,
                    'classroom_id' => null,
                    'member_name' => $employee->full_name,
                    'member_gender' => strtoupper(substr((string) ($employee->gender ?? 'L'), 0, 1)),
                    'member_label' => $label,
                ];
            }
        }

        return $resolved;
    }

    protected function resolveGroupGender(array $resolvedMembers): string
    {
        $genders = array_values(array_unique(array_filter(array_column($resolvedMembers, 'member_gender'))));
        if (count($genders) === 1) {
            return $genders[0];
        }
        return count($genders) > 1 ? 'campuran' : 'L';
    }

    /**
     * Auto-sync check-in to PembdaHUB's main attendances / employee_attendances table.
     * ONLY executes on the official event date; pre-event testing is strictly isolated from daily attendance.
     */
    protected function syncMainAttendance(
        array $member,
        string $eventDate,
        string $nowTime,
        ?string $photoPath,
        ?User $actor
    ): void {
        if (!self::isActualEventDay($eventDate)) {
            return;
        }
        $syncDate = $eventDate;

        if ($member['member_type'] === 'student' && !empty($member['student_id'])) {
            $existing = Attendance::where('student_id', $member['student_id'])
                ->whereDate('date', $syncDate)
                ->first();

            $payload = [
                'classroom_id' => $member['classroom_id'],
                'time_in' => $existing?->time_in ?: $nowTime,
                'time_out' => $nowTime,
                'status' => 'hadir',
                'recorded_via' => 'natal_2026',
                'notes' => 'Hadir Perayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias 2026',
                'attachment' => $photoPath ?: $existing?->attachment,
                'attachment_name' => $photoPath ? basename($photoPath) : $existing?->attachment_name,
                'created_by' => $actor?->id ?? $existing?->created_by,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                Attendance::create(array_merge([
                    'student_id' => $member['student_id'],
                    'date' => $syncDate,
                ], $payload));
            }
        } elseif ($member['member_type'] === 'employee' && !empty($member['employee_id'])) {
            $existing = EmployeeAttendance::where('employee_id', $member['employee_id'])
                ->whereDate('date', $syncDate)
                ->first();

            $payload = [
                'school_id' => $member['school_id'],
                'time_in' => $existing?->time_in ?: $nowTime,
                'time_out' => $nowTime,
                'status' => 'hadir',
                'recorded_via' => 'natal_2026',
                'notes' => 'Hadir Perayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias 2026',
                'recorded_by' => $actor?->id ?? $existing?->recorded_by,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                EmployeeAttendance::create(array_merge([
                    'employee_id' => $member['employee_id'],
                    'date' => $syncDate,
                ], $payload));
            }
        }
    }

    /**
     * Decode and save a client-compressed base64 data URI image to storage/app/public/natal_2026/.
     */
    protected function storeBase64Image(?string $dataUri, string $prefix): ?string
    {
        if (empty($dataUri) || !is_string($dataUri)) {
            return null;
        }

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUri, $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]);
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) < 100) {
            return null;
        }

        // Guard against oversized payloads (> 5 MB)
        if (strlen($binary) > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Ukuran foto terlalu besar (maksimal 5 MB).');
        }

        $filename = sprintf('natal_2026/%s_%s_%s.%s', $prefix, now()->format('Ymd_His'), Str::random(8), $ext);
        Storage::disk('public')->put($filename, $binary);

        return $filename;
    }

    protected function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
