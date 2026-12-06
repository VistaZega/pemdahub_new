<?php

namespace App\Services;

/**
 * Bank Icon Mata Pelajaran & Course terpusat untuk seluruh halaman PembdaHUB.
 * Setiap rumpun mapel memiliki 4-5 variasi ikon sub-pelajaran/bab alternatif
 * sehingga setiap Mapel dan Course otomatis memiliki penanda visual yang relevan.
 */
class SubjectIconBankService
{
    public static function resolve(?string $subjectName, ?string $courseTitle = null): array
    {
        $haystack = strtolower(trim(($subjectName ?? '') . ' ' . ($courseTitle ?? '')));

        foreach (self::bank() as $entry) {
            $matched = false;
            foreach ($entry['keywords'] as $kw) {
                if (str_contains($haystack, $kw)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                continue;
            }

            $chosen = $entry['variants'][0];
            $matchedSpecific = false;
            foreach ($entry['variants'] as $idx => $variant) {
                foreach ($variant['keywords'] as $vkw) {
                    if (str_contains($haystack, $vkw)) {
                        $chosen = $variant;
                        if ($idx > 0) {
                            $matchedSpecific = true;
                        }
                        break 2;
                    }
                }
            }

            // Jika judul course tidak menyebut sub-bab khusus, pilih variasi deterministik
            if (!$matchedSpecific && !empty(trim((string) $courseTitle)) && count($entry['variants']) > 1) {
                $hash = crc32(strtolower(trim((string) $courseTitle)));
                $chosen = $entry['variants'][$hash % count($entry['variants'])];
            }

            return [
                'key' => $entry['key'],
                'icon' => $chosen['icon'],
                'emoji' => $chosen['emoji'],
                'subTopic' => $chosen['subTopic'],
                'gradient' => $entry['gradient'],
                'badgeBg' => $entry['badgeBg'],
                'accentColor' => $entry['accentColor'],
                'category' => $entry['category'],
                'variants' => $entry['variants'],
            ];
        }

        return [
            'key' => 'umum',
            'icon' => 'fa-solid fa-graduation-cap',
            'emoji' => '🎓',
            'subTopic' => 'Pembelajaran Umum',
            'gradient' => 'from-blue-600 via-indigo-600 to-slate-800',
            'badgeBg' => 'bg-blue-50 text-blue-800 border-blue-200',
            'accentColor' => 'blue',
            'category' => 'Akademik Umum',
            'variants' => [
                ['subTopic' => 'Pembelajaran Umum', 'icon' => 'fa-solid fa-graduation-cap', 'emoji' => '🎓', 'keywords' => []],
                ['subTopic' => 'Modul & Materi', 'icon' => 'fa-solid fa-book-open', 'emoji' => '📘', 'keywords' => []],
                ['subTopic' => 'Proyek & Tugas', 'icon' => 'fa-solid fa-clipboard-check', 'emoji' => '📝', 'keywords' => []],
            ],
        ];
    }

    public static function bank(): array
    {
        return [
            [
                'key' => 'matematika',
                'category' => 'Eksak & Hitungan',
                'gradient' => 'from-emerald-600 via-teal-600 to-cyan-700',
                'badgeBg' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'accentColor' => 'emerald',
                'keywords' => ['matematika', 'math', 'aljabar', 'kalkulus', 'statistika', 'geometri', 'trigonometri'],
                'variants' => [
                    ['subTopic' => 'Aljabar & Hitungan', 'icon' => 'fa-solid fa-calculator', 'emoji' => '📐', 'keywords' => ['aljabar', 'hitung', 'persamaan', 'matriks', 'matematika']],
                    ['subTopic' => 'Geometri & Ruang', 'icon' => 'fa-solid fa-draw-polygon', 'emoji' => '🔺', 'keywords' => ['geometri', 'bangun', 'ruang', 'sudut']],
                    ['subTopic' => 'Statistika & Peluang', 'icon' => 'fa-solid fa-chart-column', 'emoji' => '📊', 'keywords' => ['statistika', 'peluang', 'probabilitas']],
                    ['subTopic' => 'Kalkulus & Grafik', 'icon' => 'fa-solid fa-square-root-variable', 'emoji' => '📈', 'keywords' => ['kalkulus', 'limit', 'turunan', 'integral']],
                    ['subTopic' => 'Trigonometri', 'icon' => 'fa-solid fa-wave-square', 'emoji' => '📏', 'keywords' => ['trigonometri', 'sinus', 'cosinus']],
                ],
            ],
            [
                'key' => 'bahasa_indonesia',
                'category' => 'Bahasa & Sastra',
                'gradient' => 'from-rose-600 via-red-600 to-pink-700',
                'badgeBg' => 'bg-rose-50 text-rose-800 border-rose-200',
                'accentColor' => 'rose',
                'keywords' => ['bahasa indonesia', 'b. indonesia', 'b.indonesia', 'bindo', 'sastra indonesia'],
                'variants' => [
                    ['subTopic' => 'Teks & Literasi', 'icon' => 'fa-solid fa-book-open-reader', 'emoji' => '📖', 'keywords' => ['teks', 'literasi', 'bacaan', 'indonesia']],
                    ['subTopic' => 'Menulis & Karya Ilmiah', 'icon' => 'fa-solid fa-pen-nib', 'emoji' => '✍️', 'keywords' => ['menulis', 'karya', 'ilmiah', 'artikel']],
                    ['subTopic' => 'Sastra & Puisi', 'icon' => 'fa-solid fa-feather-pointed', 'emoji' => '🪶', 'keywords' => ['sastra', 'puisi', 'cerpen', 'novel']],
                    ['subTopic' => 'Debat & Retorika', 'icon' => 'fa-solid fa-comments', 'emoji' => '🗣️', 'keywords' => ['debat', 'pidato', 'retorika']],
                ],
            ],
            [
                'key' => 'bahasa_inggris',
                'category' => 'Bahasa Asing',
                'gradient' => 'from-blue-600 via-indigo-600 to-sky-700',
                'badgeBg' => 'bg-blue-50 text-blue-800 border-blue-200',
                'accentColor' => 'blue',
                'keywords' => ['bahasa inggris', 'b. inggris', 'english', 'toefl', 'bing'],
                'variants' => [
                    ['subTopic' => 'Grammar & Reading', 'icon' => 'fa-solid fa-earth-americas', 'emoji' => '🌐', 'keywords' => ['grammar', 'reading', 'inggris', 'english']],
                    ['subTopic' => 'Speaking & Conversation', 'icon' => 'fa-solid fa-comment-dots', 'emoji' => '💬', 'keywords' => ['speaking', 'conversation', 'dialog']],
                    ['subTopic' => 'Listening & Audio', 'icon' => 'fa-solid fa-headphones', 'emoji' => '🎧', 'keywords' => ['listening', 'audio']],
                    ['subTopic' => 'Writing & Essay', 'icon' => 'fa-solid fa-file-pen', 'emoji' => '📝', 'keywords' => ['writing', 'essay', 'narrative']],
                ],
            ],
            [
                'key' => 'fisika',
                'category' => 'Sains Fisika',
                'gradient' => 'from-cyan-600 via-blue-600 to-indigo-800',
                'badgeBg' => 'bg-cyan-50 text-cyan-800 border-cyan-200',
                'accentColor' => 'cyan',
                'keywords' => ['fisika', 'physics', 'mekanika', 'termodinamika', 'optik'],
                'variants' => [
                    ['subTopic' => 'Atom & Fisika Modern', 'icon' => 'fa-solid fa-atom', 'emoji' => '⚛️', 'keywords' => ['atom', 'modern', 'fisika']],
                    ['subTopic' => 'Mekanika & Gerak', 'icon' => 'fa-solid fa-gauge-high', 'emoji' => '🚀', 'keywords' => ['mekanika', 'gerak', 'gaya', 'newton']],
                    ['subTopic' => 'Listrik & Magnet', 'icon' => 'fa-solid fa-magnet', 'emoji' => '🧲', 'keywords' => ['listrik', 'magnet', 'medan']],
                    ['subTopic' => 'Gelombang & Optik', 'icon' => 'fa-solid fa-prism', 'emoji' => '🔭', 'keywords' => ['gelombang', 'optik', 'cahaya']],
                ],
            ],
            [
                'key' => 'kimia',
                'category' => 'Sains Kimia',
                'gradient' => 'from-purple-600 via-violet-600 to-fuchsia-800',
                'badgeBg' => 'bg-purple-50 text-purple-800 border-purple-200',
                'accentColor' => 'purple',
                'keywords' => ['kimia', 'chemistry', 'stoikiometri', 'larutan'],
                'variants' => [
                    ['subTopic' => 'Reaksi & Laboratorium', 'icon' => 'fa-solid fa-flask-vial', 'emoji' => '🧪', 'keywords' => ['reaksi', 'lab', 'kimia', 'chemistry']],
                    ['subTopic' => 'Larutan & Asam Basa', 'icon' => 'fa-solid fa-droplet', 'emoji' => '💧', 'keywords' => ['larutan', 'asam', 'basa']],
                    ['subTopic' => 'Struktur Atom & Ikatan', 'icon' => 'fa-solid fa-cubes', 'emoji' => '⚗️', 'keywords' => ['atom', 'ikatan', 'molekul']],
                    ['subTopic' => 'Kimia Organik', 'icon' => 'fa-solid fa-vial-circle-check', 'emoji' => '🧬', 'keywords' => ['organik', 'karbon']],
                ],
            ],
            [
                'key' => 'biologi',
                'category' => 'Sains Biologi',
                'gradient' => 'from-emerald-700 via-green-600 to-teal-800',
                'badgeBg' => 'bg-green-50 text-green-800 border-green-200',
                'accentColor' => 'green',
                'keywords' => ['biologi', 'biology', 'genetika', 'ekosistem', 'anatomi'],
                'variants' => [
                    ['subTopic' => 'Sel & Genetika', 'icon' => 'fa-solid fa-dna', 'emoji' => '🧬', 'keywords' => ['sel', 'genetika', 'dna', 'biologi']],
                    ['subTopic' => 'Ekosistem & Tumbuhan', 'icon' => 'fa-solid fa-seedling', 'emoji' => '🌿', 'keywords' => ['ekosistem', 'tumbuhan', 'lingkungan']],
                    ['subTopic' => 'Anatomi & Fisiologi', 'icon' => 'fa-solid fa-heart-pulse', 'emoji' => '🫀', 'keywords' => ['anatomi', 'organ', 'fisiologi']],
                    ['subTopic' => 'Mikroorganisme', 'icon' => 'fa-solid fa-microscope', 'emoji' => '🔬', 'keywords' => ['mikro', 'bakteri', 'virus']],
                ],
            ],
            [
                'key' => 'ipa',
                'category' => 'Ilmu Pengetahuan Alam',
                'gradient' => 'from-teal-600 via-emerald-600 to-cyan-700',
                'badgeBg' => 'bg-teal-50 text-teal-800 border-teal-200',
                'accentColor' => 'teal',
                'keywords' => ['ipa', 'ilmu pengetahuan alam', 'sains', 'ipas'],
                'variants' => [
                    ['subTopic' => 'Sains & Eksperimen', 'icon' => 'fa-solid fa-flask', 'emoji' => '🔬', 'keywords' => ['eksperimen', 'ipa', 'sains']],
                    ['subTopic' => 'Bumi & Tata Surya', 'icon' => 'fa-solid fa-earth-asia', 'emoji' => '🪐', 'keywords' => ['bumi', 'tata surya', 'planet']],
                    ['subTopic' => 'Ekologi & Lingkungan', 'icon' => 'fa-solid fa-leaf', 'emoji' => '🍃', 'keywords' => ['ekologi', 'lingkungan']],
                    ['subTopic' => 'Materi & Energi', 'icon' => 'fa-solid fa-sun', 'emoji' => '☀️', 'keywords' => ['materi', 'energi']],
                ],
            ],
            [
                'key' => 'sosiologi',
                'category' => 'Sosiologi',
                'gradient' => 'from-amber-600 via-orange-600 to-yellow-700',
                'badgeBg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'accentColor' => 'amber',
                'keywords' => ['sosiologi', 'sociology', 'interaksi sosial', 'stratifikasi'],
                'variants' => [
                    ['subTopic' => 'Kelompok & Interaksi', 'icon' => 'fa-solid fa-people-group', 'emoji' => '👥', 'keywords' => ['kelompok', 'interaksi', 'sosiologi']],
                    ['subTopic' => 'Stratifikasi & Mobilitas', 'icon' => 'fa-solid fa-layer-group', 'emoji' => '📶', 'keywords' => ['stratifikasi', 'mobilitas']],
                    ['subTopic' => 'Penelitian Sosial', 'icon' => 'fa-solid fa-magnifying-glass-chart', 'emoji' => '🔍', 'keywords' => ['penelitian', 'survei']],
                    ['subTopic' => 'Perubahan Sosial', 'icon' => 'fa-solid fa-handshake-angle', 'emoji' => '🤝', 'keywords' => ['perubahan', 'konflik', 'budaya']],
                ],
            ],
            [
                'key' => 'geografi',
                'category' => 'Geografi',
                'gradient' => 'from-sky-600 via-cyan-600 to-blue-700',
                'badgeBg' => 'bg-sky-50 text-sky-800 border-sky-200',
                'accentColor' => 'sky',
                'keywords' => ['geografi', 'geography', 'peta', 'litosfer', 'atmosfer', 'hidrosfer'],
                'variants' => [
                    ['subTopic' => 'Bumi & Wilayah', 'icon' => 'fa-solid fa-globe', 'emoji' => '🗺️', 'keywords' => ['wilayah', 'bumi', 'geografi']],
                    ['subTopic' => 'Peta & Penginderaan Jauh', 'icon' => 'fa-solid fa-map-location-dot', 'emoji' => '📍', 'keywords' => ['peta', 'sig', 'lokasi']],
                    ['subTopic' => 'Iklim & Atmosfer', 'icon' => 'fa-solid fa-cloud-sun', 'emoji' => '🌦️', 'keywords' => ['iklim', 'cuaca', 'atmosfer']],
                    ['subTopic' => 'Litosfer & Mitigasi', 'icon' => 'fa-solid fa-mountain-sun', 'emoji' => '⛰️', 'keywords' => ['litosfer', 'gunung', 'bencana']],
                ],
            ],
            [
                'key' => 'ekonomi',
                'category' => 'Ekonomi & Akuntansi',
                'gradient' => 'from-green-700 via-emerald-600 to-teal-800',
                'badgeBg' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'accentColor' => 'emerald',
                'keywords' => ['ekonomi', 'akuntansi', 'bisnis', 'perbankan', 'keuangan'],
                'variants' => [
                    ['subTopic' => 'Ekonomi & Pasar', 'icon' => 'fa-solid fa-chart-line', 'emoji' => '💹', 'keywords' => ['pasar', 'inflasi', 'ekonomi']],
                    ['subTopic' => 'Akuntansi & Neraca', 'icon' => 'fa-solid fa-file-invoice-dollar', 'emoji' => '🧾', 'keywords' => ['akuntansi', 'neraca', 'jurnal']],
                    ['subTopic' => 'Perbankan & Keuangan', 'icon' => 'fa-solid fa-landmark', 'emoji' => '🏦', 'keywords' => ['bank', 'moneter', 'pajak']],
                    ['subTopic' => 'Perdagangan & Bisnis', 'icon' => 'fa-solid fa-store', 'emoji' => '🏪', 'keywords' => ['perdagangan', 'koperasi']],
                ],
            ],
            [
                'key' => 'ips',
                'category' => 'IPS & Sejarah',
                'gradient' => 'from-amber-700 via-amber-600 to-yellow-800',
                'badgeBg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'accentColor' => 'amber',
                'keywords' => ['ips', 'ilmu pengetahuan sosial', 'sejarah', 'history'],
                'variants' => [
                    ['subTopic' => 'Sejarah & Peradaban', 'icon' => 'fa-solid fa-landmark-dome', 'emoji' => '🏛️', 'keywords' => ['sejarah', 'peradaban', 'ips']],
                    ['subTopic' => 'Dinamika Masyarakat', 'icon' => 'fa-solid fa-users', 'emoji' => '👨‍👩‍👧‍👦', 'keywords' => ['masyarakat', 'sosial']],
                    ['subTopic' => 'Kronologi & Arsip', 'icon' => 'fa-solid fa-scroll', 'emoji' => '📜', 'keywords' => ['kronologi', 'kemerdekaan']],
                    ['subTopic' => 'Keruangan & Wilayah', 'icon' => 'fa-solid fa-compass', 'emoji' => '🧭', 'keywords' => ['wilayah', 'asean']],
                ],
            ],
            [
                'key' => 'agama',
                'category' => 'Pendidikan Agama',
                'gradient' => 'from-teal-700 via-emerald-700 to-green-900',
                'badgeBg' => 'bg-teal-50 text-teal-800 border-teal-200',
                'accentColor' => 'teal',
                'keywords' => ['agama', 'pak', 'pai', 'kristen', 'katolik', 'islam', 'hindu', 'buddha', 'rohani', 'budi pekerti'],
                'variants' => [
                    ['subTopic' => 'Iman & Budi Pekerti', 'icon' => 'fa-solid fa-hands-praying', 'emoji' => '🙏', 'keywords' => ['iman', 'budi', 'akhlak', 'agama']],
                    ['subTopic' => 'Kitab Suci & Tafsir', 'icon' => 'fa-solid fa-book-bible', 'emoji' => '📖', 'keywords' => ['kitab', 'alkitab', 'quran']],
                    ['subTopic' => 'Ibadah & Spiritualitas', 'icon' => 'fa-solid fa-place-of-worship', 'emoji' => '🕊️', 'keywords' => ['ibadah', 'doa']],
                    ['subTopic' => 'Toleransi & Kasih', 'icon' => 'fa-solid fa-heart', 'emoji' => '❤️', 'keywords' => ['toleransi', 'kasih']],
                ],
            ],
            [
                'key' => 'bk',
                'category' => 'Bimbingan Konseling',
                'gradient' => 'from-pink-600 via-rose-600 to-purple-700',
                'badgeBg' => 'bg-pink-50 text-pink-800 border-pink-200',
                'accentColor' => 'pink',
                'keywords' => ['bimbingan konseling', 'konseling', 'bk', 'karir'],
                'variants' => [
                    ['subTopic' => 'Konseling Pribadi', 'icon' => 'fa-solid fa-brain', 'emoji' => '🧠', 'keywords' => ['konseling', 'pribadi', 'bk']],
                    ['subTopic' => 'Perencanaan Karir', 'icon' => 'fa-solid fa-briefcase', 'emoji' => '💼', 'keywords' => ['karir', 'kuliah', 'kerja']],
                    ['subTopic' => 'Motivasi Belajar', 'icon' => 'fa-solid fa-star', 'emoji' => '🌟', 'keywords' => ['motivasi', 'belajar']],
                    ['subTopic' => 'Relasi & Empati', 'icon' => 'fa-solid fa-hand-holding-heart', 'emoji' => '🫶', 'keywords' => ['sosial', 'empati']],
                ],
            ],
            [
                'key' => 'kewirausahaan',
                'category' => 'Kewirausahaan',
                'gradient' => 'from-amber-500 via-orange-600 to-red-600',
                'badgeBg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'accentColor' => 'amber',
                'keywords' => ['kewirausahaan', 'pkk', 'kik', 'kreativitas', 'inovasi', 'produk kreatif', 'wirausaha'],
                'variants' => [
                    ['subTopic' => 'Ide & Inovasi Produk', 'icon' => 'fa-solid fa-lightbulb', 'emoji' => '💡', 'keywords' => ['ide', 'inovasi', 'kreativitas', 'kewirausahaan', 'kik', 'pkk']],
                    ['subTopic' => 'Rencana Bisnis', 'icon' => 'fa-solid fa-rocket', 'emoji' => '🚀', 'keywords' => ['bisnis', 'startup', 'usaha']],
                    ['subTopic' => 'Pemasaran Digital', 'icon' => 'fa-solid fa-bullhorn', 'emoji' => '📣', 'keywords' => ['pemasaran', 'marketing']],
                    ['subTopic' => 'Prototipe & Produksi', 'icon' => 'fa-solid fa-box-open', 'emoji' => '📦', 'keywords' => ['prototipe', 'produksi']],
                ],
            ],
            [
                'key' => 'olahraga',
                'category' => 'PJOK & Olahraga',
                'gradient' => 'from-orange-600 via-red-600 to-rose-700',
                'badgeBg' => 'bg-orange-50 text-orange-800 border-orange-200',
                'accentColor' => 'orange',
                'keywords' => ['olahraga', 'olah raga', 'pjok', 'penjas', 'penjaskes', 'jasmani', 'senam'],
                'variants' => [
                    ['subTopic' => 'Atletik & Kebugaran', 'icon' => 'fa-solid fa-person-running', 'emoji' => '🏃', 'keywords' => ['atletik', 'lari', 'pjok', 'olahraga']],
                    ['subTopic' => 'Permainan Bola', 'icon' => 'fa-solid fa-futbol', 'emoji' => '⚽', 'keywords' => ['bola', 'basket', 'voli']],
                    ['subTopic' => 'Latihan Kekuatan', 'icon' => 'fa-solid fa-dumbbell', 'emoji' => '🏋️', 'keywords' => ['kekuatan', 'senam']],
                    ['subTopic' => 'Kesehatan & P3K', 'icon' => 'fa-solid fa-kit-medical', 'emoji' => '🩹', 'keywords' => ['kesehatan', 'p3k']],
                ],
            ],
            [
                'key' => 'otomotif',
                'category' => 'Teknik Otomotif',
                'gradient' => 'from-red-700 via-rose-700 to-slate-900',
                'badgeBg' => 'bg-red-50 text-red-800 border-red-200',
                'accentColor' => 'red',
                'keywords' => ['otomotif', 'tkr', 'tsm', 'tbsm', 'kendaraan', 'sepeda motor', 'mesin', 'chasis', 'efi'],
                'variants' => [
                    ['subTopic' => 'Servis & Perawatan', 'icon' => 'fa-solid fa-wrench', 'emoji' => '🔧', 'keywords' => ['servis', 'perawatan', 'otomotif']],
                    ['subTopic' => 'Kendaraan Ringan (TKR)', 'icon' => 'fa-solid fa-car', 'emoji' => '🚗', 'keywords' => ['mobil', 'tkr', 'chasis']],
                    ['subTopic' => 'Sepeda Motor (TSM)', 'icon' => 'fa-solid fa-motorcycle', 'emoji' => '🏍️', 'keywords' => ['motor', 'tsm', 'tbsm']],
                    ['subTopic' => 'Sistem Mesin & Rem', 'icon' => 'fa-solid fa-gears', 'emoji' => '⚙️', 'keywords' => ['mesin', 'engine', 'rem']],
                ],
            ],
            [
                'key' => 'bangunan',
                'category' => 'Desain & Teknik Bangunan',
                'gradient' => 'from-slate-700 via-zinc-700 to-stone-900',
                'badgeBg' => 'bg-slate-100 text-slate-800 border-slate-300',
                'accentColor' => 'slate',
                'keywords' => ['bangunan', 'dpib', 'konstruksi', 'arsitektur', 'rab', 'cad', 'autocad', 'gedung', 'struktur'],
                'variants' => [
                    ['subTopic' => 'Konstruksi Gedung', 'icon' => 'fa-solid fa-building', 'emoji' => '🏗️', 'keywords' => ['konstruksi', 'gedung', 'bangunan', 'dpib']],
                    ['subTopic' => 'Gambar Teknik & CAD', 'icon' => 'fa-solid fa-compass-drafting', 'emoji' => '📐', 'keywords' => ['gambar', 'cad', 'autocad', 'denah']],
                    ['subTopic' => 'RAB & Penjadwalan', 'icon' => 'fa-solid fa-ruler-combined', 'emoji' => '📏', 'keywords' => ['rab', 'biaya', 'penjadwalan']],
                    ['subTopic' => 'Struktur & Beton', 'icon' => 'fa-solid fa-helmet-safety', 'emoji' => '👷', 'keywords' => ['struktur', 'beton', 'pondasi']],
                ],
            ],
            [
                'key' => 'elektronika',
                'category' => 'Teknik Elektronika',
                'gradient' => 'from-yellow-600 via-amber-600 to-orange-800',
                'badgeBg' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
                'accentColor' => 'amber',
                'keywords' => ['elektronika', 'tav', 'audio video', 'mikrokontroler', 'listrik', 'kelistrikan', 'sensor', 'pcb'],
                'variants' => [
                    ['subTopic' => 'Rangkaian & Listrik', 'icon' => 'fa-solid fa-bolt-lightning', 'emoji' => '⚡', 'keywords' => ['rangkaian', 'listrik', 'elektronika']],
                    ['subTopic' => 'Mikrokontroler & IoT', 'icon' => 'fa-solid fa-microchip', 'emoji' => '🔌', 'keywords' => ['mikrokontroler', 'arduino', 'iot']],
                    ['subTopic' => 'Audio & Video (TAV)', 'icon' => 'fa-solid fa-volume-high', 'emoji' => '🔊', 'keywords' => ['audio', 'video', 'tav']],
                    ['subTopic' => 'Daya & Tegangan', 'icon' => 'fa-solid fa-plug-circle-bolt', 'emoji' => '🔋', 'keywords' => ['daya', 'tegangan', 'trafo']],
                ],
            ],
            [
                'key' => 'komputer',
                'category' => 'Komputer & Informatika',
                'gradient' => 'from-indigo-700 via-slate-800 to-blue-950',
                'badgeBg' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                'accentColor' => 'indigo',
                'keywords' => ['komputer', 'informatika', 'tkj', 'tjkt', 'acp', 'axioo', 'jaringan', 'coding', 'pemrograman', 'basis data', 'rpl', 'tik'],
                'variants' => [
                    ['subTopic' => 'Komputasi & Pemrograman', 'icon' => 'fa-solid fa-laptop-code', 'emoji' => '💻', 'keywords' => ['komputer', 'informatika', 'coding', 'pemrograman']],
                    ['subTopic' => 'Jaringan & Mikrotik', 'icon' => 'fa-solid fa-network-wired', 'emoji' => '🌐', 'keywords' => ['jaringan', 'tkj', 'tjkt', 'mikrotik']],
                    ['subTopic' => 'Basis Data & Server', 'icon' => 'fa-solid fa-server', 'emoji' => '🗄️', 'keywords' => ['database', 'basis data', 'server']],
                    ['subTopic' => 'Hardware & Perakitan', 'icon' => 'fa-solid fa-microchip', 'emoji' => '🖥️', 'keywords' => ['hardware', 'acp', 'axioo']],
                    ['subTopic' => 'Keamanan Siber', 'icon' => 'fa-solid fa-shield-virus', 'emoji' => '🔐', 'keywords' => ['keamanan', 'cyber']],
                ],
            ],
            [
                'key' => 'ppkn',
                'category' => 'Pendidikan Pancasila',
                'gradient' => 'from-red-700 via-rose-700 to-amber-800',
                'badgeBg' => 'bg-red-50 text-red-800 border-red-200',
                'accentColor' => 'red',
                'keywords' => ['pancasila', 'ppkn', 'pkn', 'kewarganegaraan', 'konstitusi', 'uud'],
                'variants' => [
                    ['subTopic' => 'Pancasila & Konstitusi', 'icon' => 'fa-solid fa-shield-halved', 'emoji' => '🇮🇩', 'keywords' => ['pancasila', 'ppkn', 'pkn', 'uud']],
                    ['subTopic' => 'Hukum & Keadilan', 'icon' => 'fa-solid fa-scale-balanced', 'emoji' => '⚖️', 'keywords' => ['hukum', 'ham', 'keadilan']],
                    ['subTopic' => 'Demokrasi & Negara', 'icon' => 'fa-solid fa-flag', 'emoji' => '🏛️', 'keywords' => ['demokrasi', 'negara']],
                    ['subTopic' => 'Kebhinekaan', 'icon' => 'fa-solid fa-people-arrows', 'emoji' => '🤝', 'keywords' => ['bhinneka', 'persatuan']],
                ],
            ],
            [
                'key' => 'seni',
                'category' => 'Seni Budaya',
                'gradient' => 'from-fuchsia-600 via-pink-600 to-purple-700',
                'badgeBg' => 'bg-fuchsia-50 text-fuchsia-800 border-fuchsia-200',
                'accentColor' => 'fuchsia',
                'keywords' => ['seni', 'budaya', 'musik', 'rupa', 'tari', 'prakarya'],
                'variants' => [
                    ['subTopic' => 'Seni Rupa & Desain', 'icon' => 'fa-solid fa-palette', 'emoji' => '🎨', 'keywords' => ['rupa', 'lukis', 'seni', 'budaya']],
                    ['subTopic' => 'Seni Musik', 'icon' => 'fa-solid fa-music', 'emoji' => '🎵', 'keywords' => ['musik', 'lagu']],
                    ['subTopic' => 'Seni Tari & Teater', 'icon' => 'fa-solid fa-masks-theater', 'emoji' => '🎭', 'keywords' => ['tari', 'teater']],
                    ['subTopic' => 'Prakarya & Kriya', 'icon' => 'fa-solid fa-paintbrush', 'emoji' => '🖌️', 'keywords' => ['prakarya', 'kriya']],
                ],
            ],
        ];
    }
}
