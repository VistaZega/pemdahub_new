<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Natal PembdaHUB {{ $eventYear }} — Absensi & Photo Studio</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Dancing+Script:wght@700&family=Playfair+Display:ital,wght@0,700;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: radial-gradient(circle at top, #450a0a 0%, #1c0a0a 45%, #090d16 100%);
            color: #f8fafc;
            min-height: 100vh;
            -webkit-tap-highlight-color: transparent;
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(251, 191, 36, 0.22);
        }
        .gold-gradient {
            background: linear-gradient(135deg, #f59e0b 0%, #fde68a 50%, #d97706 100%);
        }
        .christmas-btn {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            box-shadow: 0 8px 24px rgba(220, 38, 38, 0.35);
        }
        .christmas-btn:active { transform: scale(0.98); }
        .chip-active {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #0f172a;
            border-color: #fde68a;
            font-weight: 800;
        }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        /* Subtle animated snow in background */
        .snow-bg {
            position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden;
        }
        .snowflake {
            position: absolute; top: -10px; color: rgba(255,255,255,0.45);
            animation: fall linear infinite; user-select: none;
        }
        @keyframes fall {
            0% { transform: translateY(-10vh) rotate(0deg); opacity: 0.7; }
            100% { transform: translateY(105vh) rotate(360deg); opacity: 0.1; }
        }
        /* Landscape Optimization: free up vertical space & widen layout */
        body.is-landscape-mode #natalMain {
            max-width: 56rem !important;
        }
        @media (orientation: landscape) and (max-height: 540px) {
            #natalHeader {
                position: relative !important;
            }
            #natalHeader .header-top-row {
                padding-top: 0.35rem !important;
                padding-bottom: 0.35rem !important;
            }
            #natalHeader .header-tabs-row {
                padding-bottom: 0.35rem !important;
            }
            #natalMain {
                max-width: 56rem !important;
                padding-top: 0.5rem !important;
            }
        }
    </style>
