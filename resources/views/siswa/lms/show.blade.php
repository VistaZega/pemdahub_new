<?php
if (!function_exists('balanceHtmlTags')) {
    function balanceHtmlTags($html) {
        if (empty(trim($html ?? ''))) return $html;
        try {
            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $balanced = $dom->saveHTML();
            libxml_clear_errors();
            $balanced = str_replace(['<?xml encoding="utf-8" ?>', '<html>', '</html>', '<body>', '</body>'], '', $balanced);
            return trim($balanced);
        } catch (\Throwable $e) {
            return $html;
        }
    }
}
?>
@extends('layouts.siswa')

@section('title', $course->name . ' - LMS Siswa')

@push('styles')
<style>
    .prose img { display: block !important; max-width: 100% !important; height: auto !important; margin: 1.25rem auto !important; border-radius: 0.75rem !important; box-shadow: 0 4px 14px rgba(0,0,0,0.12) !important; clear: both !important; }
    .prose p { margin-bottom: 0.4rem !important; line-height: 1.6 !important; }
    .prose table { width: 100% !important; border-collapse: collapse !important; margin: 0.75rem 0 !important; font-size: 0.875rem !important; }
    .prose th, .prose td { border: 1px solid #cbd5e1 !important; padding: 0.5rem 0.75rem !important; text-align: left !important; }
    .prose th { background-color: #f1f5f9 !important; font-weight: 800 !important; color: #0f172a !important; }
    .prose tr:nth-child(even) { background-color: #f8fafc; }
    .prose ol { list-style-type: decimal !important; list-style-position: outside !important; margin-left: 1.5rem !important; padding-left: 0.5rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; }
    .prose ul { list-style-type: disc !important; list-style-position: outside !important; margin-left: 1.5rem !important; padding-left: 0.5rem !important; margin-top: 0.5rem !important; margin-bottom: 0.5rem !important; }
    .prose li { display: list-item !important; margin-bottom: 0.35rem !important; padding-left: 0.25rem !important; }
    .prose code { background-color: #f1f5f9 !important; color: #0f172a !important; padding: 0.15rem 0.4rem !important; border-radius: 0.375rem !important; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important; font-size: 0.875em !important; border: 1px solid #e2e8f0 !important; }
    .tab-content { animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .hero-pattern {
        background-image: radial-gradient(circle at 25% 60%, rgba(255,255,255,0.08) 0%, transparent 50%),
                          radial-gradient(circle at 75% 20%, rgba(255,255,255,0.06) 0%, transparent 40%);
    }
    /* Confetti pulse for completion */
    @keyframes confettiPulse {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.15); opacity: 0.85; }
        100% { transform: scale(1); opacity: 1; }
    }
    .confetti-pulse { animation: confettiPulse 0.6s ease-in-out; }
    /* Slide down for material expand */
    @keyframes slideDown {
        from { opacity: 0; max-height: 0; transform: translateY(-8px); }
        to { opacity: 1; max-height: 1000px; transform: translateY(0); }
    }
    [x-show] .slide-down-content { animation: slideDown 0.35s ease-out; }
    /* Material card hover shimmer */
    .material-card { position: relative; overflow: hidden; }
    .material-card::after {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
        transition: left 0.5s ease;
        pointer-events: none;
    }
    .material-card:hover::after { left: 100%; }
    /* Quiz card hover glow */
    .quiz-card { transition: all 0.3s ease; }
    .quiz-card:hover { box-shadow: 0 0 20px rgba(147, 51, 234, 0.12), 0 4px 12px rgba(0,0,0,0.05); }
    .quiz-card-passed { box-shadow: 0 0 15px rgba(16, 185, 129, 0.1); }
    .quiz-card-passed:hover { box-shadow: 0 0 25px rgba(16, 185, 129, 0.18), 0 4px 12px rgba(0,0,0,0.05); }
    /* Badge-new pulse for unviewed materials */
    @keyframes badgeNewPulse {
        0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.5); }
        50% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(59, 130, 246, 0); }
    }
    .badge-new { animation: badgeNewPulse 2s ease-in-out infinite; }
    /* Pulse animation for first quiz attempt button */
    @keyframes pulseGlow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(147, 51, 234, 0.5); }
        50% { box-shadow: 0 0 0 8px rgba(147, 51, 234, 0); }
    }
    .btn-quiz-first { animation: pulseGlow 2s ease-in-out infinite; }
    /* Confetti particles */
    @keyframes confettiFall {
        0% { transform: translateY(0) rotate(0deg); opacity: 1; }
        100% { transform: translateY(80px) rotate(360deg); opacity: 0; }
    }
    .confetti-particle {
        position: fixed; width: 8px; height: 8px; border-radius: 2px;
        pointer-events: none; z-index: 9999;
        animation: confettiFall 0.8s ease-out forwards;
    }
    /* Module progress ring animation */
    .module-progress-ring circle.progress-arc {
        transition: stroke-dashoffset 0.8s ease-in-out;
    }
    /* Modern Editorial Refresh for LMS Course Shell (menghilangkan border hitam kaku & memperbesar huruf) */
    #lms-course-shell .border-2.border-black {
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05) !important;
    }
    #lms-course-shell .border-black {
        border-color: #cbd5e1 !important;
    }
    #lms-course-shell .text-xs {
        font-size: 0.875rem !important;
        line-height: 1.45 !important;
    }
    #lms-course-shell .text-\[10px\],
    #lms-course-shell .text-\[11px\] {
        font-size: 0.78rem !important;
    }
