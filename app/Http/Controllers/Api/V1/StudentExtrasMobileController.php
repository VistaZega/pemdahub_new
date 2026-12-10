<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FoundationLetter;
use App\Models\FoundationLetterRead;
use App\Models\OsisBallot;
use App\Models\OsisCandidate;
use App\Models\OsisElection;
use App\Models\OsisVoter;
use App\Models\Reputation;
use App\Models\School;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class StudentExtrasMobileController extends Controller
{
    // =========================================================================
    // 1. SURAT EDARAN YAYASAN
    // =========================================================================

    public function letters(Request $request): JsonResponse
    {
        $user = $request->user();
        $letters = FoundationLetter::where('status', 'published')
            ->forUser($user)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $readIds = FoundationLetterRead::where('user_id', $user->id)
            ->whereIn('foundation_letter_id', $letters->pluck('id'))
            ->pluck('foundation_letter_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $formatted = $letters->map(function (FoundationLetter $l) use ($readIds) {
            return [
                'id' => (int) $l->id,
                'letter_number' => (string) ($l->letter_number ?? '-'),
                'title' => (string) ($l->title ?? 'Surat Edaran'),
                'category' => (string) ($l->category ?? 'Umum'),
                'effective_date_label' => $l->effective_date?->format('d M Y') ?? '-',
                'deadline_date_label' => $l->deadline_date?->format('d M Y'),
                'signatory_name' => (string) ($l->signatory_name ?? 'Pimpinan Yayasan'),
                'signatory_position' => (string) ($l->signatory_position ?? ''),
                'is_read' => in_array((int) $l->id, $readIds, true),
                'verification_url' => $l->signature_hash ? $l->verification_url : null,
                'qr_code_url' => $l->signature_hash ? $l->qr_code_url : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $formatted,
        ]);
    }

    public function showLetter(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $letter = FoundationLetter::where('status', 'published')->find($id);
        if (!$letter) {
            return response()->json([
                'success' => false,
                'message' => 'Surat edaran tidak ditemukan.',
            ], 404);
        }

        if (!in_array($user->role, ['superadmin', 'ketua_yayasan'], true)) {
            $canAccess = FoundationLetter::where('id', $letter->id)->forUser($user)->exists();
            if (!$canAccess) {
                return response()->json([
                    'success' => false,
                    'message' => 'Surat edaran ini tidak ditujukan untuk peran/jabatan Anda.',
                ], 403);
            }
        }

        $schoolId = $user->student?->school_id ?? $user->school_id;
        FoundationLetterRead::firstOrCreate(
            [
                'foundation_letter_id' => $letter->id,
                'school_id' => $schoolId,
                'user_id' => $user->id,
            ],
            [
                'read_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $letter->id,
                'letter_number' => (string) ($letter->letter_number ?? '-'),
                'title' => (string) ($letter->title ?? 'Surat Edaran'),
                'category' => (string) ($letter->category ?? 'Umum'),
                'content' => (string) ($letter->content ?? ''),
                'effective_date_label' => $letter->effective_date?->format('d M Y') ?? '-',
                'deadline_date_label' => $letter->deadline_date?->format('d M Y'),
                'signatory_name' => (string) ($letter->signatory_name ?? 'Pimpinan Yayasan'),
                'signatory_position' => (string) ($letter->signatory_position ?? ''),
                'verification_url' => $letter->signature_hash ? $letter->verification_url : null,
                'qr_code_url' => $letter->signature_hash ? $letter->qr_code_url : null,
            ],
        ]);
    }

    // =========================================================================
    // 2. HALL OF FAME (LEADERBOARD REPUTASI)
    // =========================================================================

    public function leaderboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $enabled = (bool) Setting::getValue('siswa_view_reputation_leaderboard', true);

        if (!$enabled) {
            return response()->json([
                'success' => true,
                'data' => [
                    'enabled' => false,
                    'message' => 'Akses Papan Peringkat (Hall of Fame) saat ini dinonaktifkan oleh administrator.',
                    'my_ranking' => null,
                    'my_points' => 0,
                    'my_level_name' => 'Newbie',
                    'top_students' => [],
                    'top_teachers' => [],
                ],
            ]);
        }

        $topStudents = Reputation::with([
            'user.student.classroom.school',
            'user.student.school',
            'user.school',
            'user.badges',
        ])
            ->whereHas('user', fn ($q) => $q->where('role', 'siswa'))
            ->orderByDesc('total_points')
            ->take(20)
            ->get();

        $topTeachers = Reputation::with([
            'user.teacher',
            'user.badges',
        ])
            ->whereHas('user', function ($q) {
                $q->where('role', 'guru')
                    ->where('username', '!=', 'yulzega')
                    ->where('name', 'NOT LIKE', '%Yulianus Zega%');
            })
            ->orderByDesc('total_points')
            ->take(10)
            ->get();

        $user?->loadMissing('reputation');
        $myPoints = (int) ($user?->reputation?->total_points ?? 0);
        $myLevel = (string) ($user?->reputation?->level_name ?? 'Newbie');
        $myRanking = Reputation::whereHas('user', fn ($q) => $q->where('role', 'siswa'))
            ->where('total_points', '>', $myPoints)
            ->count() + 1;

        $formatEntry = function (Reputation $rep, int $rank, bool $isTeacher) use ($user) {
            $u = $rep->user;
            $photoPath = $u?->student?->photo ?? $u?->teacher?->photo ?? $u?->photo;
            $avatarUrl = $photoPath
                ? (str_starts_with($photoPath, 'http') ? $photoPath : asset('storage/' . $photoPath))
                : null;

            if ($isTeacher) {
                $name = $u?->teacher?->full_name ?? $u?->name ?? 'Guru';
                $subtitle = 'Guru Pembda';
            } else {
                $name = $u?->student?->full_name ?? $u?->name ?? 'Siswa';
                $cls = $u?->student?->classroom?->name ?? '';
                $sch = $u?->student?->school?->name ?? $u?->school?->name ?? '';
                $subtitle = trim(implode(' • ', array_filter([$cls, $sch])));
            }

            return [
                'rank' => $rank,
                'user_id' => (int) ($u?->id ?? 0),
                'name' => (string) $name,
                'subtitle' => $subtitle,
                'avatar_url' => $avatarUrl,
                'total_points' => (int) ($rep->total_points ?? 0),
                'level_name' => (string) ($rep->level_name ?? 'Newbie'),
                'badges_count' => (int) ($u?->badges?->count() ?? 0),
                'is_me' => $user && (int) $user->id === (int) ($u?->id ?? 0),
            ];
        };

        return response()->json([
            'success' => true,
            'data' => [
                'enabled' => true,
                'message' => null,
                'my_ranking' => $myRanking,
                'my_points' => $myPoints,
                'my_level_name' => $myLevel,
                'top_students' => $topStudents->values()->map(fn (Reputation $r, int $i) => $formatEntry($r, $i + 1, false)),
                'top_teachers' => $topTeachers->values()->map(fn (Reputation $r, int $i) => $formatEntry($r, $i + 1, true)),
            ],
        ]);
    }

    // =========================================================================
    // 3. SURVEY KEPUASAN
    // =========================================================================

    public function surveys(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->student?->school_id ?? $user->school_id;
        $now = now();

        $available = Survey::where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $now);
            })
            ->whereIn('target_respondent', ['siswa', 'semua'])
            ->where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)->orWhereNull('school_id');
            })
            ->whereDoesntHave('responses', fn ($q) => $q->where('user_id', $user->id))
            ->withCount('questions')
            ->orderByDesc('created_at')
            ->get();

        $completed = Survey::whereIn('target_respondent', ['siswa', 'semua'])
            ->where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)->orWhereNull('school_id');
            })
            ->whereHas('responses', fn ($q) => $q->where('user_id', $user->id))
            ->withCount('questions')
            ->with(['responses' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'available' => $available->map(fn (Survey $s) => [
                    'id' => (int) $s->id,
                    'title' => (string) $s->title,
                    'description' => $s->description,
                    'questions_count' => (int) ($s->questions_count ?? 0),
                    'end_date_label' => $s->end_date?->format('d M Y, H:i'),
                    'submitted_at' => null,
                ])->values(),
                'completed' => $completed->map(function (Survey $s) {
                    $resp = $s->responses->first();
                    return [
                        'id' => (int) $s->id,
                        'title' => (string) $s->title,
                        'description' => $s->description,
                        'questions_count' => (int) ($s->questions_count ?? 0),
                        'end_date_label' => $s->end_date?->format('d M Y, H:i'),
                        'submitted_at' => $resp?->created_at?->format('d M Y, H:i'),
                    ];
                })->values(),
            ],
        ]);
    }

    public function showSurvey(Request $request, Survey $survey): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->student?->school_id ?? $user->school_id;
        $now = now();

        if ($survey->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Survei ini tidak aktif.'], 404);
        }
        if ($survey->start_date && $survey->start_date > $now) {
            return response()->json(['success' => false, 'message' => 'Survei ini belum dimulai.'], 403);
        }
        if ($survey->end_date && $survey->end_date < $now) {
            return response()->json(['success' => false, 'message' => 'Survei ini sudah melewati batas waktu.'], 403);
        }
        if (!in_array($survey->target_respondent, ['siswa', 'semua'], true)) {
            return response()->json(['success' => false, 'message' => 'Survei ini tidak ditargetkan untuk siswa.'], 403);
        }
        if ($survey->school_id && (int) $survey->school_id !== (int) $schoolId) {
            return response()->json(['success' => false, 'message' => 'Survei ini untuk unit sekolah lain.'], 403);
        }

        $hasSubmitted = SurveyResponse::where('survey_id', $survey->id)
            ->where('user_id', $user->id)
            ->exists();
        if ($hasSubmitted) {
            return response()->json(['success' => false, 'message' => 'Anda telah menyelesaikan survei ini.'], 422);
        }

        $questions = $survey->questions()->get()->map(fn ($q) => [
            'id' => (int) $q->id,
            'question_text' => (string) $q->question_text,
            'type' => (string) ($q->type ?? 'scale'),
            'scale_type' => (string) ($q->scale_type ?? 'likert_5'),
            'order' => (int) ($q->order ?? 0),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $survey->id,
                'title' => (string) $survey->title,
                'description' => $survey->description,
                'end_date_label' => $survey->end_date?->format('d M Y, H:i'),
                'questions' => $questions,
            ],
        ]);
    }

    public function submitSurvey(Request $request, Survey $survey): JsonResponse
    {
        $user = $request->user();
        $schoolId = $user->student?->school_id ?? $user->school_id;
        $now = now();

        if ($survey->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Survei ini tidak aktif.'], 404);
        }
        if ($survey->start_date && $survey->start_date > $now) {
            return response()->json(['success' => false, 'message' => 'Survei ini belum dimulai.'], 403);
        }
        if ($survey->end_date && $survey->end_date < $now) {
            return response()->json(['success' => false, 'message' => 'Survei ini sudah ditutup otomatis.'], 403);
        }
        if (!in_array($survey->target_respondent, ['siswa', 'semua'], true)) {
            return response()->json(['success' => false, 'message' => 'Survei ini tidak ditargetkan untuk siswa.'], 403);
        }
        if ($survey->school_id && (int) $survey->school_id !== (int) $schoolId) {
            return response()->json(['success' => false, 'message' => 'Survei ini untuk unit sekolah lain.'], 403);
        }

        $hasSubmitted = SurveyResponse::where('survey_id', $survey->id)
            ->where('user_id', $user->id)
            ->exists();
        if ($hasSubmitted) {
            return response()->json(['success' => false, 'message' => 'Anda telah menyelesaikan survei ini.'], 422);
        }

        $questions = $survey->questions()->get();
        $rules = [];
        $messages = [];
        foreach ($questions as $q) {
            if ($q->type === 'scale') {
                $scaleType = $q->scale_type ?? 'likert_5';
                if ($scaleType === 'yes_no') {
                    $rules['answers.' . $q->id] = 'required|integer|in:0,1';
                } elseif ($scaleType === 'likert_4') {
                    $rules['answers.' . $q->id] = 'required|integer|between:1,4';
                } else {
                    $rules['answers.' . $q->id] = 'required|integer|between:1,5';
                }
                $messages['answers.' . $q->id . '.required'] = 'Semua pertanyaan skala wajib dijawab.';
            } else {
                $rules['answers.' . $q->id] = 'nullable|string';
            }
        }

        $request->validate($rules, $messages);

        DB::transaction(function () use ($survey, $user, $schoolId, $questions, $request) {
            $response = SurveyResponse::create([
                'survey_id' => $survey->id,
                'user_id' => $user->id,
                'school_id' => $schoolId,
                'teacher_type' => null,
            ]);

            $answers = $request->input('answers', []);
            foreach ($questions as $q) {
                $val = $answers[$q->id] ?? ($answers[(string) $q->id] ?? null);
                if ($q->type === 'scale' && is_null($val)) {
                    continue;
                }

                $row = [
                    'response_id' => $response->id,
                    'question_id' => $q->id,
                ];
                if ($q->type === 'scale') {
                    $row['rating'] = (int) $val;
                } else {
                    $row['answer_text'] = $val !== null ? (string) $val : null;
                }
                DB::table('survey_answers')->insert($row);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih atas partisipasi Anda. Jawaban survei berhasil dikirim.',
        ], 201);
    }

    // =========================================================================
    // 4. PEMILIHAN OSIS (E-VOTING LUBER)
    // =========================================================================

    public function osisOverview(Request $request): JsonResponse
    {
        $user = $request->user();
        $userSchoolId = $user->student?->school_id ?? $user->school_id;

        if ($userSchoolId) {
            $sch = School::find($userSchoolId);
            if ($sch && $sch->type === 'yayasan') {
                $userSchoolId = null;
            }
        }

        $election = OsisElection::with(['school', 'candidates', 'academicYear'])
            ->where('is_active', true)
            ->when($userSchoolId, fn ($q) => $q->where('school_id', $userSchoolId))
            ->latest()
            ->first();

        if (!$election) {
            $election = OsisElection::with(['school', 'candidates', 'academicYear'])
                ->where('is_active', true)
                ->latest()
                ->first();
        }

        if (!$election) {
            return response()->json([
                'success' => true,
                'data' => [
                    'election' => null,
                    'voter' => null,
                    'candidates' => [],
                ],
            ]);
        }

        $voter = OsisVoter::where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->first();

        $totalVoters = $election->voters()->count();
        $totalVotes = $election->ballots()->count();
        $turnout = $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 1) : 0.0;
        $showResults = (bool) ($election->show_realtime_count || $election->isClosed());

        $normalizeList = function ($val): array {
            if (!is_array($val)) {
                return is_string($val) && trim($val) !== '' ? [trim($val)] : [];
            }
            $out = [];
            foreach ($val as $item) {
                if (is_scalar($item) && trim((string) $item) !== '') {
                    $out[] = trim((string) $item);
                } elseif (is_array($item)) {
                    $txt = $item['title'] ?? $item['program'] ?? $item['name'] ?? reset($item);
                    if (is_scalar($txt) && trim((string) $txt) !== '') {
                        $out[] = trim((string) $txt);
                    }
                }
            }
            return $out;
        };

        $candidates = $election->candidates->map(function (OsisCandidate $c) use ($showResults, $totalVotes, $normalizeList) {
            $pct = $totalVotes > 0 ? round(($c->vote_count / $totalVotes) * 100, 1) : 0.0;
            return [
                'id' => (int) $c->id,
                'candidate_number' => (int) $c->candidate_number,
                'leader_name' => (string) ($c->leader_name ?? '-'),
                'leader_class' => $c->leader_class,
                'vice_name' => $c->vice_name,
                'secretary_name' => $c->secretary_name,
                'treasurer_name' => $c->treasurer_name,
                'quote_slogan' => $c->quote_slogan,
                'vision' => $c->vision,
                'mission' => $normalizeList($c->mission),
                'work_programs' => $normalizeList($c->work_programs),
                'photo_url' => (string) $c->photo_url,
                'vote_count' => $showResults ? (int) $c->vote_count : null,
                'vote_percentage' => $showResults ? $pct : null,
                'is_winner' => $showResults ? (bool) $c->is_winner : false,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'election' => [
                    'id' => (int) $election->id,
                    'title' => (string) $election->title,
                    'period' => (string) ($election->period ?? ''),
                    'theme_tagline' => $election->theme_tagline,
                    'description' => $election->description,
                    'school_name' => (string) ($election->school?->name ?? 'Perguruan Pembda'),
                    'status' => (string) $election->status,
                    'is_voting_open' => $election->isVotingOpen(),
                    'is_closed' => $election->isClosed(),
                    'show_results' => $showResults,
                    'start_time_label' => $election->start_time?->format('d M Y, H:i'),
                    'end_time_label' => $election->end_time?->format('d M Y, H:i'),
                    'total_voters' => $totalVoters,
                    'total_votes' => $totalVotes,
                    'turnout_percentage' => $turnout,
                ],
                'voter' => [
                    'has_voted' => (bool) ($voter?->has_voted ?? false),
                    'vote_token' => $voter?->vote_token,
                    'voted_at_label' => $voter?->voted_at?->format('d M Y, H:i:s') ? $voter->voted_at->format('d M Y, H:i:s') . ' WIB' : null,
                ],
                'candidates' => $candidates,
            ],
        ]);
    }

    public function osisVote(Request $request): JsonResponse
    {
        $request->validate([
            'election_id' => 'required|exists:osis_elections,id',
            'candidate_id' => 'required|exists:osis_candidates,id',
        ]);

        $user = $request->user();
        $election = OsisElection::findOrFail($request->election_id);

        if (!$election->isVotingOpen()) {
            return response()->json([
                'success' => false,
                'message' => 'Pemungutan suara saat ini sedang ditutup atau belum dibuka.',
            ], 422);
        }

        $userRole = strtolower((string) $user->role);
        $voterType = 'student';
        if (in_array($userRole, ['guru', 'teacher'], true)) {
            $voterType = 'teacher';
            if (!$election->allow_teachers) {
                return response()->json(['success' => false, 'message' => 'Guru tidak diikutsertakan dalam pemungutan suara ini.'], 403);
            }
        } elseif (in_array($userRole, ['pegawai', 'staff'], true)) {
            $voterType = 'staff';
            if (!$election->allow_staff) {
                return response()->json(['success' => false, 'message' => 'Pegawai tidak diikutsertakan dalam pemungutan suara ini.'], 403);
            }
        } elseif (in_array($userRole, ['admin', 'superadmin', 'yayasan'], true)) {
            $voterType = 'admin';
        }

        $candidate = OsisCandidate::where('id', $request->candidate_id)
            ->where('election_id', $election->id)
            ->first();

        if (!$candidate) {
            return response()->json([
                'success' => false,
                'message' => 'Pasangan calon yang dipilih tidak valid.',
            ], 422);
        }

        try {
            $voteToken = null;
            DB::transaction(function () use ($election, $candidate, $user, $voterType, $request, &$voteToken) {
                $voter = OsisVoter::where('election_id', $election->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($voter && $voter->has_voted) {
                    throw new \Exception('Anda sudah memberikan suara sebelumnya! Setiap akun hanya dapat memilih satu kali.');
                }

                $voteToken = 'PEMBDA-VOTE-' . strtoupper(Str::random(8));

                if ($voter) {
                    $voter->update([
                        'has_voted' => true,
                        'voted_at' => Carbon::now(),
                        'vote_token' => $voteToken,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                } else {
                    OsisVoter::create([
                        'election_id' => $election->id,
                        'user_id' => $user->id,
                        'voter_type' => $voterType,
                        'has_voted' => true,
                        'voted_at' => Carbon::now(),
                        'vote_token' => $voteToken,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                }

                OsisBallot::create([
                    'election_id' => $election->id,
                    'candidate_id' => $candidate->id,
                    'created_at' => Carbon::now(),
                ]);

                $candidate->increment('vote_count');
            });

            return response()->json([
                'success' => true,
                'message' => 'Suara Anda berhasil dicatat secara sah dan rahasia!',
                'data' => [
                    'vote_token' => $voteToken,
                    'candidate_number' => (int) $candidate->candidate_number,
                    'candidate_name' => (string) $candidate->leader_name,
                    'voted_at' => Carbon::now()->format('d M Y - H:i:s') . ' WIB',
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    // =========================================================================
    // 5. PENGATURAN AKUN & GANTI PASSWORD
    // =========================================================================

    public function accountInfo(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['student.school', 'student.classroom', 'student.major', 'school']);
        $student = $user->student;
        $classroom = $student?->currentClassroom()?->first() ?? $student?->classroom;

        $photoPath = $student?->photo ?: $user->photo;
        $avatarUrl = $photoPath
            ? (str_starts_with($photoPath, 'http') ? $photoPath : asset('storage/' . $photoPath))
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $user->id,
                'name' => (string) ($student?->full_name ?: $user->name),
                'username' => (string) $user->username,
                'email' => (string) ($user->email ?? ''),
                'role' => (string) $user->role,
                'nis' => (string) ($student?->nis ?? ''),
                'nisn' => (string) ($student?->nisn ?? ''),
                'school_name' => (string) ($student?->school?->name ?? $user->school?->name ?? ''),
                'classroom_name' => (string) ($classroom?->name ?? ''),
                'major_name' => (string) ($student?->major?->name ?? ''),
                'avatar_url' => $avatarUrl,
                'must_change_password' => (bool) ($user->must_change_password ?? false),
            ],
        ]);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|max:100|unique:users,email,' . $user->id,
            'current_password' => 'required_with:password|nullable|string',
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'current_password.required_with' => 'Password saat ini wajib diisi untuk mengganti password.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal harus 8 karakter.',
        ]);

        if ($request->filled('password')) {
            if (!Hash::check((string) $request->current_password, (string) $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini tidak sesuai.',
                ], 422);
            }
            $user->password = Hash::make((string) $request->password);
            $user->must_change_password = false;
        }

        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->save();

        try {
            ActivityLog::create([
                'user_id' => $user->id,
                'school_id' => $user->school_id,
                'action' => 'profile_update',
                'description' => 'Memperbarui profil mandiri (username/email/password) via Mobile',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'logged_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Abaikan error log aktivitas
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan akun dan keamanan berhasil diperbarui!',
            'data' => [
                'username' => (string) $user->username,
                'email' => (string) $user->email,
            ],
        ]);
    }
}
