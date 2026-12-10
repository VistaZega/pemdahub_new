import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/growth_portfolio_models.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/growth_portfolio_service.dart';
import '../lms/lms_course_detail_screen.dart';

class ExtracurricularScreen extends StatefulWidget {
  const ExtracurricularScreen({super.key});

  @override
  State<ExtracurricularScreen> createState() => _ExtracurricularScreenState();
}

class _ExtracurricularScreenState extends State<ExtracurricularScreen> {
  late Future<ExtracurricularOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = GrowthPortfolioService.getExtracurriculars();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = GrowthPortfolioService.getExtracurriculars();
    });
    await _future;
  }

  Future<void> _joinEkskul(AvailableExtracurricularItem ek) async {
    String? selectedSection =
        ek.availableSections.isNotEmpty ? ek.availableSections.first : null;
    final notesCtrl = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text('Gabung ${ek.name}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (ek.availableSections.isNotEmpty) ...[
                DropdownButtonFormField<String>(
                  initialValue: selectedSection,
                  decoration: const InputDecoration(
                    labelText: 'Pilih Bidang / Section',
                    border: OutlineInputBorder(),
                  ),
                  items: ek.availableSections
                      .map((s) => DropdownMenuItem(value: s, child: Text(s)))
                      .toList(),
                  onChanged: (v) => setLocal(() => selectedSection = v),
                ),
                const SizedBox(height: 10),
              ],
              TextField(
                controller: notesCtrl,
                maxLines: 2,
                decoration: const InputDecoration(
                  labelText: 'Catatan / Minat (Opsional)',
                  border: OutlineInputBorder(),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              child: const Text('Daftar Sekarang'),
            ),
          ],
        ),
      ),
    );

    final notes = notesCtrl.text.trim();
    notesCtrl.dispose();
    if (confirmed != true || !mounted) return;

    try {
      final msg = await GrowthPortfolioService.claimExtracurricular(
        ek.id,
        section: selectedSection,
        notes: notes,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: AppTheme.accent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      await _refresh();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Ekstrakurikuler'),
          actions: [
            IconButton(
              tooltip: 'Muat Ulang',
              onPressed: _refresh,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
          bottom: const TabBar(
            labelStyle: TextStyle(fontWeight: FontWeight.w700),
            tabs: [
              Tab(text: 'Ekskul Saya'),
              Tab(text: 'Katalog Ekskul'),
            ],
          ),
        ),
        body: FutureBuilder<ExtracurricularOverviewData>(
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

            final data = snapshot.data!;
            return TabBarView(
              children: [
                _buildMyTab(data),
                _buildCatalogTab(data),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildMyTab(ExtracurricularOverviewData data) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: data.myMemberships.isEmpty
          ? ListView(
              padding: const EdgeInsets.all(24),
              children: const [
                SizedBox(height: 60),
                Icon(
                  Icons.groups_outlined,
                  size: 48,
                  color: AppTheme.textSecondary,
                ),
                SizedBox(height: 12),
                Text(
                  'Anda belum bergabung dengan ekstrakurikuler apa pun.\nBuka tab "Katalog Ekskul" untuk mendaftar.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ],
            )
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: data.myMemberships.length,
              itemBuilder: (context, index) =>
                  _buildMembershipCard(data.myMemberships[index]),
            ),
    );
  }

  Widget _buildMembershipCard(MyExtracurricularItem m) {
    final isYayasan = m.scope == 'yayasan';
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                _pill(
                  isYayasan ? 'YAYASAN' : 'SEKOLAH',
                  isYayasan ? const Color(0xFF7C3AED) : AppTheme.primary,
                ),
                const SizedBox(width: 6),
                _pill(m.role.toUpperCase(), const Color(0xFF0D9488)),
                if (m.section != null && m.section!.isNotEmpty) ...[
                  const SizedBox(width: 6),
                  _pill(m.section!, AppTheme.warning),
                ],
              ],
            ),
            const SizedBox(height: 8),
            Text(
              m.name,
              style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
            ),
            Text(
              '${m.category} • Pembina: ${m.advisorName}',
              style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
            ),
            if (m.scheduleDayTime != null || m.location != null) ...[
              const SizedBox(height: 6),
              Text(
                [
                  if (m.scheduleDayTime != null && m.scheduleDayTime!.isNotEmpty)
                    'Jadwal: ${m.scheduleDayTime}',
                  if (m.location != null && m.location!.isNotEmpty)
                    'Lokasi: ${m.location}',
                ].join(' • '),
                style: const TextStyle(
                  fontSize: 11.5,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
            if (m.finalScore != null) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.accent.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: AppTheme.accent.withValues(alpha: 0.25),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.grade_rounded,
                      color: AppTheme.accent,
                      size: 18,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Nilai Ekstra: ${m.finalScore!.toStringAsFixed(0)}${m.predicate != null ? ' (${m.predicate})' : ''}',
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.accent,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            if (m.recentActivities.isNotEmpty) ...[
              const SizedBox(height: 10),
              const Text(
                'Kegiatan Terbaru:',
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textSecondary,
                ),
              ),
              const SizedBox(height: 4),
              ...m.recentActivities.map(
                (a) => Padding(
                  padding: const EdgeInsets.only(bottom: 2),
                  child: Text(
                    '• ${a.title} (${a.activityDate})',
                    style: const TextStyle(fontSize: 12),
                  ),
                ),
              ),
            ],
            if (m.lmsCourseId != null) ...[
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () {
                    Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(
                        builder: (_) => LmsCourseDetailScreen(
                          course: LmsCourseItem(
                            id: m.lmsCourseId!,
                            title: 'Ekstrakurikuler: ${m.name}',
                            subjectName: m.category,
                            teacherName: m.advisorName,
                          ),
                        ),
                      ),
                    );
                  },
                  icon: const Icon(Icons.menu_book_rounded, size: 18),
                  label: const Text('Buka Kelas LMS Ekskul'),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildCatalogTab(ExtracurricularOverviewData data) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: data.availableEkskuls.length,
        itemBuilder: (context, index) {
          final ek = data.availableEkskuls[index];
          final isYayasan = ek.scope == 'yayasan';
          return Card(
            margin: const EdgeInsets.only(bottom: 10),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      _pill(
                        isYayasan ? 'YAYASAN' : 'UNIT SEKOLAH',
                        isYayasan ? const Color(0xFF7C3AED) : AppTheme.primary,
                      ),
                      const Spacer(),
                      Text(
                        '${ek.activeMembersCount} anggota',
                        style: const TextStyle(
                          fontSize: 11.5,
                          color: AppTheme.textSecondary,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    ek.name,
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  Text(
                    '${ek.category} • Pembina: ${ek.advisorName}',
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                  if (ek.description != null &&
                      ek.description!.trim().isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      ek.description!,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12.5, height: 1.4),
                    ),
                  ],
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ek.isJoined
                        ? OutlinedButton.icon(
                            onPressed: null,
                            icon: const Icon(Icons.check_circle_rounded, size: 18),
                            label: const Text('Sudah Terdaftar'),
                          )
                        : FilledButton.icon(
                            onPressed: () => _joinEkskul(ek),
                            icon: const Icon(Icons.group_add_rounded, size: 18),
                            label: const Text(
                              'Gabung Ekskul (+15 Poin)',
                              style: TextStyle(fontWeight: FontWeight.w700),
                            ),
                          ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _pill(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w800,
          color: color,
        ),
      ),
    );
  }
}
