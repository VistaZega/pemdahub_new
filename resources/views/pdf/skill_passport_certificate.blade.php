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
    <title>Sertifikat Kompetensi — {{ $student->full_name }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body {
            font-family: "DejaVu Serif", Georgia, serif;
            background-color: #f7f1de;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .outer-frame {
            border: 2.5px solid #1e293b;
            padding: 4px;
            background-color: #f7f1de;
        }
        .inner-frame {
            border: 1px solid #92400e;
            padding: 18px 26px;
            position: relative;
            min-height: 168mm;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 320px;
            opacity: 0.08;
            z-index: 0;
        }
        .content {
            position: relative;
            z-index: 1;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .top-row td {
            vertical-align: top;
        }
        .qr-box {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 4px;
            display: inline-block;
        }
        .cert-num {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1e293b;
            text-align: right;
        }
        .title-block {
            text-align: center;
            margin-top: -12px;
            margin-bottom: 10px;
        }
        .cert-title {
            font-size: 23pt;
            font-weight: bold;
            letter-spacing: 3px;
            color: #0f172a;
            margin: 0;
        }
        .cert-subtitle {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            letter-spacing: 1px;
            color: #334155;
            margin: 4px 0 2px;
        }
        .school-name {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }
        .decree-line {
            font-size: 8.5pt;
            color: #475569;
            margin: 4px auto 0;
            max-width: 760px;
        }
        .stated-line {
            text-align: center;
            font-size: 10.5pt;
            font-style: italic;
            margin: 14px 0 6px;
            color: #1f2937;
        }
        .student-name {
            text-align: center;
            font-size: 22pt;
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
            margin: 4px 0 8px;
        }
        .identity-table {
            width: 440px;
            margin: 0 auto 12px;
            font-size: 9.5pt;
        }
        .identity-table td {
            padding: 2px 4px;
            color: #1f2937;
        }
        .body-paragraph {
            text-align: center;
            font-size: 10pt;
            line-height: 1.55;
            margin: 6px auto 10px;
            max-width: 820px;
            color: #1f2937;
        }
        .competency-highlight {
            text-align: center;
            font-size: 15pt;
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
            margin: 8px 0 10px;
        }
        .closing-line {
            text-align: center;
            font-size: 9.5pt;
            color: #334155;
            margin: 4px 0 14px;
        }
        .bottom-table {
            margin-top: 8px;
        }
        .bottom-table td {
            vertical-align: bottom;
        }
        .sig-cell {
            width: 36%;
            font-size: 9.5pt;
            color: #111827;
        }
        .photo-cell {
            width: 28%;
            text-align: center;
        }
        .student-photo {
            width: 82px;
            height: 106px;
            object-fit: cover;
            border: 1.5px solid #475569;
            background: #ffffff;
        }
        .sig-space {
            height: 44px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .digital-seal {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7.5pt;
            color: #065f46;
            border: 1px solid #10b981;
            background: #ecfdf5;
            padding: 2px 6px;
            display: inline-block;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    @if(!empty($assets['logo_data_uri']))
        <img src="{{ $assets['logo_data_uri'] }}" class="watermark" alt="Watermark">
    @endif

    <div class="outer-frame">
        <div class="inner-frame">
            <div class="content">
                {{-- Top Bar: QR Code & Certificate Number --}}
                <table class="top-row">
                    <tr>
                        <td style="width: 25%;">
                            @if(!empty($assets['qr_data_uri']))
                                <div class="qr-box">
                                    <img src="{{ $assets['qr_data_uri'] }}" style="width: 68px; height: 68px;" alt="QR">
                                </div>
                            @elseif(!empty($assets['logo_data_uri']))
                                <img src="{{ $assets['logo_data_uri'] }}" style="width: 56px; height: 56px;" alt="Logo">
                            @endif
                        </td>
                        <td style="width: 50%;"></td>
                        <td style="width: 25%;" class="cert-num">
                            Nomor : {{ $certNumber }}
                        </td>
                    </tr>
                </table>

                {{-- Title Header --}}
                <div class="title-block">
                    <h1 class="cert-title">CERTIFICATE</h1>
                    <p class="cert-subtitle">YAYASAN PERGURUAN PEMBDA NIAS</p>
                    <p class="school-name">{{ $schoolName }}</p>
                    <p class="decree-line">
                        Sertifikat Kompetensi &amp; Portofolio Digital Siswa (Digital Skill Passport) Terintegrasi Sistem Akademik PembdaHUB
                        @if($school?->npsn) &bull; NPSN: {{ $school->npsn }} @endif
                    </p>
                </div>

                <p class="stated-line">Dengan ini menerangkan bahwa :</p>

                <div class="student-name">{{ $student->full_name }}</div>

                <table class="identity-table">
                    <tr>
                        <td style="width: 170px;">Nomor Induk Siswa (NIS)</td>
                        <td style="width: 12px;">:</td>
                        <td><strong>{{ $student->nis ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td>NISN</td>
                        <td>:</td>
                        <td><strong>{{ $student->nisn ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td>Tempat, Tanggal Lahir</td>
                        <td>:</td>
                        <td>{{ $birthPlace }}, {{ $birthDate }}</td>
                    </tr>
                    <tr>
                        <td>Kelas / Rombongan Belajar</td>
                        <td>:</td>
                        <td>{{ $passport['classroom_name'] }}</td>
                    </tr>
                </table>

                <p class="body-paragraph">
                    Telah tercatat aktif dan menyelesaikan capaian kompetensi akademik, pembelajaran digital LMS
                    (<strong>{{ $passport['summary']['certificates_count'] }} sertifikat kompetensi</strong>),
                    karya/proyek pembelajaran (<strong>{{ $passport['summary']['projects_count'] }} proyek</strong>),
                    serta catatan prestasi &amp; praktik kerja lapangan (<strong>{{ $passport['summary']['pkl_count'] }} penempatan industri</strong>)
                    pada satuan pendidikan <strong>{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</strong> dalam bidang keahlian:
                </p>

                <div class="competency-highlight">
                    {{ $student->major->name ?? 'Pendidikan Menengah Umum &amp; Literasi Digital' }}
                </div>

                <p class="closing-line">
                    Keabsahan sertifikat ini dapat diverifikasi secara daring melalui pemindaian QR Code resmi pada dokumen ini.<br>
                    Diterbitkan di {{ $city }}, pada tanggal {{ now()->translatedFormat('d F Y') }}.
                </p>

                {{-- Bottom Row: Left Signature, Center Photo, Right Signature --}}
                <table class="bottom-table">
                    <tr>
                        <td class="sig-cell" style="padding-left: 16px;">
                            <div>Wakil Kepala Bidang Kurikulum /</div>
                            <div>Ketua Program Keahlian,</div>
                            <div class="sig-space">
                                <span class="digital-seal">Verified by PembdaHUB</span>
                            </div>
                            <div class="sig-name">Tim Kurikulum &amp; Kejuruan</div>
                            <div style="font-size: 8.5pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
                        </td>
                        <td class="photo-cell">
                            @if(!empty($assets['photo_data_uri']))
                                <img src="{{ $assets['photo_data_uri'] }}" class="student-photo" alt="Foto Siswa">
                            @endif
                        </td>
                        <td class="sig-cell" style="padding-left: 40px;">
                            <div>{{ $city }}, {{ now()->translatedFormat('d F Y') }}</div>
                            <div>Kepala Sekolah,</div>
                            <div class="sig-space">
                                <span class="digital-seal">Signed Digitally • {{ strtoupper(substr($passport['verification']['token'], 0, 8)) }}</span>
                            </div>
                            <div class="sig-name">{{ $principalName }}</div>
                            <div style="font-size: 8.5pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
