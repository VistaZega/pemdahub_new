import 'dart:async';
import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/rich_math_text.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsQuizPlayerScreen extends StatefulWidget {
  final LmsQuizItem quiz;

  const LmsQuizPlayerScreen({super.key, required this.quiz});

  @override
  State<LmsQuizPlayerScreen> createState() => _LmsQuizPlayerScreenState();
}

class _LmsQuizPlayerScreenState extends State<LmsQuizPlayerScreen> {
  LmsQuizSession? _session;
  LmsQuizResult? _result;
  String? _error;
  bool _isLoading = true;
  bool _isSubmitting = false;
  int _currentIndex = 0;
  final Map<int, String> _answers = {};
  final TextEditingController _textController = TextEditingController();
  Timer? _timer;
  int? _remainingSeconds;

  @override
  void initState() {
    super.initState();
    _startQuiz();
  }

  @override
  void dispose() {
    _timer?.cancel();
    _textController.dispose();
    super.dispose();
  }

  Future<void> _startQuiz() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final session = await LmsService.startQuiz(widget.quiz.id);
      if (!mounted) return;
      for (final q in session.questions) {
        if (q.savedAnswer != null && q.savedAnswer!.isNotEmpty) {
          _answers[q.id] = q.savedAnswer!;
        }
      }
      setState(() {
        _session = session;
        _remainingSeconds = session.remainingSeconds;
        _isLoading = false;
      });
      _syncTextController();
      _startCountdown();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _isLoading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Gagal memulai quiz. Coba lagi.';
        _isLoading = false;
      });
    }
  }

  void _startCountdown() {
    if (_remainingSeconds == null) return;
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      if ((_remainingSeconds ?? 0) <= 1) {
        timer.cancel();
        setState(() => _remainingSeconds = 0);
        _submitQuiz(autoSubmitted: true);
      } else {
        setState(() => _remainingSeconds = _remainingSeconds! - 1);
      }
    });
  }

  void _syncTextController() {
    final session = _session;
    if (session == null || session.questions.isEmpty) return;
    final q = session.questions[_currentIndex];
    _textController.text = _answers[q.id] ?? '';
  }

  void _goToQuestion(int index) {
    setState(() {
      _currentIndex = index;
    });
    _syncTextController();
  }

  Future<void> _confirmSubmit() async {
    final total = _session?.questions.length ?? 0;
    final answered = _answers.values.where((v) => v.trim().isNotEmpty).length;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Kirim Jawaban Quiz?'),
        content: Text(
          'Anda telah menjawab $answered dari $total soal. Pastikan jawaban sudah diperiksa sebelum dikirim.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Periksa Lagi'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(minimumSize: const Size(110, 42)),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Kirim Quiz'),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await _submitQuiz();
    }
  }

  Future<void> _submitQuiz({bool autoSubmitted = false}) async {
    final session = _session;
    if (session == null || _isSubmitting || _result != null) return;

    _timer?.cancel();
    setState(() => _isSubmitting = true);
    try {
      final res = await LmsService.submitQuiz(
        attemptId: session.attemptId,
        answers: _answers,
      );
      if (!mounted) return;
      setState(() {
        _result = res;
        _isSubmitting = false;
      });
      if (autoSubmitted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Waktu habis! Jawaban Anda otomatis dikirim.'),
            backgroundColor: AppTheme.warning,
          ),
        );
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: AppTheme.danger),
      );
    }
  }

  String _formatTime(int seconds) {
    final m = (seconds ~/ 60).toString().padLeft(2, '0');
    final s = (seconds % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return Scaffold(
        appBar: AppBar(title: Text(widget.quiz.title)),
        body: const Center(child: CircularProgressIndicator()),
      );
    }

    if (_error != null) {
      return Scaffold(
        appBar: AppBar(title: Text(widget.quiz.title)),
        body: Padding(
          padding: const EdgeInsets.all(24),
          child: Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(
                  Icons.info_outline_rounded,
                  size: 48,
                  color: AppTheme.warning,
                ),
                const SizedBox(height: 12),
                Text(
                  _error!,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 14,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const SizedBox(height: 18),
                ElevatedButton(
                  onPressed: () => Navigator.of(context).pop(false),
                  child: const Text('Kembali'),
                ),
              ],
            ),
          ),
        ),
      );
    }

    if (_result != null) {
      return _buildResultView(_result!);
    }

    final session = _session!;
    if (session.questions.isEmpty) {
      return Scaffold(
        appBar: AppBar(title: Text(session.quizTitle)),
        body: const Center(
          child: Text('Quiz ini belum memiliki butir soal.'),
        ),
      );
    }

    final question = session.questions[_currentIndex];
    final currentAnswer = _answers[question.id] ?? '';
    final answeredCount =
        _answers.values.where((v) => v.trim().isNotEmpty).length;
    final progress = answeredCount / session.questions.length;

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        title: Text(
          session.quizTitle,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
        actions: [
          if (_remainingSeconds != null)
            Container(
              margin: const EdgeInsets.only(right: 14),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: _remainingSeconds! <= 60
                    ? AppTheme.danger
                    : Colors.white.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.timer_outlined,
                    size: 16,
                    color: Colors.white,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    _formatTime(_remainingSeconds!),
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
      body: Column(
        children: [
          // Progress bar + Navigasi Nomor Soal
          LinearProgressIndicator(
            value: progress,
            minHeight: 4,
            backgroundColor: AppTheme.primary.withValues(alpha: 0.15),
            valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.accent),
          ),
          Container(
            height: 54,
            color: Colors.white,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
              scrollDirection: Axis.horizontal,
              itemCount: session.questions.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                final q = session.questions[index];
                final isCurrent = index == _currentIndex;
                final isAnswered = (_answers[q.id] ?? '').trim().isNotEmpty;
                return InkWell(
                  onTap: () => _goToQuestion(index),
                  borderRadius: BorderRadius.circular(10),
                  child: Container(
                    width: 36,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: isCurrent
                          ? AppTheme.primary
                          : (isAnswered ? AppTheme.accent : AppTheme.surface),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: isCurrent
                            ? AppTheme.primary
                            : (isAnswered
                                ? AppTheme.accent
                                : AppTheme.cardBorder),
                      ),
                    ),
                    child: Text(
                      '${index + 1}',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: (isCurrent || isAnswered)
                            ? Colors.white
                            : AppTheme.textPrimary,
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                // Kartu Pertanyaan Berdimensi
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.05),
                        blurRadius: 12,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.primary.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              'Soal ${_currentIndex + 1} dari ${session.questions.length}',
                              style: const TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.primary,
                              ),
                            ),
                          ),
                          const Spacer(),
                          Text(
                            '$answeredCount/${session.questions.length} terjawab',
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      RichMathText(
                        key: ValueKey('q_${question.id}'),
                        content: question.question,
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        textColor: AppTheme.textPrimary,
                        backgroundColor: Colors.white,
                      ),
                      if (question.imageUrl != null &&
                          question.imageUrl!.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: Image.network(
                            question.imageUrl!,
                            fit: BoxFit.contain,
                          ),
                        ),
                      ],
                      if (question.videoUrl != null &&
                          question.videoUrl!.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        _QuestionVideoBox(url: question.videoUrl!),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                if (question.questionType == 'multiple_choice' &&
                    question.options.isNotEmpty)
                  ...question.options.map((opt) {
                    final isSelected = currentAnswer == opt.key;
                    final prefixText = opt.prefix ?? opt.key;
                    return InkWell(
                      onTap: () {
                        setState(() {
                          _answers[question.id] = opt.key;
                        });
                      },
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? const Color(0xFFEFF6FF)
                              : Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primaryLight
                                : AppTheme.cardBorder,
                            width: isSelected ? 1.8 : 1,
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: isSelected
                                  ? AppTheme.primaryLight.withValues(alpha: 0.14)
                                  : Colors.black.withValues(alpha: 0.03),
                              blurRadius: 8,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              width: 30,
                              height: 30,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(
                                color: isSelected
                                    ? AppTheme.primary
                                    : AppTheme.surface,
                                borderRadius: BorderRadius.circular(9),
                              ),
                              child: Text(
                                prefixText,
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: isSelected
                                      ? Colors.white
                                      : AppTheme.textPrimary,
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Padding(
                                padding: const EdgeInsets.only(top: 5),
                                child: RichMathText(
                                  key: ValueKey('opt_${question.id}_${opt.key}'),
                                  content: opt.label,
                                  fontSize: 14,
                                  fontWeight: isSelected
                                      ? FontWeight.w600
                                      : FontWeight.w400,
                                  textColor: AppTheme.textPrimary,
                                  backgroundColor: isSelected
                                      ? const Color(0xFFEFF6FF)
                                      : Colors.white,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  })
                else if (question.questionType == 'true_false')
                  ...['true', 'false'].map((val) {
                    final label = val == 'true' ? 'Benar' : 'Salah';
                    final isSelected = currentAnswer.toLowerCase() == val;
                    return InkWell(
                      onTap: () {
                        setState(() {
                          _answers[question.id] = val;
                        });
                      },
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? const Color(0xFFEFF6FF)
                              : Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primaryLight
                                : AppTheme.cardBorder,
                            width: isSelected ? 1.8 : 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              isSelected
                                  ? Icons.radio_button_checked_rounded
                                  : Icons.radio_button_off_rounded,
                              color: isSelected
                                  ? AppTheme.primary
                                  : AppTheme.textSecondary,
                            ),
                            const SizedBox(width: 12),
                            Text(
                              label,
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  })
                else
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: TextField(
                      controller: _textController,
                      maxLines: 4,
                      onChanged: (val) {
                        setState(() {
                          _answers[question.id] = val;
                        });
                      },
                      decoration: const InputDecoration(
                        hintText: 'Ketik jawaban Anda di sini...',
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(top: BorderSide(color: AppTheme.cardBorder)),
          ),
          child: Row(
            children: [
              if (_currentIndex > 0) ...[
                Expanded(
                  flex: 2,
                  child: OutlinedButton(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 48),
                      padding: const EdgeInsets.symmetric(horizontal: 10),
                    ),
                    onPressed: () => _goToQuestion(_currentIndex - 1),
                    child: const Text(
                      'Sebelumnya',
                      maxLines: 1,
                      softWrap: false,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
              ],
              Expanded(
                flex: 3,
                child: _currentIndex < session.questions.length - 1
                    ? ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          minimumSize: const Size(0, 48),
                        ),
                        onPressed: () => _goToQuestion(_currentIndex + 1),
                        child: const Text(
                          'Soal Berikutnya',
                          maxLines: 1,
                          softWrap: false,
                        ),
                      )
                    : ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          minimumSize: const Size(0, 48),
                          backgroundColor: AppTheme.accent,
                        ),
                        onPressed: _isSubmitting ? null : _confirmSubmit,
                        child: _isSubmitting
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    Colors.white,
                                  ),
                                ),
                              )
                            : const Text(
                                'Selesai & Kirim Quiz',
                                maxLines: 1,
                                softWrap: false,
                              ),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildResultView(LmsQuizResult res) {
    final passedColor = res.isPassed ? AppTheme.accent : AppTheme.warning;
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(title: const Text('Hasil Quiz')),
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircleAvatar(
                radius: 40,
                backgroundColor: passedColor.withValues(alpha: 0.14),
                child: Icon(
                  res.isPassed
                      ? Icons.emoji_events_rounded
                      : Icons.check_circle_outline_rounded,
                  color: passedColor,
                  size: 42,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                widget.quiz.title,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 10),
              if (res.showResult) ...[
                Text(
                  '${res.score.toStringAsFixed(1)}%',
                  style: TextStyle(
                    fontSize: 40,
                    fontWeight: FontWeight.w900,
                    color: passedColor,
                  ),
                ),
                const SizedBox(height: 6),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                  decoration: BoxDecoration(
                    color: passedColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    res.isPassed
                        ? 'LULUS (KKM ${res.passingScore})'
                        : 'BELUM MENCAPAI KKM (${res.passingScore})',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: passedColor,
                    ),
                  ),
                ),
              ] else
                Text(
                  res.message,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppTheme.textSecondary),
                ),
              const SizedBox(height: 12),
              Text(
                res.remainingAttempts > 0
                    ? 'Sisa percobaan: ${res.remainingAttempts}x'
                    : 'Percobaan quiz telah selesai.',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondary,
                ),
              ),
              const SizedBox(height: 28),
              ElevatedButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: const Text('Kembali ke Kursus'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _QuestionVideoBox extends StatefulWidget {
  final String url;

  const _QuestionVideoBox({required this.url});

  @override
  State<_QuestionVideoBox> createState() => _QuestionVideoBoxState();
}

class _QuestionVideoBoxState extends State<_QuestionVideoBox> {
  late final WebViewController _controller;

  @override
  void initState() {
    super.initState();
    final html = '''
      <!DOCTYPE html>
      <html>
      <head><meta name="viewport" content="width=device-width, initial-scale=1.0">
      <style>body,html{margin:0;padding:0;width:100%;height:100%;background:#000;} iframe{width:100%;height:100%;border:0;}</style>
      </head>
      <body><iframe src="${widget.url}" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></body>
      </html>
    ''';
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..loadHtmlString(html, baseUrl: 'https://perguruanpembda.com');
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 200,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: WebViewWidget(controller: _controller),
      ),
    );
  }
}
