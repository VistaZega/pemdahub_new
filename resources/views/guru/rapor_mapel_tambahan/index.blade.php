@extends('layouts.guru')

@section('title', 'Rapor Mapel Tambahan')

@section('content')
@php
    $totalStudents = $summary['total_students'] ?? 0;
    $totalSubjects = $summary['total_subjects'] ?? 0;
    $expected = $summary['expected_scores'] ?? 0;
    $completed = $summary['completed_scores'] ?? 0;
    $missing = $summary['missing_scores'] ?? 0;
    $progress = $expected > 0 ? round(($completed / $expected) * 100) : 0;
    $isFinalized = $period && $period->isFinalized();
@endphp

<div class="max-w-7xl mx-auto space-y-6 pb-8">

    {{-- PAGE HEADER --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wider mb-2">
                <i class="fas fa-graduation-cap"></i>
                Akademik / Pengelolaan Rapor
            </div>

            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
                Rapor Mapel Tambahan
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Kelola mata pelajaran, nilai, dan deskripsi capaian kompetensi siswa.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Modul Akademik
            </span>
        </div>
    </div>

    {{-- NOTIFICATIONS --}}
    @if(session('success'))
        <div class="flex items-start gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
            <i class="fas fa-check-circle mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
            <div class="flex items-center gap-2 font-semibold text-sm mb-2">
                <i class="fas fa-exclamation-circle"></i>
                Periksa kembali data yang dimasukkan
            </div>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- CLASS AND SEMESTER SELECTION --}}
    <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                <i class="fas fa-sliders-h"></i>
            </div>
            <div>
                <h2 class="font-bold text-gray-800">Pilih Kelas dan Semester</h2>
                <p class="text-xs text-gray-500 mt-0.5">Tentukan periode rapor yang akan dikelola.</p>
            </div>
        </div>

        <div class="p-5">
            <form method="GET"
                  action="{{ route('guru.rapor-mapel-tambahan.index') }}"
                  class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label for="classroom_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        Kelas
                    </label>

                    <select name="classroom_id"
                            id="classroom_id"
                            onchange="this.form.semester_id.value=''; this.form.submit();"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Pilih kelas</option>

                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}"
                                @selected((string)$selectedClassroomId === (string)$classroom->id)>
                                {{ $classroom->class_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="semester_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        Semester
                    </label>

                    <select name="semester_id"
                            id="semester_id"
                            onchange="this.form.submit()"
                            @disabled(!$selectedClassroom)
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-gray-100 disabled:text-gray-400">
                        <option value="">Pilih semester</option>

                        @foreach($semesters as $semester)
                            <option value="{{ $semester->id }}"
                                @selected((string)$selectedSemesterId === (string)$semester->id)>
                                {{ $semester->semester_name ?? ('Semester ' . $semester->semester_number) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            @if($classrooms->isEmpty())
                <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                    <i class="fas fa-info-circle mr-2"></i>
                    Belum ada kelas yang ditugaskan kepada Anda sebagai wali kelas.
                </div>
            @endif
        </div>
    </section>

    {{-- EMPTY STATE: CLASS --}}
    @if(!$selectedClassroom)

        <section class="bg-white rounded-2xl border border-gray-200 p-10 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-4">
                <i class="fas fa-school"></i>
            </div>
            <h3 class="font-bold text-gray-800 text-lg">Pilih Kelas Terlebih Dahulu</h3>
            <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">
                Pilih kelas yang Anda walikan untuk mulai mengelola rapor mata pelajaran tambahan.
            </p>
        </section>

    {{-- EMPTY STATE: SEMESTER --}}
    @elseif(!$selectedSemesterId)

        <section class="bg-white rounded-2xl border border-gray-200 p-10 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <h3 class="font-bold text-gray-800 text-lg">Pilih Semester</h3>
            <p class="text-sm text-gray-500 mt-2">
                Pilih semester untuk menampilkan periode rapor
                <strong>{{ $selectedClassroom->class_name }}</strong>.
            </p>
        </section>

    @elseif($period)

        {{-- PERIOD IDENTITY --}}
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-5 md:p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 shrink-0 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl">
                            <i class="fas fa-school"></i>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">
                                Periode rapor aktif
                            </p>

                            <h2 class="text-xl font-bold text-gray-800 mt-1">
                                {{ $selectedClassroom->class_name }}
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                {{ $period->semester->semester_name ?? ('Semester ' . $period->semester->semester_number) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        @if($isFinalized)
                            <span class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 text-sm font-semibold">
                                <i class="fas fa-lock"></i>
                                Periode Difinalisasi
                            </span>

                            <a href="{{ route('guru.rapor-mapel-tambahan.export.class-word', $period) }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                                <i class="fas fa-file-word"></i>
                                Export Word Seluruh Kelas
                            </a>
                        @else
                            <span class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 text-sm font-semibold">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                Draft / Dalam Pengerjaan
                            </span>
                        @endif

                        @if(
        $period
        && in_array(
            preg_replace('/\\s+/', ' ', strtoupper(trim($selectedClassroom->class_name))),
            ['X TKR INDUSTRI', 'XI TKR INDUSTRI', 'XI TKR 1'],
            true
        )
        && in_array((int) $selectedClassroom->grade_level, [10, 11], true)
    )
        <a href="{{ route('guru.rapor-mapel-tambahan.fitness.edit', $period) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold shadow-sm transition">
            <i class="fas fa-heartbeat"></i>
            Input Kesamaptaan
        </a>
    @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- STATISTICS --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 md:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs md:text-sm text-gray-500 font-medium">Jumlah Siswa</span>
                    <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="text-2xl md:text-3xl font-bold text-gray-800 mt-3">
                    {{ $totalStudents }}
                </div>
                <p class="text-xs text-gray-400 mt-1">Siswa aktif di kelas</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 md:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs md:text-sm text-gray-500 font-medium">Mata Pelajaran</span>
                    <div class="w-9 h-9 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="text-2xl md:text-3xl font-bold text-gray-800 mt-3">
                    {{ $totalSubjects }}
                </div>
                <p class="text-xs text-gray-400 mt-1">Mapel tambahan aktif</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 md:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs md:text-sm text-gray-500 font-medium">Data Lengkap</span>
                    <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="text-2xl md:text-3xl font-bold text-emerald-600 mt-3">
                    {{ $completed }}
                </div>
                <p class="text-xs text-gray-400 mt-1">Nilai dan deskripsi terisi</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 md:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs md:text-sm text-gray-500 font-medium">Belum Lengkap</span>
                    <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                </div>
                <div class="text-2xl md:text-3xl font-bold text-amber-600 mt-3">
                    {{ $missing }}
                </div>
                <p class="text-xs text-gray-400 mt-1">Data perlu dilengkapi</p>
            </div>

        </section>

        {{-- COMPLETION PROGRESS --}}
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h3 class="font-bold text-gray-800">Progres Kelengkapan Rapor</h3>
                    <p class="text-xs text-gray-500 mt-1">Persentase data nilai dan deskripsi yang telah lengkap.</p>
                </div>

                <div class="text-2xl font-bold {{ $progress === 100 && $expected > 0 ? 'text-emerald-600' : 'text-gray-800' }}">
                    {{ $progress }}%
                </div>
            </div>

            <div class="w-full h-3 rounded-full bg-gray-100 overflow-hidden">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                     style="width: {{ $progress }}%"></div>
            </div>

            <div class="flex items-center justify-between mt-3 text-xs text-gray-500">
                <span>{{ number_format($completed) }} data lengkap</span>
                <span>{{ number_format($expected) }} total data</span>
            </div>
        </section>

        {{-- SUBJECT MANAGEMENT --}}
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">

            <div class="p-5 md:p-6 border-b border-gray-100">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800">Mata Pelajaran Tambahan</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Daftar mata pelajaran yang akan dimasukkan ke rapor siswa.
                            </p>
                        </div>
                    </div>

                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-gray-100 text-gray-600 text-xs font-semibold">
                        {{ $period->subjects->count() }} mata pelajaran
                    </span>
                </div>
            </div>

            {{-- ADD SUBJECT FORM --}}
            @if($period->isEditable())
                <div class="p-5 md:p-6 bg-gray-50/70 border-b border-gray-100">
                    <div class="mb-3">
                        <h4 class="text-sm font-bold text-gray-800">Tambah Mata Pelajaran</h4>
                        <p class="text-xs text-gray-500 mt-1">Masukkan nama mapel dan urutan tampilnya pada rapor.</p>
                    </div>

                    <form method="POST"
                          action="{{ route('guru.rapor-mapel-tambahan.subjects.store', $period) }}"
                          class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        @csrf

                        <div class="md:col-span-8">
                            <label class="block text-xs font-semibold text-gray-600 mb-2">
                                Nama Mata Pelajaran
                            </label>
                            <input type="text"
                                   name="subject_name"
                                   value="{{ old('subject_name') }}"
                                   maxlength="150"
                                   required
                                   placeholder="Contoh: Bahasa Inggris Tambahan"
                                   class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600 mb-2">
                                Urutan
                            </label>
                            <input type="number"
                                   name="display_order"
                                   min="0"
                                   value="{{ old('display_order', 0) }}"
                                   class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div class="md:col-span-2 flex items-end">
                            <button type="submit"
                                    class="w-full inline-flex justify-center items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                                <i class="fas fa-plus"></i>
                                Tambah
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- SUBJECT TABLE --}}
            @if($period->subjects->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 border-b border-gray-100">
                                <th class="px-5 py-3 text-left font-semibold w-16">No.</th>
                                <th class="px-5 py-3 text-left font-semibold">Mata Pelajaran</th>
                                <th class="px-5 py-3 text-center font-semibold w-24">Urutan</th>
                                <th class="px-5 py-3 text-center font-semibold w-32">Status</th>
                                <th class="px-5 py-3 text-right font-semibold w-48">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            @foreach($period->subjects->sortBy('display_order') as $subject)
                                <tr class="hover:bg-gray-50/70 transition">
                                    <td class="px-5 py-4 text-gray-400">
                                        {{ $loop->iteration }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-gray-800">
                                            {{ $subject->subject_name }}
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-center text-gray-600">
                                        {{ $subject->display_order }}
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        @if($subject->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gray-100 text-gray-500 text-xs font-semibold">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            @if($subject->is_active)
                                                <a href="{{ route('guru.rapor-mapel-tambahan.scores.edit', [$period, $subject]) }}"
                                                   class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition">
                                                    <i class="fas fa-edit"></i>
                                                    Input Nilai
                                                </a>
                                            @endif

                                            @if($period->isEditable())
                                                <button type="button"
                                                        onclick="document.getElementById('subject-edit-{{ $subject->id }}').classList.toggle('hidden')"
                                                        class="w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-600 transition"
                                                        title="Pengaturan mapel">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                @if($period->isEditable())
                                    <tr id="subject-edit-{{ $subject->id }}" class="hidden bg-emerald-50/40">
                                        <td colspan="5" class="px-5 py-5">
                                            <form method="POST"
                                                  action="{{ route('guru.rapor-mapel-tambahan.subjects.update', [$period, $subject]) }}"
                                                  class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                                @csrf
                                                @method('PUT')

                                                <div class="md:col-span-6">
                                                    <label class="block text-xs font-semibold text-gray-600 mb-2">Nama Mapel</label>
                                                    <input type="text"
                                                           name="subject_name"
                                                           value="{{ $subject->subject_name }}"
                                                           maxlength="150"
                                                           required
                                                           class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                                </div>

                                                <div class="md:col-span-2">
                                                    <label class="block text-xs font-semibold text-gray-600 mb-2">Urutan</label>
                                                    <input type="number"
                                                           name="display_order"
                                                           min="0"
                                                           value="{{ $subject->display_order }}"
                                                           class="w-full rounded-xl border-gray-300 text-sm">
                                                </div>

                                                <div class="md:col-span-2">
                                                    <label class="block text-xs font-semibold text-gray-600 mb-2">Status</label>
                                                    <select name="is_active"
                                                            class="w-full rounded-xl border-gray-300 text-sm">
                                                        <option value="1" @selected($subject->is_active)>Aktif</option>
                                                        <option value="0" @selected(!$subject->is_active)>Nonaktif</option>
                                                    </select>
                                                </div>

                                                <div class="md:col-span-2">
                                                    <button type="submit"
                                                            class="w-full px-3 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                        <i class="fas fa-save mr-1"></i>
                                                        Simpan
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center text-xl mb-4">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h4 class="font-bold text-gray-700">Belum Ada Mata Pelajaran</h4>
                    <p class="text-sm text-gray-500 mt-1 max-w-sm mx-auto">
                        Tambahkan mata pelajaran tambahan melalui formulir di atas untuk mulai mengisi nilai siswa.
                    </p>
                </div>
            @endif
        </section>

        {{-- EXPORT WORD PER SISWA --}}
        @if($isFinalized)
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i class="fas fa-file-word"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800">Export Rapor Per Siswa</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Unduh rapor mata pelajaran tambahan secara individual.
                            </p>
                        </div>
                    </div>
                </div>

                @if(isset($reportStudents) && $reportStudents->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 border-b border-gray-100">
                                    <th class="px-5 py-3 text-left font-semibold w-16">No.</th>
                                    <th class="px-5 py-3 text-left font-semibold">Nama Siswa</th>
                                    <th class="px-5 py-3 text-right font-semibold w-40">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($reportStudents as $student)
                                    <tr class="hover:bg-gray-50/70 transition">
                                        <td class="px-5 py-3 text-gray-400">
                                            {{ $loop->iteration }}
                                        </td>
                                        <td class="px-5 py-3 font-semibold text-gray-800">
                                            {{ $student->full_name }}
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <a href="{{ route('guru.rapor-mapel-tambahan.export.student-word', [$period, $student]) }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                                <i class="fas fa-file-word"></i>
                                                Download Word
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6 text-center text-sm text-gray-500">
                        Tidak ada siswa yang terdaftar pada periode ini.
                    </div>
                @endif
            </section>
        @endif

        {{-- FINALIZATION PANEL --}}
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-5 md:p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 rounded-xl {{ $isFinalized ? 'bg-blue-50 text-blue-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center">
                        <i class="fas {{ $isFinalized ? 'fa-lock' : 'fa-clipboard-check' }}"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800">Finalisasi Rapor</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Kontrol status penguncian periode rapor.</p>
                    </div>
                </div>

                @if($isFinalized)
                    <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-blue-800 text-sm mb-5">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-lock mt-0.5"></i>
                            <div>
                                <p class="font-semibold">Periode telah difinalisasi.</p>
                                <p class="text-xs mt-1 text-blue-700">
                                    Data nilai dan mata pelajaran terkunci. Buka kembali periode hanya jika memang diperlukan perbaikan.
                                </p>
                            </div>
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('guru.rapor-mapel-tambahan.period.reopen', $period) }}"
                          onsubmit="return confirm('Apakah Anda yakin ingin membuka kembali periode rapor ini?')"
                          class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Alasan Membuka Kembali Periode
                            </label>
                            <textarea name="reason"
                                      rows="3"
                                      minlength="10"
                                      maxlength="1000"
                                      required
                                      placeholder="Tuliskan alasan pembukaan kembali periode..."
                                      class="w-full rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('reason') }}</textarea>
                        </div>

                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold transition">
                            <i class="fas fa-unlock"></i>
                            Buka Kembali Periode
                        </button>
                    </form>
                @else
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-100 text-amber-800 text-sm mb-5">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-info-circle mt-0.5"></i>
                            <div>
                                <p class="font-semibold">Periode masih dalam status draft.</p>
                                <p class="text-xs mt-1 text-amber-700">
                                    Pastikan seluruh mata pelajaran sudah memiliki nilai dan deskripsi capaian kompetensi sebelum finalisasi.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">
                                {{ $missing }} data belum lengkap
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $completed }} dari {{ $expected }} data sudah lengkap.
                            </p>
                        </div>

                        <form method="POST"
                              action="{{ route('guru.rapor-mapel-tambahan.period.finalize', $period) }}"
                              onsubmit="return confirm('Finalisasi periode rapor ini? Data akan dikunci setelah proses berhasil.')">
                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    @disabled(!($summary['complete'] ?? false))
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white transition
                                    {{ ($summary['complete'] ?? false) ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-gray-300 cursor-not-allowed' }}">
                                <i class="fas fa-lock"></i>
                                Finalisasi Rapor
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </section>

    @endif
</div>
@endsection
