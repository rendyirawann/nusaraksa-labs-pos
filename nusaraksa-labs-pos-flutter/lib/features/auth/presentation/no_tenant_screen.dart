import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/brand_logo.dart';
import '../../../core/widgets/common.dart';
import 'auth_controller.dart';

/// Akun tanpa toko (Superadmin): operasional toko lewat panel web.
class NoTenantScreen extends ConsumerWidget {
  const NoTenantScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Padding(
              padding: const EdgeInsets.all(AppSpacing.xl),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const BrandLogo.mark(height: 56),
                  const SizedBox(height: AppSpacing.lg),
                  EmptyState(
                    icon: Icons.desktop_windows_outlined,
                    title: 'Gunakan panel web',
                    message: '${user?.name ?? 'Akun ini'} (${user?.roleLabel ?? 'Superadmin'}) tidak terikat ke toko. '
                        'Kelola toko dari panel web Nusaraksa POS; aplikasi ini untuk kasir, pemilik, dan dapur.',
                    action: OutlinedButton.icon(
                      onPressed: () => ref.read(authControllerProvider.notifier).logout(),
                      icon: const Icon(Icons.logout_rounded),
                      label: const Text('Keluar'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
