import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/common.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../dashboard/presentation/dashboard_screen.dart';
import '../../kitchen/presentation/kitchen_screen.dart';
import '../../more/presentation/more_screen.dart';
import '../../orders/presentation/orders_screen.dart';
import '../../pos/presentation/pos_screen.dart';
import '../../shift/presentation/shift_screen.dart';
import 'shell_tabs.dart';

/// Kerangka utama dengan bottom navigation sesuai izin pengguna.
class AppShell extends ConsumerWidget {
  const AppShell({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(currentUserProvider);
    if (user == null) return const Scaffold();
    final tabs = tabsFor(user);
    final selected = ref.watch(activeTabProvider);
    final active = selected != null && tabs.contains(selected) ? selected : initialTab(tabs);
    final index = tabs.indexOf(active);
    final expired = ref.watch(accessExpiredProvider);

    Widget page(ShellTab tab) => switch (tab) {
          ShellTab.beranda => const DashboardScreen(),
          ShellTab.kasir => const PosScreen(),
          ShellTab.pesanan => const OrdersScreen(),
          ShellTab.dapur => KitchenScreen(active: active == ShellTab.dapur),
          ShellTab.shift => const ShiftScreen(),
          ShellTab.lainnya => const MoreScreen(),
        };

    return Scaffold(
      body: Column(
        children: [
          if (expired) const _AccessBanner(),
          Expanded(
            // Banner sudah memakai ruang status bar; jangan ditambah lagi.
            child: MediaQuery.removePadding(
              context: context,
              removeTop: expired,
              child: IndexedStack(
                index: index,
                children: [for (final tab in tabs) page(tab)],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(border: Border(top: BorderSide(color: AppColors.line))),
        child: NavigationBar(
          selectedIndex: index,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          onDestinationSelected: (i) => ref.read(activeTabProvider.notifier).state = tabs[i],
          destinations: [
            for (final tab in tabs)
              NavigationDestination(
                icon: Icon(tab.icon),
                selectedIcon: Icon(tab.selectedIcon),
                label: tab.label,
                tooltip: tab.label,
              ),
          ],
        ),
      ),
    );
  }
}

/// Banner tenang saat masa aktif toko habis (402). Pengguna tetap masuk.
class _AccessBanner extends ConsumerWidget {
  const _AccessBanner();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return SafeArea(
      bottom: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, 0),
        child: NoticeBanner(
          icon: Icons.event_busy_outlined,
          title: 'Masa aktif toko berakhir',
          message: 'Data masih bisa dilihat. Minta pemilik toko memperpanjang dari panel web.',
          action: TextButton(
            onPressed: () => ref.read(authControllerProvider.notifier).refreshSession(),
            child: const Text('Periksa'),
          ),
        ),
      ),
    );
  }
}
