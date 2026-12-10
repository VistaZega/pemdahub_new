import 'dart:async';

import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/rich_math_text.dart';
import '../../data/models/academic_models.dart';
import '../../data/services/academic_service.dart';

class CbtExamPlayerScreen extends StatefulWidget {
  final CbtStartSessionData initialData;

  const CbtExamPlayerScreen({super.key, required this.initialData});

  @override
  State<CbtExamPlayerScreen> createState() => _CbtExamPlayerScreenState();
}

class _CbtExamPlayerScreenState extends State<CbtExamPlayerScreen>
    with WidgetsBindingObserver {
  late final List<CbtQuestionItem> _questions;
  int _currentIndex = 0;
  late int _remainingSeconds;
  late bool _isPaused;
  bool _submitting = false;
  bool _saving = false;
  bool _finished = false;
  bool _handlingTabViolation = false;
  Timer? _countdownTimer;
  Timer? _heartbeatTimer;
  Timer? _textDebounce;
  final TextEditingController _textController = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _questions = widget.initialData.questions;
    _remainingSeconds = widget.initialData.remainingSeconds;
    _isPaused = widget.initialData.isPaused;
    _syncTextController();
    _startTimers();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _countdownTimer?.cancel();
    _heartbeatTimer?.cancel();
    _textDebounce?.cancel();
    _textController.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (_finished || !widget.initialData.preventTabSwitch) return;
    if (state == AppLifecycleState.paused) {
      _reportTabSwitch();
    }
  }

  void _startTimers() {
    _countdownTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted || _finished || _isPaused) return;
      if (_remainingSeconds <= 1) {
        setState(() => _remainingSeconds = 0);
        _submitExam(autoReason: 'Waktu ujian telah habis.');
      } else {
        setState(() => _remainingSeconds--);
      }
    });

    _heartbeatTimer = Timer.periodic(const Duration(seconds: 15), (_) async {
      if (!mounted || _finished) return;
      try {
        final res = await AcademicService.cbtHeartbeat(widget.initialData.sessionId);
        if (!mounted || _finished) return;
        final autoSub = res['auto_submitted'] == true;
        if (autoSub) {
          final rawRes = res['result'];
          _navigateToResult(
            showResult: res['show_result'] != false,
            allowReview: res['allow_review'] == true,
            result: rawRes is Map<String, dynamic>
                ? CbtSessionResultData.fromJson(rawRes)
                : null,
            message: 'Waktu ujian habis. Jawaban dikumpulkan otomatis.',
          );
          return;
        }
        setState(() {
          _isPaused = res['is_paused'] == true;
          final rem = (res['remaining_seconds'] as num?)?.toInt();
          if (rem != null && rem >= 0) {
            _remainingSeconds = rem;
          }
        });
      } catch (_) {
        // Abaikan gangguan jaringan sementara pada heartbeat
      }
    });
  }

  Future<void> _reportTabSwitch() async {
    if (_handlingTabViolation || _finished) return;
    _handlingTabViolation = true;
    try {
      final res = await AcademicService.reportCbtTabSwitch(widget.initialData.sessionId);
      if (!mounted || _finished) return;
      if (res['auto_submitted'] == true) {
        final rawRes = res['result'];
        _navigateToResult(
          showResult: res['show_result'] != false,
          allowReview: res['allow_review'] == true,
          result: rawRes is Map<String, dynamic>
              ? CbtSessionResultData.fromJson(rawRes)
              : null,
          message: (res['message'] as String?) ??
              'Ujian dikumpulkan otomatis karena terlalu sering meninggalkan layar ujian.',
        );
        return;
      }
      final rem = (res['remaining'] as num?)?.toInt() ?? 0;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Peringatan: Dilarang meninggalkan layar ujian! Sisa toleransi: $rem kali.'),
          backgroundColor: AppTheme.danger,
        ),
      );
    } catch (_) {
      // ignore
    } finally {
      _handlingTabViolation = false;
    }
  }

  void _syncTextController() {
    if (_questions.isEmpty) return;
    final q = _questions[_currentIndex];
    _textController.text = q.textAnswer ?? '';
    _textController.selection = TextSelection.fromPosition(
      TextPosition(offset: _textController.text.length),
    );
  }

  void _goToIndex(int index) {
    if (index < 0 || index >= _questions.length) return;
    _flushTextIfNeeded();
    setState(() {
      _currentIndex = index;
      _syncTextController();
    });
  }

  void _flushTextIfNeeded() {
    if (_textDebounce?.isActive ?? false) {
      _textDebounce!.cancel();
      if (_questions.isNotEmpty) {
        final q = _questions[_currentIndex];
        if (q.questionType == 'essay' || q.questionType == 'fill_blank') {
          _saveCurrentAnswer(q);
        }
      }
    }
  }

  Future<void> _saveCurrentAnswer(CbtQuestionItem q) async {
    setState(() => _saving = true);
    try {
      await AcademicService.saveCbtAnswer(
        sessionId: widget.initialData.sessionId,
        questionId: q.id,
        selectedOption: q.selectedOption,
        textAnswer: q.textAnswer,
        isFlagged: q.isFlagged,
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal menyimpan jawaban: $e'), backgroundColor: AppTheme.danger),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _confirmAndSubmit() async {
    final answered = _questions.where((q) => q.isAnswered).length;
    final flagged = _questions.where((q) => q.isFlagged).length;
    final unanswered = _questions.length - answered;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Kumpulkan Ujian CBT?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Terjawab: $answered dari ${_questions.length} soal'),
            if (unanswered > 0)
              Text(
                'Belum dijawab: $unanswered soal',
                style: const TextStyle(color: AppTheme.danger, fontWeight: FontWeight.w700),
              ),
            if (flagged > 0)
              Text(
                'Ditandai ragu-ragu: $flagged soal',
                style: const TextStyle(color: AppTheme.warning, fontWeight: FontWeight.w700),
              ),
            const SizedBox(height: 8),
            const Text('Setelah dikumpulkan, jawaban tidak dapat diubah lagi.'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Periksa Lagi'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Kumpulkan'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await _submitExam();
    }
  }

  Future<void> _submitExam({String? autoReason}) async {
    if (_submitting || _finished) return;
    _flushTextIfNeeded();
    setState(() => _submitting = true);
    try {
      final res = await AcademicService.submitCbtSession(widget.initialData.sessionId);
      if (!mounted) return;
      final rawResult = res['result'];
      _navigateToResult(
        showResult: res['show_result'] != false,
        allowReview: res['allow_review'] == true,
        result: rawResult is Map<String, dynamic>
            ? CbtSessionResultData.fromJson(rawResult)
            : null,
        message: autoReason,
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal mengumpulkan: $e'), backgroundColor: AppTheme.danger),
      );
    }
  }

  void _navigateToResult({
    required bool showResult,
    required bool allowReview,
    CbtSessionResultData? result,
    String? message,
  }) {
    _finished = true;
    _countdownTimer?.cancel();
    _heartbeatTimer?.cancel();
    Navigator.of(context).pushReplacement<void, void>(
      MaterialPageRoute<void>(
        builder: (_) => CbtResultScreen(
          examTitle: widget.initialData.examTitle,
          subjectName: widget.initialData.subjectName,
          sessionId: widget.initialData.sessionId,
          showResult: showResult,
          allowReview: allowReview,
          result: result,
          infoMessage: message,
        ),
      ),
    );
  }

  void _openQuestionGrid() {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        final answeredCount = _questions.where((q) => q.isAnswered).length;
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 18),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Text(
                      'Navigasi Nomor Soal',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                    ),
                    const Spacer(),
                    Text(
                      '$answeredCount/${_questions.length} terjawab',
                      style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Flexible(
                  child: GridView.builder(
                    shrinkWrap: true,
                    gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 6,
                      mainAxisSpacing: 8,
                      crossAxisSpacing: 8,
                    ),
                    itemCount: _questions.length,
                    itemBuilder: (_, idx) {
                      final q = _questions[idx];
                      final isCur = idx == _currentIndex;
                      Color bg = const Color(0xFFF1F5F9);
                      Color fg = AppTheme.textPrimary;
                      if (q.isFlagged) {
                        bg = AppTheme.warning.withValues(alpha: 0.22);
                        fg = const Color(0xFFB45309);
                      } else if (q.isAnswered) {
                        bg = AppTheme.accent;
                        fg = Colors.white;
                      }
                      return InkWell(
                        borderRadius: BorderRadius.circular(10),
                        onTap: () {
                          Navigator.of(ctx).pop();
                          _goToIndex(idx);
                        },
                        child: Container(
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: bg,
                            borderRadius: BorderRadius.circular(10),
                            border: isCur
                                ? Border.all(color: AppTheme.primary, width: 2.2)
                                : null,
                          ),
                          child: Text(
                            '${idx + 1}',
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              color: fg,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  String _formatClock(int sec) {
    final m = (sec ~/ 60).toString().padLeft(2, '0');
    final s = (sec % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  void _showZoomImage(String url) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(12),
        child: InteractiveViewer(
          child: Stack(
            children: [
              Center(child: Image.network(url, fit: BoxFit.contain)),
              Positioned(
                top: 8,
                right: 8,
                child: IconButton(
                  icon: const Icon(Icons.close_rounded, color: Colors.white),
                  onPressed: () => Navigator.of(ctx).pop(),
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
    if (_questions.isEmpty) {
      return Scaffold(
        appBar: AppBar(title: Text(widget.initialData.examTitle)),
        body: const Center(child: Text('Soal ujian tidak tersedia.')),
      );
    }

    final q = _questions[_currentIndex];
    final isLowTime = _remainingSeconds <= 300;
    final answeredCount = _questions.where((item) => item.isAnswered).length;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        await _confirmAndSubmit();
      },
      child: Scaffold(
        backgroundColor: AppTheme.surface,
        appBar: AppBar(
          automaticallyImplyLeading: false,
          title: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                widget.initialData.examTitle,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
              ),
              Text(
                'Soal ${_currentIndex + 1} dari ${_questions.length} • $answeredCount terjawab',
                style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
              ),
            ],
          ),
          actions: [
            Container(
              margin: const EdgeInsets.symmetric(vertical: 10),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(
                color: (isLowTime ? AppTheme.danger : AppTheme.primary)
                    .withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                children: [
                  Icon(
                    Icons.timer_rounded,
                    size: 15,
                    color: isLowTime ? AppTheme.danger : AppTheme.primary,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    _formatClock(_remainingSeconds),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: isLowTime ? AppTheme.danger : AppTheme.primary,
                    ),
                  ),
                ],
              ),
            ),
            IconButton(
              tooltip: 'Peta Soal',
              icon: const Icon(Icons.grid_view_rounded),
              onPressed: _openQuestionGrid,
            ),
          ],
        ),
        body: Stack(
          children: [
            ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                      decoration: BoxDecoration(
                        color: AppTheme.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'Soal #${_currentIndex + 1} (${q.points} Poin)',
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.primary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    if (_saving)
                      const Text(
                        'Menyimpan...',
                        style: TextStyle(fontSize: 11, color: AppTheme.textSecondary),
                      ),
                    const Spacer(),
                    TextButton.icon(
                      onPressed: () {
                        setState(() => q.isFlagged = !q.isFlagged);
                        _saveCurrentAnswer(q);
                      },
                      icon: Icon(
                        q.isFlagged ? Icons.flag_rounded : Icons.outlined_flag_rounded,
                        size: 18,
                        color: q.isFlagged ? AppTheme.warning : AppTheme.textSecondary,
                      ),
                      label: Text(
                        'Ragu',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: q.isFlagged ? AppTheme.warning : AppTheme.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(15),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      RichMathText(content: q.questionText, fontSize: 15),
                      if (q.questionImage != null && q.questionImage!.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        GestureDetector(
                          onTap: () => _showZoomImage(q.questionImage!),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Image.network(
                              q.questionImage!,
                              fit: BoxFit.contain,
                              errorBuilder: (_, __, ___) => const SizedBox.shrink(),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                if (q.questionType == 'essay' || q.questionType == 'fill_blank')
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: TextField(
                      controller: _textController,
                      maxLines: q.questionType == 'essay' ? 6 : 2,
                      decoration: InputDecoration(
                        hintText: q.questionType == 'essay'
                            ? 'Tulis jawaban uraian Anda di sini...'
                            : 'Tulis jawaban singkat Anda di sini...',
                        border: InputBorder.none,
                      ),
                      onChanged: (val) {
                        q.textAnswer = val;
                        _textDebounce?.cancel();
                        _textDebounce = Timer(const Duration(milliseconds: 650), () {
                          if (mounted) _saveCurrentAnswer(q);
                        });
                      },
                    ),
                  )
                else
                  ...q.options.map((opt) {
                    final selected = q.selectedOption == opt.label;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: () {
                          setState(() => q.selectedOption = opt.label);
                          _saveCurrentAnswer(q);
                        },
                        child: Container(
                          padding: const EdgeInsets.all(13),
                          decoration: BoxDecoration(
                            color: selected
                                ? AppTheme.primary.withValues(alpha: 0.08)
                                : Colors.white,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(
                              color: selected ? AppTheme.primary : AppTheme.cardBorder,
                              width: selected ? 1.8 : 1,
                            ),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                width: 30,
                                height: 30,
                                alignment: Alignment.center,
                                decoration: BoxDecoration(
                                  color: selected ? AppTheme.primary : const Color(0xFFF1F5F9),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  opt.label,
                                  style: TextStyle(
                                    fontWeight: FontWeight.w800,
                                    color: selected ? Colors.white : AppTheme.textPrimary,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    if (opt.text.trim().isNotEmpty)
                                      RichMathText(content: opt.text, fontSize: 14.5),
                                    if (opt.imageUrl != null && opt.imageUrl!.isNotEmpty) ...[
                                      const SizedBox(height: 6),
                                      ClipRRect(
                                        borderRadius: BorderRadius.circular(8),
                                        child: Image.network(opt.imageUrl!, fit: BoxFit.contain),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
              ],
            ),
            if (_isPaused)
              Container(
                color: Colors.black.withValues(alpha: 0.72),
                alignment: Alignment.center,
                padding: const EdgeInsets.all(24),
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: const [
                        Icon(Icons.pause_circle_filled_rounded, size: 52, color: AppTheme.warning),
                        SizedBox(height: 10),
                        Text(
                          'Ujian Dijeda Sementara',
                          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                        ),
                        SizedBox(height: 6),
                        Text(
                          'Timer berhenti sementara hingga pengawas melanjutkan ujian.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 13, color: AppTheme.textSecondary),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
          ],
        ),
        bottomNavigationBar: SafeArea(
          child: Container(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
            decoration: const BoxDecoration(
              color: Colors.white,
              border: Border(top: BorderSide(color: AppTheme.cardBorder)),
            ),
            child: Row(
              children: [
                OutlinedButton(
                  onPressed: _currentIndex > 0 ? () => _goToIndex(_currentIndex - 1) : null,
                  child: const FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Text('Sebelumnya', maxLines: 1),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _currentIndex < _questions.length - 1
                      ? ElevatedButton(
                          onPressed: () => _goToIndex(_currentIndex + 1),
                          child: const Text('Soal Berikutnya'),
                        )
                      : ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(backgroundColor: AppTheme.accent),
                          onPressed: _submitting ? null : _confirmAndSubmit,
                          icon: const Icon(Icons.check_circle_rounded, size: 18),
                          label: Text(_submitting ? 'Mengirim...' : 'Kumpulkan Ujian'),
                        ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class CbtResultScreen extends StatelessWidget {
  final String examTitle;
  final String subjectName;
  final int sessionId;
  final bool showResult;
  final bool allowReview;
  final CbtSessionResultData? result;
  final String? infoMessage;

  const CbtResultScreen({
    super.key,
    required this.examTitle,
    required this.subjectName,
    required this.sessionId,
    required this.showResult,
    required this.allowReview,
    this.result,
    this.infoMessage,
  });

  @override
  Widget build(BuildContext context) {
    final passed = result?.isPassed ?? true;
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Hasil Ujian CBT')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          if (infoMessage != null && infoMessage!.isNotEmpty) ...[
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 12),
              decoration: BoxDecoration(
                color: AppTheme.warning.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(infoMessage!, style: const TextStyle(fontSize: 12.5)),
            ),
          ],
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: AppTheme.cardBorder),
            ),
            child: Column(
              children: [
                Icon(
                  showResult
                      ? (passed ? Icons.emoji_events_rounded : Icons.assignment_turned_in_rounded)
                      : Icons.check_circle_rounded,
                  size: 56,
                  color: showResult
                      ? (passed ? AppTheme.accent : AppTheme.warning)
                      : AppTheme.primary,
                ),
                const SizedBox(height: 10),
                Text(
                  examTitle,
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                ),
                Text(
                  subjectName,
                  style: const TextStyle(fontSize: 13, color: AppTheme.textSecondary),
                ),
                const SizedBox(height: 16),
                if (!showResult || result == null)
                  const Text(
                    'Jawaban Anda telah berhasil dikumpulkan. Nilai ujian akan diumumkan oleh guru/sekolah.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 13.5, color: AppTheme.textSecondary),
                  )
                else ...[
                  Text(
                    result!.finalScore.toStringAsFixed(1),
                    style: TextStyle(
                      fontSize: 42,
                      fontWeight: FontWeight.w900,
                      color: passed ? AppTheme.accent : AppTheme.danger,
                    ),
                  ),
                  Text(
                    'Predikat ${result!.predicate} • ${passed ? 'Tuntas (KKM ${result!.passingScore.toStringAsFixed(0)})' : 'Belum Tuntas'}',
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: passed ? AppTheme.accent : AppTheme.danger,
                    ),
                  ),
                  const Divider(height: 24),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceAround,
                    children: [
                      _Metric(label: 'Benar', value: '${result!.correctAnswers}', color: AppTheme.accent),
                      _Metric(label: 'Salah', value: '${result!.wrongAnswers}', color: AppTheme.danger),
                      _Metric(label: 'Kosong', value: '${result!.unanswered}', color: AppTheme.textSecondary),
                    ],
                  ),
                  if (result!.pendingEssaysCount > 0) ...[
                    const SizedBox(height: 12),
                    Text(
                      '${result!.pendingEssaysCount} soal uraian menunggu koreksi guru.',
                      style: const TextStyle(fontSize: 12, color: AppTheme.warning, fontWeight: FontWeight.w700),
                    ),
                  ],
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (allowReview && sessionId > 0)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: OutlinedButton.icon(
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => CbtReviewScreen(sessionId: sessionId),
                  ),
                ),
                icon: const Icon(Icons.fact_check_outlined),
                label: const Text('Review Pembahasan Jawaban'),
              ),
            ),
          ElevatedButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Kembali ke Daftar Ujian'),
          ),
        ],
      ),
    );
  }
}

class _Metric extends StatelessWidget {
  final String label;
  final String value;
  final Color color;

  const _Metric({required this.label, required this.value, required this.color});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: color)),
        Text(label, style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary)),
      ],
    );
  }
}

class CbtReviewScreen extends StatefulWidget {
  final int sessionId;

  const CbtReviewScreen({super.key, required this.sessionId});

  @override
  State<CbtReviewScreen> createState() => _CbtReviewScreenState();
}

class _CbtReviewScreenState extends State<CbtReviewScreen> {
  late Future<CbtReviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = AcademicService.getCbtReview(widget.sessionId);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Review Jawaban CBT')),
      body: FutureBuilder<CbtReviewData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(snapshot.error.toString(), textAlign: TextAlign.center),
              ),
            );
          }

          final data = snapshot.data!;
          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
            itemCount: data.items.length,
            itemBuilder: (_, idx) {
              final item = data.items[idx];
              final ok = item.isCorrect == true;
              return Card(
                margin: const EdgeInsets.only(bottom: 12),
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            'Soal #${idx + 1}',
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                          const Spacer(),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: (ok ? AppTheme.accent : AppTheme.danger).withValues(alpha: 0.12),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              item.isCorrect == null
                                  ? 'Skor ${item.scoreObtained}'
                                  : (ok ? 'Benar' : 'Salah'),
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: item.isCorrect == null
                                    ? AppTheme.primary
                                    : (ok ? AppTheme.accent : AppTheme.danger),
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      RichMathText(content: item.questionText, fontSize: 14),
                      const SizedBox(height: 8),
                      Text(
                        'Jawaban Anda: ${item.selectedOption ?? (item.textAnswer?.isNotEmpty == true ? item.textAnswer! : "-")}',
                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                      ),
                      if (data.showAnswerKey &&
                          (item.correctOption != null || item.answerKey != null)) ...[
                        const SizedBox(height: 4),
                        Text(
                          'Kunci Jawaban: ${item.correctOption ?? item.answerKey}',
                          style: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.accent,
                          ),
                        ),
                      ],
                      if (data.showAnswerKey &&
                          item.explanation != null &&
                          item.explanation!.trim().isNotEmpty) ...[
                        const SizedBox(height: 6),
                        RichMathText(content: item.explanation!, fontSize: 12.5),
                      ],
                    ],
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
