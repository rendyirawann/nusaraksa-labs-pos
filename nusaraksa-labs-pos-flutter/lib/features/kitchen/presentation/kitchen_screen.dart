import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_config.dart';
import '../../../core/domain/enum_value.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../../core/widgets/skeletons.dart';
import '../../orders/domain/order.dart';
import '../../orders/presentation/order_widgets.dart';
import '../data/kitchen_repository.dart';

/// Layar dapur: polling tiap 10 detik selama tampil dan aplikasi aktif.
class KitchenScreen extends ConsumerStatefulWidget {
  const KitchenScreen({super.key, this.active = true, this.standalone = false});

  /// false saat tab lain sedang dibuka — polling berhenti.
  final bool active;
  final bool standalone;

  @override
  ConsumerState<KitchenScreen> createState() => _KitchenScreenState();
}

class _KitchenScreenState extends ConsumerState<KitchenScreen> with WidgetsBindingObserver {
  Timer? _timer;
  List<Order>? _orders;
  Object? _error;
  bool _loading = false;
  bool _appActive = true;
  DateTime? _lastSync;
  final Set<int> _busyItems = {};
  final Set<int> _busyOrders = {};

  KitchenRepository get _repo => ref.read(kitchenRepositoryProvider);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _syncPolling();
  }

  @override
  void didUpdateWidget(covariant KitchenScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.active != widget.active) _syncPolling();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _appActive = state == AppLifecycleState.resumed;
    _syncPolling();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    super.dispose();
  }

  void _syncPolling() {
    final shouldPoll = widget.active && _appActive;
    if (shouldPoll && _timer == null) {
      _load();
      _timer = Timer.periodic(AppConfig.kitchenPollInterval, (_) => _load(silent: true));
    } else if (!shouldPoll) {
      _timer?.cancel();
      _timer = null;
    }
  }

  Future<void> _load({bool silent = false}) async {
    if (_loading) return;
    _loading = true;
    if (!silent && _orders == null) setState(() => _error = null);
    try {
      final list = await _repo.orders();
      if (!mounted) return;
      setState(() {
        _orders = list;
        _error = null;
        _lastSync = DateTime.now();
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
    } finally {
      _loading = false;
    }
  }

  void _replaceItemStatus(int orderId, int itemId, String status) {
    final label = kitchenLabels[status] ?? status;
    setState(() {
      _orders = _orders?.map((o) {
        if (o.id != orderId) return o;
        return o.copyWithItems(o.items
            .map((i) => i.id == itemId ? i.withKitchenStatus(EnumValue(status, label)) : i)
            .toList());
      }).toList();
    });
  }

  Future<void> _cycleItem(Order order, OrderItem item) async {
    final next = nextKitchenStatus(item.kitchenStatus?.value ?? 'queued');
    if (next == null || _busyItems.contains(item.id)) return;
    final previous = item.kitchenStatus?.value ?? 'queued';
    _busyItems.add(item.id);
    _replaceItemStatus(order.id, item.id, next);
    try {
      await _repo.setItemStatus(item.id, next);
    } on ApiException catch (e) {
      _replaceItemStatus(order.id, item.id, previous);
      if (mounted) showErrorSnack(context, e);
    } finally {
      _busyItems.remove(item.id);
    }
  }

  Future<void> _allReady(Order order) async {
    if (_busyOrders.contains(order.id)) return;
    setState(() => _busyOrders.add(order.id));
    try {
      await _repo.setOrderStatus(order.id, 'ready');
      await _load(silent: true);
      if (mounted) showSnack(context, 'Antrean ${order.queueNumber} siap.');
    } on ApiException catch (e) {
      if (mounted) showErrorSnack(context, e);
    } finally {
      if (mounted) setState(() => _busyOrders.remove(order.id));
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final orders = _orders;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Dapur'),
        automaticallyImplyLeading: widget.standalone,
        actions: [
          if (_lastSync != null)
            Center(
              child: Padding(
                padding: const EdgeInsets.only(right: AppSpacing.xs),
                child: Text('Diperbarui ${timeShort(_lastSync)}', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
              ),
            ),
          IconButton(tooltip: 'Muat ulang', onPressed: _load, icon: const Icon(Icons.refresh_rounded)),
        ],
      ),
      body: orders == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _load) : const ListSkeleton(count: 3))
          : RefreshIndicator(
              onRefresh: _load,
              child: Column(
                children: [
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, 0),
                      child: NoticeBanner(
                        icon: Icons.wifi_off_rounded,
                        title: 'Gagal memperbarui',
                        message: errorMessage(_error!),
                      ),
                    ),
                  Expanded(
                    child: orders.isEmpty
                        ? LayoutBuilder(
                            builder: (context, c) => SingleChildScrollView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              child: SizedBox(
                                height: c.maxHeight,
                                child: const EmptyState(
                                  icon: Icons.soup_kitchen_outlined,
                                  title: 'Belum ada pesanan',
                                  message: 'Pesanan baru muncul otomatis di sini.',
                                ),
                              ),
                            ),
                          )
                        : LayoutBuilder(builder: (context, c) {
                            final cols = c.maxWidth >= 1000 ? 3 : (c.maxWidth >= 600 ? 2 : 1);
                            final columns = List.generate(cols, (_) => <Order>[]);
                            for (final (i, o) in orders.indexed) {
                              columns[i % cols].add(o);
                            }
                            return SingleChildScrollView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.all(AppSpacing.lg),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  for (final (ci, col) in columns.indexed) ...[
                                    if (ci > 0) const SizedBox(width: AppSpacing.md),
                                    Expanded(
                                      child: Column(
                                        children: [
                                          for (final o in col)
                                            Padding(
                                              padding: const EdgeInsets.only(bottom: AppSpacing.md),
                                              child: _KitchenCard(
                                                order: o,
                                                busy: _busyOrders.contains(o.id),
                                                onTapItem: (item) => _cycleItem(o, item),
                                                onAllReady: () => _allReady(o),
                                              ),
                                            ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            );
                          }),
                  ),
                ],
              ),
            ),
    );
  }
}

