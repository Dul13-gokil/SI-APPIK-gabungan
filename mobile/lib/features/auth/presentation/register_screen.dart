import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/utils/phone_validator.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';
import '../../navigation/presentation/main_navigation_screen.dart';
import 'widgets/auth_ui_helpers.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _step1FormKey = GlobalKey<FormState>();
  final _step2FormKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _otpController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _authService = AuthService();

  static const String _googleWebClientId =
      '548526888002-iku6euuas29lupp0o9mcrbpnib0lcd48.apps.googleusercontent.com';

  int _currentStep = 1; // 1 = Data Diri & Email, 2 = Kode Email & Kata Sandi
  bool _obscurePassword = true;
  bool _obscureConfirm = true;
  bool _isLoading = false;
  bool _isSendingOtp = false;
  int _resendCooldown = 0;
  Timer? _cooldownTimer;

  String? _errorMessage;
  String? _successMessage;
  String? _phoneFeedback;
  bool? _isPhoneValid;
  String? _validatedPhone;

  @override
  void dispose() {
    _cooldownTimer?.cancel();
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _otpController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _startResendCooldown() {
    _cooldownTimer?.cancel();
    setState(() => _resendCooldown = 45);
    _cooldownTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      if (_resendCooldown <= 1) {
        timer.cancel();
        setState(() => _resendCooldown = 0);
      } else {
        setState(() => _resendCooldown--);
      }
    });
  }

  Future<void> _handleStep1Next() async {
    if (!_step1FormKey.currentState!.validate()) return;

    final phoneRaw = _phoneController.text.trim();
    final validation = PhoneValidator.validate(phoneRaw, isRequired: true);
    if (!validation.isValid) {
      setState(() {
        _phoneFeedback = validation.message;
        _isPhoneValid = false;
        _errorMessage = validation.message ?? 'Periksa kembali nomor WhatsApp Anda.';
      });
      return;
    }

    setState(() {
      _isSendingOtp = true;
      _errorMessage = null;
      _successMessage = null;
    });

    final normalizedPhone = validation.normalized;
    final checkRes = await _authService.checkPhone(normalizedPhone);
    if (!mounted) return;
    if (checkRes['registered'] == true) {
      setState(() {
        _isSendingOtp = false;
        _phoneFeedback = checkRes['message'] ?? 'Nomor HP ini sudah terdaftar.';
        _isPhoneValid = false;
        _errorMessage = _phoneFeedback;
      });
      return;
    }

    final email = _emailController.text.trim();
    final otpRes = await _authService.sendRegisterOtp(email);
    if (!mounted) return;

    setState(() {
      _isSendingOtp = false;
      if (otpRes['success'] == true) {
        _validatedPhone = normalizedPhone;
        _currentStep = 2;
        _successMessage = 'Kode 6 digit sudah dikirim ke $email. Cek kotak masuk atau folder Spam.';
        _startResendCooldown();
      } else {
        _errorMessage = otpRes['message'] ?? 'Gagal mengirim kode verifikasi ke email.';
      }
    });
  }

  Future<void> _handleResendOtp() async {
    if (_isSendingOtp || _resendCooldown > 0) return;
    final email = _emailController.text.trim();
    setState(() {
      _isSendingOtp = true;
      _errorMessage = null;
      _successMessage = null;
    });

    final res = await _authService.sendRegisterOtp(email);
    if (!mounted) return;
    setState(() {
      _isSendingOtp = false;
      if (res['success'] == true) {
        _successMessage = 'Kode verifikasi baru telah dikirim ke $email.';
        _startResendCooldown();
      } else {
        _errorMessage = res['message'] ?? 'Gagal mengirim ulang kode.';
      }
    });
  }

  Future<void> _handleRegister() async {
    if (!_step2FormKey.currentState!.validate()) return;

    final phoneNormalized = _validatedPhone ?? PhoneValidator.validate(_phoneController.text.trim(), isRequired: true).normalized;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final result = await _authService.register(
      name: _nameController.text.trim(),
      email: _emailController.text.trim(),
      phone: phoneNormalized,
      password: _passwordController.text,
      otp: _otpController.text.trim(),
    );

    if (!mounted) return;
    setState(() => _isLoading = false);

    if (result['success'] == true) {
      showV2Toast(
        context,
        message: 'Akun berhasil dibuat! Selamat datang di SI-APPIK.',
        type: V2ToastType.success,
      );
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
        (route) => false,
      );
    } else {
      setState(() {
        _errorMessage = result['message'] ?? 'Pendaftaran belum berhasil. Periksa kembali kode verifikasi Anda.';
      });
    }
  }

  Future<bool?> _showGoogleAccessConsentModal(String email) {
    return showModalBottomSheet<bool>(
      context: context,
      isDismissible: false,
      enableDrag: false,
      isScrollControlled: true,
      backgroundColor: AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
      ),
      builder: (ctx) => PopScope(
        canPop: false,
        child: SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(22, 14, 22, 22),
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
                        color: const Color(0xFFCBD5E1),
                        borderRadius: BorderRadius.circular(999),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Image.asset('assets/images/google_logo.png', width: 24, height: 24),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Daftar dengan Google',
                              style: GoogleFonts.outfit(
                                fontSize: 17,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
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
                    'SI-APPIK akan menggunakan nama dan alamat email Google Anda untuk membuat akun warga dengan cepat:',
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
                        _consentRow(LucideIcons.user, 'Nama Lengkap', 'Untuk identitas pelapor di sistem.'),
                        const SizedBox(height: 11),
                        _consentRow(LucideIcons.mail, 'Alamat Email', 'Untuk masuk akun dan pemberitahuan progres.'),
                        const SizedBox(height: 11),
                        _consentRow(LucideIcons.shieldCheck, 'Verifikasi Akun', 'Memastikan pendaftaran aman dan sah.'),
                      ],
                    ),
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

  Widget _consentRow(IconData icon, String title, String subtitle) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 16, color: AppColors.primary),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppColors.textPrimary)),
              Text(subtitle, style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary)),
            ],
          ),
        ),
      ],
    );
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

      try {
        await googleSignIn.signOut();
      } catch (_) {}

      final GoogleSignInAccount? account = await googleSignIn.signIn();
      if (account == null) {
        if (mounted) setState(() => _isLoading = false);
        return;
      }

      final GoogleSignInAuthentication auth = await account.authentication;
      final String? idToken = auth.idToken;

      if (idToken == null || idToken.isEmpty) {
        if (mounted) {
          setState(() {
            _isLoading = false;
            _errorMessage = 'Gagal memperoleh verifikasi dari Google. Coba lagi.';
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
          final bool? agreed = await _showGoogleAccessConsentModal(account.email);
          if (!mounted) return;
          if (agreed == true) {
            Navigator.of(context).pushAndRemoveUntil(
              MaterialPageRoute(builder: (_) => const MainNavigationScreen(showGoogleProfileNotice: true)),
              (route) => false,
            );
          } else {
            await _authService.logout();
          }
        } else {
          Navigator.of(context).pushAndRemoveUntil(
            MaterialPageRoute(builder: (_) => const MainNavigationScreen(showGoogleProfileNotice: false)),
            (route) => false,
          );
        }
      } else {
        setState(() {
          _errorMessage = result['message'] ?? 'Pendaftaran dengan Google gagal diverifikasi.';
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = 'Terjadi kendala saat daftar dengan Google.';
        });
      }
    }
  }

  Widget _buildLabel(String text) {
    return Text(
      text,
      style: GoogleFonts.plusJakartaSans(
        fontSize: 12.5,
        fontWeight: FontWeight.w700,
        color: AppColors.textPrimary,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Column(
          children: [
            V2FloatingHeader(
              title: 'Daftar Akun Baru',
              onBack: () {
                if (_currentStep == 2) {
                  setState(() {
                    _currentStep = 1;
                    _errorMessage = null;
                    _successMessage = null;
                  });
                } else {
                  Navigator.of(context).pop();
                }
              },
            ),

            // Bar Progres 2 Langkah Ramah Semua Usia
            Container(
              color: AppColors.surface,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
              child: Row(
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.symmetric(vertical: 7.5, horizontal: 10),
                      decoration: BoxDecoration(
                        color: _currentStep == 1 ? AppColors.primary : AppColors.successTint,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            _currentStep > 1 ? LucideIcons.check : LucideIcons.user,
                            size: 13.5,
                            color: _currentStep == 1 ? Colors.white : AppColors.statusCompleted,
                          ),
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              '1. Data Diri',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _currentStep == 1 ? Colors.white : AppColors.statusCompleted,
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
                      padding: const EdgeInsets.symmetric(vertical: 7.5, horizontal: 10),
                      decoration: BoxDecoration(
                        color: _currentStep == 2 ? AppColors.primary : AppColors.controlFill,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            LucideIcons.shieldCheck,
                            size: 13.5,
                            color: _currentStep == 2 ? Colors.white : AppColors.textSecondary,
                          ),
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              '2. Verifikasi & Sandi',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _currentStep == 2 ? Colors.white : AppColors.textBody,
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

            Expanded(
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 460),
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            color: AppColors.surface,
                            borderRadius: BorderRadius.circular(22),
                            boxShadow: AppColors.cardShadow,
                          ),
                          child: _currentStep == 1 ? _buildStep1Form() : _buildStep2Form(),
                        ),
                        const SizedBox(height: 18),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Sudah punya akun? ',
                              style: GoogleFonts.plusJakartaSans(color: AppColors.textSecondary, fontSize: 13),
                            ),
                            GestureDetector(
                              onTap: () => Navigator.of(context).pop(),
                              child: Text(
                                'Masuk Sekarang',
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
          ],
        ),
      ),
    );
  }

  // ─── LANGKAH 1: Data Diri & Email (Ringkas, 3 Kolom Saja) ──────────────────

  Widget _buildStep1Form() {
    return Form(
      key: _step1FormKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'Isi Data Diri Anda',
            style: GoogleFonts.outfit(
              fontSize: 19,
              fontWeight: FontWeight.w700,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'Data ini membantu petugas menghubungi Anda jika diperlukan saat laporan ditangani.',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              color: AppColors.textSecondary,
              height: 1.45,
            ),
          ),
          const SizedBox(height: 18),

          if (_errorMessage != null)
            AuthStatusBanner(
              message: _errorMessage!,
              icon: LucideIcons.alertCircle,
              color: AppColors.statusRejected,
            ),

          _buildLabel('Nama Lengkap'),
          const SizedBox(height: 6),
          TextFormField(
            controller: _nameController,
            textCapitalization: TextCapitalization.words,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            decoration: buildAuthInputDecoration(
              hintText: 'Contoh: Ahmad Fauzi',
              prefixIcon: LucideIcons.user,
            ),
            validator: (v) => (v == null || v.trim().isEmpty) ? 'Tuliskan nama lengkap Anda' : null,
          ),
          const SizedBox(height: 14),

          _buildLabel('Nomor WhatsApp / HP'),
          const SizedBox(height: 6),
          TextFormField(
            controller: _phoneController,
            keyboardType: TextInputType.phone,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            onChanged: (val) {
              if (val.trim().isEmpty) {
                setState(() {
                  _phoneFeedback = null;
                  _isPhoneValid = null;
                });
                return;
              }
              final res = PhoneValidator.validate(val, isRequired: true);
              setState(() {
                _phoneFeedback = res.message;
                _isPhoneValid = res.isValid;
              });
            },
            decoration: buildAuthInputDecoration(
              hintText: 'Contoh: 081234567890',
              prefixIcon: LucideIcons.phone,
            ),
            validator: (v) {
              if (v == null || v.trim().isEmpty) return 'Masukkan nomor HP / WhatsApp aktif';
              final res = PhoneValidator.validate(v, isRequired: true);
              return res.isValid ? null : res.message;
            },
          ),
          if (_phoneFeedback != null)
            Padding(
              padding: const EdgeInsets.only(top: 6, left: 4),
              child: Row(
                children: [
                  Icon(
                    _isPhoneValid == true ? LucideIcons.checkCircle2 : LucideIcons.alertCircle,
                    size: 13,
                    color: _isPhoneValid == true ? AppColors.statusCompleted : AppColors.statusRejected,
                  ),
                  const SizedBox(width: 5),
                  Expanded(
                    child: Text(
                      _phoneFeedback!,
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w600,
                        color: _isPhoneValid == true ? AppColors.statusCompleted : AppColors.statusRejected,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 14),

          _buildLabel('Alamat Email'),
          const SizedBox(height: 6),
          TextFormField(
            controller: _emailController,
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
          const SizedBox(height: 5),
          Padding(
            padding: const EdgeInsets.only(left: 4),
            child: Text(
              'Kami akan mengirimkan 6 digit kode verifikasi ke email ini.',
              style: GoogleFonts.plusJakartaSans(fontSize: 11.5, color: AppColors.textSecondary),
            ),
          ),
          const SizedBox(height: 20),

          SizedBox(
            height: 50,
            child: ElevatedButton.icon(
              onPressed: _isSendingOtp ? null : _handleStep1Next,
              icon: _isSendingOtp
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                    )
                  : const Icon(LucideIcons.arrowRight, size: 17),
              label: Text(
                _isSendingOtp ? 'Mengirim Kode Email...' : 'Lanjut & Kirim Kode Email',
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
          const SizedBox(height: 16),

          Row(
            children: [
              const Expanded(child: Divider(color: AppColors.divider)),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: Text(
                  'atau lebih cepat',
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
                  Image.asset('assets/images/google_logo.png', width: 18, height: 18),
                  const SizedBox(width: 10),
                  Text(
                    'Daftar dengan Google',
                    style: GoogleFonts.plusJakartaSans(fontSize: 13.5, fontWeight: FontWeight.w700),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ─── LANGKAH 2: Verifikasi Kode Email & Buat Kata Sandi ────────────────────

  Widget _buildStep2Form() {
    return Form(
      key: _step2FormKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'Verifikasi & Buat Sandi',
            style: GoogleFonts.outfit(
              fontSize: 19,
              fontWeight: FontWeight.w700,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: 10),

          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppColors.background,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Row(
              children: [
                const Icon(LucideIcons.mailCheck, size: 17, color: AppColors.primary),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Kode 6 digit dikirim ke:',
                        style: GoogleFonts.plusJakartaSans(fontSize: 11, color: AppColors.textSecondary),
                      ),
                      Text(
                        _emailController.text.trim(),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.navy,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                InkWell(
                  onTap: () => setState(() {
                    _currentStep = 1;
                    _errorMessage = null;
                    _successMessage = null;
                  }),
                  borderRadius: BorderRadius.circular(999),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: AppColors.controlFill,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      'Ubah',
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

          if (_errorMessage != null)
            AuthStatusBanner(
              message: _errorMessage!,
              icon: LucideIcons.alertCircle,
              color: AppColors.statusRejected,
            ),

          if (_successMessage != null)
            AuthStatusBanner(
              message: _successMessage!,
              icon: LucideIcons.checkCircle2,
              color: AppColors.statusCompleted,
            ),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              _buildLabel('Kode Verifikasi (6 Digit)'),
              GestureDetector(
                onTap: (_isSendingOtp || _resendCooldown > 0) ? null : _handleResendOtp,
                child: Text(
                  _resendCooldown > 0 ? 'Kirim ulang (${_resendCooldown}d)' : 'Kirim Ulang Kode',
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: _resendCooldown > 0 ? AppColors.textMuted : AppColors.primary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _otpController,
            keyboardType: TextInputType.number,
            maxLength: 6,
            style: GoogleFonts.outfit(
              fontSize: 17,
              fontWeight: FontWeight.w700,
              letterSpacing: 3.5,
              color: AppColors.navy,
            ),
            decoration: buildAuthInputDecoration(
              hintText: 'Masukkan 6 digit kode',
              prefixIcon: LucideIcons.shieldCheck,
            ).copyWith(counterText: ''),
            validator: (v) => (v == null || v.trim().length != 6) ? 'Masukkan 6 digit kode dari email Anda' : null,
          ),
          const SizedBox(height: 14),

          _buildLabel('Buat Kata Sandi'),
          const SizedBox(height: 6),
          TextFormField(
            controller: _passwordController,
            obscureText: _obscurePassword,
            onChanged: (_) => setState(() {}),
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            decoration: buildAuthInputDecoration(
              hintText: 'Buat kata sandi yang mudah Anda ingat',
              prefixIcon: LucideIcons.lock,
              suffixIcon: IconButton(
                icon: Icon(
                  _obscurePassword ? LucideIcons.eyeOff : LucideIcons.eye,
                  size: 17,
                  color: AppColors.textSecondary,
                ),
                onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
              ),
            ),
            validator: (v) {
              if (v == null || v.length < 8) return 'Kata sandi minimal 8 karakter';
              if (!RegExp(r'[A-Z]').hasMatch(v) || !RegExp(r'[a-z]').hasMatch(v)) {
                return 'Gunakan huruf besar dan kecil';
              }
              if (!RegExp(r'[0-9]').hasMatch(v)) return 'Sertakan minimal 1 angka';
              return null;
            },
          ),
          const SizedBox(height: 10),
          AuthPasswordChecklist(password: _passwordController.text),
          const SizedBox(height: 14),

          _buildLabel('Ulangi Kata Sandi'),
          const SizedBox(height: 6),
          TextFormField(
            controller: _confirmPasswordController,
            obscureText: _obscureConfirm,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            decoration: buildAuthInputDecoration(
              hintText: 'Ketik ulang kata sandi di atas',
              prefixIcon: LucideIcons.lockKeyhole,
              suffixIcon: IconButton(
                icon: Icon(
                  _obscureConfirm ? LucideIcons.eyeOff : LucideIcons.eye,
                  size: 17,
                  color: AppColors.textSecondary,
                ),
                onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
              ),
            ),
            validator: (v) {
              if (v == null || v.isEmpty) return 'Ketik ulang kata sandi Anda';
              if (v != _passwordController.text) return 'Kata sandi belum sama';
              return null;
            },
          ),
          const SizedBox(height: 22),

          SizedBox(
            height: 50,
            child: ElevatedButton.icon(
              onPressed: _isLoading ? null : _handleRegister,
              icon: _isLoading
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                    )
                  : const Icon(LucideIcons.check, size: 17),
              label: Text(
                _isLoading ? 'Mendaftarkan Akun...' : 'Selesai & Buat Akun',
                style: GoogleFonts.plusJakartaSans(fontSize: 14.5, fontWeight: FontWeight.w700),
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
    );
  }
}