</style>
@endpush

@section('content')
@php
    $colorConfig = \App\Models\LmsCourse::getColorClasses($course->color);
    $themeHex = $course->getActiveThemeHexColor() ?: '#1e3a8a';
    $scientist = $course->getScientistConfig();
    $pendingAssignments = $course->assignments->filter(fn($a) => !isset($submissionMap[$a->id]) || $submissionMap[$a->id]->status === 'draft')->count();
    $availableQuizzes = $course->quizzes->filter(fn($q) => $q->isAvailable())->count();
    $courseTitle = $course->course_name ?? $course->name;
    $teacherName = $course->teacher->user->name ?? '-';
@endphp
<div id="lms-course-shell" class="space-y-6" style="max-width: 1320px; margin: 0 auto;" x-data="{ tab: '{{ request('tab', 'modules') }}' }">
    @if(session('success'))
    <div class="bg-emerald-50 border-2 border-emerald-500 text-emerald-800 p-4 rounded-2xl flex items-center gap-3 shadow-md">
        <i class="fas fa-check-circle text-emerald-600 text-xl flex-shrink-0"></i>
        <div class="font-bold text-sm">{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="bg-rose-50 border-2 border-rose-500 text-rose-800 p-4 rounded-2xl flex items-center gap-3 shadow-md">
        <i class="fas fa-exclamation-triangle text-rose-600 text-xl flex-shrink-0"></i>
        <div class="font-bold text-sm">{{ session('error') }}</div>
    </div>
    @endif

    {{-- Active Video Conference Banner --}}
    @if($course->meeting_active)
    <div class="bg-gradient-to-r from-rose-500 via-pink-600 to-rose-600 rounded-2xl shadow-xl p-0.5 overflow-hidden animate-pulse">
        <div class="bg-slate-900/90 backdrop-blur-md px-5 py-4 rounded-[14px] flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4 text-white">
                <div class="w-12 h-12 bg-rose-500/20 text-rose-500 rounded-xl flex items-center justify-center text-2xl relative flex-shrink-0">
                    <span class="absolute inline-flex h-full w-full rounded-xl bg-rose-400 opacity-75 animate-ping"></span>
                    <i class="fas fa-video relative"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-white leading-tight flex items-center gap-2">
                        PembdaTEMU Sedang Berlangsung! 
                        <span class="bg-rose-500 text-white text-[8px] font-bold px-1.5 py-0.5 rounded-full animate-bounce">LIVE</span>
                    </h3>
                    <p class="text-gray-400 text-xs mt-0.5">
                        Guru Anda telah membuka sesi live PembdaTEMU. Klik tombol di samping untuk langsung bergabung ke kelas.
                    </p>
                </div>
            </div>
            <a href="{{ route('siswa.lms.meeting.join', $course->id) }}" class="w-full md:w-auto bg-rose-600 hover:bg-rose-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg hover:shadow-rose-900/30 transition transform hover:scale-105 active:scale-95 text-center text-xs uppercase tracking-wider flex items-center justify-center gap-1.5">
                <i class="fas fa-video"></i> Gabung PembdaTEMU
            </a>
        </div>
    </div>
    @elseif($course->meeting_scheduled_at && $course->meeting_scheduled_at->isFuture())
    <div class="bg-gradient-to-r from-amber-50 via-yellow-50 to-orange-50 border-2 border-amber-300 rounded-2xl px-5 py-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-500 text-white flex items-center justify-center text-lg flex-shrink-0">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div>
                <h3 class="font-extrabold text-sm text-amber-950 flex items-center gap-2">
                    PembdaTEMU Terjadwal
                    <span class="bg-amber-500 text-white text-[9px] font-bold px-2 py-0.5 rounded-full uppercase">Akan Datang</span>
                </h3>
                <p class="text-xs font-bold text-amber-900 mt-0.5">
                    {{ $course->meeting_scheduled_at->translatedFormat('l, d M Y • H:i') }} WIB
                </p>
                @if($course->meeting_schedule_note)
                    <p class="text-xs text-amber-800 mt-0.5">{{ $course->meeting_schedule_note }}</p>
                @endif
            </div>
        </div>
        <span class="text-[11px] font-bold text-amber-800 bg-white/80 border border-amber-200 px-3 py-1.5 rounded-xl">
            Tombol Gabung akan aktif saat guru memulai sesi
        </span>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- COURSE HERO BANNER (MODERN EDITORIAL) --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div style="background: linear-gradient(135deg, {{ $themeHex }} 0%, #0f172a 120%); border: 1px solid #1e293b; border-radius: 1.35rem; padding: 1.5rem 1.75rem; color: #ffffff; box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.25);">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.25rem;">
            <a href="{{ route('siswa.lms.index') }}" style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); color: #ffffff; padding: 0.5rem 0.95rem; border-radius: 0.75rem; font-size: 0.84rem; font-weight: 700; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Kembali ke Ruang Belajar
            </a>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                <a href="{{ route('siswa.ai.index', ['mode' => 'lms_assistant', 'prompt' => 'Bantu saya memahami materi, tugas, dan kuis pada mata pelajaran "' . $courseTitle . '".']) }}"
                   style="display: inline-flex; align-items: center; gap: 0.45rem; background: #fbbf24; color: #0f172a; padding: 0.5rem 0.95rem; border-radius: 0.75rem; font-size: 0.84rem; font-weight: 800; text-decoration: none;">
                    <i class="fas fa-robot"></i> Tanya Pembda AI
                </a>
                @if($courseProgress >= 100)
                <form action="{{ route('siswa.lms.certificates.claim', $course->id) }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" style="display: inline-flex; align-items: center; gap: 0.45rem; background: #10b981; color: #ffffff; border: none; padding: 0.5rem 1rem; border-radius: 0.75rem; font-size: 0.84rem; font-weight: 800; cursor: pointer;">
                        <i class="fas fa-trophy"></i> Ambil Sertifikat
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- Course Info --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.15rem; margin-bottom: 1.25rem;">
            <div style="width: 64px; height: 64px; border-radius: 1rem; overflow: hidden; border: 2px solid rgba(255,255,255,0.5); background: #ffffff; flex-shrink: 0;">
                <img src="{{ $course->getTeacherPhotoUrl() }}" width="64" height="64" style="width: 64px; height: 64px; object-fit: cover;" alt="{{ $teacherName }}" onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($teacherName) }}&background=0f172a&color=ffffff&bold=true'">
            </div>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span style="background: rgba(15,23,42,0.55); color: #fde047; padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 0.78rem; font-weight: 800;">{{ $course->subject->subject_name ?? $course->getShortCode() }}</span>
                    <span style="font-size: 0.86rem; color: rgba(255,255,255,0.9); font-weight: 600;">
                        <i class="fas fa-user-tie" style="margin-right: 0.3rem;"></i> {{ $teacherName }}
                    </span>
                </div>
                <h1 style="font-size: 1.65rem; font-weight: 900; color: #ffffff; margin: 0; line-height: 1.25;">{{ $courseTitle }}</h1>
            </div>
        </div>

        {{-- Progress & Quick Stats --}}
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <div style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); border-radius: 1rem; padding: 0.75rem 1.1rem; display: flex; align-items: center; gap: 0.85rem;">
                <div style="font-size: 1.45rem; font-weight: 900; color: #fde047;">{{ number_format($courseProgress) }}%</div>
                <div>
                    <div style="font-size: 0.78rem; font-weight: 800; color: #ffffff;">Progress Belajar</div>
                    <div style="font-size: 0.76rem; color: #cbd5e1;">{{ $courseProgress >= 80 ? 'Hampir Selesai' : ($courseProgress >= 40 ? 'Sedang Berjalan' : 'Baru Mulai') }}</div>
                </div>
            </div>

            @if(isset($progressBreakdown))
            <div style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); border-radius: 1rem; padding: 0.75rem 1.1rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; font-size: 0.84rem; font-weight: 700;">
                <span><i class="fas fa-file-alt" style="color: #93c5fd; margin-right: 0.3rem;"></i> Materi {{ $progressBreakdown['materials']['completed'] }}/{{ $progressBreakdown['materials']['total'] }}</span>
                <span><i class="fas fa-tasks" style="color: #fcd34d; margin-right: 0.3rem;"></i> Tugas {{ $progressBreakdown['assignments']['completed'] }}/{{ $progressBreakdown['assignments']['total'] }}</span>
                <span><i class="fas fa-question-circle" style="color: #d8b4fe; margin-right: 0.3rem;"></i> Kuis {{ $progressBreakdown['quizzes']['completed'] }}/{{ $progressBreakdown['quizzes']['total'] }}</span>
            </div>
            @endif

            <div style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); border-radius: 1rem; padding: 0.75rem 1.1rem; font-size: 0.84rem; font-weight: 700;">
                <strong style="font-size: 1.05rem;">{{ $course->modules->count() }}</strong> Modul Ajar
            </div>

            @if($pendingAssignments > 0)
            <div style="background: rgba(245, 158, 11, 0.22); border: 1px solid rgba(251, 191, 36, 0.45); border-radius: 1rem; padding: 0.75rem 1.1rem; font-size: 0.84rem; font-weight: 800; color: #fde68a;">
                {{ $pendingAssignments }} Tugas Pending
            </div>
            @endif

            @if($availableQuizzes > 0)
            <div style="background: rgba(168, 85, 247, 0.24); border: 1px solid rgba(216, 180, 254, 0.45); border-radius: 1rem; padding: 0.75rem 1.1rem; font-size: 0.84rem; font-weight: 800; color: #f3e8ff;">
                {{ $availableQuizzes }} Quiz Tersedia
            </div>
            @endif
        </div>
    </div>


    {{-- Pinned Announcements --}}
    @if(isset($course->announcements) && $course->announcements->where('is_pinned', true)->count())
    <div class="bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 rounded-2xl p-4 shadow-sm">
        <h4 class="font-bold text-amber-800 text-sm mb-2 flex items-center gap-2">
            <span class="w-6 h-6 bg-amber-100 rounded-lg flex items-center justify-center"><i class="fas fa-bullhorn text-amber-600 text-[10px] rotate-[-15deg]"></i></span>
            PENGUMUMAN PENTING
        </h4>
        @foreach($course->announcements->where('is_pinned', true)->take(2) as $ann)
        <div class="mb-2 last:mb-0 ml-8">
            <p class="font-semibold text-gray-800 text-sm">{{ $ann->title }}</p>
            <p class="text-gray-600 text-xs mt-0.5">{{ Str::limit($ann->content, 120) }}</p>
            <div class="text-[10px] text-gray-400 mt-0.5 uppercase tracking-wider font-medium">{{ $ann->created_at->diffForHumans() }}</div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB NAVIGATION (MODERN CLEAN) --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 1rem; padding: 0.45rem; display: flex; flex-wrap: wrap; gap: 0.4rem; position: sticky; top: 0.5rem; z-index: 20; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);">
        <button @click="tab = 'modules'" :style="tab === 'modules' ? 'background:#0f172a;color:#ffffff;' : 'background:#f8fafc;color:#475569;'" style="flex: 1; min-width: 90px; padding: 0.7rem 1rem; border-radius: 0.75rem; font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.15s ease;">
            <i class="fas fa-book-open"></i> <span>Modul</span>
        </button>
        <button @click="tab = 'assignments'" :style="tab === 'assignments' ? 'background:#0f172a;color:#ffffff;' : 'background:#f8fafc;color:#475569;'" style="flex: 1; min-width: 90px; padding: 0.7rem 1rem; border-radius: 0.75rem; font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.15s ease;">
            <i class="fas fa-tasks"></i> <span>Tugas</span>
            @if($pendingAssignments > 0)<span style="border-radius: 9999px; padding: 0.1rem 0.5rem; font-size: 0.74rem; font-weight: 800; background: #fbbf24; color: #0f172a;">{{ $pendingAssignments }}</span>@endif
        </button>
        <button @click="tab = 'quizzes'" :style="tab === 'quizzes' ? 'background:#0f172a;color:#ffffff;' : 'background:#f8fafc;color:#475569;'" style="flex: 1; min-width: 90px; padding: 0.7rem 1rem; border-radius: 0.75rem; font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.15s ease;">
            <i class="fas fa-question-circle"></i> <span>Quiz</span>
            @if($availableQuizzes > 0)<span style="border-radius: 9999px; padding: 0.1rem 0.5rem; font-size: 0.74rem; font-weight: 800; background: #c084fc; color: #0f172a;">{{ $availableQuizzes }}</span>@endif
        </button>
        <button @click="tab = 'announcements'" :style="tab === 'announcements' ? 'background:#0f172a;color:#ffffff;' : 'background:#f8fafc;color:#475569;'" style="flex: 1; min-width: 90px; padding: 0.7rem 1rem; border-radius: 0.75rem; font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.15s ease;">
            <i class="fas fa-bullhorn"></i> <span>Info</span>
        </button>
        <button @click="tab = 'discussions'" :style="tab === 'discussions' ? 'background:#0f172a;color:#ffffff;' : 'background:#f8fafc;color:#475569;'" style="flex: 1; min-width: 90px; padding: 0.7rem 1rem; border-radius: 0.75rem; font-size: 0.88rem; font-weight: 800; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.45rem; transition: all 0.15s ease;">
            <i class="fas fa-comments"></i> <span>Diskusi</span>
        </button>
    </div>

    @include('siswa.lms.partials.tab_modules')
    @include('siswa.lms.partials.tab_assignments')
    @include('siswa.lms.partials.tab_quizzes')
    @include('siswa.lms.partials.tab_announcements_discussions')
