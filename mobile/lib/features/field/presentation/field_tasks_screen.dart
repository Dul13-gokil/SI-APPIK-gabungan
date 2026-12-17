import 'dart:async';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../core/media/media_service.dart';
import '../../../core/network/api_client.dart';
import '../../../core/offline/offline_resolution_queue_service.dart';
import '../../../shared/models/complaint_model.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/report_pagination_controls.dart';
import '../../../shared/widgets/siappik_logo.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/skeleton_loading.dart';
import '../../../shared/widgets/status_badge.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';
import '../../../core/utils/phone_validator.dart';
import '../../complaints/presentation/complaint_detail_screen.dart';
import '../../notifications/presentation/notifications_screen.dart';

class FieldTasksScreen extends StatefulWidget {
  const FieldTasksScreen({super.key});

  @override
  State<FieldTasksScreen> createState() => _FieldTasksScreenState();
}

class _FieldTasksScreenState extends State<FieldTasksScreen> {
  final _apiClient = ApiClient();
  final _mediaService = MediaService();
  final _authService = AuthService();
  final _offlineQueueService = OfflineResolutionQueueService();
  final TextEditingController _searchController = TextEditingController();
  List<OfflineResolutionItem> _pendingOfflineItems = [];
  bool _isSyncingOffline = false;

  UserModel? _currentUser;
  Map<String, dynamic>? _myTeam;
  String _dispatchMode = 'HYBRID';
  int _unreadNotifications = 0;

  List<ComplaintModel> _tasks = [];
  bool _isLoading = true;
  String _selectedFilter = 'ALL';
  String _taskScope = 'ALL'; // 'ALL' = Semua Tugas, 'MY' = Tugas Regu
  String _searchQuery = '';
  int _fetchEpoch = 0;

  // Status KPI Pengawas Lapangan
  int _totalTasks = 0;
  int _dispatchedCount = 0;
  int _inProgressCount = 0;
  int _waitingVerificationCount = 0;
  int _completedCount = 0;
  int _myActiveTasksCount = 0;
  // Gabungan Dikerjakan + Validasi = Diproses
  int get _diprosesCount => _inProgressCount + _waitingVerificationCount;
  String _selectedDamageType = 'ALL';
  int? _selectedCategoryFilter;
  bool _isGridView = false;
  int _currentPage = 1;
  int _pageSize = 5;
  Timer? _autoSyncTimer;

  @override
  void initState() {
    super.initState();
    _loadUserAndData();
    _loadAndSyncOfflineQueue(silent: true);
    _autoSyncTimer = Timer.periodic(const Duration(seconds: 12), (_) {
      if (!mounted || _isLoading) return;
      _fetchTasks(silent: true);
    });
  }

