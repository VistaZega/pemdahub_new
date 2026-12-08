@extends(auth()->user() && !\App\Models\NatalCheckin::isCoreAdmin(auth()->user()) && in_array(auth()->user()->role, ['guru', 'pegawai'], true) ? 'layouts.guru' : 'layouts.admin')
@section('title', 'Kurasi Doorprize & Absensi Natal ' . $eventYear)

@section('content')
<style>
    .natal-admin-wrap {
        --natal-crimson: #991b1b;
        --natal-crimson-dark: #7f1d1d;
        --natal-pine: #14532d;
        --natal-pine-mid: #166534;
        --natal-gold: #f59e0b;
        --natal-gold-light: #fef08a;
        --natal-ivory: #fffdf8;
    }
    .natal-hero-banner {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        padding: 1.5rem 1.75rem;
        background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 48%, #14532d 100%);
        border: 2px solid #f59e0b;
        color: #ffffff;
        box-shadow: 0 12px 28px rgba(127, 29, 29, 0.25);
    }
    .natal-hero-banner::before {
        content: '❄  ✦  ❄  ✦  ❄';
        position: absolute;
        top: 0.65rem;
        right: 1.5rem;
        font-size: 0.9rem;
        letter-spacing: 0.9rem;
        color: rgba(254, 240, 138, 0.28);
        pointer-events: none;
    }
    .natal-hero-title {
        color: #ffffff !important;
        font-weight: 900;
        text-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    }
    .natal-hero-sub {
        color: #fef3c7 !important;
    }
    .natal-btn-gold {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #1c1917 !important;
        border: 1px solid #fde68a;
        font-weight: 800;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
        transition: transform 0.15s ease, filter 0.15s ease;
    }
    .natal-btn-gold:hover {
        filter: brightness(1.06);
        transform: translateY(-1px);
    }
    .natal-btn-pine {
        background: rgba(20, 83, 45, 0.92);
        color: #ffffff !important;
        border: 1.5px solid #fde047;
        font-weight: 800;
        transition: background 0.15s ease;
    }
    .natal-btn-pine:hover {
        background: #166534;
    }
    .natal-btn-crimson {
        background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
        color: #ffffff !important;
        border: 1px solid #991b1b;
        font-weight: 800;
        box-shadow: 0 4px 10px rgba(153, 27, 27, 0.25);
        transition: filter 0.15s ease;
    }
    .natal-btn-crimson:hover {
        filter: brightness(1.08);
    }
    .natal-kpi-card {
        background: #ffffff;
        border-radius: 1rem;
        padding: 1.1rem 1.2rem;
        border: 1px solid #e2e8f0;
        border-top-width: 4px;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
    }
    .natal-settings-card {
        background: #fffdf8;
        border-radius: 1.15rem;
        padding: 1.25rem;
        border: 1.5px solid #fcd34d;
        box-shadow: 0 4px 14px rgba(180, 83, 9, 0.08);
    }
    .natal-unit-pill {
        background: #f0fdf4;
        border: 1px solid #86efac;
        color: #14532d;
        border-radius: 0.75rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
    }
    .natal-filter-bar {
        background: #ffffff;
        border-radius: 1rem;
        padding: 1rem;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #991b1b;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
</style>

<div class="natal-admin-wrap space-y-6">
    {{-- HERO HEADER NUANSA NATAL KONTRAS TINGGI --}}
    <div class="natal-hero-banner flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-4 relative z-10">
            <div style="width: 3.5rem; height: 3.5rem; border-radius: 1rem; background: rgba(255,255,255,0.16); border: 1.5px solid rgba(254, 240, 138, 0.55); display: flex; align-items: center; justify-content: center; font-size: 1.85rem; flex-shrink: 0;">
                🎄
            </div>
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.15rem 0.65rem; border-radius: 9999px; background: rgba(254, 240, 138, 0.2); border: 1px solid rgba(254, 240, 138, 0.5); color: #fef08a; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.3rem;">
                    <span>✦</span> Edisi Spesial Natal PembdaHUB {{ $eventYear }}
                </div>
                <h1 class="natal-hero-title text-xl sm:text-2xl leading-tight">
                    Absensi &amp; Kurasi Doorprize Natal {{ $eventYear }}
                </h1>
                <p class="natal-hero-sub text-xs sm:text-sm mt-1">
                    Perayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias &bull; Tanggal Acara:
                    <strong style="color: #fde047;">{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 relative z-10">
            <a href="{{ route('natal.panduan') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-book-open" style="color: #fde047;"></i>
                <span>Manual Book Absensi</span>
            </a>
            <a href="{{ route('admin.natal.poster-qr') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-qrcode" style="color: #fde047;"></i>
                <span>Cetak Poster QR Absensi</span>
            </a>
            <a href="{{ route('natal.index') }}" target="_blank"
               class="natal-btn-pine px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-camera-retro" style="color: #fde047;"></i>
                <span>Buka Halaman /natal</span>
            </a>
            <a href="{{ route('natal.panggung') }}" target="_blank"
               class="natal-btn-gold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                <i class="fas fa-tv"></i>
                <span>Buka Layar Proyektor Panggung</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="padding: 0.9rem 1.15rem; border-radius: 0.85rem; background: #ecfdf5; border: 1.5px solid #34d399; color: #065f46; font-size: 0.875rem; font-weight: 700;">
            <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    {{-- STATS & SETTINGS ROW --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- KPI CARDS --}}
        <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="natal-kpi-card" style="border-top-color: #15803d;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Siswa Hadir</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #15803d; margin-top: 0.2rem;">{{ $stats['total_students'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Tersinkron ke Absensi</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #1d4ed8;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Guru &amp; Staf Hadir</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #1d4ed8; margin-top: 0.2rem;">{{ $stats['total_employees'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Tersinkron ke Kepegawaian</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #991b1b;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Total Foto Masuk</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #991b1b; margin-top: 0.2rem;">{{ $stats['total_photos'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Mandiri &amp; Grup</div>
            </div>
            <div class="natal-kpi-card" style="border-top-color: #d97706;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">Nominasi / Pemenang</div>
                <div style="font-size: 1.75rem; font-weight: 900; color: #b45309; margin-top: 0.2rem;">{{ $stats['total_nominated'] }} / {{ $stats['total_winners'] }}</div>
                <div style="font-size: 0.7rem; color: #64748b; margin-top: 0.15rem;">Kurasi Doorprize</div>
            </div>

            {{-- Per-School Breakdown (3 Active Schools) --}}
            <div class="col-span-2 sm:col-span-4 bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-wrap items-center gap-2.5">
                <span style="font-size: 0.75rem; font-weight: 800; color: #7f1d1d; text-transform: uppercase; letter-spacing: 0.04em;">
                    <i class="fas fa-school mr-1" style="color: #d97706;"></i>Rekap Siswa Per Unit:
                </span>
                @foreach($schoolBreakdown as $sb)
                    <span class="natal-unit-pill">
                        {{ $sb['name'] }}: <strong style="color: #15803d;">{{ $sb['students'] }}</strong>
                    </span>
                @endforeach
            </div>
        </div>

        {{-- EVENT CONTROL FORM --}}
        <form action="{{ route('admin.natal.settings') }}" method="POST" class="natal-settings-card space-y-3">
            @csrf
            <h3 style="font-size: 0.9rem; font-weight: 900; color: #7f1d1d; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-sliders" style="color: #b91c1c;"></i>
                <span>Pengaturan Smart Switch Acara</span>
            </h3>
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem;">Tanggal Acara Resmi</label>
                <input type="date" name="natal_event_date" value="{{ $eventDate }}"
                       style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.65rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #0f172a; background: #ffffff;">
            </div>
            <label class="flex items-start gap-2.5 text-xs font-bold cursor-pointer" style="color: #1e293b;">
                <input type="checkbox" name="natal_event_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan Fitur Absensi Natal (Otomatis aktif di Tanggal Acara)</span>
            </label>
            <label class="flex items-start gap-2.5 text-xs font-bold cursor-pointer" style="color: #92400e;">
                <input type="checkbox" name="natal_event_test_mode" value="1" {{ $isTestMode ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan <strong>Test Mode</strong> (Tampilkan tombol Natal sekarang untuk uji coba)</span>
            </label>
            <button type="submit" class="natal-btn-crimson w-full py-2.5 rounded-xl text-xs">
                <i class="fas fa-save mr-1.5"></i>Simpan Pengaturan
            </button>
        </form>
    </div>

    {{-- PENGATURAN AKSESIBILITAS & PENUNJUKAN PANITIA / GURU NATAL --}}
    @php
        $selectedCommitteeList = $staffCandidates->whereIn('user_id', $committeeUserIds)->values();
        $modeLabelMap = [
            'auto' => ['label' => 'Otomatis (Tanggal Acara / Test Mode)', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
            'committee_only' => ['label' => 'Terkunci: Khusus Admin & Panitia Ditunjuk', 'badge' => 'bg-amber-100 text-amber-900 border-amber-300'],
            'public_now' => ['label' => 'Terbuka Penuh Sekarang (Semua & QR)', 'badge' => 'bg-sky-100 text-sky-900 border-sky-300'],
        ];
        $activeModeInfo = $modeLabelMap[$accessMode] ?? $modeLabelMap['auto'];
    @endphp
    <div class="bg-white rounded-2xl p-5 border border-indigo-200 shadow-sm space-y-4" style="border-top: 4px solid #4338ca;">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 style="font-size: 1.05rem; font-weight: 900; color: #1e1b4b;">
                        🛡️ Pengaturan Aksesibilitas &amp; Penunjukan Panitia / Guru Natal
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $activeModeInfo['badge'] }}">
                        {{ $activeModeInfo['label'] }}
                    </span>
                </div>
                <p style="font-size: 0.78rem; color: #475569; margin-top: 0.2rem;">
                    Tunjuk guru atau pegawai tertentu sebagai <strong>Panitia Natal</strong> agar dapat langsung mengakses <code>perguruanpembda.com/natal</code>, membantu absen/foto peserta kapan saja, mencetak Poster QR, dan mengkurasi galeri tanpa admin harus terus terikat.
                </p>
            </div>
            <div class="text-xs font-extrabold px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 shrink-0">
                <i class="fas fa-user-shield mr-1"></i>Panitia Aktif: <span id="committeeCountBadge">{{ $selectedCommitteeList->count() }}</span> Orang
            </div>
        </div>

        @if($isCoreAdmin)
        <form action="{{ route('admin.natal.accessibility') }}" method="POST" class="space-y-4">
            @csrf

            {{-- MODE AKSES HALAMAN /natal --}}
            <div>
                <div style="font-size: 0.78rem; font-weight: 800; color: #1e293b; margin-bottom: 0.5rem;">
                    1. Mode Akses Halaman <code>perguruanpembda.com/natal</code>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <label class="p-3 rounded-xl border-2 cursor-pointer transition {{ $accessMode === 'auto' ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300' }}">
                        <div class="flex items-start gap-2.5">
                            <input type="radio" name="natal_access_mode" value="auto" {{ $accessMode === 'auto' ? 'checked' : '' }} class="mt-0.5">
                            <div>
                                <div class="text-xs font-black text-slate-900">🔄 Otomatis (Jadwal / Test Mode)</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">Siswa, guru &amp; Scan QR akses saat Hari Acara atau Test Mode aktif. Admin &amp; Panitia bisa akses kapan saja.</div>
                            </div>
                        </div>
                    </label>

                    <label class="p-3 rounded-xl border-2 cursor-pointer transition {{ $accessMode === 'committee_only' ? 'border-amber-500 bg-amber-50/80' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300' }}">
                        <div class="flex items-start gap-2.5">
                            <input type="radio" name="natal_access_mode" value="committee_only" {{ $accessMode === 'committee_only' ? 'checked' : '' }} class="mt-0.5">
                            <div>
                                <div class="text-xs font-black text-slate-900">🔒 Khusus Admin &amp; Panitia Ditunjuk</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">Halaman <code>/natal</code> dikunci hanya untuk Admin &amp; Panitia/Guru terpilih di bawah (cocok untuk meja registrasi / gladi bersih).</div>
                            </div>
                        </div>
                    </label>

                    <label class="p-3 rounded-xl border-2 cursor-pointer transition {{ $accessMode === 'public_now' ? 'border-sky-500 bg-sky-50/80' : 'border-slate-200 bg-slate-50/50 hover:border-slate-300' }}">
                        <div class="flex items-start gap-2.5">
                            <input type="radio" name="natal_access_mode" value="public_now" {{ $accessMode === 'public_now' ? 'checked' : '' }} class="mt-0.5">
                            <div>
                                <div class="text-xs font-black text-slate-900">🌐 Terbuka Penuh Sekarang</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">Semua siswa, guru, dan tamu Scan QR dapat langsung absen &amp; berfoto sekarang tanpa menunggu tanggal acara.</div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            {{-- IZIN PANEL ADMIN UNTUK PANITIA --}}
            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs font-bold text-indigo-950 cursor-pointer">
                <input type="checkbox" name="natal_committee_admin_access" value="1" {{ $committeeAdminAccess ? 'checked' : '' }} class="rounded">
                <span>Izinkan Guru/Panitia yang ditunjuk membuka <strong>Panel Kurasi, Rekap Hadir &amp; Cetak Poster QR</strong> (<code>/admin/natal</code>) dari menu Portal Guru</span>
            </label>

            {{-- PEMILIH GURU / PANITIA --}}
            <div class="space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div style="font-size: 0.78rem; font-weight: 800; color: #1e293b;">
                        2. Pilih Panitia / Guru yang Diberi Akses Khusus
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="text" id="committeeSearchInput" oninput="filterCommitteeCandidates()"
                               placeholder="Cari nama guru / pegawai / NIP..."
                               style="padding: 0.45rem 0.75rem; border-radius: 0.65rem; border: 1.5px solid #cbd5e1; font-size: 0.78rem; min-width: 220px;">
                        <select id="committeeSchoolFilter" onchange="filterCommitteeCandidates()"
                                style="padding: 0.45rem 0.75rem; border-radius: 0.65rem; border: 1.5px solid #cbd5e1; font-size: 0.78rem; font-weight: 700;">
                            <option value="">Semua Unit</option>
                            @foreach($staffCandidates->pluck('school_name')->unique()->sort()->values() as $schName)
                                <option value="{{ strtolower($schName) }}">{{ $schName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- CHIP PANITIA TERPILIH --}}
                <div id="selectedCommitteeChips" class="flex flex-wrap gap-1.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 min-h-[42px]">
                    @forelse($selectedCommitteeList as $picked)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-900 border border-indigo-300 text-[11px] font-extrabold"
                              data-chip-id="{{ $picked['user_id'] }}">
                            <span>👑 {{ $picked['name'] }}</span>
                            <span class="text-[10px] font-semibold text-indigo-700">({{ $picked['school_name'] }})</span>
                            <button type="button" onclick="uncheckCommittee({{ $picked['user_id'] }})" class="ml-0.5 text-rose-600 hover:text-rose-800 font-black">&times;</button>
                        </span>
                    @empty
                        <span class="text-[11px] text-slate-400 italic" id="emptyCommitteePlaceholder">Belum ada Guru/Panitia yang ditunjuk. Silakan centang dari daftar di bawah.</span>
                    @endforelse
                </div>

                {{-- DAFTAR KANDIDAT GURU / PEGAWAI --}}
                <div id="committeeCandidateGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-60 overflow-y-auto p-2 rounded-xl border border-slate-200 bg-white">
                    @foreach($staffCandidates as $cand)
                        @php $isChecked = in_array($cand['user_id'], $committeeUserIds, true); @endphp
                        <label class="committee-candidate-item flex items-start gap-2 p-2 rounded-lg border cursor-pointer transition {{ $isChecked ? 'bg-indigo-50 border-indigo-400' : 'bg-slate-50/60 border-slate-200 hover:border-indigo-300' }}"
                               data-name="{{ strtolower($cand['name'] . ' ' . ($cand['nip'] ?? '')) }}"
                               data-school="{{ strtolower($cand['school_name']) }}">
                            <input type="checkbox"
                                   name="natal_committee_user_ids[]"
                                   value="{{ $cand['user_id'] }}"
                                   data-cand-name="{{ $cand['name'] }}"
                                   data-cand-school="{{ $cand['school_name'] }}"
                                   onchange="syncCommitteeChips()"
                                   {{ $isChecked ? 'checked' : '' }}
                                   class="mt-0.5 rounded committee-checkbox">
                            <div class="min-w-0 leading-tight">
                                <div class="text-xs font-extrabold text-slate-900 truncate">{{ $cand['name'] }}</div>
                                <div class="text-[10px] text-slate-600 truncate">{{ $cand['role_label'] }} &bull; {{ $cand['school_name'] }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <div class="text-[11px] text-slate-500">
                    💡 Guru yang ditunjuk cukup login akun PembdaHUB lalu buka menu <strong>Panitia Natal</strong> di Portal Guru atau langsung ke <code>perguruanpembda.com/natal</code>.
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-extrabold text-white shadow-sm shrink-0"
                        style="background: linear-gradient(135deg, #4338ca 0%, #312e81 100%);">
                    <i class="fas fa-user-check mr-1.5"></i>Simpan Aksesibilitas &amp; Daftar Panitia
                </button>
            </div>
        </form>
        @else
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="text-xs font-bold text-slate-700">Daftar Panitia / Guru yang Ditunjuk Admin:</div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse($selectedCommitteeList as $picked)
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-900 border border-indigo-200 text-[11px] font-extrabold">
                            👑 {{ $picked['name'] }} ({{ $picked['school_name'] }})
                        </span>
                    @empty
                        <span class="text-xs text-slate-500">Belum ada panitia ditunjuk.</span>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    {{-- PANEL PEMENANG OTOMATIS (LIKE TERBANYAK + ANALISA SISTEM) --}}
    <div class="bg-white rounded-2xl p-5 border border-amber-300 shadow-sm space-y-4" style="border-top: 4px solid #d97706;">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 900; color: #7f1d1d;">
                    🤖 Penentuan Pemenang Otomatis (Tanpa Cek 1.500 Foto Manual)
                </h2>
                <p style="font-size: 0.78rem; color: #475569; margin-top: 0.15rem;">
                    Sistem otomatis meranking <strong>❤️ Like Terbanyak</strong> (Like Foto vs Like Ucapan terpisah) dan <strong>🤖 Analisa Sistem</strong> (kualitas &amp; orisinalitas) untuk kategori Siswa Putra/Putri, Guru/Staf Pria/Wanita, Foto Grup, dan Pesan Natal Terbaik.
                </p>
            </div>
            <form action="{{ route('admin.natal.auto-winners') }}" method="POST"
                  onsubmit="return confirm('Hitung ulang dan kunci semua pemenang otomatis untuk metode Like Terbanyak & Analisa Sistem sekarang?')" class="shrink-0">
                @csrf
                <button type="submit" class="natal-btn-gold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-2">
                    <i class="fas fa-wand-magic-sparkles"></i>
                    <span>Hitung &amp; Kunci Pemenang Otomatis</span>
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- METODE 1: LIKE TERBANYAK --}}
            <div class="rounded-xl p-3.5 space-y-2.5" style="background: #fff1f2; border: 1px solid #fecdd3;">
                <div style="font-size: 0.82rem; font-weight: 900; color: #9f1239;">❤️ Metode 1: Klasemen Like Terbanyak</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($leaderboards['like'] ?? [] as $slot)
                        @php $top = $slot['items']->first(); $col = $slot['metric_col']; @endphp
                        <div class="bg-white rounded-xl p-2.5 border border-rose-200 flex items-center gap-2.5">
                            @if($top)
                                <img src="{{ $top->rendered_photo_url }}" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0 bg-slate-900">
                                <div class="min-w-0 flex-1">
                                    <div style="font-size: 10px; font-weight: 800; color: #be123c;">{{ $slot['title'] }}</div>
                                    <div style="font-size: 11px; font-weight: 800; color: #0f172a;" class="truncate">{{ $top->display_names }}</div>
                                    <div style="font-size: 10px; font-weight: 700; color: #475569;">{{ $slot['metric_label'] }}: <strong style="color: #be123c;">{{ $top->$col ?? 0 }}</strong></div>
                                </div>
                            @else
                                <div class="min-w-0 flex-1">
                                    <div style="font-size: 10px; font-weight: 800; color: #be123c;">{{ $slot['title'] }}</div>
                                    <div style="font-size: 10px; color: #94a3b8;">Belum ada peserta</div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- METODE 2: ANALISA SISTEM --}}
            <div class="rounded-xl p-3.5 space-y-2.5" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                <div style="font-size: 0.82rem; font-weight: 900; color: #14532d;">🤖 Metode 2: Klasemen Analisa Sistem</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($leaderboards['system'] ?? [] as $slot)
                        @php $top = $slot['items']->first(); $col = $slot['metric_col']; @endphp
                        <div class="bg-white rounded-xl p-2.5 border border-emerald-200 flex items-center gap-2.5">
                            @if($top)
                                <img src="{{ $top->rendered_photo_url }}" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0 bg-slate-900">
                                <div class="min-w-0 flex-1">
                                    <div style="font-size: 10px; font-weight: 800; color: #15803d;">{{ $slot['title'] }}</div>
                                    <div style="font-size: 11px; font-weight: 800; color: #0f172a;" class="truncate">{{ $top->display_names }}</div>
                                    <div style="font-size: 10px; font-weight: 700; color: #475569;">{{ $slot['metric_label'] }}: <strong style="color: #15803d;">{{ $top->$col ?? 0 }}/100</strong></div>
                                </div>
                            @else
                                <div class="min-w-0 flex-1">
                                    <div style="font-size: 10px; font-weight: 800; color: #15803d;">{{ $slot['title'] }}</div>
                                    <div style="font-size: 10px; color: #94a3b8;">Belum ada peserta</div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <form method="GET" class="natal-filter-bar flex flex-wrap items-center gap-2.5">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa/guru atau kata ucapan..."
               style="flex: 1; min-width: 180px; padding: 0.55rem 0.85rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; color: #0f172a; background: #ffffff;">
        <select name="school_id" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Semua Unit</option>
            @foreach($schools as $sch)
                <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
            @endforeach
        </select>
        <select name="checkin_type" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Pribadi &amp; Grup</option>
            <option value="mandiri" {{ request('checkin_type') === 'mandiri' ? 'selected' : '' }}>Foto Pribadi</option>
            <option value="grup" {{ request('checkin_type') === 'grup' ? 'selected' : '' }}>Foto Grup</option>
        </select>
        <select name="participant_type" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Siswa &amp; Guru</option>
            <option value="siswa" {{ request('participant_type') === 'siswa' ? 'selected' : '' }}>Siswa</option>
            <option value="guru" {{ request('participant_type') === 'guru' ? 'selected' : '' }}>Guru / Staf</option>
        </select>
        <select name="gender" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Pria &amp; Wanita</option>
            <option value="L" {{ request('gender') === 'L' ? 'selected' : '' }}>Pria / Putra</option>
            <option value="P" {{ request('gender') === 'P' ? 'selected' : '' }}>Wanita / Putri</option>
        </select>
        <select name="filter" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="">Semua Karya</option>
            <option value="nominated" {{ request('filter') === 'nominated' ? 'selected' : '' }}>⭐ Nominasi Saja</option>
            <option value="winners" {{ request('filter') === 'winners' ? 'selected' : '' }}>🏆 Pemenang Saja</option>
        </select>
        <select name="sort" style="padding: 0.55rem 0.75rem; border-radius: 0.75rem; border: 1.5px solid #cbd5e1; font-size: 0.8rem; font-weight: 700; color: #1e293b; background: #ffffff;">
            <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>❤️ Top Like Foto</option>
            <option value="popular_greeting" {{ request('sort') === 'popular_greeting' ? 'selected' : '' }}>💌 Top Like Ucapan</option>
            <option value="system_score" {{ request('sort') === 'system_score' ? 'selected' : '' }}>🤖 Top Skor Sistem</option>
        </select>
        <button type="submit" class="natal-btn-crimson px-5 py-2 rounded-xl text-xs inline-flex items-center gap-1.5">
            <i class="fas fa-filter"></i><span>Filter</span>
        </button>
    </form>

    {{-- CURATION GRID --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($checkins as $item)
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col"
                 style="border: {{ $item->winner_category ? '2px solid #f59e0b' : '1px solid #cbd5e1' }};">
                <div class="relative" style="background: #0f172a;">
                    <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" class="w-full h-72 object-contain">
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold"
                          style="background: rgba(15, 23, 42, 0.85); color: #fef08a; border: 1px solid rgba(251, 191, 36, 0.5);">
                        {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ' orang)' : '🎄 Pribadi (' . ($item->participant_type === 'guru' ? 'Guru' : 'Siswa') . ($item->participant_gender === 'P' ? ' • Putri/Wanita' : ($item->participant_gender === 'L' ? ' • Putra/Pria' : '')) . ')' }}
                    </span>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg text-[11px] font-extrabold"
                          style="background: #be123c; color: #ffffff;">
                        ❤️ {{ $item->likes_count }} &bull; 💌 {{ $item->greeting_likes_count ?? 0 }}
                    </span>
                </div>

                <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                    <div class="space-y-1.5">
                        <div class="text-sm font-extrabold" style="color: #0f172a;">{{ $item->display_names }}</div>
                        <div class="text-[11px] font-bold" style="color: #475569;">
                            {{ $item->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB
                            @if($item->pose_tag) &bull; <span style="color: #991b1b;">{{ $item->pose_tag }}</span> @endif
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-[10px] font-extrabold">
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">🤖 Foto: {{ $item->system_photo_score ?? 0 }}/100</span>
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">🤖 Pesan: {{ $item->system_greeting_score ?? 0 }}/100</span>
                        </div>
                        @if($item->system_analysis_note)
                            <div style="font-size: 10px; color: #475569;">{{ $item->system_analysis_note }}</div>
                        @endif
                        <p class="text-xs p-2.5 rounded-xl italic" style="color: #1e293b; background: #fffdf8; border: 1px solid #fde68a;">
                            "{{ $item->greeting_message }}"
                        </p>
                        @if($item->members->count() > 1)
                            <div class="flex flex-wrap gap-1 pt-1">
                                @foreach($item->members as $m)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold" style="background: #f1f5f9; color: #334155;">{{ $m->member_name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- JURY / DOORPRIZE CONTROLS --}}
                    <div class="space-y-2 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="toggleNomination({{ $item->id }}, this)"
                                    class="flex-1 py-2 px-3 rounded-xl text-xs font-extrabold transition"
                                    style="{{ $item->is_nominated ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;' : 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;' }}">
                                {{ $item->is_nominated ? '⭐ Masuk Nominasi' : '☆ Tandai Nominasi' }}
                            </button>
                            <form action="{{ route('admin.natal.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="py-2 px-3 rounded-xl text-xs font-bold"
                                        style="background: #fff1f2; color: #be123c; border: 1px solid #fecdd3;" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>

                        <select onchange="setWinner({{ $item->id }}, this.value, this)"
                                class="w-full px-3 py-2 rounded-xl text-xs font-extrabold"
                                style="{{ $item->winner_category ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;' : 'background: #ffffff; border: 1.5px solid #cbd5e1; color: #1e293b;' }}">
                            <option value="">-- Tetapkan Pemenang Doorprize --</option>
                            @foreach(\App\Models\NatalCheckin::WINNER_CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}" {{ $item->winner_category === $catKey ? 'selected' : '' }}>🏆 {{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl p-10 text-center space-y-2"
                 style="background: #fffdf8; border: 1.5px dashed #fcd34d; color: #78350f;">
                <div style="font-size: 2rem;">🎄</div>
                <div style="font-size: 0.9rem; font-weight: 800; color: #7f1d1d;">Belum ada foto &amp; ucapan Natal yang masuk</div>
                <div style="font-size: 0.78rem; color: #64748b;">Aktifkan <strong>Test Mode</strong> lalu klik <strong>Buka Halaman /natal</strong> untuk mencoba mengunggah foto pertama.</div>
            </div>
        @endforelse
    </div>

    <div>
        {{ $checkins->links() }}
    </div>
</div>

<script>
    const ADMIN_CSRF = @js(csrf_token());

    async function toggleNomination(id, btn) {
        const res = await fetch(`{{ url('/admin/natal') }}/${id}/nominate`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': ADMIN_CSRF }
        });
        const data = await res.json();
        if (data.success) {
            if (data.is_nominated) {
                btn.textContent = '⭐ Masuk Nominasi';
                btn.style.cssText = 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #92400e;';
            } else {
                btn.textContent = '☆ Tandai Nominasi';
                btn.style.cssText = 'background: #f8fafc; border: 1px solid #cbd5e1; color: #334155;';
            }
        }
    }

    async function setWinner(id, category, selectEl) {
        const res = await fetch(`{{ url('/admin/natal') }}/${id}/winner`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': ADMIN_CSRF
            },
            body: JSON.stringify({ winner_category: category || null })
        });
        const data = await res.json();
        if (data.success) {
            selectEl.style.cssText = data.winner_category
                ? 'background: #fef3c7; border: 1.5px solid #f59e0b; color: #78350f;'
                : 'background: #ffffff; border: 1.5px solid #cbd5e1; color: #1e293b;';
        }
    }

    function filterCommitteeCandidates() {
        const q = (document.getElementById('committeeSearchInput')?.value || '').trim().toLowerCase();
        const school = (document.getElementById('committeeSchoolFilter')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.committee-candidate-item').forEach(el => {
            const matchName = !q || (el.dataset.name || '').includes(q);
            const matchSchool = !school || (el.dataset.school || '') === school;
            el.style.display = (matchName && matchSchool) ? '' : 'none';
        });
    }

    function uncheckCommittee(userId) {
        const cb = document.querySelector(`.committee-checkbox[value="${userId}"]`);
        if (cb) {
            cb.checked = false;
            syncCommitteeChips();
        }
    }

    function syncCommitteeChips() {
        const container = document.getElementById('selectedCommitteeChips');
        const badge = document.getElementById('committeeCountBadge');
        if (!container) return;

        const checked = Array.from(document.querySelectorAll('.committee-checkbox:checked'));
        if (badge) badge.textContent = checked.length;

        document.querySelectorAll('.committee-candidate-item').forEach(card => {
            const cb = card.querySelector('.committee-checkbox');
            if (cb && cb.checked) {
                card.classList.remove('bg-slate-50/60', 'border-slate-200');
                card.classList.add('bg-indigo-50', 'border-indigo-400');
            } else {
                card.classList.add('bg-slate-50/60', 'border-slate-200');
                card.classList.remove('bg-indigo-50', 'border-indigo-400');
            }
        });

        if (checked.length === 0) {
            container.innerHTML = '<span class="text-[11px] text-slate-400 italic" id="emptyCommitteePlaceholder">Belum ada Guru/Panitia yang ditunjuk. Silakan centang dari daftar di bawah.</span>';
            return;
        }

        container.innerHTML = '';
        checked.forEach(cb => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-900 border border-indigo-300 text-[11px] font-extrabold';
            const name = cb.dataset.candName || 'Guru';
            const school = cb.dataset.candSchool || '';
            const uid = cb.value;
            chip.innerHTML = `<span>👑 ${escapeHtmlAdmin(name)}</span> <span class="text-[10px] font-semibold text-indigo-700">(${escapeHtmlAdmin(school)})</span> <button type="button" onclick="uncheckCommittee(${uid})" class="ml-0.5 text-rose-600 hover:text-rose-800 font-black">&times;</button>`;
            container.appendChild(chip);
        });
    }

    function escapeHtmlAdmin(str) {
        return String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }
</script>
@endsection
