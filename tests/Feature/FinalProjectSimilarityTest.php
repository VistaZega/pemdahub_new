<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FinalProject;
use App\Models\FinalProjectAiAnalysis;
use App\Models\School;
use App\Models\Student;
use App\Services\FinalProjectSimilarityService;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class FinalProjectSimilarityTest extends TestCase
{
    use RefreshDatabase;

    protected AcademicYear $academicYear;
    protected Student $smkStudent;

    public function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);

        $this->academicYear = AcademicYear::where('is_active', true)->first();
        $smk = School::where('type', 'SMK')->first();
        $this->smkStudent = Student::where('school_id', $smk->id)->first();
    }

    public function test_generate_registration_number_increments_sequentially_per_major_and_year(): void
    {
        $first = FinalProject::generateRegistrationNumber('TKR', 2026);
        $this->assertEquals('PAK/TKR/2026/001', $first);

        FinalProject::create([
            'registration_number' => $first,
            'student_id' => $this->smkStudent->id,
            'academic_year_id' => $this->academicYear->id,
            'type' => 'project_akhir',
            'major_code' => 'TKR',
            'grade_level' => 11,
            'title' => 'Alat Uji Injektor Otomatis',
            'abstract' => 'Deskripsi alat uji injektor.',
            'status' => FinalProject::STATUS_APPROVED,
        ]);

        $second = FinalProject::generateRegistrationNumber('TKR', 2026);
        $this->assertEquals('PAK/TKR/2026/002', $second);

        $otherMajor = FinalProject::generateRegistrationNumber('TJKT', 2026);
        $this->assertEquals('PAK/TJKT/2026/001', $otherMajor);
    }

    public function test_decision_tier_thresholds_match_policy(): void
    {
        $this->assertEquals(FinalProjectAiAnalysis::TIER_LOW_RISK, FinalProjectAiAnalysis::resolveTierFromScore(0));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_LOW_RISK, FinalProjectAiAnalysis::resolveTierFromScore(30));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_WARNING, FinalProjectAiAnalysis::resolveTierFromScore(31));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_WARNING, FinalProjectAiAnalysis::resolveTierFromScore(50));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_MUST_REVISE, FinalProjectAiAnalysis::resolveTierFromScore(51));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_MUST_REVISE, FinalProjectAiAnalysis::resolveTierFromScore(75));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_AUTO_REJECTED, FinalProjectAiAnalysis::resolveTierFromScore(76));
        $this->assertEquals(FinalProjectAiAnalysis::TIER_AUTO_REJECTED, FinalProjectAiAnalysis::resolveTierFromScore(100));
    }

    public function test_similarity_service_marks_low_risk_when_no_reference_projects_exist(): void
    {
        $project = FinalProject::create([
            'student_id' => $this->smkStudent->id,
            'academic_year_id' => $this->academicYear->id,
            'type' => 'project_akhir',
            'group_name' => 'Tim Inovasi TKR',
            'major_code' => 'TKR',
            'grade_level' => 11,
            'title' => 'Scanner OBD2 Sederhana Berbasis ESP32',
            'abstract' => 'Alat pembaca kode kerusakan ECU kendaraan ringan.',
            'status' => FinalProject::STATUS_SUBMITTED,
        ]);

        $geminiMock = Mockery::mock(GeminiService::class);
        $service = new FinalProjectSimilarityService($geminiMock);

        $analysis = $service->analyze($project);

        $this->assertEquals(0.0, (float) $analysis->overall_similarity);
        $this->assertEquals(FinalProjectAiAnalysis::TIER_LOW_RISK, $analysis->decision_tier);
        $this->assertEquals(FinalProject::STATUS_PENDING, $project->fresh()->status);
    }

    public function test_similarity_service_parses_ai_json_and_sets_revision_for_high_similarity(): void
    {
        FinalProject::create([
            'registration_number' => 'PAK/TJKT/2025/001',
            'student_id' => $this->smkStudent->id,
            'academic_year_id' => $this->academicYear->id,
            'type' => 'project_akhir',
            'major_code' => 'TJKT',
            'grade_level' => 12,
            'title' => 'Monitoring Suhu Ruang Server Berbasis IoT Telegram',
            'abstract' => 'Sistem monitoring suhu ruang server dengan ESP8266 dan notifikasi Telegram.',
            'status' => FinalProject::STATUS_APPROVED,
        ]);

        $submission = FinalProject::create([
            'student_id' => $this->smkStudent->id,
            'academic_year_id' => $this->academicYear->id,
            'type' => 'project_akhir',
            'group_name' => 'Tim NetGuard',
            'major_code' => 'TJKT',
            'grade_level' => 10,
            'title' => 'Alat Pantau Suhu Server IoT via Telegram',
            'abstract' => 'Monitoring suhu server menggunakan mikrokontroler dan bot Telegram.',
            'status' => FinalProject::STATUS_SUBMITTED,
        ]);

        $fakeJson = json_encode([
            'overall_similarity' => 64,
            'title_similarity' => 70,
            'idea_similarity' => 68,
            'function_similarity' => 60,
            'mechanism_similarity' => 62,
            'technology_similarity' => 65,
            'product_similarity' => 60,
            'problem_similarity' => 58,
            'similar_projects' => [
                [
                    'id' => 1,
                    'title' => 'Monitoring Suhu Ruang Server Berbasis IoT Telegram',
                    'major_code' => 'TJKT',
                    'similarity' => 64,
                    'reason' => 'Sama-sama memantau suhu server dengan notifikasi Telegram.',
                ],
            ],
            'recommendation' => 'Tambahkan fitur kontrol otomatis AC/kipas dan dashboard web lokal agar berbeda.',
        ]);

        $geminiMock = Mockery::mock(GeminiService::class);
        $geminiMock->shouldReceive('generateText')->once()->andReturn($fakeJson);

        $service = new FinalProjectSimilarityService($geminiMock);
        $analysis = $service->analyze($submission);

        $this->assertEquals(1, $analysis->attempt_number);
        $this->assertEquals(64.0, (float) $analysis->overall_similarity);
        $this->assertEquals(FinalProjectAiAnalysis::TIER_MUST_REVISE, $analysis->decision_tier);
        $this->assertEquals(FinalProject::STATUS_REVISION, $submission->fresh()->status);
        $this->assertEquals(64.0, (float) $submission->fresh()->similarity_score);
    }

    public function test_smk_grade_10_student_can_propose_revise_and_download_approval_pdf(): void
    {
        $smk = School::where('type', 'SMK')->first();
        $classX = \App\Models\Classroom::create([
            'school_id' => $smk->id,
            'academic_year_id' => $this->academicYear->id,
            'class_code' => 'X-TKR-1',
            'class_name' => 'X TKR 1',
            'class_type' => 'reguler',
            'grade_level' => 10,
            'is_active' => true,
        ]);

        $smkStudents = Student::where('school_id', $smk->id)->take(3)->get();
        $this->assertGreaterThanOrEqual(3, $smkStudents->count(), 'Seeder harus menyediakan minimal 3 siswa SMK.');

        foreach ($smkStudents as $st) {
            \App\Models\StudentClass::where('student_id', $st->id)->delete();
            \App\Models\StudentClass::create([
                'student_id' => $st->id,
                'classroom_id' => $classX->id,
                'academic_year_id' => $this->academicYear->id,
                'status' => 'aktif',
            ]);
            $st->user->update(['must_change_password' => false]);
        }

        $leader = $smkStudents[0];
        $memberIds = [$smkStudents[1]->id, $smkStudents[2]->id];

        // 1. Siswa SMK kelas X dapat membuka portal pengajuan
        $this->actingAs($leader->user)
            ->get(route('siswa.final-project.index'))
            ->assertStatus(200)
            ->assertViewIs('siswa.final_projects.propose');

        // 2. Simpan Draft terlebih dahulu
        $payload = [
            'group_name' => 'Tim TKR Muda',
            'major_code' => 'TKR',
            'title' => 'Alat Uji Tekanan Bahan Bakar Digital',
            'background_problem' => 'Pengukuran tekanan bahan bakar manual kurang akurat.',
            'product_idea' => 'Sensor tekanan digital dengan LCD OLED.',
            'functions_benefits' => 'Membaca tekanan fuel pump secara real-time.',
            'working_mechanism' => 'Sensor membaca tekanan dan mengirim ke mikrokontroler.',
            'technology_materials' => 'ESP32, Pressure Transducer, OLED 0.96.',
            'innovation_advantages' => 'Lebih akurat dan hemat biaya.',
            'member_ids' => $memberIds,
            'submit_action' => 'draft',
        ];

        $resp = $this->actingAs($leader->user)
            ->post(route('siswa.final-project.propose'), $payload);

        $resp->assertSessionHasNoErrors();
        $this->assertNull(session('error'), 'Unexpected error: ' . session('error'));
        $resp->assertRedirect(route('siswa.final-project.index'));

        $project = FinalProject::where('student_id', $leader->id)->firstOrFail();
        $this->assertEquals(FinalProject::STATUS_DRAFT, $project->status);
        $this->assertEquals(10, $project->grade_level);
        $this->assertEquals(3, $project->members()->count());

        // 3. Kirim revisi untuk dianalisis AI (tanpa pembanding -> skor 0% -> status pending)
        $payload['submit_action'] = 'submit';
        $this->actingAs($leader->user)
            ->post(route('siswa.final-project.revise'), $payload)
            ->assertRedirect(route('siswa.final-project.index'));

        $project->refresh();
        $this->assertEquals(FinalProject::STATUS_PENDING, $project->status);
        $this->assertNotNull($project->latestAiAnalysis);

        // 4. Siswa dapat membuka Bank Proyek Terdahulu
        $this->actingAs($leader->user)
            ->get(route('siswa.final-project.archive'))
            ->assertStatus(200);

        // 5. Admin menyetujui dan menerbitkan No. Registrasi + PDF Lembar Persetujuan
        $admin = \App\Models\User::where('role', 'admin_sekolah')->where('school_id', $smk->id)->first();
        $admin->update(['must_change_password' => false]);
        $teacher = \App\Models\Teacher::where('school_id', $smk->id)->first();

        $this->actingAs($admin)
            ->post(route('admin.final-projects.proposals.assign', $project->id), [
                'action' => 'approve',
                'advisor_id' => $teacher->id,
            ])
            ->assertRedirect(route('admin.final-projects.proposals.index'));

        $project->refresh();
        $this->assertEquals(FinalProject::STATUS_APPROVED, $project->status);
        $this->assertStringStartsWith('PAK/TKR/', (string) $project->registration_number);

        // 6. Siswa & Admin dapat mengunduh Lembar Persetujuan PDF serta Admin dapat ekspor CSV & PDF
        $this->actingAs($leader->user)
            ->get(route('siswa.final-project.approval-letter'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get(route('admin.final-projects.proposals.approval-letter', $project->id))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get(route('admin.final-projects.proposals.export-csv'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get(route('admin.final-projects.proposals.export-pdf'))
            ->assertStatus(200);
    }
}
