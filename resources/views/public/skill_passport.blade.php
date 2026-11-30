<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Digital Skill Passport — {{ $passport['student']->full_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen py-8 px-4">
    <div class="max-w-5xl mx-auto space-y-5">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <p class="text-xs font-extrabold text-emerald-900 uppercase tracking-wider">Verifikasi Keaslian Berhasil</p>
                    <p class="text-xs text-emerald-700">Portofolio digital ini sah dan terhubung langsung dengan basis data resmi Perguruan PEMBDA.</p>
                </div>
            </div>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold border border-emerald-300 shadow-xs cursor-pointer">
                <i class="fas fa-print mr-1"></i> Cetak / PDF
            </button>
        </div>

        @include('partials.skill_passport_card', ['passport' => $passport])
    </div>
</body>
</html>
