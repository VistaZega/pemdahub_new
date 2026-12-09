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
    </style>
</head>
<body class="p-4 sm:p-6 lg:p-8 flex flex-col justify-between min-h-screen">
    {{-- STAGE SNOW & CONFETTI LAYER --}}
    <div id="stageSnowBg" class="fixed inset-0 pointer-events-none z-[1]" aria-hidden="true"></div>
    <canvas id="confettiCanvas" class="fixed inset-0 pointer-events-none z-50"></canvas>

    {{-- TOP FESTIVE PINE GARLAND & FAIRY LIGHTS --}}
    <svg viewBox="0 0 1600 90" class="fixed top-0 left-0 w-full pointer-events-none z-[3] opacity-90" aria-hidden="true">
        <path d="M-10,6 Q200,56 400,10 Q600,56 800,10 Q1000,56 1200,10 Q1400,56 1610,6 L1610,-10 L-10,-10 Z" fill="#052e16"/>
        <path d="M0,12 Q200,60 400,14 Q600,60 800,14 Q1000,60 1200,14 Q1400,60 1600,12" fill="none" stroke="#15803d" stroke-width="10" stroke-dasharray="3 10" stroke-linecap="round"/>
        <path d="M0,15 Q200,64 400,18 Q600,64 800,18 Q1000,64 1200,18 Q1400,64 1600,15" fill="none" stroke="#fde047" stroke-width="2" opacity="0.85"/>
        <circle cx="100" cy="36" r="6" fill="#fef08a" class="stage-bulb"/>
        <circle cx="200" cy="43" r="7" fill="#f87171"/>
        <circle cx="300" cy="35" r="6" fill="#86efac" class="stage-bulb"/>
        <circle cx="500" cy="36" r="6" fill="#fef08a"/>
        <circle cx="600" cy="43" r="7" fill="#fbbf24" class="stage-bulb"/>
        <circle cx="700" cy="35" r="6" fill="#f87171"/>
        <circle cx="900" cy="36" r="6" fill="#86efac" class="stage-bulb"/>
        <circle cx="1000" cy="43" r="7" fill="#f87171"/>
        <circle cx="1100" cy="35" r="6" fill="#fef08a"/>
        <circle cx="1300" cy="36" r="6" fill="#fbbf24" class="stage-bulb"/>
        <circle cx="1400" cy="43" r="7" fill="#86efac"/>
        <circle cx="1500" cy="35" r="6" fill="#f87171" class="stage-bulb"/>
    </svg>

    {{-- TOP STAGE HEADER --}}
    <header class="relative z-10 pt-5 flex flex-wrap items-center justify-between gap-4 border-b border-amber-400/30 pb-4">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo" class="w-14 h-14 rounded-full bg-white p-1 shadow-xl border-2 border-amber-400">
            <div>
                <div class="serif-italic text-xs sm:text-sm text-amber-200">✦ Merry Christmas &amp; Happy New Year {{ $eventYear }} ✦</div>
                <h1 class="title-font text-xl sm:text-2xl lg:text-3xl font-black text-amber-300 tracking-wide drop-shadow">
                    PERAYAAN NATAL KELUARGA BESAR PEMBDA NIAS {{ $eventYear }}
                </h1>
                <p class="text-xs sm:text-sm text-amber-100/85 font-semibold">
                    Live Wall Snap Hadir &amp; Panggung Doorprize &bull; Scan QR / Buka <strong class="text-amber-300">perguruanpembda.com/natal</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="px-4 py-2 rounded-2xl bg-emerald-500/20 border border-emerald-400/45 text-emerald-200 text-xs sm:text-sm font-extrabold">
                <i class="fas fa-users mr-1.5"></i>{{ $totalParticipants }} Peserta Hadir
            </div>
            <button type="button" onclick="setStageMode('wall')" id="btnWall" class="px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow">
                📺 Live Wall
            </button>
            <button type="button" onclick="setStageMode('winners')" id="btnWinners" class="px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20">
                🏆 Pengumuman Pemenang ({{ $winners->count() }})
            </button>
            <button type="button" onclick="toggleFullscreenStage()" title="Layar Penuh Proyektor"
                    class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-amber-200 text-xs font-bold border border-white/20">
                <i class="fas fa-expand"></i>
            </button>
        </div>
    </header>

    {{-- MODE 1: LIVE WALL SLIDESHOW --}}
    <main id="stageWall" class="relative z-10 my-auto py-6">
        @if($checkins->isEmpty())
            <div class="text-center py-20 space-y-4">
                <div class="text-7xl">🎄</div>
                <h2 class="text-3xl font-black text-amber-300">Menunggu Foto &amp; Ucapan Pertama!</h2>
                <p class="text-lg text-slate-300">Buka <strong class="text-white">perguruanpembda.com/natal</strong> dari HP untuk absen &amp; tampil di layar panggung.</p>
            </div>
        @else
            <div id="spotlightCard" class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-slate-950/65 backdrop-blur-md border-2 border-amber-400/50 rounded-3xl p-6 lg:p-8 shadow-2xl">
                <div class="lg:col-span-5 flex justify-center">
                    <img id="spotImg" src="{{ $checkins->first()->rendered_photo_url }}" class="max-h-[60vh] rounded-2xl shadow-2xl border-2 border-amber-400/60 object-contain bg-slate-900">
                </div>
                <div class="lg:col-span-7 space-y-5">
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

    {{-- MODE 2: CELEBRATORY DOORPRIZE WINNERS STAGE (TABBED BY CATEGORY + FINALE ALL 6 PHOTO-FIRST) --}}
    <main id="stageWinners" class="hidden relative z-10 my-auto py-5 space-y-5">
        <div class="text-center space-y-1.5 max-w-4xl mx-auto bg-black/35 backdrop-blur-md border-2 border-amber-400/60 rounded-3xl px-6 py-3.5 shadow-2xl">
            <div class="inline-flex items-center gap-2 px-4 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[11px] font-black uppercase tracking-widest">
                <span>🎉</span><span>Malam Puncak Apresiasi Natal {{ $eventYear }}</span><span>🎉</span>
            </div>
            <h2 class="title-font text-2xl lg:text-4xl font-black text-amber-300 drop-shadow">
                🏆 6 PEMENANG KEJUARAAN NATAL {{ $eventYear }} 🏆
            </h2>
            <p class="text-amber-100 text-xs sm:text-sm font-semibold">
                Klik tab kategori untuk mengumumkan juara satu per satu, atau pilih tab <strong>Semua 6 Juara</strong> di paling kanan.
            </p>
        </div>

        @if(empty($stageWinnersPublished))
            <div class="text-center py-16 text-slate-100 bg-slate-950/65 backdrop-blur rounded-3xl border-2 border-amber-400/45 max-w-2xl mx-auto px-6 space-y-3 shadow-2xl">
                <div class="text-5xl">🛡️</div>
                <div class="text-xl font-black text-amber-300">Pemenang Masih Dalam Verifikasi Panitia</div>
                <p class="text-sm text-amber-100/90 leading-relaxed">
                    Daftar 6 pemenang baru akan tampil di layar proyektor setelah Panitia menekan tombol <strong>Tayangkan ke Layar Proyektor</strong> di Admin (<code>/admin/natal</code>).
                </p>
            </div>
        @elseif($winners->isEmpty())
            <div class="text-center py-16 text-slate-200 text-lg bg-slate-950/50 rounded-3xl border border-amber-400/30 max-w-2xl mx-auto px-6">
                Pemenang belum dikunci. Klik tombol <strong>Hitung &amp; Kunci 6 Pemenang</strong> lalu <strong>Tayangkan ke Layar Proyektor</strong> di Admin (<code>/admin/natal</code>).
            </div>
        @else
            @php
                $stageTabs = [
                    'foto_pribadi_siswa_l' => ['short' => '💗 Siswa Putra',         'title' => 'Foto Pribadi Terbaik • Siswa Putra',       'ribbon' => 'linear-gradient(90deg, #be185d, #ec4899)', 'border' => '#db2777', 'panel_bg' => '#fbcfe8', 'accent' => '#9d174d', 'text' => '#ffffff'],
                    'foto_pribadi_siswa_p' => ['short' => '💙 Siswa Putri',         'title' => 'Foto Pribadi Terbaik • Siswa Putri',       'ribbon' => 'linear-gradient(90deg, #1d4ed8, #3b82f6)', 'border' => '#2563eb', 'panel_bg' => '#bfdbfe', 'accent' => '#1e40af', 'text' => '#ffffff'],
                    'foto_pribadi_guru_l'  => ['short' => '💛 Guru/Pegawai Pria',   'title' => 'Foto Pribadi Terbaik • Guru/Pegawai Pria', 'ribbon' => 'linear-gradient(90deg, #a16207, #eab308)', 'border' => '#ca8a04', 'panel_bg' => '#fef08a', 'accent' => '#854d0e', 'text' => '#ffffff'],
                    'foto_pribadi_guru_p'  => ['short' => '💜 Guru/Pegawai Wanita', 'title' => 'Foto Pribadi Terbaik • Guru/Pegawai Wanita','ribbon' => 'linear-gradient(90deg, #7e22ce, #a855f7)', 'border' => '#9333ea', 'panel_bg' => '#e9d5ff', 'accent' => '#6b21a8', 'text' => '#ffffff'],
                    'foto_grup'            => ['short' => '❤️ Foto Grup Terbaik',   'title' => 'Foto Grup Terbaik (Semua Unit)',           'ribbon' => 'linear-gradient(90deg, #b91c1c, #ef4444)', 'border' => '#dc2626', 'panel_bg' => '#fecaca', 'accent' => '#991b1b', 'text' => '#ffffff'],
                    'pesan_terbaik'        => ['short' => '🤎 Pesan Natal Terbaik', 'title' => 'Pesan / Ucapan Natal Terbaik',             'ribbon' => 'linear-gradient(90deg, #78350f, #b45309)', 'border' => '#92400e', 'panel_bg' => '#e7d3be', 'accent' => '#78350f', 'text' => '#ffffff'],
                ];
            @endphp

            {{-- BAR TAB KATEGORI + TAB TERAKHIR SEMUA 6 JUARA --}}
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-2">
                <button type="button" onclick="stepWinnerTab(-1)"
                        class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-amber-200 text-xs font-black border border-amber-300/35"
                        title="Kategori Sebelumnya">
                    <i class="fas fa-chevron-left"></i>
                </button>
                @foreach($stageTabs as $tKey => $tCfg)
                    <button type="button"
                            onclick="setWinnerTab('{{ $tKey }}')"
                            id="wTabBtn-{{ $tKey }}"
                            data-wtab="{{ $tKey }}"
                            data-border="{{ $tCfg['border'] }}"
                            data-bg="{{ $tCfg['panel_bg'] }}"
                            data-accent="{{ $tCfg['accent'] }}"
                            class="wtab-btn px-3.5 py-2 rounded-xl text-xs font-black border-2 transition shadow-sm"
                            style="background: rgba(15, 23, 42, 0.7); color: #f8fafc; border-color: rgba(255,255,255,0.2);">
                        {{ $tCfg['short'] }}
                    </button>
                @endforeach
                <button type="button"
                        onclick="setWinnerTab('all')"
                        id="wTabBtn-all"
                        data-wtab="all"
                        data-border="#f59e0b"
                        data-bg="#fef3c7"
                        data-accent="#78350f"
                        class="wtab-btn px-4 py-2 rounded-xl text-xs font-black border-2 transition shadow-sm"
                        style="background: rgba(15, 23, 42, 0.7); color: #fde047; border-color: rgba(251, 191, 36, 0.5);">
                    🏆 Semua 6 Juara
                </button>
                <button type="button" onclick="stepWinnerTab(1)"
                        class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-amber-200 text-xs font-black border border-amber-300/35"
                        title="Kategori Berikutnya">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>

            {{-- PANEL TAB PER KATEGORI (FOTO PEMENANG SEBAGAI PUSAT UTAMA) --}}
            @foreach($stageTabs as $tKey => $stColor)
                @php $w = $winnersByCategory[$tKey] ?? null; @endphp
                <div id="wTabPanel-{{ $tKey }}" class="wtab-panel hidden max-w-6xl mx-auto">
                    @if($w)
                        <div class="rounded-3xl overflow-hidden shadow-2xl"
                             style="background: {{ $stColor['panel_bg'] }}; border: 3px solid {{ $stColor['border'] }}; box-shadow: 0 24px 50px rgba(0,0,0,0.55);">
                            <div class="px-6 py-3 flex flex-wrap items-center justify-between gap-2 font-black text-sm uppercase tracking-wider"
                                 style="background: {{ $stColor['ribbon'] }}; color: {{ $stColor['text'] }};">
                                <span>🏅 {{ $stColor['title'] }}</span>
                                <span class="px-3 py-0.5 rounded-full text-xs" style="background: rgba(255,255,255,0.22);">JUARA RESMI {{ $eventYear }}</span>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-0">
                                {{-- FOTO UTAMA PEMENANG (DOMINAN) --}}
                                <div class="lg:col-span-7 bg-slate-950 flex items-center justify-center p-3 sm:p-4 relative">
                                    <img src="{{ $w->rendered_photo_url }}" alt="{{ $w->display_names }}"
                                         class="max-h-[58vh] w-full object-contain rounded-2xl shadow-2xl border-2"
                                         style="border-color: {{ $stColor['border'] }};">
                                    <div class="absolute bottom-5 right-5 w-14 h-14 rounded-full flex items-center justify-center text-3xl shadow-xl"
                                         style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 3px solid #92400e;"
                                         title="Medali Juara">
                                        🏅
                                    </div>
                                </div>

                                {{-- IDENTITAS & UCAPAN JUARA --}}
                                <div class="lg:col-span-5 p-6 lg:p-8 space-y-4">
                                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-black"
                                         style="background: {{ $stColor['border'] }}; color: #ffffff;">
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
                                        <div class="text-2xl sm:text-3xl font-black leading-tight" style="color: #0f172a;">
                                            {{ $w->display_names }}
                                        </div>
                                        <div class="text-sm font-extrabold mt-1" style="color: {{ $stColor['accent'] }};">
                                            {{ $w->school?->name ?? 'Yayasan Perguruan Pembda Nias' }} &bull; {{ $w->checked_in_at?->format('H:i') }} WIB
                                        </div>
                                    </div>

                                    <blockquote class="p-4 rounded-2xl text-base sm:text-lg italic font-bold leading-relaxed shadow-inner"
                                                style="background: rgba(255,255,255,0.68); color: #1e293b; border-left: 5px solid {{ $stColor['border'] }};">
                                        "{{ $w->greeting_message }}"
                                    </blockquote>

                                    @if($w->members->count() > 1)
                                        <div class="space-y-1">
                                            <div class="text-[11px] font-black uppercase tracking-wider" style="color: {{ $stColor['accent'] }};">Anggota Foto Grup:</div>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($w->members as $m)
                                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                                                          style="background: rgba(255,255,255,0.78); color: #0f172a; border: 1px solid {{ $stColor['border'] }};">{{ $m->member_name }}</span>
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
                            <div class="text-lg font-black">{{ $stColor['title'] }}</div>
                            <p class="text-sm font-semibold opacity-80">Belum ada pemenang ditetapkan untuk kategori ini.</p>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- TAB TERAKHIR: SEMUA 6 JUARA SEKALIGUS (FOTO UTAMA + PASTEL KONTRAS + MEDALI) --}}
            <div id="wTabPanel-all" class="wtab-panel hidden max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($stageTabs as $tKey => $stColor)
                        @php $w = $winnersByCategory[$tKey] ?? null; @endphp
                        @if($w)
                            <div class="rounded-3xl overflow-hidden shadow-2xl flex flex-col cursor-pointer hover:scale-[1.01] transition"
                                 onclick="setWinnerTab('{{ $tKey }}')"
                                 style="background: {{ $stColor['panel_bg'] }}; border: 3px solid {{ $stColor['border'] }}; box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
                                <div class="px-4 py-2.5 flex items-center justify-between gap-2 font-black text-[11px] uppercase tracking-wider"
                                     style="background: {{ $stColor['ribbon'] }}; color: {{ $stColor['text'] }};">
                                    <span>🏅 {{ $stColor['title'] }}</span>
                                </div>
                                {{-- FOTO PEMENANG YANG UTAMA --}}
                                <div class="relative bg-slate-950 p-2">
                                    <img src="{{ $w->rendered_photo_url }}" alt="{{ $w->display_names }}" class="w-full h-72 object-contain rounded-xl">
                                    <span class="absolute top-3.5 right-3.5 px-2.5 py-1 rounded-full text-[10px] font-black shadow"
                                          style="background: rgba(15, 23, 42, 0.9); color: #fde047; border: 1px solid #fbbf24;">
                                        @if($tKey === 'pesan_terbaik')
                                            🔔 {{ $w->greeting_likes_count ?? 0 }} Like
                                        @else
                                            {{ $w->checkin_type === 'grup' ? '🎅' : '🎄' }} {{ $w->likes_count ?? 0 }} Like
                                        @endif
                                    </span>
                                </div>
                                <div class="p-4 flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="text-base font-black leading-tight truncate" style="color: #0f172a;">{{ $w->display_names }}</div>
                                        <div class="text-[11px] font-extrabold truncate" style="color: {{ $stColor['accent'] }};">
                                            {{ $w->school?->name ?? 'Yayasan Perguruan Pembda' }}
                                        </div>
                                        <p class="text-xs italic line-clamp-2 font-semibold pt-0.5" style="color: #1e293b;">"{{ $w->greeting_message }}"</p>
                                    </div>
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 text-xl shadow-md"
                                         style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 2px solid #92400e;"
                                         title="Medali Juara">
                                        🏅
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </main>

    <footer class="relative z-10 text-center text-xs text-amber-100/75 border-t border-amber-400/20 pt-3">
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
                    btn.style.background = btn.dataset.bg || '#fef3c7';
                    btn.style.borderColor = btn.dataset.border || '#f59e0b';
                    btn.style.color = '#0f172a';
                    btn.style.transform = 'translateY(-1px) scale(1.03)';
                } else {
                    btn.style.background = 'rgba(15, 23, 42, 0.72)';
                    btn.style.borderColor = btn.dataset.wtab === 'all' ? 'rgba(251, 191, 36, 0.5)' : 'rgba(255,255,255,0.2)';
                    btn.style.color = btn.dataset.wtab === 'all' ? '#fde047' : '#f8fafc';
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
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
            document.getElementById('btnWinners').className = mode === 'winners'
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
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
