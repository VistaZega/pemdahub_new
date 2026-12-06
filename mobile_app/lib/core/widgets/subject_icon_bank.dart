import 'package:flutter/material.dart';

class SubjectIconVariant {
  final String subTopic;
  final IconData icon;
  final List<String> keywords;

  const SubjectIconVariant({
    required this.subTopic,
    required this.icon,
    required this.keywords,
  });
}

class SubjectIconSpec {
  final String key;
  final String category;
  final IconData icon;
  final String matchedSubTopic;
  final Color color;
  final Color bgColor;
  final List<SubjectIconVariant> variants;

  const SubjectIconSpec({
    required this.key,
    required this.category,
    required this.icon,
    required this.matchedSubTopic,
    required this.color,
    required this.bgColor,
    required this.variants,
  });
}

class _SubjectBankEntry {
  final String key;
  final String category;
  final Color color;
  final List<String> keywords;
  final List<SubjectIconVariant> variants;

  const _SubjectBankEntry({
    required this.key,
    required this.category,
    required this.color,
    required this.keywords,
    required this.variants,
  });
}

/// Bank Icon terpusat untuk seluruh Mata Pelajaran & Course di PembdaHUB.
/// Setiap rumpun mapel memiliki 4-5 variasi ikon sub-pelajaran/bab alternatif.
class SubjectIconBank {
  SubjectIconBank._();

