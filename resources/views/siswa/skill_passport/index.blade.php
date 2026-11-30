@extends('layouts.siswa')

@section('title', 'Digital Skill Passport & Portofolio QR')

@push('styles')
<style>
    @media print {
        aside, header, nav, .no-print { display: none !important; }
        body, main { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
    }
</style>
@endpush

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    {{-- Action Toolbar --}}
    <div class="no-print bg-white rounded-2xl border border-slate-200 p-4 md:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg md:text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fas fa-id-card-alt text-indigo-600"></i>
                <span>Digital Skill Passport & Portofolio QR</span>
            </h1>
            <p class="text-xs text-slate-600 mt-1">
                Ringkasan kompetensi, sertifikat LMS, PKL, proyek, dan prestasi resmi Anda yang dapat diverifikasi via QR Code.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button"
                    onclick="copyPassportUrl()"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold border border-slate-300 transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-link"></i>
                <span>Salin Link Verifikasi</span>
            </button>
            <a href="{{ $passport['verification']['public_url'] }}"
               target="_blank"
               class="px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold border border-indigo-200 transition flex items-center gap-1.5">
                <i class="fas fa-external-link-alt"></i>
                <span>Lihat Halaman Publik</span>
            </a>
            <button type="button"
                    onclick="window.print()"
                    class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-print"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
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
