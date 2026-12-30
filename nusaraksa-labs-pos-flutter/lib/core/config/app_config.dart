import 'package:flutter/foundation.dart';

/// Konfigurasi lingkungan aplikasi.
///
/// Urutan alamat API (yang paling menang di atas):
/// 1. Alamat tersimpan di perangkat (diubah lewat "Alamat server").
/// 2. `--dart-define=API_BASE_URL=...` saat build/run.
/// 3. Bawaan per platform: emulator Android memakai 10.0.2.2, web 127.0.0.1.
class AppConfig {
  const AppConfig._();

  static const String appName = 'Nusaraksa POS';

  static const String _fromBuild = String.fromEnvironment('API_BASE_URL');

  static String? _override;

  /// Dipanggil di `main()` dan setiap kali pengguna menyimpan alamat baru.
  static void apply(String? url) {
    final clean = normalize(url);
    _override = clean.isEmpty ? null : clean;
  }

  static String get defaultApiUrl {
    if (_fromBuild.isNotEmpty) return normalize(_fromBuild);
    if (kIsWeb) return 'http://127.0.0.1:8881/api/v1';
    if (defaultTargetPlatform == TargetPlatform.android) {
      // Emulator Android menjangkau komputer lewat alias 10.0.2.2.
      return 'http://10.0.2.2:8881/api/v1';
    }
    return 'http://127.0.0.1:8881/api/v1';
  }

  static String get apiUrl => _override ?? defaultApiUrl;

  static bool get isCustomUrl => _override != null;

  /// Merapikan alamat yang diketik: hapus spasi & garis miring akhir, lalu
  /// pastikan berakhiran `/api/v1`. "http://192.168.1.5:8881" menjadi
  /// "http://192.168.1.5:8881/api/v1".
  static String normalize(String? url) {
    var s = (url ?? '').trim();
    if (s.isEmpty) return '';
    while (s.endsWith('/')) {
      s = s.substring(0, s.length - 1);
    }
    final lower = s.toLowerCase();
    if (lower.endsWith('/api/v1')) return s;
    if (lower.endsWith('/api')) return '$s/v1';
    return '$s/api/v1';
  }

  /// Pesan kesalahan bila alamat tidak bisa dipakai, atau null bila benar.
  static String? validate(String? url) {
    final s = normalize(url);
    if (s.isEmpty) return 'Alamat server wajib diisi.';
    final uri = Uri.tryParse(s);
    if (uri == null || !uri.hasScheme || uri.host.isEmpty) {
      return 'Sertakan http:// atau https://, mis. http://192.168.1.10:8881';
    }
    if (uri.scheme != 'http' && uri.scheme != 'https') {
      return 'Hanya http dan https yang didukung.';
    }
    return null;
  }

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 30);

  /// Interval polling layar dapur.
  static const Duration kitchenPollInterval = Duration(seconds: 10);
}
