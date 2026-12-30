import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/auth/presentation/auth_controller.dart';
import '../features/auth/presentation/login_screen.dart';
import '../features/auth/presentation/no_tenant_screen.dart';
import '../features/expenses/presentation/expenses_screen.dart';
import '../features/kitchen/presentation/kitchen_screen.dart';
import '../features/more/presentation/about_screen.dart';
import '../features/more/presentation/profile_screen.dart';
import '../features/orders/domain/order.dart';
import '../features/orders/presentation/order_detail_screen.dart';
import '../features/pos/presentation/cart_screen.dart';
import '../features/pos/presentation/pos_screen.dart';
import '../features/pos/presentation/receipt_screen.dart';
import '../features/reports/presentation/reports_screen.dart';
import '../features/shell/presentation/app_shell.dart';
import '../features/shift/presentation/shift_screen.dart';
import 'splash_screen.dart';

/// Status rute yang menentukan pengalihan.
enum _Gate { splash, login, noTenant, app }

_Gate _gateOf(AuthState s) => switch (s.status) {
      AuthStatus.checking || AuthStatus.offline => _Gate.splash,
      AuthStatus.signedOut => _Gate.login,
      AuthStatus.signedIn => s.tenant == null ? _Gate.noTenant : _Gate.app,
    };

final routerProvider = Provider<GoRouter>((ref) {
  final gate = ValueNotifier<_Gate>(_Gate.splash);
  ref.listen(authControllerProvider.select(_gateOf), (_, next) => gate.value = next, fireImmediately: true);
  ref.onDispose(gate.dispose);

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: gate,
    redirect: (context, state) {
      final loc = state.matchedLocation;
      switch (gate.value) {
        case _Gate.splash:
          return loc == '/splash' ? null : '/splash';
        case _Gate.login:
          return loc == '/login' ? null : '/login';
        case _Gate.noTenant:
          return loc == '/tanpa-toko' ? null : '/tanpa-toko';
        case _Gate.app:
          return const ['/splash', '/login', '/tanpa-toko'].contains(loc) ? '/' : null;
      }
    },
    routes: [
      GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(path: '/tanpa-toko', builder: (_, _) => const NoTenantScreen()),
      GoRoute(
        path: '/',
        builder: (_, _) => const AppShell(),
        routes: [
          GoRoute(path: 'keranjang', builder: (_, _) => const CartScreen()),
          GoRoute(
            path: 'struk',
            builder: (_, s) => ReceiptScreen(order: s.extra is Order ? s.extra as Order : null),
          ),
          GoRoute(
            path: 'pesanan/:id',
            builder: (_, s) => OrderDetailScreen(id: _id(s)),
            routes: [
              GoRoute(
                path: 'tambah',
                builder: (_, s) => PosScreen(cartKey: _id(s), title: 'Tambah item'),
              ),
              GoRoute(path: 'keranjang', builder: (_, s) => CartScreen(cartKey: _id(s))),
            ],
          ),
          GoRoute(path: 'dapur', builder: (_, _) => const KitchenScreen(standalone: true)),
          GoRoute(path: 'shift', builder: (_, _) => const ShiftScreen(standalone: true)),
          GoRoute(path: 'pengeluaran', builder: (_, _) => const ExpensesScreen()),
          GoRoute(path: 'laporan', builder: (_, _) => const ReportsScreen()),
          GoRoute(
            path: 'profil',
            builder: (_, _) => const ProfileScreen(),
            routes: [GoRoute(path: 'kata-sandi', builder: (_, _) => const ChangePasswordScreen())],
          ),
          GoRoute(path: 'tentang', builder: (_, _) => const AboutScreen()),
        ],
      ),
    ],
    errorBuilder: (context, state) => Scaffold(
      appBar: AppBar(title: const Text('Halaman tidak ditemukan')),
      body: Center(
        child: FilledButton(onPressed: () => context.go('/'), child: const Text('Kembali ke awal')),
      ),
    ),
  );
});

int _id(GoRouterState s) => int.tryParse(s.pathParameters['id'] ?? '') ?? 0;