</head>
<body class="pb-24">
    <div class="snow-bg" id="snowBg" aria-hidden="true"></div>

    {{-- TOP HEADER --}}
    <header id="natalHeader" class="sticky top-0 z-40 bg-slate-950/85 backdrop-blur-md border-b border-amber-400/20">
        <div class="header-top-row max-w-xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Yayasan" class="w-9 h-9 rounded-full object-contain bg-white/95 p-0.5 shrink-0 shadow">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300 truncate">Natal Pembda Nias {{ $eventYear }}</span>
                        @if($isTestMode)
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-500/20 text-amber-300 border border-amber-400/40">TEST</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-300 truncate">Absensi, Photo Studio & Ucapan</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <div class="text-right hidden sm:block">
                    <div class="text-[11px] text-emerald-300 font-bold"><i class="fas fa-users mr-1"></i><span id="statParticipants">{{ $stats['total_participants'] }}</span> Hadir</div>
                </div>
                @auth
                    @php
                        $dashUrl = match(Auth::user()->role) {
                            'siswa' => route('siswa.dashboard'),
                            'guru', 'pegawai' => route('guru.dashboard'),
                            'superadmin', 'super_admin', 'admin', 'admin_sekolah', 'kepala_sekolah' => route('admin.dashboard'),
                            default => url('/'),
                        };
                    @endphp
                    <a href="{{ $dashUrl }}" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-white border border-white/15">
                        <i class="fas fa-arrow-left mr-1"></i>Portal
                    </a>
                @else
                    <a href="{{ url('/') }}" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-white border border-white/15">
                        <i class="fas fa-home mr-1"></i>Beranda
                    </a>
                @endauth
            </div>
        </div>

        {{-- 3 MAIN TABS --}}
        <div class="header-tabs-row max-w-xl mx-auto px-4 pb-2.5">
            <div class="grid grid-cols-3 gap-1.5 bg-slate-900/90 p-1 rounded-2xl border border-white/10">
                <button type="button" onclick="switchTab('studio')" id="tabBtn-studio"
                        class="tab-btn py-2 px-2 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-camera-retro"></i><span>Photo Studio</span>
                </button>
                <button type="button" onclick="switchTab('kartu')" id="tabBtn-kartu"
                        class="tab-btn py-2 px-2 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-gift"></i><span>Kartu & Share</span>
                </button>
                <button type="button" onclick="switchTab('galeri')" id="tabBtn-galeri"
                        class="tab-btn py-2 px-2 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5">
                    <i class="fas fa-images"></i><span>Galeri (<span id="statPhotos">{{ $stats['total_photos'] }}</span>)</span>
                </button>
            </div>
        </div>
    </header>

    <main id="natalMain" class="relative z-10 max-w-xl mx-auto px-4 pt-4 space-y-4 transition-all">
        {{-- STATUS BANNER --}}
        @if(!$canSubmit)
            <div class="glass-card rounded-2xl p-3.5 border-amber-400/50 bg-amber-950/40 text-amber-100 text-xs flex items-start gap-3">
                <i class="fas fa-calendar-alt text-amber-400 text-lg mt-0.5"></i>
                <div>
                    <p class="font-extrabold text-amber-300">Acara Perayaan Natal: {{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</p>
                    <p class="text-amber-100/80 mt-0.5">Anda tetap dapat mencoba Studio Foto & melihat Galeri. Pengiriman absensi resmi aktif sepanjang hari tanggal acara.</p>
                </div>
            </div>
        @endif

        {{-- TOAST NOTIFICATION --}}
        <div id="toastBox" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-50 max-w-sm w-[92%] px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold flex items-center gap-2.5"></div>

        {{-- ================================================================= --}}
        {{-- TAB 1: INTERACTIVE NATAL PHOTO STUDIO & ABSENSI (CRUD)            --}}
        {{-- ================================================================= --}}
        <section id="tab-studio" class="space-y-4">
            {{-- Edit Mode Indicator --}}
            <div id="editBanner" class="hidden glass-card rounded-2xl p-3 border-amber-400/60 bg-amber-900/30 flex items-center justify-between gap-2">
                <div class="text-xs font-bold text-amber-200">
                    <i class="fas fa-pen-to-square mr-1.5 text-amber-400"></i>Mode Edit Foto Natal
                </div>
                <button type="button" onclick="cancelEditMode()" class="px-2.5 py-1 rounded-lg bg-white/10 text-[11px] font-bold text-white hover:bg-white/20">
                    Batal Edit
                </button>
            </div>

            {{-- STEP 1: TAKE PHOTO & LIVE CANVAS PREVIEW --}}
            <div class="glass-card rounded-3xl p-4 space-y-3.5 shadow-xl">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 text-[11px] font-black inline-flex items-center justify-center">1</span>
                            Ambil / Unggah Foto Natal
                        </h2>
                        <p class="text-[11px] text-slate-300">Bebas jarak GPS & bebas jam masuk — langsung tercatat Hadir!</p>
                    </div>
                    {{-- Aspect Ratio Switcher: Story 9:16 | Feed 1:1 | Landscape 16:9 --}}
                    <div class="flex items-center bg-slate-900 rounded-xl p-0.5 border border-white/10 text-[11px] font-bold shrink-0">
                        <button type="button" onclick="setRatio('9:16')" id="ratioBtn-916" class="px-2 py-1 rounded-lg chip-active" title="Story / TikTok">9:16</button>
                        <button type="button" onclick="setRatio('1:1')" id="ratioBtn-11" class="px-2 py-1 rounded-lg text-slate-300" title="Feed IG / FB">1:1</button>
                        <button type="button" onclick="setRatio('16:9')" id="ratioBtn-169" class="px-2 py-1 rounded-lg text-slate-300" title="Landscape / Grup">16:9</button>
                    </div>
                </div>

                {{-- Hidden File Inputs --}}
                <input type="file" id="cameraInput" accept="image/*" capture="user" class="hidden" onchange="handlePhotoSelected(event)">
                <input type="file" id="galleryInput" accept="image/*" class="hidden" onchange="handlePhotoSelected(event)">

                {{-- Empty State / Take Photo Buttons --}}
                <div id="photoEmptyState" class="rounded-2xl border-2 border-dashed border-amber-400/40 bg-slate-900/60 p-6 text-center space-y-3 transition-all">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-red-600 to-amber-500 flex items-center justify-center text-3xl shadow-lg">
                        🎄
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-white">Siap Berpose untuk Natal Pembda?</p>
                        <p class="text-xs text-slate-300 mt-0.5">Bisa foto sendiri atau foto bareng teman/kelas/guru!</p>
                        <div id="ratioHintBadge" class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/35 text-[11px] font-bold text-amber-200">
                            📱 Mode Story 9:16 (Vertikal • WA Status / IG Story / TikTok)
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" onclick="openPhotoPicker('cameraInput')"
                                class="christmas-btn py-3 px-3 rounded-2xl text-xs font-extrabold text-white flex items-center justify-center gap-2">
                            <i class="fas fa-camera text-sm"></i><span>Kamera HP</span>
                        </button>
                        <button type="button" onclick="openPhotoPicker('galleryInput')"
                                class="py-3 px-3 rounded-2xl text-xs font-extrabold bg-amber-400 hover:bg-amber-300 text-slate-950 flex items-center justify-center gap-2">
                            <i class="fas fa-images text-sm"></i><span>Galeri HP</span>
                        </button>
                    </div>
                </div>

                {{-- Live Canvas Container --}}
                <div id="canvasPreviewWrap" class="hidden space-y-3">
                    <div id="canvasFrameBox" class="relative mx-auto rounded-2xl overflow-hidden shadow-2xl border border-amber-400/40 bg-slate-950 transition-all" style="max-width: 340px;">
                        <canvas id="studioCanvas" class="w-full h-auto block"></canvas>
                    </div>

                    {{-- CRUD Quick Actions for Photo --}}
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <button type="button" onclick="openPhotoPicker('cameraInput')"
                                class="px-3 py-1.5 rounded-xl bg-red-600/90 hover:bg-red-600 text-[11px] font-bold text-white flex items-center gap-1.5">
                            <i class="fas fa-camera-rotate"></i>Retake Kamera
                        </button>
                        <button type="button" onclick="openPhotoPicker('galleryInput')"
                                class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white flex items-center gap-1.5">
                            <i class="fas fa-image"></i>Ganti Foto
                        </button>
                        <button type="button" onclick="rotatePhoto90()"
                                class="px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/40 text-[11px] font-bold text-amber-200 flex items-center gap-1.5">
                            <i class="fas fa-rotate-right"></i>Putar 90°
                        </button>
                        <button type="button" onclick="resetPhotoPosition()"
                                class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-[11px] font-bold text-slate-200 flex items-center gap-1.5">
                            <i class="fas fa-arrows-to-dot"></i>Reset
                        </button>
                        <button type="button" onclick="clearSelectedPhoto()"
                                class="px-3 py-1.5 rounded-xl bg-rose-950/80 hover:bg-rose-900 text-[11px] font-bold text-rose-300 border border-rose-500/30 flex items-center gap-1.5">
                            <i class="fas fa-trash"></i>Hapus
                        </button>
                    </div>

                    {{-- Zoom & Pan Sliders --}}
                    <div class="grid grid-cols-3 gap-2 bg-slate-900/80 p-2.5 rounded-2xl border border-white/10 text-[10px] font-bold text-slate-300">
                        <label class="space-y-1">
                            <span><i class="fas fa-magnifying-glass-plus text-amber-400 mr-1"></i>Zoom</span>
                            <input type="range" id="ctrlZoom" min="1" max="2.2" step="0.05" value="1" oninput="updateEditor()" class="w-full accent-amber-400">
                        </label>
                        <label class="space-y-1">
                            <span><i class="fas fa-arrows-left-right text-amber-400 mr-1"></i>Geser X</span>
                            <input type="range" id="ctrlOffsetX" min="-50" max="50" step="1" value="0" oninput="updateEditor()" class="w-full accent-amber-400">
                        </label>
                        <label class="space-y-1">
                            <span><i class="fas fa-arrows-up-down text-amber-400 mr-1"></i>Geser Y</span>
                            <input type="range" id="ctrlOffsetY" min="-50" max="50" step="1" value="0" oninput="updateEditor()" class="w-full accent-amber-400">
                        </label>
                    </div>
                </div>
            </div>

            {{-- STEP 2: EDITOR FRAME, EFFECT, OVERLAY & STIKER --}}
            <div class="glass-card rounded-3xl p-4 space-y-4">
                <h2 class="text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                    <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 text-[11px] font-black inline-flex items-center justify-center">2</span>
                    Frame, Effect & Stiker Natal
                </h2>

                {{-- 4 Frames --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-slate-300 uppercase tracking-wider">Pilih Bingkai / Frame</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" onclick="setFrame('royal_christmas')" data-frame="royal_christmas"
                                class="frame-btn p-2.5 rounded-2xl border border-white/15 bg-slate-900/70 text-left transition chip-active">
                            <div class="text-xs font-extrabold">👑 Royal Natal</div>
                            <div class="text-[10px] opacity-80">Merah & Emas</div>
                        </button>
                        <button type="button" onclick="setFrame('starry_pembda')" data-frame="starry_pembda"
                                class="frame-btn p-2.5 rounded-2xl border border-white/15 bg-slate-900/70 text-left transition text-slate-200">
                            <div class="text-xs font-extrabold">🌌 Starry Night</div>
                            <div class="text-[10px] opacity-80">Biru Yayasan</div>
                        </button>
                        <button type="button" onclick="setFrame('retro_polaroid')" data-frame="retro_polaroid"
                                class="frame-btn p-2.5 rounded-2xl border border-white/15 bg-slate-900/70 text-left transition text-slate-200">
                            <div class="text-xs font-extrabold">📷 Polaroid</div>
                            <div class="text-[10px] opacity-80">Estetik Gen-Z</div>
                        </button>
                        <button type="button" onclick="setFrame('magazine_cover')" data-frame="magazine_cover"
                                class="frame-btn p-2.5 rounded-2xl border border-white/15 bg-slate-900/70 text-left transition text-slate-200">
                            <div class="text-xs font-extrabold">📰 Magazine</div>
                            <div class="text-[10px] opacity-80">Poster Cover</div>
                        </button>
                    </div>
                </div>

                {{-- 5 Filters --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-slate-300 uppercase tracking-wider">Filter Warna & Kecerahan</label>
                    <div class="flex gap-1.5 overflow-x-auto hide-scrollbar pb-1">
                        @foreach([
                            'original' => 'Original',
                            'warm_glow' => '✨ Warm Glow',
                            'festive_crisp' => '🎄 Festive Crisp',
                            'snowy_soft' => '❄️ Snowy Soft',
                            'vintage_film' => '🎞️ Vintage',
                        ] as $fKey => $fLabel)
                            <button type="button" onclick="setFilter('{{ $fKey }}')" data-filter="{{ $fKey }}"
                                    class="filter-btn shrink-0 px-3 py-1.5 rounded-xl border border-white/15 bg-slate-900/70 text-[11px] font-bold text-slate-200 {{ $fKey === 'original' ? 'chip-active' : '' }}">
                                {{ $fLabel }}
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3 pt-1">
                        <span class="text-[11px] font-bold text-slate-300 shrink-0"><i class="fas fa-sun text-amber-400 mr-1"></i>Cahaya</span>
                        <input type="range" id="ctrlBrightness" min="80" max="130" step="2" value="100" oninput="updateEditor()" class="w-full accent-amber-400">
                    </div>
                </div>

                {{-- Visual Overlays & Stickers --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-slate-300 uppercase tracking-wider">Effect Overlay & Stiker</label>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="toggleOpt('snow')" id="opt-snow" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold chip-active">❄️ Salju</button>
                        <button type="button" onclick="toggleOpt('bokeh')" id="opt-bokeh" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold chip-active">✨ Bokeh Emas</button>
                        <button type="button" onclick="toggleOpt('vignette')" id="opt-vignette" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold bg-slate-900/70 text-slate-200">🌟 Vignette</button>
                        <button type="button" onclick="toggleOpt('sticker_star')" id="opt-sticker_star" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold chip-active">⭐ Bintang</button>
                        <button type="button" onclick="toggleOpt('sticker_tree')" id="opt-sticker_tree" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold bg-slate-900/70 text-slate-200">🎄 Pohon Natal</button>
                        <button type="button" onclick="toggleOpt('sticker_santa')" id="opt-sticker_santa" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold bg-slate-900/70 text-slate-200">🎅 Santa</button>
                        <button type="button" onclick="toggleOpt('show_unit_badge')" id="opt-show_unit_badge" class="px-3 py-1.5 rounded-xl border border-white/15 text-[11px] font-bold chip-active">🏫 Badge Unit</button>
                    </div>
                </div>
            </div>

            {{-- STEP 3: TEKS & STYLE DI FOTO + UCAPAN NATAL --}}
            <div class="glass-card rounded-3xl p-4 space-y-3.5">
                <h2 class="text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                    <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 text-[11px] font-black inline-flex items-center justify-center">3</span>
                    Teks di Foto, Style & Ucapan Natal
                </h2>

                {{-- Overlay Text Input --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-slate-300">Teks Judul pada Foto Hasil</label>
                    <input type="text" id="ctrlOverlayText" maxlength="70" value="Selamat Hari Natal 2026" oninput="updateEditor()"
                           placeholder="Contoh: Merry Christmas Keluarga Pembda!"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-white/15 text-sm text-white font-bold focus:outline-none focus:border-amber-400">
                </div>

                {{-- Text Style Controls --}}
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Font Teks</label>
                        <select id="ctrlFont" onchange="updateEditor()" class="mt-1 w-full px-2.5 py-2 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                            <option value="Plus Jakarta Sans">Modern Bold</option>
                            <option value="Playfair Display">Elegan Serif</option>
                            <option value="Dancing Script">Tulisan Tangan</option>
                            <option value="Cinzel">Klasik Royal</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Warna & Latar Teks</label>
                        <select id="ctrlTextStyle" onchange="updateEditor()" class="mt-1 w-full px-2.5 py-2 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                            <option value="gold_glass">Emas + Pita Glass</option>
                            <option value="white_glass">Putih + Pita Glass</option>
                            <option value="red_gold">Putih + Pita Merah</option>
                            <option value="gold_clean">Emas Tanpa Pita</option>
                            <option value="white_clean">Putih Tanpa Pita</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 items-center">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Posisi Teks</label>
                        <div class="grid grid-cols-3 gap-1 mt-1">
                            <button type="button" onclick="setTextPos('top')" data-tpos="top" class="tpos-btn py-1.5 rounded-lg border border-white/15 bg-slate-900 text-[11px] font-bold text-slate-200">Atas</button>
                            <button type="button" onclick="setTextPos('center')" data-tpos="center" class="tpos-btn py-1.5 rounded-lg border border-white/15 bg-slate-900 text-[11px] font-bold text-slate-200">Tengah</button>
                            <button type="button" onclick="setTextPos('bottom')" data-tpos="bottom" class="tpos-btn py-1.5 rounded-lg border border-white/15 bg-slate-900 text-[11px] font-bold chip-active">Bawah</button>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase">Ukuran Teks</label>
                        <input type="range" id="ctrlFontSize" min="28" max="68" step="2" value="44" oninput="updateEditor()" class="mt-2.5 w-full accent-amber-400">
                    </div>
                </div>

                {{-- Greeting Message + Quick Ideas --}}
                <div class="space-y-1.5 pt-2 border-t border-white/10">
                    <div class="flex items-center justify-between">
                        <label class="text-[11px] font-bold text-amber-200">Ucapan Selamat Natal <span class="text-rose-400">*</span> (Ikut Doorprize Ucapan Terbaik!)</label>
                    </div>
                    <textarea id="ctrlGreeting" rows="3" maxlength="500" oninput="updateEditor()"
                              placeholder="Tulis ucapan Selamat Natal terbaikmu untuk Keluarga Besar Yayasan Perguruan Pembda Nias..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-white/15 text-xs sm:text-sm text-white focus:outline-none focus:border-amber-400"></textarea>

                    {{-- Inspirasi Ucapan Cepat --}}
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold text-slate-400">💡 Butuh Ide Ucapan? Klik untuk isi cepat (lalu edit sesukamu):</span>
                        <div class="flex gap-1.5 overflow-x-auto hide-scrollbar pb-1">
                            @foreach([
                                'Damai Natal' => 'Selamat Hari Natal 2026! Kiranya damai sejahtera, sukacita, dan kasih Kristus senantiasa menyertai seluruh Keluarga Besar Yayasan Perguruan Pembda Nias.',
                                'Terima Kasih Guru' => 'Selamat Natal 2026 untuk Bapak/Ibu Guru tercinta dan seluruh teman-teman Pembda! Terima kasih atas bimbingan dan kasih sepanjang tahun ini.',
                                'Harapan 2027' => 'Merry Christmas 2026! Semoga terang Natal membawa semangat baru, prestasi gemilang, dan masa depan yang cerah bagi kita semua di tahun 2027.',
                                'Santai & Ceria' => 'Selamat Natal gengs Pembda! Semoga makin kompak, makin berprestasi, dan sukacita Natal penuh di hati kita semua!',
                                'Doa Keluarga Besar' => 'Kemuliaan bagi Allah di tempat yang mahatinggi dan damai sejahtera di bumi. Selamat merayakan Natal bersama Keluarga Besar Perguruan Pembda Nias!',
                            ] as $ideaTitle => $ideaText)
                                <button type="button" onclick="applyGreetingIdea(@js($ideaText))"
                                        class="shrink-0 px-2.5 py-1 rounded-lg bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/30 text-[11px] font-bold text-amber-200">
                                    {{ $ideaTitle }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Pose Challenge Tag --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-slate-300">Kategori Pose Foto (Opsional)</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['Selfie Ceria', 'Kompak Sekelas', 'Bareng Wali Kelas', 'OOTD Natal', 'Pose Lucu & Kreatif', 'Keluarga Besar Guru'] as $pose)
                            <button type="button" onclick="setPose(@js($pose))" data-pose="{{ $pose }}"
                                    class="pose-btn px-2.5 py-1 rounded-xl border border-white/15 bg-slate-900/70 text-[11px] font-bold text-slate-200">
                                {{ $pose }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- STEP 4: TAKE / TAG ANGGOTA GRUP (CRUD ANGGOTA) --}}
            <div class="glass-card rounded-3xl p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 text-[11px] font-black inline-flex items-center justify-center">4</span>
                        Peserta Hadir & Tag Anggota Grup
                    </h2>
                    <div class="flex items-center bg-slate-900 rounded-xl p-0.5 border border-white/10 text-[11px] font-bold">
                        <button type="button" onclick="setCheckinMode('mandiri')" id="modeBtn-mandiri" class="px-2.5 py-1 rounded-lg chip-active">Mandiri</button>
                        <button type="button" onclick="setCheckinMode('grup')" id="modeBtn-grup" class="px-2.5 py-1 rounded-lg text-slate-300">Grup</button>
                    </div>
                </div>

                <p class="text-[11px] text-slate-300">
                    Semua nama yang ditandai di bawah ini otomatis tercatat <strong class="text-emerald-300">HADIR</strong> di Absensi PembdaHUB hari ini.
                </p>

                {{-- Selected Members Chips --}}
                <div id="selectedMembersBox" class="flex flex-wrap gap-1.5 min-h-[38px] p-2 rounded-2xl bg-slate-900/70 border border-white/10">
                    <span class="text-xs text-slate-400 italic self-center px-1">Belum ada peserta dipilih...</span>
                </div>

                {{-- Member Search Box --}}
                <div class="space-y-2 pt-1">
                    <div class="grid grid-cols-2 gap-2">
                        <select id="searchMemberType" onchange="triggerMemberSearch()" class="px-3 py-2 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                            <option value="student">👨‍🎓 Cari Siswa</option>
                            <option value="employee">👩‍🏫 Cari Guru / Pegawai</option>
                        </select>
                        <select id="searchSchoolId" onchange="triggerMemberSearch()" class="px-3 py-2 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                            <option value="">Semua Unit Sekolah</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" id="searchMemberQuery" oninput="debouncedMemberSearch()"
                               placeholder="Ketik nama siswa / kelas / NIS / nama guru untuk menandai..."
                               class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-slate-900/90 border border-white/15 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div id="searchResultsBox" class="hidden max-h-52 overflow-y-auto rounded-2xl bg-slate-950 border border-amber-400/30 divide-y divide-white/10"></div>
                </div>
            </div>

            {{-- STEP 5: LAUNCHING FOTO BUTTON --}}
            <div class="pt-1">
                <button type="button" id="launchBtn" onclick="launchNatalPhoto()"
                        class="w-full py-4 px-5 rounded-2xl christmas-btn text-white font-black text-sm sm:text-base tracking-wide flex items-center justify-center gap-2.5 border border-amber-300/40 disabled:opacity-50">
                    <i class="fas fa-rocket text-amber-300"></i>
                    <span id="launchBtnText">LAUNCH FOTO & ABSEN HADIR</span>
                </button>
                <p class="text-center text-[11px] text-slate-400 mt-2">
                    Foto hasil editan akan disimpan, tayang di Galeri Natal, dan kehadiran langsung tersinkron ke PembdaHUB.
                </p>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- TAB 2: KARTU NATAL SAYA & SHARE (WA / FB / IG / TIKTOK)           --}}
        {{-- ================================================================= --}}
        <section id="tab-kartu" class="hidden space-y-4">
            <div id="myCardEmpty" class="{{ $myCheckin ? 'hidden' : '' }} glass-card rounded-3xl p-8 text-center space-y-3">
                <div class="text-4xl">🎁</div>
                <h3 class="text-base font-extrabold text-amber-300">Belum Ada Kartu Natal</h3>
                <p class="text-xs text-slate-300">Ambil foto & tulis ucapan di tab <strong>Photo Studio</strong> untuk membuat Kartu Natal sekaligus mencatat kehadiranmu.</p>
                <button type="button" onclick="switchTab('studio')" class="christmas-btn px-5 py-2.5 rounded-xl text-xs font-extrabold text-white">
                    <i class="fas fa-camera mr-1.5"></i>Buka Photo Studio
                </button>
            </div>

            <div id="myCardContent" class="{{ $myCheckin ? '' : 'hidden' }} space-y-4">
                <div class="glass-card rounded-3xl p-4 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-extrabold inline-flex items-center gap-1.5">
                            <i class="fas fa-check-circle"></i> Tercatat Hadir di PembdaHUB
                        </span>
                        <span id="myCardTime" class="text-[11px] font-bold text-slate-300">
                            {{ $myCheckin?->checked_in_at?->format('H:i') }} WIB
                        </span>
                    </div>

                    {{-- Rendered Final Photo --}}
                    <div class="relative mx-auto rounded-2xl overflow-hidden shadow-2xl border border-amber-400/40 bg-slate-950" style="max-width: 340px;">
                        <img id="myCardImg" src="{{ $myCheckin?->rendered_photo_url }}" alt="Kartu Natal Saya" class="w-full h-auto block">
                    </div>

                    {{-- Greeting & Members Summary --}}
                    <div class="bg-slate-900/80 rounded-2xl p-3.5 border border-white/10 space-y-2">
                        <p id="myCardGreeting" class="text-xs sm:text-sm text-amber-100 italic font-medium leading-relaxed">
                            "{{ $myCheckin?->greeting_message }}"
                        </p>
                        <div id="myCardMembers" class="flex flex-wrap gap-1.5 pt-1">
                            @if($myCheckin)
                                @foreach($myCheckin->members as $m)
                                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-[11px] font-bold text-slate-200">{{ $m->member_name }}</span>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    {{-- SHARE BUTTONS (WA / FB / IG / TIKTOK) --}}
                    <div class="space-y-2">
                        <button type="button" onclick="shareMyCard()"
                                class="w-full py-3.5 px-4 rounded-2xl gold-gradient text-slate-950 font-black text-sm flex items-center justify-center gap-2 shadow-lg">
                            <i class="fas fa-share-nodes text-base"></i>
                            <span>Bagikan ke WA / IG / FB / TikTok</span>
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="downloadMyCard()"
                                    class="py-2.5 px-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-extrabold text-white flex items-center justify-center gap-1.5">
                                <i class="fas fa-download text-amber-300"></i><span>Simpan Gambar HD</span>
                            </button>
                            <button type="button" onclick="copyShareCaption()"
                                    class="py-2.5 px-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-extrabold text-white flex items-center justify-center gap-1.5">
                                <i class="fas fa-copy text-amber-300"></i><span>Salin Caption</span>
                            </button>
                        </div>
                        <p class="text-[10px] text-center text-slate-400">
                            Tips TikTok/IG Story: klik <strong>Simpan Gambar HD</strong> lalu <strong>Salin Caption</strong>, unggah langsung dari galeri HP!
                        </p>
                    </div>

                    {{-- CRUD ACTIONS ON LAUNCHED CARD --}}
                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/10">
                        <button type="button" onclick="editMyCard()"
                                class="py-2 px-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/40 text-amber-200 text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i class="fas fa-pen"></i><span>Edit Ulang</span>
                        </button>
                        <button type="button" onclick="startNewGroupPhoto()"
                                class="py-2 px-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-200 text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i class="fas fa-users"></i><span>Foto Grup Baru</span>
                        </button>
                        <button type="button" onclick="deleteMyCard()"
                                class="py-2 px-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 border border-rose-400/40 text-rose-300 text-[11px] font-extrabold flex items-center justify-center gap-1">
                            <i class="fas fa-trash"></i><span>Hapus</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- TAB 3: GALERI LIVE & UCAPAN NATAL (+ SEARCH & LOAD MORE 1500+)    --}}
        {{-- ================================================================= --}}
        <section id="tab-galeri" class="hidden space-y-3.5">
            <div class="glass-card rounded-2xl p-3 space-y-2">
                <div class="relative">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="galSearch" oninput="debouncedGallerySearch()"
                           placeholder="Cari nama siswa, kelas, guru, atau ucapan..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-900 border border-white/15 text-xs text-white focus:outline-none focus:border-amber-400">
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select id="galSchool" onchange="refreshGallery(true)" class="flex-1 min-w-[125px] px-2.5 py-1.5 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                        <option value="">Semua Unit</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                        @endforeach
                    </select>
                    <select id="galType" onchange="refreshGallery(true)" class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                        <option value="">Semua</option>
                        <option value="mandiri">Mandiri</option>
                        <option value="grup">Grup</option>
                    </select>
                    <select id="galSort" onchange="refreshGallery(true)" class="px-2.5 py-1.5 rounded-xl bg-slate-900 border border-white/15 text-xs font-bold text-white">
                        <option value="latest">Terbaru</option>
                        <option value="popular">Terpopuler ❤️</option>
                    </select>
                </div>
            </div>

            <div id="galleryGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @forelse($gallery as $item)
                    <article class="glass-card rounded-2xl overflow-hidden flex flex-col">
                        <div class="relative bg-slate-950">
                            <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" loading="lazy" class="w-full h-64 object-cover">
                            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-lg bg-slate-950/75 text-[10px] font-extrabold text-amber-300 border border-amber-400/30">
                                {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ')' : '🎄 Mandiri' }}
                            </span>
                            @if($item->winner_category_label)
                                <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black shadow">
                                    🏆 {{ $item->winner_category_label }}
                                </span>
                            @endif
                        </div>
                        <div class="p-3 space-y-2 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-xs font-extrabold text-white line-clamp-1">{{ $item->display_names }}</div>
                                <div class="text-[10px] text-amber-300/90 font-semibold">{{ $item->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB</div>
                                <p class="text-xs text-slate-200 mt-1.5 italic line-clamp-3">"{{ $item->greeting_message }}"</p>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-white/10">
                                <span class="text-[10px] text-slate-400 font-semibold">{{ $item->pose_tag ?: 'Natal Pembda 2026' }}</span>
                                <button type="button" onclick="toggleLike({{ $item->id }}, this)"
                                        class="px-2.5 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1 transition {{ in_array($item->id, $likedIds) ? 'bg-rose-500/25 text-rose-300 border border-rose-400/40' : 'bg-white/10 text-slate-200 hover:bg-white/20' }}">
                                    <i class="fas fa-heart {{ in_array($item->id, $likedIds) ? 'text-rose-400' : 'text-slate-400' }}"></i>
                                    <span class="like-count">{{ $item->likes_count }}</span>
                                </button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full glass-card rounded-3xl p-8 text-center text-xs text-slate-300">
                        Jadilah yang pertama meluncurkan Foto & Ucapan Natal Keluarga Besar Pembda Nias! 🎄
                    </div>
                @endforelse
            </div>

            {{-- Load More Button (Scalable Pagination) --}}
            <div id="galleryLoadMoreWrap" class="{{ !empty($galleryHasMore) ? '' : 'hidden' }} text-center pt-2">
                <button type="button" id="galleryLoadMoreBtn" onclick="loadMoreGallery()"
                        class="px-6 py-2.5 rounded-2xl bg-amber-400/20 hover:bg-amber-400/30 border border-amber-400/50 text-amber-200 text-xs font-extrabold inline-flex items-center gap-2">
                    <i class="fas fa-angles-down"></i><span>Muat Foto Lainnya</span>
                </button>
            </div>
        </section>
    </main>

    {{-- INITIAL STATE FROM SERVER --}}
    @php
        $myCheckinPayload = $myCheckin ? [
            'id' => $myCheckin->id,
            'checkin_type' => $myCheckin->checkin_type,
            'rendered_photo_url' => $myCheckin->rendered_photo_url,
            'raw_photo_url' => $myCheckin->raw_photo_url,
            'frame_style' => $myCheckin->frame_style,
            'filter_style' => $myCheckin->filter_style,
            'pose_tag' => $myCheckin->pose_tag,
            'editor_config' => $myCheckin->editor_config ?? [],
            'greeting_message' => $myCheckin->greeting_message,
            'display_names' => $myCheckin->display_names,
            'school_name' => $myCheckin->school?->name ?? 'Yayasan Perguruan Pembda',
            'checked_in_at' => $myCheckin->checked_in_at?->format('H:i') . ' WIB',
            'members' => $myCheckin->members->map(fn($m) => [
                'type' => $m->member_type,
                'id' => $m->member_type === 'student' ? $m->student_id : $m->employee_id,
                'name' => $m->member_name,
                'label' => $m->member_label,
                'school_id' => $m->school_id,
            ])->values(),
        ] : null;
    @endphp

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const LOGO_URL = @js(asset('images/logo-yayasan.png'));
        const CURRENT_PARTICIPANT = @js($currentParticipant);
        const INITIAL_TAB = @js($initialTab);
        const INITIAL_MODE = @js($initialMode);
        const ROUTES = {
            search: @js(route('natal.api.search-members')),
            launch: @js(route('natal.checkin.launch')),
            updateBase: @js(url('/natal/checkin')),
            deleteBase: @js(url('/natal/checkin')),
            likeBase: @js(url('/natal/like')),
            gallery: @js(route('natal.api.gallery')),
        };

        let myCheckin = @js($myCheckinPayload);
        let editingCheckinId = null;
        let rawImageObj = null;
        let rawImageDataUrl = null;
        let logoImgObj = null;
        let selectedMembers = [];
        let searchTimer = null;

        const editorState = {
            ratio: '9:16',
            frame: 'royal_christmas',
            filter: 'original',
            pose: 'Selfie Ceria',
            checkinMode: INITIAL_MODE === 'grup' ? 'grup' : 'mandiri',
            textPos: 'bottom',
            opts: {
                snow: true,
                bokeh: true,
                vignette: false,
                sticker_star: true,
                sticker_tree: false,
                sticker_santa: false,
                show_unit_badge: true,
            }
        };

        // Preload Yayasan logo for canvas
        (function preloadLogo() {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => { logoImgObj = img; if (rawImageObj) renderCanvas(); };
            img.src = LOGO_URL;
        })();

        // Decorative background snowflakes
        (function initSnowBg() {
            const box = document.getElementById('snowBg');
            for (let i = 0; i < 18; i++) {
                const el = document.createElement('div');
                el.className = 'snowflake';
                el.textContent = ['❄', '✦', '•'][i % 3];
                el.style.left = Math.random() * 100 + '%';
                el.style.fontSize = (8 + Math.random() * 12) + 'px';
                el.style.animationDuration = (7 + Math.random() * 10) + 's';
                el.style.animationDelay = (-Math.random() * 10) + 's';
                box.appendChild(el);
            }
        })();

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            if (CURRENT_PARTICIPANT) {
                selectedMembers = [CURRENT_PARTICIPANT];
                renderSelectedMembers();
            }
            setCheckinMode(editorState.checkinMode);
            setPose(editorState.pose);
            switchTab(INITIAL_TAB);
        });

        function showToast(msg, type = 'success') {
            const box = document.getElementById('toastBox');
            box.className = 'fixed bottom-5 left-1/2 -translate-x-1/2 z-50 max-w-sm w-[92%] px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold flex items-center gap-2.5 ' +
                (type === 'error'
                    ? 'bg-rose-950/95 border-rose-400/50 text-rose-100'
                    : 'bg-emerald-950/95 border-emerald-400/50 text-emerald-100');
            box.innerHTML = `<i class="fas ${type === 'error' ? 'fa-circle-exclamation text-rose-400' : 'fa-check-circle text-emerald-400'} text-base"></i><span>${msg}</span>`;
            box.classList.remove('hidden');
            clearTimeout(box._t);
            box._t = setTimeout(() => box.classList.add('hidden'), 3800);
        }

        function switchTab(tab) {
            ['studio', 'kartu', 'galeri'].forEach(t => {
                document.getElementById('tab-' + t).classList.toggle('hidden', t !== tab);
                const btn = document.getElementById('tabBtn-' + t);
                if (t === tab) {
                    btn.className = 'tab-btn py-2 px-2 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5 chip-active';
                } else {
                    btn.className = 'tab-btn py-2 px-2 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5 text-slate-300 hover:text-white';
                }
            });
            if (tab === 'galeri') {
                refreshGallery();
            }
        }

        // ====== MEMORY-SAFE PHOTO PICKER, OVERWRITE & COMPRESSION ======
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
            // Free GPU/RAM canvas & previous photo BEFORE opening native camera so Android Chrome never hits low-memory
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
                // User cancelled camera without picking a new photo
                if (!rawImageObj) {
                    document.getElementById('canvasPreviewWrap').classList.add('hidden');
                    document.getElementById('photoEmptyState').classList.remove('hidden');
                }
                return;
            }

            // Use ObjectURL (near-zero JS heap RAM) instead of FileReader base64 for 12-48MP phone cameras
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
                    tmp.width = w;
                    tmp.height = h;
                    tmp.getContext('2d').drawImage(img, 0, 0, w, h);
                    rawImageDataUrl = tmp.toDataURL('image/jpeg', 0.80);
                    // Immediately release temporary canvas buffer
                    tmp.width = 1;
                    tmp.height = 1;
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }

                const cleanImg = new Image();
                cleanImg.onload = () => {
                    rawImageObj = cleanImg;
                    document.getElementById('photoEmptyState').classList.add('hidden');
                    document.getElementById('canvasPreviewWrap').classList.remove('hidden');
                    // Auto-switch to 16:9 Landscape if photo is clearly horizontal and user hasn't picked 1:1
                    if (cleanImg.width > cleanImg.height * 1.15 && editorState.ratio === '9:16') {
                        setRatio('16:9');
                    }
                    resetPhotoPosition();
                };
                cleanImg.src = rawImageDataUrl;
            };
            img.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                showToast('Gagal membaca foto. Silakan coba ambil foto lagi.', 'error');
            };
            img.src = objectUrl;
            event.target.value = '';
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
            tmp.width = 1;
            tmp.height = 1;
            const rotated = new Image();
            rotated.onload = () => {
                rawImageObj = rotated;
                renderCanvas();
            };
            rotated.src = rawImageDataUrl;
        }

        // ====== EDITOR STATE CONTROLS ======
        function setRatio(r) {
            editorState.ratio = r;
            document.body.classList.toggle('is-landscape-mode', r === '16:9');
            document.getElementById('ratioBtn-916').className = 'px-2 py-1 rounded-lg ' + (r === '9:16' ? 'chip-active' : 'text-slate-300');
            document.getElementById('ratioBtn-11').className = 'px-2 py-1 rounded-lg ' + (r === '1:1' ? 'chip-active' : 'text-slate-300');
            document.getElementById('ratioBtn-169').className = 'px-2 py-1 rounded-lg ' + (r === '16:9' ? 'chip-active' : 'text-slate-300');
            const frameBox = document.getElementById('canvasFrameBox');
            if (frameBox) {
                frameBox.style.maxWidth = (r === '16:9') ? '100%' : '340px';
            }
            const hint = document.getElementById('ratioHintBadge');
            if (hint) {
                if (r === '16:9') {
                    hint.textContent = '🖼️ Mode Landscape 16:9 (1920×1080) — Miringkan HP saat memotret grup!';
                } else if (r === '1:1') {
                    hint.textContent = '🟦 Mode Square 1:1 (1080×1080 • Feed IG & Postingan FB)';
                } else {
                    hint.textContent = '📱 Mode Story 9:16 (Vertikal • WA Status / IG Story / TikTok)';
                }
            }
            renderCanvas();
        }

        function setFrame(f) {
            editorState.frame = f;
            document.querySelectorAll('.frame-btn').forEach(btn => {
                const active = btn.dataset.frame === f;
                btn.className = 'frame-btn p-2.5 rounded-2xl border text-left transition ' +
                    (active ? 'chip-active' : 'border-white/15 bg-slate-900/70 text-slate-200');
            });
            renderCanvas();
        }

        function setFilter(f) {
            editorState.filter = f;
            document.querySelectorAll('.filter-btn').forEach(btn => {
                const active = btn.dataset.filter === f;
                btn.className = 'filter-btn shrink-0 px-3 py-1.5 rounded-xl border text-[11px] font-bold ' +
                    (active ? 'chip-active' : 'border-white/15 bg-slate-900/70 text-slate-200');
            });
            renderCanvas();
        }

        function toggleOpt(key) {
            editorState.opts[key] = !editorState.opts[key];
            const el = document.getElementById('opt-' + key);
            el.className = 'px-3 py-1.5 rounded-xl border text-[11px] font-bold ' +
                (editorState.opts[key] ? 'chip-active' : 'border-white/15 bg-slate-900/70 text-slate-200');
            renderCanvas();
        }

        function setTextPos(pos) {
            editorState.textPos = pos;
            document.querySelectorAll('.tpos-btn').forEach(btn => {
                const active = btn.dataset.tpos === pos;
                btn.className = 'tpos-btn py-1.5 rounded-lg border text-[11px] font-bold ' +
                    (active ? 'chip-active' : 'border-white/15 bg-slate-900 text-slate-200');
            });
            renderCanvas();
        }

        function setPose(pose) {
            editorState.pose = pose;
            document.querySelectorAll('.pose-btn').forEach(btn => {
                const active = btn.dataset.pose === pose;
                btn.className = 'pose-btn px-2.5 py-1 rounded-xl border text-[11px] font-bold ' +
                    (active ? 'chip-active' : 'border-white/15 bg-slate-900/70 text-slate-200');
            });
        }

        function applyGreetingIdea(text) {
            document.getElementById('ctrlGreeting').value = text;
            updateEditor();
        }

        function updateEditor() {
            if (rawImageObj) renderCanvas();
        }

        // ====== HTML5 CANVAS RENDERING ENGINE ======
        function getCanvasFilterString() {
            const bright = parseInt(document.getElementById('ctrlBrightness').value || '100', 10);
            switch (editorState.filter) {
                case 'warm_glow': return `brightness(${bright + 4}%) contrast(106%) saturate(122%) sepia(18%)`;
                case 'festive_crisp': return `brightness(${bright + 2}%) contrast(116%) saturate(130%)`;
                case 'snowy_soft': return `brightness(${bright + 8}%) contrast(94%) saturate(88%) hue-rotate(6deg)`;
                case 'vintage_film': return `brightness(${bright - 2}%) contrast(108%) sepia(32%) saturate(90%)`;
                default: return `brightness(${bright}%)`;
            }
        }

        function drawWrappedText(ctx, text, x, y, maxWidth, lineHeight, maxLines = 3) {
            const words = (text || '').split(/\s+/).filter(Boolean);
            const lines = [];
            let current = '';
            for (const word of words) {
                const test = current ? current + ' ' + word : word;
                if (ctx.measureText(test).width > maxWidth && current) {
                    lines.push(current);
                    current = word;
                    if (lines.length >= maxLines) break;
                } else {
                    current = test;
                }
            }
            if (current && lines.length < maxLines) lines.push(current);
            lines.forEach((line, idx) => ctx.fillText(line, x, y + idx * lineHeight));
            return lines.length;
        }

        function renderCanvas() {
            if (!rawImageObj) return;
            const canvas = document.getElementById('studioCanvas');
            const isStory = editorState.ratio === '9:16';
            const isLandscape = editorState.ratio === '16:9';
            // Logical layout coordinates remain 1080/1920, scaled to 0.7x physical pixels for >50% lower mobile RAM usage!
            const SCALE = 0.7;
            const W = isLandscape ? 1920 : 1080;
            const H = isStory ? 1920 : 1080;
            canvas.width = Math.round(W * SCALE);
            canvas.height = Math.round(H * SCALE);
            const ctx = canvas.getContext('2d');
            ctx.save();
            ctx.scale(SCALE, SCALE);

            // 1. Background based on frame
            const f = editorState.frame;
            if (f === 'retro_polaroid') {
                const bg = ctx.createLinearGradient(0, 0, W, H);
                bg.addColorStop(0, '#7f1d1d');
                bg.addColorStop(1, '#1e1b4b');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            } else if (f === 'starry_pembda') {
                const bg = ctx.createLinearGradient(0, 0, 0, H);
                bg.addColorStop(0, '#0f172a');
                bg.addColorStop(1, '#1e3a8a');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            } else {
                const bg = ctx.createLinearGradient(0, 0, 0, H);
                bg.addColorStop(0, '#450a0a');
                bg.addColorStop(1, '#1c0a0a');
                ctx.fillStyle = bg;
                ctx.fillRect(0, 0, W, H);
            }

            // Define photo viewport
            let px = 0, py = 0, pw = W, ph = H;
            if (f === 'retro_polaroid') {
                // Polaroid white card (adapts for 9:16, 1:1, and 16:9 Landscape)
                const cardMargin = isLandscape ? 90 : 64;
                const cardTop = isStory ? 170 : (isLandscape ? 88 : 48);
                const cardW = W - cardMargin * 2;
                const cardH = isStory ? 1480 : (isLandscape ? 930 : 960);
                ctx.save();
                ctx.shadowColor = 'rgba(0,0,0,0.45)';
                ctx.shadowBlur = 40;
                ctx.fillStyle = '#fffdf7';
                ctx.beginPath();
                ctx.roundRect(cardMargin, cardTop, cardW, cardH, 24);
                ctx.fill();
                ctx.restore();

                px = cardMargin + 36;
                py = cardTop + 32;
                pw = cardW - 72;
                ph = isStory ? 1050 : (isLandscape ? 650 : 660);
            } else if (f === 'royal_christmas' || f === 'starry_pembda') {
                px = 36; py = 36; pw = W - 72; ph = H - 72;
            }

            // 2. Draw user photo with Zoom, Offset, and Filter
            const zoom = parseFloat(document.getElementById('ctrlZoom').value || '1');
            const offX = parseFloat(document.getElementById('ctrlOffsetX').value || '0') / 100;
            const offY = parseFloat(document.getElementById('ctrlOffsetY').value || '0') / 100;

            ctx.save();
            ctx.beginPath();
            ctx.roundRect(px, py, pw, ph, f === 'magazine_cover' ? 0 : 28);
            ctx.clip();

            ctx.filter = getCanvasFilterString();
            const imgAspect = rawImageObj.width / rawImageObj.height;
            const boxAspect = pw / ph;
            let drawW, drawH;
            if (imgAspect > boxAspect) {
                drawH = ph * zoom;
                drawW = drawH * imgAspect;
            } else {
                drawW = pw * zoom;
                drawH = drawW / imgAspect;
            }
            const dx = px + (pw - drawW) / 2 + offX * pw;
            const dy = py + (ph - drawH) / 2 + offY * ph;
            ctx.drawImage(rawImageObj, dx, dy, drawW, drawH);
            ctx.filter = 'none';

            // 3. Overlays inside photo
            if (editorState.opts.vignette) {
                const vig = ctx.createRadialGradient(px + pw / 2, py + ph / 2, pw * 0.25, px + pw / 2, py + ph / 2, Math.max(pw, ph) * 0.72);
                vig.addColorStop(0, 'rgba(0,0,0,0)');
                vig.addColorStop(1, 'rgba(0,0,0,0.58)');
                ctx.fillStyle = vig;
                ctx.fillRect(px, py, pw, ph);
            }

            if (editorState.opts.snow) {
                ctx.fillStyle = 'rgba(255,255,255,0.75)';
                for (let i = 0; i < 65; i++) {
                    const sx = px + ((i * 197) % pw);
                    const sy = py + ((i * 313) % ph);
                    const sr = 2.5 + (i % 5) * 1.4;
                    ctx.beginPath();
                    ctx.arc(sx, sy, sr, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            if (editorState.opts.bokeh) {
                for (let i = 0; i < 24; i++) {
                    const bx = px + ((i * 271 + 40) % pw);
                    const by = py + ((i * 179 + 30) % (ph * 0.45));
                    const br = 12 + (i % 4) * 10;
                    const grad = ctx.createRadialGradient(bx, by, 1, bx, by, br);
                    grad.addColorStop(0, 'rgba(253, 224, 71, 0.48)');
                    grad.addColorStop(1, 'rgba(253, 224, 71, 0)');
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(bx, by, br, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            // Bottom gradient readability scrim for non-polaroid frames
            if (f !== 'retro_polaroid') {
                const scrim = ctx.createLinearGradient(0, py + ph * 0.55, 0, py + ph);
                scrim.addColorStop(0, 'rgba(0,0,0,0)');
                scrim.addColorStop(1, f === 'starry_pembda' ? 'rgba(15,23,42,0.88)' : 'rgba(40,6,6,0.88)');
                ctx.fillStyle = scrim;
                ctx.fillRect(px, py + ph * 0.55, pw, ph * 0.45);
            }

            ctx.restore();

            // 4. Frame Decorations & Branding Header
            const accentColor = f === 'starry_pembda' ? '#fde047' : '#fbbf24';
            if (f === 'royal_christmas' || f === 'starry_pembda') {
                ctx.strokeStyle = accentColor;
                ctx.lineWidth = 6;
                ctx.beginPath();
                ctx.roundRect(36, 36, W - 72, H - 72, 28);
                ctx.stroke();

                ctx.strokeStyle = 'rgba(253,224,71,0.35)';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.roundRect(52, 52, W - 104, H - 104, 20);
                ctx.stroke();
            }

            // Top Brand Pill + Logo (compact top-left badge in 16:9 Landscape so group faces stay unobstructed!)
            ctx.save();
            if (isLandscape) {
                const pillX = f === 'retro_polaroid' ? 126 : 62;
                const pillY = f === 'retro_polaroid' ? 22 : 58;
                ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
                ctx.strokeStyle = 'rgba(251, 191, 36, 0.7)';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.roundRect(pillX, pillY, 520, 56, 28);
                ctx.fill();
                ctx.stroke();

                if (logoImgObj) {
                    ctx.drawImage(logoImgObj, pillX + 10, pillY + 7, 42, 42);
                }
                ctx.fillStyle = '#fde68a';
                ctx.font = '800 18px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('YAYASAN PERGURUAN PEMBDA NIAS', pillX + 64, pillY + 26);
                ctx.fillStyle = '#e2e8f0';
                ctx.font = '600 14px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('NATAL KELUARGA BESAR • 17 DES 2026', pillX + 64, pillY + 46);
            } else {
                const pillY = f === 'retro_polaroid' ? (isStory ? 65 : 16) : 74;
                ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
                ctx.strokeStyle = 'rgba(251, 191, 36, 0.7)';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.roundRect(W / 2 - 330, pillY, 660, 72, 36);
                ctx.fill();
                ctx.stroke();

                if (logoImgObj) {
                    ctx.drawImage(logoImgObj, W / 2 - 314, pillY + 10, 52, 52);
                }
                ctx.fillStyle = '#fde68a';
                ctx.font = '800 22px "Plus Jakarta Sans", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('YAYASAN PERGURUAN PEMBDA NIAS', W / 2 - 246, pillY + 34);
                ctx.fillStyle = '#e2e8f0';
                ctx.font = '600 18px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('PERAYAAN NATAL KELUARGA BESAR • 17 DES 2026', W / 2 - 246, pillY + 58);
            }
            ctx.restore();

            // Magazine Cover Masthead
            if (f === 'magazine_cover') {
                ctx.save();
                ctx.fillStyle = '#fde047';
                ctx.font = '900 88px "Cinzel", serif';
                ctx.textAlign = 'center';
                ctx.shadowColor = 'rgba(0,0,0,0.65)';
                ctx.shadowBlur = 18;
                ctx.fillText('NATAL PEMBDA', W / 2, 245);
                ctx.font = '700 26px "Plus Jakarta Sans", sans-serif';
                ctx.fillStyle = '#ffffff';
                ctx.fillText('EDISI SPESIAL 17 DESEMBER 2026 • PEMBDAHUB', W / 2, 286);
                ctx.restore();
            }

            // 5. Optional Stickers
            ctx.save();
            ctx.font = '72px sans-serif';
            ctx.textAlign = 'center';
            if (editorState.opts.sticker_star) ctx.fillText('⭐', W - 110, 210);
            if (editorState.opts.sticker_tree) ctx.fillText('🎄', 110, isStory ? 230 : 210);
            if (editorState.opts.sticker_santa) ctx.fillText('🎅', W - 115, isStory ? 310 : 295);
            ctx.restore();

            // 6. Custom Overlay Text & Style
            const overlayText = (document.getElementById('ctrlOverlayText').value || '').trim();
            const fontFamily = document.getElementById('ctrlFont').value;
            const textStyle = document.getElementById('ctrlTextStyle').value;
            const fontSize = parseInt(document.getElementById('ctrlFontSize').value || '44', 10);

            if (overlayText) {
                ctx.save();
                ctx.font = `700 ${fontSize}px "${fontFamily}", sans-serif`;
                ctx.textAlign = 'center';

                let ty;
                if (f === 'retro_polaroid') {
                    ty = py + ph + (isStory ? 95 : 70);
                } else if (editorState.textPos === 'top') {
                    ty = f === 'magazine_cover' ? 370 : 260;
                } else if (editorState.textPos === 'center') {
                    ty = H * 0.52;
                } else {
                    ty = isStory ? H - 360 : H - 255;
                }

                // Background ribbon for text if selected
                if (f !== 'retro_polaroid' && !textStyle.endsWith('_clean')) {
                    const boxW = Math.min(W - 140, ctx.measureText(overlayText).width + 90);
                    ctx.fillStyle = textStyle === 'red_gold' ? 'rgba(185, 28, 28, 0.88)' : 'rgba(15, 23, 42, 0.72)';
                    ctx.strokeStyle = 'rgba(251, 191, 36, 0.75)';
                    ctx.lineWidth = 3;
                    ctx.beginPath();
                    ctx.roundRect(W / 2 - boxW / 2, ty - fontSize - 8, boxW, fontSize + 36, 22);
                    ctx.fill();
                    ctx.stroke();
                }

                ctx.fillStyle = f === 'retro_polaroid'
                    ? '#991b1b'
                    : (textStyle.startsWith('gold') ? '#fde047' : '#ffffff');
                ctx.shadowColor = f === 'retro_polaroid' ? 'transparent' : 'rgba(0,0,0,0.65)';
                ctx.shadowBlur = 12;
                ctx.fillText(overlayText, W / 2, ty, W - 180);
                ctx.restore();
            }

            // 7. Greeting Snippet & Member Names Footer
            const greeting = (document.getElementById('ctrlGreeting').value || '').trim();
            const memberNames = selectedMembers.length
                ? (selectedMembers.length <= 3
                    ? selectedMembers.map(m => m.name).join(', ')
                    : selectedMembers.slice(0, 3).map(m => m.name.split(' ')[0]).join(', ') + ` +${selectedMembers.length - 3} lainnya`)
                : 'Keluarga Besar Pembda Nias';
            const unitBadgeText = selectedMembers[0]?.school_name || 'Yayasan Perguruan Pembda Nias';

            ctx.save();
            ctx.textAlign = 'center';
            const footerBaseY = f === 'retro_polaroid'
                ? (py + ph + (isStory ? 170 : 125))
                : (isStory ? H - 265 : H - 175);

            if (greeting) {
                ctx.fillStyle = f === 'retro_polaroid' ? '#334155' : '#f1f5f9';
                ctx.font = 'italic 600 25px "Plus Jakarta Sans", sans-serif';
                drawWrappedText(ctx, `"${greeting}"`, W / 2, footerBaseY, W - 210, 34, isStory ? 3 : 2);
            }

            const nameY = f === 'retro_polaroid'
                ? (py + ph + (isStory ? 315 : 220))
                : (isStory ? H - 118 : H - 72);

            ctx.fillStyle = f === 'retro_polaroid' ? '#0f172a' : '#fde68a';
            ctx.font = '800 28px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(memberNames, W / 2, nameY, W - 180);

            if (editorState.opts.show_unit_badge) {
                ctx.fillStyle = f === 'retro_polaroid' ? '#64748b' : '#cbd5e1';
                ctx.font = '700 20px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(`${unitBadgeText} • #NatalPembdaNias2026`, W / 2, nameY + 34, W - 180);
            }
            ctx.restore();
            ctx.restore(); // restore SCALE transform
        }

        // ====== MEMBER TAGGING (CRUD ANGGOTA GRUP) ======
        function setCheckinMode(mode) {
            editorState.checkinMode = mode;
            document.getElementById('modeBtn-mandiri').className = 'px-2.5 py-1 rounded-lg ' + (mode === 'mandiri' ? 'chip-active' : 'text-slate-300');
            document.getElementById('modeBtn-grup').className = 'px-2.5 py-1 rounded-lg ' + (mode === 'grup' ? 'chip-active' : 'text-slate-300');
        }

        function renderSelectedMembers() {
            const box = document.getElementById('selectedMembersBox');
            if (!selectedMembers.length) {
                box.innerHTML = '<span class="text-xs text-slate-400 italic self-center px-1">Cari dan pilih nama siswa/guru di bawah ini...</span>';
            } else {
                box.innerHTML = selectedMembers.map((m, idx) => `
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-amber-400/20 border border-amber-400/40 text-amber-100 text-xs font-bold">
                        <span>${m.type === 'employee' ? '👩‍🏫' : '🎓'} ${escapeHtml(m.name)}</span>
                        <button type="button" onclick="removeMember(${idx})" class="text-rose-300 hover:text-white ml-0.5">&times;</button>
                    </span>
                `).join('');
            }
            if (selectedMembers.length > 1) setCheckinMode('grup');
            if (rawImageObj) renderCanvas();
        }

        function addMember(member) {
            if (editorState.checkinMode === 'mandiri' && selectedMembers.length >= 1) {
                setCheckinMode('grup');
            }
            const exists = selectedMembers.some(m => m.type === member.type && Number(m.id) === Number(member.id));
            if (exists) {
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

            if (q.length < 2 && !schoolId) {
                box.classList.add('hidden');
                return;
            }

            try {
                const params = new URLSearchParams({ type, q, school_id: schoolId });
                const res = await fetch(`${ROUTES.search}?${params.toString()}`);
                const data = await res.json();
                const items = data.items || [];

                if (!items.length) {
                    box.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center">Tidak ditemukan. Coba kata kunci lain.</div>';
                } else {
                    box.innerHTML = items.map(item => `
                        <button type="button" onclick='addMember(${JSON.stringify(item)})'
                                class="w-full text-left px-3.5 py-2.5 hover:bg-amber-400/15 flex items-center justify-between gap-2 transition">
                            <div>
                                <div class="text-xs font-extrabold text-white">${escapeHtml(item.name)}</div>
                                <div class="text-[10px] text-slate-400">${escapeHtml(item.label)}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-amber-400/20 text-amber-300 text-[10px] font-extrabold">+ Tandai</span>
                        </button>
                    `).join('');
                }
                box.classList.remove('hidden');
            } catch (e) {
                console.error(e);
            }
        }

        // ====== LAUNCH / UPDATE / DELETE (CRUD) ======
        async function launchNatalPhoto() {
            if (!rawImageObj) {
                showToast('Silakan ambil atau unggah foto Natal terlebih dahulu!', 'error');
                return;
            }
            const greeting = document.getElementById('ctrlGreeting').value.trim();
            if (greeting.length < 3) {
                showToast('Silakan tulis Ucapan Selamat Natal terlebih dahulu!', 'error');
                document.getElementById('ctrlGreeting').focus();
                return;
            }
            if (!selectedMembers.length) {
                showToast('Pilih minimal 1 peserta (diri sendiri atau teman grup)!', 'error');
                return;
            }

            const btn = document.getElementById('launchBtn');
            const btnText = document.getElementById('launchBtnText');
            btn.disabled = true;
            btnText.textContent = editingCheckinId ? 'MENYIMPAN PERUBAHAN...' : 'MELUNCURKAN FOTO & ABSEN...';

            renderCanvas();
            const canvas = document.getElementById('studioCanvas');
            const renderedDataUrl = canvas.toDataURL('image/jpeg', 0.88);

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

            const url = editingCheckinId
                ? `${ROUTES.updateBase}/${editingCheckinId}/update`
                : ROUTES.launch;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal menyimpan foto Natal.');
                }

                myCheckin = data.checkin;
                editingCheckinId = null;
                document.getElementById('editBanner').classList.add('hidden');
                updateMyCardUI();
                showToast(data.message);
                switchTab('kartu');
            } catch (err) {
                showToast(err.message || 'Gagal menghubungi server.', 'error');
            } finally {
                btn.disabled = false;
                btnText.textContent = 'LAUNCH FOTO & ABSEN HADIR';
            }
        }

        function updateMyCardUI() {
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
                `<span class="px-2.5 py-1 rounded-lg bg-white/10 text-[11px] font-bold text-slate-200">${escapeHtml(m.name)}</span>`
            ).join('');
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
            if (myCheckin.pose_tag) setPose(myCheckin.pose_tag);
            if (cfg.overlay_text) document.getElementById('ctrlOverlayText').value = cfg.overlay_text;
            if (cfg.font) document.getElementById('ctrlFont').value = cfg.font;
            if (cfg.text_style) document.getElementById('ctrlTextStyle').value = cfg.text_style;
            if (cfg.text_pos) setTextPos(cfg.text_pos);
            if (cfg.font_size) document.getElementById('ctrlFontSize').value = cfg.font_size;
            if (cfg.brightness) document.getElementById('ctrlBrightness').value = cfg.brightness;
            document.getElementById('ctrlGreeting').value = myCheckin.greeting_message || '';

            selectedMembers = (myCheckin.members || []).map(m => ({ ...m }));
            renderSelectedMembers();

            // Load raw photo back into canvas for re-editing
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                rawImageObj = img;
                rawImageDataUrl = null; // keep existing raw photo unless user uploads new one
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
            document.getElementById('launchBtnText').textContent = 'LAUNCH FOTO & ABSEN HADIR';
            switchTab('kartu');
        }

        function startNewGroupPhoto() {
            editingCheckinId = null;
            document.getElementById('editBanner').classList.add('hidden');
            document.getElementById('launchBtnText').textContent = 'LAUNCH FOTO & ABSEN HADIR';
            clearSelectedPhoto();
            setCheckinMode('grup');
            selectedMembers = CURRENT_PARTICIPANT ? [CURRENT_PARTICIPANT] : [];
            renderSelectedMembers();
            switchTab('studio');
        }

        async function deleteMyCard() {
            if (!myCheckin) return;
            if (!confirm('Hapus foto Natal ini? Anda bisa mengambil foto baru setelahnya.')) return;

            try {
                const res = await fetch(`${ROUTES.deleteBase}/${myCheckin.id}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Gagal menghapus.');
                myCheckin = null;
                updateMyCardUI();
                showToast(data.message);
                switchTab('studio');
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        // ====== SHARING (WA / FB / IG / TIKTOK) ======
        function buildShareCaption() {
            const greeting = myCheckin?.greeting_message || 'Selamat Hari Natal 2026!';
            return `🎄 ${greeting}\n\nPerayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias (17 Desember 2026) ✨\n#NatalPembdaNias2026 #PembdaHUB #YayasanPerguruanPembdaNias`;
        }

        async function copyShareCaption() {
            try {
                await navigator.clipboard.writeText(buildShareCaption());
                showToast('Caption & Hashtag berhasil disalin! Siap ditempel di WA/IG/FB/TikTok.');
            } catch (e) {
                showToast('Gagal menyalin otomatis. Silakan salin manual.', 'error');
            }
        }

        async function downloadMyCard() {
            if (!myCheckin?.rendered_photo_url) return;
            try {
                const res = await fetch(myCheckin.rendered_photo_url);
                const blob = await res.blob();
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = `Natal_Pembda_2026_${myCheckin.id}.jpg`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                showToast('Kartu Natal HD berhasil disimpan ke Galeri!');
            } catch (e) {
                window.open(myCheckin.rendered_photo_url, '_blank');
            }
        }

        async function shareMyCard() {
            if (!myCheckin?.rendered_photo_url) return;
            const caption = buildShareCaption();
            try {
                const res = await fetch(myCheckin.rendered_photo_url);
                const blob = await res.blob();
                const file = new File([blob], `Natal_Pembda_2026_${myCheckin.id}.jpg`, { type: 'image/jpeg' });

                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        title: 'Natal Keluarga Besar Pembda Nias 2026',
                        text: caption,
                        files: [file],
                    });
                    return;
                }
            } catch (err) {
                if (err?.name === 'AbortError') return;
            }
            // Fallback: copy caption & download image
            await copyShareCaption();
            await downloadMyCard();
            showToast('Gambar disimpan & Caption disalin! Buka WA/IG/FB/TikTok untuk posting.');
        }

        // ====== LIVE GALLERY & LIKE ======
        async function toggleLike(id, btn) {
            try {
                const res = await fetch(`${ROUTES.likeBase}/${id}`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                });
                const data = await res.json();
                if (data.success) {
                    btn.querySelector('.like-count').textContent = data.likes_count;
                    const icon = btn.querySelector('i');
                    if (data.liked) {
                        btn.className = 'px-2.5 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1 transition bg-rose-500/25 text-rose-300 border border-rose-400/40';
                        icon.className = 'fas fa-heart text-rose-400';
                    } else {
                        btn.className = 'px-2.5 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1 transition bg-white/10 text-slate-200 hover:bg-white/20';
                        icon.className = 'fas fa-heart text-slate-400';
                    }
                }
            } catch (e) {}
        }

        // ====== LIVE GALLERY (SEARCH + PAGINATED LOAD MORE FOR 1500+ STUDENTS) ======
        let galleryPage = 1;
        let galleryHasMore = @js(!empty($galleryHasMore));
        let gallerySearchTimer = null;

        function debouncedGallerySearch() {
            clearTimeout(gallerySearchTimer);
            gallerySearchTimer = setTimeout(() => refreshGallery(true), 300);
        }

        function renderGalleryCardHtml(item) {
            return `
                <article class="glass-card rounded-2xl overflow-hidden flex flex-col">
                    <div class="relative bg-slate-950">
                        <img src="${item.rendered_photo_url}" alt="Foto Natal" loading="lazy" class="w-full h-64 object-cover">
                        <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-lg bg-slate-950/75 text-[10px] font-extrabold text-amber-300 border border-amber-400/30">
                            ${item.checkin_type === 'grup' ? '👥 Grup (' + item.members.length + ')' : '🎄 Mandiri'}
                        </span>
                        ${item.winner_category_label ? `<span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black shadow">🏆 ${escapeHtml(item.winner_category_label)}</span>` : ''}
                    </div>
                    <div class="p-3 space-y-2 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="text-xs font-extrabold text-white line-clamp-1">${escapeHtml(item.display_names)}</div>
                            <div class="text-[10px] text-amber-300/90 font-semibold">${escapeHtml(item.school_name)} &bull; ${escapeHtml(item.checked_in_at)}</div>
                            <p class="text-xs text-slate-200 mt-1.5 italic line-clamp-3">"${escapeHtml(item.greeting_message)}"</p>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-white/10">
                            <span class="text-[10px] text-slate-400 font-semibold">${escapeHtml(item.pose_tag || 'Natal Pembda 2026')}</span>
                            <button type="button" onclick="toggleLike(${item.id}, this)"
                                    class="px-2.5 py-1 rounded-xl text-xs font-extrabold flex items-center gap-1 transition bg-white/10 text-slate-200 hover:bg-white/20">
                                <i class="fas fa-heart text-rose-400"></i>
                                <span class="like-count">${item.likes_count}</span>
                            </button>
                        </div>
                    </div>
                </article>
            `;
        }

        async function refreshGallery(reset = true) {
            if (reset) galleryPage = 1;
            const q = (document.getElementById('galSearch')?.value || '').trim();
            const school_id = document.getElementById('galSchool').value;
            const checkin_type = document.getElementById('galType').value;
            const sort = document.getElementById('galSort').value;
            const params = new URLSearchParams({ q, school_id, checkin_type, sort, page: galleryPage, per_page: 12 });

            const loadMoreBtn = document.getElementById('galleryLoadMoreBtn');
            if (loadMoreBtn) loadMoreBtn.disabled = true;

            try {
                const res = await fetch(`${ROUTES.gallery}?${params.toString()}`);
                const data = await res.json();
                const items = data.items || [];
                galleryHasMore = Boolean(data.has_more);

                if (typeof data.total === 'number' && !q && !school_id && !checkin_type) {
                    document.getElementById('statPhotos').textContent = data.total;
                }

                const grid = document.getElementById('galleryGrid');
                if (reset && !items.length) {
                    grid.innerHTML = '<div class="col-span-full glass-card rounded-3xl p-8 text-center text-xs text-slate-300">Belum ada foto sesuai pencarian / filter ini.</div>';
                } else if (reset) {
                    grid.innerHTML = items.map(renderGalleryCardHtml).join('');
                } else {
                    grid.insertAdjacentHTML('beforeend', items.map(renderGalleryCardHtml).join(''));
                }

                const wrap = document.getElementById('galleryLoadMoreWrap');
                if (wrap) wrap.classList.toggle('hidden', !galleryHasMore);
            } catch (e) {
                console.error(e);
            } finally {
                if (loadMoreBtn) loadMoreBtn.disabled = false;
            }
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
