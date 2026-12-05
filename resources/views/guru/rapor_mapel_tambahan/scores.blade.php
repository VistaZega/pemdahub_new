@extends('layouts.guru')

@section('title', 'Input Nilai Mapel Tambahan')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-8">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wider mb-2">
                <i class="fas fa-graduation-cap"></i>
                Akademik / Rapor Mapel Tambahan
            </div>

            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
                Input Nilai Siswa
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Masukkan nilai akhir dan deskripsi capaian kompetensi setiap siswa.
            </p>
        </div>

        <a href="{{ route('guru.rapor-mapel-tambahan.index', [
            'classroom_id' => $period->classroom_id,
            'semester_id' => $period->semester_id
        ]) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Rapor
        </a>
    </div>

    {{-- NOTIFICATION --}}
    @if(session('success'))
        <div class="flex items-start gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
            <i class="fas fa-check-circle mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
            <div class="font-semibold text-sm mb-2">
                <i class="fas fa-exclamation-circle mr-1"></i>
                Terdapat kesalahan pada data
            </div>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SUBJECT INFORMATION --}}
    <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-book-open"></i>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Mata Pelajaran
                        </p>

                        <h2 class="text-xl font-bold text-gray-800 mt-1">
                            {{ $subject->subject_name }}
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            {{ $period->classroom->class_name ?? 'Kelas' }}
                            &bull;
                            {{ $period->semester->semester_name ?? ('Semester ' . $period->semester->semester_number) }}
                        </p>
                    </div>
                </div>

                @if($isEditable)
                    <span class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Mode Pengisian
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-blue-50 border border-blue-100 text-blue-700 text-xs font-semibold">
                        <i class="fas fa-lock"></i>
                        Periode Terkunci
                    </span>
                @endif
            </div>
        </div>
    </section>

    {{-- EXCEL IMPORT --}}
    @if($isEditable)
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6 space-y-4">
            <div>
                <h3 class="font-bold text-gray-800"><i class="fas fa-file-excel text-emerald-600 mr-2"></i>Import Nilai dari Excel</h3>
                <p class="text-sm text-gray-500 mt-1">Unduh template, isi nilai dan deskripsi, lalu unggah untuk diperiksa sebelum disimpan.</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('guru.rapor-mapel-tambahan.import.template', [$period, $subject]) }}" class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-emerald-200 text-emerald-700 hover:bg-emerald-50 text-sm font-semibold">
                    <i class="fas fa-download"></i> Download Template Excel
                </a>
                <form method="POST" enctype="multipart/form-data" action="{{ route('guru.rapor-mapel-tambahan.import.preview', [$period, $subject]) }}" class="flex flex-col sm:flex-row gap-2 flex-1">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-sm text-gray-600 border border-gray-300 rounded-xl file:mr-3 file:py-3 file:px-4 file:border-0 file:bg-gray-100">
                    <button type="submit" class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"><i class="fas fa-eye"></i> Periksa Excel</button>
                </form>
            </div>
            <p class="text-xs text-gray-500">Kolom wajib: NIS, NISN, Nama Siswa, Kelas, Nilai Akhir, Deskripsi Capaian Kompetensi. Identitas siswa harus sesuai dengan daftar kelas.</p>
        </section>
    @endif

    {{-- SUMMARY --}}
    @php
        $totalStudents = $students->count();
        $filledStudents = $students->filter(function ($student) use ($scores) {
            $score = $scores->get($student->id);

            return $score
                && $score->final_score !== null
                && trim((string) $score->competency_description) !== '';
        })->count();

        $completion = $totalStudents > 0
            ? round(($filledStudents / $totalStudents) * 100)
            : 0;
    @endphp

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500">Jumlah Siswa</span>
                <i class="fas fa-users text-blue-500"></i>
            </div>
            <div class="text-2xl font-bold text-gray-800 mt-2">
                {{ $totalStudents }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500">Data Lengkap</span>
                <i class="fas fa-check-circle text-emerald-500"></i>
            </div>
            <div class="text-2xl font-bold text-emerald-600 mt-2">
                {{ $filledStudents }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500">Belum Lengkap</span>
                <i class="fas fa-hourglass-half text-amber-500"></i>
            </div>
            <div class="text-2xl font-bold text-amber-600 mt-2">
                {{ $totalStudents - $filledStudents }}
            </div>
        </div>
    </section>

    {{-- PROGRESS --}}
    <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h3 class="font-bold text-gray-800">Kelengkapan Pengisian</h3>
                <p class="text-xs text-gray-500 mt-1">
                    Siswa dengan nilai dan deskripsi capaian yang sudah terisi.
                </p>
            </div>
            <span class="text-lg font-bold text-emerald-600">{{ $completion }}%</span>
        </div>

        <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-emerald-500 rounded-full transition-all"
                 style="width: {{ $completion }}%"></div>
        </div>
    </section>

    {{-- SCORE FORM --}}
    <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="p-5 md:p-6 border-b border-gray-100">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h3 class="font-bold text-gray-800">Daftar Nilai Siswa</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Isi nilai akhir dan deskripsi capaian kompetensi masing-masing siswa.
                    </p>
                </div>

                <span class="text-xs text-gray-500">
                    {{ $totalStudents }} siswa
                </span>
            </div>
        </div>

        @if($students->isNotEmpty())

            <form method="POST"
                  action="{{ route('guru.rapor-mapel-tambahan.scores.update', [$period, $subject]) }}">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[850px]">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500">
                                <th class="px-5 py-4 text-left w-14">No.</th>
                                <th class="px-5 py-4 text-left min-w-[220px]">Nama Siswa</th>
                                <th class="px-5 py-4 text-left w-36">Nilai Akhir</th>
                                <th class="px-5 py-4 text-left min-w-[350px]">Deskripsi Capaian Kompetensi</th>
                                <th class="px-5 py-4 text-center w-28">Status</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            @foreach($students as $student)
                                @php
                                    $score = $scores->get($student->id);
                                    $finalScore = old("rows.{$student->id}.final_score", $score?->final_score);
                                    $description = old("rows.{$student->id}.competency_description", $score?->competency_description);

                                    $isComplete = $finalScore !== null
                                        && $finalScore !== ''
                                        && trim((string) $description) !== '';
                                @endphp

                                <tr class="align-top hover:bg-gray-50/70 transition">
                                    <td class="px-5 py-4 text-gray-400">
                                        {{ $loop->iteration }}

                                        <input type="hidden"
                                               name="rows[{{ $student->id }}][student_id]"
                                               value="{{ $student->id }}">
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-gray-800">
                                            {{ $student->full_name }}
                                        </div>
                                        @if(!empty($student->nis))
                                            <div class="text-xs text-gray-400 mt-1">
                                                NIS: {{ $student->nis }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <input type="number"
                                               name="rows[{{ $student->id }}][final_score]"
                                               value="{{ $finalScore }}"
                                               min="0"
                                               max="100"
                                               step="0.01"
                                               placeholder="0 - 100"
                                               @disabled(!$isEditable)
                                               class="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-gray-100 disabled:text-gray-500">

                                        <p class="text-xs text-gray-400 mt-1">Rentang 0–100</p>
                                    </td>

                                    <td class="px-5 py-4">
                                        <textarea name="rows[{{ $student->id }}][competency_description]"
                                                  rows="3"
                                                  maxlength="5000"
                                                  @disabled(!$isEditable)
                                                  placeholder="Tuliskan capaian kompetensi siswa..."
                                                  class="w-full rounded-lg border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 resize-y disabled:bg-gray-100 disabled:text-gray-500">{{ $description }}</textarea>
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        @if($isComplete)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                                                <i class="fas fa-check-circle"></i>
                                                Lengkap
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">
                                                <i class="fas fa-clock"></i>
                                                Belum lengkap
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- FORM FOOTER --}}
                <div class="p-5 border-t border-gray-100 bg-gray-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        Pastikan nilai dan deskripsi sudah benar sebelum menyimpan.
                    </div>

                    @if($isEditable)
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                            <i class="fas fa-save"></i>
                            Simpan Semua Nilai
                        </button>
                    @else
                        <span class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gray-200 text-gray-500 text-sm font-semibold">
                            <i class="fas fa-lock"></i>
                            Pengisian Dikunci
                        </span>
                    @endif
                </div>
            </form>

        @else
            <div class="px-6 py-12 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center text-xl mb-4">
                    <i class="fas fa-users-slash"></i>
                </div>
                <h4 class="font-bold text-gray-700">Belum Ada Siswa</h4>
                <p class="text-sm text-gray-500 mt-1">
                    Tidak ditemukan siswa aktif pada kelas dan periode ini.
                </p>
            </div>
        @endif
    </section>

</div>
@endsection
