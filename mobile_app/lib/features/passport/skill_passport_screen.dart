import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/growth_portfolio_models.dart';
import '../../data/services/growth_portfolio_service.dart';

class SkillPassportScreen extends StatefulWidget {
  const SkillPassportScreen({super.key});

  @override
  State<SkillPassportScreen> createState() => _SkillPassportScreenState();
}

class _SkillPassportScreenState extends State<SkillPassportScreen> {
  late Future<SkillPassportData> _future;

  @override
  void initState() {
    super.initState();
    _future = GrowthPortfolioService.getSkillPassport();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = GrowthPortfolioService.getSkillPassport();
    });
    await _future;
  }

  Future<void> _openVerification(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Digital Skill Passport'),
        actions: [
          IconButton(
            tooltip: 'Muat Ulang',
            onPressed: _refresh,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<SkillPassportData>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  const SizedBox(height: 60),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: _refresh,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final p = snapshot.data!;
            return ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _buildPassportCard(p),
                const SizedBox(height: 12),
                _buildSummaryStrip(p),
                if (p.skillTags.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  _buildSkillTagsCard(p.skillTags),
                ],
                if (p.certificates.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  _sectionTitle('Sertifikat Kompetensi LMS (${p.certificates.length})'),
                  ...p.certificates.map(
                    (c) => _itemCard(
                      icon: Icons.workspace_premium_rounded,
                      color: const Color(0xFFD97706),
                      title: c.courseName,
                      subtitle:
                          'Kode: ${c.certificateCode}${c.issuedAt != null ? ' • ${c.issuedAt}' : ''}',
                    ),
                  ),
                ],
                if (p.pklPlacements.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  _sectionTitle('Pengalaman PKL DUDI (${p.pklPlacements.length})'),
                  ...p.pklPlacements.map(
                    (pkl) => _itemCard(
                      icon: Icons.business_center_rounded,
                      color: const Color(0xFF0D9488),
                      title: pkl.companyName,
                      subtitle:
                          '${pkl.periodLabel} • ${pkl.approvedLogsCount} jurnal disetujui'
                          '${pkl.scoreAverage != null ? ' • Nilai ${pkl.scoreAverage!.toStringAsFixed(1)}' : ''}',
                    ),
                  ),
                ],
                if (p.finalProjects.isNotEmpty || p.simProjects.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  _sectionTitle(
                    'Tugas Akhir & Proyek SimLab (${p.finalProjects.length + p.simProjects.length})',
                  ),
                  ...p.finalProjects.map(
                    (fp) => _itemCard(
                      icon: Icons.engineering_rounded,
                      color: const Color(0xFF4F46E5),
                      title: fp.title,
                      subtitle:
                          'Status: ${fp.status.toUpperCase()}${fp.grade != null ? ' • Nilai ${fp.grade!.toStringAsFixed(1)}' : ''}',
                    ),
                  ),
                  ...p.simProjects.map(
                    (sim) => _itemCard(
                      icon: Icons.memory_rounded,
                      color: AppTheme.primary,
                      title: sim.title,
                      subtitle: 'Simulator Lab: ${sim.boardType.toUpperCase()}',
                    ),
                  ),
                ],
                if (p.achievements.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  _sectionTitle('Prestasi Terverifikasi (${p.achievements.length})'),
                  ...p.achievements.map(
                    (a) => _itemCard(
                      icon: Icons.emoji_events_rounded,
                      color: AppTheme.warning,
                      title: a.title,
                      subtitle:
                          '${a.levelLabel}${a.rankLabel != '-' ? ' • ${a.rankLabel}' : ''} • ${a.dateLabel}',
                    ),
                  ),
                ],
                if (p.extracurriculars.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  _sectionTitle('Ekstrakurikuler (${p.extracurriculars.length})'),
                  ...p.extracurriculars.map(
                    (ex) => _itemCard(
                      icon: Icons.groups_rounded,
                      color: AppTheme.accent,
                      title: ex.name,
                      subtitle:
                          'Peran: ${ex.role.toUpperCase()}${ex.predicate != null ? ' • Predikat: ${ex.predicate}' : ''}',
                    ),
                  ),
                ],
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildPassportCard(SkillPassportData p) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF0F172A), Color(0xFF1E3A8A)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: const Color(0xFFF59E0B).withValues(alpha: 0.65),
          width: 1.4,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.verified_user_rounded,
                color: Color(0xFFFBBF24),
                size: 18,
              ),
              const SizedBox(width: 6),
              const Text(
                'DIGITAL SKILL PASSPORT',
                style: TextStyle(
                  color: Color(0xFFFBBF24),
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 0.8,
                ),
              ),
              const Spacer(),
              Text(
                p.certNumber,
                style: const TextStyle(color: Colors.white70, fontSize: 10),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      p.studentName,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 17,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'NIS: ${p.nis} • ${p.classroomName}',
                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                    Text(
                      p.majorName.isNotEmpty
                          ? '${p.schoolName} • ${p.majorName}'
                          : p.schoolName,
                      style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                    ),
                  ],
                ),
              ),
              if (p.qrImageUrl.isNotEmpty) ...[
                const SizedBox(width: 10),
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Image.network(
                    p.qrImageUrl,
                    width: 68,
                    height: 68,
                    errorBuilder: (_, __, ___) => const Icon(
                      Icons.qr_code_2_rounded,
                      size: 56,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                ),
              ],
            ],
          ),
          if (p.headline.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(
              p.headline,
              style: const TextStyle(
                color: Colors.white70,
                fontSize: 11.5,
                height: 1.4,
              ),
            ),
          ],
          if (p.publicUrl.isNotEmpty) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.white,
                  side: const BorderSide(color: Colors.white54),
                ),
                onPressed: () => _openVerification(p.publicUrl),
                icon: const Icon(Icons.qr_code_scanner_rounded, size: 17),
                label: const Text('Buka Halaman Verifikasi Publik'),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSummaryStrip(SkillPassportData p) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _statPill('Sertifikat', p.certificatesCount, const Color(0xFFD97706)),
            _statPill('Proyek', p.projectsCount, const Color(0xFF4F46E5)),
            _statPill('PKL', p.pklCount, const Color(0xFF0D9488)),
            _statPill('Prestasi', p.achievementsCount, AppTheme.accent),
          ],
        ),
      ),
    );
  }

  Widget _statPill(String label, int val, Color color) {
    return Column(
      children: [
        Text(
          '$val',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: color,
          ),
        ),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
        ),
      ],
    );
  }

  Widget _buildSkillTagsCard(List<String> tags) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Keahlian & Kompetensi Tercatat',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: tags
                  .map(
                    (t) => Chip(
                      visualDensity: VisualDensity.compact,
                      label: Text(t, style: const TextStyle(fontSize: 11.5)),
                    ),
                  )
                  .toList(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _sectionTitle(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        text,
        style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
      ),
    );
  }

  Widget _itemCard({
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
  }) {
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: color.withValues(alpha: 0.12),
          child: Icon(icon, color: color, size: 20),
        ),
        title: Text(
          title,
          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
        ),
        subtitle: Text(
          subtitle,
          style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
        ),
      ),
    );
  }
}
