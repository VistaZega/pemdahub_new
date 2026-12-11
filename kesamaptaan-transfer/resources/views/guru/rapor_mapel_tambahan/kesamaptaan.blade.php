@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">

            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-gray-800">
                        Data Kesamaptaan
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ $period->classroom->class_name }}
                        · {{ $period->semester->semester_name }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('guru.rapor-mapel-tambahan.fitness.template', $period) }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">
                        Download Template Excel
                    </a>

                    <a href="{{ route('guru.rapor-mapel-tambahan.index', [
        'classroom_id' => $period->classroom_id,
        'semester_id' => $period->semester_id
    ]) }}"
                        class="inline-flex items-center px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold">
                        Kembali
                    </a>
                </div>
            </div>

            <hr class="my-6">

            @if(session('success'))
                <div class="mb-4 rounded-xl bg-green-50 text-green-700 p-4">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 text-red-700 p-4">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($isEditable)
                <form action="{{ route('guru.rapor-mapel-tambahan.fitness.import.preview', $period) }}" method="POST"
                    enctype="multipart/form-data" class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6">
                    @csrf

                    <h2 class="font-semibold text-gray-800 mb-2">
                        Import Data Kesamaptaan
                    </h2>

                    <p class="text-sm text-gray-500 mb-4">
                        Isi template Excel yang sudah diunduh, kemudian unggah kembali di sini.
                    </p>

                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                        class="block w-full text-sm text-gray-700 mb-4">

                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                        Upload dan Periksa Excel
                    </button>
                </form>
            @else
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-amber-800">
                    Periode sudah difinalisasi. Import data tidak dapat dilakukan.
                </div>
            @endif

            <div class="mt-6">
                <h2 class="font-semibold text-gray-800 mb-3">
                    7 Item Penilaian
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach([
                            'Tinggi Badan',
                            'Berat Badan',
                            'Lari',
                            'Push Up',
                            'Sit Up',
                            'Pull Up',
                            'Denyut Jantung'
                        ] as $item)
                        <div class="rounded-xl border border-gray-200 p-4 text-sm font-medium text-gray-700">
                            {{ $item }}
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
@endsection
