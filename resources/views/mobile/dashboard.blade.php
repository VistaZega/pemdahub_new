@extends('mobile.layouts.app')

@section('title', 'Beranda Playful - PembdaHUB Mobile Pro')

@section('content')
<div class="space-y-5 pt-2">
    <!-- Hero Banner Card (Playful 3D Clay Banner) -->
    @php
        $activeRole = session('active_role', $user->role);
        $activeDuty = session('active_duty', 'pengampu');
        $isTeacherRole = in_array($activeRole, ['guru', 'pegawai']);
        $isAdminOrKepsek = in_array($activeRole, ['superadmin', 'ketua_yayasan', 'kepala_sekolah', 'admin_sekolah', 'bendahara']);
        $isParentRole = ($activeRole === 'orang_tua');
        $isStudentRole = ($activeRole === 'siswa');

        $heroBgClass = match($activeRole) {
            'superadmin' => 'clay-orange',
            'ketua_yayasan' => 'clay-purple',
            'kepala_sekolah' => 'clay-purple',
            'admin_sekolah' => 'clay-blue',
            'bendahara' => 'clay-green',
            'orang_tua' => 'clay-pink',
            'guru' => 'clay-blue',
            'pegawai' => 'clay-cyan',
            default => 'clay-blue'
        };

        $roleLabel = match($activeRole) {
            'superadmin' => '👑 SUPER ADMIN',
            'ketua_yayasan' => '🏛️ KETUA YAYASAN',
            'kepala_sekolah' => '🏫 KEPALA SEKOLAH',
            'admin_sekolah' => '⚙️ ADMIN SEKOLAH',
            'bendahara' => '💰 BENDAHARA',
            'orang_tua' => '👨‍👩‍👧 ORANG TUA',
            'guru' => '👨‍🏫 GURU',
            'pegawai' => '💼 PEGAWAI',
            default => '🎓 SISWA'
        };
    @endphp

    <div class="{{ $heroBgClass }} p-4 relative overflow-hidden shadow-lg">
        <div class="flex items-center space-x-3.5 relative z-10">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-2xl object-cover border-2 border-white/80 shadow-md bg-white shrink-0">

            <div class="flex-1 min-w-0">
                <div class="flex items-center flex-wrap gap-1.5 mb-0.5">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/30 text-white text-[9px] font-black tracking-wide uppercase border border-white/40 shadow-xs backdrop-blur-sm shrink-0">
                        {{ $roleLabel }}
                    </span>
                    @if($isTeacherRole && count($availableDuties ?? []) > 1)
                        @php
                            $activeDutyObj = collect($availableDuties)->firstWhere('key', $activeDuty);
                        @endphp
                        @if($activeDutyObj)
                            <span class="px-2 py-0.5 rounded-full bg-black/25 text-amber-200 text-[8px] font-black border border-white/30 truncate max-w-[130px]" title="{{ $activeDutyObj['label'] }}">
                                {{ $activeDutyObj['icon'] }} {{ $activeDutyObj['short_label'] ?? $activeDutyObj['label'] }}
                            </span>
                        @endif
                    @endif
                    @if($student && $student->school)
                        <span class="text-[10px] text-white/90 font-extrabold truncate">{{ $student->school->name }}</span>
                    @elseif($teacher && $teacher->school)
                        <span class="text-[10px] text-white/90 font-extrabold truncate">{{ $teacher->school->name }}</span>
                    @endif
                </div>

                <h2 class="text-base font-black text-white truncate leading-tight tracking-tight">Halo, {{ strtok($user->name, ' ') }}! 🚀</h2>

                @if($isStudentRole && $student)
                    @php
                        $studentClassroom = $classroom ?? $student->currentClassroom()->first();
                        $className = $studentClassroom->name ?? ($studentClassroom->class_name ?? '-');
                        $studentPoints = $user->reputation->total_points ?? ($student->reputation_points ?? 0);
                    @endphp
                    <div class="flex items-center flex-wrap gap-x-2 gap-y-0.5 mt-1 text-[11px] font-extrabold text-blue-100/90 leading-none">
                        <span class="truncate">NISN: {{ $student->nisn ?? $student->nis ?? '-' }}</span>
                        <span class="text-white/60">•</span>
                        <span class="truncate text-white">Kelas: {{ $className }}</span>
                        <span class="text-white/60">•</span>
                        <span class="text-amber-300 font-black"><i class="fa-solid fa-star text-amber-300 text-[10px]"></i> {{ number_format($studentPoints) }} Poin</span>
                    </div>
                @elseif($isParentRole && $student)
                    @php
                        $studentClassroom = $classroom ?? $student->currentClassroom()->first();
                        $className = $studentClassroom->name ?? ($studentClassroom->class_name ?? '-');
                    @endphp
                    <div class="flex items-center flex-wrap gap-x-2 gap-y-0.5 mt-1 text-[11px] font-extrabold text-white leading-none">
                        <span class="truncate">Ananda: <b>{{ $student->full_name }}</b></span>
                        <span class="text-white/60">•</span>
                        <span class="truncate">Kelas: {{ $className }}</span>
                    </div>
                @elseif($teacher)
                    <p class="text-xs text-white/90 mt-0.5 font-bold truncate">
                        NIP: {{ $teacher->nip ?? '-' }} • {{ $teacher->school->name ?? 'Perguruan PEMBDA' }}
                    </p>
                @else
                    <p class="text-xs text-white/90 mt-0.5 font-bold truncate">
                        {{ $user->email }}
                    </p>
                @endif
            </div>
        </div>

        <!-- 🚀 Inline Compact Progress Belajar & Kehadiran (Di Dalam Hero Banner) -->
        @if($isStudentRole || $isParentRole)
        @php
            $progOverall = $studentProgress['overall'] ?? 0;
            $progAttendance = $studentProgress['attendance_rate'] ?? 0;
        @endphp
        <div class="mt-3 pt-2.5 border-t border-white/20 flex items-center justify-between gap-3 text-white relative z-10">
            <div class="flex items-center gap-1.5 shrink-0 text-[10px] font-black">
                <span class="text-amber-300">🚀 Progres:</span>
                <span class="bg-white/20 px-2 py-0.5 rounded-lg border border-white/30 text-[10px] font-black">{{ $progOverall }}%</span>
            </div>
            <div class="flex-1 bg-black/20 rounded-full h-2.5 p-0.5 overflow-hidden border border-white/30">
                <div class="bg-gradient-to-r from-amber-300 via-yellow-300 to-emerald-400 h-full rounded-full transition-all duration-500 shadow-xs" style="width: {{ max(6, $progOverall) }}%"></div>
            </div>
            <div class="text-[10px] font-extrabold text-white shrink-0">
                Hadir: <span class="text-emerald-300 font-black">{{ $progAttendance }}%</span>
            </div>
        </div>
        @elseif($isTeacherRole)
        @php
            $tOverall = $teacherProgress['overall'] ?? 100;
            $tAttendance = $teacherProgress['attendance_rate'] ?? 100;
        @endphp
        <div class="mt-3 pt-2.5 border-t border-white/20 flex items-center justify-between gap-3 text-white relative z-10">
            <div class="flex items-center gap-1.5 shrink-0 text-[10px] font-black">
                <span class="text-amber-300">👨‍🏫 Kinerja:</span>
                <span class="bg-white/20 px-2 py-0.5 rounded-lg border border-white/30 text-[10px] font-black">{{ $tOverall }}%</span>
            </div>
            <div class="flex-1 bg-black/20 rounded-full h-2.5 p-0.5 overflow-hidden border border-white/30">
                <div class="bg-gradient-to-r from-purple-300 via-pink-300 to-amber-300 h-full rounded-full transition-all duration-500 shadow-xs" style="width: {{ max(6, $tOverall) }}%"></div>
            </div>
            <div class="text-[10px] font-extrabold text-white shrink-0">
                Presensi: <span class="text-emerald-300 font-black">{{ $tAttendance }}%</span>
            </div>
        </div>
        @elseif($isAdminOrKepsek)
        <div class="mt-3 pt-2.5 border-t border-white/20 flex items-center justify-between gap-2 text-white relative z-10 text-[10px] font-black">
            <div class="flex items-center gap-1">
                <span>👥 Siswa:</span> <span class="text-amber-300">{{ $managementStats['total_students'] ?? 0 }}</span>
            </div>
            <div class="flex items-center gap-1">
                <span>👨‍🏫 Guru:</span> <span class="text-emerald-300">{{ $managementStats['total_teachers'] ?? 0 }}</span>
            </div>
            <div class="flex items-center gap-1">
                <span>📷 Hadir:</span> <span class="text-cyan-300">{{ $managementStats['students_present_today'] ?? 0 }} Sw / {{ $managementStats['teachers_present_today'] ?? 0 }} Gr</span>
            </div>
        </div>
        @endif
    </div>

    {{-- 🔴 PEMBDATEMU LIVE ALERT (DASHBOARD MOBILE) --}}
    @php
        $activeLiveTemu = null;
        if ($isStudentRole && $student) {
            $activeLiveTemu = \App\Models\LmsCourse::where('meeting_active', true)
                ->where(function($q) use ($student) {
                    $q->whereHas('enrollments', function($eq) use ($student) {
                        $eq->where('student_id', $student->id);
                    })
                    ->orWhereHas('lmsClasses.classroom.students', function($cq) use ($student) {
                        $cq->where('students.id', $student->id);
                    });
                })->first();
        } elseif ($isTeacherRole && $teacher) {
            $activeLiveTemu = \App\Models\LmsCourse::where('meeting_active', true)
                ->where('teacher_id', $teacher->id)
                ->first();
        }
    @endphp

    @if($activeLiveTemu)
    <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-rose-600 via-pink-600 to-rose-700 text-white shadow-lg border-2 border-white/80 space-y-2 relative overflow-hidden animate-pulse">
        <div class="flex items-center justify-between gap-2">
            <span class="px-2.5 py-0.5 rounded-full bg-white text-rose-700 text-[9px] font-black uppercase tracking-wider flex items-center gap-1 shadow-xs">
                <span class="w-2 h-2 rounded-full bg-rose-600 animate-ping"></span> PEMBDATEMU LIVE
            </span>
            <span class="text-[10px] text-pink-100 font-bold bg-white/20 px-2 py-0.5 rounded-full">{{ $activeLiveTemu->code }}</span>
        </div>
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h4 class="text-xs sm:text-sm font-black text-white truncate">{{ $activeLiveTemu->course_name }}</h4>
                <p class="text-[10px] sm:text-[11px] text-pink-100 font-semibold truncate">
                    {{ $isTeacherRole ? 'Sesi kelas tatap muka Anda sedang berlangsung.' : 'Guru Anda sedang membuka tatap muka virtual.' }}
                </p>
            </div>
            <a href="{{ $isTeacherRole ? route('guru.lms.meeting.join', $activeLiveTemu->id) : route('siswa.lms.meeting.join', $activeLiveTemu->id) }}" 
               class="px-3.5 py-2 bg-white text-rose-700 hover:bg-rose-50 rounded-xl font-black text-xs shrink-0 shadow-md active:scale-95 transition flex items-center gap-1.5">
                <i class="fa-solid fa-video text-rose-600"></i>
                <span>Masuk</span>
                <i class="fa-solid fa-arrow-right text-[9px]"></i>
            </a>
        </div>
    </div>
    @endif

    {{-- 🗳️ PEMILIHAN OSIS LIVE ALERT (DASHBOARD MOBILE) --}}
    @php
        $activeOsisMobile = \App\Models\OsisElection::with('school')
            ->where('is_active', true)
            ->whereIn('status', ['voting_open', 'upcoming'])
            ->latest()
            ->first();
        
        $hasVotedMobile = false;
        if ($activeOsisMobile && auth()->check()) {
            $hasVotedMobile = \App\Models\OsisVoter::where('election_id', $activeOsisMobile->id)
                ->where('user_id', auth()->id())
                ->where('has_voted', true)
                ->exists();
        }
    @endphp

    @if($activeOsisMobile)
    <div class="rounded-2xl p-3 border-2 border-slate-900 shadow-md relative overflow-hidden text-white mb-2"
         style="background: linear-gradient(135deg, #090d16 0%, #1e3a8a 60%, #064e3b 100%);">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-lg text-emerald-400 shrink-0">
                    <i class="fa-solid fa-check-to-slot {{ !$hasVotedMobile ? 'animate-bounce' : '' }}"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full {{ $hasVotedMobile ? 'bg-emerald-500/30 text-emerald-300' : 'bg-amber-400 text-slate-950 font-black' }}">
                            {{ $hasVotedMobile ? '✓ SUDAH MEMILIH' : '🗳️ PEMILIHAN OSIS' }}
                        </span>
                    </div>
                    <h4 class="text-xs font-black text-white truncate mt-0.5">
                        {{ $activeOsisMobile->title }}
                    </h4>
                </div>
            </div>

            <a href="{{ route('osis.booth') }}" 
               class="px-3 py-1.5 rounded-xl {{ $hasVotedMobile ? 'bg-white/10 text-white' : 'bg-emerald-500 text-slate-950 font-black' }} text-xs shrink-0 flex items-center gap-1 shadow border border-black/20">
                <span>{{ $hasVotedMobile ? 'Lihat' : 'Coblos' }}</span>
                <i class="fa-solid fa-arrow-right text-[9px]"></i>
            </a>
        </div>
    </div>
    @endif

    {{-- 🌸 PEMBDACIRCLE HERO BANNER (MOBILE EXPERIENCE - 100% PASTEL) --}}
    <a href="{{ route('circle.feed') }}" 
       class="block rounded-3xl p-3.5 border-2 border-pink-200/90 shadow-2xs relative overflow-hidden transition-all duration-300 active:scale-[0.98] group"
       style="background: linear-gradient(135deg, #fdf2f8 0%, #faedcd 35%, #e0f2fe 70%, #dcfce7 100%);">
        <!-- Soft Glow Aura Pastel -->
        <div class="absolute -right-4 -bottom-6 w-32 h-32 bg-pink-200/60 rounded-full blur-xl pointer-events-none"></div>
        <div class="flex items-center justify-between gap-3 relative z-10 text-slate-800">
            <div class="flex items-center gap-3 min-w-0">
                <x-circle-logo size="sm" variant="emblem" />
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full bg-white/90 text-pink-700 border border-pink-200 font-black text-[9px] uppercase tracking-wider shadow-2xs">
                            EDU-SOCIAL ✨
                        </span>
                        <span class="text-[10px] text-pink-700 font-extrabold flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-pink-500 animate-ping"></span> Live Komunitas
                        </span>
                    </div>
                    <h3 class="text-sm font-black text-slate-900 truncate mt-0.5 tracking-tight flex items-center gap-1">
                        <span>Pembda</span><span class="circle-gradient-text ml-0.5">CIRCLE</span>
                    </h3>
                    <p class="text-[10px] font-black tracking-wider text-slate-600 truncate">
                        <span class="text-sky-700">CONNECT</span> • <span class="text-rose-600">CREATE</span> • <span class="text-emerald-700">GROW</span>
                    </p>
                </div>
            </div>
            <div class="shrink-0 flex items-center justify-center w-8 h-8 rounded-2xl bg-white text-pink-600 font-black shadow-xs border border-pink-200 group-hover:translate-x-1 transition-transform">
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </div>
        </div>
    </a>

    <!-- 🕒 Compact Quick Presensi Bar (Guru / Pegawai / Siswa) [v20261208r4] -->
    @php
        $isNotCheckedOut = empty($todayAttendance) || !$todayAttendance->time_out || $todayAttendance->time_out === '00:00:00' || $todayAttendance->time_out === '00:00';
        $isNatalMobileActive = \App\Models\NatalCheckin::isEventActiveForDashboard($user ?? auth()->user());
        $isNatalEventDay = \App\Services\NatalAttendanceService::isActualEventDay();
        $myNatalMobileCheckin = null;
        if ($isNatalMobileActive) {
            if ($isStudentRole && !empty($student)) {
                $myNatalMobileCheckin = \App\Models\NatalCheckin::findForStudent($student->id, null, $isNatalEventDay);
            } elseif ($isTeacherRole && !empty($employee)) {
                $myNatalMobileCheckin = \App\Models\NatalCheckin::findForEmployee($employee->id, null, $isNatalEventDay);
            }
        }
    @endphp

    @if(($isTeacherRole || $isStudentRole) && (!$isNatalMobileActive || !$isNatalEventDay) && (empty($todayAttendance) || $isNotCheckedOut))
    <div class="bg-white rounded-2xl p-2.5 sm:p-3 border-2 border-slate-200/90 shadow-xs flex items-center justify-between gap-2.5 transition-all">
        <!-- Left: Status Icon & Quick Info -->
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 shadow-2xs border
                        {{ empty($todayAttendance) ? 'bg-amber-100 text-amber-700 border-amber-300' : 'bg-emerald-100 text-emerald-700 border-emerald-300' }}">
                <i class="fa-solid {{ empty($todayAttendance) ? 'fa-fingerprint animate-pulse' : 'fa-check-double' }}"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-black text-slate-900 truncate">
                        {{ empty($todayAttendance) ? 'Waktunya Presensi!' : 'Presensi Masuk Tercatat' }}
                    </span>
                    @if(empty($todayAttendance))
                        <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black bg-rose-500 text-white shrink-0 leading-none">Belum</span>
                    @else
                        <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black bg-emerald-600 text-white shrink-0 leading-none">{{ substr($todayAttendance->time_in, 0, 5) }}</span>
                    @endif
                </div>
                <p class="text-[10px] text-slate-500 font-bold truncate">
                    {{ empty($todayAttendance) ? 'Berada di lapangan upacara, selasar, atau teras kelas' : 'Jangan lupa presensi pulang nanti' }}
                </p>
            </div>
        </div>

        <!-- Right: Action Button -->
        <div class="shrink-0 flex items-center gap-1.5">
            <button type="button" 
                    onclick="performMobileGpsScan(this)" 
                    class="px-3 py-1.5 rounded-xl text-xs font-black transition flex items-center gap-1.5 shadow-2xs border-2 active:scale-95
                           {{ empty($todayAttendance) ? 'bg-amber-400 hover:bg-amber-300 text-slate-950 border-amber-500' : 'bg-blue-600 hover:bg-blue-500 text-white border-blue-700' }}">
                <i class="fa-solid {{ empty($todayAttendance) ? 'fa-location-dot' : 'fa-right-from-bracket' }} text-[10px]"></i>
                <span>{{ empty($todayAttendance) ? 'Presensi' : 'Pulang' }}</span>
            </button>
            <a href="{{ $isStudentRole ? route('mobile.absensi.index') : (Route::has('mobile.guru.absensi.saya') ? route('mobile.guru.absensi.saya') : route('mobile.absensi.index')) }}" 
               class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs border border-slate-200 shrink-0 active:scale-95"
               title="Rekap Absensi">
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>
    </div>
    @endif

    @if(($isTeacherRole || $isStudentRole) && $isNatalMobileActive)
    <div class="rounded-2xl p-3 shadow-lg flex items-center justify-between gap-2.5 transition-all"
         style="background: linear-gradient(135deg, #7f1d1d 0%, #991b1b 50%, #14532d 100%); border: 2px solid #f59e0b; color: #ffffff;">
        <div class="flex items-center gap-2.5 min-w-0">
            <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.75rem; background: rgba(254, 240, 138, 0.18); border: 1.5px solid rgba(254, 240, 138, 0.55); display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0;">
                🎄
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-xs font-black truncate" style="color: #ffffff;">
                        {{ $myNatalMobileCheckin ? ($isNatalEventDay ? 'Hadir Natal 2026!' : 'Simulasi Natal') : ($isNatalEventDay ? 'Absensi Perayaan Natal!' : 'Uji Coba Snap Hadir') }}
                    </span>
                    @if(!$isNatalEventDay)
                        <span style="padding: 0.1rem 0.4rem; border-radius: 0.35rem; font-size: 9px; font-weight: 900; background: #fbbf24; color: #1c1917;">Pra-Acara (Non-Absen)</span>
                    @elseif($myNatalMobileCheckin)
                        <span style="padding: 0.1rem 0.4rem; border-radius: 0.35rem; font-size: 9px; font-weight: 900; background: #10b981; color: #ffffff;">Sudah Hadir</span>
                    @else
                        <span style="padding: 0.1rem 0.4rem; border-radius: 0.35rem; font-size: 9px; font-weight: 900; background: #fbbf24; color: #1c1917;">Bebas GPS</span>
                    @endif
                </div>
                <p class="text-[10px] font-bold truncate" style="color: #fef3c7;">
                    {{ $isNatalEventDay ? ($myNatalMobileCheckin ? 'Buka & bagikan Kartu Ucapan Natalmu ke WA/IG/FB/TikTok' : 'Foto Snap Hadir + Ucapan + Grup + Doorprize!') : 'Simulasi sebelum hari-H TIDAK dicatat ke absensi utama PembdaHUB.' }}
                </p>
            </div>
        </div>
        <div class="shrink-0 flex items-center gap-1.5">
            <a href="{{ route('natal.index', ['tab' => $myNatalMobileCheckin ? 'kartu' : 'studio']) }}"
               style="padding: 0.45rem 0.85rem; border-radius: 0.75rem; background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); color: #1c1917; font-size: 11px; font-weight: 900; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 3px 10px rgba(0,0,0,0.25);">
                <i class="fa-solid {{ $myNatalMobileCheckin ? 'fa-gift' : 'fa-camera-retro' }}"></i>
                <span>{{ $myNatalMobileCheckin ? 'Kartu' : 'Snap Hadir' }}</span>
            </a>
        </div>
    </div>
    @endif

    {{-- 🌸 Top Stories & Komunitas Bar: Kilas & Squad PembdaCIRCLE --}}
    <div class="bg-white/90 backdrop-blur-md p-3 rounded-2xl border-2 border-pink-200/80 shadow-xs space-y-2">
        <div class="flex items-center justify-between px-0.5">
            <h3 class="text-[11px] font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <span class="relative flex h-2.5 w-2.5">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-pink-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-pink-500"></span>
                </span>
                <span>Kilas & Komunitas Circle</span>
            </h3>
            <a href="{{ route('circle.feed') }}" class="text-[10px] font-black text-pink-600 hover:text-pink-700 flex items-center gap-1">
                <span>Buka Circle</span> <i class="fa-solid fa-chevron-right text-[8px]"></i>
            </a>
        </div>

        <div class="flex items-center gap-3 overflow-x-auto pb-1 pt-1 px-0.5 no-scrollbar scroll-smooth">
            <!-- Beranda / FYP Circle Bubble -->
            <a href="{{ route('circle.feed') }}" class="flex flex-col items-center gap-1.5 shrink-0 group">
                <div class="w-14 h-14 rounded-2xl p-[2.5px] pastel-story-ring shadow-md group-hover:scale-105 transition-all duration-300 relative">
                    <div class="w-full h-full rounded-[13px] bg-gradient-to-tr from-pink-600 via-rose-500 to-amber-400 flex items-center justify-center text-2xl text-white shadow-inner border border-white/40">
                        ✨
                    </div>
                    <span class="absolute -top-1 -right-1 flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500 border border-white"></span>
                    </span>
                </div>
                <span class="text-[10px] font-black text-slate-800 tracking-tight max-w-[68px] truncate text-center">Feed FYP</span>
            </a>

            <!-- Kilas / Stories 24 Jam Aktif -->
            @if(isset($circleStories) && $circleStories->isNotEmpty())
                @foreach($circleStories as $story)
                    @php
                        $storyUser = $story->user;
                        $storyName = $storyUser?->circleProfile?->nickname ?? explode(' ', $storyUser?->name ?? 'Warga')[0];
                        $storyMedia = $story->media?->first();
                        $storyAvatar = $storyMedia && $storyMedia->media_type === 'image'
                            ? $storyMedia->thumbnail_url
                            : ($storyUser?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($storyName) . '&background=ec4899&color=fff&bold=true');
                    @endphp
                    <a href="{{ route('circle.feed', ['post' => $story->id]) }}" class="flex flex-col items-center gap-1.5 shrink-0 group relative">
                        <div class="w-14 h-14 rounded-full p-[2.5px] pastel-story-ring shadow-md group-hover:scale-105 transition-all duration-300">
                            <div class="w-full h-full rounded-full p-0.5 bg-white overflow-hidden">
                                <img src="{{ $storyAvatar }}" alt="{{ $storyName }}"
                                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($storyName) }}&background=ec4899&color=fff&bold=true';"
                                     class="w-full h-full rounded-full object-cover">
                            </div>
                        </div>
                        <span class="absolute top-0 right-0 px-1 py-0.2 rounded-full bg-pink-600 text-white text-[7px] font-black border border-white shadow-2xs">KILAS</span>
                        <span class="text-[10px] font-black text-slate-800 tracking-tight max-w-[68px] truncate text-center">{{ $storyName }}</span>
                    </a>
                @endforeach
            @endif

            <!-- Komunitas & Squad PembdaCIRCLE -->
            @if(isset($circleCommunities) && $circleCommunities->isNotEmpty())
                @foreach($circleCommunities as $comm)
                    @php
                        $commMeta = \App\Models\CircleCommunity::TYPES[$comm->type ?? 'squad'] ?? \App\Models\CircleCommunity::TYPES['squad'];
                        $commIcon = $comm->icon ?: ($commMeta['icon'] ?? '🌟');
                        $ringColor = match($comm->type ?? '') {
                            'class' => 'from-sky-400 via-blue-500 to-indigo-500',
                            'sanggar' => 'from-pink-500 via-rose-500 to-amber-400',
                            'extracurricular' => 'from-amber-400 via-orange-500 to-rose-500',
                            'vocation' => 'from-purple-500 via-fuchsia-500 to-indigo-500',
                            'teachers' => 'from-teal-400 via-emerald-500 to-sky-500',
                            default => 'from-pink-400 via-purple-500 to-sky-400'
                        };
                    @endphp
                    <a href="{{ route('circle.feed', ['community' => $comm->slug]) }}" class="flex flex-col items-center gap-1.5 shrink-0 group relative">
                        <div class="w-14 h-14 rounded-2xl p-0.5 bg-gradient-to-tr {{ $ringColor }} shadow-md group-hover:scale-105 transition-all duration-300">
                            <div class="w-full h-full rounded-[14px] bg-white flex items-center justify-center text-2xl text-slate-800 font-black border border-slate-100 shadow-inner">
                                {{ $commIcon }}
                            </div>
                        </div>
                        <span class="text-[10px] font-black text-slate-800 tracking-tight max-w-[68px] truncate text-center">{{ $comm->name }}</span>
                    </a>
                @endforeach
            @endif
        </div>
    </div>

    <!-- 💼 Workspace Duty Switcher Bar (Khusus Guru / Pegawai dengan Multi-Tugas) -->
    @if($isTeacherRole && count($availableDuties ?? []) > 1)
    <div class="space-y-2">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-briefcase text-purple-600"></i> Fokus Tugas & Jabatan
            </h3>
            <span class="text-[10px] font-black text-purple-600">Tap untuk Ganti Konteks</span>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar scroll-smooth">
            @foreach($availableDuties as $dutyItem)
                @php $isActiveDuty = ($activeDuty === $dutyItem['key']); @endphp
                <form action="{{ route('mobile.switch-duty') }}" method="POST" class="inline shrink-0">
                    @csrf
                    <input type="hidden" name="duty" value="{{ $dutyItem['key'] }}">
                    <button type="submit" 
                            class="px-3.5 py-2 rounded-2xl text-xs font-black transition flex items-center gap-1.5 border-2 shadow-xs active:scale-95
                                   {{ $isActiveDuty ? 'bg-purple-600 text-white border-purple-700 shadow-purple-500/20' : 'bg-white text-slate-700 border-slate-200 hover:bg-purple-50 hover:border-purple-300' }}">
                        <span>{{ $dutyItem['icon'] }}</span>
                        <span>{{ $dutyItem['short_label'] ?? $dutyItem['label'] }}</span>
                        @if($isActiveDuty)
                            <i class="fa-solid fa-circle-check text-[11px] text-amber-300"></i>
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Quick Access Grid (Compact Circular Icons) -->
    <div>
        <div class="flex items-center justify-between mb-2.5 px-1">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Modul PembdaHUB</h3>
            <span class="text-[10px] font-black text-blue-600">Pintasan Ringkas</span>
        </div>
        
        @php 
            $siswaSchoolType = strtoupper($student?->school?->type ?? '');
            $siswaGradeLevel = $student?->currentClassroom()?->first()?->grade_level ?? $student?->grade_level;
            $isKelasXII = ($siswaGradeLevel == 12);
            $showPkl = ($siswaSchoolType === 'SMK' && $isKelasXII);
            $showFinalProject = (in_array($siswaSchoolType, ['SMA', 'SMK']) && $isKelasXII);
        @endphp

        <!-- GRID 1: SISWA -->
        @if($isStudentRole)
        <div class="grid grid-cols-4 sm:grid-cols-5 gap-y-3.5 gap-x-2">
            <!-- PembdaCIRCLE -->
            <a href="{{ route('circle.feed') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 relative group-hover:scale-110 transition">
                    <span class="absolute -top-0.5 -right-0.5 px-1 rounded-full bg-rose-500 text-white text-[7px] font-black animate-pulse shadow-sm">LIVE</span>
                    ✨
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Circle</span>
            </a>

            <!-- Jadwal -->
            <a href="{{ route('mobile.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📅
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal</span>
            </a>

            <!-- Nilai -->
            <a href="{{ route('mobile.nilai') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📈
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Nilai</span>
            </a>

            <!-- SPP -->
            <a href="{{ route('mobile.tagihan') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    💳
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">SPP</span>
            </a>

            <!-- CBT -->
            <a href="{{ route('mobile.cbt') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    💻
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">CBT</span>
            </a>

            <!-- LMS -->
            <a href="{{ route('mobile.lms.index') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📚
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">LMS</span>
            </a>

            <!-- Arena Interaktif PembdaCIRCLE -->
            <a href="{{ route('circle.feed', ['tab' => 'interactive']) }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-amber-400 via-yellow-300 to-amber-400 flex items-center justify-center text-xl text-slate-900 shadow-md border-2 border-white/80 relative group-hover:scale-110 transition">
                    <span class="absolute -top-1 -right-1 px-1 rounded-full bg-rose-500 text-white text-[7px] font-black animate-pulse shadow-xs">+15</span>
                    🎮
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Arena</span>
            </a>

            <!-- Absensi -->
            <a href="{{ route('mobile.absensi.index') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📷
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Absensi</span>
            </a>

            {{-- PKL (Khusus Siswa SMK Kelas XII) --}}
            @if($showPkl)
            <a href="{{ route('mobile.pkl') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    💼
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">PKL</span>
            </a>
            @endif

            {{-- Project/Penelitian Akhir (SMA / SMK Kelas XII) --}}
            @if($showFinalProject)
            <a href="{{ route('mobile.final-project') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-red flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    🎓
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">{{ $siswaSchoolType === 'SMK' ? 'Projek' : 'Penelitian' }}</span>
            </a>
            @endif

            <!-- DNA 360° -->
            <a href="{{ route('mobile.dna') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition relative">
                    <span class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-gradient-to-r from-fuchsia-600 to-indigo-600 text-white text-[7px] font-black shadow-xs">360°</span>
                    🧬
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">DNA 360°</span>
            </a>

            <!-- Ekskul -->
            <a href="{{ route('mobile.ekskul') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    🎨
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Ekskul</span>
            </a>

            <!-- Fame -->
            <a href="{{ route('mobile.hall-of-fame') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    👑
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Fame</span>
            </a>
        </div>

        <!-- GRID 2: ORANG TUA -->
        @elseif($isParentRole)
        <div class="grid grid-cols-4 sm:grid-cols-5 gap-y-3.5 gap-x-2">
            <!-- PembdaCIRCLE (Orang Tua) -->
            <a href="{{ route('circle.feed') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 relative group-hover:scale-110 transition">
                    ✨
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Circle</span>
            </a>

            <!-- Nilai Ananda -->
            <a href="{{ route('mobile.nilai') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📈
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Rapor Ananda</span>
            </a>

            <!-- Tagihan SPP -->
            <a href="{{ route('mobile.tagihan') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    💳
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Tagihan SPP</span>
            </a>

            <!-- Jadwal Belajar -->
            <a href="{{ route('mobile.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📅
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal Ananda</span>
            </a>

            <!-- Catatan Karakter -->
            <a href="{{ route('mobile.catatan') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📋
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Catatan Sikap</span>
            </a>

            <!-- LMS Modul -->
            <a href="{{ route('mobile.lms.index') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    📚
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Modul Belajar</span>
            </a>

            <!-- DNA 360 -->
            <a href="{{ route('mobile.dna') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    🧬
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">DNA Ananda</span>
            </a>

            <!-- Fame -->
            <a href="{{ route('mobile.hall-of-fame') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                    👑
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Prestasi</span>
            </a>
        </div>

        <!-- GRID 3: GURU & PEGAWAI (Disesuaikan berdasarkan activeDuty) -->
        @else
        <div class="grid grid-cols-4 sm:grid-cols-5 gap-y-3.5 gap-x-2">
            <!-- PembdaCIRCLE (Always available) -->
            <a href="{{ route('circle.feed') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 relative group-hover:scale-110 transition">
                    <span class="absolute -top-0.5 -right-0.5 px-1 rounded-full bg-rose-500 text-white text-[7px] font-black animate-pulse shadow-sm">LIVE</span>
                    ✨
                </div>
                <span class="text-[10px] font-black text-slate-800 text-center leading-none">Circle</span>
            </a>

            {{-- 1. DUTY: WALI KELAS --}}
            @if($activeDuty === 'wali_kelas')
                <!-- Kelas Binaan -->
                <a href="{{ route('mobile.guru.kelas') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🏫
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Siswa Binaan</span>
                </a>

                <!-- Rapor & Nilai Kelas -->
                <a href="{{ route('mobile.guru.raport') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📊
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Rapor Kelas</span>
                </a>

                <!-- Catatan Siswa -->
                <a href="{{ route('mobile.guru.catatan-siswa') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📝
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Catatan Siswa</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

                <!-- Jadwal Mengajar -->
                <a href="{{ route('mobile.guru.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📅
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal</span>
                </a>

                <!-- DNA Kelas -->
                <a href="{{ route('mobile.guru.dna') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🧬
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">DNA Siswa</span>
                </a>

                <!-- Edit Data Siswa (Wali Kelas Only) -->
                <a href="{{ route('admin.students.index') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        ✏️
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Edit Siswa</span>
                </a>

            {{-- 2. DUTY: BK & PKS PIKET --}}
            @elseif($activeDuty === 'bk_pks')
                <!-- Catatan Pelanggaran & Pembinaan -->
                <a href="{{ route('mobile.guru.catatan-siswa') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🛡️
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Pembinaan</span>
                </a>

                <!-- Prestasi & Poin Karakter -->
                <a href="{{ route('mobile.guru.catatan-siswa') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🏆
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Prestasi</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

                <!-- DNA 360 Siswa -->
                <a href="{{ route('mobile.guru.dna') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🧬
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">DNA 360°</span>
                </a>

                <!-- Data Kelas -->
                <a href="{{ route('mobile.guru.kelas') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🏫
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Data Kelas</span>
                </a>

            {{-- 3. DUTY: PANITIA PKL --}}
            @elseif($activeDuty === 'panitia_pkl')
                <!-- Panitia PKL Master Hub -->
                <a href="{{ route('mobile.panitia.pkl') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🏭
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Kelola PKL</span>
                </a>

                <!-- Monitoring Kunjungan Guru -->
                <a href="{{ route('mobile.guru.pkl.monitoring') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📍
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Monitoring DUDI</span>
                </a>

                <!-- Logbook Bimbingan -->
                <a href="{{ route('mobile.guru.pkl') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📋
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Logbook Siswa</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

            {{-- 4. DUTY: PANITIA PROYEK / TA --}}
            @elseif($activeDuty === 'panitia_proyek')
                <!-- Panitia Final Project Hub -->
                <a href="{{ route('mobile.panitia.final-project') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🚀
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Proposal TA</span>
                </a>

                <!-- Bimbingan TA -->
                <a href="{{ route('mobile.guru.final-projects.bimbingan') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📝
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Bimbingan</span>
                </a>

                <!-- Ujian / Sidang TA -->
                <a href="{{ route('mobile.guru.final-projects.ujian') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        ⚖️
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Sidang Ujian</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

            {{-- 5. DUTY: PEMBIMBING PKL --}}
            @elseif($activeDuty === 'pembimbing_pkl')
                <!-- Logbook Bimbingan PKL -->
                <a href="{{ route('mobile.guru.pkl') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        💼
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Siswa PKL</span>
                </a>

                <!-- Monitoring DUDI -->
                <a href="{{ route('mobile.guru.pkl.monitoring') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📍
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Kunjungan DUDI</span>
                </a>

                <!-- Jadwal Mengajar -->
                <a href="{{ route('mobile.guru.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📅
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

            {{-- 6. DUTY: PEMBIMBING / PENGUJI PROYEK TA --}}
            @elseif($activeDuty === 'pembimbing_proyek')
                <!-- Bimbingan TA -->
                <a href="{{ route('mobile.guru.final-projects.bimbingan') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📝
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Bimbingan TA</span>
                </a>

                <!-- Penguji Sidang -->
                <a href="{{ route('mobile.guru.final-projects.ujian') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        ⚖️
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Sidang Penguji</span>
                </a>

                <!-- Jadwal Mengajar -->
                <a href="{{ route('mobile.guru.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📅
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

            {{-- 7. DUTY: PEMBINA EKSKUL --}}
            @elseif($activeDuty === 'pembina_ekskul')
                <!-- Kelola Ekskul -->
                <a href="{{ route('mobile.guru.ekskul') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🎨
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Ekskul Saya</span>
                </a>

                <!-- Presensi Mandiri -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

                <!-- Hall of Fame -->
                <a href="{{ route('mobile.hall-of-fame') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        👑
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Prestasi</span>
                </a>

            {{-- 8. DUTY / ROLE: PEGAWAI / STAF NON-GURU --}}
            @elseif($activeDuty === 'pegawai' || $activeRole === 'pegawai')
                <!-- Presensi Mandiri Pegawai -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

                <!-- Surat Edaran & Pengumuman -->
                <a href="{{ route('mobile.guru.edaran') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📄
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Surat Edaran</span>
                </a>

                <!-- Hall of Fame / Prestasi -->
                <a href="{{ route('mobile.hall-of-fame') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        👑
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Prestasi</span>
                </a>

                <!-- PembdaCIRCLE -->
                <a href="{{ route('circle.feed') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        ✨
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">PembdaCIRCLE</span>
                </a>

                <!-- Profil Pegawai -->
                <a href="{{ route('mobile.profile') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        👤
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Profil</span>
                </a>

            {{-- 9. DEFAULT: GURU PENGAMPU / KBM --}}
            @else
                <!-- Jadwal Mengajar -->
                <a href="{{ route('mobile.guru.jadwal') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        👨‍🏫
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Jadwal</span>
                </a>

                <!-- Input Absensi KBM -->
                <a href="{{ route('mobile.guru.absensi.input') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📋
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Absensi KBM</span>
                </a>

                <!-- Presensi Mandiri Guru -->
                <a href="{{ route('mobile.guru.absensi.saya') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-cyan flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📌
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Presensi Saya</span>
                </a>

                <!-- Input Nilai & Tugas -->
                <a href="{{ route('mobile.guru.tugas') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-yellow flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📝
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Nilai & Tugas</span>
                </a>

                <!-- LMS Modul -->
                <a href="{{ route('mobile.lms.index') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-blue flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📚
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">LMS Guru</span>
                </a>

                <!-- Kelas Guru -->
                <a href="{{ route('mobile.guru.kelas') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🏫
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Kelas</span>
                </a>

                <!-- CBT Ujian -->
                <a href="{{ route('mobile.guru.cbt') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-pink flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        💻
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">CBT</span>
                </a>

                <!-- Catatan Siswa -->
                <a href="{{ route('mobile.guru.catatan-siswa') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-green flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        📜
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Catatan</span>
                </a>

                <!-- Arena Interaktif PembdaCIRCLE -->
                <a href="{{ route('circle.feed', ['tab' => 'interactive']) }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-amber-400 via-yellow-300 to-amber-400 flex items-center justify-center text-xl text-slate-900 shadow-md border-2 border-white/80 group-hover:scale-110 transition">
                        🎮
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Arena</span>
                </a>

                <!-- Ekskul -->
                <a href="{{ route('mobile.guru.ekskul') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-orange flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition">
                        🎨
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">Ekskul</span>
                </a>

                <!-- DNA 360° -->
                <a href="{{ route('mobile.guru.dna') }}" class="flex flex-col items-center gap-1 group transition active:scale-95">
                    <div class="w-12 h-12 rounded-full clay-purple flex items-center justify-center text-xl text-white shadow-md border-2 border-white/60 group-hover:scale-110 transition relative">
                        <span class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-gradient-to-r from-fuchsia-600 to-indigo-600 text-white text-[7px] font-black shadow-xs">360°</span>
                        🧬
                    </div>
                    <span class="text-[10px] font-black text-slate-800 text-center leading-none">DNA 360°</span>
                </a>
            @endif
        </div>
        @endif
    </div>

    <!-- 🧬 DNA Potensi Belajar & Minat Karier 360° Siswa (Mobile Widget) -->
    @if($activeRole === 'siswa' && isset($dnaAnalysis) && $dnaAnalysis)
    <div class="bg-gradient-to-br from-slate-900 via-indigo-950 to-purple-950 p-4.5 rounded-2xl shadow-lg border-2 border-slate-700 text-white relative overflow-hidden space-y-3">
        <div class="absolute -right-8 -top-8 w-36 h-36 bg-fuchsia-500/20 rounded-full blur-xl pointer-events-none"></div>
        <div class="relative z-10 flex items-start justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl overflow-hidden border border-white/30 shadow-md bg-slate-800 shrink-0">
                    <img src="{{ $student->photo_url }}" alt="{{ $student->full_name }}" class="w-full h-full object-cover">
                </div>
                <div>
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="px-2 py-0.5 rounded-full bg-gradient-to-r {{ $dnaAnalysis['archetype']['color'] }} text-white text-[8px] font-black uppercase tracking-wider shadow-xs">
                            <i class="fas {{ $dnaAnalysis['archetype']['badge_icon'] }}"></i> {{ $dnaAnalysis['archetype']['title'] }}
                        </span>
                        <span class="text-[9px] font-bold text-slate-300 bg-white/10 px-1.5 py-0.5 rounded-full">
                            {{ $dnaAnalysis['confidence_score'] }}%
                        </span>
                    </div>
                    <h3 class="text-xs font-black text-white leading-tight">DNA Akademik 360°</h3>
                </div>
            </div>
            <a href="{{ route('mobile.dna') }}" class="px-3 py-1.5 bg-gradient-to-r from-fuchsia-500 to-indigo-500 hover:from-fuchsia-600 hover:to-indigo-600 text-white text-[10px] font-black rounded-xl shadow-sm transition active:scale-95 flex items-center gap-1">
                <span>Detail</span> <i class="fa-solid fa-chevron-right text-[8px]"></i>
            </a>
        </div>

        <p class="text-[11px] text-slate-200 leading-snug font-medium italic">
            "{{ $dnaAnalysis['archetype']['tagline'] }}"
        </p>

        <!-- 6 Dimensi Grid Ringkas -->
        <div class="grid grid-cols-3 gap-1.5 text-[9px] pt-1">
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Logika:</span> <b class="text-blue-300">{{ $dnaAnalysis['scores']['logic'] }}</b>
            </div>
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Bahasa:</span> <b class="text-emerald-300">{{ $dnaAnalysis['scores']['communication'] }}</b>
            </div>
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Vokasi:</span> <b class="text-indigo-300">{{ $dnaAnalysis['scores']['technical'] }}</b>
            </div>
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Sosial:</span> <b class="text-amber-300">{{ $dnaAnalysis['scores']['social'] }}</b>
            </div>
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Kreatif:</span> <b class="text-purple-300">{{ $dnaAnalysis['scores']['creative'] }}</b>
            </div>
            <div class="bg-white/10 rounded-lg p-1.5 text-center border border-white/10">
                <span class="text-slate-300">Disiplin:</span> <b class="text-rose-300">{{ $dnaAnalysis['scores']['discipline'] }}</b>
            </div>
        </div>
    </div>
    @endif



    {{-- 🗳️ Poling Interaktif PembdaCIRCLE --}}
    @if(isset($activeCirclePollPost) && $activeCirclePollPost && $activeCirclePollPost->poll)
    @php
        $circlePoll = $activeCirclePollPost->poll;
        $totalVotes = $circlePoll->totalVotes();
        $userVotedOptionId = $circlePoll->hasVoted(Auth::id(), request()->ip());
        $pollAuthorName = $activeCirclePollPost->user?->circleProfile?->nickname ?? ($activeCirclePollPost->user?->name ?? 'PembdaHUB');
    @endphp
    <div x-data="{
            votedOptionId: {{ $userVotedOptionId ? (int) $userVotedOptionId : 'null' }},
            totalVotes: {{ (int) $totalVotes }},
            isVoting: false,
            options: {{ Js::from($circlePoll->options->map(fn($o) => [
                'id' => $o->id,
                'option_text' => $o->option_text,
                'votes_count' => $o->votes_count,
                'percentage' => $o->percentage(),
                'is_selected' => $userVotedOptionId == $o->id,
            ])) }},
            async vote(optId) {
                if (this.votedOptionId || this.isVoting) return;
                this.isVoting = true;
                try {
                    const res = await fetch('{{ route('circle.poll.vote') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            circle_poll_id: {{ $circlePoll->id }},
                            circle_poll_option_id: optId
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.status === 'success') {
                        this.votedOptionId = data.voted_option_id;
                        this.totalVotes = data.total_votes;
                        this.options = data.options;
                    } else {
                        Swal.fire({ icon: 'info', title: 'Informasi', text: data.message || 'Gagal mencatat suara.', confirmButtonColor: '#ec4899' });
                    }
                } catch (e) {
                    console.error(e);
                } finally {
                    this.isVoting = false;
                }
            }
         }"
         class="clay-purple p-4.5 space-y-3 relative overflow-hidden shadow-lg border-2 border-purple-300" id="dashboard-poll-card">
        <div class="flex items-center justify-between">
            <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[9px] font-black uppercase tracking-wider border border-white/30">
                🗳️ Jajak Pendapat PembdaCIRCLE
            </span>
            <span class="text-[10px] font-extrabold text-purple-100">
                <i class="fa-solid fa-users text-amber-300 mr-1"></i><span x-text="totalVotes">{{ $totalVotes }}</span> Suara
            </span>
        </div>

        <div>
            <h4 class="text-xs font-black text-white leading-snug">{{ $circlePoll->question }}</h4>
            <p class="text-[10px] text-purple-100/90 font-bold mt-0.5 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                <span>Oleh: {{ $pollAuthorName }}</span>
            </p>
        </div>

        <div class="space-y-1.5 pt-1">
            <template x-for="opt in options" :key="opt.id">
                <div>
                    <template x-if="!votedOptionId">
                        <button type="button" @click="vote(opt.id)" :disabled="isVoting"
                                class="w-full text-left p-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[11px] font-bold text-white flex items-center justify-between transition active:scale-98">
                            <span class="truncate pr-2" x-text="opt.option_text"></span>
                            <i class="fa-solid fa-chevron-right text-[9px] text-amber-300 shrink-0"></i>
                        </button>
                    </template>

                    <template x-if="votedOptionId">
                        <div class="p-2.5 rounded-xl bg-white/10 border cursor-default relative overflow-hidden"
                             :class="opt.is_selected ? 'border-amber-300 ring-1 ring-amber-300' : 'border-white/20'">
                            <div class="absolute left-0 top-0 bottom-0 bg-white/25 transition-all duration-500 rounded-xl" :style="'width: ' + opt.percentage + '%'"></div>
                            <div class="flex items-center justify-between relative z-10 text-[11px] font-bold text-white">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <template x-if="opt.is_selected">
                                        <i class="fa-solid fa-circle-check text-amber-300 text-xs shrink-0"></i>
                                    </template>
                                    <span class="truncate" x-text="opt.option_text"></span>
                                </div>
                                <span class="text-[10px] font-black text-amber-300 ml-2 shrink-0" x-text="opt.percentage + '% (' + opt.votes_count + ')'"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between pt-1">
            <span class="text-[10px] font-bold text-purple-100" x-text="votedOptionId ? '✓ Suara Anda sudah tercatat' : 'Ketuk pilihan untuk memilih'"></span>
            <a href="{{ route('circle.feed', ['post' => $activeCirclePollPost->id]) }}" class="text-[10px] font-extrabold text-amber-200 hover:underline">
                Lihat di Circle <i class="fa-solid fa-arrow-right text-[8px]"></i>
            </a>
        </div>

        <!-- 📲 Download App Promo Bar -->
        <div class="pt-2.5 mt-1 border-t border-white/20 flex items-center justify-between gap-2">
            <div class="text-[10px] font-bold text-purple-100 flex items-center gap-1.5 min-w-0">
                <span class="text-sm">📱</span>
                <span class="truncate">Ajak Warga PEMBDA Lain Install PembdaHUB di HP!</span>
            </div>
            <a href="{{ route('app.download') }}" target="_blank" class="px-3 py-1.5 bg-white text-purple-900 font-black text-[10px] rounded-xl shadow-sm hover:bg-purple-50 transition shrink-0 flex items-center gap-1 active:scale-95">
                <i class="fa-solid fa-download text-purple-600"></i>
                <span>Download App</span>
            </a>
        </div>
    </div>
    @else
    <!-- 📲 Compact Download App Promo Bar -->
    <div class="rounded-2xl p-3 bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white shadow-md border-2 border-white/60 flex items-center justify-between gap-2.5">
        <div class="text-[10px] font-bold text-white flex items-center gap-2 min-w-0">
            <span class="text-base shrink-0">📱</span>
            <span class="truncate">Ajak Warga PEMBDA Lain Install PembdaHUB di HP!</span>
        </div>
        <a href="{{ route('app.download') }}" target="_blank" class="px-3 py-1.5 bg-white text-purple-900 font-black text-[10px] rounded-xl shadow-sm hover:bg-purple-50 transition shrink-0 flex items-center gap-1 active:scale-95">
            <i class="fa-solid fa-download text-purple-600"></i>
            <span>Download App</span>
        </a>
    </div>
    @endif

    {{-- 🌸 PembdaCIRCLE Live Feed & Media Widget (Terbaru, Populer, Galeri Media) --}}
    <div x-data="{ circleTab: 'terbaru' }">
        <div class="flex items-center justify-between mb-2.5 px-1">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                ✨ PembdaCIRCLE Live & Media
            </h3>
            <a href="{{ route('circle.feed') }}" class="text-[11px] font-black text-pink-600 hover:text-pink-700">
                Buka Feed <i class="fa-solid fa-arrow-right text-[9px]"></i>
            </a>
        </div>

        <!-- Tab Pills (Terbaru vs Populer vs Galeri Media) -->
        <div class="grid grid-cols-3 gap-1.5 p-1.5 bg-pink-100/70 rounded-2xl border-2 border-pink-200 mb-3">
            <button type="button" @click="circleTab = 'terbaru'"
                    :class="circleTab === 'terbaru' ? 'bg-pink-600 text-white border-2 border-slate-900 shadow-sm font-black' : 'text-slate-700 font-extrabold hover:text-slate-950'"
                    class="py-2 px-1.5 rounded-xl text-[10px] transition flex items-center justify-center gap-1">
                ✨ Terbaru
            </button>
            <button type="button" @click="circleTab = 'populer'"
                    :class="circleTab === 'populer' ? 'bg-rose-600 text-white border-2 border-slate-900 shadow-sm font-black' : 'text-slate-700 font-extrabold hover:text-slate-950'"
                    class="py-2 px-1.5 rounded-xl text-[10px] transition flex items-center justify-center gap-1">
                🔥 Populer
            </button>
            <button type="button" @click="circleTab = 'galeri'"
                    :class="circleTab === 'galeri' ? 'bg-purple-600 text-white border-2 border-slate-900 shadow-sm font-black' : 'text-slate-700 font-extrabold hover:text-slate-950'"
                    class="py-2 px-1.5 rounded-xl text-[10px] transition flex items-center justify-center gap-1">
                📸 Galeri
            </button>
        </div>

        <!-- TAB 1: POSTINGAN TERBARU -->
        <div x-show="circleTab === 'terbaru'" x-transition class="space-y-3">
            @forelse($recentCirclePosts ?? [] as $post)
                @include('mobile.partials.circle_feed_card', ['post' => $post, 'isPopular' => false])
            @empty
                <div class="clay-card p-6 text-center text-slate-500 text-xs font-bold space-y-2">
                    <p>Belum ada postingan terbaru di PembdaCIRCLE.</p>
                    <a href="{{ route('circle.feed') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-pink-600 text-white text-[11px] font-black">
                        ✨ Buat Postingan Pertama
                    </a>
                </div>
            @endforelse
        </div>

        <!-- TAB 2: POSTINGAN POPULER / MENYALA -->
        <div x-show="circleTab === 'populer'" x-transition class="space-y-3" style="display: none;">
            @forelse($popularCirclePosts ?? [] as $post)
                @include('mobile.partials.circle_feed_card', ['post' => $post, 'isPopular' => true])
            @empty
                <div class="clay-card p-6 text-center text-slate-500 text-xs font-bold">
                    Belum ada postingan populer di PembdaCIRCLE.
                </div>
            @endforelse
        </div>

        <!-- TAB 3: GALERI MEDIA FOTO & VIDEO -->
        <div x-show="circleTab === 'galeri'" x-transition style="display: none;">
            @if(isset($mediaCirclePosts) && $mediaCirclePosts->isNotEmpty())
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach($mediaCirclePosts as $mPost)
                        @php
                            $firstMedia = $mPost->media->whereIn('media_type', ['image', 'video'])->first();
                            $mAuthor = $mPost->user?->circleProfile?->nickname ?? explode(' ', $mPost->user?->name ?? 'Warga')[0];
                            $mUrl = route('circle.feed', array_filter(['post' => $mPost->id, 'community' => $mPost->community?->slug]));
                            $mTotal = $mPost->media->count();
                        @endphp
                        @if($firstMedia)
                            <a href="{{ $mUrl }}" class="group relative rounded-2xl overflow-hidden bg-slate-900 border-2 border-white shadow-md aspect-square block active:scale-95 transition">
                                @if($firstMedia->media_type === 'image')
                                    <img src="{{ $firstMedia->thumbnail_url }}" alt="{{ $mPost->title ?? $mAuthor }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                @else
                                    <video src="{{ $firstMedia->url }}" preload="metadata" muted playsinline class="w-full h-full object-cover opacity-85"></video>
                                    <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-pink-600/90 text-white flex items-center justify-center shadow-md border border-white">
                                        <i class="fa-solid fa-play text-xs ml-0.5"></i>
                                    </span>
                                @endif

                                @if($mTotal > 1)
                                    <span class="absolute top-2 right-2 px-1.5 py-0.5 rounded-md bg-black/70 text-white text-[9px] font-black backdrop-blur-xs">
                                        📸 {{ $mTotal }}
                                    </span>
                                @elseif($firstMedia->media_type === 'video')
                                    <span class="absolute top-2 right-2 px-1.5 py-0.5 rounded-md bg-black/70 text-white text-[9px] font-black">
                                        🎬
                                    </span>
                                @endif

                                <div class="absolute inset-x-0 bottom-0 p-2 bg-gradient-to-t from-black/90 via-black/55 to-transparent text-white">
                                    <div class="text-[10px] font-black truncate">{{ $mPost->title ?: ($mPost->content ? Str::limit(strip_tags($mPost->content), 32) : $mAuthor) }}</div>
                                    <div class="flex items-center justify-between text-[9px] text-pink-200 font-bold mt-0.5">
                                        <span class="truncate">{{ $mAuthor }}</span>
                                        <span class="shrink-0">🔥 {{ $mPost->likes_count ?? 0 }}</span>
                                    </div>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="clay-card p-6 text-center text-slate-500 text-xs font-bold">
                    Belum ada foto atau video yang dibagikan di PembdaCIRCLE.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function performMobileGpsScan(btnElement) {
        if (!navigator.geolocation) {
            Swal.fire({
                icon: 'error',
                title: 'GPS Tidak Didukung',
                text: 'Perangkat atau browser Anda tidak mendukung fitur lokasi (GPS). Gunakan browser Chrome atau izinkan akses lokasi.',
                confirmButtonColor: '#2563eb',
            });
            return;
        }

        const origHtml = btnElement ? btnElement.innerHTML : '';
        if (btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Mengambil Lokasi GPS...';
        }

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                let deviceId = localStorage.getItem('pembdahub_device_id');
                if (!deviceId) {
                    deviceId = 'dev_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
                    localStorage.setItem('pembdahub_device_id', deviceId);
                }

                if (btnElement) {
                    btnElement.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memverifikasi Presensi...';
                }

                fetch('{{ route('mobile.absensi.scan') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng,
                        device_id: deviceId
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (btnElement) {
                        btnElement.disabled = false;
                        btnElement.innerHTML = origHtml;
                    }

                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Presensi Berhasil! 🎉',
                            html: `<p class="font-bold text-slate-800">${data.message}</p><p class="text-xs text-slate-500 mt-2">Data kehadiran Anda telah tercatat.</p>`,
                            timer: 3500,
                            timerProgressBar: true,
                            showConfirmButton: true,
                            confirmButtonText: 'Tutup',
                            confirmButtonColor: '#059669',
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Presensi Belum Berhasil ⚠️',
                            html: `<div class="text-left text-xs text-slate-700 leading-relaxed font-medium bg-slate-50 p-3 rounded-xl border border-slate-200 mt-2">${(data.message || 'Terjadi kendala saat memverifikasi lokasi.').replace(/\n/g, '<br>')}</div>`,
                            confirmButtonColor: '#e11d48',
                            confirmButtonText: 'Saya Mengerti'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    if (btnElement) {
                        btnElement.disabled = false;
                        btnElement.innerHTML = origHtml;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gangguan Jaringan',
                        text: 'Gagal terhubung ke server. Pastikan koneksi internet aktif dan stabil.',
                        confirmButtonColor: '#e11d48',
                    });
                });
            },
            function (err) {
                if (btnElement) {
                    btnElement.disabled = false;
                    btnElement.innerHTML = origHtml;
                }
                let errText = 'Gagal mengakses lokasi GPS. Pastikan GPS aktif dan berada di lapangan upacara, selasar, atau di teras kelas.<br><br>💡 <em>Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                if (err.code === 1) {
                    errText = 'Izin lokasi ditolak. Harap izinkan akses lokasi (GPS) pada browser/aplikasi Anda.<br><br>💡 <em>Silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                } else if (err.code === 2) {
                    errText = 'Posisi GPS tidak dapat ditentukan. Pastikan Anda berada di lapangan upacara, selasar, atau di teras kelas.<br><br>💡 <em>Kalau tetap tidak berhasil setelah sesuai dengan petunjuk ini, maka silakan absen via Scan RFID / QR Code atau Manual melalui Wali Kelas.</em>';
                } else if (err.code === 3) {
                    errText = 'Waktu permintaan lokasi habis (timeout). Silakan coba lagi di lapangan upacara, selasar, atau teras kelas, atau absen via Scan RFID / QR Code / Manual melalui Wali Kelas.';
                }
                Swal.fire({
                    icon: 'warning',
                    title: 'Akses Lokasi Diperlukan',
                    html: `<div class="text-left text-xs text-slate-700 leading-relaxed font-medium bg-amber-50 p-3 rounded-xl border border-amber-200 mt-2">${errText}</div>`,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Saya Mengerti'
                });
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    }

    function toggleDashboardCircleReaction(postId, btn) {
        fetch('{{ route('circle.react') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                circle_post_id: postId,
                reaction_type: 'lit'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data && data.status) {
                const countSpan = btn.querySelector('.reaction-count');
                if (countSpan && typeof data.likes_count !== 'undefined') {
                    countSpan.textContent = data.likes_count;
                }
                if (data.status === 'removed') {
                    btn.classList.add('bg-slate-100', 'text-slate-600', 'font-bold');
                    btn.classList.remove('bg-orange-50', 'text-orange-700', 'border', 'border-orange-300', 'font-black');
                } else {
                    btn.classList.remove('bg-slate-100', 'text-slate-600', 'font-bold');
                    btn.classList.add('bg-orange-50', 'text-orange-700', 'border', 'border-orange-300', 'font-black');
                }
            }
        })
        .catch(err => console.error(err));
    }
</script>
@endpush
