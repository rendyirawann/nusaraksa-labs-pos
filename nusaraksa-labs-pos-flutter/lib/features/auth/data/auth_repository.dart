import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../domain/user.dart';

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => AuthRepository(ref.watch(apiClientProvider)),
);

class AuthRepository {
  AuthRepository(this._api);

  final ApiClient _api;

  Future<Session> login({required String email, required String password}) async {
    final data = await _api.post('/auth/login', body: {
      'email': email,
      'password': password,
      'device_name': await _deviceName(),
    });
    return Session.fromJson(asMap(data));
  }

  Future<Session> me() async => Session.fromJson(asMap(await _api.get('/auth/me')));

  Future<void> logout() => _api.post('/auth/logout');

  Future<AppUser> updateProfile({required String name, String? noWa}) async {
    final data = await _api.put('/profile', body: {'name': name, 'no_wa': noWa});
    final map = asMap(data);
    // Server bisa membalas user langsung atau `{ user: {...} }`.
    return AppUser.fromJson(map['user'] is Map ? asMap(map['user']) : map);
  }

  Future<void> changePassword({
    required String current,
    required String password,
    required String confirmation,
  }) =>
      _api.put('/profile/password', body: {
        'current_password': current,
        'password': password,
        'password_confirmation': confirmation,
      });

  static Future<String> _deviceName() async {
    if (kIsWeb) return 'web';
    try {
      if (defaultTargetPlatform == TargetPlatform.android) {
        final info = await DeviceInfoPlugin().androidInfo;
        final name = '${info.manufacturer} ${info.model}'.trim();
        return name.isEmpty ? 'android' : name;
      }
    } catch (_) {}
    return 'android';
  }
}
