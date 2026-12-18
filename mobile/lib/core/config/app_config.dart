import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppConfig {
  static const String appName = 'SI-APPIK';
  static const String appVersion = '1.1.3';

  // Build rilis wajib HTTPS: token, sandi, dan foto tidak boleh lewat cleartext.
  // Alamat dev hanya dipakai build debug (Flutter web di Chrome memakai
  // 127.0.0.1, perangkat Android memakai IP Tailscale).
  static const String productionUrl = 'https://aduan.aispektra.com';
  static const String webDevUrl = 'http://127.0.0.1:8000';
  static const String mobileDevUrl = 'http://100.86.30.42:8000';

  static String get devBaseUrl => kIsWeb ? webDevUrl : mobileDevUrl;

  static String get defaultBaseUrl => kDebugMode ? devBaseUrl : productionUrl;
  static String activeOrigin = defaultBaseUrl;
  static String get baseUrl => normalizeUrl(defaultBaseUrl);
  
  static const int connectTimeout = 20000;
  static const int receiveTimeout = 30000;

  static const double defaultLatitude = -3.50601;
  static const double defaultLongitude = 120.88780;

  static const String _keyCustomBaseUrl = 'custom_base_url';

  static String normalizeUrl(String url) {
    var trimmed = url.trim();
    if (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    if (!trimmed.endsWith('/api/v1')) {
      trimmed = '$trimmed/api/v1';
    }
    return trimmed;
  }

  static String _extractOrigin(String url) {
    var u = url.trim();
    if (u.endsWith('/api/v1')) {
      u = u.substring(0, u.length - 7);
    }
    if (u.endsWith('/')) {
      u = u.substring(0, u.length - 1);
    }
    return u;
  }

  static String fixMediaUrl(String url) {
    var fixed = url.trim();
    final origin = activeOrigin.isNotEmpty ? activeOrigin : defaultBaseUrl;
    if (fixed.startsWith('http://localhost:8000') ||
        fixed.startsWith('http://127.0.0.1:8000') ||
        fixed.startsWith('http://100.86.30.42:8000') ||
        fixed.startsWith('https://si-appik.tail09bd7a.ts.net') ||
        fixed.startsWith('https://aduan.aispektra.com') ||
        fixed.startsWith('http://aduan.aispektra.com')) {
      fixed = fixed.replaceFirst('http://localhost:8000', origin);
      fixed = fixed.replaceFirst('http://127.0.0.1:8000', origin);
      fixed = fixed.replaceFirst('http://100.86.30.42:8000', origin);
      fixed = fixed.replaceFirst('https://si-appik.tail09bd7a.ts.net', origin);
      fixed = fixed.replaceFirst('https://aduan.aispektra.com', origin);
      fixed = fixed.replaceFirst('http://aduan.aispektra.com', origin);
    }
    if (fixed.startsWith('http://si-appik-production.up.railway.app')) {
      fixed = fixed.replaceFirst('http://si-appik-production.up.railway.app', 'https://si-appik-production.up.railway.app');
    }
    if (!fixed.startsWith('http://') && !fixed.startsWith('https://')) {
      if (fixed.startsWith('/')) {
        fixed = '$origin$fixed';
      } else {
        fixed = '$origin/$fixed';
      }
    }
    // Pada Flutter Web (Chrome/CanvasKit), file statis /storage/... dari php artisan serve
    // tidak menyertakan header CORS sehingga diblokir browser. Rute /api/v1/media/...
    // menyajikan file yang sama secara aman dengan header Access-Control-Allow-Origin.
    if (kIsWeb && fixed.contains('/storage/')) {
      fixed = fixed.replaceFirst('/storage/', '/api/v1/media/');
    }
    return fixed;
  }

  static Future<String> getBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    var custom = prefs.getString(_keyCustomBaseUrl);

    // Build rilis menolak endpoint cleartext: alamat http:// diabaikan agar token
    // dan sandi tidak pernah terkirim tanpa TLS.
    if (custom != null && !kDebugMode && !custom.startsWith('https://')) {
      await prefs.remove(_keyCustomBaseUrl);
      custom = null;
    }

    // Web tidak boleh memakai IP Tailscale milik perangkat.
    if (custom != null && kIsWeb && custom.contains('100.86.30.42')) {
      await prefs.remove(_keyCustomBaseUrl);
      custom = null;
    }
    final selected = (custom != null && custom.isNotEmpty) ? custom : defaultBaseUrl;
    activeOrigin = _extractOrigin(selected);
    return normalizeUrl(selected);
  }

  static Future<void> setBaseUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyCustomBaseUrl, normalizeUrl(url));
    activeOrigin = _extractOrigin(url);
  }
}


