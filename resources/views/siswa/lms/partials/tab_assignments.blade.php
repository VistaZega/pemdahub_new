    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: ASSIGNMENTS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'assignments'" class="space-y-4 tab-content">
        @forelse($course->assignments as $assignment)
        @php
            $sub = $submissionMap[$assignment->id] ?? null;
            $myGroup = $studentGroupMap[$assignment->id] ?? null;
            $isGroupWork = $assignment->isGroupAssignment();
            $isLeader = $myGroup && $myGroup->isLeader($student->id);
            $hasModule = (bool)$assignment->module;
            $qModColor = $hasModule ? ($assignment->module->color ?? 'purple') : 'purple';
            $qColorClasses = \App\Models\LmsCourse::getColorClasses($qModColor);
            $hasModule = false; // Force light theme for nested elements
        @endphp
        <div class="rounded-2xl shadow-sm border p-5 hover:shadow-md transition-all bg-white border-l-4 {{ $isGroupWork ? 'border-purple-600' : str_replace('200', '500', $qColorClasses['border'] ?? 'border-blue-500') }} text-gray-800 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 opacity-[0.03] rounded-bl-full {{ $isGroupWork ? 'bg-purple-600' : ($qColorClasses['bg'] ?? 'bg-blue-600') }}"></div>
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-start gap-4 flex-1 min-w-0">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center flex-shrink-0 border {{ $isGroupWork ? 'bg-gradient-to-br from-purple-50 to-purple-100 text-purple-600 border-purple-200 shadow-md' : 'bg-gradient-to-br from-emerald-50 to-emerald-100 text-emerald-600 border-emerald-100 shadow-md' }}">
                        <i class="fas {{ $isGroupWork ? 'fa-users' : 'fa-tasks' }} text-2xl"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <h4 class="font-extrabold text-xl leading-tight {{ $hasModule ? 'text-white' : 'text-gray-900' }}">{{ $assignment->title }}</h4>
                            @if($isGroupWork)
                            <span class="bg-purple-100 text-purple-800 text-[10px] font-extrabold px-3 py-1 rounded-full border border-purple-300 uppercase tracking-widest shadow-sm flex items-center gap-1">
                                <i class="fas fa-users text-xs"></i> TUGAS KELOMPOK
                            </span>
                            @endif
                            @if($assignment->allow_resubmit)
                            <span class="bg-blue-50 text-blue-700 text-[10px] font-extrabold px-3 py-1 rounded-full border border-blue-200 uppercase tracking-widest shadow-sm">REVISI OK</span>
                            @endif
                        </div>
                        {{-- Status Pipeline --}}
                        @php
                            $pipelineStep = 0;
                            if($sub && $sub->status !== 'draft') $pipelineStep = 1;
                            if($sub && $sub->status === 'graded') $pipelineStep = 2;
                        @endphp
                        <div class="flex items-center gap-0 my-3">
                            {{-- Step 1: Belum Dikumpulkan --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 0 ? ($pipelineStep === 0 ? 'bg-amber-500 text-white ring-4 ring-amber-100' : 'bg-emerald-500 text-white') : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep > 0)<i class="fas fa-check text-[10px]"></i>@else<span>1</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 0 ? ($hasModule ? 'text-amber-300' : 'text-amber-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Belum</span>
                            </div>
                            <div class="w-8 sm:w-12 h-1 {{ $pipelineStep >= 1 ? ($hasModule ? 'bg-white/40' : 'bg-emerald-400') : ($hasModule ? 'bg-white/10' : 'bg-gray-200') }} mx-2 rounded-full"></div>
                            {{-- Step 2: Dikumpulkan --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 1 ? ($pipelineStep === 1 ? 'bg-blue-500 text-white ring-4 ring-blue-100' : 'bg-emerald-500 text-white') : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep > 1)<i class="fas fa-check text-[10px]"></i>@else<span>2</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 1 ? ($hasModule ? 'text-blue-300' : 'text-blue-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Dikumpulkan</span>
                            </div>
                            <div class="w-8 sm:w-12 h-1 {{ $pipelineStep >= 2 ? ($hasModule ? 'bg-white/40' : 'bg-emerald-400') : ($hasModule ? 'bg-white/10' : 'bg-gray-200') }} mx-2 rounded-full"></div>
                            {{-- Step 3: Dinilai --}}
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-extrabold shadow-sm {{ $pipelineStep >= 2 ? 'bg-emerald-500 text-white ring-4 ring-emerald-100' : 'bg-gray-200 text-gray-400' }}">
                                    @if($pipelineStep >= 2)<i class="fas fa-check text-[10px]"></i>@else<span>3</span>@endif
                                </div>
                                <span class="text-[11px] font-extrabold uppercase tracking-wide ml-2 {{ $pipelineStep === 2 ? ($hasModule ? 'text-emerald-300' : 'text-emerald-600') : ($hasModule ? 'text-white/60' : 'text-gray-400') }} hidden sm:inline">Dinilai</span>
                            </div>
                        </div>

                        {{-- Group Assignment Info Card --}}
                        @if($isGroupWork)
                            @if($myGroup)
                            <div class="p-4 rounded-2xl border-2 border-purple-200 bg-purple-50/80 mb-4 space-y-2">
                                <div class="flex items-center justify-between flex-wrap gap-2">
                                    <div class="flex items-center gap-2 font-black text-purple-900 text-sm">
                                        <i class="fas fa-users text-purple-600"></i>
                                        <span>{{ $myGroup->name }}</span>
                                        @if($isLeader)
                                        <span class="bg-amber-400 text-black text-[10px] px-2.5 py-0.5 rounded-full border border-black uppercase tracking-wider font-extrabold shadow-xs">👑 Anda Ketua Kelompok</span>
                                        @else
                                        <span class="bg-purple-200 text-purple-800 text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider font-extrabold">Anggota</span>
                                        @endif
                                    </div>
                                    <div class="text-xs font-bold text-gray-600">
                                        Ketua Kelompok: <strong class="text-gray-900">{{ $myGroup->leader?->user?->name ?? $myGroup->leader?->full_name ?? 'Belum Ditunjuk' }}</strong>
                                    </div>
                                </div>
                                @if(!empty($myGroup->theme))
                                <div class="text-xs font-bold text-purple-950 bg-white/90 border border-purple-200 rounded-xl px-3 py-1.5 flex items-center gap-2">
                                    <i class="fas fa-lightbulb text-amber-500 shrink-0"></i>
                                    <span><strong class="text-purple-700 uppercase text-[10px]">Tema / Proyek:</strong> {{ $myGroup->theme }}</span>
                                </div>
                                @endif
                                <div class="text-xs text-gray-700 font-medium">
                                    <span class="font-bold text-purple-900">Daftar Anggota Kelompok:</span>
                                    <span class="text-gray-600">{{ $myGroup->members->pluck('user.name')->filter()->implode(', ') ?: ($myGroup->members->pluck('full_name')->filter()->implode(', ') ?: '—') }}</span>
                                </div>
                            </div>
                            @else
                            <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 text-amber-900 mb-4 text-xs font-bold flex items-center gap-2">
                                <i class="fas fa-info-circle text-amber-600 text-lg flex-shrink-0"></i>
                                <span>Tugas ini diset sebagai Tugas Kelompok, namun Anda belum dimasukkan ke dalam kelompok oleh Guru. Anda tetap dapat mengumpulkan tugas mandiri melalui form di bawah.</span>
                            </div>
                            @endif
                        @endif

                        @if($assignment->description)
                            <div class="text-sm font-bold mt-2 mb-4 p-3 rounded-xl border-l-4 shadow-sm {{ $hasModule ? 'bg-white/10 border-white/20 text-white/90' : 'bg-gray-50 border-emerald-300 text-gray-800' }}">{!! balanceHtmlTags($assignment->description) !!}</div>
                        @endif

                        @if($assignment->file_path)
                            @php
                                $ext = strtolower(pathinfo($assignment->file_path, PATHINFO_EXTENSION));
                                $isPdf = $ext === 'pdf';
                                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif']);
                                $fileUrl = Storage::disk('public')->url($assignment->file_path);
                            @endphp
                            
                            @if($isPdf)
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4 mt-2" style="height: 500px;">
                                    <iframe src="{{ $fileUrl }}" class="w-full h-full" frameborder="0"></iframe>
                                </div>
                            @elseif($isImg)
                                <div class="w-full max-h-[450px] rounded-2xl overflow-hidden shadow-md border border-gray-200 bg-slate-900 flex items-center justify-center p-2 mb-4 mt-2">
                                    <img src="{{ $fileUrl }}" class="max-h-[420px] object-contain rounded-xl cursor-pointer hover:scale-102 transition-transform" onclick="window.open('{{ $fileUrl }}', '_blank')" alt="Lampiran Soal">
                                </div>
                            @endif

                            <div class="p-4 rounded-xl border {{ $hasModule ? 'border-white/20 bg-white/10' : 'border-blue-100 bg-blue-50/30' }} flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 mt-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl {{ $isPdf ? 'bg-red-500' : ($isImg ? 'bg-indigo-500' : 'bg-blue-500') }} text-white flex items-center justify-center shadow-md flex-shrink-0">
                                        <i class="fas {{ $isPdf ? 'fa-file-pdf' : ($isImg ? 'fa-image' : 'fa-file-alt') }} text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-sm {{ $hasModule ? 'text-white' : 'text-gray-800' }}">File Lampiran Soal / Instruksi Guru</p>
                                        <p class="text-[10px] font-medium {{ $hasModule ? 'text-white/60' : 'text-gray-500' }}">Format: {{ strtoupper($ext) }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <a href="{{ $fileUrl }}" target="_blank" class="flex-1 sm:flex-none justify-center px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-external-link-alt"></i> Buka Penuh
                                    </a>
                                </div>
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-3 text-[11px] font-extrabold uppercase tracking-widest">
                            @if($assignment->deadline)
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? ($assignment->isOverdue() ? 'bg-rose-500/20 text-white border-rose-500/30' : 'bg-white/15 text-white border-white/10') : ($assignment->isOverdue() ? 'bg-rose-50 text-rose-600 border-rose-200' : 'bg-white text-gray-600 border-gray-200') }}">
                                <i class="fas fa-clock text-sm"></i>
                                DEADLINE: {{ $assignment->deadline->format('d M Y H:i') }}
                                @if($assignment->isOverdue()) <span class="animate-pulse text-rose-500 ml-1">(TELAT)</span> @endif
                            </span>
                            @endif
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-white text-gray-600 border-gray-200' }}"><i class="fas fa-star text-sm {{ $hasModule ? 'text-yellow-200' : 'text-amber-500' }}"></i> SKOR MAKS: {{ $assignment->max_score }}</span>
                            <span class="flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 shadow-sm {{ $hasModule ? 'bg-white/15 text-white border-white/10' : 'bg-white text-gray-600 border-gray-200' }}"><i class="fas fa-hashtag text-sm text-blue-500"></i> {{ $assignment->getAssignmentTypeLabel() }}</span>
                        </div>
                    </div>
                </div>
                @if($sub && ($sub->status === 'graded' || $sub->score !== null))
                <div class="text-center ml-4 flex-shrink-0 bg-emerald-50 rounded-2xl p-4 border-2 border-emerald-100 shadow-sm">
                    <div class="text-3xl font-extrabold leading-none text-emerald-600">{{ $sub->score }}</div>
                    <div class="text-[11px] font-extrabold mt-1.5 uppercase tracking-widest text-emerald-800/80">{{ $isGroupWork ? 'NILAI KELOMPOK' : 'NILAI ANDA' }}</div>
                </div>
                @elseif($sub && $sub->status !== 'draft')
                <span class="px-4 py-2 rounded-xl text-xs font-extrabold border-2 uppercase tracking-widest ml-4 flex-shrink-0 shadow-sm bg-blue-50 text-blue-700 border-blue-200">{{ $sub->getStatusLabel() }}</span>
                @endif
            </div>

            @if($sub && $sub->feedback)
            <div class="border rounded-xl p-3 mb-3 text-sm flex items-start gap-2 {{ $hasModule ? 'bg-white/15 border-white/20 text-white' : 'bg-emerald-50 border-emerald-200 text-gray-800' }}">
                <i class="fas fa-comment-dots mt-0.5 {{ $hasModule ? 'text-yellow-200' : 'text-emerald-500' }}"></i>
                <div><strong class="{{ $hasModule ? 'text-white font-bold' : 'text-emerald-700' }}">Feedback:</strong> {{ $sub->feedback }}</div>
            </div>
            @endif

            @if($sub && $sub->teacher_notes)
            <div class="border rounded-xl p-3 mb-3 text-sm flex items-start gap-2 {{ $hasModule ? 'bg-white/15 border-white/20 text-white' : 'bg-blue-50 border-blue-200 text-gray-800' }}">
                <i class="fas fa-sticky-note mt-0.5 {{ $hasModule ? 'text-yellow-200' : 'text-blue-500' }}"></i>
                <div><strong class="{{ $hasModule ? 'text-white font-bold' : 'text-blue-700' }}">Catatan Guru:</strong> {{ $sub->teacher_notes }}</div>
            </div>
            @endif

            @if($sub && ($sub->submission_text || count($sub->file_list) > 0))
            <div class="border border-gray-100 bg-gray-50 rounded-xl p-4 mb-3">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2 flex items-center justify-between">
                    <span><i class="fas fa-paperclip"></i> {{ $isGroupWork ? 'Jawaban / Berkas Tugas Kelompok' : 'Jawaban / Tugas Anda' }}</span>
                    @if($isGroupWork && $sub->student)
                    <span class="text-[10px] font-semibold text-purple-700">(Dikumpulkan oleh: {{ $sub->student->user->name ?? $sub->student->full_name }})</span>
                    @endif
                </p>
                @if($sub->submission_text)
                <div class="bg-white border border-gray-200 rounded-lg p-3 text-sm text-gray-700 whitespace-pre-wrap mb-3">{!! $sub->submission_text !!}</div>
                @endif
                @if(count($sub->file_list) > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($sub->file_list as $fIndex => $fPath)
                        @php $isImg = \App\Models\LmsSubmission::isImagePath($fPath); @endphp
                        <div class="bg-white border border-gray-200 rounded-xl p-2 flex flex-col items-center justify-between text-center shadow-2xs group relative">
                            @if($isImg)
                                <div class="w-full h-24 rounded-lg overflow-hidden bg-slate-900 mb-1.5 flex items-center justify-center">
                                    <img src="{{ Storage::disk('public')->url($fPath) }}" class="max-h-full max-w-full object-contain cursor-pointer hover:scale-105 transition-transform" onclick="window.open('{{ Storage::disk('public')->url($fPath) }}', '_blank')" alt="Foto Berkas {{ $fIndex + 1 }}">
                                </div>
                                <span class="text-[11px] font-bold text-gray-700 truncate w-full">Foto {{ $fIndex + 1 }}</span>
                            @else
                                <div class="w-full h-24 rounded-lg bg-rose-50 flex items-center justify-center mb-1.5 border border-rose-100">
                                    <i class="fas fa-file-pdf text-3xl text-rose-600"></i>
                                </div>
                                <span class="text-[11px] font-bold text-rose-700 truncate w-full">Dokumen PDF</span>
                            @endif
                            <a href="{{ Storage::disk('public')->url($fPath) }}" target="_blank" class="mt-1 text-[10px] font-extrabold text-blue-600 hover:underline flex items-center gap-1">
                                <i class="fas fa-external-link-alt"></i> Buka / Lihat
                            </a>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
            @endif

            @php
                $canSubmit = false;
                $canRevise = false;
                if ($isGroupWork) {
                    if ($myGroup) {
                        $canSubmit = !$sub || $sub->status === 'draft';
                        $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                    } else {
                        // Fallback jika belum dimasukkan ke kelompok: tetap buka form agar siswa tidak terhambat
                        $canSubmit = !$sub || $sub->status === 'draft';
                        $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                    }
                } else {
                    $canSubmit = !$sub || $sub->status === 'draft';
                    $canRevise = $sub && ($sub->status === 'revision_requested' || ($sub->status === 'graded' && $assignment->allow_resubmit && $assignment->canResubmit($sub->student_id ?? null)));
                }
            @endphp

            {{-- Group Member Notice (If group work) --}}
            @if($isGroupWork && $myGroup)
                @if($sub && $sub->status !== 'draft')
                <div class="p-4 rounded-2xl border-2 border-emerald-200 bg-emerald-50/70 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-200 text-emerald-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-check-circle text-sm"></i>
                    </div>
                    <div class="text-xs text-emerald-900">
                        <p class="font-extrabold">Tugas Kelompok Telah Terkumpul</p>
                        <p class="font-medium text-emerald-800 mt-0.5">
                            Tugas kelompok ini <strong class="text-emerald-700">sudah dikumpulkan</strong> oleh <strong class="text-gray-900">{{ $sub->student?->user?->name ?? $sub->student?->full_name ?? 'Anggota Kelompok' }}</strong>. Nilai dan feedback dari guru akan otomatis masuk ke seluruh anggota kelompok.
                        </p>
                    </div>
                </div>
                @else
                <div class="p-4 rounded-2xl border-2 border-purple-200 bg-purple-50/60 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-purple-200 text-purple-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-info text-xs"></i>
                    </div>
                    <div class="text-xs text-purple-900">
                        <p class="font-extrabold">Informasi Pengumpulkan Tugas Kelompok ({{ $myGroup->name }}{{ !empty($myGroup->theme) ? ' — ' . $myGroup->theme : '' }})</p>
                        <p class="font-medium text-purple-800 mt-0.5">
                            Pengumpulkan tugas dapat dilakukan oleh Ketua Kelompok (<strong class="text-gray-900">{{ $myGroup->leader?->user?->name ?? $myGroup->leader?->full_name ?? 'Ketua' }}</strong>) atau anggota kelompok manapun yang mewakili. Cukup 1 siswa yang mengunggah tugas untuk seluruh kelompok.
                        </p>
                    </div>
                </div>
                @endif
            @elseif($isGroupWork && !$myGroup)
                <div class="p-4 rounded-2xl border-2 border-amber-300 bg-amber-50 mb-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-amber-200 text-amber-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-users-slash text-xs"></i>
                    </div>
                    <div class="text-xs text-amber-900">
                        <p class="font-extrabold">Pemberitahuan Tugas Kelompok</p>
                        <p class="font-medium text-amber-800 mt-0.5">
                            Guru belum membagi Anda ke dalam kelompok tugas. Anda tetap dapat mengumpulkan berkas tugas secara mandiri melalui form di bawah ini.
                        </p>
                    </div>
                </div>
            @endif

            @if($canSubmit || $canRevise)
            <details class="group/submit" open>
                <summary class="cursor-pointer text-base font-extrabold flex items-center gap-2 transition-colors {{ $hasModule ? 'text-white hover:text-white/80' : 'text-blue-600 hover:text-blue-700' }}">
                    <i class="fas fa-upload text-sm"></i> {{ $canRevise ? 'Kirim Revisi Tugas' : ($isGroupWork ? ($myGroup ? 'Kumpulkan Tugas Kelompok (Mewakili ' . $myGroup->name . ')' : 'Kumpulkan Tugas Mandiri') : 'Kumpulkan Tugas Sekarang') }}
                    @if($canRevise && $assignment->max_resubmissions)
                    <span class="text-xs font-normal {{ $hasModule ? 'text-white/70' : 'text-gray-400' }}">(Percobaan {{ ($sub->attempt_number ?? 1) + 1 }} dari {{ $assignment->max_resubmissions + 1 }})</span>
                    @endif
                    <i class="fas fa-chevron-down text-xs ml-auto group-open/submit:rotate-180 transition-transform {{ $hasModule ? 'text-white/60' : 'text-gray-300' }}"></i>
                </summary>
                <form action="{{ route('siswa.lms.assignments.submit', $assignment->id) }}" method="POST" enctype="multipart/form-data" onsubmit="return handleLmsAssignmentSubmit(this)" class="mt-4 p-5 rounded-2xl space-y-4 border-2 shadow-sm {{ $hasModule ? 'bg-white/15 border-white/10 text-white' : 'bg-blue-50 border-blue-100 text-gray-800' }}">
                    @csrf
                    @if($isGroupWork && $myGroup)
                    <div class="p-3.5 rounded-xl text-xs font-bold bg-purple-100/80 border border-purple-300 text-purple-900 flex items-center gap-2">
                        <i class="fas fa-users text-purple-700 text-base flex-shrink-0"></i>
                        <span>Anda mengunggah tugas mewakili <strong>{{ $myGroup->name }}</strong>{{ !empty($myGroup->theme) ? ' (' . $myGroup->theme . ')' : '' }} ({{ $myGroup->members->count() }} Anggota). Berkas jawaban dan nilai akan otomatis terhubung ke seluruh anggota.</span>
                    </div>
                    @elseif($isGroupWork && !$myGroup)
                    <div class="p-3.5 rounded-xl text-xs font-bold bg-amber-100/80 border border-amber-300 text-amber-900 flex items-center gap-2">
                        <i class="fas fa-info-circle text-amber-700 text-base flex-shrink-0"></i>
                        <span>Mode Tugas Kelompok: Anda belum dimasukkan ke kelompok oleh Guru. Tugas ini akan dikumpulkan dan dinilai atas nama Anda.</span>
                    </div>
                    @endif
                    @php
                        $aType = $assignment->assignment_type ?? 'file_text';
                    @endphp
                    <div class="p-3.5 rounded-xl text-xs font-bold flex items-center gap-2 border shadow-sm {{ $hasModule ? 'bg-white/10 border-white/20 text-white' : 'bg-white border-blue-200 text-blue-900' }}">
                        <i class="fas fa-info-circle text-base text-amber-400"></i>
                        <span>Ketentuan Pengumpulan: 
                            @if($aType === 'file')
                                <strong class="underline decoration-indigo-400 font-black">Wajib Unggah PDF / Foto Lembar Jawaban</strong>
                            @elseif($aType === 'text')
                                <strong class="underline decoration-rose-400">Wajib Mengisi Teks Jawaban</strong>
                            @elseif($aType === 'link')
                                <strong class="underline decoration-rose-400">Wajib Memasukkan Link URL / Teks</strong>
                            @else
                                <strong class="underline decoration-indigo-400 font-black">Wajib Unggah PDF/Foto DAN Mengisi Teks Jawaban</strong>
                            @endif
                            <span class="block mt-1 font-bold opacity-90">Format berkas yang diterima: <strong>{{ $assignment->allowedFormatsLabel() }}</strong></span>
                        </span>
                    </div>

                    @if(in_array($aType, ['text', 'file_text']))
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            Teks Jawaban @if(in_array($aType, ['text', 'file_text'])) <span class="text-rose-500 font-extrabold">* (Wajib)</span> @endif
                        </label>
                        <textarea name="submission_text" rows="4" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-base focus:ring-4 focus:ring-blue-500/20 outline-none text-gray-800 math-support" placeholder="Ketik jawaban Anda di sini..." {{ in_array($aType, ['text', 'file_text']) ? 'required' : '' }}></textarea>
                    </div>
                    @endif

                    @if(isset($mySimProjects) && $mySimProjects->isNotEmpty())
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            🔬 Lampirkan Proyek Simulator Lab (Opsional)
                        </label>
                        <select name="simlab_project_id" class="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-800 bg-white outline-none">
                            <option value="">-- Tidak melampirkan proyek SimLab --</option>
                            @foreach($mySimProjects as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->title }} ({{ strtoupper($sp->board_type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @if(in_array($aType, ['file', 'file_text']))
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                                Berkas Tugas (PDF atau Foto) @if(in_array($aType, ['file', 'file_text']) && !($sub && count($sub->file_list))) <span class="text-rose-500 font-extrabold">* (Bisa lebih dari 1 file)</span> @endif
                            </label>
                            <span class="inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-lg bg-indigo-100 text-indigo-700 border border-indigo-200">
                                <i class="fas fa-camera"></i> PDF / Foto (JPG, PNG)
                            </span>
                        </div>

                        <div class="lms-file-wrapper bg-white border-2 border-dashed border-indigo-200 rounded-2xl p-4 space-y-3.5"
                             data-assignment-id="{{ $assignment->id }}"
                             data-file-required="{{ in_array($aType, ['file', 'file_text']) ? '1' : '0' }}"
                             data-has-existing="{{ ($sub && count($sub->file_list)) ? '1' : '0' }}">
                            
                            {{-- Hidden Main File Input for Form Submission --}}
                            <input type="file" name="files[]" class="lms-main-file-input hidden" multiple>

                            {{-- 3 Main Action Buttons --}}
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                {{-- Button 1: Dokumen PDF (Membuka File Manager / Berkas HP) --}}
                                <label class="w-full py-3 px-3 rounded-xl bg-rose-50 border-2 border-rose-200 text-rose-800 hover:bg-rose-100 hover:border-rose-300 font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 cursor-pointer text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-file-pdf text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-rose-900 leading-tight">Pilih Dokumen PDF</div>
                                        <div class="text-[10px] font-semibold text-rose-600 truncate">Buka File Manager / Berkas</div>
                                    </div>
                                    <input type="file" multiple accept="application/pdf,.pdf" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>

                                {{-- Button 2: Galeri Foto (Membuka Album / Galeri HP) --}}
                                <label class="w-full py-3 px-3 rounded-xl bg-indigo-50 border-2 border-indigo-200 text-indigo-800 hover:bg-indigo-100 hover:border-indigo-300 font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 cursor-pointer text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-images text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-indigo-900 leading-tight">Pilih Foto dari Galeri</div>
                                        <div class="text-[10px] font-semibold text-indigo-600 truncate">Buka Album / Galeri HP</div>
                                    </div>
                                    <input type="file" multiple accept="image/*" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>

                                {{-- Button 3: Live Camera Trigger --}}
                                <button type="button" onclick="openLmsCameraModal(this)" class="w-full py-3 px-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs shadow-xs transition flex items-center gap-2.5 text-left group">
                                    <div class="w-9 h-9 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <i class="fas fa-camera text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-white leading-tight">Ambil Foto Kamera</div>
                                        <div class="text-[10px] font-semibold text-emerald-100 truncate">Kamera HP / Langsung</div>
                                    </div>
                                </button>
                            </div>

                            {{-- Info and Fallback for All File Manager --}}
                            <div class="flex flex-wrap items-center justify-between text-[11px] text-gray-500 pt-1 border-t border-gray-100 gap-2">
                                <span class="flex items-center gap-1.5 font-medium">
                                    <i class="fas fa-info-circle text-indigo-500"></i>
                                    <span>Bisa mengunggah dokumen <strong>PDF</strong> atau <strong>beberapa foto</strong> lembar jawaban sekaligus.</span>
                                </span>
                                <label class="text-indigo-600 hover:text-indigo-800 font-bold underline cursor-pointer inline-flex items-center gap-1 text-[11px]">
                                    <i class="fas fa-folder-open"></i> Buka Pengelola File Umum
                                    <input type="file" multiple accept="{{ '.' . implode(',.', $assignment->allowedExtensions()) }}" onchange="handleLmsFileSelection(this)" class="hidden">
                                </label>
                            </div>

                            {{-- Queue Container for selected files / camera snapshots --}}
                            <div class="lms-queue-container hidden space-y-2 pt-2 border-t border-gray-100">
                                <div class="flex items-center justify-between text-xs font-bold text-gray-700">
                                    <span>Daftar Berkas Terpilih (<span class="lms-queue-count font-black text-indigo-600">0</span>):</span>
                                    <button type="button" onclick="clearAllLmsFiles(this)" class="text-[11px] text-rose-600 hover:underline font-bold">Hapus Semua</button>
                                </div>
                                <div class="lms-queue-list grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5"></div>
                            </div>
                            <div class="lms-camera-hidden"></div>
                        </div>
                    </div>
                    @endif

                    @if($aType === 'link')
                    <div>
                        <label class="block text-xs font-bold mb-1 {{ $hasModule ? 'text-white' : 'text-gray-700' }}">
                            Link URL Jawaban <span class="text-rose-500 font-extrabold">* (Wajib)</span>
                        </label>
                        <input type="url" name="submission_text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-base focus:ring-4 focus:ring-blue-500/20 outline-none text-gray-800" placeholder="https://..." required>
                    </div>
                    @endif

                    <button type="submit" class="w-full py-3.5 rounded-xl text-base font-extrabold uppercase tracking-widest transition-all shadow-md {{ $hasModule ? 'bg-white text-' . $qModColor . '-700 hover:bg-gray-50' : 'bg-blue-600 text-white hover:bg-blue-700 hover:shadow-lg' }}">
                        <i class="fas fa-paper-plane mr-2 text-lg"></i> Kirim Jawaban
                    </button>
                </form>
            </details>
            @endif
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-tasks text-3xl text-emerald-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Tugas</h3>
            <p class="text-gray-400 text-sm">Belum ada tugas dari guru untuk course ini.</p>
        </div>
        @endforelse
    </div>
