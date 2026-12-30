import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../auth/domain/user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../shell/presentation/shell_tabs.dart';
import 'server_address_sheet.dart';

class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(currentUserProvider);
    final tenant = ref.watch(currentTenantProvider);
    final t = Theme.of(context).textTheme;
    if (user == null) return const SizedBox.shrink();
    final tabs = tabsFor(user);

    Widget item(IconData icon, String title, VoidCallback onTap, {String? subtitle, Color? color}) => ListTile(
          leading: Icon(icon, color: color),
          title: Text(title, style: t.bodyLarge?.copyWith(color: color)),
          subtitle: subtitle == null ? null : Text(subtitle),
          trailing: color == null ? const Icon(Icons.chevron_right_rounded, color: AppColors.muted) : null,
          onTap: onTap,
        );

    final operasional = [
      if (user.can(Perm.viewKitchen) && !tabs.contains(ShellTab.dapur))
        item(Icons.soup_kitchen_outlined, 'Dapur', () => context.push('/dapur')),
      if (user.can(Perm.shiftOperate) && !tabs.contains(ShellTab.shift))
        item(Icons.point_of_sale_rounded, 'Shift', () => context.push('/shift')),
      if (user.can(Perm.viewExpense))
        item(Icons.account_balance_wallet_outlined, 'Pengeluaran', () => context.push('/pengeluaran')),
      if (user.can(Perm.viewReport)) item(Icons.bar_chart_rounded, 'Laporan', () => context.push('/laporan')),
    ];

    return Scaffold(
      appBar: AppBar(title: const Text('Lainnya'), automaticallyImplyLeading: false),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.xxl),
        children: [
          SectionCard(
            onTap: () => context.push('/profil'),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 26,
                  backgroundColor: AppColors.primarySoft,
                  child: Text(user.initials, style: t.titleMedium?.copyWith(color: AppColors.primaryDark)),
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(user.name, style: t.titleMedium),
                      Text(
                        [user.roleLabel, if (tenant != null) tenant.name].join(' · '),
                        style: t.bodySmall?.copyWith(color: AppColors.ink2),
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
              ],
            ),
          ),
          if (operasional.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.lg),
            const SectionTitle('Operasional'),
            SectionCard(padding: EdgeInsets.zero, child: Column(children: _divided(operasional))),
          ],
          const SizedBox(height: AppSpacing.lg),
          const SectionTitle('Akun & aplikasi'),
          SectionCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: _divided([
                item(Icons.person_outline_rounded, 'Profil', () => context.push('/profil')),
                item(Icons.lock_outline_rounded, 'Ganti kata sandi', () => context.push('/profil/kata-sandi')),
                item(Icons.dns_outlined, 'Alamat server', () async {
                  final saved = await showServerAddressSheet(context);
                  if (saved && context.mounted) {
                    showSnack(context, 'Alamat server disimpan. Masuk lagi bila server berubah.');
                  }
                }, subtitle: AppConfig.apiUrl),
                item(Icons.info_outline_rounded, 'Tentang aplikasi', () => context.push('/tentang')),
              ]),
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          SectionCard(
            padding: EdgeInsets.zero,
            child: item(Icons.logout_rounded, 'Keluar', () async {
              final ok = await confirmDialog(
                context,
                title: 'Keluar dari akun?',
                message: 'Anda perlu masuk lagi untuk memakai aplikasi.',
                confirmLabel: 'Keluar',
                danger: true,
              );
              if (ok) await ref.read(authControllerProvider.notifier).logout();
            }, color: AppColors.danger),
          ),
        ],
      ),
    );
  }

  static List<Widget> _divided(List<Widget> items) => [
        for (final (i, w) in items.indexed) ...[
          if (i > 0) const Divider(indent: 56),
          w,
        ],
      ];
}