</div>

{{-- ═══════════════════════════════════════════════ --}}
{{-- GAME PLAYER MODAL (ALPINEJS) - PREMIUM UI --}}
{{-- ═══════════════════════════════════════════════ --}}
@include('components.lms-game-player')
@endsection

@push('scripts')
<script>
function trackMaterial(materialId, status = 'viewed') {
    fetch(`/siswa/lms/materials/${materialId}/track`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ status: status, time_spent: 0 })
    })
    .then(response => {
        if (!response.ok) throw new Error('Network error');
        return response.json();
    })
    .catch(() => {
        // Silently fail - don't show error for progress tracking
    });
}

// Mini confetti burst effect near a button
function spawnConfetti(event) {
    const colors = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899'];
    const btn = event?.target || document.body;
    const rect = btn.getBoundingClientRect();
    const cx = rect.left + rect.width / 2;
    const cy = rect.top;
    for (let i = 0; i < 12; i++) {
        const el = document.createElement('div');
        el.className = 'confetti-particle';
        el.style.left = (cx + (Math.random() - 0.5) * 60) + 'px';
        el.style.top = (cy - 10) + 'px';
        el.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
        el.style.transform = 'rotate(' + (Math.random() * 360) + 'deg)';
        el.style.animationDuration = (0.5 + Math.random() * 0.4) + 's';
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 900);
    }
}

