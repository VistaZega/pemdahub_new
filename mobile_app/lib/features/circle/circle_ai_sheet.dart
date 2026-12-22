import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';

Future<void> showCircleAiInsightSheet(
  BuildContext context,
  CirclePostItem post,
) async {
  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (_) => _CircleAiInsightSheet(post: post),
  );
}

class _CircleAiInsightSheet extends StatefulWidget {
  final CirclePostItem post;

  const _CircleAiInsightSheet({required this.post});

  @override
  State<_CircleAiInsightSheet> createState() => _CircleAiInsightSheetState();
}

class _CircleAiInsightSheetState extends State<_CircleAiInsightSheet> {
  CircleAiInsightData? _data;
  bool _loading = true;
  String? _error;

  int? _selectedIndex;
  bool _claiming = false;
  String? _rewardMessage;
  bool _alreadyClaimed = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await CircleService.getAiInsightData(widget.post.id);
      if (!mounted) return;
      setState(() {
        _data = res;
        _alreadyClaimed = res.alreadyClaimed;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _answerQuiz(int index) async {
    final quiz = _data?.quiz;
    if (quiz == null || _selectedIndex != null) return;

    HapticFeedback.selectionClick();
    setState(() => _selectedIndex = index);

    if (index == quiz.correctIndex && !_alreadyClaimed) {
      setState(() => _claiming = true);
      try {
        final res = await CircleService.claimAiQuiz(widget.post.id);
        if (!mounted) return;
        setState(() {
          _claiming = false;
          _alreadyClaimed = true;
          _rewardMessage = (res['message'] ?? '🎉 Jawaban Benar! +2 Poin Reputasi Akademik').toString();
        });
      } catch (_) {
        if (mounted) {
          setState(() {
            _claiming = false;
            _rewardMessage = '🎉 Jawaban Benar!';
          });
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: DraggableScrollableSheet(
        initialChildSize: 0.72,
        minChildSize: 0.45,
        maxChildSize: 0.92,
        expand: false,
        builder: (_, scrollCtrl) => ListView(
          controller: scrollCtrl,
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
          children: [
            Center(
              child: Container(
                width: 42,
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
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFF7C3AED), Color(0xFFEC4899)],
                    ),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(
                    Icons.auto_awesome_rounded,
                    color: Colors.white,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 10),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Bedah Ilmu & Mini-Kuis AI',
                        style: TextStyle(
                          fontSize: 16.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Text(
                        'Jawab benar untuk +2 Poin Reputasi Akademik',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            if (_loading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 40),
                child: Column(
                  children: [
                    CircularProgressIndicator(),
                    SizedBox(height: 12),
                    Text(
                      'Pembda AI sedang membedah ilmu & menyiapkan kuis...',
                      style: TextStyle(
                        fontSize: 12.5,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
              )
            else if (_error != null || _data == null)
              Column(
                children: [
                  Text(
                    _error ?? 'Gagal memuat analisis AI.',
                    style: const TextStyle(color: AppTheme.danger),
                  ),
                  const SizedBox(height: 10),
                  ElevatedButton(
                    onPressed: _load,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              )
            else ...[
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFFF5F3FF), Color(0xFFFDF2F8)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFDDD6FE)),
                ),
                child: Text(
                  _data!.insight,
                  style: const TextStyle(
                    fontSize: 13.5,
                    height: 1.55,
                    color: AppTheme.textPrimary,
                  ),
                ),
              ),
              if (_data!.quiz != null) ...[
                const SizedBox(height: 16),
                _buildQuizCard(_data!.quiz!),
              ],
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildQuizCard(CircleAiQuiz quiz) {
    final answered = _selectedIndex != null;
    final isCorrect = answered && _selectedIndex == quiz.correctIndex;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFBFDBFE), width: 1.3),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primary.withValues(alpha: 0.05),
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
              const Text(
                '🎯 Mini-Kuis Cepat',
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.primary,
                ),
              ),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: _alreadyClaimed
                      ? const Color(0xFFECFDF5)
                      : const Color(0xFFFEF3C7),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _alreadyClaimed ? '✓ Sudah Diklaim' : '+2 Poin',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: _alreadyClaimed
                        ? const Color(0xFF047857)
                        : const Color(0xFFB45309),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            quiz.question,
            style: const TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w700,
              height: 1.4,
            ),
          ),
          const SizedBox(height: 10),
          ...List.generate(quiz.options.length, (i) {
            final opt = quiz.options[i];
            final isPicked = _selectedIndex == i;
            final isRight = i == quiz.correctIndex;

            Color bg = AppTheme.surface;
            Color border = AppTheme.cardBorder;
            Color textColor = AppTheme.textPrimary;

            if (answered) {
              if (isRight) {
                bg = const Color(0xFFECFDF5);
                border = const Color(0xFF10B981);
                textColor = const Color(0xFF065F46);
              } else if (isPicked && !isRight) {
                bg = const Color(0xFFFEF2F2);
                border = const Color(0xFFEF4444);
                textColor = const Color(0xFF991B1B);
              }
            }

            final letter = String.fromCharCode(65 + i);
            return Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: InkWell(
                borderRadius: BorderRadius.circular(12),
                onTap: answered ? null : () => _answerQuiz(i),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 10,
                  ),
                  decoration: BoxDecoration(
                    color: bg,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: border),
                  ),
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 12,
                        backgroundColor: border.withValues(alpha: 0.25),
                        child: Text(
                          letter,
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w800,
                            color: textColor,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          opt,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight:
                                isPicked || (answered && isRight)
                                    ? FontWeight.w700
                                    : FontWeight.w500,
                            color: textColor,
                          ),
                        ),
                      ),
                      if (answered && isRight)
                        const Icon(
                          Icons.check_circle_rounded,
                          color: Color(0xFF10B981),
                          size: 18,
                        )
                      else if (answered && isPicked && !isRight)
                        const Icon(
                          Icons.cancel_rounded,
                          color: Color(0xFFEF4444),
                          size: 18,
                        ),
                    ],
                  ),
                ),
              ),
            );
          }),
          if (_claiming)
            const Padding(
              padding: EdgeInsets.only(top: 6),
              child: LinearProgressIndicator(),
            ),
          if (answered) ...[
            const SizedBox(height: 6),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(11),
              decoration: BoxDecoration(
                color: isCorrect
                    ? const Color(0xFFECFDF5)
                    : const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: isCorrect
                      ? const Color(0xFF6EE7B7)
                      : const Color(0xFFFCD34D),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    isCorrect
                        ? (_rewardMessage ?? '🎉 Jawaban Benar!')
                        : 'Belum tepat, yuk pelajari penjelasannya:',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: isCorrect
                          ? const Color(0xFF065F46)
                          : const Color(0xFF92400E),
                    ),
                  ),
                  if (quiz.explanation.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      quiz.explanation,
                      style: const TextStyle(fontSize: 12.5, height: 1.4),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}
