@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <h1 class="text-xl font-bold text-gray-800">
            Pratinjau Import Kesamaptaan
        </h1>

        <p class="text-sm text-gray-500 mt-1 mb-5">
            Periksa data sebelum disimpan ke database.
        </p>

        @php
            $invalidCount = collect($preview)->whereNotNull('error')->count();
        @endphp

        <div class="mb-4 p-4 rounded-xl {{ $invalidCount ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }}">
            Total siswa: {{ count($preview) }} |
            Tidak valid: {{ $invalidCount }}
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 border">Baris</th>
                        <th class="p-3 border">Nama Siswa</th>
                        <th class="p-3 border">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($preview as $row)
                        <tr>
                            <td class="p-3 border">{{ $row['line'] }}</td>
                            <td class="p-3 border">{{ $row['name'] }}</td>
                            <td class="p-3 border">
                                @if($row['error'])
                                    <span class="text-red-600">
                                        {{ $row['error'] }}
                                    </span>
                                @else
                                    <span class="text-green-600 font-semibold">
                                        Valid
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap gap-3 mt-6">
            <a href="{{ route('guru.rapor-mapel-tambahan.fitness.edit', $period) }}"
               class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold">
                Batal
            </a>

            @if($invalidCount === 0)
                <form
                    action="{{ route('guru.rapor-mapel-tambahan.fitness.import.commit', $period) }}"
                    method="POST"
                >
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold"
                        onclick="return confirm('Simpan seluruh data Kesamaptaan ini?')"
                    >
                        Simpan Semua Data
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