  static const List<_SubjectBankEntry> _bank = [
    // 1. Matematika
    _SubjectBankEntry(
      key: 'matematika',
      category: 'Matematika',
      color: Color(0xFF059669),
      keywords: ['matematika', 'math', 'aljabar', 'kalkulus', 'statistika', 'geometri', 'trigonometri'],
      variants: [
        SubjectIconVariant(subTopic: 'Aljabar & Hitungan', icon: Icons.calculate_rounded, keywords: ['aljabar', 'hitung', 'persamaan', 'matriks', 'matematika']),
        SubjectIconVariant(subTopic: 'Geometri & Ruang', icon: Icons.pentagon_outlined, keywords: ['geometri', 'bangun', 'ruang', 'sudut']),
        SubjectIconVariant(subTopic: 'Statistika & Peluang', icon: Icons.bar_chart_rounded, keywords: ['statistika', 'peluang', 'data', 'probabilitas']),
        SubjectIconVariant(subTopic: 'Kalkulus & Grafik', icon: Icons.show_chart_rounded, keywords: ['kalkulus', 'limit', 'turunan', 'integral', 'fungsi']),
        SubjectIconVariant(subTopic: 'Trigonometri', icon: Icons.change_history_rounded, keywords: ['trigonometri', 'sinus', 'cosinus', 'segitiga']),
      ],
    ),
    // 2. Bahasa Indonesia
    _SubjectBankEntry(
      key: 'bahasa_indonesia',
      category: 'Bahasa Indonesia',
      color: Color(0xFFE11D48),
      keywords: ['bahasa indonesia', 'b. indonesia', 'b.indonesia', 'bindo', 'sastra indonesia'],
      variants: [
        SubjectIconVariant(subTopic: 'Teks & Literasi', icon: Icons.menu_book_rounded, keywords: ['teks', 'literasi', 'bacaan', 'indonesia']),
        SubjectIconVariant(subTopic: 'Menulis & Karya Ilmiah', icon: Icons.edit_note_rounded, keywords: ['menulis', 'karya', 'ilmiah', 'artikel', 'esai']),
        SubjectIconVariant(subTopic: 'Sastra & Puisi', icon: Icons.auto_stories_rounded, keywords: ['sastra', 'puisi', 'cerpen', 'novel', 'drama']),
        SubjectIconVariant(subTopic: 'Debat & Retorika', icon: Icons.record_voice_over_rounded, keywords: ['debat', 'pidato', 'retorika', 'presentasi']),
      ],
    ),
    // 3. Bahasa Inggris
    _SubjectBankEntry(
      key: 'bahasa_inggris',
      category: 'Bahasa Inggris',
      color: Color(0xFF2563EB),
      keywords: ['bahasa inggris', 'b. inggris', 'english', 'toefl', 'bing'],
      variants: [
        SubjectIconVariant(subTopic: 'Bahasa Global & Reading', icon: Icons.translate_rounded, keywords: ['reading', 'grammar', 'inggris', 'english']),
        SubjectIconVariant(subTopic: 'Speaking & Conversation', icon: Icons.forum_rounded, keywords: ['speaking', 'conversation', 'dialog']),
        SubjectIconVariant(subTopic: 'Listening & Audio', icon: Icons.headphones_rounded, keywords: ['listening', 'audio', 'pronunciation']),
        SubjectIconVariant(subTopic: 'Writing & Essay', icon: Icons.history_edu_rounded, keywords: ['writing', 'essay', 'letter', 'narrative']),
      ],
    ),
    // 4. Fisika
    _SubjectBankEntry(
      key: 'fisika',
      category: 'Fisika',
      color: Color(0xFF0284C7),
      keywords: ['fisika', 'physics', 'mekanika', 'termodinamika', 'optik'],
      variants: [
        SubjectIconVariant(subTopic: 'Atom & Fisika Modern', icon: Icons.science_rounded, keywords: ['atom', 'modern', 'kuantum', 'fisika']),
        SubjectIconVariant(subTopic: 'Mekanika & Gerak', icon: Icons.speed_rounded, keywords: ['mekanika', 'gerak', 'gaya', 'kecepatan', 'newton']),
        SubjectIconVariant(subTopic: 'Listrik & Magnet', icon: Icons.bolt_rounded, keywords: ['listrik', 'magnet', 'medan', 'arus']),
        SubjectIconVariant(subTopic: 'Gelombang & Optik', icon: Icons.waves_rounded, keywords: ['gelombang', 'optik', 'cahaya', 'bunyi']),
      ],
    ),
    // 5. Kimia
    _SubjectBankEntry(
      key: 'kimia',
      category: 'Kimia',
      color: Color(0xFF9333EA),
      keywords: ['kimia', 'chemistry', 'stoikiometri', 'atom', 'larutan'],
      variants: [
        SubjectIconVariant(subTopic: 'Reaksi & Laboratorium', icon: Icons.biotech_rounded, keywords: ['reaksi', 'lab', 'kimia', 'chemistry']),
        SubjectIconVariant(subTopic: 'Larutan & Asam Basa', icon: Icons.water_drop_rounded, keywords: ['larutan', 'asam', 'basa', 'ph']),
        SubjectIconVariant(subTopic: 'Struktur Atom & Ikatan', icon: Icons.hub_rounded, keywords: ['atom', 'ikatan', 'molekul', 'periodik']),
        SubjectIconVariant(subTopic: 'Kimia Organik', icon: Icons.bubble_chart_rounded, keywords: ['organik', 'karbon', 'hidrokarbon']),
      ],
    ),
    // 6. Biologi
    _SubjectBankEntry(
      key: 'biologi',
      category: 'Biologi',
      color: Color(0xFF16A34A),
      keywords: ['biologi', 'biology', 'genetika', 'ekosistem', 'anatomi', 'sel'],
      variants: [
        SubjectIconVariant(subTopic: 'Sel & Genetika', icon: Icons.biotech_outlined, keywords: ['sel', 'genetika', 'dna', 'biologi']),
        SubjectIconVariant(subTopic: 'Ekosistem & Tumbuhan', icon: Icons.eco_rounded, keywords: ['ekosistem', 'tumbuhan', 'botani', 'lingkungan']),
        SubjectIconVariant(subTopic: 'Anatomi & Kesehatan', icon: Icons.favorite_rounded, keywords: ['anatomi', 'organ', 'fisiologi', 'pencernaan']),
        SubjectIconVariant(subTopic: 'Mikroorganisme', icon: Icons.coronavirus_rounded, keywords: ['mikro', 'bakteri', 'virus', 'jamur']),
      ],
    ),
    // 7. IPA
    _SubjectBankEntry(
      key: 'ipa',
      category: 'IPA',
      color: Color(0xFF0D9488),
      keywords: ['ipa', 'ilmu pengetahuan alam', 'sains', 'ipas'],
      variants: [
        SubjectIconVariant(subTopic: 'Sains & Eksperimen', icon: Icons.science_outlined, keywords: ['eksperimen', 'ilmiah', 'ipa', 'sains']),
        SubjectIconVariant(subTopic: 'Bumi & Tata Surya', icon: Icons.public_rounded, keywords: ['bumi', 'tata surya', 'planet', 'alam']),
        SubjectIconVariant(subTopic: 'Ekologi & Lingkungan', icon: Icons.park_rounded, keywords: ['ekologi', 'lingkungan', 'hayati']),
        SubjectIconVariant(subTopic: 'Materi & Energi', icon: Icons.wb_sunny_rounded, keywords: ['materi', 'energi', 'kalor']),
      ],
    ),
    // 8. Sosiologi
    _SubjectBankEntry(
      key: 'sosiologi',
      category: 'Sosiologi',
      color: Color(0xFFD97706),
      keywords: ['sosiologi', 'sociology', 'interaksi sosial', 'stratifikasi'],
      variants: [
        SubjectIconVariant(subTopic: 'Kelompok & Interaksi', icon: Icons.groups_rounded, keywords: ['kelompok', 'interaksi', 'masyarakat', 'sosiologi']),
        SubjectIconVariant(subTopic: 'Stratifikasi & Mobilitas', icon: Icons.stacked_line_chart_rounded, keywords: ['stratifikasi', 'mobilitas', 'kelas sosial']),
        SubjectIconVariant(subTopic: 'Penelitian Sosial', icon: Icons.manage_search_rounded, keywords: ['penelitian', 'survei', 'wawancara']),
        SubjectIconVariant(subTopic: 'Perubahan Sosial', icon: Icons.diversity_3_rounded, keywords: ['perubahan', 'konflik', 'integrasi', 'budaya']),
      ],
    ),
    // 9. Geografi
    _SubjectBankEntry(
      key: 'geografi',
      category: 'Geografi',
      color: Color(0xFF0EA5E9),
      keywords: ['geografi', 'geography', 'peta', 'litosfer', 'atmosfer', 'hidrosfer'],
      variants: [
        SubjectIconVariant(subTopic: 'Bumi & Wilayah', icon: Icons.travel_explore_rounded, keywords: ['wilayah', 'bumi', 'geografi']),
        SubjectIconVariant(subTopic: 'Peta & Penginderaan Jauh', icon: Icons.map_rounded, keywords: ['peta', 'sig', 'kartografi', 'lokasi']),
        SubjectIconVariant(subTopic: 'Iklim & Atmosfer', icon: Icons.cloud_rounded, keywords: ['iklim', 'cuaca', 'atmosfer', 'hujan']),
        SubjectIconVariant(subTopic: 'Litosfer & Mitigasi', icon: Icons.landscape_rounded, keywords: ['litosfer', 'gunung', 'gempa', 'bencana']),
      ],
    ),
    // 10. Ekonomi
    _SubjectBankEntry(
      key: 'ekonomi',
      category: 'Ekonomi',
      color: Color(0xFF15803D),
      keywords: ['ekonomi', 'akuntansi', 'bisnis', 'perbankan', 'keuangan'],
      variants: [
        SubjectIconVariant(subTopic: 'Ekonomi & Pasar', icon: Icons.trending_up_rounded, keywords: ['pasar', 'inflasi', 'makro', 'mikro', 'ekonomi']),
        SubjectIconVariant(subTopic: 'Akuntansi & Neraca', icon: Icons.account_balance_wallet_rounded, keywords: ['akuntansi', 'neraca', 'jurnal', 'kas']),
        SubjectIconVariant(subTopic: 'Perbankan & Keuangan', icon: Icons.account_balance_rounded, keywords: ['bank', 'moneter', 'investasi', 'pajak']),
        SubjectIconVariant(subTopic: 'Perdagangan & Bisnis', icon: Icons.storefront_rounded, keywords: ['perdagangan', 'ekspor', 'impor', 'koperasi']),
      ],
    ),
    // 11. IPS & Sejarah
    _SubjectBankEntry(
      key: 'ips',
      category: 'IPS & Sejarah',
      color: Color(0xFFB45309),
      keywords: ['ips', 'ilmu pengetahuan sosial', 'sejarah', 'history'],
      variants: [
        SubjectIconVariant(subTopic: 'Sejarah & Peradaban', icon: Icons.account_balance_outlined, keywords: ['sejarah', 'peradaban', 'kerajaan', 'ips']),
        SubjectIconVariant(subTopic: 'Dinamika Masyarakat', icon: Icons.people_alt_rounded, keywords: ['masyarakat', 'sosial', 'interaksi']),
        SubjectIconVariant(subTopic: 'Kronologi & Arsip', icon: Icons.history_rounded, keywords: ['kronologi', 'kemerdekaan', 'revolusi']),
        SubjectIconVariant(subTopic: 'Keruangan & Wilayah', icon: Icons.explore_rounded, keywords: ['wilayah', 'asean', 'benua']),
      ],
    ),
    // 12. Pendidikan Agama
    _SubjectBankEntry(
      key: 'agama',
      category: 'Pendidikan Agama',
      color: Color(0xFF0F766E),
      keywords: ['agama', 'pak', 'pai', 'kristen', 'katolik', 'islam', 'hindu', 'buddha', 'rohani', 'budi pekerti'],
      variants: [
        SubjectIconVariant(subTopic: 'Iman & Budi Pekerti', icon: Icons.volunteer_activism_rounded, keywords: ['iman', 'budi', 'akhlak', 'agama']),
        SubjectIconVariant(subTopic: 'Kitab Suci & Tafsir', icon: Icons.menu_book_outlined, keywords: ['kitab', 'alkitab', 'quran', 'tafsir', 'firman']),
        SubjectIconVariant(subTopic: 'Ibadah & Spiritualitas', icon: Icons.mosque_rounded, keywords: ['ibadah', 'doa', 'liturgi']),
        SubjectIconVariant(subTopic: 'Toleransi & Kasih', icon: Icons.handshake_rounded, keywords: ['toleransi', 'kasih', 'harmoni']),
      ],
    ),
    // 13. Bimbingan Konseling (BK)
    _SubjectBankEntry(
      key: 'bk',
      category: 'Bimbingan Konseling',
      color: Color(0xFFEC4899),
      keywords: ['bimbingan konseling', 'konseling', 'bk', 'karir'],
      variants: [
        SubjectIconVariant(subTopic: 'Konseling Pribadi', icon: Icons.psychology_rounded, keywords: ['konseling', 'pribadi', 'mental', 'bk']),
        SubjectIconVariant(subTopic: 'Perencanaan Karir', icon: Icons.work_outline_rounded, keywords: ['karir', 'kuliah', 'kerja', 'masa depan']),
        SubjectIconVariant(subTopic: 'Motivasi Belajar', icon: Icons.emoji_objects_rounded, keywords: ['motivasi', 'belajar', 'kebiasaan']),
        SubjectIconVariant(subTopic: 'Relasi & Empati', icon: Icons.support_agent_rounded, keywords: ['sosial', 'empati', 'teman']),
      ],
    ),
    // 14. Kewirausahaan (PKK / KIK)
    _SubjectBankEntry(
      key: 'kewirausahaan',
      category: 'Kewirausahaan',
      color: Color(0xFFF59E0B),
      keywords: ['kewirausahaan', 'pkk', 'kik', 'kreativitas', 'inovasi', 'produk kreatif', 'wirausaha'],
      variants: [
        SubjectIconVariant(subTopic: 'Ide & Inovasi Produk', icon: Icons.lightbulb_rounded, keywords: ['ide', 'inovasi', 'kreativitas', 'kewirausahaan', 'kik', 'pkk']),
        SubjectIconVariant(subTopic: 'Rencana Bisnis', icon: Icons.rocket_launch_rounded, keywords: ['bisnis', 'startup', 'bmc', 'usaha']),
        SubjectIconVariant(subTopic: 'Pemasaran Digital', icon: Icons.campaign_rounded, keywords: ['pemasaran', 'marketing', 'promosi', 'jual']),
        SubjectIconVariant(subTopic: 'Prototipe & Produksi', icon: Icons.inventory_2_rounded, keywords: ['prototipe', 'produksi', 'kemasan']),
      ],
    ),
    // 15. Olahraga (PJOK)
    _SubjectBankEntry(
      key: 'olahraga',
      category: 'Pendidikan Jasmani & Olahraga',
      color: Color(0xFFEA580C),
      keywords: ['olahraga', 'olah raga', 'pjok', 'penjas', 'penjaskes', 'jasmani', 'senam'],
      variants: [
        SubjectIconVariant(subTopic: 'Atletik & Kebugaran', icon: Icons.directions_run_rounded, keywords: ['atletik', 'lari', 'kebugaran', 'pjok', 'olahraga']),
        SubjectIconVariant(subTopic: 'Permainan Bola', icon: Icons.sports_soccer_rounded, keywords: ['bola', 'basket', 'voli', 'futsal']),
        SubjectIconVariant(subTopic: 'Latihan Kekuatan', icon: Icons.fitness_center_rounded, keywords: ['kekuatan', 'senam', 'otot']),
        SubjectIconVariant(subTopic: 'Kesehatan & P3K', icon: Icons.health_and_safety_rounded, keywords: ['kesehatan', 'p3k', 'gizi', 'renang']),
      ],
    ),
    // 16. Otomotif (TKR / TSM / TO)
    _SubjectBankEntry(
      key: 'otomotif',
      category: 'Teknik Otomotif',
      color: Color(0xFFDC2626),
      keywords: ['otomotif', 'tkr', 'tsm', 'tbsm', 'kendaraan', 'sepeda motor', 'mesin', 'chasis', 'efi'],
      variants: [
        SubjectIconVariant(subTopic: 'Servis & Perawatan', icon: Icons.build_rounded, keywords: ['servis', 'perawatan', 'tune up', 'otomotif']),
        SubjectIconVariant(subTopic: 'Kendaraan Ringan (TKR)', icon: Icons.directions_car_rounded, keywords: ['mobil', 'tkr', 'kendaraan ringan', 'chasis']),
        SubjectIconVariant(subTopic: 'Sepeda Motor (TSM)', icon: Icons.two_wheeler_rounded, keywords: ['motor', 'tsm', 'tbsm']),
        SubjectIconVariant(subTopic: 'Sistem Mesin & Rem', icon: Icons.settings_rounded, keywords: ['mesin', 'engine', 'rem', 'transmisi']),
      ],
    ),
    // 17. Bangunan (DPIB)
    _SubjectBankEntry(
      key: 'bangunan',
      category: 'Desain & Teknik Bangunan',
      color: Color(0xFF475569),
      keywords: ['bangunan', 'dpib', 'konstruksi', 'arsitektur', 'rab', 'cad', 'autocad', 'gedung', 'struktur'],
      variants: [
        SubjectIconVariant(subTopic: 'Konstruksi Gedung', icon: Icons.apartment_rounded, keywords: ['konstruksi', 'gedung', 'bangunan', 'dpib']),
        SubjectIconVariant(subTopic: 'Gambar Teknik & CAD', icon: Icons.architecture_rounded, keywords: ['gambar', 'cad', 'autocad', 'denah', 'arsitektur']),
        SubjectIconVariant(subTopic: 'RAB & Penjadwalan', icon: Icons.straighten_rounded, keywords: ['rab', 'biaya', 'penjadwalan', 'ukur']),
        SubjectIconVariant(subTopic: 'Struktur & Beton', icon: Icons.foundation_rounded, keywords: ['struktur', 'beton', 'pondasi']),
      ],
    ),
    // 18. Elektronika (TE / TAV)
    _SubjectBankEntry(
      key: 'elektronika',
      category: 'Teknik Elektronika',
      color: Color(0xFFCA8A04),
      keywords: ['elektronika', 'tav', 'audio video', 'mikrokontroler', 'listrik', 'kelistrikan', 'sensor', 'pcb'],
      variants: [
        SubjectIconVariant(subTopic: 'Rangkaian & Listrik', icon: Icons.electrical_services_rounded, keywords: ['rangkaian', 'listrik', 'elektronika', 'pcb']),
        SubjectIconVariant(subTopic: 'Mikrokontroler & IoT', icon: Icons.memory_rounded, keywords: ['mikrokontroler', 'arduino', 'iot', 'sensor']),
        SubjectIconVariant(subTopic: 'Audio & Video (TAV)', icon: Icons.speaker_rounded, keywords: ['audio', 'video', 'tav', 'amplifier']),
        SubjectIconVariant(subTopic: 'Daya & Tegangan', icon: Icons.power_rounded, keywords: ['daya', 'tegangan', 'trafo', 'te']),
      ],
    ),
    // 19. Komputer & IT (TKJ / TJKT / ACP / Informatika)
    _SubjectBankEntry(
      key: 'komputer',
      category: 'Komputer & Informatika',
      color: Color(0xFF4F46E5),
      keywords: ['komputer', 'informatika', 'tkj', 'tjkt', 'acp', 'axioo', 'jaringan', 'coding', 'pemrograman', 'basis data', 'rpl', 'tik'],
      variants: [
        SubjectIconVariant(subTopic: 'Komputasi & Pemrograman', icon: Icons.computer_rounded, keywords: ['komputer', 'informatika', 'tik', 'coding', 'pemrograman']),
        SubjectIconVariant(subTopic: 'Jaringan & Mikrotik', icon: Icons.router_rounded, keywords: ['jaringan', 'tkj', 'tjkt', 'mikrotik', 'cisco', 'lan']),
        SubjectIconVariant(subTopic: 'Basis Data & Server', icon: Icons.storage_rounded, keywords: ['database', 'basis data', 'server', 'cloud']),
        SubjectIconVariant(subTopic: 'Hardware & Perakitan', icon: Icons.developer_board_rounded, keywords: ['hardware', 'acp', 'axioo', 'rakit']),
        SubjectIconVariant(subTopic: 'Keamanan Siber', icon: Icons.security_rounded, keywords: ['keamanan', 'cyber', 'firewall']),
      ],
    ),
    // 20. Pancasila / PPKN
    _SubjectBankEntry(
      key: 'ppkn',
      category: 'Pendidikan Pancasila (PPKN)',
      color: Color(0xFFB91C1C),
      keywords: ['pancasila', 'ppkn', 'pkn', 'kewarganegaraan', 'konstitusi', 'uud'],
      variants: [
        SubjectIconVariant(subTopic: 'Pancasila & Konstitusi', icon: Icons.shield_rounded, keywords: ['pancasila', 'ppkn', 'pkn', 'uud']),
        SubjectIconVariant(subTopic: 'Hukum & Keadilan', icon: Icons.gavel_rounded, keywords: ['hukum', 'ham', 'aturan', 'keadilan']),
        SubjectIconVariant(subTopic: 'Demokrasi & Negara', icon: Icons.flag_rounded, keywords: ['demokrasi', 'negara', 'pemilu']),
        SubjectIconVariant(subTopic: 'Kebhinekaan', icon: Icons.public_outlined, keywords: ['bhinneka', 'persatuan', 'nusantara']),
      ],
    ),
    // 21. Seni Budaya
    _SubjectBankEntry(
      key: 'seni',
      category: 'Seni Budaya',
      color: Color(0xFFDB2777),
      keywords: ['seni', 'budaya', 'musik', 'rupa', 'tari', 'prakarya'],
      variants: [
        SubjectIconVariant(subTopic: 'Seni Rupa & Desain', icon: Icons.palette_rounded, keywords: ['rupa', 'lukis', 'seni', 'budaya']),
        SubjectIconVariant(subTopic: 'Seni Musik', icon: Icons.music_note_rounded, keywords: ['musik', 'lagu', 'vokal']),
        SubjectIconVariant(subTopic: 'Seni Tari & Teater', icon: Icons.theater_comedy_rounded, keywords: ['tari', 'teater', 'drama']),
        SubjectIconVariant(subTopic: 'Prakarya & Kriya', icon: Icons.brush_rounded, keywords: ['prakarya', 'kriya', 'kerajinan']),
      ],
    ),
  ];

