import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/subject_icon_bank.dart';
import '../../data/models/academic_models.dart';
import '../../data/services/academic_service.dart';
import 'cbt_exam_player_screen.dart';

class CbtExamDetailScreen extends StatefulWidget {
  final int examId;

  const CbtExamDetailScreen({super.key, required this.examId});

  @override
  State<CbtExamDetailScreen> createState() => _CbtExamDetailScreenState();
}

class _CbtExamDetailScreenState extends State<CbtExamDetailScreen> {
  late Future<CbtExamDetailData> _future;
  final _tokenController = TextEditingController();
  bool _starting = false;

  @override
  void initState() {
    super.initState();
    _future = AcademicService.getCbtExamDetail(widget.examId);
  }

  @override
  void dispose() {
    _tokenController.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = AcademicService.getCbtExamDetail(widget.examId);
    });
    await _future;
  }

  Future<void> _startExam(CbtExamDetailData detail) async {
    if (detail.requiresAccessCode && _tokenController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Masukkan kode akses / token ujian terlebih dahulu.')),
      );
      return;
    }

    setState(() => _starting = true);
    try {
      final sessionData = await AcademicService.startCbtExam(
        detail.id,
        accessCode: detail.requiresAccessCode ? _tokenController.text.trim() : null,
      );
      if (!mounted) return;

      if (sessionData.autoSubmitted) {
        await Navigator.of(context).pushReplacement<void, void>(
          MaterialPageRoute<void>(
            builder: (_) => CbtResultScreen(
              examTitle: detail.title,
              subjectName: detail.subjectName,
              sessionId: sessionData.sessionId,
              showResult: sessionData.showResult,
              allowReview: sessionData.allowReview,
              result: sessionData.result,
              infoMessage: sessionData.message,
            ),
          ),
        );
        return;
      }

      await Navigator.of(context).pushReplacement<void, void>(
        MaterialPageRoute<void>(
          builder: (_) => CbtExamPlayerScreen(initialData: sessionData),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
        ),
      );
    } finally {
      if (mounted) setState(() => _starting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Persiapan Ujian CBT')),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<CbtExamDetailData>(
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
                  const Icon(Icons.error_outline_rounded, size: 48, color: AppTheme.danger),
                  const SizedBox(height: 12),
                  Text(snapshot.error.toString(), textAlign: TextAlign.center),
                  const SizedBox(height: 16),
                  Center(
                    child: ElevatedButton(
                      onPressed: _reload,
                      child: const Text('Coba Lagi'),
                    ),
                  ),
                ],
              );
            }

            final d = snapshot.data!;
            final canStart = d.complianceAllowed &&
                d.isAccessible &&
                (d.hasActiveSession || d.attemptsUsed < d.maxAttempts);

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          SubjectIconBadge(
                            subjectName: d.subjectName,
                            courseTitle: d.title,
                            size: 44,
                            iconSize: 22,
                            radius: 12,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(
                                    color: AppTheme.primary.withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: Text(
                                    d.examType,
                                    style: const TextStyle(
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w800,
                                      color: AppTheme.primary,
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  d.title,
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Text(
                        '${d.subjectName} • ${d.teacherName}',
                        style: const TextStyle(fontSize: 13, color: AppTheme.textSecondary),
                      ),
                      if (d.description.trim().isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Text(
                          d.description,
                          style: const TextStyle(fontSize: 13, height: 1.4),
                        ),
                      ],
                      const Divider(height: 22),
                      _InfoRow(label: 'Jadwal', value: '${d.startTime} s/d ${d.endTime}'),
                      _InfoRow(label: 'Durasi', value: '${d.durationMinutes} menit'),
                      _InfoRow(label: 'KKM / Batas Lulus', value: d.passingScore.toStringAsFixed(0)),
                      _InfoRow(label: 'Percobaan', value: '${d.attemptsUsed} / ${d.maxAttempts}'),
                      _InfoRow(
                        label: 'Pengawasan Layar',
                        value: d.preventTabSwitch ? 'Aktif (Dilarang pindah aplikasi)' : 'Standar',
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                if (!d.complianceAllowed)
                  _AlertBanner(
                    icon: Icons.lock_rounded,
                    color: AppTheme.danger,
                    title: 'Akses Ujian Dibatasi',
                    message: d.complianceMessage ??
                        'Status administrasi keuangan belum memenuhi syarat mengikuti ujian ini.',
                  ),
                if (d.isPaused)
                  const _AlertBanner(
                    icon: Icons.pause_circle_rounded,
                    color: AppTheme.warning,
                    title: 'Ujian Sedang Dijeda',
                    message: 'Pengawas sedang menjeda ujian ini sementara.',
                  ),
                if (!d.isAccessible)
                  const _AlertBanner(
                    icon: Icons.schedule_rounded,
                    color: AppTheme.warning,
                    title: 'Ujian Belum / Tidak Tersedia',
                    message: 'Pastikan waktu ujian sedang berlangsung dan status ujian aktif.',
                  ),
                if (d.requiresAccessCode && canStart) ...[
                  const SizedBox(height: 4),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Token / Kode Akses Ujian',
                            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: _tokenController,
                            textCapitalization: TextCapitalization.characters,
                            decoration: const InputDecoration(
                              hintText: 'Masukkan kode akses dari pengawas',
                              prefixIcon: Icon(Icons.key_rounded),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
                if (d.lastResult != null) ...[
                  const SizedBox(height: 8),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Text(
                                'Hasil Percobaan Terakhir',
                                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                              ),
                              const Spacer(),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                decoration: BoxDecoration(
                                  color: (d.lastResult!.isPassed ? AppTheme.accent : AppTheme.danger)
                                      .withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  d.lastResult!.finalScore.toStringAsFixed(1),
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w800,
                                    color: d.lastResult!.isPassed ? AppTheme.accent : AppTheme.danger,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Benar: ${d.lastResult!.correctAnswers} • Salah: ${d.lastResult!.wrongAnswers} • Predikat: ${d.lastResult!.predicate}',
                            style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                          ),
                          if (d.allowReview && d.lastSessionId != null) ...[
                            const SizedBox(height: 10),
                            OutlinedButton.icon(
                              onPressed: () => Navigator.of(context).push<void>(
                                MaterialPageRoute<void>(
                                  builder: (_) => CbtReviewScreen(sessionId: d.lastSessionId!),
                                ),
                              ),
                              icon: const Icon(Icons.fact_check_outlined, size: 18),
                              label: const Text('Review Pembahasan'),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                SizedBox(
                  height: 48,
                  child: ElevatedButton.icon(
                    onPressed: (canStart && !_starting) ? () => _startExam(d) : null,
                    icon: _starting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : Icon(d.hasActiveSession ? Icons.play_circle_fill_rounded : Icons.play_arrow_rounded),
                    label: Text(
                      _starting
                          ? 'Memuat Soal...'
                          : (d.hasActiveSession
                              ? 'Lanjutkan Ujian Sekarang'
                              : (canStart ? 'Mulai Ujian CBT' : 'Tidak Dapat Memulai Ujian')),
                      style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  final String label;
  final String value;

  const _InfoRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
            child: Text(
              label,
              style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}

class _AlertBanner extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String title;
  final String message;

  const _AlertBanner({
    required this.icon,
    required this.color,
    required this.title,
    required this.message,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: color)),
                const SizedBox(height: 2),
                Text(message, style: const TextStyle(fontSize: 12, height: 1.35)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