  @override
  void dispose() {
    _autoSyncTimer?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadAndSyncOfflineQueue({bool silent = false}) async {
    final queued = await _offlineQueueService.getQueue();
    if (mounted) {
      setState(() => _pendingOfflineItems = queued);
    }
    if (queued.isEmpty) return;

    if (mounted) setState(() => _isSyncingOffline = true);
    final synced = await _offlineQueueService.syncAll(_apiClient);
    final remaining = await _offlineQueueService.getQueue();
    if (!mounted) return;
    setState(() {
      _pendingOfflineItems = remaining;
      _isSyncingOffline = false;
    });
    if (synced > 0) {
      showV2Toast(
        context,
        message: '$synced bukti perbaikan offline berhasil disinkronkan!',
        type: V2ToastType.success,
      );
      _fetchTasks();
    } else if (!silent) {
      showV2Toast(
        context,
        message: 'Masih menunggu koneksi internet stabil untuk sinkronisasi.',
        type: V2ToastType.warning,
      );
    }
  }

  Future<void> _loadUserAndData() async {
    final user = await _authService.getCurrentUser();
    if (mounted) setState(() => _currentUser = user);

    await Future.wait([
      _fetchTasks(),
      _fetchUnreadNotifications(),
    ]);
  }

  Future<void> _fetchUnreadNotifications() async {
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

  List<ComplaintModel> get _paginatedTasks {
    final all = _filteredTasks;
    if (all.isEmpty) return [];
    final totalPages = (all.length / _pageSize).ceil().clamp(1, 9999);
    final safePage = _currentPage.clamp(1, totalPages);
    final start = (safePage - 1) * _pageSize;
    final end = (start + _pageSize).clamp(0, all.length);
    return all.sublist(start, end);
  }

  Widget _buildTaskGridRows(List<ComplaintModel> items) {
    final rows = <Widget>[];
    for (int i = 0; i < items.length; i += 2) {
      final first = items[i];
      final second = (i + 1 < items.length) ? items[i + 1] : null;
      rows.add(
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Expanded(child: _buildTaskGridCard(first)),
                const SizedBox(width: 10),
                Expanded(
                  child: second != null
                      ? _buildTaskGridCard(second)
                      : const SizedBox.shrink(),
                ),
              ],
            ),
          ),
        ),
      );
    }
    return Column(children: rows);
  }

  Future<void> _fetchTasks({bool silent = false}) async {
    final reqEpoch = ++_fetchEpoch;
    final targetScope = _taskScope;
    final targetFilter = _selectedFilter;
    if (!silent && mounted) {
      setState(() => _isLoading = true);
    }
    try {
      final Map<String, dynamic> params = {'per_page': 200};
      if (targetFilter != 'ALL' && targetFilter != 'PROCESSING') {
        params['status'] = targetFilter;
      }
      params['scope'] = targetScope == 'MY' ? 'my' : 'all';

      final res = await _apiClient.dio.get('/field-tasks', queryParameters: params);
      if (res.statusCode == 200 && res.data['data'] != null) {
        final data = res.data['data'];
        final List items = data['items'] ?? [];
        final summary = data['summary'];

        if (mounted && reqEpoch == _fetchEpoch && _taskScope == targetScope) {
          setState(() {
            _tasks = items.map((e) => ComplaintModel.fromJson(e)).toList();
            if (summary != null) {
              _totalTasks = summary['total_tasks'] ?? _tasks.length;
              _dispatchedCount = summary['dispatched_count'] ?? 0;
              _inProgressCount = summary['in_progress_count'] ?? 0;
              _waitingVerificationCount = summary['waiting_verification_count'] ?? 0;
              _completedCount = summary['completed_count'] ?? 0;
              _myActiveTasksCount = summary['my_active_tasks_count'] ?? 0;
              _myTeam = summary['my_team'];
              _dispatchMode = summary['dispatch_mode'] ?? 'HYBRID';
            } else {
              final active = _tasks.where((t) => !['REJECTED', 'CANCELLED', 'DRAFT'].contains(t.status)).toList();
              _totalTasks = active.length;
              _dispatchedCount = active.where((t) => t.status == 'DISPATCHED').length;
              _inProgressCount = active.where((t) => ['IN_PROGRESS', 'REVISION_REQUIRED'].contains(t.status)).length;
              _waitingVerificationCount = active.where((t) => t.status == 'WAITING_VERIFICATION').length;
              _completedCount = active.where((t) => ['COMPLETED', 'CLOSED'].contains(t.status)).length;
            }
          });
        }
      }
    } catch (_) {}
    if (mounted && reqEpoch == _fetchEpoch) {
      setState(() => _isLoading = false);
    }
  }

  Map<int, String> get _activeCategoryMap {
    return const {
      1: 'Jalan & Jembatan',
      3: 'Fasilitas Umum Lainnya',
    };
  }

  List<ComplaintModel> get _filteredTasks {
    var list = _tasks
        .where((t) => !['SUBMITTED', 'VERIFIED', 'REJECTED', 'CANCELLED', 'DRAFT'].contains(t.status))
        .toList();
    if (_taskScope == 'MY') {
      list = list.where((t) {
        // Tab Tugas Regu: hanya laporan yang sudah diambil/dikerjakan oleh regu saya atau akun saya
        final isTaken = ['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED', 'COMPLETED', 'CLOSED'].contains(t.status);
        if (!isTaken) return false;
        if (_myTeam != null && t.teamId != null) {
          return t.teamId == _myTeam!['id'] || t.assignedOfficerId == _currentUser?.id;
        }
        if (_currentUser != null && _currentUser!.id > 0 && t.assignedOfficerId != null) {
          return t.assignedOfficerId == _currentUser!.id;
        }
        return true;
      }).toList();
    }

    if (_selectedFilter != 'ALL') {
      if (_selectedFilter == 'PROCESSING') {
        list = list.where((t) => ['IN_PROGRESS', 'REVISION_REQUIRED', 'WAITING_VERIFICATION'].contains(t.status)).toList();
      } else if (_selectedFilter == 'IN_PROGRESS') {
        list = list.where((t) => ['IN_PROGRESS', 'REVISION_REQUIRED'].contains(t.status)).toList();
      } else if (_selectedFilter == 'COMPLETED') {
        list = list.where((t) => ['COMPLETED', 'CLOSED'].contains(t.status)).toList();
      } else {
        list = list.where((t) => t.status == _selectedFilter).toList();
      }
    }
    if (_selectedCategoryFilter != null) {
      final targetCatId = _selectedCategoryFilter!;
      final targetCatName = (_activeCategoryMap[targetCatId] ?? '').toLowerCase();
      list = list.where((t) {
        final matchesId = t.categoryId == targetCatId;
        final compCatName = (t.categoryName ?? '').toLowerCase();
        final matchesName = targetCatName.isNotEmpty &&
            (compCatName.contains(targetCatName) || targetCatName.contains(compCatName));
        return matchesId || matchesName;
      }).toList();
    }
    if (_selectedDamageType != 'ALL') {
      final targetDamageType = _selectedDamageType.toLowerCase().trim();
      list = list.where((t) => (t.damageType ?? 'minor').toLowerCase().trim() == targetDamageType).toList();
    }
    if (_searchQuery.trim().isEmpty) return list;
    final q = _searchQuery.toLowerCase();
    return list.where((t) {
      return t.publicCode.toLowerCase().contains(q) ||
          t.title.toLowerCase().contains(q) ||
          t.address.toLowerCase().contains(q);
    }).toList();
  }

  bool get _needsProfileCompletion =>
      _currentUser?.needsFirstLoginSetup == true ||
      (_currentUser?.phone == null || _currentUser!.phone!.trim().isEmpty);

  Future<void> _showPetugasQuickSetupSheet() async {
    final user = _currentUser;
    if (user == null) return;

    final nameCtrl = TextEditingController(text: user.name);
    final phoneCtrl = TextEditingController(text: user.phone ?? '');
    final newPasswordCtrl = TextEditingController();
    final confirmPasswordCtrl = TextEditingController();

    bool isSaving = false;
    bool obscurePassword = true;
    String? phoneFeedback;
    bool? isPhoneValid;
    String? passwordError;

    if (phoneCtrl.text.isNotEmpty) {
      final initialCheck = PhoneValidator.validate(phoneCtrl.text, isRequired: true);
      phoneFeedback = initialCheck.message;
      isPhoneValid = initialCheck.isValid;
    } else {
      phoneFeedback = 'Nomor WhatsApp Indonesia 10 - 13 digit (contoh: 081234567890)';
      isPhoneValid = null;
    }

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (context, setSheetState) => Padding(
          padding: EdgeInsets.only(
            left: 20,
            right: 20,
            top: 20,
            bottom: MediaQuery.of(context).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppColors.primaryContainer,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(LucideIcons.shieldCheck, color: AppColors.primary, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Verifikasi Profil Personil',
                            style: GoogleFonts.outfit(fontSize: 16.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary),
                          ),
                          Text(
                            'Lengkapi identitas resmi & perbarui sandi dinas',
                            style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Divider(height: 24, color: AppColors.divider),
                Text('Nama Lengkap (Sesuai SK / Tanda Pengenal) *', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
                const SizedBox(height: 6),
                TextField(
                  controller: nameCtrl,
                  style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                  decoration: InputDecoration(
                    hintText: 'Nama lengkap personil',
                    hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textMuted),
                    prefixIcon: const Icon(LucideIcons.user, size: 17, color: AppColors.primary),
                    filled: true,
                    fillColor: AppColors.inputFill,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.primary, width: 1.5)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  ),
                ),
                const SizedBox(height: 14),
                Text('Nomor WhatsApp Aktif (10 - 13 digit) *', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
                const SizedBox(height: 6),
                TextField(
                  controller: phoneCtrl,
                  keyboardType: TextInputType.phone,
                  style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                  onChanged: (val) {
                    if (val.trim().isEmpty) {
                      setSheetState(() {
                        phoneFeedback = 'Nomor WhatsApp Indonesia 10 - 13 digit (contoh: 081234567890)';
                        isPhoneValid = null;
                      });
                      return;
                    }
                    final res = PhoneValidator.validate(val, isRequired: true);
                    setSheetState(() {
                      phoneFeedback = res.message;
                      isPhoneValid = res.isValid;
                    });
                  },
                  decoration: InputDecoration(
                    hintText: '08xxxxxxxxxx',
                    hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textMuted),
                    prefixIcon: const Icon(LucideIcons.phone, size: 17, color: AppColors.primary),
                    filled: true,
                    fillColor: AppColors.inputFill,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.primary, width: 1.5)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  ),
                ),
                if (phoneFeedback != null) ...[
                  const SizedBox(height: 5),
                  Row(
                    children: [
                      Icon(
                        isPhoneValid == true
                            ? LucideIcons.checkCircle2
                            : (isPhoneValid == false ? LucideIcons.alertCircle : LucideIcons.info),
                        size: 13,
                        color: isPhoneValid == true
                            ? AppColors.statusCompleted
                            : (isPhoneValid == false ? AppColors.statusRejected : AppColors.textSecondary),
                      ),
                      const SizedBox(width: 5),
                      Expanded(
                        child: Text(
                          phoneFeedback!,
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 11,
                            color: isPhoneValid == true
                                ? AppColors.statusCompleted
                                : (isPhoneValid == false ? AppColors.statusRejected : AppColors.textSecondary),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
                const SizedBox(height: 14),
                Text('Kata Sandi Baru *', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
                const SizedBox(height: 2),
                Text(
                  'Minimal 8 karakter dengan huruf besar (A-Z), huruf kecil, dan angka (0-9).',
                  style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary, height: 1.35),
                ),
                const SizedBox(height: 6),
                TextField(
                  controller: newPasswordCtrl,
                  obscureText: obscurePassword,
                  style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                  onChanged: (_) {
                    if (passwordError != null) setSheetState(() => passwordError = null);
                  },
                  decoration: InputDecoration(
                    hintText: 'Min. 8 karakter (huruf besar, kecil, angka)',
                    hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textMuted),
                    prefixIcon: const Icon(LucideIcons.lock, size: 17, color: AppColors.primary),
                    suffixIcon: IconButton(
                      icon: Icon(obscurePassword ? LucideIcons.eyeOff : LucideIcons.eye, size: 17, color: AppColors.textSecondary),
                      onPressed: () => setSheetState(() => obscurePassword = !obscurePassword),
                    ),
                    filled: true,
                    fillColor: AppColors.inputFill,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.primary, width: 1.5)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  ),
                ),
                const SizedBox(height: 14),
                Text('Konfirmasi Sandi Baru *', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
                const SizedBox(height: 6),
                TextField(
                  controller: confirmPasswordCtrl,
                  obscureText: obscurePassword,
                  style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                  onChanged: (_) {
                    if (passwordError != null) setSheetState(() => passwordError = null);
                  },
                  decoration: InputDecoration(
                    hintText: 'Ulangi kata sandi baru',
                    hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textMuted),
                    prefixIcon: const Icon(LucideIcons.checkCheck, size: 17, color: AppColors.primary),
                    filled: true,
                    fillColor: AppColors.inputFill,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppColors.primary, width: 1.5)),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  ),
                ),
                if (passwordError != null) ...[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                    decoration: BoxDecoration(
                      color: AppColors.errorTint,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      children: [
                        const Icon(LucideIcons.alertCircle, size: 16, color: AppColors.statusRejected),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            passwordError!,
                            style: GoogleFonts.plusJakartaSans(fontSize: 11.5, fontWeight: FontWeight.w600, color: AppColors.statusRejected),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: isSaving
                        ? null
                        : () async {
                            final name = nameCtrl.text.trim();
                            final phone = phoneCtrl.text.trim();
                            final pass = newPasswordCtrl.text.trim();
                            final confirmPass = confirmPasswordCtrl.text.trim();

                            if (name.isEmpty) {
                              setSheetState(() => passwordError = 'Nama lengkap wajib diisi.');
                              return;
                            }

                            final validation = PhoneValidator.validate(phone, isRequired: true);
                            if (!validation.isValid) {
                              setSheetState(() {
                                phoneFeedback = validation.message;
                                isPhoneValid = false;
                                passwordError = validation.message ?? 'Format nomor handphone tidak valid.';
                              });
                              return;
                            }

                            if (pass.length < 8) {
                              setSheetState(() {
                                passwordError = 'Kata sandi baru minimal 8 karakter.';
                              });
                              return;
                            }

                            if (!RegExp(r'[A-Z]').hasMatch(pass)) {
                              setSheetState(() {
                                passwordError = 'Kata sandi baru wajib memiliki setidaknya 1 huruf besar (A-Z).';
                              });
                              return;
                            }

                            if (!RegExp(r'[0-9]').hasMatch(pass)) {
                              setSheetState(() {
                                passwordError = 'Kata sandi baru wajib memiliki setidaknya 1 angka (0-9).';
                              });
                              return;
                            }

                            if (!RegExp(r'[a-z]').hasMatch(pass)) {
                              setSheetState(() {
                                passwordError = 'Kata sandi baru wajib kombinasi huruf besar, kecil, dan angka.';
                              });
                              return;
                            }

                            if (pass.toLowerCase() == 'password') {
                              setSheetState(() {
                                passwordError = 'Kata sandi baru tidak boleh sama dengan kata sandi default "password".';
                              });
                              return;
                            }

                            if (pass != confirmPass) {
                              setSheetState(() {
                                passwordError = 'Konfirmasi kata sandi baru tidak cocok.';
                              });
                              return;
                            }

                            setSheetState(() {
                              isSaving = true;
                              passwordError = null;
                            });

                            final nav = Navigator.of(context);

                            final checkRes = await _authService.checkPhone(validation.normalized, userId: user.id);
                            if (checkRes['registered'] == true) {
                              setSheetState(() {
                                isSaving = false;
                                phoneFeedback = 'Nomor handphone sudah digunakan oleh akun lain.';
                                isPhoneValid = false;
                                passwordError = 'Nomor handphone ini sudah digunakan oleh akun lain.';
                              });
                              return;
                            }

                            final res = await _authService.updateProfile(
                              name: name,
                              email: user.email,
                              phone: validation.normalized,
                              password: pass,
                              currentPassword: 'password',
                            );

                            if (!mounted) return;

                            if (res['success'] == true) {
                              nav.pop();
                              final updatedUser = await _authService.getCurrentUser();
                              if (mounted) {
                                setState(() {
                                  _currentUser = updatedUser;
                                });
                                showV2Toast(
                                  this.context,
                                  message: 'Profil dan kata sandi baru Anda berhasil disimpan!',
                                  type: V2ToastType.success,
                                );
                              }
                            } else {
                              setSheetState(() {
                                isSaving = false;
                                passwordError = res['message'] ?? 'Gagal menyimpan data akun. Silakan coba lagi.';
                              });
                            }
                          },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: const StadiumBorder(),
                    ),
                    child: isSaving
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                          )
                        : Text('Simpan & Aktifkan Akun', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 14)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _startWork(ComplaintModel task) async {
    if (_needsProfileCompletion) {
      showV2Toast(
        context,
        message: 'Silakan lengkapi profil resmi dan ubah kata sandi awal terlebih dahulu sebelum memulai tugas.',
        type: V2ToastType.error,
      );
      _showPetugasQuickSetupSheet();
      return;
    }

    final hasSpecificAssignment = task.teamId != null || task.assignedOfficerId != null;
    final isMyTeamAssigned = _myTeam != null && task.teamId != null && task.teamId == _myTeam!['id'];
    final isMyAccountAssigned = _currentUser != null && task.assignedOfficerId != null && task.assignedOfficerId == _currentUser!.id;
    final isAssignedToMeOrMyTeam = isMyTeamAssigned || isMyAccountAssigned || !hasSpecificAssignment;
    final isAssignedToOtherTeam = task.teamId != null && (_myTeam == null || task.teamId != _myTeam!['id']);

    if (isAssignedToOtherTeam) {
      final teamName = task.teamName ?? 'Regu Lain';
      showV2Toast(
        context,
        message: 'Tugas ini telah ditugaskan khusus untuk $teamName. Regu Anda tidak dapat mengambil alih tugas ini.',
        type: V2ToastType.error,
      );
      return;
    }

    if (_dispatchMode == 'OPERATOR_ONLY' && !isAssignedToMeOrMyTeam) {
      showV2Toast(
        context,
        message: 'Mode Operator Saja aktif. Tugas ini menunggu penunjukan regu secara resmi oleh Operator Dinas.',
        type: V2ToastType.error,
      );
      return;
    }

    if (_myActiveTasksCount >= 3) {
      showDialog(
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
                  color: AppColors.warningTint,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.triangleAlert, color: AppColors.statusInProgress, size: 18),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Batas Kuota Tugas Penuh',
                  style: GoogleFonts.outfit(fontWeight: FontWeight.w700, fontSize: 16.5, color: AppColors.textPrimary),
                ),
              ),
            ],
          ),
          content: Text(
            'Anda sudah memiliki 3 tugas yang sedang aktif dikerjakan. Berdasarkan SOP teknis Dinas PUPR, selesaikan dan kirimkan bukti foto minimal salah satu tugas terlebih dahulu sebelum memulai tugas baru.',
            style: GoogleFonts.plusJakartaSans(fontSize: 13, height: 1.5, color: AppColors.textBody),
          ),
          actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
          actions: [
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () => Navigator.pop(ctx),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  shape: const StadiumBorder(),
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
                child: Text('Mengerti', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
              ),
            ),
          ],
        ),
      );
      return;
    }

    try {
      final res = await _apiClient.dio.post('/complaints/${task.id}/start-work');
      if (res.statusCode == 200) {
        if (mounted) {
          showV2Toast(
            context,
            message: 'Pekerjaan resmi dimulai! Menuju rute peta GIS ke lokasi penanganan...',
            type: V2ToastType.success,
          );
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => ComplaintDetailScreen(complaintId: task.id),
            ),
          ).then((_) => _fetchTasks());
        }
      }
    } on DioException catch (e) {
      final msg = e.response?.data?['message'] ?? 'Gagal memulai pekerjaan';
      if (mounted) {
        showV2Toast(
          context,
          message: msg,
          type: V2ToastType.error,
        );
      }
    }
  }

  Future<void> _submitResolutionWithPhoto(ComplaintModel task) async {
    if (_needsProfileCompletion) {
      showV2Toast(
        context,
        message: 'Silakan lengkapi profil resmi dan ubah kata sandi awal terlebih dahulu.',
        type: V2ToastType.error,
      );
      _showPetugasQuickSetupSheet();
      return;
    }

    final hasSpecificAssignment = task.teamId != null || task.assignedOfficerId != null;
    final isMyTeamAssigned = _myTeam != null && task.teamId != null && task.teamId == _myTeam!['id'];
    final isMyAccountAssigned = _currentUser != null && task.assignedOfficerId != null && task.assignedOfficerId == _currentUser!.id;
    final isAssignedToMeOrMyTeam = isMyTeamAssigned || isMyAccountAssigned || !hasSpecificAssignment;

    if (!isAssignedToMeOrMyTeam) {
      final teamName = task.teamName ?? 'regu lain';
      showV2Toast(
        context,
        message: 'Anda tidak dapat mengunggah bukti untuk tugas yang dikerjakan oleh $teamName.',
        type: V2ToastType.error,
      );
      return;
    }

    // Validasi radius 50 meter untuk kerusakan titik (ringan/minor) sebelum membuka kamera.
    final isPointDamage = (task.damageType ?? 'minor').toLowerCase() != 'major';
    if (isPointDamage && task.latitude != 0.0 && task.longitude != 0.0) {
      try {
        final pos = await Geolocator.getCurrentPosition(
          locationSettings: const LocationSettings(
            accuracy: LocationAccuracy.high,
            timeLimit: Duration(seconds: 10),
          ),
        );
        final distM = Geolocator.distanceBetween(
          task.latitude,
          task.longitude,
          pos.latitude,
          pos.longitude,
        );
        if (distM > 50.0 && mounted) {
          showV2Toast(
            context,
            message: 'Jarak Anda ${distM.round()} meter dari titik aduan. Unggah bukti perbaikan kerusakan titik wajib dalam radius 50 meter.',
            type: V2ToastType.error,
            duration: const Duration(seconds: 4),
          );
          return;
        }
      } catch (_) {
        // Jika GPS belum siap saat pra-cek, tetap dicek ulang saat pengiriman ke server.
      }
    }

    final photo = await _mediaService.takePhoto();
    if (photo == null || !mounted) return;
    final photoBytes = await photo.readAsBytes();
    if (!mounted) return;

    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        insetPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header Dialog
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: AppColors.primaryContainer,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Icon(LucideIcons.camera, color: AppColors.primary, size: 19),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Bukti Penyelesaian Fisik',
                          style: GoogleFonts.outfit(
                            fontWeight: FontWeight.w700,
                            fontSize: 16.5,
                            color: AppColors.textPrimary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Tiket #${task.publicCode}',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: AppColors.primary,
                          ),
                        ),
                      ],
                    ),
                  ),
                  InkWell(
                    onTap: () => Navigator.pop(ctx, false),
                    borderRadius: BorderRadius.circular(999),
                    child: Container(
                      width: 34,
                      height: 34,
                      decoration: const BoxDecoration(
                        color: AppColors.controlFill,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(LucideIcons.x, size: 16, color: AppColors.textPrimary),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),

              // Pratinjau Foto Bukti (Kompatibel Web & Mobile)
              ClipRRect(
                borderRadius: BorderRadius.circular(14),
                child: Stack(
                  children: [
                    Image.memory(
                      photoBytes,
                      width: double.infinity,
                      height: 152,
                      fit: BoxFit.cover,
                    ),
                    Positioned(
                      left: 10,
                      bottom: 10,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: AppColors.statusCompleted,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(LucideIcons.circleCheck, color: Colors.white, size: 13),
                            const SizedBox(width: 5),
                            Text(
                              'Foto bukti siap dikirim',
                              style: GoogleFonts.plusJakartaSans(
                                color: Colors.white,
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              Text(
                'Catatan Teknis Pekerjaan',
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                'Jelaskan ringkas hasil perbaikan di lapangan untuk validasi:',
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 12,
                  color: AppColors.textSecondary,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: noteController,
                maxLines: 3,
                style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary, height: 1.4),
                decoration: InputDecoration(
                  filled: true,
                  fillColor: AppColors.controlFill,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  hintText: 'Contoh: Lubang aspal 2 titik sudah ditambal hotmix dan rata.',
                  hintStyle: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textSecondary),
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
                ),
              ),
              const SizedBox(height: 20),

              Row(
                children: [
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: TextButton(
                        onPressed: () => Navigator.pop(ctx, false),
                        style: TextButton.styleFrom(
                          backgroundColor: AppColors.controlFill,
                          foregroundColor: AppColors.textPrimary,
                          shape: const StadiumBorder(),
                        ),
                        child: Text(
                          'Batal',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w600, fontSize: 13),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    flex: 2,
                    child: SizedBox(
                      height: 46,
                      child: ElevatedButton.icon(
                        onPressed: () => Navigator.pop(ctx, true),
                        icon: const Icon(LucideIcons.send, size: 15),
                        label: Text(
                          'Kirim Bukti',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.statusCompleted,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );

    if (confirmed != true || !mounted) return;

    // Radius foto pengerjaan: ambil titik GPS saat bukti dikirim agar server dapat
    // memastikan foto diambil di lokasi aduan (berlaku untuk kirim online & antrean offline).
    double? gpsLat;
    double? gpsLon;
    try {
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 12),
        ),
      );
      gpsLat = pos.latitude;
      gpsLon = pos.longitude;
    } catch (_) {
      // Biarkan server menolak dengan pesan yang jelas bila lokasi tidak tersedia.
    }

    try {
      final fileName = photo.name.isNotEmpty ? photo.name : 'resolution.jpg';
      final formData = FormData();
      formData.fields.add(MapEntry(
        'note',
        noteController.text.isNotEmpty ? noteController.text : 'Pekerjaan perbaikan fisik telah diselesaikan di lapangan',
      ));

      if (gpsLat != null && gpsLon != null) {
        formData.fields.add(MapEntry('latitude', gpsLat.toStringAsFixed(6)));
        formData.fields.add(MapEntry('longitude', gpsLon.toStringAsFixed(6)));
      }

      formData.files.add(MapEntry(
        'photos[]',
        MultipartFile.fromBytes(photoBytes, filename: fileName),
      ));

      final res = await _apiClient.dio.post('/complaints/${task.id}/finish-work', data: formData);
      if (res.statusCode == 200 && mounted) {
        showV2Toast(
          context,
          message: 'Bukti penyelesaian berhasil dikirim! Menunggu validasi akhir dari Operator.',
          type: V2ToastType.success,
        );
        _fetchTasks();
      }
    } on DioException catch (e) {
      final isNetworkErr = e.response == null ||
          e.type == DioExceptionType.connectionError ||
          e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout;
      if (isNetworkErr && !kIsWeb) {
        final finalNote = noteController.text.isNotEmpty
            ? noteController.text
            : 'Pekerjaan perbaikan fisik telah diselesaikan di lapangan';
        await _offlineQueueService.enqueue(
          OfflineResolutionItem(
            complaintId: task.id,
            publicCode: task.publicCode,
            title: task.title,
            note: finalNote,
            photoPath: photo.path,
            queuedAt: DateTime.now().toIso8601String(),
            latitude: gpsLat,
            longitude: gpsLon,
          ),
        );
        final updatedQueue = await _offlineQueueService.getQueue();
        if (mounted) {
          setState(() => _pendingOfflineItems = updatedQueue);
          showV2Toast(
            context,
            message: 'Sinyal lemah/offline. Bukti disimpan di antrean sinkronisasi otomatis.',
            type: V2ToastType.warning,
            duration: const Duration(seconds: 4),
          );
        }
        return;
      }
      final msg = e.response?.data?['message'] ?? 'Gagal mengirim bukti';
      if (mounted) {
        showV2Toast(
          context,
          message: msg,
          type: V2ToastType.error,
        );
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
              titleWidget: const Align(
                alignment: Alignment.centerLeft,
                child: SiAppikLogo.dark(height: 34),
              ),
              actions: [
                Container(
                  margin: const EdgeInsets.only(right: 8),
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
                  decoration: BoxDecoration(
                    color: AppColors.primaryContainer,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    'Kuota $_myActiveTasksCount/3',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                ),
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
                onRefresh: () async {
                  await Future.wait([
                    _fetchTasks(),
                    _fetchUnreadNotifications(),
                    _loadAndSyncOfflineQueue(silent: true),
                  ]);
                },
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 96),
                  children: [
                    if (_pendingOfflineItems.isNotEmpty) ...[
                      Container(
                        margin: const EdgeInsets.only(bottom: 14),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppColors.warningTint,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: Row(
                          children: [
                            const Icon(LucideIcons.cloudOff, size: 18, color: AppColors.statusInProgress),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    '${_pendingOfflineItems.length} Bukti Menunggu Sinkronisasi',
                                    style: GoogleFonts.outfit(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.textPrimary,
                                    ),
                                  ),
                                  Text(
                                    'Akan otomatis diunggah saat sinyal kembali stabil.',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textBody),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            ElevatedButton(
                              onPressed: _isSyncingOffline ? null : () => _loadAndSyncOfflineQueue(silent: false),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.navy,
                                foregroundColor: Colors.white,
                                elevation: 0,
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                shape: const StadiumBorder(),
                              ),
                              child: _isSyncingOffline
                                  ? const SizedBox(
                                      width: 14,
                                      height: 14,
                                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                                    )
                                  : Text('Sinkronkan', style: GoogleFonts.plusJakartaSans(fontSize: 11, fontWeight: FontWeight.w700)),
                            ),
                          ],
                        ),
                      ),
                    ],

                    // 1. Editorial Light Hero + Regu + Interactive Rolling KPI Dock (1:1 Beranda Warga)
                    SiAppikEntrance(
                      onceKey: 'field_hero',
                      delayMs: 20,
                      child: _buildWelcomeCard(),
                    ),
                    const SizedBox(height: 14),

                    // 2. Unified Clean Control Panel (Tabs, Search Kontras, Dropdown Custom)
                    SiAppikEntrance(
                      onceKey: 'field_control_panel',
                      delayMs: 65,
                      child: _buildFilterChips(),
                    ),
                    const SizedBox(height: 18),

                    // 3. Section Header + Toggle Daftar / Petak
                    SiAppikEntrance(
                      onceKey: 'field_list_header',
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
                                    _taskScope == 'MY'
                                        ? (_myTeam != null ? 'Tugas Regu' : 'Tugas Saya')
                                        : 'Semua Tugas',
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
                                    '${_filteredTasks.length} tugas',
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

                    if (_isLoading)
                      const ComplaintListSkeleton(itemCount: 4)
                    else if (_filteredTasks.isEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(vertical: 44, horizontal: 24),
                        decoration: BoxDecoration(
                          color: AppColors.surface,
                          borderRadius: BorderRadius.circular(18),
                          boxShadow: AppColors.cardShadow,
                        ),
                        child: Column(
                          children: [
                            Container(
                              width: 54,
                              height: 54,
                              decoration: const BoxDecoration(
                                color: AppColors.primaryContainer,
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(LucideIcons.clipboardList, size: 26, color: AppColors.primary),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              _taskScope == 'MY' ? 'Belum Ada Tugas Regu Aktif' : 'Belum Ada Tugas Lapangan',
                              style: GoogleFonts.outfit(
                                fontWeight: FontWeight.w700,
                                fontSize: 16,
                                color: AppColors.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _selectedFilter != 'ALL' || _selectedDamageType != 'ALL' || _searchQuery.isNotEmpty
                                  ? 'Tidak ada tugas yang cocok dengan filter atau pencarian Anda.'
                                  : (_taskScope == 'MY'
                                      ? 'Ambil aduan yang ditugaskan pada Semua Tugas untuk mulai pengerjaan.'
                                      : 'Tugas akan tampil saat Operator menugaskan laporan baru ke regu Anda.'),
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
                        _buildTaskGridRows(_paginatedTasks)
                      else
                        ..._paginatedTasks.asMap().entries.map(
                              (entry) => SiAppikEntrance(
                                key: ValueKey('field_list_${entry.value.id}'),
                                onceKey: 'field_card_${entry.value.id}',
                                delayMs: 25 + (entry.key * 35).clamp(0, 120),
                                offsetY: 8,
                                child: RepaintBoundary(
                                  child: _buildTaskCard(entry.value),
                                ),
                              ),
                            ),
                      ReportPaginationBar(
                        totalItems: _filteredTasks.length,
                        currentPage: _currentPage,
                        pageSize: _pageSize,
                        itemUnitLabel: 'tugas',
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

  bool get _isSupervisor {
    if (_currentUser?.role == 'PENGAWAS' || _currentUser?.isFieldSupervisor == true) {
      return true;
    }
    if (_myTeam != null) {
      if (_myTeam!['is_leader'] == true) return true;
      final leaderId = _myTeam!['leader_id'];
      if (leaderId != null && _currentUser != null && leaderId.toString() == _currentUser!.id.toString()) {
        return true;
      }
    }
    return false;
  }

  Widget _buildWelcomeCard() {
    final fullName = (_currentUser?.name ?? '').trim();
    final userName = fullName.isNotEmpty ? fullName : 'Personil Lapangan';
    final roleLabel = _isSupervisor ? 'Pengawas Lapangan' : 'Personil Lapangan';
    final teamName = _myTeam?['name']?.toString();
    final teamCode = _myTeam?['code']?.toString();
    final teamArea = _myTeam?['coverage_area']?.toString() ?? _myTeam?['district']?.toString();
    final leaderName = _myTeam?['leader_name']?.toString();
    final memberCount = _myTeam?['members_count'];

    return Container(
      width: double.infinity,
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
                // Baris Sapaan & Badge Peran Dinamis (Pengawas Lapangan / Personil Lapangan)
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Halo, $userName',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.plusJakartaSans(
                          color: AppColors.textSecondary,
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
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
                        roleLabel,
                        style: GoogleFonts.plusJakartaSans(
                          color: AppColors.primary,
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // Judul Editorial dengan Pilar Biru Khas SI-APPIK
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
                          'Penanganan Lapangan\nInfrastruktur Kabupaten',
                          style: GoogleFonts.outfit(
                            color: AppColors.navy,
                            fontWeight: FontWeight.w700,
                            fontSize: 20,
                            height: 1.18,
                            letterSpacing: -0.35,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                // Strip Identitas Regu Ringkas (jika tergabung regu)
                if (teamName != null && teamName.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: AppColors.cardSurface,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 34,
                          height: 34,
                          decoration: const BoxDecoration(
                            color: AppColors.primaryContainer,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(LucideIcons.shield, size: 16, color: AppColors.primary),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Wrap(
                                spacing: 6,
                                runSpacing: 4,
                                crossAxisAlignment: WrapCrossAlignment.center,
                                children: [
                                  if (teamCode != null && teamCode.isNotEmpty)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: AppColors.navy,
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        teamCode.toUpperCase(),
                                        style: GoogleFonts.plusJakartaSans(
                                          fontSize: 9,
                                          fontWeight: FontWeight.w800,
                                          color: Colors.white,
                                          letterSpacing: 0.4,
                                        ),
                                      ),
                                    ),
                                  Text(
                                    teamName,
                                    style: GoogleFonts.outfit(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.textPrimary,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 2),
                              Text(
                                [
                                  if (teamArea != null && teamArea.isNotEmpty) teamArea,
                                  if (memberCount != null) '$memberCount Personil',
                                  if (leaderName != null && leaderName.isNotEmpty) 'Pengawas: $leaderName',
                                ].join(' · '),
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11,
                                  color: AppColors.textSecondary,
                                  fontWeight: FontWeight.w500,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 14),
                const Divider(height: 1, color: AppColors.divider),
                const SizedBox(height: 12),

                // Dock KPI Interaktif 4 Kolom (Sekaligus Tombol Filter Status 1:1 Beranda Warga)
                Row(
                  children: [
                    _buildKpiDockItem(
                      label: 'Laporan',
                      value: _totalTasks,
                      color: AppColors.navy,
                      activeTint: AppColors.primaryContainer,
                      isSelected: _selectedFilter == 'ALL',
                      onTap: () {
                        setState(() {
                          _selectedFilter = 'ALL';
                          _currentPage = 1;
                        });
                        _fetchTasks();
                      },
                    ),
                    const SizedBox(width: 4),
                    _buildKpiDockItem(
                      label: 'Ditugaskan',
                      value: _dispatchedCount,
                      color: AppColors.statusDispatched,
                      activeTint: AppColors.primaryContainer,
                      isSelected: _selectedFilter == 'DISPATCHED',
                      onTap: () {
                        setState(() {
                          _selectedFilter = 'DISPATCHED';
                          _currentPage = 1;
                        });
                        _fetchTasks();
                      },
                    ),
                    const SizedBox(width: 4),
                    _buildKpiDockItem(
                      label: 'Diproses',
                      value: _diprosesCount,
                      color: AppColors.statusInProgress,
                      activeTint: AppColors.warningTint,
                      isSelected: _selectedFilter == 'PROCESSING',
                      onTap: () {
                        setState(() {
                          _selectedFilter = 'PROCESSING';
                          _currentPage = 1;
                        });
                        _fetchTasks();
                      },
                    ),
                    const SizedBox(width: 4),
                    _buildKpiDockItem(
                      label: 'Selesai',
                      value: _completedCount,
                      color: AppColors.statusCompleted,
                      activeTint: AppColors.successTint,
                      isSelected: _selectedFilter == 'COMPLETED',
                      onTap: () {
                        setState(() {
                          _selectedFilter = 'COMPLETED';
                          _currentPage = 1;
                        });
                        _fetchTasks();
                      },
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildKpiDockItem({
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
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 8),
          decoration: BoxDecoration(
            color: isSelected ? activeTint : Colors.transparent,
            borderRadius: BorderRadius.circular(14),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              SiAppikRollingCounter(
                onceKey: 'field_kpi_$label',
                value: value,
                style: GoogleFonts.outfit(
                  fontSize: 22,
                  fontWeight: FontWeight.w700,
                  color: color,
                  height: 1.05,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 10.5,
                  fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                  color: isSelected ? color : AppColors.textSecondary,
                ),
              ),
              const SizedBox(height: 4),
              AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                width: isSelected ? 18 : 0,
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



  Future<void> _openNavigation(double lat, double lng) async {
    // 1. Coba native intent Google Maps navigation mode driving
    final nativeNavUri = Uri.parse('google.navigation:q=$lat,$lng&mode=d');
    // 2. Coba geo URI standard
    final geoUri = Uri.parse('geo:$lat,$lng?q=$lat,$lng');
    // 3. Fallback web URL Google Maps
    final webMapsUri = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=$lat,$lng');

    try {
      if (await canLaunchUrl(nativeNavUri)) {
        await launchUrl(nativeNavUri, mode: LaunchMode.externalApplication);
        return;
      }
      if (await canLaunchUrl(geoUri)) {
        await launchUrl(geoUri, mode: LaunchMode.externalApplication);
        return;
      }
      if (await canLaunchUrl(webMapsUri)) {
        await launchUrl(webMapsUri, mode: LaunchMode.externalApplication);
        return;
      }
      // Direct launch fallback
      await launchUrl(webMapsUri, mode: LaunchMode.externalApplication);
    } catch (_) {
      try {
        await launchUrl(webMapsUri, mode: LaunchMode.platformDefault);
      } catch (err) {
        if (mounted) {
          showV2Toast(
            context,
            message: 'Tidak dapat membuka aplikasi Google Maps',
            type: V2ToastType.error,
          );
        }
      }
    }
  }

  /// Panel Kontrol Terpadu 1:1 Beranda Warga (Tab Ruang Lingkup, Search Kontras, Dropdown Custom)
  Widget _buildFilterChips() {
    final categoryOptions = <SiAppikDropdownOption<int?>>[
      const SiAppikDropdownOption<int?>(value: null, label: 'Semua'),
      ..._activeCategoryMap.entries.map(
        (e) => SiAppikDropdownOption<int?>(value: e.key, label: e.value),
      ),
    ];

    final String selectedCategoryLabel = _selectedCategoryFilter == null
        ? 'Kategori: Semua'
        : (_activeCategoryMap[_selectedCategoryFilter] ?? 'Kategori');

    const damageTypeOptions = <SiAppikDropdownOption<String>>[
      SiAppikDropdownOption<String>(value: 'ALL', label: 'Semua'),
      SiAppikDropdownOption<String>(value: 'minor', label: 'Titik'),
      SiAppikDropdownOption<String>(value: 'major', label: 'Ruas'),
    ];

    final String selectedDamageTypeLabel = switch (_selectedDamageType) {
      'minor' => 'Tipe: Titik',
      'major' => 'Tipe: Ruas',
      _ => 'Tipe: Semua',
    };

    final hasActiveSubFilter = _selectedCategoryFilter != null ||
        _selectedDamageType != 'ALL' ||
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
          // 1. Segmented Scope Switch (Semua Tugas / Tugas Regu)
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: AppColors.controlFill,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Row(
              children: [
                _buildScopePill('Semua Tugas', 'ALL'),
                const SizedBox(width: 4),
                _buildScopePill(_myTeam != null ? 'Tugas Regu' : 'Tugas Saya', 'MY'),
              ],
            ),
          ),
          const SizedBox(height: 11),

          // 2. Search Bar Kontras Tinggi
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

          // 3. Custom Animated Dropdowns Kontras Tinggi + Reset
          Row(
            children: [
              Expanded(
                child: SiAppikDropdown<int?>(
                  value: _selectedCategoryFilter,
                  buttonLabel: selectedCategoryLabel,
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
                  value: _selectedDamageType,
                  buttonLabel: selectedDamageTypeLabel,
                  isActive: _selectedDamageType != 'ALL',
                  surfaceColor: AppColors.controlFill,
                  options: damageTypeOptions,
                  onSelected: (val) => setState(() {
                    _selectedDamageType = val;
                    _currentPage = 1;
                  }),
                ),
              ),
              if (hasActiveSubFilter) ...[
                const SizedBox(width: 8),
                Tooltip(
                  message: 'Reset Filter',
                  child: InkWell(
                    onTap: () {
                      _searchController.clear();
                      setState(() {
                        _searchQuery = '';
                        _selectedCategoryFilter = null;
                        _selectedDamageType = 'ALL';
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

  Widget _buildScopePill(String label, String scopeVal) {
    final isActive = _taskScope == scopeVal;
    return Expanded(
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () {
          if (_taskScope != scopeVal) {
            setState(() {
              _taskScope = scopeVal;
              _currentPage = 1;
            });
            _fetchTasks();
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

  /// Kartu Petak 1:1 Web SI-APPIK (foto header, status pill, kode pill, tombol biru Lihat Detail)
  Widget _buildTaskGridCard(ComplaintModel task) {
    final thumb = task.photos.isNotEmpty ? AppConfig.fixMediaUrl(task.photos.first) : null;

    return Container(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: task.id)),
        ).then((_) => _fetchTasks()),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(
              height: 102,
              width: double.infinity,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  if (thumb != null)
                    Image.network(
                      thumb,
                      fit: BoxFit.cover,
                      cacheWidth: 260,
                      gaplessPlayback: true,
                      filterQuality: FilterQuality.low,
                      errorBuilder: (_, __, ___) => Container(
                        color: AppColors.inputFill,
                        child: const Icon(LucideIcons.image, size: 24, color: AppColors.textMuted),
                      ),
                    )
                  else
                    Container(
                      color: AppColors.inputFill,
                      child: const Icon(LucideIcons.image, size: 24, color: AppColors.textMuted),
                    ),
                  Positioned(
                    top: 7,
                    left: 7,
                    child: StatusBadge(status: task.status, compact: true),
                  ),
                  Positioned(
                    top: 7,
                    right: 7,
                    child: V2TicketCodeChip(code: task.publicCode, dark: true),
                  ),
                ],
              ),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(11),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          task.title,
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
                          task.address,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 10.5,
                            color: AppColors.textSecondary,
                          ),
                        ),
                        const SizedBox(height: 6),
                        V2DamageTypeChip(damageType: task.damageType),
                      ],
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      height: 32,
                      child: ElevatedButton(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: task.id)),
                        ).then((_) => _fetchTasks()),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: EdgeInsets.zero,
                          shape: const StadiumBorder(),
                        ),
                        child: Text(
                          'Lihat Detail',
                          style: GoogleFonts.plusJakartaSans(fontSize: 11, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTaskCard(ComplaintModel task) {
    final isRevision = task.status == 'REVISION_REQUIRED';
    final canStart = task.status == 'DISPATCHED' || task.status == 'VERIFIED';
    final isWorking = task.status == 'IN_PROGRESS';
    final isWaiting = task.status == 'WAITING_VERIFICATION';
    final isCompleted = ['COMPLETED', 'CLOSED'].contains(task.status);

    final hasSpecificAssignment = task.teamId != null || task.assignedOfficerId != null;
    final isMyTeamAssigned = _myTeam != null && task.teamId != null && task.teamId == _myTeam!['id'];
    final isMyAccountAssigned = _currentUser != null && task.assignedOfficerId != null && task.assignedOfficerId == _currentUser!.id;
    final isAssignedToMeOrMyTeam = isMyTeamAssigned || isMyAccountAssigned || !hasSpecificAssignment;
    final isAssignedToOtherTeam = task.teamId != null && (_myTeam == null || task.teamId != _myTeam!['id']);

    final canUploadRevision = isRevision && isAssignedToMeOrMyTeam;
    final canUploadFinish = isWorking && isAssignedToMeOrMyTeam;

    bool isStartAllowed = true;
    String? startBlockedReason;

    if (canStart) {
      if (isAssignedToOtherTeam) {
        isStartAllowed = false;
        startBlockedReason = 'Ditugaskan ke ${task.teamName ?? "Regu Lain"}';
      } else if (_dispatchMode == 'OPERATOR_ONLY') {
        if (isAssignedToMeOrMyTeam) {
          isStartAllowed = true;
        } else {
          isStartAllowed = false;
          startBlockedReason = 'Menunggu penunjukan regu oleh Operator Dinas';
        }
      } else {
        isStartAllowed = true;
      }
    }

    final thumb = task.photos.isNotEmpty ? AppConfig.fixMediaUrl(task.photos.first) : null;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          InkWell(
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => ComplaintDetailScreen(complaintId: task.id)),
            ).then((_) => _fetchTasks()),
            borderRadius: const BorderRadius.vertical(top: Radius.circular(18)),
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
                      StatusBadge(status: task.status, compact: true),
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
                  if (isRevision && task.revisionNotes != null && task.revisionNotes!.trim().isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      decoration: BoxDecoration(
                        color: AppColors.warningTint,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(LucideIcons.messageSquareWarning, size: 14, color: AppColors.statusInProgress),
                          const SizedBox(width: 7),
                          Expanded(
                            child: Text(
                              'Catatan Revisi: ${task.revisionNotes}',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 11.5,
                                color: AppColors.textBody,
                                fontWeight: FontWeight.w600,
                                height: 1.35,
                              ),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  if (!isCompleted && task.deadlineHuman != null) ...[
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        const Icon(LucideIcons.calendarClock, size: 12, color: AppColors.textSecondary),
                        const SizedBox(width: 5),
                        Text(
                          'Tenggat SLA: ${task.deadlineHuman}',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 11,
                            color: AppColors.textSecondary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),

          const Divider(height: 1, color: AppColors.divider),
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
            child: Row(
              children: [
                if (isRevision) ...[
                  if (canUploadRevision)
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => _submitResolutionWithPhoto(task),
                        icon: const Icon(LucideIcons.camera, size: 15),
                        label: Text(
                          'Perbaiki & Kirim Ulang Bukti',
                          style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.statusInProgress,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                        ),
                      ),
                    )
                  else
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                        decoration: BoxDecoration(
                          color: AppColors.warningTint,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(LucideIcons.lock, size: 13, color: AppColors.statusInProgress),
                            const SizedBox(width: 6),
                            Flexible(
                              child: Text(
                                'Perbaikan Khusus ${task.teamName ?? "Regu Lain"}',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.statusInProgress,
                                ),
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                ] else if (canStart) ...[
                  if (isStartAllowed)
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () => _startWork(task),
                        icon: const Icon(LucideIcons.play, size: 15),
                        label: Text(
                          'Mulai Kerja Lapangan',
                          style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                        ),
                      ),
                    )
                  else
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                        decoration: BoxDecoration(
                          color: AppColors.inputFill,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(LucideIcons.lock, size: 13, color: AppColors.textSecondary),
                            const SizedBox(width: 6),
                            Flexible(
                              child: Text(
                                startBlockedReason ?? 'Penugasan Khusus Operator',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.textSecondary,
                                ),
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                ],
                if (isWorking) ...[
                  if (canUploadFinish) ...[
                    Expanded(
                      flex: 2,
                      child: TextButton.icon(
                        onPressed: () => _openNavigation(task.latitude, task.longitude),
                        icon: const Icon(LucideIcons.navigation, size: 14),
                        label: Text(
                          'Rute',
                          style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700),
                        ),
                        style: TextButton.styleFrom(
                          foregroundColor: AppColors.primary,
                          backgroundColor: AppColors.primaryContainer,
                          shape: const StadiumBorder(),
                          padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 10),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      flex: 3,
                      child: ElevatedButton.icon(
                        onPressed: () => _submitResolutionWithPhoto(task),
                        icon: const Icon(LucideIcons.camera, size: 15),
                        label: Text(
                          'Kirim Bukti',
                          style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.navy,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                          padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 12),
                        ),
                      ),
                    ),
                  ] else
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                        decoration: BoxDecoration(
                          color: AppColors.inputFill,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(LucideIcons.lock, size: 13, color: AppColors.textSecondary),
                            const SizedBox(width: 6),
                            Flexible(
                              child: Text(
                                'Dikerjakan oleh ${task.teamName ?? "Regu Lain"}',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.textSecondary,
                                ),
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                ],
                if (isWaiting)
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                      decoration: BoxDecoration(
                        color: AppColors.primaryContainer,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(LucideIcons.clock, size: 14, color: AppColors.primary),
                          const SizedBox(width: 6),
                          Text(
                            'Menunggu Validasi',
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 12,
                              color: AppColors.primary,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                if (isCompleted)
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 12),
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
                              'Tuntas & Tervalidasi',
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
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
