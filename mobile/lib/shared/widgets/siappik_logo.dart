import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../theme/app_colors.dart';

/// Logo resmi SI-APPIK Dinas PUPR (1:1 vektor SVG web logo-siappik-dark & white).
class SiAppikLogo extends StatelessWidget {
  final double height;
  final bool isLight;

  const SiAppikLogo({
    super.key,
    this.height = 42,
    this.isLight = false,
  });

  const SiAppikLogo.dark({super.key, this.height = 42}) : isLight = false;
  const SiAppikLogo.light({super.key, this.height = 42}) : isLight = true;

  @override
  Widget build(BuildContext context) {
    // Aspek rasio tepat mengikuti viewBox SVG 212 x 64
    final width = height * (212 / 64);
    final scale = height / 64.0;

    final primaryTextColor = isLight ? Colors.white : AppColors.navy;
    final subTextColor = isLight ? Colors.white : AppColors.primary;
    final upperArcColor = isLight
        ? Colors.white.withValues(alpha: 0.92)
        : AppColors.navy.withValues(alpha: 0.9);
    final lowerArcColor = isLight
        ? AppColors.skyAccent.withValues(alpha: 0.95)
        : AppColors.primary;

    return FittedBox(
      fit: BoxFit.scaleDown,
      alignment: Alignment.center,
      child: SizedBox(
        width: width,
        height: height,
        child: Stack(
          alignment: Alignment.center,
          children: [
            Positioned.fill(
              child: CustomPaint(
                painter: _SiAppikOrbitalPainter(
                  upperColor: upperArcColor,
                  lowerColor: lowerArcColor,
                ),
              ),
            ),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                SizedBox(height: 2 * scale),
                Text(
                  'SI-APPIK',
                  maxLines: 1,
                  softWrap: false,
                  style: GoogleFonts.merriweather(
                    fontSize: 21 * scale,
                    fontWeight: FontWeight.w800,
                    color: primaryTextColor,
                    letterSpacing: 1.5 * scale,
                    height: 1.05,
                  ),
                ),
                SizedBox(height: 2.2 * scale),
                Text(
                  'DINAS PUPR',
                  maxLines: 1,
                  softWrap: false,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 10.5 * scale,
                    fontWeight: FontWeight.w800,
                    color: subTextColor,
                    letterSpacing: 2.3 * scale,
                    height: 1.0,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _SiAppikOrbitalPainter extends CustomPainter {
  final Color upperColor;
  final Color lowerColor;

  _SiAppikOrbitalPainter({
    required this.upperColor,
    required this.lowerColor,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final sx = size.width / 212.0;
    final sy = size.height / 64.0;
    final strokeW = 2.6 * ((sx + sy) / 2);

    final upperPaint = Paint()
      ..color = upperColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeW
      ..strokeCap = StrokeCap.round;

    final lowerPaint = Paint()
      ..color = lowerColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeW
      ..strokeCap = StrokeCap.round;

    // SVG: M74 14 C118 2, 168 3, 178 16 C181 20, 178 26, 170 29
    final upperPath = Path()
      ..moveTo(74 * sx, 14 * sy)
      ..cubicTo(118 * sx, 2 * sy, 168 * sx, 3 * sy, 178 * sx, 16 * sy)
      ..cubicTo(181 * sx, 20 * sy, 178 * sx, 26 * sy, 170 * sx, 29 * sy);

    // SVG: M136 50 C92 62, 42 61, 32 48 C29 44, 32 38, 41 35
    final lowerPath = Path()
      ..moveTo(136 * sx, 50 * sy)
      ..cubicTo(92 * sx, 62 * sy, 42 * sx, 61 * sy, 32 * sx, 48 * sy)
      ..cubicTo(29 * sx, 44 * sy, 32 * sx, 38 * sy, 41 * sx, 35 * sy);

    canvas.drawPath(upperPath, upperPaint);
    canvas.drawPath(lowerPath, lowerPaint);
  }

  @override
  bool shouldRepaint(covariant _SiAppikOrbitalPainter oldDelegate) {
    return oldDelegate.upperColor != upperColor || oldDelegate.lowerColor != lowerColor;
  }
}
