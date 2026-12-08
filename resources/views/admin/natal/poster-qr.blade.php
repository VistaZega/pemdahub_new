<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster QR Snap Hadir &amp; Absensi Natal {{ $eventYear }} — PembdaHUB</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Playfair+Display:ital,wght@0,700;1,700&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0b1120;
        }
        .title-font { font-family: 'Cinzel', serif; }
        .serif-italic { font-family: 'Playfair Display', serif; font-style: italic; }

        .poster-sheet {
            width: 210mm;
            height: 297mm;
            margin: 20px auto;
            padding: 15mm 14mm 10mm;
            background:
                radial-gradient(circle at 50% 44%, rgba(253, 224, 71, 0.24) 0%, rgba(253, 224, 71, 0.05) 38%, transparent 64%),
                radial-gradient(circle at 12% 14%, rgba(220, 38, 38, 0.5) 0%, transparent 45%),
                radial-gradient(circle at 88% 84%, rgba(21, 128, 61, 0.45) 0%, transparent 48%),
                linear-gradient(162deg, #3b0712 0%, #7f1d1d 34%, #681318 58%, #0c3b20 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 35px 80px rgba(0, 0, 0, 0.72);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }

        /* Luxury Gold Foil Border System */
        .poster-frame-outer {
            position: absolute;
            inset: 5mm;
            border: 3.5px solid #fbbf24;
            border-radius: 20px;
            pointer-events: none;
            z-index: 6;
            box-shadow: inset 0 0 0 1.5px rgba(254, 240, 138, 0.45);
        }
        .poster-frame-inner {
            position: absolute;
            inset: 7.8mm;
            border: 1.25px solid rgba(253, 224, 71, 0.45);
            border-radius: 14px;
            pointer-events: none;
            z-index: 6;
        }

        /* Hero QR Card */
        .qr-pedestal {
            background: linear-gradient(180deg, #ffffff 0%, #fffdf5 100%);
            border: 4px solid #f59e0b;
            border-radius: 30px;
            box-shadow:
                0 24px 50px rgba(0, 0, 0, 0.5),
                0 0 0 7px rgba(251, 191, 36, 0.2),
                inset 0 0 0 2px rgba(253, 230, 138, 0.55);
        }

        /* Bottom Step Cards */
        .step-card {
            background: linear-gradient(180deg, #ffffff 0%, #fffdf8 100%);
            border: 2px solid #fbbf24;
            border-radius: 20px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.28);
            position: relative;
        }

        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .poster-sheet {
                margin: 0 !important;
                width: 210mm !important;
                height: 297mm !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                page-break-after: avoid;
                page-break-inside: avoid;
            }
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>
<body class="pb-12">

    {{-- TOP PRINT ACTION BAR --}}
    <div class="no-print sticky top-0 z-50 bg-slate-950/95 backdrop-blur border-b border-amber-400/35 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-white">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.natal.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold inline-flex items-center gap-1.5">
                <i class="fas fa-arrow-left"></i><span>Kembali ke Admin Natal</span>
            </a>
            <span class="text-xs text-amber-200 font-bold hidden sm:inline">
                Siap Cetak Kertas A4 (1 Halaman Penuh — Gerbang, Meja Registrasi, &amp; Samping Panggung)
            </span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="downloadQrPng()"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow">
                <i class="fas fa-download"></i><span>Simpan Gambar QR (HD)</span>
            </button>
            <button type="button" onclick="window.print()"
                    class="px-5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black inline-flex items-center gap-1.5 shadow">
                <i class="fas fa-print"></i><span>Cetak Poster (A4)</span>
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- PRINTABLE A4 LUXURY CHRISTMAS QR POSTER                               --}}
    {{-- ===================================================================== --}}
    <div class="poster-sheet">
        <div class="poster-frame-outer"></div>
        <div class="poster-frame-inner"></div>

        {{-- LUSH TOP PINE GARLAND, GOLDEN BELLS, STARS & POINSETTIA --}}
        <svg viewBox="0 0 800 135" class="w-full pointer-events-none" style="position: absolute; top: 0; left: 0; z-index: 7;" aria-hidden="true">
            <defs>
                <linearGradient id="goldShine" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fef9c3"/>
                    <stop offset="45%" stop-color="#f59e0b"/>
                    <stop offset="100%" stop-color="#b45309"/>
                </linearGradient>
                <radialGradient id="crimsonOrb" cx="35%" cy="30%" r="70%">
                    <stop offset="0%" stop-color="#fecaca"/>
                    <stop offset="45%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#7f1d1d"/>
                </radialGradient>
                <radialGradient id="emeraldOrb" cx="35%" cy="30%" r="70%">
                    <stop offset="0%" stop-color="#bbf7d0"/>
                    <stop offset="50%" stop-color="#15803d"/>
                    <stop offset="100%" stop-color="#052e16"/>
                </radialGradient>
                <radialGradient id="warmGlow" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#fef08a" stop-opacity="0.95"/>
                    <stop offset="100%" stop-color="#f59e0b" stop-opacity="0"/>
                </radialGradient>
            </defs>

            <!-- Layered evergreen pine garlands -->
            <path d="M-10,12 Q125,74 265,18 Q400,72 535,18 Q675,74 810,12 L810,-12 L-10,-12 Z" fill="#052e16"/>
            <path d="M-10,16 Q125,78 265,22 Q400,76 535,22 Q675,78 810,16" fill="none" stroke="#14532d" stroke-width="18" stroke-linecap="round"/>
            <path d="M-10,16 Q125,78 265,22 Q400,76 535,22 Q675,78 810,16" fill="none" stroke="#16a34a" stroke-width="7" stroke-dasharray="2 9" stroke-linecap="round" opacity="0.75"/>

            <!-- Golden fairy-light garland wire -->
            <path d="M0,22 Q130,82 265,26 Q400,80 535,26 Q670,82 800,22" fill="none" stroke="#fde047" stroke-width="2"/>

            <!-- Glowing light bulbs with soft halos -->
            <g>
                <circle cx="62" cy="44" r="12" fill="url(#warmGlow)"/><circle cx="62" cy="44" r="4.5" fill="#fef9c3"/>
                <circle cx="132" cy="52" r="13" fill="url(#warmGlow)"/><circle cx="132" cy="52" r="5" fill="#fca5a5"/>
                <circle cx="204" cy="44" r="12" fill="url(#warmGlow)"/><circle cx="204" cy="44" r="4.5" fill="#fef08a"/>
                <circle cx="332" cy="48" r="12" fill="url(#warmGlow)"/><circle cx="332" cy="48" r="4.5" fill="#86efac"/>
                <circle cx="400" cy="54" r="14" fill="url(#warmGlow)"/><circle cx="400" cy="54" r="5.5" fill="#fef9c3"/>
                <circle cx="468" cy="48" r="12" fill="url(#warmGlow)"/><circle cx="468" cy="48" r="4.5" fill="#fca5a5"/>
                <circle cx="596" cy="44" r="12" fill="url(#warmGlow)"/><circle cx="596" cy="44" r="4.5" fill="#fef08a"/>
                <circle cx="668" cy="52" r="13" fill="url(#warmGlow)"/><circle cx="668" cy="52" r="5" fill="#86efac"/>
                <circle cx="738" cy="44" r="12" fill="url(#warmGlow)"/><circle cx="738" cy="44" r="4.5" fill="#fef9c3"/>
            </g>

            <!-- Left hanging ornaments -->
            <line x1="88" y1="50" x2="88" y2="90" stroke="#fde047" stroke-width="1.6"/>
            <rect x="83" y="88" width="10" height="5" rx="1.5" fill="url(#goldShine)"/>
            <circle cx="88" cy="105" r="14" fill="url(#crimsonOrb)" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="83" cy="99" r="3.5" fill="#ffffff" opacity="0.55"/>

            <line x1="170" y1="52" x2="170" y2="80" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="170" cy="90" r="10.5" fill="url(#goldShine)" stroke="#fffbeb" stroke-width="1.2"/>

            <!-- Right hanging ornaments -->
            <line x1="630" y1="52" x2="630" y2="80" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="630" cy="90" r="10.5" fill="url(#goldShine)" stroke="#fffbeb" stroke-width="1.2"/>

            <line x1="712" y1="50" x2="712" y2="90" stroke="#fde047" stroke-width="1.6"/>
            <rect x="707" y="88" width="10" height="5" rx="1.5" fill="url(#goldShine)"/>
            <circle cx="712" cy="105" r="14" fill="url(#emeraldOrb)" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="707" cy="99" r="3.5" fill="#ffffff" opacity="0.45"/>

            <!-- Center North Star Crest -->
            <g transform="translate(400, 62)">
                <path d="M0,-16 L4,-4 L16,0 L4,4 L0,16 L-4,4 L-16,0 L-4,-4 Z" fill="url(#goldShine)" stroke="#fffbeb" stroke-width="1"/>
            </g>

            <!-- Top-Left & Top-Right Poinsettia Corner Clusters -->
            <g transform="translate(36, 36)">
                <ellipse cx="14" cy="6" rx="14" ry="7" transform="rotate(20)" fill="#15803d" stroke="#fde047" stroke-width="0.9"/>
                <ellipse cx="6" cy="16" rx="14" ry="7" transform="rotate(65)" fill="#166534" stroke="#fde047" stroke-width="0.9"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#dc2626" stroke="#fef08a" stroke-width="0.8" transform="rotate(15)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#ef4444" stroke="#fef08a" stroke-width="0.8" transform="rotate(85)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#b91c1c" stroke="#fef08a" stroke-width="0.8" transform="rotate(155)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#dc2626" stroke="#fef08a" stroke-width="0.8" transform="rotate(225)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#ef4444" stroke="#fef08a" stroke-width="0.8" transform="rotate(295)"/>
                <circle cx="0" cy="0" r="3.5" fill="#fde047"/>
            </g>
            <g transform="translate(764, 36) scale(-1, 1)">
                <ellipse cx="14" cy="6" rx="14" ry="7" transform="rotate(20)" fill="#15803d" stroke="#fde047" stroke-width="0.9"/>
                <ellipse cx="6" cy="16" rx="14" ry="7" transform="rotate(65)" fill="#166534" stroke="#fde047" stroke-width="0.9"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#dc2626" stroke="#fef08a" stroke-width="0.8" transform="rotate(15)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#ef4444" stroke="#fef08a" stroke-width="0.8" transform="rotate(85)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#b91c1c" stroke="#fef08a" stroke-width="0.8" transform="rotate(155)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#dc2626" stroke="#fef08a" stroke-width="0.8" transform="rotate(225)"/>
                <path d="M0,-16 C6,-8 6,0 0,0 C-6,0 -6,-8 0,-16 Z" fill="#ef4444" stroke="#fef08a" stroke-width="0.8" transform="rotate(295)"/>
                <circle cx="0" cy="0" r="3.5" fill="#fde047"/>
            </g>
        </svg>

        {{-- CRISP VECTOR SNOWFLAKES & GOLDEN SPARKLES BACKDROP --}}
        <svg viewBox="0 0 800 1120" class="w-full h-full pointer-events-none" style="position: absolute; inset: 0; z-index: 2; opacity: 0.28;" aria-hidden="true">
            <g stroke="#fef08a" stroke-width="1.5" stroke-linecap="round">
                <g transform="translate(56, 230) scale(0.9)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
                <g transform="translate(744, 240) scale(1.0)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
                <g transform="translate(46, 540) scale(0.85)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
                <g transform="translate(754, 520) scale(0.95)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
                <g transform="translate(64, 770) scale(0.8)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
                <g transform="translate(736, 760) scale(0.85)"><line x1="-12" y1="0" x2="12" y2="0"/><line x1="0" y1="-12" x2="0" y2="12"/><line x1="-8" y1="-8" x2="8" y2="8"/><line x1="-8" y1="8" x2="8" y2="-8"/></g>
            </g>
            <g fill="#fef9c3">
                <path d="M98,370 L101,378 L109,381 L101,384 L98,392 L95,384 L87,381 L95,378 Z"/>
                <path d="M702,380 L705,388 L713,391 L705,394 L702,402 L699,394 L691,391 L699,388 Z"/>
                <circle cx="88" cy="650" r="2.5"/>
                <circle cx="712" cy="640" r="3"/>
                <circle cx="118" cy="180" r="2.2"/>
                <circle cx="684" cy="192" r="2.2"/>
            </g>
        </svg>

        {{-- BOTTOM-LEFT & BOTTOM-RIGHT HOLLY BERRY VECTOR CORNERS --}}
        <svg viewBox="0 0 140 140" style="position: absolute; bottom: 8mm; left: 8mm; width: 72px; height: 72px; z-index: 7;" aria-hidden="true">
            <path d="M10,128 C20,94 46,82 72,94 C56,116 34,128 10,128 Z" fill="#15803d" stroke="#fde047" stroke-width="1.4"/>
            <path d="M14,124 C14,90 32,64 60,60 C54,88 38,110 14,124 Z" fill="#16a34a" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="24" cy="113" r="7" fill="#dc2626" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="38" cy="117" r="6" fill="#ef4444" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="31" cy="100" r="6" fill="#b91c1c" stroke="#fef08a" stroke-width="1.2"/>
        </svg>
        <svg viewBox="0 0 140 140" style="position: absolute; bottom: 8mm; right: 8mm; width: 72px; height: 72px; transform: scaleX(-1); z-index: 7;" aria-hidden="true">
            <path d="M10,128 C20,94 46,82 72,94 C56,116 34,128 10,128 Z" fill="#15803d" stroke="#fde047" stroke-width="1.4"/>
            <path d="M14,124 C14,90 32,64 60,60 C54,88 38,110 14,124 Z" fill="#16a34a" stroke="#fde047" stroke-width="1.4"/>
            <circle cx="24" cy="113" r="7" fill="#dc2626" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="38" cy="117" r="6" fill="#ef4444" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="31" cy="100" r="6" fill="#b91c1c" stroke="#fef08a" stroke-width="1.2"/>
        </svg>

        {{-- ================================================================= --}}
        {{-- 1. HEADER SECTION                                                 --}}
        {{-- ================================================================= --}}
        <div class="text-center space-y-2 pt-8 relative z-10">
            <div class="inline-flex items-center gap-2.5 px-5 py-1.5 rounded-full bg-black/35 border border-amber-300/80 shadow-md">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Yayasan" class="w-8 h-8 rounded-full bg-white p-0.5 object-contain">
                <span class="text-xs font-black tracking-widest text-amber-100 uppercase">Yayasan Perguruan Pembda Nias</span>
            </div>

            <div class="serif-italic text-[15px] text-amber-200 tracking-wide">
                &#10022; Merry Christmas &amp; Happy New Year {{ $eventYear }} &#10022;
            </div>

            <h1 class="title-font text-[35px] font-black text-amber-300 leading-[1.12] tracking-wide"
                style="text-shadow: 0 3px 10px rgba(0, 0, 0, 0.45);">
                SNAP HADIR &amp; ABSENSI<br>PERAYAAN NATAL {{ $eventYear }}
            </h1>

            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-950/75 border border-emerald-400/55 text-xs font-extrabold text-emerald-100 shadow">
                <i class="fas fa-calendar-check text-amber-300"></i>
                <span>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('l, d F Y') }}</span>
                <span class="text-amber-300">&bull;</span>
                <span>Bebas Radius GPS &amp; Bebas Jam Masuk</span>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- 2. CENTER HERO: HUGE CRISP SCANNABLE QR CODE                      --}}
        {{-- ================================================================= --}}
        <div class="relative z-10 mx-auto w-full max-w-[495px]">
            {{-- Crimson Gold Ribbon Above QR --}}
            <div class="text-center -mb-3.5 relative z-20">
                <span class="inline-flex items-center gap-2 px-6 py-1.5 rounded-full text-xs font-black uppercase tracking-wider text-white shadow-lg border-2 border-amber-300"
                      style="background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);">
                    <i class="fas fa-qrcode text-amber-300"></i>
                    <span>Scan QR Dengan Kamera HP / Google Lens</span>
                    <i class="fas fa-star text-amber-300"></i>
                </span>
            </div>

            <div class="qr-pedestal px-7 pt-7 pb-5 text-center space-y-3 text-slate-900 relative">
                {{-- Ornamental Inner Corners on QR Card --}}
                <div style="position: absolute; top: 14px; left: 14px; width: 20px; height: 20px; border-top: 3px solid #b91c1c; border-left: 3px solid #b91c1c; border-top-left-radius: 8px;"></div>
                <div style="position: absolute; top: 14px; right: 14px; width: 20px; height: 20px; border-top: 3px solid #b91c1c; border-right: 3px solid #b91c1c; border-top-right-radius: 8px;"></div>
                <div style="position: absolute; bottom: 14px; left: 14px; width: 20px; height: 20px; border-bottom: 3px solid #15803d; border-left: 3px solid #15803d; border-bottom-left-radius: 8px;"></div>
                <div style="position: absolute; bottom: 14px; right: 14px; width: 20px; height: 20px; border-bottom: 3px solid #15803d; border-right: 3px solid #15803d; border-bottom-right-radius: 8px;"></div>

                {{-- BIG 385px QR + Safe Center Crest --}}
                <div class="relative inline-flex items-center justify-center p-3.5 bg-white rounded-3xl border-2 border-amber-200 shadow-inner">
                    <div id="qrcodeCanvasBox" class="flex items-center justify-center"></div>
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <div class="w-12 h-12 rounded-2xl bg-white p-1 shadow-md border-2 border-amber-400 flex items-center justify-center">
                            <img src="{{ asset('images/logo-yayasan.png') }}" alt="Pembda" class="w-full h-full object-contain">
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Atau buka langsung di browser HP:</div>
                    <div class="inline-block px-6 py-1.5 rounded-2xl bg-red-50 border-2 border-red-200 text-2xl font-black text-red-800 tracking-tight">
                        {{ preg_replace('#^https?://#', '', $targetUrl) }}
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-4 py-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 text-[11px] font-black whitespace-nowrap">
                            <i class="fas fa-circle-check text-emerald-700"></i>
                            <span>Absen Cepat Tanpa Login &bull; Cek Foto Profil &bull; Langsung Snap!</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- 3. BOTTOM: 3 ICON-ONLY ILLUSTRATED STEP CARDS (NO DUPLICATE NOS!) --}}
        {{-- ================================================================= --}}
        <div class="space-y-2.5 relative z-10">
            <div class="text-center text-xs font-black uppercase tracking-widest text-amber-300">
                &#10022; 3 Langkah Mudah Absen &amp; Ikut Doorprize Natal &#10022;
            </div>

            <div class="grid grid-cols-3 gap-3.5 text-slate-900">
                {{-- STEP 1 ICON: QR SCAN VECTOR --}}
                <div class="step-card p-3.5 text-center flex flex-col items-center justify-start gap-2">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-md border-2 border-amber-300"
                         style="background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);">
                        <svg viewBox="0 0 24 24" class="w-6 h-6 text-amber-200" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 7V5a2 2 0 0 1 2-2h2"/>
                            <path d="M17 3h2a2 2 0 0 1 2 2v2"/>
                            <path d="M21 17v2a2 2 0 0 1-2 2h-2"/>
                            <path d="M7 21H5a2 2 0 0 1-2-2v-2"/>
                            <rect x="7" y="7" width="4" height="4" rx="0.5"/>
                            <rect x="13" y="7" width="4" height="4" rx="0.5"/>
                            <rect x="7" y="13" width="4" height="4" rx="0.5"/>
                            <path d="M13 13h4v4h-2"/>
                        </svg>
                    </div>
                    <div class="text-xs font-black text-red-900">Scan QR Code</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Scan QR besar di atas atau tekan tombol <strong>Absen Natal</strong> di Dashboard PembdaHUB.
                    </p>
                </div>

                {{-- STEP 2 ICON: SELFIE / SNAP PHOTO VECTOR --}}
                <div class="step-card p-3.5 text-center flex flex-col items-center justify-start gap-2">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-md border-2 border-amber-300"
                         style="background: linear-gradient(135deg, #15803d 0%, #064e3b 100%);">
                        <svg viewBox="0 0 24 24" class="w-6 h-6 text-amber-200" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                            <circle cx="12" cy="13" r="3.5"/>
                            <path d="M19 4v2m-1-1h2" stroke="#fde047"/>
                        </svg>
                    </div>
                    <div class="text-xs font-black text-emerald-900">Pilih Nama &amp; Snap</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Cek foto profil &amp; nama Anda, lalu ambil <strong>Foto Pribadi</strong> atau <strong>Foto Grup</strong> berbingkai Natal!
                    </p>
                </div>

                {{-- STEP 3 ICON: CHRISTMAS GIFT / TROPHY VECTOR --}}
                <div class="step-card p-3.5 text-center flex flex-col items-center justify-start gap-2">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-md border-2 border-amber-200"
                         style="background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);">
                        <svg viewBox="0 0 24 24" class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
                            <path d="M4 22h16"/>
                            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
                            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
                        </svg>
                    </div>
                    <div class="text-xs font-black text-amber-900">Ucapan &amp; Menang</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Tulis ucapan Natal terbaik, klik <strong>Launch</strong>, dan share ke <strong>WA / IG / FB / TikTok</strong>!
                    </p>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="text-center text-[10.5px] text-amber-100/95 font-bold pt-1.5 border-t border-amber-300/35 flex items-center justify-center gap-1.5">
                <i class="fas fa-gift text-amber-300"></i>
                <span>Doorprize: Foto Pribadi Terbaik (Siswa/Guru Putra-Putri) &bull; Foto Grup Terbaik &bull; Pesan Natal Terbaik (Like Terbanyak &amp; Analisa Sistem)</span>
            </div>
        </div>
    </div>

    <script>
        const TARGET_URL = @js($targetUrl);
        const LOGO_URL = @js(asset('images/logo-yayasan.png'));
        const QR_SIZE = 385;

        document.addEventListener('DOMContentLoaded', () => {
            const box = document.getElementById('qrcodeCanvasBox');
            if (typeof QRCode !== 'undefined') {
                new QRCode(box, {
                    text: TARGET_URL,
                    width: QR_SIZE,
                    height: QR_SIZE,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.H,
                });
            } else {
                const img = document.createElement('img');
                img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&ecc=H&data=' + encodeURIComponent(TARGET_URL);
                img.alt = 'QR Code Natal Pembda';
                img.style.width = QR_SIZE + 'px';
                img.style.height = QR_SIZE + 'px';
                box.appendChild(img);
            }
        });

        function downloadQrPng() {
            const srcCanvas = document.querySelector('#qrcodeCanvasBox canvas');
            if (!srcCanvas) {
                const img = document.querySelector('#qrcodeCanvasBox img');
                if (img) window.open(img.src, '_blank');
                return;
            }

            const out = document.createElement('canvas');
            out.width = 1000;
            out.height = 1160;
            const ctx = out.getContext('2d');

            const grad = ctx.createLinearGradient(0, 0, 1000, 1160);
            grad.addColorStop(0, '#7f1d1d');
            grad.addColorStop(0.55, '#991b1b');
            grad.addColorStop(1, '#14532d');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, 1000, 1160);

            ctx.strokeStyle = '#fbbf24';
            ctx.lineWidth = 18;
            ctx.strokeRect(22, 22, 956, 1116);

            ctx.fillStyle = '#fde047';
            ctx.font = 'bold 42px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('SNAP HADIR & ABSENSI NATAL {{ $eventYear }}', 500, 100);

            ctx.fillStyle = '#fef3c7';
            ctx.font = 'bold 26px sans-serif';
            ctx.fillText('Yayasan Perguruan Pembda Nias', 500, 145);

            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.roundRect(110, 190, 780, 780, 42);
            ctx.fill();
            ctx.strokeStyle = '#f59e0b';
            ctx.lineWidth = 10;
            ctx.stroke();

            ctx.drawImage(srcCanvas, 155, 235, 690, 690);

            const finalizeDownload = () => {
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 34px sans-serif';
                ctx.fillText('{{ preg_replace("#^https?://#", "", $targetUrl) }}', 500, 1045);

                ctx.fillStyle = '#fde047';
                ctx.font = 'bold 24px sans-serif';
                ctx.fillText('Scan Kamera HP -> Cari Nama -> Snap Foto Hadir!', 500, 1095);

                const a = document.createElement('a');
                a.href = out.toDataURL('image/png');
                a.download = 'QR_Snap_Hadir_Natal_Pembda_{{ $eventYear }}.png';
                document.body.appendChild(a);
                a.click();
                a.remove();
            };

            const logo = new Image();
            logo.crossOrigin = 'anonymous';
            logo.onload = () => {
                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                ctx.roundRect(450, 530, 100, 100, 22);
                ctx.fill();
                ctx.strokeStyle = '#f59e0b';
                ctx.lineWidth = 5;
                ctx.stroke();
                ctx.drawImage(logo, 460, 540, 80, 80);
                finalizeDownload();
            };
            logo.onerror = finalizeDownload;
            logo.src = LOGO_URL;
        }
    </script>
</body>
</html>
