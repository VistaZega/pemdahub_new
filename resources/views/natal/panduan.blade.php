<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Book Absensi Natal {{ $eventYear }} — Perguruan Pembda Nias</title>
    <link rel="icon" href="{{ asset('images/logo-yayasan.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #0f172a; }
        .title-font { font-family: 'Cinzel', serif; }
        .section-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 1.25rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            break-inside: avoid;
        }
        @media print {
            body { background: #ffffff !important; font-size: 11px !important; }
            .no-print { display: none !important; }
            .section-card { box-shadow: none !important; border: 1px solid #94a3b8 !important; }
            .print-break { page-break-before: always; }
        }
    </style>
</head>
<body class="pb-14">

    {{-- TOP ACTION BAR --}}
    <div class="no-print sticky top-0 z-40 bg-slate-900/95 backdrop-blur border-b border-amber-400/30 text-white px-4 py-3">
        <div class="max-w-4xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Pembda" class="w-8 h-8 rounded-full bg-white p-0.5 object-contain">
                <div>
                    <div class="text-xs font-black text-amber-300 uppercase tracking-wide">Manual Book Resmi</div>
                    <div class="text-[11px] text-slate-300">Absensi &amp; Snap Hadir Perayaan Natal {{ $eventYear }}</div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs inline-flex items-center gap-1.5">
                    <i class="fas fa-print"></i><span>Cetak / Simpan PDF</span>
                </button>
                <a href="{{ route('natal.index') }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-extrabold text-xs inline-flex items-center gap-1.5">
                    <i class="fas fa-camera-retro"></i><span>Buka /natal</span>
                </a>
                @if(!empty($isCommitteeOrAdmin))
                    <a href="{{ route('admin.natal.index') }}"
                       class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-xs inline-flex items-center gap-1.5">
                        <i class="fas fa-user-shield"></i><span>Panel Panitia</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 pt-6 space-y-6">

        {{-- COVER BANNER --}}
        <div class="rounded-3xl p-6 sm:p-8 text-white border-2 border-amber-400 shadow-lg"
             style="background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 48%, #14532d 100%);">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <img src="{{ asset('images/logo-yayasan.png') }}" alt="Logo Yayasan"
                     class="w-16 h-16 rounded-2xl bg-white p-1.5 object-contain border-2 border-amber-300 shrink-0">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/60 text-amber-200 text-[11px] font-black uppercase tracking-wider">
                        <span>📖</span> Panduan Penggunaan PembdaHUB
                    </div>
                    <h1 class="title-font text-xl sm:text-3xl font-black text-white leading-tight">
                        MANUAL BOOK ABSENSI PERAYAAN NATAL {{ $eventYear }}
                    </h1>
                    <p class="text-xs sm:text-sm text-amber-100">
                        Keluarga Besar Yayasan Perguruan Pembda Nias &bull; Jadwal Acara:
                        <strong class="text-amber-300">{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>
                    </p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <div class="rounded-xl p-3 bg-black/25 border border-white/15">
                    <div class="text-amber-300 font-black">🌐 Alamat Akses Resmi</div>
                    <div class="font-bold mt-0.5 break-all">{{ $targetUrl }}</div>
                </div>
                <div class="rounded-xl p-3 bg-black/25 border border-white/15">
                    <div class="text-amber-300 font-black">📍 Ketentuan Lokasi &amp; Jam</div>
                    <div class="font-semibold mt-0.5">Bebas Radius GPS &amp; Bebas Jam Masuk pada hari acara.</div>
                </div>
                <div class="rounded-xl p-3 bg-black/25 border border-white/15">
                    <div class="text-amber-300 font-black">🏫 Unit Sekolah Tercatat</div>
                    <div class="font-semibold mt-0.5">{{ $schools->pluck('name')->implode(', ') }} &amp; Guru/Pegawai</div>
                </div>
            </div>
        </div>

        {{-- DAFTAR ISI CEPAT --}}
        <div class="no-print section-card p-4">
            <div class="text-xs font-black uppercase tracking-wider text-slate-500 mb-2">Daftar Isi Cepat</div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <a href="#bab-1" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100">1. Persiapan &amp; Ketentuan</a>
                <a href="#bab-2" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100">2. Cara Absen Siswa (2 Jalur)</a>
                <a href="#bab-3" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100">3. Cara Absen Guru &amp; Foto Grup</a>
                <a href="#bab-4" class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 hover:bg-indigo-100">4. Panduan Panitia &amp; Admin</a>
                <a href="#bab-5" class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100">5. Snap Hadir, Galeri &amp; Doorprize</a>
                <a href="#bab-6" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-800 border border-slate-300 hover:bg-slate-200">6. Solusi Kendala (FAQ)</a>
            </div>
        </div>

        {{-- BAB 1 --}}
        <section id="bab-1" class="section-card p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-rose-700 text-white font-black flex items-center justify-center text-sm shrink-0">1</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Ketentuan Umum &amp; Dua Cara Masuk Absensi</h2>
                    <p class="text-xs text-slate-500">Berlaku untuk seluruh siswa SMP, SMA, SMK serta Guru &amp; Pegawai Yayasan Perguruan Pembda Nias.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs sm:text-sm leading-relaxed">
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1.5">
                    <div class="font-black text-emerald-900"><i class="fas fa-user-lock mr-1.5"></i>Jalur 1: Login Akun PembdaHUB (Utama)</div>
                    <p class="text-slate-700 text-xs">
                        Disarankan bagi siswa &amp; guru yang sudah terbiasa membuka PembdaHUB (Web atau Aplikasi Android). Setelah login, nama dan kelas/unit terdeteksi otomatis.
                    </p>
                </div>
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-1.5">
                    <div class="font-black text-amber-900"><i class="fas fa-qrcode mr-1.5"></i>Jalur 2: Scan QR Tanpa Login (Alternatif Cepat)</div>
                    <p class="text-slate-700 text-xs">
                        Disiapkan khusus bagi siswa/peserta yang belum terbiasa login. Cukup scan QR Code di gerbang/meja registrasi, cari &amp; pilih nama sendiri dengan 1 klik konfirmasi (<strong>tanpa PIN &amp; tanpa angka tanggal lahir</strong>), lalu langsung foto.
                    </p>
                </div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                <div><strong>📌 Catatan Penting:</strong></div>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Setiap peserta yang mengunggah/mengambil foto dan menekan tombol <strong>LAUNCH FOTO &amp; ABSEN HADIR</strong> tepat pada Tanggal Acara Resmi otomatis tercatat <strong>HADIR</strong> di rekap absensi sekolah &amp; kepegawaian.</li>
                    <li><strong>Mode Uji Coba Pra-Acara:</strong> Jika fitur diaktifkan untuk pengetesan/simulasi sebelum Tanggal Acara Resmi (<strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>), kiriman foto hanya masuk ke Galeri Natal &amp; <strong>TIDAK dicatat ke Absensi Utama PembdaHUB</strong> agar absensi KBM harian tetap bersih.</li>
                    <li><strong>Aturan 1 Orang = 1 Foto Pribadi:</strong> Jika siswa mengulangi foto pribadi, foto pribadi sebelumnya otomatis diganti oleh foto terbaru agar galeri tetap rapi. Namun siswa tetap boleh ikut dalam <strong>Foto Grup</strong>.</li>
                </ul>
            </div>
        </section>

        {{-- BAB 2 --}}
        <section id="bab-2" class="section-card p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-black flex items-center justify-center text-sm shrink-0">2</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Cara Absen Siswa</h2>
                    <p class="text-xs text-slate-500">Pilih Jalur A (via Dashboard) atau Jalur B (via Scan QR tanpa login).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Jalur A --}}
                <div class="p-4 rounded-2xl border border-emerald-200 bg-emerald-50/40 space-y-2.5">
                    <div class="text-sm font-black text-emerald-900">A. Lewat Akun PembdaHUB (Sudah Login)</div>
                    <ol class="list-decimal pl-5 space-y-1.5 text-xs text-slate-700">
                        <li>Buka <strong>perguruanpembda.com</strong> (atau aplikasi mobile PembdaHUB) lalu <strong>Login</strong> sebagai Siswa.</li>
                        <li>Pada halaman Dashboard Siswa (atau menu Absensi), klik kartu/tombol <strong>Absen Natal {{ $eventYear }}</strong>.</li>
                        <li>Halaman akan otomatis membuka <code>/natal</code> dengan nama &amp; kelas Anda sudah terpilih.</li>
                        <li>Pilih sumber foto: tekan <strong>Kamera Live</strong> untuk foto langsung atau <strong>Galeri</strong> untuk memilih foto yang sudah diambil.</li>
                        <li>Pilih rasio layar (<strong>9:16</strong>, <strong>1:1</strong>, atau <strong>16:9</strong>), geser panah <strong>&lt; &gt;</strong> untuk memilih bingkai/frame Natal, lalu pilih filter &amp; pose.</li>
                        <li>Ketik <strong>Ucapan Selamat Natal</strong> Anda (minimal 3 karakter).</li>
                        <li>Klik tombol merah besar <strong>LAUNCH FOTO &amp; ABSEN HADIR</strong>. Selesai!</li>
                    </ol>
                </div>

                {{-- Jalur B --}}
                <div class="p-4 rounded-2xl border border-amber-300 bg-amber-50/50 space-y-2.5">
                    <div class="text-sm font-black text-amber-900">B. Lewat Scan QR Code (Tanpa Login)</div>
                    <ol class="list-decimal pl-5 space-y-1.5 text-xs text-slate-700">
                        <li>Arahkan kamera HP / Google Lens / pemindai QR ke <strong>Poster QR Absensi Natal</strong> di gerbang masuk, meja registrasi, atau samping panggung.</li>
                        <li>Buka tautan <code>{{ $targetUrl }}</code> di browser HP.</li>
                        <li>Di kotak <strong>"Langkah 1: Cari &amp; Pilih Nama Anda"</strong>:
                            <ul class="list-disc pl-4 mt-1 space-y-0.5 text-slate-600">
                                <li>Pastikan pilihan di kolom kiri adalah <strong>Siswa</strong>.</li>
                                <li>Pilih Unit Sekolah (SMP / SMA / SMK) agar pencarian lebih cepat.</li>
                                <li>Ketik minimal 2 huruf nama lengkap atau nama kelas Anda (misal: <code>XI TKJ</code>).</li>
                            </ul>
                        </li>
                        <li>Klik nama Anda yang muncul pada hasil pencarian.</li>
                        <li>Periksa nama &amp; kelas pada kotak konfirmasi kuning, lalu klik <strong>Ya, Ini Saya — Lanjut Foto</strong> <em>(pastikan memilih nama diri sendiri dengan jujur)</em>.</li>
                        <li>Ambil/unggah foto di Snap Hadir, pilih bingkai, tulis ucapan Natal, lalu klik <strong>LAUNCH FOTO &amp; ABSEN HADIR</strong>.</li>
                    </ol>
                </div>
            </div>

            <div class="p-4 rounded-2xl border border-indigo-200 bg-indigo-50/50 space-y-1.5 text-xs text-slate-700">
                <div class="text-sm font-black text-indigo-950">🤝 Pinjam HP Teman &amp; Kembali ke Kartu Sendiri Tanpa Login</div>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Jika A sudah masuk/foto lalu B meminjam HP A:</strong> Cukup ketuk tombol <strong>Pinjam HP / Ganti</strong> (di bar nama bagian atas atau di tab Kartu &amp; Share). Ini mengganti peserta aktif di studio Snap Hadir tanpa merusak atau mengeluarkan login akun A! B lalu mencari namanya sendiri dan mengambil foto.</li>
                    <li><strong>Jika B sudah selesai &amp; HP dikembalikan ke A:</strong>
                        <ul class="list-disc pl-5 mt-0.5 space-y-0.5 text-slate-600">
                            <li>Jika A login akun PembdaHUB, cukup klik tombol hijau <strong>Kembali ke Akun Saya</strong>.</li>
                            <li>Jika A tidak login, cukup ketuk nama A di kotak <strong>Pernah Masuk di HP Ini</strong> (atau cari lagi nama A di kolom pencarian) — <strong>Kartu Natal &amp; sesi A otomatis dipulihkan</strong> untuk dilihat, diunduh, dibagikan, atau diedit kembali.</li>
                        </ul>
                    </li>
                    <li>Tersedia pula tombol <strong>Logout</strong> di bar atas jika pemilik akun ingin benar-benar keluar dari akun PembdaHUB.</li>
                </ul>
            </div>
        </section>

        {{-- BAB 3 --}}
        <section id="bab-3" class="section-card p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-blue-700 text-white font-black flex items-center justify-center text-sm shrink-0">3</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Cara Absen Guru, Pegawai &amp; Foto Rombongan (Grup)</h2>
                    <p class="text-xs text-slate-500">Tersinkron otomatis ke Absensi Kepegawaian (Guru &amp; Staf) serta Absensi Siswa bila memotret grup.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700">
                <div class="p-4 rounded-2xl border border-blue-200 bg-blue-50/40 space-y-2">
                    <div class="text-sm font-black text-blue-900">A. Absen Mandiri Guru &amp; Pegawai</div>
                    <ol class="list-decimal pl-5 space-y-1.5">
                        <li>Login ke <strong>Portal Guru / Pegawai</strong> di PembdaHUB (atau Scan QR lalu pilih tab <strong>Guru/Pegawai</strong> pada pencarian nama).</li>
                        <li>Di Dashboard Guru, klik tombol <strong>Absen Natal Saya</strong> pada banner Natal emas-merah.</li>
                        <li>Ambil foto di Snap Hadir, pilih frame &amp; filter Natal, isi ucapan, lalu tekan <strong>LAUNCH FOTO &amp; ABSEN HADIR</strong>.</li>
                        <li>Kehadiran langsung tercatat di tabel absensi pegawai pada tanggal acara tanpa batasan radius GPS maupun jam masuk.</li>
                    </ol>
                </div>
                <div class="p-4 rounded-2xl border border-teal-200 bg-teal-50/40 space-y-2">
                    <div class="text-sm font-black text-teal-900">B. Absen Foto Grup / Bantu Absen Rombongan Siswa</div>
                    <ol class="list-decimal pl-5 space-y-1.5">
                        <li>Di Dashboard Guru klik <strong>Bantu Absen Siswa (Grup)</strong>, atau di dalam Snap Hadir pilih jenis foto <strong>Grup (Rombongan)</strong>.</li>
                        <li>Ambil foto bersama siswa / rekan guru / keluarga besar (maksimal <strong>20 orang</strong> per foto grup).</li>
                        <li>Pada bagian <strong>Peserta dalam Foto</strong>, ketik dan klik nama setiap siswa atau guru yang ikut berfoto agar namanya masuk daftar tag.</li>
                        <li>Tulis ucapan Natal grup lalu klik <strong>LAUNCH FOTO &amp; ABSEN HADIR</strong>.</li>
                        <li><strong>Seluruh siswa dan guru yang ditandai</strong> pada foto grup tersebut otomatis tercatat hadir sekaligus!</li>
                    </ol>
                </div>
            </div>
        </section>

        {{-- BAB 4 --}}
        <section id="bab-4" class="section-card p-5 sm:p-6 space-y-4 print-break">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-indigo-700 text-white font-black flex items-center justify-center text-sm shrink-0">4</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Panduan Khusus Panitia &amp; Admin</h2>
                    <p class="text-xs text-slate-500">Delegasi akses Panitia/Guru agar pengelolaan acara tidak bergantung pada satu admin saja.</p>
                </div>
            </div>

            <div class="space-y-3 text-xs text-slate-700">
                <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-2">
                    <div class="text-sm font-black text-indigo-950">A. Cara Admin Menunjuk Panitia / Guru &amp; Mengatur Aksesibilitas</div>
                    <ol class="list-decimal pl-5 space-y-1">
                        <li>Admin masuk ke menu <strong>Natal 2026 &amp; Doorprize</strong> (<code>/admin/natal</code>).</li>
                        <li>Buka panel <strong>🛡️ Pengaturan Aksesibilitas &amp; Penunjukan Panitia / Guru Natal</strong>.</li>
                        <li>Pilih <strong>Mode Akses Halaman <code>perguruanpembda.com/natal</code></strong>:
                            <ul class="list-disc pl-5 mt-1 space-y-0.5">
                                <li><strong>Otomatis (Jadwal / Test Mode):</strong> Siswa, guru, dan tamu QR bisa absen pada Tanggal Acara atau saat Test Mode aktif. Admin &amp; Panitia bisa akses kapan saja.</li>
                                <li><strong>Khusus Admin &amp; Panitia Ditunjuk:</strong> Mengunci <code>/natal</code> agar hanya bisa dibuka oleh Admin dan Guru/Panitia yang ditunjuk (ideal untuk gladi bersih atau meja panitia terpusat).</li>
                                <li><strong>Terbuka Penuh Sekarang:</strong> Langsung membuka akses Snap Hadir &amp; QR untuk semua peserta saat ini juga.</li>
                            </ul>
                        </li>
                        <li>Cari dan centang nama Guru/Staf pada daftar kandidat, tentukan apakah Panitia boleh mengakses panel kurasi <code>/admin/natal</code>, lalu klik <strong>Simpan Aksesibilitas &amp; Daftar Panitia</strong>.</li>
                    </ol>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="font-black text-slate-900">B. Cara Guru/Panitia Terpilih Mengakses Sistem</div>
                        <ul class="list-disc pl-5 space-y-1">
                            <li>Login ke <strong>Portal Guru</strong> PembdaHUB seperti biasa.</li>
                            <li>Di sidebar kiri pada grup <strong>Tugas Tambahan &amp; Panitia</strong> muncul menu <strong>🎄 Panitia Natal {{ $eventYear }}</strong> dan <strong>Panel Kurasi &amp; QR Natal</strong>.</li>
                            <li>Di Dashboard Guru juga muncul tombol <strong>Panel Panitia &amp; QR</strong>.</li>
                            <li>Saat membuka <code>perguruanpembda.com/natal</code>, Panitia bebas memotretkan siswa/rombongan berkali-kali, serta dapat mengedit atau menghapus foto jika ada salah tag nama/ucapan.</li>
                        </ul>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="font-black text-slate-900">C. Checklist Tugas Panitia di Hari Acara</div>
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Cetak <strong>Poster QR Absensi</strong> via tombol di <code>/admin/natal/poster-qr</code> dan tempel di gerbang masuk, meja registrasi, serta samping panggung.</li>
                            <li>Pastikan mode akses <code>/natal</code> pada posisi <strong>Otomatis</strong> atau <strong>Terbuka Penuh</strong> sebelum tamu/siswa berdatangan.</li>
                            <li>Buka <strong>Layar Proyektor Panggung</strong> (<code>/natal/panggung</code>) di laptop operator proyektor untuk menampilkan foto masuk secara live &amp; pengumuman pemenang.</li>
                            <li>Saat sesi Doorprize, klik <strong>Hitung &amp; Kunci Pemenang Otomatis</strong> di <code>/admin/natal</code> untuk mengumumkan pemenang tanpa memeriksa foto satu per satu.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        {{-- BAB 5 --}}
        <section id="bab-5" class="section-card p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-amber-600 text-white font-black flex items-center justify-center text-sm shrink-0">5</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Fitur Snap Hadir, Kartu Share, Galeri &amp; Penilaian Doorprize</h2>
                    <p class="text-xs text-slate-500">Panduan memaksimalkan kualitas foto dan pemahaman sistem like &amp; pemenang.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-slate-700">
                <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200 space-y-1.5">
                    <div class="font-black text-amber-900">📸 Snap Hadir &amp; Kartu Share</div>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Tersedia 3 rasio presisi: <strong>9:16 (Story)</strong>, <strong>1:1 (Square)</strong>, dan <strong>16:9 (Landscape)</strong> — masing-masing memiliki bingkai realistis &amp; vektor khusus agar bingkai tidak gepeng.</li>
                        <li>Pada tab <strong>Kartu &amp; Share</strong>, peserta dapat menekan <strong>Simpan HD</strong> untuk mengunduh gambar hasil edit, atau membagikan ucapan ke WhatsApp / Instagram / TikTok / Facebook.</li>
                        <li>Tombol <strong>Edit Foto / Ucapan</strong> tersedia bila ingin memperbaiki ucapan atau mengganti bingkai.</li>
                    </ul>
                </div>
                <div class="p-4 rounded-2xl bg-rose-50/50 border border-rose-200 space-y-1.5">
                    <div class="font-black text-rose-900">🏆 Galeri &amp; Kategori Doorprize</div>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Di tab <strong>Galeri</strong>, peserta bisa menyaring foto per unit/kategori dan memberi apresiasi bertema Natal secara terpisah: <strong>🎄 Like Foto Mandiri</strong> (Pohon Natal), <strong>🎅 Like Foto Grup</strong> (Topi Santa Claus), dan <strong>🔔 Like Kata-Kata Terbaik</strong> (Lonceng Natal).</li>
                        <li><strong>6 Kategori Kejuaraan Resmi:</strong> <em>Siswa Putra</em>, <em>Siswa Putri</em>, <em>Guru/Pegawai Pria</em>, <em>Guru/Pegawai Wanita</em>, <em>Foto Grup Terbaik</em>, dan <em>Pesan Natal Terbaik</em>. Prioritas penentuan juara adalah <strong>Like Terbanyak</strong> (bila suatu kategori belum memenuhi syarat minimal like, evaluasi sistem otomatis menentukan pemenang di belakang layar). Juara tetap berstatus <em>Draft</em> hingga Panitia klik <strong>Tayangkan ke Layar Proyektor</strong>.</li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- BAB 6 --}}
        <section id="bab-6" class="section-card p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5 border-b border-slate-200 pb-3">
                <span class="w-8 h-8 rounded-xl bg-slate-800 text-white font-black flex items-center justify-center text-sm shrink-0">6</span>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Solusi Cepat Kendala di Lapangan (FAQ)</h2>
                    <p class="text-xs text-slate-500">Langkah penanganan cepat jika peserta mengalami kendala teknis.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-200 text-xs">
                <div class="py-2.5 space-y-1">
                    <div class="font-black text-slate-900">❓ Kamera tidak muncul / layar hitam saat klik "Kamera Live"</div>
                    <div class="text-slate-600">Pastikan akses izin kamera (<em>Allow Camera</em>) di browser HP sudah diizinkan, buka lewat Chrome/Safari langsung (bukan browser dalam aplikasi seperti QR reader bawaan yang membatasi kamera), atau gunakan tombol <strong>Galeri</strong> untuk mengunggah foto dari kamera bawaan HP.</div>
                </div>
                <div class="py-2.5 space-y-1">
                    <div class="font-black text-slate-900">❓ Muncul pesan "Halaman Absensi Natal Dikhususkan untuk Panitia &amp; Admin"</div>
                    <div class="text-slate-600">Admin sedang menyalakan mode <em>Khusus Panitia</em> di Pengaturan Aksesibilitas. Bila Anda adalah Guru/Panitia yang ditunjuk, klik tombol <strong>Login Akun Panitia / Guru</strong>. Bila acara sudah dimulai untuk umum, Admin perlu mengubah Mode Akses ke <strong>Otomatis</strong> atau <strong>Terbuka Penuh Sekarang</strong>.</div>
                </div>
                <div class="py-2.5 space-y-1">
                    <div class="font-black text-slate-900">❓ Siswa salah memilih nama atau salah ketik ucapan setelah Launch</div>
                    <div class="text-slate-600">Jika masih menggunakan HP yang sama, buka tab <strong>Kartu &amp; Share</strong> lalu klik tombol <strong>Edit</strong> atau <strong>Hapus &amp; Ulangi</strong>. Jika kendala terjadi setelah tutup browser, minta <strong>Panitia/Guru Natal</strong> membantu mengedit atau menghapus dari galeri/panel panitia.</div>
                </div>
                <div class="py-2.5 space-y-1">
                    <div class="font-black text-slate-900">❓ Nama siswa tidak muncul saat dicari pada kartu "Cari Nama Anda"</div>
                    <div class="text-slate-600">Pastikan pilihan tab kategori di atas pencarian adalah <strong>Siswa</strong> (bukan Guru/Pegawai) dan coba kosongkan filter unit ke <strong>Semua Unit</strong>, lalu ketik 3–4 huruf nama depan atau NIS.</div>
                </div>
            </div>
        </section>

        <div class="text-center text-[11px] text-slate-500 pt-2">
            Dokumen Resmi Sistem PembdaHUB &bull; Yayasan Perguruan Pembda Nias &bull; Perayaan Natal {{ $eventYear }}
        </div>
    </div>
</body>
</html>
