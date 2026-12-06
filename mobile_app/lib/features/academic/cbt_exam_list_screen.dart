import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/subject_icon_bank.dart';
import '../../data/models/academic_models.dart';
import '../../data/services/academic_service.dart';

class CbtExamListScreen extends StatefulWidget {
  const CbtExamListScreen({super.key});

  @override
  State<CbtExamListScreen> createState() => _CbtExamListScreenState();
}

class _CbtExamListScreenState extends State<CbtExamListScreen> {
  late Future<StudentCbtOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = AcademicService.getCbtHistory();
  }

  Future<void> _reload() async {
    setState(() {
      _future = AcademicService.getCbtHistory();
    });
    await _future;
  }

  Future<void> _openCbtPortal(int examId) async {
    final baseOrigin = AppConfig.baseUrl.replaceFirst('/api/v1', '');
    final uri = Uri.tryParse('$baseOrigin/siswa/cbt/$examId');
    if (uri == null) return;
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Tidak dapat membuka portal Ujian CBT.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Ujian CBT Terjadwal')),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<StudentCbtOverviewData>(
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
                  const Icon(
                    Icons.cloud_off_rounded,
                    size: 48,
                    color: AppTheme.textSecondary,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: _reload,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final exams = snapshot.data!.availableExams;
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
              children: [
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.computer_rounded, color: AppTheme.primary),
                      SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'Daftar Ujian CBT yang dijadwalkan untuk diikuti (UTS/UAS/Ujian Mapel). Hasil nilai ujian akan otomatis masuk ke menu Nilai.',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                if (exams.isEmpty)
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: const Column(
                      children: [
                        Icon(
                          Icons.event_available_outlined,
                          size: 42,
                          color: AppTheme.textSecondary,
                        ),
                        SizedBox(height: 10),
                        Text(
                          'Tidak ada Ujian CBT terjadwal saat ini',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 14.5,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                        SizedBox(height: 4),
                        Text(
                          'Jadwal ujian CBT baru dari guru atau sekolah akan muncul di sini.',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 12.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  )
                else
                  ...exams.map(_buildExamCard),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildExamCard(CbtAvailableExam exam) {
    final canAttempt =
        exam.hasActiveSession || exam.attemptsUsed < exam.maxAttempts;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.primary.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              SubjectIconBadge(
                subjectName: exam.subjectName,
                courseTitle: exam.title,
                size: 36,
                iconSize: 19,
                radius: 10,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  exam.title,
                  style: const TextStyle(
                    fontSize: 15,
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
                  exam.hasActiveSession
                      ? 'Sedang Berjalan'
                      : exam.status.toUpperCase(),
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
            style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 3),
          Text(
            'Durasi ${exam.durationMinutes} menit • Percobaan ${exam.attemptsUsed}/${exam.maxAttempts}',
            style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: canAttempt ? () => _openCbtPortal(exam.id) : null,
              icon: const Icon(Icons.play_arrow_rounded, size: 18),
              label: Text(
                exam.hasActiveSession
                    ? 'Lanjutkan Ujian'
                    : (canAttempt ? 'Ikuti Ujian CBT' : 'Batas Percobaan Habis'),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
