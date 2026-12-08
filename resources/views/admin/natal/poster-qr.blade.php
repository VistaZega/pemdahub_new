<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster QR Absensi &amp; Snap Hadir Natal {{ $eventYear }} — PembdaHUB</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Playfair+Display:ital,wght@0,700;1,700&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0f172a;
        }
        .title-font { font-family: 'Cinzel', serif; }
        .serif-italic { font-family: 'Playfair Display', serif; font-style: italic; }

        .poster-sheet {
            width: 210mm;
            height: 297mm;
            margin: 20px auto;
            padding: 13mm 14mm 11mm;
            background:
                radial-gradient(circle at 50% 42%, rgba(251, 191, 36, 0.22) 0%, rgba(251, 191, 36, 0) 56%),
                radial-gradient(circle at 12% 15%, rgba(220, 38, 38, 0.45) 0%, transparent 45%),
                radial-gradient(circle at 88% 85%, rgba(22, 163, 74, 0.35) 0%, transparent 45%),
                linear-gradient(158deg, #450a0a 0%, #881317 38%, #7f1d1d 60%, #0f3f24 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.65);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }

        /* Double Gold Foil Frame */
        .poster-outer-border {
            position: absolute;
            inset: 5.5mm;
            border: 3px solid #fbbf24;
            border-radius: 18px;
            pointer-events: none;
            z-index: 4;
            box-shadow: inset 0 0 0 2px rgba(254, 240, 138, 0.35);
        }
        .poster-inner-border {
            position: absolute;
            inset: 8mm;
            border: 1.5px dashed rgba(253, 224, 71, 0.55);
            border-radius: 13px;
            pointer-events: none;
            z-index: 4;
        }

        /* QR Card */
        .qr-luxury-card {
            background: linear-gradient(180deg, #ffffff 0%, #fffbeb 100%);
            border: 4px solid #f59e0b;
            border-radius: 28px;
            box-shadow:
                0 22px 45px rgba(0, 0, 0, 0.45),
                0 0 0 6px rgba(251, 191, 36, 0.22);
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
                🎄 Format Kertas A4 (1 Halaman Penuh — Gerbang, Meja Registrasi, &amp; Panggung)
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
    {{-- PRINTABLE A4 CHRISTMAS QR POSTER                                      --}}
    {{-- ===================================================================== --}}
    <div class="poster-sheet">
        <div class="poster-outer-border"></div>
        <div class="poster-inner-border"></div>

        {{-- TOP FESTIVE PINE GARLAND & HANGING BAUBLES SVG --}}
        <svg viewBox="0 0 800 115" class="w-full pointer-events-none" style="position: absolute; top: 0; left: 0; z-index: 5;" aria-hidden="true">
            <defs>
                <linearGradient id="goldGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="50%" stop-color="#f59e0b"/>
                    <stop offset="100%" stop-color="#b45309"/>
                </linearGradient>
                <linearGradient id="redBall" x1="0.2" y1="0.1" x2="0.8" y2="0.9">
                    <stop offset="0%" stop-color="#fca5a5"/>
                    <stop offset="40%" stop-color="#dc2626"/>
                    <stop offset="100%" stop-color="#7f1d1d"/>
                </linearGradient>
                <linearGradient id="pineGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#166534"/>
                    <stop offset="100%" stop-color="#052e16"/>
                </linearGradient>
            </defs>
            <!-- Draped pine garlands -->
            <path d="M-10,8 Q130,68 270,12 Q400,68 530,12 Q670,68 810,8 L810,-10 L-10,-10 Z" fill="url(#pineGrad)" opacity="0.94"/>
            <path d="M-10,14 Q130,74 270,18 Q400,74 530,18 Q670,74 810,14" fill="none" stroke="#15803d" stroke-width="10" stroke-linecap="round" stroke-dasharray="3 10"/>
            <!-- Fairy Light Wire -->
            <path d="M0,18 Q135,76 270,22 Q400,76 530,22 Q665,76 800,18" fill="none" stroke="#fde047" stroke-width="1.8" opacity="0.85"/>
            <!-- Glowing Bulbs -->
            <circle cx="65" cy="42" r="5" fill="#fef08a"/>
            <circle cx="135" cy="48" r="5.5" fill="#fca5a5"/>
            <circle cx="205" cy="40" r="5" fill="#fef08a"/>
            <circle cx="335" cy="44" r="5" fill="#86efac"/>
            <circle cx="400" cy="49" r="6" fill="#fef08a"/>
            <circle cx="465" cy="44" r="5" fill="#fca5a5"/>
            <circle cx="595" cy="40" r="5" fill="#fef08a"/>
            <circle cx="665" cy="48" r="5.5" fill="#86efac"/>
            <circle cx="735" cy="42" r="5" fill="#fef08a"/>
            <!-- Hanging Ornaments Left & Right -->
            <line x1="78" y1="45" x2="78" y2="82" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="78" cy="92" r="14" fill="url(#redBall)" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="73" cy="87" r="3.5" fill="#ffffff" opacity="0.5"/>

            <line x1="158" y1="46" x2="158" y2="70" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="158" cy="79" r="10.5" fill="url(#goldGrad)" stroke="#fffbeb" stroke-width="1.2"/>

            <line x1="642" y1="46" x2="642" y2="70" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="642" cy="79" r="10.5" fill="url(#goldGrad)" stroke="#fffbeb" stroke-width="1.2"/>

            <line x1="722" y1="45" x2="722" y2="82" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="722" cy="92" r="14" fill="url(#redBall)" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="717" cy="87" r="3.5" fill="#ffffff" opacity="0.5"/>
        </svg>

        {{-- SUBTLE SNOWFLAKES & STARS BACKGROUND --}}
        <svg viewBox="0 0 800 1120" class="w-full h-full pointer-events-none" style="position: absolute; inset: 0; z-index: 2; opacity: 0.28;" aria-hidden="true">
            <g fill="#fef08a">
                <text x="55" y="195" font-size="22">❄</text>
                <text x="715" y="185" font-size="24">❄</text>
                <text x="42" y="420" font-size="18">✦</text>
                <text x="735" y="395" font-size="20">✦</text>
                <text x="65" y="640" font-size="24">❄</text>
                <text x="705" y="670" font-size="22">❄</text>
                <text x="48" y="830" font-size="18">✧</text>
                <text x="730" y="845" font-size="18">✧</text>
                <circle cx="115" cy="270" r="3"/>
                <circle cx="680" cy="285" r="3"/>
                <circle cx="95" cy="520" r="2.5"/>
                <circle cx="695" cy="545" r="3.5"/>
            </g>
        </svg>

        {{-- CORNER HOLLY & BERRIES DECORATION (BOTTOM LEFT & BOTTOM RIGHT) --}}
        <svg viewBox="0 0 140 140" style="position: absolute; bottom: 8mm; left: 8mm; width: 76px; height: 76px; z-index: 6;" aria-hidden="true">
            <path d="M12,126 C22,95 45,84 68,94 C54,114 34,126 12,126 Z" fill="#15803d" stroke="#fde047" stroke-width="1.5"/>
            <path d="M16,122 C16,92 32,68 58,64 C52,90 38,110 16,122 Z" fill="#16a34a" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="24" cy="112" r="7" fill="#dc2626" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="38" cy="116" r="6" fill="#ef4444" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="31" cy="100" r="6" fill="#b91c1c" stroke="#fef08a" stroke-width="1.2"/>
        </svg>
        <svg viewBox="0 0 140 140" style="position: absolute; bottom: 8mm; right: 8mm; width: 76px; height: 76px; transform: scaleX(-1); z-index: 6;" aria-hidden="true">
            <path d="M12,126 C22,95 45,84 68,94 C54,114 34,126 12,126 Z" fill="#15803d" stroke="#fde047" stroke-width="1.5"/>
            <path d="M16,122 C16,92 32,68 58,64 C52,90 38,110 16,122 Z" fill="#16a34a" stroke="#fde047" stroke-width="1.5"/>
            <circle cx="24" cy="112" r="7" fill="#dc2626" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="38" cy="116" r="6" fill="#ef4444" stroke="#fef08a" stroke-width="1.2"/>
            <circle cx="31" cy="100" r="6" fill="#b91c1c" stroke="#fef08a" stroke-width="1.2"/>
        </svg>

        {{-- 1. HEADER SECTION --}}
        <div class="text-center space-y-2 pt-7 relative z-10">
            <div class="inline-flex items-center gap-2.5 px-5 py-1.5 rounded-full bg-black/30 border border-amber-300/75 shadow">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Yayasan" class="w-8 h-8 rounded-full bg-white p-0.5 object-contain">
                <span class="text-xs font-black tracking-widest text-amber-200 uppercase">Yayasan Perguruan Pembda Nias</span>
            </div>

            <div class="serif-italic text-sm text-amber-200 tracking-wide">
                ✦ Merry Christmas &amp; Happy New Year {{ $eventYear }} ✦
            </div>

            <h1 class="title-font text-[34px] font-black text-amber-300 leading-tight drop-shadow-lg tracking-wide">
                SNAP HADIR &amp; ABSENSI<br>PERAYAAN NATAL {{ $eventYear }}
            </h1>

            <div class="inline-flex items-center gap-2 px-4 py-1 rounded-xl bg-emerald-950/65 border border-emerald-400/50 text-xs font-extrabold text-emerald-100">
                <span>📅 {{ \Carbon\Carbon::parse($eventDate)->translatedFormat('l, d F Y') }}</span>
                <span class="text-amber-300">&bull;</span>
                <span>Bebas Radius GPS &amp; Bebas Jam Masuk</span>
            </div>
        </div>

        {{-- 2. CENTER HERO: LARGE SCANNABLE QR CODE CARD --}}
        <div class="relative z-10 mx-auto w-full max-w-[500px] my-1">
            {{-- Festive Holly Top Accent on QR Card --}}
            <div class="text-center -mb-3.5 relative z-20">
                <span class="inline-flex items-center gap-2 px-6 py-1.5 rounded-full text-xs font-black uppercase tracking-wider text-white shadow-lg border-2 border-amber-300"
                      style="background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);">
                    <span>📱</span>
                    <span>Scan QR Dengan Kamera HP / Google Lens</span>
                    <span>🎄</span>
                </span>
            </div>

            <div class="qr-luxury-card px-7 pt-7 pb-5 text-center space-y-3 text-slate-900 relative">
                {{-- Huge QR Wrapper + Center Branded Crest --}}
                <div class="relative inline-flex items-center justify-center p-4 bg-white rounded-3xl border-2 border-amber-200 shadow-inner">
                    <div id="qrcodeCanvasBox" class="flex items-center justify-center"></div>
                    {{-- Small center medallion (safe under QR Level H 30% ECC) --}}
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <div class="w-12 h-12 rounded-2xl bg-white p-1 shadow-md border-2 border-amber-400 flex items-center justify-center">
                            <img src="{{ asset('images/logo-yayasan.png') }}" alt="Pembda" class="w-full h-full object-contain">
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Atau buka langsung di browser HP:</div>
                    <div class="inline-block px-5 py-1.5 rounded-2xl bg-red-50 border-2 border-red-200 text-2xl font-black text-red-800 tracking-tight">
                        {{ preg_replace('#^https?://#', '', $targetUrl) }}
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 text-xs font-black">
                            ✅ Absen Cepat TANPA Login &bull; Cari Nama + Foto Profil &bull; Langsung Foto!
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. BOTTOM: 3-STEP ILLUSTRATED GUIDE --}}
        <div class="space-y-2.5 relative z-10">
            <div class="text-center text-xs font-black uppercase tracking-widest text-amber-300">
                ✦ 3 Langkah Mudah Absen &amp; Ikut Doorprize Natal ✦
            </div>

            <div class="grid grid-cols-3 gap-3 text-slate-900">
                <div class="bg-white/95 rounded-2xl p-3.5 text-center space-y-1.5 border-2 border-amber-300 shadow-md">
                    <div class="w-8 h-8 mx-auto rounded-full bg-red-700 text-white font-black text-sm flex items-center justify-center shadow">1</div>
                    <div class="text-xl leading-none">📷</div>
                    <div class="text-xs font-black text-red-900">Scan QR Code</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Scan QR besar di atas (atau lewat tombol <strong>Absen Natal</strong> di Dashboard PembdaHUB).
                    </p>
                </div>

                <div class="bg-white/95 rounded-2xl p-3.5 text-center space-y-1.5 border-2 border-amber-300 shadow-md">
                    <div class="w-8 h-8 mx-auto rounded-full bg-emerald-700 text-white font-black text-sm flex items-center justify-center shadow">2</div>
                    <div class="text-xl leading-none">🤳</div>
                    <div class="text-xs font-black text-emerald-900">Pilih Nama &amp; Snap</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Cek foto profil &amp; nama Anda, lalu ambil <strong>Foto Pribadi</strong> atau <strong>Foto Grup</strong> berbingkai Natal!
                    </p>
                </div>

                <div class="bg-white/95 rounded-2xl p-3.5 text-center space-y-1.5 border-2 border-amber-300 shadow-md">
                    <div class="w-8 h-8 mx-auto rounded-full bg-amber-500 text-slate-950 font-black text-sm flex items-center justify-center shadow">3</div>
                    <div class="text-xl leading-none">🏆</div>
                    <div class="text-xs font-black text-amber-900">Ucapan &amp; Menang</div>
                    <p class="text-[10.5px] font-semibold text-slate-600 leading-snug">
                        Tulis ucapan terbaik, klik <strong>Launch</strong>, dan share ke <strong>WA / IG / FB / TikTok</strong>!
                    </p>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="text-center text-[10.5px] text-amber-100/95 font-bold pt-2 border-t border-amber-300/35">
                🎁 Doorprize: Foto Pribadi Terbaik (Siswa/Guru Putra-Putri) &bull; Foto Grup Terbaik &bull; Pesan Natal Terbaik (Like Terbanyak &amp; Analisa Sistem)
            </div>
        </div>
    </div>

    <script>
        const TARGET_URL = @js($targetUrl);
        const LOGO_URL = @js(asset('images/logo-yayasan.png'));
        const QR_SIZE = 370;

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

            // Compose festive high-resolution 1000x1160 PNG with QR + title + logo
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

            // White QR card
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
