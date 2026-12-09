<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Proyektor Panggung — Perayaan Natal Pembda Nias {{ $eventYear }}</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Playfair+Display:ital,wght@0,700;1,700&family=Plus+Jakarta+Sans:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at 50% 15%, rgba(251, 191, 36, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 12% 85%, rgba(22, 163, 74, 0.2) 0%, transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(220, 38, 38, 0.25) 0%, transparent 45%),
                linear-gradient(170deg, #450a0a 0%, #27080c 46%, #061812 100%);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }
        .title-font { font-family: 'Cinzel', serif; }
        .serif-italic { font-family: 'Playfair Display', serif; font-style: italic; }

        @keyframes stageSnow {
            0% { transform: translateY(-10vh) translateX(0); opacity: 0; }
            15% { opacity: 0.7; }
            85% { opacity: 0.7; }
            100% { transform: translateY(108vh) translateX(25px); opacity: 0; }
        }
        .stage-flake {
            position: fixed;
            top: -10vh;
            color: #fef08a;
            pointer-events: none;
            z-index: 2;
            animation: stageSnow linear infinite;
        }
        @keyframes stageBulbPulse {
            0%, 100% { opacity: 0.55; transform: scale(0.95); }
            50% { opacity: 1; transform: scale(1.12); }
        }
        .stage-bulb { animation: stageBulbPulse 2.2s ease-in-out infinite; }
        @media (min-width: 1024px) {
            .stage-viewport-fit {
                height: calc(100vh - 138px);
            }
            .stage-six-grid {
                height: calc(100vh - 138px);
                grid-template-rows: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body class="px-3 py-2 sm:px-5 sm:py-2.5 flex flex-col justify-between min-h-screen">
    {{-- STAGE SNOW & CONFETTI LAYER --}}
    <div id="stageSnowBg" class="fixed inset-0 pointer-events-none z-[1]" aria-hidden="true"></div>
    <canvas id="confettiCanvas" class="fixed inset-0 pointer-events-none z-50"></canvas>

    {{-- TOP FESTIVE PINE GARLAND & FAIRY LIGHTS (ULTRA-SLIM) --}}
    <svg viewBox="0 0 1600 54" class="fixed top-0 left-0 w-full pointer-events-none z-[3] opacity-85" aria-hidden="true">
        <path d="M-10,4 Q200,34 400,6 Q600,34 800,6 Q1000,34 1200,6 Q1400,34 1610,4 L1610,-10 L-10,-10 Z" fill="#052e16"/>
        <path d="M0,8 Q200,38 400,9 Q600,38 800,9 Q1000,38 1200,9 Q1400,38 1600,8" fill="none" stroke="#15803d" stroke-width="7" stroke-dasharray="3 9" stroke-linecap="round"/>
        <path d="M0,10 Q200,40 400,11 Q600,40 800,11 Q1000,40 1200,11 Q1400,40 1600,10" fill="none" stroke="#fde047" stroke-width="1.5" opacity="0.85"/>
        <circle cx="120" cy="23" r="4.5" fill="#fef08a" class="stage-bulb"/>
        <circle cx="240" cy="26" r="5" fill="#f87171"/>
        <circle cx="360" cy="18" r="4.5" fill="#86efac" class="stage-bulb"/>
        <circle cx="520" cy="23" r="4.5" fill="#fef08a"/>
        <circle cx="640" cy="26" r="5" fill="#fbbf24" class="stage-bulb"/>
        <circle cx="760" cy="18" r="4.5" fill="#f87171"/>
        <circle cx="920" cy="23" r="4.5" fill="#86efac" class="stage-bulb"/>
        <circle cx="1040" cy="26" r="5" fill="#f87171"/>
        <circle cx="1160" cy="18" r="4.5" fill="#fef08a"/>
        <circle cx="1320" cy="23" r="4.5" fill="#fbbf24" class="stage-bulb"/>
        <circle cx="1440" cy="26" r="5" fill="#86efac"/>
    </svg>

    {{-- TOP STAGE HEADER (SINGLE COMPACT ROW TO MAXIMIZE PHOTO AREA) --}}
    <header class="relative z-10 pt-2 pb-2 flex flex-wrap items-center justify-between gap-2 border-b border-amber-400/25 shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo" class="w-9 h-9 rounded-full bg-white p-0.5 shadow-lg border-2 border-amber-400 shrink-0">
            <div class="min-w-0">
                <h1 class="title-font text-sm sm:text-base lg:text-lg font-black text-amber-300 tracking-wide drop-shadow truncate">
                    🎄 PERAYAAN NATAL PEMBDA NIAS {{ $eventYear }}
                </h1>
                <p class="text-[11px] text-amber-100/80 font-semibold truncate">
                    Scan QR / Buka <strong class="text-amber-300">perguruanpembda.com/natal</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
            <div class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/45 text-emerald-200 text-xs font-extrabold">
                <i class="fas fa-users mr-1"></i>{{ $totalParticipants }} Hadir
            </div>
            <button type="button" onclick="setStageMode('wall')" id="btnWall" class="px-3.5 py-1.5 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow">
                📺 Live Wall
            </button>
            <button type="button" onclick="setStageMode('winners')" id="btnWinners" class="px-3.5 py-1.5 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20">
                🏆 6 Pemenang ({{ $winners->count() }})
            </button>
            <button type="button" onclick="toggleFullscreenStage()" title="Layar Penuh Proyektor"
                    class="px-2.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-amber-200 text-xs font-bold border border-white/20">
                <i class="fas fa-expand"></i>
            </button>
        </div>
    </header>

    {{-- MODE 1: LIVE WALL SLIDESHOW --}}
    <main id="stageWall" class="relative z-10 my-auto py-2">
        @if($checkins->isEmpty())
            <div class="text-center py-20 space-y-4">
                <div class="text-7xl">🎄</div>
                <h2 class="text-3xl font-black text-amber-300">Menunggu Foto &amp; Ucapan Pertama!</h2>
                <p class="text-lg text-slate-300">Buka <strong class="text-white">perguruanpembda.com/natal</strong> dari HP untuk absen &amp; tampil di layar panggung.</p>
            </div>
        @else
            <div id="spotlightCard" class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 items-center bg-slate-950/65 backdrop-blur-md border-2 border-amber-400/50 rounded-3xl p-4 lg:p-6 shadow-2xl">
                <div class="lg:col-span-6 flex justify-center">
                    <img id="spotImg" src="{{ $checkins->first()->rendered_photo_url }}" class="max-h-[72vh] rounded-2xl shadow-2xl border-2 border-amber-400/60 object-contain bg-slate-900">
                </div>
                <div class="lg:col-span-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="spotType" class="px-3.5 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-black uppercase"></span>
                        <span id="spotLikes" class="px-3.5 py-1 rounded-full bg-rose-500/25 border border-rose-400/50 text-rose-100 text-xs font-extrabold"></span>
                    </div>
                    <blockquote id="spotGreeting" class="text-2xl lg:text-3xl font-bold text-amber-50 leading-snug italic"></blockquote>
                    <div class="pt-4 border-t border-white/15">
                        <div id="spotNames" class="text-xl lg:text-2xl font-black text-amber-300"></div>
                        <div id="spotSchool" class="text-sm text-slate-300 font-semibold mt-1"></div>
                    </div>
                </div>
            </div>
        @endif
    </main>

    {{-- MODE 2: CELEBRATORY DOORPRIZE WINNERS STAGE (TABBED BY CATEGORY + FULL-SCREEN PHOTO-FIRST) --}}
    <main id="stageWinners" class="hidden relative z-10 flex-1 flex flex-col justify-center py-2 space-y-2.5 min-h-0">
        @if(empty($stageWinnersPublished))
            <div class="text-center py-14 text-slate-100 bg-slate-950/65 backdrop-blur rounded-3xl border-2 border-amber-400/45 max-w-2xl mx-auto px-6 space-y-3 shadow-2xl">
                <div class="text-5xl">🛡️</div>
                <div class="text-xl font-black text-amber-300">Pemenang Masih Dalam Verifikasi Panitia</div>
                <p class="text-sm text-amber-100/90 leading-relaxed">
                    Daftar 6 pemenang baru akan tampil di layar proyektor setelah Panitia menekan tombol <strong>Tayangkan ke Layar Proyektor</strong> di Admin (<code>/admin/natal</code>).
                </p>
            </div>
        @elseif($winners->isEmpty())
            <div class="text-center py-14 text-slate-200 text-lg bg-slate-950/50 rounded-3xl border border-amber-400/30 max-w-2xl mx-auto px-6">
                Pemenang belum dikunci. Klik tombol <strong>Hitung &amp; Kunci 6 Pemenang</strong> lalu <strong>Tayangkan ke Layar Proyektor</strong> di Admin (<code>/admin/natal</code>).
            </div>
        @else
            @php
                $stageTabs = [
                    'foto_pribadi_siswa_l' => ['num' => '1', 'short' => '1. Siswa Putra',    'grid_label' => 'SISWA PUTRA',         'title' => 'Foto Pribadi Terbaik • Siswa Putra',       'ribbon' => 'linear-gradient(90deg, #9d174d, #db2777)', 'solid' => '#be185d', 'border' => '#db2777', 'panel_bg' => '#fbcfe8', 'accent' => '#831843', 'text' => '#ffffff'],
                    'foto_pribadi_siswa_p' => ['num' => '2', 'short' => '2. Siswa Putri',    'grid_label' => 'SISWA PUTRI',         'title' => 'Foto Pribadi Terbaik • Siswa Putri',       'ribbon' => 'linear-gradient(90deg, #1e40af, #2563eb)', 'solid' => '#1d4ed8', 'border' => '#2563eb', 'panel_bg' => '#bfdbfe', 'accent' => '#1e3a8a', 'text' => '#ffffff'],
                    'foto_pribadi_guru_l'  => ['num' => '3', 'short' => '3. Guru Pria',      'grid_label' => 'GURU / PEGAWAI PRIA', 'title' => 'Foto Pribadi Terbaik • Guru/Pegawai Pria', 'ribbon' => 'linear-gradient(90deg, #854d0e, #ca8a04)', 'solid' => '#a16207', 'border' => '#ca8a04', 'panel_bg' => '#fef08a', 'accent' => '#713f12', 'text' => '#ffffff'],
                    'foto_pribadi_guru_p'  => ['num' => '4', 'short' => '4. Guru Wanita',    'grid_label' => 'GURU / PEGAWAI WANITA','title' => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita','ribbon' => 'linear-gradient(90deg, #6b21a8, #9333ea)', 'solid' => '#7e22ce', 'border' => '#9333ea', 'panel_bg' => '#e9d5ff', 'accent' => '#581c87', 'text' => '#ffffff'],
                    'foto_grup'            => ['num' => '5', 'short' => '5. Foto Grup',      'grid_label' => 'FOTO GRUP TERBAIK',   'title' => 'Foto Grup Terbaik (Semua Unit)',           'ribbon' => 'linear-gradient(90deg, #991b1b, #dc2626)', 'solid' => '#b91c1c', 'border' => '#dc2626', 'panel_bg' => '#fecaca', 'accent' => '#7f1d1d', 'text' => '#ffffff'],
                    'pesan_terbaik'        => ['num' => '6', 'short' => '6. Pesan Natal',    'grid_label' => 'PESAN NATAL TERBAIK', 'title' => 'Pesan / Ucapan Natal Terbaik',             'ribbon' => 'linear-gradient(90deg, #78350f, #92400e)', 'solid' => '#78350f', 'border' => '#92400e', 'panel_bg' => '#e7d3be', 'accent' => '#451a03', 'text' => '#ffffff'],
                ];
            @endphp

            {{-- BAR 7 TAB KATEGORI DI ATAS FOTO (1-6 = MASING-MASING 1 KEJUARAAN, 7 = SEMUA 6 JUARA) --}}
            <div class="max-w-7xl w-full mx-auto grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-1.5 sm:gap-2 shrink-0">
                @foreach($stageTabs as $tKey => $tCfg)
                    <button type="button"
                            onclick="setWinnerTab('{{ $tKey }}')"
                            id="wTabBtn-{{ $tKey }}"
                            data-wtab="{{ $tKey }}"
                            data-border="{{ $tCfg['border'] }}"
                            data-solid="{{ $tCfg['solid'] }}"
                            data-bg="{{ $tCfg['panel_bg'] }}"
                            class="wtab-btn px-2.5 py-2 rounded-xl text-xs sm:text-sm lg:text-[14px] font-black border-2 transition shadow-md text-center truncate"
                            style="background: rgba(15, 23, 42, 0.85); color: #ffffff; border-color: {{ $tCfg['border'] }};">
                        {{ $tCfg['short'] }}
                    </button>
                @endforeach
                <button type="button"
                        onclick="setWinnerTab('all')"
                        id="wTabBtn-all"
                        data-wtab="all"
                        data-border="#fde047"
                        data-solid="#d97706"
                        data-bg="#fef3c7"
                        class="wtab-btn col-span-2 sm:col-span-4 lg:col-span-1 px-2.5 py-2 rounded-xl text-xs sm:text-sm lg:text-[14px] font-black border-2 transition shadow-md text-center truncate"
                        style="background: rgba(15, 23, 42, 0.85); color: #fde047; border-color: #f59e0b;">
                    7. Semua 6 Juara
                </button>
            </div>

            {{-- PANEL TAB 1–6 (MASING-MASING 1 KEJUARAAN — FOTO UTAMA & JUDUL KATEGORI BESAR JELAS) --}}
            @foreach($stageTabs as $tKey => $stColor)
                @php $w = $winnersByCategory[$tKey] ?? null; @endphp
                <div id="wTabPanel-{{ $tKey }}" class="wtab-panel hidden max-w-6xl w-full mx-auto min-h-0">
                    @if($w)
                        <div class="stage-viewport-fit rounded-3xl overflow-hidden shadow-2xl flex flex-col"
                             style="background: {{ $stColor['panel_bg'] }}; border: 3px solid {{ $stColor['border'] }}; box-shadow: 0 24px 50px rgba(0,0,0,0.55);">
                            <div class="px-6 py-2.5 flex flex-wrap items-center justify-between gap-2 font-black text-base sm:text-xl lg:text-2xl uppercase tracking-wide shrink-0"
                                 style="background: {{ $stColor['ribbon'] }}; color: {{ $stColor['text'] }}; text-shadow: 0 2px 4px rgba(0,0,0,0.4);">
                                <span>🏅 {{ $stColor['title'] }}</span>
                                <span class="px-3.5 py-1 rounded-full text-xs sm:text-sm font-black" style="background: rgba(0,0,0,0.32); color: #fde047; border: 1px solid rgba(253,224,71,0.45);">JUARA {{ $stColor['num'] }}/6 &bull; NATAL {{ $eventYear }}</span>
                            </div>

                            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 items-stretch gap-0">
                                {{-- FOTO UTAMA PEMENANG (DOMINAN & UTUH TANPA TERPOTONG) --}}
                                <div class="lg:col-span-7 bg-slate-950 flex items-center justify-center p-2.5 sm:p-3 relative min-h-0">
                                    <img src="{{ $w->rendered_photo_url }}" alt="{{ $w->display_names }}"
                                         class="max-h-full max-w-full w-auto h-auto object-contain rounded-2xl shadow-2xl border-2"
                                         style="border-color: {{ $stColor['border'] }};">
                                    <div class="absolute bottom-4 right-4 w-14 h-14 rounded-full flex items-center justify-center text-3xl shadow-xl"
                                         style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 3px solid #92400e;"
                                         title="Medali Juara">
                                        🏅
                                    </div>
                                </div>

                                {{-- IDENTITAS & UCAPAN JUARA --}}
                                <div class="lg:col-span-5 p-5 lg:p-6 flex flex-col justify-center space-y-3.5 overflow-y-auto">
                                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-sm font-black self-start"
                                         style="background: {{ $stColor['solid'] }}; color: #ffffff;">
                                        <span>{{ $w->checkin_type === 'grup' ? '🎅' : ($tKey === 'pesan_terbaik' ? '🔔' : '🎄') }}</span>
                                        <span>
                                            @if($tKey === 'pesan_terbaik')
                                                {{ ($w->greeting_likes_count ?? 0) > 0 ? ($w->greeting_likes_count . ' Like Kata-Kata') : 'Pilihan Evaluasi Sistem' }}
                                            @else
                                                {{ ($w->likes_count ?? 0) > 0 ? ($w->likes_count . ' Like Foto') : 'Pilihan Evaluasi Sistem' }}
                                            @endif
                                        </span>
                                    </div>

                                    <div>
                                        <div class="text-2xl lg:text-4xl font-black leading-tight" style="color: #0f172a;">
                                            {{ $w->display_names }}
                                        </div>
                                        <div class="text-sm sm:text-base font-extrabold mt-1" style="color: {{ $stColor['accent'] }};">
                                            {{ $w->school?->name ?? 'Yayasan Perguruan Pembda Nias' }} &bull; {{ $w->checked_in_at?->format('H:i') }} WIB
                                        </div>
                                    </div>

                                    <blockquote class="p-4 rounded-2xl text-base sm:text-lg lg:text-xl italic font-bold leading-relaxed shadow-inner"
                                                style="background: rgba(255,255,255,0.78); color: #0f172a; border-left: 5px solid {{ $stColor['border'] }};">
                                        "{{ $w->greeting_message }}"
                                    </blockquote>

                                    @if($w->members->count() > 1)
                                        <div class="space-y-1">
                                            <div class="text-xs font-black uppercase tracking-wider" style="color: {{ $stColor['accent'] }};">Anggota Foto Grup:</div>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($w->members as $m)
                                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                                                          style="background: rgba(255,255,255,0.82); color: #0f172a; border: 1.5px solid {{ $stColor['border'] }};">{{ $m->member_name }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-3xl p-10 text-center space-y-2"
                             style="background: {{ $stColor['panel_bg'] }}; border: 3px solid {{ $stColor['border'] }}; color: #0f172a;">
                            <div class="text-4xl">🏅</div>
                            <div class="text-xl font-black">{{ $stColor['title'] }}</div>
                            <p class="text-sm font-semibold opacity-80">Belum ada pemenang ditetapkan untuk kategori ini.</p>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- TAB 7: SEMUA 6 JUARA FIT 1 LAYAR PROYEKTOR (TEKS KATEGORI BESAR JELAS + FOTO UTAMA + PASTEL KONTRAS + MEDALI) --}}
            <div id="wTabPanel-all" class="wtab-panel hidden max-w-7xl w-full mx-auto min-h-0">
                <div class="stage-six-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 lg:gap-3">
                    @foreach($stageTabs as $tKey => $stColor)
                        @php $w = $winnersByCategory[$tKey] ?? null; @endphp
                        @if($w)
                            <div class="rounded-2xl overflow-hidden shadow-xl flex flex-col min-h-0 cursor-pointer hover:scale-[1.01] transition"
                                 onclick="setWinnerTab('{{ $tKey }}')"
                                 style="background: {{ $stColor['panel_bg'] }}; border: 2.5px solid {{ $stColor['border'] }}; box-shadow: 0 14px 30px rgba(0,0,0,0.45);">
                                <div class="px-3.5 py-2 flex items-center justify-between gap-2 font-black text-xs sm:text-sm lg:text-[15px] uppercase tracking-wide shrink-0"
                                     style="background: {{ $stColor['ribbon'] }}; color: {{ $stColor['text'] }}; text-shadow: 0 1px 3px rgba(0,0,0,0.4);">
                                    <span class="truncate">🏅 {{ $stColor['grid_label'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-black shrink-0" style="background: rgba(0,0,0,0.34); color: #fde047;">
                                        @if($tKey === 'pesan_terbaik')
                                            🔔 {{ $w->greeting_likes_count ?? 0 }}
                                        @else
                                            {{ $w->checkin_type === 'grup' ? '🎅' : '🎄' }} {{ $w->likes_count ?? 0 }}
                                        @endif
                                    </span>
                                </div>
                                {{-- AREA FOTO UTAMA MENGISI MAYORITAS TINGGI KARTU SECARA OTOMATIS --}}
                                <div class="flex-1 min-h-0 bg-slate-950 p-1.5 flex items-center justify-center relative">
                                    <img src="{{ $w->rendered_photo_url }}" alt="{{ $w->display_names }}"
                                         class="max-h-full max-w-full w-auto h-auto object-contain rounded-lg">
                                </div>
                                <div class="px-3.5 py-2 flex items-center justify-between gap-2 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm sm:text-base lg:text-[17px] font-black leading-tight truncate" style="color: #0f172a;">{{ $w->display_names }}</div>
                                        <div class="text-xs sm:text-[13px] font-extrabold truncate" style="color: {{ $stColor['accent'] }};">
                                            {{ $w->school?->name ?? 'Yayasan Perguruan Pembda' }}
                                        </div>
                                    </div>
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 text-lg shadow"
                                         style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 2px solid #92400e;"
                                         title="Medali Juara">
                                        🏅
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl p-4 flex flex-col items-center justify-center text-center min-h-0 opacity-75"
                                 style="background: {{ $stColor['panel_bg'] }}; border: 2px dashed {{ $stColor['border'] }}; color: #0f172a;">
                                <div class="text-2xl mb-1">🏅</div>
                                <div class="text-sm font-black">{{ $stColor['grid_label'] }}</div>
                                <div class="text-xs font-semibold">Belum ada pemenang</div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </main>

    <footer class="relative z-10 text-center text-[10px] text-amber-100/70 border-t border-amber-400/15 pt-1.5 shrink-0">
        PembdaHUB &bull; Yayasan Perguruan Pembda Nias &bull; Auto-refresh setiap 60 detik
    </footer>

    @php
        $wallSlides = $checkins->map(fn($c) => [
            'img' => $c->rendered_photo_url,
            'type' => $c->checkin_type === 'grup' ? '👥 Foto Grup (' . $c->members->count() . ' Peserta)' : '🎄 Foto Pribadi (' . ($c->participant_type === 'guru' ? 'Guru' : 'Siswa') . ')',
            'likes' => ($c->checkin_type === 'grup' ? '🎅 ' : '🎄 ') . $c->likes_count . ' Foto • 🔔 ' . ($c->greeting_likes_count ?? 0) . ' Kata-Kata',
            'greeting' => '"' . $c->greeting_message . '"',
            'names' => $c->display_names,
            'school' => ($c->school?->name ?? 'Yayasan Perguruan Pembda') . ' • ' . ($c->checked_in_at?->format('H:i') . ' WIB'),
        ])->values();
    @endphp

    <script>
        const slides = @js($wallSlides);
        let slideIdx = 0;

        (function initStageSnow() {
            const box = document.getElementById('stageSnowBg');
            for (let i = 0; i < 24; i++) {
                const el = document.createElement('div');
                el.className = 'stage-flake';
                el.textContent = ['❄', '✦', '✧'][i % 3];
                el.style.left = Math.random() * 100 + '%';
                el.style.fontSize = (10 + Math.random() * 14) + 'px';
                el.style.animationDuration = (9 + Math.random() * 11) + 's';
                el.style.animationDelay = (-Math.random() * 12) + 's';
                box.appendChild(el);
            }
        })();

        function launchStageConfetti() {
            const canvas = document.getElementById('confettiCanvas');
            if (!canvas) return;
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            const ctx = canvas.getContext('2d');
            const colors = ['#fbbf24', '#ef4444', '#22c55e', '#ffffff', '#ec4899', '#38bdf8'];
            const pieces = Array.from({ length: 120 }, () => ({
                x: Math.random() * canvas.width,
                y: -20 - Math.random() * canvas.height * 0.4,
                w: 8 + Math.random() * 8,
                h: 5 + Math.random() * 6,
                vx: (Math.random() - 0.5) * 4,
                vy: 3 + Math.random() * 5,
                rot: Math.random() * 360,
                vr: (Math.random() - 0.5) * 10,
                color: colors[Math.floor(Math.random() * colors.length)],
            }));

            let frame = 0;
            function tick() {
                frame++;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                pieces.forEach(p => {
                    p.x += p.vx;
                    p.y += p.vy;
                    p.rot += p.vr;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate((p.rot * Math.PI) / 180);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                    ctx.restore();
                });
                if (frame < 160) requestAnimationFrame(tick);
                else ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
            requestAnimationFrame(tick);
        }

        function showSlide(i) {
            if (!slides.length) return;
            const s = slides[i % slides.length];
            document.getElementById('spotImg').src = s.img;
            document.getElementById('spotType').textContent = s.type;
            document.getElementById('spotLikes').textContent = s.likes;
            document.getElementById('spotGreeting').textContent = s.greeting;
            document.getElementById('spotNames').textContent = s.names;
            document.getElementById('spotSchool').textContent = s.school;
        }

        const WINNER_TAB_ORDER = [
            'foto_pribadi_siswa_l',
            'foto_pribadi_siswa_p',
            'foto_pribadi_guru_l',
            'foto_pribadi_guru_p',
            'foto_grup',
            'pesan_terbaik',
            'all'
        ];
        let activeWinnerTab = new URLSearchParams(window.location.search).get('wtab') || 'foto_pribadi_siswa_l';
        if (!WINNER_TAB_ORDER.includes(activeWinnerTab)) activeWinnerTab = 'foto_pribadi_siswa_l';

        function setWinnerTab(tabKey, withConfetti = true) {
            if (!WINNER_TAB_ORDER.includes(tabKey)) return;
            activeWinnerTab = tabKey;

            document.querySelectorAll('.wtab-panel').forEach(p => {
                p.classList.toggle('hidden', p.id !== `wTabPanel-${tabKey}`);
            });

            document.querySelectorAll('.wtab-btn').forEach(btn => {
                const isSelected = btn.dataset.wtab === tabKey;
                if (isSelected) {
                    btn.style.background = btn.dataset.solid || '#d97706';
                    btn.style.borderColor = '#fde047';
                    btn.style.color = '#ffffff';
                    btn.style.textShadow = '0 1px 2px rgba(0,0,0,0.45)';
                    btn.style.transform = 'translateY(-1px) scale(1.03)';
                } else {
                    btn.style.background = 'rgba(15, 23, 42, 0.85)';
                    btn.style.borderColor = btn.dataset.border || 'rgba(255,255,255,0.28)';
                    btn.style.color = btn.dataset.wtab === 'all' ? '#fde047' : '#ffffff';
                    btn.style.textShadow = '';
                    btn.style.transform = '';
                }
            });

            if (withConfetti && !document.getElementById('stageWinners').classList.contains('hidden')) {
                launchStageConfetti();
            }
        }

        function stepWinnerTab(delta) {
            const idx = WINNER_TAB_ORDER.indexOf(activeWinnerTab);
            const nextIdx = (idx + delta + WINNER_TAB_ORDER.length) % WINNER_TAB_ORDER.length;
            setWinnerTab(WINNER_TAB_ORDER[nextIdx], true);
        }

        document.addEventListener('keydown', (e) => {
            if (document.getElementById('stageWinners').classList.contains('hidden')) return;
            if (e.key === 'ArrowRight') stepWinnerTab(1);
            if (e.key === 'ArrowLeft') stepWinnerTab(-1);
        });

        function setStageMode(mode) {
            document.getElementById('stageWall').classList.toggle('hidden', mode !== 'wall');
            document.getElementById('stageWinners').classList.toggle('hidden', mode !== 'winners');
            document.getElementById('btnWall').className = mode === 'wall'
                ? 'px-3.5 py-1.5 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-3.5 py-1.5 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
            document.getElementById('btnWinners').className = mode === 'winners'
                ? 'px-3.5 py-1.5 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-3.5 py-1.5 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
            if (mode === 'winners') {
                setWinnerTab(activeWinnerTab, true);
            }
        }

        function toggleFullscreenStage() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        }

        setWinnerTab(activeWinnerTab, false);
        const initialMode = new URLSearchParams(window.location.search).get('mode');
        if (initialMode === 'winners') {
            setStageMode('winners');
        }

        if (slides.length) {
            showSlide(0);
            setInterval(() => {
                slideIdx = (slideIdx + 1) % slides.length;
                showSlide(slideIdx);
            }, 6500);
        }

        setTimeout(() => {
            const url = new URL(window.location.href);
            if (!document.getElementById('stageWinners').classList.contains('hidden')) {
                url.searchParams.set('mode', 'winners');
                url.searchParams.set('wtab', activeWinnerTab);
            }
            window.location.href = url.toString();
        }, 60000);
    </script>
</body>
</html>
