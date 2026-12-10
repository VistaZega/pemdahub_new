<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinalProject;
use App\Models\FinalProjectAiAnalysis;
use App\Models\FinalProjectFormat;
use App\Models\FinalProjectLog;
use App\Models\FinalProjectMember;
use App\Models\ReputationLog;
use App\Models\Student;
use App\Services\FinalProjectSimilarityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentFinalProjectMobileController extends Controller
{
    public function __construct(
        protected FinalProjectSimilarityService $similarityService
    ) {
    }

    /**
     * Ringkasan Tugas Akhir (Penelitian Ilmiah SMA / Proyek Akhir SMK).
     */
    public function overview(Request $request): JsonResponse
    {
        $ctx = $this->resolveStudentAndEligibility($request);
        if (!$ctx['student']) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        /** @var Student $student */
        $student = $ctx['student'];
        $classroom = $ctx['classroom'];
        $schoolType = $ctx['school_type'];
        $projectLabel = $schoolType === 'SMK' ? 'Proyek Akhir (SMK)' : 'Penelitian Ilmiah (SMA)';

        if (!$ctx['eligible']) {
            return response()->json([
                'success' => true,
                'data' => [
                    'eligible' => false,
                    'ineligible_reason' => $ctx['ineligible_reason'],
                    'school_type' => $schoolType,
                    'project_label' => $projectLabel,
                    'detected_major' => null,
                    'can_submit_log' => false,
                    'has_pending_log' => false,
                    'can_revise' => false,
                    'project' => null,
                    'logs' => [],
                    'formats' => [],
                    'available_classmates' => [],
                ],
            ]);
        }

        $project = $student->currentFinalProject();
        $formats = FinalProjectFormat::where('school_id', $student->school_id)->get();
        $detectedMajor = FinalProjectSimilarityService::resolveStudentMajorCode($student);

        $availableClassmates = collect();
        $logs = collect();
        $canSubmitLog = false;
        $hasPendingLog = false;
        $canRevise = false;

        if ($project) {
            $project->load([
                'advisor.user',
                'examiner.user',
                'examiner2.user',
                'members.student.currentClassroom',
                'latestAiAnalysis',
            ]);
            $logs = $project->logs()->orderByDesc('log_date')->orderByDesc('id')->get();
            $canSubmitLog = in_array($project->status, ['approved', 'in_progress', 'ready_for_exam'], true);
            $hasPendingLog = $logs->contains(
                fn (FinalProjectLog $l) => $l->stage === $project->current_stage && $l->status === 'submitted'
            );
            $canRevise = in_array($project->status, [
                FinalProject::STATUS_DRAFT,
                FinalProject::STATUS_REVISION,
                FinalProject::STATUS_REJECTED,
            ], true);
        } else {
            if ($schoolType === 'SMK') {
                $availableClassmates = Student::with(['currentClassroom', 'major'])
                    ->where('school_id', $student->school_id)
                    ->where('id', '!=', $student->id)
                    ->whereDoesntHave('finalProjectMemberships')
                    ->whereHas('studentClasses', function ($q) use ($classroom) {
                        $q->where('academic_year_id', $classroom->academic_year_id)
                            ->where('status', 'aktif');
                    })
                    ->orderBy('full_name')
                    ->limit(200)
                    ->get();
            } else {
                $availableClassmates = $classroom->students()
                    ->with(['currentClassroom', 'major'])
                    ->where('students.id', '!=', $student->id)
                    ->whereDoesntHave('finalProjectMemberships')
                    ->orderBy('full_name')
                    ->limit(200)
                    ->get();
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'eligible' => true,
                'ineligible_reason' => null,
                'school_type' => $schoolType,
                'project_label' => $projectLabel,
                'detected_major' => $detectedMajor,
                'can_submit_log' => $canSubmitLog,
                'has_pending_log' => $hasPendingLog,
                'can_revise' => $canRevise,
                'project' => $project ? $this->formatProject($project) : null,
                'logs' => $logs->map(fn (FinalProjectLog $l) => $this->formatLog($l))->values(),
                'formats' => $formats->map(fn (FinalProjectFormat $f) => [
                    'id' => (int) $f->id,
                    'title' => (string) $f->title,
                    'description' => $f->description,
                    'file_url' => $f->file_path ? asset('storage/' . $f->file_path) : null,
                ])->values(),
                'available_classmates' => $availableClassmates->map(function (Student $s) {
                    $cls = $s->currentClassroom()->first() ?? $s->classroom;
                    return [
                        'id' => (int) $s->id,
                        'full_name' => (string) $s->full_name,
                        'classroom_name' => (string) ($cls?->name ?? ''),
                        'major_name' => (string) ($s->major?->name ?? ''),
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Ajukan judul Penelitian Ilmiah (SMA) atau Proyek Akhir (SMK).
     */
    public function propose(Request $request): JsonResponse
    {
        $ctx = $this->resolveStudentAndEligibility($request);
        if (!$ctx['student']) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }
        if (!$ctx['eligible']) {
            return response()->json([
                'success' => false,
                'message' => $ctx['ineligible_reason'] ?? 'Anda belum memenuhi syarat Tugas Akhir.',
            ], 403);
        }

        /** @var Student $student */
        $student = $ctx['student'];
        $classroom = $ctx['classroom'];
        $schoolType = $ctx['school_type'];

        if ($student->currentFinalProject()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah bergabung dalam kelompok Tugas Akhir.',
            ], 422);
        }

        if ($schoolType === 'SMA') {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'abstract' => 'required|string',
                'member_ids' => 'nullable|array',
                'member_ids.*' => 'exists:students,id',
            ]);

            DB::beginTransaction();
            try {
                $project = FinalProject::create([
                    'student_id' => $student->id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'type' => 'penelitian_ilmiah',
                    'grade_level' => (int) $classroom->grade_level,
                    'title' => $validated['title'],
                    'abstract' => $validated['abstract'],
                    'status' => FinalProject::STATUS_PENDING,
                ]);

                FinalProjectMember::create([
                    'final_project_id' => $project->id,
                    'student_id' => $student->id,
                    'role' => 'leader',
                ]);

                if (!empty($validated['member_ids'])) {
                    foreach ($validated['member_ids'] as $memberId) {
                        $member = Student::find($memberId);
                        if ($member && $member->currentClassroom()->first()?->id === $classroom->id && !$member->currentFinalProject()) {
                            FinalProjectMember::create([
                                'final_project_id' => $project->id,
                                'student_id' => $memberId,
                                'role' => 'member',
                            ]);
                        }
                    }
                }

                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Usulan kelompok berhasil diajukan. Menunggu persetujuan admin.',
                ], 201);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengajukan judul: ' . $e->getMessage(),
                ], 500);
            }
        }

        // SMK: Proyek Akhir Kompetensi (3-5 anggota + Analisis AI)
        $validated = $request->validate([
            'group_name' => 'required|string|max:150',
            'major_code' => 'required|string|in:TKR,TSM,DPIB,TE,TJKT',
            'title' => 'required|string|max:255',
            'background_problem' => 'required|string',
            'product_idea' => 'required|string',
            'abstract' => 'nullable|string',
            'functions_benefits' => 'required|string',
            'working_mechanism' => 'required|string',
            'technology_materials' => 'required|string',
            'innovation_advantages' => 'nullable|string',
            'member_ids' => 'required|array|min:2|max:4',
            'member_ids.*' => 'exists:students,id',
            'submit_action' => 'nullable|in:draft,submit',
        ], [
            'member_ids.required' => 'Pilih 2 hingga 4 anggota kelompok (total 3-5 siswa bersama ketua).',
            'member_ids.min' => 'Kelompok minimal terdiri dari 3 siswa (ketua + minimal 2 anggota).',
            'member_ids.max' => 'Kelompok maksimal terdiri dari 5 siswa (ketua + maksimal 4 anggota).',
        ]);

        $submitAction = $validated['submit_action'] ?? 'submit';

        DB::beginTransaction();
        try {
            $project = FinalProject::create([
                'student_id' => $student->id,
                'academic_year_id' => $classroom->academic_year_id,
                'type' => 'project_akhir',
                'group_name' => $validated['group_name'],
                'major_code' => $validated['major_code'],
                'grade_level' => (int) $classroom->grade_level,
                'title' => $validated['title'],
                'abstract' => ($validated['abstract'] ?? null) ?: $validated['product_idea'],
                'background_problem' => $validated['background_problem'],
                'product_idea' => $validated['product_idea'],
                'functions_benefits' => $validated['functions_benefits'],
                'working_mechanism' => $validated['working_mechanism'],
                'technology_materials' => $validated['technology_materials'],
                'innovation_advantages' => $validated['innovation_advantages'] ?? null,
                'status' => $submitAction === 'draft' ? FinalProject::STATUS_DRAFT : FinalProject::STATUS_SUBMITTED,
            ]);

            FinalProjectMember::create([
                'final_project_id' => $project->id,
                'student_id' => $student->id,
                'role' => 'leader',
            ]);

            foreach ($validated['member_ids'] as $memberId) {
                if ((int) $memberId === (int) $student->id) {
                    continue;
                }
                $member = Student::find($memberId);
                if ($member && $member->school_id === $student->school_id && !$member->currentFinalProject()) {
                    FinalProjectMember::create([
                        'final_project_id' => $project->id,
                        'student_id' => $memberId,
                        'role' => 'member',
                    ]);
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan pengajuan proyek: ' . $e->getMessage(),
            ], 500);
        }

        if ($submitAction === 'draft') {
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan disimpan sebagai Draft.',
            ], 201);
        }

        try {
            $analysis = $this->similarityService->analyze($project);
            $msg = 'Analisis AI selesai (Tingkat kesamaan: ' . number_format((float) $analysis->overall_similarity, 0) . '% — ' . $analysis->decision_label . ').';
        } catch (\Throwable $e) {
            $msg = 'Pengajuan berhasil dikirim.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
        ], 201);
    }

    /**
     * Revisi pengajuan Tugas Akhir (Draft / Revisi / Ditolak).
     */
    public function revise(Request $request): JsonResponse
    {
        $ctx = $this->resolveStudentAndEligibility($request);
        if (!$ctx['student']) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }
        if (!$ctx['eligible']) {
            return response()->json([
                'success' => false,
                'message' => $ctx['ineligible_reason'] ?? 'Anda belum memenuhi syarat Tugas Akhir.',
            ], 403);
        }

        /** @var Student $student */
        $student = $ctx['student'];
        $project = $student->currentFinalProject();

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Kelompok Tugas Akhir tidak ditemukan.',
            ], 404);
        }

        if (!in_array($project->status, [
            FinalProject::STATUS_DRAFT,
            FinalProject::STATUS_REVISION,
            FinalProject::STATUS_REJECTED,
        ], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan dengan status saat ini tidak dapat direvisi.',
            ], 422);
        }

        if ($ctx['school_type'] === 'SMA') {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'abstract' => 'required|string',
            ]);

            $project->update([
                'title' => $validated['title'],
                'abstract' => $validated['abstract'],
                'status' => FinalProject::STATUS_PENDING,
                'rejection_reason' => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Revisi usulan penelitian berhasil dikirim dan menunggu persetujuan admin.',
            ]);
        }

        $validated = $request->validate([
            'group_name' => 'required|string|max:150',
            'major_code' => 'required|string|in:TKR,TSM,DPIB,TE,TJKT',
            'title' => 'required|string|max:255',
            'background_problem' => 'required|string',
            'product_idea' => 'required|string',
            'abstract' => 'nullable|string',
            'functions_benefits' => 'required|string',
            'working_mechanism' => 'required|string',
            'technology_materials' => 'required|string',
            'innovation_advantages' => 'nullable|string',
            'submit_action' => 'nullable|in:draft,submit',
        ]);

        $submitAction = $validated['submit_action'] ?? 'submit';

        $project->update([
            'group_name' => $validated['group_name'],
            'major_code' => $validated['major_code'],
            'title' => $validated['title'],
            'abstract' => ($validated['abstract'] ?? null) ?: $validated['product_idea'],
            'background_problem' => $validated['background_problem'],
            'product_idea' => $validated['product_idea'],
            'functions_benefits' => $validated['functions_benefits'],
            'working_mechanism' => $validated['working_mechanism'],
            'technology_materials' => $validated['technology_materials'],
            'innovation_advantages' => $validated['innovation_advantages'] ?? null,
            'status' => $submitAction === 'draft' ? FinalProject::STATUS_DRAFT : FinalProject::STATUS_SUBMITTED,
        ]);

        if ($submitAction === 'draft') {
            return response()->json([
                'success' => true,
                'message' => 'Perubahan pengajuan disimpan sebagai Draft.',
            ]);
        }

        try {
            $analysis = $this->similarityService->analyze($project);
            $msg = 'Revisi dikirim & dianalisis ulang oleh AI (Kesamaan: ' . number_format((float) $analysis->overall_similarity, 0) . '% — ' . $analysis->decision_label . ').';
        } catch (\Throwable $e) {
            $msg = 'Revisi pengajuan berhasil dikirim.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
        ]);
    }

    /**
     * Simpan logbook bimbingan Tugas Akhir.
     */
    public function storeLog(Request $request): JsonResponse
    {
        $ctx = $this->resolveStudentAndEligibility($request);
        if (!$ctx['student']) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }
        if (!$ctx['eligible']) {
            return response()->json([
                'success' => false,
                'message' => $ctx['ineligible_reason'] ?? 'Anda belum memenuhi syarat Tugas Akhir.',
            ], 403);
        }

        /** @var Student $student */
        $student = $ctx['student'];
        $project = $student->currentFinalProject();

        if (!$project) {
            return response()->json([
                'success' => false,
                'message' => 'Kelompok Tugas Akhir tidak ditemukan.',
            ], 404);
        }

        if (!in_array($project->status, ['approved', 'in_progress', 'ready_for_exam'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum dapat mengisi logbook bimbingan pada status pengajuan saat ini.',
            ], 422);
        }

        $validated = $request->validate([
            'log_date' => 'required|date|before_or_equal:today',
            'stage' => 'required|string|in:bab1,bab2,bab3,bab4,bab5,sidang',
            'activity' => 'required|string',
            'documentation_file' => 'nullable|file|mimes:pdf,doc,docx,zip,png,jpg,jpeg|max:5120',
        ]);

        if ($validated['stage'] !== $project->current_stage) {
            $stages = FinalProject::getStages();
            $activeStageName = $stages[$project->current_stage]['name'] ?? $project->current_stage;
            return response()->json([
                'success' => false,
                'message' => 'Anda hanya dapat mengirim kemajuan untuk tahapan aktif saat ini: ' . $activeStageName,
            ], 422);
        }

        $hasPendingLog = FinalProjectLog::where('final_project_id', $project->id)
            ->where('stage', $project->current_stage)
            ->where('status', 'submitted')
            ->exists();

        if ($hasPendingLog) {
            return response()->json([
                'success' => false,
                'message' => 'Masih ada bimbingan yang menunggu tinjauan pembimbing pada bab ini.',
            ], 422);
        }

        $filePath = null;
        if ($request->hasFile('documentation_file')) {
            $filePath = $request->file('documentation_file')->store('final_project_docs', 'public');
        }

        $log = FinalProjectLog::create([
            'final_project_id' => $project->id,
            'log_date' => $validated['log_date'],
            'stage' => $validated['stage'],
            'activity' => $validated['activity'],
            'documentation_file' => $filePath,
            'status' => 'submitted',
        ]);

        try {
            $members = $project->members()->with('student')->get();
            if ($members->isEmpty() && $project->student && $project->student->user_id) {
                ReputationLog::log(
                    $project->student->user_id,
                    10,
                    'final_project',
                    'Logbook Kelompok Tugas Akhir diisi oleh ' . $student->full_name . ' (' . $validated['log_date'] . ')',
                    $log
                );
            } else {
                foreach ($members as $member) {
                    if ($member->student && $member->student->user_id) {
                        ReputationLog::log(
                            $member->student->user_id,
                            10,
                            'final_project',
                            'Logbook Kelompok Tugas Akhir diisi oleh ' . $student->full_name . ' (' . $validated['log_date'] . ')',
                            $log
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error log reputasi
        }

        if ($project->status === 'approved') {
            $project->update(['status' => 'in_progress']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logbook bimbingan berhasil dikirim (+10 Poin Reputasi).',
            'data' => $this->formatLog($log),
        ], 201);
    }

    /**
     * Bank arsip proyek/penelitian terdahulu untuk referensi judul siswa.
     */
    public function archive(Request $request): JsonResponse
    {
        $ctx = $this->resolveStudentAndEligibility($request);
        if (!$ctx['student']) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $projectType = $ctx['school_type'] === 'SMA' ? 'penelitian_ilmiah' : 'project_akhir';

        $query = FinalProject::with(['academicYear', 'student.school'])
            ->where('type', $projectType)
            ->whereIn('status', [
                FinalProject::STATUS_APPROVED,
                FinalProject::STATUS_IN_PROGRESS,
                FinalProject::STATUS_READY_FOR_EXAM,
                FinalProject::STATUS_COMPLETED,
            ]);

        if ($request->filled('major_code')) {
            $query->where('major_code', $request->query('major_code'));
        }

        if ($request->filled('search')) {
            $search = (string) $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('product_idea', 'like', "%{$search}%")
                    ->orWhere('abstract', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%");
            });
        }

        $statusLabels = FinalProject::getStatusLabels();
        $items = $query->latest('id')->limit(30)->get()->map(function (FinalProject $p) use ($statusLabels) {
            return [
                'id' => (int) $p->id,
                'registration_number' => $p->registration_number,
                'title' => (string) $p->title,
                'major_code' => $p->major_code,
                'academic_year' => $p->academicYear?->year,
                'abstract' => $p->abstract,
                'product_idea' => $p->product_idea,
                'status_label' => $statusLabels[$p->status] ?? ucfirst((string) $p->status),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    private function resolveStudentAndEligibility(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return [
                'student' => null,
                'classroom' => null,
                'school_type' => '',
                'eligible' => false,
                'ineligible_reason' => 'Pengguna tidak terautentikasi.',
            ];
        }

        $student = Student::with(['school', 'classroom', 'major', 'user'])
            ->where('user_id', $user->id)
            ->first();

        if (!$student) {
            return [
                'student' => null,
                'classroom' => null,
                'school_type' => '',
                'eligible' => false,
                'ineligible_reason' => 'Data siswa tidak ditemukan.',
            ];
        }

        $classroom = $student->currentClassroom()->first() ?? $student->classroom;
        $schoolType = strtoupper((string) ($student->school?->type ?? ''));
        if ($schoolType === '') {
            $sName = strtolower((string) ($student->school?->name ?? ''));
            if (str_contains($sName, 'smk')) {
                $schoolType = 'SMK';
            } elseif (str_contains($sName, 'sma')) {
                $schoolType = 'SMA';
            }
        }

        if (!$classroom || !in_array($schoolType, ['SMA', 'SMK'], true)) {
            return [
                'student' => $student,
                'classroom' => $classroom,
                'school_type' => $schoolType,
                'eligible' => false,
                'ineligible_reason' => 'Menu Tugas Akhir khusus untuk siswa aktif SMA Kelas XII atau SMK.',
            ];
        }

        if ($schoolType === 'SMA' && (int) $classroom->grade_level !== 12) {
            return [
                'student' => $student,
                'classroom' => $classroom,
                'school_type' => $schoolType,
                'eligible' => false,
                'ineligible_reason' => 'Penelitian Ilmiah SMA dibuka khusus untuk siswa Kelas XII.',
            ];
        }

        if ($schoolType === 'SMK' && !in_array((int) $classroom->grade_level, [10, 11, 12], true)) {
            return [
                'student' => $student,
                'classroom' => $classroom,
                'school_type' => $schoolType,
                'eligible' => false,
                'ineligible_reason' => 'Proyek Akhir SMK hanya untuk siswa aktif SMK.',
            ];
        }

        return [
            'student' => $student,
            'classroom' => $classroom,
            'school_type' => $schoolType,
            'eligible' => true,
            'ineligible_reason' => null,
        ];
    }

    private function formatProject(FinalProject $p): array
    {
        $statusLabels = FinalProject::getStatusLabels();
        $stagesMap = FinalProject::getStages();
        $stageKeys = array_keys($stagesMap);
        $currentIndex = array_search($p->current_stage, $stageKeys, true);

        $stages = [];
        foreach ($stagesMap as $key => $info) {
            $idx = array_search($key, $stageKeys, true);
            $isCurrent = $key === $p->current_stage;
            $isDone = $currentIndex !== false && $idx !== false && $idx < $currentIndex;
            if ($p->current_stage === FinalProject::STAGE_COMPLETED && $key === FinalProject::STAGE_COMPLETED) {
                $isDone = true;
            }
            $stages[] = [
                'key' => $key,
                'label' => (string) $info['label'],
                'name' => (string) $info['name'],
                'description' => (string) $info['description'],
                'is_current' => $isCurrent,
                'is_done' => $isDone,
            ];
        }

        $ai = $p->latestAiAnalysis;

        return [
            'id' => (int) $p->id,
            'registration_number' => $p->registration_number,
            'type' => (string) $p->type,
            'group_name' => $p->group_name,
            'major_code' => $p->major_code,
            'grade_level' => $p->grade_level !== null ? (int) $p->grade_level : null,
            'title' => (string) $p->title,
            'abstract' => $p->abstract,
            'background_problem' => $p->background_problem,
            'product_idea' => $p->product_idea,
            'functions_benefits' => $p->functions_benefits,
            'working_mechanism' => $p->working_mechanism,
            'technology_materials' => $p->technology_materials,
            'innovation_advantages' => $p->innovation_advantages,
            'status' => (string) $p->status,
            'status_label' => $statusLabels[$p->status] ?? ucfirst((string) $p->status),
            'current_stage' => (string) ($p->current_stage ?? 'proposal'),
            'current_stage_name' => (string) $p->current_stage_name,
            'rejection_reason' => $p->rejection_reason,
            'advisor_name' => $p->advisor?->full_name ?? $p->advisor?->user?->name,
            'examiner_name' => $p->examiner?->full_name ?? $p->examiner?->user?->name,
            'examiner2_name' => $p->examiner2?->full_name ?? $p->examiner2?->user?->name,
            'exam_date_label' => $p->exam_date?->format('d M Y, H:i'),
            'exam_location' => $p->exam_location,
            'grade' => $p->grade !== null ? (float) $p->grade : null,
            'grade_notes' => $p->grade_notes,
            'stages' => $stages,
            'members' => $p->members->map(function (FinalProjectMember $m) {
                $cls = $m->student?->currentClassroom()->first() ?? $m->student?->classroom;
                return [
                    'id' => (int) $m->student_id,
                    'full_name' => (string) ($m->student?->full_name ?? '-'),
                    'classroom_name' => (string) ($cls?->name ?? ''),
                    'role' => (string) ($m->role ?? 'member'),
                ];
            })->values(),
            'latest_ai_analysis' => $ai ? [
                'overall_similarity' => (float) $ai->overall_similarity,
                'decision_tier' => (string) $ai->decision_tier,
                'decision_label' => (string) $ai->decision_label,
                'ai_recommendation' => $ai->ai_recommendation,
                'analyzed_at' => $ai->analyzed_at?->format('d M Y, H:i'),
            ] : null,
        ];
    }

    private function formatLog(FinalProjectLog $l): array
    {
        $stagesMap = FinalProject::getStages();
        return [
            'id' => (int) $l->id,
            'log_date' => $l->log_date?->toDateString() ?? '',
            'log_date_label' => $l->log_date?->format('d M Y') ?? '-',
            'stage' => (string) $l->stage,
            'stage_label' => (string) ($stagesMap[$l->stage]['label'] ?? strtoupper((string) $l->stage)),
            'activity' => (string) $l->activity,
            'documentation_url' => $l->documentation_file ? asset('storage/' . $l->documentation_file) : null,
            'status' => (string) ($l->status ?? 'submitted'),
            'advisor_feedback' => $l->advisor_feedback,
        ];
    }
}
