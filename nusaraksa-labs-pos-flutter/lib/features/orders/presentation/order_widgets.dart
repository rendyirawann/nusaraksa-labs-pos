import 'package:flutter/material.dart';

import '../../../core/domain/enum_value.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../domain/order.dart';

ChipTone statusTone(EnumValue status) => switch (status.value) {
      'completed' => ChipTone.primary,
      'cancelled' => ChipTone.danger,
      _ => ChipTone.neutral,
    };

ChipTone paymentTone(EnumValue status) => switch (status.value) {
      'paid' => ChipTone.primary,
      'unpaid' => ChipTone.waiting,
      'void' => ChipTone.danger,
      _ => ChipTone.neutral,
    };

/// Kotak nomor antrean.
class QueueBadge extends StatelessWidget {
  const QueueBadge(this.number, {super.key, this.size = 48});

  final int number;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: BoxConstraints(minWidth: size, minHeight: size),
      padding: const EdgeInsets.symmetric(horizontal: 6),
      alignment: Alignment.center,
      decoration: const BoxDecoration(color: AppColors.primarySoft, borderRadius: AppRadius.field),
      child: Text(
        '$number',
        semanticsLabel: 'Antrean $number',
        style: AppTheme.money(size: size * 0.4, weight: FontWeight.w600, color: AppColors.primaryDark),
      ),
    );
  }
}

/// Kartu ringkas pesanan untuk daftar.
class OrderCard extends StatelessWidget {
  const OrderCard({super.key, required this.order, this.onTap});

  final Order order;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final o = order;
    final where = [
      o.orderType.label,
      if (o.tableCode != null) 'Meja ${o.tableCode}',
      timeShort(o.createdAt),
    ].join(' · ');
    return SectionCard(
      onTap: onTap,
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              QueueBadge(o.queueNumber),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      o.displayCustomer.isEmpty ? o.invoiceNo : o.displayCustomer,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: t.titleSmall,
                    ),
                    Text(where, maxLines: 1, overflow: TextOverflow.ellipsis,
                        style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                    if (o.displayCustomer.isNotEmpty)
                      Text(o.invoiceNo, style: t.bodySmall?.copyWith(color: AppColors.muted)),
                  ],
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              MoneyText(o.total, size: 15),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: [
              const SizedBox(width: 48 + AppSpacing.md),
              Flexible(child: StatusChip(o.status.label, tone: statusTone(o.status))),
              const SizedBox(width: AppSpacing.sm),
              Flexible(child: StatusChip(o.paymentStatus.label, tone: paymentTone(o.paymentStatus))),
            ],
          ),
        ],
      ),
    );
  }
}

/// Daftar item pesanan dengan addon dan catatan.
class OrderItemsList extends StatelessWidget {
  const OrderItemsList({super.key, required this.items, this.showKitchen = false});

  final List<OrderItem> items;
  final bool showKitchen;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Column(
      children: [
        for (final (i, item) in items.indexed) ...[
          if (i > 0) const Divider(),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 32,
                  child: Text('${item.quantity}×', style: AppTheme.money(size: 14, color: AppColors.ink2)),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(item.name, style: t.bodyLarge),
                      if (item.addons.isNotEmpty)
                        Text(item.addons.map((a) => '+ ${a.name}').join(' · '),
                            style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                      if (item.notes != null)
                        Text('"${item.notes}"', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                      if (showKitchen && item.kitchenStatus != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: StatusChip(item.kitchenStatus!.label),
                        ),
                    ],
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                MoneyText(item.subtotal, size: 14, weight: FontWeight.w500),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

/// Rincian total pesanan.
class OrderTotals extends StatelessWidget {
  const OrderTotals({super.key, required this.order, this.showPayment = true});

  final Order order;
  final bool showPayment;

  @override
  Widget build(BuildContext context) {
    final o = order;
    return Column(
      children: [
        KeyValueRow(label: 'Subtotal', money: o.subtotal),
        if (o.discount > 0) KeyValueRow(label: 'Diskon', money: -o.discount, valueColor: AppColors.primaryDark),
        if (o.serviceCharge > 0) KeyValueRow(label: 'Biaya layanan', money: o.serviceCharge),
        if (o.tax > 0) KeyValueRow(label: 'Pajak', money: o.tax),
        const Padding(padding: EdgeInsets.symmetric(vertical: AppSpacing.sm), child: Divider()),
        KeyValueRow(label: 'Total', money: o.total, emphasize: true),
        if (showPayment && o.isPaid) ...[
          const SizedBox(height: AppSpacing.sm),
          KeyValueRow(label: 'Dibayar${o.paymentMethod != null ? ' (${o.paymentMethod!.label})' : ''}', money: o.paidAmount),
          if (o.changeAmount > 0) KeyValueRow(label: 'Kembalian', money: o.changeAmount),
        ],
      ],
    );
  }
}
