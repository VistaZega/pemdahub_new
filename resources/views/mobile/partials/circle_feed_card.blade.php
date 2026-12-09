@php
    $authorUser = $post->user ?? null;
    $authorProfile = $authorUser?->circleProfile;
    $authorName = $authorProfile?->nickname ?: ($authorUser?->name ?? 'Warga Pembda');
    $authorUsername = $authorProfile?->username ?? $authorUser?->username ?? ('user-' . ($authorUser?->id ?? 0));
    $authorPhoto = $authorUser?->avatar_url ?? null;
    if (!$authorPhoto || str_contains($authorPhoto, 'default-avatar') || str_contains($authorPhoto, 'default-student.jpg')) {
        if ($authorUser?->student?->photo_url) {
            $authorPhoto = $authorUser->student->photo_url;
        } elseif ($authorUser?->teacher?->photo_url) {
            $authorPhoto = $authorUser->teacher->photo_url;
        } else {
            $authorPhoto = 'https://ui-avatars.com/api/?name=' . urlencode($authorName) . '&background=ec4899&color=fff&bold=true';
        }
    }

    $mediaItems = $post->media ?? collect();
    $mediaCount = $mediaItems->count();
    $userReacted = $post->reactions ? $post->reactions->contains('user_id', Auth::id()) : false;
    $postUrl = route('circle.feed', array_filter(['post' => $post->id, 'community' => $post->community?->slug]));

    $badgeLabel = '✨ Cerita';
    $badgeClass = 'bg-pink-50 text-pink-800 border-pink-200';
    if ($post->is_live_currently_active) {
        $badgeLabel = '🔴 LIVE';
        $badgeClass = 'bg-rose-600 text-white border-rose-700 animate-pulse';
    } elseif ($post->post_type === 'report') {
        $badgeLabel = '🏆 Laporan';
        $badgeClass = 'bg-sky-50 text-sky-800 border-sky-200';
    } elseif ($post->tab_category === 'portfolio') {
        $badgeLabel = '🚀 Karya';
        $badgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
    } elseif ($post->is_gallery || $post->tab_category === 'gallery') {
        $badgeLabel = '📸 Galeri';
        $badgeClass = 'bg-purple-50 text-purple-800 border-purple-200';
    } elseif ($post->interactive_type === 'riddle') {
        $badgeLabel = '🧩 Teka-Teki';
        $badgeClass = 'bg-indigo-50 text-indigo-800 border-indigo-200';
    } elseif ($post->interactive_type === 'battle') {
        $badgeLabel = '⚔️ Battle 1v1';
        $badgeClass = 'bg-orange-50 text-orange-800 border-orange-200';
    } elseif ($post->interactive_type === 'pantun') {
        $badgeLabel = '🪶 Pantun';
        $badgeClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
    }
@endphp

