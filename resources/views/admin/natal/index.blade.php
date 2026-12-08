@extends('layouts.admin')
@section('title', 'Kurasi Doorprize & Absensi Natal ' . $eventYear)

@section('content')
<div class="space-y-6">
    {{-- HEADER --}}
    <div class="rounded-2xl bg-gradient-to-r from-red-900 via-red-800 to-amber-700 p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white/15 flex items-center justify-center text-3xl shrink-0">🎄</div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold">Absensi &amp; Kurasi Doorprize Natal {{ $eventYear }}</h1>
                <p class="text-xs sm:text-sm text-amber-100 mt-0.5">
                    Perayaan Natal Keluarga Besar Yayasan Perguruan Pembda Nias &bull; Tanggal Acara: <strong>{{ \Carbon\Carbon::parse($eventDate)->translatedFormat('d F Y') }}</strong>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('natal.index') }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-xs font-extrabold inline-flex items-center gap-2">
                <i class="fas fa-camera-retro text-amber-300"></i>Buka Halaman /natal
            </a>
            <a href="{{ route('natal.panggung') }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black shadow inline-flex items-center gap-2">
                <i class="fas fa-tv"></i>Buka Layar Proyektor Panggung
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold">
            <i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    {{-- STATS & SETTINGS ROW --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- KPI CARDS --}}
        <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="text-xs font-bold text-slate-500">Siswa Hadir</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['total_students'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Tersinkron ke Absensi</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="text-xs font-bold text-slate-500">Guru &amp; Staf Hadir</div>
                <div class="text-2xl font-black text-indigo-600 mt-1">{{ $stats['total_employees'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Tersinkron ke Kepegawaian</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="text-xs font-bold text-slate-500">Total Foto Masuk</div>
                <div class="text-2xl font-black text-red-600 mt-1">{{ $stats['total_photos'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Mandiri &amp; Grup</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="text-xs font-bold text-slate-500">Nominasi / Pemenang</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $stats['total_nominated'] }} / {{ $stats['total_winners'] }}</div>
                <div class="text-[11px] text-slate-400 mt-1">Kurasi Doorprize</div>
            </div>

            {{-- Per-School Breakdown (3 Active Schools) --}}
            <div class="col-span-2 sm:col-span-4 bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-wrap items-center gap-3">
                <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider"><i class="fas fa-school text-amber-500 mr-1.5"></i>Rekap Siswa Per Unit:</span>
                @foreach($schoolBreakdown as $sb)
                    <span class="px-3 py-1 rounded-xl bg-slate-100 text-xs font-bold text-slate-800">
                        {{ $sb['name'] }}: <strong class="text-emerald-700">{{ $sb['students'] }}</strong>
                    </span>
                @endforeach
            </div>
        </div>

        {{-- EVENT CONTROL FORM --}}
        <form action="{{ route('admin.natal.settings') }}" method="POST" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
            @csrf
            <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i class="fas fa-sliders text-red-600"></i>Pengaturan Smart Switch Acara
            </h3>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Acara Resmi</label>
                <input type="date" name="natal_event_date" value="{{ $eventDate }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            </div>
            <label class="flex items-center gap-2.5 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="natal_event_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} class="rounded text-red-600">
                <span>Aktifkan Fitur Absensi Natal (Otomatis di Tanggal Acara)</span>
            </label>
            <label class="flex items-center gap-2.5 text-xs font-bold text-amber-700 cursor-pointer">
                <input type="checkbox" name="natal_event_test_mode" value="1" {{ $isTestMode ? 'checked' : '' }} class="rounded text-amber-600">
                <span>Aktifkan <strong>Test Mode</strong> (Tampilkan tombol Natal sekarang untuk uji coba)</span>
            </label>
            <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold">
                Simpan Pengaturan
            </button>
        </form>
    </div>

    {{-- FILTER BAR --}}
    <form method="GET" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-wrap items-center gap-2.5">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama siswa/guru atau kata ucapan..."
               class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-300 text-xs">
        <select name="school_id" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            <option value="">Semua Unit</option>
            @foreach($schools as $sch)
                <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
            @endforeach
        </select>
        <select name="checkin_type" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            <option value="">Mandiri &amp; Grup</option>
            <option value="mandiri" {{ request('checkin_type') === 'mandiri' ? 'selected' : '' }}>Foto Mandiri</option>
            <option value="grup" {{ request('checkin_type') === 'grup' ? 'selected' : '' }}>Foto Grup</option>
        </select>
        <select name="filter" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            <option value="">Semua Karya</option>
            <option value="nominated" {{ request('filter') === 'nominated' ? 'selected' : '' }}>⭐ Nominasi Saja</option>
            <option value="winners" {{ request('filter') === 'winners' ? 'selected' : '' }}>🏆 Pemenang Saja</option>
        </select>
        <select name="sort" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Terbanyak Like ❤️</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white text-xs font-extrabold">Filter</button>
    </form>

    {{-- CURATION GRID --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($checkins as $item)
            <div class="bg-white rounded-2xl border {{ $item->winner_category ? 'border-amber-400 ring-2 ring-amber-200' : 'border-slate-200' }} shadow-sm overflow-hidden flex flex-col">
                <div class="relative bg-slate-900">
                    <img src="{{ $item->rendered_photo_url }}" alt="Foto Natal" class="w-full h-72 object-cover">
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-slate-950/80 text-white text-[11px] font-extrabold">
                        {{ $item->checkin_type === 'grup' ? '👥 Grup (' . $item->members->count() . ' orang)' : '🎄 Mandiri' }}
                    </span>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-extrabold">
                        ❤️ {{ $item->likes_count }}
                    </span>
                </div>

                <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                    <div class="space-y-1.5">
                        <div class="text-sm font-extrabold text-slate-900">{{ $item->display_names }}</div>
                        <div class="text-[11px] font-bold text-slate-500">
                            {{ $item->school?->name ?? 'Yayasan Perguruan Pembda' }} &bull; {{ $item->checked_in_at?->format('H:i') }} WIB
                            @if($item->pose_tag) &bull; <span class="text-red-600">{{ $item->pose_tag }}</span> @endif
                        </div>
                        <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-100 italic">
                            "{{ $item->greeting_message }}"
                        </p>
                        @if($item->members->count() > 1)
                            <div class="flex flex-wrap gap-1 pt-1">
                                @foreach($item->members as $m)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700">{{ $m->member_name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- JURY / DOORPRIZE CONTROLS --}}
                    <div class="space-y-2 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="toggleNomination({{ $item->id }}, this)"
                                    class="flex-1 py-2 px-3 rounded-xl text-xs font-extrabold border transition {{ $item->is_nominated ? 'bg-amber-100 border-amber-400 text-amber-900' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                                {{ $item->is_nominated ? '⭐ Masuk Nominasi' : '☆ Tandai Nominasi' }}
                            </button>
                            <form action="{{ route('admin.natal.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold border border-rose-200" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>

                        <select onchange="setWinner({{ $item->id }}, this.value, this)"
                                class="w-full px-3 py-2 rounded-xl border text-xs font-extrabold {{ $item->winner_category ? 'bg-amber-50 border-amber-400 text-amber-900' : 'bg-white border-slate-300 text-slate-700' }}">
                            <option value="">-- Tetapkan Pemenang Doorprize --</option>
                            @foreach(\App\Models\NatalCheckin::WINNER_CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catKey }}" {{ $item->winner_category === $catKey ? 'selected' : '' }}>🏆 {{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl p-10 text-center border border-slate-200 text-sm text-slate-500">
                Belum ada foto &amp; ucapan Natal yang masuk sesuai filter ini.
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
                btn.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-extrabold border transition bg-amber-100 border-amber-400 text-amber-900';
            } else {
                btn.textContent = '☆ Tandai Nominasi';
                btn.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-extrabold border transition bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100';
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
            selectEl.className = 'w-full px-3 py-2 rounded-xl border text-xs font-extrabold ' +
                (data.winner_category ? 'bg-amber-50 border-amber-400 text-amber-900' : 'bg-white border-slate-300 text-slate-700');
        }
    }
</script>
@endsection
