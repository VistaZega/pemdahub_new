<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ReputationLog;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentCounselingRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentCounselingMobileController extends Controller
{
    /**
     * Ringkasan poin reputasi, prestasi siswa & catatan konseling BK.
     */
    public function overview(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $counselingRecords = $student->counselingRecords()
            ->where(function ($query) {
                $query->where('is_confidential', false)
                    ->orWhere('record_type', 'penghargaan');
            })
            ->with(['counselor'])
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->get();

        $achievements = StudentAchievement::where('student_id', $student->id)
            ->with(['academicYear', 'verifiedBy'])
            ->orderByDesc('achievement_date')
            ->orderByDesc('id')
            ->get();

        $reputation = $student->user?->reputation;
        $stats = [
            'total_achievements' => $achievements->count(),
            'verified_count' => $achievements->where('status', 'verified')->count(),
            'pending_count' => $achievements->where('status', 'pending')->count(),
            'rejected_count' => $achievements->where('status', 'rejected')->count(),
            'reputation_points' => (int) ($reputation?->total_points ?? 0),
            'level_name' => (string) ($reputation?->level_name ?? 'Newbie'),
            'counseling_count' => $counselingRecords->where('record_type', '!=', 'penghargaan')->count(),
            'awards_count' => $counselingRecords->where('record_type', 'penghargaan')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'achievements' => $achievements->map(fn (StudentAchievement $a) => $this->formatAchievement($a))->values(),
                'counseling_records' => $counselingRecords->map(fn (StudentCounselingRecord $r) => $this->formatCounselingRecord($r))->values(),
            ],
        ]);
    }

    /**
     * Unggah prestasi mandiri oleh siswa.
     */
    public function storeAchievement(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:academic,sport,art,competition,other',
            'level' => 'required|in:school,district,city,province,national,international',
            'rank' => 'nullable|in:winner,runner_up,third_place,participant',
            'achievement_date' => 'required|date|before_or_equal:today',
            'description' => 'nullable|string|max:1000',
            'certificate_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'title.required' => 'Nama prestasi atau kejuaraan wajib diisi.',
            'type.required' => 'Kategori/bidang prestasi wajib dipilih.',
            'level.required' => 'Tingkat kejuaraan wajib dipilih.',
            'achievement_date.required' => 'Tanggal perolehan prestasi wajib diisi.',
            'achievement_date.before_or_equal' => 'Tanggal perolehan tidak boleh melebihi hari ini.',
            'certificate_file.required' => 'Dokumen bukti/sertifikat/piagam wajib diunggah.',
            'certificate_file.mimes' => 'Format dokumen harus berupa PDF, JPG, JPEG, atau PNG.',
            'certificate_file.max' => 'Ukuran file dokumen bukti maksimal 10MB.',
        ]);

        $certificatePath = $request->file('certificate_file')->store('achievements', 'public');

        $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::latest()->first();
        $points = StudentAchievement::calculatePoints($validated['level'], $validated['rank'] ?? null);

        $achievement = StudentAchievement::create([
            'student_id' => $student->id,
            'academic_year_id' => $activeYear?->id,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'level' => $validated['level'],
            'rank' => !empty($validated['rank']) ? $validated['rank'] : null,
            'achievement_date' => $validated['achievement_date'],
            'description' => $validated['description'] ?? null,
            'certificate_file' => $certificatePath,
            'status' => 'pending',
            'points' => $points,
            'created_by' => $request->user()->id,
        ]);

        try {
            if ($student->user_id) {
                ReputationLog::log(
                    $student->user_id,
                    $points,
                    'achievement',
                    "Penghargaan Prestasi: {$achievement->title} (" . strtoupper((string) $achievement->level_label) . ')',
                    $achievement
                );
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan simpan prestasi jika pencatatan reputasi terkendala
        }

        $achievement->load(['academicYear', 'verifiedBy']);

        return response()->json([
            'success' => true,
            'message' => "Prestasi '{$achievement->title}' berhasil diunggah! Poin reputasi (+{$points} Poin) aktif dan menunggu verifikasi Wali Kelas.",
            'data' => $this->formatAchievement($achievement),
        ], 201);
    }

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'classroom', 'major', 'user.reputation'])
            ->where('user_id', $user->id)
            ->first();
    }

    private function formatAchievement(StudentAchievement $a): array
    {
        return [
            'id' => (int) $a->id,
            'title' => (string) $a->title,
            'type' => (string) $a->type,
            'type_label' => (string) $a->type_label,
            'level' => (string) $a->level,
            'level_label' => (string) $a->level_label,
            'rank' => $a->rank,
            'rank_label' => (string) $a->rank_label,
            'achievement_date' => $a->achievement_date?->toDateString() ?? '',
            'date_label' => $a->achievement_date?->format('d M Y') ?? '-',
            'description' => $a->description,
            'certificate_url' => $a->certificate_file ? asset('storage/' . $a->certificate_file) : null,
            'status' => (string) ($a->status ?? 'pending'),
            'status_label' => (string) $a->status_label,
            'points' => (int) ($a->points ?? 0),
            'verification_notes' => $a->verification_notes,
            'verified_by_name' => $a->verifiedBy?->name,
            'academic_year' => $a->academicYear?->year,
        ];
    }

    private function formatCounselingRecord(StudentCounselingRecord $r): array
    {
        return [
            'id' => (int) $r->id,
            'record_type' => (string) ($r->record_type ?? 'pembinaan'),
            'category' => (string) ($r->category ?? 'lainnya'),
            'severity' => (string) ($r->severity ?? 'ringan'),
            'title' => (string) ($r->title ?? 'Catatan BK'),
            'description' => $r->description,
            'action_taken' => $r->action_taken,
            'sanction' => $r->sanction,
            'result' => $r->result,
            'follow_up' => $r->follow_up,
            'incident_date' => $r->incident_date?->toDateString() ?? '',
            'incident_date_label' => $r->incident_date?->format('d M Y') ?? '-',
            'status' => (string) ($r->status ?? 'open'),
            'counselor_name' => (string) ($r->counselor?->name ?? 'Guru BK'),
            'competition_name' => $r->competition_name,
            'organizer' => $r->organizer,
            'ranking' => $r->ranking,
            'achievement_level' => $r->achievement_level,
        ];
    }
}
