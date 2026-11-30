@extends('layouts.siswa')

@section('title', 'Digital Skill Passport & Portofolio QR')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<style>
    .font-serif { font-family: 'Playfair Display', Georgia, serif; }

    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        aside, header, nav, .no-print { display: none !important; }
        body, main {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .passport-sheet {
            border: 3px double #b45309 !important;
            outline: 1px solid #0f172a !important;
            outline-offset: -8px !important;
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-10">
    {{-- Action Toolbar --}}
    <div class="no-print bg-gradient-to-r from-white via-slate-50 to-indigo-50/60 rounded-3xl border border-slate-200 p-5 md:p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-extrabold uppercase tracking-wider mb-1.5">
                <i class="fas fa-sparkles"></i> Portofolio Resmi Terverifikasi
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2.5">
                <i class="fas fa-id-card-alt text-indigo-600"></i>
                <span>Digital Skill Passport &amp; Portofolio QR</span>
            </h1>
            <p class="text-xs text-slate-600 mt-1">
                Siap dicetak menjadi sertifikat kompetensi resmi berbingkai emas atau dibagikan langsung ke perusahaan/kampus via QR Code.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button"
                    onclick="copyPassportUrl()"
                    class="px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 text-xs font-bold border border-slate-300 shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-link text-indigo-600"></i>
                <span>Salin Link</span>
            </button>
            <a href="{{ $passport['verification']['public_url'] }}"
               target="_blank"
               class="px-3.5 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-xs font-bold border border-indigo-200 transition flex items-center gap-1.5">
                <i class="fas fa-external-link-alt"></i>
                <span>Pratinjau Publik</span>
            </a>
            <a href="{{ route('siswa.skill-passport.transcript') }}"
               target="_blank"
               class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-black shadow-md transition flex items-center gap-2">
                <i class="fas fa-file-alt text-amber-400"></i>
                <span>Daftar Portofolio Keahlian (PDF)</span>
            </a>
            <a href="{{ route('siswa.skill-passport.certificate') }}"
               target="_blank"
               class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 text-xs font-black shadow-md transition flex items-center gap-2">
                <i class="fas fa-award"></i>
                <span>Piagam Portofolio Resmi (PDF)</span>
            </a>
        </div>
    </div>

    @include('partials.skill_passport_card', ['passport' => $passport])
</div>
@endsection

@push('scripts')
<script>
function copyPassportUrl() {
    const url = @json($passport['verification']['public_url']);
    navigator.clipboard.writeText(url).then(() => {
        alert('Link verifikasi Digital Skill Passport berhasil disalin!');
    }).catch(() => {
        prompt('Salin link verifikasi berikut:', url);
    });
}
</script>
@endpush
