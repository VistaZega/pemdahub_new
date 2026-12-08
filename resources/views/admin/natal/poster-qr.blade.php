<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Poster QR Absensi Natal {{ $eventYear }} — PembdaHUB</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Plus+Jakarta+Sans:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #1e293b;
        }
        .title-font { font-family: 'Cinzel', serif; }
        .poster-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: linear-gradient(160deg, #7f1d1d 0%, #991b1b 42%, #14532d 100%);
            color: #ffffff;
            border: 8px solid #f59e0b;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
            position: relative;
            overflow: hidden;
        }
        @media print {
            body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .poster-sheet {
                margin: 0 !important;
                width: 100% !important;
                min-height: 100vh !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            @page { size: A4 portrait; margin: 0; }
        }
    </style>
</head>
<body class="pb-10">
    {{-- TOP PRINT ACTION BAR --}}
    <div class="no-print sticky top-0 z-50 bg-slate-950/90 backdrop-blur border-b border-amber-400/30 px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-white">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.natal.index') }}" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">
                <i class="fas fa-arrow-left mr-1.5"></i>Kembali ke Admin Natal
            </a>
            <span class="text-xs text-amber-200 font-bold">Siap Cetak Kertas A4 (Gerbang, Meja Registrasi, &amp; Panggung)</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="downloadQrPng()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold flex items-center gap-1.5">
                <i class="fas fa-download"></i><span>Simpan Gambar QR</span>
            </button>
            <button type="button" onclick="window.print()" class="px-5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black flex items-center gap-1.5 shadow">
                <i class="fas fa-print"></i><span>Cetak Poster (A4)</span>
            </button>
        </div>
    </div>

    {{-- PRINTABLE A4 POSTER --}}
    <div class="poster-sheet p-10 flex flex-col justify-between">
        {{-- Decorative corner snowflakes --}}
        <div style="position: absolute; top: 18px; left: 24px; font-size: 28px; opacity: 0.35;">❄️</div>
        <div style="position: absolute; top: 18px; right: 24px; font-size: 28px; opacity: 0.35;">❄️</div>
        <div style="position: absolute; bottom: 18px; left: 24px; font-size: 28px; opacity: 0.35;">✨</div>
        <div style="position: absolute; bottom: 18px; right: 24px; font-size: 28px; opacity: 0.35;">✨</div>

        {{-- HEADER: LOGO & TITLE --}}
        <div class="text-center space-y-3 relative z-10">
            <div class="inline-flex items-center gap-3 px-5 py-2 rounded-full bg-white/15 border border-amber-300/60">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Yayasan" class="w-10 h-10 rounded-full bg-white p-0.5 object-contain">
                <span class="text-sm font-extrabold tracking-wide text-amber-200 uppercase">Yayasan Perguruan Pembda Nias</span>
            </div>

            <h1 class="title-font text-4xl font-black text-amber-300 leading-tight drop-shadow">
                SNAP HADIR &amp; ABSENSI<br>PERAYAAN NATAL {{ $eventYear }}
            </h1>
            <p class="text-base font-bold text-amber-100">
                📅 {{ \Carbon\Carbon::parse($eventDate)->translatedFormat('l, d F Y') }} &bull; Bebas Jarak GPS &amp; Bebas Jam Masuk
            </p>
        </div>

        {{-- CENTER: BIG QR CODE CARD --}}
        <div class="my-6 mx-auto bg-white text-slate-900 rounded-3xl p-7 shadow-2xl border-4 border-amber-400 text-center space-y-4 max-w-md w-full relative z-10">
            <div class="inline-block px-4 py-1 rounded-full bg-red-700 text-white text-xs font-black uppercase tracking-wider">
                📱 Scan Dengan Kamera HP / Google Lens
            </div>

            <div class="flex justify-center">
                <div id="qrcodeCanvasBox" class="p-3 bg-white rounded-2xl border-2 border-slate-200 inline-flex items-center justify-center"></div>
            </div>

            <div>
                <div class="text-xs font-bold text-slate-500 uppercase">Atau buka langsung di browser HP:</div>
                <div class="text-xl font-black text-red-800 tracking-tight mt-0.5">{{ preg_replace('#^https?://#', '', $targetUrl) }}</div>
                <div class="mt-2 inline-block px-3 py-1 rounded-lg bg-emerald-100 text-emerald-900 text-xs font-extrabold">
                    ✔ Bisa langsung absen TANPA perlu login / tanpa hafal password!
                </div>
            </div>
        </div>

        {{-- BOTTOM: 3-STEP ILLUSTRATED GUIDE --}}
        <div class="space-y-3 relative z-10">
            <div class="text-center text-sm font-black uppercase tracking-widest text-amber-300">
                3 Langkah Mudah Absen &amp; Ikut Doorprize
            </div>
            <div class="grid grid-cols-3 gap-3.5 text-slate-900">
                <div class="bg-white/95 rounded-2xl p-4 text-center space-y-2 border-2 border-amber-300 shadow">
                    <div class="w-11 h-11 mx-auto rounded-full bg-red-700 text-white font-black text-lg flex items-center justify-center">1</div>
                    <div class="text-2xl">📷</div>
                    <div class="text-sm font-black text-red-900">Scan QR Code</div>
                    <p class="text-xs font-semibold text-slate-600 leading-snug">
                        Scan QR di atas (atau klik tombol <strong>Absen Natal</strong> di Dashboard PembdaHUB).
                    </p>
                </div>

                <div class="bg-white/95 rounded-2xl p-4 text-center space-y-2 border-2 border-amber-300 shadow">
                    <div class="w-11 h-11 mx-auto rounded-full bg-emerald-700 text-white font-black text-lg flex items-center justify-center">2</div>
                    <div class="text-2xl">👤</div>
                    <div class="text-sm font-black text-emerald-900">Pilih Nama &amp; Foto</div>
                    <p class="text-xs font-semibold text-slate-600 leading-snug">
                        Cari nama Anda sendiri, pilih <strong>Foto Mandiri</strong> atau <strong>Foto Grup</strong> dengan frame Natal!
                    </p>
                </div>

                <div class="bg-white/95 rounded-2xl p-4 text-center space-y-2 border-2 border-amber-300 shadow">
                    <div class="w-11 h-11 mx-auto rounded-full bg-amber-500 text-slate-950 font-black text-lg flex items-center justify-center">3</div>
                    <div class="text-2xl">🏆</div>
                    <div class="text-sm font-black text-amber-900">Ucapan &amp; Share</div>
                    <p class="text-xs font-semibold text-slate-600 leading-snug">
                        Kirim ucapan Natal terbaik, klik <strong>Launch</strong>, dan share ke <strong>WA / IG / FB / TikTok</strong>!
                    </p>
                </div>
            </div>
        </div>

        {{-- FOOTER --}}
        <div class="text-center text-xs text-amber-100/90 font-bold pt-4 border-t border-amber-300/30 relative z-10">
            🏆 Doorprize: Foto Pribadi Terbaik (Siswa/Guru Putra-Putri) &bull; Foto Grup Terbaik &bull; Pesan Natal Terbaik (Like Terbanyak &amp; Analisa Sistem)
        </div>
    </div>

    <script>
        const TARGET_URL = @js($targetUrl);

        document.addEventListener('DOMContentLoaded', () => {
            const box = document.getElementById('qrcodeCanvasBox');
            if (typeof QRCode !== 'undefined') {
                new QRCode(box, {
                    text: TARGET_URL,
                    width: 280,
                    height: 280,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.H,
                });
            } else {
                const img = document.createElement('img');
                img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' + encodeURIComponent(TARGET_URL);
                img.alt = 'QR Code Natal Pembda';
                img.className = 'w-72 h-72';
                box.appendChild(img);
            }
        });

        function downloadQrPng() {
            const canvas = document.querySelector('#qrcodeCanvasBox canvas');
            if (canvas) {
                const a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = 'QR_Absensi_Natal_Pembda_2026.png';
                document.body.appendChild(a);
                a.click();
                a.remove();
                return;
            }
            const img = document.querySelector('#qrcodeCanvasBox img');
            if (img) window.open(img.src, '_blank');
        }
    </script>
</body>
</html>
