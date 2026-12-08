<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Panggung — Perayaan Natal Pembda Nias {{ $eventYear }}</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at top, #7f1d1d 0%, #2a0808 50%, #090d16 100%);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .title-font { font-family: 'Cinzel', serif; }
    </style>
</head>
<body class="p-6 lg:p-10 flex flex-col justify-between min-h-screen">
    {{-- Stage Projector v20261208r4 --}}
    {{-- TOP STAGE BAR --}}
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-amber-400/25 pb-4">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo" class="w-14 h-14 rounded-full bg-white p-1 shadow-lg">
            <div>
                <h1 class="title-font text-2xl lg:text-3xl font-black text-amber-300 tracking-wide">
                    PERAYAAN NATAL KELUARGA BESAR PEMBDA NIAS {{ $eventYear }}
                </h1>
                <p class="text-sm text-amber-100/80 font-semibold">
                    Live Wall Foto &amp; Ucapan Natal &bull; Scan / Buka <strong class="text-amber-300">perguruanpembda.com/natal</strong>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="px-4 py-2 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-sm font-extrabold">
                <i class="fas fa-users mr-1.5"></i>{{ $totalParticipants }} Peserta Hadir
            </div>
            <button type="button" onclick="setStageMode('wall')" id="btnWall" class="px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black">
                📺 Live Wall
            </button>
            <button type="button" onclick="setStageMode('winners')" id="btnWinners" class="px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/20">
                🏆 Pengumuman Pemenang ({{ $winners->count() }})
            </button>
        </div>
    </header>

    {{-- MODE 1: LIVE WALL SLIDESHOW --}}
    <main id="stageWall" class="my-auto py-8">
        @if($checkins->isEmpty())
            <div class="text-center py-20 space-y-4">
                <div class="text-7xl">🎄</div>
                <h2 class="text-3xl font-black text-amber-300">Menunggu Foto &amp; Ucapan Pertama!</h2>
                <p class="text-lg text-slate-300">Buka <strong class="text-white">perguruanpembda.com/natal</strong> dari HP untuk absen &amp; tampil di layar panggung.</p>
            </div>
        @else
            <div id="spotlightCard" class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-slate-950/60 border border-amber-400/30 rounded-3xl p-6 lg:p-8 shadow-2xl">
                <div class="lg:col-span-5 flex justify-center">
                    <img id="spotImg" src="{{ $checkins->first()->rendered_photo_url }}" class="max-h-[62vh] rounded-2xl shadow-2xl border-2 border-amber-400/50 object-contain">
                </div>
                <div class="lg:col-span-7 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="spotType" class="px-3 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-black uppercase"></span>
                        <span id="spotLikes" class="px-3 py-1 rounded-full bg-rose-500/25 border border-rose-400/40 text-rose-200 text-xs font-extrabold"></span>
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

    {{-- MODE 2: DOORPRIZE WINNERS ANNOUNCEMENT --}}
    <main id="stageWinners" class="hidden my-auto py-8">
        <div class="text-center mb-8">
            <h2 class="title-font text-3xl lg:text-4xl font-black text-amber-300">🏆 PEMENANG DOORPRIZE NATAL {{ $eventYear }} 🏆</h2>
            <p class="text-slate-300 text-sm mt-1">Berdasarkan <strong>❤️ Like Terbanyak</strong> &amp; <strong>🤖 Analisa Sistem</strong> (Foto Pribadi Siswa/Guru Putra-Putri, Foto Grup, &amp; Pesan Terbaik)</p>
        </div>

        @if($winners->isEmpty())
            <div class="text-center py-16 text-slate-300 text-lg">
                Pemenang belum dikunci. Klik tombol <strong>Hitung &amp; Kunci Pemenang Otomatis</strong> di panel Admin (`/admin/natal`).
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
                @foreach($winners as $w)
                    <div class="bg-slate-950/80 border-2 border-amber-400 rounded-3xl overflow-hidden shadow-2xl flex flex-col">
                        <div class="bg-gradient-to-r from-amber-500 to-yellow-300 text-slate-950 px-4 py-2.5 text-center font-black text-xs uppercase tracking-wider">
                            🏆 {{ $w->winner_category_label }}
                        </div>
                        <img src="{{ $w->rendered_photo_url }}" class="w-full h-72 object-contain bg-slate-900">
                        <div class="p-5 space-y-2 flex-1">
                            <div class="text-lg font-black text-amber-300">{{ $w->display_names }}</div>
                            <div class="text-xs font-bold text-slate-300">
                                {{ $w->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull;
                                ❤️ {{ $w->likes_count }} Foto &bull; 💌 {{ $w->greeting_likes_count ?? 0 }} Ucapan
                            </div>
                            <p class="text-sm text-white/90 italic pt-1">"{{ $w->greeting_message }}"</p>
                            @if($w->members->count() > 1)
                                <div class="flex flex-wrap gap-1 pt-2">
                                    @foreach($w->members as $m)
                                        <span class="px-2 py-0.5 rounded bg-white/10 text-[11px] font-bold text-amber-100">{{ $m->member_name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    <footer class="text-center text-xs text-slate-400 border-t border-white/10 pt-3">
        PembdaHUB &bull; Yayasan Perguruan Pembda Nias &bull; Auto-refresh setiap 60 detik
    </footer>

    @php
        $wallSlides = $checkins->map(fn($c) => [
            'img' => $c->rendered_photo_url,
            'type' => $c->checkin_type === 'grup' ? '👥 Foto Grup (' . $c->members->count() . ' Peserta)' : '🎄 Foto Pribadi (' . ($c->participant_type === 'guru' ? 'Guru' : 'Siswa') . ')',
            'likes' => '❤️ ' . $c->likes_count . ' Foto • 💌 ' . ($c->greeting_likes_count ?? 0) . ' Ucapan',
            'greeting' => '"' . $c->greeting_message . '"',
            'names' => $c->display_names,
            'school' => ($c->school?->name ?? 'Yayasan Perguruan Pembda') . ' • ' . ($c->checked_in_at?->format('H:i') . ' WIB'),
        ])->values();
    @endphp

    <script>
        const slides = @js($wallSlides);
        let slideIdx = 0;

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
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/20';
            document.getElementById('btnWinners').className = mode === 'winners'
                ? 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 text-xs font-black'
                : 'px-4 py-2 rounded-xl bg-white/10 text-white text-xs font-extrabold border border-white/20';
        }

        if (slides.length) {
            showSlide(0);
            setInterval(() => {
                slideIdx = (slideIdx + 1) % slides.length;
                showSlide(slideIdx);
            }, 6500);
        }

        // Periodic refresh to pick up newly launched photos
        setTimeout(() => window.location.reload(), 60000);
    </script>
</body>
</html>
