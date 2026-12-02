# Peta Perencanaan Pengembangan Aplikasi Android PembdaHUB (100% Native Bertahap)

Dokumen ini menjadi acuan pengembangan aplikasi mobile **PembdaHUB** versi **100% Native** secara bertahap agar pengerjaan terfokus, mudah diuji, dan segera bisa digunakan oleh siswa, orang tua, serta guru.

---

## Modal Teknis yang Sudah Tersedia di PembdaHUB
- **Backend Auth API:** `laravel/sanctum` sudah terpasang di `composer.json`.
- **Routing API:** `routes/api.php` sudah tersedia (saat ini baru berisi endpoint RFID Kiosk).
- **Kerangka Proyek Android:** Folder `android_app/` sudah tersedia (`applicationId: com.perguruanpembda.pembdahub`).
- **Push Notification Gratis:** Menggunakan **Firebase Cloud Messaging (FCM)** — gratis, resmi dari Google, dan bebas risiko blokir (menggantikan beban WA massal untuk 1.700+ siswa & 250 guru/pegawai).
- **Strategi Notifikasi WhatsApp (`selfhosted` Baileys):** Tetap dipertahankan khusus untuk notifikasi pengecualian/penting (Alpa, Terlambat, Konfirmasi PSB, Tagihan SPP menunggak), sedangkan notifikasi harian *Hadir* dan pengumuman massal dialihkan ke Push Notification Android.

---

## Roadmap Pengembangan Bertahap

### Fase 0 — Fondasi API & Firebase (Backend Laravel)
- [ ] Membuat endpoint autentikasi mobile: `POST /api/v1/login`, `POST /api/v1/logout`, `GET /api/v1/me` (menggunakan Laravel Sanctum).
- [ ] Menambahkan kolom/tabel penyimpanan `fcm_token` perangkat siswa/guru/orang tua.
- [ ] Membuat service pengiriman **Firebase Cloud Messaging (FCM)** di Laravel (untuk notifikasi absensi, pengumuman, dan update LMS).
- [ ] Menyiapkan project Firebase (`google-services.json` untuk Android & Service Account JSON untuk Laravel).

### Fase 1 — Rilis `v1.0` (Siswa & Orang Tua Siap Pakai)
- **Target:** Aplikasi sudah bisa di-build menjadi file `.apk` dan langsung di-install oleh siswa/orang tua.
- **Fitur Backend (API):**
  - [ ] `GET /api/v1/student/dashboard` (ringkasan profil, kelas, status absensi hari ini)
  - [ ] `GET /api/v1/student/schedule` (jadwal pelajaran)
  - [ ] `GET /api/v1/student/attendance` (riwayat absensi harian)
  - [ ] `GET /api/v1/announcements` (pengumuman sekolah)
- **Fitur Aplikasi Android:**
  - [ ] Splash Screen berlogo Perguruan Pembda
  - [ ] Halaman Login (sesi token tersimpan otomatis)
  - [ ] Beranda / Dashboard Siswa & Kartu Siswa Digital
  - [ ] Jadwal Pelajaran & Riwayat Absensi
  - [ ] Penerima Push Notification (FCM) real-time

### Fase 2 — Rilis `v1.1` (Belajar Fleksibel dari Rumah: LMS Materi & Tugas)
- **Target:** Siswa dapat mengakses materi dan mengumpulkan tugas langsung dari HP.
- **Fitur Backend & Android:**
  - [ ] Daftar Kursus / Mata Pelajaran LMS (`lms_courses`) sesuai kelas & jurusan siswa
  - [ ] Baca materi pelajaran, unduh lampiran PDF/dokumen, dan putar video pembelajaran
  - [ ] Daftar tugas aktif, tenggat waktu, dan upload jawaban tugas (foto kamera / file dari HP)
  - [ ] Push notification otomatis saat guru mempublikasikan materi atau tugas baru

### Fase 3 — Rilis `v1.2` (Evaluasi Belajar & AI Assistant)
- **Target:** Siswa bisa berlatih kuis dan belajar mandiri dengan bantuan AI dari rumah.
- **Fitur Backend & Android:**
  - [ ] Pengerjaan Kuis / Ujian Online interaktif di HP + lihat hasil/pembahasan
  - [ ] Integrasi **AI Student Assistant** untuk tanya jawab materi belajar siswa

### Fase 4 — Rilis `v1.3` (Keuangan SPP, Rapor & Fitur Guru)
- **Target:** Melengkapi layanan administrasi wali murid dan aktivitas cepat guru.
- **Fitur Backend & Android:**
  - [ ] Cek tagihan & riwayat pembayaran SPP
  - [ ] Lihat Nilai & Rapor siswa
  - [ ] Catatan Konseling & Prestasi Siswa
  - [ ] Modul Guru: Jadwal mengajar, absensi kelas/KBM cepat dari HP, dan monitoring PKL
