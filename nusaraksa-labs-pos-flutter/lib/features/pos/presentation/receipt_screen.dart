import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../orders/domain/order.dart';
import '../../orders/presentation/order_widgets.dart';

/// Struk setelah pesanan dibuat atau dibayar.
class ReceiptScreen extends ConsumerWidget {
  const ReceiptScreen({super.key, required this.order});

  final Order? order;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final o = order;
    final t = Theme.of(context).textTheme;
    final tenant = ref.watch(currentTenantProvider);
    if (o == null) {
      return Scaffold(
        appBar: AppBar(),
        body: EmptyState(
          icon: Icons.receipt_long_outlined,
          title: 'Struk tidak tersedia',
          action: FilledButton(onPressed: () => context.go('/'), child: const Text('Kembali')),
        ),
      );
    }
    return Scaffold(
      appBar: AppBar(
        automaticallyImplyLeading: false,
        title: Text(o.isPaid ? 'Pembayaran berhasil' : 'Pesanan tersimpan'),
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 520),
          child: ListView(
            padding: const EdgeInsets.all(AppSpacing.lg),
            children: [
              SectionCard(
                padding: const EdgeInsets.all(AppSpacing.xl),
                child: Column(
                  children: [
                    if (tenant?.receiptHeader != null)
                      Text(tenant!.receiptHeader!, textAlign: TextAlign.center,
                          style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                    const SizedBox(height: AppSpacing.md),
                    Text('Nomor antrean', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
                    Text(
                      '${o.queueNumber}',
                      style: AppTheme.money(size: 64, weight: FontWeight.w700, color: AppColors.primaryDark),
                    ),
                    Text(o.invoiceNo, style: t.bodyMedium),
                    const SizedBox(height: AppSpacing.xs),
                    Text(
                      [
                        o.orderType.label,
                        if (o.tableCode != null) 'Meja ${o.tableCode}',
                        if (o.displayCustomer.isNotEmpty) o.displayCustomer,
                      ].join(' · '),
                      textAlign: TextAlign.center,
                      style: t.bodySmall?.copyWith(color: AppColors.ink2),
                    ),
                    const SizedBox(height: AppSpacing.sm),
                    StatusChip(o.paymentStatus.label, tone: paymentTone(o.paymentStatus)),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              SectionCard(child: OrderItemsList(items: o.items)),
              const SizedBox(height: AppSpacing.md),
              SectionCard(child: OrderTotals(order: o)),
              if (o.isPaid && o.changeAmount > 0) ...[
                const SizedBox(height: AppSpacing.md),
                Container(
                  padding: const EdgeInsets.all(AppSpacing.lg),
                  decoration: const BoxDecoration(color: AppColors.primarySoft, borderRadius: AppRadius.card),
                  child: Row(
                    children: [
                      Expanded(child: Text('Kembalian', style: t.titleMedium)),
                      MoneyText(o.changeAmount, size: 24, weight: FontWeight.w700, color: AppColors.primaryDark),
                    ],
                  ),
                ),
              ],
              if (tenant?.receiptFooter != null) ...[
                const SizedBox(height: AppSpacing.lg),
                Text(tenant!.receiptFooter!, textAlign: TextAlign.center,
                    style: t.bodySmall?.copyWith(color: AppColors.muted)),
              ],
              const SizedBox(height: AppSpacing.xs),
              Text(dateTimeShort(o.createdAt), textAlign: TextAlign.center,
                  style: t.bodySmall?.copyWith(color: AppColors.muted)),
            ],
          ),
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.md),
          child: Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: () => context.go('/pesanan/${o.id}'),
                  child: const Text('Detail'),
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                flex: 2,
                child: FilledButton.icon(
                  onPressed: () => context.go('/'),
                  icon: const Icon(Icons.add_rounded),
                  label: const Text('Pesanan baru'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
