@extends('layouts.siswa')
@section('title', 'Bank Proyek Terdahulu')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-3xl border-2 border-gray-300 shadow-md p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-black text-gray-950 flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center">
                    <i class="fas fa-database"></i>
                </span>
                Bank Proyek &amp; Penelitian Terdahulu
            </h1>
            <p class="text-xs md:text-sm text-gray-700 font-bold mt-1">
                Cari dan pelajari proyek yang sudah disetujui sebelumnya agar ide kelompok Anda unik dan terhindar dari duplikasi.
            </p>
        </div>
        <a href="{{ route('siswa.final-project.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-900 text-xs font-black">
            <i class="fas fa-arrow-left"></i> Kembali ke Portal
        </a>
    </div>

    <form method="GET" action="{{ route('siswa.final-project.archive') }}" class="bg-white rounded-2xl border-2 border-gray-200 p-4 flex flex-wrap gap-3 items-center">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul, ide produk, atau nomor registrasi..." class="flex-1 min-w-[220px] border-2 border-gray-300 rounded-xl px-4 py-2 text-xs font-bold text-gray-900">
        @if($student->school->type === 'SMK')
            <select name="major_code" class="border-2 border-gray-300 rounded-xl px-4 py-2 text-xs font-bold text-gray-900 bg-white">
                <option value="">Semua Program Keahlian</option>
                @foreach(['TKR', 'TSM', 'DPIB', 'TE', 'TJKT'] as $mj)
                    <option value="{{ $mj }}" {{ request('major_code') === $mj ? 'selected' : '' }}>{{ $mj }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black">
            <i class="fas fa-search mr-1"></i> Cari
        </button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($archivedProjects as $item)
            <div class="bg-white rounded-2xl border-2 border-gray-200 p-5 shadow-sm flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 text-[10px] font-black">
                            {{ $item->major_code ?? strtoupper($item->student->school->type ?? 'SMK') }}
                        </span>
                        <span class="text-[10px] font-bold text-gray-500">
                            {{ $item->registration_number ?? ($item->academicYear->year ?? '-') }}
                        </span>
                    </div>
                    <h3 class="text-sm font-black text-gray-950 leading-snug">{{ $item->title }}</h3>
                    <p class="text-xs text-gray-700 font-medium line-clamp-3">{{ $item->product_idea ?: $item->abstract }}</p>
                </div>
                <div class="pt-3 border-t border-gray-100 text-[11px] font-bold text-gray-600 flex items-center justify-between">
                    <span>{{ $item->group_name ?: ($item->student->full_name ?? '-') }}</span>
                    <span>{{ $item->academicYear->year ?? '-' }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border-2 border-gray-200 p-8 text-center text-xs font-bold text-gray-600">
                Belum ada proyek terdahulu yang cocok dengan pencarian Anda.
            </div>
        @endforelse
    </div>

    <div>{{ $archivedProjects->links() }}</div>
</div>
@endsection
