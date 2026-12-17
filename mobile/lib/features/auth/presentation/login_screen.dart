import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/config/app_config.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/siappik_logo.dart';
import '../../../shared/widgets/v2_toast.dart';
import '../../navigation/presentation/main_navigation_screen.dart';
import 'register_screen.dart';
import 'widgets/auth_ui_helpers.dart';

class LoginScreen extends StatefulWidget {
  final String? initialErrorMessage;

  const LoginScreen({super.key, this.initialErrorMessage});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _authService = AuthService();

  static const String _googleWebClientId = '548526888002-iku6euuas29lupp0o9mcrbpnib0lcd48.apps.googleusercontent.com';

  bool _obscurePassword = true;
  bool _isLoading = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    if (widget.initialErrorMessage != null && widget.initialErrorMessage!.isNotEmpty) {
      _errorMessage = widget.initialErrorMessage;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          _showDeactivatedDialog(widget.initialErrorMessage!);
        }
      });
    }
  }

  void _showDeactivatedDialog(String message) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 26, 24, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: const BoxDecoration(
                  color: AppColors.errorTint,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.shieldOff, color: AppColors.statusRejected, size: 25),
              ),
              const SizedBox(height: 16),
              Text(
                'Akun Dinonaktifkan',
                textAlign: TextAlign.center,
                style: GoogleFonts.outfit(fontSize: 18, fontWeight: FontWeight.w700, color: AppColors.navy),
              ),
              const SizedBox(height: 8),
              Text(
                message,
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textSecondary, height: 1.5),
              ),
              const SizedBox(height: 22),
              SizedBox(
                width: double.infinity,
                height: 46,
                child: ElevatedButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                  ),
                  child: Text('Mengerti', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13.5)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _handleLogin() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final result = await _authService.login(
      email: _emailController.text.trim(),
      password: _passwordController.text,
    );

    if (!mounted) return;

    setState(() {
      _isLoading = false;
    });

    if (result['success'] == true) {
      final user = await _authService.getCurrentUser();
      final role = (user?.role ?? '').toUpperCase();

      // Peran khusus website tidak boleh login di aplikasi mobile
      if (role == 'ADMIN' || role == 'SUPERADMIN' || role == 'OPERATOR' || role == 'KEPALA_DAERAH' || role == 'BUPATI' || role == 'DINAS') {
        await _authService.logout();
        if (!mounted) return;
        _showWebOnlyDialog(role);
        return;
      }

      if (!mounted) return;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
      );
    } else {
      final msg = result['message']?.toString() ?? 'Login gagal. Periksa kembali email dan password.';
      setState(() {
        _errorMessage = msg;
      });
      if (result['account_deactivated'] == true && mounted) {
        _showDeactivatedDialog(msg);
      }
    }
  }

  Future<void> _handleGoogleSignIn() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final googleSignIn = GoogleSignIn(
        serverClientId: _googleWebClientId,
        scopes: ['email', 'profile'],
      );

      // Selalu munculkan dialog pemilihan akun Google (tidak auto login ke akun sebelumnya)
      try {
        await googleSignIn.signOut();
      } catch (_) {}

      final GoogleSignInAccount? account = await googleSignIn.signIn();
      if (account == null) {
        // Pengguna membatalkan dialog Google
        if (mounted) setState(() => _isLoading = false);
        return;
      }

      final GoogleSignInAuthentication auth = await account.authentication;
      final String? idToken = auth.idToken;

      if (idToken == null || idToken.isEmpty) {
        if (mounted) {
          setState(() {
            _isLoading = false;
            _errorMessage = 'Gagal memperoleh idToken dari Google. Pastikan OAuth Client ID Android sudah dibuat di Google Cloud Console.';
          });
        }
        return;
      }

      final result = await _authService.loginWithGoogle(idToken);

      if (!mounted) return;
      setState(() => _isLoading = false);

      if (result['success'] == true) {
        final isNewUser = result['is_new_user'] == true;

        if (isNewUser) {
          // Akun baru pertama kali daftar: munculkan izin akses akun Google terlebih dahulu
          final bool? agreed = await _showGoogleAccessConsentModal(account.email);
          if (!mounted) return;

          if (agreed == true) {
            // Setelah setuju, baru masuk ke halaman warga dengan status wajib lengkapi profil
            Navigator.of(context).pushReplacement(
              MaterialPageRoute(
                builder: (_) => const MainNavigationScreen(
                  showGoogleProfileNotice: true,
                ),
              ),
            );
          } else {
            // Jika membatalkan, batalkan sesi
            await _authService.logout();
          }
        } else {
          // Akun sudah pernah terdaftar: langsung masuk tanpa pemberitahuan izin
          Navigator.of(context).pushReplacement(
            MaterialPageRoute(
              builder: (_) => const MainNavigationScreen(
                showGoogleProfileNotice: false,
              ),
            ),
          );
        }
      } else {
        final msg = result['message']?.toString() ?? 'Login dengan Akun Google gagal diverifikasi oleh server.';
        setState(() {
          _errorMessage = msg;
        });
        if (result['account_deactivated'] == true && mounted) {
          _showDeactivatedDialog(msg);
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = 'Terjadi kesalahan saat masuk dengan Google: $e';
        });
      }
    }
  }

  void _showWebOnlyDialog(String role) async {
    String roleLabel = 'Pimpinan / Operator';
    final roleUpper = role.toUpperCase();
    if (roleUpper == 'ADMIN' || roleUpper == 'SUPERADMIN') {
      roleLabel = 'Super Admin';
    } else if (roleUpper == 'OPERATOR') {
      roleLabel = 'Operator PUPR';
    } else if (roleUpper == 'KEPALA_DAERAH' || roleUpper == 'BUPATI' || roleUpper == 'DINAS') {
      roleLabel = 'Kepala Dinas';
    }

    final baseUrl = await AppConfig.getBaseUrl();
    final cleanBase = baseUrl.replaceAll('/api/v1', '');
    final webUrl = '$cleanBase/login';

    if (!mounted) return;

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 26, 24, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: const BoxDecoration(
                  color: AppColors.primaryContainer,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.monitor, color: AppColors.primary, size: 25),
              ),
              const SizedBox(height: 16),
              Text(
                'Akses Khusus Website',
                textAlign: TextAlign.center,
                style: GoogleFonts.outfit(fontSize: 18, fontWeight: FontWeight.w700, color: AppColors.navy),
              ),
              const SizedBox(height: 8),
              Text(
                'Akun $roleLabel digunakan melalui portal web. Aplikasi mobile ini dikhususkan untuk Warga dan Personil Lapangan.',
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textSecondary, height: 1.5),
              ),
              const SizedBox(height: 22),
              Row(
                children: [
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: TextButton(
                        onPressed: () => Navigator.pop(ctx),
                        style: TextButton.styleFrom(
                          backgroundColor: AppColors.controlFill,
                          foregroundColor: AppColors.textPrimary,
                          shape: const StadiumBorder(),
                        ),
                        child: Text('Tutup', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                        icon: const Icon(LucideIcons.externalLink, size: 15),
                        label: Text('Buka Web', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13)),
                        onPressed: () async {
                          Navigator.pop(ctx);
                          final uri = Uri.parse(webUrl);
                          try {
                            await launchUrl(uri, mode: LaunchMode.externalApplication);
                          } catch (_) {
                            if (mounted) {
                              showV2Toast(
                                context,
                                message: 'Silakan buka di browser: $webUrl',
                                type: V2ToastType.info,
                              );
                            }
                          }
                        },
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
  }



  Future<bool?> _showGoogleAccessConsentModal(String email) {
    return showModalBottomSheet<bool>(
      context: context,
      isDismissible: false,
      enableDrag: false,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => PopScope(
        canPop: false,
        child: SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade300,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Image.asset(
                        'assets/images/google_logo.png',
                        width: 24,
                        height: 24,
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Persetujuan Akses Akun Google',
                              style: GoogleFonts.outfit(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: AppColors.textPrimary,
                              ),
                            ),
                            Text(
                              email,
                              style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textSecondary),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Text(
                    'Dengan mendaftarkan akun baru menggunakan Google, Anda menyetujui pemberian izin kepada sistem SI-APPIK untuk mengakses dan mengelola informasi berikut dari akun Google Anda:',
                    style: GoogleFonts.plusJakartaSans(fontSize: 12.5, color: AppColors.textSecondary, height: 1.45),
                  ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Column(
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(LucideIcons.user, size: 16, color: AppColors.primary),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Nama Lengkap Akun Google',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textPrimary),
                                  ),
                                  Text(
                                    'Digunakan sebagai identitas pendaftaran awal akun pengguna.',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(LucideIcons.mail, size: 16, color: AppColors.primary),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Alamat Email Resmi',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textPrimary),
                                  ),
                                  Text(
                                    'Digunakan untuk otentikasi masuk, pengiriman notifikasi, dan verifikasi akun.',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(LucideIcons.shieldCheck, size: 16, color: AppColors.primary),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Informasi Profil Dasar Lainnya',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.textPrimary),
                                  ),
                                  Text(
                                    'Termasuk status verifikasi akun Google untuk memastikan keamanan pendaftaran akun.',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      const Icon(LucideIcons.lock, size: 13, color: AppColors.textSecondary),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          'Data Anda aman & dilindungi sesuai standar privasi Pemerintah Kabupaten.',
                          style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 18),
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
                            child: Text('Batal', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13)),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        flex: 2,
                        child: SizedBox(
                          height: 46,
                          child: ElevatedButton(
                            onPressed: () => Navigator.pop(ctx, true),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppColors.primary,
                              foregroundColor: Colors.white,
                              elevation: 0,
                              shape: const StadiumBorder(),
                            ),
                            child: Text('Setujui & Lanjutkan', style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13)),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  void _showForgotPasswordModal() {
    final emailCtrl = TextEditingController(text: _emailController.text.trim());
    final otpCtrl = TextEditingController();
    final newPassCtrl = TextEditingController();
    final confirmPassCtrl = TextEditingController();
    final modalFormKey = GlobalKey<FormState>();
    int currentStep = 1;
    bool isSubmitting = false;
    String? modalError;
    String? modalSuccess;
    bool obscureNew = true;
    bool obscureConfirm = true;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (bCtx) => StatefulBuilder(
        builder: (context, setModalState) => SafeArea(
          child: Padding(
            padding: EdgeInsets.only(
              top: 14,
              left: 20,
              right: 20,
              bottom: MediaQuery.of(bCtx).viewInsets.bottom + 20,
            ),
            child: SingleChildScrollView(
              physics: const ClampingScrollPhysics(),
              child: Form(
                key: modalFormKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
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

                    // Header Modal Bersih & Borderless
                    Row(
                      children: [
                        Container(
                          width: 42,
                          height: 42,
                          decoration: const BoxDecoration(
                            color: AppColors.primaryContainer,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(LucideIcons.keyRound, color: AppColors.primary, size: 19),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Atur Ulang Kata Sandi',
                                style: GoogleFonts.outfit(
                                  fontSize: 17.5,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.navy,
                                ),
                              ),
                              Text(
                                'Kami bantu pulihkan akses akun Anda',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 12,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                        InkWell(
                          onTap: () => Navigator.of(bCtx).pop(),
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
                    const SizedBox(height: 16),

                    // Stepper 2 Tahap Visual yang Ramah & Mudah Dipahami
                    Row(
                      children: [
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 10),
                            decoration: BoxDecoration(
                              color: currentStep == 1 ? AppColors.primaryContainer : AppColors.successTint,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(
                                  currentStep > 1 ? LucideIcons.checkCircle2 : LucideIcons.mail,
                                  size: 13.5,
                                  color: currentStep > 1 ? AppColors.statusCompleted : AppColors.primary,
                                ),
                                const SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    '1. Email Anda',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.plusJakartaSans(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: currentStep > 1 ? AppColors.statusCompleted : AppColors.primary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 10),
                            decoration: BoxDecoration(
                              color: currentStep == 2 ? AppColors.primaryContainer : AppColors.background,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(
                                  LucideIcons.lock,
                                  size: 13.5,
                                  color: currentStep == 2 ? AppColors.primary : AppColors.textMuted,
                                ),
                                const SizedBox(width: 6),
                                Flexible(
                                  child: Text(
                                    '2. Sandi Baru',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.plusJakartaSans(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: currentStep == 2 ? AppColors.primary : AppColors.textSecondary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),

                    if (currentStep == 1)
                      Text(
                        'Masukkan alamat email akun Anda. Kami akan mengirimkan 6 digit kode verifikasi ke kotak masuk email Anda.',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          color: AppColors.textSecondary,
                          height: 1.5,
                        ),
                      )
                    else
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                        decoration: BoxDecoration(
                          color: AppColors.background,
                          borderRadius: BorderRadius.circular(14),
                        ),
                        child: Row(
                          children: [
                            const Icon(LucideIcons.mailCheck, size: 16, color: AppColors.primary),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                'Kode dikirim ke ${emailCtrl.text.trim()}',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.textPrimary,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            const SizedBox(width: 8),
                            InkWell(
                              onTap: isSubmitting
                                  ? null
                                  : () {
                                      setModalState(() {
                                        currentStep = 1;
                                        modalError = null;
                                        modalSuccess = null;
                                      });
                                    },
                              borderRadius: BorderRadius.circular(999),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                decoration: BoxDecoration(
                                  color: AppColors.controlFill,
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Text(
                                  'Ganti',
                                  style: GoogleFonts.plusJakartaSans(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.primary,
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    const SizedBox(height: 14),

                    if (modalError != null)
                      AuthStatusBanner(
                        message: modalError!,
                        icon: LucideIcons.alertCircle,
                        color: AppColors.statusRejected,
                      ),

                    if (modalSuccess != null)
                      AuthStatusBanner(
                        message: modalSuccess!,
                        icon: LucideIcons.checkCircle2,
                        color: AppColors.statusCompleted,
                      ),

                    if (currentStep == 1) ...[
                      Text(
                        'Email Akun Anda',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: emailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                        decoration: buildAuthInputDecoration(
                          hintText: 'Contoh: nama@email.com',
                          prefixIcon: LucideIcons.mail,
                        ),
                        validator: (v) {
                          if (v == null || v.trim().isEmpty) return 'Masukkan alamat email Anda';
                          if (!v.contains('@')) return 'Format email belum sesuai';
                          return null;
                        },
                      ),
                      const SizedBox(height: 20),
                      SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: isSubmitting
                              ? null
                              : () async {
                                  if (!modalFormKey.currentState!.validate()) return;
                                  setModalState(() {
                                    isSubmitting = true;
                                    modalError = null;
                                    modalSuccess = null;
                                  });

                                  final res = await _authService.sendForgotPasswordOtp(emailCtrl.text.trim());

                                  if (!mounted) return;
                                  setModalState(() {
                                    isSubmitting = false;
                                    if (res['success'] == true) {
                                      currentStep = 2;
                                      modalSuccess = 'Kode 6 digit sudah dikirim. Cek kotak masuk atau folder Spam email Anda.';
                                    } else {
                                      modalError = res['message'] ?? 'Gagal mengirim kode verifikasi.';
                                    }
                                  });
                                },
                          icon: isSubmitting
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                                )
                              : const Icon(LucideIcons.send, size: 16),
                          label: Text(
                            isSubmitting ? 'Mengirim Kode...' : 'Kirim Kode ke Email',
                            style: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w700),
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: Colors.white,
                            elevation: 0,
                            shape: const StadiumBorder(),
                          ),
                        ),
                      ),
                    ] else ...[
                      Text(
                        'Kode Verifikasi (6 Digit)',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: otpCtrl,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        style: GoogleFonts.outfit(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 3,
                          color: AppColors.navy,
                        ),
                        decoration: buildAuthInputDecoration(
                          hintText: 'Masukkan 6 digit kode',
                          prefixIcon: LucideIcons.shieldCheck,
                        ).copyWith(counterText: ''),
                        validator: (v) => (v == null || v.trim().length != 6) ? 'Masukkan 6 digit kode dari email' : null,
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
                      TextFormField(
                        controller: newPassCtrl,
                        obscureText: obscureNew,
                        onChanged: (_) => setModalState(() {}),
                        style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                        decoration: buildAuthInputDecoration(
                          hintText: 'Buat kata sandi baru',
                          prefixIcon: LucideIcons.lock,
                          suffixIcon: IconButton(
                            icon: Icon(
                              obscureNew ? LucideIcons.eyeOff : LucideIcons.eye,
                              size: 17,
                              color: AppColors.textSecondary,
                            ),
                            onPressed: () => setModalState(() => obscureNew = !obscureNew),
                          ),
                        ),
                        validator: (v) {
                          if (v == null || v.length < 8) return 'Minimal 8 karakter';
                          if (!RegExp(r'[A-Z]').hasMatch(v) || !RegExp(r'[a-z]').hasMatch(v)) {
                            return 'Gunakan huruf besar dan kecil';
                          }
                          if (!RegExp(r'[0-9]').hasMatch(v)) return 'Sertakan minimal 1 angka';
                          return null;
                        },
                      ),
                      const SizedBox(height: 10),
                      AuthPasswordChecklist(password: newPassCtrl.text),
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
                      TextFormField(
                        controller: confirmPassCtrl,
                        obscureText: obscureConfirm,
                        style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                        decoration: buildAuthInputDecoration(
                          hintText: 'Ketik ulang kata sandi baru',
                          prefixIcon: LucideIcons.lockKeyhole,
                          suffixIcon: IconButton(
                            icon: Icon(
                              obscureConfirm ? LucideIcons.eyeOff : LucideIcons.eye,
                              size: 17,
                              color: AppColors.textSecondary,
                            ),
                            onPressed: () => setModalState(() => obscureConfirm = !obscureConfirm),
                          ),
                        ),
                        validator: (v) => v != newPassCtrl.text ? 'Kata sandi yang diulangi belum sama' : null,
                      ),
                      const SizedBox(height: 20),

                      SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: isSubmitting
                              ? null
                              : () async {
                                  if (!modalFormKey.currentState!.validate()) return;
                                  setModalState(() {
                                    isSubmitting = true;
                                    modalError = null;
                                  });

                                  final nav = Navigator.of(bCtx);

                                  final res = await _authService.forgotPassword(
                                    email: emailCtrl.text.trim(),
                                    otp: otpCtrl.text.trim(),
                                    password: newPassCtrl.text,
                                    passwordConfirmation: confirmPassCtrl.text,
                                  );

                                  if (!mounted) return;

                                  if (res['success'] == true) {
                                    nav.pop();
                                    showV2Toast(
                                      this.context,
                                      message: 'Kata sandi berhasil diperbarui! Silakan masuk.',
                                      type: V2ToastType.success,
                                    );
                                  } else {
                                    setModalState(() {
                                      isSubmitting = false;
                                      modalError = res['message'] ?? 'Kode verifikasi belum cocok. Coba periksa lagi.';
                                    });
                                  }
                                },
                          icon: isSubmitting
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                                )
                              : const Icon(LucideIcons.check, size: 17),
                          label: Text(
                            isSubmitting ? 'Menyimpan...' : 'Simpan Kata Sandi Baru',
                            style: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w700),
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: Colors.white,
                            elevation: 0,
                            shape: const StadiumBorder(),
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Center(
                        child: TextButton(
                          onPressed: isSubmitting
                              ? null
                              : () {
                                  setModalState(() {
                                    currentStep = 1;
                                    modalError = null;
                                    modalSuccess = null;
                                  });
                                },
                          child: Text(
                            'Belum menerima kode? Kirim ulang',
                            style: GoogleFonts.plusJakartaSans(
                              color: AppColors.primary,
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Logo Resmi SI-APPIK Dinas PUPR (1:1 Web)
                    const Center(child: SiAppikLogo.dark(height: 54)),
                    const SizedBox(height: 22),

                    // Kartu Login Utama (Borderless Pure White + Soft Shadow — 1:1 Web)
                    Container(
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: BorderRadius.circular(20),
                        boxShadow: AppColors.cardShadow,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            'Masuk ke Akun',
                            style: GoogleFonts.outfit(
                              fontSize: 23,
                              fontWeight: FontWeight.w700,
                              color: AppColors.textPrimary,
                              letterSpacing: -0.35,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Laporkan kerusakan infrastruktur atau pantau penanganan Dinas PUPR.',
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 12.5,
                              color: AppColors.textSecondary,
                              height: 1.45,
                            ),
                          ),
                          const SizedBox(height: 20),

                          if (_errorMessage != null)
                            AuthStatusBanner(
                              message: _errorMessage!,
                              icon: LucideIcons.alertCircle,
                              color: AppColors.statusRejected,
                            ),

                          Text(
                            'Email atau Nomor HP',
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppColors.textPrimary,
                            ),
                          ),
                          const SizedBox(height: 6),
                          TextFormField(
                            controller: _emailController,
                            keyboardType: TextInputType.text,
                            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                            decoration: buildAuthInputDecoration(
                              hintText: 'nama@email.com atau 0812...',
                              prefixIcon: LucideIcons.mail,
                            ),
                            validator: (v) {
                              if (v == null || v.trim().isEmpty) return 'Email atau Nomor HP wajib diisi';
                              return null;
                            },
                          ),
                          const SizedBox(height: 14),

                          Text(
                            'Kata Sandi',
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppColors.textPrimary,
                            ),
                          ),
                          const SizedBox(height: 6),
                          TextFormField(
                            controller: _passwordController,
                            obscureText: _obscurePassword,
                            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
                            decoration: buildAuthInputDecoration(
                              hintText: 'Masukkan kata sandi Anda',
                              prefixIcon: LucideIcons.lock,
                              suffixIcon: IconButton(
                                icon: Icon(
                                  _obscurePassword ? LucideIcons.eyeOff : LucideIcons.eye,
                                  size: 18,
                                  color: AppColors.textSecondary,
                                ),
                                onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                              ),
                            ),
                            validator: (v) {
                              if (v == null || v.isEmpty) return 'Kata sandi wajib diisi';
                              return null;
                            },
                          ),
                          const SizedBox(height: 8),

                          Align(
                            alignment: Alignment.centerRight,
                            child: TextButton(
                              onPressed: _showForgotPasswordModal,
                              style: TextButton.styleFrom(
                                padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                                minimumSize: Size.zero,
                                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                              ),
                              child: Text(
                                'Lupa kata sandi?',
                                style: GoogleFonts.plusJakartaSans(
                                  color: AppColors.primary,
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 16),

                          SizedBox(
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _isLoading ? null : _handleLogin,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.primary,
                                foregroundColor: Colors.white,
                                elevation: 0,
                                shape: const StadiumBorder(),
                              ),
                              child: _isLoading
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                                    )
                                  : Text(
                                      'Masuk',
                                      style: GoogleFonts.plusJakartaSans(fontSize: 14.5, fontWeight: FontWeight.w600),
                                    ),
                            ),
                          ),
                          const SizedBox(height: 16),

                          Row(
                            children: [
                              const Expanded(child: Divider(color: AppColors.divider)),
                              Padding(
                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                child: Text(
                                  'atau',
                                  style: GoogleFonts.plusJakartaSans(color: AppColors.textMuted, fontSize: 11.5),
                                ),
                              ),
                              const Expanded(child: Divider(color: AppColors.divider)),
                            ],
                          ),
                          const SizedBox(height: 14),

                          SizedBox(
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _isLoading ? null : _handleGoogleSignIn,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.controlFill,
                                foregroundColor: AppColors.textPrimary,
                                elevation: 0,
                                shape: const StadiumBorder(),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Image.asset(
                                    'assets/images/google_logo.png',
                                    width: 18,
                                    height: 18,
                                  ),
                                  const SizedBox(width: 10),
                                  Text(
                                    'Masuk dengan Google',
                                    style: GoogleFonts.plusJakartaSans(fontSize: 13.5, fontWeight: FontWeight.w600),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),

                    // Link Daftar Akun
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          'Belum punya akun? ',
                          style: GoogleFonts.plusJakartaSans(color: AppColors.textSecondary, fontSize: 13),
                        ),
                        GestureDetector(
                          onTap: () {
                            Navigator.of(context).push(
                              MaterialPageRoute(builder: (_) => const RegisterScreen()),
                            );
                          },
                          child: Text(
                            'Daftar Sekarang',
                            style: GoogleFonts.plusJakartaSans(
                              color: AppColors.primary,
                              fontWeight: FontWeight.w700,
                              fontSize: 13,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
