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

    {{-- MODE 2: CELEBRATORY DOORPRIZE WINNERS STAGE (FESTIVE CHRISTMAS DECORATION) --}}
    <main id="stageWinners" class="hidden relative z-10 my-auto py-6 space-y-6">
        <div class="text-center space-y-2 max-w-4xl mx-auto bg-black/35 backdrop-blur-md border-2 border-amber-400/60 rounded-3xl px-6 py-4 shadow-2xl">
            <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-widest">
                <span>🎉</span><span>Malam Puncak Apresiasi Natal {{ $eventYear }}</span><span>🎉</span>
            </div>
            <h2 class="title-font text-3xl lg:text-4xl font-black text-amber-300 drop-shadow">
                🏆 PEMENANG DOORPRIZE NATAL {{ $eventYear }} 🏆
            </h2>
            <p class="text-amber-100 text-xs sm:text-sm font-semibold">
                Penghargaan <strong>🎄🎅🔔 Juara Favorit (Like Terbanyak)</strong> &amp; <strong>🤖 Pilihan Juri Sistem (Analisa Karya &amp; Ucapan)</strong>
            </p>
        </div>

        @if($winners->isEmpty())
            <div class="text-center py-16 text-slate-200 text-lg bg-slate-950/50 rounded-3xl border border-amber-400/30 max-w-2xl mx-auto px-6">
                Pemenang belum dikunci. Klik tombol <strong>Hitung &amp; Kunci Pemenang Otomatis</strong> di panel Admin (<code>/admin/natal</code>).
            </div>
        @else
            @php
                $stageCatColors = [
                    'foto_pribadi_siswa_l' => ['ribbon' => 'linear-gradient(90deg, #be185d, #ec4899)', 'border' => '#db2777', 'panel_bg' => '#fbcfe8', 'accent' => '#9d174d', 'text' => '#ffffff'], // Pink Pastel
                    'foto_pribadi_siswa_p' => ['ribbon' => 'linear-gradient(90deg, #1d4ed8, #3b82f6)', 'border' => '#2563eb', 'panel_bg' => '#bfdbfe', 'accent' => '#1e40af', 'text' => '#ffffff'], // Biru Pastel
                    'foto_pribadi_guru_l'  => ['ribbon' => 'linear-gradient(90deg, #a16207, #eab308)', 'border' => '#ca8a04', 'panel_bg' => '#fef08a', 'accent' => '#854d0e', 'text' => '#ffffff'], // Kuning Pastel
                    'foto_pribadi_guru_p'  => ['ribbon' => 'linear-gradient(90deg, #7e22ce, #a855f7)', 'border' => '#9333ea', 'panel_bg' => '#e9d5ff', 'accent' => '#6b21a8', 'text' => '#ffffff'], // Ungu Pastel
                    'foto_grup'            => ['ribbon' => 'linear-gradient(90deg, #b91c1c, #ef4444)', 'border' => '#dc2626', 'panel_bg' => '#fecaca', 'accent' => '#991b1b', 'text' => '#ffffff'], // Merah Pastel
                    'pesan_terbaik'        => ['ribbon' => 'linear-gradient(90deg, #78350f, #b45309)', 'border' => '#92400e', 'panel_bg' => '#e7d3be', 'accent' => '#78350f', 'text' => '#ffffff'], // Coklat Pastel
                ];
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-7xl mx-auto">
                @foreach($winners as $w)
                    @php
                        $catKey = (string) $w->winner_category;
                        $baseCat = preg_replace('/_(like|system)$/', '', $catKey);
                        $stColor = $stageCatColors[$baseCat] ?? ['ribbon' => 'linear-gradient(90deg, #d97706, #fbbf24)', 'border' => '#d97706', 'panel_bg' => '#fef3c7', 'accent' => '#92400e', 'text' => '#ffffff'];
                        $isSystemWinner = str_ends_with($catKey, '_system');
                    @endphp
                    <div class="rounded-3xl overflow-hidden shadow-2xl flex flex-col"
                         style="background: {{ $stColor['panel_bg'] }}; border: 3px solid {{ $stColor['border'] }}; box-shadow: 0 20px 40px rgba(0,0,0,0.5);">
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 font-black text-xs uppercase tracking-wider"
                             style="background: {{ $stColor['ribbon'] }}; color: {{ $stColor['text'] }};">
                            <span>🏅 {{ $w->winner_category_label }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px]" style="background: rgba(255,255,255,0.22);">JUARA</span>
                        </div>
                        <div class="relative bg-slate-900">
                            <img src="{{ $w->rendered_photo_url }}" class="w-full h-72 object-contain">
                            <span class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full text-[10px] font-black shadow"
                                  style="background: rgba(15, 23, 42, 0.9); color: #fde047; border: 1px solid #fbbf24;">
                                {{ $isSystemWinner ? '🤖 Skor Sistem: ' . (str_starts_with($catKey, 'pesan') ? ($w->system_greeting_score ?? 0) : ($w->system_photo_score ?? 0)) . '/100' : (($w->checkin_type === 'grup' ? '🎅 ' : '🎄 ') . $w->likes_count . ' Foto • 🔔 ' . ($w->greeting_likes_count ?? 0) . ' Kata-Kata') }}
                            </span>
                        </div>
                        <div class="p-5 flex items-start gap-3 flex-1">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="text-xl font-black leading-tight" style="color: #0f172a;">{{ $w->display_names }}</div>
                                <div class="text-xs font-extrabold" style="color: {{ $stColor['accent'] }};">
                                    {{ $w->school?->name ?? 'Yayasan Perguruan Pembda' }}
                                </div>
                                <p class="text-sm italic pt-0.5 leading-relaxed font-semibold" style="color: #1e293b;">"{{ $w->greeting_message }}"</p>
                                @if($w->members->count() > 1)
                                    <div class="flex flex-wrap gap-1 pt-1.5">
                                        @foreach($w->members as $m)
                                            <span class="px-2 py-0.5 rounded text-[11px] font-extrabold"
                                                  style="background: rgba(255,255,255,0.68); color: #0f172a; border: 1px solid {{ $stColor['border'] }};">{{ $m->member_name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="w-11 h-11 rounded-full flex items-center justify-center shrink-0 text-2xl shadow-md"
                                 style="background: linear-gradient(135deg, #fef08a 0%, #f59e0b 100%); border: 2px solid #92400e;"
                                 title="Medali Juara">
                                🏅
                            </div>
                        </div>
                    </div>
                @endforeach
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

        function setStageMode(mode) {
            document.getElementById('stageWall').classList.toggle('hidden', mode !== 'wall');
            document.getElementById('stageWinners').classList.toggle('hidden', mode !== 'winners');
            document.getElementById('btnWall').className = mode === 'wall'
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
            document.getElementById('btnWinners').className = mode === 'winners'
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black shadow'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/25 hover:bg-white/20';
            if (mode === 'winners') launchStageConfetti();
        }

        function toggleFullscreenStage() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        }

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
            }
            window.location.href = url.toString();
        }, 60000);
    </script>
</body>
</html>
