import 'package:flutter/material.dart';
import '../theme/app_colors.dart';

/// Smooth animated shimmer skeleton box using centralized AppColors.
class SkeletonShimmerBox extends StatefulWidget {
  final double? width;
  final double height;
  final double borderRadius;

  const SkeletonShimmerBox({
    super.key,
    this.width,
    required this.height,
    this.borderRadius = 10,
  });

  @override
  State<SkeletonShimmerBox> createState() => _SkeletonShimmerBoxState();
}

class _SkeletonShimmerBoxState extends State<SkeletonShimmerBox>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        final color = Color.lerp(
          AppColors.border,
          AppColors.background,
          0.35 + (_controller.value * 0.45),
        )!;
        return Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(widget.borderRadius),
          ),
        );
      },
    );
  }
}

/// Skeleton loading untuk daftar laporan (Warga & Personil Lapangan).
class ComplaintListSkeleton extends StatelessWidget {
  final int itemCount;
  const ComplaintListSkeleton({super.key, this.itemCount = 4});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: List.generate(itemCount, (index) {
        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: AppColors.border),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SkeletonShimmerBox(width: 78, height: 78, borderRadius: 14),
              SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        SkeletonShimmerBox(width: 96, height: 18, borderRadius: 6),
                        SkeletonShimmerBox(width: 64, height: 18, borderRadius: 99),
                      ],
                    ),
                    SizedBox(height: 10),
                    SkeletonShimmerBox(width: double.infinity, height: 15, borderRadius: 6),
                    SizedBox(height: 7),
                    SkeletonShimmerBox(width: 170, height: 12, borderRadius: 6),
                    SizedBox(height: 10),
                    Row(
                      children: [
                        SkeletonShimmerBox(width: 82, height: 14, borderRadius: 6),
                        SizedBox(width: 8),
                        SkeletonShimmerBox(width: 68, height: 14, borderRadius: 6),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      }),
    );
  }
}

/// Skeleton loading untuk halaman Detail Laporan.
class ComplaintDetailSkeleton extends StatelessWidget {
  const ComplaintDetailSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
      children: [
        // Top status badges row
        const Row(
          children: [
            SkeletonShimmerBox(width: 88, height: 26, borderRadius: 99),
            SizedBox(width: 8),
            SkeletonShimmerBox(width: 104, height: 26, borderRadius: 99),
            SizedBox(width: 8),
            SkeletonShimmerBox(width: 96, height: 26, borderRadius: 99),
          ],
        ),
        const SizedBox(height: 16),
        // Photo banner skeleton
        const SkeletonShimmerBox(width: double.infinity, height: 220, borderRadius: 18),
        const SizedBox(height: 16),
        // Title & metadata card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: AppColors.border),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SkeletonShimmerBox(width: 220, height: 18, borderRadius: 6),
              SizedBox(height: 10),
              SkeletonShimmerBox(width: double.infinity, height: 13, borderRadius: 6),
              SizedBox(height: 6),
              SkeletonShimmerBox(width: 190, height: 13, borderRadius: 6),
            ],
          ),
        ),
        const SizedBox(height: 14),
        // Reporter & Location card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: AppColors.border),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SkeletonShimmerBox(width: 130, height: 14, borderRadius: 6),
              SizedBox(height: 12),
              SkeletonShimmerBox(width: double.infinity, height: 13, borderRadius: 6),
              SizedBox(height: 8),
              SkeletonShimmerBox(width: 140, height: 32, borderRadius: 10),
            ],
          ),
        ),
        const SizedBox(height: 14),
        // Timeline card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: AppColors.border),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SkeletonShimmerBox(width: 150, height: 15, borderRadius: 6),
              SizedBox(height: 14),
              SkeletonShimmerBox(width: double.infinity, height: 42, borderRadius: 10),
              SizedBox(height: 10),
              SkeletonShimmerBox(width: double.infinity, height: 42, borderRadius: 10),
            ],
          ),
        ),
      ],
    );
  }
}

/// Skeleton loading untuk daftar notifikasi (Warga & Personil Lapangan).
class NotificationListSkeleton extends StatelessWidget {
  final int itemCount;
  const NotificationListSkeleton({super.key, this.itemCount = 6});

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      physics: const NeverScrollableScrollPhysics(),
      itemCount: itemCount,
      itemBuilder: (context, index) {
        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.border),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SkeletonShimmerBox(width: 40, height: 40, borderRadius: 12),
              SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        SkeletonShimmerBox(width: 140, height: 14, borderRadius: 6),
                        SkeletonShimmerBox(width: 52, height: 11, borderRadius: 6),
                      ],
                    ),
                    SizedBox(height: 8),
                    SkeletonShimmerBox(width: double.infinity, height: 12, borderRadius: 6),
                    SizedBox(height: 6),
                    SkeletonShimmerBox(width: 185, height: 12, borderRadius: 6),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}
