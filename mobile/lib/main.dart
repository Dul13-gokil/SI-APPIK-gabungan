import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'core/auth/auth_service.dart';
import 'core/config/app_config.dart';
import 'features/auth/presentation/login_screen.dart';
import 'features/navigation/presentation/main_navigation_screen.dart';
import 'shared/theme/app_colors.dart';
import 'shared/theme/app_theme.dart';
import 'shared/widgets/siappik_logo.dart';
import 'shared/widgets/siappik_motion_widgets.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  // Batasi cache bitmap gambar agar penggunaan RAM tetap ringan & scroll mulus 60fps di HP Android
  PaintingBinding.instance.imageCache.maximumSize = 120;
  PaintingBinding.instance.imageCache.maximumSizeBytes = 60 << 20;
  await initializeDateFormatting('id_ID', null);
  runApp(const CitizenComplaintApp());
}

class CitizenComplaintApp extends StatelessWidget {
  const CitizenComplaintApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: AppConfig.appName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      home: const AuthCheckScreen(),
    );
  }
}

class AuthCheckScreen extends StatefulWidget {
  const AuthCheckScreen({super.key});

  @override
  State<AuthCheckScreen> createState() => _AuthCheckScreenState();
}

class _AuthCheckScreenState extends State<AuthCheckScreen> {
  final AuthService _authService = AuthService();
  bool _isChecking = true;
  bool _isLoggedIn = false;
  String? _initialErrorMessage;

  @override
  void initState() {
    super.initState();
    _checkAuth();
  }

  Future<void> _checkAuth() async {
    final minDelay = Future<void>.delayed(const Duration(milliseconds: 650));
    var loggedIn = await _authService.isLoggedIn();
    String? errorMsg;

    if (loggedIn && !(await _authService.isGuestMode())) {
      final session = await _authService.verifyActiveSession();
      if (session['active'] == false) {
        loggedIn = false;
        errorMsg = session['message']?.toString();
      }
    }

    await minDelay;

    if (mounted) {
      setState(() {
        _isLoggedIn = loggedIn;
        _initialErrorMessage = errorMsg;
        _isChecking = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isChecking) {
      return Scaffold(
        backgroundColor: AppColors.background,
        body: Stack(
          children: [
            const Positioned.fill(
              child: TopographicContourBackground(strokeColor: AppColors.primary),
            ),
            SafeArea(
              child: SizedBox.expand(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 28),
                  child: Column(
                    children: [
                      const Spacer(flex: 5),
                      const SiAppikLogo.dark(height: 62),
                      const SizedBox(height: 14),
                      Text(
                        'Layanan Pengaduan Infrastruktur',
                        textAlign: TextAlign.center,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 26),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(999),
                        child: const SizedBox(
                          width: 112,
                          height: 3.5,
                          child: LinearProgressIndicator(
                            backgroundColor: AppColors.controlFill,
                            valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary),
                          ),
                        ),
                      ),
                      const Spacer(flex: 5),
                      Padding(
                        padding: const EdgeInsets.only(bottom: 24),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              'crafted by:',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 11,
                                fontWeight: FontWeight.w500,
                                color: AppColors.textMuted,
                                letterSpacing: 0.25,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Mefwork',
                              style: GoogleFonts.outfit(
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                                letterSpacing: 0.3,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      );
    }

    if (_isLoggedIn) {
      return const MainNavigationScreen();
    }

    return LoginScreen(initialErrorMessage: _initialErrorMessage);
  }
}
