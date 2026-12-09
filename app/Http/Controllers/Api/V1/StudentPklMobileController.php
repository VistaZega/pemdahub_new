<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PklGrade;
use App\Models\PklLog;
use App\Models\PklPlacement;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentPklMobileController extends Controller
{
    private const ACTIVE_STATUSES = ['active', 'aktif', 'approved', 'ongoing', 'berjalan'];

    /**
     * Ringkasan penempatan PKL, nilai DUDI, statistik & daftar logbook harian siswa.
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

        $relations = [
            'dudi',
            'teacher.user',
            'grade',
            'logs' => fn ($q) => $q->orderByDesc('log_date')->orderByDesc('id'),
        ];

        $placement = PklPlacement::with($relations)
            ->where('student_id', $student->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->latest('id')
            ->first();

        if (!$placement) {
            $placement = PklPlacement::with($relations)
                ->where('student_id', $student->id)
                ->latest('id')
                ->first();
        }

        $schoolName = (string) ($student->school?->name ?? '');
        $schoolType = strtolower((string) ($student->school?->type ?? ''));
        $isSmk = stripos($schoolName, 'smk') !== false || $schoolType === 'smk';

        $canSubmitLog = $placement !== null
            && in_array(strtolower((string) $placement->status), self::ACTIVE_STATUSES, true);

        $logs = $placement ? $placement->logs : collect();
        $todayDate = now('Asia/Jakarta')->toDateString();

        $todayLogSubmitted = $logs->contains(function (PklLog $log) use ($todayDate) {
            $dateStr = $log->log_date?->toDateString();
            return $dateStr === $todayDate && $log->status !== 'rejected';
        });

        $stats = [
            'total' => $logs->count(),
            'approved' => $logs->where('status', 'approved')->count(),
            'submitted' => $logs->where('status', 'submitted')->count(),
            'rejected' => $logs->where('status', 'rejected')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'is_smk' => $isSmk,
                'can_submit_log' => $canSubmitLog,
                'today_log_submitted' => $todayLogSubmitted,
                'placement' => $placement ? $this->formatPlacement($placement) : null,
                'grade' => $placement?->grade ? $this->formatGrade($placement->grade) : null,
                'stats' => $stats,
                'logs' => $logs->map(fn (PklLog $log) => $this->formatLog($log))->values(),
            ],
        ]);
    }

    /**
     * Simpan atau revisi logbook harian PKL siswa.
     */
    public function storeLog(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $placement = PklPlacement::with('teacher')
            ->where('student_id', $student->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->latest('id')
            ->first();

        if (!$placement) {
            return response()->json([
                'success' => false,
                'message' => 'Penempatan PKL aktif Anda tidak ditemukan.',
            ], 422);
        }

        $validated = $request->validate([
            'log_date' => 'required|date|before_or_equal:today',
            'activity_1' => 'required|string|min:15',
            'activity_2' => 'required|string|min:10',
            'activity_3' => 'required|string|min:15',
            'photo' => 'nullable|image|max:5120',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ], [
            'log_date.before_or_equal' => 'Tanggal logbook tidak boleh melebihi hari ini.',
            'activity_1.required' => 'Kegiatan utama wajib diisi.',
            'activity_1.min' => 'Deskripsi kegiatan utama minimal 15 karakter.',
            'activity_2.required' => 'Alat/bahan/aplikasi wajib diisi.',
            'activity_2.min' => 'Deskripsi alat/bahan/aplikasi minimal 10 karakter.',
            'activity_3.required' => 'Ilmu/keterampilan baru wajib diisi.',
            'activity_3.min' => 'Deskripsi ilmu/keterampilan baru minimal 15 karakter.',
            'photo.image' => 'Lampiran harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $finalActivity = "1. Kegiatan Utama:\n" . trim($validated['activity_1']) . "\n\n"
            . "2. Alat / Bahan / Aplikasi:\n" . trim($validated['activity_2']) . "\n\n"
            . "3. Ilmu / Keterampilan Baru:\n" . trim($validated['activity_3']);

        $existingLog = PklLog::where('pkl_placement_id', $placement->id)
            ->whereDate('log_date', $validated['log_date'])
            ->first();

        if ($existingLog) {
            if ($existingLog->status !== 'rejected') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda sudah mengisi jurnal untuk tanggal tersebut.',
                ], 422);
            }

            $photoPath = $existingLog->photo;
            if ($request->hasFile('photo')) {
                if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $request->file('photo')->store('pkl_proofs', 'public');
            }

            $existingLog->update([
                'activity' => $finalActivity,
                'photo' => $photoPath,
                'latitude' => $validated['latitude'] ?? $existingLog->latitude,
                'longitude' => $validated['longitude'] ?? $existingLog->longitude,
                'status' => 'submitted',
                'mentor_notes' => null,
            ]);

            if ($placement->teacher?->user_id) {
                try {
                    Notification::create([
                        'user_id' => $placement->teacher->user_id,
                        'title' => '📝 Revisi Jurnal PKL Dikirim',
                        'message' => 'Siswa ' . ($student->full_name ?: $request->user()->name)
                            . ' telah mengirimkan revisi logbook PKL untuk tanggal '
                            . Carbon::parse($validated['log_date'])->format('d/m/Y') . '.',
                        'type' => 'info',
                        'related_model' => 'PklLog',
                        'related_id' => $existingLog->id,
                    ]);
                } catch (\Throwable $e) {
                    // Jangan gagalkan simpan jurnal hanya karena notifikasi gagal
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Revisi logbook harian berhasil dikirim dan menunggu verifikasi pembimbing.',
                'data' => $this->formatLog($existingLog->fresh()),
            ]);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('pkl_proofs', 'public');
        }

        $log = PklLog::create([
            'pkl_placement_id' => $placement->id,
            'log_date' => $validated['log_date'],
            'activity' => $finalActivity,
            'photo' => $photoPath,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'status' => 'submitted',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logbook harian berhasil dikirim.',
            'data' => $this->formatLog($log),
        ], 201);
    }

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'classroom', 'major', 'user'])
            ->where('user_id', $user->id)
            ->first();
    }

    private function formatPlacement(PklPlacement $placement): array
    {
        $start = $placement->start_date?->format('d M Y');
        $end = $placement->end_date?->format('d M Y');
        $periodLabel = match (true) {
            $start !== null && $end !== null => "{$start} - {$end}",
            $start !== null => "Mulai {$start}",
            default => 'Periode aktif',
        };

        return [
            'id' => (int) $placement->id,
            'status' => (string) ($placement->status ?? 'active'),
            'company_name' => (string) ($placement->dudi?->name ?? $placement->company_name ?? '-'),
            'company_address' => $placement->dudi?->address ?? $placement->company_address,
            'mentor_name' => $placement->mentor_name,
            'mentor_phone' => $placement->mentor_phone,
            'teacher_name' => (string) ($placement->teacher?->full_name ?? $placement->teacher?->user?->name ?? '-'),
            'shift' => $placement->shift,
            'start_date' => $placement->start_date?->toDateString(),
            'end_date' => $placement->end_date?->toDateString(),
            'period_label' => $periodLabel,
        ];
    }

    private function formatGrade(PklGrade $grade): array
    {
        return [
            'score_discipline' => $grade->score_discipline !== null ? (float) $grade->score_discipline : null,
            'score_teamwork' => $grade->score_teamwork !== null ? (float) $grade->score_teamwork : null,
            'score_technical' => $grade->score_technical !== null ? (float) $grade->score_technical : null,
            'score_safety' => $grade->score_safety !== null ? (float) $grade->score_safety : null,
            'score_average' => $grade->score_average !== null ? (float) $grade->score_average : null,
            'notes' => $grade->notes,
            'submitted_at' => $grade->submitted_at?->format('d M Y'),
        ];
    }

    private function formatLog(PklLog $log): array
    {
        return [
            'id' => (int) $log->id,
            'log_date' => $log->log_date?->toDateString() ?? '',
            'log_date_label' => $log->log_date?->format('d M Y') ?? '-',
            'activity' => (string) ($log->activity ?? ''),
            'photo_url' => $log->photo ? asset('storage/' . $log->photo) : null,
            'latitude' => $log->latitude !== null ? (float) $log->latitude : null,
            'longitude' => $log->longitude !== null ? (float) $log->longitude : null,
            'status' => (string) ($log->status ?? 'submitted'),
            'mentor_notes' => $log->mentor_notes,
            'approved_at' => $log->approved_at?->format('d M Y H:i'),
        ];
    }
}
