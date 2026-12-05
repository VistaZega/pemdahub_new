<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NoiseControl IoT - Perguruan PEMBDA</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #eef2f6;
            color: #0f172a;
        }
        .font-mono-code { font-family: 'JetBrains Mono', monospace; }
        .font-tech { font-family: 'Chakra Petch', sans-serif; }

        .led-indicator { transition: all 0.25s ease; }
        .led-green-off  { background-color: #064e3b; border: 2px solid #047857; opacity: 0.4; }
        .led-green-on   { background-color: #10b981; border: 2px solid #a7f3d0; box-shadow: 0 0 18px #10b981, 0 0 32px rgba(16,185,129,0.7); }
        .led-yellow-off { background-color: #78350f; border: 2px solid #b45309; opacity: 0.4; }
        .led-yellow-on  { background-color: #f59e0b; border: 2px solid #fde68a; box-shadow: 0 0 18px #f59e0b, 0 0 32px rgba(245,158,11,0.7); }
        .led-red-off    { background-color: #7f1d1d; border: 2px solid #b91c1c; opacity: 0.4; }
        .led-red-on     { background-color: #ef4444; border: 2px solid #fecaca; box-shadow: 0 0 20px #ef4444, 0 0 36px rgba(239,68,68,0.85); animation: pulse-red 0.8s infinite alternate; }

        @keyframes pulse-red {
            from { box-shadow: 0 0 12px #ef4444; }
            to   { box-shadow: 0 0 28px #ef4444, 0 0 42px rgba(239,68,68,0.9); }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#eef2f6] text-slate-900">

    <!-- Top Navigation (High-Contrast Navy) -->
    <header class="bg-slate-900 text-white border-b-2 border-emerald-500 sticky top-0 z-40 shadow-md">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 text-slate-950 flex items-center justify-center shadow">
                    <i class="fa-solid fa-wave-square"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-tech font-bold text-lg tracking-wide text-white">NoiseControl</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono-code font-bold bg-emerald-500 text-slate-950">ESP32</span>
                    </div>
                    <p class="text-[11px] text-slate-300 hidden sm:block">Monitor Kebisingan Kelas • Perguruan PEMBDA</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if($devices->count() > 0)
                <select id="deviceSelector" onchange="window.location.href = '?device_id=' + this.value"
                    class="bg-slate-800 text-white text-xs rounded-lg px-2.5 py-2 border border-slate-700 focus:outline-none focus:border-emerald-400 font-medium">
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}" {{ $activeDevice && $activeDevice->id === $dev->id ? 'selected' : '' }}>
                            {{ $dev->classroom ? $dev->classroom->class_name : $dev->name }} ({{ $dev->device_uid }})
                        </option>
                    @endforeach
                </select>
                @endif

                <div class="hidden md:flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-xs text-emerald-400 font-semibold">
                    <span class="relative flex h-2 w-2">
                        <span id="livePulsePing" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span id="livePulseDot" class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    <span id="livePulseText" class="font-mono-code text-[11px]">LIVE</span>
                </div>

                @if(!$isUnlocked)
                <button onclick="openUnlockModal()" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold flex items-center gap-1.5 shadow transition">
                    <i class="fa-solid fa-lock"></i> <span>Kode Akses</span>
                </button>
                @else
                <button onclick="downloadFirmwareCode()" class="px-3.5 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold flex items-center gap-1.5 shadow transition">
                    <i class="fa-solid fa-download"></i> <span class="hidden sm:inline">Download .ino</span>
                </button>
                <form action="{{ route('noisecontrol.lock') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" title="Kunci kembali pengaturan" class="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-lock-open text-emerald-400"></i> <span class="hidden sm:inline">Kunci</span>
                    </button>
                </form>
                @endif
            </div>
        </div>
    </header>

    <main class="w-full px-4 sm:px-6 lg:px-8 py-6 flex-1 space-y-6">

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Ringkasan Singkat -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 border-l-4 border-l-emerald-500 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Perangkat Online</div>
                <div class="text-2xl font-bold font-tech text-slate-900 mt-1">
                    {{ $stats['online_devices'] }} <span class="text-sm font-normal text-slate-500">/ {{ $stats['total_devices'] }}</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 border-l-4 border-l-rose-500 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Notifikasi Hari Ini</div>
                <div class="text-2xl font-bold font-tech text-rose-600 mt-1">{{ $stats['alerts_today'] }}</div>
            </div>
            <div class="bg-white border border-slate-200 border-l-4 border-l-indigo-500 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Rata-rata Hari Ini</div>
                <div class="text-2xl font-bold font-tech text-indigo-700 mt-1">
                    <span id="statAvgDb">{{ $stats['avg_db_today'] ?: '--' }}</span> <span class="text-xs font-normal text-slate-500">dB</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl p-4 shadow-sm">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Puncak Tertinggi</div>
                <div class="text-2xl font-bold font-tech text-amber-600 mt-1">
                    {{ $stats['max_db_today'] ?: '--' }} <span class="text-xs font-normal text-slate-500">dB</span>
                </div>
            </div>
        </div>

        @if($activeDevice)
        <!-- Main Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- KIRI: Monitor Utama & Grafik (8 Cols) -->
            <div class="lg:col-span-8 space-y-5">

                <!-- Panel Monitor -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-bold text-lg text-slate-900">{{ $activeDevice->name }}</h2>
                                <span id="deviceOnlineBadge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activeDevice->isOnline() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $activeDevice->isOnline() ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $activeDevice->classroom ? $activeDevice->classroom->class_name : 'Umum' }} • {{ $activeDevice->device_uid }}
                            </p>
                        </div>
                        @if($isUnlocked)
                        <button onclick="copyToClipboard('{{ $activeDevice->device_token }}', 'Token alat berhasil disalin!')"
                            class="text-xs font-mono-code bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg border border-slate-200 transition">
                            <i class="fa-regular fa-copy mr-1"></i> Token: {{ Str::limit($activeDevice->device_token, 14) }}
                        </button>
                        @else
                        <button onclick="openUnlockModal()"
                            class="text-xs bg-amber-50 hover:bg-amber-100 text-amber-800 px-3 py-1.5 rounded-lg border border-amber-200 font-semibold transition">
                            <i class="fa-solid fa-lock mr-1"></i> Mode Pantau (Terkunci)
                        </button>
                        @endif
                    </div>

                    <!-- Angka dB + 3 LED -->
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                        <!-- 3 LED (Kontras Tinggi ala Panel Alat) -->
                        <div class="sm:col-span-5 flex items-center justify-center gap-4 bg-slate-900 border border-slate-800 rounded-2xl p-4 shadow-inner">
                            <div class="flex flex-col items-center gap-1.5">
                                <div id="ledGreen" class="w-12 h-12 rounded-full led-indicator {{ ($activeDevice->last_status ?? 'safe') === 'safe' ? 'led-green-on' : 'led-green-off' }}"></div>
                                <span class="text-[10px] font-bold text-emerald-400 tracking-wider">TENANG</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5">
                                <div id="ledYellow" class="w-12 h-12 rounded-full led-indicator {{ ($activeDevice->last_status ?? '') === 'warning' ? 'led-yellow-on' : 'led-yellow-off' }}"></div>
                                <span class="text-[10px] font-bold text-amber-400 tracking-wider">RAMAI</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5">
                                <div id="ledRed" class="w-12 h-12 rounded-full led-indicator {{ ($activeDevice->last_status ?? '') === 'danger' ? 'led-red-on' : 'led-red-off' }}"></div>
                                <span class="text-[10px] font-bold text-rose-400 tracking-wider">RIBUT</span>
                            </div>
                        </div>

                        <!-- Level Suara -->
                        <div class="sm:col-span-7 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span id="liveStatusBadge" class="px-3 py-1 rounded-full text-xs font-bold shadow-sm
                                    {{ ($activeDevice->last_status ?? 'safe') === 'danger' ? 'bg-rose-600 text-white' : (($activeDevice->last_status ?? '') === 'warning' ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white') }}">
                                    {{ ($activeDevice->last_status ?? 'safe') === 'danger' ? 'RIBUT (BAHAYA)' : (($activeDevice->last_status ?? '') === 'warning' ? 'RAMAI' : 'TENANG') }}
                                </span>
                                <span class="text-xs text-slate-600 font-mono-code">
                                    Puncak: <strong id="livePeakDb" class="text-slate-900">{{ number_format($activeDevice->peak_db ?? 45.0, 1) }}</strong> dB
                                </span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span id="liveDbValue" class="text-5xl font-bold font-tech text-slate-900">{{ number_format($activeDevice->last_db ?? 45.0, 1) }}</span>
                                <span class="text-lg font-semibold text-slate-400">dB</span>
                            </div>

                            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden border border-slate-200 relative">
                                <div id="vuMeterBar" class="h-full rounded-full transition-all duration-150 bg-gradient-to-r from-emerald-500 via-amber-400 to-rose-500"
                                     style="width: {{ min(100, max(0, (($activeDevice->last_db ?? 45) - 30) / 70 * 100)) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Grafik -->
                    <div class="h-44 w-full pt-2">
                        <canvas id="noiseWaveformCanvas"></canvas>
                    </div>
                </div>

                <!-- Penerima Notifikasi WA -->
                @php
                    $wali = $activeDevice->getEffectiveWaliKelas();
                    $kepsek = $activeDevice->getPrincipalInfo();
                @endphp
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-6 text-xs">
                        <div>
                            <div class="text-slate-400">Wali Kelas</div>
                            <div class="font-semibold text-slate-800" id="waliNameDisplay">{{ $wali['name'] }}</div>
                            <div class="font-mono-code text-slate-500" id="waliPhoneDisplay">{{ $wali['phone'] ?: 'No HP kosong' }}</div>
                        </div>
                        <div class="border-l border-slate-200 pl-5">
                            <div class="text-slate-400">{{ $kepsek['title'] ?? 'Kepala Sekolah' }}</div>
                            <div class="font-semibold text-slate-800">{{ $kepsek['name'] ?? 'Belum Terpasang' }}</div>
                            <div class="font-mono-code text-slate-500">{{ $kepsek['phone'] ?? '-' }}</div>
                        </div>
                    </div>
                    @if($isUnlocked)
                    <button onclick="testWhatsAppAlert({{ $activeDevice->id }})" id="btnTestWa"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 transition">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Test WA
                    </button>
                    @else
                    <button onclick="openUnlockModal()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1.5 border border-slate-300 transition">
                        <i class="fa-solid fa-lock text-amber-600"></i> Buka Akses Test WA
                    </button>
                    @endif
                </div>
            </div>

            <!-- KANAN: Pengaturan & Simulator (4 Cols) -->
            <div class="lg:col-span-4 space-y-5">

                <!-- Pengaturan Ambang Batas -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <h3 class="font-bold text-sm text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-emerald-600"></i> Pengaturan Alat
                    </h3>

                    <form id="formThresholds" onsubmit="saveDeviceSettings(event, {{ $activeDevice->id }})" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="name" value="{{ $activeDevice->name }}">
                        <input type="hidden" name="school_id" value="{{ $activeDevice->school_id }}">
                        <input type="hidden" name="classroom_id" value="{{ $activeDevice->classroom_id }}">
                        <input type="hidden" name="location_note" value="{{ $activeDevice->location_note }}">
                        <input type="hidden" name="custom_recipient_name" value="{{ $activeDevice->custom_recipient_name }}">
                        <input type="hidden" name="custom_phone" value="{{ $activeDevice->custom_phone }}">

                        <input type="hidden" name="threshold_green" id="inputThreshGreen" value="{{ (int)$activeDevice->threshold_yellow }}">

                        <!-- Visual Bar 3 Zona Simultan -->
                        @php
                            $yVal = (int)($activeDevice->threshold_yellow ?? 61);
                            $rVal = (int)($activeDevice->threshold_red ?? 76);
                            $gPct = max(10, min(80, (($yVal - 30) / 75) * 100));
                            $yPct = max(5, min(80 - $gPct + 10, (($rVal - $yVal) / 75) * 100));
                            $rPct = max(10, 100 - $gPct - $yPct);
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex h-3 w-full rounded-full overflow-hidden border border-slate-300">
                                <div id="zoneBarGreen" class="bg-emerald-500 transition-all duration-150" style="width: {{ $gPct }}%"></div>
                                <div id="zoneBarYellow" class="bg-amber-400 transition-all duration-150" style="width: {{ $yPct }}%"></div>
                                <div id="zoneBarRed" class="bg-rose-600 transition-all duration-150" style="width: {{ $rPct }}%"></div>
                            </div>
                            <div class="grid grid-cols-3 gap-1 text-[10px] font-mono-code font-bold text-center">
                                <div class="bg-emerald-50 text-emerald-800 border border-emerald-200 rounded py-1" id="zoneRangeGreen">&lt; {{ $yVal }} dB</div>
                                <div class="bg-amber-50 text-amber-800 border border-amber-200 rounded py-1" id="zoneRangeYellow">{{ $yVal }} - {{ $rVal - 1 }} dB</div>
                                <div class="bg-rose-50 text-rose-800 border border-rose-200 rounded py-1" id="zoneRangeRed">&ge; {{ $rVal }} dB</div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-700 font-semibold">Batas Hijau &rarr; Kuning</span>
                                <span id="labelThreshYellow" class="font-mono-code font-bold text-amber-700">{{ $yVal }} dB</span>
                            </div>
                            <input type="range" name="threshold_yellow" id="sliderThreshYellow" min="30" max="95" step="1"
                                value="{{ $yVal }}"
                                oninput="syncThresholdSliders('yellow')"
                                class="w-full accent-amber-500 cursor-pointer">
                        </div>

                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-700 font-semibold">Batas Kuning &rarr; Merah (WA)</span>
                                <span id="labelThreshRed" class="font-mono-code font-bold text-rose-700">{{ $rVal }} dB</span>
                            </div>
                            <input type="range" name="threshold_red" id="sliderThreshRed" min="35" max="105" step="1"
                                value="{{ $rVal }}"
                                oninput="syncThresholdSliders('red')"
                                class="w-full accent-rose-600 cursor-pointer">
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-1">
                            <div>
                                <label class="text-[11px] text-slate-500 block mb-1">Tahan (dtk)</label>
                                <input type="number" name="alert_delay_seconds" value="{{ $activeDevice->alert_delay_seconds ?: 30 }}" min="5" max="300" step="5"
                                    class="w-full bg-slate-50 border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-mono-code">
                            </div>
                            <div>
                                <label class="text-[11px] text-slate-500 block mb-1">Jeda WA (mnt)</label>
                                <input type="number" name="cooldown_minutes" value="{{ $activeDevice->cooldown_minutes }}" min="1" max="120"
                                    class="w-full bg-slate-50 border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-mono-code">
                            </div>
                            <div>
                                <label class="text-[11px] text-slate-500 block mb-1">Kalibrasi</label>
                                <input type="number" name="calibration_offset" value="{{ $activeDevice->calibration_offset ?? 0 }}" min="-30" max="30" step="0.5"
                                    class="w-full bg-slate-50 border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-mono-code">
                            </div>
                        </div>

                        <label class="flex items-center justify-between pt-1 cursor-pointer text-xs">
                            <span class="text-slate-600 font-medium">Kirim Notifikasi WhatsApp</span>
                            <input type="checkbox" name="wa_enabled" value="1" {{ $activeDevice->wa_enabled ? 'checked' : '' }} class="w-4 h-4 accent-emerald-600 rounded">
                        </label>

                        @if($isUnlocked)
                        <button type="submit" id="btnSaveThresholds"
                            class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Pengaturan
                        </button>
                        @else
                        <button type="button" onclick="openUnlockModal()"
                            class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition">
                            <i class="fa-solid fa-lock mr-1"></i> Masukkan Kode Akses untuk Simpan
                        </button>
                        @endif
                    </form>
                </div>

                <!-- Simulator Uji Cepat -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-vial text-amber-500"></i> Uji Simulasi
                        </h3>
                        <span id="simDbLabel" class="text-sm font-bold font-mono-code text-emerald-700">45.0 dB</span>
                    </div>

                    @if($isUnlocked)
                    <input type="range" id="simDbSlider" min="30" max="100" step="0.5" value="45"
                        oninput="updateSimulatorSlider(this.value)"
                        class="w-full accent-amber-500 cursor-pointer">

                    <div class="grid grid-cols-3 gap-2">
                        <button onclick="setSimLevel(42)" class="py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-xs font-semibold">Tenang</button>
                        <button onclick="setSimLevel(58)" class="py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 text-xs font-semibold">Ramai</button>
                        <button onclick="setSimLevel(82)" class="py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold">Ribut</button>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" id="simSustainedNoise" value="1" checked class="accent-rose-600 rounded">
                        <span>Simulasi bising konstan (picu WA)</span>
                    </label>

                    <button onclick="sendSimulatedTelemetry()" id="btnSendSim"
                        class="w-full py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-semibold text-xs transition">
                        <i class="fa-solid fa-play mr-1"></i> Kirim Simulasi
                    </button>
                    @else
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-center space-y-2">
                        <p class="text-xs text-slate-500">Simulasi terkunci agar tidak mengubah data kelas sembarangan.</p>
                        <button onclick="openUnlockModal()" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold">
                            <i class="fa-solid fa-lock mr-1"></i> Buka Akses
                        </button>
                    </div>
                    @endif
                </div>

            </div>
        </div>
        @else
        <!-- Empty State -->
        <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center space-y-3 shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-microchip"></i>
            </div>
            <h3 class="font-bold text-lg text-slate-900">Belum Ada Perangkat</h3>
            <p class="text-xs text-slate-500">Tambahkan perangkat ESP32 pertama Anda untuk mulai memantau kebisingan kelas.</p>
            <button onclick="openModalCreateDevice()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                + Tambah Perangkat
            </button>
        </div>
        @endif

        <!-- Daftar Perangkat -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-base text-slate-900">Daftar Perangkat</h3>
                @if($isUnlocked)
                <button onclick="openModalCreateDevice()" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                    + Tambah Alat
                </button>
                @else
                <button onclick="openUnlockModal()" class="px-3.5 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-semibold transition">
                    <i class="fa-solid fa-lock mr-1"></i> Buka Akses Kelola
                </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="p-3">Perangkat</th>
                            <th class="p-3">Kelas</th>
                            <th class="p-3">Level</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($devices as $dev)
                        <tr class="hover:bg-slate-50 {{ $activeDevice && $activeDevice->id === $dev->id ? 'bg-emerald-50/40' : '' }}">
                            <td class="p-3">
                                <div class="font-semibold text-slate-900">{{ $dev->name }}</div>
                                <div class="text-[11px] font-mono-code text-slate-400">{{ $dev->device_uid }}</div>
                            </td>
                            <td class="p-3 text-slate-700">{{ $dev->classroom ? $dev->classroom->class_name : 'Umum' }}</td>
                            <td class="p-3 font-mono-code font-bold text-slate-800">{{ number_format($dev->last_db ?? 0, 1) }} dB</td>
                            <td class="p-3">
                                @if($dev->isOnline())
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-semibold">Online</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px]">Offline</span>
                                @endif
                            </td>
                            <td class="p-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="?device_id={{ $dev->id }}" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700">Pilih</a>
                                    @if($isUnlocked)
                                    <button onclick="openModalEditDevice({{ json_encode($dev) }})" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700">Edit</button>
                                    <form action="{{ route('noisecontrol.devices.delete', $dev->id) }}" method="POST" onsubmit="return confirm('Hapus alat ini?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700">Hapus</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="p-4 text-center text-slate-400">Belum ada perangkat terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Riwayat Log Terbaru -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-base text-slate-900">Riwayat Kebisingan Terbaru</h3>
            <div class="overflow-x-auto max-h-72">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-200 sticky top-0">
                        <tr>
                            <th class="p-2.5">Waktu</th>
                            <th class="p-2.5">Perangkat</th>
                            <th class="p-2.5">Level</th>
                            <th class="p-2.5">Status</th>
                            <th class="p-2.5">WhatsApp</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody" class="divide-y divide-slate-100">
                        @forelse($recentLogs->take(15) as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="p-2.5 font-mono-code text-slate-500">{{ $log->created_at ? $log->created_at->format('H:i:s d/m') : '-' }}</td>
                            <td class="p-2.5 text-slate-800 font-medium">{{ $log->device?->name ?? '-' }}</td>
                            <td class="p-2.5 font-mono-code font-bold">{{ number_format($log->db_level, 1) }} dB</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $log->status === 'danger' ? 'bg-rose-100 text-rose-700' : ($log->status === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                                    {{ $log->status === 'danger' ? 'RIBUT' : ($log->status === 'warning' ? 'RAMAI' : 'TENANG') }}
                                </span>
                            </td>
                            <td class="p-2.5 text-slate-500">
                                @if($log->is_alert_triggered)
                                    {{ $log->alert_status === 'sent' || $log->alert_status === 'test_sent' ? '✔ Terkirim' : $log->alert_status }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="p-4 text-center text-slate-400">Belum ada riwayat log.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pinout & Firmware ESP32 (Ringkas) -->
        <div id="codeSection" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Firmware & Pinout ESP32 (v2.0.0-PRO)</h3>
                    <p class="text-xs text-slate-500">Token alat aktif otomatis terisi di dalam file `.ino`.</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($isUnlocked)
                    <button onclick="downloadFirmwareCode()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                        <i class="fa-solid fa-download"></i> Download .ino
                    </button>
                    <button onclick="copyFirmwareCode()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1.5 border border-slate-200 transition">
                        <i class="fa-regular fa-copy"></i> Salin Kode
                    </button>
                    @else
                    <button onclick="openUnlockModal()" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                        <i class="fa-solid fa-lock"></i> Masukkan Kode Akses untuk Download
                    </button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs font-mono-code">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-bold text-slate-800 mb-1">1. Mic (ADC1)</div>
                    <div class="text-slate-600">OUT → <strong>GPIO 34</strong></div>
                    <div class="text-slate-500">VCC 3.3V • GND</div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-bold text-slate-800 mb-1">2. OLED SH1106</div>
                    <div class="text-slate-600">SDA → <strong>GPIO 21</strong></div>
                    <div class="text-slate-600">SCL → <strong>GPIO 22</strong></div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-bold text-slate-800 mb-1">3. LED 3 Warna</div>
                    <div class="text-emerald-700">Hijau → <strong>GPIO 26</strong></div>
                    <div class="text-amber-700">Kuning → <strong>GPIO 27</strong></div>
                    <div class="text-rose-700">Merah → <strong>GPIO 33</strong></div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div class="font-bold text-slate-800 mb-1">4. Active Buzzer</div>
                    <div class="text-slate-600">(+) → <strong>GPIO 25</strong></div>
                    <div class="text-slate-500">(-) → GND</div>
                </div>
            </div>
        </div>

    </main>

    <footer class="border-t border-slate-200 bg-white py-4 mt-8 text-center text-xs text-slate-400 w-full px-4 sm:px-6 lg:px-8">
        SIM Terpadu PembdaHUB &copy; {{ date('Y') }} Perguruan PEMBDA Nias
    </footer>

    <!-- MODAL 1: TAMBAH PERANGKAT -->
    <div id="modalCreateDevice" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white w-full max-w-lg p-6 rounded-2xl border border-slate-200 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-base text-slate-900">Tambah Perangkat Baru</h3>
                <button onclick="closeModalCreateDevice()" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <form action="{{ route('noisecontrol.devices.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="text-xs text-slate-600 block mb-1">Nama Perangkat:</label>
                    <input type="text" name="name" required placeholder="Contoh: Sensor Kelas X TKJ" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">ID Unik (UID):</label>
                        <input type="text" name="device_uid" placeholder="ESP32-NOISE-02" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Unit Sekolah:</label>
                        <select name="school_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="">-- Pilih Sekolah --</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="text-xs text-slate-600 block mb-1">Kelas Terhubung:</label>
                    <select name="classroom_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->class_name }} ({{ $cls->school ? $cls->school->name : 'Unit' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="text-[11px] text-emerald-700 block mb-1">Tenang (dB):</label>
                        <input type="number" name="threshold_green" value="60" min="30" max="100" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-[11px] text-amber-700 block mb-1">Ramai (dB):</label>
                        <input type="number" name="threshold_yellow" value="61" min="30" max="100" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-[11px] text-rose-700 block mb-1">Ribut (dB):</label>
                        <input type="number" name="threshold_red" value="76" min="30" max="110" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Wali Pengganti (Opsional):</label>
                        <input type="text" name="custom_recipient_name" placeholder="Nama Guru" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">No. WA Pengganti (Opsional):</label>
                        <input type="text" name="custom_phone" placeholder="08123456789" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                </div>
                <input type="hidden" name="cooldown_minutes" value="5">
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeModalCreateDevice()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT PERANGKAT -->
    <div id="modalEditDevice" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white w-full max-w-lg p-6 rounded-2xl border border-slate-200 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-base text-slate-900">Edit Pengaturan Perangkat</h3>
                <button onclick="closeModalEditDevice()" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <form id="formEditDevice" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="text-xs text-slate-600 block mb-1">Nama Perangkat:</label>
                    <input type="text" name="name" id="editName" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Unit Sekolah:</label>
                        <select name="school_id" id="editSchoolId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="">-- Pilih Sekolah --</option>
                            @foreach($schools as $sch)
                                <option value="{{ $sch->id }}">{{ $sch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Kelas Terhubung:</label>
                        <select name="classroom_id" id="editClassroomId" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->class_name }} ({{ $cls->school ? $cls->school->name : 'Unit' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="text-[11px] text-emerald-700 block mb-1">Tenang (dB):</label>
                        <input type="number" name="threshold_green" id="editThreshGreen" min="30" max="100" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-[11px] text-amber-700 block mb-1">Ramai (dB):</label>
                        <input type="number" name="threshold_yellow" id="editThreshYellow" min="30" max="100" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-[11px] text-rose-700 block mb-1">Ribut (dB):</label>
                        <input type="number" name="threshold_red" id="editThreshRed" min="30" max="110" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2 text-xs font-mono-code">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Wali Pengganti:</label>
                        <input type="text" name="custom_recipient_name" id="editCustomName" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">No. WA Pengganti:</label>
                        <input type="text" name="custom_phone" id="editCustomPhone" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Tahan (dtk):</label>
                        <input type="number" name="alert_delay_seconds" id="editAlertDelay" min="5" max="300" step="5" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Jeda WA (mnt):</label>
                        <input type="number" name="cooldown_minutes" id="editCooldown" min="1" max="120" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                    <div>
                        <label class="text-xs text-slate-600 block mb-1">Kalibrasi (dB):</label>
                        <input type="number" step="0.5" name="calibration_offset" id="editCalibOffset" min="-20" max="20" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono-code">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeModalEditDevice()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: BUKA KUNCI KODE AKSES -->
    <div id="modalUnlock" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white w-full max-w-sm p-6 rounded-2xl border border-slate-200 shadow-xl text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl mx-auto">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h3 class="font-bold text-base text-slate-900">Masukkan Kode Akses</h3>
                <p class="text-xs text-slate-500 mt-1">Diperlukan untuk mengubah pengaturan, mengelola perangkat, atau mengunduh firmware `.ino`.</p>
            </div>
            <form onsubmit="submitUnlockPin(event)" class="space-y-3">
                <input type="password" id="inputPin" placeholder="Kode Akses..." autofocus
                    class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-center text-base font-mono-code tracking-widest focus:outline-none focus:border-emerald-500">
                <div class="flex gap-2">
                    <button type="button" onclick="closeUnlockModal()" class="w-1/2 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                    <button type="submit" class="w-1/2 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Buka Akses</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const activeDeviceId = {{ $activeDevice ? $activeDevice->id : 'null' }};
        const isControlUnlocked = {{ $isUnlocked ? 'true' : 'false' }};
        const activeDeviceToken = "{{ $isUnlocked ? ($activeDevice->device_token ?? '') : '' }}";
        let threshGreen = {{ $activeDevice->threshold_green ?? 60.0 }};
        let threshYellow = {{ $activeDevice->threshold_yellow ?? 61.0 }};
        let threshRed = {{ $activeDevice->threshold_red ?? 76.0 }};
        let calibOffset = {{ $activeDevice->calibration_offset ?? 0.0 }};
        let alertDelaySec = {{ $activeDevice->alert_delay_seconds ?? 30 }};

        let waveformChart = null;
        const chartCtx = document.getElementById('noiseWaveformCanvas');
        if (chartCtx) {
            waveformChart = new Chart(chartCtx, {
                type: 'line',
                data: {
                    labels: Array(15).fill(''),
                    datasets: [{
                        label: 'dB',
                        data: Array(15).fill(45),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                        pointRadius: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { display: false },
                        y: {
                            min: 20,
                            max: 100,
                            grid: { color: 'rgba(148, 163, 184, 0.2)' },
                            ticks: { color: '#64748b', font: { size: 10, family: 'JetBrains Mono' }, stepSize: 20 }
                        }
                    },
                    animation: { duration: 300 }
                }
            });
        }

        function syncThresholdSliders(changed) {
            const sYellow = document.getElementById('sliderThreshYellow');
            const sRed = document.getElementById('sliderThreshRed');
            const hGreen = document.getElementById('inputThreshGreen');
            if (!sYellow || !sRed) return;

            let y = parseInt(sYellow.value, 10);
            let r = parseInt(sRed.value, 10);

            if (changed === 'yellow' && y >= r - 1) {
                r = Math.min(105, y + 2);
                sRed.value = r;
                if (y >= r) { y = r - 2; sYellow.value = y; }
            } else if (changed === 'red' && r <= y + 1) {
                y = Math.max(30, r - 2);
                sYellow.value = y;
                if (r <= y) { r = y + 2; sRed.value = r; }
            }

            if (hGreen) hGreen.value = y;
            document.getElementById('labelThreshYellow').innerText = y + ' dB';
            document.getElementById('labelThreshRed').innerText = r + ' dB';

            document.getElementById('zoneRangeGreen').innerText = '< ' + y + ' dB';
            document.getElementById('zoneRangeYellow').innerText = y + ' - ' + (r - 1) + ' dB';
            document.getElementById('zoneRangeRed').innerText = '≥ ' + r + ' dB';

            const gPct = Math.max(10, Math.min(80, ((y - 30) / 75) * 100));
            const yPct = Math.max(5, Math.min(85 - gPct, ((r - y) / 75) * 100));
            const rPct = Math.max(10, 100 - gPct - yPct);

            document.getElementById('zoneBarGreen').style.width = gPct + '%';
            document.getElementById('zoneBarYellow').style.width = yPct + '%';
            document.getElementById('zoneBarRed').style.width = rPct + '%';
        }

        function pollLiveData() {
            if (!activeDeviceId) return;
            fetch(`{{ route('noisecontrol.live-data') }}?device_id=${activeDeviceId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.active_device) {
                        const dev = data.active_device;
                        updateLiveDashboard(dev.last_db, dev.peak_db, dev.last_status, dev.threshold_green, dev.threshold_yellow, dev.threshold_red, dev.is_online);

                        if (waveformChart) {
                            if (data.sparkline && data.sparkline.length > 1) {
                                waveformChart.data.labels = data.sparkline.map(s => s.time);
                                waveformChart.data.datasets[0].data = data.sparkline.map(s => s.db);
                            }
                            const lastStatus = dev.last_status || 'safe';
                            waveformChart.data.datasets[0].borderColor = lastStatus === 'danger' ? '#ef4444' : (lastStatus === 'warning' ? '#f59e0b' : '#10b981');
                            waveformChart.data.datasets[0].backgroundColor = lastStatus === 'danger' ? 'rgba(239,68,68,0.12)' : (lastStatus === 'warning' ? 'rgba(245,158,11,0.12)' : 'rgba(16,185,129,0.12)');
                            waveformChart.update('none');
                        }
                    }
                }).catch(() => {});
        }

        function updateLiveDashboard(db, peak, status, greenTh, yellowTh, redTh, isOnline) {
            threshGreen = greenTh;
            threshYellow = yellowTh;
            threshRed = redTh;

            const dbValEl = document.getElementById('liveDbValue');
            const peakEl = document.getElementById('livePeakDb');
            const badgeEl = document.getElementById('liveStatusBadge');
            const vuBar = document.getElementById('vuMeterBar');
            const onlineEl = document.getElementById('deviceOnlineBadge');

            if (dbValEl) dbValEl.innerText = parseFloat(db).toFixed(1);
            if (peakEl) peakEl.innerText = parseFloat(peak).toFixed(1);
            if (vuBar) vuBar.style.width = Math.min(100, Math.max(0, ((db - 20) / 80) * 100)) + '%';

            if (onlineEl) {
                onlineEl.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold ' + (isOnline ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700');
                onlineEl.innerText = isOnline ? 'Online' : 'Offline';
            }

            const ledG = document.getElementById('ledGreen');
            const ledY = document.getElementById('ledYellow');
            const ledR = document.getElementById('ledRed');
            if (ledG && ledY && ledR) {
                ledG.className = 'w-12 h-12 rounded-full led-indicator ' + (status === 'safe' ? 'led-green-on' : 'led-green-off');
                ledY.className = 'w-12 h-12 rounded-full led-indicator ' + (status === 'warning' ? 'led-yellow-on' : 'led-yellow-off');
                ledR.className = 'w-12 h-12 rounded-full led-indicator ' + (status === 'danger' ? 'led-red-on' : 'led-red-off');
            }

            if (badgeEl) {
                if (status === 'danger') {
                    badgeEl.className = 'px-3 py-1 rounded-full text-xs font-bold shadow-sm bg-rose-600 text-white';
                    badgeEl.innerText = 'RIBUT (BAHAYA)';
                } else if (status === 'warning') {
                    badgeEl.className = 'px-3 py-1 rounded-full text-xs font-bold shadow-sm bg-amber-500 text-white';
                    badgeEl.innerText = 'RAMAI';
                } else {
                    badgeEl.className = 'px-3 py-1 rounded-full text-xs font-bold shadow-sm bg-emerald-600 text-white';
                    badgeEl.innerText = 'TENANG';
                }
            }
        }

        setInterval(pollLiveData, 2500);

        function updateSimulatorSlider(val) {
            document.getElementById('simDbLabel').innerText = parseFloat(val).toFixed(1) + ' dB';
        }

        function setSimLevel(val) {
            const slider = document.getElementById('simDbSlider');
            if (slider) { slider.value = val; updateSimulatorSlider(val); }
        }

        function sendSimulatedTelemetry() {
            if (!activeDeviceToken) { alert('Pilih atau buat perangkat terlebih dahulu.'); return; }
            const dbVal = parseFloat(document.getElementById('simDbSlider').value);
            const isSustained = document.getElementById('simSustainedNoise')?.checked ?? true;
            const btn = document.getElementById('btnSendSim');
            btn.disabled = true;
            btn.innerHTML = 'Mengirim...';

            fetch(`{{ route('noisecontrol.telemetry') }}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    token: activeDeviceToken,
                    db: dbVal,
                    peak_db: dbVal + 3.0,
                    danger_duration: isSustained ? 35 : 2,
                    force_alert: isSustained,
                    firmware: 'SIMULATOR-WEB'
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-play mr-1"></i> Kirim Simulasi';
                if (data.status === 'success') {
                    updateLiveDashboard(data.current_db, data.current_db + 3.0, data.status_level, data.threshold_green, data.threshold_yellow, data.threshold_red, true);
                    if (data.alert_triggered && data.alert_sent) {
                        alert(`Notifikasi WA terkirim ke Wali Kelas (${data.wali_name}) & Kepala Sekolah.`);
                    }
                    pollLiveData();
                } else {
                    alert('Gagal: ' + (data.message || 'Error'));
                }
            }).catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-play mr-1"></i> Kirim Simulasi';
                alert('Gagal terhubung ke server.');
            });
        }

        function testWhatsAppAlert(deviceId) {
            const btn = document.getElementById('btnTestWa');
            btn.disabled = true;
            btn.innerHTML = 'Mengirim...';

            fetch(`{{ url('/noisecontrol/devices') }}/${deviceId}/test-wa`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-brands fa-whatsapp text-sm"></i> Test WA';
                alert((data.status === 'success' ? '✔ ' : '⚠️ ') + data.message);
            }).catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-brands fa-whatsapp text-sm"></i> Test WA';
                alert('Gagal mengirim test WA.');
            });
        }

        function saveDeviceSettings(e, deviceId) {
            e.preventDefault();
            const btn = document.getElementById('btnSaveThresholds');
            btn.disabled = true;
            btn.innerHTML = 'Menyimpan...';

            fetch(`{{ url('/noisecontrol/devices') }}/${deviceId}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: new FormData(e.target)
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Pengaturan';
                if (data.status === 'success') {
                    alert('✔ Pengaturan tersimpan dan akan sinkron ke ESP32.');
                    pollLiveData();
                } else {
                    alert('Gagal: ' + (data.message || 'Error'));
                }
            }).catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Pengaturan';
                alert('Gagal menghubungi server.');
            });
        }

        function openModalCreateDevice()  { document.getElementById('modalCreateDevice').classList.remove('hidden'); }
        function closeModalCreateDevice() { document.getElementById('modalCreateDevice').classList.add('hidden'); }
        function closeModalEditDevice()   { document.getElementById('modalEditDevice').classList.add('hidden'); }
        function openUnlockModal()        { document.getElementById('modalUnlock').classList.remove('hidden'); }
        function closeUnlockModal()       { document.getElementById('modalUnlock').classList.add('hidden'); }

        function openModalEditDevice(dev) {
            document.getElementById('formEditDevice').action = `{{ url('/noisecontrol/devices') }}/${dev.id}`;
            document.getElementById('editName').value = dev.name;
            document.getElementById('editSchoolId').value = dev.school_id || '';
            document.getElementById('editClassroomId').value = dev.classroom_id || '';
            document.getElementById('editThreshGreen').value = dev.threshold_green;
            document.getElementById('editThreshYellow').value = dev.threshold_yellow;
            document.getElementById('editThreshRed').value = dev.threshold_red;
            document.getElementById('editCustomName').value = dev.custom_recipient_name || '';
            document.getElementById('editCustomPhone').value = dev.custom_phone || '';
            document.getElementById('editCooldown').value = dev.cooldown_minutes;
            document.getElementById('editAlertDelay').value = dev.alert_delay_seconds || 30;
            document.getElementById('editCalibOffset').value = dev.calibration_offset || 0;
            document.getElementById('modalEditDevice').classList.remove('hidden');
        }

        function submitUnlockPin(e) {
            e.preventDefault();
            fetch(`{{ route('noisecontrol.unlock') }}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ pin: document.getElementById('inputPin').value })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') window.location.reload();
                else alert(data.message);
            });
        }

        function copyToClipboard(text, msg) {
            navigator.clipboard.writeText(text).then(() => alert(msg || 'Disalin!'));
        }

        @if($isUnlocked)
        function buildFirmwareSource() {
            return `/* SMART NOISE CONTROL V2 - PEMBDAHUB (v2.0.0-PRO) */
#include <Arduino.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SH110X.h>
#include <math.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <freertos/FreeRTOS.h>
#include <freertos/task.h>

const char* WIFI_SSID     = "VST:BlackHole";
const char* WIFI_PASSWORD = "pelita31";
const char* SERVER_URL    = "https://perguruanpembda.com/noisecontrol/api/telemetry";
const char* DEVICE_TOKEN  = "${activeDeviceToken}";
const char* FIRMWARE_VER  = "2.0.0-PRO";

#define OLED_SDA 21
#define OLED_SCL 22
#define MIC_PIN  34
#define LED_GREEN  26
#define LED_YELLOW 27
#define LED_RED    33
#define BUZZER_PIN 25

Adafruit_SH1106G display(128, 64, &Wire, -1);

#define SAMPLE_COUNT    1024
#define SAMPLE_DELAY_US 50

float baseCalibrationOffset = 81.0f;
volatile float serverOffset = ${calibOffset};
volatile float limitQuiet   = ${threshYellow};
volatile float limitNoisy   = ${threshRed};
#define HYSTERESIS 1.0f
volatile int alertDelaySeconds = ${alertDelaySec};

uint16_t micSamples[SAMPLE_COUNT];
float soundLevel = 0.0f, smoothLevel = 0.0f, peakLevel = 0.0f, audioRMS = 0.0f;

enum NoiseStatus { TENANG, RAMAI, RIBUT };
NoiseStatus currentStatus = TENANG;

unsigned long buzzerTimer = 0, dangerStartTime = 0;
bool buzzerState = false;
int currentDangerSeconds = 0;

portMUX_TYPE dataMux = portMUX_INITIALIZER_UNLOCKED;
volatile float sharedLevel = 0.0f, sharedPeak = 0.0f;
volatile int sharedDangerSec = 0, lastHttpCode = 0;
volatile bool requestImmediateTelemetry = false;
char classNameBuf[32] = "Ruang Kelas";
TaskHandle_t telemetryTaskHandle = NULL;

void setupOLED() {
  Wire.begin(OLED_SDA, OLED_SCL);
  if (display.begin(0x3C, true)) {
    display.clearDisplay();
    display.setTextColor(SH110X_WHITE);
    display.setTextSize(1);
    display.setCursor(10, 15); display.println("SMART NOISE");
    display.setCursor(25, 30); display.println("CONTROL V2");
    display.setCursor(14, 46); display.println("Connecting WiFi...");
    display.display();
  }
  delay(800);
}

void setupSensor() {
  analogReadResolution(12);
  analogSetPinAttenuation(MIC_PIN, ADC_11db);
  for (int i = 0; i < 100; i++) analogRead(MIC_PIN);
}

float readSoundLevel() {
  double sum = 0;
  for (int i = 0; i < SAMPLE_COUNT; i++) {
    micSamples[i] = analogRead(MIC_PIN);
    sum += micSamples[i];
    delayMicroseconds(SAMPLE_DELAY_US);
  }
  float mean = sum / SAMPLE_COUNT;
  double sumSquares = 0;
  for (int i = 0; i < SAMPLE_COUNT; i++) {
    float centered = micSamples[i] - mean;
    sumSquares += centered * centered;
  }
  audioRMS = sqrt(sumSquares / SAMPLE_COUNT);
  float dbFS = 24.0f * log10f((audioRMS / 2048.0f) + 0.000001f);
  return constrain(dbFS + baseCalibrationOffset + serverOffset, 0.0f, 100.0f);
}

void classifyNoise(float level) {
  NoiseStatus newStatus = currentStatus;
  float q = limitQuiet, n = limitNoisy;
  switch (currentStatus) {
    case TENANG:
      if (level > n + HYSTERESIS) newStatus = RIBUT;
      else if (level > q + HYSTERESIS) newStatus = RAMAI;
      break;
    case RAMAI:
      if (level > n + HYSTERESIS) newStatus = RIBUT;
      else if (level < q - HYSTERESIS) newStatus = TENANG;
      break;
    case RIBUT:
      if (level < q - HYSTERESIS) newStatus = TENANG;
      else if (level < n - HYSTERESIS) newStatus = RAMAI;
      break;
  }
  if (newStatus != currentStatus) {
    currentStatus = newStatus;
    buzzerTimer = millis();
    buzzerState = false;
  }
  if (currentStatus == RIBUT) {
    if (dangerStartTime == 0) dangerStartTime = millis();
    currentDangerSeconds = (millis() - dangerStartTime) / 1000;
  } else {
    dangerStartTime = 0;
    currentDangerSeconds = 0;
  }
}

void controlLED() {
  digitalWrite(LED_GREEN,  currentStatus == TENANG ? HIGH : LOW);
  digitalWrite(LED_YELLOW, currentStatus == RAMAI  ? HIGH : LOW);
  digitalWrite(LED_RED,    currentStatus == RIBUT  ? HIGH : LOW);
}

void controlBuzzer() {
  if (currentStatus == TENANG) { buzzerState = false; digitalWrite(BUZZER_PIN, LOW); return; }
  unsigned long interval = (currentStatus == RAMAI) ? 1500 : 500;
  unsigned long duration = (currentStatus == RAMAI) ? 150  : 250;
  buzzerState = ((millis() - buzzerTimer) % interval) < duration;
  digitalWrite(BUZZER_PIN, buzzerState ? HIGH : LOW);
}

String getStatusName() {
  if (currentStatus == TENANG) return "TENANG";
  if (currentStatus == RAMAI)  return "RAMAI";
  return "RIBUT";
}

void displayOLED() {
  display.clearDisplay();
  display.setTextSize(1);
  display.setCursor(0, 0); display.print("NOISE CTRL");
  display.setCursor(78, 0);
  if (WiFi.status() != WL_CONNECTED) display.print("Offline");
  else if (lastHttpCode == 200)      display.print("Cloud OK");
  else if (lastHttpCode != 0)        display.printf("Err %d", lastHttpCode);
  else                               display.print("Wifi On");

  display.drawLine(0, 11, 127, 11, SH110X_WHITE);
  display.setCursor(0, 15); display.print("STATUS: ");
  display.setTextSize(2); display.setCursor(55, 13); display.println(getStatusName());

  display.setTextSize(1);
  display.setCursor(0, 36); display.print("LEVEL: "); display.print(soundLevel, 1); display.print(" / 100");
  display.setCursor(0, 47); display.print("LED: ");
  display.print(currentStatus == TENANG ? "GREEN" : (currentStatus == RAMAI ? "YELLOW" : "RED"));
  display.setCursor(82, 47); display.print("BZ:"); display.print(buzzerState ? "ON" : "OFF");

  int barWidth = map(constrain((int)soundLevel, 0, 100), 0, 100, 0, 126);
  display.drawRect(0, 57, 128, 7, SH110X_WHITE);
  if (barWidth > 0) display.fillRect(1, 58, barWidth, 5, SH110X_WHITE);
  display.display();
}

void sendTelemetry(float lvl, float peak, int dangerDuration) {
  if (WiFi.status() != WL_CONNECTED) return;
  WiFiClientSecure secureClient;
  secureClient.setInsecure();
  HTTPClient http;
  if (!http.begin(secureClient, SERVER_URL)) { lastHttpCode = -1; return; }
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Device-Token", DEVICE_TOKEN);
  http.setTimeout(5000);

  StaticJsonDocument<256> doc;
  doc["token"] = DEVICE_TOKEN;
  doc["db"] = roundf(lvl * 10.0f) / 10.0f;
  doc["peak_db"] = roundf(peak * 10.0f) / 10.0f;
  doc["danger_duration"] = dangerDuration;
  doc["offset_applied"] = true;
  doc["firmware"] = FIRMWARE_VER;

  String jsonString;
  serializeJson(doc, jsonString);
  int httpCode = http.POST(jsonString);
  lastHttpCode = httpCode;

  if (httpCode == 200) {
    StaticJsonDocument<1024> resDoc;
    if (!deserializeJson(resDoc, http.getString())) {
      if (resDoc.containsKey("threshold_yellow"))   limitQuiet        = resDoc["threshold_yellow"].as<float>();
      if (resDoc.containsKey("threshold_red"))      limitNoisy        = resDoc["threshold_red"].as<float>();
      if (resDoc.containsKey("calibration_offset")) serverOffset      = resDoc["calibration_offset"].as<float>();
      if (resDoc.containsKey("alert_delay"))        alertDelaySeconds = resDoc["alert_delay"].as<int>();
    }
  }
  http.end();
}

void telemetryTask(void *pvParameters) {
  unsigned long lastSendTime = 0;
  for (;;) {
    unsigned long now = millis();
    if (WiFi.status() == WL_CONNECTED && (requestImmediateTelemetry || now - lastSendTime >= 4000)) {
      requestImmediateTelemetry = false;
      lastSendTime = now;
      portENTER_CRITICAL(&dataMux);
      float sLvl = sharedLevel, sPeak = sharedPeak;
      int sDur = sharedDangerSec;
      portEXIT_CRITICAL(&dataMux);
      sendTelemetry(sLvl, sPeak, sDur);
    }
    if (WiFi.status() != WL_CONNECTED) {
      static unsigned long lastReconnect = 0;
      if (now - lastReconnect >= 10000) { lastReconnect = now; WiFi.reconnect(); }
    }
    vTaskDelay(pdMS_TO_TICKS(100));
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(LED_GREEN, OUTPUT); pinMode(LED_YELLOW, OUTPUT);
  pinMode(LED_RED, OUTPUT);   pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);
  setupOLED();
  setupSensor();
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  for (int i = 0; WiFi.status() != WL_CONNECTED && i < 15; i++) delay(300);
  xTaskCreatePinnedToCore(telemetryTask, "TelemetryTask", 8192, NULL, 1, &telemetryTaskHandle, 0);
}

void loop() {
  if (!buzzerState) {
    float raw = readSoundLevel();
    smoothLevel = (smoothLevel * 0.72f) + (raw * 0.28f);
    soundLevel = smoothLevel;
  }
  peakLevel = (soundLevel > peakLevel) ? soundLevel : peakLevel * 0.985f;

  classifyNoise(soundLevel);
  controlLED();
  controlBuzzer();

  portENTER_CRITICAL(&dataMux);
  sharedLevel = soundLevel; sharedPeak = peakLevel; sharedDangerSec = currentDangerSeconds;
  portEXIT_CRITICAL(&dataMux);

  static bool prevSustained = false;
  bool isSustained = (currentStatus == RIBUT && currentDangerSeconds >= alertDelaySeconds);
  if (isSustained && !prevSustained) requestImmediateTelemetry = true;
  prevSustained = isSustained;

  displayOLED();
  delay(50);
}`;
        }

        function copyFirmwareCode() {
            navigator.clipboard.writeText(buildFirmwareSource()).then(() => {
                alert('✔ Kode Arduino v2.0.0-PRO berhasil disalin!');
            });
        }

        function downloadFirmwareCode() {
            const blob = new Blob([buildFirmwareSource()], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'PembdaNoiseMonitor_ESP32.ino';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
        @else
        function copyFirmwareCode()     { openUnlockModal(); }
        function downloadFirmwareCode() { openUnlockModal(); }
        @endif
    </script>
</body>
</html>
