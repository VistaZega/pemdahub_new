    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: QUIZZES --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'quizzes'" class="space-y-4 tab-content">
        @forelse($course->quizzes as $quiz)
        @php
            $attempts = $attemptMap[$quiz->id] ?? collect();
            $lastAttempt = $attempts->sortByDesc('started_at')->first();
            $bestScore = $attempts->max('score');
            $remaining = $quiz->getRemainingAttempts(auth()->user()->student->id ?? 0);
            
            $hasModule = (bool)$quiz->module;
            $qModColor = $hasModule ? ($quiz->module->color ?? 'purple') : 'purple';
            $qColorClasses = \App\Models\LmsCourse::getColorClasses($qModColor);
            $hasModule = false; // Force light theme for nested elements
        @endphp
        <div class="rounded-2xl shadow-sm border p-5 transition-all bg-white border-l-4 {{ str_replace('200', '500', $qColorClasses['border'] ?? 'border-blue-500') }} text-gray-800 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 opacity-[0.03] rounded-bl-full {{ $qColorClasses['bg'] ?? 'bg-blue-600' }}"></div>
            <div class="flex items-start justify-between">
                <div class="flex items-start gap-4 flex-1 min-w-0">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center flex-shrink-0 border {{ $hasModule ? 'bg-white/20 text-white border-white/20 shadow-sm' : 'bg-gradient-to-br from-purple-50 to-purple-100 text-purple-600 border-purple-100 shadow-md' }}">
                        <i class="fas fa-question-circle text-2xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <h4 class="font-extrabold text-xl leading-tight {{ $hasModule ? 'text-white' : 'text-gray-900' }}">{{ $quiz->title }}</h4>
                            @if($quiz->module)
                                <span class="bg-white/20 text-white text-[10px] font-extrabold px-3 py-1 rounded-full border border-white/10 uppercase tracking-widest shadow-sm">
                                    {{ $quiz->module->getCode() }} · {{ $quiz->module->title }}
                                </span>
                            @else
                                <span class="bg-gray-50 text-gray-500 text-[10px] font-extrabold px-3 py-1 rounded-full border border-gray-200 uppercase tracking-widest shadow-sm">Global</span>
                            @endif
                        </div>
                        @if($quiz->description && $quiz->description !== $quiz->title)
                            <p class="text-base mt-2 mb-4 line-clamp-2 {{ $hasModule ? 'text-white/80' : 'text-gray-600' }}">{{ $quiz->description }}</p>
                        @endif
                        <div class="flex flex-wrap gap-2 text-[11px] font-extrabold uppercase tracking-widest">
                            @if($quiz->time_limit)
                                <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-gray-50 text-gray-500 border-gray-200' }}">
                                    <i class="fas fa-stopwatch text-sm {{ $hasModule ? 'text-white/90' : 'text-orange-500' }}"></i> {{ $quiz->time_limit }} MENIT
                                </span>
                            @endif
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-gray-50 text-gray-500 border-gray-200' }}">
                                <i class="fas fa-check-double text-sm {{ $hasModule ? 'text-white/90' : 'text-emerald-500' }}"></i> PASSING: {{ $quiz->passing_score }}%
                            </span>
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-gray-50 text-gray-500 border-gray-200' }}">
                                <i class="fas fa-redo text-sm {{ $hasModule ? 'text-white/90' : 'text-blue-500' }}"></i> PERCOBAAN: {{ $quiz->max_attempts ?? 1 }}X
                            </span>
                            @if($attempts->count())
                                <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/25 text-white border-white/20' : 'bg-blue-50 text-blue-600 border-blue-200' }}">
                                    <i class="fas fa-history text-sm"></i> {{ $attempts->count() }}X DIKERJAKAN
                                </span>
                            @endif
                            @if($bestScore !== null)
                                <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/25 text-white border-white/20' : 'bg-emerald-50 text-emerald-600 border-emerald-200' }}">
                                    <i class="fas fa-trophy text-sm {{ $hasModule ? 'text-yellow-200' : 'text-amber-500' }}"></i> TERBAIK: {{ number_format($bestScore, 1) }}%
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="text-right flex flex-col items-end gap-3 ml-4 flex-shrink-0">
                    @if($lastAttempt && $lastAttempt->finished_at)
                    <div class="flex flex-col items-end px-5 py-4 rounded-2xl border-2 shadow-sm {{ $hasModule ? 'bg-white/20 text-white border-white/10' : ($lastAttempt->is_passed ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">
                        <div class="text-3xl font-extrabold leading-none">{{ number_format($lastAttempt->score, 1) }}</div>
                        <div class="text-[11px] font-extrabold mt-2 uppercase tracking-widest">
                            @if($lastAttempt->is_passed)
                                <i class="fas fa-trophy {{ $hasModule ? 'text-yellow-250' : 'text-amber-500' }} mr-1 text-sm"></i> LULUS ✓
                            @else
                                <i class="fas fa-times-circle text-rose-400 mr-1"></i> BELUM LULUS
                            @endif
                        </div>
                    </div>
                    
                    @if($quiz->show_result && $lastAttempt)
                    <a href="{{ route('siswa.lms.quizzes.result', $lastAttempt->id) }}" class="text-xs font-extrabold uppercase tracking-widest flex items-center gap-1.5 mt-1 {{ $hasModule ? 'text-white hover:text-white/80' : 'text-blue-600 hover:text-blue-800' }}">
                        LIHAT HASIL <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                    @endif
                    @endif

                    @if($quiz->isAvailable() && ($remaining === null || $remaining > 0))
                    <a href="{{ route('siswa.lms.quizzes.start', $quiz->id) }}"
                       class="font-extrabold px-6 py-3.5 mt-2 rounded-xl text-sm transition-all shadow-md hover:shadow-lg whitespace-nowrap uppercase tracking-widest flex items-center justify-center gap-2 w-full {{ $hasModule ? 'bg-white text-' . $qModColor . '-700 hover:bg-gray-50' : 'bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white' }}">
                        <i class="fas fa-play"></i>
                        {{ $lastAttempt ? 'COBA LAGI' : 'MULAI KUIS' }}
                        @if($remaining !== null)<span class="opacity-70 text-[10px] ml-1">({{ $remaining }}X)</span>@endif
                    </a>
                    @elseif(!$quiz->isAvailable())
                    <div class="px-3 py-1.5 bg-gray-50 rounded-lg border border-gray-100 text-right">
                        <span class="text-gray-400 text-[10px] font-bold uppercase tracking-widest">BELUM TERSEDIA</span>
                        @if($quiz->start_time && now()->isBefore($quiz->start_time))
                        <p class="text-[9px] text-gray-400 mt-0.5">{{ $quiz->start_time->format('d M H:i') }}</p>
                        @endif
                    </div>
                    @elseif($remaining === 0)
                    <span class="px-3 py-1.5 bg-rose-50 text-rose-500 rounded-lg border border-rose-100 text-[10px] font-bold uppercase tracking-widest">PERCOBAAN HABIS</span>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-purple-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-question-circle text-3xl text-purple-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Quiz</h3>
            <p class="text-gray-400 text-sm">Cek kembali nanti untuk quiz dari guru.</p>
        </div>
        @endforelse
    </div>
