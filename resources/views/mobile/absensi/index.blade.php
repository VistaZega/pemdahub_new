@extends('mobile.layouts.app')

@section('title', 'Absensi Mobile Pro - PembdaHUB')

@section('content')
<div class="space-y-4">
    <!-- Header Title -->
    <div>
        <h2 class="text-lg font-black text-slate-900">Absensi & Presensi</h2>
        <p class="text-[11px] text-slate-500 font-medium">Presensi Mandiri GPS & Catatan Kehadiran</p>
    </div>

    <!-- Special 17 August Independence Day Card (HUT RI Merah-Putih) -->
    @if(date('m-d') === '08-17')
        <div class="p-4 rounded-3xl bg-gradient-to-r from-red-600 via-rose-600 to-white border-2 border-red-500 shadow-lg text-white space-y-2 relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="px-3 py-0.5 rounded-full text-[10px] font-black uppercase bg-white text-red-700 shadow border border-red-200">
                    🇮🇩 DIRGAHAYU REPUBLIK INDONESIA
                </span>
                <span class="text-xs font-black text-slate-800 bg-white/90 px-2 py-0.5 rounded-lg border border-slate-200">17 AGUSTUS</span>
            </div>
            <h3 class="text-base font-black text-white leading-tight drop-shadow-md">HUT RI Ke-81 — MERDEKA! ✊</h3>
            <p class="text-[11px] text-red-50 font-bold leading-relaxed drop-shadow-sm">
                Selamat Hari Kemerdekaan Republik Indonesia! Mari isi kemerdekaan dengan semangat belajar, berkarya, dan menjadi kebanggaan Bangsa! 🇮🇩✨
            </p>
        </div>
    @endif

    @php
        $isPjjStudent = isset($student) && $student ? \App\Services\PjjEmergencyService::isPjjActiveForStudent($student) : false;
        $pjjConfig = \App\Services\PjjEmergencyService::getPjjConfig();
        $isNatalMobileAbsensi = \App\Models\NatalCheckin::isEventActiveForDashboard(auth()->user());
        $isNatalEventDay = \App\Services\NatalAttendanceService::isActualEventDay();
    @endphp

    @if($isNatalMobileAbsensi)
        {{-- Natal Banner v20261209r5 --}}
        <div class="p-4 rounded-3xl shadow-lg space-y-3"
             style="background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 50%, #14532d 100%); border: 2px solid #f59e0b; color: #ffffff;">
            <div class="flex items-center justify-between gap-2">
                <span style="padding: 0.2rem 0.65rem; border-radius: 9999px; font-size: 10px; font-weight: 900; background: #fbbf24; color: #1c1917; text-transform: uppercase;">
                    {{ $isNatalEventDay ? '🎄 Perayaan Natal Pembda 2026' : '🧪 Uji Coba Pra-Acara Natal' }}
                </span>
                <span style="font-size: 10px; font-weight: 800; color: #fef08a;">
                    {{ $isNatalEventDay ? 'Bebas GPS & Jam' : 'Tidak Masuk Absensi Utama' }}
                </span>
            </div>
            <h3 style="font-size: 1rem; font-weight: 900; color: #ffffff; line-height: 1.25;">
                {{ $isNatalEventDay ? 'Absensi Khusus Snap Hadir Natal Aktif!' : 'Uji Coba Snap Hadir Natal (Pra-Acara)' }}
            </h3>
            <p style="font-size: 11px; color: #fef3c7; line-height: 1.45;">
                @if($isNatalEventDay)
                    Ambil foto (mandiri atau grup), tulis ucapan Selamat Natal, ikuti Doorprize, dan bagikan ke WA, FB, IG, atau TikTok. Kehadiran otomatis tercatat Hadir!
                @else
                    Uji coba sebelum <strong>{{ \Carbon\Carbon::parse(\App\Models\NatalCheckin::getEventDate())->translatedFormat('d F Y') }}</strong> hanya masuk ke Galeri Natal &amp; <strong>TIDAK dicatat ke Absensi Utama PembdaHUB</strong>.
                @endif
            </p>
            <a href="{{ route('natal.index') }}"
               style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; padding: 0.75rem 1rem; border-radius: 0.9rem; background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #1c1917; font-size: 0.85rem; font-weight: 900; text-decoration: none; box-shadow: 0 4px 12px rgba(0,0,0,0.25);">
                <i class="fa-solid fa-camera-retro"></i>
                <span>{{ $isNatalEventDay ? 'Buka Absensi & Snap Hadir Natal →' : 'Buka Uji Coba Snap Hadir →' }}</span>
            </a>
        </div>
    @endif

    <!-- GPS Presensi Card (UI/UX Pro Max Gradient Card) -->
    <div class="bg-gradient-to-br {{ $isPjjStudent && (!isset($activePkl) || !$activePkl) ? 'from-amber-600 via-orange-600 to-amber-700 shadow-amber-500/25' : 'from-emerald-600 via-teal-600 to-emerald-700 shadow-emerald-500/25' }} rounded-3xl p-5 text-white shadow-lg text-center relative overflow-hidden"
         x-data="mobileAbsensiGpsCard()">
        @if(isset($activePkl) && $activePkl)
            <div class="mb-3 p-3 rounded-2xl bg-amber-400/20 border border-amber-300/40 text-amber-100 text-left flex items-start gap-2.5 backdrop-blur-md">
                <div class="w-8 h-8 rounded-xl bg-amber-400 text-slate-900 flex items-center justify-center shrink-0 font-black text-sm shadow">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <div class="space-y-0.5">
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-amber-400 text-slate-900 inline-block">Siswa Status PKL</span>
                    <h4 class="text-xs font-black text-white leading-tight">Presensi Lokasi PKL DUDI</h4>
                    <p class="text-[10px] text-amber-100 font-medium">
                        Mitra: <strong>{{ $activePkl->dudi->name ?? ($activePkl->company_name ?? 'Mitra DUDI') }}</strong><br>
                        ✨ Jam kerja fleksibel industri (selalu dianggap Hadir) & bebas radius lokasi sekolah.
                    </p>
                </div>
            </div>
        @elseif($isPjjStudent)
            <div class="mb-3 p-3 rounded-2xl bg-white/20 border border-white/30 text-amber-50 text-left flex items-start gap-2.5 backdrop-blur-md">
                <div class="w-8 h-8 rounded-xl bg-white text-amber-800 flex items-center justify-center shrink-0 font-black text-sm shadow">
                    <i class="fa-solid fa-head-side-mask"></i>
                </div>
                <div class="space-y-0.5">
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-white text-amber-900 inline-block">Mode PJJ Tanggap Bencana</span>
                    <h4 class="text-xs font-black text-white leading-tight">Belajar Dari Rumah (BDR)</h4>
                    <p class="text-[10px] text-amber-100 font-medium leading-relaxed">
                        ✨ Bebas batas radius sekolah. Anda dapat presensi langsung dari rumah atau otomatis tercatat saat aktif di modul LMS PembdaHUB.
                    </p>
                </div>
            </div>
        @endif

        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white/20 text-white text-2xl mb-3 shadow-md border border-white/30 backdrop-blur-md">
            <i class="fa-solid {{ isset($activePkl) && $activePkl ? 'fa-briefcase' : ($isPjjStudent ? 'fa-house-laptop' : 'fa-location-dot') }}"></i>
        </div>

        <h3 class="text-base font-black text-white mb-1">
            {{ isset($activePkl) && $activePkl ? 'Presensi Mandiri PKL (DUDI)' : ($isPjjStudent ? 'Presensi Mandiri PJJ (Dari Rumah)' : 'Presensi Mandiri GPS') }}
        </h3>
        <p class="text-xs {{ $isPjjStudent ? 'text-amber-100' : 'text-emerald-100' }} mb-3 max-w-xs mx-auto font-medium">
            {{ isset($activePkl) && $activePkl 
                ? 'Presensi kehadiran langsung dari lokasi industri/kantor PKL Anda.' 
                : ($isPjjStudent 
                    ? 'Presensi kehadiran dari rumah dalam rangka Tanggap Darurat Bencana Kabut Asap.'
                    : 'Pastikan Anda berada di lingkungan sekolah (lapangan upacara, selasar, atau di teras kelas) agar GPS satelit mengunci lokasi dengan akurat.') }}
        </p>

        @if(!isset($activePkl) || !$activePkl)
            @if($isPjjStudent)
                <div class="mb-4 px-3.5 py-2.5 rounded-2xl bg-white/15 border border-white/25 text-white text-[11px] text-center font-medium leading-relaxed backdrop-blur-md flex items-center justify-center gap-2">
                    <span>🏠 Presensi mandiri dari rumah didukung tag GPS. Tetap semangat belajar di LMS!</span>
                </div>
            @else
                <div class="mb-4 px-3.5 py-2.5 rounded-2xl bg-white/15 border border-white/25 text-white text-[11px] text-center font-medium leading-relaxed backdrop-blur-md">
                    💡 Pastikan berada di <strong>lapangan upacara, selasar, atau di teras kelas</strong>. Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via <strong>Scan RFID / QR Code</strong> atau <strong>Manual melalui Wali Kelas</strong>.
                </div>
            @endif
        @endif

        @if($todayAttendance)
            @php
                $isNotCheckedOut = empty($todayAttendance->time_out) || in_array($todayAttendance->time_out, ['00:00:00', '00:00']);
            @endphp
            <div class="p-3.5 rounded-2xl bg-white/20 border border-white/30 text-white text-xs font-black inline-flex flex-wrap items-center justify-center gap-2 mb-3 backdrop-blur-md shadow">
                <i class="fa-solid fa-circle-check text-emerald-300 text-sm"></i>
                <span>Sudah Absen Masuk: {{ $todayAttendance->time_in }} ({{ strtoupper($todayAttendance->status) }}{{ isset($activePkl) && $activePkl ? ' - PKL' : ($isPjjStudent ? ' - PJJ' : '') }})</span>
                @if(!$isNotCheckedOut)
                    <span>• Pulang: {{ $todayAttendance->time_out }}</span>
                @endif
            </div>

            @if($isNotCheckedOut)
                <button @click="doGpsScan()" :disabled="loading"
                        class="w-full py-3.5 px-6 bg-white {{ $isPjjStudent ? 'text-amber-800' : 'text-emerald-800' }} font-black text-xs rounded-2xl shadow-xl hover:bg-emerald-50 transition transform active:scale-95 flex items-center justify-center gap-2">
                    <template x-if="loading">
                        <i class="fa-solid fa-spinner animate-spin text-sm"></i>
                    </template>
                    <template x-if="!loading">
                        <i class="fa-solid fa-right-from-bracket text-blue-600 text-base"></i>
                    </template>
                    <span x-text="loading ? statusMsg : '{{ isset($activePkl) && $activePkl ? 'KIRIM PRESENSI PULANG PKL' : ($isPjjStudent ? 'KIRIM PRESENSI SELESAI PJJ' : 'KIRIM PRESENSI PULANG SEKARANG') }}'"></span>
                </button>
            @endif
        @else
            <button @click="doGpsScan()" :disabled="loading"
                    class="w-full py-3.5 px-6 bg-white {{ $isPjjStudent ? 'text-amber-800' : 'text-emerald-800' }} font-black text-xs rounded-2xl shadow-xl hover:bg-emerald-50 transition transform active:scale-95 flex items-center justify-center gap-2">
                <template x-if="loading">
                    <i class="fa-solid fa-spinner animate-spin text-sm"></i>
                </template>
                <template x-if="!loading">
                    <i class="fa-solid {{ isset($activePkl) && $activePkl ? 'fa-briefcase text-amber-600' : ($isPjjStudent ? 'fa-house-laptop text-amber-600' : 'fa-fingerprint text-emerald-600') }} text-base"></i>
                </template>
                <span x-text="loading ? statusMsg : '{{ isset($activePkl) && $activePkl ? 'KIRIM PRESENSI PKL SEKARANG' : ($isPjjStudent ? 'KIRIM PRESENSI PJJ SEKARANG' : 'KIRIM PRESENSI GPS SEKARANG') }}'"></span>
            </button>
        @endif
    </div>

    <!-- Attendance History List -->
    <div class="space-y-3">
        <h3 class="text-xs font-black text-slate-500 uppercase tracking-wider px-1">Riwayat Kehadiran (30 Hari Terakhir)</h3>

        @forelse($attendances as $att)
            <div class="pro-card rounded-2xl p-3.5 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-black
                        {{ strtolower($att->status) === 'hadir' ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : '' }}
                        {{ strtolower($att->status) === 'terlambat' ? 'bg-amber-100 text-amber-700 border border-amber-200' : '' }}
                        {{ in_array(strtolower($att->status), ['sakit', 'izin', 'alpha']) ? 'bg-rose-100 text-rose-700 border border-rose-200' : '' }}">
                        <i class="fa-solid 
                            {{ strtolower($att->status) === 'hadir' ? 'fa-check' : '' }}
                            {{ strtolower($att->status) === 'terlambat' ? 'fa-clock' : '' }}
                            {{ in_array(strtolower($att->status), ['sakit', 'izin', 'alpha']) ? 'fa-user-xmark' : '' }}"></i>
                    </div>

                    <div>
                        <h4 class="text-xs font-black text-slate-900">{{ \Carbon\Carbon::parse($att->date)->translatedFormat('l, d M Y') }}</h4>
                        <span class="text-[10px] text-slate-500 font-medium">Masuk: {{ $att->time_in ?? '-' }} | Keluar: {{ $att->time_out ?? '-' }}</span>
                    </div>
                </div>

                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase
                    {{ strtolower($att->status) === 'hadir' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : '' }}
                    {{ strtolower($att->status) === 'terlambat' ? 'bg-amber-100 text-amber-800 border border-amber-200' : '' }}
                    {{ in_array(strtolower($att->status), ['sakit', 'izin', 'alpha']) ? 'bg-rose-100 text-rose-800 border border-rose-200' : '' }}">
                    {{ $att->status }}
                </span>
            </div>
        @empty
            <div class="pro-card rounded-2xl p-6 text-center text-slate-500 text-xs font-medium">
                Belum ada catatan riwayat kehadiran.
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function mobileAbsensiGpsCard() {
        return {
            loading: false,
            statusMsg: '',
            doGpsScan() {
                if (!navigator.geolocation) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'GPS Tidak Didukung',
                            text: 'Browser Anda tidak mendukung fitur lokasi (GPS). Gunakan browser Chrome atau izinkan akses lokasi.',
                            confirmButtonColor: '#2563eb'
                        });
                    } else {
                        alert('Browser Anda tidak mendukung GPS Geolocation.');
                    }
                    return;
                }

                this.loading = true;
                this.statusMsg = 'Mengambil koordinat GPS...';

                let deviceId = localStorage.getItem('pembdahub_device_id');
                if (!deviceId) {
                    deviceId = 'dev_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
                    localStorage.setItem('pembdahub_device_id', deviceId);
                }

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.statusMsg = 'Mengirim data presensi...';
                        fetch('{{ route('mobile.absensi.scan') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                latitude: pos.coords.latitude,
                                longitude: pos.coords.longitude,
                                device_id: deviceId
                            })
                        })
                        .then(async (res) => {
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok || data.success === false) {
                                throw new Error(data.message || 'Presensi gagal diproses.');
                            }
                            return data;
                        })
                        .then(data => {
                            this.loading = false;
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Presensi Berhasil! 🎉',
                                    text: data.message || 'Presensi GPS berhasil dikirim!',
                                    confirmButtonColor: '#059669'
                                }).then(() => window.location.reload());
                            } else {
                                alert(data.message || 'Presensi GPS berhasil dikirim!');
                                window.location.reload();
                            }
                        })
                        .catch(err => {
                            this.loading = false;
                            const errorMsg = err.message || 'Gagal melakukan presensi.';
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Presensi Belum Berhasil ⚠️',
                                    html: `<div class="text-left text-xs text-slate-700 leading-relaxed font-medium bg-slate-50 p-3 rounded-xl border border-slate-200 mt-2">${errorMsg.replace(/\n/g, '<br>')}</div>`,
                                    confirmButtonColor: '#e11d48',
                                    confirmButtonText: 'Saya Mengerti'
                                });
                            } else {
                                alert(errorMsg);
                            }
                        });
                    },
                    (err) => {
                        this.loading = false;
                        let errText = 'Gagal mengakses lokasi GPS. Pastikan GPS aktif dan berada di lapangan upacara, selasar, atau di teras kelas.<br><br>💡 <em>Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                        if (err.code === 1) {
                            errText = 'Izin lokasi ditolak. Harap izinkan akses lokasi (GPS) pada browser/aplikasi Anda.<br><br>💡 <em>Silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                        } else if (err.code === 2) {
                            errText = 'Posisi GPS tidak dapat ditentukan. Pastikan Anda berada di lapangan upacara, selasar, atau di teras kelas.<br><br>💡 <em>Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                        } else if (err.code === 3) {
                            errText = 'Waktu permintaan lokasi habis (timeout). Silakan coba lagi di lapangan upacara, selasar, atau teras kelas, atau absen via Scan RFID / QR Code / Manual melalui Wali Kelas.';
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Akses Lokasi Diperlukan',
                                html: `<div class="text-left text-xs text-slate-700 leading-relaxed font-medium bg-amber-50 p-3 rounded-xl border border-amber-200 mt-2">${errText}</div>`,
                                confirmButtonColor: '#d97706',
                                confirmButtonText: 'Saya Mengerti'
                            });
                        } else {
                            alert('Gagal mendapatkan lokasi GPS: ' + err.message + '. Harap aktifkan GPS dan Akurasi Lokasi HP Anda.');
                        }
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            }
        };
    }
</script>
@endpush
