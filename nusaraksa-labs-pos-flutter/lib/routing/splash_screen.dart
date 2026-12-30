import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/config/app_config.dart';
import '../core/theme/app_colors.dart';
import '../core/theme/app_theme.dart';
import '../core/widgets/brand_logo.dart';
import '../features/auth/presentation/auth_controller.dart';
import '../features/more/presentation/server_address_sheet.dart';

/// Layar pembuka selama sesi diperiksa (`/auth/me`).
class SplashScreen extends ConsumerWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authControllerProvider);
    final t = Theme.of(context).textTheme;
    final offline = auth.status == AuthStatus.offline;
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.xxl),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const BrandLogo.mark(height: 72),
                const SizedBox(height: AppSpacing.lg),
                Text(AppConfig.appName, style: t.titleLarge),
                const SizedBox(height: AppSpacing.xxl),
                if (!offline)
                  const SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2.5))
                else ...[
                  Text('Server belum bisa dihubungi', style: t.titleMedium, textAlign: TextAlign.center),
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    auth.error ?? '',
                    textAlign: TextAlign.center,
                    style: t.bodyMedium?.copyWith(color: AppColors.ink2),
                  ),
                  const SizedBox(height: AppSpacing.xs),
                  Text(AppConfig.apiUrl, style: t.bodySmall?.copyWith(color: AppColors.muted)),
                  const SizedBox(height: AppSpacing.xl),
                  FilledButton.icon(
                    onPressed: () => ref.read(authControllerProvider.notifier).bootstrap(),
                    icon: const Icon(Icons.refresh_rounded),
                    label: const Text('Coba lagi'),
                  ),
                  TextButton(
                    onPressed: () async {
                      final saved = await showServerAddressSheet(context);
                      if (saved) ref.read(authControllerProvider.notifier).bootstrap();
                    },
                    child: const Text('Ubah alamat server'),
                  ),
                  TextButton(
                    onPressed: () => ref.read(authControllerProvider.notifier).logout(),
                    child: const Text('Keluar'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
