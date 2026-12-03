import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_widget_from_html_core/flutter_widget_from_html_core.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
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
        _error = 'Gagal memulai kuis. Coba lagi.';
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
        title: const Text('Kirim Jawaban Kuis?'),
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
            child: const Text('Kirim Kuis'),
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
          child: Text('Kuis ini belum memiliki butir soal.'),
        ),
      );
    }

    final question = session.questions[_currentIndex];
    final currentAnswer = _answers[question.id] ?? '';

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Text(
          session.quizTitle,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
        ),
        actions: [
          if (_remainingSeconds != null)
            Container(
              margin: const EdgeInsets.only(right: 14),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: (_remainingSeconds! <= 60
                        ? AppTheme.danger
                        : AppTheme.primary)
                    .withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                children: [
                  Icon(
                    Icons.timer_outlined,
                    size: 16,
                    color: _remainingSeconds! <= 60
                        ? AppTheme.danger
                        : AppTheme.primary,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    _formatTime(_remainingSeconds!),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: _remainingSeconds! <= 60
                          ? AppTheme.danger
                          : AppTheme.primary,
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
      body: Column(
        children: [
          // Navigasi Nomor Soal
          Container(
            height: 54,
            color: AppTheme.surface,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
              scrollDirection: Axis.horizontal,
              itemCount: session.questions.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                final q = session.questions[index];
                final isCurrent = index == _currentIndex;
                final isAnswered =
                    (_answers[q.id] ?? '').trim().isNotEmpty;
                return InkWell(
                  onTap: () => _goToQuestion(index),
                  borderRadius: BorderRadius.circular(10),
                  child: Container(
                    width: 36,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: isCurrent
                          ? AppTheme.primary
                          : (isAnswered ? AppTheme.accent : Colors.white),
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
              padding: const EdgeInsets.all(18),
              children: [
                Text(
                  'Soal ${_currentIndex + 1} dari ${session.questions.length}',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary,
                  ),
                ),
                const SizedBox(height: 10),
                HtmlWidget(
                  question.question,
                  textStyle: const TextStyle(
                    fontSize: 15,
                    height: 1.55,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.textPrimary,
                  ),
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
                const SizedBox(height: 18),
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
                      borderRadius: BorderRadius.circular(12),
                      child: Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? AppTheme.primary.withValues(alpha: 0.08)
                              : Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primary
                                : AppTheme.cardBorder,
                            width: isSelected ? 1.6 : 1,
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              width: 28,
                              height: 28,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(
                                color: isSelected
                                    ? AppTheme.primary
                                    : AppTheme.surface,
                                borderRadius: BorderRadius.circular(8),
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
                                padding: const EdgeInsets.only(top: 4),
                                child: Text(
                                  opt.label,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    color: AppTheme.textPrimary,
                                  ),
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
                      borderRadius: BorderRadius.circular(12),
                      child: Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? AppTheme.primary.withValues(alpha: 0.08)
                              : Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primary
                                : AppTheme.cardBorder,
                            width: isSelected ? 1.6 : 1,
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
                  TextField(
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
              if (_currentIndex > 0)
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _goToQuestion(_currentIndex - 1),
                    child: const Text('Sebelumnya'),
                  ),
                ),
              if (_currentIndex > 0) const SizedBox(width: 10),
              Expanded(
                flex: 2,
                child: _currentIndex < session.questions.length - 1
                    ? ElevatedButton(
                        onPressed: () => _goToQuestion(_currentIndex + 1),
                        child: const Text('Soal Berikutnya'),
                      )
                    : ElevatedButton(
                        style: ElevatedButton.styleFrom(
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
                            : const Text('Selesai & Kirim Kuis'),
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
      appBar: AppBar(title: const Text('Hasil Kuis')),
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
                    : 'Percobaan kuis telah selesai.',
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
