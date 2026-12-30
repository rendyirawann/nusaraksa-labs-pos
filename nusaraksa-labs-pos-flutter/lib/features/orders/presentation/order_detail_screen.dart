import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../../core/widgets/skeletons.dart';
import '../../auth/domain/user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../pos/presentation/payment_sheet.dart';
import '../../shift/data/shift_repository.dart';
import '../data/order_repository.dart';
import '../domain/order.dart';
import 'order_widgets.dart';
import 'orders_screen.dart';

class OrderDetailScreen extends ConsumerStatefulWidget {
  const OrderDetailScreen({super.key, required this.id});

  final int id;

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  bool _busy = false;

  OrderRepository get _repo => ref.read(orderRepositoryProvider);

  Future<void> _run(Future<Order> Function() action, String success) async {
    setState(() => _busy = true);
    try {
      await action();
      ref.invalidate(orderDetailProvider(widget.id));
      ref.invalidate(ordersListProvider);
      if (mounted) showSnack(context, success);
    } on ApiException catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pay(Order o) async {
    final methods = metaList(ref.read(metaProvider), 'payment_methods', fallbackPaymentMethods);
    final paid = await showPaymentSheet(
      context,
      title: 'Bayar antrean ${o.queueNumber}',
      total: o.total,
      methods: methods,
      onSubmit: (method, amount) => _repo.pay(o.id, method: method, paidAmount: amount),
    );
    if (paid == null || !mounted) return;
    ref.invalidate(orderDetailProvider(widget.id));
    ref.invalidate(ordersListProvider);
    ref.invalidate(currentShiftProvider);
    context.push('/struk', extra: paid);
  }

  Future<void> _cancel(Order o) async {
    final reason = await showDialog<String>(context: context, builder: (_) => const _CancelDialog());
    if (reason == null) return;
    await _run(() => _repo.cancel(o.id, reason), 'Pesanan dibatalkan.');
  }

  Future<void> _complete(Order o) async {
    final ok = await confirmDialog(
      context,
      title: 'Selesaikan pesanan?',
      message: 'Antrean ${o.queueNumber} akan ditandai selesai.',
      confirmLabel: 'Selesaikan',
    );
    if (ok) await _run(() => _repo.complete(o.id), 'Pesanan selesai.');
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(orderDetailProvider(widget.id));
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      appBar: AppBar(title: Text(async.valueOrNull == null ? 'Detail pesanan' : 'Antrean ${async.value!.queueNumber}')),
      body: async.when(
        loading: () => const ListSkeleton(count: 3),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(orderDetailProvider(widget.id))),
        data: (o) => RefreshIndicator(
          onRefresh: () => ref.refresh(orderDetailProvider(widget.id).future),
          child: _Body(order: o),
        ),
      ),
      bottomNavigationBar: async.valueOrNull == null || user == null
          ? null
          : _Actions(
              order: async.value!,
              user: user,
              busy: _busy,
              onPay: () => _pay(async.value!),
              onAdd: () => context.push('/pesanan/${widget.id}/tambah'),
              onComplete: () => _complete(async.value!),
              onCancel: () => _cancel(async.value!),
            ),
    );
  }
}

class _Body extends StatelessWidget {
  const _Body({required this.order});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final o = order;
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
                  QueueBadge(o.queueNumber, size: 56),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(o.invoiceNo, style: t.titleSmall),
                        Text(dateTimeShort(o.createdAt), style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.sm,
                children: [
                  StatusChip(o.status.label, tone: statusTone(o.status)),
                  StatusChip(o.paymentStatus.label, tone: paymentTone(o.paymentStatus)),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              KeyValueRow(label: 'Jenis', value: o.orderType.label),
              if (o.tableCode != null) KeyValueRow(label: 'Meja', value: o.tableCode),
              if (o.displayCustomer.isNotEmpty) KeyValueRow(label: 'Pelanggan', value: o.displayCustomer),
              if (o.cashierName != null) KeyValueRow(label: 'Kasir', value: o.cashierName),
              if (o.notes != null) KeyValueRow(label: 'Catatan', value: o.notes),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        SectionTitle('Item (${o.itemCount})'),
        SectionCard(child: OrderItemsList(items: o.items, showKitchen: o.isOpen)),
        const SizedBox(height: AppSpacing.lg),
        SectionCard(child: OrderTotals(order: o)),
        if (o.isCancelled && o.cancelReason != null) ...[
          const SizedBox(height: AppSpacing.lg),
          NoticeBanner(
            icon: Icons.block_rounded,
            title: 'Alasan pembatalan',
            message: o.cancelReason,
            tone: ChipTone.danger,
          ),
        ],
      ],
    );
  }
}