function completeMaterial(materialId) {
    if(!confirm('Tandai materi ini sebagai selesai?')) return;
    
    fetch(`/siswa/lms/materials/${materialId}/track`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ status: 'completed', time_spent: 0 })
    })
    .then(response => {
        if (response.ok) {
            // Trigger confetti burst near the button
            spawnConfetti(event);
            // Delay reload to let confetti animation play
            setTimeout(() => window.location.reload(), 800);
        }
    });
}

function reactMaterial(materialId, type, event) {
    fetch(`/siswa/lms/materials/${materialId}/react`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ reaction_type: type })
    })
    .then(response => {
        if (response.ok) {
            const btn = event.currentTarget;
            btn.classList.add('ring-4', 'ring-blue-200', 'scale-105');
            setTimeout(() => btn.classList.remove('ring-4', 'ring-blue-200', 'scale-105'), 300);
        }
    });
}

<!-- Live Camera Modal for LMS Assignment -->
<div id="lmsCameraModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl space-y-4 p-5 animate-in fade-in zoom-in duration-200">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-extrabold text-gray-800 text-sm flex items-center gap-2">
                <i class="fas fa-camera text-emerald-600 text-base"></i> Ambil Foto Lembar Jawaban
            </h3>
            <button type="button" onclick="closeLmsCameraModal()" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center transition">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="relative bg-slate-900 rounded-2xl overflow-hidden min-h-[250px] flex items-center justify-center border-2 border-emerald-500/30">
            <video id="lmsCameraVideo" autoplay playsinline class="w-full h-full object-cover max-h-[320px]"></video>
            <canvas id="lmsCameraCanvas" class="hidden"></canvas>
            <img id="lmsCameraPreview" class="w-full h-full object-contain max-h-[320px] hidden" alt="Pratinjau Foto">
        </div>

        <div class="flex items-center justify-center gap-3 pt-1">
            <button type="button" id="lmsSnapBtn" onclick="snapLmsPhoto()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition flex items-center gap-2">
                <i class="fas fa-camera text-sm"></i> 📸 Jepret Foto
            </button>
            <button type="button" id="lmsRetakeBtn" onclick="retakeLmsPhoto()" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-xs shadow-md transition flex items-center gap-2 hidden">
                <i class="fas fa-redo"></i> 🔄 Foto Ulang
            </button>
            <button type="button" id="lmsUsePhotoBtn" onclick="useLmsCapturedPhoto()" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs shadow-md transition flex items-center gap-2 hidden">
                <i class="fas fa-check"></i> ✔️ Gunakan Foto Ini
            </button>
        </div>

        <div class="pt-2 border-t border-gray-100 text-center">
            <label class="text-xs font-bold text-gray-600 hover:text-emerald-700 cursor-pointer inline-flex items-center gap-1.5 py-1.5 px-3 rounded-xl bg-gray-100 hover:bg-gray-200 transition">
                <i class="fas fa-mobile-screen text-emerald-600"></i> Buka Aplikasi Kamera Bawaan HP
                <input type="file" accept="image/*" capture="environment" onchange="handleLmsFileSelection(this); closeLmsCameraModal();" class="hidden">
            </label>
        </div>
    </div>
