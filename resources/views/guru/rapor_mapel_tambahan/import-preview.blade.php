@extends('layouts.guru')

@section('title', 'Pratinjau Import Nilai')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-8">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Pratinjau Import Nilai</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $subject->subject_name }} · {{ $period->classroom->class_name }}</p>
        </div>
        <a href="{{ route('guru.rapor-mapel-tambahan.scores.edit', [$period, $subject]) }}" class="px-4 py-2 rounded-lg border text-sm font-semibold">Kembali</a>
    </div>

    @php
        $validCount = collect($preview)->whereNull('error')->count();
        $invalidCount = count($preview) - $validCount;
    @endphp
    <div class="grid grid-cols-2 gap-3">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4"><div class="text-sm text-emerald-700">Baris valid</div><div class="text-2xl font-bold text-emerald-800">{{ $validCount }}</div></div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4"><div class="text-sm text-red-700">Baris bermasalah</div><div class="text-2xl font-bold text-red-800">{{ $invalidCount }}</div></div>
    </div>

    <div class="bg-white border rounded-xl overflow-hidden">
        <div class="p-4 border-b"><h2 class="font-bold">Hasil pemeriksaan Excel</h2><p class="text-xs text-gray-500 mt-1">Tidak ada nilai yang disimpan sebelum tombol konfirmasi ditekan.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[900px]">
                <thead class="bg-gray-50 text-gray-600"><tr>
                    <th class="p-3 text-left">Baris</th><th class="p-3 text-left">NIS</th><th class="p-3 text-left">NISN</th><th class="p-3 text-left">Nama</th><th class="p-3 text-left">Nilai</th><th class="p-3 text-left">Deskripsi</th><th class="p-3 text-left">Validasi</th>
                </tr></thead>
                <tbody class="divide-y">
                    @foreach($preview as $row)
                    <tr class="{{ $row['error'] ? 'bg-red-50' : '' }} align-top">
                        <td class="p-3">{{ $row['line'] }}</td><td class="p-3">{{ $row['nis'] }}</td><td class="p-3">{{ $row['nisn'] }}</td><td class="p-3">{{ $row['name'] }}</td><td class="p-3">{{ $row['score'] }}</td><td class="p-3 whitespace-pre-wrap">{{ $row['description'] }}</td>
                        <td class="p-3">@if($row['error'])<span class="font-semibold text-red-700">{{ $row['error'] }}</span>@else<span class="font-semibold text-emerald-700">Valid</span>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500">{{ $invalidCount ? 'Perbaiki baris yang berwarna merah pada file Excel, lalu unggah ulang.' : 'Semua baris lolos validasi dan siap disimpan.' }}</p>
            @if($invalidCount === 0)
            <form method="POST" action="{{ route('guru.rapor-mapel-tambahan.import.commit', [$period, $subject]) }}">
                @csrf<input type="hidden" name="token" value="{{ $token }}">
                <button type="submit" onclick="return confirm('Simpan seluruh nilai dari file Excel ini?')" class="px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Konfirmasi & Simpan Nilai</button>
            </form>
            @else
            <button disabled class="px-5 py-3 rounded-xl bg-gray-200 text-gray-500 text-sm font-semibold">Import belum dapat disimpan</button>
            @endif
        </div>
    </div>
</div>
@endsection
