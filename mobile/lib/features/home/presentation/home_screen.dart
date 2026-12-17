import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/models/complaint_model.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/report_pagination_controls.dart';
import '../../../shared/widgets/siappik_logo.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/skeleton_loading.dart';
import '../../../shared/widgets/status_badge.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../complaints/presentation/complaint_detail_screen.dart';
import '../../notifications/presentation/notifications_screen.dart';

class HomeScreen extends StatefulWidget {
  final VoidCallback? onNavigateToMap;
  final VoidCallback? onNavigateToAi;
  final VoidCallback? onCreateComplaintTap;

  const HomeScreen({
    super.key,
    this.onNavigateToMap,
    this.onNavigateToAi,
    this.onCreateComplaintTap,
  });

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _apiClient = ApiClient();
  final _authService = AuthService();
  final TextEditingController _searchController = TextEditingController();

  UserModel? _currentUser;
  List<ComplaintModel> _complaints = [];
  Map<String, dynamic> _publicSummary = {};
  Map<String, dynamic> _mySummary = {};
  int _feedEpoch = 0;
  bool _isLoading = true;
  String _selectedStatusFilter = 'ALL';
  int? _selectedCategoryFilter;
  String _selectedDamageTypeFilter = 'ALL';
  String _feedTab = 'ALL';
  String _searchQuery = '';
  int _unreadNotifications = 0;
  bool _isGridView = false;
  int _currentPage = 1;
  int _pageSize = 5;
  Timer? _autoSyncTimer;

  Map<String, dynamic> get _summary => _feedTab == 'MY' ? _mySummary : _publicSummary;

