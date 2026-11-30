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
            margin: 8mm;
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
            padding: 14px 24px;
            position: relative;
            height: 175mm;
            overflow: hidden;
            box-sizing: border-box;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 300px;
            opacity: 0.09;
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
            padding: 3px;
            display: inline-block;
        }
        .cert-num {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            font-weight: bold;
            color: #1e293b;
            text-align: right;
            white-space: nowrap;
        }
        .title-block {
            text-align: center;
            margin-top: -16px;
            margin-bottom: 8px;
        }
        .cert-title {
            font-size: 22pt;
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
            margin: 3px 0 2px;
        }
        .school-name {
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }
        .decree-line {
            font-size: 8pt;
            color: #475569;
            margin: 3px auto 0;
            max-width: 780px;
        }
        .stated-line {
            text-align: center;
            font-size: 10pt;
            font-style: italic;
            margin: 10px 0 4px;
            color: #1f2937;
        }
        .student-name {
            text-align: center;
            font-size: 20pt;
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
            margin: 2px 0 6px;
        }
        .identity-table {
            width: 460px;
            margin: 0 auto 8px;
            font-size: 9pt;
        }
        .identity-table td {
            padding: 1.5px 4px;
            color: #1f2937;
        }
        .body-paragraph {
            text-align: center;
            font-size: 9.5pt;
            line-height: 1.45;
            margin: 4px auto 6px;
            max-width: 820px;
            color: #1f2937;
        }
        .competency-highlight {
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
            margin: 6px 0 8px;
        }
        .closing-line {
            text-align: center;
            font-size: 9pt;
            color: #334155;
            margin: 2px 0 10px;
        }
        .bottom-table {
            margin-top: 4px;
        }
        .bottom-table td {
            vertical-align: bottom;
        }
        .sig-cell {
            width: 36%;
            font-size: 9pt;
            color: #111827;
        }
        .photo-cell {
            width: 28%;
            text-align: center;
        }
        .student-photo {
            width: 76px;
            height: 98px;
            object-fit: cover;
            border: 1.5px solid #475569;
            background: #ffffff;
        }
        .sig-space {
            height: 36px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .digital-seal {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7pt;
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
        <img src="{{ $assets['logo_data_uri'] }}" class="watermark" alt="Watermark Logo Yayasan">
    @endif

    <div class="outer-frame">
        <div class="inner-frame">
            <div class="content">
                {{-- Top Bar: QR Code & Certificate Number (Guaranteed Single Line) --}}
                <table class="top-row">
                    <tr>
                        <td style="width: 18%;">
                            @if(!empty($assets['qr_data_uri']))
                                <div class="qr-box">
                                    <img src="{{ $assets['qr_data_uri'] }}" style="width: 62px; height: 62px;" alt="QR">
                                </div>
                            @elseif(!empty($assets['logo_data_uri']))
                                <img src="{{ $assets['logo_data_uri'] }}" style="width: 54px; height: 54px;" alt="Logo Yayasan">
                            @endif
                        </td>
                        <td style="width: 27%;"></td>
                        <td style="width: 55%;" class="cert-num">
                            Nomor : {{ $certNumber }}
                        </td>
                    </tr>
                </table>

                {{-- Title Header --}}
                <div class="title-block">
                    <h1 class="cert-title" style="font-size: 19pt; letter-spacing: 2px;">PORTOFOLIO KOMPETENSI SISWA</h1>
                    <p class="cert-subtitle">YAYASAN PERGURUAN PEMBDA NIAS</p>
                    <p class="school-name">{{ $schoolName }}</p>
                    <p class="decree-line">
                        Dokumen Resmi Rekam Jejak Kompetensi, Proyek, Praktik Industri &amp; Prestasi Peserta Didik
                        @if($school?->npsn) &bull; NPSN: {{ $school->npsn }} @endif
                    </p>
                </div>

                <p class="stated-line">Dengan ini menerangkan bahwa peserta didik berikut :</p>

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
                    Tercatat aktif dan memiliki rekam jejak portofolio kompetensi pembelajaran digital
                    (<strong>{{ $passport['summary']['certificates_count'] }} sertifikat LMS</strong>),
                    karya/proyek pembelajaran (<strong>{{ $passport['summary']['projects_count'] }} proyek</strong>),
                    prestasi terverifikasi (<strong>{{ $passport['summary']['achievements_count'] }} prestasi</strong>),
                    serta pengalaman praktik industri (<strong>{{ $passport['summary']['pkl_count'] }} penempatan PKL</strong>)
                    di <strong>{{ $school->name ?? 'Yayasan Perguruan PEMBDA Nias' }}</strong> pada bidang keahlian:
                </p>

                <div class="competency-highlight">
                    {{ $student->major->name ?? 'Pendidikan Menengah Umum &amp; Literasi Digital' }}
                </div>

                <p class="closing-line">
                    Dokumen ini merupakan portofolio resmi capaian belajar siswa (bukan ijazah kelulusan). Rincian lengkap terlampir pada lembar Daftar Portofolio Keahlian.<br>
                    Diterbitkan di {{ $city }}, pada tanggal {{ now()->translatedFormat('d F Y') }}.
                </p>

                {{-- Bottom Row: Left Signature, Center Photo, Right Signature --}}
                <table class="bottom-table">
                    <tr>
                        <td class="sig-cell" style="padding-left: 16px;">
                            <div>Wakil Kepala Bidang Kurikulum /</div>
                            <div>Ketua Program Keahlian,</div>
                            <div class="sig-space">
                                <span class="digital-seal">Verified Digital Record</span>
                            </div>
                            <div class="sig-name">Tim Kurikulum &amp; Kejuruan</div>
                            <div style="font-size: 8pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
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
                                <span class="digital-seal">Signed • {{ strtoupper(substr($passport['verification']['token'], 0, 8)) }}</span>
                            </div>
                            <div class="sig-name">{{ $principalName }}</div>
                            <div style="font-size: 8pt; color: #475569;">{{ $school->name ?? 'Perguruan PEMBDA Nias' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
