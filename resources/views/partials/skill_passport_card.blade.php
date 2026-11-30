@php
    $student = $passport['student'];
    $summary = $passport['summary'];
    $verification = $passport['verification'];
    $certNumber = 'PMB-DSP-' . date('Y') . '-' . str_pad((string) $student->id, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(substr($verification['token'], 0, 4));
@endphp

<div class="passport-sheet relative bg-white rounded-3xl border border-slate-200/90 shadow-xl overflow-hidden print:rounded-none print:shadow-none print:border-0">

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PRINT-ONLY ORNATE CERTIFICATE HEADER (MUNUCUL SAAT CETAK / PDF)   --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="hidden print:block px-8 pt-7 pb-5 border-b-2 border-amber-500/70 bg-gradient-to-b from-amber-50/70 to-white">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-slate-900 text-amber-400 flex items-center justify-center border-2 border-amber-500 font-black text-xl tracking-tight">
                    PH
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.25em] text-amber-700">Yayasan Perguruan PEMBDA Nias • PembdaHUB</p>
                    <h1 class="font-serif text-2xl font-bold text-slate-950 tracking-wide leading-tight">
                        DIGITAL SKILL PASSPORT &amp; PORTFOLIO
                    </h1>
                    <p class="text-[11px] text-slate-600 font-medium">
                        No. Registrasi Resmi: <span class="font-mono font-bold text-slate-900">{{ $certNumber }}</span>
                    </p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-400 text-[10px] font-extrabold uppercase tracking-wider">
                    Verified Authentic
                </span>
                <p class="text-[10px] text-slate-500 mt-1">Dicetak: {{ now()->format('d M Y') }}</p>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- HERO PROFILE BANNER (WEB & PRINT)                                 --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="relative bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-900 text-white p-6 md:p-8 print:p-6 print:bg-slate-900 overflow-hidden">
        {{-- Subtle decorative glow --}}
        <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-amber-400/10 blur-3xl pointer-events-none print:hidden"></div>
        <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none print:hidden"></div>

        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                <div class="relative shrink-0 self-start">
                    <img src="{{ $student->photo_url }}"
                         alt="{{ $student->full_name }}"
                         class="w-24 h-24 md:w-28 md:h-28 rounded-2xl object-cover border-2 border-amber-400 shadow-lg bg-slate-800">
                    <span class="absolute -bottom-2 -right-2 px-2 py-0.5 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black uppercase shadow">
                        Verified
                    </span>
                </div>

                <div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 text-[11px] font-bold uppercase tracking-wider mb-2.5">
                        <i class="fas fa-award"></i>
                        <span>Official Skill Passport &bull; PembdaHUB</span>
                    </div>
                    <h2 class="font-serif text-2xl md:text-3xl font-bold tracking-tight text-white leading-snug">
                        {{ $student->full_name }}
                    </h2>
                    <p class="text-slate-200 text-xs md:text-sm font-semibold mt-1">
                        {{ $student->school->name ?? 'Perguruan PEMBDA Nias' }}
                        @if($student->major)
                            <span class="text-amber-300 mx-1">&bull;</span> {{ $student->major->name }}
                        @endif
                    </p>
                    <div class="flex flex-wrap items-center gap-2 mt-3 text-xs">
                        <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-slate-100 font-semibold">
                            <span class="text-amber-300">Kelas:</span> {{ $passport['classroom_name'] }}
                        </span>
                        @if($student->nis)
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-slate-100 font-mono">
                                <span class="text-amber-300 font-sans font-semibold">NIS:</span> {{ $student->nis }}
                            </span>
                        @endif
                        @if($student->nisn)
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-slate-100 font-mono">
                                <span class="text-amber-300 font-sans font-semibold">NISN:</span> {{ $student->nisn }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- QR Code Verification Card --}}
            <div class="flex sm:flex-row md:flex-col items-center gap-3 bg-white text-slate-900 p-3.5 rounded-2xl border-2 border-amber-400/80 shadow-xl shrink-0 self-start md:self-center">
                <img src="{{ $verification['qr_image_url'] }}"
                     alt="QR Verifikasi Portofolio {{ $student->full_name }}"
                     class="w-24 h-24 md:w-28 md:h-28 rounded-xl border border-slate-200">
                <div class="text-left md:text-center">
                    <p class="text-[10px] font-black uppercase tracking-wider text-indigo-800 flex items-center md:justify-center gap-1">
                        <i class="fas fa-qrcode text-amber-600"></i> Scan Verifikasi
                    </p>
                    <p class="text-[10px] text-slate-600 font-mono mt-0.5 whitespace-nowrap">{{ $certNumber }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- SUMMARY METRICS                                                   --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 p-5 md:p-6 bg-slate-50/90 border-b border-slate-200 print:p-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100 shrink-0">
                <i class="fas fa-certificate text-lg"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Sertifikat LMS</p>
                <p class="text-2xl font-black text-slate-900 leading-tight">{{ $summary['certificates_count'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100 shrink-0">
                <i class="fas fa-trophy text-lg"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Prestasi Juara</p>
                <p class="text-2xl font-black text-slate-900 leading-tight">{{ $summary['achievements_count'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 shrink-0">
                <i class="fas fa-project-diagram text-lg"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Karya &amp; Proyek</p>
                <p class="text-2xl font-black text-slate-900 leading-tight">{{ $summary['projects_count'] }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center border border-violet-100 shrink-0">
                <i class="fas fa-briefcase text-lg"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Pengalaman PKL</p>
                <p class="text-2xl font-black text-slate-900 leading-tight">{{ $summary['pkl_count'] }}</p>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- BODY SECTIONS                                                     --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="p-6 md:p-8 space-y-7 print:p-6 print:space-y-5">

        {{-- Executive Profile Summary (Industry Standard 15-Second Scan) --}}
        @if(!empty($passport['headline']))
        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                <i class="fas fa-user-tie text-xs"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-indigo-700 uppercase tracking-wider">Ringkasan Profil Keahlian</p>
                <p class="text-xs md:text-sm text-slate-800 font-medium mt-0.5 leading-relaxed">{{ $passport['headline'] }}</p>
            </div>
        </div>
        @endif

        {{-- Skill & Competency Tags --}}
        @if($passport['skill_tags']->isNotEmpty())
        <div>
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-[11px]"><i class="fas fa-tags"></i></span>
                <span>Kompetensi &amp; Bidang Keahlian</span>
            </h3>
            <div class="flex flex-wrap gap-2">
                @foreach($passport['skill_tags'] as $tag)
                    <span class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-indigo-50 to-slate-50 text-indigo-900 border border-indigo-200/80 text-xs font-bold shadow-2xs">
                        <i class="fas fa-check-circle text-indigo-500 mr-1 text-[10px]"></i>{{ $tag }}
                    </span>
                @endforeach
            </div>
        </div>
        @endif

        {{-- 1. Project Akhir / Penelitian Ilmiah --}}
        <div>
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px]"><i class="fas fa-award"></i></span>
                <span>Project Akhir / Penelitian Ilmiah</span>
            </h3>
            @if($passport['final_projects']->isNotEmpty())
                <div class="grid grid-cols-1 gap-3">
                    @foreach($passport['final_projects'] as $proj)
                    <div class="p-4 rounded-2xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white shadow-2xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-100 text-emerald-900 text-[10px] font-extrabold uppercase tracking-wider">
                                {{ $proj->type === 'penelitian_ilmiah' ? 'Penelitian Ilmiah SMA' : 'Project Akhir Kejuruan' }}
                            </span>
                            <span class="text-xs font-bold text-slate-700">
                                Tahap: <span class="uppercase text-slate-900">{{ $proj->current_stage ?? $proj->status ?? 'Aktif' }}</span>
                                @if($proj->grade) &bull; Nilai: <strong class="text-emerald-700">{{ $proj->grade }}</strong> @endif
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-950 text-sm md:text-base">{{ $proj->title }}</h4>
                        @if($proj->abstract)
                            <p class="text-xs text-slate-700 mt-1.5 leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($proj->abstract), 240) }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-xs text-slate-500">
                    Belum ada data Project Akhir / Penelitian Ilmiah yang tercatat.
                </div>
            @endif
        </div>

        {{-- 2. Pengalaman Industri / PKL DUDI --}}
        @if($passport['pkl_placements']->isNotEmpty())
        <div>
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-violet-100 text-violet-700 flex items-center justify-center text-[11px]"><i class="fas fa-briefcase"></i></span>
                <span>Pengalaman Industri / PKL DUDI</span>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                @foreach($passport['pkl_placements'] as $pkl)
                <div class="p-4 rounded-2xl border border-slate-200 border-l-4 border-l-violet-500 bg-white shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="font-bold text-slate-950 text-sm">{{ $pkl->dudi->name ?? $pkl->company_name ?? 'Mitra Industri' }}</h4>
                        @if($pkl->grade_record?->score_average)
                            <span class="px-2.5 py-0.5 rounded-lg bg-violet-100 text-violet-900 text-[11px] font-black shrink-0">
                                Nilai {{ number_format($pkl->grade_record->score_average, 1) }}
                            </span>
                        @endif
                    </div>
                    @if($pkl->dudi->address ?? $pkl->company_address)
                        <p class="text-xs text-slate-600 mt-1">{{ $pkl->dudi->address ?? $pkl->company_address }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2 text-[11px]">
                        @if($pkl->start_date)
                            <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-semibold">
                                <i class="far fa-calendar-alt mr-1 text-slate-500"></i>{{ $pkl->start_date->format('d M Y') }} – {{ $pkl->end_date ? $pkl->end_date->format('d M Y') : 'Sekarang' }}
                            </span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">
                            <i class="fas fa-check-double mr-1"></i>{{ $pkl->approved_logs_count ?? 0 }} Logbook Disetujui
                        </span>
                    </div>
                    @if($pkl->grade_record)
                        <div class="mt-3 pt-2.5 border-t border-slate-100 grid grid-cols-4 gap-1.5 text-center">
                            <div class="bg-slate-50 rounded-lg py-1 px-1">
                                <p class="text-[9px] font-bold text-slate-500 uppercase">Disiplin</p>
                                <p class="text-xs font-black text-slate-900">{{ $pkl->grade_record->score_discipline ?? '-' }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg py-1 px-1">
                                <p class="text-[9px] font-bold text-slate-500 uppercase">Tim</p>
                                <p class="text-xs font-black text-slate-900">{{ $pkl->grade_record->score_teamwork ?? '-' }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg py-1 px-1">
                                <p class="text-[9px] font-bold text-slate-500 uppercase">Teknis</p>
                                <p class="text-xs font-black text-slate-900">{{ $pkl->grade_record->score_technical ?? '-' }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-lg py-1 px-1">
                                <p class="text-[9px] font-bold text-slate-500 uppercase">K3</p>
                                <p class="text-xs font-black text-slate-900">{{ $pkl->grade_record->score_safety ?? '-' }}</p>
                            </div>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>

            @if(!empty($passport['pkl_galleries']) && $passport['pkl_galleries']->isNotEmpty())
            <div class="mt-4">
                <p class="text-[11px] font-extrabold text-slate-700 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                    <i class="fas fa-camera text-violet-600"></i> Bukti Dokumentasi Kerja Nyata (Terverifikasi Pembimbing)
                </p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($passport['pkl_galleries'] as $gal)
                    <a href="{{ $gal['photo_url'] }}" target="_blank" class="group block rounded-xl overflow-hidden border border-slate-200 bg-white shadow-2xs hover:shadow-md transition">
                        <img src="{{ $gal['photo_url'] }}" alt="{{ $gal['activity'] }}" class="w-full h-24 object-cover group-hover:scale-105 transition duration-200">
                        <div class="p-2">
                            <p class="text-[10px] font-bold text-slate-900 truncate">{{ $gal['activity'] }}</p>
                            <p class="text-[9px] text-slate-500 mt-0.5">{{ $gal['log_date'] ? \Carbon\Carbon::parse($gal['log_date'])->format('d M Y') : '' }}</p>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- 3. Sertifikat Kompetensi LMS --}}
        <div>
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-[11px]"><i class="fas fa-certificate"></i></span>
                <span>Sertifikat Kompetensi LMS</span>
            </h3>
            @if($passport['certificates']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($passport['certificates'] as $cert)
                    <div class="p-4 rounded-2xl border border-slate-200 border-l-4 border-l-indigo-500 bg-white shadow-2xs flex items-start justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-slate-950 text-sm">{{ $cert->title ?: ($cert->course->course_name ?? 'Sertifikat LMS') }}</h4>
                            <p class="text-xs text-slate-600 mt-1">Kode: <span class="font-mono font-bold text-indigo-700">{{ $cert->certificate_code }}</span></p>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Terbit: {{ $cert->issued_at ? $cert->issued_at->format('d M Y') : '-' }}
                            </p>
                        </div>
                        @if($cert->final_score)
                        <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-black shrink-0">
                            Skor {{ number_format($cert->final_score, 0) }}
                        </span>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-xs text-slate-500">
                    Belum ada sertifikat LMS yang diklaim.
                </div>
            @endif
        </div>

        {{-- 4. Prestasi & Penghargaan Terverifikasi --}}
        <div>
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-[11px]"><i class="fas fa-trophy"></i></span>
                <span>Prestasi &amp; Penghargaan Terverifikasi</span>
            </h3>
            @if($passport['achievements']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($passport['achievements'] as $ach)
                    <div class="p-4 rounded-2xl border border-amber-200 border-l-4 border-l-amber-500 bg-gradient-to-br from-amber-50/50 to-white shadow-2xs">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-lg bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase">
                                {{ $ach->level ?? 'Prestasi' }} {{ $ach->rank ? '• ' . $ach->rank : '' }}
                            </span>
                            <span class="text-[11px] text-slate-600 font-medium">
                                {{ $ach->achievement_date ? $ach->achievement_date->format('d M Y') : '' }}
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-950 text-sm">{{ $ach->title }}</h4>
                        @if($ach->description)
                            <p class="text-xs text-slate-700 mt-1">{{ \Illuminate\Support\Str::limit($ach->description, 140) }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-xs text-slate-500">
                    Belum ada prestasi terverifikasi yang tercatat.
                </div>
            @endif
        </div>

        {{-- 5. Ekstrakurikuler & Simulator Lab --}}
        @if($passport['extracurriculars']->isNotEmpty() || $passport['sim_projects']->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @if($passport['extracurriculars']->isNotEmpty())
            <div>
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-cyan-100 text-cyan-700 flex items-center justify-center text-[11px]"><i class="fas fa-users"></i></span>
                    <span>Ekstrakurikuler &amp; Organisasi</span>
                </h3>
                <ul class="space-y-2">
                    @foreach($passport['extracurriculars'] as $ex)
                    <li class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 flex items-center justify-between">
                        <span>{{ $ex->extracurricular->name ?? 'Ekstrakurikuler' }}</span>
                        <span class="text-[11px] text-emerald-700 font-bold">{{ ucfirst($ex->status ?? 'Aktif') }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($passport['sim_projects']->isNotEmpty())
            <div>
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-widest mb-3 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center text-[11px]"><i class="fas fa-microchip"></i></span>
                    <span>Karya Simulator Lab</span>
                </h3>
                <ul class="space-y-2">
                    @foreach($passport['sim_projects'] as $sim)
                    <li class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 flex items-center justify-between">
                        <span class="truncate pr-2">{{ $sim->title }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 text-[10px] uppercase shrink-0">{{ $sim->board_type }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PRINT-ONLY OFFICIAL SIGNATURE & SEAL BLOCK                        --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="hidden print:flex items-end justify-between pt-6 mt-6 border-t-2 border-slate-200">
            <div class="max-w-sm">
                <p class="text-[11px] font-bold text-slate-900 uppercase tracking-wider">Pernyataan Keabsahan Digital</p>
                <p class="text-[10px] text-slate-600 mt-1 leading-relaxed">
                    Dokumen Digital Skill Passport ini diterbitkan dan ditandatangani secara elektronik oleh sistem akademik
                    <strong>PembdaHUB — Yayasan Perguruan PEMBDA Nias</strong>. Pindai QR Code di atas untuk memverifikasi data terbaru secara langsung.
                </p>
            </div>
            <div class="text-center min-w-[200px]">
                <p class="text-[11px] text-slate-600">Gunungsitoli, {{ now()->format('d F Y') }}</p>
                <p class="text-[11px] font-bold text-slate-900 mt-0.5">{{ $student->school->name ?? 'Perguruan PEMBDA Nias' }}</p>
                <div class="my-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-800 text-[10px] font-extrabold uppercase">
                    <i class="fas fa-check-circle"></i> Signed Digitally
                </div>
                <p class="text-[10px] font-mono text-slate-500">{{ $certNumber }}</p>
            </div>
        </div>
    </div>

    {{-- Official Verification Footer --}}
    <div class="px-6 py-4 bg-slate-900 text-slate-300 border-t border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] print:bg-slate-100 print:text-slate-700 print:border-slate-300">
        <span>Diterbitkan secara resmi oleh <strong class="text-white print:text-slate-900">PembdaHUB</strong> &bull; No: <span class="font-mono text-amber-300 print:text-slate-900">{{ $certNumber }}</span></span>
        <span class="font-mono break-all text-slate-400 print:text-slate-600">{{ $verification['public_url'] }}</span>
    </div>
</div>
