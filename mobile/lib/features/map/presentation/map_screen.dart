import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/data/kolaka_utara_boundary.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/app_map_tile_layer.dart';
import '../../../shared/widgets/status_badge.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../complaints/presentation/complaint_detail_screen.dart';

class MapScreen extends StatefulWidget {
  final bool? isPetugas;
  const MapScreen({super.key, this.isPetugas});

  @override
  State<MapScreen> createState() => _MapScreenState();
}

class _MapScreenState extends State<MapScreen> {
  final MapController _mapController = MapController();
  final ApiClient _apiClient = ApiClient();
  final AuthService _authService = AuthService();

  UserModel? _currentUser;
  bool get _isPetugas => widget.isPetugas ?? (_currentUser?.isFieldUser == true);

  List<dynamic> _markersData = [];
  bool _isLoading = true;
  String _selectedFilter = 'ALL';
  Map<String, dynamic>? _selectedComplaintPreview;

  static const LatLng _initialCenter = LatLng(-3.50601, 120.88780);

  @override
  void initState() {
    super.initState();
    _loadUser();
    _fetchMapMarkers();
  }

  Future<void> _loadUser() async {
    final user = await _authService.getCurrentUser();
    if (mounted) {
      setState(() => _currentUser = user);
    }
  }

  Future<void> _fetchMapMarkers() async {
    setState(() => _isLoading = true);
    try {
      final res = await _apiClient.dio.get('/dashboard/map');
      if (res.statusCode == 200 && res.data['data'] != null && mounted) {
        setState(() {
          _markersData = res.data['data'];
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  List<dynamic> get _activeMarkers => _markersData
      .where((m) => !['REJECTED', 'CANCELLED', 'DRAFT'].contains(m['status']))
      .toList();

  int get _allEligibleCount => _activeMarkers.length;

  int get _verifCount => _activeMarkers
      .where((m) => ['SUBMITTED', 'PENDING', 'VERIFIED'].contains(m['status']))
      .length;

  int get _diprosesCount => _activeMarkers
      .where((m) => [
            'DISPATCHED',
            'IN_PROGRESS',
            'REVISION_REQUIRED',
            'WAITING_VERIFICATION',
          ].contains(m['status']))
      .length;

  int get _completedCount => _activeMarkers
      .where((m) => ['COMPLETED', 'RESOLVED', 'CLOSED'].contains(m['status']))
      .length;

  List<dynamic> get _filteredMarkers {
    final baseList = _activeMarkers;

    if (_selectedFilter == 'ALL') return baseList;
    if (_selectedFilter == 'SUBMITTED') {
      return baseList
          .where((m) => ['SUBMITTED', 'PENDING', 'VERIFIED'].contains(m['status']))
          .toList();
    }
    if (_selectedFilter == 'PROCESSING') {
      return baseList
          .where((m) => [
                'DISPATCHED',
                'IN_PROGRESS',
                'REVISION_REQUIRED',
                'WAITING_VERIFICATION',
              ].contains(m['status']))
          .toList();
    }
    if (_selectedFilter == 'COMPLETED') {
      return baseList
          .where((m) => ['COMPLETED', 'RESOLVED', 'CLOSED'].contains(m['status']))
          .toList();
    }
    return baseList.where((m) => m['status'] == _selectedFilter).toList();
  }

  void _selectComplaintAndCenter(dynamic item, double lat, double lng) {
    setState(() {
      _selectedComplaintPreview = item as Map<String, dynamic>;
    });
    _mapController.move(LatLng(lat - 0.0042, lng), 14.5);
  }

  void _zoomBy(double delta) {
    final cam = _mapController.camera;
    final nextZoom = (cam.zoom + delta).clamp(7.0, 18.0);
    _mapController.move(cam.center, nextZoom);
  }

  Future<void> _openRoute(double lat, double lng) async {
    final uri = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=$lat,$lng');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  String _cleanAddress(dynamic raw) {
    final s = (raw ?? 'Wilayah Kabupaten').toString();
    return s.replaceAll(RegExp(r'Kabupaten\s+Kolaka\s+Utara', caseSensitive: false), 'Kabupaten');
  }

  String? _previewPhotoUrl(Map<String, dynamic> item) {
    final direct = item['photo_url']?.toString() ?? item['thumbnail']?.toString();
    if (direct != null && direct.trim().isNotEmpty) {
      return AppConfig.fixMediaUrl(direct);
    }
    final photos = item['photos'];
    if (photos is List && photos.isNotEmpty) {
      final first = photos.first;
      final url = first is Map ? first['url']?.toString() : first?.toString();
      if (url != null && url.trim().isNotEmpty) {
        return AppConfig.fixMediaUrl(url);
      }
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final activeCount = _filteredMarkers.length;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            V2FloatingHeader(
              title: 'Peta Sebaran',
              actions: [
                Container(
                  margin: const EdgeInsets.only(right: 8),
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
                  decoration: BoxDecoration(
                    color: AppColors.controlFill,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '$activeCount titik',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                ),
                V2HeaderIconButton(
                  icon: LucideIcons.refreshCw,
                  tooltip: 'Muat ulang peta',
                  onTap: _fetchMapMarkers,
                ),
              ],
            ),
            Expanded(
              child: Stack(
                children: [
                  FlutterMap(
                    mapController: _mapController,
                    options: MapOptions(
                      initialCenter: _initialCenter,
                      initialZoom: 11.5,
                      minZoom: 7.0,
                      maxZoom: 18.0,
                      onTap: (_, __) {
                        if (_selectedComplaintPreview != null) {
                          setState(() => _selectedComplaintPreview = null);
                        }
                      },
                    ),
                    children: [
                      const AppMapTileLayer(),
                      PolygonLayer(
                        polygons: [
                          Polygon(
                            points: kolakaUtaraBoundary,
                            borderColor: AppColors.primary,
                            borderStrokeWidth: 2.0,
                            color: AppColors.primary.withValues(alpha: 0.05),
                          ),
                        ],
                      ),
                      PolylineLayer(
                        polylines: _filteredMarkers
                            .where((m) =>
                                (m['damage_type'] == 'major' || m['end_latitude'] != null) &&
                                m['latitude'] != null &&
                                m['longitude'] != null &&
                                m['end_latitude'] != null &&
                                m['end_longitude'] != null)
                            .map((item) {
                          final startLat = (item['latitude'] as num).toDouble();
                          final startLng = (item['longitude'] as num).toDouble();
                          final endLat = (item['end_latitude'] as num).toDouble();
                          final endLng = (item['end_longitude'] as num).toDouble();
                          final color = StatusBadge.colorFor(item['status']?.toString());

                          List<LatLng> points = [];
                          if (item['route_coordinates'] != null &&
                              item['route_coordinates'] is List &&
                              (item['route_coordinates'] as List).isNotEmpty) {
                            try {
                              points = (item['route_coordinates'] as List).map((coord) {
                                final list = coord as List;
                                return LatLng((list[0] as num).toDouble(), (list[1] as num).toDouble());
                              }).toList();
                            } catch (_) {}
                          }
                          if (points.isEmpty) {
                            points = [LatLng(startLat, startLng), LatLng(endLat, endLng)];
                          }

                          return Polyline(
                            points: points,
                            strokeWidth: 4.5,
                            color: color,
                            borderColor: Colors.white,
                            borderStrokeWidth: 1.5,
                          );
                        }).toList(),
                      ),
                      MarkerLayer(
                        markers: [
                          ..._filteredMarkers.map((item) {
                            final lat = (item['latitude'] as num?)?.toDouble() ?? -3.50601;
                            final lng = (item['longitude'] as num?)?.toDouble() ?? 120.88780;
                            final status = item['status']?.toString();
                            final color = StatusBadge.colorFor(status);
                            final iconData = StatusBadge.iconFor(status);
                            final isSelected = _selectedComplaintPreview != null &&
                                _selectedComplaintPreview!['id'] == item['id'];

                            return Marker(
                              point: LatLng(lat, lng),
                              width: isSelected ? 36 : 30,
                              height: isSelected ? 36 : 30,
                              child: GestureDetector(
                                onTap: () => _selectComplaintAndCenter(item, lat, lng),
                                child: AnimatedContainer(
                                  duration: const Duration(milliseconds: 180),
                                  decoration: BoxDecoration(
                                    color: color,
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: Colors.white,
                                      width: isSelected ? 3.2 : 2.4,
                                    ),
                                    boxShadow: const [
                                      BoxShadow(
                                        color: Color(0x4A061B44),
                                        blurRadius: 10,
                                        offset: Offset(0, 3),
                                      ),
                                    ],
                                  ),
                                  child: Center(
                                    child: Icon(
                                      iconData,
                                      color: Colors.white,
                                      size: isSelected ? 15 : 13,
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }),
                          ..._filteredMarkers
                              .where((m) =>
                                  (m['damage_type'] == 'major' || m['end_latitude'] != null) &&
                                  m['end_latitude'] != null &&
                                  m['end_longitude'] != null)
                              .map((item) {
                            final endLat = (item['end_latitude'] as num).toDouble();
                            final endLng = (item['end_longitude'] as num).toDouble();
                            final color = StatusBadge.colorFor(item['status']?.toString());

                            return Marker(
                              point: LatLng(endLat, endLng),
                              width: 22,
                              height: 22,
                              child: GestureDetector(
                                onTap: () => _selectComplaintAndCenter(item, endLat, endLng),
                                child: Container(
                                  width: 20,
                                  height: 20,
                                  decoration: BoxDecoration(
                                    color: color,
                                    shape: BoxShape.circle,
                                    border: Border.all(color: Colors.white, width: 2),
                                    boxShadow: const [
                                      BoxShadow(
                                        color: Color(0x45061B44),
                                        blurRadius: 6,
                                        offset: Offset(0, 2),
                                      ),
                                    ],
                                  ),
                                  child: const Icon(LucideIcons.flag, size: 10, color: Colors.white),
                                ),
                              ),
                            );
                          }),
                        ],
                      ),
                    ],
                  ),

                  // 1. Unified Top Status Filter & Legend Strip (Terintegrasi, Tanpa Legend Ganda di Bawah)
                  Positioned(
                    top: 12,
                    left: 0,
                    right: 0,
                    child: SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      child: Row(
                        children: [
                          _buildMapFilterPill('Semua', _allEligibleCount, 'ALL', AppColors.primary, showDot: false),
                          _buildMapFilterPill('Terverifikasi', _verifCount, 'SUBMITTED', AppColors.statusSubmitted),
                          _buildMapFilterPill('Diproses', _diprosesCount, 'PROCESSING', AppColors.statusInProgress),
                          _buildMapFilterPill('Selesai', _completedCount, 'COMPLETED', AppColors.statusCompleted),
                        ],
                      ),
                    ),
                  ),

                  // 2. Clean Floating Map Controls (Zoom +/- & Recenter di Sisi Kanan)
                  Positioned(
                    right: 14,
                    bottom: _selectedComplaintPreview != null ? 296 : 108,
                    child: Column(
                      children: [
                        Container(
                          decoration: BoxDecoration(
                            color: AppColors.surface,
                            borderRadius: BorderRadius.circular(999),
                            boxShadow: AppColors.navShadow,
                          ),
                          child: Column(
                            children: [
                              InkWell(
                                onTap: () => _zoomBy(1.0),
                                borderRadius: const BorderRadius.vertical(top: Radius.circular(999)),
                                child: const SizedBox(
                                  width: 40,
                                  height: 40,
                                  child: Icon(LucideIcons.plus, size: 17, color: AppColors.textPrimary),
                                ),
                              ),
                              Container(width: 22, height: 1, color: AppColors.divider),
                              InkWell(
                                onTap: () => _zoomBy(-1.0),
                                borderRadius: const BorderRadius.vertical(bottom: Radius.circular(999)),
                                child: const SizedBox(
                                  width: 40,
                                  height: 40,
                                  child: Icon(LucideIcons.minus, size: 17, color: AppColors.textPrimary),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 10),
                        InkWell(
                          onTap: () => _mapController.move(_initialCenter, 11.8),
                          borderRadius: BorderRadius.circular(999),
                          child: Container(
                            width: 40,
                            height: 40,
                            decoration: const BoxDecoration(
                              color: AppColors.surface,
                              shape: BoxShape.circle,
                              boxShadow: AppColors.navShadow,
                            ),
                            child: const Icon(LucideIcons.locateFixed, size: 18, color: AppColors.primary),
                          ),
                        ),
                      ],
                    ),
                  ),

                  // 3. Smooth Animated Bottom Preview Card (1:1 Web Popup + Foto + Rute untuk Personil)
                  Positioned(
                    bottom: 98,
                    left: 14,
                    right: 14,
                    child: AnimatedSwitcher(
                      duration: const Duration(milliseconds: 220),
                      switchInCurve: Curves.easeOutCubic,
                      switchOutCurve: Curves.easeInCubic,
                      transitionBuilder: (child, anim) => FadeTransition(
                        opacity: anim,
                        child: SlideTransition(
                          position: Tween<Offset>(
                            begin: const Offset(0, 0.12),
                            end: Offset.zero,
                          ).animate(anim),
                          child: child,
                        ),
                      ),
                      child: _selectedComplaintPreview == null
                          ? const SizedBox.shrink()
                          : _buildPreviewCard(_selectedComplaintPreview!),
                    ),
                  ),

                  if (_isLoading)
                    Positioned(
                      top: 64,
                      left: 0,
                      right: 0,
                      child: Center(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                          decoration: BoxDecoration(
                            color: AppColors.surface,
                            borderRadius: BorderRadius.circular(999),
                            boxShadow: AppColors.subtleShadow,
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const SizedBox(
                                width: 14,
                                height: 14,
                                child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                              ),
                              const SizedBox(width: 8),
                              Text(
                                'Memuat sebaran peta...',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.textBody,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMapFilterPill(
    String label,
    int count,
    String value,
    Color color, {
    bool showDot = true,
  }) {
    final isSelected = _selectedFilter == value;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: GestureDetector(
        onTap: () => setState(() {
          _selectedFilter = value;
          _selectedComplaintPreview = null;
        }),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 170),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 8),
          decoration: BoxDecoration(
            color: isSelected ? color : AppColors.surface.withValues(alpha: 0.96),
            borderRadius: BorderRadius.circular(999),
            boxShadow: isSelected ? null : AppColors.subtleShadow,
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (showDot) ...[
                Container(
                  width: 7.5,
                  height: 7.5,
                  decoration: BoxDecoration(
                    color: isSelected ? Colors.white : color,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 6),
              ],
              Text(
                '$label ($count)',
                style: GoogleFonts.plusJakartaSans(
                  color: isSelected ? Colors.white : AppColors.textPrimary,
                  fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                  fontSize: 11.5,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPreviewCard(Map<String, dynamic> item) {
    final photoUrl = _previewPhotoUrl(item);
    final lat = (item['latitude'] as num?)?.toDouble() ?? _initialCenter.latitude;
    final lng = (item['longitude'] as num?)?.toDouble() ?? _initialCenter.longitude;

    return Container(
      key: ValueKey('preview_${item['id']}'),
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.navShadow,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (photoUrl != null) ...[
                ClipRRect(
                  borderRadius: BorderRadius.circular(13),
                  child: Container(
                    width: 64,
                    height: 64,
                    color: AppColors.inputFill,
                    child: Image.network(
                      photoUrl,
                      fit: BoxFit.cover,
                      cacheWidth: 200,
                      gaplessPlayback: true,
                      filterQuality: FilterQuality.low,
                      errorBuilder: (_, __, ___) => const Icon(
                        LucideIcons.image,
                        size: 20,
                        color: AppColors.textMuted,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
              ],
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        StatusBadge(
                          status: (item['status'] ?? '').toString(),
                          uppercase: true,
                          compact: true,
                        ),
                        const SizedBox(width: 6),
                        Flexible(
                          child: V2TicketCodeChip(
                            code: (item['public_code'] ?? 'ADUAN').toString(),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      (item['title'] ?? 'Laporan Kerusakan').toString(),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.outfit(
                        fontWeight: FontWeight.w700,
                        fontSize: 15,
                        color: AppColors.textPrimary,
                        height: 1.22,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        const Icon(LucideIcons.mapPin, size: 11.5, color: AppColors.textMuted),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            _cleanAddress(item['address'] ?? item['category_name']),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11.5,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              InkWell(
                onTap: () => setState(() => _selectedComplaintPreview = null),
                borderRadius: BorderRadius.circular(999),
                child: Container(
                  width: 28,
                  height: 28,
                  decoration: const BoxDecoration(
                    color: AppColors.textBody,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(LucideIcons.x, size: 14, color: Colors.white),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              if (_isPetugas) ...[
                Expanded(
                  child: SizedBox(
                    height: 40,
                    child: TextButton.icon(
                      onPressed: () => _openRoute(lat, lng),
                      icon: const Icon(LucideIcons.navigation, size: 14),
                      label: Text(
                        'Rute Maps',
                        style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 12.5),
                      ),
                      style: TextButton.styleFrom(
                        backgroundColor: AppColors.controlFill,
                        foregroundColor: AppColors.primary,
                        shape: const StadiumBorder(),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
              ],
              Expanded(
                child: SizedBox(
                  height: 40,
                  child: ElevatedButton(
                    onPressed: () {
                      final id = item['id'];
                      Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: id)),
                      );
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: const StadiumBorder(),
                    ),
                    child: Text(
                      'Lihat Detail',
                      style: GoogleFonts.plusJakartaSans(
                        fontWeight: FontWeight.w700,
                        fontSize: 12.5,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
