<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Persetujuan Judul Proyek Akhir Kompetensi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.5; margin: 24px 32px; }
        .kop { border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 18px; text-align: center; }
        .kop h2 { margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop h1 { margin: 2px 0; font-size: 17px; text-transform: uppercase; color: #1e3a8a; }
        .kop p { margin: 0; font-size: 10px; color: #4b5563; }
        .title-box { text-align: center; margin-bottom: 16px; }
        .title-box h3 { margin: 0; font-size: 13px; text-transform: uppercase; text-decoration: underline; }
        .reg-badge { display: inline-block; margin-top: 6px; padding: 4px 12px; background: #eff6ff; border: 1px solid #1d4ed8; color: #1e3a8a; font-weight: bold; font-size: 11px; border-radius: 4px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.info td { padding: 5px 6px; vertical-align: top; }
        table.info td.label { width: 28%; font-weight: bold; color: #374151; }
        table.info td.colon { width: 2%; }
        table.members { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 14px; }
        table.members th, table.members td { border: 1px solid #9ca3af; padding: 6px 8px; text-align: left; font-size: 10px; }
        table.members th { background: #f3f4f6; font-weight: bold; text-transform: uppercase; }
        .ai-box { background: #f0fdf4; border: 1px solid #86efac; padding: 8px 12px; border-radius: 4px; margin-bottom: 16px; font-size: 10px; }
        .sign-table { width: 100%; margin-top: 26px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; padding-top: 8px; }
        .sign-space { height: 60px; }
        .footer-note { margin-top: 24px; font-size: 9px; color: #6b7280; border-top: 1px dashed #d1d5db; padding-top: 6px; text-align: center; }
    </style>
</head>
<body>
    <div class="kop">
        <h2>Yayasan Perguruan Pembda Nias</h2>
        <h1>{{ strtoupper($project->student->school->name ?? 'SMKS PEMBDA NIAS') }}</h1>
        <p>Sistem Informasi Proyek Akhir Kompetensi — Menjamin Keaslian, Kreativitas, dan Keberagaman Karya Siswa</p>
    </div>

    <div class="title-box">
        <h3>Lembar Persetujuan Judul Proyek Akhir Kompetensi</h3>
        <div class="reg-badge">
            No. Registrasi: {{ $project->registration_number ?? ('PAK/' . ($project->major_code ?? 'UMUM') . '/' . date('Y') . '/' . str_pad((string) $project->id, 3, '0', STR_PAD_LEFT)) }}
        </div>
    </div>

    <table class="info">
        <tr>
            <td class="label">Tahun Pelajaran</td>
            <td class="colon">:</td>
            <td>{{ $project->academicYear->year ?? date('Y') }}</td>
        </tr>
        <tr>
            <td class="label">Program Keahlian</td>
            <td class="colon">:</td>
            <td><strong>{{ $project->major_code ?? '-' }}</strong> {{ $project->grade_level ? '(Tingkat Kelas ' . $project->grade_level . ')' : '' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Kelompok</td>
            <td class="colon">:</td>
            <td>{{ $project->group_name ?? ('Kelompok ' . ($project->student->full_name ?? '-')) }}</td>
        </tr>
        <tr>
            <td class="label">Judul Proyek Akhir</td>
            <td class="colon">:</td>
            <td><strong>{{ $project->title }}</strong></td>
        </tr>
        <tr>
            <td class="label">Ide / Konsep Produk</td>
            <td class="colon">:</td>
            <td>{{ $project->product_idea ?: $project->abstract }}</td>
        </tr>
        <tr>
            <td class="label">Guru Pembimbing</td>
            <td class="colon">:</td>
            <td>{{ $project->advisor->full_name ?? 'Belum Ditugaskan' }}</td>
        </tr>
    </table>

    <strong style="font-size: 11px;">Daftar Anggota Kelompok:</strong>
    <table class="members">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 36%;">Nama Lengkap</th>
                <th style="width: 20%;">NISN / NIS</th>
                <th style="width: 22%;">Kelas</th>
                <th style="width: 16%;">Peran</th>
            </tr>
        </thead>
        <tbody>
            @forelse($project->members as $idx => $member)
                @php
                    $cls = $member->student?->currentClassroom?->first();
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $member->student->full_name ?? '-' }}</td>
                    <td>{{ $member->student->nisn ?? ($member->student->nis ?? '-') }}</td>
                    <td>{{ $cls->class_name ?? '-' }}</td>
                    <td>{{ $member->role === 'leader' ? 'Ketua Kelompok' : 'Anggota' }}</td>
                </tr>
            @empty
                <tr>
                    <td>1</td>
                    <td>{{ $project->student->full_name ?? '-' }}</td>
                    <td>{{ $project->student->nisn ?? ($project->student->nis ?? '-') }}</td>
                    <td>-</td>
                    <td>Ketua Kelompok</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($project->latestAiAnalysis)
        <div class="ai-box">
            <strong>Hasil Verifikasi Keaslian AI:</strong>
            Tingkat kesamaan keseluruhan <strong>{{ number_format((float) $project->latestAiAnalysis->overall_similarity, 0) }}%</strong>
            ({{ $project->latestAiAnalysis->decision_label }}) pada percobaan analisis ke-{{ $project->latestAiAnalysis->attempt_number }}.
        </div>
    @endif

    <p style="font-size: 10.5px;">
        Dengan diterbitkannya lembar persetujuan ini, kelompok di atas dinyatakan <strong>sah dan diizinkan</strong> untuk melanjutkan ke tahap penyusunan proposal lengkap serta bimbingan bersama Guru Pembimbing yang telah ditetapkan.
    </p>

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>
                Guru Pembimbing
                <div class="sign-space"></div>
                <strong><u>{{ $project->advisor->full_name ?? '........................................' }}</u></strong>
            </td>
            <td>
                Gunungsitoli, {{ ($project->approved_at ?? now())->translatedFormat('d F Y') }}<br>
                Admin / Ketua Program Keahlian
                <div class="sign-space"></div>
                <strong><u>{{ $project->approver->name ?? 'Panitia Proyek Akhir' }}</u></strong>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dicetak secara otomatis oleh Sistem PembdaHUB pada {{ now()->format('d/m/Y H:i') }} WIB. Lampirkan lembar ini pada berkas proposal proyek akhir.
    </div>
</body>
</html>
