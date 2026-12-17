import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../theme/app_colors.dart';

/// Toggle tata letak Daftar / Petak berbentuk pill borderless (1:1 Web SI-APPIK).
class ReportLayoutToggle extends StatelessWidget {
  final bool isGrid;
  final ValueChanged<bool> onChanged;

  const ReportLayoutToggle({
    super.key,
    required this.isGrid,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(999),
        boxShadow: AppColors.subtleShadow,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          _ToggleOption(
            icon: LucideIcons.list,
            label: 'Daftar',
            isSelected: !isGrid,
            onTap: () => onChanged(false),
          ),
          const SizedBox(width: 2),
          _ToggleOption(
            icon: LucideIcons.layoutGrid,
            label: 'Petak',
            isSelected: isGrid,
            onTap: () => onChanged(true),
          ),
        ],
      ),
    );
  }
}

class _ToggleOption extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool isSelected;
  final VoidCallback onTap;

  const _ToggleOption({
    required this.icon,
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(999),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primary : Colors.transparent,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              icon,
              size: 13,
              color: isSelected ? Colors.white : AppColors.textSecondary,
            ),
            const SizedBox(width: 5),
            Text(
              label,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 11.5,
                fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                color: isSelected ? Colors.white : AppColors.textSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Paginasi bersih 1:1 Web SI-APPIK (tanpa clutter dropdown, menyembunyikan tombol saat 1 halaman).
class ReportPaginationBar extends StatelessWidget {
  final int totalItems;
  final int currentPage;
  final int pageSize;
  final String itemUnitLabel;
  final List<int> pageSizeOptions;
  final ValueChanged<int> onPageChanged;
  final ValueChanged<int> onPageSizeChanged;

  const ReportPaginationBar({
    super.key,
    required this.totalItems,
    required this.currentPage,
    required this.pageSize,
    this.itemUnitLabel = 'laporan',
    this.pageSizeOptions = const [5, 10, 20],
    required this.onPageChanged,
    required this.onPageSizeChanged,
  });

  @override
  Widget build(BuildContext context) {
    if (totalItems <= 0) return const SizedBox.shrink();

    final totalPages = (totalItems / pageSize).ceil().clamp(1, 9999);
    final safePage = currentPage.clamp(1, totalPages);
    final startIdx = (safePage - 1) * pageSize + 1;
    final endIdx = (safePage * pageSize).clamp(1, totalItems);

    return Container(
      margin: const EdgeInsets.only(top: 6),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppColors.subtleShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Menampilkan $startIdx\u2013$endIdx dari $totalItems $itemUnitLabel',
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 11.5,
                  color: AppColors.textSecondary,
                  fontWeight: FontWeight.w500,
                ),
              ),
              if (totalPages > 1)
                Text(
                  'Hal. $safePage / $totalPages',
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    color: AppColors.primary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
            ],
          ),
          if (totalPages > 1) ...[
            const SizedBox(height: 10),
            const Divider(height: 1, color: AppColors.divider),
            const SizedBox(height: 10),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  _NavButton(
                    icon: LucideIcons.chevronLeft,
                    enabled: safePage > 1,
                    onTap: () => onPageChanged(safePage - 1),
                  ),
                  const SizedBox(width: 6),
                  ..._buildPageNumbers(safePage, totalPages).map((pageItem) {
                    if (pageItem == null) {
                      return Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 4),
                        child: Text(
                          '...',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 12,
                            color: AppColors.textMuted,
                          ),
                        ),
                      );
                    }
                    final isActive = pageItem == safePage;
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 3),
                      child: InkWell(
                        onTap: isActive ? null : () => onPageChanged(pageItem),
                        borderRadius: BorderRadius.circular(999),
                        child: Container(
                          width: 32,
                          height: 32,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: isActive ? AppColors.primary : AppColors.inputFill,
                            shape: BoxShape.circle,
                          ),
                          child: Text(
                            '$pageItem',
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 12,
                              fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                              color: isActive ? Colors.white : AppColors.textBody,
                            ),
                          ),
                        ),
                      ),
                    );
                  }),
                  const SizedBox(width: 6),
                  _NavButton(
                    icon: LucideIcons.chevronRight,
                    enabled: safePage < totalPages,
                    onTap: () => onPageChanged(safePage + 1),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  List<int?> _buildPageNumbers(int current, int total) {
    if (total <= 5) {
      return List.generate(total, (i) => i + 1);
    }
    final pages = <int?>[1];
    if (current > 3) pages.add(null);
    for (int p = (current - 1).clamp(2, total - 1); p <= (current + 1).clamp(2, total - 1); p++) {
      pages.add(p);
    }
    if (current < total - 2) pages.add(null);
    pages.add(total);
    return pages;
  }
}

class _NavButton extends StatelessWidget {
  final IconData icon;
  final bool enabled;
  final VoidCallback onTap;

  const _NavButton({
    required this.icon,
    required this.enabled,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: enabled ? onTap : null,
      borderRadius: BorderRadius.circular(999),
      child: Container(
        width: 32,
        height: 32,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          color: AppColors.inputFill,
          shape: BoxShape.circle,
        ),
        child: Icon(
          icon,
          size: 15,
          color: enabled ? AppColors.textBody : AppColors.textMuted.withValues(alpha: 0.45),
        ),
      ),
    );
  }
}
