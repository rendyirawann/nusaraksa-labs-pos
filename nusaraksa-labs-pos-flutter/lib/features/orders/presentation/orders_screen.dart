import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/domain/paged_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/skeletons.dart';
import '../../auth/presentation/auth_controller.dart';
import '../data/order_repository.dart';
import '../domain/order.dart';
import 'order_widgets.dart';

typedef OrdersQuery = ({OrderListStatus status, String search});

final ordersListProvider =
    StateNotifierProvider.autoDispose.family<PagedController<Order>, PagedState<Order>, OrdersQuery>((ref, q) {
  ref.watch(sessionKeyProvider);
  final repo = ref.watch(orderRepositoryProvider);
  return PagedController((page) => repo.list(status: q.status, page: page, search: q.search));
});

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  final _searchCtrl = TextEditingController();
  String _search = '';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: OrderListStatus.values.length,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Pesanan'),
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(48 + 64),
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(AppSpacing.lg, 0, AppSpacing.lg, AppSpacing.sm),
                  child: TextField(
                    controller: _searchCtrl,
                    textInputAction: TextInputAction.search,
                    onSubmitted: (v) => setState(() => _search = v.trim()),
                    decoration: InputDecoration(
                      hintText: 'Cari invoice, nama, atau nomor antrean',
                      prefixIcon: const Icon(Icons.search_rounded),
                      suffixIcon: _searchCtrl.text.isEmpty && _search.isEmpty
                          ? null
                          : IconButton(
                              tooltip: 'Hapus pencarian',
                              icon: const Icon(Icons.close_rounded),
                              onPressed: () => setState(() {
                                _searchCtrl.clear();
                                _search = '';
                              }),
                            ),
                    ),
                    onChanged: (_) => setState(() {}),
                  ),
                ),
                TabBar(tabs: [for (final s in OrderListStatus.values) Tab(text: s.label)]),
              ],
            ),
          ),
        ),
        body: TabBarView(
          children: [
            for (final s in OrderListStatus.values) _OrderList(query: (status: s, search: _search)),
          ],
        ),
      ),
    );
  }
}

class _OrderList extends ConsumerWidget {
  const _OrderList({required this.query});

  final OrdersQuery query;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(ordersListProvider(query));
    final ctrl = ref.read(ordersListProvider(query).notifier);

    if (state.initialLoading) return const ListSkeleton();
    if (state.items.isEmpty && state.error != null) {
      return ErrorView(error: state.error!, onRetry: ctrl.refresh);
    }

    return RefreshIndicator(
      onRefresh: ctrl.refresh,
      child: NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.pixels > n.metrics.maxScrollExtent - 300) ctrl.loadMore();
          return false;
        },
        child: state.items.isEmpty
            ? LayoutBuilder(
                builder: (context, c) => SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  child: SizedBox(
                    height: c.maxHeight,
                    child: EmptyState(
                      icon: Icons.receipt_long_outlined,
                      title: query.search.isEmpty ? 'Belum ada pesanan' : 'Pesanan tidak ditemukan',
                      message: query.search.isEmpty ? 'Pesanan ${query.status.label.toLowerCase()} akan muncul di sini.' : null,
                    ),
                  ),
                ),
              )
            : ListView.separated(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(AppSpacing.lg),
                itemCount: state.items.length + 1,
                separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
                itemBuilder: (context, i) {
                  if (i == state.items.length) {
                    if (state.loadingMore) {
                      return const Padding(
                        padding: EdgeInsets.all(AppSpacing.lg),
                        child: Center(child: CircularProgressIndicator()),
                      );
                    }
                    if (state.error != null && state.hasMore) {
                      return Center(
                        child: TextButton(onPressed: ctrl.loadMore, child: const Text('Gagal memuat. Coba lagi')),
                      );
                    }
                    return const SizedBox(height: AppSpacing.lg);
                  }
                  final o = state.items[i];
                  return OrderCard(
                    order: o,
                    onTap: () async {
                      await context.push('/pesanan/${o.id}');
                      ctrl.refresh();
                    },
                  );
                },
              ),
      ),
    );
  }
}
