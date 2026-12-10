import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/extras_models.dart';
import '../../data/services/extras_service.dart';

class SurveysScreen extends StatefulWidget {
  const SurveysScreen({super.key});

  @override
  State<SurveysScreen> createState() => _SurveysScreenState();
}

class _SurveysScreenState extends State<SurveysScreen> {
  late Future<SurveysOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = ExtrasService.getSurveys();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = ExtrasService.getSurveys();
    });
    await _future;
  }

  Future<void> _openSurvey(SurveyBriefItem item) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => _SurveyTakeScreen(surveyId: item.id, title: item.title),
      ),
    );
    if (submitted == true && mounted) {
      await _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Survey Kepuasan'),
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
              Tab(text: 'Survei Aktif'),
              Tab(text: 'Sudah Diisi'),
            ],
          ),
        ),
        body: FutureBuilder<SurveysOverviewData>(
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
                _buildList(data.available, isAvailable: true),
                _buildList(data.completed, isAvailable: false),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildList(
    List<SurveyBriefItem> items, {
    required bool isAvailable,
  }) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: items.isEmpty
          ? ListView(
              padding: const EdgeInsets.all(24),
              children: [
                const SizedBox(height: 60),
                const Icon(
                  Icons.poll_outlined,
                  size: 48,
                  color: AppTheme.textSecondary,
                ),
                const SizedBox(height: 12),
                Text(
                  isAvailable
                      ? 'Tidak ada survei aktif yang menunggu diisi saat ini.'
                      : 'Belum ada survei yang pernah Anda isi.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppTheme.textSecondary),
                ),
              ],
            )
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: items.length,
              itemBuilder: (context, index) {
                final s = items[index];
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 3,
                              ),
                              decoration: BoxDecoration(
                                color: (isAvailable
                                        ? AppTheme.primary
                                        : AppTheme.accent)
                                    .withValues(alpha: 0.12),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Text(
                                isAvailable ? 'AKTIF' : 'SELESAI',
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w800,
                                  color: isAvailable
                                      ? AppTheme.primary
                                      : AppTheme.accent,
                                ),
                              ),
                            ),
                            const Spacer(),
                            Text(
                              '${s.questionsCount} pertanyaan',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: AppTheme.textSecondary,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          s.title,
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        if (s.description != null &&
                            s.description!.trim().isNotEmpty) ...[
                          const SizedBox(height: 4),
                          Text(
                            s.description!,
                            style: const TextStyle(
                              fontSize: 12.5,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                        const SizedBox(height: 8),
                        if (isAvailable) ...[
                          if (s.endDateLabel != null)
                            Padding(
                              padding: const EdgeInsets.only(bottom: 8),
                              child: Text(
                                'Batas pengisian: ${s.endDateLabel}',
                                style: const TextStyle(
                                  fontSize: 11.5,
                                  color: AppTheme.warning,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          SizedBox(
                            width: double.infinity,
                            child: FilledButton.icon(
                              onPressed: () => _openSurvey(s),
                              icon: const Icon(Icons.edit_document, size: 18),
                              label: const Text(
                                'Isi Survei Sekarang',
                                style: TextStyle(fontWeight: FontWeight.w700),
                              ),
                            ),
                          ),
                        ] else if (s.submittedAt != null)
                          Text(
                            'Dikirim pada: ${s.submittedAt}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppTheme.accent,
                              fontWeight: FontWeight.w700,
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
}

class _SurveyTakeScreen extends StatefulWidget {
  final int surveyId;
  final String title;

  const _SurveyTakeScreen({
    required this.surveyId,
    required this.title,
  });

  @override
  State<_SurveyTakeScreen> createState() => _SurveyTakeScreenState();
}

class _SurveyTakeScreenState extends State<_SurveyTakeScreen> {
  late Future<SurveyTakeData> _future;
  final Map<int, int> _scaleAnswers = {};
  final Map<int, TextEditingController> _textCtrls = {};
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _future = ExtrasService.getSurveyDetail(widget.surveyId);
  }

  @override
  void dispose() {
    for (final c in _textCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit(SurveyTakeData data) async {
    if (_submitting) return;

    for (final q in data.questions) {
      if (q.type == 'scale' && !_scaleAnswers.containsKey(q.id)) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Harap jawab semua pertanyaan skala terlebih dahulu.'),
            backgroundColor: AppTheme.danger,
            behavior: SnackBarBehavior.floating,
          ),
        );
        return;
      }
    }

    setState(() => _submitting = true);
    try {
      final answers = <String, dynamic>{};
      for (final q in data.questions) {
        if (q.type == 'scale') {
          answers[q.id.toString()] = _scaleAnswers[q.id];
        } else {
          answers[q.id.toString()] = _textCtrls[q.id]?.text.trim() ?? '';
        }
      }

      final msg = await ExtrasService.submitSurvey(widget.surveyId, answers);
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
      setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      body: FutureBuilder<SurveyTakeData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(snapshot.error.toString()),
              ),
            );
          }

          final data = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (data.description != null &&
                  data.description!.trim().isNotEmpty) ...[
                Card(
                  color: const Color(0xFFEFF6FF),
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Text(
                      data.description!,
                      style: const TextStyle(fontSize: 13, height: 1.45),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              ...List.generate(
                data.questions.length,
                (i) => _buildQuestionCard(i + 1, data.questions[i]),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  onPressed: _submitting ? null : () => _submit(data),
                  child: _submitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Text(
                          'Kirim Jawaban Survei',
                          style: TextStyle(fontWeight: FontWeight.w800),
                        ),
                ),
              ),
              const SizedBox(height: 24),
            ],
          );
        },
      ),
    );
  }

  Widget _buildQuestionCard(int number, SurveyQuestionItem q) {
    if (q.type != 'scale') {
      _textCtrls.putIfAbsent(q.id, () => TextEditingController());
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '$number. ${q.questionText}',
              style: const TextStyle(fontSize: 13.8, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 10),
            if (q.type == 'scale' && q.scaleType == 'yes_no')
              Row(
                children: [
                  Expanded(
                    child: ChoiceChip(
                      label: const Center(child: Text('Ya')),
                      selected: _scaleAnswers[q.id] == 1,
                      selectedColor: AppTheme.accent.withValues(alpha: 0.2),
                      onSelected: (_) => setState(() => _scaleAnswers[q.id] = 1),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ChoiceChip(
                      label: const Center(child: Text('Tidak')),
                      selected: _scaleAnswers[q.id] == 0,
                      selectedColor: AppTheme.danger.withValues(alpha: 0.2),
                      onSelected: (_) => setState(() => _scaleAnswers[q.id] = 0),
                    ),
                  ),
                ],
              )
            else if (q.type == 'scale') ...[
              Builder(
                builder: (context) {
                  final maxScale = q.scaleType == 'likert_4' ? 4 : 5;
                  return Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: List.generate(maxScale, (idx) {
                      final val = idx + 1;
                      final selected = _scaleAnswers[q.id] == val;
                      return ChoiceChip(
                        label: Text(
                          '$val',
                          style: TextStyle(
                            fontWeight: FontWeight.w800,
                            color: selected ? Colors.white : AppTheme.textPrimary,
                          ),
                        ),
                        selected: selected,
                        selectedColor: AppTheme.primary,
                        onSelected: (_) =>
                            setState(() => _scaleAnswers[q.id] = val),
                      );
                    }),
                  );
                },
              ),
              const SizedBox(height: 4),
              Text(
                q.scaleType == 'likert_4'
                    ? '1 = Kurang Sekali • 4 = Sangat Baik'
                    : '1 = Sangat Tidak Setuju • 5 = Sangat Setuju',
                style: const TextStyle(
                  fontSize: 10.5,
                  color: AppTheme.textSecondary,
                ),
              ),
            ] else
              TextField(
                controller: _textCtrls[q.id],
                maxLines: 3,
                decoration: const InputDecoration(
                  hintText: 'Tuliskan saran atau tanggapan Anda (opsional)...',
                  border: OutlineInputBorder(),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
