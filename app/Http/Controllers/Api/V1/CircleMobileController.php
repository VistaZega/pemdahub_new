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
use App\Models\CircleProfile;
use App\Models\CircleProfileGuestbook;
use App\Models\CircleProfileVisitor;
use App\Models\CircleReaction;
use App\Models\CircleRiddleGuess;
use App\Models\CircleSkillEndorsement;
use App\Models\FinalProject;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Reputation;
use App\Models\ReputationLog;
use App\Models\School;
use App\Models\StudentCounselingRecord;
use App\Models\User;
use App\Services\CircleCommunityService;
use App\Services\CirclePointService;
use App\Services\GeminiService;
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
            ->publicVisible()
            ->where('post_type', '!=', 'story');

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

        if ($tab === 'all') {
            $query->orderByDesc('is_pinned')
                ->orderByRaw(
                    "(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) DESC, (likes_count * 2 + comments_count * 3 + CASE WHEN tab_category = 'portfolio' OR interactive_type != 'none' THEN 4 ELSE 0 END) DESC, created_at DESC",
                    [now()->subDays(3)]
                );
        } else {
            $query->orderByDesc('is_pinned')
                ->orderByDesc('created_at');
        }

        $paginator = $query->paginate($perPage);

        $posts = $paginator->getCollection()
            ->map(fn (CirclePost $post) => $this->formatPost($post, (int) $user->id))
            ->values();

        $stories = [];
        if ($paginator->currentPage() === 1) {
            $rawStories = CirclePost::with(['user.circleProfile', 'user.school', 'user.student.classroom', 'media'])
                ->where('post_type', 'story')
                ->where('expires_at', '>', now())
                ->orderByDesc('created_at')
                ->take(30)
                ->get();

            $stories = $rawStories->groupBy('user_id')->map(function ($items) {
                $first = $items->first();
                $author = $first?->user;
                $badge = $author?->student?->classroom?->name ?: ($author?->school?->name ?? 'Warga Pembda');

                return [
                    'user_id' => (int) ($first?->user_id ?? 0),
                    'author_name' => (string) ($author?->circleProfile?->nickname ?: ($author?->name ?? 'Warga Pembda')),
                    'author_avatar' => $this->resolveUserAvatar($author),
                    'author_badge' => (string) $badge,
                    'items' => $items->map(fn (CirclePost $s) => [
                        'id' => (int) $s->id,
                        'content' => trim(strip_tags((string) ($s->content ?? ''))),
                        'media_url' => $s->media->first()?->url,
                        'mood_emoji' => $s->mood_emoji,
                        'mood_text' => $s->mood_text,
                        'created_at_human' => $s->created_at?->diffForHumans() ?? 'baru saja',
                    ])->values()->all(),
                ];
            })->values()->all();
        }

        $unreadDmCount = 0;
        if (Schema::hasTable('messages')) {
            $unreadDmCount = Message::where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();
        }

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
                'stories' => $stories,
                'unread_dm_count' => $unreadDmCount,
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
            'mode' => 'required|in:status,portfolio,poll,battle,riddle,pantun,story',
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
        } elseif ($mode === 'pantun') {
            if (mb_strlen($cleanContent) < 15) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tuliskan bait pantun minimal 15 karakter.',
                ], 422);
            }
            $interactiveType = 'pantun';
        } elseif ($mode === 'story') {
            if ($cleanContent === '' && !$hasMedia) {
                return response()->json([
                    'success' => false,
                    'message' => 'Story 24 jam wajib berisi teks atau foto.',
                ], 422);
            }
            $tabCategory = 'wall';
            $postType = 'story';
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
            'expires_at' => $mode === 'story' ? now()->addHours(24) : null,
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

    /**
     * Wall Siswa / Profil Publik PembdaCIRCLE (@username / userId).
     */
    public function profile(Request $request, ?int $userId = null): JsonResponse
    {
        $viewer = $request->user();
        $targetUserId = $userId ?: (int) $viewer->id;
        $targetUser = User::with(['student.classroom', 'student.major', 'teacher', 'school'])->find($targetUserId);

        if (!$targetUser) {
            return response()->json(['success' => false, 'message' => 'Profil tidak ditemukan.'], 404);
        }

        CirclePost::expireStaleLivePosts();
        $profile = CircleProfile::getOrCreateForUser($targetUser);

        try {
            app(CircleCommunityService::class)->syncUserCommunities($targetUser);
        } catch (\Throwable $e) {
            // Abaikan jika sinkronisasi komunitas gagal sementara
        }

        $isOwner = (int) $viewer->id === (int) $targetUser->id;

        if (!$isOwner) {
            try {
                $profile->increment('views_count');
                if (Schema::hasTable('circle_profile_visitors')) {
                    $visitorRecord = CircleProfileVisitor::firstOrNew([
                        'circle_profile_id' => $profile->id,
                        'visitor_user_id' => $viewer->id,
                    ]);
                    $visitorRecord->visit_count = ($visitorRecord->visit_count ?? 0) + 1;
                    $visitorRecord->last_visited_at = now();
                    $visitorRecord->save();

                    CirclePointService::awardUniqueVisitor($profile, $visitorRecord, $viewer);
                }
            } catch (\Throwable $e) {
                // Abaikan error pencatatan kunjungan
            }
        }

        $reputation = Reputation::firstOrCreate(
            ['user_id' => $targetUser->id],
            ['total_points' => 0, 'level_name' => 'Newbie']
        );
        $userRank = Reputation::where('total_points', '>', $reputation->total_points)->count() + 1;

        $circlePoints = 0;
        $academicPoints = 0;
        $achievementPoints = 0;
        if (Schema::hasTable('reputation_logs')) {
            $logsByCat = ReputationLog::where('user_id', $targetUser->id)
                ->selectRaw('category, SUM(points) as sum_points')
                ->groupBy('category')
                ->get();
            foreach ($logsByCat as $row) {
                $meta = CirclePointService::getCategoryBadgeMeta((string) $row->category);
                if ($meta['group'] === 'circle') {
                    $circlePoints += (int) $row->sum_points;
                } elseif ($meta['group'] === 'academic') {
                    $academicPoints += (int) $row->sum_points;
                } elseif ($meta['group'] === 'achievement') {
                    $achievementPoints += (int) $row->sum_points;
                }
            }
        }

        $wallPosts = CirclePost::with(['user.circleProfile', 'user.school', 'user.student.classroom', 'community', 'media', 'reactions', 'poll.options', 'poll.votes', 'battleVotes', 'solvedBy'])
            ->where('user_id', $targetUser->id)
            ->where('tab_category', 'wall')
            ->where('post_type', '!=', 'story')
            ->active()
            ->meaningful()
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(25)
            ->get()
            ->map(fn (CirclePost $p) => $this->formatPost($p, (int) $viewer->id))
            ->values();

        $portfolioPosts = CirclePost::with(['user.circleProfile', 'user.school', 'user.student.classroom', 'community', 'media', 'reactions', 'poll.options', 'poll.votes', 'battleVotes', 'solvedBy'])
            ->where('user_id', $targetUser->id)
            ->where('tab_category', 'portfolio')
            ->active()
            ->meaningful()
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(25)
            ->get()
            ->map(fn (CirclePost $p) => $this->formatPost($p, (int) $viewer->id))
            ->values();

        $galleryMedia = CirclePostMedia::whereHas('post', function ($q) use ($targetUser) {
                $q->where('user_id', $targetUser->id)->active();
            })
            ->where('media_type', 'image')
            ->latest()
            ->take(30)
            ->get()
            ->map(fn (CirclePostMedia $m) => [
                'id' => (int) $m->id,
                'url' => (string) $m->url,
                'thumbnail_url' => (string) ($m->thumbnail_url ?: $m->url),
            ])
            ->values();

        $achievements = [];
        if ($targetUser->student) {
            $studentId = $targetUser->student->id;
            if (class_exists(StudentCounselingRecord::class) && Schema::hasTable('student_counseling_records')) {
                $recs = StudentCounselingRecord::where('student_id', $studentId)
                    ->where('record_type', 'penghargaan')
                    ->latest('incident_date')
                    ->take(10)
                    ->get();
                foreach ($recs as $r) {
                    $achievements[] = [
                        'kind' => 'Prestasi',
                        'title' => (string) ($r->title ?: $r->description ?: 'Penghargaan Siswa'),
                        'subtitle' => (string) ($r->level ?: $r->category ?: 'Penghargaan'),
                        'date' => $r->incident_date ? (string) $r->incident_date : '',
                    ];
                }
            }
            if (class_exists(FinalProject::class) && Schema::hasTable('final_projects')) {
                $fps = FinalProject::where('student_id', $studentId)
                    ->whereIn('status', ['submitted', 'approved', 'graded'])
                    ->latest()
                    ->take(6)
                    ->get();
                foreach ($fps as $fp) {
                    $achievements[] = [
                        'kind' => $fp->type === 'penelitian_ilmiah' ? 'Penelitian SMA' : 'Project SMK',
                        'title' => (string) $fp->title,
                        'subtitle' => $fp->final_score ? ('Nilai: ' . round((float) $fp->final_score)) : ucfirst((string) $fp->status),
                        'date' => $fp->created_at?->format('d M Y') ?? '',
                    ];
                }
            }
        }

        $endorsements = [];
        if (Schema::hasTable('circle_skill_endorsements')) {
            $endorsements = CircleSkillEndorsement::with('teacher')
                ->where('student_user_id', $targetUser->id)
                ->latest('created_at')
                ->take(15)
                ->get()
                ->map(fn (CircleSkillEndorsement $e) => [
                    'id' => (int) $e->id,
                    'skill_name' => (string) $e->skill_name,
                    'note' => (string) ($e->endorsement_note ?? ''),
                    'teacher_name' => (string) ($e->teacher?->name ?? 'Guru Pembda'),
                    'created_at_human' => $e->created_at?->diffForHumans() ?? '',
                ])
                ->values()
                ->all();
        }

        $guestbook = [];
        if (Schema::hasTable('circle_profile_guestbooks')) {
            $guestbook = CircleProfileGuestbook::with(['sender.circleProfile', 'sender.student.classroom', 'sender.school'])
                ->where('circle_profile_id', $profile->id)
                ->orderByDesc('is_pinned')
                ->latest()
                ->take(30)
                ->get()
                ->map(function (CircleProfileGuestbook $g) use ($viewer, $isOwner) {
                    $sender = $g->sender;
                    return [
                        'id' => (int) $g->id,
                        'sender_user_id' => (int) $g->sender_user_id,
                        'sender_name' => (string) ($sender?->circleProfile?->nickname ?: $sender?->name ?: 'Warga Pembda'),
                        'sender_avatar' => $this->resolveUserAvatar($sender),
                        'sender_badge' => (string) ($sender?->student?->classroom?->name ?: ($sender?->school?->name ?: '')),
                        'sticker_emoji' => (string) ($g->sticker_emoji ?: '✨'),
                        'sticker_label' => (string) ($g->sticker_label ?: ''),
                        'message' => (string) ($g->message ?? ''),
                        'is_pinned' => (bool) $g->is_pinned,
                        'created_at_human' => $g->created_at?->diffForHumans() ?? 'baru saja',
                        'can_delete' => $isOwner || (int) $g->sender_user_id === (int) $viewer->id,
                    ];
                })
                ->values()
                ->all();
        }

        $visitors = [];
        if (Schema::hasTable('circle_profile_visitors')) {
            $visitors = CircleProfileVisitor::with(['visitor.circleProfile', 'visitor.student.classroom', 'visitor.school'])
                ->where('circle_profile_id', $profile->id)
                ->latest('last_visited_at')
                ->take(15)
                ->get()
                ->map(function (CircleProfileVisitor $v) {
                    $vis = $v->visitor;
                    return [
                        'user_id' => (int) $v->visitor_user_id,
                        'name' => (string) ($vis?->circleProfile?->nickname ?: $vis?->name ?: 'Warga Pembda'),
                        'avatar' => $this->resolveUserAvatar($vis),
                        'badge' => (string) ($vis?->student?->classroom?->name ?: ($vis?->school?->name ?: '')),
                        'visit_count' => (int) $v->visit_count,
                        'last_visited_human' => $v->last_visited_at?->diffForHumans() ?? '',
                    ];
                })
                ->values()
                ->all();
        }

        $communities = [];
        if (Schema::hasTable('circle_communities')) {
            $communities = $targetUser->circleCommunities()
                ->orderByDesc('is_official')
                ->orderBy('name')
                ->get()
                ->map(fn (CircleCommunity $c) => $this->formatCommunity($c, true))
                ->values()
                ->all();
        }

        $roleBadge = $targetUser->student?->classroom?->name
            ?: ($targetUser->teacher ? 'Guru Pembda' : ($targetUser->school?->name ?? 'Warga Pembda'));

        $viewerCanEndorse = !$isOwner && $targetUser->student !== null && (
            in_array($viewer->role, ['guru', 'kepala_sekolah', 'superadmin', 'admin_sekolah'], true)
            || (method_exists($viewer, 'isGuru') && $viewer->isGuru())
            || (method_exists($viewer, 'isSuperAdmin') && $viewer->isSuperAdmin())
            || (method_exists($viewer, 'isAdminSekolah') && $viewer->isAdminSekolah())
        );

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => [
                    'user_id' => (int) $targetUser->id,
                    'is_owner' => $isOwner,
                    'viewer_can_endorse' => $viewerCanEndorse,
                    'username' => (string) ($profile->username ?: $targetUser->username),
                    'nickname' => (string) ($profile->nickname ?: explode(' ', (string) $targetUser->name)[0]),
                    'full_name' => (string) $targetUser->name,
                    'avatar' => $this->resolveUserAvatar($targetUser),
                    'school_name' => (string) ($targetUser->school?->name ?? 'Perguruan Pembda Nias'),
                    'classroom_name' => (string) ($targetUser->student?->classroom?->name ?? ''),
                    'role_badge' => (string) $roleBadge,
                    'bio' => (string) ($profile->bio ?? ''),
                    'theme_color' => (string) ($profile->theme_color ?: 'purple'),
                    'mood_emoji' => (string) ($profile->mood_emoji ?? ''),
                    'mood_text' => (string) ($profile->mood_text ?? ''),
                    'sticky_note_text' => (string) ($profile->sticky_note_text ?? ''),
                    'passions' => is_array($profile->passions) ? array_values($profile->passions) : [],
                    'views_count' => (int) ($profile->views_count ?? 0),
                    'total_points' => (int) $reputation->total_points,
                    'level_name' => (string) ($reputation->level_name ?: 'Newbie'),
                    'rank' => (int) $userRank,
                    'points_breakdown' => [
                        'circle' => $circlePoints,
                        'academic' => $academicPoints,
                        'achievement' => $achievementPoints,
                    ],
                ],
                'communities' => $communities,
                'wall_posts' => $wallPosts,
                'portfolio_posts' => $portfolioPosts,
                'gallery_media' => $galleryMedia,
                'achievements' => $achievements,
                'endorsements' => $endorsements,
                'guestbook' => $guestbook,
                'recent_visitors' => $visitors,
            ],
        ]);
    }

    /**
     * Perbarui profil Wall PembdaCIRCLE milik user login.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nickname' => 'nullable|string|max:40',
            'bio' => 'nullable|string|max:300',
            'mood_emoji' => 'nullable|string|max:16',
            'mood_text' => 'nullable|string|max:80',
            'sticky_note_text' => 'nullable|string|max:160',
            'theme_color' => 'nullable|string|max:24',
            'passions' => 'nullable|array|max:8',
            'passions.*' => 'string|max:30',
        ]);

        $profile = CircleProfile::getOrCreateForUser($request->user());
        $profile->fill([
            'nickname' => $validated['nickname'] ?? $profile->nickname,
            'bio' => $validated['bio'] ?? $profile->bio,
            'mood_emoji' => $validated['mood_emoji'] ?? $profile->mood_emoji,
            'mood_text' => $validated['mood_text'] ?? $profile->mood_text,
            'sticky_note_text' => $validated['sticky_note_text'] ?? $profile->sticky_note_text,
            'theme_color' => $validated['theme_color'] ?? $profile->theme_color,
            'passions' => $validated['passions'] ?? $profile->passions,
        ]);
        $profile->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil Wall PembdaCIRCLE berhasil diperbarui.',
        ]);
    }

    /**
     * Kirim catatan & stiker ke Buku Tamu Wall Siswa.
     */
    public function storeGuestbook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_user_id' => 'required|integer|exists:users,id',
            'sticker_emoji' => 'nullable|string|max:16',
            'sticker_label' => 'nullable|string|max:40',
            'message' => 'required|string|max:280',
        ]);

        $sender = $request->user();
        $targetUser = User::findOrFail((int) $validated['target_user_id']);
        $profile = CircleProfile::getOrCreateForUser($targetUser);

        $entry = CircleProfileGuestbook::create([
            'circle_profile_id' => $profile->id,
            'sender_user_id' => $sender->id,
            'sticker_emoji' => $validated['sticker_emoji'] ?? '✨',
            'sticker_label' => $validated['sticker_label'] ?? 'Keren!',
            'message' => trim($validated['message']),
            'is_pinned' => false,
        ]);

        if ((int) $sender->id !== (int) $targetUser->id) {
            try {
                $senderNick = $sender->circleProfile?->nickname ?: explode(' ', (string) $sender->name)[0];
                Notification::create([
                    'user_id' => $targetUser->id,
                    'type' => 'forum',
                    'title' => "💌 {$senderNick} menulis di Wall kamu!",
                    'message' => ($entry->sticker_emoji ?: '✨') . ' ' . Str::limit($entry->message, 90),
                    'related_model' => 'CircleProfileGuestbook',
                    'related_id' => $entry->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                // Abaikan jika gagal buat notifikasi
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil ditempel di Wall!',
            'data' => [
                'id' => (int) $entry->id,
                'sender_user_id' => (int) $sender->id,
                'sender_name' => (string) ($sender->circleProfile?->nickname ?: $sender->name),
                'sender_avatar' => $this->resolveUserAvatar($sender),
                'sender_badge' => (string) ($sender->student?->classroom?->name ?: ''),
                'sticker_emoji' => (string) $entry->sticker_emoji,
                'sticker_label' => (string) ($entry->sticker_label ?? ''),
                'message' => (string) $entry->message,
                'is_pinned' => false,
                'created_at_human' => 'baru saja',
                'can_delete' => true,
            ],
        ]);
    }

    /**
     * Hapus catatan Buku Tamu Wall.
     */
    public function destroyGuestbook(Request $request, CircleProfileGuestbook $entry): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $ownerId = (int) ($entry->circleProfile?->user_id ?? 0);
        if ($userId !== (int) $entry->sender_user_id && $userId !== $ownerId) {
            return response()->json(['success' => false, 'message' => 'Tidak memiliki izin menghapus catatan ini.'], 403);
        }
        $entry->delete();
        return response()->json(['success' => true, 'message' => 'Catatan buku tamu dihapus.']);
    }

    /**
     * Pin / Unpin postingan di Wall Siswa.
     */
    public function togglePinPost(Request $request, CirclePost $post): JsonResponse
    {
        if ((int) $post->user_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Hanya pemilik postingan yang dapat menyematkan.'], 403);
        }
        $post->is_pinned = !$post->is_pinned;
        $post->save();
        return response()->json([
            'success' => true,
            'data' => ['is_pinned' => (bool) $post->is_pinned],
        ]);
    }

    /**
     * Leaderboard Top Talent & Siswa Eksis Se-Perguruan Pembda Nias.
     */
    public function leaderboard(Request $request): JsonResponse
    {
        $schoolId = $request->integer('school_id');
        $search = trim((string) $request->query('q', ''));

        $schools = School::schoolsOnly()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($s) => ['id' => (int) $s->id, 'name' => (string) $s->name])
            ->values();

        $query = Reputation::with(['user.circleProfile', 'user.school', 'user.student.classroom'])
            ->whereHas('user', function ($uq) use ($schoolId, $search) {
                $uq->where('role', 'student');
                if ($schoolId > 0) {
                    $uq->where('school_id', $schoolId);
                }
                if ($search !== '') {
                    $uq->where(function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
                }
            })
            ->orderByDesc('total_points')
            ->take(30)
            ->get();

        $entries = $query->values()->map(function (Reputation $rep, int $idx) {
            $u = $rep->user;
            return [
                'rank' => $idx + 1,
                'user_id' => (int) ($u?->id ?? 0),
                'name' => (string) ($u?->name ?? 'Siswa Pembda'),
                'nickname' => (string) ($u?->circleProfile?->nickname ?: explode(' ', (string) ($u?->name ?? 'Siswa'))[0]),
                'avatar' => $this->resolveUserAvatar($u),
                'school_name' => (string) ($u?->school?->name ?? 'Perguruan Pembda'),
                'classroom_name' => (string) ($u?->student?->classroom?->name ?? ''),
                'total_points' => (int) $rep->total_points,
                'level_name' => (string) ($rep->level_name ?: 'Newbie'),
                'views_count' => (int) ($u?->circleProfile?->views_count ?? 0),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'schools' => $schools,
                'entries' => $entries,
            ],
        ]);
    }

    /**
     * Bedah AI + Instant Mini-Quiz (+2 Poin Reputasi Akademik).
     */
    public function aiInsight(Request $request, CirclePost $post, GeminiService $gemini): JsonResponse
    {
        $user = $request->user();
        $alreadyClaimed = Schema::hasTable('reputation_logs') && ReputationLog::where('user_id', $user->id)
            ->where('reference_type', 'CircleAiQuiz')
            ->where('reference_id', $post->id)
            ->exists();

        $title = trim((string) ($post->title ?? ''));
        $content = trim(strip_tags((string) ($post->content ?? '')));
        $category = (string) ($post->tab_category ?? 'wall');
        $interactive = (string) ($post->interactive_type ?? 'none');

        $prompt = "Kamu adalah Pembda AI, asisten belajar ramah untuk siswa SMP, SMA, dan SMK Perguruan Pembda Nias.\n"
            . "Analisis postingan edu-social berikut (kategori: {$category}, tipe interaktif: {$interactive}):\n"
            . ($title !== '' ? "Judul: {$title}\n" : '')
            . "Isi: {$content}\n\n"
            . "Balas HANYA dengan satu objek JSON valid tanpa markdown code fence, format persis:\n"
            . "{\n"
            . "  \"insight\": \"💡 Inti Ilmu & Konsep\\n(1-2 kalimat)\\n\\n🚀 Wawasan Tambahan\\n(1 fakta unik/penerapan nyata)\\n\\n💬 Pemantik Diskusi\\n(1 pertanyaan cerdas untuk komentar)\",\n"
            . "  \"quiz\": {\n"
            . "    \"question\": \"1 pertanyaan pilihan ganda singkat menguji pemahaman konsep dari postingan ini?\",\n"
            . "    \"options\": [\"Pilihan A\", \"Pilihan B\", \"Pilihan C\", \"Pilihan D\"],\n"
            . "    \"correct_index\": 0,\n"
            . "    \"explanation\": \"Penjelasan singkat mengapa jawaban tersebut benar.\"\n"
            . "  }\n"
            . "}";

        $insight = '';
        $quiz = null;

        try {
            $raw = trim($gemini->generateText($prompt));
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
            $decoded = json_decode((string) $cleaned, true);
            if (!is_array($decoded) && preg_match('/\{[\s\S]*\}/', (string) $cleaned, $matches)) {
                $decoded = json_decode($matches[0], true);
            }
            if (is_array($decoded)) {
                $insight = trim((string) ($decoded['insight'] ?? ''));
                $rawQuiz = $decoded['quiz'] ?? null;
                if (is_array($rawQuiz) && !empty($rawQuiz['question']) && is_array($rawQuiz['options'] ?? null)) {
                    $opts = array_values(array_map(fn ($o) => trim((string) $o), array_slice($rawQuiz['options'], 0, 4)));
                    if (count($opts) === 4) {
                        $correctIdx = (int) ($rawQuiz['correct_index'] ?? 0);
                        $quiz = [
                            'question' => trim((string) $rawQuiz['question']),
                            'options' => $opts,
                            'correct_index' => ($correctIdx >= 0 && $correctIdx <= 3) ? $correctIdx : 0,
                            'explanation' => trim((string) ($rawQuiz['explanation'] ?? 'Bagus! Memahami inti pesan adalah kunci belajar efektif.')),
                        ];
                    }
                }
            } elseif ($raw !== '') {
                $insight = $raw;
            }
        } catch (\Throwable $e) {
            $insight = '';
        }

        if ($insight === '') {
            $insight = "💡 Inti Ilmu & Konsep\nPostingan ini mengajak warga Pembda untuk aktif berbagi gagasan, kreativitas, dan saling berdiskusi secara positif.\n\n"
                . "🚀 Wawasan Tambahan\nKolaborasi dan refleksi singkat di lingkungan sekolah terbukti membantu pemahaman konsep jauh lebih kuat.\n\n"
                . "💬 Pemantik Diskusi\nMenurutmu, hal baru apa yang paling menarik atau bisa dikembangkan lagi dari topik ini?";
        }

        if ($quiz === null) {
            $quiz = [
                'question' => 'Sikap terbaik saat menanggapi karya atau gagasan teman di PembdaCIRCLE adalah?',
                'options' => [
                    'Memberi apresiasi positif & masukan membangun',
                    'Mengabaikan semua karya teman',
                    'Menulis komentar yang tidak relevan',
                    'Menyalin karya tanpa izin',
                ],
                'correct_index' => 0,
                'explanation' => 'Apresiasi positif dan diskusi membangun membuat ekosistem belajar bersama semakin berkembang.',
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'insight' => $insight,
                'quiz' => $quiz,
                'already_claimed' => $alreadyClaimed,
            ],
        ]);
    }

    /**
     * Klaim +2 Poin Reputasi Akademik setelah menjawab benar Mini-Kuis Pembda AI.
     */
    public function claimAiQuiz(Request $request, CirclePost $post): JsonResponse
    {
        $user = $request->user();

        if (!Schema::hasTable('reputation_logs')) {
            return response()->json([
                'success' => true,
                'data' => ['awarded' => false, 'points' => 0, 'message' => 'Jawaban benar!'],
            ]);
        }

        $exists = ReputationLog::where('user_id', $user->id)
            ->where('reference_type', 'CircleAiQuiz')
            ->where('reference_id', $post->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => true,
                'data' => [
                    'awarded' => false,
                    'points' => 0,
                    'message' => 'Poin kuis untuk kiriman ini sudah pernah diklaim.',
                ],
            ]);
        }

        $isExcluded = $user->username === 'yulzega'
            || str_contains(strtolower((string) $user->name), 'yulianus zega');

        if (!$isExcluded) {
            ReputationLog::create([
                'user_id' => $user->id,
                'points' => 2,
                'category' => 'academic',
                'reference_type' => 'CircleAiQuiz',
                'reference_id' => $post->id,
                'description' => 'Menjawab benar Mini-Kuis Pembda AI pada kiriman #' . $post->id,
                'created_at' => now(),
            ]);

            $rep = Reputation::firstOrCreate(
                ['user_id' => $user->id],
                ['total_points' => 0, 'level_name' => 'Newbie']
            );
            $rep->total_points += 2;
            $rep->updateLevel();
            $rep->save();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'awarded' => !$isExcluded,
                'points' => $isExcluded ? 0 : 2,
                'message' => $isExcluded
                    ? 'Jawaban benar!'
                    : 'Selamat! +2 Poin Reputasi Akademik berhasil ditambahkan!',
            ],
        ]);
    }

    /**
     * AI Smart Reply / Balas Pantun Otomatis di kolom komentar.
     */
    public function aiSmartReply(Request $request, CirclePost $post, GeminiService $gemini): JsonResponse
    {
        $title = trim((string) ($post->title ?? ''));
        $content = trim(strip_tags((string) ($post->content ?? '')));
        $isPantun = $post->interactive_type === 'pantun';

        $prompt = $isPantun
            ? "Kamu adalah siswa kreatif Perguruan Pembda Nias. Balaslah pantun berikut dengan TEPAT 4 baris pantun balasan berima a-b-a-b dalam Bahasa Indonesia yang santun, cerdas, dan ceria. Balas HANYA isi 4 baris pantunnya tanpa kata pengantar atau tanda kutip:\n\n{$content}"
            : "Kamu adalah teman belajar yang positif di Perguruan Pembda Nias. Buatkan 1 komentar balasan singkat (1-2 kalimat) yang suportif, cerdas, dan relevan dalam Bahasa Indonesia untuk postingan berikut. Balas HANYA teks komentarnya tanpa tanda kutip:\n"
                . ($title !== '' ? "Judul: {$title}\n" : '')
                . "Isi: {$content}";

        try {
            $reply = trim($gemini->generateText($prompt), " \t\n\r\"'");
        } catch (\Throwable $e) {
            $reply = '';
        }

        if ($reply === '') {
            $reply = $isPantun
                ? "Beli mangga di pasar lama,\nBawa pulang bersama kawan.\nPantunmu indah penuh makna,\nMari belajar saling mengingatkan!"
                : "Keren sekali idemu! Sangat menginspirasi, yuk terus berkarya dan berbagi ilmu bersama.";
        }

        return response()->json([
            'success' => true,
            'data' => ['reply' => $reply],
        ]);
    }

    /**
     * Pembda AI Co-Pilot di dalam Obrolan DM.
     */
    public function aiChatAssist(Request $request, GeminiService $gemini): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required|string|max:600',
        ]);

        $topic = trim($validated['topic']);
        $prompt = "Kamu adalah Pembda AI, teman belajar pintar di dalam obrolan diskusi siswa Perguruan Pembda Nias.\n"
            . "Berikan penjelasan/bantuan singkat, jelas, dan mudah dipahami (maksimal 90 kata) dalam Bahasa Indonesia untuk topik/pertanyaan:\n\"{$topic}\"";

        try {
            $answer = trim($gemini->generateText($prompt));
        } catch (\Throwable $e) {
            $answer = "Coba pecahkan topik \"{$topic}\" menjadi langkah-langkah kecil: pahami konsep intinya dulu, cari 1 contoh nyata, lalu diskusikan kesimpulannya bersama teman!";
        }

        return response()->json([
            'success' => true,
            'data' => ['answer' => $answer],
        ]);
    }

    /**
     * Guru/Admin memberikan Endorsement Keahlian langsung dari Wall Siswa Android (+50 Poin).
     */
    public function storeEndorsement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_user_id' => 'required|integer|exists:users,id',
            'skill_name' => 'required|string|max:100',
            'endorsement_note' => 'nullable|string|max:400',
        ]);

        $teacher = $request->user();
        $allowed = in_array($teacher->role, ['guru', 'kepala_sekolah', 'superadmin', 'admin_sekolah'], true)
            || (method_exists($teacher, 'isGuru') && $teacher->isGuru())
            || (method_exists($teacher, 'isSuperAdmin') && $teacher->isSuperAdmin())
            || (method_exists($teacher, 'isAdminSekolah') && $teacher->isAdminSekolah());

        if (!$allowed) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Guru, Kepala Sekolah, atau Admin yang dapat mengesahkan keahlian siswa.',
            ], 403);
        }

        $skillName = trim($validated['skill_name']);
        $note = trim((string) ($validated['endorsement_note'] ?? ''));

        $existing = CircleSkillEndorsement::where('student_user_id', $validated['student_user_id'])
            ->where('teacher_user_id', $teacher->id)
            ->whereRaw('LOWER(skill_name) = ?', [strtolower($skillName)])
            ->first();

        if ($existing) {
            $existing->update(['endorsement_note' => $note !== '' ? $note : $existing->endorsement_note]);
            $endorsement = $existing;
        } else {
            $endorsement = CircleSkillEndorsement::create([
                'student_user_id' => $validated['student_user_id'],
                'teacher_user_id' => $teacher->id,
                'skill_name' => $skillName,
                'endorsement_note' => $note !== '' ? $note : null,
                'created_at' => now(),
            ]);
        }

        try {
            CirclePointService::awardSkillEndorsement($endorsement, $teacher);
        } catch (\Throwable $e) {
            // Abaikan jika gagal update poin
        }

        try {
            Notification::create([
                'user_id' => $validated['student_user_id'],
                'type' => 'forum',
                'title' => '🏅 Lencana Keahlian Disahkan! (+50 Poin)',
                'message' => "Guru {$teacher->name} mengesahkan keahlian \"{$skillName}\" pada portofoliomu.",
                'related_model' => 'CircleSkillEndorsement',
                'related_id' => $endorsement->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Abaikan jika gagal buat notifikasi
        }

        return response()->json([
            'success' => true,
            'message' => $existing
                ? 'Endorsement keahlian berhasil diperbarui!'
                : 'Keahlian disahkan! Siswa mendapat +50 Poin Reputasi.',
            'data' => [
                'id' => (int) $endorsement->id,
                'skill_name' => (string) $endorsement->skill_name,
                'note' => (string) ($endorsement->endorsement_note ?? ''),
                'teacher_name' => (string) $teacher->name,
                'created_at_human' => 'baru saja',
            ],
        ]);
    }

    /**
     * Asisten Kreator AI: Bantu menyusun draf postingan edukatif PembdaCIRCLE.
     */
    public function aiCompose(Request $request, GeminiService $gemini): JsonResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:status,portfolio,poll,battle,riddle,pantun',
            'topic' => 'required|string|max:300',
        ]);

        $mode = $validated['mode'];
        $topic = trim($validated['topic']);

        $schemaDesc = match ($mode) {
            'portfolio' => '{"title": "Judul karya menarik (5-10 kata)", "content": "Deskripsi proses, tantangan, dan hasil karya yang menginspirasi (2-4 kalimat)"}',
            'riddle' => '{"content": "Pertanyaan teka-teki edukatif yang seru (2-3 kalimat)", "riddle_answer": "1-2 kata kunci jawaban", "riddle_hint": "Petunjuk singkat tanpa membocorkan jawaban"}',
            'poll' => '{"content": "Pengantar singkat yang mengajak voting", "poll_question": "Pertanyaan polling menarik", "poll_options": ["Pilihan 1", "Pilihan 2", "Pilihan 3", "Pilihan 4"]}',
            'battle' => '{"content": "Pengantar singkat duel pendapat ilmiah/kreatif", "battle_a_title": "Opsi A singkat", "battle_b_title": "Opsi B singkat"}',
            'pantun' => '{"title": "Pantun Edukatif ...", "content": "4 baris pantun berima a-b-a-b dipisah baris baru"}',
            default => '{"title": "Judul singkat menarik", "content": "Status edukatif/inspiratif yang mengajak diskusi positif (2-3 kalimat)"}',
        };

        $prompt = "Kamu adalah Asisten Kreator PembdaCIRCLE untuk siswa SMP, SMA, dan SMK Perguruan Pembda Nias.\n"
            . "Buatkan draf postingan mode '{$mode}' tentang topik: \"{$topic}\".\n"
            . "Balas HANYA dengan satu objek JSON valid tanpa teks tambahan atau markdown code fence.\n"
            . "Format JSON wajib:\n{$schemaDesc}";

        $parsed = null;
        try {
            $raw = trim($gemini->generateText($prompt));
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
            $decoded = json_decode((string) $cleaned, true);
            if (is_array($decoded)) {
                $parsed = $decoded;
            } elseif (preg_match('/\{[\s\S]*\}/', (string) $cleaned, $matches)) {
                $decoded = json_decode($matches[0], true);
                if (is_array($decoded)) {
                    $parsed = $decoded;
                }
            }
        } catch (\Throwable $e) {
            $parsed = null;
        }

        if (!is_array($parsed)) {
            $parsed = match ($mode) {
                'riddle' => [
                    'content' => "Tantangan seputar {$topic}: Aku selalu membantu siswa memahami konsep penting saat belajar maupun praktikum. Siapakah aku?",
                    'riddle_answer' => 'Buku',
                    'riddle_hint' => 'Biasanya ada di meja belajar dan perpustakaan.',
                ],
                'poll' => [
                    'content' => "Yuk ikut polling singkat tentang {$topic}!",
                    'poll_question' => "Bagaimana pendapatmu tentang {$topic}?",
                    'poll_options' => ['Sangat Seru', 'Menantang', 'Butuh Praktik Lebih', 'Ingin Diskusi Bareng'],
                ],
                'battle' => [
                    'content' => "Duel opini seru seputar {$topic}! Pilih tim kamu di bawah.",
                    'battle_a_title' => 'Belajar Teori Dulu',
                    'battle_b_title' => 'Langsung Praktik',
                ],
                'pantun' => [
                    'title' => "Pantun {$topic}",
                    'content' => "Pagi cerah pergi ke sekolah,\nSemangat belajar tak pernah lelah.\nTopik {$topic} mari kita telaah,\nIlmu bertambah hidup pun berkah.",
                ],
                default => [
                    'title' => "Catatan Seru: {$topic}",
                    'content' => "Hari ini aku lagi mendalami tentang {$topic}. Menurut teman-teman di Perguruan Pembda, tips terbaik untuk menguasainya apa ya?",
                ],
            };
        }

        return response()->json([
            'success' => true,
            'data' => $parsed,
        ]);
    }

    /**
     * Daftar Inbox Direct Message (Chat Pribadi PembdaCIRCLE).
     */
    public function inbox(Request $request): JsonResponse
    {
        $user = $request->user();
        $authId = (int) $user->id;

        if (!Schema::hasTable('messages')) {
            return response()->json([
                'success' => true,
                'data' => ['threads' => [], 'total_unread' => 0],
            ]);
        }

        $recentMessages = Message::where('sender_id', $authId)
            ->orWhere('receiver_id', $authId)
            ->latest('id')
            ->take(150)
            ->get(['id', 'sender_id', 'receiver_id', 'created_at']);

        $contactIds = $recentMessages->map(fn ($msg) => (int) $msg->sender_id === $authId ? (int) $msg->receiver_id : (int) $msg->sender_id)
            ->unique()
            ->filter(fn ($id) => $id > 0 && $id !== $authId)
            ->take(30)
            ->values();

        $threads = [];
        foreach ($contactIds as $contactId) {
            $contact = User::with(['circleProfile', 'student.classroom', 'student.school', 'teacher.school', 'school'])->find($contactId);
            if (!$contact) {
                continue;
            }

            $lastMsg = Message::where(function ($q) use ($authId, $contactId) {
                $q->where('sender_id', $authId)->where('receiver_id', $contactId);
            })->orWhere(function ($q) use ($authId, $contactId) {
                $q->where('sender_id', $contactId)->where('receiver_id', $authId);
            })->latest('id')->first();

            $unread = Message::where('sender_id', $contactId)
                ->where('receiver_id', $authId)
                ->where('is_read', false)
                ->count();

            $threads[] = [
                'contact' => $this->formatChatContact($contact),
                'last_message' => $lastMsg ? Str::limit((string) $lastMsg->message, 60) : '',
                'last_time' => $lastMsg && $lastMsg->created_at ? $lastMsg->created_at->diffForHumans(null, true) : '',
                'is_me' => $lastMsg ? ((int) $lastMsg->sender_id === $authId) : false,
                'unread_count' => $unread,
            ];
        }

        $totalUnread = Message::where('receiver_id', $authId)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'threads' => $threads,
                'total_unread' => $totalUnread,
            ],
        ]);
    }

    /**
     * Ambil riwayat percakapan 1-on-1 dengan user lain.
     */
    public function conversation(Request $request, int $userId): JsonResponse
    {
        $authId = (int) $request->user()->id;
        $target = User::with(['circleProfile', 'student.classroom', 'student.school', 'teacher.school', 'school'])->find($userId);

        if (!$target) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        Message::where('sender_id', $userId)
            ->where('receiver_id', $authId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $messages = Message::where(function ($q) use ($authId, $userId) {
            $q->where('sender_id', $authId)->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($authId, $userId) {
            $q->where('sender_id', $userId)->where('receiver_id', $authId);
        })
            ->orderByDesc('id')
            ->take(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (Message $m) => [
                'id' => (int) $m->id,
                'sender_id' => (int) $m->sender_id,
                'message' => (string) $m->message,
                'time' => $m->created_at ? $m->created_at->format('H:i') : '',
                'is_me' => (int) $m->sender_id === $authId,
                'is_read' => (bool) $m->is_read,
            ])
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'contact' => $this->formatChatContact($target),
                'messages' => $messages,
            ],
        ]);
    }

    /**
     * Kirim pesan pribadi (DM) dan picu notifikasi FCM otomatis.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'message' => 'required|string|max:2000',
        ]);

        $sender = $request->user();
        $authId = (int) $sender->id;
        $receiverId = (int) $validated['receiver_id'];

        if ($authId === $receiverId) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak bisa mengirim pesan ke diri sendiri.',
            ], 422);
        }

        $text = trim($validated['message']);
        if ($text === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pesan tidak boleh kosong.',
            ], 422);
        }

        $msg = Message::create([
            'sender_id' => $authId,
            'receiver_id' => $receiverId,
            'message' => $text,
            'is_read' => false,
        ]);

        try {
            $senderNick = $sender->circleProfile?->nickname ?: explode(' ', (string) $sender->name)[0];
            Notification::create([
                'user_id' => $receiverId,
                'type' => 'forum',
                'title' => "💬 Pesan baru dari {$senderNick}",
                'message' => Str::limit($text, 80),
                'related_model' => 'User',
                'related_id' => $authId,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Abaikan error notifikasi
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (int) $msg->id,
                'sender_id' => (int) $msg->sender_id,
                'message' => (string) $msg->message,
                'time' => $msg->created_at ? $msg->created_at->format('H:i') : date('H:i'),
                'is_me' => true,
                'is_read' => false,
            ],
        ]);
    }

    /**
     * Cari siswa/guru se-Perguruan Pembda Nias untuk memulai obrolan baru.
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $authId = (int) $request->user()->id;
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'data' => ['users' => []],
            ]);
        }

        $users = User::with(['circleProfile', 'student.classroom', 'student.school', 'teacher.school', 'school'])
            ->where('id', '!=', $authId)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('username', 'like', "%{$query}%")
                    ->orWhereHas('circleProfile', function ($cq) use ($query) {
                        $cq->where('nickname', 'like', "%{$query}%")
                            ->orWhere('username', 'like', "%{$query}%");
                    });
            })
            ->take(20)
            ->get()
            ->map(fn (User $u) => $this->formatChatContact($u))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => ['users' => $users],
        ]);
    }

    protected function formatChatContact(User $u): array
    {
        $schoolName = (string) ($u->student?->school?->name ?? $u->teacher?->school?->name ?? $u->school?->name ?? 'Perguruan Pembda Nias');
        $roleBadge = match ($u->role) {
            'guru' => 'Guru',
            'pegawai' => 'Pegawai',
            'siswa', 'student' => (string) ($u->student?->classroom?->name ?: 'Siswa'),
            'superadmin' => 'Admin',
            'kepala_sekolah' => 'Kepala Sekolah',
            default => 'Warga Pembda',
        };

        return [
            'user_id' => (int) $u->id,
            'name' => (string) $u->name,
            'nickname' => (string) ($u->circleProfile?->nickname ?: explode(' ', (string) $u->name)[0]),
            'avatar' => $this->resolveUserAvatar($u),
            'role_badge' => $roleBadge,
            'school_name' => $schoolName,
        ];
    }
}
