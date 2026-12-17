import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/skeleton_loading.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';
import '../../complaints/presentation/complaint_detail_screen.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final _apiClient = ApiClient();
  final _authService = AuthService();

  List<Map<String, dynamic>> _notifications = [];
  bool _isLoading = true;
  int _unreadCount = 0;
  String _filterTab = 'ALL'; // 'ALL' | 'UNREAD'
  Timer? _pollingTimer;

  @override
  void initState() {
    super.initState();
    _fetchNotifications();
    _pollingTimer = Timer.periodic(const Duration(seconds: 30), (_) {
      _fetchNotifications(silent: true);
    });
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    super.dispose();
  }

  Future<void> _fetchNotifications({bool silent = false}) async {
    if (!silent && mounted) setState(() => _isLoading = true);

    final isGuest = await _authService.isGuestMode();
    if (isGuest) {
      if (mounted) setState(() => _isLoading = false);
      return;
    }

    try {
      final res = await _apiClient.dio.get('/notifications');
      if (res.statusCode == 200 && res.data['data'] != null) {
        final data = res.data['data'];
        if (mounted) {
          setState(() {
            _notifications = List<Map<String, dynamic>>.from(data['notifications'] ?? []);
            _unreadCount = data['unread_count'] ?? 0;
          });
        }
      }
    } catch (_) {}

    if (mounted) setState(() => _isLoading = false);
  }

  Future<void> _markAllRead() async {
    setState(() {
      for (var n in _notifications) {
        n['is_read'] = true;
      }
      _unreadCount = 0;
    });
    try {
      await _apiClient.dio.post('/notifications/read-all');
    } catch (_) {}
    _fetchNotifications(silent: true);
  }

  Future<void> _markRead(int id) async {
    setState(() {
      final item = _notifications.firstWhere((n) => n['id'] == id, orElse: () => {});
      if (item.isNotEmpty && item['is_read'] != true) {
        item['is_read'] = true;
        if (_unreadCount > 0) _unreadCount--;
      }
    });
    try {
      await _apiClient.dio.post('/notifications/$id/read');
    } catch (_) {}
  }

  Future<void> _deleteNotification(int id) async {
    final target = _notifications.firstWhere((n) => n['id'] == id, orElse: () => {});
    setState(() {
      _notifications.removeWhere((n) => n['id'] == id);
      if (target.isNotEmpty && target['is_read'] != true && _unreadCount > 0) {
        _unreadCount--;
      }
    });

    try {
      await _apiClient.dio.delete('/notifications/$id');
    } catch (_) {}

    if (mounted) {
      showV2Toast(
        context,
        message: 'Notifikasi dihapus',
        type: V2ToastType.success,
        duration: const Duration(seconds: 2),
      );
    }
  }

  Future<void> _clearAllNotifications() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: const BoxDecoration(
                color: AppColors.errorTint,
                shape: BoxShape.circle,
              ),
              child: const Icon(LucideIcons.trash2, color: AppColors.statusRejected, size: 17),
            ),
            const SizedBox(width: 10),
            Text(
              'Hapus Semua',
              style: GoogleFonts.outfit(fontSize: 16.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
            ),
          ],
        ),
        content: Text(
          'Seluruh riwayat pemberitahuan Anda akan dibersihkan secara permanen.',
          style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textBody, height: 1.45),
        ),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
        actions: [
          Row(
            children: [
              Expanded(
                child: TextButton(
                  onPressed: () => Navigator.of(ctx).pop(false),
                  style: TextButton.styleFrom(
                    backgroundColor: AppColors.controlFill,
                    foregroundColor: AppColors.textBody,
                    shape: const StadiumBorder(),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                  ),
                  child: Text('Batal', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w600)),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.statusRejected,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                  ),
                  onPressed: () => Navigator.of(ctx).pop(true),
                  child: Text('Hapus', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ),
    );

    if (confirm != true) return;

    setState(() {
      _notifications.clear();
      _unreadCount = 0;
    });

    try {
      await _apiClient.dio.delete('/notifications');
    } catch (_) {}

    if (mounted) {
      showV2Toast(
        context,
        message: 'Semua notifikasi dibersihkan',
        type: V2ToastType.success,
        duration: const Duration(seconds: 2),
      );
    }
  }

  List<Map<String, dynamic>> get _visibleNotifications {
    if (_filterTab == 'UNREAD') {
      return _notifications.where((n) => n['is_read'] != true).toList();
    }
    return _notifications;
  }

  String _dateGroupLabel(String? iso) {
    if (iso == null) return 'Sebelumnya';
    try {
      final dt = DateTime.parse(iso).toLocal();
      final now = DateTime.now();
      final today = DateTime(now.year, now.month, now.day);
      final target = DateTime(dt.year, dt.month, dt.day);
      final diffDays = today.difference(target).inDays;
      if (diffDays <= 0) return 'Hari Ini';
      if (diffDays == 1) return 'Kemarin';
      return 'Sebelumnya';
    } catch (_) {
      return 'Sebelumnya';
    }
  }

  Map<String, List<Map<String, dynamic>>> get _groupedNotifications {
    final Map<String, List<Map<String, dynamic>>> groups = {};
    for (final n in _visibleNotifications) {
      final label = _dateGroupLabel(n['created_at']?.toString());
      groups.putIfAbsent(label, () => []).add(n);
    }
    return groups;
  }

  @override
  Widget build(BuildContext context) {
    final grouped = _groupedNotifications;
    final visible = _visibleNotifications;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            V2FloatingHeader(
              title: 'Notifikasi',
              onBack: () => Navigator.of(context).pop(),
              actions: [
                if (_unreadCount > 0) ...[
                  V2HeaderIconButton(
                    icon: LucideIcons.checkCheck,
                    tooltip: 'Tandai Semua Dibaca',
                    onTap: _markAllRead,
                  ),
                  const SizedBox(width: 8),
                ],
                if (_notifications.isNotEmpty)
                  Tooltip(
                    message: 'Bersihkan Semua',
                    child: InkWell(
                      onTap: _clearAllNotifications,
                      borderRadius: BorderRadius.circular(999),
                      child: Container(
                        width: 38,
                        height: 38,
                        decoration: const BoxDecoration(
                          color: AppColors.errorTint,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(LucideIcons.trash2, size: 17, color: AppColors.statusRejected),
                      ),
                    ),
                  ),
              ],
            ),
            Expanded(
              child: _isLoading
                  ? const NotificationListSkeleton()
                  : RefreshIndicator(
                      color: AppColors.primary,
                      onRefresh: _fetchNotifications,
                      child: _notifications.isEmpty
                          ? _buildEmptyState(
                              icon: LucideIcons.bellOff,
                              title: 'Belum Ada Notifikasi',
                              subtitle: 'Pemberitahuan otomatis muncul saat status laporan Anda diperbarui.',
                            )
                          : ListView(
                              padding: const EdgeInsets.fromLTRB(16, 14, 16, 36),
                              children: [
                                // Clean Segmented Filter Strip (Semua / Belum Dibaca — Selaras Beranda)
                                SiAppikEntrance(
                                  onceKey: 'notif_filter_bar',
                                  delayMs: 15,
                                  child: Container(
                                    padding: const EdgeInsets.all(4),
                                    decoration: BoxDecoration(
                                      color: AppColors.controlFill,
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Row(
                                      children: [
                                        _buildFilterTab('Semua (${_notifications.length})', 'ALL'),
                                        const SizedBox(width: 4),
                                        _buildFilterTab('Belum Dibaca ($_unreadCount)', 'UNREAD'),
                                      ],
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 16),

                                if (visible.isEmpty)
                                  Container(
                                    padding: const EdgeInsets.symmetric(vertical: 42, horizontal: 24),
                                    decoration: BoxDecoration(
                                      color: AppColors.surface,
                                      borderRadius: BorderRadius.circular(20),
                                      boxShadow: AppColors.cardShadow,
                                    ),
                                    child: Column(
                                      children: [
                                        Container(
                                          width: 52,
                                          height: 52,
                                          decoration: const BoxDecoration(
                                            color: AppColors.successTint,
                                            shape: BoxShape.circle,
                                          ),
                                          child: const Icon(LucideIcons.checkCheck, size: 24, color: AppColors.statusCompleted),
                                        ),
                                        const SizedBox(height: 12),
                                        Text(
                                          'Semua Sudah Dibaca',
                                          style: GoogleFonts.outfit(
                                            fontWeight: FontWeight.w700,
                                            fontSize: 16,
                                            color: AppColors.textPrimary,
                                          ),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          'Tidak ada pemberitahuan yang belum dibaca saat ini.',
                                          textAlign: TextAlign.center,
                                          style: GoogleFonts.plusJakartaSans(
                                            fontSize: 12.5,
                                            color: AppColors.textSecondary,
                                          ),
                                        ),
                                      ],
                                    ),
                                  )
                                else
                                  ...grouped.entries.toList().asMap().entries.map((groupEntry) {
                                    final groupIdx = groupEntry.key;
                                    final label = groupEntry.value.key;
                                    final items = groupEntry.value.value;

                                    return SiAppikEntrance(
                                      onceKey: 'notif_group_$label',
                                      delayMs: 40 + (groupIdx * 45),
                                      child: Padding(
                                        padding: const EdgeInsets.only(bottom: 16),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Padding(
                                              padding: const EdgeInsets.only(left: 4, bottom: 10),
                                              child: Row(
                                                children: [
                                                  Text(
                                                    label,
                                                    style: GoogleFonts.outfit(
                                                      fontSize: 13.5,
                                                      fontWeight: FontWeight.w700,
                                                      color: AppColors.navy,
                                                    ),
                                                  ),
                                                  const SizedBox(width: 8),
                                                  Container(
                                                    padding: const EdgeInsets.symmetric(horizontal: 7.5, vertical: 2),
                                                    decoration: BoxDecoration(
                                                      color: AppColors.controlFill,
                                                      borderRadius: BorderRadius.circular(999),
                                                    ),
                                                    child: Text(
                                                      '${items.length}',
                                                      style: GoogleFonts.outfit(
                                                        fontSize: 11,
                                                        fontWeight: FontWeight.w700,
                                                        color: AppColors.primary,
                                                      ),
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                            ...items.map((n) => Padding(
                                                  padding: const EdgeInsets.only(bottom: 10),
                                                  child: _buildNotificationRow(n),
                                                )),
                                          ],
                                        ),
                                      ),
                                    );
                                  }),
                              ],
                            ),
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFilterTab(String label, String tabVal) {
    final isSelected = _filterTab == tabVal;
    return Expanded(
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => setState(() => _filterTab = tabVal),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(
            color: isSelected ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Center(
            child: Text(
              label,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 12.5,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                color: isSelected ? Colors.white : AppColors.textSecondary,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildNotificationRow(Map<String, dynamic> n) {
    final isRead = n['is_read'] == true;
    final type = n['type'] ?? 'INFO';
    final notifId = n['id'] as int;
    final complaintId = n['data']?['complaint_id'];
    final typeColor = _typeColor(type);

    return Dismissible(
      key: ValueKey('notif_$notifId'),
      direction: DismissDirection.endToStart,
      background: Container(
        decoration: BoxDecoration(
          color: AppColors.statusRejected,
          borderRadius: BorderRadius.circular(18),
        ),
        alignment: Alignment.centerRight,
        padding: const EdgeInsets.symmetric(horizontal: 22),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(LucideIcons.trash2, color: Colors.white, size: 17),
            const SizedBox(width: 6),
            Text(
              'Hapus',
              style: GoogleFonts.plusJakartaSans(
                color: Colors.white,
                fontWeight: FontWeight.w700,
                fontSize: 12.5,
              ),
            ),
          ],
        ),
      ),
      onDismissed: (_) => _deleteNotification(notifId),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(18),
          boxShadow: AppColors.cardShadow,
        ),
        clipBehavior: Clip.antiAlias,
        child: Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: () async {
              final nav = Navigator.of(context);
              if (!isRead) {
                await _markRead(notifId);
                _fetchNotifications(silent: true);
              }
              if (complaintId != null && mounted) {
                final cid = complaintId is int ? complaintId : int.tryParse(complaintId.toString());
                if (cid != null) {
                  nav.push(
                    MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: cid)),
                  );
                }
              }
            },
            child: IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (!isRead) Container(width: 4, color: AppColors.primary),
                  Expanded(
                    child: Padding(
                      padding: EdgeInsets.fromLTRB(isRead ? 15 : 12, 14, 15, 14),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              color: typeColor.withValues(alpha: 0.12),
                              shape: BoxShape.circle,
                            ),
                            child: Icon(_typeIcon(type), size: 18, color: typeColor),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Expanded(
                                      child: Text(
                                        n['title'] ?? '',
                                        style: GoogleFonts.outfit(
                                          fontWeight: isRead ? FontWeight.w600 : FontWeight.w700,
                                          fontSize: 14.5,
                                          color: AppColors.navy,
                                          height: 1.25,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          _formatTime(n['created_at']),
                                          style: GoogleFonts.plusJakartaSans(
                                            fontSize: 10.5,
                                            color: AppColors.textMuted,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                        if (!isRead) ...[
                                          const SizedBox(width: 6),
                                          Container(
                                            width: 7,
                                            height: 7,
                                            decoration: const BoxDecoration(
                                              color: AppColors.primary,
                                              shape: BoxShape.circle,
                                            ),
                                          ),
                                        ],
                                      ],
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 5),
                                Text(
                                  n['body'] ?? '',
                                  style: GoogleFonts.plusJakartaSans(
                                    fontSize: 12.5,
                                    color: AppColors.textBody,
                                    height: 1.48,
                                  ),
                                ),
                                if (complaintId != null) ...[
                                  const SizedBox(height: 10),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5.5),
                                    decoration: BoxDecoration(
                                      color: AppColors.controlFill,
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Lihat Detail Laporan',
                                          style: GoogleFonts.plusJakartaSans(
                                            fontSize: 11.5,
                                            fontWeight: FontWeight.w700,
                                            color: AppColors.primary,
                                          ),
                                        ),
                                        const SizedBox(width: 4),
                                        const Icon(LucideIcons.arrowRight, size: 12.5, color: AppColors.primary),
                                      ],
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState({
    required IconData icon,
    required String title,
    required String subtitle,
  }) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const SizedBox(height: 56),
        Container(
          padding: const EdgeInsets.symmetric(vertical: 46, horizontal: 24),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(20),
            boxShadow: AppColors.cardShadow,
          ),
          child: Column(
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: const BoxDecoration(
                  color: AppColors.primaryContainer,
                  shape: BoxShape.circle,
                ),
                child: Icon(icon, size: 26, color: AppColors.primary),
              ),
              const SizedBox(height: 14),
              Text(
                title,
                style: GoogleFonts.outfit(
                  fontWeight: FontWeight.w700,
                  fontSize: 16.5,
                  color: AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                subtitle,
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
    );
  }

  String _formatTime(String? iso) {
    if (iso == null) return '';
    try {
      final dt = DateTime.parse(iso).toLocal();
      final diff = DateTime.now().difference(dt);
      if (diff.inMinutes < 1) return 'Baru saja';
      if (diff.inMinutes < 60) return '${diff.inMinutes} mnt';
      if (diff.inHours < 24) return '${diff.inHours} jam';
      return '${diff.inDays} hr';
    } catch (_) {
      return '';
    }
  }

  IconData _typeIcon(String type) {
    switch (type) {
      case 'COMPLAINT_VERIFIED':
        return LucideIcons.shieldCheck;
      case 'COMPLAINT_DISPATCHED':
      case 'FIELD_TASK_ASSIGNED':
        return LucideIcons.truck;
      case 'COMPLAINT_IN_PROGRESS':
        return LucideIcons.wrench;
      case 'COMPLAINT_WAITING_VERIFICATION':
        return LucideIcons.clock;
      case 'COMPLAINT_COMPLETED':
        return LucideIcons.checkCircle;
      case 'COMPLAINT_REJECTED':
      case 'COMPLAINT_MERGED':
        return LucideIcons.xCircle;
      default:
        return LucideIcons.bell;
    }
  }

  Color _typeColor(String type) {
    switch (type) {
      case 'COMPLAINT_COMPLETED':
        return AppColors.statusCompleted;
      case 'COMPLAINT_REJECTED':
        return AppColors.statusRejected;
      case 'COMPLAINT_VERIFIED':
        return AppColors.statusSubmitted;
      case 'COMPLAINT_DISPATCHED':
      case 'FIELD_TASK_ASSIGNED':
        return AppColors.statusDispatched;
      case 'COMPLAINT_IN_PROGRESS':
      case 'COMPLAINT_WAITING_VERIFICATION':
        return AppColors.statusInProgress;
      default:
        return AppColors.primary;
    }
  }
}
