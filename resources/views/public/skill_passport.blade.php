<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Digital Skill Passport — {{ $passport['student']->full_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            .no-print { display: none !important; }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .passport-sheet {
                border: 3px double #b45309 !important;
                outline: 1px solid #0f172a !important;
                outline-offset: -8px !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen py-8 px-4">
    <div class="max-w-5xl mx-auto space-y-5">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 rounded-2xl px-5 py-4 shadow-xs">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <i class="fas fa-shield-alt text-lg"></i>
                </div>
                <div>
                    <p class="text-xs font-extrabold text-emerald-950 uppercase tracking-wider">Verifikasi Keaslian Berhasil</p>
                    <p class="text-xs text-emerald-800">Portofolio &amp; sertifikat kompetensi ini sah dan terhubung langsung dengan basis data resmi Perguruan PEMBDA.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('public.passport.transcript', ['student' => $passport['student']->id, 'token' => $passport['verification']['token']]) }}"
                   target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-black shadow-sm flex items-center gap-1.5">
                    <i class="fas fa-file-alt text-amber-400"></i> Daftar Portofolio Keahlian (PDF)
                </a>
                <a href="{{ route('public.passport.certificate', ['student' => $passport['student']->id, 'token' => $passport['verification']['token']]) }}"
                   target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 text-xs font-black shadow-sm flex items-center gap-1.5">
                    <i class="fas fa-award"></i> Piagam Portofolio Resmi (PDF)
                </a>
            </div>
        </div>

        @include('partials.skill_passport_card', ['passport' => $passport])
    </div>
</body>
</html>
