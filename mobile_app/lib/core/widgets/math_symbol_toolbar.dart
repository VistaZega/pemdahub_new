import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import 'rich_math_text.dart';

class MathSymbolItem {
  final String label;
  final String snippet;

  const MathSymbolItem(this.label, this.snippet);
}

class MathSymbolToolbar extends StatelessWidget {
  final TextEditingController controller;
  final VoidCallback? onInserted;

  const MathSymbolToolbar({
    super.key,
    required this.controller,
    this.onInserted,
  });

  static const List<MathSymbolItem> symbols = [
    MathSymbolItem('a/b', r'$\frac{a}{b}$'),
    MathSymbolItem('√x', r'$\sqrt{x}$'),
    MathSymbolItem('x²', r'$x^{2}$'),
    MathSymbolItem('xᵢ', r'$x_{i}$'),
    MathSymbolItem('∫', r'$\int_{a}^{b}$'),
    MathSymbolItem('∑', r'$\sum_{i=1}^{n}$'),
    MathSymbolItem('n!', r'$n!$'),
    MathSymbolItem('π', r'$\pi$'),
    MathSymbolItem('θ', r'$\theta$'),
    MathSymbolItem('Δ', r'$\Delta$'),
    MathSymbolItem('Ω', r'$\Omega$'),
    MathSymbolItem('α', r'$\alpha$'),
    MathSymbolItem('β', r'$\beta$'),
    MathSymbolItem('λ', r'$\lambda$'),
    MathSymbolItem('×', '×'),
    MathSymbolItem('÷', '÷'),
    MathSymbolItem('±', '±'),
    MathSymbolItem('≤', '≤'),
    MathSymbolItem('≥', '≥'),
    MathSymbolItem('≠', '≠'),
    MathSymbolItem('°', '°'),
  ];

  void _insert(String snippet) {
    final text = controller.text;
    final sel = controller.selection;
    final start = sel.isValid && sel.start >= 0 ? sel.start : text.length;
    final end = sel.isValid && sel.end >= 0 ? sel.end : text.length;
    final newText = text.replaceRange(start, end, snippet);
    controller.value = TextEditingValue(
      text: newText,
      selection: TextSelection.collapsed(offset: start + snippet.length),
    );
    onInserted?.call();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Sisipkan Simbol / Rumus Matematika & Fisika:',
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: AppTheme.textSecondary,
          ),
        ),
        const SizedBox(height: 5),
        SizedBox(
          height: 34,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: symbols.length,
            separatorBuilder: (_, __) => const SizedBox(width: 6),
            itemBuilder: (context, idx) {
              final s = symbols[idx];
              return ActionChip(
                label: Text(
                  s.label,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary,
                  ),
                ),
                backgroundColor: AppTheme.primary.withValues(alpha: 0.08),
                side: BorderSide(color: AppTheme.primary.withValues(alpha: 0.2)),
                padding: const EdgeInsets.symmetric(horizontal: 4),
                visualDensity: VisualDensity.compact,
                onPressed: () => _insert(s.snippet),
              );
            },
          ),
        ),
      ],
    );
  }
}

class MathLivePreviewBox extends StatelessWidget {
  final String content;

  const MathLivePreviewBox({super.key, required this.content});

  @override
  Widget build(BuildContext context) {
    final trimmed = content.trim();
    if (trimmed.isEmpty) {
      return const SizedBox.shrink();
    }
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Pratinjau Tampilan Soal:',
            style: TextStyle(
              fontSize: 10.5,
              fontWeight: FontWeight.w700,
              color: AppTheme.textSecondary,
            ),
          ),
          const SizedBox(height: 4),
          RichMathText(content: trimmed, fontSize: 13.5),
        ],
      ),
    );
  }
}
