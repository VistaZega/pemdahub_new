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
    .natal-doorprize-cols {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    @media (min-width: 1024px) {
        .natal-doorprize-cols {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .natal-cat-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.55rem;
    }
    @media (min-width: 640px) {
        .natal-cat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .natal-curation-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    @media (min-width: 640px) {
        .natal-curation-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .natal-curation-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (min-width: 1360px) {
        .natal-curation-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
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

    @if(!\App\Services\NatalAttendanceService::isActualEventDay($eventDate))
        <div style="padding: 0.85rem 1.15rem; border-radius: 0.85rem; background: #fffbeb; border: 1.5px solid #f59e0b; color: #92400e; font-size: 0.82rem; font-weight: 700; display: flex; align-items: flex-start; gap: 0.6rem;">
            <span style="font-size: 1.1rem;">🧪</span>
            <span>
                <strong>Mode Simulasi Pra-Acara ({{ now()->translatedFormat('d F Y') }}):</strong>
                Foto &amp; uji coba yang masuk sebelum Tanggal Acara Resmi (<strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>) hanya disimpan di Galeri Natal &amp; <strong>TIDAK dicatat ke Absensi Utama PembdaHUB</strong> (<code>attendances</code> / <code>employee_attendances</code>) agar data KBM harian siswa &amp; guru tetap bersih.
            </span>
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

    {{-- PANEL PEMENANG OTOMATIS RINGAN DENGAN MEDALI & WARNA BACKGROUND PASTEL KONTRAS --}}
    @php
        $catPalette = [
            'foto_pribadi_siswa_l' => ['accent' => '#9d174d', 'border' => '#db2777', 'panel_bg' => '#fbcfe8', 'bg' => '#be185d', 'text' => '#ffffff', 'medal' => '🏅'], // Pink Pastel
            'foto_pribadi_siswa_p' => ['accent' => '#1e40af', 'border' => '#2563eb', 'panel_bg' => '#bfdbfe', 'bg' => '#1d4ed8', 'text' => '#ffffff', 'medal' => '🏅'], // Biru Pastel
            'foto_pribadi_guru_l'  => ['accent' => '#854d0e', 'border' => '#ca8a04', 'panel_bg' => '#fef08a', 'bg' => '#a16207', 'text' => '#ffffff', 'medal' => '🏅'], // Kuning Pastel
            'foto_pribadi_guru_p'  => ['accent' => '#6b21a8', 'border' => '#9333ea', 'panel_bg' => '#e9d5ff', 'bg' => '#7e22ce', 'text' => '#ffffff', 'medal' => '🏅'], // Ungu Pastel
            'foto_grup'            => ['accent' => '#991b1b', 'border' => '#dc2626', 'panel_bg' => '#fecaca', 'bg' => '#b91c1c', 'text' => '#ffffff', 'medal' => '🏅'], // Merah Pastel
            'pesan_terbaik'        => ['accent' => '#78350f', 'border' => '#92400e', 'panel_bg' => '#e7d3be', 'bg' => '#78350f', 'text' => '#ffffff', 'medal' => '🏅'], // Coklat Pastel
        ];
    @endphp
    <div class="bg-white rounded-2xl p-5 border border-amber-300 shadow-sm space-y-4" style="border-top: 4px solid #d97706;">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 900; color: #7f1d1d;">
                    🤖 Penentuan Pemenang Otomatis (Tanpa Cek 1.500 Foto Manual)
                </h2>
                <p style="font-size: 0.78rem; color: #475569; margin-top: 0.15rem;">
                    Setiap kategori diberi warna pastel kontras &amp; medali juara: <strong>🎄/🎅/🔔 Like Terbanyak (&gt; 0 Like)</strong> &amp; <strong>🤖 Analisa Sistem</strong>. Untuk tampilan proyektor meriah saat pengumuman, gunakan <strong>Layar Proyektor Panggung</strong>.
                </p>
            </div>
            <form action="{{ route('admin.natal.auto-winners') }}" method="POST"
                  onsubmit="return confirm('Hitung ulang dan kunci semua pemenang otomatis untuk metode Like Terbanyak & Analisa Sistem sekarang?')" class="shrink-0">
                @csrf
                <button type="submit" class="natal-btn-gold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                    <i class="fas fa-wand-magic-sparkles"></i>
                    <span>Hitung &amp; Kunci Pemenang Otomatis</span>
                </button>
            </form>
        </div>

        <div class="natal-doorprize-cols">
            {{-- METODE 1: LIKE TERBANYAK --}}
            <div class="rounded-xl p-3.5 space-y-2.5" style="background: #fff1f2; border: 1px solid #fecdd3;">
                <div style="font-size: 0.82rem; font-weight: 900; color: #9f1239;">🎄🎅🔔 Metode 1: Klasemen Like Terbanyak (&gt; 0 Like)</div>
                <div class="natal-cat-grid">
                    @foreach($leaderboards['like'] ?? [] as $slotKey => $slot)
                        @php
                            $pal = $catPalette[$slotKey] ?? ['accent' => '#9f1239', 'border' => '#be123c', 'panel_bg' => '#ffe4e6', 'bg' => '#be123c', 'text' => '#ffffff', 'medal' => '🏅'];
                            $locked = $slot['locked_winner'] ?? null;
                            $top = $locked ?: $slot['items']->first();
                            $col = $slot['metric_col'];
                        @endphp
                        <div class="rounded-xl p-2.5 flex items-center gap-2.5 shadow-xs"
                             style="background: {{ $pal['panel_bg'] }}; border: 1.5px solid {{ $pal['border'] }}; border-left: 6px solid {{ $pal['border'] }};">
                            @if($top)
                                <img src="{{ $top->rendered_photo_url }}" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0 bg-slate-900" style="border: 1.5px solid {{ $pal['border'] }};">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <span style="display: inline-block; font-size: 9.5px; font-weight: 900; padding: 0.12rem 0.5rem; border-radius: 0.4rem; background: {{ $pal['bg'] }}; color: {{ $pal['text'] }};">
                                        {{ $slot['title'] }}
                                    </span>
                                    <div style="font-size: 11px; font-weight: 900; color: #0f172a;" class="truncate">{{ $top->display_names }}</div>
                                    <div style="font-size: 10px; font-weight: 800; color: #1e293b;">
                                        {{ $slot['metric_label'] }}: <strong style="color: {{ $pal['accent'] }};">{{ $top->$col ?? 0 }}</strong>
                                        @if($locked) &bull; <span style="color: #78350f; font-weight: 900;">🔒 Terkunci</span> @endif
                                    </div>
                                </div>
                                <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-lg shadow-xs"
                                     style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 1.5px solid #b45309;"
                                     title="Medali Juara">
                                    {{ $pal['medal'] }}
                                </div>
                            @else
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <span style="display: inline-block; font-size: 9.5px; font-weight: 900; padding: 0.12rem 0.5rem; border-radius: 0.4rem; background: {{ $pal['bg'] }}; color: {{ $pal['text'] }};">
                                        {{ $slot['title'] }}
                                    </span>
                                    <div style="font-size: 10px; font-weight: 700; color: #334155;">
                                        {{ ($slot['total_count'] ?? 0) > 0 ? 'Belum ada like masuk (0 Like)' : 'Belum ada peserta' }}
                                    </div>
                                </div>
                                <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-sm opacity-45"
                                     style="background: rgba(255,255,255,0.6); border: 1px dashed {{ $pal['border'] }};"
                                     title="Menunggu Juara">
                                    🏅
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- METODE 2: ANALISA SISTEM --}}
            <div class="rounded-xl p-3.5 space-y-2.5" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                <div style="font-size: 0.82rem; font-weight: 900; color: #14532d;">🤖 Metode 2: Klasemen Analisa Sistem</div>
                <div class="natal-cat-grid">
                    @foreach($leaderboards['system'] ?? [] as $slotKey => $slot)
                        @php
                            $pal = $catPalette[$slotKey] ?? ['accent' => '#14532d', 'border' => '#15803d', 'panel_bg' => '#dcfce7', 'bg' => '#15803d', 'text' => '#ffffff', 'medal' => '🏅'];
                            $locked = $slot['locked_winner'] ?? null;
                            $top = $locked ?: $slot['items']->first();
                            $col = $slot['metric_col'];
                        @endphp
                        <div class="rounded-xl p-2.5 flex items-center gap-2.5 shadow-xs"
                             style="background: {{ $pal['panel_bg'] }}; border: 1.5px solid {{ $pal['border'] }}; border-left: 6px solid {{ $pal['border'] }};">
                            @if($top)
                                <img src="{{ $top->rendered_photo_url }}" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0 bg-slate-900" style="border: 1.5px solid {{ $pal['border'] }};">
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <span style="display: inline-block; font-size: 9.5px; font-weight: 900; padding: 0.12rem 0.5rem; border-radius: 0.4rem; background: {{ $pal['bg'] }}; color: {{ $pal['text'] }};">
                                        {{ $slot['title'] }}
                                    </span>
                                    <div style="font-size: 11px; font-weight: 900; color: #0f172a;" class="truncate">{{ $top->display_names }}</div>
                                    <div style="font-size: 10px; font-weight: 800; color: #1e293b;">
                                        {{ $slot['metric_label'] }}: <strong style="color: {{ $pal['accent'] }};">{{ $top->$col ?? 0 }}/100</strong>
                                        @if($locked) &bull; <span style="color: #78350f; font-weight: 900;">🔒 Terkunci</span> @endif
                                    </div>
                                </div>
                                <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-lg shadow-xs"
                                     style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 1.5px solid #b45309;"
                                     title="Medali Juara">
                                    {{ $pal['medal'] }}
                                </div>
                            @else
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <span style="display: inline-block; font-size: 9.5px; font-weight: 900; padding: 0.12rem 0.5rem; border-radius: 0.4rem; background: {{ $pal['bg'] }}; color: {{ $pal['text'] }};">
                                        {{ $slot['title'] }}
                                    </span>
                                    <div style="font-size: 10px; font-weight: 700; color: #334155;">Belum ada peserta</div>
                                </div>
                                <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-sm opacity-45"
                                     style="background: rgba(255,255,255,0.6); border: 1px dashed {{ $pal['border'] }};"
                                     title="Menunggu Juara">
                                    🏅
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER BAR + SMART VIEW SWITCH (RINGAN UNTUK 1.500+ SISWA) --}}
    <form method="GET" class="natal-filter-bar flex flex-wrap items-center gap-2.5">
        <input type="hidden" name="view" id="viewModeInput" value="{{ $viewMode }}">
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
            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>🎄🎅 Top Like Foto</option>
            <option value="popular_greeting" {{ request('sort') === 'popular_greeting' ? 'selected' : '' }}>🔔 Top Kata-Kata Terbaik</option>
            <option value="system_score" {{ request('sort') === 'system_score' ? 'selected' : '' }}>🤖 Top Skor Sistem</option>
        </select>
        <button type="submit" class="natal-btn-crimson px-5 py-2 rounded-xl text-xs inline-flex items-center gap-1.5">
            <i class="fas fa-filter"></i><span>Filter</span>
        </button>

        {{-- MODE TAMPILAN PINTAR (TABEL CEPAT TANPA BEBAN FOTO vs GRID 12/HAL) --}}
        <div class="flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200 ml-auto">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'table', 'page' => 1]) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition inline-flex items-center gap-1.5"
               style="{{ $viewMode === 'table' ? 'background:#1e293b;color:#ffffff;' : 'color:#475569;' }}">
                <i class="fas fa-list"></i><span>Tabel Cepat (30/hal)</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid', 'page' => 1]) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition inline-flex items-center gap-1.5"
               style="{{ $viewMode === 'grid' ? 'background:#991b1b;color:#ffffff;' : 'color:#475569;' }}">
                <i class="fas fa-th-large"></i><span>Grid Foto (12/hal)</span>
            </a>
        </div>
    </form>

    @if(method_exists($checkins, 'total'))
        <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-600 font-semibold">
            <span>
                Menampilkan <strong>{{ $checkins->firstItem() ?? 0 }}–{{ $checkins->lastItem() ?? 0 }}</strong> dari <strong>{{ $checkins->total() }}</strong> data absensi masuk
                @if($viewMode === 'table')
                    &bull; <span style="color: #15803d;">⚡ Mode Hemat Memori Aktif (foto dimuat hanya saat diklik)</span>
                @else
                    &bull; <span style="color: #b45309;">🖼️ Mode Grid Ringan (12 foto lazy-load per halaman)</span>
                @endif
            </span>
        </div>
    @endif

    @if($viewMode === 'table')
        {{-- MODE TABEL CEPAT (ZERO BULK PHOTO LOAD — CEPAT UNTUK 1.500+ SISWA) --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[10px] font-black tracking-wider">
                            <th class="py-3 px-3.5">Peserta &amp; Unit</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Ucapan</th>
                            <th class="py-3 px-3">Voting &amp; Skor</th>
                            <th class="py-3 px-3">Foto</th>
                            <th class="py-3 px-3.5 text-right">Kurasi &amp; Pemenang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($checkins as $item)
                            <tr class="hover:bg-amber-50/40 transition {{ $item->winner_category ? 'bg-amber-50/60' : '' }}">
                                <td class="py-2.5 px-3.5 max-w-[230px]">
                                    <div class="font-extrabold text-slate-900 truncate" title="{{ $item->display_names }}">{{ $item->display_names }}</div>
                                    <div class="text-[10px] text-slate-500 font-semibold truncate">
                                        {{ $item->school?->name ?? 'Yayasan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ $item->checkin_type === 'grup' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ')' : ($item->participant_type === 'guru' ? '👩‍🏫 Guru' : '🧑‍🎓 Siswa') . ($item->participant_gender ? ' (' . $item->participant_gender . ')' : '') }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 max-w-[240px]">
                                    <div class="text-[11px] text-slate-700 italic truncate" title="{{ $item->greeting_message }}">"{{ $item->greeting_message }}"</div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="text-[11px] font-extrabold text-rose-700">{{ $item->checkin_type === 'grup' ? '🎅' : '🎄' }} {{ $item->likes_count }} &bull; 🔔 {{ $item->greeting_likes_count ?? 0 }}</div>
                                    <div class="text-[10px] font-bold text-emerald-700">🤖 F:{{ $item->system_photo_score ?? 0 }} | P:{{ $item->system_greeting_score ?? 0 }}</div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <button type="button"
                                            onclick="openAdminPhotoModal(@js($item->rendered_photo_url), @js($item->display_names), @js($item->school?->name ?? 'Yayasan Pembda'), @js($item->greeting_message))"
                                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-[10px] font-extrabold inline-flex items-center gap-1">
                                        <i class="fas fa-eye"></i><span>Lihat</span>
                                    </button>
                                </td>
                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick="toggleNomination({{ $item->id }}, this)"
                                                class="py-1.5 px-2.5 rounded-lg text-[10px] font-extrabold transition"
                                                style="{{ $item->is_nominated ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;' : 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;' }}">
                                            {{ $item->is_nominated ? '⭐ Nominasi' : '☆ Nominasi' }}
                                        </button>
                                        <select onchange="setWinner({{ $item->id }}, this.value, this)"
                                                class="px-2 py-1.5 rounded-lg text-[10px] font-extrabold max-w-[175px]"
                                                style="{{ $item->winner_category ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;' : 'background: #ffffff; border: 1px solid #cbd5e1; color: #1e293b;' }}">
                                            <option value="">-- Pemenang --</option>
                                            @foreach(\App\Models\NatalCheckin::WINNER_CATEGORIES as $catKey => $catLabel)
                                                <option value="{{ $catKey }}" {{ $item->winner_category === $catKey ? 'selected' : '' }}>🏆 {{ $catLabel }}</option>
                                            @endforeach
                                        </select>
                                        <form action="{{ route('admin.natal.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus foto ini dari galeri?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="py-1.5 px-2 rounded-lg text-[10px] font-bold"
                                                    style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-500 font-bold">
                                    Belum ada data absensi Natal yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- MODE GRID RINGAN (12 FOTO LAZY-LOAD PER HALAMAN) --}}
        <div class="natal-curation-grid">
            @forelse($checkins as $item)
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col"
                     style="border: {{ $item->winner_category ? '2px solid #f59e0b' : '1px solid #cbd5e1' }};">
                    <div class="relative cursor-pointer" style="background: #0f172a;"
                         onclick="openAdminPhotoModal(@js($item->rendered_photo_url), @js($item->display_names), @js($item->school?->name ?? 'Yayasan Pembda'), @js($item->greeting_message))">
                        <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" loading="lazy" decoding="async" class="w-full h-48 object-contain">
                        <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-lg text-[10px] font-extrabold"
                              style="background: rgba(15, 23, 42, 0.88); color: #fef08a; border: 1px solid rgba(251, 191, 36, 0.5);">
                            {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ')' : '🎄 Pribadi (' . ($item->participant_type === 'guru' ? 'Guru' : 'Siswa') . ($item->participant_gender ? ' • ' . $item->participant_gender : '') . ')' }}
                        </span>
                        <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-lg text-[10px] font-extrabold"
                              style="background: #be123c; color: #ffffff;">
                            {{ $item->checkin_type === 'grup' ? '🎅' : '🎄' }} {{ $item->likes_count }} &bull; 🔔 {{ $item->greeting_likes_count ?? 0 }}
                        </span>
                    </div>

                    <div class="p-3.5 space-y-2.5 flex-1 flex flex-col justify-between">
                        <div class="space-y-1">
                            <div class="text-xs font-extrabold truncate" style="color: #0f172a;" title="{{ $item->display_names }}">{{ $item->display_names }}</div>
                            <div class="text-[10px] font-bold truncate" style="color: #475569;">
                                {{ $item->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB
                            </div>
                            <div class="flex flex-wrap gap-1 text-[9.5px] font-extrabold">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">🤖 Foto: {{ $item->system_photo_score ?? 0 }}/100</span>
                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">🤖 Pesan: {{ $item->system_greeting_score ?? 0 }}/100</span>
                            </div>
                            <p class="text-[11px] p-2 rounded-xl italic line-clamp-2" style="color: #1e293b; background: #fffdf8; border: 1px solid #fde68a;">
                                "{{ $item->greeting_message }}"
                            </p>
                        </div>

                        {{-- JURY / DOORPRIZE CONTROLS --}}
                        <div class="space-y-1.5 pt-2 border-t border-slate-100">
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="toggleNomination({{ $item->id }}, this)"
                                        class="flex-1 py-1.5 px-2.5 rounded-xl text-[11px] font-extrabold transition"
                                        style="{{ $item->is_nominated ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;' : 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;' }}">
                                    {{ $item->is_nominated ? '⭐ Masuk Nominasi' : '☆ Tandai Nominasi' }}
                                </button>
                                <form action="{{ route('admin.natal.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="py-1.5 px-2.5 rounded-xl text-[11px] font-bold"
                                            style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>

                            <select onchange="setWinner({{ $item->id }}, this.value, this)"
                                    class="w-full px-2.5 py-1.5 rounded-xl text-[11px] font-extrabold"
                                    style="{{ $item->winner_category ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;' : 'background: #ffffff; border: 1.5px solid #cbd5e1; color: #1e293b;' }}">
                                <option value="">-- Tetapkan Pemenang --</option>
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
    @endif

    {{-- ON-DEMAND LIGHTBOX MODAL (HANYA LOAD FOTO SAAT ADMIN KLIK "LIHAT") --}}
    <div id="adminOnDemandModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target === this) closeAdminPhotoModal()">
        <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-amber-300">
            <div class="px-4 py-3 flex items-center justify-between bg-slate-900 text-white">
                <div class="min-w-0">
                    <div id="amName" class="text-sm font-black truncate"></div>
                    <div id="amSchool" class="text-[11px] text-amber-300 truncate"></div>
                </div>
                <button type="button" onclick="closeAdminPhotoModal()" class="w-8 h-8 rounded-full bg-white/15 text-white font-bold">&times;</button>
            </div>
            <div class="p-3 bg-slate-950 text-center">
                <img id="amImage" src="" alt="Foto Natal" class="max-h-[58vh] mx-auto rounded-xl object-contain">
            </div>
            <div class="p-3.5 bg-amber-50 border-t border-amber-200">
                <p id="amGreeting" class="text-xs italic text-slate-800"></p>
            </div>
        </div>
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

    function openAdminPhotoModal(url, name, school, greeting) {
        document.getElementById('amImage').src = url || '';
        document.getElementById('amName').textContent = name || '';
        document.getElementById('amSchool').textContent = school || '';
        document.getElementById('amGreeting').textContent = greeting ? `"${greeting}"` : '—';
        document.getElementById('adminOnDemandModal').classList.remove('hidden');
    }

    function closeAdminPhotoModal() {
        document.getElementById('adminOnDemandModal').classList.add('hidden');
        document.getElementById('amImage').src = '';
    }
</script>
@endsection