class _Actions extends StatelessWidget {
  const _Actions({
    required this.order,
    required this.user,
    required this.busy,
    required this.onPay,
    required this.onAdd,
    required this.onComplete,
    required this.onCancel,
  });

  final Order order;
  final AppUser user;
  final bool busy;
  final VoidCallback onPay;
  final VoidCallback onAdd;
  final VoidCallback onComplete;
  final VoidCallback onCancel;

  @override
  Widget build(BuildContext context) {
    final o = order;
    final canPay = o.isUnpaid && o.isOpen && user.can(Perm.orderPay);
    final canAdd = o.isUnpaid && o.isOpen && user.can(Perm.orderCreate);
    final canComplete = o.isPaid && o.isOpen && user.can(Perm.orderPay);
    final canCancel = !o.isCancelled && user.can(Perm.orderVoid);
    if (!canPay && !canAdd && !canComplete && !canCancel) return const SizedBox.shrink();

    return Container(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(top: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.md, AppSpacing.lg, AppSpacing.md),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  if (canAdd)
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: busy ? null : onAdd,
                        icon: const Icon(Icons.add_rounded),
                        label: const Text('Tambah item'),
                      ),
                    ),
                  if (canAdd && (canPay || canComplete)) const SizedBox(width: AppSpacing.sm),
                  if (canPay)
                    Expanded(
                      child: FilledButton(
                        onPressed: busy ? null : onPay,
                        child: FittedBox(
                          fit: BoxFit.scaleDown,
                          child: Text('Bayar ${rupiah(o.total)}',
                              style: AppTheme.money(size: 15, color: busy ? AppColors.muted : Colors.white)),
                        ),
                      ),
                    ),
                  if (canComplete)
                    Expanded(
                      child: LoadingButton(
                        label: 'Selesaikan',
                        icon: Icons.check_rounded,
                        loading: busy,
                        onPressed: onComplete,
                      ),
                    ),
                ],
              ),
              if (canCancel)
                Padding(
                  padding: EdgeInsets.only(top: (canPay || canAdd || canComplete) ? AppSpacing.xs : 0),
                  child: TextButton(
                    style: TextButton.styleFrom(foregroundColor: AppColors.danger),
                    onPressed: busy ? null : onCancel,
                    child: const Text('Batalkan pesanan'),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CancelDialog extends StatefulWidget {
  const _CancelDialog();

  @override
  State<_CancelDialog> createState() => _CancelDialogState();
}

class _CancelDialogState extends State<_CancelDialog> {
  final _reason = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Batalkan pesanan?'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Stok dan promo akan dikembalikan. Tindakan ini tidak bisa diurungkan.'),
          const SizedBox(height: AppSpacing.md),
          TextField(
            controller: _reason,
            autofocus: true,
            maxLines: 2,
            textCapitalization: TextCapitalization.sentences,
            decoration: InputDecoration(labelText: 'Alasan', errorText: _error),
          ),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: const Text('Kembali')),
        FilledButton(
          style: FilledButton.styleFrom(backgroundColor: AppColors.danger, minimumSize: const Size(64, 44)),
          onPressed: () {
            final r = _reason.text.trim();
            if (r.length < 3) {
              setState(() => _error = 'Tulis alasan singkat (minimal 3 huruf).');
              return;
            }
            Navigator.pop(context, r);
          },
          child: const Text('Batalkan'),
        ),
      ],
    );
  }
}
