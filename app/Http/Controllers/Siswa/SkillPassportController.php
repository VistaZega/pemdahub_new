<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\SkillPassportService;
use Illuminate\Support\Facades\Auth;

class SkillPassportController extends Controller
{
    public function index(SkillPassportService $passportService)
    {
        $student = Student::where('user_id', Auth::id())->firstOrFail();
        $passport = $passportService->getPassportData($student);

        return view('siswa.skill_passport.index', compact('passport'));
    }
}
