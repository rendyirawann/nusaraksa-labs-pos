import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/charts.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/skeletons.dart';
import '../../auth/presentation/auth_controller.dart';
import '../data/dashboard_repository.dart';
import '../domain/dashboard.dart';

/// Warna pembagian metode bayar: gradasi laut + netral, tanpa kunyit.
const _shareColors = [AppColors.primary, Color(0xFF5E9E99), Color(0xFFA9CBC7), AppColors.muted];

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(dashboardProvider);
    final tenant = ref.watch(currentTenantProvider);
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      appBar: AppBar(
        titleSpacing: AppSpacing.lg,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(tenant?.name ?? 'Beranda'),
            Text(
              'Halo, ${user?.name.split(' ').first ?? ''} · ${dateShort(DateTime.now())}',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.ink2),
            ),
          ],
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(dashboardProvider.future),
        child: async.when(
          loading: () => const DashboardSkeleton(),
          error: (e, _) => LayoutBuilder(
            builder: (context, c) => SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              child: SizedBox(
                height: c.maxHeight,
                child: ErrorView(error: e, onRetry: () => ref.invalidate(dashboardProvider)),
              ),
            ),
          ),
          data: (d) => _DashboardBody(d: d),
        ),
      ),
    );
  }
}

class _DashboardBody extends StatelessWidget {
  const _DashboardBody({required this.d});

  final Dashboard d;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final wide = MediaQuery.sizeOf(context).width >= 720;

    final revenueCard = SectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Pendapatan hari ini', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
          const SizedBox(height: AppSpacing.xs),
          MoneyText(d.revenue, size: 30, weight: FontWeight.w700),
          const SizedBox(height: AppSpacing.lg),
          if (d.targetAmount > 0) ...[
            Row(
              children: [
                Expanded(
                  child: Text('Target ${rupiah(d.targetAmount)}',
                      style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                ),
                Text('${d.targetPercent}%', style: AppTheme.money(size: 13, color: AppColors.primaryDark)),
              ],
            ),
            const SizedBox(height: AppSpacing.sm),
            Semantics(
              label: 'Target tercapai ${d.targetPercent} persen',
              child: ClipRRect(
                borderRadius: AppRadius.pill,
                child: LinearProgressIndicator(
                  value: (d.targetPercent / 100).clamp(0.0, 1.0),
                  minHeight: 8,
                ),
              ),
            ),
          ] else
            Text('Target harian belum diatur.', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
        ],
      ),
    );

    final stats = Row(
      children: [
        Expanded(child: _Stat(label: 'Pesanan', value: thousands(d.orders), icon: Icons.receipt_long_outlined)),
        const SizedBox(width: AppSpacing.md),
        Expanded(child: _Stat(label: 'Rata-rata', value: rupiah(d.avgTicket), icon: Icons.functions_rounded)),
      ],
    );

    final stats2 = Row(
      children: [
        Expanded(child: _Stat(label: 'Pesanan berjalan', value: thousands(d.runningOrders), icon: Icons.timelapse_rounded)),
        const SizedBox(width: AppSpacing.md),
        Expanded(
          child: _Stat(
            label: 'Stok menipis',
            value: thousands(d.lowStockCount),
            icon: Icons.inventory_2_outlined,
            warn: d.lowStockCount > 0,
          ),
        ),
      ],
    );

    final chart = SectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('7 hari terakhir', style: t.titleSmall),
          const SizedBox(height: AppSpacing.lg),
          SimpleBarChart(
            data: [
              for (final (i, p) in d.series.indexed)
                BarDatum(
                  label: p.date == null ? (p.label ?? '') : weekdayShort(p.date),
                  value: p.revenue,
                  highlight: i == d.series.length - 1,
                ),
            ],
          ),
        ],
      ),
    );

    final top = SectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Produk terlaris', style: t.titleSmall),
          const SizedBox(height: AppSpacing.sm),
          if (d.topProducts.isEmpty)
            Text('Belum ada penjualan.', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
          for (final (i, p) in d.topProducts.indexed)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 6),
              child: Row(
                children: [
                  SizedBox(
                    width: 24,
                    child: Text('${i + 1}', style: AppTheme.money(size: 13, color: AppColors.muted)),
                  ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(p.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: t.bodyMedium),
                        Text('${thousands(p.quantity)} terjual', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                      ],
                    ),
                  ),
                  MoneyText(p.revenue, size: 14, weight: FontWeight.w500),
                ],
              ),
            ),
        ],
      ),
    );

    final methods = SectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Metode bayar', style: t.titleSmall),
          const SizedBox(height: AppSpacing.md),
          ShareBar(values: d.paymentMethods.map((m) => m.total).toList(), colors: _shareColors),
          const SizedBox(height: AppSpacing.md),
          if (d.paymentMethods.isEmpty)
            Text('Belum ada pembayaran hari ini.', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
          for (final (i, m) in d.paymentMethods.indexed)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: Row(
                children: [
                  Container(
                    width: 10,
                    height: 10,
                    decoration: BoxDecoration(color: _shareColors[i % _shareColors.length], shape: BoxShape.circle),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(child: Text('${m.label} · ${m.count}×', style: t.bodyMedium)),
                  MoneyText(m.total, size: 14, weight: FontWeight.w500),
                ],
              ),
            ),
        ],
      ),
    );

    const gap = SizedBox(height: AppSpacing.md);
    final children = wide
        ? [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: Column(children: [revenueCard, gap, stats, gap, stats2])),
                const SizedBox(width: AppSpacing.md),
                Expanded(child: chart),
              ],
            ),
            gap,
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: top),
                const SizedBox(width: AppSpacing.md),
                Expanded(child: methods),
              ],
            ),
          ]
        : [revenueCard, gap, stats, gap, stats2, gap, chart, gap, top, gap, methods];

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.xxl),
      children: children,
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value, required this.icon, this.warn = false});

  final String label;
  final String value;
  final IconData icon;
  final bool warn;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return SectionCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: warn ? AppColors.danger : AppColors.ink2),
              const SizedBox(width: AppSpacing.xs),
              Expanded(
                child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis,
                    style: t.bodySmall?.copyWith(color: AppColors.ink2)),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(value, style: AppTheme.money(size: 20, color: warn ? AppColors.danger : AppColors.ink)),
          ),
        ],
      ),
    );
  }
}
