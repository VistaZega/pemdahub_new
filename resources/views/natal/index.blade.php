<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Natal PembdaHUB {{ $eventYear }} — Snap Hadir & Absensi</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Dancing+Script:wght@700&family=Playfair+Display:ital,wght@0,700;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --emerald-950: #03150d;
            --emerald-900: #062517;
            --emerald-800: #0b3b25;
            --emerald-700: #115335;
            --gold-400: #f5d076;
            --gold-500: #d4af37;
            --silver-200: #e2e8f0;
            --silver-400: #94a3b8;
            --crimson-600: #be123c;
            --crimson-700: #991b1b;
        }
        ::selection {
            background: #e5b84b;
            color: #03150d;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #03150d;
            background-image:
                radial-gradient(ellipse 80% 55% at 50% 0%, rgba(16, 85, 52, 0.45) 0%, rgba(4, 24, 15, 0.86) 55%, rgba(2, 13, 9, 0.98) 100%),
                url("{{ asset('images/natal/3d-hero-stage.jpg?v=1') }}");
            background-size: cover;
            background-position: center top;
            background-attachment: fixed;
            color: #f1f5f9;
            min-height: 100vh;
            -webkit-tap-highlight-color: transparent;
        }
        .font-royal {
            font-family: 'Cinzel', 'Playfair Display', serif;
        }
        .glass-card {
            background: linear-gradient(160deg, rgba(8, 42, 26, 0.88) 0%, rgba(4, 24, 15, 0.92) 100%);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(212, 175, 55, 0.34);
            box-shadow:
                inset 0 1px 0 rgba(226, 232, 240, 0.14),
                0 18px 42px -12px rgba(0, 0, 0, 0.65);
        }
        .royal-silver-card {
            background: linear-gradient(160deg, rgba(10, 46, 30, 0.90) 0%, rgba(5, 28, 18, 0.94) 100%);
            border: 1px solid rgba(203, 213, 225, 0.32);
            box-shadow:
                inset 0 1px 0 rgba(248, 250, 252, 0.16),
                0 16px 36px -10px rgba(0, 0, 0, 0.6);
        }
        .gold-gradient {
            background: linear-gradient(135deg, #c9972c 0%, #f5d076 45%, #fef08a 60%, #b8860b 100%);
            color: #041a10 !important;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.55),
                0 8px 24px -6px rgba(212, 175, 55, 0.45);
        }
        .silver-gradient {
            background: linear-gradient(135deg, #94a3b8 0%, #e2e8f0 45%, #f8fafc 60%, #64748b 100%);
            color: #041a10 !important;
        }
        .christmas-btn {
            background: linear-gradient(135deg, #be123c 0%, #991b1b 55%, #7f1d1d 100%);
            border: 1px solid rgba(245, 208, 118, 0.55);
            box-shadow:
                inset 0 1px 0 rgba(254, 240, 138, 0.32),
                0 10px 26px -6px rgba(159, 18, 57, 0.58);
        }
        .christmas-btn:hover { filter: brightness(1.06); }
        .christmas-btn:active { transform: scale(0.98); }
        .chip-active {
            background: linear-gradient(135deg, #d4af37 0%, #f5d076 52%, #b8860b 100%);
            color: #03150d !important;
            border-color: #fef08a !important;
            font-weight: 800;
            box-shadow: 0 3px 12px rgba(212, 175, 55, 0.35);
        }
        .royal-input {
            background: rgba(3, 21, 13, 0.88);
            border: 1px solid rgba(203, 213, 225, 0.24);
            color: #f8fafc;
        }
        .royal-input:focus {
            outline: none;
            border-color: #f5d076;
            box-shadow: 0 0 0 2px rgba(245, 208, 118, 0.2);
        }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .photobox-arrow {
            width: 2.4rem;
            height: 2.4rem;
            border-radius: 9999px;
            background: rgba(4, 24, 15, 0.82);
            border: 1.5px solid rgba(245, 208, 118, 0.78);
            color: #fef08a;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0,0,0,0.5);
            transition: transform 0.14s ease, background 0.14s ease;
        }
        .photobox-arrow:active { transform: scale(0.9); background: #d4af37; color: #03150d; }
        .natal-like-float {
            position: fixed;
            pointer-events: none;
            z-index: 9999;
            font-size: 1.15rem;
            animation: natalLikeFloat 700ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.45));
        }
        @keyframes natalLikeFloat {
            0% { transform: translate(-50%, 0) scale(0.7) rotate(-8deg); opacity: 1; }
            60% { transform: translate(calc(-50% + var(--tx, 0px)), -28px) scale(1.25) rotate(8deg); opacity: 1; }
            100% { transform: translate(calc(-50% + var(--tx, 0px)), -48px) scale(0.95) rotate(-4deg); opacity: 0; }
        }
        .float-3d {
            animation: float3d 5s ease-in-out infinite;
            filter: drop-shadow(0 16px 26px rgba(0, 0, 0, 0.58));
        }
        @keyframes float3d {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-6px) rotate(1.2deg); }
        }
        .snow-bg {
            position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden;
        }
        .snowflake {
            position: absolute; top: -10px;
            animation: fall linear infinite; user-select: none;
        }
        @keyframes fall {
            0% { transform: translateY(-10vh) rotate(0deg); opacity: 0.75; }
            100% { transform: translateY(105vh) rotate(360deg); opacity: 0.08; }
        }
        body.is-landscape-mode #natalMain { max-width: 56rem !important; }
        @media (orientation: landscape) and (max-height: 540px) {
            #natalHeader { position: relative !important; }
            #natalHeader .header-top-row { padding-top: 0.3rem !important; padding-bottom: 0.3rem !important; }
            #natalHeader .header-tabs-row { padding-bottom: 0.3rem !important; }
            #natalMain { max-width: 56rem !important; padding-top: 0.4rem !important; }
            #studioCanvas { max-height: 52vh !important; }
        }
    </style>
</head>
<body class="pb-16">
    <div class="snow-bg" id="snowBg" aria-hidden="true"></div>

    {{-- ROYAL EVERGREEN HEADER --}}
    <header id="natalHeader" class="sticky top-0 z-40 bg-[#03170e]/92 backdrop-blur-md border-b border-[#d4af37]/30 shadow-[0_6px_24px_rgba(0,0,0,0.45)]">
        <div class="header-top-row max-w-xl mx-auto px-3 py-2 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative w-9 h-9 shrink-0 flex items-center justify-center">
                    <img src="{{ asset('images/natal/3d-crest-badge.png?v=1') }}" alt="Royal Crest Natal" class="w-9 h-9 object-contain drop-shadow-[0_3px_8px_rgba(0,0,0,0.65)]">
                    <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo" class="w-4 h-4 rounded-full object-contain bg-white/95 p-[1px] absolute" style="top: 52%; left: 50%; transform: translate(-50%, -50%);">
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="font-royal text-xs sm:text-[13px] font-black uppercase tracking-wider text-[#f5d076] truncate drop-shadow">Natal Pembda {{ $eventYear }}</span>
                        @if($isTestMode && empty($isEventDay))
                            <span class="px-1.5 py-0.5 text-[9px] font-black rounded bg-rose-900/80 text-amber-200 border border-[#f5d076]/50">TEST</span>
                        @endif
                    </div>
                    <div class="text-[9px] font-semibold tracking-wide text-slate-300/85 truncate hidden sm:block">Snap Hadir &bull; Yayasan Perguruan Pembda Nias</div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] text-emerald-200 font-bold hidden sm:inline px-2 py-0.5 rounded-full bg-emerald-900/60 border border-emerald-400/30"><i class="fas fa-users mr-1 text-[#f5d076]"></i><span id="statParticipants">{{ $stats['total_participants'] }}</span> Hadir</span>
                <a href="{{ route('natal.panduan') }}" target="_blank" title="Manual Book & Panduan Absensi"
                   class="px-2 py-1 rounded-lg bg-[#093220] hover:bg-[#0e472e] text-[10px] font-extrabold text-[#f5d076] border border-[#d4af37]/45 transition">
                    <i class="fas fa-book-open mr-1"></i>Panduan
                </a>
                @if(!empty($isCommitteeOrAdmin) && (\App\Models\NatalCheckin::isCoreAdmin(Auth::user()) || \App\Models\NatalCheckin::isCommitteeCanManageAdmin()))
                    <a href="{{ route('admin.natal.index') }}" title="Panel Panitia & Kurasi"
                       class="px-2 py-1 rounded-lg bg-rose-900/75 hover:bg-rose-800 text-[10px] font-extrabold text-amber-100 border border-[#f5d076]/45 transition">
                        <i class="fas fa-user-shield mr-1 text-[#f5d076]"></i>Panitia
                    </a>
                @endif
                @auth
                    @php
                        $dashUrl = match(Auth::user()->role) {
                            'siswa' => route('siswa.dashboard'),
                            'guru', 'pegawai' => route('guru.dashboard'),
                            'superadmin', 'super_admin', 'admin', 'admin_sekolah', 'kepala_sekolah' => route('admin.dashboard'),
                            default => url('/'),
                        };
                    @endphp
                    <a href="{{ $dashUrl }}" class="px-2.5 py-1 rounded-lg bg-slate-200/15 hover:bg-slate-200/25 text-[11px] font-bold text-slate-100 border border-slate-300/30 transition">
                        <i class="fas fa-arrow-left mr-1 text-[#f5d076]"></i>Portal
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="inline"
                          onsubmit="return confirm('Keluar dari akun PembdaHUB {{ addslashes($currentParticipant['name'] ?? Auth::user()->name) }} di HP ini?')">
                        @csrf
                        <button type="submit" title="Logout Akun PembdaHUB"
                                class="px-2 py-1 rounded-lg bg-rose-950/80 hover:bg-rose-900 text-[10px] font-extrabold text-rose-200 border border-rose-500/40 transition">
                            <i class="fas fa-right-from-bracket"></i><span class="hidden sm:inline ml-1">Logout</span>
                        </button>
                    </form>
                @else
                    <a href="{{ url('/') }}" class="px-2.5 py-1 rounded-lg bg-slate-200/15 hover:bg-slate-200/25 text-[11px] font-bold text-slate-100 border border-slate-300/30 transition">
                        <i class="fas fa-home mr-1 text-[#f5d076]"></i>Beranda
                    </a>
                @endauth
            </div>
        </div>

        {{-- 3 COMPACT METALLIC TABS --}}
        @if($canAccessPortal)
        <div class="header-tabs-row max-w-xl mx-auto px-3 pb-2">
            <div class="grid grid-cols-3 gap-1 bg-[#041d12] p-1 rounded-xl border border-[#d4af37]/30 shadow-inner">
                <button type="button" onclick="switchTab('studio')" id="tabBtn-studio"
                        class="tab-btn py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-camera-retro"></i><span>Snap Hadir</span>
                </button>
                <button type="button" onclick="switchTab('kartu')" id="tabBtn-kartu"
                        class="tab-btn py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-gift"></i><span>Kartu &amp; Share</span>
                </button>
                <button type="button" onclick="switchTab('galeri')" id="tabBtn-galeri"
                        class="tab-btn py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-images"></i><span>Galeri (<span id="statPhotos">{{ $stats['total_photos'] }}</span>)</span>
                </button>
            </div>
        </div>
        @endif
    </header>

    <main id="natalMain" class="relative z-10 max-w-xl mx-auto px-3 pt-2.5 space-y-3 transition-all">
        @if(!$canAccessPortal)
            <div class="glass-card rounded-3xl p-6 sm:p-8 text-center space-y-4 border-amber-400/50 mt-4">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-400/15 border border-amber-400/40 flex items-center justify-center text-3xl">
                    🔒
                </div>
                <div class="space-y-1.5">
                    <div class="text-xs font-black uppercase tracking-wider text-amber-300">Mode Akses Terbatas</div>
                    <h1 class="text-lg font-black text-white">Halaman Absensi Natal Dikhususkan untuk Panitia &amp; Admin</h1>
                    <p class="text-xs text-slate-300 leading-relaxed max-w-md mx-auto">
                        @if(($accessMode ?? 'auto') === 'committee_only')
                            Saat ini halaman <strong>perguruanpembda.com/natal</strong> sedang diatur khusus untuk <strong>Admin &amp; Panitia/Guru yang ditunjuk</strong>. Silakan login dengan akun Panitia/Guru Anda, atau hubungi panitia di meja registrasi.
                        @else
                            Fitur Absensi Perayaan Natal saat ini sedang dinonaktifkan oleh Admin. Jadwal acara resmi: <strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
                    @guest
                        <a href="{{ route('login') }}" class="christmas-btn px-5 py-2.5 rounded-xl text-xs font-black text-white inline-flex items-center gap-2">
                            <i class="fas fa-right-to-bracket text-amber-300"></i>
                            <span>Login Akun Panitia / Guru</span>
                        </a>
                    @endguest
                    <a href="{{ route('natal.panduan') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-extrabold text-amber-200 border border-amber-400/35 inline-flex items-center gap-2">
                        <i class="fas fa-book-open"></i><span>Baca Manual Book</span>
                    </a>
                    <a href="{{ url('/') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-white border border-white/15 inline-flex items-center gap-2">
                        <i class="fas fa-home"></i><span>Beranda</span>
                    </a>
                </div>
            </div>
        @else
        @if(!$canSubmit)
            <div class="glass-card rounded-xl p-2.5 border-amber-400/50 bg-amber-950/40 text-amber-100 text-[11px] flex items-center gap-2">
                <i class="fas fa-calendar-alt text-amber-400"></i>
                <span>Acara resmi: <strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>. Mode preview aktif.</span>
            </div>
        @elseif(empty($isEventDay))
            <div class="glass-card rounded-xl p-2.5 border-amber-400/60 bg-amber-950/60 text-amber-100 text-[11px] flex items-start gap-2">
                <span class="text-sm shrink-0">🧪</span>
                <span>
                    <strong>Mode Uji Coba Pra-Acara:</strong> Foto yang dikirim sebelum tanggal <strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong> hanya masuk ke Galeri Natal untuk pengetesan dan <strong>TIDAK dicatat di Absensi Utama PembdaHUB</strong>.
                </span>
            </div>
        @endif

        <div id="toastBox" class="hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-50 max-w-sm w-[92%] px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold flex items-center gap-2.5"></div>

        {{-- ================================================================= --}}
        {{-- TAB 1: COMPACT PHOTO BOX STUDIO (FOTO TETAP TERLIHAT!)            --}}
        {{-- ================================================================= --}}
        <section id="tab-studio" class="space-y-2.5">
            <div id="editBanner" class="hidden glass-card rounded-xl px-3 py-2 border-amber-400/60 bg-amber-900/30 flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold text-amber-200"><i class="fas fa-pen mr-1 text-amber-400"></i>Mode Edit Foto Natal</span>
                <button type="button" onclick="cancelEditMode()" class="px-2 py-0.5 rounded-lg bg-white/10 text-[10px] font-bold text-white">Batal</button>
            </div>

            {{-- ACTIVE IDENTITY BAR (ALWAYS ALLOWS BORROWED-PHONE SWITCHING EVEN IF LOGGED IN) --}}
            <div id="activeIdentityBar" class="{{ $currentParticipant ? '' : 'hidden' }} glass-card rounded-2xl px-3 py-2 border-emerald-400/35 bg-emerald-950/30 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0 flex items-center gap-2.5 flex-1">
                    <img id="activeIdentityPhoto"
                         src="{{ $currentParticipant['photo_url'] ?? asset('images/default-avatar.svg') }}"
                         alt="Foto Profil"
                         onerror="this.src='{{ asset('images/default-avatar.svg') }}'"
                         class="w-8 h-8 rounded-xl object-cover border border-emerald-400/50 bg-slate-800 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-black text-white truncate" id="activeIdentityName">{{ $currentParticipant['name'] ?? '' }}</span>
                            <span id="borrowedPhoneBadge" class="hidden px-1.5 py-0.5 rounded bg-amber-400/25 text-[#fef08a] border border-amber-400/45 text-[9px] font-black">Mode HP Pinjaman</span>
                        </div>
                        <div class="text-[10px] text-emerald-300 truncate" id="activeIdentityLabel">{{ $currentParticipant['label'] ?? '' }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="restoreOwnerBtn" onclick="restoreLoggedInParticipant()"
                            class="hidden px-2.5 py-1 rounded-xl bg-emerald-600/80 hover:bg-emerald-500 text-[10px] font-black text-white border border-emerald-300/50">
                        <i class="fas fa-rotate-left mr-1"></i>Kembali ke <span id="restoreOwnerName">Saya</span>
                    </button>
                    <button type="button" onclick="resetGuestIdentity()"
                            class="px-2.5 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-[10px] font-extrabold text-amber-200 border border-white/15">
                        <i class="fas fa-people-arrows mr-1"></i>Pinjam HP / Ganti
                    </button>
                </div>
            </div>

            {{-- GUEST QR ONBOARDING: "CARI NAMA ANDA" (TANPA LOGIN + SWITCH CEPAT HP PINJAMAN) --}}
            <div id="guestOnboardingCard" class="{{ $currentParticipant ? 'hidden' : '' }} glass-card rounded-3xl p-4 sm:p-5 space-y-3.5 relative overflow-hidden">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-16 h-16 shrink-0 flex items-center justify-center relative">
                            <img src="{{ asset('images/natal/3d-crest-badge.png?v=1') }}" alt="Emblem Natal 3D" class="w-16 h-16 object-contain float-3d">
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-800/90 text-[#fef08a] border border-[#f5d076]/50 text-[9px] font-black uppercase tracking-wider shadow-xs">
                                <i class="fas fa-bolt text-[#f5d076]"></i> Absensi Cepat &amp; Mode Pinjam HP
                            </span>
                            <h2 class="font-royal text-sm sm:text-base font-black text-[#f5d076] leading-tight mt-1">Langkah 1: Cari &amp; Pilih Nama Anda</h2>
                            <p class="text-[11px] text-emerald-100/85">Cari nama Anda sendiri, atau ketuk nama Anda di riwayat HP ini jika meminjam HP teman.</p>
                        </div>
                    </div>
                    @if($currentParticipant)
                    <button type="button" onclick="restoreLoggedInParticipant()"
                            class="px-2.5 py-1 rounded-xl bg-emerald-600/80 hover:bg-emerald-500 text-[10px] font-black text-white border border-emerald-300/45 shrink-0">
                        <i class="fas fa-arrow-left mr-1"></i>Akun Saya
                    </button>
                    @endif
                </div>

                {{-- Quick Switcher for Participants Recently Used on This Phone (No Login Recovery) --}}
                <div id="deviceRecentParticipantsBox" class="hidden rounded-2xl p-2.5 bg-[#041d12]/90 border border-[#d4af37]/35 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-black text-[#f5d076]">⚡ Pernah Masuk di HP Ini (Ketuk 1x untuk kembali):</span>
                        <button type="button" onclick="clearDeviceParticipantHistory()" class="text-[9px] font-bold text-slate-400 hover:text-rose-300">Bersihkan</button>
                    </div>
                    <div id="deviceRecentParticipantsList" class="flex flex-wrap gap-1.5"></div>
                </div>

                {{-- Search Controls --}}
                <div id="guestSearchSection" class="space-y-2">
                    <div class="grid grid-cols-2 gap-2">
                        <select id="guestType" onchange="triggerGuestSearch()" class="royal-input px-3 py-2 rounded-xl text-xs font-bold">
                            <option value="student">Saya Siswa</option>
                            <option value="employee">Saya Guru / Pegawai</option>
                        </select>
                        <select id="guestSchoolId" onchange="triggerGuestSearch()" class="royal-input px-3 py-2 rounded-xl text-xs font-bold">
                            <option value="">Semua Unit Sekolah</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-[#f5d076] text-xs"></i>
                        <input type="text" id="guestSearchQuery" oninput="debouncedGuestSearch()"
                               placeholder="Ketik nama lengkap atau kelas Anda (mis. Marvel atau XI TKJ)..."
                               class="royal-input w-full pl-9 pr-3 py-2.5 rounded-xl text-xs">
                    </div>
                    <div id="guestSearchResults" class="hidden max-h-56 overflow-y-auto rounded-2xl bg-[#03150d] border border-[#d4af37]/40 divide-y divide-emerald-800/60"></div>
                </div>

                {{-- Confirmation Box (No PIN, No DOB — Visual Profile Photo Verification) --}}
                <div id="guestConfirmBox" class="hidden rounded-2xl p-3.5 bg-[#062919]/90 border border-[#f5d076]/45 space-y-3 shadow-lg">
                    <div class="flex items-center gap-3">
                        <img id="guestConfirmPhoto"
                             src="{{ asset('images/default-avatar.svg') }}"
                             alt="Foto Profil Peserta"
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-[#f5d076] shadow-lg bg-[#03150d] shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-bold text-[#f5d076]">Konfirmasi Identitas Anda:</span>
                                <span id="guestConfirmPhotoBadge" class="px-1.5 py-0.5 rounded bg-emerald-800/80 text-emerald-100 border border-emerald-400/45 text-[9px] font-extrabold">
                                    Foto Profil PembdaHUB
                                </span>
                            </div>
                            <div id="guestConfirmName" class="text-sm sm:text-base font-black text-white mt-0.5 leading-snug"></div>
                            <div id="guestConfirmLabel" class="text-[11px] text-emerald-200 font-semibold truncate"></div>
                            <p class="text-[10px] text-slate-300 mt-1 leading-relaxed">
                                Pastikan foto &amp; nama di atas benar diri Anda sendiri. Tekan tombol di bawah untuk melanjutkan foto Natal.
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="cancelGuestCandidate()"
                                class="py-2.5 px-3 rounded-xl bg-slate-200/15 hover:bg-slate-200/25 border border-slate-300/25 text-xs font-bold text-slate-100">
                            <i class="fas fa-rotate-left mr-1 text-slate-300"></i> Bukan Saya
                        </button>
                        <button type="button" onclick="confirmGuestIdentity()"
                                class="py-2.5 px-3 rounded-xl gold-gradient text-xs font-black shadow-lg">
                            <i class="fas fa-check mr-1"></i> Benar, Ini Saya
                        </button>
                    </div>
                </div>
            </div>

            {{-- Hidden File Inputs --}}
            <input type="file" id="cameraInput" accept="image/*" capture="user" class="hidden" onchange="handlePhotoSelected(event)">
            <input type="file" id="galleryInput" accept="image/*" class="hidden" onchange="handlePhotoSelected(event)">

            {{-- EMPTY STATE (3D BLENDER PHOTOBOOTH HERO) --}}
            <div id="photoEmptyState" class="{{ $currentParticipant ? '' : 'hidden' }} glass-card rounded-3xl p-5 sm:p-6 text-center space-y-4 relative overflow-hidden">
                <div class="flex items-center justify-between relative z-10">
                    <span class="font-royal text-[11px] font-black tracking-wider uppercase text-[#f5d076] flex items-center gap-1.5">
                        <i class="fas fa-sparkles text-rose-400"></i> Snap Hadir Natal {{ $eventYear }}
                    </span>
                    <div class="flex items-center bg-[#03150d] rounded-lg p-0.5 border border-slate-300/25 text-[10px] font-bold">
                        <button type="button" onclick="setRatio('9:16')" class="ratio-pill-916 px-2 py-0.5 rounded chip-active">9:16</button>
                        <button type="button" onclick="setRatio('1:1')" class="ratio-pill-11 px-2 py-0.5 rounded text-slate-200">1:1</button>
                        <button type="button" onclick="setRatio('16:9')" class="ratio-pill-169 px-2 py-0.5 rounded text-slate-200">16:9</button>
                    </div>
                </div>

                {{-- Bespoke Blender 3D Emerald-Gold-Silver-Crimson Camera --}}
                <div class="relative py-1 flex items-center justify-center">
                    <div class="absolute w-36 h-36 rounded-full bg-gradient-to-tr from-emerald-500/20 via-[#f5d076]/20 to-rose-600/20 blur-2xl pointer-events-none"></div>
                    <img src="{{ asset('images/natal/3d-camera-ornament.png?v=1') }}"
                         alt="Kamera Natal 3D PembdaHUB"
                         class="w-32 h-32 sm:w-36 sm:h-36 object-contain float-3d relative z-10">
                </div>

                <div class="relative z-10">
                    <h2 class="font-royal text-base sm:text-lg font-black text-white tracking-wide">Ambil Foto &amp; Hias Langsung</h2>
                    <p class="text-[11px] text-emerald-100/85 mt-1">28 Frame Royal &amp; Pop &bull; 14 Filter &bull; 12 Effect &bull; Bebas GPS &amp; Jam Masuk</p>
                    <div id="ratioHintBadge" class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#041d12] border border-slate-300/30 text-[10px] font-bold text-slate-200">
                        <i class="fas fa-mobile-screen-button text-[#f5d076]"></i> Story 9:16 (WA Status / IG Story / TikTok)
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5 relative z-10">
                    <button type="button" onclick="openLiveCamera()"
                            class="christmas-btn py-3 px-3 rounded-2xl text-xs font-extrabold text-white flex items-center justify-center gap-2">
                        <i class="fas fa-camera text-sm text-[#fef08a]"></i><span>Kamera Live</span>
                    </button>
                    <button type="button" onclick="openPhotoPicker('galleryInput')"
                            class="gold-gradient py-3 px-3 rounded-2xl text-xs font-black flex items-center justify-center gap-2 transition hover:brightness-105">
                        <i class="fas fa-images text-sm"></i><span>Galeri HP</span>
                    </button>
                </div>
            </div>

            {{-- LIVE IN-BROWSER PHOTO BOX CAMERA (ZERO ANDROID LOW-MEMORY CRASH!) --}}
            <div id="liveCameraWrap" class="hidden glass-card rounded-3xl p-2.5 space-y-2.5 shadow-2xl">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center bg-[#03150d] rounded-lg p-0.5 border border-slate-300/20 text-[10px] font-bold">
                        <button type="button" onclick="setRatio('9:16')" class="ratio-pill-916 px-2 py-0.5 rounded chip-active">9:16</button>
                        <button type="button" onclick="setRatio('1:1')" class="ratio-pill-11 px-2 py-0.5 rounded text-slate-300">1:1</button>
                        <button type="button" onclick="setRatio('16:9')" class="ratio-pill-169 px-2 py-0.5 rounded text-slate-300">16:9</button>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="flipLiveCamera()"
                                class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white flex items-center gap-1">
                            <i class="fas fa-camera-rotate text-amber-300"></i><span class="hidden sm:inline">Depan/Belakang</span>
                        </button>
                        <button type="button" onclick="closeLiveCamera()"
                                class="px-2.5 py-1 rounded-lg bg-rose-950/80 text-rose-300 border border-rose-500/30 text-[11px] font-bold">
                            <i class="fas fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <div id="liveCameraBox" class="relative mx-auto rounded-2xl overflow-hidden bg-black border-2 border-[#d4af37]/60 shadow-2xl transition-all" style="aspect-ratio: 9 / 16; width: min(100%, 30.5vh); max-height: 54vh;">
                    <video id="liveCameraVideo" autoplay playsinline muted class="absolute inset-0 w-full h-full object-cover block" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;"></video>
                    <img id="liveCameraFrameOverlay" src="" alt="" class="hidden absolute inset-0 w-full h-full pointer-events-none" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: fill;">

                    {{-- Live Camera Left / Right Frame Switcher --}}
                    <button type="button" onclick="cycleLiveCameraFrame(-1)" class="photobox-arrow absolute left-2 top-1/2 -translate-y-1/2 z-20" aria-label="Frame Sebelumnya">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </button>
                    <button type="button" onclick="cycleLiveCameraFrame(1)" class="photobox-arrow absolute right-2 top-1/2 -translate-y-1/2 z-20" aria-label="Frame Berikutnya">
                        <i class="fas fa-chevron-right text-sm"></i>
                    </button>
                    <div id="liveCameraFrameBadge" class="absolute bottom-2 left-1/2 -translate-x-1/2 z-20 px-3 py-0.5 rounded-full bg-[#03150d]/85 border border-[#d4af37]/55 text-[10px] font-extrabold text-[#f5d076] whitespace-nowrap pointer-events-none">
                        Polos (Geser ◀ ▶ untuk coba Frame)
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 items-center">
                    <button type="button" onclick="openPhotoPicker('galleryInput')"
                            class="py-2.5 px-2 rounded-xl bg-[#062618] hover:bg-[#0a3b25] border border-slate-300/25 text-slate-100 text-[11px] font-bold flex items-center justify-center gap-1.5">
                        <i class="fas fa-images text-[#f5d076]"></i><span>Galeri</span>
                    </button>
                    <button type="button" onclick="captureLivePhoto()"
                            class="py-3 px-3 rounded-2xl christmas-btn text-white text-xs font-black flex items-center justify-center gap-1.5 border-2 border-[#f5d076] shadow-xl">
                        <i class="fas fa-camera text-sm text-[#fef08a]"></i><span>JEPRET!</span>
                    </button>
                    <button type="button" onclick="flipLiveCamera()"
                            class="py-2.5 px-2 rounded-xl bg-[#062618] hover:bg-[#0a3b25] border border-slate-300/25 text-slate-100 text-[11px] font-bold flex items-center justify-center gap-1.5">
                        <i class="fas fa-rotate text-[#f5d076]"></i><span>Putar Cam</span>
                    </button>
                </div>
            </div>

            {{-- ACTIVE PHOTO BOX WORKSPACE (STICKY PHOTO + COMPACT DOCK) --}}
            <div id="canvasPreviewWrap" class="hidden space-y-2.5">
                {{-- TOP PHOTO STAGE (ALWAYS VISIBLE WHILE DECORATING!) --}}
                <div class="glass-card rounded-3xl p-2.5 space-y-2 shadow-2xl">
                    {{-- Micro Top Bar: Ratio + Photo CRUD Icons --}}
                    <div class="flex items-center justify-between gap-1.5">
                        <div class="flex items-center bg-[#03150d] rounded-lg p-0.5 border border-slate-300/20 text-[10px] font-bold">
                            <button type="button" onclick="setRatio('9:16')" class="ratio-pill-916 px-2 py-0.5 rounded chip-active">9:16</button>
                            <button type="button" onclick="setRatio('1:1')" class="ratio-pill-11 px-2 py-0.5 rounded text-slate-200">1:1</button>
                            <button type="button" onclick="setRatio('16:9')" class="ratio-pill-169 px-2 py-0.5 rounded text-slate-200">16:9</button>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="openLiveCamera()" title="Foto Ulang Kamera Live"
                                    class="px-2.5 py-1 rounded-lg bg-rose-700 hover:bg-rose-600 border border-[#f5d076]/40 text-white text-[10px] font-bold flex items-center gap-1">
                                <i class="fas fa-camera-rotate text-[#fef08a]"></i><span class="hidden sm:inline">Retake</span>
                            </button>
                            <button type="button" onclick="openPhotoPicker('galleryInput')" title="Ganti dari Galeri"
                                    class="px-2 py-1 rounded-lg bg-[#093220] border border-slate-300/25 text-slate-100 text-[10px] font-bold">
                                <i class="fas fa-image text-[#f5d076]"></i>
                            </button>
                            <button type="button" onclick="rotatePhoto90()" title="Putar 90°"
                                    class="px-2 py-1 rounded-lg bg-[#093220] text-[#f5d076] border border-[#d4af37]/40 text-[10px] font-bold">
                                <i class="fas fa-rotate-right"></i>
                            </button>
                            <button type="button" onclick="clearSelectedPhoto()" title="Hapus Foto"
                                    class="px-2 py-1 rounded-lg bg-rose-950/90 text-rose-200 border border-rose-500/40 text-[10px] font-bold">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>

                    {{-- PHOTO CANVAS WITH LEFT / RIGHT ARROWS ON PHOTO --}}
                    <div id="canvasFrameBox" class="relative mx-auto rounded-2xl overflow-hidden bg-[#020d08] border border-[#d4af37]/45 flex items-center justify-center shadow-inner" style="max-width: 100%;">
                        <canvas id="studioCanvas" class="w-auto h-auto max-w-full block mx-auto" style="max-height: 44vh;"></canvas>

                        {{-- Floating Left Arrow --}}
                        <button type="button" id="arrowPrevBtn" onclick="cycleActiveDecor(-1)"
                                class="photobox-arrow absolute left-2 top-1/2 -translate-y-1/2 z-20" aria-label="Sebelumnya">
                            <i class="fas fa-chevron-left text-sm"></i>
                        </button>

                        {{-- Floating Right Arrow --}}
                        <button type="button" id="arrowNextBtn" onclick="cycleActiveDecor(1)"
                                class="photobox-arrow absolute right-2 top-1/2 -translate-y-1/2 z-20" aria-label="Berikutnya">
                            <i class="fas fa-chevron-right text-sm"></i>
                        </button>

                        {{-- Active Decor Pill Overlay at Bottom of Photo --}}
                        <div id="activeDecorBadge"
                             class="absolute bottom-2 left-1/2 -translate-x-1/2 z-20 px-3 py-1 rounded-full bg-[#03150d]/88 border border-[#d4af37]/55 text-[10px] font-extrabold text-[#f5d076] whitespace-nowrap shadow-lg pointer-events-none">
                            Frame 1/8 &bull; Royal Natal
                        </div>
                    </div>

                    {{-- COMPACT 5-ICON DECORATION DOCK --}}
                    <div class="grid grid-cols-5 gap-1 bg-[#03150d] p-1 rounded-xl border border-[#d4af37]/25">
                        <button type="button" onclick="setDock('frame')" id="dockBtn-frame"
                                class="dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 chip-active">
                            <i class="fas fa-border-all text-xs"></i><span>Frame</span>
                        </button>
                        <button type="button" onclick="setDock('filter')" id="dockBtn-filter"
                                class="dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 text-slate-200">
                            <i class="fas fa-wand-magic-sparkles text-xs"></i><span>Filter</span>
                        </button>
                        <button type="button" onclick="setDock('effect')" id="dockBtn-effect"
                                class="dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 text-slate-200">
                            <i class="fas fa-snowflake text-xs"></i><span>Effect</span>
                        </button>
                        <button type="button" onclick="setDock('teks')" id="dockBtn-teks"
                                class="dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 text-slate-200">
                            <i class="fas fa-font text-xs"></i><span>Teks</span>
                        </button>
                        <button type="button" onclick="setDock('grup')" id="dockBtn-grup"
                                class="dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 text-slate-200">
                            <i class="fas fa-users text-xs"></i><span>Grup (<span id="dockMemberCount">0</span>)</span>
                        </button>
                    </div>

                    {{-- DOCK PANEL 1: FRAME (6 STUDIO + 8 REALISTIS MEWAH + 6 POP GEMAS) --}}
                    <div id="dock-frame" class="dock-panel space-y-1.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="flex items-center gap-1 text-[10px] font-bold overflow-x-auto hide-scrollbar">
                                <button type="button" onclick="setFrameGroup('all')" id="fgBtn-all" class="shrink-0 px-2.5 py-0.5 rounded-lg border border-slate-300/20 chip-active">Semua (20)</button>
                                <button type="button" onclick="setFrameGroup('studio')" id="fgBtn-studio" class="shrink-0 px-2.5 py-0.5 rounded-lg border border-slate-300/20 bg-[#041d12] text-[#f5d076]">✨ Studio (6)</button>
                                <button type="button" onclick="setFrameGroup('real')" id="fgBtn-real" class="shrink-0 px-2.5 py-0.5 rounded-lg border border-slate-300/20 bg-[#041d12] text-slate-200">🎄 Realistis (8)</button>
                                <button type="button" onclick="setFrameGroup('pop')" id="fgBtn-pop" class="shrink-0 px-2.5 py-0.5 rounded-lg border border-slate-300/20 bg-[#041d12] text-slate-200">🎀 Pop Gemas (6)</button>
                            </div>
                        </div>
                        <div class="flex gap-2 overflow-x-auto hide-scrollbar py-1 px-0.5" id="frameStrip"></div>
                        <div class="grid grid-cols-3 gap-2 px-1 text-[10px] font-bold text-slate-200">
                            <label class="flex items-center gap-1.5"><span>Zoom</span><input type="range" id="ctrlZoom" min="1" max="2.2" step="0.05" value="1" oninput="updateEditor()" class="w-full accent-amber-400"></label>
                            <label class="flex items-center gap-1.5"><span>X</span><input type="range" id="ctrlOffsetX" min="-50" max="50" step="1" value="0" oninput="updateEditor()" class="w-full accent-amber-400"></label>
                            <label class="flex items-center gap-1.5"><span>Y</span><input type="range" id="ctrlOffsetY" min="-50" max="50" step="1" value="0" oninput="updateEditor()" class="w-full accent-amber-400"></label>
                        </div>
                    </div>

                    {{-- DOCK PANEL 2: FILTER (1-ROW COMPACT) --}}
                    <div id="dock-filter" class="dock-panel hidden space-y-1.5">
                        <div class="flex gap-1.5 overflow-x-auto hide-scrollbar pb-0.5" id="filterStrip"></div>
                        <div class="flex items-center gap-2 px-1 text-[10px] font-bold text-slate-200">
                            <span class="shrink-0"><i class="fas fa-sun text-[#f5d076] mr-1"></i>Cahaya</span>
                            <input type="range" id="ctrlBrightness" min="80" max="130" step="2" value="100" oninput="updateEditor()" class="w-full accent-amber-400">
                        </div>
                    </div>

                    {{-- DOCK PANEL 3: EFFECT & STIKER (1-ROW COMPACT) --}}
                    <div id="dock-effect" class="dock-panel hidden space-y-1.5">
                        <div class="flex gap-1.5 overflow-x-auto hide-scrollbar pb-0.5" id="effectStrip"></div>
                        <div class="flex gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                            <button type="button" onclick="toggleOpt('sticker_star')" id="opt-sticker_star" class="shrink-0 px-2.5 py-1 rounded-lg border border-slate-300/20 text-[10px] font-bold bg-[#041d12] text-slate-200">⭐ Bintang</button>
                            <button type="button" onclick="toggleOpt('sticker_tree')" id="opt-sticker_tree" class="shrink-0 px-2.5 py-1 rounded-lg border border-slate-300/20 text-[10px] font-bold bg-[#041d12] text-slate-200">🎄 Pohon</button>
                            <button type="button" onclick="toggleOpt('sticker_santa')" id="opt-sticker_santa" class="shrink-0 px-2.5 py-1 rounded-lg border border-slate-300/20 text-[10px] font-bold bg-[#041d12] text-slate-200">🎅 Santa</button>
                            <button type="button" onclick="toggleOpt('show_unit_badge')" id="opt-show_unit_badge" class="shrink-0 px-2.5 py-1 rounded-lg border border-slate-300/20 text-[10px] font-bold chip-active">🏫 Badge Unit</button>
                        </div>
                    </div>

                    {{-- DOCK PANEL 4: TEKS & UCAPAN NATAL (COMPACT) --}}
                    <div id="dock-teks" class="dock-panel hidden space-y-2">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                            <input type="text" id="ctrlOverlayText" maxlength="70" value="Selamat Hari Natal 2026" oninput="updateEditor()"
                                   placeholder="Teks judul pada foto..."
                                   class="royal-input w-full px-3 py-1.5 rounded-xl text-xs font-bold">
                            <div class="grid grid-cols-3 gap-1">
                                <select id="ctrlFont" onchange="updateEditor()" class="royal-input px-1.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <option value="Plus Jakarta Sans">Modern</option>
                                    <option value="Playfair Display">Serif</option>
                                    <option value="Dancing Script">Script</option>
                                    <option value="Cinzel">Royal</option>
                                </select>
                                <select id="ctrlTextStyle" onchange="updateEditor()" class="royal-input px-1.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <option value="gold_glass">Emas Glass</option>
                                    <option value="white_glass">Putih Glass</option>
                                    <option value="red_gold">Pita Merah</option>
                                    <option value="gold_clean">Emas Polos</option>
                                    <option value="white_clean">Putih Polos</option>
                                </select>
                                <select id="ctrlTextPosSelect" onchange="setTextPos(this.value)" class="royal-input px-1.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <option value="bottom" selected>Bawah</option>
                                    <option value="center">Tengah</option>
                                    <option value="top">Atas</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 text-[10px] font-bold text-slate-200 px-0.5">
                            <span class="shrink-0">Ukuran</span>
                            <input type="range" id="ctrlFontSize" min="36" max="76" step="2" value="54" oninput="updateEditor()" class="w-full accent-amber-400">
                        </div>

                        <textarea id="ctrlGreeting" rows="2" maxlength="500" oninput="updateEditor()"
                                  placeholder="Tulis Ucapan Selamat Natal terbaikmu (ikut Doorprize Ucapan Terbaik!)..."
                                  class="royal-input w-full px-3 py-2 rounded-xl text-xs"></textarea>

                        {{-- Quick Greeting Ideas --}}
                        <div class="flex gap-1 overflow-x-auto hide-scrollbar pb-0.5">
                            @foreach([
                                '✨ Damai Natal' => 'Selamat Hari Natal 2026! Kiranya damai sejahtera, sukacita, dan kasih Kristus menyertai Keluarga Besar Yayasan Perguruan Pembda Nias.',
                                '💐 Untuk Guru' => 'Selamat Natal 2026 untuk Bapak/Ibu Guru tercinta & seluruh teman-teman Pembda! Terima kasih atas kasih dan bimbingannya.',
                                '🚀 Harapan 2027' => 'Merry Christmas 2026! Semoga terang Natal membawa semangat baru dan prestasi gemilang di tahun 2027.',
                                '🎉 Santai & Seru' => 'Selamat Natal gengs Pembda! Semoga makin kompak, makin berprestasi, dan penuh sukacita!',
                            ] as $ideaTitle => $ideaText)
                                <button type="button" onclick="applyGreetingIdea(@js($ideaText))"
                                        class="shrink-0 px-2.5 py-1 rounded-lg bg-[#082d1c] hover:bg-[#0c422a] border border-[#d4af37]/35 text-[10px] font-bold text-[#f5d076]">
                                    {{ $ideaTitle }}
                                </button>
                            @endforeach
                        </div>

                        {{-- Pose Challenge --}}
                        <div class="flex gap-1 overflow-x-auto hide-scrollbar pb-0.5">
                            @foreach(['Selfie Ceria', '✌️ Peace Gemas', '🫶 Finger Heart', '🦌 Pose Tanduk', 'Kompak Sekelas', 'Bareng Wali Kelas', 'OOTD Natal', 'Pose Kreatif'] as $pose)
                                <button type="button" onclick="setPose(@js($pose))" data-pose="{{ $pose }}"
                                        class="pose-btn shrink-0 px-2 py-0.5 rounded-lg border border-slate-300/20 bg-[#041d12] text-[10px] font-bold text-slate-200">
                                    {{ $pose }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- DOCK PANEL 5: TAG ANGGOTA GRUP (CRUD) --}}
                    <div id="dock-grup" class="dock-panel hidden space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-emerald-200"><i class="fas fa-check-circle text-[#f5d076] mr-1"></i>Yang ditandai otomatis HADIR:</span>
                            <div class="flex bg-[#03150d] rounded-lg p-0.5 border border-slate-300/20 text-[10px] font-bold">
                                <button type="button" onclick="setCheckinMode('mandiri')" id="modeBtn-mandiri" class="px-2 py-0.5 rounded chip-active">Mandiri</button>
                                <button type="button" onclick="setCheckinMode('grup')" id="modeBtn-grup" class="px-2 py-0.5 rounded text-slate-200">Grup</button>
                            </div>
                        </div>
                        <div id="selectedMembersBox" class="flex flex-wrap gap-1 min-h-[32px] p-1.5 rounded-xl bg-[#03150d] border border-slate-300/20"></div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select id="searchMemberType" onchange="triggerMemberSearch()" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                                <option value="student">Siswa</option>
                                <option value="employee">Guru/Pegawai</option>
                            </select>
                            <select id="searchSchoolId" onchange="triggerMemberSearch()" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                                <option value="">Semua Unit</option>
                                @foreach($schools as $sch)
                                    <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="text" id="searchMemberQuery" oninput="debouncedMemberSearch()"
                               placeholder="Ketik nama teman / kelas / NIS / nama guru..."
                               class="royal-input w-full px-3 py-2 rounded-xl text-xs">
                        <div id="searchResultsBox" class="hidden max-h-40 overflow-y-auto rounded-xl bg-[#03150d] border border-[#d4af37]/35 divide-y divide-emerald-800/60"></div>
                    </div>

                    {{-- ALWAYS-ACCESSIBLE LAUNCH BUTTON --}}
                    <div class="pt-1">
                        <button type="button" id="launchBtn" onclick="launchNatalPhoto()"
                                class="w-full py-3 px-4 rounded-xl christmas-btn text-white font-black text-xs sm:text-sm tracking-wide flex items-center justify-center gap-2 disabled:opacity-50">
                            <i class="fas fa-rocket text-[#fef08a]"></i>
                            <span id="launchBtnText">{{ !empty($isEventDay) ? 'LAUNCH FOTO & ABSEN HADIR' : 'LAUNCH FOTO UJI COBA (GALERI)' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- TAB 2: KARTU NATAL SAYA & SHARE (WA / FB / IG / TIKTOK)           --}}
        {{-- ================================================================= --}}
        <section id="tab-kartu" class="hidden space-y-3.5">
            <div id="myCardEmpty" class="{{ $myCheckin ? 'hidden' : '' }} glass-card rounded-3xl p-8 text-center space-y-3.5">
                <div class="relative flex items-center justify-center">
                    <div class="absolute w-28 h-28 rounded-full bg-gradient-to-tr from-rose-600/20 via-[#f5d076]/20 to-emerald-500/20 blur-xl pointer-events-none"></div>
                    <img src="{{ asset('images/natal/3d-gift-seal.png?v=1') }}" alt="Kartu Natal 3D" class="w-28 h-28 object-contain float-3d relative z-10">
                </div>
                <h3 class="font-royal text-base font-black text-[#f5d076]">Belum Ada Kartu Natal</h3>
                <p class="text-xs text-emerald-100/85 max-w-xs mx-auto">Ambil foto &amp; hias di tab <strong>Snap Hadir</strong> untuk mencatat kehadiran dan membuat Kartu Natalmu.</p>
                <button type="button" onclick="switchTab('studio')" class="christmas-btn px-5 py-2.5 rounded-xl text-xs font-extrabold text-white inline-flex items-center gap-2">
                    <i class="fas fa-camera text-[#fef08a]"></i><span>Buka Snap Hadir</span>
                </button>
            </div>

            <div id="myCardContent" class="{{ $myCheckin ? '' : 'hidden' }} space-y-3">
                <div class="glass-card rounded-3xl p-4 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        @if(!empty($isEventDay))
                            <span class="px-3 py-1 rounded-full bg-emerald-800/80 border border-emerald-400/45 text-emerald-100 text-xs font-extrabold inline-flex items-center gap-1.5">
                                <i class="fas fa-check-circle text-[#f5d076]"></i> Tercatat Hadir di PembdaHUB
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full bg-rose-900/75 border border-[#f5d076]/50 text-[#fef08a] text-[11px] font-extrabold inline-flex items-center gap-1.5">
                                <i class="fas fa-flask"></i> Mode Uji Coba (Pra-Acara)
                            </span>
                        @endif
                        <span id="myCardTime" class="text-[11px] font-bold text-slate-200">
                            {{ $myCheckin?->checked_in_at?->format('H:i') }} WIB
                        </span>
                    </div>

                    <div id="myCardsSwitcher" class="hidden flex flex-wrap gap-1.5 pb-1"></div>

                    <div class="relative mx-auto rounded-2xl overflow-hidden shadow-2xl border border-[#d4af37]/45 bg-[#020d08]" style="max-width: 360px;">
                        <img id="myCardImg" src="{{ $myCheckin?->rendered_photo_url }}" alt="Kartu Natal Saya" class="w-full h-auto block">
                    </div>

                    <div class="bg-[#041d12] rounded-2xl p-3 border border-slate-300/20 space-y-2">
                        <p id="myCardGreeting" class="text-xs sm:text-sm text-[#fef3c7] italic font-medium">"{{ $myCheckin?->greeting_message }}"</p>
                        <div id="myCardMembers" class="flex flex-wrap gap-1 pt-1">
                            @if($myCheckin)
                                @foreach($myCheckin->members as $m)
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-900/65 border border-slate-300/20 text-[10px] font-bold text-slate-100">{{ $m->member_name }}</span>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    <div class="space-y-2">
                        <button type="button" onclick="shareMyCard()"
                                class="w-full py-3.5 px-4 rounded-2xl gold-gradient font-black text-sm flex items-center justify-center gap-2 shadow-lg">
                            <i class="fas fa-share-nodes text-base"></i><span>Bagikan ke WA / IG / FB / TikTok</span>
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="downloadMyCard()" class="py-2.5 px-3 rounded-xl bg-[#072919] hover:bg-[#0c3f27] border border-slate-300/30 text-xs font-extrabold text-slate-100 flex items-center justify-center gap-1.5 transition">
                                <i class="fas fa-download text-[#f5d076]"></i><span>Simpan HD</span>
                            </button>
                            <button type="button" onclick="copyShareCaption()" class="py-2.5 px-3 rounded-xl bg-[#072919] hover:bg-[#0c3f27] border border-slate-300/30 text-xs font-extrabold text-slate-100 flex items-center justify-center gap-1.5 transition">
                                <i class="fas fa-copy text-[#f5d076]"></i><span>Salin Caption</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-[#d4af37]/25">
                        <button type="button" id="myCardEditBtn" onclick="editMyCard()" class="py-2 px-2 rounded-xl bg-[#0a3622] border border-[#d4af37]/45 text-[#f5d076] text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i class="fas fa-pen"></i><span>Edit Ulang</span>
                        </button>
                        <button type="button" id="myCardAltModeBtn"
                                onclick="{{ $myCheckin?->checkin_type === 'grup' ? 'startNewSoloPhoto()' : 'startNewGroupPhoto()' }}"
                                class="py-2 px-2 rounded-xl bg-slate-200/15 border border-slate-300/35 text-slate-100 text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i id="myCardAltModeIcon" class="fas {{ $myCheckin?->checkin_type === 'grup' ? 'fa-user' : 'fa-users' }} text-[#f5d076]"></i>
                            <span id="myCardAltModeLabel">{{ $myCheckin?->checkin_type === 'grup' ? 'Foto Mandiri' : 'Foto Grup' }}</span>
                        </button>
                        <button type="button" id="myCardDeleteBtn" onclick="deleteMyCard()" class="py-2 px-2 rounded-xl bg-rose-950/85 border border-rose-500/45 text-rose-200 text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i class="fas fa-trash"></i><span>Hapus</span>
                        </button>
                    </div>

                    {{-- BORROWED PHONE SWITCHER ON CARD TAB --}}
                    <div class="rounded-2xl p-2.5 bg-[#041d12]/90 border border-emerald-400/25 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10px] text-emerald-100/85 font-semibold">
                            🤝 Teman pinjam HP ini atau ingin ganti ke kartu Anda?
                        </span>
                        <button type="button" onclick="resetGuestIdentity(); switchTab('studio');"
                                class="px-3 py-1.5 rounded-xl bg-[#0a3622] hover:bg-[#104d31] border border-[#f5d076]/45 text-[#f5d076] text-[10px] font-black inline-flex items-center gap-1.5">
                            <i class="fas fa-people-arrows"></i><span>Pinjam HP / Ganti Peserta</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- TAB 3: GALERI LIVE & UCAPAN NATAL (+ SEARCH & LOAD MORE 1500+)    --}}
        {{-- ================================================================= --}}
        <section id="tab-galeri" class="hidden space-y-3">
            <div class="glass-card rounded-2xl p-3 space-y-2">
                <div class="relative">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-[#f5d076] text-xs"></i>
                    <input type="text" id="galSearch" oninput="debouncedGallerySearch()"
                           placeholder="Cari nama siswa, kelas, guru, atau ucapan..."
                           class="royal-input w-full pl-9 pr-3 py-2 rounded-xl text-xs">
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <select id="galSchool" onchange="refreshGallery(true)" class="royal-input flex-1 min-w-[115px] px-2 py-1.5 rounded-xl text-[11px] font-bold">
                        <option value="">Semua Unit</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                        @endforeach
                    </select>
                    <select id="galType" onchange="refreshGallery(true)" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                        <option value="">Pribadi &amp; Grup</option>
                        <option value="mandiri">Pribadi</option>
                        <option value="grup">Grup</option>
                    </select>
                    <select id="galRole" onchange="refreshGallery(true)" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                        <option value="">Siswa &amp; Guru</option>
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru/Staf</option>
                    </select>
                    <select id="galGender" onchange="refreshGallery(true)" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                        <option value="">Putra/Putri</option>
                        <option value="L">Pria / Putra</option>
                        <option value="P">Wanita / Putri</option>
                    </select>
                    <select id="galSort" onchange="refreshGallery(true)" class="royal-input px-2 py-1.5 rounded-xl text-[11px] font-bold">
                        <option value="latest">Terbaru</option>
                        <option value="popular">🎄🎅 Top Like Foto</option>
                        <option value="popular_greeting">🔔 Top Kata-Kata Terbaik</option>
                    </select>
                </div>
            </div>

            <div id="galleryGrid" class="columns-3 sm:columns-4 -mx-3 sm:mx-0" style="column-gap: 2px;">
                @forelse($gallery as $idx => $item)
                    @php
                        $thumbPayload = [
                            'id' => $item->id,
                            'rendered_photo_url' => $item->rendered_photo_url,
                            'checkin_type' => $item->checkin_type,
                            'participant_type' => $item->participant_type,
                            'participant_gender' => $item->participant_gender ?? null,
                            'members_count' => $item->members->count(),
                            'display_names' => $item->display_names,
                            'school_name' => $item->school?->name ?? 'Yayasan Perguruan Pembda',
                            'checked_in_at' => $item->checked_in_at?->format('H:i') . ' WIB',
                            'greeting_message' => $item->greeting_message,
                            'pose_tag' => $item->pose_tag ?: 'Natal Pembda 2026',
                            'likes_count' => (int) $item->likes_count,
                            'greeting_likes_count' => (int) ($item->greeting_likes_count ?? 0),
                            'liked' => in_array($item->id, $likedIds),
                            'greeting_liked' => in_array($item->id, $greetingLikedIds ?? []),
                            'winner_category_label' => $item->winner_category_label,
                            'member_names' => $item->members->pluck('member_name')->values()->all(),
                        ];
                    @endphp
                    <button type="button" onclick="openGalleryLightbox({{ $item->id }})"
                            data-gallery-item='@json($thumbPayload)'
                            class="gallery-thumb-card group relative block w-full mb-[2px] break-inside-avoid overflow-hidden text-left focus:outline-none">
                        <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" loading="lazy" class="w-full h-auto block group-hover:scale-[1.03] transition duration-200">
                        @if($item->checkin_type === 'grup')
                            <span class="absolute top-1 left-1 px-1 py-0.5 rounded bg-black/70 text-[9px] font-extrabold text-amber-300">
                                👥{{ $item->members->count() }}
                            </span>
                        @endif
                        @if($item->winner_category_label)
                            <span class="absolute top-1 right-1 px-1 py-0.5 rounded bg-amber-400 text-slate-950 text-[9px] font-black">🏆</span>
                        @endif
                        <div class="absolute inset-x-0 bottom-0 px-1.5 py-1 bg-gradient-to-t from-black/85 via-black/45 to-transparent flex items-center justify-between gap-1">
                            <span class="text-[9px] font-bold text-white truncate drop-shadow">{{ explode(' ', trim($item->display_names))[0] }}</span>
                            <span class="text-[9px] font-extrabold shrink-0 flex items-center gap-1 drop-shadow">
                                <span class="{{ $item->checkin_type === 'grup' ? 'text-rose-300' : 'text-emerald-300' }}">{{ $item->checkin_type === 'grup' ? '🎅' : '🎄' }}<span class="thumb-like-{{ $item->id }}">{{ $item->likes_count }}</span></span>
                                <span class="text-amber-300">🔔<span class="thumb-glike-{{ $item->id }}">{{ $item->greeting_likes_count ?? 0 }}</span></span>
                            </span>
                        </div>
                    </button>
                @empty
                    <div class="glass-card rounded-3xl p-8 text-center text-xs text-slate-300" style="column-span: all;">
                        Jadilah yang pertama meluncurkan Foto &amp; Ucapan Natal Keluarga Besar Pembda Nias!
                    </div>
                @endforelse
            </div>

            <div id="galleryLoadMoreWrap" class="{{ !empty($galleryHasMore) ? '' : 'hidden' }} text-center pt-1">
                <button type="button" id="galleryLoadMoreBtn" onclick="loadMoreGallery()"
                        class="px-5 py-2 rounded-2xl bg-[#082d1c] hover:bg-[#0d422a] border border-[#d4af37]/50 text-[#f5d076] text-xs font-extrabold inline-flex items-center gap-2 transition">
                    <i class="fas fa-angles-down"></i><span>Muat Foto Lainnya</span>
                </button>
            </div>
        </section>
        @endif
    </main>

    {{-- FULL-VIEW LIGHTBOX MODAL FOR GALLERY THUMBNAILS --}}
    <div id="galleryLightbox" class="hidden fixed inset-0 z-50 bg-[#020c07]/95 backdrop-blur-md flex flex-col justify-between p-3 sm:p-5" onclick="if(event.target === this) closeGalleryLightbox()">
        <div class="max-w-2xl w-full mx-auto flex items-center justify-between gap-2 text-white">
            <div class="min-w-0">
                <div id="lbNames" class="font-royal text-sm font-black text-[#f5d076] truncate"></div>
                <div id="lbMeta" class="text-[11px] text-emerald-100/80 truncate"></div>
            </div>
            <button type="button" onclick="closeGalleryLightbox()" class="w-9 h-9 rounded-full bg-[#082d1c] hover:bg-rose-800 border border-slate-300/25 text-white flex items-center justify-center shrink-0">
                <i class="fas fa-xmark text-base"></i>
            </button>
        </div>

        <div class="relative flex-1 my-2 flex items-center justify-center max-w-3xl w-full mx-auto min-h-0">
            <button type="button" onclick="stepLightbox(-1)" class="photobox-arrow absolute left-1 sm:left-2 top-1/2 -translate-y-1/2 z-20" aria-label="Foto Sebelumnya">
                <i class="fas fa-chevron-left text-sm"></i>
            </button>
            <img id="lbImage" src="" alt="Foto Natal Utuh" class="max-h-[64vh] max-w-full w-auto h-auto object-contain rounded-2xl border border-[#d4af37]/45 shadow-2xl bg-[#020d08]">
            <button type="button" onclick="stepLightbox(1)" class="photobox-arrow absolute right-1 sm:right-2 top-1/2 -translate-y-1/2 z-20" aria-label="Foto Berikutnya">
                <i class="fas fa-chevron-right text-sm"></i>
            </button>
        </div>

        <div class="max-w-2xl w-full mx-auto glass-card rounded-2xl p-3 space-y-2">
            <p id="lbGreeting" class="text-xs sm:text-sm text-[#fef3c7] italic leading-relaxed"></p>
            <div id="lbMembers" class="flex flex-wrap gap-1"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#d4af37]/25">
                <span id="lbPose" class="text-[11px] font-bold text-emerald-100/85"></span>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="lbLikeBtn" onclick="likeFromLightbox('photo')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-950/75 text-emerald-100 border border-emerald-400/45 flex items-center gap-1.5 transition active:scale-95">
                        <span id="lbLikeIconLabel">🎄 Like Foto Mandiri</span>
                        <span id="lbLikeCount" class="px-1.5 py-0.2 rounded bg-black/35">0</span>
                    </button>
                    <button type="button" id="lbGreetingLikeBtn" onclick="likeFromLightbox('greeting')"
                            class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-[#0a3622] text-[#f5d076] border border-[#d4af37]/45 flex items-center gap-1.5 transition active:scale-95">
                        <span>🔔 Like Kata-Kata Terbaik</span>
                        <span id="lbGreetingLikeCount" class="px-1.5 py-0.2 rounded bg-black/35">0</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Verifikasi Identitas (untuk menimpa foto Mandiri yang sudah ada tanpa login) --}}
    <div id="identityVerifyModal" class="hidden fixed inset-0 z-[130] bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-3xl bg-[#051a11] border border-[#f5d076]/55 shadow-2xl p-5 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#f5d076]/15 border border-[#f5d076]/45 flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt text-[#f5d076]"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-[#fef08a]">Verifikasi Identitas</h3>
                    <p id="identityVerifyMsg" class="text-xs text-emerald-100/85 mt-1 leading-relaxed">
                        Untuk mengganti foto Mandiri yang sudah ada tanpa login, masukkan tanggal lahir atau 4+ digit terakhir NIS / NISN / NIP Anda.
                    </p>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="identityVerifyInput" class="block text-[11px] font-bold text-[#f5d076]">
                    Tanggal Lahir (contoh: 2009-12-25 atau 25122009) / 4+ Digit Terakhir NISN / NIP
                </label>
                <input id="identityVerifyInput" type="text" autocomplete="off" inputmode="text"
                       placeholder="Misal: 25122009 atau 4821"
                       onkeydown="if (event.key === 'Enter') { event.preventDefault(); submitIdentityVerification(); }"
                       class="w-full rounded-xl bg-black/45 border border-[#d4af37]/45 px-3.5 py-2.5 text-sm font-bold text-white placeholder-slate-400 focus:outline-none focus:border-[#f5d076]">
                <p id="identityVerifyError" class="hidden text-[11px] font-bold text-rose-300"></p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeIdentityVerifyModal()"
                        class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-slate-200 transition">
                    Batal
                </button>
                <button type="button" id="identityVerifySubmitBtn" onclick="submitIdentityVerification()"
                        class="px-4 py-2 rounded-xl btn-christmas-gold text-xs font-extrabold inline-flex items-center gap-1.5">
                    <i class="fas fa-check"></i> Verifikasi & Simpan
                </button>
            </div>
        </div>
    </div>

    @php
        $ownedCheckinIds = session('natal_owned_checkin_ids', []);
        $authCheck = auth()->check();
        $myCheckinsCollection = isset($myCheckins)
            ? $myCheckins
            : ($myCheckin ? collect([$myCheckin]) : collect());
        $myCheckinsPayload = $myCheckinsCollection->map(function ($c) use ($ownedCheckinIds, $authCheck) {
            return [
                'id' => $c->id,
                'checkin_type' => $c->checkin_type,
                'rendered_photo_url' => $c->rendered_photo_url,
                'raw_photo_url' => $c->raw_photo_url,
                'frame_style' => $c->frame_style,
                'filter_style' => $c->filter_style,
                'pose_tag' => $c->pose_tag,
                'editor_config' => $c->editor_config ?? [],
                'greeting_message' => $c->greeting_message,
                'can_manage' => $authCheck || in_array($c->id, $ownedCheckinIds, true),
                'display_names' => $c->display_names,
                'school_name' => $c->school?->name ?? 'Yayasan Perguruan Pembda',
                'checked_in_at' => $c->checked_in_at?->format('H:i') . ' WIB',
                'members' => $c->members->map(fn($m) => [
                    'type' => $m->member_type,
                    'id' => $m->member_type === 'student' ? $m->student_id : $m->employee_id,
                    'name' => $m->member_name,
                    'label' => $m->member_label,
                    'school_id' => $m->school_id,
                ])->values(),
            ];
        })->values();
    @endphp

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const LOGO_URL = @js(asset('images/logo-yayasan.png'));
        const CURRENT_PARTICIPANT = @js($currentParticipant);
        const IS_EVENT_DAY = @js(!empty($isEventDay));
        const DEFAULT_LAUNCH_TEXT = IS_EVENT_DAY ? 'LAUNCH FOTO & ABSEN HADIR' : 'LAUNCH FOTO UJI COBA (GALERI)';
        const INITIAL_TAB = @js($initialTab);
        const INITIAL_MODE = @js($initialMode);
        const ROUTES = {
            search: @js(route('natal.api.search-members')),
            participantStatus: @js(route('natal.api.participant-status')),
            launch: @js(route('natal.checkin.launch')),
            updateBase: @js(url('/natal/checkin')),
            deleteBase: @js(url('/natal/checkin')),
            likeBase: @js(url('/natal/like')),
            gallery: @js(route('natal.api.gallery')),
        };

        // ====== UPGRADED STUDIO-GRADE CATALOG: 6 STUDIO + 8 REALISTIS + 6 POP GEMAS (+ POLOS), 17 FILTERS, 12 EFFECTS ======
        const FRAME_BASE_URL = @js(asset('images/natal_frames'));
        const FRAME_ASSET_VER = '20261215u1';
        const FRAMES = [
            { id: 'none',                       group: 'all',    label: '📷 Polos',                  short: 'Polos',        img: null, thumb: null },
            // 6 Gaya Studio & Polaroid Paling Favorit (Instagrammable + Editorial Mewah)
            { id: 'studio_royal_polaroid',      group: 'studio', label: '📸 Royal Polaroid Emas',    short: 'Polaroid',     img: 'studio_royal_polaroid.webp', thumb: 'studio_royal_polaroid.webp' },
            { id: 'studio_vogue_editorial',     group: 'studio', label: '📖 Majalah Vogue Natal',    short: 'Majalah',      img: null,                         thumb: 'studio_vogue_editorial.webp' },
            { id: 'studio_frosted_glass',       group: 'studio', label: '❄️ Kaca Es & Perak',        short: 'Kaca Es',      img: 'studio_frosted_glass.webp',  thumb: 'studio_frosted_glass.webp' },
            { id: 'studio_kodak_film',          group: 'studio', label: '🎞️ Film Strip 2026',        short: 'Film 2026',    img: null,                         thumb: 'studio_kodak_film.webp' },
            { id: 'studio_emerald_gala',        group: 'studio', label: '👑 Gala Emas Pembda',       short: 'Gala Emas',    img: 'studio_emerald_gala.webp',   thumb: 'studio_emerald_gala.webp' },
            { id: 'studio_neon_stage',          group: 'studio', label: '⚡ Neon Stage Glow',        short: 'Neon Stage',   img: 'studio_neon_stage.webp',     thumb: 'studio_neon_stage.webp' },
            // 8 Model Realistis Mewah (Botanical + Ornamen 3D + Bingkai Emas Art-Deco + Bokeh)
            { id: 'real_03_golden_baubles',     group: 'real',   label: '🎄 Ornamen Emas & Ruby',    short: 'Emas Ruby',    img: 'real_03_golden_baubles.webp',     thumb: 'real_03_golden_baubles.webp' },
            { id: 'real_04_garland_arch',       group: 'real',   label: '🌿 Lengkung Cemara Lonceng',short: 'Lengkung',     img: 'real_04_garland_arch.webp',       thumb: 'real_04_garland_arch.webp' },
            { id: 'real_05_velvet_bow_holly',   group: 'real',   label: '🎀 Pita Beludru & Holly',   short: 'Pita Beludru', img: 'real_05_velvet_bow_holly.webp',   thumb: 'real_05_velvet_bow_holly.webp' },
            { id: 'real_08_winter_roses',       group: 'real',   label: '🤍 Mawar Putih & Pinus',    short: 'Mawar Putih',  img: 'real_08_winter_roses.webp',       thumb: 'real_08_winter_roses.webp' },
            { id: 'real_01_fairy_lights',       group: 'real',   label: '✨ Lampu Peri & Bokeh',     short: 'Lampu Bokeh',  img: 'real_01_fairy_lights.webp',       thumb: 'real_01_fairy_lights.webp' },
            { id: 'real_06_crystal_winter',     group: 'real',   label: '❄️ Kristal Eucalyptus',     short: 'Kristal',      img: 'real_06_crystal_winter.webp',     thumb: 'real_06_crystal_winter.webp' },
            { id: 'real_02_poinsettia_corners', group: 'real',   label: '🌺 Poinsettia 2 Sudut',     short: 'Poinsettia',   img: 'real_02_poinsettia_corners.webp', thumb: 'real_02_poinsettia_corners.webp' },
            { id: 'real_10_gold_stars_pine',    group: 'real',   label: '⭐ Bintang Emas & Pinus',   short: 'Bintang Emas', img: 'real_10_gold_stars_pine.webp',    thumb: 'real_10_gold_stars_pine.webp' },
            // 6 Model Pop & Gemas Kekinian (Glossy 3D & Korean Photobooth)
            { id: 'pop_01_korean_booth',        group: 'pop',    label: '🤍 Korean Self-Studio',     short: 'Korean Booth', img: 'pop_01_korean_booth.webp',    thumb: 'pop_01_korean_booth.webp' },
            { id: 'pop_04_y2k_coquette',        group: 'pop',    label: '🎀 Y2K Pita Coquette',      short: 'Y2K Pita',     img: 'pop_04_y2k_coquette.webp',    thumb: 'pop_04_y2k_coquette.webp' },
            { id: 'pop_02_santa_plush',         group: 'pop',    label: '🎅 Santa & Kado 3D',        short: 'Santa 3D',     img: 'pop_02_santa_plush.webp',     thumb: 'pop_02_santa_plush.webp' },
            { id: 'pop_03_reindeer_sparkle',    group: 'pop',    label: '🦌 Bokeh Hangat Natal',     short: 'Bokeh Hangat', img: 'pop_03_reindeer_sparkle.webp',thumb: 'pop_03_reindeer_sparkle.webp' },
            { id: 'pop_05_gingerbread_cafe',    group: 'pop',    label: '🍪 Cozy Cafe Natal',        short: 'Cozy Cafe',    img: 'pop_05_gingerbread_cafe.webp',thumb: 'pop_05_gingerbread_cafe.webp' },
            { id: 'pop_06_angelic_halo',        group: 'pop',    label: '🕊️ Angelic Aura Halo',      short: 'Angelic',      img: 'pop_06_angelic_halo.webp',    thumb: 'pop_06_angelic_halo.webp' },
        ];
        const LEGACY_FRAME_ALIAS = {
            retro_polaroid: 'studio_royal_polaroid',
            magazine_cover: 'studio_vogue_editorial',
            minimal_classic: 'studio_emerald_gala',
            pop_01_santa_beanie: 'pop_02_santa_plush',
            pop_02_rudolph_antlers: 'pop_03_reindeer_sparkle',
            pop_03_kawaii_snowman: 'pop_01_korean_booth',
            pop_04_instax_y2k: 'pop_01_korean_booth',
            pop_05_gingerbread_sweet: 'pop_05_gingerbread_cafe',
            pop_06_neon_christmas: 'studio_neon_stage',
            pop_07_angel_halo: 'pop_06_angelic_halo',
            pop_08_comic_party: 'pop_04_y2k_coquette',
            real_07_candy_bells: 'pop_05_gingerbread_cafe',
            real_09_poinsettia_4corner: 'real_02_poinsettia_corners',
            vec_01_botanical_poinsettia: 'real_02_poinsettia_corners',
            vec_02_golden_hanging_stars: 'real_03_golden_baubles',
            vec_03_holly_ribbon_corners: 'real_05_velvet_bow_holly',
            vec_04_nordic_snowflakes: 'studio_frosted_glass',
            vec_05_fairy_lights_swirl: 'real_01_fairy_lights',
            vec_06_pine_cone_garland: 'real_04_garland_arch',
            vec_07_bethlehem_celestial: 'pop_06_angelic_halo',
            vec_08_candy_peppermint: 'pop_05_gingerbread_cafe',
            vec_09_art_deco_natal: 'studio_emerald_gala',
            vec_10_pembda_festive_crest: 'studio_emerald_gala',
        };
        function normalizeFrameId(frameId) {
            if (!frameId) return 'real_03_golden_baubles';
            const mapped = LEGACY_FRAME_ALIAS[frameId] || frameId;
            return FRAMES.some(x => x.id === mapped) ? mapped : 'real_03_golden_baubles';
        }
        let activeFrameGroup = 'all';
        const frameImgCache = {};

        function getRatioFolder(r = editorState.ratio) {
            return r === '16:9' ? '16x9' : (r === '1:1' ? '1x1' : '9x16');
        }

        function getFilteredFrames() {
            if (activeFrameGroup === 'all') return FRAMES;
            return FRAMES.filter(x => x.id === 'none' || x.group === activeFrameGroup);
        }

        function setFrameGroup(grp) {
            activeFrameGroup = grp;
            ['all', 'studio', 'real', 'pop'].forEach(g => {
                const b = document.getElementById('fgBtn-' + g);
                if (b) {
                    b.className = 'shrink-0 px-2.5 py-0.5 rounded-lg border border-slate-300/20 ' +
                        (g === grp ? 'chip-active' : (g === 'studio' ? 'bg-[#041d12] text-[#f5d076]' : 'bg-[#041d12] text-slate-200'));
                }
            });
            renderPresetStrips();
        }

        function getOrLoadFrameImage(frameId, ratio = editorState.ratio) {
            const def = FRAMES.find(x => x.id === normalizeFrameId(frameId));
            if (!def || !def.img) return null;
            const folder = getRatioFolder(ratio);
            const cacheKey = `${folder}:${def.id}`;
            if (frameImgCache[cacheKey]?.complete && frameImgCache[cacheKey].naturalWidth > 0) {
                return frameImgCache[cacheKey];
            }
            if (!frameImgCache[cacheKey]) {
                const im = new Image();
                im.crossOrigin = 'anonymous';
                im.onload = () => { if (rawImageObj) renderCanvas(); };
                im.src = `${FRAME_BASE_URL}/${folder}/${def.img}?v=${FRAME_ASSET_VER}`;
                frameImgCache[cacheKey] = im;
            }
            return null;
        }

        const FILTERS = [
            { id: 'beauty_soft',     label: '✨ Beauty Glow' },
            { id: 'golden_natal',    label: '🌟 Golden Studio' },
            { id: 'clean_hd',        label: '💎 Clean Bright' },
            { id: 'original',        label: 'Original' },
            { id: 'bright_cheerful', label: '☀️ Bright Cheerful' },
            { id: 'warm_glow',       label: '🔥 Warm Glow' },
            { id: 'festive_crisp',   label: '🎄 Festive Crisp' },
            { id: 'snowy_soft',      label: '❄️ Snowy Soft' },
            { id: 'golden_hour',     label: '🌅 Golden Hour' },
            { id: 'candlelight',     label: '🕯️ Candlelight' },
            { id: 'crystal_clear',   label: '💠 Crystal HD' },
            { id: 'ruby_pop',        label: '❤️ Ruby Pop' },
            { id: 'rose_dream',      label: '🌸 Rose Dream' },
            { id: 'pine_matte',      label: '🌲 Pine Matte' },
            { id: 'cinema_dramatic', label: '🎬 Cinema' },
            { id: 'vintage_film',    label: '🎞️ Vintage' },
            { id: 'bw_classic',      label: '🖤 B&W Classic' },
        ];

        const EFFECTS = [
            { id: 'snow_bokeh',     label: '❄️✨ Salju + Bokeh',  snow: true,  bokeh: true,  vignette: false, extra: null },
            { id: 'twinkle_stars',  label: '💫 Bintang Berkilau', snow: false, bokeh: false, vignette: false, extra: 'stars' },
            { id: 'confetti_natal', label: '🎊 Konfeti Natal',    snow: false, bokeh: false, vignette: false, extra: 'confetti' },
            { id: 'top_bulbs',      label: '💡 Lampu Gantung',    snow: false, bokeh: true,  vignette: false, extra: 'bulbs' },
            { id: 'warm_flare',     label: '🌈 Cahaya Hangat',    snow: false, bokeh: true,  vignette: false, extra: 'flare' },
            { id: 'frost_stars',    label: '❄️💫 Frost + Bintang',snow: true,  bokeh: false, vignette: false, extra: 'stars' },
            { id: 'hearts_glow',    label: '❤️ Kilau Kasih',      snow: false, bokeh: true,  vignette: false, extra: 'hearts' },
            { id: 'snow_only',      label: '❄️ Salju Halus',      snow: true,  bokeh: false, vignette: false, extra: null },
            { id: 'bokeh_gold',     label: '✨ Bokeh Emas',       snow: false, bokeh: true,  vignette: false, extra: null },
            { id: 'warm_vig',       label: '🌟 Vignette Hangat',  snow: false, bokeh: true,  vignette: true,  extra: null },
            { id: 'all_magic',      label: '🎄 Full Magic',       snow: true,  bokeh: true,  vignette: true,  extra: 'stars' },
            { id: 'clean',          label: '🫧 Bersih',           snow: false, bokeh: false, vignette: false, extra: null },
        ];

        let myCheckinsList = @js($myCheckinsPayload);
        let myCheckin = myCheckinsList[0] || null;
        let pendingIdentityLaunch = false;
        let activeParticipant = CURRENT_PARTICIPANT;
        let pendingGuestCandidate = null;
        let lastGuestResults = [];
        let lastMemberSearchResults = [];
        let guestSearchTimer = null;
        let editingCheckinId = null;
        let rawImageObj = null;
        let rawImageDataUrl = null;
        let logoImgObj = null;
        let selectedMembers = [];
        let searchTimer = null;
        let activeDock = 'frame';

        const editorState = {
            ratio: '9:16',
            frame: 'real_03_golden_baubles',
            filter: 'beauty_soft',
            effect: 'snow_bokeh',
            pose: 'Selfie Ceria',
            checkinMode: INITIAL_MODE === 'grup' ? 'grup' : 'mandiri',
            textPos: 'bottom',
            opts: {
                snow: true,
                bokeh: true,
                vignette: false,
                sticker_star: false,
                sticker_tree: false,
                sticker_santa: false,
                show_unit_badge: true,
            }
        };

        (function preloadLogo() {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => { logoImgObj = img; if (rawImageObj) renderCanvas(); };
            img.src = LOGO_URL;
        })();

        (function initSnowBg() {
            const box = document.getElementById('snowBg');
            for (let i = 0; i < 14; i++) {
                const el = document.createElement('div');
                el.className = 'snowflake';
                el.textContent = ['✦', '•', '✧'][i % 3];
                el.style.color = i % 2 === 0 ? 'rgba(245, 208, 118, 0.35)' : 'rgba(226, 232, 240, 0.28)';
                el.style.left = Math.random() * 100 + '%';
                el.style.fontSize = (7 + Math.random() * 7) + 'px';
                el.style.animationDuration = (10 + Math.random() * 12) + 's';
                el.style.animationDelay = (-Math.random() * 10) + 's';
                box.appendChild(el);
            }
        })();

        document.addEventListener('DOMContentLoaded', () => {
            if (!document.getElementById('tab-studio')) return;
            renderPresetStrips();
            if (activeParticipant) {
                rememberDeviceParticipant(activeParticipant);
                selectedMembers = [activeParticipant];
                renderSelectedMembers();
            } else if (myCheckin?.members?.length === 1) {
                activeParticipant = myCheckin.members[0];
                rememberDeviceParticipant(activeParticipant);
                selectedMembers = [activeParticipant];
                renderSelectedMembers();
                syncActiveIdentityBar();
                document.getElementById('guestOnboardingCard')?.classList.add('hidden');
                document.getElementById('photoEmptyState')?.classList.remove('hidden');
            }
            renderDeviceParticipantHistory();
            syncActiveIdentityBar();
            updateMyCardUI();
            setCheckinMode(editorState.checkinMode);
            setPose(editorState.pose);
            setDock('frame');
            switchTab(INITIAL_TAB);
        });

        // ====== GUEST QR ONBOARDING ("CARI NAMA ANDA" WITHOUT LOGIN) ======
        function debouncedGuestSearch() {
            clearTimeout(guestSearchTimer);
            guestSearchTimer = setTimeout(triggerGuestSearch, 280);
        }

        function getFallbackAvatarUrl(name) {
            return `https://ui-avatars.com/api/?name=${encodeURIComponent(name || 'P')}&background=991b1b&color=fde047&bold=true&size=128`;
        }

        function resolveGuestAvatar(item) {
            const raw = item?.photo_url || '';
            if (!raw || raw.endsWith('default-avatar.svg')) {
                return getFallbackAvatarUrl(item?.name || 'P');
            }
            return raw;
        }

        async function triggerGuestSearch() {
            const q = document.getElementById('guestSearchQuery').value.trim();
            const type = document.getElementById('guestType').value;
            const schoolId = document.getElementById('guestSchoolId').value;
            const box = document.getElementById('guestSearchResults');
            if (q.length < 2 && !schoolId) {
                box.classList.add('hidden');
                return;
            }
            try {
                const res = await fetch(`${ROUTES.search}?${new URLSearchParams({ type, q, school_id: schoolId })}`);
                const data = await res.json();
                const items = data.items || [];
                lastGuestResults = items;
                box.innerHTML = items.length ? items.map((item, idx) => {
                    const thumbUrl = resolveGuestAvatar(item);
                    const fallbackUrl = getFallbackAvatarUrl(item.name);
                    return `
                    <button type="button" onclick="selectGuestCandidateByIndex(${idx})"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-amber-400/15 flex items-center justify-between gap-2.5 transition">
                        <div class="min-w-0 flex items-center gap-2.5">
                            <img src="${escapeHtml(thumbUrl)}" alt=""
                                 onerror="this.onerror=null;this.src='${escapeHtml(fallbackUrl)}'"
                                 class="w-9 h-9 rounded-xl object-cover border border-amber-400/35 bg-slate-800 shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-white truncate">${escapeHtml(item.name)}</div>
                                <div class="text-[10px] text-slate-400 truncate">${escapeHtml(item.label)}</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black shrink-0">Pilih</span>
                    </button>`;
                }).join('') : '<div class="p-3 text-xs text-slate-400 text-center">Nama tidak ditemukan. Coba ketik nama depan atau kelas Anda.</div>';
                box.classList.remove('hidden');
            } catch (e) {}
        }

        function selectGuestCandidateByIndex(idx) {
            const item = lastGuestResults[idx];
            if (item) selectGuestCandidate(item);
        }

        function selectGuestCandidate(item) {
            pendingGuestCandidate = item;
            const hasRealPhoto = Boolean(item.photo_url && !item.photo_url.endsWith('default-avatar.svg'));
            const fallbackUrl = getFallbackAvatarUrl(item.name);
            const photoEl = document.getElementById('guestConfirmPhoto');
            const badgeEl = document.getElementById('guestConfirmPhotoBadge');

            photoEl.onerror = () => {
                photoEl.onerror = null;
                photoEl.src = fallbackUrl;
                if (badgeEl) {
                    badgeEl.textContent = 'Avatar Inisial';
                    badgeEl.className = 'px-1.5 py-0.5 rounded bg-slate-700 text-slate-200 border border-white/15 text-[9px] font-bold';
                }
            };
            photoEl.src = hasRealPhoto ? item.photo_url : fallbackUrl;

            if (badgeEl) {
                if (hasRealPhoto) {
                    badgeEl.textContent = '📸 Foto Profil PembdaHUB';
                    badgeEl.className = 'px-1.5 py-0.5 rounded bg-emerald-500/25 text-emerald-200 border border-emerald-400/40 text-[9px] font-extrabold';
                } else {
                    badgeEl.textContent = 'Belum Ada Foto Profil';
                    badgeEl.className = 'px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200 border border-amber-400/35 text-[9px] font-bold';
                }
            }

            document.getElementById('guestConfirmName').textContent = item.name;
            document.getElementById('guestConfirmLabel').textContent = item.label;
            document.getElementById('guestSearchSection').classList.add('hidden');
            document.getElementById('guestConfirmBox').classList.remove('hidden');
        }

        function cancelGuestCandidate() {
            pendingGuestCandidate = null;
            document.getElementById('guestConfirmBox').classList.add('hidden');
            document.getElementById('guestSearchSection').classList.remove('hidden');
        }

        const DEVICE_PARTICIPANTS_KEY = 'natal_device_participants_' + @js($eventYear);

        function loadDeviceParticipantHistory() {
            try {
                const raw = localStorage.getItem(DEVICE_PARTICIPANTS_KEY);
                const list = raw ? JSON.parse(raw) : [];
                return Array.isArray(list) ? list : [];
            } catch (e) {
                return [];
            }
        }

        function rememberDeviceParticipant(p) {
            if (!p || !p.id || !p.type) return;
            try {
                const key = `${p.type}:${p.id}`;
                const list = loadDeviceParticipantHistory().filter(x => `${x.type}:${x.id}` !== key);
                list.unshift({
                    type: p.type,
                    id: Number(p.id),
                    name: p.name || 'Peserta',
                    label: p.label || '',
                    school_id: p.school_id || null,
                    school_name: p.school_name || '',
                    photo_url: p.photo_url || '',
                });
                localStorage.setItem(DEVICE_PARTICIPANTS_KEY, JSON.stringify(list.slice(0, 10)));
                renderDeviceParticipantHistory();
            } catch (e) {}
        }

        function clearDeviceParticipantHistory() {
            try { localStorage.removeItem(DEVICE_PARTICIPANTS_KEY); } catch (e) {}
            renderDeviceParticipantHistory();
        }

        function renderDeviceParticipantHistory() {
            const box = document.getElementById('deviceRecentParticipantsBox');
            const listEl = document.getElementById('deviceRecentParticipantsList');
            if (!box || !listEl) return;

            const list = loadDeviceParticipantHistory();
            if (!list.length) {
                box.classList.add('hidden');
                listEl.innerHTML = '';
                return;
            }

            box.classList.remove('hidden');
            listEl.innerHTML = list.map((p, idx) => {
                const firstName = (p.name || 'Peserta').trim().split(' ')[0];
                const avatar = resolveGuestAvatar(p);
                const fallback = getFallbackAvatarUrl(p.name);
                return `
                    <button type="button" onclick="selectRecentParticipantByIndex(${idx})"
                            title="${escapeHtml(p.name + (p.label ? ' • ' + p.label : ''))}"
                            class="px-2.5 py-1 rounded-xl bg-[#072919] hover:bg-[#0d422a] border border-[#d4af37]/45 text-white text-[10px] font-extrabold inline-flex items-center gap-1.5 transition">
                        <img src="${escapeHtml(avatar)}" alt=""
                             onerror="this.onerror=null;this.src='${escapeHtml(fallback)}'"
                             class="w-4 h-4 rounded-md object-cover bg-slate-800 shrink-0">
                        <span>${escapeHtml(firstName)}</span>
                    </button>
                `;
            }).join('');
        }

        function selectRecentParticipantByIndex(idx) {
            const list = loadDeviceParticipantHistory();
            const picked = list[idx];
            if (picked) {
                activateParticipantWithRecovery(picked, true);
            }
        }

        function syncActiveIdentityBar() {
            const bar = document.getElementById('activeIdentityBar');
            if (!bar) return;

            if (!activeParticipant) {
                bar.classList.add('hidden');
                return;
            }

            const activePhotoEl = document.getElementById('activeIdentityPhoto');
            if (activePhotoEl) {
                const fallbackUrl = getFallbackAvatarUrl(activeParticipant.name);
                activePhotoEl.onerror = () => { activePhotoEl.onerror = null; activePhotoEl.src = fallbackUrl; };
                activePhotoEl.src = resolveGuestAvatar(activeParticipant);
            }
            document.getElementById('activeIdentityName').textContent = activeParticipant.name || '';
            document.getElementById('activeIdentityLabel').textContent = activeParticipant.label || '';

            const isBorrowed = Boolean(
                CURRENT_PARTICIPANT &&
                (`${CURRENT_PARTICIPANT.type}:${CURRENT_PARTICIPANT.id}` !== `${activeParticipant.type}:${activeParticipant.id}`)
            );
            document.getElementById('borrowedPhoneBadge')?.classList.toggle('hidden', !isBorrowed);

            const restoreBtn = document.getElementById('restoreOwnerBtn');
            const restoreName = document.getElementById('restoreOwnerName');
            if (restoreBtn && restoreName) {
                restoreName.textContent = (CURRENT_PARTICIPANT?.name || 'Saya').trim().split(' ')[0];
                restoreBtn.classList.toggle('hidden', !isBorrowed);
            }

            bar.classList.remove('hidden');
        }

        function confirmGuestIdentity() {
            if (!pendingGuestCandidate) return;
            const picked = pendingGuestCandidate;
            pendingGuestCandidate = null;
            activateParticipantWithRecovery(picked, false);
        }

        async function activateParticipantWithRecovery(participant, isQuickSwitch = false) {
            if (!participant) return;
            activeParticipant = participant;
            rememberDeviceParticipant(activeParticipant);
            selectedMembers = [activeParticipant];
            renderSelectedMembers();
            syncActiveIdentityBar();

            document.getElementById('guestOnboardingCard').classList.add('hidden');
            document.getElementById('guestConfirmBox').classList.add('hidden');
            document.getElementById('guestSearchSection').classList.remove('hidden');
            document.getElementById('photoEmptyState').classList.remove('hidden');

            // Automatically recover existing Natal cards (Mandiri & Grup) for this participant
            myCheckinsList = [];
            myCheckin = null;
            updateMyCardUI();
            try {
                const params = new URLSearchParams({ type: activeParticipant.type, id: activeParticipant.id });
                const res = await fetch(`${ROUTES.participantStatus}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                const recoveredList = Array.isArray(data.checkins) && data.checkins.length
                    ? data.checkins
                    : (data.checkin ? [data.checkin] : []);
                if (data.found && recoveredList.length) {
                    myCheckinsList = recoveredList;
                    myCheckin = myCheckinsList[0];
                    updateMyCardUI();
                    const cardCountLabel = myCheckinsList.length > 1 ? `${myCheckinsList.length} Kartu Natal` : 'Kartu Natal';
                    showToast(`Selamat datang kembali, ${activeParticipant.name}! ${cardCountLabel} Anda dipulihkan.`);
                    if (isQuickSwitch) {
                        switchTab('kartu');
                    }
                    return;
                }
            } catch (e) {}

            showToast(`Selamat datang, ${activeParticipant.name}! Silakan ambil foto Natal Anda.`);
        }

        function restoreLoggedInParticipant() {
            if (!CURRENT_PARTICIPANT) return;
            activateParticipantWithRecovery(CURRENT_PARTICIPANT, false);
        }

        function resetGuestIdentity() {
            activeParticipant = null;
            pendingGuestCandidate = null;
            myCheckinsList = [];
            myCheckin = null;
            editingCheckinId = null;
            updateMyCardUI();
            wasLiveCameraOpen = false;
            stopLiveCameraStream();
            releasePhotoMemory();
            selectedMembers = [];
            renderSelectedMembers();
            renderDeviceParticipantHistory();
            document.getElementById('activeIdentityBar').classList.add('hidden');
            document.getElementById('liveCameraWrap').classList.add('hidden');
            document.getElementById('canvasPreviewWrap').classList.add('hidden');
            document.getElementById('photoEmptyState').classList.add('hidden');
            document.getElementById('guestConfirmBox').classList.add('hidden');
            document.getElementById('guestSearchSection').classList.remove('hidden');
            document.getElementById('guestSearchQuery').value = '';
            document.getElementById('guestSearchResults').classList.add('hidden');
            document.getElementById('guestOnboardingCard').classList.remove('hidden');
        }

        function renderPresetStrips() {
            const visibleFrames = getFilteredFrames();
            const currentId = normalizeFrameId(editorState.frame);
            const stripEl = document.getElementById('frameStrip');
            stripEl.innerHTML = visibleFrames.map(f => {
                const isSelected = currentId === f.id;
                const thumbHtml = f.thumb
                    ? `<img src="${FRAME_BASE_URL}/thumbs/${f.thumb}?v=${FRAME_ASSET_VER}" alt="${escapeHtml(f.short || f.label)}" loading="lazy" class="w-full h-[64px] rounded-lg object-cover border border-white/15 bg-[#062417]">`
                    : `<div class="w-full h-[64px] rounded-lg border border-dashed border-white/25 bg-[#062417] flex flex-col items-center justify-center text-lg"><span>📷</span><span class="text-[8px] font-bold text-slate-300 mt-0.5">Original</span></div>`;
                return `
                    <button type="button" onclick="setFrame('${f.id}')" data-frame="${f.id}"
                            class="frame-btn shrink-0 w-[60px] p-1 rounded-xl border text-center transition flex flex-col items-center gap-1 ${isSelected ? 'chip-active ring-2 ring-[#f5d076]' : 'border-white/15 bg-[#041d12] text-slate-100 hover:border-[#f5d076]/50'}">
                        ${thumbHtml}
                        <span class="w-full truncate text-[9px] font-extrabold leading-tight ${isSelected ? 'text-[#fef08a]' : 'text-slate-200'}">${escapeHtml(f.short || f.label)}</span>
                    </button>
                `;
            }).join('');

            const activeBtn = stripEl.querySelector(`[data-frame="${currentId}"]`);
            if (activeBtn) {
                activeBtn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }

            document.getElementById('filterStrip').innerHTML = FILTERS.map(f => `
                <button type="button" onclick="setFilter('${f.id}')" data-filter="${f.id}"
                        class="filter-btn shrink-0 px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition ${editorState.filter === f.id ? 'chip-active' : 'border-slate-300/20 bg-[#041d12] text-slate-100'}">
                    ${f.label}
                </button>
            `).join('');

            document.getElementById('effectStrip').innerHTML = EFFECTS.map(e => `
                <button type="button" onclick="setEffect('${e.id}')" data-effect="${e.id}"
                        class="effect-btn shrink-0 px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition ${editorState.effect === e.id ? 'chip-active' : 'border-slate-300/20 bg-[#041d12] text-slate-100'}">
                    ${e.label}
                </button>
            `).join('');
        }

        function setDock(name) {
            activeDock = name;
            ['frame', 'filter', 'effect', 'teks', 'grup'].forEach(d => {
                document.getElementById('dock-' + d).classList.toggle('hidden', d !== name);
                const btn = document.getElementById('dockBtn-' + d);
                btn.className = 'dock-btn py-1.5 rounded-lg text-[10px] font-extrabold flex flex-col items-center gap-0.5 ' +
                    (d === name ? 'chip-active' : 'text-slate-300');
            });
            const showArrows = ['frame', 'filter', 'effect'].includes(name);
            document.getElementById('arrowPrevBtn')?.classList.toggle('hidden', !showArrows);
            document.getElementById('arrowNextBtn')?.classList.toggle('hidden', !showArrows);
            document.getElementById('activeDecorBadge')?.classList.toggle('hidden', !showArrows);
            updateActiveDecorBadge();
        }

        function cycleActiveDecor(step) {
            if (activeDock === 'frame') {
                const list = getFilteredFrames();
                const idx = Math.max(0, list.findIndex(x => x.id === editorState.frame));
                const next = (idx + step + list.length) % list.length;
                setFrame(list[next].id);
            } else if (activeDock === 'filter') {
                const idx = FILTERS.findIndex(x => x.id === editorState.filter);
                const next = (idx + step + FILTERS.length) % FILTERS.length;
                setFilter(FILTERS[next].id);
            } else if (activeDock === 'effect') {
                const idx = EFFECTS.findIndex(x => x.id === editorState.effect);
                const next = (idx + step + EFFECTS.length) % EFFECTS.length;
                setEffect(EFFECTS[next].id);
            }
        }

        function updateActiveDecorBadge() {
            const badge = document.getElementById('activeDecorBadge');
            if (!badge) return;
            if (activeDock === 'frame') {
                const i = FRAMES.findIndex(x => x.id === editorState.frame);
                badge.textContent = `🖼️ Frame ${i + 1}/${FRAMES.length} • ${FRAMES[i]?.label || ''}`;
            } else if (activeDock === 'filter') {
                const i = FILTERS.findIndex(x => x.id === editorState.filter);
                badge.textContent = `🎨 Filter ${i + 1}/${FILTERS.length} • ${FILTERS[i]?.label || ''}`;
            } else if (activeDock === 'effect') {
                const i = EFFECTS.findIndex(x => x.id === editorState.effect);
                badge.textContent = `✨ Effect ${i + 1}/${EFFECTS.length} • ${EFFECTS[i]?.label || ''}`;
            }
        }

        function showToast(msg, type = 'success') {
            const box = document.getElementById('toastBox');
            box.className = 'fixed bottom-4 left-1/2 -translate-x-1/2 z-50 max-w-sm w-[92%] px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold flex items-center gap-2.5 ' +
                (type === 'error' ? 'bg-rose-950/95 border-rose-400/50 text-rose-100' : 'bg-emerald-950/95 border-emerald-400/50 text-emerald-100');
            box.innerHTML = `<i class="fas ${type === 'error' ? 'fa-circle-exclamation text-rose-400' : 'fa-check-circle text-emerald-400'} text-base"></i><span>${msg}</span>`;
            box.classList.remove('hidden');
            clearTimeout(box._t);
            box._t = setTimeout(() => box.classList.add('hidden'), 3600);
        }

        let wasLiveCameraOpen = false;

        function switchTab(tab) {
            if (tab !== 'studio') {
                const liveWrap = document.getElementById('liveCameraWrap');
                if (liveWrap && !liveWrap.classList.contains('hidden')) {
                    wasLiveCameraOpen = true;
                }
                stopLiveCameraStream();
                liveWrap?.classList.add('hidden');
            }
            ['studio', 'kartu', 'galeri'].forEach(t => {
                document.getElementById('tab-' + t).classList.toggle('hidden', t !== tab);
                const btn = document.getElementById('tabBtn-' + t);
                btn.className = 'tab-btn py-1.5 px-2 rounded-lg text-[11px] font-extrabold transition flex items-center justify-center gap-1 ' +
                    (t === tab ? 'chip-active' : 'text-slate-300 hover:text-white');
            });
            if (tab === 'studio') {
                if (!activeParticipant && !editingCheckinId) {
                    document.getElementById('guestOnboardingCard')?.classList.remove('hidden');
                    document.getElementById('photoEmptyState').classList.add('hidden');
                    document.getElementById('liveCameraWrap').classList.add('hidden');
                    document.getElementById('canvasPreviewWrap').classList.add('hidden');
                } else if (rawImageObj) {
                    document.getElementById('guestOnboardingCard')?.classList.add('hidden');
                    document.getElementById('photoEmptyState').classList.add('hidden');
                    document.getElementById('liveCameraWrap').classList.add('hidden');
                    document.getElementById('canvasPreviewWrap').classList.remove('hidden');
                } else if (wasLiveCameraOpen) {
                    wasLiveCameraOpen = false;
                    openLiveCamera();
                } else {
                    document.getElementById('guestOnboardingCard')?.classList.add('hidden');
                    document.getElementById('liveCameraWrap').classList.add('hidden');
                    document.getElementById('canvasPreviewWrap').classList.add('hidden');
                    document.getElementById('photoEmptyState').classList.remove('hidden');
                }
            }
            if (tab === 'galeri') refreshGallery(true);
        }

        // ====== LIVE IN-BROWSER CAMERA (ELIMINATES ANDROID LOW-MEMORY CRASH ON RETAKE) ======
        let liveCameraStream = null;
        let currentFacingMode = 'user'; // 'user' (depan) | 'environment' (belakang)

        function stopLiveCameraStream() {
            if (liveCameraStream) {
                liveCameraStream.getTracks().forEach(t => t.stop());
                liveCameraStream = null;
            }
            const video = document.getElementById('liveCameraVideo');
            if (video) video.srcObject = null;
        }

        async function openLiveCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                openPhotoPicker('cameraInput');
                return;
            }
            stopLiveCameraStream();

            const isLandscape = editorState.ratio === '16:9';
            const constraints = {
                video: {
                    facingMode: { ideal: currentFacingMode },
                    width: { ideal: isLandscape ? 1280 : 960 },
                    height: { ideal: isLandscape ? 720 : 1280 },
                },
                audio: false,
            };

            try {
                liveCameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                const video = document.getElementById('liveCameraVideo');
                video.srcObject = liveCameraStream;
                video.style.transform = currentFacingMode === 'user' ? 'scaleX(-1)' : 'none';

                // Sync live camera viewfinder aspect ratio & frame overlay
                syncLiveCameraRatio();
                syncLiveCameraFrameOverlay();

                document.getElementById('photoEmptyState').classList.add('hidden');
                document.getElementById('canvasPreviewWrap').classList.add('hidden');
                document.getElementById('liveCameraWrap').classList.remove('hidden');
            } catch (err) {
                console.warn('Live camera unavailable, falling back to native input:', err);
                showToast('Izin kamera browser ditolak, membuka kamera perangkat...', 'error');
                openPhotoPicker('cameraInput');
            }
        }

        const LIVE_CAMERA_FRAMES = FRAMES.filter(x => x.id === 'none' || Boolean(x.img));

        function syncLiveCameraFrameOverlay() {
            const overlay = document.getElementById('liveCameraFrameOverlay');
            const badge = document.getElementById('liveCameraFrameBadge');
            const def = LIVE_CAMERA_FRAMES.find(x => x.id === editorState.frame) || LIVE_CAMERA_FRAMES[0];
            if (overlay) {
                if (def && def.img) {
                    overlay.src = `${FRAME_BASE_URL}/${getRatioFolder()}/${def.img}?v=${FRAME_ASSET_VER}`;
                    overlay.classList.remove('hidden');
                } else {
                    overlay.classList.add('hidden');
                }
            }
            if (badge) {
                badge.textContent = def.id === 'none'
                    ? '📷 Polos (Geser ◀ ▶ untuk coba Frame)'
                    : `${def.label} (${editorState.ratio})`;
            }
        }

        function cycleLiveCameraFrame(step) {
            const idx = Math.max(0, LIVE_CAMERA_FRAMES.findIndex(x => x.id === editorState.frame));
            const next = (idx + step + LIVE_CAMERA_FRAMES.length) % LIVE_CAMERA_FRAMES.length;
            editorState.frame = LIVE_CAMERA_FRAMES[next].id;
            renderPresetStrips();
            updateActiveDecorBadge();
            syncLiveCameraFrameOverlay();
        }

        function flipLiveCamera() {
            currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
            openLiveCamera();
        }

        function closeLiveCamera() {
            wasLiveCameraOpen = false;
            stopLiveCameraStream();
            document.getElementById('liveCameraWrap').classList.add('hidden');
            if (rawImageObj) {
                document.getElementById('canvasPreviewWrap').classList.remove('hidden');
            } else {
                document.getElementById('photoEmptyState').classList.remove('hidden');
            }
        }

        function syncLiveCameraRatio() {
            const box = document.getElementById('liveCameraBox');
            if (!box) return;
            if (editorState.ratio === '16:9') {
                box.style.aspectRatio = '16 / 9';
                box.style.width = '100%';
                box.style.height = 'auto';
                box.style.maxHeight = '54vh';
            } else if (editorState.ratio === '1:1') {
                box.style.aspectRatio = '1 / 1';
                box.style.width = 'min(100%, 48vh)';
                box.style.height = 'auto';
                box.style.maxHeight = '54vh';
            } else {
                box.style.aspectRatio = '9 / 16';
                box.style.width = 'min(100%, 30.5vh)';
                box.style.height = 'auto';
                box.style.maxHeight = '54vh';
            }
        }

        function captureLivePhoto() {
            const video = document.getElementById('liveCameraVideo');
            if (!video || !video.videoWidth || !video.videoHeight) {
                showToast('Kamera sedang memuat, coba sesaat lagi...', 'error');
                return;
            }

            // Crop captured video frame to EXACT selected aspect ratio (WYSIWYG matching viewfinder!)
            const vw = video.videoWidth;
            const vh = video.videoHeight;
            const targetAspect = editorState.ratio === '16:9' ? (16 / 9) : (editorState.ratio === '1:1' ? 1 : (9 / 16));
            const srcAspect = vw / vh;

            let sx = 0, sy = 0, sw = vw, sh = vh;
            if (srcAspect > targetAspect) {
                sw = Math.round(vh * targetAspect);
                sx = Math.round((vw - sw) / 2);
            } else {
                sh = Math.round(vw / targetAspect);
                sy = Math.round((vh - sh) / 2);
            }

            const outW = editorState.ratio === '16:9' ? 1280 : (editorState.ratio === '1:1' ? 960 : 720);
            const outH = Math.round(outW / targetAspect);

            const tmp = document.createElement('canvas');
            tmp.width = outW;
            tmp.height = outH;
            const tctx = tmp.getContext('2d');
            if (currentFacingMode === 'user') {
                tctx.translate(outW, 0);
                tctx.scale(-1, 1);
            }
            tctx.drawImage(video, sx, sy, sw, sh, 0, 0, outW, outH);
            const capturedDataUrl = tmp.toDataURL('image/jpeg', 0.85);
            tmp.width = 1;
            tmp.height = 1;

            wasLiveCameraOpen = false;
            stopLiveCameraStream();
            document.getElementById('liveCameraWrap').classList.add('hidden');

            // Replace old photo cleanly
            releasePhotoMemory();
            rawImageDataUrl = capturedDataUrl;
            const cleanImg = new Image();
            cleanImg.onload = () => {
                rawImageObj = cleanImg;
                document.getElementById('photoEmptyState').classList.add('hidden');
                document.getElementById('canvasPreviewWrap').classList.remove('hidden');
                resetPhotoPosition();
                showToast('Foto berhasil dijepret! Geser panah ◀ ▶ untuk ganti hiasan.');
            };
            cleanImg.src = rawImageDataUrl;
        }

        // ====== MEMORY-SAFE PHOTO PICKER & OVERWRITE (FOR GALLERY / FALLBACK) ======
        function releasePhotoMemory() {
            rawImageObj = null;
            rawImageDataUrl = null;
            const canvas = document.getElementById('studioCanvas');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
                canvas.width = 1;
                canvas.height = 1;
            }
        }

        function openPhotoPicker(inputId) {
            wasLiveCameraOpen = false;
            stopLiveCameraStream();
            document.getElementById('liveCameraWrap')?.classList.add('hidden');
            releasePhotoMemory();
            const input = document.getElementById(inputId);
            if (input) {
                input.value = '';
                input.click();
            }
        }

        function handlePhotoSelected(event) {
            const file = event.target.files?.[0];
            if (!file) {
                if (!rawImageObj) {
                    document.getElementById('canvasPreviewWrap').classList.add('hidden');
                    document.getElementById('photoEmptyState').classList.remove('hidden');
                }
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                try {
                    const maxDim = 1080;
                    let w = img.width, h = img.height;
                    if (w > maxDim || h > maxDim) {
                        const scale = maxDim / Math.max(w, h);
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                    }
                    const tmp = document.createElement('canvas');
                    tmp.width = w; tmp.height = h;
                    tmp.getContext('2d').drawImage(img, 0, 0, w, h);
                    rawImageDataUrl = tmp.toDataURL('image/jpeg', 0.80);
                    tmp.width = 1; tmp.height = 1;
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }

                const cleanImg = new Image();
                cleanImg.onload = () => {
                    rawImageObj = cleanImg;
                    document.getElementById('photoEmptyState').classList.add('hidden');
                    document.getElementById('canvasPreviewWrap').classList.remove('hidden');
                    if (cleanImg.width > cleanImg.height * 1.15 && editorState.ratio === '9:16') {
                        setRatio('16:9');
                    }
                    resetPhotoPosition();
                };
                cleanImg.src = rawImageDataUrl;
            };
            img.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                showToast('Gagal membaca foto. Silakan coba lagi.', 'error');
            };
            img.src = objectUrl;
            event.target.value = '';
        }

        function rotatePhoto90() {
            if (!rawImageObj) return;
            const tmp = document.createElement('canvas');
            tmp.width = rawImageObj.height;
            tmp.height = rawImageObj.width;
            const tctx = tmp.getContext('2d');
            tctx.translate(tmp.width / 2, tmp.height / 2);
            tctx.rotate(Math.PI / 2);
            tctx.drawImage(rawImageObj, -rawImageObj.width / 2, -rawImageObj.height / 2);
            rawImageDataUrl = tmp.toDataURL('image/jpeg', 0.82);
            tmp.width = 1; tmp.height = 1;
            const rotated = new Image();
            rotated.onload = () => { rawImageObj = rotated; renderCanvas(); };
            rotated.src = rawImageDataUrl;
        }

        function resetPhotoPosition() {
            document.getElementById('ctrlZoom').value = 1;
            document.getElementById('ctrlOffsetX').value = 0;
            document.getElementById('ctrlOffsetY').value = 0;
            renderCanvas();
        }

        function clearSelectedPhoto() {
            releasePhotoMemory();
            document.getElementById('canvasPreviewWrap').classList.add('hidden');
            document.getElementById('photoEmptyState').classList.remove('hidden');
        }

        // ====== PRESET SETTERS ======
        function setRatio(r) {
            editorState.ratio = r;
            document.body.classList.toggle('is-landscape-mode', r === '16:9');
            document.querySelectorAll('.ratio-pill-916').forEach(el => el.className = 'ratio-pill-916 px-2 py-0.5 rounded ' + (r === '9:16' ? 'chip-active' : 'text-slate-300'));
            document.querySelectorAll('.ratio-pill-11').forEach(el => el.className = 'ratio-pill-11 px-2 py-0.5 rounded ' + (r === '1:1' ? 'chip-active' : 'text-slate-300'));
            document.querySelectorAll('.ratio-pill-169').forEach(el => el.className = 'ratio-pill-169 px-2 py-0.5 rounded ' + (r === '16:9' ? 'chip-active' : 'text-slate-300'));
            const hint = document.getElementById('ratioHintBadge');
            if (hint) {
                hint.textContent = r === '16:9'
                    ? '🖼️ Landscape 16:9 — Miringkan HP saat memotret grup!'
                    : (r === '1:1' ? '🟦 Square 1:1 (Feed IG & Postingan FB)' : '📱 Story 9:16 (WA Status / IG Story / TikTok)');
            }
            syncLiveCameraRatio();
            syncLiveCameraFrameOverlay();
            renderCanvas();
        }

        function setFrame(f) {
            editorState.frame = normalizeFrameId(f);
            renderPresetStrips();
            updateActiveDecorBadge();
            renderCanvas();
        }

        function setFilter(f) {
            editorState.filter = f;
            renderPresetStrips();
            updateActiveDecorBadge();
            renderCanvas();
        }

        function setEffect(id) {
            const ef = EFFECTS.find(x => x.id === id) || EFFECTS[0];
            editorState.effect = ef.id;
            editorState.opts.snow = ef.snow;
            editorState.opts.bokeh = ef.bokeh;
            editorState.opts.vignette = ef.vignette;
            renderPresetStrips();
            updateActiveDecorBadge();
            renderCanvas();
        }

        function toggleOpt(key) {
            editorState.opts[key] = !editorState.opts[key];
            const el = document.getElementById('opt-' + key);
            if (el) {
                el.className = 'shrink-0 px-2.5 py-1 rounded-lg border text-[10px] font-bold ' +
                    (editorState.opts[key] ? 'chip-active' : 'border-slate-300/20 bg-[#041d12] text-slate-200');
            }
            renderCanvas();
        }

        function setTextPos(pos) {
            editorState.textPos = pos;
            const sel = document.getElementById('ctrlTextPosSelect');
            if (sel) sel.value = pos;
            renderCanvas();
        }

        function setPose(pose) {
            editorState.pose = pose;
            document.querySelectorAll('.pose-btn').forEach(btn => {
                const active = btn.dataset.pose === pose;
                btn.className = 'pose-btn shrink-0 px-2 py-0.5 rounded-lg border text-[10px] font-bold ' +
                    (active ? 'chip-active' : 'border-slate-300/20 bg-[#041d12] text-slate-200');
            });
        }

        function applyGreetingIdea(text) {
            document.getElementById('ctrlGreeting').value = text;
            updateEditor();
        }

        function updateEditor() {
            if (rawImageObj) renderCanvas();
        }

        // ====== UPGRADED STUDIO CANVAS ENGINE (20 CURATED FRAMES + BEAUTY FILTERS + 12 EFFECTS) ======
        function getCanvasFilterString() {
            const bright = parseInt(document.getElementById('ctrlBrightness').value || '100', 10);
            switch (editorState.filter) {
                case 'beauty_soft':     return `brightness(${bright + 8}%) contrast(98%) saturate(110%)`;
                case 'golden_natal':    return `brightness(${bright + 5}%) contrast(108%) saturate(128%) sepia(16%)`;
                case 'clean_hd':        return `brightness(${bright + 7}%) contrast(114%) saturate(112%)`;
                case 'bright_cheerful': return `brightness(${bright + 10}%) contrast(106%) saturate(118%)`;
                case 'warm_glow':       return `brightness(${bright + 4}%) contrast(106%) saturate(124%) sepia(18%)`;
                case 'festive_crisp':   return `brightness(${bright + 2}%) contrast(118%) saturate(134%)`;
                case 'snowy_soft':      return `brightness(${bright + 8}%) contrast(94%) saturate(88%) hue-rotate(6deg)`;
                case 'golden_hour':     return `brightness(${bright + 3}%) contrast(110%) saturate(135%) sepia(28%)`;
                case 'candlelight':     return `brightness(${bright - 2}%) contrast(114%) saturate(128%) sepia(34%)`;
                case 'crystal_clear':   return `brightness(${bright + 6}%) contrast(122%) saturate(112%)`;
                case 'ruby_pop':        return `brightness(${bright}%) contrast(120%) saturate(145%) hue-rotate(-6deg)`;
                case 'rose_dream':      return `brightness(${bright + 6}%) contrast(98%) saturate(118%) sepia(14%) hue-rotate(-14deg)`;
                case 'pine_matte':      return `brightness(${bright - 1}%) contrast(95%) saturate(92%) hue-rotate(12deg)`;
                case 'cinema_dramatic': return `brightness(${bright - 4}%) contrast(130%) saturate(108%)`;
                case 'vintage_film':    return `brightness(${bright - 2}%) contrast(108%) sepia(36%) saturate(86%)`;
                case 'bw_classic':      return `brightness(${bright + 2}%) contrast(118%) grayscale(100%)`;
                default:                return `brightness(${bright}%)`;
            }
        }

        function breakLongToken(ctx, word, maxWidth) {
            if (ctx.measureText(word).width <= maxWidth) return [word];
            const chunks = [];
            let cur = '';
            for (const ch of word) {
                if (ctx.measureText(cur + ch).width > maxWidth && cur) {
                    chunks.push(cur);
                    cur = ch;
                } else {
                    cur += ch;
                }
            }
            if (cur) chunks.push(cur);
            return chunks;
        }

        function computeWrappedLines(ctx, text, maxWidth, maxLines = 3) {
            const rawWords = (text || '').split(/\s+/).filter(Boolean);
            const words = [];
            for (const w of rawWords) {
                words.push(...breakLongToken(ctx, w, maxWidth));
            }
            const lines = [];
            let current = '';
            for (let i = 0; i < words.length; i++) {
                const word = words[i];
                const test = current ? current + ' ' + word : word;
                if (ctx.measureText(test).width > maxWidth && current) {
                    lines.push(current);
                    current = word;
                    if (lines.length === maxLines - 1) {
                        let rest = [current, ...words.slice(i + 1)].join(' ');
                        while (rest.length > 3 && ctx.measureText(rest).width > maxWidth) {
                            rest = rest.slice(0, -4).trimEnd() + '...';
                        }
                        lines.push(rest);
                        current = '';
                        break;
                    }
                } else {
                    current = test;
                }
            }
            if (current && lines.length < maxLines) lines.push(current);
            return lines;
        }

        function fitFontSize(ctx, text, baseSize, minSize, weight, family, maxWidth) {
            let sz = baseSize;
            while (sz > minSize) {
                ctx.font = `${weight} ${sz}px "${family}", sans-serif`;
                if (ctx.measureText(text).width <= maxWidth) break;
                sz -= 2;
            }
            ctx.font = `${weight} ${sz}px "${family}", sans-serif`;
            return sz;
        }

        function drawCrispText(ctx, text, x, y, fillColor, strokeColor, strokeWidth, shadowBlur = 8) {
            ctx.save();
            ctx.lineJoin = 'round';
            ctx.miterLimit = 2;
            if (strokeWidth > 0 && strokeColor) {
                ctx.lineWidth = strokeWidth;
                ctx.strokeStyle = strokeColor;
                ctx.shadowColor = 'rgba(0,0,0,0.72)';
                ctx.shadowBlur = shadowBlur;
                ctx.strokeText(text, x, y);
            }
            ctx.shadowBlur = shadowBlur > 0 ? Math.min(5, shadowBlur) : 0;
            ctx.fillStyle = fillColor;
            ctx.fillText(text, x, y);
            ctx.restore();
        }

        function renderCanvas() {
            if (!rawImageObj) return;
            const canvas = document.getElementById('studioCanvas');
            const isStory = editorState.ratio === '9:16';
            const isLandscape = editorState.ratio === '16:9';
            const SCALE = 0.7;
            const W = isLandscape ? 1920 : 1080;
            const H = isStory ? 1920 : 1080;
            canvas.width = Math.round(W * SCALE);
            canvas.height = Math.round(H * SCALE);
            const ctx = canvas.getContext('2d');
            ctx.save();
            ctx.scale(SCALE, SCALE);

            const f = normalizeFrameId(editorState.frame);
            const frameDef = FRAMES.find(x => x.id === f);
            const isArtisticOverlay = Boolean(frameDef && frameDef.img);
            const isLightCard = (f === 'studio_royal_polaroid');
            const isFilmStrip = (f === 'studio_kodak_film');
            const isVogueCover = (f === 'studio_vogue_editorial');

            // 1. Studio Backdrop Palette
            const bg = ctx.createLinearGradient(0, 0, isLandscape ? W : 0, H);
            if (isLightCard) {
                bg.addColorStop(0, '#042517');
                bg.addColorStop(0.55, '#072e1d');
                bg.addColorStop(1, '#310a12');
            } else if (isFilmStrip) {
                bg.addColorStop(0, '#121317');
                bg.addColorStop(1, '#09090b');
            } else {
                bg.addColorStop(0, '#061a11');
                bg.addColorStop(1, '#26090d');
            }
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, W, H);

            // 2. Photo Viewport & Studio Card Geometry
            let px = 0, py = 0, pw = W, ph = H;
            let clipRadius = 0;
            let cardMetrics = null;
            if (isLightCard) {
                const cm = isLandscape ? 120 : 60;
                const ct = isStory ? 104 : (isLandscape ? 76 : 78);
                const cw = W - cm * 2;
                const ch = isStory ? 1756 : (isLandscape ? 970 : 972);
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.52)';
                ctx.shadowBlur = 46;
                ctx.shadowOffsetY = 14;
                ctx.fillStyle = '#fffdf8';
                ctx.beginPath();
                ctx.roundRect(cm, ct, cw, ch, 26);
                ctx.fill();
                ctx.restore();

                ctx.save();
                ctx.strokeStyle = 'rgba(212, 175, 55, 0.72)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.roundRect(cm + 10, ct + 10, cw - 20, ch - 20, 20);
                ctx.stroke();
                ctx.restore();

                px = cm + 34;
                py = ct + 34;
                pw = cw - 68;
                ph = isStory ? 1140 : (isLandscape ? 574 : 572);
                clipRadius = 16;
                cardMetrics = { cm, ct, cw, ch };

                // Stamp in bottom-right corner of Polaroid white footer
                ctx.save();
                ctx.strokeStyle = 'rgba(185, 28, 28, 0.5)';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.arc(cm + cw - 78, ct + ch - 68, 42, 0, Math.PI * 2);
                ctx.stroke();
                ctx.fillStyle = 'rgba(185, 28, 28, 0.82)';
                ctx.font = '900 16px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('17 DES', cm + cw - 78, ct + ch - 70);
                ctx.fillText('2026', cm + cw - 78, ct + ch - 50);
                ctx.restore();
            } else if (isFilmStrip) {
                const marginX = isLandscape ? 88 : 96;
                const marginY = isLandscape ? 94 : 96;
                px = marginX;
                py = marginY;
                pw = W - marginX * 2;
                ph = H - marginY * 2;
                clipRadius = 14;

                ctx.save();
                ctx.fillStyle = '#e5e7eb';
                if (isLandscape) {
                    for (let hx = 56; hx < W - 64; hx += 68) {
                        ctx.beginPath(); ctx.roundRect(hx, 24, 34, 38, 8); ctx.fill();
                        ctx.beginPath(); ctx.roundRect(hx, H - 62, 34, 38, 8); ctx.fill();
                    }
                    ctx.textAlign = 'center';
                    fitFontSize(ctx, 'PORTRA 400 • PEMBDA NIAS • 17 DEC 2026', 22, 16, '800', 'monospace', W - 260);
                    drawCrispText(ctx, 'PORTRA 400 • PEMBDA NIAS • 17 DEC 2026', W / 2, H - 24, '#fbbf24', 'rgba(0,0,0,0.9)', 5, 4);
                } else {
                    for (let hy = 52; hy < H - 60; hy += 74) {
                        ctx.beginPath(); ctx.roundRect(24, hy, 42, 42, 8); ctx.fill();
                        ctx.beginPath(); ctx.roundRect(W - 66, hy, 42, 42, 8); ctx.fill();
                    }
                    ctx.textAlign = 'center';
                    const topFilm = 'PORTRA 400 • PEMBDA NIAS • 17 DEC 2026';
                    const botFilm = '★ NATAL KELUARGA BESAR PEMBDA • #SNAPHADIR2026 ★';
                    fitFontSize(ctx, topFilm, 23, 16, '800', 'monospace', W - 220);
                    drawCrispText(ctx, topFilm, W / 2, 58, '#fbbf24', 'rgba(0,0,0,0.9)', 5, 4);
                    fitFontSize(ctx, botFilm, 22, 15, '800', 'monospace', W - 220);
                    drawCrispText(ctx, botFilm, W / 2, H - 36, '#fbbf24', 'rgba(0,0,0,0.9)', 5, 4);
                }
                ctx.strokeStyle = 'rgba(251, 191, 36, 0.6)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.roundRect(px - 4, py - 4, pw + 8, ph + 8, clipRadius + 2);
                ctx.stroke();
                ctx.restore();
            }

            // 3. Draw Photo + Portrait Beauty Glow
            const zoom = parseFloat(document.getElementById('ctrlZoom').value || '1');
            const offX = parseFloat(document.getElementById('ctrlOffsetX').value || '0') / 100;
            const offY = parseFloat(document.getElementById('ctrlOffsetY').value || '0') / 100;

            ctx.save();
            ctx.beginPath();
            ctx.roundRect(px, py, pw, ph, clipRadius);
            ctx.clip();

            ctx.filter = getCanvasFilterString();
            const imgAspect = rawImageObj.width / rawImageObj.height;
            const boxAspect = pw / ph;
            let drawW, drawH;
            if (imgAspect > boxAspect) { drawH = ph * zoom; drawW = drawH * imgAspect; }
            else { drawW = pw * zoom; drawH = drawW / imgAspect; }
            ctx.drawImage(rawImageObj, px + (pw - drawW) / 2 + offX * pw, py + (ph - drawH) / 2 + offY * ph, drawW, drawH);
            ctx.filter = 'none';

            if (editorState.filter === 'beauty_soft' || editorState.filter === 'golden_natal') {
                ctx.save();
                ctx.globalCompositeOperation = 'screen';
                const glow = ctx.createRadialGradient(px + pw * 0.5, py + ph * 0.36, pw * 0.05, px + pw * 0.5, py + ph * 0.36, Math.max(pw, ph) * 0.58);
                glow.addColorStop(0, editorState.filter === 'beauty_soft' ? 'rgba(255, 236, 224, 0.16)' : 'rgba(255, 224, 178, 0.18)');
                glow.addColorStop(1, 'rgba(255, 255, 255, 0)');
                ctx.fillStyle = glow;
                ctx.fillRect(px, py, pw, ph);
                ctx.restore();
            }

            // 4. Visual Effects inside photo
            if (editorState.opts.vignette) {
                const vig = ctx.createRadialGradient(px + pw / 2, py + ph / 2, pw * 0.25, px + pw / 2, py + ph / 2, Math.max(pw, ph) * 0.72);
                vig.addColorStop(0, 'rgba(0,0,0,0)');
                vig.addColorStop(1, 'rgba(0,0,0,0.58)');
                ctx.fillStyle = vig;
                ctx.fillRect(px, py, pw, ph);
            }
            if (editorState.opts.snow) {
                ctx.fillStyle = 'rgba(255,255,255,0.78)';
                for (let i = 0; i < 65; i++) {
                    const sx = px + ((i * 197) % pw);
                    const sy = py + ((i * 313) % ph);
                    ctx.beginPath();
                    ctx.arc(sx, sy, 2.5 + (i % 5) * 1.4, 0, Math.PI * 2);
                    ctx.fill();
                }
            }
            if (editorState.opts.bokeh) {
                for (let i = 0; i < 24; i++) {
                    const bx = px + ((i * 271 + 40) % pw);
                    const by = py + ((i * 179 + 30) % (ph * 0.45));
                    const br = 12 + (i % 4) * 10;
                    const grad = ctx.createRadialGradient(bx, by, 1, bx, by, br);
                    grad.addColorStop(0, 'rgba(253, 224, 71, 0.5)');
                    grad.addColorStop(1, 'rgba(253, 224, 71, 0)');
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(bx, by, br, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            // Extra rich effects (stars, confetti, hanging fairy bulbs, warm flare, hearts)
            const activeEf = EFFECTS.find(x => x.id === editorState.effect);
            if (activeEf && activeEf.extra === 'stars') {
                ctx.fillStyle = 'rgba(254, 240, 138, 0.9)';
                for (let i = 0; i < 22; i++) {
                    const sx = px + ((i * 223 + 55) % pw);
                    const sy = py + ((i * 167 + 45) % ph);
                    const sr = 6 + (i % 4) * 4;
                    ctx.beginPath();
                    ctx.moveTo(sx, sy - sr); ctx.lineTo(sx + sr * 0.28, sy - sr * 0.28);
                    ctx.lineTo(sx + sr, sy); ctx.lineTo(sx + sr * 0.28, sy + sr * 0.28);
                    ctx.lineTo(sx, sy + sr); ctx.lineTo(sx - sr * 0.28, sy + sr * 0.28);
                    ctx.lineTo(sx - sr, sy); ctx.lineTo(sx - sr * 0.28, sy - sr * 0.28);
                    ctx.closePath();
                    ctx.fill();
                }
            } else if (activeEf && activeEf.extra === 'confetti') {
                const cColors = ['#fde047', '#ef4444', '#22c55e', '#ffffff', '#fb923c'];
                for (let i = 0; i < 48; i++) {
                    const cx = px + ((i * 193 + 30) % pw);
                    const cy = py + ((i * 251 + 20) % ph);
                    ctx.save();
                    ctx.translate(cx, cy);
                    ctx.rotate((i * 37) * Math.PI / 180);
                    ctx.fillStyle = cColors[i % cColors.length];
                    ctx.globalAlpha = 0.8;
                    ctx.fillRect(-6, -3, 12, 6);
                    ctx.restore();
                }
            } else if (activeEf && activeEf.extra === 'bulbs') {
                ctx.save();
                ctx.strokeStyle = 'rgba(253, 224, 71, 0.55)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(px, py + 45);
                ctx.quadraticCurveTo(px + pw / 2, py + 125, px + pw, py + 45);
                ctx.stroke();
                const bulbColors = ['#fde047', '#fb7185', '#4ade80', '#38bdf8', '#fbbf24'];
                for (let i = 1; i <= 11; i++) {
                    const t = i / 12;
                    const bx = px + t * pw;
                    const by = py + 45 + 4 * t * (1 - t) * 80;
                    const grad = ctx.createRadialGradient(bx, by + 12, 2, bx, by + 12, 26);
                    grad.addColorStop(0, bulbColors[i % bulbColors.length]);
                    grad.addColorStop(1, 'rgba(253, 224, 71, 0)');
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(bx, by + 12, 26, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.restore();
            } else if (activeEf && activeEf.extra === 'flare') {
                const fl = ctx.createRadialGradient(px + pw * 0.15, py + ph * 0.12, 10, px + pw * 0.15, py + ph * 0.12, pw * 0.65);
                fl.addColorStop(0, 'rgba(254, 215, 170, 0.42)');
                fl.addColorStop(0.45, 'rgba(251, 113, 133, 0.16)');
                fl.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = fl;
                ctx.fillRect(px, py, pw, ph);
            } else if (activeEf && activeEf.extra === 'hearts') {
                ctx.save();
                ctx.font = '32px sans-serif';
                ctx.globalAlpha = 0.72;
                for (let i = 0; i < 14; i++) {
                    const hx = px + ((i * 239 + 40) % (pw - 60)) + 30;
                    const hy = py + ((i * 181 + 60) % (ph - 120)) + 60;
                    ctx.fillText(i % 2 === 0 ? '✨' : '❤️', hx, hy);
                }
                ctx.restore();
            }

            if (!isLightCard) {
                const scrim = ctx.createLinearGradient(0, py + ph * 0.48, 0, py + ph);
                scrim.addColorStop(0, 'rgba(0,0,0,0)');
                scrim.addColorStop(0.55, 'rgba(5, 14, 10, 0.48)');
                scrim.addColorStop(1, 'rgba(4, 12, 9, 0.92)');
                ctx.fillStyle = scrim;
                ctx.fillRect(px, py + ph * 0.48, pw, ph * 0.52);
            }
            ctx.restore();

            // 5. Seamless Ratio-Specific Frame Overlay (9:16, 1:1, or 16:9 — native aspect ratio)
            if (isArtisticOverlay) {
                const artImg = getOrLoadFrameImage(f, editorState.ratio);
                if (artImg) {
                    ctx.save();
                    ctx.drawImage(artImg, 0, 0, W, H);
                    ctx.restore();
                }
            }

            // 5B. Vogue Editorial Gold Cover Frame & Masthead (High-Contrast Stroke + Crisp Fit)
            if (isVogueCover) {
                ctx.save();
                ctx.strokeStyle = 'rgba(245, 208, 118, 0.94)';
                ctx.lineWidth = 4;
                ctx.beginPath(); ctx.roundRect(24, 24, W - 48, H - 48, 22); ctx.stroke();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.48)';
                ctx.lineWidth = 1.5;
                ctx.beginPath(); ctx.roundRect(36, 36, W - 72, H - 72, 16); ctx.stroke();

                const topScrim = ctx.createLinearGradient(0, 0, 0, isLandscape ? 270 : 320);
                topScrim.addColorStop(0, 'rgba(3, 16, 10, 0.82)');
                topScrim.addColorStop(1, 'rgba(3, 16, 10, 0)');
                ctx.fillStyle = topScrim;
                ctx.fillRect(24, 24, W - 48, isLandscape ? 250 : 300);

                ctx.textAlign = 'center';
                fitFontSize(ctx, 'NATAL PEMBDA', isLandscape ? 78 : 92, 54, '900', 'Cinzel', W - 120);
                drawCrispText(ctx, 'NATAL PEMBDA', W / 2, isLandscape ? 124 : 146, '#fde68a', 'rgba(4, 16, 10, 0.94)', 11, 14);

                const vogueSub = 'THE JOY OF CHRISTMAS • YAYASAN PERGURUAN PEMBDA NIAS';
                fitFontSize(ctx, vogueSub, isLandscape ? 22 : 21, 15, '800', 'Plus Jakarta Sans', W - 120);
                drawCrispText(ctx, vogueSub, W / 2, isLandscape ? 162 : 186, '#fef3c7', 'rgba(4, 16, 10, 0.94)', 7, 8);

                ctx.fillStyle = 'rgba(185, 28, 28, 0.94)';
                ctx.strokeStyle = 'rgba(253, 224, 71, 0.85)';
                ctx.lineWidth = 2;
                ctx.beginPath(); ctx.roundRect(54, isLandscape ? 184 : 206, 232, 38, 19); ctx.fill(); ctx.stroke();
                ctx.fillStyle = '#fef08a';
                ctx.font = '800 17px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('EDISI 17 DES 2026', 76, isLandscape ? 209 : 231);
                ctx.restore();
            }

            // 6. Smart Non-Colliding Yayasan Brand Pill (Larger, High Contrast & Always Inside Bounds)
            const TOP_HEAVY_FRAMES = [
                'real_01_fairy_lights', 'real_03_golden_baubles', 'real_04_garland_arch',
                'real_05_velvet_bow_holly', 'real_08_winter_roses', 'real_10_gold_stars_pine',
                'pop_06_angelic_halo'
            ];
            const isTopHeavy = TOP_HEAVY_FRAMES.includes(f);
            if (!isVogueCover && !isFilmStrip) {
                ctx.save();
                const pillW = Math.min(W - 96, isLandscape ? 580 : 600);
                const pillH = 52;
                let pillX = W / 2 - pillW / 2;
                let pillY;
                if (isLightCard) {
                    pillY = isLandscape ? 14 : (isStory ? 34 : 14);
                } else if (isTopHeavy) {
                    pillY = H - (isStory ? 68 : 60);
                } else if (isLandscape) {
                    pillX = 48;
                    pillY = 34;
                } else {
                    pillY = f === 'studio_frosted_glass' ? 50 : 38;
                }

                ctx.fillStyle = 'rgba(3, 18, 11, 0.88)';
                ctx.strokeStyle = 'rgba(245, 208, 118, 0.9)';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.roundRect(pillX, pillY, pillW, pillH, 26);
                ctx.fill();
                ctx.stroke();

                const logoSz = 38;
                if (logoImgObj) ctx.drawImage(logoImgObj, pillX + 10, pillY + 7, logoSz, logoSz);
                const pillTextMaxW = pillW - 72;
                ctx.textAlign = 'left';
                fitFontSize(ctx, 'YAYASAN PERGURUAN PEMBDA NIAS', 20, 14, '800', 'Plus Jakarta Sans', pillTextMaxW);
                drawCrispText(ctx, 'YAYASAN PERGURUAN PEMBDA NIAS', pillX + 56, pillY + 24, '#fde68a', 'rgba(3,18,11,0.9)', 3, 2);
                fitFontSize(ctx, 'NATAL KELUARGA BESAR • 17 DES 2026', 15, 11, '700', 'Plus Jakarta Sans', pillTextMaxW);
                drawCrispText(ctx, 'NATAL KELUARGA BESAR • 17 DES 2026', pillX + 56, pillY + 43, '#f1f5f9', 'rgba(3,18,11,0.9)', 2.5, 2);
                ctx.restore();
            }

            // 7. Stickers
            ctx.save();
            ctx.font = '64px sans-serif';
            ctx.textAlign = 'center';
            if (editorState.opts.sticker_star) ctx.fillText('⭐', W - 105, 195);
            if (editorState.opts.sticker_tree) ctx.fillText('🎄', 105, isStory ? 220 : 195);
            if (editorState.opts.sticker_santa) ctx.fillText('🎅', W - 110, isStory ? 295 : 280);
            ctx.restore();

            // 8 & 9. High-Contrast, Legible Typography with Safe Margins & Dynamic Collision-Free Stacking
            const overlayText = (document.getElementById('ctrlOverlayText').value || '').trim();
            const fontFamily = document.getElementById('ctrlFont').value;
            const textStyle = document.getElementById('ctrlTextStyle').value;
            const userFontSize = parseInt(document.getElementById('ctrlFontSize').value || '54', 10);
            const greeting = (document.getElementById('ctrlGreeting').value || '').trim();
            const memberNames = selectedMembers.length
                ? (selectedMembers.length <= 3
                    ? selectedMembers.map(m => m.name).join(', ')
                    : selectedMembers.slice(0, 3).map(m => m.name.split(' ')[0]).join(', ') + ` +${selectedMembers.length - 3} lainnya`)
                : 'Keluarga Besar Pembda Nias';
            const unitBadgeText = selectedMembers[0]?.school_name || 'Yayasan Perguruan Pembda Nias';

            const DARK_STROKE = 'rgba(3, 14, 9, 0.94)';
            const LIGHT_HALO = 'rgba(255, 253, 248, 0.95)';

            if (isLightCard && cardMetrics) {
                // Polaroid White Footer Zone (strict visual bounding-box gaps, zero collision)
                const { cm, ct, cw, ch } = cardMetrics;
                const safePolaroidW = cw - 200;
                const cardTopFooter = py + ph + 16;
                const cardBottomFooter = ct + ch - 26;
                const pGap = isStory ? 18 : 12;
                let curBottomLimit = cardBottomFooter;

                ctx.save();
                ctx.textAlign = 'center';

                // 1. Unit badge at bottom
                if (editorState.opts.show_unit_badge) {
                    const uText = `${unitBadgeText} • #NatalPembdaNias2026`;
                    const uSz = fitFontSize(ctx, uText, isStory ? 23 : 20, 15, '700', 'Plus Jakarta Sans', safePolaroidW);
                    const uBase = curBottomLimit - Math.round(uSz * 0.22) - 4;
                    drawCrispText(ctx, uText, W / 2, uBase, '#475569', LIGHT_HALO, 4, 0);
                    curBottomLimit = uBase - uSz - pGap;
                }

                // 2. Member names (up to 2 wrapped lines inside safePolaroidW)
                const nameBase = isStory ? 34 : 28;
                const nSz = fitFontSize(ctx, memberNames, nameBase, 22, '800', 'Plus Jakarta Sans', safePolaroidW);
                const nameLines = computeWrappedLines(ctx, memberNames, safePolaroidW, 2);
                const nameLh = Math.round(nSz * 1.18);
                const lastNBase = curBottomLimit - Math.round(nSz * 0.22) - 4;
                const topNBase = lastNBase - (nameLines.length - 1) * nameLh;
                for (let idx = 0; idx < nameLines.length; idx++) {
                    drawCrispText(ctx, nameLines[idx], W / 2, topNBase + idx * nameLh, '#0f172a', LIGHT_HALO, 4, 0);
                }
                curBottomLimit = topNBase - nSz - pGap;

                // 3. Top-anchored title + greeting cleanly bounded above curBottomLimit
                let topCursor = cardTopFooter;
                if (overlayText) {
                    const tSize = Math.min(userFontSize, isStory ? 56 : 42);
                    ctx.font = `800 ${tSize}px "${fontFamily}", sans-serif`;
                    const tLines = computeWrappedLines(ctx, overlayText, cw - 96, 2);
                    const tLh = Math.round(tSize * 1.15);
                    const firstBaseline = topCursor + tSize;
                    for (let idx = 0; idx < tLines.length; idx++) {
                        drawCrispText(ctx, tLines[idx], W / 2, firstBaseline + idx * tLh, '#991b1b', LIGHT_HALO, 5, 0);
                    }
                    topCursor = firstBaseline + (tLines.length - 1) * tLh + Math.round(tSize * 0.22) + pGap;
                }
                if (greeting && curBottomLimit > topCursor + 20) {
                    const gSize = isStory ? 28 : 23;
                    const gLh = isStory ? 36 : 29;
                    ctx.font = `italic 600 ${gSize}px "Plus Jakarta Sans", sans-serif`;
                    const gMaxLines = isStory ? 3 : 2;
                    const gLines = computeWrappedLines(ctx, `"${greeting}"`, cw - 110, gMaxLines);
                    const firstGBaseline = topCursor + gSize;
                    const availSpan = curBottomLimit - firstGBaseline - Math.round(gSize * 0.22);
                    const maxFitLines = availSpan >= 0 ? Math.min(gLines.length, Math.floor(availSpan / gLh) + 1) : 0;
                    for (let idx = 0; idx < maxFitLines; idx++) {
                        drawCrispText(ctx, gLines[idx], W / 2, firstGBaseline + idx * gLh, '#1e293b', LIGHT_HALO, 3, 0);
                    }
                }
                ctx.restore();
            } else {
                // Photo Cards: Strict Visual Bounding-Box Stack (Bottom-Up, Zero Collision!)
                const safeTextW = W - (isFilmStrip ? 250 : 156);
                const bottomPad = isTopHeavy ? (isStory ? 84 : 74) : (isFilmStrip ? 108 : 34);
                const itemGap = isStory ? 20 : 14;
                let curBottomLimit = H - bottomPad;

                ctx.save();
                ctx.textAlign = 'center';

                // 1. Unit badge at bottom
                if (editorState.opts.show_unit_badge) {
                    const uText = `${unitBadgeText} • #NatalPembdaNias2026`;
                    const uBase = isStory ? 25 : 22;
                    const uSz = fitFontSize(ctx, uText, uBase, 16, '700', 'Plus Jakarta Sans', safeTextW);
                    const uStroke = Math.max(6, Math.round(uSz * 0.25));
                    const uBaseline = curBottomLimit - Math.round(uSz * 0.22) - uStroke;
                    drawCrispText(ctx, uText, W / 2, uBaseline, '#f8fafc', DARK_STROKE, uStroke, 8);
                    curBottomLimit = uBaseline - uSz - uStroke - itemGap;
                }

                // 2. Member names (up to 2 lines, auto-fitted + crisp stroke)
                const nameBase = isStory ? 36 : 32;
                const nameSz = fitFontSize(ctx, memberNames, nameBase, 24, '800', 'Plus Jakarta Sans', safeTextW);
                const nameLines = computeWrappedLines(ctx, memberNames, safeTextW, 2);
                const nameLh = Math.round(nameSz * 1.18);
                const nameStroke = Math.max(8, Math.round(nameSz * 0.24));
                const lastNameBase = curBottomLimit - Math.round(nameSz * 0.22) - nameStroke;
                const topNameBase = lastNameBase - (nameLines.length - 1) * nameLh;
                for (let idx = 0; idx < nameLines.length; idx++) {
                    drawCrispText(ctx, nameLines[idx], W / 2, topNameBase + idx * nameLh, '#fde68a', DARK_STROKE, nameStroke, 10);
                }
                curBottomLimit = topNameBase - nameSz - nameStroke - itemGap;

                // 3. Greeting / Pesan Natal (up to 3 lines Story / 2 lines Square&Land)
                if (greeting) {
                    const gSz = isStory ? 30 : 26;
                    const gLh = Math.round(gSz * 1.24);
                    const gStroke = 7;
                    ctx.font = `italic 600 ${gSz}px "Plus Jakarta Sans", sans-serif`;
                    const gLines = computeWrappedLines(ctx, `"${greeting}"`, safeTextW, isStory ? 3 : 2);
                    const lastGreetBase = curBottomLimit - Math.round(gSz * 0.22) - gStroke;
                    const topGreetBase = lastGreetBase - (gLines.length - 1) * gLh;
                    for (let idx = 0; idx < gLines.length; idx++) {
                        drawCrispText(ctx, gLines[idx], W / 2, topGreetBase + idx * gLh, '#ffffff', DARK_STROKE, gStroke, 9);
                    }
                    curBottomLimit = topGreetBase - gSz - gStroke - (itemGap + 4);
                }

                // 4. Overlay Title (Ucapan Selamat Natal, safely above curBottomLimit even with pill border!)
                if (overlayText) {
                    const baseTitleSz = isLandscape ? Math.round(userFontSize * 0.96) : userFontSize;
                    let titleSz = baseTitleSz;
                    ctx.font = `800 ${titleSz}px "${fontFamily}", sans-serif`;
                    let tLines = computeWrappedLines(ctx, overlayText, safeTextW - 60, 2);
                    const longestW = Math.max(...tLines.map(l => ctx.measureText(l).width));
                    if (longestW > safeTextW - 60) {
                        titleSz = fitFontSize(ctx, tLines.reduce((a, b) => a.length > b.length ? a : b, ''), baseTitleSz, 30, '800', fontFamily, safeTextW - 60);
                        tLines = computeWrappedLines(ctx, overlayText, safeTextW - 60, 2);
                    }
                    const tLh = Math.round(titleSz * 1.18);
                    const hasPill = !textStyle.endsWith('_clean');
                    const titleStrokeW = hasPill
                        ? Math.max(6, Math.round(titleSz * 0.14))
                        : Math.max(10, Math.round(titleSz * 0.24));
                    const padTop = hasPill ? 16 : titleStrokeW;
                    const padBottom = hasPill ? 24 : (Math.round(titleSz * 0.24) + titleStrokeW);

                    let bottomLineY;
                    if (editorState.textPos === 'top') {
                        const topStart = isVogueCover ? (isLandscape ? 275 : 310) : (isTopHeavy ? (isStory ? 330 : 260) : (isFilmStrip ? 168 : 185));
                        bottomLineY = topStart + (tLines.length - 1) * tLh;
                    } else if (editorState.textPos === 'center') {
                        bottomLineY = H * 0.50 + ((tLines.length - 1) * tLh) / 2;
                    } else {
                        bottomLineY = curBottomLimit - padBottom;
                    }

                    const topLineY = bottomLineY - (tLines.length - 1) * tLh;

                    if (hasPill) {
                        const maxLineW = Math.max(...tLines.map(l => ctx.measureText(l).width));
                        const boxW = Math.min(safeTextW, maxLineW + 76);
                        const boxTop = topLineY - titleSz - padTop;
                        const boxBottom = bottomLineY + padBottom;
                        const boxH = boxBottom - boxTop;
                        ctx.save();
                        ctx.fillStyle = textStyle === 'red_gold' ? 'rgba(165, 22, 28, 0.92)' : 'rgba(4, 20, 13, 0.86)';
                        ctx.strokeStyle = 'rgba(245, 208, 118, 0.9)';
                        ctx.lineWidth = 3;
                        ctx.beginPath();
                        ctx.roundRect(W / 2 - boxW / 2, boxTop, boxW, boxH, 22);
                        ctx.fill();
                        ctx.stroke();
                        ctx.restore();
                    }

                    const titleFill = textStyle.startsWith('gold') ? '#fde047' : '#ffffff';
                    for (let idx = 0; idx < tLines.length; idx++) {
                        drawCrispText(ctx, tLines[idx], W / 2, topLineY + idx * tLh, titleFill, DARK_STROKE, titleStrokeW, 12);
                    }
                }
                ctx.restore();
            }
            ctx.restore(); // restore SCALE
        }

        // ====== MEMBER TAGGING ======
        function setCheckinMode(mode) {
            editorState.checkinMode = mode;
            document.getElementById('modeBtn-mandiri').className = 'px-2 py-0.5 rounded ' + (mode === 'mandiri' ? 'chip-active' : 'text-slate-300');
            document.getElementById('modeBtn-grup').className = 'px-2 py-0.5 rounded ' + (mode === 'grup' ? 'chip-active' : 'text-slate-300');
        }

        function renderSelectedMembers() {
            const box = document.getElementById('selectedMembersBox');
            const cnt = document.getElementById('dockMemberCount');
            if (cnt) cnt.textContent = selectedMembers.length;
            if (!selectedMembers.length) {
                box.innerHTML = '<span class="text-[11px] text-slate-400 italic self-center px-1">Cari &amp; pilih peserta di bawah ini...</span>';
            } else {
                box.innerHTML = selectedMembers.map((m, idx) => `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-400/20 border border-amber-400/40 text-amber-100 text-[11px] font-bold">
                        <span>${m.type === 'employee' ? '👩‍🏫' : '🎓'} ${escapeHtml(m.name)}</span>
                        <button type="button" onclick="removeMember(${idx})" class="text-rose-300 hover:text-white">&times;</button>
                    </span>
                `).join('');
            }
            if (selectedMembers.length > 1) setCheckinMode('grup');
            if (rawImageObj) renderCanvas();
        }

        function addMember(member) {
            if (editorState.checkinMode === 'mandiri' && selectedMembers.length >= 1) setCheckinMode('grup');
            if (selectedMembers.some(m => m.type === member.type && Number(m.id) === Number(member.id))) {
                showToast('Peserta tersebut sudah ditandai.', 'error');
                return;
            }
            if (selectedMembers.length >= 20) {
                showToast('Maksimal 20 anggota dalam 1 foto grup.', 'error');
                return;
            }
            selectedMembers.push(member);
            renderSelectedMembers();
            document.getElementById('searchMemberQuery').value = '';
            document.getElementById('searchResultsBox').classList.add('hidden');
        }

        function removeMember(index) {
            selectedMembers.splice(index, 1);
            renderSelectedMembers();
        }

        function debouncedMemberSearch() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(triggerMemberSearch, 280);
        }

        async function triggerMemberSearch() {
            const q = document.getElementById('searchMemberQuery').value.trim();
            const type = document.getElementById('searchMemberType').value;
            const schoolId = document.getElementById('searchSchoolId').value;
            const box = document.getElementById('searchResultsBox');
            if (q.length < 2 && !schoolId) { box.classList.add('hidden'); return; }
            try {
                const res = await fetch(`${ROUTES.search}?${new URLSearchParams({ type, q, school_id: schoolId })}`);
                const data = await res.json();
                const items = data.items || [];
                lastMemberSearchResults = items;
                box.innerHTML = items.length ? items.map((item, idx) => `
                    <button type="button" onclick="addMemberByIndex(${idx})"
                            class="w-full text-left px-3 py-2 hover:bg-amber-400/15 flex items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-extrabold text-white">${escapeHtml(item.name)}</div>
                            <div class="text-[10px] text-slate-400">${escapeHtml(item.label)}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-amber-400/20 text-amber-300 text-[10px] font-extrabold">+ Tandai</span>
                    </button>
                `).join('') : '<div class="p-3 text-xs text-slate-400 text-center">Tidak ditemukan.</div>';
                box.classList.remove('hidden');
            } catch (e) {}
        }

        function addMemberByIndex(idx) {
            const item = lastMemberSearchResults[idx];
            if (item) addMember(item);
        }

        // ====== LAUNCH / UPDATE / DELETE & IDENTITY VERIFICATION ======
        function openIdentityVerifyModal(message, isRetry = false) {
            const modal = document.getElementById('identityVerifyModal');
            const msgEl = document.getElementById('identityVerifyMsg');
            const input = document.getElementById('identityVerifyInput');
            const errEl = document.getElementById('identityVerifyError');
            if (!modal || !input) return;
            if (msgEl && message) msgEl.textContent = message;
            if (errEl) {
                if (isRetry && message) {
                    errEl.textContent = message;
                    errEl.classList.remove('hidden');
                } else {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                }
            }
            if (!isRetry) input.value = '';
            pendingIdentityLaunch = true;
            modal.classList.remove('hidden');
            setTimeout(() => input.focus(), 60);
        }

        function closeIdentityVerifyModal() {
            pendingIdentityLaunch = false;
            document.getElementById('identityVerifyModal')?.classList.add('hidden');
        }

        async function submitIdentityVerification() {
            const input = document.getElementById('identityVerifyInput');
            const errEl = document.getElementById('identityVerifyError');
            const pin = (input?.value || '').trim();
            if (pin.length < 4) {
                if (errEl) {
                    errEl.textContent = 'Masukkan tanggal lahir atau minimal 4 digit terakhir NIS / NISN / NIP.';
                    errEl.classList.remove('hidden');
                }
                input?.focus();
                return;
            }
            const btn = document.getElementById('identityVerifySubmitBtn');
            if (btn) btn.disabled = true;
            try {
                await launchNatalPhoto(pin);
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        function upsertMyCheckin(checkin) {
            if (!checkin) return;
            myCheckinsList = [checkin, ...myCheckinsList.filter(c => Number(c.id) !== Number(checkin.id))];
            myCheckin = checkin;
        }

        function selectMyCard(checkinId) {
            const found = myCheckinsList.find(c => Number(c.id) === Number(checkinId));
            if (!found) return;
            myCheckin = found;
            updateMyCardUI();
        }

        function renderMyCardsSwitcher() {
            const wrap = document.getElementById('myCardsSwitcher');
            if (!wrap) return;
            if (!myCheckinsList || myCheckinsList.length <= 1) {
                wrap.innerHTML = '';
                wrap.classList.add('hidden');
                return;
            }
            wrap.classList.remove('hidden');
            wrap.innerHTML = myCheckinsList.map((c, idx) => {
                const isActive = myCheckin && Number(c.id) === Number(myCheckin.id);
                const isGrup = c.checkin_type === 'grup';
                const badgeIcon = isGrup ? 'fa-users' : 'fa-user';
                const label = isGrup ? `Grup (${(c.members || []).length} org)` : 'Mandiri';
                const activeCls = isActive
                    ? 'bg-gradient-to-r from-[#f5d076] to-[#d4af37] text-[#041b12] border-[#fef08a] shadow-md'
                    : 'bg-white/10 hover:bg-white/15 text-emerald-100 border-white/15';
                return `<button type="button" onclick="selectMyCard(${Number(c.id)})"
                    class="px-3 py-1.5 rounded-xl border text-[11px] font-extrabold inline-flex items-center gap-1.5 transition ${activeCls}">
                    <i class="fas ${badgeIcon}"></i>
                    <span>${escapeHtml(label)}</span>
                    ${isGrup && myCheckinsList.filter(x => x.checkin_type === 'grup').length > 1 ? `<span class="opacity-70">#${idx + 1}</span>` : ''}
                </button>`;
            }).join('');
        }

        async function launchNatalPhoto(identityPin = null) {
            if (!rawImageObj) { showToast('Silakan ambil foto terlebih dahulu!', 'error'); return; }
            const greeting = document.getElementById('ctrlGreeting').value.trim();
            if (greeting.length < 3) {
                setDock('teks');
                showToast('Tulis Ucapan Selamat Natal di tab Teks terlebih dahulu!', 'error');
                document.getElementById('ctrlGreeting').focus();
                return;
            }
            if (!selectedMembers.length) {
                setDock('grup');
                showToast('Pilih minimal 1 peserta di tab Grup!', 'error');
                return;
            }
            const nextCheckinType = selectedMembers.length > 1 ? 'grup' : editorState.checkinMode;
            const existingSameType = (myCheckinsList || []).find(c =>
                c.checkin_type === nextCheckinType
                && activeParticipant
                && (c.members || []).some(m => m.type === activeParticipant.type && Number(m.id) === Number(activeParticipant.id))
            );
            if (!identityPin && !editingCheckinId && existingSameType && activeParticipant?.type === 'student') {
                const confirmMsg = nextCheckinType === 'mandiri'
                    ? 'Kamu sudah punya Foto Mandiri Natal. Foto baru ini akan MENGGANTIKAN Foto Mandiri lama kamu (Foto Grup bersama teman tetap aman). Lanjutkan?'
                    : 'Kamu sudah punya Foto Grup Natal. Foto baru ini dapat menggantikan Foto Grup lama jika anggotanya sama (Foto Mandiri tetap aman). Lanjutkan?';
                if (!confirm(confirmMsg)) {
                    return;
                }
            }

            const btn = document.getElementById('launchBtn');
            const btnText = document.getElementById('launchBtnText');
            btn.disabled = true;
            btnText.textContent = editingCheckinId ? 'MENYIMPAN PERUBAHAN...' : 'MELUNCURKAN FOTO & ABSEN...';

            renderCanvas();
            const renderedDataUrl = document.getElementById('studioCanvas').toDataURL('image/jpeg', 0.86);

            const payload = {
                rendered_photo_data: renderedDataUrl,
                raw_photo_data: rawImageDataUrl,
                greeting_message: greeting,
                checkin_type: selectedMembers.length > 1 ? 'grup' : editorState.checkinMode,
                frame_style: editorState.frame,
                filter_style: editorState.filter,
                pose_tag: editorState.pose,
                editor_config: {
                    ratio: editorState.ratio,
                    effect: editorState.effect,
                    overlay_text: document.getElementById('ctrlOverlayText').value,
                    font: document.getElementById('ctrlFont').value,
                    text_style: document.getElementById('ctrlTextStyle').value,
                    text_pos: editorState.textPos,
                    font_size: document.getElementById('ctrlFontSize').value,
                    brightness: document.getElementById('ctrlBrightness').value,
                    zoom: document.getElementById('ctrlZoom').value,
                    offset_x: document.getElementById('ctrlOffsetX').value,
                    offset_y: document.getElementById('ctrlOffsetY').value,
                    opts: editorState.opts,
                },
                members: selectedMembers.map(m => ({ type: m.type, id: m.id })),
            };
            if (identityPin) {
                payload.identity_pin = identityPin;
            }

            const url = editingCheckinId ? `${ROUTES.updateBase}/${editingCheckinId}/update` : ROUTES.launch;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.status === 403 && data.requires_verification) {
                    openIdentityVerifyModal(data.message, Boolean(identityPin));
                    return;
                }
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menyimpan foto Natal.');

                closeIdentityVerifyModal();
                upsertMyCheckin(data.checkin);
                editingCheckinId = null;
                document.getElementById('editBanner').classList.add('hidden');
                if (activeParticipant) rememberDeviceParticipant(activeParticipant);
                updateMyCardUI();
                showToast(data.message);
                switchTab('kartu');
            } catch (err) {
                showToast(err.message || 'Gagal menghubungi server.', 'error');
            } finally {
                btn.disabled = false;
                btnText.textContent = DEFAULT_LAUNCH_TEXT;
            }
        }

        function updateMyCardUI() {
            renderMyCardsSwitcher();
            if (!myCheckin) {
                document.getElementById('myCardEmpty').classList.remove('hidden');
                document.getElementById('myCardContent').classList.add('hidden');
                return;
            }
            document.getElementById('myCardEmpty').classList.add('hidden');
            document.getElementById('myCardContent').classList.remove('hidden');
            document.getElementById('myCardImg').src = myCheckin.rendered_photo_url + '?t=' + Date.now();
            document.getElementById('myCardTime').textContent = myCheckin.checked_in_at || '';
            document.getElementById('myCardGreeting').textContent = `"${myCheckin.greeting_message}"`;
            document.getElementById('myCardMembers').innerHTML = (myCheckin.members || []).map(m =>
                `<span class="px-2 py-0.5 rounded-lg bg-white/10 text-[10px] font-bold text-slate-200">${escapeHtml(m.name)}</span>`
            ).join('');
            const altBtn = document.getElementById('myCardAltModeBtn');
            const altIcon = document.getElementById('myCardAltModeIcon');
            const altLabel = document.getElementById('myCardAltModeLabel');
            if (altBtn && altIcon && altLabel) {
                const isGroupCard = myCheckin.checkin_type === 'grup';
                altBtn.setAttribute('onclick', isGroupCard ? 'startNewSoloPhoto()' : 'startNewGroupPhoto()');
                altIcon.className = isGroupCard ? 'fas fa-user' : 'fas fa-users';
                altLabel.textContent = isGroupCard ? 'Foto Mandiri' : 'Foto Grup';
            }
            const canManage = myCheckin.can_manage !== false;
            document.getElementById('myCardEditBtn')?.classList.toggle('hidden', !canManage);
            document.getElementById('myCardDeleteBtn')?.classList.toggle('hidden', !canManage);
        }

        function editMyCard() {
            if (!myCheckin) return;
            editingCheckinId = myCheckin.id;
            document.getElementById('editBanner').classList.remove('hidden');
            document.getElementById('launchBtnText').textContent = 'SIMPAN PERUBAHAN FOTO';
            const cfg = myCheckin.editor_config || {};
            if (cfg.ratio) setRatio(cfg.ratio);
            if (myCheckin.frame_style) setFrame(myCheckin.frame_style);
            if (myCheckin.filter_style) setFilter(myCheckin.filter_style);
            if (cfg.effect) setEffect(cfg.effect);
            if (myCheckin.pose_tag) setPose(myCheckin.pose_tag);
            if (cfg.overlay_text) document.getElementById('ctrlOverlayText').value = cfg.overlay_text;
            if (cfg.font) document.getElementById('ctrlFont').value = cfg.font;
            if (cfg.text_style) document.getElementById('ctrlTextStyle').value = cfg.text_style;
            if (cfg.text_pos) setTextPos(cfg.text_pos);
            if (cfg.font_size) document.getElementById('ctrlFontSize').value = cfg.font_size;
            if (cfg.brightness) document.getElementById('ctrlBrightness').value = cfg.brightness;
            document.getElementById('ctrlGreeting').value = myCheckin.greeting_message || '';
            selectedMembers = (myCheckin.members || []).map(m => ({ ...m }));
            if (!activeParticipant && selectedMembers.length) {
                activeParticipant = selectedMembers[0];
                document.getElementById('activeIdentityName').textContent = activeParticipant.name;
                document.getElementById('activeIdentityLabel').textContent = activeParticipant.label || '';
                document.getElementById('activeIdentityBar').classList.remove('hidden');
            }
            document.getElementById('guestOnboardingCard')?.classList.add('hidden');
            renderSelectedMembers();

            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImageObj = img;
                rawImageDataUrl = null;
                document.getElementById('photoEmptyState').classList.add('hidden');
                document.getElementById('canvasPreviewWrap').classList.remove('hidden');
                if (cfg.zoom) document.getElementById('ctrlZoom').value = cfg.zoom;
                if (cfg.offset_x) document.getElementById('ctrlOffsetX').value = cfg.offset_x;
                if (cfg.offset_y) document.getElementById('ctrlOffsetY').value = cfg.offset_y;
                renderCanvas();
            };
            img.src = (myCheckin.raw_photo_url || myCheckin.rendered_photo_url) + '?t=' + Date.now();
            switchTab('studio');
        }

        function cancelEditMode() {
            editingCheckinId = null;
            document.getElementById('editBanner').classList.add('hidden');
            document.getElementById('launchBtnText').textContent = DEFAULT_LAUNCH_TEXT;
            switchTab('kartu');
        }

        function startNewPhotoMode(mode) {
            editingCheckinId = null;
            document.getElementById('editBanner').classList.add('hidden');
            document.getElementById('launchBtnText').textContent = DEFAULT_LAUNCH_TEXT;
            clearSelectedPhoto();
            setCheckinMode(mode);
            selectedMembers = activeParticipant ? [activeParticipant] : [];
            renderSelectedMembers();
            switchTab('studio');
        }

        function startNewGroupPhoto() {
            startNewPhotoMode('grup');
        }

        function startNewSoloPhoto() {
            startNewPhotoMode('mandiri');
        }

        async function deleteMyCard() {
            if (!myCheckin) return;
            const deletedId = Number(myCheckin.id);
            const deletePrompt = myCheckin.checkin_type === 'grup'
                ? 'Hapus Foto Grup Natal ini? Anggota lain yang hanya hadir lewat foto grup ini akan ikut terhapus dari galeri grup.'
                : 'Hapus Foto Mandiri Natal ini?';
            if (!confirm(deletePrompt)) return;
            try {
                const res = await fetch(`${ROUTES.deleteBase}/${deletedId}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message);
                myCheckinsList = (myCheckinsList || []).filter(c => Number(c.id) !== deletedId);
                myCheckin = myCheckinsList[0] || null;
                updateMyCardUI();
                showToast(data.message);
                if (!myCheckin) switchTab('studio');
            } catch (err) { showToast(err.message, 'error'); }
        }

        // ====== SHARING ======
        function buildShareCaption() {
            const greeting = myCheckin?.greeting_message || 'Selamat Hari Natal 2026!';
            return `🎄 ${greeting}\n\nPerayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias (17 Desember 2026) ✨\n#NatalPembdaNias2026 #PembdaHUB #YayasanPerguruanPembdaNias`;
        }
        async function copyShareCaption() {
            try { await navigator.clipboard.writeText(buildShareCaption()); showToast('Caption & Hashtag disalin!'); }
            catch (e) { showToast('Gagal menyalin otomatis.', 'error'); }
        }
        async function downloadMyCard() {
            if (!myCheckin?.rendered_photo_url) return;
            try {
                const blob = await (await fetch(myCheckin.rendered_photo_url)).blob();
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = `Natal_Pembda_2026_${myCheckin.id}.jpg`;
                document.body.appendChild(a); a.click(); a.remove();
                showToast('Kartu Natal HD tersimpan!');
            } catch (e) { window.open(myCheckin.rendered_photo_url, '_blank'); }
        }
        async function shareMyCard() {
            if (!myCheckin?.rendered_photo_url) return;
            const caption = buildShareCaption();
            try {
                const blob = await (await fetch(myCheckin.rendered_photo_url)).blob();
                const file = new File([blob], `Natal_Pembda_2026_${myCheckin.id}.jpg`, { type: 'image/jpeg' });
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({ title: 'Natal Keluarga Besar Pembda Nias 2026', text: caption, files: [file] });
                    return;
                }
            } catch (err) { if (err?.name === 'AbortError') return; }
            await copyShareCaption();
            await downloadMyCard();
        }

        // ====== GALLERY THUMBNAIL GRID + FULL-VIEW LIGHTBOX (PAGINATED 1500+) ======
        let galleryPage = 1;
        let galleryHasMore = @js(!empty($galleryHasMore));
        let gallerySearchTimer = null;
        let galleryItemsCache = [];
        let activeLightboxIndex = -1;

        function syncGalleryCacheFromDom() {
            galleryItemsCache = Array.from(document.querySelectorAll('.gallery-thumb-card')).map(el => {
                try { return JSON.parse(el.getAttribute('data-gallery-item') || '{}'); } catch (e) { return null; }
            }).filter(Boolean);
        }

        function openGalleryLightbox(id) {
            syncGalleryCacheFromDom();
            const idx = galleryItemsCache.findIndex(x => Number(x.id) === Number(id));
            if (idx < 0) return;
            activeLightboxIndex = idx;
            renderLightboxItem();
            document.getElementById('galleryLightbox').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeGalleryLightbox() {
            document.getElementById('galleryLightbox').classList.add('hidden');
            document.body.style.overflow = '';
        }

        function stepLightbox(dir) {
            if (!galleryItemsCache.length) return;
            activeLightboxIndex = (activeLightboxIndex + dir + galleryItemsCache.length) % galleryItemsCache.length;
            renderLightboxItem();
        }

        function renderLightboxItem() {
            const item = galleryItemsCache[activeLightboxIndex];
            if (!item) return;
            document.getElementById('lbImage').src = item.rendered_photo_url;
            document.getElementById('lbNames').textContent = item.display_names || '';
            const roleTag = item.checkin_type === 'grup' ? 'Foto Grup' : (item.participant_type === 'guru' ? 'Guru/Staf' : 'Siswa');
            document.getElementById('lbMeta').textContent = `${roleTag} • ${item.school_name || ''} • ${item.checked_in_at || ''}`;
            document.getElementById('lbGreeting').textContent = `"${item.greeting_message || ''}"`;
            document.getElementById('lbPose').textContent = item.winner_category_label
                ? `🏆 ${item.winner_category_label}`
                : (item.pose_tag || 'Natal Pembda 2026');
            document.getElementById('lbLikeCount').textContent = item.likes_count ?? 0;
            document.getElementById('lbGreetingLikeCount').textContent = item.greeting_likes_count ?? 0;
            const isGroupPhoto = item.checkin_type === 'grup';
            document.getElementById('lbLikeIconLabel').textContent = isGroupPhoto ? '🎅 Like Foto Grup' : '🎄 Like Foto Mandiri';
            const activePhotoCls = isGroupPhoto
                ? 'bg-gradient-to-r from-rose-700 to-red-600 text-white border-[#f5d076] shadow-md'
                : 'bg-gradient-to-r from-emerald-600 to-green-700 text-white border-[#f5d076] shadow-md';
            const idlePhotoCls = isGroupPhoto
                ? 'bg-rose-950/70 hover:bg-rose-900/80 text-rose-100 border-rose-400/45'
                : 'bg-emerald-950/75 hover:bg-emerald-900/80 text-emerald-100 border-emerald-400/45';
            document.getElementById('lbLikeBtn').className = 'px-3 py-1.5 rounded-xl text-xs font-extrabold flex items-center gap-1.5 border transition active:scale-95 ' +
                (item.liked ? activePhotoCls : idlePhotoCls);
            document.getElementById('lbGreetingLikeBtn').className = 'px-3 py-1.5 rounded-xl text-xs font-extrabold flex items-center gap-1.5 border transition active:scale-95 ' +
                (item.greeting_liked ? 'bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 border-amber-200 shadow-md' : 'bg-[#0a3622] hover:bg-[#0f4a30] text-[#f5d076] border-[#d4af37]/45');
            const members = item.member_names || [];
            document.getElementById('lbMembers').innerHTML = members.length > 1
                ? members.map(n => `<span class="px-2 py-0.5 rounded bg-white/10 text-[10px] font-bold text-slate-200">${escapeHtml(n)}</span>`).join('')
                : '';
        }

        function spawnNatalLikeBurst(btnEl, emoji) {
            if (!btnEl) return;
            const rect = btnEl.getBoundingClientRect();
            const offsets = [-16, 0, 16];
            offsets.forEach((tx, idx) => {
                const span = document.createElement('span');
                span.className = 'natal-like-float';
                span.textContent = emoji;
                span.style.left = `${rect.left + rect.width / 2}px`;
                span.style.top = `${rect.top + 4}px`;
                span.style.setProperty('--tx', `${tx}px`);
                span.style.animationDelay = `${idx * 45}ms`;
                document.body.appendChild(span);
                setTimeout(() => span.remove(), 800);
            });
        }

        async function likeFromLightbox(target = 'photo') {
            const item = galleryItemsCache[activeLightboxIndex];
            if (!item) return;
            try {
                const res = await fetch(`${ROUTES.likeBase}/${item.id}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify({ target }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showToast(data.message || 'Terlalu banyak permintaan, silakan tunggu sebentar.', 'error');
                    return;
                }
                if (data.success) {
                    item.likes_count = data.likes_count;
                    item.greeting_likes_count = data.greeting_likes_count ?? item.greeting_likes_count;
                    if (target === 'greeting') {
                        item.greeting_liked = data.greeting_liked ?? data.liked;
                        if (item.greeting_liked && !data.already_counted) spawnNatalLikeBurst(document.getElementById('lbGreetingLikeBtn'), '🔔');
                    } else {
                        item.liked = data.liked;
                        if (item.liked && !data.already_counted) spawnNatalLikeBurst(document.getElementById('lbLikeBtn'), item.checkin_type === 'grup' ? '🎅' : '🎄');
                    }
                    if (data.already_counted) {
                        showToast('Apresiasi untuk foto ini sudah tercatat dari akun/perangkat Anda.');
                    }
                    renderLightboxItem();
                    document.querySelectorAll(`.thumb-like-${item.id}`).forEach(el => el.textContent = item.likes_count);
                    document.querySelectorAll(`.thumb-glike-${item.id}`).forEach(el => el.textContent = item.greeting_likes_count);
                    const card = document.querySelector(`.gallery-thumb-card[onclick="openGalleryLightbox(${item.id})"]`);
                    if (card) card.setAttribute('data-gallery-item', JSON.stringify(item));
                }
            } catch (e) {}
        }

        function debouncedGallerySearch() {
            clearTimeout(gallerySearchTimer);
            gallerySearchTimer = setTimeout(() => refreshGallery(true), 300);
        }

        function renderGalleryCardHtml(item) {
            const firstName = (item.display_names || 'Peserta').trim().split(' ')[0];
            const payload = {
                id: item.id,
                rendered_photo_url: item.rendered_photo_url,
                checkin_type: item.checkin_type,
                participant_type: item.participant_type,
                participant_gender: item.participant_gender,
                members_count: (item.members || []).length,
                display_names: item.display_names,
                school_name: item.school_name,
                checked_in_at: item.checked_in_at,
                greeting_message: item.greeting_message,
                pose_tag: item.pose_tag || 'Natal Pembda 2026',
                likes_count: item.likes_count || 0,
                greeting_likes_count: item.greeting_likes_count || 0,
                liked: Boolean(item.liked),
                greeting_liked: Boolean(item.greeting_liked),
                winner_category_label: item.winner_category_label,
                member_names: (item.members || []).map(m => m.name),
            };
            const jsonAttr = escapeHtml(JSON.stringify(payload));
            return `
                <button type="button" onclick="openGalleryLightbox(${item.id})" data-gallery-item="${jsonAttr}"
                        class="gallery-thumb-card group relative block w-full mb-[2px] break-inside-avoid overflow-hidden text-left focus:outline-none">
                    <img src="${item.rendered_photo_url}" alt="Foto Natal" loading="lazy" class="w-full h-auto block group-hover:scale-[1.03] transition duration-200">
                    ${item.checkin_type === 'grup' ? `<span class="absolute top-1 left-1 px-1 py-0.5 rounded bg-black/70 text-[9px] font-extrabold text-amber-300">👥${(item.members || []).length}</span>` : ''}
                    ${item.winner_category_label ? '<span class="absolute top-1 right-1 px-1 py-0.5 rounded bg-amber-400 text-slate-950 text-[9px] font-black">🏆</span>' : ''}
                    <div class="absolute inset-x-0 bottom-0 px-1.5 py-1 bg-gradient-to-t from-black/85 via-black/45 to-transparent flex items-center justify-between gap-1">
                        <span class="text-[9px] font-bold text-white truncate drop-shadow">${escapeHtml(firstName)}</span>
                        <span class="text-[9px] font-extrabold shrink-0 flex items-center gap-1 drop-shadow">
                            <span class="${item.checkin_type === 'grup' ? 'text-rose-300' : 'text-emerald-300'}">${item.checkin_type === 'grup' ? '🎅' : '🎄'}<span class="thumb-like-${item.id}">${item.likes_count || 0}</span></span>
                            <span class="text-amber-300">🔔<span class="thumb-glike-${item.id}">${item.greeting_likes_count || 0}</span></span>
                        </span>
                    </div>
                </button>
            `;
        }

        async function refreshGallery(reset = true) {
            if (reset) galleryPage = 1;
            const q = (document.getElementById('galSearch')?.value || '').trim();
            const school_id = document.getElementById('galSchool').value;
            const checkin_type = document.getElementById('galType').value;
            const participant_type = document.getElementById('galRole')?.value || '';
            const gender = document.getElementById('galGender')?.value || '';
            const sort = document.getElementById('galSort').value;
            const params = new URLSearchParams({ q, school_id, checkin_type, participant_type, gender, sort, page: galleryPage, per_page: 12 });
            const btn = document.getElementById('galleryLoadMoreBtn');
            if (btn) btn.disabled = true;
            try {
                const data = await (await fetch(`${ROUTES.gallery}?${params.toString()}`)).json();
                const items = data.items || [];
                galleryHasMore = Boolean(data.has_more);
                if (typeof data.total === 'number' && !q && !school_id && !checkin_type && !participant_type && !gender) {
                    document.getElementById('statPhotos').textContent = data.total;
                }
                const grid = document.getElementById('galleryGrid');
                if (reset && !items.length) {
                    grid.innerHTML = '<div class="glass-card rounded-3xl p-8 text-center text-xs text-slate-300" style="column-span: all;">Belum ada foto sesuai pencarian / filter ini.</div>';
                } else if (reset) {
                    grid.innerHTML = items.map(renderGalleryCardHtml).join('');
                } else {
                    grid.insertAdjacentHTML('beforeend', items.map(renderGalleryCardHtml).join(''));
                }
                document.getElementById('galleryLoadMoreWrap')?.classList.toggle('hidden', !galleryHasMore);
            } catch (e) {} finally { if (btn) btn.disabled = false; }
        }

        function loadMoreGallery() {
            if (!galleryHasMore) return;
            galleryPage += 1;
            refreshGallery(false);
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
        }
    </script>
</body>
</html>
