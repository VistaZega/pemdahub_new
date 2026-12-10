import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/growth_portfolio_models.dart';
import '../../data/services/growth_portfolio_service.dart';

class StudentDnaScreen extends StatefulWidget {
  const StudentDnaScreen({super.key});

  @override
  State<StudentDnaScreen> createState() => _StudentDnaScreenState();
}

class _StudentDnaScreenState extends State<StudentDnaScreen> {
  late Future<StudentDnaData> _future;
  bool _generatingAi = false;

  @override
  void initState() {
    super.initState();
    _future = GrowthPortfolioService.getDna();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = GrowthPortfolioService.getDna();
    });
    await _future;
  }

  Future<void> _generateAi() async {
    if (_generatingAi) return;
    setState(() => _generatingAi = true);
    try {
      final msg = await GrowthPortfolioService.generateDnaAi();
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
      if (mounted) setState(() => _generatingAi = false);
    }
  }

  Future<void> _openDiagnosticSheet(StudentDnaData data) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _DiagnosticSheet(initial: data.diagnostic),
    );
    if (saved == true && mounted) {
      await _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<StudentDnaData>(
      future: _future,
      builder: (context, snapshot) {
        final data = snapshot.data;
        return Scaffold(
          appBar: AppBar(
            title: const Text('DNA Akademik 360°'),
            actions: [
              IconButton(
                tooltip: 'Muat Ulang',
                onPressed: _refresh,
                icon: const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          floatingActionButton: data != null
              ? FloatingActionButton.extended(
                  onPressed: () => _openDiagnosticSheet(data),
                  backgroundColor: const Color(0xFF4F46E5),
                  foregroundColor: Colors.white,
                  icon: const Icon(Icons.tune_rounded),
                  label: const Text(
                    'Asesmen Minat',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                )
              : null,
          body: RefreshIndicator(
            onRefresh: _refresh,
            child: _buildBody(snapshot),
          ),
        );
      },
    );
  }

  Widget _buildBody(AsyncSnapshot<StudentDnaData> snapshot) {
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
          ElevatedButton(onPressed: _refresh, child: const Text('Coba Lagi')),
        ],
      );
    }

    final data = snapshot.data!;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
      children: [
        _buildArchetypeHero(data),
        const SizedBox(height: 14),
        _buildDimensionsCard(data),
        const SizedBox(height: 14),
        _buildAiReportCard(data),
        if (data.careerRecommendations.isNotEmpty) ...[
          const SizedBox(height: 14),
          _buildCareerCard(data.careerRecommendations),
        ],
        if (data.collegeRecommendations.isNotEmpty) ...[
          const SizedBox(height: 14),
          _buildCollegeCard(data.collegeRecommendations),
        ],
        if (data.learningStrategy.isNotEmpty) ...[
          const SizedBox(height: 14),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Row(
                    children: [
                      Icon(
                        Icons.lightbulb_outline_rounded,
                        color: AppTheme.warning,
                        size: 20,
                      ),
                      SizedBox(width: 8),
                      Text(
                        'Strategi Belajar Disarankan',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    data.learningStrategy,
                    style: const TextStyle(fontSize: 12.8, height: 1.5),
                  ),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildArchetypeHero(StudentDnaData data) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF312E81), Color(0xFF4F46E5)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  'Kelengkapan Data: ${data.confidenceScore}% (${data.confidenceLabel})',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            data.archetypeTitle,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.w900,
            ),
          ),
          if (data.archetypeTagline.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              data.archetypeTagline,
              style: const TextStyle(
                color: Color(0xFFC7D2FE),
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
          if (data.archetypeDescription.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(
              data.archetypeDescription,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 12.5,
                height: 1.45,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildDimensionsCard(StudentDnaData data) {
    const colors = [
      Color(0xFF2563EB),
      Color(0xFFEC4899),
      Color(0xFF0D9488),
      Color(0xFF7C3AED),
      Color(0xFFF59E0B),
      Color(0xFFEF4444),
    ];

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              '6 Dimensi Potensi Akademik & Karakter',
              style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 12),
            ...List.generate(data.dimensions.length, (i) {
              final d = data.dimensions[i];
              final color = colors[i % colors.length];
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            d.label,
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        Text(
                          '${d.score.toStringAsFixed(0)}/100',
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                            color: color,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 5),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: LinearProgressIndicator(
                        value: (d.score / 100).clamp(0.0, 1.0),
                        minHeight: 8,
                        backgroundColor: color.withValues(alpha: 0.14),
                        color: color,
                      ),
                    ),
                    if (d.source.isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Text(
                        d.source,
                        style: const TextStyle(
                          fontSize: 10.5,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _buildAiReportCard(StudentDnaData data) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.auto_awesome_rounded,
                  color: Color(0xFF4F46E5),
                  size: 20,
                ),
                const SizedBox(width: 8),
                const Expanded(
                  child: Text(
                    'Analisis Narasi ClassAI',
                    style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
                  ),
                ),
                TextButton.icon(
                  onPressed: _generatingAi ? null : _generateAi,
                  icon: _generatingAi
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.refresh_rounded, size: 17),
                  label: Text(_generatingAi ? 'Memproses...' : 'Perbarui AI'),
                ),
              ],
            ),
            if (data.aiGeneratedAt != null)
              Text(
                'Terakhir dibuat: ${data.aiGeneratedAt}',
                style: const TextStyle(
                  fontSize: 11,
                  color: AppTheme.textSecondary,
                ),
              ),
            const SizedBox(height: 8),
            if (data.aiSections.isEmpty)
              const Text(
                'Belum ada narasi AI tersimpan. Tekan "Perbarui AI" untuk menghasilkan analisis personal berbasis data 360° Anda.',
                style: TextStyle(
                  fontSize: 12.5,
                  color: AppTheme.textSecondary,
                  height: 1.45,
                ),
              )
            else
              ...data.aiSections.map(
                (sec) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        sec.title,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF4F46E5),
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        sec.content,
                        style: const TextStyle(fontSize: 12.5, height: 1.45),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildCareerCard(List<String> careers) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Rekomendasi Arah Karier',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: careers
                  .map(
                    (c) => Chip(
                      visualDensity: VisualDensity.compact,
                      label: Text(c, style: const TextStyle(fontSize: 11.5)),
                    ),
                  )
                  .toList(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCollegeCard(List<DnaCollegeRec> colleges) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Rekomendasi Jurusan Lanjutan',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            ...colleges.map(
              (c) => ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: const Icon(
                  Icons.school_outlined,
                  color: AppTheme.primary,
                ),
                title: Text(
                  c.major,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                subtitle: c.cluster.isNotEmpty
                    ? Text(c.cluster, style: const TextStyle(fontSize: 11.5))
                    : null,
                trailing: c.readiness.isNotEmpty
                    ? Text(
                        c.readiness,
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.accent,
                        ),
                      )
                    : null,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DiagnosticSheet extends StatefulWidget {
  final DnaDiagnosticData? initial;

  const _DiagnosticSheet({this.initial});

  @override
  State<_DiagnosticSheet> createState() => _DiagnosticSheetState();
}

class _DiagnosticSheetState extends State<_DiagnosticSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _careerCtrl;
  late String _workStyle;
  late String _subjectCluster;
  late int _logic;
  late int _creative;
  late int _communication;
  late int _technical;
  late int _social;
  late int _discipline;
  bool _saving = false;

  static const _workStyles = [
    'Praktik Langsung',
    'Analisis Data & Riset',
    'Kolaborasi Tim',
    'Kreatif & Visual',
    'Terstruktur & Administratif',
  ];

  static const _clusters = [
    'Sains & Matematika',
    'Bahasa & Komunikasi',
    'Teknik & Kejuruan',
    'Sosial & Ekonomi',
    'Seni & Desain',
    'Olahraga & Kesehatan',
  ];

  @override
  void initState() {
    super.initState();
    final d = widget.initial;
    _careerCtrl = TextEditingController(text: d?.careerAspiration ?? '');
    _workStyle = _workStyles.contains(d?.workStylePreference)
        ? d!.workStylePreference
        : _workStyles.first;
    _subjectCluster = _clusters.contains(d?.favoriteSubjectCluster)
        ? d!.favoriteSubjectCluster
        : _clusters.first;
    _logic = (d?.logicSelfScore ?? 75).clamp(50, 100);
    _creative = (d?.creativeSelfScore ?? 75).clamp(50, 100);
    _communication = (d?.communicationSelfScore ?? 75).clamp(50, 100);
    _technical = (d?.technicalSelfScore ?? 75).clamp(50, 100);
    _social = (d?.socialSelfScore ?? 75).clamp(50, 100);
    _discipline = (d?.disciplineSelfScore ?? 75).clamp(50, 100);
  }

  @override
  void dispose() {
    _careerCtrl.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!(_formKey.currentState?.validate() ?? false) || _saving) return;
    setState(() => _saving = true);

    try {
      final msg = await GrowthPortfolioService.saveDnaDiagnostic({
        'work_style_preference': _workStyle,
        'favorite_subject_cluster': _subjectCluster,
        'career_aspiration': _careerCtrl.text.trim(),
        'logic_self_score': _logic,
        'creative_self_score': _creative,
        'communication_self_score': _communication,
        'technical_self_score': _technical,
        'social_self_score': _social,
        'discipline_self_score': _discipline,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: AppTheme.accent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
      setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return SizedBox(
      height: MediaQuery.of(context).size.height * 0.86,
      child: Padding(
        padding: EdgeInsets.fromLTRB(16, 14, 16, bottom + 16),
        child: Column(
          children: [
            Row(
              children: [
                const Text(
                  'Asesmen Minat & Cita-cita',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const Spacer(),
                IconButton(
                  onPressed:
                      _saving ? null : () => Navigator.of(context).pop(false),
                  icon: const Icon(Icons.close_rounded),
                ),
              ],
            ),
            const Divider(height: 1),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.only(top: 12),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      DropdownButtonFormField<String>(
                        initialValue: _workStyle,
                        decoration: const InputDecoration(
                          labelText: 'Gaya Belajar / Kerja Favorit',
                          border: OutlineInputBorder(),
                        ),
                        items: _workStyles
                            .map((s) =>
                                DropdownMenuItem(value: s, child: Text(s)))
                            .toList(),
                        onChanged: (v) {
                          if (v != null) setState(() => _workStyle = v);
                        },
                      ),
                      const SizedBox(height: 10),
                      DropdownButtonFormField<String>(
                        initialValue: _subjectCluster,
                        decoration: const InputDecoration(
                          labelText: 'Rumpun Pelajaran Diminati',
                          border: OutlineInputBorder(),
                        ),
                        items: _clusters
                            .map((s) =>
                                DropdownMenuItem(value: s, child: Text(s)))
                            .toList(),
                        onChanged: (v) {
                          if (v != null) setState(() => _subjectCluster = v);
                        },
                      ),
                      const SizedBox(height: 10),
                      TextFormField(
                        controller: _careerCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Cita-cita / Karier Impian',
                          hintText: 'Contoh: Software Engineer, Dokter, Teknisi Mesin...',
                          border: OutlineInputBorder(),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Cita-cita wajib diisi.'
                            : null,
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'Penilaian Diri (50 - 100)',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      _sliderRow('Logika & Analitik', _logic,
                          (v) => setState(() => _logic = v)),
                      _sliderRow('Kreativitas', _creative,
                          (v) => setState(() => _creative = v)),
                      _sliderRow('Komunikasi', _communication,
                          (v) => setState(() => _communication = v)),
                      _sliderRow('Teknis & Praktik', _technical,
                          (v) => setState(() => _technical = v)),
                      _sliderRow('Sosial & Kerja Sama', _social,
                          (v) => setState(() => _social = v)),
                      _sliderRow('Kedisiplinan', _discipline,
                          (v) => setState(() => _discipline = v)),
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          onPressed: _saving ? null : _save,
                          child: _saving
                              ? const SizedBox(
                                  width: 20,
                                  height: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Text(
                                  'Simpan & Selaraskan DNA',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _sliderRow(String label, int val, ValueChanged<int> onChanged) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(label, style: const TextStyle(fontSize: 12)),
            const Spacer(),
            Text(
              '$val',
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w800,
                color: AppTheme.primary,
              ),
            ),
          ],
        ),
        Slider(
          value: val.toDouble(),
          min: 50,
          max: 100,
          divisions: 50,
          onChanged: (d) => onChanged(d.round()),
        ),
      ],
    );
  }
}
