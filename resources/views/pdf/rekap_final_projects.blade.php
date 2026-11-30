<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Pengajuan Proyek Akhir</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; margin: 18px 20px; }
        h2 { margin: 0 0 4px 0; font-size: 14px; color: #1e3a8a; }
        p.sub { margin: 0 0 12px 0; font-size: 10px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; font-size: 9px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h2>Rekapitulasi Pengajuan Proyek Akhir Kompetensi</h2>
    <p class="sub">Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB | Total Data: {{ $projects->count() }}</p>
    <table>
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:14%;">No. Registrasi</th>
                <th style="width:14%;">Kelompok / Ketua</th>
                <th style="width:8%;">Jurusan / Kls</th>
                <th style="width:28%;">Judul Proyek</th>
                <th style="width:8%;">AI %</th>
                <th style="width:12%;">Pembimbing</th>
                <th style="width:12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $labels = \App\Models\FinalProject::getStatusLabels(); @endphp
            @foreach($projects as $i => $p)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->registration_number ?? '-' }}</td>
                    <td>
                        <strong>{{ $p->group_name ?: ($p->student->full_name ?? '-') }}</strong><br>
                        <span style="color:#64748b;">Ketua: {{ $p->student->full_name ?? '-' }} ({{ $p->members->count() ?: 1 }} org)</span>
                    </td>
                    <td>{{ $p->major_code ?? '-' }} {{ $p->grade_level ? '/ Kls ' . $p->grade_level : '' }}</td>
                    <td>{{ $p->title }}</td>
                    <td>{{ $p->similarity_score !== null ? number_format((float) $p->similarity_score, 0) . '%' : '-' }}</td>
                    <td>{{ $p->advisor->full_name ?? '-' }}</td>
                    <td>{{ $labels[$p->status] ?? $p->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