</div>

@push('scripts')
<script>
let activeLmsWrapper = null;
let lmsMediaStream = null;

function getAssignmentWrapper(el) {
    if (!el) return document.querySelector('.lms-file-wrapper');
    return el.closest('.lms-file-wrapper') || document.querySelector('.lms-file-wrapper');
}

function getStore(wrapper) {
    if (!wrapper) return { files: [], photos: [] };
    if (!wrapper._lmsStore) {
        wrapper._lmsStore = {
            files: [],
            photos: []
        };
    }
    return wrapper._lmsStore;
}

function openLmsCameraModal(btn) {
    activeLmsWrapper = getAssignmentWrapper(btn);
    const modal = document.getElementById('lmsCameraModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    
    const video = document.getElementById('lmsCameraVideo');
    const preview = document.getElementById('lmsCameraPreview');
    const snapBtn = document.getElementById('lmsSnapBtn');
    const retakeBtn = document.getElementById('lmsRetakeBtn');
    const useBtn = document.getElementById('lmsUsePhotoBtn');
    
    video.classList.remove('hidden');
    preview.classList.add('hidden');
    snapBtn.classList.remove('hidden');
    retakeBtn.classList.add('hidden');
    useBtn.classList.add('hidden');

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(stream => {
                lmsMediaStream = stream;
                video.srcObject = stream;
            })
            .catch(err => {
                console.warn('getUserMedia camera error:', err);
            });
    }
}

