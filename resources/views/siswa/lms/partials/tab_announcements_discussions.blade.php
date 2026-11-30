    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: ANNOUNCEMENTS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'announcements'" class="space-y-4 tab-content">
        @forelse($course->announcements ?? collect() as $ann)
        <div class="bg-white rounded-2xl shadow-sm border {{ $ann->is_pinned ? 'border-amber-200 ring-1 ring-amber-100' : 'border-gray-100' }} p-5 hover:shadow-md transition-shadow">
            @if($ann->is_pinned)
            <div class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-lg text-[9px] font-bold uppercase tracking-widest mb-2">
                <i class="fas fa-thumbtack"></i> PINNED
            </div>
            @endif
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center">
                    <i class="fas fa-bullhorn text-amber-500 text-xs"></i>
                </div>
                <h4 class="font-bold text-gray-800">{{ $ann->title }}</h4>
            </div>
            <p class="text-gray-600 text-sm whitespace-pre-line ml-10">{{ $ann->content }}</p>
            <div class="flex gap-3 mt-3 ml-10 text-xs text-gray-400">
                <span><i class="fas fa-user mr-1"></i> {{ $ann->author->name ?? 'Guru' }}</span>
                <span><i class="fas fa-clock mr-1"></i> {{ $ann->created_at->diffForHumans() }}</span>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-amber-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-bullhorn text-3xl text-amber-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Pengumuman</h3>
            <p class="text-gray-400 text-sm">Belum ada pengumuman dari guru.</p>
        </div>
        @endforelse
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: DISCUSSIONS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'discussions'" class="tab-content">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center max-w-md mx-auto">
            <div class="w-16 h-16 bg-gradient-to-br from-cyan-50 to-cyan-100 text-cyan-500 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-cyan-100 shadow-inner">
                <i class="fas fa-comments text-3xl"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-800 mb-2">Forum Diskusi</h3>
            <p class="text-gray-500 text-sm mb-6">Berdiskusi dengan guru dan teman tentang materi course ini.</p>
            <a href="{{ route('siswa.lms.discussions.index', $course->id) }}" class="inline-flex items-center gap-2 bg-cyan-600 text-white px-6 py-3 rounded-xl hover:bg-cyan-700 transition shadow-md font-bold text-sm uppercase tracking-wider">
                <i class="fas fa-comments"></i> Buka Forum
            </a>
        </div>
    </div>
