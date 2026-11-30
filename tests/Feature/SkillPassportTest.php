<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SkillPassportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SkillPassportTest extends TestCase
{
    use RefreshDatabase;

    private function createStudentUser(): array
    {
        $school = School::factory()->create(['name' => 'SMK Swasta Pembda Nias']);
        $user = User::factory()->create(['role' => 'siswa']);
        $student = Student::factory()->create([
            'user_id'   => $user->id,
            'school_id' => $school->id,
            'full_name' => 'Lenta Karismawati Dawolo',
            'nis'       => '20260001',
        ]);

        return [$user, $student];
    }

    #[Test]
    public function student_can_view_own_skill_passport_page(): void
    {
        [$user, $student] = $this->createStudentUser();

        $response = $this->actingAs($user)
            ->get(route('siswa.skill-passport.index'));

        $response->assertStatus(200);
        $response->assertSee('Digital Skill Passport');
        $response->assertSee($student->full_name);
        $response->assertSee('Scan Verifikasi');
    }

    #[Test]
    public function public_qr_verification_page_loads_with_valid_token(): void
    {
        [, $student] = $this->createStudentUser();
        $service = app(SkillPassportService::class);
        $token = $service->generateToken($student);

        $response = $this->get(route('public.passport.verify', [
            'student' => $student->id,
            'token'   => $token,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Verifikasi Keaslian Berhasil');
        $response->assertSee($student->full_name);
    }

    #[Test]
    public function public_qr_verification_rejects_invalid_token(): void
    {
        [, $student] = $this->createStudentUser();

        $response = $this->get(route('public.passport.verify', [
            'student' => $student->id,
            'token'   => 'invalid-token-123456',
        ]));

        $response->assertStatus(403);
    }
}
