<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\FinalProject;
use App\Models\FinalProjectFormat;
use App\Models\FinalProjectLog;
use App\Models\FinalProjectMember;
use App\Models\Student;
use App\Services\FinalProjectSimilarityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinalProjectStudentController extends Controller
{
    public function __construct(protected FinalProjectSimilarityService $similarityService)
    {
    }

    private function getStudentAndClassroom()
    {
        $user = Auth::user();
        $student = $user->student;
        if (!$student) {
            abort(403, 'Akses khusus siswa.');
        }

        $classroom = $student->currentClassroom()->first();
        $schoolType = strtoupper($student->school->type ?? '');

        if (!$classroom || !in_array($schoolType, ['SMA', 'SMK'])) {
            abort(403, 'Hanya untuk siswa SMA atau SMK.');
        }

        // SMA tetap khusus Kelas XII; SMK dibuka untuk semua tingkat (X, XI, XII)
        if ($schoolType === 'SMA' && (int) $classroom->grade_level !== 12) {
            abort(403, 'Hanya untuk siswa Kelas XII SMA.');
        }

        if ($schoolType === 'SMK' && !in_array((int) $classroom->grade_level, [10, 11, 12], true)) {
            abort(403, 'Hanya untuk siswa aktif SMK.');
        }

        return [$student, $classroom];
    }

    public function index()
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $project = $student->currentFinalProject();
        $formats = FinalProjectFormat::where('school_id', $student->school_id)->get();
        $detectedMajor = FinalProjectSimilarityService::resolveStudentMajorCode($student);

        if (!$project) {
            $schoolType = strtoupper($student->school->type ?? '');

            if ($schoolType === 'SMK') {
                // Siswa SMK bisa membentuk kelompok 3-5 orang (bisa lintas kelas di sekolah yang sama)
                $classmates = Student::with(['currentClassroom', 'major'])
                    ->where('school_id', $student->school_id)
                    ->where('id', '!=', $student->id)
                    ->whereDoesntHave('finalProjectMemberships')
                    ->whereHas('studentClasses', function ($q) use ($classroom) {
                        $q->where('academic_year_id', $classroom->academic_year_id)
                            ->where('status', 'aktif');
                    })
                    ->orderBy('full_name')
                    ->get();
            } else {
                // SMA: teman sekelas yang belum memiliki kelompok
                $classmates = $classroom->students()
                    ->where('students.id', '!=', $student->id)
                    ->whereDoesntHave('finalProjectMemberships')
                    ->orderBy('full_name')
                    ->get();
            }

            return view('siswa.final_projects.propose', compact('student', 'classroom', 'formats', 'classmates', 'detectedMajor'));
        }

        $project->load(['advisor.user', 'examiner.user', 'examiner2.user', 'members.student.currentClassroom', 'latestAiAnalysis', 'aiAnalyses']);
        $logs = $project->logs()->orderByDesc('log_date')->get();

        return view('siswa.final_projects.index', compact('student', 'classroom', 'project', 'logs', 'formats', 'detectedMajor'));
    }

    public function propose(Request $request)
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        if ($student->currentFinalProject()) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Anda sudah bergabung dalam kelompok Tugas Akhir.');
        }

        $schoolType = strtoupper($student->school->type ?? '');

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
                return redirect()->route('siswa.final-project.index')->with('success', 'Usulan kelompok berhasil diajukan. Menunggu persetujuan admin.');
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Gagal mengajukan judul: ' . $e->getMessage())->withInput();
            }
        }

        // Alur Baru SMKS Pembda: Pengajuan Proyek Akhir Kompetensi (Kelas X, XI, XII | 3-5 anggota | Analisis AI)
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
            'member_ids' => 'required|array|min:2|max:4', // Ketua + 2..4 anggota = 3..5 orang
            'member_ids.*' => 'exists:students,id',
            'submit_action' => 'nullable|in:draft,submit',
        ], [
            'member_ids.required' => 'Pilih 2 hingga 4 anggota kelompok (total 3–5 siswa bersama ketua).',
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
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan pengajuan proyek: ' . $e->getMessage())->withInput();
        }

        if ($submitAction === 'draft') {
            return redirect()->route('siswa.final-project.index')->with('success', 'Pengajuan disimpan sebagai Draft.');
        }

        $analysis = $this->similarityService->analyze($project);

        return redirect()->route('siswa.final-project.index')->with(
            'success',
            'Analisis AI selesai (Tingkat kesamaan: ' . number_format((float) $analysis->overall_similarity, 0) . '% — ' . $analysis->decision_label . ').'
        );
    }

    /**
     * Revisi atau kirim ulang pengajuan Proyek Akhir SMK (dari status draft, revision, atau rejected).
     */
    public function revise(Request $request)
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $project = $student->currentFinalProject();
        if (!$project) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Kelompok Proyek Akhir tidak ditemukan.');
        }

        if (!in_array($project->status, [FinalProject::STATUS_DRAFT, FinalProject::STATUS_REVISION, FinalProject::STATUS_REJECTED], true)) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Pengajuan dengan status saat ini tidak dapat direvisi.');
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
            return redirect()->route('siswa.final-project.index')->with('success', 'Perubahan pengajuan disimpan sebagai Draft.');
        }

        $analysis = $this->similarityService->analyze($project);

        return redirect()->route('siswa.final-project.index')->with(
            'success',
            'Revisi dikirim & dianalisis ulang oleh AI (Kesamaan: ' . number_format((float) $analysis->overall_similarity, 0) . '% — ' . $analysis->decision_label . ').'
        );
    }

    /**
     * Bank Proyek Terdahulu untuk referensi siswa sebelum mengajukan judul.
     */
    public function archive(Request $request)
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $query = FinalProject::with(['academicYear', 'student.school'])
            ->where('type', $student->school->type === 'SMA' ? 'penelitian_ilmiah' : 'project_akhir')
            ->whereIn('status', [
                FinalProject::STATUS_APPROVED,
                FinalProject::STATUS_IN_PROGRESS,
                FinalProject::STATUS_READY_FOR_EXAM,
                FinalProject::STATUS_COMPLETED,
            ]);

        if ($request->filled('major_code')) {
            $query->where('major_code', $request->major_code);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('product_idea', 'like', "%{$search}%")
                    ->orWhere('abstract', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%");
            });
        }

        $archivedProjects = $query->latest('id')->paginate(12)->withQueryString();

        return view('siswa.final_projects.archive', compact('student', 'classroom', 'archivedProjects'));
    }

    /**
     * Unduh Lembar Persetujuan Judul Proyek Akhir Kompetensi (PDF) otomatis.
     */
    public function downloadApprovalLetter()
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $project = $student->currentFinalProject();
        if (!$project) {
            abort(404, 'Proyek Akhir tidak ditemukan.');
        }

        if (!in_array($project->status, [
            FinalProject::STATUS_APPROVED,
            FinalProject::STATUS_IN_PROGRESS,
            FinalProject::STATUS_READY_FOR_EXAM,
            FinalProject::STATUS_COMPLETED,
        ], true)) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Lembar persetujuan hanya tersedia setelah judul disetujui oleh Admin/Kaprodi.');
        }

        $project->load(['student.school', 'academicYear', 'advisor.user', 'members.student.currentClassroom', 'approver', 'latestAiAnalysis']);

        $pdf = Pdf::loadView('pdf.lembar_persetujuan_project', compact('project'));
        $filename = 'Lembar_Persetujuan_' . str_replace(['/', '\\'], '-', $project->registration_number ?: ('PROYEK-' . $project->id)) . '.pdf';

        return $pdf->download($filename);
    }

    public function storeLog(Request $request)
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $project = $student->currentFinalProject();
        if (!$project) {
            abort(404, 'Kelompok Tugas Akhir tidak ditemukan.');
        }

        if (!in_array($project->status, ['approved', 'in_progress', 'ready_for_exam'])) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Anda belum dapat mengisi logbook progress.');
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
            return redirect()->route('siswa.final-project.index')->with('error', 'Anda hanya dapat mengirimkan kemajuan untuk tahapan aktif kelompok Anda saat ini: ' . $activeStageName);
        }

        $hasPendingLog = FinalProjectLog::where('final_project_id', $project->id)
            ->where('stage', $project->current_stage)
            ->where('status', 'submitted')
            ->exists();

        if ($hasPendingLog) {
            return redirect()->route('siswa.final-project.index')->with('error', 'Ada bimbingan yang sedang menunggu tinjauan pada bab ini. Silakan tunggu feedback dari pembimbing Anda.');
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

        $members = $project->members()->with('student')->get();
        if ($members->isEmpty() && $project->student && $project->student->user_id) {
            \App\Models\ReputationLog::log(
                $project->student->user_id,
                10,
                'final_project',
                'Logbook Kelompok Tugas Akhir diisi oleh ' . $student->full_name . ' (' . $validated['log_date'] . ')',
                $log
            );
        } else {
            foreach ($members as $member) {
                if ($member->student && $member->student->user_id) {
                    \App\Models\ReputationLog::log(
                        $member->student->user_id,
                        10,
                        'final_project',
                        'Logbook Kelompok Tugas Akhir diisi oleh ' . $student->full_name . ' (' . $validated['log_date'] . ')',
                        $log
                    );
                }
            }
        }

        if ($project->status === 'approved') {
            $project->update(['status' => 'in_progress']);
        }

        return redirect()->route('siswa.final-project.index')->with('success', 'Logbook progress berhasil ditambahkan.');
    }

    public function downloadGuideline()
    {
        list($student, $classroom) = $this->getStudentAndClassroom();
        $year = $classroom->academicYear->year ?? date('Y');

        $schoolCode = strtolower($student->school->code ?? '');
        $viewName = str_contains($schoolCode, 'smk') ? 'pdf.panduan_smk' : 'pdf.panduan_sma';
        if (!view()->exists($viewName)) {
            $viewName = 'pdf.panduan_penelitian';
        }

        $pdf = Pdf::loadView($viewName, compact('year', 'student'));
        return $pdf->download('Buku_Panduan_Penyusunan_Penelitian_dan_Tugas_Akhir.pdf');
    }

    public function downloadFormat($id)
    {
        list($student, $classroom) = $this->getStudentAndClassroom();

        $format = FinalProjectFormat::where('school_id', $student->school_id)->findOrFail($id);

        if (!$format->file_path || !Storage::disk('public')->exists($format->file_path)) {
            abort(404, 'File format tidak ditemukan.');
        }

        return Storage::disk('public')->download($format->file_path, str_replace(['/', '\\'], '-', $format->title . '.' . pathinfo($format->file_path, PATHINFO_EXTENSION)));
    }
}
