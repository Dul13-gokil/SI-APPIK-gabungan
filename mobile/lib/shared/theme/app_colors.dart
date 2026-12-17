import 'package:flutter/material.dart';

/// Palet warna resmi SI-APPIK Dinas PUPR — selaras 1:1 dengan portal Web.
class AppColors {
  // Brand / Primary (SI-APPIK Royal Blue & Midnight Navy)
  static const Color primary = Color(0xFF1E4FA8);
  static const Color primaryLight = Color(0xFF3B82F6);
  static const Color primaryDark = Color(0xFF163E8A);
  static const Color navy = Color(0xFF061B44);
  static const Color navySoft = Color(0xFF0F2C63);
  static const Color skyAccent = Color(0xFF60A5FA);

  // Secondary / Accent
  static const Color secondary = Color(0xFF061B44);
  static const Color accent = Color(0xFFC2410C);

  // Solid Status Colors (1:1 Web — teks putih kontras tinggi)
  static const Color statusSubmitted = Color(0xFFA16207); // Terverifikasi
  static const Color statusVerification = Color(0xFFA16207);
  static const Color statusVerified = Color(0xFFA16207);
  static const Color statusDispatched = Color(0xFF1E40AF); // Ditugaskan
  static const Color statusInProgress = Color(0xFFC2410C); // Diproses / Revisi
  static const Color statusWaitingVerification = Color(0xFFC2410C); // Validasi
  static const Color statusCompleted = Color(0xFF047857); // Selesai
  static const Color statusRejected = Color(0xFF991B1B); // Ditolak
  static const Color statusCancelled = Color(0xFF64748B); // Dibatalkan
  static const Color statusReferred = Color(0xFF061B44); // Diteruskan

  // Damage Type Tokens (Titik vs Ruas — 1:1 Web)
  static const Color damageTypeMinor = Color(0xFF475569);
  static const Color damageTypeMinorBg = Color(0xFFF1F5F9);
  static const Color damageTypeMinorBorder = Color(0xFFE2E8F0);

  static const Color damageTypeMajor = Color(0xFF1E4FA8);
  static const Color damageTypeMajorBg = Color(0xFFEEF3FA);
  static const Color damageTypeMajorBorder = Color(0xFFDBEAFE);

  // Neutral / Surface Canvas (Soft Ice + Borderless Pure White)
  static const Color background = Color(0xFFEEF3FA);
  static const Color surface = Color(0xFFFFFFFF);
  static const Color cardSurface = Color(0xFFF8FAFC);
  static const Color inputFill = Color(0xFFF1F5F9);
  static const Color controlFill = Color(0xFFE5EEF9); // Kontras jernih untuk search/dropdown di atas kartu putih

  // Typography Neutrals
  static const Color textPrimary = Color(0xFF0F172A);
  static const Color textBody = Color(0xFF334155);
  static const Color textSecondary = Color(0xFF64748B);
  static const Color textMuted = Color(0xFF94A3B8);

  // Hairlines & Containers
  static const Color border = Color(0xFFE2E8F0);
  static const Color divider = Color(0xFFF1F5F9);
  static const Color borderMuted = Color(0xFFE2E8F0);
  static const Color primaryContainer = Color(0xFFEEF3FA);
  static const Color primaryBorder = Color(0xFFDBEAFE);

  // Semantic Soft Tints (borderless callouts & toasts)
  static const Color successTint = Color(0xFFECFDF5);
  static const Color errorTint = Color(0xFFFEF2F2);
  static const Color warningTint = Color(0xFFFFF7ED);

  // Clean Floating Shadows (selaras Web, tanpa outline / tanpa glow)
  static const List<BoxShadow> cardShadow = [
    BoxShadow(
      color: Color(0x0D0F172A),
      blurRadius: 24,
      offset: Offset(0, 6),
    ),
  ];

  static const List<BoxShadow> subtleShadow = [
    BoxShadow(
      color: Color(0x0A0F172A),
      blurRadius: 14,
      offset: Offset(0, 4),
    ),
  ];

  static const List<BoxShadow> navShadow = [
    BoxShadow(
      color: Color(0x18061B44),
      blurRadius: 28,
      offset: Offset(0, 10),
    ),
  ];
}
