<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SkillPassportService;

class PublicPassportController extends Controller
{
    public function show(Student $student, string $token, SkillPassportService $passportService)
    {
        if (!$passportService->verifyToken($student, $token)) {
            abort(403, 'Token verifikasi Digital Skill Passport tidak valid.');
        }

        $passport = $passportService->getPassportData($student);

        return view('public.skill_passport', compact('passport'));
    }
}
