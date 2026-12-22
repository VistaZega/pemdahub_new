import 'dart:math' as math;
import 'package:flutter/material.dart';

class PembdaCircleLogo extends StatefulWidget {
  final double size;
  final bool animated;

  const PembdaCircleLogo({
    super.key,
    this.size = 44,
    this.animated = true,
  });

  @override
  State<PembdaCircleLogo> createState() => _PembdaCircleLogoState();
}

class _PembdaCircleLogoState extends State<PembdaCircleLogo>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 18),
    );
    if (widget.animated) {
      _controller.repeat();
    }
  }

  @override
  void didUpdateWidget(covariant PembdaCircleLogo oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.animated && !_controller.isAnimating) {
      _controller.repeat();
    } else if (!widget.animated && _controller.isAnimating) {
      _controller.stop();
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: widget.size,
      height: widget.size,
      child: AnimatedBuilder(
        animation: _controller,
        builder: (context, _) {
          return CustomPaint(
            painter: _PembdaCirclePainter(progress: _controller.value),
          );
        },
      ),
    );
  }
}

class _PembdaCirclePainter extends CustomPainter {
  final double progress;

  const _PembdaCirclePainter({required this.progress});

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.width / 200.0;
    canvas.save();
    canvas.scale(s, s);

    const center = Offset(100, 100);

    // 1. Pastel clay-glass rounded backdrop
    final bgRect = RRect.fromRectAndRadius(
      const Rect.fromLTWH(4, 4, 192, 192),
      const Radius.circular(46),
    );
    final bgPaint = Paint()
      ..shader = const RadialGradient(
        center: Alignment(-0.3, -0.4),
        radius: 0.9,
        colors: [
          Color(0xFFFFFFFF),
          Color(0xFFFDF2F8),
          Color(0xFFF0F9FF),
          Color(0xFFFEFCE8),
        ],
        stops: [0.0, 0.5, 0.85, 1.0],
      ).createShader(const Rect.fromLTWH(4, 4, 192, 192));
    canvas.drawRRect(bgRect, bgPaint);

    final borderPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5
      ..color = const Color(0xFFFBCFE8);
    canvas.drawRRect(bgRect, borderPaint);

    // 2. Faint dashed orbital guides
    _drawDashedCircle(canvas, center, 76, const Color(0xFFFBCFE8).withValues(alpha: 0.75), 1.8, 4, 6);
    _drawDashedCircle(canvas, center, 63, const Color(0xFFBAE6FD).withValues(alpha: 0.7), 1.4, 3, 5);
    _drawDashedCircle(canvas, center, 50, const Color(0xFFFEF08A).withValues(alpha: 0.7), 1.2, 2, 4);

    // 3. Orbit 1: Sky / Cyan (Clockwise)
    final spinSlow = progress * 2 * math.pi;
    _drawOrbitArc(
      canvas: canvas,
      center: center,
      radius: 76,
      rotation: spinSlow,
      startAngle: -math.pi / 2,
      sweepAngle: 1.77,
      strokeWidth: 5.5,
      colors: const [Color(0xFF0284C7), Color(0xFF38BDF8)],
      headColor: const Color(0xFF0284C7),
      headRadius: 5.0,
    );

    // 4. Orbit 2: Rose / Pink (Counter-Clockwise, faster)
    final spinReverse = -progress * 4 * math.pi;
    _drawOrbitArc(
      canvas: canvas,
      center: center,
      radius: 63,
      rotation: spinReverse,
      startAngle: 0.0,
      sweepAngle: 1.76,
      strokeWidth: 5.0,
      colors: const [Color(0xFFF43F5E), Color(0xFFFB7185)],
      headColor: const Color(0xFFF43F5E),
      headRadius: 4.8,
    );

    // 5. Orbit 3: Amber Sun (Clockwise)
    final spinAmber = progress * 4 * math.pi;
    _drawOrbitArc(
      canvas: canvas,
      center: center,
      radius: 50,
      rotation: spinAmber,
      startAngle: -2.356,
      sweepAngle: 1.57,
      strokeWidth: 4.2,
      colors: const [Color(0xFFF59E0B), Color(0xFFFBBF24)],
      headColor: const Color(0xFFF59E0B),
      headRadius: 4.2,
    );

