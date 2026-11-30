@php
    $student = $passport['student'];
    $school = $student->school;
    $schoolName = strtoupper($school->name ?? 'PERGURUAN PEMBDA NIAS');
    $city = $school->city ?? 'Gunungsitoli';
    $principalName = $school->principal_name ?? 'Kepala Sekolah';
    $certNumber = $passport['cert_number'];
    $birthPlace = $student->birth_place ?? '-';
    $birthDate = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transkrip Kompetensi — {{ $student->full_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: "DejaVu Serif", Georgia, serif;
            background-color: #f7f1de;
            color: #111827;
            font-size: 9pt;
            margin: 0;
            padding: 0;
        }
        .page-wrap {
            position: relative;
            padding: 6px 10px;
        }
        .watermark {
            position: fixed;
            top: 48%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 310px;
            opacity: 0.08;
            z-index: 0;
        }
        .content {
            position: relative;
            z-index: 1;
        }
        .doc-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .doc-header h1 {
            font-size: 13.5pt;
            font-weight: bold;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .doc-header h2 {
            font-size: 12pt;
            font-weight: bold;
            margin: 2px 0 0;
            letter-spacing: 1px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .bio-wrapper td {
            vertical-align: top;
        }
        .student-photo {
            width: 78px;
            height: 102px;
            object-fit: cover;
            border: 1px solid #475569;
            background: #fff;
        }
        .bio-table td {
            padding: 1.5px 4px;
            font-size: 8.5pt;
        }
        .transcript-table {
            margin-top: 10px;
            border-top: 1.5px solid #111827;
            border-bottom: 1.5px solid #111827;
        }
        .transcript-table thead {
            display: table-header-group;
        }
        .transcript-table tr {
            page-break-inside: avoid;
        }
        .transcript-table thead th {
            border-bottom: 1px solid #111827;
            padding: 5px 4px;
            font-size: 8.5pt;
            text-align: left;
        }
        .transcript-table tbody td {
            padding: 3.5px 4px;
            font-size: 8.3pt;
            vertical-align: top;
        }
        .section-row td {
            font-weight: bold;
            padding-top: 7px !important;
            padding-bottom: 3px !important;
            color: #0f172a;
        }
        .subtotal-row td {
            border-top: 1px solid #64748b;
            font-weight: bold;
            padding-top: 4px !important;
            padding-bottom: 4px !important;
        }
        .summary-box {
            margin-top: 12px;
            font-size: 8.5pt;
            line-height: 1.45;
            page-break-inside: avoid;
        }
        .footer-sig {
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .footer-sig td {
            vertical-align: bottom;
            font-size: 8.5pt;
        }
        .sig-space {
            height: 42px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .qr-box {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 3px;
            display: inline-block;
        }
    </style>
</head>
<body>
    @if(!empty($assets['logo_data_uri']))
        <img src="{{ $assets['logo_data_uri'] }}" class="watermark" alt="Watermark">
    @endif

    <div class="page-wrap">
        <div class="content">
            {{-- Header --}}
            <div class="doc-header">
                <h1>YAYASAN PERGURUAN PEMBDA NIAS &bull; {{ $schoolName }}</h1>
                <h2>DAFTAR PORTOFOLIO KEAHLIAN &amp; CAPAIAN SISWA</h2>
            </div>

            {{-- Biodata + Photo --}}
            <table class="bio-wrapper">
                <tr>
                    <td style="width: 92px;">
                        @if(!empty($assets['photo_data_uri']))
                            <img src="{{ $assets['photo_data_uri'] }}" class="student-photo" alt="Foto">
                        @endif
                    </td>
                    <td>
                        <table class="bio-table">
                            <tr>
                                <td style="width: 90px;">Nama</td>
                                <td style="width: 8px;">:</td>
                                <td style="width: 195px;"><strong>{{ $student->full_name }}</strong></td>
                                <td style="width: 92px;">Unit Sekolah</td>
                                <td style="width: 8px;">:</td>
                                <td><strong>{{ $school->name ?? '-' }}</strong></td>
                            </tr>
                            <tr>
                                <td>NIS / NISN</td>
                                <td>:</td>
                                <td><strong>{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</strong></td>
                                <td>Program / Jurusan</td>
                                <td>:</td>
                                <td><strong>{{ $student->major->name ?? 'Umum' }}</strong></td>
                            </tr>
                            <tr>
                                <td>Tempat Lahir</td>
                                <td>:</td>
                                <td>{{ $birthPlace }}</td>
                                <td>Kelas</td>
                                <td>:</td>
                                <td>{{ $passport['classroom_name'] }}</td>
                            </tr>
                            <tr>
                                <td>Tanggal Lahir</td>
                                <td>:</td>
                                <td>{{ $birthDate }}</td>
                                <td>Nomor Dokumen</td>
                                <td>:</td>
                                <td style="font-family: 'DejaVu Sans', sans-serif; font-weight: bold; white-space: nowrap;">{{ $certNumber }}</td>
                            </tr>
                            <tr>
                                <td>Tanggal Terbit</td>
                                <td>:</td>
                                <td>{{ now()->translatedFormat('d F Y') }}</td>
                                <td>Status Verifikasi</td>
                                <td>:</td>
                                <td><strong>Resmi Terverifikasi</strong></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            {{-- Core Skills Strip (Industry Scannable) --}}
            @if($passport['skill_tags']->isNotEmpty())
            <div style="margin-top: 8px; padding: 5px 8px; border: 1px solid #cbd5e1; background: #fffdf5; font-size: 8.2pt;">
                <strong>Keahlian &amp; Kompetensi Utama :</strong>
                {{ $passport['skill_tags']->implode(' • ') }}
            </div>
            @endif

            {{-- Main Competency Transcript Table --}}
            <table class="transcript-table">
                <thead>
                    <tr>
                        <th style="width: 28px;">No.</th>
                        <th style="width: 115px;">Kode / Kategori</th>
                        <th>Kompetensi / Sertifikat / Pengalaman</th>
                        <th style="width: 75px; text-align: center;">Capaian</th>
                        <th style="width: 78px; text-align: right;">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowNo = 1; @endphp

                    {{-- A. Sertifikat Kompetensi LMS --}}
                    <tr class="section-row">
                        <td colspan="5">A. Sertifikat Kompetensi Pembelajaran Digital (LMS)</td>
                    </tr>
                    @forelse($passport['certificates'] as $cert)
                    <tr>
                        <td>{{ $rowNo++ }}</td>
                        <td style="font-family: 'DejaVu Sans', sans-serif;">{{ $cert->certificate_code }}</td>
                        <td>{{ $cert->title ?: ($cert->course->course_name ?? 'Sertifikat LMS') }}</td>
                        <td style="text-align: center;">{{ $cert->final_score ? number_format($cert->final_score, 1) : 'Lulus' }}</td>
                        <td style="text-align: right;">{{ $cert->issued_at ? $cert->issued_at->format('d/m/Y') : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="font-style: italic; color: #64748b;">Belum ada sertifikat LMS yang diklaim.</td>
                    </tr>
                    @endforelse

                    {{-- B. Pengalaman Industri / PKL DUDI --}}
                    @if($passport['pkl_placements']->isNotEmpty())
                    <tr class="section-row">
                        <td colspan="5">B. Praktik Kerja Lapangan (PKL / Mitra Industri DUDI)</td>
                    </tr>
                    @foreach($passport['pkl_placements'] as $pkl)
                    <tr>
                        <td>{{ $rowNo++ }}</td>
                        <td>PKL DUDI</td>
                        <td>
                            <strong>{{ $pkl->dudi->name ?? $pkl->company_name ?? 'Mitra Industri' }}</strong>
                            ({{ $pkl->approved_logs_count ?? 0 }} logbook terverifikasi)
                            @if($pkl->grade_record)
                                <br><span style="font-size: 7.5pt; color: #334155;">Evaluasi Industri — Disiplin: {{ $pkl->grade_record->score_discipline ?? '-' }}, Kerja Tim: {{ $pkl->grade_record->score_teamwork ?? '-' }}, Teknis: {{ $pkl->grade_record->score_technical ?? '-' }}, K3: {{ $pkl->grade_record->score_safety ?? '-' }}</span>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $pkl->grade_record?->score_average ? number_format($pkl->grade_record->score_average, 1) : 'Aktif' }}</td>
                        <td style="text-align: right;">{{ $pkl->start_date ? $pkl->start_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    @endforeach
                    @endif

                    {{-- C. Prestasi & Pengembangan Diri --}}
                    <tr class="section-row">
                        <td colspan="5">C. Prestasi Juara, Ekstrakurikuler &amp; Proyek Simulator Lab</td>
                    </tr>
                    @foreach($passport['achievements'] as $ach)
                    <tr>
                        <td>{{ $rowNo++ }}</td>
                        <td>Prestasi ({{ $ach->level ?? 'Umum' }})</td>
                        <td>{{ $ach->title }} {{ $ach->rank ? '— ' . $ach->rank : '' }}</td>
                        <td style="text-align: center;">Terverifikasi</td>
                        <td style="text-align: right;">{{ $ach->achievement_date ? $ach->achievement_date->format('d/m/Y') : '-' }}</td>
                    </tr>
                    @endforeach
                    @foreach($passport['extracurriculars'] as $ex)
                    <tr>
                        <td>{{ $rowNo++ }}</td>
                        <td>Ekstrakurikuler</td>
                        <td>{{ $ex->extracurricular->name ?? 'Ekstrakurikuler Sekolah' }}</td>
                        <td style="text-align: center;">{{ ucfirst($ex->status ?? 'Aktif') }}</td>
                        <td style="text-align: right;">-</td>
                    </tr>
                    @endforeach
                    @foreach($passport['sim_projects'] as $sim)
                    <tr>
                        <td>{{ $rowNo++ }}</td>
                        <td>SimLab ({{ strtoupper($sim->board_type) }})</td>
                        <td>{{ $sim->title }}</td>
                        <td style="text-align: center;">Selesai</td>
                        <td style="text-align: right;">{{ $sim->updated_at ? $sim->updated_at->format('d/m/Y') : '-' }}</td>
                    </tr>
                    @endforeach
                    @if($passport['achievements']->isEmpty() && $passport['extracurriculars']->isEmpty() && $passport['sim_projects']->isEmpty())
                    <tr>
                        <td colspan="5" style="font-style: italic; color: #64748b;">Belum ada catatan prestasi/ekstrakurikuler/proyek simulator tambahan.</td>
                    </tr>
                    @endif

                    <tr class="subtotal-row">
                        <td colspan="3" style="text-align: right;">Total Item Kompetensi Tercatat :</td>
                        <td colspan="2" style="text-align: right;">{{ $rowNo - 1 }} Item</td>
                    </tr>
                </tbody>
            </table>

            {{-- Project Akhir / Penelitian Ilmiah Summary --}}
            <div class="summary-box">
                @if($passport['final_projects']->isNotEmpty())
                    @php $mainProj = $passport['final_projects']->first(); @endphp
                    <div><strong>Judul {{ $mainProj->type === 'penelitian_ilmiah' ? 'Penelitian Ilmiah' : 'Project Akhir Kejuruan' }} :</strong></div>
                    <div style="margin-top: 2px;">{{ $mainProj->title }}</div>
                    <div style="margin-top: 4px;">
                        <strong>Status / Tahap</strong> = {{ strtoupper($mainProj->current_stage ?? $mainProj->status ?? 'Aktif') }}
                        @if($mainProj->grade)
                            &nbsp;&nbsp;&bull;&nbsp;&nbsp; <strong>Nilai Akhir</strong> = {{ $mainProj->grade }}
                        @endif
                    </div>
                @else
                    <div><strong>Ringkasan Portofolio :</strong></div>
                    <div>Sertifikat LMS: {{ $passport['summary']['certificates_count'] }} &bull; Prestasi: {{ $passport['summary']['achievements_count'] }} &bull; Proyek: {{ $passport['summary']['projects_count'] }} &bull; PKL: {{ $passport['summary']['pkl_count'] }}</div>
                @endif
            </div>

            {{-- Footer Signatures + Center QR --}}
            <table class="footer-sig">
                <tr>
                    <td style="width: 37%;">
                        <div>Wakil Kepala / Ketua Jurusan,</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">Tim Akademik &amp; Kejuruan</div>
                        <div style="font-size: 8pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
                    </td>
                    <td style="width: 26%; text-align: center;">
                        @if(!empty($assets['qr_data_uri']))
                            <div class="qr-box">
                                <img src="{{ $assets['qr_data_uri'] }}" style="width: 72px; height: 72px;" alt="QR Verifikasi">
                            </div>
                        @endif
                        <div style="font-size: 7pt; color: #475569; margin-top: 2px;">Scan Verifikasi Resmi</div>
                    </td>
                    <td style="width: 37%; padding-left: 18px;">
                        <div>{{ $city }}, {{ now()->translatedFormat('d F Y') }}</div>
                        <div>Kepala Sekolah,</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $principalName }}</div>
                        <div style="font-size: 8pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
