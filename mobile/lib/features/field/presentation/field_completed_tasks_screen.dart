import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/config/app_config.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/models/complaint_model.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/skeleton_loading.dart';
import '../../../shared/widgets/status_badge.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../complaints/presentation/complaint_detail_screen.dart';

class FieldCompletedTasksScreen extends StatefulWidget {
  const FieldCompletedTasksScreen({super.key});

  @override
  State<FieldCompletedTasksScreen> createState() => _FieldCompletedTasksScreenState();
}

class _FieldCompletedTasksScreenState extends State<FieldCompletedTasksScreen> {
  final _apiClient = ApiClient();
  List<ComplaintModel> _tasks = [];
  bool _isLoading = true;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _fetchCompletedTasks();
  }

  Future<void> _fetchCompletedTasks() async {
    setState(() => _isLoading = true);
    try {
      final res = await _apiClient.dio.get('/field-tasks', queryParameters: {
        'status': 'COMPLETED',
      });
      if (res.statusCode == 200 && res.data['data']?['items'] != null) {
        final List items = res.data['data']['items'];
        if (mounted) {
          setState(() {
            _tasks = items.map((e) => ComplaintModel.fromJson(e)).toList();
          });
        }
      }
    } catch (_) {}
    if (mounted) setState(() => _isLoading = false);
  }

  List<ComplaintModel> get _filteredTasks {
    if (_searchQuery.trim().isEmpty) return _tasks;
    final q = _searchQuery.toLowerCase();
    return _tasks.where((t) {
      return t.publicCode.toLowerCase().contains(q) ||
          t.title.toLowerCase().contains(q) ||
          t.address.toLowerCase().contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            V2FloatingHeader(
              title: 'Tugas Selesai',
              actions: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: AppColors.successTint,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '${_filteredTasks.length} tugas',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.statusCompleted,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                V2HeaderIconButton(
                  icon: LucideIcons.refreshCw,
                  tooltip: 'Muat ulang',
                  onTap: _fetchCompletedTasks,
                ),
              ],
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
              child: Container(
                height: 44,
                decoration: BoxDecoration(
                  color: AppColors.controlFill,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: TextField(
                  style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary),
                  decoration: InputDecoration(
                    hintText: 'Cari kode (#0002/titik/2026), judul, atau lokasi...',
                    hintStyle: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textSecondary),
                    prefixIcon: const Icon(LucideIcons.search, size: 17, color: AppColors.primary),
                    filled: true,
                    fillColor: Colors.transparent,
                    contentPadding: const EdgeInsets.symmetric(vertical: 11, horizontal: 16),
                    border: InputBorder.none,
                    enabledBorder: InputBorder.none,
                    focusedBorder: InputBorder.none,
                  ),
                  onChanged: (v) => setState(() => _searchQuery = v),
                ),
              ),
            ),
            Expanded(
              child: _isLoading
                  ? const Padding(
                      padding: EdgeInsets.all(16),
                      child: ComplaintListSkeleton(itemCount: 4),
                    )
                  : RefreshIndicator(
                      onRefresh: _fetchCompletedTasks,
                      child: _filteredTasks.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(16),
                              children: [
                                const SizedBox(height: 60),
                                Container(
                                  padding: const EdgeInsets.symmetric(vertical: 42, horizontal: 24),
                                  decoration: BoxDecoration(
                                    color: AppColors.surface,
                                    borderRadius: BorderRadius.circular(18),
                                    boxShadow: AppColors.cardShadow,
                                  ),
                                  child: Column(
                                    children: [
                                      Container(
                                        width: 56,
                                        height: 56,
                                        decoration: const BoxDecoration(
                                          color: AppColors.successTint,
                                          shape: BoxShape.circle,
                                        ),
                                        child: const Icon(LucideIcons.checkCheck, size: 28, color: AppColors.statusCompleted),
                                      ),
                                      const SizedBox(height: 14),
                                      Text(
                                        'Belum Ada Tugas Selesai',
                                        style: GoogleFonts.outfit(
                                          fontWeight: FontWeight.w700,
                                          fontSize: 16,
                                          color: AppColors.textPrimary,
                                        ),
                                      ),
                                      const SizedBox(height: 6),
                                      Text(
                                        'Pekerjaan lapangan yang telah tuntas dan divalidasi akan tercatat secara resmi di sini.',
                                        textAlign: TextAlign.center,
                                        style: GoogleFonts.plusJakartaSans(
                                          color: AppColors.textSecondary,
                                          fontSize: 12.5,
                                          height: 1.45,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 6, 16, 96),
                              itemCount: _filteredTasks.length,
                              itemBuilder: (context, index) => _buildCompletedCard(_filteredTasks[index]),
                            ),
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCompletedCard(ComplaintModel task) {
    final thumb = task.completionPhotos.isNotEmpty
        ? AppConfig.fixMediaUrl(task.completionPhotos.last)
        : (task.photos.isNotEmpty ? AppConfig.fixMediaUrl(task.photos.first) : null);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      child: InkWell(
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: task.id)),
        ),
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      V2TicketCodeChip(code: task.publicCode),
                      const SizedBox(width: 6),
                      V2DamageTypeChip(damageType: task.damageType),
                    ],
                  ),
                  const StatusBadge(status: 'COMPLETED', compact: true),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (thumb != null) ...[
                    ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: Image.network(
                        thumb,
                        width: 62,
                        height: 62,
                        fit: BoxFit.cover,
                        cacheWidth: 180,
                        gaplessPlayback: true,
                        filterQuality: FilterQuality.low,
                        errorBuilder: (_, __, ___) => Container(
                          width: 62,
                          height: 62,
                          color: AppColors.inputFill,
                          child: const Icon(LucideIcons.image, size: 20, color: AppColors.textMuted),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                  ],
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          task.title,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.outfit(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: AppColors.textPrimary,
                            height: 1.25,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          task.address,
                          style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 5),
                        Text(
                          '${task.categoryName ?? 'Infrastruktur'} · ${task.isAnonymous ? 'Anonim' : task.reporterName}${task.teamName != null ? ' · ${task.teamName}' : ''}',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: AppColors.textBody,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 12),
                decoration: BoxDecoration(
                  color: AppColors.successTint,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(LucideIcons.checkCheck, size: 14, color: AppColors.statusCompleted),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        'Tuntas & Tervalidasi Dinas PUPR',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 11.5,
                          color: AppColors.statusCompleted,
                          fontWeight: FontWeight.w700,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
