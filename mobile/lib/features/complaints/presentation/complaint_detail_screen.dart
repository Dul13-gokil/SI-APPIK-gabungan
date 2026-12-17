import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/models/complaint_model.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/skeleton_loading.dart';
import '../../../shared/widgets/status_badge.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';

class ComplaintDetailScreen extends StatefulWidget {
  final int complaintId;

  const ComplaintDetailScreen({super.key, required this.complaintId});

  @override
  State<ComplaintDetailScreen> createState() => _ComplaintDetailScreenState();
}

class _ComplaintDetailScreenState extends State<ComplaintDetailScreen> {
  final _apiClient = ApiClient();
  final _authService = AuthService();
  final PageController _photoPageController = PageController();
  final PageController _completionPageController = PageController();
  final TextEditingController _ratingCommentCtrl = TextEditingController();

  UserModel? _currentUser;
  ComplaintModel? _complaint;
  bool _isLoading = true;
  String? _errorMessage;
  bool _isSupporting = false;
  int _selectedRating = 0;
  bool _isSubmittingRating = false;
  int _currentPhotoIndex = 0;
  int _currentCompletionIndex = 0;
  bool _showingAfterPhoto = false;
  Timer? _autoSyncTimer;

  @override
  void initState() {
    super.initState();
    _loadUserAndDetail();
    _autoSyncTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (!mounted) return;
      _fetchDetail(silent: true);
    });
  }

  @override
  void dispose() {
    _autoSyncTimer?.cancel();
    _photoPageController.dispose();
    _completionPageController.dispose();
    _ratingCommentCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadUserAndDetail() async {
    final user = await _authService.getCurrentUser();
    if (mounted) setState(() => _currentUser = user);
    await _fetchDetail();
  }

  Future<void> _fetchDetail({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final response = await _apiClient.dio.get('/complaints/${widget.complaintId}');
      if (response.statusCode == 200 && response.data['data'] != null && mounted) {
        setState(() {
          _complaint = ComplaintModel.fromJson(response.data['data']);
          _isLoading = false;
        });
      }
    } catch (e) {
      if (!silent && mounted) {
        setState(() {
          _errorMessage = 'Gagal memuat detail aduan: $e';
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _handleToggleSupport() async {
    if (_complaint == null || _isSupporting) return;
    setState(() => _isSupporting = true);
    try {
      final response = await _apiClient.dio.post('/complaints/${_complaint!.id}/supports');
      if (response.statusCode == 200 && response.data['data'] != null) {
        final supported = response.data['data']['supported'] ?? false;
        final count = response.data['data']['supports_count'] ?? _complaint!.supportsCount;
        setState(() {
          _complaint = _complaint!.copyWith(
            supportsCount: count,
            hasSupported: supported,
          );
        });
        if (mounted) {
          showV2Toast(
            context,
            message: supported ? 'Dukungan berhasil ditambahkan' : 'Dukungan dibatalkan',
            type: supported ? V2ToastType.success : V2ToastType.info,
            duration: const Duration(seconds: 2),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        showV2Toast(
          context,
          message: 'Gagal memberikan dukungan: $e',
          type: V2ToastType.error,
        );
      }
    } finally {
      if (mounted) setState(() => _isSupporting = false);
    }
  }

  Future<void> _openWhatsApp(String? phone, {String? defaultMessage}) async {
    if (phone == null || phone.trim().isEmpty) return;
    String clean = phone.replaceAll(RegExp(r'[^0-9]'), '');
    if (clean.startsWith('0')) {
      clean = '62${clean.substring(1)}';
    } else if (clean.startsWith('8')) {
      clean = '62$clean';
    }
    final text = defaultMessage != null ? Uri.encodeComponent(defaultMessage) : '';
    final uri = Uri.parse('https://wa.me/$clean${text.isNotEmpty ? '?text=$text' : ''}');
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      } else {
        await launchUrl(uri);
      }
    } catch (_) {
      if (mounted) _copyToClipboard(phone, 'Nomor telepon');
    }
  }

  Future<void> _callPhone(String? phone) async {
    if (phone == null || phone.trim().isEmpty) return;
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    final uri = Uri.parse('tel:$cleanPhone');
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri);
      } else {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      }
    } catch (_) {
      if (mounted) _copyToClipboard(phone, 'Nomor telepon');
    }
  }

  void _copyToClipboard(String text, String label) {
    Clipboard.setData(ClipboardData(text: text));
    showV2Toast(
      context,
      message: '$label disalin',
      type: V2ToastType.success,
      duration: const Duration(seconds: 2),
    );
  }

  Future<void> _confirmCancelComplaint() async {
    final reasonCtrl = TextEditingController();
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
              child: const Icon(LucideIcons.xCircle, color: AppColors.statusRejected, size: 18),
            ),
            const SizedBox(width: 10),
            Text(
              'Batalkan Laporan',
              style: GoogleFonts.outfit(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Laporan yang dibatalkan tidak akan diproses oleh dinas dan tercatat pada riwayat "Dibatalkan".',
              style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textSecondary, height: 1.5),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: reasonCtrl,
              maxLines: 2,
              style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary),
              decoration: InputDecoration(
                hintText: 'Alasan pembatalan (opsional)...',
                hintStyle: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textMuted),
                filled: true,
                fillColor: AppColors.inputFill,
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
                ),
              ),
            ),
          ],
        ),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        actions: [
          Row(
            children: [
              Expanded(
                child: TextButton(
                  onPressed: () => Navigator.pop(ctx, false),
                  style: TextButton.styleFrom(
                    backgroundColor: AppColors.inputFill,
                    foregroundColor: AppColors.textBody,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: const StadiumBorder(),
                  ),
                  child: Text('Kembali', style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w600)),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton(
                  onPressed: () => Navigator.pop(ctx, true),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.statusRejected,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: const StadiumBorder(),
                  ),
                  child: Text('Batalkan', style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ),
    );

    final reasonText = reasonCtrl.text.trim();
    reasonCtrl.dispose();
    if (confirm != true) return;

    setState(() => _isLoading = true);
    try {
      final res = await _apiClient.dio.post(
        '/complaints/${widget.complaintId}/cancel',
        data: {if (reasonText.isNotEmpty) 'reason': reasonText},
      );
      if (res.statusCode == 200 && mounted) {
        final rootCtx = Navigator.of(context, rootNavigator: true).context;
        Navigator.pop(context, true);
        if (rootCtx.mounted) {
          showV2Toast(rootCtx, message: 'Laporan berhasil dibatalkan.', type: V2ToastType.success);
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
        showV2Toast(context, message: 'Gagal membatalkan laporan: $e', type: V2ToastType.error);
      }
    }
  }

  void _showPhotoDialog(BuildContext context, String imageUrl, String title) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.transparent,
        insetPadding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    title,
                    style: GoogleFonts.outfit(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 15),
                  ),
                ),
                InkWell(
                  onTap: () => Navigator.of(ctx).pop(),
                  borderRadius: BorderRadius.circular(999),
                  child: Container(
                    width: 34,
                    height: 34,
                    decoration: BoxDecoration(
                      color: AppColors.navy.withValues(alpha: 0.85),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(LucideIcons.x, color: Colors.white, size: 17),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            ClipRRect(
              borderRadius: BorderRadius.circular(18),
              child: Image.network(
                imageUrl,
                fit: BoxFit.contain,
                cacheWidth: 1280,
                gaplessPlayback: true,
                filterQuality: FilterQuality.medium,
                loadingBuilder: (c, child, progress) {
                  if (progress == null) return child;
                  return Container(
                    height: 250,
                    color: Colors.black26,
                    child: const Center(child: CircularProgressIndicator(color: Colors.white)),
                  );
                },
                errorBuilder: (_, __, ___) => Container(
                  height: 200,
                  color: Colors.black45,
                  child: const Center(child: Icon(LucideIcons.imageOff, color: Colors.white, size: 40)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  bool get _canCancel {
    if (_currentUser == null || _complaint == null) return false;
    if (_complaint!.status != 'SUBMITTED') return false;
    return _complaint!.userId != null && _complaint!.userId == _currentUser!.id;
  }

  String _cleanAddress(String raw) {
    return raw.replaceAll(RegExp(r'Kabupaten\s+Kolaka\s+Utara', caseSensitive: false), 'Kabupaten');
  }

  String _maskPhoneNumber(String phone) {
    final clean = phone.replaceAll(RegExp(r'[^0-9]'), '');
    if (clean.length <= 3) return clean;
    return '••••••${clean.substring(clean.length - 3)}';
  }

  List<String> _visibleCompletionPhotos(ComplaintModel c) {
    final isFieldStaff = _currentUser?.isFieldUser == true;
    final isFinished = c.status == 'COMPLETED' || c.status == 'CLOSED';
    if (isFieldStaff) return c.completionPhotos.reversed.toList();
    if (isFinished && c.completionPhotos.isNotEmpty) return [c.completionPhotos.last];
    return const [];
  }

  Future<void> _submitRating() async {
    if (_selectedRating < 1 || _selectedRating > 5) {
      showV2Toast(context, message: 'Pilih 1 hingga 5 bintang terlebih dahulu.', type: V2ToastType.warning);
      return;
    }
    setState(() => _isSubmittingRating = true);
    try {
      final res = await _apiClient.dio.post(
        '/complaints/${widget.complaintId}/rating',
        data: {
          'rating': _selectedRating,
          if (_ratingCommentCtrl.text.trim().isNotEmpty) 'comment': _ratingCommentCtrl.text.trim(),
        },
      );
      if (res.statusCode == 200 && mounted) {
        setState(() {
          _complaint = _complaint!.copyWith(
            ratingScore: _selectedRating,
            ratingComment: _ratingCommentCtrl.text.trim().isNotEmpty ? _ratingCommentCtrl.text.trim() : null,
          );
          _isSubmittingRating = false;
        });
        showV2Toast(context, message: 'Terima kasih! Penilaian Anda telah disimpan.', type: V2ToastType.success);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isSubmittingRating = false);
        showV2Toast(context, message: 'Gagal menyimpan penilaian: $e', type: V2ToastType.error);
      }
    }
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
              title: 'Detail Laporan',
              onBack: () => Navigator.of(context).pop(),
              actions: [
                if (_canCancel)
                  Tooltip(
                    message: 'Batalkan Laporan',
                    child: InkWell(
                      onTap: _confirmCancelComplaint,
                      borderRadius: BorderRadius.circular(999),
                      child: Container(
                        width: 38,
                        height: 38,
                        decoration: const BoxDecoration(
                          color: AppColors.errorTint,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(LucideIcons.xCircle, color: AppColors.statusRejected, size: 18),
                      ),
                    ),
                  ),
              ],
            ),
            Expanded(
              child: _isLoading
                  ? const ComplaintDetailSkeleton()
                  : _errorMessage != null
                      ? Center(
                          child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Container(
                              padding: const EdgeInsets.all(24),
                              decoration: BoxDecoration(
                                color: AppColors.surface,
                                borderRadius: BorderRadius.circular(18),
                                boxShadow: AppColors.cardShadow,
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(LucideIcons.alertTriangle, size: 40, color: AppColors.statusRejected),
                                  const SizedBox(height: 12),
                                  Text(
                                    _errorMessage!,
                                    textAlign: TextAlign.center,
                                    style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textBody),
                                  ),
                                  const SizedBox(height: 16),
                                  ElevatedButton(
                                    onPressed: _fetchDetail,
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: AppColors.primary,
                                      foregroundColor: Colors.white,
                                      shape: const StadiumBorder(),
                                    ),
                                    child: Text('Coba Lagi', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        )
                      : _buildEssentialContent(),
            ),
          ],
        ),
      ),
    );
  }

  /// Tata Letak Detail Ringkas 1:1 Modal Web (Inti Saja: Header, Foto, Info Inti, 4-Step Progress, Deskripsi, Aksi)
  Widget _buildEssentialContent() {
    final c = _complaint!;
    final dateText = DateFormat('d MMM yyyy', 'id_ID').format(c.createdAt);
    final typeLabel = (c.damageType ?? 'minor').toLowerCase() == 'major' ? 'Ruas' : 'Titik';
    final canCitizenSupport = _currentUser != null &&
        const {'CITIZEN', 'WARGA', 'USER'}.contains(_currentUser!.role.toUpperCase()) &&
        !const {'COMPLETED', 'CLOSED', 'CANCELLED', 'REJECTED'}.contains(c.status.toUpperCase());

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 36),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SiAppikEntrance(
            onceKey: 'detail_main_${widget.complaintId}',
            delayMs: 20,
            child: Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(22),
                boxShadow: AppColors.cardShadow,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 1. Header Ringkas (Status, Kode Tiket, Judul, Meta)
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      StatusBadge(status: c.status),
                      GestureDetector(
                        onTap: () => _copyToClipboard(c.publicCode, 'Kode laporan'),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            V2TicketCodeChip(code: c.publicCode),
                            const SizedBox(width: 4),
                            const Icon(LucideIcons.copy, size: 12, color: AppColors.textMuted),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    c.title,
                    style: GoogleFonts.outfit(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                      height: 1.24,
                      letterSpacing: -0.25,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '${c.categoryName ?? 'Infrastruktur'} · $typeLabel · $dateText',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12.5,
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 16),

                  // 2. Stage Foto Adaptif (Kondisi Awal / Hasil Perbaikan)
                  _buildSmartPhotoStage(c),
                  const SizedBox(height: 16),

                  // 3. Strip Info Inti (Lokasi, Unit Penanganan, Pelapor) — 1:1 Web
                  _buildEssentialInfoStrip(c),

                  // Strip Ruas Panjang (hanya tampil jika tipe major / ruas)
                  if (c.damageType == 'major' || c.roadLength != null) ...[
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                      decoration: BoxDecoration(
                        color: AppColors.primaryContainer,
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Row(
                        children: [
                          const Icon(LucideIcons.route, size: 15, color: AppColors.primary),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Panjang: ${c.roadLength ?? "-"}${c.roadCondition != null && c.roadCondition!.isNotEmpty ? " · ${c.roadCondition}" : ""}',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],

                  const SizedBox(height: 18),

                  // 4. Progress Bar 4 Tahap Bersih (1:1 Modal Web)
                  _buildFourStepProgress(c),
                  const SizedBox(height: 18),

                  // 5. Deskripsi Kerusakan
                  Text(
                    'Deskripsi Kerusakan',
                    style: GoogleFonts.outfit(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppColors.cardSurface,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Text(
                      c.description,
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 13,
                        color: AppColors.textBody,
                        height: 1.55,
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),

                  // 6. Baris Aksi Inti (Buka di Peta + Dukung Aduan)
                  Row(
                    children: [
                      Expanded(
                        child: SizedBox(
                          height: 44,
                          child: ElevatedButton.icon(
                            onPressed: () async {
                              final uri = Uri.parse(
                                'https://www.google.com/maps/search/?api=1&query=${c.latitude},${c.longitude}',
                              );
                              if (await canLaunchUrl(uri)) {
                                await launchUrl(uri, mode: LaunchMode.externalApplication);
                              }
                            },
                            icon: const Icon(LucideIcons.map, size: 15),
                            label: Text(
                              'Buka di Peta',
                              style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppColors.primary,
                              foregroundColor: Colors.white,
                              elevation: 0,
                              shape: const StadiumBorder(),
                            ),
                          ),
                        ),
                      ),
                      if (canCitizenSupport) ...[
                        const SizedBox(width: 10),
                        Expanded(
                          child: SizedBox(
                            height: 44,
                            child: ElevatedButton.icon(
                              onPressed: _isSupporting ? null : _handleToggleSupport,
                              icon: Icon(
                                LucideIcons.thumbsUp,
                                size: 15,
                                color: c.hasSupported ? Colors.white : AppColors.primary,
                              ),
                              label: Text(
                                c.hasSupported ? 'Didukung (${c.supportsCount})' : 'Dukung (${c.supportsCount})',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w700,
                                  color: c.hasSupported ? Colors.white : AppColors.primary,
                                ),
                              ),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: c.hasSupported ? AppColors.navy : AppColors.primaryContainer,
                                elevation: 0,
                                shape: const StadiumBorder(),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
          ),

          // Kartu Penilaian Kepuasan Warga (hanya muncul bila tuntas & pelapor/sudah dinilai)
          if (c.status == 'COMPLETED' || c.status == 'CLOSED') ...[
            const SizedBox(height: 14),
            SiAppikEntrance(
              onceKey: 'detail_rating_${widget.complaintId}',
              delayMs: 80,
              child: _buildCitizenRatingCard(c),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSmartPhotoStage(ComplaintModel c) {
    final beforeList = c.photos;
    final afterList = _visibleCompletionPhotos(c);
    final hasAfter = afterList.isNotEmpty;
    final activeList = (_showingAfterPhoto && hasAfter) ? afterList : beforeList;
    final activeIdx = (_showingAfterPhoto && hasAfter) ? _currentCompletionIndex : _currentPhotoIndex;
    final activeCtrl = (_showingAfterPhoto && hasAfter) ? _completionPageController : _photoPageController;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (hasAfter) ...[
          Container(
            padding: const EdgeInsets.all(3.5),
            margin: const EdgeInsets.only(bottom: 10),
            decoration: BoxDecoration(
              color: AppColors.inputFill,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Row(
              children: [
                Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => _showingAfterPhoto = false),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 160),
                      padding: const EdgeInsets.symmetric(vertical: 7.5),
                      decoration: BoxDecoration(
                        color: !_showingAfterPhoto ? AppColors.surface : Colors.transparent,
                        borderRadius: BorderRadius.circular(999),
                        boxShadow: !_showingAfterPhoto ? AppColors.subtleShadow : null,
                      ),
                      child: Center(
                        child: Text(
                          'Kondisi Awal',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 12,
                            fontWeight: !_showingAfterPhoto ? FontWeight.w700 : FontWeight.w600,
                            color: !_showingAfterPhoto ? AppColors.textPrimary : AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => _showingAfterPhoto = true),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 160),
                      padding: const EdgeInsets.symmetric(vertical: 7.5),
                      decoration: BoxDecoration(
                        color: _showingAfterPhoto ? AppColors.statusCompleted : Colors.transparent,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Center(
                        child: Text(
                          'Hasil Perbaikan',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _showingAfterPhoto ? Colors.white : AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
        if (activeList.isEmpty)
          Container(
            height: 140,
            decoration: BoxDecoration(
              color: AppColors.cardSurface,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(LucideIcons.image, size: 28, color: AppColors.textMuted),
                  const SizedBox(height: 6),
                  Text(
                    'Tidak ada foto terlampir',
                    style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary),
                  ),
                ],
              ),
            ),
          )
        else
          Stack(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: SizedBox(
                  height: 220,
                  child: PageView.builder(
                    controller: activeCtrl,
                    itemCount: activeList.length,
                    onPageChanged: (idx) => setState(() {
                      if (_showingAfterPhoto && hasAfter) {
                        _currentCompletionIndex = idx;
                      } else {
                        _currentPhotoIndex = idx;
                      }
                    }),
                    itemBuilder: (context, index) {
                      final url = AppConfig.fixMediaUrl(activeList[index]);
                      final label = (_showingAfterPhoto && hasAfter) ? 'Hasil Perbaikan' : 'Kondisi Awal';
                      return GestureDetector(
                        onTap: () => _showPhotoDialog(context, url, '$label (${index + 1}/${activeList.length})'),
                        child: Image.network(
                          url,
                          fit: BoxFit.cover,
                          width: double.infinity,
                          cacheWidth: 960,
                          gaplessPlayback: true,
                          filterQuality: FilterQuality.low,
                          loadingBuilder: (ctx, child, progress) {
                            if (progress == null) return child;
                            return Container(
                              color: AppColors.inputFill,
                              child: const Center(child: CircularProgressIndicator(strokeWidth: 2)),
                            );
                          },
                          errorBuilder: (_, __, ___) => Container(
                            color: AppColors.inputFill,
                            child: const Center(
                              child: Icon(LucideIcons.imageOff, color: AppColors.textMuted, size: 30),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ),
              Positioned(
                bottom: 10,
                left: 10,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: (_showingAfterPhoto && hasAfter)
                        ? AppColors.statusCompleted.withValues(alpha: 0.92)
                        : AppColors.navy.withValues(alpha: 0.84),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    (_showingAfterPhoto && hasAfter) ? 'Hasil Perbaikan' : 'Kondisi Awal',
                    style: GoogleFonts.plusJakartaSans(
                      color: Colors.white,
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
              if (activeList.length > 1)
                Positioned(
                  bottom: 10,
                  right: 10,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                    decoration: BoxDecoration(
                      color: AppColors.navy.withValues(alpha: 0.84),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${(activeIdx + 1).clamp(1, activeList.length)} / ${activeList.length}',
                      style: GoogleFonts.plusJakartaSans(
                        color: Colors.white,
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
            ],
          ),
        if (!hasAfter && c.status == 'WAITING_VERIFICATION') ...[
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: AppColors.warningTint,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                const Icon(LucideIcons.clock3, size: 15, color: AppColors.statusInProgress),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Perbaikan fisik selesai dikerjakan dan sedang dalam validasi mutu.',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 11.5,
                      color: AppColors.textBody,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }

  /// Strip Info Inti (Lokasi, Unit Penanganan, Pelapor) — 1:1 Web `complaint_detail_modal.blade.php`
  Widget _buildEssentialInfoStrip(ComplaintModel c) {
    final phone = c.reporterPhone;
    final hasPhone = phone != null && phone.trim().isNotEmpty;
    final isOfficer = _currentUser != null && _currentUser!.role == 'PETUGAS';
    final isReporterSelf = _currentUser != null && c.userId != null && _currentUser!.id == c.userId;
    final canSeeFullPhone = isOfficer || isReporterSelf;

    final hasUnit = c.teamName != null || c.teamLeaderName != null || c.assigneeName != null;
    final unitTitle = c.teamName ?? (hasUnit ? 'Regu Lapangan PUPR' : 'Menunggu Penugasan Regu');
    final leaderName = c.teamLeaderName ?? c.assigneeName;
    final leaderPhone = c.teamLeaderPhone ?? c.effectiveAssigneePhone;
    final showSla = !const {'SUBMITTED', 'VERIFIED', 'REJECTED', 'CANCELLED'}.contains(c.status.toUpperCase()) &&
        c.deadlineHuman != null;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.cardSurface,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          // Lokasi Kerusakan
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _infoIcon(LucideIcons.mapPin),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Lokasi Kerusakan',
                      style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary, fontWeight: FontWeight.w500),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      _cleanAddress(c.address),
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                        height: 1.38,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 11),
            child: Divider(height: 1, color: AppColors.border),
          ),

          // Unit Penanganan
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _infoIcon(LucideIcons.users),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Unit Penanganan',
                          style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary, fontWeight: FontWeight.w500),
                        ),
                        if (showSla)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            decoration: BoxDecoration(
                              color: AppColors.surface,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              'SLA: ${c.deadlineHuman}',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                color: AppColors.primary,
                              ),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '$unitTitle · Dinas PUPR',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    if (leaderName != null && leaderName.trim().isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          Text(
                            'Koordinator: $leaderName',
                            style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary, fontWeight: FontWeight.w500),
                          ),
                          if (leaderPhone != null && leaderPhone.trim().isNotEmpty)
                            InkWell(
                              onTap: () => _callPhone(leaderPhone),
                              borderRadius: BorderRadius.circular(999),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: AppColors.surface,
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(LucideIcons.phoneCall, size: 10.5, color: AppColors.primary),
                                    const SizedBox(width: 4),
                                    Text(
                                      leaderPhone,
                                      style: GoogleFonts.plusJakartaSans(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.primary,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 11),
            child: Divider(height: 1, color: AppColors.border),
          ),

          // Warga Pelapor
          Row(
            children: [
              _infoIcon(LucideIcons.user),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Warga Pelapor',
                      style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary, fontWeight: FontWeight.w500),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      c.reporterName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                  ],
                ),
              ),
              if (hasPhone && !c.isAnonymous) ...[
                const SizedBox(width: 8),
                if (canSeeFullPhone)
                  InkWell(
                    onTap: () => _openWhatsApp(
                      phone,
                      defaultMessage: 'Halo, terkait pengaduan #${c.publicCode}.',
                    ),
                    borderRadius: BorderRadius.circular(999),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: AppColors.successTint,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(LucideIcons.messageSquare, size: 11, color: AppColors.statusCompleted),
                          const SizedBox(width: 4),
                          Text(
                            phone,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: AppColors.statusCompleted,
                            ),
                          ),
                        ],
                      ),
                    ),
                  )
                else
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(LucideIcons.lock, size: 10.5, color: AppColors.textMuted),
                        const SizedBox(width: 4),
                        Text(
                          _maskPhoneNumber(phone),
                          style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  Widget _infoIcon(IconData icon) {
    return Container(
      width: 32,
      height: 32,
      decoration: const BoxDecoration(
        color: AppColors.primaryContainer,
        shape: BoxShape.circle,
      ),
      child: Icon(icon, size: 15, color: AppColors.primary),
    );
  }

  /// 4-Step Visual Progress Bar (1:1 Web `complaint_detail_modal.blade.php`)
  Widget _buildFourStepProgress(ComplaintModel c) {
    final s = c.status.toUpperCase();
    if (s == 'REJECTED' || s == 'CANCELLED') {
      final isRejected = s == 'REJECTED';
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
        decoration: BoxDecoration(
          color: isRejected ? AppColors.errorTint : AppColors.inputFill,
          borderRadius: BorderRadius.circular(14),
        ),
        child: Row(
          children: [
            Icon(
              LucideIcons.xCircle,
              size: 16,
              color: isRejected ? AppColors.statusRejected : AppColors.statusCancelled,
            ),
            const SizedBox(width: 9),
            Expanded(
              child: Text(
                isRejected
                    ? 'Laporan ini berstatus Ditolak dan tidak dilanjutkan ke penanganan.'
                    : 'Laporan ini dibatalkan oleh pelapor.',
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: isRejected ? AppColors.statusRejected : AppColors.textBody,
                ),
              ),
            ),
          ],
        ),
      );
    }

    int activeStep = 1;
    String hint = 'Terverifikasi';
    if (s == 'DISPATCHED') {
      activeStep = 2;
      hint = 'Ditugaskan ke regu';
    } else if (s == 'IN_PROGRESS' || s == 'WAITING_VERIFICATION' || s == 'REVISION_REQUIRED') {
      activeStep = 3;
      hint = s == 'WAITING_VERIFICATION' ? 'Validasi hasil' : 'Sedang dikerjakan';
    } else if (s == 'COMPLETED' || s == 'CLOSED') {
      activeStep = 4;
      hint = 'Tuntas tervalidasi';
    }

    final fillFraction = (activeStep - 1) / 3.0;
    const steps = [
      ('Diterima', 'Tercatat'),
      ('Ditugaskan', 'Operator'),
      ('Diproses', 'Lapangan'),
      ('Selesai', 'Tervalidasi'),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              'Tahap Penanganan',
              style: GoogleFonts.outfit(fontSize: 13.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
            ),
            Text(
              hint,
              style: GoogleFonts.plusJakartaSans(fontSize: 11.5, fontWeight: FontWeight.w600, color: AppColors.primary),
            ),
          ],
        ),
        const SizedBox(height: 14),
        LayoutBuilder(
          builder: (context, constraints) {
            final lineWidth = (constraints.maxWidth - 28).clamp(0.0, double.infinity);
            return Stack(
              children: [
                Positioned(
                  top: 6,
                  left: 14,
                  right: 14,
                  child: Container(
                    height: 2.5,
                    decoration: BoxDecoration(
                      color: AppColors.border,
                      borderRadius: BorderRadius.circular(999),
                    ),
                  ),
                ),
                Positioned(
                  top: 6,
                  left: 14,
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 420),
                    curve: Curves.easeOutCubic,
                    height: 2.5,
                    width: lineWidth * fillFraction,
                    decoration: BoxDecoration(
                      color: activeStep == 4 ? AppColors.statusCompleted : AppColors.primary,
                      borderRadius: BorderRadius.circular(999),
                    ),
                  ),
                ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: List.generate(steps.length, (i) {
                    final stepNo = i + 1;
                    final reached = stepNo <= activeStep;
                    final dotColor = reached
                        ? (activeStep == 4 ? AppColors.statusCompleted : AppColors.primary)
                        : AppColors.border;
                    final align = i == 0
                        ? CrossAxisAlignment.start
                        : (i == steps.length - 1 ? CrossAxisAlignment.end : CrossAxisAlignment.center);
                    return Expanded(
                      child: Column(
                        crossAxisAlignment: align,
                        children: [
                          Container(
                            width: 14,
                            height: 14,
                            decoration: BoxDecoration(
                              color: dotColor,
                              shape: BoxShape.circle,
                              border: Border.all(color: AppColors.surface, width: 2.5),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            steps[i].$1,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11,
                              fontWeight: reached ? FontWeight.w700 : FontWeight.w500,
                              color: reached ? AppColors.textPrimary : AppColors.textMuted,
                            ),
                          ),
                          Text(
                            steps[i].$2,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 9.5,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ),
              ],
            );
          },
        ),
      ],
    );
  }

  Widget _buildCitizenRatingCard(ComplaintModel c) {
    final isOwner = _currentUser != null && c.userId != null && c.userId == _currentUser!.id;
    final hasRated = c.ratingScore != null && c.ratingScore! > 0;
    if (!hasRated && !isOwner) return const SizedBox.shrink();

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: AppColors.warningTint,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(LucideIcons.star, size: 16, color: AppColors.statusSubmitted),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  hasRated ? 'Penilaian Kepuasan Warga' : 'Beri Nilai Hasil Perbaikan',
                  style: GoogleFonts.outfit(fontSize: 14.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (hasRated) ...[
            Row(
              children: [
                ...List.generate(
                  5,
                  (i) => Padding(
                    padding: const EdgeInsets.only(right: 3),
                    child: Icon(
                      Icons.star_rounded,
                      size: 21,
                      color: i < c.ratingScore! ? AppColors.statusSubmitted : AppColors.border,
                    ),
                  ),
                ),
                const SizedBox(width: 6),
                Text(
                  '${c.ratingScore} / 5',
                  style: GoogleFonts.outfit(fontSize: 14, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
                ),
              ],
            ),
            if (c.ratingComment != null && c.ratingComment!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                '"${c.ratingComment}"',
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 12.5,
                  color: AppColors.textBody,
                  fontStyle: FontStyle.italic,
                ),
              ),
            ],
          ] else ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(5, (i) {
                final star = i + 1;
                return IconButton(
                  onPressed: () => setState(() => _selectedRating = star),
                  icon: Icon(
                    Icons.star_rounded,
                    size: 32,
                    color: star <= _selectedRating ? AppColors.statusSubmitted : AppColors.border,
                  ),
                );
              }),
            ),
            const SizedBox(height: 6),
            TextField(
              controller: _ratingCommentCtrl,
              maxLines: 2,
              style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary),
              decoration: InputDecoration(
                hintText: 'Ulasan singkat Anda (opsional)...',
                hintStyle: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textMuted),
                filled: true,
                fillColor: AppColors.inputFill,
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
                ),
              ),
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              height: 44,
              child: ElevatedButton(
                onPressed: _isSubmittingRating ? null : _submitRating,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  shape: const StadiumBorder(),
                ),
                child: _isSubmittingRating
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                      )
                    : Text('Kirim Penilaian', style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w700)),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