    // 6. Central Monogram "C" with soft pulse & 3D gloss
    final pulse = 1.0 + 0.035 * math.sin(progress * 6 * math.pi);
    canvas.save();
    canvas.translate(100, 100);
    canvas.scale(pulse, pulse);
    canvas.translate(-100, -100);

    canvas.drawCircle(
      center,
      30,
      Paint()..color = Colors.white.withValues(alpha: 0.95),
    );

    final cPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 14
      ..strokeCap = StrokeCap.round
      ..shader = const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [
          Color(0xFFE11D48),
          Color(0xFF9333EA),
          Color(0xFF0284C7),
        ],
      ).createShader(const Rect.fromLTWH(68, 68, 64, 64));

    canvas.drawArc(
      Rect.fromCircle(center: center, radius: 32),
      0.785,
      4.712,
      false,
      cPaint,
    );

    // 3D gloss highlight
    final glossPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5
      ..strokeCap = StrokeCap.round
      ..color = Colors.white.withValues(alpha: 0.75);
    canvas.drawArc(
      Rect.fromCircle(center: center, radius: 30),
      0.84,
      4.60,
      false,
      glossPaint,
    );

    // Amber pearl terminal bead
    const pearlPos = Offset(128, 119);
    canvas.drawCircle(pearlPos, 5.2, Paint()..color = const Color(0xFFFBBF24));
    canvas.drawCircle(
      pearlPos,
      5.2,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.2
        ..color = Colors.white,
    );
    canvas.drawCircle(
      const Offset(126.5, 117.5),
      1.8,
      Paint()..color = Colors.white.withValues(alpha: 0.95),
    );
    canvas.restore();

    // 7. Micro sparkle stars
    final twinkle = 0.55 + 0.45 * math.sin(progress * 8 * math.pi);
    canvas.drawCircle(
      const Offset(36, 42),
      2.3,
      Paint()..color = const Color(0xFFF43F5E).withValues(alpha: twinkle),
    );
    canvas.drawCircle(
      const Offset(164, 48),
      2.5,
      Paint()..color = const Color(0xFF38BDF8).withValues(alpha: 1.0 - twinkle * 0.4),
    );
    canvas.drawCircle(
      const Offset(168, 154),
      2.3,
      Paint()..color = const Color(0xFFFBBF24).withValues(alpha: twinkle),
    );
    canvas.drawCircle(
      const Offset(34, 148),
      2.1,
      Paint()..color = const Color(0xFF34D399).withValues(alpha: 1.0 - twinkle * 0.4),
    );

    canvas.restore();
  }

  void _drawDashedCircle(
    Canvas canvas,
    Offset center,
    double radius,
    Color color,
    double strokeWidth,
    double dashLen,
    double gapLen,
  ) {
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..color = color;
    final circumference = 2 * math.pi * radius;
    final stepAngle = (dashLen + gapLen) / radius;
    final dashAngle = dashLen / radius;
    final count = (circumference / (dashLen + gapLen)).floor();
    final rect = Rect.fromCircle(center: center, radius: radius);
    for (int i = 0; i < count; i++) {
      canvas.drawArc(rect, i * stepAngle, dashAngle, false, paint);
    }
  }

  void _drawOrbitArc({
    required Canvas canvas,
    required Offset center,
    required double radius,
    required double rotation,
    required double startAngle,
    required double sweepAngle,
    required double strokeWidth,
    required List<Color> colors,
    required Color headColor,
    required double headRadius,
  }) {
    canvas.save();
    canvas.translate(center.dx, center.dy);
    canvas.rotate(rotation);
    canvas.translate(-center.dx, -center.dy);

    final rect = Rect.fromCircle(center: center, radius: radius);
    final arcPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..strokeCap = StrokeCap.round
      ..shader = LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: colors,
      ).createShader(rect);
    canvas.drawArc(rect, startAngle, sweepAngle, false, arcPaint);

    final endAngle = startAngle + sweepAngle;
    final head = Offset(
      center.dx + radius * math.cos(endAngle),
      center.dy + radius * math.sin(endAngle),
    );
    canvas.drawCircle(head, headRadius, Paint()..color = headColor);
    canvas.drawCircle(
      head - Offset(headRadius * 0.3, headRadius * 0.3),
      headRadius * 0.36,
      Paint()..color = Colors.white.withValues(alpha: 0.9),
    );

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _PembdaCirclePainter oldDelegate) =>
      oldDelegate.progress != progress;
}
