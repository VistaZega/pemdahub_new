<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AiStudentAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentAiMobileController extends Controller
{
    public function __construct(protected AiStudentAssistantService $aiService)
    {
    }

    /**
     * Ambil daftar percakapan, pesan aktif, dan info kuota harian siswa.
     */
    public function overview(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $conversations = DB::table('ai_conversations')
            ->where('student_id', $student->id)
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get()
            ->map(fn ($c) => [
                'id' => (int) $c->id,
                'mode' => (string) $c->mode,
                'title' => (string) $c->title,
                'updated_at' => (string) $c->updated_at,
            ])
            ->values();

        $activeId = $request->query('conversation_id');
        $activeConversation = $activeId
            ? $conversations->firstWhere('id', (int) $activeId)
            : $conversations->first();

        $messages = [];
        if ($activeConversation) {
            $messages = DB::table('ai_messages')
                ->where('conversation_id', $activeConversation['id'])
                ->orderBy('id')
                ->get()
                ->map(function ($m) {
                    $meta = $m->metadata ? json_decode((string) $m->metadata, true) : null;
                    $imgUrl = is_array($meta) && !empty($meta['image_url'])
                        ? (str_starts_with($meta['image_url'], 'http')
                            ? $meta['image_url']
                            : url($meta['image_url']))
                        : null;

                    return [
                        'id' => (int) $m->id,
                        'sender' => (string) $m->sender,
                        'message' => (string) $m->message,
                        'image_url' => $imgUrl,
                        'created_at' => $m->created_at ? date('H:i', strtotime((string) $m->created_at)) : '',
                    ];
                })
                ->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'conversations' => $conversations,
                'active_conversation' => $activeConversation,
                'messages' => $messages,
                'usage' => $this->aiService->getUsageInfo($student->id),
            ],
        ]);
    }

    /**
     * Buat sesi percakapan AI baru.
     */
    public function newConversation(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $validated = $request->validate([
            'mode' => 'required|in:tutor,bk_consultation,lms_assistant',
            'title' => 'nullable|string|max:100',
        ]);

        $modeTitles = [
            'tutor' => 'Tutor Akademik AI',
            'bk_consultation' => 'Konsultasi BK & Karir',
            'lms_assistant' => 'Asisten Belajar LMS',
        ];

        $title = $validated['title'] ?? ($modeTitles[$validated['mode']] ?? 'Percakapan AI');
        $conversationId = DB::table('ai_conversations')->insertGetId([
            'student_id' => $student->id,
            'mode' => $validated['mode'],
            'title' => $title,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $conversationId,
                'mode' => $validated['mode'],
                'title' => $title,
            ],
        ]);
    }

    /**
     * Kirim pesan (dan opsional foto soal) ke Pembda AI Tutor.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return $this->studentNotFoundResponse();
        }

        $validated = $request->validate([
            'conversation_id' => 'nullable|integer',
            'mode' => 'required|in:tutor,bk_consultation,lms_assistant',
            'message' => 'nullable|string|max:3000',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
        ]);

        $messageText = trim((string) ($validated['message'] ?? ''));
        if ($messageText === '' && !$request->hasFile('image')) {
            return response()->json([
                'success' => false,
                'message' => 'Pesan atau foto soal tidak boleh kosong.',
            ], 422);
        }
        if ($messageText === '' && $request->hasFile('image')) {
            $messageText = 'Tolong bantu jelaskan dan selesaikan soal pada gambar ini langkah demi langkah.';
        }

        $imageUrl = null;
        $imageDataUri = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $rawBytes = file_get_contents($file->getRealPath());
            if ($rawBytes !== false) {
                $imageDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawBytes);
            }
            $storedPath = $file->store('ai-uploads/' . $student->id, 'public');
            $imageUrl = url(Storage::url($storedPath));
        }

        $conversation = null;
        if (!empty($validated['conversation_id'])) {
            $conversation = DB::table('ai_conversations')
                ->where('id', (int) $validated['conversation_id'])
                ->where('student_id', $student->id)
                ->first();
        }

        if (!$conversation) {
            $conversationId = DB::table('ai_conversations')->insertGetId([
                'student_id' => $student->id,
                'mode' => $validated['mode'],
                'title' => Str::limit($messageText, 35, '...') ?: 'Percakapan Baru',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $conversation = DB::table('ai_conversations')->where('id', $conversationId)->first();
        }

        $history = DB::table('ai_messages')
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->take(10)
            ->get()
            ->reverse()
            ->values()
            ->map(fn ($h) => [
                'sender' => $h->sender,
                'message' => $h->message,
            ])
            ->toArray();

        $metadata = $imageUrl ? json_encode(['image_url' => $imageUrl]) : null;
        DB::table('ai_messages')->insert([
            'conversation_id' => $conversation->id,
            'sender' => 'student',
            'message' => $messageText,
            'metadata' => $metadata,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $aiResponse = $this->aiService->generateResponse(
            $student,
            $messageText,
            $conversation->mode,
            $history,
            $imageDataUri
        );

        if (empty($aiResponse['success'])) {
            return response()->json([
                'success' => false,
                'message' => $aiResponse['message'] ?? 'AI sedang sibuk, coba lagi.',
                'is_quota_error' => $aiResponse['is_quota_error'] ?? false,
            ], 422);
        }

        $aiMsgId = DB::table('ai_messages')->insertGetId([
            'conversation_id' => $conversation->id,
            'sender' => 'ai',
            'message' => $aiResponse['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ai_conversations')
            ->where('id', $conversation->id)
            ->update(['updated_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => [
                'conversation_id' => (int) $conversation->id,
                'image_url' => $imageUrl,
                'ai_message' => [
                    'id' => (int) $aiMsgId,
                    'sender' => 'ai',
                    'message' => (string) $aiResponse['message'],
                    'created_at' => now()->format('H:i'),
                ],
                'usage' => $this->aiService->getUsageInfo($student->id),
            ],
        ]);
    }

    protected function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'major'])->where('user_id', $user->id)->first();
    }

    protected function studentNotFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Data profil siswa tidak ditemukan untuk akun ini.',
        ], 404);
    }
}
