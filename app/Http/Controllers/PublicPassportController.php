<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SkillPassportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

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

    public function downloadCertificate(Student $student, string $token, SkillPassportService $passportService)
    {
        if (!$passportService->verifyToken($student, $token)) {
            abort(403, 'Token verifikasi Digital Skill Passport tidak valid.');
        }

        $passport = $passportService->getPassportData($student);
        $assets = $passportService->getPdfAssets($student, $passport['verification']);

        $pdf = Pdf::loadView('pdf.skill_passport_certificate', compact('passport', 'assets'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Sertifikat-Skill-Passport-' . Str::slug($student->full_name) . '.pdf');
    }

    public function downloadTranscript(Student $student, string $token, SkillPassportService $passportService)
    {
        if (!$passportService->verifyToken($student, $token)) {
            abort(403, 'Token verifikasi Digital Skill Passport tidak valid.');
        }

        $passport = $passportService->getPassportData($student);
        $assets = $passportService->getPdfAssets($student, $passport['verification']);

        $pdf = Pdf::loadView('pdf.skill_passport_transcript', compact('passport', 'assets'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Transkrip-Kompetensi-' . Str::slug($student->full_name) . '.pdf');
    }
}
