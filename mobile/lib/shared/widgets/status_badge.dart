import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../theme/app_colors.dart';

/// Badge status solid teks putih — 100% seragam 1:1 dengan portal Web SI-APPIK.
class StatusBadge extends StatelessWidget {
  final String status;
  final bool uppercase;
  final bool compact;

  const StatusBadge({
    super.key,
    required this.status,
    this.uppercase = false,
    this.compact = false,
  });

  static Color colorFor(String? rawStatus) {
    switch ((rawStatus ?? '').toUpperCase()) {
      case 'SUBMITTED':
      case 'PENDING':
      case 'VERIFIED':
        return AppColors.statusSubmitted;
      case 'DISPATCHED':
        return AppColors.statusDispatched;
      case 'IN_PROGRESS':
      case 'WAITING_VERIFICATION':
      case 'REVISION_REQUIRED':
        return AppColors.statusInProgress;
      case 'COMPLETED':
      case 'RESOLVED':
      case 'CLOSED':
        return AppColors.statusCompleted;
      case 'REJECTED':
        return AppColors.statusRejected;
      case 'REFERRED':
        return AppColors.statusReferred;
      case 'CANCELLED':
        return AppColors.statusCancelled;
      default:
        return AppColors.statusSubmitted;
    }
  }

  static String labelFor(String? rawStatus) {
    switch ((rawStatus ?? '').toUpperCase()) {
      case 'SUBMITTED':
      case 'PENDING':
      case 'VERIFIED':
        return 'Terverifikasi';
      case 'DISPATCHED':
        return 'Ditugaskan';
      case 'IN_PROGRESS':
        return 'Diproses';
      case 'WAITING_VERIFICATION':
        return 'Validasi';
      case 'REVISION_REQUIRED':
        return 'Revisi';
      case 'COMPLETED':
      case 'RESOLVED':
      case 'CLOSED':
        return 'Selesai';
      case 'REJECTED':
        return 'Ditolak';
      case 'REFERRED':
        return 'Diteruskan';
      case 'CANCELLED':
        return 'Dibatalkan';
      default:
        return rawStatus ?? 'Terverifikasi';
    }
  }

  static IconData iconFor(String? rawStatus) {
    switch ((rawStatus ?? '').toUpperCase()) {
      case 'COMPLETED':
      case 'RESOLVED':
      case 'CLOSED':
        return LucideIcons.check;
      case 'DISPATCHED':
        return LucideIcons.send;
      case 'IN_PROGRESS':
      case 'WAITING_VERIFICATION':
      case 'REVISION_REQUIRED':
        return LucideIcons.wrench;
      case 'REJECTED':
      case 'CANCELLED':
        return LucideIcons.x;
      default:
        return LucideIcons.alertCircle;
    }
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = colorFor(status);
    final rawLabel = labelFor(status);
    final label = uppercase ? rawLabel.toUpperCase() : rawLabel;

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: uppercase ? 11 : (compact ? 8.5 : 10),
        vertical: uppercase ? 4.5 : (compact ? 3 : 4),
      ),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: GoogleFonts.plusJakartaSans(
          color: Colors.white,
          fontSize: uppercase ? 10.5 : (compact ? 10 : 10.5),
          fontWeight: uppercase ? FontWeight.w700 : FontWeight.w600,
          letterSpacing: uppercase ? 0.35 : 0,
          height: 1.15,
        ),
      ),
    );
  }
}