<div class="clay-card p-3.5 space-y-2.5 bg-white border-2 {{ !empty($isPopular) ? 'border-rose-100 hover:border-rose-300' : 'border-pink-100/90 hover:border-pink-300' }} transition">
    {{-- Top Category / Community & Time --}}
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[9px] font-black rounded-full border shrink-0 {{ $badgeClass }}">
                {{ $badgeLabel }}
            </span>
            @if($post->community)
                <a href="{{ route('circle.feed', ['community' => $post->community->slug]) }}"
                   class="text-[10px] font-extrabold text-slate-600 hover:text-pink-600 truncate">
                    {{ $post->community->icon ?? '💬' }} {{ $post->community->name }}
                </a>
            @endif
        </div>
        <span class="text-[10px] font-bold text-slate-400 flex items-center gap-1 shrink-0">
            <i class="fa-regular fa-clock text-pink-400"></i>
            {{ $post->created_at ? $post->created_at->diffForHumans() : '-' }}
        </span>
    </div>

    {{-- Media Preview (Foto / Video / Audio dari CirclePostMedia) --}}
    @if($mediaCount > 0)
        <a href="{{ $postUrl }}" class="block rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-950">
            @if($mediaCount === 1)
                @php $m = $mediaItems->first(); @endphp
                @if($m->media_type === 'image')
                    <div class="relative max-h-56 overflow-hidden">
                        <img src="{{ $m->thumbnail_url }}" alt="{{ $post->title ?? 'Media PembdaCIRCLE' }}"
                             class="w-full h-48 object-cover" loading="lazy">
                        @if($post->location_tag)
                            <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-lg bg-black/65 text-white text-[9px] font-bold backdrop-blur-xs max-w-[80%] truncate">
                                📍 {{ $post->location_tag }}
                            </span>
                        @endif
                    </div>
                @elseif($m->media_type === 'video')
                    <div class="relative h-48 bg-slate-900 flex items-center justify-center">
                        <video src="{{ $m->url }}" preload="metadata" muted playsinline class="w-full h-full object-cover opacity-85"></video>
                        <span class="absolute w-11 h-11 rounded-full bg-pink-600/90 text-white flex items-center justify-center shadow-lg border-2 border-white">
                            <i class="fa-solid fa-play text-sm ml-0.5"></i>
                        </span>
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-black/70 text-white text-[9px] font-black">🎬 VIDEO</span>
                    </div>
                @elseif($m->media_type === 'audio')
                    <div class="p-3.5 bg-gradient-to-r from-purple-900 via-slate-900 to-pink-900 text-white flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-pink-500/30 border border-pink-300/60 flex items-center justify-center text-base shrink-0">
                            🎵
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-black truncate">{{ $m->metadata['caption'] ?? $post->title ?? 'Rekaman Audio / Voice Note' }}</div>
                            <div class="text-[9px] text-pink-200 font-bold">Ketuk untuk memutar di PembdaCIRCLE</div>
                        </div>
                        <i class="fa-solid fa-circle-play text-xl text-pink-300 shrink-0"></i>
                    </div>
                @endif
            @else
                <div class="grid grid-cols-2 gap-0.5 bg-white">
                    @foreach($mediaItems->take(2) as $idx => $m)
                        <div class="relative aspect-[4/3] bg-slate-900 overflow-hidden">
                            @if($m->media_type === 'image')
                                <img src="{{ $m->thumbnail_url }}" alt="Media {{ $idx + 1 }}" class="w-full h-full object-cover" loading="lazy">
                            @elseif($m->media_type === 'video')
                                <video src="{{ $m->url }}" preload="metadata" muted playsinline class="w-full h-full object-cover opacity-85"></video>
                                <span class="absolute inset-0 flex items-center justify-center">
                                    <span class="w-8 h-8 rounded-full bg-black/65 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-play"></i></span>
                                </span>
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-purple-900 text-white text-xl">🎵</div>
                            @endif

                            @if($idx === 1 && $mediaCount > 2)
                                <div class="absolute inset-0 bg-black/60 flex items-center justify-center text-white font-black text-sm">
                                    +{{ $mediaCount - 2 }} Media
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </a>
    @elseif($post->attachment_name || $post->attachment_path)
        <a href="{{ $postUrl }}" class="flex items-center gap-2.5 p-2.5 rounded-xl bg-indigo-50/80 border border-indigo-200 text-indigo-950">
            <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm shrink-0">📎</span>
            <span class="text-[11px] font-black truncate flex-1">{{ $post->attachment_name ?: basename($post->attachment_path) }}</span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-indigo-500 shrink-0"></i>
        </a>
    @endif

    {{-- Title & Content Preview --}}
    <a href="{{ $postUrl }}" class="block space-y-1 group">
        @if($post->title)
            <h4 class="text-xs font-black text-slate-900 leading-snug group-hover:text-pink-600 transition line-clamp-2">{{ $post->title }}</h4>
        @endif
        @if($post->content)
            <p class="text-[11px] text-slate-600 line-clamp-2 leading-relaxed font-semibold">{{ Str::limit(strip_tags($post->content), 105) }}</p>
        @endif
    </a>

    {{-- Footer: Author & Interactive Circle Reactions --}}
    <div class="flex items-center justify-between text-[10px] text-slate-500 pt-2 border-t border-slate-100 font-extrabold gap-2">
        <a href="{{ route('circle.profile', ['username' => $authorUsername]) }}" class="text-slate-700 flex items-center gap-1.5 min-w-0 truncate hover:text-pink-600">
            <img src="{{ $authorPhoto }}" alt="{{ $authorName }}"
                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($authorName) }}&background=ec4899&color=fff&bold=true';"
                 class="w-5 h-5 rounded-full object-cover border border-pink-200 shrink-0">
            <span class="truncate font-black text-slate-800 tracking-tight text-[10px]">{{ $authorName }}</span>
            @if($authorUser?->ekskul_flair)
                <span class="text-[8px] font-black px-1.5 py-0.2 rounded-full border shrink-0 {{ $authorUser->ekskul_flair['badge_css'] }}" title="{{ $authorUser->ekskul_flair['label'] }}">
                    {{ $authorUser->ekskul_flair['short_label'] }}
                </span>
            @endif
        </a>

        <div class="flex items-center space-x-1.5 shrink-0">
            <button type="button"
                    onclick="toggleDashboardCircleReaction({{ $post->id }}, this)"
                    class="reaction-btn px-2.5 py-1 rounded-xl transition flex items-center gap-1 text-[10px] {{ $userReacted ? 'bg-orange-50 text-orange-700 border border-orange-300 font-black' : 'bg-slate-100 text-slate-600 hover:bg-orange-50 hover:text-orange-700 font-bold' }}">
                <span>🔥</span>
                <span class="reaction-count">{{ $post->likes_count ?? 0 }}</span>
            </button>

            <a href="{{ $postUrl }}"
               class="px-2.5 py-1 rounded-xl bg-pink-50 text-pink-700 border border-pink-200 hover:bg-pink-100 transition flex items-center gap-1 text-[10px] font-black">
                <i class="fa-regular fa-comment-dots"></i>
                <span>{{ $post->comments_count ?? 0 }}</span>
            </a>
        </div>
    </div>
</div>
