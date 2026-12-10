import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/growth_portfolio_models.dart';
import '../../data/services/growth_portfolio_service.dart';

class LmsCertificatesScreen extends StatefulWidget {
  const LmsCertificatesScreen({super.key});

  @override
  State<LmsCertificatesScreen> createState() => _LmsCertificatesScreenState();
}

class _LmsCertificatesScreenState extends State<LmsCertificatesScreen> {
  late Future<LmsCertificatesData> _future;
  int? _claimingCourseId;

  @override
  void initState() {
    super.initState();
    _future = GrowthPortfolioService.getCertificates();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = GrowthPortfolioService.getCertificates();
    });
    await _future;
  }

  Future<void> _claim(int courseId) async {
    if (_claimingCourseId != null) return;
    setState(() => _claimingCourseId = courseId);
    try {
      final msg = await GrowthPortfolioService.claimCertificate(courseId);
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
    } finally {
      if (mounted) setState(() => _claimingCourseId = null);
    }
  }

  void _showCertificateDialog(LmsCertificateItem c) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        child: Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFD97706), width: 2.5),
            gradient: const LinearGradient(
              colors: [Color(0xFFFFFBEB), Colors.white],
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
            ),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.workspace_premium_rounded,
                color: Color(0xFFD97706),
                size: 48,
              ),
              const SizedBox(height: 8),
              const Text(
                'SERTIFIKAT PENYELESAIAN LMS',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 1,
                  color: Color(0xFFB45309),
                ),
              ),
              const SizedBox(height: 8),
              Text(
                c.courseName,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w900,
                  color: AppTheme.textPrimary,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                '${c.subjectName} • Pengampu: ${c.teacherName}',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondary,
                ),
              ),
              const SizedBox(height: 14),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Column(
                  children: [
                    Text(
                      'Kode: ${c.certificateCode}',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Progress: ${c.finalProgress.toStringAsFixed(0)}%'
                      '${c.finalScore != null ? ' • Nilai Akhir: ${c.finalScore!.toStringAsFixed(1)}' : ''}',
                      style: const TextStyle(
                        fontSize: 11.5,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                    if (c.issuedAt != null)
                      Text(
                        'Diterbitkan: ${c.issuedAt}',
                        style: const TextStyle(
                          fontSize: 11.5,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  child: const Text('Tutup'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Sertifikat LMS'),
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
        child: FutureBuilder<LmsCertificatesData>(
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
            return ListView(
              padding: const EdgeInsets.all(16),
              children: [
                if (data.claimableCourses.isNotEmpty) ...[
                  const Text(
                    'Siap Diklaim (Progress 100%)',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 8),
                  ...data.claimableCourses.map(
                    (c) => Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      color: const Color(0xFFECFDF5),
                      child: ListTile(
                        leading: const CircleAvatar(
                          backgroundColor: AppTheme.accent,
                          child: Icon(
                            Icons.card_membership_rounded,
                            color: Colors.white,
                          ),
                        ),
                        title: Text(
                          c.courseName,
                          style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 13.5,
                          ),
                        ),
                        subtitle: Text(
                          '${c.subjectName} • Progress ${c.progress.toStringAsFixed(0)}%',
                          style: const TextStyle(fontSize: 11.5),
                        ),
                        trailing: FilledButton(
                          onPressed: _claimingCourseId == c.courseId
                              ? null
                              : () => _claim(c.courseId),
                          child: _claimingCourseId == c.courseId
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Text('Klaim'),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                ],
                const Text(
                  'Sertifikat LMS Saya',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 8),
                if (data.certificates.isEmpty)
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
                          Icons.workspace_premium_outlined,
                          size: 44,
                          color: AppTheme.textSecondary,
                        ),
                        SizedBox(height: 8),
                        Text(
                          'Belum ada sertifikat LMS yang diterbitkan.\nSelesaikan 100% materi pada Course LMS untuk mengklaim sertifikat.',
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
                  ...data.certificates.map(
                    (cert) => Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: ListTile(
                        contentPadding: const EdgeInsets.all(14),
                        leading: Container(
                          width: 44,
                          height: 44,
                          decoration: BoxDecoration(
                            color: const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.workspace_premium_rounded,
                            color: Color(0xFFD97706),
                          ),
                        ),
                        title: Text(
                          cert.courseName,
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        subtitle: Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            'Kode: ${cert.certificateCode}\n${cert.subjectName}${cert.issuedAt != null ? ' • ${cert.issuedAt}' : ''}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => _showCertificateDialog(cert),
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
