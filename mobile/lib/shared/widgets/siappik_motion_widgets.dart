import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../theme/app_colors.dart';

/// Item pilihan untuk [SiAppikDropdown].
class SiAppikDropdownOption<T> {
  final T value;
  final String label;

  const SiAppikDropdownOption({
    required this.value,
    required this.label,
  });
}

/// Custom dropdown popover modern 1:1 dengan gaya Web SI-APPIK:
/// - Trigger pill bersih tanpa outline dengan panah chevron berotasi halus.
/// - Menu mengambang putih bersih (rounded 16, bayangan lembut) dengan animasi fade + slide.
class SiAppikDropdown<T> extends StatefulWidget {
  final T value;
  final String buttonLabel;
  final bool isActive;
  final List<SiAppikDropdownOption<T>> options;
  final ValueChanged<T> onSelected;
  final Color? surfaceColor;

  const SiAppikDropdown({
    super.key,
    required this.value,
    required this.buttonLabel,
    required this.options,
    required this.onSelected,
    this.isActive = false,
    this.surfaceColor,
  });

  @override
  State<SiAppikDropdown<T>> createState() => _SiAppikDropdownState<T>();
}

class _SiAppikDropdownState<T> extends State<SiAppikDropdown<T>>
    with SingleTickerProviderStateMixin {
  final LayerLink _layerLink = LayerLink();
  final GlobalKey _triggerKey = GlobalKey();
  OverlayEntry? _overlayEntry;
  late final AnimationController _animCtrl;
  late final Animation<double> _fadeAnim;
  late final Animation<double> _scaleAnim;
  bool _isOpen = false;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 190),
      reverseDuration: const Duration(milliseconds: 130),
    );
    _fadeAnim = CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic);
    _scaleAnim = Tween<double>(begin: 0.96, end: 1.0).animate(
      CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic),
    );
  }

  @override
  void dispose() {
    _removeOverlayImmediate();
    _animCtrl.dispose();
    super.dispose();
  }

  void _removeOverlayImmediate() {
    _overlayEntry?.remove();
    _overlayEntry = null;
    _isOpen = false;
  }

  Future<void> _closeMenu() async {
    if (!_isOpen) return;
    setState(() => _isOpen = false);
    await _animCtrl.reverse();
    _overlayEntry?.remove();
    _overlayEntry = null;
  }

  void _toggleMenu() {
    if (_isOpen) {
      _closeMenu();
      return;
    }

    final renderBox = _triggerKey.currentContext?.findRenderObject() as RenderBox?;
    if (renderBox == null) return;
    final triggerSize = renderBox.size;
    final triggerOffset = renderBox.localToGlobal(Offset.zero);
    final screenWidth = MediaQuery.of(context).size.width;
    final menuWidth = math.max(triggerSize.width, 178.0).clamp(160.0, screenWidth - 32.0);
    // Cegah menu melewati tepi kanan layar
    final double overflowRight = (triggerOffset.dx + menuWidth) - (screenWidth - 16.0);
    final double dxOffset = overflowRight > 0 ? -overflowRight : 0.0;

    _overlayEntry = OverlayEntry(
      builder: (ctx) => Stack(
        children: [
          Positioned.fill(
            child: GestureDetector(
              behavior: HitTestBehavior.translucent,
              onTap: _closeMenu,
            ),
          ),
          CompositedTransformFollower(
            link: _layerLink,
            showWhenUnlinked: false,
            offset: Offset(dxOffset, triggerSize.height + 6),
            child: Material(
              color: Colors.transparent,
              child: FadeTransition(
                opacity: _fadeAnim,
                child: ScaleTransition(
                  scale: _scaleAnim,
                  alignment: Alignment.topCenter,
                  child: Container(
                    width: menuWidth,
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      borderRadius: BorderRadius.circular(16),
                      boxShadow: AppColors.navShadow,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: widget.options.map((opt) {
                        final selected = opt.value == widget.value;
                        return InkWell(
                          onTap: () async {
                            await _closeMenu();
                            widget.onSelected(opt.value);
                          },
                          borderRadius: BorderRadius.circular(11),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 120),
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                            decoration: BoxDecoration(
                              color: selected ? AppColors.primaryContainer : Colors.transparent,
                              borderRadius: BorderRadius.circular(11),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    opt.label,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.plusJakartaSans(
                                      fontSize: 12.5,
                                      fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                                      color: selected ? AppColors.primary : AppColors.textPrimary,
                                    ),
                                  ),
                                ),
                                if (selected) ...[
                                  const SizedBox(width: 8),
                                  const Icon(LucideIcons.check, size: 14, color: AppColors.primary),
                                ],
                              ],
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );

    Overlay.of(context).insert(_overlayEntry!);
    setState(() => _isOpen = true);
    _animCtrl.forward(from: 0);
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = widget.isActive
        ? AppColors.primary
        : (widget.surfaceColor ?? AppColors.controlFill);
    final isSolidActive = widget.isActive;

    return CompositedTransformTarget(
      link: _layerLink,
      child: InkWell(
        key: _triggerKey,
        onTap: _toggleMenu,
        borderRadius: BorderRadius.circular(999),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          height: 40,
          padding: const EdgeInsets.symmetric(horizontal: 14),
          decoration: BoxDecoration(
            color: isSolidActive
                ? AppColors.primary
                : (_isOpen ? AppColors.primaryBorder : bgColor),
            borderRadius: BorderRadius.circular(999),
          ),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  widget.buttonLabel,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 12.5,
                    fontWeight: (isSolidActive || _isOpen) ? FontWeight.w700 : FontWeight.w600,
                    color: isSolidActive
                        ? Colors.white
                        : (_isOpen ? AppColors.primary : AppColors.textPrimary),
                  ),
                ),
              ),
              const SizedBox(width: 6),
              AnimatedRotation(
                turns: _isOpen ? 0.5 : 0.0,
                duration: const Duration(milliseconds: 180),
                curve: Curves.easeOutCubic,
                child: Icon(
                  LucideIcons.chevronDown,
                  size: 15,
                  color: isSolidActive ? Colors.white : AppColors.primary,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Angka KPI animasi bergulir ke atas 1 kali saja (play-once) agar tidak berulang saat scroll / pindah tab.
class SiAppikRollingCounter extends StatefulWidget {
  final int value;
  final int minDigits;
  final TextStyle style;
  final Duration duration;
  final String? onceKey;

  const SiAppikRollingCounter({
    super.key,
    required this.value,
    required this.style,
    this.minDigits = 2,
    this.duration = const Duration(milliseconds: 620),
    this.onceKey,
  });

  static final Set<String> _playedCounters = <String>{};

  static void resetSession() => _playedCounters.clear();

  @override
  State<SiAppikRollingCounter> createState() => _SiAppikRollingCounterState();
}

class _SiAppikRollingCounterState extends State<SiAppikRollingCounter>
    with SingleTickerProviderStateMixin {
  AnimationController? _ctrl;
  late double _startValue;
  late double _targetValue;
  bool _settled = false;

  String? get _effectiveKey {
    if (widget.onceKey != null && widget.onceKey!.isNotEmpty) return widget.onceKey;
    final k = widget.key;
    if (k is ValueKey<String>) return k.value;
    return null;
  }

  @override
  void initState() {
    super.initState();
    _startValue = 0;
    _targetValue = widget.value.toDouble();
    final k = _effectiveKey;

    if (k != null && SiAppikRollingCounter._playedCounters.contains(k)) {
      _settled = true;
      return;
    }

    if (widget.value > 0) {
      _playOnceFromZero();
    } else {
      // Tunggu data pertama masuk sebelum mengunci play-once
      _settled = true;
    }
  }

  void _playOnceFromZero() {
    final k = _effectiveKey;
    if (k != null) {
      SiAppikRollingCounter._playedCounters.add(k);
    }
    _settled = false;
    _startValue = 0;
    _targetValue = widget.value.toDouble();
    _ctrl?.dispose();
    _ctrl = AnimationController(vsync: this, duration: widget.duration)
      ..addStatusListener((status) {
        if (status == AnimationStatus.completed && mounted) {
          setState(() => _settled = true);
        }
      })
      ..forward();
  }

  @override
  void didUpdateWidget(covariant SiAppikRollingCounter oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.value != widget.value) {
      final k = _effectiveKey;
      final alreadyPlayed = k != null && SiAppikRollingCounter._playedCounters.contains(k);
      if (!alreadyPlayed && widget.value > 0) {
        _playOnceFromZero();
      } else {
        _targetValue = widget.value.toDouble();
        _settled = true;
      }
    }
  }

  @override
  void dispose() {
    _ctrl?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final tabularStyle = widget.style.copyWith(
      fontFeatures: const [FontFeature.tabularFigures()],
    );

    if (_settled || _ctrl == null) {
      final display = widget.value.clamp(0, 999999).toString().padLeft(widget.minDigits, '0');
      return Text(display, style: tabularStyle);
    }

    final curved = CurvedAnimation(parent: _ctrl!, curve: Curves.easeOutCubic);
    return AnimatedBuilder(
      animation: curved,
      builder: (context, _) {
        final animVal = _startValue + (_targetValue - _startValue) * curved.value;
        final display = animVal.round().clamp(0, 999999).toString().padLeft(widget.minDigits, '0');
        final progress = curved.value.clamp(0.0, 1.0);
        return Transform.translate(
          offset: Offset(0, (1.0 - progress) * 6),
          child: Text(display, style: tabularStyle),
        );
      },
    );
  }
}

/// Animasi masuk fade + rise 1 kali saja (play-once) sepanjang sesi.
/// Setelah selesai atau pernah tampil sebelumnya, widget dikembalikan langsung tanpa ticker/Opacity layer
/// sehingga scroll kembali ke atas maupun pindah tab 100% mulus dan hemat GPU/RAM di HP.
class SiAppikEntrance extends StatefulWidget {
  final Widget child;
  final int delayMs;
  final double offsetY;
  final Duration duration;
  final String? onceKey;

  const SiAppikEntrance({
    super.key,
    required this.child,
    this.delayMs = 0,
    this.offsetY = 10,
    this.duration = const Duration(milliseconds: 290),
    this.onceKey,
  });

  static final Set<String> _playedOnce = <String>{};

  static void resetSession() => _playedOnce.clear();

  @override
  State<SiAppikEntrance> createState() => _SiAppikEntranceState();
}

class _SiAppikEntranceState extends State<SiAppikEntrance>
    with SingleTickerProviderStateMixin {
  AnimationController? _ctrl;
  Animation<double>? _opacity;
  Animation<Offset>? _slide;
  bool _settled = false;

  String? get _effectiveOnceKey {
    if (widget.onceKey != null && widget.onceKey!.isNotEmpty) return widget.onceKey;
    final k = widget.key;
    if (k is ValueKey<String>) return k.value;
    return null;
  }

  @override
  void initState() {
    super.initState();
    final key = _effectiveOnceKey;
    if (key != null && SiAppikEntrance._playedOnce.contains(key)) {
      _settled = true;
      return;
    }
    if (key != null) {
      SiAppikEntrance._playedOnce.add(key);
    }

    final ctrl = AnimationController(vsync: this, duration: widget.duration);
    _ctrl = ctrl;
    final curved = CurvedAnimation(parent: ctrl, curve: Curves.easeOutCubic);
    _opacity = curved;
    _slide = Tween<Offset>(
      begin: Offset(0, widget.offsetY),
      end: Offset.zero,
    ).animate(curved);

    ctrl.addStatusListener((status) {
      if (status == AnimationStatus.completed && mounted) {
        setState(() => _settled = true);
      }
    });

    if (widget.delayMs <= 0) {
      ctrl.forward();
    } else {
      Future.delayed(Duration(milliseconds: widget.delayMs), () {
        if (mounted && !_settled) ctrl.forward();
      });
    }
  }

  @override
  void dispose() {
    _ctrl?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_settled || _ctrl == null) {
      return widget.child;
    }

    return AnimatedBuilder(
      animation: _ctrl!,
      builder: (context, child) => Opacity(
        opacity: _opacity!.value,
        child: Transform.translate(
          offset: _slide!.value,
          child: child,
        ),
      ),
      child: widget.child,
    );
  }
}

/// Motif garis kontur topografi halus khas SI-APPIK (dibungkus RepaintBoundary agar di-cache GPU 1x).
class TopographicContourBackground extends StatelessWidget {
  final Color strokeColor;

  const TopographicContourBackground({
    super.key,
    this.strokeColor = AppColors.primary,
  });

  @override
  Widget build(BuildContext context) {
    return RepaintBoundary(
      child: IgnorePointer(
        child: CustomPaint(
          painter: _TopographicContourPainter(strokeColor: strokeColor),
          size: Size.infinite,
        ),
      ),
    );
  }
}

class _TopographicContourPainter extends CustomPainter {
  final Color strokeColor;

  const _TopographicContourPainter({required this.strokeColor});

  @override
  void paint(Canvas canvas, Size size) {
    final w = size.width;
    final h = size.height;

    final p1 = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.25
      ..color = strokeColor.withValues(alpha: 0.085);

    final p2 = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0
      ..color = strokeColor.withValues(alpha: 0.055);

    final path1 = Path()
      ..moveTo(w * 0.42, -8)
      ..cubicTo(w * 0.56, h * 0.24, w * 0.72, h * 0.14, w * 0.86, h * 0.42)
      ..cubicTo(w * 0.94, h * 0.58, w * 1.02, h * 0.52, w * 1.08, h * 0.70);

    final path2 = Path()
      ..moveTo(w * 0.52, -14)
      ..cubicTo(w * 0.65, h * 0.18, w * 0.80, h * 0.10, w * 0.93, h * 0.36)
      ..cubicTo(w * 1.0, h * 0.50, w * 1.06, h * 0.46, w * 1.12, h * 0.62);

    final path3 = Path()
      ..moveTo(w * 0.32, h * 0.08)
      ..cubicTo(w * 0.48, h * 0.34, w * 0.64, h * 0.24, w * 0.80, h * 0.54)
      ..cubicTo(w * 0.90, h * 0.72, w * 0.98, h * 0.66, w * 1.08, h * 0.84);

    canvas.drawPath(path1, p1);
    canvas.drawPath(path2, p2);
    canvas.drawPath(path3, p2);

    // Dua tanda koordinat GIS (+) sangat halus di sisi kanan atas
    final crossPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.1
      ..strokeCap = StrokeCap.round
      ..color = strokeColor.withValues(alpha: 0.14);

    void drawCross(double cx, double cy, double r) {
      canvas.drawLine(Offset(cx - r, cy), Offset(cx + r, cy), crossPaint);
      canvas.drawLine(Offset(cx, cy - r), Offset(cx, cy + r), crossPaint);
    }

    drawCross(w * 0.84, h * 0.24, 4);
    drawCross(w * 0.92, h * 0.48, 3.5);
  }

  @override
  bool shouldRepaint(covariant _TopographicContourPainter oldDelegate) =>
      oldDelegate.strokeColor != strokeColor;
}
