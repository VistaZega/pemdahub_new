<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rapor Mata Pelajaran Tambahan</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 22mm 18mm 20mm 18mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
            line-height: 1.5;
        }

        .header {
            text-align: center;
            border-bottom: 3px double #222;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .header h2 {
            font-size: 16px;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .header h3 {
            font-size: 13px;
            margin: 0;
        }

        .header p {
            margin: 3px 0 0;
            font-size: 10px;
        }

        .report-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin: 18px 0;
            text-transform: uppercase;
        }

        table.identity {
            width: 100%;
            margin-bottom: 18px;
        }

        table.identity td {
            padding: 3px 2px;
            vertical-align: top;
        }

        table.scores {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.scores th,
        table.scores td {
            border: 1px solid #555;
            padding: 7px;
            vertical-align: top;
        }

        table.scores th {
            background: #e8eee9;
            text-align: center;
            font-weight: bold;
        }

        .number {
            text-align: center;
            width: 35px;
        }

        .score {
            text-align: center;
            width: 65px;
        }

        .signatures {
            width: 100%;
            margin-top: 45px;
            page-break-inside: avoid;
        }

        .signatures td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 5px;
        }

        .signature-space {
            height: 65px;
        }

        .student-page {
            page-break-after: always;
        }

        .student-page:last-child {
            page-break-after: auto;
        }

        .small {
            font-size: 10px;
        }
    </style>
</head>

<body>

    @foreach ($students as $student)

        <div class="student-page">

            <div class="header">
                <h2>{{ $schoolName }}</h2>
                <h3>RAPOR MATA PELAJARAN TAMBAHAN</h3>
                <p>Dokumen Hasil Pembelajaran Peserta Didik</p>
            </div>

            <div class="report-title">
                Laporan Hasil Belajar
            </div>

            <table class="identity">
                <tr>
                    <td width="22%">Nama Peserta Didik</td>
                    <td width="3%">:</td>
                    <td width="35%"><strong>{{ $student->full_name }}</strong></td>
                    <td width="17%">Kelas</td>
                    <td width="3%">:</td>
                    <td>{{ data_get($period, 'classroom.name', '-') }}</td>
                </tr>
                <tr>
                    <td>Tahun Pelajaran</td>
                    <td>:</td>
                    <td>
                        {{ data_get($period, 'semester.academicYear.name', '-') }}
                    </td>
                    <td>Semester</td>
                    <td>:</td>
                    <td>{{ data_get($period, 'semester.name', '-') }}</td>
                </tr>
            </table>

            <strong>CAPAIAN MATA PELAJARAN TAMBAHAN</strong>

            <table class="scores">
                <thead>
                    <tr>
                        <th class="number">No.</th>
                        <th>Nama Mata Pelajaran</th>
                        <th class="score">Nilai Akhir</th>
                        <th>Deskripsi Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subjects as $index => $subject)
                            @php
                                $score = $scores[$subject->id]->get($student->id) ?? null;
                            @endphp

                            <tr>
                                <td class="number">{{ $index + 1 }}</td>
                                <td>{{ $subject->subject_name }}</td>
                                <td class="score">
                                    {{ $score?->final_score !== null
                        ? number_format((float) $score->final_score, 2, ',', '.')
                        : '-' }}
                                </td>
                                <td>
                                    {{ $score?->competency_description ?? '-' }}
                                </td>
                            </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="signatures">
                <tr>
                    <td>
                        Mengetahui,<br>
                        Orang Tua/Wali
                        <div class="signature-space"></div>
                        (................................)
                    </td>

                    <td>
                        Wali Kelas
                        <div class="signature-space"></div>
                        <strong>
                            {{ $homeroomTeacher->name ?? '................................' }}
                        </strong>
                    </td>

                    <td>
                        Mengetahui,<br>
                        Kepala Sekolah
                        <div class="signature-space"></div>
                        (................................)
                    </td>
                </tr>
            </table>

            <p class="small">
                Dokumen ini merupakan laporan hasil belajar mata pelajaran tambahan.
            </p>

        </div>

    @endforeach

</body>

</html>
