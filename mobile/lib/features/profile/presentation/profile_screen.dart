import 'dart:io';
import 'package:flutter/foundation.dart' show kIsWeb, Uint8List;
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../core/media/media_service.dart';
import '../../../core/network/api_client.dart';
import '../../../core/utils/phone_validator.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/formatted_markdown_text.dart';
import '../../../shared/widgets/siappik_logo.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';
import '../../auth/presentation/login_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final AuthService _authService = AuthService();
  final MediaService _mediaService = MediaService();
  UserModel? _user;
  Map<String, dynamic>? _myTeam;
  String _currentBaseUrl = AppConfig.defaultBaseUrl;

  bool get _isGuest => _user?.role == 'TAMU' || _user?.isAnonymous == true;
  bool get _isFieldUser => _user?.isFieldUser == true;

  bool get _isFieldSupervisor {
    if (_user?.role == 'PENGAWAS' || _user?.isFieldSupervisor == true) return true;
    if (_myTeam != null) {
      if (_myTeam!['is_leader'] == true) return true;
      final leaderId = _myTeam!['leader_id'];
      if (leaderId != null && _user != null && leaderId.toString() == _user!.id.toString()) {
        return true;
      }
    }
    return false;
  }

  String get _fieldRoleLabel => _isFieldSupervisor ? 'Pengawas Lapangan' : 'Personil Lapangan';

  String get _displayRoleLabel {
    if (_isFieldUser) return _fieldRoleLabel;
    if (_isGuest) return 'Tamu';
    return 'Warga';
  }

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    final user = await _authService.getCurrentUser();
    final url = await AppConfig.getBaseUrl();
    if (!mounted) return;
    setState(() {
      _user = user;
      _currentBaseUrl = url;
    });

    if (user?.isFieldUser == true) {
      try {
        final res = await ApiClient().dio.get('/field-tasks', queryParameters: {'per_page': 1});
        if (res.statusCode == 200 && res.data['data'] != null) {
          final summary = res.data['data']['summary'];
          if (mounted && summary != null && summary['my_team'] != null) {
            setState(() {
              _myTeam = summary['my_team'];
            });
          }
        }
      } catch (_) {}
    }
  }

  // ─── Reusable Helpers untuk Sheet & Input Bersih ───────────────────────────

  InputDecoration _sheetFieldDecoration({
    required String hint,
    required IconData prefixIcon,
    String? errorText,
    Widget? suffixIcon,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textSecondary),
      prefixIcon: Icon(prefixIcon, size: 17, color: AppColors.primary),
      suffixIcon: suffixIcon,
      errorText: errorText,
      errorMaxLines: 2,
      filled: true,
      fillColor: AppColors.controlFill,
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

  Widget _buildSheetHeader({
    required BuildContext ctx,
    required IconData icon,
    required String title,
    required String subtitle,
    Color iconColor = AppColors.primary,
    Color iconBg = AppColors.primaryContainer,
  }) {
    return Column(
      children: [
        Center(
          child: Container(
            width: 40,
            height: 4,
            decoration: BoxDecoration(
              color: const Color(0xFFCBD5E1),
              borderRadius: BorderRadius.circular(999),
            ),
          ),
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: iconBg,
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: iconColor, size: 19),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: GoogleFonts.outfit(
                      fontSize: 17,
                      fontWeight: FontWeight.w700,
                      color: AppColors.navy,
                    ),
                  ),
                  const SizedBox(height: 1),
                  Text(
                    subtitle,
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            InkWell(
              onTap: () => Navigator.pop(ctx),
              borderRadius: BorderRadius.circular(999),
              child: Container(
                width: 34,
                height: 34,
                decoration: const BoxDecoration(
                  color: AppColors.controlFill,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.x, size: 17, color: AppColors.textPrimary),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildErrorBanner(String message, VoidCallback onDismiss) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: AppColors.errorTint,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(LucideIcons.alertCircle, color: AppColors.statusRejected, size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppColors.statusRejected,
                height: 1.4,
              ),
            ),
          ),
          const SizedBox(width: 6),
          GestureDetector(
            onTap: onDismiss,
            child: const Icon(LucideIcons.x, color: AppColors.statusRejected, size: 16),
          ),
        ],
      ),
    );
  }

  // ─── 1. Foto Profil Picker & Preview ───────────────────────────────────────

  Future<void> _showPhotoPickerSheet() async {
    if (_isGuest) {
      showV2Toast(
        context,
        message: 'Masuk dengan akun terdaftar untuk mengganti foto profil.',
        type: V2ToastType.warning,
      );
      return;
    }

    await showModalBottomSheet(
      context: context,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              _buildSheetHeader(
                ctx: ctx,
                icon: LucideIcons.camera,
                title: 'Foto Profil',
                subtitle: 'Pilih sumber foto untuk profil Anda',
              ),
              const SizedBox(height: 18),
              Container(
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(16),
                ),
                clipBehavior: Clip.antiAlias,
                child: Material(
                  color: Colors.transparent,
                  child: Column(
                    children: [
                      ListTile(
                        leading: Container(
                          width: 38,
                          height: 38,
                          decoration: const BoxDecoration(
                            color: AppColors.primaryContainer,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(LucideIcons.camera, color: AppColors.primary, size: 18),
                        ),
                        title: Text(
                          'Ambil Foto dari Kamera',
                          style: GoogleFonts.plusJakartaSans(
                            fontWeight: FontWeight.w700,
                            fontSize: 13.5,
                            color: AppColors.textPrimary,
                          ),
                        ),
                        onTap: () async {
                          Navigator.pop(ctx);
                          final file = await _mediaService.takePhoto();
                          if (file != null) {
                            final bytes = await file.readAsBytes();
                            await _handleUpdateAvatar(file.path, avatarBytes: bytes);
                          }
                        },
                      ),
                      const Divider(height: 1, indent: 66, color: Color(0xFFD9E4F2)),
                      ListTile(
                        leading: Container(
                          width: 38,
                          height: 38,
                          decoration: const BoxDecoration(
                            color: AppColors.primaryContainer,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(LucideIcons.image, color: AppColors.primary, size: 18),
                        ),
                        title: Text(
                          'Pilih dari Galeri',
                          style: GoogleFonts.plusJakartaSans(
                            fontWeight: FontWeight.w700,
                            fontSize: 13.5,
                            color: AppColors.textPrimary,
                          ),
                        ),
                        onTap: () async {
                          Navigator.pop(ctx);
                          final file = await _mediaService.pickFromGallery();
                          if (file != null) {
                            final bytes = await file.readAsBytes();
                            await _handleUpdateAvatar(file.path, avatarBytes: bytes);
                          }
                        },
                      ),
                      if (_user?.avatar != null && _user!.avatar!.isNotEmpty) ...[
                        const Divider(height: 1, indent: 66, color: Color(0xFFD9E4F2)),
                        ListTile(
                          leading: Container(
                            width: 38,
                            height: 38,
                            decoration: const BoxDecoration(
                              color: AppColors.errorTint,
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(LucideIcons.trash2, color: AppColors.statusRejected, size: 18),
                          ),
                          title: Text(
                            'Hapus Foto Profil',
                            style: GoogleFonts.plusJakartaSans(
                              fontWeight: FontWeight.w700,
                              fontSize: 13.5,
                              color: AppColors.statusRejected,
                            ),
                          ),
                          onTap: () async {
                            Navigator.pop(ctx);
                            await _handleUpdateAvatar('');
                          },
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showAvatarPreviewDialog() {
    final avatar = _user?.avatar;
    final hasAvatar = avatar != null && avatar.isNotEmpty;

    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        insetPadding: const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
        child: Padding(
          padding: const EdgeInsets.all(22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Foto Profil',
                    style: GoogleFonts.outfit(
                      fontWeight: FontWeight.w700,
                      fontSize: 17,
                      color: AppColors.navy,
                    ),
                  ),
                  InkWell(
                    onTap: () => Navigator.pop(ctx),
                    borderRadius: BorderRadius.circular(999),
                    child: Container(
                      width: 32,
                      height: 32,
                      decoration: const BoxDecoration(
                        color: AppColors.controlFill,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(LucideIcons.x, size: 16, color: AppColors.textPrimary),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              Container(
                padding: const EdgeInsets.all(5),
                decoration: const BoxDecoration(
                  color: AppColors.primaryContainer,
                  shape: BoxShape.circle,
                ),
                child: _buildAvatarWidget(size: 62),
              ),
              const SizedBox(height: 14),
              Text(
                _user?.name ?? 'Pengguna',
                textAlign: TextAlign.center,
                style: GoogleFonts.outfit(
                  fontWeight: FontWeight.w700,
                  fontSize: 17.5,
                  color: AppColors.navy,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                _displayRoleLabel,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(height: 20),
              if (!_isGuest)
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () {
                          Navigator.pop(ctx);
                          _showPhotoPickerSheet();
                        },
                        icon: const Icon(LucideIcons.camera, size: 16),
                        label: Text(
                          hasAvatar ? 'Ganti Foto' : 'Unggah Foto',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: const StadiumBorder(),
                        ),
                      ),
                    ),
                    if (hasAvatar) ...[
                      const SizedBox(width: 10),
                      TextButton(
                        onPressed: () {
                          Navigator.pop(ctx);
                          _handleUpdateAvatar('');
                        },
                        style: TextButton.styleFrom(
                          backgroundColor: AppColors.errorTint,
                          foregroundColor: AppColors.statusRejected,
                          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 16),
                          shape: const StadiumBorder(),
                        ),
                        child: Text(
                          'Hapus',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                      ),
                    ],
                  ],
                )
              else
                SizedBox(
                  width: double.infinity,
                  child: TextButton(
                    onPressed: () => Navigator.pop(ctx),
                    style: TextButton.styleFrom(
                      backgroundColor: AppColors.controlFill,
                      foregroundColor: AppColors.textPrimary,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: const StadiumBorder(),
                    ),
                    child: Text(
                      'Tutup',
                      style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _handleUpdateAvatar(String avatarPath, {Uint8List? avatarBytes}) async {
    if (_user == null) return;
    final isDeleting = avatarPath.isEmpty || avatarPath == 'DELETE';
    final res = await _authService.updateProfile(
      name: _user!.name,
      email: _user!.email,
      avatar: isDeleting ? 'DELETE' : avatarPath,
      avatarBytes: isDeleting ? null : avatarBytes,
    );
    if (res['success'] == true) {
      setState(() {
        if (isDeleting) {
          _user = _user?.copyWith(clearAvatar: true);
        } else {
          _user = res['user'] ?? _user?.copyWith(avatar: avatarPath);
        }
      });
      if (mounted) {
        showV2Toast(
          context,
          message: isDeleting ? 'Foto profil dihapus' : 'Foto profil diperbarui',
          type: V2ToastType.success,
        );
      }
    } else if (mounted) {
      showV2Toast(
        context,
        message: res['message'] ?? 'Gagal memperbarui foto profil.',
        type: V2ToastType.error,
      );
    }
  }

  // ─── 2A. Edit Profil (TERPISAH dari Kata Sandi — Ringkas 3 Field) ───────────

  Future<void> _showEditProfileModal() async {
    if (_isGuest) {
      showV2Toast(
        context,
        message: 'Masuk dengan akun terdaftar untuk mengubah profil.',
        type: V2ToastType.warning,
      );
      return;
    }

    final nameCtrl = TextEditingController(text: _user?.name ?? '');
    final emailCtrl = TextEditingController(text: _user?.email ?? '');
    final phoneCtrl = TextEditingController(text: _user?.phone ?? '');
    bool isSaving = false;
    String? phoneFeedback;
    bool? isPhoneValid;
    String? generalError;
    String? nameError;
    String? emailError;

    if (phoneCtrl.text.isNotEmpty) {
      final initialCheck = PhoneValidator.validate(phoneCtrl.text, isRequired: false);
      phoneFeedback = initialCheck.message;
      isPhoneValid = initialCheck.isValid;
    } else {
      phoneFeedback = 'Contoh: 081234567890 (10–13 digit)';
      isPhoneValid = null;
    }

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (context, setModalState) => SafeArea(
          child: Padding(
            padding: EdgeInsets.only(
              left: 20,
              right: 20,
              top: 14,
              bottom: MediaQuery.of(context).viewInsets.bottom + 20,
            ),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildSheetHeader(
                    ctx: ctx,
                    icon: LucideIcons.userPen,
                    title: 'Edit Profil',
                    subtitle: 'Perbarui nama, email, dan nomor WhatsApp Anda',
                  ),
                  const SizedBox(height: 20),

                  if (generalError != null)
                    _buildErrorBanner(
                      generalError!,
                      () => setModalState(() => generalError = null),
                    ),

                  Text(
                    'Nama Lengkap',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: nameCtrl,
                    style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                    onChanged: (_) {
                      if (nameError != null || generalError != null) {
                        setModalState(() {
                          nameError = null;
                          generalError = null;
                        });
                      }
                    },
                    decoration: _sheetFieldDecoration(
                      hint: 'Masukkan nama lengkap Anda',
                      prefixIcon: LucideIcons.user,
                      errorText: nameError,
                    ),
                  ),
                  const SizedBox(height: 14),

                  Text(
                    'Alamat Email',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: emailCtrl,
                    keyboardType: TextInputType.emailAddress,
                    style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                    onChanged: (_) {
                      if (emailError != null || generalError != null) {
                        setModalState(() {
                          emailError = null;
                          generalError = null;
                        });
                      }
                    },
                    decoration: _sheetFieldDecoration(
                      hint: 'contoh@email.com',
                      prefixIcon: LucideIcons.mail,
                      errorText: emailError,
                    ),
                  ),
                  const SizedBox(height: 14),

                  Text(
                    'Nomor WhatsApp / HP',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: phoneCtrl,
                    keyboardType: TextInputType.phone,
                    style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                    onChanged: (val) {
                      if (val.trim().isEmpty) {
                        setModalState(() {
                          phoneFeedback = 'Contoh: 081234567890 (10–13 digit)';
                          isPhoneValid = null;
                          generalError = null;
                        });
                        return;
                      }
                      final res = PhoneValidator.validate(val, isRequired: false);
                      setModalState(() {
                        phoneFeedback = res.message;
                        isPhoneValid = res.isValid;
                        generalError = null;
                      });
                    },
                    decoration: _sheetFieldDecoration(
                      hint: '08xxxxxxxxxx',
                      prefixIcon: LucideIcons.phone,
                    ),
                  ),
                  if (phoneFeedback != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 6, left: 4),
                      child: Row(
                        children: [
                          if (isPhoneValid != null) ...[
                            Icon(
                              isPhoneValid == true ? LucideIcons.checkCircle2 : LucideIcons.alertCircle,
                              size: 13,
                              color: isPhoneValid == true
                                  ? AppColors.statusCompleted
                                  : AppColors.statusRejected,
                            ),
                            const SizedBox(width: 5),
                          ],
                          Expanded(
                            child: Text(
                              phoneFeedback!,
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w600,
                                color: isPhoneValid == true
                                    ? AppColors.statusCompleted
                                    : (isPhoneValid == false
                                        ? AppColors.statusRejected
                                        : AppColors.textSecondary),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  const SizedBox(height: 22),

                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: isSaving
                          ? null
                          : () async {
                              final name = nameCtrl.text.trim();
                              final email = emailCtrl.text.trim();
                              final phone = phoneCtrl.text.trim();

                              setModalState(() {
                                generalError = null;
                                nameError = null;
                                emailError = null;
                              });

                              if (name.isEmpty) {
                                setModalState(() => nameError = 'Nama lengkap wajib diisi.');
                                return;
                              }
                              if (email.isEmpty || !email.contains('@')) {
                                setModalState(() => emailError = 'Format email tidak valid.');
                                return;
                              }

                              String? validatedPhone;
                              if (phone.isNotEmpty) {
                                final validation = PhoneValidator.validate(phone, isRequired: true);
                                if (!validation.isValid) {
                                  setModalState(() {
                                    phoneFeedback = validation.message;
                                    isPhoneValid = false;
                                    generalError = validation.message ?? 'Format nomor HP tidak valid.';
                                  });
                                  return;
                                }
                                validatedPhone = validation.normalized;
                              }

                              setModalState(() => isSaving = true);

                              if (validatedPhone != null) {
                                final checkRes = await _authService.checkPhone(validatedPhone, userId: _user?.id);
                                if (checkRes['registered'] == true) {
                                  setModalState(() {
                                    isSaving = false;
                                    phoneFeedback = checkRes['message'] ?? 'Nomor ini sudah digunakan akun lain.';
                                    isPhoneValid = false;
                                    generalError = phoneFeedback;
                                  });
                                  return;
                                }
                              }

                              double? deviceLat;
                              double? deviceLon;
                              try {
                                final lastPos = await Geolocator.getLastKnownPosition();
                                if (lastPos != null) {
                                  deviceLat = lastPos.latitude;
                                  deviceLon = lastPos.longitude;
                                }
                              } catch (_) {}

                              final res = await _authService.updateProfile(
                                name: name,
                                email: email,
                                phone: validatedPhone,
                                latitude: deviceLat,
                                longitude: deviceLon,
                              );

                              setModalState(() => isSaving = false);

                              if (res['success'] == true) {
                                setState(() {
                                  _user = res['user'] ?? _user?.copyWith(name: name, email: email, phone: phone);
                                });
                                if (ctx.mounted) Navigator.pop(ctx);
                                if (mounted) {
                                  showV2Toast(
                                    this.context,
                                    message: 'Profil berhasil diperbarui!',
                                    type: V2ToastType.success,
                                  );
                                }
                              } else {
                                setModalState(() {
                                  generalError = res['message'] as String? ?? 'Gagal menyimpan perubahan profil.';
                                });
                              }
                            },
                      icon: isSaving
                          ? const SizedBox(
                              width: 17,
                              height: 17,
                              child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                            )
                          : const Icon(LucideIcons.check, size: 17),
                      label: Text(
                        isSaving ? 'Menyimpan...' : 'Simpan Profil',
                        style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 14),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        shape: const StadiumBorder(),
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

  // ─── 2B. Ubah Kata Sandi (MODAL TERPISAH + Checklist Interaktif Ramah) ─────

  Future<void> _showChangePasswordModal() async {
    if (_isGuest) {
      showV2Toast(
        context,
        message: 'Masuk dengan akun terdaftar untuk mengubah kata sandi.',
        type: V2ToastType.warning,
      );
      return;
    }

    final currentPassCtrl = TextEditingController();
    final newPassCtrl = TextEditingController();
    final confirmPassCtrl = TextEditingController();
    bool isSaving = false;
    bool obscureCurrent = true;
    bool obscureNew = true;
    bool obscureConfirm = true;
    String? generalError;
    String? currentError;
    String? newError;
    String? confirmError;

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (context, setModalState) {
          final draftPass = newPassCtrl.text;
          final hasMinLen = draftPass.length >= 8;
          final hasCase = RegExp(r'[A-Z]').hasMatch(draftPass) && RegExp(r'[a-z]').hasMatch(draftPass);
          final hasDigit = RegExp(r'[0-9]').hasMatch(draftPass);

          return SafeArea(
            child: Padding(
              padding: EdgeInsets.only(
                left: 20,
                right: 20,
                top: 14,
                bottom: MediaQuery.of(context).viewInsets.bottom + 20,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildSheetHeader(
                      ctx: ctx,
                      icon: LucideIcons.keyRound,
                      title: 'Ubah Kata Sandi',
                      subtitle: 'Jaga keamanan akun Anda dengan sandi yang kuat',
                    ),
                    const SizedBox(height: 20),

                    if (generalError != null)
                      _buildErrorBanner(
                        generalError!,
                        () => setModalState(() => generalError = null),
                      ),

                    Text(
                      'Kata Sandi Saat Ini',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: currentPassCtrl,
                      obscureText: obscureCurrent,
                      style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                      onChanged: (_) {
                        if (currentError != null || generalError != null) {
                          setModalState(() {
                            currentError = null;
                            generalError = null;
                          });
                        }
                      },
                      decoration: _sheetFieldDecoration(
                        hint: 'Masukkan kata sandi lama Anda',
                        prefixIcon: LucideIcons.keyRound,
                        errorText: currentError,
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureCurrent ? LucideIcons.eyeOff : LucideIcons.eye,
                            size: 17,
                            color: AppColors.textSecondary,
                          ),
                          onPressed: () => setModalState(() => obscureCurrent = !obscureCurrent),
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),

                    Text(
                      'Kata Sandi Baru',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: newPassCtrl,
                      obscureText: obscureNew,
                      style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                      onChanged: (_) => setModalState(() {
                        newError = null;
                        generalError = null;
                      }),
                      decoration: _sheetFieldDecoration(
                        hint: 'Buat kata sandi baru',
                        prefixIcon: LucideIcons.lock,
                        errorText: newError,
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureNew ? LucideIcons.eyeOff : LucideIcons.eye,
                            size: 17,
                            color: AppColors.textSecondary,
                          ),
                          onPressed: () => setModalState(() => obscureNew = !obscureNew),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),

                    // Checklist Syarat Sandi Interaktif (Jernih & Tidak Membingungkan)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      decoration: BoxDecoration(
                        color: AppColors.background,
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Column(
                        children: [
                          _buildPasswordRuleRow('Minimal 8 karakter', hasMinLen),
                          const SizedBox(height: 5),
                          _buildPasswordRuleRow('Huruf besar dan huruf kecil (A–z)', hasCase),
                          const SizedBox(height: 5),
                          _buildPasswordRuleRow('Minimal 1 angka (0–9)', hasDigit),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),

                    Text(
                      'Ulangi Kata Sandi Baru',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: confirmPassCtrl,
                      obscureText: obscureConfirm,
                      style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                      onChanged: (_) {
                        if (confirmError != null || generalError != null) {
                          setModalState(() {
                            confirmError = null;
                            generalError = null;
                          });
                        }
                      },
                      decoration: _sheetFieldDecoration(
                        hint: 'Ketik ulang kata sandi baru',
                        prefixIcon: LucideIcons.lockKeyhole,
                        errorText: confirmError,
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureConfirm ? LucideIcons.eyeOff : LucideIcons.eye,
                            size: 17,
                            color: AppColors.textSecondary,
                          ),
                          onPressed: () => setModalState(() => obscureConfirm = !obscureConfirm),
                        ),
                      ),
                    ),
                    const SizedBox(height: 22),

                    SizedBox(
                      width: double.infinity,
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: isSaving
                            ? null
                            : () async {
                                final currentPass = currentPassCtrl.text.trim();
                                final newPass = newPassCtrl.text.trim();
                                final confirmPass = confirmPassCtrl.text.trim();

                                setModalState(() {
                                  generalError = null;
                                  currentError = null;
                                  newError = null;
                                  confirmError = null;
                                });

                                if (currentPass.isEmpty) {
                                  setModalState(() => currentError = 'Masukkan kata sandi saat ini terlebih dahulu.');
                                  return;
                                }
                                if (newPass.length < 8) {
                                  setModalState(() => newError = 'Kata sandi baru minimal 8 karakter.');
                                  return;
                                }
                                if (!RegExp(r'[A-Z]').hasMatch(newPass) || !RegExp(r'[a-z]').hasMatch(newPass)) {
                                  setModalState(() => newError = 'Gunakan kombinasi huruf besar dan kecil.');
                                  return;
                                }
                                if (!RegExp(r'[0-9]').hasMatch(newPass)) {
                                  setModalState(() => newError = 'Sertakan minimal 1 angka (0–9).');
                                  return;
                                }
                                if (newPass.toLowerCase() == 'password') {
                                  setModalState(() => newError = 'Tidak boleh memakai sandi umum "password".');
                                  return;
                                }
                                if (newPass == currentPass) {
                                  setModalState(() => newError = 'Kata sandi baru harus berbeda dari yang lama.');
                                  return;
                                }
                                if (newPass != confirmPass) {
                                  setModalState(() => confirmError = 'Ulangi kata sandi tidak sama.');
                                  return;
                                }

                                if (_user == null) return;
                                setModalState(() => isSaving = true);

                                final res = await _authService.updateProfile(
                                  name: _user!.name,
                                  email: _user!.email,
                                  phone: _user!.phone,
                                  currentPassword: currentPass,
                                  password: newPass,
                                );

                                setModalState(() => isSaving = false);

                                if (res['success'] == true) {
                                  if (ctx.mounted) Navigator.pop(ctx);
                                  if (mounted) {
                                    showV2Toast(
                                      this.context,
                                      message: 'Kata sandi berhasil diperbarui!',
                                      type: V2ToastType.success,
                                    );
                                  }
                                } else {
                                  final serverMsg = res['message'] as String? ?? 'Gagal memperbarui kata sandi.';
                                  setModalState(() {
                                    if (serverMsg.toLowerCase().contains('saat ini') ||
                                        serverMsg.toLowerCase().contains('salah') ||
                                        serverMsg.toLowerCase().contains('tidak cocok')) {
                                      currentError = 'Kata sandi saat ini tidak cocok.';
                                    } else {
                                      generalError = serverMsg;
                                    }
                                  });
                                }
                              },
                        icon: isSaving
                            ? const SizedBox(
                                width: 17,
                                height: 17,
                                child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                              )
                            : const Icon(LucideIcons.shieldCheck, size: 17),
                        label: Text(
                          isSaving ? 'Memperbarui...' : 'Perbarui Kata Sandi',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 14),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildPasswordRuleRow(String label, bool ok) {
    return Row(
      children: [
        Icon(
          ok ? LucideIcons.checkCircle2 : LucideIcons.circle,
          size: 14,
          color: ok ? AppColors.statusCompleted : AppColors.textMuted,
        ),
        const SizedBox(width: 8),
        Text(
          label,
          style: GoogleFonts.plusJakartaSans(
            fontSize: 11.5,
            fontWeight: ok ? FontWeight.w700 : FontWeight.w500,
            color: ok ? AppColors.statusCompleted : AppColors.textSecondary,
          ),
        ),
      ],
    );
  }

  // ─── 3. Kartu Identitas Akun (Clean, Jernih, Editorial Terang) ──────────────

  void _showAccountPreviewModal() {
    final isPetugas = _isFieldUser;
    final phoneText = (_user?.phone != null && _user!.phone!.isNotEmpty)
        ? _user!.phone!
        : 'Belum ditambahkan';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              _buildSheetHeader(
                ctx: ctx,
                icon: LucideIcons.idCard,
                title: 'Kartu Identitas',
                subtitle: isPetugas ? 'Identitas resmi $_fieldRoleLabel' : 'Identitas akun SI-APPIK',
              ),
              const SizedBox(height: 18),

              // Kartu Identitas Bersih & Jernih (Putih + Aksen Biru + Topografi Halus)
              Container(
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(22),
                  boxShadow: AppColors.cardShadow,
                ),
                clipBehavior: Clip.antiAlias,
                child: Column(
                  children: [
                    // Pita Aksen Biru Tipis di Sisi Atas
                    Container(
                      height: 5,
                      width: double.infinity,
                      color: _isGuest ? AppColors.textSecondary : AppColors.primary,
                    ),
                    Stack(
                      children: [
                        const Positioned.fill(
                          child: TopographicContourBackground(strokeColor: AppColors.primary),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(18),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              // Baris Logo SI-APPIK & Badge Status Aktif
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  const SiAppikLogo.dark(height: 24),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: _isGuest ? AppColors.textSecondary : AppColors.statusCompleted,
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          _isGuest ? LucideIcons.userX : LucideIcons.badgeCheck,
                                          color: Colors.white,
                                          size: 12,
                                        ),
                                        const SizedBox(width: 4),
                                        Text(
                                          _isGuest ? 'Tamu' : 'Aktif',
                                          style: GoogleFonts.plusJakartaSans(
                                            color: Colors.white,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 18),

                              // Avatar + Identitas Utama
                              Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(3),
                                    decoration: const BoxDecoration(
                                      color: AppColors.surface,
                                      shape: BoxShape.circle,
                                    ),
                                    child: _buildAvatarWidget(size: 30),
                                  ),
                                  const SizedBox(width: 14),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          _user?.name ?? (isPetugas ? _fieldRoleLabel : 'Warga Kabupaten'),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: GoogleFonts.outfit(
                                            fontSize: 18,
                                            fontWeight: FontWeight.w700,
                                            color: AppColors.navy,
                                          ),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          _user?.email ?? '-',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: GoogleFonts.plusJakartaSans(
                                            fontSize: 12,
                                            color: AppColors.textSecondary,
                                          ),
                                        ),
                                        const SizedBox(height: 4),
                                        Row(
                                          children: [
                                            const Icon(LucideIcons.phone, size: 11.5, color: AppColors.primary),
                                            const SizedBox(width: 5),
                                            Text(
                                              phoneText,
                                              style: GoogleFonts.plusJakartaSans(
                                                fontSize: 11.5,
                                                fontWeight: FontWeight.w600,
                                                color: AppColors.textBody,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 16),

                              // Kotak Metadata Bersih (Putih di atas Soft Ice)
                              Container(
                                padding: const EdgeInsets.all(13),
                                decoration: BoxDecoration(
                                  color: AppColors.surface,
                                  borderRadius: BorderRadius.circular(14),
                                ),
                                child: Column(
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: _buildIdMetaCell(
                                            label: 'Peran Akun',
                                            value: _displayRoleLabel,
                                          ),
                                        ),
                                        Container(
                                          width: 1,
                                          height: 28,
                                          color: const Color(0xFFDCE6F2),
                                        ),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: _buildIdMetaCell(
                                            label: isPetugas ? 'Instansi' : 'Wilayah Layanan',
                                            value: isPetugas ? 'Dinas PUPR' : 'Kabupaten',
                                          ),
                                        ),
                                      ],
                                    ),
                                    if (isPetugas) ...[
                                      const SizedBox(height: 10),
                                      Container(height: 1, color: const Color(0xFFDCE6F2)),
                                      const SizedBox(height: 10),
                                      Row(
                                        children: [
                                          const Icon(LucideIcons.users, size: 14, color: AppColors.primary),
                                          const SizedBox(width: 8),
                                          Expanded(
                                            child: _buildIdMetaCell(
                                              label: 'Regu Penugasan',
                                              value: _myTeam != null
                                                  ? '${_myTeam!['name']}${_myTeam!['code'] != null ? ' (${_myTeam!['code']})' : ''}'
                                                  : 'Belum tergabung dalam regu',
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
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              SizedBox(
                width: double.infinity,
                height: 48,
                child: TextButton(
                  onPressed: () => Navigator.pop(ctx),
                  style: TextButton.styleFrom(
                    backgroundColor: AppColors.controlFill,
                    foregroundColor: AppColors.textPrimary,
                    shape: const StadiumBorder(),
                  ),
                  child: Text(
                    'Tutup',
                    style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildIdMetaCell({required String label, required String value}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.plusJakartaSans(
            fontSize: 10.5,
            fontWeight: FontWeight.w600,
            color: AppColors.textSecondary,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: GoogleFonts.outfit(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: AppColors.navy,
          ),
        ),
      ],
    );
  }

  // ─── 3B. Detail Regu Lapangan (Borderless & Bersih) ────────────────────────

  void _showTeamDetailModal() {
    if (_myTeam == null) return;

    final teamName = _myTeam!['name'] ?? 'Regu Lapangan';
    final teamCode = _myTeam!['code'] ?? 'REGU';
    final district = _myTeam!['district'] ?? 'Semua Kecamatan Kabupaten';
    final leaderName = _myTeam!['leader_name'] ?? '-';
    final leaderPhone = _myTeam!['leader_phone'] ?? '-';
    final membersCount = _myTeam!['members_count'] ?? 0;
    final List members = _myTeam!['members'] ?? [];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.78,
        minChildSize: 0.5,
        maxChildSize: 0.94,
        expand: false,
        builder: (context, scrollController) => Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: ListView(
            controller: scrollController,
            children: [
              _buildSheetHeader(
                ctx: ctx,
                icon: LucideIcons.users,
                title: 'Regu Lapangan',
                subtitle: 'Struktur tim dan anggota Dinas PUPR',
              ),
              const SizedBox(height: 18),

              // Kartu Ringkasan Regu (Terang Bersih)
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: AppColors.primary,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            teamCode,
                            style: GoogleFonts.plusJakartaSans(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: AppColors.primaryContainer,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            _fieldRoleLabel,
                            style: GoogleFonts.plusJakartaSans(
                              color: AppColors.primary,
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Text(
                      teamName,
                      style: GoogleFonts.outfit(
                        fontSize: 17.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.navy,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        const Icon(LucideIcons.mapPin, size: 13, color: AppColors.primary),
                        const SizedBox(width: 5),
                        Expanded(
                          child: Text(
                            'Wilayah: $district',
                            style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: _buildIdMetaCell(label: 'Pengawas / Ketua', value: leaderName),
                          ),
                          Container(width: 1, height: 26, color: const Color(0xFFDCE6F2)),
                          const SizedBox(width: 12),
                          Expanded(
                            child: _buildIdMetaCell(label: 'Jumlah Personil', value: '$membersCount Orang'),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              Text(
                'Daftar Anggota (${members.isNotEmpty ? members.length : membersCount})',
                style: GoogleFonts.outfit(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 10),

              if (members.isNotEmpty)
                ...members.map((m) {
                  final name = m['name'] ?? 'Personil Lapangan';
                  final rawRole = m['role']?.toString() ?? 'Personil Lapangan';
                  final isLeader = m['is_leader'] == true || rawRole == 'Ketua Regu';
                  final displayMemberRole = isLeader ? 'Pengawas' : 'Personil';
                  final phone = m['phone'] ?? '-';
                  final isMe = _user != null && m['user_id'] == _user!.id;

                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isMe ? AppColors.primaryContainer : AppColors.background,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Row(
                      children: [
                        CircleAvatar(
                          radius: 18,
                          backgroundColor: isLeader ? AppColors.primary : AppColors.controlFill,
                          child: Icon(
                            isLeader ? LucideIcons.shieldCheck : LucideIcons.hardHat,
                            size: 16,
                            color: isLeader ? Colors.white : AppColors.navy,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Flexible(
                                    child: Text(
                                      name,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: GoogleFonts.plusJakartaSans(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.textPrimary,
                                      ),
                                    ),
                                  ),
                                  if (isMe) ...[
                                    const SizedBox(width: 6),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                                      decoration: BoxDecoration(
                                        color: AppColors.primary,
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        'Anda',
                                        style: GoogleFonts.plusJakartaSans(
                                          color: Colors.white,
                                          fontSize: 9.5,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                              const SizedBox(height: 2),
                              Text(
                                phone,
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 11.5,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                          decoration: BoxDecoration(
                            color: AppColors.surface,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            displayMemberRole,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              color: isLeader ? AppColors.primary : AppColors.textBody,
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                })
              else
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: AppColors.background,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Row(
                    children: [
                      const CircleAvatar(
                        radius: 18,
                        backgroundColor: AppColors.primary,
                        child: Icon(LucideIcons.shieldCheck, size: 16, color: Colors.white),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              leaderName,
                              style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w700),
                            ),
                            Text(
                              leaderPhone,
                              style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                        decoration: BoxDecoration(
                          color: AppColors.primaryContainer,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          'Pengawas',
                          style: GoogleFonts.plusJakartaSans(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: AppColors.primary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 16),

              SizedBox(
                width: double.infinity,
                height: 48,
                child: TextButton(
                  onPressed: () => Navigator.pop(ctx),
                  style: TextButton.styleFrom(
                    backgroundColor: AppColors.controlFill,
                    foregroundColor: AppColors.textPrimary,
                    shape: const StadiumBorder(),
                  ),
                  child: Text(
                    'Tutup',
                    style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ─── 4. Panduan Penggunaan Aplikasi (Humanis, Jelas, Tanpa Jargon) ─────────

  void _showAppGuideModal() {
    final isPetugas = _isFieldUser;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.84,
        minChildSize: 0.55,
        maxChildSize: 0.94,
        expand: false,
        builder: (_, scrollController) => Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: ListView(
            controller: scrollController,
            children: [
              _buildSheetHeader(
                ctx: ctx,
                icon: isPetugas ? LucideIcons.hardHat : LucideIcons.bookOpen,
                title: isPetugas ? 'Panduan Lapangan' : 'Panduan Penggunaan',
                subtitle: isPetugas
                    ? 'Langkah kerja dan pelaporan bukti perbaikan'
                    : 'Langkah mudah melapor dan memantau perbaikan',
              ),
              const SizedBox(height: 18),

              if (isPetugas) ...[
                _buildGuideStep(
                  step: '1',
                  icon: LucideIcons.clipboardList,
                  title: 'Cek Semua Tugas',
                  content:
                      'Buka tab **Tugas** untuk melihat laporan yang ditugaskan ke regu Anda. Periksa foto awal, jenis kerusakan (**Titik** atau **Ruas**), serta alamat lokasi.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '2',
                  icon: LucideIcons.mapPin,
                  title: 'Buka Rute Menuju Lokasi',
                  content:
                      'Gunakan tab **Peta GIS** atau tombol **Rute Maps** pada kartu tugas untuk petunjuk arah tercepat ke lokasi kerusakan.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '3',
                  icon: LucideIcons.play,
                  title: 'Mulai Pekerjaan (Maks. 3 Tugas Aktif)',
                  content:
                      'Setibanya di lokasi, ketuk **Mulai Kerja Lapangan**. Setiap regu dibatasi maksimal **3 tugas aktif** bersamaan agar kualitas perbaikan tetap terjaga.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '4',
                  icon: LucideIcons.camera,
                  title: 'Unggah Foto Hasil Perbaikan',
                  content:
                      'Setelah pekerjaan selesai, ketuk **Kirim Bukti** dan ambil foto langsung di lokasi (radius 50m untuk kerusakan Titik) beserta catatan singkat.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '5',
                  icon: LucideIcons.checkCircle2,
                  title: 'Validasi & Selesai',
                  content:
                      'Foto hasil perbaikan akan divalidasi otomatis dan oleh Operator Dinas PUPR. Jika sudah disetujui, status berubah menjadi **Selesai**.',
                ),
              ] else ...[
                _buildGuideStep(
                  step: '1',
                  icon: LucideIcons.camera,
                  title: 'Foto Kerusakan Langsung',
                  content:
                      'Ketuk tombol biru **+ Lapor** di bagian tengah bawah, lalu potret langsung jalan, jembatan, atau fasilitas umum yang rusak dengan cahaya jelas.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '2',
                  icon: LucideIcons.route,
                  title: 'Pilih Tipe Titik atau Ruas',
                  content:
                      'Pilih **Titik** untuk kerusakan di satu lokasi (lubang jalan, jembatan, lampu mati), atau pilih **Ruas** jika jalan rusak memanjang **500 meter atau lebih**.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '3',
                  icon: LucideIcons.mapPin,
                  title: 'Tandai Lokasi di Peta & Kirim',
                  content:
                      'Pastikan pin peta tepat di lokasi kejadian dan tambahkan patokan singkat agar petugas mudah menemukan titiknya, lalu tekan **Kirim Laporan**.',
                ),
                const SizedBox(height: 10),
                _buildGuideStep(
                  step: '4',
                  icon: LucideIcons.bell,
                  title: 'Pantau Progres hingga Selesai',
                  content:
                      'Anda akan menerima notifikasi setiap ada pembaruan status, mulai dari **Terverifikasi**, **Diproses** petugas di lapangan, sampai **Selesai**.',
                ),
              ],

              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton(
                  onPressed: () => Navigator.pop(ctx),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                  ),
                  child: Text(
                    'Saya Mengerti',
                    style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildGuideStep({
    required String step,
    required IconData icon,
    required String title,
    required String content,
  }) {
    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: AppColors.background,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 30,
            height: 30,
            alignment: Alignment.center,
            decoration: const BoxDecoration(
              color: AppColors.primary,
              shape: BoxShape.circle,
            ),
            child: Text(
              step,
              style: GoogleFonts.outfit(
                color: Colors.white,
                fontSize: 13.5,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        title,
                        style: GoogleFonts.outfit(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                          color: AppColors.navy,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Icon(icon, size: 16, color: AppColors.primary),
                  ],
                ),
                const SizedBox(height: 5),
                FormattedMarkdownText(
                  content,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 12.5,
                    color: AppColors.textBody,
                    height: 1.5,
                  ),
                  boldStyle: GoogleFonts.plusJakartaSans(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ─── 5. Pengaturan Notifikasi (Terkelompok Rapi & Clean) ───────────────────

  Future<void> _showNotificationSettingsModal() async {
    final isPetugas = _isFieldUser;
    final prefs = await SharedPreferences.getInstance();
    bool notifStatus = prefs.getBool('notif_complaint_status') ?? true;
    bool notifField = prefs.getBool('notif_field_assignment') ?? true;
    bool notifGov = prefs.getBool('notif_gov_announcements') ?? true;
    bool notifSound = prefs.getBool('notif_sound') ?? true;
    bool notifVibrate = prefs.getBool('notif_vibration') ?? true;

    if (!mounted) return;

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (context, setSheetState) => SafeArea(
          child: Padding(
            padding: EdgeInsets.only(
              left: 20,
              right: 20,
              top: 14,
              bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
            ),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildSheetHeader(
                    ctx: ctx,
                    icon: LucideIcons.bellRing,
                    title: 'Pengaturan Notifikasi',
                    subtitle: isPetugas
                        ? 'Atur pemberitahuan penugasan dan evaluasi'
                        : 'Pilih pemberitahuan yang ingin Anda terima',
                  ),
                  const SizedBox(height: 18),

                  Text(
                    'Jenis Pemberitahuan',
                    style: GoogleFonts.outfit(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Column(
                      children: [
                        if (isPetugas) ...[
                          _buildNotifSwitchTile(
                            icon: LucideIcons.clipboardList,
                            title: 'Penugasan Baru',
                            subtitle: 'Saat operator mengirim tugas perbaikan ke regu',
                            value: notifField,
                            onChanged: (val) async {
                              setSheetState(() => notifField = val);
                              await prefs.setBool('notif_field_assignment', val);
                            },
                          ),
                          const Divider(height: 1, indent: 56, endIndent: 14, color: Color(0xFFD6E2F0)),
                          _buildNotifSwitchTile(
                            icon: LucideIcons.checkCircle2,
                            title: 'Hasil Validasi Pekerjaan',
                            subtitle: 'Saat foto bukti kerja disetujui atau perlu revisi',
                            value: notifStatus,
                            onChanged: (val) async {
                              setSheetState(() => notifStatus = val);
                              await prefs.setBool('notif_complaint_status', val);
                            },
                          ),
                          const Divider(height: 1, indent: 56, endIndent: 14, color: Color(0xFFD6E2F0)),
                          _buildNotifSwitchTile(
                            icon: LucideIcons.megaphone,
                            title: 'Arahan Dinas PUPR',
                            subtitle: 'Informasi dan pengumuman penting dari dinas',
                            value: notifGov,
                            onChanged: (val) async {
                              setSheetState(() => notifGov = val);
                              await prefs.setBool('notif_gov_announcements', val);
                            },
                          ),
                        ] else ...[
                          _buildNotifSwitchTile(
                            icon: LucideIcons.fileCheck2,
                            title: 'Pembaruan Status Laporan',
                            subtitle: 'Saat laporan diverifikasi, diproses, atau selesai',
                            value: notifStatus,
                            onChanged: (val) async {
                              setSheetState(() => notifStatus = val);
                              await prefs.setBool('notif_complaint_status', val);
                            },
                          ),
                          const Divider(height: 1, indent: 56, endIndent: 14, color: Color(0xFFD6E2F0)),
                          _buildNotifSwitchTile(
                            icon: LucideIcons.wrench,
                            title: 'Tindak Lanjut Petugas',
                            subtitle: 'Saat petugas mulai bekerja di lokasi laporan Anda',
                            value: notifField,
                            onChanged: (val) async {
                              setSheetState(() => notifField = val);
                              await prefs.setBool('notif_field_assignment', val);
                            },
                          ),
                          const Divider(height: 1, indent: 56, endIndent: 14, color: Color(0xFFD6E2F0)),
                          _buildNotifSwitchTile(
                            icon: LucideIcons.megaphone,
                            title: 'Pengumuman Layanan',
                            subtitle: 'Info resmi dari Dinas PUPR Kabupaten',
                            value: notifGov,
                            onChanged: (val) async {
                              setSheetState(() => notifGov = val);
                              await prefs.setBool('notif_gov_announcements', val);
                            },
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  Text(
                    'Suara & Getar',
                    style: GoogleFonts.outfit(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Column(
                      children: [
                        _buildNotifSwitchTile(
                          icon: LucideIcons.volume2,
                          title: 'Suara Notifikasi',
                          subtitle: 'Putar nada saat pemberitahuan masuk',
                          value: notifSound,
                          onChanged: (val) async {
                            setSheetState(() => notifSound = val);
                            await prefs.setBool('notif_sound', val);
                          },
                        ),
                        const Divider(height: 1, indent: 56, endIndent: 14, color: Color(0xFFD6E2F0)),
                        _buildNotifSwitchTile(
                          icon: LucideIcons.vibrate,
                          title: 'Getar Perangkat',
                          subtitle: 'Getarkan ponsel saat pemberitahuan diterima',
                          value: notifVibrate,
                          onChanged: (val) async {
                            setSheetState(() => notifVibrate = val);
                            await prefs.setBool('notif_vibration', val);
                          },
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        Navigator.pop(ctx);
                        showV2Toast(
                          context,
                          message: 'Pengaturan notifikasi disimpan',
                          type: V2ToastType.success,
                        );
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        shape: const StadiumBorder(),
                      ),
                      child: Text(
                        'Simpan Pengaturan',
                        style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 14),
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

  Widget _buildNotifSwitchTile({
    required IconData icon,
    required String title,
    required String subtitle,
    required bool value,
    required ValueChanged<bool> onChanged,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: const BoxDecoration(
              color: AppColors.surface,
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 16, color: AppColors.primary),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 1),
                Text(
                  subtitle,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    color: AppColors.textSecondary,
                    height: 1.35,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Switch(
            value: value,
            onChanged: onChanged,
            activeThumbColor: Colors.white,
            activeTrackColor: AppColors.primary,
            inactiveThumbColor: Colors.white,
            inactiveTrackColor: const Color(0xFFCBD5E1),
            trackOutlineColor: WidgetStateProperty.all(Colors.transparent),
          ),
        ],
      ),
    );
  }

  // ─── 6. Kontak Layanan & Darurat ───────────────────────────────────────────

  void _showEmergencyContactsDialog() {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: const BoxDecoration(
                color: AppColors.primaryContainer,
                shape: BoxShape.circle,
              ),
              child: const Icon(LucideIcons.phoneCall, color: AppColors.primary, size: 18),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'Kontak Layanan',
                style: GoogleFonts.outfit(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.navy),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Hubungi saluran resmi berikut untuk keadaan darurat atau bantuan langsung:',
              style: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textSecondary, height: 1.45),
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppColors.primaryContainer,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Row(
                children: [
                  const Icon(LucideIcons.phone, color: AppColors.primary, size: 18),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Call Center 112', style: GoogleFonts.outfit(fontSize: 14.5, fontWeight: FontWeight.w700, color: AppColors.primary)),
                        Text('Siaga 24 Jam Bebas Pulsa', style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Row(
                children: [
                  const Icon(LucideIcons.headset, color: AppColors.navy, size: 18),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Dinas PUPR', style: GoogleFonts.outfit(fontSize: 14.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
                        Text('(0405) 2321100 · Layanan Pengaduan', style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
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
              child: Text('Tutup', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
            ),
          ),
        ],
      ),
    );
  }

  // ─── 7. Pengaturan Server API ──────────────────────────────────────────────

  Future<void> _showServerConfigDialog() async {
    final controller = TextEditingController(text: _currentBaseUrl);
    await showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: Text(
          'Alamat Server API',
          style: GoogleFonts.outfit(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.navy),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Ubah alamat server hanya jika Anda menghubungkan aplikasi ke server lokal atau pengujian:',
              style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary, height: 1.45),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary),
              decoration: _sheetFieldDecoration(
                hint: 'http://127.0.0.1:8000/api/v1',
                prefixIcon: LucideIcons.server,
              ),
            ),
          ],
        ),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
        actions: [
          Row(
            children: [
              Expanded(
                child: TextButton(
                  onPressed: () => Navigator.pop(ctx),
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
                  onPressed: () async {
                    final newUrl = controller.text.trim();
                    if (newUrl.isNotEmpty) {
                      await AppConfig.setBaseUrl(newUrl);
                      setState(() => _currentBaseUrl = newUrl);
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (mounted) {
                        showV2Toast(
                          context,
                          message: 'Alamat server diperbarui',
                          type: V2ToastType.success,
                        );
                      }
                    }
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                  ),
                  child: Text('Simpan', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ─── 8. Keluar Akun ────────────────────────────────────────────────────────

  Future<void> _handleLogout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: Text(
          'Keluar dari Akun?',
          style: GoogleFonts.outfit(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.navy),
        ),
        content: Text(
          'Anda perlu masuk kembali untuk mengirim laporan atau memantau progres pribadi.',
          style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textBody, height: 1.45),
        ),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
        actions: [
          Row(
            children: [
              Expanded(
                child: TextButton(
                  onPressed: () => Navigator.pop(ctx, false),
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
                  onPressed: () => Navigator.pop(ctx, true),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.statusRejected,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                  ),
                  child: Text('Keluar', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ],
      ),
    );

    if (confirm == true) {
      SiAppikEntrance.resetSession();
      SiAppikRollingCounter.resetSession();
      await _authService.logout();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LoginScreen()),
        (route) => false,
      );
    }
  }

  // ─── Avatar & Menu Building Blocks ─────────────────────────────────────────

  String? _resolveAvatarNetworkUrl(String? raw) {
    if (raw == null || raw.isEmpty) return null;
    if (raw.startsWith('http://') ||
        raw.startsWith('https://') ||
        raw.startsWith('/storage/') ||
        raw.startsWith('storage/')) {
      return AppConfig.fixMediaUrl(raw);
    }
    return null;
  }

  bool _canReadLocalFile(String? path) {
    if (kIsWeb || path == null || path.isEmpty) return false;
    try {
      return File(path).existsSync();
    } catch (_) {
      return false;
    }
  }

  Widget _buildAvatarWidget({double size = 32}) {
    final avatar = _user?.avatar;

    if (avatar != null && avatar.isNotEmpty) {
      final netUrl = _resolveAvatarNetworkUrl(avatar);
      if (netUrl != null) {
        return CircleAvatar(
          radius: size,
          backgroundImage: ResizeImage(NetworkImage(netUrl), width: 200),
        );
      } else if (_canReadLocalFile(avatar)) {
        return CircleAvatar(
          radius: size,
          backgroundImage: FileImage(File(avatar)),
        );
      }
    }

    return CircleAvatar(
      radius: size,
      backgroundColor: _isGuest ? AppColors.textSecondary : AppColors.primary,
      child: Icon(
        _isGuest
            ? LucideIcons.userX
            : (_isFieldUser ? LucideIcons.hardHat : LucideIcons.user),
        color: Colors.white,
        size: size * 0.9,
      ),
    );
  }

  Widget _buildMenuSection({
    required String title,
    required List<Widget> items,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(left: 4, bottom: 9),
          child: Text(
            title,
            style: GoogleFonts.outfit(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
        ),
        Container(
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(20),
            boxShadow: AppColors.cardShadow,
          ),
          clipBehavior: Clip.antiAlias,
          child: Material(
            color: Colors.transparent,
            child: Column(
              children: [
                for (int i = 0; i < items.length; i++) ...[
                  if (i > 0)
                    Container(
                      height: 1,
                      margin: const EdgeInsets.only(left: 66, right: 16),
                      color: const Color(0xFFDEE7F3),
                    ),
                  items[i],
                ],
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildProfileTile({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
    Color iconColor = AppColors.primary,
    Color iconBg = AppColors.primaryContainer,
  }) {
    return ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 5),
      leading: Container(
        width: 38,
        height: 38,
        decoration: BoxDecoration(
          color: iconBg,
          shape: BoxShape.circle,
        ),
        child: Icon(icon, color: iconColor, size: 17),
      ),
      title: Text(
        title,
        style: GoogleFonts.plusJakartaSans(
          fontSize: 13.5,
          fontWeight: FontWeight.w700,
          color: AppColors.textPrimary,
        ),
      ),
      subtitle: Text(
        subtitle,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: GoogleFonts.plusJakartaSans(
          fontSize: 11.5,
          color: AppColors.textSecondary,
        ),
      ),
      trailing: const Icon(LucideIcons.chevronRight, size: 17, color: AppColors.textMuted),
      onTap: onTap,
    );
  }

  @override
  Widget build(BuildContext context) {
    final isPetugas = _isFieldUser;
    final phoneDisplay = (_user?.phone != null && _user!.phone!.isNotEmpty)
        ? _user!.phone!
        : null;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            const V2FloatingHeader(title: 'Profil'),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 108),
                children: [
                  // 1. Kartu Profil Editorial Terang + Aksi Cepat Kartu Identitas
                  SiAppikEntrance(
                    onceKey: 'profile_hero',
                    delayMs: 20,
                    child: Container(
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
                            padding: const EdgeInsets.all(18),
                            child: Column(
                              children: [
                                Row(
                                  children: [
                                    Stack(
                                      children: [
                                        GestureDetector(
                                          onTap: _showAvatarPreviewDialog,
                                          child: Container(
                                            padding: const EdgeInsets.all(3),
                                            decoration: const BoxDecoration(
                                              color: AppColors.primaryContainer,
                                              shape: BoxShape.circle,
                                            ),
                                            child: _buildAvatarWidget(size: 32),
                                          ),
                                        ),
                                        Positioned(
                                          bottom: 0,
                                          right: 0,
                                          child: GestureDetector(
                                            onTap: _showPhotoPickerSheet,
                                            child: Container(
                                              padding: const EdgeInsets.all(5),
                                              decoration: BoxDecoration(
                                                color: AppColors.primary,
                                                shape: BoxShape.circle,
                                                border: Border.all(color: AppColors.surface, width: 2),
                                              ),
                                              child: const Icon(LucideIcons.camera, color: Colors.white, size: 11),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(width: 14),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                                decoration: BoxDecoration(
                                                  color: _isGuest
                                                      ? AppColors.controlFill
                                                      : AppColors.primaryContainer,
                                                  borderRadius: BorderRadius.circular(999),
                                                ),
                                                child: Text(
                                                  _displayRoleLabel,
                                                  style: GoogleFonts.plusJakartaSans(
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w700,
                                                    color: _isGuest ? AppColors.textBody : AppColors.primary,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 6),
                                          Text(
                                            _user?.name ?? (isPetugas ? _fieldRoleLabel : 'Warga Tamu'),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: GoogleFonts.outfit(
                                              fontSize: 18,
                                              fontWeight: FontWeight.w700,
                                              color: AppColors.navy,
                                              letterSpacing: -0.25,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            _user?.email ?? '-',
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: GoogleFonts.plusJakartaSans(
                                              fontSize: 12,
                                              color: AppColors.textSecondary,
                                            ),
                                          ),
                                          if (phoneDisplay != null) ...[
                                            const SizedBox(height: 2),
                                            Text(
                                              phoneDisplay,
                                              style: GoogleFonts.plusJakartaSans(
                                                fontSize: 11.5,
                                                fontWeight: FontWeight.w600,
                                                color: AppColors.textBody,
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 14),
                                SizedBox(
                                  width: double.infinity,
                                  height: 40,
                                  child: TextButton.icon(
                                    onPressed: _showAccountPreviewModal,
                                    icon: const Icon(LucideIcons.idCard, size: 15),
                                    label: Text(
                                      'Lihat Kartu Identitas',
                                      style: GoogleFonts.plusJakartaSans(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    style: TextButton.styleFrom(
                                      backgroundColor: AppColors.controlFill,
                                      foregroundColor: AppColors.primary,
                                      shape: const StadiumBorder(),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),

                  // 2. Seksi Akun & Keamanan (Edit Profil & Ubah Sandi TERPISAH)
                  SiAppikEntrance(
                    onceKey: 'profile_sec_account',
                    delayMs: 50,
                    child: _buildMenuSection(
                      title: 'Akun & Keamanan',
                      items: [
                        _buildProfileTile(
                          icon: LucideIcons.userPen,
                          title: 'Edit Profil',
                          subtitle: 'Ubah nama lengkap, email, dan nomor WhatsApp',
                          onTap: _showEditProfileModal,
                        ),
                        _buildProfileTile(
                          icon: LucideIcons.keyRound,
                          title: 'Ubah Kata Sandi',
                          subtitle: 'Perbarui sandi akun secara terpisah dan aman',
                          onTap: _showChangePasswordModal,
                        ),
                        if (isPetugas && _myTeam != null)
                          _buildProfileTile(
                            icon: LucideIcons.users,
                            title: 'Regu Lapangan',
                            subtitle: '${_myTeam!['code'] ?? 'REGU'} · ${_myTeam!['name'] ?? 'Regu Lapangan'}',
                            onTap: _showTeamDetailModal,
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),

                  // 3. Seksi Pengaturan & Bantuan
                  SiAppikEntrance(
                    onceKey: 'profile_sec_settings',
                    delayMs: 80,
                    child: _buildMenuSection(
                      title: 'Pengaturan & Bantuan',
                      items: [
                        _buildProfileTile(
                          icon: LucideIcons.bellRing,
                          title: 'Pengaturan Notifikasi',
                          subtitle: 'Atur jenis pemberitahuan, suara, dan getar',
                          onTap: _showNotificationSettingsModal,
                        ),
                        _buildProfileTile(
                          icon: LucideIcons.bookOpen,
                          title: 'Panduan Penggunaan',
                          subtitle: isPetugas
                              ? 'Alur kerja lapangan & kirim foto bukti'
                              : 'Cara mudah melapor dan memantau perbaikan',
                          onTap: _showAppGuideModal,
                        ),
                        if (!isPetugas)
                          _buildProfileTile(
                            icon: LucideIcons.phoneCall,
                            title: 'Kontak Layanan & Darurat',
                            subtitle: 'Call Center 112 & Dinas PUPR',
                            onTap: _showEmergencyContactsDialog,
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),

                  // 4. Seksi Sistem (Ringkas)
                  SiAppikEntrance(
                    onceKey: 'profile_sec_system',
                    delayMs: 105,
                    child: _buildMenuSection(
                      title: 'Sistem',
                      items: [
                        _buildProfileTile(
                          icon: LucideIcons.server,
                          title: 'Alamat Server API',
                          subtitle: _currentBaseUrl,
                          iconColor: AppColors.textBody,
                          iconBg: AppColors.controlFill,
                          onTap: _showServerConfigDialog,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 22),

                  // 5. Tombol Keluar Stadium Pill
                  SiAppikEntrance(
                    onceKey: 'profile_logout',
                    delayMs: 125,
                    child: SizedBox(
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: _handleLogout,
                        icon: const Icon(LucideIcons.logOut, size: 17),
                        label: Text(
                          _isGuest ? 'Masuk dengan Akun Terdaftar' : 'Keluar dari Akun',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 14),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _isGuest ? AppColors.primary : AppColors.errorTint,
                          foregroundColor: _isGuest ? Colors.white : AppColors.statusRejected,
                          elevation: 0,
                          shape: const StadiumBorder(),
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
}
