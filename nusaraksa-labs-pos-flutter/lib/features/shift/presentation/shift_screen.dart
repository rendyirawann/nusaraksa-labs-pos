import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/skeletons.dart';
import '../data/shift_repository.dart';
import '../domain/shift.dart';
import 'shift_forms.dart';

class ShiftScreen extends ConsumerWidget {
  const ShiftScreen({super.key, this.standalone = false});

  /// true bila dibuka dari menu Lainnya (punya tombol kembali).
  final bool standalone;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(currentShiftProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Shift'), automaticallyImplyLeading: standalone),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(currentShiftProvider.future),
        child: async.when(
          loading: () => const ListSkeleton(count: 3),
          error: (e, _) => _scrollable(ErrorView(error: e, onRetry: () => ref.invalidate(currentShiftProvider))),
          data: (current) => current == null ? _scrollable(_NoShift()) : _ShiftBody(current: current),
        ),
      ),
    );
  }

  static Widget _scrollable(Widget child) => LayoutBuilder(
        builder: (context, c) => SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: SizedBox(height: c.maxHeight, child: child),
        ),
      );
}

class _NoShift extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return EmptyState(
      icon: Icons.point_of_sale_rounded,
      title: 'Shift belum dibuka',
      message: 'Buka shift dengan mencatat kas awal sebelum mulai berjualan.',
      action: FilledButton.icon(
        onPressed: () => showOpenShiftSheet(context),
        icon: const Icon(Icons.lock_open_rounded),
        label: const Text('Buka shift'),
      ),
    );
  }
}

class _ShiftBody extends StatelessWidget {
  const _ShiftBody({required this.current});

  final CurrentShift current;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final s = current.shift;
    final sum = current.summary;
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: [
        SectionCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const StatusChip('Shift berjalan', tone: ChipTone.primary),
                  const Spacer(),
                  Text('Dibuka ${timeShort(s.openedAt)}', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              Text('Kas seharusnya di laci', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
              const SizedBox(height: AppSpacing.xs),
              MoneyText(sum.expectedCash, size: 28, weight: FontWeight.w700),
              const SizedBox(height: AppSpacing.xs),
              Text('${sum.totalOrders} pesanan · total penjualan ${rupiah(sum.totalSales)}',
                  style: t.bodySmall?.copyWith(color: AppColors.ink2)),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        SectionCard(
          child: Column(
            children: [
              KeyValueRow(label: 'Kas awal', money: s.openingCash),
              KeyValueRow(label: 'Penjualan tunai', money: sum.cashSales),
              KeyValueRow(label: 'Penjualan nontunai', money: sum.nonCashSales),
              KeyValueRow(label: 'Pengeluaran dari kas', money: -sum.cashExpenses),
              const Padding(padding: EdgeInsets.symmetric(vertical: AppSpacing.sm), child: Divider()),
              KeyValueRow(label: 'Kas seharusnya', money: sum.expectedCash, emphasize: true),
            ],
          ),
        ),
        if (sum.byMethod.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.lg),
          const SectionTitle('Per metode bayar'),
          SectionCard(
            child: Column(
              children: [
                for (final e in sum.byMethod.entries)
                  KeyValueRow(label: _methodLabel(e.key), money: e.value),
              ],
            ),
          ),
        ],
        const SizedBox(height: AppSpacing.xl),
        FilledButton.icon(
          onPressed: () async {
            final closed = await showCloseShiftSheet(context, current);
            if (closed != null && context.mounted) _showClosed(context, closed);
          },
          icon: const Icon(Icons.lock_outline_rounded),
          label: const Text('Tutup shift'),
        ),
      ],
    );
  }

  static String _methodLabel(String v) => switch (v) {
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer bank',
        'card' => 'Kartu debit/kredit',
        _ => v,
      };

  static void _showClosed(BuildContext context, Shift shift) {
    final diff = shift.cashDifference ?? 0;
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Shift ditutup'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            KeyValueRow(label: 'Kas seharusnya', money: shift.expectedCash ?? 0),
            KeyValueRow(label: 'Kas aktual', money: shift.actualCash ?? 0),
            KeyValueRow(
              label: diff == 0 ? 'Selisih (pas)' : (diff > 0 ? 'Selisih (lebih)' : 'Selisih (kurang)'),
              money: diff,
              emphasize: true,
              valueColor: diff < 0 ? AppColors.danger : AppColors.primaryDark,
            ),
          ],
        ),
        actions: [FilledButton(onPressed: () => Navigator.pop(context), child: const Text('Selesai'))],
      ),
    );
  }
}