function closeLmsCameraModal() {
    const modal = document.getElementById('lmsCameraModal');
    if (modal) modal.classList.add('hidden');
    if (lmsMediaStream) {
        lmsMediaStream.getTracks().forEach(track => track.stop());
        lmsMediaStream = null;
    }
}

function snapLmsPhoto() {
    const video = document.getElementById('lmsCameraVideo');
    const canvas = document.getElementById('lmsCameraCanvas');
    const preview = document.getElementById('lmsCameraPreview');
    const snapBtn = document.getElementById('lmsSnapBtn');
    const retakeBtn = document.getElementById('lmsRetakeBtn');
    const useBtn = document.getElementById('lmsUsePhotoBtn');

    if (!video || !canvas) return;

    canvas.width = video.videoWidth || 1280;
    canvas.height = video.videoHeight || 720;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
    preview.src = dataUrl;
    
    video.classList.add('hidden');
    preview.classList.remove('hidden');
    snapBtn.classList.add('hidden');
    retakeBtn.classList.remove('hidden');
    useBtn.classList.remove('hidden');
}

function retakeLmsPhoto() {
    const video = document.getElementById('lmsCameraVideo');
    const preview = document.getElementById('lmsCameraPreview');
    const snapBtn = document.getElementById('lmsSnapBtn');
    const retakeBtn = document.getElementById('lmsRetakeBtn');
    const useBtn = document.getElementById('lmsUsePhotoBtn');

    video.classList.remove('hidden');
    preview.classList.add('hidden');
    snapBtn.classList.remove('hidden');
    retakeBtn.classList.add('hidden');
    useBtn.classList.add('hidden');
}

