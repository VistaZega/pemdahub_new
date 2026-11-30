    {{-- ═══════════════════════════════════════════════ --}}
    {{-- TAB: MODULES / MATERIALS --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div x-show="tab === 'modules'" class="space-y-6 tab-content">
        {{-- Panduan Penyelesaian Modul (Compact Collapsible / Clean Strip) --}}
        <div style="background: linear-gradient(135deg, #eff6ff 0%, #ffffff 70%); border: 1px solid #bfdbfe; border-left: 4px solid #2563eb; border-radius: 1.15rem; padding: 1.15rem 1.35rem; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.85rem;">
                <span style="width: 2.25rem; height: 2.25rem; border-radius: 0.65rem; background: #2563eb; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0;">
                    <i class="fas fa-info-circle"></i>
                </span>
                <div>
                    <h4 style="font-weight: 800; font-size: 0.98rem; color: #0f172a; margin: 0;">Panduan Penyelesaian Modul Pembelajaran</h4>
                    <p style="font-size: 0.84rem; color: #475569; margin: 0.1rem 0 0;">Ikuti 4 langkah berikut pada setiap modul untuk mencapai progress 100%:</p>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem;">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #fef3c7; color: #92400e; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">1</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Pelajari Materi</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Simak PDF, Video, atau Tautan hingga waktu minimal.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #dbeafe; color: #1e40af; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">2</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Verifikasi Selesai</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Centang verifikasi lalu klik <b>Tandai Selesai</b>.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #d1fae5; color: #065f46; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">3</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Mainkan Game</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Uji pemahaman &amp; kumpulkan EXP di mini game.</div>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                    <span style="width: 1.85rem; height: 1.85rem; border-radius: 0.55rem; background: #f3e8ff; color: #6b21a8; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.85rem; flex-shrink: 0;">4</span>
                    <div>
                        <div style="font-size: 0.86rem; font-weight: 800; color: #0f172a;">Kuis &amp; Tugas</div>
                        <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">Selesaikan kuis evaluasi dan kirim tugas tepat waktu.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Unassigned Materials Section (Materi Umum Siswa) --}}
        @if(isset($unassignedMaterials) && $unassignedMaterials->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
            <div class="bg-gradient-to-r from-amber-500 to-amber-600 px-5 py-4 flex items-center justify-between shadow-sm relative overflow-hidden">
                <div class="flex items-center gap-4 relative z-10">
                    <span class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-xl border border-white/30 shadow-md">
                        <i class="fas fa-folder-open text-white"></i>
                    </span>
                    <div>
                        <h3 class="font-extrabold text-white text-lg tracking-wide drop-shadow-sm">📌 Materi Umum / Tambahan</h3>
                        <p class="text-white/90 text-xs font-bold uppercase tracking-widest mt-0.5 drop-shadow-sm">
                            {{ $unassignedMaterials->count() }} MATERI AJAR
                        </p>
                    </div>
                </div>
            </div>
            <div class="p-4 divide-y divide-gray-100">
                @foreach($unassignedMaterials as $material)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-sm border border-amber-200 shrink-0">
                            <i class="fas fa-file-alt text-amber-600"></i>
                        </span>
                        <div>
                            <h4 class="font-bold text-gray-900 text-sm">{{ $material->title }}</h4>
                            <span class="text-xs text-gray-500 uppercase">{{ $material->getContentTypeLabel() }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($material->file_path && $material->fileExists())
                        <a href="{{ route('siswa.lms.materials.view', $material->id) }}" target="_blank" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1">
                            <i class="fas fa-eye"></i> Buka Materi
                        </a>
                        @elseif($material->file_url)
                        <a href="{{ $material->file_url }}" target="_blank" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1">
                            <i class="fas fa-external-link-alt"></i> Buka Tautan
                        </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @forelse($course->modules as $module)
        @php 
            $moduleColor = $module->color ?? 'blue';
            $mColor = \App\Models\LmsCourse::getColorClasses($moduleColor);
            $completedMats = $module->materials->filter(fn($m) => isset($materialProgressMap[$m->id]) && $materialProgressMap[$m->id]->status === 'completed')->count();
            $totalMats = $module->materials->count();
            $modulePercent = $totalMats > 0 ? round(($completedMats / $totalMats) * 100) : 0;
        @endphp
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
            {{-- Module Header --}}
            <div class="bg-gradient-to-r {{ $mColor['gradient'] ?? $mColor['bg'] }} px-5 py-4 flex items-center justify-between shadow-sm relative overflow-hidden">
                <div class="flex items-center gap-4 relative z-10">
                    <span class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-xl border border-white/30 shadow-md">
                        {{ $module->sequence }}
                    </span>
                    <div>
                        <h3 class="font-extrabold text-white text-lg tracking-wide drop-shadow-sm">{{ $module->title }}</h3>
                        <p class="text-white/90 text-xs font-bold uppercase tracking-widest mt-0.5 drop-shadow-sm">
                            {{ $completedMats }}/{{ $totalMats }} SELESAI
                        </p>
                    </div>
                </div>
                @if($totalMats > 0)
                <div class="flex items-center gap-3 relative z-10">
                    {{-- SVG Progress Ring --}}
                    <div class="relative w-10 h-10 flex-shrink-0 module-progress-ring">
                        <svg class="w-10 h-10 -rotate-90" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="15" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2.5"/>
                            <circle class="progress-arc" cx="18" cy="18" r="15" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round"
                                stroke-dasharray="{{ 2 * 3.14159 * 15 }}" stroke-dashoffset="{{ 2 * 3.14159 * 15 * (1 - $modulePercent / 100) }}"/>
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-[9px] font-bold text-white drop-shadow-sm">{{ $modulePercent }}%</span>
                    </div>
                    {{-- Progress Bar --}}
                    <div class="hidden sm:flex items-center gap-2">
                        <div class="w-20 bg-white/20 rounded-full h-1.5 overflow-hidden backdrop-blur-sm">
                            <div class="h-full bg-white rounded-full transition-all duration-500 shadow-sm" style="width: {{ $modulePercent }}%"></div>
                        </div>
                    </div>
                    @if($modulePercent >= 100)
                    <span class="bg-white/20 backdrop-blur-sm text-white border border-white/30 text-[8px] font-bold px-2 py-1 rounded-full uppercase tracking-widest confetti-pulse shadow-sm">✓ Tuntas</span>
                    @endif
                </div>
                @endif
            </div>
            
            {{-- Materials List --}}
            <div class="p-4 space-y-2">
                @if($module->description)
                <p class="text-sm text-gray-900 font-medium mb-3 italic px-3 py-2 border-l-2 {{ $mColor['border'] }} bg-gray-50 rounded-r-lg">{{ $module->description }}</p>
                @endif
                
                @forelse($module->materials as $material)
                @php 
                    $matProgress = $materialProgressMap[$material->id] ?? null; 
                    $isLocked = false;
                    if (($course->is_sequential || $module->is_sequential || $material->prerequisite_material_id)) {
                        if ($material->prerequisite_material_id && !in_array($material->prerequisite_material_id, $completedMaterialIds ?? [])) {
                            $isLocked = true;
                        } elseif ($loop->index > 0) {
                            $prevMat = $module->materials[$loop->index - 1] ?? null;
                            if ($prevMat && !in_array($prevMat->id, $completedMaterialIds ?? [])) {
                                $isLocked = true;
                            }
                        }
                    }
                @endphp
                <div x-data="{ 
                    expanded: false, 
                    started: false, 
                    verified: false, 
                    timer: {{ $material->material_type === 'video' ? 30 : ($material->material_type === 'pdf' || $material->material_type === 'document' ? 20 : ($material->material_type === 'link' ? 15 : 10)) }}, 
                    timerId: null, 
                    startLearning() { 
                        if (!this.started && this.timer > 0) { 
                            this.started = true; 
                            trackMaterial({{ $material->id }}, 'in_progress'); 
                            this.timerId = setInterval(() => { 
                                if (this.timer > 0) { 
                                    this.timer--; 
                                } else { 
                                    clearInterval(this.timerId); 
                                } 
                            }, 1000); 
                        } 
                    } 
                }" class="rounded-xl border border-gray-100 hover:border-{{ $moduleColor }}-200 hover:bg-{{ $moduleColor }}-50/20 transition-all overflow-hidden group/mat">
                    <div class="flex items-center justify-between p-3.5 cursor-pointer" @click="if(!{{ $isLocked ? 'true' : 'false' }}){ expanded = !expanded; if(expanded) startLearning(); trackMaterial({{ $material->id }}); } else { alert('Materi ini masih terkunci. Selesaikan materi sebelumnya terlebih dahulu.'); }">
                        <div class="flex items-center gap-3">
                            <span class="w-12 h-12 rounded-xl flex items-center justify-center text-white shadow-md flex-shrink-0 {{ $isLocked ? 'bg-amber-500' : ($material->material_type === 'pdf' ? 'bg-red-500' : ($material->material_type === 'video' ? 'bg-blue-500' : ($material->material_type === 'image' ? 'bg-green-500' : ($material->material_type === 'link' ? 'bg-purple-500' : ($material->material_type === 'interactive' ? 'bg-indigo-600' : ($material->material_type === 'document' ? 'bg-orange-500' : 'bg-gray-500')))))) }}">
                                <i class="fas text-xl {{ $isLocked ? 'fa-lock' : ($material->material_type === 'pdf' ? 'fa-file-pdf' : ($material->material_type === 'video' ? 'fa-video' : ($material->material_type === 'image' ? 'fa-image' : ($material->material_type === 'link' ? 'fa-link' : ($material->material_type === 'interactive' ? 'fa-gamepad' : ($material->material_type === 'document' ? 'fa-file-alt' : 'fa-file')))))) }}"></i>
                            </span>
                            <div>
                                <p class="font-extrabold text-gray-900 group-hover/mat:text-{{ $moduleColor }}-700 transition-colors text-base"><span class="text-{{ $moduleColor }}-500 opacity-60 font-bold mr-1.5 text-sm">{{ $module->getCode() }}-{{ $loop->iteration }}</span>{{ preg_replace('/^\d+\.\d+\s*/', '', $material->title) }}</p>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $material->getContentTypeLabel() }}</span>
                                    @if($isLocked)
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-300">
                                        <i class="fas fa-lock mr-1"></i> Terkunci
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-2">
                            @if($isLocked)
                            <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-500 text-xs font-bold border border-gray-200">
                                <i class="fas fa-lock text-xs"></i>
                                <span>Terkunci</span>
                            </div>
                            @else
                                <a href="{{ route('siswa.lms.materials.player', $material->id) }}" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                    <i class="fas fa-book-open"></i> Focus Reader
                                </a>
                                @if($matProgress && $matProgress->status === 'completed')
                                <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100">
                                    <i class="fas fa-check-circle text-xs"></i>
                                    <span class="text-[9px] font-bold">SELESAI</span>
                                </div>
                                @elseif($matProgress)
                                <div class="w-10 bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-full {{ $mColor['bg'] }} transition-all rounded-full" style="width: {{ $matProgress->progress_percent }}%"></div>
                                </div>
                                @endif
                            @endif
                            
                            <div class="flex items-center gap-1.5 opacity-0 group-hover/mat:opacity-100 transition-opacity">
                                <i class="fas fa-chevron-down text-gray-300 text-xs transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                            </div>
                        </div>
                    </div>
                    <div x-show="expanded" x-transition x-cloak @click="startLearning()" class="px-5 pb-4 border-t border-gray-100 bg-gray-50/30">
                        {{-- Media Players --}}
                        <div class="mt-4 mb-3">
                            @if($material->material_type === 'video')
                                @if($material->isYouTubeVideo())
                                    <div class="w-full rounded-xl overflow-hidden shadow-lg border border-gray-200 bg-black mb-4" style="height: 560px; width: 100%;">
                                        <iframe class="w-full h-full" src="{{ $material->getVideoEmbedUrl() }}" title="{{ $material->title }}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                    </div>
                                @else
                                    @if($material->fileExists())
                                    <div class="w-full rounded-xl overflow-hidden shadow-lg border border-gray-200 bg-black mb-4" style="height: 560px; width: 100%;">
                                        <video class="w-full h-full object-contain" controls preload="metadata">
                                            <source src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" type="{{ (str_ends_with($material->file_path ?? '', '.webm') || str_ends_with($material->file_url ?? '', '.webm')) ? 'video/webm' : 'video/mp4' }}">
                                            Browser Anda tidak mendukung tag video.
                                        </video>
                                    </div>
                                    <div class="mt-3 flex gap-2">
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh Video
                                        </a>
                                    </div>
                                    @else
                                    <div class="w-full rounded-xl p-8 border border-amber-200 bg-amber-50/60 mb-4 flex flex-col items-center justify-center text-center">
                                        <i class="fas fa-video-slash text-amber-500 text-4xl mb-2"></i>
                                        <p class="font-bold text-gray-800 text-sm">Berkas Video Belum Tersedia</p>
                                        <p class="text-xs text-amber-700 mt-1">Berkas video materi ini belum tersedia di penyimpanan server. Silakan hubungi guru pengampu.</p>
                                    </div>
                                    @endif
                                @endif
                            @elseif($material->material_type === 'image')
                                @if($material->fileExists())
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-100 bg-gray-900 flex justify-center">
                                    <img src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" class="max-h-[400px] object-contain w-auto h-auto" alt="{{ $material->title }}">
                                </div>
                                <div class="mt-3 flex gap-2">
                                    <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-download"></i> Unduh Gambar
                                    </a>
                                </div>
                                @else
                                <div class="w-full rounded-xl p-8 border border-amber-200 bg-amber-50/60 mb-4 flex flex-col items-center justify-center text-center">
                                    <i class="fas fa-image text-amber-500 text-4xl mb-2"></i>
                                    <p class="font-bold text-gray-800 text-sm">Berkas Gambar Belum Tersedia</p>
                                    <p class="text-xs text-amber-700 mt-1">Berkas gambar materi ini belum tersedia di penyimpanan server.</p>
                                </div>
                                @endif
                            @elseif(($material->material_type === 'pdf' || str_ends_with(strtolower($material->file_name ?? $material->file_path ?? ''), '.pdf') || str_contains(strtolower($material->title ?? ''), '[pdf]')) && strtolower(pathinfo($material->file_name ?? $material->file_path ?? '', PATHINFO_EXTENSION)) === 'pdf')
                                @if($material->fileExists())
                                <!-- Embed PDF Viewer -->
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4" style="height: 600px;">
                                    <iframe src="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '') }}" class="w-full h-full" frameborder="0"></iframe>
                                </div>

                                <div class="p-4 rounded-xl border border-red-100 bg-red-50/30 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-red-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-file-pdf text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen PDF Terlampir</p>
                                            <p class="text-[10px] text-gray-400 font-medium">Ukuran: {{ $material->file_size ? number_format($material->file_size / (1024 * 1024), 2) . ' MB' : 'Tidak diketahui' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.view', $material->id) : ($material->file_url ?? '#') }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50/10 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
                                        </a>
                                        <a href="{{ $material->file_path ? route('siswa.lms.materials.download', $material->id) : ($material->file_url ?? '#') }}" download class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh PDF
                                        </a>
                                    </div>
                                </div>
                                @else
                                <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-file-pdf text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen PDF Terlampir</p>
                                            <p class="text-[11px] text-amber-800 font-medium">⚠️ Berkas fisik belum tersedia di server{{ $material->file_size ? ' (Ukuran tercatat: ' . number_format($material->file_size / (1024 * 1024), 2) . ' MB)' : '' }}. Silakan hubungi guru pengampu untuk mengunggah ulang.</p>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="px-3 py-1.5 rounded-xl bg-gray-200 text-gray-400 font-bold text-xs flex items-center gap-1.5 cursor-not-allowed">
                                            <i class="fas fa-ban"></i> Berkas Belum Ada
                                        </span>
                                    </div>
                                </div>
                                @endif
                            @elseif($material->material_type === 'link')
                                <div class="p-4 rounded-xl border border-purple-100 bg-purple-50/30 flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-purple-500 text-white flex items-center justify-center shadow-md">
                                            <i class="fas fa-link text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Tautan Luar / Link Eksternal</p>
                                            <p class="text-[10px] text-gray-400 font-medium truncate max-w-xs sm:max-w-md">{{ $material->file_url }}</p>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="{{ $material->file_url }}" target="_blank" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Kunjungi Tautan
                                        </a>
                                    </div>
                                </div>
                            @elseif($material->material_type === 'interactive')
                                <div class="w-full rounded-xl overflow-hidden shadow-md border border-indigo-100 bg-indigo-900/5 mb-4" style="height: 400px;">
                                    <iframe :src="expanded ? '{{ $material->file_url }}' : ''" class="w-full h-full" frameborder="0" allowfullscreen allow="geolocation *; microphone *; camera *; midi *; encrypted-media *; autoplay *"></iframe>
                                </div>
                                <div class="flex justify-end pt-2">
                                    <a href="{{ $material->file_url }}" target="_blank" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                        <i class="fas fa-external-link-alt"></i> Buka Layar Penuh
                                    </a>
                                </div>
                            @elseif($material->file_path)
                                @php $hasPhysicalFile = $material->fileExists(); @endphp
                                <div class="p-4 rounded-xl border {{ $hasPhysicalFile ? 'border-blue-100 bg-blue-50/30' : 'border-amber-200 bg-amber-50/60' }} flex items-center justify-between gap-4 mb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl {{ $hasPhysicalFile ? 'bg-blue-500' : 'bg-amber-500' }} text-white flex items-center justify-center shadow-md">
                                            <i class="fas {{ $hasPhysicalFile ? 'fa-file-alt' : 'fa-exclamation-triangle' }} text-xl"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm">Dokumen Terlampir: {{ $material->file_name ?: ($material->title ?: 'File Materi') }}</p>
                                            <p class="text-[10px] {{ $hasPhysicalFile ? 'text-gray-400 font-medium' : 'text-amber-800 font-semibold' }}">
                                                Tipe: {{ strtoupper(pathinfo($material->file_name ?? $material->file_path ?? 'DOC', PATHINFO_EXTENSION)) }}{{ $material->file_size ? ' · ' . number_format($material->file_size / 1024, 0) . ' KB' : '' }}
                                                @if(!$hasPhysicalFile)
                                                    · <span class="text-amber-800">⚠️ Berkas belum tersedia di server (hubungi guru pengampu)</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($hasPhysicalFile)
                                        <a href="{{ route('siswa.lms.materials.view', $material->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50/10 font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-external-link-alt"></i> Buka / Preview
                                        </a>
                                        <a href="{{ route('siswa.lms.materials.download', $material->id) }}" download class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-all shadow-sm flex items-center gap-1.5" onclick="event.stopPropagation()">
                                            <i class="fas fa-download"></i> Unduh File
                                        </a>
                                        @else
                                        <span class="px-3 py-1.5 rounded-xl bg-gray-200 text-gray-400 font-bold text-xs flex items-center gap-1.5 cursor-not-allowed">
                                            <i class="fas fa-ban"></i> Berkas Belum Ada
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Text Content --}}
                        @if($material->content)
                        <div class="prose prose-sm max-w-none text-gray-900 prose-p:text-gray-900 prose-headings:text-black prose-li:text-gray-900 prose-strong:text-black mt-3 mb-4">{!! formatLmsContent($material->content) !!}</div>
                        @endif

                        {{-- Material Reaction --}}
                        @php $myReaction = $reactionsMap[$material->id]->reaction_type ?? null; @endphp
                        <div class="mt-6 pt-4 border-t border-gray-100">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3 text-center">Bagaimana tanggapan Anda tentang materi ini?</p>
                            <div class="flex items-center justify-center gap-3">
                                <button @click.stop="reactMaterial({{ $material->id }}, 'like', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'like' ? 'bg-blue-100 text-blue-700 border-2 border-blue-300' : 'bg-gray-50 text-gray-600 hover:bg-blue-50 hover:text-blue-600 border-2 border-transparent' }}">
                                    👍 Paham
                                </button>
                                <button @click.stop="reactMaterial({{ $material->id }}, 'confused', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'confused' ? 'bg-orange-100 text-orange-700 border-2 border-orange-300' : 'bg-gray-50 text-gray-600 hover:bg-orange-50 hover:text-orange-600 border-2 border-transparent' }}">
                                    🤔 Membingungkan
                                </button>
                                <button @click.stop="reactMaterial({{ $material->id }}, 'insightful', event)" class="reaction-btn px-4 py-2 rounded-xl text-sm font-bold transition-all {{ $myReaction === 'insightful' ? 'bg-emerald-100 text-emerald-700 border-2 border-emerald-300' : 'bg-gray-50 text-gray-600 hover:bg-emerald-50 hover:text-emerald-600 border-2 border-transparent' }}">
                                    🚀 Sangat Menarik
                                </button>
                            </div>
                        </div>

                        @if(!$matProgress || $matProgress->status !== 'completed')
                        <div class="mt-5 p-4 rounded-xl border-2 border-dashed transition-all" :class="timer === 0 && verified ? 'border-emerald-300 bg-emerald-50/50' : 'border-amber-300 bg-amber-50/60'">
                            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                <div class="flex items-start gap-3.5 flex-1">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm transition-all" :class="timer === 0 ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white animate-pulse'">
                                        <i class="fas" :class="timer === 0 ? 'fa-user-shield' : 'fa-hourglass-half'"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="font-extrabold text-gray-800 text-xs uppercase tracking-wider">Verifikasi Pembelajaran Aktif</p>
                                            <template x-if="timer > 0">
                                                <span class="px-2 py-0.5 rounded-md bg-amber-200 text-amber-900 font-mono text-[10px] font-bold animate-pulse" x-text="'Waktu Belajar: ' + timer + ' detik'"></span>
                                            </template>
                                            <template x-if="timer === 0">
                                                <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold"><i class="fas fa-check"></i> Waktu Minimal Terpenuhi</span>
                                            </template>
                                        </div>

                                        <template x-if="timer > 0">
                                            <p class="text-xs text-amber-800 font-medium mt-1 leading-relaxed">
                                                @if($material->material_type === 'video')
                                                    <i class="fas fa-video mr-1 text-amber-600"></i> Wajib menyimak video ini terlebih dahulu sebelum tombol penyelesaian terbuka.
                                                @elseif($material->material_type === 'pdf' || $material->material_type === 'document')
                                                    <i class="fas fa-file-pdf mr-1 text-amber-600"></i> Wajib membaca & mempelajari isi dokumen materi ini sebelum tombol penyelesaian terbuka.
                                                @elseif($material->material_type === 'link')
                                                    <i class="fas fa-link mr-1 text-amber-600"></i> Wajib mengunjungi tautan eksternal ini sebelum tombol penyelesaian terbuka.
                                                @else
                                                    <i class="fas fa-book-reader mr-1 text-amber-600"></i> Wajib membaca materi teks ini sebelum tombol penyelesaian terbuka.
                                                @endif
                                            </p>
                                        </template>

                                        <template x-if="timer === 0">
                                            <label class="flex items-start sm:items-center gap-2.5 mt-2 cursor-pointer select-none group/lbl">
                                                <input type="checkbox" x-model="verified" class="w-4 h-4 mt-0.5 sm:mt-0 text-emerald-600 rounded border-gray-300 focus:ring-emerald-500 cursor-pointer shadow-sm">
                                                <span class="text-xs font-bold text-gray-700 group-hover/lbl:text-emerald-700 transition-colors">
                                                    @if($material->material_type === 'video')
                                                        Saya menyatakan telah menonton & memahami isi video pembelajaran ini hingga selesai.
                                                    @elseif($material->material_type === 'pdf' || $material->material_type === 'document')
                                                        Saya menyatakan telah membaca & memahami seluruh isi dokumen materi ini dengan saksama.
                                                    @elseif($material->material_type === 'link')
                                                        Saya menyatakan telah mengunjungi & mempelajari materi pada tautan tersebut.
                                                    @else
                                                        Saya menyatakan telah membaca & memahami materi pembelajaran ini dengan saksama.
                                                    @endif
                                                </span>
                                            </label>
                                        </template>
                                    </div>
                                </div>

                                <div class="w-full sm:w-auto flex justify-end">
                                    <template x-if="timer > 0">
                                        <button disabled class="w-full sm:w-auto px-4 py-2.5 bg-gray-200 text-gray-400 text-xs font-bold rounded-xl cursor-not-allowed flex items-center justify-center gap-2 border border-gray-300">
                                            <i class="fas fa-lock text-gray-400"></i> Tandai Selesai (<span x-text="timer + 's'"></span>)
                                        </button>
                                    </template>

                                    <template x-if="timer === 0">
                                        <button @click.stop="if(verified) { completeMaterial({{ $material->id }}) } else { alert('Silakan centang kotak verifikasi pernyataan bahwa Anda telah membaca/menonton materi ini terlebih dahulu.') }" 
                                                :disabled="!verified"
                                                :class="verified ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md hover:shadow-lg cursor-pointer transform hover:-translate-y-0.5' : 'bg-gray-200 text-gray-400 cursor-not-allowed border border-gray-300'"
                                                class="w-full sm:w-auto px-5 py-2.5 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-2">
                                            <i class="fas" :class="verified ? 'fa-check-double' : 'fa-lock'"></i> Tandai Selesai & Tingkatkan Progress
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="flex justify-end pt-3">
                            <span class="flex items-center gap-2 px-4 py-2 bg-emerald-100 text-emerald-800 rounded-xl text-xs font-extrabold border border-emerald-300 shadow-sm">
                                <i class="fas fa-check-circle text-emerald-600 text-sm"></i> MATERI TELAH DISELESAIKAN & TERVERIFIKASI
                            </span>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-8 bg-gray-50/50 rounded-xl border-2 border-dashed border-gray-100 text-center">
                    <i class="fas fa-file-invoice text-2xl text-gray-200 mb-2"></i>
                    <p class="text-xs text-gray-400 font-medium italic">Belum ada materi di modul ini.</p>
                </div>
                @endforelse
            </div>

            {{-- Games List --}}
            @if($module->games->count() > 0)
            <div class="px-4 pb-4 space-y-2 mt-4">
                <h4 class="text-[10px] font-bold text-indigo-500 uppercase tracking-widest mb-2 px-1 flex items-center gap-1.5"><i class="fas fa-gamepad"></i> Mini Games ({{ $module->games->count() }})</h4>
                @foreach($module->games as $game)
                @php $attempt = $gameAttemptMap[$game->id] ?? null; @endphp
                <div class="bg-indigo-50/50 rounded-xl border border-indigo-100 px-5 py-4 flex items-center justify-between group">
                    <div class="flex items-center gap-4">
                        <span class="w-11 h-11 shrink-0 mr-2 rounded-xl flex items-center justify-center text-white shadow-sm {{ $attempt ? 'bg-emerald-500' : 'bg-indigo-600' }}">
                            <i class="fas {{ $attempt ? 'fa-check text-xl' : 'fa-gamepad text-xl' }}"></i>
                        </span>
                        <div>
                            <p class="font-bold text-indigo-900 text-base flex items-center gap-2">
                                {{ $game->title }}
                                <span class="bg-white text-indigo-700 text-[9px] font-bold px-1.5 py-0.5 rounded-md uppercase border border-indigo-200 shadow-sm">{{ str_replace('_', ' ', $game->game_type) }}</span>
                            </p>
                            <p class="text-[10px] text-indigo-400 font-bold uppercase mt-1"><i class="fas fa-star text-yellow-400"></i> REWARD: {{ $game->reward_points }} EXP</p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        @if($attempt)
                            <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-xs font-bold border border-emerald-200">
                                <i class="fas fa-check-circle"></i> Selesai (+{{ $attempt->score }} EXP)
                            </span>
                        @else
                            <button @click="$dispatch('open-game-player', { id: {{ $game->id }}, type: '{{ $game->game_type }}', title: '{{ addslashes($game->title) }}', data: {{ json_encode($game->game_data) }}, reward: {{ $game->reward_points }}, time_limit: {{ $game->time_limit ?: 'null' }}, lives_count: {{ $game->lives_count ?: 'null' }} })" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold uppercase tracking-wide hover:bg-indigo-700 transition shadow-sm hover:shadow">
                                <i class="fas fa-play"></i> Mainkan
                            </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
        @empty
        <div class="bg-white rounded-2xl shadow-sm border p-12 text-center">
            <div class="w-20 h-20 bg-blue-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fas fa-book-reader text-3xl text-blue-300"></i></div>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum Ada Modul</h3>
            <p class="text-gray-400 text-sm">Guru belum mengunggah materi pelajaran.</p>
        </div>
        @endforelse
    </div>