class _KitchenCard extends StatelessWidget {
  const _KitchenCard({required this.order, required this.busy, required this.onTapItem, required this.onAllReady});

  final Order order;
  final bool busy;
  final ValueChanged<OrderItem> onTapItem;
  final VoidCallback onAllReady;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final o = order;
    final minutes = o.createdAt == null ? null : DateTime.now().difference(o.createdAt!).inMinutes;
    final late = minutes != null && minutes >= 15;
    final allReady = o.items.every((i) => ['ready', 'served'].contains(i.kitchenStatus?.value));
    return SectionCard(
      padding: EdgeInsets.zero,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Row(
              children: [
                QueueBadge(o.queueNumber),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        [o.orderType.label, if (o.tableCode != null) 'Meja ${o.tableCode}'].join(' · '),
                        style: t.titleSmall,
                      ),
                      if (o.displayCustomer.isNotEmpty)
                        Text(o.displayCustomer, style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                    ],
                  ),
                ),
                if (minutes != null)
                  Text(
                    elapsedLabel(minutes),
                    style: AppTheme.money(
                      size: 14,
                      color: late ? AppColors.danger : AppColors.ink2,
                      weight: late ? FontWeight.w600 : FontWeight.w500,
                    ),
                  ),
              ],
            ),
          ),
          if (o.notes != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(AppSpacing.md, 0, AppSpacing.md, AppSpacing.sm),
              child: Text('Catatan: ${o.notes}', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
            ),
          const Divider(),
          for (final item in o.items) _KitchenItemTile(item: item, onTap: () => onTapItem(item)),
          const Divider(),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.sm),
            child: allReady
                ? const SizedBox(
                    height: 44,
                    child: Center(child: StatusChip('Semua siap', tone: ChipTone.primary)),
                  )
                : LoadingButton(
                    label: 'Semua siap',
                    icon: Icons.done_all_rounded,
                    outlined: true,
                    loading: busy,
                    onPressed: onAllReady,
                  ),
          ),
        ],
      ),
    );
  }
}

class _KitchenItemTile extends StatelessWidget {
  const _KitchenItemTile({required this.item, required this.onTap});

  final OrderItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final status = item.kitchenStatus?.value ?? 'queued';
    final label = item.kitchenStatus?.label ?? kitchenLabels[status] ?? status;
    final done = status == 'served';
    final next = nextKitchenStatus(status);
    final (bg, fg) = switch (status) {
      'cooking' => (AppColors.surfaceAlt, AppColors.ink),
      'ready' => (AppColors.primarySoft, AppColors.primaryDark),
      'served' => (AppColors.surface, AppColors.muted),
      _ => (AppColors.surface, AppColors.ink2),
    };
    return Semantics(
      button: next != null,
      label: '${item.quantity} ${item.name}, $label'
          '${next != null ? '. Ketuk untuk ubah ke ${kitchenLabels[next]}' : ''}',
      excludeSemantics: true,
      child: InkWell(
        onTap: next == null ? null : onTap,
        child: Container(
          constraints: const BoxConstraints(minHeight: 52),
          padding: const EdgeInsets.symmetric(horizontal: AppSpacing.md, vertical: AppSpacing.sm),
          child: Row(
            children: [
              SizedBox(
                width: 34,
                child: Text('${item.quantity}×', style: AppTheme.money(size: 16, color: done ? AppColors.muted : AppColors.ink)),
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item.name,
                      style: t.bodyLarge?.copyWith(
                        color: done ? AppColors.muted : AppColors.ink,
                        decoration: done ? TextDecoration.lineThrough : null,
                      ),
                    ),
                    if (item.addons.isNotEmpty)
                      Text(item.addons.map((a) => '+ ${a.name}').join(' · '),
                          style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                    if (item.notes != null)
                      Text('"${item.notes}"', style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                  ],
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: bg,
                  borderRadius: AppRadius.pill,
                  border: Border.all(color: AppColors.line),
                ),
                child: Text(label, style: t.labelMedium?.copyWith(color: fg)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// 5 → "5 mnt", 250 → "4 j 10 mnt".
String elapsedLabel(int minutes) {
  if (minutes < 1) return 'Baru';
  if (minutes < 60) return '$minutes mnt';
  final h = minutes ~/ 60;
  final m = minutes % 60;
  return m == 0 ? '$h j' : '$h j $m mnt';
}