  @override
  void initState() {
    super.initState();
    _loadData();
    _autoSyncTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (!mounted) return;
      _fetchSummary();
      _fetchComplaints();
      _fetchUnreadNotifications();
    });
  }

  @override
  void dispose() {
    _autoSyncTimer?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    final reqEpoch = ++_feedEpoch;
    setState(() => _isLoading = true);

    final user = await _authService.getCurrentUser();
    if (mounted) setState(() => _currentUser = user);

    await Future.wait([
      _fetchSummary(epoch: reqEpoch),
      _fetchComplaints(epoch: reqEpoch),
      _fetchUnreadNotifications(),
    ]);

    if (mounted && reqEpoch == _feedEpoch) {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _fetchUnreadNotifications() async {
    final isGuest = await _authService.isGuestMode();
    if (isGuest) return;
    try {
      final res = await _apiClient.dio.get('/notifications');
      if (res.statusCode == 200 && res.data['data'] != null) {
        if (mounted) {
          setState(() {
            _unreadNotifications = res.data['data']['unread_count'] ?? 0;
          });
        }
      }
    } catch (_) {}
  }

  Future<void> _fetchSummary({int? epoch}) async {
    final reqEpoch = epoch ?? _feedEpoch;
    final targetTab = _feedTab;
    final isGuest = await _authService.isGuestMode();
    final bool isMyTab = targetTab == 'MY';

    if (isGuest && isMyTab) {
      if (mounted && reqEpoch == _feedEpoch && _feedTab == targetTab) {
        setState(() {
          _mySummary = {
            'total_complaints': 0,
            'verification_count': 0,
            'dispatched_count': 0,
            'in_progress_count': 0,
            'waiting_verification_count': 0,
            'completed_count': 0,
            'rejected_count': 0,
            'cancelled_count': 0,
          };
        });
      }
      return;
    }

    try {
      final Map<String, dynamic> queryParams = {};
      if (isMyTab && !isGuest) {
        queryParams['scope'] = 'me';
      }
      final res = await _apiClient.dio.get('/dashboard/summary', queryParameters: queryParams);
      if (res.statusCode == 200 && res.data['data'] != null) {
        if (mounted && reqEpoch == _feedEpoch && _feedTab == targetTab) {
          final mapData = Map<String, dynamic>.from(res.data['data'] as Map);
          setState(() {
            if (isMyTab) {
              _mySummary = mapData;
            } else {
              _publicSummary = mapData;
            }
          });
        }
        return;
      }
    } catch (_) {}

    try {
      final endpoint = (isMyTab && !isGuest) ? '/my-complaints' : '/complaints';
      final myRes = await _apiClient.dio.get(endpoint, queryParameters: {'per_page': 200});
      if (myRes.statusCode == 200 && myRes.data['data']?['items'] != null) {
        final List items = myRes.data['data']['items'];
        final parsed = items.map((e) => ComplaintModel.fromJson(e)).toList();
        final scopedItems = isMyTab
            ? parsed.where((c) => c.status != 'DRAFT').toList()
            : parsed.where((c) => !['REJECTED', 'CANCELLED', 'DRAFT'].contains(c.status)).toList();
        final total = scopedItems.length;
        final verification = scopedItems.where((c) => ['SUBMITTED', 'VERIFIED'].contains(c.status)).length;
        final dispatched = scopedItems.where((c) => c.status == 'DISPATCHED').length;
        final inProg = scopedItems.where((c) => ['IN_PROGRESS', 'REVISION_REQUIRED'].contains(c.status)).length;
        final waitingVerif = scopedItems.where((c) => c.status == 'WAITING_VERIFICATION').length;
        final completed = scopedItems.where((c) => ['COMPLETED', 'CLOSED'].contains(c.status)).length;
        final rejected = scopedItems.where((c) => c.status == 'REJECTED').length;
        final cancelled = scopedItems.where((c) => c.status == 'CANCELLED').length;
        if (mounted && reqEpoch == _feedEpoch && _feedTab == targetTab) {
          final fallbackSummary = <String, dynamic>{
            'total_complaints': total,
            'verification_count': verification,
            'dispatched_count': dispatched,
            'in_progress_count': inProg,
            'waiting_verification_count': waitingVerif,
            'completed_count': completed,
            'rejected_count': rejected,
            'cancelled_count': cancelled,
          };
          setState(() {
            if (isMyTab) {
              _mySummary = fallbackSummary;
            } else {
              _publicSummary = fallbackSummary;
            }
          });
        }
      }
    } catch (_) {}
  }

  Future<void> _fetchComplaints({int? epoch}) async {
    final reqEpoch = epoch ?? _feedEpoch;
    final targetTab = _feedTab;
    try {
      final Map<String, dynamic> params = {'per_page': 200};
      final endpoint = targetTab == 'MY' ? '/my-complaints' : '/complaints';
      final res = await _apiClient.dio.get(endpoint, queryParameters: params);
      if (res.statusCode == 200 && res.data['data']?['items'] != null) {
        final List items = res.data['data']['items'];
        if (mounted && reqEpoch == _feedEpoch && _feedTab == targetTab) {
          setState(() {
            _complaints = items.map((e) => ComplaintModel.fromJson(e)).toList();
          });
        }
      }
    } catch (_) {}
  }

  Map<int, String> get _activeCategoryMap {
    return const {
      1: 'Jalan & Jembatan',
      3: 'Fasilitas Umum Lainnya',
    };
  }

  List<ComplaintModel> get _filteredComplaints {
    return _complaints.where((c) {
      if (_feedTab != 'MY' && (c.status == 'REJECTED' || c.status == 'CANCELLED')) {
        return false;
      }

      if (_selectedCategoryFilter != null) {
        final targetCatId = _selectedCategoryFilter!;
        final matchesId = c.categoryId == targetCatId;
        final targetCatName = (_activeCategoryMap[targetCatId] ?? '').toLowerCase();
        final compCatName = (c.categoryName ?? '').toLowerCase();
        final matchesName = targetCatName.isNotEmpty &&
            (compCatName.contains(targetCatName) || targetCatName.contains(compCatName));
        if (!matchesId && !matchesName) {
          return false;
        }
      }

      if (_selectedDamageTypeFilter != 'ALL') {
        final compDamageType = (c.damageType ?? 'minor').toLowerCase().trim();
        final targetDamageType = _selectedDamageTypeFilter.toLowerCase().trim();
        if (compDamageType != targetDamageType) {
          return false;
        }
      }

      if (_selectedStatusFilter != 'ALL') {
        if (_selectedStatusFilter == 'PROCESSING') {
          final isProcessing = [
            'SUBMITTED',
            'VERIFIED',
            'DISPATCHED',
            'IN_PROGRESS',
            'REVISION_REQUIRED',
            'WAITING_VERIFICATION',
          ].contains(c.status);
          if (!isProcessing) return false;
        } else if (_selectedStatusFilter == 'COMPLETED') {
          if (!['COMPLETED', 'CLOSED'].contains(c.status)) {
            return false;
          }
        } else if (_selectedStatusFilter == 'REJECTED') {
          if (c.status != 'REJECTED') return false;
        } else if (_selectedStatusFilter == 'CANCELLED') {
          if (c.status != 'CANCELLED') return false;
        } else if (c.status != _selectedStatusFilter) {
          return false;
        }
      }

      if (_searchQuery.isNotEmpty) {
        final title = c.title.toLowerCase();
        final address = c.address.toLowerCase();
        final code = c.publicCode.toLowerCase();
        final reporter = c.reporterName.toLowerCase();
        final category = (c.categoryName ?? '').toLowerCase();
        final q = _searchQuery.toLowerCase();
        if (!title.contains(q) &&
            !address.contains(q) &&
            !code.contains(q) &&
            !reporter.contains(q) &&
            !category.contains(q)) {
          return false;
        }
      }

      return true;
    }).toList();
  }

  List<ComplaintModel> get _paginatedComplaints {
    final all = _filteredComplaints;
    if (all.isEmpty) return [];
    final totalPages = (all.length / _pageSize).ceil().clamp(1, 9999);
    final safePage = _currentPage.clamp(1, totalPages);
    final start = (safePage - 1) * _pageSize;
    final end = (start + _pageSize).clamp(0, all.length);
    return all.sublist(start, end);
  }

  String _cleanAddress(String raw) {
    return raw.replaceAll(RegExp(r'Kabupaten\s+Kolaka\s+Utara', caseSensitive: false), 'Kabupaten');
  }

  String? _thumbnailFor(ComplaintModel c) {
    final isDone = ['COMPLETED', 'CLOSED', 'WAITING_VERIFICATION'].contains(c.status.toUpperCase());
    final raw = (isDone && c.completionPhotos.isNotEmpty)
        ? c.completionPhotos.first
        : (c.photos.isNotEmpty ? c.photos.first : null);
    if (raw == null || raw.trim().isEmpty) return null;
    return AppConfig.fixMediaUrl(raw);
  }

  int _readSummaryInt(List<String> keys) {
    for (final k in keys) {
      final v = _summary[k];
      if (v is int) return v;
      if (v is num) return v.toInt();
      if (v is String) {
        final parsed = int.tryParse(v);
        if (parsed != null) return parsed;
      }
    }
    return 0;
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
              titleWidget: const Align(
                alignment: Alignment.centerLeft,
                child: SiAppikLogo.dark(height: 34),
              ),
              actions: [
                V2HeaderIconButton(
                  icon: LucideIcons.bell,
                  badgeCount: _unreadNotifications,
                  tooltip: 'Notifikasi',
                  onTap: () async {
                    await Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => const NotificationsScreen()),
                    );
                    _fetchUnreadNotifications();
                  },
                ),
              ],
            ),
            Expanded(
              child: RefreshIndicator(
                color: AppColors.primary,
                onRefresh: _loadData,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 108),
                  children: [
                    // 1. Editorial Light Hero + Integrated Rolling KPI Dock (1:1 Web)
                    SiAppikEntrance(
                      onceKey: 'home_hero',
                      delayMs: 20,
                      child: _buildEditorialHeroWithKpi(),
                    ),
                    const SizedBox(height: 14),

                    // 2. Unified Clean Control Panel (Tabs, Centered Status, Search, Custom Dropdowns)
                    SiAppikEntrance(
                      onceKey: 'home_control_panel',
                      delayMs: 65,
                      child: _buildControlPanel(),
                    ),
                    const SizedBox(height: 18),

                    // 3. Feed Header Row + Daftar / Petak Toggle
                    SiAppikEntrance(
                      onceKey: 'home_feed_header',
                      delayMs: 110,
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          Expanded(
                            child: Row(
                              children: [
                                Flexible(
                                  child: Text(
                                    _feedTab == 'MY' ? 'Aduan Saya' : 'Aduan Warga',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.outfit(
                                      fontSize: 17.5,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.textPrimary,
                                      letterSpacing: -0.25,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3.5),
                                  decoration: BoxDecoration(
                                    color: AppColors.surface,
                                    borderRadius: BorderRadius.circular(999),
                                    boxShadow: AppColors.subtleShadow,
                                  ),
                                  child: Text(
                                    '${_filteredComplaints.length} aduan',
                                    style: GoogleFonts.plusJakartaSans(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.primary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          ReportLayoutToggle(
                            isGrid: _isGridView,
                            onChanged: (val) => setState(() => _isGridView = val),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),

                    // 4. Complaint Feed Items
                    if (_isLoading)
                      const ComplaintListSkeleton(itemCount: 4)
                    else if (_filteredComplaints.isEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(vertical: 42, horizontal: 20),
                        decoration: BoxDecoration(
                          color: AppColors.surface,
                          borderRadius: BorderRadius.circular(18),
                          boxShadow: AppColors.cardShadow,
                        ),
                        child: Column(
                          children: [
                            Container(
                              width: 50,
                              height: 50,
                              decoration: const BoxDecoration(
                                color: AppColors.primaryContainer,
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(LucideIcons.inbox, size: 22, color: AppColors.primary),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              'Belum ada laporan pada filter ini',
                              style: GoogleFonts.outfit(
                                fontSize: 15.5,
                                fontWeight: FontWeight.w700,
                                color: AppColors.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'Coba ubah filter status atau sampaikan laporan baru melalui tombol + Lapor.',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.plusJakartaSans(
                                color: AppColors.textSecondary,
                                fontSize: 12.5,
                                height: 1.45,
                              ),
                            ),
                          ],
                        ),
                      )
                    else ...[
                      if (_isGridView)
                        _buildComplaintGridRows(_paginatedComplaints)
                      else
                        ..._paginatedComplaints.asMap().entries.map(
                              (entry) => SiAppikEntrance(
                                key: ValueKey('home_list_${entry.value.id}'),
                                onceKey: 'home_card_${entry.value.id}',
                                delayMs: 25 + (entry.key * 35).clamp(0, 120),
                                offsetY: 8,
                                child: RepaintBoundary(
                                  child: _buildComplaintCard(entry.value),
                                ),
                              ),
                            ),
                      ReportPaginationBar(
                        totalItems: _filteredComplaints.length,
                        currentPage: _currentPage,
                        pageSize: _pageSize,
                        itemUnitLabel: 'laporan',
                        onPageChanged: (page) => setState(() => _currentPage = page),
                        onPageSizeChanged: (size) => setState(() {
                          _pageSize = size;
                          _currentPage = 1;
                        }),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// Kartu Hero Terang Arsitektural + Dock KPI Interaktif Bergulir (Jernih, 1:1 Web)
  Widget _buildEditorialHeroWithKpi() {
    final fullName = (_currentUser?.name ?? '').trim();
    final userName = fullName.isNotEmpty ? fullName : 'Warga Kabupaten';
    final isGuest = _currentUser?.role == 'TAMU' || _currentUser?.isAnonymous == true;
    final String roleBadgeLabel = _currentUser?.isFieldUser == true
        ? _currentUser!.fieldRoleLabel
        : (isGuest ? 'Tamu' : 'Warga');

    final total = _readSummaryInt(['total_complaints', 'total']);
    final verification = _readSummaryInt(['verification_count', 'pending_verification', 'pending']);
    final dispatched = _readSummaryInt(['dispatched_count', 'dispatched']);
    final inProg = _readSummaryInt(['in_progress_count', 'in_progress']);
    final waitingVerif = _readSummaryInt(['waiting_verification_count', 'waiting_verification']);
    final completed = _readSummaryInt(['completed_count', 'completed']);
    final breakdown = _summary['status_breakdown'] is Map
        ? Map<String, dynamic>.from(_summary['status_breakdown'] as Map)
        : const <String, dynamic>{};
    int readBreakdown(String key) {
      final v = breakdown[key];
      if (v is int) return v;
      if (v is num) return v.toInt();
      if (v is String) return int.tryParse(v) ?? 0;
      return 0;
    }
    final summaryRejected = _readSummaryInt(['rejected_count', 'rejected']) > 0
        ? _readSummaryInt(['rejected_count', 'rejected'])
        : readBreakdown('REJECTED');
    final summaryCancelled = _readSummaryInt(['cancelled_count', 'cancelled']) > 0
        ? _readSummaryInt(['cancelled_count', 'cancelled'])
        : readBreakdown('CANCELLED');
    final localRejected = _isLoading ? 0 : _complaints.where((c) => c.status == 'REJECTED').length;
    final localCancelled = _isLoading ? 0 : _complaints.where((c) => c.status == 'CANCELLED').length;
    final rejected = _feedTab == 'MY'
        ? (summaryRejected > localRejected ? summaryRejected : localRejected)
        : 0;
    final cancelled = _feedTab == 'MY'
        ? (summaryCancelled > localCancelled ? summaryCancelled : localCancelled)
        : 0;
    final processingTotal = verification + dispatched + inProg + waitingVerif;

    return Container(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(22),
        boxShadow: AppColors.cardShadow,
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          const Positioned.fill(
            child: TopographicContourBackground(strokeColor: AppColors.primary),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(18, 18, 18, 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Baris Sapaan & Badge Peran Dinamis (Warga / Personil / Pengawas)
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Halo, $userName',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 4.5),
                      decoration: BoxDecoration(
                        color: AppColors.primaryContainer,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        roleBadgeLabel,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // Judul Editorial dengan Pilar Biru Khas Web Landing SI-APPIK
                IntrinsicHeight(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Container(
                        width: 4,
                        decoration: BoxDecoration(
                          color: AppColors.primary,
                          borderRadius: BorderRadius.circular(999),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'Layanan Pengaduan\nInfrastruktur Kabupaten',
                          style: GoogleFonts.outfit(
                            fontSize: 20,
                            fontWeight: FontWeight.w700,
                            color: AppColors.navy,
                            height: 1.18,
                            letterSpacing: -0.35,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 16),
                const Divider(height: 1, color: AppColors.divider),
                const SizedBox(height: 12),

                // Dock KPI Interaktif 3 Kolom (Sekaligus Tombol Filter Status)
                Row(
                  children: [
                    _buildKpiDockItem(
                      kpiKey: 'home_kpi_total',
                      label: _feedTab == 'MY' ? 'Laporan Saya' : 'Laporan Warga',
                      value: total,
                      color: AppColors.navy,
                      activeTint: AppColors.primaryContainer,
                      isSelected: _selectedStatusFilter == 'ALL',
                      onTap: () => setState(() {
                        _selectedStatusFilter = 'ALL';
                        _currentPage = 1;
                      }),
                    ),
                    const SizedBox(width: 6),
                    _buildKpiDockItem(
                      kpiKey: 'home_kpi_processing',
                      label: 'Diproses',
                      value: processingTotal,
                      color: AppColors.statusInProgress,
                      activeTint: AppColors.warningTint,
                      isSelected: _selectedStatusFilter == 'PROCESSING',
                      onTap: () => setState(() {
                        _selectedStatusFilter = 'PROCESSING';
                        _currentPage = 1;
                      }),
                    ),
                    const SizedBox(width: 6),
                    _buildKpiDockItem(
                      kpiKey: 'home_kpi_completed',
                      label: 'Selesai',
                      value: completed,
                      color: AppColors.statusCompleted,
                      activeTint: AppColors.successTint,
                      isSelected: _selectedStatusFilter == 'COMPLETED',
                      onTap: () => setState(() {
                        _selectedStatusFilter = 'COMPLETED';
                        _currentPage = 1;
                      }),
                    ),
                  ],
                ),

                // Status Khusus Tab "Aduan Saya" (Ditolak & Dibatalkan)
                AnimatedSize(
                  duration: const Duration(milliseconds: 220),
                  curve: Curves.easeOutCubic,
                  child: _feedTab == 'MY'
                      ? Padding(
                          padding: const EdgeInsets.only(top: 10),
                          child: Row(
                            children: [
                              _buildSecondaryStatusButton(
                                label: 'Ditolak',
                                count: rejected,
                                color: AppColors.statusRejected,
                                softBg: AppColors.errorTint,
                                isSelected: _selectedStatusFilter == 'REJECTED',
                                onTap: () => setState(() {
                                  _selectedStatusFilter =
                                      _selectedStatusFilter == 'REJECTED' ? 'ALL' : 'REJECTED';
                                  _currentPage = 1;
                                }),
                              ),
                              const SizedBox(width: 8),
                              _buildSecondaryStatusButton(
                                label: 'Dibatalkan',
                                count: cancelled,
                                color: AppColors.statusCancelled,
                                softBg: AppColors.controlFill,
                                isSelected: _selectedStatusFilter == 'CANCELLED',
                                onTap: () => setState(() {
                                  _selectedStatusFilter =
                                      _selectedStatusFilter == 'CANCELLED' ? 'ALL' : 'CANCELLED';
                                  _currentPage = 1;
                                }),
                              ),
                            ],
                          ),
                        )
                      : const SizedBox.shrink(),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSecondaryStatusButton({
    required String label,
    required int count,
    required Color color,
    required Color softBg,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(
            color: isSelected ? color : softBg,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 7,
                height: 7,
                decoration: BoxDecoration(
                  color: isSelected ? Colors.white : color,
                  shape: BoxShape.circle,
                ),
              ),
              const SizedBox(width: 7),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: isSelected ? Colors.white : AppColors.textPrimary,
                  ),
                ),
              ),
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6.5, vertical: 1.5),
                decoration: BoxDecoration(
                  color: isSelected
                      ? Colors.white.withValues(alpha: 0.22)
                      : AppColors.surface,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  '$count',
                  style: GoogleFonts.outfit(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: isSelected ? Colors.white : color,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildKpiDockItem({
    required String kpiKey,
    required String label,
    required int value,
    required Color color,
    required Color activeTint,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 9),
          decoration: BoxDecoration(
            color: isSelected ? activeTint : Colors.transparent,
            borderRadius: BorderRadius.circular(14),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              SiAppikRollingCounter(
                onceKey: kpiKey,
                value: value,
                style: GoogleFonts.outfit(
                  fontSize: 24,
                  fontWeight: FontWeight.w700,
                  color: color,
                  height: 1.05,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 11,
                  fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                  color: isSelected ? color : AppColors.textSecondary,
                ),
              ),
              const SizedBox(height: 5),
              AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                width: isSelected ? 20 : 0,
                height: 2.5,
                decoration: BoxDecoration(
                  color: color,
                  borderRadius: BorderRadius.circular(999),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  /// Panel Kontrol Terpadu: Tab Ruang Lingkup, Pencarian Kontras, & Dropdown Custom Ala Web
  Widget _buildControlPanel() {
    final categoryOptions = <SiAppikDropdownOption<int?>>[
      const SiAppikDropdownOption<int?>(value: null, label: 'Semua'),
      ..._activeCategoryMap.entries.map(
        (e) => SiAppikDropdownOption<int?>(value: e.key, label: e.value),
      ),
    ];

    final String categoryButtonLabel = _selectedCategoryFilter == null
        ? 'Kategori: Semua'
        : (_activeCategoryMap[_selectedCategoryFilter] ?? 'Kategori');

    const damageTypeOptions = <SiAppikDropdownOption<String>>[
      SiAppikDropdownOption<String>(value: 'ALL', label: 'Semua'),
      SiAppikDropdownOption<String>(value: 'minor', label: 'Titik'),
      SiAppikDropdownOption<String>(value: 'major', label: 'Ruas'),
    ];

    final String damageTypeButtonLabel = switch (_selectedDamageTypeFilter) {
      'minor' => 'Tipe: Titik',
      'major' => 'Tipe: Ruas',
      _ => 'Tipe: Semua',
    };

    final hasActiveFilter = _selectedCategoryFilter != null ||
        _selectedDamageTypeFilter != 'ALL' ||
        _searchQuery.isNotEmpty;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Segmented Scope Switch (Aduan Warga / Aduan Saya)
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: AppColors.controlFill,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Row(
              children: [
                _buildScopePill('Aduan Warga', 'ALL'),
                const SizedBox(width: 4),
                _buildScopePill('Aduan Saya', 'MY'),
              ],
            ),
          ),
          const SizedBox(height: 11),

          // 2. Search Bar Kontras Tinggi (Soft Ice Blue Pill)
          Container(
            height: 44,
            decoration: BoxDecoration(
              color: AppColors.controlFill,
              borderRadius: BorderRadius.circular(999),
            ),
            child: TextField(
              controller: _searchController,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: AppColors.textPrimary,
              ),
              decoration: InputDecoration(
                hintText: 'Cari kode (#0003/titik/2026), judul, atau lokasi...',
                hintStyle: GoogleFonts.plusJakartaSans(
                  fontSize: 12.5,
                  color: AppColors.textSecondary,
                  fontWeight: FontWeight.w500,
                ),
                prefixIcon: const Icon(LucideIcons.search, size: 17, color: AppColors.primary),
                suffixIcon: _searchQuery.isNotEmpty
                    ? IconButton(
                        icon: const Icon(LucideIcons.x, size: 15, color: AppColors.textBody),
                        onPressed: () {
                          _searchController.clear();
                          setState(() {
                            _searchQuery = '';
                            _currentPage = 1;
                          });
                        },
                      )
                    : null,
                filled: true,
                fillColor: Colors.transparent,
                contentPadding: const EdgeInsets.symmetric(vertical: 11, horizontal: 14),
                border: InputBorder.none,
                enabledBorder: InputBorder.none,
                focusedBorder: InputBorder.none,
              ),
              onChanged: (v) => setState(() {
                _searchQuery = v;
                _currentPage = 1;
              }),
            ),
          ),
          const SizedBox(height: 10),

          // 3. Custom Animated Dropdowns Kontras Tinggi + Tombol Reset
          Row(
            children: [
              Expanded(
                child: SiAppikDropdown<int?>(
                  value: _selectedCategoryFilter,
                  buttonLabel: categoryButtonLabel,
                  isActive: _selectedCategoryFilter != null,
                  surfaceColor: AppColors.controlFill,
                  options: categoryOptions,
                  onSelected: (catId) => setState(() {
                    _selectedCategoryFilter = catId;
                    _currentPage = 1;
                  }),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: SiAppikDropdown<String>(
                  value: _selectedDamageTypeFilter,
                  buttonLabel: damageTypeButtonLabel,
                  isActive: _selectedDamageTypeFilter != 'ALL',
                  surfaceColor: AppColors.controlFill,
                  options: damageTypeOptions,
                  onSelected: (val) => setState(() {
                    _selectedDamageTypeFilter = val;
                    _currentPage = 1;
                  }),
                ),
              ),
              if (hasActiveFilter) ...[
                const SizedBox(width: 8),
                Tooltip(
                  message: 'Reset Filter',
                  child: InkWell(
                    onTap: () {
                      _searchController.clear();
                      setState(() {
                        _searchQuery = '';
                        _selectedCategoryFilter = null;
                        _selectedDamageTypeFilter = 'ALL';
                        _currentPage = 1;
                      });
                    },
                    borderRadius: BorderRadius.circular(999),
                    child: Container(
                      width: 40,
                      height: 40,
                      decoration: const BoxDecoration(
                        color: AppColors.textBody,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(LucideIcons.rotateCcw, size: 15, color: Colors.white),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildScopePill(String label, String tabValue) {
    final isActive = _feedTab == tabValue;
    return Expanded(
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () {
          if (_feedTab != tabValue) {
            final nextEpoch = ++_feedEpoch;
            setState(() {
              _feedTab = tabValue;
              _currentPage = 1;
              _isLoading = true;
              if (tabValue == 'ALL' &&
                  (_selectedStatusFilter == 'REJECTED' ||
                      _selectedStatusFilter == 'CANCELLED' ||
                      _selectedStatusFilter == 'WAITING_VERIFICATION')) {
                _selectedStatusFilter = 'ALL';
              }
            });
            Future.wait([
              _fetchComplaints(epoch: nextEpoch),
              _fetchSummary(epoch: nextEpoch),
            ]).whenComplete(() {
              if (mounted && nextEpoch == _feedEpoch) {
                setState(() => _isLoading = false);
              }
            });
          }
        },
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(
            color: isActive ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Center(
            child: Text(
              label,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 12.5,
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w600,
                color: isActive ? Colors.white : AppColors.textSecondary,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildComplaintGridRows(List<ComplaintModel> items) {
    final rows = <Widget>[];
    for (int i = 0; i < items.length; i += 2) {
      final first = items[i];
      final second = (i + 1 < items.length) ? items[i + 1] : null;
      rows.add(
        SiAppikEntrance(
          key: ValueKey('home_grid_${first.id}'),
          onceKey: 'home_grid_${first.id}',
          delayMs: 25 + ((i ~/ 2) * 35).clamp(0, 120),
          offsetY: 8,
          child: RepaintBoundary(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(child: _buildComplaintGridCard(first)),
                    const SizedBox(width: 10),
                    Expanded(
                      child: second != null
                          ? _buildComplaintGridCard(second)
                          : const SizedBox.shrink(),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    }
    return Column(children: rows);
  }

  Widget _buildNetworkThumb(String? photoUrl, {double iconSize = 20, bool darkFallback = false}) {
    final fallback = Center(
      child: Icon(
        LucideIcons.image,
        size: iconSize,
        color: darkFallback ? Colors.white38 : AppColors.textMuted,
      ),
    );
    if (photoUrl == null) return fallback;
    return Image.network(
      photoUrl,
      fit: BoxFit.cover,
      cacheWidth: 260,
      gaplessPlayback: true,
      filterQuality: FilterQuality.low,
      frameBuilder: (ctx, child, frame, wasSync) {
        if (wasSync || frame != null) return child;
        return fallback;
      },
      errorBuilder: (_, __, ___) => fallback,
    );
  }

  Widget _buildComplaintGridCard(ComplaintModel c) {
    final photoUrl = _thumbnailFor(c);
    final cleanAddr = _cleanAddress(c.address);

    return Container(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () {
          Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: c.id)))
              .then((_) => _loadData());
        },
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  height: 112,
                  width: double.infinity,
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      Container(color: AppColors.inputFill),
                      _buildNetworkThumb(photoUrl),
                      Positioned(
                        top: 8,
                        left: 8,
                        child: StatusBadge(status: c.status, compact: true),
                      ),
                      Positioned(
                        top: 8,
                        right: 8,
                        child: V2TicketCodeChip(code: c.publicCode, dark: true),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(12, 10, 12, 8),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        c.title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.outfit(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.textPrimary,
                          height: 1.25,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        cleanAddr,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 11,
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 7),
                      Row(
                        children: [
                          V2DamageTypeChip(damageType: c.damageType),
                          const SizedBox(width: 6),
                          if (c.categoryName != null)
                            Expanded(
                              child: Text(
                                c.categoryName!,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 10.5,
                                  color: AppColors.textSecondary,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
              child: Container(
                height: 34,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: AppColors.primary,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  'Lihat Detail',
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildComplaintCard(ComplaintModel c) {
    final photoUrl = _thumbnailFor(c);
    final cleanAddr = _cleanAddress(c.address);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      child: InkWell(
        onTap: () {
          Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: c.id)))
              .then((_) => _loadData());
        },
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  width: 76,
                  height: 76,
                  color: AppColors.inputFill,
                  child: _buildNetworkThumb(photoUrl, iconSize: 22),
                ),
              ),
              const SizedBox(width: 13),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Flexible(
                          child: V2TicketCodeChip(code: c.publicCode),
                        ),
                        const SizedBox(width: 8),
                        StatusBadge(status: c.status, compact: true),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      c.title,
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
                    Row(
                      children: [
                        const Icon(LucideIcons.mapPin, size: 11.5, color: AppColors.textMuted),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            cleanAddr,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11.5,
                              color: AppColors.textSecondary,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        V2DamageTypeChip(damageType: c.damageType),
                        if (c.categoryName != null) ...[
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              c.categoryName!,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 11,
                                fontWeight: FontWeight.w500,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ),
                        ] else
                          const Spacer(),
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: c.hasSupported ? AppColors.primaryContainer : AppColors.cardSurface,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                LucideIcons.thumbsUp,
                                size: 11,
                                color: c.hasSupported ? AppColors.primary : AppColors.textSecondary,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                '${c.supportsCount}',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11,
                                  color: c.hasSupported ? AppColors.primary : AppColors.textBody,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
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
