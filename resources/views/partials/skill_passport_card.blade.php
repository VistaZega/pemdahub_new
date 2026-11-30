@php
    $student = $passport['student'];
    $summary = $passport['summary'];
    $verification = $passport['verification'];
@endphp

<div class="bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden print:shadow-none print:border-slate-300">
    {{-- Top Official Banner --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-6 md:p-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                <img src="{{ $student->photo_url }}"
                     alt="{{ $student->full_name }}"
                     class="w-20 h-20 md:w-24 md:h-24 rounded-2xl object-cover border-2 border-amber-400/80 shadow-md bg-slate-800 shrink-0">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-2">
                        <i class="fas fa-shield-alt"></i>
                        <span>Terverifikasi Resmi • PembdaHUB</span>
                    </div>
                    <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white">{{ $student->full_name }}</h2>
                    <p class="text-slate-300 text-xs md:text-sm font-medium mt-1">
                        {{ $student->school->name ?? 'Perguruan PEMBDA Nias' }}
                        @if($student->major)
                            &bull; {{ $student->major->name }}
                        @endif
                    </p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-xs text-slate-300">
                        <span><strong class="text-amber-300">Kelas:</strong> {{ $passport['classroom_name'] }}</span>
                        @if($student->nis)
                            <span><strong class="text-amber-300">NIS:</strong> {{ $student->nis }}</span>
                        @endif
                        @if($student->nisn)
                            <span><strong class="text-amber-300">NISN:</strong> {{ $student->nisn }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- QR Code Verification Block --}}
            <div class="flex sm:flex-row md:flex-col items-center gap-3 bg-white text-slate-900 p-3 rounded-2xl shadow-md shrink-0 self-start md:self-center">
                <img src="{{ $verification['qr_image_url'] }}"
                     alt="QR Verifikasi Portofolio {{ $student->full_name }}"
                     class="w-24 h-24 rounded-lg border border-slate-200">
                <div class="text-left md:text-center">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Scan Verifikasi</p>
                    <p class="text-[10px] text-slate-500 font-mono">ID: #{{ $student->id }}-{{ strtoupper(substr($verification['token'], 0, 6)) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Summary Counters --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 p-5 md:p-6 bg-slate-50 border-b border-slate-200">
        <div class="bg-white rounded-2xl p-4 border border-slate-200">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Sertifikat LMS</p>
            <p class="text-2xl font-black text-indigo-700 mt-1">{{ $summary['certificates_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Prestasi Juara</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $summary['achievements_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Karya & Proyek</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['projects_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pengalaman PKL</p>
            <p class="text-2xl font-black text-violet-700 mt-1">{{ $summary['pkl_count'] }}</p>
        </div>
    </div>

    <div class="p-6 md:p-8 space-y-8">
        {{-- Skill & Competency Tags --}}
        @if($passport['skill_tags']->isNotEmpty())
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-tags text-indigo-600"></i> Kompetensi & Bidang Minat
            </h3>
            <div class="flex flex-wrap gap-2">
                @foreach($passport['skill_tags'] as $tag)
                    <span class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-bold">
                        {{ $tag }}
                    </span>
                @endforeach
            </div>
        </div>
        @endif

        {{-- 1. Project Akhir / Penelitian Ilmiah --}}
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-project-diagram text-emerald-600"></i> Project Akhir / Penelitian Ilmiah
            </h3>
            @if($passport['final_projects']->isNotEmpty())
                <div class="grid grid-cols-1 gap-3">
                    @foreach($passport['final_projects'] as $proj)
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-bold uppercase">
                                {{ $proj->type === 'penelitian_ilmiah' ? 'Penelitian Ilmiah' : 'Project Akhir Kejuruan' }}
                            </span>
                            <span class="text-xs font-bold text-slate-600">
                                Tahap: {{ strtoupper($proj->current_stage ?? $proj->status ?? 'Aktif') }}
                                @if($proj->grade) &bull; Nilai: <strong class="text-emerald-700">{{ $proj->grade }}</strong> @endif
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm md:text-base">{{ $proj->title }}</h4>
                        @if($proj->abstract)
                            <p class="text-xs text-slate-700 mt-1.5 leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($proj->abstract), 240) }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 italic">Belum ada data Project Akhir / Penelitian Ilmiah yang tercatat.</p>
            @endif
        </div>

        {{-- 2. Pengalaman Industri / PKL DUDI --}}
        @if($passport['pkl_placements']->isNotEmpty())
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-briefcase text-violet-600"></i> Pengalaman Praktik Kerja Lapangan (PKL / DUDI)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($passport['pkl_placements'] as $pkl)
                <div class="p-4 rounded-2xl border border-slate-200 bg-white">
                    <h4 class="font-bold text-slate-900 text-sm">{{ $pkl->dudi->name ?? $pkl->company_name ?? 'Mitra Industri' }}</h4>
                    @if($pkl->dudi->address ?? $pkl->company_address)
                        <p class="text-xs text-slate-600 mt-0.5">{{ $pkl->dudi->address ?? $pkl->company_address }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap gap-2 text-[11px] text-slate-700">
                        @if($pkl->start_date)
                            <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">
                                {{ $pkl->start_date->format('d M Y') }} – {{ $pkl->end_date ? $pkl->end_date->format('d M Y') : 'Sekarang' }}
                            </span>
                        @endif
                        <span class="px-2 py-0.5 rounded bg-violet-100 text-violet-800 font-bold">
                            {{ $pkl->approved_logs_count ?? 0 }} Logbook Terverifikasi
                        </span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- 3. Sertifikat Kompetensi LMS --}}
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-certificate text-indigo-600"></i> Sertifikat Kompetensi LMS
            </h3>
            @if($passport['certificates']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($passport['certificates'] as $cert)
                    <div class="p-4 rounded-2xl border border-slate-200 bg-white flex items-start justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-slate-900 text-sm">{{ $cert->title ?: ($cert->course->course_name ?? 'Sertifikat LMS') }}</h4>
                            <p class="text-xs text-slate-600 mt-0.5">Kode: <span class="font-mono font-bold text-indigo-700">{{ $cert->certificate_code }}</span></p>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Terbit: {{ $cert->issued_at ? $cert->issued_at->format('d M Y') : '-' }}
                            </p>
                        </div>
                        @if($cert->final_score)
                        <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-extrabold shrink-0">
                            Skor {{ number_format($cert->final_score, 0) }}
                        </span>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 italic">Belum ada sertifikat LMS yang diklaim.</p>
            @endif
        </div>

        {{-- 4. Prestasi & Penghargaan Terverifikasi --}}
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                <i class="fas fa-trophy text-amber-500"></i> Prestasi & Penghargaan Terverifikasi
            </h3>
            @if($passport['achievements']->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($passport['achievements'] as $ach)
                    <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/40">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-extrabold uppercase">
                                {{ $ach->level ?? 'Prestasi' }} {{ $ach->rank ? '• ' . $ach->rank : '' }}
                            </span>
                            <span class="text-[11px] text-slate-500">
                                {{ $ach->achievement_date ? $ach->achievement_date->format('d M Y') : '' }}
                            </span>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm">{{ $ach->title }}</h4>
                        @if($ach->description)
                            <p class="text-xs text-slate-700 mt-1">{{ \Illuminate\Support\Str::limit($ach->description, 140) }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 italic">Belum ada prestasi terverifikasi yang tercatat.</p>
            @endif
        </div>

        {{-- 5. Ekstrakurikuler & Simulator Lab --}}
        @if($passport['extracurriculars']->isNotEmpty() || $passport['sim_projects']->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @if($passport['extracurriculars']->isNotEmpty())
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="fas fa-users text-cyan-600"></i> Ekstrakurikuler & Organisasi
                </h3>
                <ul class="space-y-2">
                    @foreach($passport['extracurriculars'] as $ex)
                    <li class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 flex items-center justify-between">
                        <span>{{ $ex->extracurricular->name ?? 'Ekstrakurikuler' }}</span>
                        <span class="text-[11px] text-slate-500 font-semibold">{{ ucfirst($ex->status ?? 'Aktif') }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if($passport['sim_projects']->isNotEmpty())
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                    <i class="fas fa-microchip text-rose-600"></i> Karya Simulator Lab
                </h3>
                <ul class="space-y-2">
                    @foreach($passport['sim_projects'] as $sim)
                    <li class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 flex items-center justify-between">
                        <span class="truncate pr-2">{{ $sim->title }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] uppercase shrink-0">{{ $sim->board_type }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif
    </div>

    {{-- Official Verification Footer --}}
    <div class="px-6 py-4 bg-slate-100 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-600">
        <span>Dokumen portofolio ini diterbitkan secara otomatis dari data resmi <strong>PembdaHUB</strong>.</span>
        <span class="font-mono break-all">{{ $verification['public_url'] }}</span>
    </div>
</div>
