import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Penyimpanan kecil di perangkat: token sesi dan alamat server.
class SecureStore {
  const SecureStore();

  static const _storage = FlutterSecureStorage();

  static const _kToken = 'auth_token';
  static const _kApiUrl = 'api_url';
  static const _kLastEmail = 'last_email';

  Future<String?> readToken() => _safeRead(_kToken);
  Future<void> saveToken(String token) => _storage.write(key: _kToken, value: token);
  Future<void> clearToken() => _storage.delete(key: _kToken);

  Future<String?> readApiUrl() => _safeRead(_kApiUrl);
  Future<void> saveApiUrl(String url) => _storage.write(key: _kApiUrl, value: url);
  Future<void> clearApiUrl() => _storage.delete(key: _kApiUrl);

  Future<String?> readLastEmail() => _safeRead(_kLastEmail);
  Future<void> saveLastEmail(String email) => _storage.write(key: _kLastEmail, value: email);

  /// Keystore Android kadang rusak setelah restore; anggap kosong saja.
  Future<String?> _safeRead(String key) async {
    try {
      return await _storage.read(key: key);
    } catch (_) {
      return null;
    }
  }
}
