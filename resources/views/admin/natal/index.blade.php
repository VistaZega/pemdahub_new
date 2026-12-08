@extends(auth()->user() && !\App\Models\NatalCheckin::isCoreAdmin(auth()->user()) && in_array(auth()->user()->role, ['guru', 'pegawai'], true) ? 'layouts.guru' : 'layouts.admin')
@section('title', 'Kurasi Doorprize & Absensi Natal ' . $eventYear)

@section('content')
<style>
    .natal-admin-wrap {
        --natal-crimson: #991b1b;
        --natal-crimson-dark: #7f1d1d;
        --natal-pine: #14532d;
        --natal-pine-mid: #166534;
        --natal-gold: #f59e0b;
        --natal-gold-light: #fef08a;
        --natal-ivory: #fffdf8;
    }
    .natal-hero-banner {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        padding: 1.5rem 1.75rem;
        background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 48%, #14532d 100%);
        border: 2px solid #f59e0b;
        color: #ffffff;
        box-shadow: 0 12px 28px rgba(127, 29, 29, 0.25);
    }
    .natal-hero-banner::before {
        content: '❄  ✦  ❄  ✦  ❄';
        position: absolute;
        top: 0.65rem;
        right: 1.5rem;
        font-size: 0.9rem;
        letter-spacing: 0.9rem;
        color: rgba(254, 240, 138, 0.28);
        pointer-events: none;
    }
    .natal-hero-title {
        color: #ffffff !important;
        font-weight: 900;
        text-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    }
    .natal-hero-sub {
        color: #fef3c7 !important;
    }
    .natal-btn-gold {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #1c1917 !important;
        border: 1px solid #fde68a;
        font-weight: 800;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
        transition: transform 0.15s ease, filter 0.15s ease;
    }
    .natal-btn-gold:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
    }
    .natal-btn-pine {
        background: rgba(20, 83, 45, 0.92);
        color: #ffffff !important;
        border: 1.5px solid #fde047;
        font-weight: 800;
        transition: background 0.15s ease;
    }
    .natal-btn-pine:hover {
        background: #166534;
    }
    .natal-btn-crimson {
        background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
        color: #ffffff !important;
        border: 1px solid #991b1b;
        font-weight: 800;
        box-shadow: 0 4px 10px rgba(153, 27, 27, 0.25);
        transition: filter 0.15s ease;
    }
    .natal-btn-crimson:hover {
        filter: brightness(1.08);
    }
    .natal-kpi-card {
        background: #ffffff;
        border-radius: 1rem;
        padding: 1.1rem 1.2rem;
        border: 1px solid #e2e8f0;
        border-top-width: 4px;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    }
    .natal-settings-card {
        background: #fffdf8;
        border-radius: 1.15rem;
        padding: 1.25rem;
        border: 1.5px solid #fcd34d;
        box-shadow: 0 4px 14px rgba(180, 83, 9, 0.08);
    }
    .natal-unit-pill {
        background: #f0fdf4;
        border: 1px solid #86efac;
        color: #14532d;
        border-radius: 0.75rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
    }
    .natal-filter-bar {
        background: #ffffff;
        border-radius: 1rem;
        padding: 1rem;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #991b1b;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .natal-kpi-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.875rem;
    }
    @media (min-width: 1024px) {
        .natal-kpi-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    /* FESTIVE DOORPRIZE PANITIA STAGE */
    .natal-doorprize-stage {
        position: relative;
        overflow: hidden;
        border-radius: 1.5rem;
        padding: 1.5rem;
        background:
            radial-gradient(circle at 18% 12%, rgba(251, 191, 36, 0.2) 0%, transparent 40%),
            radial-gradient(circle at 85% 88%, rgba(34, 197, 94, 0.25) 0%, transparent 45%),
            linear-gradient(155deg, #450a0a 0%, #881317 44%, #0f3f24 100%);
        border: 2.5px solid #fbbf24;
        box-shadow: 0 18px 38px rgba(69, 10, 10, 0.35), inset 0 0 0 1px rgba(254, 240, 138, 0.25);
        color: #ffffff;
    }
    .natal-doorprize-cols {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.15rem;
        position: relative;
        z-index: 5;
    }
    @media (min-width: 1024px) {
        .natal-doorprize-cols {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .natal-cat-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.7rem;
    }
    @media (min-width: 640px) {
        .natal-cat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .natal-award-card {
        background: linear-gradient(180deg, #ffffff 0%, #fffdf7 100%);
        border-radius: 1rem;
        padding: 0.75rem;
        border: 1.5px solid rgba(251, 191, 36, 0.75);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18);
        color: #0f172a;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .natal-award-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.26);
    }
    .natal-award-card.is-locked {
        border: 2px solid #f59e0b;
        background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%);
        box-shadow: 0 0 0 2px rgba(251, 191, 36, 0.35), 0 10px 22px rgba(0, 0, 0, 0.25);
    }
    @keyframes twinkleNatal {
        0%, 100% { opacity: 0.35; transform: scale(0.92); }
        50% { opacity: 1; transform: scale(1.1); }
    }
    .natal-twinkle { animation: twinkleNatal 2.4s ease-in-out infinite; }
</style>

<div class="natal-admin-wrap space-y-6">
    {{-- HERO HEADER NUANSA NATAL KONTRAS TINGGI --}}
    <div class="natal-hero-banner flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-4 relative z-10">
            <div style="width: 3.5rem; height: 3.5rem; border-radius: 1rem; background: rgba(255,255,255,0.16); border: 1.5px solid rgba(254, 240, 138, 0.55); display: flex; align-items: center; justify-content: center; font-size: 1.85rem; flex-shrink: 0;">
                🎄
            </div>
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.15rem 0.65rem; border-radius: 9999px; background: rgba(254, 240, 138, 0.2); border: 1px solid rgba(254, 240, 138, 0.5); color: #fef08a; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.3rem;">
                    <span>✦</span> Edisi Spesial Natal PembdaHUB {{ $eventYear }}
                </div>
                <h1 class="natal-hero-title text-xl sm:text-2xl leading-tight">
                    Absensi &amp; Kurasi Doorprize Natal {{ $eventYear }}
                </h1>
                <p class="natal-hero-sub text-xs sm:text-sm mt-1">
                    Perayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias &bull; Tanggal Acara:
                    <strong style="color: #fde047;">{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 relative z-10">
            <a href="{{ route('admin.natal.accessibility.page') }}"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-user-shield" style="color: #fde047;"></i>
                <span>Aksesibilitas &amp; Panitia ({{ $committeeCount }})</span>
            </a>
            <a href="{{ route('natal.panduan') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-book-open" style="color: #fde047;"></i>
                <span>Manual Book Absensi</span>
            </a>
            <a href="{{ route('admin.natal.poster-qr') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-qrcode" style="color: #fde047;"></i>
                <span>Cetak Poster QR Absensi</span>
            </a>
            <a href="{{ route('natal.index') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-camera-retro" style="color: #fde047;"></i>
                <span>Buka Halaman /natal</span>
            </a>
            <a href="{{ route('natal.panggung') }}" target="_blank"
               class="natal-btn-gold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-tv"></i>
                <span>Buka Layar Proyektor Panggung</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="padding: 0.9rem 1.15rem; border-radius: 0.85rem; background: #ecfdf5; border: 1.5px solid #34d399; color: #065f46; font-size: 0.875rem; font-weight: 700;">
            <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    {{-- STATS ROW (FULL WIDTH & RINGKAS) --}}
    <div class="space-y-3.5">
        <div class="natal-kpi-grid">
            <div class="natal-kpi-card" style="border-top-color: #15803d;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Siswa Hadir</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #15803d; margin-top: 0.2rem;">{{ $stats['total_students'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Tersinkron ke Absensi</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #1d4ed8;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Guru &amp; Staf Hadir</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #1d4ed8; margin-top: 0.2rem;">{{ $stats['total_employees'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Tersinkron ke Kepegawaian</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #991b1b;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Total Foto Masuk</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #991b1b; margin-top: 0.2rem;">{{ $stats['total_photos'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Mandiri &amp; Grup</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #d97706;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Nominasi / Pemenang</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #b45309; margin-top: 0.2rem;">{{ $stats['total_nominated'] }} / {{ $stats['total_winners'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Kurasi Doorprize</div>
            </div>
        </div>

        {{-- Per-School Breakdown + Compact Status Bar menuju Halaman Khusus Pengaturan --}}
        @php
            $modeShort = match($accessMode) {
                'committee_only' => '🔒 Khusus Panitia',
                'public_now' => '🌐 Terbuka Penuh',
                default => '🔄 Otomatis',
            };
        @endphp
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span style="font-size: 0.75rem; font-weight: 800; color: #7f1d1d; text-transform: uppercase; letter-spacing: 0.04em;">
                    <i class="fas fa-school mr-1" style="color: #d97706;"></i>Rekap Siswa Per Unit:
                </span>
                @foreach($schoolBreakdown as $sb)
                    <span class="natal-unit-pill">
                        {{ $sb['name'] }}: <strong style="color: #15803d;">{{ $sb['students'] }}</strong>
                    </span>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $isEnabled ? '✅ Fitur Aktif' : '⛔ Nonaktif' }} &bull; {{ $modeShort }} {{ $isTestMode ? '• TEST' : '' }}
                </span>
                <a href="{{ route('admin.natal.accessibility.page') }}"
                   class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-extrabold inline-flex items-center gap-1.5">
                    <i class="fas fa-sliders"></i>
                    <span>Pengaturan &amp; Panitia ({{ $committeeCount }}) &rarr;</span>
                </a>
            </div>
        </div>
    </div>

    {{-- DASHBOARD DOORPRIZE PANITIA BERNUANSA NATAL MERIAH --}}
    <div class="natal-doorprize-stage space-y-5">
        {{-- Dekorasi Garland Cemara, Lampu Natal & Bola Emas/Merah --}}
        <svg viewBox="0 0 1200 68" class="w-full pointer-events-none" style="position: absolute; top: 0; left: 0; z-index: 2; opacity: 0.92;" aria-hidden="true">
            <path d="M-10,4 Q150,48 300,8 Q450,48 600,8 Q750,48 900,8 Q1050,48 1210,4 L1210,-10 L-10,-10 Z" fill="#052e16"/>
            <path d="M0,10 Q150,52 300,12 Q450,52 600,12 Q750,52 900,12 Q1050,52 1200,10" fill="none" stroke="#fde047" stroke-width="1.6" stroke-dasharray="4 4"/>
            <circle cx="80" cy="28" r="5" fill="#fef08a" class="natal-twinkle"/>
            <circle cx="150" cy="36" r="6" fill="#f87171"/>
            <circle cx="220" cy="27" r="5" fill="#86efac" class="natal-twinkle"/>
            <circle cx="380" cy="29" r="5" fill="#fef08a"/>
            <circle cx="450" cy="36" r="6" fill="#fbbf24" class="natal-twinkle"/>
            <circle cx="520" cy="28" r="5" fill="#f87171"/>
            <circle cx="680" cy="28" r="5" fill="#86efac" class="natal-twinkle"/>
            <circle cx="750" cy="36" r="6" fill="#f87171"/>
            <circle cx="820" cy="28" r="5" fill="#fef08a"/>
            <circle cx="980" cy="28" r="5" fill="#fbbf24" class="natal-twinkle"/>
            <circle cx="1050" cy="36" r="6" fill="#86efac"/>
            <circle cx="1120" cy="28" r="5" fill="#f87171" class="natal-twinkle"/>
        </svg>

        {{-- Header Panggung Doorprize --}}
        <div class="relative z-10 pt-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5">
                <div style="width: 3.4rem; height: 3.4rem; border-radius: 1rem; background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%); color: #450a0a; display: flex; align-items: center; justify-content: center; font-size: 1.7rem; box-shadow: 0 6px 18px rgba(251, 191, 36, 0.45); flex-shrink: 0;">
                    🏆
                </div>
                <div>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; margin-bottom: 0.2rem;">
                        <span style="padding: 0.15rem 0.6rem; border-radius: 9999px; background: rgba(254, 240, 138, 0.22); border: 1px solid rgba(253, 224, 71, 0.65); color: #fef08a; font-size: 10px; font-weight: 900; letter-spacing: 0.06em; text-transform: uppercase;">
                            🎄 Panggung Doorprize Natal {{ $eventYear }}
                        </span>
                        <span style="padding: 0.15rem 0.6rem; border-radius: 9999px; background: {{ $stats['total_winners'] > 0 ? 'rgba(16, 185, 129, 0.28)' : 'rgba(245, 158, 11, 0.25)' }}; border: 1px solid {{ $stats['total_winners'] > 0 ? '#34d399' : '#fbbf24' }}; color: #ffffff; font-size: 10px; font-weight: 800;">
                            {{ $stats['total_winners'] > 0 ? '🔒 ' . $stats['total_winners'] . ' Pemenang Terkunci' : '⏳ Live Klasemen Sementara' }}
                        </span>
                    </div>
                    <h2 style="font-size: 1.2rem; font-weight: 900; color: #ffffff; text-shadow: 0 2px 6px rgba(0,0,0,0.35);">
                        Dashboard Pemenang Otomatis — 12 Kategori Natal
                    </h2>
                    <p style="font-size: 0.78rem; color: #fef3c7; margin-top: 0.15rem;">
                        Memisahkan <strong>❤️ Vote Pengunjung (Like Foto vs Like Ucapan &gt; 0)</strong> dan <strong>🤖 Juri Sistem (Kualitas Karya &amp; Orisinalitas)</strong> secara adil tanpa memeriksa foto satu per satu.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('natal.panggung') }}" target="_blank"
                   class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                    <i class="fas fa-tv" style="color: #fde047;"></i>
                    <span>Proyektor Panggung</span>
                </a>
                <form action="{{ route('admin.natal.auto-winners') }}" method="POST"
                      onsubmit="return confirm('Hitung ulang dan kunci pemenang otomatis untuk semua kategori (Like Terbanyak > 0 & Analisa Sistem) sekarang?')">
                    @csrf
                    <button type="submit" class="natal-btn-gold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                        <i class="fas fa-wand-magic-sparkles"></i>
                        <span>{{ $stats['total_winners'] > 0 ? 'Hitung Ulang & Kunci Pemenang' : 'Hitung & Kunci Pemenang Otomatis' }}</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- 2 PANEL METODE BERDAMPINGAN --}}
        <div class="natal-doorprize-cols">
            {{-- KOLOM 1: METODE 1 — LIKE TERBANYAK --}}
            <div style="background: rgba(127, 29, 29, 0.58); backdrop-filter: blur(8px); border: 1.5px solid rgba(254, 205, 211, 0.45); border-radius: 1.2rem; padding: 1rem;" class="space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2" style="border-bottom: 1px solid rgba(254, 240, 138, 0.25);">
                    <div>
                        <div style="font-size: 0.92rem; font-weight: 900; color: #fef08a;">❤️ Metode 1: Juara Favorit (Like Terbanyak)</div>
                        <div style="font-size: 11px; color: #fecdd3;">Hanya peserta dengan minimal <strong>1 Like (&gt; 0)</strong> yang masuk klasemen juara like</div>
                    </div>
                    <span style="padding: 0.2rem 0.6rem; border-radius: 9999px; background: #be123c; color: #ffffff; font-size: 10px; font-weight: 900; border: 1px solid #fda4af;">
                        6 Kategori
                    </span>
                </div>

                <div class="natal-cat-grid">
                    @foreach($leaderboards['like'] ?? [] as $slot)
                        @php
                            $locked = $slot['locked_winner'] ?? null;
                            $top = $locked ?: $slot['items']->first();
                            $col = $slot['metric_col'];
                            $isGreetingCat = ($slot['target'] ?? 'photo') === 'greeting';
                            $runners = $slot['items']->filter(fn($r) => !$top || $r->id !== $top->id)->take(2);
                        @endphp
                        <div class="natal-award-card {{ $locked ? 'is-locked' : '' }}">
                            <div class="flex items-center justify-between gap-1.5 pb-1.5" style="border-bottom: 1px dashed #fed7aa;">
                                <span style="font-size: 11px; font-weight: 900; color: #9f1239;">
                                    {{ $slot['icon'] ?? '🎁' }} {{ $slot['short_tag'] ?? $slot['title'] }}
                                </span>
                                <span style="font-size: 9.5px; font-weight: 800; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;">
                                    {{ $slot['total_count'] ?? 0 }} Peserta
                                </span>
                            </div>

                            @if($top)
                                <div class="flex items-start gap-2.5">
                                    <button type="button"
                                            onclick="openAdminPhotoPreview(@js($top->rendered_photo_url), @js($top->display_names), @js($slot['title']), @js($top->greeting_message))"
                                            class="shrink-0 group relative" title="Klik perbesar foto">
                                        <img src="{{ $top->rendered_photo_url }}" alt="Foto"
                                             style="width: 58px; height: 58px; border-radius: 0.75rem; object-fit: cover; border: 2px solid {{ $locked ? '#f59e0b' : '#fda4af' }}; background: #0f172a;">
                                    </button>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div>
                                            @if($locked)
                                                <span style="display: inline-block; font-size: 9px; font-weight: 900; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #fef3c7; color: #92400e; border: 1px solid #f59e0b;">
                                                    🏆 PEMENANG TERKUNCI
                                                </span>
                                            @else
                                                <span style="display: inline-block; font-size: 9px; font-weight: 900; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #ffe4e6; color: #be123c;">
                                                    🔥 KANDIDAT #1 LIVE
                                                </span>
                                            @endif
                                        </div>
                                        <div style="font-size: 11.5px; font-weight: 900; color: #0f172a;" class="truncate" title="{{ $top->display_names }}">
                                            {{ $top->display_names }}
                                        </div>
                                        <div style="font-size: 10px; font-weight: 700; color: #64748b;" class="truncate">
                                            {{ $top->school?->name ?? 'Yayasan Pembda' }}
                                        </div>
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            <span style="font-size: 10.5px; font-weight: 900; padding: 0.15rem 0.5rem; border-radius: 0.45rem; background: {{ $isGreetingCat ? '#fef3c7' : '#ffe4e6' }}; color: {{ $isGreetingCat ? '#b45309' : '#be123c' }};">
                                                {{ $isGreetingCat ? '💌' : '❤️' }} {{ $top->$col ?? 0 }} {{ $slot['metric_label'] }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                @if($isGreetingCat && $top->greeting_message)
                                    <div style="font-size: 10px; color: #475569; background: #fffbeb; border: 1px solid #fde68a; border-radius: 0.5rem; padding: 0.3rem 0.45rem;" class="italic line-clamp-2">
                                        "{{ \Illuminate\Support\Str::limit($top->greeting_message, 85) }}"
                                    </div>
                                @endif
                                @if($runners->isNotEmpty())
                                    <div style="font-size: 9.5px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 0.3rem;" class="truncate">
                                        @foreach($runners as $idx => $rn)
                                            <span class="mr-1.5"><strong>#{{ $loop->iteration + 1 }}</strong> {{ explode(' ', trim($rn->display_names))[0] }} ({{ $isGreetingCat ? '💌' : '❤️' }}{{ $rn->$col ?? 0 }})</span>
                                        @endforeach
                                    </div>
                                @endif
                            @elseif(($slot['total_count'] ?? 0) > 0)
                                <div class="py-3 text-center space-y-1">
                                    <div style="font-size: 18px;">🗳️</div>
                                    <div style="font-size: 10.5px; font-weight: 800; color: #9f1239;">Menunggu Voting Like</div>
                                    <div style="font-size: 9.5px; color: #64748b;">Sudah ada {{ $slot['total_count'] }} peserta, namun belum ada yang memberi like (&gt; 0).</div>
                                </div>
                            @else
                                <div class="py-3 text-center space-y-1">
                                    <div style="font-size: 18px;">🎄</div>
                                    <div style="font-size: 10.5px; font-weight: 800; color: #94a3b8;">Belum Ada Peserta</div>
                                    <div style="font-size: 9.5px; color: #94a3b8;">Menunggu peserta kategori ini mengunggah foto.</div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- KOLOM 2: METODE 2 — ANALISA SISTEM --}}
            <div style="background: rgba(20, 83, 45, 0.6); backdrop-filter: blur(8px); border: 1.5px solid rgba(134, 239, 172, 0.45); border-radius: 1.2rem; padding: 1rem;" class="space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2" style="border-bottom: 1px solid rgba(254, 240, 138, 0.25);">
                    <div>
                        <div style="font-size: 0.92rem; font-weight: 900; color: #fef08a;">🤖 Metode 2: Pilihan Juri Sistem (Analisa AI)</div>
                        <div style="font-size: 11px; color: #bbf7d0;">Menilai frame, filter, pose, kekompakan &amp; orisinalitas pesan (Skor 0–100)</div>
                    </div>
                    <span style="padding: 0.2rem 0.6rem; border-radius: 9999px; background: #15803d; color: #ffffff; font-size: 10px; font-weight: 900; border: 1px solid #86efac;">
                        6 Kategori
                    </span>
                </div>

                <div class="natal-cat-grid">
                    @foreach($leaderboards['system'] ?? [] as $slot)
                        @php
                            $locked = $slot['locked_winner'] ?? null;
                            $top = $locked ?: $slot['items']->first();
                            $col = $slot['metric_col'];
                            $scoreVal = $top ? (int) ($top->$col ?? 0) : 0;
                            $isGreetingCat = ($slot['target'] ?? 'photo') === 'greeting';
                            $runners = $slot['items']->filter(fn($r) => !$top || $r->id !== $top->id)->take(2);
                        @endphp
                        <div class="natal-award-card {{ $locked ? 'is-locked' : '' }}">
                            <div class="flex items-center justify-between gap-1.5 pb-1.5" style="border-bottom: 1px dashed #bbf7d0;">
                                <span style="font-size: 11px; font-weight: 900; color: #14532d;">
                                    {{ $slot['icon'] ?? '🤖' }} {{ $slot['short_tag'] ?? $slot['title'] }}
                                </span>
                                <span style="font-size: 9.5px; font-weight: 800; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                    {{ $slot['total_count'] ?? 0 }} Peserta
                                </span>
                            </div>

                            @if($top)
                                <div class="flex items-start gap-2.5">
                                    <button type="button"
                                            onclick="openAdminPhotoPreview(@js($top->rendered_photo_url), @js($top->display_names), @js($slot['title']), @js($top->greeting_message))"
                                            class="shrink-0 relative" title="Klik perbesar foto">
                                        <img src="{{ $top->rendered_photo_url }}" alt="Foto"
                                             style="width: 58px; height: 58px; border-radius: 0.75rem; object-fit: cover; border: 2px solid {{ $locked ? '#f59e0b' : '#4ade80' }}; background: #0f172a;">
                                    </button>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div>
                                            @if($locked)
                                                <span style="display: inline-block; font-size: 9px; font-weight: 900; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #fef3c7; color: #92400e; border: 1px solid #f59e0b;">
                                                    🏆 PEMENANG TERKUNCI
                                                </span>
                                            @else
                                                <span style="display: inline-block; font-size: 9px; font-weight: 900; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #dcfce7; color: #166534;">
                                                    ⭐ SKOR TERTINGGI
                                                </span>
                                            @endif
                                        </div>
                                        <div style="font-size: 11.5px; font-weight: 900; color: #0f172a;" class="truncate" title="{{ $top->display_names }}">
                                            {{ $top->display_names }}
                                        </div>
                                        <div style="font-size: 10px; font-weight: 700; color: #64748b;" class="truncate">
                                            {{ $top->school?->name ?? 'Yayasan Pembda' }}
                                        </div>
                                        <div class="pt-0.5 space-y-1">
                                            <div class="flex items-center justify-between text-[10px] font-black" style="color: #15803d;">
                                                <span>{{ $slot['metric_label'] }}</span>
                                                <span>{{ $scoreVal }}/100</span>
                                            </div>
                                            <div style="width: 100%; height: 6px; border-radius: 9999px; background: #dcfce7; overflow: hidden;">
                                                <div style="width: {{ max(5, min(100, $scoreVal)) }}%; height: 100%; background: linear-gradient(90deg, #16a34a, #f59e0b);"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @if($top->system_analysis_note)
                                    <div style="font-size: 9.5px; color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; padding: 0.25rem 0.45rem;" class="truncate" title="{{ $top->system_analysis_note }}">
                                        ✨ {{ $top->system_analysis_note }}
                                    </div>
                                @endif
                                @if($runners->isNotEmpty())
                                    <div style="font-size: 9.5px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 0.3rem;" class="truncate">
                                        @foreach($runners as $rn)
                                            <span class="mr-1.5"><strong>#{{ $loop->iteration + 1 }}</strong> {{ explode(' ', trim($rn->display_names))[0] }} ({{ $rn->$col ?? 0 }})</span>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <div class="py-3 text-center space-y-1">
                                    <div style="font-size: 18px;">🎄</div>
                                    <div style="font-size: 10.5px; font-weight: 800; color: #94a3b8;">Belum Ada Peserta</div>
                                    <div style="font-size: 9.5px; color: #94a3b8;">Menunggu peserta kategori ini mengunggah foto.</div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- QUICK MODAL PREVIEW FOTO PEMENANG DI ADMIN --}}
    <div id="adminPreviewModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeAdminPhotoPreview()">
        <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border-2 border-amber-400">
            <div class="px-4 py-3 flex items-center justify-between text-white" style="background: linear-gradient(135deg, #7f1d1d 0%, #14532d 100%);">
                <div class="min-w-0">
                    <div id="apCategory" class="text-[10px] font-black text-amber-300 uppercase"></div>
                    <div id="apName" class="text-sm font-black truncate"></div>
                </div>
                <button type="button" onclick="closeAdminPhotoPreview()" class="w-8 h-8 rounded-full bg-white/15 text-white font-bold">&times;</button>
            </div>
            <div class="p-4 space-y-3 bg-slate-950 text-center">
                <img id="apImage" src="" alt="Preview Foto" class="max-h-[56vh] mx-auto rounded-xl object-contain">
            </div>
            <div class="p-4 bg-amber-50 border-t border-amber-200">
                <p id="apGreeting" class="text-xs italic text-slate-800 leading-relaxed"></p>
            </div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <form method="GET" class="natal-filter-bar flex flex-wrap items-center gap-2.5">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa/guru atau kata ucapan..."
               style="flex: 1; min-width: 180px; padding: 0.55rem 0.85rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; color: #0f172a; background: #ffffff;">
        <select name="school_id" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Semua Unit</option>
            @foreach($schools as $sch)
                <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
            @endforeach
        </select>
        <select name="checkin_type" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Pribadi &amp; Grup</option>
            <option value="mandiri" {{ request('checkin_type') === 'mandiri' ? 'selected' : '' }}>Foto Pribadi</option>
            <option value="grup" {{ request('checkin_type') === 'grup' ? 'selected' : '' }}>Foto Grup</option>
        </select>
        <select name="participant_type" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Siswa &amp; Guru</option>
            <option value="siswa" {{ request('participant_type') === 'siswa' ? 'selected' : '' }}>Siswa</option>
            <option value="guru" {{ request('participant_type') === 'guru' ? 'selected' : '' }}>Guru / Staf</option>
        </select>
        <select name="gender" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Pria &amp; Wanita</option>
            <option value="L" {{ request('gender') === 'L' ? 'selected' : '' }}>Pria / Putra</option>
            <option value="P" {{ request('gender') === 'P' ? 'selected' : '' }}>Wanita / Putri</option>
        </select>
        <select name="filter" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Semua Karya</option>
            <option value="nominated" {{ request('filter') === 'nominated' ? 'selected' : '' }}>⭐ Nominasi Saja</option>
            <option value="winners" {{ request('filter') === 'winners' ? 'selected' : '' }}>🏆 Pemenang Saja</option>
        </select>
        <select name="sort" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>❤️ Top Like Foto</option>
            <option value="popular_greeting" {{ request('sort') === 'popular_greeting' ? 'selected' : '' }}>💌 Top Like Ucapan</option>
            <option value="system_score" {{ request('sort') === 'system_score' ? 'selected' : '' }}>🤖 Top Skor Sistem</option>
        </select>
        <button type="submit" class="natal-btn-crimson px-5 py-2 rounded-xl text-xs inline-flex items-center gap-1.5">
            <i class="fas fa-filter"></i><span>Filter</span>
        </button>
    </form>

    {{-- CURATION GRID --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($checkins as $item)
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col"
                 style="border: {{ $item->winner_category ? '2px solid #f59e0b' : '1px solid #cbd5e1' }};">
                <div class="relative" style="background: #0f172a;">
                    <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" class="w-full h-72 object-contain">
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold"
                          style="background: rgba(15, 23, 42, 0.85); color: #fef08a; border: 1px solid rgba(251, 191, 36, 0.5);">
                        {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ' orang)' : '🎄 Pribadi (' . ($item->participant_type === 'guru' ? 'Guru' : 'Siswa') . ($item->participant_gender === 'P' ? ' • Putri/Wanita' : ($item->participant_gender === 'L' ? ' • Putra/Pria' : '')) . ')' }}
                    </span>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold"
                          style="background: #be123c; color: #ffffff;">
                        ❤️ {{ $item->likes_count }} &bull; 💌 {{ $item->greeting_likes_count ?? 0 }}
                    </span>
                </div>

                <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                    <div class="space-y-1.5">
                        <div class="text-sm font-extrabold" style="color: #0f172a;">{{ $item->display_names }}</div>
                        <div class="text-[11px] font-bold" style="color: #475569;">
                            {{ $item->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB
                            @if($item->pose_tag) &bull; <span style="color: #991b1b;">{{ $item->pose_tag }}</span> @endif
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-[10px] font-extrabold">
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">🤖 Foto: {{ $item->system_photo_score ?? 0 }}/100</span>
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">🤖 Pesan: {{ $item->system_greeting_score ?? 0 }}/100</span>
                        </div>
                        @if($item->system_analysis_note)
                            <div style="font-size: 10px; color: #475569;">{{ $item->system_analysis_note }}</div>
                        @endif
                        <p class="text-xs p-2.5 rounded-xl italic" style="color: #1e293b; background: #fffdf8; border: 1px solid #fde68a;">
                            "{{ $item->greeting_message }}"
                        </p>
                        @if($item->members->count() > 1)
                            <div class="flex flex-wrap gap-1 pt-1">
                                @foreach($item->members as $m)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold" style="background: #f1f5f9; color: #334155;">{{ $m->member_name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- JURY / DOORPRIZE CONTROLS --}}
                    <div class="space-y-2 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="toggleNomination({{ $item->id }}, this)"
                                    class="flex-1 py-2 px-3 rounded-xl text-xs font-extrabold transition"
                                    style="{{ $item->is_nominated ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;' : 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;' }}">
                                {{ $item->is_nominated ? '⭐ Masuk Nominasi' : '☆ Tandai Nominasi' }}
                            </button>
                            <form action="{{ route('admin.natal.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="py-2 px-3 rounded-xl text-xs font-bold"
                                        style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>

                        <select onchange="setWinner({{ $item->id }}, this.value, this)"
                                class="w-full px-3 py-2 rounded-xl text-xs font-extrabold"
                                style="{{ $item->winner_category ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;' : 'background: #ffffff; border: 1.5px solid #cbd5e1; color: #1e293b;' }}">
                            <option value="">-- Tetapkan Pemenang Doorprize --</option>
                            @foreach(\App\Models\NatalCheckin::WINNER_CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}" {{ $item->winner_category === $catKey ? 'selected' : '' }}>🏆 {{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl p-10 text-center space-y-2"
                 style="background: #fffdf8; border: 1.5px dashed #fcd34d; color: #78350f;">
                <div style="font-size: 2rem;">🎄</div>
                <div style="font-size: 0.9rem; font-weight: 800; color: #7f1d1d;">Belum ada foto &amp; ucapan Natal yang masuk</div>
                <div style="font-size: 0.78rem; color: #64748b;">Aktifkan <strong>Test Mode</strong> lalu klik <strong>Buka Halaman /natal</strong> untuk mencoba mengunggah foto pertama.</div>
            </div>
        @endforelse
    </div>

    <div>
        {{ $checkins->links() }}
    </div>
</div>

<script>
    const ADMIN_CSRF = @js(csrf_token());

    async function toggleNomination(id, btn) {
        const res = await fetch(`{{ url('/admin/natal') }}/${id}/nominate`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': ADMIN_CSRF }
        });
        const data = await res.json();
        if (data.success) {
            if (data.is_nominated) {
                btn.textContent = '⭐ Masuk Nominasi';
                btn.style.cssText = 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;';
            } else {
                btn.textContent = '☆ Tandai Nominasi';
                btn.style.cssText = 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;';
            }
        }
    }

    async function setWinner(id, category, selectEl) {
        const res = await fetch(`{{ url('/admin/natal') }}/${id}/winner`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': ADMIN_CSRF
            },
            body: JSON.stringify({ winner_category: category || null })
        });
        const data = await res.json();
        if (data.success) {
            selectEl.style.cssText = data.winner_category
                ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;'
                : 'background: #ffffff; border: 1.5px solid #cbd5e1; color: #1e293b;';
        }
    }

    function openAdminPhotoPreview(url, name, category, greeting) {
        document.getElementById('apImage').src = url || '';
        document.getElementById('apName').textContent = name || '';
        document.getElementById('apCategory').textContent = category || '';
        document.getElementById('apGreeting').textContent = greeting ? `"${greeting}"` : '—';
        document.getElementById('adminPreviewModal').classList.remove('hidden');
    }

    function closeAdminPhotoPreview() {
        document.getElementById('adminPreviewModal').classList.add('hidden');
    }
</script>
@endsection