  static const SubjectIconSpec _fallback = SubjectIconSpec(
    key: 'umum',
    category: 'Mata Pelajaran',
    icon: Icons.school_rounded,
    matchedSubTopic: 'Pembelajaran Umum',
    color: Color(0xFF1E3A8A),
    bgColor: Color(0xFFEFF6FF),
    variants: [
      SubjectIconVariant(subTopic: 'Pembelajaran Umum', icon: Icons.school_rounded, keywords: []),
      SubjectIconVariant(subTopic: 'Modul & Materi', icon: Icons.menu_book_rounded, keywords: []),
      SubjectIconVariant(subTopic: 'Proyek & Tugas', icon: Icons.assignment_rounded, keywords: []),
    ],
  );

  static SubjectIconSpec resolve(String subjectName, {String? courseTitle}) {
    final hay = '$subjectName ${courseTitle ?? ''}'.toLowerCase();

    for (final entry in _bank) {
      final matched = entry.keywords.any((kw) => hay.contains(kw));
      if (!matched) continue;

      // Pilih sub-ikon paling relevan berdasarkan kata kunci bab/course
      SubjectIconVariant chosen = entry.variants.first;
      for (final variant in entry.variants) {
        if (variant.keywords.any((vk) => hay.contains(vk))) {
          chosen = variant;
          break;
        }
      }

      // Jika hanya cocok kata kunci umum dan courseTitle ada, variasikan deterministik
      // hanya jika tidak ada keyword sub-bab spesifik yang cocok
      if (chosen == entry.variants.first &&
          courseTitle != null &&
          courseTitle.trim().isNotEmpty &&
          entry.variants.length > 1) {
        final hasSpecificVariant = entry.variants.skip(1).any(
              (v) => v.keywords.any((vk) => hay.contains(vk)),
            );
        if (!hasSpecificVariant) {
          final hash = courseTitle.trim().toLowerCase().codeUnits.fold<int>(0, (a, b) => a + b);
          chosen = entry.variants[hash % entry.variants.length];
        }
      }

      return SubjectIconSpec(
        key: entry.key,
        category: entry.category,
        icon: chosen.icon,
        matchedSubTopic: chosen.subTopic,
        color: entry.color,
        bgColor: entry.color.withValues(alpha: 0.12),
        variants: entry.variants,
      );
    }

    return _fallback;
  }
}

class SubjectIconBadge extends StatelessWidget {
  final String subjectName;
  final String? courseTitle;
  final double size;
  final double iconSize;
  final double radius;

  const SubjectIconBadge({
    super.key,
    required this.subjectName,
    this.courseTitle,
    this.size = 40,
    this.iconSize = 21,
    this.radius = 11,
  });

  @override
  Widget build(BuildContext context) {
    final spec = SubjectIconBank.resolve(subjectName, courseTitle: courseTitle);
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: spec.bgColor,
        borderRadius: BorderRadius.circular(radius),
        border: Border.all(color: spec.color.withValues(alpha: 0.22)),
      ),
      child: Icon(spec.icon, color: spec.color, size: iconSize),
    );
  }
}
