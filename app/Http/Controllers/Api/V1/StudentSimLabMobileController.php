<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ReputationLog;
use App\Models\VirtualLab;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class StudentSimLabMobileController extends Controller
{
    /**
     * Daftar metadata 6 ruangan Simulator LAB (selaras dengan Web index).
     */
    private function roomDefinitions(): array
    {
        return [
            [
                'key'      => 'fisika',
                'code'     => 'LAB-01',
                'name'     => 'Lab IPA & Fisika',
                'subtitle' => 'Mekanika, Optika, Fluida, Gelombang & Listrik',
                'color'    => '#0369a1',
            ],
            [
                'key'      => 'kimia_biologi',
                'code'     => 'LAB-02',
                'name'     => 'Lab Kimia & Biologi',
                'subtitle' => 'Reaksi Molekul, pH, Osmosis Sel & Saraf',
                'color'    => '#047857',
            ],
            [
                'key'      => 'matematika',
                'code'     => 'LAB-03',
                'name'     => 'Lab Matematika',
                'subtitle' => 'Grafik, Trigonometri, Integral & Peluang',
                'color'    => '#3730a3',
            ],
            [
                'key'      => 'vokasi',
                'code'     => 'LAB-04',
                'name'     => 'Bengkel Vokasi (SMK)',
                'subtitle' => 'Otomotif, Elektronika, TKJ & DPIB',
                'color'    => '#c2410c',
            ],
            [
                'key'      => 'ips_bahasa',
                'code'     => 'LAB-05',
                'name'     => 'Lab IPS, Ekonomi & Bahasa',
                'subtitle' => 'Ekonomi Pasar, Inflasi, Sosiologi & Bahasa',
                'color'    => '#9f1239',
            ],
            [
                'key'      => 'olimpiade',
                'code'     => 'LAB-06',
                'name'     => 'Arena Olimpiade & PTN',
                'subtitle' => 'Soal Olimpiade & Latihan SNBT/UTBK',
                'color'    => '#b45309',
            ],
        ];
    }

    /**
     * Format satu item VirtualLab untuk daftar atau detail.
     */
    private function serializeLab(VirtualLab $lab, array $completedIds, bool $includeCustomHtml = false): array
    {
        $tc = $lab->theory_and_challenge;
        $data = [
            'id'                   => $lab->id,
            'slug'                 => $lab->slug,
            'title'                => $lab->title,
            'subject_name'         => $lab->subject_name,
            'category'             => $lab->category,
            'discipline_key'       => $lab->discipline_key,
            'discipline_label'     => $lab->discipline_label,
            'engine_type'          => $lab->engine_type,
            'is_visual_board'      => $lab->is_visual_board,
            'is_ai_custom'         => $lab->engine_type === 'ai_custom_html',
            'accent_color'         => $lab->accent_color ?? '#0284c7',
            'description'          => $lab->description,
            'engine_url'           => $lab->engine_url,
            'sop_steps'            => is_array($lab->sop_steps) ? array_values($lab->sop_steps) : [],
            'theory_and_challenge' => [
                'law'         => (string) ($tc['law'] ?? ''),
                'theory'      => (string) ($tc['theory'] ?? ''),
                'formula'     => (string) ($tc['formula'] ?? ''),
                'variables'   => (string) ($tc['variables'] ?? ''),
                'challenge_q' => (string) ($tc['challenge_q'] ?? ''),
                'options'     => array_values((array) ($tc['options'] ?? [])),
                'answer_idx'  => (int) ($tc['answer_idx'] ?? 0),
                'solution'    => (string) ($tc['solution'] ?? ''),
            ],
            'challenge_completed'  => isset($completedIds[$lab->id]),
        ];

        if ($includeCustomHtml) {
            $data['custom_html'] = $lab->engine_type === 'ai_custom_html' ? $lab->custom_html : null;
        }

        return $data;
    }

    /**
     * GET /api/v1/student/simlab
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (Schema::hasTable('virtual_labs')) {
            try {
                VirtualLab::ensureDefaultLabs();
            } catch (\Throwable $e) {
                Log::warning('Mobile SimLab ensureDefaultLabs warning: ' . $e->getMessage());
            }
        } else {
            return response()->json([
                'success' => true,
                'data' => [
                    'rooms'         => [],
                    'visual_boards' => [],
                    'labs'          => [],
                    'total_count'   => 0,
                ],
            ]);
        }

        $allLabs = VirtualLab::where('is_active', true)
            ->orderByRaw("CASE WHEN engine_type LIKE 'vb_%' THEN 0 WHEN engine_type = 'ai_custom_html' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        $completedIds = [];
        try {
            if (Schema::hasTable('reputation_logs')) {
                $ids = ReputationLog::where('user_id', $user->id)
                    ->where('reference_type', VirtualLab::class)
                    ->pluck('reference_id')
                    ->all();
                $completedIds = array_flip(array_map('intval', $ids));
            }
        } catch (\Throwable $e) {
            $completedIds = [];
        }

        // Hitung jumlah per ruangan dari keseluruhan lab aktif
        $roomCounts = [];
        foreach ($allLabs as $item) {
            $dk = $item->discipline_key;
            $roomCounts[$dk] = ($roomCounts[$dk] ?? 0) + 1;
        }

        $rooms = collect($this->roomDefinitions())->map(function (array $r) use ($roomCounts) {
            $r['count'] = (int) ($roomCounts[$r['key']] ?? 0);
            return $r;
        })->values()->all();

        $visualBoards = $allLabs
            ->filter(fn (VirtualLab $lab) => $lab->is_visual_board)
            ->map(fn (VirtualLab $lab) => $this->serializeLab($lab, $completedIds, false))
            ->values()
            ->all();

        $roomFilter = trim((string) $request->query('room', ''));
        $search = strtolower(trim((string) $request->query('search', '')));

        $filtered = $allLabs->filter(function (VirtualLab $lab) use ($roomFilter, $search) {
            if ($roomFilter !== '' && $roomFilter !== 'all' && $lab->discipline_key !== $roomFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(
                    (string) $lab->title . ' ' .
                    (string) $lab->subject_name . ' ' .
                    (string) $lab->description
                );
                if (!str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        });

        $serializedLabs = $filtered
            ->map(fn (VirtualLab $lab) => $this->serializeLab($lab, $completedIds, false))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data'    => [
                'rooms'         => $rooms,
                'visual_boards' => $visualBoards,
                'labs'          => $serializedLabs,
                'total_count'   => $allLabs->count(),
            ],
        ]);
    }

    /**
     * GET /api/v1/student/simlab/{slug}
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $lab = VirtualLab::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $completedIds = [];
        try {
            if (Schema::hasTable('reputation_logs')) {
                $exists = ReputationLog::where('user_id', $user->id)
                    ->where('reference_type', VirtualLab::class)
                    ->where('reference_id', $lab->id)
                    ->exists();
                if ($exists) {
                    $completedIds[$lab->id] = true;
                }
            }
        } catch (\Throwable $e) {
            $completedIds = [];
        }

        return response()->json([
            'success' => true,
            'data'    => $this->serializeLab($lab, $completedIds, true),
        ]);
    }

    /**
     * POST /api/v1/student/simlab/{lab}/complete-challenge
     */
    public function completeChallenge(Request $request, VirtualLab $lab): JsonResponse
    {
        $validated = $request->validate([
            'selected_index' => 'required|integer|min:0|max:10',
        ]);

        $user = $request->user();
        $tc = $lab->theory_and_challenge;
        $correctIdx = (int) ($tc['answer_idx'] ?? 0);
        $isCorrect = (int) $validated['selected_index'] === $correctIdx;

        if (!$isCorrect) {
            return response()->json([
                'success' => true,
                'data'    => [
                    'correct'           => false,
                    'already_completed' => false,
                    'points_awarded'    => 0,
                    'solution'          => (string) ($tc['solution'] ?? ''),
                ],
            ]);
        }

        $already = false;
        $awarded = 0;

        try {
            if (Schema::hasTable('reputation_logs')) {
                $already = ReputationLog::where('user_id', $user->id)
                    ->where('reference_type', VirtualLab::class)
                    ->where('reference_id', $lab->id)
                    ->exists();

                if (!$already) {
                    ReputationLog::log(
                        $user->id,
                        15,
                        'academic',
                        'Menyelesaikan Tantangan HOTS SimLab: ' . $lab->title,
                        $lab
                    );
                    $awarded = 15;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('SimLab completeChallenge reputation log warning: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'correct'           => true,
                'already_completed' => $already,
                'points_awarded'    => $awarded,
                'solution'          => (string) ($tc['solution'] ?? ''),
            ],
        ]);
    }
}
