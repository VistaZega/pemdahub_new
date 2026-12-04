import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/academic_models.dart';
import '../../data/services/academic_service.dart';

class GradesCbtScreen extends StatefulWidget {
  final int initialTab;

  const GradesCbtScreen({super.key, this.initialTab = 0});

  @override
  State<GradesCbtScreen> createState() => _GradesCbtScreenState();
}

class _GradesCbtScreenState extends State<GradesCbtScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  int? _selectedSemesterId;
  late Future<StudentGradesData> _gradesFuture;
  late Future<StudentCbtOverviewData> _cbtFuture;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(
      length: 2,
      vsync: this,
      initialIndex: widget.initialTab.clamp(0, 1),
    );
    _gradesFuture = AcademicService.getGrades();
    _cbtFuture = AcademicService.getCbtHistory();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _reloadGrades({int? semesterId}) async {
    setState(() {
      _selectedSemesterId = semesterId ?? _selectedSemesterId;
      _gradesFuture = AcademicService.getGrades(semesterId: _selectedSemesterId);
    });
    await _gradesFuture;
  }

  Future<void> _reloadCbt() async {
    setState(() {
      _cbtFuture = AcademicService.getCbtHistory();
    });
    await _cbtFuture;
  }

  Future<void> _openUrl(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl);
    if (uri == null) return;
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Tidak dapat membuka tautan rapor.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('Nilai, Rapor & CBT'),
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: Colors.white,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: const [
            Tab(text: 'Nilai & Rapor'),
            Tab(text: 'Ujian CBT'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildGradesTab(),
          _buildCbtTab(),
        ],
      ),
    );
  }

  Widget _buildGradesTab() {
    return RefreshIndicator(
      onRefresh: () => _reloadGrades(),
      child: FutureBuilder<StudentGradesData>(
        future: _gradesFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return _errorView(snapshot.error.toString(), () => _reloadGrades());
          }

          final data = snapshot.data!;
          final activeSemesterId = _selectedSemesterId ?? data.selectedSemesterId;

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
            children: [
              if (data.semesters.isNotEmpty) ...[
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: data.semesters.map((sem) {
                      final selected = sem.id == activeSemesterId;
                      return Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          label: Text(sem.name),
                          selected: selected,
                          onSelected: (_) => _reloadGrades(semesterId: sem.id),
                          selectedColor: AppTheme.primary.withValues(alpha: 0.14),
                          labelStyle: TextStyle(
                            color: selected ? AppTheme.primary : AppTheme.textSecondary,
                            fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                            fontSize: 12.5,
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              _buildGradesSummaryCard(data),
              const SizedBox(height: 14),
              if (data.subjects.isEmpty)
                _emptyCard(
                  icon: Icons.assessment_outlined,
                  title: 'Belum ada nilai pada semester ini',
                  subtitle: 'Nilai tugas, PTS, PAS, dan sikap dari guru akan muncul di sini.',
                )
              else
                ...data.subjects.map(_buildSubjectGradeCard),
              const SizedBox(height: 16),
              _buildReportCardsSection(data),
            ],
          );
        },
      ),
    );
  }

  Widget _buildGradesSummaryCard(StudentGradesData data) {
    final avgText = data.overallAverage != null
        ? data.overallAverage!.toStringAsFixed(1)
        : '-';
    final w = data.weights;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Rata-Rata Nilai Akhir',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.85),
                        fontSize: 12,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      avgText,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 30,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ),
              _summaryBadge(
                '${data.passedKkmCount}/${data.totalSubjects}',
                'Tuntas KKM',
              ),
              const SizedBox(width: 8),
              _summaryBadge(
                '${data.totalGrades}',
                'Total Nilai',
              ),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              'Bobot: Tugas ${w.tugas.toInt()}% • PTS ${w.pts.toInt()}% • PAS ${w.pas.toInt()}% • Sikap ${w.sikap.toInt()}%',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 11.5,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _summaryBadge(String value, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        children: [
          Text(
            value,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 15,
              fontWeight: FontWeight.w800,
            ),
          ),
          Text(
            label,
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.85),
              fontSize: 10.5,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSubjectGradeCard(SubjectGradeSummary sg) {
    final passed = sg.isPassed;
    final scoreColor = passed == null
        ? AppTheme.textSecondary
        : (passed ? AppTheme.accent : AppTheme.danger);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
          childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 12),
          title: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      sg.subjectName,
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'KKM ${sg.kkm} • ${sg.gradeCount} komponen nilai',
                      style: const TextStyle(
                        fontSize: 11.5,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    sg.finalScore != null ? sg.finalScore!.toStringAsFixed(1) : '-',
                    style: TextStyle(
                      fontSize: 19,
                      fontWeight: FontWeight.w800,
                      color: scoreColor,
                    ),
                  ),
                  if (sg.predicate != null)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(
                        color: scoreColor.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        'Predikat ${sg.predicate}',
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: scoreColor,
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Row(
              children: [
                _miniScorePill('Tugas', sg.tugasAvg),
                const SizedBox(width: 6),
                _miniScorePill('PTS', sg.utsAvg),
                const SizedBox(width: 6),
                _miniScorePill('PAS', sg.uasAvg),
                const SizedBox(width: 6),
                _miniScorePill('Sikap', sg.sikapAvg),
              ],
            ),
          ),
          children: [
            const Divider(height: 16, color: AppTheme.cardBorder),
            ...sg.items.map((item) => Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: AppTheme.primary.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          item.gradeTypeLabel,
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.notes.isNotEmpty
                                  ? item.notes
                                  : 'Penilaian ${item.gradeTypeLabel}',
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.textPrimary,
                              ),
                            ),
                            Text(
                              '${item.teacherName}${item.date.isNotEmpty ? ' • ${item.date}' : ''}${item.isRemedial ? ' • Remedial' : ''}',
                              style: const TextStyle(
                                fontSize: 11,
                                color: AppTheme.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Text(
                        item.score.toStringAsFixed(1),
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                    ],
                  ),
                )),
          ],
        ),
      ),
    );
  }

  Widget _miniScorePill(String label, double? value) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 5, horizontal: 6),
        decoration: BoxDecoration(
          color: AppTheme.surface,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppTheme.cardBorder),
        ),
        child: Column(
          children: [
            Text(
              label,
              style: const TextStyle(fontSize: 10, color: AppTheme.textSecondary),
            ),
            Text(
              value != null ? value.toStringAsFixed(1) : '-',
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildReportCardsSection(StudentGradesData data) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.description_rounded, color: AppTheme.primary, size: 20),
              SizedBox(width: 8),
              Text(
                'Rapor Digital',
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (!data.showReportCard)
            const Text(
              'Akses cetak rapor belum dibuka oleh pihak sekolah.',
              style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
            )
          else if (data.reportCards.isEmpty)
            const Text(
              'Belum ada rapor resmi yang diterbitkan untuk akun ini.',
              style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
            )
          else
            ...data.reportCards.map(
              (rc) => Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppTheme.surface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${rc.semesterName} (${rc.academicYear})',
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              fontSize: 13.5,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Kelas ${rc.classroomName} • Terbit ${rc.publishedAt}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    OutlinedButton.icon(
                      onPressed: rc.printUrl.isNotEmpty
                          ? () => _openUrl(rc.printUrl)
                          : null,
                      icon: const Icon(Icons.open_in_new_rounded, size: 16),
                      label: const Text('Buka'),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildCbtTab() {
    return RefreshIndicator(
      onRefresh: _reloadCbt,
      child: FutureBuilder<StudentCbtOverviewData>(
        future: _cbtFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return _errorView(snapshot.error.toString(), _reloadCbt);
          }

          final data = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
            children: [
              if (data.availableExams.isNotEmpty) ...[
                const Text(
                  'Ujian CBT Aktif / Terjadwal',
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const SizedBox(height: 8),
                ...data.availableExams.map(_buildAvailableExamCard),
                const SizedBox(height: 16),
              ],
              const Text(
                'Riwayat Hasil Ujian CBT',
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimary,
                ),
              ),
              const SizedBox(height: 8),
              if (data.results.isEmpty)
                _emptyCard(
                  icon: Icons.quiz_outlined,
                  title: 'Belum ada riwayat ujian CBT',
                  subtitle: 'Hasil ujian CBT yang telah Anda selesaikan akan tampil di sini.',
                )
              else
                ...data.results.map(_buildCbtResultCard),
            ],
          );
        },
      ),
    );
  }

  Widget _buildAvailableExamCard(CbtAvailableExam exam) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.primary.withValues(alpha: 0.28)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  exam.title,
                  style: const TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimary,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  exam.hasActiveSession ? 'Sedang Berjalan' : exam.status.toUpperCase(),
                  style: const TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '${exam.subjectName} • ${exam.teacherName}',
            style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 8),
          Text(
            'Jadwal: ${exam.startTime} s/d ${exam.endTime}',
            style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 4),
          Text(
            'Durasi ${exam.durationMinutes} menit • Percobaan ${exam.attemptsUsed}/${exam.maxAttempts}',
            style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
          ),
        ],
      ),
    );
  }

  Widget _buildCbtResultCard(CbtHistoryResult res) {
    final badgeColor = res.isPassed ? AppTheme.accent : AppTheme.danger;
    final minutes = (res.timeSpentSeconds / 60).floor();
    final seconds = res.timeSpentSeconds % 60;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      res.examTitle,
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${res.subjectName} • ${res.teacherName}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    res.finalScore.toStringAsFixed(1),
                    style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      color: badgeColor,
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: badgeColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      res.isPassed
                          ? 'Lulus (${res.predicate})'
                          : 'Belum Lulus (${res.predicate})',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        color: badgeColor,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              _cbtStatChip('Benar', '${res.correctAnswers}', AppTheme.accent),
              const SizedBox(width: 6),
              _cbtStatChip('Salah', '${res.wrongAnswers}', AppTheme.danger),
              const SizedBox(width: 6),
              _cbtStatChip('Kosong', '${res.unanswered}', AppTheme.textSecondary),
              const SizedBox(width: 6),
              _cbtStatChip('Durasi', '${minutes}m ${seconds}d', AppTheme.primary),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                res.createdAt,
                style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
              ),
              if (res.gradeSynced)
                const Text(
                  'Tersinkron ke Rapor',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.accent,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _cbtStatChip(String label, String value, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 5, horizontal: 6),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            Text(
              label,
              style: const TextStyle(fontSize: 10, color: AppTheme.textSecondary),
            ),
            Text(
              value,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _emptyCard({
    required IconData icon,
    required String title,
    required String subtitle,
  }) {
    return Container(
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        children: [
          Icon(icon, size: 42, color: AppTheme.textSecondary),
          const SizedBox(height: 10),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 14.5,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimary,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            subtitle,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
          ),
        ],
      ),
    );
  }

  Widget _errorView(String message, Future<void> Function() onRetry) {
    return ListView(
      padding: const EdgeInsets.all(24),
      children: [
        const SizedBox(height: 60),
        const Icon(Icons.cloud_off_rounded, size: 48, color: AppTheme.textSecondary),
        const SizedBox(height: 12),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppTheme.textSecondary),
        ),
        const SizedBox(height: 16),
        ElevatedButton(
          onPressed: onRetry,
          child: const Text('Coba Lagi'),
        ),
      ],
    );
  }
}
