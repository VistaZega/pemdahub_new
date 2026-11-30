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

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: MODULES / MATERIALS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'modules'" class="space-y-6 tab-content">
        {{-- Panduan Penyelesaian Modul (Compact Collapsible / Clean Strip) --}}
        <div style="background: linear-gradient(135deg, #eff6ff 0%, #ffffff 70%); border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 1.15rem; padding: 1.15rem 1.35rem; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.85rem;">
                <span style="width: 2.25rem; height: 2.25rem; border-radius: 0.65rem; background: #2563eb; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0;">
                    <i class="fas fa-info-circle"></i>
                </span>
                <div>
                    <h4 style="font-weight: 800; font-size: 0.98rem; color: #0f172a; margin: 0;">Panduan Penyelesaian Modul Pembelajaran</h4>
                    <p style="font-size: 0.84rem; color: #475569; margin: 0.1rem 0 0;">Ikuti 4 langkah berikut pada setiap modul untuk mencapai progress 100%:</p>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem;">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #fef3c7; color: #92400e; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">1</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Pelajari Materi</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Simak PDF, Video, atau Tautan hingga waktu minimal.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #dbeafe; color: #1e40af; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">2</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Verifikasi Selesai</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Centang verifikasi lalu klik <b>Tandai Selesai</b>.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #d1fae5; color: #065f46; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">3</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Mainkan Game</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Uji pemahaman &amp; kumpulkan EXP di mini game.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #f3e8ff; color: #6b21a8; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">4</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Kuis &amp; Tugas</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Selesaikan kuis evaluasi dan kirim tugas tepat waktu.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Unassigned Materials Section (Materi Umum Siswa) --}}
        @if(isset($unassignedMaterials) && $unassignedMaterials->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
            <div class="bg-gradient-to-r from-amber-500 to-amber-600 px-5 py-4 flex items-center justify-between shadow-sm relative overflow-hidden">
                <div class="flex items-center gap-4 relative z-10">
                    <span class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-xl border border-white/30 shadow-md">
                        <i class="fas fa-folder-open text-white"></i>
                    </span>
                    <div>
                        <h3 class="font-extrabold text-white text-lg tracking-wide drop-shadow-sm">📌 Materi Umum / Tambahan</h3>
                        <p class="text-white/90 text-xs font-bold uppercase tracking-widest mt-0.5 drop-shadow-sm">
                            {{ $unassignedMaterials->count() }} MATERI AJAR
                        </p>
                    </div>
                </div>
            </div>
            <div class="p-4 divide-y divide-gray-100">
                @foreach($unassignedMaterials as $material)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-sm border border-amber-200 shrink-0">
                            <i class="fas fa-file-alt text-amber-600"></i>
                        </span>
                        <div>
                            <h4 class="font-bold text-gray-900 text-sm">{{ $material->title }}</h4>
                            <span class="text-xs text-gray-500 uppercase">{{ $material->getContentTypeLabel() }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($material->file_path && $material->fileExists())
                        <a href="{{ route('siswa.lms.materials.view', $material->id) }}" target="_blank" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1">
                            <i class="fas fa-eye"></i> Buka Materi
                        </a>
                        @elseif($material->file_url)
                        <a href="{{ $material->file_url }}" target="_blank" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1">
                            <i class="fas fa-external-link-alt"></i> Buka Tautan
                        </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @forelse($course->modules as $module)
        @php 
            $moduleColor = $module->color ?? 'blue';
            $mColor = \App\Models\LmsCourse::getColorClasses($moduleColor);
            $completedMats = $module->materials->filter(fn($m) => isset($materialProgressMap[$m->id]) && $materialProgressMap[$m->id]->status === 'completed')->count();
            $totalMats = $module->materials->count();
            $modulePercent = $totalMats > 0 ? round(($completedMats / $totalMats) * 100) : 0;
        @endphp
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
            {{-- Module Header --}}
            <div class="bg-gradient-to-r {{ $mColor['gradient'] ?? $mColor['bg'] }} px-5 py-4 flex items-center justify-between shadow-sm relative overflow-hidden">
                <div class="flex items-center gap-4 relative z-10">
                    <span class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-xl border border-white/30 shadow-md">
                        {{ $module->sequence }}
                    </span>
                    <div>
                        <h3 class="font-extrabold text-white text-lg tracking-wide drop-shadow-sm">{{ $module->title }}</h3>
                        <p class="text-white/90 text-xs font-bold uppercase tracking-widest mt-0.5 drop-shadow-sm">
                            {{ $completedMats }}/{{ $totalMats }} SELESAI
                        </p>
                    </div>
                </div>
                @if($totalMats > 0)
                <div class="flex items-center gap-3 relative z-10">
                    {{-- SVG Progress Ring --}}
                    <div class="relative w-10 h-10 flex-shrink-0 module-progress-ring">
                        <svg class="w-10 h-10 -rotate-90" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="15" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2.5"/>
                            <circle class="progress-arc" cx="18" cy="18" r="15" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round"
                                stroke-dasharray="{{ 2 * 3.14159 * 15 }}" stroke-dashoffset="{{ 2 * 3.14159 * 15 * (1 - $modulePercent / 100) }}"/>
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-[9px] font-bold text-white drop-shadow-sm">{{ $modulePercent }}%</span>
                    </div>
                    {{-- Progress Bar --}}
                    <div class="hidden sm:flex items-center gap-2">
                        <div class="w-20 bg-white/20 rounded-full h-1.5 overflow-hidden backdrop-blur-sm">
                            <div class="h-full bg-white rounded-full transition-all duration-500 shadow-sm" style="width: {{ $modulePercent }}%"></div>
                        </div>
                    </div>
                    @if($modulePercent >= 100)
                    <span class="bg-white/20 backdrop-blur-sm text-white border border-white/30 text-[8px] font-bold px-2 py-1 rounded-full uppercase tracking-widest confetti-pulse shadow-sm">✓ Tuntas</span>
                    @endif
                </div>
                @endif
            </div>
            
            {{-- Materials List --}}
            <div class="p-4 space-y-2">
                @if($module->description)
                <p class="text-sm text-gray-900 font-medium mb-3 italic px-3 py-2 border-l-2 {{ $mColor['border'] }} bg-gray-50 rounded-r-lg">{{ $module->description }}</p>
                @endif
                
                @forelse($module->materials as $material)
                @php 
                    $matProgress = $materialProgressMap[$material->id] ?? null; 
                    $isLocked = false;
                    if (($course->is_sequential || $module->is_sequential || $material->prerequisite_material_id)) {
                        if ($material->prerequisite_material_id && !in_array($material->prerequisite_material_id, $completedMaterialIds ?? [])) {
                            $isLocked = true;
                        } elseif ($loop->index > 0) {
                            $prevMat = $module->materials[$loop->index - 1] ?? null;
                            if ($prevMat && !in_array($prevMat->id, $completedMaterialIds ?? [])) {
                                $isLocked = true;
                            }
                        }
                    }
                @endphp
                <div x-data="{ 
                    expanded: false, 
                    started: false, 
                    verified: false, 
                    timer: {{ $material->material_type === 'video' ? 30 : ($material->material_type === 'pdf' || $material->material_type === 'document' ? 20 : ($material->material_type === 'link' ? 15 : 10)) }}, 
                    timerId: null, 
                    startLearning() { 
                        if (!this.started && this.timer > 0) { 
                            this.started = true; 
                            trackMaterial({{ $material->id }}, 'in_progress'); 
                            this.timerId = setInterval(() => { 
                                if (this.timer > 0) { 
                                    this.timer--; 
                                } else { 
                                    clearInterval(this.timerId); 
                                } 
                            }, 1000); 
                        } 
                    } 
                }" class="rounded-xl border border-gray-100 hover:border-{{ $moduleColor }}-200 hover:bg-{{ $moduleColor }}-50/20 transition-all overflow-hidden group/mat">
                    <div class="flex items-center justify-between p-3.5 cursor-pointer" @click="if(!{{ $isLocked ? 'true' : 'false' }}){ expanded = !expanded; if(expanded) startLearning(); trackMaterial({{ $material->id }}); } else { alert('Materi ini masih terkunci. Selesaikan materi sebelumnya terlebih dahulu.'); }">
                        <div class="flex items-center gap-3">
                            <span class="w-12 h-12 rounded-xl flex items-center justify-center text-white shadow-md flex-shrink-0 {{ $isLocked ? 'bg-amber-500' : ($material->material_type === 'pdf' ? 'bg-red-500' : ($material->material_type === 'video' ? 'bg-blue-500' : ($material->material_type === 'image' ? 'bg-green-500' : ($material->material_type === 'link' ? 'bg-purple-500' : ($material->material_type === 'interactive' ? 'bg-indigo-600' : ($material->material_type === 'document' ? 'bg-orange-500' : 'bg-gray-500')))))) }}">
                                <i class="fas text-xl {{ $isLocked ? 'fa-lock' : ($material->material_type === 'pdf' ? 'fa-file-pdf' : ($material->material_type === 'video' ? 'fa-video' : ($material->material_type === 'image' ? 'fa-image' : ($material->material_type === 'link' ? 'fa-link' : ($material->material_type === 'interactive' ? 'fa-gamepad' : ($material->material_type === 'document' ? 'fa-file-alt' : 'fa-file')))))) }}"></i>
                            </span>
                            <div>
                                <p class="font-extrabold text-gray-900 group-hover/mat:text-{{ $moduleColor }}-700 transition-colors text-base"><span class="text-{{ $moduleColor }}-500 opacity-60 font-bold mr-1.5 text-sm">{{ $module->getCode() }}-{{ $loop->iteration }}</span>{{ preg_replace('/^\d+\.\d+\s*/', '', $material->title) }}</p>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $material->getContentTypeLabel() }}</span>
                                    @if($isLocked)
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-300">
                                        <i class="fas fa-lock mr-1"></i> Terkunci
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-2">
                            @if($isLocked)
                            <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-500 text-xs font-bold border border-gray-200">
                                <i class="fas fa-lock text-xs"></i>
                                <span>Terkunci</span>
                            </div>
                            @else
                                <a href="{{ route('siswa.lms.materials.player', $material->id) }}" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                    <i class="fas fa-book-open"></i> Focus Reader
                                </a>
                                @if($matProgress && $matProgress->status === 'completed')
                                <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100">
                                    <i class="fas fa-check-circle text-xs"></i>
                                    <span class="text-[9px] font-bold">SELESAI</span>
                                </div>
                                @elseif($matProgress)
                                <div class="w-10 bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-full {{ $mColor['bg'] }} transition-all rounded-full" style="width: {{ $matProgress->progress_percent }}%"></div>
                                </div>
                                @endif
                            @endif
                            
                            <div class="flex items-center gap-1.5 opacity-0 group-hover/mat:opacity-100 transition-opacity">
                                <i class="fas fa-chevron-down text-gray-300 text-xs transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                            </div>
                        </div>
                    </div>
                    <div x-show="expanded" x-transition x-cloak @click="startLearning()" class="px-5 pb-4 border-t border-gray-100 bg-gray-50/30">
                        {{-- Media Players --}}
                        <div class="mt-4 mb-3">
                            @if($material->material_type === 'video')
                                @if($material->isYouTubeVideo())
                                    <div class="w-full rounded-xl overflow-hidden shadow-lg border border-gray-200 bg-black mb-4" style="height: 560px; width: 100%;">
                                        <iframe class="w-full h-full" src="{{ $material->getVideoEmbedUrl() }}" title="{{ $material->title }}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                    </div>
                                @else
                                    @if($material->fileExists())
                                    <div class="w-full rounded-xl overflow-hidden shadow-lg border border-gray-200 bg-black mb-4" style="height: 560px; width: 100%;">
                                        <video class="w-full h-full object-contain" controls preload="metadata">
                                            <source src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" type="{{ (str_ends_with($material->file_path ?? '', '.webm') || str_ends_with($material->file_url ?? '', '.webm')) ? 'video/webm' : 'video/mp4' }}">
                                            Browser Anda tidak mendukung tag video.
                                        </video>
                                    </div>
                                    <div class="mt-3 flex gap-2">
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh Video
                                        </a>
                                    </div>
                                    @else
                                    <div class="w-full rounded-xl p-8 border border-amber-200 bg-amber-50/60 mb-4 flex flex-col items-center justify-center text-center">
                                        <i class="fas fa-video-slash text-amber-500 text-4xl mb-2"></i>
                                        <p class="font-bold text-gray-800 text-sm">Berkas Video Belum Tersedia</p>
                                        <p class="text-xs text-amber-700 mt-1">Berkas video materi ini belum tersedia di penyimpanan server. Silakan hubungi guru pengampu.</p>
                                    </div>
                                    @endif
                                @endif
                            @elseif($material->material_type === 'image')
                                @if($material->fileExists())
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-100 bg-gray-900 flex justify-center">
                                    <img src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" class="max-h-[400px] object-contain w-auto h-auto" alt="{{ $material->title }}">
                                </div>
                                <div class="mt-3 flex gap-2">
                                    <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-download"></i> Unduh Gambar
                                    </a>
                                </div>
                                @else
                                <div class="w-full rounded-xl p-8 border border-amber-200 bg-amber-50/60 mb-4 flex flex-col items-center justify-center text-center">
                                    <i class="fas fa-image text-amber-500 text-4xl mb-2"></i>
                                    <p class="font-bold text-gray-800 text-sm">Berkas Gambar Belum Tersedia</p>
                                    <p class="text-xs text-amber-700 mt-1">Berkas gambar materi ini belum tersedia di penyimpanan server.</p>
                                </div>
                                @endif
                            @elseif(($material->material_type === 'pdf' || str_ends_with(strtolower($material->file_name ?? $material->file_path ?? ''), '.pdf') || str_contains(strtolower($material->title ?? ''), '[pdf]')) && strtolower(pathinfo($material->file_name ?? $material->file_path ?? '', PATHINFO_EXTENSION)) === 'pdf')
                                @if($material->fileExists())
                                <!-- Embed PDF Viewer -->
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4" style="height: 600px;">
                                    <iframe src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" class="w-full h-full" frameborder="0"></iframe>
                                </div>

                                <div class="p-4 rounded-xl border border-red-100 bg-red-50/30 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-red-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-file-pdf text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen PDF Terlampir</p>
                                            <p class="text-[10px] text-gray-400 font-medium">Ukuran: {{ $material->file_size ? number_format($material->file_size / (1024 * 1024), 2) . ' MB' : 'Tidak diketahui' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '#') }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50/10 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
                                        </a>
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh PDF
                                        </a>
                                    </div>
                                </div>
                                @else
                                <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-file-pdf text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen PDF Terlampir</p>
                                            <p class="text-[11px] text-amber-800 font-medium">⚠️ Berkas fisik belum tersedia di server{{ $material->file_size ? ' (Ukuran tercatat: ' . number_format($material->file_size / (1024 * 1024), 2) . ' MB)' : '' }}. Silakan hubungi guru pengampu untuk mengunggah ulang.</p>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="px-3 py-1.5 rounded-xl bg-gray-200 text-gray-400 font-bold text-xs flex items-center gap-1.5 cursor-not-allowed">
                                            <i class="fas fa-ban"></i> Berkas Belum Ada
                                        </span>
                                    </div>
                                </div>
                                @endif
                            @elseif($material->material_type === 'link')
                                <div class="p-4 rounded-xl border border-purple-100 bg-purple-50/30 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-purple-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-link text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Tautan Luar / Link Eksternal</p>
                                            <p class="text-[10px] text-gray-400 font-medium truncate max-w-xs sm:max-w-md">{{ $material->file_url }}</p>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="{{ $material->file_url }}" target="_blank" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Kunjungi Tautan
                                        </a>
                                    </div>
                                </div>
                            @elseif($material->material_type === 'interactive')
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-indigo-100 bg-indigo-900/5 mb-4" style="height: 400px;">
                                    <iframe :src="expanded ? '{{ $material->file_url }}' : ''" class="w-full h-full" frameborder="0" allowfullscreen allow="geolocation *; microphone *; camera *; midi *; encrypted-media *; autoplay *"></iframe>
                                </div>
                                <div class="flex justify-end pt-2">
                                    <a href="{{ $material->file_url }}" target="_blank" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-external-link-alt"></i> Buka Layar Penuh
                                    </a>
                                </div>
                            @elseif($material->file_path)
                                @php $hasPhysicalFile = $material->fileExists(); @endphp
                                <div class="p-4 rounded-xl border {{ $hasPhysicalFile ? 'border-blue-100 bg-blue-50/30' : 'border-amber-200 bg-amber-50/60' }} flex items-center justify-between gap-4 mb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl {{ $hasPhysicalFile ? 'bg-blue-500' : 'bg-amber-500' }} text-white flex items-center justify-center shadow-md">
                                            <i class="fas {{ $hasPhysicalFile ? 'fa-file-alt' : 'fa-exclamation-triangle' }} text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen Terlampir: {{ $material->file_name ?: ($material->title ?: 'File Materi') }}</p>
                                            <p class="text-[10px] {{ $hasPhysicalFile ? 'text-gray-400 font-medium' : 'text-amber-800 font-semibold' }}">
                                                Tipe: {{ strtoupper(pathinfo($material->file_name ?? $material->file_path ?? 'DOC', PATHINFO_EXTENSION)) }}{{ $material->file_size ? ' · ' . number_format($material->file_size / 1024, 0) . ' KB' : '' }}
                                                @if(!$hasPhysicalFile)
                                                    · <span class="text-amber-800">⚠️ Berkas belum tersedia di server (hubungi guru pengampu)</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($hasPhysicalFile)
                                        <a href="{{ route('siswa.lms.materials.view', $material->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50/10 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Buka / Preview
                                        </a>
                                        <a href="{{ route('siswa.lms.materials.download', $material->id) }}" download class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh File
                                        </a>
                                        @else
                                        <span class="px-3 py-1.5 rounded-xl bg-gray-200 text-gray-400 font-bold text-xs flex items-center gap-1.5 cursor-not-allowed">
                                            <i class="fas fa-ban"></i> Berkas Belum Ada
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Text Content --}}
                        @if($material->content)
                        <div class="prose prose-sm max-w-none text-gray-900 prose-p:text-gray-900 prose-headings:text-black prose-li:text-gray-900 prose-strong:text-black mt-3 mb-4">{!! formatLmsContent($material->content) !!}</div>
                        @endif
                        
                        {{-- ═══════════════════════════════════════════════ --}}
                        {{-- PANEL PEMBDA AI STUDIO — 3 AKSI AI           --}}
                        {{-- ═══════════════════════════════════════════════ --}}
                        <div class="ai-panel-inline mt-5 rounded-2xl border-2 border-black overflow-hidden shadow-lg" style="background: linear-gradient(135deg, #090d16 0%, #1e1b4b 100%) !important;">
                            {{-- Header --}}
                            <div class="flex items-center justify-between px-4 py-3 border-b border-white/10">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-violet-600 flex items-center justify-center border border-white/20 shadow">
                                        <i class="fas fa-robot text-amber-300 text-xs"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-black text-white leading-none">Pembda AI Studio</h4>
                                        <p class="text-[9px] text-slate-400 font-bold mt-0.5">Bantu pahami materi ini</p>
                                    </div>
                                </div>
                                @php
                                    $qRem = $aiQuotaInfo['remaining'] ?? 0;
                                    $qLim = $aiQuotaInfo['limit'] ?? 30;
                                @endphp
                                <div class="ai-quota-badge ai-quota-badge-{{ $material->id }} px-2.5 py-1 rounded-lg border text-[10px] font-black {{ $qRem > 0 ? 'bg-emerald-500/20 border-emerald-400/40 text-emerald-200' : 'bg-red-500/20 border-red-400/40 text-red-200' }}">
                                    <i class="fas fa-bolt mr-1 {{ $qRem > 0 ? 'text-amber-300' : 'text-red-300' }}"></i>Stok Kuota: {{ $qRem }}/{{ $qLim }}
                                </div>
                            </div>
                            {{-- 3 Tombol Aksi --}}
                            <div class="px-4 py-3 flex flex-wrap gap-2">
                                <button type="button" onclick="triggerAiAssist({{ $material->id }}, 'summarize', this)"
                                    class="ai-action-btn flex items-center gap-1.5 px-3 py-2 rounded-xl text-[11px] font-black transition border-2 border-black shadow-md cursor-pointer"
                                    style="background-color: #f59e0b !important; color: #000 !important;">
                                    <i class="fas fa-compress-alt text-[10px]"></i>
                                    <span>📋 Ringkaskan</span>
                                </button>
                                <button type="button" onclick="triggerAiAssist({{ $material->id }}, 'explain', this)"
                                    class="ai-action-btn flex items-center gap-1.5 px-3 py-2 rounded-xl text-[11px] font-black transition border-2 border-black shadow-md cursor-pointer"
                                    style="background-color: #6d28d9 !important; color: #fff !important;">
                                    <i class="fas fa-lightbulb text-[10px]"></i>
                                    <span>💡 Jelaskan</span>
                                </button>
                                <button type="button" onclick="triggerAiAssist({{ $material->id }}, 'practice', this)"
                                    class="ai-action-btn flex items-center gap-1.5 px-3 py-2 rounded-xl text-[11px] font-black transition border-2 border-black shadow-md cursor-pointer"
                                    style="background-color: #059669 !important; color: #fff !important;">
                                    <i class="fas fa-pencil-alt text-[10px]"></i>
                                    <span>📝 Buat Soal</span>
                                </button>
                            </div>
                            {{-- Result area --}}
                            <div class="ai-result-area-{{ $material->id }} hidden px-4 pb-4">
                                <div class="ai-loading-{{ $material->id }} hidden flex items-center gap-2 py-3 px-3 rounded-xl bg-white/5 border border-white/10">
                                    <div class="flex gap-1">
                                        <span class="w-1.5 h-1.5 bg-amber-400 rounded-full animate-bounce" style="animation-delay:0s"></span>
                                        <span class="w-1.5 h-1.5 bg-violet-400 rounded-full animate-bounce" style="animation-delay:.15s"></span>
                                        <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full animate-bounce" style="animation-delay:.3s"></span>
                                    </div>
                                    <span class="ai-loading-text-{{ $material->id }} text-[10px] font-black text-slate-300">Memproses...</span>
                                </div>
                                <div class="ai-result-content-{{ $material->id }} hidden">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="ai-result-label-{{ $material->id }} text-[9px] font-black text-amber-400 uppercase tracking-wider"></span>
                                        <div class="flex items-center gap-1.5">
                                            <span class="ai-cached-badge-{{ $material->id }} hidden text-[8px] font-black text-emerald-400 bg-emerald-900/40 px-1.5 py-0.5 rounded border border-emerald-600">
                                                <i class="fas fa-bolt mr-0.5"></i>Cache
                                            </span>
                                            <button type="button" onclick="copyAiResultInline({{ $material->id }})" title="Salin"
                                                class="text-[9px] px-2 py-0.5 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 font-black border border-white/20 transition cursor-pointer">
                                                <i class="fas fa-copy mr-0.5"></i>Salin
                                            </button>
                                            <button type="button" onclick="closeAiResultInline({{ $material->id }})" title="Tutup"
                                                class="text-[9px] px-2 py-0.5 rounded-lg bg-red-900/40 hover:bg-red-900/70 text-red-300 font-black border border-red-700 transition cursor-pointer">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="ai-result-body-{{ $material->id }} prose prose-invert prose-sm max-w-none p-4 rounded-xl bg-white/5 border border-white/10 text-slate-200 leading-relaxed max-h-[400px] overflow-y-auto text-xs"></div>
                                    <div class="ai-error-msg-{{ $material->id }} hidden mt-2 p-3 rounded-xl bg-red-900/40 border border-red-700 text-red-300 text-[10px] font-bold"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Material Reaction --}}
                        @php $myReaction = $reactionsMap[$material->id]->reaction_type ?? null; @endphp
                        <div class="mt-6 pt-4 border-t border-gray-100">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3 text-center">Bagaimana tanggapan Anda tentang materi ini?</p>
                            <div class="flex items-center justify-center gap-3">
                                <button @click.stop="reactMaterial({{ $material->id }}, 'like', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'like' ? 'bg-blue-100 text-blue-700 border-2 border-blue-300' : 'bg-gray-50 text-gray-600 hover:bg-blue-50 hover:text-blue-600 border-2 border-transparent' }}">
                                    👍 Paham
                                </button>
                                <button @click.stop="reactMaterial({{ $material->id }}, 'confused', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'confused' ? 'bg-orange-100 text-orange-700 border-2 border-orange-300' : 'bg-gray-50 text-gray-600 hover:bg-orange-50 hover:text-orange-600 border-2 border-transparent' }}">
                                    🤔 Membingungkan
                                </button>
                                <button @click.stop="reactMaterial({{ $material->id }}, 'insightful', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'insightful' ? 'bg-emerald-100 text-emerald-700 border-2 border-emerald-300' : 'bg-gray-50 text-gray-600 hover:bg-emerald-50 hover:text-emerald-600 border-2 border-transparent' }}">
                                    🚀 Sangat Menarik
                                </button>
                            </div>
                        </div>

                        @if(!$matProgress || $matProgress->status !== 'completed')
                        <div class="mt-5 p-4 rounded-xl border-2 border-dashed transition-all" :class="timer === 0 && verified ? 'border-emerald-300 bg-emerald-50/50' : 'border-amber-300 bg-amber-50/60'">
                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                <div class="flex items-start gap-3.5 flex-1">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm transition-all" :class="timer === 0 ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white animate-pulse'">
                                        <i class="fas" :class="timer === 0 ? 'fa-user-shield' : 'fa-hourglass-half'"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="font-extrabold text-gray-800 text-xs uppercase tracking-wider">Verifikasi Pembelajaran Aktif</p>
                                            <template x-if="timer > 0">
                                                <span class="px-2 py-0.5 rounded-md bg-amber-200 text-amber-900 font-mono text-[10px] font-bold animate-pulse" x-text="'Waktu Belajar: ' + timer + ' detik'"></span>
                                            </template>
                                            <template x-if="timer === 0">
                                                <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold"><i class="fas fa-check"></i> Waktu Minimal Terpenuhi</span>
                                            </template>
                                        </div>

                                        <template x-if="timer > 0">
                                            <p class="text-xs text-amber-800 font-medium mt-1 leading-relaxed">
                                                @if($material->material_type === 'video')
                                                    <i class="fas fa-video mr-1 text-amber-600"></i> Wajib menyimak video ini terlebih dahulu sebelum tombol penyelesaian terbuka.
                                                @elseif($material->material_type === 'pdf' || $material->material_type === 'document')
                                                    <i class="fas fa-file-pdf mr-1 text-amber-600"></i> Wajib membaca & mempelajari isi dokumen materi ini sebelum tombol penyelesaian terbuka.
                                                @elseif($material->material_type === 'link')
                                                    <i class="fas fa-link mr-1 text-amber-600"></i> Wajib mengunjungi tautan eksternal ini sebelum tombol penyelesaian terbuka.
                                                @else
                                                    <i class="fas fa-book-reader mr-1 text-amber-600"></i> Wajib membaca materi teks ini sebelum tombol penyelesaian terbuka.
                                                @endif
                                            </p>
                                        </template>

                                        <template x-if="timer === 0">
                                            <label class="flex items-start sm:items-center gap-2.5 mt-2 cursor-pointer select-none group/lbl">
                                                <input type="checkbox" x-model="verified" class="w-4 h-4 mt-0.5 sm:mt-0 text-emerald-600 rounded border-gray-300 focus:ring-emerald-500 cursor-pointer shadow-sm">
                                                <span class="text-xs font-bold text-gray-700 group-hover/lbl:text-emerald-700 transition-colors">
                                                    @if($material->material_type === 'video')
                                                        Saya menyatakan telah menonton & memahami isi video pembelajaran ini hingga selesai.
                                                    @elseif($material->material_type === 'pdf' || $material->material_type === 'document')
                                                        Saya menyatakan telah membaca & memahami seluruh isi dokumen materi ini dengan saksama.
                                                    @elseif($material->material_type === 'link')
                                                        Saya menyatakan telah mengunjungi & mempelajari materi pada tautan tersebut.
                                                    @else
                                                        Saya menyatakan telah membaca & memahami materi pembelajaran ini dengan saksama.
                                                    @endif
                                                </span>
                                            </label>
                                        </template>
                                    </div>
                                </div>

                                <div class="w-full sm:w-auto flex justify-end">
                                    <template x-if="timer > 0">
                                        <button disabled class="w-full sm:w-auto px-4 py-2.5 bg-gray-200 text-gray-400 text-xs font-bold rounded-xl cursor-not-allowed flex items-center justify-center gap-2 border border-gray-300">
                                            <i class="fas fa-lock text-gray-400"></i> Tandai Selesai (<span x-text="timer + 's'"></span>)
                                        </button>
                                    </template>

                                    <template x-if="timer === 0">
                                        <button @click.stop="if(verified) { completeMaterial({{ $material->id }}) } else { alert('Silakan centang kotak verifikasi pernyataan bahwa Anda telah membaca/menonton materi ini terlebih dahulu.') }" 
                                                :disabled="!verified"
                                                :class="verified ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md hover:shadow-lg cursor-pointer transform hover:-translate-y-0.5' : 'bg-gray-200 text-gray-400 cursor-not-allowed border border-gray-300'"
                                                class="w-full sm:w-auto px-5 py-2.5 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-2">
                                            <i class="fas" :class="verified ? 'fa-check-double' : 'fa-lock'"></i> Tandai Selesai & Tingkatkan Progress
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="flex justify-end pt-3">
                            <span class="flex items-center gap-2 px-4 py-2 bg-emerald-100 text-emerald-800 rounded-xl text-xs font-extrabold border border-emerald-300 shadow-sm">
                                <i class="fas fa-check-circle text-emerald-600 text-sm"></i> MATERI TELAH DISELESAIKAN & TERVERIFIKASI
                            </span>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-8 bg-gray-50/50 rounded-xl border-2 border-dashed border-gray-100 text-center">
                    <i class="fas fa-file-invoice text-2xl text-gray-200 mb-2"></i>
                    <p class="text-xs text-gray-400 font-medium italic">Belum ada materi di modul ini.</p>
                </div>
                @endforelse
            </div>

            {{-- Games List --}}
            @if($module->games->count() > 0)
            <div class="px-4 pb-4 space-y-2 mt-4">
                <h4 class="text-[10px] font-bold text-indigo-500 uppercase tracking-widest mb-2 px-1 flex items-center gap-1.5"><i class="fas fa-gamepad"></i> Mini Games ({{ $module->games->count() }})</h4>
                @foreach($module->games as $game)
                @php $attempt = $gameAttemptMap[$game->id] ?? null; @endphp
                <div class="bg-indigo-50/50 rounded-xl border border-indigo-100 px-5 py-4 flex items-center justify-between group">
                    <div class="flex items-center gap-4">
                        <span class="w-11 h-11 shrink-0 mr-2 rounded-xl flex items-center justify-center text-white shadow-sm {{ $attempt ? 'bg-emerald-500' : 'bg-indigo-600' }}">
                            <i class="fas {{ $attempt ? 'fa-check text-xl' : 'fa-gamepad text-xl' }}"></i>
                        </span>
                        <div>
                            <p class="font-bold text-indigo-900 text-base flex items-center gap-2">
                                {{ $game->title }}
                                <span class="bg-white text-indigo-700 text-[9px] font-bold px-1.5 py-0.5 rounded-md uppercase border border-indigo-200 shadow-sm">{{ str_replace('_', ' ', $game->game_type) }}</span>
                            </p>
                            <p class="text-[10px] text-indigo-400 font-bold uppercase mt-1"><i class="fas fa-star text-yellow-400"></i> REWARD: {{ $game->reward_points }} EXP</p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        @if($attempt)
                            <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-xs font-bold border border-emerald-200">
                                <i class="fas fa-check-circle"></i> Selesai (+{{ $attempt->score }} EXP)
                            </span>
                        @else
                            <button @click="$dispatch('open-game-player', { id: {{ $game->id }}, type: '{{ $game->game_type }}', title: '{{ addslashes($game->title) }}', data: {{ json_encode($game->game_data) }}, reward: {{ $game->reward_points }}, time_limit: {{ $game->time_limit ?: 'null' }}, lives_count: {{ $game->lives_count ?: 'null' }} })" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold uppercase tracking-wide hover:bg-indigo-700 transition shadow-sm hover:shadow">
                                <i class="fas fa-play"></i> Mainkan
                            </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-blue-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-book-reader text-3xl text-blue-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Modul</h3>
            <p class="text-gray-400 text-sm">Guru belum mengunggah materi pelajaran.</p>
        </div>
        @endforelse
    </div>

    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: ASSIGNMENTS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'assignments'" class="space-y-4 tab-content">
        @forelse($course->assignments as $assignment)
        @php
            $sub = $submissionMap[$assignment->id] ?? null;
            $myGroup = $studentGroupMap[$assignment->id] ?? null;
            $isGroupWork = $assignment->isGroupAssignment();
            $isLeader = $myGroup && $myGroup->isLeader($student->id);
            $hasModule = (bool)$assignment->module;
            $qModColor = $hasModule ? ($assignment->module->color ?? 'purple') : 'purple';
            $qColorClasses = \App\Models\LmsCourse::getColorClasses($qModColor);
            $hasModule = false; // Force light theme for nested elements
        @endphp
        <div class="rounded-2xl shadow-sm border p-5 hover:shadow-md transition-all bg-white border-l-4 {{ $isGroupWork ? 'border-purple-600' : str_replace('200', '500', $qColorClasses['border'] ?? 'border-blue-500') }} text-gray-800 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 opacity-[0.03] rounded-bl-full {{ $isGroupWork ? 'bg-purple-600' : ($qColorClasses['bg'] ?? 'bg-blue-600') }}"></div>
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-start gap-4 flex-1 min-w-0">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center flex-shrink-0 border {{ $isGroupWork ? 'bg-gradient-to-br from-purple-50 to-purple-100 text-purple-600 border-purple-200 shadow-md' : 'bg-gradient-to-br from-emerald-50 to-emerald-100 text-emerald-600 border-emerald-100 shadow-md' }}">
                        <i class="fas {{ $isGroupWork ? 'fa-users' : 'fa-tasks' }} text-2xl"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <h4 class="font-extrabold text-xl leading-tight {{ $hasModule ? 'text-white' : 'text-gray-900' }}">{{ $assignment->title }}</h4>
                            @if($isGroupWork)
                            <span class="bg-purple-100 text-purple-800 text-[10px] font-extrabold px-3 py-1 rounded-full border border-purple-300 uppercase tracking-widest shadow-sm flex items-center gap-1">
                                <i class="fas fa-users text-xs"></i> TUGAS KELOMPOK
                            </span>
                            @endif
                            @if($assignment->allow_resubmit)
                            <span class="bg-blue-50 text-blue-700 text-[10px] font-extrabold px-3 py-1 rounded-full border border-blue-200 uppercase tracking-widest shadow-sm">REVISI OK</span>
                            @endif
                        </div>
                        {{-- Status Pipeline --}}
                        @php
                            $pipelineStep = 0;
                            if($sub && $sub->status !== 'draft') $pipelineStep = 1;
                            if($sub && $sub->status === 'graded') $pipelineStep = 2;
                        @endphp
                        <div class="flex items-center gap-0 my-3">
                            {{-- Step 1: Belum Dikumpulkan --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 0 ? ($pipelineStep === 0 ? 'bg-amber-500 text-white ring-4 ring-amber-100' : 'bg-emerald-500 text-white') : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep > 0)<i class="fas fa-check text-[10px]"></i>@else<span>1</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 0 ? ($hasModule ? 'text-amber-300' : 'text-amber-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Belum</span>
                            </div>
                            <div class="w-8 sm:w-12 h-1 {{ $pipelineStep >= 1 ? ($hasModule ? 'bg-white/40' : 'bg-emerald-400') : ($hasModule ? 'bg-white/10' : 'bg-gray-200') }} mx-2 rounded-full"></div>
                            {{-- Step 2: Dikumpulkan --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 1 ? ($pipelineStep === 1 ? 'bg-blue-500 text-white ring-4 ring-blue-100' : 'bg-emerald-500 text-white') : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep > 1)<i class="fas fa-check text-[10px]"></i>@else<span>2</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 1 ? ($hasModule ? 'text-blue-300' : 'text-blue-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Dikumpulkan</span>
                            </div>
                            <div class="w-8 sm:w-12 h-1 {{ $pipelineStep >= 2 ? ($hasModule ? 'bg-white/40' : 'bg-emerald-400') : ($hasModule ? 'bg-white/10' : 'bg-gray-200') }} mx-2 rounded-full"></div>
                            {{-- Step 3: Dinilai --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 2 ? 'bg-emerald-500 text-white ring-4 ring-emerald-100' : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep >= 2)<i class="fas fa-check text-[10px]"></i>@else<span>3</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 2 ? ($hasModule ? 'text-emerald-300' : 'text-emerald-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Dinilai</span>
                            </div>
                        </div>

                        {{-- Group Assignment Info Card --}}
                        @if($isGroupWork)
                            @if($myGroup)
                            <div class="p-4 rounded-2xl border-2 border-purple-200 bg-purple-50/80 mb-4 space-y-2">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div class="flex items-center gap-2 font-black text-purple-900 text-sm">
                                        <i class="fas fa-users text-purple-600"></i>
                                        <span>{{ $myGroup->name }}</span>
                                        @if($isLeader)
                                        <span class="bg-amber-400 text-black text-[10px] px-2.5 py-0.5 rounded-full border border-black uppercase tracking-wider font-extrabold shadow-xs">👑 Anda Ketua Kelompok</span>
                                        @else
                                        <span class="bg-purple-200 text-purple-800 text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider font-extrabold">Anggota</span>
                                        @endif
                                    </div>
                                    <div class="text-xs font-bold text-gray-600">
                                        Ketua Kelompok: <strong class="text-gray-900">{{ $myGroup->leader?->user?->name ?? $myGroup->leader?->full_name ?? 'Belum Ditunjuk' }}</strong>
                                    </div>
                                </div>
                                @if(!empty($myGroup->theme))
                                <div class="text-xs font-bold text-purple-950 bg-white/90 border border-purple-200 rounded-xl px-3 py-1.5 flex items-center gap-2">
                                    <i class="fas fa-lightbulb text-amber-500 shrink-0"></i>
                                    <span><strong class="text-purple-700 uppercase text-[10px]">Tema / Proyek:</strong> {{ $myGroup->theme }}</span>
                                </div>
                                @endif
                                <div class="text-xs text-gray-700 font-medium">
                                    <span class="font-bold text-purple-900">Daftar Anggota Kelompok:</span>
                                    <span class="text-gray-600">{{ $myGroup->members->pluck('user.name')->filter()->implode(', ') ?: ($myGroup->members->pluck('full_name')->filter()->implode(', ') ?: '—') }}</span>
                                </div>
                            </div>
                            @else
                            <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-amber-900 mb-4 text-xs font-bold flex items-center gap-2">
                                <i class="fas fa-info-circle text-amber-600 text-lg flex-shrink-0"></i>
                                <span>Tugas ini diset sebagai Tugas Kelompok, namun Anda belum dimasukkan ke dalam kelompok oleh Guru. Anda tetap dapat mengumpulkan tugas mandiri melalui form di bawah.</span>
                            </div>
                            @endif
                        @endif

                        @if($assignment->description)
                            <div class="text-sm font-bold mt-2 mb-4 p-3 rounded-xl border-l-4 shadow-sm {{ $hasModule ? 'bg-white/10 border-white/20 text-white/90' : 'bg-gray-50 border-emerald-300 text-gray-800' }}">{!! balanceHtmlTags($assignment->description) !!}</div>
                        @endif

                        @if($assignment->file_path)
                            @php
                                $ext = strtolower(pathinfo($assignment->file_path, PATHINFO_EXTENSION));
                                $isPdf = $ext === 'pdf';
                                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif']);
                                $fileUrl = Storage::disk('public')->url($assignment->file_path);
                            @endphp
                            
                            @if($isPdf)
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4 mt-2" style="height: 500px;">
                                    <iframe src="{{ $fileUrl }}" class="w-full h-full" frameborder="0"></iframe>
                                </div>
                            @elseif($isImg)
                                <div class="w-full max-h-[450px] rounded-2xl overflow-hidden shadow-md border border-gray-200 bg-slate-900 flex items-center justify-center p-2 mb-4 mt-2">
                                    <img src="{{ $fileUrl }}" class="max-h-[420px] object-contain rounded-xl cursor-pointer hover:scale-102 transition-transform" onclick="window.open('{{ $fileUrl }}', '_blank')" alt="Lampiran Soal">
                                </div>
                            @endif

                            <div class="p-4 rounded-xl border {{ $hasModule ? 'border-white/20 bg-white/10' : 'border-blue-100 bg-blue-50/30' }} flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 mt-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl {{ $isPdf ? 'bg-red-500' : ($isImg ? 'bg-indigo-500' : 'bg-blue-500') }} text-white flex items-center justify-center shadow-md flex-shrink-0">
                                        <i class="fas {{ $isPdf ? 'fa-file-pdf' : ($isImg ? 'fa-image' : 'fa-file-alt') }} text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-sm {{ $hasModule ? 'text-white' : 'text-gray-800' }}">File Lampiran Soal / Instruksi Guru</p>
                                        <p class="text-[10px] font-medium {{ $hasModule ? 'text-white/60' : 'text-gray-500' }}">Format: {{ strtoupper($ext) }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <a href="{{ $fileUrl }}" target="_blank" class="flex-1 sm:flex-none justify-center px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-external-link-alt"></i> Buka Penuh
                                    </a>
                                </div>
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-3 text-[11px] font-extrabold uppercase tracking-widest">
                            @if($assignment->deadline)
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? ($assignment->isOverdue() ? 'bg-rose-500/20 text-white border-rose-500/30' : 'bg-white/15 text-white border-white/10') : ($assignment->isOverdue() ? 'bg-rose-50 text-rose-600 border-rose-200' : 'bg-white text-gray-600 border-gray-200') }}">
                                <i class="fas fa-clock text-sm"></i>
                                DEADLINE: {{ $assignment->deadline->format('d M Y H:i') }}
                                @if($assignment->isOverdue()) <span class="animate-pulse text-rose-500 ml-1">(TELAT)</span> @endif
                            </span>
                            @endif
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-white text-gray-600 border-gray-200' }}"><i class="fas fa-star text-sm {{ $hasModule ? 'text-yellow-200' : 'text-amber-500' }}"></i> SKOR MAKS: {{ $assignment->max_score }}</span>
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-white text-gray-600 border-gray-200' }}"><i class="fas fa-hashtag text-sm text-blue-500"></i> {{ $assignment->getAssignmentTypeLabel() }}</span>
                        </div>
                    </div>
                </div>
                @if($sub && ($sub->status === 'graded' || $sub->score !== null))
                <div class="text-center ml-4 flex-shrink-0 bg-emerald-50 rounded-2xl p-4 border-2 border-emerald-100 shadow-sm">
                    <div class="text-3xl font-extrabold leading-none text-emerald-600">{{ $sub->score }}</div>
                    <div class="text-[11px] font-extrabold mt-1.5 uppercase tracking-widest text-emerald-800/80">{{ $isGroupWork ? 'NILAI KELOMPOK' : 'NILAI ANDA' }}</div>
                </div>
                @elseif($sub && $sub->status !== 'draft')
                <span class="px-4 py-2 rounded-xl text-xs font-extrabold border-2 uppercase tracking-widest ml-4 flex-shrink-0 shadow-sm bg-blue-50 text-blue-700 border-blue-200">{{ $sub->getStatusLabel() }}</span>
                @endif
            </div>

            @if($sub && $sub->feedback)
            <div class="border rounded-xl p-3 mb-3 text-sm flex items-start gap-2 {{ $hasModule ? 'bg-white/15 border-white/20 text-white' : 'bg-emerald-50 border-emerald-200 text-gray-800' }}">
                <i class="fas fa-comment-dots mt-0.5 {{ $hasModule ? 'text-yellow-200' : 'text-emerald-500' }}"></i>
                <div><strong class="{{ $hasModule ? 'text-white font-bold' : 'text-emerald-700' }}">Feedback:</strong> {{ $sub->feedback }}</div>
            </div>
            @endif

            @if($sub && $sub->teacher_notes)
            <div class="border rounded-xl p-3 mb-3 text-sm flex items-start gap-2 {{ $hasModule ? 'bg-white/15 border-white/20 text-white' : 'bg-blue-50 border-blue-200 text-gray-800' }}">
                <i class="fas fa-sticky-note mt-0.5 {{ $hasModule ? 'text-yellow-200' : 'text-blue-500' }}"></i>
                <div><strong class="{{ $hasModule ? 'text-white font-bold' : 'text-blue-700' }}">Catatan Guru:</strong> {{ $sub->teacher_notes }}</div>
            </div>
            @endif

            @if($sub && ($sub->submission_text || count($sub->file_list) > 0))
            <div class="border border-gray-100 bg-gray-50 rounded-xl p-4 mb-3">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2 flex items-center justify-between">
                    <span><i class="fas fa-paperclip"></i> {{ $isGroupWork ? 'Jawaban / Berkas Tugas Kelompok' : 'Jawaban / Tugas Anda' }}</span>
                    @if($isGroupWork && $sub->student)
                    <span class="text-[10px] font-semibold text-purple-700">(Dikumpulkan oleh: {{ $sub->student->user->name ?? $sub->student->full_name }})</span>
                    @endif
                </p>
                @if($sub->submission_text)
                <div class="bg-white border border-gray-200 rounded-lg p-3 text-sm text-gray-700 whitespace-pre-wrap mb-3">{!! $sub->submission_text !!}</div>
                @endif
                @if(count($sub->file_list) > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($sub->file_list as $fIndex => $fPath)
                        @php $isImg = \App\Models\LmsSubmission::isImagePath($fPath); @endphp
                        <div class="bg-white border border-gray-200 rounded-xl p-2 flex flex-col items-center justify-between text-center shadow-2xs group relative">
                            @if($isImg)
                                <div class="w-full h-24 rounded-lg overflow-hidden bg-slate-900 mb-1.5 flex items-center justify-center">
                                    <img src="{{ Storage::disk('public')->url($fPath) }}" class="max-h-full max-w-full object-contain cursor-pointer hover:scale-105 transition-transform" onclick="window.open('{{ Storage::disk('public')->url($fPath) }}', '_blank')" alt="Foto Berkas {{ $fIndex + 1 }}">
                                </div>
                                <span class="text-[11px] font-bold text-gray-700 truncate w-full">Foto {{ $fIndex + 1 }}</span>
                            @else
                                <div class="w-full h-24 rounded-lg bg-rose-50 flex items-center justify-center mb-1.5 border border-rose-100">
                                    <i class="fas fa-file-pdf text-3xl text-rose-600"></i>
                                </div>
                                <span class="text-[11px] font-bold text-rose-700 truncate w-full">Dokumen PDF</span>
                            @endif
                            <a href="{{ Storage::disk('public')->url($fPath) }}" target="_blank" class="mt-1 text-[10px] font-extrabold text-blue-600 hover:underline flex items-center gap-1">
                                <i class="fas fa-external-link-alt"></i> Buka / Lihat
                            </a>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
            @endif

            @php
                $canSubmit = false;
                $canRevise = false;
                if ($isGroupWork) {
                    if ($myGroup) {
                        $canSubmit = !$sub || $sub->status === 'draft';
                        $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                    } else {
                        // Fallback jika belum dimasukkan ke kelompok: tetap buka form agar siswa tidak terhambat
                        $canSubmit = !$sub || $sub->status === 'draft';
                        $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                    }
                } else {
                    $canSubmit = !$sub || $sub->status === 'draft';
                    $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                }
            @endphp

            {{-- Group Member Notice (If group work) --}}
            @if($isGroupWork && $myGroup)
                @if($sub && $sub->status !== 'draft')
                <div class="p-4 rounded-2xl border-2 border-emerald-200 bg-emerald-50/70 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-200 text-emerald-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-check-circle text-sm"></i>
                    </div>
                    <div class="text-xs text-emerald-900">
                        <p class="font-extrabold">Tugas Kelompok Telah Terkumpul</p>
                        <p class="font-medium text-emerald-800 mt-0.5">
                            Tugas kelompok ini <strong class="text-emerald-700">sudah dikumpulkan</strong> oleh <strong class="text-gray-900">{{ $sub->student?->user?->name ?? $sub->student?->full_name ?? 'Anggota Kelompok' }}</strong>. Nilai dan feedback dari guru akan otomatis masuk ke seluruh anggota kelompok.
                        </p>
                    </div>
                </div>
                @else
                <div class="p-4 rounded-2xl border-2 border-purple-200 bg-purple-50/60 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-purple-200 text-purple-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-info text-xs"></i>
                    </div>
                    <div class="text-xs text-purple-900">
                        <p class="font-extrabold">Informasi Pengumpulkan Tugas Kelompok ({{ $myGroup->name }}{{ !empty($myGroup->theme) ? ' — ' . $myGroup->theme : '' }})</p>
                        <p class="font-medium text-purple-800 mt-0.5">
                            Pengumpulkan tugas dapat dilakukan oleh Ketua Kelompok (<strong class="text-gray-900">{{ $myGroup->leader?->user?->name ?? $myGroup->leader?->full_name ?? 'Ketua' }}</strong>) atau anggota kelompok manapun yang mewakili. Cukup 1 siswa yang mengunggah tugas untuk seluruh kelompok.
                        </p>
                    </div>
                </div>
                @endif
            @elseif($isGroupWork && !$myGroup)
                <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-amber-200 text-amber-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-users-slash text-xs"></i>
                    </div>
                    <div class="text-xs text-amber-900">
                        <p class="font-extrabold">Pemberitahuan Tugas Kelompok</p>
                        <p class="font-medium text-amber-800 mt-0.5">
                            Guru belum membagi Anda ke dalam kelompok tugas. Anda tetap dapat mengumpulkan berkas tugas secara mandiri melalui form di bawah ini.
                        </p>
                    </div>
                </div>
            @endif

            @if($canSubmit || $canRevise)
            <details class="group/submit" open>
                <summary class="cursor-pointer text-base font-extrabold flex items-center gap-2 transition-colors {{ $hasModule ? 'text-white hover:text-white/80' : 'text-blue-600 hover:text-blue-700' }}">
                    <i class="fas fa-upload text-sm"></i> {{ $canRevise ? 'Kirim Revisi Tugas' : ($isGroupWork ? ($myGroup ? 'Kumpulkan Tugas Kelompok (Mewakili ' . $myGroup->name . ')' : 'Kumpulkan Tugas Mandiri') : 'Kumpulkan Tugas Sekarang') }}
                    @if($canRevise && $assignment->max_resubmissions)
                    <span class="text-xs font-normal {{ $hasModule ? 'text-white/70' : 'text-gray-400' }}">(Percobaan {{ ($sub->attempt_number ?? 1) + 1 }} dari {{ $assignment->max_resubmissions + 1 }})</span>
                    @endif
                    <i class="fas fa-chevron-down text-xs ml-auto group-open/submit:rotate-180 transition-transform {{ $hasModule ? 'text-white/60' : 'text-gray-300' }}"></i>
                </summary>
                <form action="{{ route('siswa.lms.assignments.submit', $assignment->id) }}" method="POST" enctype="multipart/form-data" onsubmit="return handleLmsAssignmentSubmit(this)" class="mt-4 p-5 rounded-2xl space-y-4 border-2 shadow-sm {{ $hasModule ? 'bg-white/15 border-white/10 text-white' : 'bg-blue-50 border-blue-100 text-gray-800' }}">
                    @csrf
                    @if($isGroupWork && $myGroup)
                    <div class="p-3.5 rounded-xl text-xs font-bold bg-purple-100/80 border border-purple-300 text-purple-900 flex items-center gap-2">
                        <i class="fas fa-users text-purple-700 text-base flex-shrink-0"></i>
                        <span>Anda mengunggah tugas mewakili <strong>{{ $myGroup->name }}</strong>{{ !empty($myGroup->theme) ? ' (' . $myGroup->theme . ')' : '' }} ({{ $myGroup->members->count() }} Anggota). Berkas jawaban dan nilai akan otomatis terhubung ke seluruh anggota.</span>
                    </div>
                    @elseif($isGroupWork && !$myGroup)
                    <div class="p-3.5 rounded-xl text-xs font-bold bg-amber-100/80 border border-amber-300 text-amber-900 flex items-center gap-2">
                        <i class="fas fa-info-circle text-amber-700 text-base flex-shrink-0"></i>
                        <span>Mode Tugas Kelompok: Anda belum dimasukkan ke kelompok oleh Guru. Tugas ini akan dikumpulkan dan dinilai atas nama Anda.</span>
                    </div>
                    @endif
                    @php
                        $aType = $assignment->assignment_type ?? 'file_text';
                    @endphp
                    <div class="p-3.5 rounded-xl text-xs font-bold flex items-center gap-2 border shadow-sm {{ $hasModule ? 'bg-white/10 border-white/20 text-white' : 'bg-white border-blue-200 text-blue-900' }}">
                        <i class="fas fa-info-circle text-base text-amber-400"></i>
                        <span>Ketentuan Pengumpulan: 
                            @if($aType === 'file')
                                <strong class="underline decoration-indigo-400 font-black">Wajib Unggah PDF / Foto Lembar Jawaban</strong>
                            @elseif($aType === 'text')
                                <strong class="underline decoration-rose-400">Wajib Mengisi Teks Jawaban</strong>
                            @elseif($aType === 'link')
                                <strong class="underline decoration-rose-400">Wajib Memasukkan Link URL / Teks</strong>
                            @else
                                <strong class="underline decoration-indigo-400 font-black">Wajib Unggah PDF/Foto DAN Mengisi Teks Jawaban</strong>
                            @endif
                            <span class="block mt-1 font-bold opacity-90">Format berkas yang diterima: <strong>{{ $assignment->allowedFormatsLabel() }}</strong></span>
                        </span>
                    </div>

                    @if(in_array($aType, ['text', 'file_text']))
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            Teks Jawaban @if(in_array($aType, ['text', 'file_text'])) <span class="text-rose-500 font-extrabold">* (Wajib)</span> @endif
                        </label>
                        <textarea name="submission_text" rows="4" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-base focus:ring-4 focus:ring-blue-500/20 outline-none text-gray-800 math-support" placeholder="Ketik jawaban Anda di sini..." {{ in_array($aType, ['text', 'file_text']) ? 'required' : '' }}></textarea>
                    </div>
                    @endif

                    @if(isset($mySimProjects) && $mySimProjects->isNotEmpty())
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            🔬 Lampirkan Proyek Simulator Lab (Opsional)
                        </label>
                        <select name="simlab_project_id" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-800 bg-white outline-none">
                            <option value="">-- Tidak melampirkan proyek SimLab --</option>
                            @foreach($mySimProjects as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->title }} ({{ strtoupper($sp->board_type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @if(in_array($aType, ['file', 'file_text']))
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                                Berkas Tugas (PDF atau Foto) @if(in_array($aType, ['file', 'file_text']) && !($sub && count($sub->file_list))) <span class="text-rose-500 font-extrabold">* (Bisa lebih dari 1 file)</span> @endif
                            </label>
                            <span class="inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-lg bg-indigo-100 text-indigo-700 border border-indigo-200">
                                <i class="fas fa-camera"></i> PDF / Foto (JPG, PNG)
                            </span>
                        </div>

                        <div class="lms-file-wrapper bg-white border-2 border-dashed border-indigo-200 rounded-2xl p-4 space-y-3.5"
                             data-assignment-id="{{ $assignment->id }}"
                             data-file-required="{{ in_array($aType, ['file', 'file_text']) ? '1' : '0' }}"
                             data-has-existing="{{ ($sub && count($sub->file_list)) ? '1' : '0' }}">
                            
                            {{-- Hidden Main File Input for Form Submission --}}
                            <input type="file" name="files[]" class="lms-main-file-input hidden" multiple>

                            {{-- 3 Main Action Buttons --}}
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                {{-- Button 1: Dokumen PDF (Membuka File Manager / Berkas HP) --}}
                                <label class="w-full py-3 px-3 rounded-xl bg-rose-50 border-2 border-rose-200 text-rose-800 hover:bg-rose-100 hover:border-rose-300 font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 cursor-pointer text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-file-pdf text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-rose-900 leading-tight">Pilih Dokumen PDF</div>
                                        <div class="text-[10px] font-semibold text-rose-600 truncate">Buka File Manager / Berkas</div>
                                    </div>
                                    <input type="file" multiple accept="application/pdf,.pdf" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>

                                {{-- Button 2: Galeri Foto (Membuka Album / Galeri HP) --}}
                                <label class="w-full py-3 px-3 rounded-xl bg-indigo-50 border-2 border-indigo-200 text-indigo-800 hover:bg-indigo-100 hover:border-indigo-300 font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 cursor-pointer text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-images text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-indigo-900 leading-tight">Pilih Foto dari Galeri</div>
                                        <div class="text-[10px] font-semibold text-indigo-600 truncate">Buka Album / Galeri HP</div>
                                    </div>
                                    <input type="file" multiple accept="image/*" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>

                                {{-- Button 3: Live Camera Trigger --}}
                                <button type="button" onclick="openLmsCameraModal(this)" class="w-full py-3 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-camera text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-white leading-tight">Ambil Foto Kamera</div>
                                        <div class="text-[10px] font-semibold text-emerald-100 truncate">Kamera HP / Langsung</div>
                                    </div>
                                </button>
                            </div>

                            {{-- Info and Fallback for All File Manager --}}
                            <div class="flex flex-wrap items-center justify-between text-[11px] text-gray-500 pt-1 border-t border-gray-100 gap-2">
                                <span class="flex items-center gap-1.5 font-medium">
                                    <i class="fas fa-info-circle text-indigo-500"></i>
                                    <span>Bisa mengunggah dokumen <strong>PDF</strong> atau <strong>beberapa foto</strong> lembar jawaban sekaligus.</span>
                                </span>
                                <label class="text-indigo-600 hover:text-indigo-800 font-bold underline cursor-pointer inline-flex items-center gap-1 text-[11px]">
                                    <i class="fas fa-folder-open"></i> Buka Pengelola File Umum
                                    <input type="file" multiple accept="{{ '.' . implode(',.', $assignment->allowedExtensions()) }}" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>
                            </div>

                            {{-- Queue Container for selected files / camera snapshots --}}
                            <div class="lms-queue-container hidden space-y-2 pt-2 border-t border-gray-100">
                                <div class="flex items-center justify-between text-xs font-bold text-gray-700">
                                    <span>Daftar Berkas Terpilih (<span class="lms-queue-count font-black text-indigo-600">0</span>):</span>
                                    <button type="button" onclick="clearAllLmsFiles(this)" class="text-[11px] text-rose-600 hover:underline font-bold">Hapus Semua</button>
                                </div>
                                <div class="lms-queue-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5"></div>
                            </div>
                            <div class="lms-camera-hidden"></div>
                        </div>
                    </div>
                    @endif

                    @if($aType === 'link')
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            Link URL Jawaban <span class="text-rose-500 font-extrabold">* (Wajib)</span>
                        </label>
                        <input type="url" name="submission_text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-base focus:ring-4 focus:ring-blue-500/20 outline-none text-gray-800" placeholder="https://..." required>
                    </div>
                    @endif

                    <button type="submit" class="w-full py-3.5 rounded-xl text-base font-extrabold uppercase tracking-widest transition-all shadow-md {{ $hasModule ? 'bg-white text-' . $qModColor . '-700 hover:bg-gray-50' : 'bg-blue-600 text-white hover:bg-blue-700 hover:shadow-lg' }}">
                        <i class="fas fa-paper-plane mr-2 text-lg"></i> Kirim Jawaban
                    </button>
                </form>
            </details>
            @endif
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-tasks text-3xl text-emerald-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Tugas</h3>
            <p class="text-gray-400 text-sm">Belum ada tugas dari guru untuk course ini.</p>
        </div>
        @endforelse
    </div>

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

// ══════════════════════════════════════════════════
// PEMBDA AI STUDIO — INLINE 3 AKSI (show.blade.php)
// ══════════════════════════════════════════════════
(function() {
    // Load marked.js for markdown rendering
    if (typeof marked === 'undefined') {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/marked@12.0.1/marked.min.js';
        document.head.appendChild(s);
    }

    const ACTION_LABELS = {
        summarize: '📋 Ringkasan Materi',
        explain:   '💡 Penjelasan Ulang',
        practice:  '📝 Soal Latihan Mandiri',
    };
    const ACTION_LOADING = {
        summarize: 'Meringkas konten materi...',
        explain:   'Menyusun penjelasan mudah...',
        practice:  'Membuat soal latihan...',
    };

    window._aiResultStore = {};

    window.triggerAiAssist = async function(materialId, action, btnEl) {
        const prefix = (sel) => document.querySelector(`.${sel}-${materialId}`);
        const resultArea  = prefix('ai-result-area');
        const loadingEl   = prefix('ai-loading');
        const loadingText = prefix('ai-loading-text');
        const contentEl   = prefix('ai-result-content');
        const bodyEl      = prefix('ai-result-body');
        const labelEl     = prefix('ai-result-label');
        const errorEl     = prefix('ai-error-msg');
        const cachedBadge = prefix('ai-cached-badge');
        const quotaBadge  = prefix('ai-quota-badge');

        // Disable buttons in this panel
        const panel = btnEl.closest('.ai-panel-inline');
        panel.querySelectorAll('.ai-action-btn').forEach(b => { b.disabled = true; b.style.opacity = '0.5'; });

        resultArea.classList.remove('hidden');
        loadingEl.classList.remove('hidden');
        contentEl.classList.add('hidden');
        errorEl.classList.add('hidden');
        loadingText.textContent = ACTION_LOADING[action] || 'Memproses...';

        try {
            const url = `/siswa/lms/materials/${materialId}/ai-assist`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ action }),
            });

            const data = await res.json();
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');

            if (!data.success) {
                errorEl.textContent = data.message || 'Terjadi kesalahan.';
                errorEl.classList.remove('hidden');
                bodyEl.innerHTML = '';
                return;
            }

            window._aiResultStore[materialId] = data.result || '';
            const markedOpts = { breaks: true, gfm: true };
            bodyEl.innerHTML = typeof marked !== 'undefined'
                ? marked.parse(window._aiResultStore[materialId], markedOpts)
                : window._aiResultStore[materialId].replace(/\n/g, '<br>');

            labelEl.textContent = ACTION_LABELS[action] || '';
            cachedBadge.classList.toggle('hidden', !data.from_cache);

            if (typeof data.remaining_quota !== 'undefined') {
                const qLimit = data.quota_limit || {{ $aiQuotaInfo['limit'] ?? 30 }};
                document.querySelectorAll('.ai-quota-badge').forEach(badge => {
                    badge.innerHTML = `<i class="fas fa-bolt mr-1 ${data.remaining_quota > 0 ? 'text-amber-300' : 'text-red-300'}"></i>Stok Kuota: ${data.remaining_quota}/${qLimit}`;
                    badge.classList.remove('hidden', 'bg-emerald-500/20', 'border-emerald-400/40', 'text-emerald-200', 'bg-red-500/20', 'border-red-400/40', 'text-red-200');
                    if (data.remaining_quota > 0) {
                        badge.classList.add('bg-emerald-500/20', 'border-emerald-400/40', 'text-emerald-200');
                    } else {
                        badge.classList.add('bg-red-500/20', 'border-red-400/40', 'text-red-200');
                    }
                });
            }

            errorEl.classList.add('hidden');
        } catch (err) {
            loadingEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
            errorEl.textContent = 'Gagal menghubungi server AI. Periksa koneksi internet.';
            errorEl.classList.remove('hidden');
            bodyEl.innerHTML = '';
            console.error('[AI Assist]', err);
        } finally {
            panel.querySelectorAll('.ai-action-btn').forEach(b => { b.disabled = false; b.style.opacity = '1'; });
        }
    };

    window.copyAiResultInline = function(materialId) {
        const text = window._aiResultStore[materialId] || '';
        navigator.clipboard.writeText(text).then(() => alert('Hasil AI berhasil disalin!')).catch(() => {});
    };

    window.closeAiResultInline = function(materialId) {
        const resultArea = document.querySelector(`.ai-result-area-${materialId}`);
        if (resultArea) resultArea.classList.add('hidden');
    };
})();
</script>
@endpush
