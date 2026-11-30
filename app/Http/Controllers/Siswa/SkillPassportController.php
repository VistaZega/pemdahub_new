<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\SkillPassportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SkillPassportController extends Controller
{
    public function index(SkillPassportService $passportService)
    {
        $student = Student::where('user_id', Auth::id())->firstOrFail();
        $passport = $passportService->getPassportData($student);

        return view('siswa.skill_passport.index', compact('passport'));
    }

    public function downloadCertificate(SkillPassportService $passportService)
    {
        $student = Student::where('user_id', Auth::id())->firstOrFail();
        $passport = $passportService->getPassportData($student);
        $assets = $passportService->getPdfAssets($student, $passport['verification']);

        $pdf = Pdf::loadView('pdf.skill_passport_certificate', compact('passport', 'assets'))
            ->setPaper('a4', 'landscape');

        $filename = 'Sertifikat-Skill-Passport-' . Str::slug($student->full_name) . '.pdf';
        return $pdf->stream($filename);
    }

    public function downloadTranscript(SkillPassportService $passportService)
    {
        $student = Student::where('user_id', Auth::id())->firstOrFail();
        $passport = $passportService->getPassportData($student);
        $assets = $passportService->getPdfAssets($student, $passport['verification']);

        $pdf = Pdf::loadView('pdf.skill_passport_transcript', compact('passport', 'assets'))
            ->setPaper('a4', 'portrait');

        $filename = 'Transkrip-Kompetensi-' . Str::slug($student->full_name) . '.pdf';
        return $pdf->stream($filename);
    }
}