function useLmsCapturedPhoto() {
    const preview = document.getElementById('lmsCameraPreview');
    if (!preview || !preview.src || !activeLmsWrapper) return;
    
    const store = getStore(activeLmsWrapper);
    store.photos.push(preview.src);
    renderLmsQueue(activeLmsWrapper);
    closeLmsCameraModal();
}

function handleLmsFileSelection(input) {
    if (!input || !input.files) return;
    const wrapper = getAssignmentWrapper(input);
    if (!wrapper) return;
    const store = getStore(wrapper);

    const allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif'];
    for (let i = 0; i < input.files.length; i++) {
        const f = input.files[i];
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        if (!allowed.includes(ext)) {
            alert('⚠️ FORMAT BERKAS DITOLAK!\n\nBerkas "' + f.name + '" berekstensi .' + ext + ' tidak diizinkan.\nHarap pilih berkas PDF atau Foto/Gambar (JPG, PNG, WEBP).');
            continue;
        }
        const maxBytes = 25 * 1024 * 1024;
        if (f.size > maxBytes) {
            const sizeMB = (f.size / (1024 * 1024)).toFixed(1);
            alert('⚠️ BERKAS TERLALU BESAR!\n\nBerkas "' + f.name + '" berukuran ' + sizeMB + ' MB. Batas maksimal per berkas adalah 25 MB.');
            continue;
        }
        const isDuplicate = store.files.some(existing => existing.name === f.name && existing.size === f.size);
        if (!isDuplicate) {
            store.files.push(f);
        }
    }
    input.value = '';
    renderLmsQueue(wrapper);
}

function removeLmsFile(btn, index) {
    const wrapper = getAssignmentWrapper(btn);
    if (!wrapper) return;
    const store = getStore(wrapper);
    store.files.splice(index, 1);
    renderLmsQueue(wrapper);
}

function removeLmsPhoto(btn, index) {
    const wrapper = getAssignmentWrapper(btn);
    if (!wrapper) return;
    const store = getStore(wrapper);
    store.photos.splice(index, 1);
    renderLmsQueue(wrapper);
}

function clearAllLmsFiles(btn) {
    const wrapper = getAssignmentWrapper(btn);
    if (!wrapper) return;
    const store = getStore(wrapper);
    store.files = [];
    store.photos = [];
    renderLmsQueue(wrapper);
}

