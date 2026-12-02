# PembdaHUB Mobile (Flutter - Fase 1)

Aplikasi mobile resmi **PembdaHUB** (Perguruan Pembda) untuk Siswa & Orang Tua.

## Fitur Fase 1 (`v1.0`)
- **Splash Screen & Auto-Login** (Sanctum Bearer Token tersimpan aman)
- **Login Siswa / Guru** (mendukung NIS, NISN, Username, atau Email)
- **Beranda (Dashboard):** Status absensi hari ini, ringkasan absensi bulan ini, jadwal hari ini, dan pengumuman terbaru
- **Jadwal Pelajaran:** Filter per hari (Senin - Sabtu)
- **Riwayat Absensi:** Filter per bulan beserta rekap Hadir, Terlambat, Izin, Sakit, Alpa
- **Profil & Kartu Siswa Digital**

## Cara Menjalankan Pertama Kali (Setelah Android Studio Terpasang)
Buka terminal di folder `mobile_app/` lalu jalankan:
```bash
flutter create . --org com.perguruanpembda --platforms android
flutter pub get
flutter run
```

Untuk build file `.apk` siap install:
```bash
flutter build apk --release
```
File APK akan tersedia di `build/app/outputs/flutter-apk/app-release.apk`.
