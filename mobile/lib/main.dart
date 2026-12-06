import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'core/auth/auth_service.dart';
import 'core/config/app_config.dart';
import 'features/auth/presentation/login_screen.dart';
import 'features/navigation/presentation/main_navigation_screen.dart';
import 'shared/theme/app_colors.dart';
import 'shared/theme/app_theme.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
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
    final minDelay = Future<void>.delayed(const Duration(milliseconds: 1300));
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
        backgroundColor: AppColors.surface,
        body: SafeArea(
          child: SizedBox.expand(
            child: Column(
              children: [
                const Spacer(flex: 5),
                // Logo & Nama Aplikasi di Tengah (Gaya Splash Bersih ala Instagram)
                Container(
                  width: 88,
                  height: 88,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: AppColors.primaryContainer,
                    borderRadius: BorderRadius.circular(24),
                    border: Border.all(color: AppColors.primaryBorder),
                  ),
                  child: Image.asset(
                    'assets/images/logo_pin.png',
                    fit: BoxFit.contain,
                  ),
                ),
                const SizedBox(height: 18),
                Text(
                  'SI-APPIK',
                  style: GoogleFonts.outfit(
                    fontSize: 26,
                    fontWeight: FontWeight.w800,
                    color: AppColors.textPrimary,
                    letterSpacing: -0.5,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Kabupaten Kolaka Utara',
                  style: GoogleFonts.inter(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textSecondary,
                  ),
                ),
                const Spacer(flex: 5),
                // Footer Branding Dekat Bawah Layar (ala Instagram)
                Padding(
                  padding: const EdgeInsets.only(bottom: 28),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        'crafted by:',
                        style: GoogleFonts.inter(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w400,
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'Mefwork',
                        style: GoogleFonts.outfit(
                          fontSize: 16.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                          letterSpacing: 0.4,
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

    if (_isLoggedIn) {
      return const MainNavigationScreen();
    }

    return LoginScreen(initialErrorMessage: _initialErrorMessage);
  }
}