function renderLmsQueue(wrapper) {
    if (!wrapper) return;
    const store = getStore(wrapper);
    const queueContainer = wrapper.querySelector('.lms-queue-container');
    const queueList = wrapper.querySelector('.lms-queue-list');
    const queueCount = wrapper.querySelector('.lms-queue-count');
    const hiddenInputs = wrapper.querySelector('.lms-camera-hidden');
    
    if (!queueContainer || !queueList || !queueCount || !hiddenInputs) return;

    const total = store.photos.length + store.files.length;
    queueCount.innerText = total;
    hiddenInputs.innerHTML = '';
    queueList.innerHTML = '';

    if (total === 0) {
        queueContainer.classList.add('hidden');
        return;
    }
    queueContainer.classList.remove('hidden');

    // 1. Render Camera Snapshots
    store.photos.forEach((src, idx) => {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'camera_photos[]';
        hidden.value = src;
        hiddenInputs.appendChild(hidden);

        const card = document.createElement('div');
        card.className = 'relative bg-slate-900 rounded-xl overflow-hidden p-1.5 border border-emerald-400 flex flex-col items-center justify-between text-center shadow-xs';
        card.innerHTML = `
            <img src="${src}" class="w-full h-20 object-contain rounded-lg">
            <span class="text-[10px] font-bold text-white mt-1 truncate w-full">Foto Kamera ${idx + 1}</span>
            <button type="button" onclick="removeLmsPhoto(this, ${idx})" class="mt-1 text-[10px] font-extrabold text-rose-400 hover:text-rose-200">❌ Hapus</button>
        `;
        queueList.appendChild(card);
    });

    // 2. Render Selected Files
    store.files.forEach((file, idx) => {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const isImg = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif'].includes(ext);
        const card = document.createElement('div');
        card.className = 'relative bg-white rounded-xl overflow-hidden p-2 border-2 ' + (isImg ? 'border-indigo-200' : 'border-rose-200') + ' flex flex-col items-center justify-between text-center shadow-xs';
        
        const sizeKB = (file.size / 1024).toFixed(0);
        const sizeText = file.size > 1024 * 1024 ? (file.size / (1024 * 1024)).toFixed(1) + ' MB' : sizeKB + ' KB';

        if (isImg) {
            const url = URL.createObjectURL(file);
            card.innerHTML = `
                <img src="${url}" class="w-full h-20 object-contain rounded-lg bg-slate-800">
                <span class="text-[10px] font-bold text-gray-800 mt-1 truncate w-full" title="${file.name}">${file.name}</span>
                <span class="text-[9px] text-gray-400 font-semibold">${sizeText}</span>
                <button type="button" onclick="removeLmsFile(this, ${idx})" class="mt-1 text-[10px] font-extrabold text-rose-600 hover:text-rose-800">❌ Hapus</button>
            `;
        } else {
            card.innerHTML = `
                <div class="w-full h-20 rounded-lg bg-rose-50 border border-rose-200 flex flex-col items-center justify-center p-1">
                    <i class="fas fa-file-pdf text-3xl text-rose-600 mb-1"></i>
                    <span class="text-[9px] font-black uppercase tracking-wider text-rose-700 bg-rose-100 px-1.5 py-0.5 rounded">PDF</span>
                </div>
                <span class="text-[10px] font-bold text-rose-800 mt-1 truncate w-full" title="${file.name}">${file.name}</span>
                <span class="text-[9px] text-gray-400 font-semibold">${sizeText}</span>
                <button type="button" onclick="removeLmsFile(this, ${idx})" class="mt-1 text-[10px] font-extrabold text-rose-600 hover:text-rose-800">❌ Hapus</button>
            `;
        }
        queueList.appendChild(card);
    });
}

function handleLmsAssignmentSubmit(form) {
    const wrapper = form.querySelector('.lms-file-wrapper');
    if (wrapper) {
        const store = getStore(wrapper);
        const fileInput = wrapper.querySelector('.lms-main-file-input');
        
        // Sync selected files to DataTransfer if any
        if (store.files.length > 0 && fileInput) {
            try {
                const dt = new DataTransfer();
                store.files.forEach(file => dt.items.add(file));
                fileInput.files = dt.files;
            } catch (e) {
                console.warn('DataTransfer error:', e);
            }
        }

        // Validate if file required
        const totalFiles = store.files.length + store.photos.length;
        const isRequired = wrapper.dataset.fileRequired === '1';
        const hasExisting = wrapper.dataset.hasExisting === '1';

        if (isRequired && totalFiles === 0 && !hasExisting) {
            alert('⚠️ Anda belum memilih berkas jawaban!\n\nSilakan pilih Dokumen PDF atau Foto lembar jawaban terlebih dahulu sebelum mengirim.');
            return false;
        }
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengunggah & Mengirim Jawaban... Mohon Tunggu';
        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
    }
    return true;
}

// Backward compatibility alias
function validateLmsPdfFile(input) { return handleLmsFileSelection(input); }
function validateLmsFileSize(input) { return handleLmsFileSelection(input); }
</script>
@endpush
