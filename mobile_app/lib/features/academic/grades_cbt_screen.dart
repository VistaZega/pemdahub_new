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

  void _showSubjectDetailSheet(SubjectGradeSummary sg) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        final passed = sg.isPassed;
        final scoreColor = passed == null
            ? AppTheme.textSecondary
            : (passed ? AppTheme.accent : AppTheme.danger);
        return DraggableScrollableSheet(
          initialChildSize: 0.6,
          minChildSize: 0.4,
          maxChildSize: 0.9,
          expand: false,
          builder: (_, scrollCtrl) => ListView(
            controller: scrollCtrl,
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppTheme.cardBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          sg.subjectName,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'KKM ${sg.kkm} • ${sg.gradeCount} komponen nilai',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: scoreColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      sg.finalScore != null
                          ? '${sg.finalScore!.toStringAsFixed(1)} (${sg.predicate ?? '-'})'
                          : '-',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: scoreColor,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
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
              const SizedBox(height: 14),
              const Text(
                'Rincian Penilaian Guru',
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimary,
                ),
              ),
              const SizedBox(height: 8),
              ...sg.items.map(
                (item) => Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppTheme.surface,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: AppTheme.primary.withValues(alpha: 0.1),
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
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${item.teacherName}${item.date.isNotEmpty ? ' • ${item.date}' : ''}${item.isRemedial ? ' • Remedial' : ''}',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: AppTheme.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Text(
                        item.score.toStringAsFixed(1),
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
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
            Tab(text: 'Rapor & Nilai'),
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
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 28),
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
                const SizedBox(height: 10),
              ],
              _buildRaporSheetCard(data),
              const SizedBox(height: 14),
              _buildReportCardsSection(data),
            ],
          );
        },
      ),
    );
  }

  Widget _buildRaporSheetCard(StudentGradesData data) {
    final info = data.studentInfo;
    final avgText = data.overallAverage != null
        ? data.overallAverage!.toStringAsFixed(1)
        : '-';
    final predText = data.overallPredicate ?? '-';

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFCBD5E1), width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Kop Rapor Pendidikan
          Container(
            padding: const EdgeInsets.fromLTRB(14, 16, 14, 14),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFF1E3A8A), Color(0xFF1D4ED8)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.vertical(top: Radius.circular(13)),
            ),
            child: Column(
              children: [
                Text(
                  'YAYASAN PERGURUAN PEMBDA NIAS',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.85),
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.6,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  info.schoolName.toUpperCase(),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    'LAPORAN HASIL BELAJAR (RAPOR)',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.4,
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Identitas Siswa
          Container(
            padding: const EdgeInsets.all(14),
            decoration: const BoxDecoration(
              color: Color(0xFFF8FAFC),
              border: Border(bottom: BorderSide(color: AppTheme.cardBorder)),
            ),
            child: Column(
              children: [
                _raporInfoRow('Nama Siswa', info.fullName),
                _raporInfoRow('NISN', info.nisn),
                _raporInfoRow('Kelas', info.classroomName),
                _raporInfoRow('Semester', info.semesterName),
                _raporInfoRow('Tahun Ajaran', info.academicYear, isLast: true),
              ],
            ),
          ),

          // Ringkasan Rata-Rata & Predikat
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 8),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              decoration: BoxDecoration(
                color: const Color(0xFFEFF6FF),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFBFDBFE)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Rata-Rata Nilai',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: AppTheme.textSecondary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          avgText,
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.primary,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: AppTheme.primary, width: 1.4),
                    ),
                    child: Text(
                      'PREDIKAT $predText',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primary,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: Text(
                      'Tuntas ${data.passedKkmCount}/${data.totalSubjects}',
                      style: const TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.accent,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Section A: Daftar Nilai Mata Pelajaran (Tabel Terpadu)
          _raporSectionHeader('A. DAFTAR NILAI MATA PELAJARAN'),
          if (data.subjects.isEmpty)
            const Padding(
              padding: EdgeInsets.all(20),
              child: Text(
                'Belum ada nilai pada semester ini.',
                textAlign: TextAlign.center,
                style: TextStyle(color: AppTheme.textSecondary, fontSize: 13),
              ),
            )
          else
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildUnifiedGradesTable(data),
                  const SizedBox(height: 6),
                  const Text(
                    '* Ketuk baris mata pelajaran untuk melihat rincian nilai dari guru.',
                    style: TextStyle(
                      fontSize: 11,
                      fontStyle: FontStyle.italic,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ),

          // Keterangan Predikat
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 4),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: Text(
                'Keterangan Predikat: A = Sangat Baik (90-100)  |  B = Baik (80-89)  |  C = Cukup (70-79)  |  D = Kurang (<70)\n'
                'Bobot Nilai: Tugas ${data.weights.tugas.toInt()}% • PTS ${data.weights.pts.toInt()}% • PAS ${data.weights.pas.toInt()}% • Sikap ${data.weights.sikap.toInt()}%',
                style: const TextStyle(
                  fontSize: 10.5,
                  height: 1.45,
                  color: AppTheme.textSecondary,
                ),
              ),
            ),
          ),

          // Section B: Ketidakhadiran / Kehadiran
          _raporSectionHeader('B. KEHADIRAN SISWA'),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 0, 12, 14),
            child: _buildAttendanceTable(data.attendanceSummary),
          ),

          // Section C: Catatan Wali Kelas (jika ada)
          if (data.homeroomNotes.trim().isNotEmpty) ...[
            _raporSectionHeader('C. CATATAN WALI KELAS'),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 16),
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFFAFAFA),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFF94A3B8)),
                ),
                child: Text(
                  data.homeroomNotes,
                  style: const TextStyle(
                    fontSize: 12.5,
                    height: 1.5,
                    color: AppTheme.textPrimary,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _raporInfoRow(String label, String value, {bool isLast = false}) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 105,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppTheme.textSecondary,
              ),
            ),
          ),
          const Text(': ', style: TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _raporSectionHeader(String title) {
    return Container(
      margin: const EdgeInsets.fromLTRB(12, 14, 12, 8),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
      decoration: const BoxDecoration(
        color: Color(0xFFF1F5F9),
        border: Border(left: BorderSide(color: AppTheme.primary, width: 4)),
      ),
      child: Text(
        title,
        style: const TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w800,
          color: AppTheme.textPrimary,
          letterSpacing: 0.3,
        ),
      ),
    );
  }

  Widget _buildUnifiedGradesTable(StudentGradesData data) {
    final avgText = data.overallAverage != null
        ? data.overallAverage!.toStringAsFixed(1)
        : '-';
    final predText = data.overallPredicate ?? '-';

    return Container(
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFF475569), width: 1.1),
        borderRadius: BorderRadius.circular(6),
      ),
      clipBehavior: Clip.antiAlias,
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: ConstrainedBox(
          constraints: BoxConstraints(
            minWidth: MediaQuery.of(context).size.width - 54,
          ),
          child: DataTable(
            headingRowHeight: 38,
            dataRowMinHeight: 38,
            dataRowMaxHeight: 52,
            horizontalMargin: 8,
            columnSpacing: 12,
            headingRowColor: WidgetStateProperty.all(const Color(0xFF1E293B)),
            border: TableBorder.symmetric(
              inside: const BorderSide(color: Color(0xFFCBD5E1), width: 0.8),
            ),
            columns: const [
              DataColumn(label: _Th('No')),
              DataColumn(label: _Th('Mata Pelajaran')),
              DataColumn(label: _Th('Tugas'), numeric: true),
              DataColumn(label: _Th('PTS'), numeric: true),
              DataColumn(label: _Th('PAS'), numeric: true),
              DataColumn(label: _Th('Sikap'), numeric: true),
              DataColumn(label: _Th('Akhir'), numeric: true),
              DataColumn(label: _Th('Pred')),
            ],
            rows: [
              ...data.subjects.asMap().entries.map((entry) {
                final idx = entry.key;
                final sg = entry.value;
                final passed = sg.isPassed;
                final scoreColor = passed == null
                    ? AppTheme.textPrimary
                    : (passed ? AppTheme.accent : AppTheme.danger);

                return DataRow(
                  color: WidgetStateProperty.all(
                    idx.isEven ? Colors.white : const Color(0xFFF8FAFC),
                  ),
                  onSelectChanged: (_) => _showSubjectDetailSheet(sg),
                  cells: [
                    DataCell(Text('${idx + 1}', style: const TextStyle(fontSize: 12))),
                    DataCell(
                      ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 155),
                        child: Text(
                          sg.subjectName,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                      ),
                    ),
                    DataCell(_numCell(sg.tugasAvg)),
                    DataCell(_numCell(sg.utsAvg)),
                    DataCell(_numCell(sg.uasAvg)),
                    DataCell(_numCell(sg.sikapAvg)),
                    DataCell(
                      Text(
                        sg.finalScore != null ? sg.finalScore!.toStringAsFixed(1) : '-',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                          color: scoreColor,
                        ),
                      ),
                    ),
                    DataCell(
                      Center(
                        child: Text(
                          sg.predicate ?? '-',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: scoreColor,
                          ),
                        ),
                      ),
                    ),
                  ],
                );
              }),
              // Footer Rata-Rata
              DataRow(
                color: WidgetStateProperty.all(const Color(0xFF1E293B)),
                cells: [
                  const DataCell(SizedBox.shrink()),
                  const DataCell(
                    Text(
                      'Rata-Rata Nilai',
                      style: TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                        fontSize: 12,
                      ),
                    ),
                  ),
                  const DataCell(SizedBox.shrink()),
                  const DataCell(SizedBox.shrink()),
                  const DataCell(SizedBox.shrink()),
                  const DataCell(SizedBox.shrink()),
                  DataCell(
                    Text(
                      avgText,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                        fontSize: 12.5,
                      ),
                    ),
                  ),
                  DataCell(
                    Center(
                      child: Text(
                        predText,
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
            showCheckboxColumn: false,
          ),
        ),
      ),
    );
  }

  Widget _numCell(double? val) {
    return Text(
      val != null ? val.toStringAsFixed(0) : '-',
      style: const TextStyle(fontSize: 12, color: AppTheme.textPrimary),
    );
  }

  Widget _buildAttendanceTable(RaporAttendanceSummary att) {
    return Container(
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFF475569), width: 1),
        borderRadius: BorderRadius.circular(6),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          _attRow('Total Hari Tercatat', '${att.totalDays} hari', isHeader: true),
          _attRow('Hadir (termasuk terlambat)', '${att.hadir} hari'),
          _attRow('Sakit', '${att.sakit} hari'),
          _attRow('Izin', '${att.izin} hari'),
          _attRow('Tanpa Keterangan (Alpa)', '${att.alpa} hari', isLast: true),
        ],
      ),
    );
  }

  Widget _attRow(
    String label,
    String value, {
    bool isHeader = false,
    bool isLast = false,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: isHeader ? const Color(0xFF1E293B) : Colors.white,
        border: isLast
            ? null
            : const Border(bottom: BorderSide(color: Color(0xFFCBD5E1), width: 0.8)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: isHeader ? FontWeight.w700 : FontWeight.w600,
                color: isHeader ? Colors.white : AppTheme.textPrimary,
              ),
            ),
          ),
          Text(
            value,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: isHeader ? Colors.white : AppTheme.textPrimary,
            ),
          ),
        ],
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
              Icon(Icons.picture_as_pdf_rounded, color: AppTheme.primary, size: 20),
              SizedBox(width: 8),
              Text(
                'Unduh Rapor Resmi (PDF)',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (!data.showReportCard)
            const Text(
              'Akses cetak PDF rapor resmi belum dibuka oleh pihak sekolah.',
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
                      icon: const Icon(Icons.download_rounded, size: 16),
                      label: const Text('PDF'),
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

class _Th extends StatelessWidget {
  final String text;
  const _Th(this.text);

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: const TextStyle(
        color: Colors.white,
        fontSize: 11.5,
        fontWeight: FontWeight.w700,
      ),
    );
  }
}
