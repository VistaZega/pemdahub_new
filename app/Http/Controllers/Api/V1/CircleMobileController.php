<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CircleBattleVote;
use App\Models\CircleComment;
use App\Models\CircleCommunity;
use App\Models\CircleCommunityMember;
use App\Models\CirclePoll;
use App\Models\CirclePollOption;
use App\Models\CirclePollVote;
use App\Models\CirclePost;
use App\Models\CirclePostMedia;
use App\Models\CircleReaction;
use App\Models\CircleRiddleGuess;
use App\Models\Notification;
use App\Models\User;
use App\Services\CircleCommunityService;
use App\Services\CirclePointService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CircleMobileController extends Controller
{
    /**
     * Feed PembdaCIRCLE (FYP, Portofolio, Wall, Interaktif, Live, atau filter Komunitas).
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        CirclePost::expireStaleLivePosts();

        $communityService = app(CircleCommunityService::class);
        $communityService->syncUserCommunities($user);

        $tab = (string) $request->query('tab', 'all');
        $communityId = $request->integer('community_id');
        $search = trim((string) $request->query('q', ''));
        $perPage = min(max($request->integer('per_page', 12), 5), 25);

        $query = CirclePost::with([
            'user.circleProfile',
            'user.school',
            'user.student.classroom',
            'community',
            'media',
            'reactions',
            'poll.options',
            'poll.votes',
            'battleVotes',
            'solvedBy',
        ])
            ->active()
            ->meaningful()
            ->publicVisible();

        if ($communityId > 0) {
            $query->where('community_id', $communityId);
        }

        if ($search !== '') {
            $query->where(function ($sq) use ($search) {
                $sq->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('location_tag', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    })
                    ->orWhereHas('community', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($tab === 'portfolio') {
            $query->where('tab_category', 'portfolio');
        } elseif ($tab === 'wall') {
            $query->where('tab_category', 'wall');
        } elseif ($tab === 'live') {
            $query->where(function ($q) {
                $q->whereIn('post_type', ['live', 'report']);
                if (Schema::hasColumn('circle_posts', 'is_live')) {
                    $q->orWhere('is_live', true);
                }
            });
        } elseif ($tab === 'interactive') {
            $query->where(function ($q) {
                if (Schema::hasColumn('circle_posts', 'interactive_type')) {
                    $q->where('interactive_type', '!=', 'none');
                }
                $q->orWhereHas('poll');
            });
        }

        $paginator = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $posts = $paginator->getCollection()
            ->map(fn (CirclePost $post) => $this->formatPost($post, (int) $user->id))
            ->values();

        $myCommunities = [];
        if (Schema::hasTable('circle_communities') && Schema::hasTable('circle_community_members')) {
            $myCommunities = CircleCommunity::whereHas('members', fn ($q) => $q->where('user_id', $user->id))
                ->orderByDesc('is_official')
                ->orderBy('name')
                ->get()
                ->map(fn (CircleCommunity $c) => $this->formatCommunity($c, true))
                ->values()
                ->all();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'posts' => $posts,
                'current_page' => $paginator->currentPage(),
                'has_more' => $paginator->hasMorePages(),
                'my_communities' => $myCommunities,
            ],
        ]);
    }

    /**
     * Daftar semua komunitas/grup PembdaCIRCLE yang bisa dilihat/diikuti.
     */
    public function communities(Request $request): JsonResponse
    {
        $user = $request->user();
        app(CircleCommunityService::class)->syncUserCommunities($user);

        if (!Schema::hasTable('circle_communities')) {
            return response()->json(['success' => true, 'data' => ['communities' => []]]);
        }

        $joinedIds = CircleCommunityMember::where('user_id', $user->id)
            ->pluck('community_id')
            ->all();

        $communities = CircleCommunity::publicVisible()
            ->orderByDesc('is_official')
            ->orderByDesc('members_count')
            ->limit(50)
            ->get()
            ->map(fn (CircleCommunity $c) => $this->formatCommunity($c, in_array($c->id, $joinedIds, true)))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'communities' => $communities,
            ],
        ]);
    }

    /**
     * Gabung komunitas PembdaCIRCLE.
     */
    public function joinCommunity(Request $request, CircleCommunity $community): JsonResponse
    {
        $user = $request->user();
        $svc = app(CircleCommunityService::class);

        if ($community->extracurricular_id && $user->student && $community->extracurricular) {
            try {
                app(\App\Services\ExtracurricularService::class)->claimMembership(
                    $user->student,
                    $community->extracurricular,
                    'anggota'
                );
            } catch (\Throwable $e) {
                // abaikan
            }
        }

        $svc->enrollUser($community->id, $user->id, 'member');
        $svc->refreshCommunityCount($community->id);
        $community->refresh();

        return response()->json([
            'success' => true,
            'message' => "Selamat! Kamu bergabung di {$community->name}.",
            'data' => [
                'community' => $this->formatCommunity($community, true),
            ],
        ]);
    }

    /**
     * Keluar dari komunitas PembdaCIRCLE.
     */
    public function leaveCommunity(Request $request, CircleCommunity $community): JsonResponse
    {
        $user = $request->user();

        CircleCommunityMember::where('community_id', $community->id)
            ->where('user_id', $user->id)
            ->delete();

        app(CircleCommunityService::class)->refreshCommunityCount($community->id);
        $community->refresh();

        return response()->json([
            'success' => true,
            'message' => "Kamu telah keluar dari {$community->name}.",
            'data' => [
                'community' => $this->formatCommunity($community, false),
            ],
        ]);
    }

    /**
     * Buat postingan baru PembdaCIRCLE dari aplikasi mobile.
     */
    public function storePost(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'mode' => 'required|in:status,portfolio,poll,battle,riddle',
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string|max:5000',
            'community_id' => 'nullable|exists:circle_communities,id',
            'mood_emoji' => 'nullable|string|max:16',
            'mood_text' => 'nullable|string|max:100',
            'media' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:15360',
            'poll_question' => 'nullable|string|max:255',
            'poll_options' => 'nullable',
            'battle_a_title' => 'nullable|string|max:100',
            'battle_b_title' => 'nullable|string|max:100',
            'riddle_answer' => 'nullable|string|max:255',
            'riddle_hint' => 'nullable|string|max:255',
        ]);

        $mode = $validated['mode'];
        $cleanTitle = trim((string) ($validated['title'] ?? ''));
        $cleanContent = trim((string) ($validated['content'] ?? ''));
        $hasMedia = $request->hasFile('media') && $request->file('media')->isValid();

        $tabCategory = 'wall';
        $postType = 'status';
        $interactiveType = 'none';
        $interactiveData = null;

        if ($mode === 'portfolio') {
            if (mb_strlen($cleanTitle) < 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Karya Portofolio wajib memiliki judul minimal 5 karakter.',
                ], 422);
            }
            if (mb_strlen($cleanContent) < 10 && !$hasMedia) {
                return response()->json([
                    'success' => false,
                    'message' => 'Isi deskripsi karya minimal 10 karakter atau lampirkan foto karya.',
                ], 422);
            }
            $tabCategory = 'portfolio';
            $postType = 'project';
        } elseif ($mode === 'poll') {
            $pollQuestion = trim((string) ($validated['poll_question'] ?? ''));
            $rawOptions = $request->input('poll_options');
            if (is_string($rawOptions)) {
                $decoded = json_decode($rawOptions, true);
                $rawOptions = is_array($decoded) ? $decoded : explode("\n", $rawOptions);
            }
            $pollOptions = is_array($rawOptions)
                ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $rawOptions), fn ($v) => $v !== ''))
                : [];
            if ($pollQuestion === '' || count($pollOptions) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Polling wajib mengisi pertanyaan dan minimal 2 pilihan jawaban.',
                ], 422);
            }
        } elseif ($mode === 'battle') {
            $aTitle = trim((string) ($validated['battle_a_title'] ?? ''));
            $bTitle = trim((string) ($validated['battle_b_title'] ?? ''));
            if ($aTitle === '' || $bTitle === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Battle 1v1 wajib mengisi Pilihan A dan Pilihan B.',
                ], 422);
            }
            $interactiveType = 'battle';
            $interactiveData = [
                'a_title' => $aTitle,
                'b_title' => $bTitle,
            ];
        } elseif ($mode === 'riddle') {
            $answer = trim((string) ($validated['riddle_answer'] ?? ''));
            if (mb_strlen($cleanContent) < 5 || $answer === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Teka-teki wajib mengisi pertanyaan minimal 5 karakter dan jawaban rahasia.',
                ], 422);
            }
            $cleanAnswer = preg_replace('/[^a-z0-9]/', '', strtolower($answer));
            $interactiveType = 'riddle';
            $interactiveData = [
                'clean_hash' => hash('sha256', (string) $cleanAnswer),
                'raw_answer' => $answer,
                'hint' => trim((string) ($validated['riddle_hint'] ?? '')),
            ];
        } else {
            if ($cleanContent === '' && !$hasMedia) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tuliskan sesuatu atau lampirkan foto sebelum memposting.',
                ], 422);
            }
        }

        $post = CirclePost::create([
            'user_id' => $user->id,
            'school_id' => $user->school_id ?? $user->student?->school_id,
            'community_id' => $validated['community_id'] ?? null,
            'tab_category' => $tabCategory,
            'post_type' => $postType,
            'interactive_type' => $interactiveType,
            'interactive_data' => $interactiveData,
            'title' => $cleanTitle !== '' ? $cleanTitle : null,
            'content' => $cleanContent,
            'mood_emoji' => $validated['mood_emoji'] ?? null,
            'mood_text' => $validated['mood_text'] ?? null,
            'visibility' => 'public',
        ]);

        if ($hasMedia) {
            $file = $request->file('media');
            $path = $file->store('circle/media', 'public');
            CirclePostMedia::create([
                'circle_post_id' => $post->id,
                'media_type' => 'image',
                'file_path' => $path,
                'order' => 0,
            ]);
        }

        if ($mode === 'poll') {
            $poll = CirclePoll::create([
                'circle_post_id' => $post->id,
                'question' => trim((string) $validated['poll_question']),
            ]);
            foreach (array_slice($pollOptions, 0, 5) as $optText) {
                CirclePollOption::create([
                    'circle_poll_id' => $poll->id,
                    'option_text' => $optText,
                    'votes_count' => 0,
                ]);
            }
        }

        if (!empty($post->community_id)) {
            CircleCommunity::where('id', $post->community_id)->increment('posts_count');
        }

        $post->load([
            'user.circleProfile',
            'user.school',
            'user.student.classroom',
            'community',
            'media',
            'reactions',
            'poll.options',
            'poll.votes',
            'battleVotes',
            'solvedBy',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Postingan PembdaCIRCLE berhasil diterbitkan!',
            'data' => [
                'post' => $this->formatPost($post, (int) $user->id),
            ],
        ]);
    }

    /**
     * Hapus postingan milik sendiri (atau superadmin).
     */
    public function destroyPost(Request $request, CirclePost $post): JsonResponse
    {
        $user = $request->user();
        if ((int) $post->user_id !== (int) $user->id && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak menghapus postingan ini.',
            ], 403);
        }

        if ($post->community_id) {
            CircleCommunity::where('id', $post->community_id)
                ->where('posts_count', '>', 0)
                ->decrement('posts_count');
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dihapus.',
        ]);
    }

    /**
     * Toggle reaksi apresiasi pada postingan (+ poin apresiasi CirclePointService).
     */
    public function toggleReaction(Request $request, CirclePost $post): JsonResponse
    {
        $request->validate([
            'reaction_type' => 'required|in:lit,clap,nongki,love,proud_parent',
        ]);

        $user = $request->user();
        $reactionType = (string) $request->input('reaction_type');
        $existing = CircleReaction::where('circle_post_id', $post->id)
            ->where('user_id', $user->id)
            ->first();

        $pointsAwarded = 0;
        $myReaction = $reactionType;

        if ($existing) {
            if ($existing->reaction_type === $reactionType) {
                CirclePointService::revokeReaction($post, $existing);
                $existing->delete();
                if ($post->likes_count > 0) {
                    $post->decrement('likes_count');
                }
                $status = 'removed';
                $myReaction = null;
            } else {
                $existing->update(['reaction_type' => $reactionType]);
                $pointsAwarded = CirclePointService::awardReaction($post, $existing, $user);
                $status = 'updated';
            }
        } else {
            $newReaction = CircleReaction::create([
                'circle_post_id' => $post->id,
                'user_id' => $user->id,
                'reaction_type' => $reactionType,
                'created_at' => now(),
            ]);
            $post->increment('likes_count');
            $status = 'added';
            $pointsAwarded = CirclePointService::awardReaction($post, $newReaction, $user);

            if ($post->user_id && (int) $post->user_id !== (int) $user->id) {
                try {
                    $emoji = match ($reactionType) {
                        'lit' => '🔥 Menyala!',
                        'clap' => '👏 Keren Pol!',
                        'nongki' => '💡 Memicu Ide!',
                        'love' => '❤️ Bangga!',
                        'proud_parent' => '🌟 Doa Orang Tua!',
                        default => '✨ Apresiasi',
                    };
                    $postTitle = $post->title ? "\"{$post->title}\"" : 'postinganmu';
                    $ptsSuffix = $pointsAwarded > 0 ? " (+{$pointsAwarded} Poin Apresiasi ⚡)" : '';
                    Notification::create([
                        'user_id' => $post->user_id,
                        'type' => 'circle_reaction',
                        'title' => "Apresiasi {$emoji}{$ptsSuffix}",
                        'message' => "{$user->name} memberikan apresiasi pada {$postTitle}{$ptsSuffix}.",
                        'related_model' => 'CirclePost',
                        'related_id' => $post->id,
                        'is_read' => false,
                    ]);
                } catch (\Throwable $e) {
                    // abaikan kegagalan notifikasi
                }
            }
        }

        $post->load('reactions');
        $reactionCounts = $this->countReactions($post);

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $status,
                'my_reaction' => $myReaction,
                'likes_count' => (int) $post->fresh()->likes_count,
                'reaction_counts' => $reactionCounts,
                'points_awarded' => $pointsAwarded,
            ],
        ]);
    }

    /**
     * Daftar komentar postingan PembdaCIRCLE.
     */
    public function comments(CirclePost $post): JsonResponse
    {
        $comments = CircleComment::with('user')
            ->where('circle_post_id', $post->id)
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->map(fn (CircleComment $c) => [
                'id' => (int) $c->id,
                'author_name' => (string) ($c->user?->name ?? $c->author_name ?? 'Warga Pembda'),
                'author_avatar' => $this->resolveUserAvatar($c->user),
                'comment_text' => (string) $c->comment_text,
                'created_at_human' => $c->created_at?->diffForHumans() ?? 'baru saja',
            ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'comments' => $comments,
                'comments_count' => (int) $post->comments_count,
            ],
        ]);
    }

    /**
     * Kirim komentar baru pada postingan PembdaCIRCLE.
     */
    public function storeComment(Request $request, CirclePost $post): JsonResponse
    {
        $validated = $request->validate([
            'comment_text' => 'required|string|max:1000',
        ]);

        $user = $request->user();
        $comment = CircleComment::create([
            'circle_post_id' => $post->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'is_guest' => false,
            'comment_text' => trim($validated['comment_text']),
        ]);

        $post->increment('comments_count');
        $pointsAwarded = CirclePointService::awardComment($post, $comment, $user);

        if ($post->user_id && (int) $post->user_id !== (int) $user->id) {
            try {
                $postTitle = $post->title ? "\"{$post->title}\"" : 'karyamu';
                $ptsSuffix = $pointsAwarded > 0 ? " (+{$pointsAwarded} Poin Respon ⚡)" : '';
                Notification::create([
                    'user_id' => $post->user_id,
                    'type' => 'circle_comment',
                    'title' => "Komentar Baru di PembdaCIRCLE 💬{$ptsSuffix}",
                    'message' => "{$user->name} mengomentari {$postTitle}: \"" . Str::limit($comment->comment_text, 60) . "\"{$ptsSuffix}",
                    'related_model' => 'CirclePost',
                    'related_id' => $post->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                // abaikan
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'comment' => [
                    'id' => (int) $comment->id,
                    'author_name' => (string) $user->name,
                    'author_avatar' => $this->resolveUserAvatar($user),
                    'comment_text' => (string) $comment->comment_text,
                    'created_at_human' => 'baru saja',
                ],
                'comments_count' => (int) $post->fresh()->comments_count,
                'points_awarded' => $pointsAwarded,
            ],
        ]);
    }

    /**
     * Vote pada polling PembdaCIRCLE.
     */
    public function votePoll(Request $request, CirclePoll $poll): JsonResponse
    {
        $validated = $request->validate([
            'circle_poll_option_id' => 'required|exists:circle_poll_options,id',
        ]);

        $user = $request->user();
        $existing = CirclePollVote::where('circle_poll_id', $poll->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah memberikan suara pada polling ini!',
            ], 422);
        }

        $vote = CirclePollVote::create([
            'circle_poll_id' => $poll->id,
            'circle_poll_option_id' => (int) $validated['circle_poll_option_id'],
            'user_id' => $user->id,
        ]);

        CirclePollOption::where('id', $validated['circle_poll_option_id'])->increment('votes_count');
        $poll->load(['options', 'votes', 'post']);

        if ($poll->post) {
            CirclePointService::awardPollVote($poll->post, $vote, $user);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'poll' => $this->formatPoll($poll, (int) $user->id),
            ],
        ]);
    }

    /**
     * Vote pada Battle 1v1 PembdaCIRCLE.
     */
    public function voteBattle(Request $request, CirclePost $post): JsonResponse
    {
        if (!$post->isBattle()) {
            return response()->json([
                'success' => false,
                'message' => 'Postingan ini bukan arena battle.',
            ], 400);
        }

        $option = strtolower(trim((string) $request->input('option', '')));
        if (!in_array($option, ['a', 'b'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilihan duel harus a atau b.',
            ], 422);
        }

        $user = $request->user();
        $vote = CircleBattleVote::updateOrCreate(
            ['circle_post_id' => $post->id, 'user_id' => $user->id],
            ['chosen_option' => $option]
        );

        CirclePointService::awardBattleVote($post, $vote, $user);
        $stats = $post->fresh(['battleVotes'])->getBattleStats((int) $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Suaramu tercatat dalam duel ini!',
            'data' => [
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * Tebak jawaban Teka-Teki (Riddle) PembdaCIRCLE.
     */
    public function guessRiddle(Request $request, CirclePost $post): JsonResponse
    {
        if (!$post->isRiddle()) {
            return response()->json([
                'success' => false,
                'message' => 'Postingan ini bukan teka-teki.',
            ], 400);
        }

        $user = $request->user();
        if ((int) $post->user_id === (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu pembuat teka-teki ini! Biarkan temanmu yang menebak ya.',
            ], 422);
        }

        if ($post->is_solved) {
            return response()->json([
                'success' => false,
                'message' => 'Teka-teki ini sudah dipecahkan oleh ' . ($post->solvedBy?->name ?? 'warga sekolah') . '!',
            ], 422);
        }

        $guessRaw = trim((string) $request->input('guess', ''));
        if ($guessRaw === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan jawaban tebakanmu terlebih dahulu.',
            ], 422);
        }

        $cleanGuess = preg_replace('/[^a-z0-9]/', '', strtolower($guessRaw));
        $correctHash = $post->interactive_data['clean_hash'] ?? null;
        $rawAnswer = $post->interactive_data['raw_answer'] ?? null;

        $isCorrect = false;
        if ($correctHash && hash('sha256', (string) $cleanGuess) === $correctHash) {
            $isCorrect = true;
        } elseif ($rawAnswer && preg_replace('/[^a-z0-9]/', '', strtolower((string) $rawAnswer)) === $cleanGuess) {
            $isCorrect = true;
        }

        $guessRecord = CircleRiddleGuess::create([
            'circle_post_id' => $post->id,
            'user_id' => $user->id,
            'guess_text' => Str::limit($guessRaw, 100),
            'is_correct' => $isCorrect,
        ]);

        if ($isCorrect) {
            $post->update([
                'is_solved' => true,
                'solved_by_user_id' => $user->id,
                'solved_at' => now(),
            ]);

            $pointResult = CirclePointService::awardRiddleGuess($post, $guessRecord, $user);

            if ($post->user_id && (int) $post->user_id !== (int) $user->id) {
                try {
                    Notification::create([
                        'user_id' => $post->user_id,
                        'type' => 'circle_riddle_solved',
                        'title' => '🎉 Teka-Tekimu Terpecahkan! (+20 Poin Kreator)',
                        'message' => "{$user->name} berhasil menebak dengan tepat: \"{$guessRaw}\"!",
                        'related_model' => 'CirclePost',
                        'related_id' => $post->id,
                        'is_read' => false,
                    ]);
                } catch (\Throwable $e) {
                    // abaikan
                }
            }

            return response()->json([
                'success' => true,
                'message' => '🎉 BINGO! Jawabanmu tepat! (+15 Poin Detektif Logika)',
                'data' => [
                    'is_correct' => true,
                    'is_solved' => true,
                    'solver_name' => (string) $user->name,
                    'points_earned' => (int) ($pointResult['awarded_guesser'] ?? 15),
                ],
            ]);
        }

        CirclePointService::awardRiddleGuess($post, $guessRecord, $user);

        return response()->json([
            'success' => true,
            'message' => "Tebakan \"{$guessRaw}\" belum tepat, coba lagi!",
            'data' => [
                'is_correct' => false,
                'is_solved' => false,
                'solver_name' => null,
                'points_earned' => 0,
            ],
        ]);
    }

    protected function formatPost(CirclePost $post, int $userId): array
    {
        $author = $post->user;
        $classroomName = $author?->student?->classroom?->class_name
            ?? $author?->student?->classroom?->name
            ?? null;
        $schoolName = $author?->school?->name ?? null;
        $authorBadge = $classroomName ?: ($schoolName ?: ucfirst((string) ($author?->role ?? 'Warga Pembda')));

        $myReaction = $post->reactions->firstWhere('user_id', $userId)?->reaction_type;
        $reactionCounts = $this->countReactions($post);

        $mediaList = $post->media->map(fn (CirclePostMedia $m) => [
            'id' => (int) $m->id,
            'media_type' => (string) $m->media_type,
            'url' => (string) $m->url,
            'thumbnail_url' => (string) $m->thumbnail_url,
        ])->values()->all();

        $battle = null;
        if ($post->isBattle()) {
            $battle = [
                'title_a' => (string) ($post->interactive_data['a_title'] ?? 'Tim A'),
                'title_b' => (string) ($post->interactive_data['b_title'] ?? 'Tim B'),
                'stats' => $post->getBattleStats($userId),
            ];
        }

        $riddle = null;
        if ($post->isRiddle()) {
            $riddle = [
                'hint' => (string) ($post->interactive_data['hint'] ?? ''),
                'is_solved' => (bool) $post->is_solved,
                'solved_by_name' => $post->solvedBy?->name,
            ];
        }

        return [
            'id' => (int) $post->id,
            'user_id' => (int) $post->user_id,
            'is_owner' => (int) $post->user_id === $userId,
            'author_name' => (string) ($author?->circleProfile?->nickname ?: $author?->name ?: 'Warga Pembda'),
            'author_avatar' => $this->resolveUserAvatar($author),
            'author_badge' => (string) $authorBadge,
            'community_id' => $post->community_id ? (int) $post->community_id : null,
            'community_name' => $post->community?->name,
            'community_icon' => $post->community?->icon,
            'post_type' => (string) $post->post_type,
            'tab_category' => (string) $post->tab_category,
            'interactive_type' => (string) ($post->interactive_type ?? 'none'),
            'title' => $post->title,
            'content' => trim(strip_tags((string) ($post->content ?? ''))),
            'mood_emoji' => $post->mood_emoji,
            'mood_text' => $post->mood_text,
            'location_tag' => $post->location_tag,
            'is_live' => (bool) $post->is_live,
            'live_stream_url' => $post->live_stream_url,
            'is_pinned' => (bool) $post->is_pinned,
            'likes_count' => (int) $post->likes_count,
            'comments_count' => (int) $post->comments_count,
            'created_at_human' => $post->created_at?->diffForHumans() ?? 'baru saja',
            'my_reaction' => $myReaction,
            'reaction_counts' => $reactionCounts,
            'media' => $mediaList,
            'poll' => $post->poll ? $this->formatPoll($post->poll, $userId) : null,
            'battle' => $battle,
            'riddle' => $riddle,
        ];
    }

    protected function formatPoll(CirclePoll $poll, int $userId): array
    {
        $totalVotes = max(0, $poll->totalVotes());
        $myOptionId = $poll->votes->firstWhere('user_id', $userId)?->circle_poll_option_id;

        return [
            'id' => (int) $poll->id,
            'question' => (string) $poll->question,
            'total_votes' => $totalVotes,
            'my_option_id' => $myOptionId ? (int) $myOptionId : null,
            'options' => $poll->options->map(fn (CirclePollOption $opt) => [
                'id' => (int) $opt->id,
                'option_text' => (string) $opt->option_text,
                'votes_count' => (int) $opt->votes_count,
                'percentage' => $totalVotes > 0 ? (int) round(($opt->votes_count / $totalVotes) * 100) : 0,
            ])->values()->all(),
        ];
    }

    protected function formatCommunity(CircleCommunity $c, bool $isMember): array
    {
        $typeMeta = CircleCommunity::TYPES[$c->type] ?? null;

        return [
            'id' => (int) $c->id,
            'name' => (string) $c->name,
            'slug' => (string) $c->slug,
            'description' => (string) ($c->description ?? ''),
            'type' => (string) $c->type,
            'type_label' => (string) ($typeMeta['short'] ?? ucfirst((string) $c->type)),
            'icon' => (string) ($c->icon ?: ($typeMeta['icon'] ?? '🌟')),
            'members_count' => (int) $c->members_count,
            'posts_count' => (int) $c->posts_count,
            'is_official' => (bool) $c->is_official,
            'is_member' => $isMember,
        ];
    }

    protected function countReactions(CirclePost $post): array
    {
        $counts = [
            'lit' => 0,
            'clap' => 0,
            'nongki' => 0,
            'love' => 0,
            'proud_parent' => 0,
        ];
        foreach ($post->reactions as $r) {
            if (isset($counts[$r->reaction_type])) {
                $counts[$r->reaction_type]++;
            }
        }
        return $counts;
    }

    protected function resolveUserAvatar(?User $user): ?string
    {
        if (!$user) {
            return null;
        }
        $photo = $user->photo ?: ($user->student?->photo ?? null);
        if (empty($photo)) {
            return null;
        }
        return str_starts_with($photo, 'http') ? $photo : asset('storage/' . ltrim($photo, '/'));
    }
}
