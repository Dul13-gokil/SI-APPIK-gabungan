import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../../shared/theme/app_colors.dart';

/// InputDecoration seragam SI-APPIK (borderless saat idle, kontras tinggi di kartu putih).
InputDecoration buildAuthInputDecoration({
  required String hintText,
  required IconData prefixIcon,
  Widget? suffixIcon,
  bool isDense = false,
}) {
  return InputDecoration(
    hintText: hintText,
    hintStyle: GoogleFonts.plusJakartaSans(
      fontSize: 13,
      color: AppColors.textSecondary,
    ),
    prefixIcon: Icon(prefixIcon, size: 17, color: AppColors.primary),
    suffixIcon: suffixIcon,
    filled: true,
    fillColor: AppColors.controlFill,
    isDense: isDense,
    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: BorderSide.none,
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: BorderSide.none,
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
    ),
    errorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: const BorderSide(color: AppColors.statusRejected, width: 1.2),
    ),
    focusedErrorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(14),
      borderSide: const BorderSide(color: AppColors.statusRejected, width: 1.5),
    ),
  );
}

/// Banner status borderless (error / sukses) seragam SI-APPIK tanpa garis tepi.
class AuthStatusBanner extends StatelessWidget {
  final String message;
  final IconData icon;
  final Color color;

  const AuthStatusBanner({
    super.key,
    required this.message,
    required this.icon,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: GoogleFonts.plusJakartaSans(
                color: color,
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
                height: 1.45,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Checklist syarat kata sandi real-time agar pengguna segala usia mudah memahami.
class AuthPasswordChecklist extends StatelessWidget {
  final String password;

  const AuthPasswordChecklist({super.key, required this.password});

  @override
  Widget build(BuildContext context) {
    final hasMinLen = password.length >= 8;
    final hasCase = RegExp(r'[A-Z]').hasMatch(password) && RegExp(r'[a-z]').hasMatch(password);
    final hasDigit = RegExp(r'[0-9]').hasMatch(password);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppColors.background,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        children: [
          _ruleRow('Minimal 8 karakter', hasMinLen),
          const SizedBox(height: 5),
          _ruleRow('Ada huruf besar dan kecil (A–z)', hasCase),
          const SizedBox(height: 5),
          _ruleRow('Ada minimal 1 angka (0–9)', hasDigit),
        ],
      ),
    );
  }

  Widget _ruleRow(String label, bool ok) {
    return Row(
      children: [
        Icon(
          ok ? LucideIcons.checkCircle2 : LucideIcons.circle,
          size: 14,
          color: ok ? AppColors.statusCompleted : AppColors.textMuted,
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            label,
            style: GoogleFonts.plusJakartaSans(
              fontSize: 11.5,
              fontWeight: ok ? FontWeight.w700 : FontWeight.w500,
              color: ok ? AppColors.statusCompleted : AppColors.textSecondary,
            ),
          ),
        ),
      ],
    );
  }
}
