import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../theme/app_colors.dart';

/// AppBar SI-APPIK bersih borderless dengan hairline halus #F1F5F9.
PreferredSizeWidget buildV2AppBar({
  required String title,
  String? subtitle,
  IconData? leadingIcon,
  Widget? leadingWidget,
  List<Widget>? actions,
  bool automaticallyImplyLeading = false,
}) {
  return AppBar(
    backgroundColor: AppColors.surface,
    surfaceTintColor: Colors.transparent,
    foregroundColor: AppColors.textPrimary,
    elevation: 0,
    scrolledUnderElevation: 0,
    centerTitle: false,
    automaticallyImplyLeading: automaticallyImplyLeading,
    titleSpacing: automaticallyImplyLeading ? 4 : 16,
    title: Row(
      children: [
        if (leadingWidget != null) ...[
          leadingWidget,
          const SizedBox(width: 10),
        ] else if (leadingIcon != null) ...[
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppColors.primaryContainer,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(leadingIcon, size: 18, color: AppColors.primary),
          ),
          const SizedBox(width: 10),
        ],
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                title,
                style: GoogleFonts.outfit(
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                  color: AppColors.textPrimary,
                  letterSpacing: -0.2,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              if (subtitle != null && subtitle.isNotEmpty)
                Text(
                  subtitle,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textSecondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
            ],
          ),
        ),
      ],
    ),
    actions: actions,
    bottom: PreferredSize(
      preferredSize: const Size.fromHeight(1),
      child: Container(height: 1, color: AppColors.divider),
    ),
  );
}

/// Pill kode tiket bersih seragam dengan Web SI-APPIK (#F1F5F9 atau #061B44 dark).
class V2TicketCodeChip extends StatelessWidget {
  final String code;
  final bool dark;

  const V2TicketCodeChip({
    super.key,
    required this.code,
    this.dark = false,
  });

  @override
  Widget build(BuildContext context) {
    final formatted = code.startsWith('#') ? code : '#$code';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: dark ? AppColors.navy.withValues(alpha: 0.86) : AppColors.inputFill,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        formatted,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: GoogleFonts.plusJakartaSans(
          fontSize: 10.5,
          fontWeight: FontWeight.w700,
          color: dark ? Colors.white : AppColors.textBody,
          letterSpacing: -0.1,
        ),
      ),
    );
  }
}

/// Chip tipe kerusakan Titik vs Ruas (1:1 Web SI-APPIK).
class V2DamageTypeChip extends StatelessWidget {
  final String? damageType;

  const V2DamageTypeChip({super.key, this.damageType});

  @override
  Widget build(BuildContext context) {
    final isMajor = (damageType ?? '').toLowerCase() == 'major';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
      decoration: BoxDecoration(
        color: isMajor ? AppColors.damageTypeMajorBg : AppColors.damageTypeMinorBg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        isMajor ? 'Ruas' : 'Titik',
        style: GoogleFonts.plusJakartaSans(
          fontSize: 10.5,
          fontWeight: FontWeight.w600,
          color: isMajor ? AppColors.damageTypeMajor : AppColors.damageTypeMinor,
        ),
      ),
    );
  }
}

/// Tombol ikon bulat borderless untuk aksi pada header (refresh, notifikasi, kembali).
class V2HeaderIconButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;
  final int badgeCount;
  final String? tooltip;

  const V2HeaderIconButton({
    super.key,
    required this.icon,
    required this.onTap,
    this.badgeCount = 0,
    this.tooltip,
  });

  @override
  Widget build(BuildContext context) {
    final btn = InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(999),
      child: Container(
        width: 38,
        height: 38,
        decoration: const BoxDecoration(
          color: AppColors.inputFill,
          shape: BoxShape.circle,
        ),
        child: Stack(
          alignment: Alignment.center,
          clipBehavior: Clip.none,
          children: [
            Icon(icon, size: 18, color: AppColors.textPrimary),
            if (badgeCount > 0)
              Positioned(
                top: 4,
                right: 4,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                  constraints: const BoxConstraints(minWidth: 15, minHeight: 15),
                  decoration: const BoxDecoration(
                    color: AppColors.statusRejected,
                    shape: BoxShape.circle,
                  ),
                  child: Text(
                    badgeCount > 99 ? '99+' : '$badgeCount',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.plusJakartaSans(
                      color: Colors.white,
                      fontSize: 8.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
    return tooltip != null ? Tooltip(message: tooltip!, child: btn) : btn;
  }
}

/// Header utama SI-APPIK (bersih putih, tanpa outline berat, selaras Top Bar Web).
class V2FloatingHeader extends StatelessWidget {
  final String title;
  final String? subtitle;
  final Widget? leading;
  final Widget? titleWidget;
  final List<Widget>? actions;
  final VoidCallback? onBack;

  const V2FloatingHeader({
    super.key,
    this.title = '',
    this.subtitle,
    this.leading,
    this.titleWidget,
    this.actions,
    this.onBack,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(bottom: BorderSide(color: AppColors.divider)),
      ),
      child: Row(
        children: [
          if (onBack != null) ...[
            V2HeaderIconButton(
              icon: Icons.arrow_back_rounded,
              onTap: onBack!,
            ),
            const SizedBox(width: 12),
          ] else if (leading != null) ...[
            leading!,
            const SizedBox(width: 10),
          ],
          Expanded(
            child: titleWidget ??
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      title,
                      style: GoogleFonts.outfit(
                        fontSize: 17,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                        letterSpacing: -0.25,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (subtitle != null && subtitle!.isNotEmpty)
                      Text(
                        subtitle!,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          color: AppColors.textSecondary,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                  ],
                ),
          ),
          if (actions != null) ...actions!,
        ],
      ),
    );
  }
}
