import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/storage/secure_store.dart';
import '../data/auth_repository.dart';
import '../domain/user.dart';

enum AuthStatus {
  /// Memulihkan sesi saat aplikasi dibuka.
  checking,

  /// Token ada tapi server tidak bisa dihubungi.
  offline,
  signedOut,
  signedIn,
}

class AuthState {
  const AuthState({
    this.status = AuthStatus.checking,
    this.user,
    this.tenant,
    this.error,
  });

  final AuthStatus status;
  final AppUser? user;
  final Tenant? tenant;
  final String? error;

  bool get signedIn => status == AuthStatus.signedIn && user != null;

  AuthState copyWith({
    AuthStatus? status,
    AppUser? user,
    Tenant? tenant,
    String? error,
    bool clearError = false,
  }) =>
      AuthState(
        status: status ?? this.status,
        user: user ?? this.user,
        tenant: tenant ?? this.tenant,
        error: clearError ? null : (error ?? this.error),
      );
}

final authControllerProvider = StateNotifierProvider<AuthController, AuthState>(
  (ref) => AuthController(ref),
);

/// Pengguna aktif (null bila belum masuk).
final currentUserProvider = Provider<AppUser?>((ref) => ref.watch(authControllerProvider).user);

final currentTenantProvider = Provider<Tenant?>((ref) => ref.watch(authControllerProvider).tenant);

/// Kunci sesi: provider data menonton ini sehingga otomatis dibuang saat
/// pengguna berganti atau keluar.
final sessionKeyProvider = Provider<String?>(
  (ref) => ref.watch(authControllerProvider.select((s) => s.signedIn ? s.user!.id : null)),
);

class AuthController extends StateNotifier<AuthState> {
  AuthController(this._ref) : super(const AuthState()) {
    _api.onUnauthenticated = _forceSignOut;
    _api.onAccessExpired = () => _ref.read(accessExpiredProvider.notifier).state = true;
  }

  final Ref _ref;

  ApiClient get _api => _ref.read(apiClientProvider);
  SecureStore get _store => _ref.read(secureStoreProvider);
  AuthRepository get _repo => _ref.read(authRepositoryProvider);

  /// Dipanggil sekali setelah frame pertama.
  Future<void> bootstrap() async {
    state = const AuthState(status: AuthStatus.checking);
    final token = await _store.readToken();
    if (token == null || token.isEmpty) {
      state = const AuthState(status: AuthStatus.signedOut);
      return;
    }
    _api.setToken(token);
    try {
      final session = await _repo.me();
      _applySession(session);
    } on ApiException catch (e) {
      if (e.isUnauthenticated) {
        await _clearLocal();
        state = const AuthState(status: AuthStatus.signedOut);
      } else {
        state = AuthState(status: AuthStatus.offline, error: e.message);
      }
    }
  }

  /// Mengembalikan null bila berhasil, atau exception untuk ditampilkan.
  Future<ApiException?> login(String email, String password) async {
    try {
      final session = await _repo.login(email: email.trim(), password: password);
      final token = session.token;
      if (token == null || token.isEmpty) {
        return const ApiException(message: 'Server tidak mengirim token. Hubungi admin.');
      }
      await _store.saveToken(token);
      await _store.saveLastEmail(email.trim());
      _api.setToken(token);
      _applySession(session);
      return null;
    } on ApiException catch (e) {
      return e;
    }
  }

  Future<void> logout() async {
    try {
      if (_api.hasToken) await _repo.logout();
    } catch (_) {
      // Tetap keluar walau server tidak bisa dihubungi.
    }
    await _clearLocal();
    state = const AuthState(status: AuthStatus.signedOut);
  }

  void updateUser(AppUser user) => state = state.copyWith(user: user);

  /// Muat ulang user & tenant (mis. setelah perpanjangan masa aktif).
  Future<void> refreshSession() async {
    try {
      _applySession(await _repo.me());
    } catch (_) {}
  }

  void _applySession(Session s) {
    _ref.read(accessExpiredProvider.notifier).state = s.tenant != null && !s.tenant!.hasAccess;
    state = AuthState(status: AuthStatus.signedIn, user: s.user, tenant: s.tenant);
  }

  Future<void> _clearLocal() async {
    _api.setToken(null);
    await _store.clearToken();
    _ref.read(accessExpiredProvider.notifier).state = false;
  }

  void _forceSignOut() {
    if (state.status == AuthStatus.signedOut) return;
    _clearLocal();
    state = const AuthState(status: AuthStatus.signedOut, error: 'Sesi berakhir. Silakan masuk lagi.');
  }
}
