@extends(auth()->user() && !\App\Models\NatalCheckin::isCoreAdmin(auth()->user()) && in_array(auth()->user()->role, ['guru', 'pegawai'], true) ? 'layouts.guru' : 'layouts.admin')
@section('title', 'Pengaturan Aksesibilitas & Panitia Natal ' . $eventYear)

@section('content')
<style>
    .natal-acc-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.25rem;
        align-items: start;
    }
    @media (min-width: 960px) {
        .natal-acc-grid {
            grid-template-columns: 330px minmax(0, 1fr);
        }
    }
    .natal-mode-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
    }
    @media (min-width: 768px) {
        .natal-mode-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .natal-cand-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.5rem;
        max-height: 22rem;
        overflow-y: auto;
        padding: 0.6rem;
        border-radius: 0.85rem;
        border: 1px solid #cbd5e1;
        background: #ffffff;
    }
    @media (min-width: 640px) {
        .natal-cand-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1120px) {
        .natal-cand-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .committee-candidate-item {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
    }
    .committee-candidate-item:hover {
        border-color: #6366f1;
    }
    .committee-candidate-item.is-selected {
        background: #eef2ff;
        border-color: #4f46e5;
    }
</style>
@php
    $selectedCommitteeList = $staffCandidates->whereIn('user_id', $committeeUserIds)->values();
    $modeLabelMap = [
        'auto' => ['label' => 'Otomatis (Tanggal Acara / Test Mode)', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'committee_only' => ['label' => 'Terkunci: Khusus Admin & Panitia Ditunjuk', 'badge' => 'bg-amber-100 text-amber-900 border-amber-300'],
        'public_now' => ['label' => 'Terbuka Penuh Sekarang (Semua & QR)', 'badge' => 'bg-sky-100 text-sky-900 border-sky-300'],
    ];
    $activeModeInfo = $modeLabelMap[$accessMode] ?? $modeLabelMap['auto'];
@endphp

<div class="space-y-6">
    {{-- HEADER --}}
    <div class="rounded-2xl p-5 sm:p-6 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-lg"
         style="background: linear-gradient(135deg, #312e81 0%, #4338ca 52%, #7f1d1d 100%); border: 2px solid #f59e0b;">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-white/15 border border-amber-300/60 flex items-center justify-center text-2xl shrink-0">
                🛡️
            </div>
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/50 text-amber-200 text-[10px] font-black uppercase tracking-wider mb-1">
                    Pengaturan Khusus Natal {{ $eventYear }}
                </div>
                <h1 class="text-lg sm:text-2xl font-black text-white leading-tight">
                    Aksesibilitas, Jadwal &amp; Penunjukan Panitia / Guru
                </h1>
                <p class="text-xs text-amber-100 mt-0.5">
                    Atur jadwal aktif acara, Test Mode, serta tunjuk Guru/Staf sebagai Panitia agar Admin tidak harus selalu terikat.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.natal.index') }}"
               class="px-4 py-2.5 rounded-xl bg-white text-slate-900 hover:bg-amber-50 font-black text-xs inline-flex items-center gap-2 shadow">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Kurasi Natal</span>
            </a>
            <a href="{{ route('natal.index') }}" target="_blank"
               class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs inline-flex items-center gap-2 shadow">
                <i class="fas fa-camera-retro"></i>
                <span>Buka /natal</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="padding: 0.9rem 1.15rem; border-radius: 0.85rem; background: #ecfdf5; border: 1.5px solid #34d399; color: #065f46; font-size: 0.875rem; font-weight: 700;">
            <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="padding: 0.9rem 1.15rem; border-radius: 0.85rem; background: #fef2f2; border: 1.5px solid #f87171; color: #991b1b; font-size: 0.875rem; font-weight: 700;">
            <i class="fas fa-exclamation-triangle mr-1.5"></i>Gagal menyimpan pengaturan: {{ $errors->first() }}
        </div>
    @endif

    @if($isCoreAdmin)
    <form action="{{ route('admin.natal.accessibility') }}" method="POST" class="natal-acc-grid" id="unifiedNatalSettingsForm">
        @csrf
        {{-- KIRI (330px di desktop): PENGATURAN SMART SWITCH ACARA --}}
        <div class="bg-white rounded-2xl p-5 border border-amber-300 shadow-sm space-y-4" style="border-top: 4px solid #b91c1c;">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-black text-rose-900 flex items-center gap-2">
                    <i class="fas fa-sliders text-rose-700"></i>
                    <span>Pengaturan Smart Switch Acara</span>
                </h2>
            </div>
            <p class="text-xs text-slate-500 leading-relaxed">
                Mengatur tanggal resmi acara serta mengaktifkan fitur Natal di Dashboard Siswa/Guru maupun halaman <code>/natal</code>.
            </p>
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Tanggal Acara Resmi</label>
                <input type="date" name="natal_event_date" value="{{ $eventDate }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold text-slate-900 bg-white">
            </div>
            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer">
                <input type="checkbox" name="natal_event_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan Fitur Absensi Natal (Otomatis aktif di Tanggal Acara)</span>
            </label>
            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900 cursor-pointer">
                <input type="checkbox" name="natal_event_test_mode" value="1" {{ $isTestMode ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan <strong>Test Mode</strong> (Tampilkan banner Uji Coba Natal di dashboard siswa &amp; guru — tombol Absen Masuk reguler tetap ada)</span>
            </label>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] font-semibold text-emerald-900 leading-relaxed">
                🛡️ <strong>Aman Untuk Simulasi:</strong> Pastikan <em>Tanggal Acara Resmi</em> tetap <strong>17 Desember 2026</strong>. Sebelum tanggal acara, seluruh simulasi hanya masuk ke Galeri Natal dan <strong>TIDAK mengganti / tidak dicatat ke Absensi Utama PembdaHUB</strong>.
            </div>
            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-black text-white shadow-sm"
                    style="background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);">
                <i class="fas fa-save mr-1.5"></i>Simpan Jadwal &amp; Mode Akses
            </button>
        </div>

        {{-- KANAN (melebar penuh mengisi sisa layar): PENGATURAN AKSESIBILITAS & PENUNJUKAN PANITIA / GURU --}}
        <div class="bg-white rounded-2xl p-5 border border-indigo-200 shadow-sm space-y-4" style="border-top: 4px solid #4338ca;">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-black text-indigo-950">
                            🛡️ Penunjukan Panitia / Guru &amp; Mode Akses <code>/natal</code>
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $activeModeInfo['badge'] }}">
                            {{ $activeModeInfo['label'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1">
                        Tunjuk guru atau pegawai tertentu sebagai <strong>Panitia Natal</strong> agar dapat langsung mengakses <code>perguruanpembda.com/natal</code>, membantu absen/foto peserta kapan saja, mencetak Poster QR, dan mengkurasi galeri tanpa admin harus terus terikat.
                    </p>
                </div>
                <div class="text-xs font-extrabold px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 shrink-0">
                    <i class="fas fa-user-shield mr-1"></i>Panitia Aktif: <span id="committeeCountBadge">{{ $selectedCommitteeList->count() }}</span> Orang
                </div>
            </div>

            <div class="space-y-4">
                {{-- MODE AKSES HALAMAN /natal --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="text-xs font-extrabold text-slate-800">
                            1. Mode Akses Halaman <code>perguruanpembda.com/natal</code>
                        </div>
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg text-[11px] font-black text-white shadow-sm"
                                style="background: linear-gradient(135deg, #0284c7 0%, #4338ca 100%);">
                            <i class="fas fa-check mr-1"></i>Simpan Mode Akses
                        </button>
                    </div>
                    <div class="natal-mode-grid">
                        <label class="natal-mode-card p-3 rounded-xl border-2 cursor-pointer transition"
                               data-mode="auto"
                               data-active-border="#10b981"
                               data-active-bg="#ecfdf5"
                               style="{{ $accessMode === 'auto' ? 'border-color:#10b981;background:#ecfdf5;' : 'border-color:#e2e8f0;background:#f8fafc;' }}">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="natal_access_mode" value="auto" {{ $accessMode === 'auto' ? 'checked' : '' }} onchange="syncAccessModeCards()" class="mt-0.5">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-black text-slate-900">🔄 Otomatis (Jadwal / Test Mode)</span>
                                        <span class="natal-mode-pill {{ $accessMode === 'auto' ? '' : 'hidden' }} px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-black">DIPILIH</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">Siswa, guru &amp; Scan QR akses saat Hari Acara atau Test Mode aktif. Admin &amp; Panitia bisa akses kapan saja.</div>
                                </div>
                            </div>
                        </label>

                        <label class="natal-mode-card p-3 rounded-xl border-2 cursor-pointer transition"
                               data-mode="committee_only"
                               data-active-border="#f59e0b"
                               data-active-bg="#fffbeb"
                               style="{{ $accessMode === 'committee_only' ? 'border-color:#f59e0b;background:#fffbeb;' : 'border-color:#e2e8f0;background:#f8fafc;' }}">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="natal_access_mode" value="committee_only" {{ $accessMode === 'committee_only' ? 'checked' : '' }} onchange="syncAccessModeCards()" class="mt-0.5">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-black text-slate-900">🔒 Khusus Admin &amp; Panitia Ditunjuk</span>
                                        <span class="natal-mode-pill {{ $accessMode === 'committee_only' ? '' : 'hidden' }} px-1.5 py-0.5 rounded bg-amber-600 text-white text-[9px] font-black">DIPILIH</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">Halaman <code>/natal</code> dikunci hanya untuk Admin &amp; Panitia/Guru terpilih di bawah (cocok untuk meja registrasi / gladi bersih).</div>
                                </div>
                            </div>
                        </label>

                        <label class="natal-mode-card p-3 rounded-xl border-2 cursor-pointer transition"
                               data-mode="public_now"
                               data-active-border="#0ea5e9"
                               data-active-bg="#f0f9ff"
                               style="{{ $accessMode === 'public_now' ? 'border-color:#0ea5e9;background:#f0f9ff;' : 'border-color:#e2e8f0;background:#f8fafc;' }}">
                            <div class="flex items-start gap-2.5">
                                <input type="radio" name="natal_access_mode" value="public_now" {{ $accessMode === 'public_now' ? 'checked' : '' }} onchange="syncAccessModeCards()" class="mt-0.5">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-black text-slate-900">🌐 Terbuka Penuh Sekarang</span>
                                        <span class="natal-mode-pill {{ $accessMode === 'public_now' ? '' : 'hidden' }} px-1.5 py-0.5 rounded bg-sky-600 text-white text-[9px] font-black">DIPILIH</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600 mt-0.5">Semua siswa, guru &amp; tamu dapat membuka <code>/natal</code> via link/Scan QR untuk simulasi/foto sekarang, <strong>tanpa mengubah tombol Absen di Dashboard</strong>.</div>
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
                        <div class="text-xs font-extrabold text-slate-800">
                            2. Pilih Panitia / Guru yang Diberi Akses Khusus
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" id="committeeSearchInput" oninput="filterCommitteeCandidates()"
                                   placeholder="Cari nama guru / pegawai / NIP..."
                                   class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs min-w-[220px]">
                            <select id="committeeSchoolFilter" onchange="filterCommitteeCandidates()"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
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
                    <div id="committeeCandidateGrid" class="natal-cand-grid">
                        @foreach($staffCandidates as $cand)
                            @php $isChecked = in_array($cand['user_id'], $committeeUserIds, true); @endphp
                            <label class="committee-candidate-item flex items-start gap-2 p-2.5 rounded-lg cursor-pointer transition {{ $isChecked ? 'is-selected' : '' }}"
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
                        <i class="fas fa-user-check mr-1.5"></i>Simpan Semua Pengaturan &amp; Daftar Panitia
                    </button>
                </div>
            </div>
        </div>
    </form>
    @else
    <div class="natal-acc-grid">
        <form action="{{ route('admin.natal.settings') }}" method="POST"
              class="bg-white rounded-2xl p-5 border border-amber-300 shadow-sm space-y-4" style="border-top: 4px solid #b91c1c;">
            @csrf
            <h2 class="text-base font-black text-rose-900 flex items-center gap-2">
                <i class="fas fa-sliders text-rose-700"></i>
                <span>Pengaturan Smart Switch Acara</span>
            </h2>
            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1">Tanggal Acara Resmi</label>
                <input type="date" name="natal_event_date" value="{{ $eventDate }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold text-slate-900 bg-white">
            </div>
            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer">
                <input type="checkbox" name="natal_event_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan Fitur Absensi Natal (Otomatis aktif di Tanggal Acara)</span>
            </label>
            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900 cursor-pointer">
                <input type="checkbox" name="natal_event_test_mode" value="1" {{ $isTestMode ? 'checked' : '' }} class="mt-0.5 rounded">
                <span>Aktifkan <strong>Test Mode</strong> (Simulasi pra-acara)</span>
            </label>
            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-xs font-black text-white shadow-sm"
                    style="background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);">
                <i class="fas fa-save mr-1.5"></i>Simpan Pengaturan Jadwal
            </button>
        </form>

        <div class="bg-white rounded-2xl p-5 border border-indigo-200 shadow-sm space-y-4" style="border-top: 4px solid #4338ca;">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-black text-indigo-950">🛡️ Status Mode Akses &amp; Daftar Panitia</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $activeModeInfo['badge'] }}">
                    {{ $activeModeInfo['label'] }}
                </span>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="text-xs font-bold text-slate-700">Daftar Panitia / Guru yang Ditunjuk Admin (Mode Lihat):</div>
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
        </div>
    </div>
    @endif
</div>

<script>
    function syncAccessModeCards() {
        const selected = document.querySelector('input[name="natal_access_mode"]:checked')?.value;
        document.querySelectorAll('.natal-mode-card').forEach(card => {
            const isSelected = card.dataset.mode === selected;
            card.style.borderColor = isSelected ? (card.dataset.activeBorder || '#4338ca') : '#e2e8f0';
            card.style.background = isSelected ? (card.dataset.activeBg || '#eef2ff') : '#f8fafc';
            const pill = card.querySelector('.natal-mode-pill');
            if (pill) {
                pill.classList.toggle('hidden', !isSelected);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', syncAccessModeCards);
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
                card.classList.add('is-selected');
            } else {
                card.classList.remove('is-selected');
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
